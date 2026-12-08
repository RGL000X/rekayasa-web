@extends('layouts.admin')

@section('title', 'Fasilitas '.$facility->name)

@section('content')
<h1 class="h3 mb-3">{{ $facility->name }}</h1>
<p class="text-muted small"><a href="{{ route('admin.fasilitas.index') }}">← Kembali ke fasilitas</a></p>
<div class="card"><div class="card-body">
    <p><span class="badge text-bg-secondary">{{ \App\Support\StatusLabels::facilityCategory($facility->category) }}</span></p>
    <p class="mb-0">{{ $facility->description ?? '—' }}</p>
    @can('update', $facility)<a href="{{ route('admin.fasilitas.edit', $facility) }}" class="btn btn-sm btn-outline-primary mt-2">Edit</a>@endcan
</div></div>
@endsection
