<div class="page-heading"><div><p class="eyebrow">RUANG BELAJARMU · <?= e(
    $student['level'],
) ?></p><h1><?= e(
    sprintf($copy['greeting'], $student['display_name']),
) ?></h1><p><?= e(
    $copy['intro'],
) ?></p></div><div class="pijar pijar-wave" aria-hidden="true"></div></div>
<?php if (
    $student['level'] === 'SMA'
): ?><form class="search-bar" action="/kamus"><label class="sr-only" for="home-search">Cari materi</label><input id="home-search" name="q" placeholder="Cari kata atau materi"><button class="button">Cari</button></form><?php endif; ?>
<div class="dashboard-grid"><section class="panel continue-card"><p class="eyebrow"><?= e(
    $copy['continue'],
) ?></p><?php if ($continue): ?><h2><?= e($continue['title']) ?></h2><p><?= e(
    $continue['track_title'],
) ?> · <?= e(
     $settings['items_per_round'],
 ) ?> kegiatan per putaran</p><a class="button" href="/belajar/<?= e(
     $continue['id'],
 ) ?>">Mulai kegiatan</a><?php else: ?><h2>Materi sedang disiapkan.</h2><p>Minta guru menyiapkan materi untukmu.</p><?php endif; ?></section><section class="panel goal-card"><h2><?= e(
    $copy['goal'],
) ?></h2><?php
$done =
    (int) ($student['level'] === 'SMA'
        ? $weekly['items_done']
        : $activity['items_done'] ?? 0);
$target = $student['level'] === 'SMA' ? 50 : $settings['items_per_round'];
?><p class="big-number"><?= $done ?><small> / <?= $target ?> kegiatan</small></p><progress max="<?= $target ?>" value="<?= min(
    $target,
    $done,
) ?>" aria-label="Kegiatan selesai"></progress><p><?= $done >= $target
    ? 'Target tercapai. Kamu boleh beristirahat.'
    : 'Satu kegiatan, satu langkah lagi.' ?></p></section></div>
<?php if (
    $settings['schedule_view']
): ?><section class="panel"><h2>Urutan kegiatan hari ini</h2><ol class="schedule"><li>Baca atau dengarkan petunjuk.</li><li>Kerjakan <?= e(
    $settings['items_per_round'],
) ?> kegiatan.</li><li>Lihat hasil dan pilih Selesai.</li><li>Istirahat.</li></ol></section><?php endif; ?>
<div class="section-heading"><div><p class="eyebrow">LANGKAH BERIKUTNYA</p><h2>Jalur belajarmu</h2></div><a href="/belajar">Lihat semua kegiatan</a></div><div class="three-grid home-track-grid"><?php
$tracks = [];
foreach ($lessons as $l) {
    $tracks[$l['slug']] = $l['track_title'];
}
foreach (
    $tracks
    as $slug => $title
): ?><a class="track-card linked-card" href="/belajar/<?= e(
    $slug,
) ?>"><span class="track-icon" aria-hidden="true"><?= $slug === 'umum'
    ? 'Aa'
    : ($slug === 'isyarat'
        ? 'A–Z'
        : '1·2') ?></span><h3><?= e($title) ?></h3><p><?= $slug === 'umum'
    ? 'Baca, pahami, dan berhitung.'
    : ($slug === 'isyarat'
        ? 'Berlatih bersama contoh dan pendamping.'
        : 'Belajar dengan suara dan pola titik.') ?></p><span class="text-link">Pilih kegiatan</span></a><?php endforeach;
?></div>
<?php if (
    $student['level'] === 'SD'
): ?><section class="panel"><h2>Bintang hari ini</h2><p><?= min(
    5,
    $done,
) ?> dari 5 bintang. Setiap kegiatan yang selesai mendapat satu bintang.</p><div class="stars" aria-hidden="true"><?php for (
     $star = 1;
     $star <= 5;
     $star++
 ): ?><svg viewBox="0 0 32 32" width="36" height="36"><path d="m16 3 4 8 9 1-6 7 1 9-8-4-8 4 1-9-6-7 9-1Z" fill="<?= $star <=
min(5, $done)
    ? '#FFC93C'
    : 'none' ?>" stroke="#4A4870" stroke-width="1.5"/></svg><?php endfor; ?></div></section><?php else: ?><section class="panel stats-row"><div><strong><?= e(
    $mastered['total'],
) ?></strong><span>Materi dikuasai</span></div><div><strong><?= e(
    $streak,
) ?></strong><span>Hari beruntun berlatih</span></div><div><strong><?= e(
    $weekly['items_done'],
) ?></strong><span>Kegiatan minggu ini</span></div></section><?php if (
    $student['level'] === 'SMP'
): ?><section class="panel"><h2>Lencana belajar</h2><p><?= (int) $mastered[
    'total'
] >= 10
    ? 'Lencana Tekun: 10 materi sudah dikuasai.'
    : ((int) $mastered['total'] >= 1
        ? 'Lencana Langkah Pertama: satu materi sudah dikuasai.'
        : 'Selesaikan satu materi untuk mendapat lencana pertama.') ?></p></section><?php endif;endif; ?>
<?php if (
    $assignments
): ?><section class="panel"><h2>Dari gurumu</h2><?php foreach (
    $assignments
    as $a
): ?><p><a href="/belajar/<?= e($a['id']) ?>"><?= e(
    $a['title'],
) ?></a> · sampai <?= e(
    date('d-m-Y', strtotime($a['due_date'])),
) ?></p><?php endforeach; ?></section><?php endif; ?>
