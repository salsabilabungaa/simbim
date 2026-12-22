<?php

use App\Http\Controllers\Admin\AkreditasiController as AdminAkreditasiController;
use App\Http\Controllers\Admin\ApiTokenController as AdminApiTokenController;
use App\Http\Controllers\Admin\BerandaController as AdminBerandaController;
use App\Http\Controllers\Admin\DewanWorkflowAdminController;
use App\Http\Controllers\Admin\MonitoringController as AdminMonitoringController;
use App\Http\Controllers\Admin\UserController as AdminUserController;
use App\Http\Controllers\Auth\LoginController;
use App\Http\Controllers\DewanSkripsi\DewanSkripsiController;
use App\Http\Controllers\DewanSkripsi\WorkflowController as DewanWorkflowController;
use App\Http\Controllers\Dosen\BerandaController as DosenBerandaController;
use App\Http\Controllers\Dosen\MahasiswaBimbinganController;
use App\Http\Controllers\Dosen\PengajuanBimbinganController;
use App\Http\Controllers\Dosen\RiwayatBimbinganController as DosenRiwayatBimbinganController;
use App\Http\Controllers\Dosen\SkripsiRevisiController as DosenSkripsiRevisiController;
use App\Http\Controllers\Gkm\BerandaController as GkmBerandaController;
use App\Http\Controllers\Gkm\KonsultasiController as GkmKonsultasiController;
use App\Http\Controllers\Gkm\LaporanAkreditasiController as GkmLaporanAkreditasiController;
use App\Http\Controllers\HelpReportController;
use App\Http\Controllers\LaporanBimbinganController;
use App\Http\Controllers\Mahasiswa\BerandaController;
use App\Http\Controllers\Mahasiswa\BimbinganAkademikController;
use App\Http\Controllers\Mahasiswa\BimbinganSkripsiController;
use App\Http\Controllers\Mahasiswa\RiwayatBimbinganController;
use App\Http\Controllers\ProfileController;
use App\Http\Controllers\SuperAdmin\BerandaController as SuperAdminBerandaController;
use Illuminate\Support\Facades\Route;

// Root URL: Langsung diarahkan ke login jika belum login, atau ke dashboard role masing-masing jika sudah login
Route::get('/', function () {
    if (! auth()->check()) {
        return redirect()->route('login');
    }

    $role = auth()->user()->role;

    return match ($role) {
        'super_admin' => redirect()->route('super-admin.beranda'),
        'admin' => redirect()->route('admin.beranda'),
        'dosen' => redirect()->route('dosen.beranda'),
        'dewan_skripsi' => redirect()->route('dewan-skripsi.beranda'),
        'gkm' => redirect()->route('gkm.beranda'),
        default => redirect()->route('mahasiswa.beranda'),
    };
});

// Authentication Routes (Hanya untuk tamu / yang belum login)
Route::middleware('guest')->group(function () {
    Route::get('/login', [LoginController::class, 'showLoginForm'])->name('login');
    Route::post('/login', [LoginController::class, 'login']);
});

// Logout Route (Hanya untuk user yang login)
Route::post('/logout', [LoginController::class, 'logout'])->name('logout')->middleware('auth');

