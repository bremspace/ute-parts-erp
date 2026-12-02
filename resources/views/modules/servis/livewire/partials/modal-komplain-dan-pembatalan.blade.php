{{-- Modal: Batalkan Item Pekerjaan --}}
@if($showBatalItemModal)
    @teleport('body')
        <div class="ui-v2 fixed inset-0 z-50 flex items-center justify-center bg-slate-950/75 p-4" role="dialog" aria-modal="true" aria-label="Batalkan Item Pekerjaan">
            <div class="w-full max-w-md bg-up-bg-surface p-6 rounded-3xl border border-up-border shadow-2xl relative text-up-text">
                <div class="flex items-center justify-between gap-3 pb-3 mb-4 border-b border-up-border">
                    <div>
                        <h3 class="text-base font-bold text-up-text">Batalkan Item Pekerjaan</h3>
                        <p class="text-xs text-up-text-muted mt-0.5">Penghapusan item jasa atau sparepart dari tiket servis</p>
                    </div>
                    <button type="button" wire:click="$set('showBatalItemModal', false)" class="min-w-[44px] min-h-[44px] sm:min-w-[32px] sm:min-h-[32px] text-up-text-muted hover:text-up-text cursor-pointer flex items-center justify-center p-1 rounded-lg hover:bg-up-bg-hover transition-colors" aria-label="Tutup">
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12"/></svg>
                    </button>
                </div>

                <div class="space-y-4">
                    <div class="p-3.5 rounded-xl bg-rose-500/10 border border-rose-500/25 text-xs text-up-text-secondary space-y-1">
                        <p class="font-bold text-rose-600 dark:text-rose-400">Item: {{ $batalItemNama }}</p>
                        <p>Jika berupa suku cadang/part, sistem otomatis mengembalikan stok ke gudang asal dan melepas klaim Serial Number (SN).</p>
                    </div>

                    <div>
                        <label class="block text-xs font-semibold text-up-text-secondary mb-1.5">Alasan Pembatalan <span class="text-rose-500">*</span></label>
                        <textarea
                            wire:model="batalItemAlasan"
                            rows="2"
                            class="ui-input-native w-full px-3.5 py-2.5 rounded-xl bg-up-bg-input border border-up-border text-base sm:text-xs text-up-text focus:outline-none focus:ring-2 focus:ring-up-primary"
                            placeholder="Contoh: Part tidak cocok / dibatalkan pelanggan / stok cacat..."
                        ></textarea>
                    </div>

                    <div class="flex justify-end gap-2 pt-2">
                        <button type="button" wire:click="$set('showBatalItemModal', false)" class="min-h-[44px] sm:min-h-[38px] px-4 py-2 rounded-xl bg-up-bg-muted hover:bg-up-bg-hover text-up-text-secondary font-semibold text-xs border border-up-border transition-colors cursor-pointer">
                            Kembali
                        </button>
                        <button type="button" wire:click="batalkanItem" class="min-h-[44px] sm:min-h-[38px] px-4 py-2 rounded-xl bg-rose-600 hover:bg-rose-700 text-white font-bold text-xs transition-colors shadow-sm cursor-pointer">
                            Ya, Batalkan Item
                        </button>
                    </div>
                </div>
            </div>
        </div>
    @endteleport
@endif

