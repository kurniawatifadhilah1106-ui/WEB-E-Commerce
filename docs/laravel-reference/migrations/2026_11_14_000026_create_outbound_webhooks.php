<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::create('webhook_endpoint', function (Blueprint $table) {
            $table->id();
            $table->foreignId('dibuat_oleh')->constrained('pengguna')->cascadeOnDelete();
            $table->string('nama', 100);
            $table->string('url', 2048);
            $table->text('secret_terenkripsi');
            $table->json('events');
            $table->boolean('aktif')->default(true);
            $table->timestamps();
            $table->index(['aktif', 'id']);
        });

        Schema::create('webhook_delivery', function (Blueprint $table) {
            $table->id();
            $table->foreignId('endpoint_id')->nullable()->constrained('webhook_endpoint')->nullOnDelete();
            $table->string('event', 100);
            $table->json('payload');
            $table->string('status', 20)->default('queued');
            $table->unsignedTinyInteger('attempts')->default(0);
            $table->unsignedSmallInteger('response_code')->nullable();
            $table->text('last_error')->nullable();
            $table->timestamp('delivered_at')->nullable();
            $table->timestamps();
            $table->index(['status', 'created_at']);
            $table->index(['endpoint_id', 'created_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('webhook_delivery');
        Schema::dropIfExists('webhook_endpoint');
    }
};