// Protected Admin Routes: Wajib login dengan peran admin
Route::middleware(['auth', 'role:admin'])->prefix('admin')->name('admin.')->group(function () {
    // 1. Beranda Admin
    Route::get('/beranda', [AdminBerandaController::class, 'index'])->name('beranda');

    // 2. Manajemen Pengguna (Tambah Akun Manual & CRUD)
    Route::get('/users/import', [AdminUserController::class, 'importForm'])->name('users.import-form');
    Route::post('/users/import', [AdminUserController::class, 'import'])->name('users.import');
    Route::get('/users/template/{format}', [AdminUserController::class, 'downloadTemplate'])->name('users.template');
    Route::resource('users', AdminUserController::class)->except(['show']);

    // 3. Hak Akses Global: Pemantauan Data 4 Role
    Route::prefix('monitoring')->name('monitoring.')->group(function () {
        Route::get('/mahasiswa', [AdminMonitoringController::class, 'mahasiswa'])->name('mahasiswa');
        Route::get('/mahasiswa/akademik', [AdminMonitoringController::class, 'mahasiswaAkademik'])->name('mahasiswa.akademik');
        Route::get('/mahasiswa/skripsi', [AdminMonitoringController::class, 'mahasiswaSkripsi'])->name('mahasiswa.skripsi');
        Route::get('/dosen', [AdminMonitoringController::class, 'dosen'])->name('dosen');
        Route::get('/dewan-skripsi', [AdminMonitoringController::class, 'dewanSkripsi'])->name('dewan-skripsi');
        Route::get('/gkm', [AdminMonitoringController::class, 'gkm'])->name('gkm');
    });

    // 4. Kebutuhan Akreditasi: Riwayat Bimbingan Akademik, Riwayat Bimbingan Skripsi, Dokumen Skripsi
    Route::prefix('akreditasi')->name('akreditasi.')->group(function () {
        Route::get('/akademik', [AdminAkreditasiController::class, 'bimbinganAkademik'])->name('akademik');
        Route::get('/skripsi', [AdminAkreditasiController::class, 'bimbinganSkripsi'])->name('skripsi');
        Route::get('/dokumen-skripsi', [AdminAkreditasiController::class, 'dokumenSkripsi'])->name('dokumen-skripsi');
        Route::get('/dokumen-skripsi/{dokumen}/download', [AdminAkreditasiController::class, 'downloadDokumen'])->name('dokumen-skripsi.download');
        Route::get('/dokumen-skripsi/{dokumen}/preview', [AdminAkreditasiController::class, 'previewDokumen'])->name('dokumen-skripsi.preview');
    });

    // 5. Integrasi API: Manajemen API Key & Sinkronisasi Akreditasi
    Route::prefix('api-keys')->name('api-keys.')->group(function () {
        Route::get('/', [AdminApiTokenController::class, 'index'])->name('index');
        Route::post('/', [AdminApiTokenController::class, 'store'])->name('store');
        Route::post('/sync-akreditasi', [AdminApiTokenController::class, 'syncAkreditasi'])->name('sync-akreditasi');
        Route::patch('/{apiToken}/revoke', [AdminApiTokenController::class, 'revoke'])->name('revoke');
        Route::delete('/{apiToken}', [AdminApiTokenController::class, 'destroy'])->name('destroy');
    });

    // 6. Laporan Kendala Bimbingan (Button Help Mahasiswa & Dosen)
    Route::prefix('laporan-bimbingan')->name('laporan-bimbingan.')->group(function () {
        Route::get('/', [LaporanBimbinganController::class, 'index'])->name('index');
        Route::post('/{laporan}/pesan', [LaporanBimbinganController::class, 'storePesan'])->name('pesan');
        Route::patch('/{laporan}/status', [LaporanBimbinganController::class, 'updateStatus'])->name('status');
    });

    // 7. Alur Tugas Akhir Terhubung Dewan Skripsi (Upload Syarat Kualifikasi, Sidang 15 Berkas, Pasca Sidang 5 Berkas, Logbook & Pusat Cetak)
    Route::get('/syarat-kualifikasi', [DewanWorkflowAdminController::class, 'syaratKualifikasi'])->name('syarat-kualifikasi.index');
    Route::post('/syarat-kualifikasi', [DewanWorkflowAdminController::class, 'storeSyaratKualifikasi'])->name('syarat-kualifikasi.store');
    Route::post('/syarat-kualifikasi/{skripsi}', [DewanWorkflowAdminController::class, 'updateSyaratKualifikasi'])->name('syarat-kualifikasi.update');

    Route::get('/syarat-sidang', [DewanWorkflowAdminController::class, 'syaratSidang'])->name('syarat-sidang.index');
    Route::post('/syarat-sidang/import', [DewanWorkflowAdminController::class, 'importSyaratSidang'])->name('syarat-sidang.import');
    Route::get('/syarat-sidang/template/{format}', [DewanWorkflowAdminController::class, 'downloadTemplateSyaratSidang'])->name('syarat-sidang.template');
    Route::post('/syarat-sidang/{skripsi}', [DewanWorkflowAdminController::class, 'updateSyaratSidang'])->name('syarat-sidang.update');

    Route::get('/berkas-pasca-sidang', [DewanWorkflowAdminController::class, 'berkasPascaSidang'])->name('berkas-pasca-sidang.index');
    Route::post('/berkas-pasca-sidang/import', [DewanWorkflowAdminController::class, 'importBerkasPascaSidang'])->name('berkas-pasca-sidang.import');
    Route::get('/berkas-pasca-sidang/template/{format}', [DewanWorkflowAdminController::class, 'downloadTemplatePascaSidang'])->name('berkas-pasca-sidang.template');
    Route::post('/berkas-pasca-sidang/{skripsi}', [DewanWorkflowAdminController::class, 'updateBerkasPascaSidang'])->name('berkas-pasca-sidang.update');

    Route::get('/logbook-bimbingan', [DewanWorkflowAdminController::class, 'logbookBimbingan'])->name('logbook-bimbingan.index');

    Route::get('/pusat-cetak', [DewanWorkflowAdminController::class, 'pusatCetak'])->name('pusat-cetak.index');
    Route::get('/pusat-cetak/pdf', [DewanWorkflowAdminController::class, 'exportPdf'])->name('pusat-cetak.pdf');
    Route::get('/pusat-cetak/excel', [DewanWorkflowAdminController::class, 'exportExcel'])->name('pusat-cetak.excel');
});

