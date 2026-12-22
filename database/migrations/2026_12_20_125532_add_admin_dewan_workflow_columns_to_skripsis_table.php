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
        Schema::table('skripsis', function (Blueprint $table): void {
            // 4 syarat Uji Kualifikasi (diupload Admin)
            if (! Schema::hasColumn('skripsis', 'kualifikasi_ptesol_file')) {
                $table->string('kualifikasi_ptesol_file')->nullable()->after('status_kualifikasi');
            }
            if (! Schema::hasColumn('skripsis', 'kualifikasi_kewirausahaan_file')) {
                $table->string('kualifikasi_kewirausahaan_file')->nullable()->after('kualifikasi_ptesol_file');
            }
            if (! Schema::hasColumn('skripsis', 'kualifikasi_kompetensi_file')) {
                $table->string('kualifikasi_kompetensi_file')->nullable()->after('kualifikasi_kewirausahaan_file');
            }
            if (! Schema::hasColumn('skripsis', 'jalur_tugas_akhir')) {
                $table->string('jalur_tugas_akhir', 30)->nullable()->default('skripsi')->after('kualifikasi_kompetensi_file');
            }
            if (! Schema::hasColumn('skripsis', 'status_berkas_kualifikasi')) {
                $table->string('status_berkas_kualifikasi', 40)->default('Menunggu Upload')->after('jalur_tugas_akhir');
            }
            if (! Schema::hasColumn('skripsis', 'catatan_berkas_kualifikasi')) {
                $table->text('catatan_berkas_kualifikasi')->nullable()->after('status_berkas_kualifikasi');
            }

            // Gelombang & SK Massal Pembimbing / Lulus Sempro
            if (! Schema::hasColumn('skripsis', 'gelombang_sk')) {
                $table->string('gelombang_sk', 100)->nullable()->after('nomor_sk_pembimbing');
            }
            if (! Schema::hasColumn('skripsis', 'rekomendasi_pembimbing_teks')) {
                $table->string('rekomendasi_pembimbing_teks')->nullable()->after('usulan_pembimbing_1_id');
            }
            if (! Schema::hasColumn('skripsis', 'nomor_sk_sempro')) {
                $table->string('nomor_sk_sempro', 120)->nullable()->after('status_sempro');
            }
            if (! Schema::hasColumn('skripsis', 'tanggal_sk_sempro')) {
                $table->date('tanggal_sk_sempro')->nullable()->after('nomor_sk_sempro');
            }
            if (! Schema::hasColumn('skripsis', 'gelombang_sempro')) {
                $table->string('gelombang_sempro', 100)->nullable()->after('tanggal_sk_sempro');
            }

            // 15 Syarat Pendaftaran Ujian Sidang (Tabel Atas — diinput Admin)
            if (! Schema::hasColumn('skripsis', 'syarat_sidang_prodi_15')) {
                $table->json('syarat_sidang_prodi_15')->nullable()->after('syarat_sidang_terverifikasi_admin');
            }
            if (! Schema::hasColumn('skripsis', 'status_berkas_sidang_15')) {
                $table->string('status_berkas_sidang_15', 40)->default('Belum Lengkap')->after('syarat_sidang_prodi_15');
            }

            // Approve Ujian Terlaksana di Jadwal Ujian (Dewan)
            if (! Schema::hasColumn('skripsis', 'ujian_sidang_terlaksana')) {
                $table->boolean('ujian_sidang_terlaksana')->default(false)->after('status_sidang');
            }
            if (! Schema::hasColumn('skripsis', 'tanggal_approve_sidang_terlaksana')) {
                $table->timestamp('tanggal_approve_sidang_terlaksana')->nullable()->after('ujian_sidang_terlaksana');
            }

            // 5 Berkas Pasca Ujian Sidang (Tabel Bawah — unggah massal Admin)
            if (! Schema::hasColumn('skripsis', 'berkas_pasca_sidang_5')) {
                $table->json('berkas_pasca_sidang_5')->nullable()->after('tanggal_approve_sidang_terlaksana');
            }
            if (! Schema::hasColumn('skripsis', 'status_berkas_pasca_5')) {
                $table->string('status_berkas_pasca_5', 40)->default('Menunggu Ujian')->after('berkas_pasca_sidang_5');
            }
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('skripsis', function (Blueprint $table): void {
            $columns = [
                'kualifikasi_ptesol_file',
                'kualifikasi_kewirausahaan_file',
                'kualifikasi_kompetensi_file',
                'jalur_tugas_akhir',
                'status_berkas_kualifikasi',
                'catatan_berkas_kualifikasi',
                'gelombang_sk',
                'rekomendasi_pembimbing_teks',
                'nomor_sk_sempro',
                'tanggal_sk_sempro',
                'gelombang_sempro',
                'syarat_sidang_prodi_15',
                'status_berkas_sidang_15',
                'ujian_sidang_terlaksana',
                'tanggal_approve_sidang_terlaksana',
                'berkas_pasca_sidang_5',
                'status_berkas_pasca_5',
            ];

            $existing = array_filter($columns, fn (string $col): bool => Schema::hasColumn('skripsis', $col));
            if (! empty($existing)) {
                $table->dropColumn($existing);
            }
        });
    }
};
