{{-- MODAL VOID TRANSAKSI DENGAN OTORISASI SUPERVISOR (.ui-v2 opaque) --}}
@if($showVoidModal)
    <div
        class="ui-v2 fixed inset-0 z-50 flex items-end sm:items-center justify-center sm:p-4 bg-slate-950/65 overscroll-contain"
        role="dialog"
        aria-modal="true"
        aria-labelledby="void-modal-title"
        x-data="{}"
        @click.self="$wire.tutupVoidModal()"
        @keydown.escape.window="$wire.tutupVoidModal()"
    >
        <div class="w-full sm:max-w-md bg-up-bg-surface border-t sm:border border-up-red/40 rounded-t-2xl sm:rounded-2xl shadow-2xl overflow-hidden flex flex-col max-h-[92dvh] sm:max-h-[88dvh] pb-[env(safe-area-inset-bottom)] sm:pb-0">
            <div class="sm:hidden pt-2.5 pb-1 flex justify-center shrink-0" aria-hidden="true">
                <span class="w-10 h-1 rounded-full bg-up-border-strong"></span>
            </div>

            <div class="px-5 py-3.5 border-b border-up-border bg-up-red/10 flex items-center justify-between gap-3 shrink-0">
                <div class="flex items-center gap-2.5 min-w-0">
                    <div class="w-9 h-9 rounded-xl bg-up-red/15 text-up-red flex items-center justify-center shrink-0">
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="1.75" viewBox="0 0 24 24" aria-hidden="true">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z" />
                        </svg>
                    </div>
                    <div>
                        <h3 id="void-modal-title" class="text-base font-bold text-up-text leading-snug">Void Transaksi</h3>
                        <p class="text-xs text-up-red font-medium">Memerlukan Otorisasi Supervisor / Admin</p>
                    </div>
                </div>
                <button
                    type="button"
                    wire:click="tutupVoidModal"
                    class="w-11 h-11 sm:w-9 sm:h-9 rounded-xl text-up-text-muted hover:text-up-text hover:bg-up-bg-muted flex items-center justify-center cursor-pointer shrink-0"
                    aria-label="Tutup modal void"
                >
                    <svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12" />
                    </svg>
                </button>
            </div>

            <div class="p-5 overflow-y-auto overscroll-contain space-y-4">
                <div class="p-3.5 rounded-xl bg-up-bg-muted border border-up-border space-y-1.5 text-xs">
                    <div class="flex justify-between items-center gap-2">
                        <span class="text-up-text-muted">No. Transaksi</span>
                        <span class="font-mono font-bold text-up-text">{{ $voidNoTransaksi }}</span>
                    </div>
                    <div class="flex justify-between items-center gap-2">
                        <span class="text-up-text-muted">Total Nominal</span>
                        <span class="font-mono font-extrabold text-emerald-600 dark:text-emerald-400 tabular-nums">Rp {{ number_format($voidTotalAkhir, 0, ',', '.') }}</span>
                    </div>
                </div>

                <div class="p-3 rounded-xl bg-up-red/10 border border-up-red/25 text-xs text-up-red space-y-1">
                    <p class="font-semibold flex items-center gap-1.5">
                        <svg class="w-4 h-4 shrink-0" fill="none" stroke="currentColor" stroke-width="1.75" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M13 16h-1v-4h-1m1-4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                        <span>Dampak Pembatalan (Void):</span>
                    </p>
                    <ul class="list-disc list-inside space-y-0.5 text-[11px] pl-1 text-up-text-secondary leading-relaxed">
                        <li>Stok barang otomatis dikembalikan ke gudang cabang</li>
                        <li>Jurnal pendapatan &amp; HPP dibalikkan di Akunting</li>
                        <li>Piutang atau komisi terkait akan dibatalkan</li>
                        <li>Poin &amp; total belanja loyalitas konsumen dikurangi</li>
                    </ul>
                </div>

                <div>
                    <label class="block text-xs font-semibold text-up-text-secondary mb-1.5">
                        Alasan Void / Pembatalan *
                    </label>
                    <textarea
                        wire:model="voidAlasan"
                        rows="2"
                        placeholder="Contoh: Konsumen membatalkan pembelian / salah input nominal"
                        class="ui-input-native w-full px-3.5 py-2.5 rounded-xl bg-up-bg-input border border-up-border text-base sm:text-sm font-medium text-up-text focus:outline-none focus:border-up-red focus:ring-2 focus:ring-up-red/20"
                    ></textarea>
                    @error('voidAlasan') <span class="text-xs text-up-red font-semibold mt-1 block">{{ $message }}</span> @enderror
                </div>

                <div class="pt-3 border-t border-up-border space-y-3">
                    <div class="flex items-center gap-1.5 text-xs font-bold text-up-text">
                        <svg class="w-4 h-4 text-up-amber shrink-0" fill="none" stroke="currentColor" stroke-width="1.75" viewBox="0 0 24 24" aria-hidden="true">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M12 15v2m-6 4h12a2 2 0 002-2v-6a2 2 0 00-2-2H6a2 2 0 00-2 2v6a2 2 0 002 2zm10-10V7a4 4 0 00-8 0v4h8z" />
                        </svg>
                        <span>Otorisasi Supervisor / Admin Toko</span>
                    </div>

                    <div>
                        <label class="block text-xs font-medium text-up-text-secondary mb-1.5">
                            Email / Username Supervisor *
                        </label>
                        <input
                            type="text"
                            wire:model="voidSupervisorAuth"
                            placeholder="admin@bremspace.id"
                            class="ui-input-native w-full px-3.5 py-2.5 rounded-xl bg-up-bg-input border border-up-border text-base sm:text-sm font-medium text-up-text min-h-[44px] focus:outline-none focus:border-up-primary"
                        />
                        @error('voidSupervisorAuth') <span class="text-xs text-up-red font-semibold mt-1 block">{{ $message }}</span> @enderror
                    </div>

                    <div>
                        <label class="block text-xs font-medium text-up-text-secondary mb-1.5">
                            Password Supervisor *
                        </label>
                        <input
                            type="password"
                            wire:model="voidSupervisorPassword"
                            placeholder="Masukkan password"
                            class="ui-input-native w-full px-3.5 py-2.5 rounded-xl bg-up-bg-input border border-up-border text-base sm:text-sm font-medium text-up-text min-h-[44px] focus:outline-none focus:border-up-primary"
                        />
                        @error('voidSupervisorPassword') <span class="text-xs text-up-red font-semibold mt-1 block">{{ $message }}</span> @enderror
                    </div>
                </div>
            </div>

            <div class="px-5 py-3.5 border-t border-up-border bg-up-bg-muted flex items-center justify-end gap-2.5 shrink-0">
                <button
                    type="button"
                    wire:click="tutupVoidModal"
                    class="min-h-[44px] px-4 py-2 rounded-xl text-xs font-semibold text-up-text-secondary hover:bg-up-border/50 transition-colors cursor-pointer"
                >
                    Batal
                </button>
                <button
                    type="button"
                    wire:click="prosesVoidTransaksi"
                    wire:loading.attr="disabled"
                    wire:target="prosesVoidTransaksi"
                    class="min-h-[44px] px-5 py-2 rounded-xl text-xs font-bold text-white bg-up-red hover:bg-red-600 transition-transform active:scale-[0.98] cursor-pointer flex items-center gap-1.5 disabled:opacity-60"
                >
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16" />
                    </svg>
                    <span>Konfirmasi Void</span>
                </button>
            </div>
        </div>
    </div>
@endif
