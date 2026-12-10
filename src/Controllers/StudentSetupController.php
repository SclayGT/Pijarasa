<?php
declare(strict_types=1);
namespace BahasaKita\Controllers;

use BahasaKita\Models\Student;
use BahasaKita\Services\{Auth, AdaptationResolver};
use BahasaKita\Support\{DB, Http, Security, View};

final class StudentSetupController
{
    public function form(?string $id = null): void
    {
        $user = Auth::require('guru');
        $student = $id ? Student::scoped($id, $user) : null;
        $studentPin = $student
            ? \BahasaKita\Services\StudentPin::fromLookup($student['pin_lookup'])
            : null;
        $classes = DB::all(
            'SELECT * FROM classes WHERE teacher_id=? ORDER BY name',
            [$user['id']],
        );
        if (!$classes) {
            Http::redirect('/guru');
        }
        $needs = $id ? Student::needs($id) : [];
        $row = $id
            ? DB::one(
                'SELECT settings FROM adaptation_settings WHERE student_id=?',
                [$id],
            )
            : null;
        $overrides = json_decode($row['settings'] ?? '{}', true);
        $resolved = (new AdaptationResolver())->resolve(
            $student['level'] ?? 'SD',
            $needs,
            $overrides,
        );
        $progress = $id
            ? DB::all(
                'SELECT i.label,p.status,p.last_practiced_at FROM progress p JOIN items i ON i.id=p.item_id WHERE p.student_id=? ORDER BY p.last_practiced_at DESC LIMIT 30',
                [$id],
            )
            : [];
        $mistakes = $id
            ? DB::all(
                'SELECT i.label,count(*) AS count FROM attempts a JOIN items i ON i.id=a.item_id WHERE a.student_id=? AND NOT a.correct GROUP BY i.id,i.label ORDER BY count DESC LIMIT 5',
                [$id],
            )
            : [];
        View::render(
            'student-form',
            compact(
                'student',
                'studentPin',
                'classes',
                'needs',
                'overrides',
                'resolved',
                'progress',
                'mistakes',
            ) + ['title' => $id ? 'Profil siswa' : 'Tambah siswa'],
        );
    }

    public function preview(): void
    {
        Auth::require('guru');
        $needs = $this->needsFromInput();
        Http::json(
            (new AdaptationResolver())->resolve(Http::input('level'), $needs),
        );
    }

    private function needsFromInput(): array
    {
        $selected = $_POST['needs'] ?? [];
        if (!is_array($selected)) {
            Http::abort(422, 'Pilihan kebutuhan tidak valid.');
        }
        $needs = [];
        foreach (array_unique($selected) as $category) {
            if (
                !is_string($category) ||
                !isset(AdaptationResolver::NEEDS[$category])
            ) {
                Http::abort(422, 'Pilihan kebutuhan tidak valid.');
            }
            $needs[] = [
                'category' => $category,
                'vision_type' =>
                    $category === 'tunanetra'
                        ? (Http::input('vision_type') === 'low'
                            ? 'low'
                            : 'total')
                        : null,
                'note' =>
                    $category === 'lainnya' ? Http::input('note', 500) : null,
            ];
        }
        return $needs ?: [
                [
                    'category' => 'belum_tahu',
                    'vision_type' => null,
                    'note' => null,
                ],
            ];
    }

