@extends('layouts.admin')

@section('title', 'Admin — Tagihan')

@section('content')
<div class="d-flex justify-content-between align-items-center mb-3">
    <h1 class="h3 mb-0">Kelola Tagihan</h1>
    @can('create', \App\Models\Invoice::class)
        <form action="{{ route('admin.invoices.generate') }}" method="POST"
            data-confirm="Generate tagihan bulanan untuk semua penghuni aktif? Tidak ada tagihan ganda."
            data-confirm-title="Generate tagihan"
            data-confirm-label="Generate tagihan"
            data-confirm-variant="btn-primary">
            @csrf
            <button type="submit" class="btn btn-primary">Generate Tagihan</button>
        </form>
    @endcan
</div>

<p class="text-muted small"><a href="{{ route('admin.dashboard') }}">← Dashboard admin</a> · Sewa kamar saja; siklus dari tanggal mulai; jatuh tempo H+5.</p>

@if ($invoices->isEmpty())
    <div class="alert alert-secondary" role="status">Belum ada tagihan.</div>
@else
    <div class="table-responsive">
        <table class="table table-striped table-hover align-middle">
            <thead><tr><th>Penghuni</th><th>Kamar</th><th>Periode</th><th>Terbit</th><th>Jatuh tempo</th><th>Total</th><th>Status</th></tr></thead>
            <tbody>
                @foreach ($invoices as $invoice)
                    <tr>
                        <td>{{ $invoice->resident?->user?->name }}</td>
                        <td>{{ $invoice->resident?->room?->number }}</td>
                        <td>{{ $invoice->period_start->format('d/m/Y') }} — {{ $invoice->period_end->format('d/m/Y') }}</td>
                        <td>{{ $invoice->issue_date->format('d/m/Y') }}</td>
                        <td>{{ $invoice->due_date->format('d/m/Y') }}</td>
                        <td>Rp {{ number_format((float) $invoice->total_amount, 0, ',', '.') }}</td>
                        <td><span class="badge text-bg-secondary">{{ \App\Support\StatusLabels::invoice($invoice->status) }}</span></td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    </div>
@endif
@endsection
