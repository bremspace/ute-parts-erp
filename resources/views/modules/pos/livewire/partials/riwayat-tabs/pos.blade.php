<x-ui.dual-scroll>
    {{-- Desktop Table --}}
    <div x-show="view === 'list' && isDesktop" x-cloak class="hidden md:block">
        <table class="w-full text-left text-xs min-w-[800px]">
            <thead>
                <tr class="border-b border-up-border text-up-text-muted uppercase text-[11px] tracking-wider bg-up-bg-muted/60 whitespace-nowrap">
                    <th class="py-3 px-4 font-semibold">No Transaksi</th>
                    <th class="py-3 px-4 font-semibold">Waktu</th>
                    <th class="py-3 px-4 font-semibold">Kasir</th>
                    <th class="py-3 px-4 font-semibold">Pelanggan</th>
                    <th class="py-3 px-4 font-semibold text-right">Total Akhir</th>
                    <th class="py-3 px-4 font-semibold">Metode</th>
                    <th class="py-3 px-4 font-semibold">Status</th>
                    <th class="py-3 px-4 font-semibold text-right">Aksi</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-up-border-subtle">
                @forelse($dataList as $row)
                    @php $isVoid = $row->status === 'void'; @endphp
                    <tr class="hover:bg-up-bg-muted/40 transition-colors whitespace-nowrap {{ $isVoid ? 'bg-rose-500/[0.04]' : '' }}">
                        <td class="py-3 px-4 font-mono font-bold {{ $isVoid ? 'text-rose-600 dark:text-rose-400 line-through decoration-rose-500/70' : 'text-up-text' }}">{{ $row->no_transaksi }}</td>
                        <td class="py-3 px-4 text-up-text-secondary tabular-nums">{{ $row->created_at?->format('d/m/Y H:i') }}</td>
                        <td class="py-3 px-4 text-up-text font-medium">{{ $row->kasir?->name ?? '-' }}</td>
                        <td class="py-3 px-4 text-up-text-secondary">{{ $row->pelanggan?->nama ?? 'Pelanggan Umum' }}</td>
                        <td class="py-3 px-4 text-right font-bold tabular-nums {{ $isVoid ? 'text-rose-600 dark:text-rose-400 line-through decoration-rose-500/70' : 'text-up-text' }}">Rp {{ number_format($row->total_akhir, 0, ',', '.') }}</td>
                        <td class="py-3 px-4">
                            <span class="px-2 py-0.5 rounded-md text-[11px] font-bold uppercase {{ $row->metode_bayar === 'tunai' ? 'bg-emerald-500/12 text-emerald-700 dark:text-emerald-400' : ($row->metode_bayar === 'piutang' ? 'bg-amber-500/12 text-amber-700 dark:text-amber-300 border border-amber-500/25' : 'bg-up-primary/12 text-up-primary') }}">
                                {{ $row->metode_bayar }}
                            </span>
                            @if($row->piutang)
                                <span class="block text-[11px] mt-0.5 font-mono {{ $row->piutang->status === 'lunas' ? 'text-emerald-600 dark:text-emerald-400' : 'text-amber-600 dark:text-amber-400' }}">
                                    ({{ strtoupper($row->piutang->status) }})
                                </span>
                            @endif
                        </td>
                        <td class="py-3 px-4">
                            <span class="px-2 py-0.5 rounded-full text-[11px] font-semibold {{ $row->status === 'selesai' ? 'bg-emerald-500/12 text-emerald-700 dark:text-emerald-400' : 'bg-rose-500/12 text-rose-700 dark:text-rose-400 border border-rose-500/25' }}">
                                {{ ucfirst($row->status) }}
                            </span>
                            @if($isVoid)
                                <div class="mt-1 max-w-[210px] whitespace-normal rounded-lg border border-rose-500/30 bg-rose-500/[0.08] p-1.5 text-[11px] leading-relaxed text-rose-700 dark:text-rose-300">
                                    <div class="font-bold flex items-center gap-1">
                                        <span class="w-1.5 h-1.5 rounded-full bg-rose-500 shrink-0"></span>
                                        <span>VOID: Reversal Stok & Jurnal</span>
                                    </div>
                                    <p class="mt-0.5 line-clamp-2" title="{{ $row->void_alasan ?: 'Transaksi dibatalkan dan stok serta jurnal dibalikkan.' }}">
                                        {{ $row->void_alasan ?: 'Dibatalkan; stok dan jurnal dibalikkan.' }}
                                    </p>
                                </div>
                            @elseif($row->returnPenjualan && $row->returnPenjualan->isNotEmpty())
                                @php $returTerbaru = $row->returnPenjualan->first(); @endphp
                                <div class="mt-1 inline-flex items-center gap-1 rounded-full border border-amber-500/30 bg-amber-500/12 px-2 py-0.5 text-[11px] font-bold text-amber-700 dark:text-amber-300">
                                    <span>↩ Retur ({{ strtoupper($returTerbaru->status ?? 'ADA') }})</span>
                                </div>
                            @elseif($row->status === 'selesai')
                                <span class="mt-1 inline-flex rounded-full bg-amber-500/10 px-2 py-0.5 text-[11px] font-semibold text-amber-700 dark:text-amber-300">Retur tersedia</span>
                            @endif
                        </td>
                        <td class="py-3 px-4 text-right">
                            <div class="flex items-center justify-end gap-1.5">
                                <button type="button" wire:click="lihatDetailTransaksi({{ $row->id }})" class="min-h-[34px] px-2.5 py-1 rounded-lg bg-up-bg-muted hover:bg-up-bg-hover text-up-text text-[11px] font-semibold border border-up-border-subtle transition-colors cursor-pointer">Detail</button>
                                <button type="button" wire:click="bukaRiwayat('transaksi', {{ $row->id }})" class="min-h-[34px] px-2.5 py-1 rounded-lg bg-up-bg-muted hover:bg-up-bg-hover text-up-text-secondary hover:text-up-text text-[11px] font-semibold transition-colors cursor-pointer" title="Audit / log aktivitas transaksi">Log</button>
                                @if($row->status === 'selesai')
                                    @canany(['pos.view', 'pos.view-own', 'pos.create'])
                                        <a href="/app/pos/retur?no_faktur={{ urlencode($row->no_transaksi) }}" class="min-h-[34px] px-2.5 py-1 rounded-lg bg-rose-500/15 hover:bg-rose-500/25 text-rose-700 dark:text-rose-300 text-[11px] font-bold transition-colors flex items-center gap-1 cursor-pointer" title="Proses Retur / Tukar Barang Konsumen">
                                            <span>↩ Retur</span>
                                        </a>
                                    @endcanany
                                    @can('pos.void')
                                        <button type="button" wire:click="bukaVoidModal({{ $row->id }})" class="min-h-[34px] px-2.5 py-1 rounded-lg bg-purple-500/12 hover:bg-purple-500/20 text-purple-700 dark:text-purple-300 text-[11px] font-bold transition-colors flex items-center gap-1 cursor-pointer" title="Batalkan & Void Transaksi">
                                            <span>Void</span>
                                        </button>
                                    @endcan
                                @endif
                                <button type="button" wire:click="cetakUlangStruk('pos', {{ $row->id }})" class="min-h-[34px] min-w-[34px] p-1.5 rounded-lg bg-up-bg-muted hover:bg-up-bg-hover text-up-text-secondary hover:text-up-text transition-colors cursor-pointer inline-flex items-center justify-center" title="Cetak Ulang Struk" aria-label="Cetak Ulang Struk">
                                    <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.75" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M17 17h2a2 2 0 002-2v-4a2 2 0 00-2-2H5a2 2 0 00-2 2v4a2 2 0 002 2h2m2 4h6a2 2 0 002-2v-4a2 2 0 00-2-2H9a2 2 0 00-2 2v4a2 2 0 002 2zm8-12V5a2 2 0 00-2-2H9a2 2 0 00-2 2v4h10z"/></svg>
                                </button>
                            </div>
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="8" class="py-10 text-center">
                            <x-ui.empty-state
                                title="Tidak Ada Penjualan POS"
                                description="Tidak ada transaksi kasir POS ditemukan untuk filter ini."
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
            @php $isVoid = $row->status === 'void'; @endphp
            <div
                :class="view === 'grid'
                    ? 'rounded-2xl border border-up-border bg-up-bg-input/60 hover:border-up-primary/40 p-4 space-y-3 transition-colors duration-150 flex flex-col justify-between'
                    : 'p-3.5 sm:p-4 hover:bg-up-bg-muted/30 transition-colors space-y-2.5'"
            >
                <div class="space-y-3">
                    <div class="flex items-start justify-between gap-2.5">
                        <div class="min-w-0 flex-1">
                            <div class="flex items-center gap-1.5 flex-wrap">
                                <span class="font-mono font-bold text-xs {{ $isVoid ? 'text-rose-600 dark:text-rose-400 line-through decoration-rose-500/70' : 'text-up-text' }} truncate">
                                    {{ $row->no_transaksi }}
                                </span>
                                @if($isVoid)
                                    <span class="px-1.5 py-0.5 rounded text-[11px] font-bold uppercase bg-rose-500/15 text-rose-700 dark:text-rose-400 border border-rose-500/30">
                                        VOID
                                    </span>
                                @endif
                            </div>
                            <span class="text-[11px] text-up-text-muted tabular-nums inline-flex items-center gap-1 mt-0.5">
                                <svg class="w-3.5 h-3.5 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.75" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z"/></svg>
                                {{ $row->created_at?->format('d/m/Y H:i') }}
                            </span>
                        </div>
                        <div class="flex flex-col items-end gap-1 shrink-0">
                            <span class="px-2 py-0.5 rounded-full text-[11px] font-semibold {{ $row->status === 'selesai' ? 'bg-emerald-500/12 text-emerald-700 dark:text-emerald-400 border border-emerald-500/25' : 'bg-rose-500/12 text-rose-700 dark:text-rose-400 border border-rose-500/25' }}">
                                {{ ucfirst($row->status) }}
                            </span>
                            <span class="px-2 py-0.5 rounded text-[11px] font-bold uppercase {{ $row->metode_bayar === 'tunai' ? 'bg-emerald-500/12 text-emerald-700 dark:text-emerald-400' : ($row->metode_bayar === 'piutang' ? 'bg-amber-500/12 text-amber-700 dark:text-amber-300 border border-amber-500/25' : 'bg-up-primary/12 text-up-primary') }}">
                                {{ $row->metode_bayar }}
                            </span>
                            @if($row->piutang)
                                <span class="block text-[11px] font-mono {{ $row->piutang->status === 'lunas' ? 'text-emerald-600 dark:text-emerald-400' : 'text-amber-600 dark:text-amber-400' }}">
                                    ({{ strtoupper($row->piutang->status) }})
                                </span>
                            @endif
                        </div>
                    </div>

                    <div :class="view === 'grid' ? 'p-3 rounded-xl bg-up-bg-muted/60 border border-up-border-subtle space-y-2' : 'flex items-center justify-between gap-2'">
                        <div class="flex items-center justify-between gap-2 w-full">
                            <div class="min-w-0">
                                <span class="text-up-text font-semibold text-xs block truncate max-w-[170px]">{{ $row->pelanggan?->nama ?? 'Pelanggan Umum' }}</span>
                                <span class="text-[11px] text-up-text-muted block">Kasir: {{ $row->kasir?->name ?? '-' }}</span>
                            </div>
                            <div class="text-right">
                                <span class="text-[11px] uppercase tracking-wider text-up-text-muted block font-semibold" x-show="view === 'grid'">Total Transaksi</span>
                                <span class="font-bold tabular-nums block {{ $isVoid ? 'text-rose-600 dark:text-rose-400 line-through decoration-rose-500/70' : 'text-up-text' }}" :class="view === 'grid' ? 'text-base' : 'text-sm'">
                                    Rp {{ number_format($row->total_akhir, 0, ',', '.') }}
                                </span>
                            </div>
                        </div>
                    </div>

                    @if($isVoid)
                        <div class="rounded-xl border border-rose-500/30 bg-rose-500/[0.08] p-2.5 text-[11px] leading-relaxed text-rose-700 dark:text-rose-300">
                            <div class="font-bold flex items-center gap-1.5">
                                <span class="w-1.5 h-1.5 rounded-full bg-rose-500 shrink-0"></span>
                                <span>VOID (Reversal Selesai)</span>
                            </div>
                            <p class="mt-0.5 text-[11px]">{{ $row->void_alasan ?: 'Transaksi dibatalkan; stok dan jurnal sudah dibalikkan.' }}</p>
                        </div>
                    @elseif($row->returnPenjualan && $row->returnPenjualan->isNotEmpty())
                        @php $returTerbaru = $row->returnPenjualan->first(); @endphp
                        <div class="flex items-center justify-between rounded-xl border border-amber-500/30 bg-amber-500/12 px-3 py-2 text-xs">
                            <span class="inline-flex items-center gap-1.5 font-bold text-amber-700 dark:text-amber-300 truncate">
                                <span>↩ Retur:</span>
                                <span class="font-mono text-up-text">{{ $returTerbaru->no_return }}</span>
                            </span>
                            <span class="rounded bg-amber-500/20 px-1.5 py-0.5 text-[11px] font-bold uppercase text-amber-700 dark:text-amber-300 shrink-0">{{ $returTerbaru->status }}</span>
                        </div>
                    @elseif($row->status === 'selesai')
                        <div x-show="view === 'grid'" class="flex items-center gap-1 text-[11px] text-amber-700 dark:text-amber-300 font-semibold">
                            <span>↩ Tersedia untuk retur / tukar barang</span>
                        </div>
                    @endif
                </div>

                {{-- Action Bar --}}
                <div class="flex items-center gap-1.5 pt-2 border-t border-up-border-subtle flex-wrap">
                    <button type="button" wire:click="lihatDetailTransaksi({{ $row->id }})" class="flex-1 min-w-[70px] py-2 rounded-xl bg-up-bg-muted hover:bg-up-bg-hover border border-up-border text-up-text font-bold text-xs cursor-pointer min-h-[44px] flex items-center justify-center transition-colors active:scale-95">Detail</button>
                    <button type="button" wire:click="bukaRiwayat('transaksi', {{ $row->id }})" class="px-3 py-2 rounded-xl bg-up-bg-muted hover:bg-up-bg-hover border border-up-border text-up-text-secondary hover:text-up-text text-xs font-bold transition-colors cursor-pointer min-h-[44px] flex items-center justify-center active:scale-95" title="Audit / Log Aktivitas Transaksi">Log</button>
                    @if($row->status === 'selesai')
                        @canany(['pos.view', 'pos.view-own', 'pos.create'])
                            <a href="/app/pos/retur?no_faktur={{ urlencode($row->no_transaksi) }}" class="px-3 py-2 rounded-xl bg-rose-500/15 hover:bg-rose-500/25 border border-rose-500/30 text-rose-700 dark:text-rose-300 text-xs font-bold transition-colors flex items-center justify-center gap-1 cursor-pointer min-h-[44px] active:scale-95" title="Proses Retur">
                                <span>↩ Retur</span>
                            </a>
                        @endcanany
                        @can('pos.void')
                            <button type="button" wire:click="bukaVoidModal({{ $row->id }})" class="px-3 py-2 rounded-xl bg-purple-500/12 hover:bg-purple-500/20 border border-purple-500/25 text-purple-700 dark:text-purple-300 text-xs font-bold transition-colors flex items-center justify-center gap-1 cursor-pointer min-h-[44px] active:scale-95" title="Void Transaksi">
                                <span>Void</span>
                            </button>
                        @endcan
                    @endif
                    <button type="button" wire:click="cetakUlangStruk('pos', {{ $row->id }})" class="px-3 py-2 rounded-xl bg-up-bg-muted hover:bg-up-bg-hover border border-up-border text-up-text-secondary hover:text-up-text cursor-pointer min-h-[44px] min-w-[44px] flex items-center justify-center transition-colors active:scale-95" title="Cetak Ulang Struk" aria-label="Cetak Ulang Struk">
                        <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.75" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M17 17h2a2 2 0 002-2v-4a2 2 0 00-2-2H5a2 2 0 00-2 2v4a2 2 0 002 2h2m2 4h6a2 2 0 002-2v-4a2 2 0 00-2-2H9a2 2 0 00-2 2v4a2 2 0 002 2zm8-12V5a2 2 0 00-2-2H9a2 2 0 00-2 2v4h10z"/></svg>
                    </button>
                </div>
            </div>
        @empty
            <div class="col-span-full py-10 text-center">
                <x-ui.empty-state
                    title="Tidak Ada Penjualan POS"
                    description="Tidak ada transaksi kasir POS ditemukan untuk filter ini."
                />
            </div>
        @endforelse
    </div>
</x-ui.dual-scroll>
