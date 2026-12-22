<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable([
    'skripsi_dokumen_id',
    'mahasiswa_id',
    'dosen_pembimbing_id',
    'bab_topik',
    'detail_agenda',
    'nama_file',
    'file_path',
    'tanggal_bimbingan',
    'waktu_bimbingan',
    'tempat',
    'status',
    'catatan_dosen',
    'foto_dokumentasi',
])]
class SkripsiBimbinganSesi extends Model
{
    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'tanggal_bimbingan' => 'date',
        ];
    }

    public function skripsiDokumen(): BelongsTo
    {
        return $this->belongsTo(SkripsiDokumen::class, 'skripsi_dokumen_id');
    }

    public function mahasiswa(): BelongsTo
    {
        return $this->belongsTo(User::class, 'mahasiswa_id');
    }

    public function dosenPembimbing(): BelongsTo
    {
        return $this->belongsTo(User::class, 'dosen_pembimbing_id');
    }

    public static function badgeForStatus(string $status): string
    {
        return match ($status) {
            'Selesai' => 'success',
            'ACC' => 'primary',
            'Revisi' => 'danger',
            default => 'warning',
        };
    }

    public static function statusFromDraftStatus(string $statusDraf): string
    {
        return match ($statusDraf) {
            'Siap Sidang Skripsi' => 'Selesai',
            'Draf Sedang Direview', 'Bimbingan Terjadwal' => 'ACC',
            'Revisi Diperlukan' => 'Revisi',
            default => 'Proses',
        };
    }
}
