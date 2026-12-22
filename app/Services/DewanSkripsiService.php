<?php

namespace App\Services;

use App\Models\NotifikasiSistem;
use App\Models\Skripsi;
use App\Models\SkripsiDokumen;
use App\Models\User;
use App\Services\Exports\SimplePdfExporter;
use App\Services\Exports\SimpleQrCodeGenerator;
use App\Services\Exports\SimpleXlsxExporter;
use Carbon\Carbon;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Collection;

class DewanSkripsiService
{
    public function __construct(
        protected SimplePdfExporter $pdfExporter,
        protected SimpleXlsxExporter $xlsxExporter,
        protected SimpleQrCodeGenerator $qrGenerator,
        protected UserImportService $spreadsheetParser,
    ) {}

    /**
     * Daftar bidang kepakaran standar dosen Prodi PSTI UPI.
     *
     * @return array<int, string>
     */
    public function getKepakaranOptions(): array
    {
        try {
            $fromDb = User::query()
                ->whereIn('role', ['dosen', 'dewan_skripsi'])
                ->whereNotNull('bidang_kepakaran')
                ->distinct()
                ->orderBy('bidang_kepakaran')
                ->pluck('bidang_kepakaran')
                ->filter()
                ->values()
                ->all();
        } catch (\Throwable) {
            $fromDb = [];
        }

        return array_values(array_unique(array_merge($fromDb, [
            'Software Engineering & UI/UX',
            'Artificial Intelligence & NLP',
            'Pendidikan Teknologi Informasi',
            'Jaringan Komputer & Keamanan Siber',
            'Data Science & Sistem Informasi',
        ])));
    }

    /**
     * Opsi filter global (Tahun Akademik, Angkatan, Prodi, Dosen).
     *
     * @return array{
     *     tahunAkademiks: array<int, string>,
     *     angkatans: array<int, string>,
     *     prodis: array<int, string>,
     *     dosens: Collection<int, User>
     * }
     */
    public function getFilterOptions(): array
    {
        try {
            $tahunAkademiks = Skripsi::query()
                ->select('tahun_akademik')
                ->distinct()
                ->orderByDesc('tahun_akademik')
                ->pluck('tahun_akademik')
                ->filter()
                ->values()
                ->all();

            $angkatans = Skripsi::query()
                ->select('angkatan')
                ->distinct()
                ->orderBy('angkatan')
                ->pluck('angkatan')
                ->filter()
                ->values()
                ->all();

            $dosens = User::query()
                ->select(['id', 'name', 'nomor_induk', 'email', 'bidang_kepakaran', 'role'])
                ->whereIn('role', ['dosen', 'dewan_skripsi'])
                ->orderBy('name')
                ->get();
        } catch (\Throwable) {
            $tahunAkademiks = ['2026/2027', '2025/2026'];
            $angkatans = ['2021', '2022', '2023'];
            $dosens = collect();
        }

        if (empty($tahunAkademiks)) {
            $tahunAkademiks = ['2026/2027'];
        }
        if (empty($angkatans)) {
            $angkatans = ['2021', '2022', '2023'];
        }

        return [
            'tahunAkademiks' => $tahunAkademiks,
            'angkatans' => $angkatans,
            'prodis' => [(string) config('simbim.prodi', 'Pendidikan Sistem dan Teknologi Informasi (PSTI)')],
            'dosens' => $dosens,
        ];
    }

    /**
     * Ambil daftar dosen yang dapat difilter berdasarkan bidang kepakaran.
     *
     * @return Collection<int, User>
     */
    public function getDosensByKepakaran(?string $kepakaran = null): Collection
    {
        return User::query()
            ->select(['id', 'name', 'nomor_induk', 'email', 'bidang_kepakaran', 'role'])
            ->whereIn('role', ['dosen', 'dewan_skripsi'])
            ->when(filled($kepakaran), fn (Builder $q) => $q->where('bidang_kepakaran', $kepakaran))
            ->orderBy('name')
            ->get();
    }

    /**
     * Sinkronkan relasi pembimbing utama ke dokumen skripsi mahasiswa agar langsung muncul di portal Dosen & Mahasiswa.
     */
    public function syncSkripsiRelationsToDokumenAndStudent(Skripsi $skripsi): void
    {
        if (! $skripsi->pembimbing_1_id) {
            return;
        }

        SkripsiDokumen::where('mahasiswa_id', $skripsi->mahasiswa_id)
            ->update([
                'dosen_pembimbing_id' => $skripsi->pembimbing_1_id,
                'judul_skripsi' => $skripsi->judul,
            ]);
    }

