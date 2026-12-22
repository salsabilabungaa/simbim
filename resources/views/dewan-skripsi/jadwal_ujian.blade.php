@extends('layouts.dewan_skripsi')

@section('title', 'Jadwal Ujian Terpadu — Dewan Skripsi')

@section('content')
<div class="card card-flush shadow-sm mb-6 border-0" style="background: linear-gradient(135deg, #0E2046 0%, #0A1837 55%, #007CA8 100%);">
    <div class="card-body py-6 px-8 text-white">
        <div class="d-flex flex-wrap align-items-center justify-content-between gap-4">
            <div>
                <span class="badge badge-light-primary fw-bolder fs-8 mb-2">AGENDA &amp; JADWAL UJIAN TERPADU</span>
                <h2 class="text-white fw-bolder mb-1">Kalender Ujian Kualifikasi, Sempro &amp; Sidang Skripsi</h2>
                <p class="text-gray-300 fs-7 mb-0">
                    Kelola jadwal terpusat beserta ruangan/tautan daring dan tim penguji. Perubahan jadwal otomatis memicu notifikasi ke akun Mahasiswa dan Dosen Penguji.
                </p>
            </div>
            <button type="button" class="btn btn-sm btn-primary fw-bolder px-4 py-3" data-bs-toggle="modal" data-bs-target="#modal_tambah_jadwal">
                Tetapkan / Ubah Jadwal Ujian
            </button>
        </div>
    </div>
</div>

<!-- Filter & Counters -->
<div class="card shadow-sm mb-6">
    <div class="card-body py-4">
        <div class="d-flex flex-wrap align-items-center justify-content-between gap-3">
            <div class="d-flex flex-wrap gap-2">
                <a href="{{ route('dewan-skripsi.jadwal-ujian.index', ['jenis' => 'semua', 'search' => $search]) }}" class="btn btn-sm {{ $jenis === 'semua' ? 'btn-primary' : 'btn-light' }} fw-bolder">
                    Semua Ujian ({{ $counts['kualifikasi'] + $counts['sempro'] + $counts['sidang'] }})
                </a>
                <a href="{{ route('dewan-skripsi.jadwal-ujian.index', ['jenis' => 'kualifikasi', 'search' => $search]) }}" class="btn btn-sm {{ $jenis === 'kualifikasi' ? 'btn-primary' : 'btn-light-primary' }} fw-bolder">
                    Uji Kualifikasi ({{ $counts['kualifikasi'] }})
                </a>
                <a href="{{ route('dewan-skripsi.jadwal-ujian.index', ['jenis' => 'sempro', 'search' => $search]) }}" class="btn btn-sm {{ $jenis === 'sempro' ? 'btn-primary' : 'btn-light-primary' }} fw-bolder">
                    Seminar Proposal ({{ $counts['sempro'] }})
                </a>
                <a href="{{ route('dewan-skripsi.jadwal-ujian.index', ['jenis' => 'sidang', 'search' => $search]) }}" class="btn btn-sm {{ $jenis === 'sidang' ? 'btn-primary' : 'btn-light-primary' }} fw-bolder">
                    Ujian Sidang ({{ $counts['sidang'] }})
                </a>
            </div>

            <form method="GET" action="{{ route('dewan-skripsi.jadwal-ujian.index') }}" class="d-flex gap-2">
                <input type="hidden" name="jenis" value="{{ $jenis }}" />
                <input type="text" name="search" value="{{ $search }}" class="form-control form-control-sm form-control-solid w-220px" placeholder="Cari Mahasiswa, NIM, Judul..." />
                <button type="submit" class="btn btn-sm btn-primary fw-bolder">Cari</button>
            </form>
        </div>
    </div>
</div>

