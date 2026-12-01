<?php
declare(strict_types=1);
namespace BahasaKita\Controllers;
use BahasaKita\Services\Auth;
use BahasaKita\Support\{DB, Http, View};
final class AssignmentController
{
    public function index(): void
    {
        $user = Auth::require('guru');
        $classes = DB::all(
            'SELECT * FROM classes WHERE teacher_id=? ORDER BY name',
            [$user['id']],
        );
        $lessons = DB::all(
            'SELECT l.*,t.title AS track_title FROM lessons l JOIN tracks t ON t.id=l.track_id ORDER BY l.level,t.slug,l.position',
        );
        $assignments = DB::all(
            'SELECT a.*,c.name AS class_name,l.title FROM assignments a JOIN classes c ON c.id=a.class_id JOIN lessons l ON l.id=a.lesson_id WHERE c.teacher_id=? ORDER BY a.due_date DESC',
            [$user['id']],
        );
        View::render(
            'assignments',
            compact('classes', 'lessons', 'assignments') + [
                'title' => 'Tugas kelas',
            ],
        );
    }
    public function create(): void
    {
        $user = Auth::require('guru');
        $class = DB::one(
            'SELECT * FROM classes WHERE id::text=? AND teacher_id=?',
            [Http::input('class_id'), $user['id']],
        );
        $lesson = DB::one('SELECT * FROM lessons WHERE id::text=?', [
            Http::input('lesson_id'),
        ]);
        $due = Http::input('due_date');
        $date = \DateTimeImmutable::createFromFormat('!Y-m-d', $due);
        if (
            !$class ||
            !$lesson ||
            !$date ||
            $date->format('Y-m-d') !== $due ||
            $due < date('Y-m-d')
        ) {
            Http::abort(422, 'Pilih kelas, pelajaran, dan tenggat yang valid.');
        }
        if ($lesson['level'] !== $class['level']) {
            Http::abort(
                422,
                'Jenjang pelajaran harus sesuai dengan jenjang kelas.',
            );
        }
        DB::query(
            'INSERT INTO assignments(class_id,lesson_id,due_date,created_by) VALUES (?,?,?,?)',
            [$class['id'], $lesson['id'], $due, $user['id']],
        );
        Http::redirect('/guru/tugas');
    }
}
