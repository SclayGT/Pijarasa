<?php
declare(strict_types=1);
require dirname(__DIR__) . '/config/bootstrap.php';
(new BahasaKita\Services\CatalogExporter())->export();
echo "Katalog publik tanpa data siswa diperbarui.\n";
