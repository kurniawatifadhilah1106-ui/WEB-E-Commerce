<?php
declare(strict_types=1);
namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

/** Tahap 2: penolakan pemakaian ulang TOTP, sesi terhubung perangkat, penanda kata sandi diatur. */
class AddAuthHardeningTahap2 extends Migration
{
    public function up()
    {
        $this->db->query('ALTER TABLE pengguna ADD COLUMN totp_langkah_terakhir BIGINT NULL AFTER two_factor_secret, ADD COLUMN kata_sandi_diatur TINYINT(1) NOT NULL DEFAULT 1');
        $this->db->query('ALTER TABLE sesi_akun ADD COLUMN perangkat_id BIGINT UNSIGNED NULL, ADD CONSTRAINT fk_sesi_perangkat FOREIGN KEY (perangkat_id) REFERENCES perangkat_tepercaya(id) ON DELETE SET NULL ON UPDATE CASCADE');
    }

    public function down()
    {
        $this->db->query('ALTER TABLE sesi_akun DROP FOREIGN KEY fk_sesi_perangkat');
        $this->db->query('ALTER TABLE sesi_akun DROP COLUMN perangkat_id');
        $this->db->query('ALTER TABLE pengguna DROP COLUMN kata_sandi_diatur, DROP COLUMN totp_langkah_terakhir');
    }
}
