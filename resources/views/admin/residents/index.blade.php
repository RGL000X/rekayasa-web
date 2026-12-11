@extends('layouts.admin')

@section('title', 'Admin — Penghuni')

@section('page_title', 'Penghuni')

@section('content')
@php
    $activeTenants = $tenants->filter(function ($user) {
        return $user->residents->contains('status', \App\Models\Resident::STATUS_ACTIVE);
    });
    $verifiedUsers = $tenants->concat($prospective)->whereNotNull('id_card_verified_at');
@endphp

<div class="kost-dashboard-hero admin-management-hero">
    <div class="kost-dashboard-hero-copy">
        <span class="kost-dashboard-hero-kicker"><i class="bi bi-people" aria-hidden="true"></i> Manajemen penghuni</span>
        <h1>Kelola Penghuni</h1>
        <p>Pantau penghuni aktif dan tindak lanjuti pendaftaran calon penghuni.</p>
    </div>
    <div class="kost-dashboard-hero-actions">
        <a href="{{ route('admin.dashboard') }}" class="btn kost-dashboard-hero-secondary"><i class="bi bi-arrow-left" aria-hidden="true"></i> Dashboard</a>
    </div>
</div>

<x-page-summary-disclosure label="Ringkasan penghuni" icon="people">
<div class="row g-3 mb-4 admin-kpis">
    <div class="col-12 col-sm-6 col-xl-3"><div class="kost-kpi-card admin-summary-card"><span class="admin-summary-icon"><i class="bi bi-people" aria-hidden="true"></i></span><div><div class="kost-kpi-label">Penghuni</div><div class="kost-kpi-value">{{ $tenants->count() }}</div></div></div></div>
    <div class="col-12 col-sm-6 col-xl-3"><div class="kost-kpi-card admin-summary-card"><span class="admin-summary-icon admin-summary-icon-success"><i class="bi bi-person-check" aria-hidden="true"></i></span><div><div class="kost-kpi-label">Penghuni aktif</div><div class="kost-kpi-value">{{ $activeTenants->count() }}</div></div></div></div>
    <div class="col-12 col-sm-6 col-xl-3"><div class="kost-kpi-card admin-summary-card"><span class="admin-summary-icon admin-summary-icon-warning"><i class="bi bi-person-plus" aria-hidden="true"></i></span><div><div class="kost-kpi-label">Calon penghuni</div><div class="kost-kpi-value">{{ $prospective->count() }}</div></div></div></div>
    <div class="col-12 col-sm-6 col-xl-3"><div class="kost-kpi-card admin-summary-card"><span class="admin-summary-icon admin-summary-icon-info"><i class="bi bi-shield-check" aria-hidden="true"></i></span><div><div class="kost-kpi-label">KTP terverifikasi</div><div class="kost-kpi-value">{{ $verifiedUsers->count() }}</div></div></div></div>
</div>
</x-page-summary-disclosure>

