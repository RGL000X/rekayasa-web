@extends('layout')

@section('title', 'Fasilitas')

@section('content')
<h1 class="h3 mb-3">Fasilitas</h1>

<section class="mb-4" aria-labelledby="fasilitas-bersama">
    <h2 id="fasilitas-bersama" class="h5 mb-3">Fasilitas bersama</h2>
    @if ($shared->isEmpty())
        <p class="text-muted">Belum ada data fasilitas bersama.</p>
    @else
        <div class="row row-cols-1 row-cols-sm-2 row-cols-lg-3 g-3">
            @foreach ($shared as $facility)
                <div class="col">
                    <div class="card h-100"><div class="card-body">
                        <h3 class="h6 mb-1">{{ $facility->name }}</h3>
                        @if ($facility->description)<p class="small text-muted mb-0">{{ $facility->description }}</p>@endif
                    </div></div>
                </div>
            @endforeach
        </div>
    @endif
</section>

<section aria-labelledby="fasilitas-kamar">
    <h2 id="fasilitas-kamar" class="h5 mb-3">Fasilitas kamar</h2>
    @if ($room->isEmpty())
        <p class="text-muted">Belum ada data fasilitas kamar.</p>
    @else
        <ul class="list-group">
            @foreach ($room as $facility)
                <li class="list-group-item d-flex justify-content-between align-items-center">
                    {{ $facility->name }}
                    <span class="badge text-bg-light border">Kamar</span>
                </li>
            @endforeach
        </ul>
    @endif
</section>
@endsection
