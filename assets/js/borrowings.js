import {
  apiRequest,
  closeModal,
  escapeHtml,
  formatDateTime,
  isManager,
  openModal,
  refreshIcons,
  showToast,
  state,
} from './api.js';

let activeStatusFilter = 'all';
let requestableItems = [];
let onBorrowingChangedCallback = null;

function defaultDateTimeInputs() {
  const now = new Date();
  now.setMinutes(now.getMinutes() - now.getTimezoneOffset());
  const borrowVal = now.toISOString().slice(0, 16);
  const due = new Date(now.getTime() + 2 * 24 * 60 * 60 * 1000);
  const returnVal = due.toISOString().slice(0, 16);

  const borrowInput = document.getElementById('reqBorrowAt');
  const returnInput = document.getElementById('reqReturnAt');
  if (!borrowInput.value) borrowInput.value = borrowVal;
  if (!returnInput.value) returnInput.value = returnVal;
}

export function initBorrowings({ onChanged }) {
  onBorrowingChangedCallback = onChanged;

  // Status filter pills
  document.querySelectorAll('#borrowingStatusTabs .pill-btn').forEach((btn) => {
    btn.addEventListener('click', () => {
      activeStatusFilter = btn.dataset.bstatus;
      document.querySelectorAll('#borrowingStatusTabs .pill-btn').forEach((b) => b.classList.toggle('active', b === btn));
      loadBorrowings();
    });
  });

  // Search box
  let searchTimer;
  document.getElementById('borrowingSearch').addEventListener('input', () => {
    clearTimeout(searchTimer);
    searchTimer = setTimeout(loadBorrowings, 180);
  });

  // Equipment select change preview
  document.getElementById('reqItemSelect').addEventListener('change', updateRequestItemPreview);

  // Submit new borrowing request
  document.getElementById('requestEquipmentForm').addEventListener('submit', async (event) => {
    event.preventDefault();
    const itemId = Number(document.getElementById('reqItemSelect').value);
    if (!itemId) {
      showToast('No available equipment selected.', true);
      return;
    }

    try {
      const res = await apiRequest('borrowings-create', {
        method: 'POST',
        body: {
          itemId,
          quantity: Number(document.getElementById('reqQuantity').value) || 1,
          borrowerEmail: document.getElementById('reqEmail').value.trim(),
          borrowAt: document.getElementById('reqBorrowAt').value,
          returnAt: document.getElementById('reqReturnAt').value,
          purpose: document.getElementById('reqPurpose').value.trim(),
        },
      });
      event.currentTarget.reset();
      defaultDateTimeInputs();
      if (state.user) document.getElementById('reqEmail').value = state.user.email;
      showToast(res.message);
      await loadRequestFormItems();
      if (onBorrowingChangedCallback) onBorrowingChangedCallback();
    } catch (err) {
      showToast(err.message, true);
    }
  });

  // Return modal submit
  document.getElementById('returnForm').addEventListener('submit', async (event) => {
    event.preventDefault();
    const id = Number(document.getElementById('returnBorrowingId').value);
    try {
      const res = await apiRequest('borrowings-return', {
        method: 'POST',
        body: {
          id,
          returnCondition: document.getElementById('returnCondition').value,
          remarks: document.getElementById('returnRemarks').value.trim(),
        },
      });
      closeModal('returnModal');
      showToast(res.message);
      await loadBorrowings();
      if (onBorrowingChangedCallback) onBorrowingChangedCallback();
    } catch (err) {
      showToast(err.message, true);
    }
  });

  // Delegated row actions
  document.getElementById('borrowingsTableBody').addEventListener('click', async (event) => {
    const btn = event.target.closest('button[data-baction]');
    if (!btn) return;
    const id = Number(btn.dataset.id);
    const action = btn.dataset.baction;
    const record = state.borrowings.find((b) => Number(b.id) === id);
    if (!record) return;

    try {
      if (action === 'approve-release') {
        const res = await apiRequest('borrowings-approve', {
          method: 'POST',
          body: { id, releaseNow: true },
        });
        showToast(res.message);
      } else if (action === 'approve-only') {
        const res = await apiRequest('borrowings-approve', {
          method: 'POST',
          body: { id, releaseNow: false },
        });
        showToast(res.message);
      } else if (action === 'release') {
        const res = await apiRequest('borrowings-release', { method: 'POST', body: { id } });
        showToast(res.message);
      } else if (action === 'return') {
        document.getElementById('returnBorrowingId').value = id;
        document.getElementById('returnSummaryText').textContent =
          `${record.reference_code || '#' + record.id} — ${record.quantity}x ${record.item_name} borrowed by ${record.borrower_name}`;
        document.getElementById('returnCondition').value = 'good';
        document.getElementById('returnRemarks').value = '';
        openModal('returnModal');
        return;
      } else if (action === 'reject') {
        const reason = window.prompt('Enter reason for declining this request:', 'Equipment unavailable for the requested schedule.');
        if (reason === null) return;
        const res = await apiRequest('borrowings-reject', {
          method: 'POST',
          body: { id, remarks: reason.trim() },
        });
        showToast(res.message);
      } else if (action === 'cancel') {
        if (!window.confirm('Cancel this pending borrowing request?')) return;
        const res = await apiRequest('borrowings-cancel', { method: 'POST', body: { id } });
        showToast(res.message);
      } else if (action === 'remind') {
        const res = await apiRequest('borrowings-remind', { method: 'POST', body: { id } });
        showToast(res.message);
        return;
      }

      await loadBorrowings();
      if (onBorrowingChangedCallback) onBorrowingChangedCallback();
    } catch (err) {
      showToast(err.message, true);
    }
  });
}

