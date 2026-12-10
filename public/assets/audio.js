import { saveAttempt } from './attempts.js';
import { speak, settings } from './app.js';
import { attachBraille, resolveBrailleAnswer } from './braille.js';
const data = JSON.parse(document.querySelector('#audio-data').textContent),
  question = document.querySelector('#audio-question'),
  context = document.querySelector('#audio-text'),
  options = document.querySelector('#audio-options'),
  state = document.querySelector('#voice-state'),
  feedback = document.querySelector('#audio-feedback'),
  next = document.querySelector('#audio-next'),
  mic = document.querySelector('#voice-start'),
  micStop = document.querySelector('#voice-stop'),
  confirm = document.querySelector('#voice-confirm'),
  keyboard = attachBraille(settings.voice_guide ? speak : null);
const Recognition = window.SpeechRecognition || window.webkitSpeechRecognition;
let aliases = {};
fetch('/assets/voice-aliases.json')
  .then((r) => r.json())
  .then((a) => (aliases = a))
  .catch(() => {
    state.textContent =
      'Pengenalan pilihan suara belum siap. Gunakan tombol jawaban.';
  });
let index = 0,
  correctCount = 0,
  rate = 1,
  started = Date.now(),
  recognizer = null,
  retries = 0,
  pending = null,
  phase = 'answer',
  busy = false,
  finished = false,
  micActive = false;
