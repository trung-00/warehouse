const warningForm = document.querySelector('[data-warning-selection]');
if (warningForm) {
  const selectAllWarnings = warningForm.querySelector('[data-warning-all]');
  const warningRows = [...warningForm.querySelectorAll('input[name="evidence[]"]')];
  const warningActions = warningForm.querySelectorAll('[data-warning-action]');
  const warningCount = warningForm.querySelector('[data-warning-count]');

  function updateWarningSelection() {
    const count = warningRows.filter((row) => row.checked).length;
    selectAllWarnings.checked = count === warningRows.length;
    selectAllWarnings.indeterminate = count > 0 && count < warningRows.length;
    warningActions.forEach((button) => { button.disabled = count === 0; });
    warningCount.textContent = `Đã chọn ${count} / ${warningRows.length} dòng`;
  }

  warningForm.addEventListener('change', (event) => {
    if (event.target === selectAllWarnings) {
      warningRows.forEach((row) => { row.checked = selectAllWarnings.checked; });
    }
    updateWarningSelection();
  });
  window.addEventListener('pageshow', updateWarningSelection);
  updateWarningSelection();
}
