(() => {
    const form = document.getElementById('inventory-planning-form');
    const all = document.getElementById('inventory-planning-all');
    const warehouseChoices = Array.from(form.querySelectorAll('[data-warehouse-choice]'));
    const groups = Array.from(form.querySelectorAll('[data-warehouse-group]'));
    const scope = document.getElementById('inventory-planning-scope');
    const results = document.getElementById('inventory-planning-results');
    const mode = document.getElementById('inventory-planning-mode');
    const goods = document.getElementById('inventory-planning-goods');
    const goodsEmpty = document.getElementById('inventory-planning-goods-empty');
    const goodsGroups = Array.from(goods.querySelectorAll('[data-goods-warehouse]'));

    function syncCheckbox(control, choices) {
        const checkedCount = choices.filter(choice => choice.checked).length;
        control.checked = checkedCount > 0 && checkedCount === choices.length;
        control.indeterminate = checkedCount > 0 && checkedCount < choices.length;
        return checkedCount;
    }

    function updateScope() {
        const count = syncCheckbox(all, warehouseChoices);
        groups.forEach(group => syncCheckbox(
            group.querySelector('[data-warehouse-group-toggle]'),
            Array.from(group.querySelectorAll('[data-warehouse-choice]')),
        ));
        scope.textContent = 'Đã chọn ' + count + ' / ' + warehouseChoices.length + ' kho';
        const chosen = new Set(warehouseChoices.filter(choice => choice.checked).map(choice => choice.value));
        goods.hidden = mode.value !== 'dotxuat';
        goodsEmpty.hidden = count > 0;
        goodsGroups.forEach(group => {
            const show = !goods.hidden && chosen.has(group.dataset.goodsWarehouse);
            group.hidden = group.disabled = !show;
            if (!show) {
                group.querySelectorAll('input').forEach(choice => { choice.checked = false; });
            }
        });
    }

    function invalidateResults() {
        if (!results) return;
        results.hidden = true;
        results.querySelectorAll('input, select, button').forEach(control => { control.disabled = true; });
    }

    all.addEventListener('change', () => {
        warehouseChoices.forEach(choice => { choice.checked = all.checked; });
        updateScope();
        invalidateResults();
    });
    groups.forEach(group => {
        const toggle = group.querySelector('[data-warehouse-group-toggle]');
        toggle.addEventListener('change', () => {
            group.querySelectorAll('[data-warehouse-choice]').forEach(choice => { choice.checked = toggle.checked; });
            updateScope();
            invalidateResults();
        });
    });
    warehouseChoices.forEach(choice => choice.addEventListener('change', () => {
        updateScope();
        invalidateResults();
    }));
    mode.addEventListener('change', () => {
        updateScope();
        invalidateResults();
    });
    goods.addEventListener('change', invalidateResults);
    const date = document.getElementById('inventory-planning-date');
    const calendar = document.getElementById('inventory-planning-calendar');
    date.addEventListener('input', invalidateResults);
    if (typeof date.showPicker === 'function') {
        calendar.hidden = false;
        calendar.addEventListener('click', () => date.showPicker());
    }
    updateScope();

    const success = document.getElementById('inventory-planning-success');
    if (success && typeof success.showModal === 'function') {
        success.removeAttribute('open');
        success.showModal();
        success.addEventListener('cancel', event => {
            event.preventDefault();
            window.location.assign(document.getElementById('inventory-planning-close').href);
        });
    }
})();
