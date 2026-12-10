export const patterns = {
  a: '1',
  b: '12',
  c: '14',
  d: '145',
  e: '15',
  f: '124',
  g: '1245',
  h: '125',
  i: '24',
  j: '245',
  k: '13',
  l: '123',
  m: '134',
  n: '1345',
  o: '135',
  p: '1234',
  q: '12345',
  r: '1235',
  s: '234',
  t: '2345',
  u: '136',
  v: '1236',
  w: '2456',
  x: '1346',
  y: '13456',
  z: '1356',
  ',': '2',
  ';': '23',
  ':': '25',
  '.': '256',
  '?': '236',
  '!': '2356',
  '-': '36',
};
export class BrailleBuffer {
  constructor() {
    this.text = '';
    this.numeric = false;
  }
  accept(dots) {
    const key = [...new Set(dots.map(Number))].sort((a, b) => a - b).join('');
    if (key === '3456') {
      this.numeric = true;
      return {
        notice: 'Tanda angka. Masukkan pola a sampai j untuk angka 1 sampai 0.',
      };
    }
    if (key === '56') {
      this.numeric = false;
      return { notice: 'Kembali ke huruf.' };
    }
    let char = Object.keys(patterns).find((c) => patterns[c] === key);
    if (!char)
      return { error: 'Pola belum dikenali. Pilih titik dan coba lagi.' };
    if (this.numeric && 'abcdefghij'.includes(char))
      char = String(('abcdefghij'.indexOf(char) + 1) % 10);
    else if (/[a-z]/.test(char)) this.numeric = false;
    this.text += char;
    return { char, notice: 'Ditambahkan: ' + char };
  }
  space() {
    this.text += ' ';
    this.numeric = false;
  }
  clear() {
    this.text = '';
    this.numeric = false;
  }
  backspace() {
    this.text = this.text.slice(0, -1);
    this.numeric = false;
  }
}
export function patternHelp(text) {
  let numeric = false;
  const result = [];
  for (const char of text.toLowerCase()) {
    if (char === ' ') {
      result.push('spasi');
      numeric = false;
      continue;
    }
    if (/\d/.test(char)) {
      if (!numeric) result.push('tanda angka: 3456');
      numeric = true;
      result.push(char + ': ' + patterns['jabcdefghi'[Number(char)]]);
    } else {
      if (numeric && /[a-z]/.test(char)) result.push('tanda huruf: 56');
      numeric = false;
      result.push(char + ': ' + (patterns[char] || 'belum tersedia'));
    }
  }
  return result.join('; ');
}
export function resolveBrailleAnswer(text, options = []) {
  const clean = (value) => String(value).trim().toLocaleLowerCase('id').replace(/\s+/g, ' ');
  const answer = clean(text);
  const matches = options.filter((option) => {
    const label = clean(option.label);
    const value = clean(option.value);
    const withoutPrefix = label.startsWith(value + '.') || label.startsWith(value + ')')
      ? label.slice(value.length + 1).trim() : label;
    return answer === value || answer === label || answer === withoutPrefix;
  });
  return matches.length === 1 ? matches[0].value : text.trim();
}
export function attachBraille(speak) {
  const root = document.querySelector('#braille-keyboard');
  if (!root) return null;
  const buffer = new BrailleBuffer(),
    pressed = new Set(),
    chord = new Set(),
    selected = new Set(),
    map = { f: 1, d: 2, s: 3, j: 4, k: 5, l: 6 },
    output = document.querySelector('#braille-output'),
    status = document.querySelector('#braille-status');
  function render() {
    output.value = buffer.text;
    for (const button of root.querySelectorAll('[data-dot]'))
      button.setAttribute(
        'aria-pressed',
        String(selected.has(Number(button.dataset.dot))),
      );
  }
  function commit(dots) {
    const result = buffer.accept(dots);
    status.textContent = result.error || result.notice;
    if (result.char) navigator.vibrate?.(35);
    speak?.(status.textContent);
    selected.clear();
    render();
    return !result.error;
  }
  root.querySelectorAll('[data-dot]').forEach((button) =>
    button.addEventListener('click', () => {
      const dot = Number(button.dataset.dot);
      selected.has(dot) ? selected.delete(dot) : selected.add(dot);
      render();
    }),
  );
  root.addEventListener('keydown', (e) => {
    const key = e.key.toLowerCase();
    if (
      !map[key] ||
      e.ctrlKey ||
      e.altKey ||
      e.metaKey ||
      e.target.tagName === 'TEXTAREA'
    )
      return;
    e.preventDefault();
    if (e.repeat) return;
    pressed.add(key);
    chord.add(map[key]);
    selected.add(map[key]);
    render();
  });
  root.addEventListener('keyup', (e) => {
    const key = e.key.toLowerCase();
    if (!pressed.has(key)) return;
    e.preventDefault();
    pressed.delete(key);
    if (!pressed.size) {
      commit([...chord]);
      chord.clear();
    }
  });
  window.addEventListener('blur', () => {
    pressed.clear();
    chord.clear();
    selected.clear();
    render();
  });
  document
    .querySelector('#braille-insert')
    .addEventListener('click', () => commit([...selected]));
  document.querySelector('#braille-space').addEventListener('click', () => {
    buffer.space();
    status.textContent = 'Spasi ditambahkan.';
    render();
  });
  document.querySelector('#braille-backspace').addEventListener('click', () => {
    buffer.backspace();
    status.textContent = 'Huruf terakhir dihapus.';
    render();
  });
  document.querySelector('#braille-clear').addEventListener('click', () => {
    buffer.clear();
    selected.clear();
    status.textContent = 'Jawaban dibersihkan.';
    render();
  });
  return {
    buffer,
    answer() {
      if (pressed.size) {
        status.textContent = 'Lepaskan tombol titik sebelum memeriksa jawaban.';
        return null;
      }
      if (selected.size && !commit([...selected])) return null;
      return buffer.text.trim();
    },
    clear() {
      buffer.clear();
      selected.clear();
      status.textContent = 'Belum ada pola.';
      render();
    },
  };
}
