{{-- MODAL TAMBAH KONSUMEN BARU (.ui-v2 opaque bottom-sheet mobile & dialog desktop) --}}
@if($showPelangganBaruModal)
    <div
        class="ui-v2 fixed inset-0 z-50 flex items-end sm:items-center justify-center sm:p-4 bg-slate-950/65 overscroll-contain"
        role="dialog"
        aria-modal="true"
        aria-labelledby="pelanggan-baru-title"
        @click.self="$wire.set('showPelangganBaruModal', false)"
        @keydown.escape.window="$wire.set('showPelangganBaruModal', false)"
    >
        <div class="w-full sm:max-w-md bg-up-bg-surface border-t sm:border border-up-border rounded-t-2xl sm:rounded-2xl shadow-2xl overflow-hidden flex flex-col max-h-[92dvh] sm:max-h-[88dvh] pb-[env(safe-area-inset-bottom)] sm:pb-0">
            <div class="sm:hidden pt-2.5 pb-1 flex justify-center shrink-0" aria-hidden="true">
                <span class="w-10 h-1 rounded-full bg-up-border-strong"></span>
            </div>

            <div class="px-5 py-3.5 border-b border-up-border flex items-center justify-between gap-3 shrink-0">
                <div class="flex items-center gap-2.5">
                    <div class="w-9 h-9 rounded-xl bg-up-primary/12 text-up-primary flex items-center justify-center shrink-0">
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="1.75" viewBox="0 0 24 24" aria-hidden="true">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M18 9v3m0 0v3m0-3h3m-3 0h-3m-2-5a4 4 0 11-8 0 4 4 0 018 0zM3 20a6 6 0 0112 0v1H3v-1z" />
                        </svg>
                    </div>
                    <div>
                        <h3 id="pelanggan-baru-title" class="text-base font-bold text-up-text leading-snug">Daftar Konsumen Baru</h3>
                        <p class="text-xs text-up-text-muted">Simpan data member / mitra langsung dari kasir</p>
                    </div>
                </div>
                <button
                    type="button"
                    wire:click="$set('showPelangganBaruModal', false)"
                    class="w-11 h-11 sm:w-9 sm:h-9 rounded-xl text-up-text-muted hover:text-up-text hover:bg-up-bg-muted flex items-center justify-center cursor-pointer"
                    aria-label="Tutup modal pelanggan baru"
                >
                    <svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12" />
                    </svg>
                </button>
            </div>

            <div class="p-5 overflow-y-auto overscroll-contain space-y-3 text-xs">
                <div>
                    <label class="block font-semibold text-up-text-secondary uppercase tracking-wider text-[11px] mb-1.5">Nama Lengkap *</label>
                    <input
                        type="text"
                        wire:model="pelangganBaruForm.nama"
                        placeholder="Nama pelanggan / toko..."
                        class="ui-input-native w-full px-3.5 py-2.5 rounded-xl bg-up-bg-input border border-up-border text-base sm:text-sm font-semibold text-up-text min-h-[44px] focus:outline-none focus:border-up-primary focus:ring-2 focus:ring-up-primary/20"
                    />
                    @error('pelangganBaruForm.nama') <span class="text-up-red text-xs font-medium mt-1 block">{{ $message }}</span> @enderror
                </div>

                <div>
                    <label class="block font-semibold text-up-text-secondary uppercase tracking-wider text-[11px] mb-1.5">No. WhatsApp / HP *</label>
                    <input
                        type="text"
                        inputmode="tel"
                        wire:model="pelangganBaruForm.telepon"
                        placeholder="0812..."
                        class="ui-input-native w-full px-3.5 py-2.5 rounded-xl bg-up-bg-input border border-up-border text-base sm:text-sm font-semibold font-mono text-up-text min-h-[44px] focus:outline-none focus:border-up-primary focus:ring-2 focus:ring-up-primary/20"
                    />
                    @error('pelangganBaruForm.telepon') <span class="text-up-red text-xs font-medium mt-1 block">{{ $message }}</span> @enderror
                </div>

                <div>
                    <label class="block font-semibold text-up-text-secondary uppercase tracking-wider text-[11px] mb-1.5">Email (Opsional)</label>
                    <input
                        type="email"
                        wire:model="pelangganBaruForm.email"
                        placeholder="pelanggan@email.com"
                        class="ui-input-native w-full px-3.5 py-2.5 rounded-xl bg-up-bg-input border border-up-border text-base sm:text-sm text-up-text min-h-[44px] focus:outline-none focus:border-up-primary"
                    />
                    @error('pelangganBaruForm.email') <span class="text-up-red text-xs font-medium mt-1 block">{{ $message }}</span> @enderror
                </div>

                <div>
                    <label class="block font-semibold text-up-text-secondary uppercase tracking-wider text-[11px] mb-1.5">Alamat</label>
                    <input
                        type="text"
                        wire:model="pelangganBaruForm.alamat"
                        placeholder="Alamat singkat..."
                        class="ui-input-native w-full px-3.5 py-2.5 rounded-xl bg-up-bg-input border border-up-border text-base sm:text-sm text-up-text min-h-[44px] focus:outline-none focus:border-up-primary"
                    />
                </div>

                <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                    <div>
                        <label class="block font-semibold text-up-text-secondary uppercase tracking-wider text-[11px] mb-1.5">Tanggal Lahir</label>
                        <input
                            type="date"
                            wire:model="pelangganBaruForm.tanggal_lahir"
                            class="ui-input-native w-full px-3.5 py-2.5 rounded-xl bg-up-bg-input border border-up-border text-base sm:text-sm text-up-text min-h-[44px] focus:outline-none focus:border-up-primary"
                        />
                    </div>
                    <div>
                        <label class="block font-semibold text-up-text-secondary uppercase tracking-wider text-[11px] mb-1.5">Tipe Konsumen</label>
                        <select wire:model.live="pelangganBaruForm.tipe_konsumen" class="ui-input-native w-full px-3.5 py-2.5 rounded-xl bg-up-bg-input border border-up-border text-base sm:text-sm font-semibold text-up-text min-h-[44px] focus:outline-none focus:border-up-primary">
                            <option value="retail">Retail (Umum)</option>
                            <option value="reseller">Reseller</option>
                            <option value="agen">Agen / Mitra B2B</option>
                        </select>
                    </div>
                </div>

                @if(($pelangganBaruForm['tipe_konsumen'] ?? '') === 'agen')
                    <div>
                        <label class="block font-semibold text-amber-600 dark:text-amber-400 uppercase tracking-wider text-[11px] mb-1.5">Kode Unik Agen</label>
                        <input
                            type="text"
                            wire:model="pelangganBaruForm.kode_agen"
                            placeholder="Otomatis jika kosong"
                            class="ui-input-native w-full px-3.5 py-2.5 rounded-xl bg-up-bg-input border border-up-border text-base sm:text-sm font-mono uppercase text-up-text min-h-[44px]"
                        />
                        @error('pelangganBaruForm.kode_agen') <span class="text-up-red text-xs font-medium mt-1 block">{{ $message }}</span> @enderror
                    </div>
                @endif

                <div>
                    <label class="block font-semibold text-up-text-secondary uppercase tracking-wider text-[11px] mb-1.5">Kode Referral Upline (Opsional)</label>
                    <input
                        type="text"
                        wire:model="pelangganBaruForm.referral_kode"
                        placeholder="Masukkan Kode Agen Upline (misal: AGN-XXXXXX)"
                        class="ui-input-native w-full px-3.5 py-2.5 rounded-xl bg-up-bg-input border border-up-border text-base sm:text-sm font-mono uppercase text-up-text min-h-[44px]"
                    />
                    @error('pelangganBaruForm.referral_kode') <span class="text-up-red text-xs font-medium mt-1 block">{{ $message }}</span> @enderror
                </div>

                <label class="flex items-center gap-2.5 py-1.5 text-xs font-semibold text-up-text cursor-pointer select-none min-h-[44px]">
                    <input type="checkbox" wire:model="pelangganBaruForm.is_reseller" class="accent-up-accent w-4 h-4 rounded cursor-pointer shrink-0" />
                    <span>Daftarkan Sebagai Mitra Reseller (Akses Komisi &amp; Harga Khusus)</span>
                </label>

                <div class="p-3 rounded-xl bg-amber-500/12 border border-amber-500/25 text-amber-700 dark:text-amber-400 text-xs flex items-start gap-2">
                    <svg class="w-4 h-4 shrink-0 mt-0.5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M13 16h-1v-4h-1m1-4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z" />
                    </svg>
                    <span>Member baru diajukan ke antrean Approval Owner dan baru dapat digunakan bertransaksi setelah disetujui.</span>
                </div>
            </div>

            <div class="px-5 py-3.5 border-t border-up-border bg-up-bg-surface flex gap-2.5 shrink-0">
                <button
                    type="button"
                    wire:click="$set('showPelangganBaruModal', false)"
                    class="flex-1 min-h-[44px] py-2.5 rounded-xl bg-up-bg-muted hover:bg-up-border text-up-text-secondary font-semibold text-xs cursor-pointer transition-colors"
                >
                    Batal
                </button>
                <button
                    type="button"
                    wire:click="simpanPelangganBaru"
                    wire:loading.attr="disabled"
                    wire:target="simpanPelangganBaru"
                    class="flex-1 min-h-[44px] py-2.5 rounded-xl bg-up-primary hover:bg-up-primary-dark text-white font-bold text-xs cursor-pointer transition-transform active:scale-[0.98] disabled:opacity-60"
                >
                    Simpan Pelanggan
                </button>
            </div>
        </div>
    </div>
@endif
