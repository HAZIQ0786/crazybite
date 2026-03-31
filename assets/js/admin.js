/**
 * Crazy Bite — Admin Panel JavaScript
 */

'use strict';

/* ── Dark theme toggle ─────────────────────────────── */
(function () {
    const root      = document.documentElement;
    const toggleBtn = document.getElementById('themeToggle');
    const themeIcon = document.getElementById('themeIcon');

    function applyTheme(dark) {
        root.setAttribute('data-theme', dark ? 'dark' : 'light');
        if (themeIcon) themeIcon.className = dark ? 'fa-solid fa-sun' : 'fa-solid fa-moon';
        try { localStorage.setItem('cb_theme', dark ? 'dark' : 'light'); } catch(e) {}
    }

    const saved = (() => { try { return localStorage.getItem('cb_theme'); } catch(e) { return null; } })();
    const prefersDark = window.matchMedia && window.matchMedia('(prefers-color-scheme: dark)').matches;
    applyTheme(saved ? saved === 'dark' : prefersDark);

    if (toggleBtn) {
        toggleBtn.addEventListener('click', function () {
            applyTheme(root.getAttribute('data-theme') !== 'dark');
        });
    }
})();

/* ── Sidebar mobile toggle ──────────────────────────── */
const sidebarToggle = document.getElementById('sidebarToggle');
const sidebar       = document.getElementById('adminSidebar');

if (sidebarToggle && sidebar) {
    sidebarToggle.addEventListener('click', () => {
        sidebar.classList.toggle('open');
    });
    // Close on outside click (mobile)
    document.addEventListener('click', e => {
        if (window.innerWidth < 768 &&
            !sidebar.contains(e.target) &&
            !sidebarToggle.contains(e.target)) {
            sidebar.classList.remove('open');
        }
    });
}

/* ── Bootstrap tooltips ─────────────────────────────── */
document.querySelectorAll('[data-bs-toggle="tooltip"]').forEach(el => {
    new bootstrap.Tooltip(el);
});

/* ── Auto-dismiss alerts ────────────────────────────── */
document.querySelectorAll('.alert-dismissible').forEach(alert => {
    setTimeout(() => {
        const a = bootstrap.Alert.getOrCreateInstance(alert);
        if (a) a.close();
    }, 5000);
});

/* ── Confirm delete links ───────────────────────────── */
document.querySelectorAll('a[href*="delete="]').forEach(link => {
    link.addEventListener('click', e => {
        if (!confirm('Are you sure you want to delete this item? This cannot be undone.')) {
            e.preventDefault();
        }
    });
});

/* ── DataTable-like search (client-side table filter) ── */
const tableSearch = document.getElementById('tableSearch');
if (tableSearch) {
    tableSearch.addEventListener('input', function () {
        const q = this.value.toLowerCase();
        document.querySelectorAll('tbody tr').forEach(row => {
            row.style.display = row.textContent.toLowerCase().includes(q) ? '' : 'none';
        });
    });
}
