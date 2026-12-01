<?php
declare(strict_types=1);
namespace BahasaKita\Services;
use BahasaKita\Support\Env;
final class Storage
{
    private function url(string $path, bool $public = false): string
    {
        $base = rtrim(Env::get('SUPABASE_URL'), '/');
        if (!str_starts_with($base, 'https://')) {
            throw new \RuntimeException('SUPABASE_URL HTTPS belum diatur.');
        }
        return $base .
            '/storage/v1/object/' .
            ($public ? 'public/' : '') .
            rawurlencode(Env::get('SUPABASE_STORAGE_BUCKET', 'dictionary')) .
            '/' .
            implode('/', array_map('rawurlencode', explode('/', $path)));
    }
    public function upload(string $file, string $id): string
    {
        if (
            !preg_match('/^[a-f0-9-]{36}$/i', $id) ||
            !is_file($file) ||
            filesize($file) > 20 * 1024 * 1024
        ) {
            throw new \RuntimeException(
                'Berkas tidak valid atau melebihi 20 MB.',
            );
        }
        $mime = (new \finfo(FILEINFO_MIME_TYPE))->file($file);
        $extensions = [
            'image/png' => 'png',
            'image/jpeg' => 'jpg',
            'image/webp' => 'webp',
            'video/mp4' => 'mp4',
            'video/webm' => 'webm',
        ];
        if (!isset($extensions[$mime])) {
            throw new \RuntimeException('Format media belum didukung.');
        }
        $key = Env::get('SUPABASE_SERVICE_KEY');
        if (!$key) {
            throw new \RuntimeException('Kunci layanan Storage belum diatur.');
        }
        $path = 'dictionary/' . $id . '.' . $extensions[$mime];
        $curl = curl_init($this->url($path));
        curl_setopt_array($curl, [
            CURLOPT_POST => true,
            CURLOPT_POSTFIELDS => file_get_contents($file),
            CURLOPT_HTTPHEADER => [
                'Authorization: Bearer ' . $key,
                'apikey: ' . $key,
                'Content-Type: ' . $mime,
                'x-upsert: true',
            ],
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_TIMEOUT => 45,
        ]);
        $response = curl_exec($curl);
        $status = curl_getinfo($curl, CURLINFO_RESPONSE_CODE);
        curl_close($curl);
        if ($response === false || $status < 200 || $status >= 300) {
            throw new \RuntimeException(
                'Unggahan Storage gagal. Periksa bucket dan konfigurasi server.',
            );
        }
        return $path;
    }
    public function read(string $path): array
    {
        if (
            !preg_match(
                '#^dictionary/[a-f0-9-]{36}\.(png|jpg|webp|mp4|webm)$#i',
                $path,
                $m,
            )
        ) {
            throw new \RuntimeException('Jalur media tidak valid.');
        }
        $curl = curl_init($this->url($path, true));
        curl_setopt_array($curl, [
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_TIMEOUT => 30,
        ]);
        $body = curl_exec($curl);
        $status = curl_getinfo($curl, CURLINFO_RESPONSE_CODE);
        curl_close($curl);
        if ($body === false || $status !== 200) {
            throw new \RuntimeException('Media belum dapat dimuat.');
        }
        return [
            'body' => $body,
            'mime' => [
                'png' => 'image/png',
                'jpg' => 'image/jpeg',
                'webp' => 'image/webp',
                'mp4' => 'video/mp4',
                'webm' => 'video/webm',
            ][strtolower($m[1])],
        ];
    }
}
