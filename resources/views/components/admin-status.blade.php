@props([
    'label',
    'tone' => 'neutral',
])

<span class="admin-status-badge admin-status-{{ $tone }}">{{ $label }}</span>
