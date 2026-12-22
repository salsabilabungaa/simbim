<?php

namespace App\Services\Exports;

class SimplePdfExporter
{
    protected float $pageWidth = 841.89;

    protected float $pageHeight = 595.28;

    protected float $marginLeft = 34.0;

    protected float $marginRight = 34.0;

    protected float $contentTop = 74.0;

    protected float $contentBottomLimit = 552.0;

    /** @var array<int, string> */
    protected array $pages = [];

    protected int $currentPage = -1;

    protected float $cursorY = 74.0;

    protected string $reportTitle = '';

    protected string $reportSubtitle = '';

    protected string $printedAt = '';

    protected string $headerTag = 'ARSIP AKREDITASI GKM (VIEW-ONLY)';

    protected string $footerLabel = 'BIMASTI — Bukti Fisik Penilaian Akreditasi | Data Terkunci (View-Only)';

    protected function configurePageSize(bool $portrait = false): void
    {
        if ($portrait) {
            $this->pageWidth = 595.28;
            $this->pageHeight = 841.89;
        } else {
            $this->pageWidth = 841.89;
            $this->pageHeight = 595.28;
        }
        $this->contentBottomLimit = $this->pageHeight - 43.28;
    }

    /**
     * Hasilkan dokumen PDF lengkap laporan akreditasi GKM (A4 Landscape).
     *
     * @param  array{
     *     title: string,
     *     subtitle: string,
     *     printed_at: string,
     *     petugas_nama: string,
     *     petugas_nip: string,
     *     metadata: array<int, array{label: string, value: string}>,
     *     kpis: array<int, array{label: string, value: string, sublabel: string}>,
     *     prodi_headers: array<int, string>,
     *     prodi_widths: array<int, float>,
     *     prodi_rows: array<int, array<int, string>>,
     *     perwalian_headers: array<int, string>,
     *     perwalian_widths: array<int, float>,
     *     perwalian_rows: array<int, array<int, string>>,
     *     konsultasi_headers: array<int, string>,
     *     konsultasi_widths: array<int, float>,
     *     konsultasi_rows: array<int, array<int, string>>
     * }  $payload
     */
    public function generateAccreditationReport(array $payload): string
    {
        $this->pages = [];
        $this->currentPage = -1;
        $this->configurePageSize(false);
        $this->headerTag = 'ARSIP AKREDITASI GKM (VIEW-ONLY)';
        $this->footerLabel = 'BIMASTI — Bukti Fisik Penilaian Akreditasi | Data Konsultasi Terkunci (View-Only)';
        $this->reportTitle = $payload['title'];
        $this->reportSubtitle = $payload['subtitle'];
        $this->printedAt = $payload['printed_at'];

        $this->startNewPage();

        // 1. Metadata Akreditasi
        $this->drawMetadataGrid($payload['metadata']);

        // 2. 4 Kartu Ringkasan Statistik
        $this->drawKpiCards($payload['kpis']);

        // 3. Tabel 1: Rekap Per Angkatan / Unit
        $this->drawSectionTitle(
            $payload['prodi_section_title'] ?? 'I. Rekapitulasi Status Bimbingan Akademik (KRS/IRS) per Angkatan — Prodi PSTI UPI',
            $payload['prodi_section_subtitle'] ?? 'Ringkasan kepatuhan penyelesaian bimbingan perwalian akademik Prodi Pendidikan Sistem dan Teknologi Informasi (PSTI) UPI.'
        );
        $this->drawTable(
            $payload['prodi_headers'],
            $payload['prodi_widths'],
            $payload['prodi_rows'],
            ['center', 'left', 'center', 'center', 'center', 'center', 'center', 'center']
        );

        // 4. Tabel 2: Daftar Status Penyelesaian Mahasiswa
        $this->ensureSpace(95.0);
        $this->cursorY += 8.0;
        $this->drawSectionTitle(
            'II. Daftar Mahasiswa Status Penyelesaian Bimbingan Akademik (Pengisian KRS/IRS)',
            'Pemetaan mahasiswa yang sudah maupun belum menyelesaikan bimbingan perwalian bersama dosen wali.'
        );
        $this->drawTable(
            $payload['perwalian_headers'],
            $payload['perwalian_widths'],
            $payload['perwalian_rows'],
            ['center', 'center', 'left', 'left', 'center', 'left', 'center', 'center']
        );

        // 5. Tabel 3: Riwayat & Log Konsultasi (View Only)
        $this->ensureSpace(95.0);
        $this->cursorY += 8.0;
        $this->drawSectionTitle(
            'III. Arsip Riwayat & Log Konsultasi Bimbingan Akademik (View Only)',
            'Jejak rekam komunikasi (tanggal, topik, catatan mahasiswa & arahan dosen wali) terkunci untuk audit akreditasi.'
        );
        $this->drawTable(
            $payload['konsultasi_headers'],
            $payload['konsultasi_widths'],
            $payload['konsultasi_rows'],
            ['center', 'center', 'left', 'left', 'left', 'left', 'center']
        );

        // 6. Blok Tanda Tangan Pengesahan GKM
        $this->drawSignatureBlock(
            $payload['petugas_nama'],
            $payload['petugas_nip'],
            $payload['printed_at']
        );

        return $this->compilePdf();
    }

