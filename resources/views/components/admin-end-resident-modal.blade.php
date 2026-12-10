@props([
    'resident',
    'mode' => 'deactivate',
    'userName' => null,
])

@php
    $isEvict = $mode === 'evict';
    $modalId = ($isEvict ? 'usir' : 'nonaktifkan').'-'.$resident->id;
    $reasonId = 'reason-'.$modalId;
    $graceId = 'grace-'.$modalId;
    $title = $isEvict ? 'Usir penghuni' : 'Nonaktifkan penghuni';
    $routeName = $isEvict ? 'admin.penghuni.evict' : 'admin.penghuni.deactivate';
    $submitLabel = $isEvict ? 'Usir' : 'Nonaktifkan';
    $submitClass = $isEvict ? 'btn-danger' : 'btn-warning';
    $modalIcon = $isEvict ? 'bi-person-x' : 'bi-pause-circle';
    $modalIconClass = $isEvict ? 'kost-modal-icon-danger' : 'kost-modal-icon-warning';
    $reasonLabel = $isEvict ? 'Alasan diusir (wajib)' : 'Alasan nonaktifkan (wajib)';
    $userName = $userName ?? $resident->user?->name ?? 'penghuni';
@endphp

<div class="modal fade kost-resident-action-modal" id="{{ $modalId }}" tabindex="-1" aria-labelledby="{{ $modalId }}-label" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content">
            <div class="modal-header">
                <span class="kost-modal-icon {{ $modalIconClass }}" aria-hidden="true"><i class="bi {{ $modalIcon }}"></i></span>
                <div class="min-w-0">
                    <h2 class="modal-title h5" id="{{ $modalId }}-label">{{ $title }}</h2>
                    <p class="small text-muted mb-0 mt-1">{{ $userName }}</p>
                </div>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Tutup"></button>
            </div>
            <form action="{{ route($routeName, $resident) }}" method="POST">
                @csrf
                <div class="modal-body">
                    <div class="mb-3">
                        <label for="{{ $reasonId }}" class="form-label">{{ $reasonLabel }}</label>
                        <textarea name="reason" id="{{ $reasonId }}" class="form-control @error('reason') is-invalid @enderror" rows="3" required maxlength="1000" placeholder="{{ $isEvict ? 'Contoh: kerusakan, pelanggaran ketentuan, konflik…' : 'Contoh: pembayaran bermasalah, permintaan sementara…' }}"></textarea>
                        @error('reason')<div class="invalid-feedback">{{ $message }}</div>@enderror
                    </div>
                    @if (! $isEvict)
                        <div class="mb-3">
                            <label for="{{ $graceId }}" class="form-label">Waktu reaktivasi</label>
                            <input type="number" name="grace_days" id="{{ $graceId }}" class="form-control @error('grace_days') is-invalid @enderror" min="1" max="2" value="2" required>
                            <div class="form-text">Maksimal 2 hari. Reaktivasi bila tagihan lunas dibayar tepat waktu tanpa telat. Kamar tetap terisi selama batas ini.</div>
                            @error('grace_days')<div class="invalid-feedback">{{ $message }}</div>@enderror
                        </div>
                    @else
                        <div class="alert alert-danger" role="note">Kamar langsung kosong. Akun dihapus. Riwayat tetap disimpan tanpa menautkan akun penghuni.</div>
                    @endif
                </div>
                <div class="modal-footer gap-2"><button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Batal</button><button type="submit" class="btn {{ $submitClass }}"><i class="bi {{ $modalIcon }} me-1" aria-hidden="true"></i>{{ $submitLabel }}</button></div>
            </form>
        </div>
    </div>
</div>