{{-- Modal: Batal Servis & Kembalikan Unit (Estimasi Ditolak) --}}
@if($showBatalReturModal)
    @teleport('body')
        <div class="ui-v2 fixed inset-0 z-50 flex items-center justify-center bg-slate-950/75 p-4" role="dialog" aria-modal="true" aria-label="Batalkan Servis dan Kembalikan Unit">
            <div class="w-full max-w-lg bg-up-bg-surface p-6 rounded-3xl border border-up-border shadow-2xl relative text-up-text">
                <div class="flex items-center justify-between gap-3 pb-4 mb-4 border-b border-up-border">
                    <div>
                        <h3 class="text-base font-bold text-up-text">Batalkan Servis &amp; Kembalikan Unit</h3>
                        <p class="text-xs text-up-text-muted mt-0.5">Penyerahan kembali unit gadget kepada pelanggan tanpa perbaikan</p>
                    </div>
                    <button type="button" wire:click="$set('showBatalReturModal', false)" class="min-w-[44px] min-h-[44px] sm:min-w-[32px] sm:min-h-[32px] text-up-text-muted hover:text-up-text cursor-pointer flex items-center justify-center p-1 rounded-lg hover:bg-up-bg-hover transition-colors" aria-label="Tutup">
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12"/></svg>
                    </button>
                </div>

                <div class="space-y-4">
                    <div class="p-3.5 rounded-2xl bg-rose-500/10 border border-rose-500/25 text-xs text-up-text-secondary space-y-1">
                        <p class="font-bold text-rose-600 dark:text-rose-400">Perhatian:</p>
                        <p>Tiket servis akan diubah menjadi status <strong class="text-up-text">Diambil</strong> (Selesai/Ditutup tanpa perbaikan). Unit fisik dirakit kembali dalam kondisi semula dan diserahkan kepada konsumen.</p>
                    </div>

                    <div>
                        <label class="block text-xs font-semibold text-up-text-secondary mb-1.5">Catatan Serah Terima Pengembalian Unit</label>
                        <textarea
                            wire:model="batalReturCatatan"
                            rows="3"
                            class="ui-input-native w-full px-3.5 py-2.5 rounded-xl bg-up-bg-input border border-up-border text-base sm:text-xs text-up-text focus:outline-none focus:ring-2 focus:ring-up-primary"
                            placeholder="Catatan penyerahan unit kembali ke pemilik..."
                        ></textarea>
                    </div>

                    <div class="flex justify-end gap-2 pt-2">
                        <button type="button" wire:click="$set('showBatalReturModal', false)" class="min-h-[44px] sm:min-h-[38px] px-4 py-2 rounded-xl bg-up-bg-muted hover:bg-up-bg-hover text-up-text-secondary font-semibold text-xs border border-up-border transition-colors cursor-pointer">
                            Batal
                        </button>
                        <button type="button" wire:click="prosesBatalRetur" class="min-h-[44px] sm:min-h-[38px] px-5 py-2 rounded-xl bg-rose-600 hover:bg-rose-700 text-white font-bold text-xs transition-colors shadow-sm cursor-pointer active:scale-[0.98]">
                            Konfirmasi Serah Terima &amp; Tutup Tiket
                        </button>
                    </div>
                </div>
            </div>
        </div>
    @endteleport
@endif

{{-- Modal: Goodwill --}}
@if($showGoodwillModal)
    @teleport('body')
        <div class="ui-v2 fixed inset-0 z-50 flex items-center justify-center bg-slate-950/75 p-4" role="dialog" aria-modal="true" aria-label="Ajukan Goodwill">
            <div class="w-full max-w-md bg-up-bg-surface p-6 rounded-3xl border border-up-border shadow-2xl relative text-up-text">
                <div class="flex items-center justify-between gap-3 pb-3 mb-4 border-b border-up-border">
                    <div>
                        <h3 class="text-base font-bold text-up-text">Ajukan Goodwill</h3>
                        <p class="text-xs text-up-text-muted mt-0.5">Diskon kompensasi untuk kasus ambigu — butuh persetujuan regulator</p>
                    </div>
                    <button type="button" wire:click="$set('showGoodwillModal', false)" class="min-w-[44px] min-h-[44px] sm:min-w-[32px] sm:min-h-[32px] text-up-text-muted hover:text-up-text cursor-pointer flex items-center justify-center p-1 rounded-lg hover:bg-up-bg-hover transition-colors" aria-label="Tutup">
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12"/></svg>
                    </button>
                </div>

                <div class="space-y-4">
                    <div>
                        <label class="block text-xs font-semibold text-up-text-secondary mb-1.5">Nominal Goodwill (Rp) <span class="text-rose-500">*</span></label>
                        <input type="number" min="0" wire:model="goodwillAmount"
                            class="ui-input-native w-full px-3.5 py-2.5 rounded-xl bg-up-bg-input border border-up-border text-base sm:text-xs font-mono tabular-nums text-up-text min-h-[44px] focus:outline-none focus:ring-2 focus:ring-up-primary"
                            placeholder="Contoh: 50000" />
                    </div>

                    <div>
                        <label class="block text-xs font-semibold text-up-text-secondary mb-1.5">Alasan <span class="text-rose-500">*</span></label>
                        <textarea wire:model="goodwillAlasan" rows="3"
                            class="ui-input-native w-full px-3.5 py-2.5 rounded-xl bg-up-bg-input border border-up-border text-base sm:text-xs text-up-text focus:outline-none focus:ring-2 focus:ring-up-primary"
                            placeholder="Contoh: Penyebab kerusakan ambigu antara garansi & pemakaian konsumen; diberi kompensasi sebagian..."></textarea>
                    </div>

                    <label class="flex items-start gap-2.5 text-xs text-up-text-secondary cursor-pointer">
                        <input type="checkbox" wire:model="goodwillSebagaiVoucher" class="mt-0.5 rounded border-up-border text-up-primary focus:ring-up-primary">
                        <span>Berikan sebagai <strong class="text-up-text">voucher</strong> (tidak mengurangi tagihan tiket ini; dipakai otomatis pada servis berikutnya pelanggan yang sama)</span>
                    </label>

                    <div class="flex justify-end gap-2 pt-2">
                        <button type="button" wire:click="$set('showGoodwillModal', false)"
                            class="min-h-[44px] sm:min-h-[38px] px-4 py-2 rounded-xl bg-up-bg-muted hover:bg-up-bg-hover text-up-text-secondary font-semibold text-xs border border-up-border transition-colors cursor-pointer">Kembali</button>
                        <button type="button" wire:click="prosesGoodwill"
                            class="min-h-[44px] sm:min-h-[38px] px-4 py-2 rounded-xl bg-up-primary hover:bg-up-primary-dark text-up-primary-fg font-bold text-xs transition-colors cursor-pointer">Ajukan</button>
                    </div>
                </div>
            </div>
        </div>
    @endteleport
