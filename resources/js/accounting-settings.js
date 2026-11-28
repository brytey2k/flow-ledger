import TomSelect from 'tom-select';

/**
 * Turns each Business account picker on the Accounting Integration page into a search box that asks Business,
 * through flow-ledger, for the accounts open to this integration. Changing the Business address clears every
 * pick, because account ids belong to one Business organisation.
 */
export function initializeAccountingSettings() {
    const form = document.querySelector('[data-accounting-settings]');
    if (!form) {
        return;
    }

    const status = form.querySelector('[data-account-search-status]');
    const baseUrl = form.querySelector('#base_url');
    const controls = [];
    let generation = 0;

    form.querySelectorAll('[data-business-account]').forEach((element) => {
        const control = new TomSelect(element, {
            valueField: 'id',
            labelField: 'text',
            searchField: [],
            create: false,
            maxItems: 1,
            plugins: ['clear_button'],
            placeholder: form.dataset.searchPlaceholder,
            loadThrottle: 300,
            shouldLoad: (query) => query.trim().length >= 2,
            load(query, callback) {
                const requestedGeneration = generation;
                const url = new URL(form.dataset.accountSearchUrl, window.location.origin);
                url.searchParams.set('base_url', baseUrl.value);
                url.searchParams.set('search', query.trim());

                fetch(url, { headers: { Accept: 'application/json' }, credentials: 'same-origin' })
                    .then(async (response) => {
                        if (!response.ok) {
                            throw new Error('Account search unavailable');
                        }
                        const result = await response.json();
                        if (!Array.isArray(result.data)) {
                            throw new Error('Unexpected account list');
                        }
                        if (requestedGeneration !== generation) {
                            callback();
                            return;
                        }
                        status.textContent = '';
                        callback(result.data.map((account) => ({ id: account.id, text: `${account.code} — ${account.name}` })));
                    })
                    .catch(() => {
                        if (requestedGeneration === generation) {
                            status.textContent = form.dataset.lookupError;
                            delete this.loadedSearches[query];
                        }
                        callback();
                    });
            },
        });
        controls.push(control);
    });

    baseUrl.addEventListener('change', () => {
        generation += 1;
        controls.forEach((control) => {
            control.clear();
            control.clearOptions();
            control.loadedSearches = {};
        });
        status.textContent = form.dataset.destinationChanged;
    });
}
