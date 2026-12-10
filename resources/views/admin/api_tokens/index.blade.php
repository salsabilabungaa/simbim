@extends('layouts.admin')

@section('title', 'Integrasi Sistem — Manajemen API Key')

@section('content')
<!-- Header Card -->
<div class="card card-flush mb-6 shadow-sm">
    <div class="card-body py-6">
        <div class="d-flex flex-column flex-md-row align-items-md-center justify-content-between gap-4">
            <div>
                <div class="d-flex align-items-center gap-2 mb-1">
                </div>
                <h2 class="fw-bolder mb-1" style="color: #1B2A4A;">Manajemen API Key</h2>
                <span class="text-muted fs-7">
                    Kelola API Key untuk integrasi sistem dengan aplikasi lain.
                </span>
            </div>
            <div class="flex-shrink-0">
                <button type="button" class="btn btn-primary fw-bolder shadow-sm" data-bs-toggle="modal" data-bs-target="#modalBuatApiKey">
                    Buat API Key
                </button>
            </div>
        </div>
    </div>
</div>

<!-- Sinkronisasi API Akreditasi Eksternal -->
<div class="card card-flush mb-6 shadow-sm">
    <div class="card-body py-5">
        <div class="d-flex flex-column flex-lg-row align-items-lg-center justify-content-between gap-4">
            <div>
                <h3 class="fw-bolder fs-5 mb-1" style="color: #0E2046;">Sinkronisasi API Akreditasi &amp; Bukti Bimbingan</h3>
                <span class="text-muted fs-7">
                    Tarik data riwayat bimbingan (per minggu, per bulan, per tahun) serta dokumen skripsi ber-SK dan pengesahan digital ke sistem akreditasi eksternal.
                </span>
            </div>
            <form method="POST" action="{{ route('admin.api-keys.sync-akreditasi') }}" class="d-flex flex-wrap align-items-center gap-2">
                @csrf
                <select name="periode" class="form-select form-select-sm form-select-solid w-160px fw-bold">
                    <option value="semua">Semua Periode</option>
                    <option value="mingguan">Per Minggu</option>
                    <option value="bulanan">Per Bulan</option>
                    <option value="tahunan">Per Tahun</option>
                </select>
                <button type="submit" class="btn btn-sm btn-primary fw-bolder px-4">
                    Trigger Sinkronisasi API
                </button>
            </form>
        </div>
        @if (session('api_sync_summary'))
            @php $sync = session('api_sync_summary'); @endphp
            <div class="alert alert-light-primary border border-primary border-dashed mt-4 mb-0 p-4 fs-7">
                <strong>Hasil Sinkronisasi ({{ $sync['periode'] }}):</strong>
                {{ $sync['total_riwayat_bimbingan'] }} log bimbingan &bull;
                {{ $sync['total_dokumen_tersedia'] }} file skripsi &bull;
                {{ $sync['total_sk_terbit'] }} SK terbit &bull;
                {{ $sync['total_memenuhi_12_sesi'] }} mahasiswa memenuhi &ge;12 sesi.
                <div class="text-muted fs-8 mt-1">
                    Endpoint: <code>{{ $sync['endpoints']['riwayat_bimbingan_skripsi'] }}</code> &bull;
                    <code>{{ $sync['endpoints']['dokumen_skripsi'] }}</code>
                </div>
            </div>
        @endif
    </div>
</div>

