<?php
declare(strict_types=1);
namespace App\Commands;
use CodeIgniter\CLI\BaseCommand;
use CodeIgniter\CLI\CLI;

/** Executes only registered job types; arbitrary serialized PHP is never evaluated. */
final class ProcessBackgroundJobs extends BaseCommand
{
    protected $group='Toko Online';protected $name='toko:proses-antrean';
    protected $description='Memproses antrean pekerjaan terdaftar dengan lock, retry, dan batas percobaan.';
    public function run(array $params)
    {
        $db=db_connect();$done=0;$failed=0;$max=max(1,min(100,(int)($params[0]??20)));
        for($i=0;$i<$max;$i++){
            $db->transBegin();
            $job=$db->query("SELECT * FROM antrean_pekerjaan WHERE ((status IN ('menunggu','gagal') AND tersedia_pada<=NOW()) OR (status='diproses' AND terkunci_pada<DATE_SUB(NOW(),INTERVAL 10 MINUTE))) AND percobaan<5 ORDER BY id LIMIT 1 FOR UPDATE SKIP LOCKED")->getRowArray();
            if(!$job){$db->transRollback();break;}
            $attempt=(int)$job['percobaan']+1;$db->table('antrean_pekerjaan')->where('id',$job['id'])->update(['status'=>'diproses','percobaan'=>$attempt,'terkunci_pada'=>date('Y-m-d H:i:s')]);
            if($db->transStatus()===false){$db->transRollback();break;}$db->transCommit();
            $ok=false;$message='';$result=null;$payload=json_decode((string)$job['payload'],true)?:[];
            try{
                switch($job['jenis']){
                    case 'refresh_daily_sales':$db->query('CALL sp_refresh_rekap_penjualan()');$ok=true;break;
                    case 'detect_suspicious_activity':$rows=$db->query("SELECT pengguna_id,COUNT(*) AS gagal,MAX(ip_address) AS ip FROM riwayat_login WHERE berhasil=0 AND terjadi_pada>=DATE_SUB(NOW(),INTERVAL 15 MINUTE) AND pengguna_id IS NOT NULL GROUP BY pengguna_id HAVING COUNT(*)>=5")->getResultArray();$owners=$db->table('pengguna')->select('id')->where(['peran'=>'admin_utama','aktif'=>1])->get()->getResultArray();foreach($rows as $row)foreach($owners as $owner)$db->table('notifikasi')->insert(['pengguna_id'=>$owner['id'],'judul'=>'Aktivitas login mencurigakan','isi'=>'Pengguna #'.$row['pengguna_id'].' mengalami '.$row['gagal'].' login gagal. IP: '.$row['ip'],'created_at'=>date('Y-m-d H:i:s')]);$ok=true;break;
                    case 'import_external_products':$url=(string)(getenv('TOKO_PRODUCT_FEED_URL')?:'');if($url==='')throw new \RuntimeException('Feed URL belum dikonfigurasi.');$feed=(new \App\Libraries\PublicServiceCache())->getJson($url,'external_product_feed',300);$records=$feed['data']['products']??[];$summary=(new \App\Libraries\ExternalProductImporter())->import(is_array($records)?$records:[],'catalog_feed');$ok=$summary['skipped']===0;$message=json_encode($summary);break;
                    case 'export_pesanan':$ok=true;$result=(new \App\Libraries\OrderExportJob())->run((int)($job['pengguna_id']??0),(int)$job['id']);break;
                    case 'uji_gagal':if(!filter_var(env('toko.errorProbe',false),FILTER_VALIDATE_BOOLEAN))throw new \DomainException('Jenis pekerjaan uji dinonaktifkan.');throw new \RuntimeException('Kegagalan simulasi pekerjaan uji');
                    default:throw new \DomainException('Jenis pekerjaan tidak terdaftar.');
                }
            }catch(\Throwable $e){$message=substr($e->getMessage(),0,1000);}
            $delay=(int)min(3600,30*(2**$attempt));
            $db->query('UPDATE antrean_pekerjaan SET status=?, tersedia_pada=IF(?=1,NOW(),NOW()+INTERVAL ? SECOND), terkunci_pada=NULL, pesan_gagal=?, hasil=?, selesai_pada=IF(?=1,NOW(),NULL) WHERE id=?',[$ok?'selesai':($attempt>=5?'gagal':'menunggu'),$ok?1:0,$delay,$ok?null:$message,$result,$ok?1:0,$job['id']]);
            if($ok)$done++;else $failed++;
        }
        CLI::write("Pekerjaan selesai: {$done}; gagal/menunggu ulang: {$failed}",'green');
    }
}
