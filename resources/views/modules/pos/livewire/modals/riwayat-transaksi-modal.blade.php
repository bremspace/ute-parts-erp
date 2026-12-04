{{-- MODAL: RIWAYAT TRANSAKSI HARI INI (.ui-v2 opaque) --}}
@if($showRiwayatTransaksiModal)
    <div
        class="ui-v2 fixed inset-0 z-50 flex items-end sm:items-center justify-center sm:p-4 bg-slate-950/65 overscroll-contain"
        role="dialog"
        aria-modal="true"
        aria-labelledby="riwayat-modal-title"
        @click.self="$wire.tutupRiwayatTransaksi()"
        @keydown.escape.window="$wire.tutupRiwayatTransaksi()"
    >
        <div class="w-full sm:max-w-4xl bg-up-bg-surface border-t sm:border border-up-border rounded-t-2xl sm:rounded-2xl max-h-[92dvh] sm:max-h-[86dvh] flex flex-col shadow-2xl overflow-hidden pb-[env(safe-area-inset-bottom)] sm:pb-0">
            <div class="sm:hidden pt-2.5 pb-1 flex justify-center shrink-0" aria-hidden="true">
                <span class="w-10 h-1 rounded-full bg-up-border-strong"></span>
            </div>

            <div class="px-5 py-3.5 border-b border-up-border flex items-center justify-between gap-2 shrink-0">
                <div class="flex items-center gap-2.5 min-w-0">
                    <div class="w-9 h-9 rounded-xl bg-up-primary/12 border border-up-primary/25 flex items-center justify-center text-up-primary shrink-0">
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="1.75" viewBox="0 0 24 24" aria-hidden="true">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2" />
                        </svg>
                    </div>
                    <div class="min-w-0">
                        <h3 id="riwayat-modal-title" class="text-sm sm:text-base font-bold text-up-text truncate">Riwayat Transaksi &amp; Retur Penjualan</h3>
                        <p class="text-xs text-up-text-muted truncate">Cari no. faktur atau transaksi selesai untuk retur / cetak ulang struk</p>
                    </div>
                </div>
                <button
                    type="button"
                    wire:click="tutupRiwayatTransaksi"
                    class="w-11 h-11 sm:w-9 sm:h-9 rounded-xl text-up-text-muted hover:text-up-text hover:bg-up-bg-muted transition-colors cursor-pointer flex items-center justify-center shrink-0"
                    aria-label="Tutup modal riwayat"
                >
                    <svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12" />
                    </svg>
                </button>
            </div>

            <div class="px-5 py-3 bg-up-bg-surface border-b border-up-border shrink-0 flex flex-col gap-2">
                <div class="relative flex items-center">
                    <input
                        type="text"
                        wire:model.live.debounce.300ms="riwayatSearch"
                        placeholder="Ketik No. Faktur (TRX-...) / Pelanggan / Kasir..."
                        class="ui-input-native w-full pl-10 pr-10 py-2.5 sm:py-2 rounded-xl bg-up-bg-input border border-up-border text-base sm:text-xs font-medium text-up-text placeholder:text-up-text-muted min-h-[44px] sm:min-h-[38px] focus:outline-none focus:border-up-primary focus:ring-2 focus:ring-up-primary/20"
                    />
                    <div class="absolute left-3 text-up-text-muted pointer-events-none">
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="1.75" viewBox="0 0 24 24" aria-hidden="true">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z" />
                        </svg>
                    </div>
                    @if($riwayatSearch)
                        <button
                            type="button"
                            wire:click="$set('riwayatSearch', '')"
                            class="absolute right-1.5 w-9 h-9 rounded-lg text-up-text-muted hover:text-up-text hover:bg-up-bg-muted flex items-center justify-center cursor-pointer"
                            aria-label="Hapus pencarian"
                        >
                            <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12" />
                            </svg>
                        </button>
                    @endif
                </div>

                <div class="flex items-center justify-between text-xs text-up-text-secondary">
                    <div class="flex items-center gap-1.5 font-medium">
                        <span>Transaksi Hari Ini:</span>
                        <span class="px-2 py-0.5 rounded-full bg-up-primary/12 text-up-primary font-bold tabular-nums text-[11px] border border-up-primary/25 leading-snug">
                            {{ $riwayatTransaksiHariIni->count() }}
                        </span>
                    </div>
                    @if($riwayatTransaksiHariIni->isNotEmpty())
                        <div class="text-xs font-medium">
                            Total Selesai: <span class="font-bold text-emerald-600 dark:text-emerald-400 tabular-nums">Rp {{ number_format($riwayatTransaksiHariIni->where('status', 'selesai')->sum('total_akhir'), 0, ',', '.') }}</span>
                        </div>
                    @endif
                </div>
            </div>

            <div class="p-4 sm:p-5 overflow-y-auto flex-1 overscroll-contain">
                @if($riwayatTransaksiHariIni->isEmpty())
                    <div class="py-10">
                        <x-ui.empty-state
                            title="Belum ada transaksi"
                            description="Transaksi hari ini di cabang ini akan muncul di sini."
                        />
                    </div>
                @else
                    {{-- Desktop Table View --}}
                    <div class="hidden sm:block overflow-x-auto min-w-full rounded-xl border border-up-border">
                        <table class="w-full text-left text-xs whitespace-nowrap">
                            <thead>
                                <tr class="border-b border-up-border bg-up-bg-muted text-up-text-muted uppercase text-[11px] font-semibold tracking-wider">
                                    <th class="py-3 px-3.5">No Transaksi</th>
                                    <th class="py-3 px-3.5">Sumber</th>
                                    <th class="py-3 px-3.5">Waktu</th>
                                    <th class="py-3 px-3.5">Kasir</th>
                                    <th class="py-3 px-3.5">Pelanggan</th>
                                    <th class="py-3 px-3.5 text-right">Total</th>
                                    <th class="py-3 px-3.5 text-center">Metode</th>
                                    <th class="py-3 px-3.5 text-center">Status</th>
                                    <th class="py-3 px-3.5 text-right">Aksi</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-up-border-subtle">
                                @foreach($riwayatTransaksiHariIni as $trx)
                                    @php
                                        $sumber = $trx->sumber;
                                        $sumberBadge = match(true) {
                                            $sumber === 'marketplace' => ['label' => 'Web Ute', 'class' => 'bg-up-primary/12 text-up-primary border border-up-primary/25'],
                                            str_starts_with((string) $sumber, 'channel:') => ['label' => strtoupper(str_replace('channel:', '', $sumber)), 'class' => 'bg-up-accent/12 text-up-accent border border-up-accent/25'],
                                            $sumber === 'servis' => ['label' => 'Servis', 'class' => 'bg-sky-500/12 text-sky-600 dark:text-sky-400 border border-sky-500/25'],
                                            default => ['label' => 'POS', 'class' => 'bg-up-bg-muted text-up-text-secondary border border-up-border'],
                                        };
                                    @endphp
                                    <tr class="hover:bg-up-bg-muted/50 transition-colors">
                                        <td class="py-3 px-3.5 font-mono font-bold text-up-text">{{ $trx->no_transaksi }}</td>
                                        <td class="py-3 px-3.5">
                                            <span class="px-2 py-0.5 rounded text-[11px] font-semibold uppercase leading-snug {{ $sumberBadge['class'] }}">
                                                {{ $sumberBadge['label'] }}
                                            </span>
                                        </td>
                                        <td class="py-3 px-3.5 text-up-text-secondary tabular-nums">{{ $trx->created_at?->format('H:i:s') }}</td>
                                        <td class="py-3 px-3.5 text-up-text">{{ $trx->kasir?->name ?? '-' }}</td>
                                        <td class="py-3 px-3.5 text-up-text font-medium">{{ $trx->pelanggan?->nama ?? 'Umum' }}</td>
                                        <td class="py-3 px-3.5 text-right font-bold text-emerald-600 dark:text-emerald-400 tabular-nums">Rp {{ number_format($trx->total_akhir, 0, ',', '.') }}</td>
                                        <td class="py-3 px-3.5 text-center uppercase text-[11px] text-up-text-secondary font-semibold">{{ $trx->metode_bayar }}</td>
                                        <td class="py-3 px-3.5 text-center">
                                            <span class="px-2 py-0.5 rounded-full text-[11px] font-semibold leading-snug {{ $trx->status === 'selesai' ? 'bg-up-mint/15 text-emerald-700 dark:text-emerald-400 border border-up-mint/30' : ($trx->status === 'void' ? 'bg-up-primary/15 text-up-primary border border-up-primary/30' : ($trx->status === 'dibatalkan' ? 'bg-up-red/15 text-up-red border border-up-red/30' : 'bg-amber-500/15 text-amber-700 dark:text-amber-400 border border-amber-500/30')) }}">
                                                {{ strtoupper($trx->status) }}
                                            </span>
                                        </td>
                                        <td class="py-3 px-3.5 text-right whitespace-nowrap">
                                            <div class="flex items-center justify-end gap-1.5">
                                                <button
                                                    type="button"
                                                    wire:click="lihatDetailTransaksi({{ $trx->id }})"
                                                    class="px-2.5 py-1.5 rounded-lg bg-up-bg-muted hover:bg-up-border text-up-text font-semibold text-xs border border-up-border cursor-pointer"
                                                >
                                                    Detail
                                                </button>
                                                @if($trx->status === 'selesai')
                                                    @can('pos.void')
                                                        <button
                                                            type="button"
                                                            wire:click="bukaVoidModal({{ $trx->id }})"
                                                            class="px-2.5 py-1.5 rounded-lg bg-up-red/12 hover:bg-up-red/20 text-up-red font-semibold text-xs border border-up-red/25 cursor-pointer"
                                                            title="Batalkan & Void Transaksi Ini"
                                                        >
                                                            Void
                                                        </button>
                                                    @endcan
                                                    @canany(['pos.view', 'pos.view-own', 'pos.create'])
                                                        <a
                                                            href="/app/pos/retur?no_faktur={{ urlencode($trx->no_transaksi) }}"
                                                            class="px-2.5 py-1.5 rounded-lg bg-amber-500/12 hover:bg-amber-500/20 text-amber-700 dark:text-amber-400 font-semibold text-xs border border-amber-500/25 cursor-pointer inline-flex items-center"
                                                        >
                                                            Retur
                                                        </a>
                                                    @endcanany
                                                @endif
                                                @can('lihat-audit-log')
                                                    <button
                                                        type="button"
                                                        wire:click="bukaRiwayat('transaksi', {{ $trx->id }})"
                                                        class="px-2.5 py-1.5 rounded-lg bg-up-primary/12 hover:bg-up-primary/20 text-up-primary font-semibold text-xs border border-up-primary/25 cursor-pointer"
                                                    >
                                                        Audit
                                                    </button>
                                                @endcan
                                            </div>
                                        </td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>

                    {{-- Mobile Cards View --}}
                    <div class="block sm:hidden space-y-2.5">
                        @foreach($riwayatTransaksiHariIni as $trx)
                            @php
                                $sumber = $trx->sumber;
                                $sumberBadge = match(true) {
                                    $sumber === 'marketplace' => ['label' => 'Web Ute', 'class' => 'bg-up-primary/12 text-up-primary border border-up-primary/25'],
                                    str_starts_with((string) $sumber, 'channel:') => ['label' => strtoupper(str_replace('channel:', '', $sumber)), 'class' => 'bg-up-accent/12 text-up-accent border border-up-accent/25'],
                                    $sumber === 'servis' => ['label' => 'Servis', 'class' => 'bg-sky-500/12 text-sky-600 dark:text-sky-400 border border-sky-500/25'],
                                    default => ['label' => 'POS', 'class' => 'bg-up-bg-muted text-up-text-secondary border border-up-border'],
                                };
                                $statusBadge = match($trx->status) {
                                    'selesai' => 'bg-up-mint/15 text-emerald-700 dark:text-emerald-400 border-up-mint/30',
                                    'void' => 'bg-up-primary/15 text-up-primary border-up-primary/30',
                                    'dibatalkan' => 'bg-up-red/15 text-up-red border-up-red/30',
                                    default => 'bg-amber-500/15 text-amber-700 dark:text-amber-400 border-amber-500/30',
                                };
                            @endphp
                            <div class="p-3.5 rounded-xl bg-up-bg-muted/50 border border-up-border flex flex-col gap-2.5">
                                <div class="flex items-center justify-between gap-2">
                                    <div class="flex items-center gap-1.5 flex-wrap min-w-0">
                                        <span class="font-mono font-bold text-up-text text-xs truncate">{{ $trx->no_transaksi }}</span>
                                        <span class="px-2 py-0.5 rounded text-[11px] font-semibold uppercase leading-snug {{ $sumberBadge['class'] }}">{{ $sumberBadge['label'] }}</span>
                                    </div>
                                    <span class="inline-flex items-center px-2 py-0.5 rounded-full text-[11px] font-semibold shrink-0 border leading-snug {{ $statusBadge }}">
                                        {{ strtoupper($trx->status) }}
                                    </span>
                                </div>

                                <div class="flex items-end justify-between gap-2 pt-2 border-t border-up-border-subtle">
                                    <div class="min-w-0 flex-1 space-y-0.5">
                                        <div class="flex items-center gap-1.5 text-xs font-bold text-up-text truncate">
                                            <svg class="w-3.5 h-3.5 text-up-primary shrink-0" fill="none" stroke="currentColor" stroke-width="1.75" viewBox="0 0 24 24" aria-hidden="true">
                                                <path stroke-linecap="round" stroke-linejoin="round" d="M16 7a4 4 0 11-8 0 4 4 0 018 0zM12 14a7 7 0 00-7 7h14a7 7 0 00-7-7z" />
                                            </svg>
                                            <span class="truncate">{{ $trx->pelanggan?->nama ?? 'Pelanggan Umum' }}</span>
                                            @if($trx->pelanggan?->tierMembership)
                                                <span class="px-1.5 py-0.5 rounded text-[11px] font-semibold bg-up-primary/12 text-up-primary border border-up-primary/25 leading-snug">
                                                    {{ $trx->pelanggan->tierMembership->nama }}
                                                </span>
                                            @endif
                                        </div>
                                        <div class="flex items-center gap-2 text-[11px] text-up-text-muted">
                                            <span>Kasir: {{ $trx->kasir?->name ?? '-' }}</span>
                                            <span>•</span>
                                            <span class="tabular-nums font-mono">{{ $trx->created_at?->format('H:i:s') }}</span>
                                        </div>
                                    </div>

                                    <div class="text-right shrink-0">
                                        <div class="text-sm font-extrabold text-emerald-600 dark:text-emerald-400 tabular-nums font-mono">
                                            Rp {{ number_format($trx->total_akhir, 0, ',', '.') }}
                                        </div>
                                        <div class="inline-block px-1.5 py-0.5 rounded bg-up-bg-muted text-[11px] font-semibold uppercase text-up-text-secondary leading-snug">
                                            {{ $trx->metode_bayar }}
                                        </div>
                                    </div>
                                </div>

                                <div class="flex items-center gap-2 pt-1">
                                    <button
                                        type="button"
                                        wire:click="lihatDetailTransaksi({{ $trx->id }})"
                                        class="flex-1 min-h-[44px] px-3 rounded-xl bg-up-bg-surface hover:bg-up-bg-muted text-up-text font-semibold text-xs border border-up-border cursor-pointer flex items-center justify-center gap-1.5 active:scale-[0.98]"
                                    >
                                        <svg class="w-4 h-4 text-up-text-muted" fill="none" stroke="currentColor" stroke-width="1.75" viewBox="0 0 24 24" aria-hidden="true">
                                            <path stroke-linecap="round" stroke-linejoin="round" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z" />
                                            <path stroke-linecap="round" stroke-linejoin="round" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z" />
                                        </svg>
                                        <span>Detail / Struk</span>
                                    </button>

                                    @if($trx->status === 'selesai')
                                        @canany(['pos.view', 'pos.view-own', 'pos.create'])
                                            <a
                                                href="/app/pos/retur?no_faktur={{ urlencode($trx->no_transaksi) }}"
                                                class="min-h-[44px] px-3.5 rounded-xl bg-amber-500/12 hover:bg-amber-500/20 text-amber-700 dark:text-amber-400 font-semibold text-xs border border-amber-500/30 cursor-pointer flex items-center justify-center gap-1 active:scale-[0.98]"
                                            >
                                                <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="1.75" viewBox="0 0 24 24" aria-hidden="true">
                                                    <path stroke-linecap="round" stroke-linejoin="round" d="M3 10h10a8 8 0 018 8v2M3 10l6 6m-6-6l6-6" />
                                                </svg>
                                                <span>Retur</span>
                                            </a>
                                        @endcanany

                                        @can('pos.void')
                                            <button
                                                type="button"
                                                wire:click="bukaVoidModal({{ $trx->id }})"
                                                class="min-h-[44px] px-3.5 rounded-xl bg-up-red/12 hover:bg-up-red/20 text-up-red font-semibold text-xs border border-up-red/30 cursor-pointer flex items-center justify-center active:scale-[0.98]"
                                            >
                                                Void
                                            </button>
                                        @endcan
                                    @endif

                                    @can('lihat-audit-log')
                                        <button
                                            type="button"
                                            wire:click="bukaRiwayat('transaksi', {{ $trx->id }})"
                                            class="min-h-[44px] min-w-[44px] px-2 rounded-xl bg-up-primary/12 hover:bg-up-primary/20 text-up-primary font-semibold text-xs border border-up-primary/25 cursor-pointer flex items-center justify-center active:scale-[0.98]"
                                            title="Audit Log"
                                            aria-label="Audit Log"
                                        >
                                            <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="1.75" viewBox="0 0 24 24" aria-hidden="true">
                                                <path stroke-linecap="round" stroke-linejoin="round" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z" />
                                            </svg>
                                        </button>
                                    @endcan
                                </div>
                            </div>
                        @endforeach
                    </div>
                @endif
            </div>

            <div class="px-5 py-3 border-t border-up-border bg-up-bg-surface flex justify-end shrink-0">
                <button
                    type="button"
                    wire:click="tutupRiwayatTransaksi"
                    class="w-full sm:w-auto min-h-[44px] px-6 py-2.5 rounded-xl bg-up-bg-muted hover:bg-up-border text-up-text font-semibold text-xs cursor-pointer flex items-center justify-center transition-colors"
                >
                    Tutup
                </button>
            </div>
        </div>
    </div>
@endif