    /**
     * Kirim notifikasi jadwal ujian / SK ke Mahasiswa dan seluruh Dosen Penguji / Pembimbing terkait.
     *
     * @param  array<int, int|string|null>  $examinerIds
     */
    public function dispatchScheduleNotifications(
        Skripsi $skripsi,
        string $jenisUjian,
        Carbon $jadwal,
        string $ruangan,
        array $examinerIds = [],
        string $metode = 'Offline / Luring'
    ): void {
        $mhsName = $skripsi->mahasiswa?->name ?? 'Mahasiswa';
        $waktuLabel = $jadwal->translatedFormat('d M Y, H:i').' WIB';

        NotifikasiSistem::notifyUser(
            $skripsi->mahasiswa_id,
            "Jadwal {$jenisUjian} Ditetapkan",
            "{$jenisUjian} untuk judul \"{$skripsi->judul}\" dijadwalkan pada {$waktuLabel} di {$ruangan} ({$metode}).",
            'jadwal_ujian',
            route('mahasiswa.bimbingan-skripsi')
        );

        $uniqueExaminerIds = collect($examinerIds)
            ->merge([$skripsi->pembimbing_1_id, $skripsi->pembimbing_2_id])
            ->filter()
            ->map(fn ($id) => (int) $id)
            ->unique();

        foreach ($uniqueExaminerIds as $dosenId) {
            NotifikasiSistem::notifyUser(
                $dosenId,
                "Agenda Penguji/Pembimbing: {$jenisUjian}",
                "Anda dijadwalkan pada {$jenisUjian} mahasiswa {$mhsName} pada {$waktuLabel} ({$ruangan} — {$metode}).",
                'jadwal_ujian',
                route('dosen.beranda')
            );
        }
    }

    /**
     * Kirim notifikasi SK Penetapan Pembimbing ke Mahasiswa dan Dosen Pembimbing.
     */
    public function dispatchSkPembimbingNotifications(Skripsi $skripsi): void
    {
        $mhsName = $skripsi->mahasiswa?->name ?? 'Mahasiswa';
        $nomorSk = $skripsi->nomor_sk_pembimbing ?: '-';

        NotifikasiSistem::notifyUser(
            $skripsi->mahasiswa_id,
            'SK Dosen Pembimbing Diterbitkan',
            "Dewan Skripsi menerbitkan SK {$nomorSk}. Pembimbing Utama: {$skripsi->nama_pembimbing_1}.",
            'sk_pembimbing',
            route('mahasiswa.bimbingan-skripsi')
        );

        foreach (array_filter([$skripsi->pembimbing_1_id, $skripsi->pembimbing_2_id]) as $dosenId) {
            NotifikasiSistem::notifyUser(
                (int) $dosenId,
                'Penetapan SK Pembimbing Skripsi',
                "Anda ditetapkan sebagai Dosen Pembimbing untuk mahasiswa {$mhsName} (SK: {$nomorSk}).",
                'sk_pembimbing',
                route('dosen.bimbingan.mahasiswa')
            );
        }
    }

    /**
     * Bangun PDF SK Penetapan Dosen Pembimbing lengkap dengan QR Validasi Digital.
     */
    public function generateSkPembimbingPdf(Skripsi $skripsi, ?User $signer = null): string
    {
        $skripsi->loadMissing(['mahasiswa', 'pembimbing1', 'pembimbing2']);

        $nomorSk = $skripsi->nomor_sk_pembimbing ?: $this->generateNomorSk($skripsi);
        $tanggalSk = ($skripsi->tanggal_sk_pembimbing ?? now())->translatedFormat('d F Y');
        $qrPayload = route('dewan-skripsi.pembimbing.sk-pdf', $skripsi).'#'.$nomorSk;

        return $this->pdfExporter->generateSkPembimbingPdf([
            'nomor_sk' => $nomorSk,
            'tanggal_sk' => $tanggalSk,
            'tahun_akademik' => $skripsi->tahun_akademik ?: '2026/2027',
            'mahasiswa_nama' => $skripsi->mahasiswa?->name ?? 'Mahasiswa PSTI',
            'mahasiswa_nim' => $skripsi->mahasiswa?->nomor_induk ?? '-',
            'prodi' => (string) ($skripsi->mahasiswa?->program_studi ?: config('simbim.prodi')),
            'tema' => $skripsi->bidang_minat ?: 'Teknologi Informasi',
            'judul' => $skripsi->judul,
            'jalur' => $skripsi->jalur_pembimbing === 'usulan_mahasiswa' ? 'Validasi Usulan Mahasiswa' : 'Penunjukan Langsung Berbasis Kepakaran',
            'pembimbing_1_nama' => $skripsi->nama_pembimbing_1,
            'pembimbing_1_nip' => $skripsi->pembimbing1?->nomor_induk ?? '-',
            'pembimbing_1_kepakaran' => $skripsi->pembimbing1?->bidang_kepakaran ?? ($skripsi->bidang_minat ?: 'PSTI'),
            'pembimbing_2_nama' => $skripsi->nama_pembimbing_2,
            'pembimbing_2_nip' => $skripsi->pembimbing2?->nomor_induk ?? '-',
            'penanda_tangan' => $signer?->name ?? 'Ketua Dewan Skripsi PSTI UPI',
            'penanda_tangan_nip' => $signer?->nomor_induk ?? '197908202005011002',
            'qr_payload' => $qrPayload,
            'printed_at' => now()->format('d/m/Y H:i').' WIB',
        ]);
    }

    public function generateNomorSk(Skripsi $skripsi): string
    {
        return 'SK-PB/PSTI-PWK/'.date('Y').'/'.str_pad((string) $skripsi->id, 4, '0', STR_PAD_LEFT);
    }

