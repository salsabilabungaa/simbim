@extends('layouts.mahasiswa')

@section('title', 'Bimbingan Skripsi — BIMASTI')
@section('page-title', 'Bimbingan Skripsi')

@section('content')
@if (session('success'))
    <div class="alert alert-success alert-dismissible fade show d-flex align-items-center p-4 mb-5 shadow-sm" role="alert">
        <div class="fw-bold fs-7">{{ session('success') }}</div>
        <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
    </div>
@endif

@if ($errors->any())
    <div class="alert alert-danger d-flex align-items-center p-4 mb-5 shadow-sm">
        <div class="fs-7 fw-bold">{{ $errors->first() }}</div>
    </div>
@endif

@if (session('error'))
    <div class="alert alert-danger d-flex align-items-center p-4 mb-5 shadow-sm">
        <div class="fs-7 fw-bold">{{ session('error') }}</div>
    </div>
@endif

@if (empty($is_eligible_skripsi))
    <div class="alert alert-light-warning d-flex align-items-center p-4 mb-5 border-dashed border-warning rounded-3 shadow-sm">
        <div class="fs-7 text-gray-800 fw-semibold">
            <strong>Syarat Pengajuan Skripsi:</strong> Pengajuan bimbingan skripsi hanya diperuntukkan bagi mahasiswa aktif semester 7 ke atas atau yang telah memenuhi ketentuan SKS kelulusan Program Studi PSTI UPI.
        </div>
    </div>
@endif

<!-- Tombol Akses Ajukan Bimbingan Skripsi (Pojok Kanan Atas Konten) -->
<div class="d-flex justify-content-end mb-6">
    @if (! empty($is_eligible_skripsi))
        <button type="button" class="btn btn-primary fw-bolder px-5 py-3 shadow-sm" data-bs-toggle="modal" data-bs-target="#modal_ajukan_skripsi">
            Ajukan Bimbingan Skripsi
        </button>
    @else
        <button type="button" class="btn btn-secondary fw-bolder px-5 py-3 shadow-sm text-muted cursor-not-allowed" disabled title="Hanya untuk mahasiswa semester 7 ke atas / memenuhi SKS">
            Ajukan Bimbingan Skripsi
        </button>
    @endif
</div>

<!-- 1. Ringkasan Kartu Statistik Skripsi (4 Cards) -->
<div class="row g-5 g-xl-8 mb-7">
    <!-- Kartu 1: Persentase Progres Skripsi -->
    <div class="col-xl-3 col-md-6">
        <div class="card card-custom bg-body border border-gray-200 shadow-sm h-100">
            <div class="card-body p-6">
                <div class="d-flex align-items-center justify-content-between mb-3">
                    <span class="text-gray-600 fw-bolder fs-7 text-uppercase ls-1">PROGRES SKRIPSI</span>
                </div>
                <div class="d-flex align-items-baseline mb-2">
                    <span class="fs-2x fw-bolder text-dark me-2">{{ $ringkasan['persen_progres'] }}%</span>
                    <span class="fs-7 text-muted fw-bold">Selesai</span>
                </div>
                <div class="progress h-8px bg-light-primary mb-2 rounded-pill">
                    <div class="progress-bar bg-primary rounded-pill" role="progressbar" style="width: {{ $ringkasan['persen_progres'] }}%"></div>
                </div>
                <span class="badge badge-light-info fw-bolder fs-9 px-2 py-1">
                    {{ $ringkasan['bab_aktif'] }}
                </span>
            </div>
        </div>
    </div>

    <!-- Kartu 2: Total Sesi Bimbingan -->
    <div class="col-xl-3 col-md-6">
        <div class="card card-custom bg-body border border-gray-200 shadow-sm h-100">
            <div class="card-body p-6">
                <div class="d-flex align-items-center justify-content-between mb-3">
                    <span class="text-gray-600 fw-bolder fs-7 text-uppercase ls-1">TOTAL SESI SKRIPSI</span>
                </div>
                <div class="d-flex align-items-baseline mb-2">
                    <span class="fs-2x fw-bolder text-dark me-2">{{ $ringkasan['total_sesi'] }}</span>
                    <span class="fs-7 text-muted fw-bold">Sesi Terlaksana</span>
                </div>
                <span class="badge badge-light-{{ $ringkasan['status_sesi_badge'] ?? 'success' }} fw-bolder fs-8 px-2 py-1">
                    {{ $ringkasan['status_sesi_label'] ?? 'Memenuhi Syarat Sidang' }}
                </span>
            </div>
        </div>
    </div>

    <!-- Kartu 3: Profil Pembimbing Utama -->
    <div class="col-xl-3 col-md-6">
        <div class="card card-custom bg-body border border-gray-200 shadow-sm h-100">
            <div class="card-body p-6">
                <div class="d-flex align-items-center justify-content-between mb-3">
                    <span class="text-gray-600 fw-bolder fs-7 text-uppercase ls-1">PEMBIMBING UTAMA</span>
                </div>
                <div class="fw-bolder text-dark fs-6 mb-1 text-truncate">{{ $dosen_pembimbing['nama'] }}</div>
                <div class="text-muted fs-8 mb-2">NIP: {{ $dosen_pembimbing['nip'] }}</div>
                <span class="badge badge-light-{{ $dosen_pembimbing['badge_status'] }} fw-bolder fs-8 px-2 py-1">
                    {{ $dosen_pembimbing['status_hadir'] }}
                </span>
            </div>
        </div>
    </div>

    <!-- Kartu 4: Jadwal Bimbingan Terdekat -->
    <div class="col-xl-3 col-md-6">
        <div class="card card-custom bg-body border border-gray-200 shadow-sm h-100">
            <div class="card-body p-6 d-flex flex-column justify-content-between">
                <div>
                    <div class="d-flex align-items-center justify-content-between mb-2">
                        <span class="text-gray-600 fw-bolder fs-7 text-uppercase ls-1">JADWAL TERDEKAT</span>
                        <span class="badge badge-{{ ! empty($jadwal_terdekat['is_h1']) ? 'danger' : 'light-secondary text-muted' }} fw-bolder fs-9">{{ $jadwal_terdekat['sisa'] }}</span>
                    </div>
                    <div class="fw-bolder text-dark fs-6 mb-1">{{ $jadwal_terdekat['tanggal'] }}</div>
                    <div class="text-primary fw-bold fs-7 mb-2">
                        {{ $jadwal_terdekat['waktu'] }}
                    </div>
                </div>
                <div class="pt-2 border-top border-gray-200 d-flex align-items-center justify-content-between">
                    <span class="badge badge-light-warning fw-bolder fs-9">
                        {{ $jadwal_terdekat['tempat'] }}
                    </span>
                    @if (!empty($jadwal_terdekat['is_h1']))
                        <button type="button"
                                class="btn btn-primary btn-sm fw-bolder px-2.5 py-1 fs-9"
                                data-wa-url="{{ $remind_whatsapp['url'] ?? '' }}"
                                data-wa-number="{{ $remind_whatsapp['number'] ?? '' }}"
                                data-wa-gateway="{{ !empty($remind_whatsapp['gateway_configured']) ? '1' : '0' }}"
                                onclick="remindDosenPembimbing(this)">
                            REMIND DOSEN
                        </button>
                    @else
                        <button type="button" class="btn btn-light btn-sm fw-bolder px-2.5 py-1 fs-9 text-muted cursor-not-allowed" disabled title="Tombol Remind Dosen hanya aktif ketika jadwal bimbingan H-1">
                            REMIND DOSEN
                        </button>
                    @endif
                </div>
            </div>
        </div>
    </div>
