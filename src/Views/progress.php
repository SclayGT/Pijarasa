<div class="page-heading"><div><p class="eyebrow">SETIAP LATIHAN BERARTI</p><h1><?= e(
    $copy['progress'],
) ?></h1></div><a class="button" href="/belajar">Lanjut belajar</a></div><div class="dashboard-grid"><section class="panel"><h2>Materi yang sudah dicoba</h2><?php
if (
    !$progress
): ?><p>Belum ada latihan tercatat. Mulai satu kegiatan hari ini.</p><?php endif;
foreach ($progress as $p): ?><div class="progress-row"><strong><?= e(
    $p['label'],
) ?></strong><span class="tag"><?= $p['status'] === 'dikuasai'
    ? 'Dikuasai'
    : 'Sedang berlatih' ?></span><small><?= e(
    $p['title'],
) ?></small></div><?php endforeach;
?></section><section class="panel"><h2>Kegiatan harian</h2><?php
foreach ($activity as $a): ?><div class="class-row"><strong><?= e(
    date('d-m-Y', strtotime($a['date'])),
) ?></strong><p><?= e($a['items_done']) ?> kegiatan · <?= e(
     $a['minutes'],
 ) ?> menit aktif</p></div><?php endforeach;
if (!$activity): ?><p>Kegiatanmu akan muncul setelah latihan.</p><?php endif;
?><p class="hint">Waktu dihitung dari durasi menjawab, bukan waktu halaman dibiarkan terbuka.</p></section></div>
