<?php
declare(strict_types=1);
namespace App\Controllers;
use CodeIgniter\HTTP\RedirectResponse;
class AccessController extends BaseController
{
    public function index()
    {
        $db=db_connect();
        return view('admin/access',['title'=>'Peran dan Hak Akses','roles'=>$db->table('peran')->orderBy('nama')->get()->getResultArray(),'permissions'=>$db->table('izin')->orderBy('kode')->get()->getResultArray(),'users'=>$db->query('SELECT u.id,u.nama,u.email,u.peran,u.aktif,(SELECT MAX(l.terjadi_pada) FROM riwayat_login l WHERE l.pengguna_id=u.id AND l.berhasil=1) AS terakhir_masuk,(SELECT GROUP_CONCAT(r.nama ORDER BY r.nama SEPARATOR \', \') FROM pengguna_peran pp JOIN peran r ON r.id=pp.peran_id WHERE pp.pengguna_id=u.id) AS peran_daftar FROM pengguna u WHERE u.deleted_at IS NULL ORDER BY u.nama LIMIT 100')->getResultArray(),'temporary'=>$db->query('SELECT t.*,i.kode,u.nama FROM izin_sementara t JOIN izin i ON i.id=t.izin_id JOIN pengguna u ON u.id=t.pengguna_id WHERE t.berakhir_pada>NOW() ORDER BY t.id DESC LIMIT 50')->getResultArray(),'requests'=>$db->table('persetujuan_perubahan')->where('jenis','perubahan_hak_akses')->where('status','menunggu')->orderBy('created_at','ASC')->get()->getResultArray(),'reviews'=>$db->table('tinjauan_hak_akses')->orderBy('ditinjau_pada','DESC')->limit(30)->get()->getResultArray()]);
    }
    public function requestForm()
    {
        $db=db_connect();return view('admin/access_request',['title'=>'Ajukan Perubahan Hak Akses','roles'=>$db->table('peran')->orderBy('nama')->get()->getResultArray(),'permissions'=>$db->table('izin')->orderBy('kode')->get()->getResultArray()]);
    }
    public function requestPermissionChange(): RedirectResponse
    {
        $role=(int)$this->request->getPost('peran_id');$permission=(int)$this->request->getPost('izin_id');$action=(string)$this->request->getPost('aksi');
        if(!in_array($action,['beri','cabut'],true))return redirect()->back()->with('error','Aksi tidak valid.');
        $db=db_connect();$r=$db->table('peran')->where('id',$role)->get()->getRowArray();$i=$db->table('izin')->where('id',$permission)->get()->getRowArray();if(!$r||!$i)return redirect()->back()->with('error','Peran atau izin tidak ditemukan.');
        $db->table('persetujuan_perubahan')->insert(['pemohon_id'=>session('user_id'),'jenis'=>'perubahan_hak_akses','referensi_id'=>$role,'payload'=>json_encode(['aksi'=>$action,'peran_id'=>$role,'izin_id'=>$permission]),'status'=>'menunggu','created_at'=>date('Y-m-d H:i:s'),'updated_at'=>date('Y-m-d H:i:s')]);
        $this->auditAccess('access_change_requested',['role_id'=>$role,'permission_id'=>$permission,'action'=>$action]);return redirect()->to('/admin/akses/permintaan')->with('success','Permintaan dikirim untuk persetujuan Admin Utama.');
    }
    public function reviewPermissionChange(int $id): RedirectResponse
    {
        $db=db_connect();$request=$db->table('persetujuan_perubahan')->where(['id'=>$id,'jenis'=>'perubahan_hak_akses','status'=>'menunggu'])->get()->getRowArray();
        if(!$request)return redirect()->back()->with('error','Permintaan tidak ditemukan atau sudah diproses.');
        if((int)$request['pemohon_id']===(int)session('user_id'))return redirect()->back()->with('error','Pemisahan tugas: pemohon tidak boleh menyetujui permintaannya sendiri.');
        $decision=(string)$this->request->getPost('keputusan');$reason=trim((string)$this->request->getPost('alasan'));if(!in_array($decision,['setujui','tolak'],true)||mb_strlen($reason)<5)return redirect()->back()->with('error','Keputusan tidak valid atau alasan minimal 5 karakter.');
        $payload=json_decode((string)$request['payload'],true);$role=(int)($payload['peran_id']??0);$permission=(int)($payload['izin_id']??0);$action=(string)($payload['aksi']??'');
        $db->transBegin();
        try{$okDecision=$db->table('keputusan_dokumen')->insert(['jenis'=>'perubahan_hak','dokumen_id'=>$id,'tingkat'=>1,'keputusan'=>$decision==='setujui'?'setuju':'tolak','alasan'=>$reason,'pelaku_id'=>session('user_id'),'created_at'=>date('Y-m-d H:i:s')]);}catch(\Throwable $e){$okDecision=false;}
        if(!$okDecision){$db->transRollback();return redirect()->back()->with('error','Keputusan ditolak oleh aturan pemisahan tugas.');}
        if($decision==='setujui'){
            if($action==='beri')$db->query('INSERT IGNORE INTO peran_izin(peran_id,izin_id) VALUES(?,?)',[$role,$permission]);
            else $db->table('peran_izin')->where(['peran_id'=>$role,'izin_id'=>$permission])->delete();
        }
        $db->table('persetujuan_perubahan')->where('id',$id)->update(['penyetuju_id'=>session('user_id'),'status'=>$decision==='setujui'?'disetujui':'ditolak','alasan'=>$reason,'updated_at'=>date('Y-m-d H:i:s')]);
        $db->table('audit_log')->insert(['pengguna_id'=>session('user_id'),'aksi'=>$decision==='setujui'?'access_change_approved':'access_change_rejected','entitas'=>'persetujuan_perubahan','entitas_id'=>$id,'data_baru'=>json_encode(['payload'=>$payload,'alasan'=>$reason]),'terjadi_pada'=>date('Y-m-d H:i:s')]);
        if($db->transStatus()===false){$db->transRollback();return redirect()->back()->with('error','Keputusan gagal disimpan.');}$db->transCommit();return redirect()->to('/admin/akses')->with('success','Permintaan berhasil diproses.');
    }
    public function grantTemporaryPermission(): RedirectResponse
    {
        $user=(int)$this->request->getPost('pengguna_id');$permission=(int)$this->request->getPost('izin_id');$start=strtotime((string)$this->request->getPost('berlaku_mulai'));$end=strtotime((string)$this->request->getPost('berakhir_pada'));
        if(!$start||!$end||$end<=$start||$end-$start>30*86400)return redirect()->back()->with('error','Rentang izin harus valid dan maksimal 30 hari.');
        $db=db_connect();if(!$db->table('pengguna')->where('id',$user)->countAllResults()||!$db->table('izin')->where('id',$permission)->countAllResults())return redirect()->back()->with('error','Pengguna atau izin tidak ditemukan.');
        $db->table('izin_sementara')->insert(['pengguna_id'=>$user,'izin_id'=>$permission,'berlaku_mulai'=>date('Y-m-d H:i:s',$start),'berakhir_pada'=>date('Y-m-d H:i:s',$end)]);
        $this->auditAccess('temporary_permission_granted',['user_id'=>$user,'permission_id'=>$permission,'starts'=>date('c',$start),'ends'=>date('c',$end)]);return redirect()->to('/admin/akses')->with('success','Izin sementara diberikan.');
    }
    public function recordAccessReview(int $userId): RedirectResponse
    {
        $result=(string)$this->request->getPost('hasil');$note=trim((string)$this->request->getPost('catatan'));
        if(!in_array($result,['pertahankan','cabut','sesuai','perlu_perubahan'],true))return redirect()->back()->with('error','Hasil tinjauan tidak valid.');
        $db=db_connect();$target=$db->table('pengguna')->where('id',$userId)->get()->getRowArray();if(!$target)return redirect()->back()->with('error','Pengguna tidak ditemukan.');
        if($result==='cabut'&&($target['peran']==='admin_utama'||$userId===(int)session('user_id')))return redirect()->back()->with('error','Hak Admin Utama atau hak Anda sendiri tidak dapat dicabut lewat tinjauan.');
        $now=date('Y-m-d H:i:s');$db->transBegin();
        if($result==='cabut'){
            $db->query("DELETE pp FROM pengguna_peran pp JOIN peran r ON r.id=pp.peran_id WHERE pp.pengguna_id=? AND r.kode<>'member'",[$userId]);
            $db->table('izin_sementara')->where('pengguna_id',$userId)->where('berakhir_pada >',$now)->update(['berakhir_pada'=>$now]);
            $db->table('pengguna')->where('id',$userId)->update(['peran'=>'member','updated_at'=>$now]);
        }
        $db->table('tinjauan_hak_akses')->insert(['pengguna_id'=>$userId,'reviewer_id'=>session('user_id'),'hasil'=>$result,'catatan'=>$note,'ditinjau_pada'=>$now,'tinjau_berikutnya'=>date('Y-m-d H:i:s',time()+90*86400),'created_at'=>$now]);
        $this->auditAccess($result==='cabut'?'access_review_revoked':'access_review_recorded',['user_id'=>$userId,'result'=>$result,'note'=>$note]);
        if($db->transStatus()===false){$db->transRollback();return redirect()->back()->with('error','Tinjauan gagal disimpan.');}$db->transCommit();
        return redirect()->to('/admin/akses')->with('success',$result==='cabut'?'Hak akses pengguna dicabut dan tinjauan dicatat.':'Tinjauan akses dicatat.');
    }
    public function revokeTemporaryPermission(int $id): RedirectResponse
    {
        $db=db_connect();$row=$db->table('izin_sementara')->where('id',$id)->where('berakhir_pada >',date('Y-m-d H:i:s'))->get()->getRowArray();
        if(!$row)return redirect()->back()->with('error','Izin sementara tidak ditemukan atau sudah berakhir.');
        $db->table('izin_sementara')->where('id',$id)->update(['berakhir_pada'=>date('Y-m-d H:i:s')]);
        $this->auditAccess('temporary_permission_revoked',['id'=>$id,'user_id'=>$row['pengguna_id'],'permission_id'=>$row['izin_id']]);return redirect()->to('/admin/akses')->with('success','Izin sementara dicabut.');
    }

