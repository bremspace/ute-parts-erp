{{-- Modal Bayar Utang --}}
@if($showBayarUtangModal)
    @teleport('body')
        <div
            class="fixed inset-0 z-50 flex items-center justify-center bg-slate-950/60 p-4"
            role="dialog"
            aria-modal="true"
            aria-label="Bayar Utang"
        >
            <x-ui.card title="Bayar Utang" class="w-full max-w-sm shadow-xl">
                <x-slot:action>
                    <x-ui.button
                        wire:click="$set('showBayarUtangModal', false)"
                        variant="ghost"
                        size="sm"
                        class="min-h-11 min-w-11"
                        aria-label="Tutup"
                    >
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12" />
                        </svg>
                    </x-ui.button>
                </x-slot:action>

                @php $utangAktif = $utangs->firstWhere('id', $utangId); @endphp
                @if($utangAktif)
                    <div class="space-y-4">
                        <div class="p-3.5 rounded-xl bg-slate-50 dark:bg-slate-800/50 border border-slate-200 dark:border-slate-700">
                            <div class="flex justify-between items-center text-xs mb-1.5 gap-2">
                                <span class="text-slate-600 dark:text-slate-400 truncate">{{ $utangAktif->no_utang }} — {{ $utangAktif->kreditor_nama ?? '-' }}</span>
                                <x-ui.badge :variant="$utangAktif->status === 'lunas' ? 'success' : 'warning'">{{ ucfirst($utangAktif->status) }}</x-ui.badge>
                            </div>
                            <div class="flex justify-between items-center">
                                <span class="text-slate-500 dark:text-slate-400 text-xs">Sisa utang</span>
                                <span class="font-bold text-amber-600 dark:text-amber-400 tabular-nums font-mono text-sm">Rp {{ number_format($utangAktif->sisa, 0, ',', '.') }}</span>
                            </div>
                        </div>

                        <div>
                            <label class="block text-xs font-semibold text-slate-700 dark:text-slate-300 mb-1.5">Jumlah Bayar (Rp) *</label>
                            <input type="text" inputmode="numeric" x-format-number wire:model.live.debounce.300ms="bayarUtangJumlah" step="500" min="1" class="w-full rounded-lg border border-slate-200 dark:border-slate-700 bg-white dark:bg-slate-900 px-4 py-2.5 text-lg font-bold tabular-nums font-mono text-slate-900 dark:text-slate-100 focus:outline-none focus:ring-2 focus:ring-indigo-500" />
                        </div>

                        <div class="flex gap-2 flex-wrap">
                            @foreach([50000, 100000, 500000, $utangAktif->sisa] as $quick)
                                @if($quick > 0)
                                    <button type="button" wire:click="$set('bayarUtangJumlah', {{ $quick }})" class="px-3 py-1.5 rounded-lg bg-slate-100 dark:bg-slate-800 hover:bg-slate-200 dark:hover:bg-slate-700 text-xs text-slate-700 dark:text-slate-200 border border-slate-200 dark:border-slate-700 font-semibold cursor-pointer tabular-nums font-mono">
                                        @if($quick == $utangAktif->sisa) Lunas @else {{ number_format($quick, 0, ',', '.') }} @endif
                                    </button>
                                @endif
                            @endforeach
                        </div>
                    </div>

                    <div class="flex gap-3 pt-4 border-t border-slate-200 dark:border-slate-700 mt-5">
                        <x-ui.button wire:click="$set('showBayarUtangModal', false)" variant="ghost" class="flex-1 min-h-11">Batal</x-ui.button>
                        <x-ui.button wire:click="bayarUtang" variant="success" class="flex-1 min-h-11">Catat Pembayaran</x-ui.button>
                    </div>
                @endif
            </x-ui.card>
        </div>
    @endteleport
@endif

