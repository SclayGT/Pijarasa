<?php
declare(strict_types=1);

if (PHP_SAPI === 'cli-server') {
    $path = parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH);
    $real = realpath(__DIR__ . $path);
    if (
        $path !== '/' &&
        $real &&
        str_starts_with($real, __DIR__ . DIRECTORY_SEPARATOR) &&
        is_file($real) &&
        pathinfo($real, PATHINFO_EXTENSION) !== 'php'
    ) {
        return false;
    }
}
require dirname(__DIR__) . '/config/bootstrap.php';
use BahasaKita\Support\{Router, View};
use BahasaKita\Controllers\{AuthController, TeacherController};

$router = new Router();
$auth = new AuthController();
$teacher = new TeacherController();
$router->add(
    'GET',
    '/',
    fn() => View::render('landing', ['title' => 'Belajar dengan caramu']),
);
$router->add('GET', '/masuk', fn() => $auth->form());
$router->add('POST', '/masuk', fn() => $auth->submit());
$router->add('GET', '/daftar-guru', fn() => $auth->form(true));
$router->add('POST', '/daftar-guru', fn() => $auth->submit(true));
$router->add('POST', '/keluar', fn() => $auth->logout());
$router->add('GET', '/guru', fn() => empty($_SESSION['user'])
    ? $auth->form(false, '/guru')
    : $teacher->home());
$router->add('POST', '/guru', fn() => $auth->submit());
$router->add('POST', '/guru/kelas', fn() => $teacher->createClass());
if (is_file(BASE_PATH . '/config/routes.php')) {
    require BASE_PATH . '/config/routes.php';
}
try {
    $router->dispatch();
} catch (Throwable $error) {
    error_log('BahasaKita request failure: ' . get_class($error));
    http_response_code(503);
    View::render('message', [
        'title' => 'Belum dapat dibuka',
        'message' =>
            'Layanan belum siap. Periksa konfigurasi database atau coba lagi sebentar.',
    ]);
}
