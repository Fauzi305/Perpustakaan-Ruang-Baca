CREATE TABLE IF NOT EXISTS pengguna (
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
CREATE TABLE IF NOT EXISTS kategori (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  nama VARCHAR(100) NOT NULL,
  deskripsi TEXT NULL,
  UNIQUE KEY uq_kategori_nama (nama)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
CREATE TABLE IF NOT EXISTS buku (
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
CREATE TABLE IF NOT EXISTS eksemplar (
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
CREATE TABLE IF NOT EXISTS peminjaman (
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
