<!DOCTYPE html>
<html lang="id" data-bs-theme="light">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title', 'Admin — eM-Kost')</title>
    @include('layouts.partials.theme-init')
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body>
    @php($navGroups = [
        [
            'label' => 'Prioritas',
            'items' => [
                ['route' => 'admin.dashboard', 'active' => 'admin.dashboard', 'label' => 'Dashboard', 'icon' => 'grid'],
                ['route' => 'admin.bookings.index', 'active' => 'admin.bookings.*', 'label' => 'Pemesanan', 'icon' => 'calendar-check'],
                ['route' => 'admin.pembayaran.index', 'active' => 'admin.pembayaran.*', 'label' => 'Pembayaran', 'icon' => 'wallet2'],
            ],
        ],
        [
            'label' => 'Pengelolaan',
            'items' => [
                ['route' => 'admin.kamar.index', 'active' => 'admin.kamar.*', 'label' => 'Kamar', 'icon' => 'door-open'],
                ['route' => 'admin.penghuni.index', 'active' => 'admin.penghuni.*', 'label' => 'Penghuni', 'icon' => 'people'],
                ['route' => 'admin.invoices.index', 'active' => 'admin.invoices.*', 'label' => 'Tagihan', 'icon' => 'receipt'],
                ['route' => 'admin.keluhan.index', 'active' => 'admin.keluhan.*', 'label' => 'Keluhan', 'icon' => 'chat-square-text'],
            ],
        ],
        [
            'label' => 'Laporan & pembaruan',
            'items' => [
                ['route' => 'admin.laporan.index', 'active' => 'admin.laporan.*', 'label' => 'Laporan Keuangan', 'icon' => 'file-earmark-bar-graph'],
                ['route' => 'notifications.index', 'active' => 'notifications.*', 'label' => 'Notifikasi', 'icon' => 'bell'],
            ],
        ],
    ])
    <div class="container-fluid admin-shell">
        <div class="row">
            <aside class="col-lg-3 col-xl-2 d-none d-lg-block">
                <nav class="kost-sidebar" aria-label="Navigasi admin">
                    <a class="kost-brand" href="{{ route('admin.dashboard') }}">
                        <span class="kost-brand-mark"><i class="bi bi-house-door" aria-hidden="true"></i></span>
                        <span>eM-Kost</span>
                    </a>
                    @include('layouts.partials.sidebar-nav', ['navGroups' => $navGroups, 'navId' => 'admin-sidebar'])
                </nav>
            </aside>

            <div class="col-12 col-lg-9 col-xl-10 py-3 py-lg-4">
                <div class="kost-topbar">
                    <div class="d-flex align-items-center gap-2 min-w-0">
                        <button class="btn btn-outline-secondary d-lg-none" type="button"
                            data-bs-toggle="offcanvas" data-bs-target="#kostSidebarOffcanvas"
                            aria-controls="kostSidebarOffcanvas" aria-label="Buka menu admin">
                            <i class="bi bi-list kost-icon" aria-hidden="true"></i>
                        </button>
                        <span class="kost-topbar-title" aria-hidden="true">@yield('page_title', 'Dashboard')</span>
                    </div>
                    <div class="d-flex align-items-center gap-2 kost-topbar-actions">
                        @include('layouts.partials.topbar-search', ['navGroups' => $navGroups])
                        <x-profile-menu />
                        <x-theme-toggle />
                    </div>
                </div>

                <main>
                    @if (session('status') && ! session('room_added'))
                        <x-flash-message :message="session('status')" :type="session('status_type', 'success')" />
                    @endif

                    @if (session('invalid'))
                        <x-flash-message :message="session('invalid')" type="danger" />
                    @endif

                    @yield('content')
                </main>
            </div>

            <div class="offcanvas offcanvas-start kost-mobile-menu" tabindex="-1" id="kostSidebarOffcanvas" aria-labelledby="kostSidebarOffcanvasLabel">
                <div class="offcanvas-header">
                    <h2 class="visually-hidden" id="kostSidebarOffcanvasLabel">Menu admin eM-Kost</h2>
                    <a class="kost-brand" href="{{ route('admin.dashboard') }}">
                        <span class="kost-brand-mark"><i class="bi bi-house-door" aria-hidden="true"></i></span>
                        <span>eM-Kost</span>
                    </a>
                    <button type="button" class="btn-close" data-bs-dismiss="offcanvas" aria-label="Tutup"></button>
                </div>
                <div class="offcanvas-body">
                    <nav class="kost-sidebar kost-mobile-nav" aria-label="Navigasi admin mobile">
                        @include('layouts.partials.sidebar-nav', ['navGroups' => $navGroups, 'navId' => 'admin-mobile-sidebar'])
                    </nav>
                </div>
            </div>
        </div>
    </div>

    @include('layouts.partials.topbar-search-modal', ['navGroups' => $navGroups])
    @include('admin.rooms._added-modal')
    @include('components.confirm-modal')
    <x-notification-modal />
</body>
</html>
