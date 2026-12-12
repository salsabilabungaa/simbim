@extends('layouts.dewan_skripsi')

@section('title', 'Seminar Proposal (Sempro) — Dewan Skripsi')

@section('content')
<div class="card card-flush shadow-sm mb-6 border-0" style="background: linear-gradient(135deg, #0E2046 0%, #0A1837 55%, #007CA8 100%);">
    <div class="card-body py-6 px-8 text-white">
        <span class="badge badge-light-primary fw-bolder fs-8 mb-2">TAHAP 2 &bull; SEMINAR PROPOSAL (SEMPRO)</span>
        <h2 class="text-white fw-bolder mb-1">Plotting 3 Penguji Sempro, Jadwal &amp; Kesiapan Input SIAS</h2>
        <p class="text-gray-300 fs-7 mb-0">
            Kelola mahasiswa pasca-Uji Kualifikasi (Proposal Bab 1–3), plot 3 penguji berbasis kepakaran, dan tandai proposal Fix/Disetujui agar siap diinput Admin Prodi ke SIAS.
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
                <span class="text-gray-500 fw-bold fs-8 text-uppercase d-block mb-1">Dijadwalkan Sempro</span>
                <div class="fw-bolder fs-2x" style="color: #0284C7;">{{ $stats['dijadwalkan'] }}</div>
            </div>
        </div>
    </div>
    <div class="col-md-3 col-6">
        <div class="card shadow-sm h-100" style="border-left: 4px solid #00A3E0;">
            <div class="card-body py-4">
                <span class="text-gray-500 fw-bold fs-8 text-uppercase d-block mb-1">Revisi Proposal</span>
                <div class="text-primary fw-bolder fs-2x">{{ $stats['revisi'] }}</div>
            </div>
        </div>
    </div>
    <div class="col-md-3 col-6">
        <div class="card shadow-sm h-100" style="border-left: 4px solid #7DD3FC;">
            <div class="card-body py-4">
                <span class="text-gray-500 fw-bold fs-8 text-uppercase d-block mb-1">Fix &amp; Siap Input SIAS</span>
                <div class="fw-bolder fs-2x" style="color: #0369A1;">{{ $stats['sias_ready'] }}</div>
            </div>
        </div>
    </div>
</div>

