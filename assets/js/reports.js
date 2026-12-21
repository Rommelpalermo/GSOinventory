import { apiRequest, escapeHtml, formatDateTime, isManager, refreshIcons, showToast } from './api.js';
import { populateCategoryDropdowns } from './catalog.js';

export function initReports() {
  document.getElementById('applyReportFiltersBtn').addEventListener('click', loadReports);
  document.getElementById('printReportBtn').addEventListener('click', () => {
    document.getElementById('printTimestamp').textContent = `Generated on ${new Date().toLocaleString()}`;
    window.print();
  });
}

export async function loadReports() {
  if (!isManager()) return;
  const category = document.getElementById('reportCategoryFilter').value;
  const status = document.getElementById('reportStatusFilter').value;
  const from = document.getElementById('reportDateFrom').value;
  const to = document.getElementById('reportDateTo').value;

  try {
    const res = await apiRequest('reports', { query: { category, status, from, to } });
    document.getElementById('printTimestamp').textContent = `Generated: ${formatDateTime(res.generatedAt)}`;

    const categories = [...new Set((res.items || []).map((i) => i.category))].sort();
    if (categories.length) {
      populateCategoryDropdowns(categories);
    }

    renderReportStats(res.inventorySummary, res.borrowingSummary);
    renderInventoryReport(res.items || [], res.conditionBreakdown || {});
    renderLowStockAndObsolete(res.lowStockItems || [], res.obsoleteItems || []);
    renderBorrowingsReport(res.borrowings || []);
  } catch (err) {
    showToast(err.message, true);
  }
}

function renderReportStats(inv, brw) {
  const container = document.getElementById('reportSummaryStats');
  container.innerHTML = `
    <article class="stat-card"><div><p>Active Items</p><strong>${inv.activeItems}</strong></div><span class="stat-icon green"><i data-lucide="boxes"></i></span></article>
    <article class="stat-card"><div><p>Available Units</p><strong>${inv.availableUnits} / ${inv.totalUnits}</strong></div><span class="stat-icon blue"><i data-lucide="package-check"></i></span></article>
    <article class="stat-card"><div><p>Currently Borrowed</p><strong>${inv.borrowedUnits}</strong></div><span class="stat-icon purple"><i data-lucide="clipboard-list"></i></span></article>
    <article class="stat-card"><div><p>Low Stock / Obsolete</p><strong>${inv.lowStockCount} / ${inv.obsoleteCount}</strong></div><span class="stat-icon amber"><i data-lucide="alert-triangle"></i></span></article>
    <article class="stat-card"><div><p>Borrowing Records</p><strong>${brw.total}</strong></div><span class="stat-icon green"><i data-lucide="history"></i></span></article>
    <article class="stat-card"><div><p>Overdue Returns</p><strong>${brw.overdue}</strong></div><span class="stat-icon red"><i data-lucide="clock-alert"></i></span></article>
  `;
  refreshIcons(container);
}

function renderInventoryReport(items, conditions) {
  document.getElementById('reportInventoryCaption').textContent = `${items.length} inventory item(s)`;
  document.getElementById('reportConditionSummary').innerHTML = Object.entries(conditions)
    .map(([key, count]) => `<span class="badge ${escapeHtml(key)}">${escapeHtml(key)}: ${count}</span>`)
    .join('');

  const tbody = document.getElementById('reportInventoryBody');
  if (!items.length) {
    tbody.innerHTML = '<tr><td colspan="10" class="muted">No inventory items found for the selected filter.</td></tr>';
    return;
  }

  tbody.innerHTML = items.map((item) => `
    <tr>
      <td><code>${escapeHtml(item.item_code)}</code></td>
      <td><strong>${escapeHtml(item.item_name)}</strong></td>
      <td>${escapeHtml(item.category)}</td>
      <td>${escapeHtml(item.location_name)}</td>
      <td><span class="badge ${escapeHtml(item.item_condition)}">${escapeHtml(item.item_condition)}</span></td>
      <td>${item.beginning_inventory}</td>
      <td>${item.reorder_level}</td>
      <td><strong>${item.quantity_total}</strong></td>
      <td>${item.quantity_out}</td>
      <td><strong>${item.quantity_available}</strong></td>
    </tr>
  `).join('');
}

function renderLowStockAndObsolete(lowStock, obsolete) {
  const lowBody = document.getElementById('reportLowStockBody');
  lowBody.innerHTML = lowStock.length
    ? lowStock.map((i) => `
      <tr>
        <td><strong>${escapeHtml(i.item_name)}</strong><br /><small class="muted">${escapeHtml(i.item_code)}</small></td>
        <td>${escapeHtml(i.location_name)}</td>
        <td><span class="badge warning">${i.quantity_available} left (Min ${i.reorder_level})</span></td>
      </tr>
    `).join('')
    : '<tr><td colspan="3" class="muted">All active inventory items are above reorder levels.</td></tr>';

  const obsBody = document.getElementById('reportObsoleteBody');
  obsBody.innerHTML = obsolete.length
    ? obsolete.map((i) => `
      <tr>
        <td><code>${escapeHtml(i.item_code)}</code></td>
        <td><strong>${escapeHtml(i.item_name)}</strong></td>
        <td>${escapeHtml(i.location_name)}</td>
        <td>${i.quantity_total}</td>
      </tr>
    `).join('')
    : '<tr><td colspan="4" class="muted">No obsolete items currently recorded.</td></tr>';
}

function renderBorrowingsReport(borrowings) {
  document.getElementById('reportBorrowingCaption').textContent = `${borrowings.length} borrowing transaction(s)`;
  const tbody = document.getElementById('reportBorrowingsBody');
  if (!borrowings.length) {
    tbody.innerHTML = '<tr><td colspan="8" class="muted">No borrowing transactions match the selected filters.</td></tr>';
    return;
  }

  tbody.innerHTML = borrowings.map((b) => {
    const badgeClass = b.is_overdue ? 'overdue' : b.status;
    const badgeText = b.is_overdue ? 'Overdue' : b.status;
    return `
      <tr>
        <td><strong>${escapeHtml(b.reference_code || '#' + b.id)}</strong></td>
        <td>${escapeHtml(b.borrower_name)}<br /><small class="muted">${escapeHtml(b.borrower_email)}</small></td>
        <td>${escapeHtml(b.item_name)}<br /><small class="muted">${escapeHtml(b.item_code)}</small></td>
        <td>${b.quantity}</td>
        <td><small>${escapeHtml(formatDateTime(b.borrow_at))}</small></td>
        <td><small>${escapeHtml(formatDateTime(b.return_at))}</small></td>
        <td><small>${escapeHtml(formatDateTime(b.actual_return_at))}</small></td>
        <td><span class="badge ${escapeHtml(badgeClass)}">${escapeHtml(badgeText)}</span></td>
      </tr>
    `;
  }).join('');
}
