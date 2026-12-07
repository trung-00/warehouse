(() => {
  const field = (name) => document.getElementById(`inbound-${name}`);
  const form = field('form');
  const data = JSON.parse(field('data').textContent);
  const products = new Map(data.products.map((product) => [product.id, product]));
  const lots = new Map(data.lots.map((lot) => [Number(lot.id), lot]));
  const quantity = field('quantity');
  const lotChoice = field('lot-choice');
  const showNumber = new Intl.NumberFormat('vi-VN');
  const showDate = (value) => value.split('-').reverse().join('/');
  const normalize = (value) => value.toLowerCase().normalize('NFD').replace(/\p{M}/gu, '').replaceAll('đ', 'd');
  let product = null;
  let lot = null;
  let saving = false;
  const rows = data.rows.filter((row) => row && products.has(row.product) && Number.isSafeInteger(row.quantity)
    && (lots.has(row.lot) || (row.lot === null && typeof row.manufactured === 'string' && typeof row.expiry === 'string')));

  function error(message) {
    field('row-error').hidden = !message;
    field('row-error').textContent = message;
  }

  function refreshActions() {
    field('add-row').disabled = !lot;
    field('submit').disabled = saving || (rows.length === 0 && !(lot && quantity.value));
  }

  function refreshLots() {
    lotChoice.replaceChildren();
    const eligible = [...lots.values()].filter((item) =>
      item.product === product?.id && !rows.some((row) => row.lot === Number(item.id)));
    const label = !product ? 'Chọn thành phẩm trước' : (eligible.length ? 'Chọn lô hàng' : 'Không có lô sẵn có phù hợp');
    lotChoice.add(new Option(label, ''));
    eligible.forEach((item) => lotChoice.add(new Option(
      `${item.code} – còn ${showNumber.format(item.available)} ${product.unit}`, item.id)));
    lotChoice.disabled = !eligible.length;
    field('new-lot').disabled = !product;
  }

  function selectLot(next) {
    lot = next;
    field('lot-code').textContent = lot ? (lot.code || 'Tự động cấp khi lưu') : '—';
    field('manufactured').value = lot?.manufactured ?? '';
    field('expiry').value = lot?.expiry ?? '';
    field('available').textContent = lot?.available != null
      ? `Có thể yêu cầu tối đa ${showNumber.format(lot.available)} ${product.unit}.` : '';
    quantity.disabled = !lot;
    quantity.max = lot?.available ?? data.quantityLimit;
    quantity.value = '';
    error('');
    refreshActions();
  }

  function selectProduct(next) {
    product = next;
    field('product-code').textContent = next?.id ?? '—';
    field('product-name').value = next?.name ?? '';
    field('product-unit').value = next?.unit ?? '';
    field('product-type').value = next ? 'Thành phẩm' : '';
    refreshLots();
    selectLot(null);
    for (const button of field('products').children) {
      if (button.dataset.product) {
        button.setAttribute('aria-pressed', String(button.dataset.product === product?.id));
      }
    }
  }

  function renderProducts() {
    const terms = normalize(field('search').value.trim()).split(/\s+/);
    const matches = [...products.values()].filter((item) => terms.every((term) => normalize(`${item.id} ${item.name}`).includes(term)));
    const container = field('products');
    container.replaceChildren();
    field('product-count').textContent = `${matches.length} / ${products.size} thành phẩm`;
    for (const item of matches) {
      const button = document.createElement('button');
      const code = document.createElement('strong');
      const name = document.createElement('span');
      button.type = 'button';
      button.dataset.product = item.id;
      button.setAttribute('aria-pressed', String(item.id === product?.id));
      code.textContent = item.id;
      name.textContent = item.name;
      button.append(code, name);
      container.append(button);
    }
    if (!matches.length) {
      const empty = document.createElement('p');
      empty.className = 'inbound-empty';
      empty.textContent = 'Không tìm thấy thành phẩm phù hợp.';
      container.append(empty);
    }
  }

  function renderRows() {
    const container = field('rows');
    container.replaceChildren();
    rows.forEach((row, index) => {
      const item = products.get(row.product);
      const rowLot = lots.get(row.lot) ?? row;
      const tr = container.insertRow();
      const values = [index + 1, item.id, item.name, 'Thành phẩm', rowLot.code ?? 'Lô mới',
        showDate(rowLot.manufactured), showDate(rowLot.expiry), item.unit, showNumber.format(row.quantity)];
      for (const value of values) tr.insertCell().textContent = value;
      const remove = document.createElement('button');
      remove.type = 'button';
      remove.className = 'btn-secondary btn-sm';
      remove.textContent = 'Xóa';
      remove.setAttribute('aria-label', `Xóa dòng ${index + 1}`);
      remove.addEventListener('click', () => {
        rows.splice(index, 1);
        renderRows();
        if (!lot) refreshLots();
      });
      tr.insertCell().append(remove);
    });
    if (!rows.length) {
      const empty = container.insertRow().insertCell();
      empty.colSpan = 10;
      empty.className = 'inbound-empty';
      empty.textContent = 'Chưa có thành phẩm trong yêu cầu.';
    }
    field('row-count').textContent = rows.length;
    field('quantity-total').textContent = showNumber.format(rows.reduce((total, row) => total + row.quantity, 0));
    field('lines').value = JSON.stringify(rows);
    refreshActions();
  }

  function addRow() {
    if (!lot || rows.length >= data.rowLimit || !quantity.value || !quantity.checkValidity()) {
      error(rows.length >= data.rowLimit ? `Một yêu cầu được thêm tối đa ${data.rowLimit} dòng.`
        : 'Vui lòng chọn lô và nhập số lượng nguyên dương trong giới hạn còn lại.');
      if (lot) quantity.reportValidity();
      return false;
    }
    rows.push({ product: product.id, lot: lot.id == null ? null : Number(lot.id),
      manufactured: lot.manufactured, expiry: lot.expiry, quantity: Number(quantity.value) });
    selectProduct(null);
    renderRows();
    return true;
  }

  field('search').addEventListener('input', renderProducts);
  field('clear-search').addEventListener('click', () => {
    field('search').value = '';
    selectProduct(null);
    renderProducts();
    field('search').focus();
  });
  field('products').addEventListener('click', (event) => {
    const button = event.target.closest('[data-product]');
    if (button) selectProduct(products.get(button.dataset.product));
  });
  lotChoice.addEventListener('change', () => selectLot(lots.get(Number(lotChoice.value)) ?? null));
  quantity.addEventListener('input', refreshActions);
  field('add-row').addEventListener('click', () => {
    if (addRow()) field('search').focus();
  });

  const lotDialog = field('lot-dialog');
  field('new-lot').addEventListener('click', () => {
    field('lot-form').reset();
    field('lot-product').value = `${product.id} – ${product.name}`;
    field('lot-error').hidden = true;
    lotDialog.showModal();
    field('new-manufactured').focus();
  });
  field('lot-cancel').addEventListener('click', () => lotDialog.close());
  field('lot-form').addEventListener('submit', (event) => {
    event.preventDefault();
    const manufactured = field('new-manufactured').value;
    const expiry = field('new-expiry').value;
    if (!manufactured || manufactured > data.today || expiry < data.today || expiry <= manufactured) {
      field('lot-error').textContent = 'Hạn sử dụng phải sau ngày sản xuất và lô phải còn hạn.';
      field('lot-error').hidden = false;
      return;
    }
    lotChoice.value = '';
    selectLot({ manufactured, expiry });
    lotDialog.close();
    quantity.focus();
  });

  form.addEventListener('submit', (event) => {
    if (saving || (lot && quantity.value && !addRow()) || !rows.length) {
      event.preventDefault();
      if (!rows.length) error('Vui lòng thêm ít nhất một thành phẩm vào yêu cầu.');
      return;
    }
    saving = true;
    refreshActions();
  });
  window.addEventListener('pageshow', () => {
    saving = false;
    refreshActions();
  });
  document.querySelectorAll('[data-inbound-back]').forEach((link) => {
    link.addEventListener('click', (event) => {
      if (!rows.length && !product && !form.elements.warehouse.value) return;
      event.preventDefault();
      field('discard').href = link.href;
      field('cancel-dialog').showModal();
    });
  });

  renderProducts();
  renderRows();
})();
