@extends('layouts.admin')

@section('title', 'Admin — Pembayaran')

@section('content')
<h1 class="h3 mb-3">Verifikasi Pembayaran</h1>
<p class="text-muted small"><a href="{{ route('admin.dashboard') }}">← Dashboard admin</a> · status menunggu verifikasi → diterima/ditolak; riwayat tidak dihapus.</p>

@if ($payments->isEmpty())
    <div class="alert alert-secondary" role="status">Belum ada pembayaran.</div>
@else
    <div class="table-responsive">
        <table class="table table-striped table-hover align-middle">
            <thead><tr><th>Penghuni</th><th>Kamar</th><th>Periode</th><th>Metode</th><th>Nominal</th><th>Tanggal</th><th>Pengirim</th><th>Bukti</th><th>Status</th><th>Aksi</th></tr></thead>
            <tbody>
                @foreach ($payments as $payment)
                    <tr>
                        <td>{{ $payment->user?->name }}</td>
                        <td>{{ $payment->invoice?->resident?->room?->number }}</td>
                        <td class="small">{{ $payment->invoice?->period_start?->format('d/m/Y') }} — {{ $payment->invoice?->period_end?->format('d/m/Y') }}</td>
                        <td>{{ \App\Support\StatusLabels::paymentMethod($payment->method) }}</td>
                        <td>Rp {{ number_format((float) $payment->amount, 0, ',', '.') }}
                            @php($total = (float) optional($payment->invoice)->total_amount)
                            @if ($total > 0 && abs((float) $payment->amount - $total) > 0.01)<div class="small text-danger">tagihan Rp {{ number_format($total,0,',','.') }}</div>@endif
                        </td>
                        <td>{{ $payment->paid_at?->format('d/m/Y') }}</td>
                        <td>{{ $payment->sender_name ?? '—' }}</td>
                        <td>
                            @if ($payment->proof_path)
                                <a href="{{ route('payment.proof', $payment) }}" class="btn btn-sm btn-outline-secondary" target="_blank">Bukti</a>
                            @else
                                <span class="text-muted small">—</span>
                            @endif
                        </td>
                        <td>
                            <span class="badge {{ $payment->status === \App\Models\Payment::STATUS_ACCEPTED ? 'text-bg-success' : ($payment->status === \App\Models\Payment::STATUS_REJECTED ? 'text-bg-danger' : 'text-bg-warning') }}">{{ \App\Support\StatusLabels::payment($payment->status) }}</span>
                            @if ($payment->status === \App\Models\Payment::STATUS_REJECTED && $payment->rejection_reason)<div class="small text-muted">{{ $payment->rejection_reason }}</div>@endif
                            @if ($payment->verified_at)<div class="small text-muted">{{ $payment->verified_at->format('d/m/Y H:i') }}</div>@endif
                        </td>
                        <td class="text-nowrap">
                            @if ($payment->status === \App\Models\Payment::STATUS_PENDING)
                                @can('verify', $payment)
                                    <form action="{{ route('admin.pembayaran.verify', $payment) }}" method="POST" class="d-inline"
                                        onsubmit="return confirm('Verifikasi (terima) pembayaran ini? Nominal dicocokkan.');">
                                        @csrf
                                        <button type="submit" class="btn btn-sm btn-success">Terima</button>
                                    </form>
                                @endcan
                                @can('reject', $payment)
                                    <form action="{{ route('admin.pembayaran.reject', $payment) }}" method="POST" class="d-inline-block mt-1"
                                        onsubmit="return confirm('Tolak pembayaran ini?');">
                                        @csrf
                                        <label for="reason-{{ $payment->id }}" class="visually-hidden">Alasan penolakan (wajib)</label>
                                        <input type="text" name="rejection_reason" id="reason-{{ $payment->id }}" class="form-control form-control-sm mb-1"
                                            placeholder="Alasan penolakan (wajib)" required maxlength="1000" aria-label="Alasan penolakan (wajib)">
                                        <button type="submit" class="btn btn-sm btn-outline-danger">Tolak</button>
                                    </form>
                                @endcan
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
