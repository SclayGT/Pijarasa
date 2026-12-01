# Pembaruan Pijarasa — 1 Desember 2026

Identitas visual, judul halaman, metadata, manifest aplikasi, halaman offline, footer dan ikon kini menggunakan Pijarasa. Nama folder, namespace PHP, database dan identitas penyimpanan browser lama dipertahankan agar data yang ada tetap kompatibel.

Guru membuka `/guru`: saat belum masuk halaman ini menampilkan formulir login; setelah masuk menampilkan ruang guru. Tautan masuk/pendaftaran guru di beranda dihapus. Pendaftaran tetap tersedia dari halaman login guru. Orang tua masuk lewat `/masuk`, siswa lewat `/masuk-siswa`.

Tiga akun demo sintetis dibuat di database lokal. Orang tua demo tertaut dengan siswa demo pada kelas demo. Kredensial tersedia di `var/AKUN-LOKAL.md`. Seeder `bin/seed-local-accounts.php` hanya berjalan melalui CLI pada APP_ENV=local, tidak mengganti akun yang sudah ada, dan tidak menggandakan akun ketika diulang. Semua kata sandi/PIN database di-hash Argon2id. File kredensial berada di luar document root `public` dan diabaikan Git.

Peluncur baru: `Mulai-Pijarasa.cmd`. Peluncur lama tetap berfungsi. Restart peluncur, lalu muat ulang browser dengan Ctrl+F5 bila masih menampilkan aset lama. Service worker menggunakan versi cache statis baru.

## Maskot

Aset terpasang: `public/assets/pijar-transparent.png`, PNG RGBA 882 × 1784. CSS menyesuaikan potongan pose pada atlas baru. `public/assets/pijar-grid.png` tetap disimpan sebagai sumber asli. Transparansi alpha dan tampilan di latar gelap diperiksa melalui browser. Tool: built-in image_gen (skill imagegen), bukan API/CLI.

Prompt final yang digunakan:

> Edit the supplied Pijar pose sheet for use as a transparent CSS sprite. Preserve all ten original purple firefly characters exactly, their faces, fingers, pale cream eyes, light lavender wings, yellow tails and soft glowing tail halos, original poses, exact positions, scale, and the original 780 x 2072 canvas composition (2 columns and 5 rows). Remove ONLY the exterior white cards, exterior cream page background, top title and ALL text captions. The entirety outside the characters and their glow should be real alpha transparency, including between limbs. Do not replace it with white, gray or a checkerboard. Do not redraw or rearrange the characters. Retain bright cream inside eyes and yellow glows. Maintain existing empty margins and original character locations so the result aligns with the input sheet. Deliver transparent PNG.

Tool menghasilkan dimensi/posisi atlas yang berbeda dari permintaan; CSS disesuaikan dengan hasil tersebut dan diperiksa secara visual.

## Pemeriksaan

Pengujian HTTP pada database lokal: login guru/orang tua/siswa, tautan anak, penolakan siswa ke ruang guru, CSRF, dan penolakan HTTP terhadap berkas kredensial/seeder. Pemeriksaan sintaks PHP lulus. Pengujian browser: identitas baru, PNG memiliki alpha transparan, tampilan lebar 390px tanpa overflow horizontal, formulir `/guru`, dan tidak ada error JavaScript. Seeder diuji dua kali tanpa duplikasi dan ditolak saat APP_ENV=production.

Pratinjau ada di `reports/pijarasa/`. Cadangan kode sebelum perubahan ada di `var/backups/before-pijarasa-20261201.zip`; cadangan ini tidak memuat konfigurasi rahasia atau database.
