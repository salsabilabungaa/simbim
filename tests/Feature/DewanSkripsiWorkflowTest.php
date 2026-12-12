<?php

namespace Tests\Feature;

use App\Models\ApiToken;
use App\Models\NotifikasiSistem;
use App\Models\Skripsi;
use App\Models\SkripsiDokumen;
use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\Gate;
use Tests\TestCase;

class DewanSkripsiWorkflowTest extends TestCase
{
    use DatabaseTransactions;

    protected User $dewan;

    protected function setUp(): void
    {
        parent::setUp();

        $this->dewan = User::factory()->dewanSkripsi()->create([
            'name' => 'Ketua Dewan Skripsi Uji',
            'email' => 'dewan_uji@gmail.com',
        ]);
    }

    public function test_seluruh_sembilan_menu_dewan_skripsi_dapat_diakses_dengan_sidebar_baru(): void
    {
        $routes = [
            route('dewan-skripsi.dashboard'),
            route('dewan-skripsi.kualifikasi.index'),
            route('dewan-skripsi.pembimbing.index'),
            route('dewan-skripsi.sempro.index'),
            route('dewan-skripsi.monitoring-bimbingan.index'),
            route('dewan-skripsi.kelayakan-sidang.index'),
            route('dewan-skripsi.jadwal-ujian.index'),
            route('dewan-skripsi.logbook.index'),
            route('dewan-skripsi.pusat-cetak.index'),
        ];

        foreach ($routes as $url) {
            $res = $this->actingAs($this->dewan)->get($url);
            $res->assertStatus(200);
            $res->assertSee('Uji Kualifikasi');
            $res->assertSee('Penetapan Pembimbing');
            $res->assertSee('Seminar Proposal (Sempro)');
            $res->assertSee('Monitoring Bimbingan');
            $res->assertSee('Kelayakan & Ujian Sidang');
            $res->assertSee('Jadwal Ujian');
            $res->assertSee('Logbook Bimbingan');
            $res->assertSee('Pusat Cetak & Arsip Evidence');
        }
    }

    public function test_keamanan_dewan_skripsi_dilarang_akses_gkm_dan_tidak_bisa_edit_review_dosen(): void
    {
        $dosen = User::factory()->dosen()->create();
        $mhs = User::factory()->mahasiswa()->create();
        $dok = SkripsiDokumen::create([
            'mahasiswa_id' => $mhs->id,
            'dosen_pembimbing_id' => $dosen->id,
            'judul_skripsi' => 'Uji Proteksi Anotasi',
            'bab_aktif' => 'Bab III',
            'jumlah_sesi' => 6,
            'status_draf' => 'Draf Sedang Direview',
        ]);

        // Dilarang mengakses GKM
        $this->actingAs($this->dewan)->get(route('gkm.beranda'))->assertRedirect(route('dewan-skripsi.beranda'));
        $this->actingAs($this->dewan)->get(route('gkm.riwayat-konsultasi'))->assertRedirect(route('dewan-skripsi.beranda'));

        // Dilarang memodifikasi catatan review / status dokumen milik Dosen
        $this->assertFalse(Gate::forUser($this->dewan)->allows('updateReview', $dok));
        $this->assertFalse(Gate::forUser($this->dewan)->allows('accessGkmPerwalian', Skripsi::class));

        $this->actingAs($this->dewan)->post(route('dosen.bimbingan.skripsi.komentar.store', $dok), [
            'isi_komentar' => 'Percobaan ubah oleh Dewan',
        ])->assertRedirect(route('dewan-skripsi.beranda'));

        $this->actingAs($this->dewan)->patch(route('dosen.bimbingan.skripsi.status.update', $dok), [
            'status_draf' => 'Siap Sidang Skripsi',
        ])->assertRedirect(route('dewan-skripsi.beranda'));
    }

