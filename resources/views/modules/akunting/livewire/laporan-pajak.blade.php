<div class="space-y-6 w-full min-w-0 max-w-full overflow-hidden">
    {{-- Header + Periode + Export --}}
    <div class="flex flex-col lg:flex-row items-stretch lg:items-center justify-between gap-3 border-b border-up-border-subtle pb-4">
        <div>
            <h2 class="text-lg font-semibold text-up-text tracking-tight">Laporan Pajak Bulanan</h2>
            <p class="text-xs text-up-text-secondary mt-0.5">Rekap PPN keluaran &amp; masukan &mdash; siap ekspor e-Faktur</p>
        </div>

        <div class="flex items-center gap-2 overflow-x-auto no-scrollbar py-1 -my-1 flex-nowrap sm:flex-wrap -mx-1 px-1 sm:mx-0 sm:px-0">
            <label for="pajak-dari" class="text-xs text-up-text-muted font-medium whitespace-nowrap shrink-0">Periode</label>
            <input id="pajak-dari" type="date" wire:model.live="periodeDari"
                class="px-2.5 py-2 rounded-xl border border-up-border bg-up-bg-surface text-up-text focus:border-up-primary focus:outline-none text-base sm:text-xs font-medium min-h-[44px] shrink-0" />
            <span class="text-up-text-muted text-xs shrink-0">&mdash;</span>
            <input id="pajak-sampai" type="date" wire:model.live="periodeSampai" aria-label="Periode sampai"
                class="px-2.5 py-2 rounded-xl border border-up-border bg-up-bg-surface text-up-text focus:border-up-primary focus:outline-none text-base sm:text-xs font-medium min-h-[44px] shrink-0" />
            <a href="{{ route('laporan.pajak.print', ['dari' => $periodeDari, 'sampai' => $periodeSampai]) }}" target="_blank"
                class="px-3.5 py-2 rounded-xl bg-up-bg-muted hover:bg-up-bg-hover border border-up-border text-up-text font-semibold text-xs inline-flex items-center gap-1.5 transition-colors whitespace-nowrap min-h-[44px] shrink-0">
                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="1.75" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M17 17h2a2 2 0 002-2v-4a2 2 0 00-2-2H5a2 2 0 00-2 2v4a2 2 0 002 2h2m2 4h6a2 2 0 002-2v-4a2 2 0 00-2-2H9a2 2 0 00-2 2v4a2 2 0 002 2zm8-12V5a2 2 0 00-2-2H9a2 2 0 00-2 2v4h10z"></path></svg>
                <span>Cetak Laporan</span>
            </a>
            <x-ui.button variant="accent" size="sm" wire:click="exportPajak" class="whitespace-nowrap min-h-[44px] shrink-0">
                Export Excel (Queue)
            </x-ui.button>
        </div>
    </div>

    {{-- Status config PPN cabang --}}
    <div class="flex flex-wrap items-center gap-2 text-xs">
        <x-ui.badge :variant="$config['enabled'] ? 'mint' : 'neutral'" size="sm" class="font-mono">
            PPN {{ $config['enabled'] ? 'AKTIF' : 'NONAKTIF' }} &mdash; {{ number_format($config['percent'], 0, ',', '.') }}%
        </x-ui.badge>
        <span class="text-up-text-muted">Berlaku untuk transaksi baru di cabang aktif</span>
    </div>

    {{-- Ringkasan --}}
    <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4">
        <x-ui.card title="PPN Keluaran" :subtitle="'Periode ' . $periodeDari . ' — ' . $periodeSampai" padding="p-5">
            <p class="text-2xl font-bold text-up-text tabular-nums font-mono">Rp {{ number_format($rekap['keluaran_ppn'], 0, ',', '.') }}</p>
            <p class="text-xs text-up-text-muted mt-1.5 font-mono">DPP: Rp {{ number_format($rekap['keluaran_dpp'], 0, ',', '.') }} &middot; {{ $rekap['jumlah_transaksi'] }} transaksi</p>
        </x-ui.card>

        <x-ui.card title="PPN Masukan" subtitle="Akun 110-03 · periode sama" padding="p-5">
            <p class="text-2xl font-bold text-amber-600 dark:text-amber-400 tabular-nums font-mono">Rp {{ number_format($rekap['masukan'], 0, ',', '.') }}</p>
            <p class="text-xs text-up-text-muted mt-1.5">Dari jurnal PPN Masukan</p>
        </x-ui.card>

        <x-ui.card title="PPN Terutang" subtitle="Keluaran − Masukan" padding="p-5">
            <p class="text-2xl font-bold {{ $rekap['terutang'] >= 0 ? 'text-emerald-600 dark:text-emerald-400' : 'text-red-600 dark:text-red-400' }} tabular-nums font-mono">
                Rp {{ number_format(abs($rekap['terutang']), 0, ',', '.') }}
            </p>
            <p class="text-xs text-up-text-muted mt-1.5">{{ $rekap['terutang'] >= 0 ? 'Harus disetor' : 'Surplus' }}</p>
        </x-ui.card>

        <x-ui.card title="Cache" subtitle="Rekap di-cache 15 menit" padding="p-5">
            <p class="text-xs text-up-text-secondary leading-relaxed">
                Rekap berat di-cache per cabang + periode. Export berjalan via antrian (queue) &mdash; tidak memblokir request.
            </p>
        </x-ui.card>
    </div>

    {{-- Tabel detail keluaran --}}
    <x-ui.card title="Detail PPN Keluaran" subtitle="Transaksi dengan PPN pada periode terpilih">
        <x-ui.data-table :headers="['Tanggal', 'No Transaksi', 'DPP (Rp)', '%', 'PPN (Rp)']">
            @forelse($keluaranRows as $row)
                <tr class="hover:bg-up-bg-hover/60 transition-colors">
                    <td class="py-3 px-4 text-xs text-up-text-secondary font-mono">{{ $row['tanggal'] }}</td>
                    <td class="py-3 px-4 text-xs font-mono font-bold text-up-text">{{ $row['no_transaksi'] }}</td>
                    <td class="py-3 px-4 text-xs text-up-text tabular-nums font-mono text-right">{{ number_format($row['dpp'], 0, ',', '.') }}</td>
                    <td class="py-3 px-4 text-xs text-up-text-secondary tabular-nums font-mono text-right">{{ number_format($row['percent'], 2, ',', '.') }}%</td>
                    <td class="py-3 px-4 text-xs font-bold text-emerald-600 dark:text-emerald-400 tabular-nums font-mono text-right">{{ number_format($row['ppn'], 0, ',', '.') }}</td>
                </tr>
            @empty
                <tr>
                    <td colspan="5" class="py-8">
                        <x-ui.empty-state
                            size="sm"
                            icon="document"
                            title="Tidak Ada Transaksi PPN"
                            description="Belum ada transaksi ber-PPN pada periode ini."
                        />
                    </td>
                </tr>
            @endforelse
            @slot('mobileCards')
                @forelse($keluaranRows as $row)
                    <div class="p-3.5 rounded-xl bg-up-bg-muted/60 border border-up-border-subtle">
                        <div class="flex justify-between text-xs gap-2">
                            <span class="font-mono font-semibold text-up-text">{{ $row['no_transaksi'] }}</span>
                            <span class="text-up-text-muted font-mono">{{ $row['tanggal'] }}</span>
                        </div>
                        <div class="flex justify-between text-xs mt-1.5 gap-2">
                            <span class="text-up-text-secondary">DPP <span class="tabular-nums font-mono text-up-text">Rp {{ number_format($row['dpp'], 0, ',', '.') }}</span></span>
                            <span class="text-emerald-600 dark:text-emerald-400 font-bold tabular-nums font-mono">Rp {{ number_format($row['ppn'], 0, ',', '.') }}</span>
                        </div>
                    </div>
                @empty
                    <div class="py-6">
                        <x-ui.empty-state
                            size="sm"
                            icon="document"
                            title="Tidak Ada Transaksi"
                            description="Belum ada transaksi ber-PPN."
                        />
                    </div>
                @endforelse
            @endslot
        </x-ui.data-table>
    </x-ui.card>
</div>
