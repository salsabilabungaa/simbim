<?php

namespace App\Http\Controllers\Dosen;

use App\Models\User;
use App\Services\Exports\SimplePdfExporter;
use App\Services\Exports\SimpleXlsxExporter;
use Illuminate\Contracts\View\View;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Auth;

class RiwayatBimbinganController extends BaseDosenController
{
    /**
     * Menampilkan riwayat dan arsip logbook bimbingan mahasiswa oleh dosen.
     */
    public function index(): View
    {
        $user = Auth::user();
        $dosen = $this->resolveDosenProfile($user);
        $data = $this->buildRiwayatData($user);

        $statistik = $data['statistik'];
        $riwayat = $data['riwayat'];
        $mahasiswa_options = $data['mahasiswa_options'];
        $notifikasi = $this->defaultNotifikasi();

        return view('dosen.riwayat_bimbingan', compact(
            'dosen',
            'statistik',
            'riwayat',
            'mahasiswa_options',
            'notifikasi'
        ));
    }

    /**
     * Ekspor rekap logbook riwayat bimbingan dosen ke PDF atau Excel (.xlsx).
     */
    public function export(
        Request $request,
        SimplePdfExporter $pdfExporter,
        SimpleXlsxExporter $xlsxExporter
    ): Response {
        $user = Auth::user();
        $dosen = $this->resolveDosenProfile($user);
        $data = $this->buildRiwayatData($user);

        $nimFilter = trim((string) $request->query('mahasiswa', 'semua'));
        $semesterKey = trim((string) $request->query('semester', '2026_genap'));
        $format = strtolower(trim((string) $request->query('format', 'pdf')));
        $kategoriFilter = strtolower(trim((string) $request->query('kategori', '')));
        $statusFilter = trim((string) $request->query('status', ''));
        $searchFilter = strtolower(trim((string) $request->query('search', '')));

        $semesterLabel = match ($semesterKey) {
            '2026_ganjil' => 'Ganjil 2026/2027',
            default => 'Genap 2026/2027',
        };

        $filtered = array_values(array_filter(
            $data['riwayat'],
            function (array $item) use ($nimFilter, $kategoriFilter, $statusFilter, $searchFilter): bool {
                if ($nimFilter !== '' && $nimFilter !== 'semua' && (string) $item['nim'] !== $nimFilter) {
                    return false;
                }
                if ($kategoriFilter !== '' && strtolower((string) $item['kategori_key']) !== $kategoriFilter) {
                    return false;
                }
                if ($statusFilter !== '' && (string) $item['status'] !== $statusFilter) {
                    return false;
                }
                if ($searchFilter !== '') {
                    $haystack = strtolower(implode(' ', [
                        (string) ($item['mahasiswa'] ?? ''),
                        (string) ($item['nim'] ?? ''),
                        (string) ($item['topik'] ?? ''),
                        (string) ($item['catatan'] ?? ''),
                    ]));
                    if (! str_contains($haystack, $searchFilter)) {
                        return false;
                    }
                }

                return true;
            }
        ));

        $printedAt = now()->translatedFormat('d M Y, H:i').' WIB';
        $targetLabel = ($nimFilter !== '' && $nimFilter !== 'semua')
            ? ($filtered[0]['mahasiswa'] ?? 'NIM '.$nimFilter).' ('.$nimFilter.')'
            : 'Semua Mahasiswa Bimbingan';
        $fileSlug = ($nimFilter !== '' && $nimFilter !== 'semua')
            ? 'logbook_'.$nimFilter.'_'.now()->format('Ymd_His')
            : 'logbook_bimbingan_dosen_'.now()->format('Ymd_His');

        if ($format === 'excel') {
            $excelRows = [];
            foreach ($filtered as $idx => $item) {
                $statusStyle = match ($item['status']) {
                    'ACC' => 6,
                    'Revisi' => 7,
                    default => 5,
                };

                $excelRows[] = [
                    $idx + 1,
                    $item['tanggal']."\n".$item['waktu'].' ('.$item['metode'].')',
                    $item['mahasiswa']."\nNIM: ".$item['nim'],
                    $item['kategori'],
                    $item['topik'],
                    $item['catatan'],
                    ['value' => $item['status'], 'style' => $statusStyle, 'type' => 's'],
                ];
            }

            if ($excelRows === []) {
                $excelRows[] = ['-', '-', 'Tidak ada sesi bimbingan yang sesuai filter.', '-', '-', '-', '-'];
            }

            $xlsx = $xlsxExporter->generate([[
                'name' => 'Logbook Bimbingan',
                'title' => 'Rekap Logbook Bimbingan Dosen — BIMASTI',
                'subtitle' => 'Dosen: '.$dosen['nama'].' | Tahun Akademik: '.$semesterLabel.' | Filter: '.$targetLabel.' | Dicetak: '.$printedAt,
                'headers' => ['No', 'Tanggal & Waktu', 'Mahasiswa', 'Jenis Bimbingan', 'Topik', 'Arahan / Catatan Dosen', 'Status'],
                'widths' => [6, 26, 26, 16, 36, 44, 12],
                'rows' => $excelRows,
            ]]);

            return response($xlsx, 200, [
                'Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
                'Content-Disposition' => 'attachment; filename="'.$fileSlug.'.xlsx"',
                'Cache-Control' => 'no-store, no-cache',
            ]);
        }

        $pdfRows = [];
        foreach ($filtered as $idx => $item) {
            $pdfRows[] = [
                (string) ($idx + 1),
                $item['tanggal']."\n".$item['waktu'],
                $item['mahasiswa']."\nNIM: ".$item['nim'],
                $item['kategori'],
                $item['topik'],
                $item['catatan'],
                $item['status'],
            ];
        }

        $pdf = $pdfExporter->generateDosenLogbookPdf([
            'title' => 'REKAP LOGBOOK BIMBINGAN DOSEN',
            'subtitle' => strtoupper((string) config('simbim.universitas')).' — '.config('simbim.prodi'),
            'printed_at' => $printedAt,
            'dosen_nama' => $dosen['nama'],
            'dosen_nip' => $dosen['nip'],
            'metadata' => [
                ['label' => 'Dosen Pembimbing / Wali', 'value' => $dosen['nama'].' (NIP: '.$dosen['nip'].')'],
                ['label' => 'Mahasiswa', 'value' => $targetLabel],
                ['label' => 'Tahun Akademik', 'value' => $semesterLabel],
                ['label' => 'Total Sesi Tercetak', 'value' => count($filtered).' Sesi'],
            ],
            'rows' => $pdfRows,
            'qr_payload' => 'BIMASTI|LOGBOOK-DOSEN|'.$dosen['nip'].'|'.$semesterKey.'|'.count($filtered),
        ]);

        return response($pdf, 200, [
            'Content-Type' => 'application/pdf',
            'Content-Disposition' => 'attachment; filename="'.$fileSlug.'.pdf"',
            'Cache-Control' => 'no-store, no-cache',
        ]);
    }

