(() => {
    const dialog = document.getElementById('defective-detail');
    const close = document.getElementById('defective-detail-close');
    if (!dialog || typeof dialog.showModal !== 'function') return;

    const directDetail = dialog.hasAttribute('data-selected');
    if (directDetail) {
        dialog.removeAttribute('open');
        dialog.showModal();
    }

    document.querySelectorAll('[data-defective-product]').forEach(link => {
        link.addEventListener('click', event => {
            if (event.ctrlKey || event.metaKey || event.shiftKey || event.altKey) return;
            event.preventDefault();
            const product = JSON.parse(link.dataset.defectiveProduct);
            dialog.querySelectorAll('[data-detail-field]').forEach(field => {
                field.textContent = product[field.dataset.detailField];
            });
            dialog.showModal();
        });
    });

    close.addEventListener('click', event => {
        if (directDetail || event.ctrlKey || event.metaKey || event.shiftKey || event.altKey) return;
        event.preventDefault();
        dialog.close();
    });
    dialog.addEventListener('cancel', event => {
        if (!directDetail) return;
        event.preventDefault();
        window.location.assign(close.href);
    });
})();
