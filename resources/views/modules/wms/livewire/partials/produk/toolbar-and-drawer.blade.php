@php
    $activeFilterChips = [];
    if (! empty($produkSearch)) {
        $activeFilterChips[] = ['key' => 'search', 'label' => 'Cari: ' . $produkSearch];
    }
    if (! empty($filterSku)) {
        $activeFilterChips[] = ['key' => 'sku', 'label' => 'SKU: ' . $filterSku];
    }
    if (! empty($filterKategoriId)) {
        $katLabel = collect($kategoriFilterOptions ?? [])->firstWhere('id', $filterKategoriId)['label'] ?? 'Kategori #' . $filterKategoriId;
        $activeFilterChips[] = ['key' => 'kategori', 'label' => trim($katLabel)];
    }
    if (! empty($filterBrandId)) {
        $brandLabel = collect($brandFilterOptions ?? [])->firstWhere('id', $filterBrandId)['label'] ?? 'Brand #' . $filterBrandId;
        $activeFilterChips[] = ['key' => 'brand', 'label' => 'Brand: ' . $brandLabel];
    }
    if (! empty($filterKualitasId)) {
        $kualLabel = $kualitasList->firstWhere('id', $filterKualitasId)?->nama ?? ('Kualitas #' . $filterKualitasId);
        $activeFilterChips[] = ['key' => 'kualitas', 'label' => 'Kualitas: ' . $kualLabel];
    }
    if (! empty($filterBrandKompatibel)) {
        $activeFilterChips[] = ['key' => 'merk_hp', 'label' => 'Merk HP: ' . $filterBrandKompatibel];
    }
    if (! empty($filterModelKompatibel)) {
        $activeFilterChips[] = ['key' => 'model_kompatibel', 'label' => 'Model HP: ' . $filterModelKompatibel];
    }
    if (! empty($filterSupplierId)) {
        $supLabel = collect($supplierFilterOptions ?? [])->firstWhere('id', $filterSupplierId)['label'] ?? 'Supplier #' . $filterSupplierId;
        $activeFilterChips[] = ['key' => 'supplier', 'label' => 'Supplier: ' . $supLabel];
    }
    if (! empty($filterGudangId)) {
        $gdLabel = $gudangsCabang->firstWhere('id', $filterGudangId)?->nama ?? ('Gudang #' . $filterGudangId);
        $activeFilterChips[] = ['key' => 'gudang', 'label' => 'Gudang: ' . $gdLabel];
    }
    if (! empty($filterMinHarga) || ! empty($filterMaxHarga) || ($filterTierHarga ?? 'retail') !== 'retail') {
        $activeFilterChips[] = ['key' => 'harga', 'label' => 'Harga/Tier: ' . ($labelTierAktif ?? 'Retail')];
    }
    if (! empty($filterMinHargaBeli) || ! empty($filterMaxHargaBeli)) {
        $activeFilterChips[] = ['key' => 'harga_beli', 'label' => 'Rentang HPP'];
    }
    if (($filterStokStatus ?? 'semua') !== 'semua' || ! empty($filterHanyaReadyStok)) {
        $stokText = ! empty($filterHanyaReadyStok) ? 'Hanya Ready' : match ($filterStokStatus) {
            'menipis' => 'Stok Menipis',
            'habis' => 'Stok Habis',
            'tersedia' => 'Stok Tersedia',
            default => 'Filter Stok',
        };
        $activeFilterChips[] = ['key' => 'stok', 'label' => $stokText];
    }
    if (! empty($filterAbcClass)) {
        $activeFilterChips[] = ['key' => 'abc_class', 'label' => 'Kelas ' . $filterAbcClass];
    }
    if (! empty($filterKondisi)) {
        $activeFilterChips[] = ['key' => 'kondisi', 'label' => 'Kondisi: ' . ucfirst($filterKondisi)];
    }
    if (! empty($filterSatuan)) {
        $activeFilterChips[] = ['key' => 'satuan', 'label' => 'Satuan: ' . strtoupper($filterSatuan)];
    }
    if (($filterStatusAktif ?? 'semua') !== 'semua') {
        $activeFilterChips[] = ['key' => 'status', 'label' => 'Status: ' . ucfirst($filterStatusAktif)];
    }
