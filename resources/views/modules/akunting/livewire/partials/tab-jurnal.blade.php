<div class="space-y-4">
    <div class="flex flex-col sm:flex-row justify-between items-stretch sm:items-center gap-3 flex-wrap">
        <div class="flex items-center gap-2 flex-wrap flex-1">
            <div class="relative min-w-[200px] flex-1 max-w-xs">
                <input type="text" wire:model.live.debounce.300ms="jurnalSearch" placeholder="Cari No. Jurnal / Deskripsi / Akun..."
                       aria-label="Cari jurnal"
                       class="w-full px-3 py-2 rounded-xl border border-up-border bg-up-bg-surface text-up-text placeholder:text-up-text-muted focus:border-up-primary focus:outline-none text-base sm:text-xs min-h-[40px]">
            </div>

            <select wire:model.live="jurnalFilterSumber" aria-label="Filter sumber jurnal"
                class="px-3 py-2 rounded-xl border border-up-border bg-up-bg-surface text-up-text text-base sm:text-xs font-medium focus:border-up-primary focus:outline-none min-h-[40px]">
                <option value="">Semua Sumber</option>
                <option value="manual">Manual</option>
                <option value="pos">POS Kasir</option>
                <option value="servis">Servis</option>
                <option value="pembelian">Pembelian PO</option>
                <option value="pembayaran">Pembayaran Subledger</option>
                <option value="komisi">Komisi</option>
                <option value="opname">Opname</option>
                <option value="kas">Kas</option>
            </select>

            @can('laporan.cabang')
                <div class="flex items-center gap-1.5">
                    <button type="button" wire:click="exportLaporan('jurnal', 'xlsx')" class="px-3 py-2 rounded-xl bg-up-bg-muted hover:bg-up-bg-hover border border-up-border text-up-text font-semibold text-xs whitespace-nowrap cursor-pointer transition-colors min-h-[40px]">Export Excel</button>
                    <button type="button" wire:click="exportLaporan('jurnal', 'csv')" class="px-3 py-2 rounded-xl bg-up-bg-muted hover:bg-up-bg-hover border border-up-border text-up-text font-semibold text-xs whitespace-nowrap cursor-pointer transition-colors min-h-[40px]">Export CSV</button>
                </div>
            @endcan
        </div>

        <x-ui.button wire:click="openJurnalManualModal" size="sm" class="min-h-[40px] shrink-0">
            + Jurnal Manual
        </x-ui.button>
    </div>

    <x-ui.data-table :headers="['No. Jurnal', 'Akun', 'Sumber', 'Deskripsi', 'Debit', 'Kredit', '']">
        @forelse($jurnals as $j)
            <tr class="hover:bg-up-bg-hover/60 transition-colors text-xs">
                <td class="py-3.5 px-4 font-mono font-bold text-up-text">
                    <div class="flex items-center gap-1.5 flex-wrap">
                        <span>{{ $j->no_jurnal }}</span>
                        @if($j->header?->status_approval === 'pending')
                            <x-ui.badge variant="amber" size="sm" title="Menunggu Approval Maker-Checker">PENDING APPROVAL</x-ui.badge>
                        @elseif($j->header?->status_approval === 'ditolak')
                            <x-ui.badge variant="danger" size="sm" title="Ditolak Approver">DITOLAK</x-ui.badge>
                        @endif
                        @if($j->header?->is_reversed)
                            <x-ui.badge variant="danger" size="sm" title="Dibalik oleh {{ $j->header->reversed_by_no_jurnal }}">DIBALIK</x-ui.badge>
                        @elseif($j->header?->reversal_of_no_jurnal)
                            <x-ui.badge variant="mint" size="sm" title="Pembalik dari {{ $j->header->reversal_of_no_jurnal }}">PEMBALIK</x-ui.badge>
                        @endif
                    </div>
                </td>
                <td class="py-3.5 px-4">
                    <button type="button" wire:click="lihatMutasiAkun({{ $j->akun_coa_id }})" class="text-left group cursor-pointer" title="Klik untuk lihat mutasi buku besar">
                        <span class="text-up-text font-medium group-hover:text-up-primary transition-colors">{{ $j->akun?->nama }}</span>
                        <span class="block text-xs text-up-text-muted font-mono group-hover:text-up-primary transition-colors">{{ $j->akun?->kode }} &nearr;</span>
                    </button>
                </td>
                <td class="py-3.5 px-4"><x-ui.badge :status="$j->sumber" size="sm" /></td>
                <td class="py-3.5 px-4 text-up-text-secondary">
                    <div>{{ $j->deskripsi }}</div>
                    @if($j->header?->lampiran_path)
                        <div class="mt-1">
                            <a href="{{ asset('storage/' . $j->header->lampiran_path) }}" target="_blank" class="inline-flex items-center gap-1 text-xs text-up-primary hover:underline font-medium">
                                <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="1.75" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M15.172 7l-6.586 6.586a2 2 0 102.828 2.828l6.414-6.586a4 4 0 00-5.656-5.656l-6.415 6.585a6 6 0 108.486 8.486L20.5 13"/></svg>
                                <span>Lampiran: {{ $j->header->lampiran_nama ?: 'Berkas Bukti' }}</span>
                            </a>
                        </div>
                    @endif
                </td>
                <td class="py-3.5 px-4 tabular-nums font-mono {{ $j->debit > 0 ? 'text-amber-600 dark:text-amber-400 font-semibold' : 'text-up-text-muted' }}">{{ $j->debit > 0 ? 'Rp '.number_format($j->debit, 0, ',', '.') : '-' }}</td>
                <td class="py-3.5 px-4 tabular-nums font-mono {{ $j->kredit > 0 ? 'text-emerald-600 dark:text-emerald-400 font-semibold' : 'text-up-text-muted' }}">{{ $j->kredit > 0 ? 'Rp '.number_format($j->kredit, 0, ',', '.') : '-' }}</td>
                <td class="py-3.5 px-4">
                    <div class="flex items-center gap-1.5 flex-wrap">
                        <button type="button" wire:click="lihatMutasiAkun({{ $j->akun_coa_id }})" class="min-h-[30px] px-2.5 py-1 rounded-lg bg-up-primary/10 hover:bg-up-primary/20 text-up-primary border border-up-primary/25 font-semibold text-xs cursor-pointer" title="Cek Mutasi Buku Besar">Mutasi</button>
                        @can('akunting.approve')
                            @if($j->header?->status_approval === 'pending')
                                <button type="button" wire:click="setujuiJurnal('{{ $j->no_jurnal }}')" class="min-h-[30px] px-2.5 py-1 rounded-lg bg-emerald-500/12 hover:bg-emerald-500/20 text-emerald-700 dark:text-emerald-400 border border-emerald-500/25 font-semibold text-xs cursor-pointer" title="Setujui Jurnal Ini (Maker-Checker)">Setujui</button>
                                <button type="button" wire:click="tolakJurnal('{{ $j->no_jurnal }}')" class="min-h-[30px] px-2.5 py-1 rounded-lg bg-red-500/12 hover:bg-red-500/20 text-red-600 dark:text-red-400 border border-red-500/25 font-semibold text-xs cursor-pointer" title="Tolak Jurnal Ini">Tolak</button>
                            @endif
                            @if(!($j->header?->is_reversed) && $j->sumber !== 'reversal')
                                <button type="button" wire:click="bukaModalReversal('{{ $j->no_jurnal }}')" class="min-h-[30px] px-2.5 py-1 rounded-lg bg-red-500/10 hover:bg-red-500/20 text-red-600 dark:text-red-400 border border-red-500/25 font-semibold text-xs cursor-pointer" title="Balik Jurnal Ini (Reversal / Storno)">Balik</button>
                            @endif
                        @endcan
                        @can('lihat-audit-log')
                            <button type="button" wire:click="bukaRiwayat('jurnal', {{ $j->id }})" class="min-h-[30px] px-2.5 py-1 rounded-lg bg-up-bg-muted hover:bg-up-bg-hover border border-up-border text-up-text-secondary hover:text-up-text font-semibold text-xs cursor-pointer">Riwayat</button>
                        @endcan
                    </div>
                </td>
            </tr>
        @empty
            <tr>
                <td colspan="7" class="py-12">
                    <x-ui.empty-state size="sm" icon="document" title="Belum Ada Jurnal" description="Belum ada jurnal yang sesuai filter pencarian." />
                </td>
            </tr>
        @endforelse
        <x-slot:pagination>{{ $jurnals->links() }}</x-slot:pagination>
    </x-ui.data-table>
</div>
