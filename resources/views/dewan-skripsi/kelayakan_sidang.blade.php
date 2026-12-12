@extends('layouts.dewan_skripsi')

@section('title', 'Kelayakan & Ujian Sidang — Dewan Skripsi')

@section('content')
<div class="card card-flush shadow-sm mb-6 border-0" style="background: linear-gradient(135deg, #0E2046 0%, #0A1837 55%, #007CA8 100%);">
    <div class="card-body py-6 px-8 text-white">
        <div class="d-flex flex-wrap align-items-center justify-content-between gap-3">
            <div>
                <span class="badge badge-light-primary fw-bolder fs-8 mb-2">TAHAP 4 &bull; KELAYAKAN &amp; UJIAN SIDANG</span>
                <h2 class="text-white fw-bolder mb-1">Monitoring 4 Syarat Daftar Sidang &amp; Plotting Ujian Sidang</h2>
                <p class="text-gray-300 fs-7 mb-0">
                    Validasi kelengkapan PTESOL (&ge;450), Sertifikat Kompetensi, Sertifikat Kewirausahaan, serta Jalur Kelulusan (Skripsi atau Publish Artikel tanpa wajib revisi pasca-sidang).
                </p>
            </div>
            <div class="d-flex gap-2">
                <a href="{{ route('dewan-skripsi.validasi-sidang') }}" class="btn btn-sm btn-primary fw-bolder">Approval Sidang</a>
                <a href="{{ route('dewan-skripsi.verifikasi-pasca-sidang') }}" class="btn btn-sm btn-light-primary fw-bolder">Verifikasi Pasca-Sidang</a>
            </div>
        </div>
    </div>
</div>

<!-- 4 KPI -->
<div class="row g-4 mb-6">
    <div class="col-md-3 col-6">
        <div class="card shadow-sm h-100" style="border-left: 4px solid #0E2046;">
            <div class="card-body py-4">
                <span class="text-gray-500 fw-bold fs-8 text-uppercase d-block mb-1">Skor PTESOL &ge; 450</span>
                <div class="fw-bolder fs-2x" style="color: #0E2046;">{{ $stats['ptesol_lolos'] }}</div>
            </div>
        </div>
    </div>
    <div class="col-md-3 col-6">
        <div class="card shadow-sm h-100" style="border-left: 4px solid #0284C7;">
            <div class="card-body py-4">
                <span class="text-gray-500 fw-bold fs-8 text-uppercase d-block mb-1">Jalur Publish Artikel</span>
                <div class="fw-bolder fs-2x" style="color: #0284C7;">{{ $stats['jalur_artikel'] }}</div>
            </div>
        </div>
    </div>
    <div class="col-md-3 col-6">
        <div class="card shadow-sm h-100" style="border-left: 4px solid #00A3E0;">
            <div class="card-body py-4">
                <span class="text-gray-500 fw-bold fs-8 text-uppercase d-block mb-1">Syarat Terverifikasi Admin</span>
                <div class="text-primary fw-bolder fs-2x">{{ $stats['terverifikasi'] }}</div>
            </div>
        </div>
    </div>
    <div class="col-md-3 col-6">
        <div class="card shadow-sm h-100" style="border-left: 4px solid #7DD3FC;">
            <div class="card-body py-4">
                <span class="text-gray-500 fw-bold fs-8 text-uppercase d-block mb-1">Sidang Terjadwal</span>
                <div class="fw-bolder fs-2x" style="color: #0369A1;">{{ $stats['terjadwal_sidang'] }}</div>
            </div>
        </div>
    </div>
</div>

