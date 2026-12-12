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
        Schema::create('laporan_bimbingan_pesans', function (Blueprint $table) {
            $table->id();
            $table->foreignId('laporan_bimbingan_id')->constrained('laporan_bimbingans')->cascadeOnDelete();
            $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
            $table->string('peran_pengirim', 30);
            $table->text('pesan');
            $table->boolean('is_quick_template')->default(false);
            $table->timestamps();

            $table->index(['laporan_bimbingan_id', 'created_at']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('laporan_bimbingan_pesans');
    }
};
