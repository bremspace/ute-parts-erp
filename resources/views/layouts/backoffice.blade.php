<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}" data-theme="dark" class="dark">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, viewport-fit=cover, interactive-widget=resizes-content">
    <meta name="csrf-token" content="{{ csrf_token() }}">

    <!-- [T-32] Tema: flag zona + status staf untuk themeManager -->
    <script nonce="{{ request()->attributes->get('csp_nonce') }}">
        window.UTE_ZONE = 'backoffice';
        window.UTE_AUTHED = {!! auth()->check() ? 'true' : 'false' !!};
        window.UTE_THEME = {!! json_encode(auth()->user()?->theme_preference) !!};
        window.UTE_PALETTE = {!! json_encode(auth()->user()?->color_palette ?? 'default') !!};
        window.UTE_SOUND_CONFIG = {!! json_encode([
            'enabled' => auth()->check()
                ? (bool) \App\Models\UserPreference::getPref(auth()->id(), 'notification_sound_enabled', true)
                : true,
            'preset' => auth()->check()
                ? (\App\Models\UserPreference::getPref(auth()->id(), 'notification_sound_preset', 'chime') ?: 'chime')
                : 'chime',
            'events' => auth()->check()
                ? (\App\Models\UserPreference::getPref(auth()->id(), 'notification_sound_events', []) ?: [])
                : [],
        ]) !!};
    </script>
    <script nonce="{{ request()->attributes->get('csp_nonce') }}">
        // [T-32] Bootstrap tema & ukuran font — terapkan sebelum cat pertama untuk mencegah FOUC
        (function () {
            var pref = null;
            try { pref = localStorage.getItem('ute-theme'); } catch (e) {}
            if (!pref) pref = window.UTE_THEME;
            if (!pref) pref = window.UTE_ZONE === 'marketplace' ? 'light' : 'dark';
            var dark = pref === 'dark' || (pref === 'auto' && window.matchMedia('(prefers-color-scheme: dark)').matches);
            var root = document.documentElement;
            root.dataset.theme = dark ? 'dark' : 'light';
            root.classList.toggle('dark', dark);

            var pal = null;
            try { pal = localStorage.getItem('ute-palette'); } catch (e) {}
            if (!pal) pal = window.UTE_PALETTE;
            if (!pal) pal = 'default';
            root.dataset.palette = pal;

            var size = 'md';
            try { size = localStorage.getItem('ute-font-size') || 'md'; } catch (e) {}
            root.dataset.fontSize = size;

            var collapsed = false;
            try {
                var stored = localStorage.getItem('ute-sidebar-md-collapsed');
                if (stored !== null) collapsed = (stored === '1');
            } catch (e) {}
            window.__INITIAL_SIDEBAR_COLLAPSED = collapsed;
            root.classList.toggle('sidebar-is-collapsed', collapsed);
        })();
    </script>
    <style nonce="{{ request()->attributes->get('csp_nonce') }}">
        html:not(.sidebar-ready) #sidebar { transition: none !important; }
        @media (max-width: 767px) {
            html:not(.sidebar-ready) #sidebar { transform: translateX(-100%) !important; }
        }
        @media (min-width: 768px) {
            html.sidebar-is-collapsed #sidebar {
                width: 0 !important;
                overflow: hidden !important;
                border-right-width: 0 !important;
            }
        }
    </style>

    <!-- PWA Meta Tags for Backoffice ERP -->
    <link rel="manifest" href="{{ asset('manifest-backoffice.json') }}">
    <meta name="theme-color" media="(prefers-color-scheme: light)" content="#070A14">
    <meta name="theme-color" media="(prefers-color-scheme: dark)" content="#070A14">
    <meta name="apple-mobile-web-app-capable" content="yes">
    <meta name="apple-mobile-web-app-status-bar-style" content="black-translucent">
    <meta name="apple-mobile-web-app-title" content="{{ config('app.name', 'UTEParts') }} ERP">
    <link rel="apple-touch-icon" href="{{ asset('icons/icon-192x192.png') }}">
    <link rel="icon" type="image/svg+xml" href="{{ app(\App\Modules\Crm\Services\KonfigurasiService::class)->getAppFavicon() ?: asset('icons/icon-erp.svg') }}">
    <link rel="alternate icon" href="{{ asset('favicon.ico') }}">

    <title>{{ $title ?? 'Backoffice ERP/POS' }} — {{ config('app.name', 'UTEParts') }}</title>

    <!-- Fonts -->
    <link rel="preconnect" href="https://fonts.bunny.net">
    <link href="https://fonts.bunny.net/css?family=plus-jakarta-sans:600,700,800|instrument-sans:400,500,600,700|jetbrains-mono:400,500,600&display=swap" rel="stylesheet" />

    <script src="{{ asset('js/print-agent.js') }}"></script>
    @vite(['resources/css/app.css', 'resources/js/app.js', 'resources/js/backoffice.js'])
    @livewireStyles
</head>
@php
    $__cabangAksesList = auth()->check() ? auth()->user()->daftarCabangAkses() : collect();
    $__isHq = auth()->check() && auth()->user()->hasAnyRole(['super-admin', 'owner', 'finance', 'marketing', 'kelola-hr']);
