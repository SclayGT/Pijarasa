<section class="narrow panel"><div class="center"><p class="eyebrow">SELAMAT DATANG KEMBALI</p><h1>Ayo masuk.</h1><p>Masukkan kode kelas dan PIN dari guru.</p></div><form method="post" action="/masuk-siswa"><?= csrf() ?><label>Kode kelas<input name="class_code" autocomplete="off" autocapitalize="characters" required maxlength="8" aria-describedby="code-help"></label><p id="code-help" class="hint">Minta guru membacakan atau menuliskan kode kelasmu.</p><button type="button" class="read-button" id="read-code">Bacakan kode kelas</button><label>PIN empat angka<input id="student-pin" type="password" name="pin" inputmode="numeric" pattern="[0-9]{4}" maxlength="4" autocomplete="off" required></label><div class="keypad" aria-label="Papan angka PIN"><?php foreach (
    [1, 2, 3, 4, 5, 6, 7, 8, 9, 'hapus', 0, 'bersihkan']
    as $key
): ?><button type="button" data-key="<?= e($key) ?>" aria-label="<?= is_int(
    $key,
)
    ? 'Angka ' . $key
    : ucfirst($key) . ' PIN' ?>"><?= is_int($key)
    ? $key
    : ucfirst(
        $key,
    ) ?></button><?php endforeach; ?></div><button type="submit" class="button full">Masuk dan belajar</button></form></section><script type="module" src="/assets/login.js"></script>
