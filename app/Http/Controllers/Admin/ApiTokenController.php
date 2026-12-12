<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\ApiToken;
use App\Services\DewanSkripsiService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\View\View;

class ApiTokenController extends Controller
{
    public function __construct(
        protected DewanSkripsiService $dewanService
    ) {}

    public function index(): View
    {
        $tokens = ApiToken::query()
            ->with('creator')
            ->latest()
            ->get();

        $activeCount = $tokens->filter(fn (ApiToken $token): bool => $token->isUsable())->count();

        $endpoints = [
            [
                'label' => 'Riwayat Bimbingan Akademik',
                'method' => 'GET',
                'url' => route('api.v1.bimbingan-akademik.index'),
            ],
            [
                'label' => 'Riwayat Bimbingan Skripsi',
                'method' => 'GET',
                'url' => route('api.v1.bimbingan-skripsi.index'),
            ],
            [
                'label' => 'Dokumen Skripsi (Metadata & URL Unduh)',
                'method' => 'GET',
                'url' => route('api.v1.dokumen-skripsi.index'),
            ],
        ];

        return view('admin.api_tokens.index', [
            'tokens' => $tokens,
            'activeCount' => $activeCount,
            'endpoints' => $endpoints,
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:120'],
            'expires_at' => ['nullable', 'date', 'after:today'],
        ], [
            'name.required' => 'Nama aplikasi/integrasi wajib diisi.',
            'expires_at.after' => 'Tanggal kedaluwarsa harus lebih dari hari ini.',
        ]);

        $expiresAt = ! empty($validated['expires_at'])
            ? Carbon::parse($validated['expires_at'])->endOfDay()
            : null;

        $generated = ApiToken::generate(
            name: $validated['name'],
            createdBy: $request->user()?->id,
            expiresAt: $expiresAt,
        );

        return redirect()
            ->route('admin.api-keys.index')
            ->with('new_api_token', [
                'name' => $generated['apiToken']->name,
                'token' => $generated['plainTextToken'],
            ]);
    }

    public function revoke(ApiToken $apiToken): RedirectResponse
    {
        $apiToken->revoke();

        return redirect()
            ->route('admin.api-keys.index')
            ->with('success', "API Key \"{$apiToken->name}\" berhasil dicabut dan tidak dapat digunakan lagi.");
    }

    public function destroy(ApiToken $apiToken): RedirectResponse
    {
        $name = $apiToken->name;
        $apiToken->delete();

        return redirect()
            ->route('admin.api-keys.index')
            ->with('success', "API Key \"{$name}\" berhasil dihapus.");
    }

    /**
     * Trigger sinkronisasi data riwayat bimbingan & dokumen skripsi menuju sistem akreditasi eksternal.
     */
    public function syncAkreditasi(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'periode' => ['nullable', 'in:semua,mingguan,bulanan,tahunan'],
        ]);

        $periode = (string) ($validated['periode'] ?? 'semua');
        $summary = $this->dewanService->buildAccreditationApiSyncSummary($periode);

        return redirect()
            ->route('admin.api-keys.index')
            ->with('api_sync_summary', $summary)
            ->with(
                'success',
                "Sinkronisasi API Akreditasi (periode: {$periode}) berhasil disiapkan: {$summary['total_riwayat_bimbingan']} log bimbingan & {$summary['total_dokumen_tersedia']} berkas terverifikasi."
            );
    }
}
