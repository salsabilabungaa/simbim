<?php

namespace App\Http\Controllers\DewanSkripsi;

use App\Http\Controllers\Controller;
use App\Models\Skripsi;
use App\Models\User;
use App\Services\DewanSkripsiService;
use Carbon\Carbon;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;

class WorkflowController extends Controller
{
    public function __construct(
        protected DewanSkripsiService $dewanService
    ) {}

    /**
     * Menu 2: Uji Kualifikasi (Verifikasi Portofolio & Plotting 3 Penguji Berbasis Kepakaran).
     */
    public function kualifikasi(Request $request): View
    {
        Gate::authorize('viewAny', Skripsi::class);

        $filterKepakaran = trim((string) $request->query('kepakaran', ''));
        $filterStatus = trim((string) $request->query('status_kualifikasi', ''));
        $search = trim((string) $request->query('search', ''));

        $query = Skripsi::query()
            ->with(['mahasiswa'])
            ->latest('updated_at');

        if ($filterStatus !== '' && $filterStatus !== 'semua') {
            $query->where('status_kualifikasi', $filterStatus);
        }

        if ($search !== '') {
            $query->where(function (Builder $q) use ($search): void {
                $q->where('judul', 'like', "%{$search}%")
                    ->orWhere('bidang_minat', 'like', "%{$search}%")
                    ->orWhereHas('mahasiswa', function (Builder $m) use ($search): void {
                        $m->where('name', 'like', "%{$search}%")
                            ->orWhere('nomor_induk', 'like', "%{$search}%");
                    });
            });
        }

        $skripsis = $query->paginate(6)->withQueryString();
        $allDosens = $this->dewanService->getDosensByKepakaran();
        $filteredDosens = $this->dewanService->getDosensByKepakaran($filterKepakaran);

        return view('dewan-skripsi.kualifikasi', [
            'skripsis' => $skripsis,
            'allDosens' => $allDosens,
            'filteredDosens' => $filteredDosens,
            'kepakaranOptions' => $this->dewanService->getKepakaranOptions(),
            'filterKepakaran' => $filterKepakaran,
            'filterStatus' => $filterStatus,
            'search' => $search,
            'stats' => [
                'menunggu' => Skripsi::where('status_kualifikasi', 'Menunggu Plotting')->count(),
                'dijadwalkan' => Skripsi::where('status_kualifikasi', 'Dijadwalkan')->count(),
                'lolos' => Skripsi::where('status_kualifikasi', 'Lolos')->count(),
                'belum_lolos' => Skripsi::where('status_kualifikasi', 'Belum Lolos')->count(),
            ],
        ]);
    }

    /**
     * Simpan plotting penguji kualifikasi (maksimal 3 dosen), jadwal, & hasil penilaian (Lolos / Belum Lolos).
     */
    public function updateKualifikasi(Request $request, Skripsi $skripsi): RedirectResponse
    {
        Gate::authorize('manageDewanWorkflow', $skripsi);

        $validated = $request->validate([
            'penguji_kualifikasi_ids' => ['nullable', 'array', 'max:3'],
            'penguji_kualifikasi_ids.*' => ['integer', Rule::exists('users', 'id')],
            'jadwal_kualifikasi' => ['nullable', 'date'],
            'ruangan_kualifikasi' => ['nullable', 'string', 'max:255'],
            'metode_kualifikasi' => ['nullable', 'string', 'max:100'],
            'status_kualifikasi' => ['required', Rule::in(['Belum Mengajukan', 'Menunggu Plotting', 'Dijadwalkan', 'Lolos', 'Belum Lolos'])],
            'catatan_kualifikasi' => ['nullable', 'string', 'max:1000'],
        ]);

        $examinerIds = array_values(array_unique(array_filter(
            array_map('intval', $validated['penguji_kualifikasi_ids'] ?? [])
        )));

        $updates = [
            'penguji_kualifikasi_ids' => $examinerIds,
            'jadwal_kualifikasi' => $validated['jadwal_kualifikasi'] ?? $skripsi->jadwal_kualifikasi,
            'ruangan_kualifikasi' => $validated['ruangan_kualifikasi'] ?? $skripsi->ruangan_kualifikasi,
            'metode_kualifikasi' => $validated['metode_kualifikasi'] ?? ($skripsi->metode_kualifikasi ?: 'Offline / Luring'),
            'status_kualifikasi' => $validated['status_kualifikasi'],
            'catatan_kualifikasi' => $validated['catatan_kualifikasi'] ?? $skripsi->catatan_kualifikasi,
        ];

        if ($validated['status_kualifikasi'] === 'Lolos' && $skripsi->tahap === 'Uji Kualifikasi') {
            $updates['tahap'] = 'Penyusunan Proposal';
        }

        $skripsi->update($updates);

        if (! empty($updates['jadwal_kualifikasi'])) {
            $this->dewanService->dispatchScheduleNotifications(
                $skripsi,
                'Uji Kualifikasi',
                Carbon::parse($updates['jadwal_kualifikasi']),
                (string) ($updates['ruangan_kualifikasi'] ?: config('simbim.ruang_prodi')),
                $examinerIds,
                (string) $updates['metode_kualifikasi']
            );
        }

        return back()->with('success', 'Data Uji Kualifikasi mahasiswa '.($skripsi->mahasiswa?->name ?? '').' berhasil diperbarui.');
    }

    /**
     * Satu tombol Approve Uji Kualifikasi (menentukan Lolos / Tidak Lolos).
     */
    public function approveKualifikasi(Request $request, Skripsi $skripsi): RedirectResponse
    {
        Gate::authorize('manageDewanWorkflow', $skripsi);

        $keputusan = $request->input('keputusan', 'Lolos') === 'Tidak Lolos' ? 'Tidak Lolos' : 'Lolos';

        $updates = ['status_kualifikasi' => $keputusan];
        if ($keputusan === 'Lolos' && $skripsi->tahap === 'Uji Kualifikasi') {
            $updates['tahap'] = 'Penyusunan Proposal';
        }

        $skripsi->update($updates);

        return back()->with('success', 'Status Uji Kualifikasi '.($skripsi->mahasiswa?->name ?? '')." ditetapkan: {$keputusan}.");
    }

