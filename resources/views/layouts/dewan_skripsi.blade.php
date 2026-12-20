<!DOCTYPE html>
<html lang="id">
<head>
    <base href="{{ url('/') }}/">
    <title>@yield('title', 'Portal Dewan Skripsi') — BIMASTI</title>
    <meta charset="utf-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1" />
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <link rel="shortcut icon" href="{{ asset('assets/media/logos/favicon.ico') }}" />
    <link rel="stylesheet" href="https://fonts.googleapis.com/css?family=Poppins:300,400,500,600,700" />
    <link href="{{ asset('assets/plugins/global/plugins.bundle.css') }}" rel="stylesheet" type="text/css" />
    <link href="{{ asset('assets/css/style.bundle.css') }}" rel="stylesheet" type="text/css" />
    <link href="{{ asset('assets/css/simbim-theme.css') }}?v={{ @filemtime(public_path('assets/css/simbim-theme.css')) }}" rel="stylesheet" type="text/css" />
    @stack('styles')
</head>
<body id="kt_body" class="header-fixed header-tablet-and-mobile-fixed aside-enabled aside-fixed">
    <div class="d-flex flex-column flex-root">
        <!-- Global Admin Access Banner -->
        @if (auth()->check() && auth()->user()->isSuperAdmin())
            <div class="bg-dark text-white px-6 py-2 d-flex flex-wrap align-items-center justify-content-between shadow-sm">
                <div class="d-flex align-items-center gap-2">
                    <span class="badge badge-primary fw-bolder fs-9 px-2 py-1">MODE PEMANTAU KEPALA PRODI (SUPER ADMIN)</span>
                    <span class="fs-8">Anda sedang meninjau <strong>Portal Dewan Skripsi</strong> sebagai pemantau.</span>
                </div>
                <a href="{{ route('super-admin.beranda') }}" class="btn btn-xs btn-primary py-1 px-3 fs-8 fw-bold">
                    Kembali ke Dasbor Kaprodi
                </a>
            </div>
        @elseif (auth()->check() && auth()->user()->isAdmin())
            <div class="bg-dark text-white px-6 py-2 d-flex flex-wrap align-items-center justify-content-between shadow-sm">
                <div class="d-flex align-items-center gap-2">
                    <span class="badge badge-danger fw-bolder fs-9 px-2 py-1">HAK AKSES GLOBAL ADMIN</span>
                    <span class="fs-8">Anda sedang meninjau <strong>Portal Dewan Skripsi</strong> dalam mode Administrator.</span>
                </div>
                <a href="{{ route('admin.beranda') }}" class="btn btn-xs btn-primary py-1 px-3 fs-8 fw-bold">
                    Kembali ke Admin Panel
                </a>
            </div>
        @endif

        <div class="page d-flex flex-row flex-column-fluid">
            <!-- Aside for Dewan Skripsi -->
            <div id="kt_aside" class="aside aside-dark aside-hoverable" data-kt-drawer="true" data-kt-drawer-name="aside" data-kt-drawer-activate="{default: true, lg: false}" data-kt-drawer-overlay="true" data-kt-drawer-width="{default:'200px', '300px': '250px'}" data-kt-drawer-direction="start" data-kt-drawer-toggle="#kt_aside_mobile_toggle">
                <div class="aside-logo flex-column-auto" id="kt_aside_logo">
                    <a href="{{ route('dewan-skripsi.beranda') }}" class="d-flex align-items-center">
                        <img alt="BIMASTI" src="{{ asset('assets/media/logos/psti-icon.png') }}?v={{ @filemtime(public_path('assets/media/logos/psti-icon.png')) }}" class="psti-brand-icon logo-default me-2" />
                        <img alt="BIMASTI" src="{{ asset('assets/media/logos/psti-icon.png') }}?v={{ @filemtime(public_path('assets/media/logos/psti-icon.png')) }}" class="psti-brand-icon logo-minimize d-none" />
                        <span class="badge badge-navy fw-bolder fs-8 px-2 py-1 logo-default">DEWAN</span>
                    </a>
                    <div id="kt_aside_toggle" class="btn btn-icon w-auto px-0 btn-active-color-primary aside-toggle" data-kt-toggle="true" data-kt-toggle-state="active" data-kt-toggle-target="body" data-kt-toggle-name="aside-minimize">
                        <span class="svg-icon svg-icon-1 rotate-180">
                            <svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24" fill="none">
                                <path opacity="0.5" d="M14.2657 11.4343L18.45 7.25C18.8642 6.83579 18.8642 6.16421 18.45 5.75C18.0358 5.33579 17.3642 5.33579 16.95 5.75L11.4071 11.2929C11.0166 11.6834 11.0166 12.3166 11.4071 12.7071L16.95 18.25C17.3642 18.6642 18.0358 18.6642 18.45 18.25C18.8642 17.8358 18.8642 17.1642 18.45 16.75L14.2657 12.5657C13.9533 12.2533 13.9533 11.7467 14.2657 11.4343Z" fill="black" />
                                <path d="M8.2657 11.4343L12.45 7.25C12.8642 6.83579 12.8642 6.16421 12.45 5.75C12.0358 5.33579 11.3642 5.33579 10.95 5.75L5.40712 11.2929C5.01659 11.6834 5.01659 12.3166 5.40712 12.7071L10.95 18.25C11.3642 18.6642 12.0358 18.6642 12.45 18.25C12.8642 17.8358 12.8642 17.1642 12.45 16.75L8.2657 12.5657C7.95328 12.2533 7.95328 11.7467 8.2657 11.4343Z" fill="black" />
                            </svg>
                        </span>
                    </div>
                </div>
                <div class="aside-menu flex-column-fluid">
                    <div class="hover-scroll-overlay-y my-5 my-lg-5" id="kt_aside_menu_wrapper" data-kt-scroll="true" data-kt-scroll-height="auto">
                        <div class="menu menu-column menu-title-gray-800 menu-state-title-primary menu-state-icon-primary menu-state-bullet-primary menu-arrow-gray-500" id="kt_aside_menu" data-kt-menu="true">
                            <div class="menu-item">
                                <div class="menu-content pt-4 pb-2">
                                    <span class="menu-section text-muted text-uppercase fs-8 ls-1">Dewan Skripsi &amp; Akademik</span>
                                </div>
                            </div>

                            <!-- 1. Dashboard -->
                            <div class="menu-item">
                                <a class="menu-link {{ request()->routeIs('dewan-skripsi.beranda*') || request()->routeIs('dewan-skripsi.dashboard*') ? 'active' : '' }}" href="{{ route('dewan-skripsi.beranda') }}" title="Dashboard">
                                    <span class="menu-icon">
                                        <i class="fas fa-th-large fs-4"></i>
                                    </span>
                                    <span class="menu-title">Dashboard</span>
                                </a>
                            </div>

                            <!-- 2. Uji Kualifikasi -->
                            <div class="menu-item">
                                <a class="menu-link {{ request()->routeIs('dewan-skripsi.kualifikasi*') ? 'active' : '' }}" href="{{ route('dewan-skripsi.kualifikasi.index') }}" title="Uji Kualifikasi">
                                    <span class="menu-icon">
                                        <i class="fas fa-tasks fs-4"></i>
                                    </span>
                                    <span class="menu-title">Uji Kualifikasi</span>
                                    @php $pendingKual = \App\Models\Skripsi::where('status_kualifikasi', 'Menunggu Plotting')->count(); @endphp
                                    @if ($pendingKual > 0)
                                        <span class="badge badge-primary badge-circle fw-bolder fs-8 ms-2">{{ $pendingKual }}</span>
                                    @endif
                                </a>
                            </div>

                            <!-- 3. Penetapan Pembimbing & SK -->
                            <div class="menu-item">
                                <a class="menu-link {{ request()->routeIs('dewan-skripsi.pembimbing*') || request()->routeIs('dewan-skripsi.plotting*') ? 'active' : '' }}" href="{{ route('dewan-skripsi.pembimbing.index') }}" title="Penetapan Pembimbing & SK">
                                    <span class="menu-icon">
                                        <i class="fas fa-user-tie fs-4"></i>
                                    </span>
                                    <span class="menu-title">Penetapan Pembimbing &amp; SK</span>
                                </a>
                            </div>

                            <!-- 4. Seminar Proposal (Sempro) -->
                            <div class="menu-item">
                                <a class="menu-link {{ request()->routeIs('dewan-skripsi.sempro*') ? 'active' : '' }}" href="{{ route('dewan-skripsi.sempro.index') }}" title="Seminar Proposal (Sempro)">
                                    <span class="menu-icon">
                                        <i class="fas fa-file-signature fs-4"></i>
                                    </span>
                                    <span class="menu-title">Seminar Proposal (Sempro)</span>
                                </a>
                            </div>

                            <!-- 5. Monitoring Bimbingan & Progres -->
                            <div class="menu-item">
                                <a class="menu-link {{ request()->routeIs('dewan-skripsi.monitoring-bimbingan*') ? 'active' : '' }}" href="{{ route('dewan-skripsi.monitoring-bimbingan.index') }}" title="Monitoring Bimbingan & Progres">
                                    <span class="menu-icon">
                                        <i class="fas fa-chart-line fs-4"></i>
                                    </span>
                                    <span class="menu-title">Monitoring Bimbingan &amp; Progres</span>
                                </a>
                            </div>

                            <!-- 6. Kelayakan & Ujian Sidang -->
                            <div class="menu-item">
                                <a class="menu-link {{ request()->routeIs('dewan-skripsi.kelayakan-sidang*') || request()->routeIs('dewan-skripsi.validasi-sidang*') || request()->routeIs('dewan-skripsi.verifikasi-pasca-sidang*') ? 'active' : '' }}" href="{{ route('dewan-skripsi.kelayakan-sidang.index') }}" title="Kelayakan & Ujian Sidang">
                                    <span class="menu-icon">
                                        <i class="fas fa-award fs-4"></i>
                                    </span>
                                    <span class="menu-title">Kelayakan &amp; Ujian Sidang</span>
                                    @php $pendingSidang = \App\Models\Skripsi::where('status_pendaftaran_sidang', 'Menunggu Persetujuan')->count(); @endphp
                                    @if ($pendingSidang > 0)
                                        <span class="badge badge-primary badge-circle fw-bolder fs-8 ms-2">{{ $pendingSidang }}</span>
                                    @endif
                                </a>
                            </div>

                            <!-- 7. Jadwal Ujian -->
                            <div class="menu-item">
                                <a class="menu-link {{ request()->routeIs('dewan-skripsi.jadwal-ujian*') ? 'active' : '' }}" href="{{ route('dewan-skripsi.jadwal-ujian.index') }}" title="Jadwal Ujian">
                                    <span class="menu-icon">
                                        <i class="fas fa-calendar-alt fs-4"></i>
                                    </span>
                                    <span class="menu-title">Jadwal Ujian</span>
                                </a>
                            </div>

                            <!-- 8. Logbook Bimbingan -->
                            <div class="menu-item">
                                <a class="menu-link {{ request()->routeIs('dewan-skripsi.logbook*') ? 'active' : '' }}" href="{{ route('dewan-skripsi.logbook.index') }}" title="Logbook Bimbingan">
                                    <span class="menu-icon">
                                        <i class="fas fa-book fs-4"></i>
                                    </span>
                                    <span class="menu-title">Logbook Bimbingan</span>
                                </a>
                            </div>

                            <!-- 9. Pusat Cetak & Arsip Evidence -->
                            <div class="menu-item">
                                <a class="menu-link {{ request()->routeIs('dewan-skripsi.pusat-cetak*') ? 'active' : '' }}" href="{{ route('dewan-skripsi.pusat-cetak.index') }}" title="Pusat Cetak & Arsip Evidence">
                                    <span class="menu-icon">
                                        <i class="fas fa-print fs-4"></i>
                                    </span>
                                    <span class="menu-title">Pusat Cetak &amp; Arsip Evidence</span>
                                </a>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <div class="wrapper d-flex flex-column flex-row-fluid" id="kt_wrapper">
                <!-- Header (Seragam dengan Role Lain) -->
                <div id="kt_header" class="header align-items-stretch">
                    <div class="container-fluid d-flex align-items-stretch justify-content-between">
                        <div class="d-flex align-items-center d-lg-none ms-n2 me-2" title="Menu">
                            <div class="btn btn-icon btn-active-light-primary w-30px h-30px w-md-40px h-md-40px" id="kt_aside_mobile_toggle">
                                <span class="svg-icon svg-icon-1">
                                    <svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24" fill="none">
                                        <path d="M21 7H3C2.4 7 2 6.6 2 6V4C2 3.4 2.4 3 3 3H21C21.6 3 22 3.4 22 4V6C22 6.6 21.6 7 21 7Z" fill="black" />
                                        <path opacity="0.3" d="M21 14H3C2.4 14 2 13.6 2 13V11C2 10.4 2.4 10 3 10H21C21.6 10 22 10.4 22 11V13C22 13.6 21.6 14 21 14ZM22 20V18C22 17.4 21.6 17 21 17H3C2.4 17 2 17.4 2 18V20C2 20.6 2.4 21 3 21H21C21.6 21 22 20.6 22 20Z" fill="black" />
                                    </svg>
                                </span>
                            </div>
                        </div>

                        <div class="d-flex align-items-center flex-grow-1 flex-lg-grow-0">
                            <a href="{{ route('dewan-skripsi.beranda') }}" class="d-lg-none">
                                <img alt="BIMASTI" src="{{ asset('assets/media/logos/psti-icon.png') }}?v={{ @filemtime(public_path('assets/media/logos/psti-icon.png')) }}" class="h-30px" />
                            </a>
                        </div>

                        <div class="d-flex align-items-stretch justify-content-between flex-lg-grow-1">
                            <div class="d-flex align-items-center" id="kt_header_nav">
                                <div class="d-flex align-items-center flex-wrap gap-2">
                                    <span class="badge badge-light-primary fs-8 fw-bolder px-3 py-2">
                                        DEWAN SKRIPSI
                                    </span>
                                    <span class="d-none d-md-inline-block text-gray-700 fw-bold fs-7">
                                        BIMASTI &mdash; {{ config('simbim.prodi') }}
                                    </span>
                                </div>
                            </div>

                            <div class="d-flex align-items-stretch flex-shrink-0">
                                <!-- User Profile Dropdown (Popout seragam dengan role lain) -->
                                <div class="d-flex align-items-center ms-1 ms-lg-3" id="kt_header_user_menu_toggle">
                                    <div class="cursor-pointer d-flex align-items-center px-2 py-1 text-hover-primary" data-kt-menu-trigger="click" data-kt-menu-attach="parent" data-kt-menu-placement="bottom-end">
                                        @include('partials.user_avatar', ['avatarUser' => auth()->user(), 'fallbackName' => 'Dewan Skripsi'])
                                        <span class="text-gray-700 fw-bold fs-7 text-uppercase ls-1">{{ auth()->user()->name ?? 'Dewan Skripsi' }}</span>
                                    </div>

                                    <!-- Popout Card Dropdown -->
                                    <div class="menu menu-sub menu-sub-dropdown menu-column menu-rounded menu-gray-800 menu-state-bg menu-state-primary fw-bold py-4 fs-6 w-275px w-md-300px" data-kt-menu="true">
                                        <div class="menu-item px-3">
                                            <div class="menu-content d-flex flex-column align-items-center text-center px-3 py-2">
                                                @include('partials.user_avatar', ['avatarUser' => auth()->user(), 'fallbackName' => 'Dewan Skripsi', 'size' => '45px', 'extraClass' => 'mb-2'])
                                                <div class="fw-bolder text-gray-800 fs-6 text-uppercase mb-1" style="letter-spacing: 0.5px;">
                                                    {{ auth()->user()->name ?? 'Dewan Skripsi' }}
                                                </div>
                                                <div class="text-muted fs-7 mb-1">
                                                    {{ auth()->user()?->nomor_induk ?: (auth()->user()?->email ?? 'dewan@gmail.com') }}
                                                </div>
                                                <div class="text-muted fs-7" style="line-height: 1.3;">
                                                    {{ auth()->user()?->program_studi ?: config('simbim.prodi') }}
                                                </div>
                                            </div>
                                        </div>

                                        <div class="separator my-2"></div>

                                        <div class="menu-item px-5">
                                            <a href="{{ route('profile.edit') }}" class="menu-link px-3 py-2 d-flex align-items-center">
                                                <span class="text-gray-700 fs-6 fw-semibold">Edit Profil</span>
                                            </a>
                                        </div>

                                        <div class="menu-item px-5">
                                            <form method="POST" action="{{ route('logout') }}" id="dewan_logout_form" class="m-0 p-0">
                                                @csrf
                                                <button type="submit" class="menu-link px-3 py-2 d-flex align-items-center border-0 bg-transparent w-100 text-start cursor-pointer">
                                                    <span class="text-gray-700 fs-6 fw-semibold">Sign Out</span>
                                                </button>
                                            </form>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                <div class="content d-flex flex-column flex-column-fluid" id="kt_content">
                    <div class="post d-flex flex-column-fluid pt-5" id="kt_post">
                        <div id="kt_content_container" class="container-xxl">
                            <!-- Flash Alerts -->
                            @if (session('success'))
                                <div class="alert alert-dismissible bg-light-primary border border-primary d-flex flex-column flex-sm-row p-5 mb-6">
                                    <div class="d-flex flex-column pe-0 pe-sm-10 justify-content-center">
                                        <h5 class="mb-1 text-primary fw-bolder">Sukses!</h5>
                                        <span class="text-gray-700 fs-7">{{ session('success') }}</span>
                                    </div>
                                    <button type="button" class="position-absolute position-sm-relative m-2 m-sm-0 top-0 end-0 btn btn-icon ms-sm-auto" data-bs-dismiss="alert">
                                        <i class="fas fa-times fs-6 text-primary"></i>
                                    </button>
                                </div>
                            @endif

                            @if (session('warning'))
                                <div class="alert alert-dismissible bg-light-primary border border-primary d-flex flex-column flex-sm-row p-5 mb-6">
                                    <div class="d-flex flex-column pe-0 pe-sm-10 justify-content-center">
                                        <h5 class="mb-1 text-primary fw-bolder">Perhatian</h5>
                                        <span class="text-gray-700 fs-7">{{ session('warning') }}</span>
                                    </div>
                                    <button type="button" class="position-absolute position-sm-relative m-2 m-sm-0 top-0 end-0 btn btn-icon ms-sm-auto" data-bs-dismiss="alert">
                                        <i class="fas fa-times fs-6 text-primary"></i>
                                    </button>
                                </div>
                            @endif

                            @if ($errors->any())
                                <div class="alert alert-dismissible bg-light-danger border border-danger d-flex flex-column flex-sm-row p-5 mb-6">
                                    <div class="d-flex flex-column pe-0 pe-sm-10 justify-content-center">
                                        <h5 class="mb-1 text-danger fw-bolder">Terdapat Kesalahan Input</h5>
                                        <ul class="mb-0 text-gray-700 fs-7 ps-3">
                                            @foreach ($errors->all() as $error)
                                                <li>{{ $error }}</li>
                                            @endforeach
                                        </ul>
                                    </div>
                                    <button type="button" class="position-absolute position-sm-relative m-2 m-sm-0 top-0 end-0 btn btn-icon ms-sm-auto" data-bs-dismiss="alert">
                                        <i class="fas fa-times fs-6 text-danger"></i>
                                    </button>
                                </div>
                            @endif

                            @yield('content')
                        </div>
                    </div>
                </div>

                <div class="footer py-4 d-flex flex-lg-column" id="kt_footer">
                    <div class="container-fluid d-flex flex-column flex-md-row align-items-center justify-content-between">
                        <div class="text-dark order-2 order-md-1">
                            <span class="text-muted fw-bold me-1">{{ date('Y') }}&copy;</span>
                            <span class="text-gray-800 fw-bold">BIMASTI</span>
                            <span class="text-muted fs-8 ms-2">— Portal Dewan Skripsi &bull; {{ config('simbim.universitas') }}</span>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <script>var hostUrl = "{{ asset('assets') }}/";</script>
    <script src="{{ asset('assets/plugins/global/plugins.bundle.js') }}"></script>
    <script src="{{ asset('assets/js/scripts.bundle.js') }}"></script>
    <script src="{{ asset('assets/js/simbim-ui.js') }}"></script>
    @stack('scripts')
</body>
</html>
