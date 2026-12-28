<?php
namespace App\Controllers;
use App\Exceptions\RedirectFlow;use App\Exceptions\ConstraintViolation;use App\Models\LibraryRepository;use App\Services\Authentication;use Config\ActionMap;
class Actions extends BaseController {
 protected $helpers=['ruang','community','form'];
 public function run(string $action){
  if(!isset(ActionMap::MAP[$action]))return $this->response->setStatusCode(400)->setBody('Tindakan tidak dikenal.');
  $GLOBALS['user']=$user=Authentication::user();$page=$this->request->getGet('page');
  if(!is_string($page)||!preg_match('/^[a-z]+$/D',$page))$page='katalog';
  if($action==='register')$page='daftar';if($action==='login')$page='login';
  $target='index.php?page='.$page;$book=filter_var($this->request->getPost('buku_id'),FILTER_VALIDATE_INT,['options'=>['min_range'=>1]]);
  if($book&&($page==='detail'||str_starts_with($action,'social_')))$target='index.php?page='.(str_contains($action,'review')?'detail':($page==='moderasi'?'moderasi':'komunitas')).'&buku='.$book;
  try{$class=ActionMap::MAP[$action];(new $class())->$action($user,$page);}
  catch(RedirectFlow $r){return redirect()->to(base_url($r->target))->setStatusCode(303);}
  catch(\DomainException $e){(new LibraryRepository())->rollback();flash($e->getMessage(),'error');}
  catch(ConstraintViolation $e){(new LibraryRepository())->rollback();log_message('error','Constraint violation: {message}',['message'=>$e->getMessage()]);flash('Data duplikat atau masih terhubung dengan data lain.','error');}
  catch(\Throwable $e){(new LibraryRepository())->rollback();log_message('error','Action {action}: {message}',['action'=>$action,'message'=>$e->getMessage()]);flash('Operasi gagal. Silakan coba lagi.','error');}
  return redirect()->to(base_url($target))->setStatusCode(303);
 }
}
