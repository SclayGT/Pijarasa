<?php
declare(strict_types=1);
namespace BahasaKita\Services;

use BahasaKita\Support\DB;
use BahasaKita\Support\Security;

final class RateLimiter
{
    public function consume(string $account, string $ip): bool
    {
        $allowed = true;
        foreach (
            [['account:' . strtolower($account), 5], ['ip:' . $ip, 30]]
            as [$key, $limit]
        ) {
            $row = DB::one(
                "INSERT INTO login_limits (key_hash, hits, window_start) VALUES (?, 1, now())
                ON CONFLICT (key_hash) DO UPDATE SET hits = CASE WHEN login_limits.window_start < now() - interval '15 minutes' THEN 1 ELSE login_limits.hits + 1 END,
                window_start = CASE WHEN login_limits.window_start < now() - interval '15 minutes' THEN now() ELSE login_limits.window_start END RETURNING hits",
                [Security::hash($key)],
            );
            $allowed = $allowed && (int) $row['hits'] <= $limit;
        }
        return $allowed;
    }

    public function clearAccount(string $account): void
    {
        DB::query('DELETE FROM login_limits WHERE key_hash = ?', [
            Security::hash('account:' . strtolower($account)),
        ]);
    }
}
