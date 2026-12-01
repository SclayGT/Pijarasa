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
    fwrite(STDERR, "Akun demo hanya dapat dibuat pada lingkungan lokal.\n");
    exit(1);
}
$directory = BASE_PATH . '/var';
if (!is_dir($directory)) {
    mkdir($directory, 0700, true);
}
$recordPath = $directory . '/local-accounts.json';
if (is_file($recordPath)) {
    $record = json_decode(file_get_contents($recordPath), true, 512, JSON_THROW_ON_ERROR);
    foreach (['guru', 'ortu', 'siswa'] as $role) {
        $account = DB::one('SELECT role FROM users WHERE id=?', [$record[$role]['user_id']]);
        if (!$account || $account['role'] !== $role) {
            throw new RuntimeException('Catatan akun demo tidak sesuai database. Periksa var/local-accounts.json; akun lama tidak diubah.');
        }
    }
    echo "Akun lokal sudah tersedia. Lihat var/AKUN-LOKAL.md.\n";
    exit;
}

$guruEmail = 'guru@pijarasa.local';
$parentEmail = 'ortu@pijarasa.local';
if (DB::one('SELECT id FROM users WHERE email IN (?,?)', [$guruEmail, $parentEmail])) {
    throw new RuntimeException('Email demo sudah dipakai. Akun yang sudah ada tidak ditimpa.');
}
$guruPassword = 'Pijarasa-Guru-' . bin2hex(random_bytes(5)) . '!';
$parentPassword = 'Pijarasa-Ortu-' . bin2hex(random_bytes(5)) . '!';
$pin = str_pad((string) random_int(0, 9999), 4, '0', STR_PAD_LEFT);
$classCode = 'PIJARASA';
while (DB::one('SELECT id FROM classes WHERE join_code=?', [$classCode])) {
    $classCode = 'PJ' . strtoupper(bin2hex(random_bytes(3)));
}
$record = DB::transaction(static function () use ($guruEmail, $parentEmail, $guruPassword, $parentPassword, $pin, $classCode): array {
    $guru = DB::one(
        "INSERT INTO users(role,display_name,email,password_hash) VALUES ('guru','Guru Demo Pijarasa',?,?) RETURNING id",
        [$guruEmail, password_hash($guruPassword, PASSWORD_ARGON2ID)],
    );
    $parent = DB::one(
        "INSERT INTO users(role,display_name,email,password_hash) VALUES ('ortu','Orang Tua Demo Pijarasa',?,?) RETURNING id",
        [$parentEmail, password_hash($parentPassword, PASSWORD_ARGON2ID)],
    );
    $class = DB::one(
        "INSERT INTO classes(teacher_id,name,level,join_code) VALUES (?,'Kelas Demo Pijarasa','SD',?) RETURNING id",
        [$guru['id'], $classCode],
    );
    $studentUser = DB::one(
        "INSERT INTO users(role,display_name,pin_hash) VALUES ('siswa','Siswa Demo Pijarasa',?) RETURNING id",
        [password_hash($pin, PASSWORD_ARGON2ID)],
    );
    $student = DB::one(
        "INSERT INTO students(user_id,class_id,level,content_level,consent_at,consent_by,created_by,pin_lookup) VALUES (?,?,'SD','SD',now(),?,?,?) RETURNING id",
        [$studentUser['id'], $class['id'], $guru['id'], $guru['id'], Security::hash($pin)],
    );
    DB::query("INSERT INTO learning_needs(student_id,category) VALUES (?,'belum_tahu')", [$student['id']]);
    DB::query("INSERT INTO adaptation_settings(student_id,settings) VALUES (?,'{}')", [$student['id']]);
    DB::query("INSERT INTO parent_links(parent_user_id,student_id,status) VALUES (?,?,'active')", [$parent['id'], $student['id']]);
    return [
        'guru' => ['user_id' => $guru['id'], 'email' => $guruEmail, 'password' => $guruPassword, 'path' => '/guru'],
        'ortu' => ['user_id' => $parent['id'], 'email' => $parentEmail, 'password' => $parentPassword, 'path' => '/masuk'],
        'siswa' => ['user_id' => $studentUser['id'], 'student_id' => $student['id'], 'class_code' => $classCode, 'pin' => $pin, 'path' => '/masuk-siswa'],
    ];
});
if (file_put_contents($recordPath, json_encode($record, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES), LOCK_EX) === false) {
    throw new RuntimeException('Catatan akun lokal tidak dapat disimpan.');
}
chmod($recordPath, 0600);
$guide = "# Akun lokal Pijarasa\n\nAkun demo sintetis untuk mencoba setiap peran. Database tetap menyimpan hash kata sandi/PIN. Catatan ini untuk pemilik proyek, jangan dipublikasikan.\n\n";
$guide .= "| Peran | Alamat | Email / kode kelas | Kata sandi / PIN |\n|---|---|---|---|\n";
$guide .= "| Guru | /guru | {$guruEmail} | {$guruPassword} |\n";
$guide .= "| Orang tua | /masuk | {$parentEmail} | {$parentPassword} |\n";
$guide .= "| Siswa | /masuk-siswa | {$classCode} | {$pin} |\n\n";
$guide .= "Buka alamat tersebut setelah http://127.0.0.1:8088. Orang tua demo sudah ditautkan ke siswa demo. Peluncuran ulang tidak mengganti kredensial atau akun yang sudah ada.\n";
if (file_put_contents($directory . '/AKUN-LOKAL.md', $guide, LOCK_EX) === false) {
    throw new RuntimeException('Panduan akun lokal tidak dapat disimpan.');
}
chmod($directory . '/AKUN-LOKAL.md', 0600);
echo "Tiga akun demo lokal dibuat. Lihat var/AKUN-LOKAL.md.\n";
