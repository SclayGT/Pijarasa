<?php
declare(strict_types=1);
namespace BahasaKita\Support;

final class Security
{
    public static function start(): void
    {
        if (!preg_match('/^[a-f0-9]{64}$/i', Env::get('APP_KEY'))) {
            http_response_code(503);
            exit(
                'Konfigurasi APP_KEY belum siap. Ikuti README untuk menyiapkan aplikasi.'
            );
        }
        header(
            "Content-Security-Policy: default-src 'self'; script-src 'self' 'wasm-unsafe-eval'; style-src 'self'; img-src 'self' data:; font-src 'self'; connect-src 'self'; media-src 'self' blob:; worker-src 'self' blob:; object-src 'none'; base-uri 'self'; frame-ancestors 'none'; form-action 'self'",
        );
        header(
            'Permissions-Policy: camera=(self), microphone=(self), geolocation=()',
        );
        header('X-Content-Type-Options: nosniff');
        header('Referrer-Policy: same-origin');
        header('Cache-Control: no-store');
        if (Env::get('APP_ENV') === 'production') {
            header(
                'Strict-Transport-Security: max-age=31536000; includeSubDomains',
            );
        }
        session_name('bahasakita');
        if (Env::get('SESSION_DRIVER', 'files') === 'database') {
            session_set_save_handler(new DatabaseSessionHandler(), true);
        } else {
            $sessionPath = BASE_PATH . '/var/sessions';
            if (!is_dir($sessionPath)) {
                mkdir($sessionPath, 0700, true);
            }
            session_save_path($sessionPath);
        }
        session_set_cookie_params([
            'lifetime' => 0,
            'path' => '/',
            'secure' => Env::get('APP_ENV') !== 'local',
            'httponly' => true,
            'samesite' => 'Lax',
        ]);
        ini_set('session.use_strict_mode', '1');
        session_start();
        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            $token = $_SERVER['HTTP_X_CSRF_TOKEN'] ?? ($_POST['_csrf'] ?? '');
            if (!is_string($token) || !hash_equals(self::token(), $token)) {
                Http::abort(
                    419,
                    'Sesi formulir berakhir. Muat ulang halaman dan coba lagi.',
                );
            }
        }
    }

    public static function token(): string
    {
        return $_SESSION['csrf'] ??= bin2hex(random_bytes(32));
    }

    public static function hash(string $value): string
    {
        return hash_hmac('sha256', $value, Env::get('APP_KEY'));
    }

    public static function uuid(): string
    {
        $bytes = random_bytes(16);
        $bytes[6] = chr((ord($bytes[6]) & 0x0f) | 0x40);
        $bytes[8] = chr((ord($bytes[8]) & 0x3f) | 0x80);
        $hex = bin2hex($bytes);
        return substr($hex, 0, 8) .
            '-' .
            substr($hex, 8, 4) .
            '-' .
            substr($hex, 12, 4) .
            '-' .
            substr($hex, 16, 4) .
            '-' .
            substr($hex, 20);
    }
}
