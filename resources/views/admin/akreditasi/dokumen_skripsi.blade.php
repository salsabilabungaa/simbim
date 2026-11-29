@extends('layouts.admin')

@section('title', 'Kebutuhan Akreditasi — Dokumen Skripsi')

@section('content')
<!-- Header Banner -->
<div class="card card-flush pb-0 mb-6 shadow-sm">
    <div class="card-body pt-6 pb-6">
        <div class="d-flex flex-wrap align-items-center justify-content-between gap-4">
            <div>
                <div class="d-flex align-items-center gap-2 mb-1">
                    <span class="badge fw-bolder fs-8 px-2 py-1 text-white" style="background-color: #1B2A4A;">KEBUTUHAN AKREDITASI</span>
                    <span class="text-muted fs-8">&bull; Instrumen Audit Mutu &bull; Dokumen Skripsi</span>
                </div>
                <h2 class="fw-bolder mb-1" style="color: #1B2A4A;">
                    Dokumen Skripsi &mdash; Repositori Tugas Akhir
                </h2>
                <span class="text-muted fs-7">
                    Arsip berkas naskah, draf bab, dan proposal skripsi mahasiswa Program Studi PSTI UPI untuk instrumen bukti fisik audit akreditasi.
                </span>
            </div>
            <div class="d-flex align-items-center gap-2">
                <a href="{{ route('gkm.ekspor.pdf') }}" class="btn btn-sm btn-light-primary fw-bolder shadow-sm">
                    <i class="fas fa-file-pdf me-1"></i> Ekspor PDF
                </a>
                <a href="{{ route('gkm.ekspor.excel') }}" class="btn btn-sm fw-bolder text-white shadow-sm" style="background-color: #1B2A4A;">
                    <i class="fas fa-file-excel me-1 text-white"></i> Ekspor Excel
                </a>
            </div>
        </div>
    </div>
</div>

<!-- KPI Summary Cards (Warna Biru PSTI) -->
<div class="row g-5 g-xl-8 mb-6">
    <div class="col-xl-3 col-md-6">
        <div class="card card-flush shadow-sm bg-body">
            <div class="card-body py-5">
                <div class="text-gray-500 fw-bold fs-7 mb-1 text-uppercase">Total Dokumen Terarsip</div>
                <div class="fw-bolder fs-2x mb-1" style="color: #1B2A4A;">{{ $totalDokumen }} Dokumen</div>
                <span class="text-muted fs-8">Naskah skripsi terverifikasi di sistem</span>
            </div>
        </div>
    </div>
    <div class="col-xl-3 col-md-6">
        <div class="card card-flush shadow-sm bg-body">
            <div class="card-body py-5">
                <div class="text-gray-500 fw-bold fs-7 mb-1 text-uppercase">Naskah Disetujui (ACC)</div>
                <div class="fw-bolder fs-2x mb-1" style="color: #00A3FF;">{{ $dokumenAcc }} Naskah</div>
                <span class="text-muted fs-8">Dokumen final lolos evaluasi pembimbing</span>
            </div>
        </div>
    </div>
    <div class="col-xl-3 col-md-6">
        <div class="card card-flush shadow-sm bg-body">
            <div class="card-body py-5">
                <div class="text-gray-500 fw-bold fs-7 mb-1 text-uppercase">Format PDF Terbaca</div>
                <div class="fw-bolder fs-2x mb-1" style="color: #0284c7;">{{ $formatPdf }} Berkas</div>
                <span class="text-muted fs-8">Dokumen digital siap cetak & audit</span>
            </div>
        </div>
    </div>
    <div class="col-xl-3 col-md-6">
        <div class="card card-flush shadow-sm bg-body">
            <div class="card-body py-5">
                <div class="text-gray-500 fw-bold fs-7 mb-1 text-uppercase">Format Lain (Word / Arsip)</div>
                <div class="fw-bolder fs-2x mb-1" style="color: #1B2A4A;">{{ $formatNonPdf }} Berkas</div>
                <span class="text-muted fs-8">Berkas master skripsi digital tersimpan</span>
            </div>
        </div>
    </div>
</div>

