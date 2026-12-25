<?php
declare(strict_types=1);
namespace App\Commands;
use CodeIgniter\CLI\BaseCommand;
use CodeIgniter\CLI\CLI;
class ReviewAccessDue extends BaseCommand
{
    protected $group='Toko Online';protected $name='toko:tinjau-hak-akses';protected $description='Menandai akun aktif yang belum ditinjau dalam 90 hari untuk diperiksa Admin Utama.';
    public function run(array $params)
    {
        $db=db_connect();$db->query('CALL sp_batch_audit_review(500,@review_count)');$count=(int)($db->query('SELECT @review_count AS jumlah')->getRowArray()['jumlah']??0);
        if($count){$owners=$db->table('pengguna')->select('id')->where(['peran'=>'admin_utama','aktif'=>1])->get()->getResultArray();foreach($owners as $owner)$db->table('notifikasi')->insert(['pengguna_id'=>$owner['id'],'judul'=>'Tinjauan hak akses diperlukan','isi'=>$count.' akun perlu ditinjau ulang hak aksesnya. Buka menu Hak Akses.','created_at'=>date('Y-m-d H:i:s')]);}
        CLI::write("Akun ditandai untuk tinjauan: {$count}",'green');
    }
}
