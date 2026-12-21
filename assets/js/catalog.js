import {
  apiRequest,
  closeModal,
  escapeHtml,
  isAdmin,
  isManager,
  openModal,
  refreshIcons,
  showToast,
  state,
} from './api.js';

let navigateToRequestCallback = null;

function updateStockPreview() {
  const beginning = Number(document.getElementById('itemBeginning').value) || 0;
  const reorderQty = Number(document.getElementById('itemReorderQty').value) || 0;
  document.getElementById('itemTotalStockPreview').value = beginning + reorderQty;
}

export function initCatalog({ onRequestBorrowItem }) {
  navigateToRequestCallback = onRequestBorrowItem;

  const searchInput = document.getElementById('catalogSearch');
  const categoryFilter = document.getElementById('catalogCategoryFilter');
  const conditionFilter = document.getElementById('catalogConditionFilter');
  const obsoleteToggle = document.getElementById('catalogShowObsolete');

  let searchDebounce;
  searchInput.addEventListener('input', () => {
    clearTimeout(searchDebounce);
    searchDebounce = setTimeout(loadCatalog, 180);
  });
  categoryFilter.addEventListener('change', loadCatalog);
  conditionFilter.addEventListener('change', loadCatalog);
  obsoleteToggle.addEventListener('change', loadCatalog);

  document.getElementById('itemBeginning').addEventListener('input', updateStockPreview);
  document.getElementById('itemReorderQty').addEventListener('input', updateStockPreview);

  document.getElementById('openAddItemBtn').addEventListener('click', () => openItemModal(null));

  document.getElementById('openImportCsvBtn').addEventListener('click', () => {
    document.getElementById('csvImportForm').reset();
    document.getElementById('csvUpdateExisting').checked = true;
    const resultBox = document.getElementById('csvImportResult');
    resultBox.hidden = true;
    resultBox.innerHTML = '';
    openModal('csvImportModal');
  });

  document.getElementById('csvImportForm').addEventListener('submit', async (event) => {
    event.preventDefault();
    const fileInput = document.getElementById('csvFileInput');
    const file = fileInput.files && fileInput.files[0];
    if (!file) {
      showToast('Please choose a CSV file first.', true);
      return;
    }

    const submitBtn = document.getElementById('csvImportSubmitBtn');
    const resultBox = document.getElementById('csvImportResult');
    submitBtn.disabled = true;

    const formData = new FormData();
    formData.append('file', file);
    formData.append('updateExisting', document.getElementById('csvUpdateExisting').checked ? '1' : '0');

    try {
      const response = await fetch('api.php?action=items-import-csv', {
        method: 'POST',
        credentials: 'same-origin',
        body: formData,
      });
      const data = await response.json().catch(() => ({ ok: false, message: 'Invalid server response.' }));
      if (!response.ok || !data.ok) {
        throw new Error(data.message || 'CSV import failed.');
      }

      const errorItems = (data.errors || [])
        .map((err) => `<li>${escapeHtml(err)}</li>`)
        .join('');
      resultBox.className = 'csv-result-box success';
      resultBox.innerHTML = `
        <strong>${escapeHtml(data.message)}</strong>
        ${errorItems ? `<ul class="csv-error-list">${errorItems}</ul>` : ''}
      `;
      resultBox.hidden = false;
      fileInput.value = '';
      showToast(data.message);
      await loadCatalog();
    } catch (err) {
      resultBox.className = 'csv-result-box error';
      resultBox.innerHTML = `<strong>${escapeHtml(err.message)}</strong>`;
      resultBox.hidden = false;
      showToast(err.message, true);
    } finally {
      submitBtn.disabled = false;
    }
  });

  document.getElementById('itemForm').addEventListener('submit', async (event) => {
    event.preventDefault();
    const editId = document.getElementById('itemEditId').value;
    const condition = document.getElementById('itemCondition').value;
    const payload = {
      name: document.getElementById('itemName').value.trim(),
      code: document.getElementById('itemCode').value.trim().toUpperCase(),
      category: document.getElementById('itemCategory').value.trim(),
      unit: document.getElementById('itemUnit').value.trim(),
      condition,
      location: document.getElementById('itemLocation').value.trim(),
      beginningInventory: Number(document.getElementById('itemBeginning').value) || 0,
      reorderLevel: Number(document.getElementById('itemReorderLevel').value) || 0,
      reorderQuantity: Number(document.getElementById('itemReorderQty').value) || 0,
      reorderDate: document.getElementById('itemReorderDate').value,
      notes: document.getElementById('itemNotes').value.trim(),
      isObsolete: condition === 'obsolete',
    };

    try {
      const res = editId
        ? await apiRequest('items-update', { method: 'POST', body: { id: Number(editId), ...payload } })
        : await apiRequest('items-create', { method: 'POST', body: payload });
      closeModal('itemModal');
      showToast(res.message);
      await loadCatalog();
    } catch (err) {
      showToast(err.message, true);
    }
  });

  // Delegated card actions
  document.getElementById('catalogGrid').addEventListener('click', async (event) => {
    const btn = event.target.closest('button[data-item-action]');
    if (!btn) return;
    const id = Number(btn.dataset.id);
    const action = btn.dataset.itemAction;
    const item = state.items.find((x) => Number(x.id) === id);
    if (!item) return;

    if (action === 'borrow') {
      if (navigateToRequestCallback) navigateToRequestCallback(id);
      return;
    }

    if (action === 'edit') {
      openItemModal(item);
      return;
    }

    if (action === 'toggle-obsolete') {
      const markObsolete = Number(item.is_obsolete) !== 1;
      const confirmed = window.confirm(
        markObsolete
          ? `Mark "${item.item_name}" (${item.item_code}) as obsolete? It will be unavailable for borrowing.`
          : `Restore "${item.item_name}" (${item.item_code}) back to active inventory?`
      );
      if (!confirmed) return;
      try {
        const res = await apiRequest('items-obsolete', {
          method: 'POST',
          body: { id, isObsolete: markObsolete },
        });
        showToast(res.message);
        await loadCatalog();
      } catch (err) {
        showToast(err.message, true);
      }
      return;
    }

    if (action === 'delete') {
      const confirmed = window.confirm(
        `Permanently delete "${item.item_name}" (${item.item_code}) from inventory? This cannot be undone.`
      );
      if (!confirmed) return;
      try {
        const res = await apiRequest('items-delete', { method: 'POST', body: { id } });
        showToast(res.message);
        await loadCatalog();
      } catch (err) {
        showToast(err.message, true);
      }
    }
  });
}

