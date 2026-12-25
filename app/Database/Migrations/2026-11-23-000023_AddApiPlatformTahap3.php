<?php
declare(strict_types=1);
namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

/** Batch 3: webhook milik pengguna, status pengiriman, dan hasil pekerjaan antrean. */
class AddApiPlatformTahap3 extends Migration
{
    public function up()
    {
        $this->db->query("ALTER TABLE webhook ADD COLUMN pengguna_id BIGINT UNSIGNED NULL AFTER id, ADD COLUMN nama VARCHAR(100) NOT NULL DEFAULT 'Webhook' AFTER pengguna_id, ADD COLUMN secret_terenkripsi TEXT NULL AFTER secret_hash, ADD CONSTRAINT fk_webhook_pengguna FOREIGN KEY (pengguna_id) REFERENCES pengguna(id) ON DELETE CASCADE ON UPDATE CASCADE");
        $this->db->query("ALTER TABLE webhook_delivery ADD COLUMN status ENUM('menunggu','terkirim','gagal') NOT NULL DEFAULT 'menunggu' AFTER webhook_id, ADD COLUMN peristiwa VARCHAR(60) NOT NULL DEFAULT '' AFTER status, ADD COLUMN gagal_pada DATETIME NULL, ADD COLUMN galat VARCHAR(500) NULL, ADD KEY idx_delivery_status (status, berikutnya)");
        $this->db->query("ALTER TABLE antrean_pekerjaan ADD COLUMN pengguna_id BIGINT UNSIGNED NULL AFTER id, ADD COLUMN hasil TEXT NULL, ADD COLUMN selesai_pada DATETIME NULL, ADD CONSTRAINT fk_antrean_pengguna FOREIGN KEY (pengguna_id) REFERENCES pengguna(id) ON DELETE CASCADE ON UPDATE CASCADE");
    }

    public function down()
    {
        $this->db->query('ALTER TABLE antrean_pekerjaan DROP FOREIGN KEY fk_antrean_pengguna');
        $this->db->query('ALTER TABLE antrean_pekerjaan DROP COLUMN selesai_pada, DROP COLUMN hasil, DROP COLUMN pengguna_id');
        $this->db->query('ALTER TABLE webhook_delivery DROP INDEX idx_delivery_status, DROP COLUMN galat, DROP COLUMN gagal_pada, DROP COLUMN peristiwa, DROP COLUMN status');
        $this->db->query('ALTER TABLE webhook DROP FOREIGN KEY fk_webhook_pengguna');
        $this->db->query('ALTER TABLE webhook DROP COLUMN secret_terenkripsi, DROP COLUMN nama, DROP COLUMN pengguna_id');
    }
}
