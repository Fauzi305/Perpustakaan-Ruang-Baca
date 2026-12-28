<?php
namespace App\Services;
use DomainException;
use RuntimeException;
use App\Exceptions\ConstraintViolation;
use Throwable;
use finfo;
use App\Exceptions\RedirectFlow;
/** Migrated business operations. Transactions and queries use CodeIgniter. */
class DocumentService {
    public function upload_pdf(?array $user, string $page): void {
        $action='upload_pdf';
        $db=new \App\Models\LibraryRepository();

        if (!admin()) throw new DomainException('Khusus admin.');
        $bookId = idInput('buku_id');
        if (!one('SELECT id FROM buku WHERE id=?', [$bookId])) throw new DomainException('Buku tidak ditemukan.');
        $file = $_FILES['pdf'] ?? null;
        if (!is_array($file) || ($file['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_OK) throw new DomainException('Upload gagal. Pilih PDF maksimal 15 MB dan periksa pengaturan upload PHP.');
        if (!is_uploaded_file($file['tmp_name']) || ($file['size'] ?? 0) < 8 || $file['size'] > 15 * 1024 * 1024) throw new DomainException('Ukuran PDF harus maksimal 15 MB.');
        $handle=fopen($file['tmp_name'],'rb'); $magic=$handle ? fread($handle,5) : ''; if ($handle) fclose($handle);
        $mime=(new finfo(FILEINFO_MIME_TYPE))->file($file['tmp_name']);
        if ($magic !== '%PDF-' || $mime !== 'application/pdf') throw new DomainException('File harus berupa PDF yang valid.');
        $store=WRITEPATH . 'uploads/pdf';
        if (!is_dir($store) && !mkdir($store,0700,true) && !is_dir($store)) throw new RuntimeException('Folder penyimpanan gagal dibuat.');
        $name=bin2hex(random_bytes(20)).'.pdf';
        if (!move_uploaded_file($file['tmp_name'],$store.'/'.$name)) throw new RuntimeException('PDF gagal disimpan.');
        try {
            $previous=one('SELECT nama_file FROM buku_digital WHERE buku_id=?', [$bookId]);
            query('INSERT INTO buku_digital(buku_id,nama_file,nama_asli,ukuran) VALUES(?,?,?,?) ON DUPLICATE KEY UPDATE nama_file=VALUES(nama_file),nama_asli=VALUES(nama_asli),ukuran=VALUES(ukuran),diunggah_pada=CURRENT_TIMESTAMP', [$bookId,$name,substr(basename((string)$file['name']),0,255),$file['size']]);
            if ($previous && preg_match('/^[a-f0-9]{40}\.pdf$/D',$previous['nama_file'])) @unlink($store.'/'.$previous['nama_file']);
        } catch (Throwable $error) { @unlink($store.'/'.$name); throw $error; }
        flash('PDF berhasil diunggah. Anggota dengan pinjaman aktif dapat membacanya.'); go('digital');
    
    }
    public function simpan_progres(?array $user, string $page): void {
        $action='simpan_progres';
        $db=new \App\Models\LibraryRepository();

        if (admin()) throw new DomainException('Hanya anggota yang dapat menyimpan progres.');
        $bookId = idInput('buku_id');
        $pageNumber = filter_var((service('request')->getPost())['halaman'] ?? null, FILTER_VALIDATE_INT, ['options'=>['min_range'=>1,'max_range'=>100000]]);
        if (!$pageNumber) throw new DomainException('Nomor halaman tidak valid.');
        $allowed = one("SELECT p.id FROM peminjaman p JOIN eksemplar e ON e.id=p.eksemplar_id JOIN buku_digital d ON d.buku_id=e.buku_id WHERE p.pengguna_id=? AND e.buku_id=? AND p.tanggal_kembali IS NULL AND p.tanggal_jatuh_tempo >= CURRENT_DATE() LIMIT 1", [$user['id'],$bookId]);
        if (!$allowed) throw new DomainException('Akses membaca tidak tersedia atau telah berakhir.');
        query('INSERT INTO progres_baca(pengguna_id,buku_id,halaman) VALUES(?,?,?) ON DUPLICATE KEY UPDATE halaman=VALUES(halaman)', [$user['id'],$bookId,$pageNumber]);
        flash('Progres membaca tersimpan.'); throw new RedirectFlow('index.php?page=baca&buku=' . $bookId);
    
    }
}