    /**
     * Hasilkan SK Penetapan Dosen Pembimbing Skripsi resmi Prodi PSTI UPI Kampus Purwakarta (A4 Portrait).
     *
     * @param  array{
     *     nomor_sk: string,
     *     tanggal_sk: string,
     *     tahun_akademik: string,
     *     mahasiswa_nama: string,
     *     mahasiswa_nim: string,
     *     prodi: string,
     *     tema: string,
     *     judul: string,
     *     jalur: string,
     *     pembimbing_1_nama: string,
     *     pembimbing_1_nip: string,
     *     pembimbing_1_kepakaran: string,
     *     pembimbing_2_nama: string,
     *     pembimbing_2_nip: string,
     *     penanda_tangan: string,
     *     penanda_tangan_nip: string,
     *     qr_payload: string,
     *     printed_at: string
     * }  $data
     */
    public function generateSkPembimbingPdf(array $data): string
    {
        $this->pages = [];
        $this->currentPage = -1;
        $this->configurePageSize(true);
        $this->headerTag = 'SK PENETAPAN PEMBIMBING';
        $this->footerLabel = 'BIMASTI — Universitas Pendidikan Indonesia Kampus Purwakarta (PSTI)';
        $this->reportTitle = 'UNIVERSITAS PENDIDIKAN INDONESIA KAMPUS PURWAKARTA';
        $this->reportSubtitle = 'Program Studi '.$data['prodi'].' — Dewan Skripsi';
        $this->printedAt = $data['printed_at'];

        $this->startNewPage();

        // Kop Surat Resmi
        $centerX = $this->marginLeft + ($this->usableWidth() / 2);
        $titleMain = 'SURAT KEPUTUSAN PENETAPAN DOSEN PEMBIMBING SKRIPSI';
        $this->setFillRgb(14, 32, 70);
        $this->drawText($centerX - ($this->estimateTextWidth($titleMain, 12.0, true) / 2), $this->cursorY + 14.0, $titleMain, 12.0, 'F2');
        $noSk = 'Nomor: '.$data['nomor_sk'];
        $this->setFillRgb(2, 132, 199);
        $this->drawText($centerX - ($this->estimateTextWidth($noSk, 9.5, true) / 2), $this->cursorY + 29.0, $noSk, 9.5, 'F2');
        $this->cursorY += 42.0;

        $this->setStrokeRgb(14, 32, 70);
        $this->drawLine($this->marginLeft, $this->cursorY, $this->marginLeft + $this->usableWidth(), $this->cursorY, 1.2);
        $this->cursorY += 14.0;

        $this->drawMetadataGrid([
            ['label' => 'Tahun Akademik', 'value' => $data['tahun_akademik']],
            ['label' => 'Tanggal Penetapan', 'value' => $data['tanggal_sk']],
            ['label' => 'Jalur Penetapan', 'value' => $data['jalur']],
        ]);

        // Data Mahasiswa
        $this->drawSectionTitle('I. Identitas Mahasiswa & Rencana Tugas Akhir', 'Penetapan pembimbingan skripsi mahasiswa Program Studi PSTI.');
        $this->drawTable(
            ['Komponen', 'Keterangan Resmi'],
            [150.0, $this->usableWidth() - 150.0],
            [
                ['Nama Lengkap / NIM', $data['mahasiswa_nama'].' (NIM: '.$data['mahasiswa_nim'].')'],
                ['Program Studi', $data['prodi']],
                ['Tema / Bidang Minat', $data['tema']],
                ['Judul Proposal / Skripsi', $data['judul']],
            ],
            ['left', 'left']
        );

        $this->cursorY += 10.0;
        $this->drawSectionTitle('II. Susunan Dosen Pembimbing Yang Ditetapkan', 'Mengacu pada kepakaran keilmuan dan hasil validasi Dewan Skripsi.');
        $this->drawTable(
            ['Peran Pembimbing', 'Nama Dosen & Gelar', 'NIP / NIDN', 'Bidang Kepakaran'],
            [115.0, 175.0, 115.0, $this->usableWidth() - 405.0],
            [
                ['Pembimbing Utama', $data['pembimbing_1_nama'], $data['pembimbing_1_nip'], $data['pembimbing_1_kepakaran']],
                ['Pembimbing Pendamping', $data['pembimbing_2_nama'], $data['pembimbing_2_nip'], 'Pendamping Metodologi'],
            ],
            ['left', 'left', 'center', 'left']
        );

        $this->cursorY += 16.0;
        $this->setFillRgb(51, 65, 85);
        foreach ($this->wrapText('Demikian Surat Keputusan Penetapan Dosen Pembimbing Skripsi ini diterbitkan agar proses pembimbingan dapat dilaksanakan sesuai ketentuan minimal 12 kali bimbingan hingga sidang skripsi.', $this->usableWidth(), 8.8, false) as $line) {
            $this->drawText($this->marginLeft, $this->cursorY + 10.0, $line, 8.8, 'F1');
            $this->cursorY += 13.0;
        }

        // Pengesahan + QR
        $this->ensureSpace(120.0);
        $this->cursorY += 14.0;
        $leftSigX = $this->marginLeft + 10.0;
        $this->setFillRgb(51, 65, 85);
        $this->drawText($leftSigX, $this->cursorY + 12.0, 'Mengetahui,', 8.2, 'F1');
        $this->drawText($leftSigX, $this->cursorY + 25.0, 'Dosen Pembimbing', 8.2, 'F2');
        $this->setStrokeRgb(148, 163, 184);
        $this->drawLine($leftSigX, $this->cursorY + 62.0, $leftSigX + 215.0, $this->cursorY + 62.0, 0.7);
        $this->setFillRgb(14, 32, 70);
        $this->drawText($leftSigX, $this->cursorY + 74.0, (string) ($data['pembimbing_1_nama'] ?? 'Dosen Pembimbing'), 8.8, 'F2');
        $this->setFillRgb(71, 85, 105);
        $this->drawText($leftSigX, $this->cursorY + 86.0, 'NIP/ID: '.($data['pembimbing_1_nip'] ?? '-'), 7.8, 'F1');

        $sigX = $this->marginLeft + $this->usableWidth() - 210.0;
        $this->setFillRgb(51, 65, 85);
        $this->drawText($sigX, $this->cursorY + 10.0, 'Purwakarta, '.$data['tanggal_sk'], 8.4, 'F1');
        $this->drawText($sigX, $this->cursorY + 23.0, 'Ketua Dewan Skripsi / Kaprodi PSTI', 8.4, 'F2');
        $this->setStrokeRgb(148, 163, 184);
        $this->drawLine($sigX, $this->cursorY + 62.0, $sigX + 195.0, $this->cursorY + 62.0, 0.7);
        $this->setFillRgb(14, 32, 70);
        $this->drawText($sigX, $this->cursorY + 74.0, $data['penanda_tangan'], 8.8, 'F2');
        $this->setFillRgb(71, 85, 105);
        $this->drawText($sigX, $this->cursorY + 86.0, 'NIP: '.$data['penanda_tangan_nip'], 7.8, 'F1');

        return $this->compilePdf();
    }

    /**
     * Hasilkan PDF Logbook Bimbingan Skripsi (Satuan / Massal) atau Laporan Kepatuhan Dosen untuk Pusat Cetak.
     *
     * @param  array{
     *     title: string,
     *     subtitle: string,
     *     printed_at: string,
     *     report_type: string,
     *     include_cover: bool,
     *     include_qr: bool,
     *     include_photos: bool,
     *     metadata: array<int, array{label: string, value: string}>,
     *     students?: array<int, array{
     *         nama: string,
     *         nim: string,
     *         angkatan: string,
     *         prodi: string,
     *         judul: string,
     *         pembimbing_1: string,
     *         pembimbing_2: string,
     *         total_bimbingan: int,
     *         memenuhi_min_12: bool,
     *         logs: array<int, array<int, string>>,
     *         photos: array<int, string>,
     *         qr_payload: string
     *     }>,
     *     dosen_rows?: array<int, array<int, string>>,
     *     qr_payload?: string,
     *     penanda_tangan: string,
     *     penanda_tangan_nip: string
     * }  $payload
     */
    public function generateDewanLogbookPdf(array $payload): string
    {
        $this->pages = [];
        $this->currentPage = -1;
        $this->configurePageSize(false);
        $this->headerTag = 'PUSAT CETAK DEWAN SKRIPSI';
        $this->footerLabel = 'BIMASTI — Kop UPI Kampus Purwakarta (PSTI) | Arsip Logbook Resmi';
        $this->reportTitle = 'UNIVERSITAS PENDIDIKAN INDONESIA KAMPUS PURWAKARTA — '.$payload['title'];
        $this->reportSubtitle = $payload['subtitle'];
        $this->printedAt = $payload['printed_at'];

        $this->startNewPage();
        $this->drawMetadataGrid($payload['metadata']);

        if (($payload['report_type'] ?? '') === 'kepatuhan_dosen') {
            $this->drawSectionTitle(
                'Rekapitulasi Kepatuhan Bimbingan Dosen Pembimbing PSTI UPI',
                'Pemantauan beban bimbingan, total sesi terlaksana, serta pemenuhan batas minimum 12x bimbingan.'
            );
            $this->drawTable(
                ['No', 'Nama Dosen & NIP', 'Bidang Kepakaran', 'Mhs Bimbingan', 'Total Sesi', 'Memenuhi >=12x', 'Status Kepatuhan'],
                [28.0, 185.0, 145.0, 85.0, 80.0, 95.0, $this->usableWidth() - 618.0],
                $payload['dosen_rows'] ?? [],
                ['center', 'left', 'left', 'center', 'center', 'center', 'center']
            );

            $this->drawDewanApprovalBlock(
                $payload['penanda_tangan'],
                $payload['penanda_tangan_nip'],
                $payload['printed_at'],
                (bool) ($payload['include_qr'] ?? true),
                $payload['qr_payload'] ?? 'BIMASTI-KAPRODI-KEPATUHAN'
            );

            return $this->compilePdf();
        }

        $students = $payload['students'] ?? [];
        if (empty($students)) {
            $this->drawSectionTitle('Tidak Ada Data Mahasiswa', 'Filter yang dipilih tidak menghasilkan data logbook bimbingan.');

            return $this->compilePdf();
        }

        foreach (array_values($students) as $idx => $student) {
            if ($idx > 0) {
                $this->startNewPage();
            }

            if (! empty($payload['include_cover'])) {
                $this->drawMetadataGrid([
                    ['label' => 'Mahasiswa (NIM)', 'value' => $student['nama'].' ('.$student['nim'].')'],
                    ['label' => 'Angkatan / Prodi', 'value' => 'Angk. '.$student['angkatan'].' / '.$student['prodi']],
                    ['label' => 'Dosen Pembimbing', 'value' => $student['pembimbing_1']],
                    ['label' => 'Kepatuhan (>=12 Sesi)', 'value' => $student['total_bimbingan'].'/12 Sesi ('.($student['memenuhi_min_12'] ? 'Memenuhi' : 'Belum').')'],
                ]);
            }

            $this->drawSectionTitle(
                ($idx + 1).'. Logbook Bimbingan: '.$student['nama'].' ('.$student['nim'].')',
                'Judul: '.$student['judul']
            );

            $this->drawTable(
                ['No', 'Tanggal', 'Topik / Bab Bimbingan', 'Catatan Arahan Dosen', 'Status ACC / Revisi'],
                [30.0, 95.0, 175.0, $this->usableWidth() - 420.0, 120.0],
                $student['logs'],
                ['center', 'center', 'left', 'left', 'center']
            );

            if (! empty($payload['include_photos']) && ! empty($student['photos'])) {
                $this->ensureSpace(55.0);
                $this->cursorY += 6.0;
                $this->drawSectionTitle(
                    'Lampiran Bukti Dokumentasi Foto Sesi Bimbingan',
                    implode(' | ', $student['photos'])
                );
            }

            $this->drawDewanApprovalBlock(
                $payload['penanda_tangan'],
                $payload['penanda_tangan_nip'],
                $payload['printed_at'],
                (bool) ($payload['include_qr'] ?? true),
                $student['qr_payload']
            );
        }

        return $this->compilePdf();
    }

