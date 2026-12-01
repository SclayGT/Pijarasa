<?php
declare(strict_types=1);

use BahasaKita\Support\Env;
use BahasaKita\Support\Security;

define('BASE_PATH', dirname(__DIR__));
spl_autoload_register(static function (string $class): void {
    $prefix = 'BahasaKita\\';
    if (str_starts_with($class, $prefix)) {
        $file =
            BASE_PATH .
            '/src/' .
            str_replace('\\', '/', substr($class, strlen($prefix))) .
            '.php';
        if (is_file($file)) {
            require $file;
        }
    }
});
Env::load(BASE_PATH . '/.env');
date_default_timezone_set('Asia/Jakarta');
if (PHP_SAPI !== 'cli') {
    Security::start();
}
function e(mixed $value): string
{
    return htmlspecialchars(
        (string) $value,
        ENT_QUOTES | ENT_SUBSTITUTE,
        'UTF-8',
    );
}
function csrf(): string
{
    return '<input type="hidden" name="_csrf" value="' .
        e(Security::token()) .
        '">';
}
