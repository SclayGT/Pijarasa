<?php
declare(strict_types=1);
namespace BahasaKita\Support;

use PDO;

final class DB
{
    private static ?PDO $connection = null;

    public static function connection(): PDO
    {
        return self::$connection ??= new PDO(
            sprintf(
                'pgsql:host=%s;port=%s;dbname=%s;sslmode=%s',
                Env::get('DB_HOST'),
                Env::get('DB_PORT', '5432'),
                Env::get('DB_NAME', 'postgres'),
                Env::get('DB_SSLMODE', 'require'),
            ),
            Env::get('DB_USER'),
            Env::get('DB_PASSWORD'),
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
