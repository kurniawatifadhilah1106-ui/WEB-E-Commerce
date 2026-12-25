<?php
declare(strict_types=1);
namespace App\Commands;
use CodeIgniter\CLI\BaseCommand;
use CodeIgniter\CLI\CLI;
class SendScheduledReports extends BaseCommand
{
    protected $group='Toko Online';
    protected $name='toko:kirim-laporan-terjadwal';
    protected $description='Mengirim laporan penjualan terjadwal melalui email.';
    public function run(array $params)
    {
        $db=db_connect();$read=db_connect('reporting');$now=date('Y-m-d H:i:s');$rows=$db->table('laporan_terjadwal')->where('aktif',1)->where('berikutnya <=',$now)->get()->getResultArray();$sent=0;$failed=0;
        foreach($rows as $row){$summary=$read->query("SELECT COUNT(*) AS jumlah,COALESCE(SUM(total),0) AS omzet FROM pesanan WHERE status='selesai' AND created_at>=DATE_SUB(NOW(),INTERVAL 30 DAY)")->getRowArray();$mail=service('email');$mail->setTo($row['penerima_email']);$mail->setSubject('Laporan Toko Online terjadwal');$mail->setMessage('<h2>Ringkasan 30 hari terakhir</h2><p>Pesanan selesai: '.(int)$summary['jumlah'].'</p><p>Omzet: Rp'.number_format((float)$summary['omzet'],0,',','.').'</p>');
            if($mail->send(false)){$next=match($row['frekuensi']){'harian'=>date('Y-m-d H:i:s',strtotime('+1 day')),'mingguan'=>date('Y-m-d H:i:s',strtotime('+1 week')),default=>date('Y-m-d H:i:s',strtotime('+1 month'))};$db->table('laporan_terjadwal')->where('id',$row['id'])->update(['berikutnya'=>$next]);$sent++;}else{$db->table('laporan_terjadwal')->where('id',$row['id'])->update(['berikutnya'=>date('Y-m-d H:i:s',time()+3600)]);$failed++;log_message('error','Gagal mengirim laporan terjadwal ID '.$row['id']);}
        }
        CLI::write("Laporan terkirim: {$sent}; gagal: {$failed}",'green');
    }
}
