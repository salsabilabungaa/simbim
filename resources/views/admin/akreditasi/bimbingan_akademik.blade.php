@extends('layouts.admin')

@section('title', 'Kebutuhan Akreditasi — Riwayat Bimbingan Akademik')

@section('content')
<!-- Header Banner -->
<div class="card card-flush pb-0 mb-6 shadow-sm">
    <div class="card-body pt-6 pb-6">
        <div class="d-flex flex-wrap align-items-center justify-content-between gap-4">
            <div>
                <div class="d-flex align-items-center gap-2 mb-1">
                    <span class="badge fw-bolder fs-8 px-2 py-1 text-white" style="background-color: #1B2A4A;">KEBUTUHAN AKREDITASI</span>
                    <span class="text-muted fs-8">&bull; Instrumen Audit Mutu &bull; Bimbingan Akademik</span>
                </div>
                <h2 class="fw-bolder mb-1" style="color: #1B2A4A;">
                    Riwayat Bimbingan Akademik &mdash; Selesai
                </h2>
                <span class="text-muted fs-7">
                    Rekapitulasi log audit bimbingan akademik dan perwalian mahasiswa yang telah selesai disetujui untuk akreditasi Program Studi PSTI UPI.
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
                <div class="text-gray-500 fw-bold fs-7 mb-1 text-uppercase">Total Bimbingan Selesai</div>
                <div class="fw-bolder fs-2x mb-1" style="color: #1B2A4A;">{{ $totalSelesai }} Sesi</div>
                <span class="text-muted fs-8">Sesi bimbingan akademik tervalidasi</span>
            </div>
        </div>
    </div>
    <div class="col-xl-3 col-md-6">
        <div class="card card-flush shadow-sm bg-body">
            <div class="card-body py-5">
                <div class="text-gray-500 fw-bold fs-7 mb-1 text-uppercase">Minggu Ini (7 Hari)</div>
                <div class="fw-bolder fs-2x mb-1" style="color: #00A3FF;">{{ $mingguIniCount }} Sesi</div>
                <span class="text-muted fs-8">Bimbingan selesai dalam 7 hari terakhir</span>
            </div>
        </div>
    </div>
    <div class="col-xl-3 col-md-6">
        <div class="card card-flush shadow-sm bg-body">
            <div class="card-body py-5">
                <div class="text-gray-500 fw-bold fs-7 mb-1 text-uppercase">Bulan Ini (30 Hari)</div>
                <div class="fw-bolder fs-2x mb-1" style="color: #0284c7;">{{ $bulanIniCount }} Sesi</div>
                <span class="text-muted fs-8">Bimbingan selesai dalam 30 hari terakhir</span>
            </div>
        </div>
    </div>
    <div class="col-xl-3 col-md-6">
        <div class="card card-flush shadow-sm bg-body">
            <div class="card-body py-5">
                <div class="text-gray-500 fw-bold fs-7 mb-1 text-uppercase">Tahun Ini ({{ now()->year }})</div>
                <div class="fw-bolder fs-2x mb-1" style="color: #1B2A4A;">{{ $tahunIniCount }} Sesi</div>
                <span class="text-muted fs-8">Total bimbingan selesai tahun berjalan</span>
            </div>
        </div>
    </div>
</div>

