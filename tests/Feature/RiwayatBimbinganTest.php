<?php

namespace Tests\Feature;

use App\Models\KonsultasiAkademik;
use App\Models\PerwalianMahasiswa;
use App\Models\SkripsiDokumen;
use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\Storage;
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

    public function test_dokumentasi_webcam_dan_pengingat_dosen_tersimpan_ke_database(): void
    {
        Storage::fake('local');

        $dosenWali = User::factory()->dosen()->create(['name' => 'Dr. Wali Persist']);
        $dosenPembimbing = User::factory()->dosen()->create(['name' => 'Dr. Pembimbing Persist']);
        $mahasiswa = User::factory()->mahasiswa()->create([
            'name' => 'Rina Persist',
            'dosen_wali_id' => $dosenWali->id,
        ]);
        $mahasiswaLain = User::factory()->mahasiswa()->create();

        $perwalian = PerwalianMahasiswa::create([
            'mahasiswa_id' => $mahasiswa->id,
            'dosen_wali_id' => $dosenWali->id,
            'program_studi' => config('simbim.prodi'),
            'tahun_akademik' => 'Ganjil 2026/2027',
            'angkatan' => '2023',
            'semester_berjalan' => 5,
            'ipk' => 3.75,
            'sks_diambil' => 20,
            'status_perwalian' => 'selesai',
            'status_krs' => 'Disetujui',
        ]);

        $konsultasi = KonsultasiAkademik::create([
            'perwalian_mahasiswa_id' => $perwalian->id,
            'mahasiswa_id' => $mahasiswa->id,
            'dosen_wali_id' => $dosenWali->id,
            'program_studi' => config('simbim.prodi'),
            'tahun_akademik' => 'Ganjil 2026/2027',
            'tanggal_konsultasi' => now()->toDateString(),
            'waktu_konsultasi' => '10:00 - 11:00 WIB',
            'metode' => 'Luring',
            'topik' => 'Konsultasi KRS Terjadwal',
            'catatan_dosen_wali' => 'Sudah disetujui.',
            'status_sesi' => 'Selesai',
        ]);

        $dokumen = SkripsiDokumen::create([
            'mahasiswa_id' => $mahasiswa->id,
            'dosen_pembimbing_id' => $dosenPembimbing->id,
            'program_studi' => config('simbim.prodi'),
            'judul_skripsi' => 'Sistem Bimbingan Terintegrasi Database',
            'bab_aktif' => 'Bab III',
            'nama_file' => 'Bab3.txt',
            'versi' => 'v1.0',
            'progres_persen' => 60,
            'status_draf' => 'Siap Sidang Skripsi',
            'badge_status' => 'success',
            'jumlah_sesi' => 8,
        ]);

        $tinyPngBase64 = 'data:image/png;base64,iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAYAAAAfFcSJAAAADUlEQVR42mNk+M9QDwADhgGAWjR9awAAAABJRU5ErkJggg==';

        // 1. Upload foto dokumentasi akademik -> DB & storage
        $this->actingAs($mahasiswa)
            ->postJson(route('mahasiswa.bimbingan-akademik.dokumentasi', $konsultasi), [
                'foto_data' => $tinyPngBase64,
            ])
            ->assertStatus(200)
            ->assertJsonPath('foto_url', route('mahasiswa.bimbingan-akademik.foto', $konsultasi));

        $konsultasi->refresh();
        $this->assertNotNull($konsultasi->foto_dokumentasi);
        Storage::disk('local')->assertExists($konsultasi->foto_dokumentasi);

        $this->actingAs($mahasiswa)->get(route('mahasiswa.bimbingan-akademik.foto', $konsultasi))->assertStatus(200);
        $this->actingAs($dosenWali)->get(route('dosen.bimbingan.akademik.foto', $konsultasi))->assertStatus(200);
        $this->actingAs($mahasiswaLain)->get(route('mahasiswa.bimbingan-akademik.foto', $konsultasi))->assertStatus(403);

        // 2. Upload foto dokumentasi skripsi -> DB & storage
        $this->actingAs($mahasiswa)
            ->postJson(route('mahasiswa.bimbingan-skripsi.dokumentasi', $dokumen), [
                'foto_data' => $tinyPngBase64,
            ])
            ->assertStatus(200)
            ->assertJsonPath('foto_url', route('mahasiswa.bimbingan-skripsi.foto', $dokumen));

        $dokumen->refresh();
        $this->assertNotNull($dokumen->foto_dokumentasi);
        Storage::disk('local')->assertExists($dokumen->foto_dokumentasi);
        $this->actingAs($mahasiswa)->get(route('mahasiswa.bimbingan-skripsi.foto', $dokumen))->assertStatus(200);

        // 3. Riwayat Bimbingan sinkron dengan foto dari DB
        $this->actingAs($mahasiswa)
            ->get(route('mahasiswa.riwayat-bimbingan'))
            ->assertStatus(200)
            ->assertSee(route('mahasiswa.bimbingan-akademik.foto', $konsultasi))
            ->assertSee(route('mahasiswa.bimbingan-skripsi.foto', $dokumen));

        // 4. Remind Dosen Akademik & Skripsi tersimpan ke notifikasi_sistems
        $this->actingAs($mahasiswa)->postJson(route('mahasiswa.bimbingan-akademik.remind'))
            ->assertStatus(200)
            ->assertJsonPath('notified', true);
        $this->actingAs($mahasiswa)->postJson(route('mahasiswa.bimbingan-skripsi.remind'))
            ->assertStatus(200)
            ->assertJsonPath('notified', true);

        $this->assertDatabaseHas('notifikasi_sistems', [
            'user_id' => $dosenWali->id,
            'kategori' => 'bimbingan_akademik',
        ]);
        $this->assertDatabaseHas('notifikasi_sistems', [
            'user_id' => $dosenPembimbing->id,
            'kategori' => 'bimbingan_skripsi',
        ]);
    }

    public function test_unduh_pdf_riwayat_bimbingan_menyesuaikan_filter_aktif(): void
    {
        $user = User::factory()->make([
            'name' => 'Raka Filter PDF',
            'nomor_induk' => '2309876',
        ]);

        // Filter kategori = Akademik
        $resAkademik = $this->actingAs($user)->get(route('mahasiswa.riwayat-bimbingan.pdf', [
            'kategori' => 'Akademik',
        ]));
        $resAkademik->assertStatus(200);
        $resAkademik->assertHeader('Content-Type', 'application/pdf');
        $pdfAkademik = $resAkademik->getContent();
        $this->assertStringContainsString('Evaluasi Pengisian KRS Semester 7', $pdfAkademik);
        $this->assertStringNotContainsString('Review Flowchart', $pdfAkademik);

        // Filter kategori = Skripsi & status = ACC
        $resSkripsiAcc = $this->actingAs($user)->get(route('mahasiswa.riwayat-bimbingan.pdf', [
            'kategori' => 'Skripsi',
            'status' => 'ACC',
        ]));
        $resSkripsiAcc->assertStatus(200);
        $pdfAcc = $resSkripsiAcc->getContent();
        $this->assertStringContainsString('1 Sesi Terdaftar', $pdfAcc);
        $this->assertStringContainsString('Review Flowchart', $pdfAcc);
        $this->assertStringNotContainsString('Evaluasi Pengisian KRS Semester 7', $pdfAcc);

        // Filter search kata kunci spesifik yang tidak cocok
        $resNoMatch = $this->actingAs($user)->get(route('mahasiswa.riwayat-bimbingan.pdf', [
            'search' => 'TopikMustahilTidakAda',
        ]));
        $resNoMatch->assertStatus(200);
        $pdfEmpty = $resNoMatch->getContent();
        $this->assertStringContainsString('0 Sesi Terdaftar', $pdfEmpty);
        $this->assertStringContainsString('Belum ada data riwayat bimbingan tercatat.', $pdfEmpty);
    }
}
