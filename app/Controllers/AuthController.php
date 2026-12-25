<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Libraries\AuthSecurity;
use App\Libraries\TrustedDevice;
use App\Models\UserModel;
use CodeIgniter\HTTP\RedirectResponse;

class AuthController extends BaseController
{
    private const MAX_LOGIN_FAILURES = 5;
    private const LOCK_MINUTES = 15;

    public function loginForm()
    {
        return view('auth/login', ['title' => 'Masuk - Toko Online']);
    }

    public function registerForm()
    {
        return view('auth/register', ['title' => 'Daftar - Toko Online']);
    }

    public function register(): RedirectResponse
    {
        $name = trim((string) $this->request->getPost('nama'));
        $email = strtolower(trim((string) $this->request->getPost('email')));
        $password = (string) $this->request->getPost('password');

        $rules = [
            'nama' => 'required|min_length[3]|max_length[150]',
            'email' => 'required|valid_email|max_length[190]|is_unique[pengguna.email]',
            'password' => 'required|max_length[255]',
            'password_confirm' => 'required|matches[password]',
            'setuju_privasi' => 'required',
        ];

        if (! $this->validate($rules)) {
            return redirect()->back()->withInput()->with('errors', $this->validator->getErrors());
        }

        $passwordErrors = AuthSecurity::passwordErrors($password);
        if ($passwordErrors !== []) {
            return redirect()->back()->withInput()->with('errors', ['password' => implode(' ', $passwordErrors)]);
        }

        $users = new UserModel();
        $users->insert([
            'nama' => $name,
            'email' => $email,
            'password' => AuthSecurity::hashPassword($password),
            'peran' => 'member',
            'aktif' => 1,
            'gagal_login' => 0,
        ]);
        $newUserId = (int) $users->getInsertID();
        $db = db_connect();
        $memberRole = $db->table('peran')->select('id')->where('kode', 'member')->get()->getRowArray();
        if ($memberRole) $db->query('INSERT IGNORE INTO pengguna_peran(pengguna_id,peran_id) VALUES(?,?)', [$newUserId, (int) $memberRole['id']]);
        $db->table('persetujuan_privasi')->insert(['pengguna_id'=>$newUserId,'jenis'=>'kebijakan_privasi','versi'=>AuthSecurity::PRIVACY_POLICY_VERSION,'disetujui_pada'=>date('Y-m-d H:i:s')]);
        $verifyToken = AuthSecurity::createToken();
        $db->table('token_verifikasi_surel')->insert(['pengguna_id'=>$newUserId,'token_hash'=>AuthSecurity::hashToken($verifyToken),'kedaluwarsa_pada'=>date('Y-m-d H:i:s',time()+86400),'created_at'=>date('Y-m-d H:i:s')]);
        $this->sendMail($email,'Verifikasi email Toko Online','<p>Verifikasi email untuk mengaktifkan akun Toko Online:</p><p><a href="'.esc(site_url('verifikasi-email/'.$verifyToken)).'">Verifikasi email</a></p><p>Tautan berlaku 24 jam.</p>','verifikasi pengguna ID '.$newUserId);

        return redirect()->to('/masuk')->with('success', 'Pendaftaran berhasil. Periksa email untuk verifikasi sebelum masuk.');
    }

