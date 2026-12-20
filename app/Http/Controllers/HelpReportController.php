<?php

namespace App\Http\Controllers;

use App\Models\LaporanBimbingan;
use App\Models\LaporanBimbinganPesan;
use App\Models\NotifikasiSistem;
use App\Models\PerwalianMahasiswa;
use App\Models\Skripsi;
use App\Models\SkripsiDokumen;
use App\Models\User;
use Illuminate\Contracts\View\View;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

class HelpReportController extends Controller
{
    /**
     * Tampilkan halaman pusat bantuan (Help) dan riwayat chat laporan untuk Mahasiswa/Dosen.
     */
    public function index(Request $request): View
    {
        $user = $request->user();
        $portalRole = $this->resolvePortalRole($request);
        $targetRole = $portalRole === 'mahasiswa' ? 'dosen' : 'mahasiswa';

        try {
            $laporans = LaporanBimbingan::with([
                'terlapor:id,name,nomor_induk,role',
                'ditanganiOleh:id,name,role',
                'pesans.user:id,name,role',
            ])
                ->where('pelapor_id', $user->id)
                ->where('peran_pelapor', $portalRole)
                ->orderByDesc('last_message_at')
                ->latest()
                ->get();

            $targets = User::query()
                ->select(['id', 'name', 'nomor_induk', 'email'])
                ->where('role', $targetRole)
                ->orderBy('name')
                ->get();
        } catch (\Throwable) {
            $laporans = collect();
            $targets = collect();
        }

        $selectedId = (int) $request->query('laporan', 0);
        $activeLaporan = $selectedId > 0
            ? $laporans->firstWhere('id', $selectedId)
            : $laporans->first();

        return view('help.index', [
            'portalRole' => $portalRole,
            'layout' => $portalRole === 'dosen' ? 'layouts.dosen' : 'layouts.mahasiswa',
            'routePrefix' => $portalRole === 'dosen' ? 'dosen.help' : 'mahasiswa.help',
            'laporans' => $laporans,
            'activeLaporan' => $activeLaporan,
            'targets' => $targets,
            'quickRecommendations' => LaporanBimbingan::quickRecommendationsForRole($portalRole),
        ]);
    }

    /**
     * Simpan laporan kendala baru dari tombol Help Mahasiswa/Dosen dan kirim pesan chat pertama.
     */
    public function store(Request $request): RedirectResponse|JsonResponse
    {
        $user = $request->user();
        $portalRole = $this->resolvePortalRole($request);
        $targetRole = $portalRole === 'mahasiswa' ? 'dosen' : 'mahasiswa';
        $routePrefix = $portalRole === 'dosen' ? 'dosen.help' : 'mahasiswa.help';

        $validated = $request->validate([
            'terlapor_id' => [
                'nullable',
                'integer',
                Rule::exists('users', 'id')->where(fn ($q) => $q->where('role', $targetRole)),
            ],
            'judul' => ['nullable', 'string', 'max:160'],
            'pesan' => ['required', 'string', 'max:2000'],
            'is_quick_template' => ['nullable', 'boolean'],
        ], [
            'terlapor_id.exists' => $portalRole === 'mahasiswa'
                ? 'Dosen pembimbing yang dipilih tidak valid.'
                : 'Mahasiswa yang dipilih tidak valid.',
            'pesan.required' => 'Pesan laporan kendala wajib diisi.',
            'pesan.max' => 'Pesan laporan maksimal :max karakter.',
        ]);

        $judul = ! empty($validated['judul'])
            ? trim($validated['judul'])
            : Str::limit(trim($validated['pesan']), 90);

        $laporan = DB::transaction(function () use ($user, $portalRole, $validated, $judul): LaporanBimbingan {
            $laporan = LaporanBimbingan::create([
                'pelapor_id' => $user->id,
                'peran_pelapor' => $portalRole,
                'terlapor_id' => ! empty($validated['terlapor_id']) ? (int) $validated['terlapor_id'] : null,
                'kategori' => $portalRole === 'mahasiswa' ? 'dosen_sulit_dihubungi' : 'mahasiswa_bermasalah',
                'judul' => $judul,
                'status' => 'Menunggu',
                'last_message_at' => now(),
            ]);

            LaporanBimbinganPesan::create([
                'laporan_bimbingan_id' => $laporan->id,
                'user_id' => $user->id,
                'peran_pengirim' => $portalRole,
                'pesan' => trim($validated['pesan']),
                'is_quick_template' => (bool) ($validated['is_quick_template'] ?? false),
            ]);

            return $laporan->load([
                'terlapor:id,name,nomor_induk,role',
                'ditanganiOleh:id,name,role',
                'pesans.user:id,name,role',
            ]);
        });

        User::whereIn('role', ['admin', 'super_admin'])
            ->pluck('id')
            ->each(function (int $adminId) use ($laporan, $user): void {
                NotifikasiSistem::notifyUser(
                    $adminId,
                    'Laporan Kendala Baru (Laporkan)',
                    $user->name.': '.$laporan->judul,
                    'laporan_bimbingan',
                    route('admin.laporan-bimbingan.index', ['laporan' => $laporan->id])
                );
            });

        if ($request->expectsJson()) {
            return response()->json([
                'message' => 'Laporan kendala berhasil dikirim ke Admin dan Kepala Prodi (Super Admin).',
                'laporan' => $laporan,
            ], 201);
        }

        return redirect()
            ->route($routePrefix.'.index', ['laporan' => $laporan->id])
            ->with('success', 'Laporan kendala Anda telah dikirim ke Admin dan Kepala Prodi (Super Admin).');
    }

