<?php

namespace App\Http\Resources\Api\V1;

use App\Models\SkripsiDiskusiPesan;
use App\Models\SkripsiDokumen;
use App\Models\SkripsiDokumenKomentar;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * @mixin SkripsiDokumen
 */
class BimbinganSkripsiResource extends JsonResource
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
            'program_studi' => $this->program_studi,
            'judul_skripsi' => $this->judul_skripsi,
            'bab_aktif' => $this->bab_aktif,
            'versi' => $this->versi,
            'progres_persen' => $this->progres_persen,
            'status_draf' => $this->status_draf,
            'peran_dosen' => $this->peran_dosen,
            'jumlah_sesi' => $this->jumlah_sesi,
            'catatan_akhir_dosen' => $this->catatan_akhir_dosen,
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
            'skripsi' => $this->when(
                $this->relationLoaded('mahasiswa') && $this->mahasiswa?->relationLoaded('skripsi'),
                fn (): ?array => $this->mahasiswa?->skripsi ? [
                    'id' => $this->mahasiswa->skripsi->id,
                    'judul' => $this->mahasiswa->skripsi->judul,
                    'bidang_minat' => $this->mahasiswa->skripsi->bidang_minat,
                    'tahap' => $this->mahasiswa->skripsi->tahap,
                    'pembimbing_1_nama' => $this->mahasiswa->skripsi->nama_pembimbing_1,
                    'pembimbing_2_nama' => $this->mahasiswa->skripsi->nama_pembimbing_2,
                    'total_bimbingan' => $this->mahasiswa->skripsi->total_bimbingan,
                    'acc_pembimbing' => $this->mahasiswa->skripsi->acc_pembimbing,
                    'status_sidang' => $this->mahasiswa->skripsi->status_sidang,
                    'nilai_akhir' => $this->mahasiswa->skripsi->nilai_akhir,
                    'nilai_huruf' => $this->mahasiswa->skripsi->nilai_huruf,
                    'status_kelulusan' => $this->mahasiswa->skripsi->status_kelulusan,
                    'tanggal_lulus' => $this->mahasiswa->skripsi->tanggal_lulus?->toDateString(),
                ] : null,
            ),
            'komentar_count' => $this->whenCounted('semuaKomentars'),
            'diskusi_count' => $this->whenCounted('diskusiPesans'),
            'komentar' => $this->whenLoaded('semuaKomentars', fn (): array => $this->semuaKomentars->map(
                fn (SkripsiDokumenKomentar $komentar): array => [
                    'id' => $komentar->id,
                    'parent_id' => $komentar->parent_id,
                    'pengirim' => $komentar->user?->name,
                    'peran_pengirim' => $komentar->peran_pengirim,
                    'lokasi_dokumen' => $komentar->lokasi_dokumen,
                    'kutipan_teks' => $komentar->kutipan_teks,
                    'isi_komentar' => $komentar->isi_komentar,
                    'status' => $komentar->status,
                    'is_resolved' => $komentar->is_resolved,
                    'created_at' => $komentar->created_at?->toIso8601String(),
                ]
            )->all()),
            'diskusi' => $this->whenLoaded('diskusiPesans', fn (): array => $this->diskusiPesans->map(
                fn (SkripsiDiskusiPesan $pesan): array => [
                    'id' => $pesan->id,
                    'pengirim' => $pesan->user?->name,
                    'peran_pengirim' => $pesan->peran_pengirim,
                    'pesan' => $pesan->pesan,
                    'referensi_komentar_id' => $pesan->referensi_komentar_id,
                    'created_at' => $pesan->created_at?->toIso8601String(),
                ]
            )->all()),
            'created_at' => $this->created_at?->toIso8601String(),
            'updated_at' => $this->updated_at?->toIso8601String(),
        ];
    }
}
