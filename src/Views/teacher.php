<div class="page-heading"><div><p class="eyebrow">RUANG GURU</p><h1>Halo, <?= e(
    $user['display_name'],
) ?>.</h1><p>Mulai dari kebutuhan setiap siswa.</p></div><?php if (
    $classes
): ?><a class="button" href="/guru/siswa/baru">Tambah siswa</a><?php endif; ?></div>
<form class="panel search-bar" method="post" action="/guru/filter"><?= csrf() ?><label>Kebutuhan belajar<select name="category"><option value="">Semua siswa</option><?php foreach (
    \BahasaKita\Services\AdaptationResolver::NEEDS
    as $key => $label
): ?><option value="<?= e($key) ?>" <?= $filter === $key
    ? 'selected'
    : '' ?>><?= e(
    $label,
) ?></option><?php endforeach; ?></select></label><button class="button secondary">Terapkan filter</button></form><div class="dashboard-grid"><section class="panel"><h2>Siswa di kelas Anda</h2><?php if (
    !$students
): ?><div class="empty"><div class="pijar pijar-think" aria-hidden="true"></div><h3>Satu langkah untuk memulai.</h3><p>Buat kelas, lalu tambahkan siswa.<br>Penyesuaian belajar disiapkan secara otomatis.</p></div><?php else: ?><div class="student-list"><?php foreach (
    $students
    as $row
): ?><a class="student-row" href="/guru/siswa/<?= e(
    $row['id'],
) ?>"><span class="avatar"><?= e(
    mb_substr($row['display_name'], 0, 1),
) ?></span><span><strong><?= e($row['display_name']) ?></strong><small><?= e(
    $row['class_name'],
) ?> · <?= e(
     $row['level'],
 ) ?></small></span><span class="text-link">Lihat perkembangan</span></a><ul class="support-tips"><?php foreach (
    $row['recommendations']
    as $tip
): ?><li><?= e(
    $tip,
) ?></li><?php endforeach; ?></ul><?php endforeach; ?></div><?php endif; ?></section><aside><section class="panel"><h2>Kelas saya</h2><?php foreach (
    $classes
    as $class
): ?><div class="class-row"><strong><?= e($class['name']) ?></strong><p><?= e(
    $class['level'],
) ?> · <?= e(
     $class['student_count'],
 ) ?> siswa</p><p>Kode kelas: <strong class="code"><?= e(
     $class['join_code'],
 ) ?></strong></p></div><?php endforeach; ?><form method="post" action="/guru/kelas"><?= csrf() ?><h3>Buat kelas</h3><label>Nama kelas<input name="name" required maxlength="80" placeholder="Contoh: Kelas 1 A"></label><label>Jenjang<select name="level"><option>SD</option><option>SMP</option><option>SMA</option></select></label><button class="button secondary" type="submit">Buat kelas</button></form></section></aside></div>
