@extends('layouts.dewan_skripsi')

@section('title', 'Monitoring Bimbingan & Progres (Read-Only) — Dewan Skripsi')

@section('content')
<div class="card card-flush shadow-sm mb-6 border-0" style="background: linear-gradient(135deg, #0E2046 0%, #0A1837 55%, #007CA8 100%);">
    <div class="card-body py-6 px-8 text-white">
        <div class="d-flex flex-wrap align-items-center justify-content-between gap-3">
            <div>
                <div class="d-flex align-items-center gap-2 mb-2">
                    <span class="badge badge-light-primary fw-bolder fs-8">TAHAP 3 &bull; MODE READ-ONLY</span>
                    <span class="text-gray-300 fs-8">Kepatuhan Minimum 12 Kali Bimbingan</span>
                </div>
                <h2 class="text-white fw-bolder mb-1">Monitoring Bimbingan, Progres &amp; Status ACC</h2>
                <p class="text-gray-300 fs-7 mb-0">
                    Pemantauan real-time riwayat bimbingan, dokumentasi foto sesi, catatan revisi dosen (read-only), serta pemenuhan batas minimal 12 sesi bimbingan.
                </p>
            </div>
            <a href="{{ route('dewan-skripsi.pusat-cetak.index') }}" class="btn btn-sm btn-primary fw-bolder">
                Cetak Logbook &amp; Evidence
            </a>
        </div>
    </div>
</div>

<!-- 4 KPI -->
<div class="row g-4 mb-6">
    <div class="col-md-3 col-6">
        <div class="card shadow-sm h-100" style="border-left: 4px solid #0E2046;">
            <div class="card-body py-4">
                <span class="text-gray-500 fw-bold fs-8 text-uppercase d-block mb-1">Total Mahasiswa</span>
                <div class="fw-bolder fs-2x" style="color: #0E2046;">{{ $summary['total'] }}</div>
            </div>
        </div>
    </div>
    <div class="col-md-3 col-6">
        <div class="card shadow-sm h-100" style="border-left: 4px solid #0284C7;">
            <div class="card-body py-4">
                <span class="text-gray-500 fw-bold fs-8 text-uppercase d-block mb-1">Memenuhi &ge;12 Sesi</span>
                <div class="fw-bolder fs-2x" style="color: #0284C7;">{{ $summary['memenuhi_12'] }}</div>
            </div>
        </div>
    </div>
    <div class="col-md-3 col-6">
        <div class="card shadow-sm h-100" style="border-left: 4px solid #00A3E0;">
            <div class="card-body py-4">
                <span class="text-gray-500 fw-bold fs-8 text-uppercase d-block mb-1">Belum Memenuhi (&lt;12 Sesi)</span>
                <div class="text-primary fw-bolder fs-2x">{{ $summary['belum_12'] }}</div>
            </div>
        </div>
    </div>
    <div class="col-md-3 col-6">
        <div class="card shadow-sm h-100" style="border-left: 4px solid #7DD3FC;">
            <div class="card-body py-4">
                <span class="text-gray-500 fw-bold fs-8 text-uppercase d-block mb-1">Sudah ACC Pembimbing</span>
                <div class="fw-bolder fs-2x" style="color: #0369A1;">{{ $summary['sudah_acc'] }}</div>
            </div>
        </div>
    </div>
</div>

