@extends('layout')

@section('title', 'Dashboard')

@section('content')
<div class="card shadow-sm">
    <div class="card-body">
        <h1 class="h3">Dashboard {{ $area }}</h1>
        <p class="mb-0">Halo, {{ auth()->user()->name }}. Peran: <span class="badge bg-secondary">{{ \App\Support\StatusLabels::role($role) }}</span></p>
        <p class="text-muted mt-2 mb-0">Area per peran terlindungi (C.2). Konten dashboard akan dibangun (H.1–H.3).</p>
    </div>
</div>
@endsection
