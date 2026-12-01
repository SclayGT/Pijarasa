<?php
declare(strict_types=1);
use BahasaKita\Services\VoiceAnswerMatcher;
use PHPUnit\Framework\TestCase;
final class VoiceAnswerMatcherTest extends TestCase
{
    public function testExpectedChoicesAndVariants(): void
    {
        $matcher = new VoiceAnswerMatcher();
        foreach (
            ['a', 'A.', 'ye', 'pertama', 'satu', 'jawaban saya a']
            as $spoken
        ) {
            self::assertSame(
                'A',
                $matcher->match($spoken, ['A', 'B', 'C', 'D']),
            );
        }
        self::assertSame('B', $matcher->match('be', ['A', 'B', 'C', 'D']));
        self::assertSame(
            'D',
            $matcher->match('pilihan keempat', ['A', 'B', 'C', 'D']),
        );
        self::assertNull($matcher->match('bukan a', ['A', 'B', 'C', 'D']));
        self::assertNull($matcher->match('a atau b', ['A', 'B', 'C', 'D']));
        self::assertNull($matcher->match('keempat', ['A', 'B']));
    }
    public function testNumbersAreScopedToExpectedValues(): void
    {
        $matcher = new VoiceAnswerMatcher();
        self::assertSame('1', $matcher->match('satu', ['1', '2']));
        self::assertSame('12', $matcher->match('dua belas', ['12', '20']));
        self::assertSame('25', $matcher->match('dua puluh lima', ['25', '30']));
        self::assertNull($matcher->match('dua puluh lima', ['20', '30']));
    }
}
