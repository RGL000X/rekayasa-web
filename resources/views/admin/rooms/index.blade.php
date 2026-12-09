@extends('layouts.admin')

@section('title', 'Admin — Kamar')

@section('page_title', 'Kamar')

@section('content')
@php
    $roomStats = $roomStats ?? [
        'total' => $rooms->count(),
        'available' => $rooms->where('status', \App\Models\Room::STATUS_AVAILABLE)->count(),
        'occupied' => $rooms->where('status', \App\Models\Room::STATUS_OCCUPIED)->count(),
        'booked' => $rooms->where('status', \App\Models\Room::STATUS_BOOKED)->count(),
        'maintenance' => $rooms->where('status', \App\Models\Room::STATUS_MAINTENANCE)->count(),
    ];
@endphp

<div class="kost-page-header">
    <div>
        <h1 class="kost-page-title">Kelola Kamar</h1>
        <p class="text-muted small mb-0"><a href="{{ route('admin.dashboard') }}">← Dashboard admin</a></p>
    </div>
    @can('create', \App\Models\Room::class)
        <a href="{{ route('admin.kamar.create', ['return_to' => 'kamar']) }}" class="btn btn-primary">
            <i class="bi bi-plus-lg" aria-hidden="true"></i> Tambah Kamar
        </a>
    @endcan
</div>

<div class="row g-3 mb-3 admin-kpis">
    <div class="col-12 col-sm-6 col-xl-3">
        <div class="kost-kpi-card"><div class="kost-kpi-label">Total kamar</div><div class="kost-kpi-value">{{ $roomStats['total'] }}</div></div>
    </div>
    <div class="col-12 col-sm-6 col-xl-3">
        <div class="kost-kpi-card"><div class="kost-kpi-label">Tersedia</div><div class="kost-kpi-value">{{ $roomStats['available'] }}</div></div>
    </div>
    <div class="col-12 col-sm-6 col-xl-3">
        <div class="kost-kpi-card"><div class="kost-kpi-label">Terisi / dipesan</div><div class="kost-kpi-value">{{ $roomStats['occupied'] + $roomStats['booked'] }}</div><div class="small text-muted">{{ $roomStats['occupied'] }} terisi · {{ $roomStats['booked'] }} dipesan</div></div>
    </div>
    <div class="col-12 col-sm-6 col-xl-3">
        <div class="kost-kpi-card"><div class="kost-kpi-label">Perbaikan</div><div class="kost-kpi-value">{{ $roomStats['maintenance'] }}</div></div>
    </div>
</div>

@if ($rooms->isEmpty())
    <div class="kost-card p-3"><div class="alert alert-secondary mb-0" role="status">Belum ada kamar.</div></div>