<!-- Filter -->
<div class="card shadow-sm mb-6">
    <div class="card-body py-4">
        <form method="GET" action="{{ route('dewan-skripsi.sempro.index') }}" class="row g-3 align-items-center">
            <div class="col-md-3">
                <select name="status_sempro" class="form-select form-select-sm form-select-solid" data-control="select2">
                    <option value="semua">Semua Status Sempro</option>
                    @foreach (['Menunggu Plotting', 'Dijadwalkan', 'Revisi Proposal', 'Fix/Disetujui', 'Belum Mengajukan'] as $st)
                        <option value="{{ $st }}" {{ $statusSempro === $st ? 'selected' : '' }}>{{ $st }}</option>
                    @endforeach
                </select>
            </div>
            <div class="col-md-4">
                <select name="kepakaran" class="form-select form-select-sm form-select-solid" data-control="select2">
                    <option value="">Semua Kepakaran Penguji</option>
                    @foreach ($kepakaranOptions as $kp)
                        <option value="{{ $kp }}" {{ $kepakaran === $kp ? 'selected' : '' }}>{{ $kp }}</option>
                    @endforeach
                </select>
            </div>
            <div class="col-md-3">
                <input type="text" name="search" value="{{ $search }}" class="form-control form-control-sm form-control-solid" placeholder="Cari Mahasiswa, NIM, Judul..." />
            </div>
            <div class="col-md-2 d-flex gap-2">
                <button type="submit" class="btn btn-sm btn-primary fw-bolder flex-grow-1">Filter</button>
                @if ($search !== '' || $statusSempro !== 'semua' || $kepakaran !== '')
                    <a href="{{ route('dewan-skripsi.sempro.index') }}" class="btn btn-sm btn-light fw-bold">Reset</a>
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
                        <th>Mahasiswa &amp; Proposal</th>
                        <th>Tim 3 Penguji Sempro</th>
                        <th>Jadwal &amp; Ruang</th>
                        <th>Status Sempro &amp; SIAS</th>
                        <th class="text-end">Aksi</th>
                    </tr>
                </thead>
                <tbody class="fs-7">
                    @forelse ($skripsis as $item)
                        @php $exIds = $item->penguji_sempro_ids ?? []; @endphp
                        <tr>
                            <td style="max-width: 280px;">
                                <div class="fw-bolder text-dark">{{ $item->mahasiswa?->name ?? '-' }}</div>
                                <div class="text-muted fs-8 font-monospace">{{ $item->mahasiswa?->nomor_induk ?? '-' }}</div>
                                <div class="text-gray-700 fs-8 mt-1">{{ $item->judul }}</div>
                                <span class="badge badge-light-primary fs-9 mt-1">{{ $item->file_proposal ?: 'Proposal_Bab1_3.pdf' }}</span>
                            </td>
                            <td>
                                @if (! empty($exIds))
                                    @foreach ($exIds as $idx => $exId)
                                        @php $exD = $allDosens->firstWhere('id', (int) $exId); @endphp
                                        <div class="fs-8 mb-1">
                                            <span class="badge badge-light-primary fs-9 me-1">U{{ $idx + 1 }}</span>
                                            {{ $exD?->name ?? 'Dosen #'.$exId }}
                                        </div>
                                    @endforeach
                                @else
                                    <span class="text-muted fs-8">Belum diplot</span>
                                @endif
                            </td>
                            <td>
                                @if ($item->jadwal_sempro)
                                    <div class="fw-bold text-primary fs-8">{{ $item->jadwal_sempro->translatedFormat('d M Y, H:i') }} WIB</div>
                                    <div class="text-muted fs-9">{{ $item->ruangan_sempro ?: config('simbim.ruang_prodi') }} ({{ $item->metode_sempro }})</div>
                                @else
                                    <span class="text-muted fs-8">Belum dijadwalkan</span>
                                @endif
                            </td>
                            <td>
                                <span class="badge badge-light-{{ $item->status_sempro === 'Fix/Disetujui' ? 'success' : 'primary' }} fw-bolder fs-8">
                                    {{ $item->status_sempro }}
                                </span>
                                @if ($item->siap_input_sias)
                                    <div class="mt-1">
                                        <span class="badge badge-primary fs-9 fw-bolder">Siap Input SIAS (Admin)</span>
                                    </div>
                                @endif
                            </td>
                            <td class="text-end">
                                <button type="button" class="btn btn-sm btn-primary fw-bolder" data-bs-toggle="modal" data-bs-target="#modal_sempro_{{ $item->id }}">
                                    Plot Penguji &amp; Status
                                </button>

                                <div class="modal fade text-start" id="modal_sempro_{{ $item->id }}" tabindex="-1" aria-hidden="true">
                                    <div class="modal-dialog modal-dialog-centered modal-lg">
                                        <div class="modal-content">
                                            <form method="POST" action="{{ route('dewan-skripsi.sempro.update', $item) }}">
                                                @csrf
                                                <div class="modal-header">
                                                    <h4 class="modal-title fw-bolder">Seminar Proposal: {{ $item->mahasiswa?->name }}</h4>
                                                    <button type="button" class="btn btn-icon btn-sm btn-active-light-primary" data-bs-dismiss="modal">
                                                        <i class="fas fa-times fs-4"></i>
                                                    </button>
                                                </div>
                                                <div class="modal-body">
                                                    <div class="row g-4">
                                                        @for ($slot = 0; $slot < 3; $slot++)
                                                            <div class="col-md-4">
                                                                <label class="form-label fw-bold fs-8">Penguji Sempro {{ $slot + 1 }}</label>
                                                                <select name="penguji_sempro_ids[]" class="form-select form-select-sm form-select-solid">
                                                                    <option value="">-- Pilih Penguji --</option>
                                                                    @foreach ($dosens as $dsn)
                                                                        <option value="{{ $dsn->id }}" {{ (int) ($exIds[$slot] ?? 0) === (int) $dsn->id ? 'selected' : '' }}>
                                                                            {{ $dsn->name }} ({{ $dsn->bidang_kepakaran ?: 'Umum' }})
                                                                        </option>
                                                                    @endforeach
                                                                </select>
                                                            </div>
                                                        @endfor
                                                        <div class="col-md-4">
                                                            <label class="form-label fw-bold fs-8">Jadwal Sempro</label>
                                                            <input type="datetime-local" name="jadwal_sempro" class="form-control form-control-sm form-control-solid" value="{{ $item->jadwal_sempro?->format('Y-m-d\TH:i') }}" />
                                                        </div>
                                                        <div class="col-md-4">
                                                            <label class="form-label fw-bold fs-8">Ruangan / Link</label>
                                                            <input type="text" name="ruangan_sempro" class="form-control form-control-sm form-control-solid" value="{{ $item->ruangan_sempro ?: config('simbim.ruang_prodi') }}" />
                                                        </div>
                                                        <div class="col-md-4">
                                                            <label class="form-label fw-bold fs-8 required">Status Sempro</label>
                                                            <select name="status_sempro" class="form-select form-select-sm form-select-solid" required>
                                                                @foreach (['Menunggu Plotting', 'Dijadwalkan', 'Revisi Proposal', 'Fix/Disetujui', 'Belum Mengajukan'] as $opt)
                                                                    <option value="{{ $opt }}" {{ $item->status_sempro === $opt ? 'selected' : '' }}>{{ $opt }}</option>
                                                                @endforeach
                                                            </select>
                                                        </div>
                                                        <div class="col-12">
                                                            <label class="form-label fw-bold fs-8">Catatan Sempro</label>
                                                            <textarea name="catatan_sempro" rows="2" class="form-control form-control-sm form-control-solid">{{ $item->catatan_sempro }}</textarea>
                                                        </div>
                                                    </div>
                                                </div>
                                                <div class="modal-footer">
                                                    <button type="button" class="btn btn-sm btn-light" data-bs-dismiss="modal">Batal</button>
                                                    <button type="submit" class="btn btn-sm btn-primary fw-bolder">Simpan &amp; Notifikasi</button>
                                                </div>
                                            </form>
                                        </div>
                                    </div>
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="5" class="text-center text-muted py-10">Belum ada data Seminar Proposal.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        <div class="mt-4 d-flex justify-content-end">{{ $skripsis->links() }}</div>
    </div>
</div>
@endsection
