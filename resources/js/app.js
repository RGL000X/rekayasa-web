import './bootstrap';
import 'bootstrap';
import { Modal } from 'bootstrap';
import './theme';
import './custom-selects';
import './custom-date-inputs';
import './notifications';
import './payments';
import './admin-lists';
import './topbar-search';
import './admin-contact';
import './report-print';

let pendingConfirmForm = null;

document.addEventListener('DOMContentLoaded', () => {
    const publicNavbarMenu = document.getElementById('navbarMain');

    if (publicNavbarMenu instanceof HTMLElement) {
        publicNavbarMenu.addEventListener('show.bs.collapse', () => {
            const scrollbarWidth = window.innerWidth - document.documentElement.clientWidth;
            document.body.style.setProperty('--kost-navbar-scrollbar-compensation', `${scrollbarWidth}px`);
        });

        publicNavbarMenu.addEventListener('hidden.bs.collapse', () => {
            document.body.style.removeProperty('--kost-navbar-scrollbar-compensation');
        });
    }

    const roomAddedModal = document.getElementById('roomAddedModal');

    if (roomAddedModal instanceof HTMLElement) {
        Modal.getOrCreateInstance(roomAddedModal).show();
    }

    const bookingApprovalBlockedModal = document.getElementById('bookingApprovalBlockedModal');

    if (bookingApprovalBlockedModal instanceof HTMLElement) {
        Modal.getOrCreateInstance(bookingApprovalBlockedModal).show();
    }

    const tenantActivationWelcomeModal = document.getElementById('tenantActivationWelcomeModal');

    if (tenantActivationWelcomeModal instanceof HTMLElement) {
        Modal.getOrCreateInstance(tenantActivationWelcomeModal).show();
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
    const confirmButtonLabel = document.getElementById('confirmModalSubmitLabel');
    const iconWrapper = document.querySelector('#confirmModal .kost-modal-icon');
    const icon = iconWrapper?.querySelector('i');
    const variants = {
        'btn-danger': { wrapper: 'kost-modal-icon-danger', icon: 'bi-shield-exclamation' },
        'btn-warning': { wrapper: 'kost-modal-icon-warning', icon: 'bi-exclamation-triangle' },
        'btn-success': { wrapper: 'kost-modal-icon-success', icon: 'bi-check2-circle' },
        'btn-primary': { wrapper: 'kost-modal-icon-primary', icon: 'bi-info-circle' },
    };
    const variant = variants[form.dataset.confirmVariant || 'btn-primary'] || variants['btn-primary'];

    if (title instanceof HTMLElement) {
        title.textContent = form.dataset.confirmTitle || 'Konfirmasi tindakan';
    }

    if (messageElement instanceof HTMLElement) {
        messageElement.textContent = message;
    }

    if (confirmButton instanceof HTMLButtonElement) {
        confirmButton.className = `btn ${form.dataset.confirmVariant || 'btn-primary'}`;
    }

    if (confirmButtonLabel instanceof HTMLElement) {
        confirmButtonLabel.textContent = form.dataset.confirmLabel || 'Ya, lanjutkan';
    }

    if (iconWrapper instanceof HTMLElement && icon instanceof HTMLElement) {
        iconWrapper.className = `kost-modal-icon ${variant.wrapper}`;
        icon.className = `bi ${variant.icon}`;
    }

    const confirmModal = document.getElementById('confirmModal');

    if (confirmModal instanceof HTMLElement) {
        Modal.getOrCreateInstance(confirmModal).show();
    }
});
