{{-- Modal Actions Kasir Offline (.ui-v2 opaque bottom-sheet mobile & dialog desktop, pure Alpine $store.posOffline) --}}
<div class="ui-v2">
    {{-- 1. MODAL TRANSAKSI KASIR OFFLINE --}}
    <div
        x-show="$store.posOffline.modalSaleOpen"
        x-cloak
        role="dialog"
        aria-modal="true"
        aria-label="Transaksi Kasir Offline"
        class="fixed inset-0 z-50 flex items-end sm:items-center justify-center sm:p-4 bg-slate-950/65 overscroll-contain"
        @keydown.escape.window="$store.posOffline.modalSaleOpen = false"
    >
        <div
            @click.outside="$store.posOffline.modalSaleOpen = false"
            class="bg-up-bg-surface border-t sm:border border-up-border rounded-t-2xl sm:rounded-2xl w-full sm:max-w-2xl max-h-[92dvh] sm:max-h-[88dvh] flex flex-col shadow-2xl overflow-hidden pb-[env(safe-area-inset-bottom)] sm:pb-0"
        >
            <div class="sm:hidden pt-2.5 pb-1 flex justify-center shrink-0" aria-hidden="true">
                <span class="w-10 h-1 rounded-full bg-up-border-strong"></span>
            </div>

            <div class="px-5 py-3.5 border-b border-up-border flex items-center justify-between bg-amber-500/10 shrink-0">
                <div class="flex items-center gap-2.5">
                    <span class="w-2.5 h-2.5 rounded-full bg-amber-500 shrink-0" aria-hidden="true"></span>
                    <h3 class="font-bold text-sm text-up-text">Transaksi Kasir Offline (Darurat)</h3>
                </div>
                <button
                    type="button"
                    @click="$store.posOffline.modalSaleOpen = false"
                    aria-label="Tutup dialog"
                    class="w-11 h-11 sm:w-9 sm:h-9 rounded-xl hover:bg-up-bg-muted text-up-text-muted hover:text-up-text flex items-center justify-center transition-colors cursor-pointer"
                >
                    <svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12" />
                    </svg>
                </button>
            </div>

            <div class="p-5 overflow-y-auto overscroll-contain space-y-4 flex-1">
                <div>
                    <label class="block text-xs font-semibold text-up-text-secondary mb-1.5">Cari Produk (Katalog Offline)</label>
                    <input
                        type="text"
                        x-model="$store.posOffline.saleSearchTerm"
                        @input.debounce.300ms="$store.posOffline.searchSaleProducts()"
                        placeholder="Ketik nama produk, SKU, barcode..."
                        class="ui-input-native w-full px-3.5 py-2 text-base sm:text-sm rounded-xl border border-up-border bg-up-bg-input text-up-text focus:outline-none focus:border-amber-500 min-h-[44px] sm:min-h-[38px]"
                    />
                </div>

                <div class="max-h-40 overflow-y-auto overscroll-contain space-y-1.5 border border-up-border rounded-xl p-2 bg-up-bg-muted/50">
                    <template x-if="$store.posOffline.saleSearchResults.length === 0">
                        <div class="text-center py-3 text-xs text-up-text-muted">Tidak ada produk ditemukan di memori lokal.</div>
                    </template>
                    <template x-for="p in $store.posOffline.saleSearchResults" :key="p.id">
                        <div class="flex items-center justify-between gap-2 p-2.5 rounded-lg bg-up-bg-surface border border-up-border-subtle text-xs">
                            <div class="min-w-0">
                                <div class="font-bold text-up-text truncate" x-text="p.nama"></div>
                                <div class="text-xs text-up-text-muted">
                                    <span x-text="p.kode || p.sku"></span> • Rp <span x-text="Number(p.harga_retail || 0).toLocaleString('id-ID')"></span> • Stok: <span x-text="p.stok_terakhir ?? 0" class="font-semibold text-up-text"></span>
                                </div>
                            </div>
                            <button
                                type="button"
                                @click="$store.posOffline.addToCart(p, 1)"
                                class="min-h-[38px] px-3 rounded-lg bg-amber-500 hover:bg-amber-600 text-slate-950 font-semibold text-xs shrink-0 cursor-pointer"
                            >
                                + Keranjang
                            </button>
                        </div>
                    </template>
                </div>

                <div>
                    <h4 class="font-bold text-xs text-up-text mb-2">Keranjang Belanja Offline (<span x-text="$store.posOffline.cartCount"></span>)</h4>
                    <div class="border border-up-border rounded-xl divide-y divide-up-border-subtle max-h-48 overflow-y-auto overscroll-contain">
                        <template x-if="$store.posOffline.cartCount === 0">
                            <div class="text-center py-4 text-xs text-up-text-muted">Keranjang masih kosong.</div>
                        </template>
                        <template x-for="item in Object.values($store.posOffline.cart)" :key="item.produk.id">
                            <div class="p-2.5 flex items-center justify-between gap-2 text-xs">
                                <div class="min-w-0 flex-1">
                                    <div class="font-semibold text-up-text truncate" x-text="item.produk.nama"></div>
                                    <div class="text-xs text-up-text-muted">
                                        Rp <span x-text="Number(item.harga).toLocaleString('id-ID')"></span> x <span x-text="item.qty"></span>
                                    </div>
                                </div>
                                <div class="flex items-center gap-2 shrink-0">
                                    <div class="flex items-center border border-up-border rounded-lg bg-up-bg-muted">
                                        <button
                                            type="button"
                                            @click="$store.posOffline.updateCartQty(item.produk.id, item.qty - 1)"
                                            class="w-9 h-9 sm:w-7 sm:h-7 hover:bg-up-bg-surface text-up-text font-bold cursor-pointer rounded-l-lg"
                                            aria-label="Kurangi"
                                        >-</button>
                                        <span class="px-2 font-bold tabular-nums text-up-text" x-text="item.qty"></span>
                                        <button
                                            type="button"
                                            @click="$store.posOffline.updateCartQty(item.produk.id, item.qty + 1)"
                                            class="w-9 h-9 sm:w-7 sm:h-7 hover:bg-up-bg-surface text-up-text font-bold cursor-pointer rounded-r-lg"
                                            aria-label="Tambah"
                                        >+</button>
                                    </div>
                                    <span class="font-bold tabular-nums text-up-text w-24 text-right">
                                        Rp <span x-text="Number(item.subtotal).toLocaleString('id-ID')"></span>
                                    </span>
                                </div>
                            </div>
                        </template>
                    </div>
                </div>

                <div class="bg-up-bg-muted p-3.5 rounded-xl border border-up-border space-y-2.5 text-xs">
                    <div class="flex justify-between items-center text-sm font-bold text-up-text">
                        <span>Total Belanja:</span>
                        <span class="text-amber-600 dark:text-amber-400 tabular-nums">
                            Rp <span x-text="Number($store.posOffline.cartTotal).toLocaleString('id-ID')"></span>
                        </span>
                    </div>
                    <div class="flex items-center justify-between gap-4 pt-1">
                        <label class="font-semibold text-up-text-secondary">Uang Tunai Diterima:</label>
                        <input
                            type="number"
                            x-model.number="$store.posOffline.cashReceived"
                            placeholder="0"
                            class="ui-input-native w-36 px-3 py-2 text-right font-bold rounded-xl border border-up-border bg-up-bg-input text-up-text text-base sm:text-xs min-h-[44px] sm:min-h-[36px]"
                        />
                    </div>
                    <div class="flex justify-between items-center text-xs font-semibold pt-2 border-t border-up-border-subtle">
                        <span class="text-up-text-secondary">Kembalian:</span>
                        <span class="text-emerald-600 dark:text-emerald-400 tabular-nums font-bold">
                            Rp <span x-text="Number($store.posOffline.change).toLocaleString('id-ID')"></span>
                        </span>
                    </div>
                </div>
            </div>

            <div class="px-5 py-3.5 border-t border-up-border bg-up-bg-surface flex items-center justify-between gap-2 shrink-0">
                <button
                    type="button"
                    @click="$store.posOffline.clearCart()"
                    class="text-xs text-up-red font-semibold hover:underline cursor-pointer min-h-[40px]"
                >
                    Kosongkan
                </button>
                <div class="flex items-center gap-2">
                    <button
                        type="button"
                        @click="$store.posOffline.modalSaleOpen = false"
                        class="min-h-[44px] px-4 py-2 rounded-xl bg-up-bg-muted text-up-text-secondary text-xs font-semibold cursor-pointer"
                    >
                        Batal
                    </button>
                    <button
                        type="button"
                        @click="$store.posOffline.submitSaleCheckout()"
                        :disabled="$store.posOffline.cartCount === 0 || $store.posOffline.cashReceived < $store.posOffline.cartTotal"
                        class="min-h-[44px] px-4 py-2 rounded-xl bg-amber-500 hover:bg-amber-600 disabled:opacity-50 text-slate-950 text-xs font-bold cursor-pointer"
                    >
                        Simpan Transaksi &amp; Cetak
                    </button>
                </div>
            </div>
        </div>
    </div>

    {{-- 2. MODAL PENGAMBILAN SERVIS OFFLINE --}}
    <div
        x-show="$store.posOffline.modalPickupOpen"
        x-cloak
        role="dialog"
        aria-modal="true"
        aria-label="Ambil Unit Servis Offline"
        class="fixed inset-0 z-50 flex items-end sm:items-center justify-center sm:p-4 bg-slate-950/65 overscroll-contain"
        @keydown.escape.window="$store.posOffline.modalPickupOpen = false"
    >
        <div
            @click.outside="$store.posOffline.modalPickupOpen = false"
            class="bg-up-bg-surface border-t sm:border border-up-border rounded-t-2xl sm:rounded-2xl w-full sm:max-w-lg max-h-[92dvh] sm:max-h-[88dvh] flex flex-col shadow-2xl overflow-hidden pb-[env(safe-area-inset-bottom)] sm:pb-0"
        >
            <div class="sm:hidden pt-2.5 pb-1 flex justify-center shrink-0" aria-hidden="true">
                <span class="w-10 h-1 rounded-full bg-up-border-strong"></span>
            </div>

            <div class="px-5 py-3.5 border-b border-up-border flex items-center justify-between bg-sky-500/10 shrink-0">
                <div class="flex items-center gap-2.5">
                    <span class="w-2.5 h-2.5 rounded-full bg-sky-500 shrink-0" aria-hidden="true"></span>
                    <h3 class="font-bold text-sm text-up-text">Ambil Unit Servis Selesai (Offline)</h3>
                </div>
                <button
                    type="button"
                    @click="$store.posOffline.modalPickupOpen = false"
                    aria-label="Tutup dialog"
                    class="w-11 h-11 sm:w-9 sm:h-9 rounded-xl hover:bg-up-bg-muted text-up-text-muted hover:text-up-text flex items-center justify-center transition-colors cursor-pointer"
                >
                    <svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12" />
                    </svg>
                </button>
            </div>

            <div class="p-5 overflow-y-auto overscroll-contain space-y-4 flex-1 text-xs">
                <div>
                    <label class="block font-semibold text-up-text-secondary mb-1.5">Cari Tiket Siap Ambil</label>
                    <input
                        type="text"
                        x-model="$store.posOffline.pickupSearchTerm"
                        @input.debounce.300ms="$store.posOffline.searchPickupTickets()"
                        placeholder="No Tiket, Nama Pelanggan, No WA..."
                        class="ui-input-native w-full px-3.5 py-2 rounded-xl border border-up-border bg-up-bg-input text-up-text text-base sm:text-xs min-h-[44px] sm:min-h-[38px]"
                    />
                </div>

                <div class="border border-up-border rounded-xl divide-y divide-up-border-subtle max-h-40 overflow-y-auto overscroll-contain">
                    <template x-if="$store.posOffline.pickupSearchResults.length === 0">
                        <div class="text-center py-4 text-up-text-muted">Tidak ada tiket servis siap ambil yang tersimpan di cache.</div>
                    </template>
                    <template x-for="t in $store.posOffline.pickupSearchResults" :key="t.tiket_id || t.no_tiket">
                        <button
                            type="button"
                            @click="$store.posOffline.selectPickupTicket(t)"
                            class="w-full text-left p-3 min-h-[44px] cursor-pointer hover:bg-sky-500/10 transition-colors"
                            :class="$store.posOffline.selectedPickupTicket?.no_tiket === t.no_tiket ? 'bg-sky-500/12 border-l-4 border-sky-500' : ''"
                        >
                            <div class="flex justify-between items-center gap-2">
                                <span class="font-bold text-up-text" x-text="t.no_tiket"></span>
                                <span class="font-bold tabular-nums text-emerald-600 dark:text-emerald-400">
                                    Sisa: Rp <span x-text="Number(t.sisa_tagihan || 0).toLocaleString('id-ID')"></span>
                                </span>
                            </div>
                            <div class="text-xs text-up-text-muted mt-0.5">
                                <span x-text="t.nama_pelanggan"></span> • <span x-text="t.tipe_gadget || (t.jenis_hp + ' ' + (t.seri_hp || ''))"></span>
                            </div>
                        </button>
                    </template>
                </div>

                <template x-if="$store.posOffline.selectedPickupTicket">
                    <div class="space-y-3 bg-up-bg-muted p-3.5 rounded-xl border border-up-border">
                        <div class="font-bold text-up-text">
                            Tiket Terpilih: <span class="text-sky-600 dark:text-sky-400" x-text="$store.posOffline.selectedPickupTicket.no_tiket"></span>
                        </div>
                        <div>
                            <label class="block font-semibold text-up-text-secondary mb-1">Nama Pengambil Unit *</label>
                            <input
                                type="text"
                                x-model="$store.posOffline.pickupNamaPengambil"
                                class="ui-input-native w-full px-3 py-2 rounded-xl border border-up-border bg-up-bg-input text-up-text text-base sm:text-xs min-h-[44px] sm:min-h-[38px]"
                            />
                        </div>
                        <div>
                            <label class="block font-semibold text-up-text-secondary mb-1">Nominal Pelunasan Tunai (Rp)</label>
                            <input
                                type="number"
                                x-model.number="$store.posOffline.pickupNominalBayar"
                                class="ui-input-native w-full px-3 py-2 rounded-xl border border-up-border bg-up-bg-input text-up-text font-bold text-base sm:text-xs min-h-[44px] sm:min-h-[38px]"
                            />
                        </div>
                    </div>
                </template>
            </div>

            <div class="px-5 py-3.5 border-t border-up-border bg-up-bg-surface flex items-center justify-end gap-2 shrink-0">
                <button
                    type="button"
                    @click="$store.posOffline.modalPickupOpen = false"
                    class="min-h-[44px] px-4 py-2 rounded-xl bg-up-bg-muted text-up-text-secondary text-xs font-semibold cursor-pointer"
                >
                    Batal
                </button>
                <button
                    type="button"
                    @click="$store.posOffline.submitPickup()"
                    :disabled="!$store.posOffline.selectedPickupTicket"
                    class="min-h-[44px] px-4 py-2 rounded-xl bg-sky-600 hover:bg-sky-500 disabled:opacity-50 text-white text-xs font-bold cursor-pointer"
                >
                    Konfirmasi Penyerahan Unit
                </button>
            </div>
        </div>
    </div>

    {{-- 3. MODAL RETUR TUKAR UNIT OFFLINE --}}
    <div
        x-show="$store.posOffline.modalReturOpen"
        x-cloak
        role="dialog"
        aria-modal="true"
        aria-label="Retur Tukar Unit Offline"
        class="fixed inset-0 z-50 flex items-end sm:items-center justify-center sm:p-4 bg-slate-950/65 overscroll-contain"
        @keydown.escape.window="$store.posOffline.modalReturOpen = false"
    >
        <div
            @click.outside="$store.posOffline.modalReturOpen = false"
            class="bg-up-bg-surface border-t sm:border border-up-border rounded-t-2xl sm:rounded-2xl w-full sm:max-w-lg max-h-[92dvh] sm:max-h-[88dvh] flex flex-col shadow-2xl overflow-hidden pb-[env(safe-area-inset-bottom)] sm:pb-0"
        >
            <div class="sm:hidden pt-2.5 pb-1 flex justify-center shrink-0" aria-hidden="true">
                <span class="w-10 h-1 rounded-full bg-up-border-strong"></span>
            </div>

            <div class="px-5 py-3.5 border-b border-up-border flex items-center justify-between bg-emerald-500/10 shrink-0">
                <div class="flex items-center gap-2.5">
                    <span class="w-2.5 h-2.5 rounded-full bg-emerald-500 shrink-0" aria-hidden="true"></span>
                    <h3 class="font-bold text-sm text-up-text">Retur Tukar Unit 1-to-1 (Offline)</h3>
                </div>
                <button
                    type="button"
                    @click="$store.posOffline.modalReturOpen = false"
                    aria-label="Tutup dialog"
                    class="w-11 h-11 sm:w-9 sm:h-9 rounded-xl hover:bg-up-bg-muted text-up-text-muted hover:text-up-text flex items-center justify-center transition-colors cursor-pointer"
                >
                    <svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12" />
                    </svg>
                </button>
            </div>

            <div class="p-5 overflow-y-auto overscroll-contain space-y-3.5 flex-1 text-xs">
                <div class="p-3 rounded-xl bg-amber-500/12 border border-amber-500/25 text-amber-800 dark:text-amber-300 text-xs">
                    <strong>Kebijakan Anti-Fraud:</strong> Saat offline, sistem hanya mengizinkan <em>Tukar Unit 1-to-1</em>. Pengembalian uang tunai (Refund) dilarang sampai server kembali online.
                </div>

                <div>
                    <label class="block font-semibold text-up-text-secondary mb-1">Nomor Transaksi / Nota Asal *</label>
                    <input
                        type="text"
                        x-model="$store.posOffline.returNotaAsal"
                        placeholder="Contoh: TRX-C01-20261110-0001"
                        class="ui-input-native w-full px-3.5 py-2 rounded-xl border border-up-border bg-up-bg-input text-up-text text-base sm:text-xs min-h-[44px] sm:min-h-[38px]"
                    />
                </div>

                <div>
                    <label class="block font-semibold text-up-text-secondary mb-1">Alasan Retur</label>
                    <input
                        type="text"
                        x-model="$store.posOffline.returAlasan"
                        class="ui-input-native w-full px-3.5 py-2 rounded-xl border border-up-border bg-up-bg-input text-up-text text-base sm:text-xs min-h-[44px] sm:min-h-[38px]"
                    />
                </div>

                <div class="p-3 bg-up-bg-muted rounded-xl border border-up-border space-y-2">
                    <label class="block font-bold text-up-text">1. Produk Yang Dikembalikan (Rusak)</label>
                    <input
                        type="text"
                        x-model="$store.posOffline.returItemSearchTerm"
                        @input.debounce.300ms="$store.posOffline.searchReturItem()"
                        placeholder="Cari produk rusak di katalog lokal..."
                        class="ui-input-native w-full px-3 py-2 rounded-xl border border-up-border bg-up-bg-input text-up-text text-base sm:text-xs min-h-[44px] sm:min-h-[36px]"
                    />
                    <div class="max-h-28 overflow-y-auto overscroll-contain divide-y divide-up-border-subtle border border-up-border rounded-lg bg-up-bg-surface">
                        <template x-for="p in $store.posOffline.returItemResults" :key="p.id">
                            <button
                                type="button"
                                @click="$store.posOffline.selectedReturItem = p"
                                class="w-full text-left p-2 min-h-[40px] cursor-pointer hover:bg-emerald-500/10 flex justify-between items-center gap-2"
                                :class="$store.posOffline.selectedReturItem?.id === p.id ? 'bg-emerald-500/15 font-bold text-up-text' : 'text-up-text-secondary'"
                            >
                                <span x-text="p.nama" class="truncate"></span>
                                <svg x-show="$store.posOffline.selectedReturItem?.id === p.id" class="w-4 h-4 text-emerald-600 dark:text-emerald-400 shrink-0" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M5 13l4 4L19 7"/></svg>
                            </button>
                        </template>
                    </div>
                </div>

                <div class="p-3 bg-up-bg-muted rounded-xl border border-up-border space-y-2">
                    <label class="block font-bold text-up-text">2. Produk Pengganti (Tukar Unit)</label>
                    <input
                        type="text"
                        x-model="$store.posOffline.returSwapSearchTerm"
                        @input.debounce.300ms="$store.posOffline.searchSwapItem()"
                        placeholder="Cari unit pengganti di katalog lokal..."
                        class="ui-input-native w-full px-3 py-2 rounded-xl border border-up-border bg-up-bg-input text-up-text text-base sm:text-xs min-h-[44px] sm:min-h-[36px]"
                    />
                    <div class="max-h-28 overflow-y-auto overscroll-contain divide-y divide-up-border-subtle border border-up-border rounded-lg bg-up-bg-surface">
                        <template x-for="p in $store.posOffline.returSwapResults" :key="p.id">
                            <button
                                type="button"
                                @click="$store.posOffline.selectedSwapItem = p"
                                class="w-full text-left p-2 min-h-[40px] cursor-pointer hover:bg-emerald-500/10 flex justify-between items-center gap-2"
                                :class="$store.posOffline.selectedSwapItem?.id === p.id ? 'bg-emerald-500/15 font-bold text-up-text' : 'text-up-text-secondary'"
                            >
                                <span x-text="p.nama" class="truncate"></span>
                                <svg x-show="$store.posOffline.selectedSwapItem?.id === p.id" class="w-4 h-4 text-emerald-600 dark:text-emerald-400 shrink-0" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M5 13l4 4L19 7"/></svg>
                            </button>
                        </template>
                    </div>
                </div>
            </div>

            <div class="px-5 py-3.5 border-t border-up-border bg-up-bg-surface flex items-center justify-end gap-2 shrink-0">
                <button
                    type="button"
                    @click="$store.posOffline.modalReturOpen = false"
                    class="min-h-[44px] px-4 py-2 rounded-xl bg-up-bg-muted text-up-text-secondary text-xs font-semibold cursor-pointer"
                >
                    Batal
                </button>
                <button
                    type="button"
                    @click="$store.posOffline.submitRetur()"
                    :disabled="!$store.posOffline.returNotaAsal || !$store.posOffline.selectedReturItem || !$store.posOffline.selectedSwapItem"
                    class="min-h-[44px] px-4 py-2 rounded-xl bg-emerald-600 hover:bg-emerald-500 disabled:opacity-50 text-white text-xs font-bold cursor-pointer"
                >
                    Simpan Retur &amp; Cetak Bukti
                </button>
            </div>
        </div>
    </div>
</div>
