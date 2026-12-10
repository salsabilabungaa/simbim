<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable([
    'laporan_bimbingan_id',
    'user_id',
    'peran_pengirim',
    'pesan',
    'is_quick_template',
])]
class LaporanBimbinganPesan extends Model
{
    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'is_quick_template' => 'boolean',
        ];
    }

    public function laporan(): BelongsTo
    {
        return $this->belongsTo(LaporanBimbingan::class, 'laporan_bimbingan_id');
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    public function getPeranLabelAttribute(): string
    {
        return match ($this->peran_pengirim) {
            'super_admin' => 'Kepala Prodi (Super Admin)',
            'admin' => 'Administrator',
            'dosen' => 'Dosen',
            'mahasiswa' => 'Mahasiswa',
            default => ucfirst(str_replace('_', ' ', $this->peran_pengirim)),
        };
    }
}
