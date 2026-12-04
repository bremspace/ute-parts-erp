<div
    class="ui-v2 p-4 sm:p-6 space-y-5"
    x-data="{
        openFilter: false,
        openCameraRetur() {
            if (window.uteBarcode && window.uteBarcode.openCameraScanner) {
                window.uteBarcode.openCameraScanner({
                    title: 'Scan QR Faktur / Struk Transaksi',
                    continuous: false,
                    onScan: (code) => {
                        const clean = (code || '').trim();
                        if (clean) {
                            @this.set('kwitansiInput', clean);
                            $nextTick(() => {
                                @this.call('cariKwitansi');
                            });
                        }
                    }
                });
            } else {
                alert('Modul barcode/QR scanner sedang dimuat...');
            }
        },
        openCameraTukar() {
            if (window.uteBarcode && window.uteBarcode.openCameraScanner) {
                window.uteBarcode.openCameraScanner({
                    title: 'Scan Barcode / QR Produk Pengganti',
                    continuous: false,
                    onScan: (code) => {
                        const clean = (code || '').trim();
                        if (clean) {
                            $wire.cariTukarDenganBarcode(clean);
                        }
                    }
                });
            } else {
                alert('Modul barcode/QR scanner sedang dimuat...');
            }
        }
    }"
    @ute:barcode-scanned.window="if ($wire.showCreateModal) { if ($wire.activeTukarItemId) { $wire.cariTukarDenganBarcode($event.detail.code, $wire.activeTukarItemId); } else if ($wire.tipePenyelesaian === 'tukar_produk') { $wire.cariTukarDenganBarcode($event.detail.code); } else { $wire.set('kwitansiInput', $event.detail.code); $nextTick(() => { $wire.call('cariKwitansi'); }); } }"
