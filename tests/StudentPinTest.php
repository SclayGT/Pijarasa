<?php
declare(strict_types=1);

use BahasaKita\Services\StudentPin;
use BahasaKita\Support\Security;
use PHPUnit\Framework\TestCase;

final class StudentPinTest extends TestCase
{
    public function testPinIncludingLeadingZerosMatchesExistingLookup(): void
    {
        foreach (['0000', '0042', '1234', '9999'] as $pin) {
            self::assertSame($pin, StudentPin::fromLookup(Security::hash($pin)));
        }
    }

    public function testInvalidOrUnmatchedLookupDoesNotInventPin(): void
    {
        self::assertNull(StudentPin::fromLookup(''));
        self::assertNull(StudentPin::fromLookup('invalid'));
        self::assertNull(StudentPin::fromLookup(Security::hash('not-a-pin')));
    }
}
