<?php
declare(strict_types=1);
namespace BahasaKita\Services;
final class SupportRecommendations
{
    public static function forNeeds(array $needs): array
    {
        $tips = [];
        foreach ($needs as $need) {
            $tips = array_merge(
                $tips,
                match ($need['category']) {
                    'tunarungu' => [
                        'Gunakan teks pendamping dan contoh yang sudah ditinjau.',
                        'Pastikan wajah dan tangan pendamping terlihat jelas.',
                    ],
                    'tunanetra' => [
                        'Bacakan orientasi dan beri waktu menjelajahi kontrol.',
                        'Konfirmasikan pilihan suara sebelum menyimpan jawaban.',
                    ],
                    'disleksia' => [
                        'Gunakan potongan teks singkat dan tombol bacakan.',
                        'Beri kesempatan membaca ulang tanpa batas waktu ketat.',
                    ],
                    'adhd' => [
                        'Bagi latihan menjadi sesi lima menit.',
                        'Tampilkan satu langkah kecil dan beri jeda.',
                    ],
                    'autisme' => [
                        'Jelaskan urutan kegiatan sebelum mulai.',
                        'Berikan tanda selesai yang konsisten.',
                    ],
                    'intelektual' => [
                        'Gunakan petunjuk satu langkah dengan bahasa sederhana.',
                        'Ulangi materi dengan contoh keseharian.',
                    ],
                    'tunadaksa' => [
                        'Sediakan tombol besar serta pilihan papan ketik atau suara.',
                        'Izinkan waktu tambahan untuk memasukkan jawaban.',
                    ],
                    default => [
                        'Amati metode jawaban yang paling nyaman.',
                        'Ubah dukungan sedikit demi sedikit bersama siswa.',
                    ],
                },
            );
        }
        return array_slice(
            array_values(
                array_unique(
                    $tips ?: [
                        'Mulai dengan satu kegiatan singkat.',
                        'Tanyakan cara menjawab yang paling nyaman.',
                    ],
                ),
            ),
            0,
            3,
        );
    }
}
