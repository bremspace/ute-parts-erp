<div
    class="mt-5 pt-4 border-t border-up-border"
    x-data="{
        quickObserver: null,
        init() {
            if (!this.$refs.quickSentinel || !this.$wire) return;
            this.quickObserver = new IntersectionObserver(async (entries) => {
                if (!entries[0].isIntersecting) return;
                const before = (this.$wire.get('quickProducts') || []).length;
                await this.$wire.call('loadMoreQuickProducts');
                const after = (this.$wire.get('quickProducts') || []).length;
                if (after === before) this.quickObserver.disconnect();
            }, { rootMargin: '160px 0px' });
            this.quickObserver.observe(this.$refs.quickSentinel);
        }
    }"
>
    <div class="flex items-end justify-between gap-2 mb-3">
        <div>
            <p class="text-xs font-bold uppercase tracking-wider text-up-text">Tambah Produk Cepat</p>
            <p class="text-[11px] text-up-text-muted">5 produk sekali gulir &middot; langsung masuk keranjang</p>
        </div>
        <span class="hidden sm:inline-flex px-2.5 py-0.5 rounded-lg text-[11px] font-semibold bg-up-primary/10 text-up-primary">Auto muat</span>
    </div>

    @if(!empty($quickProducts))
        @php $webKonsumenQuickSvc = app(\App\Modules\Marketplace\Services\WebKonsumenService::class); @endphp
        <div class="grid grid-cols-2 sm:grid-cols-3 lg:grid-cols-5 gap-2.5">
            @foreach($quickProducts as $produk)
                @php $quickStockInfo = $webKonsumenQuickSvc->formatStockDisplay((int) ($produk['stok'] ?? 0)); @endphp
                <div class="min-w-0 rounded-2xl border border-up-border bg-up-bg-surface p-2.5 flex flex-col gap-2 hover:border-up-primary/50 transition-colors">
                    <div class="w-full aspect-square rounded-xl bg-up-bg-muted overflow-hidden flex items-center justify-center">
                        @include('modules.marketplace.livewire.partials.product-image-preview', [
                            'url' => $produk['gambar'] ?? null,
                            'nama' => $produk['nama'] ?? '',
                            'class' => 'w-full h-full',
                        ])
                    </div>

                    <div class="min-w-0 flex-1 space-y-1">
                        <p class="text-xs font-bold leading-snug break-words text-up-text line-clamp-2" title="{{ $produk['nama'] ?? '' }}">{{ $produk['nama'] ?? '-' }}</p>
                        <div class="flex flex-wrap gap-1 text-[11px]">
                            @if(!empty($produk['sku']))
                                <span class="font-mono text-up-text-muted truncate max-w-full">{{ $produk['sku'] }}</span>
                            @endif
                            @if(!empty($produk['kategori']))
                                <span class="px-1.5 py-0.5 rounded bg-indigo-500/12 text-indigo-700 dark:text-indigo-300 font-semibold">{{ $produk['kategori'] }}</span>
                            @endif
                            @if(!empty($produk['kualitas']))
                                <span class="px-1.5 py-0.5 rounded bg-amber-500/12 text-amber-700 dark:text-amber-300 font-semibold">{{ $produk['kualitas'] }}</span>
                            @endif
                            @if(!empty($produk['brand']))
                                <span class="px-1.5 py-0.5 rounded bg-up-bg-muted text-up-text-secondary font-semibold">{{ $produk['brand'] }}</span>
                            @endif
                            @if(!empty($produk['kompatibel']))
                                <span class="px-1.5 py-0.5 rounded bg-emerald-500/12 text-emerald-700 dark:text-emerald-400 font-semibold truncate max-w-full" title="{{ $produk['kompatibel'] }}">{{ $produk['kompatibel'] }}</span>
                            @endif
                        </div>
                        <p class="text-xs font-bold text-up-primary tabular-nums">Rp {{ number_format((float) ($produk['harga'] ?? 0), 0, ',', '.') }}</p>
                        <p class="text-[11px] font-semibold {{ $quickStockInfo['is_available'] ? ($quickStockInfo['is_low'] ? 'text-amber-600 dark:text-amber-400' : 'text-emerald-600 dark:text-emerald-400') : 'text-rose-600 dark:text-rose-400' }}">{{ $quickStockInfo['label'] }}</p>
                    </div>

                    <button
                        type="button"
                        wire:click="tambahRekomendasi({{ (int) $produk['id'] }})"
                        wire:loading.attr="disabled"
                        wire:target="tambahRekomendasi({{ (int) $produk['id'] }})"
                        class="w-full min-h-[44px] sm:min-h-[38px] py-2 rounded-xl bg-up-primary/12 text-up-primary hover:bg-up-primary hover:text-white text-xs font-bold transition-colors cursor-pointer disabled:opacity-50"
                        aria-label="Tambah {{ $produk['nama'] ?? 'produk' }} ke keranjang"
                    >
                        + Tambah
                    </button>
                </div>
            @endforeach
        </div>
    @else
        <div class="p-4 rounded-xl bg-up-bg-muted/60 border border-up-border-subtle text-center text-xs text-up-text-muted">
            Belum ada produk siap jual.
        </div>
    @endif

    <div x-ref="quickSentinel" class="h-3"></div>

    <div class="mt-2 text-center">
        @if($quickHasMore)
            <button
                type="button"
                wire:click="loadMoreQuickProducts"
                wire:loading.attr="disabled"
                wire:target="loadMoreQuickProducts"
                class="min-h-[44px] px-4 py-2 rounded-xl bg-up-bg-surface border border-up-border text-xs font-bold text-up-text-secondary hover:border-up-primary/50 hover:text-up-primary transition-colors cursor-pointer disabled:opacity-50"
            >
                <span wire:loading.remove wire:target="loadMoreQuickProducts">Muat 5 produk berikutnya…</span>
                <span wire:loading wire:target="loadMoreQuickProducts">Memuat…</span>
            </button>
        @else
            <p class="text-[11px] text-up-text-muted">Semua produk tersedia sudah ditampilkan.</p>
        @endif
    </div>
</div>