<section class="mb-5 admin-data-section" aria-labelledby="penghuni-terdaftar" data-dynamic-list data-dynamic-list-unit="penghuni">
    <div class="report-section-header admin-management-section-header d-flex justify-content-between align-items-center mb-3">
        <h2 class="h5 mb-0" id="penghuni-terdaftar">Penghuni</h2>
        <x-admin-status :label="$tenants->count().' penghuni'" tone="success" />
    </div>

    @if ($tenants->isEmpty())
        <div class="kost-card p-3"><div class="alert alert-secondary mb-0" role="status">Belum ada penghuni.</div></div>
    @else
        <x-dynamic-list-toolbar
            id="tenants"
            search-label="Cari penghuni"
            search-placeholder="Nama, kamar, gedung, kontak, status…"
            :total="$tenants->count()"
            unit="penghuni"
            :statuses="[
                ['value' => 'active', 'label' => 'Aktif', 'count' => $activeTenants->count()],
                ['value' => 'inactive', 'label' => 'Tidak aktif', 'count' => $tenants->count() - $activeTenants->count()],
            ]"
            :sorts="[
                ['value' => 'name-asc', 'label' => 'Nama A–Z', 'key' => 'name', 'type' => 'string', 'direction' => 'asc'],
                ['value' => 'name-desc', 'label' => 'Nama Z–A', 'key' => 'name', 'type' => 'string', 'direction' => 'desc'],
                ['value' => 'room-asc', 'label' => 'Kamar A–Z', 'key' => 'room', 'type' => 'string', 'direction' => 'asc'],
                ['value' => 'start-asc', 'label' => 'Tanggal masuk terawal', 'key' => 'startDate', 'type' => 'number', 'direction' => 'asc'],
                ['value' => 'start-desc', 'label' => 'Tanggal masuk terakhir', 'key' => 'startDate', 'type' => 'number', 'direction' => 'desc'],
            ]" />

        <div class="admin-data-table-wrap admin-table-card admin-mobile-cards admin-actions-overflow">
            <table class="table admin-data-table residents-table align-middle mb-0">
                <caption class="visually-hidden">Daftar penghuni</caption>
                <thead><tr>
                    <th scope="col">Nama Penghuni</th>
                    <th scope="col">Kamar</th>
                    <th scope="col">No. HP</th>
                    <th scope="col">Tanggal Masuk</th>
                    <th scope="col">Status</th>
                    <th scope="col" class="admin-actions-col">Aksi</th>
                </tr></thead>
                <tbody data-dynamic-list-items>
                    @foreach ($tenants as $user)
                        @php
                            $activeResident = $user->residents->firstWhere('status', \App\Models\Resident::STATUS_ACTIVE);
                            $resident = $activeResident ?? $user->residents->sortByDesc('start_date')->first();
                            $isActive = $activeResident !== null;
                            $roomNumber = $resident?->room?->number;
                            $buildingName = $resident?->room?->building?->name;
                            $startDate = $resident?->start_date?->format('d/m/Y');
                            $statusLabel = match (true) {
                                $isActive => 'Aktif',
                                $resident?->status === \App\Models\Resident::STATUS_DEACTIVATED => 'Nonaktifkan',
                                $resident?->status === \App\Models\Resident::STATUS_EVICTED => 'Diusir',
                                $resident?->status === \App\Models\Resident::STATUS_ENDED => 'Tidak aktif',
                                default => 'Tidak aktif',
                            };
                            $searchText = \Illuminate\Support\Str::lower(collect([
                                $user->name,
                                $user->email,
                                $user->whatsapp,
                                $roomNumber,
                                $buildingName,
                                $startDate,
                                $statusLabel,
                            ])->filter()->implode(' '));
                        @endphp

                        <tr data-dynamic-item
                            data-id="{{ $user->id }}"
                            data-status="{{ $isActive ? 'active' : 'inactive' }}"
                            data-search="{{ $searchText }}"
                            data-name="{{ $user->name }}"
                            data-room="{{ $roomNumber ?? '' }}"
                            data-start-date="{{ $resident?->start_date?->getTimestamp() ?? 0 }}"
                            data-created-at="{{ $user->created_at?->getTimestamp() ?? 0 }}">
                            <td data-label="Nama penghuni">
                                <div class="admin-table-person">
                                    <x-admin-avatar :name="$user->name" />
                                    <div class="min-w-0"><div class="admin-table-name">{{ $user->name }}</div><div class="admin-table-muted admin-table-email">{{ $user->email }}</div></div>
                                </div>
                            </td>
                            <td data-label="Kamar">
                                @if ($resident?->room)
                                    <div class="admin-table-name">{{ $roomNumber }}</div><div class="admin-table-muted">{{ $buildingName ?? '—' }}</div>
                                @else
                                    <span class="admin-table-muted">—</span>
                                @endif
                            </td>
                            <td data-label="No. HP">{{ $user->whatsapp ?? '—' }}</td>
                            <td class="admin-table-date" data-label="Tanggal masuk">{{ $startDate ?? '—' }}</td>
                            <td data-label="Status"><x-admin-status :label="$statusLabel" :tone="$isActive ? 'success' : 'neutral'" /></td>
                            <td class="admin-actions-col" data-label="Aksi">
                                <div class="admin-compact-actions">
                                    @can('viewIdCard', $user)
                                        @if ($resident)
                                            <a href="{{ route('admin.penghuni.show', $resident) }}" class="btn btn-sm btn-outline-primary"
                                                aria-label="Lihat Detail {{ $user->name }}"><i class="bi bi-eye" aria-hidden="true"></i> Lihat Detail</a>
                                        @else
                                            <a href="{{ route('admin.penghuni.verify', $user) }}" class="btn btn-sm btn-outline-primary"
                                                aria-label="Lihat Detail {{ $user->name }}"><i class="bi bi-eye" aria-hidden="true"></i> Lihat Detail</a>
                                        @endif
                                    @endcan
                                    @if ($activeResident)
                                        @can('update', $activeResident)
                                            <div class="dropdown">
                                                <button type="button" class="admin-action-trigger" data-bs-toggle="dropdown" aria-expanded="false" aria-label="Aksi lainnya untuk {{ $user->name }}">
                                                    <i class="bi bi-three-dots" aria-hidden="true"></i>
                                                </button>
                                                <div class="dropdown-menu dropdown-menu-end admin-action-menu">
                                                    <button type="button" class="dropdown-item" data-bs-toggle="modal" data-bs-target="#nonaktifkan-{{ $activeResident->id }}"><i class="bi bi-pause-circle me-2" aria-hidden="true"></i>Nonaktifkan</button>
                                                    <button type="button" class="dropdown-item admin-action-danger" data-bs-toggle="modal" data-bs-target="#usir-{{ $activeResident->id }}"><i class="bi bi-person-x me-2" aria-hidden="true"></i>Usir penghuni</button>
                                                </div>
                                            </div>
                                        @endcan
                                    @endif
                                </div>
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
        <div class="rooms-pagination-bar admin-list-pagination" data-dynamic-list-pagination></div>
    @endif
