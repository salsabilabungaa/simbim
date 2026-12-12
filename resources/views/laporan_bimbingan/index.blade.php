@extends($layout)

@section('title', 'Laporan Kendala Bimbingan (Help) — BIMASTI')

@section('content')
@php
    $filterParams = array_filter([
        'peran' => $peranFilter,
        'status' => $statusFilter,
        'search' => $search,
    ], fn ($v) => $v !== '');
@endphp

<!-- Header Banner -->
<div class="card card-flush pb-0 mb-6 shadow-sm border-0" style="background: linear-gradient(135deg, #0E2046 0%, #0A1837 55%, #007CA8 100%);">
    <div class="card-body pt-7 pb-7">
        <div class="d-flex flex-wrap align-items-center justify-content-between gap-4">
            <div>
                <div class="d-flex align-items-center gap-2 mb-2">
                    <span class="badge badge-light-primary fw-bolder fs-8">
                        {{ $isSuperAdminPortal ? 'KEPALA PRODI (SUPER ADMIN)' : 'ADMINISTRATOR' }}
                    </span>
                    <span class="text-gray-300 fs-8">&bull; Kotak Masuk Bantuan Mahasiswa &amp; Dosen</span>
                </div>
                <h2 class="text-white fw-bolder mb-1">Laporan Kendala &amp; Chat Bantuan Bimbingan</h2>
                <span class="text-gray-300 fs-7">
                    Tindak lanjuti laporan dosen pembimbing sulit dihubungi (dari Mahasiswa) serta laporan mahasiswa bermasalah bimbingannya (dari Dosen).
                </span>
            </div>
        </div>
    </div>
</div>

<!-- 4 KPI Cards -->
<div class="row g-5 g-xl-8 mb-6">
    <div class="col-md-3 col-6">
        <div class="card card-flush shadow-sm h-100" style="border-left: 4px solid #0E2046;">
            <div class="card-body py-4">
                <span class="text-gray-500 fw-bold fs-8 text-uppercase d-block mb-1">Total Laporan</span>
                <div class="fw-bolder fs-2x" style="color: #0E2046;">{{ $stats['total'] }}</div>
            </div>
        </div>
    </div>
    <div class="col-md-3 col-6">
        <div class="card card-flush shadow-sm h-100" style="border-left: 4px solid #0284C7;">
            <div class="card-body py-4">
                <span class="text-gray-500 fw-bold fs-8 text-uppercase d-block mb-1">Laporan Mahasiswa</span>
                <div class="fw-bolder fs-2x" style="color: #0284C7;">{{ $stats['mahasiswa'] }}</div>
            </div>
        </div>
    </div>
    <div class="col-md-3 col-6">
        <div class="card card-flush shadow-sm h-100" style="border-left: 4px solid #00A3E0;">
            <div class="card-body py-4">
                <span class="text-gray-500 fw-bold fs-8 text-uppercase d-block mb-1">Laporan Dosen</span>
                <div class="text-primary fw-bolder fs-2x">{{ $stats['dosen'] }}</div>
            </div>
        </div>
    </div>
    <div class="col-md-3 col-6">
        <div class="card card-flush shadow-sm h-100" style="border-left: 4px solid #7DD3FC;">
            <div class="card-body py-4">
                <span class="text-gray-500 fw-bold fs-8 text-uppercase d-block mb-1">Menunggu &amp; Diproses</span>
                <div class="fw-bolder fs-2x" style="color: #0369A1;">{{ $stats['menunggu'] + $stats['diproses'] }}</div>
            </div>
        </div>
    </div>
</div>

