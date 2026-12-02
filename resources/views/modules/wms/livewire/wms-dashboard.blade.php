<div class="space-y-6"
    x-data="{
        subModul: @js(in_array($activeTab, ['stok', 'produk', 'monitoring_harga']) ? 'inventori' : (in_array($activeTab, ['transfer', 'opname']) ? 'operasional' : 'pengadaan')),
        setSubModul(modul) {
            this.subModul = modul;
            const currentTab = $wire.get('activeTab');
            if (modul === 'inventori' && !['stok', 'produk', 'monitoring_harga'].includes(currentTab)) {
                $wire.set('activeTab', 'produk');
            } else if (modul === 'operasional' && !['transfer', 'opname'].includes(currentTab)) {
                $wire.set('activeTab', 'transfer');
            } else if (modul === 'pengadaan' && !['po', 'grn', 'retur', 'histori_po'].includes(currentTab)) {
                $wire.set('activeTab', 'po');
            }
        }
    }"
    x-init="$watch('$wire.activeTab', value => {
        if (['stok', 'produk', 'monitoring_harga'].includes(value)) subModul = 'inventori';
        else if (['transfer', 'opname'].includes(value)) subModul = 'operasional';
        else if (['po', 'grn', 'retur', 'histori_po'].includes(value)) subModul = 'pengadaan';
    })"
