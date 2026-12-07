const productionImport = document.querySelector('[data-production-import]');
const productionColumns = [
  ['name', 'Tên hàng hóa', 'ten hang hoa'],
  ['qty', 'Số lượng', 'so luong'],
  ['cap', 'Dung tích', 'dung tich'],
  ['unit', 'Đơn vị tính', 'don vi tinh'],
];

function normalizeProductionHeader(value) {
  return String(value ?? '').trim().toLowerCase().normalize('NFD')
    .replace(/\p{M}/gu, '').replace(/đ/g, 'd').replace(/\s+/g, ' ');
}

// Đọc hàng tiêu đề và các dòng thành phẩm. PHP sẽ kiểm tra lại dữ liệu trước khi lưu.
function readProductionRows(xlsx, buffer) {
  const workbook = xlsx.read(buffer, { type: 'array', sheetRows: 502 });
  const sheet = workbook.Sheets[workbook.SheetNames[0]];
  if (!sheet?.['!ref']) throw new Error('File Excel không có dữ liệu.');
  const range = xlsx.utils.decode_range(sheet['!fullref'] || sheet['!ref']);
  if (range.e.r - range.s.r > 500) throw new Error('File Excel chỉ được có tối đa 500 dòng hàng hóa.');
  const [header, ...rows] = xlsx.utils.sheet_to_json(sheet, { header: 1, defval: '', raw: true, blankrows: false });
  const normalized = (header || []).map(normalizeProductionHeader);
  const indexes = productionColumns.map(([, , key]) => normalized.indexOf(key));
  const missing = productionColumns.filter((_, index) => indexes[index] < 0);
  if (missing.length) throw new Error('File Excel thiếu cột ' + missing.map(([, label]) => label).join(', ') + '.');
  const items = rows
    .map(row => Object.fromEntries(productionColumns.map(([field], index) => [field, row[indexes[index]] ?? ''])))
    .filter(row => Object.values(row).some(value => String(value).trim() !== ''));
  if (!items.length) throw new Error('File Excel không có dòng hàng hóa.');
  return items;
}

if (productionImport) {
  const fileInput = productionImport.querySelector('[data-production-file]');
  const picker = document.querySelector('[data-production-picker]');
  const alert = productionImport.querySelector('[data-production-import-error]');
  const legacyPanel = productionImport.querySelector('[data-production-legacy]');
  const legacyChoice = productionImport.querySelector('[data-production-legacy-choice]');

  function uploadItems(fileName, items) {
    productionImport.elements.file_name.value = fileName;
    productionImport.elements.plan_items.value = JSON.stringify(items);
    HTMLFormElement.prototype.submit.call(productionImport);
  }

  function showProductionError(message) {
    alert.textContent = message;
    alert.classList.remove('hidden');
  }

  picker.addEventListener('click', () => fileInput.click());
  fileInput.addEventListener('change', () => {
    if (fileInput.files.length) productionImport.requestSubmit();
  });
  productionImport.addEventListener('submit', async (event) => {
    event.preventDefault();
    const file = fileInput.files[0];
    if (!file || !/\.(xlsx|xls)$/i.test(file.name) || file.size === 0 || file.size > 5 * 1024 * 1024) {
      showProductionError('Vui lòng chọn file .xlsx hoặc .xls có dung lượng tối đa 5 MB.');
      fileInput.value = '';
      return;
    }
    if (!window.XLSX) {
      showProductionError('Không tải được trình đọc Excel. Vui lòng tải lại trang và thử lại.');
      fileInput.value = '';
      return;
    }
    alert.classList.add('hidden');
    picker.disabled = true;
    try {
      const items = readProductionRows(window.XLSX, await file.arrayBuffer());
      uploadItems(file.name, items);
    } catch (error) {
      showProductionError(error.message || 'Không đọc được file Excel.');
      fileInput.value = '';
      picker.disabled = false;
    }
  });

  document.querySelector('[data-production-template]').addEventListener('click', () => {
    if (!window.XLSX) {
      showProductionError('Không tải được trình đọc Excel. Vui lòng tải lại trang và thử lại.');
      return;
    }
    const rows = [
      productionColumns.map(([, label]) => label),
      ['Nước lọc', 5000, '500ml', 'Chai'],
      ['Nước lọc', 2000, '1.5L', 'Chai'],
      ['Nước ngọt Cola', 4000, '330ml', 'Chai'],
      ['Nước ngọt Cam', 3000, '500ml', 'Chai'],
      ['Nước ngọt Chanh', 1500, '1.5L', 'Chai'],
    ];
    const workbook = window.XLSX.utils.book_new();
    window.XLSX.utils.book_append_sheet(workbook, window.XLSX.utils.aoa_to_sheet(rows), 'Kế hoạch sản xuất');
    window.XLSX.writeFile(workbook, 'du_lieu_ke_hoach_san_xuat.xlsx');
  });

  // Chỉ đưa kế hoạch cũ lên máy chủ khi người dùng chọn khôi phục từ bộ nhớ trình duyệt.
  let legacyPlans = [];
  try {
    const previous = JSON.parse(localStorage.getItem('kho_state_v3'));
    if (Array.isArray(previous?.plans)) {
      legacyPlans = previous.plans.filter(plan =>
        Array.isArray(plan?.items) && plan.items.length > 0 && /\.(xlsx|xls)$/i.test(plan.fileName || ''));
    }
  } catch {
    // Bộ nhớ trình duyệt có thể bị tắt hoặc không có dữ liệu cũ.
  }
  if (legacyPlans.length) {
    legacyPlans.forEach((plan, index) => legacyChoice.add(new Option(plan.id + ' — ' + plan.fileName, index)));
    legacyPanel.classList.remove('hidden');
    productionImport.querySelector('[data-production-restore]').addEventListener('click', () => {
      const plan = legacyPlans[Number(legacyChoice.value)];
      if (plan) uploadItems(plan.fileName, plan.items);
    });
  }
}

const productionRequest = document.getElementById('production-request');
if (productionRequest && typeof productionRequest.showModal === 'function') {
  const form = productionRequest.querySelector('form');
  const openedFromUrl = productionRequest.open;
  if (openedFromUrl) {
    productionRequest.close();
    productionRequest.showModal();
  }

  // Mở hộp thoại cùng layout của hệ thống. Liên kết vẫn dùng được khi JavaScript bị tắt.
  document.querySelectorAll('[data-production-request]').forEach(link => {
    link.addEventListener('click', (event) => {
      if (event.button !== 0 || event.ctrlKey || event.metaKey || event.shiftKey || event.altKey) return;
      event.preventDefault();
      const { code, name, unit, short } = link.dataset;
      form.querySelector('[data-production-request-error]')?.remove();
      form.elements.material.value = code;
      form.querySelector('#production-request-material-code').textContent = code;
      form.elements.material_name.value = name;
      form.elements.material_short.value = short;
      form.elements.material_unit.value = unit;
      form.elements.quantity.value = '';
      form.elements.needed_on.value = '';
      form.elements.note.value = '';
      productionRequest.showModal();
    });
  });
  form.querySelector('[data-production-request-cancel]').addEventListener('click', (event) => {
    if (openedFromUrl) return;
    event.preventDefault();
    productionRequest.close();
  });
}
