<?php
declare(strict_types=1);

namespace App\Libraries;

/** Pemeriksa rantai hash audit: mengembalikan baris yang tidak cocok beserta alasannya. */
final class AuditChain
{
    private const SQL = "SELECT q.id, q.hash_saat_ini IS NULL AS hash_hilang, NOT(q.hash_sebelumnya <=> q.expected_previous) AS rantai_putus, NOT(q.hash_saat_ini <=> q.expected_hash) AS isi_berubah FROM (SELECT a.id,h.hash_sebelumnya,h.hash_saat_ini,LAG(h.hash_saat_ini) OVER(ORDER BY a.id) AS expected_previous,SHA2(CONCAT(COALESCE(LAG(h.hash_saat_ini) OVER(ORDER BY a.id),''),'|',a.id,'|',COALESCE(a.pengguna_id,''),'|',a.aksi,'|',a.entitas,'|',COALESCE(a.entitas_id,''),'|',COALESCE(CAST(a.data_lama AS CHAR),''),'|',COALESCE(CAST(a.data_baru AS CHAR),''),'|',a.terjadi_pada),256) AS expected_hash FROM audit_log a LEFT JOIN audit_hash h ON h.audit_id=a.id) q WHERE q.hash_saat_ini IS NULL OR NOT(q.hash_sebelumnya <=> q.expected_previous) OR NOT(q.hash_saat_ini <=> q.expected_hash) ORDER BY q.id";

    /** @return array{total:int,rusak:list<array{id:int,alasan:string}>} */
    public static function check(?\CodeIgniter\Database\BaseConnection $db = null): array
    {
        $db ??= db_connect();
        $total = (int) $db->query('SELECT COUNT(*) AS n FROM audit_log')->getRowArray()['n'];
        $bad = [];
        foreach ($db->query(self::SQL)->getResultArray() as $r) {
            $why = [];
            if ((int) $r['hash_hilang']) { $why[] = 'hash hilang'; }
            if ((int) $r['rantai_putus']) { $why[] = 'rantai putus'; }
            if ((int) $r['isi_berubah']) { $why[] = 'isi berubah'; }
            $bad[] = ['id' => (int) $r['id'], 'alasan' => implode(', ', $why)];
        }
        return ['total' => $total, 'rusak' => $bad];
    }
}
