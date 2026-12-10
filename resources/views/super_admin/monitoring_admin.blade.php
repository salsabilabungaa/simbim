@extends('layouts.super_admin')

@section('title', 'Pemantauan Data Administrator (Super Admin)')

@section('content')
<!-- Header Banner -->
<div class="card card-flush pb-0 mb-6 shadow-sm border-0" style="background: linear-gradient(135deg, #0E2046 0%, #0A1837 55%, #007CA8 100%);">
    <div class="card-body pt-7 pb-7">
        <div class="d-flex flex-wrap align-items-center justify-content-between gap-4">
            <div>
                <div class="d-flex align-items-center gap-2 mb-2">
                    <span class="badge badge-light-primary fw-bolder fs-8">PEMANTAUAN KEPALA PRODI</span>
                    <span class="text-gray-300 fs-8">&bull; Role Administrator</span>
                </div>
                <h2 class="text-white fw-bolder mb-1">Data &amp; Aktivitas Role Administrator</h2>
                <span class="text-gray-300 fs-7">
                    Memantau daftar akun Administrator, distribusi pengguna yang dikelola, status API Key integrasi, serta penanganan laporan kendala bimbingan oleh Admin.
                </span>
            </div>
            <div>
                <a href="{{ route('admin.beranda') }}" class="btn btn-sm btn-primary fw-bolder px-4 py-3">
                    Tinjau Portal Admin
                </a>
            </div>
        </div>
    </div>
</div>

<!-- Ringkasan -->
<div class="row g-5 g-xl-8 mb-6">
    <div class="col-md-3 col-6">
        <div class="card card-flush shadow-sm h-100" style="border-left: 4px solid #0E2046;">
            <div class="card-body py-5">
                <span class="text-gray-500 fw-bold fs-8 text-uppercase d-block mb-1">Akun Administrator</span>
                <div class="fw-bolder fs-2x" style="color: #0E2046;">{{ $ringkasanAkun['admin'] }}</div>
            </div>
        </div>
    </div>
    <div class="col-md-3 col-6">
        <div class="card card-flush shadow-sm h-100" style="border-left: 4px solid #0284C7;">
            <div class="card-body py-5">
                <span class="text-gray-500 fw-bold fs-8 text-uppercase d-block mb-1">Total Pengguna Dikelola</span>
                <div class="fw-bolder fs-2x" style="color: #0284C7;">{{ $ringkasanAkun['total_semua'] }}</div>
            </div>
        </div>
    </div>
    <div class="col-md-3 col-6">
        <div class="card card-flush shadow-sm h-100" style="border-left: 4px solid #00A3E0;">
            <div class="card-body py-5">
                <span class="text-gray-500 fw-bold fs-8 text-uppercase d-block mb-1">API Key Integrasi Aktif</span>
                <div class="text-primary fw-bolder fs-2x">{{ $ringkasanAkun['api_aktif'] }}</div>
            </div>
        </div>
    </div>
    <div class="col-md-3 col-6">
        <div class="card card-flush shadow-sm h-100" style="border-left: 4px solid #7DD3FC;">
            <div class="card-body py-5">
                <span class="text-gray-500 fw-bold fs-8 text-uppercase d-block mb-1">Laporan Ditindaklanjuti</span>
                <div class="fw-bolder fs-2x" style="color: #0369A1;">{{ $laporanDitanganiAdmin->count() }}</div>
            </div>
        </div>
    </div>
</div>

<!-- Daftar Akun Administrator -->
<div class="card card-flush shadow-sm mb-6">
    <div class="card-header pt-6 border-0">
        <div class="card-title flex-column align-items-start">
            <h3 class="fw-bolder text-dark fs-4 mb-1">Daftar Akun Administrator Sistem</h3>
            <span class="text-muted fs-7">Akun dengan peran administrator yang mengelola pengguna dan sistem BIMASTI</span>
        </div>
    </div>
    <div class="card-body pt-2">
        <div class="table-responsive">
            <table class="table table-row-bordered table-row-gray-200 align-middle gs-0 gy-3">
                <thead>
                    <tr class="fw-bolder text-muted fs-8 text-uppercase bg-light">
                        <th class="ps-4">Nama Administrator</th>
                        <th>Email</th>
                        <th>Nomor Induk</th>
                        <th>Program Studi</th>
                        <th>Terdaftar Sejak</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($daftarAdmin as $adm)
                        <tr>
                            <td class="ps-4 fw-bolder text-dark fs-7">{{ $adm->name }}</td>
                            <td class="text-gray-700 fs-7">{{ $adm->email }}</td>
                            <td class="font-monospace text-gray-700 fs-7">{{ $adm->nomor_induk ?: '-' }}</td>
                            <td class="text-gray-700 fs-7">{{ $adm->program_studi ?: config('simbim.prodi') }}</td>
                            <td class="text-muted fs-8">{{ $adm->created_at?->translatedFormat('d M Y') ?? '-' }}</td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="5" class="text-center text-muted py-6 fs-7">Belum ada akun administrator terdaftar.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