<!-- Filter Cepat -->
<div class="card shadow-sm mb-6">
    <div class="card-body py-4">
        <form method="GET" action="{{ route('dewan-skripsi.monitoring-bimbingan.index') }}" class="row g-3 align-items-center">
            <div class="col-md-2">
                <select name="tahun_akademik" class="form-select form-select-sm form-select-solid" data-control="select2">
                    <option value="">Semua Tahun Akd.</option>
                    @foreach ($tahunAkademiks as $ta)
                        <option value="{{ $ta }}" {{ $selectedTahun === $ta ? 'selected' : '' }}>{{ $ta }}</option>
                    @endforeach
                </select>
            </div>
            <div class="col-md-2">
                <select name="angkatan" class="form-select form-select-sm form-select-solid" data-control="select2">
                    <option value="">Semua Angkatan</option>
                    @foreach ($angkatans as $ang)
                        <option value="{{ $ang }}" {{ $selectedAngkatan === $ang ? 'selected' : '' }}>Angkatan {{ $ang }}</option>
                    @endforeach
                </select>
            </div>
            <div class="col-md-2">
                <select name="dosen_id" class="form-select form-select-sm form-select-solid" data-control="select2">
                    <option value="">Semua Pembimbing</option>
                    @foreach ($dosens as $dsn)
                        <option value="{{ $dsn->id }}" {{ (int) $selectedDosenId === (int) $dsn->id ? 'selected' : '' }}>{{ $dsn->name }}</option>
                    @endforeach
                </select>
            </div>
            <div class="col-md-2">
                <select name="status_acc" class="form-select form-select-sm form-select-solid">
                    <option value="semua">Semua ACC</option>
                    <option value="acc" {{ $selectedStatusAcc === 'acc' ? 'selected' : '' }}>Sudah ACC</option>
                    <option value="belum_acc" {{ $selectedStatusAcc === 'belum_acc' ? 'selected' : '' }}>Belum ACC</option>
                </select>
            </div>
            <div class="col-md-2">
                <select name="status_sesi" class="form-select form-select-sm form-select-solid">
                    <option value="semua">Semua Jumlah Sesi</option>
                    <option value="memenuhi" {{ $selectedStatusSesi === 'memenuhi' ? 'selected' : '' }}>Memenuhi (&ge;12 Sesi)</option>
                    <option value="belum_memenuhi" {{ $selectedStatusSesi === 'belum_memenuhi' ? 'selected' : '' }}>Belum (&lt;12 Sesi)</option>
                </select>
            </div>
            <div class="col-md-2 d-flex gap-2">
                <input type="text" name="search" value="{{ $search }}" class="form-control form-control-sm form-control-solid" placeholder="Cari Mhs..." />
                <button type="submit" class="btn btn-sm btn-primary fw-bolder">Cari</button>
            </div>
        </form>
    </div>
</div>

