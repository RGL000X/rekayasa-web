@extends('layouts.tenant')

@section('title', 'Riwayat transaksi')

@php
    $labels = ['accepted'=>'Diterima','rejected'=>'Ditolak','pending'=>'Menunggu verifikasi'];
    $classes = ['accepted'=>'text-bg-success','rejected'=>'text-bg-danger','pending'=>'text-bg-warning'];
@endphp

@section('content')
<h1 class="h3 mb-3">Riwayat transaksi</h1>
<p class="text-muted small"><a href="{{ route('tenant.payments') }}">← Pembayaran</a> · hanya transaksi kamu; riwayat tidak dihapus.</p>

@if ($payments->isEmpty())
    <div class="alert alert-secondary" role="status">Belum ada transaksi pembayaran.</div>
@else
    <div class="table-responsive">
        <table class="table table-striped table-hover align-middle">
            <thead><tr><th>Tanggal</th><th>Kamar</th><th>Periode</th><th>Metode</th><th>Nominal</th><th>Pengirim</th><th>Bukti</th><th>Status</th></tr></thead>
            <tbody>
                @foreach ($payments as $payment)
                    <tr>
                        <td>{{ $payment->paid_at?->format('d/m/Y') ?? $payment->created_at->format('d/m/Y') }}</td>
                        <td>{{ $payment->invoice?->resident?->room?->number }}</td>
                        <td class="small">{{ $payment->invoice?->period_start?->format('d/m/Y') }} — {{ $payment->invoice?->period_end?->format('d/m/Y') }}</td>
                        <td>{{ $payment->method }}</td>
                        <td>Rp {{ number_format((float) $payment->amount, 0, ',', '.') }}</td>
                        <td>{{ $payment->sender_name ?? '—' }}</td>
                        <td>
                            @if ($payment->proof_path)
                                <a href="{{ route('payment.proof', $payment) }}" class="btn btn-sm btn-outline-secondary" target="_blank">Bukti</a>
                            @else — @endif
                        </td>
                        <td>
                            <span class="badge {{ $classes[$payment->status] ?? 'text-bg-secondary' }}">{{ $labels[$payment->status] ?? $payment->status }}</span>
                            @if ($payment->status === \App\Models\Payment::STATUS_REJECTED && $payment->rejection_reason)<div class="small text-muted">{{ $payment->rejection_reason }}</div>@endif
                        </td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    </div>
@endif
@endsection
