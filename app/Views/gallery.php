<?php
$q = is_string($_GET['q'] ?? null) ? substr(trim($_GET['q']),0,150) : '';
$category = max(0,(int)($_GET['kategori'] ?? 0));
$serverFiltered = $category > 0 || $q !== '';
$categoryName = '';
if ($category > 0) { $categoryRow = one('SELECT nama FROM kategori WHERE id=?', [$category]); $categoryName = (string)($categoryRow['nama'] ?? ''); }
$detailReturnSuffix = ($category > 0 ? '&from_kategori='.$category : '') . ($q !== '' ? '&from_q='.rawurlencode($q) : '');
$sql = "SELECT b.*, k.nama AS kategori, (SELECT COUNT(*) FROM eksemplar e WHERE e.buku_id=b.id AND e.aktif=1 AND e.kondisi='baik' AND NOT EXISTS(SELECT 1 FROM peminjaman p WHERE p.eksemplar_id=e.id AND p.tanggal_kembali IS NULL)) AS tersedia, EXISTS(SELECT 1 FROM buku_digital d WHERE d.buku_id=b.id) AS punya_pdf, (SELECT ROUND(AVG(r.rating),1) FROM book_reviews r WHERE r.buku_id=b.id AND r.is_hidden=0) avg_rating FROM buku b JOIN kategori k ON k.id=b.kategori_id WHERE (b.judul LIKE ? OR b.penulis LIKE ?)";
$args = ['%'.$q.'%','%'.$q.'%'];
if ($category) { $sql.=' AND b.kategori_id=?'; $args[]=$category; }
$books = all($sql.' ORDER BY b.id', $args);
$payload=[];
foreach($books as $b) {$cover=coverId($b);$payload[]=['id'=>(int)$b['id'],'title'=>$b['judul'],'author'=>$b['penulis'],'category'=>$b['kategori'],'cover'=>'assets/img/sampul/cover-'.$cover.'.jpg','spine'=>'assets/img/sampul/spine-'.$cover.'.jpg','back'=>'assets/img/sampul/back-'.$cover.'.jpg','link'=>'index.php?page=detail&buku='.(int)$b['id'].$detailReturnSuffix];}
?>
<section class="gallery-hero" data-spatial-library data-server-filtered="<?= $serverFiltered ? '1' : '0' ?>" aria-label="Pameran buku 3D">
  <?php if ($serverFiltered): ?><div class="rb-filter-return"><span>HASIL PENCARIAN<?= $categoryName !== '' ? ' / '.e(strtoupper($categoryName)) : '' ?></span><a href="index.php?page=katalog">← KEMBALI KE SEMUA KOLEKSI</a></div><?php endif ?>
  <div class="gallery-overline"><span>01 — RUANG UNTUK SEMUA CERITA</span><span>SEBUAH PERPUSTAKAAN DIGITAL</span></div>
  <h1 class="gallery-wordmark" aria-label="Ruang Baca">Ruang <em>Baca</em><span class="wordmark-asterisk">✳</span></h1>
  <div class="gallery-deck"><span>CURATED LIBRARY / VOL. 01</span><p>Buku-buku untuk dijelajahi, cerita-cerita untuk ditemukan.</p></div>
  <canvas class="gallery-webgl" tabindex="0" role="group" aria-label="Pameran buku tiga dimensi. Geser untuk memilih buku, gunakan panah kiri dan kanan, tekan Enter untuk membuka detail."></canvas>
  <div class="gallery-fallback" aria-label="Galeri sampul buku alternatif"></div>
  <div class="gallery-controls">
    <div class="gallery-count"><span class="indicator"></span><span data-gallery-position>01 / <?= str_pad((string)count($books),2,'0',STR_PAD_LEFT) ?></span></div>
    <nav class="gallery-filters" data-gallery-filters aria-label="Kategori galeri"></nav>
    <div class="gallery-arrows"><button aria-label="Buku sebelumnya" type="button" data-previous>←</button><button aria-label="Buku berikutnya" type="button" data-next>→</button></div>
  </div>
  <div class="focused-book" data-focused-book><small>BUKU TERPILIH</small><strong>...</strong><small>...</small><a href="index.php?page=katalog" aria-label="Buka detail buku terpilih">↗</a></div>
  <p class="sr-only" role="status" aria-live="polite" data-scene-status>Memuat pameran buku</p>
  <script type="application/json" id="rb-books-json"><?= json_encode($payload,JSON_HEX_TAG|JSON_HEX_AMP|JSON_HEX_APOS|JSON_HEX_QUOT|JSON_UNESCAPED_UNICODE|JSON_UNESCAPED_SLASHES) ?></script>