</div>

<!-- 2. Card Tunggal Terpadu (Tabel Bimbingan, Review Dokumen & Diskusi Skripsi) -->
<div class="card card-custom bg-body border border-gray-200 shadow-sm mb-7">
    <div class="card-header border-0 pt-4 pb-0">
        @php
            $activeTab = session('active_tab', 'tabel');
        @endphp
        <!-- Nav Tabs (Matching screenshot style: Semester Ganjil, Semester Genap) -->
        <ul class="nav nav-tabs nav-line-tabs nav-line-tabs-2x border-0 fs-5 fw-bolder" role="tablist">
            <li class="nav-item" role="presentation">
                <a class="nav-link {{ $activeTab === 'tabel' ? 'active' : '' }} text-active-primary pb-3 me-6 cursor-pointer" data-bs-toggle="tab" href="#tab_tabel_bimbingan" role="tab">
                    Tabel Bimbingan Skripsi
                </a>
            </li>
            <li class="nav-item" role="presentation">
                <a class="nav-link {{ $activeTab === 'review' ? 'active' : '' }} text-active-primary pb-3 me-6 cursor-pointer" data-bs-toggle="tab" href="#tab_review_dokumen" role="tab">
                    Review Dokumen
                    <span class="badge badge-light-warning fw-bolder fs-9 ms-2">{{ count($review_dokumen['catatan_review']) }}</span>
                </a>
            </li>
            <li class="nav-item" role="presentation">
                <a class="nav-link {{ $activeTab === 'diskusi' ? 'active' : '' }} text-active-primary pb-3 cursor-pointer" data-bs-toggle="tab" href="#tab_diskusi_skripsi" role="tab">
                    Diskusi Skripsi
                    <span class="badge badge-light-success fw-bolder fs-9 ms-2">{{ count($diskusi_skripsi) }}</span>
                </a>
            </li>
        </ul>
    </div>
    <div class="card-body pt-4">
        <div class="tab-content">
            <!-- Tab 1: Tabel Bimbingan Skripsi -->
            <div class="tab-pane fade {{ $activeTab === 'tabel' ? 'show active' : '' }}" id="tab_tabel_bimbingan" role="tabpanel">
                <div class="table-responsive">
                    <table class="table table-row-dashed table-row-gray-300 align-middle gs-0 gy-4">
                        <thead>
                            <tr class="fw-bolder text-muted bg-light">
                                <th class="ps-4 min-w-140px rounded-start">Tanggal & Waktu</th>
                                <th class="min-w-220px">BAB / Topik Bimbingan</th>
                                <th class="min-w-180px text-center">Upload Dokumen Draft</th>
                                <th class="min-w-120px text-center">Status</th>
                                <th class="min-w-180px text-center">Dokumentasi (Webcam)</th>
                                <th class="min-w-140px text-end pe-4 rounded-end">Aksi</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse ($riwayat_bimbingan as $item)
                            <tr>
                                <td class="ps-4">
                                    @if ($item['status'] === 'Proses' || empty($item['tanggal']))
                                        <span class="badge badge-light-secondary text-muted fw-bold fs-8">
                                            Menunggu Dosen
                                        </span>
                                    @else
                                        <div class="d-flex flex-column">
                                            <span class="text-dark fw-bolder fs-6">{{ $item['tanggal'] }}</span>
                                            <span class="text-muted fs-8">{{ $item['waktu'] }}</span>
                                        </div>
                                    @endif
                                </td>
                                <td>
                                    <span class="text-dark fw-bold fs-7">{{ $item['topik'] }}</span>
                                </td>
                                <td class="text-center">
                                    <div id="doc_draft_container_{{ $item['id'] }}">
                                        @if (!empty($item['dokumen']))
                                            @if (!empty($item['download_url']))
                                                <a href="{{ $item['download_url'] }}" class="badge badge-light-primary border border-primary border-dashed fw-bolder px-3 py-2 fs-8 text-primary text-hover-underline me-1">
                                                    {{ $item['dokumen'] }}
                                                </a>
                                            @elseif (!empty($active_dokumen_id) && $item['dokumen'] === ($review_dokumen['nama_file'] ?? ''))
                                                <a href="{{ route('mahasiswa.bimbingan-skripsi.download', $active_dokumen_id) }}" class="badge badge-light-primary border border-primary border-dashed fw-bolder px-3 py-2 fs-8 text-primary text-hover-underline me-1">
                                                    {{ $item['dokumen'] }}
                                                </a>
                                            @else
                                                <a href="#" class="badge badge-light-primary border border-primary border-dashed fw-bolder px-3 py-2 fs-8 text-primary text-hover-underline me-1" onclick="event.preventDefault(); alert('Mengunduh {{ addslashes($item['dokumen']) }}...');">
                                                    {{ $item['dokumen'] }}
                                                </a>
                                            @endif
                                            @if ($item['status'] === 'ACC' || $item['status'] === 'Selesai' || $item['status'] === 'Revisi' || !empty($active_dokumen_id))
                                                <button type="button" class="btn btn-icon btn-bg-light btn-active-color-primary btn-sm h-25px w-25px" title="Ganti File Draft" onclick="openUploadModal({{ $item['id'] }}, '{{ addslashes($item['topik']) }}')">
                                                    <i class="fas fa-pencil-alt fs-9"></i>
                                                </button>
                                            @endif
                                        @else
                                            @if ($item['status'] === 'ACC' || $item['status'] === 'Selesai' || $item['status'] === 'Revisi')
                                                <button type="button" class="btn btn-sm btn-light-info fw-bolder px-3 py-1.5 fs-8" onclick="openUploadModal({{ $item['id'] }}, '{{ addslashes($item['topik']) }}')">
                                                    Upload Draft
                                                </button>
                                            @else
                                                <button type="button" class="btn btn-sm btn-light fw-bold px-3 py-1.5 fs-8 text-muted cursor-not-allowed" disabled title="Upload draft hanya dapat dilakukan jika status bimbingan telah di-ACC Dosen">
                                                    Upload Draft
                                                </button>
                                            @endif
                                        @endif
                                    </div>
                                </td>
                                <td class="text-center">
                                    @if ($item['status'] === 'Proses')
                                        <span class="badge badge-light-warning fw-bolder px-3 py-2 fs-8">
                                            Proses
                                        </span>
                                    @elseif ($item['status'] === 'ACC')
                                        <span class="badge badge-light-primary fw-bolder px-3 py-2 fs-8">
                                            ACC
                                        </span>
                                    @elseif ($item['status'] === 'Revisi')
                                        <span class="badge badge-light-danger fw-bolder px-3 py-2 fs-8">
                                            Revisi
                                        </span>
                                    @else
                                        <span class="badge badge-light-success fw-bolder px-3 py-2 fs-8">
                                            Selesai
                                        </span>
                                    @endif
                                </td>
                                <td class="text-center">
                                    <div class="d-flex align-items-center justify-content-center gap-2" id="doc_preview_container_skripsi_{{ $item['id'] }}">
                                        @if (!empty($item['foto']))
                                            @php $fotoSrc = str_starts_with($item['foto'], 'http') ? $item['foto'] : asset($item['foto']); @endphp
                                            <div class="symbol symbol-40px symbol-2px cursor-pointer" onclick="viewDokumentasi('{{ $fotoSrc }}', '{{ addslashes($item['topik']) }}')">
                                                <img src="{{ $fotoSrc }}" alt="Foto Webcam" class="rounded border border-2 border-primary" style="object-fit: cover;" />
                                            </div>
                                            <span class="badge badge-light-success fs-9 fw-bolder">Ada Foto</span>
                                        @else
                                            <span class="badge badge-light-secondary text-muted fs-9 fw-bold">Belum Ada</span>
                                        @endif
                                    </div>
                                </td>
                                <td class="text-end pe-4">
                                    <div id="doc_action_container_skripsi_{{ $item['id'] }}">
                                        @if ($item['status'] === 'Proses' || $item['status'] === 'ACC')
                                            <button type="button" class="btn btn-sm btn-light fw-bold px-3 py-1.5 text-muted cursor-not-allowed" disabled title="Dokumentasi hanya dapat diunggah jika status bimbingan Selesai">
                                                Ambil Foto
                                            </button>
                                        @elseif (!empty($item['foto']))
                                            @php $fotoActionSrc = str_starts_with($item['foto'], 'http') ? $item['foto'] : asset($item['foto']); @endphp
                                            <button type="button" class="btn btn-sm btn-light-success fw-bolder px-3 py-1.5" onclick="viewDokumentasi('{{ $fotoActionSrc }}', '{{ addslashes($item['topik']) }}')">
                                                Terkirim
                                            </button>
                                        @else
                                            <button type="button"
                                                    class="btn btn-sm btn-light-primary fw-bolder px-3 py-1.5"
                                                    data-dokumentasi-url="{{ $item['dokumentasi_url'] ?? (! empty($active_dokumen_id) ? route('mahasiswa.bimbingan-skripsi.dokumentasi', $active_dokumen_id) : '') }}"
                                                    onclick="openWebcamModal({{ $item['id'] }}, '{{ addslashes($item['topik']) }}', this)">
                                                Ambil Foto
                                            </button>
                                        @endif
                                    </div>
                                </td>
                            </tr>
                            @empty
                            <tr>
                                <td colspan="6" class="text-center py-8 text-muted fw-semibold fs-7">
                                    Belum ada riwayat sesi bimbingan skripsi. Klik tombol <strong>Ajukan Bimbingan Skripsi</strong> untuk mendaftarkan judul dan draf pertama Anda.
                                </td>
                            </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
                @include('partials.pagination_footer', ['paginator' => $riwayat_bimbingan, 'label' => 'sesi bimbingan'])
            </div>

            <!-- Tab 2: Review Dokumen -->
            <div class="tab-pane fade {{ $activeTab === 'review' ? 'show active' : '' }}" id="tab_review_dokumen" role="tabpanel">
                @if (! empty($active_dokumen_id))
                    <div class="d-flex flex-wrap justify-content-between align-items-center gap-3 mb-4">
                        <div class="text-muted fs-7 fw-semibold">
                            Judul: <strong class="text-dark">{{ $mahasiswa['judul_skripsi'] }}</strong>
                        </div>
                        <button type="button" class="btn btn-sm btn-light-info fw-bolder" onclick="openUploadModal(1, '{{ addslashes($ringkasan['bab_aktif'] ?? 'Draf Skripsi') }}')">
                            Unggah Revisi Draf Baru
                        </button>
                    </div>

                    @include('partials.skripsi_dokumen_viewer', [
                        'roleMode' => 'mahasiswa',
                        'dokumen' => $review_dokumen,
                        'sections' => $review_dokumen['sections'],
                        'komentars' => $review_dokumen['catatan_review'],
                        'storeKomentarUrl' => route('mahasiswa.bimbingan-skripsi.komentar.store', $active_dokumen_id),
                        'downloadUrl' => route('mahasiswa.bimbingan-skripsi.download', $active_dokumen_id),
                        'previewUrl' => route('mahasiswa.bimbingan-skripsi.preview', $active_dokumen_id),
                        'currentUserName' => $mahasiswa['nama'],
                    ])
                @elseif (! empty($is_persisted_student))
                    <div class="p-8 text-center rounded-3 bg-light border border-dashed border-gray-300">
                        <h5 class="fw-bolder text-dark mb-1">Belum Ada Draf Skripsi Diunggah</h5>
                        <p class="text-muted fs-7 mb-4">Unggah berkas draf proposal atau bab awal (.pdf / .docx / .txt) agar naskah dan komentar dosen pembimbing langsung tersinkronisasi.</p>
                        <button type="button" class="btn btn-primary fw-bolder btn-sm" data-bs-toggle="modal" data-bs-target="#modal_ajukan_skripsi">
                            Ajukan &amp; Unggah Draf Pertama
                        </button>
                    </div>
                @else
                    <div class="d-flex align-items-center justify-content-between p-4 bg-light-primary rounded mb-5 border border-primary border-dashed">
                        <div class="d-flex align-items-center">
                            <div class="d-flex flex-column">
                                <span class="text-dark fw-bolder fs-6">{{ $review_dokumen['nama_file'] }}</span>
                                <span class="text-muted fs-7">Versi: {{ $review_dokumen['versi'] }} • Diunggah: {{ $review_dokumen['tanggal_upload'] }}</span>
                            </div>
                        </div>
                    </div>

                    <h5 class="fw-bolder text-dark fs-6 mb-4">Catatan Review Dosen Pembimbing:</h5>
                    <div class="d-flex flex-column gap-3 mb-3">
                        @foreach ($review_dokumen['catatan_review'] as $rev)
                        <div class="p-4 rounded-3 bg-light border border-gray-200">
                            <div class="d-flex align-items-center justify-content-between mb-2">
                                <span class="fw-bolder fs-7 text-primary">{{ $rev['halaman'] }}</span>
                                <span class="badge badge-light-{{ $rev['badge'] }} fw-bolder px-3 py-2 fs-8">{{ $rev['status'] }}</span>
                            </div>
                            <p class="text-gray-700 fs-7 fw-semibold mb-0">
                                "{{ $rev['catatan'] }}"
                            </p>
                        </div>
                        @endforeach
                    </div>
                @endif
            </div>

            <!-- Tab 3: Diskusi Skripsi -->
            <div class="tab-pane fade {{ $activeTab === 'diskusi' ? 'show active' : '' }}" id="tab_diskusi_skripsi" role="tabpanel">
                @if (! empty($is_persisted_student) && empty($active_dokumen_id))
                    <div class="p-8 text-center rounded-3 bg-light border border-dashed border-gray-300">
                        <h5 class="fw-bolder text-dark mb-1">Kolom Diskusi Belum Aktif</h5>
                        <p class="text-muted fs-7 mb-4">Ajukan judul dan unggah draf awal skripsi terlebih dahulu agar kolom diskusi dua arah terhubung dengan Dosen Pembimbing Anda.</p>
                        <button type="button" class="btn btn-primary fw-bolder btn-sm" data-bs-toggle="modal" data-bs-target="#modal_ajukan_skripsi">
                            Mulai Pengajuan Skripsi
                        </button>
                    </div>
                @else
                    @include('partials.skripsi_diskusi_panel', [
                        'roleMode' => 'mahasiswa',
                        'diskusi' => $diskusi_skripsi,
                        'storeDiskusiUrl' => ! empty($active_dokumen_id) ? route('mahasiswa.bimbingan-skripsi.diskusi.store', $active_dokumen_id) : '#',
                        'panelTitle' => 'Diskusi Skripsi Dua Arah',
                        'panelSubtitle' => 'Pesan langsung antara '.$mahasiswa['nama'].' & '.$dosen_pembimbing['nama'],
                    ])
                @endif
            </div>
        </div>
    </div>
