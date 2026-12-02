@props([
    'variant' => 'button', // button | banner
])

<div x-data="pwaInstaller()" x-cloak x-show="canInstall && !dismissed" {{ $attributes->merge(['class' => 'ui-v2']) }}>
    @if($variant === 'banner')
        <div class="px-4 py-2.5 rounded-2xl bg-slate-900 border border-up-primary/35 flex items-center justify-between gap-3 text-xs shadow-lg">
            <div class="flex items-center gap-2.5 min-w-0">
                <div class="w-8 h-8 rounded-lg bg-up-primary flex items-center justify-center shrink-0">
                    <svg class="w-4 h-4 text-up-primary-fg" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.2" d="M4 16v1a3 3 0 003 3h10a3 3 0 003-3v-1m-4-4l-4 4m0 0l-4-4m4 4V4" />
                    </svg>
                </div>
                <div class="min-w-0">
                    <p class="font-medium text-white truncate">Pasang <span x-text="appName"></span> di layar utama</p>
                    <p class="text-[11px] text-slate-300 hidden sm:block truncate" x-text="(appName === 'Bremspace ERP' || appName === 'Ute ERP') ? 'Akses kasir POS & data gudang lebih cepat dan praktis.' : 'Akses katalog sparepart & booking servis lebih cepat.'"></p>
                </div>
            </div>
            <div class="flex items-center gap-2 shrink-0">
                <button
                    type="button"
                    @click="promptInstall()"
                    class="min-h-[38px] px-3.5 py-1.5 rounded-xl bg-up-primary hover:bg-up-primary-dark text-up-primary-fg font-semibold text-xs transition-[transform,background-color] active:scale-95 cursor-pointer"
                >
                    Pasang Aplikasi
                </button>
                <button
                    type="button"
                    @click="dismiss()"
                    class="w-9 h-9 min-h-[38px] min-w-[38px] rounded-xl flex items-center justify-center text-slate-400 hover:text-white hover:bg-white/10 transition-colors cursor-pointer"
                    aria-label="Tutup saran pemasangan"
                >
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12" />
                    </svg>
                </button>
            </div>
        </div>
    @else
        <!-- Compact Header / Toolbar Button -->
        <button
            type="button"
            @click="promptInstall()"
            class="inline-flex items-center justify-center gap-1.5 p-2 sm:px-3 sm:py-1.5 rounded-xl bg-up-primary/15 hover:bg-up-primary/25 border border-up-primary/30 text-up-primary hover:text-white text-xs font-semibold transition-[transform,background-color,color] duration-150 active:scale-[0.97] cursor-pointer min-w-[44px] min-h-[44px] sm:min-w-[38px] sm:min-h-[38px]"
            :title="'Pasang ' + appName + ' sebagai aplikasi mandiri'"
            aria-label="Pasang Aplikasi"
        >
            <svg class="w-4 h-4 text-up-accent shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.2" d="M4 16v1a3 3 0 003 3h10a3 3 0 003-3v-1m-4-4l-4 4m0 0l-4-4m4 4V4" />
            </svg>
            <span class="hidden sm:inline whitespace-nowrap">Pasang Aplikasi</span>
        </button>
    @endif
</div>
