<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\NotifikasiSistem;
use App\Models\Skripsi;
use App\Models\User;
use App\Services\DewanSkripsiService;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Validation\Rule;

class DewanWorkflowAdminController extends Controller
{
    public function __construct(
        protected DewanSkripsiService $dewanService
    ) {}

    /**
     * Halaman Admin: Upload 4 Syarat Uji Kualifikasi (PTESOL, Kewirausahaan, Kompetensi, Pilihan Jalur TA).
     */
    public function syaratKualifikasi(Request $request): View
    {
        $search = trim((string) $request->query('search', ''));

        $query = Skripsi::query()->with('mahasiswa')->latest('updated_at');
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
        $mahasiswaList = User::where('role', 'mahasiswa')->orderBy('name')->get(['id', 'name', 'nomor_induk']);

        $stats = [
            'total' => Skripsi::count(),
            'siap' => Skripsi::where('status_berkas_kualifikasi', 'Siap')->count(),
            'ada_catatan' => Skripsi::where('status_berkas_kualifikasi', 'Ada Catatan')->count(),
            'menunggu' => Skripsi::where('status_berkas_kualifikasi', 'Menunggu Upload')->count(),
        ];

        return view('admin.dewan_workflow.syarat_kualifikasi', compact('skripsis', 'mahasiswaList', 'search', 'stats'));
    }

