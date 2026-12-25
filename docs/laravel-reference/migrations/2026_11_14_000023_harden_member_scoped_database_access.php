<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration {
    public function up(): void
    {
        DB::unprepared('DROP PROCEDURE IF EXISTS sp_klaim_pesanan_member');
        DB::unprepared('DROP VIEW IF EXISTS v_member_pesanan_sesi');

        DB::unprepared(<<<'SQL'
            CREATE SQL SECURITY DEFINER VIEW v_member_pesanan_sesi AS
            SELECT id, pengguna_id, nomor, token, nama, no_wa, no_wa_terenkripsi,
                   alamat, alamat_terenkripsi, provinsi, kota, kecamatan, kelurahan,
                   kode_pos, status, subtotal, diskon, ongkir, total, kurir, resi,
                   tanggal_resi, diterima_pada, retur_sampai, created_at
            FROM pesanan
            WHERE pengguna_id = fn_sesi_pengguna()
        SQL);

        DB::unprepared(<<<'SQLPROC'
            CREATE PROCEDURE sp_klaim_pesanan_member(
                IN p_nomor VARCHAR(60),
                IN p_token VARCHAR(64),
                OUT p_id BIGINT UNSIGNED,
                OUT p_status VARCHAR(40),
                OUT p_subtotal BIGINT,
                OUT p_diskon BIGINT,
                OUT p_resi VARCHAR(100),
                OUT p_tanggal_resi DATETIME
            )
            SQL SECURITY DEFINER
            BEGIN
                DECLARE v_pengguna_id BIGINT UNSIGNED DEFAULT fn_sesi_pengguna();
                DECLARE v_pemilik_id BIGINT UNSIGNED DEFAULT NULL;
                DECLARE CONTINUE HANDLER FOR NOT FOUND SET p_id = NULL;
                DECLARE EXIT HANDLER FOR SQLEXCEPTION
                BEGIN
                    ROLLBACK;
                    RESIGNAL;
                END;

                SET p_id = NULL;
                IF v_pengguna_id IS NULL OR v_pengguna_id = 0 THEN
                    SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Identitas member tidak tersedia';
                END IF;

                START TRANSACTION;
                SELECT id, pengguna_id, status, subtotal, diskon, resi, tanggal_resi
                  INTO p_id, v_pemilik_id, p_status, p_subtotal, p_diskon, p_resi, p_tanggal_resi
                  FROM pesanan
                 WHERE nomor = p_nomor AND token = p_token
                 LIMIT 1 FOR UPDATE;

                IF p_id IS NULL OR v_pemilik_id IS NOT NULL THEN
                    SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Pesanan tidak tersedia untuk diklaim';
                END IF;

                UPDATE pesanan
                   SET pengguna_id = v_pengguna_id, updated_at = NOW()
                 WHERE id = p_id AND pengguna_id IS NULL;

                IF ROW_COUNT() <> 1 THEN
                    SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Pesanan sudah diklaim';
                END IF;

                UPDATE voucher_pemakaian
                   SET pengguna_id = v_pengguna_id, updated_at = NOW()
                 WHERE pesanan_id = p_id AND pengguna_id IS NULL;

                COMMIT;
            END
        SQLPROC);
    }

    public function down(): void
    {
        DB::unprepared('DROP PROCEDURE IF EXISTS sp_klaim_pesanan_member');
        DB::unprepared('DROP VIEW IF EXISTS v_member_pesanan_sesi');
        DB::unprepared(<<<'SQL'
            CREATE SQL SECURITY DEFINER VIEW v_member_pesanan_sesi AS
            SELECT id, pengguna_id, nomor, status, subtotal, diskon, ongkir, total, resi, created_at
            FROM pesanan
            WHERE pengguna_id = fn_sesi_pengguna()
        SQL);
    }
};
