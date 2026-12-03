// Main Application Entry Point
// PWA Service Worker Registration

import '../css/app.css';
import './theme.js'; // [T-32] Tema dark/light/auto
import './font-size.js'; // [2026] Font size switcher
import './components/format-number.js'; // [T-34] Ribuan separator input nominal
import './components/notification-sound.js'; // [2026] Precision Web Audio notification synthesizer
import './components/thermal-print.js'; // Cetak & preview thermal Bluetooth/Web/CUPS 58/80mm
import './components/bremspace-map.js'; // Peta Leaflet + OpenStreetMap (titik toko/cabang)

// PWA Service Worker — SATU-SATUNYA registrasi via VitePWA (generateSW, /build/sw.js).
// Registrasi manual lama `/sw.js` (404) dihapus; virtual module ini menyuntik
// registrasi scope-equivalent dan mematikan injeksi <script> registerSW.js (no double register).
import { registerSW } from 'virtual:pwa-register';

registerSW({ immediate: true });

// Handle offline/online status
window.addEventListener('online', () => {
    console.log('[PWA] Back online');
    document.body.classList.remove('offline');
    showToast('Kembali online', 'success');
    if (window.location.pathname.includes('/app/pos') && window.UteOfflineDB) {
        window.UteOfflineDB.syncMasterFromServer();
    }
});

window.addEventListener('offline', () => {
    console.log('[PWA] Gone offline');
    document.body.classList.add('offline');
    showToast('Mode offline - Beberapa fitur terbatas', 'warning');
});

// Check initial connection
if (!navigator.onLine) {
    document.body.classList.add('offline');
} else if (window.location.pathname.includes('/app/pos') && window.UteOfflineDB) {
    // Warm up offline master cache for POS
    setTimeout(() => {
        window.UteOfflineDB.syncMasterFromServer();
    }, 2000);
}

const seenNotificationIds = new Set();

