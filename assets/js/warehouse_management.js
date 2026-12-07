(() => {
    const modal = document.getElementById('warehouse-modal');
    if (!modal || typeof modal.showModal !== 'function') return;
    modal.removeAttribute('open');
    modal.showModal();

    const close = modal.querySelector('[data-warehouse-close]');
    const form = modal.querySelector('[data-warehouse-editor]');
    const discard = document.getElementById('warehouse-discard');
    modal.addEventListener('cancel', event => {
        event.preventDefault();
        close.click();
    });
    if (!form) return;

    const values = () => JSON.stringify(Array.from(new FormData(form)));
    const initial = values();
    close.addEventListener('click', event => {
        if (!form.hasAttribute('data-warehouse-unsaved') && values() === initial) return;
        event.preventDefault();
        discard.showModal();
    });
    discard.querySelector('[data-warehouse-continue]').addEventListener('click', () => discard.close());

    const name = document.getElementById('warehouse-name');
    if (!name) return;
    const code = document.getElementById('warehouse-derived-code');
    const kind = document.getElementById('warehouse-derived-type');
    const types = JSON.parse(name.dataset.types);

    function updatePreview() {
        const keyword = name.value.trim().normalize('NFC').toLocaleLowerCase('vi').replace(/\s+/gu, ' ').replace(/^kho(?: |$)/u, '');
        // Trong lúc gõ, ưu tiên loại chung nếu nhiều loại cùng khớp.
        const partial = keyword ? types.filter(type => type.keyword.startsWith(keyword)).pop() : null;
        const type = partial ?? types.find(type => keyword.startsWith(type.keyword + ' '));
        const suffix = keyword.match(/ ([0-9]+)$/u)?.[1].replace(/^0+/, '');
        code.value = !type ? '' : suffix === undefined ? type.code
            : suffix && suffix.length <= 20 - type.prefix.length ? type.prefix + suffix.padStart(2, '0') : '';
        kind.value = type?.label ?? '';
    }

    name.addEventListener('input', updatePreview);
    name.addEventListener('change', updatePreview);
    updatePreview();
})();
