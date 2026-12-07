(() => {
    document.querySelectorAll('[data-voucher-calendar]').forEach(button => {
        const input = document.getElementById(button.dataset.voucherCalendar);
        if (typeof input?.showPicker !== 'function') return;
        button.hidden = false;
        button.addEventListener('click', () => input.showPicker());
    });

    const dialog = document.getElementById('warehouse-voucher-detail');
    if (!dialog || typeof dialog.showModal !== 'function') return;
    dialog.removeAttribute('open');
    dialog.showModal();
    dialog.addEventListener('cancel', event => {
        event.preventDefault();
        document.getElementById('warehouse-voucher-close').click();
    });
})();
