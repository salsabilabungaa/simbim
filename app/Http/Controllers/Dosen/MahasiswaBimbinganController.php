<?php

namespace App\Http\Controllers\Dosen;

use App\Models\User;
use App\Services\Exports\SimpleXlsxExporter;
use Illuminate\Contracts\View\View;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Auth;

class MahasiswaBimbinganController extends BaseDosenController
{
    /**
     * Menampilkan daftar seluruh mahasiswa bimbingan dosen (Skripsi dan Perwalian Akademik).
     */
    public function index(): View
    {
        $user = Auth::user();
        $dosen = $this->resolveDosenProfile($user);
        $data = $this->buildMahasiswaBimbinganData($user);

        $skripsi_rows = $data['skripsi_rows'];
        $akademik_rows = $data['akademik_rows'];
        $daftar_mahasiswa = $data['daftar_mahasiswa'];
        $statistik = $data['statistik'];
        $notifikasi = $this->defaultNotifikasi();

        return view('dosen.bimbingan.mahasiswa', compact(
            'dosen',
            'statistik',
            'skripsi_rows',
            'akademik_rows',
            'daftar_mahasiswa',
            'notifikasi'
        ));
    }

    /**
     * Ekspor rekap data mahasiswa bimbingan dosen dalam format Excel (.xlsx).
     */
    public function exportExcel(Request $request, SimpleXlsxExporter $xlsxExporter): Response
    {
        $user = Auth::user();
        $dosen = $this->resolveDosenProfile($user);
        $data = $this->buildMahasiswaBimbinganData($user);

        $kategori = strtolower(trim((string) $request->query('kategori', 'all')));
        $search = strtolower(trim((string) $request->query('search', '')));

        $matchesSearch = function (array $row) use ($search): bool {
            if ($search === '') {
                return true;
            }

            $haystack = strtolower(implode(' ', [
                (string) ($row['nama'] ?? ''),
                (string) ($row['nim'] ?? ''),
                (string) ($row['judul'] ?? ''),
                (string) ($row['bab_aktif'] ?? ''),
                (string) ($row['status_irs'] ?? $row['status_draf'] ?? ''),
                (string) ($row['semester'] ?? ''),
            ]));

            return str_contains($haystack, $search);
        };

        $skripsiRows = array_values(array_filter($data['skripsi_rows'], $matchesSearch));
        $akademikRows = array_values(array_filter($data['akademik_rows'], $matchesSearch));

        $subtitle = 'Dosen: '.$dosen['nama'].' | NIP: '.$dosen['nip'].' | Dicetak: '.now()->translatedFormat('d M Y, H:i').' WIB';
        $sheets = [];

        if ($kategori !== 'akademik') {
            $excelSkripsiRows = [];
            foreach ($skripsiRows as $idx => $row) {
                $statusBadge = strtolower((string) ($row['badge_status'] ?? ''));
                $statusStyle = match ($statusBadge) {
                    'success' => 6,
                    'warning' => 7,
                    'danger' => 8,
                    default => 5,
                };

                $excelSkripsiRows[] = [
                    $idx + 1,
                    (string) $row['nama'],
                    (string) $row['nim'],
                    (string) $row['angkatan'],
                    (string) $row['program_studi'],
                    (string) $row['peran_dosen'],
                    (string) $row['judul'],
                    (string) $row['bab_aktif'],
                    ['value' => (int) $row['progres'].'%', 'style' => 5, 'type' => 's'],
                    ['value' => (string) $row['status_draf'], 'style' => $statusStyle, 'type' => 's'],
                    (int) $row['jumlah_sesi'],
                    (string) $row['tanggal_update'],
                ];
            }

            if ($excelSkripsiRows === []) {
                $excelSkripsiRows[] = ['-', 'Tidak ada data bimbingan skripsi yang sesuai filter.', '-', '-', '-', '-', '-', '-', '-', '-', 0, '-'];
            }

            $sheets[] = [
                'name' => 'Bimbingan Skripsi',
                'title' => 'Rekap Mahasiswa Bimbingan Skripsi — BIMASTI',
                'subtitle' => $subtitle,
                'headers' => [
                    'No',
                    'Nama Mahasiswa',
                    'NIM',
                    'Angkatan',
                    'Program Studi',
                    'Peran Dosen',
                    'Judul Skripsi',
                    'Bab Aktif',
                    'Progres',
                    'Status Draf',
                    'Jumlah Sesi',
                    'Update Terakhir',
                ],
                'widths' => [6, 24, 18, 10, 32, 22, 42, 24, 10, 22, 12, 16],
                'rows' => $excelSkripsiRows,
            ];
        }

        if ($kategori !== 'skripsi') {
            $excelAkademikRows = [];
            foreach ($akademikRows as $idx => $row) {
                $statusBadge = strtolower((string) ($row['badge_status'] ?? ''));
                $statusStyle = match ($statusBadge) {
                    'success' => 6,
                    'warning' => 7,
                    'danger' => 8,
                    default => 5,
                };

                $excelAkademikRows[] = [
                    $idx + 1,
                    (string) $row['nama'],
                    (string) $row['nim'],
                    (string) $row['angkatan'],
                    (string) $row['program_studi'],
                    (string) ($row['semester'] ?? '-'),
                    (string) ($row['ipk'] ?? '-'),
                    (string) ($row['sks_lulus'] ?? 0).' SKS',
                    ['value' => (string) ($row['status_irs'] ?? $row['status_draf'] ?? '-'), 'style' => $statusStyle, 'type' => 's'],
                    (string) ($row['berkas_krs'] ?? $row['berkas_draf'] ?? '-'),
                    (int) ($row['jumlah_sesi'] ?? 0),
                    (string) ($row['tanggal_update'] ?? '-'),
                ];
            }

            if ($excelAkademikRows === []) {
                $excelAkademikRows[] = ['-', 'Tidak ada data bimbingan akademik yang sesuai filter.', '-', '-', '-', '-', '-', '-', '-', '-', 0, '-'];
            }

            $sheets[] = [
                'name' => 'Bimbingan Akademik',
                'title' => 'Rekap Mahasiswa Perwalian Akademik (IRS & KRS) — BIMASTI',
                'subtitle' => $subtitle,
                'headers' => [
                    'No',
                    'Nama Mahasiswa',
                    'NIM',
                    'Angkatan',
                    'Program Studi',
                    'Semester',
                    'IPK',
                    'Total SKS',
                    'Status IRS',
                    'Berkas KRS',
                    'Jumlah Sesi',
                    'Update Terakhir',
                ],
                'widths' => [6, 24, 18, 10, 32, 14, 10, 12, 24, 28, 12, 16],
                'rows' => $excelAkademikRows,
            ];
        }

        $xlsxContent = $xlsxExporter->generate($sheets);
        $filename = 'rekap_mahasiswa_bimbingan_'.now()->format('Ymd_His').'.xlsx';

        return response($xlsxContent, 200, [
            'Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
            'Content-Disposition' => 'attachment; filename="'.$filename.'"',
            'Cache-Control' => 'no-store, no-cache',
        ]);
    }

