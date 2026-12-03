<div class="space-y-6">
    <div class="flex flex-col sm:flex-row justify-between items-stretch sm:items-center gap-3 flex-wrap">
        <div class="flex items-center gap-2 flex-wrap">
            <span class="text-xs font-semibold text-up-text-secondary">Periode Neraca Saldo:</span>
            <input type="date" wire:model.live="neracaSaldoDari" aria-label="Neraca saldo dari"
                class="px-2.5 py-1.5 rounded-xl border border-up-border bg-up-bg-surface text-up-text text-base sm:text-xs font-medium min-h-[40px]" />
            <span class="text-up-text-muted text-xs">&mdash;</span>
            <input type="date" wire:model.live="neracaSaldoSampai" aria-label="Neraca saldo sampai"
                class="px-2.5 py-1.5 rounded-xl border border-up-border bg-up-bg-surface text-up-text text-base sm:text-xs font-medium min-h-[40px]" />
            <button type="button" wire:click="segarkanLaporan"
                class="px-3 py-2 rounded-xl bg-up-bg-muted hover:bg-up-bg-hover text-xs font-bold text-up-text border border-up-border cursor-pointer min-h-[40px] transition-colors">
                Segarkan
            </button>
        </div>
        <div class="flex items-center gap-2">
            <button type="button" wire:click="export('neraca_saldo', 'xlsx')"
                class="px-3.5 py-2 rounded-xl bg-emerald-500/12 hover:bg-emerald-500/20 border border-emerald-500/25 text-emerald-700 dark:text-emerald-400 text-xs font-bold transition-colors cursor-pointer min-h-[40px] flex items-center gap-1.5">
                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="2" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M12 10v6m0 0l-3-3m3 3l3-3m2 8H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"/></svg>
                <span>Export Excel</span>
            </button>
            <button type="button" wire:click="export('neraca_saldo', 'csv')"
                class="px-3.5 py-2 rounded-xl bg-up-bg-muted hover:bg-up-bg-hover border border-up-border text-up-text-secondary hover:text-up-text text-xs font-bold transition-colors cursor-pointer min-h-[40px]">
                Export CSV
            </button>
        </div>
    </div>

    @if($neracaSaldoData)
        <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4">
            <div class="ui-v2 p-4 rounded-2xl bg-up-bg-surface border border-up-border">
                <div class="text-xs uppercase font-bold text-up-text-muted">Total Saldo Awal (D / K)</div>
                <div class="text-sm font-bold text-up-text tabular-nums font-mono mt-1">
                    Rp {{ number_format($neracaSaldoData['total']['saldo_awal_debit'], 0, ',', '.') }}
                </div>
            </div>
            <div class="ui-v2 p-4 rounded-2xl bg-up-bg-surface border border-up-border">
                <div class="text-xs uppercase font-bold text-up-text-muted">Total Mutasi Periode (D)</div>
                <div class="text-sm font-bold text-amber-600 dark:text-amber-400 tabular-nums font-mono mt-1">
                    Rp {{ number_format($neracaSaldoData['total']['mutasi_debit'], 0, ',', '.') }}
                </div>
            </div>
            <div class="ui-v2 p-4 rounded-2xl bg-up-bg-surface border border-up-border">
                <div class="text-xs uppercase font-bold text-up-text-muted">Total Mutasi Periode (K)</div>
                <div class="text-sm font-bold text-emerald-600 dark:text-emerald-400 tabular-nums font-mono mt-1">
                    Rp {{ number_format($neracaSaldoData['total']['mutasi_kredit'], 0, ',', '.') }}
                </div>
            </div>
            <div class="ui-v2 p-4 rounded-2xl {{ $neracaSaldoData['is_balanced'] ? 'bg-emerald-500/10 border border-emerald-500/25' : 'bg-red-500/10 border border-red-500/25' }}">
                <div class="text-xs uppercase font-bold {{ $neracaSaldoData['is_balanced'] ? 'text-emerald-700 dark:text-emerald-400' : 'text-red-600 dark:text-red-400' }}">
                    {{ $neracaSaldoData['is_balanced'] ? 'STATUS SEIMBANG' : 'TIDAK SEIMBANG' }}
                </div>
                <div class="text-sm font-bold {{ $neracaSaldoData['is_balanced'] ? 'text-emerald-700 dark:text-emerald-400' : 'text-red-600 dark:text-red-400' }} tabular-nums font-mono mt-1">
                    Selisih: Rp {{ number_format(abs($neracaSaldoData['total']['mutasi_debit'] - $neracaSaldoData['total']['mutasi_kredit']), 2, ',', '.') }}
                </div>
            </div>
        </div>

        <x-ui.card title="Kertas Kerja Neraca Saldo 4 Kolom" subtitle="Format standar ISO/Audit: Menampilkan Saldo Awal, Pergerakan Mutasi Debit/Kredit, dan Saldo Akhir Buku Besar.">
            <x-ui.dual-scroll>
                <table class="w-full text-left text-xs whitespace-nowrap min-w-[780px]">
                    <thead>
                        <tr class="border-b border-up-border-subtle text-xs uppercase text-up-text-muted">
                            <th rowspan="2" class="py-3 px-3">Kode Akun</th>
                            <th rowspan="2" class="py-3 px-3">Nama Akun</th>
                            <th rowspan="2" class="py-3 px-2 text-center">Pos</th>
                            <th colspan="2" class="py-2 px-3 text-center border-b border-up-border-subtle bg-up-bg-muted/40">Saldo Awal</th>
                            <th colspan="2" class="py-2 px-3 text-center border-b border-up-border-subtle bg-up-bg-muted/70">Mutasi Periode</th>
                            <th colspan="2" class="py-2 px-3 text-center border-b border-up-border-subtle bg-up-bg-muted/40">Saldo Akhir</th>
                        </tr>
                        <tr class="border-b border-up-border-subtle text-xs uppercase text-up-text-muted">
                            <th class="py-2 px-3 text-right">Debit</th>
                            <th class="py-2 px-3 text-right">Kredit</th>
                            <th class="py-2 px-3 text-right text-amber-600 dark:text-amber-400">Debit</th>
                            <th class="py-2 px-3 text-right text-emerald-600 dark:text-emerald-400">Kredit</th>
                            <th class="py-2 px-3 text-right">Debit</th>
                            <th class="py-2 px-3 text-right">Kredit</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-up-border-subtle font-mono">
                        @forelse($neracaSaldoData['akun'] as $row)
                            <tr class="hover:bg-up-bg-hover/60 transition-colors">
                                <td class="py-2.5 px-3 font-bold text-up-text">{{ $row['kode'] }}</td>
                                <td class="py-2.5 px-3 font-sans text-up-text-secondary">{{ $row['nama'] }}</td>
                                <td class="py-2.5 px-2 text-center text-xs uppercase font-bold text-up-text-muted">{{ substr($row['saldo_normal'], 0, 1) }}</td>
                                <td class="py-2.5 px-3 text-right tabular-nums text-up-text-muted">{{ $row['saldo_awal_debit'] > 0 ? number_format($row['saldo_awal_debit'], 0, ',', '.') : '-' }}</td>
                                <td class="py-2.5 px-3 text-right tabular-nums text-up-text-muted">{{ $row['saldo_awal_kredit'] > 0 ? number_format($row['saldo_awal_kredit'], 0, ',', '.') : '-' }}</td>
                                <td class="py-2.5 px-3 text-right tabular-nums font-semibold {{ $row['mutasi_debit'] > 0 ? 'text-amber-600 dark:text-amber-400' : 'text-up-text-muted' }}">{{ $row['mutasi_debit'] > 0 ? number_format($row['mutasi_debit'], 0, ',', '.') : '-' }}</td>
                                <td class="py-2.5 px-3 text-right tabular-nums font-semibold {{ $row['mutasi_kredit'] > 0 ? 'text-emerald-600 dark:text-emerald-400' : 'text-up-text-muted' }}">{{ $row['mutasi_kredit'] > 0 ? number_format($row['mutasi_kredit'], 0, ',', '.') : '-' }}</td>
                                <td class="py-2.5 px-3 text-right tabular-nums font-bold text-up-text">{{ $row['saldo_akhir_debit'] > 0 ? number_format($row['saldo_akhir_debit'], 0, ',', '.') : '-' }}</td>
                                <td class="py-2.5 px-3 text-right tabular-nums font-bold text-up-text">{{ $row['saldo_akhir_kredit'] > 0 ? number_format($row['saldo_akhir_kredit'], 0, ',', '.') : '-' }}</td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="9" class="py-8 text-center text-up-text-muted font-sans text-xs">Tidak ada mutasi buku besar pada periode ini.</td>
                            </tr>
                        @endforelse
                    </tbody>
                    <tfoot class="border-t-2 border-up-border font-mono font-bold bg-up-bg-muted/60 text-up-text">
                        <tr>
                            <td colspan="3" class="py-3 px-3 font-sans text-right uppercase text-xs text-up-text-secondary">TOTAL</td>
                            <td class="py-3 px-3 text-right tabular-nums">{{ number_format($neracaSaldoData['total']['saldo_awal_debit'], 0, ',', '.') }}</td>
                            <td class="py-3 px-3 text-right tabular-nums">{{ number_format($neracaSaldoData['total']['saldo_awal_kredit'], 0, ',', '.') }}</td>
                            <td class="py-3 px-3 text-right tabular-nums text-amber-600 dark:text-amber-400">{{ number_format($neracaSaldoData['total']['mutasi_debit'], 0, ',', '.') }}</td>
                            <td class="py-3 px-3 text-right tabular-nums text-emerald-600 dark:text-emerald-400">{{ number_format($neracaSaldoData['total']['mutasi_kredit'], 0, ',', '.') }}</td>
                            <td class="py-3 px-3 text-right tabular-nums">{{ number_format($neracaSaldoData['total']['saldo_akhir_debit'], 0, ',', '.') }}</td>
                            <td class="py-3 px-3 text-right tabular-nums">{{ number_format($neracaSaldoData['total']['saldo_akhir_kredit'], 0, ',', '.') }}</td>
                        </tr>
                    </tfoot>
                </table>
            </x-ui.dual-scroll>
        </x-ui.card>
    @endif
</div>
