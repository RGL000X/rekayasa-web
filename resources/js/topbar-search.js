import { Modal } from 'bootstrap';

function filterSearchResults(input, results, emptyState) {
    const query = input.value.trim().toLocaleLowerCase('id');
    let visibleCount = 0;

    results.forEach((result) => {
        const matches = result.dataset.searchText?.toLocaleLowerCase('id').includes(query) ?? false;
        result.hidden = !matches;

        if (matches) {
            visibleCount += 1;
        }
    });

    emptyState.hidden = visibleCount > 0;
}

document.addEventListener('DOMContentLoaded', () => {
    const modalElement = document.getElementById('globalSearchModal');
    const input = document.getElementById('globalSearchInput');
    const emptyState = document.querySelector('[data-global-search-empty]');
    const results = Array.from(document.querySelectorAll('[data-global-search-result]'));

    if (!(modalElement instanceof HTMLElement)
        || !(input instanceof HTMLInputElement)
        || !(emptyState instanceof HTMLElement)
        || results.length === 0) {
        return;
    }

    input.addEventListener('input', () => filterSearchResults(input, results, emptyState));

    modalElement.addEventListener('shown.bs.modal', () => input.focus());
    modalElement.addEventListener('hidden.bs.modal', () => {
        input.value = '';
        filterSearchResults(input, results, emptyState);
    });

    document.addEventListener('keydown', (event) => {
        if ((event.ctrlKey || event.metaKey) && event.key.toLowerCase() === 'k') {
            event.preventDefault();
            Modal.getOrCreateInstance(modalElement).show();
        }
    });
});
