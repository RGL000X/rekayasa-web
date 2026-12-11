<!DOCTYPE html>
<html lang="id" data-bs-theme="light">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title', 'eM-Kost')</title>
    @include('layouts.partials.theme-init')
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="kost-site-body">
    @php
        $currentUser = auth()->user();
        $isProspectiveUser = $currentUser?->isProspective() ?? false;
        $mobileUnreadCount = $isProspectiveUser ? $currentUser->unreadNotifications()->count() : 0;
    @endphp
    <nav class="navbar navbar-expand-lg kost-navbar {{ request()->routeIs('home') ? 'kost-navbar-home' : '' }} {{ $isProspectiveUser ? 'kost-navbar-prospective' : '' }} sticky-top" aria-label="Navigasi utama">
        <div class="container">
            <a class="navbar-brand kost-navbar-brand" href="{{ route('home') }}">
                <span class="kost-navbar-brand-mark" aria-hidden="true"><i class="bi bi-building"></i></span>
                <span>eM-Kost</span>
            </a>
            <div class="d-flex align-items-center gap-2 ms-auto">
                @if ($isProspectiveUser)
                    <a class="btn kost-navbar-mobile-notification d-lg-none" href="{{ route('notifications.index') }}"
                        aria-label="Notifikasi{{ $mobileUnreadCount > 0 ? ', '.$mobileUnreadCount.' belum dibaca' : '' }}"
                        title="Notifikasi">
                        <i class="bi bi-bell-fill" aria-hidden="true"></i>
                        @if ($mobileUnreadCount > 0)
                            <span class="badge rounded-pill bg-danger">{{ $mobileUnreadCount }}</span>
                        @endif
                    </a>
                @endif
                <button class="navbar-toggler kost-navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#navbarMain"
                    aria-controls="navbarMain" aria-expanded="false" aria-label="Buka navigasi">
                    <span class="navbar-toggler-icon"></span>
                </button>
            </div>
            <div class="collapse navbar-collapse kost-navbar-menu" id="navbarMain">
                <div class="offcanvas-header d-lg-none">
                    <a class="navbar-brand kost-navbar-brand" href="{{ route('home') }}">
                        <span class="kost-navbar-brand-mark" aria-hidden="true"><i class="bi bi-building"></i></span>
                        <span id="navbarMainLabel">Menu eM-Kost</span>
                    </a>
                    <button type="button" class="btn-close" data-bs-toggle="collapse" data-bs-target="#navbarMain"
                        aria-controls="navbarMain" aria-label="Tutup menu"></button>
                </div>
                <div class="offcanvas-body">
                    <ul class="navbar-nav me-auto mb-2 mb-lg-0 kost-navbar-links">
                        @auth
                            @if (auth()->user()->isProspective())
                                <li class="nav-item">
                                    <a class="nav-link {{ request()->routeIs('prospective.dashboard') ? 'active' : '' }}"
                                        href="{{ route('prospective.dashboard') }}"
                                        @if (request()->routeIs('prospective.dashboard')) aria-current="page" @endif>
                                        <i class="bi bi-grid-1x2-fill me-1" aria-hidden="true"></i>Calon penghuni
                                    </a>
                                </li>
                                <li class="nav-item">
                                    <a class="nav-link {{ request()->routeIs('kamar.*') ? 'active' : '' }}"
                                        href="{{ route('kamar.index') }}"
                                        @if (request()->routeIs('kamar.*')) aria-current="page" @endif>
                                        <i class="bi bi-door-open me-1" aria-hidden="true"></i>Kamar
                                    </a>
                                </li>
                                <li class="nav-item d-lg-none">
                                    <a class="nav-link kost-navbar-mobile-notification-link {{ request()->routeIs('notifications.*') ? 'active' : '' }}"
                                        href="{{ route('notifications.index') }}"
                                        aria-label="Notifikasi{{ $mobileUnreadCount > 0 ? ', '.$mobileUnreadCount.' belum dibaca' : '' }}"
                                        @if (request()->routeIs('notifications.*')) aria-current="page" @endif>
                                        <i class="bi bi-bell-fill" aria-hidden="true"></i>
                                        <span>Notifikasi</span>
                                        @if ($mobileUnreadCount > 0)
                                            <span class="badge rounded-pill text-bg-primary ms-auto">{{ $mobileUnreadCount }}</span>
                                        @endif
                                    </a>
                                </li>
                                <li class="nav-item">
                                    <a class="nav-link" href="#adminContactModal" data-bs-toggle="modal" data-bs-target="#adminContactModal">
                                        <i class="bi bi-telephone me-1" aria-hidden="true"></i>Hubungi Admin
                                    </a>
                                </li>
                            @elseif (auth()->user()->isTenant())
                                <li class="nav-item dropdown">
                                    <button class="nav-link dropdown-toggle {{ request()->routeIs('tenant.*') ? 'active' : '' }}" type="button" data-bs-toggle="dropdown" aria-expanded="false">
                                        <i class="bi bi-person-circle me-1" aria-hidden="true"></i>Penghuni
                                    </button>
                                    <ul class="dropdown-menu dropdown-menu-end">
                                        <li><a class="dropdown-item" href="{{ route('tenant.dashboard') }}">Dashboard</a></li>
                                        <li><a class="dropdown-item" href="{{ route('tenant.payments') }}">Pembayaran</a></li>
                                        <li><a class="dropdown-item" href="{{ route('tenant.riwayat') }}">Riwayat transaksi</a></li>
                                        <li><a class="dropdown-item" href="{{ route('tenant.keluhan.index') }}">Keluhan</a></li>
                                    </ul>
                                </li>
                                <li class="nav-item d-lg-none">
                                    <a class="nav-link {{ request()->routeIs('notifications.*') ? 'active' : '' }}"
                                        href="{{ route('notifications.index') }}"
                                        @if (request()->routeIs('notifications.*')) aria-current="page" @endif>
                                        <i class="bi bi-bell-fill me-1" aria-hidden="true"></i>Notifikasi
                                    </a>
                                </li>
                                <li class="nav-item">
                                    <a class="nav-link" href="#adminContactModal" data-bs-toggle="modal" data-bs-target="#adminContactModal">
                                        <i class="bi bi-telephone me-1" aria-hidden="true"></i>Hubungi Admin
                                    </a>
                                </li>
                            @else
                                <li class="nav-item"><a class="nav-link" href="{{ route('dashboard') }}">Dashboard</a></li>
                            @endif
                            <li class="nav-item kost-navbar-mobile-section d-lg-none"><span>Jelajahi</span></li>
                        @endauth
                        <li class="nav-item"><a class="nav-link {{ request()->routeIs('home') ? 'active' : '' }}" href="{{ route('home') }}" @if (request()->routeIs('home')) aria-current="page" @endif>Beranda</a></li>
                        @if (! auth()->check() || (! auth()->user()->isTenant() && ! auth()->user()->isProspective()))
                            <li class="nav-item"><a class="nav-link {{ request()->routeIs('kamar.*') ? 'active' : '' }}" href="{{ route('kamar.index') }}" @if (request()->routeIs('kamar.*')) aria-current="page" @endif>Kamar</a></li>
                        @endif
                        <li class="nav-item"><a class="nav-link {{ request()->routeIs('location') ? 'active' : '' }}" href="{{ route('location') }}" @if (request()->routeIs('location')) aria-current="page" @endif>Lokasi</a></li>
                    </ul>
                    <ul class="navbar-nav mb-2 mb-lg-0 align-items-center kost-navbar-actions">
                        @auth
                            <li class="nav-item">
                                <x-profile-menu />
                            </li>
                        @else
                            <li class="nav-item"><a class="nav-link kost-navbar-login" href="{{ route('login') }}">Masuk</a></li>
                            <li class="nav-item"><a class="nav-link kost-navbar-register" href="{{ route('register') }}">Daftar</a></li>
                        @endauth
                        <li class="nav-item ms-lg-1 kost-theme-nav-item">
                            <span class="kost-theme-nav-label d-lg-none">Tampilan</span>
                            <x-theme-toggle />
                        </li>
                    </ul>
                </div>
            </div>
        </div>
    </nav>

    <main class="container py-4 kost-site-main">
        <x-flash-message :message="session('status')" :type="session('status_type', 'success')" />

        @yield('content')
    </main>

    <footer class="kost-site-footer">
        <div class="container">
            <div class="row g-4 kost-site-footer-main">
                <div class="col-12 col-lg-5">
                    <a class="kost-site-footer-brand" href="{{ route('home') }}">
                        <span class="kost-site-footer-brand-icon"><i class="bi bi-building" aria-hidden="true"></i></span>
                        <span>eM-Kost</span>
                    </a>
                    <p class="kost-site-footer-description">
                        Temukan kamar kos bulanan yang nyaman dengan informasi harga dan ketersediaan yang jelas.
                    </p>
                    <p class="kost-site-footer-address">
                        <i class="bi bi-geo-alt" aria-hidden="true"></i>
                        <span>Gang Pasansa, Kabupaten Landak, Kalimantan Barat</span>
                    </p>
                </div>
                <div class="col-6 col-lg-3">
                    <h2 class="kost-site-footer-heading">Jelajahi</h2>
                    <nav class="kost-site-footer-links" aria-label="Navigasi footer">
                        <a href="{{ route('home') }}">Beranda</a>
                        <a href="{{ route('kamar.index') }}">Lihat kamar</a>
                        <a href="{{ route('location') }}">Lokasi</a>
                    </nav>
                </div>
                <div class="col-6 col-lg-4">
                    <h2 class="kost-site-footer-heading">Butuh informasi?</h2>
                    <p class="kost-site-footer-contact-copy">Lihat lokasi atau hubungi kami untuk bertanya tentang kamar.</p>
                    <a class="kost-site-footer-contact-link" href="{{ route('location') }}">
                        Hubungi eM-Kost <i class="bi bi-arrow-up-right" aria-hidden="true"></i>
                    </a>
                </div>
            </div>
            <div class="kost-site-footer-bottom">
                <span>© {{ now()->year }} eM-Kost. Informasi kamar dan lokasi.</span>
                <a href="{{ route('home') }}">Hunian nyaman, tinggal tenang.</a>
            </div>
        </div>
    </footer>
    <x-admin-contact-modal />
    @auth
        <x-notification-modal />
    @endauth
</body>
</html>
