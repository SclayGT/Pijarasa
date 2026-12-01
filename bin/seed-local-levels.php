<?php
declare(strict_types=1);

if (PHP_SAPI !== 'cli') {
    http_response_code(404);
    exit;
}
require dirname(__DIR__) . '/config/bootstrap.php';

use BahasaKita\Support\{DB, Env, Security};

Env::load(BASE_PATH . '/.env.local');
if (Env::get('APP_ENV') !== 'local') {
    fwrite(STDERR, "Akun demo jenjang hanya untuk lingkungan lokal.\n");
    exit(1);
}
$directory = BASE_PATH . '/var';
$recordPath = $directory . '/local-level-accounts.json';
if (is_file($recordPath)) {
    $record = json_decode(file_get_contents($recordPath), true, 512, JSON_THROW_ON_ERROR);
    foreach (['SMP', 'SMA'] as $level) {
        $student = DB::one(
            'SELECT u.role,s.level,s.content_level FROM users u JOIN students s ON s.user_id=u.id WHERE u.id=?',
            [$record[$level]['user_id']],
        );
        if (!$student || $student['role'] !== 'siswa' || $student['level'] !== $level || $student['content_level'] !== $level) {
            throw new RuntimeException('Catatan akun jenjang tidak sesuai database. Akun yang ada tidak diubah.');
        }
    }
} else {
    $base = json_decode(file_get_contents($directory . '/local-accounts.json'), true, 512, JSON_THROW_ON_ERROR);
    $teacher = DB::one("SELECT id FROM users WHERE id=? AND role='guru'", [$base['guru']['user_id']]);
    $parent = DB::one("SELECT id FROM users WHERE id=? AND role='ortu'", [$base['ortu']['user_id']]);
    if (!$teacher || !$parent) {
        throw new RuntimeException('Siapkan akun guru dan orang tua demo melalui seed-local-accounts.php dahulu.');
    }
    $usedPins = [$base['siswa']['pin']];
    $record = DB::transaction(static function () use ($teacher, $parent, &$usedPins): array {
        $accounts = [];
        foreach (['SMP', 'SMA'] as $level) {
            $classCode = 'PIJAR' . $level;
            while (DB::one('SELECT id FROM classes WHERE join_code=?', [$classCode])) {
                $classCode = 'PJ' . strtoupper(bin2hex(random_bytes(3)));
            }
            do {
                $pin = str_pad((string) random_int(0, 9999), 4, '0', STR_PAD_LEFT);
            } while (in_array($pin, $usedPins, true));
            $usedPins[] = $pin;
            $class = DB::one(
                'INSERT INTO classes(teacher_id,name,level,join_code) VALUES (?,?,?,?) RETURNING id',
                [$teacher['id'], 'Kelas Demo ' . $level . ' Pijarasa', $level, $classCode],
            );
            $user = DB::one(
                "INSERT INTO users(role,display_name,pin_hash) VALUES ('siswa',?,?) RETURNING id",
                ['Siswa Demo ' . $level . ' Pijarasa', password_hash($pin, PASSWORD_ARGON2ID)],
            );
            $student = DB::one(
                'INSERT INTO students(user_id,class_id,level,content_level,consent_at,consent_by,created_by,pin_lookup) VALUES (?,?,?,?,now(),?,?,?) RETURNING id',
                [$user['id'], $class['id'], $level, $level, $teacher['id'], $teacher['id'], Security::hash($pin)],
            );
            DB::query("INSERT INTO learning_needs(student_id,category) VALUES (?,'belum_tahu')", [$student['id']]);
            DB::query("INSERT INTO adaptation_settings(student_id,settings) VALUES (?,'{}')", [$student['id']]);
            DB::query("INSERT INTO parent_links(parent_user_id,student_id,status) VALUES (?,?,'active')", [$parent['id'], $student['id']]);
            $accounts[$level] = ['user_id' => $user['id'], 'student_id' => $student['id'], 'class_code' => $classCode, 'pin' => $pin, 'level' => $level];
        }
        return $accounts;
    });
    if (file_put_contents($recordPath, json_encode($record, JSON_PRETTY_PRINT), LOCK_EX) === false) {
        throw new RuntimeException('Gagal menyimpan catatan akun jenjang.');
    }
    chmod($recordPath, 0600);
}
$section = "\n\n## Akun siswa SMP dan SMA\n\nMasuk lewat `/masuk-siswa` menggunakan kode kelas dan PIN. Materi serta tampilan mengikuti jenjang masing-masing.\n\n| Jenjang | Kode kelas | PIN |\n|---|---|---|\n";
foreach ($record as $level => $account) {
    $section .= "| {$level} | {$account['class_code']} | {$account['pin']} |\n";
}
$section .= "\nKeduanya berada di kelas milik guru demo dan tertaut dengan orang tua demo yang sudah ada. Akun SD tetap dapat digunakan.\n";
$guidePath = $directory . '/AKUN-LOKAL.md';
$guide = file_get_contents($guidePath);
$guide = explode("\n\n## Akun siswa SMP dan SMA", $guide, 2)[0];
if (file_put_contents($guidePath, $guide . $section, LOCK_EX) === false) {
    throw new RuntimeException('Gagal memperbarui panduan akun.');
}
chmod($guidePath, 0600);
echo "Akun siswa SMP dan SMA tersedia. Lihat var/AKUN-LOKAL.md.\n";
