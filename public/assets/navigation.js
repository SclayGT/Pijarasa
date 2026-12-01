const toggle = document.querySelector('#nav-toggle');
const menu = document.querySelector('#main-nav');

if (toggle && menu) {
  const header = toggle.closest('header');
  const compact = window.matchMedia('(max-width: 950px)');

  function setOpen(open, restoreFocus = false) {
    toggle.setAttribute('aria-expanded', String(open));
    toggle.setAttribute('aria-label', open ? 'Tutup menu utama' : 'Buka menu utama');
    menu.hidden = compact.matches && !open;
    if (restoreFocus) toggle.focus();
  }

  function resize() {
    const focus = document.activeElement;
    toggle.hidden = !compact.matches;
    setOpen(false);
    if (compact.matches && menu.contains(focus)) toggle.focus();
    if (!compact.matches && focus === toggle) menu.querySelector('a')?.focus();
  }

  toggle.addEventListener('click', () => {
    setOpen(toggle.getAttribute('aria-expanded') !== 'true');
  });
  document.addEventListener('keydown', (event) => {
    if (event.key === 'Escape' && toggle.getAttribute('aria-expanded') === 'true') {
      event.preventDefault();
      setOpen(false, true);
    }
  });
  document.addEventListener('click', (event) => {
    if (compact.matches && !header.contains(event.target)) setOpen(false);
  });
  header.addEventListener('focusout', (event) => {
    if (event.relatedTarget && !header.contains(event.relatedTarget)) setOpen(false);
  });
  menu.addEventListener('click', (event) => {
    if (compact.matches && event.target.closest('a')) setOpen(false, true);
  });
  for (const link of menu.querySelectorAll('a')) {
    if (link.getAttribute('href') === window.location.pathname) {
      link.setAttribute('aria-current', 'page');
    }
  }
  compact.addEventListener('change', resize);
  resize();
}
