@extends('layouts.admin')

@section('title', 'Admin — Pemesanan')

@section('page_title', 'Pemesanan')

@section('content')
@php
    $bookingStats = $bookingStats ?? [
        'total' => $bookings->count(),
        'pending' => $bookings->where('status', \App\Models\Booking::STATUS_PENDING)->count(),
        'approved' => $bookings->where('status', \App\Models\Booking::STATUS_APPROVED)->count(),
        'rejected' => $bookings->where('status', \App\Models\Booking::STATUS_REJECTED)->count(),
        'cancelled' => $bookings->where('status', \App\Models\Booking::STATUS_CANCELLED)->count(),
    ];
@endphp

<div class="kost-dashboard">
<header class="kost-dashboard-hero">
    <div class="kost-dashboard-hero-copy">
        <p class="kost-dashboard-hero-kicker"><i class="bi bi-calendar2-check-fill" aria-hidden="true"></i> Pengelolaan hunian</p>
        <h1>Kelola Pemesanan</h1>
        <p>Pantau pengajuan kamar dan tindak lanjuti pemesanan calon penghuni.</p>
    </div>
    <div class="kost-dashboard-hero-actions">
        <a href="{{ route('admin.dashboard') }}" class="btn kost-dashboard-hero-secondary">
            <i class="bi bi-arrow-left" aria-hidden="true"></i> Dashboard admin
        </a>
    </div>
</header>

<x-page-summary-disclosure label="Ringkasan pemesanan" icon="calendar3">
<div class="row g-3 mb-3 admin-kpis">
    <div class="col-12 col-sm-6 col-xl-3">
        <article class="kost-kpi-card kost-dashboard-card">
            <div class="d-flex justify-content-between align-items-start gap-2 mb-3">
                <span class="kost-kpi-label">Total pengajuan</span>
                <span class="kost-dashboard-icon text-primary" aria-hidden="true"><i class="bi bi-inboxes-fill"></i></span>
            </div>
            <div class="kost-kpi-value">{{ number_format($bookingStats['total']) }}</div>
            <div class="small text-muted mt-2">Seluruh status pemesanan</div>
        </article>
    </div>
    <div class="col-12 col-sm-6 col-xl-3">
        <article class="kost-kpi-card kost-dashboard-card">
            <div class="d-flex justify-content-between align-items-start gap-2 mb-3">
                <span class="kost-kpi-label">Menunggu persetujuan</span>
                <span class="kost-dashboard-icon text-warning" aria-hidden="true"><i class="bi bi-hourglass-split"></i></span>
            </div>
            <div class="kost-kpi-value">{{ number_format($bookingStats['pending']) }}</div>
            <div class="small text-muted mt-2">Perlu ditinjau</div>
        </article>
    </div>
    <div class="col-12 col-sm-6 col-xl-3">
        <article class="kost-kpi-card kost-dashboard-card">
            <div class="d-flex justify-content-between align-items-start gap-2 mb-3">
                <span class="kost-kpi-label">Disetujui</span>
                <span class="kost-dashboard-icon text-success" aria-hidden="true"><i class="bi bi-check-circle-fill"></i></span>
            </div>
            <div class="kost-kpi-value">{{ number_format($bookingStats['approved']) }}</div>
            <div class="small text-muted mt-2">Pemesanan diterima</div>
        </article>
    </div>
    <div class="col-12 col-sm-6 col-xl-3">
        <article class="kost-kpi-card kost-dashboard-card">
            <div class="d-flex justify-content-between align-items-start gap-2 mb-3">
                <span class="kost-kpi-label">Ditolak / dibatalkan</span>
                <span class="kost-dashboard-icon text-danger" aria-hidden="true"><i class="bi bi-x-circle-fill"></i></span>
            </div>
            <div class="kost-kpi-value">{{ number_format($bookingStats['rejected'] + $bookingStats['cancelled']) }}</div>
            <div class="small text-muted mt-2">{{ $bookingStats['rejected'] }} ditolak · {{ $bookingStats['cancelled'] }} dibatalkan</div>
        </article>
    </div>
</div>
</x-page-summary-disclosure>

@if ($bookings->isEmpty())
    <section class="kost-dashboard-panel" aria-label="Daftar pemesanan">
        <div class="kost-dashboard-section-heading">
            <div>
                <h2>Daftar pemesanan</h2>
                <p>Pengajuan kamar terbaru akan muncul di bagian ini.</p>
            </div>
        </div>
        <div class="kost-dashboard-empty" role="status">
            <span class="kost-dashboard-empty-icon" aria-hidden="true"><i class="bi bi-calendar2-x"></i></span>
            <strong>Belum ada pengajuan pemesanan</strong>
            <span class="text-muted small">Saat calon penghuni mengajukan kamar, Anda dapat meninjau dan memprosesnya di sini.</span>
        </div>
    </section>
