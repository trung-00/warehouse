(() => {
    const form = document.getElementById('lot-inspection-form');
    const count = document.getElementById('inspection-lots-selected');
    const overall = document.getElementById('inspection-overall');
    const validation = document.getElementById('inspection-validation');
    if (!form || !count || !overall || !validation) return;

    const rows = Array.from(form.querySelectorAll('[data-inspection-lot]'), row => ({
        checkbox: row.querySelector('input[type="checkbox"]'),
        result: row.querySelector('select'),
        note: row.querySelector('input[type="text"]')
    }));
    const labels = {
        unknown: 'Chưa xác định',
        pass: 'Đạt',
        fail: 'Không đạt'
    };

    function refresh() {
        const results = [];
        rows.forEach(({ checkbox, result, note }) => {
            result.disabled = note.disabled = !checkbox.checked;
            result.required = checkbox.checked;
            if (checkbox.checked) results.push(result.value);
        });
        let tone = 'unknown';
        if (results.length && results.every(Boolean)) {
            tone = results.includes('khong_dat') ? 'fail' : 'pass';
        }
        count.textContent = results.length;
        overall.dataset.tone = tone;
        overall.textContent = labels[tone];
        validation.hidden = true;
    }

    form.addEventListener('change', refresh);
    form.addEventListener('submit', event => {
        if (rows.some(({ checkbox }) => checkbox.checked)) return;
        event.preventDefault();
        validation.textContent = 'Vui lòng chọn ít nhất một lô hàng.';
        validation.hidden = false;
        rows[0]?.checkbox.focus();
    });
    refresh();
})();
