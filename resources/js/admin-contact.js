import QRCode from 'qrcode';

document.addEventListener('shown.bs.modal', async (event) => {
    const modal = event.target;

    if (!(modal instanceof HTMLElement) || modal.id !== 'adminContactModal') {
        return;
    }

    const qrContainer = modal.querySelector('[data-admin-contact-qr]');
    const canvas = qrContainer?.querySelector('canvas');
    const errorMessage = qrContainer?.querySelector('[data-admin-contact-qr-error]');

    if (!(qrContainer instanceof HTMLElement) || !(canvas instanceof HTMLCanvasElement)) {
        console.error('QR WhatsApp admin tidak dapat ditampilkan: elemen QR tidak tersedia.');
        return;
    }

    if (canvas.dataset.generated === 'true') {
        return;
    }

    const targetUrl = qrContainer.dataset.adminContactQr;

    if (!targetUrl) {
        if (errorMessage instanceof HTMLElement) {
            errorMessage.textContent = 'Tautan WhatsApp belum dikonfigurasi.';
            errorMessage.hidden = false;
        }

        return;
    }

    try {
        await QRCode.toCanvas(canvas, targetUrl, {
            width: 184,
            margin: 1,
            color: { dark: '#173a5e', light: '#ffffff' },
        });
        canvas.dataset.generated = 'true';
    } catch (error) {
        if (errorMessage instanceof HTMLElement) {
            errorMessage.textContent = 'QR WhatsApp gagal dibuat. Gunakan tombol Chat WhatsApp.';
            errorMessage.hidden = false;
        }

        console.error('QR WhatsApp admin gagal dibuat.', error);
    }
});
