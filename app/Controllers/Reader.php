<?php
namespace App\Controllers;
use App\Services\Authentication;use App\Services\ReadingEntitlement;use App\Libraries\ByteRange;
class Reader extends BaseController {
 protected $helpers=['ruang','form'];
 private function bookId():int{return (int)filter_var($this->request->getGet('buku'),FILTER_VALIDATE_INT,['options'=>['min_range'=>1]]);}
 private function json(array $body,int $status=200){return $this->response->setStatusCode($status)->setJSON($body);}
 public function pdf(){
  $id=$this->bookId();if(!$id)return $this->response->setStatusCode(400)->setBody('ID buku tidak valid');
  $book=(new ReadingEntitlement())->book($id,Authentication::user());
  if(!$book)return $this->response->setStatusCode(403)->setBody('Pinjaman tidak aktif atau PDF tidak tersedia');
  $name=$book['nama_file'];if(!preg_match('/^[a-f0-9]{32,40}\.pdf$/D',$name))return $this->response->setStatusCode(403)->setBody('Nama file tidak valid');
  $base=realpath(WRITEPATH.'uploads/pdf');$path=realpath(WRITEPATH.'uploads/pdf/'.$name);
  if(!$base||!$path||dirname($path)!==$base||!is_file($path)||!is_readable($path))return $this->response->setStatusCode(404)->setBody('File PDF tidak ditemukan');
  $size=filesize($path);if(!$size||file_get_contents($path,false,null,0,5)!=='%PDF-')return $this->response->setStatusCode(500)->setBody('File PDF tidak valid');
  $range=$this->request->getHeaderLine('Range');
  try{[$start,$end]=ByteRange::parse($range,$size);}catch(\OutOfRangeException){return $this->response->setStatusCode(416)->setHeader('Content-Range','bytes */'.$size)->setBody('');}
  service('session')->close();
  $length=$end-$start+1;
  $canvasReader=$this->request->getGet('reader')==='1';
  $this->response->setStatusCode($range===''?200:206)
   ->setHeader('Content-Type',$canvasReader?'application/octet-stream':'application/pdf')
   ->setHeader('Accept-Ranges','bytes')->setHeader('Content-Length',(string)$length);
  // The web reader consumes binary data itself. A PDF disposition can cause
  // browser download extensions to intercept the request and return an empty 204.
  if($canvasReader)$this->response->removeHeader('Content-Disposition');
  else $this->response->setHeader('Content-Disposition','inline; filename="buku.pdf"');
  if($range!=='')$this->response->setHeader('Content-Range',"bytes $start-$end/$size");
  if($this->request->is('head'))return $this->response->setBody('');
  $bytes=file_get_contents($path,false,null,$start,$length);
  if($bytes===false)return $this->response->setStatusCode(500)->setBody('');
  return $this->response->setBody($bytes);
 }
 public function state(){
  $id=$this->bookId();$user=Authentication::user();
  if(!$id)return $this->json(['ok'=>false,'message'=>'ID buku tidak valid.'],400);
  if(!(new ReadingEntitlement())->book($id,$user))return $this->json(['ok'=>false,'message'=>'Pinjaman tidak aktif.'],403);
  if($this->request->is('get')){
   $progress=one('SELECT halaman FROM progres_baca WHERE pengguna_id=? AND buku_id=?',[$user['id'],$id]);
   $marks=all('SELECT halaman FROM bookmark_baca WHERE pengguna_id=? AND buku_id=? ORDER BY halaman',[$user['id'],$id]);
   return $this->json(['ok'=>true,'page'=>max(1,(int)($progress['halaman']??1)),'bookmarks'=>array_map('intval',array_column($marks,'halaman'))]);
  }
  try{$body=$this->request->getJSON(true);}catch(\Throwable){return $this->json(['ok'=>false,'message'=>'JSON tidak valid.'],400);}
  if(!is_array($body))return $this->json(['ok'=>false,'message'=>'JSON tidak valid.'],400);
  $page=filter_var($body['page']??null,FILTER_VALIDATE_INT,['options'=>['min_range'=>1,'max_range'=>100000]]);
  if(!$page)return $this->json(['ok'=>false,'message'=>'Halaman tidak valid.'],422);
  if(($body['action']??'')==='progress'){
   query('INSERT INTO progres_baca(pengguna_id,buku_id,halaman) VALUES(?,?,?) ON DUPLICATE KEY UPDATE halaman=VALUES(halaman)',[$user['id'],$id,$page]);return $this->json(['ok'=>true,'page'=>$page]);
  }
  if(($body['action']??'')==='bookmark'){
   if(!isset($body['marked'])||!is_bool($body['marked']))return $this->json(['ok'=>false,'message'=>'Status bookmark tidak valid.'],422);
   if($body['marked'])query('INSERT IGNORE INTO bookmark_baca(pengguna_id,buku_id,halaman) VALUES(?,?,?)',[$user['id'],$id,$page]);
   else query('DELETE FROM bookmark_baca WHERE pengguna_id=? AND buku_id=? AND halaman=?',[$user['id'],$id,$page]);
   return $this->json(['ok'=>true,'page'=>$page,'marked'=>$body['marked']]);
  }
  return $this->json(['ok'=>false,'message'=>'Aksi tidak dikenal.'],400);
 }
}
