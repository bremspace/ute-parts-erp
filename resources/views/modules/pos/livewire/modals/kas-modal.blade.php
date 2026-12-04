{{-- [KAS-LACI] MODAL BUKA / TUTUP KAS KASIR (.ui-v2 opaque bottom-sheet mobile & dialog desktop) --}}
@if($showKasModal)
    <div
        class="ui-v2 fixed inset-0 z-50 flex items-end sm:items-center justify-center sm:p-4 bg-slate-950/65 overscroll-contain"
        role="dialog"
        aria-modal="true"
        aria-labelledby="kas-modal-title"
        x-data="{}"
        x-init="$nextTick(() => { const el = $refs.kasSaldoInput; if (el) el.focus(); })"
        @click.self="$wire.set('showKasModal', false)"
        @keydown.escape.window="$wire.set('showKasModal', false)"
    >
        <div class="w-full sm:max-w-md bg-up-bg-surface border-t sm:border border-up-border rounded-t-2xl sm:rounded-2xl shadow-2xl overflow-hidden flex flex-col max-h-[92dvh] sm:max-h-[88dvh] pb-[env(safe-area-inset-bottom)] sm:pb-0">
            <div class="sm:hidden pt-2.5 pb-1 flex justify-center shrink-0" aria-hidden="true">
                <span class="w-10 h-1 rounded-full bg-up-border-strong"></span>
            </div>

            <div class="px-5 py-3.5 border-b border-up-border flex items-center justify-between gap-3 shrink-0">
                <div class="flex items-center gap-2.5 min-w-0">
                    <span class="w-2.5 h-2.5 rounded-full shrink-0 {{ $kasModeBuka ? 'bg-up-mint' : 'bg-up-amber' }}" aria-hidden="true"></span>
                    <div class="min-w-0">
                        <h2 id="kas-modal-title" class="text-base font-bold text-up-text truncate">
                            {{ $kasModeBuka ? 'Buka Kas (Shift Baru)' : 'Tutup Kas (Rekap Shift)' }}
                        </h2>
                        <p class="text-xs text-up-text-muted mt-0.5">
                            {{ $kasModeBuka ? 'Tentukan modal kas laci awal' : 'Pencocokan saldo fisik laci kasir' }}
                        </p>
                    </div>
                </div>
                <button
                    type="button"
                    wire:click="$set('showKasModal', false)"
                    class="w-11 h-11 sm:w-9 sm:h-9 rounded-xl text-up-text-muted hover:text-up-text hover:bg-up-bg-muted flex items-center justify-center cursor-pointer shrink-0"
                    aria-label="Tutup modal kas"
                >
                    <svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12" />
                    </svg>
                </button>
            </div>

            <div class="p-5 overflow-y-auto overscroll-contain space-y-4">
                @if(!$kasHasil)
                    @if($kasModeBuka)
                        <div>
                            <label for="selectedAkunSumber" class="block text-xs font-semibold text-up-text-secondary uppercase tracking-wider mb-1.5">
                                Sumber Dana Kasir *
                            </label>
                            <select
                                id="selectedAkunSumber"
                                wire:model.live="selectedAkunSumber"
                                class="ui-input-native w-full px-3.5 py-2.5 rounded-xl bg-up-bg-input border border-up-border text-base sm:text-sm font-semibold text-up-text min-h-[44px] focus:outline-none focus:border-up-primary focus:ring-2 focus:ring-up-primary/20"
                            >
                                @foreach($akunSumberList as $akun)
                                    <option value="{{ $akun['kode'] }}">
                                        {{ $akun['kode'] }} — {{ $akun['nama'] }} (Saldo: Rp {{ number_format($akun['saldo'], 0, ',', '.') }})
                                    </option>
                                @endforeach
                            </select>
                            @php
                                $selectedAkun = collect($akunSumberList)->firstWhere('kode', $selectedAkunSumber);
                            @endphp
                            @if($selectedAkun)
                                <p class="mt-1.5 text-xs text-up-text-muted">
                                    Saldo tersedia: <span class="tabular-nums font-bold {{ $selectedAkun['saldo'] > 0 ? 'text-emerald-600 dark:text-emerald-400' : 'text-up-red' }}">Rp {{ number_format($selectedAkun['saldo'], 0, ',', '.') }}</span>
                                </p>
                            @endif
                        </div>

                        <div>
                            <label for="kasSaldoAwal" class="block text-xs font-semibold text-up-text-secondary uppercase tracking-wider mb-1.5">
                                Saldo Awal Laci (Rp) *
                            </label>
                            <input
                                id="kasSaldoAwal"
                                type="text"
                                inputmode="numeric"
                                x-format-number
                                wire:model.debounce.300ms="kasSaldoAwalRaw"
                                min="0"
                                x-ref="kasSaldoInput"
                                @keydown.enter.prevent="$wire.prosesKas()"
                                @blur="$wire.formatKasSaldoAwal()"
                                class="ui-input-native w-full px-4 py-3 rounded-xl bg-up-bg-input border text-xl font-extrabold tabular-nums text-up-text min-h-[50px] focus:outline-none focus:border-up-primary focus:ring-2 focus:ring-up-primary/20 {{ $errors->has('kasSaldoAwalRaw') ? 'border-up-red' : 'border-up-border' }}"
                                placeholder="0"
                            />
                            @error('kasSaldoAwalRaw')
                                <p class="mt-1.5 text-xs font-semibold text-up-red">{{ $message }}</p>
                            @enderror
                        </div>
                    @else
                        <div class="p-3.5 rounded-xl bg-up-bg-muted border border-up-border text-xs text-up-text-secondary leading-relaxed">
                            Hitung seluruh uang tunai fisik di laci kasir dan masukkan nominalnya di bawah. Sistem akan mencocokkan dengan catatan transaksi penjualan &amp; mutasi.
                        </div>
                        <div>
                            <label for="kasSaldoFisik" class="block text-xs font-semibold text-up-text-secondary uppercase tracking-wider mb-1.5">
                                Saldo Fisik Akhir (Rp) *
                            </label>
                            <input
                                id="kasSaldoFisik"
                                type="text"
                                inputmode="numeric"
                                x-format-number
                                wire:model.debounce.300ms="kasSaldoFisikRaw"
                                min="0"
                                step="500"
                                x-ref="kasSaldoInput"
                                @keydown.enter.prevent="$wire.prosesKas()"
                                @blur="$wire.formatKasSaldoFisik()"
                                class="ui-input-native w-full px-4 py-3 rounded-xl bg-up-bg-input border text-xl font-extrabold tabular-nums text-up-text min-h-[50px] focus:outline-none focus:border-up-primary focus:ring-2 focus:ring-up-primary/20 {{ $errors->has('kasSaldoFisikRaw') ? 'border-up-red' : 'border-up-border' }}"
                                placeholder="0"
                            />
                            @error('kasSaldoFisikRaw')
                                <p class="mt-1.5 text-xs font-semibold text-up-red">{{ $message }}</p>
                            @enderror
                        </div>
                        <p class="text-xs text-up-text-muted">Bila terjadi selisih, penutupan shift memerlukan persetujuan owner / manager toko.</p>
                    @endif
                @else
                    <div class="space-y-2.5 text-xs">
                        <div class="flex justify-between p-3 rounded-xl bg-up-bg-muted border border-up-border">
                            <span class="text-up-text-secondary font-medium">{{ $kasModeBuka ? 'Saldo awal' : 'Saldo sistem' }}</span>
                            <span class="font-bold text-up-text tabular-nums">Rp {{ number_format($kasHasil['saldo_awal'] ?? $kasHasil['saldo_sistem'], 0, ',', '.') }}</span>
                        </div>
                        @if(!$kasModeBuka)
                            <div class="flex justify-between p-3 rounded-xl bg-up-bg-muted border border-up-border">
                                <span class="text-up-text-secondary font-medium">Saldo fisik terhitung</span>
                                <span class="font-bold text-up-text tabular-nums">Rp {{ number_format($kasHasil['saldo_fisik'], 0, ',', '.') }}</span>
                            </div>
                            <div class="flex justify-between p-3 rounded-xl border {{ $kasHasil['selisih'] == 0 ? 'bg-up-mint/15 text-emerald-700 dark:text-emerald-400 border-up-mint/30' : 'bg-amber-500/15 text-amber-700 dark:text-amber-400 border-amber-500/30' }}">
                                <span class="font-bold">Selisih Kas</span>
                                <span class="font-extrabold text-sm tabular-nums">Rp {{ number_format($kasHasil['selisih'], 0, ',', '.') }}</span>
                            </div>
                        @endif
                    </div>
                @endif
            </div>

            <div class="px-5 py-3.5 border-t border-up-border bg-up-bg-surface flex gap-2.5 shrink-0">
                <button
                    type="button"
                    wire:click="$set('showKasModal', false)"
                    class="flex-1 min-h-[44px] py-2.5 rounded-xl bg-up-bg-muted hover:bg-up-border text-up-text-secondary font-semibold text-xs cursor-pointer transition-colors"
                >
                    {{ $kasHasil ? 'Tutup' : 'Batal' }}
                </button>
                @if(!$kasHasil)
                    <button
                        type="button"
                        wire:click="prosesKas"
                        wire:loading.attr="disabled"
                        wire:target="prosesKas"
                        class="flex-1 min-h-[44px] py-2.5 rounded-xl {{ $kasModeBuka ? 'bg-emerald-600 hover:bg-emerald-500 text-white' : 'bg-up-amber hover:bg-amber-500 text-slate-950' }} font-bold text-xs cursor-pointer transition-transform active:scale-[0.98] disabled:opacity-60"
                    >
                        {{ $kasModeBuka ? 'Buka Kas Sekarang' : 'Tutup Kas Sekarang' }}
                    </button>
                @endif
            </div>
        </div>
    </div>
@endif
