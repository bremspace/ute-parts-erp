{{-- Single Unified Product Item (Supports Grid, List, and Compact views without triple DOM duplication) --}}
@php
    $p = $item['product'];
    $stok = $item['stok'];
    $price = $item['price'];
    $stockInfo = $item['stockInfo'];
    $thumbImg = $item['thumbImg'];
    $catDisplay = $item['catDisplay'];
    $catVal = $item['catVal'];
    $firstModel = $item['firstModel'];
    $fitSummary = $item['fitSummary'];
    $boxHarga = $item['boxHarga'];
@endphp

<article
    wire:key="shop-product-{{ $p->id }}"
    :class="{
        'group bg-up-bg-surface rounded-2xl border border-up-border hover:border-up-primary/45 shadow-sm hover:shadow-md transition-[border-color,box-shadow] duration-150 overflow-hidden flex flex-col h-full min-w-0 w-full relative': viewMode === 'grid',
        'group bg-up-bg-surface rounded-2xl border border-up-border hover:border-up-primary/45 shadow-sm p-3 sm:p-4 flex flex-col sm:flex-row sm:items-center justify-between gap-3 sm:gap-4 transition-[border-color,box-shadow] duration-150': viewMode === 'list',
        'px-3 py-2.5 sm:px-4 sm:py-3 flex flex-col lg:flex-row lg:items-center justify-between gap-2 hover:bg-up-bg-muted/40 transition-colors group': viewMode === 'compact'
    }"
