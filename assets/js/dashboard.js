/* ============================================================
   SuluSU Voice — Dashboard Interactions
   ============================================================ */

document.addEventListener('DOMContentLoaded', function () {

    const shell    = document.querySelector('.app-shell');
    const overlay  = document.querySelector('.sidebar-overlay');

    /* ---------- Sidebar toggle ---------- */
    document.querySelectorAll('[data-toggle="sidebar"]').forEach(function (btn) {
        btn.addEventListener('click', function () {
            const isMobile = window.innerWidth < 992;
            if (isMobile) {
                shell.classList.toggle('sidebar-open');
                if (overlay) overlay.classList.toggle('show');
            } else {
                shell.classList.toggle('collapsed');
            }
        });
    });

    /* ---------- Close sidebar on overlay click ---------- */
    if (overlay) {
        overlay.addEventListener('click', function () {
            shell.classList.remove('sidebar-open');
            overlay.classList.remove('show');
        });
    }

    /* ---------- Close sidebar when a nav link is clicked (mobile) ---------- */
    document.querySelectorAll('.sidebar-nav .nav-link').forEach(function (link) {
        link.addEventListener('click', function () {
            if (window.innerWidth < 992) {
                shell.classList.remove('sidebar-open');
                if (overlay) overlay.classList.remove('show');
            }
        });
    });

    /* ---------- Auto-close notification dropdown on outside click ---------- */
    document.addEventListener('click', function (e) {
        const openMenus = document.querySelectorAll('.dropdown-menu.show');
        openMenus.forEach(function (menu) {
            const parent = menu.closest('.dropdown');
            if (parent && !parent.contains(e.target)) {
                const toggle = parent.querySelector('[data-bs-toggle="dropdown"]');
                if (toggle && typeof bootstrap !== 'undefined') {
                    bootstrap.Dropdown.getOrCreateInstance(toggle).hide();
                }
            }
        });
    });
});