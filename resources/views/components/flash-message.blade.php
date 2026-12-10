@props(['message' => null, 'type' => 'success'])

@php
    $type = in_array($type, ['success', 'info', 'warning', 'danger'], true) ? $type : 'info';
    $variants = [
        'success' => ['label' => 'Berhasil', 'icon' => 'bi-check-circle-fill'],
        'info' => ['label' => 'Informasi', 'icon' => 'bi-info-circle-fill'],
        'warning' => ['label' => 'Perhatian', 'icon' => 'bi-exclamation-triangle-fill'],
        'danger' => ['label' => 'Terjadi kesalahan', 'icon' => 'bi-x-circle-fill'],
    ];
    $variant = $variants[$type];
    $isUrgent = in_array($type, ['warning', 'danger'], true);
@endphp

@if (filled($message))
    <div class="alert kost-flash-alert is-{{ $type }}" role="{{ $isUrgent ? 'alert' : 'status' }}"
         aria-live="{{ $isUrgent ? 'assertive' : 'polite' }}" aria-atomic="true">
        <span class="kost-flash-alert-icon" aria-hidden="true">
            <i class="bi {{ $variant['icon'] }}"></i>
        </span>
        <span class="kost-flash-alert-content">
            <strong class="kost-flash-alert-title">{{ $variant['label'] }}</strong>
            <span class="kost-flash-alert-message">{{ $message }}</span>
        </span>
        <button type="button" class="btn-close kost-flash-alert-close" data-bs-dismiss="alert" aria-label="Tutup pemberitahuan"></button>
    </div>
@endif
