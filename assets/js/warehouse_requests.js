(() => {
  const filters = document.getElementById('request-history-filters');
  const results = document.getElementById('request-history-results');
  const feedback = document.getElementById('request-history-filter-error');
  const announcement = document.getElementById('request-history-announcement');
  const search = filters.elements.q;
  const type = filters.elements.loai;
  let timer;
  let pending;

  async function refresh() {
    const url = new URL(filters.action);
    if (search.value.trim()) url.searchParams.set('q', search.value.trim());
    if (type.value) url.searchParams.set('loai', type.value);

    const request = new AbortController();
    pending = request;
    results.setAttribute('aria-busy', 'true');
    feedback.hidden = true;
    try {
      const response = await fetch(url, { signal: request.signal });
      if (!response.ok) throw new Error();
      const markup = await response.text();
      if (request.signal.aborted) return;
      if (response.redirected) {
        window.location.assign(response.url);
        return;
      }
      const documentFragment = new DOMParser().parseFromString(markup, 'text/html');
      const updated = documentFragment.getElementById(results.id);
      if (!updated) throw new Error();
      results.replaceChildren(...updated.children);
      results.dataset.count = updated.dataset.count;
      window.history.replaceState(window.history.state, '', url);
      announcement.textContent = `${updated.dataset.count} yêu cầu phù hợp.`;
    } catch {
      if (!request.signal.aborted) {
        feedback.textContent = 'Không thể cập nhật danh sách. Vui lòng thử đổi bộ lọc hoặc tải lại trang.';
        feedback.hidden = false;
      }
    } finally {
      if (pending === request) {
        pending = null;
        results.removeAttribute('aria-busy');
      }
    }
  }

  function queue(delay) {
    clearTimeout(timer);
    pending?.abort();
    if (delay) timer = setTimeout(refresh, delay);
    else refresh();
  }

  search.addEventListener('input', (event) => {
    if (!event.isComposing) queue(220);
  });
  search.addEventListener('compositionend', () => queue(220));
  type.addEventListener('change', () => queue(0));
  filters.addEventListener('submit', (event) => {
    event.preventDefault();
    queue(0);
  });
})();
