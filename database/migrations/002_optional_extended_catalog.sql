-- OPTIONAL, ADDITIVE DEMO ONLY. Import AFTER 001_reader_community.sql.
-- Do not import if you prefer to retain a production catalog without demo books.
-- Uses unique ISBNs and inventory codes. It never drops or truncates existing data.
USE perpustakaan;
INSERT IGNORE INTO kategori (nama,deskripsi) VALUES
('Fiksi Ilmiah','Novel spekulatif dan sains fiksi'),('Romansa','Kisah relasi dan perasaan'),
('Misteri','Cerita investigasi dan teka-teki'),('Filsafat','Pemikiran dan etika'),
('Psikologi','Perilaku, memori dan persepsi'),('Fiksi Kontemporer','Cerita keseharian modern');
INSERT INTO buku (kategori_id,isbn,judul,penulis,penerbit,tahun_terbit,deskripsi,sampul)
SELECT id,'9780000001101','Bintang Jatuh di Orbit Lain','Ruang Baca Fiction','Ruang Baca Editions',2026,'Kisah imajinatif tentang ingatan, gravitasi, dan jarak antarmanusia.','cover-11.jpg' FROM kategori WHERE nama='Fiksi Ilmiah' AND NOT EXISTS(SELECT 1 FROM buku WHERE isbn='9780000001101');
INSERT INTO buku (kategori_id,isbn,judul,penulis,penerbit,tahun_terbit,deskripsi,sampul)
SELECT id,'9780000001202','Surat dari Musim Hujan','Ruang Baca Fiction','Ruang Baca Editions',2026,'Kumpulan kisah fiktif mengenai perjumpaan, kehilangan, dan surat yang tak pernah sampai.','cover-12.jpg' FROM kategori WHERE nama='Romansa' AND NOT EXISTS(SELECT 1 FROM buku WHERE isbn='9780000001202');
INSERT INTO buku (kategori_id,isbn,judul,penulis,penerbit,tahun_terbit,deskripsi,sampul)
SELECT id,'9780000001303','Rumah di Ujung Kabut','Ruang Baca Fiction','Ruang Baca Editions',2026,'Sebuah rumah dengan sejarah yang tak mau dilupakan penghuninya.','cover-13.jpg' FROM kategori WHERE nama='Misteri' AND NOT EXISTS(SELECT 1 FROM buku WHERE isbn='9780000001303');
INSERT INTO buku (kategori_id,isbn,judul,penulis,penerbit,tahun_terbit,deskripsi,sampul)
SELECT id,'9780000001404','Etika di Persimpangan','Ruang Baca Fiction','Ruang Baca Editions',2026,'Sebuah pengantar fiktif tentang pilihan, konsekuensi dan pertanyaan moral.','cover-14.jpg' FROM kategori WHERE nama='Filsafat' AND NOT EXISTS(SELECT 1 FROM buku WHERE isbn='9780000001404');
INSERT INTO buku (kategori_id,isbn,judul,penulis,penerbit,tahun_terbit,deskripsi,sampul)
SELECT id,'9780000001505','Peta Dalam Kepala','Ruang Baca Fiction','Ruang Baca Editions',2026,'Eksplorasi fiktif tentang ingatan dan cara manusia memahami dirinya sendiri.','cover-15.jpg' FROM kategori WHERE nama='Psikologi' AND NOT EXISTS(SELECT 1 FROM buku WHERE isbn='9780000001505');
INSERT INTO buku (kategori_id,isbn,judul,penulis,penerbit,tahun_terbit,deskripsi,sampul)
SELECT id,'9780000001606','Selasa di Kota yang Tak Tidur','Ruang Baca Fiction','Ruang Baca Editions',2026,'Cerita kontemporer tentang hidup, kota, dan pertemuan-pertemuan kecil.','cover-16.jpg' FROM kategori WHERE nama='Fiksi Kontemporer' AND NOT EXISTS(SELECT 1 FROM buku WHERE isbn='9780000001606');
-- Demo stock remains optional but adds 1 borrowable copy to each extra title.
INSERT IGNORE INTO eksemplar(buku_id,kode_inventaris,lokasi_rak,kondisi,aktif)
SELECT id,CONCAT('RB-EXT-',SUBSTR(isbn,-4)),'RAK-06','baik',1 FROM buku
WHERE isbn IN ('9780000001101','9780000001202','9780000001303','9780000001404','9780000001505','9780000001606');
