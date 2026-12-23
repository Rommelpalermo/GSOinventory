import {
  apiRequest,
  closeModal,
  escapeHtml,
  formatDateTime,
  isManager,
  refreshIcons,
  showToast,
  state,
} from './api.js';
import { initAuth, syncUserBadges } from './auth.js';
import { initCatalog, loadCatalog } from './catalog.js';
import { initBorrowings, loadBorrowings, loadRequestFormItems } from './borrowings.js';
import { initUsers, loadUsers } from './users.js';
import { initReports, loadReports } from './reports.js';
import { initNotifications, loadNotifications, updateUnreadIndicators } from './notifications.js';
import { initAudit, loadAuditLogs } from './audit.js';
import { initPurchaseOrders, loadPurchaseOrders } from './purchaseOrders.js';

const VIEW_TITLES = {
  dashboard: 'Dashboard',
  catalog: 'Equipment Catalog',
  borrowings: 'Borrowing & Returns',
  request: 'Request Equipment',
  purchaseOrders: 'Purchase Orders',
  users: 'Manage Users',
  reports: 'Inventory Reports',
  audit: 'Audit Trail',
  notifications: 'Notifications & Email',
  settings: 'Account Settings',
};

function toggleMobileSidebar(open) {
  document.getElementById('sidebar').classList.toggle('open', open);
  document.getElementById('sidebarBackdrop').hidden = !open;
}

function applyRoleNavigation(user) {
  const role = user.role;
  document.querySelectorAll('#navList .nav-item').forEach((link) => {
    const allowed = (link.dataset.roles || '').split(',');
    link.hidden = !allowed.includes(role);
  });

  document.getElementById('navCatalogLabel').textContent = isManager() ? 'Manage Inventory' : 'Browse Equipment';
  document.getElementById('navBorrowingsLabel').textContent = isManager() ? 'Borrowings & Returns' : 'My Borrowings';
}

async function navigate(view, options = {}) {
  const allowedLink = document.querySelector(`#navList .nav-item[data-view="${view}"]`);
  if (allowedLink && allowedLink.hidden) {
    view = 'dashboard';
  }

  state.currentView = view;
  document.querySelectorAll('.view').forEach((section) => {
    section.hidden = section.id !== `view-${view}`;
  });
  document.querySelectorAll('#navList .nav-item').forEach((link) => {
    link.classList.toggle('active', link.dataset.view === view);
  });
  document.getElementById('topbarTitle').textContent = VIEW_TITLES[view] || 'Dashboard';
  toggleMobileSidebar(false);

  if (view === 'dashboard') await loadDashboard();
  else if (view === 'catalog') await loadCatalog();
  else if (view === 'borrowings') await loadBorrowings();
  else if (view === 'request') await loadRequestFormItems(options.preselectItemId || null);
  else if (view === 'purchaseOrders') await loadPurchaseOrders();
  else if (view === 'users') await loadUsers();
  else if (view === 'reports') await loadReports();
  else if (view === 'audit') await loadAuditLogs();
  else if (view === 'notifications') await loadNotifications();

  window.scrollTo({ top: 0, behavior: 'smooth' });
}

