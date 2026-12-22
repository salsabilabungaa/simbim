@extends('layouts.admin')

@section('title', 'Pusat Cetak & Arsip Evidence — Admin')

@section('content')
<div class="card card-flush shadow-sm mb-6 border-0" style="background: linear-gradient(135deg, #0E2046 0%, #0A1837 55%, #007CA8 100%);">
    <div class="card-body py-6 px-8 text-white">
        <span class="badge badge-light-primary fw-bolder fs-8 mb-2">PUSAT CETAK &amp; ARSIP EVIDENCE AKREDITASI</span>
        <h2 class="text-white fw-bolder mb-1">Ekspor Logbook Bimbingan &amp; Laporan Kepatuhan</h2>
        <p class="text-gray-300 fs-7 mb-0">
            Atur parameter laporan di bawah ini lalu langsung unduh arsip resmi dalam format PDF (ber-kop UPI Kampus Purwakarta &amp; kolom tanda tangan Dosen Pembimbing) atau Excel (.xlsx).
        </p>
    </div>
</div>

<!-- Form Konfigurasi Penuh (Tanpa Pratinjau) -->
<div class="row justify-content-center">
    <div class="col-lg-9">
        <div class="card shadow-sm">
            <div class="card-header border-0 pt-6 pb-2">
                <h3 class="card-title fw-bolder text-dark fs-4">Parameter Ekspor &amp; Arsip Evidence</h3>
            </div>
            <div class="card-body pt-3 pb-8">
                <form method="GET" action="{{ route('admin.pusat-cetak.pdf') }}" id="form_admin_pusat_cetak">
                    <div class="row g-4 mb-5">
                        <div class="col-md-6">
                            <label class="form-label fw-bold fs-7 required">Jenis Laporan</label>
                            <select name="report_type" id="admin_report_type" class="form-select form-select-solid">
                                <option value="logbook_massal" {{ $config['report_type'] === 'logbook_massal' ? 'selected' : '' }}>Logbook Bimbingan Skripsi Massal</option>
                                <option value="logbook_mahasiswa" {{ $config['report_type'] === 'logbook_mahasiswa' ? 'selected' : '' }}>Logbook Per Mahasiswa</option>
                                <option value="kepatuhan_dosen" {{ $config['report_type'] === 'kepatuhan_dosen' ? 'selected' : '' }}>Laporan Kepatuhan Dosen Pembimbing</option>
                            </select>
                        </div>
                        <div class="col-md-6" id="wrap_mahasiswa_id" style="{{ $config['report_type'] === 'logbook_mahasiswa' ? '' : 'display:none;' }}">
                            <label class="form-label fw-bold fs-7">Pilih Mahasiswa</label>
                            <select name="mahasiswa_id" class="form-select form-select-solid">
                                <option value="">-- Semua Mahasiswa --</option>
                                @foreach ($mahasiswaList as $mhs)
                                    <option value="{{ $mhs->id }}" {{ (string) $config['mahasiswa_id'] === (string) $mhs->id ? 'selected' : '' }}>
                                        {{ $mhs->name }} ({{ $mhs->nomor_induk }})
                                    </option>
                                @endforeach
                            </select>
                        </div>
                        <div class="col-md-4">
                            <label class="form-label fw-bold fs-7">Tahun Akademik</label>
                            <select name="tahun_akademik" class="form-select form-select-solid">
                                <option value="">Semua Tahun Akademik</option>
                                @foreach ($tahunAkademiks as $ta)
                                    <option value="{{ $ta }}" {{ $config['tahun_akademik'] === $ta ? 'selected' : '' }}>{{ $ta }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div class="col-md-4">
                            <label class="form-label fw-bold fs-7">Angkatan</label>
                            <select name="angkatan" class="form-select form-select-solid">
                                <option value="">Semua Angkatan</option>
                                @foreach ($angkatans as $ang)
                                    <option value="{{ $ang }}" {{ $config['angkatan'] === $ang ? 'selected' : '' }}>{{ $ang }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div class="col-md-4">
                            <label class="form-label fw-bold fs-7">Status Bimbingan</label>
                            <select name="status_bimbingan" class="form-select form-select-solid">
                                <option value="">Semua</option>
                                <option value="memenuhi_12" {{ $config['status_bimbingan'] === 'memenuhi_12' ? 'selected' : '' }}>Memenuhi Min. 12 Sesi</option>
                                <option value="belum_12" {{ $config['status_bimbingan'] === 'belum_12' ? 'selected' : '' }}>Belum 12 Sesi</option>
                            </select>
                        </div>
                        <div class="col-md-12">
                            <label class="form-label fw-bold fs-7">Dosen Pembimbing</label>
                            <select name="dosen_id" class="form-select form-select-solid">
                                <option value="">Semua Dosen Pembimbing</option>
                                @foreach ($dosens as $dsn)
                                    <option value="{{ $dsn->id }}" {{ (string) $config['dosen_id'] === (string) $dsn->id ? 'selected' : '' }}>{{ $dsn->name }}</option>
                                @endforeach
                            </select>
                        </div>
                    </div>

                    <div class="mb-6 pt-4 border-top border-gray-200">
                        <label class="form-label fw-bolder text-dark fs-7 d-block mb-3">Opsi Template Dokumen</label>
                        <div class="d-flex flex-wrap gap-5">
                            <label class="form-check form-check-custom form-check-solid form-check-sm">
                                <input class="form-check-input" type="checkbox" name="include_cover" value="1" {{ $config['include_cover'] ? 'checked' : '' }} />
                                <span class="form-check-label fs-7 fw-semibold">Sertakan Cover / Halaman Identitas Mahasiswa</span>
                            </label>
                            <label class="form-check form-check-custom form-check-solid form-check-sm">
                                <input class="form-check-input" type="checkbox" name="include_photos" value="1" {{ $config['include_photos'] ? 'checked' : '' }} />
                                <span class="form-check-label fs-7 fw-semibold">Lampirkan Foto Dokumentasi Sesi</span>
                            </label>
                        </div>
                    </div>

                    <div class="d-flex flex-wrap gap-3 pt-4 border-top border-gray-200">
                        <button type="submit" formaction="{{ route('admin.pusat-cetak.pdf') }}" class="btn btn-primary fw-bolder px-6">
                            Unduh / Cetak PDF (Arsip Akreditasi)
                        </button>
                        <button type="submit" formaction="{{ route('admin.pusat-cetak.excel') }}" class="btn btn-light-primary fw-bolder px-6">
                            Ekspor Excel (.xlsx)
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
document.getElementById('admin_report_type')?.addEventListener('change', function () {
    const wrap = document.getElementById('wrap_mahasiswa_id');
    if (wrap) {
        wrap.style.display = this.value === 'logbook_mahasiswa' ? '' : 'none';
    }
});
</script>
@endpush