    public function save(?string $id = null): void
    {
        $user = Auth::require('guru');
        $existing = $id ? Student::scoped($id, $user) : null;
        $class = DB::one(
            'SELECT * FROM classes WHERE id::text=? AND teacher_id=?',
            [Http::input('class_id'), $user['id']],
        );
        $level = Http::input('level');
        $contentLevel = Http::input('content_level') ?: $level;
        $name = Http::input('display_name', 80);
        $birth = Http::input('birth_year');
        if (
            !$class ||
            !$name ||
            !in_array($level, ['SD', 'SMP', 'SMA'], true) ||
            !in_array($contentLevel, ['SD', 'SMP', 'SMA'], true) ||
            (!$existing && Http::input('consent') !== 'yes')
        ) {
            Http::abort(
                422,
                'Lengkapi data siswa dan persetujuan orang tua atau wali.',
            );
        }
        if (
            $birth !== '' &&
            (!ctype_digit($birth) ||
                (int) $birth < 1900 ||
                (int) $birth > (int) date('Y'))
        ) {
            Http::abort(422, 'Tahun lahir tidak valid.');
        }
        $needs = $this->needsFromInput();
        $overrides = [];
        foreach (AdaptationResolver::LABELS as $key => $label) {
            $value = Http::input('setting_' . $key);
            if (in_array($value, ['on', 'off'], true)) {
                $overrides[$key] = $value === 'on';
            }
        }
        $voice = Http::input('voice_answer');
        if (in_array($voice, ['push', 'auto'], true)) {
            $overrides['voice_answer'] = $voice;
        }
        foreach (
            [
                'contrast' => ['normal', 'high', 'max'],
                'text_scale' => ['normal', 'large', 'xl'],
                'font_family' => ['lexend', 'dyslexia'],
                'audio_mode' => ['off', 'full'],
            ]
            as $key => $allowed
        ) {
            $value = Http::input($key);
            if (in_array($value, $allowed, true)) {
                $overrides[$key] = $value;
            }
        }
        foreach (['session_minutes', 'items_per_round'] as $key) {
            $value = Http::input($key);
            if (ctype_digit($value)) {
                $overrides[$key] = max(1, min(20, (int) $value));
            }
        }
        $pin = null;
        $id = DB::transaction(function () use (
            $existing,
            $class,
            $name,
            $level,
            $contentLevel,
            $birth,
            $user,
            $needs,
            $overrides,
            &$pin,
        ): string {
            if ($existing) {
                $id = $existing['id'];
                DB::query('UPDATE users SET display_name=? WHERE id=?', [
                    $name,
                    $existing['user_id'],
                ]);
                DB::query(
                    'UPDATE students SET class_id=?,level=?,content_level=?,birth_year=? WHERE id=?',
                    [$class['id'], $level, $contentLevel, $birth ?: null, $id],
                );
            } else {
                do {
                    $pin = str_pad(
                        (string) random_int(0, 9999),
                        4,
                        '0',
                        STR_PAD_LEFT,
                    );
                } while (
                    DB::one(
                        'SELECT id FROM students WHERE class_id=? AND pin_lookup=?',
                        [$class['id'], Security::hash($pin)],
                    )
                );
                $studentUser = DB::one(
                    "INSERT INTO users(role,display_name,pin_hash) VALUES ('siswa',?,?) RETURNING id",
                    [$name, password_hash($pin, PASSWORD_ARGON2ID)],
                );
                $student = DB::one(
                    'INSERT INTO students(user_id,class_id,level,content_level,birth_year,consent_at,consent_by,created_by,pin_lookup) VALUES (?,?,?,?,?,now(),?,?,?) RETURNING id',
                    [
                        $studentUser['id'],
                        $class['id'],
                        $level,
                        $contentLevel,
                        $birth ?: null,
                        $user['id'],
                        $user['id'],
                        Security::hash($pin),
                    ],
                );
                $id = $student['id'];
            }
            DB::query('DELETE FROM learning_needs WHERE student_id=?', [$id]);
            foreach ($needs as $need) {
                DB::query(
                    'INSERT INTO learning_needs(student_id,category,vision_type,note) VALUES (?,?,?,?)',
                    [
                        $id,
                        $need['category'],
                        $need['vision_type'],
                        $need['note'],
                    ],
                );
            }
            DB::query(
                'INSERT INTO adaptation_settings(student_id,settings) VALUES (?,?::jsonb) ON CONFLICT(student_id) DO UPDATE SET settings=excluded.settings',
                [$id, json_encode($overrides)],
            );
            return $id;
        });
        $_SESSION['notice'] = $pin
            ? 'Siswa tersimpan. PIN: ' .
                $pin .
                '. PIN juga dapat dilihat pada profil siswa di ruang guru.'
            : 'Perubahan profil tersimpan.';
        Http::redirect('/guru/siswa/' . $id);
    }
}
