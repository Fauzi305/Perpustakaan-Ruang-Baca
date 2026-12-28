<?php


    // =====================================
    // RUANG BACA — 3D BOOK READER
    // =====================================

    // Hanya anggota yang dapat membaca.
    if (!$user || admin()) {
        service('response')->setStatusCode(403);
        exit('Halaman ini khusus anggota.');
    }

    // Validasi ID buku.
    $bookId = filter_var(
        $_GET['buku'] ?? null,
        FILTER_VALIDATE_INT,
        ['options' => ['min_range' => 1]]
    );

    // Pastikan pinjaman aktif dan PDF tersedia.
    $loan = $bookId ? one(
        "SELECT b.judul,
                b.penulis,
                p.tanggal_jatuh_tempo
         FROM peminjaman p
         JOIN eksemplar e
           ON e.id = p.eksemplar_id
         JOIN buku b
           ON b.id = e.buku_id
         JOIN buku_digital d
           ON d.buku_id = b.id
         WHERE p.pengguna_id = ?
           AND b.id = ?
           AND p.tanggal_kembali IS NULL
           AND p.tanggal_jatuh_tempo >= CURRENT_DATE()
         LIMIT 1",
        [
            (int)$user['id'],
            (int)$bookId
        ]
    ) : null;

    if (!$loan) {

        service('response')->setStatusCode(403);

        echo '<div class="panel">
            Tidak ada akses baca aktif untuk buku ini.
            <a href="index.php?page=peminjaman">
                Lihat peminjaman saya
            </a>
        </div>';

    } else {

        // Ambil posisi terakhir dari MySQL.
        $progress = one(
            'SELECT halaman
             FROM progres_baca
             WHERE pengguna_id = ?
               AND buku_id = ?',
            [
                (int)$user['id'],
                (int)$bookId
            ]
        );

        $pageNumber = max(
            1,
            (int)($progress['halaman'] ?? 1)
        );

        // CSS khusus 3D reader.
        ?>
        <link
            rel="stylesheet"
            href="assets/css/book-reader-3d.css?v=5"
        >
        <?php

        // HTML reader menggunakan view yang sudah ada.
        echo view('book-reader.php', get_defined_vars(), ['saveData'=>false]);

        // Three.js module.
        ?>
        <script
            type="module"
            src="assets/js/book-reader-3d.js?v=9"
        ></script>
        <?php
    }

