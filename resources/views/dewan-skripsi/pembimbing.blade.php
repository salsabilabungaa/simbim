@extends('layouts.dewan_skripsi')

@section('title', 'Penetapan Pembimbing & SK — Dewan Skripsi')

@section('content')
<div class="card card-flush shadow-sm mb-6 border-0" style="background: linear-gradient(135deg, #0E2046 0%, #0A1837 55%, #007CA8 100%);">
    <div class="card-body py-6 px-8 text-white">
        <span class="badge badge-light-primary fw-bolder fs-8 mb-2">PENETAPAN PEMBIMBING &amp; GENERATOR SK</span>
        <h2 class="text-white fw-bolder mb-1">Validasi Usulan Mahasiswa, Penunjukan Langsung &amp; Cetak SK PDF</h2>
        <p class="text-gray-300 fs-7 mb-0">
            Mendukung 2 alur penetapan pembimbing berbasis kepakaran dan langsung menghasilkan SK Penetapan Dosen Pembimbing (PDF dengan QR Validasi Digital).
        </p>
    </div>
</div>

<!-- 4 KPI -->
<div class="row g-4 mb-6">
    <div class="col-md-3 col-6">
        <div class="card shadow-sm h-100" style="border-left: 4px solid #0E2046;">
            <div class="card-body py-4">
                <span class="text-gray-500 fw-bold fs-8 text-uppercase d-block mb-1">Usulan Mhs Menunggu SK</span>
                <div class="fw-bolder fs-2x" style="color: #0E2046;">{{ $stats['usulan_menunggu'] }}</div>
            </div>
        </div>
    </div>
    <div class="col-md-3 col-6">
        <div class="card shadow-sm h-100" style="border-left: 4px solid #0284C7;">
            <div class="card-body py-4">
                <span class="text-gray-500 fw-bold fs-8 text-uppercase d-block mb-1">Penunjukan Langsung</span>
                <div class="fw-bolder fs-2x" style="color: #0284C7;">{{ $stats['penunjukan_langsung'] }}</div>
            </div>
        </div>
    </div>
    <div class="col-md-3 col-6">
        <div class="card shadow-sm h-100" style="border-left: 4px solid #00A3E0;">
            <div class="card-body py-4">
                <span class="text-gray-500 fw-bold fs-8 text-uppercase d-block mb-1">SK Pembimbing Terbit</span>
                <div class="text-primary fw-bolder fs-2x">{{ $stats['sk_terbit'] }}</div>
            </div>
        </div>
    </div>
    <div class="col-md-3 col-6">
        <div class="card shadow-sm h-100" style="border-left: 4px solid #7DD3FC;">
            <div class="card-body py-4">
                <span class="text-gray-500 fw-bold fs-8 text-uppercase d-block mb-1">Belum Ada Pembimbing</span>
                <div class="fw-bolder fs-2x" style="color: #0369A1;">{{ $stats['belum_pembimbing'] }}</div>
            </div>
        </div>
    </div>
</div>