    /**
     * Menu 3: Penetapan Dosen Pembimbing (2 Alur: Usulan Mahasiswa & Penunjukan Langsung) + Generator SK.
     */
    public function pembimbing(Request $request): View
    {
        Gate::authorize('viewAny', Skripsi::class);

        $jalur = trim((string) $request->query('jalur', 'semua'));
        $kepakaran = trim((string) $request->query('kepakaran', ''));
        $search = trim((string) $request->query('search', ''));

        $query = Skripsi::query()
            ->with(['mahasiswa', 'pembimbing1', 'pembimbing2', 'usulanPembimbing1'])
            ->latest('updated_at');

        if (in_array($jalur, ['usulan_mahasiswa', 'penunjukan_langsung'], true)) {
            $query->where('jalur_pembimbing', $jalur);
        } elseif ($jalur === 'belum_sk') {
            $query->whereNull('nomor_sk_pembimbing');
        } elseif ($jalur === 'sudah_sk') {
            $query->whereNotNull('nomor_sk_pembimbing');
        }

        if ($search !== '') {
            $query->where(function (Builder $q) use ($search): void {
                $q->where('judul', 'like', "%{$search}%")
                    ->orWhere('nomor_sk_pembimbing', 'like', "%{$search}%")
                    ->orWhereHas('mahasiswa', function (Builder $m) use ($search): void {
                        $m->where('name', 'like', "%{$search}%")
                            ->orWhere('nomor_induk', 'like', "%{$search}%");
                    });
            });
        }

        $skripsis = $query->paginate(6)->withQueryString();
        $dosens = $this->dewanService->getDosensByKepakaran($kepakaran);
        $gelombangList = Skripsi::query()
            ->whereNotNull('gelombang_sk')
            ->distinct()
            ->orderByDesc('gelombang_sk')
            ->pluck('gelombang_sk')
            ->filter()
            ->values()
            ->all();

        return view('dewan-skripsi.pembimbing', [
            'skripsis' => $skripsis,
            'dosens' => $dosens,
            'kepakaranOptions' => $this->dewanService->getKepakaranOptions(),
            'gelombangList' => $gelombangList,
            'jalur' => $jalur,
            'kepakaran' => $kepakaran,
            'search' => $search,
            'stats' => [
                'usulan_menunggu' => Skripsi::where('jalur_pembimbing', 'usulan_mahasiswa')->whereNull('nomor_sk_pembimbing')->count(),
                'penunjukan_langsung' => Skripsi::where('jalur_pembimbing', 'penunjukan_langsung')->count(),
                'sk_terbit' => Skripsi::whereNotNull('nomor_sk_pembimbing')->count(),
                'belum_pembimbing' => Skripsi::whereNull('pembimbing_1_id')->count(),
            ],
        ]);
    }

    /**
     * Import massal data plotting pembimbing oleh Dewan Skripsi (mirip import akun Admin).
     */
    public function importPembimbing(Request $request): RedirectResponse
    {
        Gate::authorize('manageDewanWorkflow', Skripsi::class);

        $validated = $request->validate([
            'file' => ['required', 'file', 'mimes:xlsx,csv,txt', 'max:10240'],
            'gelombang_sk' => ['required', 'string', 'max:100'],
        ]);

        $result = $this->dewanService->importPlottingPembimbing(
            $request->file('file'),
            trim($validated['gelombang_sk'])
        );

        return back()
            ->with('success', "Import plotting pembimbing selesai: {$result['imported_count']} berhasil, {$result['skipped_count']} dilewati (Gelombang: {$validated['gelombang_sk']}).")
            ->with('import_result', $result);
    }

    /**
     * Unduh template plotting pembimbing (.xlsx / .csv).
     */
    public function downloadTemplatePembimbing(string $format): Response
    {
        Gate::authorize('viewAny', Skripsi::class);

        $ext = strtolower($format) === 'xlsx' ? 'xlsx' : 'csv';
        $path = public_path("templates/template_plotting_pembimbing.{$ext}");
        abort_if(! file_exists($path), 404, 'Template plotting pembimbing tidak ditemukan.');

        $mime = $ext === 'xlsx'
            ? 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet'
            : 'text/csv';

        return response(file_get_contents($path) ?: '', 200, [
            'Content-Type' => $mime,
            'Content-Disposition' => 'attachment; filename="template_plotting_pembimbing.'.$ext.'"',
        ]);
    }

    /**
     * Terbitkan 1 Nomor SK Massal untuk seluruh mahasiswa yang mendaftar di gelombang yang sama.
     */
    public function terbitkanSkMassalPembimbing(Request $request): RedirectResponse
    {
        Gate::authorize('manageDewanWorkflow', Skripsi::class);

        $validated = $request->validate([
            'gelombang_sk' => ['required', 'string', 'max:100'],
            'nomor_sk_pembimbing' => ['nullable', 'string', 'max:120'],
        ]);

        $gelombang = trim($validated['gelombang_sk']);
        $nomorSk = ! empty($validated['nomor_sk_pembimbing'])
            ? trim($validated['nomor_sk_pembimbing'])
            : 'SK-PB-MASSAL/PSTI-PWK/'.date('Y').'/'.strtoupper(substr(md5($gelombang), 0, 5));

        $items = Skripsi::where('gelombang_sk', $gelombang)->get();
        if ($items->isEmpty()) {
            return back()->with('warning', "Tidak ada mahasiswa terdaftar pada gelombang '{$gelombang}'.");
        }

        foreach ($items as $s) {
            $s->update([
                'nomor_sk_pembimbing' => $nomorSk,
                'tanggal_sk_pembimbing' => now()->toDateString(),
            ]);
            $this->dewanService->syncSkripsiRelationsToDokumenAndStudent($s);
            $this->dewanService->dispatchSkPembimbingNotifications($s);
        }

        return back()->with('success', "SK Massal ({$nomorSk}) berhasil diterbitkan untuk {$items->count()} mahasiswa pada {$gelombang}.");
    }