</section>

<section class="admin-data-section" aria-labelledby="calon-penghuni-terdaftar" data-dynamic-list data-dynamic-list-unit="calon penghuni">
    <div class="report-section-header admin-management-section-header d-flex justify-content-between align-items-center mb-3">
        <h2 class="h5 mb-0" id="calon-penghuni-terdaftar">Calon Penghuni</h2>
        <x-admin-status :label="$prospective->count().' calon'" tone="warning" />
    </div>

    @if ($prospective->isEmpty())
        <div class="kost-card p-3"><div class="alert alert-secondary mb-0" role="status">Belum ada calon penghuni.</div></div>
    @else
        <x-dynamic-list-toolbar
            id="prospective"
            search-label="Cari calon penghuni"
            search-placeholder="Nama, kamar tujuan, kontak, KTP, status…"
            :total="$prospective->count()"
            unit="calon penghuni"
            :statuses="[
                ['value' => 'pending', 'label' => 'Perlu proses'],
                ['value' => 'verified', 'label' => 'KTP terverifikasi'],
                ['value' => 'rejected', 'label' => 'Ditolak'],
            ]"
            :sorts="[
                ['value' => 'name-asc', 'label' => 'Nama A–Z', 'key' => 'name', 'type' => 'string', 'direction' => 'asc'],
                ['value' => 'name-desc', 'label' => 'Nama Z–A', 'key' => 'name', 'type' => 'string', 'direction' => 'desc'],
                ['value' => 'room-asc', 'label' => 'Kamar tujuan A–Z', 'key' => 'room', 'type' => 'string', 'direction' => 'asc'],
                ['value' => 'created-desc', 'label' => 'Pendaftaran terbaru', 'key' => 'createdAt', 'type' => 'number', 'direction' => 'desc'],
                ['value' => 'created-asc', 'label' => 'Pendaftaran terlama', 'key' => 'createdAt', 'type' => 'number', 'direction' => 'asc'],
            ]" />

        <div class="admin-data-table-wrap admin-table-card admin-mobile-cards admin-actions-overflow">
            <table class="table admin-data-table prospective-table align-middle mb-0">
                <caption class="visually-hidden">Daftar calon penghuni</caption>
                <thead><tr>
                    <th scope="col">Nama Penghuni</th>
                    <th scope="col">Kamar Tujuan</th>
                    <th scope="col">No. HP</th>
                    <th scope="col">Tanggal Pendaftaran</th>
                    <th scope="col">Verifikasi KTP</th>
                    <th scope="col">Status</th>
                    <th scope="col" class="admin-actions-col">Aksi</th>
                </tr></thead>
                <tbody data-dynamic-list-items>
                    @foreach ($prospective as $user)
                        @php
                            $userBookings = $user->bookings->sortByDesc('created_at');
                            $waitingBooking = $user->bookings->firstWhere('status', \App\Models\Booking::STATUS_PENDING);
                            $approvedBooking = $user->bookings->firstWhere('status', \App\Models\Booking::STATUS_APPROVED);
                            $rejectedBooking = $user->bookings->firstWhere('status', \App\Models\Booking::STATUS_REJECTED);
                            $booking = $waitingBooking ?? $approvedBooking ?? $rejectedBooking ?? $userBookings->first();

                            $hasRejected = $user->bookings->where('status', \App\Models\Booking::STATUS_REJECTED)->isNotEmpty();
                            $isKtpRejected = $user->id_card_verification_status === \App\Models\User::ID_CARD_VERIFICATION_REJECTED;
                            $isKtpVerified = $user->id_card_verified_at !== null;
                            $prospectiveStatus = match (true) {
                                $isKtpRejected => 'rejected',
                                $waitingBooking !== null => 'pending',
                                $isKtpVerified => 'verified',
                                $hasRejected => 'rejected',
                                default => 'pending',
                            };
                            $calonStatus = match ($prospectiveStatus) {
                                'rejected' => $isKtpRejected ? 'KTP ditolak' : 'Pemesanan ditolak',
                                'verified' => 'Siap booking',
                                default => $isKtpVerified ? 'Menunggu persetujuan booking' : 'Menunggu verifikasi KTP',
                            };
                            $ktpLabel = $isKtpVerified ? 'Sudah diverifikasi' : 'Belum diverifikasi';
                            $prospectiveRoom = $booking?->room?->number;
                            $prospectiveBuilding = $booking?->room?->building?->name;
                            $registeredAt = $user->created_at?->format('d/m/Y');
                            $searchText = \Illuminate\Support\Str::lower(collect([
                                $user->name,
                                $user->email,
                                $user->whatsapp,
                                $prospectiveRoom,
                                $prospectiveBuilding,
                                $registeredAt,
                                $ktpLabel,
                                $calonStatus,
                            ])->filter()->implode(' '));
                        @endphp

                        <tr data-dynamic-item
                            data-id="{{ $user->id }}"
                            data-status="{{ $prospectiveStatus }}"
                            data-search="{{ $searchText }}"
                            data-name="{{ $user->name }}"
                            data-room="{{ $prospectiveRoom ?? '' }}"
                            data-created-at="{{ $user->created_at?->getTimestamp() ?? 0 }}">
                            <td data-label="Nama calon penghuni">
                                <div class="admin-table-person">
                                    <x-admin-avatar :name="$user->name" />
                                    <div class="min-w-0"><div class="admin-table-name">{{ $user->name }}</div><div class="admin-table-muted admin-table-email">{{ $user->email }}</div></div>
                                </div>
                            </td>
                            <td data-label="Kamar tujuan">
                                @if ($booking?->room)
                                    <div class="admin-table-name">{{ $prospectiveRoom }}</div><div class="admin-table-muted">{{ $prospectiveBuilding ?? '—' }}</div>
                                @else
                                    <span class="admin-table-muted">—</span>
                                @endif
                            </td>
                            <td data-label="No. HP">{{ $user->whatsapp ?? '—' }}</td>
                            <td class="admin-table-date" data-label="Tanggal pendaftaran">{{ $registeredAt ?? '—' }}</td>
                            <td data-label="Verifikasi KTP"><x-admin-status :label="$ktpLabel" :tone="$isKtpVerified ? 'success' : 'warning'" /></td>
                            <td data-label="Status"><x-admin-status :label="$calonStatus" :tone="$prospectiveStatus === 'rejected' ? 'danger' : ($isKtpVerified ? 'success' : 'warning')" /></td>
                            <td class="admin-actions-col" data-label="Aksi">
                                @can('viewIdCard', $user)
                                    <div class="admin-compact-actions">
                                        <a href="{{ route('admin.penghuni.verify', $user) }}" class="btn btn-sm btn-outline-primary"
                                            aria-label="Verifikasi data dan KTP {{ $user->name }}"><i class="bi bi-person-check" aria-hidden="true"></i> Verifikasi</a>
                                    </div>
                                @endcan
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
        <div class="rooms-pagination-bar admin-list-pagination" data-dynamic-list-pagination></div>
    @endif
</section>

@foreach ($tenants as $user)
    @php
        $activeResident = $user->residents->firstWhere('status', \App\Models\Resident::STATUS_ACTIVE);
    @endphp
    @if ($activeResident)
        @can('update', $activeResident)
            <x-admin-end-resident-modal :resident="$activeResident" mode="deactivate" :user-name="$user->name" />
            <x-admin-end-resident-modal :resident="$activeResident" mode="evict" :user-name="$user->name" />
        @endcan
    @endif
@endforeach
@endsection
