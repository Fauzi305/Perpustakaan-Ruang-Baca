<?php
namespace App\Models;
use App\Libraries\QueryResult;
use App\Exceptions\ConstraintViolation;
use Config\Database;
final class LibraryRepository {
 private \CodeIgniter\Database\BaseConnection $db;
 private static bool $timezoneSet=false;
 public function __construct(){
  $this->db=Database::connect();$this->db->initialize();
  if(!self::$timezoneSet){$this->db->query("SET time_zone = '+07:00'");self::$timezoneSet=true;}
  $this->db->transException(true);
 }
 public function execute(string $sql,array $values=[]): QueryResult {
  try {$r=$this->db->query($sql,$values);if($r===false)throw new \RuntimeException('Database operation failed');return new QueryResult($r,$this->db->affectedRows());}
  catch(\Throwable $e){$code=(int)($this->db->error()['code']??$e->getCode());if(in_array($code,[1062,1451,1452],true))throw new ConstraintViolation('Duplicate or related data',23000,$e);throw $e;}
 }
 public function begin():void{if(!$this->db->transBegin())throw new \RuntimeException('Cannot start transaction');}
 public function commit():void{if(!$this->db->transStatus()){$this->db->transRollback();throw new \RuntimeException('Transaction failed');}if(!$this->db->transCommit())throw new \RuntimeException('Commit failed');}
 public function rollback():void{$this->db->transRollback();$this->db->resetTransStatus();}
 public function insertId():int{return (int)$this->db->insertID();}
}
