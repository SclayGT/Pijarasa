<?php
declare(strict_types=1);
namespace BahasaKita\Services;

use BahasaKita\Support\Http;

final class Auth
{
    public static function require(string ...$roles): array
    {
        $user = $_SESSION['user'] ?? null;
        if (!$user) {
            Http::redirect($roles === ['siswa'] ? '/masuk-siswa' : ($roles === ['guru'] ? '/guru' : '/masuk'));
        }
        if (!in_array($user['role'], $roles, true)) {
            Http::abort(
                403,
                'Akun ini tidak memiliki akses ke halaman tersebut.',
            );
        }
        return $user;
    }

    public static function login(array $user): void
    {
        session_regenerate_id(true);
        $_SESSION = [
            'user' => array_intersect_key(
                $user,
                array_flip(['id', 'role', 'display_name']),
            ),
        ];
    }
}
