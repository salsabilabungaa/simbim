@extends('layouts.admin')

@section('title', 'Berkas Pasca Ujian Sidang (5 Berkas) — Admin')

@section('content')
<div class="card card-flush shadow-sm mb-6 border-0" style="background: linear-gradient(135deg, #0E2046 0%, #0A1837 55%, #007CA8 100%);">
    <div class="card-body py-6 px-8 text-white d-flex flex-wrap align-items-center justify-content-between gap-4">
        <div>
            <span class="badge badge-light-primary fw-bolder fs-8 mb-2">AKADEMIK &bull; BERKAS SETELAH UJIAN SIDANG</span>
            <h2 class="text-white fw-bolder mb-1">Unggah Dokumen Massal Pasca Ujian Sidang (5 Berkas)</h2>
            <p class="text-gray-300 fs-7 mb-0">
                Daftar mahasiswa yang ujian sidangnya sudah di-approve terlaksana oleh Dewan Skripsi. Input 5 syarat berkas akademik pasca-sidang secara massal (.xlsx/.csv) atau satuan.
            </p>
        </div>
        <div class="d-flex flex-wrap gap-2">
            <a href="{{ route('admin.berkas-pasca-sidang.template', 'xlsx') }}" class="btn btn-sm btn-light-primary fw-bolder">Template Excel (.xlsx)</a>
            <a href="{{ route('admin.berkas-pasca-sidang.template', 'csv') }}" class="btn btn-sm btn-light fw-bolder">Template CSV</a>
        </div>
    </div>
</div>

<!-- Upload Massal -->
<div class="card shadow-sm mb-6">
    <div class="card-body py-5">
        <form method="POST" action="{{ route('admin.berkas-pasca-sidang.import') }}" enctype="multipart/form-data" class="row g-3 align-items-end">
            @csrf
            <div class="col-md-8">
                <label class="form-label fw-bolder fs-7 text-dark mb-1">Unggah Dokumen Massal 5 Syarat Pasca Sidang (.xlsx / .csv)</label>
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
        <h3 class="card-title fw-bolder text-dark fs-5">Mahasiswa Pasca Ujian Sidang ({{ $stats['lengkap'] }}/{{ $stats['siap_input'] }} Lengkap)</h3>
        <form method="GET" action="{{ route('admin.berkas-pasca-sidang.index') }}" class="d-flex gap-2">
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
                        <th>Tanggal Approve Ujian</th>
                        <th>Kelengkapan (5 Berkas)</th>
                        <th>Status</th>
                        <th class="text-end">Aksi</th>
                    </tr>
                </thead>
                <tbody class="fs-7">
                    @forelse ($skripsis as $item)
                        @php $ev5 = $item->evaluasiBerkasPascaSidang5(); @endphp
                        <tr>
                            <td>
                                <div class="fw-bolder text-dark">{{ $item->mahasiswa?->name ?? '-' }}</div>
                                <div class="text-muted fs-8 font-monospace">{{ $item->mahasiswa?->nomor_induk ?? '-' }}</div>
                            </td>
                            <td>
                                <div class="fw-bold text-gray-800 fs-8">{{ $item->tanggal_approve_sidang_terlaksana?->translatedFormat('d M Y, H:i') ?? 'Terlaksana' }}</div>
                            </td>
                            <td>
                                <div class="fw-bolder text-primary fs-7">{{ $ev5['terpenuhi_count'] }}/{{ $ev5['total'] }} Berkas</div>
                            </td>
                            <td>
                                <span class="badge badge-light-{{ $ev5['lengkap'] ? 'success' : 'warning' }} fw-bolder fs-8">
                                    {{ $ev5['lengkap'] ? 'Lengkap' : 'Belum Lengkap' }}
                                </span>
                            </td>
                            <td class="text-start">
                                <button type="button" class="btn btn-sm btn-primary fw-bolder" data-bs-toggle="modal" data-bs-target="#modal_pasca5_{{ $item->id }}">
                                    Input 5 Berkas
                                </button>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="5" class="text-center text-muted py-10">Belum ada mahasiswa yang ujian sidangnya di-approve terlaksana oleh Dewan Skripsi.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        <div class="mt-4 d-flex justify-content-end">{{ $skripsis->links() }}</div>
    </div>
</div>

<!-- Modals di luar table-responsive -->
@foreach ($skripsis as $item)
    @php $ev5 = $item->evaluasiBerkasPascaSidang5(); @endphp
    <div class="modal fade text-start" id="modal_pasca5_{{ $item->id }}" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered modal-lg modal-dialog-scrollable">
            <div class="modal-content" style="max-height: calc(100vh - 3.5rem); display: flex; flex-direction: column;">
                <form method="POST" action="{{ route('admin.berkas-pasca-sidang.update', $item) }}" class="d-flex flex-column overflow-hidden" style="min-height: 0; flex: 1 1 auto;">
                    @csrf
                    <div class="modal-header flex-shrink-0">
                        <h4 class="modal-title fw-bolder">Berkas Pasca Ujian Sidang: {{ $item->mahasiswa?->name }}</h4>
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
                                        <th>Berkas Pasca Ujian Sidang (AKADEMIK)</th>
                                        <th class="w-90px text-center">Ada</th>
                                        <th class="w-220px">Keterangan</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    @php $idx = 1; @endphp
                                    @foreach ($ev5['items'] as $key => $rowItem)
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
                        <button type="submit" class="btn btn-sm btn-primary fw-bolder">Simpan Berkas Pasca Sidang</button>
                    </div>
                </form>
            </div>
        </div>
    </div>
@endforeach
@endsection
