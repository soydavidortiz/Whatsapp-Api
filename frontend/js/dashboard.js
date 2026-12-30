/* ============================================================
   Panel · Sidebar responsive, colapsable y persistente
   Plataforma WhatsApp · David Ortiz Agencia
   ============================================================ */
(function () {
    'use strict';

    var MOBILE_BREAKPOINT = 1024;
    var STORAGE_KEY = 'pw_sidebar_collapsed';

    function ready(fn) {
        if (document.readyState !== 'loading') {
            fn();
        } else {
            document.addEventListener('DOMContentLoaded', fn);
        }
    }

    ready(function () {
        var sidebar = document.getElementById('pwSidebar');
        var overlay = document.getElementById('pwOverlay');
        var mobileToggle = document.getElementById('pwMobileToggle');
        var desktopToggle = document.getElementById('pwDesktopToggle');
        var content = document.getElementById('pwContent');

        if (!sidebar) return;

        var isMobile = function () {
            return window.innerWidth < MOBILE_BREAKPOINT;
        };

        /* ---------- Sidebar móvil ---------- */
        function openMobile() {
            sidebar.classList.add('is-mobile-open');
            if (overlay) {
                overlay.hidden = false;
                window.requestAnimationFrame(function () {
                    overlay.classList.add('is-visible');
                });
            }
            document.body.style.overflow = 'hidden';
        }

        function closeMobile() {
            sidebar.classList.remove('is-mobile-open');
            if (overlay) {
                overlay.classList.remove('is-visible');
                window.setTimeout(function () {
                    if (!overlay.classList.contains('is-visible')) {
                        overlay.hidden = true;
                    }
                }, 220);
            }
            document.body.style.overflow = '';
        }

        mobileToggle && mobileToggle.addEventListener('click', openMobile);
        overlay && overlay.addEventListener('click', closeMobile);

        /* Cerrar el drawer móvil al navegar por un módulo */
        if (sidebar) {
            sidebar.addEventListener('click', function (event) {
                const link = event.target && event.target.closest ? event.target.closest('.pw-nav-link') : null;
                if (link && sidebar.classList.contains('is-mobile-open')) {
                    closeMobile();
                }
            });
        }

        /* ---------- Sidebar escritorio (colapsado) ---------- */
        function applyCollapsed(collapsed, persist) {
            if (isMobile()) {
                sidebar.classList.remove('is-collapsed');
                if (desktopToggle) desktopToggle.setAttribute('aria-expanded', 'true');
                return;
            }

            sidebar.classList.toggle('is-collapsed', !!collapsed);
            if (desktopToggle) {
                desktopToggle.setAttribute('aria-expanded', collapsed ? 'false' : 'true');
                desktopToggle.setAttribute('aria-label', collapsed ? 'Expandir menú' : 'Contraer menú');
            }
            if (persist) {
                try {
                    localStorage.setItem(STORAGE_KEY, collapsed ? '1' : '0');
                } catch (e) { /* almacenamiento no disponible */ }
            }
        }

        var saved = '0';
        try {
            saved = localStorage.getItem(STORAGE_KEY) || '0';
        } catch (e) { saved = '0'; }

        applyCollapsed(saved === '1', false);

        desktopToggle && desktopToggle.addEventListener('click', function () {
            if (isMobile()) {
                openMobile();
                return;
            }
            applyCollapsed(!sidebar.classList.contains('is-collapsed'), true);
        });

        /* ---------- Cambio de tamaño ---------- */
        var wasMobile = isMobile();
        window.addEventListener('resize', function () {
            var mobile = isMobile();

            if (mobile !== wasMobile) {
                wasMobile = mobile;
                if (mobile) {
                    sidebar.classList.remove('is-collapsed');
                    closeMobile();
                } else {
                    closeMobile();
                    var stored = '0';
                    try { stored = localStorage.getItem(STORAGE_KEY) || '0'; } catch (e) { stored = '0'; }
                    applyCollapsed(stored === '1', false);
                }
            }
        });

        /* ---------- Atajos ---------- */
        document.addEventListener('keydown', function (event) {
            if (event.key === 'Escape') {
                closeMobile();
            }
        });

        /* ---------- Foco en el contenido al navegar ---------- */
        if (content) {
            content.setAttribute('tabindex', '-1');
        }
    });
})();