{{-- Modal Terima Bayar Piutang --}}
@if($showBayarPiutangModal)
    @teleport('body')
        <div
            class="fixed inset-0 z-50 flex items-center justify-center bg-slate-950/60 p-4"
            role="dialog"
            aria-modal="true"
            aria-label="Terima Pembayaran Piutang"
        >
            <x-ui.card title="Terima Pembayaran Piutang" class="w-full max-w-sm shadow-xl">
                <x-slot:action>
                    <x-ui.button
                        wire:click="$set('showBayarPiutangModal', false)"
                        variant="ghost"
                        size="sm"
                        class="min-h-11 min-w-11"
                        aria-label="Tutup"
                    >
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12" />
                        </svg>
                    </x-ui.button>
                </x-slot:action>

                @php $piutangAktif = $piutangs->firstWhere('id', $piutangId); @endphp
                @if($piutangAktif)
                    <div class="space-y-4">
                        <div class="p-3.5 rounded-xl bg-slate-50 dark:bg-slate-800/50 border border-slate-200 dark:border-slate-700">
                            <div class="flex justify-between items-center text-xs mb-1.5 gap-2">
                                <span class="text-slate-600 dark:text-slate-400 truncate">{{ $piutangAktif->no_piutang }} — {{ $piutangAktif->pelanggan?->nama }}</span>
                                <x-ui.badge :variant="$piutangAktif->status === 'lunas' ? 'success' : 'warning'">{{ ucfirst($piutangAktif->status) }}</x-ui.badge>
                            </div>
                            <div class="flex justify-between items-center">
                                <span class="text-slate-500 dark:text-slate-400 text-xs">Sisa piutang</span>
                                <span class="font-bold text-amber-600 dark:text-amber-400 tabular-nums font-mono text-sm">Rp {{ number_format($piutangAktif->sisa, 0, ',', '.') }}</span>
                            </div>
                        </div>

                        <div>
                            <label class="block text-xs font-semibold text-slate-700 dark:text-slate-300 mb-1.5">Jumlah Diterima (Rp) *</label>
                            <input type="text" inputmode="numeric" x-format-number wire:model.live.debounce.300ms="bayarPiutangJumlah" step="500" min="1" class="w-full rounded-lg border border-slate-200 dark:border-slate-700 bg-white dark:bg-slate-900 px-4 py-2.5 text-lg font-bold tabular-nums font-mono text-slate-900 dark:text-slate-100 focus:outline-none focus:ring-2 focus:ring-indigo-500" />
                        </div>

                        <div class="flex gap-2 flex-wrap">
                            @foreach([50000, 100000, 500000, $piutangAktif->sisa] as $quick)
                                @if($quick > 0)
                                    <button type="button" wire:click="$set('bayarPiutangJumlah', {{ $quick }})" class="px-3 py-1.5 rounded-lg bg-slate-100 dark:bg-slate-800 hover:bg-slate-200 dark:hover:bg-slate-700 text-xs text-slate-700 dark:text-slate-200 border border-slate-200 dark:border-slate-700 font-semibold cursor-pointer tabular-nums font-mono">
                                        @if($quick == $piutangAktif->sisa) Lunas @else {{ number_format($quick, 0, ',', '.') }} @endif
                                    </button>
                                @endif
                            @endforeach
                        </div>
                    </div>

                    <div class="flex gap-3 pt-4 border-t border-slate-200 dark:border-slate-700 mt-5">
                        <x-ui.button wire:click="$set('showBayarPiutangModal', false)" variant="ghost" class="flex-1 min-h-11">Batal</x-ui.button>
                        <x-ui.button wire:click="bayarPiutang" variant="success" class="flex-1 min-h-11">Catat Penerimaan</x-ui.button>
                    </div>
                @endif
            </x-ui.card>
        </div>
    @endteleport
@endif

