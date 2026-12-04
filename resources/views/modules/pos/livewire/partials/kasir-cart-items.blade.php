{{-- Single unified cart item loop (Zero duplicate DOM/Livewire directives across Desktop & Mobile Card/List modes) --}}
<div class="sm:hidden flex items-center justify-between pb-2 mb-1 border-b border-up-border shrink-0">
    <div class="flex items-center gap-2">
        <span class="text-xs font-bold text-up-text">Keranjang Belanja</span>
        <span class="px-2 py-0.5 rounded-full bg-up-primary/12 text-up-primary font-semibold text-[11px] tabular-nums border border-up-primary/25 leading-snug">
            {{ count($cart) }} item
        </span>
    </div>

    <div class="flex items-center bg-up-bg-muted rounded-xl p-0.5 border border-up-border">
        <button
            type="button"
            @click="setCartViewMode('card')"
            :class="cartViewMode === 'card' ? 'bg-up-bg-surface text-up-primary shadow-xs font-semibold' : 'text-up-text-muted hover:text-up-text'"
            class="inline-flex min-h-[34px] items-center justify-center gap-1 rounded-lg px-2.5 text-[11px] leading-snug transition-colors cursor-pointer"
            title="Tampilan Kartu"
        >
            <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" stroke-width="1.75" viewBox="0 0 24 24" aria-hidden="true">
                <path stroke-linecap="round" stroke-linejoin="round" d="M4 6a2 2 0 012-2h2a2 2 0 012 2v2a2 2 0 01-2 2H6a2 2 0 01-2-2V6zM14 6a2 2 0 012-2h2a2 2 0 012 2v2a2 2 0 01-2 2h-2a2 2 0 01-2-2V6zM4 16a2 2 0 012-2h2a2 2 0 012 2v2a2 2 0 01-2 2H6a2 2 0 01-2-2v-2zM14 16a2 2 0 012-2h2a2 2 0 012 2v2a2 2 0 01-2 2h-2a2 2 0 01-2-2v-2z" />
            </svg>
            <span>Card</span>
        </button>
        <button
            type="button"
            @click="setCartViewMode('list')"
            :class="cartViewMode === 'list' ? 'bg-up-bg-surface text-up-primary shadow-xs font-semibold' : 'text-up-text-muted hover:text-up-text'"
            class="inline-flex min-h-[34px] items-center justify-center gap-1 rounded-lg px-2.5 text-[11px] leading-snug transition-colors cursor-pointer"
            title="Tampilan Daftar Padat"
        >
            <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" stroke-width="1.75" viewBox="0 0 24 24" aria-hidden="true">
                <path stroke-linecap="round" stroke-linejoin="round" d="M4 6h16M4 10h16M4 14h16M4 18h16" />
            </svg>
            <span>List</span>
        </button>
    </div>
</div>

{{-- Desktop Column Header --}}
<div class="hidden sm:grid sm:grid-cols-[2.25rem_7.5rem_minmax(0,1fr)_8.5rem_8.5rem_8.5rem_8rem_3rem] items-center gap-2 px-3 py-2.5 bg-up-bg-muted/70 border-b border-up-border text-[11px] font-semibold text-up-text-muted uppercase tracking-wider shrink-0">
    <div class="text-center">#</div>
    <div>Kode / SKU</div>
    <div>Nama Barang &amp; Spesifikasi</div>
    <div class="text-center">Satuan</div>
    <div class="text-right">Harga Satuan</div>
    <div class="text-center">Qty</div>
    <div class="text-right">Subtotal</div>
    <div class="text-center">Aksi</div>
</div>

