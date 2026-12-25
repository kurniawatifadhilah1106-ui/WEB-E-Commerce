<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Libraries\SensitiveDataCipher;
use App\Libraries\WebhookPublisher;
use App\Libraries\WebhookUrlGuard;
use CodeIgniter\HTTP\RedirectResponse;

final class WebhookController extends BaseController
{
    public function index()
    {
        $db = db_connect();
        $hooks = $db->table('webhook')->where('pengguna_id', session('user_id'))->orderBy('id', 'DESC')->get()->getResultArray();
        $deliveries = $db->query('SELECT d.id,d.webhook_id,d.peristiwa,d.status,d.status_code,d.percobaan,d.galat,d.created_at FROM webhook_delivery d JOIN webhook w ON w.id=d.webhook_id WHERE w.pengguna_id=? ORDER BY d.id DESC LIMIT 30', [session('user_id')])->getResultArray();
        return view('member/webhooks', ['title' => 'Webhook', 'hooks' => $hooks, 'deliveries' => $deliveries, 'events' => WebhookPublisher::EVENTS]);
    }

    public function create(): RedirectResponse
    {
        $url = trim((string) $this->request->getPost('url'));
        $name = trim((string) $this->request->getPost('nama')) ?: 'Webhook';
        $events = array_values(array_intersect((array) $this->request->getPost('peristiwa'), WebhookPublisher::EVENTS));
        if (!WebhookUrlGuard::isAllowed($url) || !$events) {
            return redirect()->back()->with('error', 'URL harus HTTPS ke alamat publik dan minimal satu peristiwa dipilih.');
        }
        $db = db_connect();
        if ($db->table('webhook')->where('pengguna_id', session('user_id'))->where('aktif', 1)->countAllResults() >= 10) {
            return redirect()->back()->with('error', 'Maksimal 10 webhook aktif.');
        }
        $secret = 'whsec_' . bin2hex(random_bytes(24));
        $db->table('webhook')->insert(['pengguna_id' => session('user_id'), 'nama' => mb_substr($name, 0, 100), 'url' => $url, 'secret_hash' => hash('sha256', $secret), 'secret_terenkripsi' => SensitiveDataCipher::encrypt($secret), 'peristiwa' => json_encode($events), 'aktif' => 1, 'created_at' => date('Y-m-d H:i:s')]);
        return redirect()->to('/akun/webhook')->with('success', 'Webhook dibuat. Simpan rahasia penandatangan ini sekarang, tidak akan ditampilkan lagi: ' . $secret);
    }

    public function revoke(int $id): RedirectResponse
    {
        db_connect()->table('webhook')->where(['id' => $id, 'pengguna_id' => session('user_id')])->update(['aktif' => 0]);
        return redirect()->to('/akun/webhook')->with('success', 'Webhook dinonaktifkan.');
    }
}
