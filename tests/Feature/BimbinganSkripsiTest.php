<?php

namespace Tests\Feature;

use App\Models\SkripsiDokumen;
use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class BimbinganSkripsiTest extends TestCase
{
    use DatabaseTransactions;

    public function test_tamu_diarahkan_ke_login_saat_mengakses_bimbingan_skripsi(): void
    {
        $response = $this->get('/mahasiswa/bimbingan-skripsi');

        $response->assertRedirect('/login');
    }

    public function test_mahasiswa_dapat_mengakses_halaman_bimbingan_skripsi(): void
    {
        $user = User::factory()->make();

        $response = $this->actingAs($user)->get('/mahasiswa/bimbingan-skripsi');

        $response->assertStatus(200);
        $response->assertSee('Bimbingan Skripsi');
        $response->assertSee('Dr. Ir. Teuku Muhammad, M.T.');
        $response->assertSee('Tabel Bimbingan Skripsi');
        $response->assertSee('data-wa-url="https://wa.me/6283820870585?text=', false);
        $response->assertSee('data-wa-gateway="0"', false);
        $response->assertDontSee('Feedback & Catatan Dosen Pembimbing', false);
        $response->assertDontSee('Progres BAB Skripsi');
    }

    public function test_remind_dosen_mengembalikan_url_whatsapp_saat_gateway_belum_dikonfigurasi(): void
    {
        config([
            'simbim.whatsapp.test_number' => '083820870585',
            'simbim.whatsapp.api_url' => null,
            'simbim.whatsapp.api_token' => null,
        ]);

        $dosen = User::factory()->create(['role' => 'dosen']);
        $mahasiswa = User::factory()->create(['role' => 'mahasiswa']);
        SkripsiDokumen::create([
            'mahasiswa_id' => $mahasiswa->id,
            'dosen_pembimbing_id' => $dosen->id,
            'judul_skripsi' => 'Implementasi Sistem Bimbingan Terpadu',
            'bab_aktif' => 'BAB III',
            'nama_file' => 'draft_bab3.pdf',
            'status_draf' => 'Bimbingan Terjadwal',
        ]);

        $response = $this->actingAs($mahasiswa)->postJson(route('mahasiswa.bimbingan-skripsi.remind'));

        $response->assertOk()
            ->assertJson([
                'notified' => true,
                'whatsapp_number' => '6283820870585',
                'gateway_configured' => false,
                'gateway_sent' => false,
            ]);

        $this->assertStringStartsWith('https://wa.me/6283820870585?text=', (string) $response->json('whatsapp_url'));
    }

    public function test_remind_dosen_mengirim_ke_whatsapp_gateway_saat_dikonfigurasi(): void
    {
        config([
            'simbim.whatsapp.test_number' => '083820870585',
            'simbim.whatsapp.api_url' => 'https://api.fonnte.com/send',
            'simbim.whatsapp.api_token' => 'token-uji-123',
        ]);

        Http::fake([
            'https://api.fonnte.com/send' => Http::response(['status' => true], 200),
        ]);

        $dosen = User::factory()->create(['role' => 'dosen']);
        $mahasiswa = User::factory()->create(['role' => 'mahasiswa']);
        SkripsiDokumen::create([
            'mahasiswa_id' => $mahasiswa->id,
            'dosen_pembimbing_id' => $dosen->id,
            'judul_skripsi' => 'Implementasi Sistem Bimbingan Terpadu',
            'bab_aktif' => 'BAB III',
            'nama_file' => 'draft_bab3.pdf',
            'status_draf' => 'Bimbingan Terjadwal',
        ]);

        $response = $this->actingAs($mahasiswa)->postJson(route('mahasiswa.bimbingan-skripsi.remind'));

        $response->assertOk()
            ->assertJson([
                'notified' => true,
                'whatsapp_number' => '6283820870585',
                'gateway_configured' => true,
                'gateway_sent' => true,
            ]);

        Http::assertSent(function ($request): bool {
            return $request->url() === 'https://api.fonnte.com/send'
                && $request->hasHeader('Authorization', 'token-uji-123')
                && ($request->data()['target'] ?? null) === '6283820870585'
                && str_contains((string) ($request->data()['message'] ?? ''), 'BAB III');
        });
    }

    public function test_remind_dosen_menangani_status_false_dari_fonnte_gateway(): void
    {
        config([
            'simbim.whatsapp.test_number' => '083820870585',
            'simbim.whatsapp.api_url' => 'https://api.fonnte.com/send',
            'simbim.whatsapp.api_token' => 'token-invalid',
        ]);

        Http::fake([
            'https://api.fonnte.com/send' => Http::response(['status' => false, 'reason' => 'invalid token'], 200),
        ]);

        $dosen = User::factory()->create(['role' => 'dosen']);
        $mahasiswa = User::factory()->create(['role' => 'mahasiswa']);
        SkripsiDokumen::create([
            'mahasiswa_id' => $mahasiswa->id,
            'dosen_pembimbing_id' => $dosen->id,
            'judul_skripsi' => 'Implementasi Sistem Bimbingan Terpadu',
            'bab_aktif' => 'BAB III',
            'nama_file' => 'draft_bab3.pdf',
            'status_draf' => 'Bimbingan Terjadwal',
        ]);

        $response = $this->actingAs($mahasiswa)->postJson(route('mahasiswa.bimbingan-skripsi.remind'));

        $response->assertOk()
            ->assertJson([
                'notified' => true,
                'whatsapp_number' => '6283820870585',
                'gateway_configured' => true,
                'gateway_sent' => false,
                'gateway_error' => 'invalid token',
            ]);
    }
}
