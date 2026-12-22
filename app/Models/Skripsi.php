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
     * 15 Syarat Pendaftaran Ujian Sidang Skripsi/Artikel (Tabel Atas — BERKAS KE PRODI).
     *
     * @var array<string, string>
     */
    public const array SYARAT_SIDANG_PRODI_15 = [
        'skripsi_3_rangkap' => 'Skripsi 3 rangkap (untuk penguji)',
        'artikel_diunggah' => 'Artikel yang sudah diunggah',
        'artikel_loa_ss' => 'Artikel (LOA)/SS File',
        'transkrip_sementara' => 'Transkrip Nilai Sementara (belum ditandatangani) (copyan saja)',
        'bukti_ukt' => 'Bukti Pembayaran UKT/SPP semester berjalan',
        'sertifikat_toefl' => 'Sertifikat TOEFL',
        'sertifikat_kompetensi' => 'Sertifikat Kompetensi (copy warna)',
        'sertifikat_kewirausahaan' => 'Sertifikat Kewirausahaan (copy warna)',
        'turnitin_bebas_plagiat' => 'Surat keterangan hasil Turnitin / Bebas Plagiat (hasilnya saja berapa persen)',
        'pengajuan_sias' => 'Sudah mengajukan Ujian sidang pada SIAS (https://sias.upi.edu)',
        'fc_ktp_kk' => 'Fotokopi KTP / Kartu Keluarga',
        'fc_ijazah_slta' => 'Fotokopi Ijazah SLTA yang sudah dilegalisasi (stempel/cap warna)',
        'kartu_bimbingan_asli' => 'Kartu Bimbingan (asli) (hanya untuk yg skripsi)',
        'bebas_pinjam_perpus' => 'Membuat Surat Keterangan Bebas Pinjaman Perpustakaan',
        'map_biola_cokelat' => 'Semua berkas di dalam map Biola warna cokelat (1 rangkap)',
    ];

    /**
     * 5 Berkas yang diserahkan setelah ujian sidang (Tabel Bawah — AKADEMIK).
     *
     * @var array<string, string>
     */
    public const array BERKAS_PASCA_SIDANG_5 = [
        'form_ijazah_skpi' => 'Form Pembuatan Ijazah dan SKPI (SIAS)',
        'sk_unggah_mandiri' => 'Surat Keterangan Unggah Mandiri (Perpustakaan)',
        'cover_pengesahan' => 'Cover Skripsi dan Lembar Pengesahan',
        'sk_revisi' => 'Surat Keterangan Revisi',
        'map_biola_merah' => 'Semua berkas di dalam map Biola warna Merah (1 rangkap)',
    ];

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
        'kualifikasi_ptesol_file',
        'kualifikasi_kewirausahaan_file',
        'kualifikasi_kompetensi_file',
        'jalur_tugas_akhir',
        'status_berkas_kualifikasi',
        'catatan_berkas_kualifikasi',
        'portofolio_kualifikasi',
        'penguji_kualifikasi_ids',
        'jadwal_kualifikasi',
        'ruangan_kualifikasi',
        'metode_kualifikasi',
        'catatan_kualifikasi',
        'jalur_pembimbing',
        'usulan_pembimbing_1_id',
        'rekomendasi_pembimbing_teks',
        'status_persetujuan_usulan',
        'nomor_sk_pembimbing',
        'gelombang_sk',
        'tanggal_sk_pembimbing',
        'status_sempro',
        'nomor_sk_sempro',
        'tanggal_sk_sempro',
        'gelombang_sempro',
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
        'syarat_sidang_prodi_15',
        'status_berkas_sidang_15',
        'status_pendaftaran_sidang',
        'catatan_validasi_sidang',
        'tanggal_validasi_sidang',
        'jenis_sidang',
        'jadwal_sidang',
        'ruangan_sidang',
        'metode_sidang',
        'status_sidang',
        'ujian_sidang_terlaksana',
        'tanggal_approve_sidang_terlaksana',
        'berkas_pasca_sidang_5',
        'status_berkas_pasca_5',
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
            'syarat_sidang_prodi_15' => 'array',
            'berkas_pasca_sidang_5' => 'array',
            'acc_pembimbing' => 'boolean',
            'siap_input_sias' => 'boolean',
            'wajib_revisi_pasca_sidang' => 'boolean',
            'syarat_sidang_terverifikasi_admin' => 'boolean',
            'ujian_sidang_terlaksana' => 'boolean',
            'jadwal_kualifikasi' => 'datetime',
            'jadwal_sempro' => 'datetime',
            'jadwal_sidang' => 'datetime',
            'tanggal_sk_pembimbing' => 'date',
            'tanggal_sk_sempro' => 'date',
            'tanggal_approve_sidang_terlaksana' => 'datetime',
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

    /**
     * Evaluasi kelengkapan 4 syarat Uji Kualifikasi yang diupload Admin.
     *
     * @return array{
     *     ptesol: bool,
     *     kewirausahaan: bool,
     *     kompetensi: bool,
     *     jalur: bool,
     *     terpenuhi_count: int,
     *     status_label: string,
     *     lengkap: bool
     * }
     */
    public function evaluasiEmpatSyaratKualifikasi(): array
    {
        $ptesol = filled($this->kualifikasi_ptesol_file) || (int) ($this->skor_ptesol ?? 0) >= self::MINIMUM_PTESOL;
        $kewirausahaan = filled($this->kualifikasi_kewirausahaan_file) || filled($this->sertifikat_kewirausahaan);
        $kompetensi = filled($this->kualifikasi_kompetensi_file) || filled($this->sertifikat_kompetensi);
        $jalur = in_array($this->jalur_tugas_akhir ?: $this->jalur_kelulusan, ['skripsi', 'artikel'], true);

        $count = ($ptesol ? 1 : 0) + ($kewirausahaan ? 1 : 0) + ($kompetensi ? 1 : 0) + ($jalur ? 1 : 0);
        $lengkap = $count === 4 && blank($this->catatan_berkas_kualifikasi);

        return [
            'ptesol' => $ptesol,
            'kewirausahaan' => $kewirausahaan,
            'kompetensi' => $kompetensi,
            'jalur' => $jalur,
            'terpenuhi_count' => $count,
            'status_label' => $lengkap ? 'Siap' : 'Ada Catatan',
            'lengkap' => $lengkap,
        ];
    }

    /**
     * Evaluasi kelengkapan 15 berkas pendaftaran ujian sidang (BERKAS KE PRODI).
     *
     * @return array{items: array<string, array{label: string, terpenuhi: bool, keterangan: string}>, terpenuhi_count: int, total: int, lengkap: bool}
     */
    public function evaluasiSyaratSidangProdi15(): array
    {
        $stored = is_array($this->syarat_sidang_prodi_15) ? $this->syarat_sidang_prodi_15 : [];
        $items = [];
        $count = 0;

        foreach (self::SYARAT_SIDANG_PRODI_15 as $key => $label) {
            $entry = is_array($stored[$key] ?? null) ? $stored[$key] : [];
            $terpenuhi = (bool) ($entry['terpenuhi'] ?? false);
            if ($terpenuhi) {
                $count++;
            }
            $items[$key] = [
                'label' => $label,
                'terpenuhi' => $terpenuhi,
                'keterangan' => (string) ($entry['keterangan'] ?? ''),
            ];
        }

        $total = count(self::SYARAT_SIDANG_PRODI_15);

        return [
            'items' => $items,
            'terpenuhi_count' => $count,
            'total' => $total,
            'lengkap' => $count === $total,
        ];
    }

    /**
     * Evaluasi kelengkapan 5 berkas pasca ujian sidang (AKADEMIK).
     *
     * @return array{items: array<string, array{label: string, terpenuhi: bool, keterangan: string}>, terpenuhi_count: int, total: int, lengkap: bool}
     */
    public function evaluasiBerkasPascaSidang5(): array
    {
        $stored = is_array($this->berkas_pasca_sidang_5) ? $this->berkas_pasca_sidang_5 : [];
        $items = [];
        $count = 0;

        foreach (self::BERKAS_PASCA_SIDANG_5 as $key => $label) {
            $entry = is_array($stored[$key] ?? null) ? $stored[$key] : [];
            $terpenuhi = (bool) ($entry['terpenuhi'] ?? false);
            if ($terpenuhi) {
                $count++;
            }
            $items[$key] = [
                'label' => $label,
                'terpenuhi' => $terpenuhi,
                'keterangan' => (string) ($entry['keterangan'] ?? ''),
            ];
        }

        $total = count(self::BERKAS_PASCA_SIDANG_5);

        return [
            'items' => $items,
            'terpenuhi_count' => $count,
            'total' => $total,
            'lengkap' => $count === $total,
        ];
    }
}
