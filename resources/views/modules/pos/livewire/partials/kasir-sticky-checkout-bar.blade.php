{{-- Bottom Sticky Checkout Control Bar (Zero backdrop-blur, Safe Area mobile, 48px primary BAYAR CTA) --}}
<div class="ui-v2 fixed inset-x-0 bottom-0 z-40 border-t border-up-border pt-2.5 sm:pt-3 mt-1.5 flex items-center justify-between gap-2.5 flex-wrap bg-up-bg-surface px-3 pb-[max(env(safe-area-inset-bottom,0px),0.625rem)] sm:static sm:inset-auto sm:mx-0 sm:mb-0 sm:px-0 sm:pb-0 shadow-[0_-4px_16px_rgba(0,0,0,0.08)] dark:shadow-[0_-4px_16px_rgba(0,0,0,0.45)] sm:shadow-none">
    {{-- Desktop Status Kas & Transaksi Ditahan --}}
    <div class="hidden sm:flex items-center gap-2.5 flex-wrap">
        <div class="flex items-center gap-2 flex-wrap">
            @if($kasAktif)
                <span class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-xl bg-up-mint/15 text-emerald-700 dark:text-emerald-400 border border-up-mint/30 font-semibold text-xs">
                    <span class="w-1.5 h-1.5 rounded-full bg-up-mint" aria-hidden="true"></span>
                    <span>Kas Aktif</span>
                </span>
                <button type="button" wire:click="bukaMutasiKasModal('keluar')" class="text-xs font-semibold text-up-accent hover:underline cursor-pointer">± Mutasi</button>
                <span class="text-up-border">|</span>
                <button type="button" wire:click="tutupKasModal" class="text-xs font-semibold text-amber-600 dark:text-amber-400 hover:text-up-red cursor-pointer">Tutup Kas</button>
            @elseif($kasPendingApproval)
                <span class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-xl bg-up-amber/15 text-amber-700 dark:text-amber-400 border border-up-amber/30 font-semibold text-xs">
                    <span class="w-1.5 h-1.5 rounded-full bg-up-amber" aria-hidden="true"></span>
                    <span>Review Tutup Kas</span>
                </span>
            @else
                <span class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-xl bg-up-red/15 text-up-red border border-up-red/30 font-semibold text-xs">
                    <span class="w-1.5 h-1.5 rounded-full bg-up-red" aria-hidden="true"></span>
                    <span>Kas Belum Dibuka</span>
                </span>
                <button type="button" wire:click="bukaKasModal" class="text-xs font-semibold text-up-primary hover:underline cursor-pointer">Buka Kas</button>
            @endif
        </div>

        <span class="text-up-border">|</span>

        <button
            type="button"
            wire:click="bukaDitahanPanel"
            class="text-xs font-semibold text-up-text-secondary hover:text-amber-600 dark:hover:text-amber-400 flex items-center gap-1.5 cursor-pointer py-1 transition-colors"
            title="Buka Daftar Transaksi Ditahan (F6)"
        >
            <span>Ditahan</span>
            <span class="px-2 py-0.5 rounded-full text-[11px] font-mono font-bold tabular-nums leading-snug {{ $ditahanList->isNotEmpty() ? 'bg-up-amber/20 text-amber-700 dark:text-amber-400 border border-up-amber/30' : 'bg-up-bg-muted text-up-text-muted' }}">
                {{ $ditahanList->count() }}
            </span>
        </button>
    </div>

    {{-- Right Totals Breakdown & Checkout Action Buttons --}}
    <div class="flex items-center gap-3 sm:gap-4 flex-wrap ml-auto w-full sm:w-auto justify-between sm:justify-end">
        <div class="flex flex-col sm:flex-row sm:items-center gap-x-3 gap-y-0.5 text-xs text-up-text-secondary w-full sm:w-auto">
            @if($this->potonganKemasan > 0)
                <div>
                    <span>Retail:</span>
                    <span class="line-through tabular-nums">Rp {{ number_format($this->subtotalRetail, 0, ',', '.') }}</span>
                </div>
            @endif
            <div>
                <span>Subtotal:</span>
                <span class="font-semibold text-up-text tabular-nums">Rp {{ number_format($subtotal, 0, ',', '.') }}</span>
            </div>
            <div class="flex flex-wrap items-center gap-x-3 gap-y-0.5">
                @if($this->diskonTierTotal > 0)
                    <div class="text-sky-600 dark:text-sky-400 font-semibold">
                        <span>Diskon Member:</span>
                        <span class="tabular-nums">-Rp {{ number_format($this->diskonTierTotal, 0, ',', '.') }}</span>
                    </div>
                @endif
                @if($this->potonganKemasan > 0)
                    <div class="text-emerald-600 dark:text-emerald-400 font-semibold">
                        <span>Diskon Kemasan:</span>
                        <span class="tabular-nums">-Rp {{ number_format($this->potonganKemasan, 0, ',', '.') }}</span>
                    </div>
                @endif
                @if($diskonPartai > 0)
                    <div class="text-up-accent font-semibold">
                        <span>Potongan Partai{{ $diskonPartaiPersen > 0 ? ' ('.(float) $diskonPartaiPersen.'%)' : '' }}:</span>
                        <span class="tabular-nums">-Rp {{ number_format($diskonPartai, 0, ',', '.') }}</span>
                    </div>
                @endif
                @if($diskonPoin > 0)
                    <div class="text-emerald-600 dark:text-emerald-400 font-semibold">
                        <span>Potongan Poin:</span>
                        <span class="tabular-nums">-Rp {{ number_format($diskonPoin, 0, ',', '.') }}</span>
                    </div>
                @endif
                @if($diskonTotal > 0)
                    <button
                        type="button"
                        wire:click="openDiskonModal"
                        class="text-amber-600 dark:text-amber-400 font-semibold hover:underline flex items-center gap-1 cursor-pointer"
                        title="Klik untuk ubah Diskon Langsung"
                    >
                        <span>Potongan Kasir:</span>
                        <span class="tabular-nums">-Rp {{ number_format($diskonTotal, 0, ',', '.') }}</span>
                    </button>
                @else
                    <button
                        type="button"
                        wire:click="openDiskonModal"
                        class="px-2 py-0.5 rounded-md bg-amber-500/12 hover:bg-amber-500/20 text-amber-700 dark:text-amber-400 border border-amber-500/30 font-semibold text-[11px] cursor-pointer transition-colors leading-snug"
                        title="Beri Diskon Langsung pada transaksi"
                    >
                        + Diskon Langsung
                    </button>
                @endif
                @if($this->totalDiskon > 0)
                    <div class="font-bold text-up-text">
                        <span>Total Diskon:</span>
                        <span class="tabular-nums">-Rp {{ number_format($this->totalDiskon, 0, ',', '.') }}</span>
                    </div>
                @endif
                @if($pajakNominal > 0)
                    <div>
                        <span>PPN:</span>
                        <span class="font-semibold tabular-nums">+Rp {{ number_format($pajakNominal, 0, ',', '.') }}</span>
                    </div>
                @endif
            </div>
        </div>

        <div class="w-full sm:w-auto flex flex-col sm:flex-row items-stretch sm:items-center gap-2">
            <div class="grid grid-cols-2 sm:flex sm:items-center gap-2">
                <button
                    type="button"
                    wire:click="clearCart"
                    class="px-3.5 py-2 rounded-xl bg-transparent hover:bg-up-red/10 text-up-text-secondary hover:text-up-red font-medium text-xs transition-colors border border-up-border hover:border-up-red/30 cursor-pointer active:scale-[0.98] min-h-[44px] flex items-center justify-center gap-1.5"
                >
                    <span>Batal</span>
                    <span class="hidden sm:inline text-[11px] font-mono opacity-65">(ESC)</span>
                </button>

                <button
                    type="button"
                    wire:click="tahanTransaksi"
                    class="px-3.5 py-2 rounded-xl bg-up-bg-muted hover:bg-up-border/60 text-up-text font-medium text-xs transition-colors border border-up-border cursor-pointer active:scale-[0.98] min-h-[44px] flex items-center justify-center gap-1.5"
                >
                    <span>Tahan</span>
                    <span class="hidden sm:inline text-[11px] font-mono opacity-65">(F6)</span>
                </button>
            </div>

            <button
                type="button"
                wire:click="openPaymentModal"
                class="w-full sm:w-auto px-5 py-2.5 rounded-xl bg-emerald-600 hover:bg-emerald-500 text-white font-semibold text-sm shadow-sm transition-transform duration-150 active:scale-[0.98] cursor-pointer min-h-[48px] sm:min-h-[44px] flex items-center justify-between sm:justify-center gap-3"
            >
                <span class="flex items-center gap-2">
                    <svg class="w-4 h-4 text-white shrink-0" fill="none" stroke="currentColor" stroke-width="1.75" viewBox="0 0 24 24" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M17 9V7a2 2 0 00-2-2H5a2 2 0 00-2 2v6a2 2 0 002 2h2m2 4h10a2 2 0 002-2v-6a2 2 0 00-2-2H9a2 2 0 00-2 2v6a2 2 0 002 2zm7-5a2 2 0 11-4 0 2 2 0 014 0z" />
                    </svg>
                    <span>BAYAR</span>
                    <span class="hidden sm:inline text-[11px] font-mono px-1.5 py-0.5 rounded bg-emerald-700/70 text-emerald-100 leading-snug">F4</span>
                </span>
                <span class="px-2.5 py-0.5 rounded-lg bg-black/20 text-white text-xs font-mono font-semibold tabular-nums whitespace-nowrap">
                    Rp {{ number_format($totalAkhir, 0, ',', '.') }}
                </span>
            </button>
        </div>
    </div>
</div>
