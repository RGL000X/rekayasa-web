<div class="modal fade kost-notification-modal" id="notificationModal" tabindex="-1" aria-labelledby="notificationModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered modal-dialog-scrollable kost-notification-modal-dialog">
        <div class="modal-content">
            <div class="modal-header kost-notification-modal-header">
                <span class="kost-notification-modal-icon" aria-hidden="true"><i class="bi bi-bell-fill"></i></span>
                <div class="min-w-0 flex-grow-1">
                    <strong class="d-block" id="notificationModalLabel">Notifikasi</strong>
                    <span class="small text-muted" data-notification-status>
                        {{ auth()->user()?->unreadNotifications()->count() ?? 0 }} belum dibaca
                    </span>
                </div>
                <a class="kost-notification-modal-all" href="{{ route('notifications.index') }}">Lihat semua</a>
                <button type="button" class="btn kost-notification-modal-close" data-bs-dismiss="modal" data-notification-close
                        aria-label="Tutup notifikasi" title="Tutup notifikasi">
                    <i class="bi bi-x-lg" aria-hidden="true"></i>
                </button>
            </div>

            <div class="modal-body p-0">
                <div class="list-group list-group-flush kost-notification-list" data-notification-list>
                    <div class="kost-notification-empty">
                        <span class="kost-notification-empty-icon" aria-hidden="true"><i class="bi bi-bell-slash"></i></span>
                        <span class="fw-semibold">Belum ada notifikasi</span>
                        <span class="small text-muted">Notifikasi baru akan muncul di sini.</span>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<div class="toast-container position-fixed bottom-0 end-0 p-3 kost-notification-toasts" id="notificationToasts"
     aria-live="polite" aria-atomic="true" style="z-index: 1080;"></div>
