@extends('layouts.admin')

@section('title', 'Syarat Pendaftaran Ujian Sidang (15 Berkas) — Admin')

@section('content')
<div class="card card-flush shadow-sm mb-6 border-0" style="background: linear-gradient(135deg, #0E2046 0%, #0A1837 55%, #007CA8 100%);">
    <div class="card-body py-6 px-8 text-white d-flex flex-wrap align-items-center justify-content-between gap-4">
        <div>
            <span class="badge badge-light-primary fw-bolder fs-8 mb-2">BERKAS KE PRODI &bull; DAFTAR PERIKSA 15 SYARAT SIDANG</span>
            <h2 class="text-white fw-bolder mb-1">Upload Syarat Pendaftaran Ujian Sidang (Skripsi/Artikel)</h2>
            <p class="text-gray-300 fs-7 mb-0">
                Admin mengunggah/memverifikasi 15 berkas pendaftaran ujian sidang sesuai Daftar Periksa Prodi. Data langsung masuk ke halaman Kelayakan &amp; Ujian Sidang Dewan Skripsi.
            </p>
        </div>
        <div class="d-flex flex-wrap gap-2">
            <a href="{{ route('admin.syarat-sidang.template', 'xlsx') }}" class="btn btn-sm btn-light-primary fw-bolder">Template Excel (.xlsx)</a>
            <a href="{{ route('admin.syarat-sidang.template', 'csv') }}" class="btn btn-sm btn-light fw-bolder">Template CSV</a>
        </div>
    </div>
</div>

<!-- Upload Massal Card -->
<div class="card shadow-sm mb-6">
    <div class="card-body py-5">
        <form method="POST" action="{{ route('admin.syarat-sidang.import') }}" enctype="multipart/form-data" class="row g-3 align-items-end">
            @csrf
            <div class="col-md-8">
                <label class="form-label fw-bolder fs-7 text-dark mb-1">Unggah Massal Checklist 15 Syarat Sidang (.xlsx / .csv)</label>
                <input type="file" name="file" class="form-control form-control-sm form-control-solid" accept=".xlsx,.csv" required />
            </div>
            <div class="col-md-4 d-grid">
                <button type="submit" class="btn btn-sm btn-primary fw-bolder">Proses Upload Massal</button>
            </div>
        </form>
    </div>
</div>

<!-- Table -->
<div class="card shadow-sm">
    <div class="card-header border-0 pt-5">
        <h3 class="card-title fw-bolder text-dark fs-5">Daftar Pemeriksaan 15 Berkas Sidang ({{ $stats['lengkap'] }}/{{ $stats['total'] }} Lengkap)</h3>
        <form method="GET" action="{{ route('admin.syarat-sidang.index') }}" class="d-flex gap-2">
            <input type="text" name="search" value="{{ $search }}" class="form-control form-control-sm form-control-solid w-220px" placeholder="Cari Mahasiswa, NIM..." />
            <button type="submit" class="btn btn-sm btn-primary fw-bolder">Cari</button>
        </form>
    </div>
    <div class="card-body pt-2">
        <div class="table-responsive">
            <table class="table table-row-bordered table-row-gray-200 align-middle gs-3 gy-4">
                <thead>
                    <tr class="fw-bolder text-muted fs-8 text-uppercase bg-light">
                        <th>Mahasiswa</th>
                        <th>Jalur &amp; Judul</th>
                        <th>Kelengkapan (15 Berkas)</th>
                        <th>Status Verifikasi</th>
                        <th class="text-start">Aksi</th>
                    </tr>
                </thead>
                <tbody class="fs-7">
                    @forelse ($skripsis as $item)
                        @php $ev15 = $item->evaluasiSyaratSidangProdi15(); @endphp
                        <tr>
                            <td>
                                <div class="fw-bolder text-dark">{{ $item->mahasiswa?->name ?? '-' }}</div>
                                <div class="text-muted fs-8 font-monospace">{{ $item->mahasiswa?->nomor_induk ?? '-' }}</div>
                            </td>
                            <td style="max-width: 280px;">
                                <span class="badge badge-light-primary fs-9 fw-bolder mb-1">{{ strtoupper($item->jalur_tugas_akhir ?: $item->jalur_kelulusan ?: 'SKRIPSI') }}</span>
                                <div class="text-gray-800 fs-8">{{ $item->judul }}</div>
                            </td>
                            <td>
                                <div class="fw-bolder text-primary fs-7">{{ $ev15['terpenuhi_count'] }}/{{ $ev15['total'] }} Berkas</div>
                                <div class="progress h-6px w-150px bg-light-primary mt-1">
                                    <div class="progress-bar bg-primary" style="width: {{ round(($ev15['terpenuhi_count'] / max(1, $ev15['total'])) * 100) }}%"></div>
                                </div>
                            </td>
                            <td>
                                <span class="badge badge-light-{{ $ev15['lengkap'] ? 'success' : 'warning' }} fw-bolder fs-8">
                                    {{ $ev15['lengkap'] ? 'Lengkap' : 'Belum Lengkap' }}
                                </span>
                            </td>
                            <td class="text-start">
                                <button type="button" class="btn btn-sm btn-primary fw-bolder" data-bs-toggle="modal" data-bs-target="#modal_sidang15_{{ $item->id }}">
                                    Input 15 Berkas
                                </button>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="5" class="text-center text-muted py-10">Belum ada data mahasiswa ujian sidang.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        <div class="mt-4 d-flex justify-content-end">{{ $skripsis->links() }}</div>
    </div>
