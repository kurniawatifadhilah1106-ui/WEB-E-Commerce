<?php
declare(strict_types=1);

namespace App\Controllers;

use CodeIgniter\HTTP\RedirectResponse;

final class JobsController extends BaseController
{
    public function index()
    {
        $jobs = db_connect()->table('antrean_pekerjaan')->select('id,jenis,status,percobaan,pesan_gagal,hasil,created_at,selesai_pada')->where('pengguna_id', session('user_id'))->orderBy('id', 'DESC')->limit(50)->get()->getResultArray();
        return view('member/jobs', ['title' => 'Pekerjaan Latar', 'jobs' => $jobs]);
    }

    public function exportOrders(): RedirectResponse
    {
        $db = db_connect();
        $open = $db->table('antrean_pekerjaan')->where(['pengguna_id' => session('user_id'), 'jenis' => 'export_pesanan'])->whereIn('status', ['menunggu', 'diproses'])->countAllResults();
        if ($open >= 3) {
            return redirect()->back()->with('error', 'Masih ada tiga ekspor yang menunggu. Tunggu selesai dulu.');
        }
        $db->query("INSERT INTO antrean_pekerjaan(pengguna_id,jenis,payload,status,percobaan,tersedia_pada,created_at) VALUES(?, 'export_pesanan', '{}', 'menunggu', 0, NOW(), NOW())", [session('user_id')]);
        return redirect()->to('/akun/pekerjaan')->with('success', 'Ekspor pesanan masuk antrean. Muat ulang halaman ini untuk melihat statusnya.');
    }

    public function download(int $id)
    {
        $job = db_connect()->table('antrean_pekerjaan')->where(['id' => $id, 'pengguna_id' => session('user_id'), 'status' => 'selesai', 'jenis' => 'export_pesanan'])->get()->getRowArray();
        $file = $job ? basename((string) $job['hasil']) : '';
        $path = WRITEPATH . 'exports' . DIRECTORY_SEPARATOR . $file;
        if ($file === '' || !is_file($path)) {
            throw \CodeIgniter\Exceptions\PageNotFoundException::forPageNotFound();
        }
        return $this->response->download($path, null)->setFileName('pesanan-saya.csv');
    }
}
