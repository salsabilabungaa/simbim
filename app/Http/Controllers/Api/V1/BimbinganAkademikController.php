<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Resources\Api\V1\BimbinganAkademikResource;
use App\Models\KonsultasiAkademik;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

class BimbinganAkademikController extends Controller
{
    /**
     * Daftar riwayat bimbingan akademik (seluruh data dengan filter & pagination).
     */
    public function index(Request $request): AnonymousResourceCollection
    {
        $perPage = min(max($request->integer('per_page', 15), 1), 100);

        $query = KonsultasiAkademik::query()
            ->with(['mahasiswa', 'dosenWali', 'perwalianMahasiswa'])
            ->filterByGkmCriteria([
                'tahun_akademik' => $request->query('tahun_akademik'),
                'prodi' => $request->query('program_studi'),
                'angkatan' => $request->query('angkatan'),
                'status_sesi' => $request->query('status_sesi'),
                'tanggal_dari' => $request->query('tanggal_dari'),
                'tanggal_sampai' => $request->query('tanggal_sampai'),
                'search' => $request->query('search'),
            ]);

        if ($nim = trim((string) $request->query('nim', ''))) {
            $query->whereHas('mahasiswa', function (Builder $sub) use ($nim): void {
                $sub->where('nomor_induk', $nim);
            });
        }

        if ($nip = trim((string) $request->query('nip', ''))) {
            $query->whereHas('dosenWali', function (Builder $sub) use ($nip): void {
                $sub->where('nomor_induk', $nip);
            });
        }

        $items = $query
            ->orderByDesc('tanggal_konsultasi')
            ->orderByDesc('id')
            ->paginate($perPage)
            ->withQueryString();

        return BimbinganAkademikResource::collection($items);
    }

    /**
     * Detail satu sesi bimbingan akademik.
     */
    public function show(KonsultasiAkademik $konsultasiAkademik): BimbinganAkademikResource
    {
        $konsultasiAkademik->load(['mahasiswa', 'dosenWali', 'perwalianMahasiswa']);

        return new BimbinganAkademikResource($konsultasiAkademik);
    }
}
