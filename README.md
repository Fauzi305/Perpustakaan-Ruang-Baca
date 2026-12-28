# Cara paling mudah

1. Ekstrak paket ini ke folder BARU.
2. Nyalakan MySQL di XAMPP.
3. Klik dua kali **BUKA_RUANG_BACA.bat**.

Launcher membaca konfigurasi lama di `C:\xampp\htdocs\perpustakaan`, menyalin database ke database CI4 baru, menyalin PDF, membuat .env, dan membuka aplikasi di browser. Akun login tetap sama. Tidak perlu import SQL, Composer, edit php.ini, atau mengetik perintah terminal. Pada buka ulang, data CI4 digunakan kembali. Folder lama dan database sumber tidak ditimpa. Database yang sudah ada dengan nama tujuan sama juga tidak ditimpa.

Ini mode lokal: biarkan jendela launcher terbuka selama memakai aplikasi. XAMPP perlu PHP 8.2+ dan MySQL aktif. Installer mengaktifkan intl hanya untuk proses aplikasinya. Jika lokasi XAMPP/proyek atau format kredensial berbeda dari yang didukung, pesan kesalahan akan menjelaskan kebutuhan konfigurasi. Lihat MULAI_DI_SINI.txt.

---

# Ruang Baca — CodeIgniter 4

Migrasi backend PHP native ke **CodeIgniter 4.7.5**, untuk PHP **8.2+** dan MySQL/MariaDB. Layout, animasi galeri/reader, PDF.js, Three.js, dan seluruh 123 aset frontend dipertahankan tanpa perubahan byte.

**Mulai dari INSTALLATION.md.** Document root harus menunjuk ke `public/`. ZIP menyertakan dependency PHP di `vendor/`, konfigurasi contoh `env`, migration, seed demo, dan laporan pengujian. Tidak ada `.env`, database pengguna, sesi, atau kredensial produksi dalam paket.

Hasil penerimaan: 60 skenario HTTP/database lulus di XAMPP Apache; 13 tes PHPUnit lulus; 21 kondisi halaman menghasilkan HTML setara setelah normalisasi URL/CSRF/whitespace; empat kelompok tes frontend lulus. Desktop WebGL/PDF diperiksa di browser. Pemeriksaan mobile/tablet dan shared hosting belum terverifikasi penuh.

Framework sekarang menangani bootstrap, route, filter akses, CSRF, session, validation, response, logging, migration, model dan koneksi database. Tidak ada backend native paralel yang dijalankan.

Fitur: akun/keanggotaan; katalog dan pencarian; administrasi buku/kategori/eksemplar/anggota; pengajuan/persetujuan/penolakan/pembatalan pinjaman; peminjaman langsung/pengembalian; PDF privat; progres/bookmark; grup diskusi, balasan, rating, ulasan, pelaporan dan moderasi.

Untuk data lama, gunakan salinan database yang kompatibel dan jalankan migration. Jangan menjalankan seed demo pada database berisi data. Berkas PDF lama perlu berada di `writable/uploads/pdf/` dengan nama aslinya.

Laporan: PROJECT_INVENTORY.md, BASELINE_REPORT.md, MIGRATION_REPORT.md, FEATURE_PARITY_MATRIX.md, SECURITY_AUDIT.md, PERFORMANCE_REPORT.md, TEST_REPORT.md, KNOWN_ISSUES.md. Bukti eksekusi tersedia di `docs/evidence/`.
