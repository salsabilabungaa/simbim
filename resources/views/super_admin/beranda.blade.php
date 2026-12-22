@extends('layouts.super_admin')

@section('title', 'Dasbor Kepala Prodi (Super Admin)')

@section('content')
<!-- Header Banner -->
<div class="card card-flush pb-0 bgi-position-y-center bgi-no-repeat mb-7 shadow-sm border-0" style="background: linear-gradient(135deg, #0E2046 0%, #0A1837 55%, #007CA8 100%);">
    <div class="card-body pt-9 pb-8">
        <div class="d-flex flex-wrap flex-xl-nowrap align-items-center justify-content-between gap-4">
            <div class="d-flex align-items-center gap-4 me-7">
                @include('partials.user_avatar', [
                    'avatarUser' => auth()->user(),
                    'fallbackName' => 'Kepala Prodi',
                    'size' => '65px',
                    'bgClass' => 'bg-light-primary text-primary fs-2',
                    'extraClass' => 'border border-2 border-white border-opacity-50 shadow-sm',
                ])
                <div>
                    <div class="d-flex flex-wrap align-items-center gap-2 mb-2">
                        <span class="badge badge-light-primary fw-bolder px-3 py-1 fs-8">SUPER ADMIN &bull; KEPALA PROGRAM STUDI</span>
                        <span class="text-gray-300 fs-7">{{ auth()->user()?->program_studi ?: config('simbim.prodi') }} &mdash; {{ config('simbim.universitas') }}</span>
                    </div>
                    <h1 class="text-white fw-bolder fs-2x mb-2">Dasbor Pemantauan Terpadu Seluruh Role</h1>
                    <p class="text-gray-300 fs-6 mb-0 mw-700px">
                        Selamat datang, <strong>{{ auth()->user()->name }}</strong>. Sebagai Kepala Prodi (Super Admin), Anda berwenang memantau aktivitas, data, dan capaian seluruh role (Mahasiswa, Dosen, Dewan Skripsi, GKM, dan Administrator) serta menindaklanjuti laporan kendala bimbingan.
                    </p>
                </div>
            </div>
            <div class="d-flex flex-wrap gap-3">
                <a href="{{ route('super-admin.laporan-bimbingan.index') }}" class="btn btn-primary fw-bolder py-3 px-5">
                    Kotak Masuk Laporan ({{ $laporanSummary['menunggu'] + $laporanSummary['diproses'] }})
                </a>
            </div>
        </div>
    </div>
</div>

<!-- 4 KPI Cards (Gradasi Biru) -->
<div class="row g-5 g-xl-8 mb-7">
    <div class="col-xl-3 col-md-6">
        <div class="card card-flush shadow-sm bg-body h-100" style="border-left: 4px solid #0E2046;">
            <div class="card-body py-5">
                <span class="text-gray-500 fw-bold fs-7 text-uppercase d-block mb-2">Total Akun Seluruh Role</span>
                <div class="fw-bolder fs-2qx mb-1" style="color: #0E2046;">{{ $totalPengguna }}</div>
                <span class="text-muted fs-8">{{ $roleCounts['mahasiswa'] }} Mhs &bull; {{ $roleCounts['dosen'] }} Dosen &bull; {{ $roleCounts['admin'] }} Admin</span>
            </div>
        </div>
    </div>

    <div class="col-xl-3 col-md-6">
        <div class="card card-flush shadow-sm bg-body h-100" style="border-left: 4px solid #0284C7;">
            <div class="card-body py-5">
                <span class="text-gray-500 fw-bold fs-7 text-uppercase d-block mb-2">Kepatuhan Perwalian (GKM)</span>
                <div class="fw-bolder fs-2qx mb-1" style="color: #0284C7;">{{ $gkmSummary['kepatuhan_persen'] ?? 0 }}%</div>
                <span class="text-muted fs-8">{{ $gkmSummary['sudah_selesai'] ?? 0 }} dari {{ $gkmSummary['total_mahasiswa'] ?? 0 }} mahasiswa selesai</span>
            </div>
        </div>
    </div>

    <div class="col-xl-3 col-md-6">
        <div class="card card-flush shadow-sm bg-body h-100" style="border-left: 4px solid #00A3E0;">
            <div class="card-body py-5">
                <span class="text-gray-500 fw-bold fs-7 text-uppercase d-block mb-2">Progres Skripsi (Dewan)</span>
                <div class="text-primary fw-bolder fs-2qx mb-1">{{ $skripsiSummary['total'] }}</div>
                <span class="text-muted fs-8">{{ $skripsiSummary['siap_sidang'] }} siap sidang &bull; {{ $skripsiSummary['lulus'] }} lulus</span>
            </div>
        </div>
    </div>

    <div class="col-xl-3 col-md-6">
        <div class="card card-flush shadow-sm bg-body h-100" style="border-left: 4px solid #7DD3FC;">
            <div class="card-body py-5">
                <span class="text-gray-500 fw-bold fs-7 text-uppercase d-block mb-2">Laporan Kendala (Help)</span>
                <div class="fw-bolder fs-2qx mb-1" style="color: #0369A1;">{{ $laporanSummary['total'] }}</div>
                <span class="text-muted fs-8">{{ $laporanSummary['menunggu'] }} menunggu &bull; {{ $laporanSummary['diproses'] }} diproses &bull; {{ $laporanSummary['selesai'] }} selesai</span>
            </div>
        </div>
    </div>