</div>

<!-- Modal Ajukan Bimbingan Skripsi -->
<div class="modal fade" id="modal_ajukan_skripsi" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered modal-lg">
        <div class="modal-content rounded-4">
            <div class="modal-header border-0 pb-0">
                <h3 class="modal-title fw-bolder fs-3 text-dark">Ajukan Bimbingan Skripsi Baru</h3>
                <div class="btn btn-icon btn-sm btn-active-light-primary ms-2" data-bs-dismiss="modal" aria-label="Close">
                    <i class="fas fa-times fs-4"></i>
                </div>
            </div>
            <div class="modal-body scroll-y px-10 py-7">
                <div class="alert alert-light-info d-flex align-items-center p-4 mb-5 border-dashed border-info rounded-3">
                    <div class="fs-7 text-gray-700 fw-semibold">
                        <strong>Informasi:</strong> Waktu, tanggal, dan tempat bimbingan akan ditentukan dan dikonfirmasi langsung oleh Dosen Pembimbing setelah pengajuan Anda dikirim.
                    </div>
                </div>

                <form id="form_ajukan_skripsi" action="{{ ! empty($can_create_initial) ? route('mahasiswa.bimbingan-skripsi.store-awal') : '#' }}" method="POST" enctype="multipart/form-data">
                    @csrf
                    @if (! empty($can_create_initial) && empty($dosen_pembimbing['is_assigned']) && $dosen_options->isNotEmpty())
                        <div class="mb-5">
                            <label class="form-label fw-bold fs-6 required">Pilih Dosen Pembimbing Skripsi (PSTI UPI)</label>
                            <select class="form-select form-select-solid" name="dosen_pembimbing_id" data-control="select2" data-dropdown-parent="#modal_ajukan_skripsi" data-placeholder="-- Pilih Dosen Pembimbing --" required>
                                <option value="">-- Pilih Dosen Pembimbing --</option>
                                @foreach ($dosen_options as $dsn)
                                    <option value="{{ $dsn->id }}" {{ old('dosen_pembimbing_id') == $dsn->id ? 'selected' : '' }}>
                                        {{ $dsn->name }} ({{ $dsn->nomor_induk ?: $dsn->email }})
                                    </option>
                                @endforeach
                            </select>
                        </div>
                    @endif

                    @if (! empty($can_create_initial) && empty($active_dokumen_id))
                        <div class="mb-5">
                            <label class="form-label fw-bold fs-6 required">Judul Rencana / Tugas Akhir Skripsi</label>
                            <input type="text" class="form-control form-control-solid" name="judul_skripsi" value="{{ old('judul_skripsi') }}" required placeholder="Contoh: Rancang Bangun Sistem Pembelajaran Adaptif Berbasis Web pada Prodi PSTI UPI" />
                        </div>
                    @endif

                    <div class="mb-5">
                        <label class="form-label fw-bold fs-6 required">BAB / Topik Bimbingan Skripsi</label>
                        <select class="form-select form-select-solid" name="bab_aktif" data-control="select2" data-dropdown-parent="#modal_ajukan_skripsi" data-placeholder="Pilih BAB / Topik Bimbingan" required>
                            <option value="Bab I (Pendahuluan)" {{ empty($active_dokumen_id) ? 'selected' : '' }}>BAB I: Pendahuluan & Latar Belakang</option>
                            <option value="Bab II (Tinjauan Pustaka)">BAB II: Tinjauan Pustaka & Research Gap</option>
                            <option value="Bab III (Metodologi Penelitian)" {{ ! empty($active_dokumen_id) ? 'selected' : '' }}>BAB III: Metodologi Penelitian & Perancangan System</option>
                            <option value="Bab IV (Hasil & Pembahasan)">BAB IV: Hasil & Pembahasan Sistem</option>
                            <option value="Bab V (Kesimpulan & Saran)">BAB V: Kesimpulan & Saran</option>
                        </select>
                    </div>

                    <div class="mb-5">
                        <label class="form-label fw-bold fs-6 required">Detail / Catatan Revisi yang Didiskusikan</label>
                        <textarea class="form-control form-control-solid" name="detail_agenda" rows="4" required placeholder="Tuliskan poin-poin revisi atau draf yang ingin dikonsultasikan dengan Dosen Pembimbing..."></textarea>
                    </div>

                    @if (! empty($can_create_initial))
                        <div class="mb-5">
                            <label class="form-label fw-bold fs-6">Unggah Berkas Draf (Opsional — PDF / DOCX / TXT)</label>
                            <input type="file" name="file_draft" class="form-control form-control-solid" accept=".pdf,.docx,.doc,.txt" />
                            <div class="form-text fs-8 text-muted">Isi berkas akan otomatis diekstrak menjadi naskah komentar langsung.</div>
                        </div>
                    @endif

                    <div class="text-end pt-5">
                        <button type="button" class="btn btn-light me-3" data-bs-dismiss="modal">Batal</button>
                        <button type="submit" class="btn btn-primary fw-bolder">
                            Kirim Pengajuan Bimbingan
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>
</div>

