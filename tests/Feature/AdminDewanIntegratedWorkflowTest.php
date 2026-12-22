<?php

namespace Tests\Feature;

use App\Models\Skripsi;
use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Http\UploadedFile;
use Tests\TestCase;

class AdminDewanIntegratedWorkflowTest extends TestCase
{
    use DatabaseTransactions;

    public function test_alur_lengkap_admin_dan_dewan_skripsi_terhubung(): void
    {
        $admin = User::factory()->admin()->create();
        $dewan = User::factory()->dewanSkripsi()->create();
        $dosen1 = User::factory()->dosen()->create(['name' => 'Dr. Pembimbing Satu']);
        $dosen2 = User::factory()->dosen()->create(['name' => 'Dr. Penguji Dua']);
        $mhs1 = User::factory()->mahasiswa()->create(['name' => 'Mahasiswa Integrasi Satu', 'nomor_induk' => '22089990001']);
        $mhs2 = User::factory()->mahasiswa()->create(['name' => 'Mahasiswa Integrasi Dua', 'nomor_induk' => '22089990002']);

        // 1. Admin mengupload 4 syarat Uji Kualifikasi -> masuk ke Uji Kualifikasi Dewan
        $this->actingAs($admin)->post(route('admin.syarat-kualifikasi.store'), [
            'mahasiswa_id' => $mhs1->id,
            'bidang_minat' => 'Software Engineering',
            'jalur_tugas_akhir' => 'skripsi',
            'skor_ptesol' => 480,
            'ptesol_label' => 'PTESOL-480.pdf',
            'kewirausahaan_label' => 'KWU-Cert.pdf',
            'kompetensi_label' => 'BNSP-Web.pdf',
        ])->assertRedirect();

        $skripsi1 = Skripsi::where('mahasiswa_id', $mhs1->id)->firstOrFail();
        $this->assertSame('Siap', $skripsi1->status_berkas_kualifikasi);

        // Dewan melihat tabel ringkas & meng-approve Uji Kualifikasi
        $this->actingAs($dewan)->get(route('dewan-skripsi.kualifikasi.index'))
            ->assertStatus(200)
            ->assertSee('Status Berkas')
            ->assertSee('Jadwal Uji Kualifikasi')
            ->assertSee('Status Uji Kualifikasi')
            ->assertSee('Mahasiswa Integrasi Satu')
            ->assertSee('Siap')
            ->assertSee('Approve');

        $this->actingAs($dewan)->post(route('dewan-skripsi.kualifikasi.approve', $skripsi1), [
            'keputusan' => 'Lolos',
        ])->assertRedirect();

        $this->assertSame('Lolos', $skripsi1->fresh()->status_kualifikasi);

        // 2. Dewan download template & import plotting pembimbing massal + terbitkan 1 SK Massal per gelombang
        $tplRes = $this->actingAs($dewan)->get(route('dewan-skripsi.pembimbing.template', 'csv'));
        $tplRes->assertStatus(200);
        $this->assertStringContainsString('nama_mahasiswa,jalur_dipilih,fokus_penelitian,rekomendasi_pembimbing', (string) $tplRes->getContent());

        $csvPlot = "nama_mahasiswa,jalur_dipilih,fokus_penelitian,rekomendasi_pembimbing\n"
            ."Mahasiswa Integrasi Satu,skripsi,Rekayasa Web,Dr. Pembimbing Satu\n"
            ."Mahasiswa Integrasi Dua,artikel,Machine Learning,\n";
        $plotFile = UploadedFile::fake()->createWithContent('plot.csv', $csvPlot);

        $this->actingAs($dewan)->post(route('dewan-skripsi.pembimbing.import'), [
            'gelombang_sk' => 'Gelombang Uji 2026',
            'file' => $plotFile,
        ])->assertRedirect();

        $skripsi2 = Skripsi::where('mahasiswa_id', $mhs2->id)->firstOrFail();
        $this->assertSame($dosen1->id, $skripsi1->fresh()->pembimbing_1_id);
        $this->assertNull($skripsi2->pembimbing_1_id); // kosong -> diisi manual Dewan

        $this->actingAs($dewan)->post(route('dewan-skripsi.pembimbing.sk-massal.store'), [
            'gelombang_sk' => 'Gelombang Uji 2026',
            'nomor_sk_pembimbing' => 'SK-MASSAL-TEST-01',
        ])->assertRedirect();

        $this->assertSame('SK-MASSAL-TEST-01', $skripsi1->fresh()->nomor_sk_pembimbing);
        $this->assertSame('SK-MASSAL-TEST-01', $skripsi2->fresh()->nomor_sk_pembimbing);

        $skMassalPdf = $this->actingAs($dewan)->get(route('dewan-skripsi.pembimbing.sk-massal.pdf', [
            'gelombang' => 'Gelombang Uji 2026',
        ]));
        $skMassalPdf->assertStatus(200);
        $this->assertSame('application/pdf', $skMassalPdf->headers->get('Content-Type'));
        $this->assertStringStartsWith('%PDF-', (string) $skMassalPdf->getContent());

        // 3. Sempro Approve + SK Massal Lulus Sempro -> Monitoring Bimbingan & Progres
        $this->actingAs($dewan)->get(route('dewan-skripsi.sempro.index'))
            ->assertStatus(200)
            ->assertSee('Nama Mahasiswa')
            ->assertSee('Tema Penelitian')
            ->assertSee('Penguji')
            ->assertSee('Jadwal')
            ->assertSee('Approve');

        $this->actingAs($dewan)->post(route('dewan-skripsi.sempro.approve', $skripsi1), [
            'gelombang_sempro' => 'Gelombang Sempro 2026',
        ])->assertRedirect();

        $this->actingAs($dewan)->post(route('dewan-skripsi.sempro.sk-massal.store'), [
            'gelombang_sempro' => 'Gelombang Sempro 2026',
            'nomor_sk_sempro' => 'SK-SEMPRO-TEST-01',
        ])->assertRedirect();

        $this->assertSame('SK-SEMPRO-TEST-01', $skripsi1->fresh()->nomor_sk_sempro);
        $this->assertSame('Proses Bimbingan Aktif', $skripsi1->fresh()->tahap);

        $semproPdf = $this->actingAs($dewan)->get(route('dewan-skripsi.sempro.sk-massal.pdf', [
            'gelombang' => 'Gelombang Sempro 2026',
        ]));
        $semproPdf->assertStatus(200);
        $this->assertStringStartsWith('%PDF-', (string) $semproPdf->getContent());

        // 4. Admin upload massal 15 syarat sidang -> masuk ke Kelayakan & Ujian Sidang Dewan
        $headers15 = array_merge(['nim', 'nama_mahasiswa'], array_keys(Skripsi::SYARAT_SIDANG_PRODI_15));
        $row15 = array_merge([$mhs1->nomor_induk, $mhs1->name], array_fill(0, 15, 'ya'));
        $file15 = UploadedFile::fake()->createWithContent('sidang15.csv', implode(',', $headers15)."\n".implode(',', $row15)."\n");

        $this->actingAs($admin)->post(route('admin.syarat-sidang.import'), [
            'file' => $file15,
        ])->assertRedirect();

        $this->assertSame('Lengkap', $skripsi1->fresh()->status_berkas_sidang_15);
        $this->assertTrue($skripsi1->fresh()->syarat_sidang_terverifikasi_admin);

        // Dewan plot jadwal & penguji sidang -> Approve Terlaksana di Jadwal Ujian
        $this->actingAs($dewan)->post(route('dewan-skripsi.kelayakan-sidang.update', $skripsi1), [
            'penguji_1_id' => $dosen1->id,
            'penguji_2_id' => $dosen2->id,
            'jadwal_sidang' => now()->addDays(2)->format('Y-m-d\TH:i'),
            'ruangan_sidang' => 'Ruang Sidang 1',
            'metode_sidang' => 'Offline / Luring',
        ])->assertRedirect();

        $this->actingAs($dewan)->get(route('dewan-skripsi.jadwal-ujian.index'))
            ->assertStatus(200)
            ->assertSee('Approve')
            ->assertDontSee('Approve Terlaksana');

        $this->actingAs($dewan)->post(route('dewan-skripsi.jadwal-ujian.approve-terlaksana', $skripsi1))
            ->assertRedirect();

        $this->assertTrue($skripsi1->fresh()->ujian_sidang_terlaksana);

        // 5. Admin upload massal 5 berkas pasca sidang
        $headers5 = array_merge(['nim', 'nama_mahasiswa'], array_keys(Skripsi::BERKAS_PASCA_SIDANG_5));
        $row5 = array_merge([$mhs1->nomor_induk, $mhs1->name], array_fill(0, 5, 'ya'));
        $file5 = UploadedFile::fake()->createWithContent('pasca5.csv', implode(',', $headers5)."\n".implode(',', $row5)."\n");

        $this->actingAs($admin)->get(route('admin.berkas-pasca-sidang.index'))
            ->assertStatus(200)
            ->assertSee('Mahasiswa Integrasi Satu');

        $this->actingAs($admin)->post(route('admin.berkas-pasca-sidang.import'), [
            'file' => $file5,
        ])->assertRedirect();

        $this->assertSame('Lengkap', $skripsi1->fresh()->status_berkas_pasca_5);

        // 6. Logbook Bimbingan & Pusat Cetak (tanpa pratinjau) di Admin
        $this->actingAs($admin)->get(route('admin.logbook-bimbingan.index'))
            ->assertStatus(200)
            ->assertSee('Logbook Bimbingan Mahasiswa');

        $this->actingAs($admin)->get(route('admin.pusat-cetak.index'))
            ->assertStatus(200)
            ->assertSee('Parameter Ekspor')
            ->assertDontSee('Pratinjau Dokumen Real-Time');

        $adminPdf = $this->actingAs($admin)->get(route('admin.pusat-cetak.pdf', ['report_type' => 'logbook_massal']));
        $adminPdf->assertStatus(200);
        $this->assertStringStartsWith('%PDF-', (string) $adminPdf->getContent());

        $adminExcel = $this->actingAs($admin)->get(route('admin.pusat-cetak.excel', ['report_type' => 'logbook_massal']));
        $adminExcel->assertStatus(200);
        $this->assertStringStartsWith("PK\x03\x04", (string) $adminExcel->getContent());

        // 7. Pastikan checklist 15 syarat sidang bisa di-scroll & Remind Dosen mengarah ke WhatsApp 083820870585
        $this->actingAs($admin)->get(route('admin.syarat-sidang.index'))
            ->assertStatus(200)
            ->assertSee('overflow-y: auto', false);

        $this->actingAs($dewan)->get(route('dewan-skripsi.kualifikasi.index'))
            ->assertStatus(200)
            ->assertDontSee('Disetujui (Lolos)');

        $this->actingAs($dewan)->get(route('dewan-skripsi.sempro.index'))
            ->assertStatus(200)
            ->assertDontSee('Lulus / Disetujui');

        $this->post('/logout');
        $loginPage = $this->get('/login')->assertStatus(200);
        $loginPage->assertSee('::-ms-reveal', false);

        $remindRes = $this->actingAs($mhs1)->postJson(route('mahasiswa.bimbingan-skripsi.remind'));
        $remindRes->assertStatus(200)
            ->assertJsonPath('whatsapp_number', '6283820870585');
        $this->assertStringStartsWith(
            'https://wa.me/6283820870585?text=',
            (string) $remindRes->json('whatsapp_url')
        );
    }
}
