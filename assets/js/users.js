import {
  apiRequest,
  closeModal,
  escapeHtml,
  isAdmin,
  openModal,
  refreshIcons,
  showToast,
  state,
} from './api.js';

export function initUsers() {
  let searchTimer;
  document.getElementById('usersSearch').addEventListener('input', () => {
    clearTimeout(searchTimer);
    searchTimer = setTimeout(loadUsers, 180);
  });
  document.getElementById('usersRoleFilter').addEventListener('change', loadUsers);
  document.getElementById('usersStatusFilter').addEventListener('change', loadUsers);

  document.getElementById('openAddUserBtn').addEventListener('click', () => openUserModal(null));

  document.getElementById('userForm').addEventListener('submit', async (event) => {
    event.preventDefault();
    const editId = document.getElementById('userEditId').value;
    const password = document.getElementById('userPassword').value;

    if (!editId && password.length < 8) {
      showToast('Password must be at least 8 characters.', true);
      return;
    }

    const payload = {
      name: document.getElementById('userName').value.trim(),
      employeeId: document.getElementById('userEmployeeId').value.trim().toUpperCase(),
      email: document.getElementById('userEmail').value.trim(),
      role: document.getElementById('userRole').value,
      status: document.getElementById('userStatus').value,
      department: document.getElementById('userDepartment').value.trim(),
      contactNumber: document.getElementById('userContact').value.trim(),
      password,
    };

    try {
      const res = editId
        ? await apiRequest('users-update', { method: 'POST', body: { id: Number(editId), ...payload } })
        : await apiRequest('users-create', { method: 'POST', body: payload });
      closeModal('userModal');
      showToast(res.message);
      await loadUsers();
    } catch (err) {
      showToast(err.message, true);
    }
  });

  document.getElementById('usersTableBody').addEventListener('click', async (event) => {
    const btn = event.target.closest('button[data-uaction]');
    if (!btn) return;
    const id = Number(btn.dataset.id);
    const action = btn.dataset.uaction;
    const user = state.users.find((u) => Number(u.id) === id);
    if (!user) return;

    if (action === 'edit') {
      openUserModal(user);
      return;
    }

    if (action === 'delete') {
      if (!window.confirm(`Permanently delete account for "${user.name}" (${user.email})?`)) return;
      try {
        const res = await apiRequest('users-delete', { method: 'POST', body: { id } });
        showToast(res.message);
        await loadUsers();
      } catch (err) {
        showToast(err.message, true);
      }
    }
  });
}

function openUserModal(user) {
  const isEdit = Boolean(user);
  document.getElementById('userModalTitle').textContent = isEdit ? 'Edit User Account' : 'Add User Account';
  document.getElementById('userEditId').value = isEdit ? user.id : '';
  document.getElementById('userName').value = isEdit ? user.name : '';
  document.getElementById('userEmployeeId').value = isEdit ? (user.employee_id || '') : '';
  document.getElementById('userEmail').value = isEdit ? user.email : '';
  document.getElementById('userRole').value = isEdit ? user.role : 'staff';
  document.getElementById('userStatus').value = isEdit ? user.status : 'active';
  document.getElementById('userDepartment').value = isEdit ? (user.department || '') : '';
  document.getElementById('userContact').value = isEdit ? (user.contact_number || '') : '';
  document.getElementById('userPassword').value = '';
  document.getElementById('userPassword').required = !isEdit;
  document.getElementById('userPasswordLabel').textContent = isEdit
    ? 'New Password (leave blank to keep current)'
    : 'Password *';
  openModal('userModal');
}

export async function loadUsers() {
  if (!isAdmin()) return;
  const q = document.getElementById('usersSearch').value.trim();
  const role = document.getElementById('usersRoleFilter').value;
  const status = document.getElementById('usersStatusFilter').value;

  try {
    const res = await apiRequest('users', { query: { q, role, status } });
    state.users = res.users || [];
    renderUsersTable(state.users);
  } catch (err) {
    showToast(err.message, true);
  }
}

function renderUsersTable(users) {
  const tbody = document.getElementById('usersTableBody');
  const empty = document.getElementById('usersEmpty');
  const selfId = state.user ? Number(state.user.id) : 0;

  if (!users.length) {
    tbody.innerHTML = '';
    empty.hidden = false;
    refreshIcons(empty);
    return;
  }

  empty.hidden = true;
  tbody.innerHTML = users.map((u) => {
    const isSelf = Number(u.id) === selfId;
    return `
      <tr>
        <td>
          <strong>${escapeHtml(u.name)}</strong> ${isSelf ? '<span class="badge info">You</span>' : ''}
          <br /><small class="muted">${escapeHtml(u.email)}</small>
        </td>
        <td><code>${escapeHtml(u.employee_id || '—')}</code></td>
        <td><span class="badge ${escapeHtml(u.role)}">${escapeHtml(u.role)}</span></td>
        <td>${escapeHtml(u.department || '—')}</td>
        <td>${escapeHtml(u.contact_number || '—')}</td>
        <td><span class="badge ${escapeHtml(u.status)}">${escapeHtml(u.status)}</span></td>
        <td class="text-right">
          <div class="table-actions">
            <button class="btn btn-secondary btn-sm" type="button" data-uaction="edit" data-id="${u.id}">Edit</button>
            ${!isSelf ? `<button class="btn btn-danger btn-sm" type="button" data-uaction="delete" data-id="${u.id}">Delete</button>` : ''}
          </div>
        </td>
      </tr>
    `;
  }).join('');
}
