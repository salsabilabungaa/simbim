@extends($layout)

@section('title', 'Laporkan Kendala Bimbingan — BIMASTI')
@section('page-title', 'Laporkan')

@section('content')
@php $isMahasiswa = $portalRole === 'mahasiswa'; @endphp

@if (session('success'))
    <div class="alert alert-light-success border border-success border-dashed p-4 mb-6 fw-semibold fs-7">
        {{ session('success') }}
    </div>
@endif

@if ($errors->any())
    <div class="alert alert-danger p-4 mb-6 fs-7">
        {{ $errors->first() }}
    </div>
@endif

<!-- Header Banner -->
<div class="card mb-7 shadow-sm border-0" style="background: linear-gradient(135deg, #0E2046 0%, #0A1837 55%, #007CA8 100%);">
    <div class="card-body p-6 p-lg-8">
        <div class="d-flex flex-wrap align-items-center justify-content-between gap-4">
            <div>
                <h1 class="text-white fw-bolder fs-2x mb-0">
                    {{ $isMahasiswa ? 'Lapor Kendala Dosen Pembimbing' : 'Lapor Mahasiswa Bermasalah Bimbingan' }}
                </h1>
            </div>
        </div>
    </div>
</div>

<div class="row g-6">
    <!-- Kolom Kiri: Form Kirim Laporan Baru + Daftar Tiket -->
    <div class="col-xl-5">
        <div class="card shadow-sm mb-6">
            <div class="card-header border-0 pt-6">
                <h3 class="card-title fw-bolder text-dark fs-4">Kirim Laporan Baru</h3>
            </div>
            <div class="card-body pt-2">
                <form method="POST" action="{{ route($routePrefix.'.store') }}" id="form_help_page_new">
                    @csrf

                    <div class="mb-4">
                        <label class="form-label fw-bolder text-dark fs-7 mb-2">
                            {{ $isMahasiswa ? 'Pilih Dosen Pembimbing Terkait' : 'Pilih Mahasiswa Terkait' }}
                        </label>
                        <select name="terlapor_id" class="form-select form-select-solid fs-7" data-control="select2" data-placeholder="{{ $isMahasiswa ? '-- Pilih Dosen Pembimbing (Opsional) --' : '-- Pilih Mahasiswa Bimbingan (Opsional) --' }}" data-allow-clear="true">
                            <option value="">{{ $isMahasiswa ? '-- Pilih Dosen Pembimbing (Opsional) --' : '-- Pilih Mahasiswa Bimbingan (Opsional) --' }}</option>
                            @foreach ($targets as $target)
                                <option value="{{ $target->id }}" {{ (string) old('terlapor_id') === (string) $target->id ? 'selected' : '' }}>
                                    {{ $target->name }}{{ $target->nomor_induk ? ' ('.$target->nomor_induk.')' : '' }}
                                </option>
                            @endforeach
                        </select>
                    </div>

                    <div class="mb-5">
                        <label for="help_page_pesan" class="form-label fw-bolder text-dark required fs-7 mb-2">
                            Detail laporan
                        </label>
                        <textarea name="pesan" id="help_page_pesan" rows="4" class="form-control form-control-solid fs-7" placeholder="{{ $isMahasiswa ? 'Tuliskan detail laporan kendala komunikasi dengan dosen pembimbing...' : 'Tuliskan detail laporan kendala bimbingan mahasiswa terkait...' }}" required>{{ old('pesan') }}</textarea>
                    </div>

                    <button type="submit" class="btn btn-primary fw-bolder w-100">
                        Kirim
                    </button>
                </form>
            </div>
        </div>

        <!-- Daftar Tiket Laporan Anda -->
        <div class="card shadow-sm">
            <div class="card-header border-0 pt-6">
                <h3 class="card-title fw-bolder text-dark fs-5">Riwayat Laporan Anda ({{ $laporans->count() }})</h3>
            </div>
            <div class="card-body pt-2">
                @forelse ($laporans as $lap)
                    @php $isActive = $activeLaporan && $activeLaporan->id === $lap->id; @endphp
                    <a href="{{ route($routePrefix.'.index', ['laporan' => $lap->id]) }}" class="d-block p-4 rounded mb-3 border {{ $isActive ? 'border-primary bg-light-primary' : 'border-gray-200 bg-white' }}">
                        <div class="d-flex justify-content-between align-items-start gap-2 mb-1">
                            <span class="fw-bolder text-dark fs-7">{{ $lap->judul }}</span>
                            <span class="badge badge-light-{{ $lap->status_badge }} fw-bolder fs-9">{{ $lap->status }}</span>
                        </div>
                        <div class="text-muted fs-8">
                            {{ $lap->terlapor?->name ?? 'Umum' }} &bull; {{ $lap->pesans->count() }} pesan
                        </div>
                    </a>
                @empty
                    <div class="text-center py-6 text-muted fs-7">
                        Belum ada laporan yang dikirim.
                    </div>
                @endforelse
            </div>
        </div>
    </div>

    <!-- Kolom Kanan: Ruang Chat Thread Terpilih -->
    <div class="col-xl-7">
        <div class="card shadow-sm h-100">
            @if ($activeLaporan)
                <div class="card-header border-bottom border-gray-200 pt-6 pb-4">
                    <div class="d-flex flex-column">
                        <div class="d-flex align-items-center gap-2 mb-1">
                            <span class="badge badge-light-{{ $activeLaporan->status_badge }} fw-bolder fs-8">{{ $activeLaporan->status }}</span>
                            <span class="text-muted fs-8">{{ $activeLaporan->kategori_label }}</span>
                        </div>
                        <h3 class="fw-bolder text-dark fs-4 mb-1">{{ $activeLaporan->judul }}</h3>
                        <span class="text-muted fs-8">
                            Pihak Terkait: <strong>{{ $activeLaporan->terlapor?->name ?? 'Umum' }}</strong>
                            @if ($activeLaporan->ditanganiOleh)
                                &bull; Ditangani oleh: <strong>{{ $activeLaporan->ditanganiOleh->name }}</strong>
                            @endif
                        </span>
                    </div>
                </div>

                <div class="card-body d-flex flex-column justify-content-between p-6">
                    <div class="scroll-y mh-400px pe-2 mb-5">
                        @foreach ($activeLaporan->pesans as $msg)
                            @php $isPelapor = (int) $msg->user_id === (int) auth()->id(); @endphp
                            <div class="d-flex flex-column mb-4 {{ $isPelapor ? 'align-items-end' : 'align-items-start' }}">
                                <div class="fs-9 text-muted mb-1">
                                    <strong>{{ $msg->user?->name ?? 'Pengguna' }}</strong> &bull; {{ $msg->peran_label }} &bull; {{ $msg->created_at?->translatedFormat('d M Y H:i') }}
                                </div>
                                <div class="px-4 py-3 rounded fs-7 mw-75 {{ $isPelapor ? 'bg-primary text-white' : 'bg-light-primary text-dark border border-primary' }}">
                                    {{ $msg->pesan }}
                                </div>
                            </div>
                        @endforeach
                    </div>

                    <form method="POST" action="{{ route($routePrefix.'.pesan', $activeLaporan) }}" class="pt-4 border-top border-gray-200">
                        @csrf
                        <label class="form-label fw-bolder text-dark fs-7 mb-2">Kirim Pesan Chat Lanjutan</label>
                        <div class="d-flex gap-2">
                            <input type="text" name="pesan" class="form-control form-control-solid" placeholder="Tulis balasan chat lanjutan..." required />
                            <button type="submit" class="btn btn-primary fw-bolder px-5">Kirim</button>
                        </div>
                    </form>
                </div>
            @else
                <div class="card-body d-flex flex-column align-items-center justify-content-center text-center py-15">
                    <h4 class="fw-bolder text-dark mb-2">Ruang Chat Laporan</h4>
                    <p class="text-muted fs-7 mw-400px mb-0">
                        Pilih salah satu laporan di sebelah kiri untuk melihat detail dan balasan, atau kirim laporan baru.
                    </p>
                </div>
            @endif
        </div>
    </div>
</div>
@endsection
