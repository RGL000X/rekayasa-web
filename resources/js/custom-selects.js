let selectId = 0;
const openSelects = new Set();
const typeaheadState = new WeakMap();

function optionElements(select) {
    return Array.from(select.options);
}

function selectedOption(select) {
    return select.selectedOptions[0] || null;
}

function enabledOptions(select) {
    return optionElements(select).filter((option) => !option.disabled);
}

function displayLabel(option) {
    return option?.label?.trim() || option?.textContent?.trim() || 'Pilih opsi';
}

function syncSelect(select) {
    const wrapper = select.closest('[data-kost-select]');
    const trigger = wrapper?.querySelector('[data-kost-select-trigger]');

    if (!(wrapper instanceof HTMLElement) || !(trigger instanceof HTMLButtonElement)) return;

    const option = selectedOption(select);
    const value = trigger.querySelector('[data-kost-select-value]');
    const placeholder = option?.value === '' || !option;

    if (value instanceof HTMLElement) {
        value.textContent = displayLabel(option);
        value.classList.toggle('is-placeholder', placeholder);
    }

    trigger.disabled = select.disabled;
    wrapper.classList.toggle('is-disabled', select.disabled);
    wrapper.classList.toggle('is-invalid', select.classList.contains('is-invalid'));
    wrapper.classList.toggle('is-required', select.dataset.kostSelectRequired === 'true');
    trigger.setAttribute('aria-required', select.dataset.kostSelectRequired === 'true' ? 'true' : 'false');
    trigger.setAttribute('aria-invalid', wrapper.classList.contains('is-invalid') ? 'true' : 'false');
    trigger.title = displayLabel(option);
}

function closeCustomSelect(wrapper, { restoreFocus = false } = {}) {
    const trigger = wrapper.querySelector('[data-kost-select-trigger]');
    const listbox = wrapper.querySelector('[data-kost-select-listbox]');

    wrapper.classList.remove('is-open');
    openSelects.delete(wrapper);

    if (trigger instanceof HTMLButtonElement) {
        trigger.setAttribute('aria-expanded', 'false');
        trigger.removeAttribute('aria-activedescendant');
    }

    if (listbox instanceof HTMLElement) {
        listbox.hidden = true;
    }

    if (restoreFocus && trigger instanceof HTMLButtonElement) {
        trigger.focus();
    }
}

function positionListbox(wrapper) {
    const trigger = wrapper.querySelector('[data-kost-select-trigger]');
    const listbox = wrapper.querySelector('[data-kost-select-listbox]');

    if (!(trigger instanceof HTMLElement) || !(listbox instanceof HTMLElement) || listbox.hidden) return;

    const rect = trigger.getBoundingClientRect();
    const viewportPadding = 8;
    const availableBelow = window.innerHeight - rect.bottom - viewportPadding;
    const availableAbove = rect.top - viewportPadding;
    const openAbove = availableBelow < Math.min(listbox.scrollHeight, 240) && availableAbove > availableBelow;
    const maxHeight = Math.max(100, Math.min(320, openAbove ? availableAbove : availableBelow));
    const width = Math.min(Math.max(rect.width, 180), window.innerWidth - viewportPadding * 2);
    const left = Math.min(Math.max(rect.left, viewportPadding), window.innerWidth - width - viewportPadding);

    listbox.style.width = `${width}px`;
    listbox.style.left = `${left}px`;
    listbox.style.maxHeight = `${maxHeight}px`;
    listbox.style.top = openAbove ? 'auto' : `${rect.bottom + 6}px`;
    listbox.style.bottom = openAbove ? `${window.innerHeight - rect.top + 6}px` : 'auto';
    listbox.classList.toggle('opens-above', openAbove);
}

