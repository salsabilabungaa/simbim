<?php

namespace App\Http\Resources\Api\V1;

use App\Models\SkripsiDokumen;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;
use Illuminate\Support\Facades\Storage;

/**
 * @mixin SkripsiDokumen
 */
class DokumenSkripsiResource extends JsonResource
{
    /**
     * Transform the resource into an array.
     *
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        $disk = Storage::disk('local');
        $fileExists = ! empty($this->file_path) && $disk->exists($this->file_path);

        return [
            'id' => $this->id,
            'program_studi' => $this->program_studi,
            'judul_skripsi' => $this->judul_skripsi,
            'bab_aktif' => $this->bab_aktif,
            'nama_file' => $this->nama_file,
            'versi' => $this->versi,
            'format' => strtolower(pathinfo((string) $this->nama_file, PATHINFO_EXTENSION)) ?: null,
            'progres_persen' => $this->progres_persen,
            'status_draf' => $this->status_draf,
            'peran_dosen' => $this->peran_dosen,
            'catatan_akhir_dosen' => $this->catatan_akhir_dosen,
            'file_tersedia' => $fileExists,
            'ukuran_bytes' => $fileExists ? $disk->size($this->file_path) : null,
            'download_url' => route('api.v1.dokumen-skripsi.download', $this->resource),
            'preview_url' => route('api.v1.dokumen-skripsi.preview', $this->resource),
            'konten_naskah' => $this->when(
                $request->routeIs('api.v1.dokumen-skripsi.show'),
                $this->konten_naskah,
            ),
            'mahasiswa' => $this->whenLoaded('mahasiswa', fn (): array => [
                'id' => $this->mahasiswa->id,
                'name' => $this->mahasiswa->name,
                'nim' => $this->mahasiswa->nim,
                'email' => $this->mahasiswa->email,
                'program_studi' => $this->mahasiswa->program_studi,
            ]),
            'dosen_pembimbing' => $this->whenLoaded('dosenPembimbing', fn (): ?array => $this->dosenPembimbing ? [
                'id' => $this->dosenPembimbing->id,
                'name' => $this->dosenPembimbing->name,
                'nip' => $this->dosenPembimbing->nip,
                'email' => $this->dosenPembimbing->email,
            ] : null),
            'created_at' => $this->created_at?->toIso8601String(),
            'updated_at' => $this->updated_at?->toIso8601String(),
        ];
    }
}