<!-- Modal Webcam Capture Dokumentasi -->
<div class="modal fade" id="modal_webcam_capture" tabindex="-1" aria-hidden="true" data-bs-backdrop="static">
    <div class="modal-dialog modal-dialog-centered modal-lg">
        <div class="modal-content rounded-4">
            <div class="modal-header border-0 pb-0">
                <h3 class="modal-title fw-bolder fs-3 text-dark">
                    Ambil Dokumentasi Bimbingan Skripsi (Webcam)
                </h3>
                <div class="btn btn-icon btn-sm btn-active-light-primary ms-2" onclick="closeWebcamModal()" aria-label="Close">
                    <i class="fas fa-times fs-4"></i>
                </div>
            </div>
            <div class="modal-body scroll-y px-8 py-6">
                <p class="text-muted fs-7 mb-4">
                    Topik Sesi: <strong id="webcam_topik_title" class="text-dark">---</strong>
                </p>

                <!-- Camera Feed Container -->
                <div class="position-relative bg-dark rounded-4 overflow-hidden d-flex align-items-center justify-content-center mb-5" style="min-height: 320px;">
                    <video id="webcam_stream" autoplay playsinline class="w-100 h-100 rounded-4" style="max-height: 340px; object-fit: cover; display: block;"></video>
                    <img id="captured_result_img" class="w-100 h-100 rounded-4" style="max-height: 340px; object-fit: cover; display: none;" alt="Hasil Capture" />
                    <canvas id="webcam_canvas" style="display: none;"></canvas>

                    <div id="live_camera_badge" class="position-absolute top-0 start-0 m-4 badge badge-danger fw-bolder px-3 py-2 fs-8">
                        LIVE WEBCAM
                    </div>
                </div>

                <div class="alert alert-light-warning d-flex align-items-center p-3 mb-4 rounded-3 border border-warning border-dashed">
                    <div class="fs-8 text-gray-700 fw-semibold">
                        Pastikan wajah Anda dan Dosen Pembimbing terlihat jelas di kamera sebelum menekan tombol ambil foto.
                    </div>
                </div>

                <div class="d-flex justify-content-between align-items-center pt-2">
                    <button type="button" class="btn btn-light fw-bold" onclick="closeWebcamModal()">Batal</button>
                    <div>
                        <button type="button" id="btn_retake_photo" class="btn btn-light-warning fw-bolder me-2" style="display: none;" onclick="retakePhoto()">
                            Foto Ulang
                        </button>
                        <button type="button" id="btn_capture_photo" class="btn btn-primary fw-bolder px-6" onclick="captureSnapshot()">
                            Ambil Foto Snapshot
                        </button>
                        <button type="button" id="btn_save_photo" class="btn btn-success fw-bolder px-6" style="display: none;" onclick="saveDokumentasiPhoto()">
                            Simpan Dokumentasi
                        </button>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Modal Upload Dokumen Draft Skripsi -->
