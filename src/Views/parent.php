<div class="page-heading"><div><p class="eyebrow">RUANG ORANG TUA</p><h1>Temani langkah belajarnya.</h1><p>Ringkasan tujuh hari terakhir.</p></div><a class="button secondary" href="/orang-tua/tautkan">Tautkan anak</a></div>
<?php if (isset($_SESSION['notice'])): ?><p class="notice" role="status"><?= e(
    $_SESSION['notice'],
) ?></p><?php unset($_SESSION['notice']);endif; ?>
<?php if (
    isset($_SESSION['pair_link'])
): ?><p class="notice">Tautan perangkat berlaku 10 menit: <a class="break-word" href="<?= e(
    $_SESSION['pair_link'],
) ?>"><?= e($_SESSION['pair_link']) ?></a></p><?php unset(
    $_SESSION['pair_link'],
);endif; ?>
<?php if (
    !$children
): ?><section class="panel"><h2>Belum ada anak yang ditautkan.</h2><p>Minta kode penautan kepada guru. Kode hanya dapat digunakan sekali.</p></section><?php endif; ?>
<?php foreach (
    $children
    as $child
): ?><section class="panel"><p class="eyebrow"><?= e(
    $child['level'],
) ?></p><h2><?= e(
    $child['display_name'],
) ?></h2><div class="stats-row"><div><strong><?= e(
    $child['summary']['items'],
) ?></strong><span>Kegiatan minggu ini</span></div><div><strong><?= e(
    $child['summary']['days'],
) ?></strong><span>Hari berlatih</span></div><div><strong><?= e(
    $child['mastered'],
) ?></strong><span>Total materi dikuasai</span></div></div><p>Berikan waktu untuk beristirahat. Tanyakan kegiatan mana yang paling nyaman, lalu rayakan usaha kecilnya.</p><div class="actions"><form method="post" action="/orang-tua/<?= e(
    $child['id'],
) ?>/tautkan"><?= csrf() ?><button class="button secondary">Buat tautan perangkat anak</button></form><form method="post" action="/orang-tua/<?= e(
    $child['id'],
) ?>/cabut"><?= csrf() ?><button class="button secondary">Cabut akses perangkat tertaut</button></form></div></section><?php endforeach; ?>
