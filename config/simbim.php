<?php

return [
    'nama_sistem' => 'BIMASTI',
    'nama_panjang' => 'Bimbingan Akademik & Skripsi Mahasiswa PSTI',
    'tagline' => 'Sistem Informasi Bimbingan Mahasiswa PSTI UPI',
    'universitas' => 'Universitas Pendidikan Indonesia (UPI)',
    'universitas_upper' => 'UNIVERSITAS PENDIDIKAN INDONESIA (UPI)',
    'universitas_singkat' => 'UPI',
    'prodi' => 'Pendidikan Sistem dan Teknologi Informasi (PSTI)',
    'prodi_singkat' => 'PSTI',
    'fakultas_unit' => 'Program Studi PSTI — Universitas Pendidikan Indonesia',
    'email_domain' => 'gmail.com',
    'lokasi' => 'Kampus Universitas Pendidikan Indonesia (UPI)',
    'ruang_prodi' => 'Gedung Prodi PSTI UPI Lt. 2',
    'api' => [
        'token' => env('SIMBIM_API_TOKEN'),
    ],
    'whatsapp' => [
        'test_number' => env('SIMBIM_WHATSAPP_TEST_NUMBER', '083820870585'),
        'api_url' => env('SIMBIM_WHATSAPP_API_URL'),
        'api_token' => env('SIMBIM_WHATSAPP_API_TOKEN'),
    ],
];
