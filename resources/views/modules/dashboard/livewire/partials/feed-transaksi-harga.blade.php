{{-- 4. Feed Perubahan Harga & Aktivitas Transaksi Terkini --}}
<div wire:key="widget-feed-transaksi-harga"
     class="grid grid-cols-1 lg:grid-cols-3 gap-6 transition-[opacity,transform] duration-200"
     x-show="layoutConfig?.feed_transaksi_harga?.visible !== false"
     style="order: 4"
     :style="'order: ' + (widgetOrder.indexOf('feed_transaksi_harga') + 1)"
     data-widget-key="feed_transaksi_harga">

    {{-- Perubahan Harga Terbaru (dari GRN / Supplier) --}}
    <x-ui.card title="Perubahan Harga Terbaru" subtitle="Harga beli masuk dari GRN barang datang">
        <div class="divide-y divide-up-border-subtle max-h-80 overflow-y-auto pr-1 -mt-1">
            @forelse($perubahanHargaTerbaru['items'] ?? [] as $item)
                <div class="py-2.5 flex items-center justify-between gap-3">
                    <div class="min-w-0 flex-1">
                        <p class="text-xs font-semibold text-up-text truncate">{{ $item->produk_nama }}</p>
                        <div class="flex items-center gap-1.5 mt-0.5 text-xs text-up-text-muted">
                            <span class="tabular-nums font-mono">Rp {{ number_format($item->harga_lama, 0, ',', '.') }}</span>
                            <span>&rarr;</span>
                            <span class="tabular-nums font-mono font-semibold text-up-text">Rp {{ number_format($item->harga_baru, 0, ',', '.') }}</span>
                        </div>
                        <span class="block text-xs text-up-text-muted mt-0.5">{{ $item->waktu }}</span>
                    </div>
                    <div class="text-right shrink-0">
                        <span class="inline-flex items-center gap-1 px-2 py-0.5 rounded-md text-xs font-bold tabular-nums font-mono {{ $item->is_naik ? 'bg-red-500/12 text-red-700 dark:text-red-400 border border-red-500/25' : 'bg-emerald-500/12 text-emerald-700 dark:text-emerald-400 border border-emerald-500/25' }}">
                            <span>{{ $item->is_naik ? '+' : '' }}{{ number_format($item->persen, 1) }}%</span>
                            <svg class="w-3 h-3 {{ $item->is_naik ? 'rotate-0' : 'rotate-180' }}" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.5" aria-hidden="true">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M5 10l7-7m0 0l7 7m-7-7v18"/>
                            </svg>
                        </span>
                        <span class="block text-xs text-up-text-muted mt-0.5 tabular-nums font-mono">
                            {{ $item->is_naik ? '+' : '' }}Rp {{ number_format($item->selisih, 0, ',', '.') }}
                        </span>
                    </div>
                </div>
            @empty
                <div class="py-6">
                    <x-ui.empty-state
                        size="sm"
                        icon="check"
                        title="Belum Ada Perubahan Harga"
                        description="Belum ada perubahan harga beli dari penerimaan barang."
                    />
                </div>
            @endforelse
        </div>
    </x-ui.card>

    {{-- Aktivitas Transaksi Terkini Feed --}}
    <x-ui.card class="lg:col-span-2" title="Aktivitas Transaksi Terkini" subtitle="Feed aktivitas lintas modul (Penjualan, PO, GRN, Servis, Retur)">
        @if($canViewTransaksiTerbaru)
            <x-ui.dual-scroll class="-mt-1">
                <table class="w-full text-left text-xs min-w-[640px]">
                    <thead>
                        <tr class="text-xs uppercase tracking-wider text-up-text-muted font-semibold border-b border-up-border-subtle whitespace-nowrap">
                            <th class="py-2.5 px-3">Tipe / No. Dokumen</th>
                            <th class="py-2.5 px-3">Info / Relasi</th>
                            <th class="py-2.5 px-3">Cabang</th>
                            <th class="py-2.5 px-3">Waktu</th>
                            <th class="py-2.5 px-3 text-right">Nominal</th>
                            <th class="py-2.5 px-3 text-center">Status</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-up-border-subtle">
                        @forelse($transaksiTerbaru as $t)
                            <tr class="hover:bg-up-bg-hover/60 transition-colors whitespace-nowrap">
                                <td class="py-2.5 px-3">
                                    <div class="flex items-center gap-2">
                                        <span class="inline-flex items-center px-2 py-0.5 rounded-md text-xs font-semibold border {{ $t->badge ?? 'bg-up-bg-muted text-up-text-secondary border-up-border' }}">
                                            {{ $t->tipe ?? 'Penjualan' }}
                                        </span>
                                        <span class="font-mono font-semibold text-up-text">
                                            {{ $t->no_dokumen ?? $t->no_transaksi }}
                                        </span>
                                    </div>
                                </td>
                                <td class="py-2.5 px-3 text-up-text-secondary max-w-[140px] truncate" title="{{ $t->info ?? '-' }}">
                                    {{ $t->info ?? '-' }}
                                </td>
                                <td class="py-2.5 px-3 text-up-text-muted">
                                    {{ $t->cabang?->nama ?? $t->cabang_nama ?? '-' }}
                                </td>
                                <td class="py-2.5 px-3 text-up-text-muted tabular-nums font-mono">
                                    {{ $t->created_at_fmt ?? $t->created_at?->format('H:i') }}
                                </td>
                                <td class="py-2.5 px-3 text-right font-bold text-up-text tabular-nums font-mono">
                                    @if(!is_null($t->total_akhir))
                                        Rp {{ number_format($t->total_akhir, 0, ',', '.') }}
                                    @else
                                        <span class="text-up-text-muted font-normal">-</span>
                                    @endif
                                </td>
                                <td class="py-2.5 px-3 text-center">
                                    <x-ui.badge :status="$t->status" size="sm" />
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="6" class="py-6">
                                    <x-ui.empty-state
                                        size="sm"
                                        icon="document"
                                        title="Belum Ada Aktivitas"
                                        description="Belum ada aktivitas transaksi pada periode hari ini."
                                    />
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </x-ui.dual-scroll>
        @else
            <div class="py-8 px-4 text-center">
                <div class="w-10 h-10 rounded-full bg-up-bg-muted border border-up-border text-up-text-muted mx-auto flex items-center justify-center" aria-hidden="true">
                    <svg class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M12 15v2m-6 4h12a2 2 0 002-2v-6a2 2 0 00-2-2H6a2 2 0 00-2 2v6a2 2 0 002 2zm10-10V7a4 4 0 00-8 0v4h8z"/>
                    </svg>
                </div>
                <p class="text-xs text-up-text-secondary font-medium mt-2">Aktivitas transaksi multi-entitas dibatasi untuk Super-Admin, Owner, atau staf berwenang.</p>
            </div>
        @endif
    </x-ui.card>
</div>