@endif

{{-- Modal: Komplain Pasca-Servis --}}
@if($showKomplainModal)
    @teleport('body')
        <div class="ui-v2 fixed inset-0 z-50 flex items-center justify-center bg-slate-950/75 p-4" role="dialog" aria-modal="true" aria-label="Komplain Pasca-Servis">
            <div class="w-full max-w-md bg-up-bg-surface p-6 rounded-3xl border border-up-border shadow-2xl relative text-up-text">
                <div class="flex items-center justify-between gap-3 pb-3 mb-4 border-b border-up-border">
                    <div>
                        <h3 class="text-base font-bold text-up-text">Komplain Pasca-Servis</h3>
                        <p class="text-xs text-up-text-muted mt-0.5">Konsumen kembali ke toko dengan keluhan setelah servis selesai</p>
                    </div>
                    <button type="button" wire:click="$set('showKomplainModal', false)" class="min-w-[44px] min-h-[44px] sm:min-w-[32px] sm:min-h-[32px] text-up-text-muted hover:text-up-text cursor-pointer flex items-center justify-center p-1 rounded-lg hover:bg-up-bg-hover transition-colors" aria-label="Tutup">
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12"/></svg>
                    </button>
                </div>

                <div class="space-y-4">
                    <div class="p-3.5 rounded-xl bg-amber-500/10 border border-amber-500/25 text-xs text-up-text-secondary space-y-1">
                        <p class="font-bold text-amber-700 dark:text-amber-300">Alur:</p>
                        <p>Tiket komplain baru ditautkan ke tiket servis asal. Status garansi (berlaku / habis) dicatat otomatis sebagai dasar kebijakan perbaikan ulang.</p>
                    </div>

                    <div>
                        <label class="block text-xs font-semibold text-up-text-secondary mb-1.5">Keluhan Konsumen <span class="text-rose-500">*</span></label>
                        <textarea
                            wire:model="komplainKeluhan"
                            rows="3"
                            class="ui-input-native w-full px-3.5 py-2.5 rounded-xl bg-up-bg-input border border-up-border text-base sm:text-xs text-up-text focus:outline-none focus:ring-2 focus:ring-up-primary"
                            placeholder="Contoh: LCD mulai bergaris 3 hari setelah servis / tombol power tidak berfungsi..."
                        ></textarea>
                    </div>

                    <div>
                        <label class="block text-xs font-semibold text-up-text-secondary mb-1.5">Catatan Toko</label>
                        <textarea
                            wire:model="komplainCatatan"
                            rows="2"
                            class="ui-input-native w-full px-3.5 py-2.5 rounded-xl bg-up-bg-input border border-up-border text-base sm:text-xs text-up-text focus:outline-none focus:ring-2 focus:ring-up-primary"
                            placeholder="Kondisi unit saat diterima, hasil pengecekan awal..."
                        ></textarea>
                    </div>

                    <div class="flex justify-end gap-2 pt-2">
                        <button type="button" wire:click="$set('showKomplainModal', false)"
                            class="min-h-[44px] sm:min-h-[38px] px-4 py-2 rounded-xl bg-up-bg-muted hover:bg-up-bg-hover text-up-text-secondary font-semibold text-xs border border-up-border transition-colors cursor-pointer">
                            Kembali
                        </button>
                        <button type="button" wire:click="prosesKomplain"
                            class="min-h-[44px] sm:min-h-[38px] px-4 py-2 rounded-xl bg-up-primary hover:bg-up-primary-dark text-up-primary-fg font-bold text-xs transition-colors cursor-pointer">
                            Buat Tiket Komplain
                        </button>
                    </div>
                </div>
            </div>
        </div>
    @endteleport
