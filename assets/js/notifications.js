import {
  apiRequest,
  escapeHtml,
  formatDateTime,
  isAdmin,
  openModal,
  refreshIcons,
  showToast,
  state,
} from './api.js';

export function initNotifications() {
  // Subtabs (Inbox / Email Logs / SMTP Settings)
  document.querySelectorAll('#notifSubtabs .subtab').forEach((tab) => {
    tab.addEventListener('click', () => {
      const target = tab.dataset.ntab;
      document.querySelectorAll('#notifSubtabs .subtab').forEach((t) => t.classList.toggle('active', t === tab));
      document.getElementById('ntab-inbox').hidden = target !== 'inbox';
      document.getElementById('ntab-emailLogs').hidden = target !== 'emailLogs';
      document.getElementById('ntab-smtp').hidden = target !== 'smtp';

      if (target === 'emailLogs') loadEmailLogs();
      if (target === 'smtp') loadSmtpSettings();
    });
  });

  document.getElementById('markAllReadBtn').addEventListener('click', async () => {
    try {
      await apiRequest('notifications-read', { method: 'POST', body: {} });
      await loadNotifications();
      showToast('All notifications marked as read.');
    } catch (err) {
      showToast(err.message, true);
    }
  });

  document.getElementById('notificationsList').addEventListener('click', async (event) => {
    const btn = event.target.closest('button[data-mark-read]');
    if (!btn) return;
    try {
      await apiRequest('notifications-read', { method: 'POST', body: { id: Number(btn.dataset.markRead) } });
      await loadNotifications();
    } catch (err) {
      showToast(err.message, true);
    }
  });

  document.getElementById('refreshEmailLogsBtn').addEventListener('click', loadEmailLogs);

  document.getElementById('emailLogsBody').addEventListener('click', (event) => {
    const btn = event.target.closest('button[data-preview-email]');
    if (!btn) return;
    const id = Number(btn.dataset.previewEmail);
    const log = state.emailLogs.find((l) => Number(l.id) === id);
    if (!log) return;

    document.getElementById('emailPreviewSubject').textContent = log.subject;
    document.getElementById('emailPreviewMeta').textContent =
      `To: ${log.recipient_name || ''} <${log.recipient_email}> • ${formatDateTime(log.created_at)} • Status: ${log.status}`;
    const frame = document.getElementById('emailPreviewFrame');
    frame.srcdoc = log.body_html;
    openModal('emailPreviewModal');
  });

  document.getElementById('smtpSettingsForm').addEventListener('submit', async (event) => {
    event.preventDefault();
    try {
      const res = await apiRequest('smtp-settings', {
        method: 'POST',
        body: {
          smtp_enabled: document.getElementById('smtpEnabled').checked,
          smtp_host: document.getElementById('smtpHost').value.trim(),
          smtp_port: Number(document.getElementById('smtpPort').value) || 587,
          smtp_encryption: document.getElementById('smtpEncryption').value,
          smtp_from_email: document.getElementById('smtpFromEmail').value.trim(),
          smtp_from_name: document.getElementById('smtpFromName').value.trim(),
          smtp_username: document.getElementById('smtpUsername').value.trim(),
          smtp_password: document.getElementById('smtpPassword').value,
        },
      });
      document.getElementById('smtpPassword').value = '';
      showToast(res.message);
    } catch (err) {
      showToast(err.message, true);
    }
  });

  document.getElementById('smtpTestForm').addEventListener('submit', async (event) => {
    event.preventDefault();
    const email = document.getElementById('smtpTestEmail').value.trim();
    try {
      const res = await apiRequest('smtp-test', { method: 'POST', body: { email } });
      showToast(res.message);
    } catch (err) {
      showToast(err.message, true);
    }
  });
}