<!-- Filter -->
<div class="card shadow-sm mb-6">
    <div class="card-body py-4">
        <form method="GET" action="{{ route('dewan-skripsi.kelayakan-sidang.index') }}" class="row g-3 align-items-center">
            <div class="col-md-3">
                <select name="jalur" class="form-select form-select-sm form-select-solid">
                    <option value="semua">Semua Jalur Kelulusan</option>
                    <option value="skripsi" {{ $jalur === 'skripsi' ? 'selected' : '' }}>Jalur Skripsi</option>
                    <option value="artikel" {{ $jalur === 'artikel' ? 'selected' : '' }}>Jalur Publish Artikel</option>
                </select>
            </div>
            <div class="col-md-3">
                <select name="verifikasi" class="form-select form-select-sm form-select-solid">
                    <option value="semua">Semua Status Admin</option>
                    <option value="terverifikasi" {{ $statusVerifikasi === 'terverifikasi' ? 'selected' : '' }}>Terverifikasi Admin</option>
                    <option value="belum" {{ $statusVerifikasi === 'belum' ? 'selected' : '' }}>Belum Diverifikasi</option>
                </select>
            </div>
            <div class="col-md-4">
                <input type="text" name="search" value="{{ $search }}" class="form-control form-control-sm form-control-solid" placeholder="Cari Mahasiswa, NIM, Judul..." />
            </div>
            <div class="col-md-2 d-flex gap-2">
                <button type="submit" class="btn btn-sm btn-primary fw-bolder flex-grow-1">Filter</button>
                @if ($search !== '' || $jalur !== 'semua' || $statusVerifikasi !== 'semua')
                    <a href="{{ route('dewan-skripsi.kelayakan-sidang.index') }}" class="btn btn-sm btn-light fw-bold">Reset</a>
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
                        <th>Mahasiswa &amp; Jalur</th>
                        <th>Monitoring 4 Syarat Sidang</th>
                        <th>Penguji &amp; Jadwal Sidang</th>
                        <th>Status Pasca-Sidang</th>
                        <th class="text-end">Aksi</th>
                    </tr>
                </thead>
                <tbody class="fs-7">
                    @forelse ($skripsis as $item)
                        @php $ev = $item->evaluasiEmpatSyaratSidang(); @endphp
                        <tr>
                            <td style="max-width: 240px;">
                                <div class="fw-bolder text-dark">{{ $item->mahasiswa?->name ?? '-' }}</div>
                                <div class="text-muted fs-8 font-monospace">{{ $item->mahasiswa?->nomor_induk ?? '-' }}</div>
                                <div class="mt-1">
                                    <span class="badge badge-light-primary fw-bolder fs-9">
                                        {{ $item->jalur_kelulusan === 'artikel' ? 'Jalur Publish Artikel' : 'Jalur Skripsi' }}
                                    </span>
                                </div>
                                <div class="mt-1">
                                    <span class="badge badge-light-{{ $item->syarat_sidang_terverifikasi_admin ? 'success' : 'warning' }} fs-9">
                                        {{ $item->syarat_sidang_terverifikasi_admin ? 'Terverifikasi Admin' : 'Menunggu Verifikasi Admin' }}
                                    </span>
                                </div>
                            </td>
                            <td>
                                <div class="d-flex flex-column gap-1 fs-8">
                                    <div>
                                        <span class="badge badge-light-{{ $ev['ptesol_valid'] ? 'success' : 'warning' }} fs-9 me-1">1. PTESOL</span>
                                        Skor: <strong>{{ $item->skor_ptesol ?? 'Belum diisi' }}</strong> (Min. 450)
                                    </div>
                                    <div>
                                        <span class="badge badge-light-{{ $ev['kompetensi_valid'] ? 'success' : 'warning' }} fs-9 me-1">2. Kompetensi</span>
                                        {{ $item->sertifikat_kompetensi ?: 'Belum ada berkas' }}
                                    </div>
                                    <div>
                                        <span class="badge badge-light-{{ $ev['kewirausahaan_valid'] ? 'success' : 'warning' }} fs-9 me-1">3. Kewirausahaan</span>
                                        {{ $item->sertifikat_kewirausahaan ?: 'Belum ada berkas' }}
                                    </div>
                                    <div>
                                        <span class="badge badge-light-{{ $ev['jalur_valid'] ? 'success' : 'warning' }} fs-9 me-1">4. Bukti Jalur</span>
                                        {{ $item->jalur_kelulusan === 'artikel' ? ($item->bukti_publish_artikel ?: 'Belum ada LoA/Bukti Artikel') : ($item->file_syarat_sidang ?: 'Naskah Skripsi') }}
                                    </div>
                                </div>
                            </td>
                            <td>
                                <div class="fs-8">
                                    <div>U1: <strong>{{ $item->nama_penguji_1 }}</strong></div>
                                    <div>U2: <strong>{{ $item->nama_penguji_2 }}</strong></div>
                                    <div>U3: <strong>{{ $item->nama_penguji_3 }}</strong></div>
                                    @if ($item->jadwal_sidang)
                                        <div class="text-primary fw-bold mt-1">{{ $item->jadwal_sidang->translatedFormat('d M Y, H:i') }} WIB</div>
                                        <div class="text-muted fs-9">{{ $item->ruangan_sidang }}</div>
                                    @endif
                                </div>
                            </td>
                            <td>
                                <span class="badge badge-light-primary fw-bolder fs-8 mb-1">{{ $item->status_kelulusan }}</span>
                                <div class="fs-9 text-muted">
                                    {{ $ev['wajib_revisi'] ? 'Wajib Revisi Pasca-Sidang' : 'Bebas Revisi Pasca-Sidang (Jalur Artikel)' }}
                                </div>
                            </td>
                            <td class="text-end">
                                <button type="button" class="btn btn-sm btn-primary fw-bolder" data-bs-toggle="modal" data-bs-target="#modal_sidang_{{ $item->id }}">
                                    Kelola Syarat &amp; Plot
                                </button>

                                <div class="modal fade text-start" id="modal_sidang_{{ $item->id }}" tabindex="-1" aria-hidden="true">
                                    <div class="modal-dialog modal-dialog-centered modal-lg">
                                        <div class="modal-content">
                                            <form method="POST" action="{{ route('dewan-skripsi.kelayakan-sidang.update', $item) }}">
                                                @csrf
                                                <div class="modal-header">
                                                    <h4 class="modal-title fw-bolder">Kelayakan 4 Syarat &amp; Sidang: {{ $item->mahasiswa?->name }}</h4>
                                                    <button type="button" class="btn btn-icon btn-sm btn-active-light-primary" data-bs-dismiss="modal">
                                                        <i class="fas fa-times fs-4"></i>
                                                    </button>
                                                </div>
                                                <div class="modal-body">
                                                    <div class="row g-4">
                                                        <div class="col-md-4">
                                                            <label class="form-label fw-bold fs-8">Skor PTESOL (Min. 450)</label>
                                                            <input type="number" name="skor_ptesol" class="form-control form-control-sm form-control-solid" value="{{ $item->skor_ptesol }}" />
                                                        </div>
                                                        <div class="col-md-4">
                                                            <label class="form-label fw-bold fs-8">Sertifikat Kompetensi (BNSP/MTCNA)</label>
                                                            <input type="text" name="sertifikat_kompetensi" class="form-control form-control-sm form-control-solid" value="{{ $item->sertifikat_kompetensi }}" />
                                                        </div>
                                                        <div class="col-md-4">
                                                            <label class="form-label fw-bold fs-8">Sertifikat Kewirausahaan</label>
                                                            <input type="text" name="sertifikat_kewirausahaan" class="form-control form-control-sm form-control-solid" value="{{ $item->sertifikat_kewirausahaan }}" />
                                                        </div>
                                                        <div class="col-md-4">
                                                            <label class="form-label fw-bold fs-8 required">Jalur Kelulusan</label>
                                                            <select name="jalur_kelulusan" class="form-select form-select-sm form-select-solid" required>
                                                                <option value="skripsi" {{ $item->jalur_kelulusan === 'skripsi' ? 'selected' : '' }}>Skripsi (Wajib Revisi)</option>
                                                                <option value="artikel" {{ $item->jalur_kelulusan === 'artikel' ? 'selected' : '' }}>Publish Artikel (Bebas Revisi)</option>
                                                            </select>
                                                        </div>
                                                        <div class="col-md-5">
                                                            <label class="form-label fw-bold fs-8">Bukti Publish Artikel / LoA</label>
                                                            <input type="text" name="bukti_publish_artikel" class="form-control form-control-sm form-control-solid" value="{{ $item->bukti_publish_artikel }}" />
                                                        </div>
                                                        <div class="col-md-3 d-flex align-items-end">
                                                            <label class="form-check form-check-custom form-check-solid">
                                                                <input class="form-check-input" type="checkbox" name="syarat_sidang_terverifikasi_admin" value="1" {{ $item->syarat_sidang_terverifikasi_admin ? 'checked' : '' }} />
                                                                <span class="form-check-label fw-bold fs-8">Terverifikasi Admin</span>
                                                            </label>
                                                        </div>

                                                        <div class="col-md-4">
                                                            <label class="form-label fw-bold fs-8">Penguji Sidang 1</label>
                                                            <select name="penguji_1_id" class="form-select form-select-sm form-select-solid">
                                                                <option value="">-- Pilih Penguji 1 --</option>
                                                                @foreach ($dosens as $dsn)
                                                                    <option value="{{ $dsn->id }}" {{ (int) $item->penguji_1_id === (int) $dsn->id ? 'selected' : '' }}>{{ $dsn->name }}</option>
                                                                @endforeach
                                                            </select>
                                                        </div>
                                                        <div class="col-md-4">
                                                            <label class="form-label fw-bold fs-8">Penguji Sidang 2</label>
                                                            <select name="penguji_2_id" class="form-select form-select-sm form-select-solid">
                                                                <option value="">-- Pilih Penguji 2 --</option>
                                                                @foreach ($dosens as $dsn)
                                                                    <option value="{{ $dsn->id }}" {{ (int) $item->penguji_2_id === (int) $dsn->id ? 'selected' : '' }}>{{ $dsn->name }}</option>
                                                                @endforeach
                                                            </select>
                                                        </div>
                                                        <div class="col-md-4">
                                                            <label class="form-label fw-bold fs-8">Penguji Sidang 3</label>
                                                            <select name="penguji_3_id" class="form-select form-select-sm form-select-solid">
                                                                <option value="">-- Pilih Penguji 3 --</option>
                                                                @foreach ($dosens as $dsn)
                                                                    <option value="{{ $dsn->id }}" {{ (int) $item->penguji_3_id === (int) $dsn->id ? 'selected' : '' }}>{{ $dsn->name }}</option>
                                                                @endforeach
                                                            </select>
                                                        </div>

                                                        <div class="col-md-5">
                                                            <label class="form-label fw-bold fs-8">Jadwal Ujian Sidang</label>
                                                            <input type="datetime-local" name="jadwal_sidang" class="form-control form-control-sm form-control-solid" value="{{ $item->jadwal_sidang?->format('Y-m-d\TH:i') }}" />
                                                        </div>
                                                        <div class="col-md-4">
                                                            <label class="form-label fw-bold fs-8">Ruangan / Tautan</label>
                                                            <input type="text" name="ruangan_sidang" class="form-control form-control-sm form-control-solid" value="{{ $item->ruangan_sidang ?: config('simbim.ruang_prodi') }}" />
                                                        </div>
                                                        <div class="col-md-3">
                                                            <label class="form-label fw-bold fs-8">Metode</label>
                                                            <select name="metode_sidang" class="form-select form-select-sm form-select-solid">
                                                                <option value="Offline / Luring" {{ $item->metode_sidang !== 'Online / Daring' ? 'selected' : '' }}>Offline / Luring</option>
                                                                <option value="Online / Daring" {{ $item->metode_sidang === 'Online / Daring' ? 'selected' : '' }}>Online / Daring</option>
                                                            </select>
                                                        </div>
                                                    </div>
                                                </div>
                                                <div class="modal-footer">
                                                    <button type="button" class="btn btn-sm btn-light" data-bs-dismiss="modal">Batal</button>
                                                    <button type="submit" class="btn btn-sm btn-primary fw-bolder">Simpan Kelayakan &amp; Sidang</button>
                                                </div>
                                            </form>
                                        </div>
                                    </div>
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="5" class="text-center text-muted py-10">Belum ada data kelayakan sidang.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        <div class="mt-4 d-flex justify-content-end">{{ $skripsis->links() }}</div>
    </div>
</div>
@endsection
