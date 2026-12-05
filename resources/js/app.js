import * as bootstrap from 'bootstrap';
window.bootstrap = bootstrap;
import './catalog';
import './notifications';
import './book-lookup';
import './reviews';

// ========================================================
// 1. Theme Manager (Light / Dark / System with Zero FOUC)
// ========================================================
function initThemeManager() {
    const mediaQuery = window.matchMedia('(prefers-color-scheme: dark)');

    function resolveTheme(preference) {
        if (preference === 'system') {
            return mediaQuery.matches ? 'dark' : 'light';
        }
        return preference;
    }

    function applyTheme(preference) {
        const resolved = resolveTheme(preference);
        document.documentElement.setAttribute('data-theme', resolved);
        document.documentElement.setAttribute('data-theme-preference', preference);
        localStorage.setItem('app-theme', preference);
        updateThemeUI(preference, resolved);
    }

    function updateThemeUI(preference, resolved) {
        document.querySelectorAll('.theme-toggle-btn').forEach((btn) => {
            const sunIcon = btn.querySelector('.theme-icon-sun');
            const moonIcon = btn.querySelector('.theme-icon-moon');
            const autoBadge = btn.querySelector('.theme-auto-badge');

            if (sunIcon && moonIcon) {
                if (resolved === 'dark') {
                    sunIcon.classList.add('d-none');
                    moonIcon.classList.remove('d-none');
                } else {
                    moonIcon.classList.add('d-none');
                    sunIcon.classList.remove('d-none');
                }
            }

            if (autoBadge) {
                if (preference === 'system') {
                    autoBadge.classList.remove('d-none');
                } else {
                    autoBadge.classList.add('d-none');
                }
            }
        });

        // Update dropdown option states & check icons
        document.querySelectorAll('.theme-option-btn').forEach((opt) => {
            const val = opt.getAttribute('data-theme-value');
            const check = opt.querySelector('.theme-check-icon');
            if (val === preference) {
                opt.classList.add('active');
                if (check) check.classList.remove('d-none');
            } else {
                opt.classList.remove('active');
                if (check) check.classList.add('d-none');
            }
        });
    }

    // Initialize from storage or default to system
    const currentPreference = localStorage.getItem('app-theme') || 'system';
    applyTheme(currentPreference);

    // Click handler for theme options
    document.addEventListener('click', (e) => {
        const btn = e.target.closest('.theme-option-btn');
        if (btn) {
            e.preventDefault();
            const val = btn.getAttribute('data-theme-value');
            if (val) {
                applyTheme(val);
            }
        }
    });

    // Listen for OS system theme changes
    mediaQuery.addEventListener('change', () => {
        const pref = localStorage.getItem('app-theme') || 'system';
        if (pref === 'system') {
            applyTheme('system');
        }
    });
}

