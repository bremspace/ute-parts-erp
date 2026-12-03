<div class="space-y-6">
    <x-ui.card title="Pengendalian Periode Akuntansi & Tutup Buku" subtitle="Kunci transaksi historis dan pindahkan saldo pendapatan & beban ke Laba Ditahan untuk memenuhi standar audit ISO.">
        <div class="flex flex-col sm:flex-row items-stretch sm:items-end justify-between gap-4">
            <div class="flex items-center gap-3">
                <div>
                    <label for="tb-bulan" class="block text-xs font-semibold text-up-text-muted mb-1">Bulan</label>
                    <select id="tb-bulan" wire:model.live="tutupBukuBulan"
                        class="px-3 py-2 rounded-xl border border-up-border bg-up-bg-surface text-up-text text-base sm:text-xs font-semibold min-h-[44px]">
                        @foreach([
                            1 => 'Januari', 2 => 'Februari', 3 => 'Maret', 4 => 'April',
                            5 => 'Mei', 6 => 'Juni', 7 => 'Juli', 8 => 'Agustus',
                            9 => 'September', 10 => 'Oktober', 11 => 'November', 12 => 'Desember'
                        ] as $num => $nama)
                            <option value="{{ $num }}">{{ $nama }}</option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label for="tb-tahun" class="block text-xs font-semibold text-up-text-muted mb-1">Tahun</label>
                    <input id="tb-tahun" type="number" wire:model.live="tutupBukuTahun" min="2020" max="2035"
                        class="w-24 px-3 py-2 rounded-xl border border-up-border bg-up-bg-surface text-up-text text-base sm:text-xs font-semibold tabular-nums font-mono min-h-[44px]" />
                </div>
            </div>

            <div class="flex flex-wrap items-center gap-2">
                @if($periodeAktif && $periodeAktif->isClosed())
                    <x-ui.badge variant="danger" size="md">PERIODE TERKUNCI (CLOSED)</x-ui.badge>
                    @if(isSuperAdminOrOwner(auth()->user()))
                        <button type="button" wire:click="bukaModalBukaBuku"
                            class="min-h-[40px] px-4 py-2 rounded-xl bg-up-bg-muted hover:bg-up-bg-hover border border-up-border text-up-text text-xs font-bold transition-colors cursor-pointer">
                            Buka Kembali Periode
                        </button>
                    @endif
                @else
                    <x-ui.badge variant="mint" size="md">PERIODE TERBUKA (OPEN)</x-ui.badge>
                    @can('akunting.approve')
                        <button type="button" wire:click="bukaModalTutupBuku"
                            class="min-h-[40px] px-4 py-2 rounded-xl bg-up-primary hover:opacity-90 text-white font-bold text-xs shadow-xs transition-opacity cursor-pointer flex items-center gap-2">
                            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="1.75" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M12 15v2m-6 4h12a2 2 0 002-2v-6a2 2 0 00-2-2H6a2 2 0 00-2 2v6a2 2 0 002 2zm10-10V7a4 4 0 00-8 0v4h8z"/></svg>
                            <span>Tutup Buku Periode Ini</span>
                        </button>
                    @endcan
                @endif
            </div>
        </div>

        @if($periodeAktif && $periodeAktif->isClosed())
            <div class="mt-4 p-4 rounded-xl bg-red-500/8 border border-red-500/25 text-xs text-up-text-secondary space-y-1.5">
                <div class="flex items-center justify-between gap-2">
                    <span class="font-semibold text-up-text">Informasi Penguncian:</span>
                    <span class="text-up-text-muted font-mono">Ditutup pada: {{ $periodeAktif->closed_at?->format('d/m/Y H:i') }}</span>
                </div>
                <p>Oleh: <strong class="text-up-text">{{ $periodeAktif->closedByUser?->name ?? 'Sistem' }}</strong></p>
                @if($periodeAktif->no_jurnal_penutup)
                    <p>No. Jurnal Penutup: <span class="font-mono text-emerald-600 dark:text-emerald-400 font-bold">{{ $periodeAktif->no_jurnal_penutup }}</span></p>
                @endif
                @if($periodeAktif->catatan)
                    <p class="italic text-up-text-muted">Catatan: "{{ $periodeAktif->catatan }}"</p>
                @endif
                <p class="text-xs text-up-text-muted pt-1.5 border-t border-up-border-subtle">Seluruh penambahan dan perubahan jurnal transaksi pada periode ini diblokir secara mutlak.</p>
            </div>
        @endif
    </x-ui.card>

    <x-ui.card title="Riwayat Penutupan Buku Cabang Ini" subtitle="Daftar rekam jejak penguncian buku bulanan untuk pemenuhan kepatuhan ISO 9001 / ISO 27001.">
        <x-ui.dual-scroll>
            <table class="w-full text-left text-xs min-w-[640px]">
                <thead class="bg-up-bg-muted/60 text-up-text-muted uppercase text-xs tracking-wider">
                    <tr>
                        <th class="px-4 py-3">Periode</th>
                        <th class="px-4 py-3">Status</th>
                        <th class="px-4 py-3">Waktu Penutupan</th>
                        <th class="px-4 py-3">Otorisator</th>
                        <th class="px-4 py-3">Jurnal Penutup</th>
                        <th class="px-4 py-3">Catatan Audit</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-up-border-subtle">
                    @forelse($riwayatTutupBuku as $r)
                        <tr class="hover:bg-up-bg-hover/60 transition-colors">
                            <td class="px-4 py-3 font-bold text-up-text">{{ $r->label_periode }}</td>
                            <td class="px-4 py-3">
                                <x-ui.badge :variant="$r->isClosed() ? 'danger' : 'mint'" size="sm">
                                    {{ $r->isClosed() ? 'Ditutup' : 'Terbuka' }}
                                </x-ui.badge>
                            </td>
                            <td class="px-4 py-3 text-up-text-secondary font-mono">{{ $r->closed_at ? $r->closed_at->format('d/m/Y H:i') : '—' }}</td>
                            <td class="px-4 py-3 text-up-text">{{ $r->closedByUser?->name ?? '—' }}</td>
                            <td class="px-4 py-3 font-mono text-up-text-secondary">{{ $r->no_jurnal_penutup ?? '—' }}</td>
                            <td class="px-4 py-3 text-up-text-muted italic max-w-xs truncate">{{ $r->catatan ?? '—' }}</td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="6" class="px-4 py-8">
                                <x-ui.empty-state size="sm" icon="document" title="Belum Ada Riwayat Tutup Buku" description="Belum ada riwayat penutupan buku untuk cabang ini." />
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </x-ui.dual-scroll>
    </x-ui.card>
</div>
