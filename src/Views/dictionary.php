<div class="page-heading"><div><p class="eyebrow">TEMUKAN & PAHAMI</p><h1><?= e(
    $title,
) ?></h1></div><a href="<?= $id ? '/kamus' : '/belajar' ?>"><?= $id
    ? 'Kembali ke kamus'
    : 'Ke kegiatan belajar' ?></a></div>
<?php if (
    !$id
): ?><form class="panel search-bar" action="/kamus"><label>Cari kata<input name="q" value="<?= e(
    $q,
) ?>" maxlength="100" placeholder="Misalnya: buku"></label><label>Jenis<select name="kind"><option value="">Semua jenis</option><?php foreach (
    ['huruf', 'angka', 'kata', 'soal']
    as $k
): ?><option value="<?= $k ?>" <?= $kind === $k
    ? 'selected'
    : '' ?>><?= ucfirst(
    $k,
) ?></option><?php endforeach; ?></select></label><?php if (
    !$student
): ?><label>Jenjang<select name="level"><?php foreach (
    ['SD', 'SMP', 'SMA']
    as $v
): ?><option <?= $level === $v
    ? 'selected'
    : '' ?>><?= $v ?></option><?php endforeach; ?></select></label><?php endif; ?><button class="button">Cari</button></form><?php endif; ?>
<?php if (
    !$items
): ?><p class="notice">Belum ditemukan. Coba kata yang lebih singkat.</p><?php endif; ?><div class="<?= $id
    ? 'narrow'
    : 'dictionary-grid' ?>"><?php foreach (
    $items
    as $item
): ?><article class="panel"><p class="eyebrow"><?= e(
    $item['track_title'],
) ?></p><?php if (!$id): ?><h2><a href="/kamus/<?= e($item['id']) ?>"><?= e(
    $item['label'],
) ?></a></h2><?php endif; ?><p><?= e($item['description_text']) ?></p><?php if (
    $item['media_path']
): ?><p><a href="<?= e(
    '/media/' . $item['id'],
) ?>">Buka media materi</a></p><?php else: ?><p class="hint">Media belum tersedia</p><?php endif; ?><span class="tag">Perlu ditinjau</span><?php if (
    $id &&
    $student
): ?><p><a class="button secondary" href="/belajar/<?= e(
    $item['lesson_id'],
) ?>">Latih materi ini</a></p><?php endif; ?></article><?php endforeach; ?></div>