    /**
     * Parse berkas spreadsheet CSV atau XLSX menggunakan parser standar BIMASTI.
     *
     * @return array<int, array<int, string>>
     */
    public function parseSpreadsheetRows(UploadedFile $file): array
    {
        $ext = strtolower($file->getClientOriginalExtension());
        $path = $file->getRealPath();

        if ($ext === 'csv' || $file->getClientMimeType() === 'text/csv') {
            return $this->spreadsheetParser->parseCsv($path);
        }

        if (in_array($ext, ['xlsx', 'xls'], true)) {
            return $this->spreadsheetParser->parseXlsx($path);
        }

        return $this->spreadsheetParser->parseCsv($path);
    }

    /**
     * Import massal data plotting pembimbing dari spreadsheet (nama_mahasiswa, jalur_dipilih, fokus_penelitian, rekomendasi_pembimbing).
     *
     * @return array{total_rows: int, imported_count: int, skipped_count: int, errors: array<int, array{row: int, message: string}>}
     */
    public function importPlottingPembimbing(UploadedFile $file, string $gelombang): array
    {
        $rows = $this->parseSpreadsheetRows($file);
        if (count($rows) < 2) {
            return [
                'total_rows' => 0,
                'imported_count' => 0,
                'skipped_count' => 0,
                'errors' => [['row' => 1, 'message' => 'File kosong atau tidak memiliki baris data.']],
            ];
        }

        $header = array_shift($rows);
        $colMap = [];
        foreach ($header as $idx => $label) {
            $clean = str_replace([' ', '-', '_', '.', '/'], '', strtolower(trim((string) $label)));
            if (in_array($clean, ['namamahasiswa', 'nama', 'mahasiswa'], true) && ! isset($colMap['nama'])) {
                $colMap['nama'] = $idx;
            } elseif (in_array($clean, ['jaluryangdipilih', 'jalurdipilih', 'jalur', 'jalurtugasakhir'], true) && ! isset($colMap['jalur'])) {
                $colMap['jalur'] = $idx;
            } elseif (in_array($clean, ['fokusarahpenelitian', 'fokuspenelitian', 'arahpenelitian', 'tema', 'fokus', 'judul'], true) && ! isset($colMap['fokus'])) {
                $colMap['fokus'] = $idx;
            } elseif (in_array($clean, ['rekomendasidosenpembimbing', 'rekomendasipembimbing', 'dosenpembimbing', 'pembimbing', 'rekomendasi'], true) && ! isset($colMap['rekomendasi'])) {
                $colMap['rekomendasi'] = $idx;
            }
        }

        $imported = 0;
        $skipped = 0;
        $errors = [];

        foreach ($rows as $i => $row) {
            $rowNum = $i + 2;
            $nama = trim((string) ($row[$colMap['nama'] ?? 0] ?? ''));
            $jalurRaw = strtolower(trim((string) ($row[$colMap['jalur'] ?? 1] ?? 'skripsi')));
            $fokus = trim((string) ($row[$colMap['fokus'] ?? 2] ?? ''));
            $rekomRaw = trim((string) ($row[$colMap['rekomendasi'] ?? 3] ?? ''));

            if ($nama === '') {
                $skipped++;
                $errors[] = ['row' => $rowNum, 'message' => 'Nama mahasiswa wajib diisi.'];

                continue;
            }

            $mahasiswa = User::query()
                ->where('role', 'mahasiswa')
                ->where(function (Builder $q) use ($nama): void {
                    $q->whereRaw('LOWER(name) = ?', [strtolower($nama)])
                        ->orWhere('name', 'like', "%{$nama}%");
                })
                ->first();

            if (! $mahasiswa) {
                $skipped++;
                $errors[] = ['row' => $rowNum, 'message' => "Mahasiswa '{$nama}' belum terdaftar di akun pengguna."];

                continue;
            }

            $jalur = str_contains($jalurRaw, 'artikel') ? 'artikel' : 'skripsi';
            $rekomDosen = null;
            if ($rekomRaw !== '') {
                $rekomDosen = User::query()
                    ->whereIn('role', ['dosen', 'dewan_skripsi'])
                    ->where(function (Builder $q) use ($rekomRaw): void {
                        $q->whereRaw('LOWER(name) = ?', [strtolower($rekomRaw)])
                            ->orWhere('name', 'like', "%{$rekomRaw}%");
                    })
                    ->first();
            }

            $skripsi = Skripsi::firstOrNew(['mahasiswa_id' => $mahasiswa->id]);
            $skripsi->judul = $skripsi->judul ?: ($fokus !== '' ? $fokus : 'Rencana Penelitian '.$mahasiswa->name);
            $skripsi->bidang_minat = $fokus !== '' ? $fokus : ($skripsi->bidang_minat ?: 'Umum PSTI');
            $skripsi->jalur_tugas_akhir = $jalur;
            $skripsi->jalur_kelulusan = $jalur;
            $skripsi->wajib_revisi_pasca_sidang = $jalur !== 'artikel';
            $skripsi->gelombang_sk = $gelombang;
            $skripsi->tahun_akademik = $skripsi->tahun_akademik ?: '2026/2027';
            $skripsi->angkatan = $skripsi->angkatan ?: '2022';

            if ($rekomRaw !== '') {
                $skripsi->rekomendasi_pembimbing_teks = $rekomRaw;
                $skripsi->jalur_pembimbing = 'usulan_mahasiswa';
                if ($rekomDosen) {
                    $skripsi->usulan_pembimbing_1_id = $rekomDosen->id;
                    $skripsi->pembimbing_1_id = $skripsi->pembimbing_1_id ?: $rekomDosen->id;
                    $skripsi->pembimbing_1_nama = $skripsi->pembimbing_1_nama ?: $rekomDosen->name;
                    $skripsi->status_persetujuan_usulan = 'Rekomendasi Tersedia';
                } else {
                    $skripsi->status_persetujuan_usulan = 'Menunggu Validasi Manual';
                }
            } else {
                $skripsi->jalur_pembimbing = 'penunjukan_langsung';
                $skripsi->status_persetujuan_usulan = 'Diisi Manual Dewan';
            }

            $skripsi->save();
            $imported++;
        }

        return [
            'total_rows' => count($rows),
            'imported_count' => $imported,
            'skipped_count' => $skipped,
            'errors' => $errors,
        ];
    }

