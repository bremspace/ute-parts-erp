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
    @endphp
    <title>{{ $seoTitle }}</title>
    <link rel="canonical" href="{{ $canonicalUrl }}" />
    <meta name="description" content="{{ $seoDesc }}">
    <meta name="keywords" content="{{ $formattedModelLabel ? "{$formattedModelLabel}, sparepart {$formattedModelLabel}, " : '' }}{{ $activeCategoryName ? "{$activeCategoryName}, " : '' }}katalog sparepart hp, lcd touchscreen, baterai handphone, flexible hp, ic power, alat servis hp">

    <!-- OpenGraph -->
    <meta property="og:type" content="website">
    <meta property="og:title" content="{{ $seoTitle }}">
    <meta property="og:description" content="{{ $seoDesc }}">
    <meta property="og:url" content="{{ $canonicalUrl }}">
    <meta property="og:image" content="{{ asset('icons/icon-512x512.png') }}">

    @php
        $catalogItemList = [
            '@context' => 'https://schema.org',
            '@type' => 'ItemList',
            'name' => !empty($activeCategoryName) ? "Katalog {$activeCategoryName}" : "Katalog Sparepart",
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
                [
                    '@type' => 'ListItem',
                    'position' => 1,
                    'name' => 'Beranda',
                    'item' => url('/'),
                ],
                [
                    '@type' => 'ListItem',
                    'position' => 2,
                    'name' => 'Katalog Sparepart',
                    'item' => route('shop'),
                ],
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

    <!-- Schema.org ItemList (Catalog) -->
    <script type="application/ld+json">
    {!! json_encode($catalogItemList, JSON_UNESCAPED_SLASHES | JSON_PRETTY_PRINT) !!}
    </script>

    <!-- Schema.org BreadcrumbList (Catalog) -->
    <script type="application/ld+json">
    {!! json_encode($catalogBreadcrumbs, JSON_UNESCAPED_SLASHES | JSON_PRETTY_PRINT) !!}
    </script>
@endpush

<div class="max-w-7xl mx-auto px-4 sm:px-6 py-3 sm:py-5 lg:py-10 space-y-4 sm:space-y-6 lg:space-y-12"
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
     @keydown.escape.window="closePreview()">
    <h1 class="sr-only">{{ $seoTitle }}</h1>
    <!-- MOBILE/TABLET: search-first bar + quick HP chips -->
    <div class="lg:hidden sticky top-16 z-30 -mx-4 px-4 sm:-mx-6 sm:px-6 py-2 bg-white/95 dark:bg-[#090D16]/95 backdrop-blur-xl border-b border-ink-100 dark:border-white/10">
        <div class="flex items-center gap-2">
            <div class="relative flex-1 min-w-0" @click.outside="suggestionsOpen = false" @keydown.escape.window="suggestionsOpen = false">
                <svg class="absolute left-3 top-1/2 -translate-y-1/2 w-4 h-4 text-ink-400 pointer-events-none" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z" />
                </svg>
                <input type="text"
                       wire:model.live.debounce.250ms="search"
                       @focus="suggestionsOpen = true"
                       @input="suggestionsOpen = true"
                       placeholder="Cari LCD, baterai, model HP, SKU..."
                       aria-label="Cari produk"
                       class="w-full pl-9 pr-9 py-2.5 rounded-xl bg-white dark:bg-ink-900 border border-ink-200/80 dark:border-white/10 text-ink-900 dark:text-white placeholder-ink-400 text-[15px] font-medium focus:outline-none focus:border-up-primary focus:ring-4 focus:ring-up-primary/10">
                @if(!empty($search))
                    <button type="button" wire:click="$set('search', '')" class="absolute right-2.5 top-1/2 -translate-y-1/2 p-1 text-ink-400 hover:text-up-red cursor-pointer" aria-label="Hapus pencarian">✕</button>
                @endif

                @include('modules.marketplace.livewire.partials.catalog-search-suggestions')
            </div>
            <button type="button"
                    @click="mobileFilterOpen = !mobileFilterOpen"
                    class="relative shrink-0 h-[42px] px-3 rounded-xl bg-ink-900 dark:bg-white text-white dark:text-ink-950 text-xs font-bold flex items-center gap-1.5 cursor-pointer active:scale-95">
                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 6V4m0 2a2 2 0 100 4m0-4a2 2 0 110 4m-6 8a2 2 0 100-4m0 4a2 2 0 110-4m0 4v2m0-6V4m6 6v10m6-2a2 2 0 100-4m0 4a2 2 0 110-4m0 4v2m0-6V4"/></svg>
                <span>Filter</span>
                @if(!empty($hasActiveFilters ?? false))
                    <span class="absolute -top-1 -right-1 w-2 h-2 rounded-full bg-up-accent ring-2 ring-white dark:ring-[#090D16]"></span>
                @endif
            </button>
        </div>

        @if(!empty($hpMerkList))
        <div class="flex items-center gap-1.5 overflow-x-auto no-scrollbar py-2 -mx-4 px-4 sm:-mx-6 sm:px-6">
            <button type="button" wire:click="$set('filterHpMerk', '')"
                    class="shrink-0 px-2.5 py-1 rounded-full border text-[11px] font-bold cursor-pointer {{ empty($filterHpMerk) ? 'bg-up-primary text-white border-up-primary' : 'bg-white dark:bg-ink-900 text-ink-600 dark:text-ink-300 border-ink-200 dark:border-white/10' }}">
                Semua HP
            </button>
            @foreach(array_slice($hpMerkList, 0, 10) as $m)
                <button type="button" wire:click="$set('filterHpMerk', @js($m))"
                        class="shrink-0 px-2.5 py-1 rounded-full border text-[11px] font-bold cursor-pointer {{ $filterHpMerk === $m ? 'bg-up-primary text-white border-up-primary' : 'bg-white dark:bg-ink-900 text-ink-600 dark:text-ink-300 border-ink-200 dark:border-white/10' }}">
                    {{ $m }}
                </button>
            @endforeach
        </div>
        @endif
    </div>

    @php
        $heroDisplayMode = $webConfig['hero_display_mode'] ?? 'hero_standard';
        $heroBanners = $webBanners->where('posisi', 'hero_slider');
        $hasHeroBanners = $heroBanners->isNotEmpty();
        $hasHeroBg = !empty($webConfig['hero_bg_image'] ?? '');
        $heroOverlay = $webConfig['hero_bg_overlay'] ?? 'scrim_dark';
    @endphp

    <!-- Mode 1: Carousel Menggantikan Posisi Hero (carousel_replace) -->
    @if($heroDisplayMode === 'carousel_replace' && $hasHeroBanners)
    <section class="relative overflow-hidden rounded-3xl border border-white/10 shadow-2xl bg-[#0F172A]"
             x-data="{
                active: 0,
                total: {{ $heroBanners->count() }},
                touchStartX: 0,
                touchEndX: 0,
                timer: null,
                next() { this.active = (this.active + 1) % this.total; },
                prev() { this.active = (this.active - 1 + this.total) % this.total; },
                start() { this.stop(); this.timer = setInterval(() => this.next(), 5500); },
                stop() { if (this.timer) clearInterval(this.timer); },
                handleTouchStart(e) { this.touchStartX = e.changedTouches[0].screenX; },
                handleTouchEnd(e) {
                    this.touchEndX = e.changedTouches[0].screenX;
                    if (this.touchStartX - this.touchEndX > 45) { this.next(); }
                    if (this.touchEndX - this.touchStartX > 45) { this.prev(); }
                }
             }"
             x-init="start()"
             @mouseenter="stop()"
             @mouseleave="start()"
             @touchstart.passive="handleTouchStart($event)"
             @touchend.passive="handleTouchEnd($event)">
        <!-- Banner Slides Frame -->
        <div class="relative w-full aspect-[16/9] sm:aspect-[21/9] min-h-[170px] sm:min-h-[240px] lg:min-h-[420px] overflow-hidden">
            @foreach($heroBanners as $bIdx => $banner)
                <a href="{{ $banner->target_url ?: '#' }}"
                   x-show="active === {{ $bIdx }}"
                   x-transition:enter="transition duration-450 ease-[cubic-bezier(0.23,1,0.32,1)]"
                   x-transition:enter-start="opacity-0 scale-[0.98]"
                   x-transition:enter-end="opacity-100 scale-100"
                   x-transition:leave="transition duration-250 ease-in"
                   x-transition:leave-start="opacity-100 scale-100"
                   x-transition:leave-end="opacity-0 scale-[0.99]"
                   class="absolute inset-0 block group">
                    @if($banner->tipe_media === 'video' && ($banner->video_desktop || $banner->video_mobile))
                        <!-- Short Loop Video Banner -->
                        <video autoplay loop muted playsinline
                               poster="{{ $banner->gambar_desktop }}"
                               class="w-full h-full object-cover transition-transform duration-700 ease-out group-hover:scale-[1.02]">
                            <source src="{{ $banner->video_desktop ?: $banner->video_mobile }}" type="video/mp4">
                        </video>
                    @else
                        <!-- Image / Animated GIF Banner -->
                        <img src="{{ $banner->gambar_desktop }}"
                             alt="{{ $banner->judul }}"
                             class="w-full h-full object-cover transition-transform duration-700 ease-out group-hover:scale-[1.02]">
                    @endif

                    <!-- Dynamic Scrim Gradient for Readability -->
                    <div class="absolute inset-0 bg-gradient-to-t from-[#070B14]/95 via-[#070B14]/40 to-transparent p-6 sm:p-10 lg:p-12 flex flex-col justify-end">
                        <div class="max-w-2xl space-y-2 sm:space-y-3 transform transition-transform duration-300 group-hover:translate-y-[-2px]">
                            @if($banner->badge_label)
                                <span class="inline-flex items-center gap-1.5 px-3 py-1 rounded-full text-[10px] sm:text-xs font-bold uppercase tracking-wider bg-up-primary/90 text-white backdrop-blur-md shadow-md w-fit">
                                    <span class="w-1.5 h-1.5 rounded-full bg-up-mint animate-pulse"></span>
                                    <span>{{ $banner->badge_label }}</span>
                                </span>
                            @endif

                            <h2 class="text-xl sm:text-3xl lg:text-4xl font-black text-white leading-tight drop-shadow-md">
                                {{ $banner->judul }}
                            </h2>

                            @if($banner->deskripsi)
                                <p class="text-xs sm:text-sm text-slate-200 line-clamp-2 leading-relaxed drop-shadow-sm max-w-xl">
                                    {{ $banner->deskripsi }}
                                </p>
                            @endif
                        </div>
                    </div>
                </a>
            @endforeach
        </div>

        <!-- Tactile Navigation Chevrons -->
        @if($heroBanners->count() > 1)
        <button type="button" @click="prev()"
                class="absolute left-3 sm:left-5 top-1/2 -translate-y-1/2 z-20 w-10 h-10 rounded-full bg-black/40 hover:bg-black/70 backdrop-blur-md border border-white/20 text-white flex items-center justify-center transition-[transform,background-color] duration-140 active:scale-90 cursor-pointer shadow-lg"
                aria-label="Slide sebelumnya">
            <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M15 19l-7-7 7-7" />
            </svg>
        </button>

        <button type="button" @click="next()"
                class="absolute right-3 sm:right-5 top-1/2 -translate-y-1/2 z-20 w-10 h-10 rounded-full bg-black/40 hover:bg-black/70 backdrop-blur-md border border-white/20 text-white flex items-center justify-center transition-[transform,background-color] duration-140 active:scale-90 cursor-pointer shadow-lg"
                aria-label="Slide berikutnya">
            <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M9 5l7 7-7 7" />
            </svg>
        </button>

        <!-- Dynamic Indicator Dots -->
        <div class="absolute bottom-4 sm:bottom-6 left-1/2 -translate-x-1/2 z-20 flex items-center gap-2 px-3 py-1.5 rounded-full bg-black/40 backdrop-blur-md border border-white/10">
            @foreach($heroBanners as $bIdx => $banner)
                <button type="button" @click="active = {{ $bIdx }}"
                        class="h-2 rounded-full transition-all duration-300 ease-[cubic-bezier(0.23,1,0.32,1)] cursor-pointer"
                        :class="active === {{ $bIdx }} ? 'w-7 bg-up-mint shadow-[0_0_8px_rgba(31,191,143,0.8)]' : 'w-2 bg-white/40 hover:bg-white/70'"></button>
            @endforeach
        </div>
        @endif
    </section>
    @elseif($webConfig['hero_active'] ?? true)
    <!-- Mode 2 & 3: Hero Standard atau Hero + Carousel -->
    <section class="dark-surface relative overflow-hidden rounded-3xl bg-[#0F172A] text-white p-4 sm:p-5 lg:p-10 border border-white/10 shadow-lg shadow-black/20" data-theme-surface="dark">
        <!-- Background Foto Hero Custom jika dikonfigurasi -->
        @if($hasHeroBg)
            <img src="{{ $webConfig['hero_bg_image'] }}" alt="Hero Background" class="absolute inset-0 w-full h-full object-cover pointer-events-none select-none z-0">
            @if($heroOverlay === 'scrim_heavy')
                <div class="absolute inset-0 bg-[#070B14]/85 backdrop-blur-[2px] z-[1]"></div>
            @elseif($heroOverlay === 'glass_card')
                <div class="absolute inset-0 bg-black/45 z-[1]"></div>
            @else
                <!-- scrim_dark default: gradien gelap halus dari kiri ke kanan -->
                <div class="absolute inset-0 bg-gradient-to-r from-[#070B14]/95 via-[#070B14]/85 to-[#070B14]/30 z-[1]"></div>
            @endif
        @endif

        <div class="grid grid-cols-1 lg:grid-cols-12 gap-8 lg:gap-12 items-center relative z-10">
            <div class="lg:col-span-7 space-y-5 sm:space-y-6 min-w-0 {{ ($hasHeroBg && $heroOverlay === 'glass_card') ? 'p-6 sm:p-8 rounded-3xl bg-black/60 backdrop-blur-xl border border-white/15 shadow-2xl' : '' }}">
                <!-- Exclusive Pill -->
                <div class="inline-flex items-center gap-2 px-3 py-1.5 rounded-full bg-white/[0.12] border border-white/20 backdrop-blur-md text-[11px] font-semibold tracking-wider uppercase text-slate-100 max-w-full">
                    <span class="w-2 h-2 rounded-full bg-up-mint animate-pulse shadow-[0_0_8px_rgba(16,185,129,0.9)] flex-shrink-0"></span>
                    <span class="truncate">{{ $webConfig['hero_badge_text'] ?? 'Official Quality Parts & Repair Center' }}</span>
                </div>

                <!-- Headline with dynamic high contrast -->
                <div class="space-y-3">
                    <h1 class="text-2xl sm:text-4xl lg:text-5xl font-black tracking-tight leading-[1.12] text-white break-words drop-shadow-sm">
                        {!! nl2br(e($webConfig['hero_headline'] ?? "Suku Cadang Presisi.\nGaransi Nyata Toko Resmi.")) !!}
                    </h1>
                    <p class="text-xs sm:text-base text-slate-200 max-w-xl font-normal leading-relaxed break-words drop-shadow-sm">
                        {{ $webConfig['hero_subheadline'] ?? 'Layar LCD grade OEM, modul baterai densitas tinggi, hingga sparepart IC dengan kalibrasi uji pabrik. Dipersiapkan untuk teknisi profesional dan pengguna gadget teliti.' }}
                    </p>
                </div>

                <!-- Feature highlights pill list -->
                @php
                    $features = $webConfig['hero_features'] ?? null;
                    if (is_string($features)) {
                        $features = json_decode($features, true);
                    }
                    if (!is_array($features)) {
                        $features = [
                            ['icon' => 'qc', 'text' => '100% Diagnostic QC Passed'],
                            ['icon' => 'shield', 'text' => 'Garansi Ganti Unit'],
                            ['icon' => 'clock', 'text' => 'Ambil Cepat di Cabang'],
                        ];
                    }
                @endphp
                <div class="flex flex-wrap gap-2 sm:gap-2.5 pt-1 text-xs">
                    @foreach($features as $feat)
                    <div class="flex items-center gap-2 px-3 py-1.5 rounded-xl bg-white/[0.08] backdrop-blur-md border border-white/15 text-slate-100 max-w-full min-w-0 shadow-sm">
                        <svg class="w-4 h-4 text-up-mint flex-shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7" />
                        </svg>
                        <span class="truncate">{{ $feat['text'] ?? '' }}</span>
                    </div>
                    @endforeach
                </div>

                <!-- Stats summary -->
                @php
                    $stats = $webConfig['hero_stats'] ?? null;
                    if (is_string($stats)) {
                        $stats = json_decode($stats, true);
                    }
                    if (!is_array($stats)) {
                        $stats = [
                            ['label' => 'Item Terkatalog', 'type' => 'dynamic_catalog', 'val' => ''],
                            ['label' => 'Pick-up Center', 'type' => 'fixed', 'val' => '5 Cabang'],
                            ['label' => 'Kepuasan', 'type' => 'fixed', 'val' => '99.4%'],
                        ];
                    }
                @endphp
                <div class="pt-4 border-t border-white/10 flex items-center gap-4 sm:gap-12 flex-wrap">
                    @foreach($stats as $st)
                    <div class="min-w-0">
                        <div class="text-xl sm:text-3xl font-black tabular-nums tracking-tight text-white drop-shadow-sm">
                            {{ ($st['type'] ?? '') === 'dynamic_catalog' ? $products->total().'+' : ($st['val'] ?? '') }}
                        </div>
                        <div class="text-[10px] sm:text-[11px] text-ink-300 uppercase tracking-wider font-semibold mt-0.5">{{ $st['label'] ?? '' }}</div>
                    </div>
                    @endforeach
                </div>
            </div>

            <!-- Right Widget: Member Card OR Banner Slider (CMS) -->
            <div class="lg:col-span-5 min-w-0 w-full">
                @php
                    $isSlider = ($webConfig['hero_right_widget'] ?? 'member_card') === 'banner_slider' && $hasHeroBanners;
                @endphp

                @if($isSlider)
                    <!-- Alpine Banner Carousel Widget with Emil smooth easing -->
                    <div class="rounded-2xl overflow-hidden border border-white/15 shadow-2xl relative bg-black/40"
                         x-data="{
                            active: 0,
                            total: {{ $heroBanners->count() }},
                            next() { this.active = (this.active + 1) % this.total; },
                            prev() { this.active = (this.active - 1 + this.total) % this.total; },
                            timer: null,
                            start() { this.stop(); this.timer = setInterval(() => this.next(), 4500); },
                            stop() { if (this.timer) clearInterval(this.timer); }
                         }"
                         x-init="start()"
                         @mouseenter="stop()"
                         @mouseleave="start()">
                        <div class="relative h-64 sm:h-72 w-full overflow-hidden">
                            @foreach($heroBanners as $bIdx => $banner)
                                <a href="{{ $banner->target_url ?: '#' }}"
                                   x-show="active === {{ $bIdx }}"
                                   x-transition:enter="transition duration-400 ease-[cubic-bezier(0.23,1,0.32,1)]"
                                   x-transition:enter-start="opacity-0 scale-[0.97]"
                                   x-transition:enter-end="opacity-100 scale-100"
                                   x-transition:leave="transition duration-200 ease-in"
                                   x-transition:leave-start="opacity-100"
                                   x-transition:leave-end="opacity-0"
                                   class="absolute inset-0 block group">
                                    @if($banner->tipe_media === 'video' && ($banner->video_desktop || $banner->video_mobile))
                                        <video autoplay loop muted playsinline
                                               poster="{{ $banner->gambar_desktop }}"
                                               class="w-full h-full object-cover transition-transform duration-500 ease-out group-hover:scale-105">
                                            <source src="{{ $banner->video_desktop ?: $banner->video_mobile }}" type="video/mp4">
                                        </video>
                                    @else
                                        <img src="{{ $banner->gambar_desktop }}" alt="{{ $banner->judul }}" class="w-full h-full object-cover transition-transform duration-500 ease-out group-hover:scale-105">
                                    @endif
                                    <div class="absolute inset-0 bg-gradient-to-t from-black/85 via-black/25 to-transparent p-5 flex flex-col justify-end">
                                        @if($banner->badge_label)
                                            <span class="inline-block px-2 py-0.5 rounded text-[10px] font-bold bg-up-primary/80 text-white w-max uppercase tracking-wider mb-1">
                                                {{ $banner->badge_label }}
                                            </span>
                                        @endif
                                        <h3 class="text-sm sm:text-base font-bold text-white group-hover:text-up-mint transition-colors">
                                            {{ $banner->judul }}
                                        </h3>
                                    </div>
                                </a>
                            @endforeach
                        </div>

                        <!-- Carousel Indicators -->
                        @if($heroBanners->count() > 1)
                        <div class="absolute bottom-3 right-3 flex items-center gap-1.5 z-20">
                            @foreach($heroBanners as $bIdx => $banner)
                                <button type="button" @click="active = {{ $bIdx }}"
                                        class="h-1.5 rounded-full transition-all duration-300 ease-[cubic-bezier(0.23,1,0.32,1)] cursor-pointer"
                                        :class="active === {{ $bIdx }} ? 'w-5 bg-up-mint' : 'w-1.5 bg-white/40'"></button>
                            @endforeach
                        </div>
                        @endif
                    </div>
                @else
                    <!-- Member Privileges Card -->
                    <div class="rounded-2xl p-4 sm:p-7 bg-white/[0.04] border border-white/15 backdrop-blur-xl relative overflow-hidden shadow-2xl">
                    <div class="flex items-center justify-between pb-4 border-b border-white/10 gap-2">
                        <div class="min-w-0">
                            <span class="text-[10px] font-bold uppercase tracking-wider text-up-mint block truncate">Keanggotaan &amp; Bengkel</span>
                            <h3 class="text-sm sm:text-base font-bold text-white mt-0.5 truncate">Tingkatan Harga Spesial</h3>
                        </div>
                        <span class="px-2 sm:px-2.5 py-1 rounded-full bg-white/10 text-white text-[10px] sm:text-[11px] font-bold flex-shrink-0">Otomatis</span>
                    </div>

                    <div class="space-y-2.5 py-4 text-xs">
                        <div class="flex items-center justify-between p-2.5 sm:p-3 rounded-xl bg-white/[0.03] border border-white/5 gap-2">
                            <div class="flex items-center gap-2 min-w-0">
                                <span class="w-2 h-2 rounded-full bg-slate-300 flex-shrink-0"></span>
                                <span class="font-semibold text-ink-200 truncate">Member Silver</span>
                            </div>
                            <span class="font-bold text-white tabular-nums flex-shrink-0 text-[11px] sm:text-xs">Diskon 3%</span>
                        </div>
                        <div class="flex items-center justify-between p-2.5 sm:p-3 rounded-xl bg-white/[0.03] border border-white/5 gap-2">
                            <div class="flex items-center gap-2 min-w-0">
                                <span class="w-2 h-2 rounded-full bg-amber-400 flex-shrink-0"></span>
                                <span class="font-semibold text-ink-200 truncate">Member Gold</span>
                            </div>
                            <span class="font-bold text-amber-300 tabular-nums flex-shrink-0 text-[11px] sm:text-xs">Diskon 5%</span>
                        </div>
                        <div class="flex items-center justify-between p-2.5 sm:p-3 rounded-xl bg-gradient-to-r from-up-primary/20 to-indigo-500/10 border border-up-primary/30 gap-2">
                            <div class="flex items-center gap-2 min-w-0">
                                <span class="w-2 h-2 rounded-full bg-up-primary animate-ping flex-shrink-0"></span>
                                <span class="font-semibold text-white truncate">Mitra / Teknisi</span>
                            </div>
                            <span class="font-bold text-up-mint tabular-nums flex-shrink-0 text-[11px] sm:text-xs">Harga Khusus</span>
                        </div>
                    </div>

                    @guest('customer')
                        <div class="pt-2">
                            <a href="{{ route('customer.register') }}"
                               class="w-full py-3 rounded-xl bg-white text-ink-950 font-bold text-xs hover:bg-ink-100 transition-[background-color,transform] duration-140 active:scale-[0.97] flex items-center justify-center gap-2 shadow-lg cursor-pointer">
                                <span>Buat Akun Sekarang</span>
                                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M14 5l7 7m0 0l-7 7m7-7H3" />
                                </svg>
                            </a>
                        </div>
                    @else
                        <div class="pt-2">
                            <a href="{{ route('customer.account') }}"
                               class="w-full py-3 rounded-xl bg-white/10 text-white font-bold text-xs hover:bg-white/20 transition-[background-color,transform] duration-140 active:scale-[0.97] flex items-center justify-center gap-2 cursor-pointer">
                                <span>Lihat Tingkat Akun Saya</span>
                                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5l7 7-7 7" />
                                </svg>
                            </a>
                        </div>
                    @endguest
                </div>
                @endif
            </div>
        </div>
    </section>

    <!-- Mode 3: Banner Carousel Tambahan di Bawah Hero (hero_and_carousel) -->
    @if($heroDisplayMode === 'hero_and_carousel' && $hasHeroBanners)
    <section class="relative overflow-hidden rounded-3xl border border-white/10 shadow-xl bg-[#0F172A]"
             x-data="{
                active: 0,
                total: {{ $heroBanners->count() }},
                touchStartX: 0,
                touchEndX: 0,
                timer: null,
                next() { this.active = (this.active + 1) % this.total; },
                prev() { this.active = (this.active - 1 + this.total) % this.total; },
                start() { this.stop(); this.timer = setInterval(() => this.next(), 5500); },
                stop() { if (this.timer) clearInterval(this.timer); },
                handleTouchStart(e) { this.touchStartX = e.changedTouches[0].screenX; },
                handleTouchEnd(e) {
                    this.touchEndX = e.changedTouches[0].screenX;
                    if (this.touchStartX - this.touchEndX > 45) { this.next(); }
                    if (this.touchEndX - this.touchStartX > 45) { this.prev(); }
                }
             }"
             x-init="start()"
             @mouseenter="stop()"
             @mouseleave="start()"
             @touchstart.passive="handleTouchStart($event)"
             @touchend.passive="handleTouchEnd($event)">
        <div class="relative w-full aspect-[21/9] min-h-[150px] sm:min-h-[220px] lg:min-h-[300px] overflow-hidden">
            @foreach($heroBanners as $bIdx => $banner)
                <a href="{{ $banner->target_url ?: '#' }}"
                   x-show="active === {{ $bIdx }}"
                   x-transition:enter="transition duration-450 ease-[cubic-bezier(0.23,1,0.32,1)]"
                   x-transition:enter-start="opacity-0 scale-[0.98]"
                   x-transition:enter-end="opacity-100 scale-100"
                   x-transition:leave="transition duration-250 ease-in"
                   x-transition:leave-start="opacity-100"
                   x-transition:leave-end="opacity-0 scale-[0.99]"
                   class="absolute inset-0 block group">
                    <img src="{{ $banner->gambar_desktop }}"
                         alt="{{ $banner->judul }}"
                         class="w-full h-full object-cover transition-transform duration-700 ease-out group-hover:scale-[1.02]">
                    <div class="absolute inset-0 bg-gradient-to-t from-[#070B14]/90 via-[#070B14]/30 to-transparent p-6 sm:p-8 flex flex-col justify-end">
                        <div class="max-w-xl space-y-1.5 sm:space-y-2">
                            @if($banner->badge_label)
                                <span class="inline-block px-2.5 py-0.5 rounded-full text-[10px] font-bold uppercase tracking-wider bg-up-primary text-white w-fit">
                                    {{ $banner->badge_label }}
                                </span>
                            @endif
                            <h3 class="text-base sm:text-2xl font-black text-white group-hover:text-up-mint transition-colors">
                                {{ $banner->judul }}
                            </h3>
                            @if($banner->deskripsi)
                                <p class="text-xs text-slate-200 line-clamp-1">
                                    {{ $banner->deskripsi }}
                                </p>
                            @endif
                        </div>
                    </div>
                </a>
            @endforeach
        </div>

        @if($heroBanners->count() > 1)
        <div class="absolute bottom-3 right-4 z-20 flex items-center gap-1.5 px-2.5 py-1 rounded-full bg-black/40 backdrop-blur-md border border-white/10">
            @foreach($heroBanners as $bIdx => $banner)
                <button type="button" @click="active = {{ $bIdx }}"
                        class="h-1.5 rounded-full transition-all duration-300 ease-[cubic-bezier(0.23,1,0.32,1)] cursor-pointer"
                        :class="active === {{ $bIdx }} ? 'w-5 bg-up-mint' : 'w-1.5 bg-white/40'"></button>
            @endforeach
        </div>
        @endif
    </section>
    @endif
    @endif


    <!-- Active Filter Tags (Quick-Clear Pills) -->
    @php
        $hasActiveFilters = !empty($search) || !empty($filterKategori) || !empty($filterBrand) || !empty($filterHpMerk) || !empty($filterHpModel) || !empty($filterKondisi) || !empty($filterKualitas) || !empty($filterStok) || !empty($hargaMax);
    @endphp
    @if($hasActiveFilters)
    <div class="flex items-center gap-1.5 flex-wrap text-xs">
        <span class="text-ink-400 text-[11px] font-semibold mr-1">Filter Aktif:</span>
        @if(!empty($search))
            <span class="inline-flex items-center gap-1 px-2.5 py-1 rounded-lg bg-ink-100 dark:bg-white/10 text-ink-800 dark:text-ink-200 text-[11px] font-medium">
                <span>"{{ $search }}"</span>
                <button type="button" wire:click="resetSingleFilter('search')" class="text-ink-400 hover:text-up-red font-bold cursor-pointer">✕</button>
            </span>
        @endif
        @if(!empty($filterKategori))
            <span class="inline-flex items-center gap-1 px-2.5 py-1 rounded-lg bg-up-primary/10 text-up-primary border border-up-primary/20 text-[11px] font-semibold">
                <span>Kategori: {{ $activeCategoryName }}</span>
                <button type="button" wire:click="resetSingleFilter('kategori')" class="hover:text-up-red font-bold cursor-pointer">✕</button>
            </span>
        @endif
        @if(!empty($filterHpMerk))
            <span class="inline-flex items-center gap-1 px-2.5 py-1 rounded-lg bg-indigo-50 dark:bg-indigo-950/40 text-indigo-600 dark:text-indigo-400 border border-indigo-200/60 dark:border-indigo-800/40 text-[11px] font-semibold">
                <span>Merk: {{ $filterHpMerk }}</span>
                <button type="button" wire:click="resetSingleFilter('hpMerk')" class="hover:text-up-red font-bold cursor-pointer">✕</button>
            </span>
        @endif
        @if(!empty($filterHpModel))
            <span class="inline-flex items-center gap-1 px-2.5 py-1 rounded-lg bg-up-primary/10 text-up-primary border border-up-primary/20 text-[11px] font-semibold">
                <span>Model: {{ \App\Modules\Wms\Models\TipeHp::resolveLabelForModel($filterHpModel, $filterHpMerk ?: null) }}</span>
                <button type="button" wire:click="resetSingleFilter('hpModel')" class="hover:text-up-red font-bold cursor-pointer">✕</button>
            </span>
        @endif
        @if(!empty($filterBrand))
            <span class="inline-flex items-center gap-1 px-2.5 py-1 rounded-lg bg-ink-100 dark:bg-white/10 text-ink-800 dark:text-ink-200 text-[11px] font-medium">
                <span>Brand: {{ $filterBrand }}</span>
                <button type="button" wire:click="resetSingleFilter('brand')" class="text-ink-400 hover:text-up-red font-bold cursor-pointer">✕</button>
            </span>
        @endif
        @if(!empty($filterKondisi))
            <span class="inline-flex items-center gap-1 px-2.5 py-1 rounded-lg bg-ink-100 dark:bg-white/10 text-ink-800 dark:text-ink-200 text-[11px] font-medium">
                <span class="capitalize">Kondisi: {{ $filterKondisi }}</span>
                <button type="button" wire:click="resetSingleFilter('kondisi')" class="text-ink-400 hover:text-up-red font-bold cursor-pointer">✕</button>
            </span>
        @endif
        @if(!empty($filterStok))
            <span class="inline-flex items-center gap-1 px-2.5 py-1 rounded-lg bg-ink-100 dark:bg-white/10 text-ink-800 dark:text-ink-200 text-[11px] font-medium">
                <span>Stok: {{ $filterStok === 'tersedia' ? 'Ready' : 'Habis' }}</span>
                <button type="button" wire:click="resetSingleFilter('stok')" class="text-ink-400 hover:text-up-red font-bold cursor-pointer">✕</button>
            </span>
        @endif
        <button type="button"
                wire:click="resetAllFilters"
                class="text-[11px] font-bold text-up-red hover:underline ml-1 cursor-pointer">
            Reset Semua
        </button>
    </div>
    @endif

    <!-- Spotlight Search & Pill Filter System -->
    <section class="space-y-3 sm:space-y-4">
        <!-- Raycast/Spotlight Style Search Bar (desktop/tablet besar) -->
        <div class="relative group hidden lg:block"
             @click.outside="suggestionsOpen = false"
             @keydown.escape.window="suggestionsOpen = false">
            <div class="absolute inset-y-0 left-0 pl-4 flex items-center pointer-events-none text-ink-400 group-focus-within:text-up-primary transition-colors">
                <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z" />
                </svg>
            </div>
            <input
                type="text"
                wire:model.live.debounce.250ms="search"
                @focus="suggestionsOpen = true"
                @input="suggestionsOpen = true"
                placeholder="Ketik tipe LCD, baterai iPhone, model Samsung, nomor part..."
                class="w-full pl-12 pr-12 py-3.5 sm:py-4 rounded-2xl bg-white dark:bg-ink-900 border border-ink-200/80 dark:border-white/10 text-ink-900 dark:text-white placeholder-ink-400 text-base sm:text-sm font-medium shadow-[0_4px_16px_rgba(0,0,0,0.02)] focus:outline-none focus:border-up-primary focus:ring-4 focus:ring-up-primary/10 transition-[border-color,box-shadow] duration-140"
            />
            @if(!empty($search))
                <button
                    type="button"
                    wire:click="$set('search', '')"
                    class="absolute inset-y-0 right-0 pr-4 flex items-center text-ink-400 hover:text-ink-700 dark:hover:text-white cursor-pointer"
                    title="Hapus pencarian">
                    <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12" />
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

            // Opsi Merk HP untuk searchable-select
            $shopHpMerkOptions = [];
            foreach ($hpMerkList as $key => $val) {
                $m = is_numeric($key) ? $val : $key;
                $count = is_numeric($key) ? null : $val;
                $shopHpMerkOptions[] = [
                    'value' => (string) $m,
                    'label' => $m . ($count !== null ? ' (' . $count . ')' : ''),
                ];
            }

            // Opsi Model HP untuk searchable-select (dengan grouping merk)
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
            <div class="hidden lg:flex items-center gap-1.5 overflow-x-auto pb-1 mb-2 [&::-webkit-scrollbar]:hidden [scrollbar-width:none]">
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
        <!-- Backdrop filter (mobile/tablet) -->
        <div x-show="mobileFilterOpen"
             x-cloak
             @click="mobileFilterOpen = false"
             class="fixed inset-0 z-[65] bg-black/60 backdrop-blur-sm lg:hidden"></div>

        <!-- Filter Selectors Matrix -->
        <div class="grid grid-cols-2 sm:grid-cols-3 lg:grid-cols-4 xl:grid-cols-8 gap-2 sm:gap-2.5"
             x-cloak
             :class="mobileFilterOpen ? 'fixed inset-x-0 bottom-0 z-[70] max-h-[85vh] overflow-y-auto overscroll-contain p-4 pb-[calc(env(safe-area-inset-bottom,0px)+1rem)] rounded-t-3xl bg-white dark:bg-[#0B1120] border-t border-ink-200 dark:border-white/10 shadow-2xl' : 'hidden lg:grid'">
            <div class="lg:hidden flex items-center justify-between pb-2 mb-1 border-b border-ink-100 dark:border-white/10 col-span-full">
                <div>
                    <h3 class="text-sm font-bold text-ink-900 dark:text-white">Filter &amp; Urutkan</h3>
                    <p class="text-[10px] text-ink-400">Perhalus pencarian Anda</p>
                </div>
                <div class="flex items-center gap-1.5">
                    <button type="button" wire:click="resetAllFilters" class="px-2 py-1 rounded-lg text-[11px] font-bold text-up-red hover:bg-up-red/10 cursor-pointer">Reset</button>
                    <button type="button" @click="mobileFilterOpen = false" class="px-3 py-1 rounded-lg bg-ink-900 dark:bg-white text-white dark:text-ink-950 text-[11px] font-bold cursor-pointer">Selesai</button>
                </div>
            </div>
            @if($allowedFilters['kategori'] ?? true)
            <!-- Kategori -->
            <div class="relative min-w-0 w-full">
                <x-prism.searchable-select
                    model="filterKategori"
                    :options="$shopKategoriOptions"
                    placeholder="Semua Kategori"
                    searchPlaceholder="Cari kategori..."
                    :default-collapsed="true"
                    group-label="Kategori Utama"
                    :sortable="true"
                    :sort-mode="$filterKategoriSort ?? 'urutan'"
                    sort-property="filterKategoriSort"
                />
            </div>
            @endif

            @if($allowedFilters['kondisi'] ?? true)
            <!-- Kondisi -->
            <div class="relative min-w-0 w-full">
                <x-prism.searchable-select
                    model="filterKondisi"
                    :options="[['value' => 'baru', 'label' => 'Baru'], ['value' => 'oem', 'label' => 'OEM Certified'], ['value' => 'compatible', 'label' => 'Compatible Grade A']]"
                    placeholder="Semua Kondisi"
                    searchPlaceholder="Cari kondisi..."
                />
            </div>
            @endif

            @if($allowedFilters['hp'] ?? true)
            <!-- Merk HP -->
            <div class="relative min-w-0 w-full">
                <x-prism.searchable-select
                    model="filterHpMerk"
                    :options="$shopHpMerkOptions"
                    placeholder="Merk Gadget"
                    searchPlaceholder="Cari merk..."
                />
            </div>

            <!-- Model HP -->
            <div class="relative min-w-0 w-full">
                <x-prism.searchable-select
                    model="filterHpModel"
                    :options="$shopHpModelOptions"
                    :placeholder="!empty($filterHpMerk) ? 'Semua Model ' . $filterHpMerk : 'Model Gadget'"
                    searchPlaceholder="Cari model..."
                />
            </div>
            @endif

            @if($allowedFilters['brand'] ?? true)
            <!-- Brand Part -->
            <div class="relative min-w-0 w-full">
                <x-prism.searchable-select
                    model="filterBrand"
                    :options="collect($brands)->map(fn($b) => ['value' => $b, 'label' => $b])"
                    placeholder="Semua Brand"
                    searchPlaceholder="Cari brand..."
                />
            </div>
            @endif

            @if($allowedFilters['harga'] ?? true)
            <!-- Rentang Harga -->
            <div class="relative min-w-0 w-full">
                <x-prism.searchable-select
                    model="hargaMax"
                    :options="[['value' => '100000', 'label' => '≤ Rp 100.000'], ['value' => '250000', 'label' => '≤ Rp 250.000'], ['value' => '500000', 'label' => '≤ Rp 500.000'], ['value' => '1000000', 'label' => '≤ Rp 1.000.000']]"
                    placeholder="Semua Harga"
                    searchPlaceholder="Cari harga..."
                />
            </div>
            @endif

            @if($allowedFilters['kualitas'] ?? true)
            <!-- Kualitas / Grade Part -->
            <div class="relative min-w-0 w-full">
                <x-prism.searchable-select
                    model="filterKualitas"
                    :options="collect($kualitasList)->map(fn($k) => ['value' => $k['id'] ?? $k->id ?? '', 'label' => ($k['nama'] ?? $k->nama ?? '') . (isset($k['count']) || isset($k->count) ? ' (' . ($k['count'] ?? $k->count) . ')' : '')])"
                    placeholder="Semua Kualitas"
                    searchPlaceholder="Cari kualitas..."
                />
            </div>
            @endif

            @if($allowedFilters['stok'] ?? true)
            <!-- Ketersediaan Stok (sinkron live dengan stok_items backoffice) -->
            <div class="relative min-w-0 w-full">
                <x-prism.searchable-select
                    model="filterStok"
                    :options="[['value' => 'tersedia', 'label' => 'Ready Stock'], ['value' => 'habis', 'label' => 'Stok Habis']]"
                    placeholder="Semua Stok"
                    searchPlaceholder="Cari stok..."
                />
            </div>
            @endif

            <!-- Sortasi -->
            <div class="relative min-w-0 w-full">
                <x-prism.searchable-select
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

    <!-- Product Section -->
    <section id="katalog-produk" class="space-y-3 sm:space-y-6">
        <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4 pb-2 border-b border-ink-100/80 dark:border-white/[0.08]">
            <div>
                <h2 class="text-lg sm:text-xl font-bold tracking-tight text-ink-900 dark:text-white">Koleksi Suku Cadang</h2>
                <p class="text-xs text-ink-600 dark:text-ink-300">Menampilkan {{ $products->count() }} dari {{ $products->total() }} komponen dalam katalog</p>
            </div>

            <div class="flex items-center gap-3">
                <!-- Modern View Switcher (Grid vs List vs Compact) -->
                <div class="inline-flex items-center p-1 rounded-xl bg-ink-100 dark:bg-ink-900 border border-ink-200/80 dark:border-white/10 shadow-inner">
                    <button type="button"
                            @click="setViewMode('grid')"
                            :class="viewMode === 'grid' ? 'bg-white dark:bg-ink-800 text-ink-950 dark:text-white shadow-sm font-bold' : 'text-ink-600 hover:text-ink-950 dark:text-ink-400 dark:hover:text-white font-medium'"
                            class="p-1.5 sm:px-2.5 sm:py-1.5 rounded-lg text-xs flex items-center gap-1.5 transition-[background-color,color,box-shadow,transform] duration-140 active:scale-[0.97] cursor-pointer"
                            title="Tampilan Grid Kartu">
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 6a2 2 0 012-2h2a2 2 0 012 2v2a2 2 0 01-2 2H6a2 2 0 01-2-2V6zM14 6a2 2 0 012-2h2a2 2 0 012 2v2a2 2 0 01-2 2h-2a2 2 0 01-2-2V6zM4 16a2 2 0 012-2h2a2 2 0 012 2v2a2 2 0 01-2 2H6a2 2 0 01-2-2v-2zM14 16a2 2 0 012-2h2a2 2 0 012 2v2a2 2 0 01-2 2h-2a2 2 0 01-2-2v-2z" />
                        </svg>
                        <span class="hidden xs:inline">Grid</span>
                    </button>
                    <button type="button"
                            @click="setViewMode('list')"
                            :class="viewMode === 'list' ? 'bg-white dark:bg-ink-800 text-ink-950 dark:text-white shadow-sm font-bold' : 'text-ink-600 hover:text-ink-950 dark:text-ink-400 dark:hover:text-white font-medium'"
                            class="p-1.5 sm:px-2.5 sm:py-1.5 rounded-lg text-xs flex items-center gap-1.5 transition-[background-color,color,box-shadow,transform] duration-140 active:scale-[0.97] cursor-pointer"
                            title="Tampilan List Baris">
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 6h16M4 12h16M4 18h16" />
                        </svg>
                        <span class="hidden xs:inline">List</span>
                    </button>
                    <button type="button"
                            @click="setViewMode('compact')"
                            :class="viewMode === 'compact' ? 'bg-white dark:bg-ink-800 text-ink-950 dark:text-white shadow-sm font-bold' : 'text-ink-600 hover:text-ink-950 dark:text-ink-400 dark:hover:text-white font-medium'"
                            class="p-1.5 sm:px-2.5 sm:py-1.5 rounded-lg text-xs flex items-center gap-1.5 transition-[background-color,color,box-shadow,transform] duration-140 active:scale-[0.97] cursor-pointer"
                            title="Tampilan Compact Rapat">
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 4h18M3 8h18M3 12h18M3 16h18M3 20h18" />
                        </svg>
                        <span class="hidden xs:inline">Rapat</span>
                    </button>
                </div>
            </div>
        </div>

        <!-- 1. GRID VIEW -->
        <div x-show="viewMode === 'grid'" class="grid grid-cols-2 sm:grid-cols-3 lg:grid-cols-4 xl:grid-cols-5 gap-2 sm:gap-3 lg:gap-4.5">
            @forelse($products as $p)
                @php
                    $stok = (int) ($p->stok_items_sum_jumlah ?? 0);
                    $customer = auth('customer')->user();
                    $price = app(\App\Modules\Pos\Services\PricingService::class)->resolve($p, $customer);
                    $stockInfo = app(\App\Modules\Marketplace\Services\WebKonsumenService::class)->formatStockDisplay($stok);
                    $thumbImg = $p->thumbnail_url ?: $p->gambar;
                    $catDisplay = ($p->relationLoaded('kategoriRelasi') ? $p->kategoriRelasi?->nama : null) ?? (is_array($p->kategori) ? implode(', ', $p->kategori) : (string) $p->kategori);
                    $catVal = $p->kategori_id ?: $catDisplay;
                    $firstModel = ($p->relationLoaded('tipeHps') && $p->tipeHps->isNotEmpty()) ? $p->tipeHps->first()?->model : null;
                    $badgeCfg = is_array($webConfig['catalog_badges'] ?? null) ? $webConfig['catalog_badges'] : [];
                    $badges = app(\App\Modules\Marketplace\Services\WebKonsumenService::class)->productBadges($p, $price, $stok);
                    $boxInfo = app(\App\Modules\Marketplace\Services\WebKonsumenService::class)->boxPriceInfo($p, $price);
                @endphp
                <div class="group bg-white dark:bg-ink-900 rounded-2xl border border-ink-200/80 dark:border-white/[0.08] hover:border-up-primary/40 dark:hover:border-up-primary/50 shadow-sm hover:shadow-md transition-[border-color,box-shadow,transform] duration-140 overflow-hidden flex flex-col h-full min-w-0 w-full relative">
                    <div class="flex-1 min-w-0">
                        <!-- Image canvas -->
                        <a href="{{ route('shop.detail', $p->slug) }}" class="block aspect-[4/3] sm:aspect-[4/3] lg:aspect-square w-full bg-ink-50 dark:bg-ink-950 relative overflow-hidden group/img">
                            @if($thumbImg)
                                <img src="{{ $thumbImg }}"
                                     alt="{{ $p->nama }}"
                                     loading="{{ $lazyLoad ? 'lazy' : 'eager' }}"
                                     class="w-full h-full object-contain transition-transform duration-200 ease-out group-hover/img:scale-105"
                                     data-fallback="{{ $p->gambar }}" data-fallback2="/images/default-product.svg" onerror="if(this.dataset.fbUsed==='1'){this.style.display='none'; const ph=this.closest('a')?.querySelector('[data-img-placeholder]'); if(ph) ph.classList.remove('hidden'); return;} this.dataset.fbUsed='1'; const fb=this.dataset.fallback, fb2=this.dataset.fallback2||'/images/default-product.svg'; this.src = fb && new URL(fb, location.href).href !== this.src ? fb : fb2;">
                                 {{-- Mobile: badge zoom kecil, selalu terlihat --}}
                                 <button type="button" @click.prevent="openPreview('{{ $p->gambar ?: $thumbImg }}', '{{ addslashes($p->nama) }}')" class="lg:hidden absolute top-2 right-2 z-20 inline-flex items-center justify-center w-7 h-7 rounded-full bg-black/55 text-white backdrop-blur-sm cursor-zoom-in" title="Lihat gambar {{ $p->nama }}">
                                     <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0zM10 7v6m-3-3h6"/></svg>
                                 </button>

                                 {{-- Desktop: overlay penuh saat hover gambar --}}
                                 <button type="button" @click.prevent="openPreview('{{ $p->gambar ?: $thumbImg }}', '{{ addslashes($p->nama) }}')" class="hidden lg:flex absolute inset-0 z-20 flex-col items-center justify-end pb-4 bg-gradient-to-t from-ink-950/80 via-ink-950/10 to-transparent opacity-0 group-hover/img:opacity-100 transition-opacity duration-150 cursor-zoom-in" title="Lihat gambar {{ $p->nama }}">
                                     <span class="max-w-[90%] rounded-2xl bg-black/60 backdrop-blur-md px-4 py-2.5 text-center shadow-xl">
                                         <span class="flex items-center justify-center gap-2 text-[11px] font-bold text-white">
                                             <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0zM10 7v6m-3-3h6"/></svg>
                                             Lihat gambar
                                         </span>
                                         <span class="mt-0.5 block text-[10px] font-medium leading-snug text-white/80 line-clamp-2 break-words">{{ $p->nama }}</span>
                                     </span>
                                 </button>
                            @endif
                            <div data-img-placeholder class="flex flex-col items-center justify-center text-ink-300 dark:text-ink-600 p-4 text-center {{ $thumbImg ? 'hidden' : '' }}">
                                <svg class="w-8 sm:w-10 h-8 sm:h-10 stroke-[1.25]" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M9 3v2m6-2v2M9 19v2m6-2v2M5 9H3m2 6H3m18-6h-2m2 6h-2M7 19h10a2 2 0 002-2V7a2 2 0 00-2-2H7a2 2 0 00-2 2v10a2 2 0 002 2zM9 9h6v6H9V9z" />
                                </svg>
                                <span class="text-[9px] mt-1 font-semibold uppercase tracking-wider text-ink-400 dark:text-ink-500">{{ config('app.name', 'UTEParts') }}</span>
                            </div>

                            <!-- Badges top row -->
                            <div class="absolute top-2 inset-x-2 z-30 flex items-center justify-between pointer-events-none overflow-hidden gap-1">
                                @if($stok <= 0 && ($badgeCfg['stok'] ?? true))
                                    <span class="text-[9px] font-bold bg-up-red text-white px-2 py-0.5 rounded-full shadow-sm">
                                        Habis
                                    </span>
                                @else
                                    <span></span>
                                @endif

                                @if($price['diskon_nominal'] > 0 && ($badgeCfg['diskon'] ?? true))
                                    <span class="text-[9px] font-bold bg-up-accent text-white px-2 py-0.5 rounded-full shadow-sm tabular-nums">
                                        -{{ number_format($price['diskon_nominal'] / $price['harga_dasar'] * 100, 0) }}%
                                    </span>
                                @else
                                    <span></span>
                                @endif
                            </div>
                        </a>

                        <!-- Meta info & pricing -->
                        <div class="p-2 sm:p-3 lg:p-4 space-y-1.5 sm:space-y-2 lg:space-y-2.5 min-w-0">
                            <div class="space-y-1 min-w-0">
                                <div class="hidden lg:flex items-center gap-1.5 flex-wrap overflow-hidden text-[10px] text-ink-500 dark:text-ink-400">
                                    <button type="button"
                                            wire:click="setFilterKategori('{{ $catVal }}')"
                                            class="font-bold uppercase tracking-wider truncate max-w-[100px] hover:text-up-primary transition-colors cursor-pointer"
                                            title="Filter kategori {{ $catDisplay }}">
                                        {{ $catDisplay }}
                                    </button>
                                    @if($p->kondisi)
                                        <span>•</span>
                                        <button type="button"
                                                wire:click="$set('filterKondisi', '{{ $p->kondisi }}')"
                                                class="font-semibold uppercase hover:text-up-primary transition-colors cursor-pointer">
                                            {{ $p->kondisi }}
                                        </button>
                                    @endif
                                </div>

                                <h3 class="text-[11px] sm:text-xs lg:text-sm font-bold text-ink-900 dark:text-white leading-tight break-words line-clamp-2 min-h-[2rem]">
                                    <a href="{{ route('shop.detail', $p->slug) }}" class="hover:text-up-primary transition-colors">
                                        {{ $p->nama }}
                                    </a>
                                </h3>

                                <x-marketplace.product-badges :badges="$badges" class="mt-1.5" />
                            </div>

                            <!-- Price & stock -->
                            <div class="pt-1.5 sm:pt-2 mt-auto border-t border-ink-100 dark:border-white/[0.06] min-w-0">
                                @if($price['diskon_nominal'] > 0)
                                    <span class="block text-[10px] sm:text-xs text-ink-400 line-through tabular-nums truncate">
                                        Rp {{ number_format($price['harga_dasar'], 0, ',', '.') }}
                                    </span>
                                @endif
                                <div class="flex items-center justify-between gap-2">
                                    <div class="text-xs sm:text-sm lg:text-base font-bold text-ink-900 dark:text-white tracking-tight tabular-nums truncate">
                                        Rp {{ number_format($price['harga'], 0, ',', '.') }}
                                    </div>
                                    @if($stok > 0)
                                        <button type="button"
                                                wire:click="addToCart({{ $p->id }})"
                                                wire:loading.attr="disabled"
                                                wire:target="addToCart({{ $p->id }})"
                                                class="flex-shrink-0 inline-flex items-center justify-center w-11 h-11 sm:w-10 sm:h-10 lg:w-8 lg:h-8 rounded-xl lg:rounded-lg bg-up-primary hover:bg-up-primary/90 text-white transition-colors cursor-pointer active:scale-95"
                                                title="Tambah ke Keranjang">
                                            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 3h2l.4 2M7 13h10l4-8H5.4M7 13L5.4 5M7 13l-2.293 2.293c-.63.63-.184 1.707.707 1.707H17m0 0a2 2 0 100 4 2 2 0 000-4zm-8 2a2 2 0 11-4 0 2 2 0 014 0z" /></svg>
                                        </button>
                                    @endif
                                </div>

                                @if($boxInfo)
                                    <div class="mt-1 text-[10px] sm:text-[11px] font-bold text-emerald-600 dark:text-emerald-300 tabular-nums truncate" title="{{ $boxInfo['label'] }}">
                                        {{ $boxInfo['label'] }}
                                    </div>
                                @endif

                                @if($stok > 0)
                                    <div class="flex items-center justify-between gap-1 mt-1 sm:mt-1.5 text-[9px] sm:text-[10px] min-w-0">
                                        <span class="inline-flex items-center gap-1.5 font-medium truncate {{ $stockInfo['is_low'] ? 'text-amber-500 font-semibold' : 'text-up-mint' }}">
                                            <span class="w-1.5 h-1.5 rounded-full flex-shrink-0 {{ $stockInfo['is_low'] ? 'bg-amber-500 animate-pulse' : 'bg-up-mint' }}"></span>
                                            <span class="truncate">{{ $stockInfo['label'] }}</span>
                                        </span>
                                        @if(($webConfig['show_sold_counter'] ?? true) && (int) ($p->total_terjual ?? 0) > 0)
                                            <span class="text-ink-400 tabular-nums hidden xs:inline flex-shrink-0">{{ $p->total_terjual }} terjual</span>
                                        @endif
                                    </div>
                                @endif
                            </div>
                        </div>
                    </div>

                </div>
            @empty
                <div class="col-span-full py-16">
                    <x-ui.empty-state
                        icon="search"
                        title="Produk Tidak Ditemukan"
                        description="Tidak ada suku cadang yang cocok dengan kriteria pencarian atau filter yang dipilih."
                    />
                </div>
            @endforelse
        </div>

        <!-- 2. LIST VIEW -->
        <div x-show="viewMode === 'list'" class="space-y-2 sm:space-y-2.5" x-cloak>
            @forelse($products as $p)
                @php
                    $stok = (int) ($p->stok_items_sum_jumlah ?? 0);
                    $customer = auth('customer')->user();
                    $price = app(\App\Modules\Pos\Services\PricingService::class)->resolve($p, $customer);
                    $stockInfo = app(\App\Modules\Marketplace\Services\WebKonsumenService::class)->formatStockDisplay($stok);
                    $thumbImg = $p->thumbnail_url ?: $p->gambar;
                    $catDisplay = ($p->relationLoaded('kategoriRelasi') ? $p->kategoriRelasi?->nama : null) ?? (is_array($p->kategori) ? implode(', ', $p->kategori) : (string) $p->kategori);
                    $catVal = $p->kategori_id ?: $catDisplay;
                    $firstModel = ($p->relationLoaded('tipeHps') && $p->tipeHps->isNotEmpty()) ? $p->tipeHps->first()?->model : null;
                    $badgeCfg = is_array($webConfig['catalog_badges'] ?? null) ? $webConfig['catalog_badges'] : [];
                    $badges = app(\App\Modules\Marketplace\Services\WebKonsumenService::class)->productBadges($p, $price, $stok);
                    $boxInfo = app(\App\Modules\Marketplace\Services\WebKonsumenService::class)->boxPriceInfo($p, $price);
                @endphp
                <div class="group bg-white dark:bg-ink-900 rounded-2xl border border-ink-200/80 dark:border-white/[0.08] hover:border-up-primary/40 dark:hover:border-up-primary/50 shadow-sm p-3 sm:p-4 flex flex-col sm:flex-row sm:items-center justify-between gap-3 sm:gap-4 transition-[border-color,box-shadow,transform] duration-140">
                    <div class="flex items-center gap-3.5 min-w-0 flex-1">
                        <a href="{{ route('shop.detail', $p->slug) }}" class="w-16 h-16 sm:w-20 sm:h-20 rounded-xl bg-ink-50 dark:bg-ink-950 flex-shrink-0 overflow-hidden flex items-center justify-center relative group/img">
                            @if($thumbImg)
                                <img src="{{ $thumbImg }}" alt="{{ $p->nama }}" loading="{{ $lazyLoad ? 'lazy' : 'eager' }}" class="w-full h-full object-cover transition-transform duration-200 group-hover/img:scale-105"
                                     data-fallback="{{ $p->gambar }}" data-fallback2="/images/default-product.svg" onerror="const fb=this.dataset.fallback, fb2=this.dataset.fallback2; if(fb && this.src!==fb){this.src=fb;} else if(fb2 && this.src!==fb2){this.src=fb2;} else {this.style.display='none'; if(this.nextElementSibling) this.nextElementSibling.style.display='flex';}">
                            @endif
                            <span class="text-xs font-bold text-ink-400 items-center justify-center w-full h-full" style="{{ $thumbImg ? 'display:none;' : 'display:flex;' }}">PART</span>
                             @if($thumbImg)
                                 <span class="absolute bottom-1 right-1 z-10">
                                     @include('modules.marketplace.livewire.partials.product-image-preview', [
                                         'url' => $p->gambar ?: $thumbImg,
                                         'nama' => $p->nama,
                                         'class' => 'w-7 h-7',
                                     ])
                                 </span>
                             @endif
                        </a>
                        <div class="min-w-0 flex-1 space-y-1">
                            <div class="flex items-center gap-2 text-[10px] text-ink-500">
                                <button type="button"
                                        wire:click="setFilterKategori('{{ $catVal }}')"
                                        class="font-bold uppercase tracking-wider hover:text-up-primary transition-colors cursor-pointer">
                                    {{ $catDisplay }}
                                </button>
                                @if($p->kondisi)
                                    <span>•</span>
                                    <button type="button"
                                            wire:click="$set('filterKondisi', '{{ $p->kondisi }}')"
                                            class="font-semibold uppercase text-ink-600 dark:text-ink-300 hover:text-up-primary transition-colors cursor-pointer">
                                        {{ $p->kondisi }}
                                    </button>
                                @endif
                                @if($p->sku)
                                    <span class="hidden sm:inline font-mono">({{ $p->sku }})</span>
                                @endif
                            </div>
                            <h3 class="text-[11px] sm:text-xs lg:text-sm font-bold text-ink-900 dark:text-white leading-tight break-words line-clamp-2 min-h-[2rem]">
                                <a href="{{ route('shop.detail', $p->slug) }}" class="hover:text-up-primary transition-colors">
                                    {{ $p->nama }}
                                </a>
                            </h3>
                            <x-marketplace.product-badges :badges="$badges" class="mt-1" />
                        </div>
                    </div>

                    <div class="flex items-center sm:flex-col sm:items-end justify-between sm:justify-center flex-shrink-0 pl-2 pt-2 sm:pt-0 border-t sm:border-t-0 border-ink-100 dark:border-white/[0.06] gap-2">
                        <div class="sm:text-right space-y-0.5">
                            @if($price['diskon_nominal'] > 0)
                                <span class="block text-[11px] text-ink-400 line-through tabular-nums">
                                    Rp {{ number_format($price['harga_dasar'], 0, ',', '.') }}
                                </span>
                            @endif
                            <div class="text-sm sm:text-base font-bold text-ink-900 dark:text-white tabular-nums">
                                Rp {{ number_format($price['harga'], 0, ',', '.') }}
                            </div>
                            @if($boxInfo)
                                <div class="text-[10px] sm:text-[11px] font-bold text-emerald-600 dark:text-emerald-300 tabular-nums truncate" title="{{ $boxInfo['label'] }}">
                                    {{ $boxInfo['label'] }}
                                </div>
                            @endif
                            <div class="inline-flex items-center gap-1.5 text-[11px] font-semibold {{ $stockInfo['is_available'] ? ($stockInfo['is_low'] ? 'text-amber-500' : 'text-up-mint') : 'text-up-red' }}">
                                <span class="w-1.5 h-1.5 rounded-full {{ $stockInfo['is_available'] ? ($stockInfo['is_low'] ? 'bg-amber-500 animate-pulse' : 'bg-up-mint') : 'bg-up-red' }}"></span>
                                <span>{{ $stockInfo['label'] }}</span>
                            </div>
                        </div>

                        <!-- Add-to-Cart Action Button -->
                        <div>
                            @if($stok > 0)
                                <button type="button"
                                        wire:click="addToCart({{ $p->id }})"
                                        wire:loading.attr="disabled"
                                        wire:target="addToCart({{ $p->id }})"
                                        class="min-h-[44px] lg:min-h-0 py-1.5 px-3.5 rounded-xl bg-up-primary hover:bg-up-primary/90 text-white font-bold text-xs flex items-center justify-center gap-1.5 shadow-sm transition-[transform,background-color] duration-140 active:scale-95 cursor-pointer"
                                        title="Tambah ke Keranjang">
                                    <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 3h2l.4 2M7 13h10l4-8H5.4M7 13L5.4 5M7 13l-2.293 2.293c-.63.63-.184 1.707.707 1.707H17m0 0a2 2 0 100 4 2 2 0 000-4zm-8 2a2 2 0 11-4 0 2 2 0 014 0z" />
                                    </svg>
                                    <span>+ Keranjang</span>
                                </button>
                            @else
                                <button type="button"
                                        disabled
                                        class="py-1.5 px-3.5 rounded-xl bg-ink-100 dark:bg-white/5 text-ink-400 font-semibold text-xs flex items-center justify-center gap-1.5 cursor-not-allowed">
                                    <span>Stok Habis</span>
                                </button>
                            @endif
                        </div>
                    </div>
                </div>
            @empty
                <div class="py-12">
                    <x-ui.empty-state
                        size="sm"
                        icon="search"
                        title="Produk Tidak Ditemukan"
                        description="Tidak ada suku cadang yang cocok dengan kriteria pencarian atau filter yang dipilih."
                    />
                </div>
            @endforelse
        </div>

        <!-- 3. COMPACT VIEW (Speed Shopping / Table-like Rows) -->
        <div x-show="viewMode === 'compact'" class="bg-white dark:bg-ink-900 rounded-2xl border border-ink-200/80 dark:border-white/[0.08] overflow-hidden shadow-sm" x-cloak>
            <div class="divide-y divide-ink-100 dark:divide-white/[0.06]">
                @forelse($products as $p)
                    @php
                        $stok = (int) ($p->stok_items_sum_jumlah ?? 0);
                        $customer = auth('customer')->user();
                        $price = app(\App\Modules\Pos\Services\PricingService::class)->resolve($p, $customer);
                        $stockInfo = app(\App\Modules\Marketplace\Services\WebKonsumenService::class)->formatStockDisplay($stok);
                        $thumbImg = $p->thumbnail_url ?: $p->gambar;
                        $badges = app(\App\Modules\Marketplace\Services\WebKonsumenService::class)->productBadges($p, $price, $stok);
                        $boxInfo = app(\App\Modules\Marketplace\Services\WebKonsumenService::class)->boxPriceInfo($p, $price);
                    @endphp
                    <div class="px-2 py-1.5 sm:px-3 sm:py-2 lg:px-3.5 lg:py-2.5 flex flex-col lg:flex-row lg:items-center justify-start lg:justify-between gap-1 sm:gap-2 lg:gap-3 hover:bg-ink-50 dark:hover:bg-white/[0.03] transition-colors group">
                        <!-- Nama produk memakai penuh lebar sampai kanan -->
                        <div class="w-full lg:w-auto min-w-0 flex items-start gap-2 lg:gap-3">
                            <span class="w-2 h-2 rounded-full flex-shrink-0 mt-1 lg:mt-0 {{ $stockInfo['is_available'] ? ($stockInfo['is_low'] ? 'bg-amber-500 animate-pulse' : 'bg-up-mint') : 'bg-up-red' }}"></span>
                            <div class="min-w-0 w-full">
                                <a href="{{ route('shop.detail', $p->slug) }}" class="block text-[11px] sm:text-xs lg:text-sm font-semibold leading-snug break-words text-ink-900 dark:text-white group-hover:text-up-primary transition-colors">
                                    {{ $p->nama }}
                                </a>
                                @if($p->sku)
                                    <span class="block lg:hidden text-[9px] font-mono text-ink-400 mt-0.5 truncate">{{ $p->sku }}</span>
                                    <span class="hidden lg:inline text-[10px] font-mono text-ink-400 ml-1.5">{{ $p->sku }}</span>
                                @endif
                                <x-marketplace.product-badges :badges="$badges" class="mt-1" />
                            </div>
                        </div>

                        <!-- Baris bawah: kiri = ready + gambar, kanan = perbox + tambah -->
                        <div class="w-full lg:w-auto flex items-center justify-between lg:justify-end gap-2 sm:gap-3 lg:gap-4 flex-shrink-0 text-right pl-4 lg:pl-0">
                            <div class="flex items-center gap-2 text-left min-w-0">
                                <span class="text-[9px] sm:text-[10px] font-semibold {{ $stockInfo['is_available'] ? ($stockInfo['is_low'] ? 'text-amber-500' : 'text-up-mint') : 'text-up-red' }}">
                                    {{ $stockInfo['is_available'] ? 'Ready' : $stockInfo['label'] }}
                                </span>
                                @if($thumbImg)
                                    @include('modules.marketplace.livewire.partials.product-image-preview', [
                                        'url' => $p->gambar ?: $thumbImg,
                                        'nama' => $p->nama,
                                        'class' => 'w-7 h-7 sm:w-8 sm:h-8',
                                    ])
                                @endif
                            </div>

                            @if($boxInfo)
                                <div class="text-[9px] sm:text-[10px] font-bold text-emerald-600 dark:text-emerald-300 tabular-nums text-right truncate" title="{{ $boxInfo['label'] }}">
                                    {{ $boxInfo['label'] }}
                                </div>
                            @endif
                            <div class="flex items-center gap-1.5 sm:gap-2 flex-shrink-0">
                                <span class="text-[11px] sm:text-sm font-bold text-ink-900 dark:text-white tabular-nums whitespace-nowrap">
                                    Rp {{ number_format($price['harga'], 0, ',', '.') }}
                                </span>
                                @if($stok > 0)
                                    <button type="button"
                                            wire:click="addToCart({{ $p->id }})"
                                            wire:loading.attr="disabled"
                                            class="w-10 h-10 sm:w-9 sm:h-9 lg:w-auto lg:h-auto flex items-center justify-center p-0 lg:p-1.5 rounded-xl lg:rounded-lg bg-up-primary/10 text-up-primary hover:bg-up-primary hover:text-white transition-colors cursor-pointer active:scale-95"
                                            title="+ Keranjang">
                                        <svg class="w-4 h-4 lg:w-3.5 lg:h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4"/></svg>
                                    </button>
                                @endif
                            </div>
                        </div>
                    </div>
                @empty
                    <div class="py-8">
                        <x-ui.empty-state
                            size="sm"
                            icon="search"
                            title="Produk Tidak Ditemukan"
                            description="Tidak ada suku cadang pada tampilan ini."
                        />
                    </div>
                @endforelse
            </div>
        </div>

        <!-- Mid-Catalog Promo Banner (CMS) -->
        @php
            $midBanners = $webBanners->where('posisi', 'mid_catalog');
        @endphp
        @if($midBanners->isNotEmpty())
            <div class="pt-6">
                @foreach($midBanners as $mb)
                    <a href="{{ $mb->target_url ?: '#' }}" class="block rounded-3xl overflow-hidden border border-white/10 shadow-lg hover:border-up-primary/40 transition-all duration-200 group">
                        @if($mb->tipe_media === 'video' && ($mb->video_desktop || $mb->video_mobile))
                            <video autoplay loop muted playsinline poster="{{ $mb->gambar_desktop }}" class="w-full h-auto max-h-48 sm:max-h-64 object-cover">
                                <source src="{{ $mb->video_desktop ?: $mb->video_mobile }}" type="video/mp4">
                            </video>
                        @else
                            <img src="{{ $mb->gambar_desktop }}" alt="{{ $mb->judul }}" class="w-full h-auto max-h-48 sm:max-h-64 object-cover">
                        @endif
                    </a>
                @endforeach
            </div>
        @endif

        <!-- Tier Membership / Reseller Teaser (CMS) -->
        @if(($webConfig['show_tier_teaser'] ?? true) && !auth('customer')->check())
            <div class="mt-8 p-6 sm:p-8 rounded-3xl bg-gradient-to-r from-up-primary/10 via-indigo-600/10 to-transparent border border-up-primary/20 flex flex-col sm:flex-row items-center justify-between gap-6 shadow-sm">
                <div class="space-y-1.5 text-center sm:text-left">
                    <span class="text-[10px] sm:text-xs font-bold uppercase tracking-wider text-up-primary">Peluang Teknisi &amp; Mitra Bengkel</span>
                    <h4 class="text-base sm:text-xl font-bold text-ink-900 dark:text-white">Dapatkan Harga Khusus Grosir &amp; Poin Cashback Servis</h4>
                    <p class="text-xs sm:text-sm text-ink-500 dark:text-ink-400 max-w-xl">
                        Tingkatkan margin laba servis HP Anda dengan harga tier khusus teknisi, garansi ganti unit toko, dan pengambilan instan di seluruh cabang.
                    </p>
                </div>
                <a href="{{ route('customer.register') }}" class="px-6 py-3 rounded-2xl bg-up-primary hover:bg-up-primary/90 text-white font-bold text-xs sm:text-sm shadow-lg shadow-up-primary/30 active:scale-[0.97] transition-all flex-shrink-0 whitespace-nowrap">
                    Daftar Akun Teknisi &rarr;
                </a>
            </div>
        @endif

        <div class="pt-6">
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
                            <span class="text-[11px] text-ink-400" wire:loading.remove wire:target="loadMoreProducts">Gulir untuk memuat produk lainnya</span>
                            <span class="text-[11px] text-up-primary font-semibold" wire:loading wire:target="loadMoreProducts">Memuat produk berikutnya…</span>
                            <button type="button"
                                    wire:click="loadMoreProducts"
                                    wire:loading.attr="disabled"
                                    class="px-4 py-2 rounded-xl border border-ink-200 dark:border-white/10 text-[11px] font-bold text-ink-600 dark:text-ink-300 hover:border-up-primary hover:text-up-primary cursor-pointer disabled:opacity-50">
                                Muat lebih banyak
                            </button>
                        </div>
                    </div>
                @else
                    <p class="text-center text-[11px] text-ink-400 py-4">Semua produk telah ditampilkan.</p>
                @endif
            @else
                {{ $products->links() }}
            @endif
        </div>
    </section>
    @if(count($tokoLocations ?? []) > 0)
        <section class="rounded-2xl border border-ink-200 dark:border-white/10 bg-white dark:bg-ink-900/60 p-4"
                 x-data="{ initPeta() { this.$nextTick(() => { const el = this.$refs.tokoMap; if (el && window.BremspaceMap) window.BremspaceMap.create(el, @js($tokoLocations)); }); } }"
                 x-init="initPeta()">
            <h2 class="text-sm font-bold text-ink-900 dark:text-white mb-1">🏬 Lokasi Toko Kami</h2>
            <p class="text-[11px] text-ink-500 dark:text-ink-400 mb-3">Pilih cabang terdekat untuk datang langsung atau pengambilan di toko.</p>
            <div x-ref="tokoMap" wire:ignore class="h-56 sm:h-72 w-full rounded-xl overflow-hidden border border-ink-100 dark:border-white/10"></div>
            <ul class="grid grid-cols-1 sm:grid-cols-2 gap-2 mt-3">
                @foreach($tokoLocations as $toko)
                    <li class="rounded-xl border border-ink-100 dark:border-white/10 px-3 py-2">
                        <p class="text-xs font-bold text-ink-900 dark:text-white">{{ $toko['nama'] }}</p>
                        @if(! empty($toko['alamat']))
                            <p class="text-[11px] text-ink-500 dark:text-ink-400">{{ $toko['alamat'] }}</p>
                        @endif
                        @if(! empty($toko['telepon']))
                            <p class="text-[11px] text-ink-500 dark:text-ink-400">{{ $toko['telepon'] }}</p>
                        @endif
                    </li>
                @endforeach
            </ul>
        </section>
    @endif

    <!-- Image Preview Modal -->
    <div x-show="previewImg"
         x-cloak
         x-transition.opacity
         class="fixed inset-0 z-[9998] flex items-center justify-center bg-black/80 backdrop-blur-sm p-4 cursor-pointer"
         @click="closePreview()">
        <div class="relative max-w-lg w-full max-h-[85vh] rounded-3xl bg-white dark:bg-ink-900 border border-white/10 p-3 shadow-2xl cursor-default" @click.stop>
            <button type="button"
                    @click="closePreview()"
                    aria-label="Tutup preview"
                    class="absolute -top-3 -right-3 z-10 w-9 h-9 rounded-full bg-white dark:bg-ink-900 text-ink-900 dark:text-white border border-ink-200 dark:border-white/10 shadow-xl flex items-center justify-center text-sm font-bold hover:text-up-red cursor-pointer">
                ✕
            </button>
            <template x-if="previewImg">
                <img :src="previewImg" :alt="previewNama || 'Preview produk'" class="w-full h-full max-h-[74vh] object-contain rounded-2xl">
            </template>
            <p x-show="previewNama" x-text="previewNama" class="text-center text-[11px] font-bold text-ink-600 dark:text-ink-300 pt-2 break-words"></p>
        </div>
    </div>
</div>