function setActiveOption(wrapper, optionElement, { scroll = true } = {}) {
    const trigger = wrapper.querySelector('[data-kost-select-trigger]');
    const listbox = wrapper.querySelector('[data-kost-select-listbox]');

    if (!(trigger instanceof HTMLButtonElement) || !(listbox instanceof HTMLElement)) return;

    listbox.querySelectorAll('[role="option"]').forEach((option) => option.classList.remove('is-active'));
    optionElement.classList.add('is-active');
    trigger.setAttribute('aria-activedescendant', optionElement.id);

    if (scroll) {
        optionElement.scrollIntoView({ block: 'nearest' });
    }
}

function selectOption(wrapper, option) {
    const select = wrapper.querySelector('select');
    const trigger = wrapper.querySelector('[data-kost-select-trigger]');

    if (!(select instanceof HTMLSelectElement) || !(trigger instanceof HTMLButtonElement) || option.disabled) return;

    select.value = option.value;
    select.classList.remove('is-invalid');
    select.dispatchEvent(new Event('input', { bubbles: true }));
    select.dispatchEvent(new Event('change', { bubbles: true }));
    wrapper.classList.remove('is-invalid');
    validationFeedback.hidden = true;
    syncSelect(select);
    closeCustomSelect(wrapper);
    trigger.focus();
}

function openCustomSelect(wrapper) {
    const select = wrapper.querySelector('select');
    const trigger = wrapper.querySelector('[data-kost-select-trigger]');
    const listbox = wrapper.querySelector('[data-kost-select-listbox]');

    if (!(select instanceof HTMLSelectElement) || !(trigger instanceof HTMLButtonElement)
        || !(listbox instanceof HTMLElement) || select.disabled) return;

    openSelects.forEach((openWrapper) => {
        if (openWrapper !== wrapper) closeCustomSelect(openWrapper);
    });

    listbox.hidden = false;
    wrapper.classList.add('is-open');
    openSelects.add(wrapper);
    trigger.setAttribute('aria-expanded', 'true');
    positionListbox(wrapper);

    const current = listbox.querySelector('[role="option"][aria-selected="true"]:not([aria-disabled="true"])')
        || listbox.querySelector('[role="option"]:not([aria-disabled="true"])');

    if (current instanceof HTMLElement) {
        setActiveOption(wrapper, current, { scroll: false });
    }
}

function moveActiveOption(wrapper, step) {
    const listbox = wrapper.querySelector('[data-kost-select-listbox]');
    if (!(listbox instanceof HTMLElement)) return;

    const options = Array.from(listbox.querySelectorAll('[role="option"]:not([aria-disabled="true"])'));
    if (options.length === 0) return;

    const activeIndex = options.findIndex((option) => option.classList.contains('is-active'));
    const nextIndex = Math.max(0, Math.min(options.length - 1, activeIndex + step));
    setActiveOption(wrapper, options[nextIndex]);
}

function handleTypeahead(wrapper, key) {
    const select = wrapper.querySelector('select');
    if (!(select instanceof HTMLSelectElement)) return;

    const previous = typeaheadState.get(select);
    const now = Date.now();
    const query = previous && now - previous.time < 700 ? `${previous.query}${key}` : key;
    typeaheadState.set(select, { query, time: now });

    const options = enabledOptions(select);
    const start = Math.max(0, options.findIndex((option) => option === selectedOption(select)) + 1);
    const ordered = [...options.slice(start), ...options.slice(0, start)];
    const match = ordered.find((option) => displayLabel(option).toLocaleLowerCase().startsWith(query.toLocaleLowerCase()));
    if (!match) return;

    const listbox = wrapper.querySelector('[data-kost-select-listbox]');
    const matchingElement = listbox?.querySelector(`[data-option-index="${optionElements(select).indexOf(match)}"]`);
    if (matchingElement instanceof HTMLElement) setActiveOption(wrapper, matchingElement);
}

