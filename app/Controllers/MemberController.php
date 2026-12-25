<?php
declare(strict_types=1);
namespace App\Controllers;
use App\Libraries\AuthSecurity;
use App\Models\UserModel;
use CodeIgniter\HTTP\RedirectResponse;
class MemberController extends BaseController
{
    public function index()
    {
        
        return view('member/home',['title'=>'Akun Saya']);
    }
    /** Pesanan milik bawahan langsung dan tidak langsung pengguna ini (tanpa data pengguna lain). */
    public function team()
    {
        $db=db_connect();$me=(int)session('user_id');
        $ids=[];$frontier=[$me];
        while($frontier){$rows=$db->table('pengguna')->select('id')->whereIn('atasan_id',$frontier)->get()->getResultArray();$frontier=[];foreach($rows as $r){$rid=(int)$r['id'];if($rid!==$me&&!isset($ids[$rid])){$ids[$rid]=true;$frontier[]=$rid;}}}
        $orders=$ids?$db->table('pesanan p')->select('p.nomor,p.total,p.status,p.created_at,u.nama AS pemilik')->join('pengguna u','u.id=p.pengguna_id')->whereIn('p.pengguna_id',array_keys($ids))->orderBy('p.created_at','DESC')->limit(200)->get()->getResultArray():[];
        return view('member/team',['title'=>'Pesanan Tim','orders'=>$orders,'teamSize'=>count($ids)]);
    }
    public function privateData()
    {
        $vault=new \App\Libraries\SensitiveProfileData();$userId=(int)session('user_id');$values=[];
        foreach(['alamat_alternatif','catatan_pribadi','nomor_identitas'] as $field){try{$plain=$vault->read($userId,$field);}catch(\Throwable $e){$plain=null;}$values[$field]=$plain;}
        return view('member/private_data',['title'=>'Data Pribadi Terenkripsi','values'=>$values]);
    }
    public function savePrivateData(): RedirectResponse
    {
        $field=(string)$this->request->getPost('field');$value=trim((string)$this->request->getPost('nilai'));
        try{(new \App\Libraries\SensitiveProfileData())->save((int)session('user_id'),$field,$value);}catch(\Throwable $e){return redirect()->back()->with('error','Data tidak dapat disimpan: pilih kolom yang valid dan isi nilainya.');}
        db_connect()->table('audit_log')->insert(['pengguna_id'=>session('user_id'),'aksi'=>'private_data_saved','entitas'=>'data_pribadi_terenkripsi','data_baru'=>json_encode(['field'=>$field]),'terjadi_pada'=>date('Y-m-d H:i:s')]);
        return redirect()->to('/akun/data-pribadi')->with('success','Data pribadi disimpan terenkripsi.');
    }
    public function requestAnonymization(): RedirectResponse
    {
        $user=(new UserModel())->find((int)session('user_id'));$password=(string)$this->request->getPost('password');$confirmation=(string)$this->request->getPost('konfirmasi');
        if(!$user||!AuthSecurity::verifyPassword($password,(string)$user['password']))return redirect()->back()->with('error','Kata sandi tidak sesuai.');
        if($confirmation!=='HAPUS DATA')return redirect()->back()->with('error','Ketik HAPUS DATA untuk konfirmasi.');
        $db=db_connect();$requestedAt=date('Y-m-d H:i:s');$db->table('permintaan_hapus_data')->insert(['pengguna_id'=>(int)$user['id'],'status'=>'diproses','diajukan_pada'=>$requestedAt,'batas_waktu'=>date('Y-m-d H:i:s',time()+30*86400)]);$requestId=(int)$db->insertID();
        $erased=(new \App\Libraries\PersonalDataEraser())->erase((int)$user['id'],(int)$user['id']);$result=['ok'=>$erased['ok']?1:0,'pesan'=>$erased['pesan']];
        if(!(int)($result['ok']??0)){$db->table('permintaan_hapus_data')->where('id',$requestId)->update(['status'=>'ditolak','catatan'=>substr((string)($result['pesan']??'Ditolak'),0,255)]);return redirect()->back()->with('error',$result['pesan']??'Permintaan tidak dapat diproses.');}
        $db->table('permintaan_hapus_data')->where('id',$requestId)->update(['status'=>'selesai','selesai_pada'=>date('Y-m-d H:i:s')]);
        session()->destroy();return redirect()->to('/masuk')->with('success','Data pribadi telah dianonimkan. Catatan transaksi tetap disimpan sesuai kewajiban pencatatan.');
    }
    public function exportData()
    {
        $userId=(int)session('user_id');
        $db=db_connect();
        $db->table('permintaan_ekspor_data')->insert(['pengguna_id'=>$userId,'status'=>'diproses','created_at'=>date('Y-m-d H:i:s')]);
        $requestId=(int)$db->insertID();
        try {
            $payload=(new \App\Libraries\UserDataExport())->build($userId);
            $json=json_encode($payload,JSON_PRETTY_PRINT|JSON_UNESCAPED_UNICODE|JSON_THROW_ON_ERROR);
            $db->table('permintaan_ekspor_data')->where('id',$requestId)->update(['status'=>'selesai','selesai_pada'=>date('Y-m-d H:i:s'),'kedaluwarsa_pada'=>date('Y-m-d H:i:s',time()+86400)]);
            $db->table('audit_log')->insert(['pengguna_id'=>$userId,'aksi'=>'personal_data_exported','entitas'=>'pengguna','entitas_id'=>$userId,'data_baru'=>json_encode(['request_id'=>$requestId]),'terjadi_pada'=>date('Y-m-d H:i:s')]);
            return $this->response->setHeader('Content-Type','application/json; charset=utf-8')->setHeader('Content-Disposition','attachment; filename="toko-data-pribadi.json"')->setBody($json);
        } catch (\Throwable $e) {
            $db->table('permintaan_ekspor_data')->where('id',$requestId)->update(['status'=>'gagal']);
            log_message('error','Personal data export failed: '.$e->getMessage());
            return redirect()->to('/akun')->with('error','Ekspor data belum berhasil. Silakan coba kembali.');
        }
    }

