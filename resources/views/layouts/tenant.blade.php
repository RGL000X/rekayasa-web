<!DOCTYPE html>
<html lang="id" data-bs-theme="light">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title', 'Penghuni — eM-Kost')</title>
    @include('layouts.partials.theme-init')
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body>
    @php($navGroups = [
        [
            'label' => 'Penghuni',
            'items' => [
                ['route' => 'tenant.dashboard', 'active' => 'tenant.dashboard', 'label' => 'Dashboard', 'icon' => 'grid'],
                ['route' => 'tenant.payments', 'active' => 'tenant.payments', 'label' => 'Pembayaran', 'icon' => 'wallet2'],
                ['route' => 'tenant.riwayat', 'active' => 'tenant.riwayat', 'label' => 'Riwayat transaksi', 'icon' => 'receipt'],
                ['route' => 'tenant.keluhan.index', 'active' => 'tenant.keluhan.*', 'label' => 'Keluhan', 'icon' => 'chat-square-text'],
            ],
        ],
        [
            'label' => 'Lainnya',
            'items' => [
                ['route' => 'notifications.index', 'active' => 'notifications.*', 'label' => 'Notifikasi', 'icon' => 'bell'],
            ],
        ],
        [
            'label' => 'Situs',
            'items' => [
                ['route' => 'home', 'active' => 'home', 'label' => 'Beranda', 'icon' => 'house'],
            ],
        ],
        [
            'label' => 'Bantuan',
            'items' => [
                ['href' => '#adminContactModal', 'modal' => 'adminContactModal', 'label' => 'Hubungi Admin', 'icon' => 'telephone'],
            ],
        ],
    ])
    <div class="container-fluid tenant-shell">
        <div class="row">
            <aside class="col-lg-3 col-xl-2 d-none d-lg-block p-3 p-lg-3">
                <nav class="kost-sidebar" aria-label="Menu penghuni">
                    <a class="kost-brand" href="{{ route('tenant.dashboard') }}">
                        <span class="kost-brand-mark"><i class="bi bi-house-door" aria-hidden="true"></i></span>
                        <span>eM-Kost</span>
                    </a>
                    @include('layouts.partials.sidebar-nav', ['navGroups' => $navGroups, 'navId' => 'tenant-sidebar'])
                </nav>
            </aside>

            <div class="col-12 col-lg-9 col-xl-10 py-3 py-lg-4">
                <div class="kost-topbar">
                    <div class="d-flex align-items-center gap-2 min-w-0">
                        <button class="btn btn-outline-secondary d-lg-none" type="button"
                            data-bs-toggle="offcanvas" data-bs-target="#kostTenantOffcanvas"
                            aria-controls="kostTenantOffcanvas" aria-label="Buka menu penghuni">
                            <i class="bi bi-list kost-icon" aria-hidden="true"></i>
                        </button>
                        <span class="kost-topbar-title" aria-hidden="true">@yield('page_title', 'Penghuni')</span>
                    </div>
                    <div class="d-flex align-items-center gap-2 kost-topbar-actions">
                        @include('layouts.partials.topbar-search', ['navGroups' => $navGroups])
                        <x-profile-menu />
                        <x-theme-toggle />
                    </div>
                </div>

                <main>
                    <x-flash-message :message="session('status')" :type="session('status_type', 'success')" />

                    @yield('content')
                </main>
            </div>

            <div class="offcanvas offcanvas-start kost-mobile-menu" tabindex="-1" id="kostTenantOffcanvas" aria-labelledby="kostTenantOffcanvasLabel">
                <div class="offcanvas-header">
                    <h2 class="visually-hidden" id="kostTenantOffcanvasLabel">Menu penghuni eM-Kost</h2>
                    <a class="kost-brand" href="{{ route('tenant.dashboard') }}">
                        <span class="kost-brand-mark"><i class="bi bi-house-door" aria-hidden="true"></i></span>
                        <span>eM-Kost</span>
                    </a>
                    <button type="button" class="btn-close" data-bs-dismiss="offcanvas" aria-label="Tutup"></button>
                </div>
                <div class="offcanvas-body">
                    <nav class="kost-sidebar kost-mobile-nav" aria-label="Navigasi penghuni mobile">
                        @include('layouts.partials.sidebar-nav', ['navGroups' => $navGroups, 'navId' => 'tenant-mobile-sidebar'])
                    </nav>
                </div>
            </div>
        </div>
    </div>
    @include('layouts.partials.topbar-search-modal', ['navGroups' => $navGroups])
    @if (session('tenant_activation_welcome'))
        <div class="modal fade tenant-welcome-modal" id="tenantActivationWelcomeModal" tabindex="-1"
             aria-labelledby="tenantActivationWelcomeTitle" aria-describedby="tenantActivationWelcomeMessage" aria-hidden="true">
            <div class="modal-dialog modal-dialog-centered">
                <div class="modal-content">
                    <div class="modal-body text-center">
                        <div class="tenant-welcome-celebration" aria-hidden="true">
                            <i class="bi bi-stars"></i>
                            <i class="bi bi-balloon-heart-fill"></i>
                            <i class="bi bi-stars"></i>
                        </div>
                        <span class="kost-status-badge kost-status-badge-success mb-3">AKUN TERVERIFIKASI</span>
                        <div class="tenant-welcome-icon mx-auto mb-3" aria-hidden="true">
                            <i class="bi bi-house-heart-fill"></i>
                        </div>
                        <h2 class="h3 mb-2" id="tenantActivationWelcomeTitle">Selamat, {{ auth()->user()->name }}!</h2>
                        <p class="text-muted mb-4" id="tenantActivationWelcomeMessage">
                            Anda resmi menjadi penghuni <strong>Kost Rancang</strong>. Sekarang Anda dapat mengakses informasi kamar, tagihan, dan layanan penghuni.
                        </p>
                        <button type="button" class="btn btn-primary px-4" data-bs-dismiss="modal">
                            Mulai gunakan dashboard <i class="bi bi-arrow-right ms-1" aria-hidden="true"></i>
                        </button>
                    </div>
                </div>
            </div>
        </div>
    @endif
    <x-admin-contact-modal />
    <x-notification-modal />
</body>
</html>
