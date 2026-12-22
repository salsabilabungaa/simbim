@extends('layouts.dosen')

@section('title', 'Mahasiswa Bimbingan — BIMASTI Dosen')
@section('page-title', 'Mahasiswa Bimbingan')

@section('content')
<!-- Header Banner & Action Bar -->
<div class="card mb-7 shadow-sm border-0" style="background: linear-gradient(135deg, #0E2046 0%, #0A1837 55%, #007CA8 100%);">
    <div class="card-body p-6 p-lg-8">
        <div class="d-flex flex-column flex-md-row align-items-md-center justify-content-between gap-4">
            <div>
                <div class="d-flex align-items-center gap-2 mb-2">
                    <span class="badge badge-light-primary fw-bolder px-3 py-2 fs-8">
                        Data Mahasiswa
                    </span>
                    <span class="badge badge-light-success fw-bolder px-3 py-2 fs-8">
                        Semester Genap 2026/2027
                    </span>
                </div>
                <h1 class="text-white fw-bolder fs-2x mb-1">Daftar Mahasiswa Bimbingan</h1>
                <p class="text-gray-400 fs-6 fw-semibold mb-0">
                    Kelola progres bimbingan tugas akhir skripsi serta persetujuan IRS dan pemeriksaan berkas KRS mahasiswa perwalian Anda.
                </p>
            </div>
            <div class="d-flex align-items-center gap-3">
                <button type="button" class="btn btn-sm btn-light-primary fw-bolder px-4 py-3" onclick="exportDataMahasiswa()">
                    Export Rekap Data (Excel)
                </button>
            </div>
        </div>
    </div>
</div>

<!-- 4 Kartu Statistik Ringkasan -->
<div class="row g-5 g-xl-8 mb-7">
    <div class="col-xl-3 col-md-6">
        <div class="card card-custom bg-body border border-gray-200 shadow-sm h-100">
            <div class="card-body p-6 d-flex flex-column justify-content-between">
                <div>
                    <div class="d-flex align-items-center justify-content-between mb-3">
                        <span class="text-gray-600 fw-bolder fs-7 text-uppercase ls-1">TOTAL MAHASISWA</span>
                    </div>
                    <div class="d-flex align-items-baseline mb-2">
                        <span class="fs-2qx fw-bolder text-dark me-2">{{ $statistik['total_mahasiswa'] }}</span>
                        <span class="fs-7 text-muted fw-bold">Mahasiswa Aktif</span>
                    </div>
                </div>
                <span class="badge badge-light-primary fw-bolder fs-8 align-self-start px-2 py-1">
                    Semua Kategori Bimbingan
                </span>
            </div>
        </div>
    </div>

    <div class="col-xl-3 col-md-6">
        <div class="card card-custom bg-body border border-gray-200 shadow-sm h-100">
            <div class="card-body p-6 d-flex flex-column justify-content-between">
                <div>
                    <div class="d-flex align-items-center justify-content-between mb-3">
                        <span class="text-gray-600 fw-bolder fs-7 text-uppercase ls-1">BIMBINGAN SKRIPSI</span>
                    </div>
                    <div class="d-flex align-items-baseline mb-2">
                        <span class="fs-2qx fw-bolder text-dark me-2">{{ $statistik['bimbingan_skripsi'] }}</span>
                        <span class="fs-7 text-muted fw-bold">Mahasiswa TA</span>
                    </div>
                </div>
                <span class="badge badge-light-warning fw-bolder fs-8 align-self-start px-2 py-1">
                    Sedang Menyusun Draf
                </span>
            </div>
        </div>
    </div>

    <div class="col-xl-3 col-md-6">
        <div class="card card-custom bg-body border border-gray-200 shadow-sm h-100">
            <div class="card-body p-6 d-flex flex-column justify-content-between">
                <div>
                    <div class="d-flex align-items-center justify-content-between mb-3">
                        <span class="text-gray-600 fw-bolder fs-7 text-uppercase ls-1">PERWALIAN AKADEMIK</span>
                    </div>
                    <div class="d-flex align-items-baseline mb-2">
                        <span class="fs-2qx fw-bolder text-dark me-2">{{ $statistik['perwalian_akademik'] }}</span>
                        <span class="fs-7 text-muted fw-bold">Anak Wali</span>
                    </div>
                </div>
                <span class="badge badge-light-info fw-bolder fs-8 align-self-start px-2 py-1">
                    Persetujuan IRS &amp; Berkas KRS
                </span>
            </div>
        </div>
    </div>

    <div class="col-xl-3 col-md-6">
        <div class="card card-custom bg-body border border-gray-200 shadow-sm h-100">
            <div class="card-body p-6 d-flex flex-column justify-content-between">
                <div>
                    <div class="d-flex align-items-center justify-content-between mb-3">
                        <span class="text-gray-600 fw-bolder fs-7 text-uppercase ls-1">SIAP SIDANG SKRIPSI</span>
                    </div>
                    <div class="d-flex align-items-baseline mb-2">
                        <span class="fs-2qx fw-bolder text-dark me-2">{{ $statistik['siap_sidang'] }}</span>
                        <span class="fs-7 text-muted fw-bold">ACC Lengkap</span>
                    </div>
                </div>
                <span class="badge badge-light-success fw-bolder fs-8 align-self-start px-2 py-1">
                    Menunggu Jadwal Sidang
                </span>
            </div>
        </div>
    </div>