    public function orders()
    {
        $db=db_connect();$result=$db->query('CALL sp_pesanan_member(?,?)',[(int)session('user_id'),50]);$orders=$result->getResultArray();
        return view('member/orders',['title'=>'Pesanan Saya','orders'=>$orders]);
    }
    public function security()
    {
        $userId=(int)session('user_id');
        $sessions=db_connect()->table('sesi_akun')->where('pengguna_id',$userId)->where('kedaluwarsa_pada >',date('Y-m-d H:i:s'))->orderBy('terakhir_aktif','DESC')->get()->getResultArray();
        $user=(new UserModel())->find($userId);
        $devices=db_connect()->table('perangkat_tepercaya')->where('pengguna_id',$userId)->orderBy('terakhir_dipakai','DESC')->get()->getResultArray();
        $history=db_connect()->table('riwayat_login')->where('pengguna_id',$userId)->orderBy('id','DESC')->limit(20)->get()->getResultArray();
        return view('member/security',['title'=>'Keamanan Akun','loginHistory'=>$history,'sessions'=>$sessions,'devices'=>$devices,'twoFactorEnabled'=>!empty($user['two_factor_secret']),'setupSecret'=>session('totp_setup_secret')]);
    }
    public function startTwoFactor(): RedirectResponse
    {
        session()->set('totp_setup_secret',AuthSecurity::generateTotpSecret());
        return redirect()->to('/akun/keamanan')->with('success','Secret dibuat. Tambahkan ke aplikasi authenticator, lalu masukkan kode untuk mengaktifkan.');
    }
    public function enableTwoFactor(): RedirectResponse
    {
        $secret=(string)session('totp_setup_secret');$code=trim((string)$this->request->getPost('kode'));
        if($secret===''||!AuthSecurity::verifyTotpOnce((int)session('user_id'),$secret,$code))return redirect()->back()->with('error','Kode TOTP tidak valid atau sudah dipakai.');
        (new UserModel())->update((int)session('user_id'),['two_factor_secret'=>AuthSecurity::encryptTotpSecret($secret)]);
        session()->remove('totp_setup_secret');
        db_connect()->table('audit_log')->insert(['pengguna_id'=>session('user_id'),'aksi'=>'two_factor_enabled','entitas'=>'pengguna','entitas_id'=>session('user_id'),'terjadi_pada'=>date('Y-m-d H:i:s')]);
        \App\Libraries\SecurityNotifier::notify((int)session('user_id'),'Verifikasi dua langkah diaktifkan','Verifikasi dua langkah pada akun Anda telah diaktifkan. Bila ini bukan Anda, segera ganti kata sandi dan hubungi pengelola.');
        return redirect()->to('/akun/keamanan')->with('success','Verifikasi dua langkah berhasil diaktifkan.');
    }
    public function disableTwoFactor(): RedirectResponse
    {
        $user=(new UserModel())->find((int)session('user_id'));
        if(!$user||!AuthSecurity::verifyPassword((string)$this->request->getPost('password'),(string)$user['password']))return redirect()->back()->with('error','Kata sandi tidak sesuai.');
        (new UserModel())->update((int)$user['id'],['two_factor_secret'=>null]);
        db_connect()->table('perangkat_tepercaya')->where('pengguna_id',$user['id'])->delete();
        $this->response->deleteCookie('toko_trusted_device');
        db_connect()->table('audit_log')->insert(['pengguna_id'=>$user['id'],'aksi'=>'two_factor_disabled','entitas'=>'pengguna','entitas_id'=>$user['id'],'terjadi_pada'=>date('Y-m-d H:i:s')]);
        \App\Libraries\SecurityNotifier::notify((int)$user['id'],'Verifikasi dua langkah dinonaktifkan','Verifikasi dua langkah pada akun Anda telah dinonaktifkan.');
        return redirect()->to('/akun/keamanan')->with('success','Verifikasi dua langkah dinonaktifkan.');
    }

