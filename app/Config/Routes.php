<?php
use CodeIgniter\Router\RouteCollection;use Config\ActionMap;
/** @var RouteCollection $routes */
$routes->setAutoRoute(false);
$public=['login','daftar','katalog','detail','komunitas'];$admin=['dashboard','buku','kategori','eksemplar','anggota','digital','moderasi'];$pages=array_merge($public,$admin,['peminjaman','profil','baca','rak']);
$options=static fn(string $page)=>in_array($page,$admin,true)?['filter'=>'access:admin']:(in_array($page,$public,true)?[]:['filter'=>$page==='baca'?'access:member':'access:login']);
foreach($pages as $page)$routes->get('page/'.$page,'Pages::'.$page,$options($page));
// Legacy query URLs are registered as CI routes, never executed as PHP scripts.
$page=service('request')->getGet('page');
if($page===null){$defaultUser=is_cli()?null:\App\Services\Authentication::user();$page=$defaultUser&&$defaultUser['peran']==='admin'?'dashboard':'katalog';}
$valid=is_string($page)&&in_array($page,$pages,true);
$routes->get('/',$valid?'Pages::'.$page:'Pages::missing',$valid?$options($page):[]);
$action=service('request')->getPost('action');$action=is_string($action)?$action:'';
$actionOptions=static function(string $a){if(in_array($a,['login','register'],true))return [];$admins=['kategori_save','buku_save','eksemplar_save','anggota_save','delete','upload_pdf','proses_permintaan','pinjam','kembali','social_moderate','social_report_resolve'];return ['filter'=>in_array($a,$admins,true)?'access:admin':'access:login'];};
foreach(ActionMap::MAP as $name=>$class)$routes->post('actions/'.$name,'Actions::run/'.$name,$actionOptions($name));
$routes->post('/','Actions::run/'.(isset(ActionMap::MAP[$action])?$action:'unknown'),$actionOptions($action));
$routes->get('login.php','Pages::login');
$routes->get('logout.php',static fn()=>service('response')->setStatusCode(405)->setHeader('Allow','POST')->setBody('Gunakan tombol Keluar.'));
$routes->post('logout.php','Actions::run/logout',['filter'=>'access:login']);
$routes->match(['GET','HEAD'],'file_pdf.php','Reader::pdf',['filter'=>'access:member']);
$routes->match(['GET','POST'],'reader_api.php','Reader::state',['filter'=>'access:member']);
$routes->match(['GET','HEAD'],'reader/pdf','Reader::pdf',['filter'=>'access:member']);
$routes->match(['GET','POST'],'reader/state','Reader::state',['filter'=>'access:member']);

foreach(['admin'=>['dashboard','buku','kategori','eksemplar','anggota','peminjaman','pengembalian'],'anggota'=>['katalog','peminjaman','profil']]as $role=>$list)foreach($list as $p){$actual=$p==='pengembalian'?'peminjaman':$p;$routes->get($role.'/'.$p.'.php',static fn()=>redirect()->to(base_url('index.php?page='.$actual)),['filter'=>'access:'.($role==='admin'?'admin':'login')]);}

