const dispatchForm = document.querySelector('[data-dispatch-warehouse]');
if (dispatchForm) {
  function updateDispatchSelection() {
    const selected = dispatchForm.querySelector('input[name="warehouse"]:checked');
    if (selected) dispatchForm.querySelector('[data-dispatch-selection]').textContent = 'Đã chọn ' + selected.dataset.warehouseName;
    dispatchForm.querySelector('button[type="submit"]').disabled = !selected;
  }
  dispatchForm.addEventListener('change', updateDispatchSelection);
  updateDispatchSelection();
}

const rejectionDialog = document.getElementById('warehouse-rejection');
if (rejectionDialog) {
  const { reason, other_reason: other } = rejectionDialog.querySelector('form').elements;
  function updateOtherReason() {
    const show = reason.value === 'Lý do khác';
    rejectionDialog.querySelector('[data-dispatch-other]').hidden = !show;
    other.required = show;
  }
  reason.addEventListener('change', updateOtherReason);
  updateOtherReason();
  if (typeof rejectionDialog.showModal === 'function') {
    rejectionDialog.removeAttribute('open');
    rejectionDialog.showModal();
    rejectionDialog.addEventListener('cancel', (event) => {
      event.preventDefault();
      window.location.assign(rejectionDialog.querySelector('[data-dispatch-close]').href);
    });
  }
}
