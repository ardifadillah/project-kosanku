<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>@yield('title', 'Dashboard Admin') - Kosanku</title>

    <link rel="preload"
          href="{{ asset('vendor/fonts/plus-jakarta-sans/plus-jakarta-sans-latin.woff2') }}"
          as="font"
          type="font/woff2"
          crossorigin>

    <link rel="stylesheet" href="{{ asset('vendor/bootstrap.min.css') }}">
    <link rel="stylesheet" href="{{ asset('vendor/bootstrap-icons/bootstrap-icons.min.css') }}">

    <style nonce="{{ $cspNonce ?? '' }}">
        @include('layouts.partials.theme')
        @include('layouts.partials.polish')
    </style>

    @stack('styles')
</head>

<body id="page-top" class="app app-admin sb-nav-fixed">

    @php
        $adminName = auth()->user()->name ?? 'Admin';
        $adminInitials = collect(explode(' ', trim($adminName)))
            ->filter()
            ->take(2)
            ->map(fn ($word) => mb_strtoupper(mb_substr($word, 0, 1)))
            ->implode('');
    @endphp

    {{-- TOPBAR --}}
    <nav class="sb-topnav" aria-label="Navigasi atas">
        <a class="app-brand" href="{{ route('admin.dashboard') }}">
            <span class="brand-mark" aria-hidden="true">K</span>
            <span>KOSANKU</span>
            <span class="brand-sub d-none d-lg-inline-block">Manajemen Kos</span>
        </a>

        <button id="sidebarToggle"
                class="topbar-toggle"
                type="button"
                aria-label="Buka atau tutup menu navigasi"
                aria-controls="layoutSidenav_nav"
                aria-expanded="true">
            <i class="bi bi-list" aria-hidden="true"></i>
        </button>

        <div class="topnav-caption d-none d-lg-block">
            Panel Administrasi
        </div>

        <div class="sb-topnav-user ms-auto">
            <div class="dropdown">
                <button class="profile-toggle dropdown-toggle"
                        type="button"
                        id="adminProfileDropdown"
                        data-bs-toggle="dropdown"
                        aria-haspopup="true"
                        aria-expanded="false">
                    <span class="avatar small" aria-hidden="true">{{ $adminInitials }}</span>

                    <span class="user-meta">
                        <strong>{{ $adminName }}</strong>
                        <small>Administrator</small>
                    </span>
                </button>

                <div class="dropdown-menu dropdown-menu-end"
                     aria-labelledby="adminProfileDropdown">
                    <div class="dropdown-header">Menu Admin</div>

                    <a class="dropdown-item" href="{{ route('admin.dashboard') }}">
                        <i class="bi bi-speedometer2" aria-hidden="true"></i>
                        Dashboard
                    </a>

                    <a class="dropdown-item" href="{{ route('admin.penghuni.index') }}">
                        <i class="bi bi-people" aria-hidden="true"></i>
                        Manajemen Penghuni
                    </a>

                    <a class="dropdown-item" href="{{ route('admin.pembayaran.index') }}">
                        <i class="bi bi-credit-card" aria-hidden="true"></i>
                        Manajemen Pembayaran
                    </a>

                    <div class="dropdown-divider"></div>

                    <form method="POST" action="{{ route('logout') }}">
                        @csrf

                        <button type="submit" class="dropdown-item text-danger">
                            <i class="bi bi-box-arrow-right" aria-hidden="true"></i>
                            Logout
                        </button>
                    </form>
                </div>
            </div>
        </div>
    </nav>

    <div class="sidebar-backdrop" id="sidebarBackdrop" aria-hidden="true"></div>

    <div id="layoutSidenav">

        <div id="layoutSidenav_nav">
            @include('layouts.partials.sidebar', ['role' => 'admin'])
        </div>

        <div id="layoutSidenav_content">

            <main>
                <div class="container-fluid">

                    <div class="page-header">
                        <div class="page-heading">
                            <h1>@yield('page-title', 'Dashboard Admin')</h1>

                            <p class="page-subtitle-text">
                                @yield('page-subtitle', 'Kelola seluruh aktivitas kos melalui Kosanku.')
                            </p>

                            <ol class="breadcrumb">
                                <li class="breadcrumb-item">
                                    <a href="{{ route('admin.dashboard') }}">Dashboard</a>
                                </li>

                                @hasSection('breadcrumb')
                                    @yield('breadcrumb')
                                @else
                                    <li class="breadcrumb-item active" aria-current="page">
                                        @yield('page-title', 'Dashboard Admin')
                                    </li>
                                @endif
                            </ol>
                        </div>

                        <div class="page-actions">
                            @yield('actions')
                        </div>
                    </div>

                    @yield('content')

                </div>
            </main>

            <footer class="sb-footer">
                <div class="sb-footer-inner">
                    <span>&copy; {{ date('Y') }} Kosanku. Sistem Manajemen Kos.</span>
                    <span class="sb-footer-links">
                        <a href="{{ route('admin.pembayaran.index') }}">Manajemen Pembayaran</a>
                        <span class="dot" aria-hidden="true">&middot;</span>
                        <a href="{{ route('admin.penghuni.index') }}">Penghuni</a>
                    </span>
                </div>
            </footer>

        </div>

    </div>

    <script src="{{ asset('vendor/bootstrap.bundle.min.js') }}"></script>
    <script src="{{ asset('vendor/chart.umd.min.js') }}"></script>
    <link rel="stylesheet" href="{{ asset('vendor/sweetalert2/sweetalert2.min.css') }}">
    <script src="{{ asset('vendor/sweetalert2/sweetalert2.min.js') }}"></script>

    @include('layouts.partials.ui')

    <script nonce="{{ $cspNonce ?? '' }}">
        (function () {
            const button = document.getElementById('sidebarToggle');
            const backdrop = document.getElementById('sidebarBackdrop');

            function closeSidebar() {
                document.body.classList.remove('sb-sidenav-toggled');
                if (button) {
                    button.setAttribute('aria-expanded', 'true');
                }
            }

            if (button) {
                button.addEventListener('click', function (event) {
                    event.preventDefault();

                    const isOpen = document.body.classList.toggle('sb-sidenav-toggled');
                    button.setAttribute('aria-expanded', isOpen ? 'false' : 'true');
                });
            }

            if (backdrop) {
                backdrop.addEventListener('click', closeSidebar);
            }

            document.addEventListener('keydown', function (event) {
                if (event.key === 'Escape') {
                    closeSidebar();
                }
            });

            window.addEventListener('resize', function () {
                if (window.innerWidth >= 992) {
                    closeSidebar();
                }
            });
        })();

        @include('layouts.partials.chart-script')
    </script>

    @stack('scripts')
</body>
</html>
