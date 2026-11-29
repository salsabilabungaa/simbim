@extends('layouts.admin')

@section('title', $kategori === 'skripsi' ? 'Pemantauan Data Mahasiswa Bimbingan Skripsi' : 'Pemantauan Data Mahasiswa Bimbingan Akademik')

@section('content')
<!-- Header Banner -->
<div class="card card-flush pb-0 mb-6 shadow-sm">
    <div class="card-body pt-6 pb-6">
        <div class="d-flex flex-wrap align-items-center justify-content-between gap-4">
            <div>
                <div class="d-flex align-items-center gap-2 mb-1">
                    <span class="badge fw-bolder fs-8 px-2 py-1 text-white" style="background-color: #1B2A4A;">HAK AKSES GLOBAL ADMIN</span>
                    <span class="text-muted fs-8">&bull; Pemantauan Mahasiswa &bull; {{ $kategori === 'skripsi' ? 'Bimbingan Skripsi' : 'Bimbingan Akademik' }}</span>
                </div>
                <h2 class="fw-bolder mb-1" style="color: #1B2A4A;">
                    {!! $kategori === 'skripsi' ? 'Data Mahasiswa &mdash; Bimbingan Skripsi' : 'Data Mahasiswa &mdash; Bimbingan Akademik' !!}
                </h2>
                <span class="text-muted fs-7">
                    @if($kategori === 'skripsi')
                        Pemantauan progres penyusunan skripsi, bagian bab aktif, sesi bimbingan, dan kelayakan sidang mahasiswa PSTI UPI (khusus semester 7 ke atas).
                    @else
                        Pemantauan status perwalian, pengisian &amp; persetujuan KRS, serta riwayat sesi bimbingan akademik bersama Dosen Wali PSTI UPI.
                    @endif
                </span>
            </div>
        </div>
    </div>
</div>