<!-- Filter Card -->
<div class="card card-flush shadow-sm mb-6">
    <div class="card-body py-4">
        <div class="d-flex flex-wrap align-items-center justify-content-between gap-3">
            <div class="d-flex flex-wrap gap-2">
                <a href="{{ route($routePrefix.'.index', array_filter(['status' => $statusFilter, 'search' => $search])) }}" class="btn btn-sm {{ $peranFilter === '' ? 'btn-primary' : 'btn-light' }} fw-bolder">
                    Semua ({{ $stats['total'] }})
                </a>
                <a href="{{ route($routePrefix.'.index', array_filter(['peran' => 'mahasiswa', 'status' => $statusFilter, 'search' => $search])) }}" class="btn btn-sm {{ $peranFilter === 'mahasiswa' ? 'btn-primary' : 'btn-light-primary' }} fw-bolder">
                    Dari Mahasiswa ({{ $stats['mahasiswa'] }})
                </a>
                <a href="{{ route($routePrefix.'.index', array_filter(['peran' => 'dosen', 'status' => $statusFilter, 'search' => $search])) }}" class="btn btn-sm {{ $peranFilter === 'dosen' ? 'btn-primary' : 'btn-light-primary' }} fw-bolder">
                    Dari Dosen ({{ $stats['dosen'] }})
                </a>
            </div>

            <form method="GET" action="{{ route($routePrefix.'.index') }}" class="d-flex flex-wrap align-items-center gap-2">
                <input type="hidden" name="peran" value="{{ $peranFilter }}" />
                <div class="w-150px">
                    <select name="status" class="form-select form-select-solid form-select-sm" data-control="select2" data-placeholder="Semua Status" onchange="this.form.submit()">
                        <option value="">Semua Status</option>
                        <option value="Menunggu" {{ $statusFilter === 'Menunggu' ? 'selected' : '' }}>Menunggu ({{ $stats['menunggu'] }})</option>
                        <option value="Diproses" {{ $statusFilter === 'Diproses' ? 'selected' : '' }}>Diproses ({{ $stats['diproses'] }})</option>
                        <option value="Selesai" {{ $statusFilter === 'Selesai' ? 'selected' : '' }}>Selesai ({{ $stats['selesai'] }})</option>
                    </select>
                </div>
                <input type="text" name="search" value="{{ $search }}" class="form-control form-control-solid form-control-sm w-200px" placeholder="Cari pelapor, dosen, isi..." />
                <button type="submit" class="btn btn-sm btn-primary fw-bolder">Cari</button>
                @if ($peranFilter !== '' || $statusFilter !== '' || $search !== '')
                    <a href="{{ route($routePrefix.'.index') }}" class="btn btn-sm btn-light fw-bold">Reset</a>
                @endif
            </form>
        </div>
    </div>
</div>