// Protected Super Admin (Kepala Prodi) Routes: Pemantau seluruh role & kotak masuk laporan kendala
Route::middleware(['auth', 'role:super_admin'])->prefix('super-admin')->name('super-admin.')->group(function () {
    Route::get('/', fn () => redirect()->route('super-admin.beranda'));
    Route::get('/beranda', [SuperAdminBerandaController::class, 'index'])->name('beranda');

    Route::prefix('monitoring')->name('monitoring.')->group(function () {
        Route::get('/mahasiswa', [AdminMonitoringController::class, 'mahasiswa'])->name('mahasiswa');
        Route::get('/mahasiswa/akademik', [AdminMonitoringController::class, 'mahasiswaAkademik'])->name('mahasiswa.akademik');
        Route::get('/mahasiswa/skripsi', [AdminMonitoringController::class, 'mahasiswaSkripsi'])->name('mahasiswa.skripsi');
        Route::get('/dosen', [AdminMonitoringController::class, 'dosen'])->name('dosen');
        Route::get('/dewan-skripsi', [AdminMonitoringController::class, 'dewanSkripsi'])->name('dewan-skripsi');
        Route::get('/gkm', [AdminMonitoringController::class, 'gkm'])->name('gkm');
        Route::get('/admin', [SuperAdminBerandaController::class, 'monitoringAdmin'])->name('admin');
    });

    Route::prefix('akreditasi')->name('akreditasi.')->group(function () {
        Route::get('/akademik', [AdminAkreditasiController::class, 'bimbinganAkademik'])->name('akademik');
        Route::get('/skripsi', [AdminAkreditasiController::class, 'bimbinganSkripsi'])->name('skripsi');
        Route::get('/dokumen-skripsi', [AdminAkreditasiController::class, 'dokumenSkripsi'])->name('dokumen-skripsi');
        Route::get('/dokumen-skripsi/{dokumen}/download', [AdminAkreditasiController::class, 'downloadDokumen'])->name('dokumen-skripsi.download');
        Route::get('/dokumen-skripsi/{dokumen}/preview', [AdminAkreditasiController::class, 'previewDokumen'])->name('dokumen-skripsi.preview');
    });

    Route::prefix('laporan-bimbingan')->name('laporan-bimbingan.')->group(function () {
        Route::get('/', [LaporanBimbinganController::class, 'index'])->name('index');
        Route::post('/{laporan}/pesan', [LaporanBimbinganController::class, 'storePesan'])->name('pesan');
        Route::patch('/{laporan}/status', [LaporanBimbinganController::class, 'updateStatus'])->name('status');
    });
});

