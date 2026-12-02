<x-ui.dual-scroll>
    {{-- Desktop Table --}}
    <div x-show="view === 'list' && isDesktop" x-cloak class="hidden md:block">
        <table class="w-full text-left text-xs min-w-[850px]">
            <thead>
                <tr class="border-b border-up-border text-up-text-muted uppercase text-[11px] tracking-wider bg-up-bg-muted/60 whitespace-nowrap">
                    <th class="py-3 px-4 font-semibold">No Pesanan</th>
                    <th class="py-3 px-4 font-semibold">Platform</th>
                    <th class="py-3 px-4 font-semibold">Waktu</th>
                    <th class="py-3 px-4 font-semibold">Pelanggan</th>
                    <th class="py-3 px-4 font-semibold">Metode & Pengiriman</th>
                    <th class="py-3 px-4 font-semibold text-right">Total Akhir</th>
                    <th class="py-3 px-4 font-semibold text-center">Status</th>
                    <th class="py-3 px-4 font-semibold text-right">Aksi</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-up-border-subtle">
                @forelse($dataList as $row)
                    @php
                        $platformLabel = $row->sumber === 'marketplace' ? 'Web Ute' : (str_starts_with((string) $row->sumber, 'channel:') ? ucfirst(str_replace('channel:', '', $row->sumber)) : 'Online');
                        $isPickup = str_contains(strtolower($row->catatan ?? ''), 'ambil_ke_toko');
                        $resiCode = $row->pengiriman?->tracking_id ?? $row->pengiriman?->no_resi;
                    @endphp
                    <tr class="hover:bg-up-bg-muted/40 transition-colors whitespace-nowrap">
                        <td class="py-3 px-4 font-mono font-bold text-up-text">
                            {{ $row->no_transaksi }}
                            @if($row->channelOrder)
                                <span class="block text-[11px] text-indigo-600 dark:text-indigo-400 font-sans font-normal">
                                    ID: {{ $row->channelOrder->channel_order_id }}
                                </span>
                            @endif
                        </td>
                        <td class="py-3 px-4">
                            <span class="inline-flex items-center gap-1 px-2 py-0.5 rounded text-[11px] font-bold uppercase {{ $row->sumber === 'marketplace' ? 'bg-indigo-500/12 text-indigo-700 dark:text-indigo-300 border border-indigo-500/25' : 'bg-amber-500/12 text-amber-700 dark:text-amber-300 border border-amber-500/25' }}">
                                {{ $platformLabel }}
                            </span>
                        </td>
                        <td class="py-3 px-4 text-up-text-secondary tabular-nums">{{ $row->created_at?->format('d/m/Y H:i') }}</td>
                        <td class="py-3 px-4 text-up-text font-medium">
                            {{ $row->pelanggan?->nama ?? 'Pelanggan Online' }}
                            @if($row->pelanggan?->telepon)
                                <span class="block text-[11px] text-up-text-muted font-mono">{{ $row->pelanggan->telepon }}</span>
                            @endif
                        </td>
                        <td class="py-3 px-4 text-up-text-secondary">
                            <div class="font-semibold text-up-text uppercase text-[11px]">{{ $row->metode_bayar ?: 'Duitku' }}</div>
                            <div class="text-[11px] text-up-text-muted mt-0.5 inline-flex items-center gap-1">
                                @if($isPickup)
                                    <span class="text-amber-600 dark:text-amber-400 font-medium">Ambil di Toko</span>
                                @elseif($row->pengiriman)
                                    <span>{{ $row->pengiriman->kurir }} {{ $resiCode ? '('.$resiCode.')' : '' }}</span>
                                @else
                                    <span>Pengiriman Kurir</span>
                                @endif
                            </div>
                        </td>
                        <td class="py-3 px-4 text-right font-bold text-up-text tabular-nums">Rp {{ number_format($row->total_akhir, 0, ',', '.') }}</td>
                        <td class="py-3 px-4 text-center">
                            <span class="px-2 py-0.5 rounded-full text-[11px] font-semibold {{ in_array($row->status, ['lunas', 'selesai']) ? 'bg-emerald-500/12 text-emerald-700 dark:text-emerald-400' : (in_array($row->status, ['diproses', 'dikirim', 'siap_diambil']) ? 'bg-sky-500/12 text-sky-700 dark:text-sky-300' : ($row->status === 'kadaluarsa' ? 'bg-rose-500/12 text-rose-700 dark:text-rose-400 border border-rose-500/25' : 'bg-amber-500/12 text-amber-700 dark:text-amber-300')) }}">
                                {{ ucfirst(str_replace('_', ' ', $row->status)) }}
                            </span>
                        </td>
                        <td class="py-3 px-4 text-right">
                            <div class="flex items-center justify-end gap-1.5">
                                @if($isPickup && in_array($row->status, ['lunas', 'diproses', 'siap_diambil'], true))
                                    <button type="button" wire:click="serahkanPesananPickup({{ $row->id }})" wire:confirm="Serahkan pesanan pickup ini ke konsumen di toko?" class="min-h-[34px] px-2.5 py-1 rounded-lg bg-emerald-500/15 hover:bg-emerald-500/25 text-emerald-700 dark:text-emerald-300 font-bold text-[11px] border border-emerald-500/30 transition-colors cursor-pointer" title="Serahkan Barang Pickup di Toko">
                                        Serahkan
                                    </button>
                                @endif
                                @if(!in_array($row->status, ['selesai', 'void', 'batal', 'dibatalkan', 'kadaluarsa'], true))
                                    <button type="button" wire:click="sinkronkanStatusOnline({{ $row->id }})" wire:loading.attr="disabled" class="min-h-[34px] min-w-[34px] p-1.5 rounded-lg bg-indigo-500/12 hover:bg-indigo-500/20 text-indigo-700 dark:text-indigo-300 border border-indigo-500/25 transition-colors cursor-pointer inline-flex items-center justify-center" title="Sinkronkan status Duitku / Channel sekarang" aria-label="Sinkronkan Status">
                                        <svg class="w-3.5 h-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.75" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M4 4v5h.582m15.356 2A8.001 8.001 0 004.582 9m0 0H9m11 11v-5h-.581m0 0a8.003 8.003 0 01-15.357-2m15.357 2H15"/></svg>
                                    </button>
                                @endif
                                <button type="button" wire:click="lihatDetailTransaksi({{ $row->id }})" class="min-h-[34px] px-2.5 py-1 rounded-lg bg-up-bg-muted hover:bg-up-bg-hover text-up-text text-[11px] font-semibold border border-up-border-subtle transition-colors cursor-pointer" title="Detail Pesanan Online">Detail</button>
                                <button type="button" wire:click="bukaRiwayat('transaksi', {{ $row->id }})" class="min-h-[34px] px-2.5 py-1 rounded-lg bg-up-bg-muted hover:bg-up-bg-hover text-up-text-secondary hover:text-up-text text-[11px] font-semibold transition-colors cursor-pointer" title="Audit / log aktivitas pesanan online">Log</button>
                                <button type="button" wire:click="cetakUlangStruk('online', {{ $row->id }})" class="min-h-[34px] min-w-[34px] p-1.5 rounded-lg bg-up-bg-muted hover:bg-up-bg-hover text-up-text-secondary hover:text-up-text transition-colors cursor-pointer inline-flex items-center justify-center" title="Cetak Struk / Label" aria-label="Cetak Struk Online">
                                    <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.75" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M17 17h2a2 2 0 002-2v-4a2 2 0 00-2-2H5a2 2 0 00-2 2v4a2 2 0 002 2h2m2 4h6a2 2 0 002-2v-4a2 2 0 00-2-2H9a2 2 0 00-2 2v4a2 2 0 002 2zm8-12V5a2 2 0 00-2-2H9a2 2 0 00-2 2v4h10z"/></svg>
                                </button>
                            </div>
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="8" class="py-10 text-center">
                            <x-ui.empty-state
                                title="Tidak Ada Pesanan Online"
                                description="Tidak ada transaksi pesanan online ditemukan untuk filter ini."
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
                $platformLabel = $row->sumber === 'marketplace' ? 'Web Ute' : (str_starts_with((string) $row->sumber, 'channel:') ? ucfirst(str_replace('channel:', '', $row->sumber)) : 'Online');
                $isPickup = str_contains(strtolower($row->catatan ?? ''), 'ambil_ke_toko');
                $resiCode = $row->pengiriman?->tracking_id ?? $row->pengiriman?->no_resi;
            @endphp
            <div
                :class="view === 'grid'
                    ? 'rounded-2xl border border-up-border bg-up-bg-input/60 hover:border-up-primary/40 p-4 space-y-3 transition-colors duration-150 flex flex-col justify-between'
                    : 'p-3.5 sm:p-4 hover:bg-up-bg-muted/30 transition-colors space-y-2.5'"
            >
                <div class="space-y-3">
                    <div class="flex items-start justify-between gap-2.5">
                        <div class="min-w-0 flex-1">
                            <span class="font-mono font-bold text-up-text text-xs block truncate">{{ $row->no_transaksi }}</span>
                            @if($row->channelOrder)
                                <span class="text-[11px] text-indigo-600 dark:text-indigo-400 font-mono block truncate">ID: {{ $row->channelOrder->channel_order_id }}</span>
                            @endif
                            <span class="text-[11px] text-up-text-muted tabular-nums inline-flex items-center gap-1 mt-0.5">
                                <svg class="w-3.5 h-3.5 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.75" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z"/></svg>
                                {{ $row->created_at?->format('d/m/Y H:i') }}
                            </span>
                        </div>
                        <div class="flex flex-col items-end gap-1 shrink-0">
                            <span class="px-2 py-0.5 rounded text-[11px] font-bold uppercase {{ $row->sumber === 'marketplace' ? 'bg-indigo-500/12 text-indigo-700 dark:text-indigo-300 border border-indigo-500/25' : 'bg-amber-500/12 text-amber-700 dark:text-amber-300 border border-amber-500/25' }}">
                                {{ $platformLabel }}
                            </span>
                            <span class="px-2 py-0.5 rounded-full text-[11px] font-semibold {{ in_array($row->status, ['lunas', 'selesai']) ? 'bg-emerald-500/12 text-emerald-700 dark:text-emerald-400 border border-emerald-500/25' : (in_array($row->status, ['diproses', 'dikirim', 'siap_diambil']) ? 'bg-sky-500/12 text-sky-700 dark:text-sky-300 border border-sky-500/25' : ($row->status === 'kadaluarsa' ? 'bg-rose-500/12 text-rose-700 dark:text-rose-400 border border-rose-500/25' : 'bg-amber-500/12 text-amber-700 dark:text-amber-300 border border-amber-500/25')) }}">
                                {{ ucfirst(str_replace('_', ' ', $row->status)) }}
                            </span>
                        </div>
                    </div>

                    <div :class="view === 'grid' ? 'p-3 rounded-xl bg-up-bg-muted/60 border border-up-border-subtle space-y-2' : 'flex items-center justify-between gap-2'">
                        <div class="flex items-center justify-between gap-2 w-full">
                            <div class="min-w-0">
                                <span class="text-up-text font-semibold text-xs block truncate max-w-[170px]">{{ $row->pelanggan?->nama ?? 'Pelanggan Online' }}</span>
                                @if($row->pelanggan?->telepon)
                                    <span class="text-[11px] text-up-text-muted font-mono block">{{ $row->pelanggan->telepon }}</span>
                                @endif
                            </div>
                            <div class="text-right">
                                <span class="text-[11px] uppercase tracking-wider text-up-text-muted block font-semibold" x-show="view === 'grid'">Total Tagihan</span>
                                <span class="font-bold text-up-text tabular-nums block" :class="view === 'grid' ? 'text-base' : 'text-sm'">Rp {{ number_format($row->total_akhir, 0, ',', '.') }}</span>
                                <span class="text-[11px] text-up-text-secondary uppercase font-semibold">{{ $row->metode_bayar ?: 'Duitku' }}</span>
                            </div>
                        </div>

                        <div class="pt-1.5 border-t border-up-border-subtle text-xs" x-show="view === 'grid'">
                            <span class="text-up-text-muted text-[11px] block mb-0.5">Pengiriman:</span>
                            @if($isPickup)
                                <span class="text-amber-600 dark:text-amber-400 font-medium">Ambil di Toko</span>
                            @elseif($row->pengiriman)
                                <span class="text-up-text truncate block">{{ $row->pengiriman->kurir }} {{ $resiCode ? '('.$resiCode.')' : '' }}</span>
                            @else
                                <span class="text-up-text-secondary">Pengiriman Kurir</span>
                            @endif
                        </div>
                    </div>

                    <div class="text-[11px] text-up-text-secondary flex items-center justify-between" x-show="view !== 'grid'">
                        @if($isPickup)
                            <span class="text-amber-600 dark:text-amber-400 font-medium">Ambil di Toko</span>
                        @elseif($row->pengiriman)
                            <span class="text-up-text truncate">{{ $row->pengiriman->kurir }}</span>
                        @else
                            <span class="text-up-text-secondary">Kurir Ekspedisi</span>
                        @endif
                    </div>
                </div>

                <div class="flex items-center gap-1.5 pt-2 border-t border-up-border-subtle flex-wrap">
                    @if($isPickup && in_array($row->status, ['lunas', 'diproses', 'siap_diambil'], true))
                        <button type="button" wire:click="serahkanPesananPickup({{ $row->id }})" wire:confirm="Serahkan pesanan pickup ini ke konsumen di toko?" class="px-3 py-2 rounded-xl bg-emerald-500/15 hover:bg-emerald-500/25 text-emerald-700 dark:text-emerald-300 border border-emerald-500/30 font-bold text-xs cursor-pointer min-h-[44px] flex items-center justify-center transition-colors active:scale-95" title="Serahkan Barang Pickup di Toko">
                            Serahkan
                        </button>
                    @endif
                    @if(!in_array($row->status, ['selesai', 'void', 'batal', 'dibatalkan', 'kadaluarsa'], true))
                        <button type="button" wire:click="sinkronkanStatusOnline({{ $row->id }})" wire:loading.attr="disabled" class="px-3 py-2 rounded-xl bg-indigo-500/12 hover:bg-indigo-500/20 text-indigo-700 dark:text-indigo-300 border border-indigo-500/25 font-bold text-xs cursor-pointer min-h-[44px] inline-flex items-center justify-center gap-1 transition-colors active:scale-95" title="Sinkronkan status Duitku / Channel sekarang">
                            <svg class="w-3.5 h-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.75" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M4 4v5h.582m15.356 2A8.001 8.001 0 004.582 9m0 0H9m11 11v-5h-.581m0 0a8.003 8.003 0 01-15.357-2m15.357 2H15"/></svg>
                            <span>Sync</span>
                        </button>
                    @endif
                    <button type="button" wire:click="lihatDetailTransaksi({{ $row->id }})" class="flex-1 min-w-[70px] py-2 rounded-xl bg-up-bg-muted hover:bg-up-bg-hover border border-up-border text-up-text font-bold text-xs cursor-pointer min-h-[44px] flex items-center justify-center transition-colors active:scale-95">Detail</button>
                    <button type="button" wire:click="bukaRiwayat('transaksi', {{ $row->id }})" class="px-3 py-2 rounded-xl bg-up-bg-muted hover:bg-up-bg-hover border border-up-border text-up-text-secondary hover:text-up-text text-xs font-bold transition-colors cursor-pointer min-h-[44px] active:scale-95" title="Audit / log aktivitas">Log</button>
                    <button type="button" wire:click="cetakUlangStruk('online', {{ $row->id }})" class="px-3 py-2 rounded-xl bg-up-bg-muted hover:bg-up-bg-hover border border-up-border text-up-text-secondary hover:text-up-text cursor-pointer min-h-[44px] min-w-[44px] flex items-center justify-center transition-colors active:scale-95" title="Cetak Struk / Label" aria-label="Cetak Struk Online">
                        <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.75" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M17 17h2a2 2 0 002-2v-4a2 2 0 00-2-2H5a2 2 0 00-2 2v4a2 2 0 002 2h2m2 4h6a2 2 0 002-2v-4a2 2 0 00-2-2H9a2 2 0 00-2 2v4a2 2 0 002 2zm8-12V5a2 2 0 00-2-2H9a2 2 0 00-2 2v4h10z"/></svg>
                    </button>
                </div>
            </div>
        @empty
            <div class="col-span-full py-10 text-center">
                <x-ui.empty-state
                    title="Tidak Ada Pesanan Online"
                    description="Tidak ada transaksi pesanan online ditemukan untuk filter ini."
                />
            </div>
        @endforelse
    </div>
</x-ui.dual-scroll>