export async function loadRequestFormItems(preselectItemId = null) {
  defaultDateTimeInputs();
  if (state.user) {
    document.getElementById('reqEmail').value = state.user.email || '';
  }

  try {
    const res = await apiRequest('items', { query: { includeObsolete: '0' } });
    requestableItems = (res.items || []).filter((i) => Number(i.is_obsolete) === 0 && Number(i.quantity_available) > 0);
    const select = document.getElementById('reqItemSelect');

    if (!requestableItems.length) {
      select.innerHTML = '<option value="">No available equipment at the moment</option>';
      document.getElementById('reqItemPreview').innerHTML = '<span>All active equipment units are currently borrowed out.</span>';
      return;
    }

    select.innerHTML = requestableItems
      .map((item) => `<option value="${item.id}">${escapeHtml(item.item_name)} (${escapeHtml(item.item_code)}) — ${item.quantity_available} available</option>`)
      .join('');

    if (preselectItemId && requestableItems.some((i) => Number(i.id) === Number(preselectItemId))) {
      select.value = String(preselectItemId);
    }
    updateRequestItemPreview();
  } catch (err) {
    showToast(err.message, true);
  }
}

function updateRequestItemPreview() {
  const id = Number(document.getElementById('reqItemSelect').value);
  const item = requestableItems.find((i) => Number(i.id) === id);
  const preview = document.getElementById('reqItemPreview');
  const qtyInput = document.getElementById('reqQuantity');

  if (!item) {
    preview.innerHTML = '';
    return;
  }

  qtyInput.max = item.quantity_available;
  if (Number(qtyInput.value) > Number(item.quantity_available)) {
    qtyInput.value = item.quantity_available;
  }

  preview.innerHTML = `
    <span><strong>Category:</strong> ${escapeHtml(item.category)}</span>
    <span><strong>Location:</strong> ${escapeHtml(item.location_name)}</span>
    <span><strong>Condition:</strong> ${escapeHtml(item.item_condition)}</span>
    <span><strong>Available:</strong> ${item.quantity_available} ${escapeHtml(item.unit_name)}(s)</span>
  `;
}

