import flatpickr from 'flatpickr';
import { Indonesian } from 'flatpickr/dist/l10n/id.js';
import monthSelectPlugin from 'flatpickr/dist/plugins/monthSelect/index.js';
import weekSelectPlugin from 'flatpickr/dist/plugins/weekSelect/weekSelect.js';

function isoWeek(date) {
    const utcDate = new Date(Date.UTC(date.getFullYear(), date.getMonth(), date.getDate()));
    const day = utcDate.getUTCDay() || 7;
    utcDate.setUTCDate(utcDate.getUTCDate() + 4 - day);

    const yearStart = new Date(Date.UTC(utcDate.getUTCFullYear(), 0, 1));
    const week = Math.ceil(((utcDate - yearStart) / 86400000 + 1) / 7);

    return { year: utcDate.getUTCFullYear(), week };
}

function configureDateInput(input) {
    if (!(input instanceof HTMLInputElement) || input.dataset.datePickerReady === 'true') return;

    const type = input.type;
    if (!['date', 'month', 'week'].includes(type)) return;

    input.dataset.datePickerReady = 'true';
    const options = {
        altInput: true,
        altInputClass: 'form-control date-picker-input',
        allowInput: false,
        disableMobile: true,
        locale: Indonesian,
        minDate: input.min || undefined,
        maxDate: input.max || undefined,
        animate: true,
        static: false,
        onReady: (_dates, _dateString, instance) => {
            const altInput = instance.altInput;
            if (!(altInput instanceof HTMLInputElement)) return;

            if (input.id) {
                altInput.id = `${input.id}-display`;
                const labels = Array.from(input.labels || []);
                labels.forEach((label, index) => {
                    if (!label.id) label.id = `${input.id}-label-${index + 1}`;
                    label.htmlFor = altInput.id;
                });
                if (labels.length > 0) {
                    altInput.setAttribute('aria-labelledby', labels.map((label) => label.id).join(' '));
                }
            }

            const describedBy = input.getAttribute('aria-describedby');
            if (describedBy) altInput.setAttribute('aria-describedby', describedBy);
            if (input.getAttribute('aria-label')) altInput.setAttribute('aria-label', input.getAttribute('aria-label'));
            if (input.classList.contains('is-invalid')) altInput.classList.add('is-invalid');
            if (input.required) altInput.setAttribute('aria-required', 'true');
        },
    };

    if (type === 'month') {
        flatpickr(input, {
            ...options,
            dateFormat: 'Y-m',
            plugins: [monthSelectPlugin({
                shorthand: false,
                dateFormat: 'Y-m',
                altFormat: 'F Y',
                theme: 'light',
            })],
        });

        return;
    }

    if (type === 'week') {
        flatpickr(input, {
            ...options,
            dateFormat: 'Y-\\WW',
            altFormat: '\\Minggu ke-W, Y',
            plugins: [weekSelectPlugin()],
            onChange: (selectedDates, _dateString, instance) => {
                const date = selectedDates[0];
                if (!date) return;

                const { year, week } = isoWeek(date);
                input.value = `${year}-W${String(week).padStart(2, '0')}`;
                if (instance.altInput) {
                    instance.altInput.value = `Minggu ke-${String(week).padStart(2, '0')}, ${year}`;
                }
                input.dispatchEvent(new Event('input', { bubbles: true }));
                input.dispatchEvent(new Event('change', { bubbles: true }));
            },
        });

        return;
    }

    flatpickr(input, {
        ...options,
        dateFormat: 'Y-m-d',
        altFormat: 'd F Y',
    });
}

function configureMonthPickerButton(input) {
    if (!(input instanceof HTMLInputElement) || input.dataset.monthPickerReady === 'true') return;

    const wrapper = input.closest('.report-month-picker');
    const trigger = wrapper?.querySelector('[data-kost-month-picker-trigger]');
    const display = wrapper?.querySelector('[data-kost-month-picker-value]');
    const error = wrapper?.querySelector('[data-kost-month-picker-error]');

    if (!(wrapper instanceof HTMLElement) || !(trigger instanceof HTMLButtonElement)
        || !(display instanceof HTMLElement) || !(error instanceof HTMLElement)) return;

    input.dataset.monthPickerReady = 'true';
    error.id = 'periodPickerError';
    trigger.setAttribute('aria-describedby', error.id);
    const required = input.required;
    input.required = false;

    const renderValue = (value) => {
        if (!value) {
            display.textContent = 'Pilih bulan dan tahun';
            return;
        }

        const [year, month] = value.split('-').map(Number);
        const date = new Date(year, month - 1, 1, 12);
        display.textContent = new Intl.DateTimeFormat('id-ID', {
            month: 'short',
            year: 'numeric',
        }).format(date);
    };

    const picker = flatpickr(input, {
        dateFormat: 'Y-m',
        disableMobile: true,
        locale: Indonesian,
        positionElement: trigger,
        plugins: [monthSelectPlugin({
            shorthand: true,
            dateFormat: 'Y-m',
            altFormat: 'F Y',
            theme: 'light',
        })],
        onReady: (_dates, _dateString, instance) => {
            instance.calendarContainer.id = 'periodPickerCalendar';
            instance.calendarContainer.classList.add('kost-period-calendar');
            instance.calendarContainer.setAttribute('role', 'dialog');
            instance.calendarContainer.setAttribute('aria-label', 'Pilih bulan laporan');

            const title = document.createElement('div');
            title.className = 'kost-period-calendar-title';
            title.innerHTML = '<span class="bi bi-calendar3" aria-hidden="true"></span><span>Pilih Periode</span>';

            const monthLabel = document.createElement('div');
            monthLabel.className = 'kost-period-calendar-label';
            monthLabel.textContent = 'BULAN';

            const months = instance.calendarContainer.querySelector('.flatpickr-monthSelect-months');
            const monthContainer = months?.parentElement;
            if (months instanceof HTMLElement && monthContainer instanceof HTMLElement) {
                instance.calendarContainer.insertBefore(title, instance.calendarContainer.firstChild);
                monthContainer.insertBefore(monthLabel, months);
            }

            renderValue(input.value);
        },
        onOpen: () => trigger.setAttribute('aria-expanded', 'true'),
        onClose: () => trigger.setAttribute('aria-expanded', 'false'),
        onChange: (_dates, value) => {
            renderValue(value);
            if (!value) return;

            wrapper.classList.remove('is-invalid');
            trigger.setAttribute('aria-invalid', 'false');
            error.hidden = true;
        },
    });

    trigger.addEventListener('click', () => {
        if (picker.isOpen) picker.close();
        else picker.open();
    });

    if (required) {
        wrapper.closest('form')?.addEventListener('submit', (event) => {
            if (input.value) return;

            event.preventDefault();
            wrapper.classList.add('is-invalid');
            trigger.setAttribute('aria-invalid', 'true');
            error.hidden = false;
            trigger.focus();
            picker.open();
        });
    }

    if (!error.hidden) {
        wrapper.classList.add('is-invalid');
        trigger.setAttribute('aria-invalid', 'true');
    }
}

document.addEventListener('DOMContentLoaded', () => {
    document.querySelectorAll('[data-kost-month-picker]').forEach((input) => {
        if (input instanceof HTMLInputElement) configureMonthPickerButton(input);
    });

    document.querySelectorAll('input[type="date"], input[type="month"], input[type="week"]')
        .forEach((input) => configureDateInput(input));
});