</section>
<section class="library-intro rb-section" aria-label="Tentang Ruang Baca"><div class="side-number">02 / THE COLLECTION</div><div><span class="micro-label">DIBUAT UNTUK PEMBACA</span><h2>Lebih dari sekadar <em>rak buku.</em></h2><p>Sebuah ruang untuk menemukan bacaan baru, membuka percakapan, dan menjadikan setiap halaman lebih bermakna.</p></div><span class="large-asterisk">✳</span></section>
<section class="editorial-catalog rb-section" id="koleksi"><div class="rb-section-head"><div><span class="micro-label">THE ARCHIVE / KOLEKSI</span><h2>Jelajahi <em>koleksi.</em></h2></div><p><?= count($books) ?> JUDUL TERPILIH<br>TERSEDIA DI PERPUSTAKAAN</p></div>
<form class="catalog-search" method="get"><input type="hidden" name="page" value="katalog"><label class="search-label"><span class="sr-only">Cari buku</span><input type="search" name="q" placeholder="Cari judul buku atau penulis..." value="<?= e($q) ?>"></label><label class="category-label"><span class="sr-only">Kategori</span><select name="kategori"><option value="0">Semua kategori</option><?php foreach(all('SELECT * FROM kategori ORDER BY nama') as $c): ?><option value="<?= (int)$c['id'] ?>" <?= $category===(int)$c['id']?'selected':'' ?>><?= e($c['nama']) ?></option><?php endforeach ?></select></label><button type="submit">Cari ↗</button></form>
<?php if ($serverFiltered): ?><div class="rb-archive-clear-filter"><span>Menampilkan <?= count($books) ?> buku<?= $categoryName !== '' ? ' dalam kategori '.e($categoryName) : '' ?><?= $q !== '' ? ' sesuai pencarian' : '' ?>.</span><a href="index.php?page=katalog">Hapus filter · Semua Koleksi ↗</a></div><?php endif ?>
<div class="editorial-books">
<?php foreach($books as $i=>$b): $cover=coverId($b); ?><article class="archive-item"><a class="archive-cover" href="index.php?page=detail&amp;buku=<?= (int)$b['id'] ?><?= e($detailReturnSuffix) ?>"><img src="assets/img/sampul/cover-<?= $cover ?>.jpg" loading="lazy" alt="Sampul <?= e($b['judul']) ?>"><span class="archive-index"><?= str_pad((string)($i+1),2,'0',STR_PAD_LEFT) ?></span></a><div class="archive-info"><div class="archive-topline"><span><?= e(strtoupper($b['kategori'])) ?></span><span><?= $b['avg_rating'] ? '★ '.e($b['avg_rating']) : 'BELUM DIULAS' ?></span></div><h3><a href="index.php?page=detail&amp;buku=<?= (int)$b['id'] ?><?= e($detailReturnSuffix) ?>"><?= e($b['judul']) ?></a></h3><p><?= e($b['penulis']) ?></p><div class="archive-bottom"><span><?= (int)$b['tersedia'] ?> SALINAN TERSEDIA</span><a href="index.php?page=detail&amp;buku=<?= (int)$b['id'] ?><?= e($detailReturnSuffix) ?>" aria-label="Lihat <?= e($b['judul']) ?>">↗</a></div></div></article><?php endforeach ?>
</div>
<?php if (!$books): ?><p class="empty-message">Belum ada buku yang sesuai. Coba kategori atau kata kunci lain.</p><?php endif ?></section>
<script defer src="assets/js/book-gallery.js?v=5"></script>