    /**
     * Terbitkan 1 PDF SK Massal Penetapan Pembimbing untuk seluruh mahasiswa pada gelombang yang sama.
     */
    public function generateSkMassalPembimbingPdf(string $gelombang, ?User $signer = null): string
    {
        $items = Skripsi::query()
            ->with(['mahasiswa', 'pembimbing1', 'pembimbing2'])
            ->where('gelombang_sk', $gelombang)
            ->orderBy('id')
            ->get();

        $nomorSk = $items->first()?->nomor_sk_pembimbing
            ?: 'SK-PB-MASSAL/PSTI-PWK/'.date('Y').'/'.strtoupper(substr(md5($gelombang), 0, 5));
        $tanggalSk = now()->translatedFormat('d F Y');

        $rows = [];
        foreach ($items as $idx => $s) {
            $rows[] = [
                (string) ($idx + 1),
                ($s->mahasiswa?->name ?? '-')."\nNIM: ".($s->mahasiswa?->nomor_induk ?? '-'),
                strtoupper($s->jalur_tugas_akhir ?: ($s->jalur_kelulusan ?: 'skripsi')),
                $s->bidang_minat ?: $s->judul,
                $s->nama_pembimbing_1,
                $s->pembimbing2?->name ?? ($s->pembimbing_2_nama ?: '-'),
            ];
        }

        return $this->pdfExporter->generateSkMassalPdf([
            'title' => 'SURAT KEPUTUSAN PENETAPAN DOSEN PEMBIMBING TUGAS AKHIR',
            'subtitle' => 'UNIVERSITAS PENDIDIKAN INDONESIA KAMPUS PURWAKARTA — '.config('simbim.prodi'),
            'nomor_sk' => $nomorSk,
            'gelombang' => $gelombang,
            'tanggal_sk' => $tanggalSk,
            'printed_at' => now()->format('d/m/Y H:i').' WIB',
            'penanda_tangan' => $signer?->name ?? 'Ketua Dewan Skripsi PSTI UPI',
            'penanda_tangan_nip' => $signer?->nomor_induk ?? '197908202005011002',
            'qr_payload' => url('/dewan-skripsi/pembimbing/sk-massal').'?gelombang='.urlencode($gelombang).'&sk='.urlencode($nomorSk),
            'headers' => ['No', 'Nama Mahasiswa & NIM', 'Jalur', 'Fokus / Arah Penelitian', 'Pembimbing 1', 'Pembimbing 2'],
            'widths' => [28.0, 150.0, 62.0, 213.89, 165.0, 155.0],
            'alignments' => ['center', 'left', 'center', 'left', 'left', 'left'],
            'rows' => $rows,
        ]);
    }

