<?php
/** Ruang Baca / Your Reading Space — uses the existing auth and password handler. */
$member = one(
    'SELECT id,nama,email,peran,nomor_anggota,aktif,dibuat_pada FROM pengguna WHERE id=?',
    [(int)$user['id']]
);
$member = $member ?: $user;
$memberName = (string)($member['nama'] ?? 'Anggota');
$memberJoined = !empty($member['dibuat_pada']) ? strtotime((string)$member['dibuat_pada']) : false;
$joinedDate = $memberJoined ? date('d M Y', $memberJoined) : '—';
$shelfUrl = function_exists('admin') && admin() ? 'index.php?page=peminjaman' : 'index.php?page=rak';
$activeCount = (int)(one(
    'SELECT COUNT(*) n FROM peminjaman WHERE pengguna_id=? AND tanggal_kembali IS NULL',
    [(int)$user['id']]
)['n'] ?? 0);
$recentBooks = all(
    "SELECT b.id,b.judul,b.penulis,b.sampul,
        MAX(p.tanggal_pinjam) as last_borrowed,
        MAX(CASE WHEN p.tanggal_kembali IS NULL AND p.tanggal_jatuh_tempo>=CURRENT_DATE() THEN 1 ELSE 0 END) as aktif,
        MAX(COALESCE(pr.halaman,1)) as halaman,
        MAX(CASE WHEN d.buku_id IS NOT NULL THEN 1 ELSE 0 END) as punya_pdf
      FROM peminjaman p
      JOIN eksemplar e ON e.id=p.eksemplar_id
      JOIN buku b ON b.id=e.buku_id
      LEFT JOIN progres_baca pr ON pr.pengguna_id=p.pengguna_id AND pr.buku_id=b.id
      LEFT JOIN buku_digital d ON d.buku_id=b.id
      WHERE p.pengguna_id=?
      GROUP BY b.id,b.judul,b.penulis,b.sampul
      ORDER BY last_borrowed DESC
      LIMIT 4",
    [(int)$user['id']]
);
$initial = function_exists('mb_substr')
    ? mb_strtoupper(mb_substr($memberName, 0, 1, 'UTF-8'), 'UTF-8')
    : strtoupper(substr($memberName, 0, 1));
