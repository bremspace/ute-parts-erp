<div class="space-y-6" wire:poll.60s
     x-data="{
        showCustomizer: false,
        dragKey: null,
        overKey: null,
        defaultOrder: ['kpi_metrics', 'charts_omzet_kategori', 'operational_funnel', 'feed_transaksi_harga', 'analisis_penjualan', 'role_specific'],
        layoutConfig: {
            kpi_metrics: { visible: true, label: '4 Kartu KPI Utama' },
            charts_omzet_kategori: { visible: true, label: 'Tren Omzet 30 Hari & Komposisi Produk' },
            operational_funnel: { visible: true, label: 'Status Servis & Umur Piutang' },
            feed_transaksi_harga: { visible: true, label: 'Perubahan Harga & Transaksi Terkini' },
            analisis_penjualan: { visible: true, label: 'Data & Analisis Penjualan' },
            role_specific: { visible: true, label: 'Widget Sesuai Role (Kasir/Finance/dsb)' }
        },
        widgetOrder: ['kpi_metrics', 'charts_omzet_kategori', 'operational_funnel', 'feed_transaksi_harga', 'analisis_penjualan', 'role_specific'],
        init() {
            try {
                const savedOrder = JSON.parse(localStorage.getItem('ute-dash-order'));
                if (Array.isArray(savedOrder) && savedOrder.length > 0) {
                    const merged = savedOrder.filter(k => this.defaultOrder.includes(k));
                    this.defaultOrder.forEach(k => { if (!merged.includes(k)) merged.push(k); });
                    this.widgetOrder = merged;
                }
                const savedVis = JSON.parse(localStorage.getItem('ute-dash-visibility'));
                if (savedVis && typeof savedVis === 'object') {
                    Object.keys(this.layoutConfig).forEach(k => {
                        if (typeof savedVis[k] === 'boolean') {
                            this.layoutConfig[k].visible = savedVis[k];
                        }
                    });
                }
            } catch (e) {}
        },
        saveLayout() {
            try {
                localStorage.setItem('ute-dash-order', JSON.stringify(this.widgetOrder));
                const vis = {};
                Object.keys(this.layoutConfig).forEach(k => vis[k] = this.layoutConfig[k].visible);
                localStorage.setItem('ute-dash-visibility', JSON.stringify(vis));
            } catch (e) {}
        },
        toggleVisibility(key) {
            if (this.layoutConfig[key]) {
                this.layoutConfig[key].visible = !this.layoutConfig[key].visible;
                this.saveLayout();
            }
        },
        moveUp(index) {
            if (index <= 0) return;
            const arr = [...this.widgetOrder];
            [arr[index - 1], arr[index]] = [arr[index], arr[index - 1]];
            this.widgetOrder = arr;
            this.saveLayout();
        },
        moveDown(index) {
            if (index >= this.widgetOrder.length - 1) return;
            const arr = [...this.widgetOrder];
            [arr[index + 1], arr[index]] = [arr[index], arr[index + 1]];
            this.widgetOrder = arr;
            this.saveLayout();
        },
        resetLayout() {
            this.widgetOrder = [...this.defaultOrder];
            Object.keys(this.layoutConfig).forEach(k => this.layoutConfig[k].visible = true);
            this.saveLayout();
        },
        onDragStart(key) { this.dragKey = key; },
        onDrop(targetKey) {
            if (!this.dragKey || this.dragKey === targetKey) { this.overKey = null; return; }
            const arr = [...this.widgetOrder];
            const fromIdx = arr.indexOf(this.dragKey);
            const toIdx = arr.indexOf(targetKey);
            if (fromIdx > -1 && toIdx > -1) {
                arr.splice(fromIdx, 1);
                arr.splice(toIdx, 0, this.dragKey);
                this.widgetOrder = arr;
                this.saveLayout();
            }
            this.dragKey = null;
            this.overKey = null;
        }
     }">

    @php
        $palette = ['#5B4FE9', '#1FBF8F', '#E8873B', '#F5A623', '#3B82F6', '#EC4899', '#8B5CF6', '#14B8A6'];
        $jam = now()->hour;
        $salam = $jam < 11 ? 'Selamat Pagi' : ($jam < 15 ? 'Selamat Siang' : ($jam < 19 ? 'Selamat Sore' : 'Selamat Malam'));
    @endphp

    {{-- Header Greeting & Quick Actions Bar --}}
    <div class="ui-v2 bg-up-bg-surface border border-up-border rounded-2xl p-4 sm:p-5 flex flex-col sm:flex-row sm:items-center justify-between gap-4">
        <div class="space-y-1.5 min-w-0">
            <div class="flex flex-wrap items-center justify-between sm:justify-start gap-2">
                <span class="inline-flex items-center gap-1.5 px-2.5 py-0.5 rounded-full text-xs font-semibold uppercase tracking-wider bg-up-bg-muted border border-up-border text-up-text-secondary">
                    <span class="w-2 h-2 rounded-full bg-emerald-500" aria-hidden="true"></span>
                    Cabang Aktif &middot; Real-Time
                </span>
                <button type="button" @click="showCustomizer = true"
                    class="sm:hidden inline-flex items-center gap-1.5 px-3 py-1.5 rounded-xl bg-up-bg-muted border border-up-border text-xs font-semibold text-up-text min-h-[40px] cursor-pointer">
                    <svg class="w-4 h-4 text-up-primary" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M12 6V4m0 2a2 2 0 100 4m0-4a2 2 0 110 4m-6 8a2 2 0 100-4m0 4a2 2 0 110-4m0 4v2m0-6V4m6 6v10m6-2a2 2 0 100-4m0 4a2 2 0 110-4m0 4v2m0-6V4"/>
                    </svg>
                    <span>Atur Widget</span>
                </button>
            </div>
            <h1 class="text-lg sm:text-2xl font-bold text-up-text tracking-tight truncate">
                {{ $salam }}, <span class="text-up-primary">{{ auth()->user()->name ?? 'Rekan' }}</span>
            </h1>
            <p class="text-xs sm:text-sm text-up-text-secondary">
                Pantau performa penjualan, antrian bengkel, dan metrik keuangan cabang secara langsung.
            </p>
        </div>

        <div class="flex flex-wrap items-center gap-2 shrink-0">
            <button type="button" @click="showCustomizer = true"
                class="hidden sm:inline-flex items-center gap-2 px-3.5 py-2 rounded-xl bg-up-bg-muted hover:bg-up-bg-hover border border-up-border text-xs font-semibold text-up-text transition-colors min-h-[40px] cursor-pointer">
                <svg class="w-4 h-4 text-up-primary" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2" aria-hidden="true">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M12 6V4m0 2a2 2 0 100 4m0-4a2 2 0 110 4m-6 8a2 2 0 100-4m0 4a2 2 0 110-4m0 4v2m0-6V4m6 6v10m6-2a2 2 0 100-4m0 4a2 2 0 110-4m0 4v2m0-6V4"/>
                </svg>
                <span>Atur Widget</span>
            </button>
            @canany(['pos.view', 'pos.view-own', 'pos.create'])
                <a href="/app/pos"
                   class="flex-1 sm:flex-none justify-center min-h-[40px] inline-flex items-center gap-1.5 px-4 py-2 rounded-xl bg-up-primary hover:opacity-90 text-white text-xs font-semibold shadow-xs transition-opacity">
                    <svg class="w-4 h-4 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M3 3h2l.4 2M7 13h10l4-8H5.4M7 13L5.4 5M7 13l-2.293 2.293c-.63.63-.184 1.707.707 1.707H17m0 0a2 2 0 100 4 2 2 0 000-4zm-8 2a2 2 0 11-4 0 2 2 0 014 0z"/>
                    </svg>
                    <span>Buka POS Kasir</span>
                </a>
            @endcanany
            @canany(['servis.view', 'servis.view-own'])
                <a href="/app/servis"
                   class="flex-1 sm:flex-none justify-center min-h-[40px] inline-flex items-center gap-1.5 px-4 py-2 rounded-xl bg-up-bg-muted hover:bg-up-bg-hover border border-up-border text-xs font-semibold text-up-text transition-colors">
                    <svg class="w-4 h-4 shrink-0 text-amber-600 dark:text-amber-400" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M10.325 4.317c.426-1.756 2.924-1.756 3.35 0a1.724 1.724 0 002.573 1.066c1.543-.94 3.31.826 2.37 2.37a1.724 1.724 0 001.065 2.572c1.756.426 1.756 2.924 0 3.35a1.724 1.724 0 00-1.066 2.573c.94 1.543-.826 3.31-2.37 2.37a1.724 1.724 0 00-2.572 1.065c-.426 1.756-2.924 1.756-3.35 0a1.724 1.724 0 00-2.573-1.066c-1.543.94-3.31-.826-2.37-2.37a1.724 1.724 0 00-1.065-2.572c-1.756-.426-1.756-2.924 0-3.35a1.724 1.724 0 001.066-2.573c-.94-1.543.826-3.31 2.37-2.37.996.608 2.296.07 2.572-1.065z"/>
                        <path stroke-linecap="round" stroke-linejoin="round" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"/>
                    </svg>
                    <span>Antrian Servis</span>
                </a>
            @endcanany
        </div>
    </div>

    {{-- Container Widget Dinamis (Mengikuti Urutan & Visibilitas dari Alpine) --}}
    <div class="flex flex-col gap-6">
        @include('modules.dashboard.livewire.partials.kpi-metrics')
        @include('modules.dashboard.livewire.partials.charts-omzet-kategori')
        @include('modules.dashboard.livewire.partials.operational-funnel')
        @include('modules.dashboard.livewire.partials.feed-transaksi-harga')
        @include('modules.dashboard.livewire.partials.analisis-penjualan')
        @include('modules.dashboard.livewire.partials.role-specific')
    </div>

    @include('modules.dashboard.livewire.partials.customizer-drawer')
</div>