function showToast(message, type = 'info', options = {}) {
    // Prevent duplicate alert triggers within 15 seconds
    if (options.id) {
        if (seenNotificationIds.has(options.id)) return;
        seenNotificationIds.add(options.id);
        setTimeout(() => seenNotificationIds.delete(options.id), 15000);
    }

    let container = document.getElementById('ute-toast-container');
    if (!container) {
        container = document.createElement('div');
        container.id = 'ute-toast-container';
        container.className = 'fixed right-3 sm:right-4 z-[9999] flex flex-col gap-2.5 max-w-sm sm:max-w-md w-[calc(100vw-1.5rem)] sm:w-full pointer-events-none';
        container.style.top = 'max(env(safe-area-inset-top, 0px), 1rem)';
        document.body.appendChild(container);
    }

    // Play project-identical precision sound (unless explicitly disabled)
    if (options.sound !== false && window.playUteNotificationSound) {
        window.playUteNotificationSound(type, options.soundEvent || null);
    }

    const title = options.title || (type === 'error' ? 'Peringatan / Error' : (type === 'warning' ? 'Perhatian' : (type === 'success' ? 'Sukses' : 'Notifikasi')));
    const actionCallback = typeof options.actionCallback === 'function' ? options.actionCallback : null;
    const actionUrl = options.actionUrl || null;
    const actionLabel = options.actionLabel || ((actionUrl || actionCallback) ? 'Buka / Proses' : null);
    const isUnprocessed = options.unprocessed ?? (type === 'warning' || type === 'error' || type === 'approval' || Boolean(actionUrl));
    const dismissMs = isUnprocessed ? 20000 : 7000;

    const colors = {
        success: {
            border: 'border-emerald-500/40 bg-white dark:bg-[#0B1E18] text-ink-900 dark:text-emerald-100',
            iconWrap: 'bg-emerald-500/12 border-emerald-500/25 text-emerald-700 dark:text-emerald-400',
            accent: 'bg-emerald-500',
            icon: `<svg class="w-5 h-5 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z" /></svg>`
        },
        warning: {
            border: 'border-amber-500/45 bg-white dark:bg-[#231707] text-ink-900 dark:text-amber-100',
            iconWrap: 'bg-amber-500/15 border-amber-500/30 text-amber-700 dark:text-amber-400',
            accent: 'bg-amber-500',
            icon: `<svg class="w-5 h-5 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z" /></svg>`
        },
        error: {
            border: 'border-rose-500/45 bg-white dark:bg-[#240B10] text-ink-900 dark:text-rose-100',
            iconWrap: 'bg-rose-500/15 border-rose-500/30 text-rose-700 dark:text-rose-400',
            accent: 'bg-rose-500',
            icon: `<svg class="w-5 h-5 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4m0 4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z" /></svg>`
        },
        approval: {
            border: 'border-up-primary/45 bg-white dark:bg-[#13172B] text-ink-900 dark:text-ink-100',
            iconWrap: 'bg-up-primary/12 border-up-primary/25 text-up-primary',
            accent: 'bg-up-primary',
            icon: `<svg class="w-5 h-5 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m5.618-4.016A11.955 11.955 0 0112 2.944a11.955 11.955 0 01-8.618 3.04A12.02 12.02 0 003 9c0 5.591 3.824 10.29 9 11.622 5.176-1.332 9-6.03 9-11.622 0-1.042-.133-2.052-.382-3.016z" /></svg>`
        },
        info: {
            border: 'border-slate-200 dark:border-white/15 bg-white dark:bg-[#0F172A] text-ink-900 dark:text-slate-100',
            iconWrap: 'bg-up-primary/12 border-up-primary/25 text-up-primary',
            accent: 'bg-up-primary',
            icon: `<svg class="w-5 h-5 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 16h-1v-4h-1m1-4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z" /></svg>`
        }
    };

    const scheme = colors[type] || colors.info;
    const reducedMotion = window.matchMedia && window.matchMedia('(prefers-reduced-motion: reduce)').matches;

    const toast = document.createElement('div');
    toast.setAttribute('role', 'alert');
    toast.className = `pointer-events-auto relative overflow-hidden rounded-2xl border shadow-[0_12px_32px_rgba(15,23,42,0.18)] dark:shadow-[0_12px_32px_rgba(0,0,0,0.45)] p-4 transition-[transform,opacity] duration-180 ${scheme.border}`;
    toast.style.transitionTimingFunction = 'cubic-bezier(0.23, 1, 0.32, 1)';
    toast.style.opacity = reducedMotion ? '1' : '0';
    toast.style.transform = reducedMotion ? 'none' : 'translateY(-8px) scale(0.97)';

    toast.innerHTML = `
        <div class="flex items-start gap-3">
            <div class="mt-0.5 p-2 rounded-xl border flex-shrink-0 ${scheme.iconWrap}">
                ${scheme.icon}
            </div>
            <div class="flex-1 min-w-0 pr-8">
                <div class="flex items-center gap-2 flex-wrap mb-1" data-toast-head>
                    <span class="text-xs font-bold uppercase tracking-wider text-ink-900 dark:text-white" data-toast-title></span>
                </div>
                <p class="text-xs sm:text-sm font-medium leading-relaxed text-ink-700 dark:text-slate-200 break-words" data-toast-msg></p>
                <div class="mt-2.5 hidden flex items-center gap-2" data-toast-actions></div>
            </div>
            <button type="button" aria-label="Tutup notifikasi" class="absolute top-2 right-2 min-h-[44px] min-w-[44px] sm:min-h-[32px] sm:min-w-[32px] p-1.5 rounded-xl text-ink-500 hover:text-ink-900 dark:text-slate-400 dark:hover:text-white hover:bg-black/5 dark:hover:bg-white/10 transition-colors cursor-pointer flex items-center justify-center">
                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/></svg>
            </button>
        </div>
        <div class="absolute bottom-0 left-0 right-0 h-1 bg-black/5 dark:bg-white/10 overflow-hidden">
            <div class="h-full ${scheme.accent} origin-left transition-transform ease-linear" style="transform: scaleX(1);" data-toast-progress></div>
        </div>
    `;

    toast.querySelector('[data-toast-title]').textContent = title;
    toast.querySelector('[data-toast-msg]').textContent = message;

    if (isUnprocessed) {
        const badge = document.createElement('span');
        badge.className = 'inline-flex items-center gap-1.5 px-2 py-0.5 rounded-full text-[11px] font-semibold bg-rose-500/15 border border-rose-500/30 text-rose-700 dark:text-rose-300';
        badge.innerHTML = '<span class="inline-block h-1.5 w-1.5 rounded-full bg-rose-500" aria-hidden="true"></span><span>Perlu Tindak Lanjut</span>';
        toast.querySelector('[data-toast-head]').appendChild(badge);
    }

    const actionsWrap = toast.querySelector('[data-toast-actions]');
    const closeBtn = toast.querySelector('button[aria-label="Tutup notifikasi"]');
    const dismiss = () => {
        if (reducedMotion) {
            toast.remove();
            return;
        }
        toast.style.opacity = '0';
        toast.style.transform = 'translateY(-8px) scale(0.97)';
        setTimeout(() => toast.remove(), 180);
    };
    closeBtn.addEventListener('click', dismiss);

    if (actionUrl || actionCallback) {
        actionsWrap.classList.remove('hidden');
        const btn = document.createElement(actionUrl ? 'a' : 'button');
        if (actionUrl) {
            btn.href = actionUrl;
        } else {
            btn.type = 'button';
            btn.addEventListener('click', () => {
                actionCallback();
                dismiss();
            });
        }
        btn.className = 'inline-flex items-center gap-1.5 min-h-[36px] px-3 py-1.5 rounded-xl text-xs font-semibold bg-up-primary hover:bg-up-primary-dark text-up-primary-fg transition-[transform,background-color] duration-140 active:scale-[0.97] cursor-pointer';
        btn.textContent = actionLabel;
        actionsWrap.appendChild(btn);
    }

    container.appendChild(toast);

    const progressEl = toast.querySelector('[data-toast-progress]');
    if (!reducedMotion && progressEl) {
        progressEl.style.transitionDuration = `${dismissMs}ms`;
    }

    requestAnimationFrame(() => {
        toast.style.opacity = '1';
        toast.style.transform = 'translateY(0) scale(1)';
        if (!reducedMotion && progressEl) {
            requestAnimationFrame(() => {
                progressEl.style.transform = 'scaleX(0)';
            });
        }
    });

    setTimeout(dismiss, dismissMs);
}

