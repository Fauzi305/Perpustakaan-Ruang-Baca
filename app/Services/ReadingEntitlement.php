<?php
namespace App\Services;
final class ReadingEntitlement {
 public function book(int $bookId,?array $user):?array {
  if(!$user||$user['peran']!=='anggota')return null;
  return db_connect()->table('buku_digital d')->select('d.*, b.judul,b.penulis,p.tanggal_jatuh_tempo')
   ->join('buku b','b.id=d.buku_id')->join('eksemplar e','e.buku_id=b.id')->join('peminjaman p','p.eksemplar_id=e.id')
   ->where('d.buku_id',$bookId)->where('p.pengguna_id',(int)$user['id'])->where('p.tanggal_kembali',null)
   ->where('p.tanggal_jatuh_tempo >=',date('Y-m-d'))->limit(1)->get()->getRowArray();
 }
}
