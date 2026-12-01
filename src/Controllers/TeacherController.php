<?php
declare(strict_types=1);
namespace BahasaKita\Controllers;

use BahasaKita\Services\Auth;
use BahasaKita\Support\{DB, Http, View};

final class TeacherController
{
    public function home(): void
    {
        $user = Auth::require('guru');
        $classes = DB::all(
            'SELECT c.*, (SELECT count(*) FROM students s WHERE s.class_id=c.id) AS student_count FROM classes c WHERE teacher_id=? ORDER BY created_at',
            [$user['id']],
        );
        $students = DB::all(
            'SELECT s.*, u.display_name, c.name AS class_name FROM students s JOIN users u ON u.id=s.user_id JOIN classes c ON c.id=s.class_id WHERE c.teacher_id=? ORDER BY u.display_name',
            [$user['id']],
        );
        $filter = $_SESSION['teacher_filter'] ?? '';
        foreach ($students as &$row) {
            $row['needs'] = \BahasaKita\Models\Student::needs($row['id']);
            $row[
                'recommendations'
            ] = \BahasaKita\Services\SupportRecommendations::forNeeds(
                $row['needs'],
            );
        }
        unset($row);
        if ($filter) {
            $students = array_filter(
                $students,
                fn($row) => in_array(
                    $filter,
                    array_column($row['needs'], 'category'),
                    true,
                ),
            );
        }
        View::render('teacher', [
            'title' => 'Ruang guru',
            'classes' => $classes,
            'students' => $students,
            'filter' => $filter,
        ]);
    }

    public function filter(): void
    {
        Auth::require('guru');
        $category = Http::input('category');
        $_SESSION['teacher_filter'] = isset(
            \BahasaKita\Services\AdaptationResolver::NEEDS[$category],
        )
            ? $category
            : '';
        Http::redirect('/guru');
    }

    public function createClass(): void
    {
        $user = Auth::require('guru');
        $name = Http::input('name', 80);
        $level = Http::input('level');
        if (!$name || !in_array($level, ['SD', 'SMP', 'SMA'], true)) {
            Http::abort(422, 'Lengkapi nama kelas dan jenjang.');
        }
        DB::query(
            'INSERT INTO classes (teacher_id, name, level, join_code) VALUES (?, ?, ?, ?)',
            [$user['id'], $name, $level, strtoupper(bin2hex(random_bytes(4)))],
        );
        Http::redirect('/guru');
    }
}
