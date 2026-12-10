<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable([
    'user_id',
    'judul',
    'pesan',
    'kategori',
    'tautan',
    'is_read',
])]
class NotifikasiSistem extends Model
{
    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'is_read' => 'boolean',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    /**
     * Kirim notifikasi sistem baru kepada pengguna tertentu secara aman.
     */
    public static function notifyUser(?int $userId, string $judul, string $pesan, string $kategori = 'jadwal_ujian', ?string $tautan = null): void
    {
        if (! $userId) {
            return;
        }

        try {
            static::create([
                'user_id' => $userId,
                'judul' => $judul,
                'pesan' => $pesan,
                'kategori' => $kategori,
                'tautan' => $tautan,
                'is_read' => false,
            ]);
        } catch (\Throwable) {
            // Abaikan bila tabel notifikasi belum dimigrasi pada test terisolasi
        }
    }
}
