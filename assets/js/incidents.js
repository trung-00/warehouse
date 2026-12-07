const reportForm = document.querySelector('[data-incident-report]');
if (reportForm) {
  const { batch_code: batches, affected_quantity: quantity, description, unit } = reportForm.elements;
  const summary = reportForm.querySelector('[data-incident-lot-summary]');

  // Hiện hạn dùng và tồn của lô đã chọn. PHP kiểm tra lại các giá trị khi lưu.
  function updateLot() {
    const lot = batches.selectedOptions[0].dataset;
    const normalizeUnit = (value) => value.trim().toLowerCase().replace(/^(lít|lit)$/u, 'l');
    const sameUnit = unit.value && lot.unit && normalizeUnit(unit.value) === normalizeUnit(lot.unit);
    if (sameUnit) quantity.max = lot.stock;
    else quantity.removeAttribute('max');
    if (lot.stock) {
      summary.textContent = 'Hạn sử dụng ' + lot.expiry + ' · Tồn lô ' + Number(lot.stock).toLocaleString('vi-VN') + ' ' + lot.unit;
      if (unit.value && !sameUnit) summary.textContent += ' · Đơn vị báo cáo khác đơn vị tồn kho.';
    } else {
      summary.textContent = '';
    }
  }

  batches.addEventListener('change', updateLot);
  unit.addEventListener('change', updateLot);
  updateLot();
  reportForm.querySelector('[data-incident-cancel]').addEventListener('click', (event) => {
    const hasInput = batches.value || quantity.value || unit.value || description.value.trim() || reportForm.elements.incident_name.value;
    if (hasInput && !window.confirm('Hủy thông tin đang nhập?')) event.preventDefault();
  });
}

const reviewForm = document.querySelector('[data-incident-review]');
if (reviewForm) {
  reviewForm.addEventListener('submit', (event) => {
    if (event.submitter?.value === 'confirm_completed'
        && !window.confirm('Xác nhận hoàn thành? Tồn kho sẽ cập nhật theo hướng xử lý đã duyệt.')) {
      event.preventDefault();
    }
  });
}
