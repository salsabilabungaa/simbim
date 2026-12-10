@extends('layouts.dewan_skripsi')

@section('title', 'Pusat Cetak & Arsip Evidence — Dewan Skripsi')

@section('content')
<div class="card card-flush shadow-sm mb-6 border-0" style="background: linear-gradient(135deg, #0E2046 0%, #0A1837 55%, #007CA8 100%);">
    <div class="card-body py-6 px-8 text-white">
        <span class="badge badge-light-primary fw-bolder fs-8 mb-2">PUSAT CETAK &amp; ARSIP EVIDENCE AKREDITASI</span>
        <h2 class="text-white fw-bolder mb-1">Konfigurasi &amp; Pratinjau Real-Time Logbook dan Laporan Kepatuhan</h2>
        <p class="text-gray-300 fs-7 mb-0">
            Atur parameter laporan di panel kiri (35%) dan tinjau hasil dokumen ber-kop Universitas Pendidikan Indonesia Kampus Purwakarta secara langsung di panel kanan (65%).
        </p>
    </div>
</div>

<!-- Split Screen 35% (col-lg-4) / 65% (col-lg-8) -->
<div class="row g-6 align-items-start">
    <!-- Panel Kiri: Konfigurasi Parameter (35%) -->
    <div class="col-lg-4">
        <div class="card shadow-sm">
            <div class="card-header border-0 pt-5 pb-3">
                <h3 class="card-title fw-bolder text-dark fs-5">Konfigurasi Parameter Cetak</h3>
            </div>
            <div class="card-body pt-2">
                <form method="GET" action="{{ route('dewan-skripsi.pusat-cetak.index') }}" id="form_pusat_cetak_config">
                    <div class="mb-4">
                        <label class="form-label fw-bold fs-8 required">Jenis Laporan</label>
                        <select name="report_type" class="form-select form-select-sm form-select-solid" onchange="this.form.submit()">
                            <option value="logbook_massal" {{ $config['report_type'] === 'logbook_massal' ? 'selected' : '' }}>Logbook Bimbingan Skripsi Massal</option>
                            <option value="logbook_mahasiswa" {{ $config['report_type'] === 'logbook_mahasiswa' ? 'selected' : '' }}>Logbook Per Mahasiswa</option>
                            <option value="kepatuhan_dosen" {{ $config['report_type'] === 'kepatuhan_dosen' ? 'selected' : '' }}>Laporan Kepatuhan Dosen Pembimbing</option>
                        </select>
                    </div>

                    @if ($config['report_type'] === 'logbook_mahasiswa')
                        <div class="mb-4">
                            <label class="form-label fw-bold fs-8">Pilih Mahasiswa</label>
                            <select name="mahasiswa_id" class="form-select form-select-sm form-select-solid" data-control="select2" onchange="this.form.submit()">
                                <option value="">-- Semua / Mahasiswa Pertama --</option>
                                @foreach ($mahasiswaList as $mhs)
                                    <option value="{{ $mhs->id }}" {{ (string) $config['mahasiswa_id'] === (string) $mhs->id ? 'selected' : '' }}>
                                        {{ $mhs->name }} ({{ $mhs->nomor_induk }})
                                    </option>
                                @endforeach
                            </select>
                        </div>
                    @endif

                    <div class="mb-4">
                        <label class="form-label fw-bold fs-8">Tahun Akademik</label>
                        <select name="tahun_akademik" class="form-select form-select-sm form-select-solid" onchange="this.form.submit()">
                            <option value="">Semua Tahun Akademik</option>
                            @foreach ($tahunAkademiks as $ta)
                                <option value="{{ $ta }}" {{ $config['tahun_akademik'] === $ta ? 'selected' : '' }}>{{ $ta }}</option>
                            @endforeach
                        </select>
                    </div>

                    <div class="mb-4">
                        <label class="form-label fw-bold fs-8">Program Studi</label>
                        <select name="program_studi" class="form-select form-select-sm form-select-solid">
                            @foreach ($prodis as $prodiOpt)
                                <option value="{{ $prodiOpt }}" {{ $config['program_studi'] === $prodiOpt ? 'selected' : '' }}>{{ $prodiOpt }}</option>
                            @endforeach
                        </select>
                    </div>

                    <div class="row g-3 mb-4">
                        <div class="col-6">
                            <label class="form-label fw-bold fs-8">Angkatan</label>
                            <select name="angkatan" class="form-select form-select-sm form-select-solid" onchange="this.form.submit()">
                                <option value="">Semua</option>
                                @foreach ($angkatans as $ang)
                                    <option value="{{ $ang }}" {{ $config['angkatan'] === $ang ? 'selected' : '' }}>{{ $ang }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div class="col-6">
                            <label class="form-label fw-bold fs-8">Status Bimbingan</label>
                            <select name="status_bimbingan" class="form-select form-select-sm form-select-solid" onchange="this.form.submit()">
                                <option value="">Semua</option>
                                <option value="memenuhi_12" {{ $config['status_bimbingan'] === 'memenuhi_12' ? 'selected' : '' }}>Min. 12 Sesi</option>
                                <option value="belum_12" {{ $config['status_bimbingan'] === 'belum_12' ? 'selected' : '' }}>&lt; 12 Sesi</option>
                            </select>
                        </div>
                    </div>

                    <div class="mb-5">
                        <label class="form-label fw-bold fs-8">Dosen Pembimbing</label>
                        <select name="dosen_id" class="form-select form-select-sm form-select-solid" data-control="select2" onchange="this.form.submit()">
                            <option value="">Semua Dosen Pembimbing</option>
                            @foreach ($dosens as $dsn)
                                <option value="{{ $dsn->id }}" {{ (string) $config['dosen_id'] === (string) $dsn->id ? 'selected' : '' }}>{{ $dsn->name }}</option>
                            @endforeach
                        </select>
                    </div>

                    <div class="mb-6 pt-4 border-top border-gray-200">
                        <label class="form-label fw-bolder text-dark fs-8 d-block mb-3">Opsi Template Dokumen</label>
                        <div class="d-flex flex-column gap-3">
                            <label class="form-check form-check-custom form-check-solid form-check-sm">
                                <input class="form-check-input" type="checkbox" name="include_cover" value="1" {{ $config['include_cover'] ? 'checked' : '' }} onchange="this.form.submit()" />
                                <span class="form-check-label fs-8 fw-semibold">Sertakan Cover / Halaman Identitas Mahasiswa</span>
                            </label>
                            <label class="form-check form-check-custom form-check-solid form-check-sm">
                                <input class="form-check-input" type="checkbox" name="include_qr" value="1" {{ $config['include_qr'] ? 'checked' : '' }} onchange="this.form.submit()" />
                                <span class="form-check-label fs-8 fw-semibold">Sertakan QR Code Validasi Digital</span>
                            </label>
                            <label class="form-check form-check-custom form-check-solid form-check-sm">
                                <input class="form-check-input" type="checkbox" name="include_photos" value="1" {{ $config['include_photos'] ? 'checked' : '' }} onchange="this.form.submit()" />
                                <span class="form-check-label fs-8 fw-semibold">Lampirkan Foto Dokumentasi Sesi</span>
                            </label>
                        </div>
                    </div>

                    <button type="submit" class="btn btn-sm btn-light-primary fw-bolder w-100 mb-3">
                        Perbarui Pratinjau Dokumen
                    </button>
                </form>

                <div class="d-grid gap-2 pt-3 border-top border-gray-200">
                    <a href="{{ route('dewan-skripsi.pusat-cetak.pdf', array_filter($config, fn ($v) => $v !== '' && $v !== null)) }}" class="btn btn-sm btn-primary fw-bolder">
                        Unduh / Cetak PDF (Arsip Akreditasi)
                    </a>
                    <a href="{{ route('dewan-skripsi.pusat-cetak.excel', array_filter($config, fn ($v) => $v !== '' && $v !== null)) }}" class="btn btn-sm btn-light-primary fw-bolder">
                        Ekspor Excel (.xlsx)
                    </a>
                </div>
            </div>
        </div>
    </div>

    <!-- Panel Kanan: Pratinjau Dokumen Real-Time (65%) -->
    <div class="col-lg-8">
        <div class="card shadow-sm bg-white border border-gray-300">
            <div class="card-header bg-light border-bottom border-gray-200 py-3">
                <span class="fw-bolder fs-7 text-dark">Pratinjau Dokumen Real-Time</span>
                <span class="badge badge-light-primary fw-bold fs-9">
                    {{ count($dataset['students']) }} Mahasiswa &bull; {{ $dataset['tahun_akademik_label'] }}
                </span>
            </div>
            <div class="card-body p-8">
                <!-- Kop Resmi UPI Purwakarta -->
                <div class="text-center border-bottom border-2 border-primary pb-4 mb-6">
                    <div class="fw-bolder fs-6 text-uppercase" style="color: #0E2046;">KEMENTERIAN PENDIDIKAN TINGGI, SAINS, DAN TEKNOLOGI</div>
                    <div class="fw-bolder fs-4 text-uppercase" style="color: #0E2046;">UNIVERSITAS PENDIDIKAN INDONESIA KAMPUS PURWAKARTA</div>
                    <div class="fw-bold fs-7 text-primary">Program Studi {{ $dataset['prodi_label'] }}</div>
                    <div class="text-muted fs-8 mt-1">{{ $dataset['report_title'] }} &bull; {{ $dataset['tahun_akademik_label'] }}</div>
                </div>

                @if ($config['report_type'] === 'kepatuhan_dosen')
                    <h4 class="fw-bolder text-dark fs-6 mb-3">Rekapitulasi Kepatuhan Dosen Pembimbing</h4>
                    <div class="table-responsive mb-6">
                        <table class="table table-bordered table-sm align-middle fs-8">
                            <thead class="bg-light fw-bolder text-dark">
                                <tr>
                                    <th>No</th>
                                    <th>Nama Dosen &amp; NIP</th>
                                    <th>Bidang Kepakaran</th>
                                    <th>Mhs Bimbingan</th>
                                    <th>Total Sesi</th>
                                    <th>Memenuhi &ge;12x</th>
                                    <th>Status</th>
                                </tr>
                            </thead>
                            <tbody>
                                @forelse ($dataset['dosen_rows'] as $dRow)
                                    <tr>
                                        @foreach ($dRow as $cell)
                                            <td>{{ $cell }}</td>
                                        @endforeach
                                    </tr>
                                @empty
                                    <tr><td colspan="7" class="text-center text-muted py-4">Tidak ada data dosen sesuai filter.</td></tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>

                    <!-- Pengesahan -->
                    <div class="d-flex flex-wrap justify-content-between align-items-end pt-4 border-top border-gray-200">
                        <div>
                            @if ($config['include_qr'])
                                <div class="d-flex align-items-center gap-3">
                                    <div class="border border-gray-300 p-1 rounded bg-white">{!! $dataset['qr_global_svg'] !!}</div>
                                    <div class="fs-9 text-muted">
                                        <div class="fw-bolder text-dark">QR Validasi Digital</div>
                                        <div>UPI Kampus Purwakarta</div>
                                    </div>
                                </div>
                            @endif
                        </div>
                        <div class="text-end fs-8">
                            <div>Purwakarta, {{ now()->translatedFormat('d F Y') }}</div>
                            <div class="fw-bolder text-dark mb-6">Ketua Dewan Skripsi PSTI</div>
                            <div class="fw-bolder text-dark border-top border-gray-400 pt-1">Dewan Skripsi / Kaprodi PSTI</div>
                        </div>
                    </div>
                @else
                    @forelse ($dataset['students'] as $idx => $student)
                        <div class="{{ $idx > 0 ? 'mt-8 pt-6 border-top border-2 border-dashed border-gray-300' : '' }}">
                            @if ($config['include_cover'])
                                <div class="p-4 rounded bg-light border border-gray-200 mb-4 fs-8">
                                    <div class="row g-2">
                                        <div class="col-md-6"><strong>Nama / NIM:</strong> {{ $student['nama'] }} ({{ $student['nim'] }})</div>
                                        <div class="col-md-6"><strong>Angkatan:</strong> {{ $student['angkatan'] }} &bull; <strong>Kepatuhan:</strong> {{ $student['total_bimbingan'] }}/12 Sesi</div>
                                        <div class="col-md-6"><strong>Pembimbing 1:</strong> {{ $student['pembimbing_1'] }}</div>
                                        <div class="col-md-6"><strong>Pembimbing 2:</strong> {{ $student['pembimbing_2'] }}</div>
                                        <div class="col-12"><strong>Judul:</strong> {{ $student['judul'] }}</div>
                                    </div>
                                </div>
                            @endif

                            <h5 class="fw-bolder text-dark fs-7 mb-2">{{ $idx + 1 }}. Tabel Riwayat Bimbingan — {{ $student['nama'] }}</h5>
                            <div class="table-responsive mb-4">
                                <table class="table table-bordered table-sm align-middle fs-8">
                                    <thead class="bg-light fw-bolder">
                                        <tr>
                                            <th class="w-40px">No</th>
                                            <th class="w-90px">Tanggal</th>
                                            <th>Topik / Bab</th>
                                            <th>Catatan</th>
                                            <th>Status ACC / Revisi</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        @foreach ($student['logs'] as $log)
                                            <tr>
                                                <td>{{ $log[0] }}</td>
                                                <td>{{ $log[1] }}</td>
                                                <td>{{ $log[2] }}</td>
                                                <td>{{ $log[3] }}</td>
                                                <td><span class="badge badge-light-primary fs-9">{{ $log[4] }}</span></td>
                                            </tr>
                                        @endforeach
                                    </tbody>
                                </table>
                            </div>

                            @if ($config['include_photos'])
                                <div class="p-3 rounded border border-primary bg-light-primary fs-8 mb-4">
                                    <strong>Lampiran Dokumentasi Foto Sesi:</strong>
                                    <div class="mt-1 text-gray-800">{{ implode(' | ', $student['photos']) }}</div>
                                </div>
                            @endif

                            <div class="d-flex flex-wrap justify-content-between align-items-end pt-3">
                                <div>
                                    @if ($config['include_qr'])
                                        <div class="d-flex align-items-center gap-3">
                                            <div class="border border-gray-300 p-1 rounded bg-white">{!! $student['qr_svg'] !!}</div>
                                            <div class="fs-9 text-muted">
                                                <div class="fw-bolder text-dark">QR Validasi Digital</div>
                                                <div>Verifikasi Lembar Pengesahan</div>
                                            </div>
                                        </div>
                                    @endif
                                </div>
                                <div class="text-end fs-8">
                                    <div>Purwakarta, {{ now()->translatedFormat('d F Y') }}</div>
                                    <div class="fw-bolder text-dark mb-6">Lembar Pengesahan Dewan Skripsi</div>
                                    <div class="fw-bolder text-dark border-top border-gray-400 pt-1">{{ $student['pembimbing_1'] }}</div>
                                </div>
                            </div>
                        </div>
                    @empty
                        <div class="text-center text-muted py-10 fs-7">
                            Tidak ada mahasiswa yang memenuhi filter saat ini. Silakan ubah parameter konfigurasi di sebelah kiri.
                        </div>
                    @endforelse
                @endif
            </div>
        </div>
    </div>
</div>
@endsection
