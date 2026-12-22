<?php

namespace Tests\Feature;

use App\Models\LaporanBimbingan;
use App\Models\LaporanBimbinganPesan;
use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Tests\TestCase;

class SuperAdminAndHelpTest extends TestCase
{
    use DatabaseTransactions;

    public function test_super_admin_dapat_login_dengan_email_atau_alias_kaprodi(): void
    {
        $kaprodi = User::factory()->superAdmin()->create([
            'name' => 'Dr. Ir. Kepala Prodi Uji',
            'email' => 'kaprodi_uji@gmail.com',
            'password' => 'password',
        ]);

        $resEmail = $this->post('/login', [
            'login' => $kaprodi->email,
            'password' => 'password',
        ]);
        $resEmail->assertRedirect(route('super-admin.beranda'));
        $this->post('/logout');

        $resAlias = $this->post('/login', [
            'login' => $kaprodi->nomor_induk,
            'password' => 'password',
        ]);
        $resAlias->assertRedirect(route('super-admin.beranda'));
    }

    public function test_super_admin_memiliki_wewenang_pemantau_seluruh_role(): void
    {
        $kaprodi = User::factory()->superAdmin()->create();
        $mahasiswa = User::factory()->mahasiswa()->create(['name' => 'Pelapor Beranda Mhs']);
        $dosen = User::factory()->dosen()->create(['name' => 'Dosen Terlapor Beranda']);

        $laporan = LaporanBimbingan::create([
            'pelapor_id' => $mahasiswa->id,
            'peran_pelapor' => 'mahasiswa',
            'terlapor_id' => $dosen->id,
            'kategori' => 'dosen_sulit_dihubungi',
            'judul' => 'Laporan Terintegrasi Beranda Kaprodi',
            'status' => 'Menunggu',
            'last_message_at' => now(),
        ]);

        // Dasbor & monitoring internal Super Admin (termasuk Data Admin & Akreditasi)
        $this->actingAs($kaprodi)->get('/')->assertRedirect(route('super-admin.beranda'));
        $resBeranda = $this->actingAs($kaprodi)->get(route('super-admin.beranda'))
            ->assertStatus(200)
            ->assertSee('Dasbor Pemantauan Terpadu Seluruh Role')
            ->assertDontSee('Pemantauan Lintas Role (5 Role Operasional)')
            ->assertDontSee('Pantau Role Admin')
            ->assertSee('Laporan Terintegrasi Beranda Kaprodi')
            ->assertSee('Pelapor Beranda Mhs')
            ->assertSee('Dosen Terlapor Beranda')
            ->assertSee(route('super-admin.laporan-bimbingan.index', ['laporan' => $laporan->id]), false);

        $this->assertGreaterThan(0, (int) $resBeranda->viewData('totalPengguna'));
        $this->assertGreaterThan(0, (int) $resBeranda->viewData('laporanSummary')['total']);

        $this->actingAs($kaprodi)->get(route('super-admin.monitoring.mahasiswa.akademik'))->assertStatus(200);
        $this->actingAs($kaprodi)->get(route('super-admin.monitoring.mahasiswa.skripsi'))->assertStatus(200);
        $this->actingAs($kaprodi)->get(route('super-admin.monitoring.dosen'))->assertStatus(200);
        $this->actingAs($kaprodi)->get(route('super-admin.monitoring.dewan-skripsi'))->assertStatus(200);
        $this->actingAs($kaprodi)->get(route('super-admin.monitoring.gkm'))->assertStatus(200);
        $this->actingAs($kaprodi)->get(route('super-admin.monitoring.admin'))
            ->assertStatus(200)
            ->assertSee('Data & Aktivitas Role Administrator');
        $this->actingAs($kaprodi)->get(route('super-admin.akreditasi.akademik'))->assertStatus(200);
        $this->actingAs($kaprodi)->get(route('super-admin.akreditasi.skripsi'))->assertStatus(200);
        $this->actingAs($kaprodi)->get(route('super-admin.akreditasi.dokumen-skripsi'))->assertStatus(200);

        // Pemantauan portal langsung semua role
        foreach ([
            route('mahasiswa.beranda'),
            route('dosen.beranda'),
            route('dewan-skripsi.beranda'),
            route('gkm.beranda'),
            route('admin.beranda'),
        ] as $portalUrl) {
            $this->actingAs($kaprodi)->get($portalUrl)
                ->assertStatus(200)
                ->assertSee('MODE PEMANTAU KEPALA PRODI (SUPER ADMIN)');
        }
    }

