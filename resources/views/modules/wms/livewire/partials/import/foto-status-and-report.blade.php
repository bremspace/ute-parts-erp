@php
    $log = $activeFotoImportLog;
    $isProses = ($log['status'] ?? '') === 'proses' || $fotoStep === 'processing';
    $isGagal = ($log['status'] ?? '') === 'gagal';
    $isSelesai = ($log['status'] ?? '') === 'selesai' || $fotoStep === 'completed';

    $totalItems = (int) ($log['total_baris'] ?? ($fotoScanResult['matched_count'] ?? ($fotoCompletedSummary['total'] ?? 0)));
    $suksesCount = (int) ($log['sukses'] ?? ($fotoSuccessCount ?: ($fotoCompletedSummary['success'] ?? 0)));
    $gagalCount = (int) ($log['gagal'] ?? ($fotoErrorCount ?: ($fotoCompletedSummary['error'] ?? 0)));
    $skipCount = (int) ($log['skip'] ?? ($fotoCompletedSummary['skipped'] ?? 0));
    $selesaiCount = (int) ($log['selesai'] ?? ($suksesCount + $gagalCount + $skipCount));
    $persen = (int) ($log['persen'] ?? ($totalItems > 0 ? min(100, round(($selesaiCount / $totalItems) * 100)) : 0));

    $detailList = $log['detail'] ?? [];
    $gagalItems = $log['gagal_rows'] ?? array_values(array_filter($detailList, fn ($d) => is_array($d) && ($d['status'] ?? '') === 'gagal'));
    $skipItems = $log['skip_rows'] ?? array_values(array_filter($detailList, fn ($d) => is_array($d) && ($d['status'] ?? '') === 'skip'));
    $okItems = $log['ok_rows'] ?? array_values(array_filter($detailList, fn ($d) => is_array($d) && in_array($d['status'] ?? '', ['ok', 'success'], true)));

    $filteredItems = match ($fotoErrorFilterTab) {
        'sukses' => $okItems,
        'gagal' => $gagalItems,
        'skip' => $skipItems,
        default => ! empty($detailList) ? $detailList : array_merge($okItems, $skipItems, $gagalItems),
    };

    if ($fotoResultSearch !== '') {
        $searchQuery = strtolower(trim($fotoResultSearch));
        $filteredItems = array_values(array_filter($filteredItems, function ($item) use ($searchQuery) {
            $sku = strtolower((string) ($item['sku'] ?? ''));
            $file = strtolower((string) ($item['file'] ?? ($item['filename'] ?? '')));
            $nama = strtolower((string) ($item['nama'] ?? ($item['produk_nama'] ?? '')));
            return str_contains($sku, $searchQuery) || str_contains($file, $searchQuery) || str_contains($nama, $searchQuery);
        }));
    }

    $totalFilteredCount = count($filteredItems);
    $recentFeed = $log['recent'] ?? ($fotoRecentStream ?? []);
    $allowStop = $allowStopProcessing ?? false;
@endphp

