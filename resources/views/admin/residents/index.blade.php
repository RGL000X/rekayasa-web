@extends('layouts.admin')

@section('title', 'Admin — Penghuni')

@section('content')
<div class="mb-3">
    <h1 class="h3 mb-1">Kelola Penghuni</h1>
    <p class="text-muted small mb-0"><a href="{{ route('admin.dashboard') }}">← Dashboard admin</a></p>
</div>

<section class="mb-5" aria-labelledby="calon-penghuni-terdaftar">
    <div class="d-flex justify-content-between align-items-center mb-3">
        <h2 class="h5 mb-0" id="calon-penghuni-terdaftar">Calon penghuni terdaftar</h2>
        <span class="badge text-bg-secondary">{{ $prospective->count() }}</span>
    </div>

    @if ($prospective->isEmpty())
        <div class="alert alert-secondary" role="status">Belum ada calon penghuni terdaftar.</div>
    @else
        <div class="table-responsive">
            <table class="table table-striped table-hover align-middle">
                <thead><tr><th>Calon penghuni</th><th>WhatsApp</th><th>Alamat asal</th><th>KTP</th><th>Didaftar</th><th>Aksi</th></tr></thead>
                <tbody>
                    @foreach ($prospective as $user)
                        <tr>
                            <td>{{ $user->name }}<br><span class="small text-muted">{{ $user->email }}</span></td>
                            <td>{{ $user->whatsapp ?? '—' }}</td>
                            <td>{{ $user->origin_address ?? '—' }}</td>
                            <td>
                                @if ($user->id_card_path)
                                    <span class="badge text-bg-success">KTP terunggah</span>
                                @else
                                    <span class="badge text-bg-danger">KTP belum ada</span>
                                @endif
                            </td>
                            <td>{{ $user->created_at?->format('d/m/Y') ?? '—' }}</td>
                            <td>
                                @can('viewIdCard', $user)
                                    <a href="{{ route('admin.penghuni.verify', $user) }}" class="btn btn-sm btn-primary"
                                        aria-label="Verifikasi data dan KTP {{ $user->name }}">Verifikasi</a>
                                @endcan
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    @endif
</section>

<section aria-labelledby="penghuni-aktif">
    <h2 class="h5 mb-3" id="penghuni-aktif">Penghuni &amp; riwayat kamar</h2>

    @if ($residents->isEmpty())
        <div class="alert alert-secondary" role="status">Belum ada penghuni.</div>
    @else
        <div class="table-responsive">
            <table class="table table-striped table-hover align-middle">
                <thead><tr><th>Penghuni</th><th>Kamar</th><th>Mulai</th><th>Selesai</th><th>Status</th><th>Aksi</th></tr></thead>
                <tbody>
                    @foreach ($residents as $resident)
                        <tr>
                            <td>{{ $resident->user?->name }}<br><span class="small text-muted">{{ $resident->user?->email }}</span></td>
                            <td>{{ $resident->room?->number }}<br><span class="small text-muted">{{ $resident->room?->building?->name }}</span></td>
                            <td>{{ $resident->start_date->format('d/m/Y') }}</td>
                            <td>{{ $resident->end_date?->format('d/m/Y') ?? '—' }}</td>
                            <td><span class="badge {{ $resident->status === \App\Models\Resident::STATUS_ACTIVE ? 'text-bg-success' : 'text-bg-secondary' }}">{{ $resident->status }}</span></td>
                            <td class="text-nowrap">
                                <a href="{{ route('admin.penghuni.show', $resident) }}" class="btn btn-sm btn-outline-secondary">Detail</a>
                                @if ($resident->status === \App\Models\Resident::STATUS_ACTIVE)
                                    @can('update', $resident)<a href="{{ route('admin.penghuni.edit', $resident) }}" class="btn btn-sm btn-outline-primary">Edit</a>@endcan
                                    @can('update', $resident)
                                        <form action="{{ route('admin.penghuni.end', $resident) }}" method="POST" class="d-inline"
                                            onsubmit="return confirm('Akhiri masa tinggal {{ $resident->user?->name }}? Kamar & peran disinkronkan.');">
                                            @csrf
                                            <button type="submit" class="btn btn-sm btn-outline-danger">Akhiri masa tinggal</button>
                                        </form>
                                    @endcan
                                @endif
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    @endif
</section>
@endsection
