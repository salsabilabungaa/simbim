@extends('layouts.dewan_skripsi')

@section('title', 'Penetapan Pembimbing & SK Massal — Dewan Skripsi')

@section('content')
<div class="card card-flush shadow-sm mb-6 border-0" style="background: linear-gradient(135deg, #0E2046 0%, #0A1837 55%, #007CA8 100%);">
    <div class="card-body py-6 px-8 text-white d-flex flex-wrap align-items-center justify-content-between gap-4">
        <div>
            <span class="badge badge-light-primary fw-bolder fs-8 mb-2">PENETAPAN PEMBIMBING &amp; SK MASSAL PER GELOMBANG</span>
            <h2 class="text-white fw-bolder mb-1">Import Plotting Pembimbing &amp; Generator SK Massal</h2>
            <p class="text-gray-300 fs-7 mb-0">
                Masukkan data plotting pembimbing melalui template Excel/CSV (seperti import akun Admin) atau atur manual di BIMASTI. Seluruh mahasiswa dalam satu gelombang diterbitkan dalam 1 SK PDF massal.
            </p>
        </div>
        <div class="d-flex flex-wrap gap-2">
            <a href="{{ route('dewan-skripsi.pembimbing.template', 'xlsx') }}" class="btn btn-sm btn-light-primary fw-bolder">Template Excel (.xlsx)</a>
            <a href="{{ route('dewan-skripsi.pembimbing.template', 'csv') }}" class="btn btn-sm btn-light fw-bolder">Template CSV</a>
        </div>
    </div>
</div>

<!-- Import Massal & Terbitkan SK Massal per Gelombang -->
<div class="row g-5 mb-6">
    <div class="col-lg-7">
        <div class="card shadow-sm h-100">
            <div class="card-header border-0 pt-5 pb-2">
                <h3 class="card-title fw-bolder text-dark fs-5">Import Plotting Pembimbing Massal (.xlsx / .csv)</h3>
            </div>
            <div class="card-body pt-2">
                <div class="fs-8 text-muted mb-3">
                    Kolom template: <code>nama_mahasiswa</code>, <code>jalur_dipilih</code> (<code>skripsi</code>/<code>artikel</code>), <code>fokus_penelitian</code>, <code>rekomendasi_pembimbing</code> <em>(opsional — jika kosong, Dewan isi manual lewat BIMASTI)</em>.
                </div>
                <form method="POST" action="{{ route('dewan-skripsi.pembimbing.import') }}" enctype="multipart/form-data" class="row g-3 align-items-end">
                    @csrf
                    <div class="col-md-5">
                        <label class="form-label fw-bold fs-8 required">Nama Gelombang</label>
                        <input type="text" name="gelombang_sk" class="form-control form-control-sm form-control-solid" value="Gelombang 1 - {{ date('Y') }}" required />
                    </div>
                    <div class="col-md-4">
                        <label class="form-label fw-bold fs-8 required">File Spreadsheet</label>
                        <input type="file" name="file" class="form-control form-control-sm form-control-solid" accept=".xlsx,.csv" required />
                    </div>
                    <div class="col-md-3 d-grid">
                        <button type="submit" class="btn btn-sm btn-primary fw-bolder">Import Data</button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <div class="col-lg-5">
        <div class="card shadow-sm h-100">
            <div class="card-header border-0 pt-5 pb-2">
                <h3 class="card-title fw-bolder text-dark fs-5">Terbitkan &amp; Unduh 1 SK Massal</h3>
            </div>
            <div class="card-body pt-2">
                <form method="POST" action="{{ route('dewan-skripsi.pembimbing.sk-massal.store') }}" class="row g-3 mb-3">
                    @csrf
                    <div class="col-md-6">
                        <label class="form-label fw-bold fs-8 required">Gelombang</label>
                        <input type="text" name="gelombang_sk" list="gelombang_sk_list" class="form-control form-control-sm form-control-solid" value="{{ $gelombangList[0] ?? 'Gelombang 1 - '.date('Y') }}" required />
                        <datalist id="gelombang_sk_list">
                            @foreach ($gelombangList as $gel)
                                <option value="{{ $gel }}"></option>
                            @endforeach
                        </datalist>
                    </div>
                    <div class="col-md-6">
                        <label class="form-label fw-bold fs-8">Nomor SK (Opsional)</label>
                        <input type="text" name="nomor_sk_pembimbing" class="form-control form-control-sm form-control-solid" placeholder="Otomatis jika kosong" />
                    </div>
                    <div class="col-12 d-flex flex-wrap gap-2">
                        <button type="submit" class="btn btn-sm btn-primary fw-bolder flex-grow-1">Terbitkan SK Massal</button>
                        @if (! empty($gelombangList))
                            <a href="{{ route('dewan-skripsi.pembimbing.sk-massal.pdf', ['gelombang' => $gelombangList[0]]) }}" class="btn btn-sm btn-light-primary fw-bolder">
                                Unduh SK PDF ({{ $gelombangList[0] }})
                            </a>
                        @endif
                    </div>
                </form>
            </div>
        </div>
    </div>
</div>

