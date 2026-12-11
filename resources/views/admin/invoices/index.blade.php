@extends('layouts.admin')

@section('title', 'Admin — Tagihan')

@section('content')
@php
    $invoiceStats = [
        'total' => $invoices->count(),
        'unpaid' => $invoices->where('status', \App\Models\Invoice::STATUS_UNPAID)->count(),
        'paid' => $invoices->where('status', \App\Models\Invoice::STATUS_PAID)->count(),
        'total_amount' => (float) $invoices->sum(fn ($invoice) => (float) $invoice->total_amount),
    ];
@endphp

<div class="kost-dashboard-hero admin-management-hero">
    <div class="kost-dashboard-hero-copy">
        <span class="kost-dashboard-hero-kicker"><i class="bi bi-receipt" aria-hidden="true"></i> Keuangan</span>
        <h1>Kelola Tagihan</h1>
        <p>Tagihan sewa kamar mengikuti siklus mulai sewa, dengan jatuh tempo lima hari setelah diterbitkan.</p>
    </div>
    <div class="kost-dashboard-hero-actions">
        <a href="{{ route('admin.dashboard') }}" class="btn kost-dashboard-hero-secondary"><i class="bi bi-arrow-left" aria-hidden="true"></i> Dashboard</a>
        @can('create', \App\Models\Invoice::class)
            <form action="{{ route('admin.invoices.generate') }}" method="POST"
                data-confirm="Generate tagihan bulanan untuk semua penghuni aktif? Tidak ada tagihan ganda."
                data-confirm-title="Generate tagihan"
                data-confirm-label="Generate tagihan"
                data-confirm-variant="btn-primary">
                @csrf
                <button type="submit" class="btn kost-dashboard-hero-primary"><i class="bi bi-plus-lg" aria-hidden="true"></i> Generate Tagihan</button>
            </form>
        @endcan
    </div>
</div>

<x-page-summary-disclosure label="Ringkasan tagihan" icon="receipt">
<div class="row g-3 mb-4 admin-kpis">
    <div class="col-12 col-sm-6 col-xl-3"><div class="kost-kpi-card admin-summary-card"><span class="admin-summary-icon"><i class="bi bi-receipt" aria-hidden="true"></i></span><div><div class="kost-kpi-label">Total tagihan</div><div class="kost-kpi-value">{{ $invoiceStats['total'] }}</div></div></div></div>
    <div class="col-12 col-sm-6 col-xl-3"><div class="kost-kpi-card admin-summary-card"><span class="admin-summary-icon admin-summary-icon-warning"><i class="bi bi-hourglass" aria-hidden="true"></i></span><div><div class="kost-kpi-label">Belum dibayar</div><div class="kost-kpi-value">{{ $invoiceStats['unpaid'] }}</div></div></div></div>
    <div class="col-12 col-sm-6 col-xl-3"><div class="kost-kpi-card admin-summary-card"><span class="admin-summary-icon admin-summary-icon-success"><i class="bi bi-check2-circle" aria-hidden="true"></i></span><div><div class="kost-kpi-label">Lunas</div><div class="kost-kpi-value">{{ $invoiceStats['paid'] }}</div></div></div></div>
    <div class="col-12 col-sm-6 col-xl-3"><div class="kost-kpi-card admin-summary-card"><span class="admin-summary-icon admin-summary-icon-info"><i class="bi bi-wallet2" aria-hidden="true"></i></span><div><div class="kost-kpi-label">Nilai seluruh tagihan</div><div class="kost-kpi-value">Rp {{ number_format($invoiceStats['total_amount'], 0, ',', '.') }}</div></div></div></div>
</div>
</x-page-summary-disclosure>

@if ($invoices->isEmpty())
    <div class="kost-card admin-empty-state" role="status">
        <span class="admin-empty-state-icon"><i class="bi bi-receipt" aria-hidden="true"></i></span>
        <h2>Belum ada tagihan</h2>
        <p>Tagihan yang dibuat untuk penghuni aktif akan muncul di sini.</p>
    </div>
@else
    <div data-dynamic-list data-dynamic-list-unit="tagihan">
        <div class="admin-invoice-list" aria-label="Daftar tagihan" data-dynamic-list-items>
        @foreach ($invoices as $invoice)
            @php
                $isPaid = $invoice->status === \App\Models\Invoice::STATUS_PAID;
                $invoiceAmount = (float) $invoice->total_amount;
                $residentName = $invoice->resident?->user?->name ?? 'Penghuni tidak tersedia';
                $roomNumber = $invoice->resident?->room?->number;
            @endphp
            <article class="kost-card admin-invoice-card" data-dynamic-item data-id="{{ $invoice->id }}" data-created-at="{{ $invoice->period_start->getTimestamp() }}">
                <div class="admin-invoice-main">
                    <span class="admin-summary-icon {{ $isPaid ? 'admin-summary-icon-success' : 'admin-summary-icon-warning' }}" aria-hidden="true">
                        <i class="bi {{ $isPaid ? 'bi-check2-circle' : 'bi-receipt' }}"></i>
                    </span>
                    <div class="min-w-0">
                        <h2>{{ $residentName }}</h2>
                        <p>Kamar {{ $roomNumber ?? '—' }} <span aria-hidden="true">·</span> Tagihan #{{ $invoice->id }}</p>
                    </div>
                </div>
                <div class="admin-invoice-period">
                    <span>Periode sewa</span>
                    <strong>{{ $invoice->period_start->format('d M Y') }} – {{ $invoice->period_end->format('d M Y') }}</strong>
                </div>
                <div class="admin-invoice-due">
                    <span>Jatuh tempo</span>
                    <strong>{{ $invoice->due_date->format('d M Y') }}</strong>
                </div>
                <div class="admin-invoice-total">
                    <span>Total tagihan</span>
                    <strong>Rp {{ number_format($invoiceAmount, 0, ',', '.') }}</strong>
                </div>
                <div class="admin-invoice-status">
                    <span class="admin-invoice-status-label">Status</span>
                    <x-admin-status :label="\App\Support\StatusLabels::invoice($invoice->status)" :tone="$isPaid ? 'success' : 'warning'" />
                </div>
                <details class="admin-invoice-details">
                    <summary aria-label="Lihat detail tanggal tagihan #{{ $invoice->id }}"><i class="bi bi-three-dots" aria-hidden="true"></i><span class="visually-hidden">Detail</span></summary>
                    <div><span>Diterbitkan</span><strong>{{ $invoice->issue_date->format('d M Y') }}</strong></div>
                </details>
            </article>
        @endforeach
        </div>
        <div class="rooms-pagination-bar admin-list-pagination" data-dynamic-list-pagination></div>
    </div>
@endif
@endsection