    /**
     * Hasilkan 1 PDF SK Massal per gelombang (Penetapan Pembimbing atau Lulus Seminar Proposal).
     *
     * @param  array{
     *     title: string,
     *     subtitle: string,
     *     nomor_sk: string,
     *     gelombang: string,
     *     tanggal_sk: string,
     *     printed_at: string,
     *     penanda_tangan: string,
     *     penanda_tangan_nip: string,
     *     qr_payload: string,
     *     headers: array<int, string>,
     *     widths: array<int, float>,
     *     alignments: array<int, string>,
     *     rows: array<int, array<int, string>>
     * }  $payload
     */
    public function generateSkMassalPdf(array $payload): string
    {
        $this->pages = [];
        $this->currentPage = -1;
        $this->configurePageSize(false);
        $this->headerTag = 'SURAT KEPUTUSAN MASSAL DEWAN SKRIPSI';
        $this->footerLabel = 'BIMASTI — Universitas Pendidikan Indonesia Kampus Purwakarta (PSTI) | SK Resmi Massal';
        $this->reportTitle = $payload['title'];
        $this->reportSubtitle = $payload['subtitle'];
        $this->printedAt = $payload['printed_at'];

        $this->startNewPage();
        $this->drawMetadataGrid([
            ['label' => 'Nomor SK Gelombang', 'value' => $payload['nomor_sk']],
            ['label' => 'Gelombang', 'value' => $payload['gelombang']],
            ['label' => 'Tanggal Ditetapkan', 'value' => $payload['tanggal_sk']],
            ['label' => 'Jumlah Mahasiswa', 'value' => count($payload['rows']).' Mahasiswa'],
        ]);

        $this->drawSectionTitle(
            'Lampiran Daftar Mahasiswa — '.$payload['gelombang'],
            'Seluruh mahasiswa yang terdaftar pada gelombang yang sama dicantumkan dalam satu dokumen Surat Keputusan.'
        );

        $rows = $payload['rows'] !== []
            ? $payload['rows']
            : [array_fill(0, count($payload['headers']), '-')];

        $this->drawTable(
            $payload['headers'],
            $payload['widths'],
            $rows,
            $payload['alignments']
        );

        $this->drawDewanApprovalBlock(
            $payload['penanda_tangan'],
            $payload['penanda_tangan_nip'],
            $payload['tanggal_sk'],
            true,
            $payload['qr_payload']
        );

        return $this->compilePdf();
    }

    /**
     * Hasilkan dokumen PDF rekapitulasi logbook bimbingan dosen (A4 Landscape).
     *
     * @param  array{
     *     title: string,
     *     subtitle: string,
     *     printed_at: string,
     *     dosen_nama: string,
     *     dosen_nip: string,
     *     metadata: array<int, array{label: string, value: string}>,
     *     rows: array<int, array<int, string>>,
     *     qr_payload?: string
     * }  $payload
     */
    public function generateDosenLogbookPdf(array $payload): string
    {
        $this->pages = [];
        $this->currentPage = -1;
        $this->configurePageSize(false);
        $this->headerTag = 'LOGBOOK BIMBINGAN DOSEN';
        $this->footerLabel = 'BIMASTI — Arsip Logbook Bimbingan Dosen Pembimbing & Dosen Wali';
        $this->reportTitle = $payload['title'];
        $this->reportSubtitle = $payload['subtitle'];
        $this->printedAt = $payload['printed_at'];

        $this->startNewPage();
        $this->drawMetadataGrid($payload['metadata']);

        $this->drawSectionTitle(
            'Riwayat & Logbook Sesi Bimbingan Mahasiswa',
            'Rekapitulasi kronologis pelaksanaan bimbingan skripsi dan perwalian akademik mahasiswa.'
        );

        $rows = $payload['rows'] ?? [];
        if ($rows === []) {
            $rows = [['-', '-', 'Tidak ada sesi bimbingan yang sesuai filter.', '-', '-', '-', '-']];
        }

        $this->drawTable(
            ['No', 'Tanggal & Waktu', 'Mahasiswa', 'Jenis Bimbingan', 'Topik', 'Arahan / Catatan Dosen', 'Status'],
            [28.0, 108.0, 125.0, 82.0, 170.0, $this->usableWidth() - 583.0, 70.0],
            $rows,
            ['center', 'left', 'left', 'center', 'left', 'left', 'center']
        );

        $this->ensureSpace(95.0);
        $this->cursorY += 10.0;

        $leftSigX = $this->marginLeft + 10.0;
        $this->setFillRgb(51, 65, 85);
        $this->drawText($leftSigX, $this->cursorY + 10.0, 'Mengetahui,', 8.0, 'F1');
        $this->drawText($leftSigX, $this->cursorY + 22.0, 'Dosen Pembimbing', 8.0, 'F2');
        $this->setStrokeRgb(148, 163, 184);
        $this->drawLine($leftSigX, $this->cursorY + 56.0, $leftSigX + 215.0, $this->cursorY + 56.0, 0.7);
        $this->setFillRgb(14, 32, 70);
        $this->drawText($leftSigX, $this->cursorY + 68.0, $payload['dosen_nama'], 8.6, 'F2');
        $this->setFillRgb(71, 85, 105);
        $this->drawText($leftSigX, $this->cursorY + 79.0, 'NIP/ID: '.$payload['dosen_nip'], 7.6, 'F1');

        $sigX = $this->marginLeft + $this->usableWidth() - 230.0;
        $this->setFillRgb(51, 65, 85);
        $this->drawText($sigX, $this->cursorY + 10.0, 'Dicetak pada: '.$payload['printed_at'], 8.0, 'F1');
        $this->drawText($sigX, $this->cursorY + 22.0, 'Dosen Pembimbing / Dosen Wali', 8.0, 'F2');
        $this->setStrokeRgb(148, 163, 184);
        $this->drawLine($sigX, $this->cursorY + 56.0, $sigX + 215.0, $this->cursorY + 56.0, 0.7);
        $this->setFillRgb(14, 32, 70);
        $this->drawText($sigX, $this->cursorY + 68.0, $payload['dosen_nama'], 8.6, 'F2');
        $this->setFillRgb(71, 85, 105);
        $this->drawText($sigX, $this->cursorY + 79.0, 'NIP/ID: '.$payload['dosen_nip'], 7.6, 'F1');
        $this->cursorY += 86.0;

        return $this->compilePdf();
    }