    public function login(): RedirectResponse
    {
        if (! $this->validate([
            'identity' => 'required|max_length[190]',
            'password' => 'required|min_length[1]|max_length[255]',
        ])) {
            return redirect()->back()->withInput()->with('errors', $this->validator->getErrors());
        }

        $identity = trim((string) $this->request->getPost('identity'));
        $password = (string) $this->request->getPost('password');
        $users = new UserModel();
        $user = $users->findLoginIdentity($identity);
        $now = date('Y-m-d H:i:s');
        $db = db_connect();

        $locked = $user
            && ! empty($user['terkunci_sampai'])
            && strtotime((string) $user['terkunci_sampai']) > time();

        $passwordOk = $user
            && ! empty($user['password'])
            && AuthSecurity::verifyPassword($password, (string) $user['password']);

        $emailVerified = $user && ($user['peran'] !== 'member' || !empty($user['email_verified_at']));
        $ok = $user && (bool) $user['aktif'] && ! $locked && $passwordOk && $emailVerified;
        $trusted = $ok && !empty($user['two_factor_secret']) ? TrustedDevice::isTrusted((int)$user['id'], $this->request->getCookie('toko_trusted_device')) : false;

        $db->table('riwayat_login')->insert([
            'pengguna_id' => $user['id'] ?? null,
            'identitas' => $identity,
            'ip_address' => $this->request->getIPAddress(),
            'user_agent' => substr((string) $this->request->getUserAgent(), 0, 255),
            'berhasil' => ($ok && (empty($user['two_factor_secret']) || $trusted)) ? 1 : 0,
            'terjadi_pada' => $now,
        ]);

        if (! $ok) {
            if ($user && (bool) $user['aktif'] && ! $locked && !$passwordOk) {
                $failures = (int) ($user['gagal_login'] ?? 0) + 1;
                $updates = ['gagal_login' => $failures];
                if ($failures >= self::MAX_LOGIN_FAILURES) {
                    $updates['terkunci_sampai'] = date('Y-m-d H:i:s', time() + self::LOCK_MINUTES * 60);
                    $updates['gagal_login'] = 0;
                    $db->table('notifikasi')->insert(['pengguna_id'=>$user['id'],'judul'=>'Akun dikunci sementara','isi'=>'Terlalu banyak percobaan masuk gagal. Jika bukan Anda, segera ganti kata sandi.','created_at'=>$now]);
                    $this->sendMail((string)$user['email'],'Pemberitahuan keamanan Toko Online','<p>Akun Anda dikunci sementara setelah terlalu banyak percobaan masuk gagal. Jika bukan Anda, segera atur ulang kata sandi.</p>','peringatan keamanan pengguna ID '.$user['id']);
                }
                $users->update((int) $user['id'], $updates);
            }

            $message = $locked
                ? 'Akun terkunci sementara. Coba lagi setelah masa penguncian berakhir.'
                : (($user && $passwordOk && !$emailVerified) ? 'Email belum diverifikasi. Periksa kotak masuk atau minta tautan verifikasi baru.' : 'Email/username atau kata sandi tidak sesuai.');
            return redirect()->back()->withInput()->with('error', $message);
        }

        $users->update((int) $user['id'], ['gagal_login' => 0, 'terkunci_sampai' => null]);
        if (!empty($user['two_factor_secret']) && !$trusted) {
            session()->set('pending_2fa_user_id', (int) $user['id']);
            return redirect()->to('/masuk/2fa');
        }
        return $this->completeLogin($user);
    }

    private function completeLogin(array $user): RedirectResponse
    {
        $db = db_connect();
        $now = date('Y-m-d H:i:s');
        session()->regenerate(true);
        session()->set([
            'user_id' => (int) $user['id'],
            'user_name' => $user['nama'],
            'user_role' => $user['peran'],
            'authenticated' => true,
        ]);

        $sessionId = session_id();
        $db->table('sesi_akun')->insert([
            'pengguna_id' => $user['id'],
            'session_hash' => hash('sha256', $sessionId),
            'perangkat' => substr((string) $this->request->getUserAgent(), 0, 255),
            'ip_address' => $this->request->getIPAddress(),
            'terakhir_aktif' => $now,
            'kedaluwarsa_pada' => date('Y-m-d H:i:s', time() + 7200),
            'created_at' => $now,
            'perangkat_id' => \App\Libraries\TrustedDevice::deviceId((int) $user['id'], (string) $this->request->getCookie('toko_trusted_device')),
        ]);

        return redirect()->to($user['peran'] === 'member' ? '/akun' : '/admin');
    }

    private function sendMail(string $to, string $subject, string $html, string $context): bool
    {
        return \App\Libraries\Mailer::send($to, $subject, $html, $context);
    }

    public function verifyEmail(string $token): RedirectResponse
    {
        $db=db_connect();$hash=AuthSecurity::hashToken($token);
        $row=$db->table('token_verifikasi_surel')->where('token_hash',$hash)->where('diverifikasi_pada',null)->where('kedaluwarsa_pada >',date('Y-m-d H:i:s'))->get()->getRowArray();
        if(!$row)return redirect()->to('/masuk')->with('error','Tautan verifikasi tidak valid atau kedaluwarsa.');
        $db->transBegin();
        (new UserModel())->update((int)$row['pengguna_id'],['email_verified_at'=>date('Y-m-d H:i:s')]);
        $db->table('token_verifikasi_surel')->where('id',$row['id'])->update(['diverifikasi_pada'=>date('Y-m-d H:i:s')]);
        $db->table('audit_log')->insert(['pengguna_id'=>$row['pengguna_id'],'aksi'=>'email_verified','entitas'=>'pengguna','entitas_id'=>$row['pengguna_id'],'terjadi_pada'=>date('Y-m-d H:i:s')]);
        if($db->transStatus()===false){$db->transRollback();return redirect()->to('/masuk')->with('error','Verifikasi email gagal disimpan.');}$db->transCommit();
        return redirect()->to('/masuk')->with('success','Email berhasil diverifikasi. Silakan masuk.');
    }

