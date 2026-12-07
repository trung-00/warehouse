document.querySelectorAll('form[data-auto-filter]').forEach((form) => {
  form.addEventListener('change', (event) => {
    if (event.target.matches('select, input[type="radio"], input[type="checkbox"], input[type="date"]')) {
      form.requestSubmit();
    }
  });
  form.addEventListener('keydown', (event) => {
    if (event.key === 'Enter' && !event.isComposing
        && event.target.matches('input[type="text"], input[type="search"], input[type="number"]')) {
      event.preventDefault();
      form.requestSubmit();
    }
  });
});
