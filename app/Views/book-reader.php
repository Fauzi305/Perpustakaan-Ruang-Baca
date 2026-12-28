
<?php
/**
 * RUANG BACA — 3D BOOK READER
 *
 * Dipanggil dari public/index.php.
 *
 * Variabel tersedia:
 * $loan
 * $bookId
 * $pageNumber
 *
 * PDF tetap dilayani melalui file_pdf.php.
 * Progres dan bookmark tetap melalui reader_api.php.
 */

$readerTitle = (string)($loan['judul'] ?? 'Buku Digital');
$readerAuthor = (string)($loan['penulis'] ?? '');
$readerStart = max(1, (int)$pageNumber);
$readerBookId = (int)$bookId;

$readerPdfUrl = 'file_pdf.php?buku=' . $readerBookId;
$readerApiUrl = 'reader_api.php?buku=' . $readerBookId;
$readerExitUrl = 'index.php?page=rak';
?>

<section
    class="rb-reader rb-reader-3d"
    id="rb-reader"

    data-book-id="<?= $readerBookId ?>"

    data-title="<?= e($readerTitle) ?>"

    data-author="<?= e($readerAuthor) ?>"

    data-pdf="<?= e($readerPdfUrl) ?>"

    data-api="<?= e($readerApiUrl) ?>"

    data-start="<?= $readerStart ?>"

    data-csrf="<?= e(csrf_hash()) ?>"

    data-exit="<?= e($readerExitUrl) ?>"

    aria-label="Pembaca buku digital tiga dimensi"
>
    <div
        class="rb-reader-initial-loading"
        role="status"
        aria-live="polite"
    >
        <span>RUANG BACA / READING ROOM</span>

        <h1><?= e($readerTitle) ?></h1>

        <?php if ($readerAuthor !== ''): ?>
            <p><?= e($readerAuthor) ?></p>
        <?php endif; ?>

        <p>Sedang menyiapkan buku 3D…</p>
    </div>
</section>

<!-- PDF.js lokal untuk membaca dan merender PDF -->
<script src="assets/js/pdfjs/pdf.min.js"></script>
