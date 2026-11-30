<?php

namespace Tests\Feature\Admin;

use App\Models\ApiToken;
use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Tests\TestCase;

class ApiTokenManagementTest extends TestCase
{
    use DatabaseTransactions;

    public function test_hanya_admin_yang_dapat_mengakses_manajemen_token_api(): void
    {
        $this->get(route('admin.api-keys.index'))
            ->assertRedirect('/login');

        $dosen = User::factory()->dosen()->create();
        $mahasiswa = User::factory()->mahasiswa()->create();

        $this->actingAs($dosen)
            ->get(route('admin.api-keys.index'))
            ->assertRedirect(route('dosen.beranda'));

        $this->actingAs($mahasiswa)
            ->get(route('admin.api-keys.index'))
            ->assertRedirect(route('mahasiswa.beranda'));
    }

    public function test_admin_dapat_membuat_token_dan_menggunakannya_untuk_mengakses_api(): void
    {
        config(['simbim.api.token' => '']);

        $admin = User::factory()->admin()->create();

        $this->actingAs($admin)
            ->get(route('admin.api-keys.index'))
            ->assertOk()
            ->assertSee('Manajemen API Key');

        $response = $this->actingAs($admin)
            ->post(route('admin.api-keys.store'), [
                'name' => 'Sistem Informasi Kearsipan Prodi',
            ]);

        $response->assertRedirect(route('admin.api-keys.index'));
        $response->assertSessionHas('new_api_token');

        $flashed = session('new_api_token');
        $plainTextToken = $flashed['token'];

        $this->assertStringStartsWith('simbim_', $plainTextToken);

        $storedToken = ApiToken::query()->where('name', 'Sistem Informasi Kearsipan Prodi')->firstOrFail();
        $this->assertSame(hash('sha256', $plainTextToken), $storedToken->token_hash);
        $this->assertNotSame($plainTextToken, $storedToken->token_hash);
        $this->assertNull($storedToken->last_used_at);

        $this->withToken($plainTextToken)
            ->getJson(route('api.v1.dokumen-skripsi.index'))
            ->assertOk();

        $this->assertNotNull($storedToken->fresh()->last_used_at);
    }

    public function test_token_yang_dicabut_atau_kedaluwarsa_ditolak_oleh_api(): void
    {
        config(['simbim.api.token' => '']);

        $admin = User::factory()->admin()->create();

        ['apiToken' => $activeToken, 'plainTextToken' => $plainActive] = ApiToken::generate(
            name: 'Kearsipan Aktif',
            createdBy: $admin->id,
        );

        ['apiToken' => $revokedToken, 'plainTextToken' => $plainRevoked] = ApiToken::generate(
            name: 'Kearsipan Akan Dicabut',
            createdBy: $admin->id,
        );

        ['plainTextToken' => $plainExpired] = ApiToken::generate(
            name: 'Kearsipan Kedaluwarsa',
            createdBy: $admin->id,
            expiresAt: now()->subDay(),
        );

        $this->actingAs($admin)
            ->patch(route('admin.api-keys.revoke', $revokedToken))
            ->assertRedirect(route('admin.api-keys.index'));

        $this->assertFalse($revokedToken->fresh()->is_active);
        $this->assertNotNull($revokedToken->fresh()->revoked_at);

        $this->withToken($plainActive)
            ->getJson(route('api.v1.bimbingan-akademik.index'))
            ->assertOk();

        $this->withToken($plainRevoked)
            ->getJson(route('api.v1.bimbingan-akademik.index'))
            ->assertUnauthorized();

        $this->withToken($plainExpired)
            ->getJson(route('api.v1.bimbingan-akademik.index'))
            ->assertUnauthorized();

        $this->actingAs($admin)
            ->delete(route('admin.api-keys.destroy', $activeToken))
            ->assertRedirect(route('admin.api-keys.index'));

        $this->assertDatabaseMissing('api_tokens', ['id' => $activeToken->id]);
    }

    public function test_validasi_pembuatan_token_menolak_nama_kosong_dan_tanggal_lampau(): void
    {
        $admin = User::factory()->admin()->create();

        $this->actingAs($admin)
            ->post(route('admin.api-keys.store'), [
                'name' => '',
                'expires_at' => now()->subDay()->toDateString(),
            ])
            ->assertSessionHasErrors(['name', 'expires_at']);
    }
}