export async function loadBorrowings() {
  const manager = isManager();
  document.getElementById('borrowingsViewTitle').textContent = manager
    ? 'Borrowing & Return Monitoring'
    : 'My Borrowings & History';
  document.getElementById('borrowingsViewSub').textContent = manager
    ? 'Approve requests, release equipment, record returns, and send email reminders.'
    : 'Track your pending, active, overdue, and returned equipment requests.';

  const q = document.getElementById('borrowingSearch').value.trim();
  try {
    const res = await apiRequest('borrowings', {
      query: { status: activeStatusFilter, q },
    });
    state.borrowings = res.borrowings || [];
    renderBorrowingsTable(state.borrowings);
  } catch (err) {
    showToast(err.message, true);
  }
}

function renderBorrowingsTable(rows) {
  const tbody = document.getElementById('borrowingsTableBody');
  const empty = document.getElementById('borrowingsEmpty');
  const manager = isManager();

  if (!rows.length) {
    tbody.innerHTML = '';
    empty.hidden = false;
    refreshIcons(empty);
    return;
  }

  empty.hidden = true;
  tbody.innerHTML = rows.map((row) => {
    const ref = row.reference_code || `#${row.id}`;
    const badgeClass = row.is_overdue ? 'overdue' : row.status;
    const badgeLabel = row.is_overdue ? 'Overdue' : row.status;

    let actions = '';
    if (manager) {
      if (row.status === 'pending') {
        actions = `
          <button class="btn btn-success btn-sm" type="button" data-baction="approve-release" data-id="${row.id}" title="Approve and mark released">Release</button>
          <button class="btn btn-secondary btn-sm" type="button" data-baction="approve-only" data-id="${row.id}" title="Approve for later pickup">Approve</button>
          <button class="btn btn-danger btn-sm" type="button" data-baction="reject" data-id="${row.id}">Reject</button>
        `;
      } else if (row.status === 'approved') {
        actions = `
          <button class="btn btn-primary btn-sm" type="button" data-baction="release" data-id="${row.id}">Mark Borrowed</button>
          <button class="btn btn-success btn-sm" type="button" data-baction="return" data-id="${row.id}">Return</button>
        `;
      } else if (row.status === 'borrowed') {
        actions = `
          <button class="btn btn-success btn-sm" type="button" data-baction="return" data-id="${row.id}">Mark Returned</button>
          <button class="btn btn-warning btn-sm" type="button" data-baction="remind" data-id="${row.id}" title="Send email reminder">Email Alert</button>
        `;
      }
    } else if (row.status === 'pending') {
      actions = `<button class="btn btn-danger btn-sm" type="button" data-baction="cancel" data-id="${row.id}">Cancel</button>`;
    }

    return `
      <tr>
        <td><strong>${escapeHtml(ref)}</strong><br /><small class="muted">${escapeHtml(row.purpose).slice(0, 48)}</small></td>
        <td>
          <strong>${escapeHtml(row.borrower_name || 'User')}</strong>
          <br /><small class="muted">${escapeHtml(row.borrower_email)}</small>
        </td>
        <td>
          <strong>${escapeHtml(row.item_name)}</strong>
          <br /><small class="muted">${escapeHtml(row.item_code)}</small>
        </td>
        <td><strong>${row.quantity}</strong></td>
        <td>
          <small>Out: ${escapeHtml(formatDateTime(row.borrow_at))}</small>
          <br /><small class="${row.is_overdue ? 'badge overdue' : 'muted'}">Due: ${escapeHtml(formatDateTime(row.return_at))}</small>
        </td>
        <td>
          ${row.actual_return_at
            ? `<small>${escapeHtml(formatDateTime(row.actual_return_at))}</small><br /><span class="badge ${escapeHtml(row.return_condition || 'good')}">${escapeHtml(row.return_condition || 'good')}</span>`
            : '—'}
        </td>
        <td><span class="badge ${escapeHtml(badgeClass)}">${escapeHtml(badgeLabel)}</span></td>
        <td class="text-right"><div class="table-actions">${actions || '<span class="muted">—</span>'}</div></td>
      </tr>
    `;
  }).join('');
}