    /**
     * Unduh 1 PDF SK Massal Penetapan Pembimbing per gelombang.
     */
    public function downloadSkMassalPembimbingPdf(Request $request): Response
    {
        Gate::authorize('viewAny', Skripsi::class);

        $gelombang = trim((string) $request->query('gelombang', ''));
        if ($gelombang === '') {
            $gelombang = (string) (Skripsi::whereNotNull('gelombang_sk')->latest('updated_at')->value('gelombang_sk') ?: 'Gelombang 1 - '.date('Y'));
        }

        $pdf = $this->dewanService->generateSkMassalPembimbingPdf($gelombang, $request->user());
        $slug = 'SK_Massal_Pembimbing_'.preg_replace('/[^A-Za-z0-9_-]+/', '_', $gelombang).'.pdf';

        return response($pdf, 200, [
            'Content-Type' => 'application/pdf',
            'Content-Disposition' => 'attachment; filename="'.$slug.'"',
        ]);
    }

    /**
     * Tetapkan Dosen Pembimbing & terbitkan Nomor SK resmi serta sinkronkan ke database bimbingan.
     */
    public function updatePembimbing(Request $request, Skripsi $skripsi): RedirectResponse
    {
        Gate::authorize('manageDewanWorkflow', $skripsi);

        $validated = $request->validate([
            'jalur_pembimbing' => ['required', Rule::in(['usulan_mahasiswa', 'penunjukan_langsung'])],
            'pembimbing_1_id' => ['required', Rule::exists('users', 'id')],
            'pembimbing_2_id' => ['nullable', Rule::exists('users', 'id')],
            'nomor_sk_pembimbing' => ['nullable', 'string', 'max:120'],
        ], [
            'pembimbing_1_id.required' => 'Dosen Pembimbing Utama wajib dipilih.',
        ]);

        $p1 = User::findOrFail((int) $validated['pembimbing_1_id']);
        $p2 = ! empty($validated['pembimbing_2_id']) ? User::find((int) $validated['pembimbing_2_id']) : null;
        $nomorSk = ! empty($validated['nomor_sk_pembimbing'])
            ? trim($validated['nomor_sk_pembimbing'])
            : ($skripsi->nomor_sk_pembimbing ?: $this->dewanService->generateNomorSk($skripsi));

        $skripsi->update([
            'jalur_pembimbing' => $validated['jalur_pembimbing'],
            'status_persetujuan_usulan' => $validated['jalur_pembimbing'] === 'usulan_mahasiswa'
                ? 'Divalidasi Dewan'
                : 'Penunjukan Langsung',
            'pembimbing_1_id' => $p1->id,
            'pembimbing_1_nama' => $p1->name,
            'pembimbing_2_id' => $p2?->id,
            'pembimbing_2_nama' => $p2?->name,
            'nomor_sk_pembimbing' => $nomorSk,
            'tanggal_sk_pembimbing' => $skripsi->tanggal_sk_pembimbing ?? now()->toDateString(),
            'tahap' => in_array($skripsi->tahap, ['Uji Kualifikasi', 'Penyusunan Proposal'], true)
                ? 'Proses Bimbingan Aktif'
                : $skripsi->tahap,
        ]);

        $skripsi->refresh();
        $this->dewanService->syncSkripsiRelationsToDokumenAndStudent($skripsi);
        $this->dewanService->dispatchSkPembimbingNotifications($skripsi);

        return back()->with('success', "Pembimbing & SK ({$nomorSk}) untuk {$skripsi->mahasiswa?->name} berhasil ditetapkan dan disinkronkan.");
    }

    /**
     * Unduh PDF SK Penetapan Dosen Pembimbing lengkap dengan QR validasi.
     */
    public function downloadSkPdf(Request $request, Skripsi $skripsi): Response
    {
        Gate::authorize('view', $skripsi);

        $pdf = $this->dewanService->generateSkPembimbingPdf($skripsi, $request->user());
        $nim = $skripsi->mahasiswa?->nomor_induk ?? (string) $skripsi->id;

        return response($pdf, 200, [
            'Content-Type' => 'application/pdf',
            'Content-Disposition' => 'attachment; filename="SK_Pembimbing_'.$nim.'.pdf"',
        ]);
    }

    /**
     * Menu 4: Seminar Proposal (Sempro) — Tahap 2 (Plotting 3 Penguji & Status SIAS).
     */
    public function sempro(Request $request): View
    {
        Gate::authorize('viewAny', Skripsi::class);

        $statusSempro = trim((string) $request->query('status_sempro', 'semua'));
        $kepakaran = trim((string) $request->query('kepakaran', ''));
        $search = trim((string) $request->query('search', ''));

        $query = Skripsi::query()
            ->with(['mahasiswa', 'pembimbing1'])
            ->latest('updated_at');

        if ($statusSempro !== '' && $statusSempro !== 'semua') {
            $query->where('status_sempro', $statusSempro);
        }

        if ($search !== '') {
            $query->where(function (Builder $q) use ($search): void {
                $q->where('judul', 'like', "%{$search}%")
                    ->orWhereHas('mahasiswa', function (Builder $m) use ($search): void {
                        $m->where('name', 'like', "%{$search}%")
                            ->orWhere('nomor_induk', 'like', "%{$search}%");
                    });
            });
        }

        $skripsis = $query->paginate(6)->withQueryString();
        $dosens = $this->dewanService->getDosensByKepakaran($kepakaran);
        $allDosens = $this->dewanService->getDosensByKepakaran();
        $gelombangSemproList = Skripsi::query()
            ->whereNotNull('gelombang_sempro')
            ->distinct()
            ->orderByDesc('gelombang_sempro')
            ->pluck('gelombang_sempro')
            ->filter()
            ->values()
            ->all();

        return view('dewan-skripsi.sempro', [
            'skripsis' => $skripsis,
            'dosens' => $dosens,
            'allDosens' => $allDosens,
            'kepakaranOptions' => $this->dewanService->getKepakaranOptions(),
            'gelombangSemproList' => $gelombangSemproList,
            'statusSempro' => $statusSempro,
            'kepakaran' => $kepakaran,
            'search' => $search,
            'stats' => [
                'menunggu' => Skripsi::where('status_sempro', 'Menunggu Plotting')->count(),
                'dijadwalkan' => Skripsi::where('status_sempro', 'Dijadwalkan')->count(),
                'revisi' => Skripsi::where('status_sempro', 'Revisi Proposal')->count(),
                'sias_ready' => Skripsi::where('siap_input_sias', true)->count(),
            ],
        ]);
    }

