document.querySelectorAll('[data-sidebar-flyout]').forEach((toggle) => {
  const sidebar = document.getElementById('sidebar');
  const panel = document.getElementById(toggle.getAttribute('aria-controls'));
  const navigation = toggle.closest('.sidebar-nav');
  const firstLink = panel.querySelector('a');

  function placePanel() {
    const sidebarBounds = sidebar.getBoundingClientRect();
    const triggerBounds = toggle.getBoundingClientRect();
    const maximum = sidebarBounds.height - panel.offsetHeight - 10;
    const narrow = window.matchMedia('(max-width: 460px)').matches;
    const anchor = narrow ? triggerBounds.bottom + 4 : triggerBounds.top;
    const top = Math.max(10, Math.min(anchor - sidebarBounds.top, maximum));
    panel.style.top = `${top}px`;
  }

  function setOpen(open, moveFocus = false) {
    toggle.setAttribute('aria-expanded', String(open));
    panel.hidden = !open;
    if (open) {
      placePanel();
      if (moveFocus) firstLink.focus();
    } else if (moveFocus) {
      toggle.focus();
    }
  }

  toggle.addEventListener('click', (event) => setOpen(panel.hidden, event.detail === 0));
  toggle.addEventListener('keydown', (event) => {
    if (event.key === 'ArrowDown' || (event.key === 'Tab' && !event.shiftKey && !panel.hidden)) {
      event.preventDefault();
      setOpen(true, true);
    }
  });
  firstLink.addEventListener('keydown', (event) => {
    if (event.key === 'Tab' && event.shiftKey) {
      event.preventDefault();
      toggle.focus();
    }
  });
  document.addEventListener('pointerdown', (event) => {
    if (!panel.hidden && !panel.contains(event.target) && !toggle.contains(event.target)) setOpen(false);
  });
  document.addEventListener('focusin', (event) => {
    if (!panel.hidden && !panel.contains(event.target) && !toggle.contains(event.target)) setOpen(false);
  });
  document.addEventListener('keydown', (event) => {
    if (event.key === 'Escape' && !panel.hidden) {
      event.preventDefault();
      setOpen(false, true);
    }
  });
  navigation.addEventListener('scroll', () => {
    if (!panel.hidden) placePanel();
  });
  window.addEventListener('resize', () => {
    if (!panel.hidden) placePanel();
  });
});
