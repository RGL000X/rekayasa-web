@extends('layouts.admin')

@section('title', 'Dashboard Admin/Pemilik')
@section('page_title', 'Dashboard')

@php
    $roomLabels = ['available'=>'Tersedia','booked'=>'Dipesan','occupied'=>'Terisi','maintenance'=>'Perbaikan'];
@endphp

@section('content')
{{-- Header halaman --}}
<div class="kost-page-header">
    <div>
        <h1 class="kost-page-title">Dashboard Admin/Pemilik</h1>
        <p class="text-muted small mb-0">Ringkasan aktivitas properti hari ini. Data dari transaksi tercatat.</p>
    </div>
    <div class="d-flex flex-wrap gap-2">
        <a href="{{ route('admin.penghuni.index') }}" class="btn btn-outline-primary btn-sm"><i class="bi bi-people kost-icon" aria-hidden="true"></i> Kelola penghuni</a>
        <a href="{{ route('admin.kamar.index') }}" class="btn btn-outline-secondary btn-sm"><i class="bi bi-door-open kost-icon" aria-hidden="true"></i> Kelola kamar</a>
        <a href="{{ route('admin.kamar.create', ['return_to' => 'dashboard']) }}" class="btn btn-outline-primary btn-sm"><i class="bi bi-plus-circle kost-icon" aria-hidden="true"></i> Tambah kamar</a>
        <a href="{{ route('admin.laporan.index') }}" class="btn btn-primary btn-sm"><i class="bi bi-graph-up-arrow kost-icon" aria-hidden="true"></i> Laporan keuangan</a>
    </div>
</div>

{{-- KPI cards --}}
<div class="row g-3 mb-4">
    <div class="col-6 col-md-4 col-xl"><div class="kost-kpi-card">
        <div class="d-flex justify-content-between align-items-start"><div><div class="kost-kpi-value">{{ $kpi['activeResidents'] }}</div><div class="kost-kpi-label">Penghuni aktif</div></div>
            <i class="bi bi-people text-primary" aria-hidden="true"></i></div></div></div>
    <div class="col-6 col-md-4 col-xl"><div class="kost-kpi-card">
        <div class="d-flex justify-content-between align-items-start"><div><div class="kost-kpi-value">{{ $kpi['prospective'] }}</div><div class="kost-kpi-label">Calon penghuni</div></div>
            <i class="bi bi-person-plus text-primary" aria-hidden="true"></i></div></div></div>
    <div class="col-6 col-md-4 col-xl"><div class="kost-kpi-card">
        <div class="d-flex justify-content-between align-items-start"><div><div class="kost-kpi-value">{{ $kpi['pendingBookings'] }}</div><div class="kost-kpi-label">Pemesanan menunggu</div></div>
            <i class="bi bi-calendar-check text-primary" aria-hidden="true"></i></div></div></div>
    <div class="col-6 col-md-4 col-xl"><div class="kost-kpi-card">
        <div class="d-flex justify-content-between align-items-start"><div><div class="kost-kpi-value">{{ $kpi['pendingPayments'] }}</div><div class="kost-kpi-label">Pembayaran menunggu</div></div>
            <i class="bi bi-credit-card text-primary" aria-hidden="true"></i></div></div></div>
    <div class="col-6 col-md-4 col-xl"><div class="kost-kpi-card">
        <div class="d-flex justify-content-between align-items-start"><div><div class="kost-kpi-value">{{ $kpi['openComplaints'] }}</div><div class="kost-kpi-label">Keluhan terbuka</div></div>
            <i class="bi bi-chat-square-text text-primary" aria-hidden="true"></i></div></div></div>
</div>

