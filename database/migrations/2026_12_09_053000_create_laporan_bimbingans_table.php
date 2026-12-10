<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('laporan_bimbingans', function (Blueprint $table) {
            $table->id();
            $table->foreignId('pelapor_id')->constrained('users')->cascadeOnDelete();
            $table->string('peran_pelapor', 30);
            $table->foreignId('terlapor_id')->nullable()->constrained('users')->nullOnDelete();
            $table->string('kategori', 60);
            $table->string('judul');
            $table->string('status', 30)->default('Menunggu');
            $table->foreignId('ditangani_oleh_id')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('last_message_at')->nullable();
            $table->timestamps();

            $table->index(['peran_pelapor', 'status']);
            $table->index('pelapor_id');
            $table->index('last_message_at');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('laporan_bimbingans');
    }
};