    /**
     * Satu tombol Approve Seminar Proposal -> Lulus Sempro & terhubung ke Monitoring Bimbingan & Progres.
     */
    public function approveSempro(Request $request, Skripsi $skripsi): RedirectResponse
    {
        Gate::authorize('manageDewanWorkflow', $skripsi);

        $gelombang = trim((string) ($request->input('gelombang_sempro') ?: ($skripsi->gelombang_sempro ?: 'Gelombang 1 - '.date('Y'))));

        $skripsi->update([
            'status_sempro' => 'Fix/Disetujui',
            'siap_input_sias' => true,
            'gelombang_sempro' => $gelombang,
            'tahap' => in_array($skripsi->tahap, ['Uji Kualifikasi', 'Penyusunan Proposal', 'Seminar Proposal'], true)
                ? 'Proses Bimbingan Aktif'
                : $skripsi->tahap,
        ]);

        return back()->with('success', 'Seminar Proposal '.($skripsi->mahasiswa?->name ?? '').' telah di-Approve (Lulus) dan terhubung ke Monitoring Bimbingan & Progres.');
    }

    /**
     * Terbitkan 1 Nomor SK Massal Lulus Sempro untuk semua mahasiswa lulus dalam gelombang yang sama.
     */
    public function terbitkanSkMassalSempro(Request $request): RedirectResponse
    {
        Gate::authorize('manageDewanWorkflow', Skripsi::class);

        $validated = $request->validate([
            'gelombang_sempro' => ['required', 'string', 'max:100'],
            'nomor_sk_sempro' => ['nullable', 'string', 'max:120'],
        ]);

        $gelombang = trim($validated['gelombang_sempro']);
        $nomorSk = ! empty($validated['nomor_sk_sempro'])
            ? trim($validated['nomor_sk_sempro'])
            : 'SK-SP-MASSAL/PSTI-PWK/'.date('Y').'/'.strtoupper(substr(md5($gelombang), 0, 5));

        $items = Skripsi::where('status_sempro', 'Fix/Disetujui')
            ->where(function (Builder $q) use ($gelombang): void {
                $q->where('gelombang_sempro', $gelombang)->orWhereNull('gelombang_sempro');
            })
            ->get();

        if ($items->isEmpty()) {
            return back()->with('warning', 'Belum ada mahasiswa lulus Seminar Proposal untuk diterbitkan SK Massal.');
        }

        foreach ($items as $s) {
            $s->update([
                'gelombang_sempro' => $gelombang,
                'nomor_sk_sempro' => $nomorSk,
                'tanggal_sk_sempro' => now()->toDateString(),
                'tahap' => in_array($s->tahap, ['Uji Kualifikasi', 'Penyusunan Proposal', 'Seminar Proposal'], true)
                    ? 'Proses Bimbingan Aktif'
                    : $s->tahap,
            ]);
        }

        return back()->with('success', "SK Massal Lulus Sempro ({$nomorSk}) berhasil diterbitkan untuk {$items->count()} mahasiswa dan tersambung ke Monitoring Bimbingan.");
    }

    /**
     * Unduh 1 PDF SK Massal Lulus Seminar Proposal per gelombang.
     */
    public function downloadSkMassalSemproPdf(Request $request): Response
    {
        Gate::authorize('viewAny', Skripsi::class);

        $gelombang = trim((string) $request->query('gelombang', ''));
        if ($gelombang === '') {
            $gelombang = (string) (Skripsi::whereNotNull('gelombang_sempro')->latest('updated_at')->value('gelombang_sempro') ?: 'Gelombang 1 - '.date('Y'));
        }

        $pdf = $this->dewanService->generateSkMassalSemproPdf($gelombang, $request->user());
        $slug = 'SK_Massal_Sempro_'.preg_replace('/[^A-Za-z0-9_-]+/', '_', $gelombang).'.pdf';

        return response($pdf, 200, [
            'Content-Type' => 'application/pdf',
            'Content-Disposition' => 'attachment; filename="'.$slug.'"',
        ]);
    }

    /**
     * Simpan plotting 3 penguji Sempro, jadwal Sempro, & status SIAS.
     */
    public function updateSempro(Request $request, Skripsi $skripsi): RedirectResponse
    {
        Gate::authorize('manageDewanWorkflow', $skripsi);

        $validated = $request->validate([
            'penguji_sempro_ids' => ['nullable', 'array', 'max:3'],
            'penguji_sempro_ids.*' => ['integer', Rule::exists('users', 'id')],
            'jadwal_sempro' => ['nullable', 'date'],
            'ruangan_sempro' => ['nullable', 'string', 'max:255'],
            'metode_sempro' => ['nullable', 'string', 'max:100'],
            'status_sempro' => ['required', Rule::in(['Belum Mengajukan', 'Menunggu Plotting', 'Dijadwalkan', 'Revisi Proposal', 'Fix/Disetujui'])],
            'catatan_sempro' => ['nullable', 'string', 'max:1000'],
        ]);

        $examinerIds = array_values(array_unique(array_filter(
            array_map('intval', $validated['penguji_sempro_ids'] ?? [])
        )));

        $isFix = $validated['status_sempro'] === 'Fix/Disetujui';

        $updates = [
            'penguji_sempro_ids' => $examinerIds,
            'jadwal_sempro' => $validated['jadwal_sempro'] ?? $skripsi->jadwal_sempro,
            'ruangan_sempro' => $validated['ruangan_sempro'] ?? $skripsi->ruangan_sempro,
            'metode_sempro' => $validated['metode_sempro'] ?? ($skripsi->metode_sempro ?: 'Offline / Luring'),
            'status_sempro' => $validated['status_sempro'],
            'siap_input_sias' => $isFix,
            'catatan_sempro' => $validated['catatan_sempro'] ?? $skripsi->catatan_sempro,
        ];

        if ($isFix && in_array($skripsi->tahap, ['Uji Kualifikasi', 'Penyusunan Proposal'], true)) {
            $updates['tahap'] = 'Proses Bimbingan Aktif';
        }

        $skripsi->update($updates);

        if (! empty($updates['jadwal_sempro'])) {
            $this->dewanService->dispatchScheduleNotifications(
                $skripsi,
                'Seminar Proposal (Sempro)',
                Carbon::parse($updates['jadwal_sempro']),
                (string) ($updates['ruangan_sempro'] ?: config('simbim.ruang_prodi')),
                $examinerIds,
                (string) $updates['metode_sempro']
            );
        }

        return back()->with('success', 'Data Seminar Proposal mahasiswa '.($skripsi->mahasiswa?->name ?? '').' berhasil disimpan.');
    }

