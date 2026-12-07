const accountRole = document.getElementById('account-role');
if (accountRole) {
  const department = document.getElementById('account-department');
  const warehouse = document.getElementById('account-warehouse');

  function syncAccountRole() {
    department.value = accountRole.selectedOptions[0]?.dataset.department ?? '';
    const isStocktaking = accountRole.value === 'stocktaking';
    warehouse.options[0].textContent = isStocktaking ? warehouse.dataset.stocktakingLabel : 'Không gán kho';
    warehouse.disabled = isStocktaking || accountRole.value === 'production';
    warehouse.required = accountRole.value === 'staff';
    if (warehouse.disabled) warehouse.value = '';
  }

  accountRole.addEventListener('change', syncAccountRole);
  syncAccountRole();
}

document.querySelectorAll('[data-password]').forEach((button) => {
  button.addEventListener('click', () => {
    const input = document.getElementById(button.dataset.password);
    const isVisible = input.type === 'password';
    input.type = isVisible ? 'text' : 'password';
    button.textContent = isVisible ? 'Ẩn' : 'Hiện';
    button.setAttribute('aria-pressed', String(isVisible));
  });
});

const accountList = document.getElementById('accounts-list');
if (accountList) {
  function updateAccountSelection() {
    const selected = accountList.querySelector('input[name="id"]:checked');
    accountList.querySelectorAll('[data-account-selection]').forEach((button) => {
      button.disabled = !selected || (button.value === 'deactivate' && selected.dataset.canDeactivate !== '1');
    });
  }

  accountList.addEventListener('change', updateAccountSelection);
  window.addEventListener('pageshow', updateAccountSelection);
  updateAccountSelection();
}

const accountConfirm = document.getElementById('account-confirm');
if (accountConfirm && typeof accountConfirm.showModal === 'function') {
  const cancel = document.getElementById('account-confirm-cancel');
  accountConfirm.removeAttribute('open');
  accountConfirm.showModal();
  cancel.focus();
  accountConfirm.addEventListener('cancel', (event) => {
    event.preventDefault();
    window.location.assign(cancel.href);
  });
}
