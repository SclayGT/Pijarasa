<?php
declare(strict_types=1);
namespace BahasaKita\Support;
final class Copy
{
    public static function forLevel(string $level): array
    {
        return require __DIR__ .
            '/Copy/' .
            (in_array($level, ['SD', 'SMP', 'SMA'], true) ? $level : 'SD') .
            '.php';
    }
}