    /**
     * Susun dataset riwayat bimbingan dan daftar opsi mahasiswa untuk filter cetak logbook.
     *
     * @return array{
     *     statistik: array<string, int>,
     *     riwayat: array<int, array<string, mixed>>,
     *     mahasiswa_options: array<int, array{nim: string, nama: string, kategori: string}>
     * }
     */
    protected function buildRiwayatData(?User $user): array
    {
        $prodi = (string) config('simbim.prodi');
        $metodeLuring = 'Luring ('.config('simbim.ruang_prodi').')';

        $statistik = [
            'total_sesi' => 48,
            'sesi_skripsi' => 32,
            'sesi_akademik' => 16,
            'mahasiswa_acc' => 6,
        ];

        $riwayat = [
            [
                'id' => 1,
                'tanggal' => 'Jumat, 24 Okt 2026',
                'waktu' => '09:30 - 10:30 WIB',
                'mahasiswa' => 'Andi Pratama',
                'nim' => '2108107010001',
                'angkatan' => '2021',
                'prodi' => $prodi,
                'kategori' => 'Skripsi',
                'kategori_key' => 'skripsi',
                'badge_kategori' => 'primary',
                'peran_dosen' => 'Pembimbing Utama',
                'bab' => 'Bab III (Metodologi)',
                'topik' => 'Review Flowchart, Class Diagram & Instrumen Pengujian Sistem',
                'catatan' => 'Diagram alir sistem dan relasi tabel telah valid. Revisi minor pada instrumen pengujian kuesioner kelayakan. Disetujui untuk lanjut implementasi Bab IV.',
                'metode' => $metodeLuring,
                'status' => 'ACC',
                'badge_status' => 'success',
                'dokumen' => 'Draf_Bab_III_Andi_ACC.pdf',
                'foto' => 'dokumentasi_sesi_andi.jpg',
            ],
            [
                'id' => 2,
                'tanggal' => 'Jumat, 24 Okt 2026',
                'waktu' => '14:00 - 15:00 WIB',
                'mahasiswa' => 'Cut Nadia Zahra',
                'nim' => '2108107010034',
                'angkatan' => '2021',
                'prodi' => $prodi,
                'kategori' => 'Skripsi',
                'kategori_key' => 'skripsi',
                'badge_kategori' => 'primary',
                'peran_dosen' => 'Pembimbing Utama',
                'bab' => 'Bab I (Pendahuluan)',
                'topik' => 'Konsultasi Rumusan Masalah & Justifikasi Dataset Random Forest',
                'catatan' => 'Latar belakang perlu diperkuat dengan data statistik kepuasan 2 semester terakhir. Rumusan masalah disederhanakan menjadi 3 poin.',
                'metode' => 'Daring (Google Meet)',
                'status' => 'Revisi',
                'badge_status' => 'warning',
                'dokumen' => 'Revisi_Bab_I_Nadia.pdf',
                'foto' => 'meet_cut_nadia.png',
            ],
            [
                'id' => 3,
                'tanggal' => 'Rabu, 22 Okt 2026',
                'waktu' => '10:00 - 11:30 WIB',
                'mahasiswa' => 'Siti Aisyah Putri',
                'nim' => '2108107010088',
                'angkatan' => '2021',
                'prodi' => $prodi,
                'kategori' => 'Skripsi',
                'kategori_key' => 'skripsi',
                'badge_kategori' => 'primary',
                'peran_dosen' => 'Pembimbing Pendamping',
                'bab' => 'Bab IV (Implementasi)',
                'topik' => 'Pengujian Load Balancing API & Dokumentasi Latensi Server',
                'catatan' => 'Hasil benchmark stress testing memuaskan. Tambahkan grafik komparasi performa sebelum dan sesudah microservices.',
                'metode' => 'Luring (Lab Komputer RPL)',
                'status' => 'Selesai',
                'badge_status' => 'info',
                'dokumen' => 'Bab4_Hasil_Pengujian_Siti.pdf',
                'foto' => 'sesi_lab_aisyah.jpg',
            ],
            [
                'id' => 4,
                'tanggal' => 'Selasa, 20 Okt 2026',
                'waktu' => '13:30 - 14:45 WIB',
                'mahasiswa' => 'Rahmat Hidayat',
                'nim' => '2008107010045',
                'angkatan' => '2020',
                'prodi' => $prodi,
                'kategori' => 'Skripsi',
                'kategori_key' => 'skripsi',
                'badge_kategori' => 'primary',
                'peran_dosen' => 'Pembimbing Utama',
                'bab' => 'Bab V (Penutup)',
                'topik' => 'Pemeriksaan Naskah Lengkap & Rekomendasi ACC Sidang Skripsi',
                'catatan' => 'Seluruh revisi dari Bab I s.d Bab V telah diperiksa dan disetujui. Naskah siap dijadwalkan untuk Sidang Ujian Tugas Akhir.',
                'metode' => $metodeLuring,
                'status' => 'ACC',
                'badge_status' => 'success',
                'dokumen' => 'Naskah_Lengkap_Rahmat_Final_ACC.pdf',
                'foto' => 'acc_sidang_rahmat.jpg',
            ],
            [
                'id' => 5,
                'tanggal' => 'Senin, 19 Okt 2026',
                'waktu' => '10:00 - 11:00 WIB',
                'mahasiswa' => 'Muhammad Fikri',
                'nim' => '2208107010012',
                'angkatan' => '2022',
                'prodi' => $prodi,
                'kategori' => 'Akademik',
                'kategori_key' => 'akademik',
                'badge_kategori' => 'success',
                'peran_dosen' => 'Dosen Pembimbing Akademik',
                'bab' => 'Semester 5 (88 SKS)',
                'topik' => 'Persetujuan IRS Magang Bersertifikat MBKM & Pemeriksaan Berkas KRS',
                'catatan' => 'Disetujui mengambil program Magang Pengembang Web MBKM. Konversi mata kuliah Pilihan 1, Pilihan 2, dan Proyek Perangkat Lunak disahkan.',
                'metode' => $metodeLuring,
                'status' => 'Selesai',
                'badge_status' => 'info',
                'dokumen' => 'Konversi_SKS_MBKM_Fikri.pdf',
                'foto' => 'perwalian_fikri.jpg',
            ],
            [
                'id' => 6,
                'tanggal' => 'Kamis, 15 Okt 2026',
                'waktu' => '11:00 - 12:00 WIB',
                'mahasiswa' => 'Dimas Bagus Wicaksono',
                'nim' => '2108107010055',
                'angkatan' => '2021',
                'prodi' => $prodi,
                'kategori' => 'Skripsi',
                'kategori_key' => 'skripsi',
                'badge_kategori' => 'primary',
                'peran_dosen' => 'Pembimbing Utama',
                'bab' => 'Bab II (Kajian Teori)',
                'topik' => 'Sintesis Literatur Content-Based Filtering & Matriks Cosine Similarity',
                'catatan' => 'Perkuat komparasi dengan pendekatan Collaborative Filtering. Perbaiki tata cara penulisan kutipan APA Style edisi ke-7.',
                'metode' => 'Daring (Zoom Meeting)',
                'status' => 'Revisi',
                'badge_status' => 'warning',
                'dokumen' => 'Bab2_Matriks_Kajian_Dimas.pdf',
                'foto' => 'zoom_dimas.png',
            ],
            [
                'id' => 7,
                'tanggal' => 'Selasa, 13 Okt 2026',
                'waktu' => '09:00 - 10:00 WIB',
                'mahasiswa' => 'Dinda Maulida',
                'nim' => '2208107010065',
                'angkatan' => '2022',
                'prodi' => $prodi,
                'kategori' => 'Akademik',
                'kategori_key' => 'akademik',
                'badge_kategori' => 'success',
                'peran_dosen' => 'Dosen Pembimbing Akademik',
                'bab' => 'Semester 5 (86 SKS)',
                'topik' => 'Evaluasi Indeks Prestasi Kumulatif (IPK 3.65) & Pemeriksaan KRS',
                'catatan' => 'Performa akademik sangat baik. Mahasiswa diarahkan mulai mengidentifikasi masalah penelitian untuk tugas akhir di semester 6.',
                'metode' => $metodeLuring,
                'status' => 'Selesai',
                'badge_status' => 'info',
                'dokumen' => 'KRS_Semester5_Dinda.pdf',
                'foto' => 'konsultasi_dinda.jpg',
            ],
            [
                'id' => 8,
                'tanggal' => 'Senin, 12 Okt 2026',
                'waktu' => '13:00 - 14:00 WIB',
                'mahasiswa' => 'Rizky Kurniawan',
                'nim' => '2308107010023',
                'angkatan' => '2023',
                'prodi' => $prodi,
                'kategori' => 'Akademik',
                'kategori_key' => 'akademik',
                'badge_kategori' => 'success',
                'peran_dosen' => 'Dosen Pembimbing Akademik',
                'bab' => 'Semester 3 (44 SKS)',
                'topik' => 'Konsultasi Perbaikan Nilai Mata Kuliah Struktur Data & Remedial',
                'catatan' => 'Diberikan arahan mengikuti modul responsi mingguan lab. Target semester 3 IPK minimal 3.30.',
                'metode' => $metodeLuring,
                'status' => 'Selesai',
                'badge_status' => 'info',
                'dokumen' => 'Evaluasi_Nilai_Rizky.pdf',
                'foto' => 'perwalian_rizky.jpg',
            ],
        ];

        $dbKonsultasi = $this->fetchDatabaseKonsultasi($user);
        if (! empty($dbKonsultasi)) {
            $skripsiLogs = array_values(array_filter(
                $riwayat,
                fn (array $item): bool => ($item['kategori_key'] ?? '') === 'skripsi'
            ));
            $riwayat = array_merge($dbKonsultasi, $skripsiLogs);
            $statistik = [
                'total_sesi' => count($riwayat),
                'sesi_skripsi' => count($skripsiLogs),
                'sesi_akademik' => count($dbKonsultasi),
                'mahasiswa_acc' => count(array_filter($riwayat, fn (array $item): bool => ($item['status'] ?? '') === 'ACC')),
            ];
        }

        $seenNims = [];
        $mahasiswaOptions = [];
        foreach ($riwayat as $row) {
            $nim = (string) $row['nim'];
            if (isset($seenNims[$nim])) {
                continue;
            }
            $seenNims[$nim] = true;
            $mahasiswaOptions[] = [
                'nim' => $nim,
                'nama' => (string) $row['mahasiswa'],
                'kategori' => (string) $row['kategori'],
            ];
        }

        return [
            'statistik' => $statistik,
            'riwayat' => $riwayat,
            'mahasiswa_options' => $mahasiswaOptions,
        ];
    }
}
