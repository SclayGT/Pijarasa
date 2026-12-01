<?php
declare(strict_types=1);
require dirname(__DIR__) . '/config/bootstrap.php';
use BahasaKita\Support\DB;

function item(
    string $label,
    string $answer,
    array $choices = [],
    string $context = '',
    string $description = '',
    string $kind = 'soal',
): array {
    return compact(
        'label',
        'answer',
        'choices',
        'context',
        'description',
        'kind',
    );
}
function choices(array $values): array
{
    return array_map(
        static fn($value) => [
            'value' => (string) $value,
            'label' => (string) $value,
        ],
        $values,
    );
}
function question(
    string $label,
    string $answer,
    array $options,
    string $explanation,
    string $context = '',
): array {
    $offset = abs(crc32($label)) % count($options);
    $options = array_merge(
        array_slice($options, $offset),
        array_slice($options, 0, $offset),
    );
    return item($label, $answer, choices($options), $context, $explanation);
}
function splitLessons(array $items): array
{
    $count = count($items);
    $groups = (int) ceil($count / 15);
    $size = (int) ceil($count / $groups);
    return array_chunk($items, $size);
}
$positions = [];
function lesson(
    string $track,
    string $level,
    string $title,
    array $items,
    string $mode = 'general',
): void {
    global $positions;
    if (count($items) < 10 || count($items) > 15) {
        throw new RuntimeException(
            'Pelajaran harus berisi 10–15 item: ' . $title,
        );
    }
    $key = $track . '-' . $level;
    $position = $positions[$key] = ($positions[$key] ?? 0) + 1;
    $trackId = DB::one('SELECT id FROM tracks WHERE slug=?', [$track])['id'];
    $lesson = DB::one(
        'INSERT INTO lessons(track_id,level,position,title,practice_mode) VALUES (?,?,?,?,?) ON CONFLICT(track_id,level,position) DO UPDATE SET title=excluded.title,practice_mode=excluded.practice_mode RETURNING id',
        [$trackId, $level, $position, $title, $mode],
    );
    foreach ($items as $i => $data) {
        $options = $data['choices'];
        if (
            $options &&
            (count(array_unique(array_column($options, 'value'))) !==
                count($options) ||
                count(
                    array_filter(
                        $options,
                        fn($o) => $o['value'] === $data['answer'],
                    ),
                ) !== 1)
        ) {
            throw new RuntimeException(
                'Pilihan soal tidak valid: ' . $data['label'],
            );
        }
        DB::query(
            "INSERT INTO items(lesson_id,position,kind,label,media_path,description_text,audio_text,options,correct_answer,review_status) VALUES (?,?,?,?,null,?,?,?::jsonb,?,'perlu_ditinjau') ON CONFLICT(lesson_id,position) DO UPDATE SET label=excluded.label,description_text=excluded.description_text,audio_text=excluded.audio_text,options=excluded.options,correct_answer=excluded.correct_answer",
            [
                $lesson['id'],
                $i + 1,
                $data['kind'],
                $data['label'],
                $data['description'],
                $data['context'],
                json_encode($options, JSON_UNESCAPED_UNICODE),
                $data['answer'],
            ],
        );
    }
}