<!-- Search & Filter Card -->
<div class="card card-flush shadow-sm mb-6">
    <div class="card-body py-4">
        <form action="{{ route('admin.akreditasi.dokumen-skripsi') }}" method="GET" class="d-flex flex-wrap align-items-center justify-content-between gap-3">
            <div class="d-flex align-items-center gap-2">
                <span class="fw-bolder fs-7 text-gray-700">
                    <i class="fas fa-folder-open text-primary me-1"></i> Repositori Naskah Skripsi PSTI UPI
                </span>
            </div>
            <div class="d-flex align-items-center gap-2">
                <div class="position-relative">
                    <i class="fas fa-search position-absolute top-50 translate-middle-y ms-3 text-gray-400"></i>
                    <input type="text" name="search" value="{{ $search }}" class="form-control form-control-sm form-control-solid ps-9 w-260px" placeholder="Cari judul / mahasiswa / dosen..." />
                </div>
                <button type="submit" class="btn btn-sm btn-primary fw-bolder">Cari</button>
                @if($search !== '')
                    <a href="{{ route('admin.akreditasi.dokumen-skripsi') }}" class="btn btn-sm btn-light-danger fw-bolder">Reset</a>
                @endif
            </div>
        </form>
    </div>
</div>

<!-- Table Card -->
<div class="card card-flush shadow-sm">
    <div class="card-header pt-6">
        <h3 class="card-title fw-bolder" style="color: #1B2A4A;">
            <i class="fas fa-file-alt me-2" style="color: #00A3FF;"></i> Daftar Dokumen Skripsi Mahasiswa
        </h3>
    </div>
    <div class="card-body pt-0">
        <div class="table-responsive">
            <table class="table table-row-bordered table-row-gray-200 align-middle gs-0 gy-4">
                <thead>
                    <tr class="fw-bolder fs-7 text-uppercase" style="color: #1B2A4A; border-bottom: 2px solid #e1f0ff !important;">
                        <th class="min-w-260px ps-3">Judul Skripsi</th>
                        <th class="min-w-180px">Nama Mahasiswa</th>
                        <th class="min-w-120px">NIM</th>
                        <th class="min-w-180px">Dosen Pembimbing</th>
                        <th class="min-w-130px">Versi & Format</th>
                        <th class="min-w-140px">Tgl Unggah</th>
                        <th class="min-w-130px text-end pe-3">Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($daftarDokumen as $doc)
                        <tr>
                            <td class="ps-3">
                                <div class="d-flex flex-column">
                                    <span class="fw-bold fs-7 mb-1" style="color: #1B2A4A;">
                                        {{ $doc['judul_skripsi'] }}
                                    </span>
                                    <span class="fs-8 text-muted">
                                        <i class="fas fa-file-pdf me-1 text-danger"></i> {{ $doc['nama_file'] }} ({{ $doc['ukuran'] }})
                                    </span>
                                </div>
                            </td>
                            <td>
                                <span class="fw-bolder fs-6" style="color: #1B2A4A;">{{ $doc['nama_mahasiswa'] }}</span>
                            </td>
                            <td>
                                <span class="font-monospace fw-bold fs-7" style="color: #0284c7;">{{ $doc['nim'] }}</span>
                            </td>
                            <td>
                                <span class="fw-bold fs-7" style="color: #1B2A4A;">
                                    <i class="fas fa-user-tie me-1" style="color: #00A3FF;"></i> {{ $doc['dosen_pembimbing'] }}
                                </span>
                            </td>
                            <td>
                                <span class="badge fw-bolder fs-8 px-2.5 py-1.5" style="background-color: #e1f0ff; color: #0284c7;">
                                    {{ $doc['versi'] }} &bull; {{ strtoupper($doc['format']) }}
                                </span>
                            </td>
                            <td>
                                <span class="fs-8 text-muted">{{ $doc['tanggal_upload'] }}</span>
                            </td>
                            <td class="text-end pe-3">
                                <div class="d-inline-flex gap-1">
                                    <button type="button" class="btn btn-icon btn-sm btn-light-primary" title="Pratinjau Berkas" data-bs-toggle="modal" data-bs-target="#modal_preview_{{ $doc['id'] }}">
                                        <i class="fas fa-eye fs-7"></i>
                                    </button>
                                    @if(!empty($doc['is_db']))
                                        <a href="{{ route('admin.akreditasi.dokumen-skripsi.download', $doc['id']) }}" class="btn btn-icon btn-sm btn-light-success" title="Unduh Berkas">
                                            <i class="fas fa-download fs-7"></i>
                                        </a>
                                    @else
                                        <button type="button" class="btn btn-icon btn-sm btn-light-success" title="Unduh Berkas Terarsip" onclick="alert('Berkas digital {{ $doc['nama_file'] }} siap diunduh dari repositori audit akreditasi PSTI UPI.')">
                                            <i class="fas fa-download fs-7"></i>
                                        </button>
                                    @endif
                                </div>

                                <!-- Modal Preview Dokumen -->
                                <div class="modal fade" id="modal_preview_{{ $doc['id'] }}" tabindex="-1" aria-hidden="true">
                                    <div class="modal-dialog modal-dialog-centered modal-lg">
                                        <div class="modal-content text-start">
                                            <div class="modal-header">
                                                <h4 class="modal-title fw-bolder" style="color: #1B2A4A;">
                                                    <i class="fas fa-file-pdf text-danger me-2"></i> Pratinjau Dokumen Skripsi
                                                </h4>
                                                <div class="btn btn-icon btn-sm btn-active-light-primary ms-2" data-bs-dismiss="modal">
                                                    <i class="fas fa-times fs-4"></i>
                                                </div>
                                            </div>
                                            <div class="modal-body py-6">
                                                <div class="p-4 mb-4 rounded-3" style="background-color: #f8fafc; border: 1px solid #e2e8f0;">
                                                    <div class="row g-3">
                                                        <div class="col-md-6">
                                                            <div class="text-muted fs-8">Nama Mahasiswa:</div>
                                                            <div class="fw-bolder fs-6" style="color: #1B2A4A;">{{ $doc['nama_mahasiswa'] }} ({{ $doc['nim'] }})</div>
                                                        </div>
                                                        <div class="col-md-6">
                                                            <div class="text-muted fs-8">Dosen Pembimbing:</div>
                                                            <div class="fw-bolder fs-6" style="color: #00A3FF;">{{ $doc['dosen_pembimbing'] }}</div>
                                                        </div>
                                                        <div class="col-12">
                                                            <div class="text-muted fs-8">Judul Tugas Akhir:</div>
                                                            <div class="fw-bold fs-7" style="color: #1B2A4A;">{{ $doc['judul_skripsi'] }}</div>
                                                        </div>
                                                        <div class="col-md-6">
                                                            <div class="text-muted fs-8">Versi & Berkas:</div>
                                                            <div class="fw-bold fs-7">{{ $doc['versi'] }} &bull; {{ $doc['nama_file'] }}</div>
                                                        </div>
                                                        <div class="col-md-6">
                                                            <div class="text-muted fs-8">Status Kelayakan / ACC:</div>
                                                            <div class="fw-bolder fs-7 text-primary">
                                                                <i class="fas fa-check-circle text-primary me-1"></i> Selesai Disetujui (ACC)
                                                            </div>
                                                        </div>
                                                    </div>
                                                </div>

                                                <div class="border rounded-3 p-4 bg-white" style="min-height: 200px;">
                                                    <div class="d-flex align-items-center justify-content-between pb-3 border-bottom mb-3">
                                                        <span class="fw-bolder fs-7" style="color: #1B2A4A;">
                                                            <i class="fas fa-align-left me-1" style="color: #00A3FF;"></i> Abstrak &amp; Ringkasan Naskah
                                                        </span>
                                                        <span class="badge fw-bold fs-8" style="background-color: #e1f0ff; color: #0284c7;">Dokumen Akreditasi Tervalidasi</span>
                                                    </div>
                                                    <p class="fs-7 text-gray-700 leading-relaxed mb-0">
                                                        Penelitian ini berfokus pada pengembangan dan implementasi arsitektur komputasi cerdas pada Program Studi Pendidikan Sistem dan Teknologi Informasi (PSTI) Universitas Pendidikan Indonesia (UPI). Naskah tugas akhir ini telah melewati serangkaian proses bimbingan intensif berkala, verifikasi dokumen, dan pengujian empiris sesuai standar mutu akademik yang dipersyaratkan.
                                                    </p>
                                                </div>
                                            </div>
                                            <div class="modal-footer">
                                                <button type="button" class="btn btn-sm btn-light" data-bs-dismiss="modal">Tutup</button>
                                                @if(!empty($doc['is_db']))
                                                    <a href="{{ route('admin.akreditasi.dokumen-skripsi.download', $doc['id']) }}" class="btn btn-sm fw-bolder text-white" style="background-color: #1B2A4A;">
                                                        <i class="fas fa-download me-1 text-white"></i> Unduh Naskah
                                                    </a>
                                                @endif
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="7" class="text-center py-8 text-muted fw-bold">
                                <i class="fas fa-folder-open fs-2x mb-3 d-block text-muted"></i>
                                Tidak ditemukan berkas dokumen skripsi pada kata kunci pencarian.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        @include('partials.pagination_footer', ['paginator' => $daftarDokumen, 'label' => 'dokumen skripsi'])
    </div>
</div>
@endsection
