@props([
    'name' => '?',
    'image' => null,
])

@php
    $name = trim((string) ($name ?? ''));
    $initial = $name !== '' ? \Illuminate\Support\Str::substr($name, 0, 1) : '?';
@endphp

@if ($image)
    <img src="{{ $image }}" alt="" class="admin-avatar admin-avatar-image" aria-hidden="true">
@else
    <span class="admin-avatar" aria-hidden="true">{{ \Illuminate\Support\Str::upper($initial) }}</span>
@endif
