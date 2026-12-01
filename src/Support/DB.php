<?php
declare(strict_types=1);
namespace BahasaKita\Support;

use PDO;

final class DB
{
    private static ?PDO $connection = null;

    public static function connection(): PDO
    {
        return self::$connection ??= self::newConnection();
    }

    public static function newConnection(): PDO
    {
        $host = Env::get('DB_HOST');
        $port = Env::get('DB_PORT', '5432');
        $name = Env::get('DB_NAME', 'postgres');
        $user = Env::get('DB_USER');
        $password = Env::get('DB_PASSWORD');
        $ssl = Env::get('DB_SSLMODE', 'require');
        $url = Env::get('DATABASE_URL', Env::get('POSTGRES_URL'));
        if ($url !== '') {
            $parts = parse_url($url);
            if (!$parts || !in_array($parts['scheme'] ?? '', ['postgres', 'postgresql'], true)
                || empty($parts['host']) || empty($parts['path'])) {
                throw new \RuntimeException('Konfigurasi DATABASE_URL tidak valid.');
            }
            $host = $parts['host'];
            $port = (string) ($parts['port'] ?? 5432);
            $name = rawurldecode(ltrim($parts['path'], '/'));
            $user = rawurldecode($parts['user'] ?? '');
            $password = rawurldecode($parts['pass'] ?? '');
            parse_str($parts['query'] ?? '', $options);
            $ssl = $options['sslmode'] ?? $ssl;
        }
        if (strpbrk($host . $name, ";\r\n") !== false || !ctype_digit($port)
            || !in_array($ssl, ['disable', 'allow', 'prefer', 'require', 'verify-ca', 'verify-full'], true)) {
            throw new \RuntimeException('Konfigurasi koneksi PostgreSQL tidak valid.');
        }
        return new PDO(
            sprintf(
                'pgsql:host=%s;port=%s;dbname=%s;sslmode=%s;connect_timeout=8',
                $host, $port, $name, $ssl,
            ),
            $user,
            $password,
            [
                PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
                PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
                PDO::ATTR_EMULATE_PREPARES =>
                    Env::get('DB_EMULATE_PREPARES', 'true') === 'true',
            ],
        );
    }

    public static function query(string $sql, array $params = []): \PDOStatement
    {
        $statement = self::connection()->prepare($sql);
        $statement->execute($params);
        return $statement;
    }

    public static function one(string $sql, array $params = []): ?array
    {
        return self::query($sql, $params)->fetch() ?: null;
    }

    public static function all(string $sql, array $params = []): array
    {
        return self::query($sql, $params)->fetchAll();
    }

    public static function transaction(callable $callback): mixed
    {
        $pdo = self::connection();
        $pdo->beginTransaction();
        try {
            $result = $callback();
            $pdo->commit();
            return $result;
        } catch (\Throwable $error) {
            $pdo->rollBack();
            throw $error;
        }
    }
}
