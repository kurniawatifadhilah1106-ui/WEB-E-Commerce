<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::create('master_data_versi', function (Blueprint $table) {
            $table->id();
            $table->string('entitas', 60);
            $table->unsignedBigInteger('entitas_id');
            $table->unsignedInteger('versi');
            $table->string('aksi', 40);
            $table->json('snapshot');
            $table->foreignId('dibuat_oleh')->nullable()->constrained('pengguna')->nullOnDelete();
            $table->timestamp('created_at')->useCurrent();
            $table->unique(['entitas', 'entitas_id', 'versi'], 'master_data_versi_unique');
            $table->index(['entitas', 'entitas_id', 'created_at'], 'master_data_versi_lookup_idx');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('master_data_versi');
    }
};
