<?php use BahasaKita\Services\AdaptationResolver;
$selected = array_column($needs, 'category');
$visionType = current(array_filter($needs, fn($need) => $need['category'] === 'tunanetra'))['vision_type'] ?? '';
?>
<div class="page-heading"><div><p class="eyebrow">RUANG GURU</p><h1><?= e(
    $title,
) ?></h1><p>Kenali kebutuhan, siapkan cara belajarnya.</p></div><a href="/guru">Kembali ke kelas</a></div>
<?php if (isset($_SESSION['notice'])): ?><p class="notice" role="status"><?= e(
    $_SESSION['notice'],
) ?></p><?php unset($_SESSION['notice']);endif; ?>
<?php if (
    isset($_SESSION['pair_link'])
): ?><div class="notice"><p>Tautan sekali pakai, berlaku 10 menit:</p><a class="break-word" href="<?= e(
    $_SESSION['pair_link'],
) ?>"><?= e($_SESSION['pair_link']) ?></a></div><?php unset(
    $_SESSION['pair_link'],
);endif; ?>
<?php if ($student): ?>
<section class="panel" aria-labelledby="student-login-heading">
    <h2 id="student-login-heading">Akses masuk siswa</h2>
    <p>Kelas saat ini: <strong><?= e($student['class_name']) ?></strong></p>
    <p>Kode kelas: <strong class="code"><?= e($student['join_code']) ?></strong></p>
    <p>PIN siswa: <?php if ($studentPin !== null): ?><strong class="code"><?= e($studentPin) ?></strong><?php else: ?>Belum dapat ditampilkan.<?php endif; ?></p>
    <p class="hint">Gunakan kode kelas ini bersama PIN siswa untuk masuk. Jika kelas diubah, simpan profil terlebih dahulu agar kode kelas diperbarui.</p>
</section>
<?php endif; ?>
<form id="student-form" method="post" action="<?= $student
    ? '/guru/siswa/' . e($student['id'])
    : '/guru/siswa/baru' ?>"><?= csrf() ?>
<section class="panel" id="step-one"><p class="eyebrow">LANGKAH 1 DARI 2</p><h2>Kenalan dengan siswa</h2><div class="form-grid"><label>Nama panggilan<input name="display_name" value="<?= e(
    $student['display_name'] ?? '',
) ?>" required maxlength="80"></label><label>Kelas<select name="class_id"><?php foreach (
    $classes
    as $class
): ?><option value="<?= e($class['id']) ?>" <?= ($student['class_id'] ?? '') ===
$class['id']
    ? 'selected'
    : '' ?>><?= e($class['name']) ?> (<?= e(
     $class['level'],
 ) ?>)</option><?php endforeach; ?></select></label><label>Jenjang tampilan<select name="level" id="student-level"><?php foreach (
    ['SD', 'SMP', 'SMA']
    as $value
): ?><option <?= ($student['level'] ?? 'SD') === $value
    ? 'selected'
    : '' ?>><?= $value ?></option><?php endforeach; ?></select></label><label>Tahun lahir (opsional)<input type="number" name="birth_year" min="1900" max="<?= date(
    'Y',
) ?>" value="<?= e(
    $student['birth_year'] ?? '',
) ?>"></label><label>Jenjang materi<select name="content_level"><option value="">Ikuti jenjang tampilan</option><?php foreach (
    ['SD', 'SMP', 'SMA']
    as $value
): ?><option <?= ($student['content_level'] ?? '') === $value
    ? 'selected'
    : '' ?>><?= $value ?></option><?php endforeach; ?></select></label></div><button type="button" class="button" id="next-step" hidden>Lanjut ke kebutuhan belajar</button></section>