// ========================================================
// 2. Interactive SVG Donut Chart
// ========================================================
function initDonutInteractivity() {
    const card = document.querySelector('.donut-distribution-card');
    if (!card) return;

    const total = parseInt(card.dataset.donutTotal, 10) || 0;
    const slices = card.querySelectorAll('.donut-slice');
    const legendRows = card.querySelectorAll('.donut-legend-row');
    const centerCount = card.querySelector('.donut-center-count');
    const centerLabel = card.querySelector('.donut-center-label');
    const centerSub = card.querySelector('.donut-center-sub');

    function highlightStatus(status) {
        if (!status) {
            // Reset
            slices.forEach((s) => {
                s.style.transform = 'translate(0px, 0px) scale(1)';
                s.style.filter = 'none';
                s.style.opacity = '1';
            });
            legendRows.forEach((r) => r.style.backgroundColor = 'transparent');
            if (centerCount) {
                centerCount.textContent = total;
                centerCount.style.color = 'var(--text-primary)';
            }
            if (centerLabel) {
                centerLabel.textContent = 'Tổng phiếu';
                centerLabel.style.color = 'var(--text-muted)';
            }
            if (centerSub) centerSub.classList.add('d-none');
            return;
        }

        const targetSlice = card.querySelector(`.donut-slice[data-status="${status}"]`);
        const targetRow = card.querySelector(`.donut-legend-row[data-status="${status}"]`);

        slices.forEach((s) => {
            if (s === targetSlice) {
                const px = s.dataset.popX || '0';
                const py = s.dataset.popY || '0';
                const color = s.dataset.color || 'var(--primary-accent)';
                s.style.transform = `translate(${px}px, ${py}px) scale(1.035)`;
                s.style.filter = `drop-shadow(0 6px 12px ${color}66) brightness(1.15)`;
                s.style.opacity = '1';
            } else {
                s.style.transform = 'translate(0px, 0px) scale(1)';
                s.style.filter = 'none';
                s.style.opacity = '0.65';
            }
        });

        legendRows.forEach((r) => {
            r.style.backgroundColor = (r === targetRow) ? 'var(--bg-surface-elevated)' : 'transparent';
        });

        if (targetRow || targetSlice) {
            const dataEl = targetSlice || targetRow;
            const count = dataEl.dataset.count;
            const label = dataEl.dataset.label;
            const percentage = dataEl.dataset.percentage;
            const color = dataEl.dataset.color;

            if (centerCount) {
                centerCount.textContent = count;
                centerCount.style.color = color || 'var(--primary-accent)';
            }
            if (centerLabel) {
                centerLabel.textContent = label;
                centerLabel.style.color = 'var(--text-primary)';
                centerLabel.style.fontWeight = '600';
            }
            if (centerSub) {
                centerSub.textContent = `${percentage}%`;
                centerSub.classList.remove('d-none');
            }
        }
    }

    slices.forEach((s) => {
        s.addEventListener('mouseenter', () => highlightStatus(s.dataset.status));
        s.addEventListener('mouseleave', () => highlightStatus(null));
    });

    legendRows.forEach((r) => {
        r.addEventListener('mouseenter', () => highlightStatus(r.dataset.status));
        r.addEventListener('mouseleave', () => highlightStatus(null));
    });
}

// ========================================================
// 3. Interactive 3D & Motion Bootstrapping
// ========================================================
function initLibraryVisuals() {
    // 3.1 Hero 3D Stage (Homepage, Catalog Hero, Auth)
    if (document.querySelector('.book-stage, [data-book-stage]')) {
        void import('./three/hero-scene.js').then(({ initHero3D }) => {
            document.querySelectorAll('.book-stage, [data-book-stage]').forEach((stage) => {
                const controller = initHero3D(stage, { pair: true });
                const buttons = stage.querySelector('.stage-buttons');
                if (controller && buttons) {
                    buttons.hidden = false;
                    buttons.addEventListener('click', (e) => {
                        const action = e.target.closest('[data-book-action]')?.dataset.bookAction;
                        if (action === 'reset') controller.resetView();
                        if (action === 'in') controller.adjustView(0, 0, 0.1);
                        if (action === 'out') controller.adjustView(0, 0, -0.1);
                    });
                }
            });
        }).catch(() => {});
    }

    // 3.2 Book Detail 360° Interactive 3D Viewer
    const viewer = document.getElementById('book-3d-viewer');
    if (viewer) {
        void import('./three/book-viewer.js').then(({ setupBookViewerToggle }) => {
            setupBookViewerToggle?.(viewer);
        }).catch(() => {});
    }

    // 3.3 2.5D Perspective Card Tilt & Grid Motion
    if (document.querySelector('.clean-book-card, .discovery-card, .book-card, .tilt-card-3d')) {
        void import('./motion/card-tilt.js').then(({ initCardTilt }) => {
            initCardTilt();
        }).catch(() => {});
    }

    // 3.4 General Library Motion (Staggered reveals, entrance transitions)
    if (document.querySelector('.discovery-grid, .discovery-books, .overview-metrics, .login-enlarged-box, .reader-loan, .reading-strip, .loan-queue, .table-modern, .stat-card')) {
        void import('./motion/library-motion.js').then(({ initLibraryMotion }) => {
            initLibraryMotion();
        }).catch(() => {});
    }
}

