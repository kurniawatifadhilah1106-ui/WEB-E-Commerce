<?php
declare(strict_types=1);

namespace App\Libraries;

/** Pekerjaan latar: mengekspor seluruh pesanan milik satu pengguna ke CSV di writable/exports. */
final class OrderExportJob
{
    public function run(int $userId, int $jobId): string
    {
        if ($userId < 1) {
            throw new \DomainException('Pekerjaan ekspor tidak memiliki pemilik.');
        }
        $rows = db_connect()->table('pesanan')->select('nomor,status,total,created_at')->where('pengguna_id', $userId)->orderBy('id')->get()->getResultArray();
        $dir = WRITEPATH . 'exports';
        if (!is_dir($dir) && !mkdir($dir, 0775, true) && !is_dir($dir)) {
            throw new \RuntimeException('Folder ekspor tidak dapat dibuat.');
        }
        $file = 'ekspor-pesanan-' . $jobId . '-' . bin2hex(random_bytes(4)) . '.csv';
        $fp = fopen($dir . DIRECTORY_SEPARATOR . $file, 'wb');
        fwrite($fp, "\xEF\xBB\xBF");
        fputcsv($fp, ['nomor', 'status', 'total', 'dibuat']);
        foreach ($rows as $r) {
            fputcsv($fp, [$r['nomor'], $r['status'], $r['total'], $r['created_at']]);
        }
        fclose($fp);
        return $file;
    }
}
