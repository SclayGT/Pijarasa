<?php
declare(strict_types=1);
use BahasaKita\Services\AdaptationResolver;
use PHPUnit\Framework\TestCase;

final class AdaptationResolverTest extends TestCase
{
    public function testUnspecifiedVisionDoesNotAssumeTotalBlindness(): void
    {
        $resolver = new AdaptationResolver();
        foreach ([['category' => 'tunanetra'], ['category' => 'tunanetra', 'vision_type' => null]] as $need) {
            self::assertSame($resolver->resolve('SD', []), $resolver->resolve('SD', [$need]));
            self::assertTrue($resolver->resolve('SD', [$need], ['braille_enabled' => true])['braille_enabled']);
        }
        self::assertSame('full', $resolver->resolve('SD', [['category' => 'tunanetra', 'vision_type' => 'total']])['audio_mode']);
    }

    public function testMultipleNeedsAreOrderIndependentAndKeepAccessFloors(): void
    {
        $resolver = new AdaptationResolver();
        $needs = [
            ['category' => 'tunanetra', 'vision_type' => 'total'],
            ['category' => 'adhd'],
            ['category' => 'disleksia'],
            ['category' => 'autisme'],
            ['category' => 'tunarungu'],
        ];
        $settings = $resolver->resolve('SMA', $needs, [
            'reduce_motion' => false,
            'contrast' => 'normal',
            'read_aloud' => false,
            'voice_guide' => false,
            'voice_answer' => 'auto',
        ]);
        self::assertSame(
            $settings,
            $resolver->resolve('SMA', array_reverse($needs), [
                'reduce_motion' => false,
                'contrast' => 'normal',
                'read_aloud' => false,
                'voice_guide' => false,
                'voice_answer' => 'auto',
            ]),
        );
        self::assertTrue($settings['reduce_motion']);
        self::assertTrue($settings['read_aloud']);
        self::assertSame('max', $settings['contrast']);
        self::assertSame(5, $settings['session_minutes']);
        self::assertFalse($settings['camera_practice']);
        self::assertFalse($settings['voice_guide']);
        self::assertSame('auto', $settings['voice_answer']);
    }

    public function testLowVisionDoesNotEnableFullAudioOrBraille(): void
    {
        $resolver = new AdaptationResolver();
        $needs = [['category' => 'tunanetra', 'vision_type' => 'low']];
        $settings = $resolver->resolve('SMP', $needs);
        self::assertSame('off', $settings['audio_mode']);
        self::assertFalse($settings['braille_enabled']);
        self::assertSame('xl', $settings['text_scale']);
        self::assertSame(['umum', 'braille_audio'], $resolver->tracks($needs));
    }

    public function testDifferentLevelsHaveDifferentDefaults(): void
    {
        $resolver = new AdaptationResolver();
        self::assertSame(5, $resolver->resolve('SD', [])['items_per_round']);
        self::assertSame(8, $resolver->resolve('SMP', [])['items_per_round']);
        self::assertSame(10, $resolver->resolve('SMA', [])['items_per_round']);
        self::assertSame('stars', $resolver->resolve('SD', [])['motivation']);
        self::assertSame('stats', $resolver->resolve('SMA', [])['motivation']);
    }
}
