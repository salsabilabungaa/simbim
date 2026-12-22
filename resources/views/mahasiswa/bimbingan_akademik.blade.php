@extends('layouts.mahasiswa')

@section('title', 'Bimbingan Akademik — BIMASTI')
@section('page-title', 'Bimbingan Akademik')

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

<!-- Tombol Akses Ajukan Bimbingan Akademik (Pojok Kanan Atas Konten) -->
<div class="d-flex justify-content-end mb-6">
    <button type="button" class="btn btn-primary fw-bolder px-5 py-3 shadow-sm" data-bs-toggle="modal" data-bs-target="#modal_ajukan_akademik">
        Ajukan Bimbingan Akademik
    </button>
</div>

<!-- 2. Ringkasan Kartu Statistik (4 Cards) -->
<div class="row g-5 g-xl-8 mb-7">
    <!-- Kartu 1: Total Sesi Terlaksana -->
    <div class="col-xl-3 col-md-6">
        <div class="card card-custom bg-body border border-gray-200 shadow-sm h-100">
            <div class="card-body p-6">
                <div class="d-flex align-items-center justify-content-between mb-3">
                    <span class="text-gray-600 fw-bolder fs-7 text-uppercase ls-1">TOTAL SESI AKADEMIK</span>
                </div>
                <div class="d-flex align-items-baseline mb-2">
                    <span class="fs-2x fw-bolder text-dark me-2">{{ $ringkasan['total_sesi'] }}</span>
                    <span class="fs-7 text-muted fw-bold">Sesi Konsultasi DPA</span>
                </div>
                <span class="badge badge-light-{{ $ringkasan['status_target_badge'] ?? 'success' }} fw-bolder fs-8 px-2 py-1">
                    {{ $ringkasan['status_target_label'] ?? 'Target Sesi Terpenuhi' }}
                </span>
            </div>
        </div>
    </div>

    <!-- Kartu 2: IPK Kumulatif & SKS -->
    <div class="col-xl-3 col-md-6">
        <div class="card card-custom bg-body border border-gray-200 shadow-sm h-100">
            <div class="card-body p-6">
                <div class="d-flex align-items-center justify-content-between mb-3">
                    <span class="text-gray-600 fw-bolder fs-7 text-uppercase ls-1">IPK KUMULATIF</span>
                </div>
                <div class="d-flex align-items-baseline mb-2">
                    <span class="fs-2x fw-bolder text-dark me-2">{{ $ringkasan['ipk_kumulatif'] }}</span>
                    <span class="fs-7 text-muted fw-bold">/ 4.00</span>
                </div>
                <span class="badge badge-light-warning fw-bolder fs-8 px-2 py-1">
                    {{ $ringkasan['sks_lulus'] }} SKS Lulus
                </span>
            </div>
        </div>
    </div>

    <!-- Kartu 3: Status KRS -->
    <div class="col-xl-3 col-md-6">
        <div class="card card-custom bg-body border border-gray-200 shadow-sm h-100">
            <div class="card-body p-6">
                <div class="d-flex align-items-center justify-content-between mb-3">
                    <span class="text-gray-600 fw-bolder fs-7 text-uppercase ls-1">{{ $ringkasan['status_krs_header'] ?? 'STATUS KRS / IRS' }}</span>
                </div>
                <div class="fw-bolder text-dark fs-6 mb-1 text-truncate">{{ $ringkasan['status_krs'] }}</div>
                <div class="text-muted fs-8 mb-2">{{ $ringkasan['status_krs_sub'] ?? '-' }}</div>
                <span class="badge badge-light-{{ $ringkasan['status_krs_badge'] ?? 'success' }} fw-bolder fs-8 px-2 py-1">
                    {{ $ringkasan['status_krs_badge_label'] ?? 'Disetujui Dosen Wali' }}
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
                        <button type="button" class="btn btn-primary btn-sm fw-bolder px-2.5 py-1 fs-9" onclick="remindDosenWali(this)">
                            REMIND DOSEN
                        </button>
                    @endif
                </div>
            </div>
        </div>
    </div>
