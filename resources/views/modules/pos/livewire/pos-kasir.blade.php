@php
    $activeCabangId = session('cabang_id') ?? auth()->user()?->cabangs()->first()?->id ?? 1;
    $activeCabangName = \App\Modules\Rbac\Models\Cabang::find($activeCabangId)?->nama ?? 'Cabang Utama';

    $posKategoriFilterOptions = [];
    foreach ($kategoriList as $parent) {
        $posKategoriFilterOptions[] = [
            'value' => (string) $parent->id,
            'label' => $parent->nama,
            'display_label' => $parent->nama,
            'level' => 0,
            'is_parent' => true,
        ];
        foreach ($parent->children as $child) {
            $hasSub = !empty($child->children) && $child->children->isNotEmpty();
            $posKategoriFilterOptions[] = [
                'value' => (string) $child->id,
                'label' => $child->nama,
                'display_label' => $parent->nama . ' → ' . $child->nama,
                'level' => 1,
                'is_child' => true,
                'is_parent' => $hasSub,
            ];
            if ($hasSub) {
                foreach ($child->children as $grandchild) {
                    $posKategoriFilterOptions[] = [
                        'value' => (string) $grandchild->id,
                        'label' => $grandchild->nama,
                        'display_label' => $parent->nama . ' → ' . $child->nama . ' → ' . $grandchild->nama,
                        'level' => 2,
                        'is_child' => true,
                    ];
                }
            }
        }
    }

    $posBrandFilterOptions = [];
    foreach ($brandList as $b) {
        $posBrandFilterOptions[] = [
            'value' => (string) $b->id,
            'label' => $b->nama,
        ];
    }

    $posGroupedMk = \App\Modules\Wms\Models\TipeHp::groupModelsByBrand($modelKompatibelList, $filterBrandKompatibel ?: null);
    $posTipeHpFilterOptions = [];
    if (empty($filterBrandKompatibel) && count($posGroupedMk) > 1) {
        foreach ($posGroupedMk as $brandName => $models) {
            foreach ($models as $mk) {
                $posTipeHpFilterOptions[] = [
                    'value' => (string) $mk,
                    'label' => \App\Modules\Wms\Models\TipeHp::resolveLabelForModel($mk, $brandName),
                    'group' => $brandName,
                ];
            }
        }
    } else {
        foreach ($modelKompatibelList as $mk) {
            $posTipeHpFilterOptions[] = [
                'value' => (string) $mk,
                'label' => \App\Modules\Wms\Models\TipeHp::resolveLabelForModel($mk, $filterBrandKompatibel ?? null),
                'group' => $filterBrandKompatibel ?: null,
            ];
        }
    }
@endphp

<div style="display: contents;">
<div
    class="ui-v2 flex flex-col gap-2 min-w-0 flex-1 min-h-0 overflow-hidden pb-0 md:overflow-y-auto"
    x-data="{
        flexSet: {},
        searchOpen: false,
        mobileFilterOpen: false,
        mobileCrmOpen: false,
        mobileMenuOpen: false,
        desktopFilterDrawerOpen: false,
        cartViewMode: localStorage.getItem('pos_cart_view_mode') || 'card',
        setCartViewMode(mode) {
            this.cartViewMode = mode;
            localStorage.setItem('pos_cart_view_mode', mode);
        },
        init() {
            window.addEventListener('beforeunload', (e) => {
                if (this.$wire.cart && Object.keys(this.$wire.cart).length > 0) {
                    e.preventDefault();
                    e.returnValue = '';
                }
            });
        }
    }"
    @keydown.window.f4.prevent="$wire.openPaymentModal()"
    @keydown.window.f6.prevent="$wire.tahanTransaksi()"
    @keydown.window.escape.prevent="if (mobileMenuOpen) { mobileMenuOpen = false; } else if (mobileFilterOpen) { mobileFilterOpen = false; } else if (mobileCrmOpen) { mobileCrmOpen = false; } else if (searchOpen) { searchOpen = false; } else { $wire.clearCart(); }"
