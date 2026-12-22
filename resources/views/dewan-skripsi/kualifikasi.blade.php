@extends('layouts.dewan_skripsi')

@section('title', 'Uji Kualifikasi — Dewan Skripsi')

@section('content')
<!-- Header -->
<div class="card card-flush shadow-sm mb-6 border-0" style="background: linear-gradient(135deg, #0E2046 0%, #0A1837 55%, #007CA8 100%);">
    <div class="card-body py-6 px-8 text-white">
        <span class="badge badge-light-primary fw-bolder fs-8 mb-2">TAHAP 1 &bull; UJI KUALIFIKASI</span>
        <h2 class="text-white fw-bolder mb-1">Plotting Penguji, Jadwal &amp; Approve Uji Kualifikasi</h2>
        <p class="text-gray-300 fs-7 mb-0">
            Data 4 syarat (PTESOL, Kewirausahaan, Kompetensi, Pilihan Jalur TA) diunggah oleh Admin. Dewan Skripsi memplot penguji, menetapkan jadwal uji kualifikasi, dan menekan tombol Approve setelah mahasiswa diuji.
        </p>
    </div>
</div>

<!-- 4 KPI -->
<div class="row g-4 mb-6">
    <div class="col-md-3 col-6">
        <div class="card shadow-sm h-100" style="border-left: 4px solid #0E2046;">
            <div class="card-body py-4">
                <span class="text-gray-500 fw-bold fs-8 text-uppercase d-block mb-1">Menunggu Plotting</span>
                <div class="fw-bolder fs-2x" style="color: #0E2046;">{{ $stats['menunggu'] }}</div>
            </div>
        </div>
    </div>
    <div class="col-md-3 col-6">
        <div class="card shadow-sm h-100" style="border-left: 4px solid #0284C7;">
            <div class="card-body py-4">
                <span class="text-gray-500 fw-bold fs-8 text-uppercase d-block mb-1">Dijadwalkan</span>
                <div class="fw-bolder fs-2x" style="color: #0284C7;">{{ $stats['dijadwalkan'] }}</div>
            </div>
        </div>
    </div>
    <div class="col-md-3 col-6">
        <div class="card shadow-sm h-100" style="border-left: 4px solid #00A3E0;">
            <div class="card-body py-4">
                <span class="text-gray-500 fw-bold fs-8 text-uppercase d-block mb-1">Lolos</span>
                <div class="text-primary fw-bolder fs-2x">{{ $stats['lolos'] }}</div>
            </div>
        </div>
    </div>
    <div class="col-md-3 col-6">
        <div class="card shadow-sm h-100" style="border-left: 4px solid #7DD3FC;">
            <div class="card-body py-4">
                <span class="text-gray-500 fw-bold fs-8 text-uppercase d-block mb-1">Tidak Lolos</span>
                <div class="fw-bolder fs-2x" style="color: #0369A1;">{{ $stats['belum_lolos'] }}</div>
            </div>
        </div>
    </div>
</div>

<!-- Filter Bar -->
<div class="card shadow-sm mb-6">
    <div class="card-body py-4">
        <form method="GET" action="{{ route('dewan-skripsi.kualifikasi.index') }}" class="row g-3 align-items-center">
            <div class="col-md-3">
                <select name="status_kualifikasi" class="form-select form-select-sm form-select-solid" data-control="select2" data-placeholder="Semua Status">
                    <option value="semua" {{ $filterStatus === '' || $filterStatus === 'semua' ? 'selected' : '' }}>Semua Status</option>
                    @foreach (['Menunggu Plotting', 'Dijadwalkan', 'Lolos', 'Tidak Lolos', 'Belum Lolos'] as $st)
                        <option value="{{ $st }}" {{ $filterStatus === $st ? 'selected' : '' }}>{{ $st }}</option>
                    @endforeach
                </select>
            </div>
            <div class="col-md-4">
                <select name="kepakaran" class="form-select form-select-sm form-select-solid" data-control="select2" data-placeholder="Filter Dosen Kepakaran">
                    <option value="">Semua Kepakaran Dosen ({{ $allDosens->count() }} Dosen)</option>
                    @foreach ($kepakaranOptions as $kp)
                        <option value="{{ $kp }}" {{ $filterKepakaran === $kp ? 'selected' : '' }}>Kepakaran: {{ $kp }}</option>
                    @endforeach
                </select>
            </div>
            <div class="col-md-3">
                <input type="text" name="search" value="{{ $search }}" class="form-control form-control-sm form-control-solid" placeholder="Cari Mahasiswa, NIM, Tema..." />
            </div>
            <div class="col-md-2 d-flex gap-2">
                <button type="submit" class="btn btn-sm btn-primary fw-bolder flex-grow-1">Terapkan</button>
                @if ($search !== '' || $filterStatus !== '' || $filterKepakaran !== '')
                    <a href="{{ route('dewan-skripsi.kualifikasi.index') }}" class="btn btn-sm btn-light fw-bold">Reset</a>
                @endif
            </div>
        </form>
    </div>
