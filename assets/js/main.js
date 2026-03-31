/**
 * FoodieExpress — Main JavaScript
 */

'use strict';

document.addEventListener('DOMContentLoaded', function () {

    /* ── Dark theme toggle ───────────────────────────────── */
    const root      = document.documentElement;
    const toggleBtn = document.getElementById('themeToggle');
    const themeIcon = document.getElementById('themeIcon');

    function applyTheme(dark) {
        root.setAttribute('data-theme', dark ? 'dark' : 'light');
        if (themeIcon) {
            themeIcon.className = dark ? 'fa-solid fa-sun' : 'fa-solid fa-moon';
        }
        try { localStorage.setItem('cb_theme', dark ? 'dark' : 'light'); } catch(e) {}
    }

    // Restore saved preference on load
    const saved = (() => { try { return localStorage.getItem('cb_theme'); } catch(e) { return null; } })();
    const prefersDark = window.matchMedia && window.matchMedia('(prefers-color-scheme: dark)').matches;
    applyTheme(saved ? saved === 'dark' : prefersDark);

    if (toggleBtn) {
        toggleBtn.addEventListener('click', function () {
            applyTheme(root.getAttribute('data-theme') !== 'dark');
        });
    }

    /* ── Navbar: add shadow on scroll ─────────────────── */
    window.addEventListener('scroll', () => {
        const nav = document.getElementById('mainNav');
        if (!nav) return;
        nav.classList.toggle('scrolled', window.scrollY > 60);
    });

    /* ── Auto-dismiss flash alerts ─────────────────────── */
    document.querySelectorAll('.alert-dismissible.fade.show').forEach(function (alertEl) {
        setTimeout(() => {
            const bsAlert = bootstrap.Alert.getOrCreateInstance(alertEl);
            if (bsAlert) bsAlert.close();
        }, 5000);
    });

    /* ── Smooth scroll for all anchor links & .scroll-to ─ */
    document.querySelectorAll('a[href^="#"], a.scroll-to').forEach(function (link) {
        link.addEventListener('click', function (e) {
            const href = this.getAttribute('href');
            if (!href || href === '#') return;
            const target = document.querySelector(href);
            if (target) {
                e.preventDefault();
                const offset = 72; // navbar height
                const top = target.getBoundingClientRect().top + window.scrollY - offset;
                window.scrollTo({ top: top, behavior: 'smooth' });
            }
        });
    });

    /* ── Bootstrap tooltips ─────────────────────────────── */
    document.querySelectorAll('[data-bs-toggle="tooltip"]').forEach(el => {
        new bootstrap.Tooltip(el);
    });

    /* ── Form: disable submit button to prevent double-clicks ── */
    document.querySelectorAll('form[data-once]').forEach(function (form) {
        form.addEventListener('submit', function () {
            this.querySelectorAll('[type="submit"]').forEach(btn => {
                btn.disabled = true;
                btn.innerHTML = '<i class="fa-solid fa-spinner fa-spin me-2"></i>Please wait…';
            });
        });
    });

    /* ── Quantity input: prevent invalid values ─────────── */
    document.querySelectorAll('input[type="number"]').forEach(inp => {
        inp.addEventListener('keydown', function (e) {
            if (['-', 'e', 'E', '+'].includes(e.key)) e.preventDefault();
        });
    });

    /* ── Back-to-top button ─────────────────────────────── */
    const bttEl = document.createElement('button');
    bttEl.className = 'btn btn-warning btn-sm rounded-circle position-fixed shadow d-flex align-items-center justify-content-center';
    bttEl.style.cssText = 'bottom:80px;right:20px;width:42px;height:42px;z-index:1050;display:none!important';
    bttEl.innerHTML = '<i class="fa-solid fa-arrow-up"></i>';
    bttEl.title = 'Back to top';
    document.body.appendChild(bttEl);

    window.addEventListener('scroll', () => {
        bttEl.style.setProperty('display', window.scrollY > 400 ? 'flex' : 'none', 'important');
    });
    bttEl.addEventListener('click', () => window.scrollTo({ top: 0, behavior: 'smooth' }));

}); // end DOMContentLoaded
