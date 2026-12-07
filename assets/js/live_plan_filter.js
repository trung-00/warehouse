document.querySelectorAll('[data-live-plan-filter]').forEach(form => {
    const results = document.getElementById(form.dataset.resultId);
    const message = document.getElementById(form.dataset.messageId);
    const search = form.elements.q;
    let pendingRequest;
    let debounce;

    function applyFilters(delay = 0) {
        clearTimeout(debounce);
        pendingRequest?.abort();
        debounce = setTimeout(updateResults, delay);
    }

    async function updateResults() {
        const request = new AbortController();
        pendingRequest = request;
        const url = new URL(form.action);
        for (const [key, value] of new FormData(form)) {
            if (typeof value === 'string' && value.trim()) url.searchParams.set(key, value.trim());
        }
        results.setAttribute('aria-busy', 'true');
        message.hidden = true;
        try {
            const response = await fetch(url, { signal: request.signal });
            if (!response.ok) throw new Error('Could not load filtered plans');
            const result = new DOMParser().parseFromString(await response.text(), 'text/html').getElementById(results.id);
            if (request.signal.aborted) return;
            if (!result) {
                window.location.assign(url.href);
                return;
            }
            results.replaceChildren(...result.childNodes);
            history.replaceState(history.state, '', url.href);
        } catch (error) {
            if (request.signal.aborted) return;
            message.textContent = 'Không thể tải danh sách. Nhấn Enter để thử lại.';
            message.hidden = false;
        } finally {
            if (pendingRequest === request) results.removeAttribute('aria-busy');
        }
    }

    form.addEventListener('submit', event => {
        event.preventDefault();
        applyFilters();
    });
    form.addEventListener('change', event => {
        if (event.target.matches('select, input[type="date"], input[type="checkbox"]')) applyFilters();
    });
    search.addEventListener('input', event => {
        if (!event.isComposing) applyFilters(200);
    });
    search.addEventListener('compositionend', () => applyFilters(200));
});
