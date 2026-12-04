<div class="ui-v2 max-w-7xl mx-auto px-4 sm:px-6 py-6 sm:py-10 pb-36 md:pb-10">
    @if(!$produk)
        <div class="py-16">
            <x-ui.empty-state
                icon="inbox"
                title="Komponen Tidak Ditemukan"
                description="Item ini mungkin telah diarsipkan atau dipindahkan."
            >
                <a href="{{ url('/') }}" class="inline-flex items-center gap-2 min-h-[44px] px-6 py-2.5 rounded-xl bg-up-primary hover:bg-indigo-600 text-white font-semibold text-xs transition-colors active:scale-[0.97]">
                    <span>Kembali ke Katalog</span>
                </a>
            </x-ui.empty-state>
        </div>
    @else
        @php
            $galeri = $produk->galeri_foto;
            $galleryUrls = collect($galeri)->pluck('url')->filter()->values()->all();
            $fotoUtama = $produk->foto_utama ?: $produk->gambar;
            $catRel = $produk->relationLoaded('kategoriRelasi') ? $produk->kategoriRelasi : null;
            $catNama = $catRel ? $catRel->nama : (is_array($produk->kategori) ? implode(', ', $produk->kategori) : (string) $produk->kategori);
            $catParam = $catRel?->id ?: $catNama;

            $compatModel = $produk->model_kompatibel ?: ($produk->relationLoaded('tipeHps') ? ($produk->tipeHps->first()?->model ?? null) : null);
            if (!$compatModel && preg_match('/(iPhone\s*\d+(\s*(Pro|Plus|Max|Mini))?|Galaxy\s*[A-Z0-9]+|Redmi\s*[A-Z0-9\s]+|Xiaomi\s*[A-Z0-9\s]+)/i', $produk->nama, $matches)) {
                $compatModel = trim($matches[0]);
            }
            $compatLabel = $compatModel ? (str_contains(strtolower($compatModel), strtolower($catNama)) ? $compatModel : "{$catNama} {$compatModel}") : null;
            $finalPrice = (float) ($hargaInfo['harga'] ?? $produk->harga_jual_retail);
            $webSvc = app(\App\Modules\Marketplace\Services\WebKonsumenService::class);
            $stockDetailInfo = $webSvc->formatStockDisplay($stokTotal);
        @endphp

        @push('seo')
            <link rel="canonical" href="{{ route('shop.detail', $produk->slug) }}" />
            <meta name="description" content="{{ \Illuminate\Support\Str::limit(strip_tags($produk->meta_description ?: ($produk->deskripsi ?: "Beli {$produk->nama} berkualitas OEM/Original bergaransi resmi di " . config('app.name', 'UTEParts'))), 160) }}">
            <meta name="keywords" content="{{ $produk->nama }}, {{ $catNama }}, {{ $compatModel }}, sparepart handphone, suku cadang resmi">

            <meta property="og:type" content="product">
            <meta property="og:title" content="{{ $produk->nama }} — {{ config('app.name', 'UTEParts') }}">
            <meta property="og:description" content="{{ \Illuminate\Support\Str::limit(strip_tags($produk->deskripsi ?: "Beli {$produk->nama} harga grosir teknisi bergaransi."), 160) }}">
            <meta property="og:url" content="{{ route('shop.detail', $produk->slug) }}">
            <meta property="og:image" content="{{ $fotoUtama ?: asset('icons/icon-512x512.png') }}">
            <meta property="product:price:amount" content="{{ $finalPrice }}">
            <meta property="product:price:currency" content="IDR">
            <meta property="product:availability" content="{{ $stokTotal > 0 ? 'in stock' : 'out of stock' }}">

            <meta name="twitter:card" content="summary_large_image">
            <meta name="twitter:title" content="{{ $produk->nama }}">
            <meta name="twitter:description" content="{{ \Illuminate\Support\Str::limit(strip_tags($produk->deskripsi ?: "Beli {$produk->nama}."), 160) }}">
            <meta name="twitter:image" content="{{ $fotoUtama ?: asset('icons/icon-512x512.png') }}">

            @php
                $productSchema = [
                    '@context' => 'https://schema.org/',
                    '@type' => 'Product',
                    'name' => $produk->nama,
                    'image' => $galeri
                        ? collect($galeri)->pluck('url')->filter()->values()->all()
                        : [$fotoUtama ?: asset('icons/icon-512x512.png')],
                    'description' => strip_tags($produk->deskripsi ?: $produk->nama),
                    'sku' => $produk->sku ?: 'PRD-' . $produk->id,
                    'mpn' => $produk->kode ?: 'PRD-' . $produk->id,
                    'brand' => [
                        '@type' => 'Brand',
                        'name' => ($produk->relationLoaded('brand') ? $produk->brand?->nama : null) ?: 'UTEParts Genuine',
                    ],
                    'offers' => [
                        '@type' => 'Offer',
                        'url' => route('shop.detail', $produk->slug),
                        'priceCurrency' => 'IDR',
                        'price' => $finalPrice,
                        'priceValidUntil' => now()->addYear()->format('Y-m-d'),
                        'itemCondition' => 'https://schema.org/NewCondition',
                        'availability' => $stokTotal > 0 ? 'https://schema.org/InStock' : 'https://schema.org/OutOfStock',
                        'seller' => [
                            '@type' => 'Organization',
                            'name' => config('app.name', 'UTEParts'),
                        ],
                    ],
                ];
                if (isset($reviews) && count($reviews) > 0) {
                    $productSchema['aggregateRating'] = [
                        '@type' => 'AggregateRating',
                        'ratingValue' => number_format($reviews->avg('rating'), 1),
                        'reviewCount' => count($reviews),
                    ];
                }

                $productBreadcrumbs = [
                    '@context' => 'https://schema.org',
                    '@type' => 'BreadcrumbList',
                    'itemListElement' => [
                        ['@type' => 'ListItem', 'position' => 1, 'name' => 'Katalog Sparepart', 'item' => url('/')],
                    ],
                ];
                $bPos = 2;
                if ($catNama) {
                    $productBreadcrumbs['itemListElement'][] = [
                        '@type' => 'ListItem',
                        'position' => $bPos++,
                        'name' => $catNama,
                        'item' => route('shop.kategori', ['kategori' => $catParam]),
                    ];
                }
                if ($compatModel && $compatLabel) {
                    $cSlug = \Illuminate\Support\Str::slug($compatModel);
                    $productBreadcrumbs['itemListElement'][] = [
                        '@type' => 'ListItem',
                        'position' => $bPos++,
                        'name' => $compatLabel,
                        'item' => $catParam
                            ? route('shop.kategori.model', ['kategori' => $catParam, 'hpModel' => $cSlug])
                            : route('shop.tipe', ['hpModel' => $cSlug]),
                    ];
                }
                $productBreadcrumbs['itemListElement'][] = [
                    '@type' => 'ListItem',
                    'position' => $bPos++,
                    'name' => $produk->nama,
                    'item' => route('shop.detail', $produk->slug),
                ];
            @endphp

            <script type="application/ld+json">{!! json_encode($productSchema, JSON_UNESCAPED_SLASHES | JSON_PRETTY_PRINT) !!}</script>
            <script type="application/ld+json">{!! json_encode($productBreadcrumbs, JSON_UNESCAPED_SLASHES | JSON_PRETTY_PRINT) !!}</script>
        @endpush

        {{-- Breadcrumb Navigation --}}
        <nav aria-label="Breadcrumb" class="flex flex-wrap items-center gap-x-2 gap-y-1 text-xs font-medium text-up-text-secondary mb-5 pb-1">
            <a href="{{ url('/') }}" class="hover:text-up-primary transition-colors flex items-center gap-1.5 font-semibold min-h-[36px]">
                <svg class="w-4 h-4 opacity-75" fill="none" stroke="currentColor" stroke-width="1.75" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M3 12l2-2m0 0l7-7 7 7M5 10v10a1 1 0 001 1h3m10-11l2 2m-2-2v10a1 1 0 01-1 1h-3m-6 0a1 1 0 001-1v-4a1 1 0 011-1h2a1 1 0 011 1v4a1 1 0 001 1m-6 0h6"/></svg>
                <span>Home</span>
            </a>
            @if($catNama)
                <span class="text-up-text-muted px-0.5" aria-hidden="true">/</span>
                <a href="{{ route('shop.kategori', ['kategori' => $catParam]) }}" class="hover:text-up-primary transition-colors font-medium max-w-[40vw] sm:max-w-none truncate">
                    {{ $catNama }}
                </a>
            @endif
            <span class="text-up-text-muted px-0.5" aria-hidden="true">/</span>
            <span class="text-up-text font-bold truncate max-w-[55vw] sm:max-w-xs">{{ $produk->nama }}</span>
        </nav>

        <div class="grid grid-cols-1 lg:grid-cols-12 gap-8 lg:gap-12 items-start">
            {{-- Left: Swipeable Interactive Gallery + Counter + Lightbox (.ui-v2) --}}
            <div
                class="lg:col-span-6 space-y-3.5 lg:sticky lg:top-24 min-w-0"
                x-data="{
                    mediaList: @js($galleryUrls),
                    activeMedia: @js($fotoUtama),
                    lightbox: false,
                    touchStartX: 0,
                    get total() { return (this.mediaList || []).length; },
                    get activeIndex() {
                        const idx = (this.mediaList || []).indexOf(this.activeMedia);
                        return idx >= 0 ? idx : 0;
                    },
                    isVideo(url) { return Boolean(url && url.match(/\.(mp4|webm|ogg)(\?.*)?$/i)); },
                    stepMedia(delta) {
                        if (!this.mediaList || this.mediaList.length < 2) return;
                        this.activeMedia = this.mediaList[(this.activeIndex + delta + this.mediaList.length) % this.mediaList.length];
                    }
                }"
                @keydown.escape.window="lightbox = false"
            >
                <div
                    class="aspect-square bg-up-bg-surface rounded-2xl border border-up-border flex items-center justify-center overflow-hidden relative shadow-sm"
                    style="touch-action: pan-y;"
                    @touchstart.passive="touchStartX = $event.changedTouches[0].screenX"
                    @touchend.passive="const dx = touchStartX - $event.changedTouches[0].screenX; if (Math.abs(dx) > 40) stepMedia(dx > 0 ? 1 : -1);"
                >
                    <template x-if="activeMedia && isVideo(activeMedia)">
                        <video :src="activeMedia" autoplay loop muted playsinline class="w-full h-full object-cover"></video>
                    </template>
                    <template x-if="activeMedia && !isVideo(activeMedia)">
                        <img
                            :src="activeMedia"
                            alt="{{ $produk->nama }}"
                            class="w-full h-full object-contain transition-opacity duration-200 cursor-zoom-in"
                            decoding="async"
                            @click="if (total > 0) lightbox = true"
                            x-on:error="if (activeMedia !== @js($fotoDefault) && @js($fotoDefault)) { activeMedia = @js($fotoDefault); } else { activeMedia = null; }"
                        >
                    </template>
                    <template x-if="!activeMedia">
                        <div class="flex flex-col items-center justify-center text-up-text-muted p-8 text-center">
                            <svg class="w-16 h-16 stroke-[1.25] opacity-60" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M9 3v2m6-2v2M9 19v2m6-2v2M5 9H3m2 6H3m18-6h-2m2 6h-2M7 19h10a2 2 0 002-2V7a2 2 0 00-2-2H7a2 2 0 00-2 2v10a2 2 0 002 2zM9 9h6v6H9V9z" />
                            </svg>
                            <span class="text-xs font-semibold uppercase tracking-wider mt-2">Visual Preview Belum Tersedia</span>
                        </div>
                    </template>

                    <template x-if="total > 1">
                        <div class="absolute top-3 right-3 flex items-center gap-1.5 z-10">
                            <span class="px-2.5 py-1 rounded-full bg-slate-900/80 text-white text-xs font-bold tabular-nums" x-text="(activeIndex + 1) + ' / ' + total"></span>
                            <button type="button" @click.stop="lightbox = true" title="Perbesar foto" aria-label="Perbesar foto"
                                    class="w-8 h-8 rounded-full bg-slate-900/80 text-white flex items-center justify-center hover:bg-slate-900 cursor-pointer">
                                <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M4 8V4m0 0h4M4 4l5 5m11-1V4m0 0h-4m4 0l-5 5M4 16v4m0 0h4m-4 0l5-5m11 5l-5-5m5 5v-4m0 4h-4"/></svg>
                            </button>
                        </div>
                    </template>

                    @if(count($galeri) > 1)
                        <button type="button" @click="stepMedia(-1)" class="flex absolute left-3 top-1/2 -translate-y-1/2 w-10 h-10 rounded-full bg-slate-900/75 hover:bg-slate-900 text-white items-center justify-center cursor-pointer transition-colors" aria-label="Gambar sebelumnya">
                            <svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M15 19l-7-7 7-7"/></svg>
                        </button>
                        <button type="button" @click="stepMedia(1)" class="flex absolute right-3 top-1/2 -translate-y-1/2 w-10 h-10 rounded-full bg-slate-900/75 hover:bg-slate-900 text-white items-center justify-center cursor-pointer transition-colors" aria-label="Gambar berikutnya">
                            <svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M9 5l7 7-7 7"/></svg>
                        </button>
                    @endif
                </div>

                @if(count($galeri) > 1)
                    <div class="flex gap-2.5 overflow-x-auto scrollbar-none pb-1 min-w-0">
                        @foreach($galeri as $item)
                            @php
                                $itemUrl = $item['url'] ?? '';
                                $isVideoItem = preg_match('/\.(mp4|webm|ogg)(\?.*)?$/i', $itemUrl);
                            @endphp
                            <button
                                type="button"
                                x-on:click="activeMedia = @js($itemUrl)"
                                :class="activeMedia === @js($itemUrl) ? 'ring-2 ring-up-primary opacity-100' : 'opacity-65 hover:opacity-100'"
                                class="w-14 h-14 sm:w-16 sm:h-16 rounded-xl overflow-hidden border border-up-border shrink-0 transition-[opacity,border-color] duration-150 cursor-pointer bg-up-bg-surface relative"
                                aria-label="Pilih media {{ $loop->iteration }}"
                            >
                                @if($isVideoItem)
                                    <video src="{{ $itemUrl }}" muted class="w-full h-full object-cover pointer-events-none"></video>
                                    <span class="absolute inset-0 bg-slate-950/50 flex items-center justify-center text-white">
                                        <svg class="w-5 h-5" fill="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path d="M8 5v14l11-7z"/></svg>
                                    </span>
                                @else
                                    <img src="{{ $item['thumb'] ?? $itemUrl }}" alt="Thumbnail {{ $loop->iteration }}" class="w-full h-full object-cover" decoding="async">
                                @endif
                            </button>
                        @endforeach
                    </div>
                @endif

                {{-- Lightbox Preview --}}
                <div x-show="lightbox" x-cloak class="fixed inset-0 z-[80] bg-slate-950/92 flex items-center justify-center p-4 sm:p-10"
                     @click.self="lightbox = false">
                    <button type="button" @click="lightbox = false" aria-label="Tutup"
                            class="absolute top-4 right-4 w-11 h-11 rounded-full bg-white/10 text-white flex items-center justify-center hover:bg-white/20 cursor-pointer z-10">
                        <svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12"/></svg>
                    </button>
                    <template x-if="total > 1">
                        <button type="button" @click="stepMedia(-1)" aria-label="Foto sebelumnya"
                                class="absolute left-3 sm:left-8 w-11 h-11 rounded-full bg-white/10 text-white flex items-center justify-center hover:bg-white/20 cursor-pointer z-10">
                            <svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M15 19l-7-7 7-7"/></svg>
                        </button>
                    </template>
                    <div class="max-w-5xl w-full flex flex-col items-center gap-3" @click.stop>
                        <template x-if="activeMedia && !isVideo(activeMedia)">
                            <img :src="activeMedia" alt="{{ $produk->nama }}" class="max-h-[78vh] w-auto max-w-full object-contain rounded-2xl">
                        </template>
                        <template x-if="activeMedia && isVideo(activeMedia)">
                            <video :src="activeMedia" controls autoplay loop class="max-h-[78vh] max-w-full rounded-2xl"></video>
                        </template>
                        <span class="text-white/80 text-xs font-semibold tabular-nums" x-show="total > 1" x-text="(activeIndex + 1) + ' / ' + total"></span>
                    </div>
                    <template x-if="total > 1">
                        <button type="button" @click="stepMedia(1)" aria-label="Foto berikutnya"
                                class="absolute right-3 sm:right-8 w-11 h-11 rounded-full bg-white/10 text-white flex items-center justify-center hover:bg-white/20 cursor-pointer z-10">
                            <svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M9 5l7 7-7 7"/></svg>
                        </button>
                    </template>
                </div>
            </div>

            {{-- Right: Product Specifications & Purchase Controls --}}
            <div class="lg:col-span-6 space-y-5">
                <div class="space-y-3 min-w-0">
                    @php
                        $detailBadgeCfg = is_array($webConfig['catalog_badges'] ?? null) ? $webConfig['catalog_badges'] : [];
                    @endphp
                    <div class="flex items-center gap-1.5 sm:gap-2 flex-wrap">
                        <span class="text-[11px] uppercase tracking-wider font-bold text-up-primary bg-up-primary/12 px-2.5 py-1 rounded-full max-w-full truncate">
                            {{ ($produk->relationLoaded('kategoriRelasi') && $produk->kategoriRelasi) ? $produk->kategoriRelasi->nama_lengkap : (is_array($produk->kategori) ? implode(', ', $produk->kategori) : (string) $produk->kategori) }}
                        </span>
                        @if(($detailBadgeCfg['kondisi'] ?? true) && $produk->kondisi)
                            <span class="text-[11px] uppercase tracking-wider font-semibold text-up-text-secondary bg-up-bg-muted px-2.5 py-1 rounded-full shrink-0 border border-up-border-subtle">
                                {{ $produk->kondisi }}
                            </span>
                        @endif
                        @if($produk->relationLoaded('brand') && $produk->brand)
                            <span class="text-[11px] uppercase tracking-wider font-semibold text-up-text bg-up-bg-surface border border-up-border px-2.5 py-1 rounded-full truncate">
                                {{ $produk->brand->nama }}
                            </span>
                        @endif
                        @if(($detailBadgeCfg['kualitas'] ?? true) && (($produk->relationLoaded('kualitas') ? $produk->kualitas : null) || $produk->kualitas))
                            <span class="text-[11px] uppercase tracking-wider font-bold text-emerald-700 dark:text-emerald-400 bg-emerald-500/12 px-2.5 py-1 rounded-full shrink-0">
                                {{ $produk->kualitas->nama }}
                            </span>
                        @endif
                    </div>

                    @php
                        // Kualitas & kondisi sudah tampil sebagai tag di atas, dan
                        // kompatibilitas sudah punya daftar chip khusus di bawah — jangan dobel.
                        $detailBadgeCfgForCard = array_merge($detailBadgeCfg, [
                            'kualitas' => false,
                            'kondisi' => false,
                            'kompatibilitas' => false,
                            'box_price' => false,
                        ]);
                        $detailBadges = app(\App\Modules\Marketplace\Services\WebKonsumenService::class)
                            ->productBadges($produk, $hargaInfo, (int) $stokTotal, $detailBadgeCfgForCard);
                        $detailBoxInfo = app(\App\Modules\Marketplace\Services\WebKonsumenService::class)
                            ->boxPriceInfo($produk, $hargaInfo, $detailBadgeCfg);
                    @endphp
                    <x-marketplace.product-badges :badges="$detailBadges" />

                    <h1 class="font-display text-2xl sm:text-3xl font-bold text-up-text tracking-tight leading-snug break-words">
                        {{ $produk->nama }}
                    </h1>

                    @php
                        $compatList = collect();
                        if ($produk->relationLoaded('tipeHps') && $produk->tipeHps->isNotEmpty()) {
                            $compatList = $produk->tipeHps->map(fn($t) => (object) [
                                'id' => $t->id,
                                'merk' => $t->merk,
                                'model' => $t->model,
                                'nama_tampilan' => $t->nama_tampilan ?: trim("{$t->merk} {$t->model}"),
                            ]);
                        } elseif (!empty($produk->model_kompatibel)) {
                            $bMerk = is_array($produk->brand_kompatibel) ? implode(' ', $produk->brand_kompatibel) : trim((string) ($produk->brand_kompatibel ?? ''));
                            $rawModels = is_array($produk->model_kompatibel) ? $produk->model_kompatibel : array_filter(array_map('trim', explode(',', (string) $produk->model_kompatibel)));
                            $compatList = collect($rawModels)->map(fn($mod) => (object) [
                                'id' => null,
                                'merk' => $bMerk ?: 'Universal',
                                'model' => $mod,
                                'nama_tampilan' => trim(($bMerk ? $bMerk.' ' : '').$mod),
                            ]);
                        }
                    @endphp

                    @if($compatList->isNotEmpty())
                        @php
                            $totalCompat = $compatList->count();
                        @endphp
                        <div
                            class="pt-2 pb-1 space-y-2.5"
                            x-data="{
                                expanded: false,
                                searchModel: '',
                                filterMatches(name, model) {
                                    if (!this.searchModel.trim()) return true;
                                    const q = this.searchModel.toLowerCase().trim();
                                    return name.toLowerCase().includes(q) || model.toLowerCase().includes(q);
                                }
                            }"
                        >
                            <div class="flex items-center justify-between gap-2 flex-wrap">
                                <div class="flex items-center gap-1.5 flex-wrap">
                                    <span class="text-[11px] font-bold uppercase tracking-wider text-up-text-secondary">Compatible dengan tipe:</span>
                                    <span class="px-2 py-0.5 rounded-full text-[11px] font-bold text-emerald-700 dark:text-emerald-400 bg-emerald-500/12 tabular-nums">{{ $totalCompat }} Tipe Cocok</span>
                                </div>
                                @if($totalCompat > 8)
                                    <button type="button" @click="expanded = !expanded" class="min-h-[36px] text-xs font-bold text-up-primary hover:underline inline-flex items-center gap-1 cursor-pointer">
                                        <span x-text="expanded ? 'Tampilkan Lebih Sedikit' : 'Lihat Semua ({{ $totalCompat }})'"></span>
                                        <svg class="w-3.5 h-3.5 transition-transform duration-150" :class="{ 'rotate-180': expanded }" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M19 9l-7 7-7-7"/></svg>
                                    </button>
                                @endif
                            </div>

                            @if($totalCompat > 12)
                                <div x-show="expanded" x-cloak class="relative max-w-xs">
                                    <svg class="w-4 h-4 text-up-text-muted absolute left-3 top-1/2 -translate-y-1/2 pointer-events-none" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"/></svg>
                                    <input
                                        type="text"
                                        x-model="searchModel"
                                        placeholder="Cari tipe/seri HP..."
                                        aria-label="Cari tipe HP kompatibel"
                                        class="ui-input-native w-full text-base sm:text-xs pl-9 pr-9 py-2 rounded-xl bg-up-bg-input border border-up-border text-up-text placeholder:text-up-text-muted min-h-[40px] focus:outline-none focus:border-up-primary"
                                    />
                                    <button type="button" x-show="searchModel" @click="searchModel = ''" class="absolute right-1 top-1/2 -translate-y-1/2 w-8 h-8 flex items-center justify-center text-up-text-muted hover:text-up-text cursor-pointer" aria-label="Hapus filter model">
                                        <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12"/></svg>
                                    </button>
                                </div>
                            @endif

                            <div class="flex flex-wrap gap-1.5 sm:gap-2 {{ $totalCompat > 8 ? 'overflow-y-auto max-h-[340px] pr-1' : '' }}">
                                @foreach($compatList as $idx => $thp)
                                    @php
                                        $thpNama = $thp->nama_tampilan;
                                        $thpSlug = \Illuminate\Support\Str::slug($thp->model);
                                        $isSelected = ($selectedGadgetModel === $thpNama || $selectedGadgetModel === $thp->model);
                                    @endphp
                                    <a
                                        href="{{ route('shop.tipe', ['hpModel' => $thpSlug]) }}"
                                        wire:navigate
                                        x-show="expanded || {{ $idx }} < 8 || searchModel.length > 0"
                                        x-cloak
                                        x-transition:enter="transition ease-out duration-150"
                                        x-transition:enter-start="opacity-0 scale-95"
                                        x-transition:enter-end="opacity-100 scale-100"
                                        x-bind:class="{ 'hidden': !filterMatches('{{ addslashes($thpNama) }}', '{{ addslashes($thp->model) }}') }"
                                        class="inline-flex items-center px-2.5 py-1 rounded-lg border text-[11px] sm:text-xs font-bold transition duration-150 cursor-pointer active:scale-95 {{ $isSelected ? 'border-up-primary bg-up-primary text-white' : 'bg-up-bg-surface border-up-border text-up-text hover:border-up-primary/50' }}"
                                        title="Lihat semua produk kompatibel {{ $thpNama }} (semua kategori)"
                                    >
                                        <span class="truncate max-w-[200px] sm:max-w-none">{{ $thpNama }}</span>
                                    </a>
                                @endforeach
                            </div>

                            @if($selectedGadgetModel)
                                @php
                                    $selectedSlug = \Illuminate\Support\Str::slug($selectedGadgetModel);
                                    $selectedUrl = route('shop.tipe', ['hpModel' => $selectedSlug]);
                                @endphp
                                <div class="p-3 rounded-2xl bg-up-primary/10 border border-up-primary/25 flex flex-col sm:flex-row sm:items-center justify-between gap-2 text-xs">
                                    <div class="flex items-center gap-2">
                                        <span class="inline-flex items-center justify-center w-6 h-6 rounded-full bg-up-primary text-white shrink-0">
                                            <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" stroke-width="2.5" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M5 13l4 4L19 7"/></svg>
                                        </span>
                                        <div>
                                            <span class="font-bold text-up-text">Model Terpilih: {{ $selectedGadgetModel }}</span>
                                            <span class="text-up-text-secondary block text-[11px]">Varian produk &amp; catatan belanja otomatis disesuaikan.</span>
                                        </div>
                                    </div>
                                    <a href="{{ $selectedUrl }}" wire:navigate class="min-h-[38px] inline-flex items-center gap-1.5 px-3 py-1.5 rounded-xl bg-up-primary hover:bg-indigo-600 text-white font-bold text-xs transition-colors shadow-sm self-start sm:self-auto cursor-pointer">
                                        <span>Lihat Semua {{ $catNama ?: 'Sparepart' }} {{ $selectedGadgetModel }}</span>
                                        <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M14 5l7 7m0 0l-7 7m7-7H3"/></svg>
                                    </a>
                                </div>
                            @endif
                        </div>
                    @endif
                </div>

                {{-- Price Panel --}}
                <div class="rounded-2xl p-5 sm:p-6 bg-up-bg-surface border border-up-border shadow-sm space-y-2">
                    <div class="flex items-center justify-between gap-2">
                        <span class="text-xs font-semibold uppercase tracking-wider text-up-text-muted">Harga Resmi</span>
                        @if($hargaInfo['diskon_nominal'] > 0)
                            <span class="text-[11px] font-bold text-amber-700 dark:text-amber-300 bg-amber-500/12 px-2.5 py-0.5 rounded-full uppercase tracking-wider tabular-nums">
                                Hemat Rp {{ number_format($hargaInfo['diskon_nominal'], 0, ',', '.') }}
                            </span>
                        @endif
                    </div>

                    <div class="flex items-baseline gap-3 pt-1 flex-wrap">
                        <span class="text-3xl sm:text-4xl font-bold tracking-tight text-up-text tabular-nums">
                            Rp {{ number_format($hargaInfo['harga'], 0, ',', '.') }}
                        </span>
                        @if($hargaInfo['diskon_nominal'] > 0)
                            <span class="text-lg text-up-text-muted line-through tabular-nums">
                                Rp {{ number_format($hargaInfo['harga_dasar'], 0, ',', '.') }}
                            </span>
                        @endif
                    </div>

                    @if($detailBoxInfo)
                        <div class="pt-0.5">
                            <span class="inline-flex max-w-full px-2.5 py-1 rounded-lg bg-emerald-500/10 border border-emerald-500/20 text-[11px] sm:text-xs font-bold text-emerald-600 dark:text-emerald-300 tabular-nums"
                                  title="Harga grosir per box, dihitung otomatis dari data produk">
                                {{ $detailBoxInfo['label'] }}
                            </span>
                        </div>
                    @endif

                    <p class="text-xs text-up-text-secondary pt-1 flex items-center gap-1.5">
                        <svg class="w-4 h-4 text-emerald-600 dark:text-emerald-400 shrink-0" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M5 13l4 4L19 7" />
                        </svg>
                        <span>{{ $hargaInfo['alasan'] }}</span>
                    </p>
                </div>

                {{-- Variant Selector --}}
                @if(($produk->skuVariants ?? collect())->count() > 1)
                    <div class="space-y-2">
                        <label class="block text-xs font-bold text-up-text-secondary uppercase tracking-wider">Pilih Varian</label>
                        <div class="flex flex-wrap gap-2">
                            @foreach($produk->skuVariants as $v)
                                @php $vStok = (int) ($stokPerVariant[$v->id] ?? 0); @endphp
                                <button
                                    type="button"
                                    wire:click="$set('selectedVariantId', {{ $v->id }})"
                                    class="min-h-[44px] px-4 py-2 rounded-xl border text-xs font-semibold transition-colors cursor-pointer active:scale-[0.97] flex items-center gap-2 {{ $selectedVariantId === $v->id ? 'border-up-primary bg-up-primary text-white shadow-sm' : 'border-up-border text-up-text bg-up-bg-surface hover:border-up-primary/50' }}"
                                >
                                    <span>{{ $v->nama_varian }}</span>
                                    <span class="text-[11px] opacity-80 tabular-nums">({{ $vStok }})</span>
                                </button>
                            @endforeach
                        </div>
                    </div>
                @endif

                {{-- Quantity Stepper, Satuan & Stock Status --}}
                <div class="flex items-end gap-4 pt-1 flex-wrap">
                    <div class="space-y-1.5">
                        <label class="block text-xs font-bold text-up-text-secondary uppercase tracking-wider">Jumlah</label>
                        <div class="flex items-center bg-up-bg-surface border border-up-border rounded-2xl p-1 shadow-sm">
                            <button
                                type="button"
                                wire:click="$set('qty', {{ max(1, $qty - 1) }})"
                                class="w-11 h-11 min-w-[44px] min-h-[44px] rounded-xl bg-up-bg-muted hover:bg-up-bg-hover font-bold text-up-text transition-colors flex items-center justify-center cursor-pointer active:scale-95 text-base"
                                aria-label="Kurangi jumlah"
                            >
                                −
                            </button>
                            <input
                                type="number"
                                min="1"
                                wire:model.live.debounce.300ms="qty"
                                class="w-14 text-center font-bold text-base sm:text-sm text-up-text bg-transparent outline-none border-0 focus:ring-0 p-0 tabular-nums [appearance:textfield] [&::-webkit-outer-spin-button]:appearance-none [&::-webkit-inner-spin-button]:appearance-none min-h-[44px]"
                                aria-label="Jumlah beli"
                            />
                            <button
                                type="button"
                                wire:click="$set('qty', {{ $qty + 1 }})"
                                class="w-11 h-11 min-w-[44px] min-h-[44px] rounded-xl bg-up-bg-muted hover:bg-up-bg-hover font-bold text-up-text transition-colors flex items-center justify-center cursor-pointer active:scale-95 text-base"
                                aria-label="Tambah jumlah"
                            >
                                +
                            </button>
                        </div>
                    </div>

                    @if(!empty($produk) && count($produk->getDaftarSatuan()) > 1)
                        <div class="space-y-1.5">
                            <label class="block text-xs font-bold text-up-text-secondary uppercase tracking-wider">Satuan</label>
                            <select wire:model.live="selectedSatuan" class="ui-input-native px-3.5 py-2.5 rounded-xl text-base sm:text-xs font-bold text-up-text bg-up-bg-input border border-up-border min-h-[54px] sm:min-h-[46px]">
                                @foreach($produk->getDaftarSatuan() as $sat)
                                    <option value="{{ $sat['satuan_kode'] }}">{{ $sat['label'] }} — Rp {{ number_format($sat['harga_jual'], 0, ',', '.') }} ({{ $sat['keterangan'] }})</option>
                                @endforeach
                            </select>
                        </div>
                    @endif

                    <div class="pb-1">
                        <div class="flex items-center gap-1.5 text-xs font-semibold {{ $stockDetailInfo['is_available'] ? ($stockDetailInfo['is_low'] ? 'text-amber-600 dark:text-amber-400 font-bold' : 'text-emerald-600 dark:text-emerald-400') : 'text-rose-600 dark:text-rose-400' }}">
                            <span class="w-2 h-2 rounded-full shrink-0 {{ $stockDetailInfo['is_available'] ? ($stockDetailInfo['is_low'] ? 'bg-amber-500' : 'bg-emerald-500') : 'bg-rose-500' }}" aria-hidden="true"></span>
                            <span>{{ $stockDetailInfo['label'] }}</span>
                        </div>
                        <p class="text-[11px] text-up-text-muted">{{ $stockDetailInfo['sublabel'] }}</p>
                    </div>
                </div>

                @if($selectedGadgetModel)
                    <div class="p-3.5 rounded-2xl bg-up-primary/10 border border-up-primary/25 flex items-center justify-between gap-2">
                        <div class="flex items-center gap-2.5 min-w-0">
                            <svg class="w-5 h-5 text-up-primary shrink-0" fill="none" stroke="currentColor" stroke-width="1.75" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M12 18h.01M8 21h8a2 2 0 002-2V5a2 2 0 00-2-2H8a2 2 0 00-2 2v14a2 2 0 002 2z"/></svg>
                            <div class="min-w-0">
                                <span class="text-[11px] font-bold uppercase tracking-wider text-up-primary block">Model Terpilih (Masuk Catatan)</span>
                                <span class="text-xs font-bold text-up-text truncate block">{{ $selectedGadgetModel }}</span>
                            </div>
                        </div>
                        <button
                            type="button"
                            wire:click="$set('selectedGadgetModel', null)"
                            class="min-h-[38px] px-3 py-1 rounded-xl bg-up-bg-surface text-up-text-secondary hover:text-rose-600 text-[11px] font-bold border border-up-border transition-colors shrink-0 cursor-pointer inline-flex items-center gap-1"
                            title="Batalkan pilihan model"
                        >
                            <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12"/></svg>
                            <span>Hapus</span>
                        </button>
                    </div>
                @endif

                {{-- Desktop/Primary Purchase CTAs --}}
                <div class="flex flex-col sm:flex-row gap-3 pt-2">
                    <button
                        type="button"
                        wire:click="addToCart"
                        {{ $stokTotal <= 0 ? 'disabled' : '' }}
                        class="flex-1 py-3.5 px-6 rounded-2xl font-bold text-sm tracking-tight transition-colors cursor-pointer disabled:opacity-40 disabled:cursor-not-allowed bg-up-primary hover:bg-indigo-600 text-white shadow-sm active:scale-[0.98] min-h-[48px] flex items-center justify-center gap-2"
                    >
                        <svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M16 11V7a4 4 0 00-8 0v4M5 9h14l1 12H4L5 9z" />
                        </svg>
                        <span>Tambah ke Keranjang</span>
                    </button>
                    <button
                        type="button"
                        wire:click="beliLangsung"
                        {{ $stokTotal <= 0 ? 'disabled' : '' }}
                        class="px-8 py-3.5 rounded-2xl font-bold text-sm bg-up-text text-up-bg hover:opacity-90 transition-opacity cursor-pointer min-h-[48px] flex items-center justify-center active:scale-[0.98] shadow-sm disabled:opacity-40 disabled:cursor-not-allowed gap-2"
                    >
                        <svg class="w-4 h-4 text-amber-400" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M13 10V3L4 14h7v7l9-11h-7z" />
                        </svg>
                        <span>Beli Langsung</span>
                    </button>
                </div>

                @guest('customer')
                    <div class="p-4 rounded-2xl bg-up-bg-muted/70 border border-up-border flex items-center gap-3">
                        <svg class="w-5 h-5 text-up-primary shrink-0" fill="none" stroke="currentColor" stroke-width="1.75" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M16 7a4 4 0 11-8 0 4 4 0 018 0zM12 14a7 7 0 00-7 7h14a7 7 0 00-7-7z"/></svg>
                        <p class="text-xs text-up-text-secondary">
                            Masuk untuk mendapatkan harga khusus mitra atau reseller:
                            <a href="{{ route('customer.login') }}" class="text-up-primary font-bold hover:underline">Masuk</a> /
                            <a href="{{ route('customer.register') }}" class="text-up-primary font-bold hover:underline">Daftar</a>
                        </p>
                    </div>
                @endguest

                @if($produk->deskripsi)
                    <div class="pt-5 border-t border-up-border space-y-2">
                        <h2 class="text-xs font-bold uppercase tracking-wider text-up-text-secondary">Spesifikasi &amp; Keterangan</h2>
                        <div class="text-xs sm:text-sm text-up-text-secondary leading-relaxed whitespace-pre-line">
                            {{ $produk->deskripsi }}
                        </div>
                    </div>
                @endif

                @if($produk->relationLoaded('produkKompatibel') && $produk->produkKompatibel && $produk->produkKompatibel->count() > 0)
                    <div class="pt-5 border-t border-up-border space-y-3">
                        <h2 class="text-xs font-bold uppercase tracking-wider text-up-text-secondary">Alternatif Suku Cadang Terkait</h2>
                        <div class="space-y-2">
                            @foreach($produk->produkKompatibel as $pk)
                                <a href="{{ route('shop.detail', $pk->slug) }}" class="flex items-center justify-between p-3 rounded-2xl border border-up-border bg-up-bg-surface hover:border-up-primary/45 transition-colors group min-w-0 gap-2">
                                    <div class="flex items-center gap-3 min-w-0 flex-1">
                                        <div class="w-11 h-11 rounded-xl overflow-hidden bg-up-bg-muted shrink-0 flex items-center justify-center relative">
                                            @if($pk->thumbnail_url ?: $pk->gambar)
                                                <img src="{{ $pk->thumbnail_url ?: $pk->gambar }}" alt="{{ $pk->nama }}" class="w-full h-full object-cover" decoding="async" onerror="this.style.display='none'; if(this.nextElementSibling) this.nextElementSibling.style.display='flex';">
                                            @endif
                                            <div class="w-full h-full items-center justify-center text-up-text-muted text-xs font-bold" style="{{ ($pk->thumbnail_url ?: $pk->gambar) ? 'display:none;' : 'display:flex;' }}">P</div>
                                        </div>
                                        <div class="min-w-0 flex-1">
                                            <p class="text-xs font-bold text-up-text group-hover:text-up-primary transition-colors truncate">{{ $pk->nama }}</p>
                                            <p class="text-[11px] text-up-text-muted truncate">{{ $pk->pivot->catatan ?: 'Dapat saling menggantikan' }}</p>
                                        </div>
                                    </div>
                                    <span class="text-xs font-bold text-up-primary tabular-nums shrink-0">Rp {{ number_format($pk->harga_jual_retail, 0, ',', '.') }}</span>
                                </a>
                            @endforeach
                        </div>
                    </div>
                @endif

                @if(($webConfig['show_branch_breakdown'] ?? true) && count($stokPerCabang) > 0)
                    <div class="pt-5 border-t border-up-border space-y-3">
                        <h2 class="text-xs font-bold uppercase tracking-wider text-up-text-secondary">Ketersediaan Stok Fisik di Cabang</h2>
                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-2.5">
                            @foreach($stokPerCabang as $sc)
                                @php
                                    $scStock = (int) ($sc['stok'] ?? 0);
                                    $scInfo = $webSvc->formatStockDisplay($scStock);
                                @endphp
                                <div class="flex items-center justify-between bg-up-bg-surface border border-up-border rounded-2xl p-3.5 min-w-0 gap-2">
                                    <div class="min-w-0 flex-1">
                                        <p class="text-xs font-bold text-up-text truncate">{{ $sc['cabang'] }}</p>
                                        @if($sc['alamat'])
                                            <p class="text-[11px] text-up-text-muted truncate max-w-full">{{ $sc['alamat'] }}</p>
                                        @endif
                                    </div>
                                    <span class="text-xs font-bold tabular-nums shrink-0 {{ $scInfo['is_available'] ? ($scInfo['is_low'] ? 'text-amber-600 dark:text-amber-400' : 'text-emerald-600 dark:text-emerald-400') : 'text-rose-600 dark:text-rose-400' }}">
                                        {{ $scInfo['label'] }}
                                    </span>
                                </div>
                            @endforeach
                        </div>
                    </div>
                @endif

                {{-- Customer Reviews --}}
                <div class="pt-5 border-t border-up-border space-y-4">
                    <div class="flex items-center justify-between">
                        <div>
                            <h2 class="text-xs font-bold uppercase tracking-wider text-up-text-secondary">Ulasan &amp; Penilaian Pelanggan</h2>
                            <p class="text-[11px] text-up-text-muted">Pengalaman nyata dari teknisi dan pembeli terverifikasi.</p>
                        </div>
                        <span class="text-xs font-bold text-up-primary tabular-nums">{{ count($reviews ?? []) }} Ulasan</span>
                    </div>

                    <div class="space-y-3">
                        @forelse($reviews ?? [] as $rev)
                            <div class="p-4 rounded-2xl bg-up-bg-surface border border-up-border space-y-2">
                                <div class="flex items-center justify-between gap-2">
                                    <div class="flex items-center gap-2 min-w-0">
                                        <div class="w-8 h-8 rounded-full bg-up-primary/15 text-up-primary font-bold text-xs flex items-center justify-center shrink-0">
                                            {{ substr($rev->pelanggan?->nama ?? 'P', 0, 1) }}
                                        </div>
                                        <div class="min-w-0">
                                            <span class="text-xs font-bold text-up-text block truncate">{{ $rev->pelanggan?->nama ?? 'Konsumen' }}</span>
                                            <span class="text-[11px] text-emerald-600 dark:text-emerald-400 inline-flex items-center gap-1">
                                                <svg class="w-3 h-3" fill="none" stroke="currentColor" stroke-width="2.5" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M5 13l4 4L19 7"/></svg>
                                                <span>Pembeli Terverifikasi</span>
                                            </span>
                                        </div>
                                    </div>
                                    <div class="flex items-center gap-0.5 text-amber-400 shrink-0" aria-label="Rating {{ $rev->rating }} dari 5">
                                        @for($s = 1; $s <= 5; $s++)
                                            <svg class="w-3.5 h-3.5 {{ $s <= $rev->rating ? 'fill-amber-400 text-amber-400' : 'text-up-border fill-none' }}" stroke="currentColor" stroke-width="1.75" viewBox="0 0 24 24" aria-hidden="true">
                                                <path stroke-linecap="round" stroke-linejoin="round" d="M11.049 2.927c.3-.921 1.603-.921 1.902 0l1.519 4.674a1 1 0 00.95.69h4.915c.969 0 1.371 1.24.588 1.81l-3.976 2.888a1 1 0 00-.363 1.118l1.518 4.674c.3.922-.755 1.688-1.538 1.118l-3.976-2.888a1 1 0 00-1.176 0l-3.976 2.888c-.783.57-1.838-.197-1.538-1.118l1.518-4.674a1 1 0 00-.363-1.118l-3.976-2.888c-.784-.57-.38-1.81.588-1.81h4.914a1 1 0 00.951-.69l1.519-4.674z"/>
                                            </svg>
                                        @endfor
                                    </div>
                                </div>

                                @if($rev->judul_ulasan)
                                    <div class="text-xs font-bold text-up-text">{{ $rev->judul_ulasan }}</div>
                                @endif

                                <p class="text-xs text-up-text-secondary leading-relaxed">{{ $rev->isi_ulasan }}</p>

                                @if($rev->tanggapan_admin)
                                    <div class="p-2.5 rounded-xl bg-up-primary/10 border border-up-primary/20 text-[11px] text-up-text">
                                        <strong class="text-up-primary">Respon Toko:</strong> {{ $rev->tanggapan_admin }}
                                    </div>
                                @endif
                            </div>
                        @empty
                            <div class="py-4">
                                <x-ui.empty-state
                                    size="sm"
                                    icon="document"
                                    title="Belum Ada Ulasan"
                                    description="Belum ada ulasan untuk suku cadang ini. Jadilah yang pertama memberikan review!"
                                />
                            </div>
                        @endforelse
                    </div>

                    @auth('customer')
                        <div class="p-4 rounded-2xl bg-up-bg-surface border border-up-border space-y-3">
                            <h3 class="text-xs font-bold text-up-text uppercase tracking-wider">Tulis Ulasan Anda</h3>
                            <div class="space-y-2.5 text-xs">
                                <div class="flex items-center gap-2">
                                    <label for="reviewRatingSelect" class="text-up-text-secondary font-medium">Rating:</label>
                                    <select id="reviewRatingSelect" wire:model="reviewRating" class="ui-input-native px-3 py-1.5 rounded-xl border border-up-border bg-up-bg-input text-base sm:text-xs text-up-text min-h-[44px]">
                                        <option value="5">5 / 5 — Sempurna</option>
                                        <option value="4">4 / 5 — Bagus</option>
                                        <option value="3">3 / 5 — Cukup</option>
                                        <option value="2">2 / 5 — Kurang</option>
                                        <option value="1">1 / 5 — Buruk</option>
                                    </select>
                                </div>
                                <input type="text" wire:model="reviewJudul" placeholder="Judul ulasan (opsional)..." class="ui-input-native w-full px-3.5 py-2.5 rounded-xl bg-up-bg-input border border-up-border text-base sm:text-xs text-up-text min-h-[44px]">
                                <textarea wire:model="reviewIsi" rows="3" placeholder="Ceritakan kualitas fisik part, kemudahan pemasangan, atau respon layar..." class="ui-input-native w-full px-3.5 py-2.5 rounded-xl bg-up-bg-input border border-up-border text-base sm:text-xs text-up-text"></textarea>
                                @error('reviewIsi') <span class="text-rose-600 dark:text-rose-400 text-[11px] font-semibold">{{ $message }}</span> @enderror
                                <div class="flex justify-end">
                                    <button type="button" wire:click="submitReview" class="min-h-[44px] px-5 py-2.5 rounded-xl bg-up-primary hover:bg-indigo-600 text-white font-bold text-xs shadow-sm cursor-pointer transition-colors">
                                        Kirim Ulasan
                                    </button>
                                </div>
                            </div>
                        </div>
                    @else
                        <div class="p-3.5 text-center text-xs text-up-text-secondary bg-up-bg-muted/70 rounded-xl border border-up-border-subtle">
                            <a href="{{ route('customer.login') }}" class="text-up-primary font-bold hover:underline">Masuk ke akun Anda</a> untuk memberikan ulasan produk.
                        </div>
                    @endauth
                </div>
            </div>
        </div>

        <div wire:init="loadRelatedProducts">
        @if($relatedProducts->isNotEmpty())
            <section class="mt-8 pt-6 border-t border-up-border" aria-label="Produk terkait">
                <div class="flex items-center justify-between gap-3 mb-3">
                    <h2 class="text-base sm:text-lg font-bold tracking-tight text-up-text">{{ $relatedTitle }}</h2>
                    <span class="text-[11px] text-up-text-muted tabular-nums">{{ $relatedProducts->count() }} produk</span>
                </div>
                <div class="grid grid-cols-2 sm:grid-cols-3 lg:grid-cols-4 gap-2.5 sm:gap-3">
                    @foreach($relatedProducts as $rp)
                        @php
                            $rpGambar = $rp->thumbnail_url ?: $rp->gambar ?: '/images/default-product.svg';
                            $rpStok = (int) ($rp->stok_items_sum_jumlah ?? 0);
                        @endphp
                        <a href="{{ route('shop.detail', ['slug' => $rp->slug]) }}" wire:navigate
                           class="group bg-up-bg-surface rounded-xl border border-up-border overflow-hidden flex flex-col transition-colors hover:border-up-primary/50 active:scale-[0.99]">
                            <div class="relative aspect-square bg-up-bg-muted overflow-hidden">
                                <img src="{{ $rpGambar }}" alt="{{ $rp->nama }}" loading="lazy"
                                     class="w-full h-full object-cover transition-transform duration-300 group-hover:scale-105">
                                @if($rpStok <= 0)
                                    <span class="absolute top-1.5 left-1.5 px-1.5 py-0.5 rounded text-[10px] font-bold bg-rose-600 text-white">Habis</span>
                                @endif
                            </div>
                            <div class="p-2 space-y-1 min-w-0">
                                <div class="text-[11px] sm:text-xs font-semibold text-up-text line-clamp-2 leading-snug">{{ $rp->nama }}</div>
                                <div class="text-xs font-bold text-up-primary tabular-nums">
                                    Rp {{ number_format((float) ($rp->harga_jual_retail ?? 0), 0, ',', '.') }}
                                </div>
                            </div>
                        </a>
                    @endforeach
                </div>
            </section>
        @endif
        </div>

        {{-- Mobile Sticky Purchase Bar (Opaque surface, clears bottom dock + safe-area) --}}
        <div
            class="md:hidden fixed inset-x-3 max-w-sm mx-auto bg-up-bg-surface border border-up-border rounded-2xl p-2.5 z-30 flex items-center justify-between gap-2 shadow-xl"
            style="bottom: calc(4.75rem + env(safe-area-inset-bottom, 0px));"
        >
            <div class="pl-1.5 min-w-0 flex-1">
                @if($selectedGadgetModel)
                    <span class="text-[11px] text-up-primary font-bold block tracking-tight truncate">{{ $selectedGadgetModel }}</span>
                @else
                    <span class="text-[11px] text-up-text-muted uppercase font-semibold block tracking-tight truncate">Total ({{ $qty }})</span>
                @endif
                <span class="text-sm font-bold text-up-text tabular-nums block truncate">
                    Rp {{ number_format($hargaInfo['harga'] * $qty, 0, ',', '.') }}
                </span>
            </div>
            <div class="flex items-center gap-1.5 shrink-0">
                <button
                    type="button"
                    wire:click="addToCart"
                    {{ $stokTotal <= 0 ? 'disabled' : '' }}
                    class="min-h-[44px] px-3 py-2 rounded-xl font-bold text-xs bg-up-bg-muted hover:bg-up-bg-hover border border-up-border text-up-text active:scale-95 transition-colors inline-flex items-center gap-1 cursor-pointer disabled:opacity-40 disabled:cursor-not-allowed"
                    title="Tambah ke Keranjang"
                >
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M16 11V7a4 4 0 00-8 0v4M5 9h14l1 12H4L5 9z" />
                    </svg>
                    <span>+Cart</span>
                </button>
                <button
                    type="button"
                    wire:click="beliLangsung"
                    {{ $stokTotal <= 0 ? 'disabled' : '' }}
                    class="min-h-[44px] px-3.5 py-2 rounded-xl font-bold text-xs bg-up-primary hover:bg-indigo-600 text-white shadow-sm active:scale-95 transition-colors inline-flex items-center gap-1 cursor-pointer disabled:opacity-40 disabled:cursor-not-allowed"
                >
                    <span>Beli</span>
                    <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M13 10V3L4 14h7v7l9-11h-7z" />
                    </svg>
                </button>
            </div>
        </div>
    @endif
</div>