    public function saveRole(): RedirectResponse
    {
        $name=trim((string)$this->request->getPost('nama'));$code=strtolower(trim((string)$this->request->getPost('kode')));$parent=(int)$this->request->getPost('parent_id');
        if(!preg_match('/^[a-z][a-z0-9_]{1,59}$/',$code)||mb_strlen($name)<2)return redirect()->back()->with('error','Kode atau nama peran tidak valid.');
        $db=db_connect();$id=(int)$this->request->getPost('id');
        if($parent){
            $p=$db->table('peran')->where('id',$parent)->get()->getRowArray();if(!$p||$p['kode']===$code||($id&&$parent===$id))return redirect()->back()->with('error','Peran induk tidak valid.');
            $cursor=$parent;$visited=[];
            while($cursor){if($cursor===$id&&$id>0)return redirect()->back()->with('error','Relasi induk akan membentuk siklus.');if(isset($visited[$cursor]))return redirect()->back()->with('error','Hierarki peran yang dipilih sudah memiliki siklus.');$visited[$cursor]=true;$node=$db->table('peran')->select('parent_id')->where('id',$cursor)->get()->getRowArray();$cursor=(int)($node['parent_id']??0);}
        }
        $data=['kode'=>$code,'nama'=>$name,'parent_id'=>$parent?:null,'updated_at'=>date('Y-m-d H:i:s')];
        if($id)$db->table('peran')->where('id',$id)->update($data);else{$data['created_at']=date('Y-m-d H:i:s');$db->table('peran')->insert($data);$id=(int)$db->insertID();}
        $this->auditAccess('role_saved',['role_id'=>$id,'kode'=>$code]);return redirect()->to('/admin/akses')->with('success','Peran disimpan.');
    }
    public function grantPermission(): RedirectResponse
    {
        $role=(int)$this->request->getPost('peran_id');$permission=(int)$this->request->getPost('izin_id');$grant=(string)$this->request->getPost('aksi')==='beri';$db=db_connect();
        $exists=$db->table('peran')->where('id',$role)->countAllResults()&&$db->table('izin')->where('id',$permission)->countAllResults();if(!$exists)return redirect()->back()->with('error','Peran atau izin tidak ditemukan.');
        if($grant)$db->query('INSERT IGNORE INTO peran_izin(peran_id,izin_id) VALUES(?,?)',[$role,$permission]);else$db->table('peran_izin')->where(['peran_id'=>$role,'izin_id'=>$permission])->delete();
        $this->auditAccess($grant?'permission_granted':'permission_revoked',['role_id'=>$role,'permission_id'=>$permission]);return redirect()->to('/admin/akses')->with('success','Hak akses diperbarui.');
    }
    public function assignRole(): RedirectResponse
    {
        $user=(int)$this->request->getPost('pengguna_id');$role=(int)$this->request->getPost('peran_id');$db=db_connect();
        $u=$db->table('pengguna')->where('id',$user)->get()->getRowArray();$r=$db->table('peran')->where('id',$role)->get()->getRowArray();if(!$u||!$r)return redirect()->back()->with('error','Pengguna atau peran tidak ditemukan.');
        $db->query('INSERT IGNORE INTO pengguna_peran(pengguna_id,peran_id) VALUES(?,?)',[$user,$role]);
        $db->table('pengguna')->where('id',$user)->update(['peran'=>$r['kode'],'updated_at'=>date('Y-m-d H:i:s')]);
        $this->auditAccess('role_assigned',['user_id'=>$user,'role_id'=>$role]);return redirect()->to('/admin/akses')->with('success','Peran diberikan.');
    }
    public function revokeRole(): RedirectResponse
    {
        $user=(int)$this->request->getPost('pengguna_id');$role=(int)$this->request->getPost('peran_id');$db=db_connect();
        $r=$db->table('peran')->where('id',$role)->get()->getRowArray();
        if(!$r||!$db->table('pengguna')->where('id',$user)->countAllResults())return redirect()->back()->with('error','Pengguna atau peran tidak ditemukan.');
        if($user===(int)session('user_id')&&$r['kode']==='admin_utama')return redirect()->back()->with('error','Admin Utama tidak boleh mencabut peran dirinya sendiri.');
        $db->transBegin();
        $db->table('pengguna_peran')->where(['pengguna_id'=>$user,'peran_id'=>$role])->delete();
        $remaining=$db->table('pengguna_peran pp')->select('r.kode')->join('peran r','r.id=pp.peran_id')->where('pp.pengguna_id',$user)->orderBy('r.id')->get()->getResultArray();
        $current=$db->table('pengguna')->select('peran')->where('id',$user)->get()->getRowArray();
        if(($current['peran']??'')===$r['kode'])$db->table('pengguna')->where('id',$user)->update(['peran'=>$remaining[0]['kode']??'member','updated_at'=>date('Y-m-d H:i:s')]);
        $db->transCommit();
        $this->auditAccess('role_revoked',['user_id'=>$user,'role_id'=>$role]);return redirect()->to('/admin/akses')->with('success','Peran dicabut.');
    }
    public function savePermission(): RedirectResponse
    {
        $code=strtolower(trim((string)$this->request->getPost('kode')));$name=trim((string)$this->request->getPost('nama'));
        if(!preg_match('/^[a-z][a-z0-9_]*(\.[a-z][a-z0-9_]*)+$/',$code)||mb_strlen($code)>100||mb_strlen($name)<3)return redirect()->back()->with('error','Kode izin harus berformat modul.aksi (huruf kecil) dan nama minimal 3 karakter.');
        $db=db_connect();if($db->table('izin')->where('kode',$code)->countAllResults())return redirect()->back()->with('error','Kode izin sudah ada.');
        $cols=array_column($db->getFieldData('izin'),'name');$row=['kode'=>$code,'nama'=>$name];if(in_array('created_at',$cols,true))$row['created_at']=date('Y-m-d H:i:s');if(in_array('updated_at',$cols,true))$row['updated_at']=date('Y-m-d H:i:s');
        $db->table('izin')->insert($row);$this->auditAccess('permission_created',['kode'=>$code]);return redirect()->to('/admin/akses')->with('success','Izin baru ditambahkan.');
    }
    private function auditAccess(string $action,array $detail):void
    {
        db_connect()->table('perubahan_hak_akses')->insert(['pelaku_id'=>session('user_id'),'aksi'=>$action,'detail'=>json_encode($detail,JSON_UNESCAPED_UNICODE),'created_at'=>date('Y-m-d H:i:s')]);
        db_connect()->table('audit_log')->insert(['pengguna_id'=>session('user_id'),'aksi'=>$action,'entitas'=>'hak_akses','entitas_id'=>$detail['role_id']??$detail['user_id']??null,'data_baru'=>json_encode($detail),'terjadi_pada'=>date('Y-m-d H:i:s')]);
    }
}
