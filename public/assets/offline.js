import { getProfile, enqueue, pending } from './offline-store.js';
import { synchronize } from './attempts.js';
import { attachBraille, patternHelp, resolveBrailleAnswer } from './braille.js';
const status = document.querySelector('#offline-status');
let profile,
  catalog,
  lessons,
  items = [],
  index = 0,
  started = Date.now(),
  busy = false,
  done = false;
function speak(text) {
  document.querySelector('#offline-transcript').hidden = false;
  document.querySelector('#offline-transcript').textContent = text;
  if ('speechSynthesis' in window) {
    speechSynthesis.cancel();
    const u = new SpeechSynthesisUtterance(text);
    u.lang = 'id-ID';
    speechSynthesis.speak(u);
  }
}
const keyboard = attachBraille(null);
async function initialize() {
  try {
    profile = await getProfile();
    if (!profile || profile.expires_at < Date.now()) {
      status.textContent =
        'Masuk saat terhubung terlebih dahulu agar kegiatan yang sesuai dapat disimpan di perangkat ini.';
      return;
    }
    const r = await fetch('/assets/catalog.json');
    if (!r.ok) throw Error();
    catalog = await r.json();
    lessons = catalog.lessons.filter((l) => profile.lesson_ids.includes(l.id));
    const settings = profile.settings;
    Object.assign(document.documentElement.dataset, {
      level: profile.level.toLowerCase(),
      contrast: settings.contrast,
      textScale: settings.text_scale,
      font: settings.font_family,
      audio: settings.audio_mode,
      focus: String(settings.focus_mode),
    });
    window.PijarasaDisplay?.apply(profile.display_scope);
    for (const lesson of lessons) {
      const option = document.createElement('option');
      option.value = lesson.id;
      option.textContent = lesson.title;
      document.querySelector('#offline-lessons').append(option);
    }
    document.querySelector('#offline-content').hidden = false;
    status.textContent =
      'Materi siap. Koneksi internet belum diperlukan untuk berlatih.';
    dictionary();
    await sync();
  } catch {
    status.textContent =
      'Materi belum lengkap tersimpan. Sambungkan internet dan buka aplikasi sekali lagi.';
  }
}
function dictionary() {
  const q = document
      .querySelector('#offline-search')
      .value.toLocaleLowerCase('id'),
    target = document.querySelector('#offline-dictionary');
  target.replaceChildren();
  for (const item of catalog.items
    .filter(
      (i) =>
        profile.lesson_ids.includes(i.lesson_id) &&
        i.label.toLocaleLowerCase('id').includes(q),
    )
    .slice(0, 24)) {
    const article = document.createElement('article');
    article.className = 'panel';
    const h = document.createElement('h3');
    h.textContent = item.label;
    const p = document.createElement('p');
    p.textContent = item.description_text;
    const note = document.createElement('p');
    note.className = 'hint';
    note.textContent = 'Media belum tersedia · Perlu ditinjau';
    const b = document.createElement('button');
    b.type = 'button';
    b.className = 'read-button';
    b.textContent = 'Bacakan ' + item.label;
    b.addEventListener('click', () =>
      speak(item.label + '. ' + item.description_text),
    );
    article.append(h, p, note, b);
    target.append(article);
  }
  if (!target.children.length) target.textContent = 'Kata belum ditemukan.';
}
function draw() {
  const item = items[index];
  if (!item) {
    document.querySelector('#offline-practice').hidden = true;
    status.textContent =
      'Putaran selesai. Jawaban tersimpan di perangkat; hasil akan dikirim ketika koneksi kembali.';
    return;
  }
  started = Date.now();
  done = false;
  keyboard.clear();
  document.querySelector('#offline-position').textContent =
    `Kegiatan ${index + 1} dari ${items.length}`;
  document.querySelector('#offline-question').textContent = item.label;
  document.querySelector('#offline-context').textContent = item.audio_text;
  document.querySelector('#offline-feedback').textContent = '';
  document.querySelector('#offline-next').hidden = true;
  const lesson = lessons.find((l) => l.id === item.lesson_id),
    choices = JSON.parse(item.options),
    options = document.querySelector('#offline-options');
  options.replaceChildren();
  document.querySelector('#offline-manual').hidden = lesson.slug !== 'isyarat';
  document.querySelector('#offline-answer-form').hidden =
    choices.length > 0 || lesson.slug === 'isyarat';
  document.querySelector('#offline-answer').value = '';
  document.querySelector('#offline-braille').hidden =
    lesson.practice_mode !== 'braille';
  document.querySelector('#offline-braille-hint').textContent =
    lesson.practice_mode === 'braille' ? patternHelp(item.correct_answer) : '';
  for (const option of choices) {
    const b = document.createElement('button');
    b.className = 'answer-option';
    b.type = 'button';
    b.textContent = option.label;
    b.addEventListener('click', () => answer(option.value, 'ketuk'));
    options.append(b);
  }
}
async function answer(value, method, manualCorrect) {
  if (busy || done) return;
  busy = true;
  try {
    const item = items[index],
      correct =
        method === 'manual'
          ? manualCorrect
          : String(value).trim().toLocaleLowerCase('id') ===
            item.correct_answer.trim().toLocaleLowerCase('id');
    await enqueue({
      id: crypto.randomUUID(),
      student_id: profile.student_id,
      item_id: item.id,
      method,
      answer: value,
      manual_correct: manualCorrect,
      seconds: Math.min(180, Math.round((Date.now() - started) / 1000)),
    });
    document.querySelector('#offline-feedback').textContent =
      (correct ? 'Jawaban tepat.' : 'Belum tepat. Kamu dapat mencoba lagi.') +
      ' Tersimpan di perangkat, belum dikirim ke server.';
    done = correct;
    started = Date.now();
    document.querySelector('#offline-next').hidden = false;
    await sync();
  } catch {
    document.querySelector('#offline-feedback').textContent =
      'Penyimpanan perangkat tidak tersedia. Jawaban belum tersimpan.';
  } finally {
    busy = false;
  }
}
async function sync() {
  if (!profile) return;
  try {
    const count = await synchronize(profile.student_id);
    const left = (await pending()).filter(
      (a) => a.student_id === profile.student_id,
    ).length;
    status.textContent = count
      ? `${count} jawaban berhasil dikirim. ${left} masih menunggu.`
      : `${left} jawaban menunggu koneksi dan akun siswa yang sama.`;
  } catch {}
}
document.querySelector('#offline-start').addEventListener('click', () => {
  items = catalog.items
    .filter(
      (i) => i.lesson_id === document.querySelector('#offline-lessons').value,
    )
    .slice(0, profile.settings.items_per_round);
  index = 0;
  document.querySelector('#offline-practice').hidden = false;
  draw();
});
document
  .querySelector('#offline-answer-form')
  .addEventListener('submit', (e) => {
    e.preventDefault();
    answer(document.querySelector('#offline-answer').value, 'ketuk');
  });