<!-- Filter Tabs & Search Card -->
<div class="card card-flush shadow-sm mb-6">
    <div class="card-body py-4">
        <div class="d-flex flex-wrap align-items-center justify-content-between gap-3">
            <!-- Filter Kategori: Mingguan, Bulanan, Tahunan -->
            <div class="d-flex align-items-center gap-2">
                <span class="text-gray-600 fw-bolder fs-7 me-1">Kategori Periode:</span>
                <a href="{{ route('admin.akreditasi.akademik', ['periode' => 'semua', 'search' => $search]) }}"
                   class="btn btn-sm fw-bolder px-4 py-2 {{ $periode === 'semua' ? 'text-white' : 'btn-light' }}"
                   style="{{ $periode === 'semua' ? 'background-color: #1B2A4A;' : '' }}">
                    Semua ({{ $totalSelesai }})
                </a>
                <a href="{{ route('admin.akreditasi.akademik', ['periode' => 'mingguan', 'search' => $search]) }}"
                   class="btn btn-sm fw-bolder px-4 py-2 {{ $periode === 'mingguan' ? 'text-white' : 'btn-light' }}"
                   style="{{ $periode === 'mingguan' ? 'background-color: #00A3FF;' : '' }}">
                    <i class="fas fa-calendar-week me-1 {{ $periode === 'mingguan' ? 'text-white' : 'text-primary' }}"></i> Mingguan ({{ $mingguIniCount }})
                </a>
                <a href="{{ route('admin.akreditasi.akademik', ['periode' => 'bulanan', 'search' => $search]) }}"
                   class="btn btn-sm fw-bolder px-4 py-2 {{ $periode === 'bulanan' ? 'text-white' : 'btn-light' }}"
                   style="{{ $periode === 'bulanan' ? 'background-color: #0284c7;' : '' }}">
                    <i class="fas fa-calendar-alt me-1 {{ $periode === 'bulanan' ? 'text-white' : 'text-info' }}"></i> Bulanan ({{ $bulanIniCount }})
                </a>
                <a href="{{ route('admin.akreditasi.akademik', ['periode' => 'tahunan', 'search' => $search]) }}"
                   class="btn btn-sm fw-bolder px-4 py-2 {{ $periode === 'tahunan' ? 'text-white' : 'btn-light' }}"
                   style="{{ $periode === 'tahunan' ? 'background-color: #1B2A4A;' : '' }}">
                    <i class="fas fa-calendar me-1 {{ $periode === 'tahunan' ? 'text-white' : 'text-dark' }}"></i> Tahunan ({{ $tahunIniCount }})
                </a>
            </div>

            <!-- Search Form -->
            <form action="{{ route('admin.akreditasi.akademik') }}" method="GET" class="d-flex align-items-center gap-2">
                <input type="hidden" name="periode" value="{{ $periode }}" />
                <div class="position-relative">
                    <i class="fas fa-search position-absolute top-50 translate-middle-y ms-3 text-gray-400"></i>
                    <input type="text" name="search" value="{{ $search }}" class="form-control form-control-sm form-control-solid ps-9 w-220px" placeholder="Cari mahasiswa / dosen..." />
                </div>
                <button type="submit" class="btn btn-sm btn-primary fw-bolder">Cari</button>
                @if($search !== '')
                    <a href="{{ route('admin.akreditasi.akademik', ['periode' => $periode]) }}" class="btn btn-sm btn-light-danger fw-bolder">Reset</a>
                @endif
            </form>
        </div>
    </div>
</div>

<!-- Table Card -->
<div class="card card-flush shadow-sm">
    <div class="card-header pt-6">
        <h3 class="card-title fw-bolder" style="color: #1B2A4A;">
            <i class="fas fa-clipboard-check me-2" style="color: #00A3FF;"></i> Daftar Riwayat Bimbingan Akademik yang Selesai
        </h3>
    </div>
    <div class="card-body pt-0">
        <div class="table-responsive">
            <table class="table table-row-bordered table-row-gray-200 align-middle gs-0 gy-4">
                <thead>
                    <tr class="fw-bolder fs-7 text-uppercase" style="color: #1B2A4A; border-bottom: 2px solid #e1f0ff !important;">
                        <th class="min-w-120px ps-3">Tanggal Selesai</th>
                        <th class="min-w-180px">Nama Mahasiswa</th>
                        <th class="min-w-120px">NIM</th>
                        <th class="min-w-110px">Angkatan / Sem</th>
                        <th class="min-w-180px">Dosen Wali</th>
                        <th class="min-w-220px">Topik Bimbingan</th>
                        <th class="min-w-200px">Arahan / Catatan Wali</th>
                        <th class="min-w-130px text-end pe-3">Status</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($riwayatBimbingan as $item)
                        <tr>
                            <td class="ps-3">
                                <span class="fw-bold fs-7" style="color: #1B2A4A;">
                                    <i class="fas fa-calendar-check me-1" style="color: #00A3FF;"></i> {{ $item['tanggal_label'] }}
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
                                    {{ $item['angkatan'] }} &bull; {{ $item['semester'] }}
                                </span>
                            </td>
                            <td>
                                <span class="fw-bold fs-7" style="color: #1B2A4A;">
                                    <i class="fas fa-user-tie me-1" style="color: #00A3FF;"></i> {{ $item['dosen_wali'] }}
                                </span>
                            </td>
                            <td>
                                <span class="fw-semibold fs-7 text-gray-800">{{ $item['topik'] }}</span>
                            </td>
                            <td>
                                <span class="fs-8 text-muted fst-italic">{{ Str::limit($item['catatan'], 75) }}</span>
                            </td>
                            <td class="text-end pe-3">
                                <span class="badge fw-bolder fs-8 px-3 py-2 text-white" style="background-color: #1B2A4A; border: 1px solid #00A3FF;">
                                    <i class="fas fa-check-circle me-1" style="color: #00A3FF;"></i> {{ $item['status'] }}
                                </span>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="8" class="text-center py-8 text-muted fw-bold">
                                <i class="fas fa-folder-open fs-2x mb-3 d-block text-muted"></i>
                                Tidak ditemukan riwayat bimbingan akademik selesai pada kategori periode ini.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        @include('partials.pagination_footer', ['paginator' => $riwayatBimbingan, 'label' => 'sesi bimbingan'])
    </div>
</div>
@endsection