    /**
     * Menu 5: Monitoring Bimbingan, Progres & Indikator Kepatuhan Minimal 12x (Read-Only).
     */
    public function monitoringBimbingan(Request $request): View
    {
        Gate::authorize('viewLogbookReadOnly', Skripsi::class);

        $tahunAkademik = trim((string) $request->query('tahun_akademik', ''));
        $angkatan = trim((string) $request->query('angkatan', ''));
        $dosenId = $request->filled('dosen_id') ? (int) $request->query('dosen_id') : null;
        $statusAcc = trim((string) $request->query('status_acc', 'semua'));
        $statusSesi = trim((string) $request->query('status_sesi', 'semua'));
        $search = trim((string) $request->query('search', ''));

        $query = Skripsi::query()
            ->with([
                'mahasiswa.skripsiDokumens.semuaKomentars.user',
                'pembimbing1',
                'pembimbing2',
            ])
            ->latest('updated_at');

        if ($tahunAkademik !== '') {
            $query->where('tahun_akademik', $tahunAkademik);
        }
        if ($angkatan !== '') {
            $query->where('angkatan', $angkatan);
        }
        if ($dosenId !== null) {
            $query->where(function (Builder $q) use ($dosenId): void {
                $q->where('pembimbing_1_id', $dosenId)
                    ->orWhere('pembimbing_2_id', $dosenId);
            });
        }
        if ($statusAcc === 'acc') {
            $query->where('acc_pembimbing', true);
        } elseif ($statusAcc === 'belum_acc') {
            $query->where('acc_pembimbing', false);
        }

        if ($search !== '') {
            $query->where(function (Builder $q) use ($search): void {
                $q->where('judul', 'like', "%{$search}%")
                    ->orWhereHas('mahasiswa', function (Builder $m) use ($search): void {
                        $m->where('name', 'like', "%{$search}%")
                            ->orWhere('nomor_induk', 'like', "%{$search}%");
                    });
            });
        }

        $allItems = $query->get();
        if ($statusSesi === 'memenuhi') {
            $allItems = $allItems->filter(fn (Skripsi $s): bool => $s->isMemenuhiBimbinganMinimum())->values();
        } elseif ($statusSesi === 'belum_memenuhi') {
            $allItems = $allItems->filter(fn (Skripsi $s): bool => ! $s->isMemenuhiBimbinganMinimum())->values();
        }

        $skripsis = $this->paginateItems($allItems, 6);
        $filters = $this->dewanService->getFilterOptions();

        return view('dewan-skripsi.monitoring_bimbingan', [
            'skripsis' => $skripsis,
            'tahunAkademiks' => $filters['tahunAkademiks'],
            'angkatans' => $filters['angkatans'],
            'dosens' => $filters['dosens'],
            'selectedTahun' => $tahunAkademik,
            'selectedAngkatan' => $angkatan,
            'selectedDosenId' => $dosenId,
            'selectedStatusAcc' => $statusAcc,
            'selectedStatusSesi' => $statusSesi,
            'search' => $search,
            'summary' => [
                'total' => $allItems->count(),
                'memenuhi_12' => $allItems->filter(fn (Skripsi $s): bool => $s->isMemenuhiBimbinganMinimum())->count(),
                'belum_12' => $allItems->filter(fn (Skripsi $s): bool => ! $s->isMemenuhiBimbinganMinimum())->count(),
                'sudah_acc' => $allItems->where('acc_pembimbing', true)->count(),
            ],
        ]);
    }

    /**
     * Menu 6: Kelayakan & Ujian Sidang — Tahap 4 (4 Syarat Daftar Sidang + Plotting Penguji & Jadwal Sidang).
     */
    public function kelayakanSidang(Request $request): View
    {
        Gate::authorize('viewAny', Skripsi::class);

        $jalur = trim((string) $request->query('jalur', 'semua'));
        $statusVerifikasi = trim((string) $request->query('verifikasi', 'semua'));
        $search = trim((string) $request->query('search', ''));

        $query = Skripsi::query()
            ->with(['mahasiswa.skripsiDokumens', 'pembimbing1', 'penguji1', 'penguji2', 'penguji3'])
            ->latest('updated_at');

        if (in_array($jalur, ['skripsi', 'artikel'], true)) {
            $query->where('jalur_kelulusan', $jalur);
        }
        if ($statusVerifikasi === 'terverifikasi') {
            $query->where('syarat_sidang_terverifikasi_admin', true);
        } elseif ($statusVerifikasi === 'belum') {
            $query->where('syarat_sidang_terverifikasi_admin', false);
        }

        if ($search !== '') {
            $query->where(function (Builder $q) use ($search): void {
                $q->where('judul', 'like', "%{$search}%")
                    ->orWhereHas('mahasiswa', function (Builder $m) use ($search): void {
                        $m->where('name', 'like', "%{$search}%")
                            ->orWhere('nomor_induk', 'like', "%{$search}%");
                    });
            });
        }

        $skripsis = $query->paginate(6)->withQueryString();
        $dosens = $this->dewanService->getDosensByKepakaran();

        return view('dewan-skripsi.kelayakan_sidang', [
            'skripsis' => $skripsis,
            'dosens' => $dosens,
            'jalur' => $jalur,
            'statusVerifikasi' => $statusVerifikasi,
            'search' => $search,
            'stats' => [
                'ptesol_lolos' => Skripsi::where('skor_ptesol', '>=', Skripsi::MINIMUM_PTESOL)->count(),
                'jalur_artikel' => Skripsi::where('jalur_kelulusan', 'artikel')->count(),
                'terverifikasi' => Skripsi::where('syarat_sidang_terverifikasi_admin', true)->count(),
                'terjadwal_sidang' => Skripsi::whereNotNull('jadwal_sidang')->count(),
            ],
        ]);
    }

