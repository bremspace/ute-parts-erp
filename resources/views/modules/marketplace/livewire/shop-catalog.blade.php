@push('seo')
    @php
        $modelSlug = !empty($filterHpModel) ? \Illuminate\Support\Str::slug($filterHpModel) : null;
        $canonicalUrl = route('shop');
        if (!empty($filterKategori) && !empty($modelSlug)) {
            $canonicalUrl = route('shop.kategori.model', ['kategori' => $filterKategori, 'hpModel' => $modelSlug]);
        } elseif (!empty($modelSlug)) {
            $canonicalUrl = route('shop.tipe', ['hpModel' => $modelSlug]);
        } elseif (!empty($filterKategori)) {
            $canonicalUrl = route('shop.kategori', ['kategori' => $filterKategori]);
        }

        $formattedModelLabel = !empty($filterHpModel) ? \App\Modules\Wms\Models\TipeHp::resolveLabelForModel($filterHpModel, $filterHpMerk ?: null) : null;
        $seoTitle = $webConfig['seo_title'] ?? ('Katalog Sparepart & Suku Cadang HP — ' . config('app.name', 'UTEParts'));
        $seoDesc = $webConfig['seo_description'] ?? 'Katalog suku cadang dan sparepart handphone terlengkap: LCD Touchscreen, Baterai, Flexible Board, IC Chipset kualitas OEM & Original bergaransi resmi.';
        if (!empty($activeCategoryName) && !empty($formattedModelLabel)) {
            $seoTitle = "Sparepart {$activeCategoryName} {$formattedModelLabel} — " . config('app.name', 'UTEParts');
            $seoDesc = "Jual suku cadang & {$activeCategoryName} untuk {$formattedModelLabel} terlengkap, kualitas teruji dan bergaransi resmi toko.";
        } elseif (!empty($formattedModelLabel)) {
            $seoTitle = "Katalog Suku Cadang & Sparepart {$formattedModelLabel} — " . config('app.name', 'UTEParts');
            $seoDesc = "Koleksi lengkap sparepart HP {$formattedModelLabel}: LCD, baterai, casing, flexibel board bergaransi untuk teknisi dan konsumen.";
        } elseif (!empty($activeCategoryName)) {
            $seoTitle = "Katalog {$activeCategoryName} HP — " . config('app.name', 'UTEParts');
            $seoDesc = "Daftar lengkap {$activeCategoryName} handphone original & OEM bergaransi siap kirim ke seluruh Indonesia.";
        }

        $catalogItemList = [
            '@context' => 'https://schema.org',
            '@type' => 'ItemList',
            'name' => !empty($activeCategoryName) ? "Katalog {$activeCategoryName}" : 'Katalog Sparepart',
            'itemListElement' => [],
        ];
        foreach ($products as $idx => $p) {
            $catalogItemList['itemListElement'][] = [
                '@type' => 'ListItem',
                'position' => $idx + 1,
                'url' => route('shop.detail', $p->slug),
                'name' => $p->nama,
            ];
        }

        $catalogBreadcrumbs = [
            '@context' => 'https://schema.org',
            '@type' => 'BreadcrumbList',
            'itemListElement' => [
                ['@type' => 'ListItem', 'position' => 1, 'name' => 'Beranda', 'item' => url('/')],
                ['@type' => 'ListItem', 'position' => 2, 'name' => 'Katalog Sparepart', 'item' => route('shop')],
            ],
        ];
        $pos = 3;
        if (!empty($activeCategoryName)) {
            $catalogBreadcrumbs['itemListElement'][] = [
                '@type' => 'ListItem',
                'position' => $pos++,
                'name' => $activeCategoryName,
                'item' => route('shop.kategori', ['kategori' => $filterKategori]),
            ];
        }
        if (!empty($filterHpModel)) {
            $catalogBreadcrumbs['itemListElement'][] = [
                '@type' => 'ListItem',
                'position' => $pos++,
                'name' => $formattedModelLabel,
                'item' => !empty($filterKategori)
                    ? route('shop.kategori.model', ['kategori' => $filterKategori, 'hpModel' => $modelSlug])
                    : route('shop.tipe', ['hpModel' => $modelSlug]),
            ];
        }
    @endphp
    <title>{{ $seoTitle }}</title>
    <link rel="canonical" href="{{ $canonicalUrl }}" />
    <meta name="description" content="{{ $seoDesc }}">
    <meta name="keywords" content="{{ $formattedModelLabel ? "{$formattedModelLabel}, sparepart {$formattedModelLabel}, " : '' }}{{ $activeCategoryName ? "{$activeCategoryName}, " : '' }}katalog sparepart hp, lcd touchscreen, baterai handphone, flexible hp, ic power, alat servis hp">
    <meta property="og:type" content="website">
    <meta property="og:title" content="{{ $seoTitle }}">
    <meta property="og:description" content="{{ $seoDesc }}">
    <meta property="og:url" content="{{ $canonicalUrl }}">
    <meta property="og:image" content="{{ asset('icons/icon-512x512.png') }}">
    <script type="application/ld+json">{!! json_encode($catalogItemList, JSON_UNESCAPED_SLASHES | JSON_PRETTY_PRINT) !!}</script>
    <script type="application/ld+json">{!! json_encode($catalogBreadcrumbs, JSON_UNESCAPED_SLASHES | JSON_PRETTY_PRINT) !!}</script>
@endpush