document
  .querySelector('#offline-yes')
  .addEventListener('click', () => answer('', 'manual', true));
document
  .querySelector('#offline-no')
  .addEventListener('click', () => answer('', 'manual', false));
document
  .querySelector('#offline-check-braille')
  .addEventListener('click', () => {
    const value = keyboard.answer();
    if (!value) {
      document.querySelector('#offline-feedback').textContent = 'Susun jawaban dengan papan Braille terlebih dahulu. Pastikan pola titik dikenali.';
      return;
    }
    answer(resolveBrailleAnswer(value, JSON.parse(items[index].options || '[]')), 'braille');
  });
document.querySelector('#offline-next').addEventListener('click', () => {
  index++;
  draw();
});
document
  .querySelector('#offline-read')
  .addEventListener('click', () =>
    speak(
      [
        items[index].audio_text,
        items[index].label,
        ...JSON.parse(items[index].options).map((o) => o.label),
      ].join('. '),
    ),
  );
document.querySelector('#offline-search').addEventListener('input', dictionary);
document
  .querySelector('#offline-audio')
  .addEventListener('click', () =>
    speak(
      status.textContent +
        ' Gunakan Tab untuk berpindah dan Enter untuk memilih.',
    ),
  );
window.addEventListener('online', sync);
initialize();
