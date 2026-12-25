<?php
declare(strict_types=1);
namespace App\Database\Migrations;
use CodeIgniter\Database\Migration;
class AddRolePermissionManagement extends Migration
{
    public function up()
    {
        $hasParent = $this->db->query("SELECT COUNT(*) AS n FROM information_schema.COLUMNS WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME='peran' AND COLUMN_NAME='parent_id'")->getRow()->n ?? 0;
        if (!(int) $hasParent) $this->db->query('ALTER TABLE peran ADD parent_id BIGINT UNSIGNED NULL AFTER nama, ADD CONSTRAINT fk_role_parent FOREIGN KEY(parent_id) REFERENCES peran(id) ON DELETE SET NULL');
        $this->db->query("CREATE TABLE IF NOT EXISTS perubahan_hak_akses (
            id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
            pelaku_id BIGINT UNSIGNED NULL,
            target_pengguna_id BIGINT UNSIGNED NULL,
            peran_id BIGINT UNSIGNED NULL,
            izin_id BIGINT UNSIGNED NULL,
            aksi VARCHAR(40) NOT NULL,
            detail JSON NULL,
            created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
            INDEX idx_access_actor(pelaku_id,created_at),
            FOREIGN KEY(pelaku_id) REFERENCES pengguna(id) ON DELETE SET NULL,
            FOREIGN KEY(target_pengguna_id) REFERENCES pengguna(id) ON DELETE SET NULL,
            FOREIGN KEY(peran_id) REFERENCES peran(id) ON DELETE SET NULL,
            FOREIGN KEY(izin_id) REFERENCES izin(id) ON DELETE SET NULL
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");
        $permissions = [
            ['produk.view','Melihat produk'],['produk.manage','Mengelola produk'],['pesanan.view','Melihat pesanan'],['pesanan.manage','Mengelola pesanan'],
            ['member.view','Melihat member'],['member.manage','Mengelola member'],['laporan.view','Melihat laporan'],['pengaturan.manage','Mengelola pengaturan toko'],
            ['akses.manage','Mengelola peran dan izin'],['master.manage','Mengelola data induk'],['audit.view','Melihat audit'],['voucher.manage','Mengelola voucher'],['retur.manage','Mengelola retur']
        ];
        foreach ($permissions as [$code,$name]) $this->db->query('INSERT IGNORE INTO izin(kode,nama) VALUES(?,?)',[$code,$name]);
        $roleRows = $this->db->table('peran')->get()->getResultArray();
        $roleIds = [];
        foreach ($roleRows as $r) $roleIds[$r['kode']] = (int)$r['id'];
        $allPermissions = array_column($permissions,0);
        $adminPermissions = array_values(array_diff($allPermissions, ['pengaturan.manage', 'akses.manage']));
        foreach (['admin','admin_utama'] as $roleCode) {
            if (!isset($roleIds[$roleCode])) continue;
            $grants = $roleCode === 'admin_utama' ? $allPermissions : $adminPermissions;
            foreach ($grants as $permissionCode) {
                $permission = $this->db->table('izin')->select('id')->where('kode',$permissionCode)->get()->getRowArray();
                if ($permission) $this->db->query('INSERT IGNORE INTO peran_izin(peran_id,izin_id) VALUES(?,?)',[$roleIds[$roleCode],$permission['id']]);
            }
        }
        // Map legacy role values to the normalized pivot table for existing users.
        foreach (['admin_utama','admin','member'] as $code) {
            if (!isset($roleIds[$code])) continue;
            $this->db->query('INSERT IGNORE INTO pengguna_peran(pengguna_id,peran_id) SELECT id,? FROM pengguna WHERE peran=?',[$roleIds[$code],$code]);
        }
    }
    public function down()
    {
        $this->db->query('DROP TABLE IF EXISTS perubahan_hak_akses');
        $hasParent = $this->db->query("SELECT COUNT(*) AS n FROM information_schema.COLUMNS WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME='peran' AND COLUMN_NAME='parent_id'")->getRow()->n ?? 0;
        if ((int)$hasParent) $this->db->query('ALTER TABLE peran DROP FOREIGN KEY fk_role_parent, DROP COLUMN parent_id');
    }
}
