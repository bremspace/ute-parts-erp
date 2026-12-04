@props([
    'compact' => false,
    'detailUrl' => '',
    'iconOnly' => false,
    'nodeLabel' => '',
])

@php
    $syncEnabled = (bool) config('sync.enabled', false);
    $nodeRole = (string) config('sync.node_role', 'standalone');
    $remoteUrl = trim((string) config('sync.remote_url', ''));
    $remoteConfigured = $remoteUrl !== '';
    $remoteReachable = \Illuminate\Support\Facades\Cache::get('hybrid_sync:remote_reachable');
    $isFullWidth = str_contains((string) $attributes->get('class', ''), 'w-full');
@endphp

@if($syncEnabled)
<div
    x-data="hybridSyncBadge({
        statusUrl: '{{ route('sync.status') }}',
        triggerUrl: '{{ route('sync.trigger') }}',
        syncEnabled: {{ $syncEnabled ? 'true' : 'false' }},
        nodeRole: '{{ $nodeRole }}',
        remoteConfigured: {{ $remoteConfigured ? 'true' : 'false' }},
        initialRemoteReachable: {{ $remoteReachable === null ? 'null' : ($remoteReachable ? 'true' : 'false') }},
        compact: {{ ($compact || $iconOnly) ? 'true' : 'false' }}
    })"
    x-init="init()"
    {{ $attributes->merge(['class' => 'ui-v2 inline-flex items-center rounded-xl border border-up-border bg-up-bg-surface p-0.5 gap-0.5 shadow-xs']) }}
>
    <button
        type="button"
        @click="triggerSync()"
        :disabled="isSyncing || !isOnline || !syncEnabled"
        :title="tooltipText"
        :aria-label="tooltipText"
        class="group relative inline-flex items-center rounded-[10px] font-semibold transition-[background-color,color,transform] duration-150 ease-[cubic-bezier(0.23,1,0.32,1)] active:scale-[0.97] focus:outline-none focus-visible:ring-2 focus-visible:ring-up-primary/40 disabled:cursor-not-allowed min-h-[32px] cursor-pointer {{ $isFullWidth ? 'flex-1 justify-between px-3 py-1.5 text-xs' : ($iconOnly ? 'justify-center gap-1.5 px-2.5 py-1 text-xs' : ($compact ? 'justify-center gap-1.5 px-2.5 py-1 text-xs' : 'justify-center gap-2 px-2.5 sm:px-3 py-1 text-xs')) }}"
        :class="badgeClasses"
    >
        <span class="inline-flex items-center gap-1.5 min-w-0">
            <span class="relative flex h-2 w-2 shrink-0" aria-hidden="true">
                <span
                    x-show="isSyncing || pendingCount > 0"
                    class="animate-ping absolute inline-flex h-full w-full rounded-full opacity-60"
                    :class="dotColorClass"
                ></span>
                <span
                    class="relative inline-flex rounded-full h-2 w-2"
                    :class="dotColorClass"
                ></span>
            </span>

            <span
                x-text="labelText"
                class="truncate {{ $isFullWidth ? '' : ($iconOnly ? 'hidden xl:inline max-w-[96px]' : ($compact ? 'max-w-[104px]' : 'hidden sm:inline max-w-[130px]')) }}"
            ></span>
        </span>

        <span class="inline-flex items-center gap-1.5 shrink-0">
            <span
                x-show="!isSyncing && (failedCount > 0 || pendingCount > 0)"
                x-text="failedCount > 0 ? failedCount : pendingCount"
                class="px-1.5 py-0.5 rounded-md text-[10px] font-mono font-bold tabular-nums leading-none"
                :class="failedCount > 0 ? 'bg-up-red/20 text-up-red' : 'bg-up-amber/20 text-up-amber'"
            ></span>

            <svg
                x-show="isSyncing"
                class="animate-spin h-3.5 w-3.5 shrink-0"
                xmlns="http://www.w3.org/2000/svg"
                fill="none"
                viewBox="0 0 24 24"
                aria-hidden="true"
            >
                <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle>
                <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4zm2 5.291A7.962 7.962 0 014 12H0c0 3.042 1.135 5.824 3 7.938l3-2.647z"></path>
            </svg>

            <svg
                x-show="!isSyncing && isOnline && syncEnabled"
                class="h-3.5 w-3.5 opacity-70 group-hover:opacity-100 transition-opacity duration-150 shrink-0"
                xmlns="http://www.w3.org/2000/svg"
                fill="none"
                viewBox="0 0 24 24"
                stroke="currentColor"
                stroke-width="2"
                aria-hidden="true"
            >
                <path stroke-linecap="round" stroke-linejoin="round" d="M4 4v5h.582m15.356 2A8.001 8.001 0 004.582 9m0 0H9m11 11v-5h-.581m0 0a8.003 8.003 0 01-15.357-2m15.357 2H15" />
            </svg>
        </span>
    </button>

    @if($nodeLabel !== '')
        <span
            class="hidden lg:inline-flex items-center px-2 py-1 rounded-lg text-[10px] font-mono font-bold uppercase tracking-wider max-w-[120px] truncate border-l border-up-border-subtle {{ $nodeRole === 'primary_store' ? 'text-up-primary' : 'text-sky-600 dark:text-sky-400' }}"
            title="Node: {{ config('sync.node_id') }} ({{ $nodeRole }})"
        >
            {{ $nodeLabel }}
        </span>
    @endif

    @if($detailUrl !== '')
        <a
            href="{{ $detailUrl }}"
            title="Buka detail & monitoring sinkronisasi"
            aria-label="Detail sinkronisasi"
            class="inline-flex items-center justify-center rounded-[10px] border-l border-up-border-subtle min-h-[32px] min-w-[32px] text-up-text-secondary hover:text-up-primary hover:bg-up-bg-hover active:scale-[0.97] transition-[background-color,color,transform] duration-150 ease-[cubic-bezier(0.23,1,0.32,1)] cursor-pointer shrink-0"
        >
            <svg class="h-3.5 w-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="2" aria-hidden="true">
                <path stroke-linecap="round" stroke-linejoin="round" d="M13 7h8m0 0v8m0-8l-8 8-4-4-6 6" />
            </svg>
        </a>
    @endif
