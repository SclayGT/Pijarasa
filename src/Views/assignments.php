<div class="page-heading"><div><p class="eyebrow">RUANG GURU</p><h1>Tugas kelas</h1><p>Siswa melihat tugas yang sesuai dengan jalur dan jenjang materinya.</p></div><a href="/guru">Ke ruang guru</a></div><div class="dashboard-grid"><section class="panel"><h2>Tugas yang diberikan</h2><?php
if (!$assignments): ?><p>Belum ada tugas kelas.</p><?php endif;
foreach ($assignments as $a): ?><div class="class-row"><h3><?= e(
    $a['title'],
) ?></h3><p><?= e($a['class_name']) ?> · tenggat <?= e(
     date('d-m-Y', strtotime($a['due_date'])),
 ) ?></p></div><?php endforeach;
?></section><section class="panel"><h2>Berikan tugas</h2><?php if (
    $classes
): ?><form action="/guru/tugas" method="post"><?= csrf() ?><label>Kelas<select name="class_id"><?php foreach (
    $classes
    as $c
): ?><option value="<?= e($c['id']) ?>"><?= e($c['name']) ?> · <?= e(
     $c['level'],
 ) ?></option><?php endforeach; ?></select></label><label>Pelajaran<select name="lesson_id"><?php foreach (
    $lessons
    as $l
): ?><option value="<?= e($l['id']) ?>"><?= e(
    $l['level'] . ' · ' . $l['track_title'] . ' · ' . $l['title'],
) ?></option><?php endforeach; ?></select></label><label>Tenggat<input type="date" name="due_date" required min="<?= date(
    'Y-m-d',
) ?>"></label><button class="button">Simpan tugas</button></form><?php else: ?><p>Buat kelas terlebih dahulu di ruang guru.</p><?php endif; ?></section></div>