    public function test_uji_kualifikasi_plotting_tiga_penguji_berbasis_kepakaran_dan_notifikasi(): void
    {
        $d1 = User::factory()->dosen()->create(['bidang_kepakaran' => 'Software Engineering & UI/UX']);
        $d2 = User::factory()->dosen()->create(['bidang_kepakaran' => 'Software Engineering & UI/UX']);
        $d3 = User::factory()->dosen()->create(['bidang_kepakaran' => 'Artificial Intelligence & NLP']);
        $mhs = User::factory()->mahasiswa()->create();

        $skripsi = Skripsi::create([
            'mahasiswa_id' => $mhs->id,
            'judul' => 'Rancangan Sistem Informasi Terdistribusi',
            'bidang_minat' => 'Software Engineering & UI/UX',
            'tahap' => 'Uji Kualifikasi',
            'status_kualifikasi' => 'Menunggu Plotting',
        ]);

        // Filter kepakaran tampil di halaman
        $this->actingAs($this->dewan)->get(route('dewan-skripsi.kualifikasi.index', ['kepakaran' => 'Software Engineering & UI/UX']))
            ->assertStatus(200)
            ->assertSee($d1->name);

        $res = $this->actingAs($this->dewan)->post(route('dewan-skripsi.kualifikasi.update', $skripsi), [
            'penguji_kualifikasi_ids' => [$d1->id, $d2->id, $d3->id],
            'jadwal_kualifikasi' => '2026-12-15 10:00:00',
            'ruangan_kualifikasi' => 'Ruang Kualifikasi 1',
            'status_kualifikasi' => 'Lolos',
        ]);

        $res->assertRedirect();
        $skripsi->refresh();
        $this->assertEquals('Lolos', $skripsi->status_kualifikasi);
        $this->assertEquals('Penyusunan Proposal', $skripsi->tahap);
        $this->assertCount(3, $skripsi->penguji_kualifikasi_ids);

        // Notifikasi otomatis terbuat ke Mahasiswa & Penguji
        $this->assertDatabaseHas('notifikasi_sistems', [
            'user_id' => $mhs->id,
            'kategori' => 'jadwal_ujian',
        ]);
        $this->assertDatabaseHas('notifikasi_sistems', [
            'user_id' => $d1->id,
            'kategori' => 'jadwal_ujian',
        ]);
    }

    public function test_penetapan_pembimbing_dan_generator_pdf_sk_pembimbing(): void
    {
        $pembimbing1 = User::factory()->dosen()->create(['bidang_kepakaran' => 'Software Engineering & UI/UX']);
        $pembimbing2 = User::factory()->dosen()->create(['bidang_kepakaran' => 'Pendidikan Teknologi Informasi']);
        $mhs = User::factory()->mahasiswa()->create(['name' => 'Mahasiswa Uji SK', 'nomor_induk' => '2208107001122']);

        $skripsi = Skripsi::create([
            'mahasiswa_id' => $mhs->id,
            'judul' => 'Sistem Manajemen Akademik PSTI',
            'bidang_minat' => 'Software Engineering & UI/UX',
            'tahap' => 'Penyusunan Proposal',
            'jalur_pembimbing' => 'usulan_mahasiswa',
            'usulan_pembimbing_1_id' => $pembimbing1->id,
            'status_persetujuan_usulan' => 'Disetujui Calon Dosen',
        ]);

        $dok = SkripsiDokumen::create([
            'mahasiswa_id' => $mhs->id,
            'judul_skripsi' => 'Draft Awal',
            'bab_aktif' => 'Bab I',
        ]);

        $this->actingAs($this->dewan)->post(route('dewan-skripsi.pembimbing.update', $skripsi), [
            'jalur_pembimbing' => 'usulan_mahasiswa',
            'pembimbing_1_id' => $pembimbing1->id,
            'pembimbing_2_id' => $pembimbing2->id,
        ])->assertRedirect();

        $skripsi->refresh();
        $dok->refresh();

        $this->assertEquals($pembimbing1->id, $skripsi->pembimbing_1_id);
        $this->assertNotNull($skripsi->nomor_sk_pembimbing);
        $this->assertEquals($pembimbing1->id, $dok->dosen_pembimbing_id);
        $this->assertDatabaseHas('notifikasi_sistems', [
            'user_id' => $mhs->id,
            'kategori' => 'sk_pembimbing',
        ]);

        $pdfRes = $this->actingAs($this->dewan)->get(route('dewan-skripsi.pembimbing.sk-pdf', $skripsi));
        $pdfRes->assertStatus(200);
        $pdfRes->assertHeader('content-type', 'application/pdf');
        $this->assertStringStartsWith('%PDF-1.4', (string) $pdfRes->getContent());
    }

