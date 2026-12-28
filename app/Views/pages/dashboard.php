<?php


    $stats = [
        [
            'Judul buku',
            one('SELECT COUNT(*) n FROM buku')['n'],
            'buku'
        ],
        [
            'Anggota aktif',
            one(
                "SELECT COUNT(*) n FROM pengguna
                 WHERE peran='anggota' AND aktif=1"
            )['n'],
            'anggota'
        ],
        [
            'Sedang dipinjam',
            one(
                'SELECT COUNT(*) n FROM peminjaman
                 WHERE tanggal_kembali IS NULL'
            )['n'],
            'peminjaman'
        ],
        [
            'Terlambat',
            one(
                'SELECT COUNT(*) n FROM peminjaman
                 WHERE tanggal_kembali IS NULL
                 AND tanggal_jatuh_tempo<CURRENT_DATE()'
            )['n'],
            'peminjaman'
        ]
    ];

?>

<section class="welcome">
    <div class="eyebrow">RINGKASAN PERPUSTAKAAN</div>

    <h2>
        Selamat datang, <?= e($user['nama']) ?>.
    </h2>

    <p class="muted">
        Kelola koleksi dan aktivitas peminjaman
        dalam satu tempat.
    </p>
</section>

<div class="stats">
    <?php foreach ($stats as $s): ?>
        <a class="stat panel"
           href="index.php?page=<?= $s[2] ?>">

            <span><?= e($s[0]) ?></span>

            <strong data-count="<?= (int)$s[1] ?>">
                <?= (int)$s[1] ?>
            </strong>

            <small>Lihat data ↗</small>
        </a>
    <?php endforeach ?>
</div>

<div class="section-heading">
    <h2>Peminjaman terbaru</h2>

    <a class="text-link" href="index.php?page=peminjaman">
        Lihat semua →
    </a>
</div>

<?php

$loans = all(
    'SELECT p.*,u.nama,b.judul,e.kode_inventaris
     FROM peminjaman p
     JOIN pengguna u ON u.id=p.pengguna_id
     JOIN eksemplar e ON e.id=p.eksemplar_id
     JOIN buku b ON b.id=e.buku_id
     ORDER BY p.id DESC LIMIT 6'
);

echo view('loan-table.php', get_defined_vars(), ['saveData'=>false]);

?>

<section class="panel tip">
    <strong>Mulai dari koleksi</strong>

    <p>
        Tambahkan judul di Kelola Buku, lalu daftarkan
        salinan fisiknya di Eksemplar agar buku bisa dipinjam.
    </p>
</section>

<?php

