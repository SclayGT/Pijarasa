<?php
declare(strict_types=1);
require dirname(__DIR__) . '/config/bootstrap.php';
use BahasaKita\Support\DB;
use BahasaKita\Services\Storage;
if ($argc !== 3) {
    fwrite(STDERR, "Penggunaan: php bin/upload-media.php ID_ITEM BERKAS\n");
    exit(1);
}
$item = DB::one('SELECT id FROM items WHERE id::text=?', [$argv[1]]);
if (!$item) {
    fwrite(STDERR, "Item tidak ditemukan.\n");
    exit(1);
}
$path = (new Storage())->upload($argv[2], $item['id']);
DB::query('UPDATE items SET media_path=? WHERE id=?', [$path, $item['id']]);
echo "Media tersimpan. Status tinjauan tidak diubah.\n";