</div>

<!-- Toolbar Pencarian & Filter Tombol Kategori (Tanpa Dropdown) -->
<div class="card card-custom border border-gray-200 shadow-sm mb-7">
    <div class="card-body p-5">
        <div class="d-flex flex-column flex-md-row align-items-md-center justify-content-between gap-3">
            <div class="w-100 w-md-350px">
                <input type="text" id="search_mahasiswa" class="form-control form-control-solid" placeholder="Cari nama, NIM, judul skripsi, atau status IRS..." />
            </div>
            <div class="btn-group d-inline-flex" role="group" aria-label="Filter Kategori">
                <button type="button" class="btn btn-sm btn-outline-primary active filter-btn" data-filter="all">Semua ({{ count($daftar_mahasiswa) }})</button>
                <button type="button" class="btn btn-sm btn-outline-primary filter-btn" data-filter="skripsi">Skripsi ({{ count($skripsi_rows) }})</button>
                <button type="button" class="btn btn-sm btn-outline-primary filter-btn" data-filter="akademik">Akademik ({{ count($akademik_rows) }})</button>
            </div>
        </div>
    </div>
</div>

<!-- Tabel 1: Bimbingan Skripsi -->
<div class="card card-custom border border-gray-200 shadow-sm mb-7" id="section_bimbingan_skripsi">
    <div class="card-header border-0 pt-6">
        <div class="card-title flex-column align-items-start">
            <h3 class="fw-bolder text-dark fs-4 mb-1">Tabel Bimbingan Skripsi</h3>
            <span class="text-muted fs-7">Daftar mahasiswa tugas akhir yang berada di bawah bimbingan Anda</span>
        </div>
        <div class="card-toolbar">
            <span class="badge badge-light-primary fw-bolder fs-7">{{ count($skripsi_rows) }} Mahasiswa</span>
        </div>
    </div>

    <div class="card-body pt-0">
        <div class="table-responsive">
            <table class="table align-middle table-row-dashed fs-6 gy-5" id="table_mahasiswa_skripsi" data-simbim-paginate="6" data-row-selector="tbody tr.mahasiswa-row" data-pager-id="pager_dosen_skripsi_mhs" data-info-id="info_dosen_skripsi_mhs">
                <thead>
                    <tr class="text-start text-muted fw-bolder fs-7 text-uppercase gs-0 border-bottom border-gray-300">
                        <th class="min-w-220px">Mahasiswa</th>
                        <th class="min-w-140px">Peran Dosen</th>
                        <th class="min-w-250px">Judul Skripsi</th>
                        <th class="min-w-170px">Bab &amp; Progres</th>
                        <th class="min-w-140px">Status Draf</th>
                        <th class="min-w-150px text-end">Aksi</th>
                    </tr>
                </thead>
                <tbody class="text-gray-700 fw-semibold">
                    @forelse ($skripsi_rows as $mhs)
                        <tr class="mahasiswa-row" data-jenis="skripsi" data-search="{{ strtolower($mhs['nama'] . ' ' . $mhs['nim'] . ' ' . $mhs['judul'] . ' ' . $mhs['bab_aktif'] . ' ' . $mhs['status_draf']) }}">
                            <td>
                                <div class="d-flex align-items-center gap-3">
                                    <div class="rounded-circle bg-light-primary text-primary fw-bolder fs-6 d-flex align-items-center justify-content-center overflow-hidden flex-shrink-0" style="width: 44px; height: 44px; min-width: 44px;">
                                        @if (! empty($mhs['avatar_url']))
                                            <img src="{{ $mhs['avatar_url'] }}" alt="{{ $mhs['nama'] }}" class="w-100 h-100 rounded-circle" style="object-fit: cover;" />
                                        @else
                                            {{ strtoupper(substr($mhs['nama'], 0, 2)) }}
                                        @endif
                                    </div>
                                    <div class="d-flex flex-column">
                                        <span class="text-dark fw-bolder text-hover-primary fs-6">{{ $mhs['nama'] }}</span>
                                        <span class="text-muted fs-8">NIM: <span class="fw-bold text-gray-700">{{ $mhs['nim'] }}</span> &bull; Angkatan {{ $mhs['angkatan'] }}</span>
                                    </div>
                                </div>
                            </td>
                            <td>
                                <span class="badge badge-light-primary fw-bolder fs-8 px-3 py-2">{{ $mhs['peran_dosen'] }}</span>
                            </td>
                            <td>
                                <div class="text-dark fw-bold fs-7 mb-1" style="max-width: 320px; line-height: 1.4;">
                                    {{ $mhs['judul'] }}
                                </div>
                                <div class="text-muted fs-8">
                                    Update: {{ $mhs['tanggal_update'] }} &bull; Sesi: <span class="fw-bold text-gray-800">{{ $mhs['jumlah_sesi'] }}x</span>
                                </div>
                            </td>
                            <td>
                                <div class="d-flex flex-column w-100">
                                    <div class="d-flex justify-content-between gap-2 w-100 mb-1">
                                        <span class="text-gray-700 fs-8 fw-bolder">{{ $mhs['bab_aktif'] }}</span>
                                        <span class="text-muted fs-8 fw-bold">{{ $mhs['progres'] }}%</span>
                                    </div>
                                    <div class="progress h-6px w-100 bg-light">
                                        <div class="progress-bar bg-{{ $mhs['badge_status'] }}" role="progressbar" style="width: {{ $mhs['progres'] }}%" aria-valuenow="{{ $mhs['progres'] }}" aria-valuemin="0" aria-valuemax="100"></div>
                                    </div>
                                </div>
                            </td>
                            <td>
                                <span class="badge badge-light-{{ $mhs['badge_status'] }} fw-bolder fs-8 px-3 py-2">
                                    {{ $mhs['status_draf'] }}
                                </span>
                            </td>
                            <td class="text-end">
                                <div class="d-flex justify-content-end gap-1">
                                    <button type="button" class="btn btn-icon btn-light-primary btn-sm" title="Lihat Detail Skripsi" onclick='showDetailMahasiswa(@json($mhs))'>
                                        <i class="fas fa-eye fs-6"></i>
                                    </button>
                                    @if (! empty($mhs['dokumen_id']))
                                        <a href="{{ route('dosen.bimbingan.skripsi.show', $mhs['dokumen_id']) }}" class="btn btn-sm btn-light-success fw-bolder px-3 py-1 fs-8" title="Buka Dokumen & Sesi Diskusi Revisi">
                                            Diskusi &amp; Komen
                                        </a>
                                    @else
                                        <button type="button" class="btn btn-icon btn-light-success btn-sm" title="Review Draf / Beri Catatan" onclick='reviewDrafMahasiswa(@json($mhs))'>
                                            <i class="fas fa-pen-alt fs-6"></i>
                                        </button>
                                    @endif
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="6" class="text-center py-8 text-muted">
                                Belum ada mahasiswa bimbingan skripsi yang terdaftar.
                            </td>
                        </tr>
                    @endforelse
                    @if (count($skripsi_rows) > 0)
                        <tr data-simbim-empty="1" style="display: none;">
                            <td colspan="6" class="text-center py-8 text-muted fw-semibold">
                                Tidak ada mahasiswa skripsi yang cocok dengan pencarian.
                            </td>
                        </tr>
                    @endif
                </tbody>
            </table>
        </div>
        <div class="d-flex justify-content-between align-items-center flex-wrap gap-3 pt-4 border-top border-gray-200 mt-3">
            <span class="text-muted fs-7 fw-semibold" id="info_dosen_skripsi_mhs"></span>
            <div id="pager_dosen_skripsi_mhs"></div>
        </div>
    </div>
