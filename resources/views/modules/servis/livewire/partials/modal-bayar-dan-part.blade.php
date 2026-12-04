{{-- Modal: Konfirmasi Bayar Online --}}
@if($showBayarModal)
    @teleport('body')
        <div class="ui-v2 fixed inset-0 z-50 flex items-center justify-center bg-slate-950/75 p-4" role="dialog" aria-modal="true" aria-label="Konfirmasi Pembayaran Servis">
            <div class="w-full max-w-lg bg-up-bg-surface p-6 rounded-3xl border border-up-border shadow-2xl relative text-up-text">
                <div class="flex items-center justify-between gap-3 pb-4 mb-4 border-b border-up-border">
                    <div>
                        <h3 class="text-lg font-bold text-up-text">Konfirmasi Bayar Online &mdash; #{{ $bayarTiketId }}</h3>
                        <p class="text-xs text-up-text-muted">Pencatatan pembayaran non-tunai / gateway online</p>
                    </div>
                    <button type="button" wire:click="$set('showBayarModal', false)" class="min-w-[44px] min-h-[44px] sm:min-w-[32px] sm:min-h-[32px] text-up-text-muted hover:text-up-text cursor-pointer flex items-center justify-center p-1 rounded-lg hover:bg-up-bg-hover transition-colors" aria-label="Tutup">
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12"/></svg>
                    </button>
                </div>

                <div class="space-y-4">
                    <div class="p-3.5 rounded-xl bg-up-primary/10 border border-up-primary/20 text-xs text-up-text-secondary">
                        Pembayaran tunai / di toko wajib melalui @canany(['pos.view', 'pos.view-own', 'pos.create'])<a href="/app/pos?bayar_servis_id={{ $bayarTiketId }}" class="underline font-bold text-up-primary hover:opacity-80">Kasir POS</a>@else<strong class="text-up-text">Kasir POS</strong>@endcanany agar tercatat di sesi kas laci. Form ini khusus pelunasan online / transfer.
                    </div>

                    <div class="p-4 rounded-2xl bg-up-bg-muted border border-up-border flex items-center justify-between gap-3">
                        <span class="text-xs font-semibold text-up-text-secondary">Total Tagihan Servis</span>
                        <span class="font-mono tabular-nums font-bold text-xl text-emerald-600 dark:text-emerald-400">
                            Rp {{ number_format($bayarTotalTagihan, 0, ',', '.') }}
                        </span>
                    </div>

                    <div class="p-3 rounded-xl bg-up-bg-muted border border-up-border space-y-2">
                        <div class="flex items-center justify-between">
                            <label class="text-xs font-semibold text-up-text-secondary">Kode Voucher Promo (Opsional)</label>
                            @if($bayarVoucherKode !== '')
                                <span class="text-[11px] font-mono font-bold text-emerald-600 dark:text-emerald-400">{{ $bayarVoucherKode }} (-Rp {{ number_format($bayarDiskonVoucher, 0, ',', '.') }})</span>
                            @endif
                        </div>
                        <div class="flex gap-2">
                            <input type="text" wire:model="bayarVoucherInput" wire:keydown.enter.prevent="terapkanVoucherServis" placeholder="Masukkan / scan kode voucher..." class="ui-input-native flex-1 px-3 py-2 rounded-xl bg-up-bg-input border border-up-border font-mono uppercase text-xs min-h-[40px]" />
                            @if($bayarVoucherKode !== '')
                                <button type="button" wire:click="hapusVoucherServis" class="min-h-[40px] px-3 rounded-xl bg-up-red/15 text-up-red font-bold text-xs cursor-pointer">Hapus</button>
                            @else
                                <button type="button" wire:click="terapkanVoucherServis" class="min-h-[40px] px-4 rounded-xl bg-up-primary text-white font-bold text-xs cursor-pointer">Pakai</button>
                            @endif
                        </div>
                    </div>

                    <div>
                        <label class="block text-xs font-semibold text-up-text-secondary mb-2">Metode Pembayaran Online</label>
                        <div class="grid grid-cols-3 gap-2">
                            @foreach([
                                'transfer' => 'Transfer Bank',
                                'qris' => 'QRIS',
                                'kartu' => 'Kartu Debit/Kredit'
                            ] as $metode => $label)
                                <button
                                    type="button"
                                    wire:click="$set('bayarMetode', '{{ $metode }}')"
                                    class="min-h-[44px] p-3 rounded-xl border text-left transition-colors cursor-pointer {{ $bayarMetode === $metode ? 'bg-up-primary/15 border-up-primary text-up-primary font-bold' : 'bg-up-bg-muted border-up-border text-up-text-secondary hover:bg-up-bg-hover' }}"
                                >
                                    <div class="text-xs">{{ $label }}</div>
                                </button>
                            @endforeach
                        </div>
                    </div>

                    <div>
                        <label class="block text-xs font-semibold text-up-text-secondary mb-1.5">Catatan (opsional)</label>
                        <textarea
                            wire:model="bayarCatatan"
                            rows="2"
                            placeholder="Contoh: No referensi transfer / catatan kasir..."
                            class="ui-input-native w-full px-3.5 py-2.5 rounded-xl bg-up-bg-input border border-up-border text-base sm:text-xs text-up-text focus:outline-none focus:ring-2 focus:ring-up-primary"
                        ></textarea>
                    </div>

                    <div class="flex gap-2 pt-2">
                        <button
                            type="button"
                            wire:click="$set('showBayarModal', false)"
                            class="flex-1 min-h-[44px] py-2.5 rounded-xl bg-up-bg-muted hover:bg-up-bg-hover text-up-text-secondary font-semibold text-xs border border-up-border transition-colors cursor-pointer"
                        >
                            Batal
                        </button>
                        <button
                            type="button"
                            wire:click="prosesBayar"
                            class="flex-1 min-h-[44px] py-2.5 rounded-xl bg-up-primary hover:bg-up-primary-dark text-up-primary-fg font-bold text-xs transition-colors active:scale-[0.98] cursor-pointer"
                        >
                            Konfirmasi Pembayaran Lunas
                        </button>
                    </div>
                </div>
            </div>
        </div>
    @endteleport
