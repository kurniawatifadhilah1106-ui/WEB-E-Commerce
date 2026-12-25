<?php
declare(strict_types=1);

namespace App\Controllers;

/** Aktivitas terbaru: milik sendiri (pengguna) dan penelusuran server-side (admin). */
final class ActivityController extends BaseController
{
    public function mine()
    {
        $rows = db_connect()->table('aktivitas_pengguna')->select('metode,path,status_http,ip_address,created_at')->where('pengguna_id', session('user_id'))->orderBy('created_at', 'DESC')->orderBy('id', 'DESC')->limit(20)->get()->getResultArray();
        return view('member/activity', ['title' => 'Aktivitas Terbaru Saya', 'rows' => $rows]);
    }

    private const BASE = ' FROM aktivitas_pengguna a LEFT JOIN pengguna u ON u.id=a.pengguna_id WHERE 1=1';

    public function admin()
    {
        $db = db_connect('reporting');
        $user = (int) $this->request->getGet('pengguna_id');
        $prefix = trim((string) $this->request->getGet('path'));
        $from = (string) $this->request->getGet('dari');
        $to = (string) $this->request->getGet('sampai');
        $status = (int) $this->request->getGet('status');
        $per = min(100, max(5, (int) ($this->request->getGet('per_halaman') ?: 25)));
        $page = max(1, (int) $this->request->getGet('page'));
        $where = '';
        $params = [];
        if ($user > 0) { $where .= ' AND a.pengguna_id=?'; $params[] = $user; }
        if ($prefix !== '') { $where .= ' AND a.path LIKE ?'; $params[] = str_replace(['\\', '%', '_'], ['\\\\', '\\%', '\\_'], $prefix) . '%'; }
        if (preg_match('/^\d{4}-\d{2}-\d{2}$/', $from)) { $where .= ' AND a.created_at>=?'; $params[] = $from . ' 00:00:00'; }
        if (preg_match('/^\d{4}-\d{2}-\d{2}$/', $to)) { $where .= ' AND a.created_at<=?'; $params[] = $to . ' 23:59:59'; }
        if ($status >= 100 && $status <= 599) { $where .= ' AND a.status_http=?'; $params[] = $status; }
        $total = (int) $db->query('SELECT COUNT(*) AS n' . self::BASE . $where, $params)->getRowArray()['n']; // sql-safe: potongan tetap, nilai pengguna diikat sebagai parameter
        $rows = $db->query('SELECT a.id,a.pengguna_id,u.nama,a.metode,a.path,a.status_http,a.created_at' . self::BASE . $where . ' ORDER BY a.created_at DESC, a.id DESC LIMIT ? OFFSET ?', array_merge($params, [$per, ($page - 1) * $per]))->getResultArray(); // sql-safe: potongan tetap, nilai diikat
        return view('admin/activity', ['title' => 'Aktivitas Pengguna', 'rows' => $rows, 'total' => $total, 'page' => $page, 'per' => $per, 'pages' => max(1, (int) ceil($total / $per)), 'q' => $this->request->getGet()]);
    }
}
