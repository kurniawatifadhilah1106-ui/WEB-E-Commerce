<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Libraries\UploadGuard;
use CodeIgniter\HTTP\RedirectResponse;

/** Berkas pribadi pengguna: unggah, versi, pemulihan versi, dan kuota penyimpanan. */
final class FilesController extends BaseController
{
    private const MIMES = ['application/pdf', 'image/png', 'image/jpeg', 'text/plain'];
    private const EXTS = ['pdf', 'png', 'jpg', 'jpeg', 'txt'];
    private const MAX_FILE = 2 * 1024 * 1024;

    private function quota(): int
    {
        return max(1024, (int) (env('toko.fileQuotaBytes') ?: 10 * 1024 * 1024));
    }

    private function used(int $uid): int
    {
        return (int) (db_connect()->query('SELECT COALESCE(SUM(v.ukuran),0) AS n FROM versi_berkas_pengguna v JOIN berkas_pengguna b ON b.id=v.berkas_id WHERE b.pengguna_id=?', [$uid])->getRowArray()['n'] ?? 0);
    }

    private function dir(int $uid): string
    {
        $d = WRITEPATH . 'uploads' . DIRECTORY_SEPARATOR . 'private' . DIRECTORY_SEPARATOR . 'files' . DIRECTORY_SEPARATOR . $uid;
        if (!is_dir($d) && !mkdir($d, 0775, true) && !is_dir($d)) {
            throw new \RuntimeException('Folder berkas tidak dapat dibuat.');
        }
        return $d;
    }

    public function index()
    {
        $db = db_connect();
        $uid = (int) session('user_id');
        $files = $db->table('berkas_pengguna')->where('pengguna_id', $uid)->orderBy('nama_asli')->get()->getResultArray();
        $versions = [];
        foreach ($db->query('SELECT v.* FROM versi_berkas_pengguna v JOIN berkas_pengguna b ON b.id=v.berkas_id WHERE b.pengguna_id=? ORDER BY v.berkas_id, v.versi DESC', [$uid])->getResultArray() as $v) {
            $versions[$v['berkas_id']][] = $v;
        }
        return view('member/files', ['title' => 'Berkas Saya', 'files' => $files, 'versions' => $versions, 'used' => $this->used($uid), 'quota' => $this->quota()]);
    }

    public function upload(): RedirectResponse
    {
        $file = $this->request->getFile('berkas');
        if (UploadGuard::problem($file, self::MIMES, self::EXTS, self::MAX_FILE) !== null) {
            return redirect()->back()->with('error', 'Berkas harus PDF, PNG, JPG, atau TXT maksimal 2 MB dengan nama dan isi yang sesuai.');
        }
        $uid = (int) session('user_id');
        $size = (int) $file->getSize();
        if ($this->used($uid) + $size > $this->quota()) {
            return redirect()->back()->with('error', 'Kuota penyimpanan terlampaui (' . number_format($this->quota() / 1024, 0, ',', '.') . ' KB). Hapus versi lama atau gunakan berkas lebih kecil.');
        }
        $db = db_connect();
        $name = mb_substr(basename($file->getClientName()), 0, 200);
        $mime = (string) $file->getMimeType();
        $hash = hash_file('sha256', $file->getTempName());
        $now = date('Y-m-d H:i:s');
        $existing = $db->table('berkas_pengguna')->where(['pengguna_id' => $uid, 'nama_asli' => $name])->get()->getRowArray();
        if ($existing) {
            $cur = $db->table('versi_berkas_pengguna')->where(['berkas_id' => $existing['id'], 'versi' => $existing['versi']])->get()->getRowArray();
            if ($cur && $cur['sha256'] === $hash) {
                return redirect()->back()->with('error', 'Isi berkas sama dengan versi terbaru, tidak dibuat versi baru.');
            }
        }
        $stored = bin2hex(random_bytes(16));
        $file->move($this->dir($uid), $stored);
        $db->transBegin();
        if ($existing) {
            $version = (int) $existing['versi'] + 1;
            $db->table('berkas_pengguna')->where('id', $existing['id'])->update(['path_acak' => $stored, 'mime' => $mime, 'ukuran' => $size, 'versi' => $version]);
            $fileId = (int) $existing['id'];
        } else {
            $version = 1;
            $db->table('berkas_pengguna')->insert(['pengguna_id' => $uid, 'nama_asli' => $name, 'path_acak' => $stored, 'mime' => $mime, 'ukuran' => $size, 'versi' => 1, 'created_at' => $now]);
            $fileId = (int) $db->insertID();
        }
        $db->table('versi_berkas_pengguna')->insert(['berkas_id' => $fileId, 'versi' => $version, 'path_acak' => $stored, 'sha256' => $hash, 'ukuran' => $size, 'dibuat_oleh' => $uid, 'created_at' => $now]);
        if ($db->transStatus() === false) {
            $db->transRollback();
            return redirect()->back()->with('error', 'Berkas gagal disimpan.');
        }
        $db->transCommit();
        return redirect()->to('/akun/berkas')->with('success', $existing ? "Versi {$version} dari {$name} disimpan." : "Berkas {$name} disimpan.");
    }