    /**
     * Hasilkan PDF Kartu / Logbook Bimbingan Mahasiswa (A4 Portrait) yang rapi dan selaras dengan modal pratinjau.
     *
     * @param  array{
     *     universitas: string,
     *     prodi: string,
     *     mahasiswa_nama: string,
     *     mahasiswa_nim: string,
     *     mahasiswa_prodi: string,
     *     total_sesi: int,
     *     tanggal_cetak: string,
     *     status_logbook: string,
     *     penandatangan_nama: string,
     *     penandatangan_nip: string,
     *     items: array<int, array{
     *         tanggal: string,
     *         jenis: string,
     *         dosen: string,
     *         topik: string,
     *         catatan: string,
     *         status: string
     *     }>
     * }  $data
     */
    public function generateKartuRiwayatPdf(array $data): string
    {
        $this->pages = [];
        $this->currentPage = -1;
        $this->configurePageSize(true);
        $this->headerTag = '';
        $this->footerLabel = 'BIMASTI - Kartu / Logbook Bimbingan Mahasiswa';
        $this->reportTitle = 'KARTU / LOGBOOK BIMBINGAN MAHASISWA';
        $this->reportSubtitle = strtoupper($data['universitas']).' - PROGRAM STUDI '.strtoupper($data['prodi']);
        $this->printedAt = $data['tanggal_cetak'];

        $this->startKartuRiwayatPage();
        $this->drawKartuInfoBox($data);
        $this->drawKartuRiwayatTable($data['items'] ?? []);
        $this->drawKartuSignatureBlock(
            $data['penandatangan_nama'],
            $data['penandatangan_nip'],
            $data['mahasiswa_nama'],
            $data['mahasiswa_nim'],
            $data['tanggal_cetak']
        );

        return $this->compilePdf();
    }

    protected function startKartuRiwayatPage(): void
    {
        $this->pages[] = '';
        $this->currentPage = count($this->pages) - 1;

        $centerX = $this->marginLeft + ($this->usableWidth() / 2);

        // Garis aksen navy di bagian atas halaman
        $this->setFillRgb(14, 32, 70);
        $this->drawRect($this->marginLeft, 24.0, $this->usableWidth(), 3.0, true, false);

        // Judul & subjudul terpusat seperti pada modal pratinjau
        $this->setFillRgb(15, 23, 42);
        $this->drawCenteredText($centerX, 44.0, $this->reportTitle, 13.0, 'F2');

        $this->setFillRgb(100, 116, 139);
        $subLines = $this->wrapText($this->reportSubtitle, $this->usableWidth() - 20.0, 8.0, false);
        $subY = 57.0;
        foreach ($subLines as $subLine) {
            $this->drawCenteredText($centerX, $subY, $subLine, 8.0, 'F1');
            $subY += 10.5;
        }

        $dividerY = $subY + 4.0;
        $this->setStrokeRgb(203, 213, 225);
        $this->drawLine($this->marginLeft, $dividerY, $this->marginLeft + $this->usableWidth(), $dividerY, 0.8);

        $this->cursorY = $dividerY + 12.0;
    }

    protected function drawCenteredText(float $centerX, float $topBaselineY, string $text, float $fontSize = 9.0, string $fontKey = 'F1'): void
    {
        $isBold = $fontKey === 'F2';
        $textWidth = $this->estimateTextWidth($text, $fontSize, $isBold);
        $this->drawText($centerX - ($textWidth / 2), $topBaselineY, $text, $fontSize, $fontKey);
    }

    /**
     * @param  array<string, mixed>  $data
     */
    protected function drawKartuInfoBox(array $data): void
    {
        $leftItems = [
            ['label' => 'Nama', 'value' => (string) ($data['mahasiswa_nama'] ?? '-'), 'is_success' => false],
            ['label' => 'NIM', 'value' => (string) ($data['mahasiswa_nim'] ?? '-'), 'is_success' => false],
            ['label' => 'Prodi', 'value' => (string) ($data['mahasiswa_prodi'] ?? '-'), 'is_success' => false],
        ];
        $rightItems = [
            ['label' => 'Total Sesi', 'value' => ((int) ($data['total_sesi'] ?? 0)).' Sesi Terdaftar', 'is_success' => false],
            ['label' => 'Tanggal Cetak', 'value' => (string) ($data['tanggal_cetak'] ?? '-'), 'is_success' => false],
            ['label' => 'Status Logbook', 'value' => (string) ($data['status_logbook'] ?? 'Terverifikasi Sistem'), 'is_success' => true],
        ];

        $leftColW = 285.0;
        $leftLabelW = 42.0;
        $leftValueW = $leftColW - $leftLabelW - 22.0;

        $rightLabelW = 74.0;
        $rightValueW = $this->usableWidth() - $leftColW - $rightLabelW - 22.0;

        $fontSize = 8.2;
        $lineH = 11.0;

        $rowHeights = [];
        for ($i = 0; $i < 3; $i++) {
            $leftWrapped = $this->wrapText($leftItems[$i]['value'], $leftValueW, $fontSize, true);
            $rightWrapped = $this->wrapText($rightItems[$i]['value'], $rightValueW, $fontSize, true);
            $leftItems[$i]['lines'] = $leftWrapped;
            $rightItems[$i]['lines'] = $rightWrapped;
            $linesCount = max(count($leftWrapped), count($rightWrapped));
            $rowHeights[$i] = ($linesCount * $lineH) + 3.0;
        }

        $boxHeight = array_sum($rowHeights) + 16.0;
        $this->ensureSpace($boxHeight + 12.0);

        $this->setFillRgb(248, 250, 252);
        $this->setStrokeRgb(203, 213, 225);
        $this->drawRect($this->marginLeft, $this->cursorY, $this->usableWidth(), $boxHeight, true, true, 0.6);

        $y = $this->cursorY + 15.0;
        $leftX = $this->marginLeft + 10.0;
        $rightX = $this->marginLeft + $leftColW + 8.0;

        for ($i = 0; $i < 3; $i++) {
            $this->setFillRgb(100, 116, 139);
            $this->drawText($leftX, $y, $leftItems[$i]['label'], $fontSize, 'F2');
            $this->drawText($leftX + $leftLabelW, $y, ':', $fontSize, 'F2');

            $this->setFillRgb(15, 23, 42);
            foreach ($leftItems[$i]['lines'] as $lIdx => $line) {
                $this->drawText($leftX + $leftLabelW + 7.0, $y + ($lIdx * $lineH), $line, $fontSize, 'F2');
            }

            $this->setFillRgb(100, 116, 139);
            $this->drawText($rightX, $y, $rightItems[$i]['label'], $fontSize, 'F2');
            $this->drawText($rightX + $rightLabelW, $y, ':', $fontSize, 'F2');

            if ($rightItems[$i]['is_success']) {
                $this->setFillRgb(21, 128, 61);
            } else {
                $this->setFillRgb(15, 23, 42);
            }
            foreach ($rightItems[$i]['lines'] as $rIdx => $line) {
                $this->drawText($rightX + $rightLabelW + 7.0, $y + ($rIdx * $lineH), $line, $fontSize, 'F2');
            }

            $y += $rowHeights[$i];
        }

        $this->cursorY += $boxHeight + 12.0;
    }

