@extends('layouts.dewan_skripsi')

@section('title', 'Seminar Proposal (Sempro) — Dewan Skripsi')

@section('content')
<div class="card card-flush shadow-sm mb-6 border-0" style="background: linear-gradient(135deg, #0E2046 0%, #0A1837 55%, #007CA8 100%);">
    <div class="card-body py-6 px-8 text-white">
        <span class="badge badge-light-primary fw-bolder fs-8 mb-2">TAHAP 2 &bull; SEMINAR PROPOSAL (SEMPRO)</span>
        <h2 class="text-white fw-bolder mb-1">Plotting Penguji, Approve Lulus Sempro &amp; SK Massal</h2>
        <p class="text-gray-300 fs-7 mb-0">
            Plot penguji &amp; jadwal seminar proposal, tekan tombol Approve saat mahasiswa lulus, lalu terbitkan SK Massal lulus sempro yang langsung terhubung ke Monitoring Bimbingan &amp; Progres.
        </p>
    </div>
</div>

<!-- Generator SK Massal Lulus Sempro -->
<div class="card shadow-sm mb-6">
    <div class="card-body py-4">
        <form method="POST" action="{{ route('dewan-skripsi.sempro.sk-massal.store') }}" class="row g-3 align-items-end">
            @csrf
            <div class="col-md-4">
                <label class="form-label fw-bold fs-8 required">Gelombang SK Lulus Sempro</label>
                <input type="text" name="gelombang_sempro" list="gelombang_sempro_list" class="form-control form-control-sm form-control-solid" value="{{ $gelombangSemproList[0] ?? 'Gelombang 1 - '.date('Y') }}" required />
                <datalist id="gelombang_sempro_list">
                    @foreach ($gelombangSemproList as $gs)
                        <option value="{{ $gs }}"></option>
                    @endforeach
                </datalist>
            </div>
            <div class="col-md-4">
                <label class="form-label fw-bold fs-8">Nomor SK Sempro (Opsional)</label>
                <input type="text" name="nomor_sk_sempro" class="form-control form-control-sm form-control-solid" placeholder="Otomatis jika kosong" />
            </div>
            <div class="col-md-4 d-flex gap-2">
                <button type="submit" class="btn btn-sm btn-primary fw-bolder flex-grow-1">Terbitkan SK Massal Sempro</button>
                @if (! empty($gelombangSemproList))
                    <a href="{{ route('dewan-skripsi.sempro.sk-massal.pdf', ['gelombang' => $gelombangSemproList[0]]) }}" class="btn btn-sm btn-light-primary fw-bolder">
                        Unduh PDF
                    </a>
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
                        <th>Nama Mahasiswa</th>
                        <th>Tema Penelitian</th>
                        <th>Penguji</th>
                        <th>Jadwal</th>
                        <th>Status</th>
                        <th class="text-start">Plotting</th>
                    </tr>
                </thead>
                <tbody class="fs-7">
                    @forelse ($skripsis as $item)
                        @php
                            $exIds = $item->penguji_sempro_ids ?? [];
                            $isLulus = $item->status_sempro === 'Fix/Disetujui';
                        @endphp
                        <tr>
                            <td>
                                <div class="fw-bolder text-dark">{{ $item->mahasiswa?->name ?? '-' }}</div>
                                <div class="text-muted fs-8 font-monospace">{{ $item->mahasiswa?->nomor_induk ?? '-' }}</div>
                            </td>
                            <td style="max-width: 260px;">
                                <div class="text-gray-800 fs-8 fw-semibold">{{ $item->bidang_minat ?: $item->judul }}</div>
                                @if ($item->nomor_sk_sempro)
                                    <span class="badge badge-light-primary fs-9 mt-1">{{ $item->nomor_sk_sempro }}</span>
                                @endif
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
                                    <div class="text-muted fs-9">{{ $item->ruangan_sempro ?: config('simbim.ruang_prodi') }}</div>
                                @else
                                    <span class="text-muted fs-8">Belum dijadwalkan</span>
                                @endif
                            </td>
                            <td>
                                @if ($isLulus)
                                    <span class="badge badge-light-success fw-bolder fs-8">Disetujui</span>
                                @else
                                    <form method="POST" action="{{ route('dewan-skripsi.sempro.approve', $item) }}" class="d-inline">
                                        @csrf
                                        <button type="submit" class="btn btn-sm btn-primary fw-bolder">
                                            Approve
                                        </button>
                                    </form>
                                @endif
                            </td>
                            <td class="text-start">
                                <button type="button" class="btn btn-sm btn-light-primary fw-bolder" data-bs-toggle="modal" data-bs-target="#modal_sempro_{{ $item->id }}">
                                    Plot Penguji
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
                                                                @foreach (['Menunggu Plotting', 'Dijadwalkan', 'Revisi Proposal', 'Fix/Disetujui'] as $opt)
                                                                    <option value="{{ $opt }}" {{ $item->status_sempro === $opt ? 'selected' : '' }}>{{ $opt }}</option>
                                                                @endforeach
                                                            </select>
                                                        </div>
                                                    </div>
                                                </div>
                                                <div class="modal-footer">
                                                    <button type="button" class="btn btn-sm btn-light" data-bs-dismiss="modal">Batal</button>
                                                    <button type="submit" class="btn btn-sm btn-primary fw-bolder">Simpan Plotting</button>
                                                </div>
                                            </form>
                                        </div>
                                    </div>
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="6" class="text-center text-muted py-10">Belum ada data Seminar Proposal.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        <div class="mt-4 d-flex justify-content-end">{{ $skripsis->links() }}</div>
    </div>
</div>
@endsection