    /**
     * Terbitkan 1 PDF SK Massal Lulus Seminar Proposal untuk seluruh mahasiswa lulus sempro pada gelombang yang sama.
     */
    public function generateSkMassalSemproPdf(string $gelombang, ?User $signer = null): string
    {
        $items = Skripsi::query()
            ->with(['mahasiswa', 'pembimbing1'])
            ->where('gelombang_sempro', $gelombang)
            ->where('status_sempro', 'Fix/Disetujui')
            ->orderBy('id')
            ->get();

        $allDosens = User::whereIn('role', ['dosen', 'dewan_skripsi'])->get()->keyBy('id');
        $nomorSk = $items->first()?->nomor_sk_sempro
            ?: 'SK-SP-MASSAL/PSTI-PWK/'.date('Y').'/'.strtoupper(substr(md5($gelombang), 0, 5));
        $tanggalSk = now()->translatedFormat('d F Y');

        $rows = [];
        foreach ($items as $idx => $s) {
            $pengujiNames = collect($s->penguji_sempro_ids ?? [])
                ->map(fn ($id) => $allDosens->get((int) $id)?->name)
                ->filter()
                ->implode(', ');

            $rows[] = [
                (string) ($idx + 1),
                ($s->mahasiswa?->name ?? '-')."\nNIM: ".($s->mahasiswa?->nomor_induk ?? '-'),
                $s->bidang_minat ?: $s->judul,
                $s->nama_pembimbing_1,
                $pengujiNames !== '' ? $pengujiNames : '-',
                $s->jadwal_sempro?->translatedFormat('d M Y') ?? '-',
            ];
        }

        return $this->pdfExporter->generateSkMassalPdf([
            'title' => 'SURAT KEPUTUSAN KELULUSAN SEMINAR PROPOSAL (SEMPRO)',
            'subtitle' => 'UNIVERSITAS PENDIDIKAN INDONESIA KAMPUS PURWAKARTA — '.config('simbim.prodi'),
            'nomor_sk' => $nomorSk,
            'gelombang' => $gelombang,
            'tanggal_sk' => $tanggalSk,
            'printed_at' => now()->format('d/m/Y H:i').' WIB',
            'penanda_tangan' => $signer?->name ?? 'Ketua Dewan Skripsi PSTI UPI',
            'penanda_tangan_nip' => $signer?->nomor_induk ?? '197908202005011002',
            'qr_payload' => url('/dewan-skripsi/sempro/sk-massal').'?gelombang='.urlencode($gelombang).'&sk='.urlencode($nomorSk),
            'headers' => ['No', 'Nama Mahasiswa & NIM', 'Tema Penelitian', 'Pembimbing', 'Tim Penguji Sempro', 'Tanggal Sempro'],
            'widths' => [28.0, 145.0, 195.89, 130.0, 185.0, 90.0],
            'alignments' => ['center', 'left', 'left', 'left', 'left', 'center'],
            'rows' => $rows,
        ]);
    }

    /**
     * Import massal checklist 15 syarat sidang (BERKAS KE PRODI) atau 5 berkas pasca sidang (AKADEMIK) oleh Admin.
     *
     * @param  array<string, string>  $definitions
     * @return array{total_rows: int, imported_count: int, skipped_count: int, errors: array<int, array{row: int, message: string}>}
     */
    public function importChecklistBerkas(UploadedFile $file, array $definitions, string $jsonColumn, string $statusColumn, bool $isSidang15): array
    {
        $rows = $this->parseSpreadsheetRows($file);
        if (count($rows) < 2) {
            return [
                'total_rows' => 0,
                'imported_count' => 0,
                'skipped_count' => 0,
                'errors' => [['row' => 1, 'message' => 'File kosong atau tidak memiliki baris data.']],
            ];
        }

        $header = array_shift($rows);
        $colMap = [];
        foreach ($header as $idx => $label) {
            $clean = strtolower(trim((string) $label));
            $colMap[$clean] = $idx;
        }

        $imported = 0;
        $skipped = 0;
        $errors = [];
        $defKeys = array_keys($definitions);

        foreach ($rows as $i => $row) {
            $rowNum = $i + 2;
            $nimIdx = $colMap['nim'] ?? null;
            $namaIdx = $colMap['nama_mahasiswa'] ?? ($colMap['nama'] ?? 0);

            $nim = $nimIdx !== null ? trim((string) ($row[$nimIdx] ?? '')) : '';
            $nama = trim((string) ($row[$namaIdx] ?? ''));

            $mahasiswa = null;
            if ($nim !== '') {
                $mahasiswa = User::where('role', 'mahasiswa')->where('nomor_induk', $nim)->first();
            }
            if (! $mahasiswa && $nama !== '') {
                $mahasiswa = User::where('role', 'mahasiswa')
                    ->where(function (Builder $q) use ($nama): void {
                        $q->whereRaw('LOWER(name) = ?', [strtolower($nama)])
                            ->orWhere('name', 'like', "%{$nama}%");
                    })
                    ->first();
            }

            if (! $mahasiswa) {
                $skipped++;
                $errors[] = ['row' => $rowNum, 'message' => 'Mahasiswa tidak ditemukan (NIM/Nama: '.($nim ?: $nama).').'];

                continue;
            }

            $skripsi = Skripsi::firstOrCreate(
                ['mahasiswa_id' => $mahasiswa->id],
                [
                    'judul' => 'Tugas Akhir '.$mahasiswa->name,
                    'tahap' => $isSidang15 ? 'Siap Sidang' : 'Revisi Final',
                ]
            );

            $existing = is_array($skripsi->{$jsonColumn}) ? $skripsi->{$jsonColumn} : [];
            $checkedCount = 0;

            foreach ($defKeys as $key) {
                $cellIdx = $colMap[$key] ?? null;
                if ($cellIdx !== null) {
                    $rawVal = strtolower(trim((string) ($row[$cellIdx] ?? '')));
                    $isOk = in_array($rawVal, ['1', 'ya', 'yes', 'ada', 'lengkap', 'ok', 'v', 'true', 'sudah', 'terpenuhi'], true);
                    $existing[$key] = [
                        'terpenuhi' => $isOk,
                        'keterangan' => $isOk ? 'Terverifikasi (Upload Massal Admin)' : (trim((string) ($row[$cellIdx] ?? '')) ?: ''),
                    ];
                }
                if (! empty($existing[$key]['terpenuhi'])) {
                    $checkedCount++;
                }
            }

            $isLengkap = $checkedCount === count($defKeys);
            $updates = [
                $jsonColumn => $existing,
                $statusColumn => $isLengkap ? 'Lengkap' : 'Belum Lengkap',
            ];
            if ($isSidang15) {
                $updates['syarat_sidang_terverifikasi_admin'] = $isLengkap;
            }

            $skripsi->update($updates);
            $imported++;
        }

        return [
            'total_rows' => count($rows),
            'imported_count' => $imported,
            'skipped_count' => $skipped,
            'errors' => $errors,
        ];
    }

