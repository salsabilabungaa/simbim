<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Resources\Api\V1\DokumenSkripsiResource;
use App\Models\SkripsiDokumen;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\Response;

class DokumenSkripsiController extends Controller
{
    /**
     * Daftar dokumen skripsi beserta metadata file & URL unduh/pratinjau.
     */
    public function index(Request $request): AnonymousResourceCollection
    {
        $perPage = min(max($request->integer('per_page', 15), 1), 100);

        $query = SkripsiDokumen::query()
            ->with(['mahasiswa.skripsi', 'dosenPembimbing']);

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
                    ->orWhere('nama_file', 'like', "%{$search}%")
                    ->orWhere('bab_aktif', 'like', "%{$search}%")
                    ->orWhere('status_draf', 'like', "%{$search}%")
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

        return DokumenSkripsiResource::collection($items);
    }

    /**
     * Detail satu dokumen skripsi.
     */
    public function show(SkripsiDokumen $skripsiDokumen): DokumenSkripsiResource
    {
        $skripsiDokumen->load(['mahasiswa', 'dosenPembimbing']);

        return new DokumenSkripsiResource($skripsiDokumen);
    }

    /**
     * Unduh file dokumen skripsi asli dari storage.
     */
    public function download(SkripsiDokumen $skripsiDokumen): Response
    {
        $disk = Storage::disk('local');

        if (empty($skripsiDokumen->file_path) || ! $disk->exists($skripsiDokumen->file_path)) {
            return response()->json([
                'message' => 'File dokumen skripsi tidak ditemukan.',
            ], Response::HTTP_NOT_FOUND);
        }

        $filename = $skripsiDokumen->nama_file ?: basename($skripsiDokumen->file_path);

        return $disk->download($skripsiDokumen->file_path, $filename);
    }

    /**
     * Pratinjau file dokumen skripsi (inline).
     */
    public function preview(SkripsiDokumen $skripsiDokumen): Response
    {
        $disk = Storage::disk('local');

        if (empty($skripsiDokumen->file_path) || ! $disk->exists($skripsiDokumen->file_path)) {
            return response()->json([
                'message' => 'File dokumen skripsi tidak ditemukan.',
            ], Response::HTTP_NOT_FOUND);
        }

        $mime = $disk->mimeType($skripsiDokumen->file_path) ?: 'application/pdf';
        $filename = str_replace('"', '', $skripsiDokumen->nama_file ?: basename($skripsiDokumen->file_path));

        return response()->file($disk->path($skripsiDokumen->file_path), [
            'Content-Type' => $mime,
            'Content-Disposition' => 'inline; filename="'.$filename.'"',
        ]);
    }
}
