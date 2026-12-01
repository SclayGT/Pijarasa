<?php
declare(strict_types=1);

use BahasaKita\Controllers\{StudentSetupController, StudentAuthController};
use BahasaKita\Models\Student;
use BahasaKita\Support\View;

$setup = new StudentSetupController();
$studentAuth = new StudentAuthController();
StudentAuthController::resume();
$router->add('GET', '/guru/siswa/baru', fn() => $setup->form());
$router->add('POST', '/guru/siswa/baru', fn() => $setup->save());
$router->add('GET', '/guru/siswa/{id}', fn($id) => $setup->form($id));
$router->add('POST', '/guru/siswa/{id}', fn($id) => $setup->save($id));
$router->add('POST', '/api/penyesuaian', fn() => $setup->preview());
$router->add('GET', '/masuk-siswa', fn() => $studentAuth->form());
$router->add('POST', '/masuk-siswa', fn() => $studentAuth->login());
$router->add(
    'GET',
    '/tautkan/{token}',
    fn($token) => $studentAuth->confirmLink($token),
);
$router->add(
    'POST',
    '/tautkan/{token}',
    fn($token) => $studentAuth->pair($token),
);
$router->add(
    'POST',
    '/guru/siswa/{id}/tautkan',
    fn($id) => $studentAuth->createLink($id),
);
$router->add(
    'POST',
    '/guru/siswa/{id}/cabut',
    fn($id) => $studentAuth->revoke($id),
);
$learning = new \BahasaKita\Controllers\LearningController();
$router->add('GET', '/beranda', fn() => $learning->home());
$router->add('GET', '/belajar', fn() => $learning->lessons());
$router->add(
    'GET',
    '/belajar/{modul}',
    fn($modul) => $learning->lessons($modul),
);
$router->add('GET', '/kamus', fn() => $learning->dictionary());
$router->add('GET', '/kamus/{id}', fn($id) => $learning->dictionary($id));
$router->add('GET', '/progres', fn() => $learning->progress());
$router->add('POST', '/api/percobaan', fn() => $learning->attempt());
$practice = new \BahasaKita\Controllers\PracticeController();
$router->add('GET', '/latihan/isyarat', fn() => $practice->show('isyarat'));
$router->add('GET', '/latihan/audio', fn() => $practice->show('audio'));
$router->add('GET', '/latihan/braille', fn() => $practice->show('braille'));
$parents = new \BahasaKita\Controllers\ParentController();
$assignments = new \BahasaKita\Controllers\AssignmentController();
$router->add('GET', '/orang-tua', fn() => $parents->home());
$router->add('GET', '/orang-tua/tautkan', fn() => $parents->form());
$router->add('POST', '/orang-tua/tautkan', fn() => $parents->link());
$router->add(
    'POST',
    '/guru/siswa/{id}/orang-tua',
    fn($id) => $parents->invite($id),
);
$router->add(
    'POST',
    '/guru/siswa/{id}/putus-orang-tua',
    fn($id) => $parents->revoke($id),
);
$router->add(
    'POST',
    '/orang-tua/{id}/tautkan',
    fn($id) => $studentAuth->createLink($id),
);
$router->add(
    'POST',
    '/orang-tua/{id}/cabut',
    fn($id) => $studentAuth->revoke($id),
);
$router->add('GET', '/guru/tugas', fn() => $assignments->index());
$router->add('POST', '/guru/tugas', fn() => $assignments->create());
$router->add('POST', '/guru/filter', fn() => $teacher->filter());
$router->add(
    'GET',
    '/tentang',
    fn() => View::render('about', ['title' => 'Tentang BahasaKita']),
);
$router->add(
    'GET',
    '/dampak',
    fn() => View::render('impact', ['title' => 'Masalah dan dampak']),
);
$router->add('GET', '/api/sesi', function (): void {
    $student = Student::current();
    \BahasaKita\Support\Http::json([
        'student_id' => $student['id'],
        'csrf' => \BahasaKita\Support\Security::token(),
    ]);
});
$router->add('GET', '/media/{id}', function (string $id): void {
    $user = \BahasaKita\Services\Auth::require('guru', 'siswa');
    $item = \BahasaKita\Support\DB::one(
        'SELECT * FROM items WHERE id::text=?',
        [$id],
    );
    if (!$item || !$item['media_path']) {
        \BahasaKita\Support\Http::abort(404, 'Media belum tersedia.');
    }
    if ($user['role'] === 'siswa') {
        (new \BahasaKita\Services\Learning())->lesson(
            Student::current(),
            $item['lesson_id'],
        );
    }
    $media = (new \BahasaKita\Services\Storage())->read($item['media_path']);
    header('Content-Type: ' . $media['mime']);
    echo $media['body'];
});
