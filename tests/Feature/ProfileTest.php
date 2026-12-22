<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class ProfileTest extends TestCase
{
    use DatabaseTransactions;

    public function test_profile_edit_page_can_be_rendered(): void
    {
        $user = User::factory()->create([
            'name' => 'Budi Santoso',
            'email' => 'budi_profile_test@gmail.com',
            'nim' => '2108107010099',
            'program_studi' => 'Pendidikan Sistem dan Teknologi Informasi (PSTI)',
        ]);

        $response = $this->actingAs($user)->get('/profile/edit');

        $response->assertStatus(200);
        $response->assertSee('Pengaturan Profil Pengguna');
        $response->assertSee('Budi Santoso');
        $response->assertSee('2108107010099');
    }

    public function test_profile_edit_page_can_be_rendered_for_dewan_skripsi(): void
    {
        $dewan = User::where('email', 'dewanskripsi@gmail.com')->first()
            ?? User::factory()->dewanSkripsi()->create([
                'name' => 'Dewan Skripsi',
                'email' => 'dewanskripsi@gmail.com',
            ]);

        $response = $this->actingAs($dewan)->get('/profile/edit');

        $response->assertStatus(200);
        $response->assertSee('Pengaturan Profil Pengguna');
        $response->assertSee('Dewan Skripsi');
        $response->assertSee('Portal Dewan Skripsi');
    }

    public function test_profile_edit_page_can_be_rendered_for_dosen(): void
    {
        $dosen = User::factory()->dosen()->create([
            'name' => 'Dr. Dosen Tester, M.Kom.',
        ]);

        $response = $this->actingAs($dosen)->get('/profile/edit');

        $response->assertStatus(200);
        $response->assertSee('Pengaturan Profil Pengguna');
        $response->assertSee('Dr. Dosen Tester, M.Kom.');
    }

    public function test_profile_edit_page_can_be_rendered_for_admin(): void
    {
        $admin = User::factory()->admin()->create([
            'name' => 'Admin Tester SIMBIM',
        ]);

        $response = $this->actingAs($admin)->get('/profile/edit');

        $response->assertStatus(200);
        $response->assertSee('Pengaturan Profil Pengguna');
        $response->assertSee('Admin Tester SIMBIM');
    }

    public function test_profile_edit_page_can_be_rendered_for_gkm(): void
    {
        $gkm = User::factory()->gkm()->create([
            'name' => 'GKM Tester SIMBIM',
        ]);

        $response = $this->actingAs($gkm)->get('/profile/edit');

        $response->assertStatus(200);
        $response->assertSee('Pengaturan Profil Pengguna');
        $response->assertSee('GKM Tester SIMBIM');
    }

    public function test_profile_information_can_be_updated(): void
    {
        $user = User::factory()->create([
            'name' => 'Budi Lama',
            'email' => 'budi.lama.test@gmail.com',
            'nim' => '2108107099001',
            'program_studi' => 'PSTI',
        ]);

        $response = $this->actingAs($user)->put('/profile/update', [
            'name' => 'Budi Baru',
            'email' => 'budi.baru.test@gmail.com',
            'nim' => '2108107099002',
            'program_studi' => 'Pendidikan Sistem dan Teknologi Informasi',
        ]);

        $response->assertRedirect(route('profile.edit'));
        $response->assertSessionHas('success');

        $user->refresh();
        $this->assertSame('Budi Baru', $user->name);
        $this->assertSame('budi.baru.test@gmail.com', $user->email);
        $this->assertSame('2108107099002', $user->nomor_induk);
        $this->assertSame('Pendidikan Sistem dan Teknologi Informasi', $user->program_studi);
    }

    public function test_dewan_skripsi_profile_information_can_be_updated(): void
    {
        $dewan = User::factory()->dewanSkripsi()->create([
            'name' => 'Dewan Lama',
            'email' => 'dewan.lama.test@gmail.com',
            'nomor_induk' => '198001012005011999',
            'program_studi' => 'PSTI',
        ]);

        $response = $this->actingAs($dewan)->put('/profile/update', [
            'name' => 'Dewan Baru Terupdate',
            'email' => 'dewan.baru.test@gmail.com',
            'nip' => '198001012005011999',
            'program_studi' => 'PSTI UPI',
        ]);

        $response->assertRedirect(route('profile.edit'));
        $response->assertSessionHas('success');

        $dewan->refresh();
        $this->assertSame('Dewan Baru Terupdate', $dewan->name);
        $this->assertSame('dewan.baru.test@gmail.com', $dewan->email);
    }

    public function test_profile_photo_can_be_uploaded_and_stored(): void
    {
        Storage::fake('public');

        $user = User::factory()->create();

        $tinyPng = base64_decode('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAYAAAAfFcSJAAAADUlEQVR42mNk+M9QDwADhgGAWjR9awAAAABJRU5ErkJggg==');
        $file = UploadedFile::fake()->createWithContent('profil.png', $tinyPng);

        $response = $this->actingAs($user)->put('/profile/update', [
            'name' => $user->name,
            'email' => $user->email,
            'nim' => '2108107010005',
            'program_studi' => 'PSTI',
            'foto_profil' => $file,
        ]);

        $response->assertRedirect(route('profile.edit'));
        $response->assertSessionHas('success');

        $user->refresh();
        $this->assertNotNull($user->foto_profil);
        Storage::disk('public')->assertExists($user->foto_profil);

        $this->actingAs($user)
            ->get($user->avatar_url)
            ->assertStatus(200);
    }

    public function test_profile_update_requires_valid_data(): void
    {
        $user = User::factory()->create();

        $response = $this->actingAs($user)->put('/profile/update', [
            'name' => '',
            'email' => 'invalid-email',
            'nim' => '',
            'program_studi' => '',
        ]);

        $response->assertSessionHasErrors(['name', 'email', 'nim', 'program_studi']);
    }

    public function test_tamu_tidak_dapat_mengakses_halaman_edit_profil(): void
    {
        $response = $this->get('/profile/edit');

        $response->assertRedirect('/login');
    }

    public function test_updated_profile_and_avatar_are_reflected_on_all_role_dashboards(): void
    {
        Storage::fake('public');

        $roles = [
            [
                'factory' => fn () => User::factory()->create(['email' => 'sync_mhs@gmail.com']),
                'payload' => [
                    'name' => 'Mahasiswa Sinkron Baru',
                    'email' => 'sync_mhs@gmail.com',
                    'nim' => '2208107010999',
                    'program_studi' => 'Teknik Informatika PSTI',
                    'angkatan' => '2022',
                ],
                'dashboard' => 'mahasiswa.beranda',
                'extra_assert' => 'Teknik Informatika PSTI',
            ],
            [
                'factory' => fn () => User::factory()->dosen()->create(['email' => 'sync_dosen@gmail.com']),
                'payload' => [
                    'name' => 'Dr. Dosen Sinkron Baru',
                    'email' => 'sync_dosen@gmail.com',
                    'nip' => '198501012010121999',
                    'program_studi' => 'PSTI Kampus Cibiru',
                    'bidang_kepakaran' => 'Machine Learning & Cloud',
                ],
                'dashboard' => 'dosen.beranda',
                'extra_assert' => 'Machine Learning & Cloud',
            ],
            [
                'factory' => fn () => User::factory()->dewanSkripsi()->create(['email' => 'sync_dewan@gmail.com']),
                'payload' => [
                    'name' => 'Dewan Sinkron Baru',
                    'email' => 'sync_dewan@gmail.com',
                    'nip' => '197801012005011999',
                    'program_studi' => 'PSTI UPI Terpadu',
                    'bidang_kepakaran' => 'Data Engineering',
                ],
                'dashboard' => 'dewan-skripsi.beranda',
                'extra_assert' => 'PSTI UPI Terpadu',
            ],
            [
                'factory' => fn () => User::factory()->gkm()->create(['email' => 'sync_gkm@gmail.com']),
                'payload' => [
                    'name' => 'GKM Sinkron Baru',
                    'email' => 'sync_gkm@gmail.com',
                    'nip' => '198201012008121999',
                    'program_studi' => 'Penjaminan Mutu PSTI',
                ],
                'dashboard' => 'gkm.beranda',
                'extra_assert' => 'Penjaminan Mutu PSTI',
            ],
            [
                'factory' => fn () => User::factory()->admin()->create(['email' => 'sync_admin@gmail.com']),
                'payload' => [
                    'name' => 'Admin Sinkron Baru',
                    'email' => 'sync_admin@gmail.com',
                    'nomor_induk' => 'ADM999',
                    'program_studi' => 'Administrasi PSTI',
                ],
                'dashboard' => 'admin.beranda',
                'extra_assert' => 'Administrasi PSTI',
            ],
            [
                'factory' => fn () => User::factory()->superAdmin()->create(['email' => 'sync_kaprodi@gmail.com']),
                'payload' => [
                    'name' => 'Kaprodi Sinkron Baru',
                    'email' => 'sync_kaprodi@gmail.com',
                    'nip' => 'KAPRODI999',
                    'program_studi' => 'Program Studi PSTI UPI',
                ],
                'dashboard' => 'super-admin.beranda',
                'extra_assert' => 'Program Studi PSTI UPI',
            ],
        ];

        foreach ($roles as $case) {
            $user = ($case['factory'])();
            $tinyPng = base64_decode('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAYAAAAfFcSJAAAADUlEQVR42mNk+M9QDwADhgGAWjR9awAAAABJRU5ErkJggg==');
            $file = UploadedFile::fake()->createWithContent("avatar_{$user->role}.png", $tinyPng);

            $updateResponse = $this->actingAs($user)
                ->followingRedirects()
                ->put(route('profile.update'), array_merge($case['payload'], [
                    'foto_profil' => $file,
                ]));

            $updateResponse->assertStatus(200);
            $updateResponse->assertSee('Data profil Anda berhasil diperbarui!');

            $user->refresh();
            $this->assertNotNull($user->foto_profil);

            $dashResponse = $this->actingAs($user)->get(route($case['dashboard']));
            $dashResponse->assertStatus(200);
            $dashResponse->assertSee($case['payload']['name']);
            $dashResponse->assertSee($case['extra_assert']);
            $dashResponse->assertSee($user->foto_profil);
        }
    }
}
