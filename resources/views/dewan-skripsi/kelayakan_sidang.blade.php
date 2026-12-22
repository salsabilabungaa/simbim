@extends('layouts.dewan_skripsi')

@section('title', 'Kelayakan & Ujian Sidang — Dewan Skripsi')

@section('content')
<div class="card card-flush shadow-sm mb-6 border-0" style="background: linear-gradient(135deg, #0E2046 0%, #0A1837 55%, #007CA8 100%);">
    <div class="card-body py-6 px-8 text-white">
        <span class="badge badge-light-primary fw-bolder fs-8 mb-2">TAHAP 4 &bull; KELAYAKAN &amp; UJIAN SIDANG</span>
        <h2 class="text-white fw-bolder mb-1">Plotting Jadwal &amp; Penguji Sidang</h2>
        <p class="text-gray-300 fs-7 mb-0">
            Data 15 syarat pendaftaran ujian sidang (BERKAS KE PRODI) diunggah dan diverifikasi oleh Admin. Dewan Skripsi hanya bertugas memplot jadwal sidang dan tim penguji.
        </p>
    </div>
</div>

<!-- Filter -->
<div class="card shadow-sm mb-6">
    <div class="card-body py-4">
        <form method="GET" action="{{ route('dewan-skripsi.kelayakan-sidang.index') }}" class="row g-3 align-items-center">
            <div class="col-md-3">
                <select name="jalur" class="form-select form-select-sm form-select-solid">
                    <option value="semua">Semua Jalur</option>
                    <option value="skripsi" {{ $jalur === 'skripsi' ? 'selected' : '' }}>Jalur Skripsi</option>
                    <option value="artikel" {{ $jalur === 'artikel' ? 'selected' : '' }}>Jalur Artikel</option>
                </select>
            </div>
            <div class="col-md-3">
                <select name="verifikasi" class="form-select form-select-sm form-select-solid">
                    <option value="semua">Semua Status Berkas Admin</option>
                    <option value="terverifikasi" {{ $statusVerifikasi === 'terverifikasi' ? 'selected' : '' }}>Lengkap (Admin)</option>
                    <option value="belum" {{ $statusVerifikasi === 'belum' ? 'selected' : '' }}>Belum Lengkap</option>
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
                        <th>Berkas Syarat Sidang (Input Admin)</th>
                        <th>Tim Penguji &amp; Jadwal Sidang</th>
                        <th class="text-start">Plot Sidang</th>
                    </tr>
                </thead>
                <tbody class="fs-7">
                    @forelse ($skripsis as $item)
                        @php $ev15 = $item->evaluasiSyaratSidangProdi15(); @endphp
                        <tr>
                            <td style="max-width: 260px;">
                                <div class="fw-bolder text-dark">{{ $item->mahasiswa?->name ?? '-' }}</div>
                                <div class="text-muted fs-8 font-monospace">{{ $item->mahasiswa?->nomor_induk ?? '-' }}</div>
                                <span class="badge badge-light-primary fw-bolder fs-9 mt-1">
                                    {{ ($item->jalur_kelulusan ?: $item->jalur_tugas_akhir) === 'artikel' ? 'Jalur Artikel' : 'Jalur Skripsi' }}
                                </span>
                            </td>
                            <td>
                                <span class="badge badge-light-{{ $ev15['lengkap'] || $item->syarat_sidang_terverifikasi_admin ? 'success' : 'warning' }} fw-bolder fs-8">
                                    {{ $ev15['lengkap'] || $item->syarat_sidang_terverifikasi_admin ? 'Lengkap' : 'Belum Lengkap' }}
                                </span>
                                <div class="text-muted fs-8 mt-1">{{ $ev15['terpenuhi_count'] }}/{{ $ev15['total'] }} berkas Prodi &bull; Sesi Bimbingan: {{ $item->effectiveTotalBimbingan() }}/12</div>
                            </td>
                            <td>
                                <div class="fs-8">
                                    <div>U1: <strong>{{ $item->nama_penguji_1 }}</strong></div>
                                    <div>U2: <strong>{{ $item->nama_penguji_2 }}</strong></div>
                                    <div>U3: <strong>{{ $item->nama_penguji_3 }}</strong></div>
                                    @if ($item->jadwal_sidang)
                                        <div class="text-primary fw-bold mt-1">{{ $item->jadwal_sidang->translatedFormat('d M Y, H:i') }} WIB</div>
                                        <div class="text-muted fs-9">{{ $item->ruangan_sidang }} ({{ $item->metode_sidang }})</div>
                                    @else
                                        <div class="text-muted fs-9 mt-1">Belum dijadwalkan</div>
                                    @endif
                                </div>
                            </td>
                            <td class="text-start">
                                <button type="button" class="btn btn-sm btn-primary fw-bolder" data-bs-toggle="modal" data-bs-target="#modal_sidang_{{ $item->id }}">
                                    Plot Sidang
                                </button>

                                <div class="modal fade text-start" id="modal_sidang_{{ $item->id }}" tabindex="-1" aria-hidden="true">
                                    <div class="modal-dialog modal-dialog-centered modal-lg">
                                        <div class="modal-content">
                                            <form method="POST" action="{{ route('dewan-skripsi.kelayakan-sidang.update', $item) }}">
                                                @csrf
                                                <div class="modal-header">
                                                    <h4 class="modal-title fw-bolder">Plot Jadwal &amp; Penguji Sidang: {{ $item->mahasiswa?->name }}</h4>
                                                    <button type="button" class="btn btn-icon btn-sm btn-active-light-primary" data-bs-dismiss="modal">
                                                        <i class="fas fa-times fs-4"></i>
                                                    </button>
                                                </div>
                                                <div class="modal-body">
                                                    <div class="alert alert-light-primary p-3 mb-4 fs-8">
                                                        Berkas 15 syarat pendaftaran sidang dikelola &amp; diunggah oleh <strong>Admin Prodi</strong>. Dewan Skripsi hanya memplot jadwal sidang dan penguji.
                                                    </div>
                                                    <div class="row g-4">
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
                                                    <button type="submit" class="btn btn-sm btn-primary fw-bolder">Simpan Jadwal &amp; Penguji</button>
                                                </div>
                                            </form>
                                        </div>
                                    </div>
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="4" class="text-center text-muted py-10">Belum ada data kelayakan sidang.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        <div class="mt-4 d-flex justify-content-end">{{ $skripsis->links() }}</div>
    </div>
</div>
@endsection
