<?php

namespace App\Models;

// use Illuminate\Contracts\Auth\MustVerifyEmail;
use Database\Factories\UserFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Illuminate\Support\Facades\Storage;

#[Fillable(['name', 'email', 'password', 'role', 'nomor_induk', 'nim', 'nip', 'program_studi', 'bidang_kepakaran', 'angkatan', 'foto_profil', 'dosen_wali_id'])]
#[Hidden(['password', 'remember_token'])]
class User extends Authenticatable
{
    /** @use HasFactory<UserFactory> */
    use HasFactory, Notifiable;

    /**
     * Bootstrap the model and its traits.
     */
    protected static function booted(): void
    {
        static::saving(function (User $user) {
            $attributes = $user->getAttributes();

            if (! empty($attributes['nim'])) {
                $user->nomor_induk = $attributes['nim'];
            } elseif (! empty($attributes['nip'])) {
                $user->nomor_induk = $attributes['nip'];
            }

            // nim & nip adalah atribut virtual di DB (disimpan ke kolom nomor_induk)
            $user->offsetUnset('nim');
            $user->offsetUnset('nip');
        });
    }

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
        ];
    }

    public function isMahasiswa(): bool
    {
        return $this->role === 'mahasiswa';
    }

    public function isDosen(): bool
    {
        return $this->role === 'dosen';
    }

    public function isAdmin(): bool
    {
        return $this->role === 'admin';
    }

    public function isSuperAdmin(): bool
    {
        return $this->role === 'super_admin';
    }

    public function hasGlobalMonitoringAccess(): bool
    {
        return in_array($this->role, ['admin', 'super_admin'], true);
    }

    public function isDewanSkripsi(): bool
    {
        return $this->role === 'dewan_skripsi';
    }

    public function isGkm(): bool
    {
        return $this->role === 'gkm';
    }

    public function dosenWali(): BelongsTo
    {
        return $this->belongsTo(User::class, 'dosen_wali_id');
    }

    public function mahasiswaBimbinganAkademik(): HasMany
    {
        return $this->hasMany(User::class, 'dosen_wali_id');
    }

    public function perwalianMahasiswas(): HasMany
    {
        return $this->hasMany(PerwalianMahasiswa::class, 'mahasiswa_id');
    }

    public function perwalianBimbingan(): HasMany
    {
        return $this->hasMany(PerwalianMahasiswa::class, 'dosen_wali_id');
    }

    public function konsultasiSebagaiMahasiswa(): HasMany
    {
        return $this->hasMany(KonsultasiAkademik::class, 'mahasiswa_id');
    }

    public function konsultasiSebagaiDosenWali(): HasMany
    {
        return $this->hasMany(KonsultasiAkademik::class, 'dosen_wali_id');
    }

    public function skripsiDokumens(): HasMany
    {
        return $this->hasMany(SkripsiDokumen::class, 'mahasiswa_id');
    }

    public function bimbingans(): HasMany
    {
        return $this->hasMany(SkripsiDokumen::class, 'mahasiswa_id');
    }

    public function skripsiBimbingan(): HasMany
    {
        return $this->hasMany(SkripsiDokumen::class, 'dosen_pembimbing_id');
    }

    public function skripsi(): HasOne
    {
        return $this->hasOne(Skripsi::class, 'mahasiswa_id');
    }

    public function laporanBimbingans(): HasMany
    {
        return $this->hasMany(LaporanBimbingan::class, 'pelapor_id');
    }

    public function laporanTerlapor(): HasMany
    {
        return $this->hasMany(LaporanBimbingan::class, 'terlapor_id');
    }

    public function notifikasiSistems(): HasMany
    {
        return $this->hasMany(NotifikasiSistem::class, 'user_id')->latest();
    }

    public function getNimAttribute(): ?string
    {
        return $this->attributes['nim'] ?? $this->nomor_induk;
    }

    public function setNimAttribute(?string $value): void
    {
        if (! empty($value)) {
            $this->attributes['nomor_induk'] = $value;
        }
        unset($this->attributes['nim']);
    }

    public function getNipAttribute(): ?string
    {
        return $this->attributes['nip'] ?? $this->nomor_induk;
    }

    public function setNipAttribute(?string $value): void
    {
        if (! empty($value)) {
            $this->attributes['nomor_induk'] = $value;
        }
        unset($this->attributes['nip']);
    }

    public function getHasCustomAvatarAttribute(): bool
    {
        return ! empty($this->foto_profil)
            && (Storage::disk('public')->exists($this->foto_profil) || Storage::disk('local')->exists($this->foto_profil));
    }

    public function getAvatarUrlAttribute(): string
    {
        if ($this->has_custom_avatar) {
            return route('profile.avatar', [
                'user' => $this->id,
                'path' => ltrim((string) $this->foto_profil, '/'),
            ]);
        }

        return asset('assets/media/avatars/300-1.jpg');
    }

    public function getRoleLabelAttribute(): string
    {
        return match ($this->role) {
            'super_admin' => 'Super Admin (Kepala Prodi)',
            'admin' => 'Administrator',
            'mahasiswa' => 'Mahasiswa',
            'dosen' => 'Dosen',
            'dewan_skripsi' => 'Dewan Skripsi',
            'gkm' => 'GKM (Kendali Mutu)',
            default => ucfirst(str_replace('_', ' ', $this->role ?? 'Pengguna')),
        };
    }

    public function getRoleBadgeAttribute(): string
    {
        return match ($this->role) {
            'super_admin' => 'primary',
            'admin' => 'dark',
            'mahasiswa' => 'primary',
            'dosen' => 'success',
            'dewan_skripsi' => 'warning',
            'gkm' => 'info',
            default => 'secondary',
        };
    }
}
