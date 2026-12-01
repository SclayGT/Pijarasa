<div class="page-heading"><div><p class="eyebrow">BELAJAR · <?= e(
    $student['level'],
) ?></p><h1>Pilih kegiatanmu.</h1><p>Selesaikan satu putaran. Lanjutkan saat kamu siap.</p></div><a href="/beranda">Ke beranda</a></div><div class="lesson-list"><?php foreach (
    $lessons
    as $lesson
): ?><article class="panel lesson-row"><div><p class="eyebrow"><?= e(
    $lesson['track_title'],
) ?></p><h2><?= e($lesson['title']) ?></h2><p><?= e(
    $lesson['item_count'],
) ?> materi · <span>Perlu ditinjau</span></p></div><a class="button secondary" href="/belajar/<?= e(
     $lesson['id'],
 ) ?>">Mulai</a></article><?php endforeach; ?></div>
