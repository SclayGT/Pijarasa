<?php
declare(strict_types=1);
namespace BahasaKita\Support;

final class Http
{
    public static function redirect(string $path): never
    {
        header('Location: ' . $path, true, 303);
        exit();
    }

    public static function abort(int $code, string $message): never
    {
        http_response_code($code);
        View::render('message', [
            'title' => 'Periksa kembali',
            'message' => $message,
        ]);
        exit();
    }

    public static function json(array $value, int $status = 200): never
    {
        http_response_code($status);
        header('Content-Type: application/json; charset=utf-8');
        echo json_encode($value, JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR);
        exit();
    }

    public static function input(string $key, int $max = 250): string
    {
        $value = $_POST[$key] ?? '';
        return is_string($value) ? mb_substr(trim($value), 0, $max) : '';
    }
}
