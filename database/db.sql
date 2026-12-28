-- db.sql | PERPUSTAKAAN ONLINE | Skema + data demo lengkap
-- Impor sekali ke database baru melalui phpMyAdmin > Import.
-- Target: MySQL 8.0+ atau MariaDB 10.4+ (XAMPP).
-- Tidak menghapus atau menimpa tabel yang sudah ada.
-- Jika database perpustakaan sudah berisi tabel, gunakan database kosong
-- dengan mengganti nama pada CREATE DATABASE dan USE di bawah.

CREATE DATABASE IF NOT EXISTS perpustakaan
  CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE perpustakaan;
SET NAMES utf8mb4;

CREATE TABLE pengguna (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  nama VARCHAR(100) NOT NULL,
  email VARCHAR(191) NOT NULL,
  password_hash VARCHAR(255) NOT NULL,
  peran ENUM('admin', 'anggota') NOT NULL DEFAULT 'anggota',
  nomor_anggota VARCHAR(30) NULL,
  telepon VARCHAR(25) NULL,
  alamat TEXT NULL,
  aktif TINYINT(1) NOT NULL DEFAULT 1,
  dibuat_pada TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  diperbarui_pada TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  UNIQUE KEY uq_pengguna_email (email),
  UNIQUE KEY uq_pengguna_nomor_anggota (nomor_anggota)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE kategori (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  nama VARCHAR(100) NOT NULL,
  deskripsi TEXT NULL,
  UNIQUE KEY uq_kategori_nama (nama)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE buku (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  kategori_id INT UNSIGNED NOT NULL,
  isbn VARCHAR(17) NULL,
  judul VARCHAR(255) NOT NULL,
  penulis VARCHAR(150) NOT NULL,
  penerbit VARCHAR(150) NULL,
  tahun_terbit SMALLINT UNSIGNED NULL,
  deskripsi TEXT NULL,
  sampul VARCHAR(255) NULL,
  dibuat_pada TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  diperbarui_pada TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  UNIQUE KEY uq_buku_isbn (isbn),
  KEY idx_buku_judul (judul),
  KEY idx_buku_kategori (kategori_id),
  CONSTRAINT fk_buku_kategori FOREIGN KEY (kategori_id)
    REFERENCES kategori(id) ON DELETE RESTRICT ON UPDATE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Satu judul dapat mempunyai beberapa buku fisik (eksemplar).
-- Contoh: buku_id=1 mempunyai kode inventaris RB-001 dan RB-002.
CREATE TABLE eksemplar (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  buku_id INT UNSIGNED NOT NULL,
  kode_inventaris VARCHAR(40) NOT NULL,
  lokasi_rak VARCHAR(50) NULL,
  kondisi ENUM('baik', 'rusak', 'hilang') NOT NULL DEFAULT 'baik',
  aktif TINYINT(1) NOT NULL DEFAULT 1,
  dibuat_pada TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  UNIQUE KEY uq_eksemplar_kode (kode_inventaris),
  KEY idx_eksemplar_buku (buku_id),
  CONSTRAINT fk_eksemplar_buku FOREIGN KEY (buku_id)
    REFERENCES buku(id) ON DELETE RESTRICT ON UPDATE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Satu baris = peminjaman satu eksemplar oleh satu anggota.
-- Pinjam beberapa buku berarti beberapa baris peminjaman.
CREATE TABLE peminjaman (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  pengguna_id INT UNSIGNED NOT NULL,
  eksemplar_id INT UNSIGNED NOT NULL,
  tanggal_pinjam DATE NOT NULL,
  tanggal_jatuh_tempo DATE NOT NULL,
  tanggal_kembali DATE NULL,
  catatan TEXT NULL,
  dibuat_pada TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  -- Jangan diisi dari PHP: MySQL menghitung kolom ini secara otomatis.
  -- UNIQUE mencegah satu eksemplar memiliki dua pinjaman aktif.
  -- Banyak nilai NULL diperbolehkan untuk riwayat yang sudah selesai.
  eksemplar_aktif_id INT UNSIGNED GENERATED ALWAYS AS
    (CASE WHEN tanggal_kembali IS NULL THEN eksemplar_id ELSE NULL END) STORED,
  UNIQUE KEY uq_peminjaman_aktif (eksemplar_aktif_id),
  KEY idx_peminjaman_pengguna (pengguna_id, tanggal_kembali),
  KEY idx_peminjaman_eksemplar (eksemplar_id),
  KEY idx_peminjaman_jatuh_tempo (tanggal_kembali, tanggal_jatuh_tempo),
  CONSTRAINT fk_peminjaman_pengguna FOREIGN KEY (pengguna_id)
    REFERENCES pengguna(id) ON DELETE RESTRICT ON UPDATE RESTRICT,
  CONSTRAINT fk_peminjaman_eksemplar FOREIGN KEY (eksemplar_id)
    REFERENCES eksemplar(id) ON DELETE RESTRICT ON UPDATE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Semua data berikut FIKTIF, untuk pengembangan lokal.
-- Akun admin: admin@perpustakaan.test / Admin123!
-- Akun anggota: andi@example.test / Anggota123!
-- Anggota lainnya memakai password demo yang sama.
-- Password database sudah berupa bcrypt; login PHP menggunakan password_verify().
-- Ganti password demo sebelum digunakan di hosting.
-- Tanggal demo tetap; pada 11 Oktober 2026 ada 2 pinjaman terlambat.
START TRANSACTION;
INSERT INTO pengguna (id, nama, email, password_hash, peran, nomor_anggota) VALUES
  (1, 'Administrator', 'admin@perpustakaan.test', '$2y$12$qhbJpYupac5DgLIhVzFSzedU2GNLCd1IsynN3qZ96LmVFceVQXCkG', 'admin', NULL),
  (2, 'Andi Pratama', 'andi@example.test', '$2y$12$/R8Ic5Y3rMZ90eaEsEEReeuP3Eshq8.JKZPLB.eUX7O1AojBW15JG', 'anggota', 'AGT-001'),
  (3, 'Siti Aulia', 'siti@example.test', '$2y$12$lF9jxGbXmJQINlTUauYx7es059GOVkjWiOj4UGZIylOckXi7naBzy', 'anggota', 'AGT-002'),
  (4, 'Budi Santoso', 'budi@example.test', '$2y$12$/LM5XoB6uofr5jPelFEOluFa9ZOewNIbpKuVOH8EkU2HRsYtKOqWm', 'anggota', 'AGT-003'),
  (5, 'Rina Lestari', 'rina@example.test', '$2y$12$XyYxQui2gL3EhrRPF5ZbFuchXRGL9.zC9PnvBIkBhUJTy20k6OFyG', 'anggota', 'AGT-004'),
  (6, 'Dimas Saputra', 'dimas@example.test', '$2y$12$XLS/Unsp3OzZt5mqxL1/Y.UI6KgKFHOsDbSjJ1V.BsA5jbtpdEbWG', 'anggota', 'AGT-005');

INSERT INTO kategori (id, nama) VALUES
  (1, 'Teknologi'),
  (2, 'Fiksi'),
  (3, 'Pendidikan'),
  (4, 'Sejarah'),
  (5, 'Bisnis');

INSERT INTO buku (id, kategori_id, judul, penulis, penerbit, tahun_terbit, deskripsi) VALUES
  (1, 1, 'Dasar Pemrograman Web', 'Penulis Demo 1', 'Penerbit Contoh', 2025, 'Buku fiktif untuk pengujian katalog perpustakaan.'),
  (2, 1, 'Belajar PHP dan MySQL', 'Penulis Demo 2', 'Penerbit Contoh', 2026, 'Buku fiktif untuk pengujian katalog perpustakaan.'),
  (3, 2, 'Senja di Ruang Baca', 'Penulis Demo 3', 'Penerbit Contoh', 2024, 'Buku fiktif untuk pengujian katalog perpustakaan.'),
  (4, 2, 'Petualangan di Kota Buku', 'Penulis Demo 4', 'Penerbit Contoh', 2025, 'Buku fiktif untuk pengujian katalog perpustakaan.'),
  (5, 3, 'Panduan Belajar Mandiri', 'Penulis Demo 5', 'Penerbit Contoh', 2026, 'Buku fiktif untuk pengujian katalog perpustakaan.'),
  (6, 3, 'Matematika dalam Kehidupan', 'Penulis Demo 6', 'Penerbit Contoh', 2024, 'Buku fiktif untuk pengujian katalog perpustakaan.'),
  (7, 4, 'Jejak Kota Nusantara', 'Penulis Demo 7', 'Penerbit Contoh', 2025, 'Buku fiktif untuk pengujian katalog perpustakaan.'),
  (8, 4, 'Mengenal Sejarah Dunia', 'Penulis Demo 8', 'Penerbit Contoh', 2026, 'Buku fiktif untuk pengujian katalog perpustakaan.'),
  (9, 5, 'Memulai Usaha Kecil', 'Penulis Demo 9', 'Penerbit Contoh', 2024, 'Buku fiktif untuk pengujian katalog perpustakaan.'),
  (10, 5, 'Dasar Pengelolaan Keuangan', 'Penulis Demo 10', 'Penerbit Contoh', 2025, 'Buku fiktif untuk pengujian katalog perpustakaan.');

INSERT INTO eksemplar (id, buku_id, kode_inventaris, lokasi_rak, kondisi, aktif) VALUES
  (1, 1, 'RB-001', 'RAK-01', 'baik', 1),
  (2, 1, 'RB-002', 'RAK-01', 'baik', 1),
  (3, 2, 'RB-003', 'RAK-01', 'baik', 1),
  (4, 2, 'RB-004', 'RAK-01', 'baik', 1),
  (5, 3, 'RB-005', 'RAK-02', 'baik', 1),
  (6, 3, 'RB-006', 'RAK-02', 'baik', 1),
  (7, 4, 'RB-007', 'RAK-02', 'baik', 1),
  (8, 4, 'RB-008', 'RAK-02', 'baik', 1),
  (9, 5, 'RB-009', 'RAK-03', 'baik', 1),
  (10, 5, 'RB-010', 'RAK-03', 'baik', 1),
  (11, 6, 'RB-011', 'RAK-03', 'baik', 1),
  (12, 6, 'RB-012', 'RAK-03', 'baik', 1),
  (13, 7, 'RB-013', 'RAK-04', 'baik', 1),
  (14, 7, 'RB-014', 'RAK-04', 'baik', 1),
  (15, 8, 'RB-015', 'RAK-04', 'baik', 1),
  (16, 8, 'RB-016', 'RAK-04', 'baik', 1),
  (17, 9, 'RB-017', 'RAK-05', 'baik', 1),
  (18, 9, 'RB-018', 'RAK-05', 'baik', 1),
  (19, 10, 'RB-019', 'RAK-05', 'rusak', 1),
  (20, 10, 'RB-020', 'RAK-05', 'hilang', 1);

INSERT INTO peminjaman (id, pengguna_id, eksemplar_id, tanggal_pinjam, tanggal_jatuh_tempo, tanggal_kembali, catatan) VALUES
  (1, 2, 1, '2026-09-01', '2026-09-08', '2026-09-07', 'Dikembalikan tepat waktu'),
  (2, 3, 3, '2026-09-03', '2026-09-10', '2026-09-12', 'Dikembalikan terlambat'),
  (3, 4, 5, '2026-09-15', '2026-09-22', '2026-09-20', 'Selesai'),
  (4, 5, 7, '2026-09-20', '2026-09-27', '2026-09-27', 'Selesai'),
  (5, 2, 1, '2026-10-08', '2026-10-15', NULL, 'Pinjaman aktif'),
  (6, 3, 3, '2026-10-09', '2026-10-16', NULL, 'Pinjaman aktif'),
  (7, 4, 9, '2026-09-25', '2026-10-02', NULL, 'Belum kembali'),
  (8, 5, 11, '2026-10-01', '2026-10-08', NULL, 'Belum kembali');

COMMIT;

-- CATATAN IMPLEMENTASI PHP
-- - Gunakan prepared statements dan pemeriksaan peran admin di server.
-- - Validasi tanggal: jatuh tempo >= pinjam dan kembali >= pinjam.
-- - Peminjaman memakai transaksi dan SELECT ... FOR UPDATE pada pengguna
--   serta eksemplar. Periksa anggota aktif, eksemplar aktif/kondisi baik,
--   serta tidak ada pinjaman aktif. INSERT lalu COMMIT; ROLLBACK jika gagal.
-- - Kolom eksemplar_aktif_id dihitung otomatis: jangan diisi dari PHP.
-- - Pengembalian mengisi tanggal_kembali; tidak menghapus riwayat.
-- - Status terlambat dihitung dari jatuh tempo < CURRENT_DATE()
--   dengan tanggal_kembali IS NULL. Samakan zona waktu PHP dan MySQL.
-- - Stok tersedia dihitung dari eksemplar baik/aktif tanpa pinjaman aktif.
-- - Jangan hapus akun/buku yang mempunyai riwayat; nonaktifkan eksemplar/akun.
-- - Skema ini untuk pinjam langsung; belum mencakup reservasi atau denda.
-- - ISBN/sampul/telepon/alamat sengaja NULL karena datanya fiktif.
-- Ruang Baca 2026: additive migration. Back up the database before running.
-- Execute against an existing `perpustakaan` database. Nothing is dropped.
CREATE TABLE IF NOT EXISTS buku_digital (
  buku_id INT UNSIGNED NOT NULL PRIMARY KEY,
  nama_file VARCHAR(80) NOT NULL,
  nama_asli VARCHAR(255) NOT NULL,
  ukuran INT UNSIGNED NOT NULL,
  diunggah_pada TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  CONSTRAINT fk_digital_buku FOREIGN KEY (buku_id) REFERENCES buku(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
CREATE TABLE IF NOT EXISTS progres_baca (
  pengguna_id INT UNSIGNED NOT NULL,
  buku_id INT UNSIGNED NOT NULL,
  halaman INT UNSIGNED NOT NULL DEFAULT 1,
  diperbarui_pada TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (pengguna_id,buku_id),
  CONSTRAINT fk_progres_user FOREIGN KEY (pengguna_id) REFERENCES pengguna(id) ON DELETE CASCADE,
  CONSTRAINT fk_progres_book FOREIGN KEY (buku_id) REFERENCES buku(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
CREATE TABLE IF NOT EXISTS permintaan_peminjaman (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  pengguna_id INT UNSIGNED NOT NULL,
  buku_id INT UNSIGNED NOT NULL,
  status ENUM('menunggu','disetujui','ditolak','dibatalkan') NOT NULL DEFAULT 'menunggu',
  peminjaman_id INT UNSIGNED NULL,
  dibuat_pada TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  diproses_pada TIMESTAMP NULL DEFAULT NULL,
  pending_key TINYINT GENERATED ALWAYS AS (CASE WHEN status='menunggu' THEN 1 ELSE NULL END) STORED,
  UNIQUE KEY uq_pending (pengguna_id,buku_id,pending_key),
  KEY idx_requests_status (status,dibuat_pada),
  CONSTRAINT fk_request_user FOREIGN KEY (pengguna_id) REFERENCES pengguna(id) ON DELETE RESTRICT,
  CONSTRAINT fk_request_book FOREIGN KEY (buku_id) REFERENCES buku(id) ON DELETE RESTRICT,
  CONSTRAINT fk_request_loan FOREIGN KEY (peminjaman_id) REFERENCES peminjaman(id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
CREATE TABLE IF NOT EXISTS study_members (
  buku_id INT UNSIGNED NOT NULL,
  pengguna_id INT UNSIGNED NOT NULL,
  dibuat_pada TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (buku_id,pengguna_id),
  CONSTRAINT fk_member_book FOREIGN KEY (buku_id) REFERENCES buku(id) ON DELETE CASCADE,
  CONSTRAINT fk_member_user FOREIGN KEY (pengguna_id) REFERENCES pengguna(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
CREATE TABLE IF NOT EXISTS study_threads (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  buku_id INT UNSIGNED NOT NULL,
  pengguna_id INT UNSIGNED NOT NULL,
  judul VARCHAR(140) NOT NULL,
  bab VARCHAR(80) NULL,
  isi TEXT NOT NULL,
  spoiler TINYINT(1) NOT NULL DEFAULT 0,
  is_hidden TINYINT(1) NOT NULL DEFAULT 0,
  is_deleted TINYINT(1) NOT NULL DEFAULT 0,
  dibuat_pada TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  diperbarui_pada TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  KEY idx_thread_book (buku_id,dibuat_pada),
  CONSTRAINT fk_thread_book FOREIGN KEY (buku_id) REFERENCES buku(id) ON DELETE CASCADE,
  CONSTRAINT fk_thread_user FOREIGN KEY (pengguna_id) REFERENCES pengguna(id) ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
CREATE TABLE IF NOT EXISTS study_replies (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  thread_id INT UNSIGNED NOT NULL,
  pengguna_id INT UNSIGNED NOT NULL,
  isi TEXT NOT NULL,
  spoiler TINYINT(1) NOT NULL DEFAULT 0,
  is_hidden TINYINT(1) NOT NULL DEFAULT 0,
  is_deleted TINYINT(1) NOT NULL DEFAULT 0,
  dibuat_pada TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  diperbarui_pada TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  KEY idx_replies_thread (thread_id,dibuat_pada),
  CONSTRAINT fk_reply_thread FOREIGN KEY (thread_id) REFERENCES study_threads(id) ON DELETE CASCADE,
  CONSTRAINT fk_reply_user FOREIGN KEY (pengguna_id) REFERENCES pengguna(id) ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
CREATE TABLE IF NOT EXISTS book_reviews (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  buku_id INT UNSIGNED NOT NULL,
  pengguna_id INT UNSIGNED NOT NULL,
  rating TINYINT UNSIGNED NOT NULL,
  isi TEXT NOT NULL,
  spoiler TINYINT(1) NOT NULL DEFAULT 0,
  is_hidden TINYINT(1) NOT NULL DEFAULT 0,
  dibuat_pada TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  diperbarui_pada TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  UNIQUE KEY uq_one_review (buku_id,pengguna_id),
  KEY idx_review_book (buku_id,dibuat_pada),
  CONSTRAINT fk_review_book FOREIGN KEY (buku_id) REFERENCES buku(id) ON DELETE CASCADE,
  CONSTRAINT fk_review_user FOREIGN KEY (pengguna_id) REFERENCES pengguna(id) ON DELETE RESTRICT,
  CONSTRAINT chk_rating CHECK (rating BETWEEN 1 AND 5)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
CREATE TABLE IF NOT EXISTS content_reports (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  pengguna_id INT UNSIGNED NOT NULL,
  jenis ENUM('thread','reply','review') NOT NULL,
  konten_id INT UNSIGNED NOT NULL,
  alasan VARCHAR(400) NOT NULL,
  status ENUM('terbuka','selesai') NOT NULL DEFAULT 'terbuka',
  dibuat_pada TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  selesai_pada TIMESTAMP NULL DEFAULT NULL,
  UNIQUE KEY uq_one_report (pengguna_id,jenis,konten_id),
  KEY idx_reports_open (status,dibuat_pada),
  CONSTRAINT fk_report_user FOREIGN KEY (pengguna_id) REFERENCES pengguna(id) ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;


CREATE TABLE IF NOT EXISTS bookmark_baca (
    pengguna_id INT UNSIGNED NOT NULL,
    buku_id INT UNSIGNED NOT NULL,
    halaman INT UNSIGNED NOT NULL,
    dibuat_pada TIMESTAMP NOT NULL
        DEFAULT CURRENT_TIMESTAMP,

    PRIMARY KEY (pengguna_id, buku_id, halaman),

    KEY idx_bookmark_buku (buku_id),

    CONSTRAINT fk_bookmark_pengguna
        FOREIGN KEY (pengguna_id)
        REFERENCES pengguna(id)
        ON DELETE CASCADE,

    CONSTRAINT fk_bookmark_buku
        FOREIGN KEY (buku_id)
        REFERENCES buku(id)
        ON DELETE CASCADE
) ENGINE=InnoDB
DEFAULT CHARSET=utf8mb4
COLLATE=utf8mb4_unicode_ci;
