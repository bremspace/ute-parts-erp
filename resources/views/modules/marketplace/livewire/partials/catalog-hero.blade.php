@php
    $heroDisplayMode = $webConfig['hero_display_mode'] ?? 'hero_standard';
    $heroBanners = $webBanners->where('posisi', 'hero_slider');
    $hasHeroBanners = $heroBanners->isNotEmpty();
    $hasHeroBg = !empty($webConfig['hero_bg_image'] ?? '');
    $heroOverlay = $webConfig['hero_bg_overlay'] ?? 'scrim_dark';
@endphp

@if(($webConfig['hero_active'] ?? true) && $heroDisplayMode === 'carousel_replace' && $hasHeroBanners)
    {{-- Mode 1: Carousel Menggantikan Hero --}}
    <section
        class="relative overflow-hidden rounded-3xl border border-up-border shadow-md bg-slate-950"
        x-data="{
            active: 0,
            total: {{ $heroBanners->count() }},
            touchStartX: 0,
            touchEndX: 0,
            timer: null,
            next() { this.active = (this.active + 1) % this.total; },
            prev() { this.active = (this.active - 1 + this.total) % this.total; },
            start() {
                this.stop();
                if (window.matchMedia && window.matchMedia('(prefers-reduced-motion: reduce)').matches) return;
                if (this.total > 1) this.timer = setInterval(() => this.next(), 5500);
            },
            stop() { if (this.timer) { clearInterval(this.timer); this.timer = null; } },
            handleTouchStart(e) { this.stop(); this.touchStartX = e.changedTouches[0].screenX; },
            handleTouchEnd(e) {
                this.touchEndX = e.changedTouches[0].screenX;
                if (this.touchStartX - this.touchEndX > 45) this.next();
                if (this.touchEndX - this.touchStartX > 45) this.prev();
                this.start();
            }
        }"
        x-init="start()"
        @mouseenter="stop()"
        @mouseleave="start()"
        @touchstart.passive="handleTouchStart($event)"
        @touchend.passive="handleTouchEnd($event)"
    >
        <div class="relative w-full aspect-[16/9] sm:aspect-[21/9] min-h-[180px] sm:min-h-[240px] lg:min-h-[380px] overflow-hidden" style="touch-action: pan-y;">
            @foreach($heroBanners as $bIdx => $banner)
                <a
                    href="{{ $banner->target_url ?: '#' }}"
                    x-show="active === {{ $bIdx }}"
                    x-transition:enter="transition-[opacity,transform] duration-300 ease-[cubic-bezier(0.23,1,0.32,1)]"
                    x-transition:enter-start="opacity-0 scale-[0.99]"
                    x-transition:enter-end="opacity-100 scale-100"
                    x-transition:leave="transition-[opacity,transform] duration-200 ease-[cubic-bezier(0.23,1,0.32,1)]"
                    x-transition:leave-start="opacity-100 scale-100"
                    x-transition:leave-end="opacity-0 scale-[0.99]"
                    class="absolute inset-0 block group"
                >
                    @if($banner->tipe_media === 'video' && ($banner->video_desktop || $banner->video_mobile))
                        <video autoplay loop muted playsinline poster="{{ $banner->gambar_desktop }}" class="w-full h-full object-cover">
                            <source src="{{ $banner->video_desktop ?: $banner->video_mobile }}" type="video/mp4">
                        </video>
                    @else
                        <img src="{{ $banner->gambar_desktop }}" alt="{{ $banner->judul }}" class="w-full h-full object-cover" decoding="async">
                    @endif

                    <div class="absolute inset-0 bg-gradient-to-t from-slate-950/90 via-slate-950/40 to-transparent p-5 sm:p-10 flex flex-col justify-end">
                        <div class="max-w-2xl space-y-2">
                            @if($banner->badge_label)
                                <span class="inline-flex items-center gap-1.5 px-3 py-1 rounded-full text-[11px] font-bold uppercase tracking-wider bg-up-primary text-white w-fit">
                                    <span class="w-1.5 h-1.5 rounded-full bg-emerald-400" aria-hidden="true"></span>
                                    <span>{{ $banner->badge_label }}</span>
                                </span>
                            @endif
                            <h2 class="text-xl sm:text-3xl font-bold text-white leading-tight">
                                {{ $banner->judul }}
                            </h2>
                            @if($banner->deskripsi)
                                <p class="text-xs sm:text-sm text-slate-200 line-clamp-2 leading-relaxed max-w-xl">
                                    {{ $banner->deskripsi }}
                                </p>
                            @endif
                        </div>
                    </div>
                </a>
            @endforeach
        </div>

        @if($heroBanners->count() > 1)
            <button
                type="button"
                @click="prev()"
                class="absolute left-3 sm:left-4 top-1/2 -translate-y-1/2 z-20 w-11 h-11 min-w-[44px] min-h-[44px] rounded-full bg-slate-900/85 hover:bg-slate-900 border border-white/20 text-white flex items-center justify-center transition-[background-color,transform] duration-150 active:scale-95 cursor-pointer shadow-lg"
                aria-label="Slide sebelumnya"
            >
                <svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M15 19l-7-7 7-7" />
                </svg>
            </button>

            <button
                type="button"
                @click="next()"
                class="absolute right-3 sm:right-4 top-1/2 -translate-y-1/2 z-20 w-11 h-11 min-w-[44px] min-h-[44px] rounded-full bg-slate-900/85 hover:bg-slate-900 border border-white/20 text-white flex items-center justify-center transition-[background-color,transform] duration-150 active:scale-95 cursor-pointer shadow-lg"
                aria-label="Slide berikutnya"
            >
                <svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M9 5l7 7-7 7" />
                </svg>
            </button>

            <div class="absolute bottom-3 sm:bottom-5 left-1/2 -translate-x-1/2 z-20 flex items-center gap-1.5 px-3 py-1.5 rounded-full bg-slate-900/85 border border-white/15">
                @foreach($heroBanners as $bIdx => $banner)
                    <button
                        type="button"
                        @click="active = {{ $bIdx }}"
                        class="p-1.5 cursor-pointer flex items-center justify-center"
                        aria-label="Pilih slide {{ $bIdx + 1 }}"
                    >
                        <span
                            class="h-2 rounded-full transition-[width,background-color] duration-200 block"
                            :class="active === {{ $bIdx }} ? 'w-6 bg-emerald-400' : 'w-2 bg-white/50 hover:bg-white/80'"
                        ></span>
                    </button>
                @endforeach
            </div>
        @endif
    </section>