    public function resendVerification(): RedirectResponse
    {
        $email=strtolower(trim((string)$this->request->getPost('email')));
        $user=db_connect()->table('pengguna')->where('email',$email)->where('aktif',1)->get()->getRowArray();
        if($user&&empty($user['email_verified_at'])){
            $token=AuthSecurity::createToken();$db=db_connect();
            $db->table('token_verifikasi_surel')->where('pengguna_id',$user['id'])->where('diverifikasi_pada',null)->delete();
            $db->table('token_verifikasi_surel')->insert(['pengguna_id'=>$user['id'],'token_hash'=>AuthSecurity::hashToken($token),'kedaluwarsa_pada'=>date('Y-m-d H:i:s',time()+86400),'created_at'=>date('Y-m-d H:i:s')]);
            $this->sendMail($email,'Verifikasi email Toko Online','<p><a href="'.esc(site_url('verifikasi-email/'.$token)).'">Verifikasi email</a></p><p>Tautan berlaku 24 jam.</p>','verifikasi ulang pengguna ID '.$user['id']);
        }
        return redirect()->to('/masuk')->with('success','Jika akun membutuhkan verifikasi, tautan baru akan dikirim.');
    }

    public function magicLinkForm()
    {
        return view('auth/magic_link',['title'=>'Masuk dengan Tautan Email']);
    }

    public function sendMagicLink(): RedirectResponse
    {
        $email=strtolower(trim((string)$this->request->getPost('email')));
        if(filter_var($email,FILTER_VALIDATE_EMAIL)){
            $user=db_connect()->table('pengguna')->where('email',$email)->where('aktif',1)->where('email_verified_at !=',null)->get()->getRowArray();
            if($user){$token=AuthSecurity::createToken();$db=db_connect();$db->table('tautan_masuk')->where('pengguna_id',$user['id'])->where('digunakan_pada',null)->delete();$db->table('tautan_masuk')->insert(['pengguna_id'=>$user['id'],'token_hash'=>AuthSecurity::hashToken($token),'kedaluwarsa_pada'=>date('Y-m-d H:i:s',time()+900),'created_at'=>date('Y-m-d H:i:s')]);$this->sendMail($email,'Tautan masuk Toko Online','<p><a href="'.esc(site_url('tautan-masuk/'.$token)).'">Masuk ke Toko Online</a></p><p>Tautan hanya berlaku 15 menit dan satu kali.</p>','tautan masuk pengguna ID '.$user['id']);}
        }
        return redirect()->to('/tautan-masuk')->with('success','Jika email aktif dan terverifikasi, tautan masuk akan dikirim.');
    }

    public function consumeMagicLink(string $token): RedirectResponse
    {
        $db=db_connect();$hash=AuthSecurity::hashToken($token);$db->transBegin();
        $row=$db->query('SELECT * FROM tautan_masuk WHERE token_hash=? AND digunakan_pada IS NULL AND kedaluwarsa_pada>? FOR UPDATE',[$hash,date('Y-m-d H:i:s')])->getRowArray();
        if(!$row){$db->transRollback();return redirect()->to('/masuk')->with('error','Tautan masuk tidak valid atau kedaluwarsa.');}
        $user=(new UserModel())->find((int)$row['pengguna_id']);
        if(!$user||!(int)$user['aktif']||empty($user['email_verified_at'])){$db->transRollback();return redirect()->to('/masuk')->with('error','Akun tidak dapat menggunakan tautan masuk.');}
        $db->table('tautan_masuk')->where('id',$row['id'])->update(['digunakan_pada'=>date('Y-m-d H:i:s')]);
        if($db->transStatus()===false){$db->transRollback();return redirect()->to('/masuk')->with('error','Tautan masuk gagal diproses.');}$db->transCommit();
        if(!empty($user['two_factor_secret'])&&!TrustedDevice::isTrusted((int)$user['id'],$this->request->getCookie('toko_trusted_device'))){session()->remove('pending_2fa_attempts');session()->set('pending_2fa_user_id',(int)$user['id']);return redirect()->to('/masuk/2fa');}
        db_connect()->table('riwayat_login')->insert(['pengguna_id'=>$user['id'],'identitas'=>$user['email'],'ip_address'=>$this->request->getIPAddress(),'user_agent'=>substr((string)$this->request->getUserAgent(),0,255),'berhasil'=>1,'terjadi_pada'=>date('Y-m-d H:i:s')]);
        return $this->completeLogin($user);
    }

