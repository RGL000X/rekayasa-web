@extends('layouts.tenant')

@section('title', 'Pembayaran')

@php
    $labels = ['lunas'=>'Lunas','menunggu_verifikasi'=>'Menunggu verifikasi','ditolak'=>'Ditolak','terlambat'=>'Terlambat','belum_dibayar'=>'Belum dibayar'];
    $classes = ['lunas'=>'text-bg-success','menunggu_verifikasi'=>'text-bg-warning','ditolak'=>'text-bg-danger','terlambat'=>'text-bg-danger','belum_dibayar'=>'text-bg-secondary'];
@endphp

@section('content')
<div class="d-flex justify-content-between align-items-center mb-3">
    <h1 class="h3 mb-0">Pembayaran & Tagihan</h1>
    <a href="{{ route('tenant.riwayat') }}" class="btn btn-outline-secondary btn-sm">Riwayat transaksi</a>
</div>
<p class="text-muted small"><a href="{{ route('tenant.dashboard') }}">← Dashboard</a> · status tagihan jelas; hanya tagihan kamu; tidak ada denda.</p>

@if ($invoices->isEmpty())
    <div class="alert alert-secondary" role="status">Belum ada tagihan.</div>
@else
    <div class="table-responsive">
        <table class="table table-striped table-hover align-middle">
            <thead><tr><th>Kamar</th><th>Periode</th><th>Terbit</th><th>Jatuh tempo</th><th>Total</th><th>Status</th><th>Aksi</th></tr></thead>
            <tbody>
                @foreach ($invoices as $invoice)
                    @php($status = $statuses[$invoice->id] ?? 'belum_dibayar')
                    <tr>
                        <td>{{ $invoice->resident?->room?->number }}</td>
                        <td class="small">{{ $invoice->period_start->format('d/m/Y') }} — {{ $invoice->period_end->format('d/m/Y') }}</td>
                        <td>{{ $invoice->issue_date->format('d/m/Y') }}</td>
                        <td>{{ $invoice->due_date->format('d/m/Y') }}</td>
                        <td>Rp {{ number_format((float) $invoice->total_amount, 0, ',', '.') }}</td>
                        <td><span class="badge {{ $classes[$status] }}">{{ $labels[$status] }}</span></td>
                        <td>
                            @if ($invoice->status !== \App\Models\Invoice::STATUS_PAID)
                                <a href="{{ route('tenant.payments.create', $invoice) }}" class="btn btn-sm btn-primary">Bayar / kirim bukti</a>
                            @else
                                <span class="text-muted small">—</span>
                            @endif
                        </td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    </div>
@endif
@endsection
