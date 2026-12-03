<div class="space-y-4">
    <div class="flex items-center gap-2">
        @can('laporan.cabang')
            <button type="button" wire:click="exportLaporan('utang', 'xlsx')" class="min-h-[40px] px-3 py-2 rounded-xl bg-up-bg-muted hover:bg-up-bg-hover border border-up-border text-up-text font-semibold text-xs whitespace-nowrap cursor-pointer transition-colors">Export Excel</button>
            <button type="button" wire:click="exportLaporan('utang', 'csv')" class="min-h-[40px] px-3 py-2 rounded-xl bg-up-bg-muted hover:bg-up-bg-hover border border-up-border text-up-text font-semibold text-xs whitespace-nowrap cursor-pointer transition-colors">Export CSV</button>
        @endcan
    </div>

    <x-ui.data-table :headers="['No. Utang', 'Kreditor', 'Referensi', 'Jumlah', 'Sisa', 'Jatuh Tempo', 'Status', '']">
        @forelse($utangs as $u)
            <tr class="hover:bg-up-bg-hover/60 transition-colors text-xs">
                <td class="py-3.5 px-4 font-mono font-bold text-up-text">{{ $u->no_utang }}</td>
                <td class="py-3.5 px-4 text-up-text font-medium">{{ $u->kreditor_nama ?? $u->pelanggan?->nama ?? '-' }}</td>
                <td class="py-3.5 px-4 text-up-text-secondary">{{ $u->referensi_tipe }}</td>
                <td class="py-3.5 px-4 tabular-nums font-mono text-up-text font-semibold">Rp {{ number_format($u->jumlah, 0, ',', '.') }}</td>
                <td class="py-3.5 px-4 tabular-nums font-mono font-bold text-amber-600 dark:text-amber-400">Rp {{ number_format($u->sisa, 0, ',', '.') }}</td>
                <td class="py-3.5 px-4 text-up-text-secondary tabular-nums font-mono">{{ $u->jatuh_tempo?->format('d/m/Y') ?? '-' }}</td>
                <td class="py-3.5 px-4"><x-ui.badge :status="$u->status" size="sm" /></td>
                <td class="py-3.5 px-4">
                    <div class="flex items-center gap-1.5">
                        @if($u->sisa > 0)
                            <button type="button" wire:click="openBayarUtangModal({{ $u->id }})" class="min-h-[32px] px-3 py-1.5 rounded-lg bg-emerald-600 hover:bg-emerald-700 text-white font-semibold text-xs transition-colors cursor-pointer">Bayar</button>
                        @endif
                        @can('lihat-audit-log')
                            <button type="button" wire:click="bukaRiwayat('utang', {{ $u->id }})" class="min-h-[32px] px-2.5 py-1 rounded-lg bg-up-bg-muted hover:bg-up-bg-hover border border-up-border text-up-text-secondary hover:text-up-text font-semibold text-xs cursor-pointer">Riwayat</button>
                        @endcan
                    </div>
                </td>
            </tr>
        @empty
            <tr>
                <td colspan="8" class="py-12">
                    <x-ui.empty-state size="sm" icon="receipt" title="Belum Ada Utang" description="Komisi reseller yang disetujui otomatis menjadi utang." />
                </td>
            </tr>
        @endforelse
    </x-ui.data-table>
</div>