<!-- Tabel Jadwal Terpadu -->
<div class="card shadow-sm">
    <div class="card-body pt-4">
        <div class="table-responsive">
            <table class="table table-row-bordered table-row-gray-200 align-middle gs-3 gy-4">
                <thead>
                    <tr class="fw-bolder text-muted fs-8 text-uppercase bg-light">
                        <th>Jenis Ujian &amp; Waktu</th>
                        <th>Mahasiswa &amp; Judul</th>
                        <th>Ruangan / Tautan Daring</th>
                        <th>Tim Penguji</th>
                        <th>Status</th>
                        <th class="text-start">Aksi</th>
                    </tr>
                </thead>
                <tbody class="fs-7">
                    @forelse ($events as $ev)
                        <tr>
                            <td>
                                <span class="badge badge-light-primary fw-bolder fs-9 mb-1">{{ $ev['jenis_label'] }}</span>
                                <div class="fw-bolder text-dark">{{ $ev['jadwal']->translatedFormat('l, d M Y') }}</div>
                                <div class="text-primary fw-bold fs-8">{{ $ev['jadwal']->format('H:i') }} WIB</div>
                            </td>
                            <td style="max-width: 280px;">
                                <div class="fw-bolder text-dark">{{ $ev['skripsi']->mahasiswa?->name ?? '-' }}</div>
                                <div class="text-muted fs-8 font-monospace">{{ $ev['skripsi']->mahasiswa?->nomor_induk ?? '-' }}</div>
                                <div class="text-gray-700 fs-8 mt-1">{{ $ev['skripsi']->judul }}</div>
                            </td>
                            <td>
                                <div class="fw-bold text-dark fs-8">{{ $ev['ruangan'] }}</div>
                                <span class="badge badge-light fs-9">{{ $ev['metode'] }}</span>
                            </td>
                            <td>
                                @forelse ($ev['pengujis'] as $idx => $pName)
                                    <div class="fs-8"><span class="badge badge-light-primary fs-9 me-1">U{{ $idx + 1 }}</span> {{ $pName }}</div>
                                @empty
                                    <span class="text-muted fs-8">Belum ada penguji</span>
                                @endforelse
                            </td>
                            <td>
                                <span class="badge badge-light-primary fw-bolder fs-8">{{ $ev['status'] }}</span>
                            </td>
                            <td class="text-start">
                                @if ($ev['jenis_key'] === 'sidang')
                                    @if ($ev['skripsi']->ujian_sidang_terlaksana)
                                        <span class="badge badge-light-success fw-bolder fs-8">Terlaksana</span>
                                    @else
                                        <form method="POST" action="{{ route('dewan-skripsi.jadwal-ujian.approve-terlaksana', $ev['skripsi']) }}" class="d-inline">
                                            @csrf
                                            <button type="submit" class="btn btn-sm btn-primary fw-bolder">
                                                Approve
                                            </button>
                                        </form>
                                    @endif
                                @else
                                    <span class="text-muted fs-8">-</span>
                                @endif
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="6" class="text-center text-muted py-10">Belum ada jadwal ujian terpublikasi.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        <div class="mt-4 d-flex justify-content-end">{{ $events->links() }}</div>
    </div>
</div>

<!-- Modal Tambah / Ubah Jadwal Ujian -->
<div class="modal fade" id="modal_tambah_jadwal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered modal-lg">
        <div class="modal-content">
            <form method="POST" action="{{ route('dewan-skripsi.jadwal-ujian.store') }}">
                @csrf
                <div class="modal-header">
                    <h4 class="modal-title fw-bolder">Publikasi / Ubah Jadwal Ujian Terpadu</h4>
                    <button type="button" class="btn btn-icon btn-sm btn-active-light-primary" data-bs-dismiss="modal">
                        <i class="fas fa-times fs-4"></i>
                    </button>
                </div>
                <div class="modal-body">
                    <div class="row g-4">
                        <div class="col-md-7">
                            <label class="form-label fw-bold fs-8 required">Mahasiswa &amp; Judul Skripsi</label>
                            <select name="skripsi_id" class="form-select form-select-sm form-select-solid" required>
                                @foreach ($allSkripsis as $s)
                                    <option value="{{ $s->id }}">{{ $s->mahasiswa?->name }} ({{ $s->mahasiswa?->nomor_induk }})</option>
                                @endforeach
                            </select>
                        </div>
                        <div class="col-md-5">
                            <label class="form-label fw-bold fs-8 required">Jenis Ujian</label>
                            <select name="jenis_ujian" class="form-select form-select-sm form-select-solid" required>
                                <option value="kualifikasi">Uji Kualifikasi</option>
                                <option value="sempro">Seminar Proposal (Sempro)</option>
                                <option value="sidang">Ujian Sidang Skripsi</option>
                            </select>
                        </div>
                        <div class="col-md-4">
                            <label class="form-label fw-bold fs-8 required">Tanggal &amp; Jam</label>
                            <input type="datetime-local" name="jadwal_waktu" class="form-control form-control-sm form-control-solid" required />
                        </div>
                        <div class="col-md-4">
                            <label class="form-label fw-bold fs-8 required">Ruangan / Tautan Daring</label>
                            <input type="text" name="ruangan" class="form-control form-control-sm form-control-solid" placeholder="Ruang Sidang 1 / Link Zoom" required />
                        </div>
                        <div class="col-md-4">
                            <label class="form-label fw-bold fs-8 required">Metode</label>
                            <select name="metode" class="form-select form-select-sm form-select-solid" required>
                                <option value="Offline / Luring">Offline / Luring</option>
                                <option value="Online / Daring">Online / Daring</option>
                            </select>
                        </div>
                        @for ($slot = 0; $slot < 3; $slot++)
                            <div class="col-md-4">
                                <label class="form-label fw-bold fs-8">Dosen Penguji {{ $slot + 1 }}</label>
                                <select name="penguji_ids[]" class="form-select form-select-sm form-select-solid">
                                    <option value="">-- Opsional --</option>
                                    @foreach ($dosens as $dsn)
                                        <option value="{{ $dsn->id }}">{{ $dsn->name }}</option>
                                    @endforeach
                                </select>
                            </div>
                        @endfor
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-sm btn-light" data-bs-dismiss="modal">Batal</button>
                    <button type="submit" class="btn btn-sm btn-primary fw-bolder">Publikasikan &amp; Kirim Notifikasi</button>
                </div>
            </form>
        </div>
    </div>
</div>
@endsection