    /**
     * Tambahkan pesan lanjutan ke thread chat laporan Help milik pengguna.
     */
    public function storePesan(Request $request, LaporanBimbingan $laporan): RedirectResponse|JsonResponse
    {
        $user = $request->user();
        abort_if(
            (int) $laporan->pelapor_id !== (int) $user->id && ! $user->hasGlobalMonitoringAccess(),
            403,
            'Anda tidak berwenang mengirim pesan pada laporan ini.'
        );

        $validated = $request->validate([
            'pesan' => ['required', 'string', 'max:2000'],
            'is_quick_template' => ['nullable', 'boolean'],
        ], [
            'pesan.required' => 'Isi pesan chat tidak boleh kosong.',
        ]);

        $pesan = DB::transaction(function () use ($laporan, $user, $validated): LaporanBimbinganPesan {
            $pesan = LaporanBimbinganPesan::create([
                'laporan_bimbingan_id' => $laporan->id,
                'user_id' => $user->id,
                'peran_pengirim' => $laporan->peran_pelapor,
                'pesan' => trim($validated['pesan']),
                'is_quick_template' => (bool) ($validated['is_quick_template'] ?? false),
            ]);

            $updates = ['last_message_at' => now()];
            if ($laporan->status === 'Selesai') {
                $updates['status'] = 'Diproses';
            }
            $laporan->update($updates);

            return $pesan->load('user:id,name,role');
        });

        if ($request->expectsJson()) {
            return response()->json([
                'message' => 'Pesan chat berhasil dikirim.',
                'pesan' => $pesan,
                'laporan_status' => $laporan->fresh()->status,
            ], 201);
        }

        return back()->with('success', 'Pesan chat lanjutan berhasil dikirim.');
    }

    /**
     * Kembalikan daftar target Dosen/Mahasiswa secara lazy-load (JSON) untuk modal Help.
     */
    public function targets(Request $request): JsonResponse
    {
        $portalRole = $this->resolvePortalRole($request);
        $targetRole = $portalRole === 'mahasiswa' ? 'dosen' : 'mahasiswa';

        $targets = User::query()
            ->select(['id', 'name', 'nomor_induk'])
            ->where('role', $targetRole)
            ->orderBy('name')
            ->get();

        return response()->json(['targets' => $targets]);
    }

    /**
     * Ambil daftar target pihak terkait milik pelapor (agar tidak membocorkan daftar pengguna lain di DOM beranda).
     *
     * @return Collection<int, User>
     */
    public static function resolveAssignedTargets(User $user, string $portalRole): Collection
    {
        try {
            if ($portalRole === 'mahasiswa') {
                $ids = collect([$user->dosen_wali_id])
                    ->merge(PerwalianMahasiswa::where('mahasiswa_id', $user->id)->pluck('dosen_wali_id'))
                    ->merge(SkripsiDokumen::where('mahasiswa_id', $user->id)->pluck('dosen_pembimbing_id'));

                $skripsi = Skripsi::where('mahasiswa_id', $user->id)->first(['pembimbing_1_id', 'pembimbing_2_id']);
                if ($skripsi) {
                    $ids->push($skripsi->pembimbing_1_id, $skripsi->pembimbing_2_id);
                }

                $targetRole = 'dosen';
            } else {
                $ids = User::where('dosen_wali_id', $user->id)->pluck('id')
                    ->merge(PerwalianMahasiswa::where('dosen_wali_id', $user->id)->pluck('mahasiswa_id'))
                    ->merge(SkripsiDokumen::where('dosen_pembimbing_id', $user->id)->pluck('mahasiswa_id'))
                    ->merge(
                        Skripsi::where('pembimbing_1_id', $user->id)
                            ->orWhere('pembimbing_2_id', $user->id)
                            ->pluck('mahasiswa_id')
                    );

                $targetRole = 'mahasiswa';
            }

            $uniqueIds = $ids->filter()->map(fn ($id) => (int) $id)->unique()->values();
            if ($uniqueIds->isEmpty()) {
                return collect();
            }

            return User::query()
                ->select(['id', 'name', 'nomor_induk', 'email'])
                ->where('role', $targetRole)
                ->whereIn('id', $uniqueIds)
                ->orderBy('name')
                ->get();
        } catch (\Throwable) {
            return collect();
        }
    }

    private function resolvePortalRole(Request $request): string
    {
        return $request->routeIs('dosen.*') ? 'dosen' : 'mahasiswa';
    }
}
