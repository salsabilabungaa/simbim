<!DOCTYPE html>
<html lang="id">
<head>
    <base href="{{ url('/') }}/">
    <title>@yield('title', 'Dashboard Dosen') — BIMASTI</title>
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
            <div class="bg-dark text-white px-6 py-2 d-flex flex-wrap align-items-center justify-content-between shadow-sm" style="z-index: 1000;">
                <div class="d-flex align-items-center gap-2">
                    <span class="badge badge-primary fw-bolder fs-9 px-2 py-1">MODE PEMANTAU KEPALA PRODI (SUPER ADMIN)</span>
                    <span class="fs-8">Anda sedang meninjau <strong>Portal Dosen</strong> sebagai pemantau.</span>
                </div>
                <a href="{{ route('super-admin.beranda') }}" class="btn btn-xs btn-primary py-1 px-3 fs-8 fw-bold">
                    Kembali ke Dasbor Kaprodi
                </a>
            </div>
        @elseif (auth()->check() && auth()->user()->isAdmin())
            <div class="bg-dark text-white px-6 py-2 d-flex flex-wrap align-items-center justify-content-between shadow-sm" style="z-index: 1000;">
                <div class="d-flex align-items-center gap-2">
                    <span class="badge badge-danger fw-bolder fs-9 px-2 py-1">HAK AKSES GLOBAL ADMIN</span>
                    <span class="fs-8">Anda sedang meninjau <strong>Portal Dosen</strong> dalam mode Administrator.</span>
                </div>
                <a href="{{ route('admin.beranda') }}" class="btn btn-xs btn-primary py-1 px-3 fs-8 fw-bold">
                    Kembali ke Admin Panel
                </a>
            </div>
        @endif
        <div class="page d-flex flex-row flex-column-fluid">
            @include('dosen.partials.aside')

            <div class="wrapper d-flex flex-column flex-row-fluid" id="kt_wrapper">
                @include('dosen.partials.header')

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
                            <span class="text-muted fs-8 ms-2">— Portal Dosen Pembimbing & Akademik &bull; {{ config('simbim.universitas') }}</span>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <div id="kt_scrolltop" class="scrolltop" data-kt-scrolltop="true">
        <span class="svg-icon">
            <svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24" fill="none">
                <rect opacity="0.5" x="13" y="6" width="13" height="2" rx="1" transform="rotate(90 13 6)" fill="black" />
                <path d="M12.5657 8.56569L16.75 12.75C17.1642 13.1642 17.8358 13.1642 18.25 12.75C18.6642 12.3358 18.6642 11.6642 18.25 11.25L12.7071 5.70711C12.3166 5.31658 11.6834 5.31658 11.2929 5.70711L5.75 11.25C5.33579 11.6642 5.33579 12.3358 5.75 12.75C6.16421 13.1642 6.83579 13.1642 7.25 12.75L11.4343 8.56569C11.7467 8.25327 12.2533 8.25327 12.5657 8.56569Z" fill="black" />
            </svg>
        </span>
    </div>

    @if (auth()->check() && isset($helpWidgetData))
        @include('partials.help_chat_widget')
    @endif

    <script>var hostUrl = "{{ asset('assets') }}/";</script>
    <script src="{{ asset('assets/plugins/global/plugins.bundle.js') }}"></script>
    <script src="{{ asset('assets/js/scripts.bundle.js') }}"></script>
    <script src="{{ asset('assets/js/simbim-ui.js') }}"></script>
    @stack('scripts')
</body>
</html>