>
    <div>
    <!-- Header dengan quick action; navigasi ada di sidebar -->
    <div class="border-b border-black/10 dark:border-white/5 pb-4 space-y-3">
        <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3">
            <!-- Tab-specific Quick Action (Desktop) -->
            <div class="hidden lg:flex items-center gap-2 flex-shrink-0">
                @if(in_array($activeTab, ['produk', 'stok']))
                    <div class="flex items-center gap-2">
                        @canany(['pengaturan.manage', 'user.view'])
                        <a href="/app/pengaturan?tab=cabang" wire:navigate class="px-3.5 sm:px-4 py-2.5 rounded-xl bg-black/5 dark:bg-white/5 border border-black/10 dark:border-white/10 hover:bg-black/10 dark:hover:bg-white/10 text-ink-700 dark:text-ink-200 font-bold text-xs transition-[transform,background-color] active:scale-[0.97] min-h-[44px] flex items-center gap-1.5 cursor-pointer whitespace-nowrap" title="Kelola Lokasi Rak di Pengaturan">
                            <svg class="w-4 h-4 flex-shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.75"><path stroke-linecap="round" stroke-linejoin="round" d="M4 6h16M4 12h16M4 18h16M7 6v12M17 6v12"/></svg>
                            <span>Atur Rak</span>
                        </a>
                        @endcanany
                        @can('wms.create')
                        {{-- Import/Export dipindah ke sidebar "Import / Export Master"; Export item terpilih ada di toolbar sticky master produk. --}}
                        <button
                            @click="$dispatch('wms-produk-modal')"
                            class="px-4 py-2.5 rounded-xl bg-up-mint hover:opacity-90 text-ink-950 font-bold text-xs shadow-md shadow-up-mint/20 transition-[transform,opacity] active:scale-[0.97] min-h-[44px] flex items-center gap-1.5 cursor-pointer whitespace-nowrap"
                        >
                            <span>+ Tambah Produk</span>
                        </button>
                        @endcan
                    </div>
                @elseif($activeTab === 'transfer')
                    @can('wms.transfer')
                    <button
                        @click="$dispatch('wms-transfer-baru')"
                        class="px-4 py-2.5 rounded-xl bg-up-accent hover:opacity-90 text-white font-bold text-xs shadow-md shadow-up-accent/25 transition-[transform,opacity] active:scale-[0.97] min-h-[44px] flex items-center justify-center gap-2 cursor-pointer whitespace-nowrap"
                    >
                        <span>+ Buat Transfer Baru</span>
                    </button>
                    @endcan
                @elseif($activeTab === 'opname')
                    @can('wms.opname')
                    <button
                        @click="$dispatch('wms-opname-baru')"
                        class="px-4 py-2.5 rounded-xl bg-up-primary hover:bg-up-primary-dark text-white font-bold text-xs shadow-md shadow-up-primary/25 transition-[transform,background-color] active:scale-[0.97] min-h-[44px] flex items-center justify-center gap-2 cursor-pointer whitespace-nowrap"
                    >
                        <span>+ Mulai Stock Opname</span>
                    </button>
                    @endcan
                @elseif($activeTab === 'po')
                    @can('wms.create')
                    <div class="flex items-center gap-2">
                        <button @click="$dispatch('wms-procurement-modal')" class="px-3.5 sm:px-4 py-2.5 rounded-xl bg-purple-500/15 hover:bg-purple-500/25 text-purple-300 border border-purple-500/30 font-bold text-xs transition-[transform,background-color] active:scale-[0.97] min-h-[44px] flex items-center justify-center gap-1.5 cursor-pointer whitespace-nowrap" title="Rekomendasi Pengadaan Stok (ABC, ROP, Min-Max, JIT)">
                            <span>📊</span>
                            <span>Rekomendasi Pengadaan</span>
                        </button>
                        <button @click="$dispatch('wms-supplier-baru')" class="px-3.5 sm:px-4 py-2.5 rounded-xl bg-black/5 dark:bg-white/5 hover:bg-black/10 dark:hover:bg-white/10 text-ink-700 dark:text-ink-200 border border-black/10 dark:border-white/10 font-bold text-xs transition-[transform,background-color] active:scale-[0.97] min-h-[44px] flex items-center justify-center cursor-pointer whitespace-nowrap">+ Supplier</button>
                        <button @click="$dispatch('wms-po-baru')" class="px-4 py-2.5 rounded-xl bg-up-accent hover:opacity-90 text-white font-bold text-xs transition-[transform,opacity] active:scale-[0.97] min-h-[44px] flex items-center justify-center cursor-pointer whitespace-nowrap">+ Buat PO</button>
                    </div>
                    @endcan
                @endif
            </div>
        </div>

            <!-- Tab-specific Quick Action (Mobile/Tablet) -->
            <div class="lg:hidden w-full flex-shrink-0">
                @if(in_array($activeTab, ['produk', 'stok']))
                    <div class="flex items-center gap-2 w-full">
                        @canany(['pengaturan.manage', 'user.view'])
                        <a href="/app/pengaturan?tab=cabang" wire:navigate class="px-3 py-2.5 rounded-xl bg-black/5 dark:bg-white/5 border border-black/10 dark:border-white/10 hover:bg-black/10 dark:hover:bg-white/10 text-ink-700 dark:text-ink-200 font-bold text-xs transition-[transform,background-color] active:scale-[0.97] min-h-[44px] flex items-center justify-center gap-1 cursor-pointer whitespace-nowrap" title="Kelola Lokasi Rak di Pengaturan">
                            <span>🏬</span>
                            <span>Rak</span>
                        </a>
                        @endcanany
                        @can('wms.create')
                        {{-- Import/Export dipindah ke sidebar "Import / Export Master"; Export tetap tersedia di toolbar sticky. --}}
                        <button
                            @click="$dispatch('wms-produk-modal')"
                            class="flex-1 px-3 py-2.5 rounded-xl bg-up-mint hover:opacity-90 text-ink-950 font-bold text-xs shadow-md shadow-up-mint/20 transition-[transform,opacity] active:scale-[0.97] min-h-[44px] flex items-center justify-center gap-1.5 cursor-pointer whitespace-nowrap"
                        >
                            <span>+ Produk</span>
                        </button>
                        @endcan
                    </div>
                @elseif($activeTab === 'transfer')
                    @can('wms.transfer')
                    <button
                        @click="$dispatch('wms-transfer-baru')"
                        class="w-full px-4 py-2.5 rounded-xl bg-up-accent hover:opacity-90 text-white font-bold text-xs shadow-md shadow-up-accent/25 transition-[transform,opacity] active:scale-[0.97] min-h-[44px] flex items-center justify-center gap-2 cursor-pointer whitespace-nowrap"
                    >
                        <span>+ Buat Transfer Baru</span>
                    </button>
                    @endcan
                @elseif($activeTab === 'opname')
                    @can('wms.opname')
                    <button
                        @click="$dispatch('wms-opname-baru')"
                        class="w-full px-4 py-2.5 rounded-xl bg-up-primary hover:bg-up-primary-dark text-white font-bold text-xs shadow-md shadow-up-primary/25 transition-[transform,background-color] active:scale-[0.97] min-h-[44px] flex items-center justify-center gap-2 cursor-pointer whitespace-nowrap"
                    >
                        <span>+ Mulai Stock Opname</span>
                    </button>
                    @endcan
                @elseif($activeTab === 'po')
                    @can('wms.create')
                    <div class="flex items-center gap-1.5 w-full sm:gap-2">
                        <button
                            type="button"
                            @click="$dispatch('wms-procurement-modal')"
                            class="flex-1 min-w-0 px-2 sm:px-3 py-2.5 rounded-xl bg-purple-500/15 hover:bg-purple-500/25 text-purple-300 border border-purple-500/30 font-bold text-[11px] sm:text-xs transition-[transform,background-color] active:scale-[0.97] min-h-[44px] flex items-center justify-center gap-1 cursor-pointer whitespace-nowrap"
                            title="Rekomendasi Pengadaan Stok (ABC, ROP, Min-Max, JIT)"
                        >
                            <span class="text-xs shrink-0">📊</span>
                            <span class="truncate">Saran PO</span>
                        </button>
                        <button
                            type="button"
                            @click="$dispatch('wms-supplier-baru')"
                            class="flex-1 min-w-0 px-2 sm:px-3 py-2.5 rounded-xl bg-black/5 dark:bg-white/5 hover:bg-black/10 dark:hover:bg-white/10 text-ink-700 dark:text-ink-200 border border-black/10 dark:border-white/10 font-bold text-[11px] sm:text-xs transition-[transform,background-color] active:scale-[0.97] min-h-[44px] flex items-center justify-center gap-1 cursor-pointer whitespace-nowrap"
                        >
                            <span class="text-xs shrink-0">+</span>
                            <span class="truncate">Supplier</span>
                        </button>
                        <button
                            type="button"
                            @click="$dispatch('wms-po-baru')"
                            class="flex-1 min-w-0 px-2.5 sm:px-4 py-2.5 rounded-xl bg-up-accent hover:opacity-90 text-white font-bold text-[11px] sm:text-xs transition-[transform,opacity] active:scale-[0.97] min-h-[44px] flex items-center justify-center gap-1 cursor-pointer whitespace-nowrap shadow-sm shadow-up-accent/20"
                        >
                            <span class="text-xs shrink-0">+</span>
                            <span class="truncate">Buat PO</span>
                        </button>
                    </div>
                    @endcan
                @elseif($activeTab === 'grn')
                    <div class="flex items-center gap-2 w-full">
                        <button @click="$dispatch('wms-search-modal')" class="w-full px-3 py-2.5 rounded-xl bg-white/5 hover:bg-white/10 text-ink-300 border border-white/10 font-bold text-xs min-h-[44px] flex items-center justify-center gap-2 cursor-pointer transition active:scale-[0.97]">
                            <span>🔍</span>
                            <span>Cari Dokumen &amp; Scan Barcode</span>
                        </button>
                    </div>
                @elseif($activeTab === 'retur')
                    @can('wms.create')
                    <div class="flex items-center gap-2 w-full">
                        <button @click="$wire.set('activeTab', 'retur'); $nextTick(() => { const btn = document.querySelector('[wire\\:click=\'bukaModalTambah\']'); if (btn) btn.click(); })" class="w-full px-4 py-2.5 rounded-xl bg-up-red hover:bg-up-red/90 text-white font-bold text-xs shadow-md shadow-up-red/25 transition-[transform,opacity] active:scale-[0.97] min-h-[44px] flex items-center justify-center gap-2 cursor-pointer whitespace-nowrap">
                            <span>+ Buat Retur Pembelian</span>
                        </button>
                    </div>
                    @endcan
                @endif
            </div>
        </div>
    </div>

    <!-- TAB CONTENT: Lazy Unmount On-Demand (Hanya me-render tab aktif agar hemat memori & performa instan di semua perangkat) -->
    <div wire:loading.delay wire:target="activeTab, pindahTab" class="w-full py-8 text-center">
        <div class="inline-flex items-center gap-2.5 px-4 py-2 rounded-2xl bg-white/80 dark:bg-ink-900/80 border border-black/10 dark:border-white/10 shadow-lg backdrop-blur-md">
            <svg class="w-4 h-4 text-up-primary animate-spin" fill="none" viewBox="0 0 24 24">
                <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle>
                <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4zm2 5.291A7.962 7.962 0 014 12H0c0 3.042 1.135 5.824 3 7.938l3-2.647z"></path>
            </svg>
            <span class="text-xs font-semibold text-ink-700 dark:text-ink-300">Memuat modul WMS...</span>
        </div>
    </div>

    @if($activeTab === 'stok')
        <div key="tab-stok">
            @livewire(\App\Modules\Wms\Livewire\StokTab::class)
        </div>
    @elseif($activeTab === 'produk')
        <div key="tab-produk">
            @livewire(\App\Modules\Wms\Livewire\ProdukTab::class)
        </div>
    @elseif($activeTab === 'monitoring_harga')
        <div key="tab-monitoring-harga">
            @livewire(\App\Modules\Wms\Livewire\MonitoringHargaTab::class)
        </div>
    @elseif($activeTab === 'transfer')
        <div key="tab-transfer">
            @livewire(\App\Modules\Wms\Livewire\TransferTab::class)
        </div>
    @elseif($activeTab === 'opname')
        <div key="tab-opname">
            @livewire(\App\Modules\Wms\Livewire\OpnameTab::class)
        </div>
    @elseif($activeTab === 'po')
        <div key="tab-po">
            @livewire(\App\Modules\Wms\Livewire\PoTab::class)
        </div>
    @elseif($activeTab === 'grn')
        <div key="tab-grn">
            @livewire(\App\Modules\Wms\Livewire\GrnTab::class)
        </div>
    @elseif($activeTab === 'retur')
        <div key="tab-retur">
            @livewire(\App\Modules\Wms\Livewire\ReturnPembelianTab::class)
        </div>
    @elseif($activeTab === 'histori_po')
        <div key="tab-histori-po">
            @livewire(\App\Modules\Wms\Livewire\HistoriPengadaanTab::class)
        </div>
    @endif

    <!-- MODAL PENCARIAN PRODUK GLOBAL -->
    @livewire(\App\Modules\Wms\Livewire\ProductSearchModal::class)

    <script nonce="{{ request()->attributes->get('csp_nonce') }}">
        document.addEventListener('livewire:initialized', () => {
            Livewire.on('tab-changed', (event) => {
                if (event.url && window.location.href !== event.url) {
                    window.history.pushState(null, '', event.url);
                }
            });

            window.addEventListener('popstate', () => {
                const parts = window.location.pathname.split('/');
                const last = parts[parts.length - 1];
                if (last && @this) {
                    @this.call('pindahTab', last);
                }
            });
        });
    </script>
</div>
