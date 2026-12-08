@extends('layout')

@section('title', 'Lokasi')

@section('content')
<h1 class="h3 mb-3">Lokasi</h1>

@if ($buildings->isEmpty())
    <p class="text-muted">Belum ada data lokasi.</p>
@else
    <div class="row g-3">
        @foreach ($buildings as $building)
            <div class="col-12 col-md-6">
                <div class="card h-100"><div class="card-body">
                    <h2 class="h5">{{ $building->name }}</h2>
                    <p class="mb-1">{{ $building->address }}</p>
                    @if ($building->description)<p class="small text-muted mb-0">{{ $building->description }}</p>@endif
                </div></div>
            </div>
        @endforeach
    </div>
@endif

<div class="card mt-4"><div class="card-body">
    <h2 class="h6">Kontak pemilik</h2>
    <p class="small text-muted mb-0">Gunakan kontak admin/pemilik yang tersedia pada akun kost. (Catatan kontak diisi pemilik.)</p>
</div></div>
@endsection