<!-- Filter Bar -->
<div class="card shadow-sm mb-6">
    <div class="card-body py-4">
        <form method="GET" action="{{ route('dewan-skripsi.pembimbing.index') }}" class="row g-3 align-items-center">
            <div class="col-md-3">
                <select name="jalur" class="form-select form-select-sm form-select-solid" data-control="select2">
                    <option value="semua" {{ $jalur === 'semua' ? 'selected' : '' }}>Semua Alur &amp; Status SK</option>
                    <option value="usulan_mahasiswa" {{ $jalur === 'usulan_mahasiswa' ? 'selected' : '' }}>Jalur Usulan Mahasiswa</option>
                    <option value="penunjukan_langsung" {{ $jalur === 'penunjukan_langsung' ? 'selected' : '' }}>Jalur Penunjukan Langsung</option>
                    <option value="belum_sk" {{ $jalur === 'belum_sk' ? 'selected' : '' }}>Belum Ada Nomor SK</option>
                    <option value="sudah_sk" {{ $jalur === 'sudah_sk' ? 'selected' : '' }}>SK Sudah Terbit</option>
                </select>
            </div>
            <div class="col-md-4">
                <select name="kepakaran" class="form-select form-select-sm form-select-solid" data-control="select2">
                    <option value="">Semua Kepakaran Dosen</option>
                    @foreach ($kepakaranOptions as $kp)
                        <option value="{{ $kp }}" {{ $kepakaran === $kp ? 'selected' : '' }}>{{ $kp }}</option>
                    @endforeach
                </select>
            </div>
            <div class="col-md-3">
                <input type="text" name="search" value="{{ $search }}" class="form-control form-control-sm form-control-solid" placeholder="Cari Mahasiswa, NIM, Nomor SK..." />
            </div>
            <div class="col-md-2 d-flex gap-2">
                <button type="submit" class="btn btn-sm btn-primary fw-bolder flex-grow-1">Filter</button>
                @if ($search !== '' || $jalur !== 'semua' || $kepakaran !== '')
                    <a href="{{ route('dewan-skripsi.pembimbing.index') }}" class="btn btn-sm btn-light fw-bold">Reset</a>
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
                        <th>Mahasiswa &amp; Tema</th>
                        <th>Alur / Usulan Mahasiswa</th>
                        <th>Pembimbing Ditetapkan</th>
                        <th>Status SK Pembimbing</th>
                        <th class="text-end">Penetapan &amp; Unduh SK</th>
                    </tr>
                </thead>
                <tbody class="fs-7">
                    @forelse ($skripsis as $item)
                        <tr>
                            <td style="max-width: 260px;">
                                <div class="fw-bolder text-dark">{{ $item->mahasiswa?->name ?? '-' }}</div>
                                <div class="text-muted fs-8 font-monospace mb-1">{{ $item->mahasiswa?->nomor_induk ?? '-' }}</div>
                                <span class="badge badge-light-primary fs-9 fw-bold">{{ $item->bidang_minat ?: 'Umum PSTI' }}</span>
                                <div class="text-gray-700 fs-8 mt-1">{{ $item->judul }}</div>
                            </td>
                            <td>
                                @if ($item->jalur_pembimbing === 'usulan_mahasiswa')
                                    <span class="badge badge-light-primary fw-bolder fs-9 mb-1">Jalur Usulan Mahasiswa</span>
                                    <div class="fs-8 text-gray-800">Usulan: {{ $item->usulanPembimbing1?->name ?? $item->nama_pembimbing_1 }}</div>
                                    <div class="fs-9 text-primary fw-bold">{{ $item->status_persetujuan_usulan }}</div>
                                @else
                                    <span class="badge badge-light-info fw-bolder fs-9 mb-1">Penunjukan Langsung</span>
                                    <div class="fs-8 text-muted">Dipetakan berdasarkan kepakaran</div>
                                @endif
                            </td>
                            <td>
                                <div class="fs-8">
                                    <div><span class="badge badge-light-primary fs-9 me-1">P1</span> <strong>{{ $item->nama_pembimbing_1 }}</strong></div>
                                    <div class="mt-1"><span class="badge badge-light fs-9 me-1">P2</span> {{ $item->nama_pembimbing_2 }}</div>
                                </div>
                            </td>
                            <td>
                                @if ($item->nomor_sk_pembimbing)
                                    <span class="badge badge-light-success fw-bolder fs-8 mb-1">{{ $item->nomor_sk_pembimbing }}</span>
                                    <div class="text-muted fs-9">Tgl SK: {{ $item->tanggal_sk_pembimbing?->translatedFormat('d M Y') ?? '-' }}</div>
                                @else
                                    <span class="badge badge-light-warning fw-bolder fs-8">SK Belum Diterbitkan</span>
                                @endif
                            </td>
                            <td class="text-end">
                                <div class="d-inline-flex gap-2">
                                    <button type="button" class="btn btn-sm btn-primary fw-bolder" data-bs-toggle="modal" data-bs-target="#modal_sk_{{ $item->id }}">
                                        Tetapkan &amp; SK
                                    </button>
                                    @if ($item->nomor_sk_pembimbing)
                                        <a href="{{ route('dewan-skripsi.pembimbing.sk-pdf', $item) }}" class="btn btn-sm btn-light-primary fw-bolder">
                                            Unduh SK PDF
                                        </a>
                                    @endif
                                </div>

                                <div class="modal fade text-start" id="modal_sk_{{ $item->id }}" tabindex="-1" aria-hidden="true">
                                    <div class="modal-dialog modal-dialog-centered">
                                        <div class="modal-content">
                                            <form method="POST" action="{{ route('dewan-skripsi.pembimbing.update', $item) }}">
                                                @csrf
                                                <div class="modal-header">
                                                    <h4 class="modal-title fw-bolder">Penetapan Pembimbing &amp; SK</h4>
                                                    <button type="button" class="btn btn-icon btn-sm btn-active-light-primary" data-bs-dismiss="modal">
                                                        <i class="fas fa-times fs-4"></i>
                                                    </button>
                                                </div>
                                                <div class="modal-body">
                                                    <div class="mb-3 p-3 rounded bg-light fs-8">
                                                        <strong>Mahasiswa:</strong> {{ $item->mahasiswa?->name }} ({{ $item->mahasiswa?->nomor_induk }})<br>
                                                        <strong>Tema:</strong> {{ $item->bidang_minat ?: 'Umum PSTI' }}
                                                    </div>
                                                    <div class="mb-4">
                                                        <label class="form-label fw-bold fs-8 required">Alur Penetapan</label>
                                                        <select name="jalur_pembimbing" class="form-select form-select-sm form-select-solid" required>
                                                            <option value="usulan_mahasiswa" {{ $item->jalur_pembimbing === 'usulan_mahasiswa' ? 'selected' : '' }}>Validasi Usulan Mahasiswa</option>
                                                            <option value="penunjukan_langsung" {{ $item->jalur_pembimbing !== 'usulan_mahasiswa' ? 'selected' : '' }}>Penunjukan Langsung Berbasis Kepakaran</option>
                                                        </select>
                                                    </div>
                                                    <div class="mb-4">
                                                        <label class="form-label fw-bold fs-8 required">Dosen Pembimbing Utama (P1)</label>
                                                        <select name="pembimbing_1_id" class="form-select form-select-sm form-select-solid" required>
                                                            <option value="">-- Pilih Pembimbing 1 --</option>
                                                            @foreach ($dosens as $dsn)
                                                                <option value="{{ $dsn->id }}" {{ (int) $item->pembimbing_1_id === (int) $dsn->id ? 'selected' : '' }}>
                                                                    {{ $dsn->name }} — {{ $dsn->bidang_kepakaran ?: 'Umum' }}
                                                                </option>
                                                            @endforeach
                                                        </select>
                                                    </div>
                                                    <div class="mb-4">
                                                        <label class="form-label fw-bold fs-8">Dosen Pembimbing Pendamping (P2)</label>
                                                        <select name="pembimbing_2_id" class="form-select form-select-sm form-select-solid">
                                                            <option value="">-- Opsional --</option>
                                                            @foreach ($dosens as $dsn)
                                                                <option value="{{ $dsn->id }}" {{ (int) $item->pembimbing_2_id === (int) $dsn->id ? 'selected' : '' }}>
                                                                    {{ $dsn->name }} — {{ $dsn->bidang_kepakaran ?: 'Umum' }}
                                                                </option>
                                                            @endforeach
                                                        </select>
                                                    </div>
                                                    <div>
                                                        <label class="form-label fw-bold fs-8">Nomor SK Pembimbing (Otomatis jika dikosongkan)</label>
                                                        <input type="text" name="nomor_sk_pembimbing" class="form-control form-control-sm form-control-solid" value="{{ $item->nomor_sk_pembimbing }}" placeholder="Contoh: SK-PB/PSTI-PWK/2026/0001" />
                                                    </div>
                                                </div>
                                                <div class="modal-footer">
                                                    <button type="button" class="btn btn-sm btn-light" data-bs-dismiss="modal">Batal</button>
                                                    <button type="submit" class="btn btn-sm btn-primary fw-bolder">Terbitkan SK &amp; Sinkronkan</button>
                                                </div>
                                            </form>
                                        </div>
                                    </div>
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="5" class="text-center text-muted py-10">Belum ada data penetapan pembimbing.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        <div class="mt-4 d-flex justify-content-end">{{ $skripsis->links() }}</div>
    </div>
</div>
@endsection
