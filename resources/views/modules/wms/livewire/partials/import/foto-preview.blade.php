<div class="space-y-5">
    {{-- Top Summary Metrics --}}
    <div class="grid grid-cols-1 sm:grid-cols-3 gap-3 sm:gap-4">
        <div class="p-4 rounded-xl bg-up-bg-surface border border-up-border space-y-1">
            <div class="text-[11px] uppercase tracking-wider font-semibold text-up-text-muted">Total Berkas Terbaca</div>
            <div class="text-2xl font-bold text-up-text tabular-nums">{{ number_format((int) ($fotoScanResult['total'] ?? 0), 0, ',', '.') }} File</div>
            <div class="text-xs text-up-text-secondary">Berkas gambar yang dianalisis</div>
        </div>
        <div class="p-4 rounded-xl bg-up-mint/10 border border-up-mint/30 space-y-1">
            <div class="text-[11px] uppercase tracking-wider font-semibold text-emerald-700 dark:text-up-mint">SKU Cocok &amp; Siap Proses</div>
            <div class="text-2xl font-bold text-emerald-700 dark:text-up-mint tabular-nums">{{ number_format((int) ($fotoScanResult['matched_count'] ?? 0), 0, ',', '.') }} Foto</div>
            <div class="text-xs text-emerald-700/80 dark:text-up-mint/80">Terhubung langsung ke master produk</div>
        </div>
        <div class="p-4 rounded-xl bg-up-red/10 border border-up-red/30 space-y-1">
            <div class="text-[11px] uppercase tracking-wider font-semibold text-up-red">Dilewati / SKU Tidak Ada</div>
            <div class="text-2xl font-bold text-up-red tabular-nums">{{ number_format((int) ($fotoScanResult['skipped_count'] ?? 0), 0, ',', '.') }} File</div>
            <div class="text-xs text-up-red/80">Dilewati aman tanpa hentikan impor</div>
        </div>
    </div>

    @if(($fotoScanResult['skipped_count'] ?? 0) > 0)
        <div class="p-4 rounded-xl bg-up-amber/10 border border-up-amber/30 flex flex-col sm:flex-row sm:items-center justify-between gap-3">
            <div class="flex items-start gap-2.5">
                <svg class="w-5 h-5 text-amber-600 dark:text-up-amber shrink-0 mt-0.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                    <path d="m21.73 18-8-14a2 2 0 0 0-3.48 0l-8 14A2 2 0 0 0 4 21h16a2 2 0 0 0 1.73-3Z"/><path d="M12 9v4"/><path d="M12 17h.01"/>
                </svg>
                <div>
                    <h3 class="text-sm font-bold text-amber-800 dark:text-up-amber">
                        Terdeteksi {{ $fotoScanResult['skipped_count'] ?? 0 }} Berkas Foto Tanpa SKU Terdaftar
                    </h3>
                    <p class="text-xs text-up-text-secondary mt-0.5">
                        Berkas tanpa SKU akan dilewati secara aman agar proses penyimpanan tidak terhenti.
                    </p>
                </div>
            </div>
            <div class="flex items-center gap-2 flex-wrap">
                <button type="button"
                        wire:click="exportFotoErrorRows"
                        class="min-h-[38px] px-3 py-1.5 rounded-lg text-xs font-semibold bg-up-bg-surface hover:bg-up-bg-hover border border-up-border text-up-text cursor-pointer transition-colors inline-flex items-center gap-1.5">
                    <svg class="w-3.5 h-3.5 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                        <path d="M21 15v4a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-4"/><polyline points="7 10 12 15 17 10"/><line x1="12" x2="12" y1="15" y2="3"/>
                    </svg>
                    <span>Unduh CSV Error</span>
                </button>
                <button type="button"
                        wire:click="abaikanSemuaFotoError"
                        class="min-h-[38px] px-3 py-1.5 rounded-lg text-xs font-semibold bg-up-amber hover:bg-up-amber/90 text-slate-950 cursor-pointer transition-colors inline-flex items-center gap-1.5">
                    <svg class="w-3.5 h-3.5 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                        <polyline points="20 6 9 17 4 12"/>
                    </svg>
                    <span>Abaikan &amp; Lanjutkan Proses</span>
                </button>
                @if(! empty($resolusiErrorFoto ?? null))
                    <button type="button"
                            wire:click="batalAbaikanSemuaFotoError"
                            class="min-h-[38px] px-3 py-1.5 rounded-lg text-xs font-semibold bg-up-bg-muted hover:bg-up-bg-hover border border-up-border text-up-text-secondary cursor-pointer transition-colors">
                        Batal Abaikan
                    </button>
                @endif
            </div>
        </div>
    @endif

    @php
        $matchedList = $fotoScanResult['matched'] ?? [];
        $skippedList = $fotoScanResult['skipped'] ?? [];
        $displayList = match($fotoFilterTab) {
            'matched' => $matchedList,
            'skipped' => $skippedList,
            default => array_merge($matchedList, $skippedList),
        };
        $totalDisplayCount = count($displayList);
        $slicedDisplayList = array_slice($displayList, 0, 100);
    @endphp

    {{-- Filter Bar & File List --}}
    <div class="p-4 sm:p-5 rounded-xl bg-up-bg-surface border border-up-border space-y-4">
        <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3 border-b border-up-border pb-3">
            <div class="flex items-center gap-2 overflow-x-auto pb-1 sm:pb-0 no-scrollbar">
                <button type="button"
                        wire:click="setFotoFilterTab('all')"
                        class="min-h-[38px] px-3 py-1.5 rounded-lg text-xs font-semibold transition-colors cursor-pointer whitespace-nowrap {{ $fotoFilterTab === 'all' ? 'bg-up-primary text-white' : 'bg-up-bg-muted text-up-text-secondary hover:bg-up-bg-hover hover:text-up-text border border-up-border' }}">
                    Semua ({{ $fotoScanResult['total'] ?? 0 }})
                </button>
                <button type="button"
                        wire:click="setFotoFilterTab('matched')"
                        class="min-h-[38px] px-3 py-1.5 rounded-lg text-xs font-semibold transition-colors cursor-pointer whitespace-nowrap {{ $fotoFilterTab === 'matched' ? 'bg-up-mint text-slate-950 font-bold' : 'bg-up-bg-muted text-emerald-700 dark:text-up-mint hover:bg-up-mint/15 border border-up-border' }}">
                    Cocok ({{ $fotoScanResult['matched_count'] ?? 0 }})
                </button>
                <button type="button"
                        wire:click="setFotoFilterTab('skipped')"
                        class="min-h-[38px] px-3 py-1.5 rounded-lg text-xs font-semibold transition-colors cursor-pointer whitespace-nowrap {{ $fotoFilterTab === 'skipped' ? 'bg-up-red text-white' : 'bg-up-bg-muted text-up-red hover:bg-up-red/15 border border-up-border' }}">
                    Dilewati ({{ $fotoScanResult['skipped_count'] ?? 0 }})
                </button>
            </div>

            @if(($fotoScanResult['skipped_count'] ?? 0) > 0 && ! empty($fotoScanResult['skipped']))
                <button type="button"
                        wire:click="downloadFotoSkippedExcel"
                        class="min-h-[38px] px-3.5 py-1.5 rounded-lg bg-up-red/10 hover:bg-up-red/20 text-up-red border border-up-red/30 font-semibold text-xs transition-colors inline-flex items-center justify-center gap-1.5 cursor-pointer">
                    <svg class="w-3.5 h-3.5 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                        <path d="M21 15v4a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-4"/><polyline points="7 10 12 15 17 10"/><line x1="12" x2="12" y1="15" y2="3"/>
                    </svg>
                    <span>Unduh Daftar Dilewati (.xlsx)</span>
                </button>
            @endif
        </div>

        {{-- Mobile Cards (< md) --}}
        <div class="md:hidden space-y-2.5 max-h-96 overflow-y-auto">
            @forelse($slicedDisplayList as $idx => $row)
                @php
                    $isMatched = isset($row['produk_id']);
                    $fileLabel = $row['filename'] ?? ($row['name'] ?? '-');
                @endphp
                <div class="p-3 rounded-lg bg-up-bg-muted border border-up-border space-y-1.5">
                    <div class="flex items-start justify-between gap-2">
                        <div class="min-w-0">
                            <div class="font-mono text-xs font-semibold text-up-text truncate" title="{{ $fileLabel }}">
                                #{{ $idx + 1 }} &middot; {{ $fileLabel }}
                            </div>
                            <div class="mt-0.5 flex items-center gap-1.5 flex-wrap">
                                @if(! empty($row['sku']))
                                    <span class="px-1.5 py-0.5 rounded bg-up-primary/15 text-up-primary font-mono text-[11px] font-bold">{{ $row['sku'] }}</span>
                                @else
                                    <span class="text-[11px] text-up-text-muted italic">(SKU kosong)</span>
                                @endif
                                <span class="text-[11px] text-up-text-muted tabular-nums">
                                    {{ ! empty($row['size']) ? round($row['size'] / 1024, 1).' KB' : '-' }}
                                </span>
                            </div>
                        </div>
                        @if($isMatched)
                            <span class="shrink-0 px-2 py-0.5 rounded-full text-[11px] font-semibold bg-up-mint/15 text-emerald-700 dark:text-up-mint">Siap</span>
                        @else
                            <span class="shrink-0 px-2 py-0.5 rounded-full text-[11px] font-semibold bg-up-red/15 text-up-red">Dilewati</span>
                        @endif
                    </div>
                    <div class="text-xs">
                        @if($isMatched)
                            <span class="text-up-text">{{ $row['produk_nama'] ?? '-' }}</span>
                            @if(! empty($row['is_primary']))
                                <span class="ml-1 px-1.5 py-0.5 rounded text-[11px] bg-up-primary/15 text-up-primary font-semibold">Cover</span>
                            @endif
                        @else
                            <span class="text-up-red">{{ $row['reason'] ?? 'Dilewati' }}</span>
                        @endif
                    </div>
                </div>
            @empty
                <div class="py-8 text-center text-xs text-up-text-muted">Tidak ada berkas dalam filter ini.</div>
            @endforelse
        </div>

        {{-- Desktop Table (>= md) --}}
        <div class="hidden md:block overflow-x-auto max-h-96 overflow-y-auto rounded-lg border border-up-border">
            <table class="w-full text-left text-xs">
                <thead class="bg-up-bg-muted sticky top-0 z-10 text-[11px] uppercase font-semibold text-up-text-secondary border-b border-up-border">
                    <tr>
                        <th class="py-2.5 px-3">No</th>
                        <th class="py-2.5 px-3">Nama Berkas Asli</th>
                        <th class="py-2.5 px-3">SKU Terdeteksi</th>
                        <th class="py-2.5 px-3">Produk Sistem</th>
                        <th class="py-2.5 px-3">Ukuran</th>
                        <th class="py-2.5 px-3">Status Pemetaan</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-up-border font-mono">
                    @forelse($slicedDisplayList as $idx => $row)
                        @php
                            $isMatched = isset($row['produk_id']);
                            $fileLabel = $row['filename'] ?? ($row['name'] ?? '-');
                        @endphp
                        <tr class="hover:bg-up-bg-hover transition-colors">
                            <td class="py-2 px-3 text-up-text-muted tabular-nums">{{ $idx + 1 }}</td>
                            <td class="py-2 px-3 font-semibold text-up-text truncate max-w-xs" title="{{ $fileLabel }}">
                                {{ $fileLabel }}
                            </td>
                            <td class="py-2 px-3">
                                @if(! empty($row['sku']))
                                    <span class="px-1.5 py-0.5 rounded bg-up-primary/15 font-bold text-up-primary">
                                        {{ $row['sku'] }}
                                    </span>
                                @else
                                    <span class="text-up-text-muted italic">(kosong)</span>
                                @endif
                            </td>
                            <td class="py-2 px-3 font-sans">
                                @if($isMatched)
                                    <span class="text-up-text">{{ $row['produk_nama'] ?? '-' }}</span>
                                    @if(! empty($row['is_primary']))
                                        <span class="ml-1 text-[11px] px-1.5 py-0.5 rounded bg-up-primary/15 text-up-primary font-semibold">Cover</span>
                                    @endif
                                @else
                                    <span class="text-up-red text-xs">{{ $row['reason'] ?? 'Dilewati' }}</span>
                                @endif
                            </td>
                            <td class="py-2 px-3 text-up-text-muted text-xs tabular-nums">
                                {{ ! empty($row['size']) ? round($row['size'] / 1024, 1).' KB' : '-' }}
                            </td>
                            <td class="py-2 px-3 font-sans">
                                @if($isMatched)
                                    <span class="inline-flex items-center gap-1.5 text-xs text-emerald-700 dark:text-up-mint font-semibold">
                                        <span class="w-1.5 h-1.5 rounded-full bg-up-mint"></span>
                                        <span>Siap Dimetakan</span>
                                    </span>
                                @else
                                    <span class="inline-flex items-center gap-1.5 text-xs text-up-red font-semibold">
                                        <span class="w-1.5 h-1.5 rounded-full bg-up-red"></span>
                                        <span>Dilewati (Skip)</span>
                                    </span>
                                @endif
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="6" class="py-6 text-center text-up-text-muted font-sans">Tidak ada berkas dalam filter ini.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        @if($totalDisplayCount > 100)
            <div class="p-2.5 rounded-lg bg-up-bg-muted border border-up-border text-xs text-up-text-secondary text-center tabular-nums">
                Menampilkan 100 dari total {{ number_format($totalDisplayCount, 0, ',', '.') }} berkas foto pertama. Seluruh berkas akan diproses oleh antrian sistem.
            </div>
        @endif

        <div class="flex flex-col sm:flex-row items-center justify-between gap-3 pt-3 border-t border-up-border">
            <button type="button"
                    wire:click="resetFotoUpload"
                    class="w-full sm:w-auto min-h-[44px] px-5 py-2.5 rounded-xl bg-up-bg-muted hover:bg-up-bg-hover border border-up-border text-up-text font-semibold text-xs transition-colors cursor-pointer inline-flex items-center justify-center gap-1.5">
                <svg class="w-4 h-4 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                    <path d="m12 19-7-7 7-7"/><path d="M19 12H5"/>
                </svg>
                <span>Batal &amp; Pilih Ulang</span>
            </button>

            <button type="button"
                    wire:click="startFotoProcessing"
                    @if(($fotoScanResult['matched_count'] ?? 0) === 0) disabled @endif
                    class="w-full sm:w-auto min-h-[44px] px-6 py-2.5 rounded-xl bg-up-primary hover:bg-up-primary/90 text-white font-bold text-xs transition-colors inline-flex items-center justify-center gap-2 cursor-pointer disabled:opacity-50 disabled:cursor-not-allowed">
                <svg class="w-4 h-4 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                    <polygon points="5 3 19 12 5 21 5 3"/>
                </svg>
                <span>Mulai Proses Kompresi &amp; Simpan ({{ $fotoScanResult['matched_count'] ?? 0 }} Foto)</span>
            </button>
        </div>
    </div>
</div>
