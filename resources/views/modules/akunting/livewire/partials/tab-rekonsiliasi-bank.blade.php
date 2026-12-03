<div class="space-y-6">
    <div class="flex justify-between items-center gap-3 flex-wrap">
        <div>
            <h3 class="text-sm font-bold text-up-text">Rekonsiliasi Rekening Koran Bank</h3>
            <p class="text-xs text-up-text-secondary">Pencocokan otomatis transaksi bank (e-Statement PDF BCA/Mandiri, CSV, Excel) dengan buku besar.</p>
        </div>
        <button type="button" wire:click="$set('showUploadRekonModal', true)"
            class="px-4 py-2.5 rounded-xl bg-up-primary hover:opacity-90 text-white font-bold text-xs shadow-xs cursor-pointer min-h-[44px] flex items-center gap-2 transition-opacity shrink-0">
            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="2" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M7 16a4 4 0 01-.88-7.903A5 5 0 1115.9 6L16 6a5 5 0 011 9.9M15 13l-3-3m0 0l-3 3m3-3v12"/></svg>
            <span>Import Rekening Koran (PDF / CSV)</span>
        </button>
    </div>

    @if($detailRekonsiliasi)
        <x-ui.card title="Sesi Rekonsiliasi: {{ $detailRekonsiliasi->nama_bank }} ({{ $detailRekonsiliasi->nama_file }})"
            subtitle="Periode {{ $detailRekonsiliasi->periode_dari->format('d/m/Y') }} — {{ $detailRekonsiliasi->periode_sampai->format('d/m/Y') }} | Akun: {{ $detailRekonsiliasi->akun?->kode }} - {{ $detailRekonsiliasi->akun?->nama }}">
            <x-slot:action>
                <button type="button" wire:click="$set('selectedRekonId', null)"
                    class="min-h-[36px] px-3 py-1.5 rounded-lg bg-up-bg-muted hover:bg-up-bg-hover border border-up-border text-xs font-bold text-up-text-secondary hover:text-up-text cursor-pointer transition-colors">
                    Tutup Detail
                </button>
            </x-slot:action>

            <div class="space-y-4">
                <div class="grid grid-cols-1 sm:grid-cols-3 gap-3">
                    <div class="p-3.5 rounded-xl bg-up-bg-muted/60 border border-up-border-subtle">
                        <div class="text-xs uppercase font-bold text-up-text-muted">Total Baris Mutasi</div>
                        <div class="text-lg font-bold text-up-text tabular-nums font-mono mt-0.5">{{ $detailRekonsiliasi->total_baris_bank }} Transaksi</div>
                    </div>
                    <div class="p-3.5 rounded-xl bg-emerald-500/10 border border-emerald-500/25">
                        <div class="text-xs uppercase font-bold text-emerald-700 dark:text-emerald-400">Cocok Otomatis (Matched)</div>
                        <div class="text-lg font-bold text-emerald-700 dark:text-emerald-400 tabular-nums font-mono mt-0.5">
                            {{ $detailRekonsiliasi->total_matched }} ({{ $detailRekonsiliasi->total_baris_bank > 0 ? round(($detailRekonsiliasi->total_matched / $detailRekonsiliasi->total_baris_bank) * 100) : 0 }}%)
                        </div>
                    </div>
                    <div class="p-3.5 rounded-xl bg-amber-500/10 border border-amber-500/25">
                        <div class="text-xs uppercase font-bold text-amber-700 dark:text-amber-400">Belum Cocok (Unmatched)</div>
                        <div class="text-lg font-bold text-amber-700 dark:text-amber-400 tabular-nums font-mono mt-0.5">{{ max(0, $detailRekonsiliasi->total_baris_bank - $detailRekonsiliasi->total_matched) }} Transaksi</div>
                    </div>
                </div>

                <x-ui.dual-scroll>
                    <table class="w-full text-left text-xs whitespace-nowrap min-w-[740px]">
                        <thead>
                            <tr class="border-b border-up-border-subtle text-xs uppercase text-up-text-muted">
                                <th class="py-2.5 px-3">Tanggal</th>
                                <th class="py-2.5 px-3">Deskripsi Rekening Koran</th>
                                <th class="py-2.5 px-2 text-center">Tipe</th>
                                <th class="py-2.5 px-3 text-right">Nominal</th>
                                <th class="py-2.5 px-3 text-center">Status</th>
                                <th class="py-2.5 px-3">No. Jurnal Terkait</th>
                                <th class="py-2.5 px-3 text-center">Aksi Penyesuaian</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-up-border-subtle">
                            @foreach($detailRekonsiliasi->items as $it)
                                <tr class="hover:bg-up-bg-hover/60 transition-colors">
                                    <td class="py-2.5 px-3 font-mono text-up-text-muted">{{ $it->tanggal->format('d/m/Y') }}</td>
                                    <td class="py-2.5 px-3 text-up-text max-w-sm truncate" title="{{ $it->deskripsi }}">{{ $it->deskripsi }}</td>
                                    <td class="py-2.5 px-2 text-center">
                                        <x-ui.badge :variant="$it->tipe === 'CR' ? 'mint' : 'amber'" size="sm">
                                            {{ $it->tipe === 'CR' ? 'CR (Masuk)' : 'DB (Keluar)' }}
                                        </x-ui.badge>
                                    </td>
                                    <td class="py-2.5 px-3 text-right font-mono font-bold tabular-nums {{ $it->tipe === 'CR' ? 'text-emerald-600 dark:text-emerald-400' : 'text-amber-600 dark:text-amber-400' }}">
                                        Rp {{ number_format($it->nominal, 0, ',', '.') }}
                                    </td>
                                    <td class="py-2.5 px-3 text-center">
                                        @if($it->status === 'matched')
                                            <x-ui.badge variant="mint" size="sm">COCOK</x-ui.badge>
                                        @elseif($it->status === 'adjusted')
                                            <x-ui.badge variant="primary" size="sm">DISESUAIKAN</x-ui.badge>
                                        @else
                                            <x-ui.badge variant="danger" size="sm">BELUM COCOK</x-ui.badge>
                                        @endif
                                    </td>
                                    <td class="py-2.5 px-3 font-mono text-xs text-up-text-secondary">
                                        {{ $it->no_jurnal_matched ?? '—' }}
                                    </td>
                                    <td class="py-2.5 px-3 text-center">
                                        @if($it->status === 'unmatched')
                                            <div class="flex items-center justify-center gap-1.5">
                                                @if($it->tipe === 'DB')
                                                    <button type="button" wire:click="bukaModalPenyesuaian({{ $it->id }}, 'biaya_admin')"
                                                        class="min-h-[30px] px-2.5 py-1 rounded-lg bg-amber-500/12 hover:bg-amber-500/20 border border-amber-500/25 text-amber-700 dark:text-amber-400 text-xs font-bold cursor-pointer">
                                                        + Biaya Admin
                                                    </button>
                                                @else
                                                    <button type="button" wire:click="bukaModalPenyesuaian({{ $it->id }}, 'pendapatan_bunga')"
                                                        class="min-h-[30px] px-2.5 py-1 rounded-lg bg-emerald-500/12 hover:bg-emerald-500/20 border border-emerald-500/25 text-emerald-700 dark:text-emerald-400 text-xs font-bold cursor-pointer">
                                                        + Bunga Bank
                                                    </button>
                                                @endif
                                            </div>
                                        @else
                                            <span class="text-up-text-muted text-xs">Terselesaikan</span>
                                        @endif
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </x-ui.dual-scroll>
            </div>
        </x-ui.card>
    @endif

    <x-ui.card title="Daftar Sesi Rekonsiliasi Rekening Koran" subtitle="Pilih sesi untuk melihat rincian transaksi bank dan melakukan jurnal penyesuaian.">
        <x-ui.dual-scroll>
            <table class="w-full text-left text-xs whitespace-nowrap min-w-[760px]">
                <thead>
                    <tr class="border-b border-up-border-subtle text-xs uppercase text-up-text-muted">
                        <th class="py-3 px-4">Nama Bank</th>
                        <th class="py-3 px-4">Berkas Sumber</th>
                        <th class="py-3 px-4">Akun COA</th>
                        <th class="py-3 px-4">Periode Mutasi</th>
                        <th class="py-3 px-4 text-center">Total Baris</th>
                        <th class="py-3 px-4 text-center">Tingkat Kecocokan</th>
                        <th class="py-3 px-4">Tanggal Import</th>
                        <th class="py-3 px-4 text-center">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-up-border-subtle">
                    @if($rekonsiliasiList)
                        @forelse($rekonsiliasiList as $rk)
                            <tr class="hover:bg-up-bg-hover/60 transition-colors">
                                <td class="py-3 px-4 font-bold text-up-text">
                                    <div class="flex items-center gap-2">
                                        <span class="w-2 h-2 rounded-full shrink-0 {{ $rk->total_matched === $rk->total_baris_bank ? 'bg-emerald-500' : 'bg-amber-500' }}" aria-hidden="true"></span>
                                        <span>{{ $rk->nama_bank }}</span>
                                    </div>
                                </td>
                                <td class="py-3 px-4 text-up-text-secondary">
                                    <span class="px-2 py-0.5 rounded text-xs uppercase font-mono bg-up-bg-muted border border-up-border text-up-text-secondary mr-1">{{ $rk->format_file }}</span>
                                    {{ $rk->nama_file }}
                                </td>
                                <td class="py-3 px-4 font-mono text-up-text-secondary">{{ $rk->akun?->kode }} - {{ $rk->akun?->nama }}</td>
                                <td class="py-3 px-4 text-up-text-muted font-mono">{{ $rk->periode_dari->format('d/m/Y') }} s/d {{ $rk->periode_sampai->format('d/m/Y') }}</td>
                                <td class="py-3 px-4 text-center font-mono">{{ $rk->total_baris_bank }}</td>
                                <td class="py-3 px-4 text-center">
                                    <span class="font-bold tabular-nums font-mono {{ $rk->total_matched === $rk->total_baris_bank ? 'text-emerald-600 dark:text-emerald-400' : 'text-amber-600 dark:text-amber-400' }}">
                                        {{ $rk->total_matched }} / {{ $rk->total_baris_bank }} ({{ $rk->total_baris_bank > 0 ? round(($rk->total_matched / $rk->total_baris_bank) * 100) : 0 }}%)
                                    </span>
                                </td>
                                <td class="py-3 px-4 text-up-text-muted font-mono">{{ $rk->created_at->format('d/m/Y H:i') }}</td>
                                <td class="py-3 px-4 text-center">
                                    <button type="button" wire:click="pilihRekonsiliasi({{ $rk->id }})"
                                        class="min-h-[32px] px-3 py-1.5 rounded-lg bg-up-primary/12 hover:bg-up-primary/20 border border-up-primary/25 text-up-primary text-xs font-bold cursor-pointer">
                                        Buka Rincian
                                    </button>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="8" class="py-8">
                                    <x-ui.empty-state size="sm" icon="document" title="Belum Ada Data Rekonsiliasi"
                                        description="Klik 'Import Rekening Koran (PDF / CSV)' untuk memulai." />
                                </td>
                            </tr>
                        @endforelse
                    @endif
                </tbody>
            </table>
        </x-ui.dual-scroll>
    </x-ui.card>
</div>
