@if($searchSuggestions->isNotEmpty())
    <div x-show="suggestionsOpen"
         x-cloak
         x-transition:enter="transition-opacity ease-[cubic-bezier(0.23,1,0.32,1)] duration-150"
         x-transition:enter-start="opacity-0"
         x-transition:enter-end="opacity-100"
         x-transition:leave="transition-opacity ease-[cubic-bezier(0.23,1,0.32,1)] duration-100"
         x-transition:leave-start="opacity-100"
         x-transition:leave-end="opacity-0"
         x-ref="suggestionPanel"
         class="ui-v2 absolute left-0 right-0 top-full mt-2 z-[80] rounded-2xl bg-up-bg-surface border border-up-border shadow-2xl overflow-y-auto overscroll-contain"
         style="max-height: min(70vh, 420px); touch-action: pan-y; -webkit-overflow-scrolling: touch;">
        <div class="sticky top-0 z-20 px-3.5 py-2 text-[11px] font-bold uppercase tracking-wider text-up-text-muted bg-up-bg-surface border-b border-up-border-subtle">
            Saran produk
        </div>
        <div class="divide-y divide-up-border-subtle">
            @foreach($searchSuggestions as $s)
                <a href="{{ route('shop.detail', $s['slug']) }}"
                   @click="suggestionsOpen = false"
                   class="flex items-center gap-3 px-3.5 py-2.5 hover:bg-up-bg-muted/60 transition-colors cursor-pointer">
                    <span class="w-10 h-10 shrink-0 rounded-xl bg-up-bg-muted border border-up-border overflow-hidden flex items-center justify-center">
                        @if($s['gambar'])
                            <img src="{{ $s['gambar'] }}" alt="" class="w-full h-full object-contain" loading="{{ ($lazyLoad ?? true) ? 'lazy' : 'eager' }}" decoding="async">
                        @else
                            <svg class="w-4 h-4 text-up-text-muted" fill="none" stroke="currentColor" stroke-width="1.5" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M20 7l-8-4-8 4m8-4v10l-8 4m0-10L4 7m8 4v10M4 7v10l8 4" /></svg>
                        @endif
                    </span>
                    <span class="min-w-0 flex-1">
                        <span class="block text-xs font-semibold text-up-text leading-snug break-words">{{ $s['nama'] }}</span>
                        <span class="block text-[11px] text-up-text-muted font-mono truncate">{{ $s['sku'] ?: '-' }}</span>
                        <span class="mt-1 flex items-center gap-1.5 flex-wrap text-[11px] leading-snug">
                            @if(!empty($s['kategori']))
                                <span class="px-1.5 py-0.5 rounded bg-up-bg-muted text-up-text-secondary font-medium truncate max-w-[110px]" title="{{ $s['kategori'] }}">{{ $s['kategori'] }}</span>
                            @endif
                            @if(!empty($s['kualitas']))
                                <span class="px-1.5 py-0.5 rounded bg-up-primary/12 text-up-primary font-semibold truncate max-w-[100px]" title="Kualitas {{ $s['kualitas'] }}">{{ $s['kualitas'] }}</span>
                            @endif
                            @if(!empty($s['kompatibel']))
                                <span class="inline-flex items-center gap-1 rounded bg-emerald-500/12 px-1.5 py-0.5 text-emerald-700 dark:text-emerald-400 font-semibold max-w-full">
                                    <span class="truncate max-w-[180px]" x-show="!isFitExpanded({{ $loop->index }})" title="Persamaan: {{ $s['kompatibel'] }}">
                                        Persamaan: {{ $s['kompatibel_short'] }}
                                    </span>
                                    <span class="break-words leading-snug" x-show="isFitExpanded({{ $loop->index }})" x-cloak>
                                        Persamaan: {{ $s['kompatibel'] }}
                                    </span>
                                    @if(!empty($s['kompatibel_need_expand']))
                                        <button type="button"
                                                @click.stop.prevent="toggleFit({{ $loop->index }})"
                                                class="shrink-0 rounded px-1 text-[11px] font-bold text-emerald-700 dark:text-emerald-400 hover:bg-emerald-500/20 cursor-pointer inline-flex items-center gap-0.5"
                                                :aria-expanded="isFitExpanded({{ $loop->index }})">
                                            <span x-text="isFitExpanded({{ $loop->index }}) ? 'Tutup' : 'Lainnya'">Lainnya</span>
                                            <svg class="inline w-3 h-3 transition-transform duration-150" :class="isFitExpanded({{ $loop->index }}) ? 'rotate-180' : ''" fill="none" stroke="currentColor" stroke-width="2.5" viewBox="0 0 24 24" aria-hidden="true">
                                                <path stroke-linecap="round" stroke-linejoin="round" d="M19 9l-7 7-7-7" />
                                            </svg>
                                        </button>
                                    @endif
                                </span>
                            @endif
                        </span>
                    </span>
                    <span class="shrink-0 flex flex-col items-end gap-1">
                        <span class="block text-xs font-bold text-up-primary tabular-nums">Rp {{ number_format($s['harga'], 0, ',', '.') }}</span>
                        <span class="block text-[11px] font-medium {{ $s['stok'] > 0 ? 'text-emerald-600 dark:text-emerald-400' : 'text-rose-600 dark:text-rose-400' }}">{{ $s['stok'] > 0 ? 'Ready' : 'Habis' }}</span>
                        @if($s['stok'] > 0)
                            <button type="button"
                                    wire:click.stop="addToCart({{ $s['id'] }})"
                                    wire:loading.attr="disabled"
                                    wire:target="addToCart({{ $s['id'] }})"
                                    aria-label="Tambah {{ $s['nama'] }} ke keranjang"
                                    title="Tambah ke keranjang"
                                    class="min-w-[44px] min-h-[44px] sm:min-w-[34px] sm:min-h-[34px] rounded-xl bg-up-primary/12 text-up-primary hover:bg-up-primary hover:text-white flex items-center justify-center font-bold cursor-pointer transition-colors active:scale-95 disabled:opacity-50">
                                <svg wire:loading.remove wire:target="addToCart({{ $s['id'] }})" class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M12 4v16m8-8H4"/></svg>
                                <svg wire:loading wire:target="addToCart({{ $s['id'] }})" class="w-3.5 h-3.5 animate-spin" fill="none" viewBox="0 0 24 24" aria-hidden="true">
                                    <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="3"></circle>
                                    <path class="opacity-90" fill="currentColor" d="M4 12a8 8 0 018-8v3a5 5 0 00-5 5H4z"></path>
                                </svg>
                            </button>
                        @endif
                    </span>
                </a>
            @endforeach
        </div>

        @if($suggestionHasMore)
            <div x-ref="suggestionSentinel"
                 x-init="initSuggestionScroll()"
                 class="px-3 py-2.5 text-center border-t border-up-border-subtle">
                <button type="button"
                        wire:click="loadMoreSuggestions"
                        wire:loading.attr="disabled"
                        wire:target="loadMoreSuggestions"
                        class="min-h-[44px] sm:min-h-[34px] px-3.5 py-1.5 rounded-xl text-[11px] font-bold text-up-primary bg-up-primary/10 hover:bg-up-primary/15 cursor-pointer disabled:opacity-50 transition-colors">
                    <span wire:loading.remove wire:target="loadMoreSuggestions">Muat lebih banyak hasil…</span>
                    <span wire:loading wire:target="loadMoreSuggestions">Memuat…</span>
                </button>
                <p class="mt-1 text-[11px] text-up-text-muted">Gulir ke bawah untuk memuat otomatis</p>
            </div>
        @endif

        <button type="button"
                @click="suggestionsOpen = false; document.getElementById('katalog-produk')?.scrollIntoView({ behavior: 'smooth' })"
                class="sticky bottom-0 z-20 w-full min-h-[44px] px-3.5 py-2.5 text-xs font-bold text-up-primary bg-up-bg-surface border-t border-up-border hover:bg-up-primary/10 cursor-pointer transition-colors">
            Lihat semua hasil untuk "{{ $search }}"
        </button>
    </div>
@endif
