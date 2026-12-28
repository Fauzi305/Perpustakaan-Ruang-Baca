<?php


?>

<section class="login-card panel">
    <div class="eyebrow">SELAMAT DATANG KEMBALI</div>

    <h2>Ruang untuk<br>cerita berikutnya.</h2>

    <p class="muted">
        Masuk untuk mengakses perpustakaanmu.
    </p>

    <?php
    startForm('login', 'login');
    input('email', 'Email', '', 'email', true, 191);
    input('password', 'Password', '', 'password', true, 72);
    ?>

    <button class="primary wide">
        Masuk ke akun <span>→</span>
    </button>
    </form>

    <p class="muted">
        Belum punya akun?
        <a class="text-link" href="index.php?page=daftar">
            Daftar sebagai pembaca →
        </a>
    </p>

    <a class="text-link" href="index.php?page=katalog">
        ← Lihat katalog tanpa masuk
    </a>
</section>

<?php

