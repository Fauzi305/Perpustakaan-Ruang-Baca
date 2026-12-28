<?php


    if (admin()) {

        $members = all(
            "SELECT id,nama,nomor_anggota
             FROM pengguna
             WHERE peran='anggota' AND aktif=1
             ORDER BY nama"
        );

        $copies = all(
            "SELECT e.id,e.kode_inventaris,b.judul
             FROM eksemplar e
             JOIN buku b ON b.id=e.buku_id
             WHERE e.aktif=1
             AND e.kondisi='baik'
             AND NOT EXISTS (
                SELECT 1 FROM peminjaman p
                WHERE p.eksemplar_id=e.id
                AND p.tanggal_kembali IS NULL
             )
             ORDER BY b.judul,e.kode_inventaris"
        );

?>

<details class="panel form-panel"
         <?= isset($_GET['baru']) ? 'open' : '' ?>>

    <summary>+ Catat peminjaman baru</summary>

    <?php startForm('pinjam', 'peminjaman'); ?>

    <div class="form-grid">
        <label>
            Anggota
            <select name="pengguna_id" required>
                <option value="">Pilih anggota</option>

                <?php foreach ($members as $m): ?>
                    <option value="<?= (int)$m['id'] ?>">
                        <?= e($m['nama'].' · '.$m['nomor_anggota']) ?>
                    </option>
                <?php endforeach ?>
            </select>
        </label>

        <label>
            Eksemplar tersedia
            <select name="eksemplar_id" required>
                <option value="">Pilih buku</option>

                <?php foreach ($copies as $c): ?>
                    <option value="<?= (int)$c['id'] ?>">
                        <?= e($c['judul'].' · '.$c['kode_inventaris']) ?>
                    </option>
                <?php endforeach ?>
            </select>
        </label>

        <?php
        input(
            'tanggal_jatuh_tempo',
            'Jatuh tempo',
            date('Y-m-d', strtotime('+7 days')),
            'date'
        );

        input(
            'catatan',
            'Catatan (opsional)',
            '',
            'text',
            false,
            1000
        );
        ?>
    </div>

    <p class="muted">
        Tanggal pinjam: <?= date('d/m/Y') ?>.
        Jatuh tempo awal 7 hari dan dapat diubah.
    </p>

    <button class="primary"
            <?= !$members || !$copies ? 'disabled' : '' ?>>
        Simpan peminjaman
    </button>
    </form>

    <?php if (!$members || !$copies): ?>
        <p class="muted">
            Tambahkan anggota aktif dan eksemplar
            yang tersedia terlebih dahulu.
        </p>
    <?php endif ?>
</details>

<?php } ?>

<div class="section-heading">
    <div>
        <h2>
            <?= admin()
                ? 'Permintaan peminjaman masuk'
                : 'Status pengajuan buku' ?>
        </h2>

        <p class="muted">
            Persetujuan admin diperlukan sebelum buku dipinjam.
        </p>
    </div>
</div>

<?php

$requestSql =
    "SELECT r.*,b.judul,u.nama
     FROM permintaan_peminjaman r
     JOIN buku b ON b.id=r.buku_id
     JOIN pengguna u ON u.id=r.pengguna_id";

$requestArgs = [];

if (!admin()) {
    $requestSql .= " WHERE r.pengguna_id=?";
    $requestArgs[] = $user['id'];
}

$requestRows = all(
    $requestSql .
    " ORDER BY CASE
        WHEN r.status='menunggu' THEN 0
        ELSE 1
      END, r.id DESC LIMIT 100",
    $requestArgs
);

?>

