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
    const pagination = list.querySelector('[data-dynamic-list-pagination]');
    const pageSize = pagination instanceof HTMLElement
        ? Math.max(1, Number.parseInt(list.dataset.dynamicListPageSize || '10', 10) || 10)
        : 0;
    const resetButtons = list.querySelectorAll('[data-dynamic-list-reset]');

    let activeStatus = '';
    let currentPage = 1;

    const items = () => Array.from(list.querySelectorAll('[data-dynamic-item]'));

    const renderPagination = (matchedCount) => {
        if (!(pagination instanceof HTMLElement)) {
            return;
        }

        pagination.replaceChildren();

        const firstItem = matchedCount === 0 ? 0 : (currentPage - 1) * pageSize + 1;
        const lastItem = Math.min(currentPage * pageSize, matchedCount);
        const summary = document.createElement('p');
        summary.className = 'small text-muted mb-0';
        summary.setAttribute('role', 'status');
        summary.textContent = `Menampilkan ${firstItem}-${lastItem} dari ${matchedCount} ${list.dataset.dynamicListUnit || 'item'}`;
        pagination.appendChild(summary);

        const pageCount = Math.ceil(matchedCount / pageSize);
        if (pageCount <= 1) {
            return;
        }

        const nav = document.createElement('nav');
        nav.setAttribute('aria-label', `Navigasi daftar ${list.dataset.dynamicListUnit || 'item'}`);
        const pageList = document.createElement('ul');
        pageList.className = 'pagination mb-0';

        const addPageButton = (page, label, icon, disabled = false) => {
            const item = document.createElement('li');
            item.className = `page-item${page === currentPage ? ' active' : ''}${disabled ? ' disabled' : ''}`;
            const button = document.createElement('button');
            button.type = 'button';
            button.className = 'page-link';
            button.disabled = disabled;
            button.setAttribute('aria-label', label);

            if (page === currentPage) {
                button.setAttribute('aria-current', 'page');
            }

            if (icon) {
                const iconElement = document.createElement('i');
                iconElement.className = `bi ${icon}`;
                iconElement.setAttribute('aria-hidden', 'true');
                button.appendChild(iconElement);
            } else {
                button.textContent = String(page);
            }

            button.addEventListener('click', () => {
                currentPage = page;
                filter();
            });
            item.appendChild(button);
            pageList.appendChild(item);
        };

        addPageButton(currentPage - 1, 'Halaman sebelumnya', 'bi-chevron-left', currentPage === 1);
        for (let page = 1; page <= pageCount; page += 1) {
            addPageButton(page, `Halaman ${page}`, '');
        }
        addPageButton(currentPage + 1, 'Halaman berikutnya', 'bi-chevron-right', currentPage === pageCount);

        nav.appendChild(pageList);
        pagination.appendChild(nav);
    };

    const filter = () => {
        const query = searchInput instanceof HTMLInputElement ? searchInput.value.trim().toLowerCase() : '';
        const current = items();
        const matchedItems = current.filter((item) => {
            const haystack = text(item.dataset.search);
            const matchesQuery = query === '' || haystack.includes(query);
            const matchesStatus = activeStatus === '' || item.dataset.status === activeStatus;
            return matchesQuery && matchesStatus;
        });
        const matchedSet = new Set(matchedItems);
        const pageCount = pageSize > 0 ? Math.max(1, Math.ceil(matchedItems.length / pageSize)) : 1;
        currentPage = Math.min(currentPage, pageCount);
        const firstIndex = pageSize > 0 ? (currentPage - 1) * pageSize : 0;
        const lastIndex = pageSize > 0 ? firstIndex + pageSize : matchedItems.length;
        const pageItems = new Set(matchedItems.slice(firstIndex, lastIndex));
        let visible = 0;

        current.forEach((item) => {
            const matches = matchedSet.has(item);
            const show = matches && pageItems.has(item);

            item.hidden = !show;
            if (show) {
                visible += 1;
            }

            const rowNumber = item.querySelector('[data-row-number]');
            if (rowNumber instanceof HTMLElement) {
                rowNumber.textContent = show ? String(firstIndex + visible) : '';
            }
        });

        if (resultCount instanceof HTMLElement) {
            if (pageSize > 0) {
                const firstItem = matchedItems.length === 0 ? 0 : firstIndex + 1;
                const lastItem = Math.min(firstIndex + visible, matchedItems.length);
                resultCount.textContent = `Menampilkan ${firstItem}-${lastItem} dari ${matchedItems.length} ${list.dataset.dynamicListUnit || 'item'}`;
            } else {
                resultCount.textContent = `${matchedItems.length} dari ${current.length} ${list.dataset.dynamicListUnit || 'item'}`;
            }
        }

        if (noMatch instanceof HTMLElement) {
            noMatch.classList.toggle('d-none', matchedItems.length > 0);
        }

        renderPagination(matchedItems.length);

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
        currentPage = 1;
        setActiveStatusButton('');
        apply();
    };

    if (searchInput instanceof HTMLInputElement) {
        searchInput.addEventListener('input', () => {
            currentPage = 1;
            filter();
        });
    }

    if (sortSelect instanceof HTMLSelectElement) {
        sortSelect.addEventListener('change', () => {
            currentPage = 1;
            apply();
        });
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
            currentPage = 1;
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