window.showToast = showToast;

// Listen to Livewire and Custom Events
let alertBound = false;
document.addEventListener('livewire:init', () => {
    if (alertBound) return;
    alertBound = true;

    Livewire.on('alert', (payload) => {
        const data = Array.isArray(payload) ? (payload[0] || {}) : (payload || {});
        showToast(data?.message || 'Notifikasi', data?.type || 'info', {
            id: data?.id || null,
            title: data?.title || null,
            sound: data?.sound ?? true,
            unprocessed: data?.unprocessed ?? (data?.type === 'warning' || data?.type === 'error'),
            actionUrl: data?.actionUrl || data?.url || null,
            actionLabel: data?.actionLabel || null
        });
    });

    Livewire.on('toast', (payload) => {
        const data = Array.isArray(payload) ? (payload[0] || {}) : (payload || {});
        showToast(data?.message || 'Notifikasi', data?.type || 'info', {
            id: data?.id || null,
            title: data?.title || null,
            sound: data?.sound ?? true,
            unprocessed: data?.unprocessed ?? false,
            actionUrl: data?.actionUrl || null
        });
    });

    Livewire.on('cart-removed', (payload) => {
        const data = Array.isArray(payload) ? (payload[0] || {}) : (payload || {});
        showToast(data?.message || 'Produk dihapus dari keranjang', 'success', {
            title: 'Keranjang',
            unprocessed: false,
            sound: false,
            actionLabel: 'Undo',
            actionCallback: () => {
                if (window.Livewire) {
                    window.Livewire.dispatch('undoHapus');
                }
            }
        });
    });
});

// Single unified Window-level listener for Livewire dispatched events & custom scripts
window.addEventListener('open-url', (e) => {
    const data = Array.isArray(e.detail) ? e.detail[0] : (e.detail || {});
    const url = typeof data === 'string' ? data : (data.url || '');
    if (url) {
        window.open(url, '_blank');
    }
});

window.addEventListener('ute:notification-arrived', (e) => {
    const data = e.detail || {};
    showToast(data.konten || data.message || 'Notifikasi Baru', data.tipe || 'info', {
        id: data.id || null,
        title: data.judul || 'Notifikasi Sistem',
        sound: data.sound ?? true,
        soundEvent: data.sound_event ?? null,
        unprocessed: true,
        actionUrl: data.action_url || data.url || null
    });
});

window.addEventListener('ute:sound-config', (e) => {
    const detail = e.detail || {};
    if (window.setUteSoundConfig) window.setUteSoundConfig(detail.config || detail);
});

// PWA Installation Prompt Manager
window.deferredPWAInstallPrompt = null;
window.addEventListener('beforeinstallprompt', (e) => {
    e.preventDefault();
    window.deferredPWAInstallPrompt = e;
    window.dispatchEvent(new CustomEvent('pwa-installable'));
});