</div>

<!-- Tabel 2: Bimbingan Akademik (Perwalian DPA — IRS & KRS) -->
<div class="card card-custom border border-gray-200 shadow-sm mb-7" id="section_bimbingan_akademik">
    <div class="card-header border-0 pt-6">
        <div class="card-title flex-column align-items-start">
            <h3 class="fw-bolder text-dark fs-4 mb-1">Tabel Bimbingan Akademik (Perwalian DPA)</h3>
            <span class="text-muted fs-7">Persetujuan IRS (Irisan Rencana Studi) serta pemeriksaan, peninjauan, dan pengunduhan berkas KRS (Kartu Rencana Studi)</span>
        </div>
        <div class="card-toolbar">
            <span class="badge badge-light-info fw-bolder fs-7">{{ count($akademik_rows) }} Mahasiswa</span>
        </div>
    </div>

    <div class="card-body pt-0">
        <div class="table-responsive">
            <table class="table align-middle table-row-dashed fs-6 gy-5" id="table_mahasiswa_akademik" data-simbim-paginate="6" data-row-selector="tbody tr.mahasiswa-row" data-pager-id="pager_dosen_akademik_mhs" data-info-id="info_dosen_akademik_mhs">
                <thead>
                    <tr class="text-start text-muted fw-bolder fs-7 text-uppercase gs-0 border-bottom border-gray-300">
                        <th class="min-w-220px">Mahasiswa</th>
                        <th class="min-w-140px">Semester &amp; Angkatan</th>
                        <th class="min-w-120px">IPK &amp; SKS</th>
                        <th class="min-w-160px">Status IRS</th>
                        <th class="min-w-180px">Berkas KRS</th>
                        <th class="min-w-140px text-end">Aksi</th>
                    </tr>
                </thead>
                <tbody class="text-gray-700 fw-semibold">
                    @forelse ($akademik_rows as $mhs)
                        <tr class="mahasiswa-row" data-jenis="akademik" data-search="{{ strtolower($mhs['nama'] . ' ' . $mhs['nim'] . ' ' . ($mhs['semester'] ?? '') . ' ' . ($mhs['status_irs'] ?? $mhs['status_draf']) . ' ' . ($mhs['berkas_krs'] ?? $mhs['berkas_draf'] ?? '')) }}">
                            <td>
                                <div class="d-flex align-items-center gap-3">
                                    <div class="rounded-circle bg-light-info text-info fw-bolder fs-6 d-flex align-items-center justify-content-center overflow-hidden flex-shrink-0" style="width: 44px; height: 44px; min-width: 44px;">
                                        @if (! empty($mhs['avatar_url']))
                                            <img src="{{ $mhs['avatar_url'] }}" alt="{{ $mhs['nama'] }}" class="w-100 h-100 rounded-circle" style="object-fit: cover;" />
                                        @else
                                            {{ strtoupper(substr($mhs['nama'], 0, 2)) }}
                                        @endif
                                    </div>
                                    <div class="d-flex flex-column">
                                        <span class="text-dark fw-bolder text-hover-primary fs-6">{{ $mhs['nama'] }}</span>
                                        <span class="text-muted fs-8">NIM: <span class="fw-bold text-gray-700">{{ $mhs['nim'] }}</span></span>
                                    </div>
                                </div>
                            </td>
                            <td>
                                <div class="fw-bolder text-dark fs-7">{{ $mhs['semester'] ?? '-' }}</div>
                                <div class="text-muted fs-8">Angkatan {{ $mhs['angkatan'] }}</div>
                            </td>
                            <td>
                                <span class="badge badge-light-primary fw-bolder fs-8 px-2.5 py-1 mb-1">IPK: {{ $mhs['ipk'] ?? '-' }}</span>
                                <div class="text-muted fs-8 fw-bold">{{ $mhs['sks_lulus'] ?? 0 }} SKS &bull; {{ $mhs['jumlah_sesi'] }}x sesi</div>
                            </td>
                            <td>
                                <span class="badge badge-light-{{ $mhs['badge_status'] }} fw-bolder fs-8 px-3 py-2">
                                    {{ $mhs['status_irs'] ?? $mhs['status_draf'] }}
                                </span>
                                <div class="text-muted fs-9 mt-1">Irisan Rencana Studi</div>
                            </td>
                            <td>
                                <div class="text-gray-800 fw-bold fs-8 text-truncate mb-1" style="max-width: 210px;" title="{{ $mhs['berkas_krs'] ?? $mhs['berkas_draf'] }}">
                                    {{ $mhs['berkas_krs'] ?? $mhs['berkas_draf'] }}
                                </div>
                                <button type="button" class="btn btn-sm btn-light-primary py-1 px-2.5 fs-8 fw-bold" onclick='lihatKrsMahasiswa(@json($mhs))'>
                                    Periksa / Unduh KRS
                                </button>
                            </td>
                            <td class="text-end">
                                <div class="d-flex justify-content-end gap-1">
                                    <button type="button" class="btn btn-icon btn-light-primary btn-sm" title="Lihat Detail Akademik" onclick='showDetailMahasiswa(@json($mhs))'>
                                        <i class="fas fa-eye fs-6"></i>
                                    </button>
                                    <button type="button" class="btn btn-sm btn-light-primary fw-bolder px-3 py-1 fs-8" title="Tinjau / Setujui IRS" onclick='reviewDrafMahasiswa(@json($mhs))'>
                                        Review IRS
                                    </button>
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="6" class="text-center py-8 text-muted">
                                Belum ada mahasiswa perwalian akademik yang terdaftar.
                            </td>
                        </tr>
                    @endforelse
                    @if (count($akademik_rows) > 0)
                        <tr data-simbim-empty="1" style="display: none;">
                            <td colspan="6" class="text-center py-8 text-muted fw-semibold">
                                Tidak ada mahasiswa perwalian akademik yang cocok dengan pencarian.
                            </td>
                        </tr>
                    @endif
                </tbody>
            </table>
        </div>
        <div class="d-flex justify-content-between align-items-center flex-wrap gap-3 pt-4 border-top border-gray-200 mt-3">
            <span class="text-muted fs-7 fw-semibold" id="info_dosen_akademik_mhs"></span>
            <div id="pager_dosen_akademik_mhs"></div>
        </div>
    </div>
