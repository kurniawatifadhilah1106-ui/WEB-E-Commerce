<?php
declare(strict_types=1);
namespace App\Controllers;

final class NotificationsController extends BaseController
{
    private function uid(): int { return (int) session('user_id'); }
    public function index()
    {
        $db=db_connect();
        $rows=$db->table('notifikasi')->where('pengguna_id',$this->uid())->orderBy('id','DESC')->limit(100)->get()->getResultArray();
        $prefs=$db->table('preferensi_pengguna')->where('pengguna_id',$this->uid())->like('kunci','notif.', 'after')->get()->getResultArray();
        $preferences=[];foreach($prefs as $p)$preferences[$p['kunci']]=$p['nilai'];
        return view('member/notifications',['title'=>'Notifikasi','rows'=>$rows,'preferences'=>$preferences]);
    }
    public function markRead(int $id)
    {
        $db=db_connect();$db->table('notifikasi')->where(['id'=>$id,'pengguna_id'=>$this->uid()])->update(['dibaca_pada'=>date('Y-m-d H:i:s')]);
        return redirect()->to('/akun/notifikasi')->with('success','Notifikasi diperbarui.');
    }
    public function markAllRead()
    {
        db_connect()->table('notifikasi')->where(['pengguna_id'=>$this->uid(),'dibaca_pada'=>null])->update(['dibaca_pada'=>date('Y-m-d H:i:s')]);
        return redirect()->to('/akun/notifikasi')->with('success','Semua notifikasi ditandai dibaca.');
    }
    public function savePreferences()
    {
        $db=db_connect();$allowed=['notif.pesanan','notif.promosi','notif.keamanan'];
        foreach($allowed as $key){$value=($key==='notif.keamanan'||$this->request->getPost(str_replace('.','_',$key))==='1')?'1':'0';$db->table('preferensi_pengguna')->replace(['pengguna_id'=>$this->uid(),'kunci'=>$key,'nilai'=>$value]);}
        return redirect()->to('/akun/notifikasi')->with('success','Preferensi notifikasi disimpan.');
    }
}
