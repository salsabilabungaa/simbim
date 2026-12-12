<?php

namespace App\Providers;

use App\Http\Controllers\HelpReportController;
use App\Models\LaporanBimbingan;
use App\Models\NotifikasiSistem;
use Illuminate\Pagination\Paginator;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\View;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        //
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        Paginator::useBootstrapFive();

        View::composer(['layouts.mahasiswa', 'layouts.dosen'], function ($view): void {
            $user = Auth::user();
            if (! $user) {
                return;
            }

            $portalRole = $view->getName() === 'layouts.dosen' ? 'dosen' : 'mahasiswa';

            try {
                $laporans = LaporanBimbingan::with([
                    'terlapor:id,name,nomor_induk',
                    'ditanganiOleh:id,name,role',
                    'pesans.user:id,name,role',
                ])
                    ->where('pelapor_id', $user->id)
                    ->where('peran_pelapor', $portalRole)
                    ->orderByDesc('last_message_at')
                    ->latest()
                    ->take(10)
                    ->get();

                $targets = HelpReportController::resolveAssignedTargets($user, $portalRole);
            } catch (\Throwable) {
                $laporans = collect();
                $targets = collect();
            }

            $view->with('helpWidgetData', [
                'portalRole' => $portalRole,
                'routePrefix' => $portalRole === 'dosen' ? 'dosen.help' : 'mahasiswa.help',
                'laporans' => $laporans,
                'targets' => $targets,
                'quickRecommendations' => LaporanBimbingan::quickRecommendationsForRole($portalRole),
            ]);
        });

        View::composer(['mahasiswa.partials.header', 'dosen.partials.header'], function ($view): void {
            $user = Auth::user();
            if (! $user) {
                return;
            }

            try {
                $dbNotifs = NotifikasiSistem::where('user_id', $user->id)
                    ->latest()
                    ->take(6)
                    ->get()
                    ->map(fn (NotifikasiSistem $n): array => [
                        'judul' => $n->judul,
                        'deskripsi' => $n->pesan,
                        'waktu' => $n->created_at?->diffForHumans() ?? 'Baru saja',
                    ])
                    ->all();
            } catch (\Throwable) {
                $dbNotifs = [];
            }

            $existing = $view->getData()['notifikasi'] ?? [];
            $view->with('notifikasi', array_merge($dbNotifs, is_array($existing) ? $existing : []));
        });

        View::composer(['admin.partials.aside', 'super_admin.partials.aside'], function ($view): void {
            try {
                $openHelpReportCount = LaporanBimbingan::whereIn('status', ['Menunggu', 'Diproses'])->count();
            } catch (\Throwable) {
                $openHelpReportCount = 0;
            }

            $view->with('openHelpReportCount', $openHelpReportCount);
        });
    }
}
