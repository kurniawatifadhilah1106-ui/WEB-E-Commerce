<?php
declare(strict_types=1);
namespace App\Commands;
use CodeIgniter\CLI\BaseCommand;
use CodeIgniter\CLI\CLI;

final class SendQueuedEmails extends BaseCommand
{
    protected $group='Toko Online';
    protected $name='toko:kirim-antrean-email';
    protected $description='Mengirim email outbox secara terkontrol dengan lock dan percobaan ulang.';

    public function run(array $params)
    {
        $db=db_connect();$sent=0;$failed=0;$max=max(1,min(100,(int)($params[0]??20)));
        for($i=0;$i<$max;$i++){
            $db->transBegin();
            $job=$db->query("SELECT * FROM email_outbox WHERE ((status IN ('menunggu','gagal') AND available_at<=NOW()) OR (status='diproses' AND updated_at<DATE_SUB(NOW(),INTERVAL 10 MINUTE))) AND attempts<5 ORDER BY id LIMIT 1 FOR UPDATE SKIP LOCKED")->getRowArray();
            if(!$job){$db->transRollback();break;}
            $attempt=(int)$job['attempts']+1;
            $db->table('email_outbox')->where('id',$job['id'])->update(['status'=>'diproses','attempts'=>$attempt,'updated_at'=>date('Y-m-d H:i:s')]);
            if($db->transStatus()===false){$db->transRollback();break;}$db->transCommit();
            $ok=\App\Libraries\Mailer::send((string)$job['recipient'],(string)$job['subject'],(string)$job['body_html'],'outbox #'.$job['id']);$error=$ok?null:'Pengiriman gagal (lihat log aplikasi).';
            $delay=(int)min(3600,30*(2**$attempt));
            $db->query('UPDATE email_outbox SET status=?, available_at=IF(?=1,NOW(),NOW()+INTERVAL ? SECOND), sent_at=IF(?=1,NOW(),NULL), last_error=?, updated_at=NOW() WHERE id=?',[$ok?'terkirim':($attempt>=5?'gagal':'menunggu'),$ok?1:0,$delay,$ok?1:0,$error,$job['id']]);
            if($ok)$sent++;else $failed++;
        }
        CLI::write("Email terkirim: {$sent}; gagal/menunggu ulang: {$failed}",'green');
    }
}
