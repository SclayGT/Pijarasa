import { saveAttempt } from './attempts.js';
import { loadHands, loadClassifier } from './classifier.js';
const data = JSON.parse(document.querySelector('#sign-data').textContent),
  video = document.querySelector('#camera-video'),
  status = document.querySelector('#camera-status'),
  overlay = document.querySelector('#camera-overlay'),
  start = document.querySelector('#start-camera'),
  stop = document.querySelector('#stop-camera'),
  accept = document.querySelector('#accept-detection');
let index = 0,
  mastered = 0,
  stream,
  hands,
  classifier,
  active = false,
  frame,
  busy = false,
  started = Date.now(),
  prediction = null;
const grid = document.querySelector('#sign-grid'),
  next = document.querySelector('#sign-next'),
  feedback = document.querySelector('#sign-feedback');
for (const item of data.items) {
  const cell = document.createElement('span');
  cell.className = 'letter-cell';
  cell.textContent =
    item.label +
    ' · ' +
    (item.status === 'dikuasai' ? 'Dikuasai' : 'Belum dilatih');
  grid.append(cell);
}
function draw() {
  const item = data.items[index];
  if (!item) {
    shutdown();
    document.querySelector('#sign-practice').hidden = true;
    document.querySelector('#sign-result').hidden = false;
    document.querySelector('#sign-summary').textContent =
      `${mastered} dari ${data.items.length} materi ditandai sudah bisa. Latihan mandiri bukan validasi ketepatan BISINDO.`;
    return;
  }
  started = Date.now();
  document.querySelector('#sign-label').textContent = item.label;
  document.querySelector('#sign-description').textContent =
    item.description_text;
  const media = document.querySelector('#sign-media');
  media.replaceChildren();
  if (item.media_path) {
    const visual = document.createElement(
      /\.(mp4|webm)$/i.test(item.media_path) ? 'video' : 'img',
    );
    visual.src = '/media/' + item.id;
    if (visual.tagName === 'VIDEO') {
      visual.controls = true;
      visual.setAttribute('aria-label', 'Video contoh ' + item.label);
    } else {
      visual.alt = item.description_text;
    }
    visual.className = 'lesson-media';
    media.append(visual);
  } else {
    const note = document.createElement('p');
    note.className = 'hint';
    note.textContent = 'Media belum tersedia';
    media.append(note);
  }
  document.querySelector('#sign-position').textContent =
    `Materi ${index + 1} dari ${data.items.length}`;
  next.hidden = true;
  accept.hidden = true;
  prediction = null;
  feedback.textContent = '';
  document
    .querySelectorAll('#manual-yes,#manual-no')
    .forEach((b) => (b.disabled = false));
  if (index > 0) document.querySelector('#sign-label').focus();
}
function setStatus(text) {
  if (status.textContent !== text) status.textContent = text;
}
const lightCanvas = document.createElement('canvas');
lightCanvas.width = 8;
lightCanvas.height = 8;
const context = lightCanvas.getContext('2d', { willReadFrequently: true });
function onResults(results) {
  const landmarks = results.multiHandLandmarks?.[0];
  if (!landmarks) {
    prediction = null;
    accept.hidden = true;
    setStatus('Mencari tangan. Letakkan tangan di dalam bingkai.');
    return;
  }
  context.drawImage(video, 0, 0, 8, 8);
  const pixels = context.getImageData(0, 0, 8, 8).data;
  let light = 0;
  for (let i = 0; i < pixels.length; i += 4)
    light += (pixels[i] + pixels[i + 1] + pixels[i + 2]) / 3;
  light /= 64;
  if (light < 35) {
    setStatus('Cahaya terlalu redup. Coba tempat yang lebih terang.');
    accept.hidden = true;
    return;
  }
  if (
    landmarks.some((p) => p.x < 0.02 || p.x > 0.98 || p.y < 0.02 || p.y > 0.98)
  ) {
    setStatus('Sebagian tangan keluar bingkai. Geser sedikit ke tengah.');
    accept.hidden = true;
    return;
  }
  if (!classifier) {
    setStatus(
      'Tangan terdeteksi. Penilaian tetap mandiri karena model BISINDO belum tersedia.',
    );
    return;
  }
  try {
    prediction = classifier.predict(landmarks);
    const match =
      prediction.label.toLocaleLowerCase('id') ===
      data.items[index].correct_answer.toLocaleLowerCase('id');
    accept.hidden = !(match && prediction.confidence >= 0.85);
    if (!accept.hidden)
      setStatus(
        'Model mengenali jawaban yang sesuai. Konfirmasikan bersama pendamping.',
      );
    else if (match && prediction.confidence >= 0.65)
      setStatus(
        'Hampir sesuai menurut model. Pertahankan posisi dan coba lagi.',
      );
    else
      setStatus(
        'Tangan terdeteksi. Belum sesuai dengan target; coba lagi atau pilih penilaian mandiri.',
      );
  } catch {
    classifier = null;
    accept.hidden = true;
    setStatus(
      'Model belum dapat digunakan. Lanjutkan dengan penilaian mandiri.',
    );
  }
}
async function tick() {
  if (!active) return;
  try {
    await hands.send({ image: video });
  } catch {
    setStatus('Pelacakan berhenti. Gunakan penilaian mandiri.');
    shutdown();
    return;
  }
  frame = requestAnimationFrame(tick);
}
async function shutdown() {
  active = false;
  cancelAnimationFrame(frame);
  stream?.getTracks().forEach((t) => t.stop());
  stream = null;
  video.srcObject = null;
  if (hands) {
    await hands.close();
    hands = null;
  }
  classifier?.dispose();
  classifier = null;
  if (start) start.hidden = false;
  stop.hidden = true;
  overlay.hidden = false;
  accept.hidden = true;
}
start?.addEventListener('click', async () => {
  start.disabled = true;
  try {
    stream = await navigator.mediaDevices.getUserMedia({
      video: {
        facingMode: 'user',
        width: { ideal: 640 },
        height: { ideal: 480 },
      },
      audio: false,
    });
    video.srcObject = stream;
    await video.play();
    overlay.hidden = true;
    start.hidden = true;
    stop.hidden = false;
    setStatus('Menyiapkan pelacakan tangan.');
    hands = await loadHands(onResults);
    if (data.model_available) {
      try {
        classifier = await loadClassifier();
      } catch {
        classifier = null;
      }
    }
    active = true;
    tick();
  } catch (error) {
    await shutdown();
    setStatus(
      error.name === 'NotAllowedError'
        ? 'Izin kamera ditolak. Kamu tetap bisa berlatih dengan penilaian mandiri.'
        : 'Kamera atau pelacakan belum tersedia. Kamu tetap bisa menggunakan penilaian mandiri.',
    );
  } finally {
    start.disabled = false;
  }
});
stop.addEventListener('click', async () => {
  await shutdown();
  setStatus('Kamera mati.');
});
window.addEventListener('pagehide', shutdown);
document.addEventListener('visibilitychange', () => {
  if (document.hidden) shutdown();
});
async function save(correct, method = 'manual') {
  if (busy) return;
  busy = true;
  const payload = {
    id: crypto.randomUUID(),
    student_id: data.student_id,
    item_id: data.items[index].id,
    method,
    manual_correct: correct,
    answer: method === 'kamera' ? prediction?.label : '',
    confidence: method === 'kamera' ? prediction?.confidence : null,
    seconds: Math.round((Date.now() - started) / 1000),
  };
  try {
    const result = await saveAttempt(payload, data.items[index]);
    if (result.correct) mastered++;
    grid.children[index].textContent =
      data.items[index].label +
      ' · ' +
      (result.correct ? 'Sudah bisa' : 'Sedang berlatih');
    feedback.textContent = result.correct
      ? 'Tercatat. Kamu boleh lanjut.'
      : 'Tercatat. Kamu bisa mengulang bersama pendamping.';
    feedback.textContent += result.offline
      ? ' Tersimpan di perangkat, menunggu koneksi.'
      : '';
    next.hidden = false;
    document
      .querySelectorAll('#manual-yes,#manual-no')
      .forEach((b) => (b.disabled = true));
    accept.hidden = true;
    next.focus();
  } catch {
    feedback.textContent =
      'Hasil belum tersimpan. Periksa koneksi dan coba lagi.';
  } finally {
    busy = false;
  }
}
document
  .querySelector('#manual-yes')
  .addEventListener('click', () => save(true));
document
  .querySelector('#manual-no')
  .addEventListener('click', () => save(false));
accept.addEventListener('click', () => {
  if (prediction) save(true, 'kamera');
});
next.addEventListener('click', () => {
  index++;
  draw();
});
draw();
