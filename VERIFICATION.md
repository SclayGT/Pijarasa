# Verifikasi pengembangan

## Status akhir — 29 November 2026

Enam tahap fungsi lulus pengujian HTTP terhadap PHP 8.2.0 dan PostgreSQL 16.2 lokal. PHPUnit terakhir: **11 tes, 143 assertion, lulus**. Node: **7 tes, lulus**, termasuk antrean milik akun yang berbeda serta jawaban yang tetap disimpan ketika server mengembalikan kegagalan. Pemeriksaan sintaks PHP dan JavaScript aplikasi lulus.

Peluncur Windows `Start-BahasaKita.ps1 -CheckOnly -NoBrowser` lulus pada database baru dan pemakaian ulang: PostgreSQL dengan autentikasi SCRAM, migrasi, 543 item seed, halaman aplikasi di port 8088, lalu penghentian proses. Seed/katalog dijalankan pada setiap peluncuran agar ID katalog sesuai dengan database lokal. Hambatan disk penuh selama audit diselesaikan dengan membersihkan profil browser sementara pengujian; tidak menghapus berkas pengguna.

Audit Lighthouse 12/axe melalui Edge pada halaman guru, tugas, orang tua, beranda, Tentang, Dampak, dan shell offline menghasilkan **aksesibilitas 100, tanpa temuan gagal**. Halaman tahap terdahulu dirinci di bawah. Audit otomatis tidak menyatakan kepatuhan WCAG penuh. Belum ada pengukuran LCP terbaru menyeluruh atau jaminan kinerja pada perangkat seluler nyata.

Pengujian browser dengan server PHP dihentikan membuktikan: service worker aktif; navigasi offline menampilkan materi; jawaban masuk IndexedDB; jawaban bertahan sesudah muat ulang offline; setelah server hidup kembali jawaban diterima API akun siswa yang sama dan antrean dihapus. Cache diperiksa hanya berisi aset/materi statis, tanpa halaman akun/API. Antrean akun berbeda diperiksa dalam tes unit. Beranda siswa dan ruang guru diuji pada viewport 390px tanpa overflow horizontal. Ini simulasi browser desktop, bukan perangkat ponsel fisik.

Pratinjau `reports/` memakai akun sintetis bertanda Contoh/Guru Uji. Data, sesi, konfigurasi rahasia, dependensi pengembangan, serta database lokal tidak disertakan dalam ZIP.

Belum tersedia/teruji: koneksi Supabase/Storage produksi, penerapan Docker/HTTPS publik, model dan evaluasi BISINDO, kamera/mikrofon fisik, pembaca layar nyata, serta tinjauan pengajar atas 543 item awal dan Braille Indonesia. Fitur isyarat tetap menggunakan penilaian mandiri yang dinyatakan jelas. Paket siap untuk uji coba lokal, bukan klaim siap digunakan sebagai asesmen atau layanan produksi.

## Tahap 6 — guru, orang tua, dan offline

Uji HTTP lulus untuk tugas per kelas, filter kebutuhan di ruang guru, penautan orang tua sekali pakai, pembatasan akses pada anak tertaut, penolakan akses anak lain, pencabutan/penautan ulang orang tua, pencabutan perangkat, masuk ulang siswa, halaman publik, manifest, dan katalog 543 item tanpa identitas siswa.

Profil offline hanya menyimpan ID siswa, jenjang, konfigurasi tampilan yang sudah diselesaikan, daftar ID materi yang boleh diakses, serta masa berlaku 24 jam; tidak menyimpan nama/kategori kebutuhan. Konfigurasi ini tetap data lokal terkait siswa, bukan data anonim. Logout meminta konfirmasi bila masih ada jawaban yang belum terkirim dan membersihkan profil/antrean pada perangkat. Sinkronisasi meminta identitas sesi dan CSRF baru, memeriksa siswa yang sama, dan memakai ID percobaan idempotent.

UI seluler diperiksa secara visual. Tombol bacakan kartu digabung menjadi satu, teks ikon tidak membungkus, dan bacakan mempertahankan tautan tugas saat penyorotan kata aktif. Pengujian regresi browser atas kontrol bacakan, tautan, overflow, dan alur offline lulus sesudah perapian. Skor audit di atas diperoleh sebelum perapian terakhir ini; percobaan audit ulang beranda terhenti karena browser audit tidak merespons, sehingga tidak dihitung sebagai audit tambahan yang lulus.