    /**
     * Kumpulkan dataset terstruktur untuk Pusat Cetak, Pratinjau Real-Time, PDF, & Excel.
     *
     * @param  array{
     *     report_type?: string,
     *     tahun_akademik?: ?string,
     *     program_studi?: ?string,
     *     angkatan?: ?string,
     *     dosen_id?: ?int|string,
     *     mahasiswa_id?: ?int|string,
     *     status_bimbingan?: ?string
     * }  $filters
     * @return array<string, mixed>
     */
    public function getPusatCetakDataset(array $filters): array
    {
        $reportType = (string) ($filters['report_type'] ?? 'logbook_massal');
        $tahunAkademik = trim((string) ($filters['tahun_akademik'] ?? ''));
        $angkatan = trim((string) ($filters['angkatan'] ?? ''));
        $dosenId = ! empty($filters['dosen_id']) ? (int) $filters['dosen_id'] : null;
        $mahasiswaId = ! empty($filters['mahasiswa_id']) ? (int) $filters['mahasiswa_id'] : null;
        $statusBimbingan = trim((string) ($filters['status_bimbingan'] ?? ''));

        $query = Skripsi::query()
            ->with([
                'mahasiswa.skripsiDokumens.semuaKomentars.user',
                'pembimbing1',
                'pembimbing2',
            ])
            ->orderBy('angkatan')
            ->orderBy('id');

        if ($tahunAkademik !== '') {
            $query->where('tahun_akademik', $tahunAkademik);
        }
        if ($angkatan !== '') {
            $query->where('angkatan', $angkatan);
        }
        if ($dosenId !== null) {
            $query->where(function (Builder $q) use ($dosenId): void {
                $q->where('pembimbing_1_id', $dosenId)
                    ->orWhere('pembimbing_2_id', $dosenId);
            });
        }
        if ($reportType === 'logbook_mahasiswa' && $mahasiswaId !== null) {
            $query->where('mahasiswa_id', $mahasiswaId);
        }

        $skripsis = $query->get();

        // Filter kepatuhan minimum 12x bimbingan secara akurat
        if ($statusBimbingan === 'memenuhi_12') {
            $skripsis = $skripsis->filter(fn (Skripsi $s): bool => $s->isMemenuhiBimbinganMinimum())->values();
        } elseif ($statusBimbingan === 'belum_12') {
            $skripsis = $skripsis->filter(fn (Skripsi $s): bool => ! $s->isMemenuhiBimbinganMinimum())->values();
        }

        $studentsPayload = $skripsis->map(function (Skripsi $skripsi): array {
            $logs = [];
            $photos = [];
            $dokumens = $skripsi->mahasiswa?->skripsiDokumens ?? collect();

            $rowNo = 1;
            foreach ($dokumens as $dok) {
                $logs[] = [
                    (string) $rowNo++,
                    $dok->updated_at?->format('d/m/Y') ?? now()->format('d/m/Y'),
                    $dok->bab_aktif.' ('.$dok->versi.')',
                    $dok->catatan_akhir_dosen ?: 'Review draf '.$dok->nama_file,
                    $dok->status_draf,
                ];

                foreach ($dok->semuaKomentars as $komentar) {
                    $logs[] = [
                        (string) $rowNo++,
                        $komentar->created_at?->format('d/m/Y') ?? '-',
                        $komentar->lokasi_dokumen ?: $dok->bab_aktif,
                        $komentar->isi_komentar,
                        $komentar->is_resolved ? 'Selesai / ACC' : ($komentar->status ?: 'Revisi'),
                    ];
                }

                $photos[] = $dok->foto_dokumentasi
                    ? basename($dok->foto_dokumentasi)
                    : 'Dokumentasi_Sesi_'.($skripsi->mahasiswa?->nomor_induk ?? $skripsi->id).'_'.$dok->versi.'.jpg';
            }

            if (empty($logs)) {
                $logs[] = [
                    '1',
                    $skripsi->updated_at?->format('d/m/Y') ?? now()->format('d/m/Y'),
                    $skripsi->tahap,
                    $skripsi->catatan_pembimbing ?: 'Monitoring progres bimbingan skripsi terdaftar.',
                    $skripsi->acc_pembimbing ? 'ACC Pembimbing' : 'Proses Bimbingan',
                ];
            }

            if (empty($photos)) {
                $photos[] = 'Dokumentasi_Bimbingan_'.($skripsi->mahasiswa?->nomor_induk ?? $skripsi->id).'.jpg';
            }

            $qrPayload = url('/dewan-skripsi/logbook').'?mhs='.$skripsi->mahasiswa_id.'&sk='.(string) ($skripsi->nomor_sk_pembimbing ?? $skripsi->id);

            return [
                'skripsi' => $skripsi,
                'nama' => $skripsi->mahasiswa?->name ?? 'Mahasiswa PSTI',
                'nim' => $skripsi->mahasiswa?->nomor_induk ?? '-',
                'angkatan' => $skripsi->angkatan ?: '2021',
                'prodi' => (string) ($skripsi->mahasiswa?->program_studi ?: config('simbim.prodi')),
                'judul' => $skripsi->judul,
                'pembimbing_1' => $skripsi->nama_pembimbing_1,
                'pembimbing_2' => $skripsi->nama_pembimbing_2,
                'total_bimbingan' => $skripsi->effectiveTotalBimbingan(),
                'memenuhi_min_12' => $skripsi->isMemenuhiBimbinganMinimum(),
                'logs' => $logs,
                'photos' => $photos,
                'qr_payload' => $qrPayload,
                'qr_svg' => $this->qrGenerator->toSvg($qrPayload, 84),
            ];
        })->values()->all();

        // Kepatuhan per Dosen Pembimbing
        $dosenMap = [];
        foreach ($skripsis as $skripsi) {
            foreach (array_filter([$skripsi->pembimbing1]) as $dsn) {
                $key = $dsn->id;
                if (! isset($dosenMap[$key])) {
                    $dosenMap[$key] = [
                        'nama' => $dsn->name,
                        'nip' => $dsn->nomor_induk ?? '-',
                        'kepakaran' => $dsn->bidang_kepakaran ?: 'Teknologi Informasi',
                        'jumlah_mhs' => 0,
                        'total_sesi' => 0,
                        'memenuhi_12' => 0,
                    ];
                }
                $dosenMap[$key]['jumlah_mhs']++;
                $dosenMap[$key]['total_sesi'] += $skripsi->effectiveTotalBimbingan();
                if ($skripsi->isMemenuhiBimbinganMinimum()) {
                    $dosenMap[$key]['memenuhi_12']++;
                }
            }
        }

        $dosenRows = [];
        $no = 1;
        foreach ($dosenMap as $row) {
            $persen = $row['jumlah_mhs'] > 0 ? round(($row['memenuhi_12'] / $row['jumlah_mhs']) * 100) : 0;
            $dosenRows[] = [
                (string) $no++,
                $row['nama'].' (NIP: '.$row['nip'].')',
                $row['kepakaran'],
                $row['jumlah_mhs'].' Mhs',
                $row['total_sesi'].' Sesi',
                $row['memenuhi_12'].'/'.$row['jumlah_mhs'].' Mhs ('.$persen.'%)',
                $persen >= 80 ? 'Patuh Standar' : 'Perlu Monitoring',
            ];
        }

        $qrGlobal = url('/dewan-skripsi/pusat-cetak').'?type='.$reportType.'&ta='.urlencode($tahunAkademik ?: 'all');

        return [
            'report_type' => $reportType,
            'report_title' => match ($reportType) {
                'logbook_mahasiswa' => 'LOGBOOK BIMBINGAN SKRIPSI PER MAHASISWA',
                'kepatuhan_dosen' => 'LAPORAN KEPATUHAN DOSEN PEMBIMBING SKRIPSI',
                default => 'LOGBOOK BIMBINGAN SKRIPSI MASSAL (ARSIP AKREDITASI)',
            },
            'tahun_akademik_label' => $tahunAkademik !== '' ? $tahunAkademik : 'Semua Tahun Akademik',
            'angkatan_label' => $angkatan !== '' ? 'Angkatan '.$angkatan : 'Semua Angkatan',
            'prodi_label' => (string) ($filters['program_studi'] ?? config('simbim.prodi')),
            'students' => $studentsPayload,
            'dosen_rows' => $dosenRows,
            'qr_global_payload' => $qrGlobal,
            'qr_global_svg' => $this->qrGenerator->toSvg($qrGlobal, 84),
        ];
    }

