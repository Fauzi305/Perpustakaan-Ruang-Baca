<?php
namespace App\Services;
use DomainException;
use RuntimeException;
use App\Exceptions\ConstraintViolation;
use Throwable;
use finfo;
use App\Exceptions\RedirectFlow;
/** Migrated business operations. Transactions and queries use CodeIgniter. */
class LoanService {
    public function ajukan_pinjam(?array $user, string $page): void {
        $action='ajukan_pinjam';
        $db=new \App\Models\LibraryRepository();

        if (admin()) throw new DomainException('Admin tidak perlu mengajukan pinjaman.');
        $bookId = idInput('buku_id');
        $db->begin();
        $member = one("SELECT id FROM pengguna WHERE id=? AND peran='anggota' AND aktif=1 FOR UPDATE", [$user['id']]);
        if (!$member) throw new DomainException('Akun anggota tidak aktif.');
        if (!one('SELECT id FROM buku WHERE id=?', [$bookId])) throw new DomainException('Buku tidak ditemukan.');
        if (one("SELECT id FROM permintaan_peminjaman WHERE pengguna_id=? AND buku_id=? AND status='menunggu'", [$user['id'], $bookId])) throw new DomainException('Permintaan buku ini sudah menunggu persetujuan.');
        if (one('SELECT p.id FROM peminjaman p JOIN eksemplar e ON e.id=p.eksemplar_id WHERE p.pengguna_id=? AND e.buku_id=? AND p.tanggal_kembali IS NULL', [$user['id'], $bookId])) throw new DomainException('Buku ini sedang kamu pinjam.');
        $total = one("SELECT ((SELECT COUNT(*) FROM peminjaman WHERE pengguna_id=? AND tanggal_kembali IS NULL) + (SELECT COUNT(*) FROM permintaan_peminjaman WHERE pengguna_id=? AND status='menunggu')) n", [$user['id'], $user['id']]);
        if ((int)$total['n'] >= 3) throw new DomainException('Maksimal 3 buku dipinjam atau diajukan sekaligus.');
        $available = one("SELECT e.id FROM eksemplar e WHERE e.buku_id=? AND e.aktif=1 AND e.kondisi='baik' AND NOT EXISTS(SELECT 1 FROM peminjaman p WHERE p.eksemplar_id=e.id AND p.tanggal_kembali IS NULL) LIMIT 1", [$bookId]);
        if (!$available) throw new DomainException('Stok buku sedang tidak tersedia.');
        query("INSERT INTO permintaan_peminjaman(pengguna_id,buku_id,status) VALUES(?,?,'menunggu')", [$user['id'], $bookId]);
        $db->commit(); flash('Permintaan dikirim. Tunggu persetujuan admin.'); go('peminjaman');
    
    }
    public function batalkan_permintaan(?array $user, string $page): void {
        $action='batalkan_permintaan';
        $db=new \App\Models\LibraryRepository();

        if (admin()) throw new DomainException('Hanya anggota yang dapat membatalkan permintaannya.');
        $stmt = query("UPDATE permintaan_peminjaman SET status='dibatalkan', diproses_pada=NOW() WHERE id=? AND pengguna_id=? AND status='menunggu'", [idInput('id'), $user['id']]);
        if (!$stmt->rowCount()) throw new DomainException('Permintaan tidak dapat dibatalkan.');
        flash('Permintaan dibatalkan.'); go('peminjaman');
    
    }
    public function proses_permintaan(?array $user, string $page): void {
        $action='proses_permintaan';
        $db=new \App\Models\LibraryRepository();

            $requestId = idInput('id'); $decision = field('keputusan', 10);
            if (!in_array($decision, ['setujui','tolak'], true)) throw new DomainException('Keputusan tidak valid.');
            $db->begin();
            $r = one("SELECT * FROM permintaan_peminjaman WHERE id=? FOR UPDATE", [$requestId]);
            if (!$r || $r['status'] !== 'menunggu') throw new DomainException('Permintaan sudah diproses.');
            if ($decision === 'setujui') {
                $member = one("SELECT id FROM pengguna WHERE id=? AND peran='anggota' AND aktif=1 FOR UPDATE", [$r['pengguna_id']]);
                if (!$member) throw new DomainException('Anggota tidak lagi aktif.');
                if ((int)one('SELECT COUNT(*) n FROM peminjaman WHERE pengguna_id=? AND tanggal_kembali IS NULL', [$r['pengguna_id']])['n'] >= 3) throw new DomainException('Anggota sudah mencapai batas 3 pinjaman aktif.');
                if (one('SELECT p.id FROM peminjaman p JOIN eksemplar e ON e.id=p.eksemplar_id WHERE p.pengguna_id=? AND e.buku_id=? AND p.tanggal_kembali IS NULL', [$r['pengguna_id'],$r['buku_id']])) throw new DomainException('Anggota sudah meminjam judul ini.');
                $copies = all("SELECT id FROM eksemplar WHERE buku_id=? AND aktif=1 AND kondisi='baik' ORDER BY id FOR UPDATE", [$r['buku_id']]);
                $chosen = null;
                foreach ($copies as $copy) {
                    if (!one('SELECT id FROM peminjaman WHERE eksemplar_id=? AND tanggal_kembali IS NULL', [$copy['id']])) { $chosen = $copy['id']; break; }
                }
                if (!$chosen) throw new DomainException('Semua eksemplar sedang dipinjam. Tolak permintaan atau tunggu pengembalian.');
                query('INSERT INTO peminjaman(pengguna_id,eksemplar_id,tanggal_pinjam,tanggal_jatuh_tempo,catatan) VALUES(?,?,CURRENT_DATE(),DATE_ADD(CURRENT_DATE(), INTERVAL 7 DAY),?)', [$r['pengguna_id'], $chosen, 'Dari permintaan katalog #'.$requestId]);
                $loanId = (int)$db->insertId();
                query("UPDATE permintaan_peminjaman SET status='disetujui',peminjaman_id=?,diproses_pada=NOW() WHERE id=?", [$loanId, $requestId]);
                $message = 'Permintaan disetujui. Pinjaman aktif selama 7 hari.';
            } else {
                query("UPDATE permintaan_peminjaman SET status='ditolak',diproses_pada=NOW() WHERE id=?", [$requestId]);
                $message = 'Permintaan ditolak.';
            }
            $db->commit(); flash($message); go('peminjaman');
    }
    public function pinjam(?array $user, string $page): void {
        $action='pinjam';
        $db=new \App\Models\LibraryRepository();

            $member = idInput('pengguna_id'); $copy = idInput('eksemplar_id');
            $due = dateInput('tanggal_jatuh_tempo'); $today = date('Y-m-d');
            if ($due < $today) throw new DomainException('Jatuh tempo tidak boleh sebelum hari ini.');
            $db->begin();
            $m = one("SELECT id FROM pengguna WHERE id=? AND peran='anggota' AND aktif=1 FOR UPDATE",[$member]);
            if (!$m) throw new DomainException('Anggota tidak aktif atau tidak ditemukan.');
            $total = one("SELECT ((SELECT COUNT(*) FROM peminjaman WHERE pengguna_id=? AND tanggal_kembali IS NULL) + (SELECT COUNT(*) FROM permintaan_peminjaman WHERE pengguna_id=? AND status='menunggu')) n", [$member,$member]);
            if ((int)$total['n'] >= 3) throw new DomainException('Maksimal 3 pinjaman atau permintaan sekaligus. Proses permintaan yang menunggu terlebih dahulu.');
            $c = one("SELECT id FROM eksemplar WHERE id=? AND kondisi='baik' AND aktif=1 FOR UPDATE",[$copy]);
            if (!$c || one('SELECT id FROM peminjaman WHERE eksemplar_id=? AND tanggal_kembali IS NULL',[$copy])) throw new DomainException('Eksemplar sudah dipinjam atau tidak tersedia.');
            if (one('SELECT p.id FROM peminjaman p JOIN eksemplar e ON e.id=p.eksemplar_id WHERE p.pengguna_id=? AND e.buku_id=(SELECT buku_id FROM eksemplar WHERE id=?) AND p.tanggal_kembali IS NULL', [$member,$copy])) throw new DomainException('Anggota sudah meminjam judul ini.');
query('INSERT INTO peminjaman(pengguna_id,eksemplar_id,tanggal_pinjam,tanggal_jatuh_tempo,catatan) VALUES(?,?,?,?,?)',[$member,$copy,$today,$due,field('catatan',1000,false)]);
            $db->commit(); flash('Peminjaman berhasil dicatat.'); go('peminjaman');
    }
    public function kembali(?array $user, string $page): void {
        $action='kembali';
        $db=new \App\Models\LibraryRepository();

            $id = idInput('id');
            $stmt = query('UPDATE peminjaman SET tanggal_kembali=? WHERE id=? AND tanggal_kembali IS NULL AND tanggal_pinjam<=?', [date('Y-m-d'),$id,date('Y-m-d')]);
            if (!$stmt->rowCount()) throw new DomainException('Peminjaman sudah dikembalikan atau tidak valid.');
            flash('Pengembalian berhasil dicatat.'); go('peminjaman');
    }
}
