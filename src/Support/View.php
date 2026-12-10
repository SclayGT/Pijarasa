<?php
declare(strict_types=1);
namespace BahasaKita\Support;

final class View
{
    public static function render(string $template, array $data = []): void
    {
        extract($data, EXTR_SKIP);
        $user = $_SESSION['user'] ?? null;
        if (
            $user &&
            $user['role'] === 'siswa' &&
            !isset($student) &&
            $template !== 'message'
        ) {
            $student = \BahasaKita\Models\Student::current();
            $settings = \BahasaKita\Models\Student::settings($student);
        }
        $level = strtolower($student['level'] ?? 'SD');
        $settings = $settings ?? [];
        $displayScope = $user
            ? Security::hash('display-preferences:' . $user['id'])
            : 'guest';
        $offlineProfile = null;
        if ($user && $user['role'] === 'siswa' && isset($student)) {
            $offlineProfile = [
                'student_id' => $student['id'],
                'display_scope' => $displayScope,
                'level' => $student['level'],
                'content_level' => $student['content_level'],
                'settings' => $settings,
                'lesson_ids' => array_column(
                    (new \BahasaKita\Services\Learning())->lessons($student),
                    'id',
                ),
                'expires_at' => (time() + 86400) * 1000,
            ];
        }
        $title = $title ?? 'BahasaKita';
        ob_start();
        require BASE_PATH . '/src/Views/' . $template . '.php';
        $content = ob_get_clean();
        require BASE_PATH . '/src/Views/layout.php';
    }
}
