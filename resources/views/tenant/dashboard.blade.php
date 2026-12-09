@extends('layouts.tenant')

@section('title', 'Dashboard Penghuni')

@section('content')
<h1 class="h3 mb-3">Dashboard Penghuni</h1>
<p class="text-muted small">Halo, {{ auth()->user()->name }}.</p>

{{-- Alert tagihan/jatuh tempo --}}
@if ($overdue->isNotEmpty())
    <div class="alert alert-danger" role="alert">
        <strong>Tagihan terlambat!</strong> {{ $overdue->count() }} tagihan jatuh tempo sudah lewat. Tidak ada denda otomatis; segera bayar.
        <a href="{{ route('tenant.payments') }}" class="alert-link">Lihat tagihan</a>
    </div>
@elseif ($dueSoon->isNotEmpty())
    <div class="alert alert-warning" role="alert">
        <strong>Pengingat jatuh tempo!</strong> {{ $dueSoon->count() }} tagihan jatuh tempo dalam 3 hari.
        <a href="{{ route('tenant.payments') }}" class="alert-link">Lihat tagihan</a>
    </div>
@endif

<div class="row g-4 mb-4">
    {{-- Card kamar --}}
    <div class="col-12 col-lg-6">
        <div class="card h-100"><div class="card-body">
            <h2 class="h5">Kamar</h2>
            @if ($room)
                <p class="mb-1"><strong>{{ $room->number }}</strong> — {{ $room->building?->name }}</p>
                <p class="small text-muted mb-1">Lantai {{ $room->floor }} · Ukuran {{ $room->size }} · <span class="badge text-bg-secondary">{{ \App\Support\StatusLabels::room($room->status) }}</span></p>
                <p class="mb-1">Sewa: <strong>Rp {{ number_format((float) $room->monthly_rent, 0, ',', '.') }}</strong>/bulan</p>
                <p class="small text-muted mb-0">Mulai sewa {{ $resident?->start_date?->format('d/m/Y') }} · siklus tagihan dari tanggal ini · H+5</p>
            @else
                <p class="text-muted mb-0">Belum ada kamar aktif.</p>
            @endif
        </div></div>
    </div>

    {{-- Pembayaran + tagihan aktif --}}
    <div class="col-12 col-lg-6">
        <div class="card h-100"><div class="card-body">
            <h2 class="h5">Pembayaran</h2>
            @if ($activeInvoice)
                <h3 class="h6 text-muted">Tagihan aktif</h3>
                <p class="mb-1">Periode {{ $activeInvoice->period_start->format('d/m/Y') }} — {{ $activeInvoice->period_end->format('d/m/Y') }}</p>
                <p class="mb-1">Total <strong>Rp {{ number_format((float) $activeInvoice->total_amount, 0, ',', '.') }}</strong> · jatuh tempo {{ $activeInvoice->due_date->format('d/m/Y') }}</p>
                <p class="mb-3">
                    <span class="badge text-bg-warning">{{ \App\Support\StatusLabels::paymentFlow($invoiceStatus) }}</span>
                </p>
                @if (in_array($invoiceStatus, ['belum_dibayar', 'terlambat', 'ditolak'], true))
                    <a href="{{ route('tenant.payments.create', $activeInvoice) }}" class="btn btn-primary btn-sm me-2">Bayar / kirim bukti</a>
                @elseif ($invoiceStatus === 'menunggu_verifikasi')
                    <p class="small text-muted mb-0">Pembayaran sudah dikirim; menunggu verifikasi admin.</p>
                @endif
                <a href="{{ route('tenant.payments') }}" class="btn btn-outline-secondary btn-sm">Semua tagihan</a>
            @else
                <p class="text-muted mb-1">Tidak ada tagihan aktif.</p>
                <a href="{{ route('tenant.payments') }}" class="btn btn-outline-secondary btn-sm">Semua tagihan</a>
            @endif
        </div></div>
    </div>
</div>

<div class="row g-4">
    {{-- Tabel ringkas riwayat pembayaran --}}
    <div class="col-12 col-lg-8">
        <div class="card"><div class="card-body">
            <div class="d-flex justify-content-between"><h2 class="h5">Riwayat pembayaran ringkas</h2><a href="{{ route('tenant.riwayat') }}" class="small">Lihat semua</a></div>
            @if ($recentPayments->isEmpty())
                <p class="text-muted mb-0">Belum ada pembayaran.</p>
            @else
                <div class="table-responsive">
                    <table class="table table-sm align-middle mb-0">
                        <thead><tr><th>Tanggal</th><th>Metode</th><th>Nominal</th><th>Status</th></tr></thead>
                        <tbody>
                            @foreach ($recentPayments as $payment)
                                <tr>
                                    <td>{{ $payment->paid_at?->format('d/m/Y') ?? $payment->created_at->format('d/m/Y') }}</td>
                                    <td>{{ \App\Support\StatusLabels::paymentMethod($payment->method) }}</td>
                                    <td>Rp {{ number_format((float) $payment->amount, 0, ',', '.') }}</td>
                                    <td><span class="badge text-bg-secondary">{{ \App\Support\StatusLabels::payment($payment->status) }}</span></td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            @endif
        </div></div>
    </div>

    <div class="col-12 col-lg-4">
        {{-- Card keluhan --}}
        <div class="card mb-4"><div class="card-body">
            <div class="d-flex justify-content-between"><h2 class="h5">Keluhan</h2><a href="{{ route('tenant.keluhan.index') }}" class="small">Lihat semua</a></div>
            @if ($complaints->isEmpty())
                <p class="text-muted small mb-0">Belum ada keluhan.</p>
            @else
                <ul class="list-group list-group-flush">
                    @foreach ($complaints as $complaint)
                        <li class="list-group-item px-0 d-flex justify-content-between">
                            <a href="{{ route('tenant.keluhan.show', $complaint) }}">{{ $complaint->title }}</a>
                            <span class="badge text-bg-secondary">{{ \App\Support\StatusLabels::complaint($complaint->status) }}</span>
                        </li>
                    @endforeach
                </ul>
            @endif
            <a href="{{ route('tenant.keluhan.create') }}" class="btn btn-outline-primary btn-sm mt-2">Ajukan keluhan</a>
        </div></div>

        {{-- Card notifikasi terbaru --}}
        <div class="card"><div class="card-body">
            <div class="d-flex justify-content-between"><h2 class="h5">Notifikasi terbaru</h2><a href="#notificationModal" class="small" data-bs-toggle="modal">Notifikasi</a></div>
            @if ($notifications->isEmpty())
                <p class="text-muted small mb-0">Belum ada notifikasi.</p>
            @else
                <ul class="list-group list-group-flush">
                    @foreach ($notifications as $notification)
                        <li class="list-group-item px-0 small">
                            <div class="fw-semibold">{{ $notification->data['title'] ?? 'Notifikasi' }}</div>
                            <div class="text-muted">{{ $notification->data['message'] ?? '' }}</div>
                        </li>
                    @endforeach
                </ul>
            @endif
            @if ($unreadCount > 0)<span class="badge text-bg-primary mt-2">{{ $unreadCount }} belum dibaca</span>@endif
        </div></div>
    </div>
</div>
@endsection
