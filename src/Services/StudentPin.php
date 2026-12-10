<?php
declare(strict_types=1);
namespace BahasaKita\Services;

use BahasaKita\Support\Security;

final class StudentPin
{
    // Only use after checking the teacher's access to the student.
    // Existing records contain a keyed lookup, not the original four digits.
    public static function fromLookup(string $lookup): ?string
    {
        if (!preg_match('/^[a-f0-9]{64}$/', $lookup)) {
            return null;
        }
        for ($number = 0; $number <= 9999; $number++) {
            $pin = str_pad((string) $number, 4, '0', STR_PAD_LEFT);
            if (hash_equals($lookup, Security::hash($pin))) {
                return $pin;
            }
        }
        return null;
    }
}