    public function forgotPasswordForm()
    {
        return view('auth/forgot_password',['title'=>'Lupa Kata Sandi']);
    }

    public function sendPasswordReset(): RedirectResponse
    {
        $email=strtolower(trim((string)$this->request->getPost('email')));
        if(!filter_var($email,FILTER_VALIDATE_EMAIL))return redirect()->back()->with('error','Masukkan alamat email yang valid.');
        $user=db_connect()->table('pengguna')->where('email',$email)->where('aktif',1)->get()->getRowArray();
        if($user){
            $token=AuthSecurity::createToken();$db=db_connect();
            $db->table('token_pemulihan_sandi')->where('pengguna_id',$user['id'])->delete();
            $db->table('token_pemulihan_sandi')->insert(['pengguna_id'=>$user['id'],'token_hash'=>AuthSecurity::hashToken($token),'kedaluwarsa_pada'=>date('Y-m-d H:i:s',time()+1800),'created_at'=>date('Y-m-d H:i:s')]);
            $link=site_url('reset-sandi/'.$token);
            $this->sendMail($email,'Pemulihan kata sandi Toko Online','<p>Gunakan tautan berikut untuk mengganti kata sandi. Tautan berlaku 30 menit dan hanya bisa digunakan sekali.</p><p><a href="'.esc($link).'">Atur ulang kata sandi</a></p>','pemulihan kata sandi pengguna ID '.$user['id']);
        }
        return redirect()->to('/lupa-sandi')->with('success','Jika email terdaftar dan layanan email aktif, tautan pemulihan akan dikirim. Periksa kotak masuk dan spam.');
    }

    public function resetPasswordForm(string $token)
    {
        $row=db_connect()->table('token_pemulihan_sandi')->where('token_hash',AuthSecurity::hashToken($token))->where('digunakan_pada',null)->where('kedaluwarsa_pada >',date('Y-m-d H:i:s'))->get()->getRowArray();
        if(!$row)return redirect()->to('/lupa-sandi')->with('error','Tautan pemulihan tidak valid atau sudah kedaluwarsa.');
        return view('auth/reset_password',['title'=>'Atur Ulang Kata Sandi','token'=>$token]);
    }

    public function resetPassword(string $token): RedirectResponse
    {
        $db=db_connect();$hash=AuthSecurity::hashToken($token);
        $password=(string)$this->request->getPost('password');$confirm=(string)$this->request->getPost('password_confirm');
        if($password!==$confirm)return redirect()->back()->with('error','Konfirmasi kata sandi tidak sama.');
        $errors=AuthSecurity::passwordErrors($password);if($errors)return redirect()->back()->with('errors',['password'=>implode(' ',$errors)]);
        $db->transBegin();
        $row=$db->query('SELECT * FROM token_pemulihan_sandi WHERE token_hash=? AND digunakan_pada IS NULL AND kedaluwarsa_pada>? FOR UPDATE',[$hash,date('Y-m-d H:i:s')])->getRowArray();
        if(!$row){$db->transRollback();return redirect()->to('/lupa-sandi')->with('error','Tautan pemulihan tidak valid atau sudah kedaluwarsa.');}
        (new UserModel())->update((int)$row['pengguna_id'],['password'=>AuthSecurity::hashPassword($password),'kata_sandi_diatur'=>1]);
        \App\Libraries\SecurityNotifier::notify((int)$row['pengguna_id'],'Kata sandi diatur ulang','Kata sandi akun Anda diatur ulang lewat tautan pemulihan. Bila ini bukan Anda, segera hubungi pengelola.');
        $db->table('token_pemulihan_sandi')->where('id',$row['id'])->update(['digunakan_pada'=>date('Y-m-d H:i:s')]);
        $db->table('sesi_akun')->where('pengguna_id',$row['pengguna_id'])->delete();
        $db->table('audit_log')->insert(['pengguna_id'=>$row['pengguna_id'],'aksi'=>'password_reset','entitas'=>'pengguna','entitas_id'=>$row['pengguna_id'],'terjadi_pada'=>date('Y-m-d H:i:s')]);
        if($db->transStatus()===false){$db->transRollback();return redirect()->back()->with('error','Pemulihan gagal disimpan.');}$db->transCommit();
        return redirect()->to('/masuk')->with('success','Kata sandi berhasil diatur ulang. Silakan masuk.');
    }

    public function twoFactorForm()
    {
        if (!session('pending_2fa_user_id')) return redirect()->to('/masuk');
        return view('auth/two_factor',['title'=>'Verifikasi Dua Langkah']);
    }

