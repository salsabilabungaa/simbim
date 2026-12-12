<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Tests\TestCase;

class RiwayatBimbinganTest extends TestCase
{
    use DatabaseTransactions;

    public function test_tamu_diarahkan_ke_login_saat_mengakses_riwayat_bimbingan(): void
    {
        $response = $this->get('/mahasiswa/riwayat-bimbingan');

        $response->assertRedirect('/login');
        $this->get('/mahasiswa/riwayat-bimbingan/pdf')->assertRedirect('/login');
    }

    public function test_mahasiswa_riwayat_bimbingan_page_can_be_rendered(): void
    {
        $user = User::factory()->make();

        $response = $this->actingAs($user)->get('/mahasiswa/riwayat-bimbingan');

        $response->assertStatus(200);
        $response->assertSee('Logbook Bimbingan');
        $response->assertSee('Daftar Sesi Bimbingan');
        $response->assertSee(route('mahasiswa.riwayat-bimbingan.pdf'));
        $response->assertSee('Unduh PDF');
    }

    public function test_mahasiswa_dapat_mengunduh_kartu_riwayat_dalam_format_pdf_sesuai_popup(): void
    {
        $user = User::factory()->make([
            'name' => 'Raka Pratama',
            'nomor_induk' => '2301234',
        ]);

        $response = $this->actingAs($user)->get(route('mahasiswa.riwayat-bimbingan.pdf'));

        $response->assertStatus(200);
        $response->assertHeader('Content-Type', 'application/pdf');
        $this->assertStringContainsString(
            'Kartu-Riwayat-Bimbingan-2301234.pdf',
            (string) $response->headers->get('Content-Disposition')
        );

        $pdf = $response->getContent();
        $this->assertStringStartsWith('%PDF-1.4', $pdf);
        $this->assertStringContainsString('KARTU / LOGBOOK BIMBINGAN MAHASISWA', $pdf);
        $this->assertStringContainsString('Raka Pratama', $pdf);
        $this->assertStringContainsString('2301234', $pdf);
        $this->assertStringContainsString('Terverifikasi Sistem', $pdf);
        $this->assertStringContainsString('%%EOF', $pdf);
    }

    public function test_mahasiswa_baru_tanpa_sesi_dapat_mengunduh_kartu_riwayat_pdf_kosong_dengan_rapi(): void
    {
        $student = User::factory()->mahasiswa()->create([
            'name' => 'Salsa Mahasiswa Baru',
            'nomor_induk' => '2409988',
        ]);

        $response = $this->actingAs($student)->get(route('mahasiswa.riwayat-bimbingan.pdf'));

        $response->assertStatus(200);
        $response->assertHeader('Content-Type', 'application/pdf');
        $pdf = $response->getContent();
        $this->assertStringStartsWith('%PDF-1.4', $pdf);
        $this->assertStringContainsString('Salsa Mahasiswa Baru', $pdf);
        $this->assertStringContainsString('0 Sesi Terdaftar', $pdf);
        $this->assertStringContainsString('Belum ada data riwayat bimbingan tercatat.', $pdf);
    }
}
