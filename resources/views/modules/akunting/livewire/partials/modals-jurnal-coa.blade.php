{{-- Modal Jurnal Manual --}}
@if($showJurnalManual)
    @teleport('body')
        <div
            class="fixed inset-0 z-50 flex items-center justify-center bg-slate-950/60 p-3 sm:p-4"
            role="dialog"
            aria-modal="true"
            aria-labelledby="modal-jurnal-manual-title"
        >
            <x-ui.card
                title="Jurnal Manual"
                subtitle="Pilih akun COA aktif, tentukan sisi, lalu cocokkan nominal debit dan kredit."
                class="w-full max-w-5xl max-h-[92vh] flex flex-col shadow-xl"
            >
                <x-slot:action>
                    <x-ui.button
                        wire:click="tutupJurnalManual"
                        variant="ghost"
                        size="sm"
                        class="min-h-11 min-w-11"
                        aria-label="Tutup formulir jurnal manual"
                        title="Tutup"
                    >
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12" />
                        </svg>
                    </x-ui.button>
                </x-slot:action>

                @php
                    $errorTanggal = $manualValidation['errors']['tanggal'][0] ?? null;
                    $errorDeskripsi = $manualValidation['errors']['deskripsi'][0] ?? null;
                @endphp

                <div class="min-h-0 flex-1 space-y-5 overflow-y-auto pr-1">
                    <div class="grid grid-cols-1 sm:grid-cols-3 gap-3">
                        <div>
                            <label for="jurnal-tanggal" class="block text-xs font-semibold text-slate-700 dark:text-slate-300 mb-1.5">Tanggal *</label>
                            <input
                                id="jurnal-tanggal"
                                type="date"
                                wire:model.live="manualTanggal"
                                aria-describedby="jurnal-error-tanggal"
                                @class([
                                    'w-full rounded-lg border bg-white dark:bg-slate-900 px-3 py-2.5 text-xs font-medium text-slate-900 dark:text-slate-100 focus:outline-none focus:ring-2 focus:ring-indigo-500',
                                    'border-rose-500' => $errorTanggal,
                                    'border-slate-200 dark:border-slate-700' => ! $errorTanggal,
                                ])
                            />
                            @if($errorTanggal)
                                <p id="jurnal-error-tanggal" class="mt-1.5 text-xs font-medium text-rose-600 dark:text-rose-400">{{ $errorTanggal }}</p>
                            @endif
                        </div>
                        <div>
                            <label for="jurnal-deskripsi" class="block text-xs font-semibold text-slate-700 dark:text-slate-300 mb-1.5">Deskripsi *</label>
                            <input
                                id="jurnal-deskripsi"
                                type="text"
                                wire:model.live.debounce.300ms="manualDeskripsi"
                                placeholder="Contoh: Penyesuaian biaya operasional"
                                aria-describedby="jurnal-error-deskripsi"
                                @class([
                                    'w-full rounded-lg border bg-white dark:bg-slate-900 px-3 py-2.5 text-xs font-medium text-slate-900 dark:text-slate-100 focus:outline-none focus:ring-2 focus:ring-indigo-500',
                                    'border-rose-500' => $errorDeskripsi,
                                    'border-slate-200 dark:border-slate-700' => ! $errorDeskripsi,
                                ])
                            />
                            @if($errorDeskripsi)
                                <p id="jurnal-error-deskripsi" class="mt-1.5 text-xs font-medium text-rose-600 dark:text-rose-400">{{ $errorDeskripsi }}</p>
                            @endif
                        </div>
                        <div>
                            <label class="block text-xs font-semibold text-slate-700 dark:text-slate-300 mb-1.5">Lampiran Bukti (PDF/Foto) *</label>
                            <input
                                type="file"
                                wire:model="manualLampiran"
                                accept=".pdf,.jpg,.jpeg,.png"
                                class="w-full text-xs text-slate-600 dark:text-slate-300 file:mr-2 file:py-2 file:px-3 file:rounded-lg file:border-0 file:text-xs file:font-semibold file:bg-indigo-600 file:text-white hover:file:bg-indigo-700 cursor-pointer"
                            />
                            <div wire:loading wire:target="manualLampiran" class="text-xs text-amber-600 dark:text-amber-400 mt-1">Mengunggah berkas...</div>
                        </div>
                    </div>

                    <div>
                        <div class="mb-3 flex flex-col sm:flex-row sm:items-center justify-between gap-2">
                            <div>
                                <p class="text-xs font-bold text-slate-800 dark:text-slate-200">Baris Entri</p>
                                <p class="mt-0.5 text-xs text-slate-500 dark:text-slate-400">Akun debit hanya menampilkan akun bersaldo normal debit; sebaliknya untuk kredit.</p>
                            </div>
                            <x-ui.button wire:click="addManualLine" size="sm" variant="primary" class="min-h-11 shrink-0">
                                + Tambah Baris
                            </x-ui.button>
                        </div>

                        <div class="space-y-3">
                            @foreach($manualLines as $idx => $line)
                                @php
                                    $line = is_array($line) ? $line : [];
                                    $sisi = $line['sisi'] ?? 'debit';
                                    $akunPilihan = $akunJurnalOptions->where('saldo_normal', $sisi);
                                    $errorAkun = $manualValidation['errors']['baris'][$idx]['akun_kode'][0] ?? null;
                                    $errorJumlah = $manualValidation['errors']['baris'][$idx]['jumlah'][0] ?? null;
                                @endphp

                                <div
                                    wire:key="jurnal-line-{{ $line['uid'] ?? $idx }}"
                                    class="rounded-xl border border-slate-200 dark:border-slate-700 bg-slate-50 dark:bg-slate-800/50 p-3 sm:p-4"
                                >
                                    <div class="grid grid-cols-1 gap-3 lg:grid-cols-[160px_minmax(240px,1fr)_180px_76px] lg:items-end">
                                        <div>
                                            <div class="mb-1.5 flex items-center justify-between gap-2">
                                                <span class="text-xs font-bold uppercase tracking-wider text-slate-500 dark:text-slate-400">Baris {{ $idx + 1 }}</span>
                                                <x-ui.badge :variant="$sisi === 'debit' ? 'warning' : 'success'">
                                                    {{ ucfirst($sisi) }}
                                                </x-ui.badge>
                                            </div>
                                            <div class="inline-flex w-full rounded-lg border border-slate-200 dark:border-slate-700 bg-white dark:bg-slate-900 p-1" role="group" aria-label="Sisi baris {{ $idx + 1 }}">
                                                <button
                                                    type="button"
                                                    wire:click="setManualLineSide({{ $idx }}, 'debit')"
                                                    aria-pressed="{{ $sisi === 'debit' ? 'true' : 'false' }}"
                                                    @class([
                                                        'min-h-10 flex-1 rounded-md text-xs font-semibold cursor-pointer transition-colors',
                                                        'bg-amber-500/15 text-amber-600 dark:text-amber-400 border border-amber-500/30' => $sisi === 'debit',
                                                        'text-slate-500 dark:text-slate-400 hover:text-slate-900 dark:hover:text-white' => $sisi !== 'debit',
                                                    ])
                                                >
                                                    Debit
                                                </button>
                                                <button
                                                    type="button"
                                                    wire:click="setManualLineSide({{ $idx }}, 'kredit')"
                                                    aria-pressed="{{ $sisi === 'kredit' ? 'true' : 'false' }}"
                                                    @class([
                                                        'min-h-10 flex-1 rounded-md text-xs font-semibold cursor-pointer transition-colors',
                                                        'bg-emerald-500/15 text-emerald-600 dark:text-emerald-400 border border-emerald-500/30' => $sisi === 'kredit',
                                                        'text-slate-500 dark:text-slate-400 hover:text-slate-900 dark:hover:text-white' => $sisi !== 'kredit',
                                                    ])
                                                >
                                                    Kredit
                                                </button>
                                            </div>
                                        </div>

                                        <div class="min-w-0">
                                            <label for="jurnal-akun-{{ $idx }}" class="block text-xs font-semibold text-slate-700 dark:text-slate-300 mb-1.5">Akun COA *</label>
                                            <select
                                                id="jurnal-akun-{{ $idx }}"
                                                wire:model.live="manualLines.{{ $idx }}.akun_kode"
                                                aria-describedby="jurnal-error-akun-{{ $idx }}"
                                                @class([
                                                    'w-full rounded-lg border bg-white dark:bg-slate-900 px-3 py-2.5 text-xs font-medium text-slate-900 dark:text-slate-100 focus:outline-none focus:ring-2 focus:ring-indigo-500',
                                                    'border-rose-500' => $errorAkun,
                                                    'border-slate-200 dark:border-slate-700' => ! $errorAkun,
                                                ])
                                            >
                                                <option value="">Pilih kode — nama akun</option>
                                                @foreach($akunPilihan as $akun)
                                                    <option value="{{ $akun->kode }}">
                                                        {{ $akun->kode }} — {{ $akun->nama }} ({{ ucfirst($akun->tipe) }})
                                                    </option>
                                                @endforeach
                                            </select>
                                            @if($errorAkun)
                                                <p id="jurnal-error-akun-{{ $idx }}" class="mt-1.5 text-xs font-medium text-rose-600 dark:text-rose-400">{{ $errorAkun }}</p>
                                            @endif
                                        </div>

                                        <div>
                                            <label for="jurnal-jumlah-{{ $idx }}" class="block text-xs font-semibold text-slate-700 dark:text-slate-300 mb-1.5">
                                                Nominal {{ ucfirst($sisi) }} (Rp) *
                                            </label>
                                            <input
                                                id="jurnal-jumlah-{{ $idx }}"
                                                type="text"
                                                inputmode="numeric"
                                                x-format-number
                                                wire:model.live="manualLines.{{ $idx }}.jumlah"
                                                placeholder="0"
                                                aria-describedby="jurnal-error-jumlah-{{ $idx }}"
                                                @class([
                                                    'w-full rounded-lg border bg-white dark:bg-slate-900 px-3 py-2.5 text-sm font-bold tabular-nums font-mono focus:outline-none focus:ring-2 focus:ring-indigo-500',
                                                    'text-amber-600 dark:text-amber-400' => $sisi === 'debit',
                                                    'text-emerald-600 dark:text-emerald-400' => $sisi === 'kredit',
                                                    'border-rose-500' => $errorJumlah,
                                                    'border-slate-200 dark:border-slate-700' => ! $errorJumlah,
                                                ])
                                            />
                                            @if($errorJumlah)
                                                <p id="jurnal-error-jumlah-{{ $idx }}" class="mt-1.5 text-xs font-medium text-rose-600 dark:text-rose-400">{{ $errorJumlah }}</p>
                                            @endif
                                        </div>

                                        <x-ui.button
                                            wire:click="removeManualLine({{ $idx }})"
                                            variant="danger"
                                            size="sm"
                                            :disabled="count($manualLines) <= 2"
                                            class="min-h-11"
                                            aria-label="Hapus baris {{ $idx + 1 }}"
                                            title="{{ count($manualLines) > 2 ? 'Hapus baris' : 'Minimal dua baris' }}"
                                        >
                                            Hapus
                                        </x-ui.button>
                                    </div>
                                </div>
                            @endforeach
                        </div>
                    </div>

                    @php
                        $totalDebit = $manualValidation['debit'];
                        $totalKredit = $manualValidation['kredit'];
                        $selisih = $manualValidation['selisih'];
                        $badgeVariant = $manualValidation['balanced'] ? 'success' : (($totalDebit + $totalKredit) > 0 ? 'danger' : 'warning');
                        $labelValidasi = $manualValidation['balanced']
                            ? 'Seimbang'
                            : (($totalDebit + $totalKredit) > 0
                                ? ($selisih > 0 ? 'Kurang Kredit' : 'Kurang Debit')
                                : 'Belum Ada Nominal');
                    @endphp

                    <x-ui.card
                        title="Verifikasi Otomatis"
                        subtitle="Diperbarui setiap tanggal, akun, sisi, atau nominal berubah."
                    >
                        <div class="mb-4 flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
                            <x-ui.badge :variant="$badgeVariant">
                                {{ $labelValidasi }}
                            </x-ui.badge>
                            <p class="text-xs text-slate-500 dark:text-slate-400">
                                @if($manualValidation['can_submit'])
                                    Semua baris valid. Jurnal siap ditinjau dan diposting.
                                @else
                                    Selesaikan peringatan berikut sebelum jurnal dapat diposting.
                                @endif
                            </p>
                        </div>

                        <div class="grid grid-cols-1 sm:grid-cols-3 gap-3">
                            <div class="rounded-xl border border-amber-500/20 bg-amber-500/10 p-3">
                                <p class="text-xs font-bold uppercase tracking-wider text-amber-600 dark:text-amber-400">Total Debit</p>
                                <p class="mt-1 text-lg font-black tabular-nums font-mono text-amber-600 dark:text-amber-400">Rp {{ number_format($totalDebit, 0, ',', '.') }}</p>
                            </div>
                            <div class="rounded-xl border border-emerald-500/20 bg-emerald-500/10 p-3">
                                <p class="text-xs font-bold uppercase tracking-wider text-emerald-600 dark:text-emerald-400">Total Kredit</p>
                                <p class="mt-1 text-lg font-black tabular-nums font-mono text-emerald-600 dark:text-emerald-400">Rp {{ number_format($totalKredit, 0, ',', '.') }}</p>
                            </div>
                            <div @class([
                                'rounded-xl border p-3',
                                'border-emerald-500/20 bg-emerald-500/10' => $manualValidation['balanced'],
                                'border-rose-500/20 bg-rose-500/10' => ! $manualValidation['balanced'] && ($totalDebit + $totalKredit) > 0,
                                'border-slate-200 dark:border-slate-700 bg-slate-50 dark:bg-slate-800/40' => ! $manualValidation['balanced'] && ($totalDebit + $totalKredit) === 0,
                            ])>
                                <p @class([
                                    'text-xs font-bold uppercase tracking-wider',
                                    'text-emerald-600 dark:text-emerald-400' => $manualValidation['balanced'],
                                    'text-rose-600 dark:text-rose-400' => ! $manualValidation['balanced'] && ($totalDebit + $totalKredit) > 0,
                                    'text-slate-500 dark:text-slate-400' => ! $manualValidation['balanced'] && ($totalDebit + $totalKredit) === 0,
                                ])>Selisih Debit - Kredit</p>
                                <p @class([
                                    'mt-1 text-lg font-black tabular-nums font-mono',
                                    'text-emerald-600 dark:text-emerald-400' => $manualValidation['balanced'],
                                    'text-rose-600 dark:text-rose-400' => ! $manualValidation['balanced'] && ($totalDebit + $totalKredit) > 0,
                                    'text-slate-700 dark:text-slate-300' => ! $manualValidation['balanced'] && ($totalDebit + $totalKredit) === 0,
                                ])>
                                    {{ $selisih > 0 ? '+' : ($selisih < 0 ? '-' : '') }} Rp {{ number_format(abs($selisih), 0, ',', '.') }}
                                </p>
                            </div>
                        </div>

                        @if($manualValidation['messages'])
                            <div class="mt-4 rounded-xl border border-rose-500/25 bg-rose-500/10 p-3" role="alert" aria-live="polite">
                                <p class="text-xs font-bold uppercase tracking-wider text-rose-600 dark:text-rose-400">Yang perlu diperbaiki</p>
                                <ul class="mt-2 space-y-1.5 text-xs text-rose-600 dark:text-rose-400 list-disc pl-4">
                                    @foreach($manualValidation['messages'] as $message)
                                        <li>{{ $message }}</li>
                                    @endforeach
                                </ul>
                            </div>
                        @endif
                    </x-ui.card>
                </div>

                <div class="mt-5 flex flex-col-reverse gap-3 border-t border-slate-200 dark:border-slate-700 pt-4 sm:flex-row sm:items-center">
                    <x-ui.button wire:click="tutupJurnalManual" variant="ghost" size="lg" class="sm:flex-1">
                        Batal
                    </x-ui.button>
                    <x-ui.button
                        wire:click="tinjauJurnalManual"
                        variant="success"
                        size="lg"
                        class="sm:flex-[2]"
                        :disabled="! $manualValidation['can_submit']"
                        x-bind:disabled="!{{ $manualValidation['can_submit'] ? 'true' : 'false' }}"
                        wire:loading.attr="disabled"
                        wire:target="tinjauJurnalManual,simpanJurnalManual"
                    >
                        <span wire:loading.remove wire:target="tinjauJurnalManual,simpanJurnalManual">Tinjau &amp; Posting</span>
                        <span wire:loading wire:target="tinjauJurnalManual,simpanJurnalManual">Memeriksa...</span>
                    </x-ui.button>
                </div>
            </x-ui.card>
        </div>
    @endteleport
