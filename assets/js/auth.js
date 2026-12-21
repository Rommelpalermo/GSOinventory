import { apiRequest, showToast, state } from './api.js';

export function initAuth({ onAuthenticated, onSignedOut }) {
  const loginForm = document.getElementById('loginForm');
  const registerForm = document.getElementById('registerForm');
  const loginError = document.getElementById('loginError');
  const registerError = document.getElementById('registerError');

  // Switch between Login and Public Registration tabs
  document.querySelectorAll('[data-auth-tab]').forEach((btn) => {
    btn.addEventListener('click', () => {
      const target = btn.dataset.authTab;
      document.querySelectorAll('[data-auth-tab]').forEach((b) => b.classList.toggle('active', b === btn));
      loginForm.hidden = target !== 'login';
      registerForm.hidden = target !== 'register';
      loginError.hidden = true;
      registerError.hidden = true;
    });
  });

  // Quick demo login chips
  document.querySelectorAll('.demo-chip').forEach((chip) => {
    chip.addEventListener('click', () => {
      document.querySelector('[data-auth-tab="login"]').click();
      document.getElementById('loginIdentity').value = chip.dataset.email;
      document.getElementById('loginPassword').value = 'dikoalam';
      loginForm.requestSubmit();
    });
  });

  loginForm.addEventListener('submit', async (event) => {
    event.preventDefault();
    loginError.hidden = true;
    try {
      const res = await apiRequest('login', {
        method: 'POST',
        body: {
          identity: document.getElementById('loginIdentity').value.trim(),
          password: document.getElementById('loginPassword').value,
        },
      });
      loginForm.reset();
      state.user = res.user;
      onAuthenticated(res.user);
      showToast(`Signed in as ${res.user.name}`);
    } catch (err) {
      loginError.textContent = err.message;
      loginError.hidden = false;
    }
  });

  registerForm.addEventListener('submit', async (event) => {
    event.preventDefault();
    registerError.hidden = true;
    const password = document.getElementById('regPassword').value;
    const confirmPassword = document.getElementById('regConfirmPassword').value;
    if (password !== confirmPassword) {
      registerError.textContent = 'Passwords do not match.';
      registerError.hidden = false;
      return;
    }

    try {
      const res = await apiRequest('register', {
        method: 'POST',
        body: {
          name: document.getElementById('regName').value.trim(),
          role: document.getElementById('regRole').value,
          employeeId: document.getElementById('regEmployeeId').value.trim(),
          contactNumber: document.getElementById('regContact').value.trim(),
          email: document.getElementById('regEmail').value.trim(),
          department: document.getElementById('regDepartment').value.trim(),
          password,
        },
      });
      registerForm.reset();
      state.user = res.user;
      onAuthenticated(res.user);
      showToast('Account registered! Welcome to Trimex GSO Inventory.');
    } catch (err) {
      registerError.textContent = err.message;
      registerError.hidden = false;
    }
  });

  document.getElementById('signOutBtn').addEventListener('click', async () => {
    try {
      await apiRequest('logout', { method: 'POST' });
    } catch {
      // Ignore network error on logout
    }
    state.user = null;
    onSignedOut();
    showToast('Signed out successfully.');
  });

  // Account settings forms
  document.getElementById('profileSettingsForm').addEventListener('submit', async (event) => {
    event.preventDefault();
    try {
      const res = await apiRequest('update-profile', {
        method: 'POST',
        body: {
          name: document.getElementById('setProfileName').value.trim(),
          employeeId: document.getElementById('setProfileId').value.trim(),
          contactNumber: document.getElementById('setProfileContact').value.trim(),
          department: document.getElementById('setProfileDepartment').value.trim(),
        },
      });
      state.user = res.user;
      syncUserBadges(res.user);
      showToast(res.message);
    } catch (err) {
      showToast(err.message, true);
    }
  });

  document.getElementById('passwordSettingsForm').addEventListener('submit', async (event) => {
    event.preventDefault();
    const newPassword = document.getElementById('setNewPassword').value;
    const confirmPassword = document.getElementById('setConfirmPassword').value;
    if (newPassword !== confirmPassword) {
      showToast('New password and confirmation do not match.', true);
      return;
    }
    try {
      const res = await apiRequest('change-password', {
        method: 'POST',
        body: {
          currentPassword: document.getElementById('setCurrentPassword').value,
          newPassword,
        },
      });
      event.currentTarget.reset();
      showToast(res.message);
    } catch (err) {
      showToast(err.message, true);
    }
  });
}

export function syncUserBadges(user) {
  if (!user) return;
  const initial = (user.name || 'U').trim().charAt(0).toUpperCase();
  const roleMap = {
    admin: 'GSO Admin',
    staff: 'GSO Staff',
    faculty: 'Faculty Member',
    student: 'Student',
  };
  const roleLabel = roleMap[user.role] || user.role;

  document.getElementById('sidebarAvatar').textContent = initial;
  document.getElementById('sidebarUserName').textContent = user.name;
  document.getElementById('sidebarUserRole').textContent = roleLabel;
  document.getElementById('topbarAvatar').textContent = initial;
  document.getElementById('topbarUserName').textContent = user.name;
  document.getElementById('topbarUserRole').textContent = roleLabel;

  // Populate settings form
  document.getElementById('setProfileName').value = user.name || '';
  document.getElementById('setProfileEmail').value = user.email || '';
  document.getElementById('setProfileId').value = user.employee_id || '';
  document.getElementById('setProfileContact').value = user.contact_number || '';
  document.getElementById('setProfileDepartment').value = user.department || '';
}
