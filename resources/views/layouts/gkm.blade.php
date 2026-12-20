<!DOCTYPE html>
<html lang="id">
<head>
    <base href="{{ url('/') }}/">
    <title>@yield('title', 'Portal GKM') — BIMASTI</title>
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
        @if (auth()->check() && auth()->user()->isSuperAdmin())
            <div class="bg-dark text-white px-6 py-2 d-flex flex-wrap align-items-center justify-content-between shadow-sm">
                <div class="d-flex align-items-center gap-2">
                    <span class="badge badge-primary fw-bolder fs-9 px-2 py-1">MODE PEMANTAU KEPALA PRODI (SUPER ADMIN)</span>
                    <span class="fs-8">Anda sedang meninjau <strong>Portal GKM (Kendali Mutu)</strong> sebagai pemantau.</span>
                </div>
                <a href="{{ route('super-admin.beranda') }}" class="btn btn-xs btn-primary py-1 px-3 fs-8 fw-bold">
                    Kembali ke Dasbor Kaprodi
                </a>
            </div>
        @elseif (auth()->check() && auth()->user()->isAdmin())
            <div class="bg-dark text-white px-6 py-2 d-flex flex-wrap align-items-center justify-content-between shadow-sm">
                <div class="d-flex align-items-center gap-2">
                    <span class="badge badge-danger fw-bolder fs-9 px-2 py-1">HAK AKSES GLOBAL ADMIN</span>
                    <span class="fs-8">Anda sedang meninjau <strong>Portal GKM (Kendali Mutu)</strong> dalam mode Administrator.</span>
                </div>
                <a href="{{ route('admin.beranda') }}" class="btn btn-xs btn-primary py-1 px-3 fs-8 fw-bold">
                    Kembali ke Admin Panel
                </a>
            </div>
        @endif

        <div class="page d-flex flex-row flex-column-fluid">
            <!-- Aside GKM -->
            <div id="kt_aside" class="aside aside-dark aside-hoverable" data-kt-drawer="true" data-kt-drawer-name="aside" data-kt-drawer-activate="{default: true, lg: false}" data-kt-drawer-overlay="true" data-kt-drawer-width="{default:'200px', '300px': '255px'}" data-kt-drawer-direction="start" data-kt-drawer-toggle="#kt_aside_mobile_toggle">
                <div class="aside-logo flex-column-auto" id="kt_aside_logo">
                    <a href="{{ route('gkm.beranda') }}" class="d-flex align-items-center">
                        <img alt="BIMASTI" src="{{ asset('assets/media/logos/psti-icon.png') }}?v={{ @filemtime(public_path('assets/media/logos/psti-icon.png')) }}" class="psti-brand-icon logo-default me-2" />
                        <img alt="BIMASTI" src="{{ asset('assets/media/logos/psti-icon.png') }}?v={{ @filemtime(public_path('assets/media/logos/psti-icon.png')) }}" class="psti-brand-icon logo-minimize d-none" />
                        <span class="badge badge-navy fw-bolder fs-8 px-2 py-1 logo-default">GKM</span>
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
                    <div class="hover-scroll-overlay-y my-5 my-lg-5" id="kt_aside_menu_wrapper" data-kt-scroll="true" data-kt-scroll-activate="{default: false, lg: true}" data-kt-scroll-height="auto" data-kt-scroll-dependencies="#kt_aside_logo, #kt_aside_footer" data-kt-scroll-wrappers="#kt_aside_menu" data-kt-scroll-offset="0">
                        <div class="menu menu-column menu-title-gray-800 menu-state-title-primary menu-state-icon-primary menu-state-bullet-primary menu-arrow-gray-500" id="kt_aside_menu" data-kt-menu="true">
                            <div class="menu-item">
                                <div class="menu-content pt-4 pb-2">
                                    <span class="menu-section text-muted text-uppercase fs-8 ls-1">Kendali Mutu &amp; Perwalian</span>
                                </div>
                            </div>

                            <div class="menu-item">
                                <a class="menu-link {{ request()->routeIs('gkm.beranda*') ? 'active' : '' }}" href="{{ route('gkm.beranda') }}" title="Dasbor Rekap Perwalian">
                                    <span class="menu-icon">
                                        <i class="fas fa-th-large fs-4"></i>
                                    </span>
                                    <span class="menu-title">Dasbor Rekap Perwalian</span>
                                </a>
                            </div>

                            <div class="menu-item">
                                <a class="menu-link {{ request()->routeIs('gkm.riwayat-konsultasi*') ? 'active' : '' }}" href="{{ route('gkm.riwayat-konsultasi') }}" title="Riwayat & Log Konsultasi">
                                    <span class="menu-icon">
                                        <i class="fas fa-clipboard-list fs-4"></i>
                                    </span>
                                    <span class="menu-title">Riwayat &amp; Log Konsultasi</span>
                                    <span class="badge badge-light-secondary fs-9 fw-bold ms-1">View</span>
                                </a>
                            </div>


                        </div>
                    </div>
                </div>
            </div>

            <div class="wrapper d-flex flex-column flex-row-fluid" id="kt_wrapper">
                <!-- Header -->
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
                            <a href="{{ route('gkm.beranda') }}" class="d-lg-none">
                                <img alt="BIMASTI" src="{{ asset('assets/media/logos/psti-icon.png') }}?v={{ @filemtime(public_path('assets/media/logos/psti-icon.png')) }}" class="h-30px" />
                            </a>
                        </div>

                        <div class="d-flex align-items-stretch justify-content-between flex-lg-grow-1">
                            <div class="d-flex align-items-center">
                                <span class="badge badge-light-primary fw-bolder fs-8 px-3 py-2 me-3">
                                    GUGUS KENDALI MUTU
                                </span>
                                <span class="text-gray-700 fw-bold fs-7 d-none d-md-inline">
                                    BIMASTI &mdash; Penjaminan Mutu Bimbingan Mahasiswa, {{ config('simbim.prodi') }}
                                </span>
                            </div>

                            <div class="d-flex align-items-stretch flex-shrink-0">
                                <div class="d-flex align-items-center ms-1 ms-lg-3" id="kt_header_user_menu_toggle">
                                    <div class="cursor-pointer d-flex align-items-center px-2 py-1 text-hover-primary" data-kt-menu-trigger="click" data-kt-menu-attach="parent" data-kt-menu-placement="bottom-end">
                                        @include('partials.user_avatar', ['avatarUser' => auth()->user(), 'fallbackName' => 'Tim GKM'])
                                        <span class="text-gray-700 fw-bold fs-7 text-uppercase ls-1">{{ auth()->user()->name ?? 'Tim GKM' }}</span>
                                    </div>

                                    <!-- Popout Card Dropdown (Persis Desain Gambar) -->
                                    <div class="menu menu-sub menu-sub-dropdown menu-column menu-rounded menu-gray-800 menu-state-bg menu-state-primary fw-bold py-4 fs-6 w-275px w-md-300px" data-kt-menu="true">
                                        <!-- 1. Header Informasi GKM (Center-aligned) -->
                                        <div class="menu-item px-3">
                                            <div class="menu-content d-flex flex-column align-items-center text-center px-3 py-2">
                                                @include('partials.user_avatar', ['avatarUser' => auth()->user(), 'fallbackName' => 'Tim GKM', 'size' => '45px', 'extraClass' => 'mb-2'])
                                                <div class="fw-bolder text-gray-800 fs-6 text-uppercase mb-1" style="letter-spacing: 0.5px;">
                                                    {{ auth()->user()->name ?? 'Tim Gugus Kendali Mutu' }}
                                                </div>
                                                <div class="text-muted fs-7 mb-1">
                                                    {{ auth()->user()->nomor_induk ?: (auth()->user()->email ?? 'gkm@gmail.com') }}
                                                </div>
                                                <div class="text-muted fs-7" style="line-height: 1.3;">
                                                    {{ auth()->user()?->program_studi ?: config('simbim.prodi') }}
                                                </div>
                                            </div>
                                        </div>

                                        <!-- 2. Garis Pemisah (Divider) -->
                                        <div class="separator my-2"></div>

                                        <!-- 3. Edit Profil -->
                                        <div class="menu-item px-5">
                                            <a href="{{ route('profile.edit') }}" class="menu-link px-3 py-2 d-flex align-items-center">
                                                <span class="text-gray-700 fs-6 fw-semibold">Edit Profil</span>
                                            </a>
                                        </div>

                                        <!-- 4. Sign Out -->
                                        <div class="menu-item px-5">
                                            <form method="POST" action="{{ route('logout') }}" id="gkm_logout_form" class="m-0 p-0">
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
                            @if (session('success'))
                                <div class="alert alert-dismissible bg-light-success d-flex flex-column flex-sm-row p-5 mb-7 border border-success border-dashed">
                                    <div class="d-flex flex-column pe-0 pe-sm-10 justify-content-center">
                                        <h5 class="mb-1 text-success fw-bolder">Berhasil!</h5>
                                        <span class="text-gray-800 fs-6">{{ session('success') }}</span>
                                    </div>
                                    <button type="button" class="position-absolute position-sm-relative m-2 m-sm-0 top-0 end-0 btn btn-icon ms-sm-auto" data-bs-dismiss="alert">
                                        <i class="fas fa-times fs-4 text-success"></i>
                                    </button>
                                </div>
                            @endif

                            @if (session('error'))
                                <div class="alert alert-dismissible bg-light-danger d-flex flex-column flex-sm-row p-5 mb-7 border border-danger border-dashed">
                                    <div class="d-flex flex-column pe-0 pe-sm-10 justify-content-center">
                                        <h5 class="mb-1 text-danger fw-bolder">Perhatian / Gagal!</h5>
                                        <span class="text-gray-800 fs-6">{{ session('error') }}</span>
                                    </div>
                                    <button type="button" class="position-absolute position-sm-relative m-2 m-sm-0 top-0 end-0 btn btn-icon ms-sm-auto" data-bs-dismiss="alert">
                                        <i class="fas fa-times fs-4 text-danger"></i>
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
                            <span class="text-muted fs-8 ms-2">— Portal GKM &bull; {{ config('simbim.universitas') }}</span>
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