    /**
     * Perbarui evaluasi 4 syarat sidang, plotting 3 penguji sidang, jadwal, & jalur artikel/skripsi.
     */
    public function updateKelayakanSidang(Request $request, Skripsi $skripsi): RedirectResponse
    {
        Gate::authorize('manageDewanWorkflow', $skripsi);

        $validated = $request->validate([
            'skor_ptesol' => ['nullable', 'integer', 'min:0', 'max:677'],
            'sertifikat_kompetensi' => ['nullable', 'string', 'max:255'],
            'sertifikat_kewirausahaan' => ['nullable', 'string', 'max:255'],
            'jalur_kelulusan' => ['nullable', Rule::in(['skripsi', 'artikel'])],
            'bukti_publish_artikel' => ['nullable', 'string', 'max:255'],
            'syarat_sidang_terverifikasi_admin' => ['nullable', 'boolean'],
            'penguji_1_id' => ['nullable', Rule::exists('users', 'id')],
            'penguji_2_id' => ['nullable', Rule::exists('users', 'id')],
            'penguji_3_id' => ['nullable', Rule::exists('users', 'id')],
            'jadwal_sidang' => ['nullable', 'date'],
            'ruangan_sidang' => ['nullable', 'string', 'max:255'],
            'metode_sidang' => ['nullable', 'string', 'max:100'],
        ]);

        $p1 = ! empty($validated['penguji_1_id']) ? User::find((int) $validated['penguji_1_id']) : null;
        $p2 = ! empty($validated['penguji_2_id']) ? User::find((int) $validated['penguji_2_id']) : null;
        $p3 = ! empty($validated['penguji_3_id']) ? User::find((int) $validated['penguji_3_id']) : null;

        $jalurKelulusan = $validated['jalur_kelulusan'] ?? ($skripsi->jalur_kelulusan ?: 'skripsi');
        $isArtikel = $jalurKelulusan === 'artikel';

        $updates = [
            'skor_ptesol' => $validated['skor_ptesol'] ?? $skripsi->skor_ptesol,
            'sertifikat_kompetensi' => $validated['sertifikat_kompetensi'] ?? $skripsi->sertifikat_kompetensi,
            'sertifikat_kewirausahaan' => $validated['sertifikat_kewirausahaan'] ?? $skripsi->sertifikat_kewirausahaan,
            'jalur_kelulusan' => $jalurKelulusan,
            'bukti_publish_artikel' => $validated['bukti_publish_artikel'] ?? $skripsi->bukti_publish_artikel,
            'wajib_revisi_pasca_sidang' => ! $isArtikel,
            'syarat_sidang_terverifikasi_admin' => $request->has('syarat_sidang_terverifikasi_admin')
                ? $request->boolean('syarat_sidang_terverifikasi_admin')
                : (bool) $skripsi->syarat_sidang_terverifikasi_admin,
            'penguji_1_id' => $p1?->id ?? $skripsi->penguji_1_id,
            'penguji_1_nama' => $p1?->name ?? $skripsi->penguji_1_nama,
            'penguji_2_id' => $p2?->id ?? $skripsi->penguji_2_id,
            'penguji_2_nama' => $p2?->name ?? $skripsi->penguji_2_nama,
            'penguji_3_id' => $p3?->id ?? $skripsi->penguji_3_id,
            'penguji_3_nama' => $p3?->name ?? $skripsi->penguji_3_nama,
            'jadwal_sidang' => $validated['jadwal_sidang'] ?? $skripsi->jadwal_sidang,
            'ruangan_sidang' => $validated['ruangan_sidang'] ?? $skripsi->ruangan_sidang,
            'metode_sidang' => $validated['metode_sidang'] ?? ($skripsi->metode_sidang ?: 'Offline / Luring'),
        ];

        if (! empty($validated['jadwal_sidang'])) {
            $updates['status_sidang'] = 'Dijadwalkan';
        }

        $skripsi->update($updates);

        if (! empty($validated['jadwal_sidang'])) {
            $this->dewanService->dispatchScheduleNotifications(
                $skripsi,
                'Ujian Sidang Skripsi',
                Carbon::parse($validated['jadwal_sidang']),
                (string) ($updates['ruangan_sidang'] ?: config('simbim.ruang_prodi')),
                [$updates['penguji_1_id'], $updates['penguji_2_id'], $updates['penguji_3_id']],
                (string) $updates['metode_sidang']
            );
        }

        return back()->with('success', 'Data kelayakan & jadwal sidang mahasiswa '.($skripsi->mahasiswa?->name ?? '').' berhasil diperbarui.');
    }