@elseif($webConfig['hero_active'] ?? true)
    {{-- Opsi A: Compact Device & Part Finder Hero (Light-coherent default, directional dark scrim only when hero_bg_image set) --}}
    @php
        $features = $webConfig['hero_features'] ?? null;
        if (is_string($features)) $features = json_decode($features, true);
        if (!is_array($features)) {
            $features = [
                ['icon' => 'qc', 'text' => '100% Diagnostic QC Passed'],
                ['icon' => 'shield', 'text' => 'Garansi Ganti Unit'],
                ['icon' => 'clock', 'text' => 'Ambil Cepat di Cabang'],
            ];
        }

        $stats = $webConfig['hero_stats'] ?? null;
        if (is_string($stats)) $stats = json_decode($stats, true);
        if (!is_array($stats)) {
            $stats = [
                ['label' => 'Item Terkatalog', 'type' => 'dynamic_catalog', 'val' => ''],
                ['label' => 'Pick-up Center', 'type' => 'fixed', 'val' => '5 Cabang'],
                ['label' => 'Kepuasan', 'type' => 'fixed', 'val' => '99.4%'],
            ];
        }

        $isSlider = ($webConfig['hero_right_widget'] ?? 'member_card') === 'banner_slider' && $hasHeroBanners;
        $surfaceText = $hasHeroBg ? 'text-white' : 'text-up-text';
        $surfaceMuted = $hasHeroBg ? 'text-slate-200' : 'text-up-text-secondary';
        $surfaceBorder = $hasHeroBg ? 'border-white/15' : 'border-up-border';
    @endphp

    <section
        class="relative overflow-hidden rounded-3xl border shadow-sm p-4 sm:p-6 lg:p-8 {{ $hasHeroBg ? 'bg-slate-950 text-white border-slate-800' : 'bg-up-bg-surface text-up-text border-up-border' }}"
        @if($hasHeroBg) data-theme-surface="dark" @endif
    >
        @if($hasHeroBg)
            <img src="{{ $webConfig['hero_bg_image'] }}" alt="Hero Background" class="absolute inset-0 w-full h-full object-cover pointer-events-none select-none z-0" decoding="async">
            @if($heroOverlay === 'scrim_heavy')
                <div class="absolute inset-0 bg-slate-950/85 z-[1]"></div>
            @elseif($heroOverlay === 'glass_card')
                <div class="absolute inset-0 bg-slate-950/55 z-[1]"></div>
            @else
                <div class="absolute inset-0 bg-gradient-to-r from-slate-950/92 via-slate-950/80 to-slate-950/35 z-[1]"></div>
            @endif
        @else
            <div class="circuit-line absolute top-0 inset-x-0 h-[2px] opacity-60 pointer-events-none" aria-hidden="true"></div>
        @endif

        <div class="grid grid-cols-1 lg:grid-cols-12 gap-5 lg:gap-8 items-center relative z-10">
            <div class="lg:col-span-7 space-y-3.5 sm:space-y-4 min-w-0 {{ ($hasHeroBg && $heroOverlay === 'glass_card') ? 'p-5 sm:p-6 rounded-2xl bg-slate-950/90 border border-white/15 shadow-xl' : '' }}">
                @if(!empty($webConfig['hero_badge_text']))
                    <div class="inline-flex items-center gap-2 px-3 py-1 rounded-full text-[11px] font-semibold tracking-wide {{ $hasHeroBg ? 'bg-white/15 text-slate-100 border border-white/20' : 'bg-up-primary/10 text-up-primary border border-up-primary/20' }} max-w-full">
                        <span class="w-1.5 h-1.5 rounded-full bg-emerald-500 shrink-0" aria-hidden="true"></span>
                        <span class="truncate">{{ $webConfig['hero_badge_text'] }}</span>
                    </div>
                @endif

                <div class="space-y-2">
                    <h1 class="font-display text-2xl sm:text-3xl lg:text-4xl font-bold tracking-tight leading-[1.18] {{ $surfaceText }} break-words">
                        {!! nl2br(e(filled($webConfig['hero_headline'] ?? null) ? $webConfig['hero_headline'] : "Suku Cadang Presisi.\nGaransi Nyata Toko Resmi.")) !!}
                    </h1>
                    <p class="text-xs sm:text-sm {{ $surfaceMuted }} max-w-xl leading-relaxed break-words">
                        {{ filled($webConfig['hero_subheadline'] ?? null) ? $webConfig['hero_subheadline'] : 'Layar LCD grade OEM, modul baterai densitas tinggi, hingga sparepart IC dengan kalibrasi uji pabrik.' }}
                    </p>
                </div>

                {{-- Feature Highlights --}}
                <div class="flex flex-wrap gap-1.5 sm:gap-2 text-xs">
                    @foreach($features as $feat)
                        <div class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-xl border text-[11px] font-medium {{ $hasHeroBg ? 'bg-white/10 border-white/15 text-slate-100' : 'bg-up-bg-muted border-up-border-subtle text-up-text-secondary' }} max-w-full min-w-0">
                            <svg class="w-3.5 h-3.5 text-emerald-500 shrink-0" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M5 13l4 4L19 7" />
                            </svg>
                            <span class="truncate">{{ $feat['text'] ?? '' }}</span>
                        </div>
                    @endforeach
                </div>

                {{-- Compact Stats Strip --}}
                <div class="pt-3 border-t {{ $surfaceBorder }} flex items-center gap-5 sm:gap-10 flex-wrap">
                    @foreach($stats as $st)
                        <div class="min-w-0">
                            <div class="text-lg sm:text-2xl font-bold tabular-nums tracking-tight {{ $surfaceText }}">
                                {{ ($st['type'] ?? '') === 'dynamic_catalog' ? $products->total().'+' : ($st['val'] ?? '') }}
                            </div>
                            <div class="text-[11px] {{ $hasHeroBg ? 'text-slate-300' : 'text-up-text-muted' }} uppercase tracking-wider font-semibold">
                                {{ $st['label'] ?? '' }}
                            </div>
                        </div>
                    @endforeach
                </div>
            </div>

            {{-- Right Widget: Slider OR Compact Member Strip --}}
            <div class="lg:col-span-5 min-w-0 w-full">
                @if($isSlider)
                    <div
                        class="rounded-2xl overflow-hidden border {{ $surfaceBorder }} shadow-md relative bg-slate-950"
                        x-data="{
                            active: 0,
                            total: {{ $heroBanners->count() }},
                            next() { this.active = (this.active + 1) % this.total; },
                            prev() { this.active = (this.active - 1 + this.total) % this.total; },
                            timer: null,
                            start() {
                                this.stop();
                                if (window.matchMedia && window.matchMedia('(prefers-reduced-motion: reduce)').matches) return;
                                if (this.total > 1) this.timer = setInterval(() => this.next(), 4500);
                            },
                            stop() { if (this.timer) { clearInterval(this.timer); this.timer = null; } }
                        }"
                        x-init="start()"
                        @mouseenter="stop()"
                        @mouseleave="start()"
                    >
                        <div class="relative aspect-[16/9] sm:h-64 sm:aspect-auto w-full overflow-hidden">
                            @foreach($heroBanners as $bIdx => $banner)
                                <a
                                    href="{{ $banner->target_url ?: '#' }}"
                                    x-show="active === {{ $bIdx }}"
                                    x-transition:enter="transition-[opacity,transform] duration-250 ease-[cubic-bezier(0.23,1,0.32,1)]"
                                    x-transition:enter-start="opacity-0 scale-[0.98]"
                                    x-transition:enter-end="opacity-100 scale-100"
                                    x-transition:leave="transition-opacity duration-150 ease-[cubic-bezier(0.23,1,0.32,1)]"
                                    x-transition:leave-start="opacity-100"
                                    x-transition:leave-end="opacity-0"
                                    class="absolute inset-0 block group"
                                >
                                    @if($banner->tipe_media === 'video' && ($banner->video_desktop || $banner->video_mobile))
                                        <video autoplay loop muted playsinline poster="{{ $banner->gambar_desktop }}" class="w-full h-full object-cover">
                                            <source src="{{ $banner->video_desktop ?: $banner->video_mobile }}" type="video/mp4">
                                        </video>
                                    @else
                                        <img src="{{ $banner->gambar_desktop }}" alt="{{ $banner->judul }}" class="w-full h-full object-cover" decoding="async">
                                    @endif
                                    <div class="absolute inset-0 bg-gradient-to-t from-slate-950/90 via-slate-950/30 to-transparent p-4 flex flex-col justify-end">
                                        @if($banner->badge_label)
                                            <span class="inline-block px-2 py-0.5 rounded text-[11px] font-bold bg-up-primary text-white w-max uppercase tracking-wider mb-1">
                                                {{ $banner->badge_label }}
                                            </span>
                                        @endif
                                        <h3 class="text-sm sm:text-base font-bold text-white">{{ $banner->judul }}</h3>
                                    </div>
                                </a>
                            @endforeach
                        </div>

                        @if($heroBanners->count() > 1)
                            <div class="absolute bottom-2.5 right-3 flex items-center gap-1 z-20">
                                @foreach($heroBanners as $bIdx => $banner)
                                    <button type="button" @click="active = {{ $bIdx }}" class="p-1 cursor-pointer" aria-label="Pilih banner {{ $bIdx + 1 }}">
                                        <span class="h-1.5 rounded-full transition-[width,background-color] duration-200 block" :class="active === {{ $bIdx }} ? 'w-5 bg-emerald-400' : 'w-1.5 bg-white/50'"></span>
                                    </button>
                                @endforeach
                            </div>
                        @endif
                    </div>
                @else
                    {{-- Compact Member Strip on Mobile, Structured Tier Card on Tablet/Desktop --}}
                    <div class="rounded-2xl p-3.5 sm:p-5 border {{ $hasHeroBg ? 'bg-slate-900/90 border-white/15 text-white' : 'bg-up-bg-muted/70 border-up-border text-up-text' }} space-y-3">
                        <div class="flex items-center justify-between gap-2 pb-2.5 border-b {{ $surfaceBorder }}">
                            <div class="min-w-0">
                                <span class="text-[11px] font-bold uppercase tracking-wider text-emerald-600 dark:text-emerald-400 block truncate">Keanggotaan &amp; Bengkel</span>
                                <h3 class="text-sm font-bold {{ $surfaceText }} truncate">Tingkatan Harga Spesial</h3>
                            </div>
                            <span class="px-2.5 py-0.5 rounded-full text-[11px] font-bold shrink-0 {{ $hasHeroBg ? 'bg-white/15 text-white' : 'bg-up-bg-surface border border-up-border text-up-text-secondary' }}">Otomatis</span>
                        </div>

                        <div class="grid grid-cols-3 sm:grid-cols-1 gap-2 text-xs">
                            <div class="flex flex-col sm:flex-row sm:items-center justify-between p-2 sm:p-2.5 rounded-xl border {{ $hasHeroBg ? 'bg-white/5 border-white/10' : 'bg-up-bg-surface border-up-border-subtle' }} gap-1">
                                <span class="font-semibold text-[11px] sm:text-xs truncate">Silver</span>
                                <span class="font-bold tabular-nums text-[11px] sm:text-xs text-up-text-secondary {{ $hasHeroBg ? 'text-slate-200' : '' }}">Diskon 3%</span>
                            </div>
                            <div class="flex flex-col sm:flex-row sm:items-center justify-between p-2 sm:p-2.5 rounded-xl border {{ $hasHeroBg ? 'bg-white/5 border-white/10' : 'bg-up-bg-surface border-up-border-subtle' }} gap-1">
                                <span class="font-semibold text-[11px] sm:text-xs truncate">Gold</span>
                                <span class="font-bold tabular-nums text-[11px] sm:text-xs text-amber-600 dark:text-amber-300">Diskon 5%</span>
                            </div>
                            <div class="flex flex-col sm:flex-row sm:items-center justify-between p-2 sm:p-2.5 rounded-xl border border-up-primary/30 bg-up-primary/10 gap-1">
                                <span class="font-semibold text-[11px] sm:text-xs text-up-primary truncate">Mitra</span>
                                <span class="font-bold tabular-nums text-[11px] sm:text-xs text-emerald-600 dark:text-emerald-400">Harga Khusus</span>
                            </div>
                        </div>

                        @guest('customer')
                            <a href="{{ route('customer.register') }}" class="w-full min-h-[44px] px-4 py-2.5 rounded-xl bg-up-primary hover:bg-indigo-600 text-white font-bold text-xs transition-colors active:scale-[0.98] flex items-center justify-center gap-2 shadow-sm cursor-pointer">
                                <span>Buat Akun Sekarang</span>
                                <svg class="w-4 h-4 shrink-0" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M14 5l7 7m0 0l-7 7m7-7H3" />
                                </svg>
                            </a>
                        @else
                            <a href="{{ route('customer.account') }}" class="w-full min-h-[44px] px-4 py-2.5 rounded-xl border {{ $hasHeroBg ? 'bg-white/10 hover:bg-white/20 text-white border-white/20' : 'bg-up-bg-surface hover:bg-up-bg-hover text-up-text border-up-border' }} font-bold text-xs transition-colors active:scale-[0.98] flex items-center justify-center gap-2 cursor-pointer">
                                <span>Lihat Tingkat Akun Saya</span>
                                <svg class="w-4 h-4 shrink-0" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M9 5l7 7-7 7" />
                                </svg>
                            </a>
                        @endguest
                    </div>
                @endif
            </div>
        </div>
    </section>

    {{-- Mode 3: Banner Carousel Tambahan di Bawah Hero --}}
    @if($heroDisplayMode === 'hero_and_carousel' && $hasHeroBanners)
        <section
            class="relative overflow-hidden rounded-3xl border border-up-border shadow-md bg-slate-950"
            x-data="{
                active: 0,
                total: {{ $heroBanners->count() }},
                touchStartX: 0,
                touchEndX: 0,
                timer: null,
                next() { this.active = (this.active + 1) % this.total; },
                prev() { this.active = (this.active - 1 + this.total) % this.total; },
                start() {
                    this.stop();
                    if (window.matchMedia && window.matchMedia('(prefers-reduced-motion: reduce)').matches) return;
                    if (this.total > 1) this.timer = setInterval(() => this.next(), 5500);
                },
                stop() { if (this.timer) { clearInterval(this.timer); this.timer = null; } },
                handleTouchStart(e) { this.stop(); this.touchStartX = e.changedTouches[0].screenX; },
                handleTouchEnd(e) {
                    this.touchEndX = e.changedTouches[0].screenX;
                    if (this.touchStartX - this.touchEndX > 45) this.next();
                    if (this.touchEndX - this.touchStartX > 45) this.prev();
                    this.start();
                }
            }"
            x-init="start()"
            @mouseenter="stop()"
            @mouseleave="start()"
            @touchstart.passive="handleTouchStart($event)"
            @touchend.passive="handleTouchEnd($event)"
        >
            <div class="relative w-full aspect-[21/9] min-h-[150px] sm:min-h-[210px] lg:min-h-[280px] overflow-hidden" style="touch-action: pan-y;">
                @foreach($heroBanners as $bIdx => $banner)
                    <a
                        href="{{ $banner->target_url ?: '#' }}"
                        x-show="active === {{ $bIdx }}"
                        x-transition:enter="transition-[opacity,transform] duration-300 ease-[cubic-bezier(0.23,1,0.32,1)]"
                        x-transition:enter-start="opacity-0 scale-[0.99]"
                        x-transition:enter-end="opacity-100 scale-100"
                        x-transition:leave="transition-opacity duration-200 ease-[cubic-bezier(0.23,1,0.32,1)]"
                        x-transition:leave-start="opacity-100"
                        x-transition:leave-end="opacity-0"
                        class="absolute inset-0 block group"
                    >
                        <img src="{{ $banner->gambar_desktop }}" alt="{{ $banner->judul }}" class="w-full h-full object-cover" decoding="async">
                        <div class="absolute inset-0 bg-gradient-to-t from-slate-950/90 via-slate-950/30 to-transparent p-5 sm:p-8 flex flex-col justify-end">
                            <div class="max-w-xl space-y-1.5">
                                @if($banner->badge_label)
                                    <span class="inline-block px-2.5 py-0.5 rounded-full text-[11px] font-bold uppercase tracking-wider bg-up-primary text-white w-fit">
                                        {{ $banner->badge_label }}
                                    </span>
                                @endif
                                <h3 class="text-base sm:text-2xl font-bold text-white">{{ $banner->judul }}</h3>
                                @if($banner->deskripsi)
                                    <p class="text-xs text-slate-200 line-clamp-1">{{ $banner->deskripsi }}</p>
                                @endif
                            </div>
                        </div>
                    </a>
                @endforeach
            </div>

            @if($heroBanners->count() > 1)
                <div class="absolute bottom-3 right-4 z-20 flex items-center gap-1 px-2.5 py-1 rounded-full bg-slate-900/85 border border-white/15">
                    @foreach($heroBanners as $bIdx => $banner)
                        <button type="button" @click="active = {{ $bIdx }}" class="p-1 cursor-pointer" aria-label="Pilih slide {{ $bIdx + 1 }}">
                            <span class="h-1.5 rounded-full transition-[width,background-color] duration-200 block" :class="active === {{ $bIdx }} ? 'w-5 bg-emerald-400' : 'w-1.5 bg-white/50'"></span>
                        </button>
                    @endforeach
                </div>
            @endif
        </section>
    @endif
@endif
