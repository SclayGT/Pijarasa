<?php
declare(strict_types=1);
namespace BahasaKita\Controllers;

use BahasaKita\Models\Student;
use BahasaKita\Services\{Auth, RateLimiter};
use BahasaKita\Support\{DB, Http, Security, View};

final class ParentController
{
    public function home(): void
    {
        $user = Auth::require('ortu');
        $children = DB::all(
            "SELECT s.id,u.display_name,s.level FROM parent_links p JOIN students s ON s.id=p.student_id JOIN users u ON u.id=s.user_id WHERE p.parent_user_id=? AND p.status='active' ORDER BY u.display_name",
            [$user['id']],
        );
        foreach ($children as &$child) {
            $child['summary'] = DB::one(
                'SELECT coalesce(sum(items_done),0) AS items,coalesce(sum(minutes),0) AS minutes,count(*) AS days FROM daily_activity WHERE student_id=? AND date>=?::date-6',
                [$child['id'], date('Y-m-d')],
            );
            $child['mastered'] = DB::one(
                "SELECT count(*) AS count FROM progress WHERE student_id=? AND status='dikuasai'",
                [$child['id']],
            )['count'];
        }
        unset($child);
        View::render(
            'parent',
            compact('children') + ['title' => 'Ringkasan belajar anak'],
        );
    }

    public function invite(string $id): void
    {
        $user = Auth::require('guru');
        Student::scoped($id, $user);
        $code = strtoupper(bin2hex(random_bytes(8)));
        DB::query(
            "INSERT INTO parent_invites(student_id,token_hash,expires_at,created_by) VALUES (?,?,now()+interval '2 days',?)",
            [$id, Security::hash($code), $user['id']],
        );
        $_SESSION['notice'] =
            'Kode penautan orang tua: ' .
            $code .
            '. Berlaku 2 hari dan hanya dapat digunakan sekali. Orang tua memasukkannya pada halaman Tautkan anak.';
        Http::redirect('/guru/siswa/' . $id);
    }

    public function form(): void
    {
        if (isset($_SESSION['user']) && $_SESSION['user']['role'] !== 'ortu') {
            Http::abort(
                403,
                'Keluar dari akun ini sebelum mendaftar sebagai orang tua.',
            );
        }
        View::render('parent-link', ['title' => 'Tautkan anak']);
    }

    public function link(): void
    {
        $existing = $_SESSION['user'] ?? null;
        if ($existing && $existing['role'] !== 'ortu') {
            Http::abort(403, 'Gunakan akun orang tua.');
        }
        $code = strtoupper(Http::input('code', 32));
        $email = strtolower(Http::input('email'));
        if (
            !(new RateLimiter())->consume(
                'parent:' . ($existing['id'] ?? $email),
                $_SERVER['REMOTE_ADDR'],
            )
        ) {
            Http::abort(429, 'Tunggu 15 menit sebelum mencoba lagi.');
        }
        $password = Http::input('password', 1024);
        $name = Http::input('display_name', 80);
        if (
            !$existing &&
            (!filter_var($email, FILTER_VALIDATE_EMAIL) ||
                mb_strlen($password) < 12 ||
                !$name)
        ) {
            Http::abort(
                422,
                'Lengkapi nama, email, dan kata sandi minimal 12 karakter.',
            );
        }
        if (
            !$existing &&
            DB::one('SELECT id FROM users WHERE email=?', [$email])
        ) {
            Http::abort(
                422,
                'Email sudah terdaftar. Masuk terlebih dahulu, lalu tautkan anak.',
            );
        }
        $parent = DB::transaction(function () use (
            $existing,
            $code,
            $email,
            $password,
            $name,
        ): array {
            $invite = DB::one(
                'UPDATE parent_invites SET used_at=now() WHERE token_hash=? AND used_at IS NULL AND expires_at>now() RETURNING student_id',
                [Security::hash($code)],
            );
            if (!$invite) {
                Http::abort(
                    422,
                    'Kode tidak berlaku, sudah digunakan, atau kedaluwarsa. Minta kode baru kepada guru.',
                );
            }
            $parent =
                $existing ??
                DB::one(
                    "INSERT INTO users(role,display_name,email,password_hash) VALUES ('ortu',?,?,?) RETURNING id,role,display_name",
                    [
                        $name,
                        $email,
                        password_hash($password, PASSWORD_ARGON2ID),
                    ],
                );
            DB::query(
                "INSERT INTO parent_links(parent_user_id,student_id,status) VALUES (?,?,'active') ON CONFLICT(parent_user_id,student_id) DO UPDATE SET status='active'",
                [$parent['id'], $invite['student_id']],
            );
            return $parent;
        });
        Auth::login($parent);
        Http::redirect('/orang-tua');
    }

    public function revoke(string $id): void
    {
        $user = Auth::require('guru');
        Student::scoped($id, $user);
        DB::transaction(function () use ($id): void {
            DB::query(
                "UPDATE parent_links SET status='revoked' WHERE student_id=?",
                [$id],
            );
            DB::query(
                'UPDATE parent_invites SET expires_at=now() WHERE student_id=? AND used_at IS NULL',
                [$id],
            );
        });
        $_SESSION['notice'] =
            'Akses orang tua dan kode penautan yang belum terpakai telah dicabut.';
        Http::redirect('/guru/siswa/' . $id);
    }
}
