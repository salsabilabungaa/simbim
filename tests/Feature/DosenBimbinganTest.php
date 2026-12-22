<?php

namespace Tests\Feature;

use App\Models\User;
use Tests\TestCase;

class DosenBimbinganTest extends TestCase
{
    public function test_tamu_tidak_dapat_mengakses_halaman_bimbingan_dosen(): void
    {
        $responseMahasiswa = $this->get('/dosen/bimbingan/mahasiswa');
        $responseMahasiswa->assertRedirect('/login');

        $responsePengajuan = $this->get('/dosen/bimbingan/pengajuan');
        $responsePengajuan->assertRedirect('/login');
    }

    public function test_mahasiswa_tidak_dapat_mengakses_halaman_bimbingan_dosen(): void
    {
        $mahasiswa = User::factory()->mahasiswa()->make();

        $responseMahasiswa = $this->actingAs($mahasiswa)->get('/dosen/bimbingan/mahasiswa');
        $this->assertTrue(in_array($responseMahasiswa->getStatusCode(), [403, 302]));

        $responsePengajuan = $this->actingAs($mahasiswa)->get('/dosen/bimbingan/pengajuan');
        $this->assertTrue(in_array($responsePengajuan->getStatusCode(), [403, 302]));
    }

    public function test_dosen_dapat_mengakses_halaman_mahasiswa_bimbingan(): void
    {
        $dosen = User::factory()->dosen()->make();

        $response = $this->actingAs($dosen)->get('/dosen/bimbingan/mahasiswa');

        $response->assertStatus(200);
        $response->assertSee('Daftar Mahasiswa Bimbingan');
        $response->assertSee('BIMBINGAN SKRIPSI');
        $response->assertSee('PERWALIAN AKADEMIK');
        $response->assertSee('Tabel Bimbingan Skripsi');
        $response->assertSee('Tabel Bimbingan Akademik (Perwalian DPA)');
        $response->assertSee('Status IRS');
        $response->assertSee('Berkas KRS');
        $response->assertSee('id="detail_avatar_wrap"', false);
        $response->assertDontSee('id="filter_kategori_select"', false);
        $response->assertSee('Mahasiswa Bimbingan');
    }

    public function test_dosen_dapat_export_rekap_mahasiswa_bimbingan_excel(): void
    {
        $dosen = User::factory()->dosen()->make();

        $response = $this->actingAs($dosen)->get(route('dosen.bimbingan.mahasiswa.export'));

        $response->assertStatus(200);
        $this->assertStringContainsString(
            'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
            (string) $response->headers->get('Content-Type')
        );
        $this->assertStringContainsString('.xlsx', (string) $response->headers->get('Content-Disposition'));
        $this->assertStringStartsWith("PK\x03\x04", (string) $response->getContent());

        $filtered = $this->actingAs($dosen)->get(route('dosen.bimbingan.mahasiswa.export', [
            'kategori' => 'skripsi',
            'search' => 'Andi',
        ]));
        $filtered->assertStatus(200);
        $this->assertStringStartsWith("PK\x03\x04", (string) $filtered->getContent());
    }

    public function test_dosen_dapat_mengakses_halaman_pengajuan_bimbingan(): void
    {
        $dosen = User::factory()->dosen()->make();

        $response = $this->actingAs($dosen)->get('/dosen/bimbingan/pengajuan');

        $response->assertStatus(200);
        $response->assertSee('Pengajuan Bimbingan Mahasiswa');
        $response->assertSee('TOTAL PENGAJUAN');
        $response->assertSee('Pengajuan Bimbingan');
        $response->assertDontSee('Atur Kuota & Jadwal Luang', false);
        $response->assertDontSee('id="filter_status_select"', false);
        $response->assertDontSee('onclick="setujuiJadwal(', false);
        $response->assertDontSee('onclick="tolakPengajuan(', false);
    }

    public function test_aside_dosen_menampilkan_menu_beranda_dan_dropdown_bimbingan_tanpa_profile_sidebar(): void
    {
        $dosen = User::factory()->dosen()->make();

        $response = $this->actingAs($dosen)->get('/dosen/beranda');

        $response->assertStatus(200);
        $response->assertSee('Beranda');
        $response->assertSee('Bimbingan');
        $response->assertSee('Mahasiswa Bimbingan');
        $response->assertSee('Pengajuan Bimbingan');
        $response->assertSee(route('dosen.bimbingan.mahasiswa'));
        $response->assertSee(route('dosen.bimbingan.pengajuan'));

        // Profile dosen di sidebar telah dihapus
        $response->assertDontSee('Profile Dosen');

        // Header menampilkan popout dengan nama, Edit Profil, dan Sign Out sesuai gambar
        $response->assertSee('Edit Profil');
        $response->assertSee('Sign Out');
    }

    public function test_dosen_dapat_mengakses_halaman_riwayat_bimbingan(): void
    {
        $dosen = User::factory()->dosen()->make();

        $response = $this->actingAs($dosen)->get('/dosen/riwayat-bimbingan');

        $response->assertStatus(200);
        $response->assertSee('Riwayat & Logbook Bimbingan', false);
        $response->assertSee('TOTAL SESI TERLAKSANA');
        $response->assertSee('SESI SKRIPSI');
        $response->assertSee('PERWALIAN AKADEMIK');
        $response->assertSee('Logbook Sesi Bimbingan');
        $response->assertSee('JENIS BIMBINGAN');
        $response->assertSee('<th class="min-w-220px">TOPIK</th>', false);
        $response->assertDontSee('JENIS & PERAN', false);
        $response->assertDontSee('BAB & TOPIK', false);
        $response->assertSee(route('dosen.riwayat-bimbingan.export'), false);
    }

    public function test_dosen_dapat_cetak_logbook_riwayat_bimbingan_pdf_dan_excel(): void
    {
        $dosen = User::factory()->dosen()->make();

        $pdfResponse = $this->actingAs($dosen)->get(route('dosen.riwayat-bimbingan.export', [
            'mahasiswa' => 'semua',
            'semester' => '2026_genap',
            'format' => 'pdf',
        ]));
        $pdfResponse->assertStatus(200);
        $this->assertSame('application/pdf', $pdfResponse->headers->get('Content-Type'));
        $this->assertStringContainsString('.pdf', (string) $pdfResponse->headers->get('Content-Disposition'));
        $this->assertStringStartsWith('%PDF-', (string) $pdfResponse->getContent());

        $excelResponse = $this->actingAs($dosen)->get(route('dosen.riwayat-bimbingan.export', [
            'mahasiswa' => '2108107010001',
            'semester' => '2026_genap',
            'format' => 'excel',
        ]));
        $excelResponse->assertStatus(200);
        $this->assertStringContainsString(
            'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
            (string) $excelResponse->headers->get('Content-Type')
        );
        $this->assertStringContainsString('.xlsx', (string) $excelResponse->headers->get('Content-Disposition'));
        $this->assertStringStartsWith("PK\x03\x04", (string) $excelResponse->getContent());
    }
}