<!-- Table Read-Only -->
<div class="card shadow-sm">
    <div class="card-body pt-4">
        <div class="table-responsive">
            <table class="table table-row-bordered table-row-gray-200 align-middle gs-3 gy-4">
                <thead>
                    <tr class="fw-bolder text-muted fs-8 text-uppercase bg-light">
                        <th>Mahasiswa &amp; Pembimbing</th>
                        <th>Kepatuhan Minimum (12x)</th>
                        <th>Progres &amp; Status ACC</th>
                        <th class="text-end">Bukti &amp; Catatan (Read-Only)</th>
                    </tr>
                </thead>
                <tbody class="fs-7">
                    @forelse ($skripsis as $item)
                        @php
                            $sesiCount = $item->effectiveTotalBimbingan();
                            $memenuhi = $item->isMemenuhiBimbinganMinimum();
                            $dokumens = $item->mahasiswa?->skripsiDokumens ?? collect();
                        @endphp
                        <tr>
                            <td>
                                <div class="fw-bolder text-dark">{{ $item->mahasiswa?->name ?? '-' }}</div>
                                <div class="text-muted fs-8 font-monospace">{{ $item->mahasiswa?->nomor_induk ?? '-' }} &bull; Angk. {{ $item->angkatan ?: '2021' }}</div>
                                <div class="fs-8 text-primary fw-bold mt-1">Pembimbing 1: {{ $item->nama_pembimbing_1 }}</div>
                            </td>
                            <td>
                                <div class="fw-bolder fs-6 {{ $memenuhi ? 'text-success' : 'text-primary' }}">
                                    {{ $sesiCount }}/12 Sesi
                                </div>
                                <span class="badge badge-light-{{ $memenuhi ? 'success' : 'warning' }} fw-bolder fs-9">
                                    {{ $memenuhi ? 'Memenuhi' : 'Belum Memenuhi' }}
                                </span>
                            </td>
                            <td>
                                <div class="d-flex align-items-center gap-2 mb-1">
                                    <div class="progress h-6px w-100px bg-gray-200 rounded">
                                        <div class="progress-bar bg-primary rounded" style="width: {{ $item->progres_tahap_persen }}%"></div>
                                    </div>
                                    <span class="fw-bolder fs-8 text-primary">{{ $item->progres_tahap_persen }}%</span>
                                </div>
                                <span class="badge badge-light-{{ $item->acc_pembimbing ? 'success' : 'primary' }} fw-bolder fs-9">
                                    {{ $item->acc_pembimbing ? 'Sudah ACC Pembimbing' : 'Dalam Proses Bimbingan' }}
                                </span>
                            </td>
                            <td class="text-end">
                                <button type="button" class="btn btn-sm btn-light-primary fw-bolder" data-bs-toggle="modal" data-bs-target="#modal_ro_{{ $item->id }}">
                                    Lihat Catatan &amp; Foto (Read-Only)
                                </button>

                                <div class="modal fade text-start" id="modal_ro_{{ $item->id }}" tabindex="-1" aria-hidden="true">
                                    <div class="modal-dialog modal-dialog-centered modal-lg">
                                        <div class="modal-content">
                                            <div class="modal-header">
                                                <h4 class="modal-title fw-bolder">Riwayat &amp; Catatan Revisi (Read-Only): {{ $item->mahasiswa?->name }}</h4>
                                                <button type="button" class="btn btn-icon btn-sm btn-active-light-primary" data-bs-dismiss="modal">
                                                    <i class="fas fa-times fs-4"></i>
                                                </button>
                                            </div>
                                            <div class="modal-body">
                                                <div class="alert alert-light-primary border border-primary border-dashed p-3 fs-8 mb-4">
                                                    Akses Dewan Skripsi bersifat <strong>Read-Only</strong>: catatan review dan anotasi milik Dosen Pembimbing tidak dapat diubah oleh Dewan Skripsi.
                                                </div>
                                                <div class="mb-4">
                                                    <div class="fw-bolder text-dark fs-7 mb-2">Catatan Terakhir Pembimbing:</div>
                                                    <div class="p-3 bg-light rounded fs-8 text-gray-800">{{ $item->catatan_pembimbing ?: 'Belum ada catatan akhir pembimbing.' }}</div>
                                                </div>
                                                <div class="fw-bolder text-dark fs-7 mb-2">Log Draf &amp; Dokumentasi Sesi ({{ $dokumens->count() }} Entri):</div>
                                                @forelse ($dokumens as $dok)
                                                    <div class="border border-gray-200 rounded p-3 mb-2 fs-8">
                                                        <div class="d-flex justify-content-between fw-bolder">
                                                            <span>{{ $dok->bab_aktif }} ({{ $dok->versi }}) — {{ $dok->nama_file }}</span>
                                                            <span class="badge badge-light-primary">{{ $dok->status_draf }}</span>
                                                        </div>
                                                        <div class="text-muted mt-1">{{ $dok->catatan_akhir_dosen ?: 'Tidak ada catatan tambahan.' }}</div>
                                                        <div class="text-primary mt-1">Foto Dokumentasi: Dokumentasi_Sesi_{{ $item->mahasiswa?->nomor_induk }}_{{ $dok->versi }}.jpg</div>
                                                    </div>
                                                @empty
                                                    <div class="text-muted fs-8">Belum ada berkas draf yang diunggah pada repositori bimbingan.</div>
                                                @endforelse
                                            </div>
                                            <div class="modal-footer">
                                                <button type="button" class="btn btn-sm btn-light" data-bs-dismiss="modal">Tutup</button>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="4" class="text-center text-muted py-10">Tidak ada data bimbingan yang cocok.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        <div class="mt-4 d-flex justify-content-end">{{ $skripsis->links() }}</div>
    </div>
</div>
@endsection
