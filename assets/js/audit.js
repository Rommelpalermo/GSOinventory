import { apiRequest, escapeHtml, formatDateTime, isAdmin, refreshIcons, showToast } from './api.js';

function getAuditFilters() {
  return {
    q: document.getElementById('auditSearch').value.trim(),
    module: document.getElementById('auditModuleFilter').value,
    role: document.getElementById('auditRoleFilter').value,
    from: document.getElementById('auditDateFrom').value,
    to: document.getElementById('auditDateTo').value,
  };
}

function updateExportLink() {
  const link = document.getElementById('auditExportCsvBtn');
  if (!link) return;
  const params = new URLSearchParams({ action: 'audit-logs-csv' });
  Object.entries(getAuditFilters()).forEach(([k, v]) => {
    if (v && v !== 'all') params.set(k, v);
  });
  link.href = `api.php?${params.toString()}`;
}

export function initAudit() {
  let searchTimer;
  document.getElementById('auditSearch').addEventListener('input', () => {
    clearTimeout(searchTimer);
    searchTimer = setTimeout(loadAuditLogs, 200);
  });
  document.getElementById('auditModuleFilter').addEventListener('change', loadAuditLogs);
  document.getElementById('auditRoleFilter').addEventListener('change', loadAuditLogs);
  document.getElementById('applyAuditFiltersBtn').addEventListener('click', loadAuditLogs);
  document.getElementById('refreshAuditBtn').addEventListener('click', loadAuditLogs);
}

export async function loadAuditLogs() {
  if (!isAdmin()) return;
  updateExportLink();

  try {
    const res = await apiRequest('audit-logs', { query: getAuditFilters() });
    renderAuditStats(res.stats || {});
    renderAuditTable(res.logs || []);
  } catch (err) {
    showToast(err.message, true);
  }
}

function renderAuditStats(s) {
  const grid = document.getElementById('auditStatsGrid');
  grid.innerHTML = `
    <article class="stat-card"><div><p>Total Audit Events</p><strong>${s.total || 0}</strong></div><span class="stat-icon green"><i data-lucide="scroll-text"></i></span></article>
    <article class="stat-card"><div><p>Events Today</p><strong>${s.today || 0}</strong></div><span class="stat-icon blue"><i data-lucide="activity"></i></span></article>
    <article class="stat-card"><div><p>Inventory Changes</p><strong>${s.inventory || 0}</strong></div><span class="stat-icon purple"><i data-lucide="boxes"></i></span></article>
    <article class="stat-card"><div><p>Borrowing Actions</p><strong>${s.borrowings || 0}</strong></div><span class="stat-icon amber"><i data-lucide="clipboard-list"></i></span></article>
  `;
  refreshIcons(grid);
}

function actionBadgeTone(action) {
  const a = String(action || '').toUpperCase();
  if (a.includes('DELETE') || a.includes('REJECT') || a.includes('FAILED')) return 'danger';
  if (a.includes('CREATE') || a.includes('RETURN') || a.includes('REGISTER') || a.includes('APPROVE') || a.includes('RESTORE')) return 'success';
  if (a.includes('OBSOLETE') || a.includes('REMIND') || a.includes('CANCEL')) return 'warning';
  return 'info';
}

function renderAuditTable(logs) {
  const tbody = document.getElementById('auditTableBody');
  const empty = document.getElementById('auditEmpty');
  document.getElementById('auditCountCaption').textContent = `Showing ${logs.length} event(s)`;

  if (!logs.length) {
    tbody.innerHTML = '';
    empty.hidden = false;
    refreshIcons(empty);
    return;
  }

  empty.hidden = true;
  tbody.innerHTML = logs.map((row) => {
    const tone = actionBadgeTone(row.action);
    return `
      <tr>
        <td><small>${escapeHtml(formatDateTime(row.created_at))}</small></td>
        <td>
          <strong>${escapeHtml(row.actor_name)}</strong>
          <span class="badge ${escapeHtml(row.actor_role)}">${escapeHtml(row.actor_role)}</span>
          ${row.actor_email ? `<br /><small class="muted">${escapeHtml(row.actor_email)}</small>` : ''}
        </td>
        <td><span class="badge module-pill">${escapeHtml(row.module)}</span></td>
        <td><span class="badge ${tone}">${escapeHtml(row.action)}</span></td>
        <td>${row.entity_id ? `<code>${escapeHtml(row.entity_id)}</code>` : '<span class="muted">—</span>'}</td>
        <td>${escapeHtml(row.description)}</td>
        <td><code>${escapeHtml(row.ip_address || '—')}</code></td>
      </tr>
    `;
  }).join('');
}