@endif

{{-- ConfirmDialog untuk mencegah posting tak sengaja --}}
@if($showJurnalConfirmation)
    @teleport('body')
        <div
            class="fixed inset-0 z-[60] flex items-center justify-center bg-slate-950/60 p-4"
            role="dialog"
            aria-modal="true"
            aria-label="Konfirmasi Posting Jurnal"
        >
            <x-ui.card
                title="Konfirmasi Posting Jurnal"
                subtitle="Periksa ringkasan terakhir sebelum jurnal masuk ke buku besar."
                class="w-full max-w-lg shadow-xl"
            >
                <div class="rounded-xl border border-emerald-500/25 bg-emerald-500/10 p-4">
                    <div class="flex items-center justify-between gap-3">
                        <span class="text-xs font-semibold text-slate-700 dark:text-slate-300">Total Jurnal</span>
                        <x-ui.badge variant="success">Siap Diposting</x-ui.badge>
                    </div>
                    <p class="mt-3 text-2xl font-black tabular-nums font-mono text-emerald-600 dark:text-emerald-400">
                        Rp {{ number_format($manualValidation['debit'], 0, ',', '.') }}
                    </p>
                    <p class="mt-1 text-xs text-slate-500 dark:text-slate-400">
                        Debit = Kredit · {{ count($manualLines) }} baris entri · {{ $manualTanggal ? \Carbon\Carbon::parse($manualTanggal)->format('d/m/Y') : '-' }}
                    </p>
                </div>

                <div class="mt-4 space-y-2">
                    @foreach($manualLines as $idx => $line)
                        @php
                            $line = is_array($line) ? $line : [];
                            $akunTerpilih = $akunJurnalOptions->firstWhere('kode', $line['akun_kode'] ?? '');
                            $sisi = $line['sisi'] ?? 'debit';
                        @endphp
                        <div class="flex items-center justify-between gap-3 rounded-xl border border-slate-200 dark:border-slate-700 bg-slate-50 dark:bg-slate-800/50 px-3 py-2.5">
                            <div class="min-w-0">
                                <p class="truncate text-xs font-semibold text-slate-900 dark:text-slate-100">{{ $akunTerpilih?->nama ?? 'Akun tidak ditemukan' }}</p>
                                <p class="font-mono text-xs text-slate-500 dark:text-slate-400">{{ $akunTerpilih?->kode ?? '-' }}</p>
                            </div>
                            <div class="text-right">
                                <x-ui.badge :variant="$sisi === 'debit' ? 'warning' : 'success'">{{ ucfirst($sisi) }}</x-ui.badge>
                                <p class="mt-1 text-xs font-bold tabular-nums font-mono {{ $sisi === 'debit' ? 'text-amber-600 dark:text-amber-400' : 'text-emerald-600 dark:text-emerald-400' }}">
                                    Rp {{ number_format((float) ($line['jumlah'] ?? 0), 0, ',', '.') }}
                                </p>
                            </div>
                        </div>
                    @endforeach
                </div>

                <p class="mt-4 text-xs leading-relaxed text-slate-500 dark:text-slate-400">
                    Setelah diposting, jurnal ini menjadi bagian dari buku besar cabang aktif dan tidak dapat diubah dari halaman ini.
                </p>

                <div class="mt-5 flex flex-col-reverse gap-3 sm:flex-row">
                    <x-ui.button wire:click="batalTinjauJurnalManual" variant="ghost" size="lg" class="sm:flex-1">
                        Batal, Periksa Lagi
                    </x-ui.button>
                    <x-ui.button
                        wire:click="simpanJurnalManual"
                        variant="success"
                        size="lg"
                        class="sm:flex-[2]"
                        wire:loading.attr="disabled"
                        wire:target="simpanJurnalManual"
                    >
                        Ya, Posting Sekarang
                    </x-ui.button>
                </div>
            </x-ui.card>
        </div>
    @endteleport