<!-- Daftar API Key -->
<div class="card card-flush shadow-sm mb-6">
    <div class="card-header border-0 pt-6">
        <h3 class="card-title fw-bolder" style="color: #1B2A4A;">
            Daftar API Key
        </h3>
    </div>
    <div class="card-body pt-0">
        @if ($tokens->isEmpty())
            <div class="text-center py-12">
                <div class="mb-3">
                </div>
                <div class="fw-bolder text-gray-700 fs-6 mb-1">Belum Ada API Key</div>
                <div class="text-muted fs-7 mb-5">Klik tombol <strong>Buat API Key Baru</strong> untuk mulai mengintegrasikan sistem</div>
                <button type="button" class="btn btn-sm btn-primary fw-bolder" data-bs-toggle="modal" data-bs-target="#modalBuatApiKey">
                    Buat API Key Baru
                </button>
            </div>
        @else
            <div class="table-responsive">
                <table class="table table-row-bordered table-row-gray-200 align-middle gs-0 gy-4">
                    <thead>
                        <tr class="fw-bolder fs-7 text-uppercase" style="color: #1B2A4A; border-bottom: 2px solid #e1f0ff !important;">
                            <th class="min-w-200px ps-3">Nama Aplikasi</th>
                            <th class="min-w-180px">API Key</th>
                            <th class="min-w-110px">Status</th>
                            <!-- <th class="min-w-150px">Dibuat Oleh</th> -->
                            <th class="min-w-150px">Terakhir Dipakai</th>
                            <th class="min-w-120px">Kedaluwarsa</th>
                            <th class="min-w-80px text-end pe-3">Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($tokens as $token)
                            <tr>
                                <td class="ps-3">
                                    <div class="fw-bolder text-gray-900 fs-6">{{ $token->name }}</div>
                                    <div class="text-muted fs-8">Dibuat {{ $token->created_at?->translatedFormat('d M Y, H:i') }}</div>
                                </td>
                                <td>
                                    <code class="bg-light text-gray-800 px-3 py-1 rounded fs-7">{{ $token->token_prefix }}••••••••</code>
                                </td>
                                <td>
                                    @if ($token->revoked_at !== null || ! $token->is_active)
                                        <span class="badge badge-light-danger fw-bolder px-3 py-2">Dicabut</span>
                                    @elseif ($token->isExpired())
                                        <span class="badge badge-light-warning fw-bolder px-3 py-2">Kedaluwarsa</span>
                                    @else
                                        <span class="badge badge-light-success fw-bolder px-3 py-2">Aktif</span>
                                    @endif
                                </td>
                                <!-- <td class="text-gray-700 fw-semibold fs-7">{{ $token->creator?->name ?? 'Administrator' }}</td> -->
                                <td class="text-gray-700 fs-7">
                                    {{ $token->last_used_at ? $token->last_used_at->translatedFormat('d M Y, H:i') : 'Belum pernah' }}
                                </td>
                                <td class="text-gray-700 fs-7">
                                    {{ $token->expires_at ? $token->expires_at->translatedFormat('d M Y') : 'Tanpa batas' }}
                                </td>
                                <td class="text-end pe-3">
                                    <button
                                        type="button"
                                        class="btn btn-sm btn-icon btn-light btn-active-light-primary"
                                        data-kt-menu-trigger="click"
                                        data-kt-menu-placement="bottom-end"
                                        title="Aksi"
                                    >
                                        <i class="fas fa-ellipsis-v fs-5"></i>
                                    </button>
                                    <div class="menu menu-sub menu-sub-dropdown menu-column menu-rounded menu-gray-600 menu-state-bg-light-primary fw-bold fs-7 w-150px py-3" data-kt-menu="true">
                                        @if ($token->isUsable())
                                            <div class="menu-item px-3">
                                                <form action="{{ route('admin.api-keys.revoke', $token) }}" method="POST" onsubmit="return confirm('Cabut API Key ini? Sistem yang memakai API Key ini akan langsung kehilangan akses.');">
                                                    @csrf
                                                    @method('PATCH')
                                                    <button type="submit" class="menu-link px-3 w-100 border-0 bg-transparent text-start text-warning fw-bolder">
                                                        Cabut
                                                    </button>
                                                </form>
                                            </div>
                                        @endif
                                        <div class="menu-item px-3">
                                            <form action="{{ route('admin.api-keys.destroy', $token) }}" method="POST" onsubmit="return confirm('Hapus permanen API Key ini?');">
                                                @csrf
                                                @method('DELETE')
                                                <button type="submit" class="menu-link px-3 w-100 border-0 bg-transparent text-start text-danger fw-bolder">
                                                    Hapus
                                                </button>
                                            </form>
                                        </div>
                                    </div>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        @endif
    </div>
</div>

<!-- Referensi Endpoint API v1 -->
<div class="card card-flush shadow-sm">
    <div class="card-header border-0 pt-6">
        <div>
            <h3 class="card-title fw-bolder mb-1" style="color: #1B2A4A;">
                Referensi Endpoint API v1
            </h3>
            <span class="text-muted fs-7">
                Sertakan header <code>Accept: application/json</code> dan <code>Authorization: Bearer &lt;API_KEY&gt;</code> di setiap permintaan.
            </span>
        </div>
    </div>
    <div class="card-body pt-2">
        <div class="table-responsive">
            <table class="table table-row-bordered table-row-gray-200 align-middle gs-0 gy-3 mb-0">
                <thead>
                    <tr class="fw-bolder fs-7 text-uppercase" style="color: #1B2A4A; border-bottom: 2px solid #e1f0ff !important;">
                        <th class="min-w-220px ps-3">Jenis Data</th>
                        <th class="min-w-80px">Method</th>
                        <th class="min-w-350px">URL Endpoint</th>
                        <th class="min-w-110px text-end pe-3">Salin</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach ($endpoints as $idx => $endpoint)
                        <tr>
                            <td class="ps-3 fw-bold text-gray-900 fs-7">{{ $endpoint['label'] }}</td>
                            <td>
                                <span class="badge badge-light-primary fw-bolder">{{ $endpoint['method'] }}</span>
                            </td>
                            <td>
                                <input type="hidden" id="endpointUrl{{ $idx }}" value="{{ $endpoint['url'] }}">
                                <code class="fs-7 text-gray-800">{{ $endpoint['url'] }}</code>
                            </td>
                            <td class="text-end pe-3">
                                <button type="button" class="btn btn-sm btn-light-primary fw-bolder" onclick="copyTextValue('endpointUrl{{ $idx }}', this, 'Salin')">
                                    Salin
                                </button>
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    </div>
</div>

