<?php
namespace App\Filters;
use CodeIgniter\Filters\FilterInterface;use CodeIgniter\HTTP\RequestInterface;use CodeIgniter\HTTP\ResponseInterface;
final class ResponseSecurity implements FilterInterface {
 public function before(RequestInterface $request,$arguments=null){service('session');}
 public function after(RequestInterface $request,ResponseInterface $response,$arguments=null){
  $response->setHeader('X-Content-Type-Options','nosniff')->setHeader('X-Frame-Options','DENY')->setHeader('Cache-Control','private, no-store');
  $response->setHeader('Content-Security-Policy',"default-src 'self'; script-src 'self'; worker-src 'self' blob:; style-src 'self'; style-src-elem 'self' 'unsafe-inline'; style-src-attr 'unsafe-inline'; img-src 'self' data:; font-src 'self' data:; connect-src 'self'; form-action 'self'; frame-ancestors 'none'; base-uri 'self'; object-src 'none'");
 }
}