@php
    $hasActiveFilters = !empty($search) || !empty($filterKategori) || !empty($filterBrand) || !empty($filterHpMerk) || !empty($filterHpModel) || !empty($filterKondisi) || !empty($filterKualitas) || !empty($filterStok) || !empty($hargaMax);

    // Precompute once per page: zero DI service calls inside product loop & 1 DOM render
    $customerAuth = auth('customer')->user();
    $pricingSvc = app(\App\Modules\Pos\Services\PricingService::class);
    $webKonsumenSvc = app(\App\Modules\Marketplace\Services\WebKonsumenService::class);
    $catalogItems = [];
    foreach ($products as $p) {
        $stok = (int) ($p->stok_items_sum_jumlah ?? 0);
        $catDisplay = ($p->relationLoaded('kategoriRelasi') ? $p->kategoriRelasi?->nama : null)
            ?? (is_array($p->kategori) ? implode(', ', $p->kategori) : (string) $p->kategori);
        $firstModel = ($p->relationLoaded('tipeHps') && $p->tipeHps->isNotEmpty()) ? $p->tipeHps->first()?->model : null;
        $boxVariant = collect($p->satuanKonversi ?? [])->firstWhere('satuan_kode', 'box');

        $catalogItems[] = [
            'product' => $p,
            'stok' => $stok,
            'price' => $pricingSvc->resolve($p, $customerAuth),
            'stockInfo' => $webKonsumenSvc->formatStockDisplay($stok),
            'thumbImg' => $p->thumbnail_url ?: $p->gambar,
            'catDisplay' => $catDisplay,
            'catVal' => $p->kategori_id ?: $catDisplay,
            'firstModel' => $firstModel,
            'fitSummary' => $p->relationLoaded('tipeHps') ? $p->tipeHps->pluck('model')->take(3)->join(', ') : '',
            'boxHarga' => $boxVariant ? ((float) ($boxVariant->harga_jual ?: 0)) : null,
        ];
    }
@endphp

<div
    class="ui-v2 max-w-7xl mx-auto px-4 sm:px-6 pt-0 pb-3 sm:pt-0 sm:pb-5 lg:py-8 space-y-4 sm:space-y-6 lg:space-y-8"
    x-data="{
        viewMode: ['grid', 'list', 'compact'].includes(localStorage.getItem('ute-shop-view-mode'))
            ? localStorage.getItem('ute-shop-view-mode')
            : 'grid',
        mobileFilterOpen: false,
        suggestionsOpen: false,
        previewImg: null,
        previewNama: '',
        suggestionLoading: false,
        suggestionObserver: null,
        fitExpanded: {},
        toggleFit(key) { this.fitExpanded[key] = !this.fitExpanded[key]; },
        isFitExpanded(key) { return Boolean(this.fitExpanded[key]); },
        initSuggestionScroll() {
            this.$nextTick(() => {
                if (this.suggestionObserver) this.suggestionObserver.disconnect();
                const panel = this.$refs.suggestionPanel;
                const sentinel = this.$refs.suggestionSentinel;
                if (!panel || !sentinel) return;
                this.suggestionObserver = new IntersectionObserver((entries) => {
                    if (entries[0].isIntersecting && document.contains(sentinel)) this.loadMoreSuggestions();
                }, { root: panel, rootMargin: '120px 0px' });
                this.suggestionObserver.observe(sentinel);
            });
        },
        async loadMoreSuggestions() {
            if (this.suggestionLoading) return;
            this.suggestionLoading = true;
            try {
                if (typeof this.$wire.loadMoreSuggestions === 'function') await this.$wire.loadMoreSuggestions();
            } finally {
                setTimeout(() => { this.suggestionLoading = false; }, 500);
            }
        },
        openPreview(url, nama = '') { this.previewImg = url; this.previewNama = nama; },
        closePreview() { this.previewImg = null; this.previewNama = ''; },
        setPreview(data) {
            const d = Array.isArray(data) ? data[0] : data;
            this.openPreview((d && typeof d === 'object') ? (d.url || '') : (d || ''), (d && typeof d === 'object') ? (d.nama || '') : '');
        },
        setViewMode(mode) {
            this.viewMode = mode;
            try { localStorage.setItem('ute-shop-view-mode', mode); } catch (e) {}
        }
    }"
    @open-preview.window="setPreview($event.detail)"
    @keydown.escape.window="closePreview()"
