<?php
declare(strict_types=1);
namespace App\Libraries;

/** Stores summaries by owner and content hash; callers provide the generated summary. */
final class AiSummaryCache
{
    public function get(int $userId, string $type, int $documentId, string $content): ?string
    {
        $row = db_connect()->table('ai_ringkasan_dokumen')->where([
            'pengguna_id'=>$userId,'jenis_dokumen'=>$type,'dokumen_id'=>$documentId,
            'hash_konten'=>hash('sha256',$content),
        ])->get()->getRowArray();
        return $row ? (string) $row['ringkasan'] : null;
    }

    public function store(int $userId, string $type, int $documentId, string $content, string $summary): void
    {
        if ($userId < 1 || $documentId < 1 || trim($type)==='' || trim($summary)==='') throw new \InvalidArgumentException('Data ringkasan tidak lengkap.');
        $now=date('Y-m-d H:i:s');
        db_connect()->query(
            'INSERT INTO ai_ringkasan_dokumen (pengguna_id,jenis_dokumen,dokumen_id,hash_konten,ringkasan,dibuat_pada,diperbarui_pada) VALUES (?,?,?,?,?,?,?) '
            . 'ON DUPLICATE KEY UPDATE hash_konten=VALUES(hash_konten),ringkasan=VALUES(ringkasan),diperbarui_pada=VALUES(diperbarui_pada)',
            [$userId,substr($type,0,60),$documentId,hash('sha256',$content),$summary,$now,$now]
        );
    }
}