<!-- KPI Summary Cards (Selaras Warna Biru Logo PSTI) -->
<div class="row g-5 g-xl-8 mb-6">
    @if($kategori === 'skripsi')
        <div class="col-xl-3 col-md-6">
            <div class="card card-flush shadow-sm bg-body">
                <div class="card-body py-5">
                    <div class="text-gray-500 fw-bold fs-7 mb-1 text-uppercase">Total Pengajuan Skripsi</div>
                    <div class="fw-bolder fs-2x mb-1" style="color: #1B2A4A;">{{ $totalMhsSkripsi ?? 0 }} Mahasiswa</div>
                    <span class="text-muted fs-8">Mahasiswa yang telah mengajukan bimbingan skripsi</span>
                </div>
            </div>
        </div>
        <div class="col-xl-3 col-md-6">
            <div class="card card-flush shadow-sm bg-body">
                <div class="card-body py-5">
                    <div class="text-gray-500 fw-bold fs-7 mb-1 text-uppercase">Bimbingan Skripsi Aktif</div>
                    <div class="fw-bolder fs-2x mb-1" style="color: #00A3FF;">{{ $aktifSkripsi ?? 4 }}</div>
                    <span class="text-muted fs-8">Sedang aktif menyusun Bab I s.d V</span>
                </div>
            </div>
        </div>
        <div class="col-xl-3 col-md-6">
            <div class="card card-flush shadow-sm bg-body">
                <div class="card-body py-5">
                    <div class="text-gray-500 fw-bold fs-7 mb-1 text-uppercase">Rata-rata Progres Skripsi</div>
                    <div class="fw-bolder fs-2x mb-1" style="color: #0284c7;">{{ $rataProgres ?? 0 }}%</div>
                    <span class="text-muted fs-8">Penyelesaian naskah dan dokumen skripsi</span>
                </div>
            </div>
        </div>
        <div class="col-xl-3 col-md-6">
            <div class="card card-flush shadow-sm bg-body">
                <div class="card-body py-5">
                    <div class="text-gray-500 fw-bold fs-7 mb-1 text-uppercase">Layak Sidang (Sudah ACC)</div>
                    <div class="fw-bolder fs-2x mb-1" style="color: #1B2A4A;">{{ $siapSidang ?? 1 }} Mahasiswa</div>
                    <span class="text-muted fs-8">Skripsi selesai dan disetujui dosen pembimbing</span>
                </div>
            </div>
        </div>
    @else
        <div class="col-xl-3 col-md-6">
            <div class="card card-flush shadow-sm bg-body">
                <div class="card-body py-5">
                    <div class="text-gray-500 fw-bold fs-7 mb-1 text-uppercase">Total Mahasiswa</div>
                    <div class="fw-bolder fs-2x mb-1" style="color: #1B2A4A;">{{ $daftarMahasiswa instanceof \Illuminate\Pagination\LengthAwarePaginator ? $daftarMahasiswa->total() : count($daftarMahasiswa) }}</div>
                    <span class="text-muted fs-8">Terdaftar di Program Studi {{ config('simbim.prodi_singkat') }}</span>
                </div>
            </div>
        </div>
        <div class="col-xl-3 col-md-6">
            <div class="card card-flush shadow-sm bg-body">
                <div class="card-body py-5">
                    <div class="text-gray-500 fw-bold fs-7 mb-1 text-uppercase">KRS Disetujui (ACC)</div>
                    <div class="fw-bolder fs-2x mb-1" style="color: #00A3FF;">{{ $krsAcc ?? 0 }} Mahasiswa</div>
                    <span class="text-muted fs-8">Perwalian dan KRS selesai disetujui wali</span>
                </div>
            </div>
        </div>
        <div class="col-xl-3 col-md-6">
            <div class="card card-flush shadow-sm bg-body">
                <div class="card-body py-5">
                    <div class="text-gray-500 fw-bold fs-7 mb-1 text-uppercase">Proses Revisi KRS</div>
                    <div class="fw-bolder fs-2x mb-1" style="color: #0284c7;">{{ $krsRevisi ?? 0 }} Mahasiswa</div>
                    <span class="text-muted fs-8">Menunggu tindak lanjut konsultasi wali</span>
                </div>
            </div>
        </div>
        <div class="col-xl-3 col-md-6">
            <div class="card card-flush shadow-sm bg-body">
                <div class="card-body py-5">
                    <div class="text-gray-500 fw-bold fs-7 mb-1 text-uppercase">Total Sesi Bimbingan</div>
                    <div class="fw-bolder fs-2x mb-1" style="color: #00A3FF;">{{ $totalSesiAkademik ?? 0 }} Sesi</div>
                    <span class="text-muted fs-8">Log konsultasi perwalian terlaksana</span>
                </div>
            </div>
        </div>
    @endif
</div>

