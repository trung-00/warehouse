(() => {
  const warehouse = document.querySelector('[data-explanation-warehouse]');
  warehouse?.addEventListener('change', () => warehouse.form.requestSubmit());
  document.getElementById('explanation-success')?.showModal();

  const data = document.getElementById('explanation-data');
  if (!data) return;

  const { lines, reasons, drafts: savedDrafts } = JSON.parse(data.textContent);
  const drafts = new Map(Object.entries(savedDrafts));
  const rows = new Map(lines.map((line) => [String(line.id), line]));
  const editor = document.getElementById('explanation-editor');
  const reason = document.getElementById('explanation-reason');
  const note = document.getElementById('explanation-note');
  const alert = document.getElementById('explanation-alert');
  const progress = document.getElementById('explanation-progress');
  const progressText = document.getElementById('explanation-progress-text');
  const number = new Intl.NumberFormat('vi-VN');
  let activeId;

  const optionsFor = (line) => reasons[Number(line.ChenhLech) < 0 ? 'negative' : 'positive'];

  document.querySelectorAll('[data-explanation-row]').forEach((row) => {
    const { explanationRow: id } = row.dataset;
    const button = row.querySelector('[data-edit-line]');
    button.addEventListener('click', () => {
      activeId = id;
      const line = rows.get(id);
      const draft = drafts.get(id);
      const diff = Number(line.ChenhLech);
      const values = {
        ...line,
        TonHeThong: number.format(line.TonHeThong),
        ThucTe: number.format(line.ThucTe),
        ChenhLech: (diff > 0 ? '+' : '') + number.format(diff),
      };

      editor.querySelectorAll('[data-line-info]').forEach((field) => {
        field.textContent = values[field.dataset.lineInfo];
      });
      reason.replaceChildren(new Option('Chọn nguyên nhân', ''));
      Object.entries(optionsFor(line)).forEach(([code, name]) => reason.add(new Option(name, code)));
      reason.value = draft?.reason ?? '';
      note.value = draft?.note ?? '';
      note.setCustomValidity('');
      editor.showModal();
      reason.focus();
    });
  });

  editor.querySelectorAll('[data-editor-close]').forEach((button) => {
    button.addEventListener('click', () => editor.close());
  });
  note.addEventListener('input', () => note.setCustomValidity(''));
  document.getElementById('explanation-line-form').addEventListener('submit', (event) => {
    event.preventDefault();
    const content = note.value.trim();
    if (!content) {
      note.setCustomValidity('Vui lòng nhập nội dung giải trình.');
      note.reportValidity();
      return;
    }

    drafts.set(activeId, { reason: reason.value, note: content });
    const row = document.querySelector('[data-explanation-row="' + CSS.escape(activeId) + '"]');
    row.querySelector('[data-explanation-reason]').textContent = optionsFor(rows.get(activeId))[reason.value];
    row.querySelector('[data-explanation-note]').textContent = content;
    row.querySelector('[data-edit-line]').textContent = 'Cập nhật';
    progress.value = drafts.size;
    progressText.textContent = 'Đã giải trình ' + drafts.size + '/' + lines.length + ' dòng';
    alert.hidden = true;
    editor.close();
  });

  const cancel = document.getElementById('explanation-cancel');
  document.querySelectorAll('[data-explanation-leave]').forEach((link) => {
    link.addEventListener('click', (event) => {
      if (link.dataset.explanationLeave === 'back' && drafts.size === 0) return;
      event.preventDefault();
      cancel.showModal();
    });
  });

  document.getElementById('explanation-submit').addEventListener('submit', (event) => {
    if (drafts.size !== lines.length) {
      event.preventDefault();
      alert.textContent = 'Còn ' + (lines.length - drafts.size) + ' dòng chưa giải trình. Vui lòng hoàn tất trước khi gửi phê duyệt.';
      alert.hidden = false;
      alert.scrollIntoView({ block: 'nearest' });
      return;
    }
    const form = event.currentTarget;
    form.elements.drafts.value = JSON.stringify(Object.fromEntries(drafts));
    form.querySelector('[type="submit"]').disabled = true;
  });
})();
