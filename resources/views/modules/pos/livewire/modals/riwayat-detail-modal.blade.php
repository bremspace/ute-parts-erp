@if($showDetailModal && $selectedDetail)
    <div
        class="fixed inset-0 z-50 flex items-end sm:items-center justify-center bg-slate-950/75 p-0 sm:p-4"
        role="dialog"
        aria-modal="true"
        aria-labelledby="riwayat-detail-title"
    >
        <div class="w-full max-w-2xl bg-up-bg-surface border border-up-border rounded-t-3xl sm:rounded-2xl relative max-h-[92dvh] sm:max-h-[85dvh] flex flex-col shadow-2xl overflow-hidden">
            {{-- Mobile sheet handle --}}
            <div class="sm:hidden flex justify-center pt-2.5 pb-1 shrink-0" aria-hidden="true">
                <div class="w-10 h-1 rounded-full bg-up-border"></div>
            </div>

            {{-- Header --}}
            <div class="flex items-center justify-between px-5 sm:px-6 pt-3 sm:pt-5 pb-3.5 border-b border-up-border gap-3 shrink-0">
                <div class="min-w-0">
                    @if($selectedDetail['tipe'] === 'pos' || $selectedDetail['tipe'] === 'online')
                        <div class="flex items-center gap-2 flex-wrap">
                            @if($selectedDetail['tipe'] === 'online')
                                <span class="px-2 py-0.5 rounded bg-indigo-500/12 text-indigo-700 dark:text-indigo-300 font-bold text-[11px] uppercase">
                                    Pesanan Online ({{ $selectedDetail['sumber'] === 'marketplace' ? 'Web Ute' : $selectedDetail['sumber'] }})
                                </span>
                            @else
                                <span class="px-2 py-0.5 rounded bg-up-primary/15 text-up-primary font-bold text-[11px] uppercase">Kasir POS</span>
                            @endif
                            <h3 id="riwayat-detail-title" class="text-base font-bold text-up-text truncate">Detail Transaksi {{ $selectedDetail['no_transaksi'] }}</h3>
                        </div>
                        <p class="text-xs text-up-text-muted mt-0.5">{{ $selectedDetail['tanggal'] }} · {{ $selectedDetail['tipe'] === 'online' ? 'Operator' : 'Kasir' }}: {{ $selectedDetail['kasir'] }}</p>
                    @elseif($selectedDetail['tipe'] === 'servis')
                        <div class="flex items-center gap-2 flex-wrap">
                            <span class="px-2 py-0.5 rounded bg-teal-500/12 text-teal-700 dark:text-teal-300 font-bold text-[11px] uppercase">Rekap Servis</span>
                            <h3 id="riwayat-detail-title" class="text-base font-bold text-up-text truncate">Rincian Transaksi Servis {{ $selectedDetail['no_tiket'] }}</h3>
                        </div>
                        <p class="text-xs text-up-text-muted mt-0.5">Selesai: {{ $selectedDetail['tanggal_selesai'] }} · Teknisi: {{ $selectedDetail['teknisi'] }}</p>
                    @elseif($selectedDetail['tipe'] === 'mutasi')
                        <div class="flex items-center gap-2 flex-wrap">
                            <span class="px-2 py-0.5 rounded {{ $selectedDetail['jenis'] === 'masuk' ? 'bg-emerald-500/12 text-emerald-700 dark:text-emerald-400' : 'bg-rose-500/12 text-rose-700 dark:text-rose-400' }} font-bold text-[11px] uppercase">
                                Mutasi Kas {{ ucfirst($selectedDetail['jenis']) }}
                            </span>
                            <h3 id="riwayat-detail-title" class="text-base font-bold text-up-text truncate">{{ $selectedDetail['no_jurnal'] }}</h3>
                        </div>
                        <p class="text-xs text-up-text-muted mt-0.5">{{ $selectedDetail['tanggal'] }} · Operator: {{ $selectedDetail['operator'] }}</p>
                    @elseif($selectedDetail['tipe'] === 'retur')
                        <div class="flex items-center gap-2 flex-wrap">
                            <span class="px-2 py-0.5 rounded bg-amber-500/12 text-amber-700 dark:text-amber-300 font-bold text-[11px] uppercase">
                                ↩ Retur Penjualan
                            </span>
                            <h3 id="riwayat-detail-title" class="text-base font-bold text-up-text truncate">Detail Retur {{ $selectedDetail['no_return'] }}</h3>
                        </div>
                        <p class="text-xs text-up-text-muted mt-0.5">{{ $selectedDetail['tanggal'] }} · Ref Trx: {{ $selectedDetail['no_transaksi'] }} · Operator: {{ $selectedDetail['operator'] }}</p>
                    @elseif($selectedDetail['tipe'] === 'pembelian')
                        <div class="flex items-center gap-2 flex-wrap">
                            <span class="px-2 py-0.5 rounded bg-sky-500/12 text-sky-700 dark:text-sky-300 font-bold text-[11px] uppercase">Pembelian (PO)</span>
                            <h3 id="riwayat-detail-title" class="text-base font-bold text-up-text truncate">Detail PO {{ $selectedDetail['no_po'] }}</h3>
                        </div>
                        <p class="text-xs text-up-text-muted mt-0.5">{{ $selectedDetail['tanggal'] }} · Supplier: {{ $selectedDetail['supplier'] }}</p>
                    @elseif($selectedDetail['tipe'] === 'retur_pembelian')
                        <div class="flex items-center gap-2 flex-wrap">
                            <span class="px-2 py-0.5 rounded bg-sky-500/12 text-sky-700 dark:text-sky-300 font-bold text-[11px] uppercase">↩ Retur Pembelian</span>
                            <h3 id="riwayat-detail-title" class="text-base font-bold text-up-text truncate">Detail Retur {{ $selectedDetail['no_return'] }}</h3>
                        </div>
                        <p class="text-xs text-up-text-muted mt-0.5">{{ $selectedDetail['tanggal'] }} · PO: {{ $selectedDetail['no_po'] }} · Operator: {{ $selectedDetail['operator'] }}</p>
                    @endif
                </div>
                <button
                    type="button"
                    wire:click="tutupDetailModal"
                    class="min-w-[44px] min-h-[44px] flex items-center justify-center text-up-text-muted hover:text-up-text cursor-pointer rounded-xl hover:bg-up-bg-muted shrink-0 transition-colors"
                    aria-label="Tutup modal"
                >
                    <svg class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.75" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12"/></svg>
                </button>
            </div>

            {{-- Body --}}
            <div class="overflow-y-auto flex-1 px-5 sm:px-6 py-4 space-y-4">
                @if($selectedDetail['tipe'] === 'pos' || $selectedDetail['tipe'] === 'online')
                    @if(!empty($selectedDetail['void']))
                        <div class="p-3.5 rounded-xl border border-rose-500/30 bg-rose-500/[0.08] text-xs space-y-1">
                            <div class="font-bold flex items-center gap-2 text-rose-700 dark:text-rose-400 text-sm">
                                <span class="w-2 h-2 rounded-full bg-rose-500 shrink-0"></span>
                                <span>TRANSAKSI TELAH DI-VOID</span>
                            </div>
                            <p class="text-up-text-secondary text-[11px] leading-relaxed">
                                Dibatalkan oleh <strong class="text-up-text">{{ $selectedDetail['void']['oleh'] }}</strong> pada <span class="tabular-nums font-mono text-up-text">{{ $selectedDetail['void']['pada'] }}</span>.
                                Seluruh saldo kas, jurnal pembalik, dan pemulihan kuantitas stok produk telah diproses otomatis.
                            </p>
                            <div class="p-2 rounded-lg bg-up-bg-input text-rose-700 dark:text-rose-300 font-mono text-[11px] border border-rose-500/20 mt-1">
                                Alasan: {{ $selectedDetail['void']['alasan'] ?: 'Tidak ada alasan khusus dicatat' }}
                            </div>
                        </div>
                    @endif

                    @if(!empty($selectedDetail['returns']))
                        <div class="p-3.5 rounded-xl border border-amber-500/30 bg-amber-500/[0.08] text-xs space-y-2">
                            <div class="font-bold flex items-center justify-between text-amber-700 dark:text-amber-300">
                                <span>↩ Retur Terkait Transaksi Ini ({{ count($selectedDetail['returns']) }})</span>
                            </div>
                            <div class="space-y-2">
                                @foreach($selectedDetail['returns'] as $ret)
                                    <div class="p-2.5 rounded-lg bg-up-bg-surface border border-up-border-subtle flex flex-col sm:flex-row sm:items-center justify-between gap-2">
                                        <div>
                                            <div class="font-mono font-bold text-up-text text-xs">{{ $ret['no_return'] }}</div>
                                            <div class="text-[11px] text-up-text-muted mt-0.5">
                                                Tanggal: {{ $ret['tanggal'] }} · Tipe: <span class="uppercase font-semibold text-up-text-secondary">{{ str_replace('_', ' ', $ret['tipe_penyelesaian']) }}</span> · Alasan: {{ $ret['alasan'] }}
                                            </div>
                                        </div>
                                        <div class="flex items-center gap-2 self-end sm:self-auto shrink-0">
                                            <span class="font-bold tabular-nums text-amber-700 dark:text-amber-300 text-xs">Rp {{ number_format($ret['jumlah'], 0, ',', '.') }}</span>
                                            <span class="px-1.5 py-0.5 rounded text-[11px] font-bold uppercase {{ $ret['status'] === 'selesai' ? 'bg-emerald-500/15 text-emerald-700 dark:text-emerald-400' : 'bg-amber-500/15 text-amber-700 dark:text-amber-300' }}">{{ $ret['status'] }}</span>
                                            <button type="button" wire:click="lihatDetailRetur({{ $ret['id'] }})" class="min-h-[34px] px-2.5 py-1 rounded bg-amber-500/15 hover:bg-amber-500/25 text-amber-700 dark:text-amber-300 font-bold text-[11px] cursor-pointer transition-colors active:scale-95">
                                                Buka Retur
                                            </button>
                                        </div>
                                    </div>
                                @endforeach
                            </div>
                        </div>
                    @endif

                    <div class="grid grid-cols-2 sm:grid-cols-3 gap-3 p-3.5 rounded-xl bg-up-bg-muted/60 border border-up-border-subtle text-xs">
                        <div>
                            <span class="text-up-text-muted block text-[11px]">Pelanggan</span>
                            <span class="font-semibold text-up-text">{{ $selectedDetail['pelanggan'] }}</span>
                        </div>
                        <div>
                            <span class="text-up-text-muted block text-[11px]">Metode Pembayaran</span>
                            <span class="font-semibold text-up-text uppercase">{{ $selectedDetail['metode_bayar'] ?: 'Online' }}</span>
                        </div>
                        <div>
                            <span class="text-up-text-muted block text-[11px]">Status Transaksi</span>
                            <span class="font-semibold text-emerald-700 dark:text-emerald-400 uppercase">{{ ucfirst(str_replace('_', ' ', $selectedDetail['status'])) }}</span>
                        </div>
                    </div>

                    @if(!empty($selectedDetail['piutang']))
                        <div class="p-3.5 rounded-xl bg-amber-500/10 border border-amber-500/25 text-xs space-y-1.5">
                            <div class="font-bold text-amber-700 dark:text-amber-300 flex items-center justify-between gap-2">
                                <span>Subledger Piutang / Kasbon: {{ $selectedDetail['piutang']['no_piutang'] }}</span>
                                <span class="text-[11px] uppercase font-bold px-2 py-0.5 rounded {{ $selectedDetail['piutang']['status'] === 'lunas' ? 'bg-emerald-500/20 text-emerald-700 dark:text-emerald-400' : 'bg-amber-500/20 text-amber-700 dark:text-amber-300' }}">
                                    {{ strtoupper(str_replace('_', ' ', $selectedDetail['piutang']['status'])) }}
                                </span>
                            </div>
                            <div class="grid grid-cols-1 sm:grid-cols-3 gap-2 text-up-text-secondary pt-1">
                                <div>Total Piutang: <span class="font-bold text-up-text tabular-nums">Rp {{ number_format($selectedDetail['piutang']['jumlah'], 0, ',', '.') }}</span></div>
                                <div>Sudah Dibayar: <span class="font-bold text-emerald-700 dark:text-emerald-400 tabular-nums">Rp {{ number_format($selectedDetail['piutang']['jumlah_dibayar'], 0, ',', '.') }}</span></div>
                                <div>Sisa Tagihan: <span class="font-bold text-amber-700 dark:text-amber-300 tabular-nums">Rp {{ number_format($selectedDetail['piutang']['sisa'], 0, ',', '.') }}</span></div>
                            </div>
                            @if(!empty($selectedDetail['piutang']['jatuh_tempo']))
                                <div class="text-[11px] text-up-text-muted">Jatuh Tempo: <span class="font-semibold text-up-text">{{ $selectedDetail['piutang']['jatuh_tempo'] }}</span></div>
                            @endif
                        </div>
                    @endif

                    @if(!empty($selectedDetail['pengiriman']))
                        <div class="p-3.5 rounded-xl bg-indigo-500/10 border border-indigo-500/25 text-xs space-y-1">
                            <div class="font-bold text-indigo-700 dark:text-indigo-300 flex items-center justify-between gap-2">
                                <span>Ekspedisi / Kurir: {{ $selectedDetail['pengiriman']['kurir'] }} ({{ $selectedDetail['pengiriman']['layanan'] ?? 'Reguler' }})</span>
                                <span class="text-[11px] uppercase font-mono px-1.5 py-0.5 rounded bg-indigo-500/15 text-indigo-700 dark:text-indigo-200">{{ $selectedDetail['pengiriman']['status'] ?? 'pending' }}</span>
                            </div>
                            <div class="text-up-text-secondary">
                                No. Resi: <span class="font-mono font-bold text-up-text">{{ $selectedDetail['pengiriman']['no_resi'] ?? 'Belum ada resi' }}</span>
                            </div>
                            <div class="text-up-text-secondary text-[11px]">
                                Penerima: {{ $selectedDetail['pengiriman']['nama_penerima'] }} ({{ $selectedDetail['pengiriman']['telepon_tujuan'] ?? '-' }}) · {{ $selectedDetail['pengiriman']['alamat_tujuan'] }}
                            </div>
                        </div>
                    @endif

                    <div>
                        <h4 class="text-xs font-semibold text-up-text-secondary mb-2">Item Belanja:</h4>
                        <div class="rounded-xl border border-up-border overflow-x-auto">
                            <table class="w-full text-left text-xs min-w-[440px]">
                                <thead>
                                    <tr class="border-b border-up-border text-up-text-muted text-[11px] bg-up-bg-muted/60">
                                        <th class="py-2 px-3 font-semibold">Barang</th>
                                        <th class="py-2 px-3 font-semibold text-center">Qty</th>
                                        <th class="py-2 px-3 font-semibold text-right">Harga</th>
                                        <th class="py-2 px-3 font-semibold text-right">Subtotal</th>
                                    </tr>
                                </thead>
                                <tbody class="divide-y divide-up-border-subtle">
                                    @foreach($selectedDetail['items'] as $it)
                                        <tr>
                                            <td class="py-2 px-3 text-up-text font-medium">
                                                {{ $it['nama'] }}
                                                <span class="block text-[11px] text-up-text-muted font-mono">{{ $it['sku'] }}</span>
                                            </td>
                                            <td class="py-2 px-3 text-center text-up-text tabular-nums">
                                                {{ $it['qty'] }}
                                                @if(($it['satuan'] ?? 'pcs') !== 'pcs')
                                                    <span class="block text-[11px] text-up-text-muted">{{ $it['satuan'] }} (×{{ (int) ($it['konversi'] ?? 1) }})</span>
                                                @endif
                                            </td>
                                            <td class="py-2 px-3 text-right text-up-text-secondary tabular-nums">Rp {{ number_format($it['harga'], 0, ',', '.') }}</td>
                                            <td class="py-2 px-3 text-right text-up-text font-bold tabular-nums">Rp {{ number_format($it['subtotal'], 0, ',', '.') }}</td>
                                        </tr>
                                    @endforeach
                                </tbody>
                            </table>
                        </div>
                    </div>

                    <div class="p-3.5 rounded-xl bg-up-bg-muted/60 border border-up-border-subtle space-y-1.5 text-xs">
                        <div class="flex justify-between text-up-text-secondary">
                            <span>Subtotal</span>
                            <span class="tabular-nums text-up-text">Rp {{ number_format($selectedDetail['subtotal'], 0, ',', '.') }}</span>
                        </div>
                        @if(!empty($selectedDetail['diskon_partai']) && (float)$selectedDetail['diskon_partai'] > 0)
                            <div class="flex justify-between text-emerald-700 dark:text-emerald-400">
                                <span>Diskon Partai (Member)</span>
                                <span class="tabular-nums">- Rp {{ number_format($selectedDetail['diskon_partai'], 0, ',', '.') }}</span>
                            </div>
                        @endif
                        @if(!empty($selectedDetail['diskon_poin']) && (float)$selectedDetail['diskon_poin'] > 0)
                            <div class="flex justify-between text-emerald-700 dark:text-emerald-400">
                                <span>Tukar Poin</span>
                                <span class="tabular-nums">- Rp {{ number_format($selectedDetail['diskon_poin'], 0, ',', '.') }}</span>
                            </div>
                        @endif
                        @if($selectedDetail['diskon'] > 0)
                            <div class="flex justify-between text-amber-700 dark:text-amber-300">
                                <span>Diskon Kasir</span>
                                <span class="tabular-nums">- Rp {{ number_format($selectedDetail['diskon'], 0, ',', '.') }}</span>
                            </div>
                        @endif
                        @if($selectedDetail['pajak'] > 0)
                            <div class="flex justify-between text-up-text-secondary">
                                <span>PPN</span>
                                <span class="tabular-nums text-up-text">Rp {{ number_format($selectedDetail['pajak'], 0, ',', '.') }}</span>
                            </div>
                        @endif
                        <div class="flex justify-between text-sm font-bold text-up-text pt-2 border-t border-up-border">
                            <span>Total Akhir</span>
                            <span class="tabular-nums text-emerald-600 dark:text-emerald-400">Rp {{ number_format($selectedDetail['total'], 0, ',', '.') }}</span>
                        </div>
                        <div class="flex justify-between text-up-text-secondary text-[11px] pt-1">
                            <span>Jumlah Bayar (Kembalian)</span>
                            <span class="tabular-nums text-up-text font-medium">Rp {{ number_format($selectedDetail['bayar'], 0, ',', '.') }} (Rp {{ number_format($selectedDetail['kembalian'], 0, ',', '.') }})</span>
                        </div>
                    </div>

                @elseif($selectedDetail['tipe'] === 'servis')
                    <div class="grid grid-cols-2 sm:grid-cols-3 gap-3 p-3.5 rounded-xl bg-up-bg-muted/60 border border-up-border-subtle text-xs">
                        <div>
                            <span class="text-up-text-muted block text-[11px]">Pelanggan</span>
                            <span class="font-semibold text-up-text">{{ $selectedDetail['pelanggan'] }}</span>
                            <span class="text-[11px] text-up-text-muted block font-mono">{{ $selectedDetail['telepon'] }}</span>
                        </div>
                        <div>
                            <span class="text-up-text-muted block text-[11px]">Perangkat Gadget</span>
                            <span class="font-semibold text-teal-700 dark:text-teal-400">{{ $selectedDetail['perangkat'] }}</span>
                        </div>
                        <div>
                            <span class="text-up-text-muted block text-[11px]">Status Pembayaran</span>
                            <span class="px-2 py-0.5 rounded text-[11px] font-bold uppercase inline-block mt-0.5 {{ $selectedDetail['status_pembayaran'] === 'lunas' ? 'bg-emerald-500/15 text-emerald-700 dark:text-emerald-400' : 'bg-amber-500/15 text-amber-700 dark:text-amber-300' }}">
                                {{ $selectedDetail['status_pembayaran'] }}
                            </span>
                        </div>
                        <div>
                            <span class="text-up-text-muted block text-[11px]">Teknisi Penanggung Jawab</span>
                            <span class="font-medium text-up-text">{{ $selectedDetail['teknisi'] }}</span>
                        </div>
                        <div>
                            <span class="text-up-text-muted block text-[11px]">Metode Pembayaran</span>
                            <span class="font-semibold text-up-text uppercase">{{ $selectedDetail['metode_bayar'] }}</span>
                        </div>
                        <div>
                            <span class="text-up-text-muted block text-[11px]">No Jurnal Pelunasan</span>
                            <span class="font-mono text-up-text-secondary text-[11px]">{{ $selectedDetail['no_jurnal'] }}</span>
                        </div>
                    </div>

                    <div>
                        <h4 class="text-xs font-semibold text-up-text-secondary mb-2">Rincian Jasa & Sparepart Terpakai:</h4>
                        <div class="rounded-xl border border-up-border overflow-x-auto">
                            <table class="w-full text-left text-xs min-w-[460px]">
                                <thead>
                                    <tr class="border-b border-up-border text-up-text-muted text-[11px] bg-up-bg-muted/60">
                                        <th class="py-2 px-3 font-semibold">Tipe</th>
                                        <th class="py-2 px-3 font-semibold">Item / Uraian</th>
                                        <th class="py-2 px-3 font-semibold text-center">Qty</th>
                                        <th class="py-2 px-3 font-semibold text-right">Tarif</th>
                                        <th class="py-2 px-3 font-semibold text-right">Subtotal</th>
                                    </tr>
                                </thead>
                                <tbody class="divide-y divide-up-border-subtle">
                                    @forelse($selectedDetail['items'] as $it)
                                        <tr>
                                            <td class="py-2 px-3">
                                                <span class="px-1.5 py-0.5 rounded text-[11px] font-bold uppercase {{ ($it['tipe'] ?? '') === 'jasa' ? 'bg-teal-500/12 text-teal-700 dark:text-teal-400' : 'bg-up-primary/12 text-up-primary' }}">
                                                    {{ $it['tipe'] ?? 'Part' }}
                                                </span>
                                            </td>
                                            <td class="py-2 px-3 text-up-text font-medium">{{ $it['nama'] }}</td>
                                            <td class="py-2 px-3 text-center text-up-text tabular-nums">{{ $it['qty'] ?? 1 }}</td>
                                            <td class="py-2 px-3 text-right text-up-text-secondary tabular-nums">Rp {{ number_format($it['harga'] ?? 0, 0, ',', '.') }}</td>
                                            <td class="py-2 px-3 text-right text-up-text font-bold tabular-nums">Rp {{ number_format($it['subtotal'] ?? 0, 0, ',', '.') }}</td>
                                        </tr>
                                    @empty
                                        <tr>
                                            <td colspan="5" class="py-4 text-center text-up-text-muted text-xs">Tidak ada rincian item tercatat.</td>
                                        </tr>
                                    @endforelse
                                </tbody>
                            </table>
                        </div>
                    </div>

                    <div class="p-3.5 rounded-xl bg-up-bg-muted/60 border border-up-border-subtle space-y-1.5 text-xs">
                        <div class="flex justify-between text-up-text-secondary">
                            <span>Subtotal Jasa Servis</span>
                            <span class="tabular-nums text-up-text">Rp {{ number_format($selectedDetail['total_jasa'], 0, ',', '.') }}</span>
                        </div>
                        <div class="flex justify-between text-up-text-secondary">
                            <span>Subtotal Sparepart</span>
                            <span class="tabular-nums text-up-text">Rp {{ number_format($selectedDetail['total_part'], 0, ',', '.') }}</span>
                        </div>
                        <div class="flex justify-between text-sm font-bold text-up-text pt-2 border-t border-up-border">
                            <span>Total Tagihan Servis</span>
                            <span class="tabular-nums text-teal-700 dark:text-teal-400 text-base">Rp {{ number_format($selectedDetail['total'], 0, ',', '.') }}</span>
                        </div>
                    </div>

                @elseif($selectedDetail['tipe'] === 'mutasi')
                    <div class="p-4 rounded-xl bg-up-bg-muted/60 border border-up-border-subtle space-y-3 text-xs">
                        <div class="flex justify-between items-center pb-2 border-b border-up-border-subtle">
                            <span class="text-up-text-muted">Nomor Jurnal Mutasi</span>
                            <span class="font-mono font-bold text-up-text">{{ $selectedDetail['no_jurnal'] }}</span>
                        </div>
                        <div class="flex justify-between items-center pb-2 border-b border-up-border-subtle">
                            <span class="text-up-text-muted">Jenis Transaksi</span>
                            <span class="font-bold uppercase {{ $selectedDetail['jenis'] === 'masuk' ? 'text-emerald-600 dark:text-emerald-400' : 'text-rose-600 dark:text-rose-400' }}">
                                {{ $selectedDetail['jenis'] === 'masuk' ? 'Kas Masuk (+)' : 'Kas Keluar (-)' }}
                            </span>
                        </div>
                        <div class="flex justify-between items-center pb-2 border-b border-up-border-subtle">
                            <span class="text-up-text-muted">Nominal</span>
                            <span class="text-base font-bold tabular-nums {{ $selectedDetail['jenis'] === 'masuk' ? 'text-emerald-600 dark:text-emerald-400' : 'text-rose-600 dark:text-rose-400' }}">
                                Rp {{ number_format($selectedDetail['nominal'], 0, ',', '.') }}
                            </span>
                        </div>
                        <div class="flex justify-between items-center pb-2 border-b border-up-border-subtle gap-2">
                            <span class="text-up-text-muted">Akun Lawan COA</span>
                            <span class="font-mono text-up-text text-right">{{ $selectedDetail['akun_kode'] }} - {{ $selectedDetail['akun_nama'] }}</span>
                        </div>
                        <div class="flex justify-between items-center pb-2 border-b border-up-border-subtle">
                            <span class="text-up-text-muted">Operator Kasir</span>
                            <span class="text-up-text font-medium">{{ $selectedDetail['operator'] }}</span>
                        </div>
                        <div>
                            <span class="text-up-text-muted block mb-1">Keterangan / Keperluan:</span>
                            <p class="p-2.5 rounded-lg bg-up-bg-input text-up-text border border-up-border font-mono text-[11px]">
                                {{ $selectedDetail['keterangan'] }}
                            </p>
                        </div>
                    </div>

                @elseif($selectedDetail['tipe'] === 'retur')
                    <div class="grid grid-cols-2 sm:grid-cols-4 gap-3 p-3.5 rounded-xl bg-up-bg-muted/60 border border-up-border-subtle text-xs">
                        <div>
                            <span class="text-up-text-muted block text-[11px]">Pelanggan</span>
                            <span class="font-semibold text-up-text">{{ $selectedDetail['pelanggan'] }}</span>
                        </div>
                        <div>
                            <span class="text-up-text-muted block text-[11px]">Transaksi Asal</span>
                            <span class="font-mono font-bold text-indigo-600 dark:text-indigo-400">{{ $selectedDetail['no_transaksi'] }}</span>
                        </div>
                        <div>
                            <span class="text-up-text-muted block text-[11px]">Penyelesaian</span>
                            <span class="font-semibold text-up-text uppercase">{{ str_replace('_', ' ', $selectedDetail['tipe_penyelesaian']) }}</span>
                            <span class="text-[11px] text-up-text-muted block">({{ $selectedDetail['metode_pengembalian'] ?: 'kas' }})</span>
                        </div>
                        <div>
                            <span class="text-up-text-muted block text-[11px]">Status Retur</span>
                            <span class="px-2 py-0.5 rounded text-[11px] font-bold uppercase inline-block mt-0.5 {{ $selectedDetail['status'] === 'selesai' ? 'bg-emerald-500/15 text-emerald-700 dark:text-emerald-400' : 'bg-amber-500/15 text-amber-700 dark:text-amber-300' }}">
                                {{ $selectedDetail['status'] }}
                            </span>
                        </div>
                    </div>

                    <div class="p-3.5 rounded-xl bg-up-bg-muted/40 border border-up-border-subtle text-xs space-y-1">
                        <div class="text-up-text-muted text-[11px]">Alasan Pengembalian:</div>
                        <div class="text-up-text font-medium">{{ $selectedDetail['alasan'] }}</div>
                        @if(!empty($selectedDetail['catatan_qc']) && $selectedDetail['catatan_qc'] !== '-')
                            <div class="text-up-text-muted text-[11px] pt-1.5 border-t border-up-border-subtle mt-1.5">Catatan QC:</div>
                            <div class="text-up-text-secondary">{{ $selectedDetail['catatan_qc'] }}</div>
                        @endif
                    </div>

                    <div>
                        <h4 class="text-xs font-semibold text-up-text-secondary mb-2">Item Barang yang Diretur:</h4>
                        <div class="rounded-xl border border-up-border overflow-x-auto">
                            <table class="w-full text-left text-xs min-w-[460px]">
                                <thead>
                                    <tr class="border-b border-up-border text-up-text-muted text-[11px] bg-up-bg-muted/60">
                                        <th class="py-2 px-3 font-semibold">Produk</th>
                                        <th class="py-2 px-3 font-semibold text-center">Qty</th>
                                        <th class="py-2 px-3 font-semibold text-center">Kondisi</th>
                                        <th class="py-2 px-3 font-semibold text-right">Harga Retur</th>
                                        <th class="py-2 px-3 font-semibold text-right">Subtotal</th>
                                    </tr>
                                </thead>
                                <tbody class="divide-y divide-up-border-subtle">
                                    @forelse($selectedDetail['items'] as $it)
                                        <tr>
                                            <td class="py-2.5 px-3">
                                                <div class="text-up-text font-medium">{{ $it['nama'] }}</div>
                                                <div class="text-[11px] text-up-text-muted font-mono">{{ $it['sku'] }}</div>
                                                @if(!empty($it['sn']))
                                                    <div class="text-[11px] text-indigo-600 dark:text-indigo-400 font-mono mt-0.5">SN: {{ is_array($it['sn']) ? implode(', ', $it['sn']) : $it['sn'] }}</div>
                                                @endif
                                            </td>
                                            <td class="py-2.5 px-3 text-center text-up-text tabular-nums font-bold">{{ $it['qty'] }}</td>
                                            <td class="py-2.5 px-3 text-center">
                                                <span class="px-1.5 py-0.5 rounded text-[11px] font-bold uppercase {{ $it['kondisi'] === 'bagus' ? 'bg-emerald-500/15 text-emerald-700 dark:text-emerald-400' : 'bg-rose-500/15 text-rose-700 dark:text-rose-400' }}">
                                                    {{ $it['kondisi'] }}
                                                </span>
                                            </td>
                                            <td class="py-2.5 px-3 text-right text-up-text-secondary tabular-nums">Rp {{ number_format($it['harga'], 0, ',', '.') }}</td>
                                            <td class="py-2.5 px-3 text-right text-up-text font-bold tabular-nums">Rp {{ number_format($it['subtotal'], 0, ',', '.') }}</td>
                                        </tr>
                                    @empty
                                        <tr>
                                            <td colspan="5" class="py-4 text-center text-up-text-muted text-xs">Tidak ada item retur tercatat.</td>
                                        </tr>
                                    @endforelse
                                </tbody>
                            </table>
                        </div>
                    </div>

                    @if(!empty($selectedDetail['tukar_transaksi']))
                        <div class="p-3.5 rounded-xl border border-indigo-500/30 bg-indigo-500/[0.08] text-xs space-y-1">
                            <div class="font-bold text-indigo-700 dark:text-indigo-300 flex items-center justify-between gap-2">
                                <span>Transaksi Tukar Barang:</span>
                                <span class="font-mono text-up-text">{{ $selectedDetail['tukar_transaksi']['no_transaksi'] }}</span>
                            </div>
                            <div class="flex flex-col sm:flex-row sm:justify-between text-up-text-secondary text-[11px] pt-1 gap-1">
                                <span>Nilai Belanja Baru: Rp {{ number_format($selectedDetail['tukar_transaksi']['total'], 0, ',', '.') }}</span>
                                <span class="text-up-text font-bold">Selisih Nominal: Rp {{ number_format($selectedDetail['tukar_transaksi']['selisih'], 0, ',', '.') }}</span>
                            </div>
                        </div>
                    @endif

                    <div class="p-3.5 rounded-xl bg-up-bg-muted/60 border border-up-border-subtle space-y-1.5 text-xs">
                        <div class="flex justify-between text-sm font-bold text-up-text">
                            <span>Total Nilai Retur</span>
                            <span class="tabular-nums text-amber-700 dark:text-amber-300 text-base">Rp {{ number_format($selectedDetail['jumlah'], 0, ',', '.') }}</span>
                        </div>
                    </div>

                @elseif($selectedDetail['tipe'] === 'pembelian')
                    <div class="grid grid-cols-2 sm:grid-cols-4 gap-3 p-3.5 rounded-xl bg-up-bg-muted/60 border border-up-border-subtle text-xs">
                        <div>
                            <span class="text-up-text-muted block text-[11px]">Supplier</span>
                            <span class="font-semibold text-up-text">{{ $selectedDetail['supplier'] }}</span>
                            @if(!empty($selectedDetail['supplier_telepon']) && $selectedDetail['supplier_telepon'] !== '-')
                                <span class="text-[11px] text-up-text-muted block font-mono">{{ $selectedDetail['supplier_telepon'] }}</span>
                            @endif
                        </div>
                        <div>
                            <span class="text-up-text-muted block text-[11px]">Gudang Tujuan</span>
                            <span class="font-semibold text-up-text">{{ $selectedDetail['gudang'] }}</span>
                        </div>
                        <div>
                            <span class="text-up-text-muted block text-[11px]">Metode Bayar</span>
                            <span class="font-semibold text-up-text uppercase">{{ $selectedDetail['metode_bayar'] }}</span>
                            @if(!empty($selectedDetail['jatuh_tempo']) && $selectedDetail['jatuh_tempo'] !== '-')
                                <span class="text-[11px] text-up-text-muted block">Tempo: {{ $selectedDetail['jatuh_tempo'] }}</span>
                            @endif
                        </div>
                        <div>
                            <span class="text-up-text-muted block text-[11px]">Status PO</span>
                            <span class="px-2 py-0.5 rounded text-[11px] font-bold uppercase inline-block mt-0.5 {{ $selectedDetail['status'] === 'diterima' ? 'bg-emerald-500/15 text-emerald-700 dark:text-emerald-400' : 'bg-amber-500/15 text-amber-700 dark:text-amber-300' }}">
                                {{ $selectedDetail['status'] }}
                            </span>
                        </div>
                    </div>

                    @if(!empty($selectedDetail['catatan']) && $selectedDetail['catatan'] !== '-')
                        <div class="p-3 rounded-xl bg-up-bg-muted/40 border border-up-border-subtle text-xs space-y-1">
                            <div class="text-up-text-muted text-[11px]">Catatan PO:</div>
                            <div class="text-up-text-secondary">{{ $selectedDetail['catatan'] }}</div>
                        </div>
                    @endif

                    <div>
                        <h4 class="text-xs font-semibold text-up-text-secondary mb-2">Item Barang Purchase Order:</h4>
                        <div class="rounded-xl border border-up-border overflow-x-auto">
                            <table class="w-full text-left text-xs min-w-[560px]">
                                <thead>
                                    <tr class="border-b border-up-border text-up-text-muted text-[11px] bg-up-bg-muted/60 whitespace-nowrap">
                                        <th class="py-2 px-3 font-semibold">Produk</th>
                                        <th class="py-2 px-3 font-semibold text-center">Qty PO</th>
                                        <th class="py-2 px-3 font-semibold text-center">Sudah Retur</th>
                                        <th class="py-2 px-3 font-semibold text-center">Sisa Retur</th>
                                        <th class="py-2 px-3 font-semibold text-center">Stok</th>
                                        <th class="py-2 px-3 font-semibold text-right">Harga Beli</th>
                                        <th class="py-2 px-3 font-semibold text-right">Subtotal</th>
                                    </tr>
                                </thead>
                                <tbody class="divide-y divide-up-border-subtle">
                                    @forelse($selectedDetail['items'] as $it)
                                        <tr>
                                            <td class="py-2.5 px-3">
                                                <div class="text-up-text font-medium">{{ $it['nama'] }}</div>
                                                <div class="text-[11px] text-up-text-muted font-mono">{{ $it['sku'] }}</div>
                                            </td>
                                            <td class="py-2.5 px-3 text-center text-up-text tabular-nums font-bold">{{ $it['qty'] }}</td>
                                            <td class="py-2.5 px-3 text-center text-amber-600 dark:text-amber-400 tabular-nums font-medium">{{ $it['sudah_retur'] }}</td>
                                            <td class="py-2.5 px-3 text-center text-sky-600 dark:text-sky-400 tabular-nums font-bold">{{ $it['sisa_retur'] }}</td>
                                            <td class="py-2.5 px-3 text-center text-up-text-secondary tabular-nums">{{ $it['stok_tersedia'] }}</td>
                                            <td class="py-2.5 px-3 text-right text-up-text-secondary tabular-nums">Rp {{ number_format($it['harga_beli'], 0, ',', '.') }}</td>
                                            <td class="py-2.5 px-3 text-right text-up-text font-bold tabular-nums">Rp {{ number_format($it['subtotal'], 0, ',', '.') }}</td>
                                        </tr>
                                    @empty
                                        <tr>
                                            <td colspan="7" class="py-4 text-center text-up-text-muted text-xs">Tidak ada item dalam PO ini.</td>
                                        </tr>
                                    @endforelse
                                </tbody>
                            </table>
                        </div>
                    </div>

                    @if(!empty($selectedDetail['returns']))
                        <div class="p-3.5 rounded-xl border border-sky-500/30 bg-sky-500/[0.08] text-xs space-y-2">
                            <div class="font-bold text-sky-700 dark:text-sky-300 flex items-center justify-between">
                                <span>↩ Retur Terkait Pembelian Ini ({{ count($selectedDetail['returns']) }})</span>
                            </div>
                            <div class="space-y-1.5 divide-y divide-up-border-subtle">
                                @foreach($selectedDetail['returns'] as $ret)
                                    <div class="pt-1.5 first:pt-0 flex items-center justify-between text-[11px] gap-2">
                                        <div>
                                            <span class="font-mono font-bold text-up-text">{{ $ret['no_return'] }}</span>
                                            <span class="text-up-text-muted ml-1">({{ $ret['tanggal'] }})</span>
                                            <span class="text-up-text-muted block text-[11px]">Alasan: {{ $ret['alasan'] ?? '-' }}</span>
                                        </div>
                                        <div class="text-right">
                                            <span class="font-bold text-amber-700 dark:text-amber-300 tabular-nums">Rp {{ number_format($ret['jumlah'], 0, ',', '.') }}</span>
                                            <span class="block text-[11px] uppercase px-1.5 py-0.5 rounded font-bold {{ $ret['status'] === 'selesai' ? 'bg-emerald-500/15 text-emerald-700 dark:text-emerald-400' : 'bg-amber-500/15 text-amber-700 dark:text-amber-300' }}">{{ $ret['status'] }}</span>
                                        </div>
                                    </div>
                                @endforeach
                            </div>
                        </div>
                    @endif

                    <div class="p-3.5 rounded-xl bg-up-bg-muted/60 border border-up-border-subtle space-y-1.5 text-xs">
                        <div class="flex justify-between text-up-text-secondary">
                            <span>Total Pembelian PO</span>
                            <span class="tabular-nums font-bold text-up-text text-sm">Rp {{ number_format($selectedDetail['total'], 0, ',', '.') }}</span>
                        </div>
                        <div class="flex justify-between text-up-text-secondary">
                            <span>Total Dibayar</span>
                            <span class="tabular-nums text-emerald-600 dark:text-emerald-400">Rp {{ number_format($selectedDetail['total_dibayar'], 0, ',', '.') }}</span>
                        </div>
                        @if($selectedDetail['sisa_utang'] > 0)
                            <div class="flex justify-between text-amber-700 dark:text-amber-300 font-semibold pt-1 border-t border-up-border-subtle">
                                <span>Sisa Utang</span>
                                <span class="tabular-nums">Rp {{ number_format($selectedDetail['sisa_utang'], 0, ',', '.') }}</span>
                            </div>
                        @endif
                    </div>

                @elseif($selectedDetail['tipe'] === 'retur_pembelian')
                    <div class="grid grid-cols-2 sm:grid-cols-4 gap-3 p-3.5 rounded-xl bg-up-bg-muted/60 border border-up-border-subtle text-xs">
                        <div>
                            <span class="text-up-text-muted block text-[11px]">Supplier</span>
                            <span class="font-semibold text-up-text">{{ $selectedDetail['supplier'] }}</span>
                        </div>
                        <div>
                            <span class="text-up-text-muted block text-[11px]">Gudang Asal</span>
                            <span class="font-semibold text-up-text">{{ $selectedDetail['gudang'] }}</span>
                        </div>
                        <div>
                            <span class="text-up-text-muted block text-[11px]">Ref PO Asal</span>
                            <span class="font-mono font-bold text-sky-600 dark:text-sky-400">{{ $selectedDetail['no_po'] }}</span>
                        </div>
                        <div>
                            <span class="text-up-text-muted block text-[11px]">Pengembalian</span>
                            <span class="font-semibold text-up-text uppercase">{{ $selectedDetail['metode_pengembalian'] }}</span>
                            <span class="px-2 py-0.5 rounded text-[11px] font-bold uppercase inline-block mt-0.5 {{ $selectedDetail['status'] === 'selesai' ? 'bg-emerald-500/15 text-emerald-700 dark:text-emerald-400' : 'bg-amber-500/15 text-amber-700 dark:text-amber-300' }}">
                                {{ $selectedDetail['status'] }}
                            </span>
                        </div>
                    </div>

                    <div class="p-3.5 rounded-xl bg-up-bg-muted/40 border border-up-border-subtle text-xs space-y-1">
                        <div class="text-up-text-muted text-[11px]">Alasan Retur Supplier:</div>
                        <div class="text-up-text font-medium">{{ $selectedDetail['alasan'] }}</div>
                    </div>

                    <div>
                        <h4 class="text-xs font-semibold text-up-text-secondary mb-2">Item Barang yang Diretur ke Supplier:</h4>
                        <div class="rounded-xl border border-up-border overflow-x-auto">
                            <table class="w-full text-left text-xs min-w-[440px]">
                                <thead>
                                    <tr class="border-b border-up-border text-up-text-muted text-[11px] bg-up-bg-muted/60">
                                        <th class="py-2 px-3 font-semibold">Produk</th>
                                        <th class="py-2 px-3 font-semibold text-center">Qty</th>
                                        <th class="py-2 px-3 font-semibold text-right">Harga Beli</th>
                                        <th class="py-2 px-3 font-semibold text-right">Subtotal</th>
                                    </tr>
                                </thead>
                                <tbody class="divide-y divide-up-border-subtle">
                                    @forelse($selectedDetail['items'] as $it)
                                        <tr>
                                            <td class="py-2.5 px-3">
                                                <div class="text-up-text font-medium">{{ $it['nama'] }}</div>
                                                <div class="text-[11px] text-up-text-muted font-mono">{{ $it['sku'] }}</div>
                                            </td>
                                            <td class="py-2.5 px-3 text-center text-up-text tabular-nums font-bold">{{ $it['qty'] }}</td>
                                            <td class="py-2.5 px-3 text-right text-up-text-secondary tabular-nums">Rp {{ number_format($it['harga_beli'], 0, ',', '.') }}</td>
                                            <td class="py-2.5 px-3 text-right text-up-text font-bold tabular-nums">Rp {{ number_format($it['subtotal'], 0, ',', '.') }}</td>
                                        </tr>
                                    @empty
                                        <tr>
                                            <td colspan="4" class="py-4 text-center text-up-text-muted text-xs">Tidak ada item retur tercatat.</td>
                                        </tr>
                                    @endforelse
                                </tbody>
                            </table>
                        </div>
                    </div>

                    <div class="p-3.5 rounded-xl bg-up-bg-muted/60 border border-up-border-subtle space-y-1.5 text-xs">
                        <div class="flex justify-between text-sm font-bold text-up-text">
                            <span>Total Nilai Retur Supplier</span>
                            <span class="tabular-nums text-sky-600 dark:text-sky-400 text-base">Rp {{ number_format($selectedDetail['jumlah'], 0, ',', '.') }}</span>
                        </div>
                    </div>
                @endif
            </div>

            {{-- Footer --}}
            <div class="px-5 sm:px-6 pt-3.5 pb-[max(0.875rem,env(safe-area-inset-bottom))] border-t border-up-border bg-up-bg-surface flex flex-col-reverse sm:flex-row justify-between items-stretch sm:items-center gap-2 shrink-0">
                <div class="flex items-center gap-2 flex-wrap">
                    @if($selectedDetail['tipe'] === 'pos' || $selectedDetail['tipe'] === 'online')
                        <button type="button" wire:click="bukaRiwayat('transaksi', {{ $selectedDetail['id'] }})" class="w-full sm:w-auto px-4 py-2.5 rounded-xl bg-up-bg-muted hover:bg-up-bg-hover border border-up-border text-up-text font-bold text-xs cursor-pointer flex items-center justify-center gap-1.5 min-h-[44px] transition-colors active:scale-95" title="Audit / Log Aktivitas Transaksi">
                            Audit Log
                        </button>
                        @if($selectedDetail['tipe'] === 'pos')
                            @if($selectedDetail['status'] === 'selesai')
                                @canany(['pos.view', 'pos.view-own', 'pos.create'])
                                    <a href="/app/pos/retur?no_faktur={{ urlencode($selectedDetail['no_transaksi']) }}" class="w-full sm:w-auto px-4 py-2.5 rounded-xl bg-amber-500/15 hover:bg-amber-500/25 border border-amber-500/30 text-amber-700 dark:text-amber-300 font-bold text-xs cursor-pointer flex items-center justify-center gap-1.5 min-h-[44px] transition-colors active:scale-95" title="Proses Retur / Tukar Barang Konsumen">
                                        ↩ Retur Barang
                                    </a>
                                @endcanany
                                @can('pos.void')
                                    <button type="button" wire:click="bukaVoidModal({{ $selectedDetail['id'] }})" class="w-full sm:w-auto px-4 py-2.5 rounded-xl bg-purple-500/15 hover:bg-purple-500/25 border border-purple-500/30 text-purple-700 dark:text-purple-300 font-bold text-xs cursor-pointer flex items-center justify-center gap-1.5 min-h-[44px] transition-colors active:scale-95" title="Batalkan & Void Transaksi">
                                        <svg class="w-4 h-4 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.75" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M18.364 18.364A9 9 0 005.636 5.636m12.728 12.728A9 9 0 015.636 5.636m12.728 12.728L5.636 5.636"/></svg>
                                        <span>Void Transaksi</span>
                                    </button>
                                @endcan
                            @endif
                            <button type="button" wire:click="cetakUlangStruk('pos', {{ $selectedDetail['id'] }})" class="w-full sm:w-auto px-4 py-2.5 rounded-xl bg-up-primary hover:bg-indigo-600 text-white font-bold text-xs cursor-pointer flex items-center justify-center gap-1.5 shadow-sm min-h-[44px] transition-colors active:scale-95">
                                <svg class="w-4 h-4 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.75" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M17 17h2a2 2 0 002-2v-4a2 2 0 00-2-2H5a2 2 0 00-2 2v4a2 2 0 002 2h2m2 4h6a2 2 0 002-2v-4a2 2 0 00-2-2H9a2 2 0 00-2 2v4a2 2 0 002 2zm8-12V5a2 2 0 00-2-2H9a2 2 0 00-2 2v4h10z"/></svg>
                                <span>Cetak Struk POS</span>
                            </button>
                        @else
                            @if(str_contains(strtolower($selectedDetail['catatan'] ?? ''), 'ambil_ke_toko') && in_array($selectedDetail['status'], ['lunas', 'diproses', 'siap_diambil'], true))
                                <button type="button" wire:click="serahkanPesananPickup({{ $selectedDetail['id'] }})" wire:confirm="Serahkan pesanan pickup ini ke konsumen di toko?" class="w-full sm:w-auto px-4 py-2.5 rounded-xl bg-emerald-600 hover:bg-emerald-700 text-white font-bold text-xs cursor-pointer flex items-center justify-center gap-1.5 shadow-sm min-h-[44px] transition-colors active:scale-95">
                                    Serahkan Barang Pickup
                                </button>
                            @endif
                            @if(!in_array($selectedDetail['status'], ['selesai', 'void', 'batal', 'dibatalkan'], true))
                                <button type="button" wire:click="sinkronkanStatusOnline({{ $selectedDetail['id'] }})" wire:loading.attr="disabled" class="w-full sm:w-auto px-4 py-2.5 rounded-xl bg-indigo-500/15 hover:bg-indigo-500/25 text-indigo-700 dark:text-indigo-300 border border-indigo-500/30 font-bold text-xs cursor-pointer flex items-center justify-center gap-1.5 min-h-[44px] transition-colors active:scale-95">
                                    <svg class="w-4 h-4 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.75" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M4 4v5h.582m15.356 2A8.001 8.001 0 004.582 9m0 0H9m11 11v-5h-.581m0 0a8.003 8.003 0 01-15.357-2m15.357 2H15"/></svg>
                                    <span>Sync Status</span>
                                </button>
                            @endif
                            <button type="button" wire:click="cetakUlangStruk('online', {{ $selectedDetail['id'] }})" class="w-full sm:w-auto px-4 py-2.5 rounded-xl bg-indigo-600 hover:bg-indigo-700 text-white font-bold text-xs cursor-pointer flex items-center justify-center gap-1.5 shadow-sm min-h-[44px] transition-colors active:scale-95">
                                <svg class="w-4 h-4 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.75" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M17 17h2a2 2 0 002-2v-4a2 2 0 00-2-2H5a2 2 0 00-2 2v4a2 2 0 002 2h2m2 4h6a2 2 0 002-2v-4a2 2 0 00-2-2H9a2 2 0 00-2 2v4a2 2 0 002 2zm8-12V5a2 2 0 00-2-2H9a2 2 0 00-2 2v4h10z"/></svg>
                                <span>Cetak Struk Online</span>
                            </button>
                        @endif
                    @elseif($selectedDetail['tipe'] === 'servis')
                        <button type="button" wire:click="bukaRiwayat('servis', {{ $selectedDetail['id'] }})" class="w-full sm:w-auto px-4 py-2.5 rounded-xl bg-up-bg-muted hover:bg-up-bg-hover border border-up-border text-up-text font-bold text-xs cursor-pointer flex items-center justify-center gap-1.5 min-h-[44px] transition-colors active:scale-95" title="Audit / Log Aktivitas Servis">
                            Audit Log
                        </button>
                        <button type="button" wire:click="cetakUlangStruk('servis', {{ $selectedDetail['id'] }})" class="w-full sm:w-auto px-4 py-2.5 rounded-xl bg-teal-600 hover:bg-teal-700 text-white font-bold text-xs cursor-pointer flex items-center justify-center gap-1.5 shadow-sm min-h-[44px] transition-colors active:scale-95">
                            <svg class="w-4 h-4 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.75" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M17 17h2a2 2 0 002-2v-4a2 2 0 00-2-2H5a2 2 0 00-2 2v4a2 2 0 002 2h2m2 4h6a2 2 0 002-2v-4a2 2 0 00-2-2H9a2 2 0 00-2 2v4a2 2 0 002 2zm8-12V5a2 2 0 00-2-2H9a2 2 0 00-2 2v4h10z"/></svg>
                            <span>Cetak Nota Servis</span>
                        </button>
                    @elseif($selectedDetail['tipe'] === 'retur')
                        <button type="button" wire:click="bukaRiwayat('retur_penjualan', {{ $selectedDetail['id'] }})" class="w-full sm:w-auto px-4 py-2.5 rounded-xl bg-up-bg-muted hover:bg-up-bg-hover border border-up-border text-up-text font-bold text-xs cursor-pointer flex items-center justify-center gap-1.5 min-h-[44px] transition-colors active:scale-95" title="Audit / Log Aktivitas Retur">
                            Audit Log Retur
                        </button>
                        <button type="button" wire:click="cetakUlangStruk('retur', {{ $selectedDetail['id'] }})" class="w-full sm:w-auto px-4 py-2.5 rounded-xl bg-amber-600 hover:bg-amber-700 text-white font-bold text-xs cursor-pointer flex items-center justify-center gap-1.5 shadow-sm min-h-[44px] transition-colors active:scale-95">
                            <svg class="w-4 h-4 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.75" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M17 17h2a2 2 0 002-2v-4a2 2 0 00-2-2H5a2 2 0 00-2 2v4a2 2 0 002 2h2m2 4h6a2 2 0 002-2v-4a2 2 0 00-2-2H9a2 2 0 00-2 2v4a2 2 0 002 2zm8-12V5a2 2 0 00-2-2H9a2 2 0 00-2 2v4h10z"/></svg>
                            <span>Cetak Struk Retur</span>
                        </button>
                    @elseif($selectedDetail['tipe'] === 'pembelian')
                        @if(!empty($selectedDetail['returns']))
                            <button type="button" wire:click="bukaRiwayat('po', {{ $selectedDetail['id'] }})" class="w-full sm:w-auto px-4 py-2.5 rounded-xl bg-up-bg-muted hover:bg-up-bg-hover border border-up-border text-up-text font-bold text-xs cursor-pointer flex items-center justify-center gap-1.5 min-h-[44px] transition-colors active:scale-95" title="Audit / Log Aktivitas Pembelian">
                                Audit Log PO
                            </button>
                        @endif
                        @if($selectedDetail['bisa_diretur'] ?? false)
                            <button type="button" wire:click="bukaModalReturPembelian({{ $selectedDetail['id'] }})" class="w-full sm:w-auto px-4 py-2.5 rounded-xl bg-sky-600 hover:bg-sky-700 text-white font-bold text-xs cursor-pointer flex items-center justify-center gap-1.5 shadow-sm min-h-[44px] transition-colors active:scale-95" title="Buat Retur Pembelian ke Supplier">
                                ↩ Buat Retur Pembelian
                            </button>
                        @endif
                    @elseif($selectedDetail['tipe'] === 'retur_pembelian')
                        <button type="button" wire:click="bukaRiwayat('retur_pembelian', {{ $selectedDetail['id'] }})" class="w-full sm:w-auto px-4 py-2.5 rounded-xl bg-up-bg-muted hover:bg-up-bg-hover border border-up-border text-up-text font-bold text-xs cursor-pointer flex items-center justify-center gap-1.5 min-h-[44px] transition-colors active:scale-95" title="Audit / Log Aktivitas Retur Pembelian">
                            Audit Log Retur
                        </button>
                        <button type="button" wire:click="cetakUlangStruk('retur_pembelian', {{ $selectedDetail['id'] }})" class="w-full sm:w-auto px-4 py-2.5 rounded-xl bg-sky-600 hover:bg-sky-700 text-white font-bold text-xs cursor-pointer flex items-center justify-center gap-1.5 shadow-sm min-h-[44px] transition-colors active:scale-95">
                            <svg class="w-4 h-4 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.75" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M17 17h2a2 2 0 002-2v-4a2 2 0 00-2-2H5a2 2 0 00-2 2v4a2 2 0 002 2h2m2 4h6a2 2 0 002-2v-4a2 2 0 00-2-2H9a2 2 0 00-2 2v4a2 2 0 002 2zm8-12V5a2 2 0 00-2-2H9a2 2 0 00-2 2v4h10z"/></svg>
                            <span>Cetak Struk Retur Pembelian</span>
                        </button>
                    @endif
                </div>
                <button type="button" wire:click="tutupDetailModal" class="w-full sm:w-auto px-5 py-2.5 rounded-xl bg-up-bg-muted hover:bg-up-bg-hover border border-up-border text-up-text font-semibold text-xs cursor-pointer transition-colors min-h-[44px] flex items-center justify-center active:scale-95">
                    Tutup
                </button>
            </div>
        </div>
    </div>
@endif
