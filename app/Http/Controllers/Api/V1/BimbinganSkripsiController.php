<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Resources\Api\V1\BimbinganSkripsiResource;
use App\Models\SkripsiDokumen;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

class BimbinganSkripsiController extends Controller
{
    /**
     * Daftar riwayat bimbingan skripsi (seluruh data dengan filter & pagination).
     */
    public function index(Request $request): AnonymousResourceCollection
    {
        $perPage = min(max($request->integer('per_page', 15), 1), 100);

        $query = SkripsiDokumen::query()
            ->with(['mahasiswa.skripsi.pembimbing1', 'mahasiswa.skripsi.pembimbing2', 'dosenPembimbing'])
            ->withCount(['semuaKomentars', 'diskusiPesans']);

        if ($prodi = trim((string) $request->query('program_studi', ''))) {
            $query->where('program_studi', $prodi);
        }

        if ($status = trim((string) $request->query('status_draf', ''))) {
            $query->where('status_draf', $status);
        }

        if ($bab = trim((string) $request->query('bab_aktif', ''))) {
            $query->where('bab_aktif', 'like', "%{$bab}%");
        }

        if ($tahun = $request->integer('tahun')) {
            $query->whereYear('updated_at', $tahun);
        }

        match (trim((string) $request->query('periode', ''))) {
            'mingguan' => $query->where('updated_at', '>=', now()->subWeek()),
            'bulanan' => $query->where('updated_at', '>=', now()->subMonth()),
            'tahunan' => $query->where('updated_at', '>=', now()->subYear()),
            default => null,
        };

        if ($nim = trim((string) $request->query('nim', ''))) {
            $query->whereHas('mahasiswa', function (Builder $sub) use ($nim): void {
                $sub->where('nomor_induk', $nim);
            });
        }

        if ($nip = trim((string) $request->query('nip', ''))) {
            $query->whereHas('dosenPembimbing', function (Builder $sub) use ($nip): void {
                $sub->where('nomor_induk', $nip);
            });
        }

        if ($search = trim((string) $request->query('search', ''))) {
            $query->where(function (Builder $q) use ($search): void {
                $q->where('judul_skripsi', 'like', "%{$search}%")
                    ->orWhere('bab_aktif', 'like', "%{$search}%")
                    ->orWhere('status_draf', 'like', "%{$search}%")
                    ->orWhere('catatan_akhir_dosen', 'like', "%{$search}%")
                    ->orWhereHas('mahasiswa', function (Builder $sub) use ($search): void {
                        $sub->where('name', 'like', "%{$search}%")
                            ->orWhere('nomor_induk', 'like', "%{$search}%");
                    })
                    ->orWhereHas('dosenPembimbing', function (Builder $sub) use ($search): void {
                        $sub->where('name', 'like', "%{$search}%")
                            ->orWhere('nomor_induk', 'like', "%{$search}%");
                    });
            });
        }

        $items = $query
            ->latest('updated_at')
            ->latest('id')
            ->paginate($perPage)
            ->withQueryString();

        return BimbinganSkripsiResource::collection($items);
    }

    /**
     * Detail riwayat bimbingan skripsi beserta komentar dan diskusi.
     */
    public function show(SkripsiDokumen $skripsiDokumen): BimbinganSkripsiResource
    {
        $skripsiDokumen->load([
            'mahasiswa.skripsi.pembimbing1',
            'mahasiswa.skripsi.pembimbing2',
            'dosenPembimbing',
            'semuaKomentars.user',
            'diskusiPesans.user',
        ]);
        $skripsiDokumen->loadCount(['semuaKomentars', 'diskusiPesans']);

        return new BimbinganSkripsiResource($skripsiDokumen);
    }
}
