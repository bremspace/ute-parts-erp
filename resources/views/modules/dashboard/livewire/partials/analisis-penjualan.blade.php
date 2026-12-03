{{-- 5. Data & Analisis Penjualan Lengkap + Modal Detail Transaksi --}}
<div wire:key="widget-analisis-penjualan"
     class="transition-[opacity,transform] duration-200"
     x-show="layoutConfig?.analisis_penjualan?.visible !== false"
     style="order: 5"
     :style="'order: ' + (widgetOrder.indexOf('analisis_penjualan') + 1)"
     data-widget-key="analisis_penjualan">

    <x-ui.card title="Data & Analisis Penjualan" subtitle="Filter periode waktu, pencarian transaksi, & pelacakan real-time">
        <x-slot:action>
            <button type="button" wire:click="exportPenjualanExcel" wire:loading.attr="disabled"
                class="min-h-[40px] sm:min-h-[36px] inline-flex items-center gap-1.5 px-3 py-1.5 rounded-xl bg-emerald-500/12 hover:bg-emerald-500/20 border border-emerald-500/25 text-emerald-700 dark:text-emerald-400 text-xs font-semibold transition-colors cursor-pointer disabled:opacity-50 whitespace-nowrap">
                <svg class="w-4 h-4 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2" aria-hidden="true">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M12 10v6m0 0l-3-3m3 3l3-3m2 8H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"/>
                </svg>
                <span wire:loading.remove wire:target="exportPenjualanExcel">Export Excel</span>
                <span wire:loading wire:target="exportPenjualanExcel">Menyiapkan...</span>
            </button>
        </x-slot:action>

        <div class="space-y-4">
            {{-- Baris Kontrol Filter Periode & Pencarian --}}
            <div class="flex flex-col gap-3">
                <div class="flex flex-wrap items-center gap-1.5">
                    @php
                        $periodes = [
                            'today' => 'Hari Ini',
                            'yesterday' => 'Kemarin',
                            'this_week' => 'Minggu Ini',
                            'last_week' => 'Minggu Lalu',
                            'this_month' => 'Bulan Ini',
                            'last_month' => 'Bulan Lalu',
                            'custom' => 'Kustom',
                        ];
                    @endphp
                    @foreach($periodes as $key => $label)
                        <button type="button" wire:click="setPeriodePenjualan('{{ $key }}')"
                            class="min-h-[36px] px-3 py-1.5 rounded-lg text-xs font-semibold transition-colors cursor-pointer whitespace-nowrap
                            {{ $periodePenjualan === $key
                                ? 'bg-up-primary text-white shadow-xs'
                                : 'bg-up-bg-muted text-up-text-secondary hover:text-up-text hover:bg-up-bg-hover border border-up-border-subtle' }}">
                            {{ $label }}
                        </button>
                    @endforeach
                </div>

                <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-2.5">
                    @if($periodePenjualan === 'custom')
                        <div class="flex items-center gap-2 sm:col-span-2">
                            <input type="date" wire:model.live="penjualanCustomDari" aria-label="Tanggal mulai"
                                class="w-full min-h-[44px] sm:min-h-[38px] px-3 py-2 rounded-xl bg-up-bg-surface border border-up-border text-base sm:text-xs text-up-text focus:border-up-primary focus:outline-none">
                            <span class="text-up-text-muted text-xs shrink-0">s/d</span>
                            <input type="date" wire:model.live="penjualanCustomSampai" aria-label="Tanggal selesai"
                                class="w-full min-h-[44px] sm:min-h-[38px] px-3 py-2 rounded-xl bg-up-bg-surface border border-up-border text-base sm:text-xs text-up-text focus:border-up-primary focus:outline-none">
                        </div>
                    @endif

                    <select wire:model.live="penjualanFilterSumber" aria-label="Filter sumber"
                        class="min-h-[44px] sm:min-h-[38px] px-3 py-2 rounded-xl bg-up-bg-surface border border-up-border text-base sm:text-xs text-up-text focus:border-up-primary focus:outline-none">
                        <option value="">Semua Sumber</option>
                        <option value="pos">POS / Kasir</option>
                        <option value="marketplace">Marketplace</option>
                        <option value="omnichannel">Omnichannel</option>
                        <option value="servis">Servis</option>
                    </select>

                    <select wire:model.live="penjualanFilterStatus" aria-label="Filter status"
                        class="min-h-[44px] sm:min-h-[38px] px-3 py-2 rounded-xl bg-up-bg-surface border border-up-border text-base sm:text-xs text-up-text focus:border-up-primary focus:outline-none">
                        <option value="">Semua Status</option>
                        <option value="selesai">Selesai / Lunas</option>
                        <option value="pending">Pending</option>
                        <option value="dibatalkan">Dibatalkan / Void</option>
                    </select>

                    <div class="relative {{ $periodePenjualan === 'custom' ? 'sm:col-span-2' : 'lg:col-span-2' }}">
                        <input type="search" wire:model.live.debounce.350ms="penjualanSearch"
                            placeholder="Cari no transaksi atau pelanggan..."
                            aria-label="Cari transaksi"
                            class="w-full min-h-[44px] sm:min-h-[38px] pl-9 pr-3 py-2 rounded-xl bg-up-bg-surface border border-up-border text-base sm:text-xs text-up-text placeholder:text-up-text-muted focus:border-up-primary focus:outline-none">
                        <svg class="w-4 h-4 text-up-text-muted absolute left-3 top-1/2 -translate-y-1/2 pointer-events-none" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2" aria-hidden="true">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"/>
                        </svg>
                    </div>
                </div>
            </div>

            {{-- Ringkasan Metrik Periode Terpilih --}}
            <div class="grid grid-cols-2 sm:grid-cols-3 lg:grid-cols-6 gap-2.5 sm:gap-3">
                <div class="p-3 rounded-xl bg-emerald-500/8 border border-emerald-500/20 min-w-0">
                    <span class="text-xs uppercase font-bold text-emerald-700 dark:text-emerald-400 block truncate">Omzet Bersih</span>
                    <p class="text-base sm:text-lg font-bold text-up-text tabular-nums font-mono mt-0.5 truncate">
                        Rp {{ number_format($dataPenjualan['total_omzet'] ?? 0, 0, ',', '.') }}
                    </p>
                    <span class="text-xs text-up-text-muted">{{ $dataPenjualan['trx_selesai'] ?? 0 }} selesai</span>
                </div>
                <div class="p-3 rounded-xl bg-up-bg-muted/60 border border-up-border-subtle min-w-0">
                    <span class="text-xs uppercase font-bold text-up-text-muted block truncate">Rata-rata Order</span>
                    <p class="text-base sm:text-lg font-bold text-up-text tabular-nums font-mono mt-0.5 truncate">
                        Rp {{ number_format($dataPenjualan['avg_order'] ?? 0, 0, ',', '.') }}
                    </p>
                    <span class="text-xs text-up-text-muted">Per transaksi</span>
                </div>
                <div class="p-3 rounded-xl bg-up-bg-muted/60 border border-up-border-subtle min-w-0">
                    <span class="text-xs uppercase font-bold text-up-text-muted block truncate">Pending</span>
                    <p class="text-base sm:text-lg font-bold text-amber-600 dark:text-amber-400 tabular-nums font-mono mt-0.5 truncate">
                        Rp {{ number_format($dataPenjualan['omzet_pending'] ?? 0, 0, ',', '.') }}
                    </p>
                    <span class="text-xs text-up-text-muted">{{ $dataPenjualan['trx_pending'] ?? 0 }} transaksi</span>
                </div>
                <div class="p-3 rounded-xl bg-up-bg-muted/60 border border-up-border-subtle min-w-0">
                    <span class="text-xs uppercase font-bold text-up-text-muted block truncate">Batal</span>
                    <p class="text-base sm:text-lg font-bold text-red-600 dark:text-red-400 tabular-nums font-mono mt-0.5">
                        {{ $dataPenjualan['trx_batal'] ?? 0 }}
                    </p>
                    <span class="text-xs text-up-text-muted">Void / batal</span>
                </div>
                <div class="p-3 rounded-xl bg-up-bg-muted/60 border border-up-border-subtle min-w-0">
                    <span class="text-xs uppercase font-bold text-up-text-muted block truncate">Total Diskon</span>
                    <p class="text-base sm:text-lg font-bold text-up-accent tabular-nums font-mono mt-0.5 truncate">
                        Rp {{ number_format($dataPenjualan['total_diskon'] ?? 0, 0, ',', '.') }}
                    </p>
                    <span class="text-xs text-up-text-muted">Potongan harga</span>
                </div>
                <div class="p-3 rounded-xl bg-up-bg-muted/60 border border-up-border-subtle min-w-0">
                    <span class="text-xs uppercase font-bold text-up-text-muted block truncate">Total Pajak</span>
                    <p class="text-base sm:text-lg font-bold text-up-text tabular-nums font-mono mt-0.5 truncate">
                        Rp {{ number_format($dataPenjualan['total_pajak'] ?? 0, 0, ',', '.') }}
                    </p>
                    <span class="text-xs text-up-text-muted">PPN terkumpul</span>
                </div>
            </div>

            {{-- Breakdown Metode Pembayaran & Kanal --}}
            <div class="grid grid-cols-1 md:grid-cols-2 gap-4 pt-1">
                <div class="p-3.5 rounded-xl bg-up-bg-muted/60 border border-up-border-subtle">
                    <p class="text-xs font-bold text-up-text mb-2 flex items-center justify-between">
                        <span>Breakdown Metode Pembayaran</span>
                        <span class="text-xs text-up-text-muted font-normal">Omzet Berhasil</span>
                    </p>
                    <div class="space-y-2">
                        @forelse($dataPenjualan['by_metode'] ?? [] as $m)
                            <div class="flex items-center justify-between text-xs gap-2">
                                <span class="text-up-text-secondary font-medium truncate">{{ $m['metode'] }} ({{ $m['jml'] }})</span>
                                <span class="font-bold text-up-text tabular-nums font-mono shrink-0">Rp {{ number_format($m['total'], 0, ',', '.') }}</span>
                            </div>
                        @empty
                            <p class="text-xs text-up-text-muted py-2 text-center">Belum ada transaksi di periode ini.</p>
                        @endforelse
                    </div>
                </div>

                <div class="p-3.5 rounded-xl bg-up-bg-muted/60 border border-up-border-subtle">
                    <p class="text-xs font-bold text-up-text mb-2 flex items-center justify-between">
                        <span>Breakdown Kanal / Sumber</span>
                        <span class="text-xs text-up-text-muted font-normal">Kanal Transaksi</span>
                    </p>
                    <div class="space-y-2">
                        @forelse($dataPenjualan['by_sumber'] ?? [] as $s)
                            <div class="flex items-center justify-between text-xs gap-2">
                                <span class="text-up-text-secondary font-medium truncate">{{ $s['sumber'] }} ({{ $s['jml'] }})</span>
                                <span class="font-bold text-up-text tabular-nums font-mono shrink-0">Rp {{ number_format($s['total'], 0, ',', '.') }}</span>
                            </div>
                        @empty
                            <p class="text-xs text-up-text-muted py-2 text-center">Belum ada transaksi di periode ini.</p>
                        @endforelse
                    </div>
                </div>
            </div>

            {{-- Tabel Tracking Detail Transaksi --}}
            <div class="pt-2">
                <div class="flex flex-wrap items-center justify-between gap-2 mb-2">
                    <h4 class="text-xs font-bold uppercase tracking-wider text-up-text-secondary">Tracking Transaksi Terfilter</h4>
                    <span class="text-xs text-up-text-muted font-mono">
                        Total {{ $trackingPenjualan->total() }} transaksi (Hal. {{ $trackingPenjualan->currentPage() }}/{{ $trackingPenjualan->lastPage() }})
                    </span>
                </div>

                <x-ui.dual-scroll>
                    <table class="w-full text-left text-xs min-w-[820px]">
                        <thead>
                            <tr class="text-xs uppercase tracking-wider text-up-text-muted font-semibold border-b border-up-border-subtle whitespace-nowrap">
                                <th class="py-2.5 px-3">No. Transaksi</th>
                                <th class="py-2.5 px-3">Sumber</th>
                                <th class="py-2.5 px-3">Pelanggan</th>
                                <th class="py-2.5 px-3">Kasir</th>
                                <th class="py-2.5 px-3">Waktu</th>
                                <th class="py-2.5 px-3 text-center">Metode</th>
                                <th class="py-2.5 px-3 text-right">Total Akhir</th>
                                <th class="py-2.5 px-3 text-center">Status</th>
                                <th class="py-2.5 px-3 text-center">Aksi</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-up-border-subtle">
                            @forelse($trackingPenjualan as $item)
                                <tr wire:key="penjualan-row-{{ $item->id }}" class="hover:bg-up-bg-hover/60 transition-colors whitespace-nowrap">
                                    <td class="py-2.5 px-3 font-mono font-semibold text-up-text">
                                        {{ $item->no_transaksi }}
                                    </td>
                                    <td class="py-2.5 px-3">
                                        <span class="inline-flex items-center px-2 py-0.5 rounded-md text-xs font-medium bg-up-bg-muted border border-up-border text-up-text-secondary">
                                            {{ ucfirst($item->sumber ?? 'pos') }}
                                        </span>
                                    </td>
                                    <td class="py-2.5 px-3 text-up-text-secondary max-w-[160px] truncate" title="{{ $item->pelanggan?->nama ?? 'Umum' }}">
                                        {{ $item->pelanggan?->nama ?? 'Umum' }}
                                    </td>
                                    <td class="py-2.5 px-3 text-up-text-muted">
                                        {{ $item->kasir?->name ?? '-' }}
                                    </td>
                                    <td class="py-2.5 px-3 text-up-text-muted tabular-nums font-mono">
                                        {{ $item->created_at?->format('d/m/Y H:i') ?? '-' }}
                                    </td>
                                    <td class="py-2.5 px-3 text-center text-up-text-secondary font-mono">
                                        {{ strtoupper($item->metode_bayar ?? 'TUNAI') }}
                                    </td>
                                    <td class="py-2.5 px-3 text-right font-bold text-up-text tabular-nums font-mono">
                                        Rp {{ number_format($item->total_akhir, 0, ',', '.') }}
                                    </td>
                                    <td class="py-2.5 px-3 text-center">
                                        <x-ui.badge :status="$item->status" size="sm" />
                                    </td>
                                    <td class="py-2.5 px-3 text-center">
                                        <button type="button" wire:click="lihatDetailTransaksi({{ $item->id }})"
                                            class="min-h-[34px] px-2.5 py-1 rounded-lg bg-up-primary/10 hover:bg-up-primary/20 border border-up-primary/25 text-up-primary text-xs font-semibold transition-colors cursor-pointer whitespace-nowrap">
                                            Detail &amp; Tracking
                                        </button>
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="9" class="py-6">
                                        <x-ui.empty-state
                                            size="sm"
                                            icon="search"
                                            title="Tidak Ditemukan"
                                            description="Tidak ada transaksi yang cocok dengan filter atau kata kunci."
                                        />
                                    </td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </x-ui.dual-scroll>

                @if($trackingPenjualan->hasPages())
                    <div class="pt-4 border-t border-up-border-subtle">
                        {{ $trackingPenjualan->links() }}
                    </div>
                @endif
            </div>
        </div>
    </x-ui.card>

    {{-- Modal Detail & Tracking Transaksi Langsung --}}
    @if($showDetailTransaksiModal && $selectedDetailTransaksi)
        <div class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-slate-950/60"
             role="dialog"
             aria-modal="true"
             aria-labelledby="detail-trx-title"
             wire:keydown.escape="tutupDetailTransaksiModal">
            <div class="relative w-full max-w-2xl bg-up-bg-surface border border-up-border rounded-2xl shadow-2xl p-5 sm:p-6 text-up-text max-h-[90dvh] overflow-y-auto">
                <div class="flex items-start justify-between gap-3 pb-3 border-b border-up-border-subtle">
                    <div class="min-w-0">
                        <div class="flex flex-wrap items-center gap-2">
                            <h3 id="detail-trx-title" class="text-base font-bold tracking-tight font-mono text-up-primary">
                                {{ $selectedDetailTransaksi['no_transaksi'] }}
                            </h3>
                            <x-ui.badge :status="$selectedDetailTransaksi['status']" size="sm" />
                        </div>
                        <p class="text-xs text-up-text-secondary mt-1">
                            Sumber: <span class="font-semibold text-up-text uppercase">{{ $selectedDetailTransaksi['sumber'] }}</span> &bull;
                            Cabang: {{ $selectedDetailTransaksi['cabang'] }} &bull;
                            Waktu: {{ $selectedDetailTransaksi['waktu'] }}
                        </p>
                    </div>
                    <button type="button" wire:click="tutupDetailTransaksiModal"
                        aria-label="Tutup modal detail transaksi"
                        class="min-h-[44px] min-w-[44px] sm:min-h-[36px] sm:min-w-[36px] rounded-xl text-up-text-muted hover:text-up-text hover:bg-up-bg-hover flex items-center justify-center shrink-0 transition-colors cursor-pointer">
                        <svg class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2" aria-hidden="true">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12"/>
                        </svg>
                    </button>
                </div>

                {{-- Info Pelanggan & Kasir --}}
                <div class="grid grid-cols-1 sm:grid-cols-2 gap-4 py-3 border-b border-up-border-subtle text-xs">
                    <div>
                        <span class="text-up-text-muted uppercase font-semibold">Pelanggan</span>
                        <p class="font-bold text-up-text mt-0.5">{{ $selectedDetailTransaksi['pelanggan'] }}</p>
                        <p class="text-up-text-secondary">{{ $selectedDetailTransaksi['telepon'] }}</p>
                    </div>
                    <div>
                        <span class="text-up-text-muted uppercase font-semibold">Kasir / Petugas</span>
                        <p class="font-bold text-up-text mt-0.5">{{ $selectedDetailTransaksi['kasir'] }}</p>
                        <p class="text-up-text-secondary">Metode: {{ $selectedDetailTransaksi['metode_bayar'] }}</p>
                    </div>
                </div>

                @if(!empty($selectedDetailTransaksi['no_tiket']))
                    <div class="py-2 px-3 my-3 rounded-xl bg-amber-500/12 border border-amber-500/25 text-xs flex items-center justify-between gap-2">
                        <span class="text-amber-700 dark:text-amber-400 font-semibold">Terkait Tiket Servis:</span>
                        <span class="font-mono text-up-text font-bold">{{ $selectedDetailTransaksi['no_tiket'] }}</span>
                    </div>
                @endif

                {{-- Rincian Produk/Item --}}
                <div class="py-3">
                    <span class="text-up-text-muted uppercase font-bold text-xs tracking-wider block mb-2">Item Produk Terjual</span>
                    <div class="space-y-2 max-h-48 overflow-y-auto pr-1">
                        @forelse($selectedDetailTransaksi['items'] as $it)
                            <div class="flex items-center justify-between gap-3 text-xs p-2.5 rounded-xl bg-up-bg-muted/60 border border-up-border-subtle">
                                <div class="min-w-0">
                                    <p class="font-semibold text-up-text truncate">{{ $it['nama'] }}</p>
                                    <p class="text-xs text-up-text-muted font-mono">SKU: {{ $it['sku'] }} &bull; {{ $it['qty'] }} &times; Rp {{ number_format($it['harga'], 0, ',', '.') }}</p>
                                </div>
                                <span class="font-bold text-up-text tabular-nums font-mono shrink-0">
                                    Rp {{ number_format($it['subtotal'], 0, ',', '.') }}
                                </span>
                            </div>
                        @empty
                            <p class="text-xs text-up-text-muted text-center py-2">Tidak ada item terdaftar.</p>
                        @endforelse
                    </div>
                </div>

                {{-- Ringkasan Keuangan Transaksi --}}
                <div class="pt-3 border-t border-up-border-subtle space-y-1.5 text-xs">
                    <div class="flex justify-between text-up-text-secondary">
                        <span>Subtotal</span>
                        <span class="tabular-nums font-mono">Rp {{ number_format($selectedDetailTransaksi['subtotal'], 0, ',', '.') }}</span>
                    </div>
                    @if($selectedDetailTransaksi['diskon'] > 0)
                        <div class="flex justify-between text-up-accent">
                            <span>Diskon</span>
                            <span class="tabular-nums font-mono">- Rp {{ number_format($selectedDetailTransaksi['diskon'], 0, ',', '.') }}</span>
                        </div>
                    @endif
                    @if($selectedDetailTransaksi['pajak'] > 0)
                        <div class="flex justify-between text-up-text-secondary">
                            <span>Pajak</span>
                            <span class="tabular-nums font-mono">+ Rp {{ number_format($selectedDetailTransaksi['pajak'], 0, ',', '.') }}</span>
                        </div>
                    @endif
                    <div class="flex justify-between text-sm font-bold text-up-text pt-2 border-t border-up-border-subtle">
                        <span>Total Akhir</span>
                        <span class="text-emerald-600 dark:text-emerald-400 tabular-nums font-mono">Rp {{ number_format($selectedDetailTransaksi['total'], 0, ',', '.') }}</span>
                    </div>
                    <div class="flex justify-between text-xs text-up-text-secondary">
                        <span>Jumlah Bayar ({{ $selectedDetailTransaksi['metode_bayar'] }})</span>
                        <span class="tabular-nums font-mono">Rp {{ number_format($selectedDetailTransaksi['bayar'], 0, ',', '.') }}</span>
                    </div>
                    <div class="flex justify-between text-xs text-up-text-secondary">
                        <span>Kembalian</span>
                        <span class="tabular-nums font-mono">Rp {{ number_format($selectedDetailTransaksi['kembalian'], 0, ',', '.') }}</span>
                    </div>
                </div>

                <div class="mt-5 flex justify-end">
                    <button type="button" wire:click="tutupDetailTransaksiModal"
                        class="min-h-[40px] px-4 py-2 rounded-xl bg-up-bg-muted hover:bg-up-bg-hover border border-up-border text-up-text text-xs font-semibold transition-colors cursor-pointer">
                        Tutup
                    </button>
                </div>
            </div>
        </div>
    @endif
</div>
