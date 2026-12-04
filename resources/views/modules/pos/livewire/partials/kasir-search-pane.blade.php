{{-- Dropdown / Fullscreen Search Results Panel (Zero backdrop-blur, 60fps mobile/desktop) --}}
<div
    x-show="searchOpen"
    x-transition:enter="transition-[opacity,transform] ease-[cubic-bezier(0.32,0.72,0,1)] duration-200"
    x-transition:enter-start="opacity-0 translate-y-2 sm:scale-[0.99]"
    x-transition:enter-end="opacity-100 translate-y-0 sm:scale-100"
    x-transition:leave="transition-[opacity,transform] ease-[cubic-bezier(0.23,1,0.32,1)] duration-150"
    x-transition:leave-start="opacity-100 translate-y-0 sm:scale-100"
    x-transition:leave-end="opacity-0 translate-y-2 sm:scale-[0.99]"
    class="fixed inset-0 z-50 sm:absolute sm:inset-auto sm:left-0 sm:right-0 sm:w-full sm:top-full sm:mt-2 origin-top bg-up-bg-surface border-0 sm:border border-up-border rounded-none sm:rounded-2xl shadow-xl overflow-hidden h-dvh sm:h-auto sm:max-h-[75vh] flex flex-col overscroll-contain"
    x-cloak
