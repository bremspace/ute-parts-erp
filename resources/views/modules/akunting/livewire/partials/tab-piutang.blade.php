<div class="space-y-4">
    <div class="flex items-center gap-2">
        @can('laporan.cabang')
            <button type="button" wire:click="exportLaporan('piutang', 'xlsx')" class="min-h-[40px] px-3 py-2 rounded-xl bg-up-bg-muted hover:bg-up-bg-hover border border-up-border text-up-text font-semibold text-xs whitespace-nowrap cursor-pointer transition-colors">Export Excel</button>
            <button type="button" wire:click="exportLaporan('piutang', 'csv')" class="min-h-[40px] px-3 py-2 rounded-xl bg-up-bg-muted hover:bg-up-bg-hover border border-up-border text-up-text font-semibold text-xs whitespace-nowrap cursor-pointer transition-colors">Export CSV</button>
        @endcan
    </div>

    <x-ui.data-table :headers="['No. Piutang', 'Pelanggan', 'Jumlah', 'Dibayar', 'Sisa', 'Jatuh Tempo', 'Status', '']">
        @forelse($piutangs as $p)
            <tr class="hover:bg-up-bg-hover/60 transition-colors text-xs">
                <td class="py-3.5 px-4 font-mono font-bold text-up-text">{{ $p->no_piutang }}</td>
                <td class="py-3.5 px-4 text-up-text">{{ $p->pelanggan?->nama }}</td>
                <td class="py-3.5 px-4 tabular-nums font-mono text-up-text font-semibold">Rp {{ number_format($p->jumlah, 0, ',', '.') }}</td>
                <td class="py-3.5 px-4 tabular-nums font-mono text-emerald-600 dark:text-emerald-400 font-semibold">Rp {{ number_format($p->jumlah_dibayar, 0, ',', '.') }}</td>
                <td class="py-3.5 px-4 tabular-nums font-mono font-bold text-amber-600 dark:text-amber-400">Rp {{ number_format($p->sisa, 0, ',', '.') }}</td>
                <td class="py-3.5 px-4">
                    <span class="{{ $p->jatuh_tempo_lewat ? 'text-red-600 dark:text-red-400 font-bold' : 'text-up-text-secondary' }} tabular-nums font-mono">
                        {{ $p->jatuh_tempo?->format('d/m/Y') ?? '-' }}
                    </span>
                    @if($p->jatuh_tempo_lewat)
                        <span class="mt-1 block"><x-ui.badge variant="danger" size="sm">JATUH TEMPO</x-ui.badge></span>
                    @endif
                </td>
                <td class="py-3.5 px-4"><x-ui.badge :status="$p->status" size="sm" /></td>
                <td class="py-3.5 px-4">
                    <div class="flex items-center gap-1.5">
                        @if($p->sisa > 0)
                            <button type="button" wire:click="openBayarPiutangModal({{ $p->id }})" class="min-h-[32px] px-3 py-1.5 rounded-lg bg-up-primary hover:opacity-90 text-white font-semibold text-xs transition-opacity cursor-pointer whitespace-nowrap">Terima Bayar</button>
                        @endif
                        @can('lihat-audit-log')
                            <button type="button" wire:click="bukaRiwayat('piutang', {{ $p->id }})" class="min-h-[32px] px-2.5 py-1 rounded-lg bg-up-bg-muted hover:bg-up-bg-hover border border-up-border text-up-text-secondary hover:text-up-text font-semibold text-xs cursor-pointer">Riwayat</button>
                        @endcan
                    </div>
                </td>
            </tr>
        @empty
            <tr>
                <td colspan="8" class="py-12">
                    <x-ui.empty-state size="sm" icon="receipt" title="Belum Ada Piutang" description="Transaksi POS metode Kasbon otomatis membuat piutang." />
                </td>
            </tr>
        @endforelse
    </x-ui.data-table>
</div>
