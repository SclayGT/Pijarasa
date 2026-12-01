<?php
declare(strict_types=1);
require dirname(__DIR__) . '/config/bootstrap.php';
BahasaKita\Support\DB::connection()->exec(
    file_get_contents(BASE_PATH . '/migrations/001_init.sql'),
);
echo "Migrasi selesai.\n";