@endif

{{-- Modal: Batalkan Servis Saat Pengerjaan (ISO 9001 §8.7) --}}
@if($showBatalModal)
    @teleport('body')
        <div class="ui-v2 fixed inset-0 z-50 flex items-center justify-center bg-slate-950/75 p-4" role="dialog" aria-modal="true" aria-label="Batalkan Servis">
            <div class="w-full max-w-md bg-up-bg-surface p-6 rounded-3xl border border-up-border shadow-2xl relative text-up-text">
                <div class="flex items-center justify-between gap-3 pb-3 mb-4 border-b border-up-border">
                    <div>
                        <h3 class="text-base font-bold text-up-text">Batalkan Servis</h3>
                        <p class="text-xs text-up-text-muted mt-0.5">Unit akan diserahkan kembali kepada pelanggan tanpa biaya</p>
                    </div>
                    <button type="button" wire:click="$set('showBatalModal', false)" class="min-w-[44px] min-h-[44px] sm:min-w-[32px] sm:min-h-[32px] text-up-text-muted hover:text-up-text cursor-pointer flex items-center justify-center p-1 rounded-lg hover:bg-up-bg-hover transition-colors" aria-label="Tutup">
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12"/></svg>
                    </button>
                </div>

                <div class="space-y-4">
                    <div class="p-3.5 rounded-xl bg-rose-500/10 border border-rose-500/25 text-xs text-up-text-secondary space-y-1">
                        <p class="font-bold text-rose-600 dark:text-rose-400">Perhatian:</p>
                        <p>Pembatalan hanya atas <strong class="text-up-text">permintaan langsung konsumen di toko</strong> (tidak tersedia secara online) dan dieksekusi teknisi/admin berwenang.</p>
                        <p>Stok part yang sudah dipakai akan dikembalikan ke gudang asal dan klaim Serial Number dilepas. Alasan wajib diisi (audit ISO 9001 &sect;8.7).</p>
                    </div>

                    <div>
                        <label class="block text-xs font-semibold text-up-text-secondary mb-1.5">Alasan Pembatalan <span class="text-rose-500">*</span></label>
                        <textarea
                            wire:model="batalAlasan"
                            rows="3"
                            class="ui-input-native w-full px-3.5 py-2.5 rounded-xl bg-up-bg-input border border-up-border text-base sm:text-xs text-up-text focus:outline-none focus:ring-2 focus:ring-up-primary"
                            placeholder="Contoh: Konsumen membatalkan langsung di toko / unit tidak jadi diperbaiki / part tidak tersedia..."
                        ></textarea>
                    </div>

                    <div class="flex justify-end gap-2 pt-2">
                        <button type="button" wire:click="$set('showBatalModal', false)" class="min-h-[44px] sm:min-h-[38px] px-4 py-2 rounded-xl bg-up-bg-muted hover:bg-up-bg-hover text-up-text-secondary font-semibold text-xs border border-up-border transition-colors cursor-pointer">
                            Kembali
                        </button>
                        <button type="button" wire:click="prosesBatal" class="min-h-[44px] sm:min-h-[38px] px-4 py-2 rounded-xl bg-rose-600 hover:bg-rose-700 text-white font-bold text-xs transition-colors shadow-sm cursor-pointer">
                            Ya, Batalkan Servis
                        </button>
                    </div>
                </div>
            </div>
        </div>
    @endteleport
@endif
