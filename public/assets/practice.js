import { saveAttempt } from './attempts.js';
import { speak, settings } from './app.js';
const data = JSON.parse(document.querySelector('#lesson-data').textContent),
  items = data.items;
let index = 0,
  correctCount = 0,
  started = Date.now(),
  busy = false;
const title = document.querySelector('#question-title'),
  context = document.querySelector('#question-context'),
  options = document.querySelector('#answer-options'),
  input = document.querySelector('#typed-answer'),
  feedback = document.querySelector('#answer-feedback'),
  next = document.querySelector('#next-question'),
  form = document.querySelector('#answer-form');
function draw() {
  const item = items[index];
  if (!item) {
    document.querySelector('#question-area').hidden = true;
    document.querySelector('#round-result').hidden = false;
    document.querySelector('#result-summary').textContent =
      `${correctCount} dari ${items.length} jawaban tepat. Kamu bisa mengulang kapan saja.`;
    return;
  }
  started = Date.now();
  title.textContent = item.label;
  context.textContent = item.audio_text;
  document.querySelector('#round-position').textContent =
    `Kegiatan ${index + 1} dari ${items.length}`;
  feedback.textContent = '';
  next.hidden = true;
  form.hidden = false;
  input.value = '';
  options.replaceChildren();
  const choices = JSON.parse(item.options);
  input.hidden = choices.length > 0;
  input.required = choices.length === 0;
  document.querySelector('#answer-label').hidden = choices.length > 0;
  document.querySelector('#check-answer').hidden = choices.length > 0;
  for (const choice of choices) {
    const button = document.createElement('button');
    button.type = 'button';
    button.className = 'answer-option';
    button.textContent = choice.label;
    button.addEventListener('click', () => submit(choice.value));
    options.append(button);
  }
  if (index > 0) title.focus();
}
async function submit(answer) {
  if (busy) return;
  busy = true;
  form.querySelectorAll('button').forEach((b) => (b.disabled = true));
  try {
    const payload = {
      id: crypto.randomUUID(),
      student_id: data.student_id,
      item_id: items[index].id,
      answer,
      method: 'ketuk',
      seconds: Math.min(180, Math.round((Date.now() - started) / 1000)),
    };
    const result = await saveAttempt(payload, items[index]);
    if (result.correct) correctCount++;
    feedback.textContent =
      (result.correct ? data.copy.success : data.copy.retry) +
      (document.documentElement.dataset.level === 'sd'
        ? ''
        : ' ' + result.explanation);
    form.hidden = result.correct;
    started = Date.now();
    next.hidden = false;
    if (result.correct) next.focus();
    document.querySelector('#save-status').textContent = result.offline
      ? 'Jawaban tersimpan di perangkat dan akan dikirim saat terhubung.'
      : 'Progres tersimpan.';
  } catch (e) {
    feedback.textContent = e.message;
  } finally {
    busy = false;
    form.querySelectorAll('button').forEach((b) => (b.disabled = false));
  }
}
form.addEventListener('submit', (e) => {
  e.preventDefault();
  submit(input.value);
});
next.addEventListener('click', () => {
  index++;
  draw();
});
document
  .querySelector('#read-question')
  .addEventListener('click', () =>
    speak(context.textContent + ' ' + title.textContent),
  );
if (settings.focus_mode) {
  const end = Date.now() + settings.session_minutes * 60000;
  const timer = document.querySelector('#session-timer');
  const tick = setInterval(() => {
    const left = Math.max(0, Math.ceil((end - Date.now()) / 1000));
    timer.textContent = left
      ? `Sisa waktu ${Math.floor(left / 60)}:${String(left % 60).padStart(2, '0')}`
      : 'Waktunya istirahat. Kamu boleh menyelesaikan soal ini.';
    if (!left) clearInterval(tick);
  }, 1000);
}
draw();