@endif

{{-- Modal COA --}}
@if($showCoaModal)
    @teleport('body')
        <div
            class="fixed inset-0 z-50 flex items-center justify-center bg-slate-950/60 p-4"
            role="dialog"
            aria-modal="true"
            aria-label="{{ ! empty($coaForm['id']) ? 'Edit Akun COA' : 'Tambah Akun COA' }}"
        >
            <x-ui.card
                :title="! empty($coaForm['id']) ? 'Edit Akun COA' : 'Tambah Akun COA'"
                class="w-full max-w-md shadow-xl"
            >
                <x-slot:action>
                    <x-ui.button
                        wire:click="$set('showCoaModal', false)"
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
                    <div class="grid grid-cols-2 gap-3">
                        <div>
                            <label class="block text-xs font-semibold text-slate-700 dark:text-slate-300 mb-1.5">Kode *</label>
                            <input type="text" wire:model="coaForm.kode" class="w-full rounded-lg border border-slate-200 dark:border-slate-700 bg-white dark:bg-slate-900 px-3 py-2 text-xs font-mono font-medium text-slate-900 dark:text-slate-100 focus:outline-none focus:ring-2 focus:ring-indigo-500" placeholder="520-06" />
                        </div>
                        <div>
                            <label class="block text-xs font-semibold text-slate-700 dark:text-slate-300 mb-1.5">Kelompok *</label>
                            <input type="text" wire:model="coaForm.kelompok" class="w-full rounded-lg border border-slate-200 dark:border-slate-700 bg-white dark:bg-slate-900 px-3 py-2 text-xs font-medium text-slate-900 dark:text-slate-100 focus:outline-none focus:ring-2 focus:ring-indigo-500" placeholder="beban_operasional" />
                        </div>
                    </div>
                    <div>
                        <label class="block text-xs font-semibold text-slate-700 dark:text-slate-300 mb-1.5">Nama Akun *</label>
                        <input type="text" wire:model="coaForm.nama" class="w-full rounded-lg border border-slate-200 dark:border-slate-700 bg-white dark:bg-slate-900 px-3 py-2 text-xs font-medium text-slate-900 dark:text-slate-100 focus:outline-none focus:ring-2 focus:ring-indigo-500" placeholder="Beban Admin Bank" />
                    </div>
                    <div class="grid grid-cols-2 gap-3">
                        <div>
                            <label class="block text-xs font-semibold text-slate-700 dark:text-slate-300 mb-1.5">Tipe *</label>
                            <select wire:model="coaForm.tipe" class="w-full rounded-lg border border-slate-200 dark:border-slate-700 bg-white dark:bg-slate-900 px-3 py-2 text-xs font-medium text-slate-900 dark:text-slate-100 focus:outline-none focus:ring-2 focus:ring-indigo-500">
                                @foreach(['aset' => 'Aset', 'kewajiban' => 'Kewajiban', 'ekuitas' => 'Ekuitas', 'pendapatan' => 'Pendapatan', 'beban' => 'Beban'] as $v => $l)
                                    <option value="{{ $v }}">{{ $l }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div>
                            <label class="block text-xs font-semibold text-slate-700 dark:text-slate-300 mb-1.5">Saldo Normal *</label>
                            <select wire:model="coaForm.saldo_normal" class="w-full rounded-lg border border-slate-200 dark:border-slate-700 bg-white dark:bg-slate-900 px-3 py-2 text-xs font-medium text-slate-900 dark:text-slate-100 focus:outline-none focus:ring-2 focus:ring-indigo-500">
                                <option value="debit">Debit</option>
                                <option value="kredit">Kredit</option>
                            </select>
                        </div>
                    </div>

                    {{-- [F-08] akun kontra eksplisit: saldo normal wajib kebalikan tipe --}}
                    <label class="flex items-start gap-2 mt-4 text-xs font-semibold text-slate-700 dark:text-slate-300 cursor-pointer">
                        <input type="checkbox" wire:model="coaForm.is_kontra" class="mt-0.5 rounded border-slate-300 dark:border-slate-600 text-indigo-600 focus:ring-indigo-500" />
                        <span>Akun kontra (pengurang kelompok tipe, mis. retur penjualan / akumulasi depresiasi) — saldo normal wajib kebalikan dari tipe.</span>
                    </label>
                </div>

                <div class="flex gap-3 pt-4 border-t border-slate-200 dark:border-slate-700 mt-5">
                    <x-ui.button wire:click="$set('showCoaModal', false)" variant="ghost" class="flex-1 min-h-11">Batal</x-ui.button>
                    <x-ui.button wire:click="simpanCoa" variant="primary" class="flex-1 min-h-11">Simpan Akun</x-ui.button>
                </div>
            </x-ui.card>
        </div>
    @endteleport
@endif

{{-- Modal Reversal / Pembalik Jurnal --}}
@if($showReversalModal)
    @teleport('body')
        <div
            class="fixed inset-0 z-50 flex items-center justify-center bg-slate-950/60 p-4 overflow-y-auto"
            role="dialog"
            aria-modal="true"
            aria-label="Pembalik Jurnal"
        >
            <x-ui.card
                title="Pembalik Jurnal (Reversal / Storno)"
                subtitle="Kepatuhan ISO: Jurnal posted tidak dapat dihapus/diedit. Koreksi dilakukan dengan membalik posisi Debit & Kredit."
                class="w-full max-w-lg flex flex-col my-auto shadow-xl"
            >
                <x-slot:action>
                    <x-ui.button
                        wire:click="$set('showReversalModal', false)"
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
                        <p class="font-bold">INFORMASI REVERSAL:</p>
                        <p>Nomor Jurnal Asal: <strong class="font-mono text-slate-900 dark:text-white">{{ $reversalNoJurnal }}</strong></p>
                        <p>Sistem akan membuat jurnal baru dengan tanggal hari ini yang membalik seluruh baris transaksi (Debit menjadi Kredit, Kredit menjadi Debit).</p>
                        <p>Status jurnal asal akan ditandai <span class="text-rose-600 dark:text-rose-400 font-bold">DIBALIK</span> dan tidak dapat di-reversal ulang.</p>
                    </div>

                    <div>
                        <label class="block text-xs font-semibold text-slate-700 dark:text-slate-300 mb-1.5">Alasan Pembalikan Jurnal * (Wajib untuk Rekam Audit ISO)</label>
                        <textarea wire:model="reversalAlasan" rows="3" class="w-full rounded-lg border border-slate-200 dark:border-slate-700 bg-white dark:bg-slate-900 px-3 py-2 text-xs text-slate-900 dark:text-slate-100 focus:outline-none focus:ring-2 focus:ring-indigo-500" placeholder="Contoh: Kesalahan pemilihan akun kas/bank pada saat input POS..."></textarea>
                    </div>
                </div>

                <div class="mt-5 flex gap-3 border-t border-slate-200 dark:border-slate-700 pt-4">
                    <x-ui.button wire:click="$set('showReversalModal', false)" variant="ghost" class="flex-1 min-h-11">
                        Batal
                    </x-ui.button>
                    <x-ui.button wire:click="eksekusiReversal" variant="danger" class="flex-1 min-h-11">
                        Konfirmasi Balik Jurnal
                    </x-ui.button>
                </div>
            </x-ui.card>
        </div>
    @endteleport
@endif
