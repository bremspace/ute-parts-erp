<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}" data-theme="light">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, viewport-fit=cover, interactive-widget=resizes-content">
    <meta name="csrf-token" content="{{ csrf_token() }}">

    <!-- [T-32] Tema: flag zona + status staf untuk themeManager -->
    <script nonce="{{ request()->attributes->get('csp_nonce') }}">
        window.UTE_ZONE = 'marketplace';
        window.UTE_AUTHED = false;
        window.UTE_THEME = null;
    </script>
    <script nonce="{{ request()->attributes->get('csp_nonce') }}">
        // [T-32] Bootstrap tema & ukuran font — terapkan sebelum cat pertama untuk mencegah FOUC
        (function () {
            var pref = null;
            try { pref = localStorage.getItem('ute-theme-marketplace'); } catch (e) {}
            // Toko publik selalu terang kecuali pengguna memilih 'dark' secara eksplisit.
            if (window.UTE_ZONE === 'marketplace' && pref !== 'dark') {
                pref = 'light';
                try { localStorage.setItem('ute-theme-marketplace', 'light'); } catch (e) {}
            }
            if (!pref) pref = window.UTE_THEME;
            if (!pref) pref = window.UTE_ZONE === 'marketplace' ? 'light' : 'dark';
            var dark = pref === 'dark';
            var root = document.documentElement;
            root.dataset.theme = dark ? 'dark' : 'light';
            root.classList.toggle('dark', dark);

            var size = 'md';
            try { size = localStorage.getItem('ute-font-size') || 'md'; } catch (e) {}
            root.dataset.fontSize = size;
        })();
    </script>

    <!-- PWA Meta Tags -->
    <link rel="manifest" href="{{ asset('manifest.json') }}">
    <meta name="theme-color" media="(prefers-color-scheme: light)" content="#5B4FE9">
    <meta name="theme-color" media="(prefers-color-scheme: dark)" content="#070A14">
    <meta name="apple-mobile-web-app-capable" content="yes">
    <meta name="apple-mobile-web-app-status-bar-style" content="black-translucent">
    <meta name="apple-mobile-web-app-title" content="{{ config('app.name', 'UTEParts') }}">
    <link rel="apple-touch-icon" href="{{ asset('icons/icon-192x192.png') }}">
    <link rel="icon" type="image/svg+xml" href="{{ app(\App\Modules\Crm\Services\KonfigurasiService::class)->getAppFavicon() ?: asset('icons/icon.svg') }}">
    <link rel="alternate icon" href="{{ asset('favicon.ico') }}">

    <title>{{ (request()->routeIs('shop.detail') ? ($title ?? config('app.name', 'UTEParts')) : (!empty($webConfig['seo_title'] ?? '') ? $webConfig['seo_title'] : (($title ?? config('app.name', 'UTEParts')) . ' — ' . ($webConfig['hero_headline'] ?? 'Toko Sparepart & Servis')))) }}</title>

    <!-- SEO Best Practices & Structured Metadata (Shopee & Amazon Model) -->
    <meta name="robots" content="index, follow, max-image-preview:large, max-snippet:-1, max-video-preview:-1">
    <link rel="canonical" href="{{ url()->current() }}">
    <meta name="description" content="{{ $metaDescription ?? ($webConfig['hero_subheadline'] ?? 'Pusat suku cadang HP & sparepart berkualitas terpercaya. Tersedia LCD, baterai, flexible, dan sparepart handphone terlengkap bergaransi resmi.') }}">
    <meta name="keywords" content="sparepart hp, lcd touchscreen, baterai handphone, flexible charging, ic power, servis hp, toko sparepart online">

    <!-- OpenGraph Protocol -->
    <meta property="og:locale" content="id_ID">
    <meta property="og:site_name" content="{{ config('app.name', 'UTEParts') }}">
    <meta property="og:type" content="website">
    <meta property="og:title" content="{{ $title ?? config('app.name', 'UTEParts') }}">
    <meta property="og:description" content="{{ $metaDescription ?? ($webConfig['hero_subheadline'] ?? 'Pusat suku cadang HP & sparepart handphone terlengkap berkualitas OEM & Original bergaransi.') }}">
    <meta property="og:url" content="{{ url()->current() }}">
    <meta property="og:image" content="{{ asset('icons/icon-512x512.png') }}">

    <!-- Twitter Card -->
    <meta name="twitter:card" content="summary_large_image">
    <meta name="twitter:title" content="{{ $title ?? config('app.name', 'UTEParts') }}">
    <meta name="twitter:description" content="{{ $metaDescription ?? ($webConfig['hero_subheadline'] ?? 'Pusat suku cadang HP & sparepart handphone terlengkap.') }}">
    <meta name="twitter:image" content="{{ asset('icons/icon-512x512.png') }}">

    <!-- Sitelinks SearchBox Schema (Google SERP Feature) -->
    <script type="application/ld+json">
    {!! json_encode([
        chr(64) . 'context' => 'https://schema.org',
        '@type' => 'WebSite',
        'name' => config('app.name', 'UTEParts'),
        'url' => url('/'),
        'potentialAction' => [
            '@type' => 'SearchAction',
            'target' => [
                '@type' => 'EntryPoint',
                'urlTemplate' => url('/') . '?q={search_term_string}',
            ],
            'query-input' => 'required name=search_term_string',
        ],
    ], JSON_UNESCAPED_SLASHES | JSON_PRETTY_PRINT) !!}
    </script>

    @stack('seo')

    <link rel="preconnect" href="https://fonts.bunny.net">
    <link href="https://fonts.bunny.net/css?family=plus-jakarta-sans:600,700,800|instrument-sans:400,500,600,700|jetbrains-mono:400,500,600&display=swap" rel="stylesheet" />

    @vite(['resources/css/app.css', 'resources/js/app.js'])
    @livewireStyles
    <style nonce="{{ request()->attributes->get('csp_nonce') }}">
        html { overscroll-behavior-x: contain !important; overscroll-behavior-y: auto !important; }
    </style>
