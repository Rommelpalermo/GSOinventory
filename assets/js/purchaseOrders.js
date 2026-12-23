import {
  apiRequest,
  closeModal,
  escapeHtml,
  formatDateTime,
  isAdmin,
  isManager,
  openModal,
  refreshIcons,
  showToast,
} from './api.js';

let activePoStatus = 'all';
let poOrders = [];
let poInventoryItems = [];

function formatPeso(amount) {
  return new Intl.NumberFormat('en-PH', {
    style: 'currency',
    currency: 'PHP',
  }).format(Number(amount) || 0);
}

function updatePoTotalPreview() {
  const qty = Number(document.getElementById('poQuantity').value) || 0;
  const price = Number(document.getElementById('poUnitPrice').value) || 0;
  document.getElementById('poTotalPreview').value = formatPeso(qty * price);
}

export function initPurchaseOrders() {
  document.querySelectorAll('#poStatusTabs .pill-btn').forEach((btn) => {
    btn.addEventListener('click', () => {
      activePoStatus = btn.dataset.postatus;
      document.querySelectorAll('#poStatusTabs .pill-btn').forEach((b) => b.classList.toggle('active', b === btn));
      loadPurchaseOrders();
    });
  });

  let searchTimer;
  document.getElementById('poSearch').addEventListener('input', () => {
    clearTimeout(searchTimer);
    searchTimer = setTimeout(loadPurchaseOrders, 180);
  });

  document.getElementById('poQuantity').addEventListener('input', updatePoTotalPreview);
  document.getElementById('poUnitPrice').addEventListener('input', updatePoTotalPreview);

  document.getElementById('poItemSelect').addEventListener('change', (event) => {
    const id = Number(event.target.value);
    const nameInput = document.getElementById('poItemName');
    const codeInput = document.getElementById('poItemCode');
    const unitInput = document.getElementById('poUnit');
    const linked = poInventoryItems.find((i) => Number(i.id) === id);

    if (linked) {
      nameInput.value = linked.item_name;
      codeInput.value = linked.item_code;
      unitInput.value = linked.unit_name || 'PC';
      nameInput.readOnly = true;
      codeInput.readOnly = true;
    } else {
      nameInput.readOnly = false;
      codeInput.readOnly = false;
      nameInput.value = '';
      codeInput.value = '';
      unitInput.value = 'PC';
    }
  });

  document.getElementById('openCreatePoBtn').addEventListener('click', async () => {
    const form = document.getElementById('poForm');
    form.reset();
    document.getElementById('poItemName').readOnly = false;
    document.getElementById('poItemCode').readOnly = false;
    document.getElementById('poQuantity').value = 1;
    document.getElementById('poUnitPrice').value = '0.00';
    updatePoTotalPreview();
    await populatePoItemSelect();
    openModal('poModal');
  });

  document.getElementById('poForm').addEventListener('submit', async (event) => {
    event.preventDefault();
    const itemIdVal = document.getElementById('poItemSelect').value;
    try {
      const res = await apiRequest('purchase-orders-create', {
        method: 'POST',
        body: {
          itemId: itemIdVal ? Number(itemIdVal) : null,
          supplier: document.getElementById('poSupplier').value.trim(),
          status: document.getElementById('poStatus').value,
          itemName: document.getElementById('poItemName').value.trim(),
          itemCode: document.getElementById('poItemCode').value.trim().toUpperCase(),
          unit: document.getElementById('poUnit').value.trim() || 'PC',
          quantity: Number(document.getElementById('poQuantity').value) || 1,
          unitPrice: Number(document.getElementById('poUnitPrice').value) || 0,
          expectedDate: document.getElementById('poExpectedDate').value,
          remarks: document.getElementById('poRemarks').value.trim(),
        },
      });
      closeModal('poModal');
      showToast(res.message);
      await loadPurchaseOrders();
    } catch (err) {
      showToast(err.message, true);
    }
  });

  document.getElementById('poTableBody').addEventListener('click', async (event) => {
    const btn = event.target.closest('button[data-poaction]');
    if (!btn) return;
    const id = Number(btn.dataset.id);
    const action = btn.dataset.poaction;
    const po = poOrders.find((o) => Number(o.id) === id);
    if (!po) return;

    try {
      if (action === 'approve') {
        const res = await apiRequest('purchase-orders-approve', { method: 'POST', body: { id } });
        showToast(res.message);
      } else if (action === 'receive') {
        const msg = po.item_id
          ? `Mark ${po.po_number} as received? This will add +${po.quantity} ${po.unit_name} to "${po.item_name}" in inventory.`
          : `Mark ${po.po_number} (${po.item_name}) as received?`;
        if (!window.confirm(msg)) return;
        const res = await apiRequest('purchase-orders-receive', { method: 'POST', body: { id } });
        showToast(res.message);
      } else if (action === 'cancel') {
        if (!window.confirm(`Cancel purchase order ${po.po_number}?`)) return;
        const res = await apiRequest('purchase-orders-cancel', { method: 'POST', body: { id } });
        showToast(res.message);
      } else if (action === 'delete') {
        if (!window.confirm(`Permanently delete ${po.po_number}?`)) return;
        const res = await apiRequest('purchase-orders-delete', { method: 'POST', body: { id } });
        showToast(res.message);
      }
      await loadPurchaseOrders();
    } catch (err) {
      showToast(err.message, true);
    }
  });
}