    public function test_sempro_fix_menandai_siap_input_sias_dan_monitoring_12x_sinkron(): void
    {
        $dosen = User::factory()->dosen()->create();
        $pengujiIds = User::factory()->count(3)->dosen()->create()->pluck('id')->all();
        $mhs = User::factory()->mahasiswa()->create(['name' => 'Mahasiswa Sempro SIAS']);

        $skripsi = Skripsi::create([
            'mahasiswa_id' => $mhs->id,
            'judul' => 'Penerapan Learning Analytics Berbasis Web',
            'tahap' => 'Penyusunan Proposal',
            'pembimbing_1_id' => $dosen->id,
            'pembimbing_1_nama' => $dosen->name,
            'total_bimbingan' => 7,
        ]);

        $this->actingAs($this->dewan)->post(route('dewan-skripsi.sempro.update', $skripsi), [
            'penguji_sempro_ids' => $pengujiIds,
            'jadwal_sempro' => '2026-12-20 09:00:00',
            'ruangan_sempro' => 'Ruang Sempro 2',
            'status_sempro' => 'Fix/Disetujui',
        ])->assertRedirect();

        $skripsi->refresh();
        $this->assertTrue($skripsi->siap_input_sias);
        $this->assertEquals('Proses Bimbingan Aktif', $skripsi->tahap);

        // Cek indikator 7/12 Sesi Belum Memenuhi di monitoring bimbingan
        $this->actingAs($this->dewan)->get(route('dewan-skripsi.monitoring-bimbingan.index'))
            ->assertStatus(200)
            ->assertSee('7/12 Sesi')
            ->assertSee('Belum Memenuhi');

        // Dosen memperbarui status dokumen ke Siap Sidang Skripsi dengan 12 sesi -> otomatis sinkron ke Skripsi
        $dok = SkripsiDokumen::create([
            'mahasiswa_id' => $mhs->id,
            'dosen_pembimbing_id' => $dosen->id,
            'judul_skripsi' => $skripsi->judul,
            'bab_aktif' => 'Bab V',
            'jumlah_sesi' => 12,
        ]);

        $this->actingAs($dosen)->patch(route('dosen.bimbingan.skripsi.status.update', $dok), [
            'status_draf' => 'Siap Sidang Skripsi',
            'progres_persen' => 100,
        ])->assertRedirect();

        $skripsi->refresh();
        $this->assertTrue($skripsi->acc_pembimbing);
        $this->assertEquals(12, $skripsi->total_bimbingan);
        $this->assertTrue($skripsi->isMemenuhiBimbinganMinimum());
    }

    public function test_kelayakan_4_syarat_sidang_ptesol_dan_jalur_publish_artikel_bebas_revisi(): void
    {
        $mhs = User::factory()->mahasiswa()->create();
        $skripsi = Skripsi::create([
            'mahasiswa_id' => $mhs->id,
            'judul' => 'Artikel Jurnal SINTA 2 PSTI',
            'tahap' => 'Siap Sidang',
        ]);

        // PTESOL < 450 belum memenuhi, namun jalur artikel membebaskan wajib revisi pasca-sidang
        $this->actingAs($this->dewan)->post(route('dewan-skripsi.kelayakan-sidang.update', $skripsi), [
            'skor_ptesol' => 480,
            'sertifikat_kompetensi' => 'BNSP Web Dev',
            'sertifikat_kewirausahaan' => 'Digital Talent',
            'jalur_kelulusan' => 'artikel',
            'bukti_publish_artikel' => 'LoA_Sinta2.pdf',
            'syarat_sidang_terverifikasi_admin' => '1',
        ])->assertRedirect();

        $skripsi->refresh();
        $eval = $skripsi->evaluasiEmpatSyaratSidang();
        $this->assertTrue($eval['semua_terpenuhi']);
        $this->assertFalse($skripsi->wajib_revisi_pasca_sidang);
        $this->assertTrue($skripsi->syarat_sidang_terverifikasi_admin);
    }

