@props([
    'id',
    'searchLabel' => 'Cari',
    'searchPlaceholder' => 'Cari…',
    'statuses' => [],
    'sorts' => [],
    'total' => 0,
    'unit' => 'item',
    'statusLabel' => 'Filter status',
    'sortLabel' => 'Urutkan',
])

<div class="kost-card admin-list-toolbar mb-3" data-dynamic-list-controls>
    <div class="row g-2 align-items-end">
        <div class="col-12 col-md-5 col-xl-4">
            <label for="{{ $id }}Search" class="form-label small mb-1">{{ $searchLabel }}</label>
            <div class="input-group input-group-sm">
                <span class="input-group-text" aria-hidden="true"><i class="bi bi-search"></i></span>
                <input type="search" id="{{ $id }}Search" class="form-control" placeholder="{{ $searchPlaceholder }}" autocomplete="off" data-dynamic-list-search>
            </div>
        </div>

        @if ($statuses !== [])
            <div class="col-12 col-md-7 col-xl-5">
                <label class="form-label small mb-1" id="{{ $id }}StatusLabel">{{ $statusLabel }}</label>
                <div class="admin-status-filters" role="group" aria-labelledby="{{ $id }}StatusLabel" data-dynamic-list-status-filters>
                    <button type="button" class="btn btn-sm btn-outline-primary active" data-dynamic-status="" aria-pressed="true">
                        Semua <span class="admin-filter-count">{{ $total }}</span>
                    </button>
                    @foreach ($statuses as $status)
                        <button type="button" class="btn btn-sm btn-outline-secondary" data-dynamic-status="{{ $status['value'] }}" aria-pressed="false">
                            {{ $status['label'] }} @if (isset($status['count']))<span class="admin-filter-count">{{ $status['count'] }}</span>@endif
                        </button>
                    @endforeach
                </div>
            </div>
        @endif

        @if ($sorts !== [])
            <div class="col-12 col-md-4 col-xl-3">
                <label for="{{ $id }}Sort" class="form-label small mb-1">{{ $sortLabel }}</label>
                <select id="{{ $id }}Sort" class="form-select form-select-sm" data-dynamic-list-sort>
                    @foreach ($sorts as $sort)
                        <option value="{{ $sort['value'] }}"
                            data-sort-key="{{ $sort['key'] ?? 'createdAt' }}"
                            data-sort-type="{{ $sort['type'] ?? 'number' }}"
                            data-sort-direction="{{ $sort['direction'] ?? 'desc' }}">
                            {{ $sort['label'] }}
                        </option>
                    @endforeach
                </select>
            </div>
        @endif
    </div>

    <div class="d-flex flex-wrap align-items-center justify-content-between gap-2 mt-2">
        <p class="small text-muted mb-0" data-dynamic-list-result-count aria-live="polite">
            {{ $total }} dari {{ $total }} {{ $unit }}
        </p>
        <button type="button" class="btn btn-sm btn-link px-0 d-none" data-dynamic-list-reset>Reset filter</button>
    </div>
</div>

<div class="alert alert-secondary d-none" role="status" data-dynamic-list-no-match>
    Tidak ada {{ $unit }} yang cocok dengan filter.
    <button type="button" class="btn btn-sm btn-link p-0 align-baseline" data-dynamic-list-reset>Reset filter</button>
</div>