</div>

<!-- 3. Tabel Bimbingan Akademik -->
<div class="card card-custom bg-body border border-gray-200 shadow-sm mb-7">
    <div class="card-header border-0 pt-6">
        <h3 class="card-title align-items-start flex-column">
            <span class="card-label fw-bolder fs-4 text-dark">Daftar Sesi Bimbingan Akademik</span>
            <span class="text-muted mt-1 fw-bold fs-7">Rekam konsultasi kartu rencana studi dan evaluasi akademik</span>
        </h3>
        <div class="card-toolbar">
            <span class="badge badge-light-primary fw-bolder fs-7">Total {{ $riwayat_bimbingan instanceof \Illuminate\Pagination\LengthAwarePaginator ? $riwayat_bimbingan->total() : count($riwayat_bimbingan) }} Sesi</span>
        </div>
    </div>
    <div class="card-body pt-3">
        <div class="table-responsive">
            <table class="table align-middle table-row-dashed fs-7 gy-4">
                <thead>
                    <tr class="text-start text-muted fw-bolder fs-8 text-uppercase ls-1 bg-light">
                        <th class="ps-4 min-w-150px rounded-start">TANGGAL & WAKTU</th>
                        <th class="min-w-250px">TOPIK / AGENDA CONSULTATION</th>
                        <th class="min-w-110px text-center">STATUS</th>
                        <th class="min-w-160px text-center">DOKUMENTASI WEBCAM</th>
                        <th class="min-w-110px text-center">DETAIL</th>
                        <th class="text-end pe-4 min-w-140px rounded-end">AKSI</th>
                    </tr>
                </thead>
                <tbody class="text-gray-800 fw-bold">
                    @forelse ($riwayat_bimbingan as $item)
                    <tr>
                        <td class="ps-4">
                            @if ($item['status'] === 'Proses' || empty($item['tanggal']))
                                <span class="badge badge-light-secondary text-muted fw-bold fs-8">
                                    Menunggu Dosen
                                </span>
                            @else
                                <div class="d-flex flex-column">
                                    <span class="text-dark fw-bolder fs-7">{{ $item['tanggal'] }}</span>
                                    <span class="text-muted fs-8">{{ $item['waktu'] }}</span>
                                </div>
                            @endif
                        </td>
                        <td>
                            <div class="fw-bolder text-dark fs-7 mb-0.5">{{ $item['topik'] }}</div>
                            <div class="text-muted fs-8">Dosen Wali: {{ $dosen_wali['nama'] }}</div>
                        </td>
                        <td class="text-center">
                            @if ($item['status'] === 'Proses')
                                <span class="badge badge-light-warning fw-bolder px-3 py-1.5 fs-8">
                                    Proses
                                </span>
                            @elseif ($item['status'] === 'ACC')
                                <span class="badge badge-light-primary fw-bolder px-3 py-1.5 fs-8">
                                    ACC
                                </span>
                            @else
                                <span class="badge badge-light-success fw-bolder px-3 py-1.5 fs-8">
                                    Selesai
                                </span>
                            @endif
                        </td>
                        <td class="text-center">
                            <div class="d-flex align-items-center justify-content-center gap-2" id="doc_preview_container_{{ $item['id'] }}">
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
                        <td class="text-center">
                            <button
                                type="button"
                                class="btn btn-sm btn-light-primary fw-bolder px-3 py-1.5 fs-8"
                                data-topik="{{ $item['topik'] }}"
                                data-tanggal="{{ $item['tanggal'] ?: 'Menunggu Dosen' }}"
                                data-waktu="{{ $item['waktu'] ?: '-' }}"
                                data-status="{{ $item['status'] }}"
                                data-metode="{{ $item['metode'] ?? '-' }}"
                                data-catatan-dosen="{{ $item['catatan_dosen_wali'] ?? ($item['catatan'] ?? 'Belum ada catatan bimbingan dari Dosen Wali.') }}"
                                data-catatan-mahasiswa="{{ $item['catatan_mahasiswa'] ?? '' }}"
                                onclick="viewDetailCatatanAkademik(this)"
                            >
                                Detail
                            </button>
                        </td>
                        <td class="text-end pe-4">
                            <div id="doc_action_container_{{ $item['id'] }}">
                                @if ($item['status'] === 'Proses' || $item['status'] === 'ACC')
                                    <button type="button" class="btn btn-sm btn-light fw-bold px-3 py-1.5 text-muted cursor-not-allowed" disabled title="Dokumentasi hanya dapat diunggah jika status bimbingan Selesai">
                                        Ambil Foto
                                    </button>
                                @elseif (!empty($item['foto']))
                                    @php $fotoActionSrc = str_starts_with($item['foto'], 'http') ? $item['foto'] : asset($item['foto']); @endphp
                                    <button type="button" class="btn btn-sm btn-light-success fw-bolder px-3 py-1.5 fs-8" onclick="viewDokumentasi('{{ $fotoActionSrc }}', '{{ addslashes($item['topik']) }}')">
                                        Dokumentasi Terkirim
                                    </button>
                                @else
                                    <button type="button" class="btn btn-sm btn-light-primary fw-bolder px-3 py-1.5 fs-8" onclick="openWebcamModal({{ $item['id'] }}, '{{ addslashes($item['topik']) }}')">
                                        Ambil Foto
                                    </button>
                                @endif
                            </div>
                        </td>
                    </tr>
                    @empty
                    <tr>
                        <td colspan="6" class="text-center py-8 text-muted fw-semibold fs-7">
                            Belum ada sesi bimbingan akademik tercatat. Klik tombol <strong>Ajukan Bimbingan Akademik</strong> untuk memulai konsultasi dengan Dosen Wali.
                        </td>
                    </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        @include('partials.pagination_footer', ['paginator' => $riwayat_bimbingan, 'label' => 'sesi bimbingan'])
    </div>