function currentOptions() {
  const choices = JSON.parse(data.items[index].options);
  return choices.length
    ? choices
    : /^[a-z0-9]$/i.test(data.items[index].correct_answer)
      ? [
          {
            value: data.items[index].correct_answer,
            label: data.items[index].correct_answer,
          },
        ]
      : [];
}
function text() {
  return [
    data.items[index].audio_text,
    data.items[index].label,
    ...currentOptions().map((o) => o.label),
  ].join('. ');
}
function tone() {
  try {
    const Audio = window.AudioContext || window.webkitAudioContext;
    const ctx = new Audio(),
      osc = ctx.createOscillator(),
      gain = ctx.createGain();
    osc.type = 'sine';
    osc.frequency.value = 550;
    gain.gain.value = 0.08;
    osc.connect(gain);
    gain.connect(ctx.destination);
    osc.start();
    osc.stop(ctx.currentTime + 0.08);
    osc.onended = () => ctx.close();
  } catch {}
}
function stopMic() {
  recognizer?.abort();
  recognizer = null;
  micActive = false;
  micStop.hidden = true;
  mic.disabled = finished;
}
function draw() {
  stopMic();
  finished = false;
  const item = data.items[index];
  if (!item) {
    document.querySelector('#audio-practice').hidden = true;
    document.querySelector('#audio-result').hidden = false;
    document.querySelector('#audio-summary').textContent =
      `${correctCount} dari ${data.items.length} jawaban tepat.`;
    return;
  }
  started = Date.now();
  retries = 0;
  pending = null;
  phase = 'answer';
  confirm.hidden = true;
  next.hidden = true;
  feedback.textContent = '';
  question.textContent = item.label;
  context.textContent = item.audio_text;
  document.querySelector('#audio-position').textContent =
    `Pertanyaan ${index + 1} dari ${data.items.length}`;
  options.replaceChildren();
  for (const [i, o] of currentOptions().entries()) {
    const b = document.createElement('button');
    b.type = 'button';
    b.className = 'answer-option';
    b.textContent = o.label;
    b.setAttribute('aria-keyshortcuts', String(i + 1));
    b.addEventListener('click', () => submit(o.value, 'ketuk'));
    options.append(b);
  }
  document.querySelector('#audio-answer').value = '';
  keyboard?.clear();
  const voiceAvailable = !!Recognition && currentOptions().length > 0;
  mic.disabled = !voiceAvailable;
  state.textContent = voiceAvailable
    ? 'Tekan untuk bicara. Tombol angka 1–4 juga dapat digunakan.'
    : currentOptions().length
      ? 'Browser ini belum mendukung pengenalan suara. Gunakan tombol jawaban.'
      : 'Dengarkan dikte, lalu ketik atau susun jawaban dengan Braille.';
  if (index) question.focus();
}
function play(auto = true) {
  stopMic();
  speak(text(), rate, () => {
    if (
      auto &&
      settings.voice_answer === 'auto' &&
      currentOptions().length &&
      !finished
    )
      begin();
  });
}
function match(raw) {
  const clean = raw
    .toLocaleLowerCase('id')
    .trim()
    .replace(/[.,!?]+$/, '')
    .replace(/^(jawaban saya|saya pilih|pilihan|opsi|huruf)\s+/, '');
  const numbers = {
    nol: '0',
    satu: '1',
    dua: '2',
    tiga: '3',
    empat: '4',
    lima: '5',
    enam: '6',
    tujuh: '7',
    delapan: '8',
    sembilan: '9',
    sepuluh: '10',
  };
  for (const o of currentOptions()) {
    if (
      o.value.toLowerCase() === clean ||
      aliases[o.value]?.includes(clean) ||
      numbers[clean] === o.value
    )
      return o.value;
  }
  return null;
}
function failure(message) {
  retries++;
  state.textContent =
    message +
    (retries >= 3
      ? ' Gunakan tombol jawaban, papan ketik, atau Braille.'
      : ' Coba tekan tombol bicara lagi.');
  if (retries >= 3) mic.disabled = true;
}
function listen() {
  if (!Recognition || micActive || finished || retries >= 3) return;
  recognizer = new Recognition();
  recognizer.lang = 'id-ID';
  recognizer.interimResults = false;
  recognizer.maxAlternatives = 3;
  recognizer.continuous = false;
  micActive = true;
  mic.disabled = true;
  micStop.hidden = false;
  recognizer.onstart = () => {
    tone();
    state.textContent =
      phase === 'confirm'
        ? 'Mikrofon aktif. Katakan Ya atau Ulangi.'
        : 'Mikrofon aktif. Sebutkan huruf atau angka yang menjadi jawabanmu.';
  };
  recognizer.onend = () => {
    micActive = false;
    micStop.hidden = true;
    mic.disabled = finished || retries >= 3;
  };
  recognizer.onerror = (e) => {
    if (e.error === 'aborted') return;
    failure(
      e.error === 'not-allowed'
        ? 'Izin mikrofon belum diberikan.'
        : 'Suara belum dapat dikenali.',
    );
  };
  recognizer.onresult = (e) => {
    const raw = e.results[0][0].transcript.trim();
    micActive = false;
    state.textContent = 'Terdengar: ' + raw;
    if (phase === 'confirm') {
      const v = raw
        .toLowerCase()
        .replace(/[.,!?]/g, '')
        .trim();
      if (['ya', 'iya', 'benar', 'betul'].includes(v)) submit(pending, 'suara');
      else if (['ulangi', 'ulang', 'tidak'].includes(v)) repeatAnswer();
      else failure('Konfirmasi belum dikenali. Pilih Ya atau Ulangi.');
      return;
    }
    const answer = match(raw);
    if (!answer) {
      failure('Jawaban belum cocok dengan pilihan yang tersedia.');
      return;
    }
    pending = answer;
    phase = 'confirm';
    confirm.hidden = false;
    const prompt = `Kamu menjawab ${answer}. Benar? Katakan Ya atau Ulangi, atau gunakan tombol konfirmasi.`;
    document.querySelector('#voice-confirm-text').textContent = prompt;
    speak(prompt, rate, () => {
      if (settings.voice_answer === 'auto') listen();
    });
  };
  try {
    recognizer.start();
  } catch {
    micActive = false;
    failure('Mikrofon belum dapat dimulai.');
  }
}
function begin() {
  if (!Recognition || finished || !currentOptions().length || retries >= 3)
    return;
  speak(
    'Browser akan meminta izin mikrofon. Izinkan untuk menjawab dengan suara. Pengenalan dapat diproses oleh layanan penyedia browser. Kamu juga dapat menjawab dengan tombol.',
    rate,
    listen,
  );
}
function repeatAnswer() {
  pending = null;
  phase = 'answer';
  confirm.hidden = true;
  state.textContent = 'Silakan jawab kembali.';
  if (settings.voice_answer === 'auto') begin();
}
async function submit(answer, method) {
  if (busy || finished) return;
  stopMic();
  busy = true;
  options.querySelectorAll('button').forEach((b) => (b.disabled = true));
  try {
    const result = await saveAttempt(
      {
        id: crypto.randomUUID(),
        student_id: data.student_id,
        item_id: data.items[index].id,
        method,
        answer,
        seconds: Math.round((Date.now() - started) / 1000),
      },
      data.items[index],
    );
    if (result.correct) correctCount++;
    finished = result.correct;
    pending = null;
    phase = 'answer';
    confirm.hidden = true;
    if (!result.correct)
      options.querySelectorAll('button').forEach((b) => (b.disabled = false));
    feedback.textContent =
      (result.correct ? data.copy.success : data.copy.retry) +
      (document.documentElement.dataset.level === 'sd'
        ? ''
        : ' ' + result.explanation);
    state.textContent = result.offline
      ? 'Jawaban tersimpan di perangkat, menunggu koneksi.'
      : 'Jawaban tersimpan. Pilih pertanyaan berikutnya saat siap.';
    if (settings.voice_guide) speak(feedback.textContent);
    navigator.vibrate?.(result.correct ? 60 : [30, 60, 30]);
    next.hidden = false;
    mic.disabled = result.correct || !Recognition;
    started = Date.now();
    if (result.correct) next.focus();
  } catch {
    feedback.textContent =
      'Jawaban belum tersimpan. Periksa koneksi dan coba lagi.';
    options.querySelectorAll('button').forEach((b) => (b.disabled = false));
  } finally {
    busy = false;
  }
}
document.querySelector('#audio-play').addEventListener('click', () => play());
document
  .querySelector('#audio-repeat')
  .addEventListener('click', () => play(false));
