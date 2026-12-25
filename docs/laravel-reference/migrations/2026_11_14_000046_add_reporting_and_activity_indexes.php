<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    private array $indexes = [
        ['pesanan', ['tanggal_resi', 'status'], 'idx_pesanan_resi_status'],
        ['pesanan', ['pengguna_id', 'created_at'], 'idx_pesanan_user_created'],
        ['pesanan_item', ['produk_id', 'pesanan_id'], 'idx_order_item_product_order'],
        ['pesanan_item', ['pesanan_id', 'kategori_produk'], 'idx_order_item_category'],
        ['aktivitas_pengguna', ['ip_hash', 'terjadi_pada'], 'idx_activity_ip_time'],
        ['audit_log', ['entitas', 'entitas_id', 'terjadi_pada'], 'idx_audit_entity_time'],
        ['notifikasi', ['pengguna_id', 'dibaca_pada', 'created_at'], 'idx_notification_user_read'],
        ['produk', ['aktif', 'kategori', 'nama_id'], 'idx_product_active_category'],
        ['pengguna', ['peran', 'aktif', 'dihapus_pada'], 'idx_user_role_active'],
    ];

    public function up(): void
    {
        foreach ($this->indexes as [$table, $columns, $name]) $this->addIfMissing($table, $columns, $name);
    }

    public function down(): void
    {
        foreach ($this->indexes as [$table, $columns, $name]) $this->dropIfPresent($table, $name);
    }

    private function addIfMissing(string $table, array $columns, string $name): void
    {
        if (!Schema::hasTable($table)) return;
        $exists = collect(DB::select("SHOW INDEX FROM `{$table}`"))->contains(fn ($row) => ($row->Key_name ?? null) === $name);
        if (!$exists) Schema::table($table, fn (Blueprint $blueprint) => $blueprint->index($columns, $name));
    }

    private function dropIfPresent(string $table, string $name): void
    {
        if (!Schema::hasTable($table)) return;
        $exists = collect(DB::select("SHOW INDEX FROM `{$table}`"))->contains(fn ($row) => ($row->Key_name ?? null) === $name);
        if ($exists) Schema::table($table, fn (Blueprint $blueprint) => $blueprint->dropIndex($name));
    }
};
