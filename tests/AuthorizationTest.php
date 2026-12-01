<?php
declare(strict_types=1);
use BahasaKita\Models\Student;
use BahasaKita\Support\DB;
use PHPUnit\Framework\TestCase;

final class AuthorizationTest extends TestCase
{
    public function testTeacherParentAndStudentScopes(): void
    {
        DB::connection()->beginTransaction();
        try {
            $teacher = DB::one(
                "INSERT INTO users(role,display_name) VALUES ('guru','Contoh data') RETURNING *",
            );
            $other = DB::one(
                "INSERT INTO users(role,display_name) VALUES ('guru','Contoh data lain') RETURNING *",
            );
            $parent = DB::one(
                "INSERT INTO users(role,display_name) VALUES ('ortu','Contoh wali') RETURNING *",
            );
            $user = DB::one(
                "INSERT INTO users(role,display_name) VALUES ('siswa','Contoh siswa') RETURNING *",
            );
            $class = DB::one(
                "INSERT INTO classes(teacher_id,name,level,join_code) VALUES (?,'Contoh kelas','SD',?) RETURNING id",
                [$teacher['id'], bin2hex(random_bytes(8))],
            );
            $student = DB::one(
                "INSERT INTO students(user_id,class_id,level,content_level,consent_at,consent_by,created_by,pin_lookup) VALUES (?,?,'SD','SD',now(),?,?,'test') RETURNING id",
                [$user['id'], $class['id'], $teacher['id'], $teacher['id']],
            );
            self::assertTrue(Student::canAccess($teacher, $student['id']));
            self::assertFalse(Student::canAccess($other, $student['id']));
            self::assertTrue(Student::canAccess($user, $student['id']));
            self::assertFalse(Student::canAccess($parent, $student['id']));
            DB::query("INSERT INTO parent_links VALUES (?,?,'active')", [
                $parent['id'],
                $student['id'],
            ]);
            self::assertTrue(Student::canAccess($parent, $student['id']));
            DB::query(
                "UPDATE parent_links SET status='revoked' WHERE parent_user_id=?",
                [$parent['id']],
            );
            self::assertFalse(Student::canAccess($parent, $student['id']));
        } finally {
            DB::connection()->rollBack();
        }
    }
}
