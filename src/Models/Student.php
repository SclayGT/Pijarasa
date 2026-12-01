<?php
declare(strict_types=1);
namespace BahasaKita\Models;

use BahasaKita\Services\{Auth, AdaptationResolver};
use BahasaKita\Support\{DB, Http};

final class Student
{
    public static function canAccess(array $actor, string $studentId): bool
    {
        return match ($actor['role']) {
            'guru' => DB::one(
                'SELECT s.id FROM students s JOIN classes c ON c.id=s.class_id WHERE s.id=? AND c.teacher_id=?',
                [$studentId, $actor['id']],
            ) !== null,
            'ortu' => DB::one(
                "SELECT student_id FROM parent_links WHERE student_id=? AND parent_user_id=? AND status='active'",
                [$studentId, $actor['id']],
            ) !== null,
            'siswa' => DB::one(
                'SELECT id FROM students WHERE id=? AND user_id=?',
                [$studentId, $actor['id']],
            ) !== null,
            default => false,
        };
    }

    public static function scoped(string $id, array $actor): array
    {
        if (
            !preg_match('/^[0-9a-f]{8}-[0-9a-f]{4}-[0-9a-f]{4}-[0-9a-f]{4}-[0-9a-f]{12}$/i', $id) ||
            !self::canAccess($actor, $id)
        ) {
            Http::abort(404, 'Data siswa tidak ditemukan.');
        }
        return DB::one(
            'SELECT s.*, u.display_name, c.name AS class_name, c.join_code FROM students s JOIN users u ON s.user_id=u.id JOIN classes c ON c.id=s.class_id WHERE s.id=?',
            [$id],
        );
    }

    public static function current(): array
    {
        $user = Auth::require('siswa');
        $student = DB::one(
            'SELECT s.*, u.display_name FROM students s JOIN users u ON u.id=s.user_id WHERE user_id=?',
            [$user['id']],
        );
        if (!$student) {
            Http::abort(404, 'Profil siswa belum tersedia. Hubungi guru.');
        }
        return $student;
    }

    public static function needs(string $id): array
    {
        return DB::all(
            'SELECT category, vision_type, note FROM learning_needs WHERE student_id=? ORDER BY category',
            [$id],
        );
    }

    public static function settings(array $student): array
    {
        $row = DB::one(
            'SELECT settings FROM adaptation_settings WHERE student_id=?',
            [$student['id']],
        );
        return (new AdaptationResolver())->resolve(
            $student['level'],
            self::needs($student['id']),
            json_decode($row['settings'] ?? '{}', true),
        );
    }
}
