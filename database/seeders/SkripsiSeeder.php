<?php

namespace Database\Seeders;

use App\Models\Skripsi;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Database\Seeder;

class SkripsiSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $prodi = (string) config('simbim.prodi', 'Pendidikan Sistem dan Teknologi Informasi (PSTI)');

        // 1. Akun Dewan Skripsi
        $dewan = User::updateOrCreate(
            ['email' => 'dewanskripsi@gmail.com'],
            [
                'name' => 'Dewan Skripsi',
                'role' => 'dewan_skripsi',
                'nomor_induk' => '197908202005011004',
                'nip' => '197908202005011004',
                'program_studi' => $prodi,
                'password' => 'password',
            ]
        );

        User::updateOrCreate(
            ['email' => 'dskripsi@gmail.com'],
            [
                'name' => 'Dewan Skripsi',
                'role' => 'dewan_skripsi',
                'nomor_induk' => '197908202005011003',
                'nip' => '197908202005011003',
                'program_studi' => $prodi,
                'password' => 'password',
            ]
        );

        // Akun dewan alternatif / existing
        User::updateOrCreate(
            ['email' => 'dewan@gmail.com'],
            [
                'name' => 'Prof. Dr. Ir. Dewan Skripsi, M.Sc.',
                'role' => 'dewan_skripsi',
                'nomor_induk' => '197908202005011002',
                'nip' => '197908202005011002',
                'program_studi' => $prodi,
                'password' => 'password',
            ]
        );

        // 2. Akun Dosen dengan Bidang Kepakaran berbeda
        $dosen1 = User::updateOrCreate(
            ['email' => 'dosen@gmail.com'],
            [
                'name' => 'Dr. Siti Rahmawati, M.Kom.',
                'role' => 'dosen',
                'nomor_induk' => '198503152010122001',
                'nip' => '198503152010122001',
                'program_studi' => $prodi,
                'bidang_kepakaran' => 'Software Engineering & UI/UX',
                'password' => 'password',
            ]
        );

        $dosen2 = User::updateOrCreate(
            ['email' => 'teuku.muhammad@gmail.com'],
            [
                'name' => 'Dr. Ir. Teuku Muhammad, M.T.',
                'role' => 'dosen',
                'nomor_induk' => '198005122008011003',
                'nip' => '198005122008011003',
                'program_studi' => $prodi,
                'bidang_kepakaran' => 'Artificial Intelligence & NLP',
                'password' => 'password',
            ]
        );

        $dosen3 = User::updateOrCreate(
            ['email' => 'ahmad.rizal@gmail.com'],
            [
                'name' => 'Prof. Dr. Ir. Ahmad Rizal, M.T.',
                'role' => 'dosen',
                'nomor_induk' => '197211181997021001',
                'nip' => '197211181997021001',
                'program_studi' => $prodi,
                'bidang_kepakaran' => 'Pendidikan Teknologi Informasi',
                'password' => 'password',
            ]
        );

        $dosen4 = User::updateOrCreate(
            ['email' => 'hendra@gmail.com'],
            [
                'name' => 'Dr. Ir. Hendra, M.T.',
                'role' => 'dosen',
                'nomor_induk' => '198909142019031011',
                'nip' => '198909142019031011',
                'program_studi' => $prodi,
                'bidang_kepakaran' => 'Jaringan Komputer & Keamanan Siber',
                'password' => 'password',
            ]
        );

        // 3. Mahasiswa & Data Skripsi 5 Tahapan Lengkap

        // Mhs 1: Andi Pratama - Proses Bimbingan Aktif
        $mhs1 = User::updateOrCreate(
            ['email' => 'mahasiswa@gmail.com'],
            [
                'name' => 'Andi Pratama',
                'role' => 'mahasiswa',
                'nomor_induk' => '2108107010001',
                'nim' => '2108107010001',
                'program_studi' => $prodi,
                'password' => 'password',
            ]
        );

        Skripsi::updateOrCreate(
            ['mahasiswa_id' => $mhs1->id],
            [
                'judul' => 'Rancang Bangun Sistem Informasi Bimbingan Tugas Akhir Berbasis Web Menggunakan Framework Laravel',
                'bidang_minat' => 'Software Engineering & UI/UX',
                'tahap' => 'Proses Bimbingan Aktif',
                'tahun_akademik' => '2026/2027',
                'angkatan' => '2021',
                'pembimbing_1_id' => $dosen1->id,
                'pembimbing_1_nama' => $dosen1->name,
                'pembimbing_2_id' => $dosen2->id,
                'pembimbing_2_nama' => $dosen2->name,
                'penguji_1_id' => $dosen3->id,
                'penguji_1_nama' => $dosen3->name,
                'penguji_2_id' => $dosen4->id,
                'penguji_2_nama' => $dosen4->name,
                'penguji_3_id' => $dosen2->id,
                'penguji_3_nama' => $dosen2->name,
                'status_kualifikasi' => 'Lolos',
                'portofolio_kualifikasi' => [
                    ['nama' => 'Proposal Riset Awal', 'file' => '01_Proposal_Andi.pdf', 'status' => 'Terverifikasi'],
                    ['nama' => 'KHS & Transkrip Nilai', 'file' => '02_Transkrip_Andi.pdf', 'status' => 'Terverifikasi'],
                    ['nama' => 'Surat Bebas Prasyarat', 'file' => '03_Prasyarat_Andi.pdf', 'status' => 'Terverifikasi'],
                    ['nama' => 'Sertifikat Seminar Nasional', 'file' => '04_Semnas_Andi.pdf', 'status' => 'Terverifikasi'],
                    ['nama' => 'Review Literatur Awal', 'file' => '05_Literatur_Andi.pdf', 'status' => 'Terverifikasi'],
                ],
                'penguji_kualifikasi_ids' => [$dosen1->id, $dosen3->id, $dosen4->id],
                'jadwal_kualifikasi' => Carbon::now()->subMonths(2)->setTime(10, 0),
                'ruangan_kualifikasi' => 'Ruang Kualifikasi PSTI Lt. 2',
                'jalur_pembimbing' => 'usulan_mahasiswa',
                'usulan_pembimbing_1_id' => $dosen1->id,
                'status_persetujuan_usulan' => 'Divalidasi Dewan',
                'nomor_sk_pembimbing' => 'SK-PB/PSTI-PWK/2026/0001',
                'tanggal_sk_pembimbing' => Carbon::now()->subMonths(1)->toDateString(),
                'status_sempro' => 'Fix/Disetujui',
                'file_proposal' => 'Proposal_Sempro_Andi_Pratama.pdf',
                'penguji_sempro_ids' => [$dosen2->id, $dosen3->id, $dosen4->id],
                'jadwal_sempro' => Carbon::now()->subWeeks(3)->setTime(13, 0),
                'ruangan_sempro' => 'Ruang Seminar 1 PSTI',
                'siap_input_sias' => true,
                'total_bimbingan' => 8,
                'acc_pembimbing' => false,
                'skor_ptesol' => 465,
                'sertifikat_kompetensi' => 'BNSP Junior Web Developer',
                'jalur_kelulusan' => 'skripsi',
                'wajib_revisi_pasca_sidang' => true,
                'status_pendaftaran_sidang' => 'Belum Mendaftar',
                'status_sidang' => 'Belum Sidang',
                'status_kelulusan' => 'Belum Lulus',
            ]
        );

        // Mhs 2: Siti Sarah - Siap Sidang (Menunggu Approval Pendaftaran Sidang Dewan)
        $mhs2 = User::updateOrCreate(
            ['email' => 'siti.sarah@gmail.com'],
            [
                'name' => 'Siti Sarah',
                'role' => 'mahasiswa',
                'nomor_induk' => '2108107010014',
                'nim' => '2108107010014',
                'program_studi' => $prodi,
                'password' => 'password',
            ]
        );

        Skripsi::updateOrCreate(
            ['mahasiswa_id' => $mhs2->id],
            [
                'judul' => 'Implementasi Algoritma YOLOv8 untuk Deteksi Kematangan Buah Kopi PSTI Berbasis Citra Digital',
                'bidang_minat' => 'Artificial Intelligence & NLP',
                'tahap' => 'Siap Sidang',
                'tahun_akademik' => '2026/2027',
                'angkatan' => '2021',
                'pembimbing_1_id' => $dosen1->id,
                'pembimbing_1_nama' => $dosen1->name,
                'pembimbing_2_id' => $dosen4->id,
                'pembimbing_2_nama' => $dosen4->name,
                'penguji_1_id' => $dosen2->id,
                'penguji_1_nama' => $dosen2->name,
                'penguji_2_id' => $dosen3->id,
                'penguji_2_nama' => $dosen3->name,
                'penguji_3_id' => $dosen4->id,
                'penguji_3_nama' => $dosen4->name,
                'status_kualifikasi' => 'Lolos',
                'jalur_pembimbing' => 'penunjukan_langsung',
                'status_persetujuan_usulan' => 'Penunjukan Langsung',
                'nomor_sk_pembimbing' => 'SK-PB/PSTI-PWK/2026/0002',
                'tanggal_sk_pembimbing' => Carbon::now()->subMonths(2)->toDateString(),
                'status_sempro' => 'Fix/Disetujui',
                'siap_input_sias' => true,
                'total_bimbingan' => 14,
                'acc_pembimbing' => true,
                'catatan_pembimbing' => 'Naskah skripsi Bab 1 s/d Bab 5 sudah lengkap dan memenuhi 14x bimbingan.',
                'file_syarat_sidang' => 'berkas_syarat_sidang_siti_sarah.pdf',
                'skor_ptesol' => 485,
                'sertifikat_kompetensi' => 'BNSP Associate Data Scientist',
                'sertifikat_kewirausahaan' => 'Digital Talent Kominfo — Technopreneur',
                'jalur_kelulusan' => 'skripsi',
                'wajib_revisi_pasca_sidang' => true,
                'syarat_sidang_terverifikasi_admin' => true,
                'status_pendaftaran_sidang' => 'Menunggu Persetujuan',
                'status_sidang' => 'Belum Sidang',
                'status_kelulusan' => 'Belum Lulus',
            ]
        );

        // Mhs 3: Budi Santoso - Penyusunan Proposal (Plotting Belum Lengkap)
        $mhs3 = User::updateOrCreate(
            ['email' => 'budi.santoso@gmail.com'],
            [
                'name' => 'Budi Santoso',
                'role' => 'mahasiswa',
                'nomor_induk' => '2108107010025',
                'nim' => '2108107010025',
                'program_studi' => $prodi,
                'password' => 'password',
            ]
        );

        Skripsi::updateOrCreate(
            ['mahasiswa_id' => $mhs3->id],
            [
                'judul' => 'Pengembangan Model NLP IndoBERT untuk Analisis Kepuasan Pengguna Aplikasi Mobile Learning',
                'bidang_minat' => 'Artificial Intelligence & NLP',
                'tahap' => 'Penyusunan Proposal',
                'tahun_akademik' => '2026/2027',
                'angkatan' => '2022',
                'status_kualifikasi' => 'Menunggu Plotting',
                'portofolio_kualifikasi' => [
                    ['nama' => 'Proposal Riset Awal', 'file' => '01_Proposal_Budi.pdf', 'status' => 'Menunggu Verifikasi'],
                    ['nama' => 'KHS & Transkrip Nilai', 'file' => '02_KHS_Budi.pdf', 'status' => 'Terverifikasi'],
                    ['nama' => 'Surat Keterangan Bebas Prasyarat', 'file' => '03_Prasyarat_Budi.pdf', 'status' => 'Terverifikasi'],
                    ['nama' => 'Sertifikat Seminar Nasional', 'file' => '04_Seminar_Budi.pdf', 'status' => 'Menunggu Verifikasi'],
                    ['nama' => 'Draft Review Literatur', 'file' => '05_Literatur_Budi.pdf', 'status' => 'Menunggu Verifikasi'],
                ],
                'jalur_pembimbing' => 'usulan_mahasiswa',
                'usulan_pembimbing_1_id' => $dosen2->id,
                'status_persetujuan_usulan' => 'Disetujui Calon Dosen',
                'pembimbing_1_id' => $dosen2->id,
                'pembimbing_1_nama' => $dosen2->name,
                'pembimbing_2_id' => null,
                'pembimbing_2_nama' => null,
                'penguji_1_id' => null,
                'penguji_1_nama' => null,
                'penguji_2_id' => null,
                'penguji_2_nama' => null,
                'status_sempro' => 'Menunggu Plotting',
                'file_proposal' => 'Proposal_Bab1_3_Budi_Santoso.pdf',
                'total_bimbingan' => 3,
                'acc_pembimbing' => false,
                'skor_ptesol' => 430,
                'jalur_kelulusan' => 'skripsi',
                'status_pendaftaran_sidang' => 'Belum Mendaftar',
                'status_sidang' => 'Belum Sidang',
                'status_kelulusan' => 'Belum Lulus',
            ]
        );

        // Mhs 4: Cut Meutia - Revisi Final (Pasca-Sidang, Verifikasi & Rekap Nilai)
        $mhs4 = User::updateOrCreate(
            ['email' => 'cut.meutia@gmail.com'],
            [
                'name' => 'Cut Meutia',
                'role' => 'mahasiswa',
                'nomor_induk' => '2108107010033',
                'nim' => '2108107010033',
                'program_studi' => $prodi,
                'password' => 'password',
            ]
        );

        Skripsi::updateOrCreate(
            ['mahasiswa_id' => $mhs4->id],
            [
                'judul' => 'Audit Keamanan Sistem Informasi Akademik Menggunakan Kerangka Kerja NIST CSF 2.0',
                'bidang_minat' => 'Cyber Security & Governance',
                'tahap' => 'Revisi Final',
                'pembimbing_1_id' => $dosen1->id,
                'pembimbing_1_nama' => $dosen1->name,
                'pembimbing_2_id' => $dosen2->id,
                'pembimbing_2_nama' => $dosen2->name,
                'penguji_1_id' => $dosen3->id,
                'penguji_1_nama' => $dosen3->name,
                'penguji_2_id' => $dosen4->id,
                'penguji_2_nama' => $dosen4->name,
                'total_bimbingan' => 12,
                'acc_pembimbing' => true,
                'status_pendaftaran_sidang' => 'Disetujui',
                'jadwal_sidang' => Carbon::now()->subDays(5)->setTime(10, 0),
                'ruangan_sidang' => 'Ruang Sidang Utama Lt. 2',
                'status_sidang' => 'Selesai',
                'file_revisi_final' => 'revisi_final_cut_meutia.pdf',
                'catatan_revisi_final' => 'Telah diperbaiki sesuai catatan dewan penguji: penambahan diagram arsitektur dan penyesuaian mitigasi risiko.',
                'tanggal_unggah_revisi' => Carbon::now()->subDays(2),
                'status_kelulusan' => 'Revisi Sidang',
            ]
        );

        // Mhs 5: Fajar Ramadhan - Lulus / Selesai (SKL Dikeluarkan, Siap Yudisium)
        $mhs5 = User::updateOrCreate(
            ['email' => 'fajar.ramadhan@gmail.com'],
            [
                'name' => 'Fajar Ramadhan',
                'role' => 'mahasiswa',
                'nomor_induk' => '2108107010042',
                'nim' => '2108107010042',
                'program_studi' => $prodi,
                'password' => 'password',
            ]
        );

        Skripsi::updateOrCreate(
            ['mahasiswa_id' => $mhs5->id],
            [
                'judul' => 'Penerapan Algoritma Dijkstra Pada Sistem Informasi Navigasi Kampus PSTI UPI',
                'bidang_minat' => 'Data Science & Sistem Informasi',
                'tahap' => 'Lulus/Selesai',
                'tahun_akademik' => '2025/2026',
                'angkatan' => '2021',
                'pembimbing_1_id' => $dosen1->id,
                'pembimbing_1_nama' => $dosen1->name,
                'pembimbing_2_id' => $dosen3->id,
                'pembimbing_2_nama' => $dosen3->name,
                'penguji_1_id' => $dosen2->id,
                'penguji_1_nama' => $dosen2->name,
                'penguji_2_id' => $dosen4->id,
                'penguji_2_nama' => $dosen4->name,
                'penguji_3_id' => $dosen3->id,
                'penguji_3_nama' => $dosen3->name,
                'status_kualifikasi' => 'Lolos',
                'jalur_pembimbing' => 'usulan_mahasiswa',
                'nomor_sk_pembimbing' => 'SK-PB/PSTI-PWK/2025/0042',
                'tanggal_sk_pembimbing' => Carbon::now()->subMonths(6)->toDateString(),
                'status_sempro' => 'Fix/Disetujui',
                'siap_input_sias' => true,
                'total_bimbingan' => 14,
                'acc_pembimbing' => true,
                'skor_ptesol' => 510,
                'sertifikat_kompetensi' => 'MTCNA MikroTik Certified',
                'sertifikat_kewirausahaan' => 'Digital Talent Entrepreneurship',
                'jalur_kelulusan' => 'artikel',
                'bukti_publish_artikel' => 'LoA_Jurnal_SINTA2_Fajar_Ramadhan.pdf',
                'wajib_revisi_pasca_sidang' => false,
                'syarat_sidang_terverifikasi_admin' => true,
                'status_pendaftaran_sidang' => 'Disetujui',
                'jadwal_sidang' => Carbon::now()->subDays(20)->setTime(9, 0),
                'ruangan_sidang' => 'Ruang Sidang 1, Lt. 3',
                'status_sidang' => 'Selesai',
                'file_revisi_final' => 'naskah_final_fajar_ramadhan.pdf',
                'catatan_revisi_final' => 'Jalur Artikel Terpublikasi (bebas revisi pasca-sidang).',
                'tanggal_unggah_revisi' => Carbon::now()->subDays(15),
                'nilai_pembimbing_1' => 88.5,
                'nilai_pembimbing_2' => 89.0,
                'nilai_penguji_1' => 87.0,
                'nilai_penguji_2' => 88.0,
                'nilai_akhir' => 88.13,
                'nilai_huruf' => 'A',
                'status_kelulusan' => 'Lulus/Selesai',
                'tanggal_lulus' => Carbon::now()->subDays(10)->toDateString(),
                'no_surat_keterangan' => 'SKL/FT-PSTI/SKR/2026/089',
                'catatan_dewan' => 'Mahasiswa dinyatakan Lulus Sidang Tugas Akhir jalur publikasi artikel.',
            ]
        );

        // Mhs 6: Rizky Maulana - Siap Sidang (Jadwal Sidang Ditetapkan)
        $mhs6 = User::updateOrCreate(
            ['email' => 'rizky.maulana@gmail.com'],
            [
                'name' => 'Rizky Maulana',
                'role' => 'mahasiswa',
                'nomor_induk' => '2108107010055',
                'nim' => '2108107010055',
                'program_studi' => $prodi,
                'password' => 'password',
            ]
        );

        Skripsi::updateOrCreate(
            ['mahasiswa_id' => $mhs6->id],
            [
                'judul' => 'Sistem Deteksi Intrusi Jaringan Internet of Things (IoT) Berbasis Deep Autoencoder',
                'bidang_minat' => 'Cyber Security',
                'tahap' => 'Siap Sidang',
                'pembimbing_1_id' => $dosen2->id,
                'pembimbing_1_nama' => $dosen2->name,
                'pembimbing_2_id' => $dosen4->id,
                'pembimbing_2_nama' => $dosen4->name,
                'penguji_1_id' => $dosen1->id,
                'penguji_1_nama' => $dosen1->name,
                'penguji_2_id' => $dosen3->id,
                'penguji_2_nama' => $dosen3->name,
                'total_bimbingan' => 9,
                'acc_pembimbing' => true,
                'status_pendaftaran_sidang' => 'Disetujui',
                'jadwal_sidang' => Carbon::now()->addDays(3)->setTime(9, 30),
                'ruangan_sidang' => 'Ruang Multimedia Utama PSTI UPI',
                'jenis_sidang' => 'Sidang Skripsi / Munaqasyah',
                'status_sidang' => 'Dijadwalkan',
                'status_kelulusan' => 'Belum Lulus',
            ]
        );
    }
}