    public function test_super_admin_bersifat_pemantau_pada_mutasi_admin_dan_role_lain_tidak_bisa_akses_super_admin(): void
    {
        $kaprodi = User::factory()->superAdmin()->create();
        $admin = User::factory()->admin()->create();
        $dosen = User::factory()->dosen()->create();
        $mahasiswa = User::factory()->mahasiswa()->create();

        // Super Admin tidak boleh membuat/mengubah user di panel Admin (read-only monitor)
        $this->actingAs($kaprodi)->post(route('admin.users.store'), [
            'name' => 'Test User',
            'email' => 'should_fail@gmail.com',
            'role' => 'mahasiswa',
            'password' => 'password123',
        ])->assertStatus(403);

        // Admin maupun role operasional lain diarahkan keluar bila mencoba mengakses rute super-admin
        $this->actingAs($admin)->get(route('super-admin.beranda'))->assertRedirect(route('admin.beranda'));
        $this->actingAs($dosen)->get(route('super-admin.beranda'))->assertRedirect(route('dosen.beranda'));
        $this->actingAs($mahasiswa)->get(route('super-admin.beranda'))->assertRedirect(route('mahasiswa.beranda'));
    }

    public function test_tombol_laporkan_tampil_di_sidebar_mahasiswa_dan_dosen_serta_sinkron_dengan_halaman_penuh(): void
    {
        $mahasiswa = User::factory()->mahasiswa()->create();
        $dosen = User::factory()->dosen()->create();

        foreach ([
            [$mahasiswa, route('mahasiswa.beranda'), route('mahasiswa.help.index'), 'Lapor Kendala Dosen Pembimbing'],
            [$dosen, route('dosen.beranda'), route('dosen.help.index'), 'Lapor Mahasiswa Bermasalah Bimbingan'],
        ] as [$user, $berandaRoute, $fullRoute, $expectedTitle]) {
            $resBeranda = $this->actingAs($user)->get($berandaRoute)->assertStatus(200);
            $resBeranda->assertSee('Laporkan')
                ->assertSee($expectedTitle)
                ->assertSee('Detail laporan')
                ->assertSee('Buka Tampilan Penuh')
                ->assertDontSee('PUSAT BANTUAN (HELP)')
                ->assertDontSee('Terhubung ke Admin &amp; Kepala Prodi', false)
                ->assertDontSee('Laporan Anda langsung masuk ke')
                ->assertDontSee('Rekomendasi Cepat')
                ->assertDontSee('Pesan / Kronologi Chat ke Admin')
                ->assertDontSee('Kirim Laporan ke Admin');

            $html = $resBeranda->getContent();
            $this->assertGreaterThan(strpos($html, 'Riwayat Bimbingan'), strpos($html, 'Laporkan'));

            $this->actingAs($user)->get($fullRoute)
                ->assertStatus(200)
                ->assertSee($expectedTitle)
                ->assertSee('Detail laporan')
                ->assertDontSee('PUSAT BANTUAN (HELP)')
                ->assertDontSee('Rekomendasi Cepat')
                ->assertDontSee('Kirim Laporan ke Admin');
        }
    }

