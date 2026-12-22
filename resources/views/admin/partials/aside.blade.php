<div id="kt_aside" class="aside aside-dark aside-hoverable" data-kt-drawer="true" data-kt-drawer-name="aside" data-kt-drawer-activate="{default: true, lg: false}" data-kt-drawer-overlay="true" data-kt-drawer-width="{default:'200px', '300px': '255px'}" data-kt-drawer-direction="start" data-kt-drawer-toggle="#kt_aside_mobile_toggle">
    <div class="aside-logo flex-column-auto" id="kt_aside_logo">
        <a href="{{ route('admin.beranda') }}" class="d-flex align-items-center">
            <img alt="BIMASTI" src="{{ asset('assets/media/logos/psti-icon.png') }}?v={{ @filemtime(public_path('assets/media/logos/psti-icon.png')) }}" class="psti-brand-icon logo-default me-2" />
            <img alt="BIMASTI" src="{{ asset('assets/media/logos/psti-icon.png') }}?v={{ @filemtime(public_path('assets/media/logos/psti-icon.png')) }}" class="psti-brand-icon logo-minimize d-none" />
            <span class="badge badge-navy fw-bolder fs-8 px-2 py-1 logo-default">ADMIN</span>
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

                <!-- 1. Beranda Section -->
                <div class="menu-item">
                    <div class="menu-content pt-4 pb-2">
                        <span class="menu-section text-muted text-uppercase fs-8 ls-1">Menu Utama</span>
                    </div>
                </div>

                <div class="menu-item">
                    <a class="menu-link {{ request()->routeIs('admin.beranda*') ? 'active' : '' }}" href="{{ route('admin.beranda') }}" title="Dashboard Admin">
                        <span class="menu-icon">
                            <i class="fas fa-th-large fs-4"></i>
                        </span>
                        <span class="menu-title">Dashboard Admin</span>
                    </a>
                </div>

                <!-- 2. Manajemen Pengguna Section -->
                <div class="menu-item">
                    <div class="menu-content pt-6 pb-2">
                        <span class="menu-section text-muted text-uppercase fs-8 ls-1">Manajemen Pengguna</span>
                    </div>
                </div>

                <div class="menu-item">
                    <a class="menu-link {{ request()->routeIs('admin.users*') ? 'active' : '' }}" href="{{ route('admin.users.index') }}" title="Kelola Akun">
                        <span class="menu-icon">
                            <i class="fas fa-users-cog fs-4"></i>
                        </span>
                        <span class="menu-title">Kelola Akun</span>
                    </a>
                </div>

                <!-- 3. Pemantauan -->
                <div class="menu-item">
                    <div class="menu-content pt-6 pb-2">
                        <span class="menu-section text-muted text-uppercase fs-8 ls-1">Pemantauan</span>
                    </div>
                </div>

                <!-- Data Mahasiswa (Dropdown: Bimbingan Akademik & Bimbingan Skripsi) -->
                <div data-kt-menu-trigger="click" class="menu-item menu-accordion {{ request()->routeIs('admin.monitoring.mahasiswa*') ? 'here show' : '' }}">
                    <span class="menu-link" title="Data Mahasiswa">
                        <span class="menu-icon">
                            <i class="fas fa-user-graduate fs-4"></i>
                        </span>
                        <span class="menu-title">Data Mahasiswa</span>
                        <span class="menu-arrow"></span>
                    </span>
                    <div class="menu-sub menu-sub-accordion">
                        <div class="menu-item">
                            <a class="menu-link {{ request()->routeIs('admin.monitoring.mahasiswa.akademik*') || (request()->routeIs('admin.monitoring.mahasiswa') && request('tipe') === 'akademik') ? 'active' : '' }}" href="{{ route('admin.monitoring.mahasiswa.akademik') }}">
                                <span class="menu-bullet">
                                    <span class="bullet bullet-dot"></span>
                                </span>
                                <span class="menu-title">Bimbingan Akademik</span>
                            </a>
                        </div>
                        <div class="menu-item">
                            <a class="menu-link {{ request()->routeIs('admin.monitoring.mahasiswa.skripsi*') || (request()->routeIs('admin.monitoring.mahasiswa') && request('tipe') === 'skripsi') ? 'active' : '' }}" href="{{ route('admin.monitoring.mahasiswa.skripsi') }}">
                                <span class="menu-bullet">
                                    <span class="bullet bullet-dot"></span>
                                </span>
                                <span class="menu-title">Bimbingan Skripsi</span>
                            </a>
                        </div>
                    </div>
                </div>

                <div class="menu-item">
                    <a class="menu-link {{ request()->routeIs('admin.monitoring.dosen*') ? 'active' : '' }}" href="{{ route('admin.monitoring.dosen') }}" title="Data Dosen">
                        <span class="menu-icon">
                            <i class="fas fa-chalkboard-teacher fs-4"></i>
                        </span>
                        <span class="menu-title">Data Dosen</span>
                    </a>
                </div>

                <div class="menu-item">
                    <a class="menu-link {{ request()->routeIs('admin.monitoring.dewan-skripsi*') ? 'active' : '' }}" href="{{ route('admin.monitoring.dewan-skripsi') }}" title="Data Dewan Skripsi">
                        <span class="menu-icon">
                            <i class="fas fa-user-tie fs-4"></i>
                        </span>
                        <span class="menu-title">Data Dewan Skripsi</span>
                    </a>
                </div>

                <div class="menu-item">
                    <a class="menu-link {{ request()->routeIs('admin.monitoring.gkm*') ? 'active' : '' }}" href="{{ route('admin.monitoring.gkm') }}" title="Data GKM (Kendali Mutu)">
                        <span class="menu-icon">
                            <i class="fas fa-shield-alt fs-4"></i>
                        </span>
                        <span class="menu-title">Data GKM (Kendali Mutu)</span>
                    </a>
                </div>

                <!-- Kebutuhan Akreditasi (Dropdown 3 Button: Riwayat Bimbingan Akademik, Riwayat Bimbingan Skripsi, Dokumen Skripsi) -->
                <div data-kt-menu-trigger="click" class="menu-item menu-accordion {{ request()->routeIs('admin.akreditasi*') ? 'here show' : '' }}">
                    <span class="menu-link" title="Kebutuhan Akreditasi">
                        <span class="menu-icon">
                            <i class="fas fa-folder-open fs-4"></i>
                        </span>
                        <span class="menu-title">Kebutuhan Akreditasi</span>
                        <span class="menu-arrow"></span>
                    </span>
                    <div class="menu-sub menu-sub-accordion">
                        <div class="menu-item">
                            <a class="menu-link {{ request()->routeIs('admin.akreditasi.akademik*') ? 'active' : '' }}" href="{{ route('admin.akreditasi.akademik') }}">
                                <span class="menu-bullet">
                                    <span class="bullet bullet-dot"></span>
                                </span>
                                <span class="menu-title">Riwayat Bimbingan Akademik</span>
                            </a>
                        </div>
                        <div class="menu-item">
                            <a class="menu-link {{ request()->routeIs('admin.akreditasi.skripsi*') ? 'active' : '' }}" href="{{ route('admin.akreditasi.skripsi') }}">
                                <span class="menu-bullet">
                                    <span class="bullet bullet-dot"></span>
                                </span>
                                <span class="menu-title">Riwayat Bimbingan Skripsi</span>
                            </a>
                        </div>
                        <div class="menu-item">
                            <a class="menu-link {{ request()->routeIs('admin.akreditasi.dokumen*') ? 'active' : '' }}" href="{{ route('admin.akreditasi.dokumen-skripsi') }}">
                                <span class="menu-bullet">
                                    <span class="bullet bullet-dot"></span>
                                </span>
                                <span class="menu-title">Dokumen Skripsi</span>
                            </a>
                        </div>
                    </div>
                </div>

                <!-- 4. Integrasi Sistem -->
                <div class="menu-item">
                    <div class="menu-content pt-6 pb-2">
                        <span class="menu-section text-muted text-uppercase fs-8 ls-1">Integrasi Sistem</span>
                    </div>
                </div>

                <div class="menu-item">
                    <a class="menu-link {{ request()->routeIs('admin.api-keys*') ? 'active' : '' }}" href="{{ route('admin.api-keys.index') }}" title="API Key">
                        <span class="menu-icon">
                            <i class="fas fa-key fs-4"></i>
                        </span>
                        <span class="menu-title">API Key</span>
                    </a>
                </div>

                <!-- 5. Alur Tugas Akhir & Arsip (Terhubung Dewan Skripsi) -->
                <div class="menu-item">
                    <div class="menu-content pt-6 pb-2">
                        <span class="menu-section text-muted text-uppercase fs-8 ls-1">Syarat &amp; Arsip Tugas Akhir</span>
                    </div>
                </div>

                <div class="menu-item">
                    <a class="menu-link {{ request()->routeIs('admin.syarat-kualifikasi*') ? 'active' : '' }}" href="{{ route('admin.syarat-kualifikasi.index') }}" title="Syarat Uji Kualifikasi (4 Berkas)">
                        <span class="menu-icon">
                            <i class="fas fa-clipboard-check fs-4"></i>
                        </span>
                        <span class="menu-title">Syarat Uji Kualifikasi</span>
                    </a>
                </div>

                <div class="menu-item">
                    <a class="menu-link {{ request()->routeIs('admin.syarat-sidang*') ? 'active' : '' }}" href="{{ route('admin.syarat-sidang.index') }}" title="Syarat Ujian Sidang (15 Berkas)">
                        <span class="menu-icon">
                            <i class="fas fa-file-alt fs-4"></i>
                        </span>
                        <span class="menu-title">Syarat Sidang (15 Berkas)</span>
                    </a>
                </div>

                <div class="menu-item">
                    <a class="menu-link {{ request()->routeIs('admin.berkas-pasca-sidang*') ? 'active' : '' }}" href="{{ route('admin.berkas-pasca-sidang.index') }}" title="Berkas Pasca Sidang (5 Berkas)">
                        <span class="menu-icon">
                            <i class="fas fa-folder-plus fs-4"></i>
                        </span>
                        <span class="menu-title">Berkas Pasca Sidang (5)</span>
                    </a>
                </div>

                <div class="menu-item">
                    <a class="menu-link {{ request()->routeIs('admin.logbook-bimbingan*') ? 'active' : '' }}" href="{{ route('admin.logbook-bimbingan.index') }}" title="Logbook Bimbingan (Min. 12x)">
                        <span class="menu-icon">
                            <i class="fas fa-book fs-4"></i>
                        </span>
                        <span class="menu-title">Logbook Bimbingan</span>
                    </a>
                </div>

                <div class="menu-item">
                    <a class="menu-link {{ request()->routeIs('admin.pusat-cetak*') ? 'active' : '' }}" href="{{ route('admin.pusat-cetak.index') }}" title="Pusat Cetak & Arsip Evidence">
                        <span class="menu-icon">
                            <i class="fas fa-print fs-4"></i>
                        </span>
                        <span class="menu-title">Pusat Cetak &amp; Arsip</span>
                    </a>
                </div>

                <!-- 6. Pusat Bantuan & Aduan -->
                <div class="menu-item">
                    <div class="menu-content pt-6 pb-2">
                        <span class="menu-section text-muted text-uppercase fs-8 ls-1">Pusat Bantuan &amp; Aduan</span>
                    </div>
                </div>

                <div class="menu-item">
                    <a class="menu-link {{ request()->routeIs('admin.laporan-bimbingan*') ? 'active' : '' }}" href="{{ route('admin.laporan-bimbingan.index') }}" title="Laporan Kendala (Help)">
                        <span class="menu-icon">
                            <i class="fas fa-headset fs-4"></i>
                        </span>
                        <span class="menu-title">Laporan Kendala (Help)</span>
                        @if (($openHelpReportCount ?? 0) > 0)
                            <span class="badge badge-primary badge-circle fw-bolder fs-8 ms-2">{{ $openHelpReportCount }}</span>
                        @endif
                    </a>
                </div>
            </div>
        </div>
    </div>
</div>