{{-- Unified Item Rows / Mobile Cards --}}
<div class="flex-1 min-h-[180px] overflow-y-auto divide-y divide-up-border-subtle pb-48 sm:pb-2 overscroll-contain">
    @forelse($cart as $key => $item)
        @php
            $breakdown = $this->breakdownItem($item);
            $skuLabel = !empty($item['sku']) ? $item['sku'] : (!empty($item['kode']) ? $item['kode'] : '-');
            $hasFlex = isset($item['flex']) && $item['flex'];
            $hasSatuanAlternatif = count($item['daftar_satuan'] ?? []) > 1;
            $itemSubtotal = $item['subtotal'] ?? ($item['harga'] * $item['qty']);
        @endphp

        <div
            wire:key="cart-row-{{ $key }}"
            x-data="{
                flexOpen: false,
                flexHarga: '{{ number_format($item['harga'] ?? 0, 0, '', '') }}',
                saveFlexHarga(k) {
                    const raw = this.flexHarga.replace(/\./g, '').replace(/,/g, '.');
                    const val = Number(raw);
                    if (isNaN(val)) {
                        $dispatch('alert', { type: 'error', message: 'Harga tidak valid' });
                        return;
                    }
                    @if(canSeeField('harga_beli'))
                    if (val < {{ $item['harga_beli'] ?? $item['harga'] ?? 0 }}) {
                        $dispatch('alert', { type: 'error', message: 'Harga tidak boleh di bawah modal' });
                        return;
                    }
                    @endif
                    @this.setHargaFleksibel(k, val);
                    this.flexOpen = false;
                }
            }"
            class="transition-colors hover:bg-up-bg-muted/40 sm:grid sm:grid-cols-[2.25rem_7.5rem_minmax(0,1fr)_8.5rem_8.5rem_8.5rem_8rem_3rem] sm:items-center sm:gap-2 sm:px-3 sm:py-2.5 flex flex-col"
            :class="cartViewMode === 'list' ? 'px-2 py-2 gap-1.5 sm:gap-2' : 'px-2.5 py-2.5 gap-2'"
        >
            {{-- # Desktop Row Index --}}
            <div class="hidden sm:block text-center font-semibold text-up-text-muted tabular-nums text-xs">
                {{ $loop->iteration }}
            </div>

            {{-- SKU Desktop Column --}}
            <div class="hidden sm:block">
                <span class="font-mono text-[11px] font-semibold text-up-text-secondary bg-up-bg-muted px-2 py-0.5 rounded-md border border-up-border">
                    {{ $skuLabel }}
                </span>
            </div>

            {{-- Product Identity + Mobile Delete + SN Control --}}
            <div class="min-w-0 flex items-start justify-between gap-2 sm:block">
                <div class="min-w-0 flex-1">
                    <div class="flex items-center gap-1.5 flex-wrap" :class="cartViewMode === 'list' ? 'mb-0' : 'mb-0.5'">
                        <span class="sm:hidden font-mono text-[11px] font-semibold text-up-text-secondary bg-up-bg-muted px-1.5 py-0.5 rounded border border-up-border leading-snug">
                            {{ $skuLabel }}
                        </span>
                        <h5 class="text-xs sm:text-sm font-semibold text-up-text leading-snug break-words sm:w-full">
                            {{ $item['nama'] }}
                        </h5>
                        @if($breakdown !== '')
                            <span class="px-2 py-0.5 rounded-md bg-up-mint/12 text-emerald-700 dark:text-emerald-400 text-[11px] font-semibold border border-up-mint/25 leading-snug" title="Box penuh pakai harga box, sisa pcs pakai harga retail">
                                {{ $breakdown }}
                            </span>
                        @endif
                        @if(($item['varian'] ?? 'Standar') !== 'Standar')
                            <span class="px-2 py-0.5 rounded-md bg-up-bg-muted text-up-text-secondary text-[11px] font-medium leading-snug">
                                {{ $item['varian'] }}
                            </span>
                        @endif
                        @if($hasFlex)
                            <span class="px-2 py-0.5 rounded-full bg-amber-500/15 text-amber-700 dark:text-amber-400 text-[11px] font-semibold border border-amber-500/30 leading-snug">
                                Fleksibel
                            </span>
                        @endif
                        @if(($item['stok_max'] ?? 1) <= 0)
                            <span class="px-2 py-0.5 rounded-full bg-up-red/15 text-up-red text-[11px] font-semibold border border-up-red/30 leading-snug">
                                Stok habis
                            </span>
                        @endif
                    </div>

                    @include('modules.pos.livewire.partials.sn-control', ['itemKey' => $key, 'item' => $item])
                </div>

                {{-- Mobile Delete Button (>=44x44px hit target) --}}
                <button
                    type="button"
                    wire:click="removeFromCart('{{ $key }}')"
                    class="sm:hidden w-11 h-11 rounded-xl text-up-text-muted hover:text-up-red hover:bg-up-red/10 flex items-center justify-center transition-colors cursor-pointer active:scale-95 shrink-0 -mr-1 -mt-1"
                    title="Hapus item"
                    aria-label="Hapus item dari keranjang"
                >
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="1.75" viewBox="0 0 24 24" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16" />
                    </svg>
                </button>
            </div>

            {{-- Controls Strip on Mobile (Satuan/Price + Stepper + Subtotal) & Separate Grid Cells on Desktop --}}
            <div class="flex items-center justify-between gap-2 pt-1.5 border-t border-up-border-subtle sm:contents sm:pt-0 sm:border-0">
                {{-- Satuan Cell (sm: column 4; Mobile inline beside price) --}}
                <div class="flex flex-col items-start sm:items-center gap-0.5 sm:text-center order-1">
                    @if($hasSatuanAlternatif)
                        <div class="relative min-w-[96px] sm:w-full sm:min-w-[110px]">
                            <select
                                wire:change="ubahSatuanItem('{{ $key }}', $event.target.value)"
                                class="ui-input-native w-full text-xs font-semibold uppercase py-1.5 pl-2.5 pr-7 rounded-lg bg-up-primary/10 border border-up-primary/30 text-up-primary hover:bg-up-primary/15 cursor-pointer focus:outline-none focus:ring-2 focus:ring-up-primary/25 appearance-none text-left sm:text-center min-h-[38px] sm:min-h-[34px]"
                                title="Ganti Satuan / Kemasan"
                                aria-label="Ganti Satuan / Kemasan"
                            >
                                @foreach($item['daftar_satuan'] as $ds)
                                    <option value="{{ $ds['satuan_kode'] }}" {{ ($item['satuan'] ?? 'pcs') === $ds['satuan_kode'] ? 'selected' : '' }}>
                                        {{ strtoupper($ds['satuan_kode']) }} ({{ (float) $ds['faktor_konversi'] }}x)
                                    </option>
                                @endforeach
                            </select>
                            <div class="pointer-events-none absolute inset-y-0 right-0 flex items-center px-2 text-up-primary">
                                <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M19 9l-7 7-7-7" />
                                </svg>
                            </div>
                        </div>
                        @if(($item['konversi'] ?? 1) > 1)
                            <span class="text-[11px] text-up-text-muted font-medium whitespace-nowrap">
                                1 {{ strtoupper($item['satuan']) }} = {{ (float) $item['konversi'] }} {{ strtoupper($item['satuan_dasar'] ?? 'pcs') }}
                            </span>
                        @endif
                    @else
                        <span class="inline-flex items-center px-2 py-1 rounded-md bg-up-bg-muted border border-up-border text-up-text-secondary text-[11px] font-semibold uppercase tracking-wider leading-snug">
                            {{ strtoupper($item['satuan'] ?? 'pcs') }}
                        </span>
                    @endif
                </div>

                {{-- Harga Satuan Cell (sm: column 5; hidden in dense mobile list header if needed, or inline clean) --}}
                <div class="relative text-left sm:text-right order-2 sm:order-none" :class="cartViewMode === 'list' ? 'hidden sm:block' : ''">
                    @if($hasFlex)
                        <div class="relative inline-flex items-center gap-1.5 flex-wrap justify-start sm:justify-end">
                            <span class="font-bold tabular-nums text-xs text-amber-600 dark:text-amber-400">
                                Rp {{ number_format($item['harga'], 0, ',', '.') }}
                            </span>
                            @if($canHargaFleksibel)
                                <button
                                    type="button"
                                    @click="flexOpen = true"
                                    class="min-h-[34px] sm:min-h-[26px] px-2 py-0.5 rounded-md text-[11px] font-semibold text-amber-700 dark:text-amber-400 bg-amber-500/12 border border-amber-500/30 hover:bg-amber-500/20 cursor-pointer leading-snug"
                                >
                                    Ubah
                                </button>
                            @endif

                            {{-- Flex Price Popover --}}
                            <div
                                x-show="flexOpen"
                                x-transition:enter="transition-[opacity,transform] ease-[cubic-bezier(0.32,0.72,0,1)] duration-150"
                                x-transition:enter-start="opacity-0 scale-95"
                                x-transition:enter-end="opacity-100 scale-100"
                                x-transition:leave="transition-[opacity,transform] ease-[cubic-bezier(0.23,1,0.32,1)] duration-100"
                                x-transition:leave-start="opacity-100 scale-100"
                                x-transition:leave-end="opacity-0 scale-95"
                                @click.outside="flexOpen = false"
                                @keydown.escape.stop="flexOpen = false"
                                class="absolute left-0 sm:left-auto sm:right-0 bottom-full mb-2 z-30 min-w-[220px] p-3 rounded-2xl bg-up-bg-surface border border-up-border shadow-xl text-left origin-bottom-right"
                                x-cloak
                            >
                                <label class="block text-[11px] font-semibold text-up-text-secondary uppercase tracking-wider mb-1.5">Ubah Harga</label>
                                <input
                                    type="text"
                                    inputmode="numeric"
                                    x-model="flexHarga"
                                    class="ui-input-native w-full px-3 py-2 sm:py-1.5 rounded-xl bg-up-bg-input border border-up-border text-base sm:text-xs font-bold text-up-text tabular-nums mb-2 min-h-[44px] sm:min-h-[36px] focus:outline-none focus:border-up-primary"
                                />
                                <div class="flex gap-1.5">
                                    <button type="button" @click="saveFlexHarga('{{ $key }}')" class="flex-1 min-h-[40px] sm:min-h-[32px] rounded-lg bg-up-amber text-slate-950 font-semibold text-xs cursor-pointer">Simpan</button>
                                    <button type="button" @click="flexOpen = false" class="min-h-[40px] sm:min-h-[32px] px-3 rounded-lg bg-up-bg-muted text-up-text-secondary text-xs font-medium cursor-pointer">Batal</button>
                                </div>
                            </div>
                        </div>
                    @else
                        <div class="flex flex-col items-start sm:items-end">
                            @if(($item['diskon'] ?? 0) > 0)
                                <div class="flex items-center gap-1 flex-wrap">
                                    <span class="text-[11px] text-up-text-muted line-through tabular-nums">
                                        Rp {{ number_format($item['harga_dasar'], 0, ',', '.') }}
                                    </span>
                                    @if(!empty($item['tier_nama']))
                                        <span class="px-1.5 py-0.5 rounded-full text-[11px] font-semibold bg-up-primary/12 text-up-primary border border-up-primary/25 leading-snug">
                                            {{ $item['tier_nama'] }}
                                        </span>
                                    @endif
                                </div>
                            @endif
                            <span class="font-semibold tabular-nums text-xs text-up-text-secondary">
                                Rp {{ number_format($item['harga'], 0, ',', '.') }}
                            </span>
                            @if(($item['diskon'] ?? 0) > 0)
                                <span class="text-[11px] text-emerald-600 dark:text-emerald-400 font-medium tabular-nums">
                                    {{ $this->labelPotonganItem($item) }} -Rp {{ number_format($item['diskon'], 0, ',', '.') }}
                                </span>
                            @endif
                        </div>
                    @endif
                </div>

                {{-- Qty Stepper (sm: column 6; Mobile >=44x44px buttons, 16px numeric input) --}}
                <div class="flex justify-center order-3 sm:order-none">
                    <div class="inline-flex items-center bg-up-bg-muted rounded-xl p-0.5 border border-up-border">
                        <button
                            type="button"
                            wire:click="updateQty('{{ $key }}', -1)"
                            class="w-10 h-10 sm:w-8 sm:h-8 rounded-lg hover:bg-up-bg-surface text-up-text flex items-center justify-center text-sm font-bold transition-transform duration-100 active:scale-95 cursor-pointer"
                            aria-label="Kurangi jumlah"
                        >-</button>
                        <input
                            type="number"
                            min="1"
                            max="{{ $item['stok_max'] ?? 9999 }}"
                            value="{{ $item['qty'] }}"
                            wire:change="setQty('{{ $key }}', $event.target.value)"
                            class="ui-input-native w-12 sm:w-10 text-center text-base sm:text-xs font-bold tabular-nums text-up-text bg-transparent border-0 p-0 focus:ring-1 focus:ring-up-primary rounded"
                            aria-label="Jumlah item"
                        >
                        <button
                            type="button"
                            wire:click="updateQty('{{ $key }}', 1)"
                            class="w-10 h-10 sm:w-8 sm:h-8 rounded-lg hover:bg-up-bg-surface text-up-text flex items-center justify-center text-sm font-bold transition-transform duration-100 active:scale-95 cursor-pointer"
                            aria-label="Tambah jumlah"
                        >+</button>
                    </div>
                </div>

                {{-- Subtotal Cell (sm: column 7) --}}
                <div class="text-right order-4 sm:order-none ml-auto sm:ml-0">
                    <div class="flex flex-col items-end">
                        @if(($item['potongan_kemasan'] ?? 0) > 0)
                            <span class="text-[11px] text-up-text-muted line-through tabular-nums">
                                Rp {{ number_format(($item['qty'] ?? 0) * ($item['harga_pcs'] ?? $item['harga'] ?? 0), 0, ',', '.') }}
                            </span>
                            <span class="text-[11px] text-emerald-600 dark:text-emerald-400 font-semibold tabular-nums">
                                Diskon Kemasan -Rp {{ number_format($item['potongan_kemasan'], 0, ',', '.') }}
                            </span>
                        @endif
                        <span class="text-xs sm:text-sm font-bold text-emerald-600 dark:text-emerald-400 tabular-nums">
                            Rp {{ number_format($itemSubtotal, 0, ',', '.') }}
                        </span>
                    </div>
                </div>

                {{-- Desktop Delete Cell (sm: column 8) --}}
                <div class="hidden sm:flex justify-center">
                    <button
                        type="button"
                        wire:click="removeFromCart('{{ $key }}')"
                        class="w-9 h-9 rounded-xl text-up-text-muted hover:text-up-red hover:bg-up-red/10 flex items-center justify-center transition-colors cursor-pointer active:scale-95"
                        title="Hapus baris"
                        aria-label="Hapus item {{ $item['nama'] }}"
                    >
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="1.75" viewBox="0 0 24 24" aria-hidden="true">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16" />
                        </svg>
                    </button>
                </div>
            </div>
        </div>
    @empty
        <div class="py-12 sm:py-16 px-4">
            <x-ui.empty-state
                title="Kasir Siap Melayani Transaksi"
                description="Scan barcode barang dengan scanner atau tekan F2 untuk mencari produk."
            >
                <div class="flex items-center gap-2 mt-3 flex-wrap justify-center text-xs text-up-text-muted font-mono">
                    <span class="px-2.5 py-1 rounded-lg bg-up-bg-muted border border-up-border"><kbd class="text-up-primary font-bold">F2</kbd> Cari/Scan</span>
                    <span class="px-2.5 py-1 rounded-lg bg-up-bg-muted border border-up-border"><kbd class="text-emerald-600 dark:text-emerald-400 font-bold">F4</kbd> Bayar</span>
                    <span class="px-2.5 py-1 rounded-lg bg-up-bg-muted border border-up-border"><kbd class="text-amber-600 dark:text-amber-400 font-bold">F6</kbd> Tahan</span>
                    <span class="px-2.5 py-1 rounded-lg bg-up-bg-muted border border-up-border"><kbd class="text-up-red font-bold">ESC</kbd> Batal</span>
                </div>
            </x-ui.empty-state>
        </div>
    @endforelse
</div>
