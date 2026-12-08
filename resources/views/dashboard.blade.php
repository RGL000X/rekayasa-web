@extends('layout')

@section('title', 'Dashboard')

@section('content')
<div class="card shadow-sm">
    <div class="card-body">
        <h1 class="h3">Dashboard</h1>
        <p class="mb-0">Halo, {{ auth()->user()->name }}. Peran: <span class="badge bg-secondary">{{ \App\Support\StatusLabels::role($role ?? auth()->user()->role) }}</span></p>
        <p class="text-muted mt-2 mb-0">Placeholder sementara; dashboard per peran akan dibangun (H.1–H.3). Area per peran terlindungi (C.2).</p>
    </div>
</div>
@endsection
