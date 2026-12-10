<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Skripsi extends Model
{
    use HasFactory;

    public const int MINIMUM_BIMBINGAN_SESI = 12;

    public const int MINIMUM_PTESOL = 450;

    /**
     * The table associated with the model.
     *
     * @var string
     */
    protected $table = 'skripsis';

    /**
     * The attributes that are mass assignable.
     *
     * @var list<string>
     */
    protected $fillable = [
        'mahasiswa_id',
        'judul',
        'bidang_minat',
        'tahap',
        'tahun_akademik',
        'angkatan',
        'pembimbing_1_id',
        'pembimbing_1_nama',
        'pembimbing_2_id',
        'pembimbing_2_nama',
        'penguji_1_id',
        'penguji_1_nama',
        'penguji_2_id',
        'penguji_2_nama',
        'penguji_3_id',
        'penguji_3_nama',
        'status_kualifikasi',
        'portofolio_kualifikasi',
        'penguji_kualifikasi_ids',
        'jadwal_kualifikasi',
        'ruangan_kualifikasi',
        'metode_kualifikasi',
        'catatan_kualifikasi',
        'jalur_pembimbing',
        'usulan_pembimbing_1_id',
        'status_persetujuan_usulan',
        'nomor_sk_pembimbing',
        'tanggal_sk_pembimbing',
        'status_sempro',
        'file_proposal',
        'penguji_sempro_ids',
        'jadwal_sempro',
        'ruangan_sempro',
        'metode_sempro',
        'siap_input_sias',
        'catatan_sempro',
        'total_bimbingan',
        'acc_pembimbing',
        'catatan_pembimbing',
        'file_syarat_sidang',
        'skor_ptesol',
        'sertifikat_kompetensi',
        'sertifikat_kewirausahaan',
        'jalur_kelulusan',
        'bukti_publish_artikel',
        'wajib_revisi_pasca_sidang',
        'syarat_sidang_terverifikasi_admin',
        'status_pendaftaran_sidang',
        'catatan_validasi_sidang',
        'tanggal_validasi_sidang',
        'jenis_sidang',
        'jadwal_sidang',
        'ruangan_sidang',
        'metode_sidang',
        'status_sidang',
        'file_revisi_final',
        'catatan_revisi_final',
        'tanggal_unggah_revisi',
        'nilai_pembimbing_1',
        'nilai_pembimbing_2',
        'nilai_penguji_1',
        'nilai_penguji_2',
        'nilai_akhir',
        'nilai_huruf',
        'status_kelulusan',
        'tanggal_lulus',
        'no_surat_keterangan',
        'catatan_dewan',
    ];

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'portofolio_kualifikasi' => 'array',
            'penguji_kualifikasi_ids' => 'array',
            'penguji_sempro_ids' => 'array',
            'acc_pembimbing' => 'boolean',
            'siap_input_sias' => 'boolean',
            'wajib_revisi_pasca_sidang' => 'boolean',
            'syarat_sidang_terverifikasi_admin' => 'boolean',
            'jadwal_kualifikasi' => 'datetime',
            'jadwal_sempro' => 'datetime',
            'jadwal_sidang' => 'datetime',
            'tanggal_sk_pembimbing' => 'date',
            'tanggal_validasi_sidang' => 'datetime',
            'tanggal_unggah_revisi' => 'datetime',
            'tanggal_lulus' => 'date',
            'skor_ptesol' => 'integer',
            'nilai_pembimbing_1' => 'float',
            'nilai_pembimbing_2' => 'float',
            'nilai_penguji_1' => 'float',
            'nilai_penguji_2' => 'float',
            'nilai_akhir' => 'float',
        ];
    }

    public function mahasiswa(): BelongsTo
    {
        return $this->belongsTo(User::class, 'mahasiswa_id');
    }

    public function pembimbing1(): BelongsTo
    {
        return $this->belongsTo(User::class, 'pembimbing_1_id');
    }

    public function pembimbing2(): BelongsTo
    {
        return $this->belongsTo(User::class, 'pembimbing_2_id');
    }

    public function usulanPembimbing1(): BelongsTo
    {
        return $this->belongsTo(User::class, 'usulan_pembimbing_1_id');
    }

    public function penguji1(): BelongsTo
    {
        return $this->belongsTo(User::class, 'penguji_1_id');
    }

    public function penguji2(): BelongsTo
    {
        return $this->belongsTo(User::class, 'penguji_2_id');
    }

    public function penguji3(): BelongsTo
    {
        return $this->belongsTo(User::class, 'penguji_3_id');
    }

    public function getNamaPembimbing1Attribute(): string
    {
        return $this->pembimbing1?->name ?? $this->pembimbing_1_nama ?? 'Belum Ditentukan';
    }

    public function getNamaPembimbing2Attribute(): string
    {
        return $this->pembimbing2?->name ?? $this->pembimbing_2_nama ?? 'Belum Ditentukan';
    }

    public function getNamaPenguji1Attribute(): string
    {
        return $this->penguji1?->name ?? $this->penguji_1_nama ?? 'Belum Ditentukan';
    }

    public function getNamaPenguji2Attribute(): string
    {
        return $this->penguji2?->name ?? $this->penguji_2_nama ?? 'Belum Ditentukan';
    }

    public function getNamaPenguji3Attribute(): string
    {
        return $this->penguji3?->name ?? $this->penguji_3_nama ?? 'Belum Ditentukan';
    }

    /**
     * Hitung total sesi bimbingan aktual dari kolom skripsis dan dokumen bimbingan mahasiswa.
     */
    public function effectiveTotalBimbingan(): int
    {
        $dokMax = 0;
        if ($this->relationLoaded('mahasiswa') && $this->mahasiswa && $this->mahasiswa->relationLoaded('skripsiDokumens')) {
            $dokMax = (int) ($this->mahasiswa->skripsiDokumens->max('jumlah_sesi') ?? 0);
        }

        return max((int) $this->total_bimbingan, $dokMax);
    }

    public function isMemenuhiBimbinganMinimum(): bool
    {
        return $this->effectiveTotalBimbingan() >= self::MINIMUM_BIMBINGAN_SESI;
    }

    /**
     * Evaluasi kelengkapan 4 syarat daftar sidang mahasiswa.
     *
     * @return array{
     *     ptesol_valid: bool,
     *     kompetensi_valid: bool,
     *     kewirausahaan_valid: bool,
     *     jalur_valid: bool,
     *     semua_terpenuhi: bool,
     *     terpenuhi_count: int,
     *     wajib_revisi: bool
     * }
     */
    public function evaluasiEmpatSyaratSidang(): array
    {
        $ptesolValid = (int) ($this->skor_ptesol ?? 0) >= self::MINIMUM_PTESOL;
        $kompetensiValid = filled($this->sertifikat_kompetensi);
        $kewirausahaanValid = filled($this->sertifikat_kewirausahaan);
        $isArtikel = $this->jalur_kelulusan === 'artikel';
        $jalurValid = $isArtikel
            ? filled($this->bukti_publish_artikel)
            : (filled($this->file_syarat_sidang) || (bool) $this->acc_pembimbing);

        $count = ($ptesolValid ? 1 : 0)
            + ($kompetensiValid ? 1 : 0)
            + ($kewirausahaanValid ? 1 : 0)
            + ($jalurValid ? 1 : 0);

        return [
            'ptesol_valid' => $ptesolValid,
            'kompetensi_valid' => $kompetensiValid,
            'kewirausahaan_valid' => $kewirausahaanValid,
            'jalur_valid' => $jalurValid,
            'semua_terpenuhi' => $count === 4,
            'terpenuhi_count' => $count,
            'wajib_revisi' => $isArtikel ? false : (bool) $this->wajib_revisi_pasca_sidang,
        ];
    }

    /**
     * Estimasi persentase progres tahap skripsi untuk progress bar dashboard.
     */
    public function getProgresTahapPersenAttribute(): int
    {
        return match ($this->tahap) {
            'Lulus/Selesai' => 100,
            'Revisi Final' => 88,
            'Siap Sidang' => 75,
            'Proses Bimbingan Aktif' => min(70, max(40, (int) round(($this->effectiveTotalBimbingan() / self::MINIMUM_BIMBINGAN_SESI) * 70))),
            'Seminar Proposal', 'Penyusunan Proposal' => $this->status_sempro === 'Fix/Disetujui' ? 40 : 25,
            default => $this->status_kualifikasi === 'Lolos' ? 20 : 10,
        };
    }

    /**
     * Hitung nilai akhir dan konversi nilai huruf.
     *
     * @return array{nilai_akhir: ?float, nilai_huruf: ?string}
     */
    public function hitungNilaiDanHuruf(?float $p1, ?float $p2, ?float $u1, ?float $u2): array
    {
        $scores = array_filter([$p1, $p2, $u1, $u2], fn ($val) => ! is_null($val) && $val > 0);

        if (empty($scores)) {
            return ['nilai_akhir' => null, 'nilai_huruf' => null];
        }

        $avg = round(array_sum($scores) / count($scores), 2);

        $huruf = match (true) {
            $avg >= 87 => 'A',
            $avg >= 78 => 'AB',
            $avg >= 69 => 'B',
            $avg >= 60 => 'BC',
            $avg >= 51 => 'C',
            default => 'D',
        };

        return ['nilai_akhir' => $avg, 'nilai_huruf' => $huruf];
    }
}
