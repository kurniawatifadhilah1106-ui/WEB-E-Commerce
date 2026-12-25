<?php
declare(strict_types=1);
namespace App\Controllers;
use App\Libraries\AuthSecurity;
use App\Libraries\TrustedDevice;
use App\Models\UserModel;
use CodeIgniter\HTTP\RedirectResponse;
class GoogleAuthController extends BaseController
{
    public function start(string $mode='login'): RedirectResponse
    {
        $config=config('Google');
        if($config->clientId===''||$config->clientSecret==='')return redirect()->to('/masuk')->with('error','Google OAuth belum dikonfigurasi.');
        if(!in_array($mode,['login','link'],true))$mode='login';
        if($mode==='link'&&!session('authenticated'))return redirect()->to('/masuk');
        $state=AuthSecurity::createToken(24);session()->set(['google_oauth_state'=>$state,'google_oauth_mode'=>$mode]);
        $query=http_build_query(['client_id'=>$config->clientId,'redirect_uri'=>$config->redirectUri,'response_type'=>'code','scope'=>'openid email profile','state'=>$state,'prompt'=>'select_account']);
        return redirect()->to('https://accounts.google.com/o/oauth2/v2/auth?'.$query);
    }

    public function callback(): RedirectResponse
    {
        $state=(string)$this->request->getGet('state');$expected=(string)session('google_oauth_state');$mode=(string)session('google_oauth_mode');
        session()->remove(['google_oauth_state','google_oauth_mode']);
        if($state===''||$expected===''||!hash_equals($expected,$state))return redirect()->to('/masuk')->with('error','State OAuth tidak valid. Ulangi proses Google.');
        $code=(string)$this->request->getGet('code');if($code==='')return redirect()->to('/masuk')->with('error','Google membatalkan proses masuk.');
        $config=config('Google');$tokenData=$this->postForm('https://oauth2.googleapis.com/token',['code'=>$code,'client_id'=>$config->clientId,'client_secret'=>$config->clientSecret,'redirect_uri'=>$config->redirectUri,'grant_type'=>'authorization_code']);
        if(empty($tokenData['access_token']))return redirect()->to('/masuk')->with('error','Google OAuth gagal memperoleh access token.');
        $profile=$this->getJson('https://openidconnect.googleapis.com/v1/userinfo',(string)$tokenData['access_token']);
        if(empty($profile['sub'])||empty($profile['email'])||!filter_var($profile['email'],FILTER_VALIDATE_EMAIL)||!in_array($profile['email_verified']??false,[true,'true',1,'1'],true))return redirect()->to('/masuk')->with('error','Google tidak memberikan email terverifikasi.');
        $db=db_connect();$external=$db->table('identitas_eksternal')->where(['penyedia'=>'google','id_penyedia'=>(string)$profile['sub']])->get()->getRowArray();
        if($mode==='link'){
            $userId=(int)session('user_id');if(!$userId)return redirect()->to('/masuk');
            if($external&&((int)$external['pengguna_id']!==$userId))return redirect()->to('/akun/keamanan')->with('error','Akun Google sudah terhubung ke akun Toko Online lain.');
            if(!$external)$db->table('identitas_eksternal')->insert(['pengguna_id'=>$userId,'penyedia'=>'google','id_penyedia'=>(string)$profile['sub'],'email'=>strtolower((string)$profile['email']),'created_at'=>date('Y-m-d H:i:s'),'updated_at'=>date('Y-m-d H:i:s')]);
            $db->table('audit_log')->insert(['pengguna_id'=>$userId,'aksi'=>'google_identity_linked','entitas'=>'identitas_eksternal','entitas_id'=>$external['id']??$db->insertID(),'terjadi_pada'=>date('Y-m-d H:i:s')]);
            return redirect()->to('/akun/keamanan')->with('success','Akun Google berhasil dihubungkan.');
        }
        if($external){$user=(new UserModel())->find((int)$external['pengguna_id']);if(!$user||!(int)$user['aktif'])return redirect()->to('/masuk')->with('error','Akun Toko Online tidak aktif.');return $this->finishLogin($user);}
        $email=strtolower((string)$profile['email']);
        $existing=(new UserModel())->where('email',$email)->first();
        if($existing)return redirect()->to('/masuk')->with('error','Email Google sudah terdaftar. Masuk dengan sandi, lalu hubungkan Google dari Keamanan Akun.');
        $users=new UserModel();$users->insert(['nama'=>substr((string)($profile['name']??$email),0,150),'email'=>$email,'password'=>AuthSecurity::hashPassword(AuthSecurity::createToken()),'kata_sandi_diatur'=>0,'peran'=>'member','aktif'=>1,'gagal_login'=>0,'email_verified_at'=>date('Y-m-d H:i:s')]);
        $userId=(int)$users->getInsertID();$role=$db->table('peran')->select('id')->where('kode','member')->get()->getRowArray();if($role)$db->query('INSERT IGNORE INTO pengguna_peran(pengguna_id,peran_id) VALUES(?,?)',[$userId,(int)$role['id']]);
        $db->table('identitas_eksternal')->insert(['pengguna_id'=>$userId,'penyedia'=>'google','id_penyedia'=>(string)$profile['sub'],'email'=>$email,'created_at'=>date('Y-m-d H:i:s'),'updated_at'=>date('Y-m-d H:i:s')]);
        $user=$users->find($userId);return $this->finishLogin($user);
    }