<!-- Filter Bar -->
<div class="card shadow-sm mb-6">
    <div class="card-body py-4">
        <form method="GET" action="{{ route('dewan-skripsi.pembimbing.index') }}" class="row g-3 align-items-center">
            <div class="col-md-3">
                <select name="jalur" class="form-select form-select-sm form-select-solid">
                    <option value="semua" {{ $jalur === 'semua' ? 'selected' : '' }}>Semua Alur &amp; Status SK</option>
                    <option value="usulan_mahasiswa" {{ $jalur === 'usulan_mahasiswa' ? 'selected' : '' }}>Ada Rekomendasi Pembimbing</option>
                    <option value="penunjukan_langsung" {{ $jalur === 'penunjukan_langsung' ? 'selected' : '' }}>Isi Manual Dewan</option>
                    <option value="belum_sk" {{ $jalur === 'belum_sk' ? 'selected' : '' }}>Belum Ada SK</option>
                    <option value="sudah_sk" {{ $jalur === 'sudah_sk' ? 'selected' : '' }}>SK Sudah Terbit</option>
                </select>
            </div>
            <div class="col-md-4">
                <select name="kepakaran" class="form-select form-select-sm form-select-solid">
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
                        <th>Nama Mahasiswa</th>
                        <th>Jalur &amp; Fokus Penelitian</th>
                        <th>Pembimbing Ditetapkan</th>
                        <th>Gelombang &amp; Nomor SK</th>
                        <th class="text-start">Aksi</th>
                    </tr>
                </thead>
                <tbody class="fs-7">
                    @forelse ($skripsis as $item)
                        <tr>
                            <td>
                                <div class="fw-bolder text-dark">{{ $item->mahasiswa?->name ?? '-' }}</div>
                                <div class="text-muted fs-8 font-monospace">{{ $item->mahasiswa?->nomor_induk ?? '-' }}</div>
                            </td>
                            <td style="max-width: 260px;">
                                <span class="badge badge-light-primary fs-9 fw-bold mb-1">{{ ucfirst($item->jalur_tugas_akhir ?: ($item->jalur_kelulusan ?: 'skripsi')) }}</span>
                                <div class="text-gray-800 fs-8">{{ $item->bidang_minat ?: $item->judul }}</div>
                                @if ($item->rekomendasi_pembimbing_teks)
                                    <div class="text-muted fs-9 mt-1">Rekomendasi: {{ $item->rekomendasi_pembimbing_teks }}</div>
                                @endif
                            </td>
                            <td>
                                <div class="fs-8">
                                    <div><span class="badge badge-light-primary fs-9 me-1">P1</span> <strong>{{ $item->nama_pembimbing_1 }}</strong></div>
                                    <div class="mt-1"><span class="badge badge-light fs-9 me-1">P2</span> {{ $item->nama_pembimbing_2 }}</div>
                                </div>
                            </td>
                            <td>
                                @if ($item->gelombang_sk)
                                    <div class="badge badge-light-primary fs-9 mb-1">{{ $item->gelombang_sk }}</div>
                                @endif
                                @if ($item->nomor_sk_pembimbing)
                                    <div class="fw-bold text-dark fs-8">{{ $item->nomor_sk_pembimbing }}</div>
                                @else
                                    <div class="text-muted fs-8">SK Belum Diterbitkan</div>
                                @endif
                            </td>
                            <td class="text-start">
                                <div class="d-inline-flex justify-content-start gap-2">
                                    <button type="button" class="btn btn-sm btn-primary fw-bolder" data-bs-toggle="modal" data-bs-target="#modal_sk_{{ $item->id }}">
                                        Atur Pembimbing
                                    </button>
                                    @if ($item->nomor_sk_pembimbing)
                                        <a href="{{ route('dewan-skripsi.pembimbing.sk-pdf', $item) }}" class="btn btn-sm btn-light-primary fw-bolder">
                                            SK PDF
                                        </a>
                                    @endif
                                </div>

                                <div class="modal fade text-start" id="modal_sk_{{ $item->id }}" tabindex="-1" aria-hidden="true">
                                    <div class="modal-dialog modal-dialog-centered">
                                        <div class="modal-content">
                                            <form method="POST" action="{{ route('dewan-skripsi.pembimbing.update', $item) }}">
                                                @csrf
                                                <div class="modal-header">
                                                    <h4 class="modal-title fw-bolder">Penetapan Pembimbing: {{ $item->mahasiswa?->name }}</h4>
                                                    <button type="button" class="btn btn-icon btn-sm btn-active-light-primary" data-bs-dismiss="modal">
                                                        <i class="fas fa-times fs-4"></i>
                                                    </button>
                                                </div>
                                                <div class="modal-body">
                                                    <div class="mb-4">
                                                        <label class="form-label fw-bold fs-8 required">Alur Penetapan</label>
                                                        <select name="jalur_pembimbing" class="form-select form-select-sm form-select-solid" required>
                                                            <option value="usulan_mahasiswa" {{ $item->jalur_pembimbing === 'usulan_mahasiswa' ? 'selected' : '' }}>Validasi Rekomendasi / Usulan</option>
                                                            <option value="penunjukan_langsung" {{ $item->jalur_pembimbing !== 'usulan_mahasiswa' ? 'selected' : '' }}>Isi Manual Dewan (Kepakaran)</option>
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
                                                        <label class="form-label fw-bold fs-8">Nomor SK Pembimbing (Opsional)</label>
                                                        <input type="text" name="nomor_sk_pembimbing" class="form-control form-control-sm form-control-solid" value="{{ $item->nomor_sk_pembimbing }}" />
                                                    </div>
                                                </div>
                                                <div class="modal-footer">
                                                    <button type="button" class="btn btn-sm btn-light" data-bs-dismiss="modal">Batal</button>
                                                    <button type="submit" class="btn btn-sm btn-primary fw-bolder">Simpan &amp; Sinkronkan</button>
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
