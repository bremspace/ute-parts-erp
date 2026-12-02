@php
    $tabPartial = match ($activeTab) {
        'mutasi_kas', 'mutasi-kas' => 'mutasi-kas',
        'pos', 'online', 'servis', 'pembelian', 'retur' => $activeTab,
        default => 'global',
    };
    $hasExtraFilter = $filterTanggal || ($filterTanggalPreset !== 'today') || $filterStatus || $filterMetode || $filterPlatform || $filterMetodePengiriman || $filterJenisRetur;
@endphp

<div class="ui-v2 max-w-7xl mx-auto p-4 sm:p-6 space-y-5">
    {{-- Header --}}
    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
        <div>
            <h1 class="text-xl sm:text-2xl font-bold text-up-text tracking-tight">Riwayat Transaksi</h1>
            <p class="text-xs sm:text-sm text-up-text-secondary mt-1">
                Pusat riwayat transaksi global, penjualan kasir POS, rekap servis gadget selesai, dan mutasi kas laci.
            </p>
        </div>
        <div class="flex flex-col sm:flex-row items-stretch sm:items-center gap-2 w-full sm:w-auto">
            @canany(['pos.view', 'pos.view-own', 'pos.create'])
                <a href="/app/pos" class="inline-flex items-center justify-center gap-2 px-4 py-2.5 rounded-xl bg-up-primary hover:bg-indigo-600 text-white text-xs font-semibold shadow-sm transition-colors active:scale-[0.98] min-h-[44px]">
                    <svg class="w-4 h-4 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.75" d="M9 7h6m0 10v-3m-3 3h.01M9 17h.01M9 14h.01M12 14h.01M15 11h.01M12 11h.01M9 11h.01M7 21h10a2 2 0 002-2V5a2 2 0 00-2-2H7a2 2 0 00-2 2v14a2 2 0 002 2z"></path></svg>
                    <span>Buka Kasir POS (F2)</span>
                </a>
            @endcanany
            @canany(['servis.view', 'servis.create'])
                <a href="/app/servis" class="inline-flex items-center justify-center gap-2 px-4 py-2.5 rounded-xl bg-up-bg-surface hover:bg-up-bg-muted text-up-text text-xs font-semibold border border-up-border transition-colors active:scale-[0.98] min-h-[44px]">
                    <svg class="w-4 h-4 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.75" d="M10.325 4.317c.426-1.756 2.924-1.756 3.35 0a1.724 1.724 0 002.573 1.066c1.543-.94 3.31.826 2.37 2.37a1.724 1.724 0 001.065 2.572c1.756.426 1.756 2.924 0 3.35a1.724 1.724 0 00-1.066 2.573c.94 1.543-.826 3.31-2.37 2.37a1.724 1.724 0 00-2.572 1.065c-.426 1.756-2.924 1.756-3.35 0a1.724 1.724 0 00-2.573-1.066c-1.543.94-3.31-.826-2.37-2.37a1.724 1.724 0 00-1.065-2.572c-1.756-.426-1.756-2.924 0-3.35a1.724 1.724 0 001.066-2.573c-.94-1.543.826-3.31 2.37-2.37.996.608 2.296.07 2.572-1.065z"></path></svg>
                    <span>Kanban Servis</span>
                </a>
            @endcanany
        </div>
    </div>

    {{-- Summary KPI Strip (Snap horizontal on mobile, 6-col grid on desktop) --}}
    <div class="flex items-stretch gap-3 overflow-x-auto scrollbar-none py-1 sm:grid sm:grid-cols-2 lg:grid-cols-6 -mx-4 px-4 sm:mx-0 sm:px-0 flex-nowrap snap-x snap-mandatory">
        <div class="w-[175px] min-w-[175px] sm:w-auto sm:min-w-0 flex-shrink-0 p-4 rounded-2xl bg-up-bg-surface border border-up-border shadow-sm snap-start">
            <div class="flex items-center justify-between text-xs text-up-text-muted font-medium">
                <span>Penjualan POS</span>
                <span class="px-1.5 py-0.5 rounded bg-up-bg-muted text-up-text-secondary text-[11px] font-mono">{{ $ringkasan['count_penjualan_pos'] }} Trx</span>
            </div>
            <p class="text-lg sm:text-xl font-bold text-up-text tabular-nums mt-1.5">
                Rp {{ number_format($ringkasan['total_penjualan_pos'], 0, ',', '.') }}
            </p>
        </div>
        <div class="w-[175px] min-w-[175px] sm:w-auto sm:min-w-0 flex-shrink-0 p-4 rounded-2xl bg-up-bg-surface border border-up-border shadow-sm snap-start">
            <div class="flex items-center justify-between text-xs text-up-text-muted font-medium">
                <span>Pesanan Online</span>
                <span class="px-1.5 py-0.5 rounded bg-indigo-500/12 text-indigo-700 dark:text-indigo-300 text-[11px] font-mono">{{ $ringkasan['count_pesanan_online'] }} Trx</span>
            </div>
            <p class="text-lg sm:text-xl font-bold text-indigo-600 dark:text-indigo-400 tabular-nums mt-1.5">
                Rp {{ number_format($ringkasan['total_pesanan_online'], 0, ',', '.') }}
            </p>
        </div>
        <div class="w-[175px] min-w-[175px] sm:w-auto sm:min-w-0 flex-shrink-0 p-4 rounded-2xl bg-up-bg-surface border border-up-border shadow-sm snap-start">
            <div class="flex items-center justify-between text-xs text-up-text-muted font-medium">
                <span>Servis Lunas</span>
                <span class="px-1.5 py-0.5 rounded bg-teal-500/12 text-teal-700 dark:text-teal-300 text-[11px] font-mono">{{ $ringkasan['count_servis_selesai'] }} Unit</span>
            </div>
            <p class="text-lg sm:text-xl font-bold text-teal-600 dark:text-teal-400 tabular-nums mt-1.5">
                Rp {{ number_format($ringkasan['total_servis_selesai'], 0, ',', '.') }}
            </p>
        </div>
        <div class="w-[175px] min-w-[175px] sm:w-auto sm:min-w-0 flex-shrink-0 p-4 rounded-2xl bg-up-bg-surface border border-up-border shadow-sm snap-start">
            <div class="flex items-center justify-between text-xs text-up-text-muted font-medium">
                <span>Total Retur</span>
                <span class="px-1.5 py-0.5 rounded bg-amber-500/12 text-amber-700 dark:text-amber-300 text-[11px] font-mono">{{ $ringkasan['count_retur'] ?? 0 }} Trx</span>
            </div>
            <p class="text-lg sm:text-xl font-bold text-amber-600 dark:text-amber-300 tabular-nums mt-1.5">
                Rp {{ number_format($ringkasan['total_retur'] ?? 0, 0, ',', '.') }}
            </p>
        </div>
        <div class="w-[175px] min-w-[175px] sm:w-auto sm:min-w-0 flex-shrink-0 p-4 rounded-2xl bg-up-bg-surface border border-up-border shadow-sm snap-start">
            <div class="flex items-center justify-between text-xs text-up-text-muted font-medium">
                <span>Mutasi Kas Laci</span>
                <span class="text-[11px] text-up-text-muted">In / Out</span>
            </div>
            <div class="flex items-center gap-1.5 mt-2 flex-wrap">
                <span class="text-xs font-bold text-emerald-600 dark:text-emerald-400 tabular-nums">+{{ number_format($ringkasan['total_mutasi_masuk'], 0, ',', '.') }}</span>
                <span class="text-up-text-muted">/</span>
                <span class="text-xs font-bold text-amber-600 dark:text-amber-300 tabular-nums">-{{ number_format($ringkasan['total_mutasi_keluar'], 0, ',', '.') }}</span>
            </div>
        </div>
        <div class="w-[175px] min-w-[175px] sm:w-auto sm:min-w-0 flex-shrink-0 p-4 rounded-2xl bg-up-bg-surface border border-up-border shadow-sm snap-start">
            <div class="flex items-center justify-between text-xs text-up-text-muted font-medium">
                <span>Total Arus Bersih</span>
                <span class="px-1.5 py-0.5 rounded bg-emerald-500/12 text-emerald-700 dark:text-emerald-400 text-[11px] font-bold">Net</span>
            </div>
            <p class="text-lg sm:text-xl font-bold {{ $ringkasan['total_kas_bersih'] >= 0 ? 'text-emerald-600 dark:text-emerald-400' : 'text-rose-600 dark:text-rose-400' }} tabular-nums mt-1.5">
                Rp {{ number_format($ringkasan['total_kas_bersih'], 0, ',', '.') }}
            </p>
        </div>
    </div>

    {{-- Tab Navigation --}}
    <div class="flex items-center gap-2 border-b border-up-border pb-2.5 overflow-x-auto scrollbar-none flex-nowrap -mx-4 px-4 sm:mx-0 sm:px-0 snap-x snap-mandatory">
        <a
            href="{{ url('/app/pos/riwayat/global') }}"
            wire:click.prevent="switchTab('global')"
            class="px-4 py-2.5 rounded-xl text-xs font-bold transition-[background-color,color,transform] duration-150 active:scale-[0.98] cursor-pointer flex items-center gap-2 whitespace-nowrap flex-shrink-0 min-h-[44px] snap-start {{ $activeTab === 'global' ? 'bg-up-primary text-white shadow-sm' : 'text-up-text-secondary hover:text-up-text hover:bg-up-bg-muted' }}"
        >
            <svg class="w-4 h-4 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.75" d="M3.055 11H5a2 2 0 012 2v1a2 2 0 002 2 2 2 0 012 2v2.945M8 3.935V5.5A2.5 2.5 0 0010.5 8h.5a2 2 0 012 2 2 2 0 104 0 2 2 0 012-2h1.064M15 20.488V18a2 2 0 012-2h3.064M21 12a9 9 0 11-18 0 9 9 0 0118 0z"></path></svg>
            <span>Semua Transaksi (Global)</span>
        </a>
        <a
            href="{{ url('/app/pos/riwayat/pos') }}"
            wire:click.prevent="switchTab('pos')"
            class="px-4 py-2.5 rounded-xl text-xs font-bold transition-[background-color,color,transform] duration-150 active:scale-[0.98] cursor-pointer flex items-center gap-2 whitespace-nowrap flex-shrink-0 min-h-[44px] snap-start {{ $activeTab === 'pos' ? 'bg-up-primary text-white shadow-sm' : 'text-up-text-secondary hover:text-up-text hover:bg-up-bg-muted' }}"
        >
            <svg class="w-4 h-4 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.75" d="M9 7h6m0 10v-3m-3 3h.01M9 17h.01M9 14h.01M12 14h.01M15 11h.01M12 11h.01M9 11h.01M7 21h10a2 2 0 002-2V5a2 2 0 00-2-2H7a2 2 0 00-2 2v14a2 2 0 002 2z"></path></svg>
            <span>Penjualan Kasir POS</span>
        </a>
        <a
            href="{{ url('/app/pos/riwayat/online') }}"
            wire:click.prevent="switchTab('online')"
            class="px-4 py-2.5 rounded-xl text-xs font-bold transition-[background-color,color,transform] duration-150 active:scale-[0.98] cursor-pointer flex items-center gap-2 whitespace-nowrap flex-shrink-0 min-h-[44px] snap-start {{ $activeTab === 'online' ? 'bg-indigo-600 text-white shadow-sm' : 'text-up-text-secondary hover:text-up-text hover:bg-up-bg-muted' }}"
        >
            <svg class="w-4 h-4 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.75" d="M16 11V7a4 4 0 00-8 0v4M5 9h14l1 12H4L5 9z"/></svg>
            <span>Pesanan Online (Web & Omni)</span>
        </a>
        <a
            href="{{ url('/app/pos/riwayat/servis') }}"
            wire:click.prevent="switchTab('servis')"
            class="px-4 py-2.5 rounded-xl text-xs font-bold transition-[background-color,color,transform] duration-150 active:scale-[0.98] cursor-pointer flex items-center gap-2 whitespace-nowrap flex-shrink-0 min-h-[44px] snap-start {{ $activeTab === 'servis' ? 'bg-teal-600 text-white shadow-sm' : 'text-up-text-secondary hover:text-up-text hover:bg-up-bg-muted' }}"
        >
            <svg class="w-4 h-4 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.75" d="M10.325 4.317c.426-1.756 2.924-1.756 3.35 0a1.724 1.724 0 002.573 1.066c1.543-.94 3.31.826 2.37 2.37a1.724 1.724 0 001.065 2.572c1.756.426 1.756 2.924 0 3.35a1.724 1.724 0 00-1.066 2.573c.94 1.543-.826 3.31-2.37 2.37a1.724 1.724 0 00-2.572 1.065c-.426 1.756-2.924 1.756-3.35 0a1.724 1.724 0 00-2.573-1.066c-1.543.94-3.31-.826-2.37-2.37a1.724 1.724 0 00-1.065-2.572c-1.756-.426-1.756-2.924 0-3.35a1.724 1.724 0 001.066-2.573c-.94-1.543.826-3.31 2.37-2.37.996.608 2.296.07 2.572-1.065z"></path></svg>
            <span>Rekap Servis Selesai & Lunas</span>
        </a>
        <a
            href="{{ url('/app/pos/riwayat/pembelian') }}"
            wire:click.prevent="switchTab('pembelian')"
            class="px-4 py-2.5 rounded-xl text-xs font-bold transition-[background-color,color,transform] duration-150 active:scale-[0.98] cursor-pointer flex items-center gap-2 whitespace-nowrap flex-shrink-0 min-h-[44px] snap-start {{ $activeTab === 'pembelian' ? 'bg-sky-600 text-white shadow-sm' : 'text-up-text-secondary hover:text-up-text hover:bg-up-bg-muted' }}"
        >
            <svg class="w-4 h-4 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.75" d="M20 7l-8-4-8 4m16 0l-8 4m8-4v10l-8 4m0-10L4 7m8 4v10M4 7v10l8 4"/></svg>
            <span>Pembelian (PO)</span>
        </a>
        <a
            href="{{ url('/app/pos/riwayat/retur') }}"
            wire:click.prevent="switchTab('retur')"
            class="px-4 py-2.5 rounded-xl text-xs font-bold transition-[background-color,color,transform] duration-150 active:scale-[0.98] cursor-pointer flex items-center gap-2 whitespace-nowrap flex-shrink-0 min-h-[44px] snap-start {{ $activeTab === 'retur' ? 'bg-amber-600 text-white shadow-sm' : 'text-up-text-secondary hover:text-up-text hover:bg-up-bg-muted' }}"
        >
            <svg class="w-4 h-4 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.75" d="M3 10h10a8 8 0 018 8v2M3 10l6 6m-6-6l6-6"/></svg>
            <span>Histori Retur Transaksi</span>
        </a>
        <a
            href="{{ url('/app/pos/riwayat/mutasi_kas') }}"
            wire:click.prevent="switchTab('mutasi_kas')"
            class="px-4 py-2.5 rounded-xl text-xs font-bold transition-[background-color,color,transform] duration-150 active:scale-[0.98] cursor-pointer flex items-center gap-2 whitespace-nowrap flex-shrink-0 min-h-[44px] snap-start {{ $activeTab === 'mutasi_kas' ? 'bg-amber-700 text-white shadow-sm' : 'text-up-text-secondary hover:text-up-text hover:bg-up-bg-muted' }}"
        >
            <svg class="w-4 h-4 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.75" d="M12 8c-1.657 0-3 .895-3 2s1.343 2 3 2 3 .895 3 2-1.343 2-3 2m0-8c1.11 0 2.08.402 2.599 1M12 8V7m0 1v8m0 0v1m0-1c-1.11 0-2.08-.402-2.599-1M21 12a9 9 0 11-18 0 9 9 0 0118 0z"></path></svg>
            <span>Mutasi Kas Laci (In / Out)</span>
        </a>
    </div>

    {{-- Filter Bar --}}
    <div x-data="{ openFilter: false }" class="space-y-2">
        <div class="flex items-center gap-2">
            <div class="relative flex-1">
                <input
                    type="text"
                    wire:model.live.debounce.300ms="search"
                    placeholder="Cari no transaksi / no tiket / nama / keterangan..."
                    class="ui-input-native w-full px-3.5 pr-11 py-2.5 rounded-xl bg-up-bg-input text-base sm:text-xs font-medium text-up-text border border-up-border min-h-[44px] focus:ring-2 focus:ring-up-primary/40 focus:outline-none"
                />
                @if($search)
                    <button
                        type="button"
                        wire:click="$set('search', '')"
                        class="absolute right-1 top-1/2 -translate-y-1/2 min-w-[40px] min-h-[40px] flex items-center justify-center text-up-text-muted hover:text-up-text cursor-pointer rounded-lg"
                        title="Hapus pencarian"
                        aria-label="Hapus pencarian"
                    >
                        <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.75" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12"/></svg>
                    </button>
                @endif
            </div>
            <button
                type="button"
                @click="openFilter = !openFilter"
                class="sm:hidden px-3.5 py-2.5 rounded-xl border text-xs font-bold flex items-center justify-center gap-1.5 transition-colors cursor-pointer min-h-[44px] shrink-0"
                :class="openFilter || {{ $hasExtraFilter ? 'true' : 'false' }} ? 'bg-up-primary text-white border-up-primary' : 'bg-up-bg-surface border-up-border text-up-text-secondary hover:bg-up-bg-muted'"
                aria-label="Filter"
            >
                <svg class="w-4 h-4 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.75" d="M3 4a1 1 0 011-1h16a1 1 0 011 1v2.586a1 1 0 01-.293.707l-6.414 6.414a1 1 0 00-.293.707V17l-4 4v-6.586a1 1 0 00-.293-.707L3.293 7.293A1 1 0 013 6.586V4z"/></svg>
                <span>Filter</span>
                @if($hasExtraFilter)
                    <span class="w-2 h-2 rounded-full bg-amber-300"></span>
                @endif
            </button>
        </div>

        <div :class="openFilter ? 'flex' : 'hidden sm:flex'" class="flex-wrap items-center gap-2 pt-1 sm:pt-0">
            <div class="w-full sm:w-auto">
                <select wire:model.live="filterTanggalPreset" class="ui-input-native w-full sm:w-auto px-3 py-2.5 rounded-xl bg-up-bg-input text-base sm:text-xs font-semibold text-up-text border border-up-border cursor-pointer min-h-[44px]" aria-label="Preset Periode Tanggal">
                    <option value="today">Hari Ini</option>
                    <option value="yesterday">Kemarin</option>
                    <option value="this_week">Minggu Ini</option>
                    <option value="this_month">Bulan Ini</option>
                    <option value="custom">Rentang Kustom</option>
                </select>
            </div>

            @if($filterTanggalPreset === 'custom')
                <div class="w-full sm:w-auto flex items-center gap-1.5">
                    <input type="date" wire:model.live.debounce.300ms="filterTanggalDari" class="ui-input-native w-full sm:w-auto px-3 py-2.5 rounded-xl bg-up-bg-input text-base sm:text-xs font-semibold text-up-text border border-up-border cursor-pointer min-h-[44px] focus:ring-2 focus:ring-up-primary/40 focus:outline-none" title="Tanggal Dari" aria-label="Tanggal Dari" />
                    <span class="text-up-text-muted text-xs px-1">s/d</span>
                    <input type="date" wire:model.live.debounce.300ms="filterTanggalSampai" class="ui-input-native w-full sm:w-auto px-3 py-2.5 rounded-xl bg-up-bg-input text-base sm:text-xs font-semibold text-up-text border border-up-border cursor-pointer min-h-[44px] focus:ring-2 focus:ring-up-primary/40 focus:outline-none" title="Tanggal Sampai" aria-label="Tanggal Sampai" />
                </div>
            @endif

            @if($activeTab === 'global')
                <div class="w-full sm:w-auto">
                    <select wire:model.live="filterStatus" class="ui-input-native w-full sm:w-auto px-3 py-2.5 rounded-xl bg-up-bg-input text-base sm:text-xs font-semibold text-up-text border border-up-border cursor-pointer min-h-[44px]" aria-label="Filter Jenis Transaksi">
                        <option value="">Semua Jenis Transaksi</option>
                        <option value="pos">Penjualan Kasir POS</option>
                        <option value="online">Pesanan Online (Web & Omni)</option>
                        <option value="servis">Pelunasan Servis Gadget</option>
                        <option value="retur">Retur Penjualan</option>
                        <option value="retur_pembelian">Retur Pembelian (Supplier)</option>
                        <option value="pembelian">Pembelian (PO)</option>
                        <option value="void">Riwayat Void (Batal)</option>
                        <option value="mutasi_masuk">Kas Masuk (Laci)</option>
                        <option value="mutasi_keluar">Kas Keluar (Laci)</option>
                    </select>
                </div>
                <div class="w-full sm:w-auto">
                    <select wire:model.live="filterMetode" class="ui-input-native w-full sm:w-auto px-3 py-2.5 rounded-xl bg-up-bg-input text-base sm:text-xs font-semibold text-up-text border border-up-border cursor-pointer min-h-[44px]" aria-label="Filter Metode Bayar">
                        <option value="">Semua Metode Bayar</option>
                        <option value="tunai">Tunai</option>
                        <option value="transfer">Transfer Bank</option>
                        <option value="qris">QRIS</option>
                        <option value="split">Split</option>
                        <option value="piutang">Piutang / Kasbon</option>
                    </select>
                </div>
            @elseif($activeTab === 'pos')
                <div class="w-full sm:w-auto">
                    <select wire:model.live="filterMetode" class="ui-input-native w-full sm:w-auto px-3 py-2.5 rounded-xl bg-up-bg-input text-base sm:text-xs font-semibold text-up-text border border-up-border cursor-pointer min-h-[44px]" aria-label="Filter Metode Bayar">
                        <option value="">Semua Metode</option>
                        <option value="tunai">Tunai</option>
                        <option value="transfer">Transfer Bank</option>
                        <option value="qris">QRIS</option>
                        <option value="split">Split</option>
                        <option value="piutang">Piutang / Kasbon</option>
                    </select>
                </div>
                <div class="w-full sm:w-auto">
                    <select wire:model.live="filterStatus" class="ui-input-native w-full sm:w-auto px-3 py-2.5 rounded-xl bg-up-bg-input text-base sm:text-xs font-semibold text-up-text border border-up-border cursor-pointer min-h-[44px]" aria-label="Filter Status POS">
                        <option value="">Semua Status</option>
                        <option value="selesai">Selesai</option>
                        <option value="void">Void (Dibatalkan)</option>
                        <option value="retur">Terkait Retur</option>
                        <option value="dibatalkan">Dibatalkan</option>
                    </select>
                </div>
            @elseif($activeTab === 'online')
                <div class="w-full sm:w-auto">
                    <select wire:model.live="filterPlatform" class="ui-input-native w-full sm:w-auto px-3 py-2.5 rounded-xl bg-up-bg-input text-base sm:text-xs font-semibold text-up-text border border-up-border cursor-pointer min-h-[44px]" aria-label="Filter Platform">
                        <option value="">Semua Platform</option>
                        <option value="marketplace">Web Store Ute</option>
                        <option value="shopee">Shopee</option>
                        <option value="tokopedia">Tokopedia</option>
                    </select>
                </div>
                <div class="w-full sm:w-auto">
                    <select wire:model.live="filterStatus" class="ui-input-native w-full sm:w-auto px-3 py-2.5 rounded-xl bg-up-bg-input text-base sm:text-xs font-semibold text-up-text border border-up-border cursor-pointer min-h-[44px]" aria-label="Filter Status Order">
                        <option value="">Semua Status Order</option>
                        <option value="menunggu_pembayaran">Menunggu Bayar</option>
                        <option value="lunas">Lunas</option>
                        <option value="diproses">Diproses</option>
                        <option value="dikirim">Dikirim</option>
                        <option value="siap_diambil">Siap Diambil (Pickup)</option>
                        <option value="selesai">Selesai</option>
                        <option value="kadaluarsa">Kadaluarsa</option>
                        <option value="batal">Batal</option>
                    </select>
                </div>
                <div class="w-full sm:w-auto">
                    <select wire:model.live="filterMetodePengiriman" class="ui-input-native w-full sm:w-auto px-3 py-2.5 rounded-xl bg-up-bg-input text-base sm:text-xs font-semibold text-up-text border border-up-border cursor-pointer min-h-[44px]" aria-label="Filter Pengiriman">
                        <option value="">Semua Pengiriman</option>
                        <option value="pickup">Ambil di Toko (Pickup)</option>
                        <option value="kurir">Kurir Ekspedisi</option>
                    </select>
                </div>
                <div class="w-full sm:w-auto">
                    <select wire:model.live="filterMetode" class="ui-input-native w-full sm:w-auto px-3 py-2.5 rounded-xl bg-up-bg-input text-base sm:text-xs font-semibold text-up-text border border-up-border cursor-pointer min-h-[44px]" aria-label="Filter Metode Pembayaran Online">
                        <option value="">Semua Metode</option>
                        <option value="duitku">Duitku</option>
                        <option value="transfer">Transfer Bank</option>
                        <option value="qris">QRIS</option>
                        <option value="tunai">Tunai</option>
                    </select>
                </div>
                <div class="w-full sm:w-auto">
                    <button
                        type="button"
                        wire:click="sinkronkanSemuaOnline"
                        wire:loading.attr="disabled"
                        class="w-full sm:w-auto px-3.5 py-2.5 rounded-xl bg-indigo-500/12 hover:bg-indigo-500/20 text-indigo-700 dark:text-indigo-300 border border-indigo-500/30 text-xs font-bold transition-colors flex items-center justify-center gap-1.5 min-h-[44px] cursor-pointer"
                        title="Sinkronkan status transaksi online Duitku & Omnichannel"
                    >
                        <span wire:loading.remove wire:target="sinkronkanSemuaOnline" class="inline-flex items-center gap-1.5">
                            <svg class="w-4 h-4 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.75" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M4 4v5h.582m15.356 2A8.001 8.001 0 004.582 9m0 0H9m11 11v-5h-.581m0 0a8.003 8.003 0 01-15.357-2m15.357 2H15"/></svg>
                            <span>Sync Online</span>
                        </span>
                        <span wire:loading wire:target="sinkronkanSemuaOnline" class="inline-flex items-center gap-1.5">
                            <svg class="animate-spin h-3.5 w-3.5" viewBox="0 0 24 24" aria-hidden="true"><circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4" fill="none"></circle><path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8v8H4z"></path></svg>
                            <span>Sinkronisasi...</span>
                        </span>
                    </button>
                </div>
            @elseif($activeTab === 'servis')
                <div class="w-full sm:w-auto">
                    <select wire:model.live="filterStatus" class="ui-input-native w-full sm:w-auto px-3 py-2.5 rounded-xl bg-up-bg-input text-base sm:text-xs font-semibold text-up-text border border-up-border cursor-pointer min-h-[44px]" aria-label="Filter Status Servis">
                        <option value="">Selesai & Lunas (Rekap Penuh)</option>
                        <option value="selesai">Selesai (Siap Diambil)</option>
                        <option value="diambil">Selesai (Sudah Diambil)</option>
                        <option value="lunas">Sudah Lunas</option>
                        <option value="belum_lunas">Selesai Belum Lunas</option>
                        <option value="semua">Semua Status Tiket</option>
                    </select>
                </div>
                <div class="w-full sm:w-auto">
                    <select wire:model.live="filterMetode" class="ui-input-native w-full sm:w-auto px-3 py-2.5 rounded-xl bg-up-bg-input text-base sm:text-xs font-semibold text-up-text border border-up-border cursor-pointer min-h-[44px]" aria-label="Filter Metode Pembayaran Servis">
                        <option value="">Semua Metode</option>
                        <option value="tunai">Tunai</option>
                        <option value="transfer">Transfer Bank</option>
                        <option value="qris">QRIS</option>
                        <option value="split">Split</option>
                    </select>
                </div>
            @elseif($activeTab === 'pembelian')
                <div class="w-full sm:w-auto">
                    <select wire:model.live="filterStatus" class="ui-input-native w-full sm:w-auto px-3 py-2.5 rounded-xl bg-up-bg-input text-base sm:text-xs font-semibold text-up-text border border-up-border cursor-pointer min-h-[44px]" aria-label="Filter Status PO">
                        <option value="">Semua Status PO</option>
                        <option value="diterima">Diterima</option>
                        <option value="draft">Draft</option>
                        <option value="diajukan">Diajukan</option>
                        <option value="disetujui">Disetujui</option>
                        <option value="dibatalkan">Dibatalkan</option>
                        <option value="bisa_retur">Bisa Diretur</option>
                    </select>
                </div>
                <div class="w-full sm:w-auto">
                    <select wire:model.live="filterMetode" class="ui-input-native w-full sm:w-auto px-3 py-2.5 rounded-xl bg-up-bg-input text-base sm:text-xs font-semibold text-up-text border border-up-border cursor-pointer min-h-[44px]" aria-label="Filter Metode PO">
                        <option value="">Semua Metode</option>
                        <option value="tunai">Tunai</option>
                        <option value="transfer">Transfer</option>
                        <option value="utang">Utang</option>
                    </select>
                </div>
            @elseif($activeTab === 'retur')
                <div class="w-full sm:w-auto">
                    <select wire:model.live="filterJenisRetur" class="ui-input-native w-full sm:w-auto px-3 py-2.5 rounded-xl bg-up-bg-input text-base sm:text-xs font-semibold text-up-text border border-up-border cursor-pointer min-h-[44px]" aria-label="Filter Jenis Retur">
                        <option value="">Semua Jenis Retur</option>
                        <option value="penjualan">Retur Penjualan (Konsumen)</option>
                        <option value="pembelian">Retur Pembelian (Supplier)</option>
                    </select>
                </div>
                <div class="w-full sm:w-auto">
                    <select wire:model.live="filterStatus" class="ui-input-native w-full sm:w-auto px-3 py-2.5 rounded-xl bg-up-bg-input text-base sm:text-xs font-semibold text-up-text border border-up-border cursor-pointer min-h-[44px]" aria-label="Filter Status Retur">
                        <option value="">Semua Status</option>
                        <option value="selesai">Selesai</option>
                        <option value="draft">Draft</option>
                        <option value="menunggu">Menunggu</option>
                        <option value="disetujui">Disetujui</option>
                    </select>
                </div>
            @elseif($activeTab === 'mutasi_kas')
                <div class="w-full sm:w-auto">
                    <select wire:model.live="filterStatus" class="ui-input-native w-full sm:w-auto px-3 py-2.5 rounded-xl bg-up-bg-input text-base sm:text-xs font-semibold text-up-text border border-up-border cursor-pointer min-h-[44px]" aria-label="Filter Mutasi Kas">
                        <option value="">Semua Jenis Mutasi</option>
                        <option value="keluar">Pengeluaran (Kas Keluar)</option>
                        <option value="masuk">Pemasukan (Kas Masuk)</option>
                    </select>
                </div>
            @endif

            <button
                type="button"
                wire:click="resetFilter"
                class="w-full sm:w-auto px-4 py-2.5 rounded-xl bg-up-bg-surface hover:bg-up-bg-muted border border-up-border text-up-text-secondary hover:text-up-text text-xs font-semibold cursor-pointer transition-colors text-center min-h-[44px] flex items-center justify-center"
            >
                Reset Filter
            </button>
        </div>
    </div>

    {{-- Content Panel --}}
    <div
        x-data="{ view: localStorage.getItem('pos-riwayat-view') || 'list', isDesktop: window.innerWidth >= 768 }"
        x-init="$watch('view', value => localStorage.setItem('pos-riwayat-view', value)); window.addEventListener('resize', () => isDesktop = window.innerWidth >= 768)"
        class="bg-up-bg-surface rounded-2xl border border-up-border overflow-hidden shadow-sm"
    >
        {{-- Unified Panel Header with View Mode Switcher --}}
        <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3 px-4 py-3 border-b border-up-border bg-up-bg-muted/40">
            <div class="flex items-center gap-2 flex-wrap">
                <span class="w-2.5 h-2.5 rounded-full {{ $activeTab === 'global' || $activeTab === 'pos' ? 'bg-up-primary' : ($activeTab === 'online' ? 'bg-indigo-500' : ($activeTab === 'servis' ? 'bg-teal-500' : ($activeTab === 'pembelian' ? 'bg-sky-500' : 'bg-amber-500'))) }}"></span>
                <h2 class="text-xs font-bold text-up-text tracking-wide uppercase">
                    @if($activeTab === 'global') Riwayat Semua Transaksi
                    @elseif($activeTab === 'pos') Penjualan Kasir POS
                    @elseif($activeTab === 'online') Pesanan Online & Omnichannel
                    @elseif($activeTab === 'servis') Rekap Servis Selesai & Lunas
                    @elseif($activeTab === 'pembelian') Pembelian (Purchase Order)
                    @elseif($activeTab === 'retur') Histori Retur Transaksi
                    @elseif($activeTab === 'mutasi_kas') Mutasi Kas Laci
                    @endif
                </h2>
                @if($dataList)
                    <span class="text-[11px] text-up-text-muted font-medium">({{ $dataList->total() }} data)</span>
                @endif
            </div>
            <div class="flex items-center justify-between sm:justify-end gap-3">
                <p class="text-[11px] text-up-text-muted hidden lg:block">Aksi transaksi selalu tersedia pada setiap tampilan.</p>
                <div class="inline-flex rounded-xl border border-up-border bg-up-bg-input p-1" role="group" aria-label="Pilih tampilan riwayat">
                    <button
                        type="button"
                        @click="view = 'list'"
                        :class="view === 'list' ? 'bg-up-primary text-white shadow-sm' : 'text-up-text-secondary hover:text-up-text'"
                        class="min-h-[36px] rounded-lg px-3 text-[11px] font-bold transition-colors active:scale-[0.97] flex items-center gap-1.5 cursor-pointer"
                        title="Tampilan Tabel / Daftar"
                    >
                        <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.75" d="M4 6h16M4 12h16M4 18h16"></path></svg>
                        <span>Daftar</span>
                    </button>
                    <button
                        type="button"
                        @click="view = 'grid'"
                        :class="view === 'grid' ? 'bg-up-primary text-white shadow-sm' : 'text-up-text-secondary hover:text-up-text'"
                        class="min-h-[36px] rounded-lg px-3 text-[11px] font-bold transition-colors active:scale-[0.97] flex items-center gap-1.5 cursor-pointer"
                        title="Tampilan Kartu / Grid"
                    >
                        <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.75" d="M4 6a2 2 0 012-2h2a2 2 0 012 2v2a2 2 0 01-2 2H6a2 2 0 01-2-2V6zM14 6a2 2 0 012-2h2a2 2 0 012 2v2a2 2 0 01-2 2h-2a2 2 0 01-2-2V6zM4 16a2 2 0 012-2h2a2 2 0 012 2v2a2 2 0 01-2 2H6a2 2 0 01-2-2v-2zM14 16a2 2 0 012-2h2a2 2 0 012 2v2a2 2 0 01-2 2h-2a2 2 0 01-2-2v-2z"></path></svg>
                        <span>Kartu</span>
                    </button>
                </div>
            </div>
        </div>

        @include('modules.pos.livewire.partials.riwayat-tabs.' . $tabPartial)

        @if($dataList)
            <div class="p-4 border-t border-up-border">
                {{ $dataList->links() }}
            </div>
        @endif
    </div>

    @include('modules.pos.livewire.modals.riwayat-detail-modal')

    {{-- Modal Struk Thermal Reusable (58mm / 80mm) --}}
    @include('partials.thermal-receipt-modal')

    @include('modules.pos.livewire.modals.riwayat-retur-pembelian-modal')

    {{-- Modal Void Transaksi --}}
    @include('modules.pos.livewire.modals.void-transaksi-modal')

    {{-- Audit Log Modal Include --}}
    @include('partials.riwayat-modal')

    <script nonce="{{ request()->attributes->get('csp_nonce') }}">
        document.addEventListener('livewire:initialized', () => {
            Livewire.on('tab-changed', (event) => {
                if (event.url && window.location.href !== event.url) {
                    window.history.pushState(null, '', event.url);
                }
            });

            window.addEventListener('popstate', () => {
                const parts = window.location.pathname.split('/');
                const last = parts[parts.length - 1];
                if (last && @this) {
                    @this.call('switchTab', last);
                }
            });
        });
    </script>
</div>
