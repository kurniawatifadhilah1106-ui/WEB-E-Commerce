<?php
declare(strict_types=1);
namespace App\Commands;
use CodeIgniter\CLI\BaseCommand;
use CodeIgniter\CLI\CLI;
class ArchiveAuditLogs extends BaseCommand
{
    protected $group='Toko Online';protected $name='toko:arsip-audit';protected $description='Menyalin audit lebih dari satu tahun ke tabel arsip tanpa menghapus sumber immutable.';
    public function run(array $params)
    {
        $db=db_connect();$db->query("INSERT IGNORE INTO audit_log_arsip(audit_id,data_audit,hash_sebelumnya,hash_arsip,diarsipkan_pada) SELECT a.id,JSON_OBJECT('id',a.id,'pengguna_id',a.pengguna_id,'aksi',a.aksi,'entitas',a.entitas,'entitas_id',a.entitas_id,'data_lama',a.data_lama,'data_baru',a.data_baru,'terjadi_pada',a.terjadi_pada),h.hash_sebelumnya,h.hash_saat_ini,NOW() FROM audit_log a JOIN audit_hash h ON h.audit_id=a.id WHERE a.terjadi_pada<DATE_SUB(NOW(),INTERVAL 365 DAY)");
        CLI::write('Arsip audit diperbarui: '.$db->affectedRows().' baris baru. Sumber audit immutable tetap dipertahankan.','green');
    }
}
