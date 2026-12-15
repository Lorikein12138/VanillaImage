/* global Alpine, Swal, toastr */
window.viEscapeHtml = (value) => String(value ?? '').replace(/[&<>"']/g, (character) =>
    ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' })[character]);
(() => {
    const focusable = 'a[href], button:not(:disabled), input:not(:disabled), select:not(:disabled), textarea:not(:disabled), [tabindex="0"]';
    const available = (root) => [...root.querySelectorAll(focusable)]
        .filter((element) => element.getClientRects().length && element.tabIndex >= 0);
    const dialogs = [];

    document.addEventListener('alpine:init', () => {
        Alpine.data('viSidebar', () => ({
            viewport: window.matchMedia('(max-width: 767px)'),
            onViewportChange: null,
            mobile: false,
            drawerTrigger: null,
            get drawerOpen() {
                return this.mobile && this.$store.sidebar.open;
            },
            init() {
                this.mobile = this.viewport.matches;
                this.onViewportChange = ({ matches }) => {
                    const sidebar = this.$refs.sidebar;
                    const focusedInSidebar = sidebar.contains(document.activeElement);
                    const moveFocus = this.drawerOpen && focusedInSidebar;
                    this.mobile = matches;
                    this.$store.sidebar.open = false;
                    if (!matches && moveFocus) {
                        this.$nextTick(() => {
                            const target = sidebar.querySelector('[aria-current="page"]') || available(sidebar)[0];
                            target?.focus();
                        });
                    } else if (matches && focusedInSidebar) {
                        this.$nextTick(() => this.$refs.sidebarToggle.focus());
                    }
                };
                this.viewport.addEventListener('change', this.onViewportChange);
            },
            destroy() {
                this.viewport.removeEventListener('change', this.onViewportChange);
            },
            openDrawer(trigger = this.$refs.sidebarToggle) {
                if (!this.mobile) return;
                this.drawerTrigger = trigger;
                this.$store.sidebar.open = true;
                this.$nextTick(() => requestAnimationFrame(() => {
                    if (this.drawerOpen) this.$refs.sidebarClose.focus();
                }));
            },
            closeDrawer(restoreFocus = true) {
                if (!this.drawerOpen) return;
                this.$store.sidebar.open = false;
                if (restoreFocus) this.$nextTick(() => (this.drawerTrigger ?? this.$refs.sidebarToggle).focus());
            },
            handleDrawerKey(event) {
                if (!this.drawerOpen || event.defaultPrevented) return;
                if (event.key === 'Escape') {
                    event.preventDefault();
                    event.stopPropagation();
                    this.closeDrawer();
                    return;
                }
                if (event.key !== 'Tab') return;
                const items = available(this.$refs.sidebar);
                const first = items[0];
                const last = items.at(-1);
                if (event.shiftKey && document.activeElement === first) {
                    event.preventDefault();
                    last?.focus();
                } else if (!event.shiftKey && document.activeElement === last) {
                    event.preventDefault();
                    first?.focus();
                }
            },
        }));
        Alpine.data('viDropdown', () => ({
            open: false,
            init() {
                const trigger = this.$refs.trigger.firstElementChild;
                if (!trigger) return;
                trigger.setAttribute('aria-expanded', 'false');
                this.$watch('open', (open) => {
                    trigger.setAttribute('aria-expanded', String(open));
                    if (open) this.$nextTick(() => this.fitPanel());
                });
                trigger.addEventListener('keydown', (event) => {
                    if (trigger.tagName === 'A' && event.key === ' ') {
                        event.preventDefault();
                        trigger.click();
                    }
                });
            },
            fitPanel() {
                const panel = this.$refs.panel;
                panel.style.translate = '';
                const rect = panel.getBoundingClientRect();
                const offset = Math.max(8 - rect.left, Math.min(0, document.documentElement.clientWidth - rect.right - 8));
                panel.style.translate = offset + 'px 0';
            },
            close() {
                this.open = false;
                this.$refs.trigger.firstElementChild?.focus();
            },
            move(step) {
                this.open = true;
                this.$nextTick(() => {
                    const items = available(this.$refs.panel);
                    if (!items.length) return;
                    const index = items.indexOf(document.activeElement);
                    const next = index === -1 ? (step > 0 ? 0 : items.length - 1) : (index + step + items.length) % items.length;
                    items[next].focus();
                });
            },
        }));
        Alpine.data('viDialog', (id) => ({
            trigger: null,
            active: false,
            track(open) {
                if (open && !this.active) {
                    this.trigger = document.activeElement;
                    this.active = true;
                    dialogs.push(id);
                    document.body.classList.add('vi-dialog-open');
                    this.$nextTick(() => {
                        this.$root.scrollTop = 0;
                        this.$refs.heading.focus({ preventScroll: true });
                    });
                } else if (!open && this.active) {
                    dialogs.splice(dialogs.indexOf(id), 1);
                    if (!dialogs.length) document.body.classList.remove('vi-dialog-open');
                    this.active = false;
                    const trigger = this.trigger;
                    this.$nextTick(() => { if (trigger?.isConnected) trigger.focus(); });
                }
            },
            close() {
                if (dialogs.at(-1) === id) this.$store.modal.close(id);
            },
            handleKey(event) {
                if (dialogs.at(-1) !== id || window.Swal?.isVisible()) return;
                if (event.key === 'Escape') {
                    event.preventDefault();
                    event.stopPropagation();
                    this.close();
                }
                if (event.key !== 'Tab') return;
                const items = available(this.$root);
                if (!items.length) {
                    event.preventDefault();
                    return;
                }
                const current = items.indexOf(document.activeElement);
                if (event.shiftKey && current <= 0) {
                    event.preventDefault();
                    items.at(-1).focus();
                } else if (!event.shiftKey && current === items.length - 1) {
                    event.preventDefault();
                    items[0].focus();
                }
            },
        }));
    });

    document.addEventListener('error', (event) => {
        if (event.target.matches?.('img[data-avatar], img.site-brand-mark')) event.target.hidden = true;
    }, true);

    document.addEventListener('DOMContentLoaded', () => {
        const profileNav = document.querySelector('.profile-nav');
        if (profileNav) {
            const links = [...profileNav.querySelectorAll('a')];
            const sections = links.map(link => document.getElementById(link.hash.slice(1)));
            const markSection = () => {
                const bottom = window.scrollY + window.innerHeight >= document.documentElement.scrollHeight - 2;
                let current = 0;
                sections.forEach((section, index) => {
                    if (section.getBoundingClientRect().top <= 90) current = index;
                });
                if (bottom) {
                    const target = sections.findIndex(section => '#' + section.id === location.hash);
                    if (target >= 0 && sections[target].getBoundingClientRect().top >= 0) current = target;
                    else if (window.scrollY > 0) current = sections.length - 1;
                }
                links.forEach((link, index) => {
                    if (index === current) link.setAttribute('aria-current', 'location');
                    else link.removeAttribute('aria-current');
                });
            };
            window.addEventListener('scroll', markSection, { passive: true });
            window.addEventListener('resize', markSection);
            window.addEventListener('hashchange', markSection);
            markSection();
        }
        document.querySelectorAll('.auth-panel input[type=password], #profile-security input[type=password], #admin-password').forEach(input => {
            const wrapper = document.createElement('div');
            wrapper.className = 'password-control';
            const toggle = document.createElement('button');
            toggle.type = 'button';
            toggle.className = 'password-toggle';
            toggle.setAttribute('aria-controls', input.id);
            const label = input.labels[0]?.textContent.trim() || '密码';
            const icon = document.createElement('i');
            icon.setAttribute('aria-hidden', 'true');
            toggle.append(icon);
            const setVisible = visible => {
                input.type = visible ? 'text' : 'password';
                toggle.setAttribute('aria-label', (visible ? '隐藏' : '显示') + label);
                icon.className = visible ? 'fas fa-eye-slash' : 'fas fa-eye';
            };
            setVisible(false);
            toggle.addEventListener('click', () => setVisible(input.type === 'password'));
            input.before(wrapper);
            wrapper.append(input, toggle);
            input.form.addEventListener('submit', () => setVisible(false));
        });
        const invalid = document.querySelector('.auth-panel input[aria-invalid=true]');
        invalid?.focus();
        document.querySelectorAll('.auth-panel form').forEach(form => {
            form.addEventListener('submit', () => {
                form.querySelector('button[type=submit]').disabled = true;
            });
        });
        document.querySelectorAll('img[data-avatar], img.site-brand-mark').forEach((image) => {
            if (image.complete && !image.naturalWidth) image.hidden = true;
        });
        if (window.Swal) {
            window.Swal = Swal.mixin({
                focusCancel: true,
                reverseButtons: true,
                buttonsStyling: false,
                customClass: {
                    confirmButton: 'vi-button',
                    cancelButton: 'vi-button vi-button-secondary',
                    denyButton: 'vi-button vi-button-danger',
                },
            });
        }
        if (window.toastr) {
            toastr.options.escapeHtml = true;
            toastr.options.closeButton = true;
            toastr.options.closeHtml = '<button type="button" aria-label="关闭通知">×</button>';
            toastr.options.preventDuplicates = true;
        }
    });
    window.addEventListener('pageshow', event => {
        if (event.persisted) {
            document.querySelectorAll('.auth-panel button[type=submit]').forEach(button => { button.disabled = false; });
        }
    });
})();