@else
    <div data-dynamic-list data-dynamic-list-unit="kamar">
        <x-dynamic-list-toolbar
            id="rooms"
            search-label="Cari kamar"
            search-placeholder="Nomor, gedung, ukuran, status…"
            :total="$rooms->count()"
            unit="kamar"
            :statuses="[
                ['value' => \App\Models\Room::STATUS_AVAILABLE, 'label' => \App\Support\StatusLabels::room(\App\Models\Room::STATUS_AVAILABLE), 'count' => $roomStats['available']],
                ['value' => \App\Models\Room::STATUS_BOOKED, 'label' => \App\Support\StatusLabels::room(\App\Models\Room::STATUS_BOOKED), 'count' => $roomStats['booked']],
                ['value' => \App\Models\Room::STATUS_OCCUPIED, 'label' => \App\Support\StatusLabels::room(\App\Models\Room::STATUS_OCCUPIED), 'count' => $roomStats['occupied']],
                ['value' => \App\Models\Room::STATUS_MAINTENANCE, 'label' => \App\Support\StatusLabels::room(\App\Models\Room::STATUS_MAINTENANCE), 'count' => $roomStats['maintenance']],
            ]"
            :sorts="[
                ['value' => 'number-asc', 'label' => 'Nomor A–Z', 'key' => 'number', 'type' => 'string', 'direction' => 'asc'],
                ['value' => 'number-desc', 'label' => 'Nomor Z–A', 'key' => 'number', 'type' => 'string', 'direction' => 'desc'],
                ['value' => 'name-asc', 'label' => 'Gedung A–Z', 'key' => 'building', 'type' => 'string', 'direction' => 'asc'],
                ['value' => 'rent-asc', 'label' => 'Sewa terendah', 'key' => 'rent', 'type' => 'number', 'direction' => 'asc'],
                ['value' => 'rent-desc', 'label' => 'Sewa tertinggi', 'key' => 'rent', 'type' => 'number', 'direction' => 'desc'],
                ['value' => 'floor-asc', 'label' => 'Lantai terendah', 'key' => 'floor', 'type' => 'number', 'direction' => 'asc'],
            ]" />

        <div class="admin-data-table-wrap admin-table-card">
            <table class="table admin-data-table rooms-table align-middle mb-0">
                <caption class="visually-hidden">Daftar kamar</caption>
                <thead><tr>
                    <th scope="col">Kamar</th>
                    <th scope="col">Gedung</th>
                    <th scope="col">Lantai</th>
                    <th scope="col">Ukuran</th>
                    <th scope="col" class="admin-number">Harga Sewa/Bulan</th>
                    <th scope="col">Status</th>
                    <th scope="col" class="admin-actions-col">Aksi</th>
                </tr></thead>
                <tbody data-dynamic-list-items>
                    @foreach ($rooms as $room)
                        @php
                            $roomNumber = (string) $room->number;
                            $buildingName = $room->building?->name;
                            $roomStatus = $room->status;
                            $roomStatusLabel = \App\Support\StatusLabels::room($roomStatus);
                            $rent = (float) $room->monthly_rent;
                            $availableAt = $room->available_at?->format('d/m/Y');
                            $searchText = \Illuminate\Support\Str::lower(collect([
                                $roomNumber,
                                $buildingName,
                                $room->floor,
                                $room->size,
                                $roomStatusLabel,
                                $availableAt,
                                number_format($rent, 0, ',', '.'),
                                $room->description,
                            ])->filter()->implode(' '));

                            $statusTone = match ($roomStatus) {
                                \App\Models\Room::STATUS_AVAILABLE => 'success',
                                \App\Models\Room::STATUS_OCCUPIED => 'info',
                                \App\Models\Room::STATUS_BOOKED => 'warning',
                                \App\Models\Room::STATUS_MAINTENANCE => 'danger',
                                default => 'neutral',
                            };
                        @endphp

                        <tr data-dynamic-item
                            data-id="{{ $room->id }}"
                            data-status="{{ $roomStatus }}"
                            data-search="{{ $searchText }}"
                            data-name="{{ $roomNumber }}"
                            data-number="{{ $roomNumber }}"
                            data-room="{{ $roomNumber }}"
                            data-building="{{ $buildingName ?? '' }}"
                            data-rent="{{ $rent }}"
                            data-floor="{{ $room->floor }}"
                            data-created-at="{{ $room->created_at?->getTimestamp() ?? 0 }}">
                            <td>
                                <div class="admin-table-person">
                                    @if ($room->photo)
                                        <x-admin-avatar :name="$roomNumber" :image="$room->photo" />
                                    @else
                                        <span class="admin-avatar admin-avatar-room" aria-hidden="true"><i class="bi bi-door-open"></i></span>
                                    @endif
                                    <div class="min-w-0"><div class="admin-table-name">Kamar {{ $roomNumber }}</div><div class="admin-table-muted">No. {{ $roomNumber }}</div><div class="admin-table-muted">Tersedia {{ $availableAt ?? '—' }}</div></div>
                                </div>
                            </td>
                            <td>{{ $buildingName ?? '—' }}</td>
                            <td>{{ $room->floor ?? '—' }}</td>
                            <td>{{ $room->size ?: '—' }}</td>
                            <td class="admin-number">Rp {{ number_format($rent, 0, ',', '.') }}</td>
                            <td><x-admin-status :label="$roomStatusLabel" :tone="$statusTone" /></td>
                            <td class="admin-actions-col">
                                <x-admin-row-actions label="Aksi kamar {{ $roomNumber }}">
                                    <a href="{{ route('admin.kamar.show', $room) }}" class="btn btn-secondary"><i class="bi bi-eye" aria-hidden="true"></i> Detail</a>
                                    @can('update', $room)
                                        <a href="{{ route('admin.kamar.edit', $room) }}" class="btn btn-primary"><i class="bi bi-pencil-square" aria-hidden="true"></i> Edit</a>
                                    @endcan
                                    @can('delete', $room)
                                        <form action="{{ route('admin.kamar.destroy', $room) }}" method="POST" class="admin-inline-form"
                                            data-confirm="Hapus kamar {{ $room->number }}? Tindakan ini tidak bisa dibatalkan."
                                            data-confirm-title="Hapus kamar"
                                            data-confirm-label="Hapus kamar"
                                            data-confirm-variant="btn-danger">
                                            @csrf
                                            @method('DELETE')
                                            <button type="submit" class="btn btn-danger"><i class="bi bi-trash" aria-hidden="true"></i> Hapus</button>
                                        </form>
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