</div>

<!-- Modal Detail Mahasiswa Bimbingan -->
<div class="modal fade" id="modal_detail_mahasiswa" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered mw-650px">
        <div class="modal-content rounded">
            <div class="modal-header border-0 pb-0 justify-content-between">
                <h3 class="fw-bolder text-dark mb-0" id="detail_modal_heading">Detail Mahasiswa Bimbingan</h3>
                <div class="btn btn-sm btn-icon btn-active-color-primary" data-bs-dismiss="modal">
                    <i class="fas fa-times fs-4"></i>
                </div>
            </div>
            <div class="modal-body scroll-y px-8 px-lg-10 pt-5 pb-10">
                <!-- Header Identitas: Foto Profil Bulat Rapi Sejajar dengan Nama & NIM -->
                <div class="d-flex align-items-center gap-4 p-4 rounded bg-light-primary bg-opacity-50 mb-5">
                    <div id="detail_avatar_wrap" class="rounded-circle bg-white text-primary fw-bolder fs-2 d-flex align-items-center justify-content-center overflow-hidden flex-shrink-0 shadow-sm" style="width: 64px; height: 64px; min-width: 64px; border: 2px solid #ffffff;">
                        <img id="detail_avatar_img" src="" alt="Foto Profil" class="w-100 h-100 rounded-circle d-none" style="object-fit: cover;" />
                        <span id="detail_avatar_initials">AP</span>
                    </div>
                    <div class="d-flex flex-column justify-content-center min-w-0">
                        <h2 class="fw-bolder mb-1 text-dark fs-4 text-truncate" id="detail_nama">Nama Mahasiswa</h2>
                        <div class="text-muted fw-semibold fs-7" id="detail_nim">NIM: 2108107010001</div>
                    </div>
                </div>

                <div class="rounded border border-gray-200 p-5 mb-5 bg-light-secondary">
                    <div class="row g-3">
                        <div class="col-sm-6">
                            <span class="text-muted fs-8 d-block text-uppercase fw-bolder">Program Studi</span>
                            <span class="fw-bolder text-gray-800 fs-7" id="detail_prodi">-</span>
                        </div>
                        <div class="col-sm-6">
                            <span class="text-muted fs-8 d-block text-uppercase fw-bolder">Jenis Bimbingan</span>
                            <span class="badge badge-light-primary fw-bolder fs-8" id="detail_jenis">-</span>
                        </div>
                        <div class="col-12">
                            <span class="text-muted fs-8 d-block text-uppercase fw-bolder" id="detail_judul_label">Judul / Topik Bimbingan</span>
                            <span class="fw-bold text-gray-900 fs-7" id="detail_judul">-</span>
                        </div>
                        <div class="col-sm-6">
                            <span class="text-muted fs-8 d-block text-uppercase fw-bolder" id="detail_bab_label">Bab Aktif</span>
                            <span class="fw-bolder text-primary fs-7" id="detail_bab">-</span>
                        </div>
                        <div class="col-sm-6">
                            <span class="text-muted fs-8 d-block text-uppercase fw-bolder" id="detail_status_label">Status Draf</span>
                            <span class="badge badge-light-warning fw-bolder fs-8" id="detail_status">-</span>
                        </div>
                    </div>
                </div>

                <div class="d-flex align-items-center justify-content-between gap-3 p-4 rounded bg-light-primary mb-6">
                    <div class="min-w-0">
                        <div class="fw-bolder text-gray-900 fs-7 text-truncate" id="detail_file">Berkas_Draf_Terbaru.pdf</div>
                        <span class="text-muted fs-8" id="detail_file_subtitle">Dokumen terunggah dari mahasiswa</span>
                    </div>
                    <button type="button" class="btn btn-sm btn-primary fw-bolder flex-shrink-0" id="detail_file_btn" onclick="unduhBerkasDetail()">
                        Unduh
                    </button>
                </div>

                <div class="d-flex justify-content-end gap-3">
                    <button type="button" class="btn btn-light" data-bs-dismiss="modal">Tutup</button>
                    <button type="button" class="btn btn-primary fw-bolder" id="detail_action_btn" onclick="pindahKeReview()">
                        Berikan Catatan Review
                    </button>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Modal Form Review Draf Skripsi / Persetujuan IRS -->