// Alias rute beranda mahasiswa untuk backward compatibility
Route::get('/mahasiswa/dashboard', [BerandaController::class, 'index'])->name('berandaMahasiswa')->middleware(['auth', 'role:mahasiswa']);

// Protected Mahasiswa Routes: Wajib login dengan peran mahasiswa (atau admin via hak akses global)
Route::middleware(['auth', 'role:mahasiswa'])->prefix('mahasiswa')->name('mahasiswa.')->group(function () {
    Route::get('/beranda', [BerandaController::class, 'index'])->name('beranda');
    Route::get('/bimbingan-akademik', [BimbinganAkademikController::class, 'index'])->name('bimbingan-akademik');
    Route::post('/bimbingan-akademik/pengajuan', [BimbinganAkademikController::class, 'storePengajuan'])->name('bimbingan-akademik.pengajuan');
    Route::post('/bimbingan-akademik/{konsultasi}/dokumentasi', [BimbinganAkademikController::class, 'storeDokumentasi'])->name('bimbingan-akademik.dokumentasi');
    Route::get('/bimbingan-akademik/{konsultasi}/foto', [BimbinganAkademikController::class, 'showDokumentasiFoto'])->name('bimbingan-akademik.foto');
    Route::post('/bimbingan-akademik/remind', [BimbinganAkademikController::class, 'remindDosen'])->name('bimbingan-akademik.remind');
    Route::get('/bimbingan-skripsi', [BimbinganSkripsiController::class, 'index'])->name('bimbingan-skripsi');
    Route::post('/bimbingan-skripsi/dokumen', [BimbinganSkripsiController::class, 'storeInitialDraft'])->name('bimbingan-skripsi.store-awal');
    Route::post('/bimbingan-skripsi/dokumen/{dokumen}/komentar', [BimbinganSkripsiController::class, 'storeKomentar'])->name('bimbingan-skripsi.komentar.store');
    Route::post('/bimbingan-skripsi/dokumen/{dokumen}/diskusi', [BimbinganSkripsiController::class, 'storeDiskusi'])->name('bimbingan-skripsi.diskusi.store');
    Route::post('/bimbingan-skripsi/dokumen/{dokumen}/upload', [BimbinganSkripsiController::class, 'uploadRevision'])->name('bimbingan-skripsi.upload');
    Route::post('/bimbingan-skripsi/dokumen/{dokumen}/dokumentasi', [BimbinganSkripsiController::class, 'storeDokumentasi'])->name('bimbingan-skripsi.dokumentasi');
    Route::get('/bimbingan-skripsi/dokumen/{dokumen}/foto', [BimbinganSkripsiController::class, 'showDokumentasiFoto'])->name('bimbingan-skripsi.foto');
    Route::post('/bimbingan-skripsi/sesi/{sesi}/dokumentasi', [BimbinganSkripsiController::class, 'storeSesiDokumentasi'])->name('bimbingan-skripsi.sesi.dokumentasi');
    Route::get('/bimbingan-skripsi/sesi/{sesi}/foto', [BimbinganSkripsiController::class, 'showSesiFoto'])->name('bimbingan-skripsi.sesi.foto');
    Route::get('/bimbingan-skripsi/sesi/{sesi}/download', [BimbinganSkripsiController::class, 'downloadSesiFile'])->name('bimbingan-skripsi.sesi.download');
    Route::post('/bimbingan-skripsi/remind', [BimbinganSkripsiController::class, 'remindDosen'])->name('bimbingan-skripsi.remind');
    Route::get('/bimbingan-skripsi/dokumen/{dokumen}/download', [BimbinganSkripsiController::class, 'downloadFile'])->name('bimbingan-skripsi.download');
    Route::get('/bimbingan-skripsi/dokumen/{dokumen}/preview', [BimbinganSkripsiController::class, 'previewFile'])->name('bimbingan-skripsi.preview');
    Route::get('/riwayat-bimbingan', [RiwayatBimbinganController::class, 'index'])->name('riwayat-bimbingan');
    Route::get('/riwayat-bimbingan/pdf', [RiwayatBimbinganController::class, 'downloadPdf'])->name('riwayat-bimbingan.pdf');

    // Pusat Bantuan (Help): Lapor Dosen Pembimbing Sulit Dihubungi + Chat
    Route::prefix('help')->name('help.')->group(function () {
        Route::get('/', [HelpReportController::class, 'index'])->name('index');
        Route::get('/targets', [HelpReportController::class, 'targets'])->name('targets');
        Route::post('/', [HelpReportController::class, 'store'])->name('store');
        Route::post('/{laporan}/pesan', [HelpReportController::class, 'storePesan'])->name('pesan');
    });
});

