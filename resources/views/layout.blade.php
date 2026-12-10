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
    <nav class="navbar navbar-expand-lg kost-navbar {{ request()->routeIs('home') ? 'kost-navbar-home' : '' }} sticky-top" aria-label="Navigasi utama">
        <div class="container">
            <a class="navbar-brand kost-navbar-brand" href="{{ route('home') }}">
                <span class="kost-navbar-brand-mark" aria-hidden="true"><i class="bi bi-building"></i></span>
                <span>eM-Kost</span>
            </a>
            <button class="navbar-toggler kost-navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#navbarMain"
                aria-controls="navbarMain" aria-expanded="false" aria-label="Buka navigasi">
                <span class="navbar-toggler-icon"></span>
            </button>
            <div class="collapse navbar-collapse" id="navbarMain">
                <ul class="navbar-nav me-auto mb-2 mb-lg-0 kost-navbar-links">
                    <li class="nav-item"><a class="nav-link {{ request()->routeIs('home') ? 'active' : '' }}" href="{{ route('home') }}" @if (request()->routeIs('home')) aria-current="page" @endif>Beranda</a></li>
                    @unless (auth()->check() && auth()->user()->isTenant())
                        <li class="nav-item"><a class="nav-link {{ request()->routeIs('kamar.*') ? 'active' : '' }}" href="{{ route('kamar.index') }}" @if (request()->routeIs('kamar.*')) aria-current="page" @endif>Kamar</a></li>
                    @endunless
                    <li class="nav-item"><a class="nav-link {{ request()->routeIs('location') ? 'active' : '' }}" href="{{ route('location') }}" @if (request()->routeIs('location')) aria-current="page" @endif>Lokasi</a></li>
                </ul>
                <ul class="navbar-nav mb-2 mb-lg-0 align-items-center kost-navbar-actions">
                    @auth
                        @if (auth()->user()->isTenant())
                            <li class="nav-item dropdown">
                                <button class="nav-link dropdown-toggle" type="button" data-bs-toggle="dropdown" aria-expanded="false">
                                    <i class="bi bi-person-circle me-1" aria-hidden="true"></i>Penghuni
                                </button>
                                <ul class="dropdown-menu dropdown-menu-end">
                                    <li><a class="dropdown-item" href="{{ route('tenant.dashboard') }}">Dashboard</a></li>
                                    <li><a class="dropdown-item" href="{{ route('tenant.payments') }}">Pembayaran</a></li>
                                    <li><a class="dropdown-item" href="{{ route('tenant.riwayat') }}">Riwayat transaksi</a></li>
                                    <li><a class="dropdown-item" href="{{ route('tenant.keluhan.index') }}">Keluhan</a></li>
                                </ul>
                            </li>
                            <li class="nav-item">
                                <a class="nav-link" href="#adminContactModal" data-bs-toggle="modal" data-bs-target="#adminContactModal">
                                    <i class="bi bi-telephone me-1" aria-hidden="true"></i>Hubungi Admin
                                </a>
                            </li>
                        @elseif (auth()->user()->isProspective())
                            <li class="nav-item"><a class="nav-link" href="{{ route('prospective.dashboard') }}">Calon penghuni</a></li>
                            <li class="nav-item">
                                <a class="nav-link" href="#adminContactModal" data-bs-toggle="modal" data-bs-target="#adminContactModal">
                                    <i class="bi bi-telephone me-1" aria-hidden="true"></i>Hubungi Admin
                                </a>
                            </li>
                        @else
                            <li class="nav-item"><a class="nav-link" href="{{ route('dashboard') }}">Dashboard</a></li>
                        @endif
                        <li class="nav-item">
                            <x-profile-menu />
                        </li>
                    @else
                        <li class="nav-item"><a class="nav-link kost-navbar-login" href="{{ route('login') }}">Masuk</a></li>
                        <li class="nav-item"><a class="nav-link kost-navbar-register" href="{{ route('register') }}">Daftar</a></li>
                    @endauth
                    <li class="nav-item ms-lg-1"><x-theme-toggle /></li>
                </ul>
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