    /**
     * Hasilkan file PDF sesuai konfigurasi Pusat Cetak.
     *
     * @param  array<string, mixed>  $filters
     * @param  array{include_cover?: bool, include_qr?: bool, include_photos?: bool}  $options
     */
    public function exportPusatCetakPdf(array $filters, array $options, ?User $signer = null): string
    {
        $dataset = $this->getPusatCetakDataset($filters);
        $printedAt = now()->format('d/m/Y H:i').' WIB';

        return $this->pdfExporter->generateDewanLogbookPdf([
            'title' => $dataset['report_title'],
            'subtitle' => 'Program Studi '.$dataset['prodi_label'].' — '.$dataset['tahun_akademik_label'],
            'printed_at' => $printedAt,
            'report_type' => $dataset['report_type'],
            'include_cover' => (bool) ($options['include_cover'] ?? true),
            'include_qr' => (bool) ($options['include_qr'] ?? true),
            'include_photos' => (bool) ($options['include_photos'] ?? false),
            'metadata' => [
                ['label' => 'Institusi', 'value' => 'UPI Kampus Purwakarta'],
                ['label' => 'Program Studi', 'value' => config('simbim.prodi_singkat', 'PSTI')],
                ['label' => 'Tahun Akademik', 'value' => $dataset['tahun_akademik_label']],
                ['label' => 'Cakupan Angkatan', 'value' => $dataset['angkatan_label']],
            ],
            'students' => $dataset['students'],
            'dosen_rows' => $dataset['dosen_rows'],
            'qr_payload' => $dataset['qr_global_payload'],
            'penanda_tangan' => $signer?->name ?? 'Ketua Dewan Skripsi PSTI UPI',
            'penanda_tangan_nip' => $signer?->nomor_induk ?? '197908202005011002',
        ]);
    }