document.querySelector('#audio-pause').addEventListener('click', () => {
  if (!('speechSynthesis' in window)) {
    state.textContent = 'Suara tidak didukung. Baca teks pertanyaan.';
    return;
  }
  speechSynthesis.paused ? speechSynthesis.resume() : speechSynthesis.pause();
});
document.querySelector('#audio-slow').addEventListener('click', (e) => {
  rate = rate === 1 ? 0.75 : 1;
  e.currentTarget.setAttribute('aria-pressed', String(rate !== 1));
  e.currentTarget.textContent =
    rate === 1 ? 'Lebih pelan' : 'Kecepatan pelan aktif';
});
mic.addEventListener('click', () => (phase === 'confirm' ? listen() : begin()));
micStop.addEventListener('click', () => {
  stopMic();
  state.textContent = 'Mikrofon dihentikan.';
});
document
  .querySelector('#confirm-yes')
  .addEventListener('click', () => submit(pending, 'suara'));
document
  .querySelector('#confirm-repeat')
  .addEventListener('click', repeatAnswer);
next.addEventListener('click', () => {
  index++;
  draw();
});
document.querySelector('#audio-typed').addEventListener('submit', (e) => {
  e.preventDefault();
  submit(document.querySelector('#audio-answer').value, 'ketuk');
});
document
  .querySelector('#audio-use-braille')
  ?.addEventListener('click', () => {
    const answer = keyboard?.answer();
    if (!answer) {
      feedback.textContent = 'Susun jawaban dengan papan Braille terlebih dahulu. Pastikan pola titik dikenali.';
      return;
    }
    submit(resolveBrailleAnswer(answer, currentOptions()), 'braille');
  });
document.addEventListener('keydown', (e) => {
  if (
    e.repeat ||
    e.ctrlKey ||
    e.altKey ||
    e.metaKey ||
    ['INPUT', 'TEXTAREA', 'SELECT', 'BUTTON'].includes(e.target.tagName) ||
    e.target.closest('#braille-keyboard')
  )
    return;
  if (/^[1-4]$/.test(e.key) && currentOptions()[Number(e.key) - 1]) {
    e.preventDefault();
    submit(currentOptions()[Number(e.key) - 1].value, 'ketuk');
  }
  if (e.code === 'Space') {
    e.preventDefault();
    phase === 'confirm' ? listen() : begin();
  }
});
window.addEventListener('pagehide', () => {
  stopMic();
  window.speechSynthesis?.cancel();
});
document.addEventListener('visibilitychange', () => {
  if (document.hidden) stopMic();
});
draw();
