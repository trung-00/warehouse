(() => {
    const form = document.getElementById('inventory-plan-filters');
    const results = document.getElementById('inventory-plan-results');
    const empty = document.getElementById('inventory-plan-no-matches');
    const count = document.getElementById('inventory-plan-count');
    const rows = Array.from(results.querySelectorAll('[data-plan-scope]'), row => ({
        row,
        scope: row.dataset.planScope,
        search: [row.cells[0], row.cells[1]].map(cell => cell.textContent.trim()).join(' ').toLocaleLowerCase('vi'),
        links: row.querySelectorAll('a'),
    }));

    function setFilters(url, query, scope) {
        for (const [key, value] of [['q', query], ['scope', scope]]) {
            if (value) url.searchParams.set(key, value);
            else url.searchParams.delete(key);
        }
        return url;
    }

    function filterPlans() {
        const query = form.elements.q.value.trim();
        const scope = form.elements.scope.value;
        const term = query.toLocaleLowerCase('vi');
        let visibleCount = 0;
        for (const plan of rows) {
            const visible = (!scope || scope === plan.scope) && plan.search.includes(term);
            plan.row.hidden = !visible;
            if (!visible) continue;
            visibleCount++;
            for (const link of plan.links) link.href = setFilters(new URL(link.href), query, scope).href;
        }
        count.textContent = visibleCount;
        results.hidden = visibleCount === 0;
        empty.hidden = visibleCount !== 0;
        history.replaceState(history.state, '', setFilters(new URL(location.href), query, scope));
    }

    form.elements.q.addEventListener('input', event => {
        if (!event.isComposing) filterPlans();
    });
    form.elements.q.addEventListener('compositionend', filterPlans);
    form.elements.scope.addEventListener('change', filterPlans);
    form.addEventListener('submit', event => {
        event.preventDefault();
        filterPlans();
    });
})();