>
    <script nonce="{{ request()->attributes->get('csp_nonce') }}">
        window.CURRENT_USER_ID = {{ auth()->id() ?? 1 }};
        window.CURRENT_USER_NAME = @json(auth()->user()?->name ?? 'Kasir');
        window.ACTIVE_CABANG_ID = {{ $activeCabangId }};
        window.ACTIVE_CABANG_NAME = @json($activeCabangName);
    </script>

    {{-- Offline Banner & Outbox Trigger (PRD-OFFLINE-01) --}}
    <div
        x-show="!$store.posOffline.isOnline || $store.posOffline.pendingCount > 0"
        x-cloak
        class="ui-v2 flex flex-wrap items-center justify-between gap-2 px-3.5 py-2.5 rounded-2xl border text-xs transition-[background-color,border-color] duration-150"
        :class="!$store.posOffline.isOnline ? 'bg-up-amber/12 border-up-amber/30 text-up-amber' : 'bg-up-primary/10 border-up-primary/25 text-up-text'"
    >
        <div class="flex items-center gap-2 min-w-0">
            <span class="relative flex h-2 w-2 shrink-0" aria-hidden="true">
                <span class="animate-ping absolute inline-flex h-full w-full rounded-full opacity-60" :class="!$store.posOffline.isOnline ? 'bg-up-amber' : 'bg-up-mint'"></span>
                <span class="relative inline-flex rounded-full h-2 w-2" :class="!$store.posOffline.isOnline ? 'bg-up-amber' : 'bg-up-mint'"></span>
            </span>
            <span class="font-semibold truncate" x-text="!$store.posOffline.isOnline ? 'Mode Kasir Offline Mandiri: Transaksi tersimpan lokal di perangkat' : 'Koneksi Pulih: Ada antrean yang siap disinkronkan'"></span>
        </div>
        <div class="flex items-center gap-1.5 flex-wrap">
            <template x-if="!$store.posOffline.isOnline">
                <div class="flex items-center gap-1.5 flex-wrap">
                    <button
                        type="button"
                        @click="$store.posOffline.openSaleModal()"
                        class="min-h-[36px] px-2.5 py-1 rounded-lg bg-emerald-600 hover:bg-emerald-500 text-white font-semibold cursor-pointer text-xs flex items-center gap-1"
                        title="Buat transaksi kasir offline darurat"
                    >
                        <span>+ Transaksi POS</span>
                    </button>
                    <button
                        type="button"
                        @click="$store.posOffline.openPickupModal()"
                        class="min-h-[36px] px-2.5 py-1 rounded-lg bg-sky-600 hover:bg-sky-500 text-white font-semibold cursor-pointer text-xs flex items-center gap-1"
                        title="Ambil unit servis yang sudah selesai"
                    >
                        <span>+ Ambil Servis</span>
                    </button>
                    <button
                        type="button"
                        @click="$store.posOffline.openReturModal()"
                        class="min-h-[36px] px-2.5 py-1 rounded-lg bg-amber-600 hover:bg-amber-500 text-white font-semibold cursor-pointer text-xs flex items-center gap-1"
                        title="Tukar unit barang rusak 1-to-1 offline"
                    >
                        <span>+ Retur Tukar</span>
                    </button>
                </div>
            </template>
            <button
                type="button"
                @click="$store.posOffline.toggleDrawer()"
                class="min-h-[36px] px-3 py-1 rounded-xl bg-up-bg-surface hover:bg-up-bg-hover text-up-text font-semibold cursor-pointer flex items-center gap-1.5 border border-up-border active:scale-[0.97] transition-[background-color,transform] duration-150"
            >
                <span>Antrean Outbox</span>
                <span
                    class="px-1.5 py-0.5 rounded-md text-[11px] font-mono font-bold tabular-nums leading-none"
                    :class="$store.posOffline.pendingCount > 0 ? 'bg-up-red/20 text-up-red' : 'bg-up-mint/20 text-up-mint'"
                    x-text="$store.posOffline.pendingCount"
                ></span>
            </button>
            <template x-if="$store.posOffline.isOnline && $store.posOffline.pendingCount > 0">
                <button
                    type="button"
                    @click="$store.posOffline.triggerAutoSync()"
                    :disabled="$store.posOffline.isSyncing"
                    class="min-h-[36px] px-3 py-1 rounded-xl bg-up-primary hover:bg-up-primary-dark text-white font-semibold cursor-pointer active:scale-[0.97] transition-[background-color,transform] duration-150 disabled:opacity-50"
                >
                    <span x-text="$store.posOffline.isSyncing ? 'Sinkronisasi...' : 'Sinkronkan Sekarang'"></span>
                </button>
            </template>
        </div>
    </div>

    {{-- Drawer Antrean Outbox Modal (Opaque) --}}
    <div
        x-show="$store.posOffline.drawerOpen"
        x-cloak
        role="dialog"
        aria-modal="true"
        aria-label="Antrean Transaksi Offline"
        class="ui-v2 fixed inset-0 z-50 flex items-center justify-end bg-slate-950/65"
        @click.self="$store.posOffline.drawerOpen = false"
        @keydown.escape.window="if ($store.posOffline.drawerOpen) $store.posOffline.drawerOpen = false"
    >
        <div class="w-full max-w-md h-full bg-up-bg-surface border-l border-up-border p-4 flex flex-col gap-3 shadow-2xl">
            <div class="flex items-center justify-between pb-3 border-b border-up-border">
                <div>
                    <h3 class="font-bold text-up-text">Antrean Transaksi Offline</h3>
                    <p class="text-xs text-up-text-muted">Daftar transaksi tersimpan di memori perangkat</p>
                </div>
                <button
                    type="button"
                    @click="$store.posOffline.drawerOpen = false"
                    class="w-11 h-11 sm:w-9 sm:h-9 rounded-xl text-up-text-muted hover:text-up-text hover:bg-up-bg-muted flex items-center justify-center cursor-pointer"
                    aria-label="Tutup antrean outbox"
                >
                    <svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12" />
                    </svg>
                </button>
            </div>

            <div class="flex-1 overflow-y-auto flex flex-col gap-2 overscroll-contain">
                <template x-if="$store.posOffline.authExpired">
                    <div class="p-3 mb-1 rounded-xl bg-amber-500/12 border border-amber-500/30 text-amber-700 dark:text-amber-300 text-xs flex flex-col gap-1.5">
                        <div class="font-semibold flex items-center gap-1.5">
                            <svg class="w-4 h-4 shrink-0" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z"/></svg>
                            <span>Sesi Login Kedaluwarsa</span>
                        </div>
                        <p class="text-xs" x-text="$store.posOffline.authErrorMessage"></p>
                        <button type="button" onclick="location.reload()" class="mt-1 min-h-[38px] py-1.5 px-3 bg-amber-500 hover:bg-amber-600 text-slate-950 font-semibold rounded-lg text-xs self-start cursor-pointer">
                            Muat Ulang Halaman
                        </button>
                    </div>
                </template>
                <template x-if="$store.posOffline.outboxItems.length === 0">
                    <div class="p-8 text-center text-xs text-up-text-muted">
                        Tidak ada antrean transaksi offline saat ini.
                    </div>
                </template>
                <template x-for="item in $store.posOffline.outboxItems" :key="item.offline_uuid || item.pickup_uuid || item.retur_uuid">
                    <div class="p-3 rounded-xl border border-up-border bg-up-bg-muted/50 flex flex-col gap-1.5 text-xs">
                        <div class="flex items-center justify-between gap-2">
                            <span class="font-bold text-up-text truncate" x-text="item.display_title || item.server_no_transaksi || (item.offline_uuid ? item.offline_uuid.slice(0, 8) : 'Item')"></span>
                            <span
                                class="px-2 py-0.5 rounded-full text-[11px] font-semibold leading-snug"
                                :class="{
                                    'bg-emerald-500/12 text-emerald-700 dark:text-emerald-400 border border-emerald-500/25': item.status === 'synced',
                                    'bg-amber-500/12 text-amber-700 dark:text-amber-400 border border-amber-500/25': item.status === 'pending',
                                    'bg-up-red/12 text-up-red border border-up-red/25': item.status === 'conflict' || item.status === 'failed'
                                }"
                                x-text="item.status.toUpperCase()"
                            ></span>
                        </div>
                        <div class="flex items-center justify-between text-up-text-muted">
                            <span x-text="item.client_created_at ? new Date(item.client_created_at).toLocaleTimeString('id-ID') : '-'"></span>
                            <span class="font-semibold text-up-text tabular-nums" x-text="item.display_subtitle || ('Rp ' + Number(item.total_nominal || 0).toLocaleString('id-ID'))"></span>
                        </div>
                        <template x-if="item.error_message">
                            <div class="text-xs text-up-red font-medium" x-text="item.error_message"></div>
                        </template>
                        <template x-if="item.status === 'conflict' || item.status === 'failed'">
                            <div class="flex items-center gap-2 pt-1.5 border-t border-up-border-subtle mt-1">
                                <button
                                    type="button"
                                    @click.stop="$store.posOffline.retryOutboxItem(item.entry_type || item.item_type || 'pos', item.offline_uuid || item.pickup_uuid || item.retur_uuid)"
                                    class="min-h-[36px] px-3 py-1 rounded-lg bg-up-primary/12 text-up-primary hover:bg-up-primary/20 text-xs font-semibold cursor-pointer"
                                >
                                    Ulangi
                                </button>
                                <button
                                    type="button"
                                    @click.stop="$store.posOffline.dismissOutboxItem(item.entry_type || item.item_type || 'pos', item.offline_uuid || item.pickup_uuid || item.retur_uuid)"
                                    class="min-h-[36px] px-3 py-1 rounded-lg bg-up-red/12 text-up-red hover:bg-up-red/20 text-xs font-semibold cursor-pointer"
                                >
                                    Hapus
                                </button>
                            </div>
                        </template>
                    </div>
                </template>
            </div>

            <div class="pt-3 border-t border-up-border flex items-center gap-2">
                <button
                    type="button"
                    @click="$store.posOffline.triggerAutoSync()"
                    :disabled="$store.posOffline.isSyncing || !$store.posOffline.isOnline"
                    class="flex-1 min-h-[44px] py-2.5 rounded-xl bg-up-primary hover:bg-up-primary-dark text-white font-semibold text-xs cursor-pointer disabled:opacity-50"
                >
                    <span x-text="$store.posOffline.isSyncing ? 'Memproses...' : 'Sinkronkan Sekarang'"></span>
                </button>
            </div>
        </div>
    </div>

    {{-- Top Control Bar --}}
    @include('modules.pos.livewire.partials.kasir-top-bar')

    {{-- Main Stage: Keranjang + Ringkasan + Sticky Checkout --}}
    <div class="flex-1 min-h-0 bg-up-bg-surface border border-up-border rounded-2xl p-2 sm:p-3 flex flex-col shadow-sm">
        @include('modules.pos.livewire.partials.kasir-cart-items')
        @include('modules.pos.livewire.partials.kasir-customer-summary')
        @include('modules.pos.livewire.partials.kasir-sticky-checkout-bar')
    </div>

    {{-- Lazy Modals (Desktop & Mobile) --}}
    @if(!empty($showPaymentModal))
        @include('modules.pos.livewire.modals.payment-modal')
    @endif
    @if(!empty($showDiskonModal))
        @include('modules.pos.livewire.modals.diskon-modal')
    @endif
    @if(!empty($showReceiptModal))
        @include('partials.thermal-receipt-modal')
    @endif
    @if(!empty($showRiwayatTransaksiModal))
        @include('modules.pos.livewire.modals.riwayat-transaksi-modal')
    @endif
    @if(!empty($showPelangganBaruModal))
        @include('modules.pos.livewire.modals.pelanggan-baru-modal')
    @endif
    @if(!empty($showKasModal))
        @include('modules.pos.livewire.modals.kas-modal')
    @endif
    @if(!empty($showMutasiKasModal))
        @include('modules.pos.livewire.modals.mutasi-kas-modal')
    @endif
    @if(!empty($showBayarServisModal))
        @include('modules.pos.livewire.modals.bayar-servis-modal')
    @endif
    @if(!empty($showPesananOnlineModal))
        @include('modules.pos.livewire.modals.pesanan-online-modal')
    @endif
    @if(!empty($showDitahanPanel))
        @include('modules.pos.livewire.modals.transaksi-ditahan-modal')
    @endif
    @if(!empty($showVoidModal))
        @include('modules.pos.livewire.modals.void-transaksi-modal')
    @endif
    @if(!empty($showRiwayatModal) && !empty($riwayatId))
        @include('partials.riwayat-modal')
    @endif

    {{-- Mobile Quick Actions Bottom Sheet (Replaces cramped <details> menu) --}}
    <div
        x-show="mobileMenuOpen"
        x-cloak
        role="dialog"
        aria-modal="true"
        aria-label="Menu Kasir"
        class="fixed inset-0 z-50 flex flex-col justify-end bg-slate-950/65 sm:hidden"
        @click.self="mobileMenuOpen = false"
    >
        <div
            x-show="mobileMenuOpen"
            x-transition:enter="transition-[transform,opacity] ease-[cubic-bezier(0.32,0.72,0,1)] duration-200"
            x-transition:enter-start="translate-y-6 opacity-0"
            x-transition:enter-end="translate-y-0 opacity-100"
            x-transition:leave="transition-[transform,opacity] ease-[cubic-bezier(0.23,1,0.32,1)] duration-150"
            x-transition:leave-start="translate-y-0 opacity-100"
            x-transition:leave-end="translate-y-6 opacity-0"
            class="w-full max-h-[85dvh] bg-up-bg-surface border-t border-up-border rounded-t-2xl shadow-2xl flex flex-col overflow-hidden pb-[max(env(safe-area-inset-bottom,0px),0.75rem)]"
        >
            <div class="pt-2.5 pb-1 flex justify-center shrink-0" aria-hidden="true">
                <span class="w-10 h-1 rounded-full bg-up-border-strong"></span>
            </div>
            <div class="px-4 py-2.5 border-b border-up-border flex items-center justify-between shrink-0">
                <h3 class="text-sm font-bold text-up-text">Menu Kasir &amp; Operasional</h3>
                <button
                    type="button"
                    @click="mobileMenuOpen = false"
                    class="w-11 h-11 rounded-xl text-up-text-muted hover:text-up-text hover:bg-up-bg-muted flex items-center justify-center cursor-pointer"
                    aria-label="Tutup menu kasir"
                >
                    <svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12" />
                    </svg>
                </button>
            </div>
            <div class="p-4 overflow-y-auto overscroll-contain space-y-3 text-xs">
                @if(isset($gudangs) && $gudangs->count() > 1)
                    <div>
                        <label class="block text-xs font-semibold text-up-text-secondary mb-1.5">Gudang Sumber Stok</label>
                        <select wire:model.live="selectedGudangId" class="ui-input-native w-full px-3 py-2 rounded-xl bg-up-bg-input border border-up-border text-base font-semibold text-up-text min-h-[44px]">
                            @foreach($gudangs as $g)
                                <option value="{{ $g->id }}" @selected($g->id == $selectedGudangId)>{{ $g->nama }}</option>
                            @endforeach
                        </select>
                    </div>
                @endif

                <div class="grid grid-cols-2 gap-2">
                    @if($kasAktif)
                        <button type="button" wire:click="bukaMutasiKasModal('keluar')" @click="mobileMenuOpen = false" class="min-h-[44px] px-3 rounded-xl bg-up-mint/15 text-emerald-700 dark:text-emerald-400 border border-up-mint/30 font-semibold text-left flex items-center gap-2 cursor-pointer">
                            <span class="w-2 h-2 rounded-full bg-up-mint"></span>
                            <span>Kas Aktif / Mutasi</span>
                        </button>
                        <button type="button" wire:click="tutupKasModal" @click="mobileMenuOpen = false" class="min-h-[44px] px-3 rounded-xl bg-amber-500/12 text-amber-700 dark:text-amber-400 border border-amber-500/30 font-semibold text-left cursor-pointer">
                            Tutup Kasir
                        </button>
                    @else
                        <button type="button" wire:click="bukaKasModal" @click="mobileMenuOpen = false" class="col-span-2 min-h-[44px] px-3 rounded-xl bg-up-red/12 text-up-red border border-up-red/30 font-semibold text-left flex items-center gap-2 cursor-pointer">
                            <span class="w-2 h-2 rounded-full bg-up-red"></span>
                            <span>Buka Sesi Kasir</span>
                        </button>
                    @endif

                    <button type="button" wire:click="bukaRiwayatTransaksi" @click="mobileMenuOpen = false" class="min-h-[44px] px-3 rounded-xl bg-up-bg-muted border border-up-border text-up-text font-semibold text-left cursor-pointer">
                        Riwayat Hari Ini
                    </button>
                    <button type="button" wire:click="bukaDitahanPanel" @click="mobileMenuOpen = false" class="min-h-[44px] px-3 rounded-xl bg-up-bg-muted border border-up-border text-up-text font-semibold text-left flex items-center justify-between cursor-pointer">
                        <span>Ditahan</span>
                        @if($ditahanList->count() > 0)
                            <span class="px-2 py-0.5 rounded-full bg-up-amber text-slate-950 text-[11px] font-bold tabular-nums">{{ $ditahanList->count() }}</span>
                        @endif
                    </button>
                    <button type="button" wire:click="bukaPesananOnlineModal" @click="mobileMenuOpen = false" class="min-h-[44px] px-3 rounded-xl bg-up-bg-muted border border-up-border text-up-text font-semibold text-left flex items-center justify-between cursor-pointer">
                        <span>Pesanan Online</span>
                        @if($jumlahPesananOnline > 0)
                            <span class="px-2 py-0.5 rounded-full bg-up-amber text-slate-950 text-[11px] font-bold tabular-nums">{{ $jumlahPesananOnline }}</span>
                        @endif
                    </button>
                    <button type="button" wire:click="bukaBayarServisModal" @click="mobileMenuOpen = false" class="min-h-[44px] px-3 rounded-xl bg-up-bg-muted border border-up-border text-sky-600 dark:text-sky-400 font-semibold text-left cursor-pointer">
                        Bayar Servis
                    </button>
                    @canany(['pos.view', 'pos.view-own', 'pos.create'])
                        <a href="/app/pos/retur" class="min-h-[44px] px-3 rounded-xl bg-up-bg-muted border border-up-border text-up-red font-semibold flex items-center">
                            Retur Konsumen
                        </a>
                    @endcanany
                    <div class="flex items-center">
                        <x-ui.sync-badge :compact="true" :detail-url="route('sync.dashboard')" class="w-full" />
                    </div>
                </div>
            </div>
        </div>
    </div>

    {{-- Mobile Filter Bottom Sheet --}}
    <div
        x-show="mobileFilterOpen"
        x-cloak
        role="dialog"
        aria-modal="true"
        aria-label="Filter Katalog Produk"
        class="fixed inset-0 z-50 flex flex-col justify-end bg-slate-950/65 sm:hidden"
        @click.self="mobileFilterOpen = false"
    >
        <div
            x-show="mobileFilterOpen"
            x-transition:enter="transition-[transform,opacity] ease-[cubic-bezier(0.32,0.72,0,1)] duration-200"
            x-transition:enter-start="translate-y-full opacity-0"
            x-transition:enter-end="translate-y-0 opacity-100"
            x-transition:leave="transition-[transform,opacity] ease-[cubic-bezier(0.23,1,0.32,1)] duration-150"
            x-transition:leave-start="translate-y-0 opacity-100"
            x-transition:leave-end="translate-y-full opacity-0"
            class="w-full max-h-[88dvh] bg-up-bg-surface border-t border-up-border rounded-t-2xl shadow-2xl flex flex-col overflow-hidden"
        >
            <div class="w-10 h-1 rounded-full bg-up-border-strong mx-auto mt-2.5 mb-1 shrink-0" aria-hidden="true"></div>

            <div class="px-4 py-2.5 border-b border-up-border flex items-center justify-between shrink-0">
                <div class="flex items-center gap-2">
                    <h3 class="font-bold text-base text-up-text">Filter Katalog Produk</h3>
                    <span class="px-2 py-0.5 rounded-full bg-up-primary/12 text-up-primary font-semibold text-xs tabular-nums border border-up-primary/25 leading-snug">
                        {{ count($products) }} item
                    </span>
                </div>
                <button
                    type="button"
                    @click="mobileFilterOpen = false"
                    class="w-11 h-11 rounded-xl bg-up-bg-muted text-up-text-secondary hover:text-up-text flex items-center justify-center active:scale-95 transition-transform cursor-pointer"
                    aria-label="Tutup filter"
                >
                    <svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12" />
                    </svg>
                </button>
            </div>

            <div class="flex-1 overflow-y-auto p-4 space-y-4 text-xs overscroll-contain">
                <div>
                    <label class="block font-semibold text-up-text-secondary mb-2 text-xs">Ketersediaan Stok</label>
                    <div class="grid grid-cols-4 gap-1.5 p-1 rounded-xl bg-up-bg-muted border border-up-border">
                        @foreach(['semua' => 'Semua', 'ready' => 'Ready', 'menipis' => 'Menipis', 'habis' => 'Habis'] as $val => $lbl)
                            <button
                                type="button"
                                wire:click="$set('visibleFilters.stok', true); $set('filterStokStatus', '{{ $val }}')"
                                class="min-h-[40px] px-1 text-center rounded-lg text-xs font-semibold transition-colors cursor-pointer {{ $filterStokStatus === $val ? 'bg-up-bg-surface text-up-primary shadow-xs' : 'text-up-text-muted hover:text-up-text' }}"
                            >
                                {{ $lbl }}
                            </button>
                        @endforeach
                    </div>
                </div>

                <div>
                    <div class="flex items-center justify-between mb-1.5">
                        <label class="font-semibold text-up-text-secondary text-xs">Kategori Produk</label>
                        @if($filterKategoriId)
                            <button type="button" wire:click="$set('filterKategoriId', null)" class="text-xs font-semibold text-up-red hover:underline cursor-pointer">Reset</button>
                        @endif
                    </div>
                    <div wire:click="$set('visibleFilters.kategori', true)">
                        <x-ui.searchable-select
                            model="filterKategoriId"
                            :options="$posKategoriFilterOptions"
                            placeholder="Semua Kategori"
                            searchPlaceholder="Cari kategori..."
                            :sortable="true"
                            sort-mode="urutan"
                            sort-property=""
                        />
                    </div>
                </div>

                <div>
                    <div class="flex items-center justify-between mb-1.5">
                        <label class="font-semibold text-up-text-secondary text-xs">Merek Part (Sparepart)</label>
                        @if($filterBrandId)
                            <button type="button" wire:click="$set('filterBrandId', null)" class="text-xs font-semibold text-up-red hover:underline cursor-pointer">Reset</button>
                        @endif
                    </div>
                    <div wire:click="$set('visibleFilters.brand', true)">
                        <x-ui.searchable-select
                            model="filterBrandId"
                            :options="$posBrandFilterOptions"
                            placeholder="Semua Brand Part"
                            searchPlaceholder="Cari brand..."
                        />
                    </div>
                </div>

                <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                    <div>
                        <div class="flex items-center justify-between mb-1.5">
                            <label class="font-semibold text-up-text-secondary text-xs">Merk HP (Gadget)</label>
                            @if($filterBrandKompatibel)
                                <button type="button" wire:click="$set('filterBrandKompatibel', null)" class="text-xs font-semibold text-up-red hover:underline cursor-pointer">Reset</button>
                            @endif
                        </div>
                        <div wire:click="$set('visibleFilters.brand_kompatibel', true)">
                            <x-ui.searchable-select
                                model="filterBrandKompatibel"
                                :options="$brandKompatibelList"
                                placeholder="Semua Merk HP"
                                searchPlaceholder="Cari merk HP..."
                            />
                        </div>
                    </div>

                    <div>
                        <div class="flex items-center justify-between mb-1.5">
                            <label class="font-semibold text-up-text-secondary text-xs">Tipe / Model HP</label>
                            @if($filterModelKompatibel)
                                <button type="button" wire:click="$set('filterModelKompatibel', null)" class="text-xs font-semibold text-up-red hover:underline cursor-pointer">Reset</button>
                            @endif
                        </div>
                        <div wire:click="$set('visibleFilters.model_kompatibel', true)">
                            <x-ui.searchable-select
                                model="filterModelKompatibel"
                                :options="$posTipeHpFilterOptions"
                                :placeholder="$filterBrandKompatibel ? 'Semua Tipe '.$filterBrandKompatibel : 'Semua Model HP'"
                                searchPlaceholder="Cari model HP..."
                            />
                        </div>
                    </div>
                </div>

                <div class="grid grid-cols-2 gap-3">
                    <div>
                        <div class="flex items-center justify-between mb-1.5">
                            <label class="font-semibold text-up-text-secondary text-xs">Kualitas</label>
                            @if($filterKualitasId)
                                <button type="button" wire:click="$set('filterKualitasId', null)" class="text-xs font-semibold text-up-red hover:underline cursor-pointer">Reset</button>
                            @endif
                        </div>
                        <select
                            wire:model.live="filterKualitasId"
                            wire:change="$set('visibleFilters.kualitas', true)"
                            class="ui-input-native w-full px-3 py-2 rounded-xl bg-up-bg-input border border-up-border text-base font-medium text-up-text min-h-[44px]"
                        >
                            <option value="">Semua Kualitas</option>
                            @foreach($kualitasList as $k)
                                <option value="{{ $k->id }}">{{ $k->nama }}</option>
                            @endforeach
                        </select>
                    </div>

                    <div>
                        <div class="flex items-center justify-between mb-1.5">
                            <label class="font-semibold text-up-text-secondary text-xs">Kondisi</label>
                            @if($filterKondisi)
                                <button type="button" wire:click="$set('filterKondisi', null)" class="text-xs font-semibold text-up-red hover:underline cursor-pointer">Reset</button>
                            @endif
                        </div>
                        <select
                            wire:model.live="filterKondisi"
                            wire:change="$set('visibleFilters.kondisi', true)"
                            class="ui-input-native w-full px-3 py-2 rounded-xl bg-up-bg-input border border-up-border text-base font-medium text-up-text min-h-[44px]"
                        >
                            <option value="">Semua Kondisi</option>
                            @foreach($kondisiList as $kd)
                                <option value="{{ is_array($kd) ? $kd['kode'] : $kd }}">{{ is_array($kd) ? $kd['nama'] : ucfirst($kd) }}</option>
                            @endforeach
                        </select>
                    </div>
                </div>
            </div>

            <div class="p-4 bg-up-bg-surface border-t border-up-border flex items-center gap-3 shrink-0 pb-[max(env(safe-area-inset-bottom,0px),1rem)]">
                <button
                    type="button"
                    wire:click="resetFilterValues"
                    class="flex-1 min-h-[46px] px-4 rounded-xl border border-up-border text-up-text font-semibold text-xs hover:bg-up-bg-muted active:scale-[0.98] transition-transform cursor-pointer"
                >
                    Reset Filter
                </button>
                <button
                    type="button"
                    @click="mobileFilterOpen = false"
                    class="flex-1 min-h-[46px] px-4 rounded-xl bg-up-primary hover:bg-up-primary-dark text-white font-semibold text-xs active:scale-[0.98] transition-transform cursor-pointer flex items-center justify-center gap-1.5"
                >
                    <span>Terapkan</span>
                    <span class="px-2 py-0.5 rounded-full bg-white/20 text-white text-[11px] tabular-nums leading-snug">
                        {{ count($products) }}
                    </span>
                </button>
            </div>
        </div>
    </div>

    {{-- Universal CRM Customer Picker Bottom Sheet (Mobile) & Dialog (Desktop) --}}
    <div
        x-show="mobileCrmOpen"
        x-cloak
        class="fixed inset-0 z-50 flex items-end sm:items-center justify-center sm:p-4"
        role="dialog"
        aria-modal="true"
        aria-labelledby="mobile-crm-title"
    >
        <div
            x-show="mobileCrmOpen"
            x-transition:enter="transition-opacity ease-[cubic-bezier(0.32,0.72,0,1)] duration-200"
            x-transition:enter-start="opacity-0"
            x-transition:enter-end="opacity-100"
            x-transition:leave="transition-opacity ease-[cubic-bezier(0.23,1,0.32,1)] duration-150"
            x-transition:leave-start="opacity-100"
            x-transition:leave-end="opacity-0"
            @click="mobileCrmOpen = false"
            class="fixed inset-0 bg-slate-950/65"
        ></div>

        <div
            x-show="mobileCrmOpen"
            x-transition:enter="transition-[transform,opacity] ease-[cubic-bezier(0.32,0.72,0,1)] duration-200"
            x-transition:enter-start="translate-y-full sm:translate-y-2 sm:scale-[0.98] opacity-0"
            x-transition:enter-end="translate-y-0 sm:scale-100 opacity-100"
            x-transition:leave="transition-[transform,opacity] ease-[cubic-bezier(0.23,1,0.32,1)] duration-150"
            x-transition:leave-start="translate-y-0 sm:scale-100 opacity-100"
            x-transition:leave-end="translate-y-full sm:translate-y-2 sm:scale-[0.98] opacity-0"
            class="relative w-full sm:max-w-lg max-h-[88dvh] bg-up-bg-surface border-t sm:border border-up-border rounded-t-2xl sm:rounded-2xl shadow-2xl flex flex-col overflow-hidden z-10 pb-[env(safe-area-inset-bottom)] sm:pb-0"
        >
            <div class="sm:hidden pt-2.5 pb-1 flex justify-center shrink-0" aria-hidden="true">
                <div class="w-10 h-1 rounded-full bg-up-border-strong"></div>
            </div>

            <div class="px-4 py-2.5 border-b border-up-border flex items-center justify-between shrink-0">
                <div class="flex items-center gap-2.5">
                    <div class="w-9 h-9 rounded-xl bg-up-primary/12 text-up-primary flex items-center justify-center shrink-0">
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="1.75" viewBox="0 0 24 24" aria-hidden="true">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M16 7a4 4 0 11-8 0 4 4 0 018 0zM12 14a7 7 0 00-7 7h14a7 7 0 00-7-7z" />
                        </svg>
                    </div>
                    <div>
                        <h3 id="mobile-crm-title" class="text-sm font-bold text-up-text leading-snug">Pilih Konsumen</h3>
                        <p class="text-xs text-up-text-muted">Cari member, reseller, atau umum</p>
                    </div>
                </div>

                <div class="flex items-center gap-1.5">
                    <button
                        type="button"
                        wire:click="openPelangganBaru"
                        @click="mobileCrmOpen = false"
                        class="min-h-[40px] px-3 rounded-xl bg-up-primary/12 hover:bg-up-primary/20 text-up-primary text-xs font-semibold transition-colors flex items-center gap-1 cursor-pointer"
                        title="Daftar Pelanggan Baru"
                    >
                        <span>+ Baru</span>
                    </button>
                    <button
                        type="button"
                        @click="mobileCrmOpen = false"
                        class="w-11 h-11 sm:w-9 sm:h-9 rounded-xl text-up-text-muted hover:text-up-text hover:bg-up-bg-muted flex items-center justify-center cursor-pointer"
                        aria-label="Tutup daftar konsumen"
                    >
                        <svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12" />
                        </svg>
                    </button>
                </div>
            </div>

            <div class="p-3 border-b border-up-border bg-up-bg-muted/60 shrink-0">
                <div class="relative">
                    <input
                        type="text"
                        wire:model.live.debounce.300ms="pelangganSearch"
                        placeholder="Ketik nama, telepon, atau kode..."
                        class="ui-input-native w-full pl-9 pr-10 py-2.5 sm:py-2 rounded-xl bg-up-bg-input border border-up-border text-base sm:text-sm text-up-text placeholder:text-up-text-muted min-h-[44px] sm:min-h-[38px] focus:outline-none focus:border-up-primary focus:ring-2 focus:ring-up-primary/20"
                        autofocus
                    />
                    <div class="absolute inset-y-0 left-0 pl-3 flex items-center pointer-events-none text-up-text-muted">
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="1.75" viewBox="0 0 24 24" aria-hidden="true">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z" />
                        </svg>
                    </div>
                    @if(!empty($pelangganSearch))
                        <button
                            type="button"
                            wire:click="$set('pelangganSearch', '')"
                            class="absolute inset-y-0 right-1 px-2 flex items-center text-up-text-muted hover:text-up-text cursor-pointer"
                            aria-label="Bersihkan pencarian"
                        >
                            <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12" />
                            </svg>
                        </button>
                    @endif
                </div>
            </div>

            <!-- Sheet Body / List Pelanggan -->
            <div x-data="{
                    initMore() {
                        const sentinel = this.$refs.pelangganSentinelMobile;
                        if (!sentinel) return;
                        const observer = new IntersectionObserver((entries) => {
                            if (entries[0].isIntersecting && $wire.pelangganLimit < 200) $wire.loadMorePelanggan();
                        }, { root: this.$refs.pelangganListMobile, rootMargin: '40px' });
                        observer.observe(sentinel);
                    }
                 }"
                 x-init="initMore()"
                 x-ref="pelangganListMobile"
                 class="p-3 overflow-y-auto flex-1 space-y-1.5 divide-y divide-up-border-subtle">
                <!-- Option Pelanggan Umum -->
                <button
                    type="button"
                    wire:click="setPelanggan(null)"
                    @click="mobileCrmOpen = false"
                    class="w-full min-h-[52px] text-left p-3 rounded-xl border transition-colors flex items-center justify-between cursor-pointer {{ is_null($customer) ? 'bg-up-primary/12 border-up-primary/40 text-up-primary font-semibold' : 'border-up-border hover:bg-up-bg-muted text-up-text' }}"
                >
                    <div class="flex items-center gap-3">
                        <div class="w-9 h-9 rounded-xl bg-up-bg-muted flex items-center justify-center text-up-text-secondary shrink-0">
                            <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="1.75" viewBox="0 0 24 24" aria-hidden="true">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M17 20h5v-2a3 3 0 00-5.356-1.857M17 20H7m10 0v-2c0-.656-.126-1.283-.356-1.857M7 20H2v-2a3 3 0 015.356-1.857M7 20v-2c0-.656.126-1.283.356-1.857m0 0a5.002 5.002 0 019.288 0M15 7a3 3 0 11-6 0 3 3 0 016 0z" />
                            </svg>
                        </div>
                        <div>
                            <div class="text-xs font-bold leading-snug">Pelanggan Umum (Walk-in)</div>
                            <div class="text-[11px] text-up-text-muted">Harga normal reguler</div>
                        </div>
                    </div>
                    @if(is_null($customer))
                        <span class="inline-flex items-center gap-1 text-xs text-up-primary font-semibold">
                            <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M5 13l4 4L19 7"/></svg>
                            <span>Terpilih</span>
                        </span>
                    @endif
                </button>

                @forelse($this->pelangganCari as $p)
                    <button
                        type="button"
                        wire:click="setPelanggan({{ $p->id }})"
                        @click="mobileCrmOpen = false"
                        class="w-full min-h-[56px] text-left p-3 rounded-xl border transition-colors flex items-center justify-between cursor-pointer {{ ($customer && $customer->id === $p->id) ? 'bg-up-primary/12 border-up-primary/40 text-up-primary' : 'border-up-border hover:bg-up-bg-muted text-up-text' }}"
                    >
                        <div class="flex items-center gap-3 min-w-0 flex-1">
                            <div class="w-9 h-9 rounded-xl bg-up-primary/12 text-up-primary flex items-center justify-center text-xs font-bold shrink-0">
                                {{ strtoupper(substr($p->nama, 0, 1)) }}
                            </div>
                            <div class="min-w-0 flex-1">
                                <div class="flex items-center gap-1.5 flex-wrap">
                                    <span class="text-xs font-bold text-up-text truncate">{{ $p->nama }}</span>
                                    <span class="px-2 py-0.5 rounded text-[11px] font-semibold uppercase leading-snug {{ $p->tipe_konsumen === 'reseller' ? 'bg-up-amber text-slate-950' : 'bg-up-primary text-white' }}">
                                        {{ $p->tierMembership?->nama ?? ucfirst($p->tipe_konsumen ?? 'member') }}
                                    </span>
                                </div>
                                <div class="text-[11px] text-up-text-muted font-mono flex items-center gap-2.5 mt-0.5 flex-wrap">
                                    @if($p->telepon)
                                        <span class="inline-flex items-center gap-1">
                                            <svg class="w-3 h-3" fill="none" stroke="currentColor" stroke-width="1.75" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M3 5a2 2 0 012-2h3.28a1 1 0 01.948.684l1.498 4.493a1 1 0 01-.502 1.21l-2.257 1.13a11.042 11.042 0 005.516 5.516l1.13-2.257a1 1 0 011.21-.502l4.493 1.498a1 1 0 01.684.949V19a2 2 0 01-2 2h-1C9.716 21 3 14.284 3 6V5z"/></svg>
                                            {{ $p->telepon }}
                                        </span>
                                    @endif
                                    @if(($p->poin_loyalty ?? 0) > 0)
                                        <span class="text-amber-600 dark:text-amber-400 font-semibold">{{ number_format($p->poin_loyalty) }} pts</span>
                                    @endif
                                </div>
                            </div>
                        </div>
                        @if($customer && $customer->id === $p->id)
                            <span class="inline-flex items-center gap-1 text-xs text-up-primary font-semibold shrink-0 ml-2">
                                <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M5 13l4 4L19 7"/></svg>
                                <span>Terpilih</span>
                            </span>
                        @endif
                    </button>
                    <div x-ref="pelangganSentinelMobile" class="h-4"></div>
                    @if($this->pelangganCari->count() >= $pelangganLimit && $pelangganLimit < 200)
                        <button type="button" wire:click="loadMorePelanggan"
                                class="w-full py-2 text-center text-xs font-bold text-up-primary hover:bg-up-primary/10 rounded-xl cursor-pointer">
                            Muat lebih banyak pelanggan
                        </button>
                    @endif
                @empty
                    @if(!empty($pelangganSearch))
                        <div class="py-6 text-center text-up-text-muted space-y-2">
                            <p class="text-xs">Tidak ada pelanggan dengan kata kunci "<strong class="text-up-text">{{ $pelangganSearch }}</strong>"</p>
                            <button
                                type="button"
                                wire:click="openPelangganBaru"
                                @click="mobileCrmOpen = false"
                                class="min-h-[40px] px-4 rounded-xl bg-up-primary/12 text-up-primary text-xs font-semibold hover:bg-up-primary/20 cursor-pointer"
                            >
                                + Daftarkan Sebagai Pelanggan Baru
                            </button>
                        </div>
                    @endif
                @endforelse
            </div>
        </div>
    </div>

    {{-- Always mounted: Offline Alpine Modals ($store.posOffline.*) --}}
    @include('modules.pos.livewire.modals.offline-actions-modal')
</div>
</div>