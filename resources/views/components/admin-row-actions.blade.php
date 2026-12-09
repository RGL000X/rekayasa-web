@props([
    'label' => 'Aksi',
])

<div class="admin-table-actions admin-list-actions admin-row-actions" aria-label="{{ $label }}">
    {{ $slot }}
</div>
