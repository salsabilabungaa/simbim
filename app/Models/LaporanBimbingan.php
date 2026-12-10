<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Fillable([
    'pelapor_id',
    'peran_pelapor',
    'terlapor_id',
    'kategori',
    'judul',
    'status',
    'ditangani_oleh_id',
    'last_message_at',
])]
class LaporanBimbingan extends Model
{
    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'last_message_at' => 'datetime',
        ];
    }

    public function pelapor(): BelongsTo
    {
        return $this->belongsTo(User::class, 'pelapor_id');
    }

    public function terlapor(): BelongsTo
    {
        return $this->belongsTo(User::class, 'terlapor_id');
    }

    public function ditanganiOleh(): BelongsTo
    {
        return $this->belongsTo(User::class, 'ditangani_oleh_id');
    }

    public function pesans(): HasMany
    {
        return $this->hasMany(LaporanBimbinganPesan::class, 'laporan_bimbingan_id')
            ->orderBy('created_at')
            ->orderBy('id');
    }

    public function getKategoriLabelAttribute(): string
    {
        return match ($this->kategori) {
            'dosen_sulit_dihubungi' => 'Dosen Pembimbing Sulit Dihubungi',
            'mahasiswa_bermasalah' => 'Mahasiswa Bermasalah Bimbingan',
            default => 'Kendala Bimbingan',
        };
    }

    public function getStatusBadgeAttribute(): string
    {
        return match ($this->status) {
            'Selesai' => 'success',
            'Diproses' => 'info',
            default => 'warning',
        };
    }

    /**
     * Daftar pesan rekomendasi cepat sesuai peran pengguna pada fitur Help.
     *
     * @return array<int, string>
     */
    public static function quickRecommendationsForRole(string $role): array
    {
        return match ($role) {
            'mahasiswa' => [
                'Dosen pembimbing sulit dihubungi dan belum merespons pesan lebih dari 7 hari.',
                'Sudah menghubungi via chat/email berkali-kali namun belum mendapatkan jadwal bimbingan.',
                'Review draf bab skripsi saya tertahan cukup lama dan membutuhkan tindak lanjut jadwal.',
                'Membutuhkan bantuan mediasi prodi karena batas waktu pengajuan seminar/sidang semakin dekat.',
            ],
            'dosen' => [
                'Mahasiswa tidak hadir atau membatalkan jadwal bimbingan secara mendadak tanpa konfirmasi.',
                'Mahasiswa belum mengumpulkan progres/revisi draf skripsi melebihi batas waktu bimbingan.',
                'Mahasiswa sulit dihubungi dan pasif dalam proses bimbingan akademik maupun skripsi.',
                'Mahasiswa mengalami kendala kesiapan/etika bimbingan yang memerlukan perhatian Admin & Kepala Prodi.',
            ],
            default => [
                'Laporan telah kami terima. Admin dan Kepala Prodi sedang menindaklanjuti dengan pihak terkait.',
                'Kami telah menyampaikan pengingat resmi serta menjadwalkan koordinasi tindak lanjut bimbingan.',
                'Silakan kabari kembali perkembangan komunikasi bimbingan Anda dalam 2 hari kerja ke depan.',
                'Kendala bimbingan telah diselesaikan dan tiket laporan ini kami tandai selesai.',
            ],
        };
    }
}
