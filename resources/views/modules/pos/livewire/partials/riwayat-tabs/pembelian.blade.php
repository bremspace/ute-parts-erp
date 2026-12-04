<x-ui.dual-scroll>
    {{-- Desktop Table --}}
    <div x-show="view === 'list' && isDesktop" x-cloak class="hidden md:block">
        <table class="w-full text-left text-xs min-w-[800px]">
            <thead>
                <tr class="border-b border-up-border text-up-text-muted uppercase text-[11px] tracking-wider bg-up-bg-muted/60 whitespace-nowrap">
                    <th class="py-3 px-4 font-semibold">No PO</th>
                    <th class="py-3 px-4 font-semibold">Waktu</th>
                    <th class="py-3 px-4 font-semibold">Supplier</th>
                    <th class="py-3 px-4 font-semibold">Gudang Tujuan</th>
                    <th class="py-3 px-4 font-semibold text-right">Total</th>
                    <th class="py-3 px-4 font-semibold text-center">Status</th>
                    <th class="py-3 px-4 font-semibold text-right">Aksi</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-up-border-subtle">
                @forelse($dataList as $row)
                    <tr class="hover:bg-up-bg-muted/40 transition-colors whitespace-nowrap">
                        <td class="py-3 px-4 font-mono font-bold text-up-text">{{ $row->no_po }}</td>
                        <td class="py-3 px-4 text-up-text-secondary tabular-nums">{{ $row->created_at?->format('d/m/Y H:i') }}</td>
                        <td class="py-3 px-4 text-up-text font-medium">{{ $row->supplier->nama ?? 'Supplier' }}</td>
                        <td class="py-3 px-4 text-up-text-secondary">{{ $row->gudangTujuan->nama ?? 'Gudang' }}</td>
                        <td class="py-3 px-4 text-right font-bold tabular-nums text-up-text">Rp {{ number_format($row->total, 0, ',', '.') }}</td>
                        <td class="py-3 px-4 text-center">
                            @if($row->status === 'diterima')
                                <span class="px-2 py-0.5 rounded-full text-[11px] font-bold bg-emerald-500/12 text-emerald-700 dark:text-emerald-400 border border-emerald-500/25">Diterima</span>
                            @elseif(in_array($row->status, ['draft', 'diajukan', 'disetujui']))
                                <span class="px-2 py-0.5 rounded-full text-[11px] font-bold bg-amber-500/12 text-amber-700 dark:text-amber-300 border border-amber-500/25">{{ ucfirst($row->status) }}</span>
                            @elseif($row->status === 'dibatalkan')
                                <span class="px-2 py-0.5 rounded-full text-[11px] font-bold bg-rose-500/12 text-rose-700 dark:text-rose-400 border border-rose-500/25">Dibatalkan</span>
                            @else
                                <span class="px-2 py-0.5 rounded-full text-[11px] font-bold bg-up-bg-muted text-up-text-secondary">{{ ucfirst($row->status) }}</span>
                            @endif
                        </td>
                        <td class="py-3 px-4 text-right">
                            <div class="flex items-center justify-end gap-1.5">
                                <button type="button" wire:click="lihatDetailPembelian({{ $row->id }})" class="min-h-[34px] px-2.5 py-1 rounded-lg bg-sky-500/12 hover:bg-sky-500/20 text-sky-700 dark:text-sky-300 text-[11px] font-semibold transition-colors cursor-pointer" title="Lihat Detail PO">Detail</button>
                                @if($row->status === 'diterima')
                                    <button type="button" wire:click="bukaModalReturPembelian({{ $row->id }})" class="min-h-[34px] px-2.5 py-1 rounded-lg bg-amber-500/12 hover:bg-amber-500/20 text-amber-700 dark:text-amber-300 text-[11px] font-semibold transition-colors cursor-pointer" title="Buat Retur Pembelian ke Supplier">↩ Retur</button>
                                @endif
                            </div>
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="7" class="py-10 text-center">
                            <x-ui.empty-state
                                title="Tidak Ada Data Pembelian PO"
                                description="Tidak ada data pembelian PO ditemukan untuk filter ini."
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
                    ? 'rounded-2xl border border-up-border bg-up-bg-input/60 hover:border-sky-500/40 p-4 space-y-3 transition-colors duration-150 flex flex-col justify-between'
                    : 'p-3.5 sm:p-4 hover:bg-up-bg-muted/30 transition-colors space-y-2.5'"
            >
                <div class="space-y-3">
                    <div class="flex items-start justify-between gap-2.5">
                        <div class="min-w-0 flex-1">
                            <div class="flex items-center gap-1.5 flex-wrap">
                                <span class="font-mono font-bold text-xs text-up-text truncate">{{ $row->no_po }}</span>
                                <span class="inline-flex items-center px-2 py-0.5 rounded-md text-[11px] font-bold bg-sky-500/12 text-sky-700 dark:text-sky-300 border border-sky-500/25">PO</span>
                            </div>
                            <div class="text-[11px] text-up-text-muted tabular-nums inline-flex items-center gap-1 mt-0.5">
                                <svg class="w-3.5 h-3.5 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.75" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z"/></svg>
                                <span>{{ $row->created_at?->format('d/m/Y H:i') }}</span>
                            </div>
                        </div>
                        <div class="shrink-0">
                            @if($row->status === 'diterima')
                                <span class="px-2 py-0.5 rounded-full text-[11px] font-bold bg-emerald-500/12 text-emerald-700 dark:text-emerald-400 border border-emerald-500/25">Diterima</span>
                            @elseif(in_array($row->status, ['draft', 'diajukan', 'disetujui']))
                                <span class="px-2 py-0.5 rounded-full text-[11px] font-bold bg-amber-500/12 text-amber-700 dark:text-amber-300 border border-amber-500/25">{{ ucfirst($row->status) }}</span>
                            @elseif($row->status === 'dibatalkan')
                                <span class="px-2 py-0.5 rounded-full text-[11px] font-bold bg-rose-500/12 text-rose-700 dark:text-rose-400 border border-rose-500/25">Dibatalkan</span>
                            @else
                                <span class="px-2 py-0.5 rounded-full text-[11px] font-bold bg-up-bg-muted text-up-text-secondary">{{ ucfirst($row->status) }}</span>
                            @endif
                        </div>
                    </div>

                    <div :class="view === 'grid' ? 'p-3 rounded-xl bg-up-bg-muted/60 border border-up-border-subtle space-y-1.5 text-xs' : 'text-xs space-y-1'">
                        <div class="flex justify-between items-center text-[11px]">
                            <span class="text-up-text-muted">Supplier:</span>
                            <span class="text-up-text font-medium truncate max-w-[170px]">{{ $row->supplier->nama ?? 'Supplier' }}</span>
                        </div>
                        <div class="flex justify-between items-center text-[11px]">
                            <span class="text-up-text-muted">Gudang:</span>
                            <span class="text-up-text-secondary font-medium truncate max-w-[150px]">{{ $row->gudangTujuan->nama ?? 'Gudang' }}</span>
                        </div>
                        <div class="flex justify-between items-center text-xs pt-1 border-t border-up-border-subtle font-bold">
                            <span class="text-up-text-muted">Total PO:</span>
                            <span class="text-up-text tabular-nums">Rp {{ number_format($row->total, 0, ',', '.') }}</span>
                        </div>
                    </div>
                </div>

                <div class="flex items-center gap-1.5 pt-2 border-t border-up-border-subtle flex-wrap">
                    <button type="button" wire:click="lihatDetailPembelian({{ $row->id }})" class="flex-1 min-w-[70px] py-2 rounded-xl bg-sky-500/12 hover:bg-sky-500/20 border border-sky-500/25 text-sky-700 dark:text-sky-300 font-bold text-xs cursor-pointer min-h-[44px] flex items-center justify-center transition-colors active:scale-95">Detail PO</button>
                    @if($row->status === 'diterima')
                        <button type="button" wire:click="bukaModalReturPembelian({{ $row->id }})" class="px-3.5 py-2 rounded-xl bg-amber-500/12 hover:bg-amber-500/20 border border-amber-500/25 text-amber-700 dark:text-amber-300 font-bold text-xs cursor-pointer min-h-[44px] flex items-center justify-center transition-colors active:scale-95" title="Buat Retur Pembelian">↩ Retur</button>
                    @endif
                </div>
            </div>
        @empty
            <div class="col-span-full py-10 text-center">
                <x-ui.empty-state
                    title="Tidak Ada Data Pembelian PO"
                    description="Tidak ada data pembelian PO ditemukan untuk filter ini."
                />
            </div>
        @endforelse
    </div>
</x-ui.dual-scroll>