<div class="modal fade" id="modal_upload_dokumen" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered modal-md">
        <div class="modal-content rounded-4">
            <div class="modal-header border-0 pb-0">
                <h3 class="modal-title fw-bolder fs-4 text-dark">
                    Upload Dokumen Draft Skripsi
                </h3>
                <div class="btn btn-icon btn-sm btn-active-light-primary ms-2" data-bs-dismiss="modal" aria-label="Close">
                    <i class="fas fa-times fs-4"></i>
                </div>
            </div>
            <div class="modal-body scroll-y px-8 py-6">
                <p class="text-muted fs-7 mb-4">
                    Topik Bimbingan: <strong id="upload_topik_title" class="text-dark">---</strong>
                </p>

                <form id="form_upload_dokumen"
                      method="POST"
                      enctype="multipart/form-data"
                      action="{{ ! empty($active_dokumen_id) ? route('mahasiswa.bimbingan-skripsi.upload', $active_dokumen_id) : '#' }}"
                      onsubmit="return submitUploadDokumen(event)">
                    @csrf
                    <div class="mb-4">
                        <label class="form-label fw-bold fs-7">Bab Aktif Saat Ini</label>
                        <input type="text" name="bab_aktif" id="input_upload_bab" class="form-control form-control-solid fs-7" value="{{ $ringkasan['bab_aktif'] ?? 'Bab III (Metodologi Penelitian)' }}" />
                    </div>

                    <div class="mb-4">
                        <label class="form-label fw-bold fs-7">Pilih File Draft (PDF / DOCX / TXT)</label>
                        <input type="file" name="file_draft" id="input_file_draft" class="form-control form-control-solid" accept=".pdf,.docx,.doc,.txt" />
                        <div class="form-text fs-8 text-muted mt-1">Format diperbolehkan: .pdf, .docx, .doc, .txt (Maksimal 15 MB).</div>
                    </div>

                    @if (! empty($active_dokumen_id))
                        <div class="alert alert-light-info d-flex align-items-center p-3 mb-4 rounded-3 fs-8 text-gray-800">
                            <div>
                                Naskah pada tab <strong>Review Dokumen</strong> dan halaman <strong>Dosen Pembimbing</strong> otomatis disinkronkan dengan isi berkas (<strong>PDF / DOCX / TXT</strong>) yang Anda unggah.
                            </div>
                        </div>
                        <div class="mb-4">
                            <label class="form-label fw-bold fs-7">Teks Naskah Manual (Opsional — Biarkan kosong jika mengunggah file)</label>
                            <textarea name="konten_naskah" id="input_konten_naskah" rows="4" class="form-control form-control-solid fs-8" placeholder="Kosongkan agar sistem mengekstrak isi dokumen otomatis dari file yang diunggah, atau isi manual jika tidak mengunggah berkas..."></textarea>
                        </div>
                    @endif

                    <div class="text-end pt-3">
                        <button type="button" class="btn btn-light me-3" data-bs-dismiss="modal">Batal</button>
                        <button type="submit" class="btn btn-primary fw-bolder">
                            Unggah Dokumen
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>
</div>

