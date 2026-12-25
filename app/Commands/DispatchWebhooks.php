<?php
declare(strict_types=1);
namespace App\Commands;
use CodeIgniter\CLI\BaseCommand;
use CodeIgniter\CLI\CLI;
use App\Libraries\WebhookSigner;
use App\Libraries\WebhookUrlGuard;
final class DispatchWebhooks extends BaseCommand
{
    protected $group='Toko Online'; protected $name='webhooks:dispatch'; protected $description='Mengirim webhook tertunda dengan tanda tangan dan percobaan ulang.';
    public const MAX_ATTEMPTS = 5;

    public function run(array $params)
    {
        $db=db_connect();$sent=0;$failed=0;
        $jobs=$db->query("SELECT d.*,w.url,w.secret_terenkripsi FROM webhook_delivery d JOIN webhook w ON w.id=d.webhook_id WHERE w.aktif=1 AND d.status='menunggu' AND (d.berikutnya IS NULL OR d.berikutnya<=NOW()) ORDER BY d.id LIMIT 50")->getResultArray();
        foreach($jobs as $job){
            $attempt=(int)$job['percobaan']+1;$payload=(string)$job['payload'];$ok=false;$error=null;$code=null;
            try{
                if(!WebhookUrlGuard::isAllowed((string)$job['url']))throw new \RuntimeException('URL webhook harus HTTPS dan mengarah ke IP publik.');
                $secret=SensitiveDataCipher::decrypt((string)$job['secret_terenkripsi']);
                $response=service('curlrequest',['timeout'=>6,'connect_timeout'=>3,'http_errors'=>false])->post($job['url'],['headers'=>['Content-Type'=>'application/json','X-Toko-Event'=>$job['peristiwa'],'X-Toko-Delivery'=>(string)$job['id'],'X-Toko-Signature'=>WebhookSigner::sign($payload,$secret)],'body'=>$payload]);
                $code=$response->getStatusCode();$ok=$code>=200&&$code<300;if(!$ok)$error='Penerima membalas HTTP '.$code;
            }catch(\Throwable $e){$error=substr($e->getMessage(),0,480);log_message('error','Webhook gagal: '.$e->getMessage());}
            if($ok){$db->query("UPDATE webhook_delivery SET status='terkirim',status_code=?,percobaan=?,terkirim_pada=NOW(),berikutnya=NULL,galat=NULL WHERE id=?",[$code,$attempt,$job['id']]);$sent++;}
            elseif($attempt>=self::MAX_ATTEMPTS){$db->query("UPDATE webhook_delivery SET status='gagal',status_code=?,percobaan=?,gagal_pada=NOW(),berikutnya=NULL,galat=? WHERE id=?",[$code,$attempt,$error,$job['id']]);$failed++;}
            else{$delay=(int)(30*(2**($attempt-1)));$db->query("UPDATE webhook_delivery SET status_code=?,percobaan=?,berikutnya=NOW()+INTERVAL ? SECOND,galat=? WHERE id=?",[$code,$attempt,$delay,$error,$job['id']]);$failed++;}
        }
        CLI::write("Webhook terkirim: {$sent}; gagal atau menunggu ulang: {$failed}",'green');
    }
}
