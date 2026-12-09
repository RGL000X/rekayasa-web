@extends('layouts.admin')

@section('title', 'Laporan keuangan')

@php
    $r = $report;
    $paidCount = $r['transactions']->count();
    $unpaidCount = count($r['unpaid_items']);
    $reportGeneratedAt = \Illuminate\Support\Carbon::now()->format('d/m/Y H:i');
    $periodName = $r['period_label'].' '.$r['period'];
@endphp

@section('page_title', 'Laporan keuangan')

@section('content')
<div class="report-page" data-report-page>
    <header class="kost-page-header report-header">
        <div class="report-letterhead">
            <p class="report-eyebrow">eM-Kost · Kost Rancang</p>
            <h1 class="kost-page-title report-title">LAPORAN KEUANGAN E-M-KOST</h1>
            <p class="text-muted small mb-0 report-screen-subtitle">Laporan keuangan · data dari transaksi tercatat; sewa kamar saja; tanpa denda.</p>
            <p class="report-subtitle"><a href="{{ route('admin.dashboard') }}">← Dashboard admin</a></p>
        </div>
    </header>

    <section class="report-print-meta" aria-label="Informasi laporan">
        <div class="report-meta-item"><span class="report-meta-label">Periode laporan</span><strong>{{ $periodName }}</strong></div>
        <div class="report-meta-item"><span class="report-meta-label">Tanggal laporan dibuat</span><strong>{{ $reportGeneratedAt }}</strong></div>
        <div class="report-meta-item report-meta-wide"><span class="report-meta-label">Rentang tanggal</span><strong>{{ $r['start'] }} — {{ $r['inclusive_end'] }}</strong></div>
    </section>

    {{-- Pilihan + filter periode --}}
    <div class="kost-card p-3 mb-4 report-filter">
        <form method="GET" action="{{ route('admin.laporan.index') }}" class="row g-2 align-items-end">
            <div class="col-12 col-md-3">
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
            <div class="col-12 col-md-3">
                <label for="period" class="form-label small mb-1">
                    @if ($r['type'] === 'weekly') Periode (minggu) @elseif ($r['type'] === 'monthly' || $r['type'] === 'six_months') Periode (YYYY-MM) @else Periode (YYYY) @endif
                </label>
                @if ($r['type'] === 'weekly')
                    <input type="week" name="period" id="period" value="{{ $r['period'] }}" class="form-control form-control-sm" required>
                @elseif ($r['type'] === 'monthly' || $r['type'] === 'six_months')
                    <input type="month" name="period" id="period" value="{{ $r['period'] }}" class="form-control form-control-sm" required>
                @else
                    <input type="number" name="period" id="period" value="{{ $r['period'] }}" class="form-control form-control-sm" min="2000" max="2100" required>
                @endif
            </div>
            <div class="col-12 col-sm-auto"><button type="submit" class="btn btn-primary btn-sm w-100">Filter</button></div>
            <div class="col-12 col-sm-auto"><a href="{{ route('admin.laporan.export', ['type' => $r['type'], 'period' => $r['period']]) }}" class="btn btn-success btn-sm w-100 report-action"><i class="bi bi-file-earmark-spreadsheet" aria-hidden="true"></i> Buat File Excel</a></div>
            <div class="col-12 col-sm-auto"><button type="button" class="btn btn-outline-primary btn-sm w-100 report-action" onclick="window.print(); return false;"><i class="bi bi-printer" aria-hidden="true"></i> Cetak Sekaligus</button></div>
            <div class="col-12 col-sm-auto"><a href="{{ route('admin.laporan.index', ['type' => $r['type'], 'period' => $r['period'], 'notify' => 1]) }}" class="btn btn-outline-secondary btn-sm w-100 report-action"><i class="bi bi-share" aria-hidden="true"></i> Bagikan + notifikasi laporan</a></div>
        </form>
    </div>

    {{-- C. Ringkasan Keuangan --}}
    <section class="report-section" aria-labelledby="report-summary-title">
        <h2 class="h5 report-section-title" id="report-summary-title">Ringkasan Keuangan</h2>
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
        <div class="report-period-grid">
            <div><span>Rentang</span><strong>{{ $r['start'] }} — {{ $r['inclusive_end'] }}</strong></div>
            <div><span>Total tagihan periode</span><strong>Rp {{ number_format($r['invoice_total_period'], 0, ',', '.') }}</strong></div>
        </div>
    </section>

    {{-- D. Tabel Rekap Pembayaran --}}
    <section class="report-section report-table-section" aria-labelledby="report-paid-title" data-dynamic-list data-dynamic-list-unit="pembayaran">
        <div class="report-section-header d-flex justify-content-between align-items-center mb-3">
            <div><h2 class="h5 mb-1" id="report-paid-title">Rekap Pembayaran</h2><p class="small text-muted mb-0">Sudah Dibayar · pembayaran diterima pada periode ini</p></div>
            <span class="badge text-bg-success">{{ $paidCount }}</span>
        </div>
        @if ($r['transactions']->isEmpty())
            <div class="alert alert-secondary" role="status">Tidak ada pembayaran yang sudah dibayar pada periode ini.</div>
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

            <div class="table-responsive report-table-responsive">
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
                                <td class="report-col-number" data-row-number>{{ $loop->iteration }}</td>
                                <td>{{ $userName ?: '—' }}</td>
                                <td>{{ $roomNumber ?: '—' }}</td>
                                <td>{{ $invoiceNo }}</td>
                                <td>{{ $invoiceMonth ?: '—' }}</td>
                                <td class="report-date">{{ $paidDate }}</td>
                                <td>{{ $paymentMethod ?: '—' }}</td>
                                <td>{{ $payment->sender_name ?? '—' }}</td>
                                <td class="report-number">Rp {{ number_format($amount, 0, ',', '.') }}</td>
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
            <span class="badge text-bg-danger">{{ $unpaidCount }}</span>
        </div>
        <p class="small text-muted report-table-note">
            Tagihan belum dibayar pada periode ini:
            <strong>{{ $r['unpaid_count'] }}</strong> tagihan ·
            <strong>Rp {{ number_format($r['unpaid_period_total'], 0, ',', '.') }}</strong>.
            Excel juga memuat nominal belum bayar, bulan, dan tagihan ke-berapa.
        </p>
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

            <div class="table-responsive report-table-responsive">
                <table class="table report-table report-table-unpaid" id="reportUnpaidTable">
                    <caption class="visually-hidden">Daftar tagihan belum dibayar</caption>
                    <thead><tr>
                        <th scope="col" class="report-col-number">No.</th>
                        <th scope="col">Nama Penghuni</th>
                        <th scope="col">Kamar</th>
                        <th scope="col">No. Tagihan</th>
                        <th scope="col">Bulan Tagihan</th>
                        <th scope="col">Bulan</th>
                        <th scope="col">Tagihan Ke</th>
                        <th scope="col" class="report-number">Total Tagihan</th>
                        <th scope="col" class="report-number">Sudah Dibayar</th>
                        <th scope="col" class="report-number">Sisa Pembayaran<span class="visually-hidden"> Nominal Belum Bayar</span></th>
                        <th scope="col">Jatuh Tempo</th>
                        <th scope="col">Status</th>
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
                                <td class="report-col-number" data-row-number>{{ $loop->iteration }}</td>
                                <td>{{ $userName ?: '—' }}</td>
                                <td>{{ $roomNumber ?: '—' }}</td>
                                <td>#{{ $item['invoice_no'] }}</td>
                                <td>{{ $item['invoice_month'] ?: '—' }}</td>
                                <td>{{ $item['month'] ?: '—' }}</td>
                                <td>{{ $item['invoice_sequence'] }}</td>
                                <td class="report-number">Rp {{ number_format($totalAmount, 0, ',', '.') }}</td>
                                <td class="report-number">Rp {{ number_format($acceptedAmount, 0, ',', '.') }}</td>
                                <td class="report-number">Rp {{ number_format($remaining, 0, ',', '.') }}</td>
                                <td class="report-date">{{ $item['due_date'] ?: '—' }}</td>
                                <td><span class="badge {{ $statusBadge }} report-status">{{ $item['status'] }}</span></td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        @endif
    </section>

    {{-- F. Ringkasan Akhir --}}
    <section class="report-section report-final-summary" aria-labelledby="report-final-title">
        <h2 class="h5 report-section-title" id="report-final-title">Ringkasan Akhir</h2>
        <dl class="report-final-grid">
            <div><dt>Total tagihan periode</dt><dd>Rp {{ number_format($r['invoice_total_period'], 0, ',', '.') }}</dd></div>
            <div><dt>Total pembayaran diterima</dt><dd>Rp {{ number_format($r['accepted_total'], 0, ',', '.') }}</dd></div>
            <div><dt>Total pembayaran tertunggak</dt><dd>Rp {{ number_format($r['unpaid_total'], 0, ',', '.') }}</dd></div>
            <div><dt>Total tagihan belum dibayar</dt><dd>Rp {{ number_format($r['unpaid_period_total'], 0, ',', '.') }}</dd></div>
        </dl>
    </section>
</div>
@endsection
