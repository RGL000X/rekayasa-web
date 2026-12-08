@extends('layouts.admin')

@section('title', 'Admin — Kamar')

@section('content')
<div class="d-flex justify-content-between align-items-center mb-3">
    <h1 class="h3 mb-0">Kelola Kamar</h1>
    @can('create', \App\Models\Room::class)
        <a href="{{ route('admin.kamar.create') }}" class="btn btn-primary">Tambah Kamar</a>
    @endcan
</div>

<p class="text-muted small"><a href="{{ route('admin.dashboard') }}">← Dashboard admin</a> · <a href="{{ route('admin.fasilitas.index') }}">Fasilitas</a></p>

@if ($rooms->isEmpty())
    <div class="alert alert-secondary" role="status">Belum ada kamar.</div>
@else
    <div class="table-responsive">
        <table class="table table-striped table-hover align-middle">
            <thead><tr>
                <th>No. Kamar</th><th>Gedung</th><th>Lantai</th><th>Ukuran</th><th>Sewa/bulan</th><th>Status</th><th>Tersedia</th><th>Aksi</th>
            </tr></thead>
            <tbody>
                @foreach ($rooms as $room)
                    <tr>
                        <td>{{ $room->number }}</td>
                        <td>{{ $room->building?->name }}</td>
                        <td>{{ $room->floor }}</td>
                        <td>{{ $room->size }}</td>
                        <td>Rp {{ number_format((float) $room->monthly_rent, 0, ',', '.') }}</td>
                        <td><span class="badge text-bg-secondary">{{ \App\Support\StatusLabels::room($room->status) }}</span></td>
                        <td>{{ $room->available_at?->format('d/m/Y') ?? '—' }}</td>
                        <td class="text-nowrap">
                            @can('update', $room)
                                <a href="{{ route('admin.kamar.edit', $room) }}" class="btn btn-sm btn-outline-primary">Edit</a>
                            @endcan
                            @can('delete', $room)
                                <form action="{{ route('admin.kamar.destroy', $room) }}" method="POST" class="d-inline"
                                    onsubmit="return confirm('Hapus kamar {{ $room->number }}? Tindakan ini tidak bisa dibatalkan.');">
                                    @csrf
                                    @method('DELETE')
                                    <button type="submit" class="btn btn-sm btn-outline-danger">Hapus</button>
                                </form>
                            @else
                                <span class="badge text-bg-light border" title="Kamar berpenghuni/terbooking tidak boleh dihapus">Tidak bisa dihapus</span>
                            @endcan
                        </td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    </div>
@endif
@endsection
