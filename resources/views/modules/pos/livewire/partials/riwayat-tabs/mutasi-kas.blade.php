<x-ui.dual-scroll>
    {{-- Desktop Table --}}
    <div x-show="view === 'list' && isDesktop" x-cloak class="hidden md:block">
        <table class="w-full text-left text-xs min-w-[740px]">
            <thead>
                <tr class="border-b border-up-border text-up-text-muted uppercase text-[11px] tracking-wider bg-up-bg-muted/60 whitespace-nowrap">
                    <th class="py-3 px-4 font-semibold">No Jurnal</th>
                    <th class="py-3 px-4 font-semibold">Waktu</th>
                    <th class="py-3 px-4 font-semibold">Kasir Operator</th>
                    <th class="py-3 px-4 font-semibold">Jenis Mutasi</th>
                    <th class="py-3 px-4 font-semibold">Akun Lawan</th>
                    <th class="py-3 px-4 font-semibold">Keterangan</th>
                    <th class="py-3 px-4 font-semibold text-right">Nominal</th>
                    <th class="py-3 px-4 font-semibold text-right">Aksi</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-up-border-subtle">
                @forelse($dataList as $row)
                    <tr class="hover:bg-up-bg-muted/40 transition-colors whitespace-nowrap">
                        <td class="py-3 px-4 font-mono font-bold text-up-text">{{ $row->no_jurnal ?? ('MUT-#'.$row->id) }}</td>
                        <td class="py-3 px-4 text-up-text-secondary tabular-nums">{{ \Illuminate\Support\Carbon::parse($row->created_at)->format('d/m/Y H:i') }}</td>
                        <td class="py-3 px-4 text-up-text font-medium">{{ $row->user_name }}</td>
                        <td class="py-3 px-4">
                            <span class="px-2 py-0.5 rounded text-[11px] font-bold uppercase {{ $row->jenis === 'masuk' ? 'bg-emerald-500/12 text-emerald-700 dark:text-emerald-400' : 'bg-rose-500/12 text-rose-700 dark:text-rose-400' }}">
                                {{ $row->jenis === 'masuk' ? 'Kas Masuk' : 'Kas Keluar' }}
                            </span>
                        </td>
                        <td class="py-3 px-4 font-mono text-up-text-secondary">
                            {{ $row->akun_lawan_kode }}
                            @if($row->akun_nama)
                                <span class="text-up-text-muted font-sans block text-[11px]">{{ $row->akun_nama }}</span>
                            @endif
                        </td>
                        <td class="py-3 px-4 text-up-text-secondary truncate max-w-[250px]" title="{{ $row->keterangan }}">{{ $row->keterangan }}</td>
                        <td class="py-3 px-4 text-right font-bold tabular-nums {{ $row->jenis === 'masuk' ? 'text-emerald-600 dark:text-emerald-400' : 'text-rose-600 dark:text-rose-400' }}">
                            {{ $row->jenis === 'masuk' ? '+' : '-' }} Rp {{ number_format($row->nominal, 0, ',', '.') }}
                        </td>
                        <td class="py-3 px-4 text-right">
                            <button type="button" wire:click="lihatDetailMutasi({{ $row->id }})" class="min-h-[34px] px-2.5 py-1 rounded-lg bg-up-bg-muted hover:bg-up-bg-hover text-up-text text-[11px] font-semibold border border-up-border-subtle transition-colors cursor-pointer">Detail</button>
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="8" class="py-10 text-center">
                            <x-ui.empty-state
                                title="Belum Ada Mutasi Kas"
                                description="Belum ada mutasi kas laci tercatat untuk filter ini."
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
                    ? 'rounded-2xl border border-up-border bg-up-bg-input/60 hover:border-up-primary/40 p-4 space-y-3 transition-colors duration-150 flex flex-col justify-between'
                    : 'p-3.5 sm:p-4 hover:bg-up-bg-muted/30 transition-colors space-y-2.5'"
            >
                <div class="space-y-3">
                    <div class="flex items-start justify-between gap-2.5">
                        <div class="min-w-0 flex-1">
                            <span class="font-mono font-bold text-up-text text-xs block truncate">{{ $row->no_jurnal ?? ('MUT-#'.$row->id) }}</span>
                            <span class="text-[11px] text-up-text-muted tabular-nums inline-flex items-center gap-1 mt-0.5">
                                <svg class="w-3.5 h-3.5 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.75" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z"/></svg>
                                {{ \Illuminate\Support\Carbon::parse($row->created_at)->format('d/m/Y H:i') }}
                            </span>
                        </div>
                        <span class="px-2 py-0.5 rounded text-[11px] font-bold uppercase shrink-0 {{ $row->jenis === 'masuk' ? 'bg-emerald-500/12 text-emerald-700 dark:text-emerald-400 border border-emerald-500/25' : 'bg-rose-500/12 text-rose-700 dark:text-rose-400 border border-rose-500/25' }}">
                            {{ $row->jenis === 'masuk' ? 'Kas Masuk' : 'Kas Keluar' }}
                        </span>
                    </div>

                    <div :class="view === 'grid' ? 'p-3 rounded-xl bg-up-bg-muted/60 border border-up-border-subtle space-y-2' : 'flex items-center justify-between gap-2'">
                        <div class="flex items-center justify-between gap-2 w-full">
                            <div class="min-w-0">
                                <span class="text-up-text font-semibold text-xs block truncate max-w-[170px]">Kasir: {{ $row->user_name }}</span>
                                <span class="text-[11px] font-mono text-up-text-secondary block truncate max-w-[170px]">{{ $row->akun_lawan_kode }}{{ $row->akun_nama ? ' ('.$row->akun_nama.')' : '' }}</span>
                            </div>
                            <div class="text-right">
                                <span class="text-[11px] uppercase tracking-wider text-up-text-muted block font-semibold" x-show="view === 'grid'">Nominal</span>
                                <span class="font-bold tabular-nums block {{ $row->jenis === 'masuk' ? 'text-emerald-600 dark:text-emerald-400' : 'text-rose-600 dark:text-rose-400' }}" :class="view === 'grid' ? 'text-base' : 'text-sm'">
                                    {{ $row->jenis === 'masuk' ? '+' : '-' }} Rp {{ number_format($row->nominal, 0, ',', '.') }}
                                </span>
                            </div>
                        </div>

                        @if($row->keterangan)
                            <div class="pt-1.5 border-t border-up-border-subtle text-xs text-up-text-secondary" x-show="view === 'grid'">
                                <span class="text-up-text-muted text-[11px] block mb-0.5">Keterangan:</span>
                                <span class="truncate block" title="{{ $row->keterangan }}">{{ $row->keterangan }}</span>
                            </div>
                        @endif
                    </div>
                </div>

                <div class="pt-2 border-t border-up-border-subtle">
                    <button type="button" wire:click="lihatDetailMutasi({{ $row->id }})" class="w-full py-2 rounded-xl bg-up-bg-muted hover:bg-up-bg-hover border border-up-border text-up-text font-bold text-xs cursor-pointer min-h-[44px] flex items-center justify-center transition-colors active:scale-95">Detail Mutasi</button>
                </div>
            </div>
        @empty
            <div class="col-span-full py-10 text-center">
                <x-ui.empty-state
                    title="Belum Ada Mutasi Kas"
                    description="Belum ada mutasi kas laci tercatat untuk filter ini."
                />
            </div>
        @endforelse
    </div>
</x-ui.dual-scroll>
