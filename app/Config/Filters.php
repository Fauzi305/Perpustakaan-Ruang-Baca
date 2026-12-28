<?php
namespace Config;
class Filters extends \CodeIgniter\Config\Filters {
 public array $aliases=['csrf'=>\CodeIgniter\Filters\CSRF::class,'access'=>\App\Filters\AccessFilter::class,'responseSecurity'=>\App\Filters\ResponseSecurity::class];
 public array $required=['before'=>['responseSecurity'],'after'=>['responseSecurity']];
 public array $globals=['before'=>['csrf'],'after'=>[]];public array $methods=[];public array $filters=[];
}