@endphp
<body class="bg-[var(--up-bg-root)] text-[var(--up-text-main)] font-sans antialiased h-screen h-[100dvh] flex flex-col overflow-hidden selection:bg-up-primary selection:text-white"
      x-data="sidebarManager()"
      @keydown.escape.window="sidebarOpen = false"
      data-cabang-count="{{ $__cabangAksesList->count() }}"
      data-cabang-id="{{ session('cabang_id') ?? '' }}"
      style="padding-bottom: env(safe-area-inset-bottom, 0);">
    <!-- Skip to main content (WCAG 2.4.1) -->
    <a href="#main-content" class="sr-only focus:not-sr-only focus:fixed focus:top-3 focus:left-3 focus:z-[100] focus:px-4 focus:py-2 focus:bg-up-primary focus:text-white focus:font-semibold focus:text-xs focus:rounded-xl focus:shadow-xl focus:outline-none focus:ring-2 focus:ring-white">
        Lewati ke konten utama
    </a>

    <div class="flex-1 flex overflow-hidden relative h-full">
        <!-- Mobile Sidebar Overlay (hanya < md — drawer) -->
        <div x-show="sidebarOpen"
             x-transition:enter="transition-opacity ease-linear duration-200"
             x-transition:enter-start="opacity-0"
             x-transition:enter-end="opacity-100"
             x-transition:leave="transition-opacity ease-linear duration-150"
             x-transition:leave-start="opacity-100"
             x-transition:leave-end="opacity-0"
             class="fixed inset-0 bg-slate-950/65 z-[60] md:hidden sidebar-backdrop"
             @click="sidebarOpen = false"
             aria-hidden="true"
             :class="{ 'open': sidebarOpen }"></div>

        <!-- [T-46] Sidebar: drawer (<768) + collapsible icon-rail (>=768) -->
        <aside
            id="sidebar"
            class="bg-[var(--up-bg-surface)] border-r border-[var(--up-border-subtle)] flex flex-col flex-shrink-0
                   fixed inset-y-0 left-0 z-[70] shadow-xl md:shadow-none
                   transition-transform duration-220 ease-[cubic-bezier(0.32,0.72,0,1)] md:transition-[width] md:duration-200 md:ease-[cubic-bezier(0.23,1,0.32,1)]
                   md:static md:top-0 md:h-screen md:max-h-screen md:inset-auto md:z-30 md:translate-x-0"
            :class="[isMobile ? (sidebarOpen ? 'translate-x-0 w-64' : '-translate-x-full w-64 pointer-events-none') : (sidebarCollapsed ? 'sidebar-collapsed w-0' : 'w-64')]"
            @click="if (isMobile && $event.target.closest('a[href]')) sidebarOpen = false">
            <!-- Brand -->
            <div class="sidebar-brand h-16 flex items-center justify-between px-5 border-b border-[var(--up-border-subtle)]">
                <x-ui.logo size="md" :with-text="true" mode="auto" subtitle="Backoffice ERP" text-class="sidebar-brand-text" href="/app/dashboard" />
                <button type="button" @click="sidebarOpen = false" class="md:hidden p-1.5 rounded-xl text-ink-400 hover:text-ink-900 dark:hover:text-white hover:bg-black/5 dark:hover:bg-white/5 transition-colors cursor-pointer" aria-label="Tutup menu">
                    <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12" />
                    </svg>
                </button>
            </div>

            <!-- Branch Context Badge -->
            <div class="sidebar-branch px-4 py-2.5 border-b border-[var(--up-border-subtle)] bg-[var(--up-bg-surface-elevated)]/40">
                <div class="flex items-center justify-between">
                    <div class="flex items-center gap-2 overflow-hidden">
                        <span class="w-2 h-2 rounded-full bg-up-mint flex-shrink-0 ring-4 ring-up-mint/20"></span>
                        <span class="sidebar-branch-label text-xs font-semibold text-ink-800 dark:text-ink-200 truncate tracking-tight">
                            {{ session('cabang_nama', 'Cabang Pusat (CBG-01)') }}
                        </span>
                    </div>
                    {{-- HQ tetap boleh mengganti cabang walau saat ini hanya satu yang aktif --}}
                    @if($__cabangAksesList->count() > 1 || $__isHq)
                        <button
                            type="button"
                            class="sidebar-branch-ganti text-xs font-semibold text-up-primary hover:opacity-80 cursor-pointer transition-opacity min-h-[32px] px-1.5"
                            @click="if (isMobile) sidebarOpen = false; $dispatch('open-branch-modal')"
                            onclick="window.dispatchEvent(new CustomEvent('open-branch-modal'))"
                        >
                            Ganti
                        </button>
                    @endif
                </div>
            </div>

            <!-- Navigation Links (RBAC Aware) -->
            <nav class="flex-1 px-3 py-4 space-y-1 overflow-y-auto">
                @if(request()->routeIs('setup.wizard'))
                    <div class="p-3.5 rounded-2xl bg-up-primary/10 border border-up-primary/20 space-y-2">
                        <div class="flex items-center gap-2 font-bold text-xs text-up-primary">
                            <span class="w-2 h-2 rounded-full bg-up-primary" aria-hidden="true"></span>
                            <span>Inisialisasi Sistem Aktif</span>
                        </div>
                        <p class="text-[11px] leading-relaxed text-ink-500 dark:text-ink-400">
                            Sistem sedang dalam proses setup awal toko. Selesaikan seluruh langkah inisialisasi untuk membuka akses modul ERP.
                        </p>
                    </div>
                @else
                <!-- 1. Dashboard -->
                <div class="sidebar-group">
                    <button
                        type="button"
                        @click="toggleDropdown('dashboard')"
                        class="sidebar-nav-link w-full flex items-center gap-3 px-3.5 py-2.5 rounded-xl text-sm font-medium transition-[transform,background-color,color] duration-150 cursor-pointer active:scale-[0.98] {{ request()->is('app/dashboard*', 'app/laporan*') ? 'bg-up-primary/15 text-up-primary border border-up-primary/30 dark:bg-up-primary/20 dark:text-white' : 'text-ink-400 hover:text-ink-900 hover:bg-black/5 dark:hover:text-white dark:hover:bg-white/5' }}"
                        title="Dashboard"
                    >
                        <svg class="w-5 h-5 flex-shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 12l2-2m0 0l7-7 7 7M5 10v10a1 1 0 001 1h3m10-11l2 2m-2-2v10a1 1 0 01-1 1h-3m-6 0a1 1 0 001-1v-4a1 1 0 011-1h2a1 1 0 011 1v4a1 1 0 001 1m-6 0h6" />
                        </svg>
                        <span class="sidebar-label">Dashboard</span>
                        <svg class="sidebar-chevron ml-auto w-4 h-4 transition-transform duration-200" :class="{ 'rotate-180': isDropdownOpen('dashboard') }" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7" />
                        </svg>
                    </button>
                    <div x-show="isDropdownOpen('dashboard')"
                         x-collapse
                         class="sidebar-submenu ml-4 pl-3.5 my-1 space-y-1 border-l border-black/10 dark:border-white/10">
                        <a href="/app/dashboard" class="flex items-center gap-2.5 px-3 py-2 rounded-lg text-xs font-medium transition-colors {{ request()->is('app/dashboard') ? 'bg-up-primary text-white shadow-sm shadow-up-primary/30 font-semibold' : 'text-ink-400 hover:text-ink-900 hover:bg-black/5 dark:hover:text-white dark:hover:bg-white/5' }}">
                            <span class="w-1.5 h-1.5 rounded-full {{ request()->is('app/dashboard') ? 'bg-white' : 'bg-up-primary/60' }}"></span>
                            <span>Ringkasan Eksekutif</span>
                        </a>
                        @can('laporan.cabang')
                            <a href="/app/laporan" class="flex items-center gap-2.5 px-3 py-2 rounded-lg text-xs font-medium transition-colors {{ request()->is('app/laporan*') ? 'bg-up-primary text-white shadow-sm shadow-up-primary/30 font-semibold' : 'text-ink-400 hover:text-ink-900 hover:bg-black/5 dark:hover:text-white dark:hover:bg-white/5' }}">
                                <span class="w-1.5 h-1.5 rounded-full {{ request()->is('app/laporan*') ? 'bg-white' : 'bg-up-accent/60' }}"></span>
                                <span>Laporan & Drill-Down</span>
                            </a>
                        @endcan
                    </div>
                </div>

                <!-- 2. Menu Transaksi (Kasir POS, Servis HP, Riwayat Transaksi) -->
                @canany(['pos.view', 'pos.view-own', 'servis.view'])
                <div class="sidebar-group">
                    <button
                        type="button"
                        @click="toggleDropdown('transaksi')"
                        class="sidebar-nav-link w-full flex items-center gap-3 px-3.5 py-2.5 rounded-xl text-sm font-medium transition-[transform,background-color,color] duration-150 cursor-pointer active:scale-[0.98] {{ request()->is('app/pos*', 'app/servis*') ? 'bg-up-primary/15 text-up-primary border border-up-primary/30 dark:bg-up-primary/20 dark:text-white' : 'text-ink-400 hover:text-ink-900 hover:bg-black/5 dark:hover:text-white dark:hover:bg-white/5' }}"
                        title="Transaksi & Operasional Kasir"
                    >
                        <svg class="w-5 h-5 flex-shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 7h6m0 10v-3m-3 3h.01M9 17h.01M9 14h.01M12 14h.01M15 11h.01M12 11h.01M9 11h.01M7 21h10a2 2 0 002-2V5a2 2 0 00-2-2H7a2 2 0 00-2 2v14a2 2 0 002 2z" />
                        </svg>
                        <span class="sidebar-label">Transaksi</span>
                        <svg class="sidebar-chevron ml-auto w-4 h-4 transition-transform duration-200" :class="{ 'rotate-180': isDropdownOpen('transaksi') }" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7" />
                        </svg>
                    </button>
                    <div x-show="isDropdownOpen('transaksi')"
                         x-collapse
                         class="sidebar-submenu ml-4 pl-3.5 my-1 space-y-1 border-l border-black/10 dark:border-white/10">
                        @canany(['pos.view', 'pos.view-own'])
                            <a href="/app/pos" class="flex items-center gap-2.5 px-3 py-2 rounded-lg text-xs font-medium transition-colors {{ request()->is('app/pos') ? 'bg-up-primary text-white shadow-sm shadow-up-primary/30 font-semibold' : 'text-ink-400 hover:text-ink-900 hover:bg-black/5 dark:hover:text-white dark:hover:bg-white/5' }}">
                                <span class="w-1.5 h-1.5 rounded-full {{ request()->is('app/pos') ? 'bg-white' : 'bg-up-mint/70' }}"></span>
                                <span>Kasir POS (F2)</span>
                            </a>

                            <a href="/app/pos/online-orders" class="flex items-center justify-between px-3 py-2 rounded-lg text-xs font-medium transition-colors {{ request()->is('app/pos/online-orders*') ? 'bg-up-primary text-white shadow-sm shadow-up-primary/30 font-semibold' : 'text-ink-400 hover:text-ink-900 hover:bg-black/5 dark:hover:text-white dark:hover:bg-white/5' }}">
                                <div class="flex items-center gap-2.5">
                                    <span class="w-1.5 h-1.5 rounded-full {{ request()->is('app/pos/online-orders*') ? 'bg-white' : 'bg-sky-400' }}"></span>
                                    <span>Pesanan Online</span>
                                </div>
                                @php
                                    $pendingOnlineCount = \Illuminate\Support\Facades\Cache::remember(
                                        'backoffice-online-badge-'.(session('cabang_id') ?? 'all'),
                                        30,
                                        fn () => \App\Modules\Pos\Models\Transaksi::where('sumber', 'marketplace')->whereIn('status', ['lunas', 'menunggu_pembayaran'])->when(session('cabang_id'), fn($q, $cid) => $q->where('cabang_id', $cid))->count()
                                    );
                                @endphp
                                @if($pendingOnlineCount > 0)
                                    <span class="px-1.5 py-0.5 rounded-full text-[11px] font-mono font-bold bg-up-primary/20 text-up-primary border border-up-primary/30">
                                        {{ $pendingOnlineCount }}
                                    </span>
                                @endif
                            </a>

                            <a href="/app/pos/retur" class="flex items-center justify-between px-3 py-2 rounded-lg text-xs font-medium transition-colors {{ request()->is('app/pos/retur*') ? 'bg-up-primary text-white shadow-sm shadow-up-primary/30 font-semibold' : 'text-ink-400 hover:text-ink-900 hover:bg-black/5 dark:hover:text-white dark:hover:bg-white/5' }}">
                                <div class="flex items-center gap-2.5">
                                    <span class="w-1.5 h-1.5 rounded-full {{ request()->is('app/pos/retur*') ? 'bg-white' : 'bg-up-red/70' }}"></span>
                                    <span>Retur Konsumen</span>
                                </div>
                                @php
                                    $pendingReturCount = \Illuminate\Support\Facades\Cache::remember(
                                        'backoffice-retur-badge-'.(session('cabang_id') ?? 'all'),
                                        30,
                                        fn () => \App\Modules\Pos\Models\ReturnPenjualan::where('status', 'draft')->when(session('cabang_id'), fn($q, $cid) => $q->where('cabang_id', $cid))->count()
                                    );
                                @endphp
                                @if($pendingReturCount > 0)
                                    <span class="px-1.5 py-0.5 rounded-full text-[11px] font-mono font-bold bg-up-red/20 text-up-red border border-up-red/30">
                                        {{ $pendingReturCount }}
                                    </span>
                                @endif
                            </a>
                        @endcanany

                        @can('servis.view')
                            <a href="/app/servis" class="flex items-center gap-2.5 px-3 py-2 rounded-lg text-xs font-medium transition-colors {{ request()->is('app/servis*') ? 'bg-up-primary text-white shadow-sm shadow-up-primary/30 font-semibold' : 'text-ink-400 hover:text-ink-900 hover:bg-black/5 dark:hover:text-white dark:hover:bg-white/5' }}">
                                <span class="w-1.5 h-1.5 rounded-full {{ request()->is('app/servis*') ? 'bg-white' : 'bg-up-primary/60' }}"></span>
                                <span>Servis HP (Kanban)</span>
                            </a>
                        @endcan

                        @canany(['pos.view', 'pos.view-own', 'servis.view'])
                            <a href="/app/pos/riwayat" class="flex items-center gap-2.5 px-3 py-2 rounded-lg text-xs font-medium transition-colors {{ request()->is('app/pos/riwayat*') ? 'bg-up-primary text-white shadow-sm shadow-up-primary/30 font-semibold' : 'text-ink-400 hover:text-ink-900 hover:bg-black/5 dark:hover:text-white dark:hover:bg-white/5' }}">
                                <span class="w-1.5 h-1.5 rounded-full {{ request()->is('app/pos/riwayat*') ? 'bg-white' : 'bg-up-accent/60' }}"></span>
                                <span>Riwayat Transaksi</span>
                            </a>
                        @endcanany

                    </div>
                </div>
                @endcanany

                <!-- 3. Gudang & WMS -->
                @can('wms.view')
                <div class="sidebar-group">
                    <button
                        type="button"
                        @click="toggleDropdown('wms')"
                        class="sidebar-nav-link w-full flex items-center gap-3 px-3.5 py-2.5 rounded-xl text-sm font-medium transition-[transform,background-color,color] duration-150 cursor-pointer active:scale-[0.98] {{ request()->is('app/wms*') ? 'bg-up-primary/15 text-up-primary border border-up-primary/30 dark:bg-up-primary/20 dark:text-white' : 'text-ink-400 hover:text-ink-900 hover:bg-black/5 dark:hover:text-white dark:hover:bg-white/5' }}"
                        title="Gudang & WMS"
                    >
                        <svg class="w-5 h-5 flex-shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M20 7l-8-4-8 4m16 0l-8 4m8-4v10l-8 4m0-10L4 7m8 4v10M4 7v10l8 4" />
                        </svg>
                        <span class="sidebar-label">Gudang & Stok</span>
                        <svg class="sidebar-chevron ml-auto w-4 h-4 transition-transform duration-200" :class="{ 'rotate-180': isDropdownOpen('wms') }" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7" />
                        </svg>
                    </button>
                    <div x-show="isDropdownOpen('wms')"
                         x-collapse
                         class="sidebar-submenu ml-4 pl-3.5 my-1 space-y-1 border-l border-black/10 dark:border-white/10">
                        @php
                            $subLinkClass = 'flex items-center gap-2 px-3 py-1.5 rounded-lg text-[11px] font-medium transition-colors';
                            $subLinkIdle = 'text-ink-400 hover:text-ink-900 hover:bg-black/5 dark:hover:text-white dark:hover:bg-white/5';
                            $subLinkActive = 'bg-up-primary text-white font-semibold';
                            $wmsTab = (string) request('tab');
                            $wmsSub = (string) request('sub');
                        @endphp

                        <div x-data="{ open: {{ (in_array($wmsTab, ['produk','stok','monitoring_harga']) || $wmsSub === 'inventori') ? 'true' : 'false' }} }">
                            <button type="button" @click="open = !open" class="w-full flex items-center justify-between px-3 py-2 rounded-lg text-xs font-semibold text-ink-500 dark:text-ink-300 hover:bg-black/5 dark:hover:bg-white/5 cursor-pointer">
                                <span class="flex items-center gap-2"><span class="w-1.5 h-1.5 rounded-full bg-up-primary/60"></span>Inventori</span>
                                <svg class="w-3.5 h-3.5 transition-transform duration-200" :class="{ 'rotate-90': open }" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5l7 7-7 7" /></svg>
                            </button>
                            <div x-show="open" x-collapse class="ml-3 pl-3 border-l border-black/10 dark:border-white/10 space-y-0.5">
                                <a href="/app/wms/produk" class="{{ $subLinkClass }} {{ $wmsTab === 'produk' ? $subLinkActive : $subLinkIdle }}">Master Produk &amp; Stok</a>
                                <a href="/app/wms/stok" class="{{ $subLinkClass }} {{ $wmsTab === 'stok' ? $subLinkActive : $subLinkIdle }}">Stok per Gudang</a>
                                <a href="/app/wms/monitoring_harga" class="{{ $subLinkClass }} {{ $wmsTab === 'monitoring_harga' ? $subLinkActive : $subLinkIdle }}">Monitoring Margin &amp; Harga</a>
                                <a href="/app/wms/import-export" class="{{ $subLinkClass }} {{ request()->is('app/wms/import-export*') ? $subLinkActive : $subLinkIdle }}">Import / Export Master</a>
                            </div>
                        </div>

                        <div x-data="{ open: {{ (in_array($wmsTab, ['transfer','opname']) || request()->is('app/wms/cycle-count*') || $wmsSub === 'operasional') ? 'true' : 'false' }} }">
                            <button type="button" @click="open = !open" class="w-full flex items-center justify-between px-3 py-2 rounded-lg text-xs font-semibold text-ink-500 dark:text-ink-300 hover:bg-black/5 dark:hover:bg-white/5 cursor-pointer">
                                <span class="flex items-center gap-2"><span class="w-1.5 h-1.5 rounded-full bg-up-mint/60"></span>Operasional</span>
                                <svg class="w-3.5 h-3.5 transition-transform duration-200" :class="{ 'rotate-90': open }" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5l7 7-7 7" /></svg>
                            </button>
                            <div x-show="open" x-collapse class="ml-3 pl-3 border-l border-black/10 dark:border-white/10 space-y-0.5">
                                <a href="/app/wms/transfer" class="{{ $subLinkClass }} {{ $wmsTab === 'transfer' ? $subLinkActive : $subLinkIdle }}">Transfer Stok</a>
                                <a href="/app/wms/opname" class="{{ $subLinkClass }} {{ $wmsTab === 'opname' ? $subLinkActive : $subLinkIdle }}">Stock Opname</a>
                                <a href="/app/wms/cycle-count" class="{{ $subLinkClass }} {{ request()->is('app/wms/cycle-count*') ? $subLinkActive : $subLinkIdle }}">Cycle Count</a>
                            </div>
                        </div>

                        <div x-data="{ open: {{ (in_array($wmsTab, ['po','grn','retur','histori_po']) || $wmsSub === 'pengadaan') ? 'true' : 'false' }} }">
                            <button type="button" @click="open = !open" class="w-full flex items-center justify-between px-3 py-2 rounded-lg text-xs font-semibold text-ink-500 dark:text-ink-300 hover:bg-black/5 dark:hover:bg-white/5 cursor-pointer">
                                <span class="flex items-center gap-2"><span class="w-1.5 h-1.5 rounded-full bg-up-accent/60"></span>Pengadaan</span>
                                <svg class="w-3.5 h-3.5 transition-transform duration-200" :class="{ 'rotate-90': open }" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5l7 7-7 7" /></svg>
                            </button>
                            <div x-show="open" x-collapse class="ml-3 pl-3 border-l border-black/10 dark:border-white/10 space-y-0.5">
                                <a href="/app/wms/po" class="{{ $subLinkClass }} {{ $wmsTab === 'po' ? $subLinkActive : $subLinkIdle }}">Purchase Order</a>
                                <a href="/app/wms/grn" class="{{ $subLinkClass }} {{ $wmsTab === 'grn' ? $subLinkActive : $subLinkIdle }}">Penerimaan Barang (GRN)</a>
                                <a href="/app/wms/retur" class="{{ $subLinkClass }} {{ $wmsTab === 'retur' ? $subLinkActive : $subLinkIdle }}">Retur Pembelian</a>
                                <a href="/app/wms/histori_po" class="{{ $subLinkClass }} {{ $wmsTab === 'histori_po' ? $subLinkActive : $subLinkIdle }}">Histori Pengadaan</a>
                            </div>
                        </div>
                    </div>
                    <div x-show="isDropdownOpen('wms')"
                        </a>
                    </div>
                </div>
                @endcan

                <!-- 5. CRM & Member -->
                @canany(['crm.view', 'reseller.view'])
                <div class="sidebar-group">
                    <button
                        type="button"
                        @click="toggleDropdown('crm')"
                        class="sidebar-nav-link w-full flex items-center gap-3 px-3.5 py-2.5 rounded-xl text-sm font-medium transition-[transform,background-color,color] duration-150 cursor-pointer active:scale-[0.98] {{ request()->is('app/crm*', 'app/reseller*') ? 'bg-up-primary/15 text-up-primary border border-up-primary/30 dark:bg-up-primary/20 dark:text-white' : 'text-ink-400 hover:text-ink-900 hover:bg-black/5 dark:hover:text-white dark:hover:bg-white/5' }}"
                        title="Pelanggan & CRM"
                    >
                        <svg class="w-5 h-5 flex-shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 20h5v-2a3 3 0 00-5.356-1.857M17 20H7m10 0v-2c0-.656-.126-1.283-.356-1.857M7 20H2v-2a3 3 0 015.356-1.857M7 20v-2c0-.656.126-1.283.356-1.857m0 0a5.002 5.002 0 019.288 0M15 7a3 3 0 11-6 0 3 3 0 016 0zm6 3a2 2 0 11-4 0 2 2 0 014 0zM7 10a2 2 0 11-4 0 2 2 0 014 0z" />
                        </svg>
                        <span class="sidebar-label">Pelanggan & CRM</span>
                        <svg class="sidebar-chevron ml-auto w-4 h-4 transition-transform duration-200" :class="{ 'rotate-180': isDropdownOpen('crm') }" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7" /></svg>
                    </button>
                    <div x-show="isDropdownOpen('crm')"
                         x-collapse
                         class="sidebar-submenu ml-4 pl-3.5 my-1 space-y-1 border-l border-black/10 dark:border-white/10">
                        @php
                            $subLinkClass = 'flex items-center gap-2 px-3 py-1.5 rounded-lg text-[11px] font-medium transition-colors';
                            $subLinkIdle = 'text-ink-400 hover:text-ink-900 hover:bg-black/5 dark:hover:text-white dark:hover:bg-white/5';
                            $subLinkActive = 'bg-up-primary text-white font-semibold';
                            $isCrmPelanggan = request()->is('app/crm') || request()->is('app/crm/pelanggan') || request()->is('app/crm/tier') || request()->is('app/crm/broadcast') || request()->is('app/crm/voucher');
                            $isCrmLeads = request()->is('app/crm/leads*') || request()->is('app/reseller*') || request()->is('app/crm/reseller*');
                        @endphp

                        @can('crm.view')
                        <div x-data="{ open: {{ $isCrmPelanggan ? 'true' : 'false' }} }">
                            <button type="button" @click="open = !open" class="w-full flex items-center justify-between px-3 py-2 rounded-lg text-xs font-semibold text-ink-500 dark:text-ink-300 hover:bg-black/5 dark:hover:bg-white/5 cursor-pointer">
                                <span class="flex items-center gap-2"><span class="w-1.5 h-1.5 rounded-full bg-up-primary/60"></span>Data Pelanggan</span>
                                <svg class="w-3.5 h-3.5 transition-transform duration-200" :class="{ 'rotate-90': open }" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5l7 7-7 7" /></svg>
                            </button>
                            <div x-show="open" x-collapse class="ml-3 pl-3 border-l border-black/10 dark:border-white/10 space-y-0.5">
                                <a href="/app/crm/pelanggan" class="{{ $subLinkClass }} {{ request()->is('app/crm') || request()->is('app/crm/pelanggan') ? $subLinkActive : $subLinkIdle }}">Pelanggan &amp; Member</a>
                                <a href="/app/crm/tier" class="{{ $subLinkClass }} {{ request()->is('app/crm/tier') ? $subLinkActive : $subLinkIdle }}">Tier Loyalty &amp; Poin</a>
                                <a href="/app/crm/broadcast" class="{{ $subLinkClass }} {{ request()->is('app/crm/broadcast') ? $subLinkActive : $subLinkIdle }}">Riwayat Broadcast</a>
                                @can('voucher.view')
                                <a href="/app/crm/voucher" class="{{ $subLinkClass }} {{ request()->is('app/crm/voucher') ? $subLinkActive : $subLinkIdle }}">Voucher &amp; Promo</a>
                                @endcan
                            </div>
                        </div>
                        @endcan

                        <div x-data="{ open: {{ $isCrmLeads ? 'true' : 'false' }} }">
                            <button type="button" @click="open = !open" class="w-full flex items-center justify-between px-3 py-2 rounded-lg text-xs font-semibold text-ink-500 dark:text-ink-300 hover:bg-black/5 dark:hover:bg-white/5 cursor-pointer">
                                <span class="flex items-center gap-2"><span class="w-1.5 h-1.5 rounded-full bg-up-mint/60"></span>Leads &amp; Mitra</span>
                                <svg class="w-3.5 h-3.5 transition-transform duration-200" :class="{ 'rotate-90': open }" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5l7 7-7 7" /></svg>
                            </button>
                            <div x-show="open" x-collapse class="ml-3 pl-3 border-l border-black/10 dark:border-white/10 space-y-0.5">
                                @can('crm.view')
                                <a href="/app/crm/leads" class="{{ $subLinkClass }} {{ request()->is('app/crm/leads*') ? $subLinkActive : $subLinkIdle }}">Pipeline Leads Kanban</a>
                                @endcan
                                @can('reseller.view')
                                <a href="/app/reseller" class="{{ $subLinkClass }} {{ request()->is('app/reseller*') ? $subLinkActive : $subLinkIdle }}">Mitra &amp; Komisi Reseller</a>
                                @endcan
                            </div>
                        </div>
                    </div>
                </div>
                @endcanany
                <!-- 6. Akunting & Laporan -->
                @canany(['akunting.view', 'laporan.cabang'])
                <div class="sidebar-group">
                    <button
                        type="button"
                        @click="toggleDropdown('akunting')"
                        class="sidebar-nav-link w-full flex items-center gap-3 px-3.5 py-2.5 rounded-xl text-sm font-medium transition-[transform,background-color,color] duration-150 cursor-pointer active:scale-[0.98] {{ request()->is('app/akunting*', 'app/laporan-pajak*') ? 'bg-up-primary/15 text-up-primary border border-up-primary/30 dark:bg-up-primary/20 dark:text-white' : 'text-ink-400 hover:text-ink-900 hover:bg-black/5 dark:hover:text-white dark:hover:bg-white/5' }}"
                        title="Akunting & Keuangan"
                    >
                        <svg class="w-5 h-5 flex-shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 19v-6a2 2 0 00-2-2H5a2 2 0 00-2 2v6a2 2 0 002 2h2a2 2 0 002-2zm0 0V9a2 2 0 012-2h2a2 2 0 012 2v10m-6 0a2 2 0 002 2h2a2 2 0 002-2m0 0V5a2 2 0 012-2h2a2 2 0 012 2v14a2 2 0 01-2 2h-2a2 2 0 01-2-2z" />
                        </svg>
                        <span class="sidebar-label">Akunting & Laporan</span>
                        <svg class="sidebar-chevron ml-auto w-4 h-4 transition-transform duration-200" :class="{ 'rotate-180': isDropdownOpen('akunting') }" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7" />
                        </svg>
                    </button>
                    <div x-show="isDropdownOpen('akunting')"
                         x-collapse
                         class="sidebar-submenu ml-4 pl-3.5 my-1 space-y-1 border-l border-black/10 dark:border-white/10">
                        @php
                            $isAkuntingDashboard = request()->is('app/akunting/laporan') || (request()->is('app/akunting') && (!request()->has('tab') || request('tab') === 'laporan'));
                            $isAkuntingJurnal = request()->is('app/akunting/jurnal') || (request()->is('app/akunting') && request('tab') === 'jurnal');
                            $isAkuntingAset = request()->is('app/akunting/aset*');
                            $isAkuntingPajak = request()->is('app/laporan-pajak*');
                        @endphp
                        @can('akunting.view')
                            <a href="/app/akunting/laporan" class="flex items-center gap-2.5 px-3 py-2 rounded-lg text-xs font-medium transition-colors {{ $isAkuntingDashboard ? 'bg-up-primary text-white shadow-sm shadow-up-primary/30 font-semibold' : 'text-ink-400 hover:text-ink-900 hover:bg-black/5 dark:hover:text-white dark:hover:bg-white/5' }}">
                                <span class="w-1.5 h-1.5 rounded-full {{ $isAkuntingDashboard ? 'bg-white' : 'bg-up-primary/60' }}"></span>
                                <span>Laporan / Dashboard Akuntansi</span>
                            </a>
                            <a href="/app/akunting/jurnal" class="flex items-center gap-2.5 px-3 py-2 rounded-lg text-xs font-medium transition-colors {{ $isAkuntingJurnal ? 'bg-up-primary text-white shadow-sm shadow-up-primary/30 font-semibold' : 'text-ink-400 hover:text-ink-900 hover:bg-black/5 dark:hover:text-white dark:hover:bg-white/5' }}">
                                <span class="w-1.5 h-1.5 rounded-full {{ $isAkuntingJurnal ? 'bg-white' : 'bg-up-mint/60' }}"></span>
                                <span>Jurnal</span>
                            </a>
                            <a href="/app/akunting/aset" class="flex items-center gap-2.5 px-3 py-2 rounded-lg text-xs font-medium transition-colors {{ $isAkuntingAset ? 'bg-up-primary text-white shadow-sm shadow-up-primary/30 font-semibold' : 'text-ink-400 hover:text-ink-900 hover:bg-black/5 dark:hover:text-white dark:hover:bg-white/5' }}">
                                <span class="w-1.5 h-1.5 rounded-full {{ $isAkuntingAset ? 'bg-white' : 'bg-up-accent/60' }}"></span>
                                <span>Aset Tetap & Depresiasi</span>
                            </a>
                        @endcan
                        @canany(['akunting.view', 'laporan.cabang'])
                            <a href="{{ route('laporan.pajak') }}" class="flex items-center gap-2.5 px-3 py-2 rounded-lg text-xs font-medium transition-colors {{ $isAkuntingPajak ? 'bg-up-primary text-white shadow-sm shadow-up-primary/30 font-semibold' : 'text-ink-400 hover:text-ink-900 hover:bg-black/5 dark:hover:text-white dark:hover:bg-white/5' }}">
                                <span class="w-1.5 h-1.5 rounded-full {{ $isAkuntingPajak ? 'bg-white' : 'bg-up-amber/60' }}"></span>
                                <span>Laporan Pajak</span>
                            </a>
                        @endcanany
                    </div>
                </div>
                @endcanany

                <!-- 7. HR & Payroll (RBAC: kelola-hr / kelola-payroll / hr.lihat-sendiri) -->
                @canany(['kelola-hr', 'kelola-payroll', 'payroll.view', 'hr.lihat-sendiri'])
                    <div class="sidebar-group">
                        <button
                            type="button"
                            @click="toggleDropdown('hr')"
                            class="sidebar-nav-link w-full flex items-center gap-3 px-3.5 py-2.5 rounded-xl text-sm font-medium transition-[transform,background-color,color] duration-150 cursor-pointer active:scale-[0.98] {{ request()->is('app/hr*') ? 'bg-up-primary/15 text-up-primary border border-up-primary/30 dark:bg-up-primary/20 dark:text-white' : 'text-ink-400 hover:text-ink-900 hover:bg-black/5 dark:hover:text-white dark:hover:bg-white/5' }}"
                            title="HR & Payroll"
                        >
                            <svg class="w-5 h-5 flex-shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 20h5v-2a3 3 0 00-5.356-1.857M17 20H7m10 0v-2c0-.656-.126-1.283-.356-1.857M7 20H2v-2a3 3 0 015.356-1.857M7 20v-2c0-.656.126-1.283.356-1.857m0 0a5.002 5.002 0 019.288 0M15 7a3 3 0 11-6 0 3 3 0 016 0zm6 3a2 2 0 11-4 0 2 2 0 014 0zM7 10a2 2 0 11-4 0 2 2 0 014 0z" />
                            </svg>
                            <span class="sidebar-label">HR & Payroll</span>
                            <span class="sidebar-badge ml-auto text-[11px] font-mono text-ink-500 bg-black/10 dark:bg-white/10 dark:text-white/50 px-1.5 py-0.5 rounded">F3</span>
                            <svg class="sidebar-chevron ml-1.5 w-4 h-4 transition-transform duration-200" :class="{ 'rotate-180': isDropdownOpen('hr') }" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7" />
                            </svg>
                        </button>
                        <div x-show="isDropdownOpen('hr')"
                             x-collapse
                             class="sidebar-submenu ml-4 pl-3.5 my-1 space-y-1 border-l border-black/10 dark:border-white/10">
                            @can('kelola-hr')
                                <a href="/app/hr/karyawan" class="flex items-center gap-2.5 px-3 py-2 rounded-lg text-xs font-medium transition-colors {{ request()->is('app/hr/karyawan*') ? 'bg-up-primary text-white shadow-sm shadow-up-primary/30 font-semibold' : 'text-ink-400 hover:text-ink-900 hover:bg-black/5 dark:hover:text-white dark:hover:bg-white/5' }}">
                                    <span class="w-1.5 h-1.5 rounded-full {{ request()->is('app/hr/karyawan*') ? 'bg-white' : 'bg-up-primary/80' }}"></span>
                                    <span>Data Karyawan</span>
                                </a>
                                <a href="/app/hr/absensi" class="flex items-center gap-2.5 px-3 py-2 rounded-lg text-xs font-medium transition-colors {{ request()->is('app/hr/absensi*') ? 'bg-up-primary text-white shadow-sm shadow-up-primary/30 font-semibold' : 'text-ink-400 hover:text-ink-900 hover:bg-black/5 dark:hover:text-white dark:hover:bg-white/5' }}">
                                    <span class="w-1.5 h-1.5 rounded-full {{ request()->is('app/hr/absensi*') ? 'bg-white' : 'bg-up-mint/60' }}"></span>
                                    <span>Absensi &amp; KPI</span>
                                </a>
                            @endcan
                            @canany(['kelola-payroll', 'payroll.view'])
                                <a href="/app/hr/payroll" class="flex items-center gap-2.5 px-3 py-2 rounded-lg text-xs font-medium transition-colors {{ request()->is('app/hr/payroll*') ? 'bg-up-primary text-white shadow-sm shadow-up-primary/30 font-semibold' : 'text-ink-400 hover:text-ink-900 hover:bg-black/5 dark:hover:text-white dark:hover:bg-white/5' }}">
                                    <span class="w-1.5 h-1.5 rounded-full {{ request()->is('app/hr/payroll*') ? 'bg-white' : 'bg-up-primary/60' }}"></span>
                                    <span>Payroll Karyawan</span>
                                </a>
                            @endcanany
                            @can('hr.lihat-sendiri')
                                <a href="/app/hr/saya" class="flex items-center gap-2.5 px-3 py-2 rounded-lg text-xs font-medium transition-colors {{ request()->is('app/hr/saya*') ? 'bg-up-primary text-white shadow-sm shadow-up-primary/30 font-semibold' : 'text-ink-400 hover:text-ink-900 hover:bg-black/5 dark:hover:text-white dark:hover:bg-white/5' }}">
                                    <span class="w-1.5 h-1.5 rounded-full {{ request()->is('app/hr/saya*') ? 'bg-white' : 'bg-up-accent/60' }}"></span>
                                    <span>Portal Karyawan</span>
                                </a>
                            @endcan
                            @can('kelola-hr')
                                <a href="/app/hr/komisi-skema" class="flex items-center gap-2.5 px-3 py-2 rounded-lg text-xs font-medium transition-colors {{ request()->is('app/hr/komisi-skema*') ? 'bg-up-primary text-white shadow-sm shadow-up-primary/30 font-semibold' : 'text-ink-400 hover:text-ink-900 hover:bg-black/5 dark:hover:text-white dark:hover:bg-white/5' }}">
                                    <span class="w-1.5 h-1.5 rounded-full {{ request()->is('app/hr/komisi-skema*') ? 'bg-white' : 'bg-up-amber/60' }}"></span>
                                    <span>Skema Komisi</span>
                                </a>
                            @endcan
                            @can('kelola-bagi-hasil')
                                <a href="/app/hr/bagi-hasil" class="flex items-center gap-2.5 px-3 py-2 rounded-lg text-xs font-medium transition-colors {{ request()->is('app/hr/bagi-hasil*') ? 'bg-up-primary text-white shadow-sm shadow-up-primary/30 font-semibold' : 'text-ink-400 hover:text-ink-900 hover:bg-black/5 dark:hover:text-white dark:hover:bg-white/5' }}">
                                    <span class="w-1.5 h-1.5 rounded-full {{ request()->is('app/hr/bagi-hasil*') ? 'bg-white' : 'bg-up-mint/60' }}"></span>
                                    <span>Bagi Hasil Teknisi</span>
                                </a>
                            @endcan
                        </div>
                    </div>
                @endcanany

                <!-- 8. Omnichannel -->
                @can('omnichannel.view')
                <div class="sidebar-group">
                    <a href="/app/omnichannel" title="Omnichannel" class="sidebar-nav-link flex items-center gap-3 px-3.5 py-2.5 rounded-xl text-sm font-medium {{ request()->is('app/omnichannel*') ? 'bg-up-primary text-white shadow-md shadow-up-primary/25' : 'text-ink-400 hover:text-ink-900 hover:bg-black/5 dark:hover:text-white dark:hover:bg-white/5' }} transition-[background-color,color,box-shadow] duration-140">
                        <svg class="w-5 h-5 flex-shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 12a9 9 0 01-9 9m9-9a9 9 0 00-9-9m9 9H3m9 9a9 9 0 01-9-9m9 9c1.657 0 3-4.03 3-9s-1.343-9-3-9m0 18c-1.657 0-3-4.03-3-9s1.343-9 3-9m-9 9a9 9 0 019-9" />
                        </svg>
                        <span class="sidebar-label">Omnichannel</span>
                        <span class="sidebar-badge ml-auto text-[11px] font-semibold text-up-mint bg-up-mint/10 border border-up-mint/20 px-1.5 py-0.5 rounded">Shopee</span>
                    </a>
                </div>
                @endcan

                <!-- 10. Approval & Audit Log (RBAC: approve-workflow / lihat-audit-log) -->
                @canany(['approve-workflow', 'lihat-audit-log'])
                    @php
                        $pendingApprovalCount = \Illuminate\Support\Facades\Cache::remember(
                            'backoffice-approval-badge-'.(session('cabang_id') ?? 'all'),
                            60,
                            fn (): int => \App\Modules\Workflow\Models\ApprovalRequest::query()
                                ->where('status', 'pending')
                                ->where(fn ($q) => $q->whereNull('cabang_id')->orWhere('cabang_id', session('cabang_id')))
                                ->count()
                        );
                    @endphp
                    <div class="sidebar-group">
                        <button
                            type="button"
                            @click="toggleDropdown('approval')"
                            class="sidebar-nav-link w-full flex items-center gap-3 px-3.5 py-2.5 rounded-xl text-sm font-medium transition-[transform,background-color,color] duration-150 cursor-pointer active:scale-[0.98] {{ request()->is('app/approvals*', 'app/audit-log*') ? 'bg-up-primary/15 text-up-primary border border-up-primary/30 dark:bg-up-primary/20 dark:text-white' : 'text-ink-400 hover:text-ink-900 hover:bg-black/5 dark:hover:text-white dark:hover:bg-white/5' }}"
                            title="Approval & Audit Log"
                        >
                            <svg class="w-5 h-5 flex-shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2m-6 9l2 2 4-4" />
                            </svg>
                            <span class="sidebar-label">Approval &amp; Log</span>
                            @if($pendingApprovalCount > 0)
                                <span class="sidebar-badge ml-auto text-[11px] font-bold text-white bg-up-red px-1.5 py-0.5 rounded-full">{{ $pendingApprovalCount }}</span>
                            @endif
                            <svg class="sidebar-chevron {{ $pendingApprovalCount > 0 ? 'ml-1.5' : 'ml-auto' }} w-4 h-4 transition-transform duration-200" :class="{ 'rotate-180': isDropdownOpen('approval') }" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7" />
                            </svg>
                        </button>
                        <div x-show="isDropdownOpen('approval')"
                             x-collapse
                             class="sidebar-submenu ml-4 pl-3.5 my-1 space-y-1 border-l border-black/10 dark:border-white/10">
                            @can('approve-workflow')
                                <a href="/app/approvals" class="flex items-center justify-between px-3 py-2 rounded-lg text-xs font-medium transition-colors {{ request()->is('app/approvals*') ? 'bg-up-primary text-white shadow-sm shadow-up-primary/30 font-semibold' : 'text-ink-400 hover:text-ink-900 hover:bg-black/5 dark:hover:text-white dark:hover:bg-white/5' }}">
                                    <div class="flex items-center gap-2.5">
                                        <span class="w-1.5 h-1.5 rounded-full {{ request()->is('app/approvals*') ? 'bg-white' : 'bg-up-mint/70' }}"></span>
                                        <span>Inbox Approval</span>
                                    </div>
                                    @if($pendingApprovalCount > 0)
                                        <span class="px-1.5 py-0.5 rounded-full text-[11px] font-mono font-bold bg-up-red text-white">
                                            {{ $pendingApprovalCount }}
                                        </span>
                                    @endif
                                </a>
                            @endcan

                            @can('lihat-audit-log')
                                <a href="/app/audit-log" class="flex items-center gap-2.5 px-3 py-2 rounded-lg text-xs font-medium transition-colors {{ request()->is('app/audit-log*') ? 'bg-up-primary text-white shadow-sm shadow-up-primary/30 font-semibold' : 'text-ink-400 hover:text-ink-900 hover:bg-black/5 dark:hover:text-white dark:hover:bg-white/5' }}">
                                    <span class="w-1.5 h-1.5 rounded-full {{ request()->is('app/audit-log*') ? 'bg-white' : 'bg-up-accent/70' }}"></span>
                                    <span>Audit &amp; Log Aktivitas</span>
                                </a>
                            @endcan
                        </div>
                    </div>
                @endcanany

                <!-- 11. Pengaturan & Sistem -->
                <div class="sidebar-group">
                    <button
                        type="button"
                        @click="toggleDropdown('pengaturan')"
                        class="sidebar-nav-link w-full flex items-center gap-3 px-3.5 py-2.5 rounded-xl text-sm font-medium transition-[transform,background-color,color] duration-150 cursor-pointer active:scale-[0.98] {{ request()->is('app/pengaturan*', 'app/keamanan*', 'app/printer*') ? 'bg-up-primary/15 text-up-primary border border-up-primary/30 dark:bg-up-primary/20 dark:text-white' : 'text-ink-400 hover:text-ink-900 hover:bg-black/5 dark:hover:text-white dark:hover:bg-white/5' }}"
                        title="Pengaturan & Sistem"
                    >
                        <svg class="w-5 h-5 flex-shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 6V4m0 2a2 2 0 100 4m0-4a2 2 0 110 4m-6 8a2 2 0 100-4m0 4a2 2 0 110-4m0 4v2m0-6V4m6 6v10m6-2a2 2 0 100-4m0 4a2 2 0 110-4m0 4v2m0-6V4" /></svg>
                        <span class="sidebar-label">Pengaturan &amp; Sistem</span>
                        <svg class="sidebar-chevron ml-auto w-4 h-4 transition-transform duration-200" :class="{ 'rotate-180': isDropdownOpen('pengaturan') }" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7" /></svg>
                    </button>
                    <div x-show="isDropdownOpen('pengaturan')" x-collapse class="sidebar-submenu ml-4 pl-3.5 my-1 space-y-1 border-l border-black/10 dark:border-white/10">
                        @php
                            $subLinkClass = 'flex items-center gap-2 px-3 py-1.5 rounded-lg text-[11px] font-medium transition-colors';
                            $subLinkIdle = 'text-ink-400 hover:text-ink-900 hover:bg-black/5 dark:hover:text-white dark:hover:bg-white/5';
                            $subLinkActive = 'bg-up-primary text-white font-semibold';
                        @endphp

                        @canany(['pengaturan.manage', 'user.view'])
                        <div x-data="{ open: {{ (request()->is('app/pengaturan*') && (request('tab') === 'users' || request('tab') === 'role' || request('tab') === 'cabang' || !request()->has('tab'))) ? 'true' : 'false' }} }">
                            <button type="button" @click="open = !open" class="w-full flex items-center justify-between px-3 py-2 rounded-lg text-xs font-semibold text-ink-500 dark:text-ink-300 hover:bg-black/5 dark:hover:bg-white/5 cursor-pointer">
                                <span class="flex items-center gap-2"><span class="w-1.5 h-1.5 rounded-full bg-indigo-400"></span>Akses &amp; Pengguna</span>
                                <svg class="w-3.5 h-3.5 transition-transform duration-200" :class="{ 'rotate-90': open }" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5l7 7-7 7" /></svg>
                            </button>
                            <div x-show="open" x-collapse class="ml-3 pl-3 border-l border-black/10 dark:border-white/10 space-y-0.5">
                                <a href="/app/pengaturan?tab=users" class="{{ $subLinkClass }} {{ request('tab') === 'users' ? $subLinkActive : $subLinkIdle }}">Manajemen Pengguna</a>
                                <a href="/app/pengaturan?tab=role" class="{{ $subLinkClass }} {{ request('tab') === 'role' ? $subLinkActive : $subLinkIdle }}">Role &amp; Hak Akses</a>
                                <a href="/app/pengaturan?tab=cabang" class="{{ $subLinkClass }} {{ request('tab') === 'cabang' ? $subLinkActive : $subLinkIdle }}">Cabang, Gudang &amp; Rak</a>
                            </div>
                        </div>
                        @endcanany

                        @can('pengaturan.manage')
                        <div x-data="{ open: {{ (in_array(request('tab'), ['master_produk', 'export_import']) || request()->routeIs('pengaturan.web-konsumen')) ? 'true' : 'false' }} }">
                            <button type="button" @click="open = !open" class="w-full flex items-center justify-between px-3 py-2 rounded-lg text-xs font-semibold text-ink-500 dark:text-ink-300 hover:bg-black/5 dark:hover:bg-white/5 cursor-pointer">
                                <span class="flex items-center gap-2"><span class="w-1.5 h-1.5 rounded-full bg-sky-400"></span>Katalog &amp; Master Part</span>
                                <svg class="w-3.5 h-3.5 transition-transform duration-200" :class="{ 'rotate-90': open }" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5l7 7-7 7" /></svg>
                            </button>
                            <div x-show="open" x-collapse class="ml-3 pl-3 border-l border-black/10 dark:border-white/10 space-y-0.5">
                                <a href="/app/pengaturan?tab=master_produk&amp;sub=kategori" class="{{ $subLinkClass }} {{ request('sub') === 'kategori' ? $subLinkActive : $subLinkIdle }}">Kategori Produk</a>
                                <a href="/app/pengaturan?tab=master_produk&amp;sub=brand" class="{{ $subLinkClass }} {{ request('sub') === 'brand' ? $subLinkActive : $subLinkIdle }}">Brand Part</a>
                                <a href="/app/pengaturan?tab=master_produk&amp;sub=kualitas" class="{{ $subLinkClass }} {{ request('sub') === 'kualitas' ? $subLinkActive : $subLinkIdle }}">Kualitas / Grade</a>
                                <a href="/app/pengaturan?tab=master_produk&amp;sub=satuan" class="{{ $subLinkClass }} {{ request('sub') === 'satuan' ? $subLinkActive : $subLinkIdle }}">Satuan Unit</a>
                                <a href="/app/pengaturan?tab=master_produk&amp;sub=kondisi" class="{{ $subLinkClass }} {{ request('sub') === 'kondisi' ? $subLinkActive : $subLinkIdle }}">Kondisi Barang</a>
                                <a href="/app/pengaturan?tab=master_produk&amp;sub=tipe_hp" class="{{ $subLinkClass }} {{ request('sub') === 'tipe_hp' ? $subLinkActive : $subLinkIdle }}">Tipe HP</a>
                                <a href="/app/pengaturan?tab=export_import" class="{{ $subLinkClass }} {{ request('tab') === 'export_import' ? $subLinkActive : $subLinkIdle }}">Export &amp; Import Master</a>
                                <a href="{{ route('pengaturan.web-konsumen') }}" class="{{ $subLinkClass }} {{ request()->routeIs('pengaturan.web-konsumen') ? $subLinkActive : $subLinkIdle }}">Toko &amp; Web Konsumen (CMS)</a>
                            </div>
                        </div>

                        <div x-data="{ open: {{ in_array(request('tab'), ['loyalitas', 'pajak', 'qris']) ? 'true' : 'false' }} }">
                            <button type="button" @click="open = !open" class="w-full flex items-center justify-between px-3 py-2 rounded-lg text-xs font-semibold text-ink-500 dark:text-ink-300 hover:bg-black/5 dark:hover:bg-white/5 cursor-pointer">
                                <span class="flex items-center gap-2"><span class="w-1.5 h-1.5 rounded-full bg-emerald-400"></span>Kebijakan Bisnis</span>
                                <svg class="w-3.5 h-3.5 transition-transform duration-200" :class="{ 'rotate-90': open }" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5l7 7-7 7" /></svg>
                            </button>
                            <div x-show="open" x-collapse class="ml-3 pl-3 border-l border-black/10 dark:border-white/10 space-y-0.5">
                                <a href="/app/pengaturan?tab=loyalitas" class="{{ $subLinkClass }} {{ request('tab') === 'loyalitas' ? $subLinkActive : $subLinkIdle }}">Loyalitas &amp; Komisi</a>
                                <a href="/app/pengaturan?tab=pajak" class="{{ $subLinkClass }} {{ request('tab') === 'pajak' ? $subLinkActive : $subLinkIdle }}">Pajak &amp; PPN</a>
                                <a href="/app/pengaturan?tab=qris" class="{{ $subLinkClass }} {{ request('tab') === 'qris' ? $subLinkActive : $subLinkIdle }}">QRIS Toko</a>
                            </div>
                        </div>

                        <div x-data="{ open: {{ (request('tab') === 'master' || request()->route('sub')) ? 'true' : 'false' }} }">
                            <button type="button" @click="open = !open" class="w-full flex items-center justify-between px-3 py-2 rounded-lg text-xs font-semibold text-ink-500 dark:text-ink-300 hover:bg-black/5 dark:hover:bg-white/5 cursor-pointer">
                                <span class="flex items-center gap-2"><span class="w-1.5 h-1.5 rounded-full bg-up-amber"></span>Operasional &amp; Periferal</span>
                                <svg class="w-3.5 h-3.5 transition-transform duration-200" :class="{ 'rotate-90': open }" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5l7 7-7 7" /></svg>
                            </button>
                            <div x-show="open" x-collapse class="ml-3 pl-3 border-l border-black/10 dark:border-white/10 space-y-0.5">
                                <a href="/app/pengaturan?tab=master" class="{{ $subLinkClass }} {{ request('tab') === 'master' ? $subLinkActive : $subLinkIdle }}">Master Servis &amp; Garansi</a>
                                <div x-data="{ openPrinter: {{ request()->route('sub') ? 'true' : 'false' }} }">
                                    <button type="button" @click="openPrinter = !openPrinter" class="w-full flex items-center justify-between px-3 py-1.5 rounded-lg text-[11px] font-semibold text-ink-500 dark:text-ink-300 hover:bg-black/5 dark:hover:bg-white/5 cursor-pointer">
                                        <span class="flex items-center gap-2"><span class="w-1.5 h-1.5 rounded-full bg-up-mint"></span>Printer &amp; Cetak</span>
                                        <svg class="w-3.5 h-3.5 transition-transform duration-200" :class="{ 'rotate-90': openPrinter }" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5l7 7-7 7" /></svg>
                                    </button>
                                    <div x-show="openPrinter" x-collapse class="ml-3 pl-3 border-l border-black/10 dark:border-white/10 space-y-0.5">
                                        <a href="{{ route('printer.sub', ['sub' => 'struk']) }}" class="{{ $subLinkClass }} {{ request()->route('sub') === 'struk' ? $subLinkActive : $subLinkIdle }}">Template Struk</a>
                                        <a href="{{ route('printer.sub', ['sub' => 'label']) }}" class="{{ $subLinkClass }} {{ request()->route('sub') === 'label' ? $subLinkActive : $subLinkIdle }}">Label Barcode &amp; QR</a>
                                        <a href="{{ route('printer.sub', ['sub' => 'wms_doc']) }}" class="{{ $subLinkClass }} {{ request()->route('sub') === 'wms_doc' ? $subLinkActive : $subLinkIdle }}">Dokumen WMS</a>
                                        <a href="{{ route('printer.sub', ['sub' => 'hr_slip']) }}" class="{{ $subLinkClass }} {{ request()->route('sub') === 'hr_slip' ? $subLinkActive : $subLinkIdle }}">Slip Gaji HR</a>
                                        <a href="{{ route('printer.sub', ['sub' => 'laporan']) }}" class="{{ $subLinkClass }} {{ request()->route('sub') === 'laporan' ? $subLinkActive : $subLinkIdle }}">Laporan Keuangan</a>
                                        <a href="{{ route('printer.sub', ['sub' => 'pengiriman']) }}" class="{{ $subLinkClass }} {{ request()->route('sub') === 'pengiriman' ? $subLinkActive : $subLinkIdle }}">Label Pengiriman</a>
                                    </div>
                                </div>
                            </div>
                        </div>

                        <div x-data="{ open: {{ request('tab') === 'integrasi' ? 'true' : 'false' }} }">
                            <button type="button" @click="open = !open" class="w-full flex items-center justify-between px-3 py-2 rounded-lg text-xs font-semibold text-ink-500 dark:text-ink-300 hover:bg-black/5 dark:hover:bg-white/5 cursor-pointer">
                                <span class="flex items-center gap-2"><span class="w-1.5 h-1.5 rounded-full bg-blue-400"></span>Gateway Integrasi</span>
                                <svg class="w-3.5 h-3.5 transition-transform duration-200" :class="{ 'rotate-90': open }" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5l7 7-7 7" /></svg>
                            </button>
                            <div x-show="open" x-collapse class="ml-3 pl-3 border-l border-black/10 dark:border-white/10 space-y-0.5">
                                <a href="/app/pengaturan?tab=integrasi&amp;sub=wa" class="{{ $subLinkClass }} {{ request('sub') === 'wa' ? $subLinkActive : $subLinkIdle }}">WhatsApp Gateway</a>
                                <a href="/app/pengaturan?tab=integrasi&amp;sub=duitku" class="{{ $subLinkClass }} {{ request('sub') === 'duitku' ? $subLinkActive : $subLinkIdle }}">Payment Gateway Duitku</a>
                                <a href="/app/pengaturan?tab=integrasi&amp;sub=biteship" class="{{ $subLinkClass }} {{ request('sub') === 'biteship' ? $subLinkActive : $subLinkIdle }}">Logistik Biteship</a>
                                <a href="/app/pengaturan?tab=integrasi&amp;sub=hybrid" class="{{ $subLinkClass }} {{ request('sub') === 'hybrid' ? $subLinkActive : $subLinkIdle }}">Hybrid Sync (Lokal &amp; Cloud)</a>
                                <a href="{{ route('sync.dashboard') }}" class="{{ $subLinkClass }} {{ request()->routeIs('sync.dashboard') ? $subLinkActive : $subLinkIdle }}">Status Sinkronisasi</a>
                            </div>
                        </div>

                        <div x-data="{ open: {{ (in_array(request('tab'), ['database', 'jaringan', 'tema', 'keamanan']) || request()->is('app/audit-log*')) ? 'true' : 'false' }} }">
                            <button type="button" @click="open = !open" class="w-full flex items-center justify-between px-3 py-2 rounded-lg text-xs font-semibold text-ink-500 dark:text-ink-300 hover:bg-black/5 dark:hover:bg-white/5 cursor-pointer">
                                <span class="flex items-center gap-2"><span class="w-1.5 h-1.5 rounded-full bg-purple-400"></span>Sistem &amp; Keamanan</span>
                                <svg class="w-3.5 h-3.5 transition-transform duration-200" :class="{ 'rotate-90': open }" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5l7 7-7 7" /></svg>
                            </button>
                            <div x-show="open" x-collapse class="ml-3 pl-3 border-l border-black/10 dark:border-white/10 space-y-0.5">
                                <a href="/app/pengaturan?tab=database" class="{{ $subLinkClass }} {{ request('tab') === 'database' ? $subLinkActive : $subLinkIdle }}">Database &amp; Backup</a>
                                <a href="/app/pengaturan?tab=jaringan" class="{{ $subLinkClass }} {{ request('tab') === 'jaringan' ? $subLinkActive : $subLinkIdle }}">Jaringan &amp; Domain</a>
                                <a href="/app/pengaturan?tab=tema" class="{{ $subLinkClass }} {{ request('tab') === 'tema' ? $subLinkActive : $subLinkIdle }}">Tema &amp; Palet</a>
                                <a href="/app/pengaturan?tab=keamanan" class="{{ $subLinkClass }} {{ request('tab') === 'keamanan' ? $subLinkActive : $subLinkIdle }}">Keamanan &amp; 2FA</a>
                                <a href="/app/audit-log" class="{{ $subLinkClass }} {{ request()->is('app/audit-log*') ? $subLinkActive : $subLinkIdle }}">Audit Trail</a>
                            </div>
                        </div>
                        @endcan
                    </div>
                </div>
                @endif
            </nav>

            <!-- User Footer -->
            <div class="sidebar-user p-3 border-t border-[var(--up-border-subtle)] bg-[var(--up-bg-surface-elevated)]/40">
                <div class="flex items-center justify-between gap-2.5 p-1 rounded-2xl transition-colors">
                    <div class="flex items-center gap-3 overflow-hidden min-w-0">
                        <div class="w-9 h-9 rounded-xl bg-gradient-to-tr from-up-primary to-indigo-500 text-white flex items-center justify-center font-bold text-sm flex-shrink-0 shadow-sm shadow-up-primary/20">
                            {{ substr(auth()->user()?->name ?? 'A', 0, 1) }}
                        </div>
                        <div class="sidebar-user-meta overflow-hidden">
                            <p class="text-xs font-bold text-ink-900 dark:text-ink-100 truncate tracking-tight">{{ auth()->user()?->name ?? 'Staff Kasir' }}</p>
                            <p class="text-[11px] text-ink-500 dark:text-ink-400 font-medium capitalize truncate">{{ auth()->user()?->getRoleNames()->first() ?? 'Admin Toko' }}</p>
                        </div>
                    </div>

                    <form action="{{ route('logout') }}" method="POST" class="flex-shrink-0">
                        @csrf
                        <button type="submit" title="Keluar / Logout" aria-label="Keluar / Logout" class="p-2 text-ink-400 hover:text-up-red rounded-xl hover:bg-up-red/10 dark:hover:bg-up-red/15 transition-[color,background-color] cursor-pointer">
                            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 16l4-4m0 0l-4-4m4 4H7m6 4v1a3 3 0 01-3 3H6a3 3 0 01-3-3V7a3 3 0 013-3h4a3 3 0 013 3v1" />
                            </svg>
                        </button>
                    </form>
                </div>
            </div>
        </aside>

        <!-- Main Content Area -->
        <div class="flex-1 flex flex-col min-w-0 overflow-hidden bg-[var(--up-bg-root)]">
            <!-- Top App Bar (z-20: sejajar dengan halaman & di belakang sidebar mobile z-[70]) -->
            <header id="backoffice-topbar" class="h-12 sm:h-14 border-b border-[var(--up-border-subtle)] bg-[var(--up-bg-surface)] px-2.5 sm:px-4 lg:px-6 flex items-center justify-between z-20 relative">
                <div class="flex items-center gap-1.5 sm:gap-3 min-w-0 flex-1 sm:flex-initial mr-1 sm:mr-0">
                    <!-- Menu Button: <768 toggle drawer · >=768 toggle collapse icon-rail (persist) -->
                    <button @click="toggleSidebar()"
                            class="p-1.5 sm:p-2 rounded-xl text-ink-500 dark:text-ink-300 hover:bg-black/5 dark:hover:bg-white/5 hover:text-ink-900 dark:hover:text-white active:scale-95 transition cursor-pointer flex-shrink-0"
                            aria-label="Toggle menu"
                            aria-expanded="false"
                            :aria-expanded="(isMobile ? sidebarOpen : sidebarCollapsed).toString()">
                        <svg class="w-5 h-5 sm:w-6 sm:h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24"
                             :class="{ 'rotate-90': (isMobile ? sidebarOpen : sidebarCollapsed) }">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                  d="M4 6h16M4 12h16M4 18h16" />
                        </svg>
                    </button>
                    @php
                        $resolvedHeader = $header ?? null;
                        if (! $resolvedHeader || $resolvedHeader === 'ERP') {
                            $resolvedHeader = match (true) {
                                request()->is('app/dashboard*') => 'Dashboard',
                                request()->is('app/pos/semua-transaksi*') => 'Semua Transaksi (Baca Saja)',
                                request()->is('app/pos/riwayat*') => 'Riwayat Transaksi',
                                request()->is('app/pos/pesanan-online*') => 'Pesanan Online',
                                request()->is('app/pos/retur*') => 'Retur Konsumen',
                                request()->is('app/pos*') => 'Kasir Point of Sale (POS)',
                                request()->is('app/servis*') => 'Servis HP (Kanban)',
                                request()->is('app/wms/cycle-count*') => 'Cycle Count Otomatis',
                                request()->is('app/wms*') => 'Gudang & Manajemen Stok (WMS)',
                                request()->is('app/crm/leads*') => 'Lead Pipeline',
                                request()->is('app/crm*') => 'CRM & Membership',
                                request()->is('app/reseller*') => 'Reseller & Komisi',
                                request()->is('app/akunting/aset*') => 'Aset Tetap & Depresiasi',
                                request()->is('app/akunting*') => 'Akunting & Keuangan',
                                request()->is('app/laporan-pajak*') => 'Laporan Pajak Bulanan',
                                request()->is('app/laporan/nomor-seri*') => 'Laporan Histori Nomor Seri',
                                request()->is('app/laporan*') => 'Laporan & Analitik',
                                request()->is('app/hr/absensi*') => 'Absensi, Shift & KPI',
                                request()->is('app/hr/payroll*') => 'Payroll Karyawan',
                                request()->is('app/hr/saya*') => 'Portal Karyawan',
                                request()->is('app/hr/komisi-skema*') => 'Skema Komisi Multi-Aktor',
                                request()->is('app/hr/bagi-hasil*') => 'Bagi Hasil Teknisi',
                                request()->is('app/hr*') => 'HR & Payroll',
                                request()->is('app/omnichannel*') => 'Omnichannel Command Center',
                                request()->is('app/approvals*') => 'Approval Inbox',
                                request()->is('app/keamanan/dua-faktor*') => 'Keamanan Akun & 2FA',
                                request()->is('app/keamanan/sesi*') => 'Sesi Perangkat',
                                request()->is('app/audit-log*') => 'Audit Trail & Log',
                                request()->routeIs('pengaturan.web-konsumen') => 'Toko & Web Konsumen',
                                request()->is('app/pengaturan*') => 'Pengaturan & Sistem',
                                default => config('app.name', 'UTEParts').' ERP',
                            };
                        }
                    @endphp
                    <h2 class="text-xl sm:text-2xl font-display font-bold text-ink-900 dark:text-white tracking-tight truncate max-w-[160px] xs:max-w-[220px] sm:max-w-none">{{ $resolvedHeader }}</h2>
                </div>

                <!-- Shortcuts, Install Button & Status Indicator -->
                <div class="flex items-center gap-1 sm:gap-1.5 lg:gap-2 flex-shrink-0">
                    <div class="hidden sm:block">
                        <x-ui.pwa-install-prompt variant="button" />
                    </div>

                    @if(request()->routeIs('pos*'))
                        <div class="hidden lg:flex items-center gap-2 text-xs text-ink-400">
                            <span class="px-1.5 py-0.5 rounded bg-black/5 border border-black/10 dark:bg-white/5 dark:border-white/10 font-mono text-[11px]">F2</span>
                            <span>Cari</span>
                            <span class="mx-1 text-ink-600 dark:text-white/20">|</span>
                            <span class="px-1.5 py-0.5 rounded bg-black/5 border border-black/10 dark:bg-white/5 dark:border-white/10 font-mono text-[11px]">F4</span>
                            <span>Bayar</span>
                            <span class="mx-1 text-ink-600 dark:text-white/20">|</span>
                            <span class="px-1.5 py-0.5 rounded bg-black/5 border border-black/10 dark:bg-white/5 dark:border-white/10 font-mono text-[11px]">ESC</span>
                            <span>Batal</span>
                        </div>

                        <div class="h-4 w-[1px] bg-black/10 dark:bg-white/10 hidden lg:block"></div>
                    @endif

                    <!-- Online Status Indicator: Static Mint Dot -->
                    <div class="flex items-center gap-1.5 text-xs font-medium text-up-mint px-1 py-1 shrink-0" title="Status Database & Sistem Online">
                        <span class="inline-flex rounded-full h-2 w-2 bg-up-mint shrink-0" aria-hidden="true"></span>
                        <span class="hidden xl:inline text-xs font-semibold">DB Online</span>
                    </div>

                    {{-- Atur Rak hanya relevan di halaman master produk --}}
                    @if(request()->is('app/wms/produk*'))
                        @canany(['pengaturan.manage', 'user.view'])
                            <a href="/app/pengaturan?tab=cabang" wire:navigate
                               class="hidden sm:inline-flex items-center gap-1.5 px-2.5 py-1.5 rounded-lg border border-[var(--up-glass-border)] bg-[var(--up-glass-bg)] text-[var(--up-text-main)] text-[11px] font-bold hover:border-[var(--up-primary)] transition cursor-pointer whitespace-nowrap"
                               title="Kelola Lokasi Rak di Pengaturan">
                                <svg class="w-3.5 h-3.5 flex-shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.75"><path stroke-linecap="round" stroke-linejoin="round" d="M4 6h16M4 12h16M4 18h16M7 6v12M17 6v12"/></svg>
                                <span>Atur Rak</span>
                            </a>
                        @endcanany
                    @endif

                    @can('wms.create')
                        @if(request()->is('app/wms/produk*'))
                            <button type="button"
                                    onclick="window.Livewire && Livewire.dispatch('wms-produk-modal')"
                                    class="hidden sm:inline-flex items-center gap-1.5 px-2.5 py-1.5 rounded-lg bg-up-mint text-ink-950 text-[11px] font-bold hover:opacity-90 active:scale-95 transition cursor-pointer whitespace-nowrap"
                                    title="Tambah produk baru">
                                <span class="text-sm leading-none">+</span><span>Tambah Produk</span>
                            </button>
                        @endif
                    @endcan

                    @if(config('sync.enabled'))
                        <x-ui.sync-badge :icon-only="true" :detail-url="route('sync.dashboard')" class="shrink-0" />

                        <!-- Hybrid Sync Node Role Badge -->
                        <div class="hidden lg:inline-flex items-center gap-1.5 px-2.5 py-1 rounded-xl border text-xs font-semibold uppercase tracking-wider max-w-[140px] truncate {{ config('sync.node_role') === 'primary_store' ? 'bg-up-primary/10 text-up-primary border-up-primary/25' : 'bg-sky-500/10 text-sky-700 dark:text-sky-400 border-sky-500/25' }}" title="Node: {{ config('sync.node_id') }} ({{ config('sync.node_role') }})">
                            <span class="truncate">{{ config('sync.node_role') === 'primary_store' ? 'Client · '.strtoupper((string) config('sync.node_id')) : 'Cloud · '.strtoupper((string) config('app.name', 'BREMSPACE')) }}</span>
                        </div>
                    @endif

                    @can('pengaturan.manage')
                        <!-- Clear Cache Quick Button -->
                        <button type="button"
                                x-data="{ busy: false, clear() { if (this.busy) return; this.busy = true; fetch('{{ route('system.clear-cache') }}', { method: 'POST', headers: { 'X-CSRF-TOKEN': '{{ csrf_token() }}', 'Accept': 'application/json' } }).then(r => r.json()).then(j => { if (window.showToast) window.showToast(j.message || 'Cache dibersihkan', j.success ? 'success' : 'error'); }).catch(() => { if (window.showToast) window.showToast('Gagal membersihkan cache', 'error'); }).finally(() => { this.busy = false; }); } }"
                                @click="clear()"
                                :disabled="busy"
                                title="Bersihkan cache aplikasi, rute, view, konfigurasi, dan OPcache server"
                                class="hidden md:flex items-center gap-1.5 px-2.5 py-1.5 rounded-xl bg-up-amber/10 hover:bg-up-amber/20 text-up-amber border border-up-amber/30 text-[11px] font-bold transition flex-shrink-0 disabled:opacity-60">
                            <svg class="w-3.5 h-3.5" :class="{ 'animate-spin': busy }" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 10V3L4 14h7v7l9-11h-7z"/>
                            </svg>
                            <span>Clear Cache</span>
                        </button>

                        <!-- Cek Update Quick Button -->
                        <a href="/app/pengaturan?tab=database&check_update=1"
                           title="Cek Pembaruan Aplikasi dari GitHub"
                           class="hidden md:flex items-center gap-1.5 px-2.5 py-1.5 rounded-xl bg-up-primary/10 hover:bg-up-primary/20 text-up-primary border border-up-primary/30 text-[11px] font-bold transition flex-shrink-0">
                            <svg class="w-3.5 h-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 4v5h.582m15.356 2A8.001 8.001 0 004.582 9m0 0H9m11 11v-5h-.581m0 0a8.003 8.003 0 01-15.357-2m15.357 2H15" />
                            </svg>
                            <span>Cek Update</span>
                        </a>
                    @endcan

                    <!-- [2026] Font Size Switcher (Hidden on mobile to save space) -->
                    <div class="hidden sm:block relative flex-shrink-0" x-data="fontSizeManager()" @click.outside="open = false">
                        <button type="button" @click="open = !open"
                                title="Ukuran Font" aria-label="Ukuran Font"
                                class="p-1.5 sm:p-2 rounded-xl text-ink-500 hover:bg-black/5 hover:text-ink-900 dark:text-ink-300 dark:hover:bg-white/5 dark:hover:text-white transition-colors cursor-pointer flex items-center justify-center gap-0.5 sm:gap-1 min-w-[38px] min-h-[38px]">
                            <span class="font-bold text-xs tracking-tighter">A<span class="text-[11px] font-normal">A</span></span>
                            <span class="hidden md:inline-block text-[11px] uppercase font-mono px-1 py-0.5 rounded bg-black/5 dark:bg-white/10" x-text="size"></span>
                        </button>

                        <div x-show="open" x-cloak
                             x-transition:enter="transition-[transform,opacity] ease-[cubic-bezier(0.23,1,0.32,1)] duration-150"
                             x-transition:enter-start="opacity-0 scale-95 -translate-y-1"
                             x-transition:enter-end="opacity-100 scale-100 translate-y-0"
                             x-transition:leave="transition-[transform,opacity] ease-[cubic-bezier(0.23,1,0.32,1)] duration-110"
                             x-transition:leave-start="opacity-100 scale-100 translate-y-0"
                             x-transition:leave-end="opacity-0 scale-95 -translate-y-1"
                             class="absolute right-0 mt-2 w-48 origin-top-right py-2 rounded-2xl bg-white dark:bg-[#0F172A] border border-ink-200/80 dark:border-white/10 shadow-xl z-50">
                            <div class="px-3 py-1 text-[11px] font-semibold text-ink-400 uppercase tracking-wider">
                                Ukuran Font
                            </div>
                            <template x-for="item in sizes" :key="item.id">
                                <button type="button" @click="setSize(item.id)"
                                        class="w-full px-3 py-2 text-left text-xs flex items-center justify-between transition-colors hover:bg-black/5 dark:hover:bg-white/5"
                                        :class="size === item.id ? 'font-bold text-up-primary' : 'text-ink-700 dark:text-ink-300'">
                                    <div class="flex items-center gap-2">
                                        <span x-text="item.label"></span>
                                        <span class="text-[11px] text-ink-400 font-mono" x-text="'(' + item.px + ')'"></span>
                                    </div>
                                    <span x-show="size === item.id" class="w-1.5 h-1.5 rounded-full bg-up-primary"></span>
                                </button>
                            </template>
                        </div>
                    </div>

                    <!-- [2026] Pusat Notifikasi Aktif -->
                    @auth
                        @livewire(\App\Modules\Notifikasi\Livewire\NotificationCenter::class)
                    @endauth

                    <!-- [T-32] Screen Wake Lock Toggle (Hidden on mobile) -->
                    @if(request()->routeIs('pos*'))
                        <div x-data="screenWakeLock()" x-init="init()" x-show="isSupported" class="hidden sm:block flex-shrink-0" x-cloak>
                            <button
                                type="button"
                                @click="toggle()"
                                :class="isActive ? 'bg-up-mint/20 text-up-mint border-up-mint/40 dark:bg-up-mint/25' : 'text-ink-500 hover:text-ink-900 dark:text-ink-300 dark:hover:text-white hover:bg-black/5 dark:hover:bg-white/5 border-transparent'"
                                class="p-1.5 sm:p-2 rounded-xl border transition flex items-center justify-center gap-1 sm:gap-1.5 cursor-pointer min-w-[34px] min-h-[34px] sm:min-w-[38px] sm:min-h-[38px]"
                                :title="isActive ? 'Layar selalu menyala (Aktif) - Klik untuk matikan' : 'Kunci Layar: Cegah layar mati / sleep saat kasir & operasional'"
                                aria-label="Kunci Layar Tetap Menyala"
                            >
                                <svg class="w-5 h-5 sm:w-5.5 sm:h-5.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 18h.01M7 21h10a2 2 0 002-2V5a2 2 0 00-2-2H7a2 2 0 00-2 2v14a2 2 0 002 2z"/>
                                </svg>
                                <span class="text-[11px] font-bold hidden xl:inline" x-text="isActive ? 'Layar ON' : 'Kunci Layar'"></span>
                            </button>
                        </div>
                    @endif
                </div>
            </header>

            <!-- Page Content -->
            <main id="main-content" tabindex="-1" class="flex-1 min-h-0 {{ request()->is('app/pos') ? 'overflow-hidden md:overflow-y-auto p-1 sm:p-2.5 pb-2 md:pb-2 flex flex-col' : 'overflow-y-auto overflow-x-hidden p-2.5 sm:p-4 lg:p-6 pb-24 md:pb-6' }} bg-transparent outline-none min-w-0 w-full max-w-full">
                {{-- [F1-3] Banner paksa setup 2FA untuk role wajib (tanpa lock-out, bisa skip per sesi/disimpan) --}}
                @if(auth()->check() && auth()->user()->requiresTwoFactor() && ! auth()->user()->hasEnabledTwoFactor() && ! request()->routeIs('two-factor.*') && ! request()->is('app/pos*'))
                    <div x-data="{
                            dismissed: (localStorage.getItem('dismiss_2fa_banner_{{ auth()->id() }}') === '1' || sessionStorage.getItem('dismiss_2fa_banner') === '1'),
                            dismiss() {
                                this.dismissed = true;
                                try {
                                    localStorage.setItem('dismiss_2fa_banner_{{ auth()->id() }}', '1');
                                    sessionStorage.setItem('dismiss_2fa_banner', '1');
                                } catch (e) {}
                            }
                         }"
                         x-show="!dismissed"
                         x-cloak
                         class="mb-4 p-3 sm:p-3.5 rounded-xl bg-up-amber/15 border border-up-amber/30 text-up-amber text-xs sm:text-sm font-medium flex items-center justify-between gap-2.5 sm:gap-3">
                        <div class="flex items-center gap-2 min-w-0">
                            <svg class="w-4 h-4 flex-shrink-0 text-up-amber" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z"/>
                            </svg>
                            <span class="truncate sm:whitespace-normal">Keamanan akun: aktifkan verifikasi 2FA untuk role Anda.</span>
                        </div>
                        <div class="flex items-center gap-1.5 sm:gap-2 flex-shrink-0">
                            <a href="{{ route('two-factor.setup') }}" class="px-2.5 py-1 sm:px-3 sm:py-1.5 rounded-lg bg-up-amber text-ink-950 text-xs font-bold hover:opacity-90 transition-opacity whitespace-nowrap">
                                Aktifkan 2FA
                            </a>
                            <button type="button"
                                    @click="dismiss()"
                                    class="p-1 rounded-lg text-up-amber/70 hover:text-up-amber hover:bg-up-amber/20 transition-colors cursor-pointer"
                                    aria-label="Tutup notifikasi"
                                    title="Lewati untuk sekarang">
                                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/>
                                </svg>
                            </button>
                        </div>
                    </div>
                @endif

                {{ $slot }}
            </main>

            <!-- Floating Pill Top-Right saat Sidebar Mobile Terbuka (bersebrangan dengan sidebar kiri) -->
            <div
                x-show="isMobile && sidebarOpen"
                x-cloak
                x-transition:enter="transition-[transform,opacity] duration-180 ease-[cubic-bezier(0.23,1,0.32,1)]"
                x-transition:enter-start="opacity-0 translate-x-3 scale-95"
                x-transition:enter-end="opacity-100 translate-x-0 scale-100"
                x-transition:leave="transition-[transform,opacity] duration-140 ease-[cubic-bezier(0.23,1,0.32,1)]"
                x-transition:leave-start="opacity-100 translate-x-0 scale-100"
                x-transition:leave-end="opacity-0 translate-x-3 scale-95"
                class="md:hidden fixed top-[max(env(safe-area-inset-top),0.625rem)] right-3 z-[90] flex items-center gap-1 p-1 rounded-full bg-up-bg-surface border border-up-border shadow-lg"
            >
                <button
                    type="button"
                    @click="sidebarOpen = false"
                    aria-label="Tutup menu sidebar"
                    class="w-11 h-11 min-h-[44px] min-w-[44px] rounded-full flex items-center justify-center text-up-text hover:bg-up-bg-hover active:scale-95 transition-colors cursor-pointer"
                >
                    <svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M4 6h16M4 12h16M4 18h16" />
                    </svg>
                </button>
            </div>

            <!-- Backoffice Floating Pill Mobile Dock (md:hidden, disembunyikan di POS kasir & saat sidebar dibuka) -->
            @if(!request()->is('app/pos*'))
            <div x-show="!sidebarOpen"
                 x-transition:enter="transition-[transform,opacity] duration-180 ease-[cubic-bezier(0.23,1,0.32,1)]"
                 x-transition:enter-start="opacity-0 translate-y-4"
                 x-transition:enter-end="opacity-100 translate-y-0"
                 x-transition:leave="transition-[transform,opacity] duration-140 ease-[cubic-bezier(0.23,1,0.32,1)]"
                 x-transition:leave-start="opacity-100 translate-y-0"
                 x-transition:leave-end="opacity-0 translate-y-4"
                 class="md:hidden fixed bottom-3 inset-x-0 w-full flex justify-center px-4 z-40 pointer-events-none"
                 style="padding-bottom: max(env(safe-area-inset-bottom, 0px), 0.25rem);">
                <nav class="pointer-events-auto bg-white dark:bg-ink-950 border border-ink-200/90 dark:border-white/15 shadow-[0_12px_36px_rgba(0,0,0,0.18)] dark:shadow-[0_16px_40px_rgba(0,0,0,0.7)] rounded-full px-2 py-1 flex items-center justify-between gap-0.5 sm:gap-1 max-w-sm w-full mx-auto">
                    <a href="/app/dashboard"
                       class="group relative flex-1 flex flex-col items-center justify-center min-h-[44px] px-1 py-1 rounded-full text-[11px] font-semibold transition-[background-color,color,transform] duration-140 active:scale-[0.93] {{ request()->is('app/dashboard') ? 'text-up-primary dark:text-white bg-up-primary/10 dark:bg-white/10' : 'text-ink-500 dark:text-ink-400 hover:text-ink-900 dark:hover:text-white' }}">
                        <div class="relative flex items-center justify-center">
                            <svg class="w-5 h-5 transition-transform duration-140 group-hover:scale-110" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 12l2-2m0 0l7-7 7 7M5 10v10a1 1 0 001 1h3m10-11l2 2m-2-2v10a1 1 0 01-1 1h-3m-6 0a1 1 0 001-1v-4a1 1 0 011-1h2a1 1 0 011 1v4a1 1 0 001 1m-6 0h6" />
                            </svg>
                        </div>
                        <span class="mt-0.5 tracking-tight text-[11px] truncate">Home</span>
                    </a>

                    @canany(['pos.view', 'pos.view-own', 'pos.create'])
                    <a href="/app/pos"
                       class="group relative flex-1 flex flex-col items-center justify-center min-h-[44px] px-1 py-1 rounded-full text-[11px] font-semibold transition-[background-color,color,transform] duration-140 active:scale-[0.93] {{ request()->is('app/pos*') ? 'text-up-primary dark:text-white bg-up-primary/10 dark:bg-white/10' : 'text-ink-500 dark:text-ink-400 hover:text-ink-900 dark:hover:text-white' }}">
                        <div class="relative flex items-center justify-center">
                            <svg class="w-5 h-5 transition-transform duration-140 group-hover:scale-110" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 7h6m0 10v-3m-3 3h.01M9 17h.01M9 14h.01M12 14h.01M15 11h.01M12 11h.01M9 11h.01M7 21h10a2 2 0 002-2V5a2 2 0 00-2-2H7a2 2 0 00-2 2v14a2 2 0 002 2z" />
                            </svg>
                        </div>
                        <span class="mt-0.5 tracking-tight text-[11px] truncate">Kasir</span>
                    </a>
                    @endcanany

                    @canany(['servis.view', 'servis.create'])
                    <a href="/app/servis"
                       class="group relative flex-1 flex flex-col items-center justify-center min-h-[44px] px-1 py-1 rounded-full text-[11px] font-semibold transition-[background-color,color,transform] duration-140 active:scale-[0.93] {{ request()->is('app/servis*') ? 'text-up-primary dark:text-white bg-up-primary/10 dark:bg-white/10' : 'text-ink-500 dark:text-ink-400 hover:text-ink-900 dark:hover:text-white' }}">
                        <div class="relative flex items-center justify-center">
                            <svg class="w-5 h-5 transition-transform duration-140 group-hover:scale-110" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10.325 4.317c.426-1.756 2.924-1.756 3.35 0a1.724 1.724 0 002.573 1.066c1.543-.94 3.31.826 2.37 2.37a1.724 1.724 0 001.065 2.572c1.756.426 1.756 2.924 0 3.35a1.724 1.724 0 00-1.066 2.573c.94 1.543-.826 3.31-2.37 2.37a1.724 1.724 0 00-2.572 1.065c-.426 1.756-2.924 1.756-3.35 0a1.724 1.724 0 00-2.573-1.066c-1.543.94-3.31-.826-2.37-2.37a1.724 1.724 0 00-1.065-2.572c-1.756-.426-1.756-2.924 0-3.35a1.724 1.724 0 001.066-2.573c-.94-1.543.826-3.31 2.37-2.37.996.608 2.296.07 2.572-1.065z" />
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z" />
                            </svg>
                        </div>
                        <span class="mt-0.5 tracking-tight text-[11px] truncate">Servis</span>
                    </a>
                    @endcanany

                    @can('wms.view')
                    <a href="/app/wms"
                       class="group relative flex-1 flex flex-col items-center justify-center min-h-[44px] px-1 py-1 rounded-full text-[11px] font-semibold transition-[background-color,color,transform] duration-140 active:scale-[0.93] {{ request()->is('app/wms*') ? 'text-up-primary dark:text-white bg-up-primary/10 dark:bg-white/10' : 'text-ink-500 dark:text-ink-400 hover:text-ink-900 dark:hover:text-white' }}">
                        <div class="relative flex items-center justify-center">
                            <svg class="w-5 h-5 transition-transform duration-140 group-hover:scale-110" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M20 7l-8-4-8 4m16 0l-8 4m8-4v10l-8 4m0-10L4 7m8 4v10M4 7v10l8 4" />
                            </svg>
                        </div>
                        <span class="mt-0.5 tracking-tight text-[11px] truncate">WMS</span>
                    </a>
                    @endcan

                    <button type="button" @click="sidebarOpen = true"
                            class="group relative flex-1 flex flex-col items-center justify-center min-h-[44px] px-1 py-1 rounded-full text-[11px] font-semibold text-ink-500 dark:text-ink-400 hover:text-ink-900 dark:hover:text-white transition-[background-color,color,transform] duration-140 active:scale-[0.93] cursor-pointer">
                        <div class="relative flex items-center justify-center">
                            <svg class="w-5 h-5 transition-transform duration-140 group-hover:scale-110" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 6h16M4 12h16M4 18h16" />
                            </svg>
                        </div>
                        <span class="mt-0.5 tracking-tight text-[11px] truncate">Menu</span>
                    </button>
                </nav>
            </div>
            @endif
        </div>
    </div>

    @livewireScripts

    {{-- Komponen yang mendaftarkan Alpine.data lewat @push('scripts') --}}
    @stack('scripts')

    <!-- [T-29] Modal Ganti Cabang — panggil API AUTH-02 lalu reload penuh agar semua modul re-query cabang baru -->
    <div id="branch-switcher-modal" x-cloak x-show="branchModal"
         x-transition:enter="transition-opacity ease-[cubic-bezier(0.23,1,0.32,1)] duration-180"
         x-transition:enter-start="opacity-0"
         x-transition:enter-end="opacity-100"
         x-transition:leave="transition-opacity ease-[cubic-bezier(0.23,1,0.32,1)] duration-140"
         x-transition:leave-start="opacity-100"
         x-transition:leave-end="opacity-0"
         role="dialog" aria-modal="true"
         class="ui-v2 fixed inset-0 z-[95] flex items-end sm:items-center justify-center bg-slate-950/65 sm:p-4"
         @keydown.escape.window="branchModal = false"
         x-data="branchSwitcher()">
        <div x-show="branchModal"
             x-transition:enter="transition-[transform,opacity] ease-[cubic-bezier(0.23,1,0.32,1)] duration-200"
             x-transition:enter-start="opacity-0 translate-y-4 sm:translate-y-0 sm:scale-95"
             x-transition:enter-end="opacity-100 translate-y-0 sm:scale-100"
             x-transition:leave="transition-[transform,opacity] ease-[cubic-bezier(0.23,1,0.32,1)] duration-150"
             x-transition:leave-start="opacity-100 translate-y-0 sm:scale-100"
             x-transition:leave-end="opacity-0 translate-y-4 sm:translate-y-0 sm:scale-95"
             class="w-full max-w-sm bg-up-bg-surface border border-up-border p-5 sm:p-6 rounded-t-2xl sm:rounded-2xl shadow-2xl relative text-up-text pb-[env(safe-area-inset-bottom)] sm:pb-6" @click.outside="branchModal = false">
            <div class="flex items-center justify-between pb-4 mb-4 border-b border-up-border-subtle">
                <h3 class="text-lg font-display font-bold text-up-text">Pilih Cabang Aktif</h3>
                <button type="button" @click="branchModal = false" class="w-11 h-11 min-h-[44px] min-w-[44px] sm:w-9 sm:h-9 sm:min-h-[36px] sm:min-w-[36px] flex items-center justify-center text-up-text-muted hover:text-up-text cursor-pointer rounded-xl hover:bg-up-bg-hover transition-colors" aria-label="Tutup">
                    <svg class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12" />
                    </svg>
                </button>
            </div>

            <p class="text-xs text-up-text-secondary mb-3">Cabang aktif akan dipakai Dashboard, POS, WMS, dan modul lain.</p>

            <div class="space-y-2">
                @foreach($__cabangAksesList as $cb)
                    <button type="button"
                            @click="switchBranch({{ $cb->id }})"
                            class="w-full min-h-[44px] text-left px-4 py-3 rounded-xl border transition-[background-color,border-color,transform] duration-150 cursor-pointer active:scale-[0.98]
                                    {{ session('cabang_id') == $cb->id
                                        ? 'bg-up-primary/12 border-up-primary/45 text-up-primary font-bold'
                                        : 'bg-up-bg-elevated border-up-border text-up-text hover:bg-up-bg-hover' }}"
                            :disabled="switchingBranch === {{ $cb->id }}">
                        <div class="flex items-center justify-between gap-2">
                            <span class="text-sm font-bold">{{ $cb->nama }}</span>
                            <span class="text-[11px] font-mono text-up-text-muted">{{ $cb->kode }}</span>
                        </div>
                        @if($cb->alamat)
                            <span class="text-[11px] text-up-text-secondary block mt-0.5 truncate">{{ $cb->alamat }}</span>
                        @endif
                        @if(session('cabang_id') == $cb->id)
                            <span class="inline-flex items-center gap-1.5 text-[11px] text-up-mint font-bold mt-1">
                                <span class="w-1.5 h-1.5 rounded-full bg-up-mint" aria-hidden="true"></span>
                                Aktif
                            </span>
                        @endif
                        <span x-show="switchingBranch === {{ $cb->id }}" class="text-[11px] text-up-amber font-bold mt-1 block">Beralih...</span>
                    </button>
                @endforeach

                @can('laporan.konsolidasi')
                    <a href="/app/pos/semua-transaksi"
                       class="w-full block text-left px-4 py-3 rounded-xl border border-up-mint/30 bg-up-mint/[0.07] hover:bg-up-mint/[0.14] transition-colors">
                        <div class="flex items-center justify-between">
                            <span class="text-sm font-bold text-ink-900 dark:text-white">Semua Cabang</span>
                            <span class="text-[10px] font-mono font-bold text-up-mint">BACA SAJA</span>
                        </div>
                        <span class="text-[11px] text-ink-400 block mt-0.5">Lihat semua transaksi di node ini. Cabang aktif tidak berubah.</span>
                    </a>
                @endcan
            </div>
        </div>
    </div>

    <script nonce="{{ request()->attributes->get('csp_nonce') }}">
        document.addEventListener('alpine:init', () => {
            // [T-46] Sidebar: drawer (<768) + collapsible icon-rail (>=768) + accordion dropdown
            Alpine.data('sidebarManager', () => ({
                sidebarOpen: false,
                sidebarCollapsed: typeof window.__INITIAL_SIDEBAR_COLLAPSED !== 'undefined' ? window.__INITIAL_SIDEBAR_COLLAPSED : false,
                isMobile: window.innerWidth < 768,
                defaultDropdown: '{{ request()->is('app/dashboard*', 'app/laporan*') ? 'dashboard' : (request()->is('app/pos*', 'app/servis*') ? 'transaksi' : (request()->is('app/wms*') ? 'wms' : (request()->is('app/crm*', 'app/reseller*') ? 'crm' : (request()->is('app/akunting*', 'app/laporan-pajak*') ? 'akunting' : (request()->is('app/hr*') ? 'hr' : (request()->is('app/approvals*', 'app/audit-log*') ? 'approval' : (request()->is('app/pengaturan*', 'app/keamanan*') ? 'pengaturan' : (request()->is('app/omnichannel*') ? 'omnichannel' : '')))))))) }}',
                activeDropdown: '{{ request()->is('app/dashboard*', 'app/laporan*') ? 'dashboard' : (request()->is('app/pos*', 'app/servis*') ? 'transaksi' : (request()->is('app/wms*') ? 'wms' : (request()->is('app/crm*', 'app/reseller*') ? 'crm' : (request()->is('app/akunting*', 'app/laporan-pajak*') ? 'akunting' : (request()->is('app/hr*') ? 'hr' : (request()->is('app/approvals*', 'app/audit-log*') ? 'approval' : (request()->is('app/pengaturan*', 'app/keamanan*') ? 'pengaturan' : (request()->is('app/omnichannel*') ? 'omnichannel' : '')))))))) }}',

                init() {
                    this.isMobile = window.innerWidth < 768;
                    if (typeof window.__INITIAL_SIDEBAR_COLLAPSED !== 'undefined') {
                        this.sidebarCollapsed = window.__INITIAL_SIDEBAR_COLLAPSED;
                    } else {
                        try {
                            const stored = localStorage.getItem('ute-sidebar-md-collapsed');
                            this.sidebarCollapsed = stored === '1';
                        } catch (e) {
                            this.sidebarCollapsed = false;
                        }
                    }

                    document.documentElement.classList.toggle('sidebar-is-collapsed', this.sidebarCollapsed);
                    requestAnimationFrame(() => {
                        document.documentElement.classList.add('sidebar-ready');
                    });

                    try {
                        const savedDropdown = localStorage.getItem('ute-sidebar-active-dropdown');
                        if (savedDropdown !== null) {
                            this.activeDropdown = savedDropdown || null;
                        } else if (this.defaultDropdown) {
                            this.activeDropdown = this.defaultDropdown;
                        }
                    } catch (e) {}
                    
                    // Handle resize: close drawer on mobile when resizing to tablet/desktop
                    window.addEventListener('resize', () => {
                        this.isMobile = window.innerWidth < 768;
                        if (!this.isMobile) {
                            this.sidebarOpen = false;
                        }
                    });
                },

                toggleSidebar() {
                    if (this.isMobile) {
                        this.sidebarOpen = !this.sidebarOpen;
                    } else {
                        this.sidebarCollapsed = !this.sidebarCollapsed;
                        document.documentElement.classList.toggle('sidebar-is-collapsed', this.sidebarCollapsed);
                        try {
                            localStorage.setItem('ute-sidebar-md-collapsed', this.sidebarCollapsed ? '1' : '0');
                        } catch (e) { /* mode privat — abaikan */ }
                    }
                },

                toggleDropdown(name) {
                    if (this.sidebarCollapsed && window.innerWidth >= 768) {
                        this.sidebarCollapsed = false;
                        document.documentElement.classList.remove('sidebar-is-collapsed');
                        try {
                            localStorage.setItem('ute-sidebar-md-collapsed', '0');
                        } catch (e) {}
                        this.activeDropdown = name;
                        try {
                            localStorage.setItem('ute-sidebar-active-dropdown', name || '');
                        } catch (e) {}
                        return;
                    }
                    this.activeDropdown = this.activeDropdown === name ? null : name;
                    try {
                        localStorage.setItem('ute-sidebar-active-dropdown', this.activeDropdown || '');
                    } catch (e) {}
                },

                isDropdownOpen(name) {
                    return this.activeDropdown === name;
                }
            }));

            Alpine.data('branchSwitcher', () => ({
                branchModal: false,
                switchingBranch: null,

                async switchBranch(cabangId) {
                    if (this.switchingBranch) return;
                    this.switchingBranch = cabangId;

                    try {
                        // Call API AUTH-02: POST /api/select-branch
                        const response = await fetch('/api/select-branch', {
                            method: 'POST',
                            headers: {
                                'Content-Type': 'application/json',
                                'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').getAttribute('content'),
                                'Accept': 'application/json',
                            },
                            body: JSON.stringify({ cabang_id: cabangId }),
                            credentials: 'same-origin',
                        });

                        const data = await response.json();

                        if (!response.ok || !data.success) {
                            throw new Error(data.message || 'Gagal beralih cabang');
                        }

                        // Session updated on server, now reload to re-query all modules
                        window.location.reload();
                    } catch (error) {
                        console.error('Branch switch error:', error);
                        alert('Gagal beralih cabang: ' + error.message);
                        this.switchingBranch = null;
                    }
                },
            }));

            // Global event to open modal from sidebar button
            window.addEventListener('open-branch-modal', () => {
                const modalEl = document.getElementById('branch-switcher-modal');
                if (modalEl) {
                    const data = Alpine.$data(modalEl);
                    if (data) data.branchModal = true;
                }
            });

            // Auto-open branch modal if user has multiple cabangs but no session cabang_id
            const cabangCount = parseInt(document.body.getAttribute('data-cabang-count') || '0');
            const cabangId = document.body.getAttribute('data-cabang-id') || '';
            if (cabangCount > 1 && !cabangId) {
                window.dispatchEvent(new CustomEvent('open-branch-modal'));
            }
        });
    </script>