// ========================================================
// 4. Sidebar Toggle & Drawer Management
// ========================================================
function initSidebar() {
    const workspace = document.querySelector('.workspace');
    const toggleDesktop = document.getElementById('btn-sidebar-toggle');
    const toggleMobile = document.getElementById('btn-sidebar-mobile');
    const closeMobile = document.getElementById('btn-sidebar-close');
    const backdrop = document.getElementById('sidebar-backdrop');
    const desktop = window.matchMedia('(min-width: 901px)');
    const STORAGE_KEY = 'aura_sidebar_collapsed';

    // Restore desktop collapsed state
    if (workspace && localStorage.getItem(STORAGE_KEY) === 'true') {
        workspace.classList.add('is-collapsed');
    }

    if (toggleDesktop && workspace) {
        toggleDesktop.addEventListener('click', () => {
            const isCollapsed = workspace.classList.toggle('is-collapsed');
            localStorage.setItem(STORAGE_KEY, isCollapsed ? 'true' : 'false');
        });
    }

    function openMobileDrawer() {
        document.body.classList.add('sidebar-open');
        toggleMobile?.setAttribute('aria-expanded', 'true');
        closeMobile?.focus();
    }

    function closeMobileDrawer() {
        document.body.classList.remove('sidebar-open');
        toggleMobile?.setAttribute('aria-expanded', 'false');
        if (!desktop.matches) toggleMobile?.focus();
    }

    if (toggleMobile) {
        toggleMobile.addEventListener('click', openMobileDrawer);
    }

    if (closeMobile) {
        closeMobile.addEventListener('click', closeMobileDrawer);
    }

    if (backdrop) {
        backdrop.addEventListener('click', closeMobileDrawer);
    }

    desktop.addEventListener('change', () => {
        if (desktop.matches && document.body.classList.contains('sidebar-open')) closeMobileDrawer();
    });

    document.addEventListener('keydown', (e) => {
        if (e.key === 'Escape' && document.body.classList.contains('sidebar-open')) {
            closeMobileDrawer();
        }
    });
}

// ========================================================
// 5. Global Handlers (Confirm Dialogs, Form Double-Submit)
// ========================================================
document.addEventListener('click', (event) => {
    const trigger = event.target.closest('[data-confirm]');
    if (trigger && !window.confirm(trigger.dataset.confirm)) {
        event.preventDefault();
    }
});

// Password Visibility Toggle
document.addEventListener('click', (event) => {
    const btn = event.target.closest('.btn-toggle-password');
    if (!btn) return;

    event.preventDefault();
    const targetSelector = btn.getAttribute('data-target');
    const input = targetSelector ? document.querySelector(targetSelector) : null;
    if (!input) return;

    const icon = btn.querySelector('i');
    if (input.type === 'password') {
        input.type = 'text';
        if (icon) {
            icon.classList.remove('bi-eye');
            icon.classList.add('bi-eye-slash');
        }
        btn.setAttribute('title', 'Ẩn mật khẩu');
        btn.setAttribute('aria-label', 'Ẩn mật khẩu');
    } else {
        input.type = 'password';
        if (icon) {
            icon.classList.remove('bi-eye-slash');
            icon.classList.add('bi-eye');
        }
        btn.setAttribute('title', 'Hiện mật khẩu');
        btn.setAttribute('aria-label', 'Hiện mật khẩu');
    }
});

// Initialize on DOMContentLoaded
document.addEventListener('DOMContentLoaded', () => {
    initThemeManager();
    initSidebar();
    initDonutInteractivity();
    initLibraryVisuals();

    // Prevent double form submission on non-GET forms
    document.querySelectorAll('form:not([method="GET"]):not([data-ajax-form])').forEach((form) => {
        form.addEventListener('submit', (e) => {
            if (form.dataset.submitting === 'true') {
                e.preventDefault();
                return;
            }
            if (e.defaultPrevented) return;
            const submitBtn = e.submitter ?? form.querySelector('button[type="submit"]');
            if (submitBtn && !submitBtn.disabled) {
                form.dataset.submitting = 'true';
                if (submitBtn.name) {
                    submitBtn.setAttribute('aria-disabled', 'true');
                } else {
                    submitBtn.disabled = true;
                }
                const originalHtml = submitBtn.innerHTML;
                submitBtn.innerHTML = '<span class="spinner-border spinner-border-sm me-1" role="status" aria-hidden="true"></span> Đang xử lý...';
                setTimeout(() => {
                    form.dataset.submitting = 'false';
                    submitBtn.disabled = false;
                    submitBtn.removeAttribute('aria-disabled');
                    submitBtn.innerHTML = originalHtml;
                }, 8000);
            }
        });
    });
});
