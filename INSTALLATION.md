# Cara paling mudah

1. Ekstrak paket ini ke folder BARU.
2. Nyalakan MySQL di XAMPP.
3. Klik dua kali **BUKA_RUANG_BACA.bat**.

Launcher membaca konfigurasi lama di `C:\xampp\htdocs\perpustakaan`, menyalin database ke database CI4 baru, menyalin PDF, membuat .env, dan membuka aplikasi di browser. Akun login tetap sama. Tidak perlu import SQL, Composer, edit php.ini, atau mengetik perintah terminal. Pada buka ulang, data CI4 digunakan kembali. Folder lama dan database sumber tidak ditimpa. Database yang sudah ada dengan nama tujuan sama juga tidak ditimpa.

Ini mode lokal: biarkan jendela launcher terbuka selama memakai aplikasi. XAMPP perlu PHP 8.2+ dan MySQL aktif. Installer mengaktifkan intl hanya untuk proses aplikasinya. Jika lokasi XAMPP/proyek atau format kredensial berbeda dari yang didukung, pesan kesalahan akan menjelaskan kebutuhan konfigurasi. Lihat MULAI_DI_SINI.txt.

---

# Pilihan instalasi manual

# Instalasi Windows / XAMPP

## Persyaratan

PHP 8.2 atau lebih baru; ekstensi `intl`, `mbstring`, `mysqli`, `fileinfo`, `openssl` dan ekstensi standar PHP. `curl` dan `zip` memudahkan instalasi Composer. Framework teruji: CodeIgniter 4.7.5. Runtime uji: PHP 8.2.12, Apache XAMPP, MariaDB 10.4.32. Pengujian tidak mengubah instalasi atau data XAMPP pengguna; instance uji memakai konfigurasi dan data terpisah.

Di `C:\xampp\php\php.ini`, aktifkan `extension=intl` dan `extension=zip` bila masih dikomentari. Untuk upload 15 MB, tetapkan `upload_max_filesize=15M` dan `post_max_size=20M` atau lebih. Restart Apache setelah perubahan. Verifikasi CLI dan Apache memakai konfigurasi PHP yang benar.

## Database baru

1. Ekstrak ZIP. Buka terminal pada direktori yang memuat `spark`, `app/`, dan `public/`.
2. `vendor/` sudah disertakan. Bila perlu membangun ulang dependency, jalankan `composer install --no-dev --prefer-dist` (gunakan `composer install` untuk PHPUnit).
3. Salin `env` menjadi `.env`: `Copy-Item env .env`.
4. Di phpMyAdmin, buat database kosong: `CREATE DATABASE perpustakaan_ci4 CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;`.
5. Isi `.env`: hostname, port, database, username, password, dan baseURL sesuai lingkungan. Konfigurasi contoh menggunakan MySQL port 3306. Port uji 33316 tidak disertakan sebagai konfigurasi aplikasi.
6. Jalankan `php spark migrate`.
7. Opsional, khusus database kosong: `php spark db:seed DemoSeeder`. Seed membuat 10 judul, 20 eksemplar, 6 akun, dan contoh riwayat. Tidak otomatis membuat PDF terhubung ke buku.
8. Akun **demo lokal saja**: `admin@perpustakaan.test` / `Admin123!`, `andi@example.test` / `Anggota123!`. Ganti password atau gunakan akun sendiri sebelum aplikasi dipakai orang lain.
9. Jalankan `php spark serve --host localhost --port 8080`. Buka `http://localhost:8080/`. Jika memilih port lain, sesuaikan `app.baseURL`.

## Database lama

Backup database beserta folder PDF. Kerjakan pada salinannya lebih dahulu. Arahkan `.env` ke database tersebut; jalankan `php spark migrate`, **tanpa seed**. Migration hanya membuat tabel yang belum ada, mempertahankan PK/FK dan hash password kompatibel. Migration tidak memperbaiki skema lama yang kolomnya berbeda. Bandingkan dengan `database/schema.sql` sebelum menghubungkan database lain yang belum diperiksa.

