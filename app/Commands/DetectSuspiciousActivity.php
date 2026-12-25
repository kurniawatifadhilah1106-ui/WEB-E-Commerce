<?php
declare(strict_types=1);
namespace App\Commands;
use CodeIgniter\CLI\BaseCommand;
use CodeIgniter\CLI\CLI;
class DetectSuspiciousActivity extends BaseCommand
{
    protected $group='Toko Online';protected $name='toko:deteksi-aktivitas-mencurigakan';protected $description='Mendeteksi lonjakan login gagal dan memberi notifikasi Admin Utama.';
    public function run(array $params)
    {
        $db=db_connect();$rows=$db->query("SELECT pengguna_id,identitas,COUNT(*) AS gagal,MAX(ip_address) AS ip FROM riwayat_login WHERE berhasil=0 AND terjadi_pada>=DATE_SUB(NOW(),INTERVAL 15 MINUTE) AND pengguna_id IS NOT NULL GROUP BY pengguna_id,identitas HAVING COUNT(*)>=5")->getResultArray();$alerts=0;
        $owners=$db->table('pengguna')->select('id')->where('peran','admin_utama')->where('aktif',1)->get()->getResultArray();
        foreach($rows as $row){foreach($owners as $owner){$exists=$db->table('notifikasi')->where('pengguna_id',$owner['id'])->where('judul','Aktivitas login mencurigakan')->where('created_at >=',date('Y-m-d H:i:s',time()-900))->like('isi',(string)$row['pengguna_id'])->countAllResults();if(!$exists){$db->table('notifikasi')->insert(['pengguna_id'=>$owner['id'],'judul'=>'Aktivitas login mencurigakan','isi'=>'Pengguna #'.$row['pengguna_id'].' mengalami '.$row['gagal'].' login gagal dalam 15 menit. IP terakhir: '.$row['ip'],'created_at'=>date('Y-m-d H:i:s')]);$alerts++;}}}
        CLI::write("Notifikasi keamanan dibuat: {$alerts}",'green');
    }
}