    /**
     * @param  array<int, array{tanggal: string, jenis: string, dosen: string, topik: string, catatan: string, status: string}>  $items
     */
    protected function drawKartuRiwayatTable(array $items): void
    {
        $headers = ['NO', 'TANGGAL', 'JENIS', 'DOSEN PEMBIMBING/WALI', 'TOPIK & CATATAN MASUKAN', 'STATUS'];
        $widths = [26.0, 66.0, 52.0, 106.0, $this->usableWidth() - 304.0, 54.0];
        $alignments = ['center', 'center', 'center', 'left', 'left', 'center'];

        $this->drawTableHeaderRow($headers, $widths);

        if (empty($items)) {
            $emptyHeight = 26.0;
            if ($this->cursorY + $emptyHeight > $this->contentBottomLimit) {
                $this->startKartuRiwayatPage();
                $this->drawTableHeaderRow($headers, $widths);
            }
            $this->setFillRgb(248, 250, 252);
            $this->setStrokeRgb(203, 213, 225);
            $this->drawRect($this->marginLeft, $this->cursorY, array_sum($widths), $emptyHeight, true, true, 0.5);
            $this->setFillRgb(100, 116, 139);
            $this->drawCenteredText(
                $this->marginLeft + (array_sum($widths) / 2),
                $this->cursorY + 16.0,
                'Belum ada data riwayat bimbingan tercatat.',
                8.2,
                'F3'
            );
            $this->cursorY += $emptyHeight + 10.0;

            return;
        }

        $fontSize = 7.5;
        $noteFontSize = 7.0;
        $lineHeight = 9.8;
        $noteLineHeight = 9.2;
        $paddingX = 5.0;
        $paddingY = 5.0;

        foreach (array_values($items) as $rowIdx => $item) {
            $noLines = [(string) ($rowIdx + 1)];
            $tglLines = $this->wrapText((string) ($item['tanggal'] ?? '-'), $widths[1] - ($paddingX * 2), $fontSize, false);
            $jenisLines = $this->wrapText((string) ($item['jenis'] ?? '-'), $widths[2] - ($paddingX * 2), $fontSize, true);
            $dosenLines = $this->wrapText((string) ($item['dosen'] ?? '-'), $widths[3] - ($paddingX * 2), $fontSize, false);
            $topikLines = $this->wrapText((string) ($item['topik'] ?? '-'), $widths[4] - ($paddingX * 2), $fontSize, true);
            $catatanLines = $this->wrapText((string) ($item['catatan'] ?? '-'), $widths[4] - ($paddingX * 2), $noteFontSize, false);
            $statusLines = $this->wrapText((string) ($item['status'] ?? '-'), $widths[5] - ($paddingX * 2), $fontSize, true);

            $topikCatatanHeight = (count($topikLines) * $lineHeight) + (count($catatanLines) * $noteLineHeight) + 2.0;
            $otherMaxLines = max(count($noLines), count($tglLines), count($jenisLines), count($dosenLines), count($statusLines));
            $contentHeight = max($otherMaxLines * $lineHeight, $topikCatatanHeight);
            $rowHeight = $contentHeight + ($paddingY * 2);

            if ($this->cursorY + $rowHeight > $this->contentBottomLimit) {
                $this->startKartuRiwayatPage();
                $this->drawTableHeaderRow($headers, $widths);
            }

            $isOdd = ($rowIdx % 2) === 1;
            $x = $this->marginLeft;
            $cellColumns = [$noLines, $tglLines, $jenisLines, $dosenLines, $topikLines, $statusLines];

            foreach ($widths as $colIdx => $colWidth) {
                if ($isOdd) {
                    $this->setFillRgb(248, 250, 252);
                } else {
                    $this->setFillRgb(255, 255, 255);
                }
                $this->setStrokeRgb(203, 213, 225);
                $this->drawRect($x, $this->cursorY, $colWidth, $rowHeight, true, true, 0.5);

                if ($colIdx === 4) {
                    $this->setFillRgb(15, 23, 42);
                    $curY = $this->cursorY + $paddingY + 7.2;
                    foreach ($topikLines as $tLine) {
                        $this->drawText($x + $paddingX, $curY, $tLine, $fontSize, 'F2');
                        $curY += $lineHeight;
                    }
                    $curY += 1.5;
                    $this->setFillRgb(100, 116, 139);
                    foreach ($catatanLines as $cLine) {
                        $this->drawText($x + $paddingX, $curY, $cLine, $noteFontSize, 'F1');
                        $curY += $noteLineHeight;
                    }
                } else {
                    $fontKey = in_array($colIdx, [2, 5], true) ? 'F2' : 'F1';
                    if ($colIdx === 5) {
                        $statusUpper = strtoupper((string) ($item['status'] ?? ''));
                        match ($statusUpper) {
                            'SELESAI' => $this->setFillRgb(21, 128, 61),
                            'ACC' => $this->setFillRgb(2, 132, 199),
                            'REVISI' => $this->setFillRgb(220, 38, 38),
                            default => $this->setFillRgb(180, 83, 9),
                        };
                    } else {
                        $this->setFillRgb(30, 41, 59);
                    }

                    $align = $alignments[$colIdx] ?? 'left';
                    foreach ($cellColumns[$colIdx] as $lineIdx => $lineText) {
                        $baselineY = $this->cursorY + $paddingY + 7.2 + ($lineIdx * $lineHeight);
                        $textX = $x + $paddingX;
                        if ($align === 'center') {
                            $tw = $this->estimateTextWidth($lineText, $fontSize, $fontKey === 'F2');
                            $textX = $x + max($paddingX, ($colWidth - $tw) / 2);
                        }
                        $this->drawText($textX, $baselineY, $lineText, $fontSize, $fontKey);
                    }
                }

                $x += $colWidth;
            }

            $this->cursorY += $rowHeight;
        }

        $this->cursorY += 12.0;
    }

    protected function drawKartuSignatureBlock(
        string $dosenNama,
        string $dosenNip,
        string $mahasiswaNama,
        string $mahasiswaNim,
        string $tanggalCetak
    ): void {
        $this->ensureSpace(105.0);
        $this->cursorY += 10.0;

        $halfW = $this->usableWidth() / 2;
        $leftCenterX = $this->marginLeft + ($halfW / 2);
        $rightCenterX = $this->marginLeft + $halfW + ($halfW / 2);

        $this->setFillRgb(51, 65, 85);
        $this->drawCenteredText($leftCenterX, $this->cursorY + 10.0, 'Mengetahui,', 8.4, 'F2');
        $this->drawCenteredText($leftCenterX, $this->cursorY + 22.0, 'Dosen Pembimbing Utama', 8.4, 'F2');

        $this->drawCenteredText($rightCenterX, $this->cursorY + 10.0, 'Bandung, '.$tanggalCetak, 8.4, 'F2');
        $this->drawCenteredText($rightCenterX, $this->cursorY + 22.0, 'Mahasiswa', 8.4, 'F2');

        $lineY = $this->cursorY + 64.0;
        $lineHalfW = 78.0;
        $this->setStrokeRgb(148, 163, 184);
        $this->drawLine($leftCenterX - $lineHalfW, $lineY, $leftCenterX + $lineHalfW, $lineY, 0.7);
        $this->drawLine($rightCenterX - $lineHalfW, $lineY, $rightCenterX + $lineHalfW, $lineY, 0.7);

        $this->setFillRgb(15, 23, 42);
        $dosenLine = $this->wrapText($dosenNama, $halfW - 20.0, 8.6, true)[0];
        $mhsLine = $this->wrapText($mahasiswaNama, $halfW - 20.0, 8.6, true)[0];
        $this->drawCenteredText($leftCenterX, $lineY + 12.0, $dosenLine, 8.6, 'F2');
        $this->drawCenteredText($rightCenterX, $lineY + 12.0, $mhsLine, 8.6, 'F2');

        $this->setFillRgb(71, 85, 105);
        $this->drawCenteredText($leftCenterX, $lineY + 23.0, 'NIP. '.$dosenNip, 7.8, 'F1');
        $this->drawCenteredText($rightCenterX, $lineY + 23.0, 'NIM. '.$mahasiswaNim, 7.8, 'F1');

        $this->cursorY = $lineY + 30.0;
    }