DB::transaction(function (): void {
    foreach (
        [
            'umum' => 'Huruf, kata, dan angka',
            'isyarat' => 'Bahasa isyarat',
            'braille_audio' => 'Audio dan Braille',
        ]
        as $slug => $title
    ) {
        DB::query(
            'INSERT INTO tracks(slug,title) VALUES (?,?) ON CONFLICT(slug) DO UPDATE SET title=excluded.title',
            [$slug, $title],
        );
    }
    foreach (
        splitLessons(
            array_map(
                fn($l) => item(
                    'Huruf ' . $l,
                    $l,
                    [],
                    'Ketik huruf yang kamu lihat: ' . $l . '.',
                    'Ini huruf ' . $l . '.',
                    'huruf',
                ),
                range('A', 'Z'),
            ),
        )
        as $i => $items
    ) {
        lesson('umum', 'SD', 'Kenali huruf · ' . ($i + 1), $items);
    }
    $syllables = [];
    foreach (
        [
            'b',
            'c',
            'd',
            'f',
            'g',
            'h',
            'j',
            'k',
            'l',
            'm',
            'n',
            'p',
            'r',
            's',
            't',
        ]
        as $c
    ) {
        foreach (['a', 'i', 'u', 'e', 'o'] as $v) {
            $syllables[] = item(
                $c . $v,
                $c . $v,
                [],
                'Baca, lalu ketik suku kata ' . $c . $v . '.',
                'Gabungan huruf ' .
                    $c .
                    ' dan ' .
                    $v .
                    ' membentuk ' .
                    $c .
                    $v .
                    '.',
                'kata',
            );
        }
    }
    foreach (splitLessons($syllables) as $i => $items) {
        lesson('umum', 'SD', 'Baca suku kata · ' . ($i + 1), $items);
    }
    $words = [
        'bola' => 'Benda bulat untuk bermain.',
        'buku' => 'Kumpulan halaman untuk dibaca atau ditulisi.',
        'ibu' => 'Salah satu sebutan untuk orang tua perempuan.',
        'ayah' => 'Salah satu sebutan untuk orang tua laki-laki.',
        'meja' => 'Perabot dengan permukaan datar untuk menaruh benda.',
        'kursi' => 'Perabot untuk duduk.',
        'mata' => 'Bagian tubuh untuk melihat.',
        'tangan' => 'Bagian tubuh yang dapat dipakai memegang.',
        'ikan' => 'Hewan yang hidup di air dan bernapas dengan insang.',
        'rumah' => 'Tempat tinggal.',
    ];
    $items = [];
    foreach ($words as $word => $description) {
        $items[] = item(
            $word,
            $word,
            [],
            'Ketik kata ' . $word . '.',
            $description,
            'kata',
        );
    }
    lesson('umum', 'SD', 'Kata di sekitarku', $items);
    foreach (array_chunk(range(1, 100), 10) as $i => $numbers) {
        lesson(
            'umum',
            'SD',
            'Kenali angka ' . ($i * 10 + 1) . '–' . ($i + 1) * 10,
            array_map(
                fn($n) => item(
                    (string) $n,
                    (string) $n,
                    [],
                    'Ketik angka ' . $n . '.',
                    'Lambang bilangan ' . $n . '.',
                    'angka',
                ),
                $numbers,
            ),
        );
    }
    $math = [];
    foreach (
        [
            [2, 3],
            [4, 1],
            [6, 2],
            [5, 5],
            [8, 3],
            [9, 4],
            [7, 6],
            [10, 5],
            [9, 9],
            [12, 8],
        ]
        as [$a, $b]
    ) {
        $sum = $a + $b;
        $math[] = question(
            "$a + $b = …",
            (string) $sum,
            [
                (string) $sum,
                (string) ($sum + 1),
                (string) ($sum + 2),
                (string) ($sum - 1),
            ],
            "$a ditambah $b sama dengan $sum.",
        );
    }
    lesson('umum', 'SD', 'Ayo menjumlah', $math);
    $math = [];
    foreach (
        [
            [5, 2],
            [6, 1],
            [8, 4],
            [9, 3],
            [10, 5],
            [12, 4],
            [14, 3],
            [16, 6],
            [18, 8],
            [20, 7],
        ]
        as [$a, $b]
    ) {
        $d = $a - $b;
        $math[] = question(
            "$a − $b = …",
            (string) $d,
            [
                (string) $d,
                (string) ($d + 1),
                (string) ($d + 2),
                (string) ($d - 1),
            ],
            "$a dikurangi $b sama dengan $d.",
        );
    }
    lesson('umum', 'SD', 'Ayo mengurangi', $math);
    $paragraphs = [
        [
            'Raka pergi ke perpustakaan setelah istirahat. Ia meminjam buku tentang hewan laut. Buku itu harus dikembalikan hari Jumat.',
            'Kapan buku dikembalikan?',
            'Jumat',
            ['Jumat', 'Senin', 'Rabu', 'Minggu'],
            'Buku dikembalikan pada hari Jumat.',
        ],
        [
            'Sari membawa botol minum dari rumah. Ia mengisinya kembali di sekolah. Dengan begitu, ia tidak perlu membeli botol plastik sekali pakai.',
            'Apa yang dibawa Sari?',
            'Botol minum',
            ['Botol minum', 'Payung', 'Sepatu', 'Piring'],
            'Sari membawa botol minum yang dapat diisi ulang.',
        ],
        [
            'Bima dan ibunya pergi ke pasar. Mereka membeli sayur dan buah. Sebelum pulang, mereka memeriksa uang kembalian.',
            'Apa yang diperiksa sebelum pulang?',
            'Uang kembalian',
            ['Uang kembalian', 'Nilai ujian', 'Jadwal kereta', 'Buku cerita'],
            'Mereka memeriksa uang kembalian.',
        ],
        [
            'Kelas Dina mendapat tugas kelompok. Dina mencatat hasil diskusi. Temannya membacakan catatan itu sebelum dikumpulkan.',
            'Apa tugas Dina?',
            'Mencatat hasil diskusi',
            [
                'Mencatat hasil diskusi',
                'Menyiram tanaman',
                'Membeli makanan',
                'Menjaga pintu',
            ],
            'Dina mencatat hasil diskusi kelompok.',
        ],
        [
            'Pagi ini hujan turun. Niko membawa payung. Ia berjalan lebih pelan karena jalan licin.',
            'Mengapa Niko berjalan pelan?',
            'Jalan licin',
            [
                'Jalan licin',
                'Jalan ditutup',
                'Ia sedang lomba',
                'Ia naik sepeda',
            ],
            'Hujan membuat jalan licin.',
        ],
        [
            'Lina memiliki tanaman cabai. Ia menyiramnya setiap pagi. Tanaman diletakkan di tempat yang mendapat sinar matahari.',
            'Kapan tanaman disiram?',
            'Pagi',
            ['Pagi', 'Tengah malam', 'Setahun sekali', 'Hanya saat hujan'],
            'Lina menyiram tanaman setiap pagi.',
        ],
        [
            'Perpustakaan sekolah buka pukul delapan. Fajar datang pukul sembilan. Ia membaca buku selama satu jam.',
            'Pukul berapa Fajar datang?',
            '09.00',
            ['09.00', '08.00', '10.00', '12.00'],
            'Fajar datang pukul sembilan.',
        ],
        [
            'Mira mencuci tangan sebelum makan. Ia menggunakan sabun dan air mengalir. Setelah itu, ia mengeringkan tangan dengan handuk bersih.',
            'Apa yang dilakukan sebelum makan?',
            'Mencuci tangan',
            [
                'Mencuci tangan',
                'Memakai sepatu',
                'Menyapu halaman',
                'Membuka jendela',
            ],
            'Mira mencuci tangan sebelum makan.',
        ],
        [
            'Hari Sabtu kelas mengadakan kerja bakti. Ali membawa sapu. Temannya membawa kantong untuk mengumpulkan sampah.',
            'Apa yang dibawa Ali?',
            'Sapu',
            ['Sapu', 'Kompor', 'Bantal', 'Radio'],
            'Ali membawa sapu untuk kerja bakti.',
        ],
        [
            'Toko dekat rumah tutup pukul enam sore. Ayu datang pukul lima sore. Ia membeli pensil sebelum toko tutup.',
            'Apa yang dibeli Ayu?',
            'Pensil',
            ['Pensil', 'Beras', 'Sabun', 'Baju'],
            'Ayu membeli pensil.',
        ],
    ];
    lesson(
        'umum',
        'SMP',
        'Pahami bacaan sehari-hari',
        array_map(
            fn($r) => question($r[1], $r[2], $r[3], $r[4], $r[0]),
            $paragraphs,
        ),
    );
    $vocab = [
        'perpustakaan' => 'Tempat menyimpan dan membaca buku.',
        'jadwal' => 'Daftar waktu kegiatan.',
        'diskusi' => 'Kegiatan bertukar pendapat.',
        'istirahat' => 'Waktu berhenti sejenak dari kegiatan.',
        'kebersihan' => 'Keadaan yang bebas dari kotoran.',
        'puskesmas' => 'Pusat layanan kesehatan masyarakat.',
        'pasar' => 'Tempat penjual dan pembeli bertemu.',
        'harga' => 'Nilai uang untuk membeli barang.',
        'kembalian' => 'Selisih uang pembayaran dan harga barang.',
        'antrean' => 'Urutan orang yang menunggu layanan.',
    ];
    lesson(
        'umum',
        'SMP',
        'Kosakata sekolah, kesehatan, dan pasar',
        array_map(
            fn($w, $d) => item(
                $w,
                $w,
                [],
                'Ketik kata yang berarti: ' . $d,
                $d,
                'kata',
            ),
            array_keys($vocab),
            array_values($vocab),
        ),
    );
    $math = [];
    foreach (
        [
            [-3, 5],
            [-7, 2],
            [6, -8],
            [-4, -2],
            [12, -3],
            [-9, 9],
            [15, -20],
            [-6, 10],
            [8, -3],
            [-11, 4],
        ]
        as [$a, $b]
    ) {
        $sum = $a + $b;
        $math[] = question(
            "($a) + ($b) = …",
            (string) $sum,
            array_map('strval', [$sum, $sum + 1, $sum - 1, $sum + 3]),
            "Hasil penjumlahan bilangan bulat tersebut adalah $sum.",
        );
    }
    lesson('umum', 'SMP', 'Bilangan bulat', $math);
    $fractions = [];
    foreach (range(1, 10) as $i) {
        $whole = $i * 4;
        $quarter = $i;
        $half = $i * 2;
        $answer = $i % 2 ? $half : $quarter;
        $fraction = $i % 2 ? '1/2' : '1/4';
        $fractions[] = question(
            "Berapa $fraction dari $whole?",
            (string) $answer,
            array_map('strval', [
                $answer,
                $answer + 1,
                $answer + 2,
                $answer + 3,
            ]),
            "$fraction dari $whole adalah $answer.",
        );
    }
    lesson('umum', 'SMP', 'Setengah dan seperempat', $fractions);
    $workText =
        "Perpustakaan lingkungan membuka pendaftaran relawan. Pendaftar mengisi formulir berisi nama, pilihan waktu, dan kegiatan yang diminati. Formulir dikumpulkan paling lambat Jumat. Kegiatan berlangsung pada Sabtu pukul 09.00 sampai 11.00.\n\nRelawan membantu menata buku dan mendampingi pengunjung mencari bacaan. Pengalaman sebelumnya tidak diwajibkan. Pengelola memberikan pengarahan sebelum kegiatan dimulai. Pendaftar yang memerlukan penyesuaian dapat menyampaikannya kepada pengelola.";
    $smaQs = [
        [
            'Apa kegiatan yang dibuka?',
            'Pendaftaran relawan',
            [
                'Pendaftaran relawan',
                'Penjualan rumah',
                'Lomba lari',
                'Pendaftaran kendaraan',
            ],
        ],
        [
            'Kapan formulir dikumpulkan paling lambat?',
            'Jumat',
            ['Jumat', 'Senin', 'Rabu', 'Minggu'],
        ],
        [
            'Kapan kegiatan berlangsung?',
            'Sabtu',
            ['Sabtu', 'Selasa', 'Kamis', 'Minggu'],
        ],
        [
            'Pukul berapa kegiatan dimulai?',
            '09.00',
            ['09.00', '07.00', '08.00', '12.00'],
        ],
        [
            'Pukul berapa kegiatan berakhir?',
            '11.00',
            ['11.00', '10.00', '13.00', '15.00'],
        ],
        [
            'Berapa lama kegiatan berlangsung?',
            '2 jam',
            ['2 jam', '1 jam', '3 jam', '4 jam'],
        ],
        [
            'Apa salah satu tugas relawan?',
            'Menata buku',
            [
                'Menata buku',
                'Memperbaiki jalan',
                'Memasak untuk restoran',
                'Mengantar paket',
            ],
        ],
        [
            'Apakah pengalaman diwajibkan?',
            'Tidak',
            ['Tidak', 'Ya, satu tahun', 'Ya, dua tahun', 'Ya, lima tahun'],
        ],
        [
            'Kapan pengarahan diberikan?',
            'Sebelum kegiatan',
            [
                'Sebelum kegiatan',
                'Sebulan sesudah kegiatan',
                'Saat perpustakaan tutup selamanya',
                'Setelah tahun baru',
            ],
        ],
        [
            'Kepada siapa kebutuhan penyesuaian disampaikan?',
            'Pengelola',
            ['Pengelola', 'Kasir pasar', 'Petugas parkir', 'Penjual tiket'],
        ],
    ];
    lesson(
        'umum',
        'SMA',
        'Membaca pengumuman kegiatan',
        array_map(
            fn($q) => question(
                $q[0],
                $q[1],
                $q[2],
                'Informasi dalam bacaan menunjukkan: ' . $q[1] . '.',
                $workText,
            ),
            $smaQs,
        ),
    );
    $academic = [
        'jadwal' => 'Susunan waktu pelaksanaan kegiatan.',
        'formulir' => 'Lembar dengan kolom data yang perlu diisi.',
        'surat' => 'Pesan tertulis untuk seseorang atau lembaga.',
        'wawancara' => 'Percakapan tanya jawab untuk memperoleh informasi.',
        'tenggat' => 'Batas waktu penyelesaian tugas.',
        'lampiran' => 'Dokumen tambahan yang disertakan.',
        'ringkasan' => 'Penyajian singkat pokok informasi.',
        'referensi' => 'Sumber rujukan informasi.',
        'agenda' => 'Daftar hal yang akan dibahas atau dikerjakan.',
        'konfirmasi' => 'Pernyataan untuk memastikan kebenaran informasi.',
    ];
    lesson(
        'umum',
        'SMA',
        'Kosakata kerja dan akademik',
        array_map(
            fn($w, $d) => item($w, $w, [], $d, $d, 'kata'),
            array_keys($academic),
            array_values($academic),
        ),
    );
    $digital = [
        [
            'Apa yang dilakukan sebelum membagikan berita?',
            'Periksa sumber',
            [
                'Periksa sumber',
                'Langsung bagikan',
                'Hapus tanggal',
                'Ubah judul',
            ],
            'Periksa sumber dan isi berita sebelum membagikannya.',
        ],
        [
            'Kode OTP sebaiknya diberikan kepada siapa?',
            'Tidak kepada orang lain',
            [
                'Tidak kepada orang lain',
                'Semua pengikut',
                'Pengirim pesan asing',
                'Grup umum',
            ],
            'OTP adalah kode rahasia untuk akunmu.',
        ],
        [
            'Apa contoh kata sandi yang lebih kuat?',
            'Frasa panjang dan unik',
            [
                'Frasa panjang dan unik',
                '123456',
                'Nama depan saja',
                'Tanggal lahir saja',
            ],
            'Gunakan kata sandi panjang dan berbeda untuk setiap akun.',
        ],
        [
            'Apa yang dilakukan saat selesai memakai komputer bersama?',
            'Keluar dari akun',
            [
                'Keluar dari akun',
                'Simpan sandi terbuka',
                'Tinggalkan akun aktif',
                'Bagikan kode masuk',
            ],
            'Keluar dari akun membantu menjaga akses pribadi.',
        ],
        [
            'Apa yang diperiksa pada berita lama yang muncul kembali?',
            'Tanggal terbit',
            ['Tanggal terbit', 'Warna ponsel', 'Jumlah kontak', 'Ukuran meja'],
            'Tanggal membantu memahami konteks berita.',
        ],
        [
            'Pesan meminta PIN melalui tautan asing. Apa langkah awal?',
            'Jangan berikan PIN',
            [
                'Jangan berikan PIN',
                'Kirim PIN',
                'Bagikan sandi',
                'Sebarkan tautan',
            ],
            'Hubungi layanan lewat kanal resmi jika ragu.',
        ],
        [
            'Apa fungsi verifikasi dua langkah?',
            'Menambah pemeriksaan masuk',
            [
                'Menambah pemeriksaan masuk',
                'Menghapus semua pesan',
                'Mematikan layar',
                'Memperbesar foto',
            ],
            'Verifikasi dua langkah menambah lapisan pemeriksaan akun.',
        ],
        [
            'Siapa yang sebaiknya bisa melihat data pribadimu?',
            'Orang yang memang diberi izin',
            [
                'Orang yang memang diberi izin',
                'Semua orang',
                'Semua akun asing',
                'Semua pengiklan',
            ],
            'Atur izin berbagi sesuai kebutuhan.',
        ],
        [
            'Bagaimana memeriksa klaim mencurigakan?',
            'Bandingkan sumber tepercaya',
            [
                'Bandingkan sumber tepercaya',
                'Percaya judul saja',
                'Hitung tanda seru',
                'Lihat warna gambar',
            ],
            'Bandingkan informasi dengan sumber asli dan tepercaya.',
        ],
        [
            'Apa yang dilakukan sebelum memasang aplikasi?',
            'Periksa pengembang dan izin',
            [
                'Periksa pengembang dan izin',
                'Setujui semua tanpa membaca',
                'Matikan keamanan',
                'Bagikan sandi email',
            ],
            'Kenali pengembang dan izin yang diminta.',
        ],
    ];
    lesson(
        'umum',
        'SMA',
        'Literasi digital sehari-hari',
        array_map(fn($q) => question($q[0], $q[1], $q[2], $q[3]), $digital),
    );
    $numeracy = [];
    foreach (range(1, 10) as $i) {
        $price = $i * 5000;
        $pay = $price + 10000;
        $numeracy[] = question(
            "Harga barang Rp$price. Dibayar Rp$pay. Berapa kembalian?",
            '10000',
            ['10000', '5000', '15000', '20000'],
            'Kembalian = jumlah pembayaran dikurangi harga barang.',
        );
    }
    lesson('umum', 'SMA', 'Menghitung uang kembalian', $numeracy);
    $discount = [];
    foreach (range(1, 10) as $i) {
        $price = $i * 10000;
        $answer = $i * 1000;
        $discount[] = question(
            "Diskon 10% dari Rp$price adalah berapa rupiah?",
            (string) $answer,
            array_map('strval', [
                $answer,
                $answer + 500,
                $answer + 1000,
                $answer + 2000,
            ]),
            'Sepuluh persen berarti sepersepuluh dari harga awal.',
        );
    }
    lesson('umum', 'SMA', 'Persentase diskon', $discount);
    $time = [];
    foreach (range(1, 10) as $i) {
        $start = 7 + $i;
        $answer = sprintf('%02d.30', $start);
        $time[] = question(
            sprintf(
                'Kegiatan mulai %02d.00 dan berlangsung 30 menit. Kapan selesai?',
                $start,
            ),
            $answer,
            [
                $answer,
                sprintf('%02d.00', $start),
                sprintf('%02d.00', $start + 1),
                sprintf('%02d.30', $start + 1),
            ],
            'Tambahkan 30 menit pada waktu mulai.',
        );
    }
    lesson('umum', 'SMA', 'Mengatur waktu kegiatan', $time);
    $pending = 'Deskripsi bentuk tangan menunggu tinjauan penutur BISINDO';
    foreach (splitLessons(range('A', 'Z')) as $i => $letters) {
        lesson(
            'isyarat',
            'SD',
            'Isyarat huruf · ' . ($i + 1),
            array_map(
                fn($x) => item(
                    $x,
                    $x,
                    [],
                    'Latih huruf ' . $x . ' bersama pendamping.',
                    $pending,
                    'huruf',
                ),
                $letters,
            ),
            'isyarat',
        );
    }
    lesson(
        'isyarat',
        'SD',
        'Isyarat angka 1–10',
        array_map(
            fn($x) => item(
                (string) $x,
                (string) $x,
                [],
                'Latih angka ' . $x . '.',
                $pending,
                'angka',
            ),
            range(1, 10),
        ),
        'isyarat',
    );
    foreach (
        [
            'SD' => [
                'ibu',
                'ayah',
                'kakak',
                'adik',
                'buku',
                'meja',
                'kursi',
                'bola',
                'rumah',
                'ikan',
            ],
            'SMP' => [
                'guru',
                'teman',
                'buku',
                'belajar',
                'makan',
                'minum',
                'bermain',
                'selamat pagi',
                'terima kasih',
                'tolong',
            ],
            'SMA' => [
                'boleh saya bertanya',
                'jadwal',
                'formulir',
                'wawancara',
                'surat',
                'dokter',
                'obat',
                'antre',
                'di mana loket',
                'saya perlu bantuan',
            ],
        ]
        as $level => $signWords
    ) {
        lesson(
            'isyarat',
            $level,
            'Isyarat dalam keseharian',
            array_map(
                fn($x) => item(
                    $x,
                    $x,
                    [],
                    'Berlatih kosakata: ' . $x . '.',
                    $pending,
                    'kata',
                ),
                $signWords,
            ),
            'isyarat',
        );
    }
    $animal = [
        [
            'Hewan yang mengeong adalah …',
            'kucing',
            ['kucing', 'ayam', 'ikan', 'sapi'],
        ],
        [
            'Benda untuk duduk adalah …',
            'kursi',
            ['kursi', 'bola', 'buku', 'sendok'],
        ],
        [
            'Hewan yang berkokok adalah …',
            'ayam',
            ['ayam', 'kucing', 'ikan', 'kambing'],
        ],
        [
            'Benda untuk menulis adalah …',
            'pensil',
            ['pensil', 'piring', 'bantal', 'gelas'],
        ],
        [
            'Hewan yang hidup di air adalah …',
            'ikan',
            ['ikan', 'kucing', 'ayam', 'kelinci'],
        ],
        [
            'Benda untuk minum adalah …',
            'gelas',
            ['gelas', 'sepatu', 'meja', 'sapu'],
        ],
        [
            'Hewan yang menghasilkan susu sapi adalah …',
            'sapi',
            ['sapi', 'ayam', 'ikan', 'kucing'],
        ],
        [
            'Benda untuk menyapu adalah …',
            'sapu',
            ['sapu', 'buku', 'topi', 'bola'],
        ],
        [
            'Benda berisi halaman bacaan adalah …',
            'buku',
            ['buku', 'sendok', 'sepatu', 'kunci'],
        ],
        [
            'Hewan dengan telinga panjang yang suka makan rumput adalah …',
            'kelinci',
            ['kelinci', 'ikan', 'ayam', 'kucing'],
        ],
    ];
    $audioItem = static function (array $q, string $context = ''): array {
        $opts = [];
        foreach ($q[2] as $i => $label) {
            $opts[] = [
                'value' => chr(65 + $i),
                'label' => chr(65 + $i) . '. ' . $label,
            ];
        }
        return item(
            $q[0],
            chr(65 + array_search($q[1], $q[2], true)),
            $opts,
            $context,
            $q[1] . ' adalah jawaban yang tepat.',
        );
    };
    lesson(
        'braille_audio',
        'SD',
        'Dengarkan benda dan hewan',
        array_map($audioItem, $animal),
        'audio',
    );
    $story =
        'Pagi itu, Nara bersiap pergi ke perpustakaan bersama Ayah. Ia membawa tas kecil berisi botol minum dan buku yang akan dikembalikan. Mereka berjalan melewati taman. Di taman, seorang petugas sedang menyiram tanaman. Nara berhenti sebentar untuk mendengarkan burung bernyanyi. Setelah tiba, Nara menyapa penjaga perpustakaan. Ia mengembalikan buku, lalu memilih cerita tentang persahabatan. Ayah membantunya mencari tempat duduk yang nyaman. Mereka membaca bersama dengan tenang. Ketika selesai, Nara merapikan kursinya dan meminjam buku pilihan itu. Dalam perjalanan pulang, Nara bercerita tentang tokoh favoritnya. Ayah mendengarkan. Nara ingin kembali minggu depan untuk menemukan cerita baru dan berbagi cerita itu dengan temannya di sekolah.';
    $storyQs = [
        [
            'Dengan siapa Nara pergi?',
            'Ayah',
            ['Ayah', 'Guru', 'Kakak', 'Paman'],
        ],
        [
            'Ke mana mereka pergi?',
            'Perpustakaan',
            ['Perpustakaan', 'Pasar', 'Stasiun', 'Pantai'],
        ],
        [
            'Apa yang dibawa untuk minum?',
            'Botol minum',
            ['Botol minum', 'Sapu', 'Payung', 'Kursi'],
        ],
        [
            'Apa yang dilewati?',
            'Taman',
            ['Taman', 'Bandara', 'Sawah', 'Jembatan'],
        ],
        [
            'Apa yang dilakukan petugas?',
            'Menyiram tanaman',
            ['Menyiram tanaman', 'Memasak', 'Mengecat rumah', 'Mencuci mobil'],
        ],
        [
            'Suara apa yang didengarkan Nara?',
            'Burung',
            ['Burung', 'Kereta', 'Pesawat', 'Ombak'],
        ],
        [
            'Cerita apa yang dipilih?',
            'Persahabatan',
            ['Persahabatan', 'Mesin', 'Gunung api', 'Kendaraan'],
        ],
        [
            'Apa yang dirapikan setelah membaca?',
            'Kursi',
            ['Kursi', 'Sepeda', 'Sepatu', 'Jendela'],
        ],
        [
            'Kapan Nara ingin kembali?',
            'Minggu depan',
            ['Minggu depan', 'Tahun depan', 'Malam itu', 'Bulan lalu'],
        ],
        [
            'Dengan siapa ia ingin berbagi cerita?',
            'Teman sekolah',
            ['Teman sekolah', 'Petugas bandara', 'Penjual buah', 'Sopir bus'],
        ],
    ];
    lesson(
        'braille_audio',
        'SD',
        'Cerita Nara di perpustakaan',
        array_map(fn($q) => $audioItem($q, $story), $storyQs),
        'audio',
    );
    foreach (splitLessons(range('a', 'z')) as $i => $letters) {
        lesson(
            'braille_audio',
            'SD',
            'Braille huruf · ' . ($i + 1),
            array_map(
                fn($x) => item(
                    $x,
                    $x,
                    [],
                    'Bentuk huruf ' . $x . ' dengan titik Braille.',
                    'Pola Braille sastra untuk huruf ' . $x . '.',
                    'huruf',
                ),
                $letters,
            ),
            'braille',
        );
    }
    lesson(
        'braille_audio',
        'SD',
        'Braille angka 0–9',
        array_map(
            fn($x) => item(
                (string) $x,
                (string) $x,
                [],
                'Bentuk angka ' . $x . '. Awali dengan tanda angka.',
                'Tanda angka menggunakan titik 3, 4, 5, dan 6.',
                'angka',
            ),
            range(0, 9),
        ),
        'braille',
    );
    lesson(
        'braille_audio',
        'SMP',
        'Pengetahuan dari bacaan',
        array_map(
            fn($r) => $audioItem([$r[1], $r[2], $r[3]], $r[0]),
            $paragraphs,
        ),
        'audio',
    );
    foreach (
        ['SMP' => array_keys($vocab), 'SMA' => array_keys($academic)]
        as $level => $wordlist
    ) {
        lesson(
            'braille_audio',
            $level,
            'Dikte kosakata',
            array_map(
                fn($w) => item(
                    'Ketik kata yang didengar',
                    $w,
                    [],
                    'Kata yang didiktekan: ' . $w . '.',
                    'Ejaan kata: ' . $w . '.',
                    'kata',
                ),
                $wordlist,
            ),
            'audio',
        );
        lesson(
            'braille_audio',
            $level,
            'Braille kosakata',
            array_map(
                fn($w) => item(
                    $w,
                    $w,
                    [],
                    'Susun kata ' . $w . ' dengan Braille.',
                    'Susun huruf secara berurutan.',
                    'kata',
                ),
                $wordlist,
            ),
            'braille',
        );
    }
    $sentences = [
        'saya membaca buku',
        'ibu membawa tas',
        'kami belajar bersama',
        'air ada di gelas',
        'pintu sudah terbuka',
        'ayah pergi ke pasar',
        'teman datang pagi',
        'buku ada di meja',
        'saya minum air',
        'kami merapikan kelas',
    ];
    lesson(
        'braille_audio',
        'SMP',
        'Braille kalimat singkat',
        array_map(
            fn($s) => item(
                $s,
                $s,
                [],
                'Susun kalimat: ' . $s . '.',
                'Gunakan spasi di antara kata.',
                'kata',
            ),
            $sentences,
        ),
        'braille',
    );
    lesson(
        'braille_audio',
        'SMA',
        'Memahami pengumuman audio',
        array_map(fn($q) => $audioItem($q, $workText), $smaQs),
        'audio',
    );
    $sentences = [
        'saya mengisi formulir pendaftaran.',
        'jadwal kegiatan dimulai pagi hari.',
        'kami membaca petunjuk dengan teliti.',
        'surat itu memiliki dua lampiran.',
        'apakah informasi ini sudah benar?',
        'simpan kata sandi dengan aman.',
        'periksa sumber sebelum membagikan berita.',
        'terima kasih, saya sudah memahami.',
        'kapan wawancara akan berlangsung?',
        'kami menyelesaikan tugas sesuai tenggat.',
    ];
    lesson(
        'braille_audio',
        'SMA',
        'Dikte kalimat sehari-hari',
        array_map(
            fn($s) => item(
                'Tulis kalimat yang didengar',
                $s,
                [],
                $s,
                'Periksa ejaan dan tanda baca: ' . $s,
                'kata',
            ),
            $sentences,
        ),
        'audio',
    );
    lesson(
        'braille_audio',
        'SMA',
        'Braille kalimat dan tanda baca',
        array_map(
            fn($s) => item(
                $s,
                $s,
                [],
                'Susun kalimat: ' . $s,
                'Tanda baca: koma titik 2; titik akhir 256; tanda tanya 236.',
                'kata',
            ),
            $sentences,
        ),
        'braille',
    );
});
$count = DB::one('SELECT count(*) AS total FROM items');
(new \BahasaKita\Services\CatalogExporter())->export();
echo 'Seed selesai: ' .
    $count['total'] .
    " item. Semua berstatus perlu_ditinjau.\n";
