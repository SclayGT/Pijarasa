<?php
declare(strict_types=1);

use BahasaKita\Support\DB;
use PHPUnit\Framework\TestCase;

final class SchemaTest extends TestCase
{
    public function testAllApplicationTablesHaveRlsAndNoPublicPolicies(): void
    {
        $tables = ['users','classes','students','learning_needs','adaptation_settings','parent_links','device_links','device_sessions','parent_invites','tracks','lessons','items','attempts','progress','daily_activity','assignments','login_limits'];
        foreach ($tables as $table) {
            $row = DB::one('SELECT relrowsecurity FROM pg_class WHERE oid=to_regclass(?)', ['public.'.$table]);
            self::assertTrue($row['relrowsecurity'], $table);
            self::assertSame(0, (int) DB::one('SELECT count(*) AS count FROM pg_policies WHERE schemaname=? AND tablename=?', ['public',$table])['count']);
        }
    }

    public function testSeedLessonSizesAndNullMedia(): void
    {
        $bad = DB::one('SELECT count(*) AS count FROM (SELECT l.id,count(i.id) AS total FROM lessons l LEFT JOIN items i ON i.lesson_id=l.id GROUP BY l.id HAVING count(i.id)<10 OR count(i.id)>15) counts');
        self::assertSame(0, (int) $bad['count']);
        self::assertSame(543, (int) DB::one('SELECT count(*) AS count FROM items')['count']);
        self::assertSame(0, (int) DB::one("SELECT count(*) AS count FROM items WHERE review_status<>'perlu_ditinjau' OR media_path IS NOT NULL")['count']);
    }
}