// Protected Dosen Routes: Wajib login dengan peran dosen (atau admin via hak akses global)
Route::middleware(['auth', 'role:dosen'])->prefix('dosen')->name('dosen.')->group(function () {
    Route::get('/beranda', [DosenBerandaController::class, 'index'])->name('beranda');

    // Bagian Bimbingan
    Route::prefix('bimbingan')->name('bimbingan.')->group(function () {
        Route::get('/mahasiswa', [MahasiswaBimbinganController::class, 'index'])->name('mahasiswa');
        Route::get('/mahasiswa/export', [MahasiswaBimbinganController::class, 'exportExcel'])->name('mahasiswa.export');
        Route::get('/pengajuan', [PengajuanBimbinganController::class, 'index'])->name('pengajuan');
        Route::post('/pengajuan/respon', [PengajuanBimbinganController::class, 'respon'])->name('pengajuan.respon');

        // Sesi Diskusi Revisi Skripsi & Komentar Dokumen Langsung
        Route::get('/skripsi/{dokumen}', [DosenSkripsiRevisiController::class, 'show'])->name('skripsi.show');
        Route::post('/skripsi/{dokumen}/komentar', [DosenSkripsiRevisiController::class, 'storeKomentar'])->name('skripsi.komentar.store');
        Route::patch('/skripsi/{dokumen}/komentar/{komentar}/resolve', [DosenSkripsiRevisiController::class, 'toggleResolveKomentar'])->name('skripsi.komentar.resolve');
        Route::post('/skripsi/{dokumen}/diskusi', [DosenSkripsiRevisiController::class, 'storeDiskusi'])->name('skripsi.diskusi.store');
        Route::patch('/skripsi/{dokumen}/status', [DosenSkripsiRevisiController::class, 'updateStatus'])->name('skripsi.status.update');
        Route::get('/skripsi/{dokumen}/download', [DosenSkripsiRevisiController::class, 'downloadFile'])->name('skripsi.download');
        Route::get('/skripsi/{dokumen}/preview', [DosenSkripsiRevisiController::class, 'previewFile'])->name('skripsi.preview');
    });

    // Riwayat Bimbingan
    Route::get('/riwayat-bimbingan', [DosenRiwayatBimbinganController::class, 'index'])->name('riwayat-bimbingan');
    Route::get('/riwayat-bimbingan/export', [DosenRiwayatBimbinganController::class, 'export'])->name('riwayat-bimbingan.export');
    Route::get('/bimbingan/akademik/{konsultasi}/foto', [BimbinganAkademikController::class, 'showDokumentasiFoto'])->name('bimbingan.akademik.foto');

    // Pusat Bantuan (Help): Lapor Mahasiswa Bermasalah Bimbingan + Chat
    Route::prefix('help')->name('help.')->group(function () {
        Route::get('/', [HelpReportController::class, 'index'])->name('index');
        Route::get('/targets', [HelpReportController::class, 'targets'])->name('targets');
        Route::post('/', [HelpReportController::class, 'store'])->name('store');
        Route::post('/{laporan}/pesan', [HelpReportController::class, 'storePesan'])->name('pesan');
    });
});