    /**
     * Menu 7: Jadwal Ujian Terpadu (Kualifikasi, Seminar Proposal, & Ujian Sidang).
     */
    public function jadwalUjian(Request $request): View
    {
        Gate::authorize('viewAny', Skripsi::class);

        $jenis = trim((string) $request->query('jenis', 'semua'));
        $search = trim((string) $request->query('search', ''));

        $allSkripsis = Skripsi::query()
            ->with(['mahasiswa', 'pembimbing1', 'penguji1', 'penguji2', 'penguji3'])
            ->orderBy('id')
            ->get();
        $dosensMap = User::whereIn('role', ['dosen', 'dewan_skripsi'])->get()->keyBy('id');

        $events = collect();

        foreach ($allSkripsis as $s) {
            if ($s->jadwal_kualifikasi && in_array($jenis, ['semua', 'kualifikasi'], true)) {
                $pengujiNames = collect($s->penguji_kualifikasi_ids ?? [])
                    ->map(fn ($id) => $dosensMap->get((int) $id)?->name)
                    ->filter()->values()->all();
                $events->push([
                    'skripsi' => $s,
                    'jenis_key' => 'kualifikasi',
                    'jenis_label' => 'Uji Kualifikasi',
                    'jadwal' => $s->jadwal_kualifikasi,
                    'ruangan' => $s->ruangan_kualifikasi ?: config('simbim.ruang_prodi'),
                    'metode' => $s->metode_kualifikasi ?: 'Offline / Luring',
                    'pengujis' => $pengujiNames,
                    'status' => $s->status_kualifikasi,
                ]);
            }

            if ($s->jadwal_sempro && in_array($jenis, ['semua', 'sempro'], true)) {
                $pengujiNames = collect($s->penguji_sempro_ids ?? [])
                    ->map(fn ($id) => $dosensMap->get((int) $id)?->name)
                    ->filter()->values()->all();
                $events->push([
                    'skripsi' => $s,
                    'jenis_key' => 'sempro',
                    'jenis_label' => 'Seminar Proposal (Sempro)',
                    'jadwal' => $s->jadwal_sempro,
                    'ruangan' => $s->ruangan_sempro ?: config('simbim.ruang_prodi'),
                    'metode' => $s->metode_sempro ?: 'Offline / Luring',
                    'pengujis' => $pengujiNames,
                    'status' => $s->status_sempro,
                ]);
            }

            if ($s->jadwal_sidang && in_array($jenis, ['semua', 'sidang'], true)) {
                $pengujiNames = array_values(array_filter([
                    $s->penguji1?->name ?? $s->penguji_1_nama,
                    $s->penguji2?->name ?? $s->penguji_2_nama,
                    $s->penguji3?->name ?? $s->penguji_3_nama,
                ]));
                $events->push([
                    'skripsi' => $s,
                    'jenis_key' => 'sidang',
                    'jenis_label' => 'Ujian Sidang Skripsi',
                    'jadwal' => $s->jadwal_sidang,
                    'ruangan' => $s->ruangan_sidang ?: config('simbim.ruang_prodi'),
                    'metode' => $s->metode_sidang ?: 'Offline / Luring',
                    'pengujis' => $pengujiNames,
                    'status' => $s->status_sidang,
                ]);
            }
        }

        if ($search !== '') {
            $needle = strtolower($search);
            $events = $events->filter(function (array $ev) use ($needle): bool {
                $mhs = strtolower((string) ($ev['skripsi']->mahasiswa?->name ?? ''));
                $nim = strtolower((string) ($ev['skripsi']->mahasiswa?->nomor_induk ?? ''));
                $judul = strtolower((string) $ev['skripsi']->judul);

                return str_contains($mhs, $needle) || str_contains($nim, $needle) || str_contains($judul, $needle);
            });
        }

        $sorted = $events->sortBy('jadwal')->values();

        return view('dewan-skripsi.jadwal_ujian', [
            'events' => $this->paginateItems($sorted, 6),
            'allSkripsis' => $allSkripsis,
            'dosens' => $dosensMap->values(),
            'jenis' => $jenis,
            'search' => $search,
            'counts' => [
                'kualifikasi' => Skripsi::whereNotNull('jadwal_kualifikasi')->count(),
                'sempro' => Skripsi::whereNotNull('jadwal_sempro')->count(),
                'sidang' => Skripsi::whereNotNull('jadwal_sidang')->count(),
            ],
        ]);
    }