<div class="panel table-wrap">
    <table>
        <thead>
            <tr>
                <th>Buku</th>

                <?php if (admin()): ?>
                    <th>Anggota</th>
                <?php endif ?>

                <th>Diajukan</th>
                <th>Status</th>
                <th>Tindakan</th>
            </tr>
        </thead>

        <tbody>
            <?php foreach ($requestRows as $r): ?>
                <tr>
                    <td>
                        <strong><?= e($r['judul']) ?></strong>
                    </td>

                    <?php if (admin()): ?>
                        <td><?= e($r['nama']) ?></td>
                    <?php endif ?>

                    <td>
                        <?= dateLabel(
                            substr($r['dibuat_pada'], 0, 10)
                        ) ?>
                    </td>

                    <td>
                        <span class="badge <?= 
                            $r['status'] === 'disetujui'
                                ? 'green'
                                : (
                                    $r['status'] === 'menunggu'
                                        ? 'gray'
                                        : 'red'
                                )
                        ?>">
                            <?= e(ucfirst($r['status'])) ?>
                        </span>
                    </td>

                    <td>
                        <?php if (
                            $r['status'] === 'menunggu' &&
                            admin()
                        ): ?>

                            <?php
                            startForm(
                                'proses_permintaan',
                                'peminjaman',
                                $r['id']
                            );
                            ?>

                            <input type="hidden"
                                   name="keputusan"
                                   value="setujui">

                            <button class="primary small">
                                Setujui
                            </button>
                            </form>

                            <?php
                            startForm(
                                'proses_permintaan',
                                'peminjaman',
                                $r['id']
                            );
                            ?>

                            <input type="hidden"
                                   name="keputusan"
                                   value="tolak">

                            <button class="button small"
                                    data-confirm="Tolak permintaan buku ini?">
                                Tolak
                            </button>
                            </form>

                        <?php elseif (
                            $r['status'] === 'menunggu'
                        ): ?>

                            <?php
                            startForm(
                                'batalkan_permintaan',
                                'peminjaman',
                                $r['id']
                            );
                            ?>

                            <button class="button small">
                                Batalkan
                            </button>
                            </form>

                        <?php else: ?>
                            —
                        <?php endif ?>
                    </td>
                </tr>
            <?php endforeach ?>

            <?php if (!$requestRows): ?>
                <tr>
                    <td colspan="<?= admin() ? 5 : 4 ?>"
                        class="empty">
                        Belum ada permintaan buku.
                    </td>
                </tr>
            <?php endif ?>
        </tbody>
    </table>
</div>

<div class="section-heading">
    <div>
        <h2>
            <?= admin()
                ? 'Daftar peminjaman'
                : 'Peminjaman saya' ?>
        </h2>

        <p class="muted">
            <?= admin()
                ? 'Catat pengembalian setelah buku diterima.'
                : 'Peminjaman dan pengembalian dicatat oleh admin perpustakaan.' ?>
        </p>
    </div>
</div>

<?php

$filter = is_string($_GET['status'] ?? null)
    ? $_GET['status']
    : '';

if (
    !in_array(
        $filter,
        ['', 'aktif', 'terlambat', 'selesai'],
        true
    )
) {
    $filter = '';
}

?>

<nav class="tabs" aria-label="Filter peminjaman">
    <?php foreach (
        [
            '' => 'Semua',
            'aktif' => 'Dipinjam',
            'terlambat' => 'Terlambat',
            'selesai' => 'Dikembalikan'
        ] as $key => $text
    ): ?>

        <a class="<?= $key === $filter ? 'selected' : '' ?>"
           href="index.php?page=peminjaman&amp;status=<?= e($key) ?>">
            <?= e($text) ?>
        </a>

    <?php endforeach ?>
</nav>

<?php

$sql =
    'SELECT p.*,u.nama,b.judul,e.kode_inventaris
     FROM peminjaman p
     JOIN pengguna u ON u.id=p.pengguna_id
     JOIN eksemplar e ON e.id=p.eksemplar_id
     JOIN buku b ON b.id=e.buku_id
     WHERE 1=1';

$args = [];

if (!admin()) {
    $sql .= ' AND p.pengguna_id=?';
    $args[] = $user['id'];
}

if ($filter === 'aktif') {
    $sql .= ' AND p.tanggal_kembali IS NULL';
}

if ($filter === 'terlambat') {
    $sql .=
        ' AND p.tanggal_kembali IS NULL
          AND p.tanggal_jatuh_tempo<CURRENT_DATE()';
}

if ($filter === 'selesai') {
    $sql .= ' AND p.tanggal_kembali IS NOT NULL';
}

$loans = all(
    $sql . ' ORDER BY p.id DESC',
    $args
);

echo view('loan-table.php', get_defined_vars(), ['saveData'=>false]);

