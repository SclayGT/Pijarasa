<?php
declare(strict_types=1);
namespace BahasaKita\Services;

final class VoiceAnswerMatcher
{
    public function match(string $spoken, array $expected): ?string
    {
        $text = mb_strtolower(trim($spoken));
        $text = trim(preg_replace('/[.,!?]+$/u', '', $text));
        $text = preg_replace(
            '/^(jawaban saya|saya pilih|pilihan|opsi|huruf)\s+/u',
            '',
            $text,
        );
        foreach ($expected as $value) {
            if ($text === mb_strtolower((string) $value)) {
                return (string) $value;
            }
        }
        $aliases = json_decode(
            file_get_contents(BASE_PATH . '/public/assets/voice-aliases.json'),
            true,
        );
        foreach ($aliases as $answer => $variants) {
            if (
                in_array($answer, $expected, true) &&
                in_array($text, $variants, true)
            ) {
                return $answer;
            }
        }
        $numbers = [
            'nol' => 0,
            'kosong' => 0,
            'satu' => 1,
            'dua' => 2,
            'tiga' => 3,
            'empat' => 4,
            'lima' => 5,
            'enam' => 6,
            'tujuh' => 7,
            'delapan' => 8,
            'sembilan' => 9,
            'sepuluh' => 10,
            'sebelas' => 11,
            'seratus' => 100,
        ];
        $number = $numbers[$text] ?? null;
        if (
            preg_match(
                '/^(dua|tiga|empat|lima|enam|tujuh|delapan|sembilan) belas$/',
                $text,
                $m,
            )
        ) {
            $number = $numbers[$m[1]] + 10;
        }
        if (
            preg_match(
                '/^(dua|tiga|empat|lima|enam|tujuh|delapan|sembilan) puluh(?: (satu|dua|tiga|empat|lima|enam|tujuh|delapan|sembilan))?$/',
                $text,
                $m,
            )
        ) {
            $number = $numbers[$m[1]] * 10 + ($numbers[$m[2] ?? ''] ?? 0);
        }
        return $number !== null && in_array((string) $number, $expected, true)
            ? (string) $number
            : null;
    }
}
