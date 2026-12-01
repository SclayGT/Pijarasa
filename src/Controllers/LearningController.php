<?php
declare(strict_types=1);
namespace BahasaKita\Controllers;

use BahasaKita\Models\Student;
use BahasaKita\Services\{Auth, Learning};
use BahasaKita\Support\{Copy, DB, Http, View};

final class LearningController
{
    public function home(): void
    {
        $student = Student::current();
        $settings = Student::settings($student);
        $copy = Copy::forLevel($student['level']);
        $lessons = (new Learning())->lessons($student);
        $activity = DB::one(
            'SELECT * FROM daily_activity WHERE student_id=? AND date=?::date',
            [$student['id'], date('Y-m-d')],
        );
        $weekly = DB::one(
            'SELECT coalesce(sum(items_done),0) AS items_done,count(*) AS days FROM daily_activity WHERE student_id=? AND date>=?::date-6',
            [$student['id'], date('Y-m-d')],
        );
        $dates = array_column(
            DB::all(
                'SELECT date FROM daily_activity WHERE student_id=? AND items_done>0 ORDER BY date DESC',
                [$student['id']],
            ),
            'date',
        );
        $cursor = new \DateTimeImmutable(
            in_array(date('Y-m-d'), $dates, true) ? 'today' : 'yesterday',
        );
        $streak = 0;
        while (in_array($cursor->format('Y-m-d'), $dates, true)) {
            $streak++;
            $cursor = $cursor->modify('-1 day');
        }
        $mastered = DB::one(
            "SELECT count(*) AS total FROM progress WHERE student_id=? AND status='dikuasai'",
            [$student['id']],
        );
        $recent = DB::one(
            'SELECT i.lesson_id FROM attempts a JOIN items i ON i.id=a.item_id WHERE a.student_id=? ORDER BY a.created_at DESC LIMIT 1',
            [$student['id']],
        );
        $continue =
            current(
                array_filter(
                    $lessons,
                    fn($l) => $l['id'] === ($recent['lesson_id'] ?? ''),
                ),
            ) ?:
            $lessons[0] ?? null;
        $assignments = DB::all(
            'SELECT a.due_date,l.id,l.title FROM assignments a JOIN lessons l ON l.id=a.lesson_id WHERE a.class_id=? AND a.due_date>=?::date ORDER BY a.due_date',
            [$student['class_id'], date('Y-m-d')],
        );
        $allowed = array_column($lessons, 'id');
        $assignments = array_filter(
            $assignments,
            fn($a) => in_array($a['id'], $allowed, true),
        );
        View::render(
            'student-home',
            compact(
                'student',
                'settings',
                'copy',
                'lessons',
                'activity',
                'weekly',
                'mastered',
                'continue',
                'assignments',
                'streak',
            ) + ['title' => 'Beranda'],
        );
    }

    public function lessons(?string $module = null): void
    {
        $student = Student::current();
        $settings = Student::settings($student);
        $copy = Copy::forLevel($student['level']);
        $learning = new Learning();
        if (
            $module &&
            !in_array($module, ['umum', 'isyarat', 'braille_audio'], true)
        ) {
            $lesson = $learning->lesson($student, $module);
            $items = $learning->items($student, $lesson['id']);
            if (
                $lesson['slug'] === 'umum' &&
                ($settings['audio_mode'] === 'full' ||
                    $settings['voice_answer'] !== 'off')
            ) {
                View::render(
                    'audio-practice',
                    compact(
                        'student',
                        'settings',
                        'copy',
                        'lesson',
                        'items',
                    ) + ['title' => $lesson['title']],
                );
                return;
            }
            View::render(
                'lesson',
                compact('student', 'settings', 'copy', 'lesson', 'items') + [
                    'title' => $lesson['title'],
                ],
            );
            return;
        }
        $lessons = $learning->lessons($student);
        if ($module) {
            $lessons = array_filter($lessons, fn($l) => $l['slug'] === $module);
        }
        View::render(
            'lessons',
            compact('student', 'settings', 'lessons') + [
                'title' => 'Pilih kegiatan belajar',
            ],
        );
    }

    public function dictionary(?string $id = null): void
    {
        $user = Auth::require('guru', 'siswa');
        $student = $user['role'] === 'siswa' ? Student::current() : null;
        $settings = $student ? Student::settings($student) : [];
        $level =
            $student['content_level'] ??
            (in_array($_GET['level'] ?? '', ['SD', 'SMP', 'SMA'], true)
                ? $_GET['level']
                : 'SD');
        $q = mb_substr(trim((string) ($_GET['q'] ?? '')), 0, 100);
        $kind = in_array(
            $_GET['kind'] ?? '',
            ['huruf', 'angka', 'kata', 'soal'],
            true,
        )
            ? $_GET['kind']
            : '';
        $params = [$level, '%' . $q . '%', '%' . $q . '%'];
        $sql =
            'SELECT i.*,l.title AS lesson_title,t.title AS track_title,t.slug FROM items i JOIN lessons l ON l.id=i.lesson_id JOIN tracks t ON t.id=l.track_id WHERE l.level=? AND (i.label ILIKE ? OR i.description_text ILIKE ?)';
        if ($kind) {
            $sql .= ' AND i.kind=?';
            $params[] = $kind;
        }
        if ($id) {
            $sql .= ' AND i.id::text=?';
            $params[] = $id;
        }
        $items = DB::all($sql . ' ORDER BY i.label LIMIT 300', $params);
        if ($student) {
            $ids = array_column((new Learning())->lessons($student), 'id');
            $items = array_values(
                array_filter(
                    $items,
                    fn($item) => in_array($item['lesson_id'], $ids, true),
                ),
            );
        }
        if ($id && !$items) {
            Http::abort(404, 'Entri kamus tidak ditemukan.');
        }
        View::render(
            'dictionary',
            compact(
                'student',
                'settings',
                'items',
                'q',
                'kind',
                'level',
                'id',
            ) + ['title' => $id ? $items[0]['label'] : 'Kamus belajar'],
        );
    }

    public function progress(): void
    {
        $student = Student::current();
        $settings = Student::settings($student);
        $copy = Copy::forLevel($student['level']);
        $progress = DB::all(
            'SELECT i.label,l.title,p.status,p.last_practiced_at FROM progress p JOIN items i ON i.id=p.item_id JOIN lessons l ON l.id=i.lesson_id WHERE p.student_id=? ORDER BY p.last_practiced_at DESC',
            [$student['id']],
        );
        $activity = DB::all(
            'SELECT * FROM daily_activity WHERE student_id=? ORDER BY date DESC LIMIT 14',
            [$student['id']],
        );
        View::render(
            'progress',
            compact('student', 'settings', 'copy', 'progress', 'activity') + [
                'title' => $copy['progress'],
            ],
        );
    }

    public function attempt(): void
    {
        $student = Student::current();
        $body = file_get_contents('php://input', false, null, 0, 8193);
        if (strlen($body) > 8192) {
            Http::json(['error'=>'Data percobaan terlalu besar.'],413);
        }
        $payload = json_decode($body, true);
        if (
            !is_array($payload) ||
            ($payload['student_id'] ?? '') !== $student['id']
        ) {
            Http::json(
                [
                    'error' =>
                        'Masuk dengan akun siswa yang mengerjakan latihan ini.',
                ],
                403,
            );
        }
        Http::json((new Learning())->record($student, $payload));
    }
}
