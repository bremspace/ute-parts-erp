<div class="p-4 sm:p-6 space-y-5">
    <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3">
        <div>
            <div class="flex flex-wrap items-center gap-2">
                <h1 class="text-xl sm:text-2xl font-bold text-ink-900 dark:text-white">Semua Transaksi</h1>
                <span class="px-2.5 py-1 rounded-full text-[10px] font-bold bg-up-amber/15 text-up-amber border border-up-amber/30">HANYA BACA</span>
            </div>
            <p class="text-xs sm:text-sm text-ink-400 mt-1">Gabungan transaksi semua cabang. Tidak mengubah cabang aktif, tidak ada aksi edit/void.</p>
        </div>
        <a href="/app/pos/riwayat" class="inline-flex items-center justify-center px-3.5 py-2.5 rounded-xl bg-white/5 hover:bg-white/10 border border-white/10 text-white text-xs font-bold transition min-h-[44px]">← Kembali ke Riwayat</a>
    </div>

    <div class="glass-panel p-4 rounded-2xl border border-white/10 space-y-3">
        <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-5 gap-2.5">
            <div class="lg:col-span-2">
                <label class="block text-[10px] font-semibold text-ink-400 mb-1">Cari nomor transaksi / pelanggan</label>
                <input type="text" wire:model.live.debounce.300ms="search" placeholder="TRX-... atau nama" class="w-full px-3 py-2.5 rounded-xl glass-input text-xs">
            </div>
            <div>
                <label class="block text-[10px] font-semibold text-ink-400 mb-1">Cabang</label>
                <select wire:model.live="filterCabang" class="w-full px-3 py-2.5 rounded-xl glass-input text-xs">
                    <option value="">Semua cabang</option>
                    @foreach($cabangs as $cb)
                        <option value="{{ $cb->id }}">{{ $cb->kode }} — {{ $cb->nama }}</option>
                    @endforeach
                </select>
            </div>
            <div>
                <label class="block text-[10px] font-semibold text-ink-400 mb-1">Status</label>
                <select wire:model.live="filterStatus" class="w-full px-3 py-2.5 rounded-xl glass-input text-xs">
                    <option value="">Semua status</option>
                    @foreach(['selesai', 'lunas', 'diproses', 'dikirim', 'siap_diambil', 'void', 'batal'] as $st)
                        <option value="{{ $st }}">{{ ucfirst(str_replace('_', ' ', $st)) }}</option>
                    @endforeach
                </select>
            </div>
            <div>
                <label class="block text-[10px] font-semibold text-ink-400 mb-1">Periode</label>
                <div class="flex gap-1.5">
                    <input type="date" wire:model.live="dari" class="w-full px-2 py-2.5 rounded-xl glass-input text-[11px]">
                    <input type="date" wire:model.live="sampai" class="w-full px-2 py-2.5 rounded-xl glass-input text-[11px]">
                </div>
            </div>
        </div>
        <div class="flex flex-wrap items-center gap-2 text-[11px]">
            <span class="px-2.5 py-1 rounded-lg bg-up-primary/10 border border-up-primary/25 text-up-primary font-bold">{{ $transaksi->total() }} transaksi</span>
            <span class="px-2.5 py-1 rounded-lg bg-up-mint/10 border border-up-mint/25 text-up-mint font-bold tabular-nums">Rp {{ number_format($totalNilai, 0, ',', '.') }}</span>
            <span class="px-2.5 py-1 rounded-lg bg-white/5 border border-white/10 text-ink-300">{{ $filterCabangLabel }}</span>
        </div>
    </div>

    <div class="glass-panel rounded-2xl border border-white/10 overflow-hidden">
        <div class="overflow-x-auto">
            <table class="w-full text-left text-[11px]">
                <thead class="bg-white/[0.03] text-ink-400 uppercase tracking-wider text-[10px]">
                    <tr>
                        <th class="px-4 py-3 font-bold">No. Transaksi</th>
                        <th class="px-4 py-3 font-bold">Cabang</th>
                        <th class="px-4 py-3 font-bold">Waktu</th>
                        <th class="px-4 py-3 font-bold">Sumber</th>
                        <th class="px-4 py-3 font-bold">Status</th>
                        <th class="px-4 py-3 font-bold">Kasir</th>
                        <th class="px-4 py-3 font-bold text-right">Total</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-white/5">
                    @forelse($transaksi as $trx)
                        <tr class="hover:bg-white/[0.02]">
                            <td class="px-4 py-3 font-mono font-bold text-white whitespace-nowrap">{{ $trx->no_transaksi }}</td>
                            <td class="px-4 py-3 text-ink-200 whitespace-nowrap">{{ $trx->cabang?->nama ?? ('Cabang #'.$trx->cabang_id) }}</td>
                            <td class="px-4 py-3 text-ink-400 whitespace-nowrap">{{ optional($trx->created_at)->format('d M Y H:i') }}</td>
                            <td class="px-4 py-3 text-ink-300 whitespace-nowrap">{{ strtoupper((string) ($trx->sumber ?: 'POS')) }}</td>
                            <td class="px-4 py-3">
                                <span class="px-2 py-0.5 rounded-full text-[9px] font-bold border {{ in_array($trx->status, ['selesai', 'lunas'], true) ? 'bg-up-mint/15 text-up-mint border-up-mint/25' : (in_array($trx->status, ['void', 'batal'], true) ? 'bg-up-red/15 text-up-red border-up-red/25' : 'bg-up-amber/15 text-up-amber border-up-amber/25') }}">{{ strtoupper((string) $trx->status) }}</span>
                            </td>
                            <td class="px-4 py-3 text-ink-300 truncate max-w-[160px]">{{ $trx->kasir?->name ?? ('#'.$trx->kasir_id) }}</td>
                            <td class="px-4 py-3 text-right font-bold text-white tabular-nums whitespace-nowrap">{{ number_format((float) $trx->total_akhir, 0, ',', '.') }}</td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="7" class="px-4 py-10 text-center text-ink-400">Tidak ada transaksi pada filter ini.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        <div class="px-4 py-3 border-t border-white/5">{{ $transaksi->links() }}</div>
    </div>
</div>