    /**
     * Tambah atau ubah jadwal ujian terpadu + pemicu notifikasi otomatis ke Mahasiswa & Dosen Penguji.
     */
    public function storeOrUpdateJadwalUjian(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'skripsi_id' => ['required', Rule::exists('skripsis', 'id')],
            'jenis_ujian' => ['required', Rule::in(['kualifikasi', 'sempro', 'sidang'])],
            'jadwal_waktu' => ['required', 'date'],
            'ruangan' => ['required', 'string', 'max:255'],
            'metode' => ['required', Rule::in(['Offline / Luring', 'Online / Daring'])],
            'penguji_ids' => ['nullable', 'array', 'max:3'],
            'penguji_ids.*' => ['integer', Rule::exists('users', 'id')],
        ]);

        $skripsi = Skripsi::with('mahasiswa')->findOrFail((int) $validated['skripsi_id']);
        Gate::authorize('manageDewanWorkflow', $skripsi);

        $examinerIds = array_values(array_unique(array_filter(
            array_map('intval', $validated['penguji_ids'] ?? [])
        )));

        $jadwalCarbon = Carbon::parse($validated['jadwal_waktu']);

        if ($validated['jenis_ujian'] === 'kualifikasi') {
            $skripsi->update([
                'jadwal_kualifikasi' => $jadwalCarbon,
                'ruangan_kualifikasi' => $validated['ruangan'],
                'metode_kualifikasi' => $validated['metode'],
                'penguji_kualifikasi_ids' => ! empty($examinerIds) ? $examinerIds : $skripsi->penguji_kualifikasi_ids,
                'status_kualifikasi' => $skripsi->status_kualifikasi === 'Lolos' ? 'Lolos' : 'Dijadwalkan',
            ]);
            $label = 'Uji Kualifikasi';
            $notifyIds = ! empty($examinerIds) ? $examinerIds : ($skripsi->penguji_kualifikasi_ids ?? []);
        } elseif ($validated['jenis_ujian'] === 'sempro') {
            $skripsi->update([
                'jadwal_sempro' => $jadwalCarbon,
                'ruangan_sempro' => $validated['ruangan'],
                'metode_sempro' => $validated['metode'],
                'penguji_sempro_ids' => ! empty($examinerIds) ? $examinerIds : $skripsi->penguji_sempro_ids,
                'status_sempro' => $skripsi->status_sempro === 'Fix/Disetujui' ? 'Fix/Disetujui' : 'Dijadwalkan',
            ]);
            $label = 'Seminar Proposal (Sempro)';
            $notifyIds = ! empty($examinerIds) ? $examinerIds : ($skripsi->penguji_sempro_ids ?? []);
        } else {
            $examinerUsers = User::whereIn('id', $examinerIds)->get()->keyBy('id');
            $u1 = isset($examinerIds[0]) ? $examinerUsers->get($examinerIds[0]) : $skripsi->penguji1;
            $u2 = isset($examinerIds[1]) ? $examinerUsers->get($examinerIds[1]) : $skripsi->penguji2;
            $u3 = isset($examinerIds[2]) ? $examinerUsers->get($examinerIds[2]) : $skripsi->penguji3;

            $skripsi->update([
                'jadwal_sidang' => $jadwalCarbon,
                'ruangan_sidang' => $validated['ruangan'],
                'metode_sidang' => $validated['metode'],
                'penguji_1_id' => $u1?->id,
                'penguji_1_nama' => $u1?->name,
                'penguji_2_id' => $u2?->id,
                'penguji_2_nama' => $u2?->name,
                'penguji_3_id' => $u3?->id,
                'penguji_3_nama' => $u3?->name,
                'status_sidang' => 'Dijadwalkan',
            ]);
            $label = 'Ujian Sidang Skripsi';
            $notifyIds = [$u1?->id, $u2?->id, $u3?->id];
        }

        $this->dewanService->dispatchScheduleNotifications(
            $skripsi,
            $label,
            $jadwalCarbon,
            $validated['ruangan'],
            $notifyIds,
            $validated['metode']
        );

        return back()->with('success', "Jadwal {$label} untuk {$skripsi->mahasiswa?->name} berhasil dipublikasikan dan notifikasi terkirim.");
    }

    /**
     * Approve Ujian Sidang telah terlaksana di Jadwal Ujian -> membuka input 5 berkas pasca sidang di Admin.
     */
    public function approveUjianSidangTerlaksana(Skripsi $skripsi): RedirectResponse
    {
        Gate::authorize('manageDewanWorkflow', $skripsi);

        $skripsi->update([
            'ujian_sidang_terlaksana' => true,
            'tanggal_approve_sidang_terlaksana' => now(),
            'status_sidang' => 'Terlaksana',
            'tahap' => $skripsi->tahap === 'Lulus/Selesai' ? 'Lulus/Selesai' : 'Revisi Final',
            'status_berkas_pasca_5' => $skripsi->status_berkas_pasca_5 === 'Lengkap' ? 'Lengkap' : 'Belum Lengkap',
        ]);

        return back()->with('success', 'Ujian sidang '.($skripsi->mahasiswa?->name ?? '').' telah di-approve terlaksana dan diteruskan ke Admin untuk unggah 5 berkas pasca sidang.');
    }

    /**
     * Menu 8: Logbook Bimbingan (Per Mahasiswa & Tautan Cetak Massal).
     */
    public function logbook(Request $request): View
    {
        Gate::authorize('viewLogbookReadOnly', Skripsi::class);

        $search = trim((string) $request->query('search', ''));
        $statusSesi = trim((string) $request->query('status_sesi', 'semua'));

        $query = Skripsi::query()
            ->with(['mahasiswa.skripsiDokumens.semuaKomentars', 'pembimbing1', 'pembimbing2'])
            ->latest('updated_at');

        if ($search !== '') {
            $query->where(function (Builder $q) use ($search): void {
                $q->where('judul', 'like', "%{$search}%")
                    ->orWhereHas('mahasiswa', function (Builder $m) use ($search): void {
                        $m->where('name', 'like', "%{$search}%")
                            ->orWhere('nomor_induk', 'like', "%{$search}%");
                    });
            });
        }

        $items = $query->get();
        if ($statusSesi === 'memenuhi') {
            $items = $items->filter(fn (Skripsi $s): bool => $s->isMemenuhiBimbinganMinimum())->values();
        } elseif ($statusSesi === 'belum') {
            $items = $items->filter(fn (Skripsi $s): bool => ! $s->isMemenuhiBimbinganMinimum())->values();
        }

        return view('dewan-skripsi.logbook', [
            'skripsis' => $this->paginateItems($items, 6),
            'search' => $search,
            'statusSesi' => $statusSesi,
        ]);
    }

    /**
     * Menu 9: Pusat Cetak & Arsip Evidence (Split Screen 35% Config / 65% Live Preview).
     */
    public function pusatCetak(Request $request): View
    {
        Gate::authorize('viewLogbookReadOnly', Skripsi::class);

        $config = [
            'report_type' => (string) $request->query('report_type', 'logbook_massal'),
            'tahun_akademik' => (string) $request->query('tahun_akademik', ''),
            'program_studi' => (string) $request->query('program_studi', config('simbim.prodi')),
            'angkatan' => (string) $request->query('angkatan', ''),
            'dosen_id' => $request->query('dosen_id', ''),
            'mahasiswa_id' => $request->query('mahasiswa_id', ''),
            'status_bimbingan' => (string) $request->query('status_bimbingan', ''),
            'include_cover' => $request->has('report_type') ? $request->boolean('include_cover') : true,
            'include_qr' => $request->has('report_type') ? $request->boolean('include_qr') : true,
            'include_photos' => $request->boolean('include_photos'),
        ];

        $dataset = $this->dewanService->getPusatCetakDataset($config);
        $filters = $this->dewanService->getFilterOptions();
        $mahasiswaList = User::where('role', 'mahasiswa')->orderBy('name')->get(['id', 'name', 'nomor_induk']);

        return view('dewan-skripsi.pusat_cetak', [
            'config' => $config,
            'dataset' => $dataset,
            'tahunAkademiks' => $filters['tahunAkademiks'],
            'angkatans' => $filters['angkatans'],
            'prodis' => $filters['prodis'],
            'dosens' => $filters['dosens'],
            'mahasiswaList' => $mahasiswaList,
        ]);
    }

    /**
     * Unduh / Cetak PDF dari Pusat Cetak (Massal, Per Mahasiswa, atau Kepatuhan Dosen).
     */
    public function exportPdf(Request $request): Response
    {
        Gate::authorize('viewLogbookReadOnly', Skripsi::class);

        $filters = $request->only([
            'report_type',
            'tahun_akademik',
            'program_studi',
            'angkatan',
            'dosen_id',
            'mahasiswa_id',
            'status_bimbingan',
        ]);

        $options = [
            'include_cover' => $request->has('include_cover') ? $request->boolean('include_cover') : true,
            'include_qr' => $request->has('include_qr') ? $request->boolean('include_qr') : true,
            'include_photos' => $request->boolean('include_photos'),
        ];

        $pdf = $this->dewanService->exportPusatCetakPdf($filters, $options, $request->user());
        $slug = ($filters['report_type'] ?? 'logbook_massal').'_'.date('Ymd_His').'.pdf';

        return response($pdf, 200, [
            'Content-Type' => 'application/pdf',
            'Content-Disposition' => 'attachment; filename="'.$slug.'"',
        ]);
    }

    /**
     * Ekspor Excel (.xlsx) dari Pusat Cetak sesuai filter aktif.
     */
    public function exportExcel(Request $request): Response
    {
        Gate::authorize('viewLogbookReadOnly', Skripsi::class);

        $filters = $request->only([
            'report_type',
            'tahun_akademik',
            'program_studi',
            'angkatan',
            'dosen_id',
            'mahasiswa_id',
            'status_bimbingan',
        ]);

        $xlsx = $this->dewanService->exportPusatCetakExcel($filters);
        $slug = ($filters['report_type'] ?? 'logbook_massal').'_'.date('Ymd_His').'.xlsx';

        return response($xlsx, 200, [
            'Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
            'Content-Disposition' => 'attachment; filename="'.$slug.'"',
        ]);
    }
}
