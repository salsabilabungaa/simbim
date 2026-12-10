@extends('layouts.dewan_skripsi')

@section('title', 'Logbook Bimbingan (Per Mahasiswa & Cetak Massal) — Dewan Skripsi')

@section('content')
<div class="card card-flush shadow-sm mb-6 border-0" style="background: linear-gradient(135deg, #0E2046 0%, #0A1837 55%, #007CA8 100%);">
    <div class="card-body py-6 px-8 text-white">
        <div class="d-flex flex-wrap align-items-center justify-content-between gap-4">
            <div>
                <span class="badge badge-light-primary fw-bolder fs-8 mb-2">LOGBOOK BIMBINGAN SKRIPSI (READ-ONLY)</span>
                <h2 class="text-white fw-bolder mb-1">Arsip Logbook Per Mahasiswa &amp; Cetak Massal</h2>
                <p class="text-gray-300 fs-7 mb-0">
                    Pratinjau riwayat bimbingan tiap mahasiswa lengkap dengan status minimal 12 sesi serta tombol unduh PDF/Excel satuan maupun massal.
                </p>
            </div>
            <div class="d-flex gap-2">
                <a href="{{ route('dewan-skripsi.pusat-cetak.pdf', ['report_type' => 'logbook_massal']) }}" class="btn btn-sm btn-primary fw-bolder">
                    Cetak Massal PDF
                </a>
                <a href="{{ route('dewan-skripsi.pusat-cetak.excel', ['report_type' => 'logbook_massal']) }}" class="btn btn-sm btn-light-primary fw-bolder">
                    Ekspor Massal Excel
                </a>
            </div>
        </div>
    </div>
</div>

<!-- Filter -->
<div class="card shadow-sm mb-6">
    <div class="card-body py-4">
        <form method="GET" action="{{ route('dewan-skripsi.logbook.index') }}" class="row g-3 align-items-center">
            <div class="col-md-4">
                <select name="status_sesi" class="form-select form-select-sm form-select-solid">
                    <option value="semua" {{ $statusSesi === 'semua' ? 'selected' : '' }}>Semua Status Bimbingan</option>
                    <option value="memenuhi" {{ $statusSesi === 'memenuhi' ? 'selected' : '' }}>Memenuhi Minimal 12 Sesi</option>
                    <option value="belum" {{ $statusSesi === 'belum' ? 'selected' : '' }}>Belum Memenuhi (&lt;12 Sesi)</option>
                </select>
            </div>
            <div class="col-md-6">
                <input type="text" name="search" value="{{ $search }}" class="form-control form-control-sm form-control-solid" placeholder="Cari Nama Mahasiswa, NIM, atau Judul Skripsi..." />
            </div>
            <div class="col-md-2 d-flex gap-2">
                <button type="submit" class="btn btn-sm btn-primary fw-bolder flex-grow-1">Cari</button>
                @if ($search !== '' || $statusSesi !== 'semua')
                    <a href="{{ route('dewan-skripsi.logbook.index') }}" class="btn btn-sm btn-light fw-bold">Reset</a>
                @endif
            </div>
        </form>
    </div>
</div>

<!-- Tabel Logbook Per Mahasiswa -->
<div class="card shadow-sm">
    <div class="card-body pt-4">
        <div class="table-responsive">
            <table class="table table-row-bordered table-row-gray-200 align-middle gs-3 gy-4">
                <thead>
                    <tr class="fw-bolder text-muted fs-8 text-uppercase bg-light">
                        <th>Mahasiswa</th>
                        <th>Dosen Pembimbing</th>
                        <th>Sesi &amp; Kepatuhan</th>
                        <th>Riwayat Draf Terakhir</th>
                        <th class="text-end">Unduh Logbook</th>
                    </tr>
                </thead>
                <tbody class="fs-7">
                    @forelse ($skripsis as $item)
                        @php
                            $sesi = $item->effectiveTotalBimbingan();
                            $memenuhi = $item->isMemenuhiBimbinganMinimum();
                        @endphp
                        <tr>
                            <td>
                                <div class="fw-bolder text-dark">{{ $item->mahasiswa?->name ?? '-' }}</div>
                                <div class="text-muted fs-8 font-monospace">{{ $item->mahasiswa?->nomor_induk ?? '-' }}</div>
                                <div class="text-gray-700 fs-8 mt-1">{{ $item->judul }}</div>
                            </td>
                            <td>
                                <div class="fs-8 fw-semibold">{{ $item->nama_pembimbing_1 }}</div>
                                <div class="fs-9 text-muted">P2: {{ $item->nama_pembimbing_2 }}</div>
                            </td>
                            <td>
                                <div class="fw-bolder text-primary">{{ $sesi }}/12 Sesi</div>
                                <span class="badge badge-light-{{ $memenuhi ? 'success' : 'warning' }} fs-9 fw-bolder">
                                    {{ $memenuhi ? 'Memenuhi Standar' : 'Belum Memenuhi' }}
                                </span>
                            </td>
                            <td>
                                @php $latestDok = $item->mahasiswa?->skripsiDokumens?->first(); @endphp
                                @if ($latestDok)
                                    <div class="fw-bold fs-8 text-dark">{{ $latestDok->bab_aktif }} ({{ $latestDok->versi }})</div>
                                    <div class="text-muted fs-9">{{ $latestDok->status_draf }}</div>
                                @else
                                    <span class="text-muted fs-8">Terhubung ke progres tahap {{ $item->tahap }}</span>
                                @endif
                            </td>
                            <td class="text-end">
                                <div class="d-inline-flex gap-2">
                                    <a href="{{ route('dewan-skripsi.pusat-cetak.index', ['report_type' => 'logbook_mahasiswa', 'mahasiswa_id' => $item->mahasiswa_id]) }}" class="btn btn-sm btn-light-primary fw-bolder">
                                        Pratinjau
                                    </a>
                                    <a href="{{ route('dewan-skripsi.pusat-cetak.pdf', ['report_type' => 'logbook_mahasiswa', 'mahasiswa_id' => $item->mahasiswa_id, 'include_cover' => 1, 'include_qr' => 1]) }}" class="btn btn-sm btn-primary fw-bolder">
                                        PDF
                                    </a>
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="5" class="text-center text-muted py-10">Belum ada data logbook mahasiswa.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        <div class="mt-4 d-flex justify-content-end">{{ $skripsis->links() }}</div>
    </div>
</div>
@endsection