?>
<section class="rb-account-dashboard" aria-labelledby="rb-account-heading">
  <div class="rb-account-hero">
    <div class="rb-account-hero-image" aria-hidden="true"></div>
    <div class="rb-account-overline"><span>01 — MEMBER DASHBOARD</span><span>SEBUAH PERPUSTAKAAN DIGITAL</span></div>
    <div class="rb-account-hero-title">
      <h1 id="rb-account-heading" class="rb-account-display" data-reflect="Your Reading Space.">
        <span>Your</span><span>Reading <em>Space.</em></span>
      </h1>
    </div>
    <p class="rb-account-intro">Buku-buku,<br>pemikiran, dan cerita<br>untuk menemani<br>perjalanan Anda.<span class="rb-account-intro-line"></span></p>
  </div>

  <div class="rb-account-panels">
    <section class="rb-account-card rb-account-membership" aria-labelledby="rb-membership-title">
      <div class="rb-account-card-head"><span><b>01</b><i></i><span id="rb-membership-title">MEMBERSHIP</span></span><a href="<?= e(pageAnchor('rb-account-security')) ?>">KEAMANAN PROFIL ↗</a></div>
      <div class="rb-account-person">
        <div class="rb-account-avatar" aria-label="Inisial anggota <?= e($memberName) ?>"><?= e($initial) ?></div>
        <div class="rb-account-person-text"><h2><?= e($memberName) ?></h2><p><?= ($member['peran'] ?? '') === 'admin' ? 'Administrator Ruang Baca' : 'Anggota Ruang Baca' ?></p><span><?= e((string)($member['email'] ?? '')) ?></span></div>
      </div>
      <div class="rb-account-facts">
        <div><span>STATUS KEANGGOTAAN</span><strong><?= !empty($member['aktif']) ? 'Aktif' : 'Tidak aktif' ?></strong></div>
        <div><span>TANGGAL BERGABUNG</span><strong><?= e($joinedDate) ?></strong></div>
        <div><span>JUMLAH BUKU DIPINJAM</span><strong><?= $activeCount ?> Buku</strong></div>
      </div>
    </section>

    <section class="rb-account-card rb-account-reading" aria-labelledby="rb-reading-title">
      <div class="rb-account-card-head"><span><b>02</b><i></i><span id="rb-reading-title">READING ACTIVITY</span></span><a href="<?= e($shelfUrl) ?>">LIHAT SEMUA ↗</a></div>
      <?php if ($recentBooks): ?>
        <div class="rb-account-book-grid">
          <?php foreach ($recentBooks as $book):
              $cover = coverId($book);
              $canRead = (bool)$book['aktif'] && (bool)$book['punya_pdf'];
              $bookUrl = $canRead
                  ? 'index.php?page=baca&amp;buku='.(int)$book['id']
                  : 'index.php?page=detail&amp;buku='.(int)$book['id'];
              $pageNum = max(1,(int)$book['halaman']);
          ?>
            <a class="rb-account-book" href="<?= $bookUrl ?>" aria-label="<?= e($book['judul']) ?>, halaman terakhir <?= $pageNum ?>">
              <div class="rb-account-book-cover"><img src="assets/img/sampul/cover-<?= $cover ?>.jpg" loading="lazy" alt="Sampul <?= e($book['judul']) ?>"></div>
              <span class="rb-account-book-title"><?= e($book['judul']) ?></span>
              <div class="rb-account-progress" data-book-page="<?= $pageNum ?>" <?= $canRead ? 'data-pdf-url="file_pdf.php?buku='.(int)$book['id'].'"' : '' ?>>
                <span class="rb-account-progress-track"><span></span></span>
                <small><?= $canRead ? 'Hal. '.$pageNum : ($book['punya_pdf'] ? 'Arsip baca' : 'Buku fisik') ?></small>
              </div>
            </a>
          <?php endforeach ?>
          <a class="rb-account-shelf-link" href="<?= e($shelfUrl) ?>"><span class="rb-account-plus">＋</span><strong>Rak Saya</strong><small>Lihat koleksi<br>pribadi Anda</small></a>
        </div>
      <?php else: ?>
        <div class="rb-account-empty-reading"><p>Setiap bacaan punya awal. Temukan buku pertamamu di Ruang Baca.</p><a href="index.php?page=katalog">JELAJAHI KOLEKSI ↗</a></div>
      <?php endif ?>
    </section>

    <section class="rb-account-card rb-account-security" id="rb-account-security" aria-labelledby="rb-security-title">
      <div class="rb-account-card-head"><span><b>03</b><i></i><span id="rb-security-title">ACCOUNT SECURITY</span></span><span class="rb-account-head-caption">KELOLA KEAMANAN AKUN &nbsp; —</span></div>
      <div class="rb-account-security-content">
        <div class="rb-account-security-visual">
          <div class="rb-account-security-picture" aria-hidden="true"></div>
          <div class="rb-account-security-message"><h2>Ubah Password</h2><p>Pastikan akun Anda tetap aman dengan menggunakan password yang kuat.</p></div>
        </div>
        <div class="rb-account-security-form">
          <?php startForm('password', 'profil'); ?>
          <label for="rb-old-password">Password Saat Ini</label>
          <div class="rb-account-password-field"><input type="password" id="rb-old-password" name="password_lama" required maxlength="72" autocomplete="current-password" placeholder="Masukkan password saat ini"><button type="button" class="rb-account-show-password" aria-label="Tampilkan password saat ini" aria-pressed="false" data-password-toggle="rb-old-password">◉</button></div>
          <label for="rb-new-password">Password Baru</label>
          <div class="rb-account-password-field"><input type="password" id="rb-new-password" name="password_baru" required minlength="8" maxlength="72" autocomplete="new-password" placeholder="Masukkan password baru"><button type="button" class="rb-account-show-password" aria-label="Tampilkan password baru" aria-pressed="false" data-password-toggle="rb-new-password">◉</button></div>
          <label for="rb-confirm-password">Konfirmasi Password Baru</label>
          <div class="rb-account-password-field"><input type="password" id="rb-confirm-password" name="konfirmasi" required minlength="8" maxlength="72" autocomplete="new-password" placeholder="Ulangi password baru"><button type="button" class="rb-account-show-password" aria-label="Tampilkan konfirmasi password" aria-pressed="false" data-password-toggle="rb-confirm-password">◉</button></div>
          <p class="rb-account-validation" role="status" aria-live="polite"></p>
          <button type="submit" class="rb-account-submit rb-account-mobile-submit">Simpan Perubahan ↗</button>
          </form>
        </div>
        <div class="rb-account-security-tips">
          <span>TIPS KEAMANAN</span>
          <ul><li>Gunakan minimal 8 karakter</li><li>Kombinasikan huruf, angka, dan simbol</li><li>Jangan gunakan password yang sama dengan akun lain</li></ul>
          <button type="button" class="rb-account-submit rb-account-desktop-submit" data-submit-password>Simpan Perubahan ↗</button>
        </div>
      </div>
    </section>
  </div>
</section>
<script defer src="assets/js/member-dashboard.js?v=5"></script>
