<?php
namespace App\Database\Seeds;
class DemoSeeder extends \CodeIgniter\Database\Seeder {
 public function run(){
  if($this->db->table('pengguna')->countAllResults()>0)throw new \RuntimeException('DemoSeeder requires an empty database. Existing records were preserved.');
  $this->db->transStart();
  $sql=preg_replace('/^--.*$/m','',(string)file_get_contents(ROOTPATH.'database/demo.sql'));
  foreach(explode(';',$sql)as $statement)if(trim($statement)!=='')$this->db->query($statement);
  $this->db->transComplete();
 }
}