<section class="panel" id="step-two"><p class="eyebrow">LANGKAH 2 DARI 2</p><h2>Kebutuhan belajar</h2><p>Pilih yang paling sesuai. Tidak perlu diagnosis medis. Kamu bisa mengubahnya kapan saja.</p><fieldset><legend>Pilih satu atau lebih</legend><div class="needs-grid"><?php foreach (
    AdaptationResolver::NEEDS
    as $key => $label
): ?><label><input type="checkbox" name="needs[]" value="<?= e(
    $key,
) ?>" <?= in_array($key, $selected, true) ? 'checked' : '' ?>><?= e(
    $label,
) ?></label><?php endforeach; ?></div></fieldset><div class="form-grid"><label>Penglihatan (opsional, untuk pilihan Tunanetra)<select name="vision_type" aria-describedby="vision-help"><option value="" <?= $visionType === '' ? 'selected' : '' ?>>Belum ditentukan</option><option value="total" <?= $visionType === 'total' ? 'selected' : '' ?>>Buta total</option><option value="low" <?= $visionType === 'low' ? 'selected' : '' ?>>Low vision</option></select><small id="vision-help">Boleh dikosongkan meskipun Tunanetra dipilih. Dukungan belajar tetap dapat diatur sesuai kebutuhan.</small></label><label>Catatan untuk pilihan Lainnya<textarea name="note" maxlength="500"><?= e(
    current(array_filter($needs, fn($n) => $n['category'] === 'lainnya'))[
        'note'
    ] ?? '',
) ?></textarea></label></div>
<details><summary>Ukuran, kontras, dan durasi</summary><div class="form-grid"><?php foreach (
    [
        'text_scale' => [
            'Ukuran teks',
            ['normal' => 'Standar', 'large' => 'Besar', 'xl' => 'Sangat besar'],
        ],
        'contrast' => [
            'Kontras',
            ['normal' => 'Standar', 'high' => 'Tinggi', 'max' => 'Maksimal'],
        ],
        'font_family' => [
            'Jarak tulisan',
            ['lexend' => 'Standar', 'dyslexia' => 'Lebih renggang'],
        ],
        'audio_mode' => [
            'Mode audio',
            ['off' => 'Tidak penuh', 'full' => 'Audio penuh'],
        ],
    ]
    as $key => [$label, $options]
): ?><label><?= e($label) ?><select name="<?= e(
    $key,
) ?>"><option value="">Ikuti penyesuaian otomatis</option><?php foreach (
    $options
    as $value => $text
): ?><option value="<?= e($value) ?>" <?= ($overrides[$key] ?? '') === $value
    ? 'selected'
    : '' ?>><?= e(
    $text,
) ?></option><?php endforeach; ?></select></label><?php endforeach; ?><label>Menit per sesi (1–20)<input type="number" name="session_minutes" min="1" max="20" value="<?= e(
    $overrides['session_minutes'] ?? '',
) ?>" placeholder="Otomatis"></label><label>Kegiatan per putaran (1–20)<input type="number" name="items_per_round" min="1" max="20" value="<?= e(
    $overrides['items_per_round'] ?? '',
) ?>" placeholder="Otomatis"></label></div></details><div class="adaptation-preview"><h3>Penyesuaian otomatis</h3><p id="preview-summary" role="status">Ukuran teks <?= e(
    ['normal' => 'standar', 'large' => 'besar', 'xl' => 'sangat besar'][
        $resolved['text_scale']
    ],
) ?>, <?= e($resolved['items_per_round']) ?> kegiatan per putaran, sesi <?= e(
     $resolved['session_minutes'],
 ) ?> menit.</p><p class="hint">Dukungan akses utama tetap aktif bila dibutuhkan. Panduan suara dapat dinonaktifkan agar tidak bertabrakan dengan pembaca layar.</p><div class="form-grid"><?php foreach (
     AdaptationResolver::LABELS
     as $key => $label
 ): ?><label><?= e($label) ?><select name="setting_<?= e(
    $key,
) ?>" data-setting="<?= e(
    $key,
) ?>"><option value="auto">Otomatis</option><option value="on" <?= ($overrides[
    $key
] ??
    null) ===
true
    ? 'selected'
    : '' ?>>Aktif</option><option value="off" <?= ($overrides[$key] ?? null) ===
false
    ? 'selected'
    : '' ?>>Nonaktif</option></select><small data-state="<?= e(
    $key,
) ?>"><?= $resolved[$key]
    ? 'Aktif otomatis'
    : 'Nonaktif otomatis' ?></small></label><?php endforeach; ?><label>Jawaban suara<select name="voice_answer"><option value="">Ikuti penyesuaian otomatis</option><option value="push">Tekan untuk bicara</option><option value="auto" <?= ($overrides[
    'voice_answer'
] ??
    '') ===
'auto'
    ? 'selected'
    : '' ?>>Otomatis setelah pertanyaan</option></select></label></div></div>
<?php if (
    !$student
): ?><label class="consent"><input type="checkbox" name="consent" value="yes" required>Saya telah mendapat persetujuan orang tua atau wali untuk menyimpan data dan kebutuhan belajar siswa.</label><?php else: ?><p class="hint">Persetujuan dicatat: <?= e(
    date('d-m-Y', strtotime($student['consent_at'])),
) ?>.</p><?php endif; ?>
<div class="actions"><button type="button" class="button secondary" id="previous-step" hidden>Kembali</button><button type="submit" class="button">Simpan siswa</button></div></section></form>
<?php if (
    $student
): ?><div class="dashboard-grid"><section class="panel"><h2>Perkembangan belajar</h2><?php
if (!$progress): ?><p>Belum ada kegiatan belajar yang tercatat.</p><?php endif;
foreach ($progress as $row): ?><p><?= e($row['label']) ?> · <?= e(
     $row['status'],
 ) ?></p><?php endforeach;
?><h3>Perlu diulang bersama</h3><?php foreach ($mistakes as $row): ?><p><?= e(
    $row['label'],
) ?> · <?= e(
     $row['count'],
 ) ?> kali belum tepat</p><?php endforeach; ?></section><section class="panel"><h2>Perangkat siswa</h2><p>Tautan berlaku sekali selama 10 menit. Sesi perangkat berlaku 30 hari dan dapat dicabut.</p><form method="post" action="/guru/siswa/<?= e(
    $student['id'],
) ?>/tautkan"><?= csrf() ?><button class="button secondary">Buat tautan perangkat</button></form><form method="post" action="/guru/siswa/<?= e(
    $student['id'],
) ?>/cabut"><?= csrf() ?><button class="button secondary">Cabut akses perangkat tertaut</button></form></section></div><?php endif; ?>
<script type="module" src="/assets/student-form.js"></script>

<?php if (
    $student
): ?><section class="panel"><h2>Akses orang tua atau wali</h2><p>Berikan kode hanya kepada orang tua atau wali yang berwenang. Kode berlaku dua hari dan hanya dapat dipakai sekali.</p><div class="actions"><form method="post" action="/guru/siswa/<?= e(
    $student['id'],
) ?>/orang-tua"><?= csrf() ?><button class="button secondary">Buat kode orang tua</button></form><form method="post" action="/guru/siswa/<?= e(
    $student['id'],
) ?>/putus-orang-tua"><?= csrf() ?><button class="button secondary">Cabut akses semua orang tua</button></form></div></section><?php endif; ?>
