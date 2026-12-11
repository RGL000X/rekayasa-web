@extends('layouts.admin')

@section('title', 'Keluhan #'.$complaint->id)

@section('page_title', 'Detail Keluhan')

@section('content')
@php
    $nextStatuses = \App\Models\Complaint::TRANSITIONS[$complaint->status] ?? [];
    $isResolved = $complaint->status === \App\Models\Complaint::STATUS_RESOLVED;
    $statusClass = match ($complaint->status) {
        \App\Models\Complaint::STATUS_RESOLVED => 'admin-status-success',
        \App\Models\Complaint::STATUS_PROCESSING => 'admin-status-warning',
        default => 'admin-status-info',
    };
@endphp

<div class="complaint-detail-page">
    <header class="kost-dashboard-hero booking-detail-hero complaint-detail-hero">
        <div class="kost-dashboard-hero-copy">
            <p class="kost-dashboard-hero-kicker"><i class="bi bi-chat-square-text-fill" aria-hidden="true"></i> Layanan penghuni</p>
            <h1>Keluhan #{{ $complaint->id }}</h1>
            <p>{{ $isResolved ? 'Keluhan ini selesai dan hanya dapat dilihat.' : 'Tinjau keluhan dan lanjutkan ke tahap penanganan berikutnya.' }}</p>
        </div>
        <div class="kost-dashboard-hero-actions">
            <span class="booking-detail-hero-status {{ $complaint->status === \App\Models\Complaint::STATUS_RESOLVED ? 'is-success' : ($complaint->status === \App\Models\Complaint::STATUS_PROCESSING ? 'is-warning' : 'is-neutral') }}">
                <i class="bi bi-circle-fill" aria-hidden="true"></i>{{ \App\Support\StatusLabels::complaint($complaint->status) }}
            </span>
            <a href="{{ route('admin.keluhan.index') }}" class="btn kost-dashboard-hero-secondary">
                <i class="bi bi-arrow-left" aria-hidden="true"></i> Kembali ke keluhan
            </a>
        </div>
    </header>

    <div class="complaint-detail-layout">
        <div class="complaint-detail-main">
            <section class="booking-detail-card" aria-labelledby="complaintOverviewTitle">
                <div class="booking-detail-card-heading">
                    <span class="booking-detail-section-icon" aria-hidden="true"><i class="bi bi-card-text"></i></span>
                    <div>
                        <h2 id="complaintOverviewTitle">Informasi keluhan</h2>
                        <p>Detail pengajuan dari penghuni.</p>
                    </div>
                </div>

                <dl class="booking-detail-grid">
                    <div class="booking-detail-item booking-detail-item-primary">
                        <dt><i class="bi bi-person" aria-hidden="true"></i> Penghuni</dt>
                        <dd>{{ $complaint->user?->name ?? '—' }}</dd>
                        <span>{{ $complaint->user?->email ?? '—' }}</span>
                    </div>
                    <div class="booking-detail-item">
                        <dt><i class="bi bi-door-open" aria-hidden="true"></i> Kamar</dt>
                        <dd>{{ $complaint->room?->number ?? '—' }}</dd>
                    </div>
                    <div class="booking-detail-item">
                        <dt><i class="bi bi-calendar3" aria-hidden="true"></i> Tanggal pengajuan</dt>
                        <dd>{{ $complaint->created_at?->format('d/m/Y H:i') ?? '—' }}</dd>
                    </div>
                    <div class="booking-detail-item">
                        <dt><i class="bi bi-flag" aria-hidden="true"></i> Status</dt>
                        <dd><span class="admin-status-badge {{ $statusClass }}">{{ \App\Support\StatusLabels::complaint($complaint->status) }}</span></dd>
                    </div>
                    @if ($complaint->estimated_resolution_date)
                        <div class="booking-detail-item">
                            <dt><i class="bi bi-calendar-check" aria-hidden="true"></i> Estimasi penyelesaian</dt>
                            <dd>{{ $complaint->estimated_resolution_date->format('d/m/Y') }}</dd>
                        </div>
                    @endif
                </dl>

                <div class="complaint-description">
                    <h3><i class="bi bi-chat-left-text me-1" aria-hidden="true"></i>{{ $complaint->title }}</h3>
                    <p>{{ $complaint->description }}</p>
                </div>

                @if ($complaint->photo_path)
                    <div class="complaint-photo-section">
                        <div class="complaint-photo-heading">
                            <div>
                                <h3><i class="bi bi-image me-1" aria-hidden="true"></i>Foto pendukung</h3>
                                <p>Foto ini hanya dapat dilihat oleh penghuni terkait dan admin.</p>
                            </div>
                            <a href="{{ route('complaints.photo', $complaint) }}" target="_blank" rel="noopener" class="btn btn-sm btn-outline-primary">
                                <i class="bi bi-arrows-fullscreen" aria-hidden="true"></i><span>Lihat ukuran penuh</span>
                            </a>
                        </div>
                        <a href="{{ route('complaints.photo', $complaint) }}" target="_blank" rel="noopener" class="complaint-photo-preview">
                            <img src="{{ route('complaints.photo', $complaint) }}" alt="Foto pendukung keluhan {{ $complaint->title }}">
                        </a>
                    </div>
                @endif
            </section>

            <section class="booking-detail-card complaint-history" aria-labelledby="complaintHistoryTitle">
                <div class="booking-detail-card-heading">
                    <span class="booking-detail-section-icon" aria-hidden="true"><i class="bi bi-clock-history"></i></span>
                    <div>
                        <h2 id="complaintHistoryTitle">Riwayat penanganan</h2>
                        <p>Catatan perubahan status keluhan.</p>
                    </div>
                </div>
                @if ($complaint->events->isEmpty())
                    <div class="booking-history-empty complaint-history-empty">
                        <span class="booking-history-empty-icon" aria-hidden="true"><i class="bi bi-hourglass"></i></span>
                        <strong>Belum ada riwayat penanganan</strong>
                        <span>Riwayat akan muncul setelah admin memperbarui keluhan.</span>
                    </div>
                @else
                    <ul class="booking-timeline complaint-timeline">
                        @foreach ($complaint->events->sortBy('created_at') as $event)
                            @php
                                $eventStatusClass = match ($event->status) {
                                    \App\Models\Complaint::STATUS_RESOLVED => 'admin-status-success',
                                    \App\Models\Complaint::STATUS_PROCESSING => 'admin-status-warning',
                                    \App\Models\Complaint::STATUS_SUBMITTED => 'admin-status-info',
                                    default => 'admin-status-neutral',
                                };
                            @endphp
                            <li class="booking-timeline-item">
                                <span class="booking-timeline-marker" aria-hidden="true"><i class="bi bi-check2"></i></span>
                                <div class="booking-timeline-card">
                                    <div class="booking-timeline-topline">
                                        <span class="admin-status-badge {{ $eventStatusClass }}">{{ $event->status ? \App\Support\StatusLabels::complaint($event->status) : '—' }}</span>
                                        <time class="booking-timeline-time" datetime="{{ $event->created_at->toIso8601String() }}">
                                            <i class="bi bi-clock" aria-hidden="true"></i>{{ $event->created_at->format('d/m/Y H:i') }}
                                        </time>
                                    </div>
                                    @if ($event->user)
                                        <div class="booking-timeline-meta mt-2"><i class="bi bi-person" aria-hidden="true"></i>Oleh {{ $event->user->name }}</div>
                                    @endif
                                    @if ($event->note)
                                        <p class="booking-timeline-note">{{ $event->note }}</p>
                                    @endif
                                </div>
                            </li>
                        @endforeach
                    </ul>
                @endif
            </section>
        </div>

        <aside class="complaint-detail-sidebar">
            @if ($nextStatuses)
                @can('update', $complaint)
                <section class="booking-detail-card complaint-update-card" aria-labelledby="complaintUpdateTitle">
                    <div class="booking-detail-card-heading">
                        <span class="booking-detail-section-icon" aria-hidden="true"><i class="bi bi-pencil-square"></i></span>
                        <div>
                            <h2 id="complaintUpdateTitle">Perbarui penanganan</h2>
                            <p>Status hanya dapat bergerak ke tahap berikutnya.</p>
                        </div>
                    </div>
                    <div class="complaint-update-body">
                        <form method="POST" action="{{ route('admin.keluhan.update', $complaint) }}"
                            data-confirm="Perbarui status keluhan ini?"
                            data-confirm-title="Perbarui keluhan"
                            data-confirm-label="Perbarui status"
                            data-confirm-variant="btn-primary">
                            @csrf
                            @method('PUT')
                            <div class="mb-3">
                                <label for="status" class="form-label">Status</label>
                                <select name="status" id="status" class="form-select @error('status') is-invalid @enderror" required>
                                    @foreach ($nextStatuses as $nextStatus)
                                        <option value="{{ $nextStatus }}" @selected(old('status', $nextStatus) === $nextStatus)>{{ \App\Support\StatusLabels::complaint($nextStatus) }}</option>
                                    @endforeach
                                </select>
                                @error('status')<div class="invalid-feedback">{{ $message }}</div>@enderror
                            </div>
                            @if ($complaint->status === \App\Models\Complaint::STATUS_SUBMITTED)
                                <div class="mb-3">
                                    <label for="estimated_days" class="form-label">Estimasi penyelesaian <span class="text-danger">(wajib)</span></label>
                                    <div class="input-group">
                                        <input type="number" name="estimated_days" id="estimated_days" min="1" max="365" step="1"
                                            value="{{ old('estimated_days') }}"
                                            class="form-control @error('estimated_days') is-invalid @enderror"
                                            placeholder="Contoh: 3" required>
                                        <span class="input-group-text">hari kalender</span>
                                    </div>
                                    @error('estimated_days')<div class="invalid-feedback d-block">{{ $message }}</div>@enderror
                                    <div class="form-text">Tanggal target akan dihitung sejak hari ini dan ditampilkan kepada penghuni.</div>
                                </div>
                            @endif
                            <div class="mb-3">
                                <label for="handling_note" class="form-label">Catatan progres <span class="text-danger">(wajib setiap perubahan)</span></label>
                                <textarea name="handling_note" id="handling_note" rows="4" maxlength="2000" required
                                    class="form-control @error('handling_note') is-invalid @enderror"
                                    placeholder="Jelaskan tindakan atau hasil pada tahap ini...">{{ old('handling_note') }}</textarea>
                                @error('handling_note')<div class="invalid-feedback">{{ $message }}</div>@enderror
                            </div>
                            <button type="submit" class="btn btn-primary w-100">
                                <i class="bi bi-check2-circle me-1" aria-hidden="true"></i>Simpan pembaruan
                            </button>
                        </form>
                    </div>
                </section>
                @endcan
            @else
                <section class="booking-detail-card complaint-resolved-notice" aria-labelledby="complaintResolvedTitle">
                    <div class="booking-detail-card-heading">
                        <span class="booking-detail-section-icon complaint-resolved-icon" aria-hidden="true"><i class="bi bi-check2-circle"></i></span>
                        <div>
                            <h2 id="complaintResolvedTitle">Penanganan selesai</h2>
                            <p>Keluhan ini hanya dapat dilihat. Status dan catatan tidak dapat diubah lagi.</p>
                        </div>
                    </div>
                </section>
            @endif
        </aside>
    </div>
</div>
@endsection
