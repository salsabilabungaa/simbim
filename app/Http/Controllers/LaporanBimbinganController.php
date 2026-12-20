<?php

namespace App\Http\Controllers;

use App\Models\LaporanBimbingan;
use App\Models\LaporanBimbinganPesan;
use App\Models\NotifikasiSistem;
use Illuminate\Contracts\View\View;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class LaporanBimbinganController extends Controller
{
    /**
     * Tampilkan kotak masuk laporan kendala Help dari Mahasiswa & Dosen untuk Admin & Super Admin.
     */
    public function index(Request $request): View
    {
        $peranFilter = (string) $request->query('peran', '');
        $statusFilter = (string) $request->query('status', '');
        $search = trim((string) $request->query('search', ''));

        try {
            $query = LaporanBimbingan::with([
                'pelapor:id,name,nomor_induk,email,role',
                'terlapor:id,name,nomor_induk,email,role',
                'ditanganiOleh:id,name,role',
                'pesans.user:id,name,role',
            ]);

            if (in_array($peranFilter, ['mahasiswa', 'dosen'], true)) {
                $query->where('peran_pelapor', $peranFilter);
            }

            if (in_array($statusFilter, ['Menunggu', 'Diproses', 'Selesai'], true)) {
                $query->where('status', $statusFilter);
            }

            if ($search !== '') {
                $query->where(function ($q) use ($search) {
                    $q->where('judul', 'like', "%{$search}%")
                        ->orWhereHas('pelapor', function ($sub) use ($search) {
                            $sub->where('name', 'like', "%{$search}%")
                                ->orWhere('nomor_induk', 'like', "%{$search}%");
                        })
                        ->orWhereHas('terlapor', function ($sub) use ($search) {
                            $sub->where('name', 'like', "%{$search}%")
                                ->orWhere('nomor_induk', 'like', "%{$search}%");
                        })
                        ->orWhereHas('pesans', function ($sub) use ($search) {
                            $sub->where('pesan', 'like', "%{$search}%");
                        });
                });
            }

            $laporans = $query->orderByDesc('last_message_at')->latest()->get();

            $stats = [
                'total' => LaporanBimbingan::count(),
                'mahasiswa' => LaporanBimbingan::where('peran_pelapor', 'mahasiswa')->count(),
                'dosen' => LaporanBimbingan::where('peran_pelapor', 'dosen')->count(),
                'menunggu' => LaporanBimbingan::where('status', 'Menunggu')->count(),
                'diproses' => LaporanBimbingan::where('status', 'Diproses')->count(),
                'selesai' => LaporanBimbingan::where('status', 'Selesai')->count(),
            ];
        } catch (\Throwable) {
            $laporans = collect();
            $stats = [
                'total' => 0,
                'mahasiswa' => 0,
                'dosen' => 0,
                'menunggu' => 0,
                'diproses' => 0,
                'selesai' => 0,
            ];
        }

        $selectedId = (int) $request->query('laporan', 0);
        $activeLaporan = $selectedId > 0
            ? $laporans->firstWhere('id', $selectedId)
            : $laporans->first();

        $isSuperAdminPortal = $request->routeIs('super-admin.*') || ($request->user()?->isSuperAdmin() ?? false);

        return view('laporan_bimbingan.index', [
            'layout' => $isSuperAdminPortal ? 'layouts.super_admin' : 'layouts.admin',
            'routePrefix' => $request->routeIs('super-admin.*') ? 'super-admin.laporan-bimbingan' : 'admin.laporan-bimbingan',
            'isSuperAdminPortal' => $isSuperAdminPortal,
            'laporans' => $laporans,
            'activeLaporan' => $activeLaporan,
            'stats' => $stats,
            'peranFilter' => $peranFilter,
            'statusFilter' => $statusFilter,
            'search' => $search,
            'quickReplies' => LaporanBimbingan::quickRecommendationsForRole('admin'),
        ]);
    }

    /**
     * Kirim balasan chat dari Admin atau Super Admin (Kepala Prodi) pada laporan kendala.
     */
    public function storePesan(Request $request, LaporanBimbingan $laporan): RedirectResponse|JsonResponse
    {
        $user = $request->user();
        abort_if(! $user || ! $user->hasGlobalMonitoringAccess(), 403);

        $validated = $request->validate([
            'pesan' => ['required', 'string', 'max:2000'],
            'status' => ['nullable', 'in:Menunggu,Diproses,Selesai'],
            'is_quick_template' => ['nullable', 'boolean'],
        ], [
            'pesan.required' => 'Isi pesan balasan tidak boleh kosong.',
        ]);

        $pesan = DB::transaction(function () use ($laporan, $user, $validated): LaporanBimbinganPesan {
            $pesan = LaporanBimbinganPesan::create([
                'laporan_bimbingan_id' => $laporan->id,
                'user_id' => $user->id,
                'peran_pengirim' => $user->role,
                'pesan' => trim($validated['pesan']),
                'is_quick_template' => (bool) ($validated['is_quick_template'] ?? false),
            ]);

            $nextStatus = $validated['status']
                ?? ($laporan->status === 'Menunggu' ? 'Diproses' : $laporan->status);

            $laporan->update([
                'status' => $nextStatus,
                'ditangani_oleh_id' => $user->id,
                'last_message_at' => now(),
            ]);

            return $pesan->load('user:id,name,role');
        });

        $pelaporRoute = $laporan->peran_pelapor === 'dosen' ? 'dosen.help.index' : 'mahasiswa.help.index';
        NotifikasiSistem::notifyUser(
            $laporan->pelapor_id,
            'Balasan Laporan Kendala Bimbingan',
            ($user->name ?: 'Admin / Kaprodi').' membalas laporan "'.$laporan->judul.'".',
            'laporan_bimbingan',
            route($pelaporRoute, ['laporan' => $laporan->id])
        );

        if ($request->expectsJson()) {
            return response()->json([
                'message' => 'Balasan berhasil dikirim ke pelapor.',
                'pesan' => $pesan,
                'status' => $laporan->fresh()->status,
            ], 201);
        }

        $routePrefix = $request->routeIs('super-admin.*') ? 'super-admin.laporan-bimbingan' : 'admin.laporan-bimbingan';

        return redirect()
            ->route($routePrefix.'.index', ['laporan' => $laporan->id])
            ->with('success', 'Balasan berhasil dikirim dan status laporan diperbarui.');
    }

    /**
     * Perbarui status penanganan laporan kendala secara langsung.
     */
    public function updateStatus(Request $request, LaporanBimbingan $laporan): RedirectResponse
    {
        $user = $request->user();
        abort_if(! $user || ! $user->hasGlobalMonitoringAccess(), 403);

        $validated = $request->validate([
            'status' => ['required', 'in:Menunggu,Diproses,Selesai'],
        ]);

        $laporan->update([
            'status' => $validated['status'],
            'ditangani_oleh_id' => $user->id,
        ]);

        return back()->with('success', "Status laporan diubah menjadi {$validated['status']}.");
    }
}