function openItemModal(item) {
  const isEdit = Boolean(item);
  document.getElementById('itemModalTitle').textContent = isEdit ? 'Edit Inventory Item' : 'Add Inventory Item';
  document.getElementById('itemEditId').value = isEdit ? item.id : '';
  document.getElementById('itemName').value = isEdit ? item.item_name : '';
  document.getElementById('itemCode').value = isEdit ? item.item_code : '';
  document.getElementById('itemCategory').value = isEdit ? item.category : 'General Equipment';
  document.getElementById('itemUnit').value = isEdit ? item.unit_name : 'piece';
  document.getElementById('itemCondition').value = isEdit ? item.item_condition : 'good';
  document.getElementById('itemLocation').value = isEdit ? item.location_name : '';
  document.getElementById('itemBeginning').value = isEdit ? item.beginning_inventory : 1;
  document.getElementById('itemReorderLevel').value = isEdit ? item.reorder_level : 0;
  document.getElementById('itemReorderQty').value = isEdit ? item.reorder_quantity : 0;
  document.getElementById('itemReorderDate').value = isEdit && item.reorder_date ? item.reorder_date : '';
  document.getElementById('itemNotes').value = isEdit && item.notes ? item.notes : '';
  updateStockPreview();
  openModal('itemModal');
}