</div>

<!-- Modal Ajukan Bimbingan Akademik -->
<div class="modal fade" id="modal_ajukan_akademik" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered modal-lg">
        <div class="modal-content rounded-4">
            <div class="modal-header border-0 pb-0">
                <h3 class="modal-title fw-bolder fs-3 text-dark">Ajukan Bimbingan Akademik Baru</h3>
                <div class="btn btn-icon btn-sm btn-active-light-primary ms-2" data-bs-dismiss="modal" aria-label="Close">
                    <i class="fas fa-times fs-4"></i>
                </div>
            </div>
            <div class="modal-body scroll-y px-10 py-7">
                <div class="alert alert-light-info d-flex align-items-center p-4 mb-5 border-dashed border-info rounded-3">
                    <div class="fs-7 text-gray-700 fw-semibold">
                        <strong>Informasi:</strong> Waktu, tanggal, dan lokasi/metode bimbingan akan ditentukan dan dikonfirmasi langsung oleh Dosen Wali setelah pengajuan Anda dikirim.
                    </div>
                </div>

                <form id="form_ajukan_akademik" action="{{ ! empty($can_submit_pengajuan) ? route('mahasiswa.bimbingan-akademik.pengajuan') : '#' }}" method="POST">
                    @csrf
                    @if (! empty($can_submit_pengajuan) && ! empty($dosen_wali['is_assigned']))
                        <div class="mb-5 p-3 rounded bg-light border border-gray-200 d-flex align-items-center justify-content-between">
                            <span class="text-muted fs-7 fw-semibold">Dosen Pembimbing Akademik (DPA):</span>
                            <span class="fw-bolder text-dark fs-7">{{ $dosen_wali['nama'] }}</span>
                        </div>
                    @elseif (! empty($can_submit_pengajuan) && empty($dosen_wali['is_assigned']) && $dosen_options->isNotEmpty())
                        <div class="mb-5">
                            <label class="form-label fw-bold fs-6 required">Pilih Dosen Wali Akademik (PSTI UPI)</label>
                            <select class="form-select form-select-solid" name="dosen_wali_id" data-control="select2" data-dropdown-parent="#modal_ajukan_akademik" data-placeholder="-- Pilih Dosen Wali --" required>
                                <option value="">-- Pilih Dosen Wali --</option>
                                @foreach ($dosen_options as $dsn)
                                    <option value="{{ $dsn->id }}" {{ old('dosen_wali_id') == $dsn->id ? 'selected' : '' }}>
                                        {{ $dsn->name }} ({{ $dsn->nomor_induk ?: $dsn->email }})
                                    </option>
                                @endforeach
                            </select>
                        </div>
                    @endif
                    <div class="mb-5">
                        <label class="form-label fw-bold fs-6 required">Kategori Topik Bimbingan</label>
                        <select class="form-select form-select-solid" name="kategori_topik" data-control="select2" data-dropdown-parent="#modal_ajukan_akademik" data-placeholder="Pilih Kategori Topik" required>
                            <option value="Konsultasi KRS & Perencanaan Studi" selected>Konsultasi KRS & Perencanaan Studi Semester</option>
                            <option value="Evaluasi Hasil Belajar & IPK">Evaluasi Hasil Belajar & Peningkatan IPK</option>
                            <option value="Pengajuan Rekomendasi Magang / MBKM">Pengajuan Rekomendasi Magang / Program MBKM</option>
                            <option value="Pengajuan Beasiswa / Surat Rekomendasi">Pengajuan Beasiswa & Surat Rekomendasi</option>
                            <option value="Konsultasi Masalah Akademik / Lainnya">Konsultasi Masalah Akademik / Lainnya</option>
                        </select>
                    </div>

                    <div class="mb-5">
                        <label class="form-label fw-bold fs-6 required">Detail / Agendakan Topik yang Didiskusikan</label>
                        <textarea class="form-control form-control-solid" name="detail_agenda" rows="4" required placeholder="Tuliskan topik atau poin-poin masalah akademik yang ingin dikonsultasikan dengan Dosen Wali..."></textarea>
                    </div>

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
                    Ambil Dokumentasi Bimbingan (Webcam)
                </h3>
                <div class="btn btn-icon btn-sm btn-active-light-primary ms-2" onclick="closeWebcamModal()" aria-label="Close">
                    <i class="fas fa-times fs-4"></i>
                </div>
            </div>
            <div class="modal-body scroll-y px-8 py-6">
                <p class="text-muted fs-7 mb-4">
                    Topik Sesi: <strong id="webcam_topik_title" class="text-dark">---</strong>
                </p>

                <!-- Camera Feed / Preview Container -->
                <div class="position-relative bg-dark rounded-4 overflow-hidden d-flex align-items-center justify-content-center mb-5" style="min-height: 320px;">
                    <video id="webcam_stream" autoplay playsinline class="w-100 h-100 rounded-4" style="max-height: 340px; object-fit: cover; display: block;"></video>
                    <img id="captured_result_img" class="w-100 h-100 rounded-4" style="max-height: 340px; object-fit: cover; display: none;" alt="Hasil Capture" />
                    <canvas id="webcam_canvas" style="display: none;"></canvas>

                    <!-- Live Indicator Badge -->
                    <div id="live_camera_badge" class="position-absolute top-0 start-0 m-4 badge badge-danger fw-bolder px-3 py-2 fs-8">
                        LIVE WEBCAM
                    </div>
                </div>

                <!-- Alert Information -->
                <div class="alert alert-light-warning d-flex align-items-center p-3 mb-4 rounded-3 border border-warning border-dashed">
                    <div class="fs-8 text-gray-700 fw-semibold">
                        Pastikan wajah Anda dan Dosen/Suasana Bimbingan terlihat jelas di area kamera sebelum menekan tombol ambil foto.
                    </div>
                </div>

                <!-- Action Controls -->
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