function createCustomSelect(select) {
    if (select.multiple || select.size > 1 || select.closest('[data-kost-select]')) return;

    const wrapper = document.createElement('div');
    wrapper.className = 'kost-select';
    wrapper.dataset.kostSelect = '';

    selectId += 1;
    const listboxId = `kost-select-listbox-${selectId}`;
    const trigger = document.createElement('button');
    trigger.type = 'button';
    trigger.className = 'kost-select-trigger';
    trigger.dataset.kostSelectTrigger = '';
    trigger.setAttribute('role', 'combobox');
    trigger.setAttribute('aria-haspopup', 'listbox');
    trigger.setAttribute('aria-expanded', 'false');
    trigger.setAttribute('aria-controls', listboxId);

    const labels = Array.from(select.labels || []);
    const labelIds = labels.map((label, index) => {
        if (!label.id) label.id = `${select.id || `kost-select-${selectId}`}-label-${index + 1}`;
        return label.id;
    });
    if (select.getAttribute('aria-labelledby')) {
        trigger.setAttribute('aria-labelledby', select.getAttribute('aria-labelledby'));
    } else if (labelIds.length > 0) {
        trigger.setAttribute('aria-labelledby', labelIds.join(' '));
    } else if (select.getAttribute('aria-label')) {
        trigger.setAttribute('aria-label', select.getAttribute('aria-label'));
    }

    const value = document.createElement('span');
    value.className = 'kost-select-value';
    value.dataset.kostSelectValue = '';

    const validationFeedback = document.createElement('div');
    validationFeedback.className = 'kost-select-validation';
    validationFeedback.dataset.kostSelectValidation = '';
    validationFeedback.setAttribute('role', 'alert');
    validationFeedback.textContent = 'Silakan pilih salah satu opsi.';
    validationFeedback.hidden = true;

    const chevron = document.createElement('i');
    chevron.className = 'bi bi-chevron-down kost-select-chevron';
    chevron.setAttribute('aria-hidden', 'true');
    trigger.append(value, chevron);

    const listbox = document.createElement('div');
    listbox.className = 'kost-select-listbox';
    listbox.id = listboxId;
    listbox.dataset.kostSelectListbox = '';
    listbox.setAttribute('role', 'listbox');
    listbox.hidden = true;

    optionElements(select).forEach((option, index) => {
        const optionElement = document.createElement('div');
        optionElement.className = 'kost-select-option';
        optionElement.id = `${listboxId}-option-${index}`;
        optionElement.dataset.optionIndex = String(index);
        optionElement.setAttribute('role', 'option');
        optionElement.setAttribute('aria-selected', option.selected ? 'true' : 'false');
        if (option.disabled) optionElement.setAttribute('aria-disabled', 'true');
        optionElement.textContent = displayLabel(option);

        if (option.selected) {
            const check = document.createElement('i');
            check.className = 'bi bi-check2 kost-select-option-check';
            check.setAttribute('aria-hidden', 'true');
            optionElement.appendChild(check);
        }

        optionElement.addEventListener('click', () => selectOption(wrapper, option));
        listbox.appendChild(optionElement);
    });

    select.classList.add('kost-select-native');
    if (select.required) {
        select.dataset.kostSelectRequired = 'true';
        select.required = false;
    }
    select.tabIndex = -1;
    select.setAttribute('aria-hidden', 'true');

    select.parentNode?.insertBefore(wrapper, select);
    wrapper.append(select, trigger, validationFeedback, listbox);

    trigger.addEventListener('click', () => {
        if (wrapper.classList.contains('is-open')) closeCustomSelect(wrapper);
        else openCustomSelect(wrapper);
    });

    trigger.addEventListener('keydown', (event) => {
        const isOpen = wrapper.classList.contains('is-open');

        if (event.key === 'ArrowDown' || event.key === 'ArrowUp') {
            event.preventDefault();
            if (!isOpen) openCustomSelect(wrapper);
            else moveActiveOption(wrapper, event.key === 'ArrowDown' ? 1 : -1);
            return;
        }

        if (event.key === 'Home' || event.key === 'End') {
            if (!isOpen) return;
            event.preventDefault();
            const options = listbox.querySelectorAll('[role="option"]:not([aria-disabled="true"])');
            const option = event.key === 'Home' ? options[0] : options[options.length - 1];
            if (option instanceof HTMLElement) setActiveOption(wrapper, option);
            return;
        }

        if (event.key === 'Enter' || event.key === ' ') {
            event.preventDefault();
            if (!isOpen) {
                openCustomSelect(wrapper);
                return;
            }
            const active = listbox.querySelector('[role="option"].is-active');
            const index = Number(active?.dataset.optionIndex);
            const option = optionElements(select)[index];
            if (option) selectOption(wrapper, option);
            return;
        }

        if (event.key === 'Escape' && isOpen) {
            event.preventDefault();
            closeCustomSelect(wrapper);
            return;
        }

        if (event.key === 'Tab' && isOpen) {
            closeCustomSelect(wrapper);
            return;
        }

        if (event.key.length === 1 && !event.ctrlKey && !event.altKey && !event.metaKey) {
            if (!isOpen) openCustomSelect(wrapper);
            handleTypeahead(wrapper, event.key);
        }
    });

    select.addEventListener('change', () => {
        if (select.value !== '') {
            select.classList.remove('is-invalid');
            validationFeedback.hidden = true;
        }

        listbox.querySelectorAll('[role="option"]').forEach((option) => {
            const selected = Number(option.dataset.optionIndex) === select.selectedIndex;
            option.setAttribute('aria-selected', selected ? 'true' : 'false');
            option.querySelector('.kost-select-option-check')?.remove();

            if (selected) {
                const check = document.createElement('i');
                check.className = 'bi bi-check2 kost-select-option-check';
                check.setAttribute('aria-hidden', 'true');
                option.appendChild(check);
            }
        });
        syncSelect(select);
    });

    select.addEventListener('invalid', (event) => {
        event.preventDefault();
        syncSelect(select);
        trigger.focus();
        wrapper.classList.add('is-invalid');
    });

    const errorFeedback = wrapper.nextElementSibling;
    const hasExistingError = errorFeedback instanceof HTMLElement
        && errorFeedback.classList.contains('invalid-feedback');

    if (hasExistingError && errorFeedback instanceof HTMLElement) {
        if (!errorFeedback.id) errorFeedback.id = `${select.id || `kost-select-${selectId}`}-error`;
        trigger.setAttribute('aria-describedby', errorFeedback.id);
    } else {
        validationFeedback.id = `${select.id || `kost-select-${selectId}`}-validation`;
        trigger.setAttribute('aria-describedby', validationFeedback.id);
    }

    select.form?.addEventListener('submit', (event) => {
        if (select.dataset.kostSelectRequired !== 'true' || select.value !== '') return;

        event.preventDefault();
        event.stopImmediatePropagation();
        wrapper.classList.add('is-invalid');
        trigger.setAttribute('aria-invalid', 'true');
        if (!hasExistingError) validationFeedback.hidden = false;
        trigger.focus();
        openCustomSelect(wrapper);
    });

    select.form?.addEventListener('reset', () => window.setTimeout(() => {
        syncSelect(select);
        wrapper.classList.remove('is-invalid');
        validationFeedback.hidden = true;
    }, 0));

    if (hasExistingError) {
        wrapper.classList.toggle('is-invalid', select.classList.contains('is-invalid'));
    }

    syncSelect(select);
}

document.addEventListener('click', (event) => {
    if (!(event.target instanceof Node)) return;

    openSelects.forEach((wrapper) => {
        if (!wrapper.contains(event.target)) closeCustomSelect(wrapper);
    });
});

document.addEventListener('keydown', (event) => {
    if (event.key !== 'Escape') return;
    openSelects.forEach((wrapper) => closeCustomSelect(wrapper));
});

window.addEventListener('resize', () => openSelects.forEach(positionListbox));
window.addEventListener('scroll', () => openSelects.forEach(positionListbox), true);

document.addEventListener('DOMContentLoaded', () => {
    document.querySelectorAll('select.form-select').forEach((select) => {
        if (select instanceof HTMLSelectElement) createCustomSelect(select);
    });
});
