import './bootstrap';
import 'bootstrap';
import { Modal } from 'bootstrap';
import './theme';
import './notifications';
import './payments';
import './admin-lists';

let pendingConfirmForm = null;

document.addEventListener('DOMContentLoaded', () => {
    const roomAddedModal = document.getElementById('roomAddedModal');

    if (roomAddedModal instanceof HTMLElement) {
        Modal.getOrCreateInstance(roomAddedModal).show();
    }

    const confirmModal = document.getElementById('confirmModal');
    const confirmButton = document.getElementById('confirmModalSubmit');

    if (confirmModal instanceof HTMLElement && confirmButton instanceof HTMLButtonElement) {
        confirmButton.addEventListener('click', () => {
            const form = pendingConfirmForm;
            pendingConfirmForm = null;

            Modal.getOrCreateInstance(confirmModal).hide();

            if (form instanceof HTMLFormElement) {
                form.submit();
            }
        });

        confirmModal.addEventListener('hidden.bs.modal', () => {
            pendingConfirmForm = null;
        });
    }
});

document.addEventListener('submit', (event) => {
    const form = event.target;

    if (!(form instanceof HTMLFormElement)) {
        return;
    }

    const message = form.dataset.confirm;

    if (!message) {
        return;
    }

    event.preventDefault();
    pendingConfirmForm = form;

    const title = document.getElementById('confirmModalLabel');
    const messageElement = document.getElementById('confirmModalMessage');
    const confirmButton = document.getElementById('confirmModalSubmit');

    if (title instanceof HTMLElement) {
        title.textContent = form.dataset.confirmTitle || 'Konfirmasi tindakan';
    }

    if (messageElement instanceof HTMLElement) {
        messageElement.textContent = message;
    }

    if (confirmButton instanceof HTMLButtonElement) {
        confirmButton.textContent = form.dataset.confirmLabel || 'Ya, lanjutkan';
        confirmButton.className = `btn ${form.dataset.confirmVariant || 'btn-primary'}`;
    }

    const confirmModal = document.getElementById('confirmModal');

    if (confirmModal instanceof HTMLElement) {
        Modal.getOrCreateInstance(confirmModal).show();
    }
});
