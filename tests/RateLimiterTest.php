<?php
declare(strict_types=1);

use BahasaKita\Services\RateLimiter;
use BahasaKita\Support\DB;
use PHPUnit\Framework\TestCase;

final class RateLimiterTest extends TestCase
{
    protected function setUp(): void
    {
        DB::connection()->beginTransaction();
    }

    protected function tearDown(): void
    {
        DB::connection()->rollBack();
    }

    public function testAccountLimitAppliesAcrossDifferentIps(): void
    {
        $limiter = new RateLimiter();
        $account = bin2hex(random_bytes(12));
        for ($attempt = 1; $attempt <= 5; $attempt++) {
            self::assertTrue(
                $limiter->consume($account, 'account-test-' . $attempt),
            );
        }
        self::assertFalse($limiter->consume($account, 'another-ip'));
    }

    public function testIpLimitAppliesAcrossDifferentAccounts(): void
    {
        $limiter = new RateLimiter();
        $ip = bin2hex(random_bytes(12));
        for ($attempt = 1; $attempt <= 30; $attempt++) {
            self::assertTrue($limiter->consume($ip . '-' . $attempt, $ip));
        }
        self::assertFalse($limiter->consume($ip . '-31', $ip));
    }

    public function testSuccessfulLoginDoesNotResetIpBudget(): void
    {
        $limiter = new RateLimiter();
        $account = bin2hex(random_bytes(12));
        for ($attempt = 1; $attempt <= 30; $attempt++) {
            self::assertTrue($limiter->consume($account, $account));
            $limiter->clearAccount($account);
        }
        self::assertFalse($limiter->consume($account, $account));
    }
}