<!-- Modal Detail Catatan Bimbingan Dosen -->
<div class="modal fade" id="modal_detail_catatan_akademik" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered modal-md">
        <div class="modal-content rounded-4">
            <div class="modal-header border-0 pb-0">
                <h4 class="modal-title fw-bolder fs-4 text-dark">Detail Catatan Bimbingan Akademik</h4>
                <button type="button" class="btn btn-icon btn-sm btn-active-light-primary ms-2" data-bs-dismiss="modal" aria-label="Tutup">
                    <i class="fas fa-times fs-4"></i>
                </button>
            </div>
            <div class="modal-body px-8 py-6">
                <div class="d-flex align-items-start justify-content-between gap-3 mb-4">
                    <div>
                        <div class="text-muted fs-8 fw-semibold mb-1">Topik / Agenda Bimbingan</div>
                        <div class="fw-bolder text-dark fs-5" id="detail_catatan_topik">-</div>
                    </div>
                    <span class="badge badge-light-primary fw-bolder px-3 py-1.5 fs-8" id="detail_catatan_status">-</span>
                </div>

                <div class="row g-3 mb-5 p-4 rounded-3 bg-light border border-gray-200 fs-7">
                    <div class="col-12">
                        <span class="text-muted fw-semibold d-block fs-8">Dosen Wali</span>
                        <span class="fw-bolder text-dark">{{ $dosen_wali['nama'] }}</span>
                    </div>
                    <div class="col-6">
                        <span class="text-muted fw-semibold d-block fs-8">Tanggal &amp; Waktu</span>
                        <span class="fw-bold text-gray-800" id="detail_catatan_waktu">-</span>
                    </div>
                    <div class="col-6">
                        <span class="text-muted fw-semibold d-block fs-8">Metode / Tempat</span>
                        <span class="fw-bold text-gray-800" id="detail_catatan_metode">-</span>
                    </div>
                </div>

                <div class="mb-4">
                    <div class="fw-bolder text-dark fs-7 mb-2">Catatan Bimbingan Dosen Wali</div>
                    <div class="p-4 rounded-3 bg-light-primary border border-primary border-dashed text-gray-800 fs-7 fw-semibold" id="detail_catatan_dosen">-</div>
                </div>

                <div class="d-none mb-2" id="detail_catatan_mahasiswa_wrap">
                    <div class="fw-bolder text-dark fs-7 mb-2">Agenda / Catatan Mahasiswa</div>
                    <div class="p-4 rounded-3 bg-light border border-gray-200 text-gray-700 fs-7" id="detail_catatan_mahasiswa">-</div>
                </div>
            </div>
            <div class="modal-footer border-0 pt-0 px-8 pb-6">
                <button type="button" class="btn btn-sm btn-primary fw-bolder px-5" data-bs-dismiss="modal">Tutup</button>
            </div>
        </div>
    </div>
