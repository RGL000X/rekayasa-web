<div class="modal fade kost-confirm-modal" id="confirmModal" tabindex="-1" role="alertdialog" aria-labelledby="confirmModalLabel" aria-describedby="confirmModalMessage" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content">
            <div class="modal-header">
                <span class="kost-modal-icon kost-modal-icon-warning" aria-hidden="true"><i class="bi bi-shield-exclamation"></i></span>
                <div class="min-w-0">
                    <h2 class="modal-title h5" id="confirmModalLabel">Konfirmasi tindakan</h2>
                    <p class="small text-muted mb-0 mt-1">Periksa kembali sebelum melanjutkan.</p>
                </div>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Tutup"></button>
            </div>

            <div class="modal-body">
                <p class="mb-0" id="confirmModalMessage"></p>
            </div>

            <div class="modal-footer gap-2">
                <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Batal</button>
                <button type="button" class="btn btn-primary" id="confirmModalSubmit"><i class="bi bi-check2 me-1" aria-hidden="true"></i><span id="confirmModalSubmitLabel">Ya, lanjutkan</span></button>
            </div>
        </div>
    </div>
</div>
