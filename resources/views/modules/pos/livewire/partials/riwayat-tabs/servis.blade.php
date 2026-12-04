<x-ui.dual-scroll>
    {{-- Desktop Table --}}
    <div x-show="view === 'list' && isDesktop" x-cloak class="hidden md:block">
        <table class="w-full text-left text-xs min-w-[920px]">
            <thead>
                <tr class="border-b border-up-border text-up-text-muted uppercase text-[11px] tracking-wider bg-up-bg-muted/60 whitespace-nowrap">
                    <th class="py-3 px-4 font-semibold">No Tiket & Pelunasan</th>
                    <th class="py-3 px-4 font-semibold">Waktu Selesai & Bayar</th>
                    <th class="py-3 px-4 font-semibold">Pelanggan & Perangkat</th>
                    <th class="py-3 px-4 font-semibold">Teknisi</th>
                    <th class="py-3 px-4 font-semibold text-right">Biaya Jasa</th>
                    <th class="py-3 px-4 font-semibold text-right">Sparepart</th>
                    <th class="py-3 px-4 font-semibold text-right">Total Tagihan</th>
                    <th class="py-3 px-4 font-semibold text-center">Pembayaran</th>
                    <th class="py-3 px-4 font-semibold text-center">Status Unit</th>
                    <th class="py-3 px-4 font-semibold text-right">Aksi</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-up-border-subtle">
                @forelse($dataList as $row)
                    @php
                        $rincian = $row->getRincianBiayaLengkap();
                        $isLunas = $row->status_pembayaran === 'lunas';
                    @endphp
                    <tr class="hover:bg-up-bg-muted/40 transition-colors whitespace-nowrap">
                        <td class="py-3 px-4 font-mono">
                            <div class="font-bold text-up-text">{{ $row->no_tiket }}</div>
                            @if($row->transaksi)
                                <div class="text-[11px] text-indigo-600 dark:text-indigo-400 font-sans mt-0.5">
                                    Ref: {{ $row->transaksi->no_transaksi }}
                                </div>
                            @endif
                        </td>
                        <td class="py-3 px-4 tabular-nums">
                            <div class="text-up-text">{{ $row->tanggal_selesai?->format('d/m/Y H:i') ?? '-' }}</div>
                            <div class="text-[11px] text-up-text-muted">
                                Lunas: {{ $row->tanggal_bayar?->format('d/m/Y H:i') ?? 'Belum' }}
                            </div>
                        </td>
                        <td class="py-3 px-4">
                            <div class="font-medium text-up-text">{{ $row->pelanggan?->nama ?? $row->nama_pelanggan ?? 'Pelanggan Umum' }}</div>
                            <div class="text-[11px] text-teal-700 dark:text-teal-400 font-mono mt-0.5">
                                {{ $row->jenis_hp }}{{ $row->seri_hp ? ' ('.$row->seri_hp.')' : '' }}
                            </div>
                        </td>
                        <td class="py-3 px-4 text-up-text-secondary">
                            {{ $row->teknisi?->name ?? 'Belum Ditugaskan' }}
                        </td>
                        <td class="py-3 px-4 text-right text-up-text-secondary tabular-nums">
                            Rp {{ number_format($rincian['total_jasa'], 0, ',', '.') }}
                        </td>
                        <td class="py-3 px-4 text-right text-up-text-secondary tabular-nums">
                            Rp {{ number_format($rincian['total_part'], 0, ',', '.') }}
                        </td>
                        <td class="py-3 px-4 text-right font-bold text-up-text tabular-nums text-sm">
                            Rp {{ number_format($rincian['total'], 0, ',', '.') }}
                        </td>
                        <td class="py-3 px-4 text-center">
                            <div class="inline-flex flex-col items-center gap-1">
                                <span class="px-2 py-0.5 rounded-full text-[11px] font-bold {{ $isLunas ? 'bg-emerald-500/12 text-emerald-700 dark:text-emerald-400 border border-emerald-500/25' : 'bg-amber-500/12 text-amber-700 dark:text-amber-300 border border-amber-500/25' }}">
                                    {{ $isLunas ? 'LUNAS' : 'BELUM LUNAS' }}
                                </span>
                                <span class="text-[11px] uppercase tracking-wider text-up-text-muted font-semibold">
                                    {{ $row->metode_pembayaran ?? $row->transaksi?->metode_bayar ?? 'tunai' }}
                                </span>
                            </div>
                        </td>
                        <td class="py-3 px-4 text-center">
                            <span class="px-2.5 py-0.5 rounded-full text-[11px] font-semibold {{ $row->status === 'diambil' ? 'bg-sky-500/12 text-sky-700 dark:text-sky-300 border border-sky-500/25' : 'bg-up-bg-muted text-up-text border border-up-border-subtle' }}">
                                {{ $row->status === 'diambil' ? 'Diambil' : 'Selesai (Siap)' }}
                            </span>
                        </td>
                        <td class="py-3 px-4 text-right">
                            <div class="flex items-center justify-end gap-1.5">
                                <button type="button" wire:click="lihatDetailServis({{ $row->id }})" class="min-h-[34px] px-2.5 py-1 rounded-lg bg-teal-500/12 hover:bg-teal-500/20 text-teal-700 dark:text-teal-300 text-[11px] font-semibold transition-colors cursor-pointer" title="Lihat Rincian Biaya Servis Lengkap">Detail</button>
                                <button type="button" wire:click="bukaRiwayat('servis', {{ $row->id }})" class="min-h-[34px] px-2.5 py-1 rounded-lg bg-up-bg-muted hover:bg-up-bg-hover text-up-text-secondary hover:text-up-text text-[11px] font-semibold transition-colors cursor-pointer" title="Audit / log aktivitas tiket servis">Log</button>
                                <button type="button" wire:click="cetakUlangStruk('servis', {{ $row->id }})" class="min-h-[34px] min-w-[34px] p-1.5 rounded-lg bg-up-bg-muted hover:bg-up-bg-hover text-up-text-secondary hover:text-up-text transition-colors cursor-pointer inline-flex items-center justify-center" title="Cetak Ulang Nota Servis" aria-label="Cetak Ulang Nota Servis">
                                    <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.75" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M17 17h2a2 2 0 002-2v-4a2 2 0 00-2-2H5a2 2 0 00-2 2v4a2 2 0 002 2h2m2 4h6a2 2 0 002-2v-4a2 2 0 00-2-2H9a2 2 0 00-2 2v4a2 2 0 002 2zm8-12V5a2 2 0 00-2-2H9a2 2 0 00-2 2v4h10z"/></svg>
                                </button>
                            </div>
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="10" class="py-10 text-center">
                            <x-ui.empty-state
                                title="Tidak Ada Rekap Servis"
                                description="Tidak ada transaksi servis selesai ditemukan untuk filter ini."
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
            @php
                $rincian = $row->getRincianBiayaLengkap();
                $isLunas = $row->status_pembayaran === 'lunas';
            @endphp
            <div
                :class="view === 'grid'
                    ? 'rounded-2xl border border-up-border bg-up-bg-input/60 hover:border-teal-500/40 p-4 space-y-3 transition-colors duration-150 flex flex-col justify-between'
                    : 'p-3.5 sm:p-4 hover:bg-up-bg-muted/30 transition-colors space-y-2.5'"
            >
                <div class="space-y-3">
                    <div class="flex items-start justify-between gap-2.5">
                        <div class="min-w-0 flex-1">
                            <span class="font-mono font-bold text-up-text text-xs block truncate">{{ $row->no_tiket }}</span>
                            @if($row->transaksi)
                                <span class="text-[11px] text-indigo-600 dark:text-indigo-400 font-sans block truncate">Ref: {{ $row->transaksi->no_transaksi }}</span>
                            @endif
                            <span class="text-[11px] text-up-text-muted tabular-nums block mt-0.5">Selesai: {{ $row->tanggal_selesai?->format('d/m/Y H:i') ?? '-' }}</span>
                        </div>
                        <div class="flex flex-col items-end gap-1 shrink-0">
                            <span class="px-2 py-0.5 rounded-full text-[11px] font-bold {{ $isLunas ? 'bg-emerald-500/12 text-emerald-700 dark:text-emerald-400 border border-emerald-500/25' : 'bg-amber-500/12 text-amber-700 dark:text-amber-300 border border-amber-500/25' }}">
                                {{ $isLunas ? 'LUNAS' : 'BELUM LUNAS' }}
                            </span>
                            <span class="px-2 py-0.5 rounded-full text-[11px] font-semibold {{ $row->status === 'diambil' ? 'bg-sky-500/12 text-sky-700 dark:text-sky-300 border border-sky-500/25' : 'bg-up-bg-muted text-up-text border border-up-border-subtle' }}">
                                {{ $row->status === 'diambil' ? 'Diambil' : 'Siap Diambil' }}
                            </span>
                        </div>
                    </div>

                    <div :class="view === 'grid' ? 'p-3 rounded-xl bg-up-bg-muted/60 border border-up-border-subtle space-y-2' : 'flex items-center justify-between gap-2'">
                        <div class="flex items-center justify-between gap-2 w-full">
                            <div class="min-w-0">
                                <span class="text-up-text font-semibold text-xs block truncate max-w-[170px]">{{ $row->pelanggan?->nama ?? $row->nama_pelanggan ?? 'Pelanggan Umum' }}</span>
                                <span class="text-teal-700 dark:text-teal-400 font-mono text-[11px] block truncate max-w-[170px]">{{ $row->jenis_hp }}{{ $row->seri_hp ? ' ('.$row->seri_hp.')' : '' }}</span>
                                <span class="text-[11px] text-up-text-muted block" x-show="view === 'grid'">Teknisi: {{ $row->teknisi?->name ?? 'Belum Ditugaskan' }}</span>
                            </div>
                            <div class="text-right">
                                <span class="text-[11px] uppercase tracking-wider text-up-text-muted block font-semibold" x-show="view === 'grid'">Total Tagihan</span>
                                <span class="font-bold text-up-text tabular-nums block" :class="view === 'grid' ? 'text-base' : 'text-sm'">Rp {{ number_format($rincian['total'], 0, ',', '.') }}</span>
                                <span class="text-[11px] text-up-text-muted block tabular-nums" x-show="view === 'grid'">Jasa: Rp {{ number_format($rincian['total_jasa'], 0, ',', '.') }}</span>
                                <span class="text-[11px] text-up-text-muted block tabular-nums" x-show="view === 'grid'">Part: Rp {{ number_format($rincian['total_part'], 0, ',', '.') }}</span>
                            </div>
                        </div>
                    </div>
                </div>

                <div class="flex items-center gap-1.5 pt-2 border-t border-up-border-subtle flex-wrap">
                    <button type="button" wire:click="lihatDetailServis({{ $row->id }})" class="flex-1 min-w-[70px] py-2 rounded-xl bg-teal-500/12 hover:bg-teal-500/20 border border-teal-500/25 text-teal-700 dark:text-teal-300 font-bold text-xs cursor-pointer min-h-[44px] flex items-center justify-center transition-colors active:scale-95">Detail Rincian</button>
                    <button type="button" wire:click="bukaRiwayat('servis', {{ $row->id }})" class="px-3 py-2 rounded-xl bg-up-bg-muted hover:bg-up-bg-hover border border-up-border text-up-text-secondary hover:text-up-text text-xs font-bold transition-colors cursor-pointer min-h-[44px] active:scale-95" title="Audit / log aktivitas">Log</button>
                    <button type="button" wire:click="cetakUlangStruk('servis', {{ $row->id }})" class="px-3 py-2 rounded-xl bg-up-bg-muted hover:bg-up-bg-hover border border-up-border text-up-text-secondary hover:text-up-text cursor-pointer min-h-[44px] min-w-[44px] flex items-center justify-center transition-colors active:scale-95" title="Cetak Nota Servis" aria-label="Cetak Nota Servis">
                        <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.75" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M17 17h2a2 2 0 002-2v-4a2 2 0 00-2-2H5a2 2 0 00-2 2v4a2 2 0 002 2h2m2 4h6a2 2 0 002-2v-4a2 2 0 00-2-2H9a2 2 0 00-2 2v4a2 2 0 002 2zm8-12V5a2 2 0 00-2-2H9a2 2 0 00-2 2v4h10z"/></svg>
                    </button>
                </div>
            </div>
        @empty
            <div class="col-span-full py-10 text-center">
                <x-ui.empty-state
                    title="Tidak Ada Rekap Servis"
                    description="Tidak ada transaksi servis selesai ditemukan untuk filter ini."
                />
            </div>
        @endforelse
    </div>
</x-ui.dual-scroll>
