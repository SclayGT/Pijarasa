<?php
declare(strict_types=1);
namespace BahasaKita\Controllers;

use BahasaKita\Models\Student;
use BahasaKita\Services\{Auth, RateLimiter};
use BahasaKita\Support\{DB, Env, Http, Security, View};

final class StudentAuthController
{
    public function form(): void
    {
        View::render('student-login', ['title' => 'Ayo masuk']);
    }

    public function login(): void
    {
        $code = strtoupper(Http::input('class_code', 20));
        $pin = Http::input('pin', 4);
        $limiter = new RateLimiter();
        $account = 'student:' . $code . ':' . Security::hash($pin);
        if (!$limiter->consume($account, $_SERVER['REMOTE_ADDR'])) {
            Http::abort(
                429,
                'Tunggu 15 menit sebelum mencoba lagi. Kamu juga bisa meminta bantuan guru.',
            );
        }
        $user = DB::one(
            'SELECT u.* FROM users u JOIN students s ON s.user_id=u.id JOIN classes c ON c.id=s.class_id WHERE c.join_code=? AND s.pin_lookup=?',
            [$code, Security::hash($pin)],
        );
        if (
            !preg_match('/^\d{4}$/', $pin) ||
            !$user ||
            !password_verify($pin, $user['pin_hash'])
        ) {
            Http::abort(
                422,
                'Kode kelas atau PIN belum cocok. Coba periksa bersama guru.',
            );
        }
        $limiter->clearAccount($account);
        Auth::login($user);
        Http::redirect('/beranda');
    }

    public function createLink(string $id): void
    {
        $actor = Auth::require('guru', 'ortu');
        Student::scoped($id, $actor);
        $token = bin2hex(random_bytes(24));
        DB::query(
            "INSERT INTO device_links(student_id,token_hash,created_by,expires_at) VALUES (?,?,?,now()+interval '10 minutes')",
            [$id, Security::hash($token), $actor['id']],
        );
        $_SESSION['pair_link'] =
            rtrim(Env::get('APP_URL'), '/') . '/tautkan/' . $token;
        Http::redirect(
            $actor['role'] === 'guru' ? '/guru/siswa/' . $id : '/orang-tua',
        );
    }

    public function confirmLink(string $token): void
    {
        $valid = DB::one(
            'SELECT id FROM device_links WHERE token_hash=? AND expires_at>now() AND used_at IS NULL AND revoked_at IS NULL',
            [Security::hash($token)],
        );
        if (!$valid) {
            Http::abort(
                410,
                'Tautan sudah digunakan atau kedaluwarsa. Minta tautan baru kepada guru.',
            );
        }
        View::render('pair', [
            'title' => 'Tautkan perangkat ini',
            'token' => $token,
        ]);
    }

    public function pair(string $token): void
    {
        $link = DB::one(
            'UPDATE device_links SET used_at=now() WHERE token_hash=? AND expires_at>now() AND used_at IS NULL AND revoked_at IS NULL RETURNING student_id',
            [Security::hash($token)],
        );
        if (!$link) {
            Http::abort(410, 'Tautan tidak berlaku. Minta tautan baru.');
        }
        $secret = bin2hex(random_bytes(32));
        DB::query(
            "INSERT INTO device_sessions(student_id,token_hash,expires_at) VALUES (?,?,now()+interval '30 days')",
            [$link['student_id'], Security::hash($secret)],
        );
        setcookie('bk_device', $secret, [
            'expires' => time() + 2592000,
            'path' => '/',
            'secure' => Env::get('APP_ENV') !== 'local',
            'httponly' => true,
            'samesite' => 'Lax',
        ]);
        $user = DB::one(
            'SELECT u.* FROM users u JOIN students s ON s.user_id=u.id WHERE s.id=?',
            [$link['student_id']],
        );
        Auth::login($user);
        $_SESSION['device_hash'] = Security::hash($secret);
        Http::redirect('/beranda');
    }

    public static function resume(): void
    {
        if (isset($_SESSION['device_hash'])) {
            $active = DB::one(
                'SELECT id FROM device_sessions WHERE token_hash=? AND revoked_at IS NULL AND expires_at>now()',
                [$_SESSION['device_hash']],
            );
            if (!$active) {
                $_SESSION = [];
            }
        }
        if (isset($_SESSION['user']) || empty($_COOKIE['bk_device'])) {
            return;
        }
        $hash = Security::hash($_COOKIE['bk_device']);
        $user = DB::one(
            'SELECT u.* FROM device_sessions d JOIN students s ON s.id=d.student_id JOIN users u ON u.id=s.user_id WHERE d.token_hash=? AND d.revoked_at IS NULL AND d.expires_at>now()',
            [$hash],
        );
        if ($user) {
            Auth::login($user);
            $_SESSION['device_hash'] = $hash;
        }
    }

    public function revoke(string $id): void
    {
        $actor = Auth::require('guru', 'ortu');
        Student::scoped($id, $actor);
        DB::query(
            'UPDATE device_sessions SET revoked_at=now() WHERE student_id=?',
            [$id],
        );
        DB::query(
            'UPDATE device_links SET revoked_at=now() WHERE student_id=?',
            [$id],
        );
        $_SESSION['notice'] =
            'Semua tautan dan sesi perangkat tertaut siswa telah dicabut.';
        Http::redirect(
            $actor['role'] === 'guru' ? '/guru/siswa/' . $id : '/orang-tua',
        );
    }
}
