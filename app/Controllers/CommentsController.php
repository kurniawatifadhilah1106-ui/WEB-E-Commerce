<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Libraries\Authorization;
use App\Libraries\Notifier;
use CodeIgniter\HTTP\RedirectResponse;

/** Komentar pada pesanan dengan sebutan @username; hanya yang berhak melihat pesanan yang dapat disebut. */
final class CommentsController extends BaseController
{
    private function canView(int $userId, array $order): bool
    {
        return $userId === (int) $order['pengguna_id'] || (new Authorization())->hasPermission($userId, 'pesanan.view');
    }

    private function save(array $order, string $back): RedirectResponse
    {
        $uid = (int) session('user_id');
        $text = trim((string) $this->request->getPost('isi'));
        if (mb_strlen($text) < 2 || mb_strlen($text) > 2000) {
            return redirect()->back()->with('error', 'Komentar harus 2 sampai 2000 karakter.');
        }
        $db = db_connect();
        $db->table('komentar_pesanan')->insert(['pesanan_id' => $order['id'], 'pengguna_id' => $uid, 'isi' => $text, 'created_at' => date('Y-m-d H:i:s')]);
        $notified = [];
        $ignored = [];
        preg_match_all('/@([A-Za-z0-9_.-]{3,40})/', $text, $m);
        foreach (array_unique($m[1]) as $username) {
            $u = $db->table('pengguna')->select('id')->where('username', $username)->where('aktif', 1)->get()->getRowArray();
            if (!$u || (int) $u['id'] === $uid || !$this->canView((int) $u['id'], $order)) {
                $ignored[] = $username;
                continue;
            }
            Notifier::send((int) $u['id'], 'pesanan', 'Anda disebut pada pesanan ' . $order['nomor'], mb_substr($text, 0, 200));
            $notified[] = $username;
        }
        $msg = 'Komentar ditambahkan.' . ($notified ? ' Pemberitahuan dikirim ke: ' . implode(', ', $notified) . '.' : '') . ($ignored ? ' Tidak dapat menyebut (tidak ada atau tidak berhak melihat pesanan): ' . implode(', ', $ignored) . '.' : '');
        return redirect()->to($back)->with('success', $msg);
    }

    public function addCustomer(string $number): RedirectResponse
    {
        $order = db_connect()->table('pesanan')->where(['nomor' => $number, 'pengguna_id' => session('user_id')])->get()->getRowArray();
        return $order ? $this->save($order, '/pesanan/' . $number) : redirect()->to('/akun')->with('error', 'Pesanan tidak ditemukan.');
    }

    public function addStaff(int $id): RedirectResponse
    {
        $order = db_connect()->table('pesanan')->where('id', $id)->get()->getRowArray();
        return $order ? $this->save($order, '/admin/pesanan/' . $id) : redirect()->to('/admin/pesanan')->with('error', 'Pesanan tidak ditemukan.');
    }

    public function delete(int $id): RedirectResponse
    {
        $db = db_connect();
        $uid = (int) session('user_id');
        $c = $db->table('komentar_pesanan')->where('id', $id)->where('dihapus_pada', null)->get()->getRowArray();
        $isStaff = (new Authorization())->hasPermission($uid, 'pesanan.manage');
        if (!$c || ((int) $c['pengguna_id'] !== $uid && !$isStaff)) {
            return redirect()->back()->with('error', 'Komentar tidak ditemukan atau Anda tidak berhak menghapusnya.');
        }
        $reason = trim((string) $this->request->getPost('alasan')) ?: 'Dihapus oleh penulis';
        $db->table('komentar_pesanan')->where('id', $id)->update(['dihapus_pada' => date('Y-m-d H:i:s'), 'dihapus_oleh' => $uid, 'alasan_hapus' => mb_substr($reason, 0, 255)]);
        $db->table('audit_log')->insert(['pengguna_id' => $uid, 'aksi' => 'comment_deleted', 'entitas' => 'pesanan', 'entitas_id' => $c['pesanan_id'], 'data_lama' => json_encode(['komentar_id' => $id, 'isi' => $c['isi']], JSON_UNESCAPED_UNICODE), 'data_baru' => json_encode(['alasan' => $reason], JSON_UNESCAPED_UNICODE), 'terjadi_pada' => date('Y-m-d H:i:s')]);
        return redirect()->back()->with('success', 'Komentar dihapus (jejaknya tetap tersimpan).');
    }
}