<div class="row g-4 mb-4">
    {{-- Panel ketersediaan kamar --}}
    <div class="col-12 col-lg-5">
        <div class="kost-card h-100"><div class="p-3">
            <h2 class="h5 mb-3"><i class="bi bi-door-open kost-icon" aria-hidden="true"></i> Ketersediaan kamar</h2>
            <ul class="list-group list-group-flush">
                <li class="list-group-item d-flex justify-content-between"><span>Total kamar</span><span class="badge text-bg-dark">{{ $roomCounts['total'] }}</span></li>
                @foreach (['available','booked','occupied','maintenance'] as $status)
                    <li class="list-group-item d-flex justify-content-between"><span>{{ $roomLabels[$status] }}</span><span class="badge text-bg-secondary">{{ $roomCounts[$status] }}</span></li>
                @endforeach
            </ul>
        </div></div>
    </div>

    {{-- Ringkasan pembayaran periode --}}
    <div class="col-12 col-lg-7">
        <div class="kost-card h-100"><div class="p-3">
            <h2 class="h5 mb-3"><i class="bi bi-cash-stack kost-icon" aria-hidden="true"></i> Ringkasan pembayaran periode ({{ \Illuminate\Support\Carbon::today()->format('m/Y') }})</h2>
            <ul class="list-group list-group-flush">
                <li class="list-group-item d-flex justify-content-between"><span>Diterima periode ini</span><strong>Rp {{ number_format($paymentSummary['acceptedPeriod'], 0, ',', '.') }}</strong></li>
                <li class="list-group-item d-flex justify-content-between"><span>Menunggu verifikasi</span><span class="badge text-bg-warning">{{ $paymentSummary['pendingCount'] }} · Rp {{ number_format($paymentSummary['pendingAmount'], 0, ',', '.') }}</span></li>
                <li class="list-group-item d-flex justify-content-between"><span>Ditolak</span><span class="badge text-bg-danger">{{ $paymentSummary['rejectedCount'] }}</span></li>
                <li class="list-group-item d-flex justify-content-between"><span>Tagihan belum lunas</span><span class="badge text-bg-secondary">{{ $paymentSummary['unpaidInvoices'] }}</span></li>
                <li class="list-group-item d-flex justify-content-between"><span>Tagihan terlambat</span><span class="badge text-bg-danger">{{ $paymentSummary['overdueInvoices'] }}</span></li>
            </ul>
            <p class="small text-muted mt-2 mb-0">Data dari transaksi tercatat; tanpa denda otomatis.</p>
        </div></div>
    </div>
</div>

{{-- Tabel tindakan --}}
<h2 class="h5 mb-3">Tabel tindakan</h2>

<div class="kost-card mb-4"><div class="p-3">
    <h3 class="h6"><i class="bi bi-calendar-check kost-icon" aria-hidden="true"></i> Booking ditinjau</h3>
    @if ($reviewBookings->isEmpty())<p class="text-muted small mb-0">Tidak ada.</p>@else
        <div class="table-responsive"><table class="table table-sm kost-table mb-0"><thead><tr><th>#</th><th>Kamar</th><th>Calon penghuni</th><th>Mulai</th><th></th></tr></thead><tbody>
            @foreach ($reviewBookings as $b)
                <tr><td>{{ $b->id }}</td><td>{{ $b->room?->number }}</td><td>{{ $b->user?->name }}</td><td>{{ $b->start_date->format('d/m/Y') }}</td>
                    <td><a href="{{ route('admin.bookings.show', $b) }}" class="btn btn-sm btn-outline-secondary">Tinjau</a></td></tr>
            @endforeach
        </tbody></table></div>
    @endif
</div></div>

<div class="kost-card mb-4"><div class="p-3">
    <h3 class="h6"><i class="bi bi-credit-card kost-icon" aria-hidden="true"></i> Pembayaran diverifikasi</h3>
    @if ($verifyPayments->isEmpty())<p class="text-muted small mb-0">Tidak ada.</p>@else
        <div class="table-responsive"><table class="table table-sm kost-table mb-0"><thead><tr><th>Penghuni</th><th>Nominal</th><th>Metode</th><th></th></tr></thead><tbody>
            @foreach ($verifyPayments as $p)
                <tr><td>{{ $p->user?->name }}</td><td>Rp {{ number_format((float) $p->amount, 0, ',', '.') }}</td><td>{{ \App\Support\StatusLabels::paymentMethod($p->method) }}</td>
                    <td><a href="{{ route('admin.pembayaran.index') }}" class="btn btn-sm btn-outline-secondary">Verifikasi</a></td></tr>
            @endforeach
        </tbody></table></div>
    @endif
</div></div>

<div class="kost-card mb-4"><div class="p-3">
    <h3 class="h6"><i class="bi bi-chat-square-text kost-icon" aria-hidden="true"></i> Keluhan ditangani</h3>
    @if ($openComplaints->isEmpty())<p class="text-muted small mb-0">Tidak ada.</p>@else
        <div class="table-responsive"><table class="table table-sm kost-table mb-0"><thead><tr><th>Judul</th><th>Kamar</th><th>Status</th><th></th></tr></thead><tbody>
            @foreach ($openComplaints as $c)
                <tr><td>{{ $c->title }}</td><td>{{ $c->room?->number }}</td><td><span class="badge text-bg-secondary">{{ \App\Support\StatusLabels::complaint($c->status) }}</span></td>
                    <td><a href="{{ route('admin.keluhan.show', $c) }}" class="btn btn-sm btn-outline-secondary">Tangani</a></td></tr>
            @endforeach
        </tbody></table></div>
    @endif
</div></div>
@endsection
