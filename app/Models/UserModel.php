<?php
namespace App\Models;
use CodeIgniter\Model;
class UserModel extends Model {
 protected $table='pengguna'; protected $primaryKey='id'; protected $returnType='array';
 protected $allowedFields=['nama','email','username','password','no_wa','peran','aktif','gagal_login','terkunci_sampai','email_verified_at','two_factor_secret','totp_langkah_terakhir','kata_sandi_diatur','atasan_id','created_at','updated_at'];
 protected $useTimestamps=true;
 public function findLoginIdentity(string $identity): ?array { return $this->groupStart()->where('email',$identity)->orWhere('username',$identity)->groupEnd()->first(); }
}