window.pwaInstaller = function () {
    return {
        canInstall: false,
        installed: false,
        dismissed: false,
        appName: window.APP_NAME || (window.UTE_ZONE === 'backoffice' ? 'ERP Backoffice' : 'Bremspace'),
        init() {
            if (window.matchMedia('(display-mode: standalone)').matches || window.navigator.standalone === true) {
                this.installed = true;
                return;
            }
            if (sessionStorage.getItem('pwa-prompt-dismissed') === 'true') {
                this.dismissed = true;
            }
            if (window.deferredPWAInstallPrompt) {
                this.canInstall = true;
            }
            window.addEventListener('pwa-installable', () => {
                this.canInstall = true;
            });
            window.addEventListener('appinstalled', () => {
                this.installed = true;
                this.canInstall = false;
                window.deferredPWAInstallPrompt = null;
                showToast(`${this.appName} berhasil dipasang di layar utama!`, 'success');
            });
        },
        async promptInstall() {
            const promptEvent = window.deferredPWAInstallPrompt;
            if (!promptEvent) return;
            promptEvent.prompt();
            const { outcome } = await promptEvent.userChoice;
            if (outcome === 'accepted') {
                this.canInstall = false;
            }
            window.deferredPWAInstallPrompt = null;
        },
        dismiss() {
            this.dismissed = true;
            sessionStorage.setItem('pwa-prompt-dismissed', 'true');
        }
    };
};

// Screen Wake Lock API (Kasir POS & Servis)
window.screenWakeLock = function () {
    return {
        isSupported: 'wakeLock' in navigator,
        isActive: false,
        sentinel: null,
        init() {
            document.addEventListener('visibilitychange', async () => {
                if (this.isActive && document.visibilityState === 'visible') {
                    await this.request();
                }
            });
        },
        async toggle() {
            if (!this.isSupported) return;
            if (this.isActive) {
                await this.release();
            } else {
                await this.request();
            }
        },
        async request() {
            try {
                this.sentinel = await navigator.wakeLock.request('screen');
                this.isActive = true;
                this.sentinel.addEventListener('release', () => {
                    this.isActive = false;
                });
                showToast('Layar dikunci agar tetap menyala', 'info');
            } catch (err) {
                this.isActive = false;
            }
        },
        async release() {
            if (this.sentinel) {
                await this.sentinel.release();
                this.sentinel = null;
            }
            this.isActive = false;
            showToast('Kunci layar dilepas (mode hemat daya)', 'info');
        }
    };
};

// Prevent double animation when Cross-Document View Transitions API is active
if ('onpagereveal' in window) {
    document.documentElement.classList.add('has-cross-doc-vt');
}

function getNavProgressBar() {
    let bar = document.getElementById('nav-progress-bar');
    if (!bar && document.body) {
        bar = document.createElement('div');
        bar.id = 'nav-progress-bar';
        bar.setAttribute('aria-hidden', 'true');
        document.body.appendChild(bar);
    }
    return bar;
}

function startNavProgress() {
    const bar = getNavProgressBar();
    if (!bar) return;
    bar.classList.remove('is-done');
    bar.getBoundingClientRect();
    bar.classList.add('is-loading');
}

function finishNavProgress() {
    const bar = document.getElementById('nav-progress-bar');
    if (!bar || !bar.classList.contains('is-loading')) return;
    bar.classList.remove('is-loading');
    bar.classList.add('is-done');
}

// Instant feedback on internal page/module link click
document.addEventListener('click', (e) => {
    if (e.defaultPrevented || e.metaKey || e.ctrlKey || e.shiftKey || e.altKey || e.button !== 0) return;
    const link = e.target.closest('a[href]');
    if (!link) return;
    const href = link.getAttribute('href');
    if (!href || href.startsWith('#') || href.startsWith('javascript:') || link.hasAttribute('download') || link.target === '_blank') return;
    if (link.origin && link.origin !== window.location.origin) return;
    if (link.href === window.location.href) return;
    startNavProgress();
});

window.addEventListener('pageshow', finishNavProgress);
document.addEventListener('livewire:navigating', startNavProgress);

// Smooth scroll active sidebar item into view only when outside visible bounds
function syncNavigationMotion() {
    const nav = document.querySelector('#sidebar nav');
    const activeLink = nav?.querySelector('a.bg-up-primary, a.text-up-primary');
    if (!nav || !activeLink) return;

    const navRect = nav.getBoundingClientRect();
    const linkRect = activeLink.getBoundingClientRect();
    if (linkRect.top < navRect.top || linkRect.bottom > navRect.bottom) {
        const reduced = window.matchMedia && window.matchMedia('(prefers-reduced-motion: reduce)').matches;
        activeLink.scrollIntoView({
            block: 'nearest',
            behavior: reduced ? 'auto' : 'smooth',
        });
    }
}

document.addEventListener('DOMContentLoaded', () => {
    requestAnimationFrame(syncNavigationMotion);
});
document.addEventListener('livewire:navigated', () => {
    finishNavProgress();
    const main = document.getElementById('main-content');
    if (main) {
        main.scrollTo({ top: 0, behavior: 'instant' });
    }
    requestAnimationFrame(syncNavigationMotion);
});

// Alpine.js components will be registered in their respective blade files
console.log('[App] Initialized');