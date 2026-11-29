@extends('layouts.admin')

@section('title', 'Kebutuhan Akreditasi — Riwayat Bimbingan Skripsi')

@section('content')
<!-- Header Banner -->
<div class="card card-flush pb-0 mb-6 shadow-sm">
    <div class="card-body pt-6 pb-6">
        <div class="d-flex flex-wrap align-items-center justify-content-between gap-4">
            <div>
                <div class="d-flex align-items-center gap-2 mb-1">
                    <span class="badge fw-bolder fs-8 px-2 py-1 text-white" style="background-color: #1B2A4A;">KEBUTUHAN AKREDITASI</span>
                    <span class="text-muted fs-8">&bull; Instrumen Audit Mutu &bull; Bimbingan Skripsi</span>
                </div>
                <h2 class="fw-bolder mb-1" style="color: #1B2A4A;">
                    Riwayat Bimbingan Skripsi &mdash; Selesai
                </h2>
                <span class="text-muted fs-7">
                    Arsip rekam jejak bimbingan dan penyelesaian tugas akhir skripsi mahasiswa untuk bukti fisik akreditasi Program Studi PSTI UPI (Arsip 2018 s.d Sekarang).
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
                <div class="text-gray-500 fw-bold fs-7 mb-1 text-uppercase">Total Skripsi Selesai</div>
                <div class="fw-bolder fs-2x mb-1" style="color: #1B2A4A;">{{ $totalSkripsiSelesai }} Mahasiswa</div>
                <span class="text-muted fs-8">
                    {{ $tahunDipilih === 'semua' ? 'Arsip seluruh tahun (2018 - '.now()->year.')' : 'Lulusan skripsi tahun '.$tahunDipilih }}
                </span>
            </div>
        </div>
    </div>
    <div class="col-xl-3 col-md-6">
        <div class="card card-flush shadow-sm bg-body">
            <div class="card-body py-5">
                <div class="text-gray-500 fw-bold fs-7 mb-1 text-uppercase">Rata-rata Sesi Bimbingan</div>
                <div class="fw-bolder fs-2x mb-1" style="color: #00A3FF;">{{ $rataSesi }} Sesi</div>
                <span class="text-muted fs-8">Kepatuhan bimbingan memenuhi standar mutu</span>
            </div>
        </div>
    </div>
    <div class="col-xl-3 col-md-6">
        <div class="card card-flush shadow-sm bg-body">
            <div class="card-body py-5">
                <div class="text-gray-500 fw-bold fs-7 mb-1 text-uppercase">Layak Sidang (Sudah ACC)</div>
                <div class="fw-bolder fs-2x mb-1" style="color: #0284c7;">{{ $layakSidangCount }} Mahasiswa</div>
                <span class="text-muted fs-8">Skripsi tuntas dan disetujui pembimbing</span>
            </div>
        </div>
    </div>
    <div class="col-xl-3 col-md-6">
        <div class="card card-flush shadow-sm bg-body">
            <div class="card-body py-5">
                <div class="text-gray-500 fw-bold fs-7 mb-1 text-uppercase">Dosen Pembimbing Aktif</div>
                <div class="fw-bolder fs-2x mb-1" style="color: #1B2A4A;">{{ $totalDosenTerlibat }} Dosen</div>
                <span class="text-muted fs-8">Keterlibatan dosen pembimbing Prodi PSTI</span>
            </div>
        </div>
    </div>
</div>

<!-- Filter Tahun (2018 - Sekarang) & Search Card -->
<div class="card card-flush shadow-sm mb-6">
    <div class="card-body py-4">
        <form action="{{ route('admin.akreditasi.skripsi') }}" method="GET" class="d-flex flex-wrap align-items-center justify-content-between gap-3">
            <div class="d-flex align-items-center gap-3">
                <div class="d-flex align-items-center gap-2">
                    <label class="fw-bolder fs-7 text-gray-700 text-nowrap">
                        <i class="fas fa-filter text-primary me-1"></i> Pilih Tahun:
                    </label>
                    <select name="tahun" class="form-select form-select-sm form-select-solid w-180px fw-bold" onchange="this.form.submit()">
                        <option value="semua" {{ $tahunDipilih === 'semua' ? 'selected' : '' }}>Semua Tahun (2018 - {{ now()->year }})</option>
                        @foreach ($tahunList as $thn)
                            <option value="{{ $thn }}" {{ (string) $tahunDipilih === (string) $thn ? 'selected' : '' }}>
                                Tahun {{ $thn }}
                            </option>
                        @endforeach
                    </select>
                </div>

                @if($tahunDipilih !== 'semua')
                    <span class="badge fw-bolder fs-8 px-3 py-2 text-white" style="background-color: #1B2A4A;">
                        Menampilkan Tahun: {{ $tahunDipilih }}
                    </span>
                @endif
            </div>

            <div class="d-flex align-items-center gap-2">
                <div class="position-relative">
                    <i class="fas fa-search position-absolute top-50 translate-middle-y ms-3 text-gray-400"></i>
                    <input type="text" name="search" value="{{ $search }}" class="form-control form-control-sm form-control-solid ps-9 w-220px" placeholder="Cari judul / mahasiswa..." />
                </div>
                <button type="submit" class="btn btn-sm btn-primary fw-bolder">Cari</button>
                @if($search !== '' || $tahunDipilih !== 'semua')
                    <a href="{{ route('admin.akreditasi.skripsi') }}" class="btn btn-sm btn-light-danger fw-bolder">Reset</a>
                @endif
            </div>
        </form>
    </div>
