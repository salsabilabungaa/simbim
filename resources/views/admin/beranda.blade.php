@extends('layouts.admin')

@section('title', 'Dashboard Administrator')

@section('content')
<!-- Header Banner -->
<div class="card card-flush pb-0 bgi-position-y-center bgi-no-repeat mb-8 border-0 shadow-sm" style="background: linear-gradient(135deg, #0E2046 0%, #0A1837 55%, #007CA8 100%);">
    <div class="card-body pt-9 pb-8">
        <div class="d-flex flex-wrap flex-sm-nowrap align-items-center justify-content-between gap-4">
            <div class="d-flex align-items-center gap-4 me-7 mb-4 mb-sm-0">
                @include('partials.user_avatar', [
                    'avatarUser' => auth()->user(),
                    'fallbackName' => 'Administrator',
                    'size' => '65px',
                    'bgClass' => 'bg-light-primary text-primary fs-2',
                    'extraClass' => 'border border-2 border-white border-opacity-50 shadow-sm',
                ])
                <div>
                    <div class="d-flex align-items-center mb-2">
                        <span class="badge badge-light-primary fw-bolder me-3 px-3 py-1 fs-8">ROLE ADMINISTRATOR</span>
                        <span class="text-gray-300 fs-7">{{ auth()->user()?->program_studi ?: config('simbim.prodi') }} &mdash; {{ config('simbim.universitas') }}</span>
                    </div>
                    <h1 class="text-white fw-bolder fs-2x mb-3">Selamat Datang, {{ auth()->user()->name }}!</h1>
                    <p class="text-gray-300 fs-6 mb-0 mw-650px">
                        Sebagai Administrator, Anda memiliki kewenangan tunggal untuk mendata dan membuat akun pengguna sistem, serta memiliki <strong>hak akses global</strong> untuk meninjau seluruh data pada 4 role: Mahasiswa, Dosen, Dewan Skripsi, dan GKM.
                    </p>
                </div>
            </div>
            <div class="d-flex gap-3 my-2">
                <a href="{{ route('admin.users.create') }}" class="btn btn-primary fw-bolder py-3 px-5">
                    Tambah Akun Manual
                </a>
                <a href="{{ route('admin.users.import-form') }}" class="btn btn-success fw-bolder py-3 px-5">
                    Import Excel / CSV
                </a>
            </div>
        </div>
    </div>
</div>

<!-- Notice Bar: Penjelasan Fitur 1 -->
<div class="notice d-flex bg-light-primary rounded border-primary border border-dashed mb-8 p-6">
    <div class="d-flex flex-stack flex-grow-1">
        <div class="fw-semibold">
            <h4 class="text-gray-900 fw-bolder mb-1">Pemberitahuan Sistem Otentikasi & Registrasi</h4>
            <div class="fs-6 text-gray-700">
                Sistem SIMBIM tidak menyediakan pendaftaran akun (register) secara publik. Administrator adalah satu-satunya otoritas yang bertugas membuat akun pengguna baik secara manual (formulir) maupun massal (import spreadsheet .xlsx/.csv).
            </div>
        </div>
    </div>
</div>

<!-- KPI Cards -->
<div class="row g-5 g-xl-8 mb-8">
    <div class="col-xl-3 col-md-6">
        <div class="card card-xl-stretch mb-xl-8 bg-body shadow-sm border-start border-4 border-primary">
            <div class="card-body">
                <div class="d-flex align-items-center justify-content-between mb-4">
                    <span class="text-gray-500 fw-bold fs-7 text-uppercase">Total Pengguna</span>
                </div>
                <div class="text-dark fw-bolder fs-2x mb-1">{{ $totalPengguna }}</div>
                <div class="text-muted fs-7">Akun terdaftar di SIMBIM</div>
            </div>
        </div>
    </div>

    <div class="col-xl-3 col-md-6">
        <div class="card card-xl-stretch mb-xl-8 bg-body shadow-sm border-start border-4 border-success">
            <div class="card-body">
                <div class="d-flex align-items-center justify-content-between mb-4">
                    <span class="text-gray-500 fw-bold fs-7 text-uppercase">Mahasiswa</span>
                </div>
                <div class="text-dark fw-bolder fs-2x mb-1">{{ $totalMahasiswa }}</div>
                <div class="text-muted fs-7">Akun mahasiswa aktif</div>
            </div>
        </div>
    </div>

    <div class="col-xl-3 col-md-6">
        <div class="card card-xl-stretch mb-xl-8 bg-body shadow-sm border-start border-4 border-warning">
            <div class="card-body">
                <div class="d-flex align-items-center justify-content-between mb-4">
                    <span class="text-gray-500 fw-bold fs-7 text-uppercase">Dosen</span>
                </div>
                <div class="text-dark fw-bolder fs-2x mb-1">{{ $totalDosen }}</div>
                <div class="text-muted fs-7">Pembimbing & Dosen Wali</div>
            </div>
        </div>
    </div>

    <div class="col-xl-3 col-md-6">
        <div class="card card-xl-stretch mb-xl-8 bg-body shadow-sm border-start border-4 border-info">
            <div class="card-body">
                <div class="d-flex align-items-center justify-content-between mb-4">
                    <span class="text-gray-500 fw-bold fs-7 text-uppercase">Dewan & GKM</span>
                </div>
                <div class="text-dark fw-bolder fs-2x mb-1">{{ $totalDewanSkripsi + $totalGkm }}</div>
                <div class="text-muted fs-7">{{ $totalDewanSkripsi }} Dewan Skripsi, {{ $totalGkm }} GKM</div>
            </div>
        </div>
    </div>
</div>
@endsection

