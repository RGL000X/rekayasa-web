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

<div class="kost-page-header">
    <div>
        <h1 class="kost-page-title">Kelola Pemesanan</h1>
        <p class="text-muted small mb-0"><a href="{{ route('admin.dashboard') }}">← Dashboard admin</a></p>
    </div>
</div>

<div class="row g-3 mb-3 admin-kpis">
    <div class="col-12 col-sm-6 col-xl-3">
        <div class="kost-kpi-card"><div class="kost-kpi-label">Total pengajuan</div><div class="kost-kpi-value">{{ $bookingStats['total'] }}</div></div>
    </div>
    <div class="col-12 col-sm-6 col-xl-3">
        <div class="kost-kpi-card"><div class="kost-kpi-label">Menunggu persetujuan</div><div class="kost-kpi-value">{{ $bookingStats['pending'] }}</div></div>
    </div>
    <div class="col-12 col-sm-6 col-xl-3">
        <div class="kost-kpi-card"><div class="kost-kpi-label">Disetujui</div><div class="kost-kpi-value">{{ $bookingStats['approved'] }}</div></div>
    </div>
    <div class="col-12 col-sm-6 col-xl-3">
        <div class="kost-kpi-card"><div class="kost-kpi-label">Ditolak / dibatalkan</div><div class="kost-kpi-value">{{ $bookingStats['rejected'] + $bookingStats['cancelled'] }}</div><div class="small text-muted">{{ $bookingStats['rejected'] }} ditolak · {{ $bookingStats['cancelled'] }} dibatalkan</div></div>
    </div>
</div>

@if ($bookings->isEmpty())
    <div class="kost-card p-3"><div class="alert alert-secondary mb-0" role="status">Belum ada pengajuan booking.</div></div>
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
                                @if ($reviewedAt)<div class="admin-table-muted mt-1">Direview {{ $reviewedAt }}</div>@endif
                                @if ($booking->admin_notes)
                                    <details class="admin-table-note admin-table-details"><summary>Catatan admin</summary><div>{{ $booking->admin_notes }}</div></details>
                                @endif
                            </td>
                            <td class="admin-actions-col">
                                <x-admin-row-actions label="Aksi pemesanan #{{ $booking->id }}">
                                    @if ($isPending)
                                        @can('approve', $booking)
                                            <form action="{{ route('admin.bookings.approve', $booking) }}" method="POST" class="admin-inline-form"
                                                data-confirm="Setujui booking #{{ $booking->id }} kamar {{ $booking->room?->number }}? Pengajuan lain yang bentrok otomatis ditolak."
                                                data-confirm-title="Setujui booking"
                                                data-confirm-label="Setujui"
                                                data-confirm-variant="btn-success">
                                                @csrf
                                                <button type="submit" class="btn btn-success"><i class="bi bi-check-circle" aria-hidden="true"></i> Setujui</button>
                                            </form>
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
                                        <a href="{{ route('admin.bookings.show', $booking) }}" class="btn btn-secondary"><i class="bi bi-clock-history" aria-hidden="true"></i> Riwayat</a>
                                    @endcan
                                </x-admin-row-actions>
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    </div>
@endif
@endsection
