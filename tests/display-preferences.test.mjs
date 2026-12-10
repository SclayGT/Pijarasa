import test from 'node:test';
import assert from 'node:assert/strict';
import { readFileSync } from 'node:fs';
import { runInNewContext } from 'node:vm';

const source = readFileSync(new URL('../public/assets/display-preferences.js', import.meta.url), 'utf8');
const scope = 'a'.repeat(64);
const key = 'pijarasa:display:v1:' + scope;
function storage() {
  const values = new Map();
  return {
    getItem: (key) => values.get(key) ?? null,
    setItem: (key, value) => values.set(key, value),
    removeItem: (key) => values.delete(key),
  };
}
function page(localStorage, sessionStorage = storage(), displayScope = scope) {
  const window = { localStorage, sessionStorage };
  const dataset = { displayScope, textScale: 'normal', contrast: 'high' };
  runInNewContext(source, { window, document: { documentElement: { dataset } } });
  return { api: window.PijarasaDisplay, dataset };
}
test('Pilihan dipulihkan saat navigasi dan nilai standar juga dapat disimpan', () => {
  const local = storage();
  const first = page(local);
  first.api.save('textScale', 'xl');
  first.api.save('contrast', 'max');
  first.api.save('colorMode', 'dark');
  const next = page(local);
  assert.equal(next.dataset.textScale, 'xl');
  assert.equal(next.dataset.contrast, 'max');
  assert.equal(next.dataset.colorMode, 'dark');
  next.api.save('textScale', 'normal');
  assert.equal(page(local).dataset.textScale, 'normal');
});
test('Preferensi akun dan tamu terpisah; profil offline memakai scope akun', () => {
  const local = storage();
  page(local).api.save('colorMode', 'dark');
  assert.equal(page(local, storage(), 'guest').dataset.colorMode, undefined);
  assert.equal(page(local, storage(), 'b'.repeat(64)).dataset.colorMode, undefined);
  const offline = page(local, storage(), null);
  offline.api.apply(scope);
  assert.equal(offline.dataset.colorMode, 'dark');
});
test('Data rusak dan pilihan tidak dikenal tidak menimpa pengaturan valid', () => {
  const local = storage();
  local.setItem(key, '{broken');
  assert.equal(page(local).dataset.contrast, 'high');
  local.setItem(key, JSON.stringify({ textScale: 'huge', contrast: 'max', audio: 'full' }));
  const loaded = page(local);
  assert.equal(loaded.dataset.textScale, 'normal');
  assert.equal(loaded.dataset.contrast, 'max');
  assert.equal(loaded.dataset.audio, undefined);
  assert.equal(loaded.api.save('colorMode', 'unknown'), false);
  assert.equal(page(local, storage(), 'invalid').api.save('contrast', 'max'), false);
});
test('Penyimpanan terbatas memakai sesi dan kegagalan total ditangani', () => {
  const denied = { getItem() { throw Error(); }, setItem() { throw Error(); } };
  const session = storage();
  assert.equal(page(denied, session).api.save('textScale', 'large'), true);
  assert.equal(page(denied, session).dataset.textScale, 'large');
  const local = storage();
  local.setItem(key, JSON.stringify({ textScale: 'normal' }));
  assert.equal(page(local, session).dataset.textScale, 'large');
  page(local, session).api.save('textScale', 'xl');
  assert.equal(session.getItem(key), null);
  assert.equal(page(local).dataset.textScale, 'xl');
  assert.equal(page(denied, denied).api.save('textScale', 'xl'), false);
});
