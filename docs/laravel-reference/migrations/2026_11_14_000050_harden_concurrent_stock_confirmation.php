<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration {
    private function installProcedure(): void
    {
        DB::unprepared('DROP PROCEDURE IF EXISTS sp_konfirmasi_pembayaran');
        DB::unprepared(<<<'SQL'
            CREATE PROCEDURE sp_konfirmasi_pembayaran(IN p_pesanan_id BIGINT, IN p_admin_id BIGINT)
            BEGIN
                DECLARE v_status VARCHAR(40);
                DECLARE EXIT HANDLER FOR SQLEXCEPTION
                BEGIN
                    ROLLBACK;
                    RESIGNAL;
                END;
                START TRANSACTION;
                SELECT status INTO v_status FROM pesanan WHERE id = p_pesanan_id FOR UPDATE;
                IF v_status NOT IN ('menunggu_konfirmasi', 'bukti_ditolak') THEN
                    SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Status pesanan tidak dapat dikonfirmasi';
                END IF;
                -- No-op UPDATE ini sengaja mengambil row lock produk sebelum stock check.
                UPDATE produk pr
                   JOIN (SELECT produk_id, SUM(jumlah) AS total_jumlah FROM pesanan_item WHERE pesanan_id=p_pesanan_id GROUP BY produk_id) pi ON pi.produk_id=pr.id
                   SET pr.stok=pr.stok WHERE pr.preorder=0;
                IF EXISTS (
                    SELECT 1 FROM (SELECT produk_id, SUM(jumlah) AS total_jumlah FROM pesanan_item WHERE pesanan_id=p_pesanan_id GROUP BY produk_id) pi
                    JOIN produk pr ON pr.id=pi.produk_id
                    WHERE pr.preorder=0 AND pr.stok<pi.total_jumlah
                ) THEN SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Stok produk tidak mencukupi'; END IF;
                UPDATE produk pr
                   JOIN (SELECT produk_id, SUM(jumlah) AS total_jumlah FROM pesanan_item WHERE pesanan_id=p_pesanan_id GROUP BY produk_id) pi ON pi.produk_id=pr.id
                   SET pr.stok=pr.stok-pi.total_jumlah WHERE pr.preorder=0;
                INSERT INTO mutasi_stok (produk_id,pesanan_id,jumlah,alasan,oleh,created_at,updated_at)
                SELECT pr.id,p_pesanan_id,-pi.total_jumlah,'Pembayaran dikonfirmasi',p_admin_id,NOW(),NOW()
                  FROM (SELECT produk_id,SUM(jumlah) AS total_jumlah FROM pesanan_item WHERE pesanan_id=p_pesanan_id GROUP BY produk_id) pi
                  JOIN produk pr ON pr.id=pi.produk_id WHERE pr.preorder=0;
                UPDATE pesanan SET status='dikemas',batas_waktu=NULL WHERE id=p_pesanan_id;
                UPDATE bukti_pembayaran SET status='diterima',diperiksa_oleh=p_admin_id,updated_at=NOW() WHERE pesanan_id=p_pesanan_id;
                INSERT INTO riwayat_status_pesanan (pesanan_id,dari_status,ke_status,diubah_oleh,terjadi_pada)
                VALUES (p_pesanan_id,v_status,'dikemas',p_admin_id,NOW());
                COMMIT;
            END
        SQL);
    }

    public function up(): void { $this->installProcedure(); }
    public function down(): void { $this->installProcedure(); }
};