Salin isi `backend/storage/pdf/` dari proyek lama ke `writable/uploads/pdf/`, pertahankan nama file. Paket sudah memuat tiga PDF dari ZIP sumber. Referensi `buku_digital.nama_file` tetap harus cocok dengan file yang tersedia. Simpan backup source dan database secara terpisah. Rollback otomatis sengaja menolak penghapusan tabel; pulihkan backup untuk rollback penuh.

## Apache XAMPP

Rekomendasi: gunakan virtual host dengan DocumentRoot `C:/xampp/htdocs/ruang-baca/public`, `AllowOverride All`, `Options FollowSymLinks`, dan `Require all granted`. Contoh tersedia di `deployment/apache-vhost.conf.example` untuk port 8012. Pastikan Apache memang memiliki `Listen 8012` sebelum menggunakan port tersebut; jangan tambahkan Listen duplikat.

Tambahkan `127.0.0.1 ruang-baca.test` di file hosts jika menggunakan nama tersebut. Set `app.baseURL = 'http://ruang-baca.test:8012/'`. Restart Apache. Buka `http://ruang-baca.test:8012/index.php?page=login`. Jangan menjadikan seluruh source sebagai document root. Untuk penempatan di subdirektori, baseURL harus menyertakan subdirektori publik yang benar; uji ulang rewrite dan asset URL.

Folder `writable/` harus dapat ditulis PHP. Sumber, vendor, database, dan penyimpanan PDF tidak perlu dijadikan direktori publik. Untuk HTTPS, ubah `cookie.secure = true` dan gunakan URL HTTPS. Biarkan `CI_ENVIRONMENT = production` untuk pemakaian normal; development hanya untuk diagnosis lokal.

## Verifikasi reader

Masuk admin → PDF digital → unggah PDF sah maksimal 15 MB untuk sebuah judul. Anggota mengajukan pinjaman; admin menyetujui atau mencatat pinjaman langsung. Masuk anggota tersebut → Rak saya → baca buku. Pastikan PDF, dua halaman, navigasi, progres dan bookmark bekerja. Lewat jatuh tempo atau sesudah pengembalian, akses harus ditolak. Admin tidak memperoleh akses reader anggota melalui endpoint PDF.

## Pengujian ulang

`php vendor/bin/phpunit` menjalankan 13 tes ByteRange. `tests/http-workflows.cjs` memerlukan Node.js, executable mysql, server aktif, dan database **disposable** berawalan `ruang_baca_test`. Atur RB_TEST_URL, RB_TEST_DB, RB_MYSQL_BIN, RB_TEST_PORT sebelum menjalankannya. Harness menulis fixture; jangan arahkan ke data asli. Untuk frontend, instal linkedom di direktori sementara, set NODE_PATH ke node_modules tersebut, lalu `node tests/frontend/regression-v5.cjs`. Instruksi pembandingan native ada di `tests/baseline-compare.cjs`; source native sengaja tidak dipaketkan ulang.

## Troubleshooting

- `intl` hilang: periksa php.ini yang digunakan (`php --ini`) dan restart Apache.
- Database gagal: periksa MySQL aktif, port, kredensial, nama database, dan grant pengguna. Jangan membagikan `.env`.
- 404 endpoint `.php` virtual: aktifkan mod_rewrite dan AllowOverride, atau pakai `php spark serve`.
- CSS/JS hilang atau anchor menuju halaman lain: periksa baseURL, trailing slash dan public document root.
- Upload lebih besar gagal: samakan batas PHP dengan batas aplikasi 15 MB.
- CSRF 403: muat ulang halaman setelah login/logout atau sesi habis; jangan menonaktifkan CSRF.
- PDF 403: pastikan peran anggota, akun aktif, pinjaman belum kembali, tanggal belum lewat, dan metadata PDF ada.
- PDF 404: periksa nama acak yang terdaftar dan lokasi file privat.
- WebGL tidak tersedia: fallback 2D tetap tersedia; hasil GPU bergantung perangkat/browser.
- Error server: periksa `writable/logs/` secara lokal. Jangan mengaktifkan development pada hosting publik.
