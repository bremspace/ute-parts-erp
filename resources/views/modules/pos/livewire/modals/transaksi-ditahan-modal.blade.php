{{-- MODAL DAFTAR TRANSAKSI DITAHAN (PARK) (.ui-v2 opaque) --}}
@if($showDitahanPanel)
    <div
        class="ui-v2 fixed inset-0 z-50 flex items-end sm:items-center justify-center sm:p-4 bg-slate-950/65 overscroll-contain"
        role="dialog"
        aria-modal="true"
        aria-labelledby="ditahan-modal-title"
        x-data="{}"
        @click.self="$wire.tutupDitahanPanel()"
        @keydown.escape.window="$wire.tutupDitahanPanel()"
    >
        <div class="w-full sm:max-w-2xl bg-up-bg-surface border-t sm:border border-up-border rounded-t-2xl sm:rounded-2xl shadow-2xl overflow-hidden flex flex-col max-h-[92dvh] sm:max-h-[88dvh] pb-[env(safe-area-inset-bottom)] sm:pb-0">
            <div class="sm:hidden pt-2.5 pb-1 flex justify-center shrink-0" aria-hidden="true">
                <span class="w-10 h-1 rounded-full bg-up-border-strong"></span>
            </div>

            <div class="px-5 py-3.5 border-b border-up-border flex items-center justify-between gap-3 shrink-0">
                <div class="flex items-center gap-2.5 min-w-0">
                    <div class="w-9 h-9 rounded-xl bg-amber-500/15 text-amber-600 dark:text-amber-400 flex items-center justify-center shrink-0">
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="1.75" viewBox="0 0 24 24" aria-hidden="true">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M10 9v6m4-6v6m7-3a9 9 0 11-18 0 9 9 0 0118 0z" />
                        </svg>
                    </div>
                    <div>
                        <h3 id="ditahan-modal-title" class="text-base font-bold text-up-text flex items-center gap-2">
                            <span>Transaksi Ditahan</span>
                            <span class="px-2 py-0.5 rounded-full text-xs font-mono font-bold bg-up-amber/20 text-amber-700 dark:text-amber-400 border border-up-amber/30 tabular-nums leading-snug">
                                {{ $ditahanList->count() }}
                            </span>
                        </h3>
                        <p class="text-xs text-up-text-muted">Pilih transaksi yang di-park untuk dilanjutkan atau dibatalkan</p>
                    </div>
                </div>
                <button
                    type="button"
                    wire:click="tutupDitahanPanel"
                    class="w-11 h-11 sm:w-9 sm:h-9 rounded-xl text-up-text-muted hover:text-up-text hover:bg-up-bg-muted flex items-center justify-center cursor-pointer"
                    aria-label="Tutup daftar transaksi ditahan"
                >
                    <svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12" />
                    </svg>
                </button>
            </div>

            <div class="p-4 sm:p-5 overflow-y-auto overscroll-contain space-y-3 flex-1">
                @forelse($ditahanList as $dt)
                    @php
                        $detail = $dt->split_detail ?? [];
                        $cartItems = $detail['cart'] ?? [];
                        $totalItemCount = collect($cartItems)->sum('qty') ?: $dt->items->count();
                    @endphp
                    <div class="p-3.5 sm:p-4 rounded-xl bg-up-bg-muted/60 border border-up-border hover:border-up-primary/40 transition-colors flex flex-col gap-3">
                        <div class="flex items-start justify-between gap-2 flex-wrap">
                            <div class="space-y-1">
                                <div class="flex items-center gap-2 flex-wrap">
                                    <span class="font-mono text-xs sm:text-sm font-bold text-up-text bg-up-bg-surface px-2 py-0.5 rounded-md border border-up-border">
                                        {{ $dt->no_transaksi }}
                                    </span>
                                    <span class="text-xs text-up-text-muted flex items-center gap-1">
                                        <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" stroke-width="1.75" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                                        {{ $dt->created_at?->format('H:i') }} ({{ $dt->created_at?->diffForHumans() }})
                                    </span>
                                </div>
                                <div class="flex items-center gap-2 text-xs text-up-text-secondary flex-wrap">
                                    <span>Kasir: <strong class="text-up-text">{{ $dt->kasir?->name ?? 'Kasir' }}</strong></span>
                                    <span>•</span>
                                    <span>Konsumen: <strong class="text-up-primary">{{ $dt->pelanggan?->nama ?? 'Pelanggan Umum' }}</strong></span>
                                </div>
                            </div>

                            <div class="text-right">
                                <span class="text-[11px] uppercase font-semibold text-up-text-muted tracking-wider block">Total Tagihan</span>
                                <span class="text-base sm:text-lg font-extrabold font-mono text-emerald-600 dark:text-emerald-400 tabular-nums">
                                    Rp {{ number_format($dt->total_akhir, 0, ',', '.') }}
                                </span>
                            </div>
                        </div>

                        <div class="p-2.5 rounded-lg bg-up-bg-surface border border-up-border-subtle text-xs">
                            <div class="font-semibold text-up-text-secondary mb-1.5">
                                Rincian Barang ({{ $totalItemCount }} item):
                            </div>
                            <div class="space-y-1 max-h-24 overflow-y-auto overscroll-contain pr-1">
                                @forelse($cartItems as $cItem)
                                    <div class="flex items-center justify-between text-xs text-up-text-secondary">
                                        <span class="truncate max-w-[70%]">
                                            {{ $cItem['nama'] ?? 'Item' }}
                                            <span class="text-up-text-muted font-mono">({{ $cItem['qty'] ?? 1 }} {{ strtoupper($cItem['satuan'] ?? 'pcs') }})</span>
                                        </span>
                                        <span class="tabular-nums font-mono text-up-text">
                                            Rp {{ number_format($cItem['subtotal'] ?? 0, 0, ',', '.') }}
                                        </span>
                                    </div>
                                @empty
                                    <span class="text-up-text-muted italic text-xs">Rincian item tidak tersedia</span>
                                @endforelse
                            </div>
                        </div>

                        <div class="flex items-center justify-between gap-2 pt-2 border-t border-up-border-subtle">
                            <button
                                type="button"
                                wire:click="hapusDitahan({{ $dt->id }})"
                                wire:confirm="Yakin ingin membatalkan dan menghapus transaksi ditahan #{{ $dt->no_transaksi }} ini?"
                                class="min-h-[42px] px-3.5 py-2 rounded-xl text-xs font-semibold text-up-red bg-up-red/12 hover:bg-up-red/20 border border-up-red/30 transition-colors cursor-pointer flex items-center gap-1.5 active:scale-[0.98]"
                                title="Hapus transaksi ditahan ini"
                            >
                                <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="1.75" viewBox="0 0 24 24" aria-hidden="true">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16" />
                                </svg>
                                <span>Hapus</span>
                            </button>

                            <button
                                type="button"
                                wire:click="resumeDitahan({{ $dt->id }})"
                                class="min-h-[42px] px-4 py-2 rounded-xl text-xs font-bold text-white bg-emerald-600 hover:bg-emerald-500 transition-transform active:scale-[0.98] cursor-pointer flex items-center gap-1.5"
                            >
                                <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M14.752 11.168l-3.197-2.132A1 1 0 0010 9.87v4.263a1 1 0 001.555.832l3.197-2.132a1 1 0 000-1.664z" />
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M21 12a9 9 0 11-18 0 9 9 0 0118 0z" />
                                </svg>
                                <span>Lanjutkan Transaksi</span>
                            </button>
                        </div>
                    </div>
                @empty
                    <div class="py-10">
                        <x-ui.empty-state
                            title="Tidak Ada Transaksi Ditahan"
                            description="Gunakan tombol Tahan (F6) saat melayani pelanggan lain agar transaksi saat ini bisa di-park sementara."
                        />
                    </div>
                @endforelse
            </div>

            <div class="px-5 py-3 border-t border-up-border bg-up-bg-muted flex items-center justify-between shrink-0">
                <span class="text-xs text-up-text-muted">
                    Shortcut: Tekan <kbd class="px-1.5 py-0.5 rounded bg-up-bg-surface border border-up-border font-mono font-semibold text-up-text">F6</kbd> untuk menahan keranjang aktif
                </span>
                <button
                    type="button"
                    wire:click="tutupDitahanPanel"
                    class="min-h-[40px] px-4 py-2 rounded-xl text-xs font-semibold text-up-text bg-up-bg-surface hover:bg-up-border border border-up-border cursor-pointer transition-colors"
                >
                    Tutup
                </button>
            </div>
        </div>
    </div>
@endif
