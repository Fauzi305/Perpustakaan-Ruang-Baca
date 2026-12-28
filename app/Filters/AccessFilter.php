<?php
namespace App\Filters;
use CodeIgniter\Filters\FilterInterface;use CodeIgniter\HTTP\RequestInterface;use CodeIgniter\HTTP\ResponseInterface;
final class AccessFilter implements FilterInterface {
 public function before(RequestInterface $request,$arguments=null){
  helper(['ruang','community','form']);$GLOBALS['user']=$u=\App\Services\Authentication::user();$role=$arguments[0]??'login';
  if(!$u){if(str_contains($request->getUri()->getPath(),'reader_api'))return service('response')->setStatusCode(401)->setJSON(['ok'=>false,'message'=>'Silakan login sebagai anggota.']);if($role==='member')return service('response')->setStatusCode(403)->setBody('Akses ditolak');return redirect()->to(base_url('index.php?page=login'));}
  if(($role==='admin'&&$u['peran']!=='admin')||($role==='member'&&$u['peran']!=='anggota'))return service('response')->setStatusCode(403)->setBody('Akses ditolak');
 }
 public function after(RequestInterface $request,ResponseInterface $response,$arguments=null){}
}
