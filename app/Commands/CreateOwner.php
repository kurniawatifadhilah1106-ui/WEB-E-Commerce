<?php
declare(strict_types=1);
namespace App\Commands;
use App\Libraries\AuthSecurity;
use CodeIgniter\CLI\BaseCommand;
use CodeIgniter\CLI\CLI;
class CreateOwner extends BaseCommand
{
    protected $group='Toko Online';
    protected $name='toko:buat-admin-utama';
    protected $description='Membuat akun Admin Utama pertama secara aman melalui environment variable.';
    protected $usage='toko:buat-admin-utama <email> <nama>';
    protected $arguments=['email'=>'Email Admin Utama','nama'=>'Nama Admin Utama'];
    public function run(array $params)
    {
        $email=strtolower(trim((string)($params[0]??'')));
        $name=trim((string)($params[1]??''));
        $password=(string)(getenv('TOKO_ADMIN_PASSWORD')?:'');
        if(!filter_var($email,FILTER_VALIDATE_EMAIL)||mb_strlen($name)<3||strlen($password)<10){CLI::error('Email/nama tidak valid atau TOKO_ADMIN_PASSWORD belum diisi (minimal 10 karakter).');return;}
        if(!preg_match('/[a-z]/',$password)||!preg_match('/[A-Z]/',$password)||!preg_match('/[0-9]/',$password)||!preg_match('/[^a-zA-Z0-9]/',$password)){CLI::error('Password harus memiliki huruf kecil, huruf besar, angka, dan simbol.');return;}
        $db=db_connect();
        if($db->table('pengguna')->where('peran','admin_utama')->countAllResults()>0){CLI::error('Admin Utama sudah ada. Pembuatan awal ditolak.');return;}
        if($db->table('pengguna')->where('email',$email)->countAllResults()>0){CLI::error('Email sudah digunakan.');return;}
        $role=$db->table('peran')->select('id')->where('kode','admin_utama')->get()->getRowArray();
        if(!$role){CLI::error('Role admin_utama belum ada. Jalankan php spark migrate terlebih dahulu.');return;}
        $db->transBegin();
        $db->table('pengguna')->insert(['nama'=>$name,'email'=>$email,'password'=>AuthSecurity::hashPassword($password),'peran'=>'admin_utama','aktif'=>1,'gagal_login'=>0,'email_verified_at'=>date('Y-m-d H:i:s'),'created_at'=>date('Y-m-d H:i:s'),'updated_at'=>date('Y-m-d H:i:s')]);
        $userId=(int)$db->insertID();
        $db->query('INSERT IGNORE INTO pengguna_peran(pengguna_id,peran_id) VALUES(?,?)',[$userId,(int)$role['id']]);
        $db->table('audit_log')->insert(['pengguna_id'=>$userId,'aksi'=>'owner_account_created','entitas'=>'pengguna','entitas_id'=>$userId,'terjadi_pada'=>date('Y-m-d H:i:s')]);
        if($db->transStatus()===false){$db->transRollback();CLI::error('Gagal membuat Admin Utama.');return;}
        $db->transCommit();CLI::write('Admin Utama berhasil dibuat: '.$email,'green');CLI::write('Password tidak ditampilkan dan tidak disimpan di file proyek.');
    }
}
