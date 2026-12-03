{{-- 1. Kartu KPI Utama (4 Metrik Utama) --}}
<div wire:key="widget-kpi-metrics"
     class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-3 sm:gap-4 transition-[opacity,transform] duration-200"
     x-show="layoutConfig?.kpi_metrics?.visible !== false"
     style="order: 1"
     :style="'order: ' + (widgetOrder.indexOf('kpi_metrics') + 1)"
     data-widget-key="kpi_metrics">

    {{-- KPI 1: Omzet Hari Ini --}}
    <div class="ui-v2 bg-up-bg-surface border border-up-border hover:border-up-border-strong rounded-2xl p-4 sm:p-5 flex flex-col justify-between min-w-0 transition-[border-color] duration-150">
        <div class="flex items-start justify-between gap-3">
            <div class="min-w-0 flex-1">
                <span class="text-xs font-semibold uppercase tracking-wider text-up-text-muted block truncate">Omzet Hari Ini</span>
                <p class="text-xl sm:text-2xl font-bold text-up-text tracking-tight tabular-nums font-mono mt-1.5 break-words">
                    Rp {{ number_format($omzetHariIni['cabang_aktif'] ?? 0, 0, ',', '.') }}
                </p>
            </div>
            <div class="w-10 h-10 rounded-xl bg-emerald-500/12 border border-emerald-500/25 flex items-center justify-center text-emerald-600 dark:text-emerald-400 shrink-0" aria-hidden="true">
                <svg class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M12 8c-1.657 0-3 .895-3 2s1.343 2 3 2 3 .895 3 2-1.343 2-3 2m0-8c1.11 0 2.08.402 2.599 1M12 8V7m0 1v8m0 0v1m0-1c-1.11 0-2.08-.402-2.599-1M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/>
                </svg>
            </div>
        </div>
        <div class="mt-4 pt-3 border-t border-up-border-subtle flex items-center justify-between gap-2 text-xs">
            <span class="text-up-text-muted truncate">Semua cabang:</span>
            <span class="font-semibold text-up-text-secondary tabular-nums font-mono shrink-0">
                Rp {{ number_format($omzetHariIni['semua_cabang'] ?? 0, 0, ',', '.') }}
            </span>
        </div>
    </div>

    {{-- KPI 2: Antrian Servis --}}
    @canany(['servis.view', 'servis.create'])
    <a href="/app/servis" class="ui-v2 bg-up-bg-surface border border-up-border hover:border-amber-500/40 rounded-2xl p-4 sm:p-5 flex flex-col justify-between min-w-0 transition-[border-color] duration-150 group">
    @else
    <div class="ui-v2 bg-up-bg-surface border border-up-border rounded-2xl p-4 sm:p-5 flex flex-col justify-between min-w-0">
    @endcanany
        <div class="flex items-start justify-between gap-3">
            <div class="min-w-0 flex-1">
                <span class="text-xs font-semibold uppercase tracking-wider text-up-text-muted block truncate">Antrian Servis</span>
                <p class="text-xl sm:text-2xl font-bold text-up-text tracking-tight tabular-nums font-mono mt-1.5">
                    {{ $antrianServis['total_aktif'] ?? 0 }}
                    <span class="text-xs font-sans font-normal text-up-text-secondary">unit</span>
                </p>
            </div>
            <div class="w-10 h-10 rounded-xl bg-amber-500/12 border border-amber-500/25 flex items-center justify-center text-amber-600 dark:text-amber-400 shrink-0" aria-hidden="true">
                <svg class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2m-3 7h3m-3 4h3m-6-4h.01M9 16h.01"/>
                </svg>
            </div>
        </div>
        <div class="mt-4 pt-3 border-t border-up-border-subtle flex items-center justify-between gap-2 text-xs">
            <span class="text-up-text-muted truncate">Selesai hari ini:</span>
            <span class="font-bold text-emerald-600 dark:text-emerald-400 tabular-nums font-mono shrink-0">{{ $antrianServis['selesai_hari_ini'] ?? 0 }} unit</span>
        </div>
    @canany(['servis.view', 'servis.create'])
    </a>
    @else
    </div>
    @endcanany

    {{-- KPI 3: Stok Kritis --}}
    @can('wms.view')
    <a href="/app/wms?tab=produk" class="ui-v2 bg-up-bg-surface border border-up-border hover:border-red-500/40 rounded-2xl p-4 sm:p-5 flex flex-col justify-between min-w-0 transition-[border-color] duration-150 group">
    @else
    <div class="ui-v2 bg-up-bg-surface border border-up-border rounded-2xl p-4 sm:p-5 flex flex-col justify-between min-w-0">
    @endcan
        <div class="flex items-start justify-between gap-3">
            <div class="min-w-0 flex-1">
                <span class="text-xs font-semibold uppercase tracking-wider text-up-text-muted block truncate">Stok Kritis</span>
                <p class="text-xl sm:text-2xl font-bold text-red-600 dark:text-red-400 tracking-tight tabular-nums font-mono mt-1.5">
                    {{ $stokKritis['total'] ?? 0 }}
                    <span class="text-xs font-sans font-normal text-up-text-secondary">SKU</span>
                </p>
            </div>
            <div class="w-10 h-10 rounded-xl bg-red-500/12 border border-red-500/25 flex items-center justify-center text-red-600 dark:text-red-400 shrink-0" aria-hidden="true">
                <svg class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z"/>
                </svg>
            </div>
        </div>
        <div class="mt-4 pt-3 border-t border-up-border-subtle flex items-center justify-between gap-2 text-xs">
            <span class="text-up-text-muted truncate">Di bawah minimum:</span>
            <span class="font-bold text-red-600 dark:text-red-400 shrink-0">Perlu PO</span>
        </div>
    @can('wms.view')
    </a>
    @else
    </div>
    @endcan

    {{-- KPI 4: Piutang Jatuh Tempo --}}
    <div class="ui-v2 bg-up-bg-surface border border-up-border hover:border-up-border-strong rounded-2xl p-4 sm:p-5 flex flex-col justify-between min-w-0 transition-[border-color] duration-150">
        <div class="flex items-start justify-between gap-3">
            <div class="min-w-0 flex-1">
                <span class="text-xs font-semibold uppercase tracking-wider text-up-text-muted block truncate">Piutang Jatuh Tempo</span>
                <p class="text-xl sm:text-2xl font-bold text-up-text tracking-tight tabular-nums font-mono mt-1.5 break-words">
                    Rp {{ number_format($piutangJatuhTempo['total_nominal'] ?? 0, 0, ',', '.') }}
                </p>
            </div>
            <div class="w-10 h-10 rounded-xl bg-up-accent/12 border border-up-accent/25 flex items-center justify-center text-up-accent shrink-0" aria-hidden="true">
                <svg class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z"/>
                </svg>
            </div>
        </div>
        <div class="mt-4 pt-3 border-t border-up-border-subtle flex items-center justify-between gap-2 text-xs">
            <span class="text-up-text-muted truncate">Total tagihan lewat:</span>
            <span class="font-bold text-up-accent tabular-nums font-mono shrink-0">{{ $piutangJatuhTempo['jumlah_invoice'] ?? 0 }} invoice</span>
        </div>
    </div>
</div>
