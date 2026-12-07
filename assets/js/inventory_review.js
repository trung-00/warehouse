const rejectDialog = document.getElementById('inventory-reject-dialog');
const rejectForm = rejectDialog.querySelector('form');
const reason = rejectForm.elements.reason;
const other = rejectForm.elements.other;
const otherField = document.getElementById('inventory-other-reason');
const opinion = document.getElementById('inventory-opinion');

function updateOtherReason() {
    const needsDetails = reason.value === 'Lý do khác';
    otherField.hidden = !needsDetails;
    other.disabled = !needsDetails;
    other.required = needsDetails;
}

document.getElementById('inventory-open-reject').addEventListener('click', () => {
    updateOtherReason();
    rejectDialog.showModal();
});
rejectDialog.querySelectorAll('[data-close-reject]').forEach(button => {
    button.addEventListener('click', () => rejectDialog.close());
});
reason.addEventListener('change', updateOtherReason);
rejectForm.addEventListener('submit', () => {
    rejectForm.elements.opinion.value = opinion.value;
});

if (rejectDialog.hasAttribute('data-reopen')) {
    updateOtherReason();
    rejectDialog.showModal();
}
