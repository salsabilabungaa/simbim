<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    use WithoutModelEvents;

    /**
     * Seed the application's database.
     */
    public function run(): void
    {
        $prodiPsti = config('simbim.prodi', 'Pendidikan Sistem dan Teknologi Informasi (PSTI)');

        User::updateOrCreate(
            ['email' => 'kaprodi@gmail.com'],
            [
                'name' => 'Dr. Ir. Kepala Prodi PSTI, M.T.',
                'role' => 'super_admin',
                'nomor_induk' => 'KAPRODI001',
                'program_studi' => $prodiPsti,
                'password' => 'password',
            ]
        );

        User::updateOrCreate(
            ['email' => 'admin@gmail.com'],
            [
                'name' => 'Administrator SIMBIM PSTI UPI',
                'role' => 'admin',
                'nomor_induk' => 'ADM001',
                'program_studi' => $prodiPsti,
                'password' => 'password',
            ]
        );

        User::updateOrCreate(
            ['email' => 'mahasiswa@gmail.com'],
            [
                'name' => 'Andi Pratama',
                'role' => 'mahasiswa',
                'nomor_induk' => '2108107010001',
                'program_studi' => $prodiPsti,
                'password' => 'password',
            ]
        );

        User::updateOrCreate(
            ['email' => 'dosen@gmail.com'],
            [
                'name' => 'Dr. Siti Rahmawati, M.Kom.',
                'role' => 'dosen',
                'nomor_induk' => '198503152010122001',
                'program_studi' => $prodiPsti,
                'password' => 'password',
            ]
        );

        User::updateOrCreate(
            ['email' => 'dewanskripsi@gmail.com'],
            [
                'name' => 'Dewan Skripsi',
                'role' => 'dewan_skripsi',
                'nomor_induk' => '197908202005011004',
                'program_studi' => $prodiPsti,
                'password' => 'password',
            ]
        );

        User::updateOrCreate(
            ['email' => 'dskripsi@gmail.com'],
            [
                'name' => 'Dewan Skripsi',
                'role' => 'dewan_skripsi',
                'nomor_induk' => '197908202005011003',
                'program_studi' => $prodiPsti,
                'password' => 'password',
            ]
        );

        User::updateOrCreate(
            ['email' => 'dewan@gmail.com'],
            [
                'name' => 'Prof. Dr. Ir. Dewan Skripsi, M.Sc.',
                'role' => 'dewan_skripsi',
                'nomor_induk' => '197908202005011002',
                'program_studi' => $prodiPsti,
                'password' => 'password',
            ]
        );

        User::updateOrCreate(
            ['email' => 'gkm@gmail.com'],
            [
                'name' => 'Dr. Ratna Wijaya, S.T., M.T.',
                'role' => 'gkm',
                'nomor_induk' => '198204122008122003',
                'program_studi' => $prodiPsti,
                'password' => 'password',
            ]
        );

        $this->call([
            PerwalianMahasiswaSeeder::class,
            SkripsiRevisiSeeder::class,
            SkripsiSeeder::class,
        ]);
    }
}
