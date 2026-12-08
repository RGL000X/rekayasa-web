<!DOCTYPE html>
<html lang="id" data-bs-theme="light">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title', 'Kost Rancang')</title>
    {{-- No-flash: set theme sebelum CSS render. --}}
    <script>
        (function () {
            try {
                var t = localStorage.getItem('kost-theme');
                if (t !== 'dark' && t !== 'light') {
                    t = window.matchMedia('(prefers-color-scheme: dark)').matches ? 'dark' : 'light';
                }
                document.documentElement.setAttribute('data-bs-theme', t);
            } catch (e) {}
        })();
    </script>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body>
    <nav class="navbar navbar-expand-lg kost-navbar sticky-top" aria-label="Navigasi utama">
        <div class="container">
            <a class="navbar-brand" href="{{ route('home') }}">
                <i class="bi bi-building kost-icon" aria-hidden="true"></i> Kost Rancang
            </a>
            <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#navbarMain"
                aria-controls="navbarMain" aria-expanded="false" aria-label="Buka navigasi">
                <span class="navbar-toggler-icon"></span>
            </button>
            <div class="collapse navbar-collapse" id="navbarMain">
                <ul class="navbar-nav me-auto mb-2 mb-lg-0">
                    <li class="nav-item"><a class="nav-link" href="{{ route('home') }}">Beranda</a></li>
                    <li class="nav-item"><a class="nav-link" href="{{ route('kamar.index') }}">Kamar</a></li>
                    <li class="nav-item"><a class="nav-link" href="{{ route('facilities') }}">Fasilitas</a></li>
                    <li class="nav-item"><a class="nav-link" href="{{ route('location') }}">Lokasi</a></li>
                </ul>
                <ul class="navbar-nav mb-2 mb-lg-0 align-items-center">
                    @auth
                        @if (auth()->user()->isTenant())
                            {{-- Navbar penghuni (H.2 / desain §3.6) --}}
                            <li class="nav-item"><a class="nav-link" href="{{ route('tenant.dashboard') }}">Dashboard</a></li>
                            <li class="nav-item"><a class="nav-link" href="{{ route('tenant.payments') }}">Pembayaran</a></li>
                            <li class="nav-item"><a class="nav-link" href="{{ route('tenant.riwayat') }}">Riwayat transaksi</a></li>
                            <li class="nav-item"><a class="nav-link" href="{{ route('tenant.keluhan.index') }}">Keluhan</a></li>
                            <li class="nav-item"><a class="nav-link" href="{{ route('notifications.index') }}">Notifikasi</a></li>
                        @else
                            <li class="nav-item"><a class="nav-link" href="{{ route('dashboard') }}">Dashboard</a></li>
                        @endif
                        <li class="nav-item position-relative">
                            <a class="nav-link" href="{{ route('notifications.index') }}" aria-label="Notifikasi">
                                <i class="bi bi-bell kost-icon" aria-hidden="true"></i>
                                @if (auth()->user()->unreadNotifications()->count() > 0)
                                    <span class="position-absolute top-0 start-100 translate-middle badge rounded-pill bg-danger">
                                        {{ auth()->user()->unreadNotifications()->count() }}
                                        <span class="visually-hidden">notifikasi belum dibaca</span>
                                    </span>
                                @endif
                            </a>
                        </li>
                        <li class="nav-item">
                            <form method="POST" action="{{ route('logout') }}" class="d-inline">
                                @csrf
                                <button type="submit" class="btn btn-link nav-link">Keluar</button>
                            </form>
                        </li>
                    @else
                        <li class="nav-item"><a class="nav-link" href="{{ route('login') }}">Masuk</a></li>
                        <li class="nav-item"><a class="nav-link" href="{{ route('register') }}">Daftar</a></li>
                    @endauth
                    <li class="nav-item ms-lg-1"><x-theme-toggle /></li>
                </ul>
            </div>
        </div>
    </nav>

    <main class="container py-4">
        @if (session('status'))
            <div class="alert alert-success" role="alert">{{ session('status') }}</div>
        @endif

        @yield('content')
    </main>

    <footer class="border-top py-4 mt-5">
        <div class="container text-muted small">
            <strong>Kost Rancang</strong> — eM-Kost. Informasi kamar, fasilitas, dan lokasi.
        </div>
    </footer>
</body>
</html>
