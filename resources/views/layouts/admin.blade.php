<!DOCTYPE html>
<html lang="id" data-bs-theme="light">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title', 'Admin — Kost Rancang')</title>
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
    <div class="container-fluid admin-shell">
        <div class="row">
            {{-- Sidebar responsif (offcanvas mobile) --}}
            <aside class="col-12 col-lg-3 col-xl-2 d-lg-block p-3 p-lg-3">
                <nav class="kost-sidebar" aria-label="Menu admin">
                    <a class="kost-brand" href="{{ route('admin.dashboard') }}">
                        <i class="bi bi-building kost-icon" aria-hidden="true"></i> Kost Rancang
                    </a>

                    {{-- Mobile offcanvas trigger --}}
                    <button class="btn btn-outline-secondary btn-sm d-lg-none w-100 mb-2" type="button"
                        data-bs-toggle="offcanvas" data-bs-target="#kostSidebarOffcanvas" aria-controls="kostSidebarOffcanvas" aria-label="Buka menu">
                        <i class="bi bi-list kost-icon" aria-hidden="true"></i> Menu
                    </button>

                    @php($items = [
                        ['route' => 'admin.dashboard', 'label' => 'Dashboard', 'icon' => 'speedometer2'],
                        ['route' => 'admin.kamar.index', 'label' => 'Kamar', 'icon' => 'door-open'],
                        ['route' => 'admin.penghuni.index', 'label' => 'Penghuni', 'icon' => 'people'],
                        ['route' => 'admin.bookings.index', 'label' => 'Pemesanan', 'icon' => 'calendar-check'],
                        ['route' => 'admin.pembayaran.index', 'label' => 'Pembayaran', 'icon' => 'credit-card'],
                        ['route' => 'admin.keluhan.index', 'label' => 'Keluhan', 'icon' => 'chat-square-text'],
                        ['route' => 'admin.laporan.index', 'label' => 'Laporan keuangan', 'icon' => 'graph-up-arrow'],
                    ])

                    {{-- Desktop sidebar --}}
                    <ul class="list-unstyled mb-0 d-none d-lg-block">
                        @foreach ($items as $item)
                            <li><a href="{{ route($item['route']) }}" class="kost-nav-link {{ request()->routeIs($item['route']) ? 'active' : '' }}">
                                <i class="bi bi-{{ $item['icon'] }} kost-icon" aria-hidden="true"></i> {{ $item['label'] }}
                            </a></li>
                        @endforeach
                    </ul>
                </nav>

                {{-- Offcanvas mobile --}}
                <div class="offcanvas offcanvas-start" tabindex="-1" id="kostSidebarOffcanvas" aria-labelledby="kostSidebarOffcanvasLabel">
                    <div class="offcanvas-header">
                        <h2 class="offcanvas-title h5" id="kostSidebarOffcanvasLabel">Menu admin</h2>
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
                {{-- Compact top bar --}}
                <div class="kost-topbar">
                    <div class="d-flex align-items-center gap-2">
                        <nav aria-label="breadcrumb">
                            <ol class="breadcrumb mb-0 small">
                                <li class="breadcrumb-item"><a href="{{ route('home') }}">Kost Rancang</a></li>
                                <li class="breadcrumb-item active" aria-current="page">@yield('page_title', 'Dashboard')</li>
                            </ol>
                        </nav>
                    </div>
                    <div class="d-flex align-items-center gap-2">
                        <x-profile-menu />
                        <x-theme-toggle />
                    </div>
                </div>

                <main>
                    @if (session('status') && ! session('room_added'))
                        <div class="alert alert-success" role="alert">{{ session('status') }}</div>
                    @endif

                    @if (session('invalid'))
                        <div class="alert alert-danger" role="alert">{{ session('invalid') }}</div>
                    @endif

                    @yield('content')
                </main>
            </div>
        </div>
    </div>

    @include('admin.rooms._added-modal')
    @include('components.confirm-modal')
</body>
</html>
