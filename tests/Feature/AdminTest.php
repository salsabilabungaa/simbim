<?php

namespace Tests\Feature;

use App\Models\PerwalianMahasiswa;
use App\Models\SkripsiDokumen;
use App\Models\User;
use App\Services\UserImportService;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class AdminTest extends TestCase
{
    protected function createMockUser(string $role): User
    {
        $user = new User;
        $user->id = 999;
        $user->name = 'Test '.ucfirst($role);
        $user->email = "test_{$role}@gmail.com";
        $user->role = $role;
        $user->nomor_induk = 'ID_'.strtoupper($role);
        $user->program_studi = config('simbim.prodi', 'Pendidikan Sistem dan Teknologi Informasi (PSTI)');

        return $user;
    }

    public function test_tamu_mengakses_admin_diarahkan_ke_login(): void
    {
        $response = $this->get('/admin/beranda');
        $response->assertRedirect('/login');
    }

    public function test_mahasiswa_mengakses_admin_dialihkan_ke_beranda_mahasiswa(): void
    {
        $mahasiswa = $this->createMockUser('mahasiswa');

        $response = $this->actingAs($mahasiswa)->get('/admin/beranda');
        $response->assertRedirect(route('mahasiswa.beranda'));
    }

    public function test_dosen_mengakses_admin_dialihkan_ke_beranda_dosen(): void
    {
        $dosen = $this->createMockUser('dosen');

        $response = $this->actingAs($dosen)->get('/admin/beranda');
        $response->assertRedirect(route('dosen.beranda'));
    }

    public function test_admin_dapat_mengakses_dashboard_admin(): void
    {
        $admin = $this->createMockUser('admin');

        $response = $this->actingAs($admin)->get('/admin/beranda');
        $response->assertStatus(200);
        $response->assertSee('Selamat Datang');
        $response->assertSee('Pemantauan');
        $response->assertSee('Kebutuhan Akreditasi');
        $response->assertDontSee('Tambah Akun Manual');
        $response->assertDontSee('Import Excel / CSV');
    }

    public function test_kelola_akun_hapus_filter_admin_super_admin_dan_dropdown(): void
    {
        $admin = $this->createMockUser('admin');

        $response = $this->actingAs($admin)->get(route('admin.users.index'));
        $response->assertStatus(200);
        $response->assertSee('Mahasiswa (', false);
        $response->assertSee('Dosen (', false);
        $response->assertSee('Dewan Skripsi (', false);
        $response->assertSee('GKM (', false);
        $response->assertDontSee('role=admin', false);
        $response->assertDontSee('role=super_admin', false);
        $response->assertDontSee('<select name="role"', false);
    }

    public function test_admin_dapat_mengakses_form_tambah_akun_manual(): void
    {
        $admin = $this->createMockUser('admin');

        $response = $this->actingAs($admin)->get('/admin/users/create');
        $response->assertStatus(200);
        $response->assertSee('Tambah Akun Pengguna Baru');
        $response->assertSee('Pilih Peran / Role Akun');
        $response->assertSee('Mahasiswa');
        $response->assertSee('Dosen');
        $response->assertSee('Dewan Skripsi');
        $response->assertSee('GKM (Gugus Kendali Mutu)');
        $response->assertSee('Dosen Pembimbing Akademik (Dosen Wali)');
        $response->assertSee('dosen_wali_id');
        $response->assertDontSee('role_admin');
        $response->assertDontSee('Program Studi &amp; Universitas', false);
    }

    public function test_admin_dapat_mengakses_form_import_akun(): void
    {
        $admin = $this->createMockUser('admin');

        $response = $this->actingAs($admin)->get('/admin/users/import');
        $response->assertStatus(200);
        $response->assertSee('Import Akun Pengguna Massal');
        $response->assertSee('Unduh Template Excel');
        $response->assertSee('Unduh Template CSV');
        $response->assertDontSee('>program_studi<', false);
    }

    public function test_admin_dapat_mengunduh_template_csv_dan_excel(): void
    {
        $admin = $this->createMockUser('admin');

        $resCsv = $this->actingAs($admin)->get('/admin/users/template/csv');
        $resCsv->assertStatus(200);
        $resCsv->assertHeader('content-disposition');
        $this->assertStringStartsWith('nama,email,nomor_induk,role,password', trim((string) $resCsv->getContent()));
        $this->assertStringNotContainsString('program_studi', (string) $resCsv->getContent());

        $resXlsx = $this->actingAs($admin)->get('/admin/users/template/xlsx');
        $resXlsx->assertStatus(200);
        $resXlsx->assertHeader('content-disposition');
        $parsedRows = (new UserImportService)->parseXlsx(public_path('templates/template_import_user.xlsx'));
        $this->assertSame(['nama', 'email', 'nomor_induk', 'role', 'password'], $parsedRows[0] ?? []);
    }

    public function test_admin_memiliki_hak_akses_global_ke_portal_mahasiswa(): void
    {
        $admin = $this->createMockUser('admin');

        $response = $this->actingAs($admin)->get('/mahasiswa/beranda');
        $response->assertStatus(200);
        $response->assertSee('HAK AKSES GLOBAL ADMIN');
    }

    public function test_admin_memiliki_hak_akses_global_ke_portal_dosen(): void
    {
        $admin = $this->createMockUser('admin');

        $response = $this->actingAs($admin)->get('/dosen/beranda');
        $response->assertStatus(200);
        $response->assertSee('HAK AKSES GLOBAL ADMIN');
    }

    public function test_admin_memiliki_hak_akses_global_ke_portal_dewan_skripsi(): void
    {
        $admin = $this->createMockUser('admin');

        $response = $this->actingAs($admin)->get('/dewan-skripsi/beranda');
        $response->assertStatus(200);
        $response->assertSee('HAK AKSES GLOBAL ADMIN');
    }

    public function test_admin_memiliki_hak_akses_global_ke_portal_gkm(): void
    {
        $admin = $this->createMockUser('admin');

        $response = $this->actingAs($admin)->get('/gkm/beranda');
        $response->assertStatus(200);
        $response->assertSee('HAK AKSES GLOBAL ADMIN');
    }

    public function test_admin_dapat_mengakses_keempat_halaman_monitoring_khusus(): void
    {
        $admin = $this->createMockUser('admin');

        $resMhs = $this->actingAs($admin)->get('/admin/monitoring/mahasiswa');
        $resMhs->assertStatus(200);
        $resMhs->assertSee('Pemantauan Mahasiswa');
        $resMhs->assertDontSee('Buka Tampilan Portal Mahasiswa');

        $resDsn = $this->actingAs($admin)->get('/admin/monitoring/dosen');
        $resDsn->assertStatus(200);
        $resDsn->assertSee('Pemantauan Dosen');
        $resDsn->assertDontSee('Buka Tampilan Portal Dosen');

        $resDewan = $this->actingAs($admin)->get('/admin/monitoring/dewan-skripsi');
        $resDewan->assertStatus(200);
        $resDewan->assertSee('Pemantauan Dewan Skripsi');
        $resDewan->assertDontSee('Buka Tampilan Portal Dewan Skripsi');

        $resGkm = $this->actingAs($admin)->get('/admin/monitoring/gkm');
        $resGkm->assertStatus(200);
        $resGkm->assertSee('Audit Kendali Mutu');
        $resGkm->assertDontSee('Buka Tampilan Portal GKM');
        $resGkm->assertDontSee('Log Konsultasi (View Only)');
    }

    public function test_dewan_skripsi_dapat_mengakses_portal_dewan_skripsi(): void
    {
        $dewan = $this->createMockUser('dewan_skripsi');

        $response = $this->actingAs($dewan)->get('/dewan-skripsi/beranda');
        $response->assertStatus(200);
        $response->assertSee('DEWAN SKRIPSI');
    }

    public function test_gkm_dapat_mengakses_portal_gkm(): void
    {
        $gkm = $this->createMockUser('gkm');

        $response = $this->actingAs($gkm)->get('/gkm/beranda');
        $response->assertStatus(200);
        $response->assertSee('GUGUS KENDALI MUTU (GKM)');
    }

    public function test_root_mengarahkan_sesuai_role(): void
    {
        $admin = $this->createMockUser('admin');
        $response = $this->actingAs($admin)->get('/');
        $response->assertRedirect(route('admin.beranda'));

        $dewan = $this->createMockUser('dewan_skripsi');
        $response = $this->actingAs($dewan)->get('/');
        $response->assertRedirect(route('dewan-skripsi.beranda'));

        $gkm = $this->createMockUser('gkm');
        $response = $this->actingAs($gkm)->get('/');
        $response->assertRedirect(route('gkm.beranda'));
    }

    public function test_admin_bisa_login_dengan_berbagai_format(): void
    {
        // 1. Login dengan email lengkap
        $resEmail = $this->post('/login', [
            'login' => 'admin@gmail.com',
            'password' => 'password',
        ]);
        $resEmail->assertRedirect(route('admin.beranda'));
        $this->post('/logout');

        // 2. Login dengan username singkat 'admin'
        $resUsername = $this->post('/login', [
            'login' => 'admin',
            'password' => 'password',
        ]);
        $resUsername->assertRedirect(route('admin.beranda'));
        $this->post('/logout');

        // 3. Login dengan nomor induk 'ADM001'
        $resNip = $this->post('/login', [
            'login' => 'ADM001',
            'password' => 'password',
        ]);
        $resNip->assertRedirect(route('admin.beranda'));
        $this->post('/logout');
    }

    public function test_dewan_skripsi_bisa_login_dengan_berbagai_format(): void
    {
        // 1. Login dengan email lengkap
        $resEmail = $this->post('/login', [
            'login' => 'dewan@gmail.com',
            'password' => 'password',
        ]);
        $resEmail->assertRedirect(route('dewan-skripsi.beranda'));
        $this->post('/logout');

        // 2. Login dengan username singkat 'dewan'
        $resUsername = $this->post('/login', [
            'login' => 'dewan',
            'password' => 'password',
        ]);
        $resUsername->assertRedirect(route('dewan-skripsi.beranda'));
        $this->post('/logout');

        // 3. Login dengan alias 'dewan skripsi'
        $resAlias = $this->post('/login', [
            'login' => 'dewan skripsi',
            'password' => 'password',
        ]);
        $resAlias->assertRedirect(route('dewan-skripsi.beranda'));
        $this->post('/logout');
    }

    public function test_gkm_bisa_login_dengan_berbagai_format(): void
    {
        // 1. Login dengan email lengkap
        $resEmail = $this->post('/login', [
            'login' => 'gkm@gmail.com',
            'password' => 'password',
        ]);
        $resEmail->assertRedirect(route('gkm.beranda'));
        $this->post('/logout');

        // 2. Login dengan username singkat 'gkm'
        $resUsername = $this->post('/login', [
            'login' => 'gkm',
            'password' => 'password',
        ]);
        $resUsername->assertRedirect(route('gkm.beranda'));
        $this->post('/logout');
    }

    public function test_seluruh_portal_role_tersinkronisasi_dengan_prodi_psti_dan_upi(): void
    {
        $prodiPsti = config('simbim.prodi', 'Pendidikan Sistem dan Teknologi Informasi (PSTI)');
        $universitas = config('simbim.universitas', 'Universitas Pendidikan Indonesia (UPI)');

        $admin = $this->createMockUser('admin');
        $this->actingAs($admin)->get('/admin/monitoring/mahasiswa')
            ->assertStatus(200)
            ->assertSee($prodiPsti)
            ->assertSee($universitas);

        $this->actingAs($admin)->get('/admin/monitoring/dosen')
            ->assertStatus(200)
            ->assertSee($prodiPsti);

        $this->actingAs($admin)->get('/admin/monitoring/dewan-skripsi')
            ->assertStatus(200)
            ->assertSee('Ruang Sidang 1 Prodi PSTI UPI Lt. 2')
            ->assertDontSee('Fasilkom');

        $dosen = $this->createMockUser('dosen');
        $this->actingAs($dosen)->get('/dosen/beranda')
            ->assertStatus(200)
            ->assertSee($prodiPsti)
            ->assertDontSee('usk.ac.id')
            ->assertDontSee('Fasilkom');

        $this->actingAs($dosen)->get('/dosen/riwayat-bimbingan')
            ->assertStatus(200)
            ->assertSee($prodiPsti)
            ->assertSee($universitas);

        $mahasiswa = $this->createMockUser('mahasiswa');
        $this->actingAs($mahasiswa)->get('/mahasiswa/beranda')
            ->assertStatus(200)
            ->assertSee($prodiPsti)
            ->assertDontSee('usk.ac.id')
            ->assertDontSee('Fasilkom');

        $this->actingAs($mahasiswa)->get('/mahasiswa/riwayat-bimbingan')
            ->assertStatus(200)
            ->assertSee('UNIVERSITAS PENDIDIKAN INDONESIA (UPI)')
            ->assertDontSee('UNIVERSITAS SYIAH KUALA')
            ->assertDontSee('Banda Aceh');
    }

    public function test_admin_sidebar_hapus_edit_profile_dan_memiliki_dropdown_data_mahasiswa(): void
    {
        $admin = $this->createMockUser('admin');

        $response = $this->actingAs($admin)->get('/admin/beranda');
        $response->assertStatus(200);

        // Sidebar tidak boleh memuat Edit Profil Saya
        $response->assertDontSee('Edit Profil Saya');

        // Sidebar memuat dropdown Data Mahasiswa dengan Bimbingan Akademik dan Bimbingan Skripsi
        $response->assertSee('Data Mahasiswa');
        $response->assertSee('Bimbingan Akademik');
        $response->assertSee('Bimbingan Skripsi');
        $response->assertSee(route('admin.monitoring.mahasiswa.akademik'));
        $response->assertSee(route('admin.monitoring.mahasiswa.skripsi'));
    }

    public function test_admin_dapat_mengakses_monitoring_mahasiswa_akademik_dan_skripsi(): void
    {
        $admin = $this->createMockUser('admin');

        $resAkademik = $this->actingAs($admin)->get(route('admin.monitoring.mahasiswa.akademik'));
        $resAkademik->assertStatus(200);
        $resAkademik->assertSee('Data Mahasiswa');
        $resAkademik->assertSee('Bimbingan Akademik');
        $resAkademik->assertSee('Dosen Wali');
        $resAkademik->assertSee('Status KRS');
        $resAkademik->assertSee('Status Perwalian');
        $resAkademik->assertDontSee('Semua Data');
        $resAkademik->assertDontSee('symbol-35px');

        $resSkripsi = $this->actingAs($admin)->get(route('admin.monitoring.mahasiswa.skripsi'));
        $resSkripsi->assertStatus(200);
        $resSkripsi->assertSee('Data Mahasiswa');
        $resSkripsi->assertSee('Bimbingan Skripsi');
        $resSkripsi->assertSee('Dosen Pembimbing');
        $resSkripsi->assertSee('Progres Skripsi');
        $resSkripsi->assertSee('Status Kelayakan Sidang');
        $resSkripsi->assertSee('Layak Sidang (Sudah ACC)');
        $resSkripsi->assertSee('Belum Layak (Proses Bimbingan)');
        $resSkripsi->assertDontSee('Semua Data');
        $resSkripsi->assertDontSee('symbol-35px');
        $resSkripsi->assertDontSee('Rian Mahendra');
        $resSkripsi->assertDontSee('Belum Memenuhi Syarat (Min. Semester 7)');
    }

    public function test_monitoring_bimbingan_skripsi_hanya_memuat_mahasiswa_memenuhi_syarat(): void
    {
        DB::beginTransaction();

        try {
            $admin = User::factory()->admin()->create();
            $dosen = User::factory()->dosen()->create();
            $mhsBelumSyarat = User::factory()->mahasiswa()->create(['name' => 'Mahasiswa Sem Lima Skripsi']);

            PerwalianMahasiswa::create([
                'mahasiswa_id' => $mhsBelumSyarat->id,
                'dosen_wali_id' => $dosen->id,
                'program_studi' => config('simbim.prodi'),
                'angkatan' => '2024',
                'semester_berjalan' => 5,
                'tahun_akademik' => 'Ganjil 2026/2027',
                'ipk' => 3.50,
                'sks_diambil' => 20,
                'status_perwalian' => 'selesai',
                'status_krs' => 'ACC',
            ]);

            SkripsiDokumen::create([
                'mahasiswa_id' => $mhsBelumSyarat->id,
                'dosen_pembimbing_id' => $dosen->id,
                'judul_skripsi' => 'Topik Awal Mahasiswa Semester Lima',
                'bab_aktif' => 'Bab I — Pendahuluan',
                'nama_file' => 'draft_sem5.pdf',
                'file_path' => 'skripsi/draft_sem5.pdf',
                'progres_persen' => 15,
                'jumlah_sesi' => 1,
                'status_draf' => 'Menunggu Review Dosen',
                'badge_status' => 'warning',
            ]);

            $response = $this->actingAs($admin)->get(route('admin.monitoring.mahasiswa.skripsi'));
            $response->assertStatus(200);
            $response->assertDontSee('Mahasiswa Sem Lima Skripsi');
            $response->assertDontSee('Belum Memenuhi Syarat (Min. Semester 7)');
        } finally {
            DB::rollBack();
        }
    }

    public function test_admin_dapat_mengakses_kebutuhan_akreditasi_bimbingan_akademik_dengan_kategori_periode(): void
    {
        $admin = $this->createMockUser('admin');

        $response = $this->actingAs($admin)->get(route('admin.akreditasi.akademik'));
        $response->assertStatus(200);
        $response->assertSee('Kebutuhan Akreditasi');
        $response->assertSee('Riwayat Bimbingan Akademik');
        $response->assertSee('Mingguan');
        $response->assertSee('Bulanan');
        $response->assertSee('Tahunan');
        $response->assertSee('Total Bimbingan Selesai');

        // Filter periode mingguan
        $resMingguan = $this->actingAs($admin)->get(route('admin.akreditasi.akademik', ['periode' => 'mingguan']));
        $resMingguan->assertStatus(200);

        // Filter periode bulanan
        $resBulanan = $this->actingAs($admin)->get(route('admin.akreditasi.akademik', ['periode' => 'bulanan']));
        $resBulanan->assertStatus(200);

        // Filter periode tahunan
        $resTahunan = $this->actingAs($admin)->get(route('admin.akreditasi.akademik', ['periode' => 'tahunan']));
        $resTahunan->assertStatus(200);
    }

    public function test_admin_dapat_mengakses_kebutuhan_akreditasi_bimbingan_skripsi_dengan_filter_tahun(): void
    {
        $admin = $this->createMockUser('admin');

        $response = $this->actingAs($admin)->get(route('admin.akreditasi.skripsi'));
        $response->assertStatus(200);
        $response->assertSee('Kebutuhan Akreditasi');
        $response->assertSee('Riwayat Bimbingan Skripsi');
        $response->assertSee('Pilih Tahun:');
        $response->assertSee('Tahun 2018');
        $response->assertSee('Tahun 2026');
        $response->assertSee('Layak Sidang (Sudah ACC)');

        // Filter tahun 2024
        $res2024 = $this->actingAs($admin)->get(route('admin.akreditasi.skripsi', ['tahun' => '2024']));
        $res2024->assertStatus(200);
        $res2024->assertSee('Menampilkan Tahun: 2024');
    }

    public function test_admin_dapat_mengakses_kebutuhan_akreditasi_dokumen_skripsi(): void
    {
        $admin = $this->createMockUser('admin');

        $response = $this->actingAs($admin)->get(route('admin.akreditasi.dokumen-skripsi'));
        $response->assertStatus(200);
        $response->assertSee('Kebutuhan Akreditasi');
        $response->assertSee('Dokumen Skripsi');
        $response->assertSee('Repositori Tugas Akhir');
        $response->assertSee('Total Dokumen Terarsip');
        $response->assertSee('Naskah Disetujui (ACC)');

        // Kolom Bab / Naskah dan Status Draf telah dihapus
        $response->assertDontSee('Bab / Naskah');
        $response->assertDontSee('Status Draf');

        // Hanya dokumen skripsi yang sudah selesai/ACC yang muncul
        $response->assertDontSee('Dalam Proses Revisi');
        $response->assertDontSee('Dalam Proses Bimbingan');
        $response->assertSee('Muhammad Rifqi Ramadhan');
        $response->assertSee('Selesai Disetujui (ACC)');
    }
}
