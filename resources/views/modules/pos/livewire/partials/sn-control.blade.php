{{-- [F2-3] Scan/autocomplete nomor seri utk item keranjang sn=true — wajib = qty --}}
@if($item['sn'] ?? false)
    <div class="ui-v2 mt-2.5 pt-2.5 border-t border-up-border-subtle" wire:key="sn-{{ $itemKey }}">
        <div class="flex items-center justify-between mb-1.5 gap-2">
            <span class="text-[11px] font-semibold text-up-accent tracking-wide uppercase flex items-center gap-1.5">
                <svg class="w-3.5 h-3.5 shrink-0" fill="none" stroke="currentColor" stroke-width="1.75" viewBox="0 0 24 24" aria-hidden="true">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M12 4v1m6 11h2m-6 0h-2v4m0-11v3m0 0h.01M12 12h4.01M16 20h4M4 12h4m12 0h.01M5 8h2a1 1 0 001-1V5a1 1 0 00-1-1H5a1 1 0 00-1 1v2a1 1 0 001 1zm12 0h2a1 1 0 001-1V5a1 1 0 00-1-1h-2a1 1 0 00-1 1v2a1 1 0 001 1zM5 20h2a1 1 0 001-1v-2a1 1 0 00-1-1H5a1 1 0 00-1 1v2a1 1 0 001 1z" />
                </svg>
                <span>Nomor Seri (wajib {{ $item['qty'] }})</span>
            </span>
            <span class="text-[11px] font-semibold tabular-nums px-2 py-0.5 rounded-full leading-snug {{ count($item['sn_list'] ?? []) >= (int) $item['qty'] ? 'bg-up-mint/15 text-emerald-700 dark:text-emerald-400 border border-up-mint/30' : 'bg-up-amber/15 text-amber-700 dark:text-amber-400 border border-up-amber/30' }}">
                {{ count($item['sn_list'] ?? []) }}/{{ $item['qty'] }} SN
            </span>
        </div>

        {{-- daftar SN terpilih --}}
        @if(!empty($item['sn_list']))
            <div class="flex flex-wrap gap-1.5 mb-2">
                @foreach(($item['sn_list'] ?? []) as $snIdx => $sn)
                    <div class="inline-flex items-center gap-1 pl-2.5 pr-1 py-1 rounded-lg bg-up-bg-muted border border-up-border text-up-text text-xs font-mono">
                        <span class="truncate max-w-[140px]">{{ $sn }}</span>
                        <button
                            type="button"
                            wire:click="hapusSn('{{ $itemKey }}', {{ $snIdx }})"
                            class="w-7 h-7 sm:w-5 sm:h-5 rounded-md text-up-text-muted hover:text-up-red hover:bg-up-red/10 transition-colors cursor-pointer flex items-center justify-center active:scale-95"
                            title="Hapus SN"
                            aria-label="Hapus SN {{ $sn }}"
                        >
                            <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12" />
                            </svg>
                        </button>
                    </div>
                @endforeach
            </div>
        @endif

        @if(count($item['sn_list'] ?? []) < (int) $item['qty'])
            <div class="relative flex items-center gap-1.5">
                <input
                    type="text"
                    wire:model.live="snSearch"
                    wire:focus="setSnItemKey('{{ $itemKey }}')"
                    wire:keyup.enter="pilihSn('{{ $itemKey }}')"
                    placeholder="Scan / ketik SN lalu Enter..."
                    class="ui-input-native flex-1 px-3 py-2 sm:py-1.5 rounded-xl bg-up-bg-input border border-up-border text-base sm:text-xs font-mono text-up-text placeholder:text-up-text-muted min-h-[44px] sm:min-h-[36px] focus:outline-none focus:border-up-primary focus:ring-2 focus:ring-up-primary/20"
                    aria-label="Input nomor seri"
                />
                <button
                    type="button"
                    wire:click="pilihSn('{{ $itemKey }}')"
                    class="min-w-[44px] min-h-[44px] sm:min-w-[36px] sm:min-h-[36px] px-3 rounded-xl bg-up-accent/15 hover:bg-up-accent/25 text-up-accent border border-up-accent/30 font-bold text-sm cursor-pointer transition-transform active:scale-95 flex items-center justify-center shrink-0"
                    title="Tambah SN"
                    aria-label="Tambah SN"
                >
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M12 4v16m8-8H4" />
                    </svg>
                </button>

                {{-- autocomplete: SN tersedia di cabang aktif --}}
                @if($snItemKey === $itemKey && trim($snSearch) !== '' && ($snCari ?? collect())->isNotEmpty())
                    <div class="absolute z-30 top-full left-0 right-0 mt-1 bg-up-bg-surface border border-up-border rounded-xl overflow-hidden shadow-xl divide-y divide-up-border-subtle max-h-48 overflow-y-auto overscroll-contain">
                        @foreach($snCari as $s)
                            <button
                                type="button"
                                wire:click="pilihSnLangsung('{{ $itemKey }}', '{{ $s->nomor_seri }}')"
                                class="w-full text-left px-3.5 py-2.5 min-h-[44px] sm:min-h-[36px] text-xs font-mono text-up-text hover:bg-up-bg-muted transition-colors cursor-pointer flex items-center justify-between gap-2"
                            >
                                <span class="font-bold text-up-primary dark:text-emerald-400">{{ $s->nomor_seri }}</span>
                                <span class="text-up-text-muted font-sans text-xs truncate max-w-[150px]">{{ $s->produk?->nama }}</span>
                            </button>
                        @endforeach
                    </div>
                @endif
            </div>
        @endif
    </div>
@endif
