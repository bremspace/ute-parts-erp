<div class="ui-v2 space-y-5">
    {{-- Header & Action Bar --}}
    <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3 pb-3 border-b border-up-border">
        <div>
            <div class="flex flex-wrap items-center gap-2">
                <h2 class="text-lg sm:text-xl font-bold text-up-text">Histori Pengadaan Barang</h2>
                <span class="text-[11px] font-mono font-semibold px-2 py-0.5 rounded-full bg-up-primary/15 text-up-primary border border-up-primary/25">
                    PO &amp; Price Tracker
                </span>
            </div>
            <p class="text-xs text-up-text-secondary mt-0.5">
                Audit riwayat pesanan supplier, fluktuasi harga beli per part, dan status GRN.
            </p>
        </div>

        <div class="flex items-center gap-2 flex-wrap">
            <button
                type="button"
                wire:click="exportCsv"
                class="min-h-[44px] sm:min-h-[38px] px-3.5 py-2 rounded-xl bg-up-mint/15 hover:bg-up-mint/25 text-up-mint border border-up-mint/30 font-bold text-xs flex items-center gap-1.5 cursor-pointer"
            >
                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="1.75" aria-hidden="true">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M12 10v6m0 0l-3-3m3 3l3-3m2 8H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z" />
                </svg>
                <span>Export CSV</span>
            </button>
            <button
                type="button"
                wire:click="resetFilter"
                class="min-h-[44px] sm:min-h-[38px] px-3.5 py-2 rounded-xl bg-up-bg-surface hover:bg-up-bg-hover border border-up-border text-up-text-secondary font-semibold text-xs cursor-pointer"
            >
                Reset Filter
            </button>
        </div>
    </div>

    {{-- Ringkasan KPI Cards --}}
    <div class="grid grid-cols-2 lg:grid-cols-5 gap-3 sm:gap-4">
        <div class="p-4 rounded-2xl bg-up-bg-surface border border-up-border">
            <span class="text-[11px] font-semibold text-up-text-muted block mb-1">Total PO Masuk</span>
            <div class="text-xl font-bold text-up-text tabular-nums">{{ number_format($totalPo) }}</div>
            <div class="text-[11px] text-up-text-muted mt-0.5 tabular-nums">{{ number_format($totalQty) }} unit ({{ number_format($totalProdukUnik) }} SKU)</div>
        </div>
        <div class="p-4 rounded-2xl bg-up-bg-surface border border-up-border">
            <span class="text-[11px] font-semibold text-up-text-muted block mb-1">Total Belanja Bruto</span>
            <div class="text-lg font-bold text-up-mint tabular-nums">Rp {{ number_format($totalNilai, 0, ',', '.') }}</div>
            <div class="text-[11px] text-up-text-muted mt-0.5">Subtotal PO bruto</div>
        </div>
        <div class="p-4 rounded-2xl bg-up-bg-surface border border-up-border">
            <span class="text-[11px] font-semibold text-up-red block mb-1">Retur ke Supplier</span>
            <div class="text-lg font-bold text-up-red tabular-nums">-Rp {{ number_format($totalReturNilai, 0, ',', '.') }}</div>
            <div class="text-[11px] text-up-text-muted mt-0.5 tabular-nums">{{ number_format($totalReturDokumen) }} retur ({{ number_format($totalReturQty) }} unit)</div>
        </div>
        <div class="p-4 rounded-2xl bg-up-bg-surface border border-up-border">
            <span class="text-[11px] font-semibold text-up-primary block mb-1">Net Pengadaan Bersih</span>
            <div class="text-lg font-bold text-up-primary tabular-nums">Rp {{ number_format($netPengadaanNilai, 0, ',', '.') }}</div>
            <div class="text-[11px] text-up-text-muted mt-0.5 tabular-nums">Net Qty: {{ number_format($netPengadaanQty) }} unit</div>
        </div>
        <div class="p-4 rounded-2xl bg-up-bg-surface border border-up-border col-span-2 lg:col-span-1">
            <span class="text-[11px] font-semibold text-up-text-muted block mb-1">Rata-Rata per PO</span>
            <div class="text-lg font-bold text-up-text tabular-nums">Rp {{ number_format($totalPo > 0 ? ($totalNilai / $totalPo) : 0, 0, ',', '.') }}</div>
            <div class="text-[11px] text-up-text-muted mt-0.5">Nilai rata-rata order</div>
        </div>
    </div>

    {{-- Filter & Tracking Toolbar --}}
    <div class="p-3.5 sm:p-4 rounded-2xl bg-up-bg-surface border border-up-border space-y-3">
        <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-5 gap-2.5">
            <div class="lg:col-span-2">
                <input
                    type="text"
                    wire:model.live.debounce.300ms="search"
                    placeholder="Cari nama part, SKU, No. PO, atau supplier..."
                    class="w-full px-3.5 py-2 rounded-xl bg-up-bg-muted border border-up-border text-base sm:text-xs text-up-text min-h-[44px] sm:min-h-[38px]"
                />
            </div>
            <div>
                <select wire:model.live="supplierId" class="w-full px-3 py-2 rounded-xl bg-up-bg-muted border border-up-border text-base sm:text-xs text-up-text min-h-[44px] sm:min-h-[38px]">
                    <option value="">— Semua Supplier —</option>
                    @foreach($suppliers as $sup)
                        <option value="{{ $sup->id }}">{{ $sup->nama }}</option>
                    @endforeach
                </select>
            </div>
            <div>
                <select wire:model.live="statusPo" class="w-full px-3 py-2 rounded-xl bg-up-bg-muted border border-up-border text-base sm:text-xs text-up-text min-h-[44px] sm:min-h-[38px]">
                    <option value="all">— Semua Status PO —</option>
                    <option value="diterima">Diterima (GRN Selesai)</option>
                    <option value="dikirim">Sedang Dikirim Supplier</option>
                    <option value="draft">Draft PO</option>
                    <option value="dibatalkan">Dibatalkan</option>
                </select>
            </div>
            <div>
                <select wire:model.live="sortBy" class="w-full px-3 py-2 rounded-xl bg-up-bg-muted border border-up-border text-base sm:text-xs text-up-text min-h-[44px] sm:min-h-[38px]">
                    <option value="terbaru">PO Terbaru</option>
                    <option value="terlama">PO Terlama</option>
                    <option value="harga_tertinggi">Harga Beli Tertinggi</option>
                    <option value="harga_terendah">Harga Beli Terendah</option>
                    <option value="qty_tertinggi">Qty Pembelian Terbesar</option>
                </select>
            </div>
        </div>

        <div class="flex flex-wrap items-center gap-2 pt-2 border-t border-up-border text-xs">
            <span class="text-up-text-secondary font-semibold">Periode:</span>
            <input type="date" wire:model.live="tanggalMulai" class="px-2.5 py-1.5 rounded-lg bg-up-bg-muted border border-up-border text-base sm:text-xs text-up-text" />
            <span class="text-up-text-muted">s/d</span>
            <input type="date" wire:model.live="tanggalSelesai" class="px-2.5 py-1.5 rounded-lg bg-up-bg-muted border border-up-border text-base sm:text-xs text-up-text" />
            @if($tanggalMulai || $tanggalSelesai)
                <button type="button" wire:click="$set('tanggalMulai', null); $set('tanggalSelesai', null)" class="text-xs text-up-red hover:underline cursor-pointer">
                    Hapus Tanggal
                </button>
            @endif
            <div class="ml-auto flex items-center gap-2 text-up-text-muted text-xs">
                <span>Tampilkan:</span>
                <select wire:model.live="perPage" class="px-2.5 py-1 rounded-lg bg-up-bg-muted border border-up-border text-xs text-up-text">
                    <option value="15">15</option>
                    <option value="25">25</option>
                    <option value="50">50</option>
                    <option value="100">100</option>
                </select>
            </div>
        </div>
    </div>

    {{-- Tabel Histori Pengadaan --}}
    <x-ui.data-table>
        <x-slot:thead>
            <tr>
                <th class="py-3 px-3.5">Waktu &amp; Dokumen</th>
                <th class="py-3 px-3">Supplier</th>
                <th class="py-3 px-3.5">Part / Produk</th>
                <th class="py-3 px-3 text-right">Qty Beli</th>
                <th class="py-3 px-3 text-right">Harga Beli</th>
                <th class="py-3 px-3 text-right">Subtotal</th>
                <th class="py-3 px-3 text-center">Status</th>
                <th class="py-3 px-3.5 text-center">Aksi</th>
            </tr>
        </x-slot:thead>

        @forelse($items as $row)
            @php
                $po = $row->purchaseOrder;
                $prod = $row->produk;
            @endphp
            <tr wire:key="hist-row-{{ $row->id }}" class="hover:bg-up-bg-hover/60 transition-[background-color] duration-150 text-xs">
                <td class="py-3 px-3.5 whitespace-nowrap">
                    <button type="button" wire:click="bukaDetailPo({{ $row->purchase_order_id }})" class="font-mono font-bold text-up-text hover:text-up-primary hover:underline cursor-pointer">
                        {{ $po?->no_po ?? '-' }}
                    </button>
                    <div class="text-[11px] text-up-text-muted font-mono mt-0.5">
                        {{ $po?->created_at ? $po->created_at->format('d/m/Y H:i') : '-' }}
                    </div>
                    @if($po?->grn)
                        <span class="inline-block mt-1 px-1.5 py-0.5 rounded text-[11px] font-mono font-semibold bg-up-primary/10 text-up-primary">
                            GRN: {{ $po->grn->no_grn }}
                        </span>
                    @endif
                </td>
                <td class="py-3 px-3">
                    <div class="font-semibold text-up-text">{{ $po?->supplier?->nama ?? 'Umum' }}</div>
                    <div class="text-[11px] text-up-text-muted">Gdg: {{ $po?->gudangTujuan?->nama ?? '-' }}</div>
                </td>
                <td class="py-3 px-3.5 max-w-xs">
                    <div class="font-bold text-up-text line-clamp-2">{{ $prod?->nama ?? ('Produk #' . $row->produk_id) }}</div>
                    @if($prod?->sku)
                        <span class="text-[11px] text-up-text-muted font-mono">SKU: {{ $prod->sku }}</span>
                    @endif
                </td>
                <td class="py-3 px-3 text-right tabular-nums whitespace-nowrap">
                    <span class="font-bold text-up-text">{{ number_format($row->jumlah) }}</span>
                    <span class="text-[11px] text-up-text-muted">{{ $row->satuan ?: ($prod?->satuan ?: 'pcs') }}</span>
                </td>
                <td class="py-3 px-3 text-right tabular-nums whitespace-nowrap">
                    <div class="font-bold text-up-mint">Rp {{ number_format($row->harga_beli, 0, ',', '.') }}</div>
                    @if(($row->tren_harga ?? '') === 'naik')
                        <div class="text-[11px] text-up-red font-semibold">+{{ number_format($row->persen_perubahan, 1) }}%</div>
                    @elseif(($row->tren_harga ?? '') === 'turun')
                        <div class="text-[11px] text-up-mint font-semibold">{{ number_format($row->persen_perubahan, 1) }}%</div>
                    @endif
                </td>
                <td class="py-3 px-3 text-right font-bold text-up-text tabular-nums whitespace-nowrap">
                    Rp {{ number_format($row->subtotal, 0, ',', '.') }}
                </td>
                <td class="py-3 px-3 text-center">
                    <div class="inline-flex flex-col items-center gap-1">
                        <x-ui.badge :status="str_replace('_', '-', $po?->status ?? 'draft')" size="xs" />
                        @if($po?->grn)
                            <span class="px-2 py-0.5 rounded text-[11px] font-bold bg-up-mint/15 text-up-mint">
                                GRN: {{ strtoupper($po->grn->status) }}
                            </span>
                        @endif
                    </div>
                </td>
                <td class="py-3 px-3.5 text-center whitespace-nowrap">
                    <button
                        type="button"
                        wire:click="bukaDetailProduk({{ $row->produk_id }}, '{{ addslashes($prod?->nama ?? '') }}')"
                        class="min-h-[34px] px-3 py-1 rounded-lg bg-up-primary/10 hover:bg-up-primary/20 text-up-primary border border-up-primary/20 text-xs font-bold cursor-pointer"
                    >
                        Histori Part
                    </button>
                </td>
            </tr>
        @empty
            <tr>
                <td colspan="8" class="py-12 text-center">
                    <x-ui.empty-state title="Tidak Ada Data Pengadaan" description="Tidak ditemukan riwayat pengadaan sesuai filter." />
                </td>
            </tr>
        @endforelse

        <x-slot:mobileCards>
            <div class="space-y-2.5 p-3">
                @forelse($items as $row)
                    @php
                        $po = $row->purchaseOrder;
                        $prod = $row->produk;
                    @endphp
                    <div wire:key="hist-mob-{{ $row->id }}" class="rounded-xl bg-up-bg-muted border border-up-border p-3.5 space-y-2.5">
                        <div class="flex items-start justify-between gap-2">
                            <div class="min-w-0">
                                <button type="button" wire:click="bukaDetailPo({{ $row->purchase_order_id }})" class="font-mono font-bold text-xs text-up-primary hover:underline cursor-pointer">
                                    {{ $po?->no_po ?? '-' }}
                                </button>
                                <h4 class="font-bold text-sm text-up-text line-clamp-2 mt-0.5">{{ $prod?->nama ?? ('Produk #' . $row->produk_id) }}</h4>
                                <p class="text-[11px] text-up-text-muted">{{ $po?->supplier?->nama ?? 'Umum' }}</p>
                            </div>
                            <x-ui.badge :status="str_replace('_', '-', $po?->status ?? 'draft')" size="xs" />
                        </div>

                        <div class="grid grid-cols-2 gap-2 pt-2 border-t border-up-border text-xs tabular-nums">
                            <div>
                                <span class="text-[11px] text-up-text-muted block">Qty × Harga</span>
                                <span class="font-bold text-up-text">{{ number_format($row->jumlah) }} × Rp {{ number_format($row->harga_beli, 0, ',', '.') }}</span>
                            </div>
                            <div class="text-right">
                                <span class="text-[11px] text-up-text-muted block">Subtotal</span>
                                <span class="font-bold text-up-mint">Rp {{ number_format($row->subtotal, 0, ',', '.') }}</span>
                            </div>
                        </div>

                        <button
                            type="button"
                            wire:click="bukaDetailProduk({{ $row->produk_id }}, '{{ addslashes($prod?->nama ?? '') }}')"
                            class="w-full min-h-[44px] rounded-xl bg-up-primary/10 text-up-primary border border-up-primary/20 text-xs font-bold cursor-pointer"
                        >
                            Histori Part
                        </button>
                    </div>
                @empty
                    <x-ui.empty-state title="Tidak Ada Data" description="Belum ada riwayat pengadaan." />
                @endforelse
            </div>
        </x-slot:mobileCards>
    </x-ui.data-table>

    @if($items->hasPages())
        <div>{{ $items->links() }}</div>
    @endif

    {{-- MODAL: HISTORI PEMBELIAN PRODUK --}}
    @if($showProdukModal)
        <x-ui.modal wire:model.live="showProdukModal" title="Histori Pengadaan: {{ $detailProdukNama }}" subtitle="Moving average dan fluktuasi harga beli supplier" maxWidth="4xl">
            <div class="space-y-4">
                <div class="grid grid-cols-2 sm:grid-cols-5 gap-2.5 text-xs tabular-nums">
                    <div class="p-3 rounded-xl bg-up-bg-muted border border-up-border">
                        <span class="text-[11px] text-up-text-muted block">Harga Terakhir</span>
                        <strong class="text-sm text-up-text">Rp {{ number_format($historiStatistik['harga_terakhir'] ?? 0, 0, ',', '.') }}</strong>
                    </div>
                    <div class="p-3 rounded-xl bg-up-bg-muted border border-up-border">
                        <span class="text-[11px] text-up-mint block">Rata-rata PO</span>
                        <strong class="text-sm text-up-mint">Rp {{ number_format($historiStatistik['harga_rata_rata'] ?? 0, 0, ',', '.') }}</strong>
                    </div>
                    <div class="p-3 rounded-xl bg-up-bg-muted border border-up-border">
                        <span class="text-[11px] text-up-text-muted block">Total Qty Dibeli</span>
                        <strong class="text-sm text-up-text">{{ number_format($historiStatistik['total_qty'] ?? 0) }} unit</strong>
                    </div>
                    <div class="p-3 rounded-xl bg-up-bg-muted border border-up-border">
                        <span class="text-[11px] text-up-red block">Total Retur</span>
                        <strong class="text-sm text-up-red">{{ number_format($historiStatistik['total_retur_qty'] ?? 0) }} unit</strong>
                    </div>
                    <div class="p-3 rounded-xl bg-up-bg-muted border border-up-border col-span-2 sm:col-span-1">
                        <span class="text-[11px] text-up-primary block">Net Pengadaan</span>
                        <strong class="text-sm text-up-primary">{{ number_format($historiStatistik['net_pengadaan_qty'] ?? 0) }} unit</strong>
                    </div>
                </div>

                <div class="rounded-xl border border-up-border overflow-x-auto max-h-[45vh]">
                    <table class="w-full text-left text-xs">
                        <thead class="sticky top-0 bg-up-bg-muted border-b border-up-border text-up-text-muted text-[11px] font-semibold">
                            <tr>
                                <th class="py-2.5 px-3">Tanggal</th>
                                <th class="py-2.5 px-3">No. PO</th>
                                <th class="py-2.5 px-3">Supplier</th>
                                <th class="py-2.5 px-3 text-right">Qty</th>
                                <th class="py-2.5 px-3 text-right">Harga Beli</th>
                                <th class="py-2.5 px-3 text-right">Subtotal</th>
                                <th class="py-2.5 px-3 text-center">Status</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-up-border">
                            @forelse($historiProdukData as $h)
                                <tr>
                                    <td class="py-2.5 px-3 text-up-text-muted font-mono">{{ $h['tanggal'] }}</td>
                                    <td class="py-2.5 px-3 font-mono font-bold text-up-text">{{ $h['no_po'] }}</td>
                                    <td class="py-2.5 px-3 text-up-text">{{ $h['supplier_nama'] }}</td>
                                    <td class="py-2.5 px-3 text-right font-bold tabular-nums text-up-text">{{ number_format($h['jumlah']) }}</td>
                                    <td class="py-2.5 px-3 text-right tabular-nums font-bold text-up-mint">Rp {{ number_format($h['harga_beli'], 0, ',', '.') }}</td>
                                    <td class="py-2.5 px-3 text-right tabular-nums text-up-text">Rp {{ number_format($h['subtotal'], 0, ',', '.') }}</td>
                                    <td class="py-2.5 px-3 text-center"><x-ui.badge :status="str_replace('_', '-', $h['status'])" size="xs" /></td>
                                </tr>
                            @empty
                                <tr><td colspan="7" class="py-8 text-center text-up-text-muted">Belum ada riwayat pembelian PO untuk produk ini.</td></tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>

            <x-slot:footer>
                <button type="button" wire:click="tutupDetailProduk" class="min-h-[44px] px-5 py-2 rounded-xl bg-up-bg-muted border border-up-border text-up-text font-bold text-xs cursor-pointer">
                    Tutup
                </button>
            </x-slot:footer>
        </x-ui.modal>
    @endif

    {{-- MODAL: DETAIL PURCHASE ORDER --}}
    @if($showPoModal && $poDetail)
        <x-ui.modal wire:model.live="showPoModal" title="{{ $poDetail->no_po }}" subtitle="Supplier: {{ $poDetail->supplier?->nama ?? '-' }} · Gudang: {{ $poDetail->gudangTujuan?->nama ?? '-' }}" maxWidth="3xl">
            <div class="space-y-4">
                <div class="grid grid-cols-2 sm:grid-cols-4 gap-3 text-xs">
                    <div class="p-3 rounded-xl bg-up-bg-muted border border-up-border">
                        <span class="text-[11px] text-up-text-muted block">Total PO</span>
                        <strong class="text-sm text-up-text tabular-nums">Rp {{ number_format($poDetail->total, 0, ',', '.') }}</strong>
                    </div>
                    <div class="p-3 rounded-xl bg-up-bg-muted border border-up-border">
                        <span class="text-[11px] text-up-text-muted block">Metode Bayar</span>
                        <strong class="text-sm text-up-text uppercase font-mono">{{ $poDetail->metode_bayar }}</strong>
                    </div>
                    <div class="p-3 rounded-xl bg-up-bg-muted border border-up-border">
                        <span class="text-[11px] text-up-text-muted block">Pembayaran</span>
                        <strong class="text-sm {{ $poDetail->sisa <= 0 ? 'text-up-mint' : 'text-up-amber' }} tabular-nums">
                            {{ $poDetail->sisa <= 0 ? 'Lunas' : 'Sisa Rp ' . number_format($poDetail->sisa, 0, ',', '.') }}
                        </strong>
                    </div>
                    <div class="p-3 rounded-xl bg-up-bg-muted border border-up-border">
                        <span class="text-[11px] text-up-text-muted block">GRN</span>
                        <strong class="text-sm text-up-text font-mono">{{ $poDetail->grn ? $poDetail->grn->no_grn : 'Belum GRN' }}</strong>
                    </div>
                </div>

                <div class="rounded-xl border border-up-border overflow-x-auto">
                    <table class="w-full text-left text-xs">
                        <thead class="bg-up-bg-muted text-up-text-muted text-[11px] font-semibold border-b border-up-border">
                            <tr>
                                <th class="py-2.5 px-3">Produk</th>
                                <th class="py-2.5 px-3 text-right">Qty</th>
                                <th class="py-2.5 px-3 text-right">Harga Beli</th>
                                <th class="py-2.5 px-3 text-right">Subtotal</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-up-border">
                            @foreach($poDetail->items as $item)
                                <tr>
                                    <td class="py-2.5 px-3 font-semibold text-up-text">{{ $item->produk?->nama ?? ('Produk #' . $item->produk_id) }}</td>
                                    <td class="py-2.5 px-3 text-right tabular-nums text-up-text-secondary">{{ number_format($item->jumlah) }} {{ $item->satuan ?: ($item->produk?->satuan ?: 'pcs') }}</td>
                                    <td class="py-2.5 px-3 text-right tabular-nums font-bold text-up-mint">Rp {{ number_format($item->harga_beli, 0, ',', '.') }}</td>
                                    <td class="py-2.5 px-3 text-right tabular-nums font-bold text-up-text">Rp {{ number_format($item->subtotal, 0, ',', '.') }}</td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            </div>

            <x-slot:footer>
                <button type="button" wire:click="tutupDetailPo" class="min-h-[44px] px-5 py-2 rounded-xl bg-up-bg-muted border border-up-border text-up-text font-bold text-xs cursor-pointer">
                    Tutup
                </button>
            </x-slot:footer>
        </x-ui.modal>
    @endif
</div>