</div>

@once
    @push('scripts')
    <script nonce="{{ request()->attributes->get('csp_nonce') }}">
        document.addEventListener('alpine:init', () => {
            Alpine.data('hybridSyncBadge', (config) => ({
                statusUrl: config.statusUrl,
                triggerUrl: config.triggerUrl,
                syncEnabled: config.syncEnabled,
                nodeRole: config.nodeRole,
                remoteConfigured: config.remoteConfigured,
                remoteReachable: config.initialRemoteReachable,
                compact: config.compact,
                isOnline: navigator.onLine,
                isSyncing: false,
                pendingCount: 0,
                failedCount: 0,
                lastSyncedAt: null,
                pollInterval: null,

                init() {
                    window.addEventListener('online', () => {
                        this.isOnline = true;
                        this.fetchStatus(true);
                    });
                    window.addEventListener('offline', () => {
                        this.isOnline = false;
                    });

                    if (this.syncEnabled) {
                        this.fetchStatus(true);
                        this.pollInterval = setInterval(() => {
                            if (this.isOnline && document.visibilityState === 'visible') {
                                this.fetchStatus(false);
                            }
                        }, 10000);
                    }
                },

                destroy() {
                    if (this.pollInterval) {
                        clearInterval(this.pollInterval);
                    }
                },

                async fetchStatus(probe = false) {
                    if (!this.isOnline || !this.syncEnabled) return;
                    try {
                        const url = probe ? `${this.statusUrl}?probe=1` : this.statusUrl;
                        const res = await fetch(url, {
                            headers: { 'Accept': 'application/json', 'X-Requested-With': 'XMLHttpRequest' }
                        });
                        if (res.ok) {
                            const json = await res.json();
                            if (json.success && json.data) {
                                this.syncEnabled = Boolean(json.data.enabled);
                                this.pendingCount = json.data.pending_count ?? 0;
                                this.failedCount = json.data.failed_count ?? 0;
                                this.lastSyncedAt = json.data.last_synced_at;
                                this.remoteConfigured = Boolean(json.data.remote_configured);
                                if (json.data.remote_reachable !== undefined) {
                                    this.remoteReachable = json.data.remote_reachable;
                                }
                            }
                        }
                    } catch (e) {
                        // Biarkan offline/poll silent tanpa spam console
                    }
                },

                async triggerSync() {
                    if (!this.isOnline || !this.syncEnabled || this.isSyncing) return;
                    this.isSyncing = true;
                    try {
                        const csrf = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content');
                        const res = await fetch(this.triggerUrl, {
                            method: 'POST',
                            headers: {
                                'Accept': 'application/json',
                                'Content-Type': 'application/json',
                                'X-Requested-With': 'XMLHttpRequest',
                                ...(csrf ? { 'X-CSRF-TOKEN': csrf } : {})
                            }
                        });
                        const json = await res.json();
                        if (res.ok && json.success) {
                            if (json.data) {
                                this.pendingCount = json.data.pending_count ?? 0;
                                this.failedCount = json.data.failed_count ?? 0;
                                this.lastSyncedAt = json.data.last_synced_at;
                                this.remoteConfigured = Boolean(json.data.remote_configured);
                                if (json.data.remote_reachable !== undefined) {
                                    this.remoteReachable = json.data.remote_reachable;
                                }
                            }
                            this.notify(json.message || 'Sinkronisasi berhasil dijalankan.', 'success');
                        } else {
                            this.notify(json.message || 'Gagal menjalankan sinkronisasi.', 'error');
                        }
                    } catch (e) {
                        this.notify('Koneksi terputus saat sinkronisasi.', 'error');
                    } finally {
                        this.isSyncing = false;
                    }
                },

                notify(message, type = 'info') {
                    if (typeof window.showToast === 'function') {
                        window.showToast(message, type);
                    } else if (window.Livewire && typeof window.Livewire.dispatch === 'function') {
                        window.Livewire.dispatch('alert', { type, message });
                    }
                },

                get dotColorClass() {
                    if (!this.syncEnabled) return 'bg-up-text-muted';
                    if (!this.isOnline || this.remoteReachable === false || this.failedCount > 0) return 'bg-up-red';
                    if (!this.remoteConfigured || this.isSyncing || this.pendingCount > 0) return 'bg-up-amber';
                    return 'bg-up-mint';
                },

                get badgeClasses() {
                    if (!this.syncEnabled) {
                        return 'text-up-text-muted hover:bg-up-bg-hover';
                    }
                    if (!this.isOnline || this.remoteReachable === false || this.failedCount > 0) {
                        return 'bg-up-red/10 text-up-red hover:bg-up-red/18';
                    }
                    if (!this.remoteConfigured || this.isSyncing || this.pendingCount > 0) {
                        return 'bg-up-amber/10 text-up-amber hover:bg-up-amber/18';
                    }
                    return 'bg-up-mint/10 text-up-mint hover:bg-up-mint/18';
                },

                get labelText() {
                    if (!this.syncEnabled) return this.compact ? 'Off' : 'Sync Nonaktif';
                    if (!this.isOnline) return 'Offline';
                    if (!this.remoteConfigured) return this.compact ? 'No URL' : 'Remote Belum Diatur';
                    if (this.remoteReachable === false) return this.compact ? 'Putus' : 'Cloud Terputus';
                    if (this.isSyncing) return 'Sinkron...';
                    if (this.failedCount > 0) return 'Gagal';
                    if (this.pendingCount > 0) return 'Antri';
                    return this.compact ? 'Sync OK' : 'Tersinkron';
                },

                get tooltipText() {
                    if (!this.syncEnabled) return 'Hybrid Sync tidak aktif pada node ini.';
                    if (!this.isOnline) return 'Perangkat offline. Transaksi lokal disimpan di outbox untuk disinkronkan saat online.';
                    if (!this.remoteConfigured) return 'URL server remote (SYNC_REMOTE_URL) belum diatur di Pengaturan Integrasi.';
                    if (this.remoteReachable === false) return 'Server Cloud tidak terjangkau. Klik untuk mencoba sinkronisasi ulang.';
                    if (this.failedCount > 0) return `Ada ${this.failedCount} event gagal sinkron. Klik untuk retry.`;
                    if (this.pendingCount > 0) return `${this.pendingCount} event menunggu di outbox. Klik untuk sinkron sekarang.`;
                    return 'Terhubung ke Cloud' + (this.lastSyncedAt ? ' · Terakhir: ' + this.lastSyncedAt : '');
                }
            }));
        });
    </script>
    @endpush
@endonce
@endif
