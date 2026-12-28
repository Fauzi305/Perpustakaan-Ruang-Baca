<?php
namespace App\Controllers;
use App\Services\Authentication;
class Pages extends BaseController {
 protected $helpers=['ruang','community','form'];
 private const TITLES=['login'=>'Masuk','daftar'=>'Daftar Akun','katalog'=>'Katalog Buku','dashboard'=>'Dashboard','buku'=>'Kelola Buku','kategori'=>'Kategori','eksemplar'=>'Eksemplar','anggota'=>'Anggota','peminjaman'=>'Peminjaman','profil'=>'Akun Saya','digital'=>'Koleksi Digital','baca'=>'Baca Buku','detail'=>'Detail Buku','komunitas'=>'Study Group','moderasi'=>'Moderasi','rak'=>'Rak Bacaan Saya'];
 protected function show(string $page){
  $GLOBALS['user']=$user=Authentication::user();
  if(in_array($page,['login','daftar'],true)&&$user)return redirect()->to(base_url('index.php?page='.($user['peran']==='admin'?'dashboard':'katalog')));
  $data=['page'=>$page,'pages'=>self::TITLES,'user'=>$user];
  try{$content=view('header',$data,['saveData'=>false]);$content.=view('pages/'.(in_array($page,['buku','kategori','eksemplar','anggota'],true)?'manage':$page),$data,['saveData'=>false]);$content.=view('footer',$data,['saveData'=>false]);return $this->response->setBody($content);}
  catch(\App\Exceptions\RedirectFlow $r){return redirect()->to(base_url($r->target));}
 }
 public function missing(){throw \CodeIgniter\Exceptions\PageNotFoundException::forPageNotFound();}
 public function katalog(){return $this->show('katalog');}
public function login(){return $this->show('login');}
public function daftar(){return $this->show('daftar');}
public function dashboard(){return $this->show('dashboard');}
public function buku(){return $this->show('buku');}
public function kategori(){return $this->show('kategori');}
public function eksemplar(){return $this->show('eksemplar');}
public function anggota(){return $this->show('anggota');}
public function peminjaman(){return $this->show('peminjaman');}
public function profil(){return $this->show('profil');}
public function digital(){return $this->show('digital');}
public function baca(){return $this->show('baca');}
public function detail(){return $this->show('detail');}
public function komunitas(){return $this->show('komunitas');}
public function moderasi(){return $this->show('moderasi');}
public function rak(){return $this->show('rak');}
}
