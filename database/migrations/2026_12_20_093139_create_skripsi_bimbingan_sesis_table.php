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
        Schema::create('skripsi_bimbingan_sesis', function (Blueprint $table) {
            $table->id();
            $table->foreignId('skripsi_dokumen_id')->nullable()->constrained('skripsi_dokumens')->cascadeOnDelete();
            $table->foreignId('mahasiswa_id')->constrained('users')->cascadeOnDelete();
            $table->foreignId('dosen_pembimbing_id')->nullable()->constrained('users')->nullOnDelete();
            $table->string('bab_topik');
            $table->text('detail_agenda')->nullable();
            $table->string('nama_file')->nullable();
            $table->string('file_path')->nullable();
            $table->date('tanggal_bimbingan')->nullable();
            $table->string('waktu_bimbingan', 50)->nullable();
            $table->string('tempat')->nullable();
            $table->string('status', 40)->default('Proses')->index();
            $table->text('catatan_dosen')->nullable();
            $table->string('foto_dokumentasi')->nullable();
            $table->timestamps();

            $table->index(['mahasiswa_id', 'status'], 'skripsi_sesi_mhs_status_idx');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('skripsi_bimbingan_sesis');
    }
};
