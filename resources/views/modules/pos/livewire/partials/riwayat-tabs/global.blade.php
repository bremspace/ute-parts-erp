<x-ui.dual-scroll>
    {{-- Desktop Table --}}
    <div x-show="view === 'list' && isDesktop" x-cloak class="hidden md:block">
        <table class="w-full text-left text-xs min-w-[860px]">
            <thead>
                <tr class="border-b border-up-border text-up-text-muted uppercase text-[11px] tracking-wider bg-up-bg-muted/60 whitespace-nowrap">
                    <th class="py-3 px-4 font-semibold">No Referensi</th>
                    <th class="py-3 px-4 font-semibold">Jenis Transaksi</th>
                    <th class="py-3 px-4 font-semibold">Waktu</th>
                    <th class="py-3 px-4 font-semibold">Pihak / Keterangan</th>
                    <th class="py-3 px-4 font-semibold">Operator / Kasir</th>
                    <th class="py-3 px-4 font-semibold">Metode</th>
                    <th class="py-3 px-4 font-semibold text-right">Nominal Arus Kas</th>
                    <th class="py-3 px-4 font-semibold text-center">Status</th>
                    <th class="py-3 px-4 font-semibold text-right">Aksi</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-up-border-subtle">
                @forelse($dataList as $row)
                    @php
                        $waktuCarbon = $row->waktu ? \Illuminate\Support\Carbon::parse($row->waktu) : null;
                        $isVoid = $row->status === 'void';
                    @endphp
                    <tr class="hover:bg-up-bg-muted/40 transition-colors whitespace-nowrap {{ $isVoid ? 'bg-rose-500/[0.04]' : '' }}">
                        <td class="py-3 px-4 font-mono font-bold {{ $isVoid ? 'text-rose-600 dark:text-rose-400 line-through decoration-rose-500/70' : 'text-up-text' }}">
                            {{ $row->no_referensi }}
                        </td>
                        <td class="py-3 px-4">
                            @switch($row->jenis)
                                @case('pos')
                                    <span class="inline-flex items-center gap-1.5 px-2.5 py-0.5 rounded-full text-[11px] font-semibold bg-up-primary/12 text-up-primary border border-up-primary/25">
                                        Kasir POS
                                    </span>
                                    @break
                                @case('online')
                                    <span class="inline-flex items-center gap-1.5 px-2.5 py-0.5 rounded-full text-[11px] font-semibold bg-indigo-500/12 text-indigo-700 dark:text-indigo-300 border border-indigo-500/25">
                                        Online ({{ $row->operator }})
                                    </span>
                                    @break
                                @case('servis')
                                    <span class="inline-flex items-center gap-1.5 px-2.5 py-0.5 rounded-full text-[11px] font-semibold bg-teal-500/12 text-teal-700 dark:text-teal-300 border border-teal-500/25">
                                        Servis Gadget
                                    </span>
                                    @break
                                @case('mutasi_masuk')
                                    <span class="inline-flex items-center gap-1.5 px-2.5 py-0.5 rounded-full text-[11px] font-semibold bg-emerald-500/12 text-emerald-700 dark:text-emerald-400 border border-emerald-500/25">
                                        Kas Masuk
                                    </span>
                                    @break
                                @case('mutasi_keluar')
                                    <span class="inline-flex items-center gap-1.5 px-2.5 py-0.5 rounded-full text-[11px] font-semibold bg-rose-500/12 text-rose-700 dark:text-rose-400 border border-rose-500/25">
                                        Kas Keluar
                                    </span>
                                    @break
                                @case('retur')
                                    <span class="inline-flex items-center gap-1.5 px-2.5 py-0.5 rounded-full text-[11px] font-semibold bg-amber-500/12 text-amber-700 dark:text-amber-300 border border-amber-500/25">
                                        ↩ Retur Konsumen
                                    </span>
                                    @break
                                @case('retur_pembelian')
                                    <span class="inline-flex items-center gap-1.5 px-2.5 py-0.5 rounded-full text-[11px] font-semibold bg-sky-500/12 text-sky-700 dark:text-sky-300 border border-sky-500/25">
                                        ↩ Retur Supplier
                                    </span>
                                    @break
                                @case('pembelian')
                                    <span class="inline-flex items-center gap-1.5 px-2.5 py-0.5 rounded-full text-[11px] font-semibold bg-sky-500/12 text-sky-700 dark:text-sky-300 border border-sky-500/25">
                                        Pembelian PO
                                    </span>
                                    @break
                            @endswitch
                        </td>
                        <td class="py-3 px-4 text-up-text-secondary tabular-nums">
                            {{ $waktuCarbon ? $waktuCarbon->format('d/m/Y H:i') : '-' }}
                        </td>
                        <td class="py-3 px-4">
                            <div class="font-medium text-up-text">{{ $row->pihak }}</div>
                            @if(!empty($row->deskripsi))
                                <div class="text-[11px] text-up-text-muted truncate max-w-[200px]" title="{{ $row->deskripsi }}">
                                    {{ $row->deskripsi }}
                                </div>
                            @endif
                        </td>
                        <td class="py-3 px-4 text-up-text-secondary">
                            {{ $row->operator }}
                        </td>
                        <td class="py-3 px-4">
                            <span class="px-2 py-0.5 rounded-md text-[11px] font-bold uppercase {{ in_array(strtolower($row->metode), ['tunai', 'kas laci']) ? 'bg-emerald-500/12 text-emerald-700 dark:text-emerald-400' : (strtolower($row->metode) === 'piutang' ? 'bg-amber-500/12 text-amber-700 dark:text-amber-300 border border-amber-500/25' : 'bg-up-bg-muted text-up-text-secondary') }}">
                                {{ $row->metode }}
                            </span>
                        </td>
                        <td class="py-3 px-4 text-right font-bold tabular-nums {{ $isVoid ? 'line-through decoration-rose-500/70' : '' }}">
                            @if($row->arah_kas === 'keluar')
                                <span class="text-rose-600 dark:text-rose-400">- Rp {{ number_format($row->nominal, 0, ',', '.') }}</span>
                            @else
                                <span class="text-emerald-600 dark:text-emerald-400">+ Rp {{ number_format($row->nominal, 0, ',', '.') }}</span>
                            @endif
                        </td>
                        <td class="py-3 px-4 text-center">
                            @if($isVoid)
                                <span class="px-2 py-0.5 rounded-full text-[11px] font-bold bg-rose-500/12 text-rose-700 dark:text-rose-400 border border-rose-500/25">
                                    VOID
                                </span>
                            @else
                                <span class="px-2 py-0.5 rounded-full text-[11px] font-semibold {{ in_array(strtolower($row->status), ['selesai', 'lunas', 'kas masuk']) ? 'bg-emerald-500/12 text-emerald-700 dark:text-emerald-400' : 'bg-up-bg-muted text-up-text-secondary' }}">
                                    {{ ucfirst($row->status) }}
                                </span>
                            @endif
                        </td>
                        <td class="py-3 px-4 text-right">
                            <div class="flex items-center justify-end gap-1.5">
                                @if($row->jenis === 'pos' || $row->jenis === 'online')
                                    <button type="button" wire:click="lihatDetailTransaksi({{ $row->target_id }})" class="min-h-[34px] px-2.5 py-1 rounded-lg bg-up-bg-muted hover:bg-up-bg-hover text-up-text text-[11px] font-semibold border border-up-border-subtle transition-colors cursor-pointer" title="Lihat Detail Transaksi">Detail</button>
                                    <button type="button" wire:click="bukaRiwayat('transaksi', {{ $row->target_id }})" class="min-h-[34px] px-2.5 py-1 rounded-lg bg-up-bg-muted hover:bg-up-bg-hover text-up-text-secondary hover:text-up-text text-[11px] font-semibold transition-colors cursor-pointer" title="Audit / Log Aktivitas Transaksi">Log</button>
                                    <button type="button" wire:click="cetakUlangStruk('{{ $row->jenis }}', {{ $row->target_id }})" class="min-h-[34px] min-w-[34px] p-1.5 rounded-lg bg-up-bg-muted hover:bg-up-bg-hover text-up-text-secondary hover:text-up-text transition-colors cursor-pointer inline-flex items-center justify-center" title="Cetak Ulang Struk" aria-label="Cetak Ulang Struk">
                                        <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.75" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M17 17h2a2 2 0 002-2v-4a2 2 0 00-2-2H5a2 2 0 00-2 2v4a2 2 0 002 2h2m2 4h6a2 2 0 002-2v-4a2 2 0 00-2-2H9a2 2 0 00-2 2v4a2 2 0 002 2zm8-12V5a2 2 0 00-2-2H9a2 2 0 00-2 2v4h10z"/></svg>
                                    </button>
                                @elseif($row->jenis === 'servis')
                                    <button type="button" wire:click="lihatDetailServis({{ $row->target_id }})" class="min-h-[34px] px-2.5 py-1 rounded-lg bg-teal-500/12 hover:bg-teal-500/20 text-teal-700 dark:text-teal-300 text-[11px] font-semibold transition-colors cursor-pointer" title="Lihat Detail Rekap Servis">Detail</button>
                                    <button type="button" wire:click="bukaRiwayat('servis', {{ $row->target_id }})" class="min-h-[34px] px-2.5 py-1 rounded-lg bg-up-bg-muted hover:bg-up-bg-hover text-up-text-secondary hover:text-up-text text-[11px] font-semibold transition-colors cursor-pointer" title="Audit / Log Aktivitas Servis">Log</button>
                                    <button type="button" wire:click="cetakUlangStruk('servis', {{ $row->target_id }})" class="min-h-[34px] min-w-[34px] p-1.5 rounded-lg bg-up-bg-muted hover:bg-up-bg-hover text-up-text-secondary hover:text-up-text transition-colors cursor-pointer inline-flex items-center justify-center" title="Cetak Ulang Nota Servis" aria-label="Cetak Ulang Nota Servis">
                                        <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.75" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M17 17h2a2 2 0 002-2v-4a2 2 0 00-2-2H5a2 2 0 00-2 2v4a2 2 0 002 2h2m2 4h6a2 2 0 002-2v-4a2 2 0 00-2-2H9a2 2 0 00-2 2v4a2 2 0 002 2zm8-12V5a2 2 0 00-2-2H9a2 2 0 00-2 2v4h10z"/></svg>
                                    </button>
                                @elseif(str_starts_with($row->jenis, 'mutasi'))
                                    <button type="button" wire:click="lihatDetailMutasi({{ $row->target_id }})" class="min-h-[34px] px-2.5 py-1 rounded-lg bg-up-bg-muted hover:bg-up-bg-hover text-up-text text-[11px] font-semibold transition-colors cursor-pointer" title="Lihat Detail Mutasi Kas">Detail</button>
                                @elseif($row->jenis === 'retur')
                                    <button type="button" wire:click="lihatDetailRetur({{ $row->target_id }})" class="min-h-[34px] px-2.5 py-1 rounded-lg bg-amber-500/12 hover:bg-amber-500/20 text-amber-700 dark:text-amber-300 text-[11px] font-semibold transition-colors cursor-pointer" title="Lihat Detail Retur">Detail</button>
                                    <button type="button" wire:click="bukaRiwayat('retur_penjualan', {{ $row->target_id }})" class="min-h-[34px] px-2.5 py-1 rounded-lg bg-up-bg-muted hover:bg-up-bg-hover text-up-text-secondary hover:text-up-text text-[11px] font-semibold transition-colors cursor-pointer" title="Audit / Log Aktivitas Retur">Log</button>
                                    <button type="button" wire:click="cetakUlangStruk('retur', {{ $row->target_id }})" class="min-h-[34px] min-w-[34px] p-1.5 rounded-lg bg-up-bg-muted hover:bg-up-bg-hover text-up-text-secondary hover:text-up-text transition-colors cursor-pointer inline-flex items-center justify-center" title="Cetak Struk Retur" aria-label="Cetak Struk Retur">
                                        <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.75" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M17 17h2a2 2 0 002-2v-4a2 2 0 00-2-2H5a2 2 0 00-2 2v4a2 2 0 002 2h2m2 4h6a2 2 0 002-2v-4a2 2 0 00-2-2H9a2 2 0 00-2 2v4a2 2 0 002 2zm8-12V5a2 2 0 00-2-2H9a2 2 0 00-2 2v4h10z"/></svg>
                                    </button>
                                @elseif($row->jenis === 'retur_pembelian')
                                    <button type="button" wire:click="lihatDetailReturPembelian({{ $row->target_id }})" class="min-h-[34px] px-2.5 py-1 rounded-lg bg-sky-500/12 hover:bg-sky-500/20 text-sky-700 dark:text-sky-300 text-[11px] font-semibold transition-colors cursor-pointer">Detail</button>
                                    <button type="button" wire:click="cetakUlangStruk('retur_pembelian', {{ $row->target_id }})" class="min-h-[34px] min-w-[34px] p-1.5 rounded-lg bg-up-bg-muted hover:bg-up-bg-hover text-up-text-secondary hover:text-up-text transition-colors cursor-pointer inline-flex items-center justify-center" aria-label="Cetak Struk Retur Pembelian">
                                        <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.75" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M17 17h2a2 2 0 002-2v-4a2 2 0 00-2-2H5a2 2 0 00-2 2v4a2 2 0 002 2h2m2 4h6a2 2 0 002-2v-4a2 2 0 00-2-2H9a2 2 0 00-2 2v4a2 2 0 002 2zm8-12V5a2 2 0 00-2-2H9a2 2 0 00-2 2v4h10z"/></svg>
                                    </button>
                                @elseif($row->jenis === 'pembelian')
                                    <button type="button" wire:click="lihatDetailPembelian({{ $row->target_id }})" class="min-h-[34px] px-2.5 py-1 rounded-lg bg-sky-500/12 hover:bg-sky-500/20 text-sky-700 dark:text-sky-300 text-[11px] font-semibold transition-colors cursor-pointer">Detail</button>
                                @endif
                            </div>
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="9" class="py-10 text-center">
                            <x-ui.empty-state
                                title="Tidak Ada Riwayat Transaksi"
                                description="Tidak ada transaksi yang cocok untuk rentang tanggal dan filter terpilih."
                            />
                        </td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>

    {{-- Cards / Mobile List Mode --}}
    <div x-show="view === 'grid' || !isDesktop" x-cloak :class="view === 'grid' ? 'grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 xl:grid-cols-4 gap-3.5 p-3.5' : 'block divide-y divide-up-border-subtle'">
        @forelse($dataList as $row)
            @php
                $waktuCarbon = $row->waktu ? \Illuminate\Support\Carbon::parse($row->waktu) : null;
                $isVoid = $row->status === 'void';
            @endphp
            <div
                :class="view === 'grid'
                    ? 'rounded-2xl border border-up-border bg-up-bg-input/60 hover:border-up-primary/40 p-4 space-y-3 transition-colors duration-150 flex flex-col justify-between'
                    : 'p-3.5 sm:p-4 hover:bg-up-bg-muted/30 transition-colors space-y-2.5'"
            >
                <div class="space-y-3">
                    <div class="flex items-start justify-between gap-2.5">
                        <div class="min-w-0 flex-1">
                            <div class="flex items-center gap-1.5 flex-wrap">
                                <span class="font-mono font-bold text-xs {{ $isVoid ? 'text-rose-600 dark:text-rose-400 line-through decoration-rose-500/70' : 'text-up-text' }} truncate">
                                    {{ $row->no_referensi }}
                                </span>
                                @if($isVoid)
                                    <span class="px-1.5 py-0.5 rounded text-[11px] font-bold uppercase bg-rose-500/15 text-rose-700 dark:text-rose-400 border border-rose-500/30">
                                        VOID
                                    </span>
                                @endif
                            </div>
                            <div class="flex items-center gap-1.5 text-[11px] text-up-text-muted tabular-nums mt-0.5">
                                <svg class="w-3.5 h-3.5 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.75" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z"/></svg>
                                <span>{{ $waktuCarbon ? $waktuCarbon->format('d/m/Y H:i') : '-' }}</span>
                            </div>
                        </div>

                        <div class="flex flex-col items-end gap-1 shrink-0">
                            @if(!$isVoid)
                                <span class="px-2 py-0.5 rounded-full text-[11px] font-semibold {{ in_array(strtolower($row->status), ['selesai', 'lunas', 'kas masuk']) ? 'bg-emerald-500/12 text-emerald-700 dark:text-emerald-400 border border-emerald-500/25' : 'bg-up-bg-muted text-up-text-secondary border border-up-border' }}">
                                    {{ ucfirst($row->status) }}
                                </span>
                            @endif
                            <span class="px-2 py-0.5 rounded text-[11px] font-bold uppercase {{ in_array(strtolower($row->metode), ['tunai', 'kas laci']) ? 'bg-emerald-500/12 text-emerald-700 dark:text-emerald-400' : 'bg-up-bg-muted text-up-text-secondary' }}">
                                {{ $row->metode }}
                            </span>
                        </div>
                    </div>

                    <div :class="view === 'grid' ? 'p-3 rounded-xl bg-up-bg-muted/60 border border-up-border-subtle space-y-2' : 'flex items-center justify-between gap-2'">
                        <div class="flex items-center justify-between gap-2 w-full">
                            <div>
                                @switch($row->jenis)
                                    @case('pos')
                                        <span class="inline-flex items-center px-2 py-0.5 rounded-md text-[11px] font-bold bg-up-primary/12 text-up-primary border border-up-primary/25">POS</span>
                                        @break
                                    @case('online')
                                        <span class="inline-flex items-center px-2 py-0.5 rounded-md text-[11px] font-bold bg-indigo-500/12 text-indigo-700 dark:text-indigo-300 border border-indigo-500/25">Online</span>
                                        @break
                                    @case('servis')
                                        <span class="inline-flex items-center px-2 py-0.5 rounded-md text-[11px] font-bold bg-teal-500/12 text-teal-700 dark:text-teal-300 border border-teal-500/25">Servis</span>
                                        @break
                                    @case('mutasi_masuk')
                                        <span class="inline-flex items-center px-2 py-0.5 rounded-md text-[11px] font-bold bg-emerald-500/12 text-emerald-700 dark:text-emerald-400 border border-emerald-500/25">Kas Masuk</span>
                                        @break
                                    @case('mutasi_keluar')
                                        <span class="inline-flex items-center px-2 py-0.5 rounded-md text-[11px] font-bold bg-rose-500/12 text-rose-700 dark:text-rose-400 border border-rose-500/25">Kas Keluar</span>
                                        @break
                                    @case('retur')
                                        <span class="inline-flex items-center px-2 py-0.5 rounded-md text-[11px] font-bold bg-amber-500/12 text-amber-700 dark:text-amber-300 border border-amber-500/25">↩ Retur</span>
                                        @break
                                    @case('retur_pembelian')
                                        <span class="inline-flex items-center px-2 py-0.5 rounded-md text-[11px] font-bold bg-sky-500/12 text-sky-700 dark:text-sky-300 border border-sky-500/25">↩ Retur Supplier</span>
                                        @break
                                    @case('pembelian')
                                        <span class="inline-flex items-center px-2 py-0.5 rounded-md text-[11px] font-bold bg-sky-500/12 text-sky-700 dark:text-sky-300 border border-sky-500/25">Pembelian PO</span>
                                        @break
                                @endswitch
                            </div>

                            <div class="text-right">
                                <span class="text-[11px] uppercase tracking-wider text-up-text-muted block font-semibold" x-show="view === 'grid'">Arus Kas</span>
                                @if($row->arah_kas === 'keluar')
                                    <span class="text-rose-600 dark:text-rose-400 font-bold tabular-nums {{ $isVoid ? 'line-through decoration-rose-500/70' : '' }}" :class="view === 'grid' ? 'text-base' : 'text-sm'">
                                        - Rp {{ number_format($row->nominal, 0, ',', '.') }}
                                    </span>
                                @else
                                    <span class="text-emerald-600 dark:text-emerald-400 font-bold tabular-nums {{ $isVoid ? 'line-through decoration-rose-500/70' : '' }}" :class="view === 'grid' ? 'text-base' : 'text-sm'">
                                        + Rp {{ number_format($row->nominal, 0, ',', '.') }}
                                    </span>
                                @endif
                            </div>
                        </div>

                        <div class="text-xs space-y-1 pt-1.5 border-t border-up-border-subtle" x-show="view === 'grid'">
                            <div class="flex justify-between items-center text-[11px]">
                                <span class="text-up-text-muted">Pihak:</span>
                                <span class="text-up-text font-medium truncate max-w-[170px]" title="{{ $row->pihak }}">{{ $row->pihak }}</span>
                            </div>
                            <div class="flex justify-between items-center text-[11px]">
                                <span class="text-up-text-muted">Operator:</span>
                                <span class="text-up-text-secondary font-medium truncate max-w-[150px]">{{ $row->operator }}</span>
                            </div>
                            @if(!empty($row->deskripsi))
                                <div class="text-[11px] text-up-text-muted truncate pt-0.5" title="{{ $row->deskripsi }}">
                                    {{ $row->deskripsi }}
                                </div>
                            @endif
                        </div>
                    </div>

                    <div class="flex items-center justify-between text-xs text-up-text-secondary" x-show="view !== 'grid'">
                        <span class="inline-flex items-center gap-1.5 truncate max-w-[200px]">
                            <svg class="w-3.5 h-3.5 shrink-0 text-up-text-muted" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.75" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M16 7a4 4 0 11-8 0 4 4 0 018 0zM12 14a7 7 0 00-7 7h14a7 7 0 00-7-7z"/></svg>
                            <span class="truncate">{{ $row->pihak }}</span>
                        </span>
                        <span class="text-up-text-muted text-[11px]">Op: {{ $row->operator }}</span>
                    </div>
                </div>

                {{-- Action Bar --}}
                <div class="flex items-center gap-1.5 pt-2 border-t border-up-border-subtle flex-wrap">
                    @if($row->jenis === 'pos' || $row->jenis === 'online')
                        <button type="button" wire:click="lihatDetailTransaksi({{ $row->target_id }})" class="flex-1 min-w-[70px] py-2 rounded-xl bg-up-bg-muted hover:bg-up-bg-hover border border-up-border text-up-text font-bold text-xs cursor-pointer min-h-[44px] flex items-center justify-center transition-colors active:scale-95">Detail</button>
                        <button type="button" wire:click="bukaRiwayat('transaksi', {{ $row->target_id }})" class="px-3 py-2 rounded-xl bg-up-bg-muted hover:bg-up-bg-hover border border-up-border text-up-text-secondary hover:text-up-text text-xs font-bold transition-colors cursor-pointer min-h-[44px] flex items-center justify-center active:scale-95" title="Audit / Log Aktivitas Transaksi">Log</button>
                        <button type="button" wire:click="cetakUlangStruk('{{ $row->jenis }}', {{ $row->target_id }})" class="px-3 py-2 rounded-xl bg-up-bg-muted hover:bg-up-bg-hover border border-up-border text-up-text-secondary hover:text-up-text cursor-pointer min-h-[44px] min-w-[44px] flex items-center justify-center transition-colors active:scale-95" title="Cetak Ulang Struk" aria-label="Cetak Ulang Struk">
                            <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.75" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M17 17h2a2 2 0 002-2v-4a2 2 0 00-2-2H5a2 2 0 00-2 2v4a2 2 0 002 2h2m2 4h6a2 2 0 002-2v-4a2 2 0 00-2-2H9a2 2 0 00-2 2v4a2 2 0 002 2zm8-12V5a2 2 0 00-2-2H9a2 2 0 00-2 2v4h10z"/></svg>
                        </button>
                    @elseif($row->jenis === 'servis')
                        <button type="button" wire:click="lihatDetailServis({{ $row->target_id }})" class="flex-1 min-w-[70px] py-2 rounded-xl bg-teal-500/12 hover:bg-teal-500/20 border border-teal-500/25 text-teal-700 dark:text-teal-300 font-bold text-xs cursor-pointer min-h-[44px] flex items-center justify-center transition-colors active:scale-95">Detail</button>
                        <button type="button" wire:click="bukaRiwayat('servis', {{ $row->target_id }})" class="px-3 py-2 rounded-xl bg-up-bg-muted hover:bg-up-bg-hover border border-up-border text-up-text-secondary hover:text-up-text text-xs font-bold transition-colors cursor-pointer min-h-[44px] flex items-center justify-center active:scale-95" title="Audit / Log Aktivitas Servis">Log</button>
                        <button type="button" wire:click="cetakUlangStruk('servis', {{ $row->target_id }})" class="px-3 py-2 rounded-xl bg-up-bg-muted hover:bg-up-bg-hover border border-up-border text-up-text-secondary hover:text-up-text cursor-pointer min-h-[44px] min-w-[44px] flex items-center justify-center transition-colors active:scale-95" title="Cetak Ulang Nota Servis" aria-label="Cetak Ulang Nota Servis">
                            <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.75" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M17 17h2a2 2 0 002-2v-4a2 2 0 00-2-2H5a2 2 0 00-2 2v4a2 2 0 002 2h2m2 4h6a2 2 0 002-2v-4a2 2 0 00-2-2H9a2 2 0 00-2 2v4a2 2 0 002 2zm8-12V5a2 2 0 00-2-2H9a2 2 0 00-2 2v4h10z"/></svg>
                        </button>
                    @elseif(str_starts_with($row->jenis, 'mutasi'))
                        <button type="button" wire:click="lihatDetailMutasi({{ $row->target_id }})" class="w-full py-2 rounded-xl bg-up-bg-muted hover:bg-up-bg-hover border border-up-border text-up-text font-bold text-xs cursor-pointer min-h-[44px] flex items-center justify-center transition-colors active:scale-95">Detail Mutasi</button>
                    @elseif($row->jenis === 'retur')
                        <button type="button" wire:click="lihatDetailRetur({{ $row->target_id }})" class="flex-1 min-w-[70px] py-2 rounded-xl bg-amber-500/12 hover:bg-amber-500/20 border border-amber-500/25 text-amber-700 dark:text-amber-300 font-bold text-xs cursor-pointer min-h-[44px] flex items-center justify-center transition-colors active:scale-95">Detail Retur</button>
                        <button type="button" wire:click="bukaRiwayat('retur_penjualan', {{ $row->target_id }})" class="px-3 py-2 rounded-xl bg-up-bg-muted hover:bg-up-bg-hover border border-up-border text-up-text-secondary hover:text-up-text text-xs font-bold transition-colors cursor-pointer min-h-[44px] flex items-center justify-center active:scale-95" title="Log Aktivitas">Log</button>
                        <button type="button" wire:click="cetakUlangStruk('retur', {{ $row->target_id }})" class="px-3 py-2 rounded-xl bg-up-bg-muted hover:bg-up-bg-hover border border-up-border text-up-text-secondary hover:text-up-text cursor-pointer min-h-[44px] min-w-[44px] flex items-center justify-center transition-colors active:scale-95" title="Cetak Struk Retur" aria-label="Cetak Struk Retur">
                            <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.75" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M17 17h2a2 2 0 002-2v-4a2 2 0 00-2-2H5a2 2 0 00-2 2v4a2 2 0 002 2h2m2 4h6a2 2 0 002-2v-4a2 2 0 00-2-2H9a2 2 0 00-2 2v4a2 2 0 002 2zm8-12V5a2 2 0 00-2-2H9a2 2 0 00-2 2v4h10z"/></svg>
                        </button>
                    @elseif($row->jenis === 'retur_pembelian')
                        <button type="button" wire:click="lihatDetailReturPembelian({{ $row->target_id }})" class="flex-1 min-w-[70px] py-2 rounded-xl bg-sky-500/12 hover:bg-sky-500/20 border border-sky-500/25 text-sky-700 dark:text-sky-300 font-bold text-xs cursor-pointer min-h-[44px] flex items-center justify-center transition-colors active:scale-95">Detail Retur</button>
                        <button type="button" wire:click="cetakUlangStruk('retur_pembelian', {{ $row->target_id }})" class="px-3 py-2 rounded-xl bg-up-bg-muted hover:bg-up-bg-hover border border-up-border text-up-text-secondary hover:text-up-text cursor-pointer min-h-[44px] min-w-[44px] flex items-center justify-center transition-colors active:scale-95" title="Cetak Struk Retur" aria-label="Cetak Struk Retur Pembelian">
                            <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.75" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M17 17h2a2 2 0 002-2v-4a2 2 0 00-2-2H5a2 2 0 00-2 2v4a2 2 0 002 2h2m2 4h6a2 2 0 002-2v-4a2 2 0 00-2-2H9a2 2 0 00-2 2v4a2 2 0 002 2zm8-12V5a2 2 0 00-2-2H9a2 2 0 00-2 2v4h10z"/></svg>
                        </button>
                    @elseif($row->jenis === 'pembelian')
                        <button type="button" wire:click="lihatDetailPembelian({{ $row->target_id }})" class="flex-1 min-w-[70px] py-2 rounded-xl bg-sky-500/12 hover:bg-sky-500/20 border border-sky-500/25 text-sky-700 dark:text-sky-300 font-bold text-xs cursor-pointer min-h-[44px] flex items-center justify-center transition-colors active:scale-95">Detail PO</button>
                    @endif
                </div>
            </div>
        @empty
            <div class="col-span-full py-10 text-center">
                <x-ui.empty-state
                    title="Tidak Ada Riwayat Transaksi"
                    description="Tidak ada transaksi yang cocok untuk rentang tanggal dan filter terpilih."
                />
            </div>
        @endforelse
    </div>
</x-ui.dual-scroll>
