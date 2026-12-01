<?php
declare(strict_types=1);
namespace BahasaKita\Controllers;

use BahasaKita\Models\Student;
use BahasaKita\Services\Learning;
use BahasaKita\Support\{Copy, Http, View};

final class PracticeController
{
    public function show(string $mode): void
    {
        $student = Student::current();
        $settings = Student::settings($student);
        $copy = Copy::forLevel($student['level']);
        $learning = new Learning();
        $lessons = array_values(
            array_filter(
                $learning->lessons($student),
                fn($l) => $l['practice_mode'] === $mode,
            ),
        );
        $requested = (string) ($_GET['lesson'] ?? '');
        $lesson =
            current(
                array_filter($lessons, fn($l) => $l['id'] === $requested),
            ) ?:
            ($requested === ''
                ? $lessons[0] ?? null
                : null);
        if (!$lesson) {
            Http::abort(
                404,
                'Latihan ini belum tersedia untuk profil belajarmu.',
            );
        }
        $items = $learning->items($student, $lesson['id']);
        if ($mode === 'isyarat') {
            $modelAvailable =
                is_file(BASE_PATH . '/public/models/bisindo/model.json') &&
                is_file(BASE_PATH . '/public/models/bisindo/labels.json');
            View::render(
                'sign-practice',
                compact(
                    'student',
                    'settings',
                    'copy',
                    'lesson',
                    'items',
                    'modelAvailable',
                ) + ['title' => 'Latihan isyarat'],
            );
        } else {
            View::render(
                $mode . '-practice',
                compact('student', 'settings', 'copy', 'lesson', 'items') + [
                    'title' =>
                        $mode === 'audio' ? 'Latihan audio' : 'Latihan Braille',
                ],
            );
        }
    }
}