>
    {{-- Left / Top Group: Media + Details --}}
    <div :class="{
        'flex-1 min-w-0': viewMode === 'grid',
        'flex items-center gap-3.5 min-w-0 flex-1': viewMode === 'list',
        'w-full lg:w-auto min-w-0 flex items-center gap-2.5 lg:gap-3': viewMode === 'compact'
    }">
        {{-- Compact-only Stock Status Dot --}}
        <span
            x-show="viewMode === 'compact'"
            x-cloak
            class="w-2 h-2 rounded-full shrink-0 {{ $stockInfo['is_available'] ? ($stockInfo['is_low'] ? 'bg-amber-500' : 'bg-emerald-500') : 'bg-rose-500' }}"
            aria-hidden="true"
        ></span>

        {{-- Unified Thumbnail Container --}}
        <div
            :class="{
                'relative w-full aspect-square bg-up-bg-muted overflow-hidden group/img': viewMode === 'grid',
                'relative w-16 h-16 sm:w-20 sm:h-20 rounded-xl bg-up-bg-muted shrink-0 overflow-hidden group/img border border-up-border-subtle': viewMode === 'list',
                'relative w-9 h-9 rounded-lg bg-up-bg-muted shrink-0 overflow-hidden border border-up-border-subtle': viewMode === 'compact'
            }"
        >
            <a href="{{ route('shop.detail', $p->slug) }}" class="w-full h-full flex items-center justify-center relative">
                @if($thumbImg)
                    <img
                        src="{{ $thumbImg }}"
                        alt="{{ $p->nama }}"
                        loading="{{ $lazyLoad ? 'lazy' : 'eager' }}"
                        decoding="async"
                        class="w-full h-full object-contain transition-transform duration-200 ease-out lg:group-hover/img:scale-105"
                        data-fallback="{{ $p->gambar }}"
                        data-fallback2="/images/default-product.svg"
                        onerror="const fb=this.dataset.fallback, fb2=this.dataset.fallback2; if(fb && this.src!==fb){this.src=fb;} else if(fb2 && this.src!==fb2){this.src=fb2;} else {this.style.display='none'; const ph=this.closest('a')?.querySelector('[data-img-placeholder]'); if(ph) ph.classList.remove('hidden');}"
                    >
                @endif
                <div data-img-placeholder class="flex flex-col items-center justify-center text-up-text-muted p-2 text-center {{ $thumbImg ? 'hidden' : '' }}">
                    <svg class="w-6 h-6 sm:w-8 sm:h-8 stroke-[1.25]" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M9 3v2m6-2v2M9 19v2m6-2v2M5 9H3m2 6H3m18-6h-2m2 6h-2M7 19h10a2 2 0 002-2V7a2 2 0 00-2-2H7a2 2 0 00-2 2v10a2 2 0 002 2zM9 9h6v6H9V9z" />
                    </svg>
                    <span x-show="viewMode === 'grid'" class="text-[11px] mt-1 font-semibold uppercase tracking-wider text-up-text-muted">{{ config('app.name', 'Bremspace') }}</span>
                </div>
            </a>

            @if($thumbImg)
                {{-- Touch & Mobile Zoom Button (44px safe tap area) --}}
                <button
                    type="button"
                    @click.prevent="openPreview('{{ $p->gambar ?: $thumbImg }}', '{{ addslashes($p->nama) }}')"
                    :class="viewMode === 'grid'
                        ? 'lg:hidden absolute top-1.5 right-1.5 z-20 inline-flex items-center justify-center w-11 h-11 rounded-full text-white cursor-zoom-in'
                        : 'absolute inset-0 z-20 flex items-center justify-center bg-slate-950/0 hover:bg-slate-950/55 text-white opacity-0 hover:opacity-100 transition-opacity duration-150 cursor-zoom-in'"
                    title="Lihat gambar {{ $p->nama }}"
                    aria-label="Lihat gambar {{ $p->nama }}"
                >
                    <span class="w-8 h-8 rounded-full bg-slate-900/80 flex items-center justify-center shadow-sm">
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0zM10 7v6m-3-3h6"/></svg>
                    </span>
                </button>

                {{-- Desktop Grid Zoom Overlay --}}
                <button
                    type="button"
                    x-show="viewMode === 'grid'"
                    @click.prevent="openPreview('{{ $p->gambar ?: $thumbImg }}', '{{ addslashes($p->nama) }}')"
                    class="hidden lg:flex absolute inset-0 z-20 flex-col items-center justify-end pb-3 bg-gradient-to-t from-slate-950/80 via-slate-950/15 to-transparent opacity-0 group-hover/img:opacity-100 transition-opacity duration-150 cursor-zoom-in"
                    title="Lihat gambar {{ $p->nama }}"
                >
                    <span class="max-w-[90%] rounded-xl bg-slate-900/90 px-3.5 py-2 text-center shadow-lg border border-white/15">
                        <span class="flex items-center justify-center gap-1.5 text-[11px] font-bold text-white">
                            <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0zM10 7v6m-3-3h6"/></svg>
                            <span>Lihat gambar</span>
                        </span>
                    </span>
                </button>
            @endif

            {{-- Discount / Out-of-stock Badge --}}
            @if($stok <= 0 || $price['diskon_nominal'] > 0)
                <div x-show="viewMode === 'grid'" class="absolute top-2 left-2 z-20 pointer-events-none">
                    @if($stok <= 0)
                        <span class="text-[11px] font-bold bg-rose-600 text-white px-2.5 py-0.5 rounded-full shadow-sm">Habis</span>
                    @elseif($price['diskon_nominal'] > 0)
                        <span class="text-[11px] font-bold bg-amber-600 text-white px-2.5 py-0.5 rounded-full shadow-sm tabular-nums">
                            -{{ number_format($price['diskon_nominal'] / $price['harga_dasar'] * 100, 0) }}%
                        </span>
                    @endif
                </div>
            @endif
        </div>

        {{-- Text Meta Block --}}
        <div :class="viewMode === 'grid' ? 'p-2.5 sm:p-3.5 space-y-1.5 min-w-0' : 'min-w-0 flex-1 space-y-1'">
            {{-- Category, Condition, SKU (shown cleanly on Grid desktop & List, SKU on Compact) --}}
            <div x-show="viewMode !== 'compact'" class="flex items-center gap-1.5 flex-wrap text-[11px] text-up-text-muted">
                <button
                    type="button"
                    wire:click="setFilterKategori('{{ $catVal }}')"
                    class="font-semibold uppercase tracking-wider truncate max-w-[120px] hover:text-up-primary transition-colors cursor-pointer"
                    title="Filter kategori {{ $catDisplay }}"
                >
                    {{ $catDisplay }}
                </button>
                @if($p->kondisi)
                    <span aria-hidden="true">&middot;</span>
                    <button
                        type="button"
                        wire:click="$set('filterKondisi', '{{ $p->kondisi }}')"
                        class="font-semibold uppercase hover:text-up-primary transition-colors cursor-pointer"
                    >
                        {{ $p->kondisi }}
                    </button>
                @endif
                @if($p->sku)
                    <span x-show="viewMode === 'list'" class="hidden sm:inline font-mono">({{ $p->sku }})</span>
                @endif
            </div>

            <h3 :class="viewMode === 'compact' ? 'text-xs sm:text-sm font-semibold text-up-text leading-snug break-words' : 'text-xs sm:text-sm font-bold text-up-text leading-snug break-words line-clamp-2 min-h-[2.25rem]'">
                <a href="{{ route('shop.detail', $p->slug) }}" class="hover:text-up-primary transition-colors">
                    {{ $p->nama }}
                </a>
                @if($p->sku)
                    <span x-show="viewMode === 'compact'" x-cloak class="text-[11px] font-mono font-normal text-up-text-muted ml-1.5">{{ $p->sku }}</span>
                @endif
            </h3>

            @if($firstModel)
                <button
                    type="button"
                    x-show="viewMode !== 'compact'"
                    wire:click="setFilterHpModel('{{ $firstModel }}')"
                    class="text-[11px] text-up-primary hover:underline font-medium truncate block text-left cursor-pointer max-w-full"
                    title="Filter kompatibilitas {{ $firstModel }}"
                >
                    Fit: {{ $fitSummary }}
                </button>
            @endif
        </div>
    </div>

    {{-- Right / Bottom Group: Price, Stock, CTA --}}
    <div :class="{
        'px-2.5 pb-2.5 sm:px-3.5 sm:pb-3.5 pt-2 mt-auto border-t border-up-border-subtle min-w-0 space-y-1.5': viewMode === 'grid',
        'flex items-center sm:flex-col sm:items-end justify-between sm:justify-center shrink-0 pt-2 sm:pt-0 border-t sm:border-t-0 border-up-border-subtle gap-2': viewMode === 'list',
        'w-full lg:w-auto flex items-center justify-between lg:justify-end gap-3 shrink-0 pl-4 lg:pl-0': viewMode === 'compact'
    }">
        <div :class="viewMode === 'list' ? 'sm:text-right space-y-0.5' : (viewMode === 'compact' ? 'flex items-center gap-2.5' : 'space-y-1')">
            @if($price['diskon_nominal'] > 0)
                <span x-show="viewMode !== 'compact'" class="block text-[11px] text-up-text-muted line-through tabular-nums truncate">
                    Rp {{ number_format($price['harga_dasar'], 0, ',', '.') }}
                </span>
            @endif

            <div class="flex items-center justify-between gap-2 min-w-0">
                <div class="min-w-0 flex-1">
                    <div class="text-sm sm:text-base font-bold text-up-text tracking-tight tabular-nums truncate">
                        Rp {{ number_format($price['harga'], 0, ',', '.') }}
                    </div>
                    @if($boxHarga !== null)
                        <span class="block text-[11px] text-up-text-muted font-normal tabular-nums truncate">/ box Rp {{ number_format($boxHarga, 0, ',', '.') }}</span>
                    @endif
                </div>

                @if($stok > 0)
                    <button
                        type="button"
                        x-show="viewMode === 'grid'"
                        wire:click="addToCart({{ $p->id }})"
                        wire:loading.attr="disabled"
                        wire:target="addToCart({{ $p->id }})"
                        class="shrink-0 inline-flex items-center justify-center w-11 h-11 sm:w-10 sm:h-10 rounded-xl bg-up-primary hover:bg-indigo-600 text-white transition-colors cursor-pointer active:scale-95 disabled:opacity-50"
                        title="Tambah ke Keranjang"
                        aria-label="Tambah {{ $p->nama }} ke Keranjang"
                    >
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M3 3h2l.4 2M7 13h10l4-8H5.4M7 13L5.4 5M7 13l-2.293 2.293c-.63.63-.184 1.707.707 1.707H17m0 0a2 2 0 100 4 2 2 0 000-4zm-8 2a2 2 0 11-4 0 2 2 0 014 0z" /></svg>
                    </button>
                @else
                    <span x-show="viewMode === 'grid'" class="text-[11px] font-semibold text-rose-600 dark:text-rose-400 shrink-0">Habis</span>
                @endif
            </div>

            <div class="flex items-center justify-between gap-1.5 text-[11px] min-w-0">
                <span class="inline-flex items-center gap-1.5 font-medium truncate {{ $stockInfo['is_available'] ? ($stockInfo['is_low'] ? 'text-amber-600 dark:text-amber-400 font-semibold' : 'text-emerald-600 dark:text-emerald-400') : 'text-rose-600 dark:text-rose-400' }}">
                    <span x-show="viewMode !== 'compact'" class="w-1.5 h-1.5 rounded-full shrink-0 {{ $stockInfo['is_available'] ? ($stockInfo['is_low'] ? 'bg-amber-500' : 'bg-emerald-500') : 'bg-rose-500' }}" aria-hidden="true"></span>
                    <span class="truncate">{{ $stockInfo['label'] }}</span>
                </span>
                @if(($webConfig['show_sold_counter'] ?? true) && (int) ($p->total_terjual ?? 0) > 0)
                    <span x-show="viewMode === 'grid'" class="text-up-text-muted tabular-nums hidden sm:inline shrink-0">{{ $p->total_terjual }} terjual</span>
                @endif
            </div>
        </div>

        {{-- List & Compact Action CTA --}}
        <div x-show="viewMode !== 'grid'" x-cloak>
            @if($stok > 0)
                <button
                    type="button"
                    wire:click="addToCart({{ $p->id }})"
                    wire:loading.attr="disabled"
                    wire:target="addToCart({{ $p->id }})"
                    class="min-h-[44px] sm:min-h-[38px] px-3.5 py-2 rounded-xl bg-up-primary hover:bg-indigo-600 text-white font-bold text-xs inline-flex items-center justify-center gap-1.5 shadow-sm transition-colors active:scale-95 cursor-pointer disabled:opacity-50"
                    title="Tambah ke Keranjang"
                >
                    <svg class="w-4 h-4 shrink-0" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M12 4v16m8-8H4" /></svg>
                    <span x-show="viewMode === 'list'">+ Keranjang</span>
                </button>
            @else
                <span class="inline-flex items-center px-3 py-2 rounded-xl bg-up-bg-muted text-up-text-muted font-semibold text-xs">
                    Stok Habis
                </span>
            @endif
        </div>
    </div>
</article>
