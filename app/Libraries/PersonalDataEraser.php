<?php
declare(strict_types=1);

namespace App\Libraries;

/**
 * Penghapusan data pribadi lintas basis data dan berkas (fitur 113).
 * Urutan: kumpulkan nama berkas milik pengguna, panggil sp_anonimisasi_pengguna, lalu hapus berkas fisik hanya
 * bila prosedur berhasil, sehingga kegagalan di tengah jalan tidak meninggalkan baris tanpa berkas.
 */
final class PersonalDataEraser
{
    /** @return array{ok:bool,pesan:string,berkas_dihapus:int} */
    public function erase(int $userId, int $actorId): array
    {
        $db = db_connect();
        $candidates = $this->collectCandidates($userId);

        $db->query('CALL sp_anonimisasi_pengguna(?,?,@anon_ok,@anon_message)', [$userId, $actorId]);
        $result = $db->query('SELECT @anon_ok AS ok,@anon_message AS pesan')->getRowArray();
        $ok = (int) ($result['ok'] ?? 0) === 1;

        return [
            'ok' => $ok,
            'pesan' => (string) ($result['pesan'] ?? 'Permintaan tidak dapat diproses.'),
            'berkas_dihapus' => $ok ? $this->deleteFiles($candidates, $userId) : 0,
        ];
    }

    /** @return list<string> jalur absolut calon berkas milik pengguna (belum diperiksa keberadaannya). */
    private function collectCandidates(int $userId): array
    {
        $db = db_connect();
        $private = WRITEPATH . 'uploads' . DIRECTORY_SEPARATOR . 'private' . DIRECTORY_SEPARATOR;
        $paths = [];

        $names = [];
        foreach ($db->query('SELECT path_acak FROM berkas_pengguna WHERE pengguna_id=?', [$userId])->getResultArray() as $r) {
            $names[] = basename((string) $r['path_acak']);
        }
        foreach ($db->query('SELECT v.path_acak FROM versi_berkas_pengguna v JOIN berkas_pengguna b ON b.id=v.berkas_id WHERE b.pengguna_id=?', [$userId])->getResultArray() as $r) {
            $names[] = basename((string) $r['path_acak']);
        }
        foreach (array_unique($names) as $name) {
            if ($name === '' || $name === '.' || $name === '..') {
                continue;
            }
            $paths[] = $private . $name;
            $paths[] = $private . 'files' . DIRECTORY_SEPARATOR . $userId . DIRECTORY_SEPARATOR . $name;
        }

        foreach ($db->query('SELECT berkas FROM video_unboxing WHERE pengguna_id=?', [$userId])->getResultArray() as $r) {
            $name = basename((string) $r['berkas']);
            if ($name !== '' && $name !== '.' && $name !== '..') {
                $paths[] = $private . 'unboxing' . DIRECTORY_SEPARATOR . $name;
            }
        }
        return $paths;
    }

    /** @param list<string> $candidates */
    private function deleteFiles(array $candidates, int $userId): int
    {
        $baseReal = realpath(WRITEPATH . 'uploads' . DIRECTORY_SEPARATOR . 'private');
        if ($baseReal === false) {
            return 0;
        }
        $deleted = 0;
        foreach ($candidates as $path) {
            $real = realpath($path);
            if ($real !== false && is_file($real) && str_starts_with($real, $baseReal . DIRECTORY_SEPARATOR) && @unlink($real)) {
                $deleted++;
            }
        }

        $folder = realpath($baseReal . DIRECTORY_SEPARATOR . 'files' . DIRECTORY_SEPARATOR . $userId);
        if ($folder !== false && is_dir($folder) && str_starts_with($folder, $baseReal . DIRECTORY_SEPARATOR)) {
            $iterator = new \RecursiveIteratorIterator(new \RecursiveDirectoryIterator($folder, \FilesystemIterator::SKIP_DOTS), \RecursiveIteratorIterator::CHILD_FIRST);
            foreach ($iterator as $item) {
                if ($item->isDir()) {
                    @rmdir($item->getPathname());
                } elseif (@unlink($item->getPathname())) {
                    $deleted++;
                }
            }
            @rmdir($folder);
        }
        return $deleted;
    }
}