<div class="modal fade" id="modal_review_draf" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered mw-650px">
        <div class="modal-content rounded">
            <div class="modal-header border-0 pb-0">
                <h3 class="fw-bolder text-dark mb-0" id="review_modal_heading">Review Draf &amp; Catatan Bimbingan</h3>
                <div class="btn btn-sm btn-icon btn-active-color-primary" data-bs-dismiss="modal">
                    <i class="fas fa-times fs-4"></i>
                </div>
            </div>
            <div class="modal-body px-8 py-6">
                <div class="alert alert-light-primary d-flex align-items-center p-4 mb-5 rounded">
                    <div>
                        <div class="fw-bolder text-gray-800" id="review_mhs_nama">-</div>
                        <div class="text-muted fs-8" id="review_mhs_sub">-</div>
                    </div>
                </div>

                <form id="form_review_draf" onsubmit="submitReviewDraf(event)">
                    <div class="mb-4">
                        <label class="form-label fw-bolder text-gray-700 fs-7 required">Keputusan Review</label>
                        <select class="form-select form-select-solid" id="review_status_select" required>
                            <option value="Draf Sedang Direview">Draf Sedang Direview</option>
                            <option value="Revisi Diperlukan">Revisi Diperlukan</option>
                            <option value="Bimbingan Terjadwal">Bimbingan Terjadwal</option>
                            <option value="Siap Sidang Skripsi">Disetujui / Siap Sidang (ACC)</option>
                        </select>
                    </div>

                    <div class="mb-4">
                        <label class="form-label fw-bolder text-gray-700 fs-7 required">Catatan Perbaikan / Arahan Pembimbing</label>
                        <textarea class="form-control form-control-solid" id="review_catatan" rows="4" placeholder="Tuliskan catatan detail terkait bab yang direvisi, persetujuan IRS, atau arahan bimbingan..." required></textarea>
                    </div>

                    <div class="mb-5">
                        <label class="form-label fw-bolder text-gray-700 fs-7">Unggah Berkas Koreksi (Opsional)</label>
                        <input type="file" class="form-control form-control-solid" id="review_file" accept=".pdf,.doc,.docx" />
                        <span class="text-muted fs-8 mt-1 d-block">Format PDF, DOC, atau DOCX (Maks. 10MB)</span>
                    </div>

                    <div class="d-flex justify-content-end gap-3 pt-3 border-top">
                        <button type="button" class="btn btn-light" data-bs-dismiss="modal">Batal</button>
                        <button type="submit" class="btn btn-primary fw-bolder">
                            Simpan &amp; Kirim Masukan
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>
</div>
@endsection

