<?php
declare(strict_types=1);
namespace BahasaKita\Services;
use BahasaKita\Support\DB;
final class CatalogExporter
{
    public function export(): void
    {
        $lessons = DB::all(
            'SELECT l.id,l.level,l.title,l.practice_mode,t.slug FROM lessons l JOIN tracks t ON t.id=l.track_id ORDER BY l.level,t.slug,l.position',
        );
        $items = DB::all(
            'SELECT id,lesson_id,kind,label,description_text,audio_text,options,correct_answer,review_status FROM items ORDER BY lesson_id,position',
        );
        file_put_contents(
            BASE_PATH . '/public/assets/catalog.json',
            json_encode(
                compact('lessons', 'items'),
                JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR,
            ),
        );
    }
}
