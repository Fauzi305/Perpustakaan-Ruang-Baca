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