</div>

<!-- Table Card -->
<div class="card card-flush shadow-sm">
    <div class="card-header pt-6">
        <h3 class="card-title fw-bolder" style="color: #1B2A4A;">
            <i class="fas fa-graduation-cap me-2" style="color: #00A3FF;"></i> Daftar Riwayat Bimbingan Skripsi yang Selesai
            @if($tahunDipilih !== 'semua')
                <span class="fs-7 text-muted ms-2">(Tahun {{ $tahunDipilih }})</span>
            @endif
        </h3>
    </div>
    <div class="card-body pt-0">
        <div class="table-responsive">
            <table class="table table-row-bordered table-row-gray-200 align-middle gs-0 gy-4">
                <thead>
                    <tr class="fw-bolder fs-7 text-uppercase" style="color: #1B2A4A; border-bottom: 2px solid #e1f0ff !important;">
                        <th class="min-w-110px ps-3">Tgl Selesai</th>
                        <th class="min-w-180px">Nama Mahasiswa</th>
                        <th class="min-w-120px">NIM</th>
                        <th class="min-w-90px">Angkatan</th>
                        <th class="min-w-180px">Dosen Pembimbing</th>
                        <th class="min-w-260px">Judul Skripsi</th>
                        <th class="min-w-130px">Sesi Bimbingan</th>
                        <th class="min-w-180px text-end pe-3">Status Kelayakan Sidang</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($riwayatSkripsi as $item)
                        <tr>
                            <td class="ps-3">
                                <span class="fw-bold fs-7" style="color: #1B2A4A;">
                                    <i class="fas fa-calendar-check me-1" style="color: #00A3FF;"></i> {{ $item['tanggal_selesai'] }}
                                </span>
                            </td>
                            <td>
                                <span class="fw-bolder fs-6" style="color: #1B2A4A;">{{ $item['nama'] }}</span>
                            </td>
                            <td>
                                <span class="font-monospace fw-bold fs-7" style="color: #0284c7;">{{ $item['nim'] }}</span>
                            </td>
                            <td>
                                <span class="badge fw-bolder fs-8 px-2.5 py-1.5" style="background-color: #f1f8ff; color: #1B2A4A; border: 1px solid rgba(27, 42, 74, 0.15);">
                                    {{ $item['angkatan'] }}
                                </span>
                            </td>
                            <td>
                                <span class="fw-bold fs-7" style="color: #1B2A4A;">
                                    <i class="fas fa-chalkboard-teacher me-1" style="color: #00A3FF;"></i> {{ $item['pembimbing'] }}
                                </span>
                            </td>
                            <td>
                                <span class="fw-semibold fs-7 text-gray-800">{{ $item['judul'] }}</span>
                            </td>
                            <td>
                                <span class="badge fw-bolder fs-8 px-3 py-2" style="background-color: #f1f8ff; color: #0284c7; border: 1px solid rgba(2, 132, 199, 0.2);">
                                    <i class="fas fa-file-alt me-1" style="color: #0284c7;"></i> {{ $item['jumlah_sesi'] }} Sesi
                                </span>
                            </td>
                            <td class="text-end pe-3">
                                <span class="badge fw-bolder fs-8 px-3 py-2 text-white" style="background-color: #1B2A4A; border: 1px solid #00A3FF;">
                                    <i class="fas fa-check-circle me-1" style="color: #00A3FF;"></i> {{ $item['status_kelayakan'] }}
                                </span>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="8" class="text-center py-8 text-muted fw-bold">
                                <i class="fas fa-folder-open fs-2x mb-3 d-block text-muted"></i>
                                Tidak ditemukan data riwayat bimbingan skripsi selesai pada tahun {{ $tahunDipilih }}.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        @include('partials.pagination_footer', ['paginator' => $riwayatSkripsi, 'label' => 'skripsi selesai'])
    </div>
</div>
@endsection
