@extends('layouts.admin')

@section('title', 'Laporan keuangan')

@php
    $r = $report;
    $paidCount = $r['transactions']->count();
    $unpaidCount = count($r['unpaid_items']);
    $reportGeneratedAt = \Illuminate\Support\Carbon::now()->format('d/m/Y H:i');
    $periodName = $r['period_label'].' '.$r['period'];
    $periodPickerLabel = in_array($r['type'], ['monthly', 'six_months'], true)
        ? \Illuminate\Support\Carbon::parse($r['period'].'-01')->locale('id')->translatedFormat('M Y')
        : '';
@endphp

@section('page_title', 'Laporan keuangan')

@section('content')
<div class="report-page" data-report-page>
    <header class="kost-dashboard-hero admin-management-hero report-header">
        <div class="report-letterhead">
            <p class="kost-dashboard-hero-kicker"><i class="bi bi-file-earmark-bar-graph" aria-hidden="true"></i> eM-Kost · Laporan</p>
            <h1 class="report-title">Laporan Keuangan</h1>
            <p class="text-muted small mb-0 report-screen-subtitle">Ringkasan transaksi dan tagihan sewa kamar untuk periode terpilih.</p>
        </div>
        <div class="kost-dashboard-hero-actions report-header-actions">
            <a href="{{ route('admin.dashboard') }}" class="btn kost-dashboard-hero-secondary report-subtitle"><i class="bi bi-arrow-left" aria-hidden="true"></i> Dashboard</a>
        </div>
    </header>

    <section class="report-print-meta" aria-label="Informasi laporan">
        <div class="report-meta-item"><span class="report-meta-label">Periode laporan</span><strong>{{ $periodName }}</strong></div>
        <div class="report-meta-item"><span class="report-meta-label">Tanggal laporan dibuat</span><strong>{{ $reportGeneratedAt }}</strong></div>
        <div class="report-meta-item report-meta-wide"><span class="report-meta-label">Rentang tanggal</span><strong>{{ $r['start'] }} — {{ $r['inclusive_end'] }}</strong></div>
    </section>

    {{-- Pilihan + filter periode --}}
    <div class="kost-card p-3 mb-4 report-filter">
        <form method="GET" action="{{ route('admin.laporan.index') }}" class="report-filter-form" data-month-picker-form>
            <div class="report-filter-fields">
                <div>
                    <label for="type" class="form-label small mb-1">Jenis laporan</label>
                    <select name="type" id="type" class="form-select form-select-sm" required>
                        @foreach ([
                            'weekly' => 'Mingguan (Perminggu)',
                            'monthly' => 'Bulanan (Perbulan)',
                            'six_months' => 'Enam Bulanan (Per 6 Bulan)',
                            'yearly' => 'Tahunan (Pertahun)',
                        ] as $value => $label)
                            <option value="{{ $value }}" @selected($r['type'] === $value)>{{ $label }}</option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label for="{{ in_array($r['type'], ['monthly', 'six_months'], true) ? 'periodPickerButton' : 'period' }}"
                        class="form-label small mb-1 @if (in_array($r['type'], ['monthly', 'six_months'], true)) visually-hidden @endif">
                        @if ($r['type'] === 'weekly') Periode (minggu) @elseif ($r['type'] === 'monthly' || $r['type'] === 'six_months') Periode @else Periode (YYYY) @endif
                    </label>
                    @if ($r['type'] === 'weekly')
                        <input type="week" name="period" id="period" value="{{ $r['period'] }}" class="form-control form-control-sm" required>
                    @elseif ($r['type'] === 'monthly' || $r['type'] === 'six_months')
                        <div class="report-month-picker">
                            <input type="hidden" name="period" id="period" value="{{ $r['period'] }}" data-kost-month-picker required>
                            <button type="button" class="btn date-picker-trigger" id="periodPickerButton"
                                aria-labelledby="periodPickerLabel periodPickerValue" aria-haspopup="dialog"
                                aria-expanded="false" aria-controls="periodPickerCalendar" data-kost-month-picker-trigger>
                                <span class="visually-hidden" id="periodPickerLabel">Periode laporan</span>
                                <i class="bi bi-calendar3" aria-hidden="true"></i>
                                <span class="date-picker-trigger-value" id="periodPickerValue" data-kost-month-picker-value>{{ $periodPickerLabel }}</span>
                                <i class="bi bi-chevron-down date-picker-trigger-chevron" aria-hidden="true"></i>
                            </button>
                            <div class="invalid-feedback" data-kost-month-picker-error @if (! $errors->has('period')) hidden @endif>
                                @error('period'){{ $message }}@else Pilih periode laporan.@enderror
                            </div>
                        </div>
                    @else
                        <input type="number" name="period" id="period" value="{{ $r['period'] }}" class="form-control form-control-sm" min="2000" max="2100" required>
                    @endif
                </div>
                <button type="submit" class="btn btn-primary btn-sm report-filter-submit"><i class="bi bi-funnel" aria-hidden="true"></i> Tampilkan</button>
            </div>
            <div class="report-filter-actions" aria-label="Aksi laporan">
                <span class="report-filter-actions-label">Ekspor &amp; bagikan</span>
                <a href="{{ route('admin.laporan.export', ['type' => $r['type'], 'period' => $r['period']]) }}" class="btn btn-success btn-sm report-action"><i class="bi bi-file-earmark-spreadsheet" aria-hidden="true"></i> Excel</a>
                <button type="button" class="btn btn-outline-primary btn-sm report-action" onclick="window.print(); return false;"><i class="bi bi-printer" aria-hidden="true"></i> Cetak</button>
                <a href="{{ route('admin.laporan.index', ['type' => $r['type'], 'period' => $r['period'], 'notify' => 1]) }}" class="btn btn-outline-secondary btn-sm report-action"><i class="bi bi-share" aria-hidden="true"></i> Bagikan + notifikasi</a>
            </div>
        </form>
    </div>

    {{-- C. Ringkasan Keuangan --}}
    <section class="report-section" aria-labelledby="report-summary-title">
        <div class="report-summary-heading">
            <h2 class="h5 report-section-title" id="report-summary-title">Ringkasan Keuangan</h2>
            <span class="report-summary-period"><i class="bi bi-calendar-range me-1" aria-hidden="true"></i>{{ $periodName }}</span>
        </div>
        <div class="row g-3 mb-4 admin-kpis report-kpis">
            <div class="col-12 col-sm-6 col-xl-3"><div class="kost-kpi-card report-kpi-card report-kpi-success">
                <div class="kost-kpi-label">Total Pembayaran Diterima<span class="visually-hidden"> Total pembayaran yang sudah dibayar</span></div>
                <div class="kost-kpi-value">Rp {{ number_format($r['accepted_total'], 0, ',', '.') }}</div>
                <i class="bi bi-check-circle report-kpi-icon" aria-hidden="true"></i>
            </div></div>
            <div class="col-12 col-sm-6 col-xl-3"><div class="kost-kpi-card report-kpi-card report-kpi-danger">
                <div class="kost-kpi-label">Total Tunggakan<span class="visually-hidden"> Belum diterima / tertunggak</span></div>
                <div class="kost-kpi-value">Rp {{ number_format($r['unpaid_total'], 0, ',', '.') }}</div>
                <i class="bi bi-exclamation-circle report-kpi-icon" aria-hidden="true"></i>
            </div></div>
            <div class="col-12 col-sm-6 col-xl-3"><div class="kost-kpi-card report-kpi-card report-kpi-warning">
                <div class="kost-kpi-label">Menunggu Verifikasi</div>
                <div class="kost-kpi-value">Rp {{ number_format($r['pending_total'], 0, ',', '.') }}</div>
                <i class="bi bi-hourglass-split report-kpi-icon" aria-hidden="true"></i>
            </div></div>
            <div class="col-12 col-sm-6 col-xl-3"><div class="kost-kpi-card report-kpi-card report-kpi-neutral">
                <div class="kost-kpi-label">Pembayaran Ditolak<span class="visually-hidden"> Ditolak</span></div>
                <div class="kost-kpi-value">Rp {{ number_format($r['rejected_total'], 0, ',', '.') }}</div>
                <i class="bi bi-x-circle report-kpi-icon" aria-hidden="true"></i>
            </div></div>
        </div>
    </section>

    {{-- Rekap per periode --}}
    <section class="report-section report-period-summary" aria-labelledby="report-period-title">
        <h2 class="h5 report-section-title" id="report-period-title">Rekap {{ $r['period_label'] }} {{ $r['period'] }}</h2>
        <div class="report-period-card">
            <div class="report-period-range">
                <span class="report-period-icon" aria-hidden="true"><i class="bi bi-calendar3"></i></span>
                <div><span>Rentang laporan</span><strong>{{ $r['start'] }} — {{ $r['inclusive_end'] }}</strong></div>
            </div>
            <div class="report-period-total">
                <span>Total tagihan periode</span>
                <strong>Rp {{ number_format($r['invoice_total_period'], 0, ',', '.') }}</strong>
            </div>
        </div>
    </section>

    {{-- D. Tabel Rekap Pembayaran --}}
    <section class="report-section report-table-section" aria-labelledby="report-paid-title" data-dynamic-list data-dynamic-list-unit="pembayaran">
        <div class="report-section-header d-flex justify-content-between align-items-center mb-3">
            <div><h2 class="h5 mb-1" id="report-paid-title">Rekap Pembayaran</h2><p class="small text-muted mb-0">Sudah Dibayar · pembayaran diterima pada periode ini</p></div>
            <span class="report-section-count report-section-count-success" aria-label="{{ $paidCount }} pembayaran">
                <i class="bi bi-check2-circle" aria-hidden="true"></i>
                <span>{{ $paidCount }} pembayaran</span>
            </span>
        </div>
        @if ($r['transactions']->isEmpty())
            <div class="report-empty-state" role="status">
                <span class="report-empty-icon" aria-hidden="true"><i class="bi bi-wallet2"></i></span>
                <div><strong>Belum ada pembayaran diterima</strong><p>Tidak ada transaksi lunas yang tercatat untuk periode ini.</p></div>
            </div>
        @else
            <x-dynamic-list-toolbar
                id="reportPaid"
                search-label="Cari pembayaran"
                search-placeholder="Nama, kamar, tagihan, metode, pengirim…"
                :total="$paidCount"
                unit="pembayaran"
                status-label="Filter metode"
                :statuses="[
                    ['value' => \App\Models\Payment::METHOD_TRANSFER, 'label' => \App\Support\StatusLabels::paymentMethod(\App\Models\Payment::METHOD_TRANSFER), 'count' => $r['transactions']->where('method', \App\Models\Payment::METHOD_TRANSFER)->count()],
                    ['value' => \App\Models\Payment::METHOD_CASH, 'label' => \App\Support\StatusLabels::paymentMethod(\App\Models\Payment::METHOD_CASH), 'count' => $r['transactions']->where('method', \App\Models\Payment::METHOD_CASH)->count()],
                ]"
                :sorts="[
                    ['value' => 'date-desc', 'label' => 'Tanggal terbaru', 'key' => 'createdAt', 'type' => 'number', 'direction' => 'desc'],
                    ['value' => 'date-asc', 'label' => 'Tanggal terlama', 'key' => 'createdAt', 'type' => 'number', 'direction' => 'asc'],
                    ['value' => 'amount-desc', 'label' => 'Nominal tertinggi', 'key' => 'amount', 'type' => 'number', 'direction' => 'desc'],
                    ['value' => 'amount-asc', 'label' => 'Nominal terendah', 'key' => 'amount', 'type' => 'number', 'direction' => 'asc'],
                    ['value' => 'name-asc', 'label' => 'Penghuni A–Z', 'key' => 'name', 'type' => 'string', 'direction' => 'asc'],
                ]" />

            <div class="table-responsive report-table-responsive report-mobile-cards">
                <table class="table report-table report-table-paid" id="reportPaidTable">
                    <caption class="visually-hidden">Rekap pembayaran yang sudah dibayar</caption>
                    <thead><tr>
                        <th scope="col" class="report-col-number">No.</th>
                        <th scope="col">Nama Penghuni</th>
                        <th scope="col">Kamar</th>
                        <th scope="col">No. Tagihan</th>
                        <th scope="col">Bulan Tagihan</th>
                        <th scope="col">Tanggal Pembayaran</th>
                        <th scope="col">Metode Pembayaran</th>
                        <th scope="col">Pengirim</th>
                        <th scope="col" class="report-number">Nominal Pembayaran</th>
                    </tr></thead>
                    <tbody data-dynamic-list-items>
                        @foreach ($r['transactions'] as $payment)
                            @php
                                $invoice = $payment->invoice;
                                $paidDate = $payment->paid_at?->format('d/m/Y') ?? $payment->verified_at?->format('d/m/Y') ?? '—';
                                $paidAtTimestamp = $payment->paid_at?->getTimestamp() ?? $payment->verified_at?->getTimestamp() ?? $payment->created_at?->getTimestamp() ?? 0;
                                $paymentMethod = \App\Support\StatusLabels::paymentMethod($payment->method);
                                $userName = $payment->user?->name ?? '';
                                $roomNumber = $invoice?->resident?->room?->number ?? '';
                                $invoiceMonth = $invoice?->period_start?->format('m/Y') ?? '';
                                $invoiceNo = $invoice?->id ? '#'.$invoice->id : '—';
                                $amount = (float) $payment->amount;
                                $searchText = \Illuminate\Support\Str::lower(collect([
                                    $userName,
                                    $roomNumber,
                                    $invoiceNo,
                                    $invoiceMonth,
                                    $paidDate,
                                    $paymentMethod,
                                    $payment->sender_name,
                                    $amount,
                                ])->filter()->implode(' '));
                            @endphp

                            <tr data-dynamic-item
                                data-id="{{ $payment->id }}"
                                data-status="{{ $payment->method }}"
                                data-search="{{ $searchText }}"
                                data-name="{{ $userName }}"
                                data-amount="{{ $amount }}"
                                data-created-at="{{ $paidAtTimestamp }}">
                                <td class="report-col-number" data-row-number data-label="No.">{{ $loop->iteration }}</td>
                                <td data-label="Nama penghuni">{{ $userName ?: '—' }}</td>
                                <td data-label="Kamar">{{ $roomNumber ?: '—' }}</td>
                                <td data-label="No. tagihan">{{ $invoiceNo }}</td>
                                <td data-label="Bulan tagihan">{{ $invoiceMonth ?: '—' }}</td>
                                <td class="report-date" data-label="Tanggal pembayaran">{{ $paidDate }}</td>
                                <td data-label="Metode pembayaran">{{ $paymentMethod ?: '—' }}</td>
                                <td data-label="Pengirim">{{ $payment->sender_name ?? '—' }}</td>
                                <td class="report-number" data-label="Nominal pembayaran">Rp {{ number_format($amount, 0, ',', '.') }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        @endif
    </section>

    {{-- E. Tabel Tagihan Belum Dibayar --}}
    <section class="report-section report-table-section" aria-labelledby="report-unpaid-title" data-dynamic-list data-dynamic-list-unit="tagihan">
        <div class="report-section-header d-flex justify-content-between align-items-center mb-3">
            <div><h2 class="h5 mb-1" id="report-unpaid-title">Tagihan Belum Dibayar</h2><p class="small text-muted mb-0">Belum Dibayar · sisa tagihan pada periode ini</p></div>
            <span class="report-section-count report-section-count-danger" aria-label="{{ $unpaidCount }} tagihan">
                <i class="bi bi-exclamation-circle" aria-hidden="true"></i>
                <span>{{ $unpaidCount }} tagihan</span>
            </span>
        </div>
        <div class="report-unpaid-summary">
            <span><i class="bi bi-info-circle" aria-hidden="true"></i> {{ $r['unpaid_count'] }} tagihan belum lunas</span>
            <strong>Rp {{ number_format($r['unpaid_period_total'], 0, ',', '.') }}</strong>
        </div>
        @if ($r['unpaid_items'] === [])
            <div class="alert alert-secondary" role="status">Tidak ada tagihan belum dibayar pada periode ini.</div>
        @else
            <x-dynamic-list-toolbar
                id="reportUnpaid"
                search-label="Cari tagihan"
                search-placeholder="Penghuni, kamar, tagihan, bulan, status…"
                :total="$unpaidCount"
                unit="tagihan"
                status-label="Filter status"
                :statuses="[
                    ['value' => 'Belum dibayar', 'label' => 'Belum dibayar'],
                    ['value' => 'Menunggu verifikasi', 'label' => 'Menunggu verifikasi'],
                    ['value' => 'Terlambat', 'label' => 'Terlambat'],
                ]"
                :sorts="[
                    ['value' => 'due-asc', 'label' => 'Jatuh tempo terawal', 'key' => 'createdAt', 'type' => 'number', 'direction' => 'asc'],
                    ['value' => 'amount-desc', 'label' => 'Sisa pembayaran tertinggi', 'key' => 'amount', 'type' => 'number', 'direction' => 'desc'],
                    ['value' => 'amount-asc', 'label' => 'Sisa pembayaran terendah', 'key' => 'amount', 'type' => 'number', 'direction' => 'asc'],
                    ['value' => 'name-asc', 'label' => 'Penghuni A–Z', 'key' => 'name', 'type' => 'string', 'direction' => 'asc'],
                ]" />

            <div class="table-responsive report-table-responsive report-mobile-cards">
                <table class="table report-table report-table-unpaid" id="reportUnpaidTable">
                    <caption class="visually-hidden">Daftar tagihan belum dibayar</caption>
                    <thead><tr>
                        <th scope="col">Nama Penghuni</th>
                        <th scope="col">Kamar</th>
                        <th scope="col">Tagihan</th>
                        <th scope="col" class="report-number">Sisa Pembayaran<span class="visually-hidden"> Nominal Belum Bayar</span></th>
                        <th scope="col">Jatuh Tempo</th>
                        <th scope="col">Status</th>
                        <th scope="col">Rincian</th>
                    </tr></thead>
                    <tbody data-dynamic-list-items>
                        @foreach ($r['unpaid_items'] as $item)
                            @php
                                $remaining = (float) $item['nominal_belum_bayar'];
                                $totalAmount = (float) $item['total_amount'];
                                $acceptedAmount = (float) $item['accepted_amount'];
                                $dueTimestamp = $item['due_date'] ? (\Illuminate\Support\Carbon::createFromFormat('d/m/Y', $item['due_date'])?->getTimestamp() ?? 0) : 0;
                                $periodTimestamp = $item['period_start'] ? \Illuminate\Support\Carbon::parse($item['period_start'])->getTimestamp() : 0;
                                $userName = $item['user'] ?: '';
                                $roomNumber = $item['room'] ?: '';
                                $invoicePeriod = $item['invoice_month'] ?: '—';
                                $statusBadge = match ($item['status']) {
                                    'Terlambat', 'Ditolak' => 'text-bg-danger',
                                    'Menunggu verifikasi', 'Belum dibayar' => 'text-bg-warning',
                                    default => 'text-bg-info',
                                };
                                $searchText = \Illuminate\Support\Str::lower(collect([
                                    $userName,
                                    $roomNumber,
                                    $item['invoice_no'],
                                    $item['invoice_month'],
                                    $item['month'],
                                    $item['invoice_sequence'],
                                    $item['due_date'],
                                    $item['status'],
                                ])->filter()->implode(' '));
                            @endphp

                            <tr data-dynamic-item
                                data-id="{{ $item['invoice_id'] }}"
                                data-status="{{ $item['status'] }}"
                                data-search="{{ $searchText }}"
                                data-name="{{ $userName }}"
                                data-amount="{{ $remaining }}"
                                data-created-at="{{ $dueTimestamp ?: $periodTimestamp }}">
                                <td data-label="Nama penghuni">{{ $userName ?: '—' }}</td>
                                <td data-label="Kamar">{{ $roomNumber ?: '—' }}</td>
                                <td data-label="Tagihan">
                                    <strong>#{{ $item['invoice_no'] }}</strong>
                                    <span class="report-cell-subtitle">{{ $invoicePeriod }}</span>
                                </td>
                                <td class="report-number" data-label="Sisa pembayaran"><strong>Rp {{ number_format($remaining, 0, ',', '.') }}</strong></td>
                                <td class="report-date" data-label="Jatuh tempo">{{ $item['due_date'] ?: '—' }}</td>
                                <td data-label="Status"><span class="badge {{ $statusBadge }} report-status">{{ $item['status'] }}</span></td>
                                <td data-label="Rincian">
                                    <details class="report-row-details">
                                        <summary>Detail</summary>
                                        <dl>
                                            <div><dt>Bulan</dt><dd>{{ $item['month'] ?: '—' }}</dd></div>
                                            <div><dt>Tagihan Ke</dt><dd>{{ $item['invoice_sequence'] }}</dd></div>
                                            <div><dt>Total Tagihan</dt><dd>Rp {{ number_format($totalAmount, 0, ',', '.') }}</dd></div>
                                            <div><dt>Sudah Dibayar</dt><dd>Rp {{ number_format($acceptedAmount, 0, ',', '.') }}</dd></div>
                                        </dl>
                                    </details>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        @endif
    </section>

</div>
@endsection