@push('scripts')
<script>
    let currentMahasiswaSelected = null;
    let activeKategoriFilter = 'all';

    document.getElementById('search_mahasiswa').addEventListener('input', function() {
        filterTable();
    });

    document.querySelectorAll('.filter-btn').forEach(btn => {
        btn.addEventListener('click', function() {
            document.querySelectorAll('.filter-btn').forEach(b => b.classList.remove('active'));
            this.classList.add('active');
            activeKategoriFilter = this.getAttribute('data-filter') || 'all';
            filterTable();
        });
    });

    function filterTable() {
        const query = document.getElementById('search_mahasiswa').value.toLowerCase().trim();

        const skripsiSection = document.getElementById('section_bimbingan_skripsi');
        const akademikSection = document.getElementById('section_bimbingan_akademik');

        if (skripsiSection) {
            skripsiSection.style.display = (activeKategoriFilter === 'all' || activeKategoriFilter === 'skripsi') ? '' : 'none';
        }
        if (akademikSection) {
            akademikSection.style.display = (activeKategoriFilter === 'all' || activeKategoriFilter === 'akademik') ? '' : 'none';
        }

        ['table_mahasiswa_skripsi', 'table_mahasiswa_akademik'].forEach(tableId => {
            const rows = document.querySelectorAll('#' + tableId + ' tbody tr.mahasiswa-row');
            rows.forEach(row => {
                const rowSearch = row.getAttribute('data-search') || '';
                const matchesQuery = (!query || rowSearch.includes(query));
                row.setAttribute('data-simbim-filtered', matchesQuery ? '1' : '0');
            });
            window.SimbimUI?.refreshPagination(tableId, true);
        });
    }

    function showDetailMahasiswa(mhs) {
        currentMahasiswaSelected = mhs;
        const isAkademik = mhs.jenis_bimbingan === 'akademik';

        document.getElementById('detail_modal_heading').innerText = isAkademik
            ? 'Detail Perwalian Akademik'
            : 'Detail Mahasiswa Skripsi';

        const imgEl = document.getElementById('detail_avatar_img');
        const initialsEl = document.getElementById('detail_avatar_initials');
        if (mhs.avatar_url) {
            imgEl.src = mhs.avatar_url;
            imgEl.classList.remove('d-none');
            initialsEl.classList.add('d-none');
        } else {
            imgEl.src = '';
            imgEl.classList.add('d-none');
            initialsEl.innerText = (mhs.nama || 'M').substring(0, 2).toUpperCase();
            initialsEl.classList.remove('d-none');
        }

        document.getElementById('detail_nama').innerText = mhs.nama;
        document.getElementById('detail_nim').innerText = 'NIM: ' + mhs.nim + ' • Angkatan ' + mhs.angkatan;
        document.getElementById('detail_prodi').innerText = mhs.program_studi;
        document.getElementById('detail_jenis').innerText = mhs.kategori_label;
        document.getElementById('detail_judul_label').innerText = isAkademik ? 'Agenda Perwalian' : 'Judul Skripsi';
        document.getElementById('detail_judul').innerText = mhs.judul;
        document.getElementById('detail_bab_label').innerText = isAkademik ? 'Semester, SKS & IPK' : 'Bab Aktif';
        document.getElementById('detail_bab').innerText = isAkademik
            ? ((mhs.semester || '-') + ' — ' + (mhs.sks_lulus ?? 0) + ' SKS (IPK: ' + (mhs.ipk || '-') + ')')
            : (mhs.bab_aktif + ' (' + mhs.progres + '%)');
        document.getElementById('detail_status_label').innerText = isAkademik ? 'Status IRS' : 'Status Draf';
        document.getElementById('detail_status').innerText = isAkademik ? (mhs.status_irs || mhs.status_draf) : mhs.status_draf;
        document.getElementById('detail_file').innerText = isAkademik
            ? (mhs.berkas_krs || mhs.berkas_draf || 'KRS_Mahasiswa.pdf')
            : (mhs.berkas_draf || 'Dokumen_Bimbingan.pdf');
        document.getElementById('detail_file_subtitle').innerText = isAkademik
            ? 'Berkas KRS (Kartu Rencana Studi) — dapat diperiksa, dilihat, atau diunduh'
            : 'Dokumen draf skripsi terunggah dari mahasiswa';
        document.getElementById('detail_file_btn').innerText = isAkademik ? 'Unduh KRS' : 'Unduh';
        document.getElementById('detail_action_btn').innerText = isAkademik ? 'Review / Setujui IRS' : 'Berikan Catatan Review';

        const modal = new bootstrap.Modal(document.getElementById('modal_detail_mahasiswa'));
        modal.show();
    }

    function lihatKrsMahasiswa(mhs) {
        const berkas = mhs.berkas_krs || mhs.berkas_draf || 'KRS_Mahasiswa.pdf';
        Swal.fire({
            icon: 'info',
            title: 'Berkas KRS Mahasiswa',
            html: 'Berkas Kartu Rencana Studi <b>' + berkas + '</b> milik <b>' + mhs.nama + '</b> (' + mhs.nim + ') siap diperiksa, dilihat, atau diunduh.<br><span class="text-muted fs-8">Status IRS saat ini: ' + (mhs.status_irs || mhs.status_draf) + '</span>',
            confirmButtonText: 'Tutup',
            customClass: { confirmButton: 'btn btn-primary' }
        });
    }

    function unduhBerkasDetail() {
        if (currentMahasiswaSelected?.dokumen_id) {
            window.location.href = '{{ url('/dosen/bimbingan/skripsi') }}/' + currentMahasiswaSelected.dokumen_id + '/download';
            return;
        }
        const label = currentMahasiswaSelected?.jenis_bimbingan === 'akademik' ? 'KRS' : 'draf naskah';
        Swal.fire({
            icon: 'success',
            title: 'Unduh Berkas ' + label.toUpperCase(),
            text: 'Mengunduh berkas ' + (currentMahasiswaSelected?.berkas_krs || currentMahasiswaSelected?.berkas_draf || 'mahasiswa') + '...',
            timer: 1500,
            showConfirmButton: false
        });
    }

    function reviewDrafMahasiswa(mhs) {
        currentMahasiswaSelected = mhs;
        const isAkademik = mhs.jenis_bimbingan === 'akademik';
        const selectEl = document.getElementById('review_status_select');

        document.getElementById('review_modal_heading').innerText = isAkademik
            ? 'Review & Persetujuan IRS Mahasiswa'
            : 'Review Draf & Catatan Bimbingan';
        document.getElementById('review_mhs_nama').innerText = mhs.nama + ' (' + mhs.nim + ')';
        document.getElementById('review_mhs_sub').innerText = mhs.kategori_label + ' • ' + (isAkademik ? (mhs.semester || '-') : mhs.bab_aktif);
        document.getElementById('review_catatan').value = '';

        selectEl.innerHTML = isAkademik
            ? '<option value="IRS Disetujui">Setujui IRS (ACC Irisan Rencana Studi)</option><option value="Perlu Konsultasi IRS">Perlu Konsultasi IRS</option><option value="IRS Baru Diajukan">Kembalikan untuk Revisi IRS</option>'
            : '<option value="Draf Sedang Direview">Draf Sedang Direview</option><option value="Revisi Diperlukan">Revisi Diperlukan</option><option value="Bimbingan Terjadwal">Bimbingan Terjadwal</option><option value="Siap Sidang Skripsi">Disetujui / Siap Sidang (ACC)</option>';

        const modal = new bootstrap.Modal(document.getElementById('modal_review_draf'));
        modal.show();
    }

    function pindahKeReview() {
        bootstrap.Modal.getInstance(document.getElementById('modal_detail_mahasiswa')).hide();
        setTimeout(() => {
            if (currentMahasiswaSelected) {
                if (currentMahasiswaSelected.dokumen_id) {
                    window.location.href = '{{ url('/dosen/bimbingan/skripsi') }}/' + currentMahasiswaSelected.dokumen_id;
                    return;
                }
                reviewDrafMahasiswa(currentMahasiswaSelected);
            }
        }, 300);
    }

    function submitReviewDraf(e) {
        e.preventDefault();
        const status = document.getElementById('review_status_select').value;
        const modal = bootstrap.Modal.getInstance(document.getElementById('modal_review_draf'));
        modal.hide();

        Swal.fire({
            icon: 'success',
            title: 'Masukan Berhasil Dikirim',
            html: 'Catatan bimbingan dan perubahan status menjadi <b>' + status + '</b> telah diteruskan ke mahasiswa.',
            confirmButtonText: 'Selesai',
            customClass: { confirmButton: 'btn btn-primary' }
        });
    }

    function exportDataMahasiswa() {
        const query = document.getElementById('search_mahasiswa').value.trim();
        const params = new URLSearchParams();
        params.set('kategori', activeKategoriFilter || 'all');
        if (query) {
            params.set('search', query);
        }
        window.location.href = '{{ route('dosen.bimbingan.mahasiswa.export') }}?' + params.toString();
    }
</script>
@endpush
