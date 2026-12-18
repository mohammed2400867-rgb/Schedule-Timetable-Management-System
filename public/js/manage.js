/**
 * manage.js — Generic CRUD page manager (Add, Edit, Delete) for Faculties, Courses, Rooms, Buildings.
 */
function buildManageFieldInputs(fields, prefix = 'field') {
  return fields.map(f => {
    const id = `${prefix}-${f.name}`;
    if (f.type === 'select') {
      const optsHtml = (f.options || [])
        .map(o => `<option value="${escAttr(o.value)}">${escHtml(o.label)}</option>`)
        .join('');
      return `
        <div class="form-group">
          <label class="form-label" for="${escAttr(id)}">${escHtml(f.label)}</label>
          <select id="${escAttr(id)}" name="${escAttr(f.name)}" class="form-control" ${f.required !== false ? 'required' : ''}>
            <option value="">${escHtml(f.placeholder || '— Select —')}</option>
            ${optsHtml}
          </select>
        </div>`;
    }
    return `
      <div class="form-group">
        <label class="form-label" for="${escAttr(id)}">${escHtml(f.label)}</label>
        <input
          id="${escAttr(id)}"
          name="${escAttr(f.name)}"
          type="${escAttr(f.type || 'text')}"
          class="form-control"
          placeholder="${escAttr(f.placeholder || '')}"
          ${f.required !== false ? 'required' : ''}
        />
      </div>`;
  }).join('');
}

function initManagePage(config) {
  const formEl     = document.getElementById('manage-form');
  const tableBody  = document.getElementById('table-body');
  const emptyEl    = document.getElementById('empty-state');
  const countEl    = document.getElementById('record-count');
  const searchEl   = document.getElementById('search-input');

  const editModal  = document.getElementById('edit-manage-modal');
  const editForm   = document.getElementById('edit-manage-form');
  const editFields = document.getElementById('edit-form-fields');


  let cachedItems = [];

  const fieldsContainer = document.getElementById('form-fields');
  if (fieldsContainer) {
    fieldsContainer.innerHTML = buildManageFieldInputs(config.fields, 'field');
  }
  if (editFields) {
    editFields.innerHTML = buildManageFieldInputs(config.fields, 'edit-field');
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
        <td class="col-actions">
          <div class="action-btns">
            <button type="button" class="btn btn-secondary btn-icon btn-edit" data-id="${escAttr(item.id)}" title="Edit" aria-label="Edit">✏️</button>
            <button type="button" class="btn btn-danger btn-icon btn-delete" data-id="${escAttr(item.id)}" title="Delete" aria-label="Delete">🗑</button>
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

  document.getElementById('btn-cancel-manage-edit')?.addEventListener('click', () => {
    editModal?.classList.add('hidden');
  });

  tableBody?.addEventListener('click', async e => {
    const editBtn = e.target.closest('.btn-edit');
    const delBtn  = e.target.closest('.btn-delete');

    if (editBtn) {
      const item = cachedItems.find(x => x.id === editBtn.dataset.id);
      if (!item || !editModal) return;
      document.getElementById('edit-manage-id').value = item.id;
      config.fields.forEach(f => {
        const el = document.getElementById(`edit-field-${f.name}`);
        if (el) el.value = item[f.name] ?? '';
      });
      editModal.classList.remove('hidden');
      return;
    }

    if (delBtn) {
      const id = delBtn.dataset.id;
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
    }
  });

  function collectAndValidate(prefix) {
    const data = {};
    config.fields.forEach(f => {
      const el = document.getElementById(`${prefix}-${f.name}`);
      if (el) data[f.name] = el.value.trim();
    });
    const missing = config.fields.filter(f => f.required !== false && !data[f.name]);
    if (missing.length) {
      toast.error(`Please fill in: ${missing.map(f => f.label).join(', ')}`);
      return null;
    }
    if (config.validate) {
      const customErr = config.validate(data);
      if (customErr) {
        toast.error(customErr);
        return null;
      }
    }
    return data;
  }

  formEl?.addEventListener('submit', async e => {
    e.preventDefault();
    const data = collectAndValidate('field');
    if (!data) return;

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

  editForm?.addEventListener('submit', async e => {
    e.preventDefault();
    const id   = document.getElementById('edit-manage-id').value;
    const data = collectAndValidate('edit-field');
    if (!id || !data) return;

    const saveBtn = document.getElementById('btn-save-manage-edit');
    const origTxt = saveBtn.innerHTML;
    saveBtn.disabled = true;
    saveBtn.innerHTML = '<span class="spinner"></span> Saving…';

    const res = await api.put(`${config.endpoint}/${encodeURIComponent(id)}`, data);

    saveBtn.disabled = false;
    saveBtn.innerHTML = origTxt;

    if (!res.ok) {
      toast.error(res.msg || `Failed to update ${config.entityName}.`);
      return;
    }

    toast.success(`${config.entityName || 'Record'} updated successfully! ✅`);
    editModal?.classList.add('hidden');
    await loadItems();
  });

  searchEl?.addEventListener('input', () => render(searchEl.value));

  loadItems();
}