>
    {{-- Mobile / Tablet Search-First Bar + Quick Brand Chips --}}
    <div class="lg:hidden sticky top-[calc(4rem+env(safe-area-inset-top,0px))] z-30 -mx-4 px-4 sm:-mx-6 sm:px-6 pt-2.5 pb-2 bg-up-bg-surface border-b border-up-border">
        <div class="flex items-center gap-2">
            <div class="relative flex-1 min-w-0" @click.outside="suggestionsOpen = false" @keydown.escape.window="suggestionsOpen = false">
                <svg class="absolute left-3 top-1/2 -translate-y-1/2 w-4 h-4 text-up-text-muted pointer-events-none" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z" />
                </svg>
                <input
                    type="text"
                    wire:model.live.debounce.250ms="search"
                    @focus="suggestionsOpen = true"
                    @input="suggestionsOpen = true"
                    placeholder="Cari LCD, baterai, model HP, SKU..."
                    aria-label="Cari sparepart dan SKU"
                    class="ui-input-native w-full pl-9 pr-11 py-2.5 rounded-xl bg-up-bg-input border border-up-border text-up-text placeholder:text-up-text-muted text-base sm:text-sm font-medium min-h-[44px] focus:outline-none focus:border-up-primary focus:ring-2 focus:ring-up-primary/20"
                >
                @if(!empty($search))
                    <button
                        type="button"
                        wire:click="$set('search', '')"
                        class="absolute right-0.5 top-1/2 -translate-y-1/2 min-w-[44px] min-h-[44px] flex items-center justify-center text-up-text-muted hover:text-rose-600 cursor-pointer"
                        aria-label="Hapus pencarian"
                    >
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12"/></svg>
                    </button>
                @endif

                @include('modules.marketplace.livewire.partials.catalog-search-suggestions')
            </div>

            <button
                type="button"
                @click="mobileFilterOpen = !mobileFilterOpen"
                class="relative shrink-0 min-h-[44px] px-3.5 rounded-xl bg-up-text text-up-bg text-xs font-bold flex items-center gap-1.5 cursor-pointer active:scale-95 transition-transform"
            >
                <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M12 6V4m0 2a2 2 0 100 4m0-4a2 2 0 110 4m-6 8a2 2 0 100-4m0 4a2 2 0 110-4m0 4v2m0-6V4m6 6v10m6-2a2 2 0 100-4m0 4a2 2 0 110-4m0 4v2m0-6V4"/></svg>
                <span>Filter</span>
                @if($hasActiveFilters)
                    <span class="absolute -top-1 -right-1 w-2.5 h-2.5 rounded-full bg-amber-500 ring-2 ring-up-bg-surface"></span>
                @endif
            </button>
        </div>

        @if(!empty($hpMerkList))
            <div class="flex items-center gap-1.5 overflow-x-auto scrollbar-none pt-2 pb-0.5">
                <button
                    type="button"
                    wire:click="$set('filterHpMerk', '')"
                    class="shrink-0 min-h-[36px] px-3 py-1 rounded-full border text-xs font-semibold cursor-pointer transition-colors {{ empty($filterHpMerk) ? 'bg-up-primary text-white border-up-primary' : 'bg-up-bg-input text-up-text-secondary border-up-border hover:text-up-text' }}"
                >
                    Semua HP
                </button>
                @foreach(array_slice($hpMerkList, 0, 10) as $m)
                    <button
                        type="button"
                        wire:click="$set('filterHpMerk', @js($m))"
                        class="shrink-0 min-h-[36px] px-3 py-1 rounded-full border text-xs font-semibold cursor-pointer transition-colors {{ $filterHpMerk === $m ? 'bg-up-primary text-white border-up-primary' : 'bg-up-bg-input text-up-text-secondary border-up-border hover:text-up-text' }}"
                    >
                        {{ $m }}
                    </button>
                @endforeach
            </div>
        @endif
    </div>

    {{-- Hero & CMS Banners --}}
    @include('modules.marketplace.livewire.partials.catalog-hero')

    {{-- Active Filter Tags --}}
    @if($hasActiveFilters)
        <div class="flex items-center gap-1.5 flex-wrap text-xs">
            <span class="text-up-text-muted text-[11px] font-semibold mr-1">Filter Aktif:</span>
            @if(!empty($search))
                <span class="inline-flex items-center gap-1 px-2.5 py-1 rounded-lg bg-up-bg-muted text-up-text text-[11px] font-medium border border-up-border">
                    <span>"{{ $search }}"</span>
                    <button type="button" wire:click="resetSingleFilter('search')" class="p-0.5 text-up-text-muted hover:text-rose-600 cursor-pointer" aria-label="Hapus filter kata kunci">
                        <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12"/></svg>
                    </button>
                </span>
            @endif
            @if(!empty($filterKategori))
                <span class="inline-flex items-center gap-1 px-2.5 py-1 rounded-lg bg-up-primary/10 text-up-primary border border-up-primary/20 text-[11px] font-semibold">
                    <span>Kategori: {{ $activeCategoryName }}</span>
                    <button type="button" wire:click="resetSingleFilter('kategori')" class="p-0.5 hover:text-rose-600 cursor-pointer" aria-label="Hapus filter kategori">
                        <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12"/></svg>
                    </button>
                </span>
            @endif
            @if(!empty($filterHpMerk))
                <span class="inline-flex items-center gap-1 px-2.5 py-1 rounded-lg bg-indigo-500/12 text-indigo-700 dark:text-indigo-300 border border-indigo-500/25 text-[11px] font-semibold">
                    <span>Merk: {{ $filterHpMerk }}</span>
                    <button type="button" wire:click="resetSingleFilter('hpMerk')" class="p-0.5 hover:text-rose-600 cursor-pointer" aria-label="Hapus filter merk HP">
                        <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12"/></svg>
                    </button>
                </span>
            @endif
            @if(!empty($filterHpModel))
                <span class="inline-flex items-center gap-1 px-2.5 py-1 rounded-lg bg-up-primary/10 text-up-primary border border-up-primary/20 text-[11px] font-semibold">
                    <span>Model: {{ \App\Modules\Wms\Models\TipeHp::resolveLabelForModel($filterHpModel, $filterHpMerk ?: null) }}</span>
                    <button type="button" wire:click="resetSingleFilter('hpModel')" class="p-0.5 hover:text-rose-600 cursor-pointer" aria-label="Hapus filter model HP">
                        <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12"/></svg>
                    </button>
                </span>
            @endif
            @if(!empty($filterBrand))
                <span class="inline-flex items-center gap-1 px-2.5 py-1 rounded-lg bg-up-bg-muted text-up-text text-[11px] font-medium border border-up-border">
                    <span>Brand: {{ $filterBrand }}</span>
                    <button type="button" wire:click="resetSingleFilter('brand')" class="p-0.5 text-up-text-muted hover:text-rose-600 cursor-pointer" aria-label="Hapus filter brand">
                        <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12"/></svg>
                    </button>
                </span>
            @endif
            @if(!empty($filterKondisi))
                <span class="inline-flex items-center gap-1 px-2.5 py-1 rounded-lg bg-up-bg-muted text-up-text text-[11px] font-medium border border-up-border">
                    <span class="capitalize">Kondisi: {{ $filterKondisi }}</span>
                    <button type="button" wire:click="resetSingleFilter('kondisi')" class="p-0.5 text-up-text-muted hover:text-rose-600 cursor-pointer" aria-label="Hapus filter kondisi">
                        <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12"/></svg>
                    </button>
                </span>
            @endif
            @if(!empty($filterStok))
                <span class="inline-flex items-center gap-1 px-2.5 py-1 rounded-lg bg-up-bg-muted text-up-text text-[11px] font-medium border border-up-border">
                    <span>Stok: {{ $filterStok === 'tersedia' ? 'Ready' : 'Habis' }}</span>
                    <button type="button" wire:click="resetSingleFilter('stok')" class="p-0.5 text-up-text-muted hover:text-rose-600 cursor-pointer" aria-label="Hapus filter stok">
                        <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12"/></svg>
                    </button>
                </span>
            @endif
            <button type="button" wire:click="resetAllFilters" class="text-[11px] font-bold text-rose-600 dark:text-rose-400 hover:underline ml-1 cursor-pointer min-h-[32px] px-1">
                Reset Semua
            </button>
        </div>
    @endif

    {{-- Desktop Search & Multi-Facet Filter Bar --}}
    <section class="space-y-3 sm:space-y-4">
        <div class="relative group hidden lg:block" @click.outside="suggestionsOpen = false" @keydown.escape.window="suggestionsOpen = false">
            <div class="absolute inset-y-0 left-0 pl-4 flex items-center pointer-events-none text-up-text-muted group-focus-within:text-up-primary transition-colors">
                <svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z" />
                </svg>
            </div>
            <input
                type="text"
                wire:model.live.debounce.250ms="search"
                @focus="suggestionsOpen = true"
                @input="suggestionsOpen = true"
                placeholder="Ketik tipe LCD, baterai iPhone, model Samsung, nomor part..."
                aria-label="Pencarian katalog sparepart"
                class="ui-input-native w-full pl-12 pr-12 py-3.5 rounded-2xl bg-up-bg-surface border border-up-border text-up-text placeholder:text-up-text-muted text-sm font-medium shadow-sm focus:outline-none focus:border-up-primary focus:ring-2 focus:ring-up-primary/20 transition-[border-color,box-shadow] duration-150"
            />
            @if(!empty($search))
                <button
                    type="button"
                    wire:click="$set('search', '')"
                    class="absolute inset-y-0 right-0 pr-4 flex items-center text-up-text-muted hover:text-up-text cursor-pointer"
                    title="Hapus pencarian"
                    aria-label="Hapus pencarian"
                >
                    <svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12" />
                    </svg>
                </button>
            @endif

            @include('modules.marketplace.livewire.partials.catalog-search-suggestions')
        </div>

        @php
            $allowedFilters = (array) ($webConfig['allowed_filters'] ?? []);
            $filtersEnabled = $allowedFilters['enabled'] ?? true;

            // Opsi Kategori: kategori utama jadi header grup (sticky, collapse default).
            // Baris "Semua di <utama>" memfilter induk + seluruh turunan (via kategori_id).
            $shopKategoriOptions = [];
            foreach ($categories as $cat) {
                $catId = is_array($cat) ? ($cat['id'] ?? '') : ($cat->id ?? (is_scalar($cat) ? (string) $cat : ''));
                $catNama = is_array($cat) ? ($cat['nama'] ?? '') : ($cat->nama ?? (is_scalar($cat) ? (string) $cat : ''));
                $catCount = is_array($cat) ? ($cat['count'] ?? null) : ($cat->count ?? null);
                $children = is_array($cat) ? ($cat['children'] ?? []) : ($cat->children ?? []);
                $hasChildren = !empty($children) && (is_countable($children) ? count($children) : 0) > 0;
                if (trim((string) $catNama) === '') {
                    continue;
                }

                // Semua kategori utama jadi grup — termasuk yang tanpa turunan.
                $shopKategoriOptions[] = [
                    'value' => (string) $catId,
                    'label' => 'Semua di '.$catNama.($catCount !== null ? ' ('.$catCount.')' : ''),
                    'display_label' => 'Semua di '.$catNama,
                    'group' => (string) $catNama,
                    'level' => 0,
                ];
                if ($hasChildren) {
                    foreach ($children as $child) {
                        $childId = is_array($child) ? ($child['id'] ?? '') : ($child->id ?? (is_scalar($child) ? (string) $child : ''));
                        $childNama = is_array($child) ? ($child['nama'] ?? '') : ($child->nama ?? (is_scalar($child) ? (string) $child : ''));
                        $childCount = is_array($child) ? ($child['count'] ?? null) : ($child->count ?? null);
                        $grandChildren = is_array($child) ? ($child['children'] ?? []) : ($child->children ?? []);
                        $hasGrandChildren = !empty($grandChildren) && (is_countable($grandChildren) ? count($grandChildren) : 0) > 0;

                        $shopKategoriOptions[] = [
                            'value' => (string) $childId,
                            'label' => '› '.$childNama.($childCount !== null ? ' ('.$childCount.')' : ''),
                            'display_label' => $catNama.' → '.$childNama,
                            'group' => (string) $catNama,
                            'level' => 1,
                            'is_child' => true,
                        ];

                        if ($hasGrandChildren) {
                            foreach ($grandChildren as $g) {
                                $gId = is_array($g) ? ($g['id'] ?? '') : ($g->id ?? (is_scalar($g) ? (string) $g : ''));
                                $gNama = is_array($g) ? ($g['nama'] ?? '') : ($g->nama ?? (is_scalar($g) ? (string) $g : ''));
                                $gCount = is_array($g) ? ($g['count'] ?? null) : ($g->count ?? null);
                                $shopKategoriOptions[] = [
                                    'value' => (string) $gId,
                                    'label' => '›› '.$gNama.($gCount !== null ? ' ('.$gCount.')' : ''),
                                    'display_label' => $catNama.' → '.$childNama.' → '.$gNama,
                                    'group' => (string) $catNama,
                                    'level' => 2,
                                    'is_child' => true,
                                ];
                            }
                        }
                    }
                }
            }

            $shopHpMerkOptions = [];
            foreach ($hpMerkList as $key => $val) {
                $m = is_numeric($key) ? $val : $key;
                $count = is_numeric($key) ? null : $val;
                $shopHpMerkOptions[] = [
                    'value' => (string) $m,
                    'label' => $m . ($count !== null ? ' (' . $count . ')' : ''),
                ];
            }

            $groupedModelsShop = [];
            foreach ($hpModelList as $key => $val) {
                $m = is_numeric($key) ? $val : $key;
                $cnt = is_numeric($key) ? null : $val;
                $b = \App\Modules\Wms\Models\TipeHp::resolveBrandForModel($m, $filterHpMerk ?: null);
                $groupedModelsShop[$b][$m] = $cnt;
            }
            uksort($groupedModelsShop, function ($a, $b) {
                $brandA = (strcasecmp($a, 'Universal') === 0) ? 'ZZZ' : $a;
                $brandB = (strcasecmp($b, 'Universal') === 0) ? 'ZZZ' : $b;
                return strcasecmp($brandA, $brandB);
            });

            $shopHpModelOptions = [];
            if (empty($filterHpMerk) && count($groupedModelsShop) > 1) {
                foreach ($groupedModelsShop as $brandName => $models) {
                    foreach ($models as $m => $count) {
                        $mLabel = \App\Modules\Wms\Models\TipeHp::resolveLabelForModel($m, $brandName);
                        $shopHpModelOptions[] = [
                            'value' => (string) $m,
                            'label' => $mLabel . ($count !== null ? ' (' . $count . ')' : ''),
                            'group' => $brandName,
                        ];
                    }
                }
            } else {
                foreach ($hpModelList as $key => $val) {
                    $m = is_numeric($key) ? $val : $key;
                    $count = is_numeric($key) ? null : $val;
                    $mLabel = \App\Modules\Wms\Models\TipeHp::resolveLabelForModel($m, $filterHpMerk ?: null);
                    $shopHpModelOptions[] = [
                        'value' => (string) $m,
                        'label' => $mLabel . ($count !== null ? ' (' . $count . ')' : ''),
                        'group' => !empty($filterHpMerk) ? $filterHpMerk : null,
                    ];
                }
            }
        @endphp

        @if(!empty($featuredCategories) && ($allowedFilters['kategori'] ?? true))
            <div class="flex items-center gap-1.5 overflow-x-auto pb-1 mb-2 [&::-webkit-scrollbar]:hidden [scrollbar-width:none]">
                <span class="text-[10px] font-bold uppercase tracking-wider text-ink-400 shrink-0 pr-0.5">Unggulan:</span>
                @foreach($featuredCategories as $fc)
                    <button type="button"
                            wire:click="setFilterKategori('{{ $fc['value'] }}')"
                            class="shrink-0 px-2.5 py-1 rounded-lg border text-[11px] font-bold transition cursor-pointer {{ (string) $filterKategori === $fc['value'] ? 'border-up-primary bg-up-primary/10 text-up-primary' : 'border-ink-200/80 dark:border-white/10 bg-white dark:bg-white/5 text-ink-700 dark:text-ink-200 hover:border-up-primary/50' }}"
                            title="Filter kategori {{ $fc['label'] }}">
                        {{ $fc['label'] }}
                    </button>
                @endforeach
            </div>
        @endif


        @if($filtersEnabled)
            {{-- Opaque Mobile Filter Backdrop (Zero backdrop-blur) --}}
            <div
                x-show="mobileFilterOpen"
                x-cloak
                @click="mobileFilterOpen = false"
                class="fixed inset-0 z-[65] bg-slate-950/65 lg:hidden"
                aria-hidden="true"
            ></div>

            <div
                class="grid grid-cols-2 sm:grid-cols-3 lg:grid-cols-4 xl:grid-cols-8 gap-2 sm:gap-2.5"
                x-cloak
                :class="mobileFilterOpen ? 'fixed inset-x-0 bottom-0 z-[70] max-h-[85dvh] overflow-y-auto overscroll-contain p-4 pb-[calc(env(safe-area-inset-bottom,0px)+1rem)] rounded-t-3xl bg-up-bg-surface border-t border-up-border shadow-2xl' : 'hidden lg:grid'"
            >
                <div class="lg:hidden flex items-center justify-between pb-2.5 mb-1 border-b border-up-border col-span-full">
                    <div>
                        <h3 class="text-sm font-bold text-up-text">Filter &amp; Urutkan</h3>
                        <p class="text-[11px] text-up-text-muted">Perhalus pencarian Anda</p>
                    </div>
                    <div class="flex items-center gap-2">
                        <button type="button" wire:click="resetAllFilters" class="min-h-[44px] px-3 py-2 rounded-xl text-xs font-bold text-rose-600 dark:text-rose-400 hover:bg-rose-500/10 cursor-pointer">Reset</button>
                        <button type="button" @click="mobileFilterOpen = false" class="min-h-[44px] px-4 py-2 rounded-xl bg-up-primary text-white text-xs font-bold cursor-pointer">Selesai</button>
                    </div>
                </div>

                @if($allowedFilters['kategori'] ?? true)
                    <div class="relative min-w-0 w-full">
                        <x-ui.searchable-select
                            model="filterKategori"
                            :options="$shopKategoriOptions"
                            placeholder="Semua Kategori"
                            searchPlaceholder="Cari kategori..."
                            :sortable="true"
                            :sort-mode="$filterKategoriSort ?? 'urutan'"
                            sort-property="filterKategoriSort"
                        />
                    </div>
                @endif

                @if($allowedFilters['kondisi'] ?? true)
                    <div class="relative min-w-0 w-full">
                        <x-ui.searchable-select
                            model="filterKondisi"
                            :options="[['value' => 'baru', 'label' => 'Baru'], ['value' => 'oem', 'label' => 'OEM Certified'], ['value' => 'compatible', 'label' => 'Compatible Grade A']]"
                            placeholder="Semua Kondisi"
                            searchPlaceholder="Cari kondisi..."
                        />
                    </div>
                @endif

                @if($allowedFilters['hp'] ?? true)
                    <div class="relative min-w-0 w-full">
                        <x-ui.searchable-select
                            model="filterHpMerk"
                            :options="$shopHpMerkOptions"
                            placeholder="Merk Gadget"
                            searchPlaceholder="Cari merk..."
                        />
                    </div>
                    <div class="relative min-w-0 w-full">
                        <x-ui.searchable-select
                            model="filterHpModel"
                            :options="$shopHpModelOptions"
                            :placeholder="!empty($filterHpMerk) ? 'Semua Model ' . $filterHpMerk : 'Model Gadget'"
                            searchPlaceholder="Cari model..."
                        />
                    </div>
                @endif

                @if($allowedFilters['brand'] ?? true)
                    <div class="relative min-w-0 w-full">
                        <x-ui.searchable-select
                            model="filterBrand"
                            :options="collect($brands)->map(fn($b) => ['value' => $b, 'label' => $b])"
                            placeholder="Semua Brand"
                            searchPlaceholder="Cari brand..."
                        />
                    </div>
                @endif

                @if($allowedFilters['harga'] ?? true)
                    <div class="relative min-w-0 w-full">
                        <x-ui.searchable-select
                            model="hargaMax"
                            :options="[['value' => '100000', 'label' => '≤ Rp 100.000'], ['value' => '250000', 'label' => '≤ Rp 250.000'], ['value' => '500000', 'label' => '≤ Rp 500.000'], ['value' => '1000000', 'label' => '≤ Rp 1.000.000']]"
                            placeholder="Semua Harga"
                            searchPlaceholder="Cari harga..."
                        />
                    </div>
                @endif

                @if($allowedFilters['kualitas'] ?? true)
                    <div class="relative min-w-0 w-full">
                        <x-ui.searchable-select
                            model="filterKualitas"
                            :options="collect($kualitasList)->map(fn($k) => ['value' => $k['id'] ?? $k->id ?? '', 'label' => ($k['nama'] ?? $k->nama ?? '') . (isset($k['count']) || isset($k->count) ? ' (' . ($k['count'] ?? $k->count) . ')' : '')])"
                            placeholder="Semua Kualitas"
                            searchPlaceholder="Cari kualitas..."
                        />
                    </div>
                @endif

                @if($allowedFilters['stok'] ?? true)
                    <div class="relative min-w-0 w-full">
                        <x-ui.searchable-select
                            model="filterStok"
                            :options="[['value' => 'tersedia', 'label' => 'Ready Stock'], ['value' => 'habis', 'label' => 'Stok Habis']]"
                            placeholder="Semua Stok"
                            searchPlaceholder="Cari stok..."
                        />
                    </div>
                @endif

                <div class="relative min-w-0 w-full">
                    <x-ui.searchable-select
                        model="sort"
                        :options="[
                            ['value' => 'terlaris', 'label' => 'Terlaris'],
                            ['value' => 'terbaru', 'label' => 'Terbaru'],
                            ['value' => 'termurah', 'label' => 'Harga Termurah'],
                            ['value' => 'termahal', 'label' => 'Harga Termahal'],
                        ]"
                        placeholder="Paling Relevan"
                        searchPlaceholder="Cari urutan..."
                    />
                </div>
            </div>
        @endif
    </section>

    {{-- Single Unified Product Collection Section --}}
    <section id="katalog-produk" class="space-y-4 sm:space-y-5">
        <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3 pb-2.5 border-b border-up-border">
            <div>
                <h2 class="text-lg sm:text-xl font-bold tracking-tight text-up-text">Koleksi Suku Cadang</h2>
                <p class="text-xs text-up-text-secondary">Menampilkan {{ $products->count() }} dari {{ $products->total() }} komponen siap kirim</p>
            </div>

            <div class="inline-flex items-center p-1 rounded-xl bg-up-bg-muted border border-up-border w-fit" role="group" aria-label="Pilih mode tampilan katalog">
                <button
                    type="button"
                    @click="setViewMode('grid')"
                    :class="viewMode === 'grid' ? 'bg-up-bg-surface text-up-text shadow-sm font-bold' : 'text-up-text-secondary hover:text-up-text font-medium'"
                    class="min-h-[38px] px-3 py-1.5 rounded-lg text-xs flex items-center gap-1.5 transition-colors active:scale-[0.97] cursor-pointer"
                    title="Tampilan Grid Kartu"
                >
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="1.75" viewBox="0 0 24 24" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M4 6a2 2 0 012-2h2a2 2 0 012 2v2a2 2 0 01-2 2H6a2 2 0 01-2-2V6zM14 6a2 2 0 012-2h2a2 2 0 012 2v2a2 2 0 01-2 2h-2a2 2 0 01-2-2V6zM4 16a2 2 0 012-2h2a2 2 0 012 2v2a2 2 0 01-2 2H6a2 2 0 01-2-2v-2zM14 16a2 2 0 012-2h2a2 2 0 012 2v2a2 2 0 01-2 2h-2a2 2 0 01-2-2v-2z" />
                    </svg>
                    <span>Grid</span>
                </button>
                <button
                    type="button"
                    @click="setViewMode('list')"
                    :class="viewMode === 'list' ? 'bg-up-bg-surface text-up-text shadow-sm font-bold' : 'text-up-text-secondary hover:text-up-text font-medium'"
                    class="min-h-[38px] px-3 py-1.5 rounded-lg text-xs flex items-center gap-1.5 transition-colors active:scale-[0.97] cursor-pointer"
                    title="Tampilan List Baris"
                >
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="1.75" viewBox="0 0 24 24" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M4 6h16M4 12h16M4 18h16" />
                    </svg>
                    <span>List</span>
                </button>
                <button
                    type="button"
                    @click="setViewMode('compact')"
                    :class="viewMode === 'compact' ? 'bg-up-bg-surface text-up-text shadow-sm font-bold' : 'text-up-text-secondary hover:text-up-text font-medium'"
                    class="min-h-[38px] px-3 py-1.5 rounded-lg text-xs flex items-center gap-1.5 transition-colors active:scale-[0.97] cursor-pointer"
                    title="Tampilan Compact Rapat"
                >
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="1.75" viewBox="0 0 24 24" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M3 4h18M3 8h18M3 12h18M3 16h18M3 20h18" />
                    </svg>
                    <span>Rapat</span>
                </button>
            </div>
        </div>

        {{-- Single Loop Product Container (0 Triple DOM) --}}
        <div
            :class="{
                'grid grid-cols-2 sm:grid-cols-3 lg:grid-cols-4 xl:grid-cols-5 gap-2.5 sm:gap-3.5 lg:gap-4': viewMode === 'grid',
                'space-y-2.5': viewMode === 'list',
                'bg-up-bg-surface rounded-2xl border border-up-border overflow-hidden shadow-sm divide-y divide-up-border-subtle': viewMode === 'compact'
            }"
        >
            @forelse($catalogItems as $item)
                @include('modules.marketplace.livewire.partials.product-card-item', ['item' => $item, 'lazyLoad' => $lazyLoad, 'webConfig' => $webConfig])
            @empty
                <div class="col-span-full py-14">
                    <x-ui.empty-state
                        icon="search"
                        title="Produk Tidak Ditemukan"
                        description="Tidak ada suku cadang yang cocok dengan kriteria pencarian atau filter yang dipilih."
                    />
                </div>
            @endforelse
        </div>

        {{-- Mid-Catalog Promo Banner (CMS) --}}
        @php $midBanners = $webBanners->where('posisi', 'mid_catalog'); @endphp
        @if($midBanners->isNotEmpty())
            <div class="pt-4 space-y-3">
                @foreach($midBanners as $mb)
                    <a href="{{ $mb->target_url ?: '#' }}" class="block rounded-2xl overflow-hidden border border-up-border shadow-sm hover:border-up-primary/40 transition-colors group">
                        @if($mb->tipe_media === 'video' && ($mb->video_desktop || $mb->video_mobile))
                            <video autoplay loop muted playsinline poster="{{ $mb->gambar_desktop }}" class="w-full h-auto max-h-48 sm:max-h-64 object-cover">
                                <source src="{{ $mb->video_desktop ?: $mb->video_mobile }}" type="video/mp4">
                            </video>
                        @else
                            <img src="{{ $mb->gambar_desktop }}" alt="{{ $mb->judul }}" class="w-full h-auto max-h-48 sm:max-h-64 object-cover" decoding="async">
                        @endif
                    </a>
                @endforeach
            </div>
        @endif

        {{-- Tier Membership / Reseller Teaser (CMS) --}}
        @if(($webConfig['show_tier_teaser'] ?? true) && !auth('customer')->check())
            <div class="mt-6 p-5 sm:p-7 rounded-2xl bg-up-primary/[0.06] border border-up-primary/20 flex flex-col sm:flex-row items-center justify-between gap-4 shadow-sm">
                <div class="space-y-1 text-center sm:text-left">
                    <span class="text-xs font-bold uppercase tracking-wider text-up-primary">Peluang Teknisi &amp; Mitra Bengkel</span>
                    <h3 class="text-base sm:text-xl font-bold text-up-text">Dapatkan Harga Khusus Grosir &amp; Poin Cashback Servis</h3>
                    <p class="text-xs sm:text-sm text-up-text-secondary max-w-xl">
                        Tingkatkan margin laba servis HP Anda dengan harga tier khusus teknisi, garansi ganti unit toko, dan pengambilan instan di seluruh cabang.
                    </p>
                </div>
                <a href="{{ route('customer.register') }}" class="min-h-[44px] px-6 py-3 rounded-xl bg-up-primary hover:bg-indigo-600 text-white font-bold text-xs sm:text-sm shadow-sm active:scale-[0.98] transition-colors shrink-0 whitespace-nowrap flex items-center justify-center">
                    Daftar Akun Teknisi &rarr;
                </a>
            </div>
        @endif

        <div class="pt-4">
            @if($infiniteScroll)
                @if($products->hasMorePages())
                    <div x-data="{
                        busy: false,
                        init() {
                            const io = new IntersectionObserver((entries) => {
                                if (entries[0].isIntersecting && ! this.busy) {
                                    this.busy = true;
                                    this.$wire.loadMoreProducts();
                                    setTimeout(() => { this.busy = false; }, 1200);
                                }
                            }, { rootMargin: '240px' });
                            io.observe(this.$refs.sentinel);
                        }
                    }">
                        <div x-ref="sentinel" class="h-6"></div>
                        <div class="flex flex-col items-center gap-2 py-3">
                            <span class="text-xs text-up-text-muted" wire:loading.remove wire:target="loadMoreProducts">Gulir untuk memuat produk lainnya</span>
                            <span class="text-xs text-up-primary font-semibold" wire:loading wire:target="loadMoreProducts">Memuat produk berikutnya…</span>
                            <button
                                type="button"
                                wire:click="loadMoreProducts"
                                wire:loading.attr="disabled"
                                class="min-h-[44px] px-4 py-2 rounded-xl border border-up-border text-xs font-bold text-up-text-secondary hover:border-up-primary hover:text-up-primary cursor-pointer disabled:opacity-50 transition-colors"
                            >
                                Muat lebih banyak
                            </button>
                        </div>
                    </div>
                @else
                    <p class="text-center text-xs text-up-text-muted py-4">Semua produk telah ditampilkan.</p>
                @endif
            @else
                {{ $products->links() }}
            @endif
        </div>
    </section>

    @if(count($tokoLocations ?? []) > 0)
        <section
            class="rounded-2xl border border-up-border bg-up-bg-surface p-4 sm:p-5"
            x-data="{ initPeta() { this.$nextTick(() => { const el = this.$refs.tokoMap; if (el && window.BremspaceMap) window.BremspaceMap.create(el, @js($tokoLocations)); }); } }"
            x-init="initPeta()"
        >
            <div class="flex items-center gap-2 mb-1">
                <svg class="w-4 h-4 text-up-primary shrink-0" fill="none" stroke="currentColor" stroke-width="1.75" viewBox="0 0 24 24" aria-hidden="true">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M19 21V5a2 2 0 00-2-2H7a2 2 0 00-2 2v16m14 0h2m-2 0h-5m-9 0H3m2 0h5M9 7h1m-1 4h1m4-4h1m-1 4h1m-5 10v-5a1 1 0 011-1h2a1 1 0 011 1v5m-4 0h4" />
                </svg>
                <h2 class="text-sm font-bold text-up-text">Lokasi Toko Kami</h2>
            </div>
            <p class="text-xs text-up-text-secondary mb-3">Pilih cabang terdekat untuk datang langsung atau pengambilan di toko.</p>
            <div x-ref="tokoMap" wire:ignore class="h-56 sm:h-72 w-full rounded-xl overflow-hidden border border-up-border"></div>
            <ul class="grid grid-cols-1 sm:grid-cols-2 gap-2.5 mt-3">
                @foreach($tokoLocations as $toko)
                    <li class="rounded-xl border border-up-border-subtle bg-up-bg-muted/40 px-3.5 py-2.5">
                        <p class="text-xs font-bold text-up-text">{{ $toko['nama'] }}</p>
                        @if(!empty($toko['alamat']))
                            <p class="text-[11px] text-up-text-secondary mt-0.5">{{ $toko['alamat'] }}</p>
                        @endif
                        @if(!empty($toko['telepon']))
                            <p class="text-[11px] text-up-text-muted font-mono mt-0.5">{{ $toko['telepon'] }}</p>
                        @endif
                    </li>
                @endforeach
            </ul>
        </section>
    @endif

    {{-- Image Preview Modal (Opaque overlay, 44px SVG close) --}}
    <div
        x-show="previewImg"
        x-cloak
        role="dialog"
        aria-modal="true"
        aria-label="Preview gambar produk"
        class="fixed inset-0 z-[9998] flex items-center justify-center bg-slate-950/75 p-4 cursor-pointer"
        @click="closePreview()"
    >
        <div class="relative max-w-lg w-full max-h-[85dvh] rounded-2xl bg-up-bg-surface border border-up-border p-3 shadow-2xl cursor-default" @click.stop>
            <button
                type="button"
                @click="closePreview()"
                aria-label="Tutup preview"
                class="absolute -top-3 -right-3 z-10 w-11 h-11 min-w-[44px] min-h-[44px] rounded-full bg-up-bg-surface text-up-text border border-up-border shadow-xl flex items-center justify-center hover:text-rose-600 cursor-pointer transition-colors"
            >
                <svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12" />
                </svg>
            </button>
            <template x-if="previewImg">
                <img :src="previewImg" :alt="previewNama || 'Preview produk'" class="w-full h-full max-h-[72dvh] object-contain rounded-xl bg-up-bg-muted">
            </template>
            <p x-show="previewNama" x-text="previewNama" class="text-center text-xs font-bold text-up-text-secondary pt-2.5 break-words"></p>
        </div>
    </div>
</div>
