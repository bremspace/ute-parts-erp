@if($showOrderDetailModal && $selectedOrder)
    <div
        class="fixed inset-0 z-50 flex items-end sm:items-center justify-center"
        role="dialog"
        aria-modal="true"
        aria-labelledby="modal-order-title"
    >
        <div
            class="absolute inset-0 bg-slate-950/65"
            wire:click="tutupDetailOrder"
            aria-hidden="true"
        ></div>

        <div class="relative w-full sm:max-w-lg max-h-[90vh] overflow-y-auto overscroll-contain bg-up-bg-surface border border-up-border rounded-t-3xl sm:rounded-3xl p-5 sm:p-6 shadow-2xl space-y-4">
            <div class="flex items-start justify-between gap-3 border-b border-up-border pb-4">
                <div>
                    <p class="text-[11px] font-bold uppercase tracking-wider text-up-text-muted">Rincian Pesanan</p>
                    <h3 id="modal-order-title" class="font-mono text-up-primary font-bold text-base sm:text-lg tabular-nums">
                        {{ $selectedOrder->no_transaksi }}
                    </h3>
                    <p class="text-xs text-up-text-secondary mt-0.5">
                        {{ $selectedOrder->created_at->format('d M Y, H:i') }} • Cabang: <strong>{{ $selectedOrder->cabang?->nama ?? '-' }}</strong>
                    </p>
                </div>
                <button
                    type="button"
                    wire:click="tutupDetailOrder"
                    class="w-11 h-11 flex-shrink-0 rounded-xl bg-up-bg-muted text-up-text-secondary hover:text-up-red flex items-center justify-center transition-colors cursor-pointer"
                    aria-label="Tutup"
                >
                    <svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12"/>
                    </svg>
                </button>
            </div>

            <div class="flex items-center justify-between p-3 rounded-2xl bg-up-bg-muted border border-up-border text-xs">
                <span class="text-up-text-secondary font-medium">Status Pesanan:</span>
                <x-ui.badge :status="$selectedOrder->status" />
            </div>

            {{-- Shipping Info --}}
            @if($selectedOrder->pengiriman)
                <div class="p-3.5 rounded-2xl bg-sky-500/10 border border-sky-500/25 text-xs space-y-1.5">
                    <p class="font-bold text-sky-700 dark:text-sky-300 flex items-center gap-1.5">
                        <svg class="w-4 h-4 shrink-0" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M12 19l9 2-9-18-9 18 9-2zm0 0v-8"/></svg>
                        <span>Informasi Pengiriman</span>
                    </p>
                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-2 text-[11px] text-up-text pt-1">
                        <div>
                            <span class="text-up-text-muted block">Kurir / Layanan:</span>
                            <span class="font-semibold">{{ $selectedOrder->pengiriman->kurir }} {{ $selectedOrder->pengiriman->layanan ? '('.$selectedOrder->pengiriman->layanan.')' : '' }}</span>
                        </div>
                        <div>
                            <span class="text-up-text-muted block">Nomor Resi:</span>
                            <span class="font-mono font-bold text-up-primary">{{ $selectedOrder->pengiriman->tracking_id ?: 'Menunggu resi' }}</span>
                        </div>
                        <div class="sm:col-span-2">
                            <span class="text-up-text-muted block">Penerima &amp; Alamat:</span>
                            <span class="font-medium">{{ $selectedOrder->pengiriman->nama_penerima }} ({{ $selectedOrder->pengiriman->telepon_tujuan }})</span>
                            <p class="text-up-text-secondary text-[11px] mt-0.5 leading-relaxed">{{ $selectedOrder->pengiriman->alamat_tujuan }}</p>
                        </div>
                    </div>
                </div>
            @endif

            {{-- Order Items --}}
            <div class="space-y-2">
                <p class="text-xs font-bold text-up-text">Daftar Produk ({{ $selectedOrder->items->count() }})</p>
                <div class="space-y-2 max-h-56 overflow-y-auto pr-1">
                    @foreach($selectedOrder->items as $item)
                        <div class="p-3 rounded-2xl bg-up-bg-muted border border-up-border flex items-center justify-between gap-3 text-xs">
                            <div class="min-w-0 flex-1">
                                <p class="font-bold text-up-text truncate">
                                    {{ $item->produk?->nama ?? 'Produk' }}
                                </p>
                                @if($item->skuVariant)
                                    <p class="text-[11px] text-up-text-muted font-mono">
                                        Varian: {{ $item->skuVariant->warna ?? $item->skuVariant->kode_sku }}
                                    </p>
                                @endif
                                @php $tampil = $orderHargaTampilan[$item->id] ?? []; @endphp
                                <p class="text-[11px] text-up-text-secondary mt-0.5 flex flex-wrap items-center gap-x-1.5 gap-y-0.5">
                                    <span class="tabular-nums">
                                        {{ (int) ($tampil['qty_pcs'] ?? $item->jumlah) }} pcs ×
                                        <span class="line-through text-up-text-muted">Rp {{ number_format((float) ($tampil['asli_per_pcs'] ?? $item->harga_satuan), 0, ',', '.') }}</span>
                                        @if(($tampil['potongan_per_pcs'] ?? 0) > 0)
                                            <span class="text-up-mint font-bold">Rp {{ number_format((float) $tampil['akhir_per_pcs'], 0, ',', '.') }}/PCS</span>
                                        @endif
                                    </span>
                                    @if(($item->satuan ?? 'pcs') !== 'pcs' && (float) ($item->konversi ?? 1) > 1)
                                        <span class="px-1.5 py-0.5 rounded bg-up-mint/10 text-up-mint text-[11px] font-bold" title="Box penuh pakai harga box, sisa pcs pakai harga retail">
                                            {{ (int) $item->jumlah }} {{ $item->satuan }}
                                        </span>
                                    @endif
                                    @if(($tampil['potongan_total'] ?? 0) > 0)
                                        <span class="px-1.5 py-0.5 rounded bg-up-mint/15 text-up-mint text-[11px] font-black tabular-nums">
                                            {{ $tampil['label'] }} -Rp {{ number_format((float) $tampil['potongan_total'], 0, ',', '.') }}
                                        </span>
                                    @endif
                                </p>
                            </div>
                            <div class="text-right shrink-0">
                                @if(($tampil['potongan_total'] ?? 0) > 0)
                                    <div class="text-[11px] text-up-text-muted line-through tabular-nums">
                                        Rp {{ number_format((float) $tampil['asli_total'], 0, ',', '.') }}
                                    </div>
                                @endif
                                <span class="font-mono font-bold text-up-text tabular-nums">
                                    Rp {{ number_format($item->subtotal, 0, ',', '.') }}
                                </span>
                            </div>
                        </div>
                    @endforeach
                </div>
            </div>

            {{-- Cost Summary --}}
            <div class="p-4 rounded-2xl bg-up-bg-muted border border-up-border space-y-2 text-xs">
                <div class="flex justify-between text-up-text-secondary">
                    <span>Subtotal Produk</span>
                    <span class="font-mono tabular-nums">Rp {{ number_format($selectedOrder->subtotal, 0, ',', '.') }}</span>
                </div>
                @if($selectedOrder->pengiriman && (float) $selectedOrder->pengiriman->ongkir > 0)
                    <div class="flex justify-between text-up-text-secondary">
                        <span>Ongkos Kirim</span>
                        <span class="font-mono tabular-nums">Rp {{ number_format($selectedOrder->pengiriman->ongkir, 0, ',', '.') }}</span>
                    </div>
                @endif
                @if((float) $selectedOrder->diskon_nominal > 0)
                    <div class="flex justify-between text-up-mint">
                        <span>Diskon Member</span>
                        <span class="font-mono tabular-nums">-Rp {{ number_format($selectedOrder->diskon_nominal, 0, ',', '.') }}</span>
                    </div>
                @endif
                @if((float) $selectedOrder->diskon_poin > 0)
                    <div class="flex justify-between text-up-mint">
                        <span>Poin Ditukar ({{ $selectedOrder->poin_ditukar }} poin)</span>
                        <span class="font-mono tabular-nums">-Rp {{ number_format($selectedOrder->diskon_poin, 0, ',', '.') }}</span>
                    </div>
                @endif
                <div class="flex justify-between items-center pt-2 border-t border-up-border text-sm font-bold">
                    <span class="text-up-text">Total Akhir</span>
                    <span class="font-mono text-up-primary font-black tabular-nums text-base">Rp {{ number_format($selectedOrder->total_akhir, 0, ',', '.') }}</span>
                </div>
            </div>

            <div class="pt-1">
                <button
                    type="button"
                    wire:click="tutupDetailOrder"
                    class="w-full py-3 rounded-2xl bg-up-bg-muted hover:bg-up-border/50 text-up-text font-bold text-xs transition-colors cursor-pointer min-h-[44px]"
                >
                    Tutup Rincian
                </button>
            </div>
        </div>
    </div>
@endif