    public function trustDevice(): RedirectResponse
    {
        $user=(new UserModel())->find((int)session('user_id'));
        if(!$user||empty($user['two_factor_secret']))return redirect()->back()->with('error','Aktifkan 2FA sebelum mempercayai perangkat.');
        try{$secret=AuthSecurity::decryptTotpSecret((string)$user['two_factor_secret']);}catch(\Throwable $e){return redirect()->back()->with('error','Secret 2FA tidak dapat dibaca.');}
        if(!AuthSecurity::verifyTotpOnce((int)$user['id'],$secret,trim((string)$this->request->getPost('kode'))))return redirect()->back()->with('error','Kode 2FA tidak valid atau sudah dipakai.');
        $token=AuthSecurity::createToken();$now=date('Y-m-d H:i:s');
        $devDb=db_connect();$devDb->table('perangkat_tepercaya')->insert(['pengguna_id'=>$user['id'],'token_hash'=>AuthSecurity::hashToken($token),'nama_perangkat'=>substr((string)$this->request->getUserAgent(),0,190),'terakhir_dipakai'=>$now,'kedaluwarsa_pada'=>date('Y-m-d H:i:s',time()+30*86400),'created_at'=>$now]);$newDeviceId=(int)$devDb->insertID();
        $devDb->table('sesi_akun')->where(['pengguna_id'=>$user['id'],'session_hash'=>hash('sha256',session_id())])->update(['perangkat_id'=>$newDeviceId]);
        \App\Libraries\SecurityNotifier::notify((int)$user['id'],'Perangkat baru dipercaya','Sebuah perangkat baru ('.substr((string)$this->request->getUserAgent(),0,80).') ditambahkan ke daftar perangkat tepercaya akun Anda. Cabut dari halaman Keamanan bila Anda tidak mengenalinya.');
        $this->response->setCookie('toko_trusted_device',$token,30*86400,'','/','',$this->request->isSecure(),true,'Lax');
        return redirect()->to('/akun/keamanan')->with('success','Perangkat ini dipercaya selama 30 hari.');
    }
    public function revokeTrustedDevice(int $id): RedirectResponse
    {
        $userId=(int)session('user_id');$db=db_connect();$device=$db->table('perangkat_tepercaya')->where(['id'=>$id,'pengguna_id'=>$userId])->get()->getRowArray();
        if(!$device)return redirect()->back()->with('error','Perangkat tidak ditemukan.');
        $cookie=(string)$this->request->getCookie('toko_trusted_device');$db->table('sesi_akun')->where(['pengguna_id'=>$userId,'perangkat_id'=>$id])->delete();$db->table('perangkat_tepercaya')->where('id',$id)->delete();
        if($cookie!==''&&hash_equals((string)$device['token_hash'],AuthSecurity::hashToken($cookie)))$this->response->deleteCookie('toko_trusted_device');
        return redirect()->to('/akun/keamanan')->with('success','Perangkat tepercaya dicabut.');
    }
}
