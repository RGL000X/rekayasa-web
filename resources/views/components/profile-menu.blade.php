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
     data-open-url-template="{{ route('notifications.open', ['notification' => '__NOTIFICATION_ID__']) }}">
    <div class="dropdown kost-profile-dropdown">
        <button type="button"
                class="btn btn-outline-secondary btn-sm dropdown-toggle d-flex align-items-center gap-2 position-relative kost-profile-trigger"
                id="profileDropdown" data-bs-toggle="dropdown" aria-expanded="false"
                aria-label="Akun profil{{ $unreadCount > 0 ? ', '.$unreadCount.' notifikasi belum dibaca' : '' }}">
            <i class="bi bi-person-circle kost-icon" aria-hidden="true"></i>
            <span class="d-none d-sm-inline">{{ $user?->name }}</span>
            <span class="position-absolute top-0 start-100 translate-middle badge rounded-pill bg-danger" data-notification-count
                  @if ($unreadCount === 0) hidden @endif>{{ $unreadCount }}</span>
        </button>

        <ul class="dropdown-menu dropdown-menu-end shadow p-2 kost-profile-menu" aria-labelledby="profileDropdown">
            <li class="dropdown-header px-2 py-1">
                <div class="fw-semibold">{{ $user?->name }}</div>
                <div class="small text-muted">{{ $user?->email }}<br>peran: {{ $roleLabel }}</div>
            </li>
            <li><hr class="dropdown-divider"></li>
            <li><a class="dropdown-item" href="{{ route('home') }}"><i class="bi bi-house kost-icon" aria-hidden="true"></i> Beranda</a></li>
            <li><a class="dropdown-item" href="{{ $dashboardUrl }}"><i class="bi bi-speedometer2 kost-icon" aria-hidden="true"></i> Dashboard</a></li>
            <li><hr class="dropdown-divider"></li>
            <li>
                <a class="dropdown-item kost-notification-item" href="#notificationModal" data-bs-toggle="modal" data-notification-toggle
                   aria-label="Notifikasi{{ $unreadCount > 0 ? ', '.$unreadCount.' belum dibaca' : '' }}">
                    <i class="bi bi-bell kost-icon" aria-hidden="true"></i> Notifikasi
                    @if ($unreadCount > 0)<span class="badge text-bg-primary ms-auto">{{ $unreadCount }}</span>@endif
                </a>
            </li>
            <li><hr class="dropdown-divider"></li>
            <li>
                <form method="POST" action="{{ route('logout') }}" class="px-1 py-1">
                    @csrf
                    <button type="submit" class="dropdown-item"><i class="bi bi-box-arrow-right kost-icon" aria-hidden="true"></i> Keluar</button>
                </form>
            </li>
        </ul>
    </div>

    <div class="modal fade kost-notification-modal" id="notificationModal" tabindex="-1" aria-labelledby="notificationModalLabel" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered modal-dialog-scrollable kost-notification-modal-dialog">
            <div class="modal-content">
                <div class="modal-header px-3 py-3 border-bottom bg-body-tertiary">
                    <div>
                        <strong class="d-block" id="notificationModalLabel">Notifikasi</strong>
                        <span class="small text-muted" data-notification-status>Belum dibaca: {{ $unreadCount }}</span>
                    </div>
                    <button type="button" class="btn btn-sm btn-outline-secondary p-2" data-bs-dismiss="modal" data-notification-close
                            aria-label="Tutup notifikasi" title="Tutup notifikasi">
                        <i class="bi bi-x-lg" aria-hidden="true"></i>
                    </button>
                </div>

                <div class="modal-body p-0">
                    <div class="list-group list-group-flush kost-notification-list" data-notification-list>
                        <div class="p-3 text-muted small">Memuat notifikasi…</div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <div class="toast-container position-fixed bottom-0 end-0 p-3 kost-notification-toasts" id="notificationToasts"
         aria-live="polite" aria-atomic="true" style="z-index: 1080;"></div>
</div>
