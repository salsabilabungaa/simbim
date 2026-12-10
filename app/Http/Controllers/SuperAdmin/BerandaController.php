<?php

namespace App\Http\Controllers\SuperAdmin;

use App\Http\Controllers\Controller;
use App\Models\ApiToken;
use App\Models\LaporanBimbingan;
use App\Models\Skripsi;
use App\Models\User;
use App\Services\GkmAccreditationService;
use Illuminate\Contracts\View\View;

class BerandaController extends Controller
{
    public function __construct(
        protected GkmAccreditationService $gkmService
    ) {}

    /**
     * Menampilkan dasbor eksekutif Kepala Prodi (Super Admin) untuk memantau seluruh role.
     */
    public function index(): View
    {
        try {
            $roleCounts = [
                'mahasiswa' => User::where('role', 'mahasiswa')->count(),
                'dosen' => User::where('role', 'dosen')->count(),
                'dewan_skripsi' => User::where('role', 'dewan_skripsi')->count(),
                'gkm' => User::where('role', 'gkm')->count(),
                'admin' => User::where('role', 'admin')->count(),
                'super_admin' => User::where('role', 'super_admin')->count(),
            ];
            $totalPengguna = array_sum($roleCounts);
            $totalApiTokensAktif = ApiToken::whereNull('revoked_at')->count();

            $skripsiSummary = [
                'total' => Skripsi::count(),
                'siap_sidang' => Skripsi::where('tahap', 'Siap Sidang')->count(),
                'lulus' => Skripsi::where('status_kelulusan', 'Lulus/Selesai')->count(),
            ];

            $gkmSummary = $this->gkmService->getDashboardData()['summary'];

            $laporanSummary = [
                'total' => LaporanBimbingan::count(),
                'menunggu' => LaporanBimbingan::where('status', 'Menunggu')->count(),
                'diproses' => LaporanBimbingan::where('status', 'Diproses')->count(),
                'selesai' => LaporanBimbingan::where('status', 'Selesai')->count(),
                'dari_mahasiswa' => LaporanBimbingan::where('peran_pelapor', 'mahasiswa')->count(),
                'dari_dosen' => LaporanBimbingan::where('peran_pelapor', 'dosen')->count(),
            ];

            $laporanTerbaru = LaporanBimbingan::with(['pelapor:id,name,nomor_induk,role', 'terlapor:id,name,nomor_induk'])
                ->orderByDesc('last_message_at')
                ->latest()
                ->take(5)
                ->get();
        } catch (\Throwable) {
            $roleCounts = [
                'mahasiswa' => 0,
                'dosen' => 0,
                'dewan_skripsi' => 0,
                'gkm' => 0,
                'admin' => 0,
                'super_admin' => 0,
            ];
            $totalPengguna = 0;
            $totalApiTokensAktif = 0;
            $skripsiSummary = ['total' => 0, 'siap_sidang' => 0, 'lulus' => 0];
            $gkmSummary = ['kepatuhan_persen' => 0, 'sudah_selesai' => 0, 'total_mahasiswa' => 0];
            $laporanSummary = [
                'total' => 0,
                'menunggu' => 0,
                'diproses' => 0,
                'selesai' => 0,
                'dari_mahasiswa' => 0,
                'dari_dosen' => 0,
            ];
            $laporanTerbaru = collect();
        }

        $pantauanSemuaRole = [
            [
                'role' => 'Mahasiswa',
                'total' => $roleCounts['mahasiswa'],
                'deskripsi' => 'Bimbingan akademik, pengajuan draf bab, dan progres skripsi',
                'metrik' => ($gkmSummary['sudah_selesai'] ?? 0).' selesai KRS/IRS',
                'url_monitoring' => route('super-admin.monitoring.mahasiswa.akademik'),
                'url_portal' => route('mahasiswa.beranda'),
            ],
            [
                'role' => 'Dosen Pembimbing & Wali',
                'total' => $roleCounts['dosen'],
                'deskripsi' => 'Kuota bimbingan, review draf, dan pengajuan konsultasi',
                'metrik' => ($skripsiSummary['total'] ?? 0).' mahasiswa skripsi aktif',
                'url_monitoring' => route('super-admin.monitoring.dosen'),
                'url_portal' => route('dosen.beranda'),
            ],
            [
                'role' => 'Dewan Skripsi',
                'total' => $roleCounts['dewan_skripsi'],
                'deskripsi' => 'Plotting pembimbing, validasi sidang, dan kelulusan',
                'metrik' => ($skripsiSummary['siap_sidang'] ?? 0).' siap sidang • '.($skripsiSummary['lulus'] ?? 0).' lulus',
                'url_monitoring' => route('super-admin.monitoring.dewan-skripsi'),
                'url_portal' => route('dewan-skripsi.beranda'),
            ],
            [
                'role' => 'Gugus Kendali Mutu (GKM)',
                'total' => $roleCounts['gkm'],
                'deskripsi' => 'Audit kepatuhan perwalian dan kelengkapan bukti akreditasi',
                'metrik' => ($gkmSummary['kepatuhan_persen'] ?? 0).'% tingkat kepatuhan',
                'url_monitoring' => route('super-admin.monitoring.gkm'),
                'url_portal' => route('gkm.beranda'),
            ],
            [
                'role' => 'Administrator Sistem',
                'total' => $roleCounts['admin'],
                'deskripsi' => 'Pengelolaan akun pengguna, integrasi API key, dan tindak lanjut bantuan',
                'metrik' => $totalApiTokensAktif.' API Key aktif',
                'url_monitoring' => route('super-admin.monitoring.admin'),
                'url_portal' => route('admin.beranda'),
            ],
        ];

        return view('super_admin.beranda', compact(
            'roleCounts',
            'totalPengguna',
            'totalApiTokensAktif',
            'skripsiSummary',
            'gkmSummary',
            'laporanSummary',
            'laporanTerbaru',
            'pantauanSemuaRole'
        ));
    }

    /**
     * Halaman khusus Kepala Prodi untuk memantau aktivitas dan daftar akun Role Admin.
     */
    public function monitoringAdmin(): View
    {
        try {
            $daftarAdmin = User::where('role', 'admin')->latest()->get();
            $apiTokens = ApiToken::with('user:id,name,role')->latest()->take(10)->get();
            $laporanDitanganiAdmin = LaporanBimbingan::with(['pelapor:id,name,role', 'terlapor:id,name', 'ditanganiOleh:id,name,role'])
                ->whereNotNull('ditangani_oleh_id')
                ->orderByDesc('updated_at')
                ->take(10)
                ->get();
            $ringkasanAkun = [
                'total_semua' => User::count(),
                'mahasiswa' => User::where('role', 'mahasiswa')->count(),
                'dosen' => User::where('role', 'dosen')->count(),
                'dewan_skripsi' => User::where('role', 'dewan_skripsi')->count(),
                'gkm' => User::where('role', 'gkm')->count(),
                'admin' => $daftarAdmin->count(),
                'api_aktif' => ApiToken::whereNull('revoked_at')->count(),
            ];
        } catch (\Throwable) {
            $daftarAdmin = collect();
            $apiTokens = collect();
            $laporanDitanganiAdmin = collect();
            $ringkasanAkun = [
                'total_semua' => 0,
                'mahasiswa' => 0,
                'dosen' => 0,
                'dewan_skripsi' => 0,
                'gkm' => 0,
                'admin' => 0,
                'api_aktif' => 0,
            ];
        }

        return view('super_admin.monitoring_admin', compact(
            'daftarAdmin',
            'apiTokens',
            'laporanDitanganiAdmin',
            'ringkasanAkun'
        ));
    }
}