</head>
<body class="bg-[#F1F5F9] dark:bg-[#090D16] text-ink-900 dark:text-ink-100 font-sans antialiased min-h-screen flex flex-col overflow-x-clip selection:bg-up-primary selection:text-white"
      style="padding-bottom: env(safe-area-inset-bottom, 0);">
    @php
        $isCartFlow = request()->is('cart') || request()->is('checkout');
    @endphp

    <!-- Skip to main content (WCAG 2.4.1) -->
    <a href="#main-content" class="sr-only focus:not-sr-only focus:fixed focus:top-3 focus:left-3 focus:z-[100] focus:px-4 focus:py-2 focus:bg-up-primary focus:text-white focus:font-semibold focus:text-xs focus:rounded-xl focus:shadow-xl focus:outline-none focus:ring-2 focus:ring-white">
        Lewati ke konten utama
    </a>

    <!-- Top Announcement Bar (CMS Dinamis - tenang, bebas marquee looping) -->
    @if (($webConfig['topbar_active'] ?? true) && !empty($webConfig['topbar_text']))
        <div class="ui-v2 bg-up-primary text-up-primary-fg text-xs font-medium py-2 px-4 border-b border-white/10 z-50 relative text-center">
            <div class="max-w-7xl mx-auto flex items-center justify-center gap-2 min-w-0">
                <span class="w-1.5 h-1.5 rounded-full bg-up-mint shrink-0" aria-hidden="true"></span>
                @if (!empty($webConfig['topbar_url']))
                    <a href="{{ $webConfig['topbar_url'] }}" class="hover:underline inline-flex items-center gap-1 text-up-primary-fg truncate">
                        <span class="truncate">{{ $webConfig['topbar_text'] }}</span>
                        <svg class="w-3.5 h-3.5 opacity-80 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5l7 7-7 7" /></svg>
                    </a>
                @else
                    <span class="truncate">{{ $webConfig['topbar_text'] }}</span>
                @endif
            </div>
        </div>
    @endif

    <!-- Identitas Toko: posisi bisa diatur dari CMS -->
    @php
        $identityPosition = $webConfig['store_identity_position'] ?? 'footer';
        $storePhone = trim((string) ($webConfig['store_phone'] ?? ''));
        $storeAddress = trim((string) ($webConfig['store_address'] ?? ''));

        // Satu sumber nomor & pesan untuk kontak header/footer dan tombol mengapung.
        // Jika wa_number belum diisi CMS, pakai store_phone — jangan pakai nomor contoh.
        $waTujuan = $webConfig['wa_number'] ?? $storePhone;
        $waPesanDasar = trim((string) ($webConfig['wa_default_msg'] ?? ('Halo Admin '.config('app.name', 'UTEParts').', saya ingin tanya produk...')));
        $waPesan = $waPesanDasar."\n\nSumber: ".url()->full();
        $waLink = \App\Support\WhatsAppHelper::buatLink($waTujuan, $waPesan);
    @endphp
    @if (in_array($identityPosition, ['header', 'both'], true) && ($storePhone || $storeAddress))
        <div class="border-b border-slate-200/80 dark:border-white/[0.08] bg-white dark:bg-[#0B1120]">
            <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-2.5 flex flex-col sm:flex-row sm:items-center sm:justify-between gap-2 sm:gap-6">
                @if ($storeAddress)
                    <div class="flex items-center gap-2.5 min-w-0">
                        <span class="w-7 h-7 shrink-0 rounded-full bg-up-primary/10 text-up-primary flex items-center justify-center">
                            <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M15 10.5a3 3 0 11-6 0 3 3 0 016 0z"/>
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M19.5 10.5c0 4.5-7.5 10.5-7.5 10.5S4.5 15 4.5 10.5a7.5 7.5 0 1115 0z"/>
                            </svg>
                        </span>
                        <div class="min-w-0">
                            <p class="text-[11px] font-bold uppercase tracking-[0.12em] text-ink-400 leading-none">Alamat Toko</p>
                            <p class="text-xs font-semibold text-ink-800 dark:text-white truncate mt-0.5">{{ $storeAddress }}</p>
                        </div>
                    </div>
                @endif

                @if ($storePhone)
                    @if ($storeAddress)
                        <span class="hidden sm:block w-px h-7 bg-slate-200 dark:bg-white/10"></span>
                    @endif
                    <a href="{{ $waLink }}" target="_blank" rel="noopener noreferrer" class="flex items-center gap-2.5 group min-w-0 sm:ml-auto">
                        <span class="w-7 h-7 shrink-0 rounded-full bg-[#25D366]/15 text-[#16A34A] dark:text-[#25D366] flex items-center justify-center">
                            <svg class="w-4 h-4 fill-current" viewBox="0 0 24 24" aria-hidden="true">
                                <path d="M12.032 2c-5.514 0-9.998 4.486-10 10.002 0 1.762.46 3.481 1.335 4.997L2 22l5.126-1.344A9.96 9.96 0 0012.032 22h.004c5.514 0 9.998-4.486 10-10.002A9.93 9.93 0 0019.106 4.93 9.934 9.934 0 0012.032 2zm5.828 14.212c-.245.69-1.425 1.318-1.976 1.402-.503.076-1.139.108-1.838-.116-.424-.135-.968-.315-1.664-.615-2.927-1.264-4.839-4.212-4.985-4.407-.146-.195-1.19-1.584-1.19-3.021 0-1.438.753-2.144 1.02-2.437.268-.292.584-.365.778-.365.195 0 .389.002.56.01.18.009.421-.068.659.503.245.588.831 2.025.904 2.172.073.146.122.317.024.512-.097.195-.146.317-.292.487-.146.17-.307.381-.438.512-.146.146-.299.305-.128.598.17.292.758 1.251 1.628 2.026 1.118.997 2.061 1.306 2.353 1.452.292.146.462.122.633-.073.17-.195.73-.852.925-1.144.195-.292.39-.244.657-.146.268.097 1.703.803 1.995.95.292.146.487.219.56.341.073.121.073.706-.172 1.396z"/>
                            </svg>
                        </span>
                        <span class="min-w-0">
                            <span class="block text-[11px] font-bold uppercase tracking-[0.12em] text-ink-400 leading-none">Telepon / WhatsApp</span>
                            <span class="block text-xs font-semibold text-ink-800 dark:text-white group-hover:text-up-primary transition-colors truncate mt-0.5">{{ $storePhone }}</span>
                        </span>
                    </a>
                @endif
            </div>
        </div>
    @endif

    <!-- Top Bar: Apple-inspired chrome with optical typography -->
    <header class="bg-white dark:bg-[#090D16] border-b border-slate-200/80 dark:border-white/[0.08] sticky top-0 z-40 transition-colors duration-200 shadow-[0_1px_3px_0_rgba(0,0,0,0.02)]"
        style="padding-top: env(safe-area-inset-top, 0);">
        <div class="max-w-7xl mx-auto px-3 sm:px-6 h-16 flex items-center justify-between gap-2 sm:gap-3">
            <!-- Brand -->
            <div class="flex items-center gap-3 sm:gap-6 min-w-0 flex-shrink">
                <x-ui.logo size="md" :with-text="true" mode="auto" subtitle="Precision Parts & Repair" :href="url('/')" text-class="hidden xs:block tracking-tight font-bold" />
                <div class="hidden lg:flex items-center gap-1 pl-4 border-l border-ink-200/50 dark:border-white/10 text-xs font-medium text-ink-500 dark:text-ink-400">
                    <span class="inline-flex items-center gap-1.5 px-2 py-0.5 rounded-full bg-up-mint/10 text-up-mint text-[11px] font-semibold">
                        <span class="w-1.5 h-1.5 rounded-full bg-up-mint" aria-hidden="true"></span> Certified Labs
                    </span>
                    <span class="text-ink-400 dark:text-ink-600">•</span>
                    <span>Garansi Toko Resmi</span>
                </div>
            </div>

            <!-- Nav -->
            <nav class="flex items-center gap-1 sm:gap-2 flex-shrink-0">
                <!-- Katalog (desktop only, mobile di bottom dock) -->
                <a href="{{ url('/') }}"
                   class="{{ $isCartFlow ? 'hidden' : 'hidden md:inline-flex' }} min-h-[44px] px-3.5 py-2 rounded-full text-xs sm:text-sm font-semibold tracking-tight transition-[background-color,color,box-shadow,transform] duration-140 active:scale-[0.97] items-center gap-1.5 {{ request()->is('shop') || request()->is('shop/*') ? 'bg-ink-900 text-white dark:bg-white dark:text-ink-950 shadow-sm' : 'text-ink-600 hover:text-ink-950 hover:bg-ink-100 dark:text-ink-400 dark:hover:text-white dark:hover:bg-white/5' }}">
                    <svg class="w-4 h-4 opacity-75" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M16 11V7a4 4 0 00-8 0v4M5 9h14l1 12H4L5 9z" />
                    </svg>
                    <span>Katalog</span>
                </a>

                <!-- Panduan Lab & Edukasi (desktop) -->
                <a href="{{ route('panduan.index') }}"
                   class="{{ $isCartFlow ? 'hidden' : 'hidden md:inline-flex' }} min-h-[44px] px-3.5 py-2 rounded-full text-xs sm:text-sm font-semibold tracking-tight transition-[background-color,color,box-shadow,transform] duration-140 active:scale-[0.97] items-center gap-1.5 {{ request()->is('panduan') || request()->is('panduan/*') ? 'bg-ink-900 text-white dark:bg-white dark:text-ink-950 shadow-sm' : 'text-ink-600 hover:text-ink-950 hover:bg-ink-100 dark:text-ink-400 dark:hover:text-white dark:hover:bg-white/5' }}">
                    <svg class="w-4 h-4 opacity-75" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 6.253v13m0-13C10.832 5.477 9.246 5 7.5 5S4.168 5.477 3 6.253v13C4.168 18.477 5.754 18 7.5 18s3.332.477 4.5 1.253m0-13C13.168 5.477 14.754 5 16.5 5c1.747 0 3.332.477 4.5 1.253v13C19.832 18.477 18.247 18 16.5 18c-1.746 0-3.332.477-4.5 1.253" />
                    </svg>
                    <span>Panduan Lab</span>
                </a>

                <!-- Booking (desktop only, mobile di bottom dock) -->
                <a href="{{ route('servis.booking') }}"
                   class="{{ $isCartFlow ? 'hidden' : 'hidden md:inline-flex' }} min-h-[44px] px-3.5 py-2 rounded-full text-xs sm:text-sm font-semibold tracking-tight transition-[background-color,color,box-shadow,transform] duration-140 active:scale-[0.97] items-center gap-1.5 {{ request()->routeIs('servis.booking') ? 'bg-ink-900 text-white dark:bg-white dark:text-ink-950 shadow-sm' : 'text-ink-600 hover:text-ink-950 hover:bg-ink-100 dark:text-ink-400 dark:hover:text-white dark:hover:bg-white/5' }}">
                    <svg class="w-4 h-4 opacity-75" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z" />
                    </svg>
                    <span>Booking</span>
                </a>

                <!-- Cart (desktop only, mobile di bottom dock) -->
                <a href="{{ route('cart') }}"
                   class="hidden md:inline-flex relative min-h-[44px] px-3.5 py-2 rounded-full text-xs sm:text-sm font-semibold tracking-tight transition-[background-color,color,box-shadow,transform] duration-140 active:scale-[0.97] items-center gap-2 {{ request()->is('cart') || request()->is('checkout') ? 'bg-ink-900 text-white dark:bg-white dark:text-ink-950 shadow-sm' : 'text-ink-600 hover:text-ink-950 hover:bg-ink-100 dark:text-ink-400 dark:hover:text-white dark:hover:bg-white/5' }}"
                   aria-label="Keranjang belanja">
                    <svg class="w-4.5 h-4.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M16 11V7a4 4 0 00-8 0v4M5 9h14l1 12H4L5 9z" />
                    </svg>
                    <span>Keranjang</span>
                    <span x-data="{ count: {{ session('shop.cart') ? array_sum(array_column(session('shop.cart'), 'qty')) : 0 }} }"
                          @cart-updated.window="count = $event.detail.count"
                          x-show="count > 0"
                          x-cloak
                          class="px-1.5 py-0.5 min-w-[20px] h-5 rounded-full bg-up-primary text-up-primary-fg text-[11px] font-bold tabular-nums inline-flex items-center justify-center shadow-sm shadow-up-primary/30 animate-scale-in"
                          x-text="count">
                        {{ session('shop.cart') ? array_sum(array_column(session('shop.cart'), 'qty')) : 0 }}
                    </span>
                </a>

                <div class="h-5 w-px bg-ink-200/60 dark:bg-white/10 mx-0.5 hidden md:block"></div>

                <!-- [2026] Font Size Switcher (desktop only) -->
                <div class="relative {{ $isCartFlow ? 'hidden' : 'hidden md:block' }}" x-data="fontSizeManager()" @click.outside="open = false">
                    <button type="button" @click="open = !open"
                            title="Ukuran font tampilan" aria-label="Ukuran font tampilan"
                            class="min-h-[44px] min-w-[44px] p-2 rounded-full text-ink-500 hover:text-ink-900 hover:bg-ink-100 dark:text-ink-400 dark:hover:text-white dark:hover:bg-white/5 transition-[background-color,color,transform] duration-140 active:scale-[0.95] cursor-pointer flex items-center justify-center flex-shrink-0 gap-0.5">
                        <span class="font-bold text-xs tracking-tighter">A<span class="text-[10px] font-normal">A</span></span>
                    </button>

                    <div x-show="open" x-cloak
                         x-transition:enter="transition-[transform,opacity] ease-[cubic-bezier(0.23,1,0.32,1)] duration-140"
                         x-transition:enter-start="opacity-0 scale-95"
                         x-transition:enter-end="opacity-100 scale-100"
                         x-transition:leave="transition-[transform,opacity] ease-[cubic-bezier(0.23,1,0.32,1)] duration-110"
                         x-transition:leave-start="opacity-100 scale-100"
                         x-transition:leave-end="opacity-0 scale-95"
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

                <!-- Theme Toggle -->
                <button type="button" x-data="themeManager()" @click="cycleTheme()"
                        title="Ganti mode tampilan" aria-label="Ganti mode tampilan"
                        class="min-h-[44px] min-w-[44px] p-2.5 rounded-full text-ink-500 hover:text-ink-900 hover:bg-ink-100 dark:text-ink-400 dark:hover:text-white dark:hover:bg-white/5 transition-[background-color,color,transform] duration-140 active:scale-[0.95] cursor-pointer flex items-center justify-center flex-shrink-0">
                    <svg class="w-4.5 h-4.5" fill="none" stroke="currentColor" viewBox="0 0 24 24" x-show="theme === 'dark'" x-cloak>
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 3v1m0 16v1m9-9h-1M4 12H3m15.364 6.364l-.707-.707M6.343 6.343l-.707-.707m12.728 0l-.707.707M6.343 17.657l-.707.707M16 12a4 4 0 11-8 0 4 4 0 018 0z"/>
                    </svg>
                    <svg class="w-4.5 h-4.5" fill="none" stroke="currentColor" viewBox="0 0 24 24" x-show="theme === 'light'" x-cloak>
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M20.354 15.354A9 9 0 018.646 3.646 9.003 9.003 0 0012 21a9.003 9.003 0 008.354-5.646z"/>
                    </svg>
                    <svg class="w-4.5 h-4.5" fill="none" stroke="currentColor" viewBox="0 0 24 24" x-show="theme === 'auto'" x-cloak>
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9.75 17L9 20l-1 1h8l-1-1-.75-3M3 13h18M5 17h14a2 2 0 002-2V5a2 2 0 00-2-2H5a2 2 0 00-2 2v10a2 2 0 002 2z"/>
                    </svg>
                </button>

                <!-- Floating Expandable Profile Menu (Mobile & Desktop) -->
                <div class="relative flex-shrink-0"
                     x-data="{ profileOpen: false }"
                     @click.outside="profileOpen = false"
                     @keydown.escape.window="profileOpen = false"
                     @open-profile-menu.window="profileOpen = true">
                    @auth('customer')
                        @php
                            $pelanggan = auth('customer')->user();
                        @endphp
                        <button type="button"
                                @click="profileOpen = !profileOpen"
                                class="min-h-[44px] pl-1.5 pr-2.5 sm:px-3 py-1.5 rounded-full text-xs sm:text-sm font-semibold text-ink-700 dark:text-ink-200 hover:bg-ink-100/80 dark:hover:bg-white/10 border border-slate-200/80 dark:border-white/10 transition-[background-color,color,transform] duration-140 active:scale-[0.97] flex items-center gap-2 cursor-pointer shadow-sm"
                                :class="profileOpen ? 'ring-2 ring-up-primary/40 bg-ink-100/80 dark:bg-white/10' : ''"
                                aria-label="Menu Akun">
                            <span class="w-7 h-7 rounded-full bg-gradient-to-tr from-up-primary to-indigo-500 text-white flex items-center justify-center text-xs font-bold shadow-sm flex-shrink-0">
                                {{ substr($pelanggan->nama, 0, 1) }}
                            </span>
                            <span class="hidden sm:inline max-w-[100px] truncate font-medium">{{ $pelanggan->nama }}</span>
                            <svg class="w-3.5 h-3.5 text-ink-400 transition-transform duration-150" :class="profileOpen ? 'rotate-180' : ''" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7" />
                            </svg>
                        </button>

                        <!-- Expandable Floating Card (Logged in) -->
                        <div x-show="profileOpen"
                             x-cloak
                             x-transition:enter="transition-[transform,opacity] ease-[cubic-bezier(0.23,1,0.32,1)] duration-160"
                             x-transition:enter-start="opacity-0 translate-y-2 scale-95"
                             x-transition:enter-end="opacity-100 translate-y-0 scale-100"
                             x-transition:leave="transition-[transform,opacity] ease-[cubic-bezier(0.23,1,0.32,1)] duration-110"
                             x-transition:leave-start="opacity-100 translate-y-0 scale-100"
                             x-transition:leave-end="opacity-0 translate-y-2 scale-95"
                             class="ui-v2 absolute right-0 mt-2 w-72 sm:w-80 origin-top-right rounded-2xl bg-white dark:bg-[#0D1526] border border-slate-200/90 dark:border-white/10 shadow-2xl p-3.5 z-50">
                            <!-- User Summary (flat header, no nested card box) -->
                            <div class="px-1 pb-3 mb-2 border-b border-slate-200/70 dark:border-white/10">
                                <div class="flex items-center gap-3">
                                    <span class="w-10 h-10 rounded-xl bg-up-primary text-up-primary-fg flex items-center justify-center text-sm font-bold shrink-0">
                                        {{ substr($pelanggan->nama, 0, 1) }}
                                    </span>
                                    <div class="min-w-0 flex-1">
                                        <h4 class="text-sm font-bold text-ink-900 dark:text-white truncate leading-tight">{{ $pelanggan->nama }}</h4>
                                        <p class="text-[11px] text-ink-500 dark:text-ink-400 font-mono truncate">{{ $pelanggan->telepon }}</p>
                                    </div>
                                </div>
                                <div class="mt-2.5 flex items-center justify-between text-[11px]">
                                    <span class="px-2 py-0.5 rounded-full bg-up-primary/10 text-up-primary font-bold text-[11px] uppercase tracking-wider">
                                        {{ $pelanggan->tierMembership?->nama ?? 'Retail' }}
                                    </span>
                                    <span class="text-ink-600 dark:text-ink-300 font-semibold tabular-nums">
                                        <span class="text-up-amber font-bold">{{ number_format($pelanggan->poin_loyalty ?? 0) }}</span> Poin
                                    </span>
                                </div>
                            </div>

                            <!-- Menu Links -->
                            <div class="space-y-0.5">
                                <a href="{{ route('customer.account') }}"
                                   @click="profileOpen = false"
                                   class="flex items-center gap-3 px-3 py-2 rounded-xl text-xs font-semibold text-ink-700 dark:text-ink-200 hover:text-up-primary hover:bg-slate-100 dark:hover:bg-white/5 transition-colors">
                                    <svg class="w-4 h-4 text-ink-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M16 7a4 4 0 11-8 0 4 4 0 018 0zM12 14a7 7 0 00-7 7h14a7 7 0 00-7-7z" />
                                    </svg>
                                    <span>Profil & Akun Saya</span>
                                </a>

                                <a href="{{ route('customer.account', ['tab' => 'orders']) }}"
                                   @click="profileOpen = false"
                                   class="flex items-center gap-3 px-3 py-2 rounded-xl text-xs font-semibold text-ink-700 dark:text-ink-200 hover:text-up-primary hover:bg-slate-100 dark:hover:bg-white/5 transition-colors">
                                    <svg class="w-4 h-4 text-ink-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2" />
                                    </svg>
                                    <span>Pesanan Saya</span>
                                </a>

                                <a href="{{ route('customer.account', ['tab' => 'servis']) }}"
                                   @click="profileOpen = false"
                                   class="flex items-center gap-3 px-3 py-2 rounded-xl text-xs font-semibold text-ink-700 dark:text-ink-200 hover:text-up-primary hover:bg-slate-100 dark:hover:bg-white/5 transition-colors">
                                    <svg class="w-4 h-4 text-ink-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10.325 4.317c.426-1.756 2.924-1.756 3.35 0a1.724 1.724 0 002.573 1.066c1.543-.94 3.31.826 2.37 2.37a1.724 1.724 0 001.065 2.572c1.756.426 1.756 2.924 0 3.35a1.724 1.724 0 00-1.066 2.573c.94 1.543-.826 3.31-2.37 2.37a1.724 1.724 0 00-2.572 1.065c-.426 1.756-2.924 1.756-3.35 0a1.724 1.724 0 00-2.573-1.066c-1.543.94-3.31-.826-2.37-2.37a1.724 1.724 0 00-1.065-2.572c-1.756-.426-1.756-2.924 0-3.35a1.724 1.724 0 001.066-2.573c-.94-1.543.826-3.31 2.37-2.37.996.608 2.296.07 2.572-1.065z" />
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z" />
                                    </svg>
                                    <span>Riwayat Servis</span>
                                </a>

                                <a href="{{ route('customer.account', ['tab' => 'notifikasi']) }}"
                                   @click="profileOpen = false"
                                   class="flex items-center gap-3 px-3 py-2 rounded-xl text-xs font-semibold text-ink-700 dark:text-ink-200 hover:text-up-primary hover:bg-slate-100 dark:hover:bg-white/5 transition-colors">
                                    <svg class="w-4 h-4 text-ink-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 17h5l-1.405-1.405A2.032 2.032 0 0118 14.158V11a6.002 6.002 0 00-4-5.659V5a2 2 0 10-4 0v.341C7.67 6.165 6 8.388 6 11v3.159c0 .538-.214 1.055-.595 1.436L4 17h5m6 0v1a3 3 0 11-6 0v-1m6 0H9" />
                                    </svg>
                                    <span>Notifikasi</span>
                                </a>

                                <a href="{{ route('customer.account', ['tab' => 'komisi']) }}"
                                   @click="profileOpen = false"
                                   class="flex items-center gap-3 px-3 py-2 rounded-xl text-xs font-semibold text-ink-700 dark:text-ink-200 hover:text-up-primary hover:bg-slate-100 dark:hover:bg-white/5 transition-colors">
                                    <svg class="w-4 h-4 text-ink-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8c-1.657 0-3 .895-3 2s1.343 2 3 2 3 .895 3 2-1.343 2-3 2m0-8c1.11 0 2.08.402 2.599 1M12 8V7m0 1v8m0 0v1m0-1c-1.11 0-2.08-.402-2.599-1M21 12a9 9 0 11-18 0 9 9 0 0118 0z" />
                                    </svg>
                                    <span>Komisi & Afiliasi</span>
                                </a>
                            </div>

                            <div class="my-2 border-t border-slate-200/60 dark:border-white/10"></div>

                            <!-- Logout Form -->
                            <form action="{{ route('customer.logout') }}" method="POST">
                                @csrf
                                <button type="submit"
                                        class="w-full flex items-center gap-3 px-3 py-2.5 rounded-xl text-xs font-bold text-up-red hover:bg-up-red/10 transition-colors cursor-pointer min-h-[44px]">
                                    <svg class="w-4 h-4 text-up-red" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 16l4-4m0 0l-4-4m4 4H7m6 4v1a3 3 0 01-3 3H6a3 3 0 01-3-3V7a3 3 0 013-3h4a3 3 0 013 3v1"/>
                                    </svg>
                                    <span>Keluar dari Akun</span>
                                </button>
                            </form>
                        </div>
                    @else
                        <!-- Guest trigger -->
                        <button type="button"
                                @click="profileOpen = !profileOpen"
                                class="min-h-[44px] px-3 sm:px-3.5 py-1.5 rounded-full text-xs sm:text-sm font-semibold bg-up-primary/10 text-up-primary hover:bg-up-primary hover:text-white dark:bg-white/10 dark:text-white dark:hover:bg-white dark:hover:text-ink-950 transition-[background-color,color,transform] duration-140 active:scale-[0.97] inline-flex items-center gap-1.5 shadow-sm cursor-pointer"
                                :class="profileOpen ? 'ring-2 ring-up-primary/40' : ''"
                                aria-label="Menu Pengguna">
                            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M16 7a4 4 0 11-8 0 4 4 0 018 0zM12 14a7 7 0 00-7 7h14a7 7 0 00-7-7z" />
                            </svg>
                            <span>Masuk</span>
                            <svg class="w-3 h-3 text-current opacity-60 transition-transform duration-150" :class="profileOpen ? 'rotate-180' : ''" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7" />
                            </svg>
                        </button>

                        <!-- Expandable Floating Card (Guest) -->
                        <div x-show="profileOpen"
                             x-cloak
                             x-transition:enter="transition-[transform,opacity] ease-[cubic-bezier(0.23,1,0.32,1)] duration-160"
                             x-transition:enter-start="opacity-0 translate-y-2 scale-95"
                             x-transition:enter-end="opacity-100 translate-y-0 scale-100"
                             x-transition:leave="transition-[transform,opacity] ease-[cubic-bezier(0.23,1,0.32,1)] duration-110"
                             x-transition:leave-start="opacity-100 translate-y-0 scale-100"
                             x-transition:leave-end="opacity-0 translate-y-2 scale-95"
                             class="ui-v2 absolute right-0 mt-2 w-72 sm:w-80 origin-top-right rounded-2xl bg-white dark:bg-[#0D1526] border border-slate-200/90 dark:border-white/10 shadow-2xl p-3.5 z-50">
                            <div class="p-2 text-center mb-2">
                                <div class="w-11 h-11 mx-auto rounded-xl bg-up-primary/10 text-up-primary flex items-center justify-center mb-2">
                                    <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M16 7a4 4 0 11-8 0 4 4 0 018 0zM12 14a7 7 0 00-7 7h14a7 7 0 00-7-7z" />
                                    </svg>
                                </div>
                                <h4 class="text-sm font-bold text-ink-900 dark:text-white">Selamat Datang</h4>
                                <p class="text-[11px] text-ink-500 dark:text-ink-400 mt-0.5">Masuk untuk melihat pesanan, servis, dan harga member.</p>
                            </div>

                            <div class="grid grid-cols-2 gap-2 mb-2">
                                <a href="{{ route('customer.login') }}"
                                   class="py-2.5 px-3 rounded-xl bg-up-primary hover:bg-up-primary-dark text-up-primary-fg font-bold text-xs text-center active:scale-[0.98] transition-[background-color,transform] duration-150 min-h-[44px] flex items-center justify-center">
                                    Masuk
                                </a>
                                <a href="{{ route('customer.register') }}"
                                   class="py-2.5 px-3 rounded-xl bg-slate-100 dark:bg-white/10 hover:bg-slate-200 dark:hover:bg-white/15 text-ink-800 dark:text-white font-bold text-xs text-center active:scale-[0.98] transition-[background-color,transform] duration-150 min-h-[44px] flex items-center justify-center border border-slate-200/60 dark:border-white/10">
                                    Daftar
                                </a>
                            </div>

                            <div class="my-2 border-t border-slate-200/60 dark:border-white/10"></div>

                            <div class="space-y-0.5">
                                <a href="{{ route('servis.tracking.search') }}"
                                   @click="profileOpen = false"
                                   class="flex items-center gap-3 px-3 py-2 rounded-xl text-xs font-semibold text-ink-700 dark:text-ink-200 hover:text-up-primary hover:bg-slate-100 dark:hover:bg-white/5 transition-colors">
                                    <svg class="w-4 h-4 text-ink-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z" />
                                    </svg>
                                    <span>Lacak Status Servis</span>
                                </a>
                            </div>
                        </div>
                    @endauth
                </div>
            </nav>
        </div>
    </header>

    <!-- Content -->
    <main id="main-content" tabindex="-1" class="flex-1 {{ $isCartFlow ? 'pb-28' : 'pb-36 lg:pb-0' }} outline-none">
        {{ $slot }}
    </main>

    <!-- Mobile/tablet: sticky mini cart when items exist -->
    @php
        $cartItems = app(\App\Modules\Marketplace\Services\CartService::class)->all();
        $cartCount = array_sum(array_column($cartItems, 'qty'));
        $cartTotal = app(\App\Modules\Marketplace\Services\CartService::class)->hitungSubtotal();
    @endphp
    @if($cartCount > 0 && ! $isCartFlow && ! request()->routeIs('shop.detail'))
    <div class="lg:hidden fixed inset-x-3 bottom-[76px] z-40 pointer-events-none"
         style="padding-bottom: max(env(safe-area-inset-bottom, 0px), 0px);">
        <a href="{{ route('cart') }}"
           x-data="{ count: {{ $cartCount }} }"
           @cart-updated.window="count = $event.detail.count"
           x-show="count > 0"
           x-cloak
           class="pointer-events-auto w-full max-w-md mx-auto flex items-center justify-between gap-3 px-4 py-3 rounded-2xl bg-ink-900 dark:bg-white text-white dark:text-ink-950 shadow-2xl active:scale-[0.98] transition-transform cursor-pointer">
            <span class="flex items-center gap-2 text-xs font-semibold">
                <span class="relative">
                    <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 3h2l.4 2M7 13h10l4-8H5.4M7 13L5.4 5M7 13l-2.293 2.293c-.63.63-.184 1.707.707 1.707H17m0 0a2 2 0 100 4 2 2 0 000-4zm-8 2a2 2 0 11-4 0 2 2 0 014 0z" /></svg>
                    <span class="absolute -top-2 -right-2 min-w-[18px] h-[18px] px-1 rounded-full bg-up-accent text-white text-[11px] font-bold flex items-center justify-center" x-text="count">{{ $cartCount }}</span>
                </span>
                <span><span x-text="count">{{ $cartCount }}</span> item di keranjang</span>
            </span>
            <span class="flex items-center gap-2">
                <span class="text-xs font-bold tabular-nums">Rp {{ number_format($cartTotal, 0, ',', '.') }}</span>
                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5l7 7-7 7" /></svg>
            </span>
        </a>
    </div>
    @endif

    <!-- [T-49] Floating Pill Mobile Dock (md:hidden). Disembunyikan di alur keranjang agar fokus ke checkout -->
    @if(! $isCartFlow)
    <div class="md:hidden fixed bottom-3 inset-x-0 w-full flex justify-center px-4 z-50 pointer-events-none safe-bottom"
         style="padding-bottom: max(env(safe-area-inset-bottom, 0px), 0.25rem);">
        <nav class="ui-v2 pointer-events-auto bg-white dark:bg-ink-950 border border-ink-200/90 dark:border-white/15 shadow-[0_10px_28px_rgba(0,0,0,0.16)] dark:shadow-[0_12px_32px_rgba(0,0,0,0.6)] rounded-full px-2 py-1 flex items-center justify-between gap-0.5 sm:gap-1 max-w-xs sm:max-w-sm w-full mx-auto">
            <a href="{{ url('/') }}"
               class="group relative flex-1 flex flex-col items-center justify-center min-h-[44px] px-1 py-1 rounded-full text-[11px] font-semibold transition-[background-color,color,transform] duration-140 active:scale-[0.93] {{ request()->is('shop') || request()->is('shop/*') ? 'text-up-primary dark:text-white bg-up-primary/10 dark:bg-white/10' : 'text-ink-500 dark:text-ink-400 hover:text-ink-900 dark:hover:text-white' }}">
                <div class="relative flex items-center justify-center">
                    <svg class="w-5 h-5 transition-transform duration-140 group-hover:scale-110" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M16 11V7a4 4 0 00-8 0v4M5 9h14l1 12H4L5 9z" />
                    </svg>
                </div>
                <span class="mt-0.5 tracking-tight text-[11px] truncate">Katalog</span>
            </a>

            <a href="{{ route('servis.booking') }}"
               class="group relative flex-1 flex flex-col items-center justify-center min-h-[44px] px-1 py-1 rounded-full text-[11px] font-semibold transition-[background-color,color,transform] duration-140 active:scale-[0.93] {{ request()->routeIs('servis.booking') ? 'text-up-primary dark:text-white bg-up-primary/10 dark:bg-white/10' : 'text-ink-500 dark:text-ink-400 hover:text-ink-900 dark:hover:text-white' }}">
                <div class="relative flex items-center justify-center">
                    <svg class="w-5 h-5 transition-transform duration-140 group-hover:scale-110" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z" />
                    </svg>
                </div>
                <span class="mt-0.5 tracking-tight text-[11px] truncate">Booking</span>
            </a>

            <a href="{{ route('cart') }}"
               class="group relative flex-1 flex flex-col items-center justify-center min-h-[44px] px-1 py-1 rounded-full text-[11px] font-semibold transition-[background-color,color,transform] duration-140 active:scale-[0.93] {{ request()->is('cart') || request()->is('checkout') ? 'text-up-primary dark:text-white bg-up-primary/10 dark:bg-white/10' : 'text-ink-500 dark:text-ink-400 hover:text-ink-900 dark:hover:text-white' }}">
                <div class="relative flex items-center justify-center">
                    <svg class="w-5 h-5 transition-transform duration-140 group-hover:scale-110" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 3h2l.4 2M7 13h10l4-8H5.4M7 13L5.4 5M7 13l-2.293 2.293c-.63.63-.184 1.707.707 1.707H17m0 0a2 2 0 100 4 2 2 0 000-4zm-8 2a2 2 0 11-4 0 2 2 0 014 0z" />
                    </svg>
                    <span x-data="{ count: {{ session('shop.cart') ? array_sum(array_column(session('shop.cart'), 'qty')) : 0 }} }"
                          @cart-updated.window="count = $event.detail.count"
                          x-show="count > 0"
                          x-cloak
                          class="absolute -top-1 -right-2 px-1 min-w-[18px] h-[18px] rounded-full bg-up-accent text-white text-[11px] font-bold flex items-center justify-center shadow"
                          x-text="count">
                        {{ session('shop.cart') ? array_sum(array_column(session('shop.cart'), 'qty')) : 0 }}
                    </span>
                </div>
                <span class="mt-0.5 tracking-tight text-[11px] truncate">Keranjang</span>
            </a>

            @auth('customer')
                <a href="{{ route('customer.account') }}"
                   class="group relative flex-1 flex flex-col items-center justify-center min-h-[44px] px-1 py-1 rounded-full text-[11px] font-semibold transition-[background-color,color,transform] duration-140 active:scale-[0.93] {{ request()->routeIs('customer.account') ? 'text-up-primary dark:text-white bg-up-primary/10 dark:bg-white/10' : 'text-ink-500 dark:text-ink-400 hover:text-ink-900 dark:hover:text-white' }}">
                    <div class="relative flex items-center justify-center">
                        <svg class="w-5 h-5 transition-transform duration-140 group-hover:scale-110" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M16 7a4 4 0 11-8 0 4 4 0 018 0zM12 14a7 7 0 00-7 7h14a7 7 0 00-7-7z" />
                        </svg>
                    </div>
                    <span class="mt-0.5 tracking-tight text-[11px] truncate">Akun</span>
                </a>
            @else
                <a href="{{ route('customer.login') }}"
                   class="group relative flex-1 flex flex-col items-center justify-center min-h-[44px] px-1 py-1 rounded-full text-[11px] font-semibold transition-[background-color,color,transform] duration-140 active:scale-[0.93] {{ request()->routeIs('customer.login') ? 'text-up-primary dark:text-white bg-up-primary/10 dark:bg-white/10' : 'text-ink-500 dark:text-ink-400 hover:text-ink-900 dark:hover:text-white' }}">
                    <div class="relative flex items-center justify-center">
                        <svg class="w-5 h-5 transition-transform duration-140 group-hover:scale-110" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M11 16l-4-4m0 0l4-4m-4 4h14m-5 4v1a3 3 0 01-3 3H6a3 3 0 01-3-3V7a3 3 0 013-3h7a3 3 0 013 3v1" />
                        </svg>
                    </div>
                    <span class="mt-0.5 tracking-tight text-[11px] truncate">Masuk</span>
                </a>
            @endauth
        </nav>
    </div>
    @endif

    <!-- Footer: disembunyikan di alur keranjang pada mobile/tablet agar fokus ke checkout -->
    <footer class="mt-auto border-t border-ink-200/60 dark:border-white/[0.08] bg-white dark:bg-ink-950 {{ $isCartFlow ? 'hidden' : '' }}">
        <!-- Trust badges -->
        <div class="border-b border-ink-100 dark:border-white/[0.05]">
            <div class="max-w-7xl mx-auto px-4 sm:px-6 py-8">
                <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-6">
                    <div class="flex items-start gap-3.5 min-w-0">
                        <div class="w-10 h-10 rounded-2xl bg-up-primary/10 dark:bg-up-primary/20 text-up-primary flex items-center justify-center flex-shrink-0">
                            <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m5.618-4.016A11.955 11.955 0 0112 2.944a11.955 11.955 0 01-8.618 3.04A12.02 12.02 0 003 9c0 5.591 3.824 10.29 9 11.622 5.176-1.332 9-6.03 9-11.622 0-1.042-.133-2.052-.382-3.016z" />
                            </svg>
                        </div>
                        <div class="min-w-0">
                            <h4 class="text-xs sm:text-sm font-bold text-ink-900 dark:text-white tracking-tight">Garansi Toko Nyata</h4>
                            <p class="text-[11px] text-ink-500 dark:text-ink-400 mt-0.5 leading-relaxed break-words">Garansi ganti baru untuk LCD & baterai dengan QC ketat.</p>
                        </div>
                    </div>

                    <div class="flex items-start gap-3.5 min-w-0">
                        <div class="w-10 h-10 rounded-2xl bg-up-mint/10 dark:bg-up-mint/20 text-up-mint flex items-center justify-center flex-shrink-0">
                            <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 21V5a2 2 0 00-2-2H7a2 2 0 00-2 2v16m14 0h2m-2 0h-5m-9 0H3m2 0h5M9 7h1m-1 4h1m4-4h1m-1 4h1m-5 10v-5a1 1 0 011-1h2a1 1 0 011 1v5m-4 0h4" />
                            </svg>
                        </div>
                        <div class="min-w-0">
                            <h4 class="text-xs sm:text-sm font-bold text-ink-900 dark:text-white tracking-tight">Jaringan Multi-Cabang</h4>
                            <p class="text-[11px] text-ink-500 dark:text-ink-400 mt-0.5 leading-relaxed break-words">Ambil langsung di cabang terdekat tanpa biaya ongkir.</p>
                        </div>
                    </div>

                    <div class="flex items-start gap-3.5 min-w-0">
                        <div class="w-10 h-10 rounded-2xl bg-up-accent/10 dark:bg-up-accent/20 text-up-accent flex items-center justify-center flex-shrink-0">
                            <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 10V3L4 14h7v7l9-11h-7z" />
                            </svg>
                        </div>
                        <div class="min-w-0">
                            <h4 class="text-xs sm:text-sm font-bold text-ink-900 dark:text-white tracking-tight">Pengiriman Cepat</h4>
                            <p class="text-[11px] text-ink-500 dark:text-ink-400 mt-0.5 leading-relaxed break-words">Packing anti-statis ekstra tebal dengan proteksi busa.</p>
                        </div>
                    </div>

                    <div class="flex items-start gap-3.5 min-w-0">
                        <div class="w-10 h-10 rounded-2xl bg-indigo-500/10 dark:bg-indigo-500/20 text-indigo-500 flex items-center justify-center flex-shrink-0">
                            <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4M7.835 4.697a3.42 3.42 0 001.946-.806 3.42 3.42 0 014.438 0 3.42 3.42 0 001.946.806 3.42 3.42 0 013.138 3.138 3.42 3.42 0 00.806 1.946 3.42 3.42 0 010 4.438 3.42 3.42 0 00-.806 1.946 3.42 3.42 0 01-3.138 3.138 3.42 3.42 0 00-1.946.806 3.42 3.42 0 01-4.438 0 3.42 3.42 0 00-1.946-.806 3.42 3.42 0 01-3.138-3.138 3.42 3.42 0 00-.806-1.946 3.42 3.42 0 010-4.438 3.42 3.42 0 00.806-1.946 3.42 3.42 0 013.138-3.138z" />
                            </svg>
                        </div>
                        <div class="min-w-0">
                            <h4 class="text-xs sm:text-sm font-bold text-ink-900 dark:text-white tracking-tight">Teknisi Bersertifikat</h4>
                            <p class="text-[11px] text-ink-500 dark:text-ink-400 mt-0.5 leading-relaxed break-words">Peralatan presisi standar industri untuk servis aman.</p>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <div class="max-w-7xl mx-auto px-4 sm:px-6 py-10 flex flex-col md:flex-row items-start md:items-center justify-between gap-6">
            <div class="space-y-2 max-w-sm">
                <x-ui.logo size="sm" :with-text="true" mode="auto" subtitle="Pusat Sparepart & Servis HP Terpercaya." :href="url('/')" />
                <p class="text-xs text-ink-500 dark:text-ink-400 leading-relaxed">
                    Menyediakan komponen layar, baterai, kamera, dan IC terlengkap dengan kalibrasi uji kualitas tinggi untuk teknisi & pengguna.
                </p>
            </div>
            <div class="flex flex-wrap items-center gap-x-6 gap-y-2 text-xs font-medium text-ink-600 dark:text-ink-400">
                <a href="{{ url('/') }}" class="hover:text-up-primary transition-colors">Katalog Sparepart</a>
                <a href="{{ route('panduan.index') }}" class="hover:text-up-primary transition-colors">Panduan Lab</a>
                <a href="{{ route('servis.booking') }}" class="hover:text-up-primary transition-colors">Booking Servis</a>
                <a href="{{ url('/tracking') }}" class="hover:text-up-primary transition-colors">Lacak Servis</a>
                <a href="{{ route('customer.account') }}" class="hover:text-up-primary transition-colors">Akun & Membership</a>
            </div>
            <div class="space-y-1">
                <p class="text-xs text-ink-400 dark:text-ink-500">© {{ date('Y') }} {{ config('app.name', 'UTEParts') }}. All rights reserved.</p>
                @if (in_array($identityPosition, ['footer', 'both'], true) && ($storePhone || $storeAddress))
                    <div class="pt-2 space-y-2">
                        @if ($storeAddress)
                            <div class="flex items-start gap-2.5">
                                <span class="w-6 h-6 shrink-0 rounded-full bg-up-primary/10 text-up-primary flex items-center justify-center">
                                    <svg class="w-3 h-3" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M15 10.5a3 3 0 11-6 0 3 3 0 016 0z"/>
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M19.5 10.5c0 4.5-7.5 10.5-7.5 10.5S4.5 15 4.5 10.5a7.5 7.5 0 1115 0z"/>
                                    </svg>
                                </span>
                                <span class="min-w-0">
                                    <span class="block text-[11px] font-bold uppercase tracking-[0.12em] text-ink-400 leading-none">Alamat Toko</span>
                                    <span class="block text-[11px] font-medium text-ink-600 dark:text-ink-300 mt-0.5">{{ $storeAddress }}</span>
                                </span>
                            </div>
                        @endif
                        @if ($storePhone)
                            <a href="{{ $waLink }}" target="_blank" rel="noopener noreferrer" class="flex items-center gap-2.5 group">
                                <span class="w-6 h-6 shrink-0 rounded-full bg-[#25D366]/15 text-[#16A34A] dark:text-[#25D366] flex items-center justify-center">
                                    <svg class="w-3.5 h-3.5 fill-current" viewBox="0 0 24 24" aria-hidden="true">
                                        <path d="M12.032 2c-5.514 0-9.998 4.486-10 10.002 0 1.762.46 3.481 1.335 4.997L2 22l5.126-1.344A9.96 9.96 0 0012.032 22h.004c5.514 0 9.998-4.486 10-10.002A9.93 9.93 0 0019.106 4.93 9.934 9.934 0 0012.032 2zm5.828 14.212c-.245.69-1.425 1.318-1.976 1.402-.503.076-1.139.108-1.838-.116-.424-.135-.968-.315-1.664-.615-2.927-1.264-4.839-4.212-4.985-4.407-.146-.195-1.19-1.584-1.19-3.021 0-1.438.753-2.144 1.02-2.437.268-.292.584-.365.778-.365.195 0 .389.002.56.01.18.009.421-.068.659.503.245.588.831 2.025.904 2.172.073.146.122.317.024.512-.097.195-.146.317-.292.487-.146.17-.307.381-.438.512-.146.146-.299.305-.128.598.17.292.758 1.251 1.628 2.026 1.118.997 2.061 1.306 2.353 1.452.292.146.462.122.633-.073.17-.195.73-.852.925-1.144.195-.292.39-.244.657-.146.268.097 1.703.803 1.995.95.292.146.487.219.56.341.073.121.073.706-.172 1.396z"/>
                                    </svg>
                                </span>
                                <span class="min-w-0">
                                    <span class="block text-[11px] font-bold uppercase tracking-[0.12em] text-ink-400 leading-none">Telepon / WhatsApp</span>
                                    <span class="block text-[11px] font-semibold text-ink-700 dark:text-ink-200 group-hover:text-up-primary transition-colors mt-0.5">{{ $storePhone }}</span>
                                </span>
                            </a>
                        @endif
                    </div>
                @endif
                @if (!empty($webConfig['operating_hours']))
                    <p class="text-[11px] text-ink-400 dark:text-ink-500">Jam Buka: {{ $webConfig['operating_hours'] }}</p>
                @endif
                @if (!empty($webConfig['social_links']) && is_array($webConfig['social_links']))
                    <div class="flex items-center gap-3 pt-1 text-[11px]">
                        @if (!empty($webConfig['social_links']['instagram']))
                            <a href="{{ $webConfig['social_links']['instagram'] }}" target="_blank" rel="noopener noreferrer" class="text-ink-400 hover:text-up-primary transition-colors">Instagram</a>
                        @endif
                        @if (!empty($webConfig['social_links']['tiktok']))
                            <a href="{{ $webConfig['social_links']['tiktok'] }}" target="_blank" rel="noopener noreferrer" class="text-ink-400 hover:text-up-primary transition-colors">TikTok</a>
                        @endif
                        @if (!empty($webConfig['social_links']['shopee']))
                            <a href="{{ $webConfig['social_links']['shopee'] }}" target="_blank" rel="noopener noreferrer" class="text-ink-400 hover:text-up-primary transition-colors">Shopee</a>
                        @endif
                        @if (!empty($webConfig['social_links']['tokopedia']))
                            <a href="{{ $webConfig['social_links']['tokopedia'] }}" target="_blank" rel="noopener noreferrer" class="text-ink-400 hover:text-up-primary transition-colors">Tokopedia</a>
                        @endif
                    </div>
                @endif
            </div>
        </div>
    </footer>

    <!-- Floating WhatsApp Action (@emil-design-eng tactile) -->
    @if (($webConfig['wa_floating_active'] ?? true) && ! $isCartFlow)
        @php
            // Memakai $waLink dari blok identitas: nomor sama, pesan sama, rujukan URL sama.
            $waUrl = $waLink;
            $hasBottomCtaBar = ($cartCount > 0 || request()->routeIs('shop.detail'));
        @endphp
        <div class="fixed {{ $hasBottomCtaBar ? 'bottom-[156px]' : 'bottom-24' }} md:bottom-6 right-4 sm:right-6 z-40 group"
             x-data="{ showTooltip: false }">
            <a href="{{ $waUrl }}" target="_blank" rel="noopener noreferrer"
               @mouseenter="showTooltip = true"
               @mouseleave="showTooltip = false"
               class="flex items-center justify-center w-12 h-12 sm:w-14 sm:h-14 rounded-full bg-[#25D366] text-white shadow-lg shadow-[#25D366]/35 hover:scale-105 active:scale-95 transition-transform duration-150 cursor-pointer"
               aria-label="Konsultasi WhatsApp">
                <svg class="w-6 h-6 sm:w-7 sm:h-7 fill-current" viewBox="0 0 24 24" aria-hidden="true">
                    <path d="M12.032 2c-5.514 0-9.998 4.486-10 10.002 0 1.762.46 3.481 1.335 4.997L2 22l5.126-1.344A9.96 9.96 0 0012.032 22h.004c5.514 0 9.998-4.486 10-10.002A9.93 9.93 0 0019.106 4.93 9.934 9.934 0 0012.032 2zm5.828 14.212c-.245.69-1.425 1.318-1.976 1.402-.503.076-1.139.108-1.838-.116-.424-.135-.968-.315-1.664-.615-2.927-1.264-4.839-4.212-4.985-4.407-.146-.195-1.19-1.584-1.19-3.021 0-1.438.753-2.144 1.02-2.437.268-.292.584-.365.778-.365.195 0 .389.002.56.01.18.009.421-.068.659.503.245.588.831 2.025.904 2.172.073.146.122.317.024.512-.097.195-.146.317-.292.487-.146.17-.307.381-.438.512-.146.146-.299.305-.128.598.17.292.758 1.251 1.628 2.026 1.118.997 2.061 1.306 2.353 1.452.292.146.462.122.633-.073.17-.195.73-.852.925-1.144.195-.292.39-.244.657-.146.268.097 1.703.803 1.995.95.292.146.487.219.56.341.073.121.073.706-.172 1.396z"/>
                </svg>
            </a>
            <!-- Tooltip origin-aware -->
            <div x-show="showTooltip" x-cloak
                 x-transition:enter="transition-[transform,opacity] ease-[cubic-bezier(0.23,1,0.32,1)] duration-150"
                 x-transition:enter-start="opacity-0 scale-95 translate-y-1"
                 x-transition:enter-end="opacity-100 scale-100 translate-y-0"
                 class="hidden sm:block absolute right-16 top-1/2 -translate-y-1/2 px-3 py-1.5 rounded-xl bg-ink-900 text-white text-xs font-semibold whitespace-nowrap shadow-xl border border-white/10 pointer-events-none">
                Konsultasi WhatsApp CS
            </div>
        </div>
    @endif

    <!-- Pop-up Promosi Modal (CMS) -->
    @if (($webConfig['popup_active'] ?? false) && !empty($webConfig['popup_banner_id']))
        @php
            $popupBanner = \App\Modules\Marketplace\Models\WebBanner::find($webConfig['popup_banner_id']);
            $freq = $webConfig['popup_frequency'] ?? 'once_per_day';
        @endphp
        @if ($popupBanner && $popupBanner->is_active)
        <div x-data="{
                open: false,
                init() {
                    const freq = '{{ $freq }}';
                    const key = 'ute_popup_closed_{{ $popupBanner->id }}';
                    const lastClosed = localStorage.getItem(key);
                    const now = new Date().getTime();

                    if (freq === 'always') {
                        setTimeout(() => this.open = true, 1000);
                        return;
                    }

                    if (freq === 'once_per_day' && lastClosed) {
                        const oneDay = 24 * 60 * 60 * 1000;
                        if (now - parseInt(lastClosed, 10) < oneDay) return;
                    }

                    if (freq === 'once_per_session' && sessionStorage.getItem(key)) {
                        return;
                    }

                    setTimeout(() => this.open = true, 1000);
                },
                close() {
                    this.open = false;
                    const key = 'ute_popup_closed_{{ $popupBanner->id }}';
                    try {
                        localStorage.setItem(key, new Date().getTime().toString());
                        sessionStorage.setItem(key, 'true');
                    } catch(e) {}
                }
             }"
             x-show="open" x-cloak
             role="dialog"
             aria-modal="true"
             class="ui-v2 fixed inset-0 z-50 flex items-center justify-center p-4 bg-slate-950/65"
             x-transition:enter="transition-opacity ease-[cubic-bezier(0.32,0.72,0,1)] duration-200"
             x-transition:enter-start="opacity-0"
             x-transition:enter-end="opacity-100"
             x-transition:leave="transition-opacity ease-[cubic-bezier(0.23,1,0.32,1)] duration-150"
             x-transition:leave-start="opacity-100"
             x-transition:leave-end="opacity-0">
            <div class="relative max-w-md w-full bg-up-bg-surface rounded-2xl overflow-hidden shadow-2xl border border-up-border text-up-text"
                 @click.away="close()"
                 x-transition:enter="transition-[transform,opacity] ease-[cubic-bezier(0.32,0.72,0,1)] duration-200"
                 x-transition:enter-start="opacity-0 scale-95"
                 x-transition:enter-end="opacity-100 scale-100">
                <button type="button" @click="close()"
                        class="absolute top-3 right-3 z-10 w-11 h-11 min-h-[44px] min-w-[44px] sm:w-9 sm:h-9 sm:min-h-[36px] sm:min-w-[36px] rounded-full bg-slate-950/75 text-white flex items-center justify-center hover:bg-slate-950 transition-colors cursor-pointer"
                        aria-label="Tutup promo">
                    <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12" />
                    </svg>
                </button>
                <a href="{{ $popupBanner->target_url ?: '#' }}" @click="close()" class="block group">
                    @if ($popupBanner->tipe_media === 'video' && ($popupBanner->video_desktop || $popupBanner->video_mobile))
                        <video autoplay loop muted playsinline poster="{{ $popupBanner->gambar_desktop }}" class="w-full h-auto object-cover max-h-[420px]">
                            <source src="{{ $popupBanner->video_desktop ?: $popupBanner->video_mobile }}" type="video/mp4">
                        </video>
                    @else
                        <img src="{{ $popupBanner->gambar_desktop }}" alt="{{ $popupBanner->judul }}" class="w-full h-auto object-cover max-h-[420px]">
                    @endif
                    @if ($popupBanner->judul)
                        <div class="p-4 bg-up-bg-surface text-up-text flex items-center justify-between gap-3 border-t border-up-border-subtle">
                            <div class="min-w-0">
                                @if ($popupBanner->badge_label)
                                    <span class="text-[11px] font-bold px-2 py-0.5 rounded bg-up-primary/15 text-up-primary uppercase tracking-wider">{{ $popupBanner->badge_label }}</span>
                                @endif
                                <h4 class="text-sm font-bold text-up-text mt-1 truncate">{{ $popupBanner->judul }}</h4>
                            </div>
                            <span class="text-xs font-semibold text-up-mint flex items-center gap-1 shrink-0 group-hover:translate-x-1 transition-transform">
                                Lihat Promo &rarr;
                            </span>
                        </div>
                    @endif
                </a>
            </div>
        </div>
        @endif
    @endif

    @livewireScripts
</body>
</html>