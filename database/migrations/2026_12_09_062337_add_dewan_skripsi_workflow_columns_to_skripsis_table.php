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
        Schema::table('skripsis', function (Blueprint $table) {
            $table->string('tahun_akademik', 50)->default('2026/2027')->after('tahap');
            $table->string('angkatan', 10)->nullable()->after('tahun_akademik');

            // Dukungan hingga 3 Penguji (Kualifikasi, Sempro, Sidang)
            $table->foreignId('penguji_3_id')->nullable()->after('penguji_2_nama')->constrained('users')->nullOnDelete();
            $table->string('penguji_3_nama')->nullable()->after('penguji_3_id');

            // Tahap 1: Uji Kualifikasi & 5 Portofolio
            $table->string('status_kualifikasi', 50)->default('Belum Mengajukan')->after('penguji_3_nama');
            $table->json('portofolio_kualifikasi')->nullable()->after('status_kualifikasi');
            $table->json('penguji_kualifikasi_ids')->nullable()->after('portofolio_kualifikasi');
            $table->dateTime('jadwal_kualifikasi')->nullable()->after('penguji_kualifikasi_ids');
            $table->string('ruangan_kualifikasi')->nullable()->after('jadwal_kualifikasi');
            $table->string('metode_kualifikasi', 100)->default('Offline / Luring')->after('ruangan_kualifikasi');
            $table->text('catatan_kualifikasi')->nullable()->after('metode_kualifikasi');

            // Penetapan Pembimbing & Generator SK (2 Alur)
            $table->string('jalur_pembimbing', 40)->nullable()->after('catatan_kualifikasi');
            $table->foreignId('usulan_pembimbing_1_id')->nullable()->after('jalur_pembimbing')->constrained('users')->nullOnDelete();
            $table->string('status_persetujuan_usulan', 40)->default('Belum Ada')->after('usulan_pembimbing_1_id');
            $table->string('nomor_sk_pembimbing', 120)->nullable()->after('status_persetujuan_usulan');
            $table->date('tanggal_sk_pembimbing')->nullable()->after('nomor_sk_pembimbing');

            // Tahap 2: Seminar Proposal (Sempro) & SIAS Flag
            $table->string('status_sempro', 50)->default('Belum Mengajukan')->after('tanggal_sk_pembimbing');
            $table->string('file_proposal')->nullable()->after('status_sempro');
            $table->json('penguji_sempro_ids')->nullable()->after('file_proposal');
            $table->dateTime('jadwal_sempro')->nullable()->after('penguji_sempro_ids');
            $table->string('ruangan_sempro')->nullable()->after('jadwal_sempro');
            $table->string('metode_sempro', 100)->default('Offline / Luring')->after('ruangan_sempro');
            $table->boolean('siap_input_sias')->default(false)->after('metode_sempro');
            $table->text('catatan_sempro')->nullable()->after('siap_input_sias');

            // Tahap 4: Monitoring 4 Syarat Daftar Sidang & Jalur Kelulusan
            $table->unsignedSmallInteger('skor_ptesol')->nullable()->after('file_syarat_sidang');
            $table->string('sertifikat_kompetensi')->nullable()->after('skor_ptesol');
            $table->string('sertifikat_kewirausahaan')->nullable()->after('sertifikat_kompetensi');
            $table->string('jalur_kelulusan', 30)->default('skripsi')->after('sertifikat_kewirausahaan');
            $table->string('bukti_publish_artikel')->nullable()->after('jalur_kelulusan');
            $table->boolean('wajib_revisi_pasca_sidang')->default(true)->after('bukti_publish_artikel');
            $table->boolean('syarat_sidang_terverifikasi_admin')->default(false)->after('wajib_revisi_pasca_sidang');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('skripsis', function (Blueprint $table) {
            $table->dropConstrainedForeignId('penguji_3_id');
            $table->dropConstrainedForeignId('usulan_pembimbing_1_id');
            $table->dropColumn([
                'tahun_akademik',
                'angkatan',
                'penguji_3_nama',
                'status_kualifikasi',
                'portofolio_kualifikasi',
                'penguji_kualifikasi_ids',
                'jadwal_kualifikasi',
                'ruangan_kualifikasi',
                'metode_kualifikasi',
                'catatan_kualifikasi',
                'jalur_pembimbing',
                'status_persetujuan_usulan',
                'nomor_sk_pembimbing',
                'tanggal_sk_pembimbing',
                'status_sempro',
                'file_proposal',
                'penguji_sempro_ids',
                'jadwal_sempro',
                'ruangan_sempro',
                'metode_sempro',
                'siap_input_sias',
                'catatan_sempro',
                'skor_ptesol',
                'sertifikat_kompetensi',
                'sertifikat_kewirausahaan',
                'jalur_kelulusan',
                'bukti_publish_artikel',
                'wajib_revisi_pasca_sidang',
                'syarat_sidang_terverifikasi_admin',
            ]);
        });
    }
};
