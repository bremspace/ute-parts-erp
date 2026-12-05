@php
    $activeCabangId = session('cabang_id') ?? auth()->user()?->cabangs()->first()?->id ?? 1;
    $activeCabangName = \App\Modules\Rbac\Models\Cabang::find($activeCabangId)?->nama ?? 'Cabang Utama';

    // Opsi Kategori untuk searchable-select (hirarki natural 3 tingkat)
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

    // Opsi Brand Part untuk searchable-select
    $posBrandFilterOptions = [];
    foreach ($brandList as $b) {
        $posBrandFilterOptions[] = [
            'value' => (string) $b->id,
            'label' => $b->nama,
        ];
    }

    // Opsi Tipe HP untuk searchable-select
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
    data-no-scan-beep
    class="flex flex-col gap-2 min-w-0 flex-1 min-h-0 overflow-hidden pb-0 md:overflow-y-auto md:pb-0"
    @pos-scan-selesai.window="clearTimeout(window.__posRefreshTimer); window.__posRefreshTimer = setTimeout(() => $wire.$refresh(), 250)"
    @ute:barcode-scanned.window="clearTimeout(window.__posSuggestTimer); searchOpen = false"
    @pos-scan-berhasil.window="(() => { clearTimeout(window.__posSuggestTimer); searchOpen = false; const el = document.querySelector('[data-barcode-input]'); if (el) { el.value = ''; el.focus(); } })()"
    @keydown.window.f2.prevent="searchOpen = true"
    x-data="{
        flexSet: {},
        searchOpen: false,
        mobileFilterOpen: false,
        mobileCrmOpen: false,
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
    @keydown.window.escape.prevent="$wire.clearCart()"
