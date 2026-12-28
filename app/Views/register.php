<?php
$old = $_SESSION['register_old'] ?? [];
unset($_SESSION['register_old']);
?>
<section class="login-card panel">
    <div class="eyebrow">MULAI CERITA BARUMU</div>
    <h2>Jadi bagian dari<br>Ruang Baca.</h2>
    <p class="muted">Buat akun pembaca untuk melihat riwayat peminjamanmu. Nomor anggota dibuat otomatis.</p>
    <?php startForm('register', 'daftar'); ?>
        <label>Nama lengkap
            <input type="text" name="nama" value="<?= e($old['nama'] ?? '') ?>" maxlength="100" autocomplete="name" required>
        </label>
        <label>Email
            <input type="email" name="email" value="<?= e($old['email'] ?? '') ?>" maxlength="191" autocomplete="email" required>
        </label>
        <label>Password (minimal 8 karakter)
            <input type="password" name="password" minlength="8" maxlength="72" autocomplete="new-password" required>
        </label>
        <label>Ulangi password
            <input type="password" name="konfirmasi" minlength="8" maxlength="72" autocomplete="new-password" required>
        </label>
        <button class="primary wide">Buat akun pembaca <span>→</span></button>
    </form>
    <p class="muted">Peminjaman dan pengembalian buku tetap dicatat oleh admin.</p>
    <a class="text-link" href="index.php?page=login">Sudah punya akun? Masuk</a>
</section>
