import './navigation.js';
import { saveProfile, pending, clearDevice } from './offline-store.js';
import { synchronize } from './attempts.js';
export const settings = JSON.parse(
  document.querySelector('#resolved-settings')?.textContent || '{}',
);
let guide =
  settings.audio_mode === 'full' ? settings.voice_guide !== false : true;
export function speak(text, rate = 1, onend = null) {
  const transcript = document.querySelector('#audio-transcript');
  transcript.hidden = false;
  document.querySelector('#spoken-text').textContent = text;
  if (!('speechSynthesis' in window) || !guide) {
    onend?.();
    return;
  }
  speechSynthesis.cancel();
  const utterance = new SpeechSynthesisUtterance(text);
  utterance.lang = 'id-ID';
  utterance.rate = rate;
  utterance.onend = () => onend?.();
  utterance.onerror = () => onend?.();
  speechSynthesis.speak(utterance);
}
export function announce(text) {
  document.querySelector('#live-feedback').textContent = text;
}
document.querySelector('#audio-mode').addEventListener('click', (e) => {
  const active = e.currentTarget.getAttribute('aria-pressed') !== 'true';
  e.currentTarget.setAttribute('aria-pressed', String(active));
  if (active) {
    guide = true;
    speak(
      'Mode audio aktif. Gunakan Tab untuk berpindah dan Enter untuk memilih. ' +
        document.querySelector('h1')?.textContent,
    );
  } else {
    window.speechSynthesis?.cancel();
    document.querySelector('#audio-transcript').hidden = true;
  }
});
document
  .querySelector('#stop-speaking')
  .addEventListener('click', () => window.speechSynthesis?.cancel());
document.querySelector('#voice-guide').addEventListener('click', (e) => {
  guide = !guide;
  e.currentTarget.setAttribute('aria-pressed', String(guide));
  e.currentTarget.textContent = guide
    ? 'Panduan suara aktif'
    : 'Panduan suara nonaktif';
  if (!guide) window.speechSynthesis?.cancel();
});
document.querySelector('#accessibility-open').addEventListener('click', (e) => {
  const panel = document.querySelector('#accessibility');
  panel.hidden = !panel.hidden;
  e.currentTarget.setAttribute('aria-expanded', String(!panel.hidden));
});
for (const [id, attr] of [
  ['text-scale', 'textScale'],
  ['contrast', 'contrast'],
  ['color-mode', 'colorMode'],
]) {
  const select = document.getElementById(id);
  select.value =
    document.documentElement.dataset[attr] ||
    (id === 'color-mode' ? 'light' : 'normal');
  select.addEventListener('change', () => {
    document.documentElement.dataset[attr] = select.value;
    if (!window.PijarasaDisplay?.save(attr, select.value)) {
      announce('Pilihan diterapkan, tetapi browser tidak mengizinkan penyimpanan tampilan.');
    }
  });
}
const narratedLinks = new Set();
if (settings.read_aloud)
  document
    .querySelectorAll('main p, main h1, main h2, main h3')
    .forEach((block) => {
      if (!block.textContent.trim()) return;
      const link = block.closest('a');
      if (link && narratedLinks.has(link)) return;
      if (link) narratedLinks.add(link);
      const readingBlock = link || block;
      const button = document.createElement('button');
      button.type = 'button';
      button.className = 'read-button';
      button.textContent = 'Bacakan';
      button.setAttribute(
        'aria-label',
        'Bacakan: ' + readingBlock.textContent.slice(0, 90),
      );
      button.addEventListener('click', () => {
        if (link || block.querySelector('a,button,input,select,textarea') ||
            !settings.word_highlight || !('speechSynthesis' in window))
          return speak(readingBlock.textContent);
        const text = block.textContent;
        block.replaceChildren(
          ...text.split(/(\s+)/).map((word) => {
            const span = document.createElement('span');
            span.textContent = word;
            return span;
          }),
        );
        document.querySelector('#audio-transcript').hidden = false;
        document.querySelector('#spoken-text').textContent = text;
        speechSynthesis.cancel();
        const u = new SpeechSynthesisUtterance(text);
        u.lang = 'id-ID';
        u.onboundary = (e) => {
          let at = 0;
          for (const span of block.children) {
            span.classList.toggle(
              'highlight',
              e.charIndex >= at && e.charIndex < at + span.textContent.length,
            );
            at += span.textContent.length;
          }
        };
        u.onend = () =>
          block
            .querySelectorAll('.highlight')
            .forEach((s) => s.classList.remove('highlight'));
        speechSynthesis.speak(u);
      });
      (block.closest('a,.camera-frame') || block).after(button);
    });

if ('serviceWorker' in navigator)
  window.addEventListener('load', () =>
    navigator.serviceWorker
      .register('/sw.js')
      .catch(() =>
        announce('Penyimpanan materi offline belum tersedia di browser ini.'),
      ),
  );
const offlineProfile = JSON.parse(
  document.querySelector('#offline-profile')?.textContent || 'null',
);
if (offlineProfile) {
  saveProfile(offlineProfile).catch(() =>
    announce(
      'Penyimpanan perangkat tidak tersedia. Tetap gunakan koneksi saat berlatih.',
    ),
  );
  const sync = async () => {
    try {
      const count = await synchronize(offlineProfile.student_id);
      const left = (await pending()).filter(
        (a) => a.student_id === offlineProfile.student_id,
      ).length;
      const label = document.querySelector('#sync-status');
      label.textContent = count
        ? `${count} jawaban tersinkron. ${left} masih menunggu.`
        : left
          ? `${left} jawaban tersimpan di perangkat, menunggu koneksi.`
          : '';
    } catch {}
  };
  window.addEventListener('online', sync);
  sync();
}
for (const form of document.querySelectorAll('form[action="/keluar"]'))
  form.addEventListener('submit', async (e) => {
    e.preventDefault();
    try {
      const count = (await pending()).length;
      if (
        count &&
        !window.confirm(
          `Ada ${count} jawaban yang belum dikirim. Keluar akan menghapus jawaban tersebut dari perangkat. Tetap keluar?`,
        )
      )
        return;
      await clearDevice();
    } catch {}
    form.submit();
  });