// Protected Dewan Skripsi Routes: Wajib login dengan peran dewan_skripsi (atau admin / super_admin pemantau)
Route::middleware(['auth', 'role:dewan_skripsi'])->prefix('dewan-skripsi')->name('dewan-skripsi.')->group(function () {
    // 1. Dashboard Monitoring & Statistik
    Route::get('/', fn () => redirect()->route('dewan-skripsi.beranda'));
    Route::get('/beranda', [DewanSkripsiController::class, 'dashboard'])->name('beranda');
    Route::get('/dashboard', [DewanSkripsiController::class, 'dashboard'])->name('dashboard');

    // 2. Uji Kualifikasi (Verifikasi 4 Syarat dari Admin, Plotting Penguji, Jadwal, & Approve)
    Route::get('/kualifikasi', [DewanWorkflowController::class, 'kualifikasi'])->name('kualifikasi.index');
    Route::post('/kualifikasi/{skripsi}/approve', [DewanWorkflowController::class, 'approveKualifikasi'])->name('kualifikasi.approve');
    Route::post('/kualifikasi/{skripsi}', [DewanWorkflowController::class, 'updateKualifikasi'])->name('kualifikasi.update');

    // 3. Penetapan Pembimbing & SK Massal (Import Excel/CSV + SK PDF Massal per Gelombang)
    Route::get('/pembimbing', [DewanWorkflowController::class, 'pembimbing'])->name('pembimbing.index');
    Route::post('/pembimbing/import', [DewanWorkflowController::class, 'importPembimbing'])->name('pembimbing.import');
    Route::get('/pembimbing/template/{format}', [DewanWorkflowController::class, 'downloadTemplatePembimbing'])->name('pembimbing.template');
    Route::post('/pembimbing/terbitkan-sk-massal', [DewanWorkflowController::class, 'terbitkanSkMassalPembimbing'])->name('pembimbing.sk-massal.store');
    Route::get('/pembimbing/sk-massal', [DewanWorkflowController::class, 'downloadSkMassalPembimbingPdf'])->name('pembimbing.sk-massal.pdf');
    Route::post('/pembimbing/{skripsi}', [DewanWorkflowController::class, 'updatePembimbing'])->name('pembimbing.update');
    Route::get('/pembimbing/{skripsi}/sk-pdf', [DewanWorkflowController::class, 'downloadSkPdf'])->name('pembimbing.sk-pdf');

    // Legacy Plotting route tetap aktif untuk backward compatibility
    Route::get('/plotting', [DewanSkripsiController::class, 'plotting'])->name('plotting');
    Route::post('/plotting/{skripsi}', [DewanSkripsiController::class, 'updatePlotting'])->name('plotting.update');

    // 4. Seminar Proposal (Sempro) + Approve + SK Massal Lulus Sempro
    Route::get('/sempro', [DewanWorkflowController::class, 'sempro'])->name('sempro.index');
    Route::post('/sempro/terbitkan-sk-massal', [DewanWorkflowController::class, 'terbitkanSkMassalSempro'])->name('sempro.sk-massal.store');
    Route::get('/sempro/sk-massal', [DewanWorkflowController::class, 'downloadSkMassalSemproPdf'])->name('sempro.sk-massal.pdf');
    Route::post('/sempro/{skripsi}/approve', [DewanWorkflowController::class, 'approveSempro'])->name('sempro.approve');
    Route::post('/sempro/{skripsi}', [DewanWorkflowController::class, 'updateSempro'])->name('sempro.update');

    // 5. Monitoring Bimbingan & Progres (Read-Only + Indikator Minimal 12x)
    Route::get('/monitoring-bimbingan', [DewanWorkflowController::class, 'monitoringBimbingan'])->name('monitoring-bimbingan.index');

    // 6. Kelayakan & Ujian Sidang (4 Syarat Sidang + Plotting Penguji & Jadwal)
    Route::get('/kelayakan-sidang', [DewanWorkflowController::class, 'kelayakanSidang'])->name('kelayakan-sidang.index');
    Route::post('/kelayakan-sidang/{skripsi}', [DewanWorkflowController::class, 'updateKelayakanSidang'])->name('kelayakan-sidang.update');

    // Legacy Validasi Sidang & Verifikasi Pasca-Sidang routes tetap dipertahankan
    Route::get('/validasi-sidang', [DewanSkripsiController::class, 'validasiSidang'])->name('validasi-sidang');
    Route::post('/validasi-sidang/{skripsi}/approve', [DewanSkripsiController::class, 'approveSidang'])->name('validasi-sidang.approve');
    Route::post('/validasi-sidang/{skripsi}/reject', [DewanSkripsiController::class, 'rejectSidang'])->name('validasi-sidang.reject');
    Route::get('/verifikasi-pasca-sidang', [DewanSkripsiController::class, 'verifikasiPascaSidang'])->name('verifikasi-pasca-sidang');
    Route::post('/verifikasi-pasca-sidang/{skripsi}/nilai', [DewanSkripsiController::class, 'simpanNilai'])->name('verifikasi-pasca-sidang.nilai');
    Route::post('/verifikasi-pasca-sidang/{skripsi}/lulus', [DewanSkripsiController::class, 'keluarkanStatusLulus'])->name('verifikasi-pasca-sidang.lulus');
    Route::get('/verifikasi-pasca-sidang/{skripsi}/surat-keterangan', [DewanSkripsiController::class, 'cetakSuratKeterangan'])->name('cetak-surat');

    // 7. Jadwal Ujian Terpadu (+ Approve Ujian Terlaksana)
    Route::get('/jadwal-ujian', [DewanWorkflowController::class, 'jadwalUjian'])->name('jadwal-ujian.index');
    Route::post('/jadwal-ujian', [DewanWorkflowController::class, 'storeOrUpdateJadwalUjian'])->name('jadwal-ujian.store');
    Route::post('/jadwal-ujian/{skripsi}/approve-terlaksana', [DewanWorkflowController::class, 'approveUjianSidangTerlaksana'])->name('jadwal-ujian.approve-terlaksana');

    // 8. Logbook Bimbingan (Per Mahasiswa & Cetak Massal)
    Route::get('/logbook', [DewanWorkflowController::class, 'logbook'])->name('logbook.index');

    // 9. Pusat Cetak & Arsip Evidence (Split Screen Live Preview + PDF + Excel)
    Route::get('/pusat-cetak', [DewanWorkflowController::class, 'pusatCetak'])->name('pusat-cetak.index');
    Route::get('/pusat-cetak/pdf', [DewanWorkflowController::class, 'exportPdf'])->name('pusat-cetak.pdf');
    Route::get('/pusat-cetak/excel', [DewanWorkflowController::class, 'exportExcel'])->name('pusat-cetak.excel');
});

