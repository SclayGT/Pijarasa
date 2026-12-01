<?php
declare(strict_types=1);
namespace BahasaKita\Support;

final class Env
{
    public static function load(string $path): void
    {
        if (!is_file($path)) {
            return;
        }
        foreach (
            file($path, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES)
            as $line
        ) {
            $line = ltrim($line, "\xEF\xBB\xBF");
            if (
                str_starts_with(trim($line), '#') ||
                !str_contains($line, '=')
            ) {
                continue;
            }
            [$key, $value] = explode('=', $line, 2);
            if (getenv(trim($key)) === false) {
                putenv(trim($key) . '=' . trim(trim($value), "\"'"));
            }
        }
    }

    public static function get(string $key, string $default = ''): string
    {
        $value = getenv($key);
        return $value === false ? $default : $value;
    }
}
