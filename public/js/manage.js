/**
 * manage.js — Generic CRUD page manager for Faculties, Courses, Rooms, Buildings.
 */
function initManagePage(config) {
  const formEl    = document.getElementById('manage-form');
  const tableBody = document.getElementById('table-body');
  const emptyEl   = document.getElementById('empty-state');
  const countEl   = document.getElementById('record-count');
  const searchEl  = document.getElementById('search-input');

  let cachedItems = [];

  const fieldsContainer = document.getElementById('form-fields');
  if (fieldsContainer) {
    fieldsContainer.innerHTML = config.fields.map(f => {
      if (f.type === 'select') {
        const optsHtml = (f.options || [])
          .map(o => `<option value="${escAttr(o.value)}">${escHtml(o.label)}</option>`)
          .join('');
        return `
          <div class="form-group">
            <label class="form-label" for="field-${escAttr(f.name)}">${escHtml(f.label)}</label>
            <select
              id="field-${escAttr(f.name)}"
              name="${escAttr(f.name)}"
              class="form-control"
              ${f.required !== false ? 'required' : ''}
            >
              <option value="">${escHtml(f.placeholder || '— Select —')}</option>
              ${optsHtml}
            </select>
          </div>`;
      }
      return `
        <div class="form-group">
          <label class="form-label" for="field-${escAttr(f.name)}">${escHtml(f.label)}</label>
          <input
            id="field-${escAttr(f.name)}"
            name="${escAttr(f.name)}"
            type="${escAttr(f.type || 'text')}"
            class="form-control"
            placeholder="${escAttr(f.placeholder || '')}"
            ${f.required !== false ? 'required' : ''}
          />
        </div>`;
    }).join('');
  }

  function render(filter = '') {
    const lf = filter.trim().toLowerCase();
    const filtered = lf
      ? cachedItems.filter(i => Object.values(i).join(' ').toLowerCase().includes(lf))
      : cachedItems;

    if (countEl) countEl.textContent = cachedItems.length;

    if (!filtered.length) {
      if (tableBody) tableBody.innerHTML = '';
      if (emptyEl) emptyEl.classList.remove('hidden');
      return;
    }
    if (emptyEl) emptyEl.classList.add('hidden');

    tableBody.innerHTML = filtered.map((item, idx) => `
      <tr>
        <td><span class="badge badge-teal">#${idx + 1}</span></td>
        ${config.columns.map(col => `<td>${col.render(item)}</td>`).join('')}
        <td>
          <div class="flex gap-1">
            <button type="button" class="btn btn-danger btn-sm btn-delete" data-id="${escAttr(item.id)}">
              🗑 Delete
            </button>
          </div>
        </td>
      </tr>
    `).join('');
  }

  async function loadItems() {
    const res = await api.get(config.endpoint);
    if (!res.ok) {
      toast.error(res.msg || `Failed to load ${config.entityName}s.`);
      return;
    }
    cachedItems = res.items || [];
    render(searchEl?.value || '');
  }

  tableBody?.addEventListener('click', async e => {
    const btn = e.target.closest('.btn-delete');
    if (!btn) return;
    const id = btn.dataset.id;
    if (!id) return;
    const confirmed = await confirmDialog('Are you sure you want to delete this record?');
    if (!confirmed) return;

    const res = await api.del(`${config.endpoint}/${encodeURIComponent(id)}`);
    if (!res.ok) {
      toast.error(res.msg || 'Failed to delete record.');
      return;
    }
    toast.success('Record deleted successfully.');
    await loadItems();
  });

  formEl?.addEventListener('submit', async e => {
    e.preventDefault();
    const data = {};
    config.fields.forEach(f => {
      const el = document.getElementById(`field-${f.name}`);
      if (el) data[f.name] = el.value.trim();
    });

    const missing = config.fields.filter(f => f.required !== false && !data[f.name]);
    if (missing.length) {
      toast.error(`Please fill in: ${missing.map(f => f.label).join(', ')}`);
      return;
    }

    if (config.validate) {
      const customErr = config.validate(data);
      if (customErr) {
        toast.error(customErr);
        return;
      }
    }

    const submitBtn = formEl.querySelector('button[type="submit"]');
    const origText = submitBtn?.innerHTML;
    if (submitBtn) {
      submitBtn.disabled = true;
      submitBtn.innerHTML = '<span class="spinner"></span> Saving…';
    }

    const res = await api.post(config.endpoint, data);

    if (submitBtn) {
      submitBtn.disabled = false;
      submitBtn.innerHTML = origText;
    }

    if (!res.ok) {
      toast.error(res.msg || `Failed to add ${config.entityName}.`);
      return;
    }

    toast.success(`${config.entityName || 'Record'} added successfully! 🎉`);
    formEl.reset();
    await loadItems();
    document.getElementById('records-section')?.scrollIntoView({ behavior: 'smooth' });
  });

  searchEl?.addEventListener('input', () => render(searchEl.value));

  loadItems();
}
