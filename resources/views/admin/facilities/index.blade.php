@extends('layouts.admin')

@section('title', 'Admin — Fasilitas')

@section('content')
<div class="d-flex justify-content-between align-items-center mb-3">
    <h1 class="h3 mb-0">Kelola Fasilitas</h1>
    @can('create', \App\Models\Facility::class)
        <a href="{{ route('admin.fasilitas.create') }}" class="btn btn-primary">Tambah Fasilitas</a>
    @endcan
</div>

<p class="text-muted small"><a href="{{ route('admin.dashboard') }}">← Dashboard admin</a> · <a href="{{ route('admin.kamar.index') }}">Kamar</a></p>

@if ($facilities->isEmpty())
    <div class="alert alert-secondary" role="status">Belum ada fasilitas.</div>
@else
    <div class="table-responsive">
        <table class="table table-striped table-hover align-middle">
            <thead><tr><th>Nama</th><th>Kategori</th><th>Deskripsi</th><th>Jumlah kamar</th><th>Aksi</th></tr></thead>
            <tbody>
                @foreach ($facilities as $facility)
                    <tr>
                        <td>{{ $facility->name }}</td>
                        <td><span class="badge text-bg-secondary">{{ \App\Support\StatusLabels::facilityCategory($facility->category) }}</span></td>
                        <td class="small text-muted">{{ $facility->description }}</td>
                        <td>{{ $facility->rooms_count }}</td>
                        <td class="text-nowrap">
                            @can('update', $facility)
                                <a href="{{ route('admin.fasilitas.edit', $facility) }}" class="btn btn-sm btn-outline-primary">Edit</a>
                            @endcan
                            @can('delete', $facility)
                                <form action="{{ route('admin.fasilitas.destroy', $facility) }}" method="POST" class="d-inline"
                                    onsubmit="return confirm('Hapus fasilitas {{ $facility->name }}?');">
                                    @csrf
                                    @method('DELETE')
                                    <button type="submit" class="btn btn-sm btn-outline-danger">Hapus</button>
                                </form>
                            @endcan
                        </td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    </div>
@endif
@endsection
