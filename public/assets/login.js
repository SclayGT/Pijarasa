import { speak, announce } from './app.js';
const pin = document.querySelector('#student-pin');
document.querySelectorAll('[data-key]').forEach((button) =>
  button.addEventListener('click', () => {
    const key = button.dataset.key;
    if (key === 'hapus') pin.value = pin.value.slice(0, -1);
    else if (key === 'bersihkan') pin.value = '';
    else if (pin.value.length < 4) pin.value += key;
    announce(`${pin.value.length} dari 4 angka PIN terisi.`);
  }),
);
document
  .querySelector('#read-code')
  .addEventListener('click', () =>
    speak(
      'Kode kelas: ' +
        (document
          .querySelector('[name=class_code]')
          .value.split('')
          .join(', ') || 'belum diisi'),
    ),
  );
