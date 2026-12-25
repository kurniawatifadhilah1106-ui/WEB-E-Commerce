<?php
declare(strict_types=1);
namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

/** Tahap 2: kurs berlaku tidak boleh tumpang tindih untuk pasangan yang sama. */
class AddMasterDataTahap2 extends Migration
{
    public function up()
    {
        $this->db->query('DROP TRIGGER IF EXISTS trg_kurs_no_overlap');
        $this->db->query("CREATE TRIGGER trg_kurs_no_overlap BEFORE INSERT ON kurs_mata_uang FOR EACH ROW
        BEGIN
            IF EXISTS(SELECT 1 FROM kurs_mata_uang k WHERE k.kode_asal=NEW.kode_asal AND k.kode_tujuan=NEW.kode_tujuan
                AND NEW.berlaku_mulai < COALESCE(k.berlaku_sampai,'9999-12-31 00:00:00') AND COALESCE(NEW.berlaku_sampai,'9999-12-31 00:00:00') > k.berlaku_mulai) THEN
                SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT='Sudah ada kurs berlaku pada rentang tanggal yang sama untuk pasangan mata uang ini';
            END IF;
        END");
    }

    public function down()
    {
        $this->db->query('DROP TRIGGER IF EXISTS trg_kurs_no_overlap');
    }
}
