# Deployment Pijarasa ke Vercel

Status: konfigurasi sudah disiapkan; aplikasi dan database belum diterbitkan. Pengujian lokal sesi bersama tersedia di laporan verifikasi. Build image belum diuji karena Docker tidak tersedia pada mesin pengembangan.

## Arsitektur

- Vercel Container Runtime membangun `Dockerfile.vercel`, dengan FrankenPHP/Caddy dan document root `/app/public`.
- PostgreSQL disediakan melalui integrasi Vercel Marketplace, misalnya Neon.
- Sesi login memakai tabel `app_sessions`, sehingga tidak bergantung pada filesystem satu instance.
- Media privat tetap memakai Supabase Storage bila fitur unggah media digunakan; konfigurasi media ini terpisah dari Neon.

## Persiapan proyek

1. Hubungkan repository `SclayGT/Pijarasa` ke tim Vercel yang dituju dan pilih preset Container. Lokasi root adalah root repository ini.
2. Buat atau hubungkan PostgreSQL melalui Marketplace. Samakan region aplikasi/database bila tersedia; `vercel.json` memilih `sin1` untuk aplikasi.
3. Atur variabel produksi berikut melalui pengelola environment Vercel. Jangan memasukkan nilainya ke Git:

| Variabel | Pengaturan |
|---|---|
| `APP_ENV` | `production` |
| `APP_KEY` | 64 karakter hex acak; untuk memigrasikan akun PIN yang sudah ada, gunakan kunci dari instalasi sumber melalui transfer rahasia |
| `APP_URL` | URL HTTPS deployment final |
| `DATABASE_URL` | URL PostgreSQL integrasi dengan TLS |
| `SESSION_DRIVER` | `database` |
| `DB_EMULATE_PREPARES` | `true` |

Jangan memakai database produksi untuk preview yang belum ditinjau. Gunakan target/database terpisah. Jangan menimpa `.env.local` yang berisi konfigurasi database lokal saat menarik environment Vercel.

## Skema dan data

Untuk database kosong tanpa data lama, jalankan `php bin/migrate.php`, `php bin/migrate-sessions.php`, kemudian `php seeds/seed.php` dengan environment yang menunjuk database tujuan. Migrasi awal hanya sekali pada database kosong. Jangan menjalankan seeder akun lokal pada produksi.

Untuk memindahkan instalasi yang sudah berjalan, gunakan ekspor PostgreSQL privat dan restore ke database cloud kosong; jangan commit ekspor tersebut. Ekspor harus mengecualikan data sesi aktif, penautan perangkat, undangan orang tua, dan pembatas login. Setelah restore, jalankan `php bin/migrate-sessions.php` dan `php bin/export-catalog.php` terhadap database tujuan. Jangan menjalankan migrasi awal pada database yang sudah direstore.

Katalog `public/assets/catalog.json` memuat ID materi. Katalog yang masuk image harus cocok dengan ID materi database tujuan. Tidak ada identitas atau kredensial siswa dalam katalog. Role koneksi server harus dapat mengakses tabel dengan RLS; role pemilik tabel dapat digunakan sesuai model otorisasi server aplikasi.

## Deployment dan verifikasi

Setelah target akun/proyek dan environment terverifikasi, buat deployment produksi bertahap, periksa build dan endpoint, lalu aktifkan domain. Uji landing page, login guru/orang tua/siswa, akses kelas/anak, materi tiap jenjang, dan penyimpanan jawaban. Pastikan cookie Secure aktif dan sesi bertahan ketika instance berganti.

Folder `var`, `.env*`, ekspor database, laporan lokal, dan direktori `.vercel` tidak boleh masuk source deployment. `.gitignore`, `.vercelignore`, `.dockerignore`, dan instruksi COPY container membatasi berkas yang diunggah/dikemas.

Referensi: [PHP dengan Docker di Vercel](https://vercel.com/kb/guide/deploy-php-on-vercel-with-docker), [Container Runtime](https://vercel.com/docs/functions/runtimes/container), [PostgreSQL melalui Marketplace](https://vercel.com/docs/postgres).
