{{-- Member Loyalty, Partai Discount & Poin Conversion Bar --}}
@if($customer || $diskonPartai > 0 || $diskonPoin > 0)
    @php
        $cfgPartai = $customer ? app(\App\Modules\Crm\Services\KonfigurasiService::class) : null;
    @endphp
    <div class="ui-v2 mt-2.5 p-2.5 rounded-xl bg-up-bg-muted border border-up-border flex flex-wrap items-center justify-between gap-2 text-xs shrink-0">
        {{-- Sisi Kiri: Info Partai --}}
        <div class="flex items-center gap-2 flex-wrap">
            @if($diskonPartai > 0)
                <div class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-lg bg-up-mint/15 text-emerald-700 dark:text-emerald-400 border border-up-mint/30 font-semibold text-xs">
                    <svg class="w-4 h-4 shrink-0" fill="none" stroke="currentColor" stroke-width="1.75" viewBox="0 0 24 24" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M7 7h.01M7 3h5c.512 0 1.024.195 1.414.586l7 7a2 2 0 010 2.828l-7 7a2 2 0 01-2.828 0l-7-7A1.994 1.994 0 013 12V7a4 4 0 014-4z" />
                    </svg>
                    <span>{{ $alasanPartai }}</span>
                    <span class="tabular-nums font-bold">-Rp {{ number_format($diskonPartai, 0, ',', '.') }}</span>
                </div>
            @elseif($cfgPartai && $cfgPartai->hargaPartaiAktif())
                @php
                    $syaratList = [];
                    if ($cfgPartai->hargaPartaiMinQty() > 0 && $cfgPartai->hargaPartaiQtyDiskonPersen() > 0) {
                        $syaratList[] = 'min. ' . $cfgPartai->hargaPartaiMinQty() . ' pcs (' . $cfgPartai->hargaPartaiQtyDiskonPersen() . '%)';
                    }
                    if ($cfgPartai->hargaPartaiMinNominal() > 0 && $cfgPartai->hargaPartaiNominalDiskonPersen() > 0) {
                        $syaratList[] = 'min. Rp ' . number_format($cfgPartai->hargaPartaiMinNominal(), 0, ',', '.') . ' (' . $cfgPartai->hargaPartaiNominalDiskonPersen() . '%)';
                    }
                @endphp
                @if(count($syaratList) > 0)
                    <div class="flex items-center gap-1.5 text-xs text-up-text-secondary">
                        <svg class="w-4 h-4 text-up-text-muted shrink-0" fill="none" stroke="currentColor" stroke-width="1.75" viewBox="0 0 24 24" aria-hidden="true">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M20 7l-8-4-8 4m16 0l-8 4m8-4v10l-8 4m0-10L4 7m8 4v10M4 7v10l8 4" />
                        </svg>
                        <span>Syarat Diskon Partai Member: {{ implode(' atau ', $syaratList) }}</span>
                    </div>
                @endif
            @endif
        </div>

        {{-- Sisi Kanan: Penukaran Poin Member --}}
        @if($customer && ($customer->poin_loyalty > 0 || $poinDitukar > 0))
            @php
                $ratePoin = app(\App\Modules\Crm\Services\PelangganService::class)->nilaiTukarPoinPelanggan($customer);
            @endphp
            <div class="flex items-center gap-2 flex-wrap ml-auto">
                <span class="text-xs text-up-text-secondary tabular-nums">
                    Saldo: <strong class="text-up-text font-semibold">{{ number_format($customer->poin_loyalty ?? 0) }} pts</strong>
                    (Rp {{ number_format(($customer->poin_loyalty ?? 0) * $ratePoin, 0, ',', '.') }} · @ Rp {{ number_format($ratePoin, 0, ',', '.') }}/pt)
                </span>
                <div class="inline-flex items-center gap-1 bg-up-bg-surface border border-up-border rounded-xl p-1">
                    <span class="text-[11px] text-up-text-muted pl-1.5 font-semibold">Tukar Poin:</span>
                    <input
                        type="number"
                        wire:model.live.debounce.300ms="poinDitukar"
                        min="0"
                        max="{{ $customer->poin_loyalty ?? 0 }}"
                        class="ui-input-native w-16 sm:w-14 px-1.5 py-1 text-base sm:text-xs font-bold text-center bg-transparent border-0 focus:outline-none tabular-nums text-up-text min-h-[38px] sm:min-h-[28px]"
                        placeholder="0"
                        aria-label="Jumlah poin ditukar"
                    />
                    <span class="text-[11px] text-up-text-muted pr-1">pts</span>
                    @if($poinDitukar < ($customer->poin_loyalty ?? 0))
                        <button
                            type="button"
                            wire:click="tukarSemuaPoin"
                            class="min-h-[38px] sm:min-h-[28px] px-2.5 text-xs sm:text-[11px] font-semibold rounded-lg bg-up-primary/12 hover:bg-up-primary/20 text-up-primary cursor-pointer transition-colors"
                        >
                            Semua
                        </button>
                    @else
                        <button
                            type="button"
                            wire:click="batalTukarPoin"
                            class="min-h-[38px] sm:min-h-[28px] px-2.5 text-xs sm:text-[11px] font-semibold rounded-lg bg-up-bg-muted hover:bg-up-border text-up-text-secondary cursor-pointer transition-colors"
                        >
                            Reset
                        </button>
                    @endif
                </div>
                @if($diskonPoin > 0)
                    <span class="text-xs font-bold text-emerald-600 dark:text-emerald-400 tabular-nums">
                        -Rp {{ number_format($diskonPoin, 0, ',', '.') }}
                    </span>
                @endif
            </div>
        @endif
    </div>
@endif
