const trackedRequestDialog = document.getElementById('production-tracking-detail');
if (trackedRequestDialog && typeof trackedRequestDialog.showModal === 'function') {
  trackedRequestDialog.removeAttribute('open');
  trackedRequestDialog.showModal();
  const close = () => {
    const opener = document.querySelector('[data-tracking-open="' + CSS.escape(trackedRequestDialog.dataset.request) + '"]');
    trackedRequestDialog.close();
    history.replaceState(history.state, '', trackedRequestDialog.dataset.backUrl);
    (opener ?? document.querySelector('.production-tracking-filters select'))?.focus();
  };
  trackedRequestDialog.querySelectorAll('[data-tracking-close]').forEach((link) => {
    link.addEventListener('click', (event) => {
      event.preventDefault();
      close();
    });
  });
  trackedRequestDialog.addEventListener('cancel', (event) => {
    event.preventDefault();
    close();
  });
  trackedRequestDialog.addEventListener('click', (event) => {
    if (event.target !== trackedRequestDialog) return;
    const bounds = trackedRequestDialog.getBoundingClientRect();
    if (event.clientX < bounds.left || event.clientX > bounds.right
      || event.clientY < bounds.top || event.clientY > bounds.bottom) close();
  });
}