    /**
     * Tambah entri Uji Kualifikasi baru beserta 4 syarat dari Admin.
     */
    public function storeSyaratKualifikasi(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'mahasiswa_id' => ['required', Rule::exists('users', 'id')],
            'bidang_minat' => ['required', 'string', 'max:255'],
            'judul' => ['nullable', 'string', 'max:255'],
            'jalur_tugas_akhir' => ['required', Rule::in(['skripsi', 'artikel'])],
            'skor_ptesol' => ['nullable', 'integer', 'min:0', 'max:677'],
            'ptesol_label' => ['nullable', 'string', 'max:255'],
            'kewirausahaan_label' => ['nullable', 'string', 'max:255'],
            'kompetensi_label' => ['nullable', 'string', 'max:255'],
            'ptesol_file' => ['nullable', 'file', 'mimes:pdf,jpg,jpeg,png', 'max:5120'],
            'kewirausahaan_file' => ['nullable', 'file', 'mimes:pdf,jpg,jpeg,png', 'max:5120'],
            'kompetensi_file' => ['nullable', 'file', 'mimes:pdf,jpg,jpeg,png', 'max:5120'],
            'catatan_berkas_kualifikasi' => ['nullable', 'string', 'max:1000'],
        ]);

        $mahasiswa = User::findOrFail((int) $validated['mahasiswa_id']);
        $skripsi = Skripsi::firstOrNew(['mahasiswa_id' => $mahasiswa->id]);

        $this->applySyaratKualifikasiPayload($skripsi, $request, $validated);
        $skripsi->bidang_minat = $validated['bidang_minat'];
        $skripsi->judul = ! empty($validated['judul']) ? $validated['judul'] : ($skripsi->judul ?: $validated['bidang_minat']);
        $skripsi->tahap = $skripsi->tahap ?: 'Uji Kualifikasi';
        $skripsi->status_kualifikasi = $skripsi->status_kualifikasi === 'Lolos' ? 'Lolos' : 'Menunggu Plotting';
        $skripsi->save();

        NotifikasiSistem::notifyUser(
            $mahasiswa->id,
            'Berkas 4 Syarat Uji Kualifikasi Diunggah',
            'Admin telah mengunggah berkas syarat Uji Kualifikasi Anda (Status: '.$skripsi->status_berkas_kualifikasi.').',
            'uji_kualifikasi',
            route('mahasiswa.bimbingan-skripsi')
        );

        return back()->with('success', '4 syarat Uji Kualifikasi untuk '.$mahasiswa->name.' berhasil disimpan dan diteruskan ke Dewan Skripsi.');
    }

    /**
     * Perbarui 4 syarat Uji Kualifikasi yang sudah terdaftar.
     */
    public function updateSyaratKualifikasi(Request $request, Skripsi $skripsi): RedirectResponse
    {
        $validated = $request->validate([
            'bidang_minat' => ['nullable', 'string', 'max:255'],
            'judul' => ['nullable', 'string', 'max:255'],
            'jalur_tugas_akhir' => ['required', Rule::in(['skripsi', 'artikel'])],
            'skor_ptesol' => ['nullable', 'integer', 'min:0', 'max:677'],
            'ptesol_label' => ['nullable', 'string', 'max:255'],
            'kewirausahaan_label' => ['nullable', 'string', 'max:255'],
            'kompetensi_label' => ['nullable', 'string', 'max:255'],
            'ptesol_file' => ['nullable', 'file', 'mimes:pdf,jpg,jpeg,png', 'max:5120'],
            'kewirausahaan_file' => ['nullable', 'file', 'mimes:pdf,jpg,jpeg,png', 'max:5120'],
            'kompetensi_file' => ['nullable', 'file', 'mimes:pdf,jpg,jpeg,png', 'max:5120'],
            'catatan_berkas_kualifikasi' => ['nullable', 'string', 'max:1000'],
        ]);

        if (! empty($validated['bidang_minat'])) {
            $skripsi->bidang_minat = $validated['bidang_minat'];
        }
        if (! empty($validated['judul'])) {
            $skripsi->judul = $validated['judul'];
        }

        $this->applySyaratKualifikasiPayload($skripsi, $request, $validated);
        if ($skripsi->status_kualifikasi === 'Belum Mengajukan') {
            $skripsi->status_kualifikasi = 'Menunggu Plotting';
        }
        $skripsi->save();

        return back()->with('success', 'Berkas 4 syarat Uji Kualifikasi mahasiswa '.($skripsi->mahasiswa?->name ?? '').' berhasil diperbarui (Status: '.$skripsi->status_berkas_kualifikasi.').');
    }

    /**
     * Halaman Admin: Input / Upload 15 Syarat Pendaftaran Ujian Sidang (BERKAS KE PRODI — Tabel Atas).
     */
    public function syaratSidang(Request $request): View
    {
        $search = trim((string) $request->query('search', ''));

        $query = Skripsi::query()->with(['mahasiswa', 'pembimbing1'])->latest('updated_at');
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
        $definitions = Skripsi::SYARAT_SIDANG_PRODI_15;

        $stats = [
            'total' => Skripsi::count(),
            'lengkap' => Skripsi::where('status_berkas_sidang_15', 'Lengkap')->count(),
            'belum' => Skripsi::where('status_berkas_sidang_15', '!=', 'Lengkap')->count(),
            'terjadwal' => Skripsi::whereNotNull('jadwal_sidang')->count(),
        ];

        return view('admin.dewan_workflow.syarat_sidang', compact('skripsis', 'definitions', 'search', 'stats'));
    }

    /**
     * Simpan checklist 15 berkas pendaftaran ujian sidang untuk satu mahasiswa.
     */
    public function updateSyaratSidang(Request $request, Skripsi $skripsi): RedirectResponse
    {
        $items = [];
        $checkedCount = 0;
        $submitted = (array) $request->input('items', []);
        $notes = (array) $request->input('keterangan', []);

        foreach (Skripsi::SYARAT_SIDANG_PRODI_15 as $key => $label) {
            $terpenuhi = ! empty($submitted[$key]);
            if ($terpenuhi) {
                $checkedCount++;
            }
            $items[$key] = [
                'terpenuhi' => $terpenuhi,
                'keterangan' => trim((string) ($notes[$key] ?? '')),
            ];
        }

        $isLengkap = $checkedCount === count(Skripsi::SYARAT_SIDANG_PRODI_15);

        $skripsi->update([
            'syarat_sidang_prodi_15' => $items,
            'status_berkas_sidang_15' => $isLengkap ? 'Lengkap' : 'Belum Lengkap',
            'syarat_sidang_terverifikasi_admin' => $isLengkap,
        ]);

        return back()->with('success', 'Checklist 15 syarat ujian sidang mahasiswa '.($skripsi->mahasiswa?->name ?? '')." disimpan ({$checkedCount}/15 lengkap).");
    }

    /**
     * Unggah massal 15 syarat pendaftaran ujian sidang (CSV/XLSX).
     */
    public function importSyaratSidang(Request $request): RedirectResponse
    {
        $request->validate([
            'file' => ['required', 'file', 'mimes:xlsx,csv,txt', 'max:10240'],
        ]);

        $result = $this->dewanService->importChecklistBerkas(
            $request->file('file'),
            Skripsi::SYARAT_SIDANG_PRODI_15,
            'syarat_sidang_prodi_15',
            'status_berkas_sidang_15',
            true
        );

        return back()
            ->with('success', "Berhasil memproses {$result['imported_count']} mahasiswa (dilewati: {$result['skipped_count']}).")
            ->with('import_result', $result);
    }

    /**
     * Unduh template 15 syarat pendaftaran ujian sidang (.xlsx / .csv).
     */
    public function downloadTemplateSyaratSidang(string $format): Response
    {
        return $this->serveTemplate('template_syarat_sidang_15', $format);
    }

    /**
     * Halaman Admin: Unggah Dokumen Massal 5 Berkas Pasca Ujian Sidang (AKADEMIK — Tabel Bawah).
     */
    public function berkasPascaSidang(Request $request): View
    {
        $search = trim((string) $request->query('search', ''));

        $query = Skripsi::query()
            ->with(['mahasiswa', 'pembimbing1'])
            ->where(function (Builder $q): void {
                $q->where('ujian_sidang_terlaksana', true)
                    ->orWhereIn('tahap', ['Revisi Final', 'Lulus/Selesai']);
            })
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

        $skripsis = $query->paginate(6)->withQueryString();
        $definitions = Skripsi::BERKAS_PASCA_SIDANG_5;

        $stats = [
            'siap_input' => Skripsi::where('ujian_sidang_terlaksana', true)->count(),
            'lengkap' => Skripsi::where('status_berkas_pasca_5', 'Lengkap')->count(),
            'belum' => Skripsi::where('ujian_sidang_terlaksana', true)->where('status_berkas_pasca_5', '!=', 'Lengkap')->count(),
        ];

        return view('admin.dewan_workflow.berkas_pasca_sidang', compact('skripsis', 'definitions', 'search', 'stats'));
    }

    /**
     * Simpan checklist 5 berkas pasca ujian sidang untuk satu mahasiswa.
     */
    public function updateBerkasPascaSidang(Request $request, Skripsi $skripsi): RedirectResponse
    {
        $items = [];
        $checkedCount = 0;
        $submitted = (array) $request->input('items', []);
        $notes = (array) $request->input('keterangan', []);

        foreach (Skripsi::BERKAS_PASCA_SIDANG_5 as $key => $label) {
            $terpenuhi = ! empty($submitted[$key]);
            if ($terpenuhi) {
                $checkedCount++;
            }
            $items[$key] = [
                'terpenuhi' => $terpenuhi,
                'keterangan' => trim((string) ($notes[$key] ?? '')),
            ];
        }

        $isLengkap = $checkedCount === count(Skripsi::BERKAS_PASCA_SIDANG_5);

        $skripsi->update([
            'berkas_pasca_sidang_5' => $items,
            'status_berkas_pasca_5' => $isLengkap ? 'Lengkap' : 'Belum Lengkap',
        ]);

        return back()->with('success', 'Berkas pasca ujian sidang mahasiswa '.($skripsi->mahasiswa?->name ?? '')." disimpan ({$checkedCount}/5 lengkap).");
    }

    /**
     * Unggah massal 5 berkas pasca ujian sidang (CSV/XLSX).
     */
    public function importBerkasPascaSidang(Request $request): RedirectResponse
    {
        $request->validate([
            'file' => ['required', 'file', 'mimes:xlsx,csv,txt', 'max:10240'],
        ]);

        $result = $this->dewanService->importChecklistBerkas(
            $request->file('file'),
            Skripsi::BERKAS_PASCA_SIDANG_5,
            'berkas_pasca_sidang_5',
            'status_berkas_pasca_5',
            false
        );

        return back()
            ->with('success', "Berhasil memproses {$result['imported_count']} mahasiswa berkas pasca sidang (dilewati: {$result['skipped_count']}).")
            ->with('import_result', $result);
    }

    /**
     * Unduh template 5 berkas pasca ujian sidang (.xlsx / .csv).
     */
    public function downloadTemplatePascaSidang(string $format): Response
    {
        return $this->serveTemplate('template_pasca_sidang_5', $format);
    }

    /**
     * Logbook Bimbingan (dipindah ke Admin sebagai tinjauan tambahan syarat sidang minimal 12x bimbingan).
     */
    public function logbookBimbingan(Request $request): View
    {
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

        $skripsis = $this->paginateItems($items, 6);

        return view('admin.dewan_workflow.logbook_bimbingan', compact('skripsis', 'search', 'statusSesi'));
    }

    /**
     * Pusat Cetak & Arsip Evidence (dipindah ke Admin — TANPA pratinjau).
     */
    public function pusatCetak(Request $request): View
    {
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

        $filters = $this->dewanService->getFilterOptions();
        $mahasiswaList = User::where('role', 'mahasiswa')->orderBy('name')->get(['id', 'name', 'nomor_induk']);

        return view('admin.dewan_workflow.pusat_cetak', [
            'config' => $config,
            'tahunAkademiks' => $filters['tahunAkademiks'],
            'angkatans' => $filters['angkatans'],
            'prodis' => $filters['prodis'],
            'dosens' => $filters['dosens'],
            'mahasiswaList' => $mahasiswaList,
        ]);
    }

    /**
     * Unduh / Cetak PDF Pusat Cetak & Arsip Evidence dari Admin.
     */
    public function exportPdf(Request $request): Response
    {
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
     * Ekspor Excel (.xlsx) Pusat Cetak & Arsip Evidence dari Admin.
     */
    public function exportExcel(Request $request): Response
    {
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

    /**
     * @param  array<string, mixed>  $validated
     */
    protected function applySyaratKualifikasiPayload(Skripsi $skripsi, Request $request, array $validated): void
    {
        if ($request->hasFile('ptesol_file')) {
            $path = $request->file('ptesol_file')->store('kualifikasi/ptesol', 'local');
            $skripsi->kualifikasi_ptesol_file = $path;
        } elseif (! empty($validated['ptesol_label'])) {
            $skripsi->kualifikasi_ptesol_file = trim((string) $validated['ptesol_label']);
        }

        if ($request->hasFile('kewirausahaan_file')) {
            $path = $request->file('kewirausahaan_file')->store('kualifikasi/kewirausahaan', 'local');
            $skripsi->kualifikasi_kewirausahaan_file = $path;
            $skripsi->sertifikat_kewirausahaan = $request->file('kewirausahaan_file')->getClientOriginalName();
        } elseif (! empty($validated['kewirausahaan_label'])) {
            $skripsi->kualifikasi_kewirausahaan_file = trim((string) $validated['kewirausahaan_label']);
            $skripsi->sertifikat_kewirausahaan = trim((string) $validated['kewirausahaan_label']);
        }

        if ($request->hasFile('kompetensi_file')) {
            $path = $request->file('kompetensi_file')->store('kualifikasi/kompetensi', 'local');
            $skripsi->kualifikasi_kompetensi_file = $path;
            $skripsi->sertifikat_kompetensi = $request->file('kompetensi_file')->getClientOriginalName();
        } elseif (! empty($validated['kompetensi_label'])) {
            $skripsi->kualifikasi_kompetensi_file = trim((string) $validated['kompetensi_label']);
            $skripsi->sertifikat_kompetensi = trim((string) $validated['kompetensi_label']);
        }

        if (isset($validated['skor_ptesol']) && $validated['skor_ptesol'] !== null && $validated['skor_ptesol'] !== '') {
            $skripsi->skor_ptesol = (int) $validated['skor_ptesol'];
        }

        $jalur = $validated['jalur_tugas_akhir'];
        $skripsi->jalur_tugas_akhir = $jalur;
        $skripsi->jalur_kelulusan = $jalur;
        $skripsi->wajib_revisi_pasca_sidang = $jalur !== 'artikel';
        $skripsi->catatan_berkas_kualifikasi = ! empty($validated['catatan_berkas_kualifikasi'])
            ? trim((string) $validated['catatan_berkas_kualifikasi'])
            : null;

        $eval = $skripsi->evaluasiEmpatSyaratKualifikasi();
        $skripsi->status_berkas_kualifikasi = $eval['lengkap'] ? 'Siap' : 'Ada Catatan';

        // Pastikan Storage disk referensi tetap valid
        unset($path);
    }

    protected function serveTemplate(string $baseName, string $format): Response
    {
        $ext = strtolower($format) === 'xlsx' ? 'xlsx' : 'csv';
        $path = public_path("templates/{$baseName}.{$ext}");
        abort_if(! file_exists($path), 404, 'File template tidak ditemukan.');

        $mime = $ext === 'xlsx'
            ? 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet'
            : 'text/csv';

        return response(file_get_contents($path) ?: '', 200, [
            'Content-Type' => $mime,
            'Content-Disposition' => 'attachment; filename="'.$baseName.'.'.$ext.'"',
        ]);
    }
}
