import { saveAttempt } from './attempts.js';
import { speak, settings } from './app.js';
import { attachBraille, patternHelp } from './braille.js';
const data = JSON.parse(document.querySelector('#braille-data').textContent),
  keyboard = attachBraille(settings.voice_guide ? speak : null),
  feedback = document.querySelector('#braille-feedback'),
  next = document.querySelector('#braille-next'),
  check = document.querySelector('#braille-check');
let index = 0,
  correct = 0,
  started = Date.now(),
  busy = false;
function draw() {
  const item = data.items[index];
  if (!item) {
    document.querySelector('#braille-practice').hidden = true;
    document.querySelector('#braille-result').hidden = false;
    document.querySelector('#braille-summary').textContent =
      `${correct} dari ${data.items.length} jawaban tepat.`;
    return;
  }
  keyboard.clear();
  started = Date.now();
  document.querySelector('#braille-position').textContent =
    `Kegiatan ${index + 1} dari ${data.items.length}`;
  document.querySelector('#braille-target').textContent = item.label;
  document.querySelector('#braille-instruction').textContent = item.audio_text;
  document.querySelector('#braille-pattern-help').textContent = patternHelp(
    item.correct_answer,
  );
  feedback.textContent = '';
  next.hidden = true;
  check.disabled = false;
  if (index) document.querySelector('#braille-target').focus();
}
check.addEventListener('click', async () => {
  if (busy) return;
  if (!keyboard.buffer.text) {
    feedback.textContent =
      'Susun jawaban dengan papan Braille terlebih dahulu.';
    return;
  }
  busy = true;
  check.disabled = true;
  try {
    const result = await saveAttempt(
      {
        id: crypto.randomUUID(),
        student_id: data.student_id,
        item_id: data.items[index].id,
        method: 'braille',
        answer: keyboard.buffer.text.trim(),
        seconds: Math.round((Date.now() - started) / 1000),
      },
      data.items[index],
    );
    if (result.correct) correct++;
    feedback.textContent = result.correct ? data.copy.success : data.copy.retry;
    feedback.textContent += result.offline
      ? ' Tersimpan di perangkat, menunggu koneksi.'
      : '';
    if (settings.voice_guide) speak(feedback.textContent);
    navigator.vibrate?.(result.correct ? 60 : [30, 60, 30]);
    next.hidden = false;
    check.disabled = result.correct;
    started = Date.now();
    if (result.correct) next.focus();
  } catch {
    feedback.textContent =
      'Jawaban belum tersimpan. Periksa koneksi dan coba lagi.';
    check.disabled = false;
  } finally {
    busy = false;
  }
});
next.addEventListener('click', () => {
  index++;
  draw();
});
document
  .querySelector('#braille-read')
  .addEventListener('click', () => speak(data.items[index].audio_text));
draw();