<!-- Table Card (Sesuai Kolom Permintaan & Seragam Warna Biru Logo) -->
<div class="card card-flush shadow-sm">
    <div class="card-header pt-6">
        <h3 class="card-title fw-bolder" style="color: #1B2A4A;">
            @if($kategori === 'skripsi')
                <i class="fas fa-book-reader me-2" style="color: #00A3FF;"></i> Daftar Mahasiswa Bimbingan Skripsi
            @else
                <i class="fas fa-user-graduate me-2" style="color: #00A3FF;"></i> Daftar Mahasiswa Bimbingan Akademik
            @endif
        </h3>
    </div>
    <div class="card-body pt-0">
        <div class="table-responsive">
            @if($kategori === 'skripsi')
                {{-- TABEL MAHASISWA BIMBINGAN SKRIPSI --}}
                {{-- Kolom: Nama, NIM, Semester, Dosen Pembimbing, Progres Skripsi, Sesi Bimbingan, Status Kelayakan Sidang --}}
                <table class="table table-row-bordered table-row-gray-200 align-middle gs-0 gy-4">
                    <thead>
                        <tr class="fw-bolder fs-7 text-uppercase" style="color: #1B2A4A; border-bottom: 2px solid #e1f0ff !important;">
                            <th class="min-w-180px ps-3">Nama</th>
                            <th class="min-w-130px">NIM</th>
                            <th class="min-w-110px">Semester</th>
                            <th class="min-w-200px">Dosen Pembimbing</th>
                            <th class="min-w-260px">Progres Skripsi</th>
                            <th class="min-w-140px">Sesi Bimbingan</th>
                            <th class="min-w-200px text-end pe-3">Status Kelayakan Sidang</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse ($daftarMahasiswa as $mhs)
                            @php
                                $isEligible = ($mhs['semester_angka'] ?? 7) >= 7;
                                $isLayak = str_contains($mhs['status_kelayakan_sidang'] ?? '', 'Layak Sidang');
                            @endphp
                            <tr>
                                <td class="ps-3">
                                    <span class="fw-bolder fs-6" style="color: #1B2A4A;">{{ $mhs['nama'] }}</span>
                                </td>
                                <td>
                                    <span class="font-monospace fw-bold fs-7" style="color: #0284c7;">{{ $mhs['nim'] }}</span>
                                </td>
                                <td>
                                    <span class="badge fw-bolder fs-8 px-3 py-2" style="background-color: #f1f8ff; color: #1B2A4A; border: 1px solid rgba(27, 42, 74, 0.15);">
                                        {{ $mhs['semester'] }}
                                    </span>
                                </td>
                                <td>
                                    @if($isEligible)
                                        <span class="fw-bold fs-7" style="color: #1B2A4A;">
                                            <i class="fas fa-chalkboard-teacher me-1.5" style="color: #00A3FF;"></i> {{ $mhs['pembimbing'] }}
                                        </span>
                                    @else
                                        <span class="text-muted fs-8 fst-italic">Belum Memenuhi Syarat</span>
                                    @endif
                                </td>
                                <td>
                                    <div class="d-flex flex-column w-100 me-2">
                                        <span class="fw-bold fs-7 mb-1" style="color: #1B2A4A;">
                                            <i class="fas fa-bookmark me-1" style="color: #00A3FF;"></i> {{ $mhs['progres_skripsi'] ?? ($mhs['bab_aktif'] ?? 'Bab I — Pendahuluan') }}
                                        </span>
                                        @if($isEligible)
                                            <div class="d-flex align-items-center">
                                                <div class="progress h-6px flex-grow-1 rounded-pill me-2" style="background-color: #e1f0ff;">
                                                    <div class="progress-bar rounded-pill" role="progressbar" style="width: {{ $mhs['progres_persen'] }}%; background: linear-gradient(90deg, #1B2A4A 0%, #00A3FF 100%);"></div>
                                                </div>
                                                <span class="fs-8 fw-bolder font-monospace" style="color: #00A3FF;">{{ $mhs['progres_persen'] }}%</span>
                                            </div>
                                        @else
                                            <span class="text-muted fs-8">Syarat pengajuan: Min. Semester 7</span>
                                        @endif
                                    </div>
                                </td>
                                <td>
                                    <span class="badge fw-bolder fs-8 px-3 py-2" style="background-color: #f1f8ff; color: #0284c7; border: 1px solid rgba(2, 132, 199, 0.2);">
                                        <i class="fas fa-file-alt me-1" style="color: #0284c7;"></i> {{ $mhs['sesi_skripsi'] }} Sesi Bimbingan
                                    </span>
                                </td>
                                <td class="text-end pe-3">
                                    @if($isLayak)
                                        <span class="badge fw-bolder fs-8 px-3 py-2 text-white" style="background-color: #1B2A4A; border: 1px solid #00A3FF;">
                                            <i class="fas fa-check-circle me-1" style="color: #00A3FF;"></i> {{ $mhs['status_kelayakan_sidang'] }}
                                        </span>
                                    @elseif(! $isEligible)
                                        <span class="badge fw-bolder fs-8 px-3 py-2 text-muted" style="background-color: #f3f6f9; border: 1px solid #e4e6ef;">
                                            <i class="fas fa-ban me-1 text-muted"></i> {{ $mhs['status_kelayakan_sidang'] }}
                                        </span>
                                    @else
                                        <span class="badge fw-bolder fs-8 px-3 py-2" style="background-color: #e1f0ff; color: #1B2A4A; border: 1px solid rgba(0, 163, 255, 0.3);">
                                            <i class="fas fa-clock me-1" style="color: #00A3FF;"></i> {{ $mhs['status_kelayakan_sidang'] }}
                                        </span>
                                    @endif
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="7" class="text-center py-8 text-muted fw-bold">
                                    <i class="fas fa-folder-open fs-2x mb-3 d-block text-muted"></i>
                                    Belum ada data mahasiswa yang mengajukan skripsi.
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            @else
                {{-- TABEL MAHASISWA BIMBINGAN AKADEMIK --}}
                {{-- Kolom: Nama, NIM, Semester, Dosen Wali, Status KRS, Sesi Bimbingan, Status Perwalian --}}
                <table class="table table-row-bordered table-row-gray-200 align-middle gs-0 gy-4">
                    <thead>
                        <tr class="fw-bolder fs-7 text-uppercase" style="color: #1B2A4A; border-bottom: 2px solid #e1f0ff !important;">
                            <th class="min-w-180px ps-3">Nama</th>
                            <th class="min-w-130px">NIM</th>
                            <th class="min-w-110px">Semester</th>
                            <th class="min-w-200px">Dosen Wali</th>
                            <th class="min-w-160px">Status KRS</th>
                            <th class="min-w-140px">Sesi Bimbingan</th>
                            <th class="min-w-160px text-end pe-3">Status Perwalian</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse ($daftarMahasiswa as $mhs)
                            <tr>
                                <td class="ps-3">
                                    <span class="fw-bolder fs-6" style="color: #1B2A4A;">{{ $mhs['nama'] }}</span>
                                </td>
                                <td>
                                    <span class="font-monospace fw-bold fs-7" style="color: #0284c7;">{{ $mhs['nim'] }}</span>
                                </td>
                                <td>
                                    <span class="badge fw-bolder fs-8 px-3 py-2" style="background-color: #f1f8ff; color: #1B2A4A; border: 1px solid rgba(27, 42, 74, 0.15);">
                                        {{ $mhs['semester'] }}
                                    </span>
                                </td>
                                <td>
                                    <span class="fw-bold fs-7" style="color: #1B2A4A;">
                                        <i class="fas fa-user-tie me-1.5" style="color: #00A3FF;"></i> {{ $mhs['dosen_wali'] }}
                                    </span>
                                </td>
                                <td>
                                    <span class="badge fw-bolder fs-8 px-3 py-2" style="background-color: #e1f0ff; color: #00A3FF; border: 1px solid rgba(0, 163, 255, 0.25);">
                                        <i class="fas fa-clipboard-check me-1" style="color: #00A3FF;"></i> {{ $mhs['status_akademik'] }}
                                    </span>
                                </td>
                                <td>
                                    <span class="badge fw-bolder fs-8 px-3 py-2" style="background-color: #f1f8ff; color: #0284c7; border: 1px solid rgba(2, 132, 199, 0.2);">
                                        <i class="fas fa-comments me-1" style="color: #0284c7;"></i> {{ $mhs['sesi_akademik'] }} Sesi Bimbingan
                                    </span>
                                </td>
                                <td class="text-end pe-3">
                                    <span class="badge fw-bolder fs-8 px-3 py-2 text-white" style="background-color: #1B2A4A; border: 1px solid rgba(0, 163, 255, 0.3);">
                                        {{ $mhs['status_perwalian'] ?? 'Selesai (ACC Wali)' }}
                                    </span>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="7" class="text-center py-8 text-muted fw-bold">
                                    <i class="fas fa-user-graduate fs-2x mb-3 d-block text-muted"></i>
                                    Belum ada data mahasiswa bimbingan akademik yang terdaftar.
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            @endif
        </div>
        @include('partials.pagination_footer', ['paginator' => $daftarMahasiswa, 'label' => 'mahasiswa'])
    </div>
</div>
@endsection
