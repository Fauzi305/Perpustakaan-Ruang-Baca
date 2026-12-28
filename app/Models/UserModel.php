<?php
namespace App\Models;
class UserModel extends \CodeIgniter\Model {
 protected $table='pengguna';protected $primaryKey='id';protected $returnType='array';
 protected $allowedFields=['nama','email','password_hash','peran','nomor_anggota','telepon','alamat','aktif'];
 protected $validationRules=['email'=>'required|valid_email|max_length[191]','nama'=>'required|max_length[100]'];
}
