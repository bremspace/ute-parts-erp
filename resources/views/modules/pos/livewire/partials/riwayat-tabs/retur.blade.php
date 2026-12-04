<x-ui.dual-scroll>
    {{-- Desktop Table --}}
    <div x-show="view === 'list' && isDesktop" x-cloak class="hidden md:block">
        <table class="w-full text-left text-xs min-w-[850px]">
            <thead>
                <tr class="border-b border-up-border text-up-text-muted uppercase text-[11px] tracking-wider bg-up-bg-muted/60 whitespace-nowrap">
                    <th class="py-3 px-4 font-semibold">No Return</th>
                    <th class="py-3 px-4 font-semibold">Jenis Retur</th>
                    <th class="py-3 px-4 font-semibold">Tanggal</th>
                    <th class="py-3 px-4 font-semibold">Pihak</th>
                    <th class="py-3 px-4 font-semibold">Ref Transaksi</th>
                    <th class="py-3 px-4 font-semibold text-right">Nominal</th>
                    <th class="py-3 px-4 font-semibold text-center">Status</th>
                    <th class="py-3 px-4 font-semibold text-right">Aksi</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-up-border-subtle">
                @forelse($dataList as $row)
                    <tr class="hover:bg-up-bg-muted/40 transition-colors whitespace-nowrap">
                        <td class="py-3 px-4 font-mono font-bold text-up-text">{{ $row->no_return }}</td>
                        <td class="py-3 px-4">
                            @if($row->jenis_retur === 'penjualan')
                                <span class="inline-flex items-center gap-1.5 px-2.5 py-0.5 rounded-full text-[11px] font-bold bg-amber-500/12 text-amber-700 dark:text-amber-300 border border-amber-500/25">
                                    ↩ Retur Konsumen
                                </span>
                            @else
                                <span class="inline-flex items-center gap-1.5 px-2.5 py-0.5 rounded-full text-[11px] font-bold bg-sky-500/12 text-sky-700 dark:text-sky-300 border border-sky-500/25">
                                    ↩ Retur Supplier
                                </span>
                            @endif
                        </td>
                        <td class="py-3 px-4 text-up-text-secondary tabular-nums">
                            {{ $row->tanggal ? \Illuminate\Support\Carbon::parse($row->tanggal)->format('d/m/Y') : '-' }}
                        </td>
                        <td class="py-3 px-4 text-up-text font-medium">{{ $row->pihak }}</td>
                        <td class="py-3 px-4 font-mono text-up-text-secondary">{{ $row->no_referensi }}</td>
                        <td class="py-3 px-4 text-right font-bold tabular-nums text-amber-700 dark:text-amber-300">
                            Rp {{ number_format($row->nominal, 0, ',', '.') }}
                        </td>
                        <td class="py-3 px-4 text-center">
                            <span class="px-2 py-0.5 rounded-full text-[11px] font-semibold {{ in_array(strtolower($row->status), ['selesai', 'disetujui']) ? 'bg-emerald-500/12 text-emerald-700 dark:text-emerald-400 border border-emerald-500/25' : 'bg-up-bg-muted text-up-text-secondary border border-up-border-subtle' }}">
                                {{ ucfirst($row->status) }}
                            </span>
                        </td>
                        <td class="py-3 px-4 text-right">
                            <div class="flex items-center justify-end gap-1.5">
                                @if($row->jenis_retur === 'penjualan')
                                    <button type="button" wire:click="lihatDetailRetur({{ $row->target_id }})" class="min-h-[34px] px-2.5 py-1 rounded-lg bg-amber-500/12 hover:bg-amber-500/20 text-amber-700 dark:text-amber-300 text-[11px] font-semibold transition-colors cursor-pointer" title="Lihat Detail Retur">Detail</button>
                                    <button type="button" wire:click="cetakUlangStruk('retur', {{ $row->target_id }})" class="min-h-[34px] min-w-[34px] p-1.5 rounded-lg bg-up-bg-muted hover:bg-up-bg-hover text-up-text-secondary hover:text-up-text transition-colors cursor-pointer inline-flex items-center justify-center" title="Cetak Struk Retur" aria-label="Cetak Struk Retur">
                                        <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.75" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M17 17h2a2 2 0 002-2v-4a2 2 0 00-2-2H5a2 2 0 00-2 2v4a2 2 0 002 2h2m2 4h6a2 2 0 002-2v-4a2 2 0 00-2-2H9a2 2 0 00-2 2v4a2 2 0 002 2zm8-12V5a2 2 0 00-2-2H9a2 2 0 00-2 2v4h10z"/></svg>
                                    </button>
                                @else
                                    <button type="button" wire:click="lihatDetailReturPembelian({{ $row->target_id }})" class="min-h-[34px] px-2.5 py-1 rounded-lg bg-sky-500/12 hover:bg-sky-500/20 text-sky-700 dark:text-sky-300 text-[11px] font-semibold transition-colors cursor-pointer" title="Lihat Detail Retur Pembelian">Detail</button>
                                    <button type="button" wire:click="cetakUlangStruk('retur_pembelian', {{ $row->target_id }})" class="min-h-[34px] min-w-[34px] p-1.5 rounded-lg bg-up-bg-muted hover:bg-up-bg-hover text-up-text-secondary hover:text-up-text transition-colors cursor-pointer inline-flex items-center justify-center" title="Cetak Struk Retur Pembelian" aria-label="Cetak Struk Retur Pembelian">
                                        <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.75" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M17 17h2a2 2 0 002-2v-4a2 2 0 00-2-2H5a2 2 0 00-2 2v4a2 2 0 002 2h2m2 4h6a2 2 0 002-2v-4a2 2 0 00-2-2H9a2 2 0 00-2 2v4a2 2 0 002 2zm8-12V5a2 2 0 00-2-2H9a2 2 0 00-2 2v4h10z"/></svg>
                                    </button>
                                @endif
                            </div>
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="8" class="py-10 text-center">
                            <x-ui.empty-state
                                title="Tidak Ada Riwayat Retur"
                                description="Tidak ada riwayat retur ditemukan untuk filter ini."
                            />
                        </td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>

    {{-- Cards / Mobile List Mode --}}
    <div x-show="view === 'grid' || !isDesktop" x-cloak :class="view === 'grid' ? 'grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 xl:grid-cols-4 gap-3.5 p-3.5' : 'block divide-y divide-up-border-subtle'">
        @forelse($dataList as $row)
            <div
                :class="view === 'grid'
                    ? 'rounded-2xl border border-up-border bg-up-bg-input/60 hover:border-amber-500/40 p-4 space-y-3 transition-colors duration-150 flex flex-col justify-between'
                    : 'p-3.5 sm:p-4 hover:bg-up-bg-muted/30 transition-colors space-y-2.5'"
            >
                <div class="space-y-3">
                    <div class="flex items-start justify-between gap-2.5">
                        <div class="min-w-0 flex-1">
                            <span class="font-mono font-bold text-xs text-up-text block truncate">{{ $row->no_return }}</span>
                            <div class="text-[11px] text-up-text-muted tabular-nums inline-flex items-center gap-1 mt-0.5">
                                <svg class="w-3.5 h-3.5 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.75" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z"/></svg>
                                <span>{{ $row->tanggal ? \Illuminate\Support\Carbon::parse($row->tanggal)->format('d/m/Y') : '-' }}</span>
                            </div>
                        </div>
                        <span class="px-2 py-0.5 rounded-full text-[11px] font-semibold shrink-0 {{ in_array(strtolower($row->status), ['selesai', 'disetujui']) ? 'bg-emerald-500/12 text-emerald-700 dark:text-emerald-400 border border-emerald-500/25' : 'bg-up-bg-muted text-up-text-secondary border border-up-border-subtle' }}">
                            {{ ucfirst($row->status) }}
                        </span>
                    </div>

                    <div :class="view === 'grid' ? 'p-3 rounded-xl bg-up-bg-muted/60 border border-up-border-subtle space-y-2' : 'flex items-center justify-between gap-2'">
                        <div class="flex items-center justify-between gap-2 w-full">
                            <div>
                                @if($row->jenis_retur === 'penjualan')
                                    <span class="inline-flex items-center px-2 py-0.5 rounded-md text-[11px] font-bold bg-amber-500/12 text-amber-700 dark:text-amber-300 border border-amber-500/25">↩ Retur Konsumen</span>
                                @else
                                    <span class="inline-flex items-center px-2 py-0.5 rounded-md text-[11px] font-bold bg-sky-500/12 text-sky-700 dark:text-sky-300 border border-sky-500/25">↩ Retur Supplier</span>
                                @endif
                            </div>
                            <div class="text-right">
                                <span class="text-[11px] uppercase tracking-wider text-up-text-muted block font-semibold" x-show="view === 'grid'">Nominal Retur</span>
                                <span class="text-amber-700 dark:text-amber-300 font-bold tabular-nums" :class="view === 'grid' ? 'text-base' : 'text-sm'">
                                    Rp {{ number_format($row->nominal, 0, ',', '.') }}
                                </span>
                            </div>
                        </div>

                        <div class="text-xs space-y-1 pt-1.5 border-t border-up-border-subtle" x-show="view === 'grid'">
                            <div class="flex justify-between items-center text-[11px]">
                                <span class="text-up-text-muted">Pihak:</span>
                                <span class="text-up-text font-medium truncate max-w-[170px]">{{ $row->pihak }}</span>
                            </div>
                            <div class="flex justify-between items-center text-[11px]">
                                <span class="text-up-text-muted">Ref:</span>
                                <span class="text-up-text-secondary font-mono truncate max-w-[150px]">{{ $row->no_referensi }}</span>
                            </div>
                            <div class="flex justify-between items-center text-[11px]">
                                <span class="text-up-text-muted">Operator:</span>
                                <span class="text-up-text-secondary truncate max-w-[150px]">{{ $row->operator }}</span>
                            </div>
                        </div>
                    </div>
                </div>

                <div class="flex items-center gap-1.5 pt-2 border-t border-up-border-subtle flex-wrap">
                    @if($row->jenis_retur === 'penjualan')
                        <button type="button" wire:click="lihatDetailRetur({{ $row->target_id }})" class="flex-1 min-w-[70px] py-2 rounded-xl bg-amber-500/12 hover:bg-amber-500/20 border border-amber-500/25 text-amber-700 dark:text-amber-300 font-bold text-xs cursor-pointer min-h-[44px] flex items-center justify-center transition-colors active:scale-95">Detail Retur</button>
                        <button type="button" wire:click="cetakUlangStruk('retur', {{ $row->target_id }})" class="px-3 py-2 rounded-xl bg-up-bg-muted hover:bg-up-bg-hover border border-up-border text-up-text-secondary hover:text-up-text cursor-pointer min-h-[44px] min-w-[44px] flex items-center justify-center transition-colors active:scale-95" title="Cetak Struk Retur" aria-label="Cetak Struk Retur">
                            <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.75" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M17 17h2a2 2 0 002-2v-4a2 2 0 00-2-2H5a2 2 0 00-2 2v4a2 2 0 002 2h2m2 4h6a2 2 0 002-2v-4a2 2 0 00-2-2H9a2 2 0 00-2 2v4a2 2 0 002 2zm8-12V5a2 2 0 00-2-2H9a2 2 0 00-2 2v4h10z"/></svg>
                        </button>
                    @else
                        <button type="button" wire:click="lihatDetailReturPembelian({{ $row->target_id }})" class="flex-1 min-w-[70px] py-2 rounded-xl bg-sky-500/12 hover:bg-sky-500/20 border border-sky-500/25 text-sky-700 dark:text-sky-300 font-bold text-xs cursor-pointer min-h-[44px] flex items-center justify-center transition-colors active:scale-95">Detail Retur</button>
                        <button type="button" wire:click="cetakUlangStruk('retur_pembelian', {{ $row->target_id }})" class="px-3 py-2 rounded-xl bg-up-bg-muted hover:bg-up-bg-hover border border-up-border text-up-text-secondary hover:text-up-text cursor-pointer min-h-[44px] min-w-[44px] flex items-center justify-center transition-colors active:scale-95" title="Cetak Struk Retur Pembelian" aria-label="Cetak Struk Retur Pembelian">
                            <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.75" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M17 17h2a2 2 0 002-2v-4a2 2 0 00-2-2H5a2 2 0 00-2 2v4a2 2 0 002 2h2m2 4h6a2 2 0 002-2v-4a2 2 0 00-2-2H9a2 2 0 00-2 2v4a2 2 0 002 2zm8-12V5a2 2 0 00-2-2H9a2 2 0 00-2 2v4h10z"/></svg>
                        </button>
                    @endif
                </div>
            </div>
        @empty
            <div class="col-span-full py-10 text-center">
                <x-ui.empty-state
                    title="Tidak Ada Riwayat Retur"
                    description="Tidak ada riwayat retur ditemukan untuk filter ini."
                />
            </div>
        @endforelse
    </div>
</x-ui.dual-scroll>