>
    {{-- Header & Aksi Utama --}}
    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
        <div>
            <h1 class="text-xl sm:text-2xl font-extrabold text-up-text flex items-center gap-2.5 tracking-tight">
                <span class="w-9 h-9 rounded-xl bg-up-red/12 border border-up-red/25 flex items-center justify-center text-up-red shrink-0">
                    <svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="1.75" viewBox="0 0 24 24" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M3 10h10a8 8 0 018 8v2M3 10l6 6m-6-6l6-6" />
                    </svg>
                </span>
                <span>Manajemen Retur Konsumen</span>
            </h1>
            <p class="text-xs sm:text-sm text-up-text-muted mt-1">
                Layanan pengembalian dana, tukar barang, verifikasi nomor seri anti-fraud, dan isolasi karantina produk rusak.
            </p>
        </div>

        <div class="flex flex-col sm:flex-row items-stretch sm:items-center gap-2 w-full sm:w-auto">
            <button
                type="button"
                @click="openCameraRetur()"
                class="inline-flex items-center justify-center gap-2 px-3.5 py-2.5 rounded-xl bg-up-bg-surface hover:bg-up-bg-muted border border-up-border text-emerald-600 dark:text-emerald-400 text-xs font-semibold transition-colors active:scale-[0.98] cursor-pointer min-h-[44px]"
                title="Scan QR Code Struk Menggunakan Kamera"
                aria-label="Scan QR Code Struk Menggunakan Kamera"
            >
                <svg class="w-4 h-4 shrink-0" fill="none" stroke="currentColor" stroke-width="1.75" viewBox="0 0 24 24" aria-hidden="true">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M12 4v1m6 11h2m-6 0h-2v4m0-11v3m0 0h.01M12 12h4.01M16 20h4M4 12h4m12 0h.01M5 8h2a1 1 0 001-1V5a1 1 0 00-1-1H5a1 1 0 00-1 1v2a1 1 0 001 1zm12 0h2a1 1 0 001-1V5a1 1 0 00-1-1h-2a1 1 0 00-1 1v2a1 1 0 001 1zM5 20h2a1 1 0 001-1v-2a1 1 0 00-1-1H5a1 1 0 00-1 1v2a1 1 0 001 1z" />
                </svg>
                <span>Scan QR Struk</span>
            </button>

            <button
                type="button"
                wire:click="bukaModalTambah"
                class="inline-flex items-center justify-center gap-2 px-4 py-2.5 rounded-xl bg-up-red hover:bg-red-600 text-white text-xs font-bold transition-transform active:scale-[0.98] cursor-pointer min-h-[44px]"
            >
                <svg class="w-4 h-4 shrink-0" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M12 4v16m8-8H4" />
                </svg>
                <span>+ Buat Retur Konsumen Baru</span>
            </button>
        </div>
    </div>

    {{-- Kartu Ringkasan KPI Retur --}}
    <div class="grid grid-cols-2 lg:grid-cols-4 gap-3 sm:gap-4">
        <div class="p-4 rounded-2xl bg-up-bg-surface border border-up-border">
            <div class="flex items-center justify-between text-xs text-up-text-muted font-medium">
                <span>Total Retur Bulan Ini</span>
                <svg class="w-4 h-4 text-up-text-muted shrink-0" fill="none" stroke="currentColor" stroke-width="1.75" viewBox="0 0 24 24" aria-hidden="true">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M20 7l-8-4-8 4m16 0l-8 4m8-4v10l-8 4m0-10L4 7m8 4v10M4 7v10l8 4" />
                </svg>
            </div>
            <p class="text-lg sm:text-2xl font-extrabold text-up-text tabular-nums mt-1.5">
                {{ $stats['total_retur_bulan_ini'] }} <span class="text-xs text-up-text-muted font-normal">Klaim</span>
            </p>
        </div>

        <div class="p-4 rounded-2xl bg-up-bg-surface border border-up-border">
            <div class="flex items-center justify-between text-xs text-up-text-muted font-medium">
                <span>Total Nilai Retur</span>
                <svg class="w-4 h-4 text-up-red shrink-0" fill="none" stroke="currentColor" stroke-width="1.75" viewBox="0 0 24 24" aria-hidden="true">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M12 8c-1.657 0-3 .895-3 2s1.343 2 3 2 3 .895 3 2-1.343 2-3 2m0-8c1.11 0 2.08.402 2.599 1M12 8V7m0 1v8m0 0v1m0-1c-1.11 0-2.08-.402-2.599-1M21 12a9 9 0 11-18 0 9 9 0 0118 0z" />
                </svg>
            </div>
            <p class="text-lg sm:text-2xl font-extrabold text-up-red tabular-nums mt-1.5">
                Rp {{ number_format($stats['total_nilai_bulan_ini'], 0, ',', '.') }}
            </p>
        </div>

        <div class="p-4 rounded-2xl bg-up-bg-surface border border-up-border">
            <div class="flex items-center justify-between text-xs text-up-text-muted font-medium">
                <span>Penyelesaian Tukar Produk</span>
                <svg class="w-4 h-4 text-emerald-600 dark:text-emerald-400 shrink-0" fill="none" stroke="currentColor" stroke-width="1.75" viewBox="0 0 24 24" aria-hidden="true">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M4 4v5h.582m15.356 2A8.001 8.001 0 004.582 9m0 0H9m11 11v-5h-.581m0 0a8.003 8.003 0 01-15.357-2m15.357 2H15" />
                </svg>
            </div>
            <p class="text-lg sm:text-2xl font-extrabold text-emerald-600 dark:text-emerald-400 tabular-nums mt-1.5">
                {{ $stats['tukar_produk_count'] }} <span class="text-xs text-up-text-muted font-normal">Transaksi</span>
            </p>
        </div>

        <div class="p-4 rounded-2xl bg-up-bg-surface border border-up-border">
            <div class="flex items-center justify-between text-xs text-up-text-muted font-medium">
                <span>Menunggu Approval</span>
                <svg class="w-4 h-4 text-amber-600 dark:text-amber-400 shrink-0" fill="none" stroke="currentColor" stroke-width="1.75" viewBox="0 0 24 24" aria-hidden="true">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z" />
                </svg>
            </div>
            <p class="text-lg sm:text-2xl font-extrabold {{ $stats['pending_approval'] > 0 ? 'text-amber-600 dark:text-amber-400' : 'text-up-text-secondary' }} tabular-nums mt-1.5">
                {{ $stats['pending_approval'] }} <span class="text-xs text-up-text-muted font-normal">Dokumen</span>
            </p>
        </div>
    </div>

    {{-- Filter Bar --}}
    @php
        $hasActiveFilter = ($filterStatus !== 'all') || ($filterTipe !== 'all') || !empty($filterTanggalDari) || !empty($filterTanggalSampai) || !empty($search);
    @endphp
    <div class="p-3.5 sm:p-4 rounded-2xl bg-up-bg-surface border border-up-border space-y-3">
        <div class="flex items-center gap-2">
            <div class="relative flex-1">
                <input
                    type="text"
                    wire:model.live.debounce.300ms="search"
                    placeholder="Cari No. Retur / No. Kwitansi / Pelanggan..."
                    class="ui-input-native w-full px-3.5 py-2.5 pr-10 rounded-xl bg-up-bg-input border border-up-border text-base sm:text-xs text-up-text min-h-[44px] sm:min-h-[38px] focus:outline-none focus:border-up-primary"
                />
                @if($search)
                    <button
                        type="button"
                        wire:click="$set('search', '')"
                        class="absolute right-2 top-1/2 -translate-y-1/2 w-8 h-8 rounded-lg text-up-text-muted hover:text-up-text flex items-center justify-center cursor-pointer"
                        title="Hapus pencarian"
                        aria-label="Hapus pencarian"
                    >
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12"/></svg>
                    </button>
                @endif
            </div>

            <button
                type="button"
                @click="openFilter = !openFilter"
                class="sm:hidden px-3.5 py-2.5 rounded-xl border text-xs font-semibold flex items-center justify-center gap-1.5 transition-colors cursor-pointer min-h-[44px] shrink-0"
                :class="openFilter || {{ $hasActiveFilter ? 'true' : 'false' }} ? 'bg-up-primary text-white border-up-primary' : 'bg-up-bg-muted text-up-text-secondary border-up-border'"
                aria-label="Filter retur"
            >
                <svg class="w-4 h-4 shrink-0" fill="none" stroke="currentColor" stroke-width="1.75" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M3 4a1 1 0 011-1h16a1 1 0 011 1v2.586a1 1 0 01-.293.707l-6.414 6.414a1 1 0 00-.293.707V17l-4 4v-6.586a1 1 0 00-.293-.707L3.293 7.293A1 1 0 013 6.586V4z"/></svg>
                <span>Filter</span>
                @if($hasActiveFilter)
                    <span class="w-2 h-2 rounded-full bg-up-accent"></span>
                @endif
            </button>
        </div>

        <div :class="openFilter ? 'block' : 'hidden sm:block'" class="space-y-3 pt-1">
            <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-3 text-xs">
                <div>
                    <label class="block text-up-text-muted text-[11px] font-semibold uppercase tracking-wider mb-1">Status Dokumen</label>
                    <select wire:model.live="filterStatus" class="ui-input-native w-full px-3 py-2.5 rounded-xl bg-up-bg-input border border-up-border text-base sm:text-xs text-up-text min-h-[44px] sm:min-h-[38px] cursor-pointer">
                        <option value="all">Semua Status</option>
                        <option value="draft">Draft / Menunggu Approval</option>
                        <option value="disetujui">Disetujui</option>
                        <option value="selesai">Selesai</option>
                        <option value="ditolak">Ditolak</option>
                    </select>
                </div>

                <div>
                    <label class="block text-up-text-muted text-[11px] font-semibold uppercase tracking-wider mb-1">Bentuk Penyelesaian</label>
                    <select wire:model.live="filterTipe" class="ui-input-native w-full px-3 py-2.5 rounded-xl bg-up-bg-input border border-up-border text-base sm:text-xs text-up-text min-h-[44px] sm:min-h-[38px] cursor-pointer">
                        <option value="all">Semua Tipe</option>
                        <option value="refund">Pengembalian Uang (Refund)</option>
                        <option value="tukar_produk">Tukar Produk (Exchange)</option>
                    </select>
                </div>

                <div class="grid grid-cols-2 gap-2">
                    <div>
                        <label class="block text-up-text-muted text-[11px] font-semibold uppercase tracking-wider mb-1">Dari Tanggal</label>
                        <input type="date" wire:model.live="filterTanggalDari" class="ui-input-native w-full px-2.5 py-2.5 rounded-xl bg-up-bg-input border border-up-border text-base sm:text-xs text-up-text min-h-[44px] sm:min-h-[38px] cursor-pointer" />
                    </div>
                    <div>
                        <label class="block text-up-text-muted text-[11px] font-semibold uppercase tracking-wider mb-1">Sampai</label>
                        <input type="date" wire:model.live="filterTanggalSampai" class="ui-input-native w-full px-2.5 py-2.5 rounded-xl bg-up-bg-input border border-up-border text-base sm:text-xs text-up-text min-h-[44px] sm:min-h-[38px] cursor-pointer" />
                    </div>
                </div>
            </div>

            @if($hasActiveFilter)
                <div class="flex items-center justify-end pt-1">
                    <button
                        type="button"
                        wire:click="$set('search', ''); $set('filterStatus', 'all'); $set('filterTipe', 'all'); $set('filterTanggalDari', ''); $set('filterTanggalSampai', '');"
                        class="w-full sm:w-auto px-3.5 py-2 rounded-xl bg-up-bg-muted hover:bg-up-border text-up-text-secondary hover:text-up-text text-xs font-semibold cursor-pointer transition-colors text-center min-h-[42px] sm:min-h-[36px] flex items-center justify-center gap-1.5"
                    >
                        <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12"/></svg>
                        <span>Reset Filter</span>
                    </button>
                </div>
            @endif
        </div>
    </div>

    {{-- Tabel Data Retur Penjualan --}}
    <x-ui.data-table :headers="['No. Retur', 'No. Kwitansi Asal', 'Pelanggan', 'Tanggal', 'Penyelesaian', 'Total Nilai', 'Status', 'Aksi']">
        @forelse($returList as $row)
            <tr class="hover:bg-up-bg-muted/40 transition-colors text-xs">
                <td class="py-3 px-4 font-mono font-bold text-up-text">{{ $row->no_return }}</td>
                <td class="py-3 px-4 font-mono text-up-text-secondary">
                    {{ $row->transaksi?->no_transaksi ?? '-' }}
                </td>
                <td class="py-3 px-4 text-up-text">{{ $row->pelanggan?->nama ?? 'Umum' }}</td>
                <td class="py-3 px-4 text-up-text-secondary tabular-nums">{{ $row->tanggal?->format('d/m/Y') ?? '-' }}</td>
                <td class="py-3 px-4">
                    @if($row->tipe_penyelesaian === 'tukar_produk')
                        <span class="inline-flex items-center gap-1 px-2 py-0.5 rounded-full bg-up-primary/15 text-up-primary font-semibold text-[11px] leading-snug">
                            Tukar Produk
                        </span>
                    @else
                        <span class="inline-flex items-center gap-1 px-2 py-0.5 rounded-full bg-up-mint/15 text-emerald-700 dark:text-emerald-400 font-semibold text-[11px] leading-snug">
                            Refund ({{ strtoupper($row->metode_pengembalian) }})
                        </span>
                    @endif
                </td>
                <td class="py-3 px-4 font-bold text-up-red tabular-nums">
                    Rp {{ number_format($row->jumlah, 0, ',', '.') }}
                </td>
                <td class="py-3 px-4">
                    <x-ui.badge :status="str_replace('_', '-', $row->status)" size="xs" />
                </td>
                <td class="py-3 px-4">
                    <div class="flex items-center gap-1.5">
                        <button
                            type="button"
                            wire:click="cetakStrukRetur({{ $row->id }})"
                            class="min-h-[32px] px-2.5 rounded-lg bg-up-primary/12 hover:bg-up-primary/20 text-up-primary border border-up-primary/25 text-xs font-semibold cursor-pointer transition-colors flex items-center gap-1"
                            title="Cetak Struk Retur"
                        >
                            <span>Struk</span>
                        </button>
                        <button
                            type="button"
                            wire:click="bukaDetail({{ $row->id }})"
                            class="min-h-[32px] px-2.5 rounded-lg bg-up-bg-muted hover:bg-up-border border border-up-border text-up-text font-semibold text-xs cursor-pointer transition-colors"
                        >
                            Detail
                        </button>
                        @can('lihat-audit-log')
                            <button
                                type="button"
                                wire:click="bukaRiwayat('retur_penjualan', {{ $row->id }})"
                                class="min-h-[32px] px-2.5 rounded-lg bg-up-bg-muted hover:bg-up-border text-up-text-secondary text-xs font-semibold cursor-pointer transition-colors"
                            >
                                Audit
                            </button>
                        @endcan
                    </div>
                </td>
            </tr>
        @empty
            <tr>
                <td colspan="8" class="py-12 text-center">
                    <x-ui.empty-state
                        title="Belum Ada Data Retur Penjualan"
                        description="Belum ada transaksi retur yang sesuai dengan filter yang dipilih."
                    />
                </td>
            </tr>
        @endforelse

        <x-slot:mobileCards>
            @forelse($returList as $row)
                <div class="p-3.5 rounded-xl bg-up-bg-surface border border-up-border space-y-3">
                    <div class="flex items-center justify-between gap-2">
                        <div>
                            <span class="font-mono font-bold text-up-text text-xs block">{{ $row->no_return }}</span>
                            <span class="text-[11px] text-up-text-muted font-mono">Faktur: {{ $row->transaksi?->no_transaksi ?? '-' }}</span>
                        </div>
                        <x-ui.badge :status="str_replace('_', '-', $row->status)" size="xs" />
                    </div>

                    <div class="flex justify-between items-start text-xs gap-2 pt-2 border-t border-up-border-subtle">
                        <div>
                            <span class="text-up-text font-medium block">{{ $row->pelanggan?->nama ?? 'Umum' }}</span>
                            <span class="text-up-text-muted text-[11px] tabular-nums">{{ $row->tanggal?->format('d/m/Y') ?? '-' }}</span>
                        </div>
                        <div class="text-right">
                            <span class="font-bold text-up-red tabular-nums text-sm block">Rp {{ number_format($row->jumlah, 0, ',', '.') }}</span>
                            @if($row->tipe_penyelesaian === 'tukar_produk')
                                <span class="inline-flex items-center px-2 py-0.5 rounded-full bg-up-primary/15 text-up-primary font-semibold text-[11px] mt-1 leading-snug">
                                    Tukar Produk
                                </span>
                            @else
                                <span class="inline-flex items-center px-2 py-0.5 rounded-full bg-up-mint/15 text-emerald-700 dark:text-emerald-400 font-semibold text-[11px] mt-1 leading-snug">
                                    Refund ({{ strtoupper($row->metode_pengembalian) }})
                                </span>
                            @endif
                        </div>
                    </div>

                    <div class="flex items-center gap-2 pt-2 border-t border-up-border-subtle">
                        <button
                            type="button"
                            wire:click="cetakStrukRetur({{ $row->id }})"
                            class="px-3.5 rounded-xl bg-up-primary/12 hover:bg-up-primary/20 text-up-primary border border-up-primary/25 font-semibold text-xs cursor-pointer min-h-[44px] flex items-center justify-center"
                            title="Cetak Struk Retur"
                        >
                            Struk
                        </button>
                        <button
                            type="button"
                            wire:click="bukaDetail({{ $row->id }})"
                            class="flex-1 rounded-xl bg-up-bg-muted hover:bg-up-border border border-up-border text-up-text font-semibold text-xs cursor-pointer min-h-[44px] flex items-center justify-center"
                        >
                            Detail
                        </button>
                        @can('lihat-audit-log')
                            <button
                                type="button"
                                wire:click="bukaRiwayat('retur_penjualan', {{ $row->id }})"
                                class="px-4 rounded-xl bg-up-bg-muted hover:bg-up-border text-up-text-secondary text-xs font-semibold cursor-pointer min-h-[44px] flex items-center justify-center"
                            >
                                Audit
                            </button>
                        @endcan
                    </div>
                </div>
            @empty
                <div class="py-10">
                    <x-ui.empty-state
                        title="Belum Ada Data Retur Penjualan"
                        description="Belum ada transaksi retur yang sesuai dengan filter yang dipilih."
                    />
                </div>
            @endforelse
        </x-slot:mobileCards>

        <x-slot:pagination>
            {{ $returList->links() }}
        </x-slot:pagination>
    </x-ui.data-table>

    {{-- MODAL: FORM PENGAJUAN RETUR BARU (.ui-v2 opaque) --}}
    @if($showCreateModal)
        <div
            class="fixed inset-0 z-50 flex items-end sm:items-center justify-center sm:p-4 bg-slate-950/65 overscroll-contain"
            role="dialog"
            aria-modal="true"
            aria-labelledby="create-retur-title"
            @click.self="$wire.tutupModalTambah()"
            @keydown.escape.window="$wire.tutupModalTambah()"
        >
            <div class="w-full sm:max-w-3xl bg-up-bg-surface border-t sm:border border-up-border rounded-t-2xl sm:rounded-2xl max-h-[92dvh] sm:max-h-[88dvh] flex flex-col shadow-2xl overflow-hidden pb-[env(safe-area-inset-bottom)] sm:pb-0">
                <div class="sm:hidden pt-2.5 pb-1 flex justify-center shrink-0" aria-hidden="true">
                    <span class="w-10 h-1 rounded-full bg-up-border-strong"></span>
                </div>

                <div class="px-5 py-3.5 border-b border-up-border flex items-center justify-between gap-2 shrink-0">
                    <div>
                        <h3 id="create-retur-title" class="text-base font-bold text-up-text flex items-center gap-2">
                            <svg class="w-4 h-4 text-up-red shrink-0" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M3 10h10a8 8 0 018 8v2M3 10l6 6m-6-6l6-6"/></svg>
                            <span>Form Pengajuan Retur Konsumen</span>
                        </h3>
                        <p class="text-xs text-up-text-muted">Wajib validasi nomor kwitansi / faktur penjualan asal sebelum memproses retur.</p>
                    </div>
                    <button
                        type="button"
                        wire:click="tutupModalTambah"
                        class="w-11 h-11 sm:w-9 sm:h-9 rounded-xl text-up-text-muted hover:text-up-text hover:bg-up-bg-muted flex items-center justify-center cursor-pointer shrink-0"
                        aria-label="Tutup form retur"
                    >
                        <svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12"/></svg>
                    </button>
                </div>

                <div class="p-4 sm:p-5 space-y-4 flex-1 overflow-y-auto overscroll-contain text-xs">
                    {{-- LANGKAH 1: INPUT & VERIFIKASI NO KWITANSI / FAKTUR --}}
                    <div class="p-4 rounded-xl bg-up-bg-muted border border-up-border space-y-3">
                        <div class="flex items-center justify-between gap-2 flex-wrap">
                            <span class="font-bold text-up-text text-[11px] uppercase tracking-wider flex items-center gap-2">
                                <span class="w-5 h-5 rounded-full bg-up-primary text-white flex items-center justify-center text-[11px] leading-snug">1</span>
                                <span>Nomor Kwitansi / Faktur Penjualan (Wajib)</span>
                            </span>
                            <span class="text-[11px] text-up-text-muted">Scan QR di struk atau ketik no. faktur</span>
                        </div>

                        <div class="flex flex-col sm:flex-row items-stretch sm:items-center gap-2">
                            <div class="relative flex-1">
                                <button
                                    type="button"
                                    @click="openCameraRetur()"
                                    class="absolute left-2 top-1/2 -translate-y-1/2 w-9 h-9 rounded-lg text-up-primary hover:bg-up-primary/15 transition-colors cursor-pointer flex items-center justify-center"
                                    title="Scan QR Code / Barcode Struk menggunakan Kamera"
                                    aria-label="Scan QR Code Kamera"
                                >
                                    <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="1.75" viewBox="0 0 24 24" aria-hidden="true">
                                        <path stroke-linecap="round" stroke-linejoin="round" d="M12 4v1m6 11h2m-6 0h-2v4m0-11v3m0 0h.01M12 12h4.01M16 20h4M4 12h4m12 0h.01M5 8h2a1 1 0 001-1V5a1 1 0 00-1-1H5a1 1 0 00-1 1v2a1 1 0 001 1zm12 0h2a1 1 0 001-1V5a1 1 0 00-1-1h-2a1 1 0 00-1 1v2a1 1 0 001 1zM5 20h2a1 1 0 001-1v-2a1 1 0 00-1-1H5a1 1 0 00-1 1v2a1 1 0 001 1z" />
                                    </svg>
                                </button>

                                <input
                                    type="text"
                                    wire:model="kwitansiInput"
                                    wire:keydown.enter="cariKwitansi"
                                    placeholder="Ketik atau Scan QR / Barcode Struk Faktur..."
                                    class="ui-input-native w-full pl-12 pr-3.5 py-2.5 rounded-xl bg-up-bg-input border text-base sm:text-xs font-mono font-bold text-up-text min-h-[44px] {{ empty($kwitansiInput) ? 'border-up-red/60' : 'border-up-border' }}"
                                    data-barcode-input="true"
                                    x-ref="kwitansiField"
                                />
                            </div>

                            <button
                                type="button"
                                wire:click="cariKwitansi"
                                class="px-4 rounded-xl bg-up-primary hover:bg-up-primary-dark text-white font-bold text-xs min-h-[44px] cursor-pointer transition-colors shrink-0 flex items-center justify-center"
                            >
                                Verifikasi Faktur
                            </button>
                        </div>

                        @if($selectedTransaksi)
                            <div class="pt-3 border-t border-up-border-subtle grid grid-cols-2 sm:grid-cols-4 gap-2 text-up-text-secondary text-xs">
                                <div>
                                    <span class="text-up-text-muted block text-[11px]">No Faktur:</span>
                                    <span class="font-mono font-bold text-up-text">{{ $selectedTransaksi->no_transaksi }}</span>
                                </div>
                                <div>
                                    <span class="text-up-text-muted block text-[11px]">Tanggal Beli:</span>
                                    <span class="text-up-text">{{ $selectedTransaksi->created_at?->format('d/m/Y H:i') }}</span>
                                </div>
                                <div>
                                    <span class="text-up-text-muted block text-[11px]">Pelanggan:</span>
                                    <span class="text-up-text font-semibold">{{ $selectedTransaksi->pelanggan?->nama ?? 'Umum' }}</span>
                                </div>
                                <div>
                                    <span class="text-up-text-muted block text-[11px]">Total Belanja:</span>
                                    <span class="font-bold text-emerald-600 dark:text-emerald-400 tabular-nums">Rp {{ number_format($selectedTransaksi->total_akhir, 0, ',', '.') }}</span>
                                </div>
                            </div>

                            @if($isGaransiExpired)
                                <div class="p-3.5 rounded-xl bg-up-red/12 border border-up-red/35 text-up-text space-y-1">
                                    <div class="flex items-center gap-2 font-bold text-up-red text-xs sm:text-sm">
                                        <svg class="w-4 h-4 shrink-0" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M18.364 18.364A9 9 0 005.636 5.636m12.728 12.728A9 9 0 015.636 5.636m12.728 12.728L5.636 5.636"/></svg>
                                        <span>RETUR OTOMATIS DITOLAK — MASA GARANSI HABIS</span>
                                    </div>
                                    <p class="text-xs text-up-text-secondary leading-relaxed">
                                        {{ $garansiKeterangan }}
                                    </p>
                                </div>
                            @else
                                <div class="p-3 rounded-xl bg-up-mint/12 border border-up-mint/30 flex items-center justify-between gap-2 flex-wrap">
                                    <div class="flex items-center gap-2">
                                        <span class="w-2 h-2 rounded-full bg-up-mint shrink-0" aria-hidden="true"></span>
                                        <span class="font-bold text-emerald-700 dark:text-emerald-400 text-xs">Masa Garansi Toko Aktif</span>
                                    </div>
                                    <span class="text-xs font-mono text-up-text-secondary">
                                        {{ $garansiKeterangan }}
                                    </span>
                                </div>
                            @endif
                        @endif
                    </div>

                    @if($selectedTransaksi)
                        {{-- LANGKAH 2: PILIH BARANG & KONFIGURASI PER-ITEM --}}
                        <div class="space-y-2.5">
                            <div class="flex items-center justify-between gap-2 flex-wrap">
                                <span class="font-bold text-up-text text-[11px] uppercase tracking-wider flex items-center gap-2">
                                    <span class="w-5 h-5 rounded-full bg-up-primary text-white flex items-center justify-center text-[11px] leading-snug">2</span>
                                    <span>Pilih Barang, Kondisi, Alasan &amp; Bentuk Penyelesaian Per Item</span>
                                </span>
                                @error('items')
                                    <span class="text-xs font-semibold text-up-red flex items-center gap-1">
                                        <svg class="w-4 h-4 shrink-0" fill="currentColor" viewBox="0 0 20 20" aria-hidden="true"><path fill-rule="evenodd" d="M18 10a8 8 0 11-16 0 8 8 0 0116 0zm-7 4a1 1 0 11-2 0 1 1 0 012 0zm-1-9a1 1 0 00-1 1v4a1 1 0 102 0V6a1 1 0 00-1-1z" clip-rule="evenodd"/></svg>
                                        {{ $message }}
                                    </span>
                                @enderror
                            </div>

                            @error('items')
                                <div class="p-3 rounded-xl bg-up-red/12 border border-up-red/30 text-up-red text-xs flex items-center gap-2">
                                    <svg class="w-4 h-4 shrink-0" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z"/></svg>
                                    <span><strong>Perhatian:</strong> Belum memilih barang untuk diretur (kuantiti masih 0 semua). Silakan tentukan Qty Retur pada salah satu barang di bawah.</span>
                                </div>
                            @enderror

                            <div class="rounded-xl border {{ $errors->has('items') ? 'border-up-red/60' : 'border-up-border' }} divide-y divide-up-border-subtle overflow-hidden">
                                @foreach($transaksiItemData as $itemId => $item)
                                    @php
                                        $hasSnErr = $errors->has("itemInputs.{$itemId}.sn_raw");
                                        $hasQtyErr = $errors->has("itemInputs.{$itemId}.jumlah");
                                        $hasTukarErr = $errors->has("itemInputs.{$itemId}.tukar_items");
                                    @endphp
                                    <div class="p-3.5 bg-up-bg-surface space-y-3 {{ ($hasSnErr || $hasQtyErr || $hasTukarErr) ? 'bg-up-red/5' : '' }}">
                                        <div class="flex items-center justify-between gap-3 flex-wrap sm:flex-nowrap">
                                            <div class="min-w-0 flex-1 space-y-1">
                                                <div class="font-bold text-up-text text-xs sm:text-sm flex items-center gap-2 flex-wrap">
                                                    <span>{{ $item['produk_nama'] }}</span>
                                                    @if($item['has_sn'])
                                                        <span class="px-2 py-0.5 rounded-full text-[11px] font-semibold bg-amber-500/15 text-amber-700 dark:text-amber-400 border border-amber-500/30 uppercase tracking-wider leading-snug">Wajib SN</span>
                                                    @endif
                                                </div>
                                                <div class="text-[11px] text-up-text-muted">
                                                    SKU: {{ $item['kode'] }} · Qty Beli: <strong class="text-up-text">{{ $item['qty_beli'] }}</strong> · Sisa Bisa Diretur: <strong class="text-emerald-600 dark:text-emerald-400">{{ $item['sisa_bisa_diretur'] }}</strong>
                                                </div>
                                                <div class="inline-flex items-center gap-1.5 text-xs">
                                                    <span class="text-up-text-muted">Harga Beli Konsumen:</span>
                                                    <strong class="text-emerald-600 dark:text-emerald-400 font-mono font-bold tabular-nums">Rp {{ number_format($item['harga_final'], 0, ',', '.') }}</strong>
                                                </div>
                                            </div>

                                            <div class="w-full sm:w-36 shrink-0">
                                                <label class="text-[11px] font-semibold text-up-text-muted uppercase tracking-wider block mb-1">Qty Retur</label>
                                                <input
                                                    type="number"
                                                    min="0"
                                                    max="{{ $item['sisa_bisa_diretur'] }}"
                                                    oninput="if(parseFloat(this.value) > {{ $item['sisa_bisa_diretur'] }}) { this.value = {{ $item['sisa_bisa_diretur'] }}; }"
                                                    wire:model.live="itemInputs.{{ $itemId }}.jumlah"
                                                    class="ui-input-native w-full px-3 py-2 rounded-xl bg-up-bg-input border text-base sm:text-xs font-extrabold tabular-nums text-center text-up-text min-h-[44px] {{ $hasQtyErr ? 'border-up-red ring-1 ring-up-red' : 'border-up-border' }}"
                                                    {{ $item['sisa_bisa_diretur'] <= 0 || $isGaransiExpired ? 'disabled' : '' }}
                                                />
                                                @error("itemInputs.{$itemId}.jumlah")
                                                    <span class="text-[11px] text-up-red font-medium block mt-1">{{ $message }}</span>
                                                @enderror
                                                @if($itemId > 0 && ($itemInputs[$itemId]['jumlah'] ?? 0) >= 2)
                                                    <button type="button" wire:click="pecahUnit({{ $itemId }})" class="mt-1.5 w-full px-2 py-1.5 rounded-lg bg-amber-500/15 hover:bg-amber-500/25 text-amber-700 dark:text-amber-400 text-[11px] font-semibold cursor-pointer">
                                                        Pecah jadi {{ $itemInputs[$itemId]['jumlah'] }} unit terpisah
                                                    </button>
                                                @endif
                                                @if($itemId < 0)
                                                    <span class="mt-1 block text-[11px] font-semibold text-up-primary">Unit terpisah (ID {{ abs($itemId) }})</span>
                                                @endif
                                            </div>
                                        </div>

                                        @if(($itemInputs[$itemId]['jumlah'] ?? 0) > 0)
                                            <div class="space-y-3 pt-3 border-t border-up-border-subtle">
                                                <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                                                    <div>
                                                        <label class="text-[11px] font-semibold text-up-text-secondary uppercase tracking-wider block mb-1">Kondisi Fisik Barang *</label>
                                                        <select wire:model.live="itemInputs.{{ $itemId }}.kondisi_barang" class="ui-input-native w-full px-3 py-2 rounded-xl bg-up-bg-input border border-up-border text-base sm:text-xs text-up-text min-h-[44px] cursor-pointer">
                                                            <option value="rusak">Cacat / Rusak (Masuk Pool Karantina Supplier)</option>
                                                            <option value="bagus">Normal / Layak Jual (Kembali ke Stok Aktif)</option>
                                                        </select>
                                                    </div>

                                                    <div>
                                                        <label class="text-[11px] font-semibold uppercase tracking-wider block mb-1 {{ $item['has_sn'] ? 'text-amber-600 dark:text-amber-400' : 'text-up-text-secondary' }}">
                                                            Nomor Seri (SN) {{ $item['has_sn'] ? '(Wajib Diisi - Produk Ber-SN)' : '(Opsional)' }}
                                                        </label>
                                                        <input
                                                            type="text"
                                                            wire:model="itemInputs.{{ $itemId }}.sn_raw"
                                                            placeholder="{{ $item['has_sn'] ? 'Wajib ketik SN unit yang diretur...' : 'Ketik SN yang tertera pada unit...' }}"
                                                            class="ui-input-native w-full px-3 py-2 rounded-xl bg-up-bg-input border text-base sm:text-xs font-mono text-up-text min-h-[44px] {{ $hasSnErr ? 'border-up-red ring-1 ring-up-red' : ($item['has_sn'] ? 'border-amber-500/50' : 'border-up-border') }}"
                                                        />
                                                        @error("itemInputs.{$itemId}.sn_raw")
                                                            <span class="text-[11px] text-up-red font-semibold block mt-1">{{ $message }}</span>
                                                        @elseif($item['has_sn'])
                                                            <span class="text-[11px] text-amber-600 dark:text-amber-400 block mt-0.5">Produk ini memiliki Serial Number aktif. Pastikan SN terverifikasi.</span>
                                                        @enderror
                                                    </div>
                                                </div>

                                                <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                                                    <div>
                                                        <label class="text-[11px] font-semibold text-up-text-secondary uppercase tracking-wider block mb-1">Alasan Retur Item Ini</label>
                                                        <input
                                                            type="text"
                                                            wire:model="itemInputs.{{ $itemId }}.alasan"
                                                            placeholder="Alasan spesifik item (opsional)..."
                                                            class="ui-input-native w-full px-3 py-2 rounded-xl bg-up-bg-input border border-up-border text-base sm:text-xs text-up-text min-h-[44px]"
                                                        />
                                                    </div>

                                                    <div>
                                                        <label class="text-[11px] font-semibold text-up-text-secondary uppercase tracking-wider block mb-1">Metode Penyelesaian Item *</label>
                                                        <select wire:model.live="itemInputs.{{ $itemId }}.tipe_penyelesaian" class="ui-input-native w-full px-3 py-2 rounded-xl bg-up-bg-input border border-up-border text-base sm:text-xs font-semibold text-up-text min-h-[44px] cursor-pointer">
                                                            <option value="refund">Pengembalian Uang (Refund)</option>
                                                            <option value="tukar_produk">Tukar Produk (Exchange)</option>
                                                        </select>
                                                    </div>
                                                </div>

                                                <div class="grid grid-cols-1 sm:grid-cols-2 gap-3" x-data="{ gudangId: '{{ $itemInputs[$itemId]['gudang_retur_id'] ?? '' }}' }">
                                                    <div>
                                                        <label class="text-[11px] font-semibold text-up-text-secondary uppercase tracking-wider block mb-1">
                                                            @if(($itemInputs[$itemId]['kondisi_barang'] ?? 'rusak') === 'bagus')
                                                                Tujuan Stok (Kembali ke Stok Asal / Pindah Gudang)
                                                            @else
                                                                Gudang Karantina (Lokasi Penyimpanan Barang Cacat)
                                                            @endif
                                                        </label>
                                                        <div class="flex gap-1.5">
                                                            <select wire:model.live="itemInputs.{{ $itemId }}.gudang_retur_id" @change="gudangId = $event.target.value" class="ui-input-native flex-1 px-3 py-2 rounded-xl bg-up-bg-input border text-base sm:text-xs text-up-text min-h-[44px] cursor-pointer {{ empty($itemInputs[$itemId]['gudang_retur_id']) ? 'border-up-red/60' : 'border-up-border' }}">
                                                                <option value="">-- Pilih Gudang --</option>
                                                                @foreach($gudangs as $g)
                                                                    <option value="{{ $g->id }}">{{ $g->nama }} ({{ $g->kode }})</option>
                                                                @endforeach
                                                            </select>
                                                            @if(($itemInputs[$itemId]['kondisi_barang'] ?? 'rusak') === 'bagus')
                                                                <button type="button" title="Kembali ke gudang asal transaksi" @click="gudangId = '{{ $asalGudangId }}'; $wire.set('itemInputs.{{ $itemId }}.gudang_retur_id', '{{ $asalGudangId }}')" class="px-3 rounded-xl bg-up-mint/15 hover:bg-up-mint/25 text-emerald-700 dark:text-emerald-400 text-xs font-semibold cursor-pointer whitespace-nowrap min-h-[44px]">Asal</button>
                                                            @endif
                                                        </div>
                                                    </div>
                                                    <div>
                                                        <label class="text-[11px] font-semibold text-up-text-secondary uppercase tracking-wider block mb-1">Rak Tujuan (Opsional)</label>
                                                        <select wire:model="itemInputs.{{ $itemId }}.rak_retur_id" class="ui-input-native w-full px-3 py-2 rounded-xl bg-up-bg-input border border-up-border text-base sm:text-xs text-up-text min-h-[44px] cursor-pointer">
                                                            <option value="">-- Tanpa Rak --</option>
                                                            @foreach($raks as $rk)
                                                                <option value="{{ $rk->id }}" data-gudang="{{ $rk->gudang_id }}" x-show="gudangId === '' || gudangId == '{{ $rk->gudang_id }}'">{{ $rk->nama }} ({{ $rk->kode }})</option>
                                                            @endforeach
                                                        </select>
                                                    </div>
                                                </div>

                                                @if(($itemInputs[$itemId]['tipe_penyelesaian'] ?? 'refund') === 'refund')
                                                    <div class="p-3 rounded-xl bg-up-bg-muted border border-up-border flex flex-wrap items-center justify-between gap-2">
                                                        <span class="text-xs text-up-text-secondary font-medium">Tujuan Pengembalian Dana:</span>
                                                        <select wire:model="itemInputs.{{ $itemId }}.metode_pengembalian" class="ui-input-native px-3 py-2 rounded-xl bg-up-bg-input border border-up-border text-base sm:text-xs text-up-text cursor-pointer font-semibold min-h-[40px]">
                                                            <option value="kas">Kas Toko (Tunai / Transfer)</option>
                                                            <option value="piutang">Potong Piutang Konsumen</option>
                                                        </select>
                                                    </div>
                                                @else
                                                    @php
                                                        $rekom = $this->getRekomendasiTukar($itemId);
                                                        $pSama = $rekom['produk_sama'] ?? null;
                                                        $stokSama = (int) ($pSama?->stok_tersedia_val ?? 0);
                                                        $hasTukarItems = ! empty($itemInputs[$itemId]['tukar_items']);
                                                    @endphp
                                                    <div class="p-3.5 rounded-xl bg-up-primary/8 border border-up-primary/25 space-y-3">
                                                        <div class="flex items-center justify-between flex-wrap gap-2">
                                                            <div>
                                                                <span class="font-bold text-up-text text-xs block">Produk Pengganti (Exchange)</span>
                                                                <p class="text-[11px] text-up-text-muted">Harga produk pengganti wajib &ge; harga beli konsumen (Rp {{ number_format($item['harga_final'], 0, ',', '.') }})</p>
                                                            </div>
                                                            <button
                                                                type="button"
                                                                wire:click="bukaPilihTukar({{ $itemId }})"
                                                                class="min-h-[38px] px-3 rounded-xl bg-up-primary hover:bg-up-primary-dark text-white font-semibold text-xs cursor-pointer"
                                                            >
                                                                {{ $activeTukarItemId === $itemId ? 'Tutup Pencarian' : 'Cari / Ganti Produk Pengganti' }}
                                                            </button>
                                                        </div>

                                                        @if($stokSama > 0)
                                                            @if(! $hasTukarItems)
                                                                <div class="p-3 rounded-xl bg-up-bg-surface border border-up-primary/30 flex items-center justify-between gap-3">
                                                                    <div class="min-w-0 flex-1">
                                                                        <div class="text-[11px] font-bold text-up-primary flex items-center gap-1.5 uppercase tracking-wider">
                                                                            <span>Opsi Unit Sama (1-Klik)</span>
                                                                            <span class="px-1.5 py-0.5 rounded-full bg-up-primary/15 text-up-primary font-bold leading-snug">Stok: {{ $stokSama }}</span>
                                                                        </div>
                                                                        <div class="font-bold text-up-text text-xs truncate mt-0.5">{{ $item['produk_nama'] }}</div>
                                                                        <div class="text-[11px] text-up-text-muted">
                                                                            Rp {{ number_format($item['harga_final'], 0, ',', '.') }} · Pengganti langsung unit yang sama
                                                                        </div>
                                                                    </div>
                                                                    <button
                                                                        type="button"
                                                                        wire:click="pilihUnitSama({{ $itemId }})"
                                                                        class="min-h-[40px] px-3 rounded-xl bg-up-primary hover:bg-up-primary-dark text-white font-bold text-xs cursor-pointer whitespace-nowrap"
                                                                    >
                                                                        Tukar Unit Sama
                                                                    </button>
                                                                </div>
                                                            @endif
                                                        @else
                                                            <div class="p-3 rounded-xl bg-amber-500/12 border border-amber-500/30 space-y-1">
                                                                <div class="flex items-center gap-1.5 text-amber-700 dark:text-amber-400 font-bold text-xs">
                                                                    <span>Stok Unit Sama KOSONG (0 unit)</span>
                                                                </div>
                                                                <p class="text-[11px] text-up-text-secondary">
                                                                    Stok unit <strong class="text-up-text">{{ $item['produk_nama'] }}</strong> habis di toko ini. Rekomendasi produk sejenis di bawah telah diprioritaskan di daftar teratas.
                                                                </p>
                                                            </div>
                                                        @endif

                                                        @error("itemInputs.{$itemId}.tukar_items")
                                                            <div class="p-2.5 rounded-xl bg-up-red/12 border border-up-red/30 text-up-red text-xs font-semibold">
                                                                {{ $message }}
                                                            </div>
                                                        @enderror

                                                        @if(!empty($itemInputs[$itemId]['tukar_items']))
                                                            <div class="space-y-1.5">
                                                                <span class="text-[11px] font-bold text-emerald-600 dark:text-emerald-400 uppercase tracking-wider block">Pengganti Terpilih:</span>
                                                                <div class="rounded-xl border border-up-border divide-y divide-up-border-subtle overflow-hidden bg-up-bg-surface">
                                                                    @foreach($itemInputs[$itemId]['tukar_items'] as $tIdx => $tIt)
                                                                        <div class="p-2.5 flex items-center justify-between gap-2 text-xs">
                                                                            <div class="min-w-0 flex-1">
                                                                                <div class="font-bold text-up-text truncate flex items-center gap-1.5">
                                                                                    <span>{{ $tIt['nama'] }}</span>
                                                                                    @if(!empty($tIt['is_unit_sama']) || (int)($tIt['produk_id'] ?? 0) === (int)($item['produk_id'] ?? 0))
                                                                                        <span class="px-1.5 py-0.5 rounded text-[11px] font-semibold bg-up-primary/15 text-up-primary border border-up-primary/25 leading-snug">Unit Sama</span>
                                                                                    @endif
                                                                                </div>
                                                                                <div class="text-[11px] text-up-text-muted">
                                                                                    Rp {{ number_format($tIt['harga_satuan'], 0, ',', '.') }} · Stok: {{ $tIt['stok_tersedia'] }}
                                                                                </div>
                                                                            </div>
                                                                            <div class="flex items-center gap-2 shrink-0">
                                                                                <input
                                                                                    type="number"
                                                                                    min="1"
                                                                                    max="{{ $tIt['stok_tersedia'] }}"
                                                                                    wire:model.live="itemInputs.{{ $itemId }}.tukar_items.{{ $tIdx }}.jumlah"
                                                                                    class="ui-input-native w-16 px-2 py-1.5 rounded-lg bg-up-bg-input border border-up-border text-center text-base sm:text-xs font-bold min-h-[38px]"
                                                                                />
                                                                                <button
                                                                                    type="button"
                                                                                    wire:click="hapusTukarItem({{ $tIdx }}, {{ $itemId }})"
                                                                                    class="w-9 h-9 text-up-red hover:bg-up-red/10 rounded-lg flex items-center justify-center cursor-pointer"
                                                                                    title="Hapus"
                                                                                    aria-label="Hapus pengganti"
                                                                                >
                                                                                    <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12"/></svg>
                                                                                </button>
                                                                            </div>
                                                                        </div>
                                                                    @endforeach
                                                                </div>
                                                            </div>
                                                        @endif

                                                        @if($activeTukarItemId === $itemId)
                                                            @php
                                                                $rekomendasi = $this->getRekomendasiTukar($itemId);
                                                                $rekomendasiBuckets = [
                                                                    ['key' => 'prioritas_1', 'title' => 'Prioritas 1: Produk Sama Persis', 'color' => 'text-emerald-600 dark:text-emerald-400', 'maxH' => ''],
                                                                    ['key' => 'prioritas_2', 'title' => 'Rekomendasi Produk Sejenis (Kategori & Kecocokan Nama)', 'color' => 'text-up-primary', 'maxH' => 'max-h-56 overflow-y-auto overscroll-contain'],
                                                                    ['key' => 'prioritas_3', 'title' => 'Hasil Pencarian Manual Lainnya', 'color' => 'text-up-text-secondary', 'maxH' => 'max-h-48 overflow-y-auto overscroll-contain'],
                                                                ];
                                                            @endphp
                                                            <div class="p-3 rounded-xl bg-up-bg-surface border border-up-border space-y-3">
                                                                <div class="flex items-center gap-2">
                                                                    <input
                                                                        type="text"
                                                                        wire:model.live.debounce.150ms="tukarSearch"
                                                                        placeholder="Pencarian manual nama produk atau scan barcode..."
                                                                        class="ui-input-native flex-1 px-3 py-2 rounded-xl bg-up-bg-input border border-up-border text-base sm:text-xs text-up-text min-h-[42px] sm:min-h-[38px]"
                                                                    />
                                                                    @if(!empty($itemInputs[$itemId]['tukar_search']))
                                                                        <button
                                                                            type="button"
                                                                            wire:click="$set('itemInputs.{{ $itemId }}.tukar_search', '')"
                                                                            class="min-h-[40px] px-3 rounded-xl bg-up-bg-muted hover:bg-up-border text-xs text-up-text-secondary cursor-pointer"
                                                                        >Reset</button>
                                                                    @endif
                                                                </div>

                                                                @foreach($rekomendasiBuckets as $bucket)
                                                                    @php $itemsBucket = $rekomendasi[$bucket['key']] ?? collect(); @endphp
                                                                    @if($itemsBucket->isNotEmpty())
                                                                        <div class="space-y-1.5">
                                                                            <span class="text-[11px] font-semibold {{ $bucket['color'] }} uppercase tracking-wider block">{{ $bucket['title'] }}</span>
                                                                            <div class="divide-y divide-up-border-subtle rounded-xl border border-up-border overflow-hidden {{ $bucket['maxH'] }}">
                                                                                @foreach($itemsBucket as $p)
                                                                                    <div class="p-2.5 bg-up-bg-muted/30 flex items-center justify-between gap-2 {{ $p->is_lebih_murah ? 'opacity-50' : '' }}">
                                                                                        <div class="min-w-0 flex-1">
                                                                                            <div class="font-bold text-up-text text-xs">{{ $p->nama }}</div>
                                                                                            @if(!empty($p->alasan_cocok))
                                                                                                <span class="inline-block text-[11px] font-semibold text-up-primary bg-up-primary/12 px-1.5 py-0.5 rounded mt-0.5 leading-snug">{{ $p->alasan_cocok }}</span>
                                                                                            @endif
                                                                                            <div class="text-[11px] text-up-text-muted mt-0.5">
                                                                                                Stok: <strong class="{{ $p->stok_tersedia_val > 0 ? 'text-emerald-600 dark:text-emerald-400' : 'text-up-red' }}">{{ $p->stok_tersedia_val }}</strong> · Rp {{ number_format($p->harga_jual_val, 0, ',', '.') }}
                                                                                                @if(($p->selisih_nominal ?? 0) > 0)
                                                                                                    <span class="text-amber-600 dark:text-amber-400 font-semibold">(+Rp {{ number_format($p->selisih_nominal, 0, ',', '.') }})</span>
                                                                                                @endif
                                                                                            </div>
                                                                                            @if($p->supplier?->nama || $p->kualitas?->nama)
                                                                                                <div class="text-[11px] text-up-text-muted">
                                                                                                    @if($p->supplier?->nama) Supp: {{ $p->supplier->nama }} @endif
                                                                                                    @if($p->kualitas?->nama) · Kualitas: {{ $p->kualitas->nama }} @endif
                                                                                                </div>
                                                                                            @endif
                                                                                        </div>
                                                                                        <div class="shrink-0">
                                                                                            @if($p->is_lebih_murah)
                                                                                                <span class="text-[11px] font-semibold text-up-red px-2 py-0.5 rounded bg-up-red/12 border border-up-red/25 leading-snug">Lebih Murah</span>
                                                                                            @elseif($p->stok_tersedia_val <= 0)
                                                                                                <span class="text-[11px] text-up-text-muted">Stok Habis</span>
                                                                                            @else
                                                                                                <button
                                                                                                    type="button"
                                                                                                    wire:click="tambahTukarItem({{ $p->id }}, {{ $itemId }})"
                                                                                                    class="min-h-[36px] px-3 rounded-lg bg-up-primary hover:bg-up-primary-dark text-white font-semibold text-xs cursor-pointer"
                                                                                                >+ Pilih</button>
                                                                                            @endif
                                                                                        </div>
                                                                                    </div>
                                                                                @endforeach
                                                                            </div>
                                                                        </div>
                                                                    @elseif($bucket['key'] === 'prioritas_3' && !empty($itemInputs[$itemId]['tukar_search']))
                                                                        <div class="p-3 text-center text-up-text-muted text-xs">
                                                                            Tidak ada produk yang cocok dengan pencarian.
                                                                        </div>
                                                                    @endif
                                                                @endforeach
                                                            </div>
                                                        @endif
                                                    </div>
                                                @endif

                                                {{-- Upload Bukti Foto Kerusakan Fisik --}}
                                                <div class="pt-3 border-t border-up-border-subtle space-y-2">
                                                    <div class="flex items-center justify-between">
                                                        <span class="text-[11px] font-semibold text-up-text-secondary uppercase tracking-wider">Upload Foto Bukti Kerusakan Fisik</span>
                                                        <span class="text-[11px] text-up-text-muted">Kamera HP / File Gambar</span>
                                                    </div>

                                                    <div class="flex items-center gap-2">
                                                        <label class="cursor-pointer inline-flex items-center gap-2 min-h-[42px] px-3.5 rounded-xl bg-up-bg-muted hover:bg-up-border border border-up-border text-up-text font-semibold text-xs">
                                                            <svg class="w-4 h-4 text-emerald-600 dark:text-emerald-400" fill="none" stroke="currentColor" stroke-width="1.75" viewBox="0 0 24 24" aria-hidden="true">
                                                                <path stroke-linecap="round" stroke-linejoin="round" d="M3 9a2 2 0 012-2h.93a2 2 0 001.664-.89l.812-1.22A2 2 0 0110.07 4h3.86a2 2 0 011.664.89l.812 1.22A2 2 0 0018.07 7H19a2 2 0 012 2v9a2 2 0 01-2 2H5a2 2 0 01-2-2V9z" />
                                                                <path stroke-linecap="round" stroke-linejoin="round" d="M15 13a3 3 0 11-6 0 3 3 0 016 0z" />
                                                            </svg>
                                                            <span>Ambil Foto / Upload Kamera</span>
                                                            <input
                                                                type="file"
                                                                accept="image/*"
                                                                capture="environment"
                                                                wire:model="uploadFotoPerItem.{{ $itemId }}"
                                                                class="hidden"
                                                            />
                                                        </label>
                                                        <div wire:loading wire:target="uploadFotoPerItem.{{ $itemId }}" class="text-xs text-emerald-600 dark:text-emerald-400 font-medium">
                                                            Mengunggah foto bukti...
                                                        </div>
                                                    </div>

                                                    @if(!empty($itemInputs[$itemId]['foto_bukti']))
                                                        <div class="flex flex-wrap gap-2 pt-1">
                                                            @foreach($itemInputs[$itemId]['foto_bukti'] as $fIdx => $fPath)
                                                                <div class="relative w-16 h-16 rounded-xl overflow-hidden border border-up-border bg-up-bg-muted">
                                                                    <img src="{{ asset('storage/' . $fPath) }}" alt="Bukti {{ $fIdx + 1 }}" class="w-full h-full object-cover" />
                                                                    <button
                                                                        type="button"
                                                                        wire:click="hapusFotoBukti({{ $itemId }}, {{ $fIdx }})"
                                                                        class="absolute top-0.5 right-0.5 bg-slate-900/80 hover:bg-up-red text-white w-6 h-6 rounded-full flex items-center justify-center cursor-pointer"
                                                                        title="Hapus foto"
                                                                        aria-label="Hapus foto bukti"
                                                                    >
                                                                        <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12"/></svg>
                                                                    </button>
                                                                </div>
                                                            @endforeach
                                                        </div>
                                                    @endif
                                                </div>
                                            </div>
                                        @endif
                                    </div>
                                @endforeach
                            </div>
                        </div>

                        @if($tipePenyelesaian === 'tukar_produk')
                            <div class="space-y-3 p-4 rounded-xl bg-up-bg-muted border {{ $errors->has('tukarItems') ? 'border-up-red/60' : 'border-up-border' }}">
                                <div class="flex items-center justify-between gap-2 flex-wrap">
                                    <label class="block text-up-text font-bold text-xs">Pencarian Cepat Produk Pengganti (Global) *</label>
                                    <span class="text-[11px] text-up-text-muted">Scan Barcode / QR atau ketik nama part</span>
                                </div>

                                @error('tukarItems')
                                    <div class="p-2.5 rounded-xl bg-up-red/12 border border-up-red/30 text-up-red text-xs font-semibold">
                                        {{ $message }}
                                    </div>
                                @enderror

                                <div class="relative space-y-2">
                                    <div class="relative flex-1">
                                        <input
                                            type="text"
                                            wire:model.live.debounce.300ms="tukarSearch"
                                            data-barcode-input="true"
                                            placeholder="Scan barcode/QR atau ketik nama produk..."
                                            class="ui-input-native w-full px-3.5 py-2.5 pr-10 rounded-xl bg-up-bg-input border border-up-border text-base sm:text-xs text-up-text min-h-[44px]"
                                        />
                                        @if(!empty($tukarSearch))
                                            <button
                                                type="button"
                                                wire:click="$set('tukarSearch', '')"
                                                class="absolute right-2 top-1/2 -translate-y-1/2 w-8 h-8 rounded-lg text-up-text-muted hover:text-up-text flex items-center justify-center cursor-pointer"
                                                title="Hapus pencarian"
                                                aria-label="Hapus pencarian produk penukar"
                                            >
                                                <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12"/></svg>
                                            </button>
                                        @endif
                                    </div>

                                    @if(!empty($this->hasilCariTukarProduk) && count($this->hasilCariTukarProduk) > 0)
                                        <div class="relative mt-2 z-20 bg-up-bg-surface border border-up-border rounded-xl shadow-xl max-h-64 overflow-y-auto overscroll-contain divide-y divide-up-border-subtle">
                                            @foreach($this->hasilCariTukarProduk as $pCari)
                                                @php $stokTersedia = (int) ($pCari->stokItems->first()?->jumlah ?? 0); @endphp
                                                <button
                                                    type="button"
                                                    wire:click="tambahTukarItem({{ $pCari->id }})"
                                                    class="w-full p-3 text-left hover:bg-up-bg-muted flex items-center justify-between gap-2.5 cursor-pointer min-h-[44px]"
                                                >
                                                    <div class="min-w-0 flex-1">
                                                        <div class="font-bold text-xs sm:text-sm text-up-text break-words">{{ $pCari->nama }}</div>
                                                        <div class="text-[11px] text-up-text-muted mt-0.5">Stok: <strong class="{{ $stokTersedia > 0 ? 'text-emerald-600 dark:text-emerald-400' : 'text-up-red' }}">{{ $stokTersedia }}</strong> · SKU: {{ $pCari->kode }} @if($pCari->barcode)· Barcode: {{ $pCari->barcode }}@endif</div>
                                                    </div>
                                                    <div class="text-right shrink-0">
                                                        <div class="font-bold text-xs text-emerald-600 dark:text-emerald-400 tabular-nums">Rp {{ number_format($pCari->harga_jual_retail ?? $pCari->harga_jual ?? 0, 0, ',', '.') }}</div>
                                                        <span class="text-[11px] text-up-primary font-semibold px-2 py-0.5 rounded bg-up-primary/12 border border-up-primary/25 mt-1 inline-block leading-snug">+ Pilih</span>
                                                    </div>
                                                </button>
                                            @endforeach
                                        </div>
                                    @endif
                                </div>

                                @if(!empty($tukarItems))
                                    <div class="rounded-xl border border-up-border divide-y divide-up-border-subtle overflow-hidden bg-up-bg-surface">
                                        @foreach($tukarItems as $idx => $tItem)
                                            <div class="p-3 flex items-center justify-between gap-2">
                                                <div class="min-w-0 flex-1">
                                                    <div class="font-bold text-up-text text-xs truncate">{{ $tItem['nama'] }}</div>
                                                    <div class="text-[11px] text-up-text-muted">Rp {{ number_format($tItem['harga_satuan'], 0, ',', '.') }} · Stok: {{ $tItem['stok_tersedia'] }}</div>
                                                </div>
                                                <div class="flex items-center gap-2 shrink-0">
                                                    <input
                                                        type="number"
                                                        min="1"
                                                        max="{{ $tItem['stok_tersedia'] }}"
                                                        wire:model.live="tukarItems.{{ $idx }}.jumlah"
                                                        class="ui-input-native w-16 px-2 py-1.5 rounded-lg bg-up-bg-input border border-up-border text-base sm:text-xs font-bold text-center min-h-[40px] sm:min-h-[36px]"
                                                    />
                                                    <button
                                                        type="button"
                                                        wire:click="hapusTukarItem({{ $idx }})"
                                                        class="w-10 h-10 sm:w-8 sm:h-8 text-up-red hover:bg-up-red/10 rounded-lg cursor-pointer flex items-center justify-center"
                                                        title="Hapus barang penukar"
                                                        aria-label="Hapus barang penukar"
                                                    >
                                                        <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12"/></svg>
                                                    </button>
                                                </div>
                                            </div>
                                        @endforeach
                                    </div>
                                @endif
                            </div>
                        @endif

                        @if($ringkasanFinansial['has_tukar'])
                            <div class="p-4 rounded-xl bg-up-primary/8 border border-up-primary/25 space-y-3">
                                <span class="text-xs font-bold text-up-text uppercase tracking-wider block">
                                    Alur Transaksi &amp; Pembayaran Selisih Tukar Barang
                                </span>
                                <div class="grid grid-cols-2 sm:grid-cols-3 gap-2 text-xs">
                                    <div class="p-2.5 rounded-xl bg-up-bg-surface border border-up-border">
                                        <span class="text-up-text-muted block text-[11px]">Nilai Barang Retur:</span>
                                        <span class="font-bold text-up-text tabular-nums">Rp {{ number_format($ringkasanFinansial['total_retur_tukar'], 0, ',', '.') }}</span>
                                    </div>
                                    <div class="p-2.5 rounded-xl bg-up-bg-surface border border-up-border">
                                        <span class="text-up-text-muted block text-[11px]">Nilai Produk Pengganti:</span>
                                        <span class="font-bold text-emerald-600 dark:text-emerald-400 tabular-nums">Rp {{ number_format($ringkasanFinansial['total_pengganti'], 0, ',', '.') }}</span>
                                    </div>
                                    <div class="p-2.5 rounded-xl bg-up-primary/15 border border-up-primary/30 col-span-2 sm:col-span-1">
                                        <span class="text-up-primary block text-[11px] font-bold uppercase">Selisih Wajib Bayar:</span>
                                        <span class="font-bold text-sm text-up-text tabular-nums">Rp {{ number_format($ringkasanFinansial['selisih'], 0, ',', '.') }}</span>
                                    </div>
                                </div>

                                @if($ringkasanFinansial['selisih'] > 0)
                                    <div class="grid grid-cols-1 sm:grid-cols-3 gap-2 pt-2 border-t border-up-primary/20">
                                        <div>
                                            <label class="text-[11px] font-semibold text-up-text-secondary uppercase block mb-1">Metode Bayar Selisih</label>
                                            <select wire:model="metodeBayarSelisih" class="ui-input-native w-full px-3 py-2 rounded-xl bg-up-bg-input border border-up-border text-base sm:text-xs text-up-text min-h-[44px] sm:min-h-[40px] cursor-pointer">
                                                <option value="tunai">Tunai / Cash Laci</option>
                                                <option value="transfer">Transfer Bank</option>
                                                <option value="qris">QRIS Toko</option>
                                            </select>
                                        </div>
                                        <div>
                                            <label class="text-[11px] font-semibold text-up-text-secondary uppercase block mb-1">Jumlah Uang Diterima (Rp)</label>
                                            <input
                                                type="number"
                                                min="0"
                                                wire:model.live="jumlahBayarSelisih"
                                                placeholder="Contoh: 50000"
                                                class="ui-input-native w-full px-3 py-2 rounded-xl bg-up-bg-input border border-up-border text-base sm:text-xs font-bold text-up-text min-h-[44px] sm:min-h-[40px]"
                                            />
                                        </div>
                                        <div>
                                            <label class="text-[11px] font-semibold text-up-text-secondary uppercase block mb-1">Kembalian Konsumen</label>
                                            <div class="px-3 py-2 rounded-xl bg-up-bg-surface border border-up-border text-xs font-bold text-emerald-600 dark:text-emerald-400 min-h-[44px] sm:min-h-[40px] flex items-center">
                                                Rp {{ number_format($ringkasanFinansial['kembalian'], 0, ',', '.') }}
                                            </div>
                                        </div>
                                    </div>
                                @endif
                            </div>
                        @endif

                        <div class="pt-2 border-t border-up-border space-y-2">
                            <div>
                                <label class="block text-up-text-secondary font-semibold mb-1.5">Catatan QC / Bukti Pemeriksaan Fisik (Opsional)</label>
                                <input
                                    type="text"
                                    wire:model="catatanQc"
                                    placeholder="Contoh: Segel garansi utuh, unit tidak ada bekas jatuh / air"
                                    class="ui-input-native w-full px-3.5 py-2.5 rounded-xl bg-up-bg-input border border-up-border text-base sm:text-xs text-up-text min-h-[44px]"
                                />
                                <span class="text-[11px] text-up-text-muted mt-1 block">
                                    Alasan retur otomatis dirangkum dari rincian kerusakan item barang di atas.
                                </span>
                            </div>
                            @error('alasan')
                                <span class="text-xs text-up-red font-semibold block mt-1">{{ $message }}</span>
                            @enderror
                        </div>
                    @endif
                </div>

                <div class="px-5 py-3.5 border-t border-up-border bg-up-bg-surface flex gap-2.5 shrink-0">
                    <button
                        type="button"
                        wire:click="tutupModalTambah"
                        class="flex-1 min-h-[46px] rounded-xl bg-up-bg-muted hover:bg-up-border text-up-text-secondary font-semibold text-xs cursor-pointer flex items-center justify-center"
                    >
                        Batal
                    </button>
                    @if($selectedTransaksi)
                        <button
                            type="button"
                            wire:click="simpanRetur"
                            @if($isGaransiExpired) disabled @endif
                            class="flex-1 min-h-[46px] rounded-xl {{ $isGaransiExpired ? 'bg-up-bg-muted text-up-text-muted cursor-not-allowed opacity-60' : 'bg-up-red hover:bg-red-600 text-white cursor-pointer' }} font-bold text-xs flex items-center justify-center gap-1.5"
                        >
                            @if($isGaransiExpired)
                                <span>Retur Ditolak (Garansi Habis)</span>
                            @else
                                <span>{{ $ringkasanFinansial['has_tukar'] ? 'Proses Tukar Barang & Selisih' : 'Proses Pengajuan Retur' }}</span>
                            @endif
                        </button>
                    @endif
                </div>
            </div>
        </div>
    @endif

    {{-- MODAL DETAIL RETUR (.ui-v2 opaque) --}}
    @if($detailRetur)
        <div
            class="fixed inset-0 z-50 flex items-end sm:items-center justify-center sm:p-4 bg-slate-950/65 overscroll-contain"
            role="dialog"
            aria-modal="true"
            aria-labelledby="detail-retur-title"
            @click.self="$wire.tutupDetail()"
            @keydown.escape.window="$wire.tutupDetail()"
        >
            <div class="w-full sm:max-w-xl bg-up-bg-surface border-t sm:border border-up-border rounded-t-2xl sm:rounded-2xl max-h-[92dvh] sm:max-h-[88dvh] flex flex-col shadow-2xl text-xs overflow-hidden pb-[env(safe-area-inset-bottom)] sm:pb-0">
                <div class="sm:hidden pt-2.5 pb-1 flex justify-center shrink-0" aria-hidden="true">
                    <span class="w-10 h-1 rounded-full bg-up-border-strong"></span>
                </div>

                <div class="px-5 py-3.5 border-b border-up-border flex items-center justify-between shrink-0">
                    <div>
                        <h3 id="detail-retur-title" class="text-base font-bold text-up-text">{{ $detailRetur->no_return }}</h3>
                        <p class="text-[11px] text-up-text-muted">Dokumen Retur Penjualan Konsumen</p>
                    </div>
                    <button
                        type="button"
                        wire:click="tutupDetail"
                        class="w-11 h-11 sm:w-9 sm:h-9 rounded-xl text-up-text-muted hover:text-up-text hover:bg-up-bg-muted flex items-center justify-center cursor-pointer"
                        title="Tutup"
                        aria-label="Tutup detail retur"
                    >
                        <svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12"/></svg>
                    </button>
                </div>

                <div class="p-5 space-y-3 flex-1 overflow-y-auto overscroll-contain">
                    <div class="grid grid-cols-2 gap-3 p-3.5 rounded-xl bg-up-bg-muted border border-up-border">
                        <div>
                            <span class="text-up-text-muted block text-[11px]">No. Kwitansi / Faktur Asal:</span>
                            <span class="font-mono font-bold text-up-text">{{ $detailRetur->transaksi?->no_transaksi ?? '-' }}</span>
                        </div>
                        <div>
                            <span class="text-up-text-muted block text-[11px]">Pelanggan:</span>
                            <span class="font-semibold text-up-text">{{ $detailRetur->pelanggan?->nama ?? 'Umum' }}</span>
                        </div>
                        <div>
                            <span class="text-up-text-muted block text-[11px]">Tanggal:</span>
                            <span class="text-up-text">{{ $detailRetur->tanggal?->format('d/m/Y') }}</span>
                        </div>
                        <div>
                            <span class="text-up-text-muted block text-[11px]">Penyelesaian:</span>
                            <span class="font-bold text-emerald-600 dark:text-emerald-400 uppercase">{{ str_replace('_', ' ', $detailRetur->tipe_penyelesaian) }}</span>
                        </div>
                    </div>

                    <div class="space-y-1.5">
                        <label class="block font-semibold text-up-text-secondary uppercase tracking-wider text-[11px]">Rincian Barang yang Diretur</label>
                        <div class="rounded-xl border border-up-border divide-y divide-up-border-subtle overflow-hidden">
                            @foreach($detailRetur->items as $dItem)
                                <div class="p-3 space-y-1.5 bg-up-bg-surface">
                                    <div class="flex items-center justify-between gap-2">
                                        <div>
                                            <div class="font-bold text-up-text text-xs">{{ $dItem->produk?->nama ?? '-' }}</div>
                                            <div class="text-[11px] text-up-text-muted">
                                                Kondisi: <span class="{{ $dItem->kondisi_barang === 'rusak' ? 'text-up-red' : 'text-emerald-600 dark:text-emerald-400' }} font-bold">{{ strtoupper($dItem->kondisi_barang) }}</span> · SN: {{ !empty($dItem->nomor_seri) ? implode(', ', $dItem->nomor_seri) : '-' }} · Tipe: <span class="text-up-primary font-semibold">{{ strtoupper($dItem->tipe_penyelesaian ?? 'REFUND') }}</span>
                                            </div>
                                            @if($dItem->alasan)
                                                <div class="text-[11px] text-up-text-secondary italic mt-0.5">
                                                    "{{ $dItem->alasan }}"
                                                </div>
                                            @endif
                                        </div>
                                        <div class="text-right shrink-0">
                                            <div class="font-bold text-up-text">{{ (int) $dItem->jumlah }} unit</div>
                                            <div class="text-[11px] text-up-red font-mono">Rp {{ number_format($dItem->subtotal, 0, ',', '.') }}</div>
                                        </div>
                                    </div>

                                    @if(!empty($dItem->foto_bukti))
                                        <div class="flex flex-wrap gap-1.5 pt-1">
                                            @foreach($dItem->foto_bukti as $fPath)
                                                <a href="{{ asset('storage/' . $fPath) }}" target="_blank" class="block w-12 h-12 rounded-lg overflow-hidden border border-up-border bg-up-bg-muted hover:opacity-80" title="Lihat Foto Bukti">
                                                    <img src="{{ asset('storage/' . $fPath) }}" alt="Foto Bukti" class="w-full h-full object-cover" />
                                                </a>
                                            @endforeach
                                        </div>
                                    @endif
                                </div>
                            @endforeach
                        </div>
                    </div>

                    @if($detailRetur->tipe_penyelesaian === 'tukar_produk' && $detailRetur->tukarTransaksi)
                        <div class="p-3.5 rounded-xl bg-up-primary/10 border border-up-primary/25 space-y-1">
                            <span class="text-[11px] font-bold text-up-primary uppercase tracking-wider block">Faktur Tukar Produk Pengganti:</span>
                            <div class="font-mono font-bold text-up-text">{{ $detailRetur->tukarTransaksi->no_transaksi }}</div>
                            <div class="text-xs text-up-text-secondary">
                                Total Pengganti: Rp {{ number_format($detailRetur->tukarTransaksi->total_akhir, 0, ',', '.') }} · Selisih Bayar: <span class="font-bold text-emerald-600 dark:text-emerald-400">Rp {{ number_format($detailRetur->selisih_nominal, 0, ',', '.') }}</span>
                            </div>
                        </div>
                    @endif

                    <div class="p-3.5 rounded-xl bg-up-red/12 border border-up-red/25 flex items-center justify-between">
                        <span class="font-bold text-up-text">Total Nilai Retur:</span>
                        <span class="font-bold text-base text-up-red tabular-nums">Rp {{ number_format($detailRetur->jumlah, 0, ',', '.') }}</span>
                    </div>
                </div>

                <div class="px-5 py-3.5 border-t border-up-border bg-up-bg-surface flex gap-2 shrink-0">
                    <button
                        type="button"
                        wire:click="cetakStrukRetur({{ $detailRetur->id }})"
                        class="flex-1 min-h-[46px] rounded-xl bg-up-primary hover:bg-up-primary-dark text-white font-semibold text-xs cursor-pointer flex items-center justify-center gap-1.5"
                    >
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="1.75" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M17 17h2a2 2 0 002-2v-4a2 2 0 00-2-2H5a2 2 0 00-2 2v4a2 2 0 002 2h2m2 4h6a2 2 0 002-2v-4a2 2 0 00-2-2H9a2 2 0 00-2 2v4a2 2 0 002 2zm8-12V5a2 2 0 00-2-2H9a2 2 0 00-2 2v4h10z"/></svg>
                        <span>Cetak Struk Retur</span>
                    </button>
                    <button
                        type="button"
                        wire:click="tutupDetail"
                        class="min-h-[46px] px-5 rounded-xl bg-up-bg-muted hover:bg-up-border text-up-text font-semibold text-xs cursor-pointer flex items-center justify-center"
                    >
                        Tutup
                    </button>
                </div>
            </div>
        </div>
    @endif

    {{-- Modal Struk Thermal Reusable (Format Global ERP) --}}
    @include('partials.thermal-receipt-modal')

    {{-- Modal Riwayat Aktivitas Audit Trail --}}
    @include('partials.riwayat-modal')
</div>
