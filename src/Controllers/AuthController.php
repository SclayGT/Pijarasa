<?php
declare(strict_types=1);
namespace BahasaKita\Controllers;

use BahasaKita\Services\Auth;
use BahasaKita\Services\RateLimiter;
use BahasaKita\Support\{DB, Http, Security, View};

final class AuthController
{
    public function form(bool $register = false, string $loginPath = '/masuk'): void
    {
        View::render('auth', [
            'title' => $register ? 'Daftar guru' : ($loginPath === '/guru' ? 'Masuk guru' : 'Masuk pendamping'),
            'register' => $register,
            'loginPath' => $loginPath,
        ]);
    }

    public function submit(bool $register = false): void
    {
        $email = strtolower(Http::input('email'));
        $password = Http::input('password', 1024);
        $limiter = new RateLimiter();
        if (!$limiter->consume($email, $_SERVER['REMOTE_ADDR'])) {
            Http::abort(
                429,
                'Terlalu banyak percobaan. Tunggu 15 menit sebelum mencoba lagi.',
            );
        }
        if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            Http::abort(422, 'Masukkan alamat email yang valid.');
        }
        if ($register) {
            $name = Http::input('display_name', 80);
            if (mb_strlen($password) < 12 || $name === '') {
                Http::abort(
                    422,
                    'Isi nama dan kata sandi minimal 12 karakter.',
                );
            }
            try {
                $user = DB::one(
                    "INSERT INTO users (role, display_name, email, password_hash) VALUES ('guru', ?, ?, ?) RETURNING id, role, display_name",
                    [
                        $name,
                        $email,
                        password_hash($password, PASSWORD_ARGON2ID),
                    ],
                );
            } catch (\PDOException $error) {
                if ($error->getCode() === '23505') {
                    Http::abort(
                        422,
                        'Email tidak dapat digunakan. Coba masuk atau gunakan email lain.',
                    );
                }
                throw $error;
            }
        } else {
            $user = DB::one(
                "SELECT * FROM users WHERE email = ? AND role IN ('guru', 'ortu')",
                [$email],
            );
            $dummy =
                '$argon2id$v=19$m=65536,t=4,p=1$Mld1b2Q4ME5rVDJqbm9mNg$MKsRwV3SPhBpafFfdENHxWRXTrWZtTeTW1WjV63JUiA';
            if (
                !password_verify($password, $user['password_hash'] ?? $dummy) ||
                !$user
            ) {
                Http::abort(
                    422,
                    'Email atau kata sandi belum cocok. Periksa kembali.',
                );
            }
        }
        $limiter->clearAccount($email);
        Auth::login($user);
        Http::redirect($user['role'] === 'guru' ? '/guru' : '/orang-tua');
    }

    public function logout(): void
    {
        header('Clear-Site-Data: "storage"');
        if (isset($_SESSION['device_hash'])) {
            DB::query(
                'UPDATE device_sessions SET revoked_at=now() WHERE token_hash=?',
                [$_SESSION['device_hash']],
            );
        }
        setcookie('bk_device', '', [
            'expires' => time() - 3600,
            'path' => '/',
            'httponly' => true,
            'samesite' => 'Lax',
            'secure' => \BahasaKita\Support\Env::get('APP_ENV') !== 'local',
        ]);
        $_SESSION = [];
        session_regenerate_id(true);
        Http::redirect('/');
    }
}