<!-- Modal View Photo Dokumentasi -->
<div class="modal fade" id="modal_view_dokumentasi" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered modal-md">
        <div class="modal-content rounded-4">
            <div class="modal-header border-0 pb-0">
                <h4 class="modal-title fw-bolder fs-5 text-dark" id="view_foto_title">Foto Dokumentasi Bimbingan</h4>
                <div class="btn btn-icon btn-sm btn-active-light-primary ms-2" data-bs-dismiss="modal" aria-label="Close">
                    <i class="fas fa-times fs-4"></i>
                </div>
            </div>
            <div class="modal-body text-center p-6">
                <img id="view_foto_img" src="" class="img-fluid rounded-3 border border-gray-300 mb-3 shadow-sm" alt="Foto Dokumentasi Full" />
                <span class="badge badge-light-success fw-bolder px-3 py-2 fs-8">
                    Tervalidasi Sistem BIMASTI
                </span>
            </div>
        </div>
    </div>
</div>
@endsection

@push('scripts')
<script>
    let activeBimbinganId = null;
    let activeDokumentasiUrl = '';
    let activeUploadBimbinganId = null;
    let webcamStreamTrack = null;
    let capturedDataUrl = null;

    function openUploadModal(id, topik) {
        activeUploadBimbinganId = id;
        document.getElementById('upload_topik_title').innerText = topik;
        const fileEl = document.getElementById('input_file_draft');
        if (fileEl) fileEl.value = '';
        const modal = new bootstrap.Modal(document.getElementById('modal_upload_dokumen'));
        modal.show();
    }

    function submitUploadDokumen(e) {
        const hasPersistedAction = @json(! empty($active_dokumen_id));
        const fileInput = document.getElementById('input_file_draft');
        const naskahInput = document.getElementById('input_konten_naskah');

        if (hasPersistedAction) {
            if ((!fileInput?.files || fileInput.files.length === 0) && (!naskahInput || !naskahInput.value.trim())) {
                e.preventDefault();
                alert('Silakan pilih berkas draf atau perbarui teks naskah terlebih dahulu.');
                return false;
            }
            return true;
        }

        e.preventDefault();
        if (!fileInput.files || fileInput.files.length === 0) return false;

        const fileName = fileInput.files[0].name;
        const targetContainer = document.getElementById('doc_draft_container_' + activeUploadBimbinganId);
        if (targetContainer) {
            targetContainer.innerHTML = `
                <a href="#" class="badge badge-light-primary border border-primary border-dashed fw-bolder px-3 py-2 fs-8 text-primary text-hover-underline me-1" onclick="event.preventDefault(); alert('Mengunduh ${fileName}...');">
                    ${fileName}
                </a>
                <button type="button" class="btn btn-icon btn-bg-light btn-active-color-primary btn-sm h-25px w-25px" title="Ganti File Draft" onclick="openUploadModal(${activeUploadBimbinganId}, 'Draft Skripsi')">
                    <i class="fas fa-pencil-alt fs-9"></i>
                </button>
            `;
        }

        const modalEl = document.getElementById('modal_upload_dokumen');
        const modalInstance = bootstrap.Modal.getInstance(modalEl);
        if (modalInstance) modalInstance.hide();

        alert("Dokumen draft '" + fileName + "' berhasil diunggah untuk sesi bimbingan skripsi ini!");
        return false;
    }

    function escapeHtml(text) {
        const div = document.createElement('div');
        div.textContent = String(text ?? '');
        return div.innerHTML;
    }

    async function remindDosenPembimbing(btn) {
        if (!btn) return;

        const preUrl = btn.dataset.waUrl || '';
        const isGatewayConfigured = btn.dataset.waGateway === '1';

        // Buka tautan wa.me secara sinkron di dalam event klik agar tidak diblokir popup blocker browser.
        if (!isGatewayConfigured && preUrl) {
            window.open(preUrl, '_blank', 'noopener,noreferrer');
        }

        btn.disabled = true;
        try {
            const res = await fetch("{{ route('mahasiswa.bimbingan-skripsi.remind') }}", {
                method: 'POST',
                headers: {
                    'Accept': 'application/json',
                    'X-Requested-With': 'XMLHttpRequest',
                    'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]')?.content || ''
                }
            });
            if (!res.ok) {
                throw new Error('HTTP ' + res.status);
            }

            const data = await res.json();
            const waUrl = data.whatsapp_url || preUrl;
            const waSent = data.gateway_sent === true;

            if (waSent) {
                btn.className = "btn btn-success btn-sm fw-bolder px-2.5 py-1 fs-9";
                btn.innerHTML = 'TERKIRIM';
            } else {
                btn.disabled = false;
                btn.className = "btn btn-primary btn-sm fw-bolder px-2.5 py-1 fs-9";
                btn.innerHTML = 'REMIND DOSEN';
            }

            if (window.Swal) {
                const title = waSent
                    ? 'Pengingat WhatsApp Terkirim'
                    : (data.gateway_configured ? 'Gateway Gagal — Kirim via WhatsApp' : 'Lanjutkan Kirim di WhatsApp');
                const safeMessage = escapeHtml(data.message || "Pengingat bimbingan skripsi berhasil diproses.");
                const waButtonHtml = waUrl
                    ? '<div class="mt-3"><a href="' + escapeHtml(waUrl) + '" target="_blank" rel="noopener noreferrer" class="btn btn-sm btn-primary fw-bolder">Buka WhatsApp</a></div>'
                    : '';

                Swal.fire({
                    icon: waSent ? 'success' : 'info',
                    title: title,
                    html: safeMessage + waButtonHtml,
                    confirmButtonText: 'Tutup',
                    customClass: { confirmButton: 'btn btn-light' }
                });
            } else {
                alert(data.message || "Pengingat bimbingan skripsi H-1 telah diproses untuk {{ addslashes($dosen_pembimbing['nama']) }}.");
            }
        } catch (err) {
            btn.disabled = false;
            if (window.Swal) {
                Swal.fire({
                    icon: 'error',
                    title: 'Gagal Memproses Pengingat',
                    text: 'Gagal menyimpan pengingat bimbingan skripsi ke server.',
                    confirmButtonText: 'Tutup',
                    customClass: { confirmButton: 'btn btn-light' }
                });
            } else {
                alert("Gagal mengirim pengingat bimbingan skripsi.");
            }
        }
    }

    function openWebcamModal(id, topik, triggerBtn) {
        activeBimbinganId = id;
        activeDokumentasiUrl = triggerBtn?.getAttribute('data-dokumentasi-url') || '';
        capturedDataUrl = null;
        document.getElementById('webcam_topik_title').innerText = topik;

        document.getElementById('webcam_stream').style.display = 'block';
        document.getElementById('captured_result_img').style.display = 'none';
        document.getElementById('live_camera_badge').style.display = 'inline-block';

        document.getElementById('btn_capture_photo').style.display = 'inline-block';
        document.getElementById('btn_retake_photo').style.display = 'none';
        document.getElementById('btn_save_photo').style.display = 'none';

        const webcamModal = new bootstrap.Modal(document.getElementById('modal_webcam_capture'));
        webcamModal.show();

        if (navigator.mediaDevices && navigator.mediaDevices.getUserMedia) {
            navigator.mediaDevices.getUserMedia({ video: { width: 1280, height: 720 } })
                .then(function(stream) {
                    webcamStreamTrack = stream;
                    const videoEl = document.getElementById('webcam_stream');
                    videoEl.srcObject = stream;
                })
                .catch(function(err) {
                    console.log("Webcam access warning / fallback mode:", err);
                    simulateWebcamFeed();
                });
        } else {
            simulateWebcamFeed();
        }
    }

    function simulateWebcamFeed() {
        const videoEl = document.getElementById('webcam_stream');
        videoEl.poster = "https://images.unsplash.com/photo-1522202176988-66273c2fd55f?auto=format&fit=crop&w=600&q=80";
    }

    function captureSnapshot() {
        const video = document.getElementById('webcam_stream');
        const canvas = document.getElementById('webcam_canvas');
        const context = canvas.getContext('2d');

        canvas.width = 640;
        canvas.height = 480;

        if (video.srcObject && video.readyState === 4) {
            context.drawImage(video, 0, 0, 640, 480);
            capturedDataUrl = canvas.toDataURL('image/jpeg');
        } else {
            context.fillStyle = "#1e1e2d";
            context.fillRect(0, 0, 640, 480);

            context.fillStyle = "#3699ff";
            context.font = "bold 24px Poppins, sans-serif";
            context.fillText("BIMASTI SKRIPSI DOCUMENTATION", 110, 200);

            context.fillStyle = "#ffffff";
            context.font = "16px Poppins, sans-serif";
            context.fillText("Mahasiswa: {{ addslashes($mahasiswa['nama']) }} ({{ addslashes($mahasiswa['nim']) }})", 130, 240);
            context.fillText("Waktu Foto: " + new Date().toLocaleString('id-ID'), 130, 270);
            context.fillText("Status: Dokumentasi Bimbingan Skripsi Valid", 130, 300);

            capturedDataUrl = canvas.toDataURL('image/jpeg');
        }

        const resultImg = document.getElementById('captured_result_img');
        resultImg.src = capturedDataUrl;
        resultImg.style.display = 'block';

        video.style.display = 'none';
        document.getElementById('live_camera_badge').style.display = 'none';

        document.getElementById('btn_capture_photo').style.display = 'none';
        document.getElementById('btn_retake_photo').style.display = 'inline-block';
        document.getElementById('btn_save_photo').style.display = 'inline-block';
    }

    function retakePhoto() {
        document.getElementById('webcam_stream').style.display = 'block';
        document.getElementById('captured_result_img').style.display = 'none';
        document.getElementById('live_camera_badge').style.display = 'inline-block';

        document.getElementById('btn_capture_photo').style.display = 'inline-block';
        document.getElementById('btn_retake_photo').style.display = 'none';
        document.getElementById('btn_save_photo').style.display = 'none';
        capturedDataUrl = null;
    }

    function closeWebcamModal() {
        if (webcamStreamTrack) {
            webcamStreamTrack.getTracks().forEach(track => track.stop());
            webcamStreamTrack = null;
        }
        const modalEl = document.getElementById('modal_webcam_capture');
        const modalInstance = bootstrap.Modal.getInstance(modalEl);
        if (modalInstance) {
            modalInstance.hide();
        }
    }

    async function saveDokumentasiPhoto() {
        if (!capturedDataUrl || !activeBimbinganId) return;

        let savedUrl = capturedDataUrl;
        const saveBtn = document.getElementById('btn_save_photo');
        if (saveBtn) saveBtn.disabled = true;

        @if (! empty($active_dokumen_id))
        try {
            const url = activeDokumentasiUrl || "{{ route('mahasiswa.bimbingan-skripsi.dokumentasi', ['dokumen' => $active_dokumen_id]) }}";
            const res = await fetch(url, {
                method: 'POST',
                headers: {
                    'Accept': 'application/json',
                    'Content-Type': 'application/json',
                    'X-Requested-With': 'XMLHttpRequest',
                    'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]')?.content || ''
                },
                body: JSON.stringify({ foto_data: capturedDataUrl })
            });
            const data = await res.json();
            if (!res.ok) {
                alert(data.message || 'Gagal menyimpan foto dokumentasi ke database.');
                if (saveBtn) saveBtn.disabled = false;
                return;
            }
            if (data.foto_url) {
                savedUrl = data.foto_url + '?t=' + Date.now();
            }
        } catch (err) {
            alert('Terjadi kesalahan koneksi saat menyimpan dokumentasi ke database.');
            if (saveBtn) saveBtn.disabled = false;
            return;
        }
        @endif

        if (saveBtn) saveBtn.disabled = false;

        const targetContainer = document.getElementById('doc_preview_container_skripsi_' + activeBimbinganId);
        if (targetContainer) {
            targetContainer.innerHTML = `
                <div class="symbol symbol-40px symbol-2px cursor-pointer" onclick="viewDokumentasi('${savedUrl}', 'Foto Dokumentasi Terbaru')">
                    <img src="${savedUrl}" alt="Foto Webcam" class="rounded border border-2 border-success" style="object-fit: cover;" />
                </div>
                <span class="badge badge-light-success fs-9 fw-bolder">Ada Foto</span>
            `;
        }

        const actionContainer = document.getElementById('doc_action_container_skripsi_' + activeBimbinganId);
        if (actionContainer) {
            actionContainer.innerHTML = `
                <button type="button" class="btn btn-sm btn-light-success fw-bolder px-3 py-1.5" onclick="viewDokumentasi('${savedUrl}', 'Foto Dokumentasi Terbaru')">
                    Dokumentasi Terkirim
                </button>
            `;
        }

        closeWebcamModal();
        alert("Dokumentasi foto webcam bimbingan skripsi berhasil disimpan ke database & terkirim!");
    }

    function viewDokumentasi(imgSrc, title) {
        document.getElementById('view_foto_title').innerText = title || "Dokumentasi Foto Bimbingan Skripsi";
        document.getElementById('view_foto_img').src = imgSrc;
        const viewModal = new bootstrap.Modal(document.getElementById('modal_view_dokumentasi'));
        viewModal.show();
    }
</script>
@endpush
