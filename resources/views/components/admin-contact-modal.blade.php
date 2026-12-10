@php
    $adminPhone = trim((string) config('emkost.admin_phone'));
    $whatsappNumber = preg_replace('/\D+/', '', $adminPhone) ?: '';

    if (str_starts_with($whatsappNumber, '0')) {
        $whatsappNumber = '62'.substr($whatsappNumber, 1);
    } elseif (! str_starts_with($whatsappNumber, '62')) {
        $whatsappNumber = '62'.$whatsappNumber;
    }

    $whatsappUrl = 'https://wa.me/'.$whatsappNumber;
    $telNumber = '+'.$whatsappNumber;
@endphp

<div class="modal fade admin-contact-modal" id="adminContactModal" tabindex="-1"
    aria-labelledby="adminContactModalTitle" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content">
            <div class="modal-header admin-contact-modal-header">
                <span class="admin-contact-icon" aria-hidden="true"><i class="bi bi-headset"></i></span>
                <div>
                    <p class="admin-contact-kicker">Bantuan eM-Kost</p>
                    <h2 class="modal-title" id="adminContactModalTitle">Hubungi Admin</h2>
                </div>
                <button type="button" class="btn-close ms-auto" data-bs-dismiss="modal" aria-label="Tutup"></button>
            </div>
            <div class="modal-body admin-contact-modal-body">
                <p class="admin-contact-description">Hubungi admin melalui telepon atau WhatsApp jika membutuhkan bantuan.</p>
                <div class="admin-contact-number">
                    <span class="admin-contact-number-icon" aria-hidden="true"><i class="bi bi-person-vcard"></i></span>
                    <div>
                        <span>Kontak admin sementara</span>
                        <strong>{{ $adminPhone }}</strong>
                    </div>
                </div>
                <div class="admin-contact-actions">
                    <a href="tel:{{ $telNumber }}" class="btn btn-outline-primary">
                        <i class="bi bi-telephone-fill" aria-hidden="true"></i> Telepon
                    </a>
                    <a href="{{ $whatsappUrl }}" class="btn btn-success" target="_blank" rel="noopener noreferrer">
                        <i class="bi bi-whatsapp" aria-hidden="true"></i> Chat WhatsApp
                    </a>
                </div>
                <div class="admin-contact-qr-card">
                    <div class="admin-contact-qr-copy">
                        <strong>Atau pindai QR WhatsApp</strong>
                        <span>QR ini membuka chat WhatsApp ke nomor di atas.</span>
                    </div>
                    <div class="admin-contact-qr" data-admin-contact-qr="{{ $whatsappUrl }}">
                        <canvas role="img" aria-label="Kode QR untuk membuka WhatsApp admin"></canvas>
                        <p class="admin-contact-qr-error" data-admin-contact-qr-error hidden></p>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>