    public function test_jadwal_ujian_terpadu_dan_pusat_cetak_pdf_excel_dengan_qr_dan_api_akreditasi(): void
    {
        $dosen = User::factory()->dosen()->create(['bidang_kepakaran' => 'Data Science & Sistem Informasi']);
        $mhs = User::factory()->mahasiswa()->create(['name' => 'Mahasiswa Pusat Cetak', 'nomor_induk' => '2108107088899']);

        $skripsi = Skripsi::create([
            'mahasiswa_id' => $mhs->id,
            'judul' => 'Analisis Data Logbook Akreditasi PSTI',
            'tahun_akademik' => '2026/2027',
            'angkatan' => '2021',
            'tahap' => 'Proses Bimbingan Aktif',
            'pembimbing_1_id' => $dosen->id,
            'pembimbing_1_nama' => $dosen->name,
            'nomor_sk_pembimbing' => 'SK-PB/PSTI-PWK/2026/0999',
            'total_bimbingan' => 13,
            'acc_pembimbing' => true,
        ]);

        // Tambah jadwal via Jadwal Ujian Terpadu
        $this->actingAs($this->dewan)->post(route('dewan-skripsi.jadwal-ujian.store'), [
            'skripsi_id' => $skripsi->id,
            'jenis_ujian' => 'sidang',
            'jadwal_waktu' => '2026-12-28 09:00:00',
            'ruangan' => 'Ruang Sidang 1 Purwakarta',
            'metode' => 'Offline / Luring',
            'penguji_ids' => [$dosen->id],
        ])->assertRedirect();

        $this->assertGreaterThanOrEqual(1, NotifikasiSistem::where('user_id', $mhs->id)->count());

        // Pusat Cetak Preview HTML (Kop UPI Purwakarta + QR SVG + Foto)
        $previewRes = $this->actingAs($this->dewan)->get(route('dewan-skripsi.pusat-cetak.index', [
            'report_type' => 'logbook_mahasiswa',
            'mahasiswa_id' => $mhs->id,
            'include_cover' => 1,
            'include_qr' => 1,
            'include_photos' => 1,
        ]));
        $previewRes->assertStatus(200);
        $previewRes->assertSee('UNIVERSITAS PENDIDIKAN INDONESIA KAMPUS PURWAKARTA');
        $previewRes->assertSee('Mahasiswa Pusat Cetak');
        $previewRes->assertSee('QR Validasi Digital');
        $previewRes->assertSee('<svg', false);

        // Unduh PDF
        $pdfRes = $this->actingAs($this->dewan)->get(route('dewan-skripsi.pusat-cetak.pdf', [
            'report_type' => 'logbook_massal',
            'tahun_akademik' => '2026/2027',
            'include_cover' => 1,
            'include_qr' => 1,
            'include_photos' => 1,
        ]));
        $pdfRes->assertStatus(200);
        $pdfRes->assertHeader('content-type', 'application/pdf');
        $this->assertStringStartsWith('%PDF-1.4', (string) $pdfRes->getContent());

        // Ekspor Excel (.xlsx)
        $xlsxRes = $this->actingAs($this->dewan)->get(route('dewan-skripsi.pusat-cetak.excel', [
            'report_type' => 'logbook_massal',
        ]));
        $xlsxRes->assertStatus(200);
        $this->assertStringStartsWith('PK', (string) $xlsxRes->getContent());

        // Admin API Akreditasi Sync + API V1 Filter Mingguan & Pengesahan
        $admin = User::factory()->admin()->create();
        $token = ApiToken::generate('Akreditasi Sync Test', $admin->id);
        SkripsiDokumen::create([
            'mahasiswa_id' => $mhs->id,
            'dosen_pembimbing_id' => $dosen->id,
            'judul_skripsi' => $skripsi->judul,
            'bab_aktif' => 'Bab V',
            'jumlah_sesi' => 13,
        ]);

        $this->actingAs($admin)->post(route('admin.api-keys.sync-akreditasi'), ['periode' => 'mingguan'])
            ->assertRedirect(route('admin.api-keys.index'))
            ->assertSessionHas('api_sync_summary');

        $apiRes = $this->withHeader('Authorization', 'Bearer '.$token['plainTextToken'])
            ->getJson('/api/v1/dokumen-skripsi?periode=mingguan&nim='.$mhs->nomor_induk);
        $apiRes->assertStatus(200);
        $apiRes->assertJsonPath('data.0.pengesahan.nomor_sk_pembimbing', 'SK-PB/PSTI-PWK/2026/0999');
        $apiRes->assertJsonPath('data.0.pengesahan.memenuhi_12_bimbingan', true);
    }
}