async function populatePoItemSelect() {
  const select = document.getElementById('poItemSelect');
  try {
    const res = await apiRequest('items', { query: { includeObsolete: '0' } });
    poInventoryItems = res.items || [];
    select.innerHTML = '<option value="">— Custom / New Item (not linked) —</option>' +
      poInventoryItems
        .map((i) => `<option value="${i.id}">${escapeHtml(i.item_code)} — ${escapeHtml(i.item_name)} (Stock: ${i.quantity_available} ${escapeHtml(i.unit_name)})</option>`)
        .join('');
  } catch {
    select.innerHTML = '<option value="">— Custom / New Item (not linked) —</option>';
  }
}

export async function loadPurchaseOrders() {
  if (!isManager()) return;
  const q = document.getElementById('poSearch').value.trim();
  try {
    const res = await apiRequest('purchase-orders', { query: { status: activePoStatus, q } });
    poOrders = res.orders || [];
    renderPoStats(res.stats || {});
    renderPoTable(poOrders);
  } catch (err) {
    showToast(err.message, true);
  }
}

function renderPoStats(s) {
  const grid = document.getElementById('poStatsGrid');
  grid.innerHTML = `
    <article class="stat-card"><div><p>Total Orders</p><strong>${s.total || 0}</strong></div><span class="stat-icon blue"><i data-lucide="shopping-cart"></i></span></article>
    <article class="stat-card"><div><p>Pending / Draft</p><strong>${s.pending || 0}</strong></div><span class="stat-icon amber"><i data-lucide="clock"></i></span></article>
    <article class="stat-card"><div><p>Approved</p><strong>${s.approved || 0}</strong></div><span class="stat-icon purple"><i data-lucide="check-circle-2"></i></span></article>
    <article class="stat-card"><div><p>Received</p><strong>${s.received || 0}</strong></div><span class="stat-icon green"><i data-lucide="package-check"></i></span></article>
    <article class="stat-card"><div><p>Active PO Value</p><strong>${escapeHtml(formatPeso(s.totalValue || 0))}</strong></div><span class="stat-icon red"><i data-lucide="wallet"></i></span></article>
  `;
  refreshIcons(grid);
}

function renderPoTable(rows) {
  const tbody = document.getElementById('poTableBody');
  const empty = document.getElementById('poEmpty');
  const admin = isAdmin();

  if (!rows.length) {
    tbody.innerHTML = '';
    empty.hidden = false;
    refreshIcons(empty);
    return;
  }

  empty.hidden = true;
  tbody.innerHTML = rows.map((po) => {
    let actions = '';
    if (po.status === 'draft' || po.status === 'pending') {
      if (admin) {
        actions += `<button class="btn btn-secondary btn-sm" type="button" data-poaction="approve" data-id="${po.id}">Approve</button>`;
      }
      if (po.status === 'pending') {
        actions += `<button class="btn btn-success btn-sm" type="button" data-poaction="receive" data-id="${po.id}">Receive</button>`;
      }
      actions += `<button class="btn btn-danger btn-sm" type="button" data-poaction="cancel" data-id="${po.id}">Cancel</button>`;
    } else if (po.status === 'approved') {
      actions += `<button class="btn btn-success btn-sm" type="button" data-poaction="receive" data-id="${po.id}">Mark Received</button>`;
      actions += `<button class="btn btn-danger btn-sm" type="button" data-poaction="cancel" data-id="${po.id}">Cancel</button>`;
    } else if (po.status === 'cancelled' && admin) {
      actions += `<button class="btn btn-danger btn-sm" type="button" data-poaction="delete" data-id="${po.id}">Delete</button>`;
    }

    if (po.status === 'draft' && admin) {
      actions += `<button class="btn btn-danger btn-sm" type="button" data-poaction="delete" data-id="${po.id}">Delete</button>`;
    }

    const scheduleInfo = po.received_at
      ? `<small>Received: ${escapeHtml(formatDateTime(po.received_at))}</small>`
      : (po.expected_date ? `<small>Expected: ${escapeHtml(po.expected_date)}</small>` : '<span class="muted">—</span>');

    return `
      <tr>
        <td>
          <strong>${escapeHtml(po.po_number)}</strong>
          <br /><small class="muted">By ${escapeHtml(po.created_by_name || 'GSO')}</small>
        </td>
        <td>
          <strong>${escapeHtml(po.supplier_name)}</strong>
          ${po.remarks ? `<br /><small class="muted">${escapeHtml(po.remarks).slice(0, 48)}</small>` : ''}
        </td>
        <td>
          <strong>${escapeHtml(po.item_name)}</strong>
          ${po.item_code ? `<br /><code>${escapeHtml(po.item_code)}</code>` : ''}
          ${po.item_id ? ' <span class="badge info">Linked</span>' : ''}
        </td>
        <td><strong>${po.quantity}</strong> <small class="muted">${escapeHtml(po.unit_name)}</small></td>
        <td>${escapeHtml(formatPeso(po.unit_price))}</td>
        <td><strong>${escapeHtml(formatPeso(po.total_amount))}</strong></td>
        <td>${scheduleInfo}</td>
        <td><span class="badge ${escapeHtml(po.status)}">${escapeHtml(po.status)}</span></td>
        <td class="text-right"><div class="table-actions">${actions || '<span class="muted">—</span>'}</div></td>
      </tr>
    `;
  }).join('');
}
