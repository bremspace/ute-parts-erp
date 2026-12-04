{{-- [KAS-LACI-MUTASI] MODAL MUTASI KAS LACI (IN/OUT NON-POS, .ui-v2 opaque) --}}
@if($showMutasiKasModal)
    <div
        class="ui-v2 fixed inset-0 z-50 flex items-end sm:items-center justify-center sm:p-4 bg-slate-950/65 overscroll-contain"
        role="dialog"
        aria-modal="true"
        aria-labelledby="mutasi-kas-title"
        x-data="{}"
        x-init="$nextTick(() => { $refs.mutasiNominalInput?.focus(); })"
        @click.self="$wire.set('showMutasiKasModal', false)"
        @keydown.escape.window="$wire.set('showMutasiKasModal', false)"
    >
        <div class="w-full sm:max-w-md bg-up-bg-surface border-t sm:border border-up-border rounded-t-2xl sm:rounded-2xl shadow-2xl overflow-hidden flex flex-col max-h-[92dvh] sm:max-h-[88dvh] pb-[env(safe-area-inset-bottom)] sm:pb-0">
            <div class="sm:hidden pt-2.5 pb-1 flex justify-center shrink-0" aria-hidden="true">
                <span class="w-10 h-1 rounded-full bg-up-border-strong"></span>
            </div>

            <div class="px-5 py-3.5 border-b border-up-border flex items-center justify-between gap-3 shrink-0">
                <div class="flex items-center gap-2.5 min-w-0">
                    <span class="w-2.5 h-2.5 rounded-full shrink-0 {{ $mutasiJenis === 'masuk' ? 'bg-up-mint' : 'bg-up-accent' }}" aria-hidden="true"></span>
                    <div class="min-w-0">
                        <h2 id="mutasi-kas-title" class="text-base font-bold text-up-text truncate">Mutasi Kas Laci</h2>
                        <p class="text-xs text-up-text-muted mt-0.5">Catat kas keluar operasional atau tambah modal laci</p>
                    </div>
                </div>
                <button
                    type="button"
                    wire:click="$set('showMutasiKasModal', false)"
                    class="w-11 h-11 sm:w-9 sm:h-9 rounded-xl text-up-text-muted hover:text-up-text hover:bg-up-bg-muted flex items-center justify-center cursor-pointer shrink-0"
                    aria-label="Tutup modal mutasi kas"
                >
                    <svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12" />
                    </svg>
                </button>
            </div>

            <div class="p-5 overflow-y-auto overscroll-contain space-y-3.5 text-xs">
                {{-- Tab Switcher: Keluar vs Masuk --}}
                <div class="grid grid-cols-2 gap-1.5 p-1 rounded-xl bg-up-bg-muted border border-up-border">
                    <button
                        type="button"
                        wire:click="$set('mutasiJenis', 'keluar')"
                        class="min-h-[42px] text-xs font-semibold rounded-lg transition-colors cursor-pointer {{ $mutasiJenis === 'keluar' ? 'bg-up-accent text-white shadow-xs' : 'text-up-text-secondary hover:text-up-text' }}"
                    >
                        Kas Keluar (Biaya)
                    </button>
                    <button
                        type="button"
                        wire:click="$set('mutasiJenis', 'masuk')"
                        class="min-h-[42px] text-xs font-semibold rounded-lg transition-colors cursor-pointer {{ $mutasiJenis === 'masuk' ? 'bg-emerald-600 text-white shadow-xs' : 'text-up-text-secondary hover:text-up-text' }}"
                    >
                        Kas Masuk (Tambah)
                    </button>
                </div>

                <div>
                    <label class="block text-xs font-semibold text-up-text-secondary uppercase tracking-wider mb-1.5">
                        {{ $mutasiJenis === 'keluar' ? 'Kategori Pengeluaran *' : 'Sumber Dana Masuk *' }}
                    </label>
                    <select
                        wire:model.live="mutasiAkunLawan"
                        class="ui-input-native w-full px-3.5 py-2.5 rounded-xl bg-up-bg-input border border-up-border text-base sm:text-sm font-semibold text-up-text min-h-[44px] focus:outline-none focus:border-up-primary"
                    >
                        @foreach($mutasiKategoriList as $kat)
                            <option value="{{ $kat['kode'] }}">
                                [{{ $kat['kode'] }}] {{ $kat['nama'] }}
                            </option>
                        @endforeach
                    </select>
                </div>

                <div>
                    <label class="block text-xs font-semibold text-up-text-secondary uppercase tracking-wider mb-1.5">
                        Nominal (Rp) *
                    </label>
                    <input
                        type="text"
                        inputmode="numeric"
                        x-format-number
                        wire:model="mutasiNominalRaw"
                        min="1"
                        x-ref="mutasiNominalInput"
                        class="ui-input-native w-full px-4 py-3 rounded-xl bg-up-bg-input border text-xl font-extrabold tabular-nums text-up-text min-h-[50px] focus:outline-none focus:border-up-primary focus:ring-2 focus:ring-up-primary/20 {{ $errors->has('mutasiNominalRaw') ? 'border-up-red' : 'border-up-border' }}"
                        placeholder="0"
                    />
                    @error('mutasiNominalRaw')
                        <p class="mt-1.5 text-xs font-semibold text-up-red">{{ $message }}</p>
                    @enderror
                </div>

                <div>
                    <label class="block text-xs font-semibold text-up-text-secondary uppercase tracking-wider mb-1.5">
                        Keterangan / Keperluan *
                    </label>
                    <input
                        type="text"
                        wire:model="mutasiKeterangan"
                        @keydown.enter.prevent="$wire.simpanMutasiKas()"
                        class="ui-input-native w-full px-3.5 py-2.5 rounded-xl bg-up-bg-input border text-base sm:text-sm font-medium text-up-text min-h-[44px] focus:outline-none focus:border-up-primary focus:ring-2 focus:ring-up-primary/20 {{ $errors->has('mutasiKeterangan') ? 'border-up-red' : 'border-up-border' }}"
                        placeholder="{{ $mutasiJenis === 'keluar' ? 'Contoh: Beli lakban & plastik packing' : 'Contoh: Setoran tambahan modal receh' }}"
                    />
                    @error('mutasiKeterangan')
                        <p class="mt-1.5 text-xs font-semibold text-up-red">{{ $message }}</p>
                    @enderror
                </div>

                <div class="p-3 rounded-xl bg-up-bg-muted border border-up-border text-xs">
                    <span class="font-semibold text-up-text-secondary">Jurnal Akunting Otomatis:</span>
                    @if($mutasiJenis === 'keluar')
                        <p class="font-mono text-xs text-up-accent mt-0.5">
                            D: [{{ $mutasiAkunLawan }}] · K: [110-04] Kas Laci
                        </p>
                    @else
                        <p class="font-mono text-xs text-emerald-600 dark:text-emerald-400 mt-0.5">
                            D: [110-04] Kas Laci · K: [{{ $mutasiAkunLawan }}]
                        </p>
                    @endif
                </div>

                @if(!empty($riwayatMutasiSesi))
                    <div class="pt-2 border-t border-up-border-subtle">
                        <h4 class="text-[11px] font-semibold text-up-text-secondary uppercase tracking-wider mb-2">Riwayat Shift Ini:</h4>
                        <div class="space-y-1.5 max-h-36 overflow-y-auto overscroll-contain pr-1">
                            @foreach($riwayatMutasiSesi as $m)
                                <div class="flex items-center justify-between gap-2 p-2.5 rounded-xl bg-up-bg-muted border border-up-border text-xs">
                                    <div class="flex items-center gap-2 min-w-0">
                                        <span class="px-2 py-0.5 rounded-md font-semibold uppercase text-[11px] leading-snug {{ $m['jenis'] === 'masuk' ? 'bg-up-mint/15 text-emerald-700 dark:text-emerald-400' : 'bg-up-accent/15 text-up-accent' }}">
                                            {{ $m['jenis'] }}
                                        </span>
                                        <span class="text-up-text truncate max-w-[160px]" title="{{ $m['keterangan'] }}">{{ $m['keterangan'] }}</span>
                                    </div>
                                    <div class="text-right shrink-0">
                                        <span class="font-bold tabular-nums text-up-text">Rp {{ number_format($m['nominal'], 0, ',', '.') }}</span>
                                        <span class="block text-up-text-muted font-mono text-[11px]">{{ $m['jam'] }}</span>
                                    </div>
                                </div>
                            @endforeach
                        </div>
                    </div>
                @endif
            </div>

            <div class="px-5 py-3.5 border-t border-up-border bg-up-bg-surface flex gap-2.5 shrink-0">
                <button
                    type="button"
                    wire:click="$set('showMutasiKasModal', false)"
                    class="flex-1 min-h-[44px] py-2.5 rounded-xl bg-up-bg-muted hover:bg-up-border text-up-text-secondary font-semibold text-xs cursor-pointer transition-colors"
                >
                    Batal
                </button>
                <button
                    type="button"
                    wire:click="simpanMutasiKas"
                    wire:loading.attr="disabled"
                    wire:target="simpanMutasiKas"
                    class="flex-1 min-h-[44px] py-2.5 rounded-xl {{ $mutasiJenis === 'masuk' ? 'bg-emerald-600 hover:bg-emerald-500 text-white' : 'bg-up-accent hover:opacity-95 text-white' }} font-bold text-xs cursor-pointer transition-transform active:scale-[0.98] disabled:opacity-60"
                >
                    Simpan Mutasi
                </button>
            </div>
        </div>
    </div>
@endif
