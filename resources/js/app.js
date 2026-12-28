import flatpickr from 'flatpickr';
import 'flatpickr/dist/flatpickr.min.css';

const boot = () => {
    const base = (document.querySelector('meta[name="app-base"]')?.content || '').replace(/\/$/, '');
    const api = (path) => `${base}${path.startsWith('/') ? path : `/${path}`}`;
    const shell = document.querySelector('[data-app-shell]');

    document.querySelectorAll('.js-datepicker').forEach((el) => {
        if (el._flatpickr) return;
        flatpickr(el, {
            dateFormat: 'Y-m-d',
            altInput: true,
            altFormat: 'd/m/Y',
            allowInput: true,
            disableMobile: true,
            altInputClass: 'erp-input flatpickr-alt-input',
        });
    });

    const applySidebarState = () => {
        if (!shell) return;
        const collapsed = localStorage.getItem('erp.sidebar.collapsed') === '1';
        shell.classList.toggle('is-collapsed', collapsed);
        document.querySelectorAll('[data-sidebar-toggle-label]').forEach((el) => {
            el.textContent = collapsed ? 'Expand' : 'Collapse';
        });
    };

    const setMobileSidebar = (open) => {
        if (!shell) return;
        shell.classList.toggle('is-mobile-open', open);
        document.body.classList.toggle('overflow-hidden', open && window.innerWidth < 1024);
        document.querySelectorAll('[data-sidebar-backdrop]').forEach((el) => {
            el.setAttribute('aria-hidden', open ? 'false' : 'true');
        });
    };

    applySidebarState();
    setMobileSidebar(false);

    document.querySelectorAll('[data-sidebar-toggle]').forEach((btn) => {
        btn.addEventListener('click', () => {
            const next = !(localStorage.getItem('erp.sidebar.collapsed') === '1');
            localStorage.setItem('erp.sidebar.collapsed', next ? '1' : '0');
            applySidebarState();
        });
    });

    document.querySelectorAll('[data-mobile-sidebar]').forEach((btn) => {
        btn.addEventListener('click', () => setMobileSidebar(true));
    });

    document.querySelectorAll('[data-mobile-sidebar-close], [data-sidebar-backdrop]').forEach((el) => {
        el.addEventListener('click', () => setMobileSidebar(false));
    });

    window.addEventListener('resize', () => {
        if (window.innerWidth >= 1024) {
            setMobileSidebar(false);
        }
    });

    document.querySelectorAll('[data-sidebar] a.sidebar-link').forEach((link) => {
        link.addEventListener('click', () => {
            if (window.innerWidth < 1024) {
                setMobileSidebar(false);
            }
        });
    });

    const clock = document.querySelector('[data-live-clock]');
    if (clock) {
        const tick = () => {
            const now = new Date();
            const date = now.toLocaleDateString('en-IN', {
                weekday: 'short',
                day: '2-digit',
                month: '2-digit',
                year: 'numeric',
            });
            const time = now.toLocaleTimeString('en-IN', {
                hour: '2-digit',
                minute: '2-digit',
                second: '2-digit',
                hour12: true,
            });
            clock.querySelector('[data-clock-date]') && (clock.querySelector('[data-clock-date]').textContent = date);
            clock.querySelector('[data-clock-time]') && (clock.querySelector('[data-clock-time]').textContent = time);
        };
        tick();
        setInterval(tick, 1000);
    }

    const modal = document.querySelector('[data-global-modal]');
    const openModal = (title, body, onConfirm) => {
        if (!modal) return;
        modal.classList.remove('hidden');
        modal.querySelector('[data-modal-title]').textContent = title;
        modal.querySelector('[data-modal-body]').textContent = body;
        const confirmBtn = modal.querySelector('[data-modal-confirm]');
        const cancelBtn = modal.querySelector('[data-modal-cancel]');
        const close = () => modal.classList.add('hidden');
        cancelBtn.onclick = close;
        confirmBtn.onclick = () => {
            close();
            if (typeof onConfirm === 'function') onConfirm();
        };
    };

    document.querySelectorAll('[data-confirm-archive]').forEach((el) => {
        el.addEventListener('click', (event) => {
            event.preventDefault();
            openModal(
                el.dataset.confirmTitle || 'Confirm archive',
                el.dataset.confirmBody || 'This will archive the record. It will not be permanently deleted.',
                () => {
                    if (el.tagName === 'A' && el.href) window.location.href = el.href;
                    if (el.tagName === 'BUTTON' && el.form) el.form.requestSubmit();
                },
            );
        });
    });

    document.querySelectorAll('[data-widget-key]').forEach(async (el) => {
        const key = el.dataset.widgetKey;
        try {
            const response = await fetch(api(`/api/widgets/${encodeURIComponent(key)}`), {
                headers: { Accept: 'application/json', 'X-Requested-With': 'XMLHttpRequest' },
            });
            if (!response.ok) return;
            const json = await response.json();
            const data = json.data || {};
            const valueEl = el.querySelector('[data-widget-value]');
            const metaEl = el.querySelector('[data-widget-meta]');
            if (valueEl && data.value !== undefined) valueEl.textContent = data.value;
            if (metaEl && data.meta) metaEl.textContent = data.meta;
            if (data.present !== undefined) {
                el.querySelector('[data-att-present]') && (el.querySelector('[data-att-present]').textContent = data.present);
                el.querySelector('[data-att-absent]') && (el.querySelector('[data-att-absent]').textContent = data.absent);
                el.querySelector('[data-att-late]') && (el.querySelector('[data-att-late]').textContent = data.late);
                el.querySelector('[data-att-unmarked]') && (el.querySelector('[data-att-unmarked]').textContent = data.unmarked);
            }
            if (data.modes) {
                const modes = el.querySelector('[data-fee-modes]');
                if (modes) {
                    modes.innerHTML = Object.entries(data.modes)
                        .map(([name, amount]) => `<div class="flex justify-between text-sm"><span>${name}</span><strong>${amount}</strong></div>`)
                        .join('');
                }
            }
            el.classList.remove('animate-pulse');
        } catch (error) {
            console.warn('Widget load failed', key, error);
        }
    });

    const searchInput = document.querySelector('[data-global-search]');
    const searchResults = document.querySelector('[data-search-results]');
    let searchTimer;
    if (searchInput && searchResults) {
        searchInput.addEventListener('input', () => {
            clearTimeout(searchTimer);
            searchTimer = setTimeout(async () => {
                const q = searchInput.value.trim();
                if (q.length < 2) {
                    searchResults.classList.add('hidden');
                    searchResults.innerHTML = '';
                    return;
                }
                const response = await fetch(api(`/search?q=${encodeURIComponent(q)}`), {
                    headers: { Accept: 'application/json' },
                });
                const json = await response.json();
                // Names come from user input, so they are set as text, never as HTML.
                const rows = (json.results || []).map((item) => {
                    const link = document.createElement('a');
                    link.className = 'block px-3 py-2 text-sm hover:bg-slate-50';
                    link.href = item.href;
                    link.textContent = item.title;
                    return link;
                });
                if (!rows.length) {
                    const empty = document.createElement('div');
                    empty.className = 'px-3 py-2 text-sm text-slate-500';
                    empty.textContent = 'No matches';
                    rows.push(empty);
                }
                searchResults.replaceChildren(...rows);
                searchResults.classList.remove('hidden');
            }, 200);
        });

        document.addEventListener('click', (event) => {
            if (!searchInput.contains(event.target) && !searchResults.contains(event.target)) {
                searchResults.classList.add('hidden');
            }
        });

        document.addEventListener('keydown', (event) => {
            if ((event.ctrlKey || event.metaKey) && event.key === '/') {
                event.preventDefault();
                searchInput.focus();
            }
            if (event.key === 'Escape') {
                searchResults.classList.add('hidden');
                setMobileSidebar(false);
                document.querySelector('[data-global-modal]')?.classList.add('hidden');
            }
        });
    }

    // Attendance grid interactions
    document.querySelectorAll('[data-att-row]').forEach((row) => {
        row.querySelectorAll('[data-att-status]').forEach((chip) => {
            chip.addEventListener('click', () => {
                row.querySelectorAll('[data-att-status]').forEach((c) => c.classList.remove('is-present', 'is-absent', 'is-late', 'is-leave'));
                const status = chip.dataset.attStatus;
                chip.classList.add(`is-${status}`);
                const input = row.querySelector('input[data-att-value]');
                if (input) input.value = status;
                updateAttendanceCounts();
            });
        });
    });

    const bulkBtn = document.querySelector('[data-att-bulk-present]');
    if (bulkBtn) {
        bulkBtn.addEventListener('click', () => {
            document.querySelectorAll('[data-att-row]').forEach((row) => {
                const present = row.querySelector('[data-att-status="present"]');
                present?.click();
            });
        });
    }

    const updateAttendanceCounts = () => {
        const values = [...document.querySelectorAll('input[data-att-value]')].map((i) => i.value);
        const set = (key, n) => {
            const el = document.querySelector(`[data-att-count="${key}"]`);
            if (el) el.textContent = String(n);
        };
        set('present', values.filter((v) => v === 'present').length);
        set('absent', values.filter((v) => v === 'absent').length);
        set('late', values.filter((v) => v === 'late').length);
        set('leave', values.filter((v) => v === 'leave').length);
        set('total', values.length);
    };

    updateAttendanceCounts();

    if ('serviceWorker' in navigator) {
        const swUrl = `${base}/sw.js`;
        navigator.serviceWorker.register(swUrl, { scope: `${base}/` }).catch((err) => {
            console.warn('Service worker registration failed', err);
        });
    }

    const pwaBanner = document.getElementById('pwa-install-banner');
    const pwaInstallBtn = document.getElementById('pwa-install-btn');
    const pwaDismiss = document.getElementById('pwa-install-dismiss');
    let deferredPrompt;

    if (pwaBanner && localStorage.getItem('erp.pwa.dismiss') !== '1') {
        pwaBanner.classList.remove('hidden');
    }

    window.addEventListener('beforeinstallprompt', (event) => {
        event.preventDefault();
        deferredPrompt = event;
        pwaInstallBtn?.classList.remove('hidden');
    });

    pwaInstallBtn?.addEventListener('click', async () => {
        if (!deferredPrompt) return;
        deferredPrompt.prompt();
        await deferredPrompt.userChoice;
        deferredPrompt = null;
        pwaBanner?.classList.add('hidden');
    });

    pwaDismiss?.addEventListener('click', () => {
        localStorage.setItem('erp.pwa.dismiss', '1');
        pwaBanner?.classList.add('hidden');
    });
};

document.addEventListener('DOMContentLoaded', boot);

// Close custom dropdowns on an outside click or Escape.
document.addEventListener('click', (event) => {
    document.querySelectorAll('[data-dropdown][open]').forEach((dropdown) => {
        if (!dropdown.contains(event.target)) {
            dropdown.removeAttribute('open');
        }
    });
});

document.addEventListener('keydown', (event) => {
    if (event.key === 'Escape') {
        document.querySelectorAll('[data-dropdown][open]').forEach((dropdown) => {
            dropdown.removeAttribute('open');
            dropdown.querySelector('summary')?.focus();
        });
    }
});