    public function download(int $id, ?int $version = null)
    {
        $db = db_connect();
        $f = $db->table('berkas_pengguna')->where(['id' => $id, 'pengguna_id' => session('user_id')])->get()->getRowArray();
        if (!$f) {
            throw \CodeIgniter\Exceptions\PageNotFoundException::forPageNotFound();
        }
        $v = $db->table('versi_berkas_pengguna')->where(['berkas_id' => $id, 'versi' => $version ?? $f['versi']])->get()->getRowArray();
        $path = $v ? $this->dir((int) $f['pengguna_id']) . DIRECTORY_SEPARATOR . basename((string) $v['path_acak']) : '';
        if (!$v || !is_file($path)) {
            throw \CodeIgniter\Exceptions\PageNotFoundException::forPageNotFound();
        }
        return $this->response->download($path, null)->setFileName($f['nama_asli']);
    }

    public function restore(int $id, int $version): RedirectResponse
    {
        $db = db_connect();
        $uid = (int) session('user_id');
        $f = $db->table('berkas_pengguna')->where(['id' => $id, 'pengguna_id' => $uid])->get()->getRowArray();
        $v = $f ? $db->table('versi_berkas_pengguna')->where(['berkas_id' => $id, 'versi' => $version])->get()->getRowArray() : null;
        if (!$f || !$v) {
            return redirect()->back()->with('error', 'Versi tidak ditemukan.');
        }
        if ((int) $f['versi'] === $version) {
            return redirect()->back()->with('error', 'Versi itu sudah menjadi versi aktif.');
        }
        if ($this->used($uid) + (int) $v['ukuran'] > $this->quota()) {
            return redirect()->back()->with('error', 'Kuota penyimpanan terlampaui; pemulihan membuat salinan baru.');
        }
        $src = $this->dir($uid) . DIRECTORY_SEPARATOR . basename((string) $v['path_acak']);
        $stored = bin2hex(random_bytes(16));
        if (!is_file($src) || !copy($src, $this->dir($uid) . DIRECTORY_SEPARATOR . $stored)) {
            return redirect()->back()->with('error', 'Berkas versi lama tidak dapat dipulihkan.');
        }
        $new = (int) $f['versi'] + 1;
        $db->transBegin();
        $db->table('berkas_pengguna')->where('id', $id)->update(['path_acak' => $stored, 'ukuran' => $v['ukuran'], 'versi' => $new]);
        $db->table('versi_berkas_pengguna')->insert(['berkas_id' => $id, 'versi' => $new, 'path_acak' => $stored, 'sha256' => $v['sha256'], 'ukuran' => $v['ukuran'], 'dibuat_oleh' => $uid, 'created_at' => date('Y-m-d H:i:s')]);
        $db->transStatus() === false ? $db->transRollback() : $db->transCommit();
        return redirect()->to('/akun/berkas')->with('success', "Versi {$version} dipulihkan sebagai versi {$new}.");
    }
}
