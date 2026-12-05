/* Springs of Life — global UI behaviour */
(function () {
    'use strict';

    const sidebar   = document.getElementById('sidebar');
    const overlay   = document.getElementById('sidebarOverlay');
    const toggle    = document.getElementById('sidebarToggle');

    // Mobile drawer
    if (toggle && sidebar && overlay) {
        toggle.addEventListener('click', () => {
            const open = sidebar.classList.toggle('is-open');
            overlay.hidden = !open;
        });
        overlay.addEventListener('click', () => {
            sidebar.classList.remove('is-open');
            overlay.hidden = true;
        });
    }

    // Desktop collapse (only meaningful above the mobile breakpoint)
    const collapseKey = 'slp_sidebar_collapsed';
    if (sidebar && window.innerWidth > 1024 && localStorage.getItem(collapseKey) === '1') {
        sidebar.classList.add('is-collapsed');
    }
    document.addEventListener('keydown', (e) => {
        if ((e.ctrlKey || e.metaKey) && e.key === 'b' && window.innerWidth > 1024) {
            e.preventDefault();
            sidebar && sidebar.classList.toggle('is-collapsed');
            localStorage.setItem(collapseKey, sidebar.classList.contains('is-collapsed') ? '1' : '0');
        }
    });

    // Notification panel
    const notifBtn    = document.getElementById('notificationBtn');
    const notifPanel  = document.getElementById('notificationPanel');
    if (notifBtn && notifPanel) {
        notifBtn.addEventListener('click', (e) => {
            e.stopPropagation();
            notifPanel.hidden = !notifPanel.hidden;
        });
        // Mark notifications read when clicked.
        document.querySelectorAll('.notif-item[data-nid]').forEach((el) => {
            el.addEventListener('click', () => {
                const base = document.querySelector('meta[name="csrf-token"]');
                fetch((window.SLP_BASE || '') + 'notifications/read', {
                    method: 'POST',
                    headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
                    body: '_csrf=' + encodeURIComponent(base ? base.content : '') + '&id=' + el.dataset.nid,
                }).catch(() => {});
            });
        });
        document.addEventListener('click', (e) => {
            if (!notifPanel.hidden && !notifPanel.contains(e.target) && e.target !== notifBtn) {
                notifPanel.hidden = true;
            }
        });
    }

    // User dropdown
    const userChip    = document.getElementById('userChip');
    const userDrop    = document.getElementById('userDropdown');
    const userMenu    = document.getElementById('userMenu');
    if (userChip && userDrop) {
        userChip.addEventListener('click', (e) => {
            e.stopPropagation();
            const open = userDrop.hidden;
            userDrop.hidden = !open;
            userChip.setAttribute('aria-expanded', String(open));
            if (notifPanel) notifPanel.hidden = true;
        });
        document.addEventListener('click', (e) => {
            if (userMenu && !userMenu.contains(e.target)) {
                userDrop.hidden = true;
                userChip.setAttribute('aria-expanded', 'false');
            }
        });
    }

    // Close mobile drawer after navigating
    document.querySelectorAll('.sidebar-nav a').forEach((a) => {
        a.addEventListener('click', () => {
            if (window.innerWidth <= 1024) {
                sidebar.classList.remove('is-open');
                if (overlay) overlay.hidden = true;
            }
        });
    });

    // Take manual control of scroll restoration so the browser doesn't reset it.
    if ('scrollRestoration' in history) history.scrollRestoration = 'manual';

    // Preserve scroll position across GET-form reloads AND sidebar/page navigation.
    document.querySelectorAll('form[method="get"]').forEach((f) => {
        f.addEventListener('submit', () => {
            try { sessionStorage.setItem('slp_scroll', String(window.scrollY)); } catch (e) {}
        });
    });
    // Internal links (sidebar nav, module cards, tabs that reload) — keep scroll.
    document.addEventListener('click', (e) => {
        const a = e.target.closest('a[href]');
        if (!a) return;
        const href = a.getAttribute('href') || '';
        if (href.startsWith('#') || a.target === '_blank' || e.ctrlKey || e.metaKey || e.shiftKey) return;
        try { sessionStorage.setItem('slp_scroll', String(window.scrollY)); } catch (err) {}
    }, true);
    try {
        const saved = sessionStorage.getItem('slp_scroll');
        if (saved !== null) {
            sessionStorage.removeItem('slp_scroll');
            const y = parseInt(saved, 10) || 0;
            // Restore after charts/layout settle — delayed retries handle late render.
            let tries = 0;
            const restore = () => {
                window.scrollTo(0, y);
                if (++tries < 6) setTimeout(restore, 120);
            };
            setTimeout(restore, 60);
        }
    } catch (e) {}
})();