>
    <script nonce="{{ request()->attributes->get('csp_nonce') }}">
        window.CURRENT_USER_ID = {{ auth()->id() ?? 1 }};
        window.CURRENT_USER_NAME = @json(auth()->user()?->name ?? 'Kasir');
        window.ACTIVE_CABANG_ID = {{ $activeCabangId }};
        window.ACTIVE_CABANG_NAME = @json($activeCabangName);
    </script>

    <style nonce="{{ request()->attributes->get('csp_nonce') }}">
        @media (max-width: 639px) {
            .pos-qty-mini {
                display: inline-flex !important;
                align-items: center !important;
                gap: 6px !important;
                background: transparent !important;
                border: 0 !important;
                padding: 0 !important;
                border-radius: 0 !important;
                box-shadow: none !important;
            }
            .pos-qty-mini button {
                width: auto !important;
                height: auto !important;
                min-width: 28px !important;
                min-height: 26px !important;
                padding: 6px 8px !important;
                margin: 0 !important;
                background: transparent !important;
                border: 0 !important;
                border-radius: 0 !important;
                box-shadow: none !important;
                font-size: 10px !important;
                line-height: 1 !important;
                font-weight: 700 !important;
            }
            .pos-qty-mini input {
                width: 3.4ch !important;
                min-width: 3.4ch !important;
                padding: 0 !important;
                margin: 0 !important;
                background: transparent !important;
                border: 0 !important;
                box-shadow: none !important;
                font-size: 10px !important;
                line-height: 1 !important;
                font-weight: 700 !important;
                text-align: center !important;
                appearance: textfield !important;
            }
            .pos-qty-mini input::-webkit-inner-spin-button,
            .pos-qty-mini input::-webkit-outer-spin-button {
                -webkit-appearance: none !important;
                margin: 0 !important;
            }

            .pos-top-pill {
                box-sizing: border-box !important;
                display: inline-flex !important;
                flex: 0 0 auto !important;
                align-items: center !important;
                justify-content: center !important;
                height: 26px !important;
                min-height: 26px !important;
                max-height: 26px !important;
                padding: 0 8px !important;
                border-radius: 6px !important;
                font-size: 11px !important;
                line-height: 1 !important;
                font-weight: 700 !important;
                white-space: nowrap !important;
            }
            .pos-top-pill--customer {
                flex: 1 1 auto !important;
                justify-content: flex-end !important;
                max-width: 46vw !important;
                min-width: 0 !important;
            }
            .pos-top-pill--customer span {
                display: block !important;
                min-width: 0 !important;
                overflow: hidden !important;
                text-overflow: ellipsis !important;
                white-space: nowrap !important;
            }

            .pos-qty-mini button.qty-flash-minus,
            .pos-qty-mini button.qty-flash-plus {
                animation: qtyTapFlash 260ms ease-out !important;
                border-radius: 6px !important;
            }
            .pos-qty-mini button.qty-flash-minus {
                background: rgba(251, 113, 133, 0.18) !important;
                color: #fb7185 !important;
            }
            .pos-qty-mini button.qty-flash-plus {
                background: rgba(52, 211, 153, 0.18) !important;
                color: #34d399 !important;
            }
            .pos-qty-mini input.qty-flash-value {
                animation: qtyValueFlash 260ms ease-out !important;
            }
            @keyframes qtyTapFlash {
                0% { transform: scale(1); }
                45% { transform: scale(1.35); }
                100% { transform: scale(1); }
            }
            @keyframes qtyValueFlash {
                0% { transform: scale(1); opacity: 1; }
                45% { transform: scale(1.25); opacity: 0.6; }
                100% { transform: scale(1); opacity: 1; }
            }
        }
    </style>

    <!-- Offline Banner & Drawer Trigger (PRD-OFFLINE-01) -->
    <div
        x-show="!$store.posOffline.isOnline || $store.posOffline.pendingCount > 0"
        x-cloak
        class="flex items-center justify-between px-3.5 py-2 rounded-xl border text-xs transition-all duration-200"
        :class="!$store.posOffline.isOnline ? 'bg-amber-500/15 border-amber-500/30 text-amber-900 dark:text-amber-200' : 'bg-indigo-500/15 border-indigo-500/30 text-indigo-900 dark:text-indigo-200'"
    >
        <div class="flex items-center gap-2">
            <span class="w-2 h-2 rounded-full" :class="!$store.posOffline.isOnline ? 'bg-amber-500 animate-pulse' : 'bg-emerald-500'"></span>
            <span class="font-medium" x-text="!$store.posOffline.isOnline ? 'Mode Kasir Offline Mandiri: Transaksi tersimpan lokal di perangkat' : 'Koneksi Pulih: Ada antrean yang siap disinkronkan'"></span>
        </div>
        <div class="flex items-center gap-2">
            <template x-if="!$store.posOffline.isOnline">
                <div class="flex items-center gap-1.5">
                    <button
                        type="button"
                        @click="$store.posOffline.openSaleModal()"
                        class="px-2 py-1 rounded-lg bg-emerald-600 hover:bg-emerald-500 text-white font-semibold cursor-pointer text-xs flex items-center gap-1 shadow-sm"
                        title="Buat transaksi kasir offline darurat"
                    >
                        <span>+ Transaksi POS</span>
                    </button>
                    <button
                        type="button"
                        @click="$store.posOffline.openPickupModal()"
                        class="px-2 py-1 rounded-lg bg-blue-600 hover:bg-blue-500 text-white font-semibold cursor-pointer text-xs flex items-center gap-1 shadow-sm"
                        title="Ambil unit servis yang sudah selesai"
                    >
                        <span>+ Ambil Servis</span>
                    </button>
                    <button
                        type="button"
                        @click="$store.posOffline.openReturModal()"
                        class="px-2 py-1 rounded-lg bg-amber-600 hover:bg-amber-500 text-white font-semibold cursor-pointer text-xs flex items-center gap-1 shadow-sm"
                        title="Tukar unit barang rusak 1-to-1 offline"
                    >
                        <span>+ Retur Tukar</span>
                    </button>
                </div>
            </template>
            <button
                type="button"
                @click="$store.posOffline.toggleDrawer()"
                class="px-2.5 py-1 rounded-lg bg-black/10 dark:bg-white/10 hover:bg-black/20 font-semibold cursor-pointer flex items-center gap-1.5"
            >
                <span>Antrean Outbox</span>
                <span
                    class="px-1.5 py-0.2 rounded-full text-[10px] font-bold"
                    :class="$store.posOffline.pendingCount > 0 ? 'bg-rose-500 text-white' : 'bg-emerald-500 text-white'"
                    x-text="$store.posOffline.pendingCount"
                ></span>
            </button>
            <template x-if="$store.posOffline.isOnline && $store.posOffline.pendingCount > 0">
                <button
                    type="button"
                    @click="$store.posOffline.triggerAutoSync()"
                    :disabled="$store.posOffline.isSyncing"
                    class="px-2.5 py-1 rounded-lg bg-up-primary text-white font-semibold cursor-pointer hover:opacity-90 disabled:opacity-50"
                >
                    <span x-text="$store.posOffline.isSyncing ? 'Sinkronisasi...' : 'Sinkronkan Sekarang'"></span>
                </button>
            </template>
        </div>
    </div>

    <!-- Drawer Antrean Outbox Modal -->
    <div
        x-show="$store.posOffline.drawerOpen"
        x-cloak
        class="fixed inset-0 z-50 flex items-center justify-end bg-black/50 backdrop-blur-xs"
        @click.self="$store.posOffline.drawerOpen = false"
    >
        <div class="w-full max-w-md h-full bg-white dark:bg-[#0B1120] border-l border-ink-200 dark:border-white/10 p-4 flex flex-col gap-3 shadow-2xl">
            <div class="flex items-center justify-between pb-3 border-b border-ink-100 dark:border-white/10">
                <div>
                    <h3 class="font-bold text-ink-900 dark:text-white">Antrean Transaksi Offline</h3>
                    <p class="text-xs text-ink-500">Daftar transaksi tersimpan di memori perangkat</p>
                </div>
                <button
                    type="button"
                    @click="$store.posOffline.drawerOpen = false"
                    class="p-1.5 rounded-lg text-ink-400 hover:text-ink-900 dark:hover:text-white"
                >
                    ✕
                </button>
            </div>

            <div class="flex-1 overflow-y-auto flex flex-col gap-2">
                <template x-if="$store.posOffline.authExpired">
                    <div class="p-3 mb-1 rounded-xl bg-amber-500/10 border border-amber-500/30 text-amber-600 dark:text-amber-400 text-xs flex flex-col gap-1.5">
                        <div class="font-semibold flex items-center gap-1.5">
                            <svg class="w-4 h-4 flex-shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z"/></svg>
                            Sesi Login Kedaluwarsa
                        </div>
                        <p class="text-[11px]" x-text="$store.posOffline.authErrorMessage"></p>
                        <button type="button" onclick="location.reload()" class="mt-1 py-1 px-3 bg-amber-500 hover:bg-amber-600 text-white font-semibold rounded-lg text-[11px] self-start transition-colors">
                            Muat Ulang Halaman
                        </button>
                    </div>
                </template>
                <template x-if="$store.posOffline.outboxItems.length === 0">
                    <div class="p-8 text-center text-xs text-ink-400">
                        Tidak ada antrean transaksi offline saat ini.
                    </div>
                </template>
                <template x-for="item in $store.posOffline.outboxItems" :key="item.offline_uuid || item.pickup_uuid || item.retur_uuid">
                    <div class="p-3 rounded-xl border border-ink-100 dark:border-white/10 bg-ink-50/50 dark:bg-white/[0.02] flex flex-col gap-1.5 text-xs">
                        <div class="flex items-center justify-between">
                            <span class="font-bold text-ink-900 dark:text-white" x-text="item.display_title || item.server_no_transaksi || (item.offline_uuid ? item.offline_uuid.slice(0, 8) : 'Item')"></span>
                            <span
                                class="px-2 py-0.5 rounded-full text-[10px] font-bold"
                                :class="{
                                    'bg-emerald-500/10 text-emerald-500 border border-emerald-500/20': item.status === 'synced',
                                    'bg-amber-500/10 text-amber-500 border border-amber-500/20': item.status === 'pending',
                                    'bg-rose-500/10 text-rose-500 border border-rose-500/20': item.status === 'conflict' || item.status === 'failed'
                                }"
                                x-text="item.status.toUpperCase()"
                            ></span>
                        </div>
                        <div class="flex items-center justify-between text-ink-500">
                            <span x-text="item.client_created_at ? new Date(item.client_created_at).toLocaleTimeString('id-ID') : '-'"></span>
                            <span class="font-semibold text-ink-900 dark:text-white" x-text="item.display_subtitle || ('Rp ' + Number(item.total_nominal || 0).toLocaleString('id-ID'))"></span>
                        </div>
                        <template x-if="item.error_message">
                            <div class="text-[11px] text-rose-500 font-medium" x-text="item.error_message"></div>
                        </template>
                        <template x-if="item.status === 'conflict' || item.status === 'failed'">
                            <div class="flex items-center gap-2 pt-1 border-t border-ink-100 dark:border-white/5 mt-1">
                                <button
                                    type="button"
                                    @click.stop="$store.posOffline.retryOutboxItem(item.entry_type || item.item_type || 'pos', item.offline_uuid || item.pickup_uuid || item.retur_uuid)"
                                    class="px-2 py-0.5 rounded bg-primary-50 dark:bg-primary-500/10 text-up-primary hover:bg-primary-100 text-[10px] font-semibold"
                                >
                                    Ulangi
                                </button>
                                <button
                                    type="button"
                                    @click.stop="$store.posOffline.dismissOutboxItem(item.entry_type || item.item_type || 'pos', item.offline_uuid || item.pickup_uuid || item.retur_uuid)"
                                    class="px-2 py-0.5 rounded bg-rose-50 dark:bg-rose-500/10 text-rose-500 hover:bg-rose-100 text-[10px] font-semibold"
                                >
                                    Hapus
                                </button>
                            </div>
                        </template>
                    </div>
                </template>
            </div>

            <div class="pt-3 border-t border-ink-100 dark:border-white/10 flex items-center gap-2">
                <button
                    type="button"
                    @click="$store.posOffline.triggerAutoSync()"
                    :disabled="$store.posOffline.isSyncing || !$store.posOffline.isOnline"
                    class="flex-1 py-2 rounded-xl bg-up-primary text-white font-semibold text-xs cursor-pointer disabled:opacity-50"
                >
                    <span x-text="$store.posOffline.isSyncing ? 'Memproses...' : 'Sinkronkan Sekarang'"></span>
                </button>
            </div>
        </div>
    </div>

    <!-- TOP CONTROL BAR: Scan/Search, Gudang, Pelanggan, Aksi Cepat & Big Total -->
    <div class="relative z-50 glass-panel p-2 sm:p-3.5 rounded-2xl border border-ink-200/80 dark:border-white/10 shadow-sm flex-shrink-0 flex flex-col gap-2 sm:gap-2.5">
        <div class="flex items-center gap-2 sm:gap-2.5 flex-wrap lg:flex-nowrap justify-between">
            <!-- Search & Barcode Input with Full-Width Dropdown (Desktop) / Fullscreen Search Sheet (Mobile) -->
            <div class="flex-1 min-w-[200px] sm:min-w-[260px]" @click.outside="searchOpen = false">
                <x-prism.barcode-scan-input
                    placeholder="Scan Barcode / ketik nama barang (F2 / Kamera)..."
                    model="search"
                    binding="blur"
                    @keydown.enter.prevent="clearTimeout(window.__posSuggestTimer); $wire.scanAtauCari($refs.barcodeInput.value.trim()); setTimeout(() => { const el = document.querySelector('[data-barcode-input]'); if (el && el.value.trim() !== '') searchOpen = true; }, 400)"
                    :continuous="true"
                    title="Kamera Scanner Barcode Kasir"
                    @input="(() => { clearTimeout(window.__posSuggestTimer); const v = $refs.barcodeInput.value; if (v.length >= 1) { window.__posSuggestTimer = setTimeout(() => searchOpen = true, 90); } else { searchOpen = false; } })()"
                />

                <!-- Fullscreen Overlay on Mobile / Wide Full-Width Panel on Desktop (Apple-Grade Tactile Transition) -->
                <div
                    x-show="searchOpen"
                    x-transition:enter="transition ease-out duration-200"
                    x-transition:enter-start="opacity-0 translate-y-3 sm:translate-y-2 scale-[0.99] sm:scale-[0.98]"
                    x-transition:enter-end="opacity-100 translate-y-0 scale-100"
                    x-transition:leave="transition ease-in duration-150"
                    x-transition:leave-start="opacity-100 translate-y-0 scale-100"
                    x-transition:leave-end="opacity-0 translate-y-3 sm:translate-y-2 scale-[0.99] sm:scale-[0.98]"
                    class="fixed inset-0 z-50 sm:absolute sm:inset-auto sm:left-0 sm:right-0 sm:w-full sm:top-full sm:mt-2 origin-top bg-white/98 dark:bg-[#0B1120]/98 sm:bg-white/95 sm:dark:bg-[#0B1120]/95 backdrop-blur-2xl border-0 sm:border border-ink-200/90 dark:border-white/15 rounded-none sm:rounded-2xl shadow-2xl overflow-hidden h-full max-h-screen sm:h-auto sm:max-h-[75vh] flex flex-col"
                    x-cloak
                >
                    <!-- Dedicated Mobile Search Header (sm:hidden) -->
                    <div class="sm:hidden p-2 bg-white/90 dark:bg-[#0B1120]/90 backdrop-blur-xl border-b border-ink-200/80 dark:border-white/10 flex flex-col gap-1.5 shrink-0">
                        <div class="flex items-center gap-2">
                            <button
                                type="button"
                                @click="searchOpen = false"
                                class="w-10 h-10 rounded-xl text-ink-600 dark:text-ink-300 hover:bg-black/5 dark:hover:bg-white/10 active:scale-95 transition flex items-center justify-center cursor-pointer shrink-0"
                                aria-label="Tutup pencarian"
                            >
                                <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M15 19l-7-7 7-7" />
                                </svg>
                            </button>

                            <div class="relative flex-1">
                                <input
                                    type="text"
                                    wire:model.live.debounce.300ms="search"
                                    wire:keydown.enter="scanEnter"
                                    placeholder="Cari produk / scan barcode..."
                                    class="w-full pl-9 pr-9 py-2 rounded-xl glass-input text-base font-medium min-h-[42px] focus:ring-2 focus:ring-up-primary/30"
                                    autofocus
                                />
                                <div class="absolute left-3 top-1/2 -translate-y-1/2 text-ink-400 pointer-events-none">
                                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z" />
                                    </svg>
                                </div>
                                @if(strlen($search) > 0)
                                    <button
                                        type="button"
                                        wire:click="$set('search', '')"
                                        class="absolute right-2.5 top-1/2 -translate-y-1/2 p-1 text-ink-400 hover:text-ink-600 dark:hover:text-white"
                                        aria-label="Bersihkan"
                                    >✕</button>
                                @endif
                            </div>

                            <!-- Mobile Camera Scanner Trigger -->
                            <button
                                type="button"
                                @click="if (window.uteBarcode && window.uteBarcode.openCameraScanner) { window.uteBarcode.openCameraScanner({ title: 'Scan Barcode Produk', continuous: true, onScan: (code) => { if (typeof $wire !== 'undefined' && typeof $wire.scanBarcodeDirect === 'function') { $wire.scanBarcodeDirect(code); } else { $wire.set('search', code); } } }); }"
                                class="w-10 h-10 rounded-xl bg-up-primary/10 text-up-primary border border-up-primary/25 hover:bg-up-primary/20 active:scale-95 transition flex items-center justify-center cursor-pointer shrink-0"
                                title="Buka Kamera Barcode"
                                aria-label="Scan barcode kamera"
                            >
                                <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v1m6 11h2m-6 0h-2v4m0-11v3m0 0h.01M12 12h4.01M16 20h4M4 12h4m12 0h.01M5 8h2a1 1 0 001-1V5a1 1 0 00-1-1H5a1 1 0 00-1 1v2a1 1 0 001 1zm12 0h2a1 1 0 001-1V5a1 1 0 00-1-1h-2a1 1 0 00-1 1v2a1 1 0 001 1zM5 20h2a1 1 0 001-1v-2a1 1 0 00-1-1H5a1 1 0 00-1 1v2a1 1 0 001 1z" />
                                </svg>
                            </button>

                            <!-- Mobile Filter Bottom Sheet Trigger -->
                            <button
                                type="button"
                                @click="mobileFilterOpen = true"
                                class="w-10 h-10 rounded-xl border border-ink-200/80 dark:border-white/10 hover:bg-black/5 dark:hover:bg-white/5 active:scale-95 transition flex items-center justify-center cursor-pointer relative shrink-0 text-ink-700 dark:text-ink-200"
                                title="Buka Filter Katalog"
                                aria-label="Filter"
                            >
                                <svg class="w-5 h-5 text-up-primary" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 6V4m0 2a2 2 0 100 4m0-4a2 2 0 110 4m-6 8a2 2 0 100-4m0 4a2 2 0 110-4m0 4v2m0-6V4m6 6v10m6-2a2 2 0 100-4m0 4a2 2 0 110-4m0 4v2m0-6V4"/>
                                </svg>
                                @if(collect($visibleFilters)->contains(true))
                                    <span class="absolute top-2 right-2 w-2 h-2 rounded-full bg-up-primary ring-2 ring-white dark:ring-[#0B1120]"></span>
                                @endif
                            </button>
                        </div>

                        <!-- Mobile Active Filter Pills Strip -->
                        <div class="flex items-center gap-1.5 overflow-x-auto no-scrollbar text-[11px] pt-0.5">
                            <span class="px-2 py-0.5 rounded-full bg-up-primary/10 text-up-primary font-bold tabular-nums shrink-0">
                                {{ count($products) }}{{ $adaLebihBanyak ? '+' : '' }} item
                            </span>
                            @if($filterKategoriId)
                                <span class="inline-flex items-center gap-1 px-2 py-0.5 rounded-full bg-ink-100 dark:bg-white/10 text-ink-800 dark:text-ink-200 font-medium shrink-0">
                                    Kat: {{ $kategoriList->flatMap(fn($k) => collect([$k])->merge($k->children))->firstWhere('id', $filterKategoriId)?->nama ?? 'Dipilih' }}
                                    <button type="button" wire:click="$set('filterKategoriId', null)" class="text-ink-400 hover:text-up-red font-bold">✕</button>
                                </span>
                            @endif
                            @if($filterBrandId)
                                <span class="inline-flex items-center gap-1 px-2 py-0.5 rounded-full bg-ink-100 dark:bg-white/10 text-ink-800 dark:text-ink-200 font-medium shrink-0">
                                    Brand: {{ $brandList->firstWhere('id', $filterBrandId)?->nama ?? 'Dipilih' }}
                                    <button type="button" wire:click="$set('filterBrandId', null)" class="text-ink-400 hover:text-up-red font-bold">✕</button>
                                </span>
                            @endif
                            @if($filterBrandKompatibel)
                                <span class="inline-flex items-center gap-1 px-2 py-0.5 rounded-full bg-ink-100 dark:bg-white/10 text-ink-800 dark:text-ink-200 font-medium shrink-0">
                                    Merk HP: {{ $filterBrandKompatibel }}
                                    <button type="button" wire:click="$set('filterBrandKompatibel', null)" class="text-ink-400 hover:text-up-red font-bold">✕</button>
                                </span>
                            @endif
                            @if($filterModelKompatibel)
                                <span class="inline-flex items-center gap-1 px-2 py-0.5 rounded-full bg-ink-100 dark:bg-white/10 text-ink-800 dark:text-ink-200 font-medium shrink-0">
                                    Tipe HP: {{ \App\Modules\Wms\Models\TipeHp::resolveLabelForModel($filterModelKompatibel, $filterBrandKompatibel ?? null) }}
                                    <button type="button" wire:click="$set('filterModelKompatibel', null)" class="text-ink-400 hover:text-up-red font-bold">✕</button>
                                </span>
                            @endif
                            @if($filterStokStatus !== 'semua')
                                <span class="inline-flex items-center gap-1 px-2 py-0.5 rounded-full bg-emerald-500/10 text-emerald-500 border border-emerald-500/20 font-bold uppercase text-[10px] shrink-0">
                                    Stok: {{ $filterStokStatus }}
                                    <button type="button" wire:click="$set('filterStokStatus', 'semua')" class="text-emerald-500 hover:text-up-red font-bold">✕</button>
                                </span>
                            @endif
                        </div>
                    </div>

                    <!-- Desktop Header (hidden sm:flex) -->
                    <div class="hidden sm:flex px-3.5 sm:px-4 py-2.5 bg-ink-50/90 dark:bg-white/[0.04] border-b border-ink-200/80 dark:border-white/10 items-center justify-between text-xs flex-shrink-0">
                        <div class="flex items-center gap-2">
                            <span class="font-bold text-ink-900 dark:text-white flex items-center gap-1.5">
                                <svg class="w-3.5 h-3.5 text-up-primary" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z" />
                                </svg>
                                {{ strlen($search) > 0 ? 'Hasil Pencarian Produk' : 'Katalog Produk Cepat' }}
                            </span>
                            <span class="px-2 py-0.5 rounded-full bg-up-primary/10 text-up-primary font-bold text-[10px] tabular-nums border border-up-primary/20">
                                {{ count($products) }}{{ $adaLebihBanyak ? '+' : '' }} item
                            </span>
                        </div>
                        <button
                            type="button"
                            @click="searchOpen = false"
                            class="text-xs text-ink-400 hover:text-ink-900 dark:hover:text-white cursor-pointer px-2 py-1 rounded-lg hover:bg-ink-200/70 dark:hover:bg-white/10 transition-colors"
                        >
                            ✕ Tutup (ESC)
                        </button>
                    </div>

                    <div
                        class="overflow-y-auto divide-y divide-ink-200/60 dark:divide-white/5 p-1 sm:p-1.5 space-y-0.5 overscroll-contain flex-1 min-h-0"
                        @scroll.passive="if ($wire.adaLebihBanyak && !window._posLoadingMore && ($el.scrollHeight - $el.scrollTop - $el.clientHeight < 350)) { window._posLoadingMore = true; $wire.call('muatLebihBanyak').finally(() => { window._posLoadingMore = false; }); }"
                    >
                        <div wire:loading.delay wire:target="search" class="p-3 space-y-2">
                            <x-ui.skeleton variant="card" />
                            <x-ui.skeleton variant="card" />
                        </div>

                        @forelse($products as $prod)
                            @php
                                $stokTotal = $stokPerProduk[$prod->id] ?? (\App\Modules\Pos\Livewire\PosKasir::STOK_TANPA_GUDANG);
                                $stokKosong = $stokTotal <= 0;
                                $gudangDipilih = (bool) $selectedGudangId;
                                $alasanTidakBisaDipilih = ! $gudangDipilih
                                    ? 'Pilih gudang terlebih dahulu untuk melihat stok & memilih produk ini.'
                                    : "Stok {$prod->nama} habis di gudang ini — tidak bisa dipilih. Pilih gudang lain yang punya stok.";
                                $pricing = app(\App\Modules\Pos\Services\PricingService::class)->resolve($prod, $customer);
                                $baseHarga = (float) $pricing['harga'];
                                $satuanDasar = strtoupper($prod->satuan ?: 'PCS');
                                $satuanList = $prod->satuanKonversi ?? collect();
                            @endphp
                            <div
                                wire:key="search-product-{{ $prod->id }}"
                                @if($stokKosong)
                                    role="button"
                                    aria-disabled="true"
                                    title="{{ $alasanTidakBisaDipilih }}"
                                @endif
                                class="p-1 sm:p-2 rounded-lg border border-transparent transition-all duration-150 ease-[cubic-bezier(0.23,1,0.32,1)] active:scale-[0.99] flex flex-col gap-1 {{ $stokKosong ? 'opacity-60 grayscale-[40%] bg-ink-50/40 dark:bg-white/[0.01]' : 'hover:bg-ink-50/90 dark:hover:bg-white/[0.04] hover:border-ink-200/60 dark:border-white/10' }}"
                            >
                                <div class="flex items-start justify-between gap-2">
                                    <div class="min-w-0 flex items-start gap-2 flex-1">
                                        <!-- Thumbnail with fallback icon -->
                                        <div class="w-8 h-8 rounded-md bg-ink-100 dark:bg-white/5 border border-ink-200/80 dark:border-white/10 flex-shrink-0 flex items-center justify-center overflow-hidden">
                                            @if($prod->thumbnail_url ?: $prod->gambar)
                                                <img src="{{ $prod->thumbnail_url ?: $prod->gambar }}" alt="{{ $prod->nama }}" class="w-full h-full object-cover rounded-xl" onerror="this.style.display='none'; this.nextElementSibling.classList.remove('hidden');">
                                                <div class="hidden w-full h-full items-center justify-center text-ink-400 dark:text-ink-500">
                                                    <svg class="w-4 h-4 opacity-40" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M4 16l4.586-4.586a2 2 0 012.828 0L16 16m-2-2l1.586-1.586a2 2 0 012.828 0L20 14m-6-6h.01M6 20h12a2 2 0 002-2V6a2 2 0 00-2-2H6a2 2 0 00-2 2v12a2 2 0 002 2z"/>
                                                    </svg>
                                                </div>
                                            @else
                                                <svg class="w-5 h-5 text-ink-400 dark:text-ink-500 opacity-60" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M20 7l-8-4-8 4m16 0l-8 4m8-4v10l-8 4m0-10L4 7m8 4v10M4 7v10l8 4" />
                                                </svg>
                                            @endif
                                        </div>

                                        <!-- Title, SKU, Chips & Apple-grade compatibility badge -->
                                        <div class="min-w-0 flex-1">
                                            <div class="flex items-center gap-1 flex-wrap mb-0.5">
                                                <span class="font-mono text-[9px] sm:text-[10px] font-bold text-ink-600 dark:text-ink-400 bg-ink-100 dark:bg-white/5 px-1 py-0.5 rounded border border-ink-200/60 dark:border-white/5">
                                                    {{ $prod->sku }}
                                                </span>
                                                <span class="text-[9px] uppercase font-semibold text-ink-500 dark:text-ink-400 bg-ink-100/60 dark:bg-white/5 px-1 py-0.5 rounded">
                                                    {{ $prod->kategoriRelasi?->nama ?? $prod->kategori ?? 'Sparepart' }}
                                                </span>
                                                @if($prod->brand?->nama ?? $prod->brand)
                                                    <span class="text-[9px] font-semibold text-ink-600 dark:text-ink-300 bg-ink-100/80 dark:bg-white/10 px-1 py-0.5 rounded">
                                                        {{ $prod->brand?->nama ?? $prod->brand }}
                                                    </span>
                                                @endif
                                                @if($prod->supplier?->nama)
                                                    <span class="text-[8px] font-medium text-amber-600 dark:text-amber-400/80" title="Suplier: {{ $prod->supplier->nama }}">
                                                        {{ $prod->supplier->nama }}
                                                    </span>
                                                @endif
                                                @php
                                                    $namaGudangAktif = $gudangs->firstWhere('id', $selectedGudangId)?->nama;
                                                    $posisiRak = !empty($rakPerProduk[$prod->id]) ? implode(', ', $rakPerProduk[$prod->id]) : null;
                                                @endphp
                                                @if($selectedGudangId && $namaGudangAktif)
                                                    <span class="text-[8px] font-medium text-sky-600 dark:text-sky-400/80" title="Gudang: {{ $namaGudangAktif }}">
                                                        {{ $namaGudangAktif }}
                                                    </span>
                                                @endif
                                                @if($posisiRak)
                                                    <span class="text-[8px] font-medium text-violet-600 dark:text-violet-400/80" title="Posisi Rak: {{ $posisiRak }}">
                                                        Rak: {{ $posisiRak }}
                                                    </span>
                                                @endif
                                                <span class="text-[8px] font-medium text-ink-500 dark:text-ink-400">
                                                    {{ $satuanDasar }}
                                                </span>
                                            </div>

                                            <h4 class="font-bold text-xs text-ink-900 dark:text-white leading-snug break-words">
                                                {{ $prod->nama }}
                                            </h4>

                                            @php
                                                $thModels = $prod->daftar_kompatibel;
                                            @endphp
                                            @if($thModels->isNotEmpty())
                                                <div class="flex items-center gap-1 flex-wrap mt-1">
                                                    <span class="text-[8px] font-medium text-up-primary/80" title="{{ $thModels->join(', ') }}">
                                                        Kompatibel: {{ $thModels->take(3)->join(', ') }}{{ $thModels->count() > 3 ? ' +'.($thModels->count() - 3) : '' }}
                                                    </span>
                                                </div>
                                            @endif
                                        </div>
                                    </div>

                                    <!-- Price & Stock Badge -->
                                    <div class="text-right flex-shrink-0 flex flex-col items-end gap-1">
                                        @if(($pricing['diskon_nominal'] ?? 0) > 0)
                                            <div class="flex items-center gap-1">
                                                <span class="text-[10px] text-ink-400 line-through tabular-nums">
                                                    Rp {{ number_format($pricing['harga_dasar'], 0, ',', '.') }}
                                                </span>
                                                @if(!empty($pricing['tier']))
                                                    <span class="px-1.5 py-0.2 rounded-full text-[9px] font-bold bg-up-primary/10 text-up-primary border border-up-primary/20">
                                                        {{ $pricing['tier'] }}
                                                    </span>
                                                @endif
                                            </div>
                                        @endif
                                        <span class="text-xs font-black text-up-mint tabular-nums">
                                            Rp {{ number_format($baseHarga, 0, ',', '.') }}
                                            <span class="text-[8px] font-normal text-ink-400">/{{ $satuanDasar }}</span>
                                        </span>
                                        @if(($pricing['diskon_nominal'] ?? 0) > 0)
                                            <span class="text-[9px] font-semibold text-emerald-500 tabular-nums">
                                                Hemat Rp {{ number_format($pricing['diskon_nominal'], 0, ',', '.') }}
                                            </span>
                                        @endif

                                        @if($stokKosong)
                                            <x-prism.status-pill status="batal">
                                                {{ $gudangDipilih ? 'Stok kosong' : 'Pilih gudang dulu' }}
                                            </x-prism.status-pill>
                                            <span class="hidden">{{ $alasanTidakBisaDipilih }}</span>
                                        @else
                                            <div class="flex items-center gap-1.5 mt-1 flex-wrap justify-end">
                                                <x-prism.stock-gauge :stok="$stokTotal" :min="5" />
                                                <!-- Tombol Tambah Satuan Dasar -->
                                                <button
                                                    type="button"
                                                    wire:click="addToCart({{ $prod->id }})"
                                                    @click="searchOpen = false"
                                                    title="Tambah 1 {{ $satuanDasar }}"
                                                    class="px-2 py-1 rounded-lg text-[10px] font-bold bg-up-primary hover:bg-up-primary-dark active:bg-indigo-700 text-white cursor-pointer transition-all duration-150 active:scale-[0.97] flex items-center justify-center gap-0.5 shadow-sm shadow-up-primary/20"
                                                >
                                                    <span>+ {{ $satuanDasar }}</span>
                                                </button>

                                                <!-- Tombol Tambah Tiap Multi-Satuan Konversi -->
                                                @foreach($satuanList as $sk)
                                                    <button
                                                        type="button"
                                                        wire:click="addToCart({{ $prod->id }}, null, '{{ $sk->satuan_kode }}')"
                                                        @click="searchOpen = false"
                                                        title="Tambah 1 {{ strtoupper($sk->satuan_kode) }}"
                                                        class="px-2 py-1 rounded-lg text-[10px] font-bold bg-indigo-500/10 hover:bg-indigo-500/20 active:bg-indigo-500/30 text-indigo-600 dark:text-indigo-300 border border-indigo-500/20 cursor-pointer transition-all duration-150 active:scale-[0.97] flex items-center justify-center gap-0.5"
                                                    >
                                                        <span>+ {{ strtoupper($sk->satuan_kode) }}</span>
                                                    </button>
                                                @endforeach
                                            </div>
                                        @endif
                                    </div>
                                </div>

                                <!-- Pilihan Kemasan (kompak) -->
                                @if($satuanList->isNotEmpty())
                                    <div class="flex items-center gap-1 flex-wrap pt-1 border-t border-ink-100 dark:border-white/5">
                                        <span class="text-[8px] font-medium text-ink-400/70 hidden sm:inline">Kemasan:</span>
                                        @foreach($satuanList as $sk)
                                            @php
                                                $fKonv = max(0.0001, (float) $sk->faktor_konversi);
                                                $hargaSk = $sk->harga_jual > 0 ? (float) $sk->harga_jual : round($baseHarga * $fKonv, 2);
                                            @endphp
                                            <span class="text-[8px] px-1 py-0.5 rounded bg-ink-100 dark:bg-white/5 text-ink-600 dark:text-ink-300 tabular-nums">
                                                {{ strtoupper($sk->satuan_kode) }} ({{ $fKonv + 0 }}) → Rp{{ number_format($hargaSk, 0, ',', '.') }}
                                            </span>
                                        @endforeach
                                    </div>
                                @endif
                            </div>
                        @empty
                            <div class="py-8">
                                <x-ui.empty-state
                                    title="Tidak ada produk ditemukan"
                                    description="Tidak ada item yang cocok dengan pencarian '{{ $search }}'. Coba gunakan kata kunci atau SKU lain."
                                />
                            </div>
                        @endforelse

                        @if($adaLebihBanyak)
                            <div
                                wire:key="pos-sentinel-{{ $batasProduk }}"
                                wire:intersect.threshold.5="muatLebihBanyak"
                                wire:click="muatLebihBanyak"
                                role="button"
                                tabindex="0"
                                class="h-12 flex items-center justify-center p-2 rounded-xl text-xs font-semibold text-up-primary hover:bg-up-primary/10 transition-colors cursor-pointer select-none my-1"
                                title="Klik untuk memuat lebih banyak produk"
                            >
                                <span wire:loading.remove wire:target="muatLebihBanyak" class="flex items-center gap-1.5">
                                    <svg class="w-4 h-4 text-up-primary animate-bounce" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7" />
                                    </svg>
                                    Memuat lebih banyak produk...
                                </span>
                                <span wire:loading wire:target="muatLebihBanyak" class="flex items-center gap-2 text-ink-500 dark:text-ink-400">
                                    <svg class="w-4 h-4 animate-spin text-up-primary" fill="none" viewBox="0 0 24 24">
                                        <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle>
                                        <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4zm2 5.291A7.962 7.962 0 014 12H0c0 3.042 1.135 5.824 3 7.938l3-2.647z"></path>
                                    </svg>
                                    Memuat produk...
                                </span>
                            </div>
                        @else
                            <div class="p-2.5 text-center">
                                <span class="text-xs font-medium text-ink-400 dark:text-ink-500">Semua produk termuat</span>
                            </div>
                        @endif
                    </div>
                </div>
            </div>

            <!-- Filter Preferences Button (Desktop Only - Mobile via Action Strip Pill) -->
            <button
                type="button"
                @click="desktopFilterDrawerOpen = !desktopFilterDrawerOpen"
                :class="desktopFilterDrawerOpen ? 'bg-up-primary/10 border-up-primary/40 text-up-primary dark:text-up-primary' : ''"
                class="hidden sm:flex px-3.5 py-2.5 rounded-xl border border-ink-200/80 dark:border-white/10 text-xs font-semibold text-ink-600 dark:text-ink-300 hover:text-ink-900 dark:hover:text-white hover:bg-ink-100 dark:hover:bg-white/5 transition-all duration-150 ease-[cubic-bezier(0.23,1,0.32,1)] active:scale-[0.97] items-center gap-1.5 whitespace-nowrap cursor-pointer min-h-[44px]"
                title="Atur filter pencarian produk"
            >
                <svg class="w-4 h-4 text-up-primary" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 6V4m0 2a2 2 0 100 4m0-4a2 2 0 110 4m-6 8a2 2 0 100-4m0 4a2 2 0 110-4m0 4v2m0-6V4m6 6v10m6-2a2 2 0 100-4m0 4a2 2 0 110-4m0 4v2m0-6V4"/>
                </svg>
                <span>Filter</span>
                @if(collect($visibleFilters)->contains(true))
                    <span class="w-2 h-2 rounded-full bg-up-primary"></span>
                @endif
            </button>

            @if(isset($gudangs) && $gudangs->count() > 1)
                <!-- Gudang Selector (Desktop Only to save mobile space) -->
                <div class="hidden sm:block w-36 md:w-44 flex-shrink-0">
                    <select
                        wire:model.live="selectedGudangId"
                        class="w-full px-2.5 py-2.5 rounded-xl glass-input text-xs font-semibold min-h-[44px] cursor-pointer"
                        title="Pilih Gudang Sumber Stok POS"
                    >
                        @foreach($gudangs as $g)
                            <option value="{{ $g->id }}" class="bg-ink-900 text-white" @selected($g->id == $selectedGudangId)>
                                {{ $g->nama }}
                            </option>
                        @endforeach
                    </select>
                </div>
            @endif

            <!-- Kolom Pencarian Konsumen Optimal (Desktop Only - Mobile via Chip/Modal) -->
            <div
                class="hidden sm:block w-64 md:w-72 lg:w-80 flex-shrink-0 relative"
                x-data="{ crmOpen: false }"
                @click.outside="crmOpen = false"
            >
                <div class="relative flex items-center">
                    <input
                        type="text"
                        wire:model.live.debounce.250ms="pelangganSearch"
                        @focus="crmOpen = true"
                        @input="crmOpen = true"
                        placeholder="Cari konsumen (nama / no HP)..."
                        class="w-full pl-8 pr-8 py-2.5 rounded-xl glass-input text-xs font-medium min-h-[44px]"
                    />
                    <div class="absolute left-2.5 pointer-events-none text-ink-400">
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M16 7a4 4 0 11-8 0 4 4 0 018 0zM12 14a7 7 0 00-7 7h14a7 7 0 00-7-7z" />
                        </svg>
                    </div>
                    @if(strlen($pelangganSearch) > 0)
                        <button
                            type="button"
                            wire:click="$set('pelangganSearch', '')"
                            @click="crmOpen = false"
                            class="absolute right-2.5 text-ink-400 hover:text-ink-900 dark:hover:text-white p-1 rounded-md"
                        >
                            ✕
                        </button>
                    @endif
                </div>

                <!-- Floating Customer Search Results -->
                <div
                    x-show="crmOpen"
                    x-data="{
                        initMore() {
                            const sentinel = this.$refs.pelangganSentinel;
                            if (!sentinel) return;
                            const observer = new IntersectionObserver((entries) => {
                                if (entries[0].isIntersecting && $wire.pelangganLimit < 200) $wire.loadMorePelanggan();
                            }, { root: this.$refs.pelangganList, rootMargin: '40px' });
                            observer.observe(sentinel);
                        }
                    }"
                    x-init="initMore()"
                    x-transition:enter="transition ease-out duration-120"
                    x-transition:enter-start="opacity-0 translate-y-1"
                    x-transition:enter-end="opacity-100 translate-y-0"
                    x-transition:leave="transition ease-in duration-100"
                    x-transition:leave-start="opacity-100"
                    x-transition:leave-end="opacity-0 translate-y-1"
                    x-ref="pelangganList"
                    class="absolute left-0 right-0 top-full mt-1.5 z-50 bg-white dark:bg-[#0B1120] border border-ink-200/90 dark:border-white/15 rounded-2xl shadow-2xl overflow-hidden max-h-64 overflow-y-auto p-1 text-xs"
                    x-cloak
                >
                    @if($pelangganCari->isNotEmpty())
                        <div class="px-2.5 py-1.5 text-[10px] uppercase font-bold text-ink-400 tracking-wider">
                            {{ strlen($pelangganSearch) >= 1 ? 'Hasil Pencarian Konsumen' : 'Konsumen Terakhir / Cepat' }}
                        </div>
                        @foreach($pelangganCari as $p)
                            <div
                                wire:key="pelanggan-pilih-{{ $p->id }}"
                                wire:click="setPelanggan({{ $p->id }})"
                                @click="crmOpen = false"
                                class="p-2 rounded-xl flex items-center justify-between gap-2 hover:bg-up-primary/10 cursor-pointer transition select-none group"
                            >
                                <div class="min-w-0">
                                    <div class="font-bold text-ink-900 dark:text-white truncate group-hover:text-up-primary">
                                        {{ $p->nama }}
                                    </div>
                                    <div class="text-[11px] text-ink-500 font-mono">
                                        {{ $p->telepon ?: '-' }}
                                    </div>
                                </div>
                                <span class="px-2 py-0.5 rounded-full bg-up-primary/10 text-up-primary font-bold text-[10px] whitespace-nowrap">
                                    {{ $p->tierMembership?->nama ?? 'Retail' }}
                                </span>
                            </div>
                        @endforeach
                            <div x-ref="pelangganSentinel" class="h-4"></div>
                            @if($pelangganCari->count() >= $pelangganLimit && $pelangganLimit < 200)
                                <button type="button" wire:click="loadMorePelanggan"
                                        class="w-full py-1.5 text-center text-[11px] font-bold text-up-primary hover:bg-up-primary/10 rounded-lg cursor-pointer">
                                    Muat lebih banyak
                                </button>
                            @endif
                    @else
                        <!-- Tidak ditemukan -> Tombol Tambah Konsumen Baru -->
                        <div class="p-3 text-center space-y-2">
                            <p class="text-xs text-ink-500 dark:text-ink-400">
                                Konsumen "<span class="font-bold text-ink-900 dark:text-white">{{ $pelangganSearch }}</span>" tidak ditemukan.
                            </p>
                            <button
                                type="button"
                                wire:click="openPelangganBaru"
                                @click="crmOpen = false"
                                class="w-full py-2 px-3 rounded-xl bg-up-primary hover:bg-indigo-600 text-white font-bold text-xs shadow-sm shadow-up-primary/20 transition flex items-center justify-center gap-1.5 cursor-pointer"
                            >
                                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4" />
                                </svg>
                                <span>+ Tambah Konsumen Baru</span>
                            </button>
                        </div>
                    @endif
                </div>
            </div>

            <!-- SID RETAIL STYLE BIG DISPLAY TOTAL (Desktop Only - Mobile shown on Sticky Checkout Bar) -->
            <div class="hidden sm:flex px-3.5 py-1.5 rounded-xl bg-ink-900 dark:bg-black/80 border border-ink-700/80 dark:border-white/10 flex-col justify-center items-end min-w-[150px] sm:min-w-[180px] min-h-[44px] flex-shrink-0 shadow-inner">
                <span class="text-[9px] uppercase font-bold text-ink-400 tracking-wider">TOTAL TAGIHAN</span>
                <span class="text-xl sm:text-2xl font-black font-mono text-up-mint tabular-nums leading-tight">
                    Rp {{ number_format($totalAkhir, 0, ',', '.') }}
                </span>
            </div>
        </div>

        <!-- BARIS 2: SHORTCUT AKSI KASIR (GUDANG, PELANGGAN, RETUR, RIWAYAT, ONLINE, SERVIS) & DATA KONSUMEN -->
        <div class="flex flex-col sm:flex-row items-stretch sm:items-center justify-between gap-2.5 pt-2 border-t border-ink-200/50 dark:border-white/5">
            <!-- Left: Shortcut Actions (Horizontally Scrollable Action Pill Strip on Mobile) -->
            <div class="flex items-center gap-1.5 sm:gap-2 overflow-visible no-scrollbar py-1 -mx-2 px-2 sm:mx-0 sm:px-0 flex-nowrap sm:flex-wrap w-auto shrink-0 order-last sm:order-none">
                <!-- Mobile Gudang Selector (sm:hidden) -->
                @if(isset($gudangs) && $gudangs->count() > 1)
                    <div class="hidden relative shrink-0">
                        <select
                            wire:model.live="selectedGudangId"
                            class="text-xs font-bold py-1.5 pl-2 pr-6 rounded-xl bg-ink-100 dark:bg-white/5 border border-ink-200/80 dark:border-white/10 text-ink-800 dark:text-ink-200 cursor-pointer appearance-none min-h-[38px]"
                            title="Pilih Gudang Sumber Stok POS"
                        >
                            @foreach($gudangs as $g)
                                <option value="{{ $g->id }}" class="bg-white dark:bg-[#0B1120] text-ink-900 dark:text-white" @selected($g->id == $selectedGudangId)>
                                    🏬 {{ $g->nama }}
                                </option>
                            @endforeach
                        </select>
                        <div class="pointer-events-none absolute inset-y-0 right-0 flex items-center px-1.5 text-ink-400">
                            <svg class="w-3 h-3" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7"/></svg>
                        </div>
                    </div>
                @endif

                <!-- Mobile Customer Selector Pill (sm:hidden, selalu tampil agar kasir bisa pilih/ganti pelanggan di HP) -->
                <button
                    type="button"
                    @click="mobileCrmOpen = true"
                    class="hidden px-2.5 py-1.5 rounded-xl border text-xs font-semibold flex items-center gap-1.5 transition active:scale-95 cursor-pointer min-h-[32px] shrink-0 whitespace-nowrap {{ $customer ? 'bg-up-primary/10 border-up-primary/30 text-up-primary font-bold' : 'bg-ink-100 dark:bg-white/5 border-ink-200/80 dark:border-white/10 text-ink-700 dark:text-ink-200' }}"
                    title="Pilih / Cari Pelanggan CRM"
                >
                    <svg class="w-3.5 h-3.5 {{ $customer ? 'text-up-primary' : 'text-ink-400' }}" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M16 7a4 4 0 11-8 0 4 4 0 018 0zM12 14a7 7 0 00-7 7h14a7 7 0 00-7-7z" />
                    </svg>
                    <span class="truncate max-w-[110px]">{{ $customer ? $customer->nama : 'Pilih Pelanggan' }}</span>
                    <svg class="w-3 h-3 opacity-60" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7"/></svg>
                </button>

                <!-- Mobile Filter Trigger Pill (sm:hidden) -->
                <button
                    type="button"
                    @click="mobileFilterOpen = true"
                    class="hidden px-3 py-1.5 rounded-xl border border-up-primary/30 bg-up-primary/10 hover:bg-up-primary/20 text-xs font-bold text-up-primary transition-all duration-150 ease-[cubic-bezier(0.23,1,0.32,1)] flex items-center gap-1.5 cursor-pointer min-h-[38px] active:scale-[0.97] shrink-0 whitespace-nowrap shadow-xs"
                    title="Buka Filter Produk"
                >
                    <svg class="w-4 h-4 text-up-primary" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 6V4m0 2a2 2 0 100 4m0-4a2 2 0 110 4m-6 8a2 2 0 100-4m0 4a2 2 0 110-4m0 4v2m0-6V4m6 6v10m6-2a2 2 0 100-4m0 4a2 2 0 110-4m0 4v2m0-6V4"/>
                    </svg>
                    <span>Filter</span>
                    @if(collect($visibleFilters)->contains(true))
                        <span class="w-2 h-2 rounded-full bg-up-primary animate-pulse"></span>
                    @endif
                </button>

                <!-- Sesi Kas Pill di Mobile (sm:hidden) -->
                @if($kasAktif)
                    <button
                        type="button"
                        wire:click="bukaMutasiKasModal('keluar')"
                        class="hidden px-2.5 py-1.5 rounded-xl bg-up-mint/15 text-up-mint border border-up-mint/30 font-bold text-xs flex items-center gap-1.5 shrink-0 whitespace-nowrap min-h-[38px] active:scale-95 cursor-pointer"
                        title="Kasir Aktif - Klik untuk Mutasi / Tutup Kas"
                    >
                        <span class="w-2 h-2 rounded-full bg-up-mint animate-pulse"></span>
                        <span>Kas Aktif</span>
                    </button>
                @else
                    <button
                        type="button"
                        wire:click="bukaKasModal"
                        class="hidden px-2.5 py-1.5 rounded-xl bg-up-red/15 text-up-red border border-up-red/30 font-bold text-xs flex items-center gap-1.5 shrink-0 whitespace-nowrap min-h-[38px] active:scale-95 cursor-pointer"
                        title="Buka Kasir"
                    >
                        <span class="w-2 h-2 rounded-full bg-up-red"></span>
                        <span>Buka Kas</span>
                    </button>
                @endif

                <div class="hidden sm:flex sm:items-center sm:gap-1.5">
                @canany(['pos.view', 'pos.view-own', 'pos.create'])
                <a
                    href="/app/pos/retur"
                    class="btn-erp-ghost text-xs font-medium text-slate-700 dark:text-slate-300 min-h-[36px] hover:text-rose-500 dark:hover:text-rose-400"
                    title="Buka Manajemen Retur Konsumen"
                >
                    <svg class="w-3.5 h-3.5 text-rose-500" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.75" d="M3 10h10a8 8 0 018 8v2M3 10l6 6m-6-6l6-6" />
                    </svg>
                    <span>Retur</span>
                </a>
                @endcanany

                <button
                    type="button"
                    wire:click="bukaRiwayatTransaksi"
                    class="btn-erp-ghost text-xs font-medium text-slate-700 dark:text-slate-300 min-h-[36px]"
                    title="Riwayat Transaksi Kasir Hari Ini"
                >
                    <svg class="w-3.5 h-3.5 text-slate-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.75" d="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2" />
                    </svg>
                    <span>Riwayat</span>
                </button>

                <button
                    type="button"
                    wire:click="bukaPesananOnlineModal"
                    class="btn-erp-ghost text-xs font-medium text-slate-700 dark:text-slate-300 min-h-[36px]"
                    title="Pesanan Online Pickup Cabang"
                >
                    <svg class="w-3.5 h-3.5 text-amber-500" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.75" d="M16 11V7a4 4 0 00-8 0v4M5 9h14l1 12H4L5 9z" />
                    </svg>
                    <span>Online</span>
                    @if($jumlahPesananOnline > 0)
                        <span class="min-w-[18px] h-4 px-1 rounded-full bg-amber-500 text-white text-[10px] font-mono font-semibold flex items-center justify-center tabular-nums">{{ $jumlahPesananOnline }}</span>
                    @endif
                </button>

                <button
                    type="button"
                    wire:click="bukaBayarServisModal"
                    class="btn-erp-ghost text-xs font-medium text-slate-700 dark:text-slate-300 min-h-[36px]"
                    title="Bayar Tiket Servis di Kasir"
                >
                    <svg class="w-3.5 h-3.5 text-blue-500" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.75" d="M10.325 4.317c.426-1.756 2.924-1.756 3.35 0a1.724 1.724 0 002.573 1.066c1.543-.94 3.31.826 2.37 2.37a1.724 1.724 0 001.065 2.572c1.756.426 1.756 2.924 0 3.35a1.724 1.724 0 00-1.066 2.573c.94 1.543-.826 3.31-2.37 2.37a1.724 1.724 0 00-2.572 1.065c-.426 1.756-2.924 1.756-3.35 0a1.724 1.724 0 00-2.573-1.066c-1.543.94-3.31-.826-2.37-2.37a1.724 1.724 0 00-1.065-2.572c-1.756-.426-1.756-2.924 0-3.35a1.724 1.724 0 001.066-2.573c-.94-1.543.826-3.31 2.37-2.37.996.608 2.296.07 2.572-1.065z" />
                    </svg>
                    <span>Bayar Servis</span>
                </button>

                <!-- Shortcut Mutasi Kas Laci (Sejajar dengan Retur & Riwayat) -->
                <button
                    type="button"
                    wire:click="bukaMutasiKasModal('keluar')"
                    class="btn-erp-ghost text-xs font-medium text-slate-700 dark:text-slate-300 min-h-[36px]"
                    title="Catat Mutasi Kas Masuk / Keluar Laci"
                >
                    <svg class="w-3.5 h-3.5 text-emerald-500" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.75" d="M12 8c-1.657 0-3 .895-3 2s1.343 2 3 2 3 .895 3 2-1.343 2-3 2m0-8c1.11 0 2.08.402 2.599 1M12 8V7m0 1v8m0 0v1m0-1c-1.11 0-2.08-.402-2.599-1M21 12a9 9 0 11-18 0 9 9 0 0118 0z" />
                    </svg>
                    <span>Mutasi Kas</span>
                </button>

                <!-- Shortcut Transaksi Ditahan (Park) -->
                <button
                    type="button"
                    wire:click="bukaDitahanPanel"
                    class="btn-erp-ghost text-xs font-medium text-slate-700 dark:text-slate-300 min-h-[36px]"
                    title="Lihat & Lanjutkan Transaksi yang Ditahan"
                >
                    <svg class="w-3.5 h-3.5 text-amber-500" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.75" d="M10 9v6m4-6v6m7-3a9 9 0 11-18 0 9 9 0 0118 0z" />
                    </svg>
                    <span>Ditahan</span>
                    @if($ditahanList->count() > 0)
                        <span class="min-w-[18px] h-4 px-1 rounded-full bg-amber-500 text-white text-[10px] font-mono font-semibold flex items-center justify-center tabular-nums">{{ $ditahanList->count() }}</span>
                    @endif
                </button>

                <!-- [Hybrid Sync Indicator & Quick Trigger] (T-14..T-16) -->
                <x-prism.sync-badge class="shrink-0" />
                </div>
            </div>

            <!-- Right: Data Konsumen Terpilih (atau Pelanggan Umum) + Helper Key -->
            <div class="flex items-center gap-2 sm:gap-3 flex-wrap ml-0 w-auto max-w-full sm:w-auto sm:ml-auto">
                <!-- Status & Info Konsumen Terpilih -->
                <div class="flex items-center gap-1.5 text-xs">
                    <div class="sm:hidden flex w-auto max-w-full items-center gap-1 flex-nowrap overflow-visible">
                        <x-prism.sync-badge :compact="true" class="shrink-0" />
                        <button type="button" wire:click="openDiskonModal" class="pos-top-pill inline-flex items-center justify-center rounded-md bg-up-primary/10 border border-up-primary/30 text-up-primary">
                            Diskon
                        </button>
                        <details class="relative shrink-0">
                            <summary class="pos-top-pill list-none cursor-pointer inline-flex items-center justify-center rounded-md bg-up-primary/10 border border-up-primary/30 text-up-primary">
                                Lainnya
                            </summary>
                            <div class="absolute left-0 top-full mt-2 w-56 max-w-[calc(100vw-1rem)] max-h-[calc(100dvh-13rem)] overflow-y-auto overscroll-contain p-2 rounded-xl bg-white dark:bg-[#0B1120] border border-ink-200/80 dark:border-white/10 shadow-2xl z-[60] flex flex-col gap-1.5">
                                @if(isset($gudangs) && $gudangs->count() > 1)
                                    <select wire:model.live="selectedGudangId" class="w-full px-2 py-1 rounded-lg glass-input text-xs font-semibold min-h-[32px]">
                                        @foreach($gudangs as $g)
                                            <option value="{{ $g->id }}" @selected($g->id == $selectedGudangId)>🏬 {{ $g->nama }}</option>
                                        @endforeach
                                    </select>
                                @endif
                                <button type="button" @click="mobileFilterOpen = true" class="w-full text-left px-2 py-1 rounded-lg border border-up-primary/30 bg-up-primary/10 text-xs font-bold text-up-primary min-h-[32px]">Filter</button>
                                @if($kasAktif)
                                    <button type="button" wire:click="bukaMutasiKasModal('keluar')" class="w-full text-left px-2 py-1 rounded-lg bg-up-mint/15 text-up-mint border border-up-mint/30 font-bold text-xs min-h-[32px]">Kas Aktif</button>
                                @else
                                    <button type="button" wire:click="bukaKasModal" class="w-full text-left px-2 py-1 rounded-lg bg-up-red/15 text-up-red border border-up-red/30 font-bold text-xs min-h-[32px]">Buka Kas</button>
                                @endif
                                <div class="border-t border-ink-200/60 dark:border-white/10 my-1"></div>
                                @canany(['pos.view', 'pos.view-own', 'pos.create'])
                                    <a href="/app/pos/retur" class="w-full text-left px-2 py-1 rounded-lg hover:bg-rose-500/10 text-xs font-semibold text-rose-500 min-h-[32px] flex items-center">Retur</a>
                                @endcanany
                                <button type="button" wire:click="bukaRiwayatTransaksi" class="w-full text-left px-2 py-1 rounded-lg hover:bg-ink-100 dark:hover:bg-white/5 text-xs font-semibold text-ink-700 dark:text-ink-200 min-h-[32px]">Riwayat</button>
                                <button type="button" wire:click="bukaPesananOnlineModal" class="w-full text-left px-2 py-1 rounded-lg hover:bg-ink-100 dark:hover:bg-white/5 text-xs font-semibold text-amber-500 min-h-[32px] flex items-center gap-1">Online @if($jumlahPesananOnline > 0)<span class="px-1 rounded-full bg-amber-500 text-white text-[10px]">{{ $jumlahPesananOnline }}</span>@endif</button>
                                <button type="button" wire:click="bukaBayarServisModal" class="w-full text-left px-2 py-1 rounded-lg hover:bg-ink-100 dark:hover:bg-white/5 text-xs font-semibold text-blue-500 min-h-[32px]">Bayar Servis</button>
                                <button type="button" wire:click="bukaMutasiKasModal('keluar')" class="w-full text-left px-2 py-1 rounded-lg hover:bg-ink-100 dark:hover:bg-white/5 text-xs font-semibold text-emerald-500 min-h-[32px]">Mutasi Kas</button>
                                <button type="button" wire:click="bukaDitahanPanel" class="w-full text-left px-2 py-1 rounded-lg hover:bg-ink-100 dark:hover:bg-white/5 text-xs font-semibold text-amber-500 min-h-[32px] flex items-center gap-1">Ditahan @if($ditahanList->count() > 0)<span class="px-1 rounded-full bg-amber-500 text-white text-[10px]">{{ $ditahanList->count() }}</span>@endif</button>
                            </div>
                        </details>
                        <button type="button" @click="mobileCrmOpen = true" class="pos-top-pill pos-top-pill--customer inline-flex min-w-0 items-center justify-end rounded-md bg-up-primary/10 border border-up-primary/30 text-up-primary">
                            <span class="min-w-0 truncate">{{ $customer ? $customer->nama : 'Pelanggan Umum' }}</span>
                        </button>
                    </div>
                    @if($customer)
                        <div class="hidden sm:flex px-2.5 sm:px-3 py-1.5 rounded-xl bg-up-primary/10 border border-up-primary/30 text-ink-900 dark:text-white font-semibold flex items-center gap-1.5 sm:gap-2 flex-wrap">
                            <button
                                type="button"
                                @click="mobileCrmOpen = true"
                                class="text-up-primary font-bold hover:underline cursor-pointer flex items-center gap-1"
                                title="Klik untuk ganti konsumen"
                            >
                                <span>👤 {{ $customer->nama }}</span>
                            </button>
                            <span class="px-2 py-0.5 rounded-md bg-up-primary text-white text-[10px] font-black uppercase">
                                {{ $customer->tierMembership?->nama ?? ($customer->tipe_konsumen === 'reseller' ? 'Reseller' : ($customer->tipe_konsumen === 'agen' ? 'Agen' : 'Member')) }}
                            </span>
                            <span class="px-2 py-0.5 rounded-md bg-up-amber/15 text-up-amber text-[10px] font-bold border border-up-amber/30 tabular-nums">
                                ⭐ {{ number_format($customer->poin_loyalty ?? 0) }} pts
                            </span>

                            <!-- Opsi Poin Member: Simpan Poin (Akumulasi) vs Tukar Diskon Langsung -->
                            @if(($customer->poin_loyalty ?? 0) > 0 || $poinDitukar > 0)
                                <button
                                    type="button"
                                    wire:click="toggleModePoinMember"
                                    class="px-2 py-0.5 rounded-md text-[10px] font-bold border transition cursor-pointer flex items-center gap-1 {{ $poinDitukar > 0 ? 'bg-up-mint/20 text-up-mint border-up-mint/30 shadow-sm' : 'bg-white/10 text-ink-700 dark:text-ink-200 border-ink-200 dark:border-white/15 hover:bg-white/15' }}"
                                    title="Klik untuk ubah: Simpan Poin (Akumulasi) vs Tukar Poin Jadi Diskon Langsung"
                                >
                                    @if($poinDitukar > 0)
                                        <span>🏷️ Poin: Diskon (-Rp {{ number_format($diskonPoin, 0, ',', '.') }})</span>
                                    @else
                                        <span>🎁 Poin: Disimpan</span>
                                    @endif
                                </button>
                            @endif

                            <!-- Opsi Reward Mitra: Diskon Langsung vs Komisi Akumulasi -->
                            @if($customer->is_reseller || in_array($customer->tipe_konsumen, ['reseller', 'agen'], true))
                                <button
                                    type="button"
                                    wire:click="toggleModeRewardMitra"
                                    class="px-2 py-0.5 rounded-md text-[10px] font-bold border transition cursor-pointer flex items-center gap-1 {{ $modeRewardMitra === 'komisi_akumulasi' ? 'bg-up-amber text-ink-950 border-up-amber' : 'bg-up-mint/20 text-up-mint border-up-mint/30' }}"
                                    title="Klik untuk ubah: Diskon Langsung vs Simpan Komisi Mitra"
                                >
                                    @if($modeRewardMitra === 'komisi_akumulasi')
                                        <span>💰 Mitra: Simpan Komisi {{ ($potensiKomisiTotal ?? 0) > 0 ? '(+Rp '.number_format($potensiKomisiTotal/1000).'rb)' : '' }}</span>
                                    @else
                                        <span>🏷️ Mitra: Diskon Langsung {{ ($diskonTierTotal ?? 0) > 0 ? '(-Rp '.number_format($diskonTierTotal/1000).'rb)' : '' }}</span>
                                    @endif
                                </button>
                            @endif

                            <!-- Menu Pengaturan Skema & Diskon Manual -->
                            <button
                                type="button"
                                wire:click="openDiskonModal"
                                class="px-2 py-0.5 rounded-md text-[10px] font-bold border transition cursor-pointer flex items-center gap-1 {{ ($diskonNominal > 0 || $diskonPersen > 0) ? 'bg-up-amber text-ink-950 border-up-amber shadow-sm' : 'bg-black/5 dark:bg-white/5 text-ink-600 dark:text-ink-300 border-ink-200/80 dark:border-white/10 hover:bg-black/10' }}"
                                title="Buka Pengaturan Skema Poin, Komisi Mitra, dan Diskon Manual Khusus"
                            >
                                <span>⚙️ Skema / Diskon</span>
                                @if($diskonPersen > 0)
                                    <span class="bg-black/20 px-1 py-0.2 rounded font-black text-[9px]">{{ $diskonPersen }}%</span>
                                @elseif($diskonNominal > 0)
                                    <span class="bg-black/20 px-1 py-0.2 rounded font-black text-[9px]">-Rp {{ number_format($diskonNominal / 1000) }}rb</span>
                                @endif
                            </button>
                            @if($customer->telepon)
                                <span class="text-[11px] text-ink-400 font-mono hidden md:inline">({{ $customer->telepon }})</span>
                            @endif
                            <button
                                type="button"
                                wire:click="setPelanggan(null)"
                                class="ml-1 p-0.5 text-ink-400 hover:text-up-red rounded cursor-pointer"
                                title="Lepas / Ganti ke Pelanggan Umum"
                            >
                                ✕
                            </button>
                        </div>
                    @else
                        <div class="hidden sm:flex px-2.5 py-1.5 rounded-xl bg-black/5 dark:bg-white/5 border border-ink-200/80 dark:border-white/10 text-ink-600 dark:text-ink-300 text-xs font-medium flex items-center gap-1.5">
                            <button
                                type="button"
                                @click="mobileCrmOpen = true"
                                class="hover:text-up-primary font-bold flex items-center gap-1 cursor-pointer transition"
                                title="Pilih Konsumen CRM"
                            >
                                <span>👤 Pelanggan Umum</span>
                                <svg class="w-3 h-3 opacity-60" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7"/></svg>
                            </button>
                            <button
                                type="button"
                                wire:click="openDiskonModal"
                                class="ml-1 px-1.5 py-0.5 rounded bg-up-amber/15 text-up-amber hover:bg-up-amber/25 text-[10px] font-bold border border-up-amber/30 cursor-pointer"
                                title="Beri Diskon Langsung pada transaksi"
                            >
                                Diskon
                            </button>
                        </div>
                    @endif
                </div>

                <!-- Keyboard Shortcuts Helper Badge -->
                <div class="hidden xl:flex items-center gap-1 text-[10px] text-ink-400 font-mono">
                    <span class="px-1.5 py-0.5 rounded bg-black/5 dark:bg-white/5 border border-black/5 dark:border-white/10 font-bold">F2 Scan</span>
                    <span class="px-1.5 py-0.5 rounded bg-black/5 dark:bg-white/5 border border-black/5 dark:border-white/10 font-bold">F4 Bayar</span>
                    <span class="px-1.5 py-0.5 rounded bg-black/5 dark:bg-white/5 border border-black/5 dark:border-white/10 font-bold">F6 Tahan</span>
                </div>
            </div>
        </div>

        <!-- Custom Filter Drawer (Desktop Toggleable) — instant Alpine state, no Livewire roundtrip -->
        <div x-show="desktopFilterDrawerOpen" x-cloak
             x-transition:enter="transition ease-out duration-150"
             x-transition:enter-start="opacity-0 -translate-y-1"
             x-transition:enter-end="opacity-100 translate-y-0"
             x-transition:leave="transition ease-in duration-100"
             x-transition:leave-start="opacity-100"
             x-transition:leave-end="opacity-0 -translate-y-1"
             class="hidden sm:flex p-3 rounded-2xl bg-ink-50 dark:bg-white/[0.03] border border-ink-200/80 dark:border-white/10 flex-wrap items-center justify-between gap-3 text-xs">
                <div class="flex items-center gap-3 flex-wrap">
                    <span class="font-bold text-ink-700 dark:text-ink-300">Tampilkan Filter:</span>
                    <label class="inline-flex items-center gap-1.5 cursor-pointer">
                        <input type="checkbox" wire:key="pos-chk-kategori-{{ $visibleFilters['kategori'] ? '1' : '0' }}" wire:click="toggleFilter('kategori')" @checked($visibleFilters['kategori']) class="rounded border-ink-300 text-up-primary">
                        <span>Kategori</span>
                    </label>
                    <label class="inline-flex items-center gap-1.5 cursor-pointer">
                        <input type="checkbox" wire:key="pos-chk-brand-{{ $visibleFilters['brand'] ? '1' : '0' }}" wire:click="toggleFilter('brand')" @checked($visibleFilters['brand']) class="rounded border-ink-300 text-up-primary">
                        <span>Merek Part</span>
                    </label>
                    <label class="inline-flex items-center gap-1.5 cursor-pointer">
                        <input type="checkbox" wire:key="pos-chk-kualitas-{{ $visibleFilters['kualitas'] ? '1' : '0' }}" wire:click="toggleFilter('kualitas')" @checked($visibleFilters['kualitas']) class="rounded border-ink-300 text-up-primary">
                        <span>Kualitas</span>
                    </label>
                    <label class="inline-flex items-center gap-1.5 cursor-pointer">
                        <input type="checkbox" wire:key="pos-chk-brand_kompatibel-{{ $visibleFilters['brand_kompatibel'] ? '1' : '0' }}" wire:click="toggleFilter('brand_kompatibel')" @checked($visibleFilters['brand_kompatibel']) class="rounded border-ink-300 text-up-primary">
                        <span>Merk HP</span>
                    </label>
                    <label class="inline-flex items-center gap-1.5 cursor-pointer">
                        <input type="checkbox" wire:key="pos-chk-model_kompatibel-{{ ($visibleFilters['model_kompatibel'] || $visibleFilters['tipe_hp']) ? '1' : '0' }}" wire:click="toggleFilter('model_kompatibel')" @checked($visibleFilters['model_kompatibel'] || $visibleFilters['tipe_hp']) class="rounded border-ink-300 text-up-primary">
                        <span>Tipe / Model HP</span>
                    </label>
                    <label class="inline-flex items-center gap-1.5 cursor-pointer">
                        <input type="checkbox" wire:key="pos-chk-kondisi-{{ $visibleFilters['kondisi'] ? '1' : '0' }}" wire:click="toggleFilter('kondisi')" @checked($visibleFilters['kondisi']) class="rounded border-ink-300 text-up-primary">
                        <span>Kondisi</span>
                    </label>
                    <label class="inline-flex items-center gap-1.5 cursor-pointer">
                        <input type="checkbox" wire:key="pos-chk-satuan-{{ $visibleFilters['satuan'] ? '1' : '0' }}" wire:click="toggleFilter('satuan')" @checked($visibleFilters['satuan']) class="rounded border-ink-300 text-up-primary">
                        <span>Satuan</span>
                    </label>
                    <label class="inline-flex items-center gap-1.5 cursor-pointer">
                        <input type="checkbox" wire:key="pos-chk-abc_class-{{ $visibleFilters['abc_class'] ? '1' : '0' }}" wire:click="toggleFilter('abc_class')" @checked($visibleFilters['abc_class']) class="rounded border-ink-300 text-up-primary">
                        <span>Kelas ABC</span>
                    </label>
                    <label class="inline-flex items-center gap-1.5 cursor-pointer">
                        <input type="checkbox" wire:key="pos-chk-stok-{{ $visibleFilters['stok'] ? '1' : '0' }}" wire:click="toggleFilter('stok')" @checked($visibleFilters['stok']) class="rounded border-ink-300 text-up-primary">
                        <span>Status Stok</span>
                    </label>
                </div>
                <button type="button" wire:click="resetCustomFilters" class="text-xs text-up-red font-semibold hover:underline cursor-pointer">
                    Reset Filter
                </button>
            </div>

        <!-- Active Dinamis Filter Bar (Desktop & Mobile) -->
        @if(collect($visibleFilters)->contains(true))
            <!-- Desktop Filter Bar -->
            <div class="hidden sm:flex items-center gap-2 flex-wrap pt-1 text-xs">
                @if($visibleFilters['kategori'])
                    <div class="min-w-[160px] sm:w-44">
                        <x-prism.searchable-select
                            model="filterKategoriId"
                            :options="$posKategoriFilterOptions"
                            placeholder="Semua Kategori"
                            searchPlaceholder="Cari kategori..."
                            :sortable="true"
                            sort-mode="urutan"
                            sort-property=""
                        />
                    </div>
                @endif
                @if($visibleFilters['brand'])
                    <div class="min-w-[150px] sm:w-40">
                        <x-prism.searchable-select
                            model="filterBrandId"
                            :options="$posBrandFilterOptions"
                            placeholder="Semua Merek Part"
                            searchPlaceholder="Cari merek..."
                        />
                    </div>
                @endif
                @if($visibleFilters['kualitas'])
                    <div class="min-w-[150px] sm:w-40">
                        <x-prism.searchable-select
                            model="filterKualitasId"
                            :options="collect($kualitasList)->map(fn($k) => ['value' => $k->id, 'label' => $k->nama . ($k->brand_id ? ' (' . $k->brand?->nama . ')' : '')])"
                            placeholder="Semua Kualitas"
                            searchPlaceholder="Cari kualitas..."
                        />
                    </div>
                @endif
                @if($visibleFilters['brand_kompatibel'])
                    <div class="min-w-[150px] sm:w-40">
                        <x-prism.searchable-select
                            model="filterBrandKompatibel"
                            :options="$brandKompatibelList"
                            placeholder="Semua Merk HP"
                            searchPlaceholder="Cari merk HP..."
                        />
                    </div>
                @endif
                @if($visibleFilters['model_kompatibel'] || $visibleFilters['tipe_hp'])
                    <div class="min-w-[170px] sm:w-52">
                        <x-prism.searchable-select
                            model="filterModelKompatibel"
                            :options="$posTipeHpFilterOptions"
                            :placeholder="$filterBrandKompatibel ? 'Semua Tipe '.$filterBrandKompatibel : 'Semua Tipe / Model HP'"
                            searchPlaceholder="Cari model HP..."
                        />
                    </div>
                @endif
                @if($visibleFilters['kondisi'])
                    <div class="min-w-[140px] sm:w-40">
                        <x-prism.searchable-select
                            model="filterKondisi"
                            :options="collect($kondisiList)->map(fn($kd) => ['value' => is_array($kd) ? $kd['kode'] : $kd, 'label' => is_array($kd) ? $kd['nama'] : ucfirst($kd)])"
                            placeholder="Semua Kondisi"
                            searchPlaceholder="Cari kondisi..."
                        />
                    </div>
                @endif
                @if($visibleFilters['satuan'])
                    <div class="min-w-[140px] sm:w-40">
                        <x-prism.searchable-select
                            model="filterSatuan"
                            :options="collect($satuanList)->map(fn($su) => ['value' => is_object($su) ? $su->kode : $su, 'label' => is_object($su) ? ($su->nama . ' (' . $su->kode . ')') : strtoupper($su)])"
                            placeholder="Semua Satuan"
                            searchPlaceholder="Cari satuan..."
                        />
                    </div>
                @endif
                @if($visibleFilters['abc_class'])
                    <div class="min-w-[160px] sm:w-44">
                        <x-prism.searchable-select
                            model="filterAbcClass"
                            :options="[['value' => 'A', 'label' => 'Kelas A (Fast Moving)'], ['value' => 'B', 'label' => 'Kelas B (Medium Moving)'], ['value' => 'C', 'label' => 'Kelas C (Slow Moving)']]"
                            placeholder="Semua Kelas ABC"
                            searchPlaceholder="Cari kelas..."
                        />
                    </div>
                @endif
                @if($visibleFilters['stok'])
                    <div class="min-w-[160px] sm:w-44">
                        <x-prism.searchable-select
                            model="filterStokStatus"
                            :options="[['value' => 'semua', 'label' => 'Semua Stok'], ['value' => 'ready', 'label' => 'Ready Stok (> 0)'], ['value' => 'menipis', 'label' => 'Stok Menipis (≤ Min)'], ['value' => 'habis', 'label' => 'Stok Habis (0)']]"
                            placeholder="Semua Stok"
                            searchPlaceholder="Cari stok..."
                        />
                    </div>
                @endif
            </div>

            <!-- Mobile Active Filter Summary Chips (sm:hidden) -->
            @if($filterKategoriId || $filterBrandId || $filterBrandKompatibel || $filterModelKompatibel || $filterStokStatus !== 'semua')
            <div class="sm:hidden flex items-center gap-1.5 overflow-x-auto no-scrollbar py-1 text-[11px]">
                <span class="text-[10px] uppercase font-bold text-ink-400 shrink-0">Filter:</span>
                @if($filterKategoriId)
                    <span class="inline-flex items-center gap-1 px-2 py-0.5 rounded-full bg-up-primary/10 text-up-primary border border-up-primary/20 font-medium shrink-0">
                        Kat: {{ $kategoriList->flatMap(fn($k) => collect([$k])->merge($k->children))->firstWhere('id', $filterKategoriId)?->nama ?? 'Dipilih' }}
                        <button type="button" wire:click="$set('filterKategoriId', null)" class="text-up-primary hover:text-up-red font-bold">✕</button>
                    </span>
                @endif
                @if($filterBrandId)
                    <span class="inline-flex items-center gap-1 px-2 py-0.5 rounded-full bg-up-primary/10 text-up-primary border border-up-primary/20 font-medium shrink-0">
                        Brand: {{ $brandList->firstWhere('id', $filterBrandId)?->nama ?? 'Dipilih' }}
                        <button type="button" wire:click="$set('filterBrandId', null)" class="text-up-primary hover:text-up-red font-bold">✕</button>
                    </span>
                @endif
                @if($filterBrandKompatibel)
                    <span class="inline-flex items-center gap-1 px-2 py-0.5 rounded-full bg-up-primary/10 text-up-primary border border-up-primary/20 font-medium shrink-0">
                        HP: {{ $filterBrandKompatibel }}
                        <button type="button" wire:click="$set('filterBrandKompatibel', null)" class="text-up-primary hover:text-up-red font-bold">✕</button>
                    </span>
                @endif
                @if($filterModelKompatibel)
                    <span class="inline-flex items-center gap-1 px-2 py-0.5 rounded-full bg-up-primary/10 text-up-primary border border-up-primary/20 font-medium shrink-0">
                        Model: {{ \App\Modules\Wms\Models\TipeHp::resolveLabelForModel($filterModelKompatibel, $filterBrandKompatibel ?? null) }}
                        <button type="button" wire:click="$set('filterModelKompatibel', null)" class="text-up-primary hover:text-up-red font-bold">✕</button>
                    </span>
                @endif
                @if($filterStokStatus !== 'semua')
                    <span class="inline-flex items-center gap-1 px-2 py-0.5 rounded-full bg-emerald-500/10 text-emerald-500 border border-emerald-500/20 font-bold uppercase text-[10px] shrink-0">
                        Stok: {{ $filterStokStatus }}
                        <button type="button" wire:click="$set('filterStokStatus', 'semua')" class="text-emerald-500 hover:text-up-red font-bold">✕</button>
                    </span>
                @endif
                <button type="button" wire:click="resetFilterValues" class="text-[10px] font-bold text-up-red hover:underline shrink-0">Reset</button>
            </div>
            @endif
        @endif
    </div>

    <!-- MAIN STAGE: TABEL TRANSAKSI KASIR (LELUASA, MODERN & BERSIH) -->
    <div class="flex-1 min-h-0 bg-white dark:bg-[#0F172A]/70 sm:backdrop-blur-md border border-ink-200/80 dark:border-white/5 rounded-2xl p-2 sm:p-3 flex flex-col shadow-sm">
        <!-- Mobile Cart Header: Counter & View Toggle (sm:hidden) -->
        <div class="sm:hidden flex items-center justify-between pb-2 mb-1.5 border-b border-ink-200/70 dark:border-white/10 flex-shrink-0">
            <div class="flex items-center gap-2">
                <span class="text-xs font-bold text-ink-900 dark:text-white">Keranjang Belanja</span>
                <span class="px-2 py-0.5 rounded-full bg-up-primary/10 text-up-primary font-bold text-[10px] tabular-nums border border-up-primary/20">
                    {{ count($cart) }} item
                </span>
            </div>

            <!-- Toggle View Mode: Card vs List -->
            <div class="flex items-center bg-ink-100 dark:bg-white/5 rounded-xl p-0.5 border border-ink-200/80 dark:border-white/10">
                <button
                    type="button"
                    @click="setCartViewMode('card')"
                    :class="cartViewMode === 'card' ? 'bg-white dark:bg-ink-800 text-up-primary shadow-sm font-bold' : 'text-ink-500 hover:text-ink-900 dark:hover:text-white'"
                    class="pos-view-btn inline-flex h-6 items-center justify-center gap-1 rounded-md px-1.5 text-[10px] font-semibold leading-none transition cursor-pointer"
                    title="Tampilan Kartu"
                >
                    <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 6a2 2 0 012-2h2a2 2 0 012 2v2a2 2 0 01-2 2H6a2 2 0 01-2-2V6zM14 6a2 2 0 012-2h2a2 2 0 012 2v2a2 2 0 01-2 2h-2a2 2 0 01-2-2V6zM4 16a2 2 0 012-2h2a2 2 0 012 2v2a2 2 0 01-2 2H6a2 2 0 01-2-2v-2zM14 16a2 2 0 012-2h2a2 2 0 012 2v2a2 2 0 01-2 2h-2a2 2 0 01-2-2v-2z" />
                    </svg>
                    <span>Card</span>
                </button>
                <button
                    type="button"
                    @click="setCartViewMode('list')"
                    :class="cartViewMode === 'list' ? 'bg-white dark:bg-ink-800 text-up-primary shadow-sm font-bold' : 'text-ink-500 hover:text-ink-900 dark:hover:text-white'"
                    class="pos-view-btn inline-flex h-6 items-center justify-center gap-1 rounded-md px-1.5 text-[10px] font-semibold leading-none transition cursor-pointer"
                    title="Tampilan Daftar Padat"
                >
                    <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 6h16M4 10h16M4 14h16M4 18h16" />
                    </svg>
                    <span>List</span>
                </button>
            </div>
        </div>

        <!-- 1. Mobile Cart: Card View Mode -->
        <div x-show="cartViewMode === 'card'" class="sm:hidden flex-1 min-h-[160px] overflow-y-auto space-y-1 sm:space-y-2.5 pr-0.5 pb-48 sm:pb-0">
            @forelse($cart as $key => $item)
                <div
                    wire:key="cart-mobile-card-{{ $key }}"
                    x-data="{
                        flexOpen: false,
                        flexHarga: '{{ number_format($item['harga'] ?? 0, 0, '', '') }}',
                        saveFlexHarga(k) {
                            const raw = this.flexHarga.replace(/\./g, '').replace(/,/g, '.');
                            const val = Number(raw);
                            if (isNaN(val)) {
                                $dispatch('alert', { type: 'error', message: 'Harga tidak valid' });
                                return;
                            }
                            @if(canSeeField('harga_beli'))
                            if (val < {{ $item['harga_beli'] ?? $item['harga'] ?? 0 }}) {
                                $dispatch('alert', { type: 'error', message: 'Harga tidak boleh di bawah modal' });
                                return;
                            }
                            @endif
                            @this.setHargaFleksibel(k, val);
                            this.flexOpen = false;
                        }
                    }"
                    class="p-1 sm:p-3 rounded-xl bg-ink-50/70 dark:bg-white/[0.02] border border-ink-200/70 dark:border-white/5 flex flex-col gap-1 sm:gap-2 shadow-xs"
                >
                    <!-- Header Kartu: SKU, Nama, Varian & Tombol Hapus -->
                    <div class="flex items-start justify-between gap-1 sm:gap-2">
                        <div class="min-w-0 flex-1">
                            <div class="flex items-center gap-0.5 sm:gap-1.5 flex-wrap mb-0 sm:mb-1">
                                <span class="font-mono text-[9px] font-bold text-ink-600 dark:text-ink-400 bg-ink-100 dark:bg-white/5 px-1.5 py-0.5 rounded border border-ink-200/60 dark:border-white/5">
                                    {{ !empty($item['sku']) ? $item['sku'] : (!empty($item['kode']) ? $item['kode'] : '-') }}
                                </span>
                                @if(($item['varian'] ?? 'Standar') !== 'Standar')
                                    <span class="px-1.5 py-0.5 rounded bg-ink-200/70 dark:bg-white/10 text-ink-700 dark:text-ink-300 text-[9px] font-medium">
                                        {{ $item['varian'] }}
                                    </span>
                                @endif
                                @if(isset($item['flex']) && $item['flex'])
                                    <span class="px-1.5 py-0.5 rounded-full bg-up-amber/15 text-up-amber text-[9px] font-bold border border-up-amber/30">
                                        Fleksibel
                                    </span>
                                @endif
                                @if(($item['stok_max'] ?? 1) <= 0)
                                    <span class="px-1.5 py-0.5 rounded-full bg-up-red/15 text-up-red text-[9px] font-bold border border-up-red/30">
                                        Stok habis
                                    </span>
                                @endif
                            </div>
                            <h5 class="text-xs sm:text-sm font-bold text-ink-900 dark:text-white leading-snug break-words">
                                {{ $item['nama'] }}
                            </h5>
                        </div>

                        <!-- Tombol Hapus Touch Friendly (min 40px) -->
                        <button
                            type="button"
                            wire:click="removeFromCart('{{ $key }}')"
                            class="w-10 h-10 rounded-xl text-ink-400 hover:text-up-red hover:bg-up-red/10 flex items-center justify-center transition-colors cursor-pointer active:scale-90 shrink-0 -mr-1 -mt-1"
                            title="Hapus item"
                            aria-label="Hapus item dari keranjang"
                        >
                            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16" />
                            </svg>
                        </button>
                    </div>

                    <!-- Row Bawah: Harga + Satuan (Kiri) & Stepper Qty + Subtotal (Kanan) -->
                    <div class="grid grid-cols-[1fr_auto_1fr] items-center justify-between gap-1 pt-1 border-t border-ink-200/60 dark:border-white/5 sm:flex sm:items-center sm:justify-between sm:gap-2 sm:pt-1.5">
                        <!-- Harga per satuan + Satuan Selector -->
                        <div class="relative min-w-0">
                            @if(isset($item['flex']) && $item['flex'])
                                <div class="flex items-center gap-1.5 flex-wrap">
                                    <span class="tabular-nums font-bold text-xs text-up-amber font-mono">
                                        Rp {{ number_format($item['harga'], 0, ',', '.') }}
                                    </span>
                                    @if($canHargaFleksibel)
                                        <button
                                            type="button"
                                            @click="flexOpen = true"
                                            class="px-1.5 py-0.5 rounded text-[9px] font-bold text-up-amber bg-up-amber/10 border border-up-amber/30 hover:bg-up-amber/20 cursor-pointer"
                                        >
                                            Edit
                                        </button>
                                    @endif
                                </div>

                                <!-- Popover Atur Harga Mobile -->
                                <div
                                    x-show="flexOpen"
                                    x-transition:enter="transition ease-out duration-150"
                                    x-transition:enter-start="opacity-0 scale-95"
                                    x-transition:enter-end="opacity-100 scale-100"
                                    x-transition:leave="transition ease-in duration-100"
                                    x-transition:leave-start="opacity-100 scale-100"
                                    x-transition:leave-end="opacity-0 scale-95"
                                    @click.outside="flexOpen = false"
                                    @keydown.escape="flexOpen = false"
                                    class="absolute left-0 bottom-full mb-1 z-30 min-w-[210px] p-3 rounded-2xl glass-panel border border-ink-200/90 dark:border-white/10 shadow-2xl bg-white dark:bg-[#0B1120]"
                                    x-cloak
                                >
                                    <label class="block text-[10px] font-bold text-ink-700 dark:text-ink-300 uppercase tracking-wider mb-1">Ubah Harga (Rp)</label>
                                    <input
                                        type="text"
                                        inputmode="numeric"
                                        x-format-number
                                        x-model="flexHarga"
                                        @keydown.enter.prevent="saveFlexHarga('{{ $key }}')"
                                        class="w-full px-2.5 py-1.5 rounded-xl glass-input text-xs font-bold tabular-nums text-ink-900 dark:text-white mb-1.5"
                                    />
                                    @cansee('harga_beli')
                                        <p class="text-[9px] text-up-amber font-medium mb-2">Batas Modal: Rp {{ number_format($item['harga_beli'] ?? $item['harga'], 0, ',', '.') }}</p>
                                    @endcansee
                                    <div class="flex gap-1.5">
                                        <button
                                            type="button"
                                            @click="saveFlexHarga('{{ $key }}')"
                                            class="flex-1 py-1.5 rounded-lg bg-up-amber hover:opacity-95 text-ink-950 font-bold text-[11px] cursor-pointer"
                                        >
                                            Simpan
                                        </button>
                                        <button
                                            type="button"
                                            @click="flexOpen = false"
                                            class="px-2.5 py-1.5 rounded-lg bg-ink-200/80 dark:bg-white/10 text-ink-700 dark:text-ink-300 text-[11px] cursor-pointer"
                                        >
                                            Batal
                                        </button>
                                    </div>
                                </div>
                            @else
                                <div class="flex flex-col">
                                    @if(($item['diskon'] ?? 0) > 0)
                                        <div class="flex items-center gap-1">
                                            <span class="text-[9px] text-ink-400 line-through tabular-nums font-mono">
                                                Rp {{ number_format($item['harga_dasar'], 0, ',', '.') }}
                                            </span>
                                            @if(!empty($item['tier_nama']))
                                                <span class="px-1 py-0.1 rounded text-[8px] font-bold bg-up-primary/10 text-up-primary">
                                                    {{ $item['tier_nama'] }}
                                                </span>
                                            @endif
                                        </div>
                                    @endif
                                    <div class="flex items-center gap-1 flex-wrap">
                                        <span class="tabular-nums font-bold text-xs text-ink-800 dark:text-ink-200 font-mono">
                                            Rp {{ number_format($item['harga'], 0, ',', '.') }}
                                        </span>
                                        <span class="text-[10px] text-ink-400">/</span>
                                        @if(count($item['daftar_satuan'] ?? []) > 1)
                                            <div class="relative inline-flex">
                                                <select
                                                    wire:change="ubahSatuanItem('{{ $key }}', $event.target.value)"
                                                    class="text-[10px] font-bold uppercase py-0.5 pl-1.5 pr-4 rounded bg-up-primary/10 border border-up-primary/30 text-up-primary cursor-pointer appearance-none"
                                                    title="Ganti Satuan"
                                                >
                                                    @foreach($item['daftar_satuan'] as $ds)
                                                        <option value="{{ $ds['satuan_kode'] }}" {{ ($item['satuan'] ?? 'pcs') === $ds['satuan_kode'] ? 'selected' : '' }} class="bg-white dark:bg-[#0B1120] text-ink-900 dark:text-white">
                                                            {{ strtoupper($ds['satuan_kode']) }}
                                                        </option>
                                                    @endforeach
                                                </select>
                                                <div class="pointer-events-none absolute inset-y-0 right-0 flex items-center px-1 text-up-primary">
                                                    <svg class="w-2.5 h-2.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7"/></svg>
                                                </div>
                                            </div>
                                        @else
                                            <span class="text-[10px] font-bold uppercase px-1 py-0.2 rounded bg-ink-100 dark:bg-white/5 text-ink-500">
                                                {{ strtoupper($item['satuan'] ?? 'pcs') }}
                                            </span>
                                        @endif
                                    </div>
                                </div>
                            @endif
                        </div>

                        <!-- Stepper & Subtotal -->
                        <div class="contents sm:flex sm:items-center sm:gap-2 sm:shrink-0">
                            <div x-data="{ qtyFlash: '', flash(d) { this.qtyFlash = d; if (navigator.vibrate) navigator.vibrate(8); clearTimeout(this._qtyFlashTimer); this._qtyFlashTimer = setTimeout(() => this.qtyFlash = '', 260); } }" class="pos-qty-mini inline-flex items-center gap-0.5 sm:gap-0 sm:bg-ink-100 sm:dark:bg-white/5 sm:rounded-xl sm:p-1 sm:border sm:border-ink-200/80 sm:dark:border-white/10">
                                <button
                                    type="button"
                                    wire:click="updateQty('{{ $key }}', -1)"
                                    @click="flash('minus')"
                                    :class="qtyFlash === 'minus' ? 'qty-flash-minus' : ''"
                                    class="pos-qty-mini-btn w-auto h-auto p-0 bg-transparent sm:w-7 sm:h-7 sm:rounded sm:hover:bg-white sm:dark:hover:bg-white/10 text-ink-800 dark:text-white flex items-center justify-center text-xs leading-none font-bold transition-all cursor-pointer active:scale-90"
                                    aria-label="Kurangi"
                                >-</button>
                                <input
                                    type="number"
                                    min="1"
                                    max="{{ $item['stok_max'] ?? 9999 }}"
                                    value="{{ $item['qty'] }}"
                                    wire:change="setQty('{{ $key }}', $event.target.value)"
                                    :class="qtyFlash ? 'qty-flash-value' : ''"
                                    class="pos-qty-mini-input w-3 sm:w-7 text-center text-xs leading-none font-bold tabular-nums text-ink-900 dark:text-white bg-transparent border-0 p-0 focus:ring-1 focus:ring-up-primary rounded font-mono"
                                    aria-label="Jumlah item"
                                >
                                <button
                                    type="button"
                                    wire:click="updateQty('{{ $key }}', 1)"
                                    @click="flash('plus')"
                                    :class="qtyFlash === 'plus' ? 'qty-flash-plus' : ''"
                                    class="pos-qty-mini-btn w-auto h-auto p-0 bg-transparent sm:w-7 sm:h-7 sm:rounded sm:hover:bg-white sm:dark:hover:bg-white/10 text-ink-800 dark:text-white flex items-center justify-center text-xs leading-none font-bold transition-all cursor-pointer active:scale-90"
                                    aria-label="Tambah"
                                >+</button>
                            </div>

                            <span class="justify-self-end sm:justify-self-auto text-xs sm:text-sm font-black text-up-mint tabular-nums font-mono min-w-[70px] text-right">
                                Rp {{ number_format($item['subtotal'] ?? 0, 0, ',', '.') }}
                            </span>
                        </div>
                    </div>

                    <!-- SN Control Partial -->
                    @include('modules.pos.livewire.partials.sn-control', ['itemKey' => $key, 'item' => $item])
                </div>
            @empty
                <div class="py-6 sm:py-10">
                    <x-ui.empty-state
                        title="Keranjang Masih Kosong"
                        description="Scan barcode atau ketik nama barang di kolom pencarian di atas."
                    />
                </div>
            @endforelse
        </div>

        <!-- 2. Mobile Cart: List View Mode (Kompak & Padat untuk Banyak Item) -->
        <div x-show="cartViewMode === 'list'" class="sm:hidden flex-1 min-h-[160px] overflow-y-auto divide-y divide-ink-200/60 dark:divide-white/5 pr-0.5 pb-48 sm:pb-0">
            @forelse($cart as $key => $item)
                <div
                    wire:key="cart-mobile-list-{{ $key }}"
                    x-data="{
                        flexOpen: false,
                        flexHarga: '{{ number_format($item['harga'] ?? 0, 0, '', '') }}',
                        saveFlexHarga(k) {
                            const raw = this.flexHarga.replace(/\./g, '').replace(/,/g, '.');
                            const val = Number(raw);
                            if (isNaN(val)) {
                                $dispatch('alert', { type: 'error', message: 'Harga tidak valid' });
                                return;
                            }
                            @if(canSeeField('harga_beli'))
                            if (val < {{ $item['harga_beli'] ?? $item['harga'] ?? 0 }}) {
                                $dispatch('alert', { type: 'error', message: 'Harga tidak boleh di bawah modal' });
                                return;
                            }
                            @endif
                            @this.setHargaFleksibel(k, val);
                            this.flexOpen = false;
                        }
                    }"
                    class="py-1 sm:py-2.5 px-1 sm:px-1.5 flex flex-col gap-0.5 sm:gap-1.5 transition-colors hover:bg-ink-50/50 dark:hover:bg-white/[0.02]"
                >
                    <!-- Top Row: SKU, Nama (truncate), Satuan & Tombol Hapus -->
                    <div class="flex items-center justify-between gap-1 sm:gap-2">
                        <div class="min-w-0 flex items-center gap-0.5 sm:gap-1.5 flex-1">
                            <span class="font-mono text-[9px] font-bold text-ink-500 dark:text-ink-400 bg-ink-100 dark:bg-white/5 px-1.5 py-0.5 rounded flex-shrink-0">
                                {{ !empty($item['sku']) ? $item['sku'] : (!empty($item['kode']) ? $item['kode'] : '-') }}
                            </span>
                            <h5 class="text-xs font-semibold text-ink-900 dark:text-white truncate" title="{{ $item['nama'] }}">
                                {{ $item['nama'] }}
                            </h5>
                            @php
                                $breakdownList = $this->breakdownItem($item);
                            @endphp
                            @if($breakdownList !== '')
                                <span class="px-1 py-0.5 rounded bg-up-mint/10 text-up-mint text-[9px] font-bold flex-shrink-0">{{ $breakdownList }}</span>
                            @endif
                        </div>

                        <!-- Dropdown / Badge Satuan Ringkas -->
                        <div class="flex items-center gap-1 flex-shrink-0">
                            @if(count($item['daftar_satuan'] ?? []) > 1)
                                <select
                                    wire:change="ubahSatuanItem('{{ $key }}', $event.target.value)"
                                    class="text-[10px] font-bold uppercase py-1 px-1.5 rounded-lg bg-up-primary/10 border border-up-primary/25 text-up-primary dark:text-up-primary cursor-pointer focus:outline-none min-h-[34px]"
                                    title="Ganti Satuan"
                                >
                                    @foreach($item['daftar_satuan'] as $ds)
                                        <option value="{{ $ds['satuan_kode'] }}" {{ ($item['satuan'] ?? 'pcs') === $ds['satuan_kode'] ? 'selected' : '' }} class="bg-white dark:bg-[#0B1120] text-ink-900 dark:text-white">
                                            {{ strtoupper($ds['satuan_kode']) }}
                                        </option>
                                    @endforeach
                                </select>
                            @else
                                <span class="px-1.5 py-0.5 rounded bg-ink-100 dark:bg-white/5 text-ink-600 dark:text-ink-300 text-[10px] font-bold uppercase">
                                    {{ strtoupper($item['satuan'] ?? 'pcs') }}
                                </span>
                            @endif

                            <!-- Tombol Hapus Touch Friendly (min 38-44px) -->
                            <button
                                type="button"
                                wire:click="removeFromCart('{{ $key }}')"
                                class="w-10 h-10 rounded-lg text-ink-400 hover:text-up-red hover:bg-up-red/10 flex items-center justify-center transition-colors cursor-pointer active:scale-90"
                                title="Hapus item"
                                aria-label="Hapus item"
                            >
                                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16" />
                                </svg>
                            </button>
                        </div>
                    </div>

                    <!-- Bottom Row: Harga Satuan, Stepper (+ -), Subtotal -->
                    <div class="grid grid-cols-[1fr_auto_1fr] items-center justify-between gap-1 pt-0.5 sm:flex sm:items-center sm:justify-between sm:gap-2 sm:pt-0">
                        <!-- Harga Satuan / Flex -->
                        <div class="relative min-w-0">
                            @if(isset($item['flex']) && $item['flex'])
                                <div class="flex items-center gap-1">
                                    <span class="tabular-nums font-bold text-[11px] text-up-amber">
                                        Rp {{ number_format($item['harga'], 0, ',', '.') }}
                                    </span>
                                    @if($canHargaFleksibel)
                                        <button
                                            type="button"
                                            @click="flexOpen = true"
                                            class="px-1.5 py-0.5 rounded text-[9px] font-bold text-up-amber bg-up-amber/10 border border-up-amber/30 cursor-pointer"
                                        >
                                            Edit
                                        </button>
                                    @endif
                                </div>
                            @else
                                <div class="flex flex-col">
                                    @if(($item['diskon'] ?? 0) > 0)
                                        <div class="flex items-center gap-1">
                                            <span class="text-[9px] text-ink-400 line-through tabular-nums">
                                                Rp {{ number_format($item['harga_dasar'], 0, ',', '.') }}
                                            </span>
                                            @if(!empty($item['tier_nama']))
                                                <span class="px-1 py-0.2 rounded text-[8px] font-bold bg-up-primary/10 text-up-primary">
                                                    {{ $item['tier_nama'] }}
                                                </span>
                                            @endif
                                        </div>
                                    @endif
                                    <span class="text-[11px] tabular-nums font-medium text-ink-700 dark:text-ink-300">
                                        @ Rp {{ number_format($item['harga'], 0, ',', '.') }}
                                    </span>
                                </div>
                            @endif
                        </div>

                        <!-- Stepper & Subtotal -->
                        <div class="contents sm:flex sm:items-center sm:gap-2 sm:flex-shrink-0">
                            <div x-data="{ qtyFlash: '', flash(d) { this.qtyFlash = d; if (navigator.vibrate) navigator.vibrate(8); clearTimeout(this._qtyFlashTimer); this._qtyFlashTimer = setTimeout(() => this.qtyFlash = '', 260); } }" class="pos-qty-mini inline-flex items-center gap-0.5 sm:gap-0 sm:bg-ink-100 sm:dark:bg-white/5 sm:rounded-lg sm:p-0.5 sm:border sm:border-ink-200/80 sm:dark:border-white/10">
                                <button
                                    type="button"
                                    wire:click="updateQty('{{ $key }}', -1)"
                                    @click="flash('minus')"
                                    :class="qtyFlash === 'minus' ? 'qty-flash-minus' : ''"
                                    class="pos-qty-mini-btn w-auto h-auto p-0 bg-transparent sm:w-9 sm:h-9 sm:rounded sm:hover:bg-white sm:dark:hover:bg-white/10 text-ink-800 dark:text-white flex items-center justify-center text-xs sm:text-sm leading-none font-bold transition-all cursor-pointer active:scale-90"
                                    aria-label="Kurangi"
                                >-</button>
                                <input
                                    type="number"
                                    min="1"
                                    max="{{ $item['stok_max'] ?? 9999 }}"
                                    value="{{ $item['qty'] }}"
                                    wire:change="setQty('{{ $key }}', $event.target.value)"
                                    :class="qtyFlash ? 'qty-flash-value' : ''"
                                    class="pos-qty-mini-input w-3 sm:w-10 text-center text-xs sm:text-sm leading-none font-bold tabular-nums text-ink-900 dark:text-white bg-transparent border-0 p-0 focus:ring-1 focus:ring-up-primary rounded"
                                    aria-label="Jumlah item"
                                >
                                <button
                                    type="button"
                                    wire:click="updateQty('{{ $key }}', 1)"
                                    @click="flash('plus')"
                                    :class="qtyFlash === 'plus' ? 'qty-flash-plus' : ''"
                                    class="pos-qty-mini-btn w-auto h-auto p-0 bg-transparent sm:w-9 sm:h-9 sm:rounded sm:hover:bg-white sm:dark:hover:bg-white/10 text-ink-800 dark:text-white flex items-center justify-center text-xs sm:text-sm leading-none font-bold transition-all cursor-pointer active:scale-90"
                                    aria-label="Tambah"
                                >+</button>
                            </div>

                            <div class="justify-self-end sm:justify-self-auto text-right min-w-[75px]">
                                @if(($item['potongan_kemasan'] ?? 0) > 0)
                                    <span class="block text-[8px] text-emerald-500 font-semibold tabular-nums">Pot. Kemasan -{{ number_format($item['potongan_kemasan'], 0, ',', '.') }}</span>
                                @endif
                                <span class="text-xs font-black text-up-mint tabular-nums">
                                    Rp {{ number_format($item['subtotal'] ?? ($item['harga'] * $item['qty']), 0, ',', '.') }}
                                </span>
                            </div>
                        </div>
                    </div>

                    <!-- SN Control Partial -->
                    @include('modules.pos.livewire.partials.sn-control', ['itemKey' => $key, 'item' => $item])
                </div>
            @empty
                <div class="py-8">
                    <x-ui.empty-state
                        title="Keranjang Masih Kosong"
                        description="Belum ada barang di keranjang belanja."
                    />
                </div>
            @endforelse
        </div>

        <!-- 3. Table Area (Desktop sm:flex) -->
        <div class="hidden sm:flex flex-col flex-1 min-h-0 overflow-x-auto overflow-y-auto pr-0.5">
            <table class="w-full text-left text-xs border-collapse">
                <thead class="sticky top-0 z-10 bg-white dark:bg-[#0F172A] border-b border-ink-200/80 dark:border-white/10">
                    <tr class="text-[11px] font-bold text-ink-500 uppercase tracking-wider">
                        <th class="py-2.5 px-2.5 text-center w-10">#</th>
                        <th class="py-2.5 px-3 w-28 sm:w-32">Kode / SKU</th>
                        <th class="py-2.5 px-3 min-w-[180px]">Nama Barang & Spesifikasi</th>
                        <th class="py-2.5 px-3 text-center w-28 sm:w-36">Satuan</th>
                        <th class="py-2.5 px-3 text-right w-28 sm:w-36">Harga Satuan</th>
                        <th class="py-2.5 px-3 text-center w-28 sm:w-32">Qty</th>
                        <th class="py-2.5 px-3 text-right w-32 sm:w-36">Subtotal</th>
                        <th class="py-2.5 px-2.5 text-center w-12">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-ink-200/60 dark:divide-white/5">
                    @forelse($cart as $key => $item)
                        <tr wire:key="cart-row-{{ $key }}" class="hover:bg-ink-50/70 dark:hover:bg-white/[0.02] transition-colors">
                            <td class="py-2.5 px-2.5 text-center font-bold text-ink-400 tabular-nums">
                                {{ $loop->iteration }}
                            </td>
                            <td class="py-2.5 px-3">
                                <span class="font-mono text-[11px] font-semibold text-ink-600 dark:text-ink-400 bg-ink-100 dark:bg-white/5 px-2 py-0.5 rounded-md border border-ink-200/60 dark:border-white/5">
                                    {{ !empty($item['sku']) ? $item['sku'] : (!empty($item['kode']) ? $item['kode'] : '-') }}
                                </span>
                            </td>
                            <td class="py-2.5 px-3">
                                <div class="min-w-0">
                                    <div class="flex items-center gap-1.5 flex-wrap">
                                        <h5 class="text-xs sm:text-sm font-semibold text-ink-900 dark:text-white leading-snug">
                                            {{ $item['nama'] }}
                                        </h5>
                                        @php
                                            $breakdown = $this->breakdownItem($item);
                                        @endphp
                                        @if($breakdown !== '')
                                            <span class="px-2 py-0.5 rounded-md bg-up-mint/10 text-up-mint text-[10px] font-bold border border-up-mint/25" title="Box penuh pakai harga box, sisa pcs pakai harga retail">
                                                {{ $breakdown }}
                                            </span>
                                        @endif
                                        @if(($item['varian'] ?? 'Standar') !== 'Standar')
                                            <span class="px-2 py-0.5 rounded-md bg-ink-100 dark:bg-white/10 text-ink-700 dark:text-ink-300 text-[10px] font-medium">
                                                {{ $item['varian'] }}
                                            </span>
                                        @endif
                                        @if(isset($item['flex']) && $item['flex'])
                                            <span class="px-2 py-0.5 rounded-full bg-up-amber/15 text-up-amber text-[10px] font-bold border border-up-amber/30">
                                                Fleksibel
                                            </span>
                                        @endif
                                        @if(($item['stok_max'] ?? 1) <= 0)
                                            <span class="px-2 py-0.5 rounded-full bg-up-red/15 text-up-red text-[10px] font-bold border border-up-red/30">
                                                Stok habis
                                            </span>
                                        @endif
                                    </div>

                                    <!-- SN Control Partial -->
                                    @include('modules.pos.livewire.partials.sn-control', ['itemKey' => $key, 'item' => $item])
                                </div>
                            </td>
                            <!-- Kolom Satuan / Kemasan Interaktif Desktop -->
                            <td class="py-2.5 px-3 text-center">
                                @if(count($item['daftar_satuan'] ?? []) > 1)
                                    <div class="inline-flex flex-col items-center gap-1">
                                        <div class="relative w-full min-w-[110px]">
                                            <select
                                                wire:change="ubahSatuanItem('{{ $key }}', $event.target.value)"
                                                class="w-full text-xs font-bold uppercase py-1.5 pl-2.5 pr-7 rounded-lg bg-up-primary/10 border border-up-primary/30 text-up-primary hover:bg-up-primary/20 cursor-pointer focus:outline-none focus:ring-1 focus:ring-up-primary appearance-none transition shadow-sm text-center"
                                                title="Ganti Satuan / Kemasan"
                                            >
                                                @foreach($item['daftar_satuan'] as $ds)
                                                    <option value="{{ $ds['satuan_kode'] }}" {{ ($item['satuan'] ?? 'pcs') === $ds['satuan_kode'] ? 'selected' : '' }} class="bg-white dark:bg-[#0B1120] text-ink-900 dark:text-white font-bold">
                                                        {{ strtoupper($ds['satuan_kode']) }} ({{ (float)$ds['faktor_konversi'] }}x)
                                                    </option>
                                                @endforeach
                                            </select>
                                            <div class="pointer-events-none absolute inset-y-0 right-0 flex items-center px-2 text-up-primary">
                                                <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7" />
                                                </svg>
                                            </div>
                                        </div>
                                        @if(($item['konversi'] ?? 1) > 1)
                                            <span class="text-[9px] text-ink-400 font-medium whitespace-nowrap">
                                                1 {{ strtoupper($item['satuan']) }} = {{ (float)$item['konversi'] }} {{ strtoupper($item['satuan_dasar'] ?? 'pcs') }}
                                            </span>
                                        @endif
                                    </div>
                                @else
                                    <span class="inline-flex items-center px-2 py-1 rounded-md bg-ink-100 dark:bg-white/5 border border-ink-200/60 dark:border-white/5 text-ink-600 dark:text-ink-400 text-xs font-bold uppercase tracking-wider">
                                        {{ strtoupper($item['satuan'] ?? 'pcs') }}
                                    </span>
                                @endif
                            </td>
                            <td class="py-2.5 px-3 text-right">
                                @if(isset($item['flex']) && $item['flex'])
                                    <div
                                        class="relative inline-flex items-center gap-1.5"
                                        x-data="{
                                            flexOpen: false,
                                            flexHarga: '{{ number_format($item['harga'] ?? 0, 0, '', '') }}',
                                            saveFlexHarga(k) {
                                                const raw = this.flexHarga.replace(/\./g, '').replace(/,/g, '.');
                                                const val = Number(raw);
                                                if (isNaN(val)) {
                                                    $dispatch('alert', { type: 'error', message: 'Harga tidak valid' });
                                                    return;
                                                }
                                                @if(canSeeField('harga_beli'))
                                                if (val < {{ $item['harga_beli'] ?? $item['harga'] ?? 0 }}) {
                                                    $dispatch('alert', { type: 'error', message: 'Harga tidak boleh di bawah modal' });
                                                    return;
                                                }
                                                @endif
                                                @this.setHargaFleksibel(k, val);
                                                this.flexOpen = false;
                                            }
                                        }"
                                    >
                                        <span class="font-bold tabular-nums text-xs text-up-amber">
                                            Rp {{ number_format($item['harga'], 0, ',', '.') }}
                                        </span>
                                        @if($canHargaFleksibel)
                                            <button
                                                type="button"
                                                @click="flexOpen = true"
                                                class="px-2 py-0.5 rounded-md text-[10px] font-bold text-up-amber bg-up-amber/10 border border-up-amber/30 hover:bg-up-amber/20 cursor-pointer"
                                            >
                                                Ubah
                                            </button>
                                        @endif

                                        <!-- Flex Price Popover -->
                                        <div
                                            x-show="flexOpen"
                                            x-transition:enter="transition ease-out duration-150"
                                            x-transition:enter-start="opacity-0 scale-95"
                                            x-transition:enter-end="opacity-100 scale-100"
                                            x-transition:leave="transition ease-out duration-100"
                                            x-transition:leave-start="opacity-100 scale-100"
                                            x-transition:leave-end="opacity-0 scale-95"
                                            @click.outside="flexOpen = false"
                                            @keydown.escape="flexOpen = false"
                                            class="absolute right-0 bottom-full mb-2 z-30 min-w-[210px] p-3 rounded-2xl bg-white dark:bg-[#0B1120] border border-ink-200/90 dark:border-white/10 shadow-2xl text-left origin-bottom-right"
                                            x-cloak
                                        >
                                            <label class="block text-[10px] font-bold text-ink-700 dark:text-ink-300 uppercase tracking-wider mb-1">Ubah Harga</label>
                                            <input
                                                type="text"
                                                inputmode="numeric"
                                                x-model="flexHarga"
                                                class="w-full px-2.5 py-1.5 rounded-xl glass-input text-xs font-bold tabular-nums mb-1.5"
                                            />
                                            <div class="flex gap-1.5">
                                                <button type="button" @click="saveFlexHarga('{{ $key }}')" class="flex-1 py-1 rounded-lg bg-up-amber text-ink-950 font-bold text-[11px]">Simpan</button>
                                                <button type="button" @click="flexOpen = false" class="px-2 py-1 rounded-lg bg-ink-200 dark:bg-white/10 text-xs">Batal</button>
                                            </div>
                                        </div>
                                    </div>
                                @else
                                    <div class="flex flex-col items-end">
                                        @if(($item['diskon'] ?? 0) > 0)
                                            <div class="flex items-center gap-1">
                                                <span class="text-[10px] text-ink-400 line-through tabular-nums">
                                                    Rp {{ number_format($item['harga_dasar'], 0, ',', '.') }}
                                                </span>
                                                @if(!empty($item['tier_nama']))
                                                    <span class="px-1.5 py-0.2 rounded-full text-[8px] font-bold bg-up-primary/10 text-up-primary border border-up-primary/20">
                                                        {{ $item['tier_nama'] }}
                                                    </span>
                                                @endif
                                            </div>
                                        @endif
                                        <span class="font-semibold tabular-nums text-xs text-ink-700 dark:text-ink-300">
                                            Rp {{ number_format($item['harga'], 0, ',', '.') }}
                                        </span>
                                        @if(($item['diskon'] ?? 0) > 0)
                                            <span class="text-[9px] text-emerald-500 font-medium tabular-nums">
                                                {{ $this->labelPotonganItem($item) }} -Rp {{ number_format($item['diskon'], 0, ',', '.') }}
                                            </span>
                                        @endif
                                        @if(($item['konversi'] ?? 1) > 1)
                                            <span class="text-[9px] text-ink-400 tabular-nums">
                                                isi {{ (float)$item['konversi'] }} unit
                                            </span>
                                        @endif
                                    </div>
                                @endif
                            </td>
                            <td class="py-2.5 px-3 text-center">
                                <div class="inline-flex items-center bg-ink-100 dark:bg-white/5 rounded-xl p-0.5 border border-ink-200/80 dark:border-white/10">
                                    <button
                                        type="button"
                                        wire:click="updateQty('{{ $key }}', -1)"
                                        class="w-7 h-7 rounded-lg hover:bg-white dark:hover:bg-white/10 text-ink-800 dark:text-white flex items-center justify-center text-xs font-bold transition-all cursor-pointer active:scale-90"
                                        aria-label="Kurangi"
                                    >-</button>
                                    <input
                                        type="number"
                                        min="1"
                                        max="{{ $item['stok_max'] ?? 9999 }}"
                                        value="{{ $item['qty'] }}"
                                        wire:change="setQty('{{ $key }}', $event.target.value)"
                                        class="w-10 text-center text-xs font-bold tabular-nums text-ink-900 dark:text-white bg-transparent border-0 p-0 focus:ring-1 focus:ring-up-primary rounded"
                                        aria-label="Jumlah item"
                                    >
                                    <button
                                        type="button"
                                        wire:click="updateQty('{{ $key }}', 1)"
                                        class="w-7 h-7 rounded-lg hover:bg-white dark:hover:bg-white/10 text-ink-800 dark:text-white flex items-center justify-center text-xs font-bold transition-all cursor-pointer active:scale-90"
                                        aria-label="Tambah"
                                    >+</button>
                                </div>
                            </td>
                            <td class="py-2.5 px-3 text-right">
                                <div class="flex flex-col items-end">
                                    @if(($item['potongan_kemasan'] ?? 0) > 0)
                                        <span class="text-[9px] text-ink-400 line-through tabular-nums">
                                            Rp {{ number_format(($item['qty'] ?? 0) * ($item['harga_pcs'] ?? $item['harga'] ?? 0), 0, ',', '.') }}
                                        </span>
                                        <span class="text-[9px] text-emerald-500 font-semibold tabular-nums">
                                            Diskon Kemasan -Rp {{ number_format($item['potongan_kemasan'], 0, ',', '.') }}
                                        </span>
                                    @endif
                                    <span class="text-xs sm:text-sm font-bold text-up-mint tabular-nums">
                                        Rp {{ number_format($item['subtotal'] ?? ($item['harga'] * $item['qty']), 0, ',', '.') }}
                                    </span>
                                </div>
                            </td>
                            <td class="py-2.5 px-2.5 text-center">
                                <button
                                    type="button"
                                    wire:click="removeFromCart('{{ $key }}')"
                                    class="w-8 h-8 rounded-xl text-ink-400 hover:text-up-red hover:bg-up-red/10 flex items-center justify-center transition-colors cursor-pointer active:scale-90 mx-auto"
                                    title="Hapus baris"
                                >
                                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16" />
                                    </svg>
                                </button>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="8" class="text-center py-12 sm:py-16">
                                <x-ui.empty-state
                                    title="Kasir Siap Melayani Transaksi"
                                    description="Scan barcode barang dengan scanner atau tekan F2 untuk mencari produk."
                                >
                                    <div class="flex items-center gap-2 mt-2 flex-wrap justify-center text-[11px] text-ink-400 font-mono">
                                        <span class="px-2.5 py-1 rounded-lg bg-ink-100 dark:bg-white/5 border border-ink-200/60 dark:border-white/5"><kbd class="text-up-primary font-bold">F2</kbd> Cari/Scan</span>
                                        <span class="px-2.5 py-1 rounded-lg bg-ink-100 dark:bg-white/5 border border-ink-200/60 dark:border-white/5"><kbd class="text-up-mint font-bold">F4</kbd> Bayar</span>
                                        <span class="px-2.5 py-1 rounded-lg bg-ink-100 dark:bg-white/5 border border-ink-200/60 dark:border-white/5"><kbd class="text-up-amber font-bold">F6</kbd> Tahan</span>
                                        <span class="px-2.5 py-1 rounded-lg bg-ink-100 dark:bg-white/5 border border-ink-200/60 dark:border-white/5"><kbd class="text-up-red font-bold">ESC</kbd> Batal</span>
                                    </div>
                                </x-ui.empty-state>
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        <!-- MEMBER LOYALTY & DISKON BAR -->
        @if($customer || $diskonPartai > 0 || $diskonPoin > 0)
            <div class="mt-2.5 p-2 rounded-xl bg-ink-50/70 dark:bg-white/[0.02] border border-ink-200/60 dark:border-white/5 flex flex-wrap items-center justify-between gap-2 text-xs flex-shrink-0">
                <!-- Sisi Kiri: Info Mitra & Partai -->
                <div class="flex items-center gap-2 flex-wrap">
                    @if($diskonPartai > 0)
                        <div class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-lg bg-up-mint/15 text-up-mint border border-up-mint/30 font-bold text-[11px]">
                            <span>🎉 {{ $alasanPartai }}</span>
                            <span class="tabular-nums">-Rp {{ number_format($diskonPartai, 0, ',', '.') }}</span>
                        </div>
                    @elseif($customer && app(\App\Modules\Crm\Services\KonfigurasiService::class)->hargaPartaiAktif())
                        @php
                            $cfgPartai = app(\App\Modules\Crm\Services\KonfigurasiService::class);
                            $syaratList = [];
                            if ($cfgPartai->hargaPartaiMinQty() > 0 && $cfgPartai->hargaPartaiQtyDiskonPersen() > 0) {
                                $syaratList[] = 'min. ' . $cfgPartai->hargaPartaiMinQty() . ' pcs (' . $cfgPartai->hargaPartaiQtyDiskonPersen() . '%)';
                            }
                            if ($cfgPartai->hargaPartaiMinNominal() > 0 && $cfgPartai->hargaPartaiNominalDiskonPersen() > 0) {
                                $syaratList[] = 'min. Rp ' . number_format($cfgPartai->hargaPartaiMinNominal(), 0, ',', '.') . ' (' . $cfgPartai->hargaPartaiNominalDiskonPersen() . '%)';
                            }
                        @endphp
                        @if(count($syaratList) > 0)
                            <div class="text-[11px] text-ink-400">
                                <span>📦 Syarat Diskon Partai Member: {{ implode(' atau ', $syaratList) }}</span>
                            </div>
                        @endif
                    @endif
                </div>

                <!-- Sisi Kanan: Penukaran Poin Member -->
                @if($customer && ($customer->poin_loyalty > 0 || $poinDitukar > 0))
                    @php
                        $ratePoin = app(\App\Modules\Crm\Services\PelangganService::class)->nilaiTukarPoinPelanggan($customer);
                    @endphp
                    <div class="flex items-center gap-2 flex-wrap ml-auto">
                        <span class="text-[11px] text-ink-500">Saldo: <strong class="text-ink-800 dark:text-white font-bold">{{ number_format($customer->poin_loyalty ?? 0) }} pts</strong> (Rp {{ number_format(($customer->poin_loyalty ?? 0) * $ratePoin, 0, ',', '.') }} · @ Rp {{ number_format($ratePoin, 0, ',', '.') }}/pt)</span>
                        <div class="inline-flex items-center gap-1 bg-white dark:bg-ink-900 border border-ink-200/80 dark:border-white/10 rounded-lg p-0.5">
                            <span class="text-[10px] text-ink-400 pl-1.5 font-bold">Tukar Poin:</span>
                            <input
                                type="number"
                                wire:model.live.debounce.300ms="poinDitukar"
                                min="0"
                                max="{{ $customer->poin_loyalty ?? 0 }}"
                                class="w-14 px-1 py-0.5 text-xs font-bold text-center bg-transparent border-0 focus:outline-none tabular-nums text-ink-900 dark:text-white"
                                placeholder="0"
                            />
                            <span class="text-[10px] text-ink-400 pr-1">pts</span>
                            @if($poinDitukar < ($customer->poin_loyalty ?? 0))
                                <button
                                    type="button"
                                    wire:click="tukarSemuaPoin"
                                    class="px-2 py-0.5 text-[10px] font-bold rounded bg-up-primary/10 hover:bg-up-primary/20 text-up-primary cursor-pointer transition"
                                >
                                    Semua
                                </button>
                            @else
                                <button
                                    type="button"
                                    wire:click="batalTukarPoin"
                                    class="px-2 py-0.5 text-[10px] font-bold rounded bg-ink-100 hover:bg-ink-200 dark:bg-white/10 text-ink-600 dark:text-ink-300 cursor-pointer transition"
                                >
                                    Reset
                                </button>
                            @endif
                        </div>
                        @if($diskonPoin > 0)
                            <span class="text-xs font-bold text-emerald-500 tabular-nums">
                                -Rp {{ number_format($diskonPoin, 0, ',', '.') }}
                            </span>
                        @endif
                    </div>
                @endif
            </div>
        @endif

        <!-- BOTTOM CONTROL CENTER: Status Sesi Kas, Ditahan & Action Bayar (Sticky di Mobile agar Tombol Bayar Selalu Siap Tampil Tanpa Tertutup Apapun) -->
        <div class="fixed inset-x-0 bottom-0 z-40 border-t border-ink-200/80 dark:border-white/10 pt-2 sm:pt-2.5 mt-1.5 flex items-center justify-between gap-2 flex-wrap bg-white/95 dark:bg-[#0B1120]/95 backdrop-blur-md px-3 pb-[max(env(safe-area-inset-bottom,0px),0.5rem)] sm:static sm:inset-auto sm:mx-0 sm:mb-0 sm:px-0 sm:pb-0 sm:shadow-none shadow-[0_-4px_16px_rgba(0,0,0,0.06)] dark:shadow-[0_-4px_16px_rgba(0,0,0,0.4)]">
            <!-- Left Info & Sesi Kas (Desktop only inline, Mobile via top action pill) -->
            <div class="hidden sm:flex items-center gap-2.5 flex-wrap">
                <!-- Sesi Kas Indicator -->
                <div class="flex items-center gap-1.5 flex-wrap">
                    @if($kasAktif)
                        <div class="flex items-center gap-1.5 px-2.5 py-1 rounded-xl bg-up-mint/15 text-up-mint border border-up-mint/30 font-bold">
                            <span class="w-1.5 h-1.5 rounded-full bg-up-mint animate-pulse"></span>
                            <span>Kas Aktif</span>
                        </div>
                        <button wire:click="bukaMutasiKasModal('keluar')" class="text-xs font-bold text-up-accent hover:underline cursor-pointer">± Mutasi</button>
                        <span class="text-ink-300 dark:text-white/20">|</span>
                        <button wire:click="tutupKasModal" class="text-xs font-bold text-up-amber hover:text-up-red cursor-pointer">Tutup Kas</button>
                    @elseif($kasPendingApproval)
                        <div class="flex items-center gap-1.5 px-2.5 py-1 rounded-xl bg-up-amber/15 text-up-amber border border-up-amber/30 font-bold">
                            <span class="w-1.5 h-1.5 rounded-full bg-up-amber animate-pulse"></span>
                            <span>Review Tutup Kas</span>
                        </div>
                    @else
                        <div class="flex items-center gap-1.5 px-2.5 py-1 rounded-xl bg-up-red/15 text-up-red border border-up-red/30 font-bold">
                            <span class="w-1.5 h-1.5 rounded-full bg-up-red"></span>
                            <span>Kas Belum Dibuka</span>
                        </div>
                        <button wire:click="bukaKasModal" class="text-xs font-bold text-up-primary hover:underline cursor-pointer">Buka Kas</button>
                    @endif
                </div>

                <span class="hidden sm:inline text-ink-300 dark:text-white/20">|</span>

                <!-- Transaksi Ditahan Modal Trigger -->
                <div>
                    <button
                        type="button"
                        wire:click="bukaDitahanPanel"
                        class="text-xs font-semibold text-ink-600 dark:text-ink-400 hover:text-up-amber dark:hover:text-up-amber flex items-center gap-1.5 cursor-pointer py-1 transition"
                        title="Buka Daftar Transaksi Ditahan (F6)"
                    >
                        <span>Ditahan</span>
                        <span class="px-1.5 py-0.5 rounded-full text-[10px] font-mono font-bold {{ $ditahanList->isNotEmpty() ? 'bg-up-amber/20 text-up-amber border border-up-amber/30' : 'bg-ink-100 dark:bg-white/10 text-ink-500' }}">
                            {{ $ditahanList->count() }}
                        </span>
                    </button>
                </div>
            </div>

            <!-- Right Breakdown & Action Buttons -->
            <div class="flex items-center gap-3 sm:gap-4 flex-wrap ml-auto w-full sm:w-auto justify-between sm:justify-end">
                <!-- Mini Breakdown -->
                <div class="flex flex-col sm:flex-row sm:items-center gap-x-3 gap-y-0.5 text-xs text-ink-600 dark:text-ink-400">
                    @if($this->potonganKemasan > 0)
                        <div>
                            <span>Retail:</span>
                            <span class="line-through tabular-nums">Rp {{ number_format($this->subtotalRetail, 0, ',', '.') }}</span>
                        </div>
                    @endif
                    <div>
                        <span>Subtotal:</span>
                        <span class="font-semibold text-ink-900 dark:text-white tabular-nums">Rp {{ number_format($subtotal, 0, ',', '.') }}</span>
                    </div>
                    <div class="flex flex-wrap items-center gap-x-3 gap-y-0.5">
                        @if($this->diskonTierTotal > 0)
                            <div class="text-sky-500 font-semibold">
                                <span>Diskon Member:</span>
                                <span class="tabular-nums">-Rp {{ number_format($this->diskonTierTotal, 0, ',', '.') }}</span>
                            </div>
                        @endif
                        @if($this->potonganKemasan > 0)
                            <div class="text-up-mint font-semibold">
                                <span>Diskon Kemasan:</span>
                                <span class="tabular-nums">-Rp {{ number_format($this->potonganKemasan, 0, ',', '.') }}</span>
                            </div>
                        @endif
                        @if($diskonPartai > 0)
                            <div class="text-up-accent font-semibold">
                                <span>Potongan Partai{{ $diskonPartaiPersen > 0 ? ' ('.(float) $diskonPartaiPersen.'%)' : '' }}:</span>
                                <span class="tabular-nums">-Rp {{ number_format($diskonPartai, 0, ',', '.') }}</span>
                            </div>
                        @endif
                        @if($diskonPoin > 0)
                            <div class="text-emerald-500 font-semibold">
                                <span>Potongan Poin:</span>
                                <span class="tabular-nums">-Rp {{ number_format($diskonPoin, 0, ',', '.') }}</span>
                            </div>
                        @endif
                        @if($diskonTotal > 0)
                            <button
                                type="button"
                                wire:click="openDiskonModal"
                                class="text-up-amber font-semibold hover:underline flex items-center gap-1 cursor-pointer"
                                title="Klik untuk ubah Diskon Langsung"
                            >
                                <span>Potongan Kasir:</span>
                                <span class="tabular-nums">-Rp {{ number_format($diskonTotal, 0, ',', '.') }}</span>
                            </button>
                        @else
                            <button
                                type="button"
                                wire:click="openDiskonModal"
                                class="px-2 py-0.5 rounded-md bg-up-amber/10 hover:bg-up-amber/20 text-up-amber border border-up-amber/25 font-bold text-[11px] cursor-pointer transition active:scale-95"
                                title="Beri Diskon Langsung pada transaksi"
                            >
                                + Diskon Langsung
                            </button>
                        @endif
                        @if($this->totalDiskon > 0)
                            <div class="font-bold text-ink-900 dark:text-white">
                                <span>Total Diskon:</span>
                                <span class="tabular-nums">-Rp {{ number_format($this->totalDiskon, 0, ',', '.') }}</span>
                            </div>
                        @endif
                        @if($pajakNominal > 0)
                            <div>
                                <span>PPN:</span>
                                <span class="font-semibold tabular-nums">+Rp {{ number_format($pajakNominal, 0, ',', '.') }}</span>
                            </div>
                        @endif
                    </div>
                </div>

                <!-- Action Buttons: Batal, Tahan & BAYAR (Responsif Mobile & Desktop) -->
                <div class="w-full sm:w-auto flex flex-col sm:flex-row items-stretch sm:items-center gap-2">
                    <!-- Baris Atas Mobile: Batal & Tahan -->
                    <div class="grid grid-cols-2 sm:flex sm:items-center gap-2">
                        <button
                            type="button"
                            wire:click="clearCart"
                            class="px-3.5 py-2 rounded-lg bg-transparent hover:bg-rose-500/10 text-slate-500 hover:text-rose-500 dark:text-slate-400 dark:hover:text-rose-400 font-medium text-xs transition border border-slate-200 dark:border-white/10 hover:border-rose-500/30 cursor-pointer active:scale-[0.98] min-h-[42px] flex items-center justify-center gap-1.5"
                        >
                            <span>Batal</span>
                            <span class="hidden sm:inline text-[10px] font-mono opacity-60">(ESC)</span>
                        </button>

                        <button
                            type="button"
                            wire:click="tahanTransaksi"
                            class="px-3.5 py-2 rounded-lg bg-slate-100 hover:bg-slate-200 dark:bg-white/[0.06] dark:hover:bg-white/10 text-slate-700 dark:text-slate-200 font-medium text-xs transition border border-slate-200 dark:border-white/10 cursor-pointer active:scale-[0.98] min-h-[42px] flex items-center justify-center gap-1.5"
                        >
                            <span>Tahan</span>
                            <span class="hidden sm:inline text-[10px] font-mono opacity-60">(F6)</span>
                        </button>
                    </div>

                    <!-- Baris Bawah Mobile / Tombol Utama: BAYAR Penuh & Lega -->
                    <button
                        type="button"
                        wire:click="openPaymentModal"
                        class="w-full sm:w-auto px-5 py-2.5 rounded-lg bg-emerald-600 hover:bg-emerald-500 text-white font-semibold text-sm shadow-sm transition active:scale-[0.98] cursor-pointer min-h-[44px] flex items-center justify-between sm:justify-center gap-3"
                    >
                        <span class="flex items-center gap-2">
                            <svg class="w-4 h-4 text-white" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.75" d="M17 9V7a2 2 0 00-2-2H5a2 2 0 00-2 2v6a2 2 0 002 2h2m2 4h10a2 2 0 002-2v-6a2 2 0 00-2-2H9a2 2 0 00-2 2v6a2 2 0 002 2zm7-5a2 2 0 11-4 0 2 2 0 014 0z" />
                            </svg>
                            <span>BAYAR</span>
                            <span class="hidden sm:inline text-[11px] font-mono px-1.5 py-0.5 rounded bg-emerald-700/60 text-emerald-100">F4</span>
                        </span>
                        <span class="px-2 py-0.5 rounded bg-black/20 text-white text-xs font-mono font-medium tabular-nums whitespace-nowrap">
                            Rp {{ number_format($totalAkhir, 0, ',', '.') }}
                        </span>
                    </button>
                </div>
            </div>
        </div>
    </div>

    <!-- MODALS SECTION (Lazy-rendered for extreme Livewire DOM-diffing speed) -->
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

    <!-- MOBILE FILTER BOTTOM SHEET (Apple Design & Emil Kowalski) -->
    <div
        x-show="mobileFilterOpen"
        x-cloak
        class="fixed inset-0 z-50 flex flex-col justify-end bg-black/60 backdrop-blur-sm sm:hidden"
        x-transition:enter="transition ease-out duration-200"
        x-transition:enter-start="opacity-0"
        x-transition:enter-end="opacity-100"
        x-transition:leave="transition ease-in duration-150"
        x-transition:leave-start="opacity-100"
        x-transition:leave-end="opacity-0"
        @click.self="mobileFilterOpen = false"
    >
        <div
            x-show="mobileFilterOpen"
            x-transition:enter="transition ease-out duration-250 ease-[cubic-bezier(0.23,1,0.32,1)]"
            x-transition:enter-start="translate-y-full"
            x-transition:enter-end="translate-y-0"
            x-transition:leave="transition ease-in duration-200"
            x-transition:leave-start="translate-y-0"
            x-transition:leave-end="translate-y-full"
            class="w-full max-h-[88vh] bg-white dark:bg-[#0B1120] border-t border-ink-200/80 dark:border-white/10 rounded-t-3xl shadow-2xl flex flex-col overflow-hidden"
        >
            <!-- Apple Drawer Handle -->
            <div class="w-12 h-1.5 rounded-full bg-ink-300 dark:bg-white/20 mx-auto mt-3 mb-1 shrink-0"></div>

            <!-- Sheet Header -->
            <div class="px-5 py-3 border-b border-ink-200/80 dark:border-white/10 flex items-center justify-between shrink-0">
                <div class="flex items-center gap-2">
                    <h3 class="font-bold text-base text-ink-900 dark:text-white">Filter Katalog Produk</h3>
                    <span class="px-2 py-0.5 rounded-full bg-up-primary/10 text-up-primary font-bold text-xs tabular-nums border border-up-primary/20">
                        {{ count($products) }} item
                    </span>
                </div>
                <button
                    type="button"
                    @click="mobileFilterOpen = false"
                    class="w-8 h-8 rounded-full bg-ink-100 dark:bg-white/10 text-ink-500 hover:text-ink-900 dark:hover:text-white flex items-center justify-center text-sm font-bold active:scale-95 transition cursor-pointer"
                    aria-label="Tutup filter"
                >
                    ✕
                </button>
            </div>

            <!-- Sheet Body (Scrollable) -->
            <div class="flex-1 overflow-y-auto p-5 space-y-4 text-xs">
                <!-- 1. Status Ketersediaan Stok (Segmented Control Chips) -->
                <div>
                    <label class="block font-bold text-ink-700 dark:text-ink-300 mb-2 text-xs">Ketersediaan Stok</label>
                    <div class="grid grid-cols-4 gap-1.5 p-1 rounded-2xl bg-ink-100/80 dark:bg-white/5 border border-ink-200/60 dark:border-white/5">
                        @foreach([
                            'semua' => 'Semua',
                            'ready' => 'Ready',
                            'menipis' => 'Menipis',
                            'habis' => 'Habis'
                        ] as $val => $lbl)
                            <button
                                type="button"
                                wire:click="$set('visibleFilters.stok', true); $set('filterStokStatus', '{{ $val }}')"
                                class="py-2 px-1 text-center rounded-xl text-xs font-bold transition-all duration-150 active:scale-[0.97] {{ $filterStokStatus === $val ? 'bg-white dark:bg-ink-800 text-up-primary shadow-sm' : 'text-ink-600 dark:text-ink-400 hover:text-ink-900 dark:hover:text-white' }}"
                            >
                                {{ $lbl }}
                            </button>
                        @endforeach
                    </div>
                </div>

                <!-- 2. Kategori Produk -->
                <div>
                    <div class="flex items-center justify-between mb-1.5">
                        <label class="font-bold text-ink-700 dark:text-ink-300 text-xs">Kategori Produk</label>
                        @if($filterKategoriId)
                            <button type="button" wire:click="$set('filterKategoriId', null)" class="text-[11px] font-semibold text-up-red hover:underline cursor-pointer">Reset</button>
                        @endif
                    </div>
                    <div wire:click="$set('visibleFilters.kategori', true)">
                        <x-prism.searchable-select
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

                <!-- 3. Brand Part -->
                <div>
                    <div class="flex items-center justify-between mb-1.5">
                        <label class="font-bold text-ink-700 dark:text-ink-300 text-xs">Merek Part (Sparepart)</label>
                        @if($filterBrandId)
                            <button type="button" wire:click="$set('filterBrandId', null)" class="text-[11px] font-semibold text-up-red hover:underline cursor-pointer">Reset</button>
                        @endif
                    </div>
                    <div wire:click="$set('visibleFilters.brand', true)">
                        <x-prism.searchable-select
                            model="filterBrandId"
                            :options="$posBrandFilterOptions"
                            placeholder="Semua Brand Part"
                            searchPlaceholder="Cari brand..."
                        />
                    </div>
                </div>

                <!-- 4. Merk HP & Tipe/Model HP (Gadget Kompatibel) -->
                <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                    <div>
                        <div class="flex items-center justify-between mb-1.5">
                            <label class="font-bold text-ink-700 dark:text-ink-300 text-xs">Merk HP (Gadget)</label>
                            @if($filterBrandKompatibel)
                                <button type="button" wire:click="$set('filterBrandKompatibel', null)" class="text-[11px] font-semibold text-up-red hover:underline cursor-pointer">Reset</button>
                            @endif
                        </div>
                        <div wire:click="$set('visibleFilters.brand_kompatibel', true)">
                            <x-prism.searchable-select
                                model="filterBrandKompatibel"
                                :options="$brandKompatibelList"
                                placeholder="Semua Merk HP"
                                searchPlaceholder="Cari merk HP..."
                            />
                        </div>
                    </div>

                    <div>
                        <div class="flex items-center justify-between mb-1.5">
                            <label class="font-bold text-ink-700 dark:text-ink-300 text-xs">Tipe / Model HP</label>
                            @if($filterModelKompatibel)
                                <button type="button" wire:click="$set('filterModelKompatibel', null)" class="text-[11px] font-semibold text-up-red hover:underline cursor-pointer">Reset</button>
                            @endif
                        </div>
                        <div wire:click="$set('visibleFilters.model_kompatibel', true)">
                            <x-prism.searchable-select
                                model="filterModelKompatibel"
                                :options="$posTipeHpFilterOptions"
                                :placeholder="$filterBrandKompatibel ? 'Semua Tipe '.$filterBrandKompatibel : 'Semua Model HP'"
                                searchPlaceholder="Cari model HP..."
                            />
                        </div>
                    </div>
                </div>

                <!-- 5. Kualitas & Kondisi -->
                <div class="grid grid-cols-2 gap-3">
                    <div>
                        <div class="flex items-center justify-between mb-1.5">
                            <label class="font-bold text-ink-700 dark:text-ink-300 text-xs">Kualitas</label>
                            @if($filterKualitasId)
                                <button type="button" wire:click="$set('filterKualitasId', null)" class="text-[11px] font-semibold text-up-red hover:underline cursor-pointer">Reset</button>
                            @endif
                        </div>
                        <select
                            wire:model.live="filterKualitasId"
                            wire:change="$set('visibleFilters.kualitas', true)"
                            class="w-full px-3.5 py-2.5 rounded-xl glass-input text-xs font-medium text-ink-900 dark:text-white min-h-[44px]"
                        >
                            <option value="">Semua Kualitas</option>
                            @foreach($kualitasList as $k)
                                <option value="{{ $k->id }}">{{ $k->nama }}</option>
                            @endforeach
                        </select>
                    </div>

                    <div>
                        <div class="flex items-center justify-between mb-1.5">
                            <label class="font-bold text-ink-700 dark:text-ink-300 text-xs">Kondisi</label>
                            @if($filterKondisi)
                                <button type="button" wire:click="$set('filterKondisi', null)" class="text-[11px] font-semibold text-up-red hover:underline cursor-pointer">Reset</button>
                            @endif
                        </div>
                        <select
                            wire:model.live="filterKondisi"
                            wire:change="$set('visibleFilters.kondisi', true)"
                            class="w-full px-3.5 py-2.5 rounded-xl glass-input text-xs font-medium text-ink-900 dark:text-white min-h-[44px]"
                        >
                            <option value="">Semua Kondisi</option>
                            @foreach($kondisiList as $kd)
                                <option value="{{ is_array($kd) ? $kd['kode'] : $kd }}">{{ is_array($kd) ? $kd['nama'] : ucfirst($kd) }}</option>
                            @endforeach
                        </select>
                    </div>
                </div>
            </div>

            <!-- Sticky Sheet Footer -->
            <div class="p-4 bg-white/90 dark:bg-[#0B1120]/90 backdrop-blur-md border-t border-ink-200/80 dark:border-white/10 flex items-center gap-3 shrink-0">
                <button
                    type="button"
                    wire:click="resetFilterValues"
                    class="flex-1 py-3 px-4 rounded-xl border border-ink-200/80 dark:border-white/10 text-ink-700 dark:text-ink-200 font-bold text-xs hover:bg-black/5 dark:hover:bg-white/5 active:scale-[0.97] transition cursor-pointer text-center min-h-[46px]"
                >
                    Reset Filter
                </button>
                <button
                    type="button"
                    @click="mobileFilterOpen = false"
                    class="flex-1 py-3 px-4 rounded-xl bg-up-primary hover:bg-up-primary-dark text-white font-bold text-xs active:scale-[0.97] transition shadow-md shadow-up-primary/20 cursor-pointer text-center min-h-[46px] flex items-center justify-center gap-1.5"
                >
                    <span>Terapkan</span>
                    <span class="px-1.5 py-0.2 rounded-full bg-white/20 text-white text-[10px] tabular-nums">
                        {{ count($products) }}
                    </span>
                </button>
            </div>
        </div>
    </div>

    <!-- Mobile CRM Customer Picker Bottom Sheet -->
    <div
        x-show="mobileCrmOpen"
        x-cloak
        class="fixed inset-0 z-50 flex items-end justify-center sm:hidden"
        role="dialog"
        aria-modal="true"
        aria-labelledby="mobile-crm-title"
    >
        <!-- Backdrop -->
        <div
            x-show="mobileCrmOpen"
            x-transition:enter="transition-opacity ease-out duration-200"
            x-transition:enter-start="opacity-0"
            x-transition:enter-end="opacity-100"
            x-transition:leave="transition-opacity ease-in duration-150"
            x-transition:leave-start="opacity-100"
            x-transition:leave-end="opacity-0"
            @click="mobileCrmOpen = false"
            class="fixed inset-0 bg-ink-950/70 backdrop-blur-sm"
        ></div>

        <!-- Sheet Modal Panel -->
        <div
            x-show="mobileCrmOpen"
            x-transition:enter="transition ease-out duration-250 transform"
            x-transition:enter-start="translate-y-full"
            x-transition:enter-end="translate-y-0"
            x-transition:leave="transition ease-in duration-200 transform"
            x-transition:leave-start="translate-y-0"
            x-transition:leave-end="translate-y-full"
            class="relative w-full max-h-[85vh] bg-white dark:bg-[#0B1120] border-t border-ink-200/80 dark:border-white/10 rounded-t-3xl shadow-2xl flex flex-col overflow-hidden z-10"
        >
            <!-- Handle Drag Pill -->
            <div class="pt-3 pb-1 flex justify-center shrink-0">
                <div class="w-10 h-1.5 rounded-full bg-ink-200 dark:bg-white/20"></div>
            </div>

            <!-- Sheet Header -->
            <div class="px-4 py-2 border-b border-ink-200/80 dark:border-white/10 flex items-center justify-between shrink-0">
                <div class="flex items-center gap-2">
                    <div class="w-8 h-8 rounded-xl bg-up-primary/10 text-up-primary flex items-center justify-center font-bold">
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M16 7a4 4 0 11-8 0 4 4 0 018 0zM12 14a7 7 0 00-7 7h14a7 7 0 00-7-7z" />
                        </svg>
                    </div>
                    <div>
                        <h3 id="mobile-crm-title" class="text-sm font-bold text-ink-900 dark:text-white leading-tight">Pilih Konsumen</h3>
                        <p class="text-[11px] text-ink-500">Cari member, reseller, atau umum</p>
                    </div>
                </div>

                <div class="flex items-center gap-1.5">
                    <button
                        type="button"
                        wire:click="bukaTambahPelangganModal"
                        @click="mobileCrmOpen = false"
                        class="px-2.5 py-1.5 rounded-xl bg-up-primary/10 hover:bg-up-primary/20 text-up-primary text-xs font-bold transition flex items-center gap-1 cursor-pointer"
                        title="Daftar Pelanggan Baru"
                    >
                        <span>+ Baru</span>
                    </button>
                    <button
                        type="button"
                        @click="mobileCrmOpen = false"
                        class="w-8 h-8 rounded-xl text-ink-400 hover:text-ink-600 dark:hover:text-ink-200 flex items-center justify-center cursor-pointer"
                    >
                        ✕
                    </button>
                </div>
            </div>

            <!-- Sheet Search Input -->
            <div class="p-3 border-b border-ink-200/80 dark:border-white/10 bg-ink-50/60 dark:bg-white/[0.02] shrink-0">
                <div class="relative">
                    <input
                        type="text"
                        wire:model.live.debounce.300ms="pelangganSearch"
                        placeholder="Ketik nama, telepon, atau kode..."
                        class="w-full pl-9 pr-8 py-2.5 rounded-xl bg-white dark:bg-[#060A12] border border-ink-200/80 dark:border-white/10 text-xs text-ink-900 dark:text-white focus:outline-none focus:ring-2 focus:ring-up-primary"
                        autofocus
                    />
                    <div class="absolute inset-y-0 left-0 pl-3 flex items-center pointer-events-none text-ink-400">
                        <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z" />
                        </svg>
                    </div>
                    @if(!empty($pelangganSearch))
                        <button
                            type="button"
                            wire:click="$set('pelangganSearch', '')"
                            class="absolute inset-y-0 right-0 pr-3 flex items-center text-ink-400 hover:text-ink-600 cursor-pointer text-xs"
                        >
                            ✕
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
                 class="p-3 overflow-y-auto flex-1 space-y-1.5 divide-y divide-ink-100 dark:divide-white/5">
                <!-- Option Pelanggan Umum -->
                <button
                    type="button"
                    wire:click="setPelanggan(null)"
                    @click="mobileCrmOpen = false"
                    class="w-full text-left p-2.5 rounded-xl border transition flex items-center justify-between cursor-pointer {{ is_null($customer) ? 'bg-up-primary/10 border-up-primary/40 text-up-primary font-bold' : 'border-ink-200/60 dark:border-white/5 hover:bg-black/5 dark:hover:bg-white/5 text-ink-800 dark:text-ink-200' }}"
                >
                    <div class="flex items-center gap-2.5">
                        <div class="w-8 h-8 rounded-lg bg-ink-200/70 dark:bg-white/10 flex items-center justify-center text-xs">
                            👥
                        </div>
                        <div>
                            <div class="text-xs font-bold leading-tight">Pelanggan Umum (Walk-in)</div>
                            <div class="text-[10px] text-ink-400">Harga normal reguler</div>
                        </div>
                    </div>
                    @if(is_null($customer))
                        <span class="text-xs text-up-primary font-bold">✓ Terpilih</span>
                    @endif
                </button>

                <!-- List Pelanggan Terfilter -->
                @forelse($this->pelangganCari as $p)
                    <button
                        type="button"
                        wire:click="setPelanggan({{ $p->id }})"
                        @click="mobileCrmOpen = false"
                        class="w-full text-left p-2.5 rounded-xl border transition flex items-center justify-between cursor-pointer pt-2 {{ ($customer && $customer->id === $p->id) ? 'bg-up-primary/10 border-up-primary/40 text-up-primary' : 'border-ink-200/60 dark:border-white/5 hover:bg-black/5 dark:hover:bg-white/5 text-ink-800 dark:text-ink-200' }}"
                    >
                        <div class="flex items-center gap-2.5 min-w-0 flex-1">
                            <div class="w-8 h-8 rounded-lg bg-up-primary/10 text-up-primary flex items-center justify-center text-xs font-bold shrink-0">
                                {{ strtoupper(substr($p->nama, 0, 1)) }}
                            </div>
                            <div class="min-w-0 flex-1">
                                <div class="flex items-center gap-1.5 flex-wrap">
                                    <span class="text-xs font-bold text-ink-900 dark:text-white truncate">{{ $p->nama }}</span>
                                    <span class="px-1.5 py-0.2 rounded text-[9px] font-black uppercase {{ $p->tipe_konsumen === 'reseller' ? 'bg-up-amber text-ink-950' : 'bg-up-primary text-white' }}">
                                        {{ $p->tierMembership?->nama ?? ucfirst($p->tipe_konsumen ?? 'member') }}
                                    </span>
                                </div>
                                <div class="text-[10px] text-ink-400 font-mono flex items-center gap-2 mt-0.5">
                                    @if($p->telepon)
                                        <span>📞 {{ $p->telepon }}</span>
                                    @endif
                                    @if(($p->poin_loyalty ?? 0) > 0)
                                        <span class="text-up-amber font-semibold">⭐ {{ number_format($p->poin_loyalty) }} pts</span>
                                    @endif
                                </div>
                            </div>
                        </div>
                        @if($customer && $customer->id === $p->id)
                            <span class="text-xs text-up-primary font-bold shrink-0 ml-2">✓ Terpilih</span>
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
                        <div class="py-6 text-center text-ink-400">
                            <p class="text-xs">Tidak ada pelanggan dengan kata kunci "<strong>{{ $pelangganSearch }}</strong>"</p>
                            <button
                                type="button"
                                wire:click="bukaTambahPelangganModal"
                                @click="mobileCrmOpen = false"
                                class="mt-2 text-xs font-bold text-up-primary hover:underline cursor-pointer"
                            >
                                + Daftarkan Sebagai Pelanggan Baru
                            </button>
                        </div>
                    @endif
                @endforelse
            </div>
        </div>
    </div>

    @include('modules.pos.livewire.modals.offline-actions-modal')
</div>
</div>