>
    {{-- Dedicated Mobile Search Header (sm:hidden) --}}
    <div class="sm:hidden p-2.5 bg-up-bg-surface border-b border-up-border flex flex-col gap-2 shrink-0 pt-[max(env(safe-area-inset-top,0px),0.625rem)]">
        <div class="flex items-center gap-2">
            <button
                type="button"
                @click="searchOpen = false"
                class="w-11 h-11 rounded-xl text-up-text-secondary hover:bg-up-bg-muted active:scale-95 transition-transform flex items-center justify-center cursor-pointer shrink-0"
                aria-label="Tutup pencarian"
            >
                <svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M15 19l-7-7 7-7" />
                </svg>
            </button>

            <div class="relative flex-1">
                <input
                    type="text"
                    wire:model.live.debounce.300ms="search"
                    wire:keydown.enter="scanEnter"
                    placeholder="Cari produk / scan barcode..."
                    class="ui-input-native w-full pl-9 pr-10 py-2 rounded-xl bg-up-bg-input border border-up-border text-base font-medium text-up-text placeholder:text-up-text-muted min-h-[44px] focus:outline-none focus:border-up-primary focus:ring-2 focus:ring-up-primary/20"
                    autofocus
                />
                <div class="absolute left-3 top-1/2 -translate-y-1/2 text-up-text-muted pointer-events-none">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="1.75" viewBox="0 0 24 24" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z" />
                    </svg>
                </div>
                @if(strlen($search) > 0)
                    <button
                        type="button"
                        wire:click="$set('search', '')"
                        class="absolute right-1 top-1/2 -translate-y-1/2 w-9 h-9 flex items-center justify-center rounded-lg text-up-text-muted hover:text-up-text cursor-pointer"
                        aria-label="Bersihkan pencarian"
                    >
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12" />
                        </svg>
                    </button>
                @endif
            </div>

            <button
                type="button"
                @click="if (window.uteBarcode && window.uteBarcode.openCameraScanner) { window.uteBarcode.openCameraScanner({ title: 'Scan Barcode Produk', continuous: true, onScan: (code) => { if (typeof $wire !== 'undefined' && typeof $wire.scanBarcodeDirect === 'function') { $wire.scanBarcodeDirect(code); } else { $wire.set('search', code); } } }); }"
                class="w-11 h-11 rounded-xl bg-up-primary/12 text-up-primary border border-up-primary/25 hover:bg-up-primary/20 active:scale-95 transition-transform flex items-center justify-center cursor-pointer shrink-0"
                title="Buka Kamera Barcode"
                aria-label="Scan barcode kamera"
            >
                <svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="1.75" viewBox="0 0 24 24" aria-hidden="true">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M12 4v1m6 11h2m-6 0h-2v4m0-11v3m0 0h.01M12 12h4.01M16 20h4M4 12h4m12 0h.01M5 8h2a1 1 0 001-1V5a1 1 0 00-1-1H5a1 1 0 00-1 1v2a1 1 0 001 1zm12 0h2a1 1 0 001-1V5a1 1 0 00-1-1h-2a1 1 0 00-1 1v2a1 1 0 001 1zM5 20h2a1 1 0 001-1v-2a1 1 0 00-1-1H5a1 1 0 00-1 1v2a1 1 0 001 1z" />
                </svg>
            </button>

            <button
                type="button"
                @click="mobileFilterOpen = true"
                class="w-11 h-11 rounded-xl border border-up-border hover:bg-up-bg-muted active:scale-95 transition-transform flex items-center justify-center cursor-pointer relative shrink-0 text-up-text"
                title="Buka Filter Katalog"
                aria-label="Filter produk"
            >
                <svg class="w-5 h-5 text-up-primary" fill="none" stroke="currentColor" stroke-width="1.75" viewBox="0 0 24 24" aria-hidden="true">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M12 6V4m0 2a2 2 0 100 4m0-4a2 2 0 110 4m-6 8a2 2 0 100-4m0 4a2 2 0 110-4m0 4v2m0-6V4m6 6v10m6-2a2 2 0 100-4m0 4a2 2 0 110-4m0 4v2m0-6V4"/>
                </svg>
                @if(collect($visibleFilters)->contains(true))
                    <span class="absolute top-2 right-2 w-2 h-2 rounded-full bg-up-primary ring-2 ring-up-bg-surface"></span>
                @endif
            </button>
        </div>

        {{-- Mobile Active Filter Pills Strip --}}
        <div class="flex items-center gap-1.5 overflow-x-auto no-scrollbar text-xs">
            <span class="px-2.5 py-1 rounded-full bg-up-primary/12 text-up-primary font-semibold tabular-nums shrink-0 leading-snug">
                {{ count($products) }}{{ $adaLebihBanyak ? '+' : '' }} item
            </span>
            @if($filterKategoriId)
                <span class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-full bg-up-bg-muted text-up-text font-medium shrink-0">
                    <span>Kat: {{ $kategoriList->flatMap(fn($k) => collect([$k])->merge($k->children))->firstWhere('id', $filterKategoriId)?->nama ?? 'Dipilih' }}</span>
                    <button type="button" wire:click="$set('filterKategoriId', null)" class="text-up-text-muted hover:text-up-red cursor-pointer" aria-label="Hapus filter kategori">
                        <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12"/></svg>
                    </button>
                </span>
            @endif
            @if($filterBrandId)
                <span class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-full bg-up-bg-muted text-up-text font-medium shrink-0">
                    <span>Brand: {{ $brandList->firstWhere('id', $filterBrandId)?->nama ?? 'Dipilih' }}</span>
                    <button type="button" wire:click="$set('filterBrandId', null)" class="text-up-text-muted hover:text-up-red cursor-pointer" aria-label="Hapus filter brand">
                        <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12"/></svg>
                    </button>
                </span>
            @endif
            @if($filterBrandKompatibel)
                <span class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-full bg-up-bg-muted text-up-text font-medium shrink-0">
                    <span>Merk HP: {{ $filterBrandKompatibel }}</span>
                    <button type="button" wire:click="$set('filterBrandKompatibel', null)" class="text-up-text-muted hover:text-up-red cursor-pointer" aria-label="Hapus filter merk HP">
                        <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12"/></svg>
                    </button>
                </span>
            @endif
            @if($filterModelKompatibel)
                <span class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-full bg-up-bg-muted text-up-text font-medium shrink-0">
                    <span>Tipe HP: {{ \App\Modules\Wms\Models\TipeHp::resolveLabelForModel($filterModelKompatibel, $filterBrandKompatibel ?? null) }}</span>
                    <button type="button" wire:click="$set('filterModelKompatibel', null)" class="text-up-text-muted hover:text-up-red cursor-pointer" aria-label="Hapus filter tipe HP">
                        <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12"/></svg>
                    </button>
                </span>
            @endif
            @if($filterStokStatus !== 'semua')
                <span class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-full bg-emerald-500/12 text-emerald-700 dark:text-emerald-400 border border-emerald-500/25 font-semibold uppercase text-[11px] shrink-0">
                    <span>Stok: {{ $filterStokStatus }}</span>
                    <button type="button" wire:click="$set('filterStokStatus', 'semua')" class="hover:text-up-red cursor-pointer" aria-label="Reset filter stok">
                        <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12"/></svg>
                    </button>
                </span>
            @endif
        </div>
    </div>

    {{-- Desktop Header (hidden sm:flex) --}}
    <div class="hidden sm:flex px-4 py-2.5 bg-up-bg-muted border-b border-up-border items-center justify-between text-xs shrink-0">
        <div class="flex items-center gap-2">
            <span class="font-semibold text-up-text flex items-center gap-1.5">
                <svg class="w-4 h-4 text-up-primary" fill="none" stroke="currentColor" stroke-width="1.75" viewBox="0 0 24 24" aria-hidden="true">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z" />
                </svg>
                {{ strlen($search) > 0 ? 'Hasil Pencarian Produk' : 'Katalog Produk Cepat' }}
            </span>
            <span class="px-2 py-0.5 rounded-full bg-up-primary/12 text-up-primary font-semibold text-[11px] tabular-nums border border-up-primary/25 leading-snug">
                {{ count($products) }}{{ $adaLebihBanyak ? '+' : '' }} item
            </span>
        </div>
        <button
            type="button"
            @click="searchOpen = false"
            class="inline-flex items-center gap-1.5 text-xs font-medium text-up-text-secondary hover:text-up-text cursor-pointer px-2.5 py-1.5 rounded-lg hover:bg-up-bg-surface border border-transparent hover:border-up-border transition-colors min-h-[34px]"
        >
            <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true">
                <path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12" />
            </svg>
            <span>Tutup (ESC)</span>
        </button>
    </div>

    <div
        class="overflow-y-auto divide-y divide-up-border-subtle p-1.5 sm:p-2 overscroll-contain flex-1 min-h-0"
        @scroll.passive="if ($wire.adaLebihBanyak && !window._posLoadingMore && ($el.scrollHeight - $el.scrollTop - $el.clientHeight < 350)) { window._posLoadingMore = true; $wire.call('muatLebihBanyak').finally(() => { window._posLoadingMore = false; }); }"
    >
        <div wire:loading.delay wire:target="search" class="p-3 space-y-2">
            <x-ui.skeleton variant="card" />
            <x-ui.skeleton variant="card" />
        </div>

        @php
            $pricingSvc = app(\App\Modules\Pos\Services\PricingService::class);
            $gudangDipilih = (bool) $selectedGudangId;
            $namaGudangAktif = $selectedGudangId ? $gudangs->firstWhere('id', $selectedGudangId)?->nama : null;
        @endphp

        @forelse($products as $prod)
            @php
                $stokTotal = $stokPerProduk[$prod->id] ?? (\App\Modules\Pos\Livewire\PosKasir::STOK_TANPA_GUDANG);
                $stokKosong = $stokTotal <= 0;
                $alasanTidakBisaDipilih = ! $gudangDipilih
                    ? 'Pilih gudang terlebih dahulu untuk melihat stok & memilih produk ini.'
                    : "Stok {$prod->nama} habis di gudang ini — tidak bisa dipilih. Pilih gudang lain yang punya stok.";
                $pricing = $pricingSvc->resolve($prod, $customer);
                $baseHarga = (float) $pricing['harga'];
                $satuanDasar = strtoupper($prod->satuan ?: 'PCS');
                $satuanList = $prod->satuanKonversi ?? collect();
                $posisiRak = !empty($rakPerProduk[$prod->id]) ? implode(', ', $rakPerProduk[$prod->id]) : null;
                $thModels = $prod->daftar_kompatibel;
            @endphp
            <div
                wire:key="search-product-{{ $prod->id }}"
                @if($stokKosong)
                    role="button"
                    aria-disabled="true"
                    title="{{ $alasanTidakBisaDipilih }}"
                @endif
                class="p-2 sm:p-2.5 rounded-xl transition-colors duration-150 flex flex-col gap-1.5 {{ $stokKosong ? 'opacity-65 bg-up-bg-muted/40' : 'hover:bg-up-bg-muted/60' }}"
            >
                <div class="flex items-start justify-between gap-2.5">
                    <div class="min-w-0 flex items-start gap-2.5 flex-1">
                        <div class="w-10 h-10 rounded-lg bg-up-bg-muted border border-up-border shrink-0 flex items-center justify-center overflow-hidden">
                            @if($prod->thumbnail_url ?: $prod->gambar)
                                <img src="{{ $prod->thumbnail_url ?: $prod->gambar }}" alt="{{ $prod->nama }}" class="w-full h-full object-cover" onerror="this.style.display='none'; this.nextElementSibling.classList.remove('hidden');">
                                <div class="hidden w-full h-full items-center justify-center text-up-text-muted">
                                    <svg class="w-4 h-4 opacity-50" fill="none" stroke="currentColor" stroke-width="1.75" viewBox="0 0 24 24" aria-hidden="true">
                                        <path stroke-linecap="round" stroke-linejoin="round" d="M4 16l4.586-4.586a2 2 0 012.828 0L16 16m-2-2l1.586-1.586a2 2 0 012.828 0L20 14m-6-6h.01M6 20h12a2 2 0 002-2V6a2 2 0 00-2-2H6a2 2 0 00-2 2v12a2 2 0 002 2z"/>
                                    </svg>
                                </div>
                            @else
                                <svg class="w-5 h-5 text-up-text-muted opacity-60" fill="none" stroke="currentColor" stroke-width="1.75" viewBox="0 0 24 24" aria-hidden="true">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M20 7l-8-4-8 4m16 0l-8 4m8-4v10l-8 4m0-10L4 7m8 4v10M4 7v10l8 4" />
                                </svg>
                            @endif
                        </div>

                        <div class="min-w-0 flex-1">
                            <div class="flex items-center gap-1.5 flex-wrap mb-0.5">
                                <span class="font-mono text-[11px] font-semibold text-up-text-secondary bg-up-bg-muted px-1.5 py-0.5 rounded border border-up-border">
                                    {{ $prod->sku }}
                                </span>
                                <span class="text-[11px] uppercase font-medium text-up-text-muted bg-up-bg-muted/80 px-1.5 py-0.5 rounded">
                                    {{ $prod->kategoriRelasi?->nama ?? $prod->kategori ?? 'Sparepart' }}
                                </span>
                                @if($prod->brand?->nama ?? $prod->brand)
                                    <span class="text-[11px] font-medium text-up-text-secondary bg-up-bg-muted px-1.5 py-0.5 rounded">
                                        {{ $prod->brand?->nama ?? $prod->brand }}
                                    </span>
                                @endif
                                @if($prod->supplier?->nama)
                                    <span class="text-[11px] font-medium text-amber-600 dark:text-amber-400" title="Suplier: {{ $prod->supplier->nama }}">
                                        {{ $prod->supplier->nama }}
                                    </span>
                                @endif
                                @if($selectedGudangId && $namaGudangAktif)
                                    <span class="text-[11px] font-medium text-sky-600 dark:text-sky-400" title="Gudang: {{ $namaGudangAktif }}">
                                        {{ $namaGudangAktif }}
                                    </span>
                                @endif
                                @if($posisiRak)
                                    <span class="text-[11px] font-medium text-up-primary" title="Posisi Rak: {{ $posisiRak }}">
                                        Rak: {{ $posisiRak }}
                                    </span>
                                @endif
                                <span class="text-[11px] font-medium text-up-text-muted">
                                    {{ $satuanDasar }}
                                </span>
                            </div>

                            <h4 class="font-semibold text-xs sm:text-sm text-up-text leading-snug break-words">
                                {{ $prod->nama }}
                            </h4>

                            @if($thModels->isNotEmpty())
                                <p class="text-[11px] font-medium text-up-primary/85 mt-0.5 leading-snug" title="{{ $thModels->join(', ') }}">
                                    Kompatibel: {{ $thModels->take(3)->join(', ') }}{{ $thModels->count() > 3 ? ' +'.($thModels->count() - 3) : '' }}
                                </p>
                            @endif
                        </div>
                    </div>

                    <div class="text-right shrink-0 flex flex-col items-end gap-1">
                        @if(($pricing['diskon_nominal'] ?? 0) > 0)
                            <div class="flex items-center gap-1.5">
                                <span class="text-[11px] text-up-text-muted line-through tabular-nums">
                                    Rp {{ number_format($pricing['harga_dasar'], 0, ',', '.') }}
                                </span>
                                @if(!empty($pricing['tier']))
                                    <span class="px-1.5 py-0.5 rounded-full text-[11px] font-semibold bg-up-primary/12 text-up-primary border border-up-primary/25 leading-snug">
                                        {{ $pricing['tier'] }}
                                    </span>
                                @endif
                            </div>
                        @endif
                        <span class="text-xs sm:text-sm font-bold text-emerald-600 dark:text-emerald-400 tabular-nums">
                            Rp {{ number_format($baseHarga, 0, ',', '.') }}
                            <span class="text-[11px] font-normal text-up-text-muted">/{{ $satuanDasar }}</span>
                        </span>
                        @if(($pricing['diskon_nominal'] ?? 0) > 0)
                            <span class="text-[11px] font-semibold text-emerald-600 dark:text-emerald-400 tabular-nums">
                                Hemat Rp {{ number_format($pricing['diskon_nominal'], 0, ',', '.') }}
                            </span>
                        @endif

                        @if($stokKosong)
                            <x-ui.badge status="batal" size="xs">
                                {{ $gudangDipilih ? 'Stok kosong' : 'Pilih gudang dulu' }}
                            </x-ui.badge>
                            <span class="hidden">{{ $alasanTidakBisaDipilih }}</span>
                        @else
                            <div class="flex items-center gap-1.5 mt-1 flex-wrap justify-end">
                                <x-ui.stock-gauge :stok="$stokTotal" :min="5" />
                                <button
                                    type="button"
                                    wire:click="addToCart({{ $prod->id }})"
                                    @click="searchOpen = false"
                                    title="Tambah 1 {{ $satuanDasar }}"
                                    class="min-h-[44px] sm:min-h-[32px] px-3 sm:px-2.5 rounded-lg text-xs font-semibold bg-up-primary hover:bg-up-primary-dark text-white cursor-pointer transition-transform duration-150 active:scale-[0.97] flex items-center justify-center gap-1"
                                >
                                    <span>+ {{ $satuanDasar }}</span>
                                </button>

                                @foreach($satuanList as $sk)
                                    <button
                                        type="button"
                                        wire:click="addToCart({{ $prod->id }}, null, '{{ $sk->satuan_kode }}')"
                                        @click="searchOpen = false"
                                        title="Tambah 1 {{ strtoupper($sk->satuan_kode) }}"
                                        class="min-h-[44px] sm:min-h-[32px] px-2.5 rounded-lg text-xs font-semibold bg-up-primary/10 hover:bg-up-primary/20 text-up-primary border border-up-primary/25 cursor-pointer transition-transform duration-150 active:scale-[0.97] flex items-center justify-center"
                                    >
                                        + {{ strtoupper($sk->satuan_kode) }}
                                    </button>
                                @endforeach
                            </div>
                        @endif
                    </div>
                </div>

                @if($satuanList->isNotEmpty())
                    <div class="flex items-center gap-1.5 flex-wrap pt-1.5 border-t border-up-border-subtle">
                        <span class="text-[11px] font-medium text-up-text-muted hidden sm:inline">Kemasan:</span>
                        @foreach($satuanList as $sk)
                            @php
                                $fKonv = max(0.0001, (float) $sk->faktor_konversi);
                                $hargaSk = $sk->harga_jual > 0 ? (float) $sk->harga_jual : round($baseHarga * $fKonv, 2);
                            @endphp
                            <span class="text-[11px] px-1.5 py-0.5 rounded bg-up-bg-muted text-up-text-secondary tabular-nums leading-snug">
                                {{ strtoupper($sk->satuan_kode) }} ({{ $fKonv + 0 }}) → Rp {{ number_format($hargaSk, 0, ',', '.') }}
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
                class="min-h-[48px] flex items-center justify-center p-2.5 rounded-xl text-xs font-semibold text-up-primary hover:bg-up-primary/10 transition-colors cursor-pointer select-none my-1"
                title="Klik untuk memuat lebih banyak produk"
            >
                <span wire:loading.remove wire:target="muatLebihBanyak" class="flex items-center gap-1.5">
                    <svg class="w-4 h-4 text-up-primary" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M19 9l-7 7-7-7" />
                    </svg>
                    <span>Muat lebih banyak produk</span>
                </span>
                <span wire:loading wire:target="muatLebihBanyak" class="flex items-center gap-2 text-up-text-muted">
                    <svg class="w-4 h-4 animate-spin text-up-primary" fill="none" viewBox="0 0 24 24" aria-hidden="true">
                        <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle>
                        <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4zm2 5.291A7.962 7.962 0 014 12H0c0 3.042 1.135 5.824 3 7.938l3-2.647z"></path>
                    </svg>
                    <span>Memuat produk...</span>
                </span>
            </div>
        @else
            <div class="p-2.5 text-center">
                <span class="text-xs font-medium text-up-text-muted">Semua produk termuat</span>
            </div>
        @endif
    </div>
</div>