<!-- Modal Popup: Buat API Key Baru -->
<div class="modal fade" id="modalBuatApiKey" tabindex="-1" aria-labelledby="modalBuatApiKeyLabel" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content">
            <form action="{{ route('admin.api-keys.store') }}" method="POST">
                @csrf
                <div class="modal-header">
                    <h4 class="modal-title fw-bolder" id="modalBuatApiKeyLabel" style="color: #1B2A4A;">
                        Buat API Key Baru
                    </h4>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Tutup"></button>
                </div>
                <div class="modal-body">
                    @if ($errors->any())
                        <div class="alert alert-danger py-3 mb-5">
                            <ul class="mb-0 ps-4 fs-7">
                                @foreach ($errors->all() as $error)
                                    <li>{{ $error }}</li>
                                @endforeach
                            </ul>
                        </div>
                    @endif

                    <div class="mb-5">
                        <label for="api_key_name" class="form-label required fw-bolder fs-7 text-gray-800">Nama Aplikasi / Sistem Tujuan</label>
                        <input
                            type="text"
                            id="api_key_name"
                            name="name"
                            value="{{ old('name') }}"
                            class="form-control form-control-solid"
                            placeholder="Contoh: Sistem Informasi Kearsipan Prodi"
                            required
                            maxlength="120"
                        >
                    </div>
                    <div class="mb-2">
                        <label for="api_key_expires_at" class="form-label fw-bolder fs-7 text-gray-800">
                            Tanggal Kedaluwarsa <span class="text-muted fw-normal">(Opsional)</span>
                        </label>
                        <input
                            type="date"
                            id="api_key_expires_at"
                            name="expires_at"
                            value="{{ old('expires_at') }}"
                            class="form-control form-control-solid"
                            min="{{ now()->addDay()->toDateString() }}"
                        >
                        <div class="form-text fs-8 mt-2">
                            Jika tidak diisi, API Key tidak memiliki durasi waktu penggunaan.
                        </div>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-light fw-bolder" data-bs-dismiss="modal">Batal</button>
                    <button type="submit" class="btn btn-primary fw-bolder">
                        Generate API Key
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- Modal Popup: Hasil Generate API Key (Tampil Sekali) -->
@if (session('new_api_token'))
    @php
        $newApiKey = session('new_api_token');
    @endphp
    <div class="modal fade" id="modalHasilApiKey" tabindex="-1" data-bs-backdrop="static" data-bs-keyboard="false" aria-labelledby="modalHasilApiKeyLabel" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered">
            <div class="modal-content">
                <div class="modal-header bg-light-success">
                    <h4 class="modal-title fw-bolder text-success" id="modalHasilApiKeyLabel">
                        API Key Berhasil Dibuat
                    </h4>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Tutup"></button>
                </div>
                <div class="modal-body">
                    <div class="mb-4">
                        <div class="text-muted fs-8 text-uppercase fw-bold mb-1">Nama Aplikasi</div>
                        <div class="fw-bolder text-gray-900 fs-5">{{ $newApiKey['name'] }}</div>
                    </div>

                    <div class="mb-4">
                        <label for="generatedApiKeyInput" class="form-label fw-bolder fs-7 text-gray-800">API Key Anda</label>
                        <div class="input-group">
                            <input
                                type="text"
                                id="generatedApiKeyInput"
                                class="form-control form-control-solid fw-bold font-monospace fs-7"
                                value="{{ $newApiKey['token'] }}"
                                readonly
                            >
                            <button type="button" class="btn btn-primary fw-bolder" onclick="copyTextValue('generatedApiKeyInput', this, 'Salin')">
                                Salin
                            </button>
                        </div>
                    </div>

                    <div class="notice d-flex bg-light-warning rounded border-warning border border-dashed p-4">
                        <div class="fs-7 text-gray-800">
                            Segera salin dan simpan API Key ini. Demi keamanan, <strong>API Key hanya ditampilkan satu kali</strong> dan tidak dapat dilihat kembali setelah popup ini ditutup.
                        </div>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-primary fw-bolder w-100" data-bs-dismiss="modal">
                        Selesai
                    </button>
                </div>
            </div>
        </div>
    </div>
@endif
@endsection

@push('scripts')
<script>
    function copyTextValue(inputId, btn, defaultLabel) {
        const el = document.getElementById(inputId);
        if (!el) {
            return;
        }
        navigator.clipboard.writeText(el.value).then(() => {
            if (btn) {
                btn.innerHTML = 'Tersalin!';
                setTimeout(() => {
                    btn.innerHTML = '' + defaultLabel;
                }, 2000);
            }
        });
    }

    document.addEventListener('DOMContentLoaded', function () {
        @if (session('new_api_token'))
            const resultModalEl = document.getElementById('modalHasilApiKey');
            if (resultModalEl && typeof bootstrap !== 'undefined') {
                new bootstrap.Modal(resultModalEl).show();
            }
        @elseif ($errors->any())
            const createModalEl = document.getElementById('modalBuatApiKey');
            if (createModalEl && typeof bootstrap !== 'undefined') {
                new bootstrap.Modal(createModalEl).show();
            }
        @endif
    });
</script>
@endpush
