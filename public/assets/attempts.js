import { enqueue, pending, remove } from './offline-store.js';
const normalized = (s) =>
  String(s ?? '')
    .trim()
    .toLocaleLowerCase('id')
    .replace(/\s+/g, ' ');
export async function saveAttempt(payload, item) {
  let response;
  try {
    response = await fetch('/api/percobaan', {
      method: 'POST',
      headers: {
        'Content-Type': 'application/json',
        'X-CSRF-Token':
          document.querySelector('meta[name=csrf-token]')?.content || '',
      },
      body: JSON.stringify(payload),
    });
  } catch (error) {
    if (!(error instanceof TypeError)) throw error;
    await enqueue(payload);
    const correct =
      payload.method === 'manual'
        ? payload.manual_correct === true
        : normalized(payload.answer) === normalized(item.correct_answer);
    return {
      correct,
      offline: true,
      saved: false,
      explanation: item.description_text,
    };
  }
  if (!response.ok) {
    throw Error(
      response.status === 419
        ? 'Sesi formulir berakhir. Muat ulang halaman sebelum mencoba lagi.'
        : 'Jawaban belum tersimpan. Pastikan akun yang aktif sesuai dan coba lagi.',
    );
  }
  if (!response.headers.get('content-type')?.includes('application/json'))
    throw Error('Masuk kembali dengan akun siswa untuk menyimpan jawaban.');
  return response.json();
}
export async function synchronize(studentId) {
  if (!navigator.onLine) return 0;
  const queue = (await pending()).filter(
    (attempt) => attempt.student_id === studentId,
  );
  if (!queue.length) return 0;
  const session = await fetch('/api/sesi', { cache: 'no-store' });
  if (
    !session.ok ||
    !session.headers.get('content-type')?.includes('application/json')
  )
    return 0;
  const identity = await session.json();
  if (identity.student_id !== studentId) return 0;
  let count = 0;
  for (const attempt of queue) {
    const response = await fetch('/api/percobaan', {
      method: 'POST',
      headers: {
        'Content-Type': 'application/json',
        'X-CSRF-Token': identity.csrf,
      },
      body: JSON.stringify(attempt),
    });
    if (
      !response.ok ||
      !response.headers.get('content-type')?.includes('application/json')
    )
      break;
    await response.json();
    await remove(attempt.id);
    count++;
  }
  return count;
}