    public function test_mahasiswa_dapat_mengirim_laporan_help_terkait_dosen_sulit_dihubungi(): void
    {
        $mahasiswa = User::factory()->mahasiswa()->create();
        $dosen = User::factory()->dosen()->create(['name' => 'Dr. Dosen Sibuk']);

        $response = $this->actingAs($mahasiswa)->postJson(route('mahasiswa.help.store'), [
            'terlapor_id' => $dosen->id,
            'pesan' => 'Dosen pembimbing sulit dihubungi dan belum merespons pesan lebih dari 7 hari.',
            'is_quick_template' => true,
        ]);

        $response->assertStatus(201)
            ->assertJsonPath('laporan.peran_pelapor', 'mahasiswa')
            ->assertJsonPath('laporan.kategori', 'dosen_sulit_dihubungi')
            ->assertJsonPath('laporan.status', 'Menunggu');

        $this->assertDatabaseHas('laporan_bimbingans', [
            'pelapor_id' => $mahasiswa->id,
            'terlapor_id' => $dosen->id,
            'peran_pelapor' => 'mahasiswa',
            'kategori' => 'dosen_sulit_dihubungi',
            'status' => 'Menunggu',
        ]);

        $this->assertDatabaseHas('laporan_bimbingan_pesans', [
            'user_id' => $mahasiswa->id,
            'peran_pengirim' => 'mahasiswa',
            'is_quick_template' => 1,
        ]);
    }

    public function test_dosen_dapat_mengirim_laporan_help_terkait_mahasiswa_bermasalah(): void
    {
        $dosen = User::factory()->dosen()->create();
        $mahasiswa = User::factory()->mahasiswa()->create(['name' => 'Budi Santoso']);

        $response = $this->actingAs($dosen)->post(route('dosen.help.store'), [
            'terlapor_id' => $mahasiswa->id,
            'pesan' => 'Mahasiswa tidak hadir bimbingan 3 kali berturut-turut tanpa kabar.',
            'is_quick_template' => false,
        ]);

        $response->assertRedirect();

        $this->assertDatabaseHas('laporan_bimbingans', [
            'pelapor_id' => $dosen->id,
            'terlapor_id' => $mahasiswa->id,
            'peran_pelapor' => 'dosen',
            'kategori' => 'mahasiswa_bermasalah',
        ]);
    }

    public function test_validasi_laporan_help_menolak_pesan_kosong_dan_target_role_salah(): void
    {
        $mahasiswa = User::factory()->mahasiswa()->create();
        $mahasiswaLain = User::factory()->mahasiswa()->create();

        $this->actingAs($mahasiswa)->postJson(route('mahasiswa.help.store'), [
            'terlapor_id' => $mahasiswaLain->id,
            'pesan' => '',
        ])->assertStatus(422)
            ->assertJsonValidationErrors(['terlapor_id', 'pesan']);
    }

