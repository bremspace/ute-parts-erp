<div class="ui-v2 flex flex-col min-h-[calc(100dvh-9.5rem)] md:h-[calc(100dvh-7.5rem)] md:max-h-[calc(100dvh-7.5rem)] md:overflow-hidden text-up-text"
     x-data="{ dragId: null, overCol: null, photoIndex: 0, bookingOpen: false }">

    {{-- Toolbar --}}
    <div class="flex flex-col lg:flex-row gap-2.5 lg:gap-3 items-stretch lg:items-center justify-between mb-3 flex-shrink-0">
        <div class="flex-1 min-w-0">
            <x-ui.barcode-scan-input placeholder="Scan barcode tiket / cari no. tiket, HP, nama..." model="search" title="Scan Barcode / QR Tiket Servis" />
        </div>

        <div class="flex items-center gap-2 overflow-x-auto no-scrollbar py-1 -my-1 flex-wrap">
            <select wire:model.live="filterStatus" class="ui-input-native flex-1 sm:flex-initial px-3 py-2 rounded-xl bg-up-bg-surface border border-up-border text-base sm:text-xs font-medium text-up-text min-h-[44px]">
                <option value="">Semua Status</option>
                @foreach($stateMachineColumns as $kode => $col)
                    <option value="{{ $kode }}">{{ $col['label'] }}</option>
                @endforeach
            </select>

            <select wire:model.live="periodeHistori" class="ui-input-native flex-1 sm:flex-initial px-3 py-2 rounded-xl bg-up-bg-surface border border-up-border text-base sm:text-xs font-medium text-up-text min-h-[44px]" title="Filter Periode Histori Transaksi Diambil">
                <option value="7_hari">Histori: 7 Hari Terakhir</option>
                <option value="hari_ini">Histori: Hari Ini</option>
                <option value="30_hari">Histori: 30 Hari Terakhir</option>
                <option value="semua">Histori: Semua Transaksi</option>
            </select>

            @if(count($tiketPerluPersetujuan) > 0)
                <button type="button" wire:click="kirimUlangPersetujuan"
                    title="Kirim ulang link persetujuan perubahan lingkup ke pelanggan"
                    class="px-3 py-2 rounded-xl bg-amber-500/12 hover:bg-amber-500/20 border border-amber-500/30 text-amber-700 dark:text-amber-300 font-bold text-xs whitespace-nowrap cursor-pointer transition-colors active:scale-[0.98] min-h-[44px]">
                    Kirim Ulang Persetujuan ({{ count($tiketPerluPersetujuan) }})
                </button>
            @endif

            @can('laporan.cabang')
                <a href="{{ route('servis.komplain') }}"
                    class="px-3 py-2 rounded-xl bg-up-bg-surface hover:bg-up-bg-hover border border-up-border text-up-text font-bold text-xs whitespace-nowrap cursor-pointer transition-colors active:scale-[0.98] min-h-[44px] inline-flex items-center">
                    Dashboard Komplain
                </a>
                <div class="flex items-center gap-1.5">
                    <button type="button" wire:click="exportLaporan('xlsx')" title="Export Excel" class="px-3 py-2 rounded-xl bg-up-bg-surface hover:bg-up-bg-hover border border-up-border text-up-text font-bold text-xs whitespace-nowrap cursor-pointer transition-colors active:scale-[0.98] min-h-[44px]">
                        <span class="hidden sm:inline">Export Excel</span>
                        <span class="sm:hidden">XLS</span>
                    </button>
                    <button type="button" wire:click="exportLaporan('csv')" title="Export CSV" class="px-3 py-2 rounded-xl bg-up-bg-surface hover:bg-up-bg-hover border border-up-border text-up-text font-bold text-xs whitespace-nowrap cursor-pointer transition-colors active:scale-[0.98] min-h-[44px]">
                        <span class="hidden sm:inline">Export CSV</span>
                        <span class="sm:hidden">CSV</span>
                    </button>
                </div>
            @endcan

            {{-- Toggle Mode Tampilan: Kanban / List --}}
            <div
                class="flex items-center gap-0.5 rounded-xl bg-up-bg-surface border border-up-border p-0.5 flex-shrink-0"
                role="tablist"
                aria-label="Mode tampilan papan servis"
                x-init="(() => { const saved = localStorage.getItem('servis-board-view-mode'); if (saved === 'list' || saved === 'kanban') { if ($wire.viewMode !== saved) { $wire.setViewMode(saved); } } else if (window.innerWidth < 768) { $wire.setViewMode('list'); } })()"
            >
                <button
                    type="button"
                    wire:key="view-kanban"
                    @click="localStorage.setItem('servis-board-view-mode', 'kanban'); $wire.setViewMode('kanban')"
                    role="tab"
                    aria-selected="{{ $viewMode === 'kanban' ? 'true' : 'false' }}"
                    title="Tampilan Papan Kanban"
                    class="min-h-[40px] px-2.5 sm:px-3 rounded-lg text-xs font-semibold inline-flex items-center gap-1.5 cursor-pointer transition-colors {{ $viewMode === 'kanban' ? 'bg-up-primary text-up-primary-fg shadow-sm' : 'text-up-text-secondary hover:text-up-text hover:bg-up-bg-hover' }}"
                >
                    <svg class="w-4 h-4 flex-shrink-0" fill="none" stroke="currentColor" stroke-width="1.75" viewBox="0 0 24 24" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M5 4h4v16H5zM10 4h4v16h-4zM15 4h4v16h-4z" />
                    </svg>
                    <span class="hidden sm:inline">Kanban</span>
                </button>
                <button
                    type="button"
                    wire:key="view-list"
                    @click="localStorage.setItem('servis-board-view-mode', 'list'); $wire.setViewMode('list')"
                    role="tab"
                    aria-selected="{{ $viewMode === 'list' ? 'true' : 'false' }}"
                    title="Tampilan Daftar Tiket"
                    class="min-h-[40px] px-2.5 sm:px-3 rounded-lg text-xs font-semibold inline-flex items-center gap-1.5 cursor-pointer transition-colors {{ $viewMode === 'list' ? 'bg-up-primary text-up-primary-fg shadow-sm' : 'text-up-text-secondary hover:text-up-text hover:bg-up-bg-hover' }}"
                >
                    <svg class="w-4 h-4 flex-shrink-0" fill="none" stroke="currentColor" stroke-width="1.75" viewBox="0 0 24 24" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M4 6h16M4 12h16M4 18h10" />
                    </svg>
                    <span class="hidden sm:inline">List</span>
                </button>
            </div>

            <x-ui.sync-badge class="flex-shrink-0" />

            @can('servis.create')
                <button
                    type="button"
                    wire:click="openTerimaModal"
                    class="flex-1 sm:flex-initial px-4 py-2 rounded-xl bg-up-primary hover:bg-up-primary-dark text-up-primary-fg font-bold text-xs shadow-sm flex items-center justify-center gap-2 cursor-pointer active:scale-[0.98] transition-colors min-h-[44px] whitespace-nowrap"
                >
                    <svg class="w-4 h-4 shrink-0" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M12 4v16m8-8H4"/></svg>
                    <span>Terima Unit</span>
                </button>
            @endcan
        </div>
    </div>

    {{-- Mobile Status Quick-Filter Chips --}}
    <div class="lg:hidden flex items-center gap-1.5 overflow-x-auto no-scrollbar pb-2 mb-1 flex-shrink-0">
        <button
            type="button"
            wire:click="$set('filterStatus', '')"
            class="shrink-0 whitespace-nowrap min-h-[36px] px-3 py-1 rounded-full text-xs font-semibold border transition-colors cursor-pointer {{ $filterStatus === '' ? 'bg-up-primary text-up-primary-fg border-up-primary' : 'bg-up-bg-surface text-up-text-secondary border-up-border' }}"
        >
            Semua
        </button>
        @foreach($stateMachineColumns as $kode => $col)
            @php $colCount = ($groupedTikets[$kode] ?? collect())->count(); @endphp
            <button
                type="button"
                wire:click="$set('filterStatus', '{{ $kode }}')"
                class="shrink-0 whitespace-nowrap min-h-[36px] px-3 py-1 rounded-full text-xs font-semibold border transition-colors cursor-pointer inline-flex items-center gap-1.5 {{ $filterStatus === $kode ? 'bg-up-primary text-up-primary-fg border-up-primary' : 'bg-up-bg-surface text-up-text-secondary border-up-border' }}"
            >
                <span>{{ $col['label'] }}</span>
                <span class="font-mono tabular-nums text-xs opacity-80">({{ $colCount }})</span>
            </button>
        @endforeach
    </div>

    {{-- Antrean Booking Online --}}
    @if(count($bookingOnline ?? []) > 0)
        <div class="mb-3 flex-shrink-0 p-3.5 rounded-2xl bg-amber-500/10 border border-amber-500/30">
            <div class="flex items-center justify-between gap-2 cursor-pointer select-none" @click="bookingOpen = !bookingOpen">
                <div class="flex items-center gap-2 min-w-0">
                    <span class="w-2.5 h-2.5 rounded-full bg-amber-500 shrink-0" aria-hidden="true"></span>
                    <h3 class="text-xs sm:text-sm font-bold text-amber-700 dark:text-amber-300 truncate">
                        Ada {{ count($bookingOnline) }} Pengajuan Servis Online Menunggu Konfirmasi
                    </h3>
                </div>
                <button type="button" class="text-xs font-semibold text-amber-700 dark:text-amber-300 hover:underline flex items-center gap-1 cursor-pointer shrink-0">
                    <span x-text="bookingOpen ? 'Ciutkan Antrean' : 'Buka Antrean ({{ count($bookingOnline) }})'"></span>
                    <svg class="w-3.5 h-3.5 transition-transform" :class="bookingOpen ? 'rotate-180' : ''" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M19 9l-7 7-7-7"/></svg>
                </button>
            </div>
            <div x-show="bookingOpen" x-cloak class="mt-3 pt-3 border-t border-amber-500/20 max-h-56 overflow-y-auto overscroll-contain pr-1">
                <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-2.5">
                    @foreach($bookingOnline as $b)
                        <div class="p-3 rounded-xl bg-up-bg-surface border border-up-border flex flex-col justify-between gap-2">
                            <div>
                                <div class="flex items-center justify-between text-xs mb-1">
                                    <span class="font-mono font-bold text-up-primary">{{ $b->no_tiket }}</span>
                                    <span class="text-up-text-muted">{{ $b->created_at?->diffForHumans() }}</span>
                                </div>
                                <div class="text-xs font-semibold text-up-text">
                                    {{ $b->nama_pelanggan ?? $b->pelanggan?->nama ?? 'Anonim' }}
                                    @if($b->telepon_pelanggan)
                                        <span class="text-up-text-muted font-mono font-normal">({{ $b->telepon_pelanggan }})</span>
                                    @endif
                                </div>
                                <div class="text-xs font-medium text-amber-700 dark:text-amber-300 mt-0.5">{{ $b->jenis_hp }}</div>
                                <p class="text-xs text-up-text-secondary mt-1 line-clamp-2">{{ $b->keluhan }}</p>
                            </div>
                            <div class="pt-2 border-t border-up-border-subtle flex items-center justify-end gap-1.5 flex-wrap">
                                <button
                                    type="button"
                                    wire:click="openIntakeBookingModal({{ $b->id }})"
                                    class="min-h-[36px] px-3 py-1.5 rounded-lg bg-up-primary hover:bg-up-primary-dark text-up-primary-fg text-xs font-semibold flex items-center gap-1.5 cursor-pointer active:scale-95 transition-colors shadow-sm"
                                    title="Lakukan pemeriksaan fisik unit, cek kondisi, dan serah terima resmi"
                                >
                                    <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z" />
                                    </svg>
                                    <span>Periksa &amp; Terima Fisik</span>
                                </button>
                                <button
                                    type="button"
                                    wire:click="konfirmasiBookingOnline({{ $b->id }})"
                                    class="min-h-[36px] px-2.5 py-1.5 rounded-lg bg-up-bg-muted hover:bg-up-bg-hover text-up-text-secondary hover:text-up-text text-xs font-medium border border-up-border cursor-pointer active:scale-95 transition-colors"
                                    title="Terima langsung tanpa form inspeksi"
                                >
                                    Terima Cepat
                                </button>
                            </div>
                        </div>
                    @endforeach
                </div>
            </div>
        </div>
    @endif

    @if($viewMode === 'list')
        {{-- List View Board --}}
        <div wire:key="board-list" class="flex-1 min-h-0 flex flex-col min-w-0 rounded-2xl bg-up-bg-surface border border-up-border overflow-hidden">
            <div class="px-4 py-3 flex items-center justify-between border-b border-up-border bg-up-bg-muted flex-shrink-0">
                <div class="flex items-center gap-2">
                    <span class="w-2 h-2 rounded-full bg-up-primary" aria-hidden="true"></span>
                    <h3 class="text-xs font-bold text-up-text uppercase tracking-wider">Daftar Tiket</h3>
                </div>
                <div class="flex items-center gap-1.5">
                    @if($filterStatus)
                        <span class="text-xs font-semibold text-up-text-secondary bg-up-bg-surface px-2 py-0.5 rounded border border-up-border">
                            {{ $stateMachineColumns[$filterStatus]['label'] ?? ucfirst($filterStatus) }}
                        </span>
                    @endif
                    <span class="text-xs font-mono text-up-text-muted tabular-nums bg-up-bg-surface border border-up-border px-2 py-0.5 rounded">{{ $listTikets->count() }} Tiket</span>
                </div>
            </div>

            <div class="flex-1 min-h-0 overflow-y-auto overscroll-contain">
                @if($listTikets->isEmpty())
                    <div class="py-12 px-4">
                        <x-ui.empty-state
                            size="sm"
                            icon="inbox"
                            title="Belum Ada Tiket"
                            description="Belum ada tiket servis pada filter ini. Terima unit baru atau sesuaikan filter status."
                        />
                    </div>
                @else
                    {{-- Desktop Table --}}
                    <div class="hidden md:block overflow-x-auto">
                        <table class="w-full min-w-[62rem] text-left">
                            <thead>
                                <tr class="text-xs uppercase tracking-wider font-semibold text-up-text-muted bg-up-bg-muted border-b border-up-border">
                                    <th class="px-3 py-2.5 sticky top-0 z-10 bg-up-bg-muted whitespace-nowrap">No Tiket</th>
                                    <th class="px-3 py-2.5 sticky top-0 z-10 bg-up-bg-muted whitespace-nowrap">Pelanggan</th>
                                    <th class="px-3 py-2.5 sticky top-0 z-10 bg-up-bg-muted whitespace-nowrap">Unit</th>
                                    <th class="px-3 py-2.5 sticky top-0 z-10 bg-up-bg-muted whitespace-nowrap text-center">Status</th>
                                    <th class="px-3 py-2.5 sticky top-0 z-10 bg-up-bg-muted whitespace-nowrap text-center">Pembayaran</th>
                                    <th class="px-3 py-2.5 sticky top-0 z-10 bg-up-bg-muted whitespace-nowrap text-right">Estimasi / Total</th>
                                    <th class="px-3 py-2.5 sticky top-0 z-10 bg-up-bg-muted whitespace-nowrap">Deadline / SLA</th>
                                    <th class="px-3 py-2.5 sticky top-0 z-10 bg-up-bg-muted whitespace-nowrap">Teknisi</th>
                                    <th class="px-3 py-2.5 sticky top-0 z-10 bg-up-bg-muted whitespace-nowrap text-right">Tindakan</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-up-border-subtle">
                                @foreach($listTikets as $tiket)
                                    @php
                                        $stConf = $stateMachineColumns[$tiket->status] ?? ['label' => ucfirst($tiket->status), 'color' => 'ink-400'];
                                        $pillCls = match($stConf['color']) {
                                            'up-primary' => 'bg-up-primary/12 text-up-primary border-up-primary/30',
                                            'up-amber' => 'bg-amber-500/12 text-amber-700 dark:text-amber-300 border-amber-500/30',
                                            'up-red' => 'bg-rose-500/12 text-rose-700 dark:text-rose-300 border-rose-500/30',
                                            'up-mint' => 'bg-emerald-500/12 text-emerald-700 dark:text-emerald-300 border-emerald-500/30',
                                            'up-accent' => 'bg-amber-500/12 text-amber-700 dark:text-amber-300 border-amber-500/30',
                                            default => 'bg-up-bg-muted text-up-text-secondary border-up-border',
                                        };
                                        $stDot = match($stConf['color']) {
                                            'up-primary' => 'bg-up-primary',
                                            'up-amber' => 'bg-amber-500',
                                            'up-red' => 'bg-rose-500',
                                            'up-mint' => 'bg-emerald-500',
                                            'up-accent' => 'bg-amber-500',
                                            default => 'bg-up-text-muted',
                                        };
                                        $stLabel = $stConf['label'];
                                        $namaPelanggan = $tiket->nama_pelanggan ?? $tiket->pelanggan?->nama ?? 'Anonim';
                                        $teleponPelanggan = $tiket->telepon_pelanggan ?? $tiket->pelanggan?->telepon ?? '';
                                        $nextStatuses = \App\Modules\Servis\Services\ServisStateMachine::nextValidStatuses($tiket->status);
                                        $isOverdue = false; $diffMnt = 0; $slaTeks = ''; $adaDeadline = false;
                                        if (in_array($tiket->status, ['dikerjakan', 'qc']) && $tiket->pengerjaan_deadline_at) {
                                            $adaDeadline = true;
                                            $isOverdue = now()->greaterThan($tiket->pengerjaan_deadline_at);
                                            $diffMnt = abs((int) now()->diffInMinutes($tiket->pengerjaan_deadline_at, false));
                                            if ($diffMnt >= 1440) {
                                                $hari = floor($diffMnt / 1440);
                                                $sisaJam = floor(($diffMnt % 1440) / 60);
                                                $slaTeks = "{$hari} hari" . ($sisaJam > 0 ? " {$sisaJam} jam" : "");
                                            } elseif ($diffMnt >= 60) {
                                                $jam = floor($diffMnt / 60);
                                                $sisaMnt = $diffMnt % 60;
                                                $slaTeks = "{$jam} jam" . ($sisaMnt > 0 ? " {$sisaMnt} mnt" : "");
                                            } else {
                                                $slaTeks = "{$diffMnt} mnt";
                                            }
                                        }
                                    @endphp
                                    <tr
                                        wire:key="list-row-{{ $tiket->id }}"
                                        @click="$wire.openDetail({{ $tiket->id }})"
                                        class="cursor-pointer hover:bg-up-bg-hover/60 transition-colors"
                                    >
                                        <td class="px-3 py-2.5 whitespace-nowrap">
                                            <span class="font-mono text-xs text-up-primary font-bold">{{ $tiket->no_tiket }}</span>
                                            <p class="text-xs text-up-text-muted font-mono tabular-nums mt-0.5">
                                                {{ $tiket->status === 'diambil'
                                                    ? 'Diambil: ' . ($tiket->tanggal_diambil ?? $tiket->updated_at)?->format('d/m/Y H:i')
                                                    : 'Masuk: ' . $tiket->created_at?->format('d/m/Y H:i') }}
                                            </p>
                                        </td>
                                        <td class="px-3 py-2.5 whitespace-nowrap max-w-[12rem]">
                                            <p class="text-xs font-semibold text-up-text truncate">{{ $namaPelanggan }}</p>
                                            <p class="text-xs text-up-text-muted font-mono tabular-nums">{{ $teleponPelanggan ?: '-' }}</p>
                                        </td>
                                        <td class="px-3 py-2.5 whitespace-nowrap max-w-[11rem]">
                                            <p class="text-xs font-bold text-up-text truncate">{{ $tiket->jenis_hp }}</p>
                                            <p class="text-xs text-up-text-muted truncate">{{ $tiket->jenisServis?->nama ?? '-' }}</p>
                                        </td>
                                        <td class="px-3 py-2.5 text-center">
                                            <span class="inline-flex items-center gap-1.5 rounded-full font-medium whitespace-nowrap px-2.5 py-0.5 text-xs border {{ $pillCls }}">
                                                <span class="w-1.5 h-1.5 rounded-full {{ $stDot }}"></span>
                                                {{ $stLabel }}
                                            </span>
                                        </td>
                                        <td class="px-3 py-2.5 text-center">
                                            @if($tiket->status_pembayaran === 'lunas')
                                                <span class="inline-flex bg-emerald-500/12 text-emerald-700 dark:text-emerald-300 text-xs font-bold px-2 py-0.5 rounded">LUNAS</span>
                                            @else
                                                <span class="inline-flex bg-up-bg-muted text-up-text-muted text-xs font-semibold px-2 py-0.5 rounded border border-up-border">Belum</span>
                                            @endif
                                        </td>
                                        <td class="px-3 py-2.5 text-right whitespace-nowrap">
                                            @if($tiket->estimasi_biaya)
                                                <span class="font-mono tabular-nums font-semibold text-emerald-600 dark:text-emerald-400 text-xs">Rp {{ number_format($tiket->estimasi_biaya, 0, ',', '.') }}</span>
                                            @else
                                                <span class="text-xs text-up-text-muted">Belum ada</span>
                                            @endif
                                            @if($tiket->spareparts_count > 0)
                                                <p class="text-xs text-amber-600 dark:text-amber-400 font-mono mt-0.5">{{ $tiket->spareparts_count }} part</p>
                                            @endif
                                        </td>
                                        <td class="px-3 py-2.5 whitespace-nowrap">
                                            @if($adaDeadline)
                                                <span class="inline-flex items-center gap-1 px-2 py-0.5 rounded text-xs font-semibold border {{ $isOverdue ? 'bg-rose-500/12 border-rose-500/30 text-rose-600 dark:text-rose-400' : ($diffMnt <= 30 ? 'bg-amber-500/12 border-amber-500/30 text-amber-700 dark:text-amber-300' : 'bg-up-primary/10 border-up-primary/25 text-up-primary') }}">
                                                    <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                                                        <path stroke-linecap="round" stroke-linejoin="round" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z" />
                                                    </svg>
                                                    {{ $isOverdue ? "Terlambat ({$slaTeks})" : ($diffMnt <= 30 ? "Segera (~{$slaTeks})" : "SLA ~{$slaTeks}") }}
                                                </span>
                                            @elseif(in_array($tiket->status, ['dikerjakan', 'qc']))
                                                <span class="text-xs text-up-text-muted">Tanpa deadline</span>
                                            @else
                                                <span class="text-up-text-muted">-</span>
                                            @endif
                                        </td>
                                        <td class="px-3 py-2.5 whitespace-nowrap">
                                            <span class="text-xs text-up-text-secondary">{{ $tiket->teknisi?->name ?? '-' }}</span>
                                        </td>
                                        <td class="px-3 py-2.5">
                                            <div class="flex items-center gap-1.5 flex-wrap justify-end" @click.stop>
                                                <button
                                                    type="button"
                                                    wire:click="openDetail({{ $tiket->id }})"
                                                    title="Lihat Detail Tiket"
                                                    aria-label="Lihat Detail Tiket"
                                                    class="h-8 w-8 inline-flex items-center justify-center rounded-lg bg-up-bg-muted hover:bg-up-primary/15 text-up-text-secondary hover:text-up-primary border border-up-border cursor-pointer transition-colors"
                                                >
                                                    <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M10 6H6a2 2 0 00-2 2v10a2 2 0 002 2h10a2 2 0 002-2v-4M14 4h6m0 0v6m0-6L10 14"/></svg>
                                                </button>
                                                <button
                                                    type="button"
                                                    wire:click="bukaStrukServis({{ $tiket->id }})"
                                                    title="Cetak Struk SPK / Kwitansi"
                                                    class="min-h-[32px] px-2.5 rounded-lg bg-up-bg-muted hover:bg-up-bg-hover text-up-text-secondary hover:text-up-text border border-up-border cursor-pointer transition-colors text-xs font-semibold inline-flex items-center gap-1"
                                                >
                                                    <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" stroke-width="1.75" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M17 17h2a2 2 0 002-2v-4a2 2 0 00-2-2H5a2 2 0 00-2 2v4a2 2 0 002 2h2m2 4h6a2 2 0 002-2v-4a2 2 0 00-2-2H9a2 2 0 00-2 2v4a2 2 0 002 2zm8-12V5a2 2 0 00-2-2H9a2 2 0 00-2 2v4h10z"/></svg>
                                                    <span>Struk</span>
                                                </button>
                                                @if($tiket->status_pembayaran !== 'lunas' && in_array($tiket->status, ['selesai', 'diambil'], true))
                                                    @canany(['pos.view', 'pos.view-own', 'pos.create'])
                                                        <a
                                                            href="/app/pos?bayar_servis_id={{ $tiket->id }}"
                                                            @click.stop
                                                            class="inline-flex items-center min-h-[32px] px-2.5 rounded-lg bg-up-primary text-up-primary-fg text-xs font-bold hover:bg-up-primary-dark cursor-pointer whitespace-nowrap"
                                                            title="Bayar di Kasir POS"
                                                        >Bayar Kasir</a>
                                                    @endcanany
                                                @endif
                                                @if($tiket->status === 'ditolak')
                                                    <button type="button" wire:click="revisiEstimasiDitolak({{ $tiket->id }})" class="min-h-[32px] px-2.5 rounded-lg bg-up-primary hover:bg-up-primary-dark text-up-primary-fg font-bold text-xs cursor-pointer">Revisi Estimasi</button>
                                                    <button type="button" wire:click="openBatalReturModal({{ $tiket->id }})" class="min-h-[32px] px-2.5 rounded-lg bg-rose-500/12 hover:bg-rose-600 text-rose-600 dark:text-rose-400 hover:text-white font-bold text-xs border border-rose-500/30 cursor-pointer">Kembalikan Unit</button>
                                                @elseif(count($nextStatuses) > 0)
                                                    @foreach($nextStatuses as $ns)
                                                        @if($ns === 'menunggu_approval')
                                                            <button type="button" wire:click="openEstimasiModal({{ $tiket->id }})" class="min-h-[32px] px-2.5 rounded-lg bg-up-primary hover:bg-up-primary-dark text-up-primary-fg font-bold text-xs cursor-pointer">+ Estimasi</button>
                                                        @elseif($ns === 'disetujui' || $ns === 'ditolak')
                                                            <button type="button" wire:click="openApproveModal({{ $tiket->id }})" class="min-h-[32px] px-2.5 rounded-lg {{ $ns === 'disetujui' ? 'bg-up-mint text-ink-950' : 'bg-rose-600 text-white' }} font-bold text-xs cursor-pointer">{{ $ns === 'disetujui' ? 'Setujui' : 'Tolak' }}</button>
                                                        @else
                                                            @php
                                                                $label = match ($ns) {
                                                                    'diterima' => 'Terima', 'diagnosa' => 'Diagnosa', 'dikerjakan' => 'Kerjakan',
                                                                    'qc' => 'Ke QC', 'selesai' => 'Selesai', 'diambil' => 'Diambil', default => ucfirst($ns),
                                                                };
                                                            @endphp
                                                            <button type="button" wire:click="updateStatus({{ $tiket->id }}, '{{ $ns }}')" class="min-h-[32px] px-2.5 rounded-lg bg-up-bg-muted hover:bg-up-bg-hover text-up-text font-semibold text-xs border border-up-border cursor-pointer">{{ $label }}</button>
                                                        @endif
                                                    @endforeach
                                                @endif
                                                @if($adaDeadline)
                                                    <button type="button" wire:click="openProgressModal({{ $tiket->id }})" class="min-h-[32px] px-2.5 rounded-lg bg-up-primary/12 hover:bg-up-primary text-up-primary hover:text-up-primary-fg font-bold text-xs border border-up-primary/25 cursor-pointer">+ Update</button>
                                                @endif
                                            </div>
                                        </td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>

                    {{-- Mobile Cards --}}
                    <div class="md:hidden divide-y divide-up-border-subtle">
                        @foreach($listTikets as $tiket)
                            @php
                                $stConf = $stateMachineColumns[$tiket->status] ?? ['label' => ucfirst($tiket->status), 'color' => 'ink-400'];
                                $pillCls = match($stConf['color']) {
                                    'up-primary' => 'bg-up-primary/12 text-up-primary border-up-primary/30',
                                    'up-amber' => 'bg-amber-500/12 text-amber-700 dark:text-amber-300 border-amber-500/30',
                                    'up-red' => 'bg-rose-500/12 text-rose-700 dark:text-rose-300 border-rose-500/30',
                                    'up-mint' => 'bg-emerald-500/12 text-emerald-700 dark:text-emerald-300 border-emerald-500/30',
                                    default => 'bg-up-bg-muted text-up-text-secondary border-up-border',
                                };
                                $stLabel = $stConf['label'];
                                $namaPelanggan = $tiket->nama_pelanggan ?? $tiket->pelanggan?->nama ?? 'Anonim';
                                $teleponPelanggan = $tiket->telepon_pelanggan ?? $tiket->pelanggan?->telepon ?? '';
                                $nextStatuses = \App\Modules\Servis\Services\ServisStateMachine::nextValidStatuses($tiket->status);
                            @endphp
                            <div
                                wire:key="list-card-{{ $tiket->id }}"
                                @click="$wire.openDetail({{ $tiket->id }})"
                                class="p-4 space-y-3 cursor-pointer hover:bg-up-bg-hover/40 transition-colors"
                            >
                                <div class="flex items-start justify-between gap-2">
                                    <div class="min-w-0">
                                        <span class="font-mono text-xs text-up-primary font-bold block">{{ $tiket->no_tiket }}</span>
                                        <p class="text-xs text-up-text-muted font-mono tabular-nums mt-0.5">
                                            {{ $tiket->status === 'diambil'
                                                ? 'Diambil: ' . ($tiket->tanggal_diambil ?? $tiket->updated_at)?->format('d/m/Y H:i')
                                                : 'Masuk: ' . $tiket->created_at?->format('d/m/Y H:i') }}
                                        </p>
                                    </div>
                                    <div class="flex flex-col items-end gap-1 shrink-0">
                                        <span class="inline-flex items-center rounded-full font-semibold whitespace-nowrap px-2.5 py-0.5 text-xs border {{ $pillCls }}">
                                            {{ $stLabel }}
                                        </span>
                                        @if($tiket->status_pembayaran === 'lunas')
                                            <span class="bg-emerald-500/12 text-emerald-700 dark:text-emerald-300 text-xs font-bold px-2 py-0.5 rounded">LUNAS</span>
                                        @else
                                            <span class="bg-up-bg-muted text-up-text-muted text-xs font-semibold px-2 py-0.5 rounded border border-up-border">Belum</span>
                                        @endif
                                    </div>
                                </div>

                                <div class="grid grid-cols-2 gap-x-3 gap-y-2 text-xs">
                                    <div class="min-w-0">
                                        <p class="text-xs uppercase font-semibold text-up-text-muted">Pelanggan</p>
                                        <p class="font-semibold text-up-text truncate">{{ $namaPelanggan }}</p>
                                        <p class="text-up-text-muted font-mono tabular-nums truncate">{{ $teleponPelanggan ?: '-' }}</p>
                                    </div>
                                    <div class="min-w-0">
                                        <p class="text-xs uppercase font-semibold text-up-text-muted">Unit</p>
                                        <p class="font-semibold text-up-text truncate">{{ $tiket->jenis_hp }}</p>
                                        <p class="text-up-text-muted truncate">{{ $tiket->jenisServis?->nama ?? '-' }}</p>
                                    </div>
                                    <div class="min-w-0">
                                        <p class="text-xs uppercase font-semibold text-up-text-muted">Estimasi</p>
                                        @if($tiket->estimasi_biaya)
                                            <p class="font-mono tabular-nums font-semibold text-emerald-600 dark:text-emerald-400">Rp {{ number_format($tiket->estimasi_biaya, 0, ',', '.') }}</p>
                                        @else
                                            <p class="text-up-text-muted">Belum ada</p>
                                        @endif
                                    </div>
                                    <div class="min-w-0">
                                        <p class="text-xs uppercase font-semibold text-up-text-muted">Teknisi</p>
                                        <p class="text-up-text-secondary truncate">{{ $tiket->teknisi?->name ?? '-' }}</p>
                                    </div>
                                </div>

                                <div class="pt-2.5 border-t border-up-border-subtle flex flex-wrap items-center gap-1.5" @click.stop>
                                    <button type="button" wire:click="openDetail({{ $tiket->id }})" class="min-h-[44px] px-3 rounded-lg bg-up-bg-muted hover:bg-up-bg-hover text-up-text font-semibold text-xs border border-up-border cursor-pointer">Detail</button>
                                    <button type="button" wire:click="bukaStrukServis({{ $tiket->id }})" class="min-h-[44px] px-3 rounded-lg bg-up-bg-muted hover:bg-up-bg-hover text-up-text-secondary text-xs font-semibold border border-up-border cursor-pointer">Struk</button>
                                    @if($tiket->status_pembayaran !== 'lunas' && in_array($tiket->status, ['selesai', 'diambil'], true))
                                        @canany(['pos.view', 'pos.view-own', 'pos.create'])
                                            <a href="/app/pos?bayar_servis_id={{ $tiket->id }}" @click.stop class="inline-flex items-center min-h-[44px] px-3 rounded-lg bg-up-primary text-up-primary-fg text-xs font-bold">Bayar Kasir</a>
                                        @endcanany
                                    @endif
                                    @if(in_array($tiket->status, ['disetujui', 'dikerjakan', 'qc'], true))
                                        <button type="button" wire:click="openBatalModal({{ $tiket->id }})" class="min-h-[44px] px-3 rounded-lg bg-rose-500/12 text-rose-600 dark:text-rose-400 font-bold text-xs border border-rose-500/30 cursor-pointer">Batalkan</button>
                                    @endif
                                    @if(in_array($tiket->status, ['selesai', 'diambil'], true))
                                        <button type="button" wire:click="openKomplainModal({{ $tiket->id }})" class="min-h-[44px] px-3 rounded-lg bg-amber-500/12 text-amber-700 dark:text-amber-300 font-bold text-xs border border-amber-500/30 cursor-pointer">Komplain</button>
                                    @endif
                                    @if($tiket->status === 'ditolak')
                                        <button type="button" wire:click="revisiEstimasiDitolak({{ $tiket->id }})" class="min-h-[44px] px-3 rounded-lg bg-up-primary text-up-primary-fg font-bold text-xs cursor-pointer">Revisi</button>
                                        <button type="button" wire:click="openBatalReturModal({{ $tiket->id }})" class="min-h-[44px] px-3 rounded-lg bg-rose-500/12 text-rose-600 dark:text-rose-400 font-bold text-xs border border-rose-500/30 cursor-pointer">Kembalikan</button>
                                    @elseif(count($nextStatuses) > 0)
                                        @foreach($nextStatuses as $ns)
                                            @if($ns === 'menunggu_approval')
                                                <button type="button" wire:click="openEstimasiModal({{ $tiket->id }})" class="min-h-[44px] px-3 rounded-lg bg-up-primary text-up-primary-fg font-bold text-xs cursor-pointer">+ Estimasi</button>
                                            @elseif($ns === 'disetujui' || $ns === 'ditolak')
                                                <button type="button" wire:click="openApproveModal({{ $tiket->id }})" class="min-h-[44px] px-3 rounded-lg {{ $ns === 'disetujui' ? 'bg-up-mint text-ink-950' : 'bg-rose-600 text-white' }} font-bold text-xs cursor-pointer">{{ $ns === 'disetujui' ? 'Setujui' : 'Tolak' }}</button>
                                            @else
                                                @php
                                                    $label = match ($ns) {
                                                        'diterima' => 'Terima', 'diagnosa' => 'Diagnosa', 'dikerjakan' => 'Kerjakan',
                                                        'qc' => 'Ke QC', 'selesai' => 'Selesai', 'diambil' => 'Diambil', default => ucfirst($ns),
                                                    };
                                                @endphp
                                                <button type="button" wire:click="updateStatus({{ $tiket->id }}, '{{ $ns }}')" class="min-h-[44px] px-3 rounded-lg bg-up-bg-muted text-up-text font-semibold text-xs border border-up-border cursor-pointer">{{ $label }}</button>
                                            @endif
                                        @endforeach
                                    @endif
                                </div>
                            </div>
                        @endforeach
                    </div>
                @endif
            </div>
        </div>
    @else
        {{-- Kanban Board --}}
        <x-ui.dual-scroll wire:key="board-kanban" class="flex-1 min-h-0 overflow-y-hidden pb-1 touch-pan-x snap-x snap-mandatory">
            <div class="flex gap-3 sm:gap-4 h-full min-w-max px-0.5 items-start">
                @foreach($stateMachineColumns as $status => $col)
                    @if($filterStatus !== '' && $filterStatus !== $status)
                        @continue
                    @endif
                    <div class="w-[82vw] sm:w-[320px] lg:w-[280px] snap-center flex-shrink-0 flex flex-col rounded-2xl bg-up-bg-surface border border-up-border overflow-hidden h-[calc(100dvh-14.5rem)] sm:h-[calc(100dvh-12.5rem)] lg:h-[calc(100dvh-11.5rem)] min-h-[380px]"
                         @dragover.prevent="overCol = '{{ $status }}'"
                         @dragleave="overCol = null"
                         @drop.prevent="if (dragId) { $wire.dropTicket(dragId, '{{ $status }}'); dragId = null; overCol = null; }">
                        @php
                            $dotColor = match($col['color'] ?? '') {
                                'up-primary' => 'bg-up-primary',
                                'up-amber' => 'bg-amber-500',
                                'up-red' => 'bg-rose-500',
                                'up-mint' => 'bg-emerald-500',
                                'up-accent' => 'bg-amber-500',
                                default => 'bg-up-text-muted',
                            };
                        @endphp
                        <div class="px-4 py-3 flex items-center justify-between border-b border-up-border flex-shrink-0"
                             :class="overCol === '{{ $status }}' ? 'bg-up-primary/10' : 'bg-up-bg-muted'">
                            <div class="flex items-center gap-2 min-w-0">
                                <span class="w-2 h-2 rounded-full {{ $dotColor }} shrink-0" aria-hidden="true"></span>
                                <h3 class="text-xs font-bold text-up-text uppercase tracking-wider truncate">{{ $col['label'] }}</h3>
                                <span class="text-xs font-mono text-up-text-secondary tabular-nums bg-up-bg-surface border border-up-border px-1.5 py-0.5 rounded">
                                    {{ ($groupedTikets[$status] ?? collect())->count() }}
                                </span>
                                @if($status === 'diambil')
                                    <span class="text-xs font-semibold text-up-text-secondary bg-up-bg-surface px-1.5 py-0.5 rounded border border-up-border" title="Filter Periode Histori Transaksi">
                                        {{ match($periodeHistori) { 'hari_ini' => 'Hari Ini', '30_hari' => '30 Hari', 'semua' => 'Semua', default => '7 Hari' } }}
                                    </span>
                                @endif
                            </div>
                        </div>

                        <div class="flex-1 min-h-0 overflow-y-auto overscroll-contain p-2.5 space-y-2.5">
                            @forelse(($groupedTikets[$status] ?? collect()) as $tiket)
                                @php
                                    $foto = $tiket->foto_unit[0] ?? null;
                                    $nextStatuses = \App\Modules\Servis\Services\ServisStateMachine::nextValidStatuses($tiket->status);
                                @endphp
                                <div
                                    x-data="{ dragging: false }"
                                    class="group bg-up-bg-muted/60 hover:bg-up-bg-hover rounded-xl p-3 border border-up-border cursor-pointer select-none transition-colors hover:border-up-primary/45 active:cursor-grabbing"
                                    draggable="true"
                                    @dragstart="dragging = true; dragId = {{ $tiket->id }}"
                                    @dragend="setTimeout(() => { dragging = false }, 100); dragId = null; overCol = null"
                                    @click="if (!dragging) { $wire.openDetail({{ $tiket->id }}) }"
                                    wire:key="tiket-{{ $tiket->id }}"
                                >
                                    <div class="flex items-start gap-2.5 mb-2">
                                        <div class="w-11 h-11 rounded-lg overflow-hidden flex-shrink-0 bg-up-bg-surface border border-up-border flex items-center justify-center">
                                            @if($foto)
                                                <img src="{{ $foto }}" alt="Unit {{ $tiket->jenis_hp }}" class="w-full h-full object-cover">
                                            @else
                                                <svg class="w-5 h-5 text-up-text-muted" fill="none" stroke="currentColor" stroke-width="1.75" viewBox="0 0 24 24">
                                                    <path stroke-linecap="round" stroke-linejoin="round" d="M3 9a2 2 0 012-2h.93a2 2 0 001.664-.89l.812-1.22A2 2 0 0110.07 4h3.86a2 2 0 011.664.89l.812 1.22A2 2 0 0018.07 7H19a2 2 0 012 2v9a2 2 0 01-2 2H5a2 2 0 01-2-2V9z" />
                                                    <path stroke-linecap="round" stroke-linejoin="round" d="M15 13a3 3 0 11-6 0 3 3 0 016 0z" />
                                                </svg>
                                            @endif
                                        </div>
                                        <div class="min-w-0 flex-1">
                                            <div class="flex items-center justify-between gap-1 flex-wrap">
                                                <span class="font-mono text-xs text-up-primary font-bold truncate">{{ $tiket->no_tiket }}</span>
                                                <div class="flex items-center gap-1 flex-wrap">
                                                    <button
                                                        type="button"
                                                        @click.stop
                                                        @mousedown.stop
                                                        draggable="false"
                                                        wire:click="bukaStrukServis({{ $tiket->id }})"
                                                        class="text-xs text-up-text-secondary hover:text-up-text bg-up-bg-surface border border-up-border px-1.5 py-0.5 rounded cursor-pointer inline-flex items-center gap-1 transition-colors"
                                                        title="Cetak Struk SPK / Kwitansi"
                                                    >
                                                        <span>Struk</span>
                                                    </button>
                                                    @if($tiket->status_pembayaran === 'lunas')
                                                        <span class="bg-emerald-500/15 text-emerald-700 dark:text-emerald-300 text-xs font-bold px-1.5 py-0.5 rounded">LUNAS</span>
                                                    @elseif(in_array($tiket->status, ['selesai', 'diambil'], true))
                                                        @canany(['pos.view', 'pos.view-own', 'pos.create'])
                                                            <a
                                                                href="/app/pos?bayar_servis_id={{ $tiket->id }}"
                                                                @click.stop
                                                                @mousedown.stop
                                                                draggable="false"
                                                                class="bg-up-primary text-up-primary-fg text-xs font-bold px-2 py-0.5 rounded-lg hover:bg-up-primary-dark cursor-pointer"
                                                                title="Bayar di Kasir POS"
                                                            >Bayar Kasir</a>
                                                        @endcanany
                                                    @endif
                                                </div>
                                            </div>
                                            <h4 class="font-bold text-up-text text-xs truncate mt-0.5">{{ $tiket->jenis_hp }}</h4>
                                            <p class="text-xs text-up-text-muted truncate">{{ $tiket->nama_pelanggan ?? $tiket->pelanggan?->nama ?? 'Guest' }}</p>
                                        </div>
                                    </div>

                                    <p class="text-xs text-up-text-secondary line-clamp-2 mb-2 leading-snug">{{ $tiket->keluhan }}</p>

                                    @if(in_array($tiket->status, ['dikerjakan', 'qc']))
                                        @if($tiket->pengerjaan_deadline_at)
                                            @php
                                                $isOverdue = now()->greaterThan($tiket->pengerjaan_deadline_at);
                                                $diffMnt = abs((int) now()->diffInMinutes($tiket->pengerjaan_deadline_at, false));
                                                if ($diffMnt >= 1440) {
                                                    $hari = floor($diffMnt / 1440);
                                                    $sisaJam = floor(($diffMnt % 1440) / 60);
                                                    $slaTeks = "{$hari} hari" . ($sisaJam > 0 ? " {$sisaJam} jam" : "");
                                                } elseif ($diffMnt >= 60) {
                                                    $jam = floor($diffMnt / 60);
                                                    $sisaMnt = $diffMnt % 60;
                                                    $slaTeks = "{$jam} jam" . ($sisaMnt > 0 ? " {$sisaMnt} mnt" : "");
                                                } else {
                                                    $slaTeks = "{$diffMnt} mnt";
                                                }
                                            @endphp
                                            <div class="mb-2 p-2 rounded-lg {{ $isOverdue ? 'bg-rose-500/12 border border-rose-500/30' : ($diffMnt <= 30 ? 'bg-amber-500/12 border border-amber-500/30' : 'bg-up-primary/10 border border-up-primary/25') }} flex items-center justify-between gap-2 text-xs">
                                                <span class="flex items-center gap-1 font-semibold {{ $isOverdue ? 'text-rose-600 dark:text-rose-400' : ($diffMnt <= 30 ? 'text-amber-700 dark:text-amber-300' : 'text-up-primary') }}">
                                                    {{ $isOverdue ? "Terlambat ({$slaTeks})" : ($diffMnt <= 30 ? "Segera (~{$slaTeks})" : "SLA: ~{$slaTeks}") }}
                                                </span>
                                                <button type="button" @click.stop @mousedown.stop draggable="false" wire:click="openProgressModal({{ $tiket->id }})" class="font-bold underline text-up-text cursor-pointer">+ Update</button>
                                            </div>
                                        @else
                                            <div class="mb-2 p-2 rounded-lg bg-up-primary/10 border border-up-primary/25 flex items-center justify-between gap-2 text-xs">
                                                <span class="font-medium text-up-primary">Progres Pengerjaan</span>
                                                <button type="button" @click.stop @mousedown.stop draggable="false" wire:click="openProgressModal({{ $tiket->id }})" class="font-bold text-up-primary underline cursor-pointer">+ Update</button>
                                            </div>
                                        @endif
                                    @endif

                                    <div class="flex items-center justify-between text-xs text-up-text-muted mb-2.5">
                                        @if($tiket->estimasi_biaya)
                                            <span class="font-mono tabular-nums font-semibold text-emerald-600 dark:text-emerald-400">
                                                Rp {{ number_format($tiket->estimasi_biaya, 0, ',', '.') }}
                                            </span>
                                        @else
                                            <span>Belum ada estimasi</span>
                                        @endif
                                        <span class="flex items-center gap-1.5">
                                            @if($tiket->spareparts_count > 0)
                                                <span class="text-amber-600 dark:text-amber-400 font-mono">{{ $tiket->spareparts_count }} part</span>
                                            @endif
                                            @if($tiket->teknisi)
                                                <span title="Teknisi: {{ $tiket->teknisi->name }}">{{ $tiket->teknisi->name }}</span>
                                            @endif
                                        </span>
                                    </div>

                                    @if($tiket->status === 'ditolak')
                                        <div class="flex flex-wrap gap-1.5 pt-2 border-t border-up-border-subtle">
                                            <button type="button" @click.stop @mousedown.stop draggable="false" wire:click="revisiEstimasiDitolak({{ $tiket->id }})" class="px-2.5 py-1 rounded-lg bg-up-primary hover:bg-up-primary-dark text-up-primary-fg font-bold text-xs cursor-pointer">Revisi Estimasi</button>
                                            <button type="button" @click.stop @mousedown.stop draggable="false" wire:click="openBatalReturModal({{ $tiket->id }})" class="px-2.5 py-1 rounded-lg bg-rose-500/12 hover:bg-rose-600 text-rose-600 dark:text-rose-400 hover:text-white font-bold text-xs border border-rose-500/30 cursor-pointer">Kembalikan Unit</button>
                                        </div>
                                    @elseif(count($nextStatuses) > 0)
                                        <div class="flex flex-wrap gap-1.5 pt-2 border-t border-up-border-subtle">
                                            @foreach($nextStatuses as $ns)
                                                @if($ns === 'menunggu_approval')
                                                    <button type="button" @click.stop @mousedown.stop draggable="false" wire:click="openEstimasiModal({{ $tiket->id }})" class="px-2.5 py-1 rounded-lg bg-up-primary hover:bg-up-primary-dark text-up-primary-fg font-bold text-xs cursor-pointer">+ Estimasi</button>
                                                @elseif($ns === 'disetujui' || $ns === 'ditolak')
                                                    <button type="button" @click.stop @mousedown.stop draggable="false" wire:click="openApproveModal({{ $tiket->id }})" class="px-2.5 py-1 rounded-lg {{ $ns === 'disetujui' ? 'bg-up-mint text-ink-950' : 'bg-rose-600 text-white' }} font-bold text-xs cursor-pointer">{{ $ns === 'disetujui' ? 'Setujui' : 'Tolak' }}</button>
                                                @else
                                                    @php
                                                        $label = match ($ns) {
                                                            'diterima' => 'Terima', 'diagnosa' => 'Diagnosa', 'dikerjakan' => 'Kerjakan',
                                                            'qc' => 'Ke QC', 'selesai' => 'Selesai', 'diambil' => 'Diambil', default => ucfirst($ns),
                                                        };
                                                    @endphp
                                                    <button type="button" @click.stop @mousedown.stop draggable="false" wire:click="updateStatus({{ $tiket->id }}, '{{ $ns }}')" class="px-2.5 py-1 rounded-lg bg-up-bg-surface hover:bg-up-bg-hover text-up-text font-semibold text-xs border border-up-border cursor-pointer">{{ $label }}</button>
                                                @endif
                                            @endforeach
                                        </div>
                                    @endif

                                    @if($status === 'diambil' && ($tiket->tanggal_diambil || $tiket->updated_at))
                                        <div class="text-xs text-up-text-muted pt-1.5 mt-1.5 border-t border-up-border-subtle flex items-center justify-between">
                                            <span>Selesai diambil:</span>
                                            <span class="font-medium font-mono text-up-text-secondary tabular-nums">
                                                {{ ($tiket->tanggal_diambil ?? $tiket->updated_at)->format('d/m/Y H:i') }}
                                            </span>
                                        </div>
                                    @endif
                                </div>
                            @empty
                                <div class="text-center py-8 text-xs text-up-text-muted">
                                    <svg class="w-6 h-6 mx-auto mb-1.5 opacity-40" fill="none" stroke="currentColor" stroke-width="1.5" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" d="M19 11H5m14 0a2 2 0 012 2v6a2 2 0 01-2 2H5a2 2 0 01-2-2v-6a2 2 0 012-2m14 0V9a2 2 0 00-2-2M5 11V9a2 2 0 012-2m0 0V5a2 2 0 012-2h6a2 2 0 012 2v2M7 7h10" />
                                    </svg>
                                    @if($status === 'diambil')
                                        <p>Tidak ada riwayat diambil</p>
                                    @else
                                        <p>Kosong &mdash; tarik kartu<br>atau terima unit baru</p>
                                    @endif
                                </div>
                            @endforelse
                        </div>
                    </div>
                @endforeach
            </div>
        </x-ui.dual-scroll>
    @endif

    {{-- Lazy Modal Partials (14 Modals) --}}
    @include('modules.servis.livewire.partials.modal-terima-dan-pelanggan')
    @include('modules.servis.livewire.partials.modal-estimasi-dan-progress')
    @include('modules.servis.livewire.partials.modal-detail-tiket')
    @include('modules.servis.livewire.partials.modal-bayar-dan-part')
    @include('modules.servis.livewire.partials.modal-komplain-dan-pembatalan')

    {{-- Modal Riwayat & Cetak Struk Thermal --}}
    @include('partials.riwayat-modal')
    @include('partials.thermal-receipt-modal')
</div>

@push('scripts')
<script nonce="{{ request()->attributes->get('csp_nonce') }}">
    window.copyServisTracking = function (tombol) {
        const url = tombol && tombol.dataset ? tombol.dataset.url : '';
        if (!url || !navigator.clipboard) return;
        navigator.clipboard.writeText(url).then(function () {
            if (typeof window.showToast === 'function') {
                window.showToast('Tautan tracking tersalin', 'success');
            }
        }).catch(function () {});
    };
</script>
@endpush
