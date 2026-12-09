const lists = document.querySelectorAll('[data-dynamic-list]');

const text = (value) => String(value || '').toLowerCase();

const numberValue = (item, key) => Number(item.dataset[key] || 0) || 0;

const compareText = (a, b, key) => text(a.dataset[key]).localeCompare(text(b.dataset[key]), 'id', { numeric: true });

const stableTie = (a, b) => numberValue(b, 'createdAt') - numberValue(a, 'createdAt') || numberValue(b, 'id') - numberValue(a, 'id');

const reorder = (list, itemsContainer, searchInput, sortSelect, statusFilters, filter) => {
    if (!(itemsContainer instanceof HTMLElement)) {
        return filter();
    }

    const items = Array.from(itemsContainer.querySelectorAll('[data-dynamic-item]'));
    const selectedSort = sortSelect instanceof HTMLSelectElement ? sortSelect.selectedOptions[0] : null;
    const key = selectedSort?.dataset.sortKey || 'createdAt';
    const type = selectedSort?.dataset.sortType || 'number';
    const direction = selectedSort?.dataset.sortDirection === 'asc' ? 1 : -1;

    items.sort((a, b) => {
        const result = type === 'string' ? compareText(a, b, key) : numberValue(a, key) - numberValue(b, key);
        return result === 0 ? stableTie(a, b) : result * direction;
    });

    items.forEach((item) => itemsContainer.appendChild(item));
    filter();

    return undefined;
};

lists.forEach((list) => {
    if (!(list instanceof HTMLElement)) {
        return;
    }

    const itemsContainer = list.querySelector('[data-dynamic-list-items]');
    const searchInput = list.querySelector('[data-dynamic-list-search]');
    const sortSelect = list.querySelector('[data-dynamic-list-sort]');
    const statusFilters = list.querySelector('[data-dynamic-list-status-filters]');
    const resultCount = list.querySelector('[data-dynamic-list-result-count]');
    const noMatch = list.querySelector('[data-dynamic-list-no-match]');
    const resetButtons = list.querySelectorAll('[data-dynamic-list-reset]');

    let activeStatus = '';

    const items = () => Array.from(list.querySelectorAll('[data-dynamic-item]'));

    const filter = () => {
        const query = searchInput instanceof HTMLInputElement ? searchInput.value.trim().toLowerCase() : '';
        const current = items();
        let visible = 0;

        current.forEach((item) => {
            const haystack = text(item.dataset.search);
            const matchesQuery = query === '' || haystack.includes(query);
            const matchesStatus = activeStatus === '' || item.dataset.status === activeStatus;
            const show = matchesQuery && matchesStatus;

            item.hidden = !show;
            if (show) {
                visible += 1;
            }

            const rowNumber = item.querySelector('[data-row-number]');
            if (rowNumber instanceof HTMLElement) {
                rowNumber.textContent = show ? String(visible) : '';
            }
        });

        if (resultCount instanceof HTMLElement) {
            resultCount.textContent = `${visible} dari ${current.length} ${list.dataset.dynamicListUnit || 'item'}`;
        }

        if (noMatch instanceof HTMLElement) {
            noMatch.classList.toggle('d-none', visible > 0);
        }

        const hasActiveFilter = query !== '' || activeStatus !== '' || (sortSelect instanceof HTMLSelectElement && sortSelect.selectedIndex > 0);
        resetButtons.forEach((button) => {
            if (button instanceof HTMLElement) {
                button.classList.toggle('d-none', !hasActiveFilter);
            }
        });
    };

    const apply = () => reorder(list, itemsContainer, searchInput, sortSelect, statusFilters, filter);

    const setActiveStatusButton = (status) => {
        if (!(statusFilters instanceof HTMLElement)) {
            return;
        }

        statusFilters.querySelectorAll('[data-dynamic-status]').forEach((button) => {
            if (!(button instanceof HTMLElement)) {
                return;
            }

            const selected = (button.dataset.dynamicStatus || '') === status;
            button.classList.toggle('active', selected);
            button.classList.toggle('btn-outline-primary', selected);
            button.classList.toggle('btn-outline-secondary', !selected);
            button.setAttribute('aria-pressed', selected ? 'true' : 'false');
        });
    };

    const reset = () => {
        if (searchInput instanceof HTMLInputElement) {
            searchInput.value = '';
        }
        if (sortSelect instanceof HTMLSelectElement && sortSelect.options.length > 0) {
            sortSelect.selectedIndex = 0;
        }
        activeStatus = '';
        setActiveStatusButton('');
        apply();
    };

    if (searchInput instanceof HTMLInputElement) {
        searchInput.addEventListener('input', filter);
    }

    if (sortSelect instanceof HTMLSelectElement) {
        sortSelect.addEventListener('change', apply);
    }

    if (statusFilters instanceof HTMLElement) {
        statusFilters.addEventListener('click', (event) => {
            const target = event.target;
            if (!(target instanceof HTMLElement)) {
                return;
            }

            const button = target.closest('[data-dynamic-status]');
            if (!(button instanceof HTMLElement)) {
                return;
            }

            activeStatus = button.dataset.dynamicStatus || '';
            setActiveStatusButton(activeStatus);
            filter();
        });
    }

    resetButtons.forEach((button) => {
        button.addEventListener('click', reset);
    });

    setActiveStatusButton('');
    apply();
});
