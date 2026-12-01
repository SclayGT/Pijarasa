const form = document.querySelector('#student-form'),
  one = document.querySelector('#step-one'),
  two = document.querySelector('#step-two');
const next = document.querySelector('#next-step'),
  back = document.querySelector('#previous-step');
next.hidden = false;
back.hidden = false;
two.hidden = true;
next.addEventListener('click', () => {
  for (const field of one.querySelectorAll('input,select'))
    if (!field.reportValidity()) return;
  two.hidden = false;
  one.hidden = true;
  two.querySelector('h2').setAttribute('tabindex', '-1');
  two.querySelector('h2').focus();
});
back.addEventListener('click', () => {
  two.hidden = true;
  one.hidden = false;
  one.querySelector('input').focus();
});
form.addEventListener('submit', () => {
  one.hidden = false;
  two.hidden = false;
});
let controller;
async function preview() {
  controller?.abort();
  controller = new AbortController();
  try {
    const r = await fetch('/api/penyesuaian', {
      method: 'POST',
      body: new FormData(form),
      signal: controller.signal,
    });
    if (!r.ok) throw Error();
    const s = await r.json();
    for (const el of document.querySelectorAll('[data-state]'))
      el.textContent = s[el.dataset.state]
        ? 'Aktif otomatis'
        : 'Nonaktif otomatis';
    const scales = { normal: 'standar', large: 'besar', xl: 'sangat besar' };
    document.querySelector('#preview-summary').textContent =
      `Ukuran teks ${scales[s.text_scale]}, ${s.items_per_round} kegiatan per putaran, sesi ${s.session_minutes} menit.`;
  } catch (e) {
    if (e.name !== 'AbortError')
      document.querySelector('#preview-summary').textContent =
        'Pratinjau belum dapat dimuat. Pengaturan akan dihitung saat disimpan.';
  }
}
form.addEventListener('change', preview);