async function loadDashboard() {
  if (!state.user) return;
  const firstName = (state.user.name || 'User').split(' ')[0];
  const manager = isManager();

  document.getElementById('dashboardGreeting').textContent = `Welcome back, ${firstName}`;
  document.getElementById('dashboardSubtext').textContent = manager
    ? 'Live overview of Trimex GSO inventory stock, pending requests, returns, and alerts.'
    : 'Browse available GSO equipment and keep track of your borrowing requests and return deadlines.';

  try {
    const [dashRes, notifRes] = await Promise.all([
      apiRequest('dashboard'),
      apiRequest('notifications'),
    ]);

    updateUnreadIndicators(notifRes.unreadCount || 0);
    const s = dashRes.stats;
    const statsGrid = document.getElementById('dashboardStats');

    if (manager) {
      statsGrid.innerHTML = `
        <article class="stat-card"><div><p>Available Units</p><strong>${s.availableUnits}</strong></div><span class="stat-icon green"><i data-lucide="package-check"></i></span></article>
        <article class="stat-card"><div><p>Pending Requests</p><strong>${s.pendingCount}</strong></div><span class="stat-icon amber"><i data-lucide="clock"></i></span></article>
        <article class="stat-card"><div><p>Active Borrowings</p><strong>${s.activeCount}</strong></div><span class="stat-icon blue"><i data-lucide="clipboard-list"></i></span></article>
        <article class="stat-card"><div><p>Overdue Items</p><strong>${s.overdueCount}</strong></div><span class="stat-icon red"><i data-lucide="triangle-alert"></i></span></article>
        <article class="stat-card"><div><p>Returned Total</p><strong>${s.returnedCount}</strong></div><span class="stat-icon green"><i data-lucide="circle-check"></i></span></article>
        <article class="stat-card"><div><p>Low Stock / Obsolete</p><strong>${s.lowStockCount} / ${s.obsoleteCount}</strong></div><span class="stat-icon purple"><i data-lucide="archive"></i></span></article>
      `;
    } else {
      statsGrid.innerHTML = `
        <article class="stat-card"><div><p>Available Equipment Units</p><strong>${s.availableUnits}</strong></div><span class="stat-icon green"><i data-lucide="package"></i></span></article>
        <article class="stat-card"><div><p>My Pending Requests</p><strong>${s.pendingCount}</strong></div><span class="stat-icon amber"><i data-lucide="clock"></i></span></article>
        <article class="stat-card"><div><p>My Active Borrowings</p><strong>${s.activeCount}</strong></div><span class="stat-icon blue"><i data-lucide="clipboard-list"></i></span></article>
        <article class="stat-card"><div><p>Overdue Returns</p><strong>${s.overdueCount}</strong></div><span class="stat-icon red"><i data-lucide="triangle-alert"></i></span></article>
        <article class="stat-card"><div><p>Completed Returns</p><strong>${s.returnedCount}</strong></div><span class="stat-icon green"><i data-lucide="circle-check"></i></span></article>
      `;
    }
    refreshIcons(statsGrid);

    // Recent borrowings list
    const recentContainer = document.getElementById('dashRecentBorrowings');
    const recent = dashRes.recentBorrowings || [];
    recentContainer.innerHTML = recent.length
      ? recent.map((r) => {
        const badgeClass = r.is_overdue ? 'overdue' : r.status;
        const badgeLabel = r.is_overdue ? 'Overdue' : r.status;
        return `
          <div class="list-row">
            <div>
              <strong>${escapeHtml(r.item_name)} &times; ${r.quantity}</strong>
              <small>${escapeHtml(r.reference_code || '#' + r.id)} &bull; ${escapeHtml(r.borrower_name)} &bull; Due ${escapeHtml(formatDateTime(r.return_at))}</small>
            </div>
            <span class="badge ${escapeHtml(badgeClass)}">${escapeHtml(badgeLabel)}</span>
          </div>
        `;
      }).join('')
      : '<p class="muted" style="padding:12px 4px;">No borrowing activity recorded yet.</p>';

    // Right side panel: Low stock for managers, recent notifications for students/faculty
    const sideList = document.getElementById('dashSideList');
    if (manager) {
      document.getElementById('dashSideTitle').textContent = 'Low-Stock & Reorder Alerts';
      document.getElementById('dashSideSub').textContent = 'Active items at or below reorder threshold';
      document.getElementById('dashSideAction').dataset.goto = 'catalog';
      const lowItems = dashRes.lowStockItems || [];
      sideList.innerHTML = lowItems.length
        ? lowItems.map((i) => `
          <div class="list-row">
            <div>
              <strong>${escapeHtml(i.item_name)}</strong>
              <small>${escapeHtml(i.item_code)} &bull; ${escapeHtml(i.location_name)}</small>
            </div>
            <span class="badge warning">${i.quantity_available} / min ${i.reorder_level}</span>
          </div>
        `).join('')
        : '<p class="muted" style="padding:12px 4px;">All active items are well stocked.</p>';
    } else {
      document.getElementById('dashSideTitle').textContent = 'Recent Notifications';
      document.getElementById('dashSideSub').textContent = 'Updates on your requests and returns';
      document.getElementById('dashSideAction').dataset.goto = 'notifications';
      const notifs = (notifRes.notifications || []).slice(0, 5);
      sideList.innerHTML = notifs.length
        ? notifs.map((n) => `
          <div class="list-row">
            <div>
              <strong>${escapeHtml(n.title)}</strong>
              <small>${escapeHtml(n.message)}</small>
            </div>
            <span class="badge ${escapeHtml(n.type)}">${escapeHtml(n.type)}</span>
          </div>
        `).join('')
        : '<p class="muted" style="padding:12px 4px;">No notifications yet.</p>';
    }
  } catch (err) {
    showToast(err.message, true);
  }
}

function enterApp(user) {
  state.user = user;
  document.getElementById('authScreen').hidden = true;
  document.getElementById('appShell').hidden = false;
  syncUserBadges(user);
  applyRoleNavigation(user);
  navigate('dashboard');
}

function exitApp() {
  document.getElementById('appShell').hidden = true;
  document.getElementById('authScreen').hidden = false;
}

function bindGlobalNavigation() {
  document.querySelectorAll('#navList .nav-item').forEach((link) => {
    link.addEventListener('click', (event) => {
      event.preventDefault();
      navigate(link.dataset.view);
    });
  });

  document.addEventListener('click', (event) => {
    const gotoBtn = event.target.closest('[data-goto]');
    if (gotoBtn) {
      navigate(gotoBtn.dataset.goto);
      return;
    }

    const closeBtn = event.target.closest('[data-close-modal]');
    if (closeBtn) {
      closeModal(closeBtn.dataset.closeModal);
      return;
    }

    if (event.target.classList.contains('modal-backdrop')) {
      event.target.hidden = true;
    }
  });

  document.getElementById('menuToggle').addEventListener('click', () => toggleMobileSidebar(true));
  document.getElementById('sidebarClose').addEventListener('click', () => toggleMobileSidebar(false));
  document.getElementById('sidebarBackdrop').addEventListener('click', () => toggleMobileSidebar(false));
  document.getElementById('topbarNotifBtn').addEventListener('click', () => navigate('notifications'));
  document.getElementById('topbarProfileBtn').addEventListener('click', () => navigate('settings'));
}

async function bootstrap() {
  refreshIcons();
  bindGlobalNavigation();

  initAuth({
    onAuthenticated: enterApp,
    onSignedOut: exitApp,
  });

  initCatalog({
    onRequestBorrowItem: (itemId) => navigate('request', { preselectItemId: itemId }),
  });

  initBorrowings({
    onChanged: async () => {
      try {
        const res = await apiRequest('notifications');
        updateUnreadIndicators(res.unreadCount || 0);
      } catch {
        // Ignore badge refresh errors
      }
    },
  });

  initUsers();
  initReports();
  initAudit();
  initPurchaseOrders();
  initNotifications();

  try {
    const me = await apiRequest('me');
    if (me.user) {
      enterApp(me.user);
      return;
    }
  } catch {
    // Stay on auth screen if not logged in
  }
  exitApp();
}

bootstrap();