</div>

<!-- Laporan Kendala Bimbingan Terbaru -->
<div class="card card-flush shadow-sm">
    <div class="card-header pt-6 border-0">
        <div class="card-title flex-column align-items-start">
            <h3 class="fw-bolder text-dark fs-4 mb-1">Laporan Kendala Bimbingan Terbaru (Help Mahasiswa &amp; Dosen)</h3>
            <span class="text-muted fs-7">Ringkasan laporan dosen sulit dihubungi oleh mahasiswa serta laporan kendala bimbingan oleh dosen</span>
        </div>
        <div class="card-toolbar">
            <a href="{{ route('super-admin.laporan-bimbingan.index') }}" class="btn btn-sm btn-light-primary fw-bolder">
                Kelola Semua Laporan
            </a>
        </div>
    </div>
    <div class="card-body pt-3">
        <div class="table-responsive">
            <table class="table table-row-bordered table-row-gray-200 align-middle gs-0 gy-3">
                <thead>
                    <tr class="fw-bolder text-muted fs-8 text-uppercase bg-light">
                        <th class="ps-4">Pelapor</th>
                        <th>Pihak Terlapor</th>
                        <th>Kategori &amp; Judul</th>
                        <th>Waktu</th>
                        <th>Status</th>
                        <th class="text-end pe-4">Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($laporanTerbaru as $laporan)
                        <tr>
                            <td class="ps-4">
                                <div class="fw-bolder text-dark fs-7">{{ $laporan->pelapor?->name ?? '-' }}</div>
                                <span class="badge badge-light-primary fw-bold fs-9">
                                    {{ $laporan->peran_pelapor === 'dosen' ? 'Dosen' : 'Mahasiswa' }}
                                </span>
                            </td>
                            <td>
                                <div class="fw-bold text-gray-800 fs-7">{{ $laporan->terlapor?->name ?? 'Umum / Belum dipilih' }}</div>
                                @if ($laporan->terlapor?->nomor_induk)
                                    <div class="text-muted fs-8 font-monospace">{{ $laporan->terlapor->nomor_induk }}</div>
                                @endif
                            </td>
                            <td>
                                <div class="fw-bolder text-dark fs-7">{{ $laporan->judul }}</div>
                                <div class="text-muted fs-8">{{ $laporan->kategori_label }}</div>
                            </td>
                            <td>
                                <div class="text-gray-700 fs-8">{{ ($laporan->last_message_at ?? $laporan->created_at)?->translatedFormat('d M Y, H:i') ?? '-' }}</div>
                            </td>
                            <td>
                                <span class="badge badge-light-{{ $laporan->status_badge }} fw-bolder fs-8">
                                    {{ $laporan->status }}
                                </span>
                            </td>
                            <td class="text-end pe-4">
                                <a href="{{ route('super-admin.laporan-bimbingan.index', ['laporan' => $laporan->id]) }}" class="btn btn-sm btn-light-primary fw-bolder">
                                    Buka Chat
                                </a>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="6" class="text-center text-muted py-8 fs-7">
                                Belum ada laporan kendala bimbingan yang masuk dari tombol Laporkan Mahasiswa maupun Dosen.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
</div>
@endsection
