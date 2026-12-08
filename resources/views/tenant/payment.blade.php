@extends('layouts.tenant')

@section('title', 'Konfirmasi pembayaran')

@php($rent = (float) $invoice->rent_amount)
@php($total = $total ?? (float) $invoice->total_amount)

@section('content')
<h1 class="h3 mb-3">Konfirmasi pembayaran</h1>

@if ($errors->any())
    <div class="alert alert-danger" role="alert"><ul class="mb-0">@foreach ($errors->all() as $e)<li>{{ $e }}</li>@endforeach</ul></div>
@endif

<div class="row g-4">
    {{-- Detail invoice --}}
    <div class="col-12 col-lg-5">
        <div class="card"><div class="card-body">
            <h2 class="h5 mb-2">Invoice</h2>
            <table class="table table-sm mb-3"><tbody>
                <tr><th scope="row" class="fw-normal">Kamar</th><td>{{ $invoice->resident?->room?->number }} — {{ $invoice->resident?->room?->building?->name }}</td></tr>
                <tr><th scope="row" class="fw-normal">Periode</th><td>{{ $invoice->period_start->format('d/m/Y') }} — {{ $invoice->period_end->format('d/m/Y') }}</td></tr>
                <tr><th scope="row" class="fw-normal">Tanggal terbit</th><td>{{ $invoice->issue_date->format('d/m/Y') }}</td></tr>
                <tr><th scope="row" class="fw-normal">Jatuh tempo</th><td>{{ $invoice->due_date->format('d/m/Y') }}</td></tr>
                <tr><th scope="row" class="fw-normal">Rincian sewa</th><td class="text-end">Rp {{ number_format($rent, 0, ',', '.') }}</td></tr>
                {{-- Tidak ada rincian air (A.2); token listrik self-paid. --}}
                <tr><th scope="row" class="fw-normal">Total</th><td class="text-end fw-semibold">Rp {{ number_format($total, 0, ',', '.') }}</td></tr>
            </tbody></table>
            <p class="small text-muted mb-0">Status tagihan: <span class="badge text-bg-secondary">{{ \App\Support\StatusLabels::invoice($invoice->status) }}</span></p>
        </div></div>
    </div>

    {{-- Form konfirmasi pembayaran --}}
    <div class="col-12 col-lg-7">
        <form method="POST" action="{{ route('tenant.payments.store', $invoice) }}" enctype="multipart/form-data" novalidate>
            @csrf

            <div class="mb-3">
                <label class="form-label d-block">Metode pembayaran</label>
                <div class="form-check">
                    <input class="form-check-input" type="radio" name="method" id="method-transfer" value="transfer" checked>
                    <label class="form-check-label" for="method-transfer">Transfer bank</label>
                </div>
                <div class="form-check">
                    <input class="form-check-input" type="radio" name="method" id="method-cash" value="cash">
                    <label class="form-check-label" for="method-cash">Tunai kepada pemilik</label>
                </div>
                @error('method')<div class="text-danger small">{{ $message }}</div>@enderror
                <div class="form-text">Rekening tujuan transfer diberikan pemilik/admin. Tunai dibayarkan langsung ke pemilik.</div>
            </div>

            <div class="row g-3">
                <div class="col-12 col-md-6">
                    <label for="amount" class="form-label">Nominal (Rp)</label>
                    <input type="number" name="amount" id="amount" value="{{ old('amount', number_format($total, 0, '', '')) }}"
                        class="form-control @error('amount') is-invalid @enderror" required min="1" step="1">
                    @error('amount')<div class="invalid-feedback">{{ $message }}</div>@enderror
                </div>
                <div class="col-12 col-md-6">
                    <label for="paid_at" class="form-label">Tanggal pembayaran</label>
                    <input type="date" name="paid_at" id="paid_at" value="{{ old('paid_at', now()->format('Y-m-d')) }}"
                        class="form-control @error('paid_at') is-invalid @enderror" required max="{{ now()->format('Y-m-d') }}">
                    @error('paid_at')<div class="invalid-feedback">{{ $message }}</div>@enderror
                </div>
                <div class="col-12">
                    <label for="sender_name" class="form-label">Nama pengirim <span class="text-muted">(wajib untuk transfer)</span></label>
                    <input type="text" name="sender_name" id="sender_name" value="{{ old('sender_name', auth()->user()->name) }}"
                        class="form-control @error('sender_name') is-invalid @enderror" maxlength="255">
                    @error('sender_name')<div class="invalid-feedback">{{ $message }}</div>@enderror
                </div>
                <div class="col-12">
                    <label for="proof" class="form-label">Bukti transfer <span class="text-muted">(wajib untuk transfer)</span></label>
                    <input type="file" name="proof" id="proof" accept=".jpg,.jpeg,.png,.pdf,image/jpeg,image/png,application/pdf"
                        class="form-control @error('proof') is-invalid @enderror">
                    <div class="form-text">JPG, PNG, atau PDF. Maks. 5 MB. Disimpan privat & hanya untuk verifikasi.</div>
                    @error('proof')<div class="invalid-feedback">{{ $message }}</div>@enderror
                </div>
            </div>

            <p class="small text-muted mt-3">Pembayaran dikirim dengan status <strong>menunggu verifikasi</strong>; pemilik memverifikasi. Tidak ada payment gateway.</p>

            <div class="d-flex gap-2 mt-3">
                <button type="submit" class="btn btn-primary">Kirim konfirmasi pembayaran</button>
                <a href="{{ route('tenant.dashboard') }}" class="btn btn-outline-secondary">Batal</a>
            </div>
        </form>
    </div>
</div>
@endsection
