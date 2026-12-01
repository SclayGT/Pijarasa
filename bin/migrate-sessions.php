<?php
declare(strict_types=1);
if (PHP_SAPI !== 'cli') {
    http_response_code(404);
    exit;
}
require dirname(__DIR__) . '/config/bootstrap.php';
BahasaKita\Support\DB::connection()->exec(file_get_contents(BASE_PATH . '/migrations/002_sessions.sql'));
echo "Tabel sesi database siap.\n";
