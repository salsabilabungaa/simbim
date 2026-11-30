<?php

namespace Tests\Feature\Api\V1;

use App\Models\ApiToken;
use App\Models\KonsultasiAkademik;
use App\Models\PerwalianMahasiswa;
use App\Models\Skripsi;
use App\Models\SkripsiDiskusiPesan;
use App\Models\SkripsiDokumen;
use App\Models\SkripsiDokumenKomentar;
use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class IntegrasiKearsipanApiTest extends TestCase
{
    use DatabaseTransactions;

    private const TEST_TOKEN = 'test-kearsipan-secret-token-123';

    protected function setUp(): void
    {
        parent::setUp();

        config(['simbim.api.token' => self::TEST_TOKEN]);
    }

    public function test_api_menolak_permintaan_tanpa_token_atau_token_salah(): void
    {
        $this->getJson(route('api.v1.bimbingan-akademik.index'))
            ->assertUnauthorized()
            ->assertJsonStructure(['message']);

        $this->withToken('token-salah')
            ->getJson(route('api.v1.bimbingan-skripsi.index'))
            ->assertUnauthorized()
            ->assertJsonStructure(['message']);
    }

    public function test_api_mengembalikan_503_jika_token_belum_dikonfigurasi(): void
    {
        config(['simbim.api.token' => '']);
        ApiToken::query()->delete();

        $this->withToken(self::TEST_TOKEN)
            ->getJson(route('api.v1.dokumen-skripsi.index'))
            ->assertServiceUnavailable()
            ->assertJsonStructure(['message']);
    }

    public function test_api_menerima_bearer_token_dan_header_x_api_key(): void
    {
        $this->withToken(self::TEST_TOKEN)
            ->getJson(route('api.v1.bimbingan-akademik.index'))
            ->assertOk();

        $this->withHeader('X-API-Key', self::TEST_TOKEN)
            ->getJson(route('api.v1.bimbingan-akademik.index'))
            ->assertOk();
    }

    public function test_bimbingan_akademik_mengembalikan_semua_data_database_dan_mendukung_filter(): void
    {
        $baselineTotal = KonsultasiAkademik::count();

        $dosenWali = User::factory()->dosen()->create([
            'name' => 'Dr. Dosen Wali API',
            'nomor_induk' => '198001012010121099',
        ]);
        $mahasiswa = User::factory()->mahasiswa()->create([
            'name' => 'Mahasiswa Uji API Akademik',
            'nomor_induk' => '2209990001',
        ]);

        $perwalian = PerwalianMahasiswa::factory()->create([
            'mahasiswa_id' => $mahasiswa->id,
            'dosen_wali_id' => $dosenWali->id,
            'angkatan' => '2022',
            'tahun_akademik' => 'Ganjil 2026/2027',
        ]);

        $konsultasiSelesai = KonsultasiAkademik::factory()->create([
            'perwalian_mahasiswa_id' => $perwalian->id,
            'mahasiswa_id' => $mahasiswa->id,
            'dosen_wali_id' => $dosenWali->id,
            'tahun_akademik' => 'Ganjil 2026/2027',
            'topik' => 'Persetujuan KRS API Uji',
            'status_sesi' => 'Selesai',
        ]);

        $konsultasiProses = KonsultasiAkademik::factory()->create([
            'perwalian_mahasiswa_id' => $perwalian->id,
            'mahasiswa_id' => $mahasiswa->id,
            'dosen_wali_id' => $dosenWali->id,
            'tahun_akademik' => 'Ganjil 2026/2027',
            'topik' => 'Tindak Lanjut SKS API Uji',
            'status_sesi' => 'Perlu Tindak Lanjut',
        ]);

        $this->withToken(self::TEST_TOKEN)
            ->getJson(route('api.v1.bimbingan-akademik.index'))
            ->assertOk()
            ->assertJsonPath('meta.total', $baselineTotal + 2);

        $this->withToken(self::TEST_TOKEN)
            ->getJson(route('api.v1.bimbingan-akademik.index', [
                'nim' => '2209990001',
                'nip' => '198001012010121099',
                'status_sesi' => 'Perlu Tindak Lanjut',
            ]))
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.id', $konsultasiProses->id)
            ->assertJsonPath('data.0.mahasiswa.nim', '2209990001')
            ->assertJsonPath('data.0.dosen_wali.nip', '198001012010121099')
            ->assertJsonPath('data.0.perwalian.angkatan', '2022');

        $this->withToken(self::TEST_TOKEN)
            ->getJson(route('api.v1.bimbingan-akademik.show', $konsultasiSelesai))
            ->assertOk()
            ->assertJsonPath('data.id', $konsultasiSelesai->id)
            ->assertJsonPath('data.topik', 'Persetujuan KRS API Uji');
    }

    public function test_bimbingan_skripsi_mengembalikan_semua_data_dan_detail_komentar_diskusi(): void
    {
        $baselineTotal = SkripsiDokumen::count();

        $dosen = User::factory()->dosen()->create([
            'name' => 'Dr. Pembimbing API',
            'nomor_induk' => '198505052012121088',
        ]);
        $mahasiswa = User::factory()->mahasiswa()->create([
            'name' => 'Mahasiswa Skripsi API',
            'nomor_induk' => '2209990002',
        ]);

        Skripsi::query()->create([
            'mahasiswa_id' => $mahasiswa->id,
            'judul' => 'Sistem Kearsipan Terintegrasi API',
            'bidang_minat' => 'Rekayasa Perangkat Lunak',
            'tahap' => 'bimbingan',
            'pembimbing_1_id' => $dosen->id,
            'total_bimbingan' => 6,
            'acc_pembimbing' => false,
        ]);

        $dokumen = SkripsiDokumen::factory()->create([
            'mahasiswa_id' => $mahasiswa->id,
            'dosen_pembimbing_id' => $dosen->id,
            'judul_skripsi' => 'Sistem Kearsipan Terintegrasi API',
            'bab_aktif' => 'BAB III - Metodologi',
            'progres_persen' => 45,
            'status_draf' => 'Revisi Diperlukan',
            'jumlah_sesi' => 6,
        ]);

        SkripsiDokumenKomentar::factory()->create([
            'skripsi_dokumen_id' => $dokumen->id,
            'user_id' => $dosen->id,
            'isi_komentar' => 'Perbaiki diagram arsitektur REST API.',
        ]);

        SkripsiDiskusiPesan::factory()->create([
            'skripsi_dokumen_id' => $dokumen->id,
            'user_id' => $mahasiswa->id,
            'pesan' => 'Siap Pak, segera saya revisi.',
        ]);

        $this->withToken(self::TEST_TOKEN)
            ->getJson(route('api.v1.bimbingan-skripsi.index'))
            ->assertOk()
            ->assertJsonPath('meta.total', $baselineTotal + 1);

        $this->withToken(self::TEST_TOKEN)
            ->getJson(route('api.v1.bimbingan-skripsi.index', ['nim' => '2209990002']))
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.id', $dokumen->id)
            ->assertJsonPath('data.0.progres_persen', 45)
            ->assertJsonPath('data.0.komentar_count', 1)
            ->assertJsonPath('data.0.diskusi_count', 1)
            ->assertJsonPath('data.0.skripsi.tahap', 'bimbingan');

        $this->withToken(self::TEST_TOKEN)
            ->getJson(route('api.v1.bimbingan-skripsi.show', $dokumen))
            ->assertOk()
            ->assertJsonPath('data.id', $dokumen->id)
            ->assertJsonCount(1, 'data.komentar')
            ->assertJsonPath('data.komentar.0.isi_komentar', 'Perbaiki diagram arsitektur REST API.')
            ->assertJsonCount(1, 'data.diskusi')
            ->assertJsonPath('data.diskusi.0.pesan', 'Siap Pak, segera saya revisi.');
    }

    public function test_dokumen_skripsi_mendukung_metadata_download_preview_dan_404_jika_file_kosong(): void
    {
        Storage::fake('local');

        $dosen = User::factory()->dosen()->create();
        $mahasiswa = User::factory()->mahasiswa()->create([
            'nomor_induk' => '2209990003',
        ]);

        $filePath = 'skripsi/naskah-uji-api.pdf';
        Storage::disk('local')->put($filePath, '%PDF-1.4 isi-file-skripsi-uji');

        $dokumenDenganFile = SkripsiDokumen::factory()->create([
            'mahasiswa_id' => $mahasiswa->id,
            'dosen_pembimbing_id' => $dosen->id,
            'judul_skripsi' => 'Skripsi Dengan File Fisik',
            'nama_file' => 'Naskah_Final_Uji.pdf',
            'file_path' => $filePath,
            'konten_naskah' => 'Ringkasan isi naskah uji.',
        ]);

        $dokumenTanpaFile = SkripsiDokumen::factory()->create([
            'mahasiswa_id' => $mahasiswa->id,
            'dosen_pembimbing_id' => $dosen->id,
            'judul_skripsi' => 'Skripsi Tanpa File Fisik',
            'nama_file' => 'Belum_Upload.pdf',
            'file_path' => null,
        ]);

        $indexResponse = $this->withToken(self::TEST_TOKEN)
            ->getJson(route('api.v1.dokumen-skripsi.index', ['nim' => '2209990003']))
            ->assertOk()
            ->assertJsonCount(2, 'data');

        $items = collect($indexResponse->json('data'))->keyBy('id');

        $this->assertTrue($items[$dokumenDenganFile->id]['file_tersedia']);
        $this->assertGreaterThan(0, $items[$dokumenDenganFile->id]['ukuran_bytes']);
        $this->assertArrayNotHasKey('konten_naskah', $items[$dokumenDenganFile->id]);

        $this->assertFalse($items[$dokumenTanpaFile->id]['file_tersedia']);
        $this->assertNull($items[$dokumenTanpaFile->id]['ukuran_bytes']);

        $this->withToken(self::TEST_TOKEN)
            ->getJson(route('api.v1.dokumen-skripsi.show', $dokumenDenganFile))
            ->assertOk()
            ->assertJsonPath('data.konten_naskah', 'Ringkasan isi naskah uji.')
            ->assertJsonPath('data.file_tersedia', true);

        $downloadResponse = $this->withToken(self::TEST_TOKEN)
            ->get(route('api.v1.dokumen-skripsi.download', $dokumenDenganFile))
            ->assertOk();
        $this->assertStringContainsString('attachment', (string) $downloadResponse->headers->get('content-disposition'));
        $this->assertStringContainsString('Naskah_Final_Uji.pdf', (string) $downloadResponse->headers->get('content-disposition'));

        $previewResponse = $this->withToken(self::TEST_TOKEN)
            ->get(route('api.v1.dokumen-skripsi.preview', $dokumenDenganFile))
            ->assertOk();
        $this->assertStringContainsString('inline', (string) $previewResponse->headers->get('content-disposition'));

        $this->withToken(self::TEST_TOKEN)
            ->getJson(route('api.v1.dokumen-skripsi.download', $dokumenTanpaFile))
            ->assertNotFound()
            ->assertJsonPath('message', 'File dokumen skripsi tidak ditemukan.');

        $this->withToken(self::TEST_TOKEN)
            ->getJson(route('api.v1.dokumen-skripsi.preview', $dokumenTanpaFile))
            ->assertNotFound()
            ->assertJsonPath('message', 'File dokumen skripsi tidak ditemukan.');
    }
}
