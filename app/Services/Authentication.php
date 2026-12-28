<?php
namespace App\Services;
final class Authentication {
 private static bool $resolved=false;private static ?array $account=null;
 public static function user():?array{
  if(!self::$resolved){self::$resolved=true;$id=service('session')->get('user_id');
   if($id){$u=(new \App\Models\UserModel())->select('id,nama,email,peran,aktif')->find((int)$id);if($u&&(int)$u['aktif']===1)self::$account=$u;else service('session')->remove('user_id');}
  }return self::$account;
 }
}