export async function loadNotifications() {
  const admin = isAdmin();
  document.querySelectorAll('#notifSubtabs [data-admin-only="true"]').forEach((el) => {
    el.hidden = !admin;
  });

  if (!admin) {
    document.querySelector('#notifSubtabs [data-ntab="inbox"]').classList.add('active');
    document.getElementById('ntab-inbox').hidden = false;
    document.getElementById('ntab-emailLogs').hidden = true;
    document.getElementById('ntab-smtp').hidden = true;
  }

  try {
    const res = await apiRequest('notifications');
    updateUnreadIndicators(res.unreadCount || 0);
    renderNotificationsList(res.notifications || []);
  } catch (err) {
    showToast(err.message, true);
  }
}

export function updateUnreadIndicators(unreadCount) {
  const badge = document.getElementById('navUnreadBadge');
  const dot = document.getElementById('topbarNotifDot');
  badge.hidden = unreadCount < 1;
  badge.textContent = String(unreadCount);
  dot.hidden = unreadCount < 1;
}

function renderNotificationsList(items) {
  const list = document.getElementById('notificationsList');
  if (!items.length) {
    list.innerHTML = '<div class="empty-state"><i data-lucide="bell-off"></i><h3>All caught up</h3><p>No notifications yet.</p></div>';
    refreshIcons(list);
    return;
  }

  list.innerHTML = items.map((n) => `
    <article class="notif-item ${n.is_read ? '' : 'unread'}">
      <div>
        <h4>${escapeHtml(n.title)} <span class="badge ${escapeHtml(n.type)}">${escapeHtml(n.type)}</span></h4>
        <p>${escapeHtml(n.message)}</p>
        <time>${escapeHtml(formatDateTime(n.created_at))}</time>
      </div>
      ${!n.is_read
        ? `<button class="btn btn-ghost btn-sm" type="button" data-mark-read="${n.id}">Mark read</button>`
        : '<span class="muted">Read</span>'}
    </article>
  `).join('');
}

async function loadEmailLogs() {
  if (!isAdmin()) return;
  try {
    const res = await apiRequest('email-logs');
    state.emailLogs = res.logs || [];
    const tbody = document.getElementById('emailLogsBody');
    if (!state.emailLogs.length) {
      tbody.innerHTML = '<tr><td colspan="6" class="muted">No emails have been sent or logged yet.</td></tr>';
      return;
    }
    tbody.innerHTML = state.emailLogs.map((log) => `
      <tr>
        <td><small>${escapeHtml(formatDateTime(log.created_at))}</small></td>
        <td><strong>${escapeHtml(log.recipient_name || 'User')}</strong><br /><small class="muted">${escapeHtml(log.recipient_email)}</small></td>
        <td>${escapeHtml(log.subject)}${log.error_message ? `<br /><small style="color:var(--red);">${escapeHtml(log.error_message)}</small>` : ''}</td>
        <td><code>${escapeHtml(log.delivery_method)}</code></td>
        <td><span class="badge ${escapeHtml(log.status)}">${escapeHtml(log.status)}</span></td>
        <td class="text-right"><button class="btn btn-secondary btn-sm" type="button" data-preview-email="${log.id}">Preview</button></td>
      </tr>
    `).join('');
  } catch (err) {
    showToast(err.message, true);
  }
}

async function loadSmtpSettings() {
  if (!isAdmin()) return;
  try {
    const res = await apiRequest('smtp-settings');
    const s = res.settings;
    document.getElementById('smtpEnabled').checked = Boolean(s.smtp_enabled);
    document.getElementById('smtpHost').value = s.smtp_host || '';
    document.getElementById('smtpPort').value = s.smtp_port || 587;
    document.getElementById('smtpEncryption').value = s.smtp_encryption || 'tls';
    document.getElementById('smtpFromEmail').value = s.smtp_from_email || '';
    document.getElementById('smtpFromName').value = s.smtp_from_name || '';
    document.getElementById('smtpUsername').value = s.smtp_username || '';
    document.getElementById('smtpPassword').placeholder = s.has_password ? 'Saved (leave blank to keep)' : 'Enter SMTP / App Password';
    if (state.user) {
      document.getElementById('smtpTestEmail').value = state.user.email || '';
    }
  } catch (err) {
    showToast(err.message, true);
  }
}
