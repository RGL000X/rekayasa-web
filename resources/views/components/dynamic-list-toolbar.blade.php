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
    'showResultCount' => true,
])

<div class="kost-card admin-list-toolbar mb-3" data-dynamic-list-controls>
    <div class="dynamic-toolbar-grid dynamic-toolbar-primary-grid">
        <div class="dynamic-toolbar-field dynamic-toolbar-search">
            <label for="{{ $id }}Search" class="form-label">{{ $searchLabel }}</label>
            <div class="input-group input-group-sm">
                <span class="input-group-text" aria-hidden="true"><i class="bi bi-search"></i></span>
                <input type="search" id="{{ $id }}Search" class="form-control" placeholder="{{ $searchPlaceholder }}" autocomplete="off" data-dynamic-list-search>
            </div>
        </div>
    </div>

    @if ($statuses !== [] || $sorts !== [])
        <details class="dynamic-toolbar-advanced">
            <summary class="dynamic-toolbar-advanced-summary">
                <span><i class="bi bi-sliders2" aria-hidden="true"></i> Filter &amp; urutkan</span>
                <i class="bi bi-chevron-down dynamic-toolbar-advanced-chevron" aria-hidden="true"></i>
            </summary>
            <div class="dynamic-toolbar-grid dynamic-toolbar-options-grid">
        @if ($statuses !== [])
            <div class="dynamic-toolbar-field dynamic-toolbar-filters">
                <label class="form-label" id="{{ $id }}StatusLabel">{{ $statusLabel }}</label>
                <div class="admin-status-filters" role="group" aria-labelledby="{{ $id }}StatusLabel" data-dynamic-list-status-filters>
                    <button type="button" class="btn btn-sm btn-outline-primary active" data-dynamic-status="" aria-pressed="true">
                        <span>Semua</span><span class="admin-filter-count">{{ $total }}</span>
                    </button>
                    @foreach ($statuses as $status)
                        <button type="button" class="btn btn-sm btn-outline-secondary" data-dynamic-status="{{ $status['value'] }}" aria-pressed="false">
                            <span>{{ $status['label'] }}</span> @if (isset($status['count']))<span class="admin-filter-count">{{ $status['count'] }}</span>@endif
                        </button>
                    @endforeach
                </div>
            </div>
        @endif

        @if ($sorts !== [])
            <div class="dynamic-toolbar-field dynamic-toolbar-sort">
                <label for="{{ $id }}Sort" class="form-label">{{ $sortLabel }}</label>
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
        </details>
    @endif

    <div class="dynamic-toolbar-footer">
        @if ($showResultCount)
            <p class="dynamic-toolbar-result" data-dynamic-list-result-count aria-live="polite">
                {{ $total }} dari {{ $total }} {{ $unit }}
            </p>
        @endif
        <button type="button" class="btn btn-sm dynamic-toolbar-reset d-none" data-dynamic-list-reset>
            <i class="bi bi-arrow-counterclockwise" aria-hidden="true"></i>Reset filter
        </button>
    </div>
</div>

<div class="alert alert-secondary d-none" role="status" data-dynamic-list-no-match>
    Tidak ada {{ $unit }} yang cocok dengan filter.
    <button type="button" class="btn btn-sm btn-link p-0 align-baseline" data-dynamic-list-reset>Reset filter</button>
</div>