<div class="space-y-6">
    {{-- Status & Progress Card --}}
    <div class="p-6 sm:p-8 rounded-2xl bg-up-bg-surface border border-up-border text-center space-y-5">
        <div class="flex items-center justify-center">
            @if($isProses)
                <div class="w-14 h-14 rounded-2xl bg-up-primary/15 border border-up-primary/30 flex items-center justify-center text-up-primary">
                    <svg class="w-7 h-7 animate-spin" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                        <path d="M21 12a9 9 0 1 1-6.219-8.56"/>
                    </svg>
                </div>
            @elseif($isGagal)
                <div class="w-14 h-14 rounded-2xl bg-up-red/15 border border-up-red/30 flex items-center justify-center text-up-red">
                    <svg class="w-7 h-7" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                        <circle cx="12" cy="12" r="10"/><line x1="12" x2="12" y1="8" y2="12"/><line x1="12" x2="12.01" y1="16" y2="16"/>
                    </svg>
                </div>
            @else
                <div class="w-14 h-14 rounded-2xl bg-up-mint/15 border border-up-mint/30 flex items-center justify-center text-emerald-700 dark:text-up-mint">
                    <svg class="w-7 h-7" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                        <polyline points="20 6 9 17 4 12"/>
                    </svg>
                </div>
            @endif
        </div>

        <div class="space-y-1">
            <h2 class="text-xl sm:text-2xl font-bold text-up-text">
                @if($isProses)
                    Import &amp; Kompresi Foto Sedang Berjalan...
                @elseif($isGagal)
                    Import Foto Mengalami Kendala
                @else
                    Import Foto Produk Selesai
                @endif
            </h2>
            <p class="text-xs text-up-text-secondary max-w-xl mx-auto">
                @if($isProses)
                    Sistem mengompresi gambar ke WebP (1200px &amp; thumbnail 250px) dan menyinkronkan ke katalog WMS, POS, serta Marketplace.
                @elseif($isGagal)
                    Proses import foto terhenti karena kendala teknis. Periksa detail log di bawah atau unduh laporan CSV.
                @else
                    Seluruh foto selesai diproses, dikompresi ke WebP, dan disinkronkan ke katalog produk.
                @endif
            </p>
        </div>

        <div class="max-w-xl mx-auto p-4 sm:p-5 rounded-xl bg-up-bg-muted border border-up-border text-left text-xs space-y-4">
            <div class="flex items-center justify-between gap-2 pb-2.5 border-b border-up-border font-mono">
                <div class="flex items-center gap-2 flex-wrap">
                    <span class="font-bold text-up-text">Log Import Foto #{{ $log['id'] ?? ($fotoImportLogId ?? '-') }}</span>
                    @if(! empty($log['created_at']))
                        <span class="text-[11px] text-up-text-muted">({{ $log['created_at'] }})</span>
                    @endif
                </div>
                @if($isProses)
                    <span class="px-2.5 py-0.5 rounded-full text-[11px] font-bold uppercase tracking-wider bg-up-primary/15 text-up-primary border border-up-primary/30">
                        Sedang Berjalan
                    </span>
                @elseif($isGagal)
                    <span class="px-2.5 py-0.5 rounded-full text-[11px] font-bold uppercase tracking-wider bg-up-red/15 text-up-red border border-up-red/30">
                        Gagal
                    </span>
                @else
                    <span class="px-2.5 py-0.5 rounded-full text-[11px] font-bold uppercase tracking-wider bg-up-mint/15 text-emerald-700 dark:text-up-mint border border-up-mint/30">
                        Selesai
                    </span>
                @endif
            </div>

            <div class="space-y-1.5">
                <div class="flex items-center justify-between text-xs font-mono tabular-nums">
                    <span class="text-up-text-secondary font-sans font-semibold">Kemajuan Proses:</span>
                    <span class="font-bold {{ $isProses ? 'text-up-primary' : 'text-emerald-700 dark:text-up-mint' }}">
                        {{ $persen }}% ({{ $selesaiCount }} dari {{ $totalItems }} foto)
                    </span>
                </div>
                <div class="w-full h-3 rounded-full bg-up-bg-surface overflow-hidden p-0.5 border border-up-border">
                    <div class="h-full rounded-full bg-up-primary transition-colors duration-300" style="width: {{ $persen }}%"></div>
                </div>
            </div>

            @if($allowStop && $isProses)
                <div class="flex justify-end">
                    <button type="button"
                            wire:click="stopFotoProcessing"
                            onclick="return confirm('Batalkan import foto yang sedang berjalan?')"
                            class="min-h-[38px] px-4 py-1.5 rounded-lg text-xs font-bold text-white bg-up-red hover:bg-up-red/90 cursor-pointer transition-colors">
                        Stop Import
                    </button>
                </div>
            @endif

            <div class="grid grid-cols-2 sm:grid-cols-4 gap-2 pt-1 font-mono text-center">
                <div class="p-2.5 rounded-lg bg-up-bg-surface border border-up-border">
                    <div class="text-[11px] uppercase font-sans font-semibold text-up-text-muted">Total Berkas</div>
                    <div class="text-base font-bold text-up-text tabular-nums mt-0.5">{{ $totalItems }}</div>
                </div>
                <div class="p-2.5 rounded-lg bg-up-mint/10 border border-up-mint/30">
                    <div class="text-[11px] uppercase font-sans font-semibold text-emerald-700 dark:text-up-mint">Sukses WebP</div>
                    <div class="text-base font-bold text-emerald-700 dark:text-up-mint tabular-nums mt-0.5">{{ $suksesCount }}</div>
                </div>
                <div class="p-2.5 rounded-lg bg-up-amber/10 border border-up-amber/30">
                    <div class="text-[11px] uppercase font-sans font-semibold text-amber-700 dark:text-up-amber">Dilewati</div>
                    <div class="text-base font-bold text-amber-700 dark:text-up-amber tabular-nums mt-0.5">{{ $skipCount }}</div>
                </div>
                <div class="p-2.5 rounded-lg bg-up-red/10 border border-up-red/30">
                    <div class="text-[11px] uppercase font-sans font-semibold text-up-red">Gagal</div>
                    <div class="text-base font-bold text-up-red tabular-nums mt-0.5">{{ $gagalCount }}</div>
                </div>
            </div>

            @if($isProses && (! empty($log['current_sku']) || ! empty($log['current_nama'])))
                <div class="p-3 rounded-lg bg-up-primary/10 border border-up-primary/25 space-y-1">
                    <div class="flex items-center justify-between text-[11px] text-up-text-secondary gap-2">
                        <span class="font-bold text-up-primary">Sedang Memproses Foto #{{ $log['current_baris'] ?? '-' }}</span>
                        <span class="font-mono font-semibold text-up-primary">SKU: {{ $log['current_sku'] ?? '-' }}</span>
                    </div>
                    <div class="text-xs font-semibold text-up-text truncate" title="{{ $log['current_nama'] ?? '' }}">
                        {{ $log['current_nama'] ?? '-' }}
                    </div>
                </div>
            @endif

            @if(! empty($recentFeed))
                <div class="space-y-1.5 pt-1">
                    <div class="text-[11px] font-bold text-up-text-muted uppercase tracking-wider font-mono flex items-center justify-between">
                        <span>Aktivitas Terakhir</span>
                        <span>Live Stream</span>
                    </div>
                    <div class="space-y-1 max-h-36 overflow-y-auto font-mono text-[11px] divide-y divide-up-border bg-up-bg-surface rounded-lg p-2 border border-up-border">
                        @foreach($recentFeed as $feed)
                            <div class="py-1 flex items-center justify-between gap-2">
                                <div class="flex items-center gap-1.5 min-w-0 truncate">
                                    @if(($feed['status'] ?? '') === 'ok')
                                        <span class="text-emerald-700 dark:text-up-mint font-bold shrink-0">OK</span>
                                    @elseif(($feed['status'] ?? '') === 'skip')
                                        <span class="text-amber-700 dark:text-up-amber font-bold shrink-0">SKIP</span>
                                    @else
                                        <span class="text-up-red font-bold shrink-0">ERR</span>
                                    @endif
                                    <span class="font-bold text-up-primary shrink-0">{{ $feed['sku'] ?? '-' }}</span>
                                    <span class="text-up-text-secondary truncate">{{ $feed['file'] ?? ($feed['nama'] ?? '') }}</span>
                                </div>
                                <span class="text-[11px] text-up-text-muted whitespace-nowrap tabular-nums">{{ $feed['time'] ?? '' }}</span>
                            </div>
                        @endforeach
                    </div>
                </div>
            @endif
        </div>

        {{-- Action Toolbar --}}
        <div class="flex flex-wrap items-center justify-center gap-2.5 pt-1">
            <button type="button"
                    wire:click="exportFotoLengkap"
                    class="w-full sm:w-auto min-h-[44px] px-4 py-2.5 rounded-xl bg-up-primary hover:bg-up-primary/90 text-white font-bold text-xs transition-colors inline-flex items-center justify-center gap-1.5 cursor-pointer">
                <svg class="w-4 h-4 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                    <path d="M21 15v4a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-4"/><polyline points="7 10 12 15 17 10"/><line x1="12" x2="12" y1="15" y2="3"/>
                </svg>
                <span>Unduh Laporan Lengkap (.CSV)</span>
            </button>

            @if($gagalCount > 0 || $skipCount > 0 || ! empty($fotoScanResult['skipped']))
                <button type="button"
                        wire:click="exportFotoErrorRows"
                        class="w-full sm:w-auto min-h-[44px] px-4 py-2.5 rounded-xl bg-up-red/10 hover:bg-up-red/20 border border-up-red/30 text-up-red font-bold text-xs transition-colors inline-flex items-center justify-center gap-1.5 cursor-pointer">
                    <span>Unduh Masalah (.CSV)</span>
                </button>
            @endif

            @if(! empty($fotoScanResult['skipped']))
                <button type="button"
                        wire:click="downloadFotoSkippedExcel"
                        class="w-full sm:w-auto min-h-[44px] px-4 py-2.5 rounded-xl bg-up-bg-muted hover:bg-up-bg-hover text-up-text border border-up-border font-bold text-xs transition-colors inline-flex items-center justify-center gap-1.5 cursor-pointer">
                    <span>Unduh Excel Dilewati (.xlsx)</span>
                </button>
            @endif

            <button type="button"
                    wire:click="resetFotoUpload"
                    class="w-full sm:w-auto min-h-[44px] px-4 py-2.5 rounded-xl bg-up-bg-muted hover:bg-up-bg-hover border border-up-border text-up-text font-bold text-xs cursor-pointer transition-colors inline-flex items-center justify-center gap-1.5">
                <span>Import Foto Lainnya</span>
            </button>

            <a href="/app/wms" wire:navigate
               class="w-full sm:w-auto min-h-[44px] px-5 py-2.5 rounded-xl bg-up-bg-muted hover:bg-up-bg-hover border border-up-border text-up-text font-bold text-xs transition-colors inline-flex items-center justify-center gap-1.5">
                <span>Buka Daftar Produk WMS</span>
                <svg class="w-4 h-4 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                    <path d="M5 12h14"/><path d="m12 5 7 7-7 7"/>
                </svg>
            </a>
        </div>
    </div>

    {{-- Detailed Result Explorer --}}
    <div class="p-4 sm:p-6 rounded-2xl bg-up-bg-surface border border-up-border space-y-4">
        <div class="flex flex-col md:flex-row md:items-center justify-between gap-3 border-b border-up-border pb-4">
            <div>
                <h3 class="text-sm font-bold text-up-text">
                    Rincian Hasil Pengerjaan Berkas ({{ $totalFilteredCount }} Data)
                </h3>
                <p class="text-xs text-up-text-secondary mt-0.5">Filter, cari SKU, dan periksa status pemetaan masing-masing berkas foto.</p>
            </div>

            <div class="w-full md:w-72 relative">
                <svg class="w-4 h-4 text-up-text-muted absolute left-3 top-1/2 -translate-y-1/2 pointer-events-none" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                    <circle cx="11" cy="11" r="8"/><path d="m21 21-4.3-4.3"/>
                </svg>
                <input type="text"
                       wire:model.live.debounce.300ms="fotoResultSearch"
                       placeholder="Cari SKU, berkas, produk..."
                       class="w-full pl-9 pr-8 py-2 rounded-xl bg-up-bg-muted border border-up-border text-base sm:text-xs text-up-text placeholder:text-up-text-muted focus:outline-none focus:ring-2 focus:ring-up-primary/40">
                @if($fotoResultSearch !== '')
                    <button type="button" wire:click="$set('fotoResultSearch', '')" aria-label="Hapus pencarian" class="absolute right-2.5 top-1/2 -translate-y-1/2 p-1 text-up-text-muted hover:text-up-text cursor-pointer">
                        <svg class="w-3.5 h-3.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M18 6 6 18"/><path d="m6 6 12 12"/></svg>
                    </button>
                @endif
            </div>
        </div>

        <div class="flex items-center gap-2 overflow-x-auto pb-1 no-scrollbar">
            <button type="button"
                    wire:click="setFotoErrorFilterTab('semua')"
                    class="min-h-[38px] px-3 py-1.5 rounded-lg text-xs font-semibold transition-colors cursor-pointer whitespace-nowrap {{ $fotoErrorFilterTab === 'semua' ? 'bg-up-primary text-white' : 'bg-up-bg-muted text-up-text-secondary hover:bg-up-bg-hover border border-up-border' }}">
                Semua Hasil
            </button>
            <button type="button"
                    wire:click="setFotoErrorFilterTab('sukses')"
                    class="min-h-[38px] px-3 py-1.5 rounded-lg text-xs font-semibold transition-colors cursor-pointer whitespace-nowrap {{ $fotoErrorFilterTab === 'sukses' ? 'bg-up-mint text-slate-950 font-bold' : 'bg-up-bg-muted text-emerald-700 dark:text-up-mint hover:bg-up-mint/15 border border-up-border' }}">
                Sukses ({{ $suksesCount }})
            </button>
            <button type="button"
                    wire:click="setFotoErrorFilterTab('skip')"
                    class="min-h-[38px] px-3 py-1.5 rounded-lg text-xs font-semibold transition-colors cursor-pointer whitespace-nowrap {{ $fotoErrorFilterTab === 'skip' ? 'bg-up-amber text-slate-950 font-bold' : 'bg-up-bg-muted text-amber-700 dark:text-up-amber hover:bg-up-amber/15 border border-up-border' }}">
                Dilewati ({{ $skipCount }})
            </button>
            <button type="button"
                    wire:click="setFotoErrorFilterTab('gagal')"
                    class="min-h-[38px] px-3 py-1.5 rounded-lg text-xs font-semibold transition-colors cursor-pointer whitespace-nowrap {{ $fotoErrorFilterTab === 'gagal' ? 'bg-up-red text-white' : 'bg-up-bg-muted text-up-red hover:bg-up-red/15 border border-up-border' }}">
                Gagal ({{ $gagalCount }})
            </button>
        </div>

        {{-- Mobile Cards (< md) --}}
        <div class="md:hidden space-y-2.5">
            @forelse(array_slice($filteredItems, 0, $fotoErrorDisplayLimit) as $idx => $row)
                @php
                    $st = $row['status'] ?? '';
                    $isOk = in_array($st, ['ok', 'success'], true);
                    $isSkip = $st === 'skip' || (! $isOk && ! empty($row['reason']));
                    $fileName = $row['file'] ?? ($row['filename'] ?? ($row['name'] ?? '-'));
                    $sku = $row['sku'] ?? '-';
                    $prodName = $row['nama'] ?? ($row['produk_nama'] ?? '-');
                    $keterangan = $row['catatan'] ?? ($row['error'] ?? ($row['reason'] ?? '-'));
                @endphp
                <div class="p-3 rounded-lg bg-up-bg-muted border border-up-border space-y-1.5">
                    <div class="flex items-start justify-between gap-2">
                        <div class="min-w-0">
                            <div class="font-mono text-xs font-semibold text-up-text truncate" title="{{ $fileName }}">
                                #{{ $row['baris'] ?? ($idx + 1) }} &middot; {{ $fileName }}
                            </div>
                            <div class="text-xs font-mono font-bold text-up-primary mt-0.5">{{ $sku }}</div>
                        </div>
                        @if($isOk)
                            <span class="shrink-0 px-2 py-0.5 rounded-full text-[11px] font-semibold bg-up-mint/15 text-emerald-700 dark:text-up-mint">WebP Sukses</span>
                        @elseif($isSkip)
                            <span class="shrink-0 px-2 py-0.5 rounded-full text-[11px] font-semibold bg-up-amber/15 text-amber-700 dark:text-up-amber">Dilewati</span>
                        @else
                            <span class="shrink-0 px-2 py-0.5 rounded-full text-[11px] font-semibold bg-up-red/15 text-up-red">Gagal</span>
                        @endif
                    </div>
                    <div class="text-xs text-up-text truncate">{{ $prodName }}</div>
                    <div class="text-xs {{ ! $isOk && ! $isSkip ? 'text-up-red' : 'text-up-text-secondary' }}">{{ $keterangan }}</div>
                </div>
            @empty
                <div class="py-8 text-center text-xs text-up-text-muted italic">Tidak ada berkas yang cocok dengan filter saat ini.</div>
            @endforelse
        </div>

        {{-- Desktop Table (>= md) --}}
        <div class="hidden md:block overflow-x-auto rounded-xl border border-up-border">
            <table class="w-full text-left text-xs">
                <thead>
                    <tr class="border-b border-up-border text-up-text-secondary text-[11px] uppercase font-semibold bg-up-bg-muted font-mono">
                        <th class="py-2.5 px-3">No</th>
                        <th class="py-2.5 px-3">Nama Berkas</th>
                        <th class="py-2.5 px-3">SKU Terdeteksi</th>
                        <th class="py-2.5 px-3">Produk Sistem</th>
                        <th class="py-2.5 px-3">Status</th>
                        <th class="py-2.5 px-3">Keterangan / Alasan</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-up-border font-mono text-xs">
                    @forelse(array_slice($filteredItems, 0, $fotoErrorDisplayLimit) as $idx => $row)
                        @php
                            $st = $row['status'] ?? '';
                            $isOk = in_array($st, ['ok', 'success'], true);
                            $isSkip = $st === 'skip' || (! $isOk && ! empty($row['reason']));
                            $fileName = $row['file'] ?? ($row['filename'] ?? ($row['name'] ?? '-'));
                            $sku = $row['sku'] ?? '-';
                            $prodName = $row['nama'] ?? ($row['produk_nama'] ?? '-');
                            $keterangan = $row['catatan'] ?? ($row['error'] ?? ($row['reason'] ?? '-'));
                        @endphp
                        <tr class="hover:bg-up-bg-hover transition-colors">
                            <td class="py-2.5 px-3 text-up-text-muted tabular-nums">#{{ $row['baris'] ?? ($idx + 1) }}</td>
                            <td class="py-2.5 px-3 font-semibold text-up-text truncate max-w-xs" title="{{ $fileName }}">
                                {{ $fileName }}
                            </td>
                            <td class="py-2.5 px-3">
                                @if(! empty($sku) && $sku !== '-')
                                    <span class="px-1.5 py-0.5 rounded bg-up-primary/15 font-bold text-up-primary">{{ $sku }}</span>
                                @else
                                    <span class="text-up-text-muted italic">(tidak cocok)</span>
                                @endif
                            </td>
                            <td class="py-2.5 px-3 font-sans text-up-text truncate max-w-xs" title="{{ $prodName }}">
                                {{ $prodName }}
                            </td>
                            <td class="py-2.5 px-3 font-sans">
                                @if($isOk)
                                    <span class="inline-flex items-center px-2 py-0.5 rounded-full text-[11px] font-semibold bg-up-mint/15 text-emerald-700 dark:text-up-mint border border-up-mint/30">
                                        WebP Sukses
                                    </span>
                                @elseif($isSkip)
                                    <span class="inline-flex items-center px-2 py-0.5 rounded-full text-[11px] font-semibold bg-up-amber/15 text-amber-700 dark:text-up-amber border border-up-amber/30">
                                        Dilewati
                                    </span>
                                @else
                                    <span class="inline-flex items-center px-2 py-0.5 rounded-full text-[11px] font-semibold bg-up-red/15 text-up-red border border-up-red/30">
                                        Gagal
                                    </span>
                                @endif
                            </td>
                            <td class="py-2.5 px-3 font-sans text-xs {{ ! $isOk && ! $isSkip ? 'text-up-red' : 'text-up-text-secondary' }}">
                                {{ $keterangan }}
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="6" class="py-8 text-center font-sans text-up-text-muted italic">
                                Tidak ada berkas yang cocok dengan filter atau pencarian saat ini.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        @if($totalFilteredCount > $fotoErrorDisplayLimit)
            <div class="text-center pt-2">
                <button type="button"
                        wire:click="loadMoreFotoErrors"
                        class="min-h-[40px] px-4 py-2 rounded-xl text-xs font-semibold bg-up-bg-muted hover:bg-up-bg-hover text-up-text border border-up-border cursor-pointer transition-colors">
                    Muat 50 Berkas Lainnya (Menampilkan {{ $fotoErrorDisplayLimit }} dari {{ $totalFilteredCount }})
                </button>
            </div>
        @endif
    </div>
</div>
