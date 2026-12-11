@extends('layouts.tenant')

@section('title', 'Konfirmasi pembayaran')

@php
    $rent = (float) $invoice->rent_amount;
    $total = $total ?? (float) $invoice->total_amount;
    $selectedMethod = old('method', 'transfer');
    $room = $invoice->resident?->room;
@endphp

@section('content')
<div class="payment-confirmation-page">
    <header class="payment-confirmation-hero">
        <div>
            <p class="payment-confirmation-eyebrow"><i class="bi bi-wallet2" aria-hidden="true"></i> Pembayaran tagihan</p>
            <h1>Konfirmasi pembayaran</h1>
            <p>Isi detail pembayaran untuk tagihan kamar Anda.</p>
        </div>
        <a href="{{ route('tenant.payments') }}" class="btn btn-outline-secondary payment-confirmation-back">
            <i class="bi bi-arrow-left" aria-hidden="true"></i> Kembali ke tagihan
        </a>
    </header>

    @if ($errors->any())
        @php
            $paymentFieldLabels = [
                'method' => 'Metode pembayaran',
                'amount' => 'Nominal pembayaran',
                'paid_at' => 'Tanggal pembayaran',
                'sender_name' => 'Nama pengirim',
                'proof' => 'Bukti transfer',
            ];
            $paymentErrorTargets = [
                'method' => '#method-transfer',
                'amount' => '#amount',
                'paid_at' => '#paid_at',
                'sender_name' => '#sender_name',
                'proof' => '#proof',
            ];
        @endphp
        <div class="payment-confirmation-errors" role="alert" aria-labelledby="paymentErrorTitle">
            <span class="payment-confirmation-errors-icon" aria-hidden="true"><i class="bi bi-exclamation-circle-fill"></i></span>
            <div class="payment-confirmation-errors-content">
                <strong id="paymentErrorTitle">Periksa kembali data pembayaran</strong>
                <p>Ada bagian yang belum lengkap atau tidak sesuai. Pilih keterangan di bawah untuk menuju kolomnya.</p>
                <ul>
                    @foreach ($errors->getMessages() as $field => $messages)
                        @foreach ($messages as $message)
                            <li>
                                <a href="{{ $paymentErrorTargets[$field] ?? '#payment-methods' }}">
                                    <strong>{{ $paymentFieldLabels[$field] ?? 'Data pembayaran' }}:</strong> {{ $message }}
                                </a>
                            </li>
                        @endforeach
                    @endforeach
                </ul>
            </div>
        </div>
    @endif

    <div class="row g-4 align-items-start">
        <aside class="col-12 col-lg-5">
            <section class="payment-invoice-summary" aria-labelledby="paymentInvoiceTitle">
                <div class="payment-invoice-summary-heading">
                    <span class="payment-confirmation-icon" aria-hidden="true"><i class="bi bi-receipt-cutoff"></i></span>
                    <div>
                        <p>Ringkasan tagihan</p>
                        <h2 id="paymentInvoiceTitle">Invoice #{{ $invoice->id }}</h2>
                    </div>
                </div>

                <div class="payment-invoice-total">
                    <span>Total yang perlu dibayar</span>
                    <strong>Rp {{ number_format($total, 0, ',', '.') }}</strong>
                    <span class="kost-status-badge {{ $invoice->status === \App\Models\Invoice::STATUS_PAID ? 'kost-status-badge-success' : 'kost-status-badge-warning' }}">
                        {{ \App\Support\StatusLabels::invoice($invoice->status) }}
                    </span>
                </div>

                <dl class="payment-invoice-details">
                    <div>
                        <dt><i class="bi bi-door-open" aria-hidden="true"></i> Kamar</dt>
                        <dd>{{ $room?->number ?? '—' }} <span>{{ $room?->building?->name ?? 'Gedung tidak tersedia' }}</span></dd>
                    </div>
                    <div>
                        <dt><i class="bi bi-calendar-range" aria-hidden="true"></i> Periode sewa</dt>
                        <dd>{{ $invoice->period_start->format('d/m/Y') }} — {{ $invoice->period_end->format('d/m/Y') }}</dd>
                    </div>
                    <div>
                        <dt><i class="bi bi-calendar-plus" aria-hidden="true"></i> Tanggal terbit</dt>
                        <dd>{{ $invoice->issue_date->format('d/m/Y') }}</dd>
                    </div>
                    <div class="payment-invoice-due">
                        <dt><i class="bi bi-alarm" aria-hidden="true"></i> Jatuh tempo</dt>
                        <dd>{{ $invoice->due_date->format('d/m/Y') }}</dd>
                    </div>
                </dl>

                <div class="payment-invoice-breakdown">
                    <div><span>Rincian sewa</span><strong>Rp {{ number_format($rent, 0, ',', '.') }}</strong></div>
                    <div class="payment-invoice-breakdown-total"><span>Total tagihan</span><strong>Rp {{ number_format($total, 0, ',', '.') }}</strong></div>
                </div>
                <p class="payment-invoice-footnote"><i class="bi bi-info-circle" aria-hidden="true"></i> Tagihan mencakup biaya sewa kamar. Token listrik dibayar mandiri.</p>
            </section>
        </aside>

        <div class="col-12 col-lg-7">
            <form class="payment-confirmation-form" method="POST" action="{{ route('tenant.payments.store', $invoice) }}"
                  enctype="multipart/form-data" novalidate data-payment-method-form>
                @csrf
                <div class="payment-confirmation-form-heading">
                    <span class="payment-confirmation-icon payment-confirmation-icon-blue" aria-hidden="true"><i class="bi bi-send-check"></i></span>
                    <div>
                        <h2>Detail pembayaran</h2>
                        <p>Pilih metode dan lengkapi informasi pembayaran.</p>
                    </div>
                </div>

                <fieldset class="payment-method-fieldset" id="payment-methods">
                    <legend>Metode pembayaran</legend>
                    <div class="payment-method-options">
                        <label class="payment-method-card" for="method-transfer">
                            <input class="form-check-input" type="radio" name="method" id="method-transfer" value="transfer"
                                   @checked($selectedMethod === 'transfer') required>
                            <span class="payment-method-icon" aria-hidden="true"><i class="bi bi-bank"></i></span>
                            <span class="payment-method-copy">
                                <strong>Transfer bank</strong>
                                <small>Unggah bukti transfer untuk diverifikasi.</small>
                            </span>
                        </label>
                        <label class="payment-method-card" for="method-cash">
                            <input class="form-check-input" type="radio" name="method" id="method-cash" value="cash"
                                   @checked($selectedMethod === 'cash') required>
                            <span class="payment-method-icon" aria-hidden="true"><i class="bi bi-cash-coin"></i></span>
                            <span class="payment-method-copy">
                                <strong>Tunai kepada pemilik</strong>
                                <small>Bayarkan secara langsung kepada pemilik.</small>
                            </span>
                        </label>
                    </div>
                    @error('method')<div class="text-danger small mt-2">{{ $message }}</div>@enderror
                    <p class="payment-method-note"><i class="bi bi-info-circle" aria-hidden="true"></i> Informasi rekening transfer dapat diminta kepada pemilik atau admin.</p>
                </fieldset>

                <div class="row g-3">
                    <div class="col-12 col-md-6">
                        <label for="amount" class="form-label">Nominal pembayaran</label>
                        <div class="input-group payment-confirmation-input-group">
                            <span class="input-group-text">Rp</span>
                            <input type="number" name="amount" id="amount"
                                   value="{{ old('amount', number_format($total, 0, '', '')) }}"
                                   class="form-control @error('amount') is-invalid @enderror" required min="1" step="1" inputmode="numeric">
                            @error('amount')<div class="invalid-feedback">{{ $message }}</div>@enderror
                        </div>
                    </div>
                    <div class="col-12 col-md-6">
                        <label for="paid_at" class="form-label">Tanggal pembayaran</label>
                        <input type="date" name="paid_at" id="paid_at"
                               value="{{ old('paid_at', now()->format('Y-m-d')) }}"
                               class="form-control @error('paid_at') is-invalid @enderror" required max="{{ now()->format('Y-m-d') }}">
                        @error('paid_at')<div class="invalid-feedback">{{ $message }}</div>@enderror
                    </div>

                    <div class="col-12 payment-confirmation-transfer-field" data-payment-method-fields="transfer"
                         @if ($selectedMethod !== 'transfer') hidden @endif>
                        <label for="sender_name" class="form-label">Nama pengirim <span>Wajib untuk transfer</span></label>
                        <input type="text" name="sender_name" id="sender_name"
                               value="{{ old('sender_name', auth()->user()->name) }}"
                               class="form-control @error('sender_name') is-invalid @enderror" maxlength="255"
                               @if ($selectedMethod === 'transfer') required @endif>
                        @error('sender_name')<div class="invalid-feedback">{{ $message }}</div>@enderror
                    </div>

                    <div class="col-12 payment-confirmation-transfer-field" data-payment-method-fields="transfer"
                         @if ($selectedMethod !== 'transfer') hidden @endif>
                        <label for="proof" class="form-label">Bukti transfer <span>Wajib untuk transfer</span></label>
                        <input type="file" name="proof" id="proof" accept=".jpg,.jpeg,.png,.pdf,image/jpeg,image/png,application/pdf"
                               class="form-control @error('proof') is-invalid @enderror"
                               @if ($selectedMethod === 'transfer') required @endif>
                        <div class="form-text">JPG, PNG, atau PDF; maksimal 5 MB. File disimpan privat dan hanya dapat diakses untuk verifikasi.</div>
                        @error('proof')<div class="invalid-feedback">{{ $message }}</div>@enderror
                    </div>
                </div>

                <div class="payment-confirmation-security">
                    <i class="bi bi-shield-lock-fill" aria-hidden="true"></i>
                    <p>Pembayaran akan berstatus <strong>menunggu verifikasi</strong> sampai diperiksa pemilik. Pembayaran diproses langsung—tidak menggunakan payment gateway.</p>
                </div>

                <div class="payment-confirmation-actions">
                    <button type="submit" class="btn btn-primary">
                        <i class="bi bi-send-fill" aria-hidden="true"></i> Kirim konfirmasi
                    </button>
                    <a href="{{ route('tenant.payments') }}" class="btn btn-outline-secondary">Batal</a>
                </div>
            </form>
        </div>
    </div>
</div>
@endsection