</div>

<!-- Table Ringkas Sesuai Permintaan -->
<div class="card shadow-sm">
    <div class="card-body pt-4">
        <div class="table-responsive">
            <table class="table table-row-bordered table-row-gray-200 align-middle gs-3 gy-4">
                <thead>
                    <tr class="fw-bolder text-muted fs-8 text-uppercase bg-light">
                        <th>Mahasiswa</th>
                        <th>Tema</th>
                        <th>Status Berkas</th>
                        <th>Jadwal Uji Kualifikasi</th>
                        <th>Status Uji Kualifikasi</th>
                        <th class="text-start">Aksi</th>
                    </tr>
                </thead>
                <tbody class="fs-7">
                    @forelse ($skripsis as $item)
                        @php
                            $eval4 = $item->evaluasiEmpatSyaratKualifikasi();
                            $statusBerkas = $item->status_berkas_kualifikasi === 'Siap' || $eval4['lengkap'] ? 'Siap' : 'Ada Catatan';
                            $assignedIds = $item->penguji_kualifikasi_ids ?? [];
                            $isLolos = $item->status_kualifikasi === 'Lolos';
                        @endphp
                        <tr>
                            <td>
                                <div class="fw-bolder text-dark">{{ $item->mahasiswa?->name ?? '-' }}</div>
                                <div class="text-muted fs-8 font-monospace">{{ $item->mahasiswa?->nomor_induk ?? '-' }}</div>
                            </td>
                            <td style="max-width: 240px;">
                                <span class="badge badge-light-primary fw-bold fs-9 mb-1">{{ ucfirst($item->jalur_tugas_akhir ?: ($item->jalur_kelulusan ?: 'skripsi')) }}</span>
                                <div class="text-gray-800 fs-8 fw-semibold">{{ $item->bidang_minat ?: $item->judul }}</div>
                            </td>
                            <td>
                                <span class="badge badge-light-{{ $statusBerkas === 'Siap' ? 'success' : 'warning' }} fw-bolder fs-8">
                                    {{ $statusBerkas }}
                                </span>
                                <div class="text-muted fs-9 mt-1">{{ $eval4['terpenuhi_count'] }}/4 syarat terunggah</div>
                            </td>
                            <td>
                                @if ($item->jadwal_kualifikasi)
                                    <div class="fw-bold text-primary fs-8">{{ $item->jadwal_kualifikasi->translatedFormat('d M Y, H:i') }} WIB</div>
                                    <div class="text-muted fs-9">{{ $item->ruangan_kualifikasi ?: config('simbim.ruang_prodi') }}</div>
                                @else
                                    <span class="text-muted fs-8">Belum dijadwalkan</span>
                                @endif
                                @if (! empty($assignedIds))
                                    <div class="fs-9 text-gray-700 mt-1">
                                        {{ count($assignedIds) }} penguji diplotting
                                    </div>
                                @endif
                            </td>
                            <td>
                                <span class="badge badge-light-{{ $isLolos ? 'success' : 'warning' }} fw-bolder fs-8">
                                    {{ $isLolos ? 'Lolos' : 'Tidak Lolos' }}
                                </span>
                            </td>
                            <td class="text-start">
                                <div class="d-inline-flex flex-wrap justify-content-start gap-2">
                                    <button type="button" class="btn btn-sm btn-light-primary fw-bolder" data-bs-toggle="modal" data-bs-target="#modal_kualifikasi_{{ $item->id }}">
                                        Plot Penguji
                                    </button>
                                    <form method="POST" action="{{ route('dewan-skripsi.kualifikasi.approve', $item) }}" class="d-inline">
                                        @csrf
                                        <input type="hidden" name="keputusan" value="{{ $isLolos ? 'Tidak Lolos' : 'Lolos' }}" />
                                        <button type="submit" class="btn btn-sm {{ $isLolos ? 'btn-light-primary' : 'btn-primary' }} fw-bolder">
                                            {{ $isLolos ? 'Lolos' : 'Approve' }}
                                        </button>
                                    </form>
                                </div>

                                <div class="modal fade text-start" id="modal_kualifikasi_{{ $item->id }}" tabindex="-1" aria-hidden="true">
                                    <div class="modal-dialog modal-dialog-centered modal-lg">
                                        <div class="modal-content">
                                            <form method="POST" action="{{ route('dewan-skripsi.kualifikasi.update', $item) }}">
                                                @csrf
                                                <input type="hidden" name="status_kualifikasi" value="{{ $item->status_kualifikasi === 'Lolos' ? 'Lolos' : 'Dijadwalkan' }}" />
                                                <div class="modal-header">
                                                    <h4 class="modal-title fw-bolder">Plotting Penguji &amp; Jadwal: {{ $item->mahasiswa?->name }}</h4>
                                                    <button type="button" class="btn btn-icon btn-sm btn-active-light-primary" data-bs-dismiss="modal">
                                                        <i class="fas fa-times fs-4"></i>
                                                    </button>
                                                </div>
                                                <div class="modal-body">
                                                    <div class="mb-4 p-3 rounded bg-light-primary fs-8">
                                                        <strong>Tema:</strong> {{ $item->bidang_minat ?: $item->judul }}<br>
                                                        <strong>Status 4 Berkas dari Admin:</strong> {{ $statusBerkas }} ({{ $eval4['terpenuhi_count'] }}/4 syarat)
                                                        @if ($item->catatan_berkas_kualifikasi)
                                                            <br><strong>Catatan Admin:</strong> {{ $item->catatan_berkas_kualifikasi }}
                                                        @endif
                                                    </div>

                                                    <div class="row g-4">
                                                        @for ($slot = 0; $slot < 3; $slot++)
                                                            <div class="col-md-4">
                                                                <label class="form-label fw-bold fs-8">Penguji {{ $slot + 1 }}</label>
                                                                <select name="penguji_kualifikasi_ids[]" class="form-select form-select-sm form-select-solid">
                                                                    <option value="">-- Pilih Penguji --</option>
                                                                    @foreach ($filteredDosens as $dsn)
                                                                        <option value="{{ $dsn->id }}" {{ (int) ($assignedIds[$slot] ?? 0) === (int) $dsn->id ? 'selected' : '' }}>
                                                                            {{ $dsn->name }} ({{ $dsn->bidang_kepakaran ?: 'Umum' }})
                                                                        </option>
                                                                    @endforeach
                                                                </select>
                                                            </div>
                                                        @endfor

                                                        <div class="col-md-6">
                                                            <label class="form-label fw-bold fs-8">Jadwal Uji Kualifikasi</label>
                                                            <input type="datetime-local" name="jadwal_kualifikasi" class="form-control form-control-sm form-control-solid" value="{{ $item->jadwal_kualifikasi?->format('Y-m-d\TH:i') }}" />
                                                        </div>
                                                        <div class="col-md-6">
                                                            <label class="form-label fw-bold fs-8">Ruangan / Tautan</label>
                                                            <input type="text" name="ruangan_kualifikasi" class="form-control form-control-sm form-control-solid" value="{{ $item->ruangan_kualifikasi ?: config('simbim.ruang_prodi') }}" />
                                                        </div>
                                                        <div class="col-12">
                                                            <label class="form-label fw-bold fs-8">Catatan Dewan</label>
                                                            <textarea name="catatan_kualifikasi" rows="2" class="form-control form-control-sm form-control-solid">{{ $item->catatan_kualifikasi }}</textarea>
                                                        </div>
                                                    </div>
                                                </div>
                                                <div class="modal-footer">
                                                    <button type="button" class="btn btn-sm btn-light" data-bs-dismiss="modal">Batal</button>
                                                    <button type="submit" class="btn btn-sm btn-primary fw-bolder">Simpan Plotting &amp; Jadwal</button>
                                                </div>
                                            </form>
                                        </div>
                                    </div>
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="6" class="text-center text-muted py-10">Belum ada data syarat Uji Kualifikasi dari Admin.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        <div class="mt-4 d-flex justify-content-end">{{ $skripsis->links() }}</div>
    </div>
</div>
@endsection
