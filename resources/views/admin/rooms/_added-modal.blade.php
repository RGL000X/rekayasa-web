@if (session('room_added'))
    @php($added = session('room_added'))
    @php($monthlyRent = number_format((float) ($added['monthly_rent'] ?? 0), 0, ',', '.'))

    <div class="modal fade" id="roomAddedModal" tabindex="-1" aria-labelledby="roomAddedModalLabel" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered">
            <div class="modal-content kost-room-added-modal">
                <div class="modal-header">
                    <span class="kost-modal-icon kost-modal-icon-success" aria-hidden="true"><i class="bi bi-check2-circle"></i></span>
                    <div class="min-w-0">
                        <span class="small fw-semibold text-success d-block mb-1">Kamar baru</span>
                        <h2 class="modal-title h5" id="roomAddedModalLabel">Kamar berhasil ditambahkan</h2>
                    </div>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Tutup"></button>
                </div>

                <div class="modal-body">
                    <p class="text-muted small mb-3">
                        Kamar <strong>{{ $added['number'] ?? '—' }}</strong> sudah tersimpan. Berikut ringkasan kamarnya.
                    </p>

                    <dl class="row mb-0 g-2">
                        <dt class="col-5 col-sm-4">Gedung</dt>
                        <dd class="col-7 col-sm-8">{{ $added['building'] ?? '—' }}</dd>

                        <dt class="col-5 col-sm-4">Kamar</dt>
                        <dd class="col-7 col-sm-8">{{ $added['number'] ?? '—' }}</dd>

                        <dt class="col-5 col-sm-4">Tanggal</dt>
                        <dd class="col-7 col-sm-8">{{ $added['date'] ?? '—' }}</dd>

                        <dt class="col-5 col-sm-4">Sewa Bulanan</dt>
                        <dd class="col-7 col-sm-8">Rp {{ $monthlyRent }}</dd>

                        <dt class="col-5 col-sm-4">Luas</dt>
                        <dd class="col-7 col-sm-8">{{ $added['size'] ?? '—' }}</dd>
                    </dl>
                </div>

                <div class="modal-footer gap-2">
                    <a href="{{ $added['detail_url'] ?? route('admin.kamar.index') }}" class="btn btn-primary">
                        <i class="bi bi-eye kost-icon" aria-hidden="true"></i> Lihat detail
                    </a>
                    <a href="{{ $added['return_url'] ?? route('admin.kamar.index') }}" class="btn btn-outline-secondary">
                        <i class="bi bi-arrow-left kost-icon" aria-hidden="true"></i>
                        Kembali ke {{ $added['return_label'] ?? 'Kamar' }}
                    </a>
                </div>
            </div>
        </div>
    </div>
@endif