    public function verifyTwoFactor(): RedirectResponse
    {
        $userId=(int)session('pending_2fa_user_id');
        if(!$userId)return redirect()->to('/masuk');
        $user=(new UserModel())->find($userId);
        $code=trim((string)$this->request->getPost('kode'));
        if(!$user||!(int)$user['aktif']||empty($user['two_factor_secret'])){session()->remove(['pending_2fa_user_id','pending_2fa_attempts']);return redirect()->to('/masuk')->with('error','Akun tidak dapat menyelesaikan verifikasi.');}
        $attempts=(int)session('pending_2fa_attempts');
        try{$valid=AuthSecurity::verifyTotpOnce($userId,AuthSecurity::decryptTotpSecret((string)$user['two_factor_secret']),$code);}catch(\Throwable $e){$valid=false;}
        if(!$valid){db_connect()->table('riwayat_login')->insert(['pengguna_id'=>$userId,'identitas'=>$user['email'],'ip_address'=>$this->request->getIPAddress(),'user_agent'=>substr((string)$this->request->getUserAgent(),0,255),'berhasil'=>0,'terjadi_pada'=>date('Y-m-d H:i:s')]);$attempts++;session()->set('pending_2fa_attempts',$attempts);if($attempts>=5){session()->remove(['pending_2fa_user_id','pending_2fa_attempts']);return redirect()->to('/masuk')->with('error','Verifikasi dua langkah gagal 5 kali. Silakan mulai masuk kembali.');}return redirect()->back()->with('error','Kode verifikasi tidak benar atau sudah kedaluwarsa.');}
        session()->remove('pending_2fa_attempts');
        session()->remove('pending_2fa_user_id');
        db_connect()->table('riwayat_login')->insert(['pengguna_id'=>$userId,'identitas'=>$user['email'],'ip_address'=>$this->request->getIPAddress(),'user_agent'=>substr((string)$this->request->getUserAgent(),0,255),'berhasil'=>1,'terjadi_pada'=>date('Y-m-d H:i:s')]);
        return $this->completeLogin($user);
    }

    public function changePasswordForm()
    {
        return view('auth/change_password',['title'=>'Ganti Kata Sandi']);
    }

    public function changePassword(): RedirectResponse
    {
        $userId=(int)session('user_id');$old=(string)$this->request->getPost('password_lama');$new=(string)$this->request->getPost('password');
        $users=new UserModel();$user=$users->find($userId);
        if(!$user||!AuthSecurity::verifyPassword($old,(string)$user['password']))return redirect()->back()->with('error','Kata sandi lama tidak sesuai.');
        $errors=AuthSecurity::passwordErrors($new);if($errors)return redirect()->back()->with('errors',['password'=>implode(' ',$errors)]);
        if(AuthSecurity::verifyPassword($new,(string)$user['password']))return redirect()->back()->with('error','Kata sandi baru harus berbeda.');
        $users->update($userId,['password'=>AuthSecurity::hashPassword($new),'kata_sandi_diatur'=>1]);
        \App\Libraries\SecurityNotifier::notify($userId,'Kata sandi diganti','Kata sandi akun Anda baru saja diganti dari halaman Ganti Kata Sandi. Bila ini bukan Anda, segera hubungi pengelola.');
        db_connect()->table('sesi_akun')->where('pengguna_id',$userId)->where('session_hash !=',hash('sha256',session_id()))->delete();
        db_connect()->table('audit_log')->insert(['pengguna_id'=>$userId,'aksi'=>'password_changed','entitas'=>'pengguna','entitas_id'=>$userId,'terjadi_pada'=>date('Y-m-d H:i:s')]);
        return redirect()->to('/akun/keamanan')->with('success','Kata sandi berhasil diganti.');
    }

    public function logoutAll(): RedirectResponse
    {
        $userId=(int)session('user_id');
        db_connect()->table('sesi_akun')->where('pengguna_id',$userId)->delete();
        db_connect()->table('audit_log')->insert(['pengguna_id'=>$userId,'aksi'=>'logout_all_devices','entitas'=>'sesi_akun','entitas_id'=>$userId,'terjadi_pada'=>date('Y-m-d H:i:s')]);
        session()->destroy();
        return redirect()->to('/masuk')->with('success','Semua sesi perangkat telah diakhiri. Silakan masuk kembali.');
    }

    public function logout(): RedirectResponse
    {
        if (session()->get('user_id')) {
            db_connect()->table('sesi_akun')
                ->where('session_hash', hash('sha256', session_id()))
                ->delete();
        }

        session()->destroy();
        return redirect()->to('/masuk')->with('success', 'Berhasil keluar.');
    }
}
