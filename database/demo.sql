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
