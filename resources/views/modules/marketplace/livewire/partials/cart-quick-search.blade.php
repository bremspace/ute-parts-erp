<div
    class="mt-4 pt-4 border-t border-up-border"
    x-data="{
        cartSuggestOpen: false,
        cartSuggestPos: { top: 0, left: 0, width: 0, max: 0, up: false },
        positionCartSuggest() {
            const input = this.$refs.cartSearchInput;
            if (!input) return;
            const r = input.getBoundingClientRect();
            const gap = 8;
            const bottomReserve = 84;
            const spaceBelow = window.innerHeight - r.bottom - bottomReserve - gap;
            const spaceAbove = r.top - gap - 8;
            const up = spaceBelow < 220 && spaceAbove > spaceBelow;
            const top = up ? r.top - gap : r.bottom + gap;
            const max = Math.min(360, up ? spaceAbove : spaceBelow);
            this.cartSuggestPos = {
                top: top,
                left: r.left,
                width: r.width,
                max: Math.max(140, max),
                up: up
            };
        }
    }"
    @click.outside="cartSuggestOpen = false"
    @keydown.escape.window="cartSuggestOpen = false"
    @scroll.window="if (cartSuggestOpen) positionCartSuggest()"
    @resize.window="if (cartSuggestOpen) positionCartSuggest()"
>
    <div class="flex items-center justify-between gap-2 mb-2">
        <p class="text-[11px] font-bold uppercase tracking-wider text-up-text-muted">Tambah produk cepat</p>
        <span class="text-[11px] text-up-text-muted">Langsung tambah</span>
    </div>

    <div class="relative">
        <div class="relative">
            <svg class="absolute left-3.5 top-1/2 -translate-y-1/2 w-4 h-4 text-up-text-muted pointer-events-none" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true">
                <path stroke-linecap="round" stroke-linejoin="round" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z" />
            </svg>

            <input
                x-ref="cartSearchInput"
                type="search"
                wire:model.live.debounce.250ms="cartSearch"
                wire:loading.class="opacity-60"
                @focus="cartSuggestOpen = true; positionCartSuggest()"
                @input="cartSuggestOpen = true; positionCartSuggest()"
                placeholder="Cari LCD, baterai, SKU, atau tipe HP…"
                autocomplete="off"
                aria-label="Cari produk untuk ditambahkan ke keranjang"
                class="ui-input-native w-full min-h-[44px] pl-10 pr-11 rounded-xl bg-up-bg-input border border-up-border text-base sm:text-xs text-up-text placeholder:text-up-text-muted outline-none focus:border-up-primary focus:ring-2 focus:ring-up-primary/20 transition-colors [appearance:textfield] [&::-webkit-search-cancel-button]:hidden"
            >

            @if($cartSearch !== '')
                <button
                    type="button"
                    wire:click="$set('cartSearch', '')"
                    @click.stop="cartSuggestOpen = false"
                    aria-label="Hapus pencarian"
                    class="absolute right-0.5 top-1/2 -translate-y-1/2 w-10 h-10 rounded-lg text-up-text-muted hover:text-rose-600 flex items-center justify-center cursor-pointer transition-colors"
                >
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12"/></svg>
                </button>
            @endif

            <svg wire:loading wire:target="cartSearch" class="absolute right-10 top-1/2 -translate-y-1/2 w-3.5 h-3.5 text-up-primary animate-spin pointer-events-none" fill="none" viewBox="0 0 24 24" aria-hidden="true">
                <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="3"></circle>
                <path class="opacity-90" fill="currentColor" d="M4 12a8 8 0 018-8v3a5 5 0 00-5 5H4z"></path>
            </svg>
        </div>

        @if(mb_strlen(trim($cartSearch)) >= 2)
            <div
                x-show="cartSuggestOpen"
                x-cloak
                x-transition.opacity
                :style="`top:${cartSuggestPos.top}px; left:${cartSuggestPos.left}px; width:${cartSuggestPos.width}px; max-height:${cartSuggestPos.max}px`"
                :class="cartSuggestPos.up ? '-translate-y-full' : ''"
                class="fixed z-[80] rounded-2xl bg-up-bg-surface border border-up-border shadow-2xl overflow-y-auto overscroll-contain"
            >
                @if(count($cartSearchSuggestions) > 0)
                    @php $webKonsumenSearchSvc = app(\App\Modules\Marketplace\Services\WebKonsumenService::class); @endphp
                    <div class="p-1.5 space-y-1">
                        @foreach($cartSearchSuggestions as $suggestion)
                            @php $searchStockInfo = $webKonsumenSearchSvc->formatStockDisplay((int) ($suggestion['stok'] ?? 0)); @endphp
                            <div class="flex items-center gap-2.5 p-2 rounded-xl hover:bg-up-bg-muted/60 transition-colors">
                                @include('modules.marketplace.livewire.partials.product-image-preview', [
                                    'url' => $suggestion['gambar'] ?? null,
                                    'nama' => $suggestion['nama'],
                                    'class' => 'w-10 h-10',
                                ])

                                <div class="min-w-0 flex-1">
                                    <p class="text-xs font-bold leading-snug break-words text-up-text">{{ $suggestion['nama'] }}</p>
                                    <div class="flex items-center gap-1.5 flex-wrap text-[11px] mt-0.5">
                                        @if(!empty($suggestion['sku']))
                                            <span class="font-mono text-up-text-muted">{{ $suggestion['sku'] }}</span>
                                        @endif
                                        <span class="font-semibold {{ $searchStockInfo['is_available'] ? ($searchStockInfo['is_low'] ? 'text-amber-600 dark:text-amber-400' : 'text-emerald-600 dark:text-emerald-400') : 'text-rose-600 dark:text-rose-400' }}">{{ $searchStockInfo['label'] }}</span>
                                    </div>
                                    <p class="text-xs font-bold text-up-primary tabular-nums mt-0.5">
                                        Rp {{ number_format($suggestion['harga'], 0, ',', '.') }}
                                    </p>
                                </div>

                                <button
                                    type="button"
                                    wire:click="tambahDariPencarian({{ $suggestion['id'] }})"
                                    wire:loading.attr="disabled"
                                    wire:target="tambahDariPencarian({{ $suggestion['id'] }})"
                                    @click="cartSuggestOpen = false"
                                    aria-label="Tambah {{ $suggestion['nama'] }} ke keranjang"
                                    class="min-w-[44px] min-h-[44px] sm:min-w-[38px] sm:min-h-[38px] shrink-0 rounded-xl bg-up-primary/12 text-up-primary hover:bg-up-primary hover:text-white flex items-center justify-center font-bold cursor-pointer transition-colors active:scale-95 disabled:opacity-50"
                                >
                                    <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2.25" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M12 4v16m8-8H4"/></svg>
                                </button>
                            </div>
                        @endforeach
                    </div>
                @else
                    <div class="px-4 py-5 text-center">
                        <p class="text-xs font-bold text-up-text">Produk tidak ditemukan</p>
                        <p class="text-[11px] text-up-text-muted mt-0.5">Coba kata kunci lain, misalnya tipe HP atau SKU.</p>
                    </div>
                @endif
            </div>
        @endif
    </div>

    @if(mb_strlen(trim($cartSearch)) < 2)
        <p class="mt-1.5 px-1 text-[11px] text-up-text-muted">Ketik minimal 2 karakter untuk melihat saran produk.</p>
    @endif
</div>
