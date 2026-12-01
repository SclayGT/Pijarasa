# Pijarasa

**Ruang untuk setiap cara belajar.**

Pijarasa adalah aplikasi web pembelajaran adaptif berbahasa Indonesia untuk siswa jenjang **SD, SMP, dan SMA**. Aplikasi ini menyediakan latihan literasi, numerasi, audio, Braille, dan isyarat, dengan dukungan guru serta orang tua. Maskot **Pijar** menemani siswa melalui tampilan yang ramah dan dapat disesuaikan.

**Coba website:** [pijarasa.vercel.app](https://pijarasa.vercel.app)

## Latar Belakang

Setiap siswa memiliki cara yang berbeda dalam menerima informasi, memahami petunjuk, dan menjawab pertanyaan. Penyajian materi yang hanya mengandalkan teks, suara, atau satu bentuk interaksi belum tentu nyaman bagi semua siswa.

Pijarasa dibuat untuk menyediakan beberapa pilihan cara belajar dalam satu aplikasi. Guru dapat menyesuaikan tampilan dan materi berdasarkan kebutuhan siswa, siswa dapat menggunakan metode latihan yang sesuai, dan orang tua dapat mengikuti perkembangan anak yang terhubung dengan akunnya.

## Tujuan Pembuatan

- Menyediakan ruang belajar yang lebih mudah diakses melalui pilihan teks, suara, tombol, dan papan Braille.
- Mendukung latihan literasi dan numerasi sesuai jenjang SD, SMP, dan SMA.
- Membantu guru mengelola kelas, menyesuaikan dukungan belajar, dan memantau hasil latihan siswa.
- Melibatkan orang tua melalui ringkasan aktivitas dan perkembangan anak.
- Memungkinkan materi yang sudah tersimpan tetap dipelajari ketika koneksi internet terputus.

Pijarasa berfungsi sebagai pendamping pembelajaran. Catatan aktivitas dalam aplikasi membantu pemantauan, tetapi tidak menggantikan penilaian guru atau membuktikan efektivitas suatu metode belajar.

## Fitur Website

| Fitur | Penjelasan |
| --- | --- |
| **Akun berdasarkan peran** | Akses terpisah untuk guru, siswa, dan orang tua. Siswa masuk menggunakan kode kelas dan PIN. |
| **Pengelolaan kelas dan siswa** | Guru membuat kelas, menambahkan siswa, mencatat persetujuan pendamping, serta mengatur profil dan kebutuhan belajar. |
| **Pembelajaran adaptif** | Tampilan dan jenjang materi disesuaikan untuk SD, SMP, dan SMA serta pengaturan kebutuhan belajar siswa. |
| **Materi dan latihan** | Latihan huruf, angka, kata, dan soal dilengkapi kamus serta pencatatan progres. Data awal memuat 50 pelajaran dan 543 item materi. |
| **Latihan audio** | Petunjuk dapat dibacakan, diputar ulang, dan diperlambat. Hasil pengenalan ucapan dikonfirmasi sebelum disimpan; tersedia alternatif jawaban melalui tombol atau papan ketik. |
| **Papan Braille digital** | Papan enam titik untuk latihan huruf, angka, dan tanda baca dasar, dengan koreksi jawaban dan pencatatan hasil. |
| **Latihan isyarat** | Area latihan dengan kamera dan mode penilaian mandiri. Integrasi pelacakan tangan tersedia; model klasifikasi BISINDO belum dipasang. |
| **Tugas dan progres** | Guru memberikan tugas kelas dan memantau latihan. Siswa dapat melihat progres serta materi yang perlu diulang. |
| **Ringkasan orang tua** | Orang tua melihat ringkasan aktivitas anak yang sudah ditautkan ke akunnya. |
| **Pengaturan aksesibilitas** | Pilihan ukuran teks, kontras, tema terang atau gelap, dan dukungan penyesuaian tampilan. |
| **Dukungan offline** | Materi dan kamus yang tersimpan dapat dibuka setelah kunjungan online. Jawaban yang mengantre disinkronkan ketika koneksi kembali dan akun siswa yang sama aktif. |
| **Maskot Pijar** | Maskot dengan beberapa ekspresi dan latar transparan menjadi bagian dari tampilan aplikasi. |

## Tech Stack

| Bagian | Teknologi dan penggunaan |
| --- | --- |
| **Backend** | PHP 8.2+ dengan router, controller, dan view internal. Akses PostgreSQL menggunakan PDO. |
| **Frontend** | HTML, CSS, dan JavaScript ES Modules tanpa framework frontend. |
| **Database** | PostgreSQL; database produksi dikelola melalui Supabase. |
| **Deployment** | Vercel Container Runtime dengan `Dockerfile.vercel`, FrankenPHP, dan Caddy. |
| **Sesi login** | Tabel PostgreSQL `app_sessions` pada produksi, agar sesi tidak bergantung pada satu instance server. |
| **Audio** | Web Speech API untuk sintesis suara dan pengenalan ucapan pada browser yang mendukung. |
| **Kamera dan pelacakan tangan** | MediaPipe Hands dan TensorFlow.js sebagai dasar integrasi latihan isyarat. |
| **Offline / PWA** | Service Worker, Cache API, IndexedDB, dan Web App Manifest. |
| **Tipografi** | Font Lexend yang disajikan dari aset lokal. |
| **Pengujian** | PHPUnit, Node.js test runner, dan `fake-indexeddb`. |

Nama internal `BahasaKita` masih dipakai pada sebagian namespace, nama skrip, dan penyimpanan aplikasi. Nama yang ditampilkan kepada pengguna adalah **Pijarasa**.

## Cara Penggunaan

### Mengakses Website

Buka [https://pijarasa.vercel.app](https://pijarasa.vercel.app) melalui browser. Gunakan alamat berikut sesuai peran:

| Peran | Halaman masuk | Informasi yang diperlukan |
| --- | --- | --- |
| Guru | [/guru](https://pijarasa.vercel.app/guru) | Email dan kata sandi guru. |
| Siswa | [/masuk-siswa](https://pijarasa.vercel.app/masuk-siswa) | Kode kelas dan PIN siswa. |
| Orang tua | [/masuk](https://pijarasa.vercel.app/masuk) | Email dan kata sandi orang tua. |

Akses guru dibuka langsung melalui `/guru`. Tombol masuk guru tidak ditampilkan pada halaman depan. Akun demo website tersedia pada tabel berikut. Untuk akun pribadi, hubungi pengelola atau guru.

### Akun Demo untuk Login

Gunakan akun berikut untuk mencoba [website Pijarasa](https://pijarasa.vercel.app). Guru dan orang tua masuk dengan **email dan kata sandi**. Siswa masuk dengan **kode kelas dan PIN empat digit**; siswa tidak perlu memasukkan email.

| Akun demo | Halaman masuk | Email / kode kelas | Kata sandi / PIN |
| --- | --- | --- | --- |
| Guru | [/guru](https://pijarasa.vercel.app/guru) | `guru@pijarasa.local` | `Pijarasa-Guru-9c901dec8a!` |
| Orang tua | [/masuk](https://pijarasa.vercel.app/masuk) | `ortu@pijarasa.local` | `Pijarasa-Ortu-c0933c303e!` |
| Siswa SD | [/masuk-siswa](https://pijarasa.vercel.app/masuk-siswa) | `PIJARASA` | `0737` |
| Siswa SMP | [/masuk-siswa](https://pijarasa.vercel.app/masuk-siswa) | `PIJARSMP` | `4779` |
| Siswa SMA | [/masuk-siswa](https://pijarasa.vercel.app/masuk-siswa) | `PIJARSMA` | `2328` |

Masukkan PIN sebagai empat digit lengkap, termasuk angka nol di depan jika ada. Akun orang tua demo sudah ditautkan ke ketiga siswa demo, dan kelas SD/SMP/SMA dikelola oleh akun guru demo yang sama.

Akun ini dibagikan untuk demonstrasi. Aktivitas dan perubahan melalui akun demo dapat dilihat pengguna demo lain; gunakan data contoh dan akun pribadi untuk penggunaan sesungguhnya.

**Untuk instalasi lokal baru:** peluncur membuat kata sandi dan PIN sendiri. Gunakan kredensial dalam `var/AKUN-LOKAL.md` di komputer tersebut; kredensial lokal belum tentu sama dengan tabel akun website di atas. Peluncuran ulang mempertahankan kredensial yang sudah dibuat.

### Untuk Guru

1. Buka `/guru`, lalu masuk atau pilih **Daftar guru** untuk membuat akun.
2. Buat kelas dan tentukan jenjangnya: SD, SMP, atau SMA.
3. Tambahkan siswa, catat persetujuan pendamping, dan atur kebutuhan belajarnya.
4. Simpan kode kelas serta PIN siswa yang ditampilkan, lalu berikan kepada siswa atau pendampingnya.
5. Siapkan tugas dan pantau progres latihan melalui ruang guru.
6. Buat kode penautan orang tua dari profil siswa bila diperlukan.

### Untuk Siswa

1. Buka `/masuk-siswa` dan masukkan kode kelas serta PIN dari guru.
2. Pilih materi atau latihan yang tersedia pada beranda.
3. Ikuti petunjuk dan gunakan metode jawaban yang sesuai, seperti tombol, suara, atau papan Braille.
4. Sesuaikan ukuran teks, kontras, atau tema melalui pengaturan tampilan jika diperlukan.
5. Lihat progres untuk mengetahui latihan yang sudah dikerjakan dan materi yang perlu diulang.

### Untuk Orang Tua

1. Masuk melalui `/masuk` menggunakan akun orang tua yang telah disediakan.
2. Jika anak belum terhubung, gunakan kode penautan dari guru pada menu penautan anak.
3. Buka ringkasan anak untuk melihat aktivitas dan progres belajarnya.

### Menggunakan Mode Offline

1. Masuk dan buka materi saat masih terhubung ke internet agar materi dapat disimpan pada perangkat.
2. Ketika koneksi terputus, gunakan materi yang sudah tersedia secara lokal.
3. Sambungkan kembali perangkat ke internet dengan akun siswa yang sama untuk menyinkronkan jawaban.

Profil offline berlaku selama 24 jam; setelah itu siswa perlu masuk kembali saat online. Pengenalan suara dan media yang belum tersimpan tetap bergantung pada dukungan browser serta koneksi internet.

## Menjalankan di Komputer Lokal

### Kebutuhan

- Windows dengan PowerShell untuk menggunakan peluncur yang disertakan.
- PHP 8.2+ dengan ekstensi `pdo_pgsql`, `mbstring`, `curl`, serta dukungan Argon2id. Peluncur dapat menemukan PHP dari PATH atau instalasi XAMPP di `C:\xampp`.
- PostgreSQL lokal yang terpasang di `C:\Program Files\PostgreSQL`.
- Port `8088` untuk aplikasi dan `55448` untuk database tersedia.

Composer dan Node.js diperlukan jika ingin memasang alat pengujian. Keduanya tidak diperlukan untuk menjalankan peluncur aplikasi biasa.

### Langkah Menjalankan

1. Clone repositori dan masuk ke folder proyek:

   ```powershell
   git clone https://github.com/SclayGT/Pijarasa.git
   cd Pijarasa
   ```

2. Jalankan peluncur:

   ```powershell
   .\Mulai-Pijarasa.cmd
   ```

   Alternatif melalui PowerShell:

   ```powershell
   powershell -NoProfile -ExecutionPolicy Bypass -File .\Start-Pijarasa.ps1
   ```

3. Buka [http://127.0.0.1:8088](http://127.0.0.1:8088). Browser biasanya terbuka otomatis.
4. Lihat `var/AKUN-LOKAL.md` untuk akun demo guru, orang tua, dan siswa SD/SMP/SMA yang dibuat peluncur.
5. Biarkan terminal terbuka selama aplikasi digunakan. Tekan Enter pada terminal peluncur untuk menghentikan server.

Peluncur menyiapkan database pada `var/local-db`, konfigurasi pada `.env.local`, serta materi dan akun demo lokal. Database lokal terpisah dari database produksi di Supabase. Peluncur tidak memasang PHP atau PostgreSQL secara otomatis.

## Deployment dan Pengujian

Aplikasi telah diterbitkan di **Vercel**, dengan database **Supabase PostgreSQL** dan sesi login yang tersimpan di database. Halaman depan, aset maskot, login guru dan orang tua, serta login siswa SD/SMP/SMA telah diuji pada deployment produksi.

Konfigurasi produksi menggunakan `APP_ENV`, `APP_KEY`, `APP_URL`, `DATABASE_URL`, `SESSION_DRIVER=database`, dan `DB_EMULATE_PREPARES`. Simpan nilai rahasia di environment server; jangan unggah `.env`, password database, kredensial akun pribadi, atau ekspor database ke GitHub. Akun demo pada tabel di atas memang disediakan untuk akses publik. Direktori publik aplikasi adalah `public/`.

Untuk menjalankan tes, gunakan database PostgreSQL khusus pengujian yang sudah dimigrasi dan diisi materi, bukan database produksi:

```powershell
composer install
npm ci
php -d auto_prepend_file=config/bootstrap.php vendor/bin/phpunit --no-configuration tests
npm test
```

Lihat [VERIFICATION.md](VERIFICATION.md) untuk catatan pengujian implementasi dan keterbatasannya.

## Status Pengembangan

- Materi awal masih berstatus **perlu ditinjau** dan perlu diperiksa pengajar sebelum digunakan di kelas.
- Model pengenalan BISINDO dan media kamus isyarat belum disediakan. Mode mandiri tersedia; gestur maskot bukan rujukan bahasa isyarat.
- Pengenalan suara bergantung pada browser dan perangkat, serta dapat menggunakan layanan penyedia browser. Pilihan jawaban alternatif tetap disediakan pada latihan yang mendukungnya.
- Uji kamera fisik, pembaca layar, validasi materi Braille, dan evaluasi bersama siswa serta pendamping masih diperlukan. Pengujian otomatis bukan sertifikasi aksesibilitas.
- Integrasi media privat Supabase Storage tersedia dalam kode, tetapi penyediaan dan pengujian konten medianya belum selesai.

## Kredit Aset

- **Pijar:** maskot dari aset yang disediakan pemilik proyek; penggunaan mengikuti izin pemilik aset.
- **Lexend:** SIL Open Font License.
- **MediaPipe Hands dan TensorFlow.js:** Apache License 2.0. Berkas lisensi disertakan bersama aset lokal.