{{-- Modal Form Matching / Rekonsiliasi Kas Real --}}
@if($showFormMatchingModal)
    @teleport('body')
        <div
            class="fixed inset-0 z-50 flex items-center justify-center bg-slate-950/60 p-4 overflow-y-auto"
            role="dialog"
            aria-modal="true"
            aria-label="Pencocokan Kas Real"
        >
            <x-ui.card
                title="Pencocokan Kas Real (Opname Fisik vs Sistem)"
                subtitle="Hitung fisik kas aktual di laci kasir/brankas atau mutasi bank, dan bandingkan dengan catatan buku besar."
                class="w-full max-w-2xl max-h-[92vh] flex flex-col my-auto shadow-xl"
            >
                <x-slot:action>
                    <x-ui.button
                        wire:click="tutupFormMatching"
                        variant="ghost"
                        size="sm"
                        class="min-h-11 min-w-11"
                        aria-label="Tutup"
                    >
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12" />
                        </svg>
                    </x-ui.button>
                </x-slot:action>

                <div class="space-y-4 overflow-y-auto pr-1">
                    <div class="grid grid-cols-1 sm:grid-cols-3 gap-4">
                        <div>
                            <label class="block text-xs font-semibold text-slate-700 dark:text-slate-300 mb-1.5">Cabang *</label>
                            <select wire:model.live="matchingCabangId" class="w-full rounded-lg border border-slate-200 dark:border-slate-700 bg-white dark:bg-slate-900 px-3 py-2 text-xs font-medium text-slate-900 dark:text-slate-100 focus:outline-none focus:ring-2 focus:ring-indigo-500">
                                @foreach($daftarCabang as $cb)
                                    <option value="{{ $cb->id }}">{{ $cb->nama }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div>
                            <label class="block text-xs font-semibold text-slate-700 dark:text-slate-300 mb-1.5">Akun Kas / Bank *</label>
                            <select wire:model.live="selectedAkunKasId" class="w-full rounded-lg border border-slate-200 dark:border-slate-700 bg-white dark:bg-slate-900 px-3 py-2 text-xs font-medium text-slate-900 dark:text-slate-100 focus:outline-none focus:ring-2 focus:ring-indigo-500">
                                @foreach($kasAccounts as $k)
                                    <option value="{{ $k['id'] }}">{{ $k['kode'] }} — {{ $k['nama'] }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div>
                            <label class="block text-xs font-semibold text-slate-700 dark:text-slate-300 mb-1.5">Tanggal Cut-off / Opname *</label>
                            <input type="date" wire:model.live="matchingTanggal" class="w-full rounded-lg border border-slate-200 dark:border-slate-700 bg-white dark:bg-slate-900 px-3 py-2 text-xs font-medium text-slate-900 dark:text-slate-100 focus:outline-none focus:ring-2 focus:ring-indigo-500" />
                        </div>
                    </div>

                    <div class="p-4 rounded-xl bg-slate-50 dark:bg-slate-800/50 border border-slate-200 dark:border-slate-700 space-y-4">
                        <div class="flex items-center justify-between">
                            <span class="text-xs text-slate-600 dark:text-slate-400 font-semibold">Saldo Tercatat di Sistem (GL):</span>
                            <span class="text-sm font-bold text-slate-900 dark:text-white tabular-nums font-mono">Rp {{ number_format($saldoSistemKas, 0, ',', '.') }}</span>
                        </div>

                        <div class="flex items-center justify-between pt-2 border-t border-slate-200 dark:border-slate-700">
                            <span class="text-xs text-slate-700 dark:text-slate-300">Gunakan Hitungan Pecahan Uang Kertas &amp; Logam:</span>
                            <label class="relative inline-flex items-center cursor-pointer">
                                <input type="checkbox" wire:model.live="usePecahanMode" class="sr-only peer" />
                                <div class="w-9 h-5 bg-slate-300 dark:bg-slate-700 peer-focus:outline-none rounded-full peer peer-checked:after:translate-x-full peer-checked:after:border-white after:content-[''] after:absolute after:top-[2px] after:left-[2px] after:bg-white after:rounded-full after:h-4 after:w-4 after:transition-transform peer-checked:bg-emerald-500"></div>
                            </label>
                        </div>

                        @if($usePecahanMode)
                            <div class="grid grid-cols-2 sm:grid-cols-4 gap-3 pt-2">
                                @foreach(['100000' => 'Rp 100.000', '50000' => 'Rp 50.000', '20000' => 'Rp 20.000', '10000' => 'Rp 10.000', '5000' => 'Rp 5.000', '2000' => 'Rp 2.000', '1000' => 'Rp 1.000'] as $nom => $lbl)
                                    <div>
                                        <label class="block text-xs text-slate-500 dark:text-slate-400 mb-1">{{ $lbl }} (lbr)</label>
                                        <input type="number" min="0" wire:model.live="rincianPecahan.{{ $nom }}" class="w-full rounded-lg border border-slate-200 dark:border-slate-700 bg-white dark:bg-slate-900 px-2.5 py-1.5 text-xs font-mono text-center text-slate-900 dark:text-slate-100 focus:outline-none focus:ring-2 focus:ring-indigo-500" />
                                    </div>
                                @endforeach
                                <div>
                                    <label class="block text-xs text-slate-500 dark:text-slate-400 mb-1">Total Koin (Rp)</label>
                                    <input type="number" min="0" step="100" wire:model.live="rincianPecahan.koin" class="w-full rounded-lg border border-slate-200 dark:border-slate-700 bg-white dark:bg-slate-900 px-2.5 py-1.5 text-xs font-mono text-center text-slate-900 dark:text-slate-100 focus:outline-none focus:ring-2 focus:ring-indigo-500" />
                                </div>
                            </div>
                        @endif

                        <div>
                            <label class="block text-xs font-semibold text-slate-700 dark:text-slate-300 mb-1.5">Total Uang Fisik Aktual (Rp) *</label>
                            <input type="text" inputmode="numeric" x-format-number wire:model.live.debounce.300ms="saldoFisikKasInput" {{ $usePecahanMode ? 'readonly' : '' }}
                                class="w-full rounded-lg border border-slate-200 dark:border-slate-700 bg-white dark:bg-slate-900 px-4 py-2.5 text-lg font-bold tabular-nums font-mono text-slate-900 dark:text-white focus:outline-none focus:ring-2 focus:ring-indigo-500 {{ $usePecahanMode ? 'opacity-75' : '' }}" />
                        </div>

                        <div class="p-3.5 rounded-xl {{ abs($selisihKas) < 0.01 ? 'bg-emerald-500/10 border border-emerald-500/30' : ($selisihKas > 0 ? 'bg-amber-500/10 border border-amber-500/30' : 'bg-rose-500/10 border border-rose-500/30') }} flex items-center justify-between">
                            <div class="text-xs font-bold {{ abs($selisihKas) < 0.01 ? 'text-emerald-600 dark:text-emerald-400' : ($selisihKas > 0 ? 'text-amber-600 dark:text-amber-400' : 'text-rose-600 dark:text-rose-400') }}">
                                {{ abs($selisihKas) < 0.01 ? 'SALDO COCOK' : ($selisihKas > 0 ? 'LEBIH FISIK (+)' : 'SELISIH TEKOR (-)') }}
                            </div>
                            <div class="text-sm font-bold tabular-nums font-mono {{ abs($selisihKas) < 0.01 ? 'text-emerald-600 dark:text-emerald-400' : ($selisihKas > 0 ? 'text-amber-600 dark:text-amber-400' : 'text-rose-600 dark:text-rose-400') }}">
                                {{ $selisihKas > 0 ? '+' : ($selisihKas < 0 ? '-' : '') }} Rp {{ number_format(abs($selisihKas), 0, ',', '.') }}
                            </div>
                        </div>
                    </div>

                    <div>
                        <label class="block text-xs font-semibold text-slate-700 dark:text-slate-300 mb-1.5">Catatan / Keterangan Pencocokan</label>
                        <textarea wire:model="catatanMatchingKas" rows="2" class="w-full rounded-lg border border-slate-200 dark:border-slate-700 bg-white dark:bg-slate-900 px-3 py-2 text-xs text-slate-900 dark:text-slate-100 focus:outline-none focus:ring-2 focus:ring-indigo-500" placeholder="Contoh: Opname kas harian shift malam, tidak ditemukan selisih..."></textarea>
                    </div>
                </div>

                <div class="mt-5 flex gap-3 border-t border-slate-200 dark:border-slate-700 pt-4">
                    <x-ui.button wire:click="tutupFormMatching" variant="ghost" class="flex-1 min-h-11">Batal</x-ui.button>
                    <x-ui.button wire:click="simpanMatchingKas" variant="primary" class="flex-1 min-h-11">Simpan Hasil Pencocokan</x-ui.button>
                </div>
            </x-ui.card>
        </div>
    @endteleport
@endif

{{-- Modal Konfirmasi Tutup Buku --}}
@if($showTutupBukuModal)
    @teleport('body')
        <div
            class="fixed inset-0 z-50 flex items-center justify-center bg-slate-950/60 p-4 overflow-y-auto"
            role="dialog"
            aria-modal="true"
            aria-label="Konfirmasi Penutupan Buku Periode"
        >
            <x-ui.card
                title="Konfirmasi Penutupan Buku Periode"
                subtitle="Verifikasi pra-cek neraca dan jurnal penutup otomatis sebelum mengunci periode buku."
                class="w-full max-w-2xl max-h-[92vh] flex flex-col my-auto shadow-xl"
            >
                <x-slot:action>
                    <x-ui.button
                        wire:click="$set('showTutupBukuModal', false)"
                        variant="ghost"
                        size="sm"
                        class="min-h-11 min-w-11"
                        aria-label="Tutup"
                    >
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12" />
                        </svg>
                    </x-ui.button>
                </x-slot:action>

                <div class="space-y-4 overflow-y-auto pr-1">
                    <div class="p-3.5 rounded-xl {{ ($tutupBukuPraCek['neraca_balance'] ?? false) ? 'bg-emerald-500/10 border border-emerald-500/30' : 'bg-rose-500/10 border border-rose-500/30' }} flex items-center justify-between gap-3">
                        <div>
                            <div class="text-xs font-bold {{ ($tutupBukuPraCek['neraca_balance'] ?? false) ? 'text-emerald-600 dark:text-emerald-400' : 'text-rose-600 dark:text-rose-400' }}">
                                {{ ($tutupBukuPraCek['neraca_balance'] ?? false) ? 'NERACA SEIMBANG (BALANCE)' : 'NERACA TIDAK SEIMBANG' }}
                            </div>
                            <div class="text-xs text-slate-600 dark:text-slate-300 mt-0.5">
                                {{ $tutupBukuPraCek['pesan'] ?? '' }}
                            </div>
                        </div>
                        <div class="text-xs font-bold tabular-nums font-mono text-slate-900 dark:text-white shrink-0">
                            Selisih: Rp {{ number_format(abs($tutupBukuPraCek['selisih_neraca'] ?? 0), 2, ',', '.') }}
                        </div>
                    </div>

                    <div class="grid grid-cols-1 sm:grid-cols-3 gap-3">
                        <div class="p-3 rounded-xl bg-slate-50 dark:bg-slate-800/50 border border-slate-200 dark:border-slate-700">
                            <span class="text-xs text-slate-500 dark:text-slate-400 font-semibold block">Total Pendapatan</span>
                            <span class="text-sm font-bold text-emerald-600 dark:text-emerald-400 tabular-nums font-mono">
                                Rp {{ number_format($tutupBukuPraCek['total_pendapatan'] ?? 0, 0, ',', '.') }}
                            </span>
                        </div>
                        <div class="p-3 rounded-xl bg-slate-50 dark:bg-slate-800/50 border border-slate-200 dark:border-slate-700">
                            <span class="text-xs text-slate-500 dark:text-slate-400 font-semibold block">Total Beban</span>
                            <span class="text-sm font-bold text-rose-600 dark:text-rose-400 tabular-nums font-mono">
                                Rp {{ number_format($tutupBukuPraCek['total_beban'] ?? 0, 0, ',', '.') }}
                            </span>
                        </div>
                        <div class="p-3 rounded-xl bg-slate-50 dark:bg-slate-800/50 border border-slate-200 dark:border-slate-700">
                            <span class="text-xs text-slate-500 dark:text-slate-400 font-semibold block">Laba / (Rugi) Bersih</span>
                            <span class="text-sm font-bold {{ ($tutupBukuPraCek['laba_rugi_bersih'] ?? 0) >= 0 ? 'text-emerald-600 dark:text-emerald-400' : 'text-rose-600 dark:text-rose-400' }} tabular-nums font-mono">
                                Rp {{ number_format($tutupBukuPraCek['laba_rugi_bersih'] ?? 0, 0, ',', '.') }}
                            </span>
                        </div>
                    </div>

                    <div class="p-3 rounded-xl bg-slate-50 dark:bg-slate-800/50 border border-slate-200 dark:border-slate-700 text-xs text-slate-600 dark:text-slate-300 space-y-1">
                        <p class="font-semibold text-slate-900 dark:text-white">Dampak Penutupan Buku:</p>
                        <p>1. Menghasilkan Jurnal Penutup (Closing Entry): saldo akun pendapatan didebit dan beban dikredit menjadi Rp 0.</p>
                        <p>2. Laba / Rugi Bersih (Rp {{ number_format($tutupBukuPraCek['laba_rugi_bersih'] ?? 0, 0, ',', '.') }}) dipindahkan ke akun <strong class="text-indigo-600 dark:text-indigo-400 font-mono">310-02 (Laba Ditahan)</strong>.</p>
                        <p>3. Periode bulan tersebut dikunci permanen. Transaksi baru tidak dapat dimasukkan ke periode ini.</p>
                    </div>

                    <div>
                        <label class="block text-xs font-semibold text-slate-700 dark:text-slate-300 mb-1.5">Catatan Penutupan Buku (Opsional)</label>
                        <textarea wire:model="tutupBukuCatatan" rows="2" class="w-full rounded-lg border border-slate-200 dark:border-slate-700 bg-white dark:bg-slate-900 px-3 py-2 text-xs text-slate-900 dark:text-slate-100 focus:outline-none focus:ring-2 focus:ring-indigo-500" placeholder="Contoh: Tutup buku bulanan telah direview dan disetujui audit internal..."></textarea>
                    </div>
                </div>

                <div class="mt-5 flex gap-3 border-t border-slate-200 dark:border-slate-700 pt-4">
                    <x-ui.button wire:click="$set('showTutupBukuModal', false)" variant="ghost" class="flex-1 min-h-11">
                        Batal
                    </x-ui.button>
                    @if($tutupBukuPraCek['siap_tutup'] ?? false)
                        <x-ui.button wire:click="eksekusiTutupBuku" variant="primary" class="flex-1 min-h-11">
                            <svg class="w-4 h-4 mr-1.5" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 15v2m-6 4h12a2 2 0 002-2v-6a2 2 0 00-2-2H6a2 2 0 00-2 2v6a2 2 0 002 2zm10-10V7a4 4 0 00-8 0v4h8z"/></svg>
                            <span>Konfirmasi &amp; Kunci Periode</span>
                        </x-ui.button>
                    @else
                        <x-ui.button disabled variant="secondary" class="flex-1 min-h-11 cursor-not-allowed opacity-60">
                            Tidak Dapat Ditutup (Neraca Belum Seimbang)
                        </x-ui.button>
                    @endif
                </div>
            </x-ui.card>
        </div>
    @endteleport
@endif

{{-- Modal Buka Kembali Periode Buku --}}
@if($showBukaBukuModal)
    @teleport('body')
        <div
            class="fixed inset-0 z-50 flex items-center justify-center bg-slate-950/60 p-4 overflow-y-auto"
            role="dialog"
            aria-modal="true"
            aria-label="Buka Kembali Periode Akuntansi"
        >
            <x-ui.card
                title="Buka Kembali Periode Akuntansi"
                subtitle="Otorisasi Super Admin: Pembukaan periode akan memposting Jurnal Pembalik otomatis."
                class="w-full max-w-lg flex flex-col my-auto shadow-xl"
            >
                <x-slot:action>
                    <x-ui.button
                        wire:click="$set('showBukaBukuModal', false)"
                        variant="ghost"
                        size="sm"
                        class="min-h-11 min-w-11"
                        aria-label="Tutup"
                    >
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12" />
                        </svg>
                    </x-ui.button>
                </x-slot:action>

                <div class="space-y-4">
                    <div class="p-3.5 rounded-xl bg-amber-500/10 border border-amber-500/30 text-xs text-amber-700 dark:text-amber-300 space-y-1">
                        <p class="font-bold">PERINGATAN AUDIT (ISO 27001):</p>
                        <p>Membuka kembali buku periode yang sudah ditutup akan memposting Jurnal Pembalik (Reversal) atas jurnal penutup sebelumnya, dan memungkinkan mutasi baru.</p>
                        <p>Setiap pembukaan periode dicatat secara permanen di Audit Trail.</p>
                    </div>

                    <div>
                        <label class="block text-xs font-semibold text-slate-700 dark:text-slate-300 mb-1.5">Alasan Pembukaan Kembali * (Wajib untuk ISO Audit)</label>
                        <textarea wire:model="bukaBukuAlasan" rows="3" class="w-full rounded-lg border border-slate-200 dark:border-slate-700 bg-white dark:bg-slate-900 px-3 py-2 text-xs text-slate-900 dark:text-slate-100 focus:outline-none focus:ring-2 focus:ring-indigo-500" placeholder="Contoh: Revisi faktur pajak masukan berdasarkan temuan audit internal..."></textarea>
                    </div>
                </div>

                <div class="mt-5 flex gap-3 border-t border-slate-200 dark:border-slate-700 pt-4">
                    <x-ui.button wire:click="$set('showBukaBukuModal', false)" variant="ghost" class="flex-1 min-h-11">
                        Batal
                    </x-ui.button>
                    <x-ui.button wire:click="eksekusiBukaBuku" variant="danger" class="flex-1 min-h-11">
                        Konfirmasi Buka Kembali
                    </x-ui.button>
                </div>
            </x-ui.card>
        </div>
    @endteleport
@endif

{{-- Modal Upload Rekening Koran Bank Multi-Format --}}
@if($showUploadRekonModal)
    @teleport('body')
        <div
            class="fixed inset-0 z-50 flex items-center justify-center bg-slate-950/60 p-4 overflow-y-auto"
            role="dialog"
            aria-modal="true"
            aria-label="Import Rekening Koran Bank"
        >
            <x-ui.card
                title="Import Rekening Koran Bank"
                subtitle="Dukung format e-Statement PDF (BCA, Mandiri, BRI, BNI), CSV KlikBCA, dan Excel."
                class="w-full max-w-lg flex flex-col my-auto shadow-xl"
            >
                <x-slot:action>
                    <x-ui.button
                        wire:click="$set('showUploadRekonModal', false)"
                        variant="ghost"
                        size="sm"
                        class="min-h-11 min-w-11"
                        aria-label="Tutup"
                    >
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12" />
                        </svg>
                    </x-ui.button>
                </x-slot:action>

                <div class="space-y-4">
                    <div>
                        <label class="block text-xs font-semibold text-slate-700 dark:text-slate-300 mb-1.5">Nama Bank</label>
                        <select wire:model="rekonNamaBank" class="w-full rounded-lg border border-slate-200 dark:border-slate-700 bg-white dark:bg-slate-900 px-3 py-2 text-xs font-medium text-slate-900 dark:text-slate-100 focus:outline-none focus:ring-2 focus:ring-indigo-500">
                            <option value="BCA">Bank Central Asia (BCA)</option>
                            <option value="Mandiri">Bank Mandiri</option>
                            <option value="BRI">Bank BRI</option>
                            <option value="BNI">Bank BNI</option>
                            <option value="Lainnya">Bank Lainnya</option>
                        </select>
                    </div>

                    <div>
                        <label class="block text-xs font-semibold text-slate-700 dark:text-slate-300 mb-1.5">Akun Buku Besar Bank di Sistem *</label>
                        <select wire:model="rekonAkunId" class="w-full rounded-lg border border-slate-200 dark:border-slate-700 bg-white dark:bg-slate-900 px-3 py-2 text-xs font-medium text-slate-900 dark:text-slate-100 focus:outline-none focus:ring-2 focus:ring-indigo-500">
                            <option value="">-- Pilih Akun Bank --</option>
                            @foreach($akunBankOptions as $ab)
                                <option value="{{ $ab->id }}">{{ $ab->kode }} - {{ $ab->nama }}</option>
                            @endforeach
                        </select>
                    </div>

                    <div>
                        <label class="block text-xs font-semibold text-slate-700 dark:text-slate-300 mb-1.5">Nomor Rekening (Opsional)</label>
                        <input type="text" wire:model="rekonNomorRekening" placeholder="Contoh: 8010293841" class="w-full rounded-lg border border-slate-200 dark:border-slate-700 bg-white dark:bg-slate-900 px-3 py-2 text-xs text-slate-900 dark:text-slate-100 focus:outline-none focus:ring-2 focus:ring-indigo-500" />
                    </div>

                    <div>
                        <label class="block text-xs font-semibold text-slate-700 dark:text-slate-300 mb-1.5">Berkas Rekening Koran (PDF / CSV / XLSX) *</label>
                        <input type="file" wire:model="rekonFile" accept=".pdf,.csv,.txt,.xlsx,.xls" class="w-full text-xs text-slate-600 dark:text-slate-300 file:mr-3 file:py-2 file:px-4 file:rounded-lg file:border-0 file:text-xs file:font-semibold file:bg-indigo-600 file:text-white hover:file:bg-indigo-700 cursor-pointer" />
                        <div wire:loading wire:target="rekonFile" class="text-xs text-amber-600 dark:text-amber-400 mt-1">Mengunggah dan membaca berkas...</div>
                        <p class="text-xs text-slate-500 dark:text-slate-400 mt-1">Sistem cerdas akan otomatis mengekstrak tanggal, mutasi DB/CR, dan nominal transaksi dari layout berkas.</p>
                    </div>
                </div>

                <div class="mt-5 flex gap-3 border-t border-slate-200 dark:border-slate-700 pt-4">
                    <x-ui.button wire:click="$set('showUploadRekonModal', false)" variant="ghost" class="flex-1 min-h-11">
                        Batal
                    </x-ui.button>
                    <x-ui.button wire:click="uploadRekonsiliasiBank" wire:loading.attr="disabled" variant="primary" class="flex-1 min-h-11">
                        Mulai Analisa &amp; Matching
                    </x-ui.button>
                </div>
            </x-ui.card>
        </div>
    @endteleport
@endif

{{-- Modal Penyesuaian Item Rekonsiliasi (Biaya Admin / Bunga) --}}
@if($penyesuaianModalOpen)
    @teleport('body')
        <div
            class="fixed inset-0 z-50 flex items-center justify-center bg-slate-950/60 p-4 overflow-y-auto"
            role="dialog"
            aria-modal="true"
            aria-label="Jurnal Penyesuaian Rekonsiliasi Bank"
        >
            <x-ui.card
                title="Jurnal Penyesuaian Rekonsiliasi Bank"
                subtitle="Posting jurnal 1-klik untuk menyelesaikan selisih mutasi rekening koran."
                class="w-full max-w-md flex flex-col my-auto shadow-xl"
            >
                <x-slot:action>
                    <x-ui.button
                        wire:click="$set('penyesuaianModalOpen', false)"
                        variant="ghost"
                        size="sm"
                        class="min-h-11 min-w-11"
                        aria-label="Tutup"
                    >
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12" />
                        </svg>
                    </x-ui.button>
                </x-slot:action>

                <div class="space-y-4">
                    <div>
                        <label class="block text-xs font-semibold text-slate-700 dark:text-slate-300 mb-1.5">Jenis Penyesuaian</label>
                        <select wire:model="penyesuaianJenis" class="w-full rounded-lg border border-slate-200 dark:border-slate-700 bg-white dark:bg-slate-900 px-3 py-2 text-xs font-medium text-slate-900 dark:text-slate-100 focus:outline-none focus:ring-2 focus:ring-indigo-500">
                            <option value="biaya_admin">Biaya Administrasi Bank (Beban)</option>
                            <option value="pendapatan_bunga">Pendapatan Bunga Bank (Pendapatan)</option>
                        </select>
                    </div>

                    <div>
                        <label class="block text-xs font-semibold text-slate-700 dark:text-slate-300 mb-1.5">Keterangan Tambahan (Opsional)</label>
                        <textarea wire:model="penyesuaianKeterangan" rows="2" class="w-full rounded-lg border border-slate-200 dark:border-slate-700 bg-white dark:bg-slate-900 px-3 py-2 text-xs text-slate-900 dark:text-slate-100 focus:outline-none focus:ring-2 focus:ring-indigo-500" placeholder="Contoh: Biaya admin bulanan kartu debit BCA..."></textarea>
                    </div>
                </div>

                <div class="mt-5 flex gap-3 border-t border-slate-200 dark:border-slate-700 pt-4">
                    <x-ui.button wire:click="$set('penyesuaianModalOpen', false)" variant="ghost" class="flex-1 min-h-11">
                        Batal
                    </x-ui.button>
                    <x-ui.button wire:click="eksekusiPenyesuaian" variant="primary" class="flex-1 min-h-11">
                        Posting Penyesuaian
                    </x-ui.button>
                </div>
            </x-ui.card>
        </div>
    @endteleport
@endif
