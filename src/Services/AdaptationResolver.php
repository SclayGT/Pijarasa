<?php
declare(strict_types=1);
namespace BahasaKita\Services;

final class AdaptationResolver
{
    public const NEEDS = [
        'tunarungu' => 'Tunarungu',
        'tunanetra' => 'Tunanetra',
        'disleksia' => 'Disleksia',
        'adhd' => 'ADHD',
        'autisme' => 'Autisme',
        'intelektual' => 'Hambatan intelektual',
        'tunadaksa' => 'Tunadaksa',
        'kesulitan_lain' => 'Kesulitan belajar lainnya',
        'lainnya' => 'Lainnya',
        'belum_tahu' => 'Belum tahu',
    ];
    public const LABELS = [
        'read_aloud' => 'Tombol bacakan teks',
        'word_highlight' => 'Sorot kata yang dibaca',
        'focus_mode' => 'Tampilan fokus',
        'reduce_motion' => 'Kurangi gerakan',
        'schedule_view' => 'Jadwal kegiatan yang teratur',
        'one_task_per_screen' => 'Satu tugas per layar',
        'voice_guide' => 'Panduan suara',
        'show_captions' => 'Teks pendamping',
        'camera_practice' => 'Latihan kamera',
        'braille_enabled' => 'Papan Braille',
    ];

    public function resolve(
        string $level,
        array $needs,
        array $overrides = [],
    ): array {
        $settings = [
            'font_family' => 'lexend',
            'text_scale' => 'normal',
            'contrast' => 'normal',
            'reduce_motion' => false,
            'read_aloud' => false,
            'word_highlight' => false,
            'focus_mode' => false,
            'session_minutes' => 10,
            'items_per_round' => 5,
            'schedule_view' => false,
            'one_task_per_screen' => true,
            'audio_mode' => 'off',
            'voice_answer' => 'off',
            'voice_guide' => false,
            'show_captions' => false,
            'camera_practice' => false,
            'braille_enabled' => false,
            'menu_max_items' => 4,
            'motivation' => 'stars',
        ];
        if ($level === 'SMP') {
            $settings = array_replace($settings, [
                'session_minutes' => 15,
                'items_per_round' => 8,
                'one_task_per_screen' => false,
                'menu_max_items' => 5,
                'motivation' => 'badges',
            ]);
        } elseif ($level === 'SMA') {
            $settings = array_replace($settings, [
                'session_minutes' => 20,
                'items_per_round' => 10,
                'one_task_per_screen' => false,
                'menu_max_items' => 5,
                'motivation' => 'stats',
            ]);
        }
        $presets = [];
        $totalVision = false;
        foreach ($needs as $need) {
            $category = is_array($need) ? $need['category'] : $need;
            $vision = is_array($need)
                ? $need['vision_type'] ?? null
                : null;
            $preset = match ($category) {
                'tunarungu' => [
                    'show_captions' => true,
                    'camera_practice' => true,
                ],
                'tunanetra' => match ($vision) {
                    'low' => [
                        'text_scale' => 'xl',
                        'contrast' => 'max',
                        'read_aloud' => true,
                    ],
                    'total' => [
                        'audio_mode' => 'full',
                        'voice_answer' => 'push',
                        'voice_guide' => true,
                        'braille_enabled' => true,
                        'text_scale' => 'xl',
                        'contrast' => 'max',
                        'menu_max_items' => 5,
                    ],
                    default => [],
                },
                'disleksia' => [
                    'font_family' => 'dyslexia',
                    'read_aloud' => true,
                    'word_highlight' => true,
                ],
                'adhd' => [
                    'focus_mode' => true,
                    'session_minutes' => 5,
                    'items_per_round' => 5,
                    'reduce_motion' => true,
                ],
                'autisme' => [
                    'schedule_view' => true,
                    'reduce_motion' => true,
                    'one_task_per_screen' => true,
                ],
                'intelektual' => [
                    'one_task_per_screen' => true,
                    'text_scale' => 'large',
                    'items_per_round' => 5,
                ],
                'tunadaksa' => [
                    'voice_answer' => 'push',
                    'text_scale' => 'large',
                ],
                default => [],
            };
            $totalVision =
                $totalVision ||
                ($category === 'tunanetra' && $vision === 'total');
            $presets[] = $preset;
            $settings = $this->mergeAccessible($settings, $preset);
        }
        foreach ($overrides as $key => $value) {
            if (!array_key_exists($key, $settings)) {
                continue;
            }
            if (is_bool($settings[$key]) && is_bool($value)) {
                $settings[$key] = $value;
            } elseif (
                in_array($key, ['session_minutes', 'items_per_round'], true) &&
                is_int($value)
            ) {
                $settings[$key] = max(1, min(20, $value));
            } elseif (
                $key === 'voice_answer' &&
                in_array($value, ['off', 'push', 'auto'], true)
            ) {
                $settings[$key] = $value;
            } elseif (
                $key === 'contrast' &&
                in_array($value, ['normal', 'high', 'max'], true)
            ) {
                $settings[$key] = $value;
            } elseif (
                $key === 'text_scale' &&
                in_array($value, ['normal', 'large', 'xl'], true)
            ) {
                $settings[$key] = $value;
            } elseif (
                $key === 'font_family' &&
                in_array($value, ['lexend', 'dyslexia'], true)
            ) {
                $settings[$key] = $value;
            } elseif (
                $key === 'audio_mode' &&
                in_array($value, ['off', 'full'], true)
            ) {
                $settings[$key] = $value;
            }
        }
        // Essential access needs are floors; teacher preferences can add support.
        foreach ($presets as $preset) {
            unset(
                $preset['voice_guide'],
                $preset['voice_answer'],
                $preset['camera_practice'],
            );
            $settings = $this->mergeAccessible($settings, $preset);
        }
        if ($totalVision) {
            $settings['camera_practice'] = false;
            $settings['voice_answer'] =
                $settings['voice_answer'] === 'auto' ? 'auto' : 'push';
        }
        return $settings;
    }

    private function mergeAccessible(array $settings, array $preset): array
    {
        $ordered = [
            'text_scale' => ['normal', 'large', 'xl'],
            'contrast' => ['normal', 'high', 'max'],
        ];
        foreach ($preset as $key => $value) {
            if (is_bool($value)) {
                $settings[$key] = $settings[$key] || $value;
            } elseif (isset($ordered[$key])) {
                $settings[$key] =
                    $ordered[$key][
                        max(
                            array_search($settings[$key], $ordered[$key]),
                            array_search($value, $ordered[$key]),
                        )
                    ];
            } elseif (
                in_array(
                    $key,
                    ['session_minutes', 'items_per_round', 'menu_max_items'],
                    true,
                )
            ) {
                $settings[$key] = min($settings[$key], $value);
            } else {
                $settings[$key] = $value;
            }
        }
        return $settings;
    }

    public function tracks(array $needs): array
    {
        $tracks = ['umum'];
        foreach ($needs as $need) {
            if ($need['category'] === 'tunarungu') {
                $tracks[] = 'isyarat';
            }
            if ($need['category'] === 'tunanetra') {
                $tracks[] = 'braille_audio';
            }
        }
        return array_values(array_unique($tracks));
    }
}
