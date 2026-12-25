<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration {
    public function up(): void
    {
        // MySQL/MariaDB tidak mengizinkan user variable langsung di definisi VIEW.
        // Bungkus variabel sesi dalam stored function agar definisi view valid.
        DB::unprepared('DROP VIEW IF EXISTS v_member_pesanan_sesi');
        DB::unprepared('DROP FUNCTION IF EXISTS fn_sesi_pengguna');

        DB::unprepared(<<<'SQL'
            CREATE FUNCTION fn_sesi_pengguna()
            RETURNS BIGINT UNSIGNED
            DETERMINISTIC
            NO SQL
            RETURN CAST(@pengguna_id AS UNSIGNED)
        SQL);

        DB::unprepared(<<<'SQL'
            CREATE SQL SECURITY DEFINER VIEW v_member_pesanan_sesi AS
            SELECT id, pengguna_id, nomor, status, subtotal, diskon, ongkir, total, resi, created_at
            FROM pesanan
            WHERE pengguna_id = fn_sesi_pengguna()
        SQL);
    }

    public function down(): void
    {
        // Urutan penting: hapus view sebelum function yang dipakainya.
        DB::unprepared('DROP VIEW IF EXISTS v_member_pesanan_sesi');
        DB::unprepared('DROP FUNCTION IF EXISTS fn_sesi_pengguna');
    }
};
