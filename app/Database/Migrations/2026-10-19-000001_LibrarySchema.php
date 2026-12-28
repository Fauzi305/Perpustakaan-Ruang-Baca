<?php
namespace App\Database\Migrations;
class LibrarySchema extends \CodeIgniter\Database\Migration {
 public function up(){
  $sql=(string)file_get_contents(ROOTPATH.'database/schema.sql');
  $sql=preg_replace('/^--.*$/m','',$sql);
  foreach(explode(';',$sql)as $statement)if(trim($statement)!=='')$this->db->query($statement);
 }
 public function down(){throw new \RuntimeException('Automatic rollback disabled to preserve library records. Restore a verified database backup.');}
}
