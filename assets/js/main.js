(function () {
    'use strict';

    /* ============================================
       DOM Ready
       ============================================ */
    document.addEventListener('DOMContentLoaded', function () {
        initSidebar();
        initSidebarSearch();
        initThemeToggle();
        initBottomNav();
        initSortableTables();
        initRippleEffect();
        initFloatingLabels();

        // Bootstrap tooltips
        var tooltips = [].slice.call(document.querySelectorAll('[data-bs-toggle="tooltip"]'));
        tooltips.forEach(function (el) {
            new bootstrap.Tooltip(el);
        });

        // Auto-dismiss alerts with fade
        setTimeout(function () {
            document.querySelectorAll('.alert').forEach(function (alertEl) {
                alertEl.style.transition = 'opacity 0.3s ease, transform 0.3s ease';
                alertEl.style.opacity = '0';
                alertEl.style.transform = 'translateY(-8px)';
                setTimeout(function () {
                    try {
                        var bsAlert = bootstrap.Alert.getOrCreateInstance(alertEl);
                        bsAlert.close();
                    } catch (error) {
                        alertEl.remove();
                    }
                }, 300);
            });
        }, 5000);

        // Prevent scroll on number inputs
        document.querySelectorAll('input[type="number"]').forEach(function (input) {
            input.addEventListener('wheel', function (event) {
                event.preventDefault();
            }, { passive: false });
        });

        // Apply theme on load
        applyTheme(getTheme());
    });

    /* ============================================
       Theme / Dark Mode
       ============================================ */
    var STORAGE_KEY = 'car_detailing_theme';

    function getTheme() {
        return localStorage.getItem(STORAGE_KEY) || 'light';
    }

    function setTheme(theme) {
        localStorage.setItem(STORAGE_KEY, theme);
        applyTheme(theme);
    }

    function applyTheme(theme) {
        document.documentElement.setAttribute('data-theme', theme);
        var toggles = document.querySelectorAll('.theme-toggle');
        toggles.forEach(function (el) {
            var icon = el.querySelector('i');
            if (theme === 'dark') {
                icon.className = 'fas fa-sun';
                el.setAttribute('title', 'الوضع النهاري');
            } else {
                icon.className = 'fas fa-moon';
                el.setAttribute('title', 'الوضع الليلي');
            }
        });
    }

    function toggleTheme() {
        var current = getTheme();
        setTheme(current === 'dark' ? 'light' : 'dark');
    }

    function initThemeToggle() {
        var toggles = document.querySelectorAll('.theme-toggle');
        toggles.forEach(function (el) {
            el.addEventListener('click', toggleTheme);
        });
    }

    /* ============================================
       Sidebar
       ============================================ */
    function initSidebar() {
        var overlay = document.getElementById('sidebarOverlay');
        var sidebar = document.getElementById('sidebar');
        var body = document.body;

        window.toggleSidebar = function () {
            if (!sidebar || !overlay) return;
            sidebar.classList.toggle('active');
            overlay.classList.toggle('active');
            body.classList.toggle('no-scroll', sidebar.classList.contains('active'));
        };

        window.toggleSidebarMini = function () {
            if (!sidebar) return;
            sidebar.classList.toggle('mini');
            var icon = document.querySelector('.sidebar-mini-toggle i');
            if (icon) {
                icon.className = sidebar.classList.contains('mini') ? 'fas fa-chevron-left' : 'fas fa-chevron-right';
            }
        };

        if (overlay) {
            overlay.addEventListener('click', function () {
                sidebar.classList.remove('active');
                overlay.classList.remove('active');
                body.classList.remove('no-scroll');
            });
        }

        window.addEventListener('resize', function () {
            if (window.innerWidth >= 992 && sidebar && overlay) {
                sidebar.classList.remove('active');
                overlay.classList.remove('active');
                body.classList.remove('no-scroll');
            }
        });

        window.addEventListener('keydown', function (event) {
            if (event.key === 'Escape' && sidebar && sidebar.classList.contains('active')) {
                sidebar.classList.remove('active');
                overlay.classList.remove('active');
                body.classList.remove('no-scroll');
            }
        });

        if (sidebar) {
            sidebar.querySelectorAll('a.nav-link:not([data-bs-toggle])').forEach(function (link) {
                link.addEventListener('click', function () {
                    if (window.innerWidth < 992 && sidebar.classList.contains('active')) {
                        sidebar.classList.remove('active');
                        overlay.classList.remove('active');
                        body.classList.remove('no-scroll');
                    }
                });
            });

            // Persist collapse state
            sidebar.querySelectorAll('.nav-link[data-bs-toggle="collapse"]').forEach(function (toggle) {
                var targetId = toggle.getAttribute('href').replace('#', '');
                var target = document.getElementById(targetId);
                if (target && target.classList.contains('show')) {
                    toggle.setAttribute('aria-expanded', 'true');
                }
            });
        }
    }

    /* ============================================
       Sidebar Search
       ============================================ */
    function initSidebarSearch() {
        var searchInput = document.querySelector('.sidebar-search-wrapper input');
        if (!searchInput) return;

        searchInput.addEventListener('input', function () {
            var query = this.value.trim().toLowerCase();
            var items = document.querySelectorAll('.sidebar .nav > .nav-item');

            items.forEach(function (item) {
                var link = item.querySelector('.nav-link');
                if (!link) return;

                var text = link.textContent.toLowerCase();
                var isGroup = link.hasAttribute('data-bs-toggle');

                if (query === '') {
                    item.classList.remove('sidebar-nav-item--hidden');
                    var submenu = item.querySelector('.collapse');
                    if (submenu) {
                        item.classList.remove('sidebar-nav-group--hidden');
                        submenu.classList.remove('show');
                    }
                    return;
                }

                if (isGroup) {
                    var subItems = item.querySelectorAll('.collapse .nav-link');
                    var hasMatch = false;
                    subItems.forEach(function (subLink) {
                        var subText = subLink.textContent.toLowerCase();
                        if (subText.includes(query)) {
                            subLink.closest('.nav-item').classList.remove('sidebar-nav-item--hidden');
                            hasMatch = true;
                        } else {
                            subLink.closest('.nav-item').classList.add('sidebar-nav-item--hidden');
                        }
                    });

                    if (hasMatch || text.includes(query)) {
                        item.classList.remove('sidebar-nav-item--hidden');
                        item.classList.remove('sidebar-nav-group--hidden');
                        var submenu = item.querySelector('.collapse');
                        if (submenu) submenu.classList.add('show');
                        if (link) link.setAttribute('aria-expanded', 'true');
                    } else {
                        item.classList.add('sidebar-nav-group--hidden');
                    }
                } else {
                    if (text.includes(query)) {
                        item.classList.remove('sidebar-nav-item--hidden');
                    } else {
                        item.classList.add('sidebar-nav-item--hidden');
                    }
                }
            });
        });
    }

    /* ============================================
       Mobile Bottom Nav
       ============================================ */
    function initBottomNav() {
        var navItems = document.querySelectorAll('.bottom-nav__item');
        var currentPath = window.location.pathname.replace(/\/$/, '');

        navItems.forEach(function (item) {
            var href = item.getAttribute('href');
            if (href) {
                var itemPath = href.replace(/\/$/, '');
                if (currentPath === itemPath || currentPath.startsWith(itemPath + '/')) {
                    item.classList.add('active');
                }
            }
        });
    }

    /* ============================================
       Sortable Tables
       ============================================ */
    function initSortableTables() {
        document.querySelectorAll('.table-enhanced th.sortable').forEach(function (th) {
            th.addEventListener('click', function () {
                var table = this.closest('table');
                var tbody = table.querySelector('tbody');
                var rows = Array.from(tbody.querySelectorAll('tr'));
                var index = Array.from(this.parentElement.children).indexOf(this);
                var isAsc = this.classList.contains('asc');

                // Reset all headers
                table.querySelectorAll('th.sortable').forEach(function (h) {
                    h.classList.remove('asc', 'desc');
                });

                this.classList.add(isAsc ? 'desc' : 'asc');

                rows.sort(function (a, b) {
                    var aVal = (a.children[index]?.textContent || '').trim();
                    var bVal = (b.children[index]?.textContent || '').trim();

                    var aNum = parseFloat(aVal.replace(/[^0-9.\-]/g, ''));
                    var bNum = parseFloat(bVal.replace(/[^0-9.\-]/g, ''));

                    if (!isNaN(aNum) && !isNaN(bNum)) {
                        return isAsc ? bNum - aNum : aNum - bNum;
                    }

                    return isAsc
                        ? bVal.localeCompare(aVal, 'ar')
                        : aVal.localeCompare(bVal, 'ar');
                });

                rows.forEach(function (row) { tbody.appendChild(row); });
            });
        });
    }

    /* ============================================
       Ripple Effect
       ============================================ */
    function initRippleEffect() {
        document.querySelectorAll('.btn.ripple').forEach(function (btn) {
            btn.addEventListener('click', function (e) {
                var rect = this.getBoundingClientRect();
                var ripple = document.createElement('span');
                var size = Math.max(rect.width, rect.height);
                var x = e.clientX - rect.left - size / 2;
                var y = e.clientY - rect.top - size / 2;

                ripple.style.cssText = [
                    'position: absolute',
                    'border-radius: 50%',
                    'width: ' + size + 'px',
                    'height: ' + size + 'px',
                    'background: rgba(255,255,255,0.3)',
                    'top: ' + y + 'px',
                    'left: ' + x + 'px',
                    'transform: scale(0)',
                    'opacity: 1',
                    'pointer-events: none'
                ].join(';');

                this.style.position = 'relative';
                this.style.overflow = 'hidden';
                this.appendChild(ripple);

                requestAnimationFrame(function () {
                    ripple.style.transition = 'transform 0.5s ease-out, opacity 0.5s ease-out';
                    ripple.style.transform = 'scale(4)';
                    ripple.style.opacity = '0';
                });

                setTimeout(function () { ripple.remove(); }, 500);
            });
        });
    }

    /* ============================================
       Floating Labels Initialization
       ============================================ */
    function initFloatingLabels() {
        document.querySelectorAll('.form-floating input, .form-floating textarea').forEach(function (input) {
            if (input.value.trim() !== '') {
                input.setAttribute('placeholder', ' ');
            } else {
                input.setAttribute('placeholder', ' ');
            }
        });
    }

    /* ============================================
       Toast Notification System
       ============================================ */
    function getToastContainer() {
        var container = document.querySelector('.toast-container');
        if (!container) {
            container = document.createElement('div');
            container.className = 'toast-container';
            document.body.appendChild(container);
        }
        return container;
    }

    window.showToast = function (message, type, duration) {
        type = type || 'info';
        duration = duration || 4000;

        var icons = {
            success: 'fa-check-circle',
            error: 'fa-circle-exclamation',
            warning: 'fa-triangle-exclamation',
            info: 'fa-info-circle'
        };

        var toast = document.createElement('div');
        toast.className = 'toast-notification toast-notification--' + type;
        toast.innerHTML = '<i class="fas ' + (icons[type] || icons.info) + '"></i><span>' + message + '</span>';

        var container = getToastContainer();
        container.appendChild(toast);

        setTimeout(function () {
            toast.classList.add('toast-out');
            setTimeout(function () { toast.remove(); }, 300);
        }, duration);
    };

    /* ============================================
       Enhanced Confirm Dialog
       ============================================ */
    window.confirmAction = function (options) {
        return new Promise(function (resolve) {
            var defaults = {
                title: 'تأكيد العملية',
                message: 'هل أنت متأكد من المتابعة؟',
                icon: 'warning',
                confirmText: 'تأكيد',
                cancelText: 'إلغاء',
                confirmClass: 'btn-danger'
            };

            var config = Object.assign({}, defaults, options);

            var overlay = document.createElement('div');
            overlay.className = 'confirm-overlay';

            var dialogIcons = {
                danger: '<div class="confirm-dialog__icon confirm-dialog__icon--danger"><i class="fas fa-trash-can"></i></div>',
                warning: '<div class="confirm-dialog__icon confirm-dialog__icon--warning"><i class="fas fa-triangle-exclamation"></i></div>',
                info: '<div class="confirm-dialog__icon confirm-dialog__icon--info"><i class="fas fa-info-circle"></i></div>'
            };

            overlay.innerHTML =
                '<div class="confirm-dialog">' +
                (dialogIcons[config.icon] || dialogIcons.warning) +
                '<h4>' + config.title + '</h4>' +
                '<p>' + config.message + '</p>' +
                '<div class="confirm-dialog__actions">' +
                '<button class="btn btn-outline-secondary confirm-cancel">' + config.cancelText + '</button>' +
                '<button class="btn ' + config.confirmClass + ' confirm-ok">' + config.confirmText + '</button>' +
                '</div>' +
                '</div>';

            document.body.appendChild(overlay);

            requestAnimationFrame(function () {
                overlay.classList.add('active');
            });

            function close() {
                overlay.classList.remove('active');
                setTimeout(function () { overlay.remove(); }, 250);
            }

            overlay.querySelector('.confirm-cancel').addEventListener('click', function () {
                close();
                resolve(false);
            });

            overlay.querySelector('.confirm-ok').addEventListener('click', function () {
                close();
                resolve(true);
            });

            overlay.addEventListener('click', function (e) {
                if (e.target === overlay) {
                    close();
                    resolve(false);
                }
            });
        });
    };

    // Override default confirm with enhanced version
    window.confirmEnhanced = window.confirmAction;

})();
