(() => {
    const form = document.getElementById('inventory-create-form');
    const dialog = document.getElementById('inventory-confirm');
    const validation = document.getElementById('inventory-validation');
    const format = new Intl.NumberFormat('vi-VN');
    const rows = Array.from(form.querySelectorAll('[data-inventory-item]'), row => ({
        input: row.querySelector('[data-inventory-quantity]'),
        cell: row.querySelector('[data-inventory-difference]'),
        stock: Number(row.dataset.systemStock),
    }));
    const summary = Object.fromEntries(Array.from(
        form.querySelectorAll('[data-inventory-summary]'), element => [element.dataset.inventorySummary, element],
    ));
    let confirmed = false;

    function refresh() {
        let filled = 0;
        let matched = 0;
        let changed = 0;
        for (const { input, cell, stock } of rows) {
            const raw = input.value.trim();
            const numeric = /^[0-9]+$/.test(raw) && Number(raw) <= Number(input.max);
            const invalid = input.validity.badInput || (raw !== '' && !numeric);
            input.setCustomValidity(invalid ? 'Hãy nhập số nguyên không âm trong giới hạn cho phép.' : '');
            if (invalid) input.setAttribute('aria-invalid', 'true');
            else input.removeAttribute('aria-invalid');
            const delta = numeric ? Number(raw) - stock : null;
            cell.textContent = delta === null ? '—' : (delta > 0 ? '+' : '') + format.format(delta);
            cell.classList.toggle('text-green-700', delta > 0);
            cell.classList.toggle('text-red-700', delta < 0);
            cell.classList.toggle('text-slate-500', delta === null || delta === 0);
            if (delta !== null) {
                filled++;
                if (delta === 0) matched++;
                else changed++;
            }
        }
        summary.filled.textContent = filled + '/' + rows.length;
        summary.matched.textContent = matched;
        summary.changed.textContent = changed;
        return { matched, changed };
    }

    form.addEventListener('input', event => {
        if (!event.target.matches('[data-inventory-quantity]')) return;
        validation.hidden = true;
        refresh();
    });
    form.addEventListener('invalid', event => {
        event.target.setAttribute('aria-invalid', 'true');
        validation.textContent = 'Vui lòng kiểm tra số lượng thực tế của các lô được đánh dấu.';
        validation.hidden = false;
    }, true);
    form.addEventListener('submit', event => {
        if (confirmed || typeof dialog.showModal !== 'function') return;
        event.preventDefault();
        const { matched, changed } = refresh();
        if (!form.reportValidity()) return;
        document.getElementById('inventory-confirm-matched').textContent = matched;
        document.getElementById('inventory-confirm-changed').textContent = changed;
        dialog.showModal();
    });

    document.getElementById('inventory-confirm-back').addEventListener('click', () => dialog.close());
    document.getElementById('inventory-confirm-save').addEventListener('click', () => {
        confirmed = true;
        dialog.close();
        form.requestSubmit();
    });

    document.querySelectorAll('[data-inventory-leave]').forEach(link => {
        link.addEventListener('click', event => {
            const hasInput = rows.some(({ input }) => input.value !== '') || form.elements.ghi_chu.value.trim() !== '';
            if (hasInput && !window.confirm('Hủy dữ liệu kiểm kê chưa lưu?')) event.preventDefault();
        });
    });
})();