@else
    <div data-dynamic-list data-dynamic-list-unit="pemesanan">
        <x-dynamic-list-toolbar
            id="bookings"
            search-label="Cari pemesanan"
            search-placeholder="Nama, email, kamar, gedung, periode, catatan…"
            :total="$bookings->count()"
            unit="pemesanan"
            :statuses="[
                ['value' => \App\Models\Booking::STATUS_PENDING, 'label' => \App\Support\StatusLabels::booking(\App\Models\Booking::STATUS_PENDING), 'count' => $bookingStats['pending']],
                ['value' => \App\Models\Booking::STATUS_APPROVED, 'label' => \App\Support\StatusLabels::booking(\App\Models\Booking::STATUS_APPROVED), 'count' => $bookingStats['approved']],
                ['value' => \App\Models\Booking::STATUS_REJECTED, 'label' => \App\Support\StatusLabels::booking(\App\Models\Booking::STATUS_REJECTED), 'count' => $bookingStats['rejected']],
                ['value' => \App\Models\Booking::STATUS_CANCELLED, 'label' => \App\Support\StatusLabels::booking(\App\Models\Booking::STATUS_CANCELLED), 'count' => $bookingStats['cancelled']],
            ]"
            :sorts="[
                ['value' => 'created-desc', 'label' => 'Tanggal pengajuan terbaru', 'key' => 'createdAt', 'type' => 'number', 'direction' => 'desc'],
                ['value' => 'created-asc', 'label' => 'Tanggal pengajuan terlama', 'key' => 'createdAt', 'type' => 'number', 'direction' => 'asc'],
                ['value' => 'start-asc', 'label' => 'Mulai terawal', 'key' => 'startDate', 'type' => 'number', 'direction' => 'asc'],
                ['value' => 'start-desc', 'label' => 'Mulai terakhir', 'key' => 'startDate', 'type' => 'number', 'direction' => 'desc'],
                ['value' => 'name-asc', 'label' => 'Nama A–Z', 'key' => 'name', 'type' => 'string', 'direction' => 'asc'],
                ['value' => 'name-desc', 'label' => 'Nama Z–A', 'key' => 'name', 'type' => 'string', 'direction' => 'desc'],
                ['value' => 'room-asc', 'label' => 'Kamar A–Z', 'key' => 'room', 'type' => 'string', 'direction' => 'asc'],
            ]" />

        <div class="admin-data-table-wrap admin-table-card">
            <table class="table admin-data-table bookings-table align-middle mb-0">
                <caption class="visually-hidden">Daftar pemesanan</caption>
                <thead><tr>
                    <th scope="col">Pemesan</th>
                    <th scope="col">Kamar</th>
                    <th scope="col">Periode</th>
                    <th scope="col">Tanggal Pengajuan</th>
                    <th scope="col">Status</th>
                    <th scope="col" class="admin-actions-col">Aksi</th>
                </tr></thead>
                <tbody data-dynamic-list-items>
                    @foreach ($bookings as $booking)
                        @php
                            $bookingStatus = $booking->status;
                            $bookingStatusLabel = \App\Support\StatusLabels::booking($bookingStatus);
                            $userName = $booking->user?->name;
                            $userEmail = $booking->user?->email;
                            $roomNumber = $booking->room?->number;
                            $buildingName = $booking->room?->building?->name;
                            $startDate = $booking->start_date?->format('d/m/Y');
                            $endDate = $booking->end_date?->format('d/m/Y');
                            $period = ($startDate ?? '—').' — '.($endDate ?? '—');
                            $requestedAt = $booking->created_at?->format('d/m/Y H:i');
                            $reviewedAt = $booking->reviewed_at?->format('d/m/Y H:i');
                            $isPending = $bookingStatus === \App\Models\Booking::STATUS_PENDING;
                            $currentResident = $booking->user?->residents?->first(
                                fn ($resident) => in_array($resident->status, [\App\Models\Resident::STATUS_ACTIVE, \App\Models\Resident::STATUS_DEACTIVATED], true)
                            );
                            $cannotApprove = $isPending && $currentResident;

                            $statusTone = match ($bookingStatus) {
                                \App\Models\Booking::STATUS_APPROVED => 'success',
                                \App\Models\Booking::STATUS_REJECTED => 'danger',
                                \App\Models\Booking::STATUS_PENDING => 'warning',
                                \App\Models\Booking::STATUS_CANCELLED => 'neutral',
                                default => 'neutral',
                            };

                            $searchText = \Illuminate\Support\Str::lower(collect([
                                $booking->id,
                                $userName,
                                $userEmail,
                                $roomNumber,
                                $buildingName,
                                $startDate,
                                $endDate,
                                $requestedAt,
                                $bookingStatusLabel,
                                $reviewedAt,
                                $booking->admin_notes,
                            ])->filter()->implode(' '));
                        @endphp

                        <tr data-dynamic-item
                            data-id="{{ $booking->id }}"
                            data-status="{{ $bookingStatus }}"
                            data-search="{{ $searchText }}"
                            data-name="{{ $userName ?? '' }}"
                            data-room="{{ $roomNumber ?? '' }}"
                            data-start-date="{{ $booking->start_date?->getTimestamp() ?? 0 }}"
                            data-created-at="{{ $booking->created_at?->getTimestamp() ?? 0 }}">
                            <td>
                                <div class="admin-table-person">
                                    <x-admin-avatar :name="$userName ?? ''" />
                                    <div class="min-w-0"><div class="admin-table-name">{{ $userName ?? '—' }}</div><div class="admin-table-muted admin-table-email">{{ $userEmail ?? '—' }}</div></div>
                                </div>
                            </td>
                            <td><div class="admin-table-name">{{ $roomNumber ? 'Kamar '.$roomNumber : '—' }}</div><div class="admin-table-muted">{{ $buildingName ?? '—' }}</div></td>
                            <td><span class="admin-table-name">{{ $period }}</span></td>
                            <td class="admin-table-date">{{ $requestedAt ?? '—' }}</td>
                            <td>
                                <x-admin-status :label="$bookingStatusLabel" :tone="$statusTone" />
                                @if ($cannotApprove)
                                    <div class="admin-table-approval-blocked">
                                        <i class="bi bi-shield-exclamation" aria-hidden="true"></i>
                                        <span>Tidak dapat disetujui: penghuni masih terikat dengan Kamar {{ $currentResident->room?->number ?? 'aktif' }}.</span>
                                    </div>
                                @endif
                                @if ($reviewedAt)<div class="admin-table-muted mt-1">Direview {{ $reviewedAt }}</div>@endif
                                @if ($booking->admin_notes)
                                    <details class="admin-table-note admin-table-details"><summary>Catatan admin</summary><div>{{ $booking->admin_notes }}</div></details>
                                @endif
                            </td>
                            <td class="admin-actions-col">
                                <x-admin-row-actions label="Aksi pemesanan #{{ $booking->id }}">
                                    @if ($isPending)
                                        @can('approve', $booking)
                                            @unless ($cannotApprove)
                                                <form action="{{ route('admin.bookings.approve', $booking) }}" method="POST" class="admin-inline-form"
                                                    data-confirm="Setujui booking #{{ $booking->id }} kamar {{ $booking->room?->number }}? Pengajuan lain yang bentrok otomatis ditolak."
                                                    data-confirm-title="Setujui booking"
                                                    data-confirm-label="Setujui"
                                                    data-confirm-variant="btn-success">
                                                    @csrf
                                                    <button type="submit" class="btn btn-success"><i class="bi bi-check-circle" aria-hidden="true"></i> Setujui</button>
                                                </form>
                                            @endunless
                                        @endcan
                                        @can('reject', $booking)
                                            <form action="{{ route('admin.bookings.reject', $booking) }}" method="POST" class="admin-inline-form"
                                                data-confirm="Tolak booking #{{ $booking->id }}?"
                                                data-confirm-title="Tolak booking"
                                                data-confirm-label="Tolak"
                                                data-confirm-variant="btn-danger">
                                                @csrf
                                                <button type="submit" class="btn btn-danger"><i class="bi bi-x-circle" aria-hidden="true"></i> Tolak</button>
                                            </form>
                                        @endcan
                                    @endif
                                    @can('view', $booking)
                                        <a href="{{ route('admin.bookings.show', $booking) }}" class="btn btn-sm booking-history-action"><i class="bi bi-clock-history" aria-hidden="true"></i> Riwayat</a>
                                    @endcan
                                </x-admin-row-actions>
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
        <div class="rooms-pagination-bar admin-list-pagination" data-dynamic-list-pagination></div>
    </div>
@endif
    </div>

@if ($blockedApproval = session('booking_approval_blocked'))
    <div class="modal fade" id="bookingApprovalBlockedModal" tabindex="-1" aria-labelledby="bookingApprovalBlockedModalTitle" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered">
            <div class="modal-content">
                <div class="modal-header">
                    <span class="kost-modal-icon kost-modal-icon-warning me-3" aria-hidden="true"><i class="bi bi-shield-exclamation"></i></span>
                    <h2 class="modal-title h5 mb-0" id="bookingApprovalBlockedModalTitle">Akun belum siap disetujui</h2>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Tutup"></button>
                </div>
                <div class="modal-body">
                    <p class="mb-2"><strong>{{ $blockedApproval['user_name'] }}</strong></p>
                    <p class="mb-0">{{ $blockedApproval['message'] }} Status penghuni aktif akan diberikan setelah booking disetujui dan kamar ditetapkan.</p>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Tutup</button>
                    <a href="{{ $blockedApproval['verification_url'] }}" class="btn btn-primary">
                        <i class="bi bi-person-vcard me-1" aria-hidden="true"></i>Verifikasi akun
                    </a>
                </div>
            </div>
        </div>
    </div>
@endif
@endsection
