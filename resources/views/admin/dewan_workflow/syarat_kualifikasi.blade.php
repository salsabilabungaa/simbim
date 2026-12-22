@extends('layouts.admin')

@section('title', 'Syarat Uji Kualifikasi (4 Berkas) — Admin')

@section('content')
<div class="card card-flush shadow-sm mb-6 border-0" style="background: linear-gradient(135deg, #0E2046 0%, #0A1837 55%, #007CA8 100%);">
    <div class="card-body py-6 px-8 text-white d-flex flex-wrap align-items-center justify-content-between gap-4">
        <div>
            <span class="badge badge-light-primary fw-bolder fs-8 mb-2">UPLOAD ADMIN &rarr; UJI KUALIFIKASI DEWAN SKRIPSI</span>
            <h2 class="text-white fw-bolder mb-1">4 Syarat Uji Kualifikasi</h2>
            <p class="text-gray-300 fs-7 mb-0">
                Unggah Sertifikat PTESOL, Sertifikat Kewirausahaan, Sertifikat Kompetensi, serta Pilihan Jalur Tugas Akhir (Artikel/Skripsi). Data otomatis masuk ke Uji Kualifikasi Dewan Skripsi.
            </p>
        </div>
        <button type="button" class="btn btn-sm btn-primary fw-bolder px-4 py-3" data-bs-toggle="modal" data-bs-target="#modal_tambah_kualifikasi">
            Upload Syarat Mahasiswa
        </button>
    </div>
</div>

<!-- 4 KPI -->
<div class="row g-4 mb-6">
    <div class="col-md-3 col-6">
        <div class="card shadow-sm h-100" style="border-left: 4px solid #0E2046;">
            <div class="card-body py-4">
                <span class="text-gray-500 fw-bold fs-8 text-uppercase d-block mb-1">Total Terdaftar</span>
                <div class="fw-bolder fs-2x" style="color: #0E2046;">{{ $stats['total'] }}</div>
            </div>
        </div>
    </div>
    <div class="col-md-3 col-6">
        <div class="card shadow-sm h-100" style="border-left: 4px solid #0284C7;">
            <div class="card-body py-4">
                <span class="text-gray-500 fw-bold fs-8 text-uppercase d-block mb-1">Berkas Siap</span>
                <div class="fw-bolder fs-2x" style="color: #0284C7;">{{ $stats['siap'] }}</div>
            </div>
        </div>
    </div>
    <div class="col-md-3 col-6">
        <div class="card shadow-sm h-100" style="border-left: 4px solid #00A3E0;">
            <div class="card-body py-4">
                <span class="text-gray-500 fw-bold fs-8 text-uppercase d-block mb-1">Ada Catatan</span>
                <div class="text-primary fw-bolder fs-2x">{{ $stats['ada_catatan'] }}</div>
            </div>
        </div>
    </div>
    <div class="col-md-3 col-6">
        <div class="card shadow-sm h-100" style="border-left: 4px solid #7DD3FC;">
            <div class="card-body py-4">
                <span class="text-gray-500 fw-bold fs-8 text-uppercase d-block mb-1">Menunggu Upload</span>
                <div class="fw-bolder fs-2x" style="color: #0369A1;">{{ $stats['menunggu'] }}</div>
            </div>
        </div>
    </div>
</div>

<!-- Search -->
<div class="card shadow-sm mb-6">
    <div class="card-body py-4">
        <form method="GET" action="{{ route('admin.syarat-kualifikasi.index') }}" class="d-flex flex-wrap gap-3 align-items-center">
            <input type="text" name="search" value="{{ $search }}" class="form-control form-control-sm form-control-solid w-300px" placeholder="Cari Nama Mahasiswa, NIM, atau Tema..." />
            <button type="submit" class="btn btn-sm btn-primary fw-bolder">Cari</button>
            @if ($search !== '')
                <a href="{{ route('admin.syarat-kualifikasi.index') }}" class="btn btn-sm btn-light fw-bold">Reset</a>
            @endif
        </form>
    </div>
</div>

