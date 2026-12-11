const root = document.querySelector('[data-payments-page]');

if (root instanceof HTMLElement) {
    const list = root.querySelector('[data-payment-list]');
    const searchInput = root.querySelector('[data-payment-search]');
    const sortSelect = root.querySelector('[data-payment-sort]');
    const statusFilters = root.querySelector('[data-payment-status-filters]');
    const resultCount = root.querySelector('[data-payment-result-count]');
    const noMatch = root.querySelector('[data-payment-no-match]');
    const pagination = root.querySelector('[data-payment-pagination]');
    const resetButtons = root.querySelectorAll('[data-payment-reset]');

    let activeStatus = '';
    let currentPage = 1;
    const pageSize = 10;

    const items = () => Array.from(root.querySelectorAll('[data-payment-item]'));

    const sorters = {
        newest: (a, b) => Number(b.dataset.createdAt || 0) - Number(a.dataset.createdAt || 0) || Number(b.dataset.id || 0) - Number(a.dataset.id || 0),
        oldest: (a, b) => Number(a.dataset.createdAt || 0) - Number(b.dataset.createdAt || 0) || Number(a.dataset.id || 0) - Number(b.dataset.id || 0),
        'amount-desc': (a, b) => Number(b.dataset.amount || 0) - Number(a.dataset.amount || 0),
        'amount-asc': (a, b) => Number(a.dataset.amount || 0) - Number(b.dataset.amount || 0),
        pending: (a, b) => {
            const aPending = a.dataset.status === 'pending' ? 0 : 1;
            const bPending = b.dataset.status === 'pending' ? 0 : 1;
            return aPending - bPending || Number(b.dataset.createdAt || 0) - Number(a.dataset.createdAt || 0);
        },
    };

    const reorder = () => {
        if (!(list instanceof HTMLElement)) {
            return;
        }

        const sortKey = sortSelect instanceof HTMLSelectElement ? sortSelect.value : 'newest';
        const sorter = sorters[sortKey] || sorters.newest;

        items().sort(sorter).forEach((item) => list.appendChild(item));
    };

    const renderPagination = (matchedItems) => {
        if (!(pagination instanceof HTMLElement)) {
            return;
        }

        pagination.replaceChildren();

        const firstItem = matchedItems.length === 0 ? 0 : (currentPage - 1) * pageSize + 1;
        const lastItem = Math.min(currentPage * pageSize, matchedItems.length);
        const summary = document.createElement('p');
        summary.className = 'small text-muted mb-0';
        summary.setAttribute('role', 'status');
        summary.textContent = `Menampilkan ${firstItem}-${lastItem} dari ${matchedItems.length} pembayaran`;
        pagination.appendChild(summary);

        const pageCount = Math.ceil(matchedItems.length / pageSize);
        if (pageCount <= 1) {
            return;
        }

        const nav = document.createElement('nav');
        nav.setAttribute('aria-label', 'Navigasi daftar pembayaran');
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
            const haystack = (item.dataset.search || '').toLowerCase();
            const matchesQuery = query === '' || haystack.includes(query);
            const matchesStatus = activeStatus === '' || item.dataset.status === activeStatus;

            return matchesQuery && matchesStatus;
        });
        const pageCount = Math.max(1, Math.ceil(matchedItems.length / pageSize));
        currentPage = Math.min(currentPage, pageCount);
        const firstIndex = (currentPage - 1) * pageSize;
        const pageItems = new Set(matchedItems.slice(firstIndex, firstIndex + pageSize));
        let visible = 0;

        current.forEach((item) => {
            const show = pageItems.has(item);

            item.hidden = !show;
            if (show) {
                visible += 1;
            }
        });

        if (resultCount instanceof HTMLElement) {
            resultCount.textContent = `${matchedItems.length} pembayaran`;
        }

        if (noMatch instanceof HTMLElement) {
            noMatch.classList.toggle('d-none', matchedItems.length > 0);
        }

        renderPagination(matchedItems);

        // Reset buttons: tampilkan bila ada filter aktif.
        const hasActiveFilter = query !== '' || activeStatus !== '' || (sortSelect instanceof HTMLSelectElement && sortSelect.value !== 'newest');
        resetButtons.forEach((button) => {
            if (button instanceof HTMLElement) {
                button.classList.toggle('d-none', !hasActiveFilter);
            }
        });
    };

    const apply = () => {
        reorder();
        filter();
    };

    const reset = () => {
        if (searchInput instanceof HTMLInputElement) {
            searchInput.value = '';
        }
        if (sortSelect instanceof HTMLSelectElement) {
            sortSelect.value = 'newest';
        }
        activeStatus = '';
        currentPage = 1;
        setActiveStatusButton('');
        apply();
    };

    const setActiveStatusButton = (status) => {
        if (!(statusFilters instanceof HTMLElement)) {
            return;
        }

        statusFilters.querySelectorAll('[data-payment-status]').forEach((button) => {
            if (!(button instanceof HTMLElement)) {
                return;
            }

            const selected = (button.dataset.paymentStatus || '') === status;
            button.classList.toggle('active', selected);
            button.setAttribute('aria-pressed', selected ? 'true' : 'false');
        });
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

            const button = target.closest('[data-payment-status]');
            if (!(button instanceof HTMLElement)) {
                return;
            }

            activeStatus = button.dataset.paymentStatus || '';
            currentPage = 1;
            setActiveStatusButton(activeStatus);
            filter();
        });
    }

    resetButtons.forEach((button) => {
        button.addEventListener('click', reset);
    });

    apply();
}

document.querySelectorAll('[data-payment-method-form]').forEach((form) => {
    const methodInputs = form.querySelectorAll('input[name="method"]');
    const transferFields = form.querySelectorAll('[data-payment-method-fields="transfer"]');

    const updateMethodFields = () => {
        const isTransfer = form.querySelector('input[name="method"]:checked')?.value === 'transfer';

        transferFields.forEach((field) => {
            if (!(field instanceof HTMLElement)) {
                return;
            }

            field.hidden = !isTransfer;
            field.querySelectorAll('input').forEach((input) => {
                if (input instanceof HTMLInputElement) {
                    input.required = isTransfer;
                }
            });
        });

        form.querySelectorAll('.payment-method-card').forEach((card) => {
            const input = card.querySelector('input[name="method"]');
            card.classList.toggle('is-selected', input instanceof HTMLInputElement && input.checked);
        });
    };

    methodInputs.forEach((input) => input.addEventListener('change', updateMethodFields));
    updateMethodFields();
});
