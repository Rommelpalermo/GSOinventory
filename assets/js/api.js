export const state = {
  user: null,
  currentView: 'dashboard',
  items: [],
  categories: [],
  borrowings: [],
  users: [],
  emailLogs: [],
};

let toastTimer;

export function isManager() {
  return state.user && (state.user.role === 'admin' || state.user.role === 'staff');
}

export function isAdmin() {
  return state.user && state.user.role === 'admin';
}

export function escapeHtml(value) {
  return String(value ?? '')
    .replaceAll('&', '&amp;')
    .replaceAll('<', '&lt;')
    .replaceAll('>', '&gt;')
    .replaceAll('"', '&quot;')
    .replaceAll("'", '&#39;');
}

export function formatDateTime(value) {
  if (!value) return '—';
  const normalized = String(value).replace(' ', 'T');
  const date = new Date(normalized);
  if (Number.isNaN(date.getTime())) return String(value);
  return date.toLocaleString('en-US', {
    month: 'short',
    day: 'numeric',
    year: 'numeric',
    hour: 'numeric',
    minute: '2-digit',
  });
}

export function showToast(message, isError = false) {
  const toast = document.getElementById('toast');
  if (!toast) return;
  toast.textContent = message;
  toast.classList.toggle('error', Boolean(isError));
  toast.classList.add('visible');
  clearTimeout(toastTimer);
  toastTimer = setTimeout(() => toast.classList.remove('visible'), 3400);
}

export function refreshIcons(root) {
  if (window.lucide && typeof window.lucide.createIcons === 'function') {
    window.lucide.createIcons(root ? { nodes: [root] } : undefined);
  }
}

export function openModal(id) {
  const el = document.getElementById(id);
  if (el) el.hidden = false;
}

export function closeModal(id) {
  const el = document.getElementById(id);
  if (el) el.hidden = true;
}

export async function apiRequest(action, { method = 'GET', body = null, query = {} } = {}) {
  const params = new URLSearchParams({ action });
  Object.entries(query).forEach(([k, v]) => {
    if (v !== undefined && v !== null && v !== '') {
      params.set(k, String(v));
    }
  });

  const options = {
    method,
    credentials: 'same-origin',
    headers: {},
  };

  if (body !== null) {
    options.headers['Content-Type'] = 'application/json';
    options.body = JSON.stringify(body);
  }

  let response;
  try {
    response = await fetch(`api.php?${params.toString()}`, options);
  } catch {
    throw new Error(
      'Cannot reach the backend server. Make sure Apache and MySQL are running in XAMPP and open http://localhost/GSO/GSO2/GSOinventory/.'
    );
  }

  const rawText = await response.text();
  if (rawText.trimStart().startsWith('<?php')) {
    throw new Error(
      'PHP is not executing on this URL. Open the app via XAMPP Apache at http://localhost/GSO/GSO2/GSOinventory/.'
    );
  }

  let data;
  try {
    data = JSON.parse(rawText);
  } catch {
    data = { ok: false, message: 'Invalid server response.' };
  }

  if (!response.ok || !data.ok) {
    const error = new Error(data.message || `Request failed (${response.status})`);
    error.status = response.status;
    error.data = data;
    throw error;
  }

  return data;
}
