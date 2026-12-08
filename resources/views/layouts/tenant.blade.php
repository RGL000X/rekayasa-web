<!DOCTYPE html>
<html lang="id" data-bs-theme="light">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title', 'Penghuni — Kost Rancang')</title>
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
    <div class="container-fluid">
        <div class="row">
            {{-- Sidebar penghuni responsif + offcanvas mobile --}}
            <aside class="col-12 col-lg-3 col-xl-2 p-3 p-lg-3">
                <nav class="kost-sidebar" aria-label="Menu penghuni">
                    <a class="kost-brand" href="{{ route('tenant.dashboard') }}">
                        <i class="bi bi-building kost-icon" aria-hidden="true"></i> Kost Rancang
                    </a>

                    <button class="btn btn-outline-secondary btn-sm d-lg-none w-100 mb-2" type="button"
                        data-bs-toggle="offcanvas" data-bs-target="#kostTenantOffcanvas" aria-controls="kostTenantOffcanvas" aria-label="Buka menu">
                        <i class="bi bi-list kost-icon" aria-hidden="true"></i> Menu
                    </button>

                    @php($items = [
                        ['route' => 'tenant.dashboard', 'label' => 'Dashboard', 'icon' => 'speedometer2'],
                        ['route' => 'tenant.payments', 'label' => 'Pembayaran', 'icon' => 'credit-card'],
                        ['route' => 'tenant.riwayat', 'label' => 'Riwayat transaksi', 'icon' => 'receipt'],
                        ['route' => 'tenant.keluhan.index', 'label' => 'Keluhan', 'icon' => 'chat-square-text'],
                        ['route' => 'notifications.index', 'label' => 'Notifikasi', 'icon' => 'bell'],
                        ['route' => 'kamar.index', 'label' => 'Kamar', 'icon' => 'door-open'],
                    ])

                    <ul class="list-unstyled mb-0 d-none d-lg-block">
                        @foreach ($items as $item)
                            <li><a href="{{ route($item['route']) }}" class="kost-nav-link {{ request()->routeIs($item['route']) ? 'active' : '' }}">
                                <i class="bi bi-{{ $item['icon'] }} kost-icon" aria-hidden="true"></i> {{ $item['label'] }}
                            </a></li>
                        @endforeach
                    </ul>
                </nav>

                <div class="offcanvas offcanvas-start" tabindex="-1" id="kostTenantOffcanvas" aria-labelledby="kostTenantOffcanvasLabel">
                    <div class="offcanvas-header">
                        <h2 class="offcanvas-title h5" id="kostTenantOffcanvasLabel">Menu penghuni</h2>
                        <button type="button" class="btn-close" data-bs-dismiss="offcanvas" aria-label="Tutup"></button>
                    </div>
                    <div class="offcanvas-body">
                        <ul class="list-unstyled mb-0">
                            @foreach ($items as $item)
                                <li><a href="{{ route($item['route']) }}" class="kost-nav-link {{ request()->routeIs($item['route']) ? 'active' : '' }}">
                                    <i class="bi bi-{{ $item['icon'] }} kost-icon" aria-hidden="true"></i> {{ $item['label'] }}
                                </a></li>
                            @endforeach
                        </ul>
                    </div>
                </div>
            </aside>

            <div class="col-12 col-lg-9 col-xl-10 py-3 py-lg-4">
                <div class="kost-topbar">
                    <nav aria-label="breadcrumb">
                        <ol class="breadcrumb mb-0 small">
                            <li class="breadcrumb-item"><a href="{{ route('home') }}">Kost Rancang</a></li>
                            <li class="breadcrumb-item active" aria-current="page">@yield('page_title', 'Penghuni')</li>
                        </ol>
                    </nav>
                    <div class="d-flex align-items-center gap-2">
                        <a class="nav-link position-relative px-2" href="{{ route('notifications.index') }}" aria-label="Notifikasi">
                            <i class="bi bi-bell kost-icon" aria-hidden="true"></i>
                            @if (auth()->user()->unreadNotifications()->count() > 0)
                                <span class="position-absolute top-0 start-100 translate-middle badge rounded-pill bg-danger">
                                    {{ auth()->user()->unreadNotifications()->count() }}<span class="visually-hidden">notifikasi belum dibaca</span>
                                </span>
                            @endif
                        </a>
                        <x-theme-toggle />
                        <div class="dropdown">
                            <button class="btn btn-outline-secondary btn-sm dropdown-toggle d-flex align-items-center gap-2" type="button"
                                data-bs-toggle="dropdown" aria-expanded="false" aria-label="Profil pengguna">
                                <i class="bi bi-person-circle kost-icon" aria-hidden="true"></i>
                                <span class="d-none d-sm-inline">{{ auth()->user()->name }}</span>
                            </button>
                            <ul class="dropdown-menu dropdown-menu-end">
                                <li><span class="dropdown-item-text small text-muted">{{ auth()->user()->email }}<br>peran: {{ \App\Support\StatusLabels::role(auth()->user()->role) }}</span></li>
                                <li><hr class="dropdown-divider"></li>
                                <li>
                                    <form method="POST" action="{{ route('logout') }}" class="px-3 py-1">
                                        @csrf
                                        <button type="submit" class="btn btn-outline-secondary btn-sm w-100"><i class="bi bi-box-arrow-right kost-icon" aria-hidden="true"></i> Keluar</button>
                                    </form>
                                </li>
                            </ul>
                        </div>
                    </div>
                </div>

                <main>
                    @if (session('status'))
                        <div class="alert alert-success" role="alert">{{ session('status') }}</div>
                    @endif

                    @yield('content')
                </main>
            </div>
        </div>
    </div>
</body>
</html>
