<?php
declare(strict_types=1);
namespace App\Controllers;
class HealthController extends BaseController
{
    public function index()
    {
        $checks=['database'=>false,'cache'=>false,'storage'=>false];
        try{db_connect()->query('SELECT 1')->getRowArray();$checks['database']=true;}catch(\Throwable $e){log_message('error','Health database check failed: '.$e->getMessage());}
        try{$cache=service('cache');$cache->save('health_probe','ok',5);$checks['cache']=$cache->get('health_probe')==='ok';$cache->delete('health_probe');}catch(\Throwable $e){log_message('error','Health cache check failed: '.$e->getMessage());}
        $checks['storage']=is_writable(WRITEPATH)&&is_dir(WRITEPATH);
        $healthy=!in_array(false,$checks,true);return $this->response->setStatusCode($healthy?200:503)->setJSON(['status'=>$healthy?'ok':'degraded','timestamp'=>date(DATE_ATOM)]);
    }
    public function metrics()
    {
        $db=db_connect('reporting');$metrics=['pending_orders'=>$db->table('pesanan')->where('status','menunggu_pembayaran')->countAllResults(),'active_members'=>$db->table('pengguna')->where(['aktif'=>1,'peran'=>'member'])->countAllResults(),'queue_pending'=>$db->table('antrean_pekerjaan')->where('status','menunggu')->countAllResults(),'failed_jobs'=>$db->table('antrean_pekerjaan')->where('status','gagal')->countAllResults()];
        return $this->response->setJSON(['timestamp'=>date(DATE_ATOM),'metrics'=>$metrics]);
    }
}
