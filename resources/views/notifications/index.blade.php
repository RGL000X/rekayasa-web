@extends(auth()->user()->isAdmin() ? 'layouts.admin' : (auth()->user()->isTenant() ? 'layouts.tenant' : 'layout'))

@section('title', 'Notifikasi')
@section('page_title', 'Notifikasi')

@section('content')
@php
    $currentUser = auth()->user();
    $dashboardRoute = $currentUser->isAdmin()
        ? route('admin.dashboard')
        : ($currentUser->isTenant() ? route('tenant.dashboard') : route('prospective.dashboard'));
@endphp

<section class="kost-notification-page">
    <header class="kost-notification-page-hero">
        <div class="kost-notification-page-heading">
            <span class="kost-notification-page-kicker"><i class="bi bi-bell-fill" aria-hidden="true"></i> Pusat informasi</span>
            <h1>Notifikasi</h1>
            <p>Pantau kabar terbaru seputar akun dan aktivitas kost Anda.</p>
        </div>
        <div class="kost-notification-page-summary" aria-label="Ringkasan notifikasi">
            <div class="kost-notification-summary-item">
                <span class="kost-notification-summary-icon"><i class="bi bi-inbox-fill" aria-hidden="true"></i></span>
                <span><strong>{{ $notifications->count() }}</strong><small>Total terbaru</small></span>
            </div>
            <div class="kost-notification-summary-item">
                <span class="kost-notification-summary-icon is-unread"><i class="bi bi-envelope-open-fill" aria-hidden="true"></i></span>
                <span><strong>{{ $unreadCount }}</strong><small>Belum dibaca</small></span>
            </div>
        </div>
    </header>

    <div class="kost-notification-page-toolbar">
        <div>
            <h2>Aktivitas terbaru</h2>
            <p>{{ $unreadCount > 0 ? 'Ada '.$unreadCount.' notifikasi yang perlu Anda lihat.' : 'Semua kabar terbaru Anda ada di sini.' }}</p>
        </div>
        @if ($unreadCount > 0)
            <form action="{{ route('notifications.read-all') }}" method="POST">
                @csrf
                <button type="submit" class="btn kost-notification-read-all">
                    <i class="bi bi-check2-all" aria-hidden="true"></i> Tandai semua dibaca
                </button>
            </form>
        @endif
    </div>

@if ($notifications->isEmpty())
    <div class="kost-notification-page-empty" role="status">
        <span class="kost-notification-page-empty-art" aria-hidden="true">
            <span class="kost-notification-page-empty-icon"><i class="bi bi-bell-slash-fill"></i></span>
            <span class="kost-notification-page-empty-spark spark-one"><i class="bi bi-stars"></i></span>
            <span class="kost-notification-page-empty-spark spark-two"><i class="bi bi-check-circle-fill"></i></span>
        </span>
        <h3>Kotak notifikasi masih kosong</h3>
        <p>Belum ada kabar baru untuk saat ini. Kami akan menampilkan pembaruan penting di halaman ini.</p>
        <a href="{{ $dashboardRoute }}" class="btn btn-primary">
            <i class="bi bi-grid-1x2-fill me-2" aria-hidden="true"></i>Kembali ke dashboard
        </a>
    </div>
@else
    <div data-dynamic-list data-dynamic-list-unit="notifikasi">
    <div class="kost-notification-page-list" data-dynamic-list-items>
        @foreach ($notifications as $notification)
            @php
                $data = $notification->data ?? [];
                $isUnread = is_null($notification->read_at);
                $type = isset($data['type']) && is_string($data['type']) ? $data['type'] : null;
                $icon = match ($type) {
                    'booking_pending' => 'bi-calendar-plus-fill',
                    'account_verification_pending' => 'bi-person-vcard-fill',
                    'id_card_verified' => 'bi-shield-check',
                    'tenant_activated' => 'bi-stars',
                    'booking_approved', 'payment_accepted', 'report_ready' => 'bi-check-circle-fill',
                    'booking_rejected', 'payment_rejected', 'overdue' => 'bi-exclamation-triangle-fill',
                    'payment_pending' => 'bi-credit-card-fill',
                    'reminder_h3', 'reminder_h1' => 'bi-clock-history',
                    'complaint_new' => 'bi-chat-square-text-fill',
                    'complaint_status' => 'bi-tools',
                    default => 'bi-bell-fill',
                };
            @endphp
            <form action="{{ route('notifications.open', $notification->id) }}" method="POST" class="kost-notification-page-item"
                data-dynamic-item data-id="{{ $notification->id }}" data-created-at="{{ $notification->created_at?->getTimestamp() ?? 0 }}">
                @csrf
                <button type="submit"
                    class="kost-notification-page-button {{ $isUnread ? 'is-unread' : '' }}"
                    aria-label="Buka notifikasi: {{ $data['title'] ?? 'Notifikasi' }}">
                    <span class="kost-notification-page-item-icon {{ $isUnread ? 'is-unread' : '' }}" aria-hidden="true">
                        <i class="bi {{ $icon }}"></i>
                    </span>
                    <span class="kost-notification-page-item-content">
                        <span class="kost-notification-page-item-heading">
                            <span class="fw-semibold">{{ $data['title'] ?? 'Notifikasi' }}</span>
                            @if ($isUnread)<span class="badge rounded-pill text-bg-primary">Baru</span>@endif
                        </span>
                        @if (!empty($data['message']))<span class="kost-notification-page-item-message">{{ $data['message'] }}</span>@endif
                        <span class="kost-notification-page-item-meta">
                            <span><i class="bi bi-clock" aria-hidden="true"></i> {{ $notification->created_at->format('d/m/Y H:i') }}</span>
                            @if (!empty($type))
                                <span class="kost-notification-page-item-type">{{ \App\Support\StatusLabels::notificationType($type) }}</span>
                            @endif
                        </span>
                    </span>
                    <span class="kost-notification-page-item-action" aria-hidden="true"><i class="bi bi-arrow-up-right"></i></span>
                </button>
            </form>
        @endforeach
    </div>
    <div class="rooms-pagination-bar admin-list-pagination" data-dynamic-list-pagination></div>
    </div>
@endif
</section>
@endsection
