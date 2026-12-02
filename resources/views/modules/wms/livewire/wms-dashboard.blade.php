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
    {{-- Unified Responsive Quick Action Toolbar (1 DOM) --}}
    <div class="border-b border-up-border pb-4">
        <div class="flex items-center gap-2 overflow-x-auto lg:overflow-visible flex-nowrap lg:flex-wrap scrollbar-none py-1 -my-1">
            @if(in_array($activeTab, ['produk', 'stok']))
                @canany(['pengaturan.manage', 'user.view'])
                    <a
                        href="/app/pengaturan?tab=cabang"
                        wire:navigate
                        class="px-3.5 py-2.5 rounded-xl bg-up-bg-muted border border-up-border hover:bg-up-bg-hover text-up-text font-bold text-xs transition-[transform,background-color] active:scale-[0.97] min-h-[44px] inline-flex items-center gap-1.5 cursor-pointer whitespace-nowrap shrink-0"
                        title="Kelola Lokasi Rak di Pengaturan"
                    >
                        <svg class="w-4 h-4 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.75" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M4 6h16M4 12h16M4 18h16M7 6v12M17 6v12"/></svg>
                        <span>Atur Rak</span>
                    </a>
                @endcanany
                @can('wms.create')
                    <a
                        href="/app/wms/import-export"
                        wire:navigate
                        class="px-3.5 py-2.5 rounded-xl bg-up-bg-muted border border-up-border hover:bg-up-bg-hover text-up-text font-bold text-xs transition-[transform,background-color] active:scale-[0.97] min-h-[44px] inline-flex items-center gap-1.5 cursor-pointer whitespace-nowrap shrink-0"
                        title="Export &amp; Import Master Produk"
                    >
                        <svg class="w-4 h-4 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.75" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M4 16v2a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2v-2M7 10l5 5m0 0 5-5m-5 5V3"/></svg>
                        <span>Import Excel</span>
                    </a>
                    <a
                        href="/app/wms/import-export/foto"
                        wire:navigate
                        class="px-3.5 py-2.5 rounded-xl bg-up-primary/10 hover:bg-up-primary/20 text-up-primary border border-up-primary/30 font-bold text-xs transition-[transform,background-color] active:scale-[0.97] min-h-[44px] inline-flex items-center gap-1.5 cursor-pointer whitespace-nowrap shrink-0"
                        title="Upload Massal Foto Produk"
                    >
                        <svg class="w-4 h-4 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.75" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="m2.25 15.75 5.159-5.159a2.25 2.25 0 0 1 3.182 0l5.159 5.159m-1.5-1.5 1.409-1.409a2.25 2.25 0 0 1 3.182 0l2.909 2.909m-18 3.75h16.5a1.5 1.5 0 0 0 1.5-1.5V6a1.5 1.5 0 0 0-1.5-1.5H3.75A1.5 1.5 0 0 0 2.25 6v12a1.5 1.5 0 0 0 1.5 1.5Zm10.5-11.25h.008v.008h-.008V8.25Zm.375 0a.375.375 0 1 1-.75 0 .375.375 0 0 1 .75 0Z"/></svg>
                        <span>Import Foto</span>
                    </a>

                    <div class="relative shrink-0" x-data="{ openExport: false }" @click.outside="openExport = false">
                        <button
                            type="button"
                            @click="openExport = !openExport"
                            class="px-3.5 py-2.5 rounded-xl bg-up-mint/15 hover:bg-up-mint/25 text-up-mint border border-up-mint/30 font-bold text-xs transition-[transform,background-color] active:scale-[0.97] min-h-[44px] inline-flex items-center gap-1.5 cursor-pointer whitespace-nowrap"
                            title="Menu Export Data Master Produk"
                        >
                            <svg class="w-4 h-4 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.75" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M4 16v2a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2v-2m-5-8-5-5m0 0L7 8m5-5v12"/></svg>
                            <span>Export</span>
                            <svg class="w-3.5 h-3.5 transition-transform duration-150" :class="openExport ? 'rotate-180' : ''" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M19 9l-7 7-7-7"/></svg>
                        </button>

                        <div
                            x-show="openExport"
                            x-cloak
                            x-transition:enter="transition-[opacity,transform] ease-out duration-150"
                            x-transition:enter-start="opacity-0 scale-95"
                            x-transition:enter-end="opacity-100 scale-100"
                            x-transition:leave="transition-[opacity,transform] ease-in duration-100"
                            x-transition:leave-start="opacity-100 scale-100"
                            x-transition:leave-end="opacity-0 scale-95"
                            class="fixed sm:absolute right-4 sm:right-0 z-50 mt-2 w-64 rounded-2xl bg-up-bg-surface text-up-text border border-up-border shadow-2xl py-2 origin-top-right"
                        >
                            <div class="px-3 py-1.5 text-[11px] uppercase tracking-wider text-up-mint font-bold flex items-center justify-between">
                                <span>Export Semua</span>
                                <span class="text-[11px] font-normal text-up-text-muted">Sesuai Filter</span>
                            </div>
                            <button type="button" @click="openExport = false; $dispatch('wms-export-master', { format: 'xlsx' })" class="w-full text-left px-3 py-2.5 min-h-[40px] text-xs hover:bg-up-bg-hover flex items-center gap-2 cursor-pointer transition-colors">
                                <svg class="w-4 h-4 text-up-mint shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.75" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M9 17v-2m3 2v-4m3 4v-6m2 10H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"/></svg>
                                <span>Semua Produk (Excel .xlsx)</span>
                            </button>
                            <button type="button" @click="openExport = false; $dispatch('wms-export-master', { format: 'csv' })" class="w-full text-left px-3 py-2.5 min-h-[40px] text-xs hover:bg-up-bg-hover flex items-center gap-2 cursor-pointer transition-colors">
                                <svg class="w-4 h-4 text-up-text-secondary shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.75" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M7 21h10a2 2 0 002-2V9.414a1 1 0 00-.293-.707l-5.414-5.414A1 1 0 0012.586 3H7a2 2 0 00-2 2v14a2 2 0 002 2z"/></svg>
                                <span>Semua Produk (CSV)</span>
                            </button>
                            <div class="my-1.5 border-t border-up-border"></div>
                            <div class="px-3 py-1.5 text-[11px] uppercase tracking-wider text-up-amber font-bold">
                                Export Item Terpilih
                            </div>
                            <button type="button" @click="openExport = false; $dispatch('wms-export-terpilih', { format: 'xlsx' })" class="w-full text-left px-3 py-2.5 min-h-[40px] text-xs hover:bg-up-bg-hover flex items-center gap-2 cursor-pointer transition-colors">
                                <svg class="w-4 h-4 text-up-amber shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.75" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M9 17v-2m3 2v-4m3 4v-6m2 10H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"/></svg>
                                <span>Item Terpilih (Excel .xlsx)</span>
                            </button>
                            <button type="button" @click="openExport = false; $dispatch('wms-export-terpilih', { format: 'csv' })" class="w-full text-left px-3 py-2.5 min-h-[40px] text-xs hover:bg-up-bg-hover flex items-center gap-2 cursor-pointer transition-colors">
                                <svg class="w-4 h-4 text-up-text-secondary shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.75" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M7 21h10a2 2 0 002-2V9.414a1 1 0 00-.293-.707l-5.414-5.414A1 1 0 0012.586 3H7a2 2 0 00-2 2v14a2 2 0 002 2z"/></svg>
                                <span>Item Terpilih (CSV)</span>
                            </button>
                        </div>
                    </div>

                    <button
                        type="button"
                        @click="$dispatch('wms-produk-modal')"
                        class="px-4 py-2.5 rounded-xl bg-up-primary hover:bg-up-primary-dark text-white font-bold text-xs shadow-sm shadow-up-primary/20 transition-[transform,background-color] active:scale-[0.97] min-h-[44px] inline-flex items-center gap-1.5 cursor-pointer whitespace-nowrap shrink-0 ml-auto lg:ml-0"
                    >
                        <svg class="w-4 h-4 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M12 4v16m8-8H4"/></svg>
                        <span>+ Tambah Produk</span>
                    </button>
                @endcan
            @elseif($activeTab === 'transfer')
                @can('wms.transfer')
                    <button
                        type="button"
                        @click="$dispatch('wms-transfer-baru')"
                        class="px-4 py-2.5 rounded-xl bg-up-accent hover:brightness-95 text-white font-bold text-xs shadow-sm transition-[transform,filter] active:scale-[0.97] min-h-[44px] inline-flex items-center justify-center gap-2 cursor-pointer whitespace-nowrap shrink-0"
                    >
                        <svg class="w-4 h-4 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M12 4v16m8-8H4"/></svg>
                        <span>Buat Transfer Baru</span>
                    </button>
                @endcan
            @elseif($activeTab === 'opname')
                @can('wms.opname')
                    <button
                        type="button"
                        @click="$dispatch('wms-opname-baru')"
                        class="px-4 py-2.5 rounded-xl bg-up-primary hover:bg-up-primary-dark text-white font-bold text-xs shadow-sm transition-[transform,background-color] active:scale-[0.97] min-h-[44px] inline-flex items-center justify-center gap-2 cursor-pointer whitespace-nowrap shrink-0"
                    >
                        <svg class="w-4 h-4 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M12 4v16m8-8H4"/></svg>
                        <span>Mulai Stock Opname</span>
                    </button>
                @endcan
            @elseif($activeTab === 'po')
                @can('wms.create')
                    <button
                        type="button"
                        @click="$dispatch('wms-procurement-modal')"
                        class="px-3.5 py-2.5 rounded-xl bg-up-primary/15 hover:bg-up-primary/25 text-up-primary border border-up-primary/30 font-bold text-xs transition-[transform,background-color] active:scale-[0.97] min-h-[44px] inline-flex items-center justify-center gap-1.5 cursor-pointer whitespace-nowrap shrink-0"
                        title="Rekomendasi Pengadaan Stok (ABC, ROP, Min-Max, JIT)"
                    >
                        <svg class="w-4 h-4 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.75" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M9 19v-6a2 2 0 00-2-2H5a2 2 0 00-2 2v6a2 2 0 002 2h2a2 2 0 002-2zm0 0V9a2 2 0 012-2h2a2 2 0 012 2v10m-6 0a2 2 0 002 2h2a2 2 0 002-2m0 0V5a2 2 0 012-2h2a2 2 0 012 2v14a2 2 0 01-2 2h-2a2 2 0 01-2-2z"/></svg>
                        <span>Rekomendasi Pengadaan</span>
                    </button>
                    <button
                        type="button"
                        @click="$dispatch('wms-supplier-baru')"
                        class="px-3.5 py-2.5 rounded-xl bg-up-bg-muted hover:bg-up-bg-hover text-up-text border border-up-border font-bold text-xs transition-[transform,background-color] active:scale-[0.97] min-h-[44px] inline-flex items-center justify-center gap-1 cursor-pointer whitespace-nowrap shrink-0"
                    >
                        <span>+ Supplier</span>
                    </button>
                    <button
                        type="button"
                        @click="$dispatch('wms-po-baru')"
                        class="px-4 py-2.5 rounded-xl bg-up-accent hover:brightness-95 text-white font-bold text-xs transition-[transform,filter] active:scale-[0.97] min-h-[44px] inline-flex items-center justify-center gap-1 cursor-pointer whitespace-nowrap shrink-0"
                    >
                        <span>+ Buat PO</span>
                    </button>
                @endcan
            @elseif($activeTab === 'grn')
                <button
                    type="button"
                    @click="$dispatch('wms-search-modal')"
                    class="px-4 py-2.5 rounded-xl bg-up-bg-muted hover:bg-up-bg-hover text-up-text border border-up-border font-bold text-xs min-h-[44px] inline-flex items-center justify-center gap-2 cursor-pointer transition-[transform,background-color] active:scale-[0.97] whitespace-nowrap shrink-0"
                >
                    <svg class="w-4 h-4 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.75" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"/></svg>
                    <span>Cari Dokumen &amp; Scan Barcode</span>
                </button>
            @elseif($activeTab === 'retur')
                @can('wms.create')
                    <button
                        type="button"
                        @click="$wire.set('activeTab', 'retur'); $nextTick(() => { const btn = document.querySelector('[wire\\:click=\'bukaModalTambah\']'); if (btn) btn.click(); })"
                        class="px-4 py-2.5 rounded-xl bg-up-red hover:brightness-95 text-white font-bold text-xs shadow-sm transition-[transform,filter] active:scale-[0.97] min-h-[44px] inline-flex items-center justify-center gap-2 cursor-pointer whitespace-nowrap shrink-0"
                    >
                        <span>+ Buat Retur Pembelian</span>
                    </button>
                @endcan
            @endif
        </div>
    </div>

    {{-- TAB CONTENT: Lazy Unmount On-Demand --}}
    <div wire:loading.delay wire:target="activeTab, pindahTab" class="w-full py-8 text-center">
        <div class="inline-flex items-center gap-2.5 px-4 py-2 rounded-2xl bg-up-bg-surface border border-up-border shadow-md">
            <svg class="w-4 h-4 text-up-primary animate-spin" fill="none" viewBox="0 0 24 24" aria-hidden="true">
                <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle>
                <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4zm2 5.291A7.962 7.962 0 014 12H0c0 3.042 1.135 5.824 3 7.938l3-2.647z"></path>
            </svg>
            <span class="text-xs font-semibold text-up-text-secondary">Memuat modul WMS...</span>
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
