<?php

namespace App\Http\Resources\Api\V1;

use App\Models\KonsultasiAkademik;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * @mixin KonsultasiAkademik
 */
class BimbinganAkademikResource extends JsonResource
{
    /**
     * Transform the resource into an array.
     *
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'tahun_akademik' => $this->tahun_akademik,
            'program_studi' => $this->program_studi,
            'tanggal_konsultasi' => $this->tanggal_konsultasi?->toDateString(),
            'waktu_konsultasi' => $this->waktu_konsultasi,
            'metode' => $this->metode,
            'topik' => $this->topik,
            'catatan_mahasiswa' => $this->catatan_mahasiswa,
            'catatan_dosen_wali' => $this->catatan_dosen_wali,
            'status_sesi' => $this->status_sesi,
            'lampiran_krs' => $this->lampiran_krs,
            'mahasiswa' => $this->whenLoaded('mahasiswa', fn (): array => [
                'id' => $this->mahasiswa->id,
                'name' => $this->mahasiswa->name,
                'nim' => $this->mahasiswa->nim,
                'email' => $this->mahasiswa->email,
                'program_studi' => $this->mahasiswa->program_studi,
            ]),
            'dosen_wali' => $this->whenLoaded('dosenWali', fn (): array => [
                'id' => $this->dosenWali->id,
                'name' => $this->dosenWali->name,
                'nip' => $this->dosenWali->nip,
                'email' => $this->dosenWali->email,
            ]),
            'perwalian' => $this->whenLoaded('perwalianMahasiswa', fn (): ?array => $this->perwalianMahasiswa ? [
                'id' => $this->perwalianMahasiswa->id,
                'angkatan' => $this->perwalianMahasiswa->angkatan,
                'semester_berjalan' => $this->perwalianMahasiswa->semester_berjalan,
                'ipk' => $this->perwalianMahasiswa->ipk !== null ? (float) $this->perwalianMahasiswa->ipk : null,
                'sks_diambil' => $this->perwalianMahasiswa->sks_diambil,
                'status_perwalian' => $this->perwalianMahasiswa->status_perwalian,
                'status_krs' => $this->perwalianMahasiswa->status_krs,
                'tanggal_persetujuan_krs' => $this->perwalianMahasiswa->tanggal_persetujuan_krs?->toDateString(),
            ] : null),
            'created_at' => $this->created_at?->toIso8601String(),
            'updated_at' => $this->updated_at?->toIso8601String(),
        ];
    }
}
