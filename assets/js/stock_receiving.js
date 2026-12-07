(() => {
  const get = (name) => document.getElementById('receiving-' + name);
  document.querySelectorAll('[data-receiving-modal]').forEach((dialog) => {
    dialog.removeAttribute('open');
    dialog.showModal();
    const close = dialog.querySelector('[data-receiving-close]');
    if (close) dialog.addEventListener('cancel', (event) => {
      event.preventDefault();
      window.location.assign(close.href);
    });
  });
  if (!get('data')) return;

  const { lines, location, draft, today } = JSON.parse(get('data').textContent);
  const rows = lines.map((line) => {
    const saved = draft[line.line];
    return {
      ...line,
      raw: Number.isInteger(saved?.quantity) ? String(saved.quantity) : '',
      warehouse: saved?.warehouse === location.id ? location.id : '',
      shelf: Object.hasOwn(location.shelves, saved?.shelf) ? saved.shelf : '',
      reason: typeof saved?.reason === 'string' ? saved.reason : '',
    };
  });
  const controls = 'block w-full rounded border border-slate-300 bg-white px-2.5 py-2 text-sm';
  const muted = 'block mt-1 text-xs text-slate-500';
  const format = new Intl.NumberFormat('vi-VN', { maximumFractionDigits: 6 });
  const stepTitles = ['Số lượng hàng hóa thực nhận', 'Chọn kho nhập cho hàng hóa', 'Chọn kệ lưu trữ'];
  const help = [
    'Nhập số lượng thực tế nhận được cho từng mặt hàng, sau đó xác nhận.',
    'Chọn kho nhập được phân công cho các dòng có số lượng thực nhận. Sức chứa được kiểm tra khi xác nhận.',
    'Chọn kệ thuộc kho đã chọn. Kiểm tra sức chứa và lưu phiếu nhập kho.',
  ];
  const baseColumns = ['STT', 'Mã hàng', 'Tên hàng hóa', 'Đơn vị tính', 'SL yêu cầu', 'SL thực nhận'];
  const form = get('form');
  let step = 0;

  function element(tag, text = '', classes = '') {
    const node = document.createElement(tag);
    node.textContent = text;
    node.className = classes;
    return node;
  }

  function quantity(row) {
    const value = row.raw.trim();
    return /^\d+$/.test(value) && Number.isSafeInteger(Number(value)) ? Number(value) : null;
  }

  function totals(read) {
    const sums = new Map();
    rows.forEach((row) => sums.set(row.unit, (sums.get(row.unit) ?? 0) + (read(row) ?? 0)));
    return [...sums].map(([unit, value]) => format.format(value) + ' ' + unit).join(' · ');
  }

  function renderSummary() {
    get('summary').replaceChildren(
      element('span', 'Tổng số dòng: ' + rows.length),
      element('span', 'SL yêu cầu: ' + totals((row) => row.remaining)),
      element('span', 'SL thực nhận: ' + totals(quantity)),
    );
  }

  function inputFor(row, name, kind, options = []) {
    const input = element(kind, '', controls);
    input.setAttribute('aria-label', name + ' ' + row.name);
    input.setAttribute('aria-required', 'true');
    if (kind === 'select') {
      input.add(new Option('Chọn', ''));
      options.forEach(([key, label]) => input.add(new Option(label, key)));
    }
    row.field = input;
    return input;
  }

  function locationField(row, isShelf) {
    const cell = element('td');
    if (!quantity(row)) {
      cell.textContent = 'Không nhập';
      return cell;
    }
    const choices = isShelf
      ? Object.values(location.shelves).map((shelf) => [shelf.id, shelf.id + ' · ' + shelf.name])
      : [[location.id, location.name]];
    const select = inputFor(row, isShelf ? 'Kệ lưu trữ' : 'Kho nhập', 'select', choices);
    const key = isShelf ? 'shelf' : 'warehouse';
    select.value = row[key];
    const hint = element('span', '', muted);
    const refresh = () => {
      const available = isShelf ? location.shelves[select.value]?.free : location.free;
      hint.textContent = select.value && available != null ? 'Còn trống: ' + format.format(available) + ' đơn vị sức chứa' : '';
    };
    select.addEventListener('change', () => {
      if (!isShelf && row.warehouse !== select.value) row.shelf = '';
      row[key] = select.value;
      refresh();
      clearFieldError(row);
    });
    refresh();
    cell.append(select, hint);
    return cell;
  }

  function cells(row, index) {
    const tr = element('tr');
    tr.append(...[index + 1, row.item, row.name, row.unit, format.format(row.remaining)].map((text) => element('td', text)));
    if (step === 0) {
      const td = element('td');
      const input = inputFor(row, 'Số lượng thực nhận', 'input');
      input.inputMode = 'numeric';
      input.maxLength = 10;
      input.value = row.raw;
      input.addEventListener('input', () => {
        row.raw = input.value;
        if (!quantity(row)) row.warehouse = row.shelf = '';
        clearFieldError(row);
        renderSummary();
      });
      td.append(input);
      tr.append(td);
      return tr;
    }
    tr.append(element('td', format.format(quantity(row))));
    tr.append(element('td', row.reason || '—', 'max-w-[18rem] whitespace-pre-wrap [overflow-wrap:anywhere]'));
    tr.append(step === 1 ? locationField(row, false) : element('td', quantity(row) ? location.name : '—'));
    if (step === 2) tr.append(locationField(row, true));
    return tr;
  }

  function render() {
    get('error').hidden = true;
    get('step-title').textContent = stepTitles[step];
    get('step-help').textContent = help[step];
    Array.from(get('steps').children).forEach((item, index) => {
      if (index === step) item.setAttribute('aria-current', 'step');
      else item.removeAttribute('aria-current');
      item.classList.toggle('bg-blue-50', index === step);
      item.classList.toggle('text-blue-800', index === step);
      item.classList.toggle('text-green-800', index < step);
      item.firstElementChild.textContent = index < step ? '✓' : index + 1;
    });
    const columns = [...baseColumns];
    if (step >= 1) columns.push('Lý do nhập thiếu', 'Kho nhập');
    if (step === 2) columns.push('Kệ lưu trữ');
    const head = element('tr');
    const requiredColumn = [5, 7, 8][step];
    columns.forEach((column, index) => {
      const th = element('th', column);
      th.scope = 'col';
      if (index === requiredColumn) th.append(element('span', ' *', 'text-red-700'));
      head.append(th);
    });
    get('head').replaceChildren(head);
    rows.forEach((row) => { row.error = row.field = null; });
    get('lines').replaceChildren(...rows.map(cells));
    get('previous').hidden = step === 0;
    get('next').textContent = step === 2 ? 'Lưu phiếu nhập kho' : 'Xác nhận';
    renderSummary();
  }

  function clearFieldError(row) {
    row.error?.remove();
    row.error = null;
    row.field?.removeAttribute('aria-invalid');
    if (!rows.some((item) => item.error)) get('error').hidden = true;
  }

  function fieldError(row, message) {
    row.field.setAttribute('aria-invalid', 'true');
    row.error = element('span', message, 'mt-1 block text-xs text-red-700');
    row.field.after(row.error);
  }

  function showError(message) {
    get('error').textContent = message;
    get('error').hidden = false;
    const invalid = rows.find((row) => row.error);
    if (invalid) invalid.field.focus();
    else get('error').scrollIntoView({ block: 'nearest' });
  }

  function quantityStep() {
    rows.forEach((row) => {
      const value = quantity(row);
      if (value === null) fieldError(row, 'Vui lòng nhập số nguyên không âm.');
      else if (value > row.remaining) fieldError(row, 'Không được nhập vượt số lượng yêu cầu.');
      else if (value > 0 && (!row.expiry || row.expiry < today)) fieldError(row, 'Hàng đã hết hạn hoặc yêu cầu chưa có hạn sử dụng.');
    });
    if (rows.some((row) => row.error)) {
      showError('Vui lòng kiểm tra số lượng thực nhận.');
      return;
    }
    if (!rows.some((row) => quantity(row) > 0)) {
      showError('Phải có ít nhất một mặt hàng có số lượng thực nhận lớn hơn 0.');
      return;
    }
    const shortage = rows.filter((row) => quantity(row) < row.remaining);
    if (shortage.length === 0) {
      rows.forEach((row) => { row.reason = ''; });
      step = 1;
      render();
      return;
    }
    const fields = shortage.map((row) => {
      const input = element('textarea', '', controls);
      input.rows = 2;
      input.required = true;
      input.maxLength = 1000;
      input.name = String(row.line);
      input.value = row.reason;
      input.addEventListener('input', () => input.setCustomValidity(''));
      const label = element('label', '', 'grid gap-1 text-sm');
      label.append(element('span', row.name + ' – Thiếu ' + format.format(row.remaining - quantity(row)) + ' ' + row.unit + ' *'), input);
      return label;
    });
    get('reasons').replaceChildren(...fields);
    get('shortage').showModal();
  }

  get('shortage-form').addEventListener('submit', (event) => {
    event.preventDefault();
    const inputs = Array.from(event.currentTarget.elements).filter((input) => input.tagName === 'TEXTAREA');
    const empty = inputs.find((input) => !input.value.trim());
    if (empty) {
      empty.setCustomValidity('Vui lòng nhập lý do nhập thiếu.');
      empty.reportValidity();
      return;
    }
    const reasons = new Map(inputs.map((input) => [Number(input.name), input.value.trim()]));
    rows.forEach((row) => { row.reason = reasons.get(Number(row.line)) ?? ''; });
    get('shortage').close();
    step = 1;
    render();
  });
  get('close-shortage').addEventListener('click', () => get('shortage').close());

  function validateLocation() {
    const active = rows.filter((row) => quantity(row) > 0);
    const groups = new Map();
    const key = step === 1 ? 'warehouse' : 'shelf';
    active.forEach((row) => {
      const id = row[key];
      if (step === 1 ? id !== location.id : !Object.hasOwn(location.shelves, id)) {
        fieldError(row, step === 1 ? 'Vui lòng chọn kho nhập.' : 'Vui lòng chọn kệ lưu trữ.');
        return;
      }
      if (!groups.has(id)) groups.set(id, []);
      groups.get(id).push(row);
    });
    groups.forEach((items, id) => {
      const available = step === 1 ? location.free : location.shelves[id].free;
      const needed = items.reduce((sum, row) => sum + quantity(row), 0);
      if (needed > available) {
        const place = step === 1 ? 'Kho' : 'Kệ';
        const message = place + ' không đủ sức chứa (còn ' + format.format(available) + ', cần ' + format.format(needed) + ').';
        items.forEach((row) => fieldError(row, message));
      }
    });
    if (!rows.some((row) => row.error)) return true;
    showError(step === 1 ? 'Vui lòng kiểm tra kho nhập và sức chứa.' : 'Vui lòng kiểm tra kệ lưu trữ và sức chứa.');
    return false;
  }

  form.addEventListener('submit', (event) => {
    rows.forEach(clearFieldError);
    if (step === 0) {
      event.preventDefault();
      quantityStep();
    } else if (!validateLocation()) {
      event.preventDefault();
    } else if (step === 1) {
      event.preventDefault();
      step = 2;
      render();
    } else {
      form.elements.draft.value = JSON.stringify(Object.fromEntries(rows.map((row) => [row.line, {
        remaining: row.remaining, quantity: quantity(row), reason: row.reason, warehouse: row.warehouse, shelf: row.shelf,
      }])));
      get('next').disabled = true;
    }
  });
  get('previous').addEventListener('click', () => {
    step--;
    render();
  });
  document.querySelectorAll('[data-receiving-cancel]').forEach((link) => link.addEventListener('click', (event) => {
    event.preventDefault();
    get('cancel').showModal();
  }));
  render();
})();