@endif

{{-- Modal: Pencarian Part Servis --}}
@if($showCariPartModal)
    @teleport('body')
        <div class="ui-v2 fixed inset-0 z-[70] flex items-center justify-center bg-slate-950/75 p-4" role="dialog" aria-modal="true" aria-label="Cari Produk atau Part Servis">
            <div class="w-full max-w-xl bg-up-bg-surface p-5 rounded-3xl border border-up-border shadow-2xl relative max-h-[85vh] flex flex-col text-up-text">
                <div class="flex items-center justify-between gap-3 pb-3 mb-3 border-b border-up-border flex-shrink-0">
                    <div>
                        <h3 class="text-base font-bold text-up-text">Cari Produk / Part</h3>
                        <p class="text-xs text-up-text-muted">Ketik nama produk, barcode, atau tipe HP kompatibel</p>
                    </div>
                    <button type="button" wire:click="$set('showCariPartModal', false)" class="min-w-[44px] min-h-[44px] sm:min-w-[32px] sm:min-h-[32px] text-up-text-muted hover:text-up-text cursor-pointer flex items-center justify-center p-1 rounded-lg hover:bg-up-bg-hover transition-colors" aria-label="Tutup">
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12"/></svg>
                    </button>
                </div>

                <div class="mb-3 flex-shrink-0">
                    <div class="relative">
                        <div class="pointer-events-none absolute inset-y-0 left-0 flex items-center pl-3">
                            <svg class="h-4 w-4 text-up-text-muted" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"/>
                            </svg>
                        </div>
                        <input type="text"
                               wire:model.live.debounce.300ms="cariPartQuery"
                               wire:keydown.enter.prevent="pilihPartPertama()"
                               wire:keydown.escape="$set('showCariPartModal', false)"
                               class="ui-input-native w-full pl-9 pr-3 py-2.5 rounded-xl bg-up-bg-input border border-up-border text-base sm:text-xs font-medium text-up-text min-h-[44px] focus:outline-none focus:ring-2 focus:ring-up-primary"
                               placeholder="Ketik minimal 2 huruf... (Enter = pilih, Esc = tutup)"
                               autofocus>
                    </div>
                </div>

                <div class="overflow-y-auto flex-1 divide-y divide-up-border-subtle pr-1">
                    @forelse($cariPartResults as $product)
                        <button type="button"
                                wire:click="pilihPartServis({{ $product->id }})"
                                class="w-full flex items-center justify-between gap-3 py-2.5 px-2.5 rounded-xl hover:bg-up-bg-hover transition-colors active:scale-[0.99] cursor-pointer text-left group">
                            <div class="flex-1 min-w-0">
                                <p class="text-xs font-semibold text-up-text group-hover:text-up-primary truncate">{{ $product->nama }}</p>
                                <p class="text-xs text-up-text-muted mt-0.5 flex items-center flex-wrap gap-1.5">
                                    @if($product->barcode)
                                        <span class="inline-flex items-center rounded bg-up-bg-muted px-1.5 py-0.5 text-xs font-mono text-up-text-secondary">{{ $product->barcode }}</span>
                                    @endif
                                    @if($product->kategori)
                                        <span>{{ $product->kategori }}</span>
                                    @endif
                                    <span>Stok: <strong class="font-mono tabular-nums {{ ($product->stok_items_sum_jumlah ?? 0) > 0 ? 'text-emerald-600 dark:text-emerald-400' : 'text-rose-600 dark:text-rose-400' }}">{{ (int) ($product->stok_items_sum_jumlah ?? 0) }}</strong></span>
                                </p>
                            </div>
                            <div class="text-right flex-shrink-0">
                                <p class="text-xs font-bold text-emerald-600 dark:text-emerald-400 font-mono tabular-nums">Rp {{ number_format($product->harga_jual_retail ?? 0, 0, ',', '.') }}</p>
                                <p class="text-xs text-up-text-muted font-mono tabular-nums">Beli: Rp {{ number_format($product->harga_beli ?? 0, 0, ',', '.') }}</p>
                            </div>
                        </button>
                    @empty
                        <div class="py-8">
                            <x-ui.empty-state
                                size="sm"
                                icon="search"
                                title="Part Tidak Ditemukan"
                                :description="strlen($cariPartQuery) < 2 ? 'Ketik minimal 2 karakter untuk mencari sparepart.' : 'Tidak ada produk sparepart ditemukan untuk pencarian ini.'"
                            />
                        </div>
                    @endforelse
                </div>

                <div class="pt-3 mt-3 border-t border-up-border flex justify-end flex-shrink-0">
                    <button type="button"
                            wire:click="$set('showCariPartModal', false)"
                            class="min-h-[44px] sm:min-h-[38px] px-4 py-2 rounded-xl bg-up-bg-muted hover:bg-up-bg-hover text-up-text-secondary font-semibold text-xs border border-up-border cursor-pointer">
                        Tutup
                    </button>
                </div>
            </div>
        </div>
    @endteleport
@endif
