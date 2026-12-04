<div class="space-y-4">
    <x-ui.card>
        <div class="flex flex-col md:flex-row items-stretch md:items-end justify-between gap-3">
            <div class="flex flex-col sm:flex-row items-stretch sm:items-end gap-3 flex-1">
                <div class="min-w-[240px] flex-1">
                    <label for="bb-akun" class="block text-xs font-bold text-up-text-muted mb-1">Pilih Akun (COA):</label>
                    <select id="bb-akun" wire:model.live="selectedBukuBesarAkunId"
                        class="w-full px-3 py-2 rounded-xl border border-up-border bg-up-bg-surface text-up-text text-base sm:text-xs font-medium focus:border-up-primary focus:outline-none min-h-[40px]">
                        @foreach($akunJurnalOptions as $opt)
                            <option value="{{ $opt->id }}">
                                {{ $opt->kode }} &mdash; {{ $opt->nama }} ({{ ucfirst($opt->tipe) }})
                            </option>
                        @endforeach
                    </select>
                </div>

                <div class="flex items-center gap-2">
                    <div>
                        <label for="bb-dari" class="block text-xs font-bold text-up-text-muted mb-1">Dari:</label>
                        <input id="bb-dari" type="date" wire:model.live="bukuBesarDari"
                            class="px-2.5 py-1.5 rounded-xl border border-up-border bg-up-bg-surface text-up-text text-base sm:text-xs font-mono focus:border-up-primary focus:outline-none min-h-[40px]">
                    </div>
                    <div>
                        <label for="bb-sampai" class="block text-xs font-bold text-up-text-muted mb-1">Sampai:</label>
                        <input id="bb-sampai" type="date" wire:model.live="bukuBesarSampai"
                            class="px-2.5 py-1.5 rounded-xl border border-up-border bg-up-bg-surface text-up-text text-base sm:text-xs font-mono focus:border-up-primary focus:outline-none min-h-[40px]">
                    </div>
                </div>
            </div>

            @can('laporan.cabang')
                <div class="flex items-center gap-2 shrink-0">
                    <button type="button" wire:click="exportLaporan('buku_besar', 'xlsx')" class="px-3 py-2 rounded-xl bg-up-bg-muted hover:bg-up-bg-hover border border-up-border text-up-text font-semibold text-xs whitespace-nowrap cursor-pointer transition-colors min-h-[40px]">
                        Export Excel
                    </button>
                    <button type="button" wire:click="exportLaporan('buku_besar', 'csv')" class="px-3 py-2 rounded-xl bg-up-bg-muted hover:bg-up-bg-hover border border-up-border text-up-text font-semibold text-xs whitespace-nowrap cursor-pointer transition-colors min-h-[40px]">
                        Export CSV
                    </button>
                </div>
            @endcan
        </div>
    </x-ui.card>

    @if($bukuBesarData)
        @php $bAkun = $bukuBesarData['akun']; @endphp
        <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-3">
            <div class="ui-v2 p-4 rounded-2xl bg-up-bg-surface border border-up-border">
                <span class="text-xs uppercase font-bold text-up-text-muted block mb-1">Akun Terpilih</span>
                <div class="font-bold text-up-text text-sm truncate">{{ $bAkun->nama }}</div>
                <div class="font-mono text-xs text-up-primary mt-0.5">{{ $bAkun->kode }} &middot; Saldo Normal: {{ strtoupper($bAkun->saldo_normal) }}</div>
            </div>

            <div class="ui-v2 p-4 rounded-2xl bg-up-bg-surface border border-up-border">
                <span class="text-xs uppercase font-bold text-up-text-muted block mb-1">Saldo Awal (sebelum {{ \Carbon\Carbon::parse($bukuBesarData['dari'])->format('d/m/Y') }})</span>
                <div class="font-bold text-up-text text-sm tabular-nums font-mono">
                    Rp {{ number_format($bukuBesarData['saldo_awal'], 0, ',', '.') }}
                </div>
                <span class="text-xs text-up-text-muted">Saldo kumulatif awal</span>
            </div>

            <div class="ui-v2 p-4 rounded-2xl bg-up-bg-surface border border-up-border">
                <span class="text-xs uppercase font-bold text-up-text-muted block mb-1">Total Mutasi Periode</span>
                <div class="text-xs space-y-1 font-mono tabular-nums">
                    <div class="flex justify-between text-amber-600 dark:text-amber-400 font-semibold">
                        <span>Debit (+):</span>
                        <span>Rp {{ number_format($bukuBesarData['total_debit'], 0, ',', '.') }}</span>
                    </div>
                    <div class="flex justify-between text-emerald-600 dark:text-emerald-400 font-semibold">
                        <span>Kredit (-):</span>
                        <span>Rp {{ number_format($bukuBesarData['total_kredit'], 0, ',', '.') }}</span>
                    </div>
                </div>
            </div>

            <div class="ui-v2 p-4 rounded-2xl bg-up-bg-surface border border-up-border">
                <span class="text-xs uppercase font-bold text-up-text-muted block mb-1">Saldo Akhir</span>
                <div class="font-bold text-base tabular-nums font-mono {{ $bukuBesarData['saldo_akhir'] >= 0 ? 'text-emerald-600 dark:text-emerald-400' : 'text-red-600 dark:text-red-400' }}">
                    Rp {{ number_format($bukuBesarData['saldo_akhir'], 0, ',', '.') }}
                </div>
                <span class="text-xs text-up-text-muted font-mono">Per {{ \Carbon\Carbon::parse($bukuBesarData['sampai'])->format('d/m/Y') }}</span>
            </div>
        </div>

        <x-ui.data-table :headers="['Tanggal', 'No. Jurnal', 'Sumber', 'Deskripsi / Keterangan', 'Debit', 'Kredit', 'Saldo Berjalan']">
            @forelse($bukuBesarData['mutasi'] as $m)
                <tr class="hover:bg-up-bg-hover/60 transition-colors text-xs">
                    <td class="py-3 px-4 font-mono text-up-text-secondary whitespace-nowrap">{{ $m['tanggal'] }}</td>
                    <td class="py-3 px-4 font-mono font-bold text-up-text whitespace-nowrap">{{ $m['no_jurnal'] }}</td>
                    <td class="py-3 px-4"><x-ui.badge :status="$m['sumber']" size="sm" /></td>
                    <td class="py-3 px-4 text-up-text">
                        {{ $m['deskripsi'] }}
                        @if(!empty($m['user']))
                            <span class="block text-xs text-up-text-muted">Oleh: {{ $m['user'] }}</span>
                        @endif
                    </td>
                    <td class="py-3 px-4 tabular-nums font-mono {{ $m['debit'] > 0 ? 'text-amber-600 dark:text-amber-400 font-semibold' : 'text-up-text-muted' }}">
                        {{ $m['debit'] > 0 ? 'Rp '.number_format($m['debit'], 0, ',', '.') : '-' }}
                    </td>
                    <td class="py-3 px-4 tabular-nums font-mono {{ $m['kredit'] > 0 ? 'text-emerald-600 dark:text-emerald-400 font-semibold' : 'text-up-text-muted' }}">
                        {{ $m['kredit'] > 0 ? 'Rp '.number_format($m['kredit'], 0, ',', '.') : '-' }}
                    </td>
                    <td class="py-3 px-4 tabular-nums font-mono font-bold text-up-text">
                        Rp {{ number_format($m['saldo'], 0, ',', '.') }}
                    </td>
                </tr>
            @empty
                <tr>
                    <td colspan="7" class="py-10">
                        <x-ui.empty-state size="sm" icon="document" title="Tidak Ada Mutasi"
                            description="Tidak ada mutasi transaksi pada periode ini untuk akun {{ $bAkun->nama }} ({{ $bAkun->kode }})." />
                    </td>
                </tr>
            @endforelse
        </x-ui.data-table>
    @endif
</div>
