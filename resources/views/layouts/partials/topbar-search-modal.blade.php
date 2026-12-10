<div class="modal fade kost-global-search-modal" id="globalSearchModal" tabindex="-1"
    aria-labelledby="globalSearchModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered modal-dialog-scrollable">
        <div class="modal-content">
            <div class="modal-header">
                <span class="kost-modal-icon kost-modal-icon-primary" aria-hidden="true"><i class="bi bi-search"></i></span>
                <div class="min-w-0">
                    <h2 class="modal-title h5" id="globalSearchModalLabel">Pencarian cepat</h2>
                    <p class="small text-muted mb-0 mt-1">Temukan menu dan fitur yang Anda perlukan.</p>
                </div>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Tutup pencarian"></button>
            </div>
            <div class="px-3 pb-3">
                <label class="visually-hidden" for="globalSearchInput">Cari halaman atau fitur</label>
                <div class="input-group kost-search-field">
                    <span class="input-group-text"><i class="bi bi-search" aria-hidden="true"></i></span>
                    <input type="search" class="form-control" id="globalSearchInput"
                        placeholder="Cari halaman atau fitur..." autocomplete="off"
                        aria-controls="globalSearchResults">
                    <span class="input-group-text small" aria-hidden="true">Esc</span>
                </div>
            </div>
            <div class="modal-body pt-0">
                <p class="kost-search-caption mb-2">Navigasi cepat</p>
                <div class="list-group kost-search-results" id="globalSearchResults">
                    @foreach ($navGroups as $group)
                        @foreach ($group['items'] as $item)
                            <a class="list-group-item list-group-item-action kost-search-result"
                                href="{{ $item['href'] ?? route($item['route']) }}"
                                @if (! empty($item['modal']))
                                    data-bs-toggle="modal" data-bs-target="#{{ $item['modal'] }}"
                                @endif
                                data-global-search-result
                                data-search-text="{{ $group['label'] }} {{ $item['label'] }}">
                                <span class="kost-search-result-icon" aria-hidden="true">
                                    <i class="bi bi-{{ $item['icon'] }}"></i>
                                </span>
                                <span class="min-w-0">
                                    <span class="d-block fw-semibold">{{ $item['label'] }}</span>
                                    <span class="d-block small text-muted">{{ $group['label'] }}</span>
                                </span>
                                <i class="bi bi-arrow-up-left ms-auto text-muted" aria-hidden="true"></i>
                            </a>
                        @endforeach
                    @endforeach
                    <p class="kost-search-empty text-muted text-center small py-4 mb-0" data-global-search-empty hidden>
                        Tidak ada halaman yang cocok.
                    </p>
                </div>
            </div>
            <div class="modal-footer justify-content-between py-2">
                <span class="small text-muted">Cari menu sesuai akses akun Anda</span>
                <kbd class="kost-search-shortcut d-none d-sm-inline">Ctrl K</kbd>
            </div>
        </div>
    </div>
</div>