## Tahap 1 — fondasi

Berkas: `public/index.php`, `public/assets/*`, `config/bootstrap.php`, `src/Support/*`, `src/Services/Auth.php`, `src/Services/RateLimiter.php`, `src/Controllers/AuthController.php`, `src/Controllers/TeacherController.php`, `src/Views/*`, `migrations/001_init.sql`, `bin/migrate.php`, `.env.example`, `Dockerfile`, `composer.json` dan `composer.lock`.

Dijalankan pada PHP 8.2.0 dan PostgreSQL 16.2 lokal terpisah: migrasi pada database kosong; GET halaman utama; pendaftaran guru dengan Argon2id; sesi dan login ulang; pembuatan kelas dan kode; penolakan POST tanpa CSRF (HTTP 419). Semua pemeriksaan tersebut lulus melalui permintaan HTTP nyata.

Audit Lighthouse 12 (mesin axe) dijalankan melalui Microsoft Edge headless pada `/`, `/masuk`, dan `/daftar-guru`: skor aksesibilitas masing-masing 100. Screenshot diperiksa; Pijar tampil per pose tanpa judul/label grid. LCP pada pengujian awal 2,7–2,9 detik; target 2,5 detik belum tercapai pada pengukuran itu. Font kemudian diperkecil menjadi WOFF2 dan dipreload. Audit otomatis tidak membuktikan seluruh WCAG 2.1 AA; pengujian pembaca layar dan perangkat sentuh nyata tetap diperlukan.

PHPUnit: pembatasan per akun, per IP, dan IP yang tetap dibatasi setelah login sukses: 3 tes, 68 assertion, lulus. Dalam sandbox Windows ini `is_readable()` PHP melaporkan false walau berkas dapat dibaca. Tes dijalankan dengan `php -d extension=pdo_pgsql -d auto_prepend_file=config/bootstrap.php vendor/bin/phpunit --no-configuration tests`. Kode vendor tidak diubah.

Koneksi Supabase produksi dan Docker belum dijalankan. Runtime pratinjau berada dalam isolasi proses Windows dan tidak dapat dijangkau browser Codex; audit berjalan dalam proses pengujian yang sama. Chrome gagal menjalankan crash reporter, sehingga audit memakai Edge.

Cara menjalankan tersedia di README. Tidak ada kredensial pengguna yang disertakan dalam paket distribusi.

## Tahap 2 — profil siswa dan autentikasi

Berkas: `src/Services/AdaptationResolver.php`, `src/Models/Student.php`, `src/Controllers/StudentSetupController.php`, `src/Controllers/StudentAuthController.php`, `src/Views/student-form.php`, `src/Views/student-login.php`, `src/Views/pair.php`, `public/assets/student-form.js`, `public/assets/login.js`, `config/routes.php`, dan tes terkait.

Uji HTTP nyata lulus: penyimpanan profil/persetujuan; PIN siswa; pengaturan disleksia pada HTML pertama; penolakan halaman guru dari akun siswa; penautan perangkat; penolakan tautan yang dipakai ulang. PHPUnit kumulatif: 7 tes, 91 assertion, termasuk kombinasi kebutuhan yang tidak bergantung urutan, batas akses guru/orang tua/siswa, dan low vision tanpa mode audio penuh/Braille.

Asumsi: penyesuaian akses utama menjadi batas minimum meskipun override guru mencoba menurunkannya; panduan suara boleh dinonaktifkan untuk pengguna pembaca layar. Font tetap Lexend sesuai aturan font tunggal; mode disleksia menggunakan jarak huruf/kata/baris yang lebih luas, bukan font tambahan. Penautan menggunakan tautan sekali pakai (pilihan kode/QR tidak wajib bersamaan); belum menyediakan QR.

Audit tahap 2: halaman masuk siswa dan formulir tambah siswa (menggunakan sesi guru yang valid) masing-masing aksesibilitas 100. Sesudah font WOFF2/preload, LCP keduanya sekitar 1,5–1,6 detik dalam konfigurasi pengujian desktop dengan throttling Lighthouse. Ini bukan jaminan kinerja perangkat pengguna.

