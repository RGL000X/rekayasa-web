@props([
    'label',
    'icon' => 'bar-chart',
])

<details class="page-summary-disclosure">
    <summary class="page-summary-summary">
        <span><i class="bi bi-{{ $icon }}" aria-hidden="true"></i>{{ $label }}</span>
        <i class="bi bi-chevron-down page-summary-chevron" aria-hidden="true"></i>
    </summary>
    <div class="page-summary-content">
        {{ $slot }}
    </div>
</details>