<!-- Master-Detail Help Inbox -->
<div class="row g-6">
    <!-- Daftar Laporan -->
    <div class="col-xl-5">
        <div class="card shadow-sm h-100">
            <div class="card-header border-0 pt-5 pb-3">
                <h3 class="card-title fw-bolder text-dark fs-5">Daftar Laporan Masuk ({{ $laporans->count() }})</h3>
            </div>
            <div class="card-body pt-0 scroll-y mh-600px">
                @forelse ($laporans as $lap)
                    @php $isActive = $activeLaporan && $activeLaporan->id === $lap->id; @endphp
                    <a href="{{ route($routePrefix.'.index', array_merge($filterParams, ['laporan' => $lap->id])) }}" class="d-block p-4 rounded mb-3 border {{ $isActive ? 'border-primary bg-light-primary' : 'border-gray-200 bg-white' }}">
                        <div class="d-flex justify-content-between align-items-center gap-2 mb-1">
                            <span class="badge badge-light-primary fw-bolder fs-9">
                                {{ $lap->peran_pelapor === 'dosen' ? 'Laporan Dosen' : 'Laporan Mahasiswa' }}
                            </span>
                            <span class="badge badge-light-{{ $lap->status_badge }} fw-bolder fs-9">{{ $lap->status }}</span>
                        </div>
                        <div class="fw-bolder text-dark fs-7 mb-1">{{ $lap->judul }}</div>
                        <div class="text-gray-700 fs-8">
                            Pelapor: <strong>{{ $lap->pelapor?->name ?? '-' }}</strong>
                        </div>
                        <div class="text-muted fs-8">
                            {{ $lap->peran_pelapor === 'mahasiswa' ? 'Dosen Terkait' : 'Mahasiswa Terkait' }}:
                            <strong>{{ $lap->terlapor?->name ?? 'Umum / Tidak dipilih' }}</strong>
                        </div>
                    </a>
                @empty
                    <div class="text-center py-10 text-muted fs-7">
                        Belum ada laporan kendala yang sesuai filter.
                    </div>
                @endforelse
            </div>
        </div>
    </div>

    <!-- Thread Chat & Tindak Lanjut -->
    <div class="col-xl-7">
        <div class="card shadow-sm h-100">
            @if ($activeLaporan)
                <div class="card-header border-bottom border-gray-200 pt-5 pb-4">
                    <div class="d-flex flex-wrap align-items-center justify-content-between gap-3 w-100">
                        <div>
                            <div class="d-flex align-items-center gap-2 mb-1">
                                <span class="badge badge-light-primary fw-bolder fs-8">{{ $activeLaporan->kategori_label }}</span>
                                <span class="badge badge-light-{{ $activeLaporan->status_badge }} fw-bolder fs-8">{{ $activeLaporan->status }}</span>
                            </div>
                            <h3 class="fw-bolder text-dark fs-4 mb-1">{{ $activeLaporan->judul }}</h3>
                            <div class="text-muted fs-8">
                                Pelapor: <strong>{{ $activeLaporan->pelapor?->name ?? '-' }}</strong> ({{ $activeLaporan->pelapor?->nomor_induk ?: '-' }}) &bull;
                                Terlapor: <strong>{{ $activeLaporan->terlapor?->name ?? 'Umum' }}</strong>
                            </div>
                        </div>

                        <form method="POST" action="{{ route($routePrefix.'.status', $activeLaporan) }}" class="d-flex align-items-center gap-2">
                            @csrf
                            @method('PATCH')
                            <select name="status" class="form-select form-select-sm form-select-solid fw-bold" onchange="this.form.submit()">
                                <option value="Menunggu" {{ $activeLaporan->status === 'Menunggu' ? 'selected' : '' }}>Menunggu</option>
                                <option value="Diproses" {{ $activeLaporan->status === 'Diproses' ? 'selected' : '' }}>Diproses</option>
                                <option value="Selesai" {{ $activeLaporan->status === 'Selesai' ? 'selected' : '' }}>Selesai</option>
                            </select>
                        </form>
                    </div>
                </div>

                <div class="card-body d-flex flex-column justify-content-between p-6">
                    <div class="scroll-y mh-350px pe-2 mb-5">
                        @foreach ($activeLaporan->pesans as $msg)
                            @php $isReviewer = in_array($msg->peran_pengirim, ['admin', 'super_admin'], true); @endphp
                            <div class="d-flex flex-column mb-4 {{ $isReviewer ? 'align-items-end' : 'align-items-start' }}">
                                <div class="fs-9 text-muted mb-1">
                                    <strong>{{ $msg->user?->name ?? 'Pengguna' }}</strong> &bull; {{ $msg->peran_label }} &bull; {{ $msg->created_at?->translatedFormat('d M Y H:i') }}
                                </div>
                                <div class="px-4 py-3 rounded fs-7 mw-75 {{ $isReviewer ? 'bg-primary text-white' : 'bg-light-primary text-dark border border-primary' }}">
                                    {{ $msg->pesan }}
                                </div>
                            </div>
                        @endforeach
                    </div>

                    <div class="pt-4 border-top border-gray-200">
                        <div class="mb-3">
                            <span class="form-label fw-bolder text-dark fs-8 d-block mb-2">Rekomendasi Balasan Cepat:</span>
                            <div class="d-flex flex-wrap gap-2">
                                @foreach ($quickReplies as $reply)
                                    <button type="button" class="btn btn-sm btn-light-primary text-start fw-semibold fs-9 py-1 px-3 admin-help-quick-chip" data-message="{{ $reply }}">
                                        {{ $reply }}
                                    </button>
                                @endforeach
                            </div>
                        </div>

                        <form method="POST" action="{{ route($routePrefix.'.pesan', $activeLaporan) }}">
                            @csrf
                            <input type="hidden" name="is_quick_template" id="admin_help_is_quick" value="0" />
                            <div class="mb-3">
                                <textarea name="pesan" id="admin_help_reply_input" rows="3" class="form-control form-control-solid fs-7" placeholder="Tulis balasan chat kepada {{ $activeLaporan->pelapor?->name ?? 'pelapor' }}..." required></textarea>
                            </div>
                            <div class="d-flex flex-wrap justify-content-between align-items-center gap-2">
                                <div class="d-flex align-items-center gap-2">
                                    <label class="fs-8 fw-bold text-gray-600 text-nowrap">Ubah Status:</label>
                                    <select name="status" class="form-select form-select-sm form-select-solid w-140px">
                                        <option value="Diproses" {{ $activeLaporan->status !== 'Selesai' ? 'selected' : '' }}>Diproses</option>
                                        <option value="Selesai" {{ $activeLaporan->status === 'Selesai' ? 'selected' : '' }}>Selesai</option>
                                        <option value="Menunggu">Menunggu</option>
                                    </select>
                                </div>
                                <button type="submit" class="btn btn-sm btn-primary fw-bolder px-5">
                                    Kirim Balasan Chat
                                </button>
                            </div>
                        </form>
                    </div>
                </div>
            @else
                <div class="card-body d-flex flex-column align-items-center justify-content-center text-center py-15">
                    <h4 class="fw-bolder text-dark mb-2">Kotak Masuk Laporan Kendala</h4>
                    <p class="text-muted fs-7 mw-400px mb-0">
                        Pilih salah satu laporan di sebelah kiri untuk membaca detail kronologi kendala, mengubah status, dan membalas melalui chat.
                    </p>
                </div>
            @endif
        </div>
    </div>
</div>
@endsection

@push('scripts')
<script>
document.addEventListener('DOMContentLoaded', function () {
    const chips = document.querySelectorAll('.admin-help-quick-chip');
    const textarea = document.getElementById('admin_help_reply_input');
    const isQuick = document.getElementById('admin_help_is_quick');

    chips.forEach(function (chip) {
        chip.addEventListener('click', function () {
            if (!textarea) {
                return;
            }
            textarea.value = chip.getAttribute('data-message') || '';
            if (isQuick) {
                isQuick.value = '1';
            }
            chips.forEach(c => c.classList.remove('active'));
            chip.classList.add('active');
            textarea.focus();
        });
    });
});
</script>
@endpush