    /**
     * Susun dataset terpisah dan gabungan untuk Bimbingan Skripsi dan Bimbingan Akademik.
     *
     * @return array{
     *     skripsi_rows: array<int, array<string, mixed>>,
     *     akademik_rows: array<int, array<string, mixed>>,
     *     daftar_mahasiswa: array<int, array<string, mixed>>,
     *     statistik: array<string, int>
     * }
     */
    protected function buildMahasiswaBimbinganData(?User $user): array
    {
        $prodi = (string) config('simbim.prodi');

        $dbSkripsi = $this->fetchDatabaseSkripsiBimbingan($user);
        $dbPerwalian = $this->fetchDatabasePerwalian($user);

        $fallbackData = [
            [
                'id' => 1,
                'dokumen_id' => null,
                'nama' => 'Andi Pratama',
                'nim' => '2108107010001',
                'avatar_url' => null,
                'angkatan' => '2021',
                'program_studi' => $prodi,
                'jenis_bimbingan' => 'skripsi',
                'kategori_label' => 'Bimbingan Skripsi',
                'peran_dosen' => 'Pembimbing Utama',
                'judul' => 'Pengembangan Sistem Informasi Manajemen Bimbingan Skripsi Berbasis Web',
                'bab_aktif' => 'Bab III (Metodologi Penelitian)',
                'progres' => 65,
                'status_draf' => 'Menunggu Review Dosen',
                'badge_status' => 'warning',
                'jumlah_sesi' => 6,
                'tanggal_update' => '22 Okt 2026',
                'berkas_draf' => 'Draf_Bab_III_Andi_Pratama.pdf',
            ],
            [
                'id' => 2,
                'dokumen_id' => null,
                'nama' => 'Cut Nadia Zahra',
                'nim' => '2108107010034',
                'avatar_url' => null,
                'angkatan' => '2021',
                'program_studi' => $prodi,
                'jenis_bimbingan' => 'skripsi',
                'kategori_label' => 'Bimbingan Skripsi',
                'peran_dosen' => 'Pembimbing Utama',
                'judul' => 'Penerapan Algoritma Random Forest pada Klasifikasi Kepuasan Mahasiswa',
                'bab_aktif' => 'Bab I (Pendahuluan)',
                'progres' => 25,
                'status_draf' => 'Revisi Diperlukan',
                'badge_status' => 'danger',
                'jumlah_sesi' => 2,
                'tanggal_update' => '21 Okt 2026',
                'berkas_draf' => 'Bab1_Pendahuluan_Nadia.pdf',
            ],
            [
                'id' => 3,
                'dokumen_id' => null,
                'nama' => 'Rahmat Hidayat',
                'nim' => '2008107010045',
                'avatar_url' => null,
                'angkatan' => '2020',
                'program_studi' => $prodi,
                'jenis_bimbingan' => 'skripsi',
                'kategori_label' => 'Bimbingan Skripsi',
                'peran_dosen' => 'Pembimbing Utama',
                'judul' => 'Analisis Sentimen Opini Publik Menggunakan Deep Learning Transformer',
                'bab_aktif' => 'Bab V (Kesimpulan & ACC Sidang)',
                'progres' => 95,
                'status_draf' => 'Siap Sidang Skripsi',
                'badge_status' => 'success',
                'jumlah_sesi' => 12,
                'tanggal_update' => '20 Okt 2026',
                'berkas_draf' => 'Naskah_Lengkap_Rahmat_Final.pdf',
            ],
            [
                'id' => 4,
                'dokumen_id' => null,
                'nama' => 'Siti Aisyah Putri',
                'nim' => '2108107010088',
                'avatar_url' => null,
                'angkatan' => '2021',
                'program_studi' => $prodi,
                'jenis_bimbingan' => 'skripsi',
                'kategori_label' => 'Bimbingan Skripsi',
                'peran_dosen' => 'Pembimbing Pendamping',
                'judul' => 'Implementasi Arsitektur Microservices pada Aplikasi E-Commerce UMKM',
                'bab_aktif' => 'Bab IV (Implementasi & Evaluasi)',
                'progres' => 80,
                'status_draf' => 'Draf Sedang Direview',
                'badge_status' => 'primary',
                'jumlah_sesi' => 8,
                'tanggal_update' => '19 Okt 2026',
                'berkas_draf' => 'Bab4_Implementasi_Aisyah.pdf',
            ],
            [
                'id' => 5,
                'dokumen_id' => null,
                'nama' => 'Dimas Bagus Wicaksono',
                'nim' => '2108107010055',
                'avatar_url' => null,
                'angkatan' => '2021',
                'program_studi' => $prodi,
                'jenis_bimbingan' => 'skripsi',
                'kategori_label' => 'Bimbingan Skripsi',
                'peran_dosen' => 'Pembimbing Utama',
                'judul' => 'Sistem Rekomendasi Pemilihan Topik Tugas Akhir Berbasis Content-Based Filtering',
                'bab_aktif' => 'Bab II (Tinjauan Pustaka)',
                'progres' => 45,
                'status_draf' => 'Bimbingan Terjadwal',
                'badge_status' => 'info',
                'jumlah_sesi' => 4,
                'tanggal_update' => '18 Okt 2026',
                'berkas_draf' => 'Bab2_Tinjauan_Dimas.pdf',
            ],
            [
                'id' => 6,
                'dokumen_id' => null,
                'nama' => 'Farah Annisa',
                'nim' => '2108107010072',
                'avatar_url' => null,
                'angkatan' => '2021',
                'program_studi' => $prodi,
                'jenis_bimbingan' => 'skripsi',
                'kategori_label' => 'Bimbingan Skripsi',
                'peran_dosen' => 'Pembimbing Pendamping',
                'judul' => 'Analisis Keamanan Jaringan IoT Menggunakan Intrusion Detection System',
                'bab_aktif' => 'Bab III (Perancangan Sistem)',
                'progres' => 60,
                'status_draf' => 'Revisi Diperlukan',
                'badge_status' => 'warning',
                'jumlah_sesi' => 5,
                'tanggal_update' => '15 Okt 2026',
                'berkas_draf' => 'Bab3_Desain_Farah.pdf',
            ],
            [
                'id' => 7,
                'dokumen_id' => null,
                'nama' => 'Muhammad Fikri',
                'nim' => '2208107010012',
                'avatar_url' => null,
                'angkatan' => '2022',
                'program_studi' => $prodi,
                'jenis_bimbingan' => 'akademik',
                'kategori_label' => 'Bimbingan Akademik (DPA)',
                'peran_dosen' => 'Dosen Pembimbing Akademik',
                'judul' => 'Konsultasi Evaluasi IPK, Persetujuan IRS & Perencanaan Magang MBKM',
                'semester' => 'Semester 5',
                'ipk' => '3.82',
                'sks_lulus' => 88,
                'bab_aktif' => 'Semester 5 — 88 SKS (IPK: 3.82)',
                'progres' => 100,
                'status_irs' => 'IRS Disetujui',
                'status_draf' => 'IRS Disetujui',
                'badge_status' => 'success',
                'jumlah_sesi' => 5,
                'tanggal_update' => '10 Okt 2026',
                'berkas_krs' => 'KRS_Semester5_Fikri.pdf',
                'berkas_draf' => 'KRS_Semester5_Fikri.pdf',
            ],
            [
                'id' => 8,
                'dokumen_id' => null,
                'nama' => 'Dinda Maulida',
                'nim' => '2208107010065',
                'avatar_url' => null,
                'angkatan' => '2022',
                'program_studi' => $prodi,
                'jenis_bimbingan' => 'akademik',
                'kategori_label' => 'Bimbingan Akademik (DPA)',
                'peran_dosen' => 'Dosen Pembimbing Akademik',
                'judul' => 'Persetujuan IRS Pengambilan SKS Pilihan & Minat Studi',
                'semester' => 'Semester 5',
                'ipk' => '3.65',
                'sks_lulus' => 86,
                'bab_aktif' => 'Semester 5 — 86 SKS (IPK: 3.65)',
                'progres' => 100,
                'status_irs' => 'IRS Disetujui',
                'status_draf' => 'IRS Disetujui',
                'badge_status' => 'success',
                'jumlah_sesi' => 4,
                'tanggal_update' => '08 Okt 2026',
                'berkas_krs' => 'KRS_Semester5_Dinda.pdf',
                'berkas_draf' => 'KRS_Semester5_Dinda.pdf',
            ],
            [
                'id' => 9,
                'dokumen_id' => null,
                'nama' => 'Rizky Kurniawan',
                'nim' => '2308107010023',
                'avatar_url' => null,
                'angkatan' => '2023',
                'program_studi' => $prodi,
                'jenis_bimbingan' => 'akademik',
                'kategori_label' => 'Bimbingan Akademik (DPA)',
                'peran_dosen' => 'Dosen Pembimbing Akademik',
                'judul' => 'Konsultasi Remedial Nilai Mata Kuliah Dasar & Penyesuaian IRS',
                'semester' => 'Semester 3',
                'ipk' => '3.40',
                'sks_lulus' => 44,
                'bab_aktif' => 'Semester 3 — 44 SKS (IPK: 3.40)',
                'progres' => 50,
                'status_irs' => 'Perlu Konsultasi IRS',
                'status_draf' => 'Perlu Konsultasi IRS',
                'badge_status' => 'warning',
                'jumlah_sesi' => 3,
                'tanggal_update' => '12 Okt 2026',
                'berkas_krs' => 'KRS_Semester3_Rizky.pdf',
                'berkas_draf' => 'KRS_Semester3_Rizky.pdf',
            ],
            [
                'id' => 10,
                'dokumen_id' => null,
                'nama' => 'Nabila Putri',
                'nim' => '2408107010009',
                'avatar_url' => null,
                'angkatan' => '2024',
                'program_studi' => $prodi,
                'jenis_bimbingan' => 'akademik',
                'kategori_label' => 'Bimbingan Akademik (DPA)',
                'peran_dosen' => 'Dosen Pembimbing Akademik',
                'judul' => 'Bimbingan Adaptasi Perkuliahan & Persetujuan IRS Paket SKS',
                'semester' => 'Semester 1',
                'ipk' => '-',
                'sks_lulus' => 20,
                'bab_aktif' => 'Semester 1 — 20 SKS (IPK: -)',
                'progres' => 25,
                'status_irs' => 'IRS Baru Diajukan',
                'status_draf' => 'IRS Baru Diajukan',
                'badge_status' => 'info',
                'jumlah_sesi' => 1,
                'tanggal_update' => '05 Okt 2026',
                'berkas_krs' => 'Formulir_KRS_Nabila.pdf',
                'berkas_draf' => 'Formulir_KRS_Nabila.pdf',
            ],
        ];

        $akademikRows = array_values(array_filter(
            $fallbackData,
            fn (array $item): bool => $item['jenis_bimbingan'] === 'akademik'
        ));

        if (! empty($dbPerwalian)) {
            $akademikRows = array_map(fn (array $item, int $idx): array => [
                'id' => 500 + $idx,
                'dokumen_id' => null,
                'nama' => $item['nama'],
                'nim' => $item['nim'],
                'avatar_url' => $item['avatar_url'] ?? null,
                'angkatan' => $item['angkatan'],
                'program_studi' => $item['program_studi'] ?? $prodi,
                'jenis_bimbingan' => 'akademik',
                'kategori_label' => 'Bimbingan Akademik (DPA)',
                'peran_dosen' => 'Dosen Pembimbing Akademik',
                'judul' => 'Perwalian Akademik & Persetujuan IRS (Pemeriksaan Berkas KRS)',
                'semester' => $item['semester'],
                'ipk' => $item['ipk'],
                'sks_lulus' => $item['sks_lulus'],
                'bab_aktif' => $item['semester'].' — '.$item['sks_lulus'].' SKS (IPK: '.$item['ipk'].')',
                'progres' => $item['badge_status'] === 'success' ? 100 : 50,
                'status_irs' => $item['status_irs'] ?? $item['status_krs'],
                'status_draf' => $item['status_irs'] ?? $item['status_krs'],
                'badge_status' => $item['badge_status'],
                'jumlah_sesi' => 2,
                'tanggal_update' => 'Semester Berjalan',
                'berkas_krs' => $item['berkas_krs'] ?? 'KRS_'.$item['nim'].'.pdf',
                'berkas_draf' => $item['berkas_krs'] ?? 'KRS_'.$item['nim'].'.pdf',
            ], $dbPerwalian, array_keys($dbPerwalian));
        }

        $skripsiRows = ! empty($dbSkripsi)
            ? $dbSkripsi
            : array_values(array_filter(
                $fallbackData,
                fn (array $item): bool => $item['jenis_bimbingan'] === 'skripsi'
            ));

        $daftarMahasiswa = array_merge($skripsiRows, $akademikRows);

        return [
            'skripsi_rows' => $skripsiRows,
            'akademik_rows' => $akademikRows,
            'daftar_mahasiswa' => $daftarMahasiswa,
            'statistik' => [
                'total_mahasiswa' => count($daftarMahasiswa),
                'bimbingan_skripsi' => count($skripsiRows),
                'perwalian_akademik' => count($akademikRows),
                'siap_sidang' => count(array_filter(
                    $skripsiRows,
                    fn (array $item): bool => ($item['status_draf'] ?? '') === 'Siap Sidang Skripsi'
                )),
            ],
        ];
    }
}