    protected function drawDewanApprovalBlock(string $nama, string $nip, string $tanggal, bool $includeQr, string $qrPayload): void
    {
        $this->ensureSpace(95.0);
        $this->cursorY += 10.0;

        $leftSigX = $this->marginLeft + 10.0;
        $this->setFillRgb(51, 65, 85);
        $this->drawText($leftSigX, $this->cursorY + 10.0, 'Mengetahui,', 8.0, 'F1');
        $this->drawText($leftSigX, $this->cursorY + 22.0, 'Dosen Pembimbing', 8.0, 'F2');
        $this->setStrokeRgb(148, 163, 184);
        $this->drawLine($leftSigX, $this->cursorY + 56.0, $leftSigX + 215.0, $this->cursorY + 56.0, 0.7);
        $this->setFillRgb(14, 32, 70);
        $this->drawText($leftSigX, $this->cursorY + 68.0, '( .................................................. )', 8.0, 'F1');
        $this->setFillRgb(71, 85, 105);
        $this->drawText($leftSigX, $this->cursorY + 79.0, 'NIP/ID: ........................................', 7.6, 'F1');

        $sigX = $this->marginLeft + $this->usableWidth() - 230.0;
        $this->setFillRgb(51, 65, 85);
        $this->drawText($sigX, $this->cursorY + 10.0, 'Lembar Pengesahan Digital: '.$tanggal, 8.0, 'F1');
        $this->drawText($sigX, $this->cursorY + 22.0, 'Ketua Dewan Skripsi — PSTI UPI Purwakarta', 8.0, 'F2');
        $this->setStrokeRgb(148, 163, 184);
        $this->drawLine($sigX, $this->cursorY + 56.0, $sigX + 215.0, $this->cursorY + 56.0, 0.7);
        $this->setFillRgb(14, 32, 70);
        $this->drawText($sigX, $this->cursorY + 68.0, $nama, 8.6, 'F2');
        $this->setFillRgb(71, 85, 105);
        $this->drawText($sigX, $this->cursorY + 79.0, 'NIP/ID: '.$nip, 7.6, 'F1');
        $this->cursorY += 86.0;
    }

    protected function drawQrMatrix(float $x, float $topY, float $boxSize, string $payload): void
    {
        $generator = new SimpleQrCodeGenerator;
        $matrix = $generator->matrix($payload);
        $count = count($matrix);
        $cell = $boxSize / $count;

        $this->setFillRgb(255, 255, 255);
        $this->setStrokeRgb(203, 213, 225);
        $this->drawRect($x - 2.0, $topY - 2.0, $boxSize + 4.0, $boxSize + 4.0, true, true, 0.5);

        $this->setFillRgb(14, 32, 70);
        for ($r = 0; $r < $count; $r++) {
            for ($c = 0; $c < $count; $c++) {
                if ($matrix[$r][$c]) {
                    $this->drawRect($x + ($c * $cell), $topY + ($r * $cell), $cell + 0.08, $cell + 0.08, true, false);
                }
            }
        }
    }

    protected function usableWidth(): float
    {
        return $this->pageWidth - $this->marginLeft - $this->marginRight;
    }

    protected function toPdfY(float $topY): float
    {
        return $this->pageHeight - $topY;
    }

    protected function sanitizeText(string $text): string
    {
        $replacements = [
            '—' => '-',
            '–' => '-',
            '•' => '*',
            '’' => "'",
            '‘' => "'",
            '“' => '"',
            '”' => '"',
            '…' => '...',
            "\r\n" => ' ',
            "\n" => ' ',
            "\r" => ' ',
            "\t" => ' ',
        ];

        $normalized = strtr($text, $replacements);
        $converted = @iconv('UTF-8', 'Windows-1252//TRANSLIT//IGNORE', $normalized);
        if ($converted === false) {
            $converted = preg_replace('/[^\x20-\x7E]/', '', $normalized) ?? '';
        }

        return trim(preg_replace('/\s+/', ' ', $converted) ?? '');
    }

    protected function escapePdfString(string $text): string
    {
        $sanitized = $this->sanitizeText($text);

        return str_replace(['\\', '(', ')'], ['\\\\', '\\(', '\\)'], $sanitized);
    }

    protected function estimateTextWidth(string $text, float $fontSize, bool $bold = false): float
    {
        $clean = $this->sanitizeText($text);
        $len = strlen($clean);
        if ($len === 0) {
            return 0.0;
        }

        $sum = 0.0;
        for ($i = 0; $i < $len; $i++) {
            $ch = $clean[$i];
            if (strpos('ijlI.,:;\'!| ', $ch) !== false) {
                $sum += 0.28;
            } elseif (strpos('frt()-[]/\\"', $ch) !== false) {
                $sum += 0.36;
            } elseif (strpos('MWmw@%&', $ch) !== false) {
                $sum += 0.86;
            } elseif ($ch >= 'A' && $ch <= 'Z') {
                $sum += 0.67;
            } else {
                $sum += 0.54;
            }
        }

        return $sum * $fontSize * ($bold ? 1.07 : 1.0);
    }

    /**
     * @return array<int, string>
     */
    protected function wrapText(string $text, float $maxWidth, float $fontSize, bool $bold = false): array
    {
        $sanitized = $this->sanitizeText($text);
        if ($sanitized === '') {
            return ['-'];
        }

        $words = explode(' ', $sanitized);
        $lines = [];
        $currentLine = '';

        foreach ($words as $word) {
            $candidate = $currentLine === '' ? $word : $currentLine.' '.$word;
            if ($this->estimateTextWidth($candidate, $fontSize, $bold) <= $maxWidth) {
                $currentLine = $candidate;

                continue;
            }

            if ($currentLine !== '') {
                $lines[] = $currentLine;
                $currentLine = '';
            }

            // Potong kata yang lebih panjang dari lebar kolom
            if ($this->estimateTextWidth($word, $fontSize, $bold) > $maxWidth) {
                $chunk = '';
                $chars = str_split($word);
                foreach ($chars as $char) {
                    if ($this->estimateTextWidth($chunk.$char, $fontSize, $bold) > $maxWidth && $chunk !== '') {
                        $lines[] = $chunk;
                        $chunk = $char;
                    } else {
                        $chunk .= $char;
                    }
                }
                $currentLine = $chunk;
            } else {
                $currentLine = $word;
            }
        }

        if ($currentLine !== '') {
            $lines[] = $currentLine;
        }

        return empty($lines) ? ['-'] : $lines;
    }

    protected function appendStream(string $commands): void
    {
        $this->pages[$this->currentPage] .= $commands."\n";
    }

    protected function setFillRgb(float $r, float $g, float $b): void
    {
        $this->appendStream(sprintf('%.3f %.3f %.3f rg', $r / 255, $g / 255, $b / 255));
    }

    protected function setStrokeRgb(float $r, float $g, float $b): void
    {
        $this->appendStream(sprintf('%.3f %.3f %.3f RG', $r / 255, $g / 255, $b / 255));
    }

    protected function drawRect(float $x, float $topY, float $width, float $height, bool $fill = false, bool $stroke = false, float $lineWidth = 0.6): void
    {
        $pdfY = $this->toPdfY($topY + $height);
        $op = match (true) {
            $fill && $stroke => 'B',
            $fill => 'f',
            default => 'S',
        };
        $this->appendStream(sprintf('%.2f w %.2f %.2f %.2f %.2f re %s', $lineWidth, $x, $pdfY, $width, $height, $op));
    }

    protected function drawLine(float $x1, float $topY1, float $x2, float $topY2, float $lineWidth = 0.8): void
    {
        $this->appendStream(sprintf(
            '%.2f w %.2f %.2f m %.2f %.2f l S',
            $lineWidth,
            $x1,
            $this->toPdfY($topY1),
            $x2,
            $this->toPdfY($topY2)
        ));
    }