export async function loadCatalog() {
  const manager = isManager();
  document.getElementById('catalogManagerActions').hidden = !manager;
  document.getElementById('showObsoleteToggleWrap').hidden = !manager;

  const q = document.getElementById('catalogSearch').value.trim();
  const category = document.getElementById('catalogCategoryFilter').value;
  const condition = document.getElementById('catalogConditionFilter').value;
  const includeObsolete = manager && document.getElementById('catalogShowObsolete').checked ? '1' : '0';

  try {
    const res = await apiRequest('items', {
      query: { q, category, condition, includeObsolete },
    });
    state.items = res.items || [];
    state.categories = res.categories || [];
    populateCategoryDropdowns(state.categories);
    renderCatalogGrid(state.items);
  } catch (err) {
    showToast(err.message, true);
  }
}

export function populateCategoryDropdowns(categories) {
  const selects = [
    document.getElementById('catalogCategoryFilter'),
    document.getElementById('reportCategoryFilter'),
  ];
  selects.forEach((select) => {
    if (!select) return;
    const prev = select.value;
    const firstLabel = select.id === 'reportCategoryFilter' ? 'All Inventory Categories' : 'All Categories';
    select.innerHTML = `<option value="all">${firstLabel}</option>` +
      categories.map((cat) => `<option value="${escapeHtml(cat)}">${escapeHtml(cat)}</option>`).join('');
    if ([...select.options].some((o) => o.value === prev)) {
      select.value = prev;
    }
  });
}

function renderCatalogGrid(items) {
  const grid = document.getElementById('catalogGrid');
  const empty = document.getElementById('catalogEmpty');
  const manager = isManager();
  const admin = isAdmin();

  if (!items.length) {
    grid.innerHTML = '';
    empty.hidden = false;
    refreshIcons(empty);
    return;
  }

  empty.hidden = true;
  grid.innerHTML = items.map((item) => {
    const obsolete = Number(item.is_obsolete) === 1;
    const available = Number(item.quantity_available);
    const total = Number(item.quantity_total);
    const out = Number(item.quantity_out);
    const lowStock = !obsolete && Number(item.reorder_level) > 0 && available <= Number(item.reorder_level);

    return `
      <article class="item-card ${obsolete ? 'obsolete' : ''}">
        <div class="item-card-top">
          <div>
            <span class="item-code">${escapeHtml(item.item_code)} &bull; ${escapeHtml(item.category)}</span>
            <h3>${escapeHtml(item.item_name)}</h3>
          </div>
          <span class="badge ${escapeHtml(item.item_condition)}">${escapeHtml(item.item_condition)}</span>
        </div>

        <div class="item-meta">
          <span><i data-lucide="map-pin"></i>${escapeHtml(item.location_name)}</span>
          <span><i data-lucide="package"></i>Unit: ${escapeHtml(item.unit_name)}</span>
          ${lowStock ? '<span class="badge warning">Low Stock</span>' : ''}
        </div>

        <div class="item-stock-bar">
          <div><small>Available</small><strong>${available}</strong></div>
          <div><small>Borrowed</small><strong>${out}</strong></div>
          <div><small>Total</small><strong>${total}</strong></div>
        </div>

        ${item.notes ? `<p class="item-notes">${escapeHtml(item.notes)}</p>` : ''}

        <div class="item-card-actions">
          ${!obsolete && available > 0
            ? `<button class="btn btn-primary btn-sm" type="button" data-item-action="borrow" data-id="${item.id}"><i data-lucide="send"></i>Borrow</button>`
            : `<span class="badge ${obsolete ? 'obsolete' : 'warning'}">${obsolete ? 'Obsolete' : 'Out of Stock'}</span>`}
          ${manager
            ? `<button class="btn btn-secondary btn-sm" type="button" data-item-action="edit" data-id="${item.id}"><i data-lucide="pencil"></i>Edit</button>
               <button class="btn btn-warning btn-sm" type="button" data-item-action="toggle-obsolete" data-id="${item.id}">
                 <i data-lucide="${obsolete ? 'rotate-ccw' : 'archive'}"></i>${obsolete ? 'Restore' : 'Obsolete'}
               </button>`
            : ''}
          ${admin
            ? `<button class="btn btn-danger btn-sm" type="button" data-item-action="delete" data-id="${item.id}"><i data-lucide="trash-2"></i>Delete</button>`
            : ''}
        </div>
      </article>
    `;
  }).join('');

  refreshIcons(grid);
}
