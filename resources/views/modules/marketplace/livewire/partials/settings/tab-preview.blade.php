<div class="space-y-4">
    <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3 p-3.5 rounded-xl bg-up-bg-surface border border-up-border">
        <div class="flex items-center gap-3 flex-wrap">
            <span class="text-xs font-semibold text-up-text">Device Frame:</span>
            <div class="inline-flex rounded-lg p-1 bg-up-bg-muted border border-up-border">
                <button
                    type="button"
                    wire:click="setDevice('desktop')"
                    class="px-3 py-1.5 rounded-md text-xs font-medium transition-[background-color,color,transform] duration-150 active:scale-[0.97] cursor-pointer min-h-[36px] {{ $previewDevice === 'desktop' ? 'bg-up-primary text-white' : 'text-up-text-secondary hover:text-up-text' }}"
                >
                    Desktop (1280px)
                </button>
                <button
                    type="button"
                    wire:click="setDevice('mobile')"
                    class="px-3 py-1.5 rounded-md text-xs font-medium transition-[background-color,color,transform] duration-150 active:scale-[0.97] cursor-pointer min-h-[36px] {{ $previewDevice === 'mobile' ? 'bg-up-primary text-white' : 'text-up-text-secondary hover:text-up-text' }}"
                >
                    Mobile (390px)
                </button>
            </div>
        </div>

        <div class="text-[11px] text-up-text-secondary">
            Simulasi rendering instan storefront publik
        </div>
    </div>

    <div class="flex justify-center p-3 sm:p-8 bg-slate-950 rounded-2xl sm:rounded-3xl border border-slate-800 min-h-[400px] sm:min-h-[600px] overflow-x-auto overflow-y-auto">
        <div class="{{ $previewDevice === 'mobile' ? 'w-[390px] max-w-full border-[6px] sm:border-[8px] border-slate-800 rounded-[32px] sm:rounded-[40px] shadow-2xl overflow-hidden shrink-0' : 'w-full max-w-5xl rounded-2xl border border-white/10 shadow-2xl overflow-hidden' }} bg-slate-100 dark:bg-slate-950 transition-[max-width] duration-300">
            {{-- Top Announcement Simulator --}}
            @if ($brandingForm['topbar_active'] && $brandingForm['topbar_text'])
                <div class="bg-gradient-to-r from-up-primary to-indigo-600 text-white text-[11px] font-semibold py-1.5 overflow-hidden select-none">
                    <div class="animate-marquee flex items-center gap-8 whitespace-nowrap">
                        @for ($i = 0; $i < 2; $i++)
                            <div class="flex items-center gap-8 shrink-0">
                                @for ($j = 0; $j < 3; $j++)
                                    <div class="flex items-center gap-1.5">
                                        <span class="w-1.5 h-1.5 rounded-full bg-up-mint flex-shrink-0"></span>
                                        <span>{{ $brandingForm['topbar_text'] }}</span>
                                    </div>
                                @endfor
                            </div>
                        @endfor
                    </div>
                </div>
            @endif

            {{-- Navbar Simulator (opaque) --}}
            <div class="bg-white dark:bg-slate-900 border-b border-slate-200 dark:border-white/10 px-4 py-3 flex items-center justify-between">
                <div class="flex items-center gap-2">
                    <img src="{{ $brandingForm['store_logo_url'] }}" alt="Logo" class="w-6 h-6 object-contain">
                    <span class="font-bold text-xs text-slate-900 dark:text-white">{{ config('app.name', 'Bremspace') }}</span>
                </div>
                <div class="text-[11px] text-up-mint font-semibold px-2 py-0.5 rounded-full bg-up-mint/10">
                    Official Store
                </div>
            </div>

            {{-- Hero / Banner Simulator --}}
            @php
                $simBg = $uploadHeroBg ? $uploadHeroBg->temporaryUrl() : ($heroForm['hero_bg_image'] ?? '');
                $displayMode = $heroForm['hero_display_mode'] ?? 'hero_standard';
            @endphp

            @if ($heroForm['hero_active'])
                @if ($displayMode === 'carousel_replace')
                    <div class="p-4 sm:p-6">
                        <div class="relative overflow-hidden rounded-2xl bg-slate-900 text-white p-6 sm:p-8 border border-white/10 shadow-xl min-h-[200px] flex flex-col justify-between">
                            <div class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-full bg-up-accent/20 border border-up-accent/40 text-[11px] font-bold text-up-accent w-fit">
                                <span>Banner Carousel Mode (Menggantikan Hero)</span>
                            </div>
                            <div class="space-y-1.5 my-3">
                                <div class="text-xs font-semibold text-up-mint uppercase tracking-wider">Promo Spesial Teknisi</div>
                                <h3 class="text-base sm:text-xl font-black text-white">Diskon Spesial Mitra Bengkel &amp; Reseller 2026</h3>
                                <p class="text-xs text-slate-300">Pengiriman instant &amp; jaminan retur suku cadang terkalibrasi.</p>
                            </div>
                            <div class="flex items-center justify-between pt-2">
                                <div class="flex items-center gap-1.5">
                                    <span class="w-5 h-1.5 rounded-full bg-up-mint"></span>
                                    <span class="w-1.5 h-1.5 rounded-full bg-white/40"></span>
                                    <span class="w-1.5 h-1.5 rounded-full bg-white/40"></span>
                                </div>
                                <span class="text-[11px] text-slate-400 font-mono">Geser Otomatis (5s)</span>
                            </div>
                        </div>
                    </div>
                @else
                    <div class="p-4 sm:p-6 space-y-4">
                        <div class="relative overflow-hidden rounded-2xl bg-slate-900 text-white border border-white/10 shadow-lg">
                            @if ($simBg)
                                <img src="{{ $simBg }}" alt="Hero Background" class="absolute inset-0 w-full h-full object-cover">
                                @if ($heroForm['hero_bg_overlay'] === 'scrim_heavy')
                                    <div class="absolute inset-0 bg-slate-950/85"></div>
                                @elseif ($heroForm['hero_bg_overlay'] === 'glass_card')
                                    <div class="absolute inset-0 bg-slate-950/45"></div>
                                @else
                                    <div class="absolute inset-0 bg-gradient-to-r from-slate-950 via-slate-950/85 to-slate-950/20"></div>
                                @endif
                            @endif

                            <div class="relative z-10 p-5 sm:p-6 space-y-4 {{ ($simBg && $heroForm['hero_bg_overlay'] === 'glass_card') ? 'm-3 p-4 rounded-xl bg-slate-950/90 border border-white/15' : '' }}">
                                <div class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-full bg-white/15 text-[11px] font-semibold text-slate-100">
                                    <span class="w-1.5 h-1.5 rounded-full bg-up-mint"></span>
                                    <span>{{ $heroForm['hero_badge_text'] }}</span>
                                </div>

                                <h3 class="text-lg sm:text-2xl font-black text-white leading-tight whitespace-pre-line">
                                    {{ $heroForm['hero_headline'] }}
                                </h3>

                                <p class="text-xs text-slate-200 leading-relaxed">
                                    {{ $heroForm['hero_subheadline'] }}
                                </p>

                                <div class="flex flex-wrap gap-2 pt-1">
                                    @foreach ($heroForm['hero_features'] as $f)
                                        <div class="flex items-center gap-1.5 px-2.5 py-1 rounded-lg bg-white/10 border border-white/15 text-[11px] text-slate-200">
                                            <svg class="w-3 h-3 text-up-mint shrink-0" fill="none" stroke="currentColor" stroke-width="2.5" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M5 13l4 4L19 7"/></svg>
                                            <span>{{ $f['text'] }}</span>
                                        </div>
                                    @endforeach
                                </div>
                            </div>
                        </div>

                        @if ($displayMode === 'hero_and_carousel')
                            <div class="p-3.5 rounded-xl bg-slate-900/80 border border-dashed border-white/25 text-center">
                                <span class="text-xs text-up-mint font-semibold">Carousel Banner Layar Penuh Aktif Tepat di Bawah Hero</span>
                            </div>
                        @endif
                    </div>
                @endif
            @endif

            {{-- Sample Product Card Simulator --}}
            <div class="p-4 sm:p-6">
                <div class="text-xs font-semibold text-slate-500 uppercase tracking-wider mb-3">Simulasi Kartu Produk</div>
                <div class="max-w-xs p-3.5 rounded-2xl bg-white dark:bg-slate-900 border border-slate-200 dark:border-white/10 shadow-sm space-y-2">
                    <div class="h-28 rounded-xl bg-slate-100 dark:bg-white/5 flex items-center justify-center text-xs text-slate-500">
                        Foto Produk
                    </div>
                    <div class="text-xs font-bold text-slate-900 dark:text-white truncate">LCD Screen OEM Grade iPhone 13 Pro</div>
                    <div class="text-sm font-black text-up-primary tabular-nums">Rp 1.450.000</div>

                    <div class="pt-2 border-t border-slate-100 dark:border-white/10 flex items-center justify-between">
                        @if ($stockForm['stock_display_mode'] === 'exact_number')
                            <span class="text-[11px] font-semibold text-emerald-600 dark:text-emerald-400">Stok: 4 pcs</span>
                        @elseif ($stockForm['stock_display_mode'] === 'badge_only')
                            <span class="text-[11px] font-semibold text-emerald-600 dark:text-emerald-400">Tersedia</span>
                        @else
                            <span class="text-[11px] font-semibold text-amber-600 dark:text-amber-400">Sisa 4 pcs (Segera Habis)</span>
                        @endif

                        @if ($stockForm['show_sold_counter'])
                            <span class="text-[11px] text-slate-500">Terjual 32</span>
                        @endif
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>
