@props([
    'label',
    'tone' => 'neutral',
])

@php
    $bootstrapTone = $tone === 'neutral' ? 'secondary' : $tone;
@endphp

<span class="admin-status-badge admin-status-{{ $tone }} text-bg-{{ $bootstrapTone }}">{{ $label }}</span>