@endphp

<div class="ui-v2 rounded-2xl bg-up-bg-surface border border-up-border p-3.5 sm:p-4 space-y-3" x-data="{ filterDrawerOpen: false }">
    {{-- Toolbar Pencarian, Filter Drawer Trigger, Sort & View Mode --}}
    <div class="flex flex-col lg:flex-row lg:items-center gap-2.5">
        <div class="flex-1 min-w-0">
            <x-ui.barcode-scan-input
                model="produkSearch"
                placeholder="Cari atau scan barcode produk, nama, SKU, brand, tipe HP..."
                scanTitle="Scan Barcode Produk"
                inputId="wms-produk-search"
            />
        </div>

        <div class="flex flex-wrap items-center gap-2">
            {{-- Trigger Filter Lanjutan Drawer --}}
            <button
                type="button"
                @click="filterDrawerOpen = true"
                class="inline-flex items-center justify-center gap-2 min-h-[44px] sm:min-h-[38px] px-3.5 rounded-xl border text-xs font-semibold transition-[background-color,border-color,color] duration-150 cursor-pointer {{ count($activeFilterChips) > 0 ? 'bg-up-primary/10 border-up-primary/30 text-up-primary' : 'bg-up-bg-muted border-up-border text-up-text hover:bg-up-bg-hover' }}"
            >
                <svg class="w-4 h-4 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.75" aria-hidden="true">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M3 4a1 1 0 011-1h16a1 1 0 011 1v2.586a1 1 0 01-.293.707l-6.414 6.414a1 1 0 00-.293.707V17l-4 4v-6.586a1 1 0 00-.293-.707L3.293 7.293A1 1 0 013 6.586V4z" />
                </svg>
                <span>Filter Lanjutan</span>
                @if(count($activeFilterChips) > 0)
                    <span class="px-1.5 py-0.5 rounded-full bg-up-primary text-white text-[11px] font-bold tabular-nums leading-none">
                        {{ count($activeFilterChips) }}
                    </span>
                @endif
            </button>

            {{-- Toggle Cepat: Hanya Ready --}}
            <button
                type="button"
                wire:click="$toggle('filterHanyaReadyStok')"
                class="inline-flex items-center gap-1.5 min-h-[44px] sm:min-h-[38px] px-3 rounded-xl border text-xs font-semibold transition-[background-color,border-color,color] duration-150 cursor-pointer {{ $filterHanyaReadyStok ? 'bg-up-mint/15 border-up-mint/40 text-up-mint' : 'bg-up-bg-muted border-up-border text-up-text-secondary hover:text-up-text hover:bg-up-bg-hover' }}"
            >
                <span class="w-2 h-2 rounded-full {{ $filterHanyaReadyStok ? 'bg-up-mint' : 'bg-up-text-muted' }}"></span>
                <span>Hanya Ready</span>
            </button>

            {{-- Pengaturan Kolom --}}
            <button
                type="button"
                wire:click="$toggle('showColumnSettings')"
                class="inline-flex items-center gap-1.5 min-h-[44px] sm:min-h-[38px] px-3 rounded-xl border text-xs font-semibold transition-[background-color,border-color,color] duration-150 cursor-pointer {{ $showColumnSettings ? 'bg-up-primary/10 border-up-primary/30 text-up-primary' : 'bg-up-bg-muted border-up-border text-up-text-secondary hover:text-up-text hover:bg-up-bg-hover' }}"
            >
                <svg class="w-4 h-4 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.75" aria-hidden="true">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M9 17V7m0 10a2 2 0 01-2 2H5a2 2 0 01-2-2V7a2 2 0 012-2h2a2 2 0 012 2m0 10a2 2 0 002 2h2a2 2 0 002-2M9 7a2 2 0 012-2h2a2 2 0 012 2m0 10V7m0 10a2 2 0 002 2h2a2 2 0 002-2V7a2 2 0 00-2-2h-2a2 2 0 00-2 2" />
                </svg>
                <span>Kolom</span>
            </button>

            {{-- Sort Preset --}}
            <select
                wire:model.live="sortPreset"
                aria-label="Urutan Produk"
                class="min-h-[44px] sm:min-h-[38px] px-3 py-2 rounded-xl bg-up-bg-muted border border-up-border text-base sm:text-xs font-medium text-up-text focus:outline-none focus-visible:ring-2 focus-visible:ring-up-primary"
            >
                <option value="terbaru">Urutkan: Terbaru</option>
                <option value="nama_asc">Nama A - Z</option>
                <option value="nama_desc">Nama Z - A</option>
                <option value="harga_jual_asc">Harga Jual Terendah</option>
                <option value="harga_jual_desc">Harga Jual Tertinggi</option>
                @if(canSeeField('harga_beli'))
                    <option value="harga_beli_asc">Harga Beli Terendah</option>
                    <option value="harga_beli_desc">Harga Beli Tertinggi</option>
                @endif
                <option value="stok_asc">Stok Paling Sedikit</option>
                <option value="stok_desc">Stok Terbanyak</option>
            </select>

            {{-- Per Page --}}
            <select
                wire:model.live="perPage"
                aria-label="Jumlah per halaman"
                class="min-h-[44px] sm:min-h-[38px] px-2.5 py-2 rounded-xl bg-up-bg-muted border border-up-border text-base sm:text-xs font-medium tabular-nums text-up-text focus:outline-none focus-visible:ring-2 focus-visible:ring-up-primary"
            >
                <option value="20">20 / hal</option>
                <option value="50">50 / hal</option>
                <option value="100">100 / hal</option>
            </select>

            {{-- Switcher Table vs Grid --}}
            <div class="inline-flex items-center p-1 rounded-xl bg-up-bg-muted border border-up-border">
                <button
                    type="button"
                    @click="setWmsView('table')"
                    :class="wmsViewMode === 'table' ? 'bg-up-primary text-white shadow-sm' : 'text-up-text-secondary hover:text-up-text'"
                    class="min-h-[36px] px-2.5 rounded-lg text-xs font-semibold flex items-center gap-1.5 transition-[background-color,color] duration-150 cursor-pointer"
                    title="Tampilan Tabel"
                >
                    <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.75" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M3 10h18M3 14h18m-9-4v8m-7 0h14a2 2 0 002-2V8a2 2 0 00-2-2H5a2 2 0 00-2 2v8a2 2 0 002 2z" />
                    </svg>
                    <span class="hidden sm:inline">Tabel</span>
                </button>
                <button
                    type="button"
                    @click="setWmsView('grid')"
                    :class="wmsViewMode === 'grid' ? 'bg-up-primary text-white shadow-sm' : 'text-up-text-secondary hover:text-up-text'"
                    class="min-h-[36px] px-2.5 rounded-lg text-xs font-semibold flex items-center gap-1.5 transition-[background-color,color] duration-150 cursor-pointer"
                    title="Tampilan Grid"
                >
                    <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.75" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M4 6a2 2 0 012-2h2a2 2 0 012 2v2a2 2 0 01-2 2H6a2 2 0 01-2-2V6zm10 0a2 2 0 012-2h2a2 2 0 012 2v2a2 2 0 01-2 2h-2a2 2 0 01-2-2V6zM4 16a2 2 0 012-2h2a2 2 0 012 2v2a2 2 0 01-2 2H6a2 2 0 01-2-2v-2zm10 0a2 2 0 012-2h2a2 2 0 012 2v2a2 2 0 01-2 2h-2a2 2 0 01-2-2v-2z" />
                    </svg>
                    <span class="hidden sm:inline">Grid</span>
                </button>
            </div>
        </div>
    </div>

    {{-- Baris Filter Cepat Ringkas + Info Total --}}
    <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-2.5">
        <div>
            <x-ui.searchable-select
                model="filterKategoriId"
                :options="$kategoriFilterOptions"
                placeholder="Semua Kategori"
            />
        </div>
        <div>
            <x-ui.searchable-select
                model="filterBrandId"
                :options="$brandFilterOptions"
                placeholder="Semua Brand Part"
            />
        </div>
        <div>
            <select
                wire:model.live="filterStokStatus"
                aria-label="Filter Status Stok"
                class="w-full min-h-[44px] sm:min-h-[38px] px-3 py-2 rounded-xl bg-up-bg-muted border border-up-border text-base sm:text-xs font-medium text-up-text focus:outline-none focus-visible:ring-2 focus-visible:ring-up-primary"
            >
                <option value="semua">Semua Status Stok</option>
                <option value="tersedia">Stok Tersedia (&gt; Min)</option>
                <option value="menipis">Stok Menipis (&le; Min)</option>
                <option value="habis">Stok Habis (0)</option>
            </select>
        </div>
        <div class="flex items-center justify-between gap-2 px-3 py-2 rounded-xl bg-up-bg-muted border border-up-border text-xs">
            <span class="text-up-text-muted font-medium">Total Produk</span>
            <span class="font-bold tabular-nums text-up-text">{{ number_format($produks->total(), 0, ',', '.') }} produk</span>
        </div>
    </div>

    {{-- Active Filter Chips --}}
    <x-ui.active-filter-chips
        :chips="$activeFilterChips"
        reset-action="resetSingleFilter"
        reset-all-action="resetSemuaFilter"
    />

    {{-- Panel Pengaturan Kolom Tabel --}}
    @if($showColumnSettings)
        <div class="p-3.5 rounded-xl bg-up-bg-muted border border-up-border space-y-3">
            <div class="flex flex-wrap items-center justify-between gap-2 pb-2 border-b border-up-border">
                <div>
                    <h4 class="text-xs font-bold text-up-text">Pengaturan Kolom Tabel</h4>
                    <p class="text-[11px] text-up-text-muted">Atur kolom yang ditampilkan pada tabel produk.</p>
                </div>
                <div class="flex items-center gap-2">
                    <button type="button" wire:click="showAllColumns" class="px-2.5 py-1.5 rounded-lg bg-up-primary/10 hover:bg-up-primary/20 text-up-primary text-[11px] font-semibold cursor-pointer">
                        Tampilkan Semua
                    </button>
                    <button type="button" wire:click="resetColumns" class="px-2.5 py-1.5 rounded-lg bg-up-bg-surface hover:bg-up-bg-hover border border-up-border text-up-text-secondary text-[11px] font-semibold cursor-pointer">
                        Reset Default
                    </button>
                </div>
            </div>

            <div class="flex flex-wrap gap-2">
                @php
                    $kolomLabels = [
                        'kategori' => 'Kategori',
                        'brand' => 'Brand & Kualitas',
                        'kompatibilitas' => 'Kompatibilitas',
                        'supplier' => 'Supplier',
                        'sku' => 'SKU / Barcode',
                        'harga_beli' => 'Harga Beli',
                        'harga_jual' => 'Harga Jual',
                        'stok' => 'Stok Total',
                        'gudang' => 'Lokasi Rak & Gudang',
                        'reorder' => 'Parameter ROP',
                        'spesifikasi' => 'Spesifikasi',
                        'status' => 'Status',
                        'aksi' => 'Aksi',
                    ];
                @endphp
                @foreach($kolomLabels as $colKey => $colLabel)
                    @php
                        $isColActive = $visibleColumns[$colKey] ?? false;
                    @endphp
                    <button
                        type="button"
                        wire:click="toggleColumn('{{ $colKey }}')"
                        class="inline-flex items-center gap-1.5 min-h-[36px] px-3 py-1.5 rounded-lg border text-xs font-semibold transition-[background-color,border-color,color] duration-150 cursor-pointer {{ $isColActive ? 'bg-up-primary/15 border-up-primary/40 text-up-primary' : 'bg-up-bg-surface border-up-border text-up-text-secondary hover:text-up-text' }}"
                    >
                        <span class="w-1.5 h-1.5 rounded-full {{ $isColActive ? 'bg-up-primary' : 'bg-up-text-muted' }}"></span>
                        <span>{{ $colLabel }}</span>
                    </button>
                @endforeach
            </div>

            @if($gudangsCabang->count() > 1)
                <div class="pt-2 border-t border-up-border flex flex-wrap items-center gap-2">
                    <span class="text-[11px] font-semibold text-up-text-muted">Filter Tampilan Gudang:</span>
                    @foreach($gudangsCabang as $gc)
                        @php $isHidden = in_array($gc->id, $hiddenGudangs ?? [], true); @endphp
                        <button
                            type="button"
                            wire:click="toggleGudangVisibility({{ $gc->id }})"
                            class="px-2.5 py-1 rounded-lg border text-[11px] font-semibold cursor-pointer {{ !$isHidden ? 'bg-up-mint/15 border-up-mint/30 text-up-mint' : 'bg-up-bg-surface border-up-border text-up-text-muted line-through' }}"
                        >
                            {{ $gc->nama }}
                        </button>
                    @endforeach
                </div>
            @endif
        </div>
    @endif

    {{-- Panel Preferensi Custom Filter --}}
    @if($showCustomFilterSettings ?? false)
        <div class="p-3.5 rounded-xl bg-up-bg-muted border border-up-border space-y-3">
            <div class="flex flex-wrap items-center justify-between gap-2 pb-2 border-b border-up-border">
                <div>
                    <h4 class="text-xs font-bold text-up-text">Pengaturan Filter Kustom</h4>
                    <p class="text-[11px] text-up-text-muted">Pilih filter yang ingin disimpan pada preferensi akun Anda.</p>
                </div>
                <button type="button" wire:click="resetCustomFilters" class="px-2.5 py-1.5 rounded-lg bg-up-bg-surface hover:bg-up-bg-hover border border-up-border text-up-text-secondary text-[11px] font-semibold cursor-pointer">
                    Reset Default
                </button>
            </div>
            <div class="flex flex-wrap gap-3">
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
                    'harga' => 'Harga',
                    'status' => 'Status Aktif',
                    'tier' => 'Tier Harga',
                    'supplier' => 'Supplier',
                ] as $fk => $fl)
                    <label class="inline-flex items-center gap-1.5 min-h-[36px] text-xs text-up-text cursor-pointer select-none">
                        <input type="checkbox" wire:key="pt-chk-{{ $fk }}-{{ ($visibleFilters[$fk] ?? false) ? '1' : '0' }}" wire:click="toggleFilter('{{ $fk }}')" @checked($visibleFilters[$fk] ?? false) class="rounded border-up-border bg-up-bg-surface text-up-primary focus:ring-up-primary/30">
                        <span>{{ $fl }}</span>
                    </label>
                @endforeach
            </div>
        </div>
    @endif

    {{-- Slide-Over Filter Lanjutan Drawer --}}
    <x-ui.drawer
        name="filterDrawerOpen"
        title="Filter Lanjutan Produk"
        subtitle="Filter berdasarkan SKU, tier harga, gudang, kompatibilitas HP, dan klasifikasi"
        maxWidth="lg"
    >
        <div class="space-y-4">
            {{-- SKU / Barcode & Gudang --}}
            <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                <div>
                    <label class="block text-xs font-semibold text-up-text-secondary mb-1.5">SKU / Barcode Spesifik</label>
                    <input
                        type="text"
                        wire:model.live.debounce.300ms="filterSku"
                        placeholder="Ketik kode SKU atau barcode..."
                        class="w-full px-3 py-2.5 rounded-xl bg-up-bg-muted border border-up-border text-base sm:text-xs font-mono text-up-text focus:outline-none focus-visible:ring-2 focus-visible:ring-up-primary"
                    />
                </div>
                <div>
                    <label class="block text-xs font-semibold text-up-text-secondary mb-1.5">Gudang Cabang</label>
                    <select
                        wire:model.live="filterGudangId"
                        class="w-full px-3 py-2.5 rounded-xl bg-up-bg-muted border border-up-border text-base sm:text-xs font-medium text-up-text focus:outline-none focus-visible:ring-2 focus-visible:ring-up-primary"
                    >
                        <option value="">Semua Gudang</option>
                        @foreach($gudangsCabang as $g)
                            <option value="{{ $g->id }}">{{ $g->nama }}</option>
                        @endforeach
                    </select>
                </div>
            </div>

            {{-- Kompatibilitas HP --}}
            <div class="p-3.5 rounded-xl bg-up-bg-muted border border-up-border space-y-3">
                <h5 class="text-xs font-bold text-up-text">Kompatibilitas Smartphone</h5>
                <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                    <div>
                        <label class="block text-[11px] font-semibold text-up-text-muted mb-1">Merk HP</label>
                        <select
                            wire:model.live="filterBrandKompatibel"
                            class="w-full px-3 py-2 rounded-xl bg-up-bg-surface border border-up-border text-base sm:text-xs font-medium text-up-text focus:outline-none focus-visible:ring-2 focus-visible:ring-up-primary"
                        >
                            <option value="">Semua Merk HP</option>
                            @foreach($brandKompatibelList as $bk)
                                <option value="{{ $bk }}">{{ $bk }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div>
                        <label class="block text-[11px] font-semibold text-up-text-muted mb-1">Tipe / Model HP</label>
                        <select
                            wire:model.live="filterModelKompatibel"
                            class="w-full px-3 py-2 rounded-xl bg-up-bg-surface border border-up-border text-base sm:text-xs font-medium text-up-text focus:outline-none focus-visible:ring-2 focus-visible:ring-up-primary"
                        >
                            <option value="">{{ $filterBrandKompatibel ? 'Semua Tipe ' . $filterBrandKompatibel : 'Semua Tipe HP' }}</option>
                            @foreach($modelKompatibelList as $mk)
                                <option value="{{ $mk }}">{{ \App\Modules\Wms\Models\TipeHp::resolveLabelForModel($mk, $filterBrandKompatibel ?? null) }}</option>
                            @endforeach
                        </select>
                    </div>
                </div>
            </div>

            {{-- Harga & Tier --}}
            <div class="p-3.5 rounded-xl bg-up-bg-muted border border-up-border space-y-3">
                <h5 class="text-xs font-bold text-up-text">Tier &amp; Rentang Harga</h5>
                <div>
                    <label class="block text-[11px] font-semibold text-up-text-muted mb-1">Tier Harga Aktif</label>
                    <select
                        wire:model.live="filterTierHarga"
                        class="w-full px-3 py-2 rounded-xl bg-up-bg-surface border border-up-border text-base sm:text-xs font-medium text-up-text focus:outline-none focus-visible:ring-2 focus-visible:ring-up-primary"
                    >
                        <option value="retail">Retail (Umum)</option>
                        <option value="reseller">Reseller</option>
                        <option value="agen">Agen</option>
                        @foreach($tierMemberships as $tm)
                            <option value="tier_{{ $tm->id }}">CRM: {{ $tm->nama_tier }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="grid grid-cols-2 gap-3">
                    <div>
                        <label class="block text-[11px] font-semibold text-up-text-muted mb-1">Harga Jual Min (Rp)</label>
                        <input type="number" wire:model.live.debounce.400ms="filterMinHarga" placeholder="0" class="w-full px-3 py-2 rounded-xl bg-up-bg-surface border border-up-border text-base sm:text-xs font-mono tabular-nums text-up-text">
                    </div>
                    <div>
                        <label class="block text-[11px] font-semibold text-up-text-muted mb-1">Harga Jual Maks (Rp)</label>
                        <input type="number" wire:model.live.debounce.400ms="filterMaxHarga" placeholder="Tak terbatas" class="w-full px-3 py-2 rounded-xl bg-up-bg-surface border border-up-border text-base sm:text-xs font-mono tabular-nums text-up-text">
                    </div>
                </div>
                @if(canSeeField('harga_beli'))
                    <div class="grid grid-cols-2 gap-3">
                        <div>
                            <label class="block text-[11px] font-semibold text-up-text-muted mb-1">Harga Beli Min (Rp)</label>
                            <input type="number" wire:model.live.debounce.400ms="filterMinHargaBeli" placeholder="0" class="w-full px-3 py-2 rounded-xl bg-up-bg-surface border border-up-border text-base sm:text-xs font-mono tabular-nums text-up-text">
                        </div>
                        <div>
                            <label class="block text-[11px] font-semibold text-up-text-muted mb-1">Harga Beli Maks (Rp)</label>
                            <input type="number" wire:model.live.debounce.400ms="filterMaxHargaBeli" placeholder="Tak terbatas" class="w-full px-3 py-2 rounded-xl bg-up-bg-surface border border-up-border text-base sm:text-xs font-mono tabular-nums text-up-text">
                        </div>
                    </div>
                @endif
            </div>

            {{-- Atribut Kualitas, Supplier, Kondisi, Satuan, ABC, Status --}}
            <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                <div>
                    <label class="block text-xs font-semibold text-up-text-secondary mb-1.5">Kualitas</label>
                    <select wire:model.live="filterKualitasId" class="w-full px-3 py-2.5 rounded-xl bg-up-bg-muted border border-up-border text-base sm:text-xs font-medium text-up-text">
                        <option value="">Semua Kualitas</option>
                        @foreach($kualitasList as $k)
                            <option value="{{ $k->id }}">{{ $k->nama }}{{ $k->brand_id ? ' (' . $k->brand?->nama . ')' : '' }}</option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label class="block text-xs font-semibold text-up-text-secondary mb-1.5">Supplier Utama</label>
                    <select wire:model.live="filterSupplierId" class="w-full px-3 py-2.5 rounded-xl bg-up-bg-muted border border-up-border text-base sm:text-xs font-medium text-up-text">
                        <option value="">Semua Supplier</option>
                        @foreach($suppliers as $sup)
                            <option value="{{ $sup->id }}">{{ $sup->nama }}</option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label class="block text-xs font-semibold text-up-text-secondary mb-1.5">Kondisi Produk</label>
                    <select wire:model.live="filterKondisi" class="w-full px-3 py-2.5 rounded-xl bg-up-bg-muted border border-up-border text-base sm:text-xs font-medium text-up-text">
                        <option value="">Semua Kondisi</option>
                        @foreach($kondisiList as $kd)
                            <option value="{{ $kd['kode'] }}">{{ $kd['nama'] }}</option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label class="block text-xs font-semibold text-up-text-secondary mb-1.5">Satuan Dasar</label>
                    <select wire:model.live="filterSatuan" class="w-full px-3 py-2.5 rounded-xl bg-up-bg-muted border border-up-border text-base sm:text-xs font-medium text-up-text">
                        <option value="">Semua Satuan</option>
                        @foreach($satuanUnits as $su)
                            <option value="{{ $su->kode }}">{{ $su->nama ?? $su->kode }}</option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label class="block text-xs font-semibold text-up-text-secondary mb-1.5">Kelas Pareto ABC</label>
                    <select wire:model.live="filterAbcClass" class="w-full px-3 py-2.5 rounded-xl bg-up-bg-muted border border-up-border text-base sm:text-xs font-medium text-up-text">
                        <option value="">Semua Kelas</option>
                        <option value="A">Kelas A (Fast Moving)</option>
                        <option value="B">Kelas B (Normal)</option>
                        <option value="C">Kelas C (Slow Moving)</option>
                    </select>
                </div>
                <div>
                    <label class="block text-xs font-semibold text-up-text-secondary mb-1.5">Status Keaktifan</label>
                    <select wire:model.live="filterStatusAktif" class="w-full px-3 py-2.5 rounded-xl bg-up-bg-muted border border-up-border text-base sm:text-xs font-medium text-up-text">
                        <option value="semua">Semua Status</option>
                        <option value="aktif">Aktif Saja</option>
                        <option value="nonaktif">Nonaktif Saja</option>
                    </select>
                </div>
            </div>
        </div>

        <x-slot:footer>
            <div class="flex items-center justify-between gap-3 w-full">
                <button
                    type="button"
                    wire:click="resetSemuaFilter"
                    class="min-h-[44px] px-4 py-2 rounded-xl border border-up-red/30 text-up-red hover:bg-up-red/10 text-xs font-semibold cursor-pointer"
                >
                    Reset Semua Filter
                </button>
                <button
                    type="button"
                    @click="filterDrawerOpen = false"
                    class="min-h-[44px] px-5 py-2 rounded-xl bg-up-primary hover:bg-up-primary-dark text-white text-xs font-bold cursor-pointer"
                >
                    Terapkan Filter
                </button>
            </div>
        </x-slot:footer>
    </x-ui.drawer>
</div>