</div>

<!-- Modals di luar table-responsive agar scrolling selalu lancar -->
@foreach ($skripsis as $item)
    @php $ev15 = $item->evaluasiSyaratSidangProdi15(); @endphp
    <div class="modal fade text-start" id="modal_sidang15_{{ $item->id }}" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered modal-lg modal-dialog-scrollable">
            <div class="modal-content" style="max-height: calc(100vh - 3.5rem); display: flex; flex-direction: column;">
                <form method="POST" action="{{ route('admin.syarat-sidang.update', $item) }}" class="d-flex flex-column overflow-hidden" style="min-height: 0; flex: 1 1 auto;">
                    @csrf
                    <div class="modal-header flex-shrink-0">
                        <h4 class="modal-title fw-bolder">Daftar Periksa 15 Berkas Sidang: {{ $item->mahasiswa?->name }}</h4>
                        <button type="button" class="btn btn-icon btn-sm btn-active-light-primary" data-bs-dismiss="modal">
                            <i class="fas fa-times fs-4"></i>
                        </button>
                    </div>
                    <div class="modal-body" style="overflow-y: auto; max-height: 62vh;">
                        <div class="table-responsive">
                            <table class="table table-bordered table-sm align-middle fs-8 mb-0">
                                <thead class="bg-light fw-bolder">
                                    <tr>
                                        <th class="w-40px text-center">No</th>
                                        <th>Berkas ke Prodi</th>
                                        <th class="w-90px text-center">Ada</th>
                                        <th class="w-220px">Keterangan</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    @php $idx = 1; @endphp
                                    @foreach ($ev15['items'] as $key => $rowItem)
                                        <tr>
                                            <td class="text-center fw-bold">{{ $idx++ }}</td>
                                            <td>{{ $rowItem['label'] }}</td>
                                            <td class="text-center">
                                                <input type="checkbox" class="form-check-input" name="items[{{ $key }}]" value="1" {{ $rowItem['terpenuhi'] ? 'checked' : '' }} />
                                            </td>
                                            <td>
                                                <input type="text" class="form-control form-control-sm form-control-solid" name="keterangan[{{ $key }}]" value="{{ $rowItem['keterangan'] }}" placeholder="Keterangan..." />
                                            </td>
                                        </tr>
                                    @endforeach
                                </tbody>
                            </table>
                        </div>
                    </div>
                    <div class="modal-footer flex-shrink-0">
                        <button type="button" class="btn btn-sm btn-light" data-bs-dismiss="modal">Batal</button>
                        <button type="submit" class="btn btn-sm btn-primary fw-bolder">Simpan Checklist &amp; Teruskan ke Dewan</button>
                    </div>
                </form>
            </div>
        </div>
    </div>
@endforeach
@endsection
