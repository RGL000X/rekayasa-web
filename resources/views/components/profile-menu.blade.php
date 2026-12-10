@php
    $user = auth()->user();
    $unreadCount = $user?->unreadNotifications()->count() ?? 0;
    $roleLabel = $user ? \App\Support\StatusLabels::role($user->role) : '';

    if ($user?->isAdmin()) {
        $dashboardUrl = route('admin.dashboard');
    } elseif ($user?->isTenant()) {
        $dashboardUrl = route('tenant.dashboard');
    } elseif ($user?->isProspective()) {
        $dashboardUrl = route('prospective.dashboard');
    } else {
        $dashboardUrl = route('dashboard');
    }
@endphp

<div class="kost-profile-menu-wrapper kost-notification-dropdown" data-notification-root
     data-feed-url="{{ route('notifications.feed') }}"
     data-notification-storage-key="emkost:notifications:{{ $user?->id ?? 'guest' }}"
     data-open-url-template="{{ route('notifications.open', ['notification' => '__NOTIFICATION_ID__']) }}">
    <button type="button"
            class="btn kost-topbar-action kost-notification-trigger position-relative"
            data-bs-toggle="modal" data-bs-target="#notificationModal" data-notification-toggle
            aria-label="Notifikasi{{ $unreadCount > 0 ? ', '.$unreadCount.' belum dibaca' : '' }}"
            title="Notifikasi">
        <i class="bi bi-bell kost-icon" aria-hidden="true"></i>
        <span class="badge rounded-pill bg-danger kost-notification-count" data-notification-count
              @if ($unreadCount === 0) hidden @endif>{{ $unreadCount }}</span>
    </button>

    <div class="dropdown kost-profile-dropdown">
        <button type="button"
                class="btn dropdown-toggle d-flex align-items-center gap-2 kost-profile-trigger"
                id="profileDropdown" data-bs-toggle="dropdown" aria-expanded="false"
                aria-label="Akun profil, {{ $user?->name }}">
            <span class="kost-profile-avatar" aria-hidden="true"><i class="bi bi-person-fill"></i></span>
            <span class="kost-profile-identity d-none d-sm-block text-start">
                <span class="d-block fw-semibold">{{ $user?->name }}</span>
                <span class="d-block small text-muted">{{ $roleLabel }}</span>
            </span>
        </button>

        <div class="dropdown-menu dropdown-menu-end shadow kost-profile-menu" aria-labelledby="profileDropdown">
            <div class="kost-profile-menu-header">
                <span class="kost-profile-menu-avatar" aria-hidden="true"><i class="bi bi-person-fill"></i></span>
                <span class="min-w-0">
                    <span class="d-block fw-semibold text-truncate">{{ $user?->name }}</span>
                    <span class="d-block small text-truncate">{{ $user?->email }}</span>
                    <span class="kost-profile-role">{{ $roleLabel }}</span>
                </span>
            </div>
            <div class="kost-profile-menu-section-label">Akses cepat</div>
            <nav class="kost-profile-menu-links" aria-label="Akses cepat akun">
                <a class="kost-profile-menu-link" href="{{ $dashboardUrl }}">
                    <span class="kost-profile-menu-link-icon"><i class="bi bi-grid-1x2-fill" aria-hidden="true"></i></span>
                    <span class="flex-grow-1">Dashboard</span>
                    <i class="bi bi-arrow-up-right text-muted" aria-hidden="true"></i>
                </a>
                <a class="kost-profile-menu-link" href="{{ route('notifications.index') }}">
                    <span class="kost-profile-menu-link-icon"><i class="bi bi-bell-fill" aria-hidden="true"></i></span>
                    <span class="flex-grow-1">Notifikasi</span>
                    @if ($unreadCount > 0)
                        <span class="badge rounded-pill text-bg-primary">{{ $unreadCount }}</span>
                    @endif
                </a>
                <a class="kost-profile-menu-link" href="{{ route('home') }}">
                    <span class="kost-profile-menu-link-icon"><i class="bi bi-house-door-fill" aria-hidden="true"></i></span>
                    <span class="flex-grow-1">Beranda eM-Kost</span>
                    <i class="bi bi-arrow-up-right text-muted" aria-hidden="true"></i>
                </a>
            </nav>
            <div class="kost-profile-menu-footer">
                <form method="POST" action="{{ route('logout') }}">
                    @csrf
                    <button type="submit" class="kost-profile-logout">
                        <i class="bi bi-box-arrow-right" aria-hidden="true"></i>
                        <span>Keluar dari akun</span>
                    </button>
                </form>
            </div>
        </div>
    </div>

</div>