<!-- Table -->
<div class="card shadow-sm">
    <div class="card-body pt-4">
        <div class="table-responsive">
            <table class="table table-row-bordered table-row-gray-200 align-middle gs-3 gy-4">
                <thead>
                    <tr class="fw-bolder text-muted fs-8 text-uppercase bg-light">
                        <th>Mahasiswa &amp; Tema</th>
                        <th>4 Syarat Uji Kualifikasi</th>
                        <th>Status Berkas</th>
                        <th>Status Uji Kualifikasi</th>
                        <th class="text-end">Aksi</th>
                    </tr>
                </thead>
                <tbody class="fs-7">
                    @forelse ($skripsis as $item)
                        @php $eval = $item->evaluasiEmpatSyaratKualifikasi(); @endphp
                        <tr>
                            <td style="max-width: 240px;">
                                <div class="fw-bolder text-dark">{{ $item->mahasiswa?->name ?? '-' }}</div>
                                <div class="text-muted fs-8 font-monospace">{{ $item->mahasiswa?->nomor_induk ?? '-' }}</div>
                                <div class="text-primary fw-semibold fs-8 mt-1">{{ $item->bidang_minat ?: $item->judul }}</div>
                            </td>
                            <td>
                                <div class="d-flex flex-column gap-1 fs-8">
                                    <div>
                                        <span class="badge badge-light-{{ $eval['ptesol'] ? 'success' : 'warning' }} fs-9 me-1">1. PTESOL</span>
                                        {{ $item->kualifikasi_ptesol_file ? basename($item->kualifikasi_ptesol_file) : ($item->skor_ptesol ? 'Skor '.$item->skor_ptesol : 'Belum diunggah') }}
                                    </div>
                                    <div>
                                        <span class="badge badge-light-{{ $eval['kewirausahaan'] ? 'success' : 'warning' }} fs-9 me-1">2. Kewirausahaan</span>
                                        {{ $item->sertifikat_kewirausahaan ?: ($item->kualifikasi_kewirausahaan_file ? basename($item->kualifikasi_kewirausahaan_file) : 'Belum diunggah') }}
                                    </div>
                                    <div>
                                        <span class="badge badge-light-{{ $eval['kompetensi'] ? 'success' : 'warning' }} fs-9 me-1">3. Kompetensi</span>
                                        {{ $item->sertifikat_kompetensi ?: ($item->kualifikasi_kompetensi_file ? basename($item->kualifikasi_kompetensi_file) : 'Belum diunggah') }}
                                    </div>
                                    <div>
                                        <span class="badge badge-light-{{ $eval['jalur'] ? 'success' : 'warning' }} fs-9 me-1">4. Jalur TA</span>
                                        <strong>{{ ucfirst($item->jalur_tugas_akhir ?: ($item->jalur_kelulusan ?: 'Belum dipilih')) }}</strong>
                                    </div>
                                </div>
                            </td>
                            <td>
                                <span class="badge badge-light-{{ $item->status_berkas_kualifikasi === 'Siap' ? 'success' : 'warning' }} fw-bolder fs-8">
                                    {{ $item->status_berkas_kualifikasi }}
                                </span>
                                @if ($item->catatan_berkas_kualifikasi)
                                    <div class="text-muted fs-9 mt-1">{{ $item->catatan_berkas_kualifikasi }}</div>
                                @endif
                            </td>
                            <td>
                                <span class="badge badge-light-primary fw-bolder fs-8">{{ $item->status_kualifikasi }}</span>
                            </td>
                            <td class="text-end">
                                <button type="button" class="btn btn-sm btn-primary fw-bolder" data-bs-toggle="modal" data-bs-target="#modal_edit_kual_{{ $item->id }}">
                                    Upload / Ubah
                                </button>

                                <div class="modal fade text-start" id="modal_edit_kual_{{ $item->id }}" tabindex="-1" aria-hidden="true">
                                    <div class="modal-dialog modal-dialog-centered modal-lg">
                                        <div class="modal-content">
                                            <form method="POST" action="{{ route('admin.syarat-kualifikasi.update', $item) }}" enctype="multipart/form-data">
                                                @csrf
                                                <div class="modal-header">
                                                    <h4 class="modal-title fw-bolder">4 Syarat Uji Kualifikasi: {{ $item->mahasiswa?->name }}</h4>
                                                    <button type="button" class="btn btn-icon btn-sm btn-active-light-primary" data-bs-dismiss="modal">
                                                        <i class="fas fa-times fs-4"></i>
                                                    </button>
                                                </div>
                                                <div class="modal-body">
                                                    <div class="row g-4">
                                                        <div class="col-md-6">
                                                            <label class="form-label fw-bold fs-8">Tema / Bidang Minat</label>
                                                            <input type="text" name="bidang_minat" class="form-control form-control-sm form-control-solid" value="{{ $item->bidang_minat }}" />
                                                        </div>
                                                        <div class="col-md-6">
                                                            <label class="form-label fw-bold fs-8 required">Pilihan Jalur Tugas Akhir</label>
                                                            <select name="jalur_tugas_akhir" class="form-select form-select-sm form-select-solid" required>
                                                                <option value="skripsi" {{ ($item->jalur_tugas_akhir ?: $item->jalur_kelulusan) === 'skripsi' ? 'selected' : '' }}>Skripsi</option>
                                                                <option value="artikel" {{ ($item->jalur_tugas_akhir ?: $item->jalur_kelulusan) === 'artikel' ? 'selected' : '' }}>Artikel</option>
                                                            </select>
                                                        </div>
                                                        <div class="col-md-6">
                                                            <label class="form-label fw-bold fs-8">Sertifikat PTESOL (File PDF/JPG/PNG)</label>
                                                            <input type="file" name="ptesol_file" class="form-control form-control-sm form-control-solid" accept=".pdf,.jpg,.jpeg,.png" />
                                                            <input type="text" name="ptesol_label" class="form-control form-control-sm form-control-solid mt-2" placeholder="Atau tulis nama/nomor berkas PTESOL..." value="{{ $item->kualifikasi_ptesol_file }}" />
                                                        </div>
                                                        <div class="col-md-6">
                                                            <label class="form-label fw-bold fs-8">Skor PTESOL (Opsional)</label>
                                                            <input type="number" name="skor_ptesol" class="form-control form-control-sm form-control-solid" value="{{ $item->skor_ptesol }}" min="0" max="677" />
                                                        </div>
                                                        <div class="col-md-6">
                                                            <label class="form-label fw-bold fs-8">Sertifikat Kewirausahaan (File)</label>
                                                            <input type="file" name="kewirausahaan_file" class="form-control form-control-sm form-control-solid" accept=".pdf,.jpg,.jpeg,.png" />
                                                            <input type="text" name="kewirausahaan_label" class="form-control form-control-sm form-control-solid mt-2" placeholder="Atau nama sertifikat..." value="{{ $item->sertifikat_kewirausahaan }}" />
                                                        </div>
                                                        <div class="col-md-6">
                                                            <label class="form-label fw-bold fs-8">Sertifikat Kompetensi (File)</label>
                                                            <input type="file" name="kompetensi_file" class="form-control form-control-sm form-control-solid" accept=".pdf,.jpg,.jpeg,.png" />
                                                            <input type="text" name="kompetensi_label" class="form-control form-control-sm form-control-solid mt-2" placeholder="Atau nama sertifikat (BNSP/MTCNA)..." value="{{ $item->sertifikat_kompetensi }}" />
                                                        </div>
                                                        <div class="col-12">
                                                            <label class="form-label fw-bold fs-8">Catatan Berkas (Kosongkan jika status "Siap")</label>
                                                            <textarea name="catatan_berkas_kualifikasi" rows="2" class="form-control form-control-sm form-control-solid" placeholder="Isi jika ada kekurangan berkas (otomatis berstatus 'Ada Catatan')">{{ $item->catatan_berkas_kualifikasi }}</textarea>
                                                        </div>
                                                    </div>
                                                </div>
                                                <div class="modal-footer">
                                                    <button type="button" class="btn btn-sm btn-light" data-bs-dismiss="modal">Batal</button>
                                                    <button type="submit" class="btn btn-sm btn-primary fw-bolder">Simpan &amp; Teruskan ke Dewan</button>
                                                </div>
                                            </form>
                                        </div>
                                    </div>
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="5" class="text-center text-muted py-10">Belum ada data syarat Uji Kualifikasi.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        <div class="mt-4 d-flex justify-content-end">{{ $skripsis->links() }}</div>
    </div>
