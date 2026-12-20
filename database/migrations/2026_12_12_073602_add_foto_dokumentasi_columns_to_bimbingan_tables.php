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
        Schema::table('konsultasi_akademiks', function (Blueprint $table) {
            if (! Schema::hasColumn('konsultasi_akademiks', 'foto_dokumentasi')) {
                $table->string('foto_dokumentasi')->nullable()->after('lampiran_krs');
            }
        });

        Schema::table('skripsi_dokumens', function (Blueprint $table) {
            if (! Schema::hasColumn('skripsi_dokumens', 'foto_dokumentasi')) {
                $table->string('foto_dokumentasi')->nullable()->after('catatan_akhir_dosen');
            }
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('konsultasi_akademiks', function (Blueprint $table) {
            if (Schema::hasColumn('konsultasi_akademiks', 'foto_dokumentasi')) {
                $table->dropColumn('foto_dokumentasi');
            }
        });

        Schema::table('skripsi_dokumens', function (Blueprint $table) {
            if (Schema::hasColumn('skripsi_dokumens', 'foto_dokumentasi')) {
                $table->dropColumn('foto_dokumentasi');
            }
        });
    }
};
