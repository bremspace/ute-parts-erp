<div>
@if($isOpen || $showCustomFilterSettings)
    <div
        x-data="{ show: @entangle('isOpen') }"
        x-on:open-product-search-modal.window="show = true"
        x-on:close-product-search-modal.window="show = false"
        x-show="show"
        x-cloak
        class="fixed inset-0 z-[70] overflow-y-auto overscroll-contain"
        aria-labelledby="modal-title"
        role="dialog"
        aria-modal="true"
    >
        {{-- Opaque Scrim --}}
        <div
            x-show="show"
            x-transition:enter="ease-out duration-150"
            x-transition:enter-start="opacity-0"
            x-transition:enter-end="opacity-100"
            x-transition:leave="ease-in duration-100"
            x-transition:leave-start="opacity-100"
            x-transition:leave-end="opacity-0"
            class="fixed inset-0 bg-slate-950/70 transition-opacity"
            wire:click="closeModal"
            @click="show = false"
            aria-hidden="true"
        ></div>

        <div class="flex min-h-full items-end sm:items-center justify-center p-0 sm:p-4 text-center">
            <div
                x-show="show"
                x-transition:enter="ease-out duration-150"
                x-transition:enter-start="opacity-0 translate-y-4 sm:translate-y-0 sm:scale-[0.97]"
                x-transition:enter-end="opacity-100 translate-y-0 sm:scale-100"
                x-transition:leave="ease-in duration-100"
                x-transition:leave-start="opacity-100 translate-y-0 sm:scale-100"
                x-transition:leave-end="opacity-0 translate-y-4 sm:translate-y-0 sm:scale-[0.97]"
                class="relative transform overflow-hidden rounded-t-3xl sm:rounded-3xl border border-up-border text-left shadow-2xl transition-[opacity,transform] sm:my-8 w-full sm:max-w-3xl bg-up-bg-surface text-up-text max-h-[92dvh] flex flex-col"
            >
                {{-- Header --}}
                <div class="px-5 sm:px-6 pt-5 pb-4 border-b border-up-border flex items-center justify-between gap-3 shrink-0">
                    <div class="min-w-0">
                        <h3 class="text-base font-bold text-up-text flex items-center gap-2 flex-wrap" id="modal-title">
                            <span>Cari Produk</span>
                            <span class="text-[11px] px-2 py-0.5 rounded-full bg-up-primary/15 text-up-primary font-mono font-medium">Global</span>
                        </h3>
                        <p class="text-xs text-up-text-secondary mt-0.5">
                            Cari produk berdasarkan nama, barcode, SKU, atau kompatibilitas tipe HP.
                        </p>
                    </div>
                    <div class="flex items-center gap-2 shrink-0">
                        <button
                            type="button"
                            wire:click="$toggle('showCustomFilterSettings')"
                            class="px-3 py-2 min-h-[44px] rounded-xl border border-up-border text-xs font-medium text-up-text-secondary hover:text-up-text hover:bg-up-bg-hover transition-colors inline-flex items-center gap-1.5 cursor-pointer"
                            title="Atur checkbox filter kustom"
                        >
                            <svg class="w-4 h-4 text-up-primary shrink-0" fill="none" stroke="currentColor" stroke-width="1.75" viewBox="0 0 24 24" aria-hidden="true">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M12 6V4m0 2a2 2 0 100 4m0-4a2 2 0 110 4m-6 8a2 2 0 100-4m0 4a2 2 0 110-4m0 4v2m0-6V4m6 6v10m6-2a2 2 0 100-4m0 4a2 2 0 110-4m0 4v2m0-6V4"/>
                            </svg>
                            <span class="hidden sm:inline">Atur Filter</span>
                        </button>
                        <button
                            type="button"
                            wire:click="closeModal"
                            @click="show = false"
                            class="w-11 h-11 flex items-center justify-center rounded-xl text-up-text-muted hover:text-up-text hover:bg-up-bg-hover transition-colors cursor-pointer"
                            aria-label="Tutup"
                        >
                            <svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12"/>
                            </svg>
                        </button>
                    </div>
                </div>

                {{-- Custom Filter Preferences Drawer --}}
                @if($showCustomFilterSettings)
                    <div class="px-5 sm:px-6 py-3 bg-up-bg-muted border-b border-up-border flex flex-wrap items-center justify-between gap-3 shrink-0">
                        <div class="flex items-center gap-3 flex-wrap">
                            <span class="text-xs font-semibold text-up-text-secondary">Tampilkan Filter:</span>
                            @foreach([
                                'kategori' => 'Kategori',
                                'brand' => 'Brand',
                                'kualitas' => 'Kualitas',
                                'tipe_hp' => 'Tipe HP',
                                'brand_kompatibel' => 'Brand Kompatibel',
                                'model_kompatibel' => 'Model Kompatibel',
                                'kondisi' => 'Kondisi',
                                'satuan' => 'Satuan',
                                'abc_class' => 'Kelas ABC',
                                'stok' => 'Status Stok',
                            ] as $fk => $fl)
                                <label class="inline-flex items-center gap-1.5 min-h-[36px] text-xs text-up-text cursor-pointer select-none">
                                    <input type="checkbox" wire:key="psm-chk-{{ $fk }}-{{ $visibleFilters[$fk] ? '1' : '0' }}" wire:click="toggleFilter('{{ $fk }}')" @checked($visibleFilters[$fk]) class="rounded border-up-border bg-up-bg-surface text-up-primary focus:ring-up-primary/30">
                                    <span>{{ $fl }}</span>
                                </label>
                            @endforeach
                        </div>
                        <button
                            type="button"
                            wire:click="resetCustomFilters"
                            class="text-xs text-up-red hover:underline cursor-pointer min-h-[36px]"
                        >
                            Reset ke Default
                        </button>
                    </div>
                @endif

                {{-- Body --}}
                @if($isOpen)
                <div class="p-4 sm:p-6 pb-3 space-y-3 shrink-0">
                    @if($context === 'po' && $curatedSupplier)
                        <div class="flex items-center justify-between gap-2 p-1.5 rounded-2xl bg-up-bg-muted border border-up-border flex-wrap">
                            <div class="flex items-center gap-1.5 flex-wrap">
                                <button
                                    type="button"
                                    wire:click="setSupplierScope('curated')"
                                    class="px-3 py-2 min-h-[40px] rounded-xl text-xs font-bold transition-colors inline-flex items-center gap-1.5 cursor-pointer {{ $supplierScope === 'curated' ? 'bg-up-primary text-white shadow-sm' : 'text-up-text-secondary hover:text-up-text hover:bg-up-bg-hover' }}"
                                >
                                    <svg class="w-4 h-4 shrink-0" fill="none" stroke="currentColor" stroke-width="1.75" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M19 21V5a2 2 0 00-2-2H7a2 2 0 00-2 2v16m14 0h2m-2 0h-5m-9 0H3m2 0h5M9 7h1m-1 4h1m4-4h1m-1 4h1m-5 10v-5a1 1 0 011-1h2a1 1 0 011 1v5m-4 0h4"/></svg>
                                    <span>Produk Supplier: <strong>{{ $curatedSupplier->nama }}</strong></span>
                                    <span class="text-[11px] px-1.5 py-0.5 rounded-full tabular-nums {{ $supplierScope === 'curated' ? 'bg-white/20 text-white' : 'bg-up-bg-surface text-up-text-secondary border border-up-border' }}">
                                        {{ $curatedProductCount }}
                                    </span>
                                </button>

                                <button
                                    type="button"
                                    wire:click="setSupplierScope('all')"
                                    class="px-3 py-2 min-h-[40px] rounded-xl text-xs font-bold transition-colors inline-flex items-center gap-1.5 cursor-pointer {{ $supplierScope === 'all' ? 'bg-up-primary text-white shadow-sm' : 'text-up-text-secondary hover:text-up-text hover:bg-up-bg-hover' }}"
                                >
                                    <svg class="w-4 h-4 shrink-0" fill="none" stroke="currentColor" stroke-width="1.75" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M21 12a9 9 0 01-9 9m9-9a9 9 0 00-9-9m9 9H3m9 9a9 9 0 01-9-9m9 9c1.657 0 3-4.03 3-9s-1.343-9-3-9m0 18c-1.657 0-3-4.03-3-9s1.343-9 3-9m-9 9a9 9 0 019-9"/></svg>
                                    <span>Semua Produk (Lintas Supplier)</span>
                                </button>
                            </div>

                            @if($supplierScope === 'curated')
                                <span class="text-[11px] text-up-mint font-medium px-2.5 py-1 rounded-lg bg-up-mint/10 border border-up-mint/25 inline-flex items-center gap-1">
                                    <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" stroke-width="2.2" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M5 13l4 4L19 7"/></svg>
                                    <span>Terkurasi</span>
                                </span>
                            @else
                                <span class="text-[11px] text-up-amber font-medium px-2.5 py-1 rounded-lg bg-amber-500/10 border border-amber-500/25 inline-flex items-center gap-1">
                                    <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z"/></svg>
                                    <span>Semua Supplier</span>
                                </span>
                            @endif
                        </div>
                    @endif

                    <div class="flex items-center gap-2">
                        <div class="relative flex-1">
                            <div class="pointer-events-none absolute inset-y-0 left-0 flex items-center pl-3.5 text-up-text-muted">
                                <svg class="h-4 w-4" viewBox="0 0 20 20" fill="currentColor" aria-hidden="true">
                                    <path fill-rule="evenodd" d="M9 3.5a5.5 5.5 0 100 11 5.5 5.5 0 000-11zM2 9a7 7 0 1112.452 4.391l3.328 3.329a.75.75 0 11-1.06 1.06l-3.329-3.328A7 7 0 012 9z" clip-rule="evenodd" />
                                </svg>
                            </div>
                            <input
                                type="text"
                                wire:model.live.debounce.250ms="search"
                                wire:keydown.enter="scanBarcodeDirect($event.target.value)"
                                class="w-full pl-10 pr-11 py-2.5 rounded-xl text-base sm:text-sm text-up-text bg-up-bg-muted border border-up-border placeholder:text-up-text-muted min-h-[44px] focus:outline-none focus:border-up-primary focus:ring-2 focus:ring-up-primary/20"
                                placeholder="Ketik nama, barcode, SKU, tipe HP, atau scan..."
                                autofocus
                            >
                            @if(!empty($search))
                                <button
                                    type="button"
                                    wire:click="$set('search', '')"
                                    class="absolute inset-y-0 right-0 px-3 flex items-center text-up-text-muted hover:text-up-text cursor-pointer"
                                    aria-label="Hapus pencarian"
                                >
                                    <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12"/></svg>
                                </button>
                            @endif
                        </div>

                        <button
                            type="button"
                            x-data="{}"
                            @click="if (window.uteBarcode && window.uteBarcode.openCameraScanner) {
                                window.uteBarcode.openCameraScanner({
                                    title: 'Scan Barcode Produk',
                                    continuous: false,
                                    onScan: (code) => { $wire.scanBarcodeDirect(code); }
                                });
                            } else {
                                alert('Modul kamera scanner sedang memuat...');
                            }"
                            class="px-3.5 py-2.5 rounded-xl bg-up-primary/15 hover:bg-up-primary/25 border border-up-primary/30 text-up-primary text-xs font-bold min-h-[44px] inline-flex items-center gap-1.5 cursor-pointer shrink-0 transition-[background-color,transform] active:scale-95"
                            title="Buka Kamera untuk Scan Barcode"
                        >
                            <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="1.75" viewBox="0 0 24 24" aria-hidden="true">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M12 4v1m6 11h2m-6 0h-2v4m0-11v3m0 0h.01M12 12h4.01M16 20h4M4 12h4m12 0h.01M5 8h2a1 1 0 001-1V5a1 1 0 00-1-1H5a1 1 0 00-1 1v2a1 1 0 001 1zm12 0h2a1 1 0 001-1V5a1 1 0 00-1-1h-2a1 1 0 00-1 1v2a1 1 0 001 1zM5 20h2a1 1 0 001-1v-2a1 1 0 00-1-1H5a1 1 0 00-1 1v2a1 1 0 001 1z" />
                            </svg>
                            <span class="hidden sm:inline">Scan</span>
                        </button>
                    </div>

                    <div wire:loading wire:target="search, scanBarcodeDirect" class="text-[11px] text-up-primary flex items-center gap-1.5 font-medium">
                        <svg class="w-3.5 h-3.5 animate-spin" fill="none" viewBox="0 0 24 24" aria-hidden="true">
                            <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle>
                            <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4zm2 5.291A7.962 7.962 0 014 12H0c0 3.042 1.135 5.824 3 7.938l3-2.647z"></path>
                        </svg>
                        <span>Mencari katalog produk...</span>
                    </div>

                    {{-- Filter Bar Dinamis --}}
                    @if(collect($visibleFilters)->contains(true))
                        @php
                            $modalKategoriFilterOptions = [];
                            foreach ($kategoriList as $parent) {
                                $modalKategoriFilterOptions[] = [
                                    'value' => (string) $parent->id,
                                    'label' => $parent->nama,
                                    'display_label' => $parent->nama,
                                    'level' => 0,
                                    'is_parent' => true,
                                ];
                                foreach ($parent->children as $child) {
                                    $hasGrand = !empty($child->children) && $child->children->isNotEmpty();
                                    $modalKategoriFilterOptions[] = [
                                        'value' => (string) $child->id,
                                        'label' => $child->nama,
                                        'display_label' => $parent->nama . ' → ' . $child->nama,
                                        'level' => 1,
                                        'is_child' => true,
                                        'is_parent' => $hasGrand,
                                    ];
                                    if ($hasGrand) {
                                        foreach ($child->children as $grandchild) {
                                            $modalKategoriFilterOptions[] = [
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

                            $modalBrandOptions = [];
                            foreach ($brandList as $b) {
                                $modalBrandOptions[] = [
                                    'value' => (string) $b->id,
                                    'label' => $b->nama,
                                ];
                            }

                            $modalTipeHpOptions = [];
                            if (empty($filterBrandKompatibel)) {
                                foreach ($tipeHpList->groupBy('merk') as $merk => $tipes) {
                                    foreach ($tipes as $th) {
                                        $modalTipeHpOptions[] = [
                                            'value' => (string) $th->id,
                                            'label' => $th->nama_tampilan,
                                            'group' => (string) $merk,
                                        ];
                                    }
                                }
                            } else {
                                foreach ($tipeHpList as $th) {
                                    $modalTipeHpOptions[] = [
                                        'value' => (string) $th->id,
                                        'label' => $th->nama_tampilan,
                                        'group' => (string) $th->merk,
                                    ];
                                }
                            }

                            $groupedMkModal = \App\Modules\Wms\Models\TipeHp::groupModelsByBrand($modelKompatibelList, $filterBrandKompatibel ?: null);
                            $modalModelKompatibelOptions = [];
                            if (empty($filterBrandKompatibel) && count($groupedMkModal) > 1) {
                                foreach ($groupedMkModal as $brandName => $models) {
                                    foreach ($models as $mk) {
                                        $modalModelKompatibelOptions[] = [
                                            'value' => (string) $mk,
                                            'label' => \App\Modules\Wms\Models\TipeHp::resolveLabelForModel($mk, $brandName),
                                            'group' => $brandName,
                                        ];
                                    }
                                }
                            } else {
                                foreach ($modelKompatibelList as $mk) {
                                    $modalModelKompatibelOptions[] = [
                                        'value' => (string) $mk,
                                        'label' => \App\Modules\Wms\Models\TipeHp::resolveLabelForModel($mk, $filterBrandKompatibel ?? null),
                                        'group' => $filterBrandKompatibel ?: null,
                                    ];
                                }
                            }
                        @endphp
                        <div class="flex items-center gap-2 flex-wrap pt-1">
                            @if($visibleFilters['kategori'])
                                <div class="w-40 sm:w-44">
                                    <x-ui.searchable-select
                                        model="filterKategoriId"
                                        :options="$modalKategoriFilterOptions"
                                        placeholder="Semua Kategori"
                                        searchPlaceholder="Cari kategori..."
                                    />
                                </div>
                            @endif

                            @if($visibleFilters['brand'])
                                <div class="w-36 sm:w-40">
                                    <x-ui.searchable-select
                                        model="filterBrandId"
                                        :options="$modalBrandOptions"
                                        placeholder="Semua Brand"
                                        searchPlaceholder="Cari brand..."
                                    />
                                </div>
                            @endif

                            @if($visibleFilters['kualitas'])
                                <div class="relative inline-flex items-center w-36 sm:w-40">
                                    <select wire:model.live="filterKualitasId" class="w-full px-3 py-2 min-h-[40px] {{ $filterKualitasId ? 'pr-8' : '' }} rounded-xl text-base sm:text-xs text-up-text bg-up-bg-muted border border-up-border">
                                        <option value="">Semua Kualitas</option>
                                        @foreach($kualitasList as $k)
                                            <option value="{{ $k->id }}">{{ $k->nama }}{{ $k->brand_id ? ' ('.$k->brand?->nama.')' : '' }}</option>
                                        @endforeach
                                    </select>
                                    @if($filterKualitasId)
                                        <button type="button" wire:click="$set('filterKualitasId', null)" class="absolute right-2 text-up-text-muted hover:text-up-red p-1 rounded cursor-pointer" title="Reset Kualitas" aria-label="Reset Kualitas">
                                            <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12"/></svg>
                                        </button>
                                    @endif
                                </div>
                            @endif

                            @if($visibleFilters['tipe_hp'])
                                <div class="w-44 sm:w-52">
                                    <x-ui.searchable-select
                                        model="filterTipeHpId"
                                        :options="$modalTipeHpOptions"
                                        placeholder="Semua Tipe HP"
                                        searchPlaceholder="Cari tipe HP..."
                                    />
                                </div>
                            @endif

                            @if($visibleFilters['brand_kompatibel'])
                                <div class="w-40 sm:w-44">
                                    <x-ui.searchable-select
                                        model="filterBrandKompatibel"
                                        :options="$brandKompatibelList"
                                        placeholder="Brand Kompatibel"
                                        searchPlaceholder="Cari merk HP..."
                                    />
                                </div>
                            @endif

                            @if($visibleFilters['model_kompatibel'])
                                <div class="w-40 sm:w-48">
                                    <x-ui.searchable-select
                                        model="filterModelKompatibel"
                                        :options="$modalModelKompatibelOptions"
                                        placeholder="{{ $filterBrandKompatibel ? 'Semua Tipe '.$filterBrandKompatibel : 'Model Kompatibel' }}"
                                        searchPlaceholder="Cari model HP..."
                                    />
                                </div>
                            @endif

                            @if($visibleFilters['kondisi'])
                                <div class="relative inline-flex items-center w-32 sm:w-36">
                                    <select wire:model.live="filterKondisi" class="w-full px-3 py-2 min-h-[40px] {{ $filterKondisi ? 'pr-8' : '' }} rounded-xl text-base sm:text-xs text-up-text bg-up-bg-muted border border-up-border">
                                        <option value="">Semua Kondisi</option>
                                        @foreach($kondisiList as $kd)
                                            <option value="{{ $kd['kode'] }}">{{ $kd['nama'] }}</option>
                                        @endforeach
                                    </select>
                                    @if($filterKondisi)
                                        <button type="button" wire:click="$set('filterKondisi', null)" class="absolute right-2 text-up-text-muted hover:text-up-red p-1 rounded cursor-pointer" title="Reset Kondisi" aria-label="Reset Kondisi">
                                            <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12"/></svg>
                                        </button>
                                    @endif
                                </div>
                            @endif

                            @if($visibleFilters['satuan'])
                                <div class="relative inline-flex items-center w-32 sm:w-36">
                                    <select wire:model.live="filterSatuan" class="w-full px-3 py-2 min-h-[40px] {{ $filterSatuan ? 'pr-8' : '' }} rounded-xl text-base sm:text-xs text-up-text bg-up-bg-muted border border-up-border">
                                        <option value="">Semua Satuan</option>
                                        @foreach($satuanList as $su)
                                            <option value="{{ $su->kode }}">{{ $su->nama }} ({{ $su->kode }})</option>
                                        @endforeach
                                    </select>
                                    @if($filterSatuan)
                                        <button type="button" wire:click="$set('filterSatuan', null)" class="absolute right-2 text-up-text-muted hover:text-up-red p-1 rounded cursor-pointer" title="Reset Satuan" aria-label="Reset Satuan">
                                            <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12"/></svg>
                                        </button>
                                    @endif
                                </div>
                            @endif

                            @if($visibleFilters['abc_class'])
                                <div class="relative inline-flex items-center w-28 sm:w-32">
                                    <select wire:model.live="filterAbcClass" class="w-full px-3 py-2 min-h-[40px] {{ $filterAbcClass ? 'pr-8' : '' }} rounded-xl text-base sm:text-xs text-up-text bg-up-bg-muted border border-up-border">
                                        <option value="">Kelas ABC</option>
                                        <option value="A">Kelas A</option>
                                        <option value="B">Kelas B</option>
                                        <option value="C">Kelas C</option>
                                    </select>
                                    @if($filterAbcClass)
                                        <button type="button" wire:click="$set('filterAbcClass', null)" class="absolute right-2 text-up-text-muted hover:text-up-red p-1 rounded cursor-pointer" title="Reset Kelas ABC" aria-label="Reset Kelas ABC">
                                            <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12"/></svg>
                                        </button>
                                    @endif
                                </div>
                            @endif

                            @if($visibleFilters['stok'])
                                <div class="relative inline-flex items-center">
                                    <select wire:model.live="filterStokStatus" class="px-3 py-2 min-h-[40px] {{ $filterStokStatus !== 'semua' ? 'pr-8' : '' }} rounded-xl text-base sm:text-xs text-up-text bg-up-bg-muted border border-up-border" title="Ketersediaan Stok">
                                        <option value="semua">Semua Stok</option>
                                        <option value="ready">Ready Stok (&gt; 0)</option>
                                        <option value="menipis">Stok Menipis (&le; Min)</option>
                                        <option value="habis">Stok Habis (0)</option>
                                    </select>
                                    @if($filterStokStatus !== 'semua')
                                        <button type="button" wire:click="$set('filterStokStatus', 'semua')" class="absolute right-2 text-up-text-muted hover:text-up-red p-1 rounded cursor-pointer" title="Reset Stok" aria-label="Reset Stok">
                                            <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12"/></svg>
                                        </button>
                                    @endif
                                </div>
                            @endif
                        </div>
                    @endif
                </div>

                {{-- Product List --}}
                <div class="flex-1 overflow-y-auto px-4 sm:px-6 pb-4 space-y-1.5 min-h-[200px] max-h-96">
                    @if($products->isEmpty())
                        <div class="py-8">
                            <x-ui.empty-state
                                title="Tidak ada produk ditemukan"
                                description="Coba kata kunci lain atau sesuaikan filter pencarian produk Anda."
                            >
                                @if($context === 'po' && $curatedSupplier && $supplierScope === 'curated')
                                    <button type="button" wire:click="setSupplierScope('all')" class="mt-2 px-4 py-2.5 min-h-[44px] rounded-xl bg-up-primary/15 hover:bg-up-primary text-up-primary hover:text-white text-xs font-bold border border-up-primary/30 transition-colors cursor-pointer inline-flex items-center gap-1.5">
                                        <svg class="w-4 h-4 shrink-0" fill="none" stroke="currentColor" stroke-width="1.75" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M21 12a9 9 0 01-9 9m9-9a9 9 0 00-9-9m9 9H3m9 9a9 9 0 01-9-9m9 9c1.657 0 3-4.03 3-9s-1.343-9-3-9m0 18c-1.657 0-3-4.03-3-9s1.343-9 3-9m-9 9a9 9 0 019-9"/></svg>
                                        <span>Cari di Semua Produk (Lintas Supplier)</span>
                                    </button>
                                @endif
                            </x-ui.empty-state>
                        </div>
                    @else
                        <div class="divide-y divide-up-border">
                            @foreach($products as $product)
                                @php
                                    $sku = $product->skuVariants->first()?->sku;
                                    $barcode = $product->barcode ?: $product->skuVariants->first()?->barcode;
                                    $stokTotal = (int) ($product->total_stok ?? 0);
                                    $modalKompatibel = $product->daftar_kompatibel;
                                @endphp
                                <div
                                    class="flex flex-col sm:flex-row sm:items-center justify-between gap-3 py-3 px-3 rounded-2xl hover:bg-up-bg-hover border border-transparent hover:border-up-border cursor-pointer transition-colors group"
                                    wire:click="pilihProduk({{ $product->id }})"
                                >
                                    <div class="min-w-0 flex-1">
                                        <p class="text-xs sm:text-sm font-semibold text-up-text group-hover:text-up-primary transition-colors">
                                            {{ $product->nama }}
                                        </p>
                                        <div class="mt-1.5 flex flex-wrap items-center gap-1.5 text-xs text-up-text-secondary">
                                            @if($barcode)
                                                <span class="inline-flex items-center rounded-md bg-up-bg-muted px-2 py-0.5 text-[11px] font-mono text-up-text">
                                                    {{ $barcode }}
                                                </span>
                                            @endif
                                            @if($sku)
                                                <span class="inline-flex items-center rounded-md bg-up-primary/15 text-up-primary border border-up-primary/25 px-2 py-0.5 text-[11px] font-mono font-bold">
                                                    {{ $sku }}
                                                </span>
                                            @endif
                                            @if($product->brand)
                                                <span class="inline-flex items-center rounded-md bg-up-bg-muted px-2 py-0.5 text-[11px] text-up-text-secondary">
                                                    {{ $product->brand->nama }}
                                                </span>
                                            @endif
                                            @if($product->kategoriRelasi)
                                                <span class="inline-flex items-center rounded-md bg-up-bg-muted px-2 py-0.5 text-[11px] text-up-text-muted">
                                                    {{ $product->kategoriRelasi->nama }}
                                                </span>
                                            @endif
                                            @if($product->kualitas)
                                                <span class="inline-flex items-center rounded-md bg-amber-500/10 text-up-amber border border-amber-500/25 px-2 py-0.5 text-[11px]">
                                                    {{ $product->kualitas->nama }}
                                                </span>
                                            @endif
                                            @if($product->supplier)
                                                @if($curatedSupplierId && $product->supplier_id === $curatedSupplierId)
                                                    <span class="inline-flex items-center gap-1 rounded-md bg-up-mint/15 text-up-mint border border-up-mint/30 px-2 py-0.5 text-[11px] font-semibold" title="Default Supplier: {{ $product->supplier->nama }}">
                                                        <svg class="w-3 h-3 shrink-0" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M19 21V5a2 2 0 00-2-2H7a2 2 0 00-2 2v16"/></svg>
                                                        <span>{{ $product->supplier->nama }}</span>
                                                    </span>
                                                @else
                                                    <span class="inline-flex items-center gap-1 rounded-md bg-up-bg-muted text-up-text-secondary border border-up-border px-2 py-0.5 text-[11px]" title="Default Supplier: {{ $product->supplier->nama }}">
                                                        <svg class="w-3 h-3 shrink-0" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M19 21V5a2 2 0 00-2-2H7a2 2 0 00-2 2v16"/></svg>
                                                        <span>{{ $product->supplier->nama }}</span>
                                                    </span>
                                                @endif
                                            @endif
                                            @if($product->satuanKonversi && $product->satuanKonversi->isNotEmpty())
                                                <span class="inline-flex items-center rounded-md bg-up-primary/10 text-up-primary border border-up-primary/25 px-2 py-0.5 text-[11px]" title="{{ $product->satuanKonversi->map(fn($sk) => $sk->keterangan_konversi)->join(' | ') }}">
                                                    +{{ $product->satuanKonversi->count() }} Satuan
                                                </span>
                                            @endif
                                            @if($modalKompatibel->isNotEmpty())
                                                <span class="inline-flex items-center gap-1 rounded-md bg-up-primary/10 text-up-primary border border-up-primary/25 px-2 py-0.5 text-[11px]" title="{{ $modalKompatibel->join(', ') }}">
                                                    <svg class="w-3 h-3 shrink-0" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M12 18h.01M8 21h8a2 2 0 002-2V5a2 2 0 00-2-2H8a2 2 0 00-2 2v14a2 2 0 002 2z"/></svg>
                                                    <span>{{ $modalKompatibel->take(3)->join(', ') }}{{ $modalKompatibel->count() > 3 ? ' (+'.($modalKompatibel->count() - 3).')' : '' }}</span>
                                                </span>
                                            @endif
                                        </div>
                                    </div>
                                    <div class="flex items-center justify-between sm:justify-end gap-3 shrink-0 pt-2 sm:pt-0 border-t sm:border-t-0 border-up-border">
                                        <div class="text-left sm:text-right">
                                            <p class="text-xs sm:text-sm font-bold text-up-text font-mono tabular-nums">
                                                Rp {{ number_format($product->harga_beli, 0, ',', '.') }}
                                            </p>
                                            <p class="text-[11px] {{ $stokTotal > 0 ? 'text-up-mint font-semibold' : 'text-up-red font-medium' }} tabular-nums">
                                                Stok: {{ $stokTotal }} unit
                                            </p>
                                        </div>
                                        <button
                                            type="button"
                                            wire:click.stop="pilihProduk({{ $product->id }})"
                                            class="px-3.5 py-2 rounded-xl bg-up-primary/15 hover:bg-up-primary text-up-primary hover:text-white border border-up-primary/30 text-xs font-bold transition-colors min-h-[44px] sm:min-h-[38px] inline-flex items-center justify-center cursor-pointer active:scale-95"
                                        >
                                            + Pilih
                                        </button>
                                    </div>
                                </div>
                            @endforeach
                        </div>
                    @endif
                </div>

                @if($products->hasPages())
                    <div class="px-5 sm:px-6 py-3 border-t border-up-border shrink-0">
                        {{ $products->links() }}
                    </div>
                @endif

                <div class="bg-up-bg-muted border-t border-up-border px-5 sm:px-6 py-3.5 flex justify-between items-center shrink-0">
                    <span class="text-xs text-up-text-muted">
                        Preferensi filter tersimpan otomatis per akun.
                    </span>
                    <button
                        type="button"
                        wire:click="closeModal"
                        @click="show = false"
                        class="px-5 py-2.5 rounded-xl bg-up-bg-surface hover:bg-up-bg-hover text-up-text border border-up-border font-semibold text-xs cursor-pointer min-h-[44px] transition-colors active:scale-[0.97]"
                    >
                        Tutup
                    </button>
                </div>
                @endif
            </div>
        </div>
    </div>
@endif
</div>