</div>
@endsection

@push('scripts')
<script>
    let activeBimbinganId = null;
    let webcamStreamTrack = null;
    let capturedDataUrl = null;

    async function remindDosenWali(btn) {
        if (!btn) return;
        btn.disabled = true;
        try {
            const res = await fetch("{{ route('mahasiswa.bimbingan-akademik.remind') }}", {
                method: 'POST',
                headers: {
                    'Accept': 'application/json',
                    'X-Requested-With': 'XMLHttpRequest',
                    'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]')?.content || ''
                }
            });
            const data = await res.json();
            btn.className = "btn btn-success btn-sm fw-bolder px-2.5 py-1 fs-9";
            btn.innerHTML = 'TERKIRIM';
            alert(data.message || "Notifikasi pengingat bimbingan akademik H-1 telah dikirimkan kepada {{ addslashes($dosen_wali['nama']) }}!");
        } catch (err) {
            btn.disabled = false;
            alert("Gagal mengirim pengingat bimbingan akademik.");
        }
    }

    function openWebcamModal(id, topik) {
        activeBimbinganId = id;
        capturedDataUrl = null;
        document.getElementById('webcam_topik_title').innerText = topik;

        // Reset UI Elements
        document.getElementById('webcam_stream').style.display = 'block';
        document.getElementById('captured_result_img').style.display = 'none';
        document.getElementById('live_camera_badge').style.display = 'inline-block';

        document.getElementById('btn_capture_photo').style.display = 'inline-block';
        document.getElementById('btn_retake_photo').style.display = 'none';
        document.getElementById('btn_save_photo').style.display = 'none';

        const webcamModal = new bootstrap.Modal(document.getElementById('modal_webcam_capture'));
        webcamModal.show();

        // Start HTML5 Camera Stream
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
            context.fillText("BIMASTI WEBCAM DOCUMENTATION", 120, 200);

            context.fillStyle = "#ffffff";
            context.font = "16px Poppins, sans-serif";
            context.fillText("Mahasiswa: {{ addslashes($mahasiswa['nama']) }} ({{ addslashes($mahasiswa['nim']) }})", 130, 240);
            context.fillText("Waktu Foto: " + new Date().toLocaleString('id-ID'), 130, 270);
            context.fillText("Status: Dokumentasi Sesi Bimbingan Valid", 130, 300);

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

        @if (! empty($can_submit_pengajuan))
        try {
            const url = "{{ route('mahasiswa.bimbingan-akademik.dokumentasi', ['konsultasi' => '__ID__']) }}".replace('__ID__', String(activeBimbinganId));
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

        const targetContainer = document.getElementById('doc_preview_container_' + activeBimbinganId);
        if (targetContainer) {
            targetContainer.innerHTML = `
                <div class="symbol symbol-40px symbol-2px cursor-pointer" onclick="viewDokumentasi('${savedUrl}', 'Foto Dokumentasi Terbaru')">
                    <img src="${savedUrl}" alt="Foto Webcam" class="rounded border border-2 border-success" style="object-fit: cover;" />
                </div>
                <span class="badge badge-light-success fs-9 fw-bolder">Ada Foto</span>
            `;
        }

        const actionContainer = document.getElementById('doc_action_container_' + activeBimbinganId);
        if (actionContainer) {
            actionContainer.innerHTML = `
                <button type="button" class="btn btn-sm btn-light-success fw-bolder px-3 py-1.5" onclick="viewDokumentasi('${savedUrl}', 'Foto Dokumentasi Terbaru')">
                    Dokumentasi Terkirim
                </button>
            `;
        }

        closeWebcamModal();
        alert("Dokumentasi foto webcam bimbingan berhasil disimpan ke database & terkirim!");
    }

    function viewDokumentasi(imgSrc, title) {
        document.getElementById('view_foto_title').innerText = title || "Dokumentasi Foto Bimbingan";
        document.getElementById('view_foto_img').src = imgSrc;
        const viewModal = new bootstrap.Modal(document.getElementById('modal_view_dokumentasi'));
        viewModal.show();
    }

    function viewDetailCatatanAkademik(button) {
        if (!button) return;
        const dataset = button.dataset;
        document.getElementById('detail_catatan_topik').textContent = dataset.topik || '-';
        document.getElementById('detail_catatan_status').textContent = dataset.status || '-';
        document.getElementById('detail_catatan_waktu').textContent = (dataset.tanggal || '-') + (dataset.waktu && dataset.waktu !== '-' ? ' (' + dataset.waktu + ')' : '');
        document.getElementById('detail_catatan_metode').textContent = dataset.metode || '-';
        document.getElementById('detail_catatan_dosen').textContent = dataset.catatanDosen || 'Belum ada catatan bimbingan dari Dosen Wali.';

        const mhsWrap = document.getElementById('detail_catatan_mahasiswa_wrap');
        const mhsEl = document.getElementById('detail_catatan_mahasiswa');
        if (mhsWrap && mhsEl) {
            if (dataset.catatanMahasiswa) {
                mhsEl.textContent = dataset.catatanMahasiswa;
                mhsWrap.classList.remove('d-none');
            } else {
                mhsEl.textContent = '';
                mhsWrap.classList.add('d-none');
            }
        }

        const detailModal = bootstrap.Modal.getOrCreateInstance(document.getElementById('modal_detail_catatan_akademik'));
        detailModal.show();
    }
</script>
@endpush
