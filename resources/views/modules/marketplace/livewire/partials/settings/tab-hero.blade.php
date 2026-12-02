<div class="grid grid-cols-1 lg:grid-cols-12 gap-5 sm:gap-6">
    <div class="lg:col-span-8 space-y-5 sm:space-y-6">
        {{-- Mode Tampilan Hero & Banner --}}
        <x-ui.card class="p-4 sm:p-6 space-y-4">
            <div>
                <h2 class="text-sm font-semibold text-up-text">Mode Layout Section Hero &amp; Banner</h2>
                <p class="text-xs text-up-text-secondary">Pilih apakah posisi hero tetap, atau digantikan oleh banner carousel layar penuh.</p>
            </div>

            <div class="grid grid-cols-1 sm:grid-cols-3 gap-3">
                <label class="flex flex-col justify-between p-3.5 min-h-[44px] rounded-xl border cursor-pointer transition-[transform,background-color,border-color] duration-150 active:scale-[0.98] {{ $heroForm['hero_display_mode'] === 'hero_standard' ? 'bg-up-primary/10 border-up-primary text-up-text shadow-sm' : 'bg-up-bg-muted border-up-border text-up-text-secondary hover:border-up-border-strong' }}">
                    <div class="flex items-start gap-2.5">
                        <input type="radio" wire:model.live="heroForm.hero_display_mode" value="hero_standard" class="mt-0.5 text-up-primary focus:ring-0">
                        <div>
                            <div class="text-xs font-bold text-up-text flex items-center gap-1.5 flex-wrap">
                                <span>Hero Tetap Standar</span>
                                <span class="text-[11px] px-1.5 py-0.5 rounded bg-up-bg-surface border border-up-border text-up-text-muted font-mono">Default</span>
                            </div>
                            <div class="text-[11px] text-up-text-muted mt-1 leading-snug">
                                Section editorial teks branding dengan widget kanan (member card / mini slider).
                            </div>
                        </div>
                    </div>
                </label>

                <label class="flex flex-col justify-between p-3.5 min-h-[44px] rounded-xl border cursor-pointer transition-[transform,background-color,border-color] duration-150 active:scale-[0.98] {{ $heroForm['hero_display_mode'] === 'carousel_replace' ? 'bg-up-primary/10 border-up-primary text-up-text shadow-sm' : 'bg-up-bg-muted border-up-border text-up-text-secondary hover:border-up-border-strong' }}">
                    <div class="flex items-start gap-2.5">
                        <input type="radio" wire:model.live="heroForm.hero_display_mode" value="carousel_replace" class="mt-0.5 text-up-primary focus:ring-0">
                        <div>
                            <div class="text-xs font-bold text-up-text flex items-center gap-1.5 flex-wrap">
                                <span>Gantikan Hero</span>
                                <span class="text-[11px] px-1.5 py-0.5 rounded bg-up-accent/15 text-up-accent font-semibold">Slider</span>
                            </div>
                            <div class="text-[11px] text-up-text-muted mt-1 leading-snug">
                                Carousel banner layar penuh modern menggantikan seluruh posisi section hero di atas.
                            </div>
                        </div>
                    </div>
                </label>

                <label class="flex flex-col justify-between p-3.5 min-h-[44px] rounded-xl border cursor-pointer transition-[transform,background-color,border-color] duration-150 active:scale-[0.98] {{ $heroForm['hero_display_mode'] === 'hero_and_carousel' ? 'bg-up-primary/10 border-up-primary text-up-text shadow-sm' : 'bg-up-bg-muted border-up-border text-up-text-secondary hover:border-up-border-strong' }}">
                    <div class="flex items-start gap-2.5">
                        <input type="radio" wire:model.live="heroForm.hero_display_mode" value="hero_and_carousel" class="mt-0.5 text-up-primary focus:ring-0">
                        <div>
                            <div class="text-xs font-bold text-up-text flex items-center gap-1.5 flex-wrap">
                                <span>Hero + Carousel</span>
                                <span class="text-[11px] px-1.5 py-0.5 rounded bg-up-mint/15 text-up-mint font-semibold">Kombinasi</span>
                            </div>
                            <div class="text-[11px] text-up-text-muted mt-1 leading-snug">
                                Section hero editorial tetap di atas, disusul banner slider penuh di bawahnya.
                            </div>
                        </div>
                    </div>
                </label>
            </div>
        </x-ui.card>

        {{-- Foto Background Hero & Kontras Dinamis --}}
        <x-ui.card class="p-4 sm:p-6 space-y-4">
            <div class="flex items-center justify-between gap-3 pb-3 border-b border-up-border">
                <div>
                    <h2 class="text-sm font-semibold text-up-text">Foto Background &amp; Kontras Teks Dinamis</h2>
                    <p class="text-xs text-up-text-secondary">Gunakan foto custom sebagai latar belakang hero dengan proteksi keterbacaan teks otomatis.</p>
                </div>
                @if ($uploadHeroBg || $heroForm['hero_bg_image'])
                    <button
                        type="button"
                        wire:click="removeHeroBg"
                        class="inline-flex items-center gap-1.5 px-3 py-2 min-h-[44px] rounded-xl text-xs font-semibold text-up-red bg-up-red/10 hover:bg-up-red/20 active:scale-[0.97] transition-[background-color,transform] duration-150 cursor-pointer shrink-0"
                    >
                        <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16" />
                        </svg>
                        <span>Hapus Background</span>
                    </button>
                @endif
            </div>

            <div class="grid grid-cols-1 sm:grid-cols-12 gap-4 items-center">
                <div class="sm:col-span-4">
                    <div class="relative w-full h-28 rounded-2xl bg-up-bg-muted border border-up-border overflow-hidden flex items-center justify-center">
                        @if ($uploadHeroBg)
                            <img src="{{ $uploadHeroBg->temporaryUrl() }}" alt="Preview" class="w-full h-full object-cover">
                            <span class="absolute bottom-1 right-1 px-1.5 py-0.5 rounded text-[11px] font-bold bg-up-primary text-white">Baru</span>
                        @elseif ($heroForm['hero_bg_image'])
                            <img src="{{ $heroForm['hero_bg_image'] }}" alt="Hero Background" class="w-full h-full object-cover">
                            <span class="absolute bottom-1 right-1 px-1.5 py-0.5 rounded text-[11px] font-bold bg-slate-950/75 text-white">Aktif</span>
                        @else
                            <div class="text-center p-3">
                                <svg class="w-6 h-6 mx-auto text-up-text-muted mb-1" fill="none" stroke="currentColor" stroke-width="1.5" viewBox="0 0 24 24" aria-hidden="true">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M4 16l4.586-4.586a2 2 0 012.828 0L16 16m-2-2l1.586-1.586a2 2 0 012.828 0L20 14m-6-6h.01M6 20h12a2 2 0 002-2V6a2 2 0 00-2-2H6a2 2 0 00-2 2v12a2 2 0 002 2z" />
                                </svg>
                                <span class="text-[11px] text-up-text-muted">Gradien Standar</span>
                            </div>
                        @endif
                    </div>
                </div>

                <div class="sm:col-span-8 space-y-2">
                    <input
                        type="file"
                        wire:model="uploadHeroBg"
                        accept="image/*"
                        class="w-full text-xs text-up-text-secondary file:mr-3 file:py-2 file:px-3.5 file:rounded-xl file:border-0 file:text-xs file:font-semibold file:bg-up-primary/10 file:text-up-primary hover:file:bg-up-primary/20 cursor-pointer min-h-[44px]"
                    >
                    <p class="text-[11px] text-up-text-muted">
                        Disarankan format WebP/JPG ukuran 1920×800px (rasio 21:9 atau landscape). Maksimal 4MB.
                    </p>
                </div>
            </div>

            <div class="pt-3 border-t border-up-border space-y-2">
                <label class="block text-xs font-semibold text-up-text-secondary uppercase tracking-wider">Proteksi Keterbacaan Teks (Dynamic Contrast)</label>
                <div class="grid grid-cols-1 sm:grid-cols-3 gap-2.5">
                    <label class="flex items-center gap-2.5 p-3 min-h-[44px] rounded-xl border cursor-pointer transition-[transform,background-color,border-color] duration-150 active:scale-[0.98] {{ $heroForm['hero_bg_overlay'] === 'scrim_dark' ? 'bg-up-primary/10 border-up-primary text-up-text' : 'bg-up-bg-muted border-up-border text-up-text-secondary hover:border-up-border-strong' }}">
                        <input type="radio" wire:model.live="heroForm.hero_bg_overlay" value="scrim_dark" class="text-up-primary focus:ring-0">
                        <div>
                            <div class="text-xs font-semibold text-up-text">Gradien Gelap Halus</div>
                            <div class="text-[11px] text-up-text-muted">Kombinasi gelap kiri &amp; foto kanan</div>
                        </div>
                    </label>

                    <label class="flex items-center gap-2.5 p-3 min-h-[44px] rounded-xl border cursor-pointer transition-[transform,background-color,border-color] duration-150 active:scale-[0.98] {{ $heroForm['hero_bg_overlay'] === 'scrim_heavy' ? 'bg-up-primary/10 border-up-primary text-up-text' : 'bg-up-bg-muted border-up-border text-up-text-secondary hover:border-up-border-strong' }}">
                        <input type="radio" wire:model.live="heroForm.hero_bg_overlay" value="scrim_heavy" class="text-up-primary focus:ring-0">
                        <div>
                            <div class="text-xs font-semibold text-up-text">Lapisan Gelap Intens</div>
                            <div class="text-[11px] text-up-text-muted">Untuk foto yang sangat terang/ramai</div>
                        </div>
                    </label>

                    <label class="flex items-center gap-2.5 p-3 min-h-[44px] rounded-xl border cursor-pointer transition-[transform,background-color,border-color] duration-150 active:scale-[0.98] {{ $heroForm['hero_bg_overlay'] === 'glass_card' ? 'bg-up-primary/10 border-up-primary text-up-text' : 'bg-up-bg-muted border-up-border text-up-text-secondary hover:border-up-border-strong' }}">
                        <input type="radio" wire:model.live="heroForm.hero_bg_overlay" value="glass_card" class="text-up-primary focus:ring-0">
                        <div>
                            <div class="text-xs font-semibold text-up-text">Panel Gelap Solid</div>
                            <div class="text-[11px] text-up-text-muted">Teks dibungkus card kontras tinggi</div>
                        </div>
                    </label>
                </div>
            </div>
        </x-ui.card>

        {{-- Form Utama Hero --}}
        <x-ui.card class="p-4 sm:p-6 space-y-5">
            <div class="flex items-center justify-between gap-3 pb-3 sm:pb-4 border-b border-up-border">
                <div>
                    <h2 class="text-sm font-semibold text-up-text">Editorial Hero Section</h2>
                    <p class="text-xs text-up-text-secondary">Section utama di halaman depan katalog web konsumen.</p>
                </div>
                <label class="relative inline-flex items-center cursor-pointer min-h-[44px]">
                    <input type="checkbox" wire:model.live="heroForm.hero_active" class="sr-only peer">
                    <div class="w-11 h-6 bg-up-bg-muted border border-up-border peer-focus:outline-none rounded-full peer peer-checked:after:translate-x-full peer-checked:after:border-white after:content-[''] after:absolute after:top-[12px] after:left-[2px] after:bg-white after:border-slate-300 after:border after:rounded-full after:h-5 after:w-5 after:transition-transform peer-checked:bg-up-primary"></div>
                    <span class="ml-2.5 text-xs font-medium text-up-text-secondary select-none">{{ $heroForm['hero_active'] ? 'Hero Aktif' : 'Nonaktif' }}</span>
                </label>
            </div>

            <div class="space-y-4">
                <div>
                    <label class="block text-xs font-semibold text-up-text-secondary uppercase tracking-wider mb-1.5">Pill Badge Text</label>
                    <input
                        type="text"
                        wire:model.live.debounce.300ms="heroForm.hero_badge_text"
                        placeholder="Contoh: Premium Guaranteed Suku Cadang &amp; Servis"
                        class="w-full px-3.5 py-2.5 min-h-[44px] rounded-xl bg-up-bg-muted border border-up-border text-up-text text-base sm:text-xs placeholder:text-up-text-muted focus:outline-none focus:border-up-primary"
                    >
                </div>

                <div>
                    <label class="block text-xs font-semibold text-up-text-secondary uppercase tracking-wider mb-1.5">Headline Utama</label>
                    <textarea
                        wire:model.live.debounce.300ms="heroForm.hero_headline"
                        rows="2"
                        placeholder="Suku Cadang Presisi. Garansi Nyata Toko Resmi."
                        class="w-full px-3.5 py-2.5 rounded-xl bg-up-bg-muted border border-up-border text-up-text text-base sm:text-xs placeholder:text-up-text-muted focus:outline-none focus:border-up-primary"
                    ></textarea>
                    <span class="text-[11px] text-up-text-muted">Gunakan baris baru (enter) untuk pemenggalan judul hero yang proporsional.</span>
                </div>

                <div>
                    <label class="block text-xs font-semibold text-up-text-secondary uppercase tracking-wider mb-1.5">Subheadline / Deskripsi</label>
                    <textarea
                        wire:model.live.debounce.300ms="heroForm.hero_subheadline"
                        rows="3"
                        placeholder="Layar LCD grade OEM, modul baterai densitas tinggi..."
                        class="w-full px-3.5 py-2.5 rounded-xl bg-up-bg-muted border border-up-border text-up-text text-base sm:text-xs placeholder:text-up-text-muted focus:outline-none focus:border-up-primary"
                    ></textarea>
                </div>

                <div>
                    <label class="block text-xs font-semibold text-up-text-secondary uppercase tracking-wider mb-1.5">Widget Sisi Kanan Hero</label>
                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                        <label class="flex items-center gap-3 p-3.5 min-h-[44px] rounded-xl border cursor-pointer transition-[transform,background-color,border-color] duration-150 active:scale-[0.98] {{ $heroForm['hero_right_widget'] === 'member_card' ? 'bg-up-primary/10 border-up-primary text-up-text' : 'bg-up-bg-muted border-up-border text-up-text-secondary hover:border-up-border-strong' }}">
                            <input type="radio" wire:model.live="heroForm.hero_right_widget" value="member_card" class="text-up-primary focus:ring-0">
                            <div>
                                <div class="text-xs font-semibold text-up-text">Member Privileges Card</div>
                                <div class="text-[11px] text-up-text-muted">Keuntungan diskon tier reseller &amp; teknisi</div>
                            </div>
                        </label>

                        <label class="flex items-center gap-3 p-3.5 min-h-[44px] rounded-xl border cursor-pointer transition-[transform,background-color,border-color] duration-150 active:scale-[0.98] {{ $heroForm['hero_right_widget'] === 'banner_slider' ? 'bg-up-primary/10 border-up-primary text-up-text' : 'bg-up-bg-muted border-up-border text-up-text-secondary hover:border-up-border-strong' }}">
                            <input type="radio" wire:model.live="heroForm.hero_right_widget" value="banner_slider" class="text-up-primary focus:ring-0">
                            <div>
                                <div class="text-xs font-semibold text-up-text">Banner Slider Promosi</div>
                                <div class="text-[11px] text-up-text-muted">Carousel gambar banner promo aktif</div>
                            </div>
                        </label>
                    </div>
                </div>
            </div>
        </x-ui.card>

        {{-- Trust Highlights & Stat Counters --}}
        <x-ui.card class="p-4 sm:p-6 space-y-5">
            <h2 class="text-sm font-semibold text-up-text">Trust Highlights &amp; Statistik</h2>
            <div class="grid grid-cols-1 sm:grid-cols-3 gap-3 sm:gap-4">
                @foreach ($heroForm['hero_features'] as $idx => $feat)
                    <div class="p-3.5 rounded-xl bg-up-bg-muted border border-up-border space-y-2">
                        <div class="text-[11px] font-semibold text-up-text-muted uppercase tracking-wider">Highlight #{{ $idx + 1 }}</div>
                        <input
                            type="text"
                            wire:model.live="heroForm.hero_features.{{ $idx }}.text"
                            class="w-full px-3 py-2 min-h-[44px] rounded-lg bg-up-bg-surface border border-up-border text-up-text text-base sm:text-xs focus:outline-none focus:border-up-primary"
                        >
                    </div>
                @endforeach
            </div>

            <div class="pt-3 border-t border-up-border grid grid-cols-1 sm:grid-cols-3 gap-3 sm:gap-4">
                @foreach ($heroForm['hero_stats'] as $idx => $stat)
                    <div class="p-3.5 rounded-xl bg-up-bg-muted border border-up-border space-y-2">
                        <label class="block text-[11px] font-semibold text-up-text-muted uppercase tracking-wider">Stat #{{ $idx + 1 }} ({{ $stat['label'] }})</label>
                        @if ($stat['type'] === 'dynamic_catalog')
                            <div class="text-xs text-up-mint font-semibold py-2 px-2.5 bg-up-mint/10 rounded-lg border border-up-mint/25">
                                Dihitung Otomatis dari Total Produk
                            </div>
                        @else
                            <input
                                type="text"
                                wire:model.live="heroForm.hero_stats.{{ $idx }}.val"
                                class="w-full px-3 py-2 min-h-[44px] rounded-lg bg-up-bg-surface border border-up-border text-up-text text-base sm:text-xs focus:outline-none focus:border-up-primary"
                            >
                        @endif
                    </div>
                @endforeach
            </div>
        </x-ui.card>
    </div>

    {{-- Quick Preview Widget Hero (always high contrast) --}}
    <div class="lg:col-span-4 space-y-4">
        @php
            $previewBg = $uploadHeroBg ? $uploadHeroBg->temporaryUrl() : ($heroForm['hero_bg_image'] ?? '');
        @endphp
        <div class="relative overflow-hidden rounded-2xl bg-slate-900 border border-slate-800 text-white shadow-xl">
            @if ($previewBg)
                <img src="{{ $previewBg }}" alt="Background" class="absolute inset-0 w-full h-full object-cover">
                @if ($heroForm['hero_bg_overlay'] === 'scrim_heavy')
                    <div class="absolute inset-0 bg-slate-950/85"></div>
                @elseif ($heroForm['hero_bg_overlay'] === 'glass_card')
                    <div class="absolute inset-0 bg-slate-950/45"></div>
                @else
                    <div class="absolute inset-0 bg-gradient-to-r from-slate-950 via-slate-950/85 to-slate-950/20"></div>
                @endif
            @endif

            <div class="relative z-10 p-5 space-y-4 {{ ($previewBg && $heroForm['hero_bg_overlay'] === 'glass_card') ? 'm-3 p-4 rounded-xl bg-slate-950/90 border border-white/15' : '' }}">
                <div class="flex items-center justify-between text-xs text-slate-300 pb-2 border-b border-white/10">
                    <div class="flex items-center gap-1.5 font-mono text-[11px] uppercase tracking-wider">
                        <span>Pratinjau Hero Cepat</span>
                        <span class="text-[11px] px-1.5 py-0.5 rounded bg-white/10 text-slate-200">{{ $heroForm['hero_display_mode'] }}</span>
                    </div>
                    <span class="w-2 h-2 rounded-full {{ $heroForm['hero_active'] ? 'bg-up-mint' : 'bg-red-400' }}"></span>
                </div>

                <div class="space-y-3">
                    <div class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-full bg-white/15 text-[11px] font-semibold text-slate-100">
                        <span class="w-1.5 h-1.5 rounded-full bg-up-mint"></span>
                        <span>{{ $heroForm['hero_badge_text'] ?: 'Badge Hero' }}</span>
                    </div>

                    <h3 class="text-base font-black leading-tight text-white whitespace-pre-line">
                        {{ $heroForm['hero_headline'] ?: 'Headline Toko' }}
                    </h3>

                    <p class="text-xs text-slate-200 leading-relaxed line-clamp-3">
                        {{ $heroForm['hero_subheadline'] ?: 'Deskripsi keunggulan produk...' }}
                    </p>

                    <div class="pt-3 border-t border-white/10 flex flex-wrap gap-2">
                        @foreach ($heroForm['hero_features'] as $f)
                            <span class="inline-flex items-center gap-1 text-[11px] px-2 py-1 rounded-md bg-white/10 border border-white/15 text-slate-200">
                                <svg class="w-3 h-3 text-up-mint shrink-0" fill="none" stroke="currentColor" stroke-width="2.5" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M5 13l4 4L19 7"/></svg>
                                <span>{{ $f['text'] }}</span>
                            </span>
                        @endforeach
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>