    public function unlink(): RedirectResponse
    {
        $userId=(int)session('user_id');$provider='google';$password=(string)$this->request->getPost('password');$user=(new UserModel())->find($userId);
        if(!$user)return redirect()->back()->with('error','Akun tidak ditemukan.');
        $identity=db_connect()->table('identitas_eksternal')->where(['pengguna_id'=>$userId,'penyedia'=>$provider])->get()->getRowArray();
        if(!$identity)return redirect()->back()->with('error','Akun Google belum terhubung.');
        $remaining=db_connect()->table('identitas_eksternal')->where('pengguna_id',$userId)->countAllResults();
        if($remaining<=1&&!(int)$user['kata_sandi_diatur'])return redirect()->back()->with('error','Akun Google ini adalah satu-satunya cara masuk Anda dan Anda belum memiliki kata sandi Toko Online. Atur kata sandi dulu lewat menu Lupa kata sandi, lalu lepas akun Google agar Anda tidak kehilangan akses.');
        if(!AuthSecurity::verifyPassword($password,(string)$user['password']))return redirect()->back()->with('error','Kata sandi Toko Online tidak sesuai.');
        db_connect()->table('identitas_eksternal')->where('id',$identity['id'])->delete();
        db_connect()->table('audit_log')->insert(['pengguna_id'=>$userId,'aksi'=>'google_identity_unlinked','entitas'=>'identitas_eksternal','entitas_id'=>$identity['id'],'terjadi_pada'=>date('Y-m-d H:i:s')]);
        return redirect()->to('/akun/keamanan')->with('success','Akun Google berhasil dilepas.');
    }

    private function finishLogin(array $user): RedirectResponse
    {
        if(!empty($user['two_factor_secret'])&&!TrustedDevice::isTrusted((int)$user['id'],$this->request->getCookie('toko_trusted_device'))){session()->remove('pending_2fa_attempts');session()->set('pending_2fa_user_id',(int)$user['id']);return redirect()->to('/masuk/2fa');}
        session()->regenerate(true);session()->set(['user_id'=>(int)$user['id'],'user_name'=>$user['nama'],'user_role'=>$user['peran'],'authenticated'=>true]);
        $now=date('Y-m-d H:i:s');db_connect()->table('sesi_akun')->insert(['pengguna_id'=>$user['id'],'session_hash'=>hash('sha256',session_id()),'perangkat'=>substr((string)$this->request->getUserAgent(),0,255),'ip_address'=>$this->request->getIPAddress(),'terakhir_aktif'=>$now,'kedaluwarsa_pada'=>date('Y-m-d H:i:s',time()+7200),'created_at'=>$now]);
        db_connect()->table('riwayat_login')->insert(['pengguna_id'=>$user['id'],'identitas'=>$user['email'],'ip_address'=>$this->request->getIPAddress(),'user_agent'=>substr((string)$this->request->getUserAgent(),0,255),'berhasil'=>1,'terjadi_pada'=>$now]);
        return redirect()->to($user['peran']==='member'?'/akun':'/admin');
    }
    private function postForm(string $url,array $fields): array
    {
        if(!function_exists('curl_init'))return [];$ch=curl_init($url);curl_setopt_array($ch,[CURLOPT_POST=>true,CURLOPT_POSTFIELDS=>http_build_query($fields),CURLOPT_RETURNTRANSFER=>true,CURLOPT_TIMEOUT=>12,CURLOPT_HTTPHEADER=>['Accept: application/json']]);$body=curl_exec($ch);$status=(int)curl_getinfo($ch,CURLINFO_HTTP_CODE);curl_close($ch);if($body===false||$status<200||$status>=300)return []; $data=json_decode((string)$body,true);return is_array($data)?$data:[];
    }
    private function getJson(string $url,string $accessToken): array
    {
        if(!function_exists('curl_init'))return [];$ch=curl_init($url);curl_setopt_array($ch,[CURLOPT_RETURNTRANSFER=>true,CURLOPT_TIMEOUT=>12,CURLOPT_HTTPHEADER=>['Authorization: Bearer '.$accessToken,'Accept: application/json']]);$body=curl_exec($ch);$status=(int)curl_getinfo($ch,CURLINFO_HTTP_CODE);curl_close($ch);if($body===false||$status<200||$status>=300)return []; $data=json_decode((string)$body,true);return is_array($data)?$data:[];
    }
}
