<?php


    $digitalBooks = all(
        'SELECT b.id,b.judul,b.penulis,d.nama_asli,d.ukuran
         FROM buku b
         LEFT JOIN buku_digital d ON d.buku_id=b.id
         ORDER BY b.judul'
    );

?>

<section class="panel digital-admin">
    <div class="eyebrow">PERPUSTAKAAN DIGITAL</div>

    <h2>Kelola file buku PDF</h2>

    <p class="muted">
        Unggah hanya buku yang punya izin distribusi digital.
        Maksimal 15 MB per buku.
        PDF hanya dapat dibuka anggota dengan pinjaman aktif.
    </p>

    <form method="post"
          enctype="multipart/form-data"
          action="index.php?page=digital"
          class="digital-upload">

        <input type="hidden"
               name="action"
               value="upload_pdf">

        <input type="hidden"
               name="csrf"
               value="<?= e(csrf_hash()) ?>">

        <label>
            Pilih judul buku
            <select name="buku_id" required>
                <option value="">Pilih buku...</option>

                <?php foreach ($digitalBooks as $b): ?>
                    <option value="<?= (int)$b['id'] ?>">
                        <?= e($b['judul']) ?>
                    </option>
                <?php endforeach ?>
            </select>
        </label>

        <label>
            File PDF (maks. 15 MB)
            <input type="file"
                   name="pdf"
                   accept=".pdf,application/pdf"
                   required>
        </label>

        <button class="primary">
            Upload PDF ↗
        </button>
    </form>
</section>

<div class="section-heading">
    <h2>Status koleksi digital</h2>
</div>

<div class="panel table-wrap">
    <table>
        <thead>
            <tr>
                <th>Judul</th>
                <th>Penulis</th>
                <th>PDF</th>
            </tr>
        </thead>

        <tbody>
            <?php foreach ($digitalBooks as $b): ?>
                <tr>
                    <td><?= e($b['judul']) ?></td>
                    <td><?= e($b['penulis']) ?></td>
                    <td>
                        <?= $b['nama_asli']
                            ? 'Tersedia · '.e($b['nama_asli'])
                            : 'Belum diupload' ?>
                    </td>
                </tr>
            <?php endforeach ?>
        </tbody>
    </table>
</div>

<?php

