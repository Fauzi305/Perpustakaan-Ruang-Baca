<?php
namespace App\Services;
use DomainException;
use RuntimeException;
use App\Exceptions\ConstraintViolation;
use Throwable;
use finfo;
use App\Exceptions\RedirectFlow;
/** Migrated business operations. Transactions and queries use CodeIgniter. */
class CatalogService {
    public function kategori_save(?array $user, string $page): void {
        $action='kategori_save';
        $db=new \App\Models\LibraryRepository();

            $name = field('nama', 100); $desc = field('deskripsi', 2000, false);
            if (!empty((service('request')->getPost())['id'])) query('UPDATE kategori SET nama=?, deskripsi=? WHERE id=?', [$name, $desc, idInput('id')]);
            else query('INSERT INTO kategori(nama,deskripsi) VALUES(?,?)', [$name, $desc]);
            flash('Data berhasil disimpan.');
    }
    public function buku_save(?array $user, string $page): void {
        $action='buku_save';
        $db=new \App\Models\LibraryRepository();

            $year = field('tahun_terbit', 4, false);
            if ($year !== '' && (!ctype_digit($year) || (int)$year < 1000 || (int)$year > (int)date('Y') + 1)) throw new DomainException('Tahun terbit tidak valid.');
            $cover=field('sampul',50,false);
            if($cover!=='' && !preg_match('/^cover-(0[1-9]|1[0-6])\.jpg$/D',$cover)) throw new DomainException('Sampul harus dipilih dari aset editorial yang tersedia.');
            $values = [idInput('kategori_id'), field('judul', 255), field('penulis', 150), field('penerbit', 150, false), $year === '' ? null : (int)$year, field('isbn', 17, false) ?: null, field('deskripsi', 5000, false), $cover?:null];
            if (!empty((service('request')->getPost())['id'])) { $values[] = idInput('id'); query('UPDATE buku SET kategori_id=?,judul=?,penulis=?,penerbit=?,tahun_terbit=?,isbn=?,deskripsi=?,sampul=? WHERE id=?', $values); }
            else query('INSERT INTO buku(kategori_id,judul,penulis,penerbit,tahun_terbit,isbn,deskripsi,sampul) VALUES(?,?,?,?,?,?,?,?)', $values);
            flash('Data berhasil disimpan.');
    }
    public function eksemplar_save(?array $user, string $page): void {
        $action='eksemplar_save';
        $db=new \App\Models\LibraryRepository();

            $condition = field('kondisi', 10);
            if (!in_array($condition, ['baik','rusak','hilang'], true)) throw new DomainException('Kondisi tidak valid.');
            $book = idInput('buku_id'); $code = field('kode_inventaris', 40); $rack = field('lokasi_rak', 50, false); $active = isset((service('request')->getPost())['aktif']) ? 1 : 0;
            if (!empty((service('request')->getPost())['id'])) {
                $id = idInput('id'); $db->begin();
                $copy = one('SELECT * FROM eksemplar WHERE id=? FOR UPDATE', [$id]);
                if (!$copy) throw new DomainException('Eksemplar tidak ditemukan.');
                if (one('SELECT id FROM peminjaman WHERE eksemplar_id=? AND tanggal_kembali IS NULL', [$id])) throw new DomainException('Kembalikan buku terlebih dahulu sebelum mengubah eksemplar.');
                if ($book !== (int)$copy['buku_id'] && one('SELECT id FROM peminjaman WHERE eksemplar_id=? LIMIT 1', [$id])) throw new DomainException('Buku pada eksemplar yang punya riwayat tidak boleh diganti.');
                query('UPDATE eksemplar SET buku_id=?,kode_inventaris=?,lokasi_rak=?,kondisi=?,aktif=? WHERE id=?', [$book,$code,$rack,$condition,$active,$id]);
                $db->commit();
            } else query('INSERT INTO eksemplar(buku_id,kode_inventaris,lokasi_rak,kondisi,aktif) VALUES(?,?,?,?,?)', [$book,$code,$rack,$condition,$active]);
            flash('Data berhasil disimpan.');
    }
    public function anggota_save(?array $user, string $page): void {
        $action='anggota_save';
        $db=new \App\Models\LibraryRepository();

            $name = field('nama',100); $email = field('email',191);
            if (!filter_var($email, FILTER_VALIDATE_EMAIL)) throw new DomainException('Email tidak valid.');
            $number = field('nomor_anggota',30); $phone = field('telepon',25,false); $address = field('alamat',1000,false); $active = isset((service('request')->getPost())['aktif']) ? 1 : 0;
            $pass = (service('request')->getPost())['password'] ?? '';
            if (!is_string($pass) || ($pass !== '' && (strlen($pass)<8 || strlen($pass)>72 || strpos($pass, "\0") !== false))) throw new DomainException('Password harus 8–72 karakter.');
            if (!empty((service('request')->getPost())['id'])) {
                $id = idInput('id'); $db->begin();
                $member = one("SELECT id FROM pengguna WHERE id=? AND peran='anggota' FOR UPDATE", [$id]);
                if (!$member) throw new DomainException('Anggota tidak ditemukan.');
                query("UPDATE pengguna SET nama=?,email=?,nomor_anggota=?,telepon=?,alamat=?,aktif=? WHERE id=? AND peran='anggota'", [$name,$email,$number,$phone,$address,$active,$id]);
                if ($pass !== '') query('UPDATE pengguna SET password_hash=? WHERE id=?', [password_hash($pass,PASSWORD_DEFAULT),$id]);
                $db->commit();
            } else {
                if ($pass === '') throw new DomainException('Password wajib untuk anggota baru.');
                query("INSERT INTO pengguna(nama,email,nomor_anggota,telepon,alamat,aktif,password_hash,peran) VALUES(?,?,?,?,?,?,?,'anggota')", [$name,$email,$number,$phone,$address,$active,password_hash($pass,PASSWORD_DEFAULT)]);
            }
            flash('Data berhasil disimpan.');
    }
    public function delete(?array $user, string $page): void {
        $action='delete';
        $db=new \App\Models\LibraryRepository();

            $type = field('type',20); $id = idInput('id');
            $tables = ['kategori'=>'kategori','buku'=>'buku','eksemplar'=>'eksemplar'];
            if (!isset($tables[$type])) throw new DomainException('Penghapusan tidak diizinkan.');
            query('DELETE FROM '.$tables[$type].' WHERE id=?',[$id]);
            flash('Data berhasil disimpan.');
    }
}