</div>

<div class="row g-6">
    <!-- Aktivitas Penanganan Laporan -->
    <div class="col-xl-7">
        <div class="card card-flush shadow-sm h-100">
            <div class="card-header pt-6 border-0">
                <div class="card-title flex-column align-items-start">
                    <h3 class="fw-bolder text-dark fs-4 mb-1">Tindak Lanjut Laporan Kendala Terakhir</h3>
                    <span class="text-muted fs-7">Riwayat laporan Help yang ditangani oleh Admin atau Kepala Prodi</span>
                </div>
            </div>
            <div class="card-body pt-2">
                <div class="table-responsive">
                    <table class="table table-row-bordered table-row-gray-200 align-middle gs-0 gy-3">
                        <thead>
                            <tr class="fw-bolder text-muted fs-8 text-uppercase bg-light">
                                <th class="ps-3">Pelapor</th>
                                <th>Judul Laporan</th>
                                <th>Ditangani Oleh</th>
                                <th>Status</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse ($laporanDitanganiAdmin as $item)
                                <tr>
                                    <td class="ps-3">
                                        <div class="fw-bold text-dark fs-7">{{ $item->pelapor?->name ?? '-' }}</div>
                                        <span class="text-muted fs-8 text-capitalize">{{ $item->peran_pelapor }}</span>
                                    </td>
                                    <td class="text-gray-700 fs-7">{{ $item->judul }}</td>
                                    <td>
                                        <div class="fw-bold text-dark fs-7">{{ $item->ditanganiOleh?->name ?? '-' }}</div>
                                        <span class="badge badge-light-primary fs-9">{{ $item->ditanganiOleh?->role_label ?? '-' }}</span>
                                    </td>
                                    <td>
                                        <span class="badge badge-light-{{ $item->status_badge }} fw-bolder fs-8">{{ $item->status }}</span>
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="4" class="text-center text-muted py-6 fs-7">Belum ada riwayat penanganan laporan kendala.</td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>

    <!-- Pemantauan API Key -->
    <div class="col-xl-5">
        <div class="card card-flush shadow-sm h-100">
            <div class="card-header pt-6 border-0">
                <div class="card-title flex-column align-items-start">
                    <h3 class="fw-bolder text-dark fs-4 mb-1">Status Integrasi API Key</h3>
                    <span class="text-muted fs-7">Daftar token integrasi eksternal yang diterbitkan Admin</span>
                </div>
            </div>
            <div class="card-body pt-2">
                <div class="table-responsive">
                    <table class="table table-row-bordered table-row-gray-200 align-middle gs-0 gy-3">
                        <thead>
                            <tr class="fw-bolder text-muted fs-8 text-uppercase bg-light">
                                <th class="ps-3">Nama Klien</th>
                                <th>Status</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse ($apiTokens as $token)
                                <tr>
                                    <td class="ps-3">
                                        <div class="fw-bolder text-dark fs-7">{{ $token->name }}</div>
                                        <div class="text-muted fs-8">Dibuat: {{ $token->created_at?->translatedFormat('d M Y') }}</div>
                                    </td>
                                    <td>
                                        <span class="badge badge-light-{{ $token->isUsable() ? 'success' : 'dark' }} fw-bolder fs-8">
                                            {{ $token->isUsable() ? 'Aktif' : 'Nonaktif / Dicabut' }}
                                        </span>
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="2" class="text-center text-muted py-6 fs-7">Belum ada API Key terdaftar.</td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
</div>
@endsection
