<?php
declare(strict_types=1);
namespace BahasaKita\Support;

use PDO;
use SessionHandlerInterface;
use SessionUpdateTimestampHandlerInterface;

final class DatabaseSessionHandler implements SessionHandlerInterface, SessionUpdateTimestampHandlerInterface
{
    private ?PDO $connection = null;
    private ?string $lockedId = null;

    private function db(): PDO
    {
        return $this->connection ??= DB::newConnection();
    }

    private function key(string $id): string
    {
        return Security::hash('session:' . $id);
    }

    private function lock(string $id): void
    {
        if ($this->lockedId === $id) {
            return;
        }
        $this->close();
        $db = $this->db();
        $db->beginTransaction();
        $db->exec("SET LOCAL lock_timeout = '10s'");
        $statement = $db->prepare('SELECT pg_advisory_xact_lock(CAST(? AS bigint))');
        $statement->execute([(string) hexdec(substr($this->key($id), 0, 15))]);
        $this->lockedId = $id;
    }

    public function open(string $path, string $name): bool
    {
        return true;
    }

    public function close(): bool
    {
        if ($this->connection?->inTransaction()) {
            $this->connection->commit();
        }
        $this->lockedId = null;
        return true;
    }

    public function validateId(string $id): bool
    {
        $statement = $this->db()->prepare('SELECT 1 FROM app_sessions WHERE id_hash=? AND expires_at>?');
        $statement->execute([$this->key($id), time()]);
        return $statement->fetchColumn() !== false;
    }

    public function read(string $id): string|false
    {
        $this->lock($id);
        $statement = $this->db()->prepare('SELECT payload FROM app_sessions WHERE id_hash=? AND expires_at>?');
        $statement->execute([$this->key($id), time()]);
        $payload = $statement->fetchColumn();
        return $payload === false ? '' : (base64_decode($payload, true) ?: '');
    }

    public function write(string $id, string $data): bool
    {
        $this->lock($id);
        $statement = $this->db()->prepare('INSERT INTO app_sessions(id_hash,payload,expires_at) VALUES (?,?,?) ON CONFLICT(id_hash) DO UPDATE SET payload=EXCLUDED.payload, expires_at=EXCLUDED.expires_at');
        return $statement->execute([$this->key($id), base64_encode($data), time() + (int) ini_get('session.gc_maxlifetime')]);
    }

    public function updateTimestamp(string $id, string $data): bool
    {
        return $this->write($id, $data);
    }

    public function destroy(string $id): bool
    {
        $this->lock($id);
        $statement = $this->db()->prepare('DELETE FROM app_sessions WHERE id_hash=?');
        $success = $statement->execute([$this->key($id)]);
        $this->close();
        return $success;
    }

    public function gc(int $max_lifetime): int|false
    {
        $statement = $this->db()->prepare('DELETE FROM app_sessions WHERE expires_at<?');
        $statement->execute([time()]);
        return $statement->rowCount();
    }
}
