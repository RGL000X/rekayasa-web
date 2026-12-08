@extends('layouts.admin')

@section('title', 'Laporan keuangan')

@php($r = $report)

@section('content')
<h1 class="h3 mb-3">Laporan keuangan bulanan</h1>
<p class="text-muted small"><a href="{{ route('admin.dashboard') }}">← Dashboard admin</a> · data dari transaksi tercatat; sewa kamar saja; tanpa denda.</p>

{{-- Filter periode/bulan --}}
<form method="GET" action="{{ route('admin.laporan.index') }}" class="row g-2 mb-4 align-items-end">
    <div class="col-auto">
        <label for="period" class="form-label small">Periode (YYYY-MM)</label>
        <input type="month" name="period" id="period" value="{{ $r['period'] }}" class="form-control" required>
    </div>
    <div class="col-auto">
        <button type="submit" class="btn btn-primary">Filter</button>
    </div>
    <div class="col-auto">
        <a href="{{ route('admin.laporan.index', ['period' => $r['period'], 'notify' => 1]) }}" class="btn btn-outline-secondary">Bagikan + notifikasi laporan</a>
    </div>
</form>

{{-- Ringkasan total diterima + belum diterima/tertunggak --}}
<div class="row g-3 mb-4">
    <div class="col-6 col-md-3"><div class="card h-100"><div class="card-body">
        <div class="text-muted small">Total pembayaran diterima</div><div class="h4">Rp {{ number_format($r['accepted_total'], 0, ',', '.') }}</div></div></div></div>
    <div class="col-6 col-md-3"><div class="card h-100"><div class="card-body">
        <div class="text-muted small">Belum diterima / tertunggak</div><div class="h4">Rp {{ number_format($r['unpaid_total'], 0, ',', '.') }}</div></div></div></div>
    <div class="col-6 col-md-3"><div class="card h-100"><div class="card-body">
        <div class="text-muted small">Menunggu verifikasi</div><div class="h4">Rp {{ number_format($r['pending_total'], 0, ',', '.') }}</div></div></div></div>
    <div class="col-6 col-md-3"><div class="card h-100"><div class="card-body">
        <div class="text-muted small">Ditolak</div><div class="h4">Rp {{ number_format($r['rejected_total'], 0, ',', '.') }}</div></div></div></div>
</div>

{{-- Rekap per periode --}}
<div class="card mb-4"><div class="card-body">
    <h2 class="h5">Rekap periode {{ $r['period'] }}</h2>
    <table class="table table-sm mb-0"><tbody>
        <tr><th scope="row" class="fw-normal">Rentang</th><td>{{ $r['start'] }} — {{ \Illuminate\Support\Carbon::parse($r['end'])->subDay()->format('Y-m-d') }}</td></tr>
        <tr><th scope="row" class="fw-normal">Total tagihan periode</th><td>Rp {{ number_format($r['invoice_total_period'], 0, ',', '.') }}</td></tr>
        <tr><th scope="row" class="fw-normal">Diterima</th><td>Rp {{ number_format($r['accepted_total'], 0, ',', '.') }}</td></tr>
        <tr><th scope="row" class="fw-normal">Belum diterima / tertunggak</th><td>Rp {{ number_format($r['unpaid_total'], 0, ',', '.') }}</td></tr>
    </tbody></table>
</div></div>

{{-- Tabel transaksi --}}
<h2 class="h5 mb-3">Transaksi (pembayaran diterima)</h2>
@if ($r['transactions']->isEmpty())
    <div class="alert alert-secondary" role="status">Tidak ada transaksi pada periode ini.</div>
@else
    <div class="table-responsive">
        <table class="table table-striped table-hover align-middle">
            <thead><tr><th>Tanggal</th><th>Penghuni</th><th>Kamar</th><th>Metode</th><th>Nominal</th><th>Pengirim</th></tr></thead>
            <tbody>
                @foreach ($r['transactions'] as $payment)
                    <tr>
                        <td>{{ $payment->paid_at?->format('d/m/Y') ?? $payment->verified_at?->format('d/m/Y') }}</td>
                        <td>{{ $payment->user?->name }}</td>
                        <td>{{ $payment->invoice?->resident?->room?->number }}</td>
                        <td>{{ \App\Support\StatusLabels::paymentMethod($payment->method) }}</td>
                        <td>Rp {{ number_format((float) $payment->amount, 0, ',', '.') }}</td>
                        <td>{{ $payment->sender_name ?? '—' }}</td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    </div>
@endif
@endsection