## Tahap 3 — materi, kamus, dan progres

Berkas: `src/Services/Learning.php`, `src/Controllers/LearningController.php`, `src/Support/Copy/*`, `src/Views/student-home.php`, `src/Views/lesson.php`, `src/Views/lessons.php`, `src/Views/dictionary.php`, `src/Views/progress.php`, `public/assets/practice.js`, `seeds/seed.php` dan pembaruan skema/rute/CSS.

Jalankan `php seeds/seed.php` sesudah migrasi. Seed dapat dijalankan ulang: menggunakan upsert berdasarkan urutan pelajaran/item. Seed memvalidasi 10–15 item per pelajaran dan tepat satu jawaban benar dengan pilihan berbeda. Berhasil menyimpan 543 item; tidak ada media rekaan. Semua item ditandai perlu ditinjau. Huruf A–Z, angka 1–100 dan suku kata dibagi ke beberapa pelajaran.

Uji HTTP lulus: daftar pelajaran, data soal, jawaban benar, penyimpanan progres, pengiriman ulang idempotent, penolakan identitas siswa palsu, dan pencarian kamus. Audit Lighthouse/axe pada beranda, latihan umum, kamus, dan progres: masing-masing aksesibilitas 100. Nilai progres berasal dari data uji yang benar-benar dikerjakan; bukan statistik rekaan.

Asumsi: materi belum dikuasai diprioritaskan pada putaran berikutnya. Jenjang materi dapat berbeda dari tema. Durasi aktif dibatasi 180 detik per percobaan untuk menghindari menghitung tab terbengkalai. Waktu/kebenaran metode manual adalah laporan mandiri; tidak setara asesmen profesional.

## Tahap 4 — isyarat

Berkas: `src/Controllers/PracticeController.php`, `src/Views/sign-practice.php`, `public/assets/sign.js`, `public/assets/classifier.js`, aset MediaPipe Hands 0.4.1675469240 dan TensorFlow.js 4.22.0 yang dihosting sendiri, serta `public/models/bisindo/README.md`.

Uji HTTP lulus: pesan mode mandiri ketika model tidak ada, pencatatan hasil penilaian mandiri, serta penyajian WASM lokal. Audit Lighthouse/axe awal menemukan kontras tombol bacakan pada latar kamera; posisi tombol diperbaiki. Audit ulang aksesibilitas 100 tanpa temuan gagal. Pengujian ini tidak menyalakan kamera fisik dan tidak membuktikan akurasi model. Model, bobot, daftar label dan evaluasi BISINDO belum disediakan.

Kamera, bila pengguna mengizinkan, diproses lokal. Adapter awal hanya untuk 21 landmark satu tangan. Kebutuhan model dua tangan/gerakan untuk kosakata BISINDO dijelaskan dalam README model; tidak ada hasil deteksi rekaan.

## Tahap 5 — audio dan Braille

Berkas: `src/Services/VoiceAnswerMatcher.php`, `public/assets/voice-aliases.json`, `public/assets/audio.js`, `public/assets/braille.js`, `public/assets/braille-practice.js`, templat audio/Braille, dan tes terkait.

PHPUnit kumulatif lulus 9 tes, 106 assertion. Pengujian mencakup alias suara yang terbatas pada pilihan yang diharapkan, penolakan jawaban ambigu/negasi, serta angka dalam bahasa Indonesia. Node lulus 4 tes untuk a–z, tanda angka, angka nol, tanda baca, koreksi, dan pola tidak dikenal. Uji HTTP menyimpan hasil suara dan Braille ke progres. Pengenalan ucapan dengan mikrofon fisik, kualitas suara bahasa Indonesia dan dukungan getaran perangkat belum diuji.

Huruf/angka mengikuti pola dalam PRD. Tanda baca dasar mengacu pada [ICEB, Rules of Unified English Braille 2024](https://iceb.org/Rules%20of%20Unified%20English%20Braille%202024.pdf) dan tetap memerlukan tinjauan pengajar Braille Indonesia sebelum penggunaan kelas. Ini latihan Braille enam titik tanpa kontraksi, bukan transkripsi Braille lengkap.
