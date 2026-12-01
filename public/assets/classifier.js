function script(src) {
  return new Promise((resolve, reject) => {
    const el = document.createElement('script');
    el.src = src;
    el.onload = resolve;
    el.onerror = () =>
      reject(
        Error('Berkas pengenalan belum tersedia. Gunakan latihan mandiri.'),
      );
    document.head.append(el);
  });
}
export async function loadHands(onResults) {
  await script('/assets/vendor/hands/hands.js');
  const hands = new window.Hands({
    locateFile: (file) => '/assets/vendor/hands/' + file,
  });
  hands.setOptions({
    maxNumHands: 2,
    modelComplexity: 1,
    minDetectionConfidence: 0.6,
    minTrackingConfidence: 0.6,
  });
  hands.onResults(onResults);
  await hands.initialize();
  return hands;
}
export async function loadClassifier() {
  const exists = await fetch('/models/bisindo/model.json', { method: 'HEAD' });
  if (!exists.ok) return null;
  await script('/assets/vendor/tf.min.js');
  const [model, labels] = await Promise.all([
    window.tf.loadLayersModel('/models/bisindo/model.json'),
    fetch('/models/bisindo/labels.json').then((r) => {
      if (!r.ok) throw Error('Daftar label belum tersedia.');
      return r.json();
    }),
  ]);
  if (!Array.isArray(labels) || !labels.length)
    throw Error('Label model tidak valid.');
  return {
    predict(landmarks) {
      if (landmarks.length !== 21) return null;
      const origin = landmarks[0];
      const coords = landmarks.flatMap((p) => [
        p.x - origin.x,
        p.y - origin.y,
        p.z - origin.z,
      ]);
      const scale = Math.max(...coords.map(Math.abs), 0.001);
      const scores = window.tf.tidy(() =>
        Array.from(
          model
            .predict(
              window.tf.tensor2d([coords.map((x) => x / scale)], [1, 63]),
            )
            .dataSync(),
        ),
      );
      if (scores.length !== labels.length)
        throw Error('Dimensi keluaran model tidak cocok.');
      const best = scores.indexOf(Math.max(...scores));
      return { label: String(labels[best]), confidence: scores[best] };
    },
    dispose() {
      model.dispose();
    },
  };
}