    protected function drawText(float $x, float $topBaselineY, string $text, float $fontSize = 9.0, string $fontKey = 'F1'): void
    {
        $escaped = $this->escapePdfString($text);
        $this->appendStream(sprintf(
            'BT /%s %.2f Tf %.2f %.2f Td (%s) Tj ET',
            $fontKey,
            $fontSize,
            $x,
            $this->toPdfY($topBaselineY),
            $escaped
        ));
    }

    protected function startNewPage(): void
    {
        $this->pages[] = '';
        $this->currentPage = count($this->pages) - 1;

        // Top Institutional Accent Banner
        $this->setFillRgb(30, 58, 138);
        $this->drawRect($this->marginLeft, 22.0, $this->usableWidth(), 3.0, true, false);

        $this->setFillRgb(30, 58, 138);
        $this->drawText($this->marginLeft, 39.0, $this->reportTitle, 11.5, 'F2');

        $this->setFillRgb(71, 85, 105);
        $this->drawText($this->marginLeft, 52.0, $this->reportSubtitle, 8.2, 'F1');

        $tag = $this->headerTag;
        $tagW = $this->estimateTextWidth($tag, 7.5, true) + 12.0;
        $tagX = $this->marginLeft + $this->usableWidth() - $tagW;
        $this->setFillRgb(224, 242, 254);
        $this->setStrokeRgb(14, 116, 144);
        $this->drawRect($tagX, 29.0, $tagW, 15.0, true, true, 0.6);
        $this->setFillRgb(14, 116, 144);
        $this->drawText($tagX + 6.0, 39.2, $tag, 7.5, 'F2');

        $this->setStrokeRgb(203, 213, 225);
        $this->drawLine($this->marginLeft, 60.0, $this->marginLeft + $this->usableWidth(), 60.0, 0.7);

        $this->cursorY = $this->contentTop;
    }

    protected function ensureSpace(float $requiredHeight): void
    {
        if ($this->cursorY + $requiredHeight > $this->contentBottomLimit) {
            $this->startNewPage();
        }
    }

    /**
     * @param  array<int, array{label: string, value: string}>  $items
     */
    protected function drawMetadataGrid(array $items): void
    {
        $boxHeight = 42.0;
        $this->ensureSpace($boxHeight + 8.0);

        $this->setFillRgb(248, 250, 252);
        $this->setStrokeRgb(203, 213, 225);
        $this->drawRect($this->marginLeft, $this->cursorY, $this->usableWidth(), $boxHeight, true, true, 0.6);

        $cols = min(4, max(1, count($items)));
        $colW = $this->usableWidth() / $cols;

        foreach (array_values($items) as $idx => $item) {
            $col = $idx % $cols;
            $x = $this->marginLeft + ($col * $colW) + 10.0;
            $this->setFillRgb(100, 116, 139);
            $this->drawText($x, $this->cursorY + 14.0, strtoupper($item['label']), 7.0, 'F2');

            $this->setFillRgb(15, 23, 42);
            $lines = $this->wrapText($item['value'], $colW - 18.0, 8.8, true);
            $this->drawText($x, $this->cursorY + 28.0, $lines[0], 8.8, 'F2');
        }

        $this->cursorY += $boxHeight + 10.0;
    }

    /**
     * @param  array<int, array{label: string, value: string, sublabel: string}>  $cards
     */
    protected function drawKpiCards(array $cards): void
    {
        $cardHeight = 46.0;
        $this->ensureSpace($cardHeight + 12.0);

        $count = max(1, count($cards));
        $gap = 10.0;
        $cardW = ($this->usableWidth() - ($gap * ($count - 1))) / $count;

        foreach (array_values($cards) as $idx => $card) {
            $x = $this->marginLeft + ($idx * ($cardW + $gap));

            $this->setFillRgb(255, 255, 255);
            $this->setStrokeRgb(203, 213, 225);
            $this->drawRect($x, $this->cursorY, $cardW, $cardHeight, true, true, 0.7);

            // Strip warna di sisi kiri kartu
            $accentColors = [
                [30, 58, 138],
                [22, 163, 74],
                [217, 119, 6],
                [14, 116, 144],
            ];
            $rgb = $accentColors[$idx % count($accentColors)];
            $this->setFillRgb($rgb[0], $rgb[1], $rgb[2]);
            $this->drawRect($x, $this->cursorY, 3.5, $cardHeight, true, false);

            $this->setFillRgb(100, 116, 139);
            $this->drawText($x + 10.0, $this->cursorY + 13.0, strtoupper($card['label']), 6.8, 'F2');

            $this->setFillRgb(15, 23, 42);
            $this->drawText($x + 10.0, $this->cursorY + 28.0, $card['value'], 12.5, 'F2');

            $this->setFillRgb(71, 85, 105);
            $subLines = $this->wrapText($card['sublabel'], $cardW - 16.0, 7.2, false);
            $this->drawText($x + 10.0, $this->cursorY + 39.5, $subLines[0], 7.2, 'F1');
        }

        $this->cursorY += $cardHeight + 14.0;
    }

    protected function drawSectionTitle(string $title, string $subtitle = ''): void
    {
        $needed = $subtitle !== '' ? 32.0 : 20.0;
        $this->ensureSpace($needed + 28.0);

        $this->setFillRgb(15, 23, 42);
        $this->drawText($this->marginLeft, $this->cursorY + 10.0, $title, 10.0, 'F2');

        if ($subtitle !== '') {
            $this->setFillRgb(100, 116, 139);
            $this->drawText($this->marginLeft, $this->cursorY + 21.0, $subtitle, 7.8, 'F3');
            $this->cursorY += 27.0;
        } else {
            $this->cursorY += 16.0;
        }
    }

    /**
     * @param  array<int, string>  $headers
     * @param  array<int, float>  $widths
     * @param  array<int, array<int, string>>  $rows
     * @param  array<int, string>  $alignments
     */
    protected function drawTable(array $headers, array $widths, array $rows, array $alignments = []): void
    {
        $this->drawTableHeaderRow($headers, $widths);

        if (empty($rows)) {
            $emptyHeight = 24.0;
            if ($this->cursorY + $emptyHeight > $this->contentBottomLimit) {
                $this->startNewPage();
                $this->drawTableHeaderRow($headers, $widths);
            }
            $this->setFillRgb(248, 250, 252);
            $this->setStrokeRgb(203, 213, 225);
            $this->drawRect($this->marginLeft, $this->cursorY, array_sum($widths), $emptyHeight, true, true, 0.5);
            $this->setFillRgb(100, 116, 139);
            $this->drawText($this->marginLeft + 10.0, $this->cursorY + 15.0, 'Tidak ada data yang tercatat pada filter periode/program studi ini.', 8.2, 'F3');
            $this->cursorY += $emptyHeight + 6.0;

            return;
        }

        $fontSize = 7.6;
        $lineHeight = 9.8;
        $paddingX = 5.0;
        $paddingY = 4.5;

        foreach (array_values($rows) as $rowIdx => $row) {
            $wrappedCells = [];
            $maxLines = 1;

            foreach (array_values($widths) as $colIdx => $colWidth) {
                $cellText = (string) ($row[$colIdx] ?? '-');
                $lines = $this->wrapText($cellText, max(16.0, $colWidth - ($paddingX * 2)), $fontSize, false);
                $wrappedCells[$colIdx] = $lines;
                $maxLines = max($maxLines, count($lines));
            }

            $rowHeight = ($maxLines * $lineHeight) + ($paddingY * 2);

            if ($this->cursorY + $rowHeight > $this->contentBottomLimit) {
                $this->startNewPage();
                $this->drawTableHeaderRow($headers, $widths);
            }

            $isOdd = ($rowIdx % 2) === 1;
            $x = $this->marginLeft;

            foreach (array_values($widths) as $colIdx => $colWidth) {
                if ($isOdd) {
                    $this->setFillRgb(248, 250, 252);
                } else {
                    $this->setFillRgb(255, 255, 255);
                }
                $this->setStrokeRgb(203, 213, 225);
                $this->drawRect($x, $this->cursorY, $colWidth, $rowHeight, true, true, 0.5);

                $this->setFillRgb(30, 41, 59);
                $align = $alignments[$colIdx] ?? 'left';
                $cellLines = $wrappedCells[$colIdx];

                foreach ($cellLines as $lineIdx => $lineText) {
                    $baselineY = $this->cursorY + $paddingY + 7.2 + ($lineIdx * $lineHeight);
                    $textX = $x + $paddingX;
                    if ($align === 'center') {
                        $tw = $this->estimateTextWidth($lineText, $fontSize, false);
                        $textX = $x + max($paddingX, ($colWidth - $tw) / 2);
                    }
                    $this->drawText($textX, $baselineY, $lineText, $fontSize, 'F1');
                }

                $x += $colWidth;
            }

            $this->cursorY += $rowHeight;
        }

        $this->cursorY += 8.0;
    }