    /**
     * Hasilkan file Excel (.xlsx) terstruktur sesuai filter Pusat Cetak.
     *
     * @param  array<string, mixed>  $filters
     */
    public function exportPusatCetakExcel(array $filters): string
    {
        $dataset = $this->getPusatCetakDataset($filters);
        $sheets = [];

        $rekapRows = [];
        $logbookRows = [];
        $logNo = 1;

        foreach ($dataset['students'] as $idx => $student) {
            $rekapRows[] = [
                $idx + 1,
                $student['nim'],
                $student['nama'],
                'Angk. '.$student['angkatan'],
                $student['judul'],
                $student['pembimbing_1'],
                $student['total_bimbingan'].'/12 Sesi',
                $student['memenuhi_min_12'] ? 'Memenuhi (>=12x)' : 'Belum Memenuhi (<12x)',
            ];

            foreach ($student['logs'] as $log) {
                $logbookRows[] = [
                    $logNo++,
                    $student['nim'],
                    $student['nama'],
                    $student['pembimbing_1'],
                    $log[1] ?? '-',
                    $log[2] ?? '-',
                    $log[3] ?? '-',
                    $log[4] ?? '-',
                ];
            }
        }

        if ($dataset['report_type'] === 'kepatuhan_dosen') {
            $sheets[] = [
                'name' => 'Kepatuhan Dosen',
                'title' => 'Laporan Kepatuhan Dosen Pembimbing Skripsi — PSTI UPI',
                'subtitle' => $dataset['tahun_akademik_label'].' | '.$dataset['angkatan_label'],
                'headers' => ['No', 'Dosen Pembimbing & NIP', 'Kepakaran', 'Jumlah Mhs', 'Total Sesi', 'Memenuhi >=12x', 'Status'],
                'widths' => [6, 36, 26, 14, 14, 22, 18],
                'rows' => $dataset['dosen_rows'],
            ];
        } else {
            $sheets[] = [
                'name' => 'Rekap Mahasiswa',
                'title' => $dataset['report_title'],
                'subtitle' => $dataset['prodi_label'].' | '.$dataset['tahun_akademik_label'],
                'headers' => ['No', 'NIM', 'Nama Mahasiswa', 'Angkatan', 'Judul Skripsi', 'Pembimbing 1', 'Total Sesi', 'Kepatuhan >=12x'],
                'widths' => [6, 16, 26, 12, 42, 28, 14, 22],
                'rows' => $rekapRows,
            ];

            $sheets[] = [
                'name' => 'Logbook Detail',
                'title' => 'Detail Riwayat Bimbingan Skripsi',
                'subtitle' => 'Kop UPI Kampus Purwakarta — Prodi PSTI',
                'headers' => ['No', 'NIM', 'Nama Mahasiswa', 'Pembimbing 1', 'Tanggal', 'Topik / Bab', 'Catatan', 'Status'],
                'widths' => [6, 16, 24, 24, 14, 24, 42, 18],
                'rows' => $logbookRows,
            ];
        }

        return $this->xlsxExporter->generate($sheets);
    }

    /**
     * Kumpulkan payload sinkronisasi API Akreditasi (filter mingguan/bulanan/tahunan + pengesahan digital).
     *
     * @return array<string, mixed>
     */
    public function buildAccreditationApiSyncSummary(string $periode = 'semua'): array
    {
        $dokQuery = SkripsiDokumen::query()
            ->with(['mahasiswa.skripsi.pembimbing1', 'mahasiswa.skripsi.pembimbing2', 'dosenPembimbing'])
            ->latest('updated_at');

        match ($periode) {
            'mingguan' => $dokQuery->where('updated_at', '>=', now()->subWeek()),
            'bulanan' => $dokQuery->where('updated_at', '>=', now()->subMonth()),
            'tahunan' => $dokQuery->where('updated_at', '>=', now()->subYear()),
            default => null,
        };

        $dokumens = $dokQuery->get();

        return [
            'periode' => $periode,
            'synced_at' => now()->toIso8601String(),
            'total_riwayat_bimbingan' => $dokumens->count(),
            'total_dokumen_tersedia' => $dokumens->whereNotNull('file_path')->count(),
            'total_sk_terbit' => Skripsi::whereNotNull('nomor_sk_pembimbing')->count(),
            'total_memenuhi_12_sesi' => Skripsi::with('mahasiswa.skripsiDokumens')->get()
                ->filter(fn (Skripsi $s): bool => $s->isMemenuhiBimbinganMinimum())->count(),
            'endpoints' => [
                'riwayat_bimbingan_skripsi' => route('api.v1.bimbingan-skripsi.index', ['periode' => $periode]),
                'dokumen_skripsi' => route('api.v1.dokumen-skripsi.index', ['periode' => $periode]),
            ],
        ];
    }
}