</div>

<!-- Modal Tambah Upload Syarat Mahasiswa Baru -->
<div class="modal fade" id="modal_tambah_kualifikasi" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered modal-lg">
        <div class="modal-content">
            <form method="POST" action="{{ route('admin.syarat-kualifikasi.store') }}" enctype="multipart/form-data">
                @csrf
                <div class="modal-header">
                    <h4 class="modal-title fw-bolder">Upload 4 Syarat Uji Kualifikasi Mahasiswa</h4>
                    <button type="button" class="btn btn-icon btn-sm btn-active-light-primary" data-bs-dismiss="modal">
                        <i class="fas fa-times fs-4"></i>
                    </button>
                </div>
                <div class="modal-body">
                    <div class="row g-4">
                        <div class="col-md-6">
                            <label class="form-label fw-bold fs-8 required">Mahasiswa</label>
                            <select name="mahasiswa_id" class="form-select form-select-sm form-select-solid" required>
                                <option value="">-- Pilih Mahasiswa --</option>
                                @foreach ($mahasiswaList as $mhs)
                                    <option value="{{ $mhs->id }}">{{ $mhs->name }} ({{ $mhs->nomor_induk }})</option>
                                @endforeach
                            </select>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label fw-bold fs-8 required">Pilihan Jalur Tugas Akhir</label>
                            <select name="jalur_tugas_akhir" class="form-select form-select-sm form-select-solid" required>
                                <option value="skripsi">Skripsi</option>
                                <option value="artikel">Artikel</option>
                            </select>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label fw-bold fs-8 required">Tema / Fokus Penelitian</label>
                            <input type="text" name="bidang_minat" class="form-control form-control-sm form-control-solid" placeholder="Contoh: Software Engineering & UI/UX" required />
                        </div>
                        <div class="col-md-6">
                            <label class="form-label fw-bold fs-8">Judul Awal (Opsional)</label>
                            <input type="text" name="judul" class="form-control form-control-sm form-control-solid" placeholder="Opsional" />
                        </div>
                        <div class="col-md-6">
                            <label class="form-label fw-bold fs-8">Sertifikat PTESOL (File)</label>
                            <input type="file" name="ptesol_file" class="form-control form-control-sm form-control-solid" accept=".pdf,.jpg,.jpeg,.png" />
                            <input type="text" name="ptesol_label" class="form-control form-control-sm form-control-solid mt-2" placeholder="Atau tulis nama/kode berkas..." />
                        </div>
                        <div class="col-md-6">
                            <label class="form-label fw-bold fs-8">Skor PTESOL (Opsional)</label>
                            <input type="number" name="skor_ptesol" class="form-control form-control-sm form-control-solid" min="0" max="677" placeholder="Contoh: 480" />
                        </div>
                        <div class="col-md-6">
                            <label class="form-label fw-bold fs-8">Sertifikat Kewirausahaan (File)</label>
                            <input type="file" name="kewirausahaan_file" class="form-control form-control-sm form-control-solid" accept=".pdf,.jpg,.jpeg,.png" />
                            <input type="text" name="kewirausahaan_label" class="form-control form-control-sm form-control-solid mt-2" placeholder="Atau nama sertifikat..." />
                        </div>
                        <div class="col-md-6">
                            <label class="form-label fw-bold fs-8">Sertifikat Kompetensi (File)</label>
                            <input type="file" name="kompetensi_file" class="form-control form-control-sm form-control-solid" accept=".pdf,.jpg,.jpeg,.png" />
                            <input type="text" name="kompetensi_label" class="form-control form-control-sm form-control-solid mt-2" placeholder="Atau nama sertifikat..." />
                        </div>
                        <div class="col-12">
                            <label class="form-label fw-bold fs-8">Catatan Berkas (Opsional — isi jika Ada Catatan)</label>
                            <textarea name="catatan_berkas_kualifikasi" rows="2" class="form-control form-control-sm form-control-solid"></textarea>
                        </div>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-sm btn-light" data-bs-dismiss="modal">Batal</button>
                    <button type="submit" class="btn btn-sm btn-primary fw-bolder">Simpan &amp; Kirim ke Dewan</button>
                </div>
            </form>
        </div>
    </div>
</div>
@endsection