    public function test_laporan_help_mahasiswa_dan_dosen_masuk_ke_admin_dan_super_admin_serta_bisa_dibalas_chat(): void
    {
        $mahasiswa = User::factory()->mahasiswa()->create(['name' => 'Pelapor Mhs']);
        $dosen = User::factory()->dosen()->create(['name' => 'Pelapor Dsn']);
        $admin = User::factory()->admin()->create(['name' => 'Admin Prodi']);
        $kaprodi = User::factory()->superAdmin()->create(['name' => 'Kaprodi PSTI']);

        $laporanMhs = LaporanBimbingan::create([
            'pelapor_id' => $mahasiswa->id,
            'peran_pelapor' => 'mahasiswa',
            'terlapor_id' => $dosen->id,
            'kategori' => 'dosen_sulit_dihubungi',
            'judul' => 'Dosen sulit dihubungi 2 minggu',
            'status' => 'Menunggu',
            'last_message_at' => now(),
        ]);
        LaporanBimbinganPesan::create([
            'laporan_bimbingan_id' => $laporanMhs->id,
            'user_id' => $mahasiswa->id,
            'peran_pengirim' => 'mahasiswa',
            'pesan' => 'Sudah chat berulang kali namun belum dibalas.',
        ]);

        $laporanDsn = LaporanBimbingan::create([
            'pelapor_id' => $dosen->id,
            'peran_pelapor' => 'dosen',
            'terlapor_id' => $mahasiswa->id,
            'kategori' => 'mahasiswa_bermasalah',
            'judul' => 'Mahasiswa tidak mengumpulkan revisi',
            'status' => 'Menunggu',
            'last_message_at' => now(),
        ]);
        LaporanBimbinganPesan::create([
            'laporan_bimbingan_id' => $laporanDsn->id,
            'user_id' => $dosen->id,
            'peran_pengirim' => 'dosen',
            'pesan' => 'Mahasiswa belum menyerahkan revisi bab 2.',
        ]);

        // Keduanya masuk ke Admin dan Super Admin, dan hanya ada satu dropdown "Ubah Status:"
        $resAdminInbox = $this->actingAs($admin)->get(route('admin.laporan-bimbingan.index'))
            ->assertStatus(200)
            ->assertSee('Dosen sulit dihubungi 2 minggu')
            ->assertSee('Mahasiswa tidak mengumpulkan revisi');
        $this->assertSame(1, substr_count($resAdminInbox->getContent(), 'Ubah Status:'));

        $resKaprodiInbox = $this->actingAs($kaprodi)->get(route('super-admin.laporan-bimbingan.index'))
            ->assertStatus(200)
            ->assertSee('Dosen sulit dihubungi 2 minggu')
            ->assertSee('Mahasiswa tidak mengumpulkan revisi');
        $this->assertSame(1, substr_count($resKaprodiInbox->getContent(), 'Ubah Status:'));

        // Admin membalas laporan Mahasiswa
        $this->actingAs($admin)->post(route('admin.laporan-bimbingan.pesan', $laporanMhs), [
            'pesan' => 'Kami sudah menghubungi dosen pembimbing terkait untuk penjadwalan.',
            'status' => 'Diproses',
        ])->assertRedirect(route('admin.laporan-bimbingan.index', ['laporan' => $laporanMhs->id]));

        // Super Admin membalas & menyelesaikan laporan Dosen
        $this->actingAs($kaprodi)->post(route('super-admin.laporan-bimbingan.pesan', $laporanDsn), [
            'pesan' => 'Sudah kami tindak lanjuti pemanggilan mahasiswa yang bersangkutan.',
            'status' => 'Selesai',
        ])->assertRedirect(route('super-admin.laporan-bimbingan.index', ['laporan' => $laporanDsn->id]));

        $this->assertEquals('Diproses', $laporanMhs->fresh()->status);
        $this->assertEquals('Selesai', $laporanDsn->fresh()->status);

        // Balasan Admin & Kaprodi terbaca di chat Help Mahasiswa & Dosen, lalu Mahasiswa membalas balik
        $this->actingAs($mahasiswa)->get(route('mahasiswa.help.index', ['laporan' => $laporanMhs->id]))
            ->assertStatus(200)
            ->assertSee('Kami sudah menghubungi dosen pembimbing terkait untuk penjadwalan.');

        $this->actingAs($dosen)->get(route('dosen.help.index', ['laporan' => $laporanDsn->id]))
            ->assertStatus(200)
            ->assertSee('Sudah kami tindak lanjuti pemanggilan mahasiswa yang bersangkutan.');

        $this->actingAs($mahasiswa)->post(route('mahasiswa.help.pesan', $laporanMhs), [
            'pesan' => 'Terima kasih Admin, jadwal sudah mulai dikonfirmasi.',
        ])->assertRedirect();

        $this->assertDatabaseHas('notifikasi_sistems', [
            'user_id' => $mahasiswa->id,
            'kategori' => 'laporan_bimbingan',
        ]);

        // Mahasiswa lain tidak berhak mengirim pesan ke thread milik Pelapor Mhs
        $mahasiswaLain = User::factory()->mahasiswa()->create();
        $this->actingAs($mahasiswaLain)->post(route('mahasiswa.help.pesan', $laporanMhs), [
            'pesan' => 'Akses tidak sah',
        ])->assertStatus(403);
    }
}
