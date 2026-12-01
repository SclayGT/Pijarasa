<?php
declare(strict_types=1);
namespace BahasaKita\Services;

use BahasaKita\Models\Student;
use BahasaKita\Support\{DB, Http};

final class Learning
{
    public function lessons(array $student): array
    {
        $tracks = (new AdaptationResolver())->tracks(
            Student::needs($student['id']),
        );
        $settings = Student::settings($student);
        return array_values(
            array_filter(
                DB::all(
                    'SELECT l.*,t.slug,t.title AS track_title,(SELECT count(*) FROM items i WHERE i.lesson_id=l.id) AS item_count FROM lessons l JOIN tracks t ON t.id=l.track_id WHERE l.level=? ORDER BY t.slug,l.position',
                    [$student['content_level']],
                ),
                static fn($l) => in_array($l['slug'], $tracks, true) &&
                    ($l['practice_mode'] !== 'braille' ||
                        $settings['braille_enabled']),
            ),
        );
    }

    public function lesson(array $student, string $id): array
    {
        foreach ($this->lessons($student) as $lesson) {
            if ($lesson['id'] === $id) {
                return $lesson;
            }
        }
        Http::abort(404, 'Materi ini belum tersedia untuk profil belajarmu.');
    }

    public function items(array $student, string $lessonId): array
    {
        $this->lesson($student, $lessonId);
        return DB::all(
            "SELECT i.*,coalesce(p.status,'belum') AS status FROM items i LEFT JOIN progress p ON p.item_id=i.id AND p.student_id=? WHERE i.lesson_id=? ORDER BY CASE WHEN p.status='dikuasai' THEN 1 ELSE 0 END,i.position",
            [$student['id'], $lessonId],
        );
    }

    public function record(array $student, array $payload): array
    {
        foreach (['id','item_id'] as $field) {
            if (!is_string($payload[$field] ?? null)) {
                Http::json(['error'=>'Data percobaan tidak valid.'],422);
            }
        }
        if (isset($payload['answer']) && (!is_string($payload['answer']) || mb_strlen($payload['answer']) > 1000)) {
            Http::json(['error'=>'Jawaban tidak valid.'],422);
        }
        $item = DB::one('SELECT * FROM items WHERE id::text=?', [
            (string) ($payload['item_id'] ?? ''),
        ]);
        if (!$item) {
            Http::json(['error' => 'Materi tidak ditemukan.'], 404);
        }
        $lesson = $this->lesson($student, $item['lesson_id']);
        $method = $payload['method'] ?? 'ketuk';
        if (
            !in_array(
                $method,
                ['kamera', 'suara', 'braille', 'ketuk', 'manual'],
                true,
            )
        ) {
            Http::json(['error' => 'Metode tidak valid.'], 422);
        }
        if ($method === 'manual' && $lesson['slug'] !== 'isyarat') {
            Http::json(
                ['error' => 'Penilaian mandiri hanya untuk latihan isyarat.'],
                422,
            );
        }
        if ($method === 'kamera' && $lesson['slug'] !== 'isyarat') {
            Http::json(
                ['error' => 'Metode kamera hanya untuk latihan isyarat.'],
                422,
            );
        }
        $answer = trim((string) ($payload['answer'] ?? ''));
        if ($method === 'suara') {
            $expected = array_column(
                json_decode($item['options'], true),
                'value',
            );
            if (
                !$expected &&
                preg_match('/^[a-z0-9]$/i', $item['correct_answer'])
            ) {
                $expected = [$item['correct_answer']];
            }
            $answer =
                (new VoiceAnswerMatcher())->match($answer, $expected) ?? '';
        }
        $correct =
            $method === 'manual'
                ? ($payload['manual_correct'] ?? false) === true
                : mb_strtolower(preg_replace('/\s+/u', ' ', $answer)) ===
                    mb_strtolower(trim($item['correct_answer']));
        $id = (string) ($payload['id'] ?? '');
        if (
            !preg_match(
                '/^[0-9a-f]{8}-[0-9a-f]{4}-[0-9a-f]{4}-[0-9a-f]{4}-[0-9a-f]{12}$/i',
                $id,
            )
        ) {
            Http::json(['error' => 'ID percobaan tidak valid.'], 422);
        }
        $previous = DB::one(
            'SELECT correct,item_id FROM attempts WHERE id=? AND student_id=?',
            [$id, $student['id']],
        );
        if ($previous && $previous['item_id'] === $item['id']) {
            return [
                'correct' => $previous['correct'],
                'status' => $previous['correct'] ? 'dikuasai' : 'sedang',
                'saved' => false,
                'explanation' => $item['description_text'],
            ];
        }
        $seconds = max(0, min(180, (int) ($payload['seconds'] ?? 0)));
        $confidence =
            isset($payload['confidence']) && is_numeric($payload['confidence'])
                ? max(0, min(1, (float) $payload['confidence']))
                : null;
        $inserted = DB::transaction(function () use (
            $id,
            $student,
            $item,
            $method,
            $correct,
            $confidence,
            $seconds,
        ): bool {
            $row = DB::one(
                'INSERT INTO attempts(id,student_id,item_id,method,correct,confidence) VALUES (?,?,?,?,?,?) ON CONFLICT(id) DO NOTHING RETURNING id',
                [
                    $id,
                    $student['id'],
                    $item['id'],
                    $method,
                    $correct ? 'true' : 'false',
                    $confidence,
                ],
            );
            if (!$row) {
                if (
                    !DB::one(
                        'SELECT id FROM attempts WHERE id=? AND student_id=? AND item_id=?',
                        [$id, $student['id'], $item['id']],
                    )
                ) {
                    Http::json(
                        ['error' => 'ID percobaan telah digunakan.'],
                        409,
                    );
                }
                return false;
            }
            DB::query(
                'INSERT INTO progress(student_id,item_id,status,last_practiced_at) VALUES (?,?,?,now()) ON CONFLICT(student_id,item_id) DO UPDATE SET status=excluded.status,last_practiced_at=now()',
                [$student['id'], $item['id'], $correct ? 'dikuasai' : 'sedang'],
            );
            DB::query(
                'INSERT INTO daily_activity(student_id,date,minutes,items_done,seconds) VALUES (?,?::date,?,1,?) ON CONFLICT(student_id,date) DO UPDATE SET items_done=daily_activity.items_done+1,seconds=daily_activity.seconds+excluded.seconds,minutes=(daily_activity.seconds+excluded.seconds)/60',
                [$student['id'], date('Y-m-d'), intdiv($seconds, 60), $seconds],
            );
            return true;
        });
        return [
            'correct' => $correct,
            'status' => $correct ? 'dikuasai' : 'sedang',
            'saved' => $inserted,
            'explanation' => $item['description_text'],
        ];
    }
}
