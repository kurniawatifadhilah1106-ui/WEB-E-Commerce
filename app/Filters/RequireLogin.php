<?php
declare(strict_types=1);
namespace App\Filters;
use CodeIgniter\Filters\FilterInterface;
use CodeIgniter\HTTP\RequestInterface;
use CodeIgniter\HTTP\ResponseInterface;
class RequireLogin implements FilterInterface
{
    public function before(RequestInterface $request, $arguments = null)
    {
        if (!session()->get('authenticated') || !session()->get('user_id')) {
            return redirect()->to('/masuk')->with('error','Silakan masuk terlebih dahulu.');
        }
        $hash = hash('sha256', session_id());
        $db = db_connect();
        $active = $db->table('sesi_akun')
            ->where('pengguna_id', (int) session('user_id'))
            ->where('session_hash', $hash)
            ->where('kedaluwarsa_pada >', date('Y-m-d H:i:s'))
            ->get()->getRowArray();
        if (!$active) {
            session()->destroy();
            return redirect()->to('/masuk')->with('error','Sesi telah berakhir. Silakan masuk kembali.');
        }
        $db->table('sesi_akun')->where('id',$active['id'])->update(['terakhir_aktif'=>date('Y-m-d H:i:s')]);
        $db->query('SET @toko_actor_id = ?',[(int)session('user_id')]);
    }
    public function after(RequestInterface $request, ResponseInterface $response, $arguments = null) {}
}
