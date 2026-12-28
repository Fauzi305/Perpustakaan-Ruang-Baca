<?php
$bookId = filter_var($_GET['buku'] ?? null, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
if (!$bookId) { service('response')->setStatusCode(404); echo '<div class="panel">Buku tidak ditemukan.</div>'; return; }
$b = one("SELECT b.*,k.nama kategori,
    (SELECT COUNT(*) FROM eksemplar e WHERE e.buku_id=b.id AND e.aktif=1 AND e.kondisi='baik'
      AND NOT EXISTS(SELECT 1 FROM peminjaman p WHERE p.eksemplar_id=e.id AND p.tanggal_kembali IS NULL)) tersedia,
    EXISTS(SELECT 1 FROM buku_digital d WHERE d.buku_id=b.id) punya_pdf
    FROM buku b JOIN kategori k ON k.id=b.kategori_id WHERE b.id=?", [$bookId]);
if (!$b) { service('response')->setStatusCode(404); echo '<div class="panel">Buku tidak ditemukan.</div>'; return; }
$cover = coverId($b);
$demoPreviewTitles = [1=> 'Dasar Pemrograman Web', 2=> 'Belajar PHP dan MySQL', 3=> 'Senja di Ruang Baca', 4=> 'Petualangan di Kota Buku', 5=> 'Panduan Belajar Mandiri', 6=> 'Matematika dalam Kehidupan', 7=> 'Jejak Kota Nusantara', 8=> 'Mengenal Sejarah Dunia', 9=> 'Memulai Usaha Kecil', 10=> 'Dasar Pengelolaan Keuangan'];
$demoPreview = isset($demoPreviewTitles[$bookId]) && $demoPreviewTitles[$bookId] === $b['judul'] && $b['penulis'] === 'Penulis Demo '.$bookId;
$demoPreviewBase = 'assets/img/book-previews/'.str_pad((string)$bookId,2,'0',STR_PAD_LEFT).'-';

$agg = one('SELECT COUNT(*) n, ROUND(AVG(rating),1) avg_rating FROM book_reviews WHERE buku_id=? AND is_hidden=0', [$bookId]);
$counts = all('SELECT rating,COUNT(*) n FROM book_reviews WHERE buku_id=? AND is_hidden=0 GROUP BY rating', [$bookId]);
$distribution = array_fill(1,5,0);
foreach ($counts as $c) $distribution[(int)$c['rating']] = (int)$c['n'];
$reviews = all('SELECT r.*,u.nama FROM book_reviews r JOIN pengguna u ON u.id=r.pengguna_id WHERE r.buku_id=? AND r.is_hidden=0 ORDER BY r.diperbarui_pada DESC LIMIT 30', [$bookId]);
$mine = $user ? one('SELECT * FROM book_reviews WHERE buku_id=? AND pengguna_id=?', [$bookId,$user['id']]) : null;
$hasLoan = $user && !admin() ? one("SELECT p.id FROM peminjaman p JOIN eksemplar e ON e.id=p.eksemplar_id WHERE e.buku_id=? AND p.pengguna_id=? AND p.tanggal_kembali IS NULL AND p.tanggal_jatuh_tempo>=CURRENT_DATE()", [$bookId,$user['id']]) : null;
$fromCategory = max(0, (int)($_GET['from_kategori'] ?? 0));
$fromQuery = is_string($_GET['from_q'] ?? null) ? substr(trim($_GET['from_q']), 0, 150) : '';
$returnToCollection = 'index.php?page=katalog';
if ($fromCategory > 0) $returnToCollection .= '&kategori='.$fromCategory;
if ($fromQuery !== '') $returnToCollection .= '&q='.rawurlencode($fromQuery);
$ratingNumber = $agg['avg_rating'] === null ? null : (float)$agg['avg_rating'];
$ratingLabel = $ratingNumber === null ? 'Belum ada rating' : number_format($ratingNumber,1,',','.');
$stars = $ratingNumber === null ? 0 : max(0,min(5,(int)round($ratingNumber)));
?>
<section class="rb-book-detail" aria-labelledby="rb-book-heading">
  <div class="rb-book-detail-ambient" aria-hidden="true"></div>
  <div class="rb-book-detail-return">
    <a href="<?= e($returnToCollection) ?>">← KEMBALI KE KOLEKSI</a>
    <span>EDITION / <?= str_pad((string)$bookId,3,'0',STR_PAD_LEFT) ?></span>
  </div>
  <div class="rb-book-detail-layout">
    <div class="rb-book-detail-gallery">
      <div class="rb-book-preview-rail" role="group" aria-label="Empat pratinjau buku">
        <?php $coverUrl='assets/img/sampul/cover-'.$cover.'.jpg'; ?>
        <button class="is-active" type="button" aria-pressed="true" data-rb-preview="cover" aria-label="Lihat sampul buku"><img src="<?= e($coverUrl) ?>" alt="Sampul buku"><span>Sampul</span></button>
        <button type="button" aria-pressed="false" data-rb-preview="synopsis" aria-label="Lihat sinopsis"><span class="rb-preview-paper">SINOPSIS</span><span>Sinopsis</span></button>
        <button type="button" aria-pressed="false" data-rb-preview="contents" <?php if($demoPreview): ?>data-image="<?= e($demoPreviewBase.'contents.png') ?>"<?php endif ?> aria-label="Lihat daftar isi"><?php if($demoPreview): ?><img loading="lazy" src="<?= e($demoPreviewBase.'contents.png') ?>" alt="Daftar isi contoh buku demo"><?php else: ?><span class="rb-preview-paper">DAFTAR ISI</span><?php endif ?><span>Daftar isi</span></button>
        <button type="button" aria-pressed="false" data-rb-preview="excerpt" <?php if($demoPreview): ?>data-image="<?= e($demoPreviewBase.'excerpt.png') ?>"<?php endif ?> aria-label="Lihat cuplikan"><?php if($demoPreview): ?><img loading="lazy" src="<?= e($demoPreviewBase.'excerpt.png') ?>" alt="Cuplikan contoh buku demo"><?php else: ?><span class="rb-preview-paper">CUPLIKAN</span><?php endif ?><span>Cuplikan</span></button>
      </div>
      <div class="rb-book-display">
        <div class="rb-book-object" data-book-object>
          <div class="rb-book-front"><img data-book-main-image src="<?= e($coverUrl) ?>" alt="Sampul buku <?= e($b['judul']) ?>">
            <div class="rb-live-preview" data-preview-page="synopsis" hidden><small>SINOPSIS</small><h2><?= e($b['judul']) ?></h2><p><?= nl2br(e($b['deskripsi'] ?: 'Sinopsis belum tersedia.')) ?></p><small><?= e($b['penulis']) ?></small></div>
            <div class="rb-live-preview" data-preview-page="contents" hidden><small>DAFTAR ISI</small><h2><?= e($b['judul']) ?></h2><p>Daftar isi belum tersedia dalam data katalog.</p><p><?= $b['punya_pdf'] ? 'Buka reader setelah meminjam untuk melihat daftar isi PDF jika tersedia.' : 'File digital buku ini belum tersedia.' ?></p></div>
            <div class="rb-live-preview" data-preview-page="excerpt" hidden><small>CUPLIKAN</small><h2><?= e($b['judul']) ?></h2><p>Cuplikan isi belum tersedia dalam data katalog.</p><p><?= $b['punya_pdf'] ? 'Isi buku dapat dibaca melalui reader setelah pinjaman disetujui.' : 'File digital buku ini belum tersedia.' ?></p></div>
          </div>
          <div class="rb-book-pages-edge" aria-hidden="true"></div>
          <div class="rb-book-spine" aria-hidden="true" style="background-image:url('assets/img/sampul/spine-<?= $cover ?>.jpg')"></div>
        </div>
        <div class="rb-book-floor-reflection" aria-hidden="true"><img data-book-reflection src="<?= e($coverUrl) ?>" alt=""></div>
      </div>
    </div>
    <div class="rb-book-detail-copy">
      <span class="rb-book-eyebrow"><?= e(strtoupper($b['kategori'])) ?> · <?= e((string)($b['tahun_terbit'] ?: 'KOLEKSI')) ?></span>
      <h1 id="rb-book-heading" class="rb-book-reflect-title" data-reflect="<?= e($b['judul']) ?>"><?= e($b['judul']) ?></h1>
      <div class="rb-book-detail-meta">
        <div class="rb-book-overview">
          <p class="rb-book-written-by">oleh <strong><?= e($b['penulis']) ?></strong></p>
          <div class="rb-book-rating"><span class="rb-book-stars" aria-label="<?= $stars ?> dari 5 bintang"><?= str_repeat('★',$stars) . str_repeat('☆',5-$stars) ?></span> <span><?= e($ratingLabel) ?><?php if ((int)$agg['n']): ?> (<?= (int)$agg['n'] ?> ulasan)<?php endif ?></span></div>
          <div class="rb-book-chips"><span><?= e($b['kategori']) ?></span><?php if ($b['tahun_terbit']): ?><span>Terbit <?= (int)$b['tahun_terbit'] ?></span><?php endif ?><span><?= $b['punya_pdf'] ? 'Koleksi digital' : 'Buku fisik' ?></span></div>
        </div>
        <dl class="rb-book-facts">
          <div><dt><span aria-hidden="true">▤</span> ISBN</dt><dd><?= e($b['isbn'] ?: '—') ?></dd></div>
          <div><dt><span aria-hidden="true">◎</span> Bahasa</dt><dd>—</dd></div>
          <div><dt><span aria-hidden="true">▦</span> Terbit</dt><dd><?= e((string)($b['tahun_terbit'] ?: '—')) ?></dd></div>
          <div><dt><span aria-hidden="true">▧</span> Penerbit</dt><dd><?= e($b['penerbit'] ?: '—') ?></dd></div>
        </dl>
      </div>
      <p class="rb-book-synopsis"><?= nl2br(e($b['deskripsi'] ?: 'Jelajahi bacaan ini bersama komunitas Ruang Baca.')) ?></p>
      <div class="rb-book-detail-actions">
        <?php if (!$user): ?>
          <a class="rb-book-button-primary" href="index.php?page=login">Masuk untuk Meminjam ↗</a>
        <?php elseif (!admin()): ?>
          <?php if ($hasLoan && $b['punya_pdf']): ?>
            <a class="rb-book-button-primary" href="index.php?page=baca&amp;buku=<?= (int)$bookId ?>">Baca Sekarang ↗</a>
          <?php elseif ($hasLoan): ?>
            <span class="rb-book-button-disabled">Buku Sedang Dipinjam</span>
          <?php elseif ((int)$b['tersedia'] > 0): ?>
            <?php startForm('ajukan_pinjam','detail'); ?><input type="hidden" name="buku_id" value="<?= (int)$bookId ?>"><button class="rb-book-button-primary" type="submit">Ajukan Peminjaman ↗</button></form>
          <?php else: ?>
            <span class="rb-book-button-disabled">Stok Sedang Tidak Tersedia</span>
          <?php endif ?>
        <?php endif ?>
        <a class="rb-book-button-outline" href="index.php?page=komunitas&amp;buku=<?= (int)$bookId ?>">Masuk Study Group ↗</a>
      </div>
      <div class="rb-book-extra"><span><?= (int)$b['tersedia'] ?> SALINAN TERSEDIA</span><a href="<?= e(pageAnchor('reviews')) ?>">LIHAT ULASAN PEMBACA ↓</a></div>
    </div>
  </div>
</section>
<script defer src="assets/js/book-detail-v2.js?v=5"></script>

<section class="review-section rb-section" id="reviews"><div class="rb-section-head"><div><span class="micro-label">THE READER'S VOICE</span><h2>Ulasan <em>pembaca.</em></h2></div><p>PERCAKAPAN YANG JUJUR<br>TENTANG HALAMAN YANG DIBACA</p></div><div class="ratings-grid"><div class="ratings-summary"><strong><?= e($agg['avg_rating']??'0.0') ?></strong><div class="gold-stars"><?= str_repeat('★',max(0,min(5,(int)round((float)($agg['avg_rating']??0))))) ?></div><span>BERDASARKAN <?= (int)$agg['n'] ?> ULASAN</span></div><div class="ratings-distribution"><?php for($r=5;$r>=1;$r--): ?><div class="rating-line"><span><?= $r ?> ★</span><div><progress aria-label="Persentase rating <?= $r ?> bintang" value="<?= $distribution[$r] ?>" max="<?= max(1,(int)$agg['n']) ?>"></progress></div><small><?= $distribution[$r] ?></small></div><?php endfor ?></div></div>
<?php if($user && !admin()): ?>
<details class="review-composer"><summary><?= $mine?'Ubah ulasan kamu':'Tulis ulasan dan berikan rating' ?> <span>↗</span></summary>
<?php startForm('social_review_save','detail'); ?><input type="hidden" name="buku_id" value="<?= $bookId ?>"><fieldset class="review-stars"><legend>Beri rating 1–5 bintang</legend><?php for($r=1;$r<=5;$r++): ?><label><input type="radio" name="rating" value="<?= $r ?>" <?= $mine&&(int)$mine['rating']===$r?'checked':'' ?> <?= !$mine&&$r===5?'checked':'' ?>><span aria-label="<?= $r ?> bintang"><?= $r ?>★</span></label><?php endfor ?></fieldset><label>Ulasan kamu<textarea name="isi" rows="4" required maxlength="3000"><?= e($mine['isi']??'') ?></textarea></label><label class="checkbox"><input type="checkbox" name="spoiler" <?= !empty($mine['spoiler'])?'checked':'' ?>> Mengandung spoiler</label><button class="rb-action-primary">Simpan ulasan ↗</button></form>
<?php if($mine): ?><?php startForm('social_review_delete','detail'); ?><input type="hidden" name="buku_id" value="<?= $bookId ?>"><button class="text-link" data-confirm="Hapus ulasan?">Hapus ulasan saya</button></form><?php endif ?></details>
<?php elseif(!$user): ?><p>Ingin ikut memberi ulasan? <a class="underlined" href="index.php?page=login">Masuk ke akun</a>.</p><?php endif ?>
<div class="review-list"><?php foreach($reviews as $r): ?><article class="review-entry"><div class="review-identity"><span class="review-avatar"><?= e(substr($r['nama'],0,1)) ?></span><div><strong><?= e($r['nama']) ?></strong><small><?= e(dateLabel(substr($r['dibuat_pada'],0,10))) ?></small></div></div><div><div class="gold-stars"><?= str_repeat('★',(int)$r['rating']) ?><span><?= (int)$r['rating'] ?> / 5</span></div><?php if($r['spoiler']): ?><details class="spoiler"><summary>Spoiler — klik untuk melihat isi</summary><p><?= nl2br(e($r['isi'])) ?></p></details><?php else: ?><p><?= nl2br(e($r['isi'])) ?></p><?php endif ?>
<?php if($user&&(int)$r['pengguna_id']!==(int)$user['id']): ?><details class="report-reveal"><summary>Laporkan ulasan</summary><?php startForm('social_report','detail'); ?><input type="hidden" name="buku_id" value="<?= $bookId ?>"><input type="hidden" name="jenis" value="review"><input type="hidden" name="id" value="<?= (int)$r['id'] ?>"><input name="alasan" maxlength="400" required placeholder="Alasan laporan"><button class="button">Kirim laporan</button></form></details><?php endif ?></div></article><?php endforeach ?><?php if(!$reviews): ?><p class="empty-message">Jadilah orang pertama yang mengulas buku ini.</p><?php endif ?></div></section>
