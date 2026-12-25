<?php
declare(strict_types=1);
namespace App\Controllers;
class AuditController extends BaseController
{
    private function filters(): array
    {
        $from=(string)$this->request->getGet('dari');$to=(string)$this->request->getGet('sampai');
        $a=\DateTimeImmutable::createFromFormat('!Y-m-d',$from);$b=\DateTimeImmutable::createFromFormat('!Y-m-d',$to);
        if(!$a||$a->format('Y-m-d')!==$from)$from=date('Y-m-d',strtotime('-30 days'));if(!$b||$b->format('Y-m-d')!==$to)$to=date('Y-m-d');
        return ['from'=>$from,'to'=>$to,'actor'=>(int)$this->request->getGet('pengguna_id'),'entity'=>substr(trim((string)$this->request->getGet('entitas')),0,100),'entity_id'=>(int)$this->request->getGet('entitas_id')];
    }
    public function verifyChain()
    {
        $result=\App\Libraries\AuditChain::check();
        db_connect()->table('audit_log')->insert(['pengguna_id'=>session('user_id'),'aksi'=>'audit_chain_verified','entitas'=>'audit_log','data_baru'=>json_encode(['total'=>$result['total'],'rusak'=>count($result['rusak'])]),'terjadi_pada'=>date('Y-m-d H:i:s')]);
        return view('admin/audit_verify',['title'=>'Verifikasi Keutuhan Audit','result'=>$result]);
    }
    private const ARCHIVE_SELECT = "SELECT audit_id, diarsipkan_pada, JSON_UNQUOTE(JSON_EXTRACT(data_audit,'$.aksi')) AS aksi, JSON_UNQUOTE(JSON_EXTRACT(data_audit,'$.entitas')) AS entitas, JSON_UNQUOTE(JSON_EXTRACT(data_audit,'$.pengguna_id')) AS pengguna_id, JSON_UNQUOTE(JSON_EXTRACT(data_audit,'$.terjadi_pada')) AS terjadi_pada FROM audit_log_arsip WHERE 1=1";

    public function archive()
    {
        $db=db_connect('reporting');$action=trim((string)$this->request->getGet('aksi'));$actor=(int)$this->request->getGet('pengguna_id');$from=(string)$this->request->getGet('dari');$to=(string)$this->request->getGet('sampai');
        $sql=self::ARCHIVE_SELECT;$params=[];
        if($action!==''){$sql.=" AND JSON_UNQUOTE(JSON_EXTRACT(data_audit,'$.aksi')) LIKE ?";$params[]='%'.str_replace(['\\','%','_'],['\\\\','\\%','\\_'],$action).'%';}
        if($actor){$sql.=" AND JSON_UNQUOTE(JSON_EXTRACT(data_audit,'$.pengguna_id')) = ?";$params[]=(string)$actor;}
        if(preg_match('/^\d{4}-\d{2}-\d{2}$/',$from)){$sql.=" AND JSON_UNQUOTE(JSON_EXTRACT(data_audit,'$.terjadi_pada')) >= ?";$params[]=$from.' 00:00:00';}
        if(preg_match('/^\d{4}-\d{2}-\d{2}$/',$to)){$sql.=" AND JSON_UNQUOTE(JSON_EXTRACT(data_audit,'$.terjadi_pada')) <= ?";$params[]=$to.' 23:59:59';}
        $sql.=' ORDER BY audit_id DESC LIMIT 200';
        $rows=$db->query($sql,$params)->getResultArray(); // sql-safe: $sql hanya tersusun dari potongan tetap; semua nilai pengguna dikirim sebagai parameter
        return view('admin/audit_archive',['title'=>'Arsip Audit','rows'=>$rows,'aksi'=>$action]);
    }
    public function index()
    {
        $f=$this->filters();$db=db_connect('reporting');$builder=$db->table('audit_log a')->select('a.*,u.nama AS pelaku')->join('pengguna u','u.id=a.pengguna_id','left')->where('a.terjadi_pada >=',$f['from'].' 00:00:00')->where('a.terjadi_pada <=',$f['to'].' 23:59:59');
        if($f['actor'])$builder->where('a.pengguna_id',$f['actor']);if($f['entity']!=='')$builder->where('a.entitas',$f['entity']);if($f['entity_id'])$builder->where('a.entitas_id',$f['entity_id']);
        $rows=$builder->orderBy('a.id','DESC')->limit(200)->get()->getResultArray();$users=$db->table('pengguna')->select('id,nama')->orderBy('nama')->get()->getResultArray();
        return view('admin/audit',['title'=>'Audit dan Aktivitas','filters'=>$f,'rows'=>$rows,'users'=>$users]);
    }
    public function export()
    {
        $this->logExport('audit_exported');
        $f=$this->filters();$db=db_connect('reporting');$builder=$db->table('audit_log')->where('terjadi_pada >=',$f['from'].' 00:00:00')->where('terjadi_pada <=',$f['to'].' 23:59:59');if($f['actor'])$builder->where('pengguna_id',$f['actor']);if($f['entity']!=='')$builder->where('entitas',$f['entity']);if($f['entity_id'])$builder->where('entitas_id',$f['entity_id']);$rows=$builder->orderBy('id','DESC')->limit(10000)->get()->getResultArray();$fp=fopen('php://temp','r+');fputcsv($fp,['id','pengguna_id','aksi','entitas','entitas_id','data_lama','data_baru','terjadi_pada']);foreach($rows as $r)fputcsv($fp,$r);rewind($fp);$csv=stream_get_contents($fp);fclose($fp);return $this->response->download('audit-toko.csv',(string)$csv)->setFileName('audit-toko.csv');
    }
    public function timeline()
    {
        $entity=substr(trim((string)$this->request->getGet('entitas')),0,100);$id=(int)$this->request->getGet('id');if($entity===''||$id<1)return redirect()->to('/admin/audit');
        $rows=db_connect('reporting')->table('audit_log a')->select('a.*,u.nama AS pelaku')->join('pengguna u','u.id=a.pengguna_id','left')->where(['a.entitas'=>$entity,'a.entitas_id'=>$id])->orderBy('a.id','ASC')->get()->getResultArray();
        return view('admin/audit_timeline',['title'=>'Riwayat Dokumen','entity'=>$entity,'entityId'=>$id,'rows'=>$rows]);
    }
}
