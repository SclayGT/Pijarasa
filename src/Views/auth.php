<section class="auth-layout"><div><p class="eyebrow">RUANG PENDAMPING</p><h1><?= $register
    ? 'Mulai dari<br>satu kelas.'
    : 'Senang bertemu<br>kembali.' ?></h1><p class="lead">Bantu setiap siswa menemukan<br>cara belajar yang nyaman.</p><div class="pijar pijar-read" aria-hidden="true"></div></div><form method="post" class="panel" action="<?= $register
    ? '/daftar-guru'
    : e($loginPath) ?>"><h2><?= e($title) ?></h2><?=
csrf(); ?><?php if (
    $register
): ?><label>Nama panggilan<input name="display_name" required maxlength="80" autocomplete="name"></label><?php endif;
?><label>Email<input type="email" name="email" required autocomplete="email"></label><label>Kata sandi<input type="password" name="password" required <?= $register
    ? 'minlength="12"'
    : '' ?> autocomplete="<?= $register
     ? 'new-password'
     : 'current-password' ?>"></label><?php if (
    $register
): ?><p class="hint">Gunakan minimal 12 karakter.</p><?php endif; ?><button class="button" type="submit"><?= $register
    ? 'Buat akun guru'
    : 'Masuk' ?></button><p><?= $register
    ? 'Sudah punya akun?'
    : 'Belum punya akun?' ?> <a href="<?= $register
     ? '/guru'
     : '/daftar-guru' ?>"><?= $register
    ? 'Masuk'
    : 'Daftar guru' ?></a></p></form></section>

<p class="wrap hint">Orang tua baru dapat <a href="/orang-tua/tautkan">menautkan anak dengan kode dari guru</a>.</p>
