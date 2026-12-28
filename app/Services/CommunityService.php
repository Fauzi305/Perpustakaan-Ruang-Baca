<?php
namespace App\Services;
use DomainException;
use RuntimeException;
use App\Exceptions\ConstraintViolation;
use Throwable;
use finfo;
use App\Exceptions\RedirectFlow;
/** Migrated business operations. Transactions and queries use CodeIgniter. */
class CommunityService {
    public function social_join(?array $user, string $page): void {
        $action='social_join';
        $db=new \App\Models\LibraryRepository();

$uid=(int)$user['id'];
$bookId=idInput('buku_id'); socialBook($bookId);

        query('INSERT IGNORE INTO study_members(buku_id,pengguna_id) VALUES(?,?)',[$bookId,$uid]);
        flash('Kamu sudah bergabung ke study group.'); socialGo($bookId);

    }
    public function social_leave(?array $user, string $page): void {
        $action='social_leave';
        $db=new \App\Models\LibraryRepository();

$uid=(int)$user['id'];
$bookId=idInput('buku_id'); socialBook($bookId);

        query('DELETE FROM study_members WHERE buku_id=? AND pengguna_id=?',[$bookId,$uid]);
        flash('Kamu telah keluar dari study group.'); socialGo($bookId);

    }
    public function social_thread_new(?array $user, string $page): void {
        $action='social_thread_new';
        $db=new \App\Models\LibraryRepository();

$uid=(int)$user['id'];
$bookId=idInput('buku_id'); socialBook($bookId);

        socialNeedsMember($bookId,$uid);
        query('INSERT INTO study_threads(buku_id,pengguna_id,judul,bab,isi,spoiler) VALUES(?,?,?,?,?,?)',[
            $bookId,$uid,socialText('judul',140),socialText('bab',80,false),socialText('isi',5000),isset((service('request')->getPost())['spoiler'])?1:0
        ]);
        flash('Diskusi baru berhasil diterbitkan.'); socialGo($bookId);

    }
    public function social_reply_new(?array $user, string $page): void {
        $action='social_reply_new';
        $db=new \App\Models\LibraryRepository();

$uid=(int)$user['id'];
$bookId=idInput('buku_id'); socialBook($bookId);

        socialNeedsMember($bookId,$uid);
        $tid=idInput('thread_id');
        if (!one('SELECT id FROM study_threads WHERE id=? AND buku_id=? AND is_deleted=0 AND is_hidden=0',[$tid,$bookId])) throw new DomainException('Diskusi tidak ditemukan.');
        query('INSERT INTO study_replies(thread_id,pengguna_id,isi,spoiler) VALUES(?,?,?,?)',[$tid,$uid,socialText('isi',5000),isset((service('request')->getPost())['spoiler'])?1:0]);
        flash('Balasan diterbitkan.'); socialGo($bookId);

    }
    public function social_thread_edit(?array $user, string $page): void {
        $action='social_thread_edit';
        $db=new \App\Models\LibraryRepository();

$uid=(int)$user['id'];
$bookId=idInput('buku_id'); socialBook($bookId);

        $tid=idInput('id');
        $st=query('UPDATE study_threads SET judul=?,bab=?,isi=?,spoiler=? WHERE id=? AND buku_id=? AND pengguna_id=? AND is_deleted=0',[
            socialText('judul',140),socialText('bab',80,false),socialText('isi',5000),isset((service('request')->getPost())['spoiler'])?1:0,$tid,$bookId,$uid
        ]);
        if (!$st->rowCount() && !one('SELECT 1 FROM study_threads WHERE id=? AND pengguna_id=? AND buku_id=? AND is_deleted=0',[$tid,$uid,$bookId])) throw new DomainException('Bukan diskusi milikmu.');
        flash('Diskusi diperbarui.'); socialGo($bookId);

    }
    public function social_reply_edit(?array $user, string $page): void {
        $action='social_reply_edit';
        $db=new \App\Models\LibraryRepository();

$uid=(int)$user['id'];
$bookId=idInput('buku_id'); socialBook($bookId);

        $id=idInput('id');
        $r=one('SELECT r.id FROM study_replies r JOIN study_threads t ON t.id=r.thread_id WHERE r.id=? AND t.buku_id=? AND r.pengguna_id=? AND r.is_deleted=0',[$id,$bookId,$uid]);
        if (!$r) throw new DomainException('Bukan balasan milikmu.');
        query('UPDATE study_replies SET isi=?,spoiler=? WHERE id=?', [socialText('isi',5000),isset((service('request')->getPost())['spoiler'])?1:0,$id]);
        flash('Balasan diperbarui.'); socialGo($bookId);

    }
    public function social_thread_delete(?array $user, string $page): void {
        $action='social_thread_delete';
        $db=new \App\Models\LibraryRepository();

$uid=(int)$user['id'];
$bookId=idInput('buku_id'); socialBook($bookId);

        $kind=$action==='social_thread_delete'?'thread':'reply';$id=idInput('id');
        $target=socialResolveTarget($kind,$id);
        if (!$target || (int)$target['buku_id']!==$bookId || (int)$target['pengguna_id']!==$uid) throw new DomainException('Konten tidak ditemukan atau bukan milikmu.');
        query('UPDATE '.($kind==='thread'?'study_threads':'study_replies').' SET is_deleted=1 WHERE id=?',[$id]);
        flash('Konten dihapus.'); socialGo($bookId);

    }
    public function social_reply_delete(?array $user, string $page): void {
        $action='social_reply_delete';
        $db=new \App\Models\LibraryRepository();

$uid=(int)$user['id'];
$bookId=idInput('buku_id'); socialBook($bookId);

        $kind=$action==='social_thread_delete'?'thread':'reply';$id=idInput('id');
        $target=socialResolveTarget($kind,$id);
        if (!$target || (int)$target['buku_id']!==$bookId || (int)$target['pengguna_id']!==$uid) throw new DomainException('Konten tidak ditemukan atau bukan milikmu.');
        query('UPDATE '.($kind==='thread'?'study_threads':'study_replies').' SET is_deleted=1 WHERE id=?',[$id]);
        flash('Konten dihapus.'); socialGo($bookId);

    }
    public function social_review_save(?array $user, string $page): void {
        $action='social_review_save';
        $db=new \App\Models\LibraryRepository();

$uid=(int)$user['id'];
$bookId=idInput('buku_id'); socialBook($bookId);

        $rating=filter_var((service('request')->getPost())['rating'] ?? null,FILTER_VALIDATE_INT);
        if ($rating===false || $rating<1 || $rating>5) throw new DomainException('Rating harus 1 sampai 5 bintang.');
        query('INSERT INTO book_reviews(buku_id,pengguna_id,rating,isi,spoiler) VALUES(?,?,?,?,?) ON DUPLICATE KEY UPDATE rating=VALUES(rating),isi=VALUES(isi),spoiler=VALUES(spoiler)',[
            $bookId,$uid,$rating,socialText('isi',3000),isset((service('request')->getPost())['spoiler'])?1:0
        ]);
        flash('Ulasan berhasil disimpan.'); socialGo($bookId,'detail');

    }
    public function social_review_delete(?array $user, string $page): void {
        $action='social_review_delete';
        $db=new \App\Models\LibraryRepository();

$uid=(int)$user['id'];
$bookId=idInput('buku_id'); socialBook($bookId);

        $st=query('DELETE FROM book_reviews WHERE buku_id=? AND pengguna_id=?',[$bookId,$uid]);
        if (!$st->rowCount()) throw new DomainException('Ulasan tidak ditemukan.');
        flash('Ulasan dihapus.'); socialGo($bookId,'detail');

    }
    public function social_report(?array $user, string $page): void {
        $action='social_report';
        $db=new \App\Models\LibraryRepository();

$uid=(int)$user['id'];
$bookId=idInput('buku_id'); socialBook($bookId);

        $type=socialText('jenis',10);$id=idInput('id');
        $target=socialResolveTarget($type,$id);
        if (!$target || (int)$target['buku_id']!==$bookId || (int)$target['pengguna_id']===$uid) throw new DomainException('Laporan tidak valid.');
        query('INSERT INTO content_reports(pengguna_id,jenis,konten_id,alasan) VALUES(?,?,?,?) ON DUPLICATE KEY UPDATE alasan=VALUES(alasan),status="terbuka",selesai_pada=NULL',[$uid,$type,$id,socialText('alasan',400)]);
        flash('Laporan diterima untuk moderasi.'); socialGo($bookId,$type==='review'?'detail':'komunitas');

    }
    public function social_moderate(?array $user, string $page): void {
        $action='social_moderate';
        $db=new \App\Models\LibraryRepository();

$uid=(int)$user['id'];
$bookId=idInput('buku_id'); socialBook($bookId);

        if ($user['peran']!=='admin') throw new DomainException('Hanya admin yang boleh memoderasi.');
        $type=socialText('jenis',10);$id=idInput('id');$decision=socialText('keputusan',10);
        $target=socialResolveTarget($type,$id);
        if (!$target || (int)$target['buku_id']!==$bookId || !in_array($decision,['hide','show'],true)) throw new DomainException('Permintaan moderasi tidak valid.');
        $table=['thread'=>'study_threads','reply'=>'study_replies','review'=>'book_reviews'][$type];
        query('UPDATE '.$table.' SET is_hidden=? WHERE id=?',[$decision==='hide'?1:0,$id]);
        flash('Status moderasi diperbarui.'); socialGo($bookId,$type==='review'?'detail':'komunitas');

    }
    public function social_report_resolve(?array $user, string $page): void {
        $action='social_report_resolve';
        $db=new \App\Models\LibraryRepository();

$uid=(int)$user['id'];
$bookId=idInput('buku_id'); socialBook($bookId);

        if ($user['peran']!=='admin') throw new DomainException('Khusus admin.');
        query("UPDATE content_reports SET status='selesai',selesai_pada=NOW() WHERE id=?",[idInput('id')]);
        flash('Laporan ditutup.'); go('moderasi');
    }
}
