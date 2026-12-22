@extends('layouts.admin')

@section('title', 'Logbook Bimbingan (Syarat Min. 12x) — Admin')

@section('content')
<div class="card card-flush shadow-sm mb-6 border-0" style="background: linear-gradient(135deg, #0E2046 0%, #0A1837 55%, #007CA8 100%);">
    <div class="card-body py-6 px-8 text-white d-flex flex-wrap align-items-center justify-content-between gap-4">
        <div>
            <span class="badge badge-light-primary fw-bolder fs-8 mb-2">TINJAUAN TAMBAHAN SYARAT SIDANG &bull; MIN. 12X BIMBINGAN</span>
            <h2 class="text-white fw-bolder mb-1">Logbook Bimbingan Mahasiswa</h2>
            <p class="text-gray-300 fs-7 mb-0">
                Tinjauan read-only jumlah sesi dan kepatuhan minimum 12 kali bimbingan sebagai verifikasi tambahan syarat pendaftaran ujian sidang.
            </p>
        </div>
        <a href="{{ route('admin.pusat-cetak.index') }}" class="btn btn-sm btn-primary fw-bolder px-4 py-3">
            Pusat Cetak &amp; Arsip Evidence
        </a>
    </div>
</div>

<!-- Filter -->
<div class="card shadow-sm mb-6">
    <div class="card-body py-4">
        <form method="GET" action="{{ route('admin.logbook-bimbingan.index') }}" class="row g-3 align-items-center">
            <div class="col-md-4">
                <select name="status_sesi" class="form-select form-select-sm form-select-solid">
                    <option value="semua" {{ $statusSesi === 'semua' ? 'selected' : '' }}>Semua Status Kepatuhan</option>
                    <option value="memenuhi" {{ $statusSesi === 'memenuhi' ? 'selected' : '' }}>Memenuhi (&ge;12 Sesi)</option>
                    <option value="belum" {{ $statusSesi === 'belum' ? 'selected' : '' }}>Belum Memenuhi (&lt;12 Sesi)</option>
                </select>
            </div>
            <div class="col-md-6">
                <input type="text" name="search" value="{{ $search }}" class="form-control form-control-sm form-control-solid" placeholder="Cari Mahasiswa, NIM, atau Judul Skripsi..." />
            </div>
            <div class="col-md-2 d-flex gap-2">
                <button type="submit" class="btn btn-sm btn-primary fw-bolder flex-grow-1">Filter</button>
                @if ($search !== '' || $statusSesi !== 'semua')
                    <a href="{{ route('admin.logbook-bimbingan.index') }}" class="btn btn-sm btn-light fw-bold">Reset</a>
                @endif
            </div>
        </form>
    </div>
</div>

<!-- Table -->
<div class="card shadow-sm">
    <div class="card-body pt-4">
        <div class="table-responsive">
            <table class="table table-row-bordered table-row-gray-200 align-middle gs-3 gy-4">
                <thead>
                    <tr class="fw-bolder text-muted fs-8 text-uppercase bg-light">
                        <th>Mahasiswa &amp; Judul</th>
                        <th>Dosen Pembimbing</th>
                        <th>Jumlah Sesi (Min. 12x)</th>
                        <th>Status ACC Pembimbing</th>
                        <th class="text-end">Cetak Logbook</th>
                    </tr>
                </thead>
                <tbody class="fs-7">
                    @forelse ($skripsis as $item)
                        @php
                            $totalSesi = $item->effectiveTotalBimbingan();
                            $memenuhi = $item->isMemenuhiBimbinganMinimum();
                        @endphp
                        <tr>
                            <td style="max-width: 280px;">
                                <div class="fw-bolder text-dark">{{ $item->mahasiswa?->name ?? '-' }}</div>
                                <div class="text-muted fs-8 font-monospace">{{ $item->mahasiswa?->nomor_induk ?? '-' }}</div>
                                <div class="text-gray-700 fs-8 mt-1">{{ $item->judul }}</div>
                            </td>
                            <td>
                                <div class="fw-semibold text-gray-800 fs-8">{{ $item->nama_pembimbing_1 }}</div>
                                @if ($item->pembimbing_2_id)
                                    <div class="text-muted fs-9">{{ $item->nama_pembimbing_2 }}</div>
                                @endif
                            </td>
                            <td>
                                <span class="badge badge-light-{{ $memenuhi ? 'success' : 'warning' }} fw-bolder fs-8">
                                    {{ $totalSesi }}/12 Sesi &mdash; {{ $memenuhi ? 'Memenuhi' : 'Belum Memenuhi' }}
                                </span>
                            </td>
                            <td>
                                <span class="badge badge-light-{{ $item->acc_pembimbing ? 'success' : 'primary' }} fw-bolder fs-8">
                                    {{ $item->acc_pembimbing ? 'Sudah ACC' : 'Proses Bimbingan' }}
                                </span>
                            </td>
                            <td class="text-end">
                                <a href="{{ route('admin.pusat-cetak.pdf', ['report_type' => 'logbook_mahasiswa', 'mahasiswa_id' => $item->mahasiswa_id, 'include_cover' => 1, 'include_qr' => 1]) }}" class="btn btn-sm btn-primary fw-bolder">
                                    Unduh PDF
                                </a>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="5" class="text-center text-muted py-10">Belum ada data logbook bimbingan mahasiswa.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        <div class="mt-4 d-flex justify-content-end">{{ $skripsis->links() }}</div>
    </div>
</div>
@endsection