    /**
     * @param  array<int, string>  $headers
     * @param  array<int, float>  $widths
     */
    protected function drawTableHeaderRow(array $headers, array $widths): void
    {
        $fontSize = 7.6;
        $lineHeight = 9.5;
        $paddingX = 5.0;
        $paddingY = 5.0;

        $wrappedHeaders = [];
        $maxLines = 1;

        foreach (array_values($headers) as $colIdx => $headerText) {
            $colWidth = $widths[$colIdx] ?? 60.0;
            $lines = $this->wrapText($headerText, max(16.0, $colWidth - ($paddingX * 2)), $fontSize, true);
            $wrappedHeaders[$colIdx] = $lines;
            $maxLines = max($maxLines, count($lines));
        }

        $headerHeight = ($maxLines * $lineHeight) + ($paddingY * 2);
        $this->ensureSpace($headerHeight + 22.0);

        $x = $this->marginLeft;
        foreach (array_values($headers) as $colIdx => $headerText) {
            $colWidth = $widths[$colIdx] ?? 60.0;
            $this->setFillRgb(30, 58, 138);
            $this->setStrokeRgb(30, 58, 138);
            $this->drawRect($x, $this->cursorY, $colWidth, $headerHeight, true, true, 0.5);

            $this->setFillRgb(255, 255, 255);
            foreach ($wrappedHeaders[$colIdx] as $lineIdx => $lineText) {
                $baselineY = $this->cursorY + $paddingY + 7.2 + ($lineIdx * $lineHeight);
                $tw = $this->estimateTextWidth($lineText, $fontSize, true);
                $textX = $x + max($paddingX, ($colWidth - $tw) / 2);
                $this->drawText($textX, $baselineY, $lineText, $fontSize, 'F2');
            }

            $x += $colWidth;
        }

        $this->cursorY += $headerHeight;
    }

    protected function drawSignatureBlock(string $namaGkm, string $nipGkm, string $tanggalCetak): void
    {
        $this->ensureSpace(95.0);
        $this->cursorY += 12.0;

        $sigX = $this->marginLeft + $this->usableWidth() - 230.0;
        $this->setFillRgb(51, 65, 85);
        $this->drawText($sigX, $this->cursorY + 10.0, 'Dicetak & Disahkan Secara Digital: '.$tanggalCetak, 8.2, 'F1');
        $this->drawText($sigX, $this->cursorY + 22.0, 'Ketua / Perwakilan Gugus Kendali Mutu (GKM)', 8.2, 'F2');

        $this->setStrokeRgb(148, 163, 184);
        $this->drawLine($sigX, $this->cursorY + 62.0, $sigX + 215.0, $this->cursorY + 62.0, 0.7);

        $this->setFillRgb(15, 23, 42);
        $this->drawText($sigX, $this->cursorY + 74.0, $namaGkm, 8.8, 'F2');
        $this->setFillRgb(71, 85, 105);
        $this->drawText($sigX, $this->cursorY + 85.0, 'NIP/ID: '.$nipGkm, 7.8, 'F1');
    }

    /**
     * Susun seluruh objek PDF 1.4, xref table, dan footer nomor halaman.
     */
    protected function compilePdf(): string
    {
        $totalPages = count($this->pages);

        foreach ($this->pages as $idx => $stream) {
            $this->currentPage = $idx;
            $pageNum = $idx + 1;

            $footerLineY = $this->pageHeight - 29.28;
            $footerTextY = $this->pageHeight - 17.28;
            $this->setStrokeRgb(203, 213, 225);
            $this->drawLine($this->marginLeft, $footerLineY, $this->marginLeft + $this->usableWidth(), $footerLineY, 0.6);

            $this->setFillRgb(100, 116, 139);
            $this->drawText(
                $this->marginLeft,
                $footerTextY,
                $this->footerLabel.' | Dicetak: '.$this->printedAt,
                7.4,
                'F1'
            );

            $pageLabel = "Halaman {$pageNum} dari {$totalPages}";
            $pw = $this->estimateTextWidth($pageLabel, 7.4, true);
            $this->drawText(
                $this->marginLeft + $this->usableWidth() - $pw,
                $footerTextY,
                $pageLabel,
                7.4,
                'F2'
            );
        }

        // Bangun daftar objek PDF:
        // 1: Catalog, 2: Pages, 3: F1 Helvetica, 4: F2 Helvetica-Bold, 5: F3 Helvetica-Oblique,
        // lalu untuk tiap halaman: Page Obj + Content Stream Obj.
        $objects = [];
        $objects[1] = '<< /Type /Catalog /Pages 2 0 R >>';

        $pageObjectIds = [];
        $nextObjId = 6;
        for ($i = 0; $i < $totalPages; $i++) {
            $pageObjectIds[] = $nextObjId;
            $nextObjId += 2;
        }

        $kidsRef = implode(' ', array_map(fn (int $id) => "{$id} 0 R", $pageObjectIds));
        $objects[2] = "<< /Type /Pages /Kids [ {$kidsRef} ] /Count {$totalPages} >>";
        $objects[3] = '<< /Type /Font /Subtype /Type1 /BaseFont /Helvetica /Encoding /WinAnsiEncoding >>';
        $objects[4] = '<< /Type /Font /Subtype /Type1 /BaseFont /Helvetica-Bold /Encoding /WinAnsiEncoding >>';
        $objects[5] = '<< /Type /Font /Subtype /Type1 /BaseFont /Helvetica-Oblique /Encoding /WinAnsiEncoding >>';

        foreach ($this->pages as $idx => $stream) {
            $pageObjId = $pageObjectIds[$idx];
            $contentObjId = $pageObjId + 1;

            $objects[$pageObjId] = sprintf(
                '<< /Type /Page /Parent 2 0 R /MediaBox [0 0 %.2f %.2f] /Resources << /Font << /F1 3 0 R /F2 4 0 R /F3 5 0 R >> >> /Contents %d 0 R >>',
                $this->pageWidth,
                $this->pageHeight,
                $contentObjId
            );

            $objects[$contentObjId] = '<< /Length '.strlen($stream)." >>\nstream\n".$stream.'endstream';
        }

        $pdf = "%PDF-1.4\n%\xE2\xE3\xCF\xD3\n";
        $offsets = [0 => 0];

        ksort($objects);
        foreach ($objects as $id => $body) {
            $offsets[$id] = strlen($pdf);
            $pdf .= "{$id} 0 obj\n{$body}\nendobj\n";
        }

        $xrefOffset = strlen($pdf);
        $maxId = max(array_keys($objects));
        $pdf .= "xref\n0 ".($maxId + 1)."\n";
        $pdf .= "0000000000 65535 f \n";

        for ($id = 1; $id <= $maxId; $id++) {
            $pdf .= sprintf("%010d 00000 n \n", $offsets[$id] ?? 0);
        }

        $pdf .= "trailer\n<< /Size ".($maxId + 1)." /Root 1 0 R >>\nstartxref\n{$xrefOffset}\n%%EOF";

        return $pdf;
    }
}