// Protected GKM Routes: Wajib login dengan peran gkm (atau admin via hak akses global)
Route::middleware(['auth', 'role:gkm'])->prefix('gkm')->name('gkm.')->group(function () {
    Route::get('/beranda', [GkmBerandaController::class, 'index'])->name('beranda');
    Route::get('/riwayat-konsultasi', [GkmKonsultasiController::class, 'index'])->name('riwayat-konsultasi');
    Route::get('/riwayat-konsultasi/{konsultasi}', [GkmKonsultasiController::class, 'show'])->name('riwayat-konsultasi.show');
    Route::get('/ekspor/pdf', [GkmLaporanAkreditasiController::class, 'exportPdf'])->name('ekspor.pdf');
    Route::get('/ekspor/excel', [GkmLaporanAkreditasiController::class, 'exportExcel'])->name('ekspor.excel');
});

// Protected Profile Routes: Dapat diakses oleh seluruh peran yang telah login (Admin, Dosen, Dewan Skripsi, GKM, Mahasiswa)
Route::middleware('auth')->prefix('profile')->name('profile.')->group(function () {
    Route::get('/edit', [ProfileController::class, 'edit'])->name('edit');
    Route::put('/update', [ProfileController::class, 'update'])->name('update');
    Route::get('/avatar/{user}/{path}', [ProfileController::class, 'avatar'])->where('path', '.*')->name('avatar');
});
