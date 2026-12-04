<div class="space-y-6"
     x-data="{
        device: @entangle('previewDevice'),
        activeTab: @entangle('activeTab'),
     }"
     @keydown.window.prevent.cmd.s="$wire.save()"
     @keydown.window.prevent.ctrl.s="$wire.save()">

    {{-- Top Action Bar --}}
    <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4 pb-4 border-b border-up-border">
        <div class="min-w-0">
            <div class="flex items-center gap-2 text-xs text-up-text-muted">
                <a href="{{ route('pengaturan') }}" class="hover:text-up-text transition-colors">Pengaturan</a>
                <span>/</span>
                <span class="text-up-text font-medium">Manajemen Web Konsumen</span>
            </div>
            <h1 class="text-xl sm:text-2xl font-bold text-up-text tracking-tight mt-1 flex items-center gap-2.5 flex-wrap">
                <span>Manajemen Halaman Web Konsumen</span>
                <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-[11px] font-semibold bg-up-primary/15 text-up-primary border border-up-primary/30">
                    CMS Storefront
                </span>
            </h1>
            <p class="text-xs text-up-text-secondary mt-0.5 leading-relaxed">
                Konfigurasi section hero, kebijakan privasi stok, banner promo, dan kontak toko tanpa edit kode.
            </p>
        </div>

        <div class="flex items-center gap-2 sm:gap-3 flex-wrap sm:flex-nowrap shrink-0">
            <span class="hidden xl:inline-flex text-[11px] text-up-text-muted font-mono items-center gap-1 bg-up-bg-muted px-2.5 py-1 rounded-lg border border-up-border">
                <kbd class="px-1 py-0.5 rounded bg-up-bg-surface border border-up-border text-up-text">Cmd/Ctrl</kbd> + <kbd class="px-1 py-0.5 rounded bg-up-bg-surface border border-up-border text-up-text">S</kbd> simpan
            </span>

            <a
                href="{{ url('/') }}"
                target="_blank"
                class="inline-flex items-center justify-center gap-1.5 px-3 sm:px-3.5 py-2.5 rounded-xl text-xs font-medium text-up-text-secondary bg-up-bg-muted hover:bg-up-bg-hover hover:text-up-text border border-up-border transition-[background-color,color,transform] duration-150 active:scale-[0.97] min-h-[44px]"
            >
                <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M10 6H6a2 2 0 00-2 2v10a2 2 0 002 2h10a2 2 0 002-2v-4M14 4h6m0 0v6m0-6L10 14" />
                </svg>
                <span>Lihat Web</span>
            </a>

            <button
                type="button"
                wire:click="save"
                wire:loading.attr="disabled"
                class="inline-flex items-center justify-center gap-2 px-4 sm:px-5 py-2.5 rounded-xl text-xs font-semibold text-white bg-up-primary hover:bg-up-primary-dark active:scale-[0.97] transition-[background-color,transform,box-shadow] duration-150 shadow-sm shadow-up-primary/30 cursor-pointer disabled:opacity-50 min-h-[44px]"
            >
                <svg wire:loading.remove wire:target="save" class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M5 13l4 4L19 7" />
                </svg>
                <svg wire:loading wire:target="save" class="w-4 h-4 animate-spin" fill="none" viewBox="0 0 24 24" aria-hidden="true">
                    <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle>
                    <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8v8H4z"></path>
                </svg>
                <span>Simpan Perubahan</span>
            </button>
        </div>
    </div>

    {{-- Tab Navigation: Segmented Touch Carousel --}}
    <div class="relative border-b border-up-border pb-1">
        <nav class="flex items-center gap-1.5 sm:gap-2 overflow-x-auto pb-1 max-w-full flex-nowrap scrollbar-none scroll-smooth touch-pan-x -mx-1 px-1 sm:mx-0 sm:px-0" aria-label="Menu Pengaturan Storefront">
            <a href="{{ url('/app/pengaturan/web-konsumen/footer') }}" wire:click.prevent="setTab('footer')" class="px-3.5 sm:px-4 py-2 rounded-xl text-xs font-semibold min-h-[44px] flex items-center shrink-0 whitespace-nowrap cursor-pointer {{ $activeTab === 'footer' ? 'bg-up-primary text-white' : 'bg-up-bg-muted text-up-text-secondary border border-up-border' }}">Footer</a>

            <a
                href="{{ url('/app/pengaturan/web-konsumen/hero') }}"
                wire:click.prevent="setTab('hero')"
                class="px-3.5 sm:px-4 py-2 rounded-xl text-xs font-semibold transition-[transform,background-color,color] duration-150 active:scale-[0.97] min-h-[44px] flex items-center gap-2 flex-nowrap shrink-0 whitespace-nowrap cursor-pointer {{ $activeTab === 'hero' ? 'bg-up-primary text-white shadow-md shadow-up-primary/25' : 'bg-up-bg-muted text-up-text-secondary hover:text-up-text hover:bg-up-bg-hover border border-up-border' }}"
            >
                <svg class="w-4 h-4 shrink-0" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M4 5a1 1 0 011-1h14a1 1 0 011 1v2a1 1 0 01-1 1H5a1 1 0 01-1-1V5zM4 13a1 1 0 011-1h6a1 1 0 011 1v6a1 1 0 01-1 1H5a1 1 0 01-1-1v-6zM16 13a1 1 0 011-1h2a1 1 0 011 1v6a1 1 0 01-1 1h-2a1 1 0 01-1-1v-6z" />
                </svg>
                <span>Section Hero</span>
            </a>

            <a
                href="{{ url('/app/pengaturan/web-konsumen/banner') }}"
                wire:click.prevent="setTab('banner')"
                class="px-3.5 sm:px-4 py-2 rounded-xl text-xs font-semibold transition-[transform,background-color,color] duration-150 active:scale-[0.97] min-h-[44px] flex items-center gap-2 flex-nowrap shrink-0 whitespace-nowrap cursor-pointer {{ $activeTab === 'banner' ? 'bg-up-primary text-white shadow-md shadow-up-primary/25' : 'bg-up-bg-muted text-up-text-secondary hover:text-up-text hover:bg-up-bg-hover border border-up-border' }}"
            >
                <svg class="w-4 h-4 shrink-0" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M4 16l4.586-4.586a2 2 0 012.828 0L16 16m-2-2l1.586-1.586a2 2 0 012.828 0L20 14m-6-6h.01M6 20h12a2 2 0 002-2V6a2 2 0 00-2-2H6a2 2 0 00-2 2v12a2 2 0 002 2z" />
                </svg>
                <span>Banner &amp; Media</span>
                <span class="px-1.5 py-0.5 rounded-full text-[11px] tabular-nums {{ $activeTab === 'banner' ? 'bg-white/20 text-white' : 'bg-up-bg-surface text-up-text-secondary border border-up-border' }}">{{ $banners->count() }}</span>
            </a>

            <a
                href="{{ url('/app/pengaturan/web-konsumen/panduan') }}"
                wire:click.prevent="setTab('panduan')"
                class="px-3.5 sm:px-4 py-2 rounded-xl text-xs font-semibold transition-[transform,background-color,color] duration-150 active:scale-[0.97] min-h-[44px] flex items-center gap-2 flex-nowrap shrink-0 whitespace-nowrap cursor-pointer {{ $activeTab === 'panduan' ? 'bg-up-primary text-white shadow-md shadow-up-primary/25' : 'bg-up-bg-muted text-up-text-secondary hover:text-up-text hover:bg-up-bg-hover border border-up-border' }}"
            >
                <svg class="w-4 h-4 shrink-0" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M12 6.253v13m0-13C10.832 5.477 9.246 5 7.5 5S4.168 5.477 3 6.253v13C4.168 18.477 5.754 18 7.5 18s3.332.477 4.5 1.253m0-13C13.168 5.477 14.754 5 16.5 5c1.747 0 3.332.477 4.5 1.253v13C19.832 18.477 18.247 18 16.5 18c-1.746 0-3.332.477-4.5 1.253" />
                </svg>
                <span>Knowledge Base</span>
                <span class="px-1.5 py-0.5 rounded-full text-[11px] tabular-nums {{ $activeTab === 'panduan' ? 'bg-white/20 text-white' : 'bg-up-bg-surface text-up-text-secondary border border-up-border' }}">{{ $articles->total() }}</span>
            </a>

            <a
                href="{{ url('/app/pengaturan/web-konsumen/review') }}"
                wire:click.prevent="setTab('review')"
                class="px-3.5 sm:px-4 py-2 rounded-xl text-xs font-semibold transition-[transform,background-color,color] duration-150 active:scale-[0.97] min-h-[44px] flex items-center gap-2 flex-nowrap shrink-0 whitespace-nowrap cursor-pointer {{ $activeTab === 'review' ? 'bg-up-primary text-white shadow-md shadow-up-primary/25' : 'bg-up-bg-muted text-up-text-secondary hover:text-up-text hover:bg-up-bg-hover border border-up-border' }}"
            >
                <svg class="w-4 h-4 shrink-0" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M11.049 2.927c.3-.921 1.603-.921 1.902 0l1.519 4.674a1 1 0 00.95.69h4.915c.969 0 1.371 1.24.588 1.81l-3.976 2.888a1 1 0 00-.363 1.118l1.518 4.674c.3.922-.755 1.688-1.538 1.118l-3.976-2.888a1 1 0 00-1.176 0l-3.976 2.888c-.783.57-1.838-.197-1.538-1.118l1.518-4.674a1 1 0 00-.363-1.118l-3.976-2.888c-.784-.57-.38-1.81.588-1.81h4.914a1 1 0 00.951-.69l1.519-4.674z" />
                </svg>
                <span>Ulasan &amp; Testimoni</span>
                <span class="px-1.5 py-0.5 rounded-full text-[11px] tabular-nums {{ $activeTab === 'review' ? 'bg-white/20 text-white' : 'bg-up-bg-surface text-up-text-secondary border border-up-border' }}">{{ $reviews->total() }}</span>
            </a>

            <a
                href="{{ url('/app/pengaturan/web-konsumen/faq') }}"
                wire:click.prevent="setTab('faq')"
                class="px-3.5 sm:px-4 py-2 rounded-xl text-xs font-semibold transition-[transform,background-color,color] duration-150 active:scale-[0.97] min-h-[44px] flex items-center gap-2 flex-nowrap shrink-0 whitespace-nowrap cursor-pointer {{ $activeTab === 'faq' ? 'bg-up-primary text-white shadow-md shadow-up-primary/25' : 'bg-up-bg-muted text-up-text-secondary hover:text-up-text hover:bg-up-bg-hover border border-up-border' }}"
            >
                <svg class="w-4 h-4 shrink-0" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M8.228 9c.549-1.165 2.03-2 3.772-2 2.21 0 4 1.343 4 3 0 1.4-1.278 2.575-3.006 2.907-.542.104-.994.54-.994 1.093m0 3h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z" />
                </svg>
                <span>FAQ &amp; Garansi</span>
                <span class="px-1.5 py-0.5 rounded-full text-[11px] tabular-nums {{ $activeTab === 'faq' ? 'bg-white/20 text-white' : 'bg-up-bg-surface text-up-text-secondary border border-up-border' }}">{{ $faqs->count() }}</span>
            </a>

            <a
                href="{{ url('/app/pengaturan/web-konsumen/stok') }}"
                wire:click.prevent="setTab('stok')"
                class="px-3.5 sm:px-4 py-2 rounded-xl text-xs font-semibold transition-[transform,background-color,color] duration-150 active:scale-[0.97] min-h-[44px] flex items-center gap-2 flex-nowrap shrink-0 whitespace-nowrap cursor-pointer {{ $activeTab === 'stok' ? 'bg-up-primary text-white shadow-md shadow-up-primary/25' : 'bg-up-bg-muted text-up-text-secondary hover:text-up-text hover:bg-up-bg-hover border border-up-border' }}"
            >
                <svg class="w-4 h-4 shrink-0" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2m-6 9l2 2 4-4" />
                </svg>
                <span>Kebijakan Stok &amp; Katalog</span>
            </a>

            <a
                href="{{ url('/app/pengaturan/web-konsumen/branding') }}"
                wire:click.prevent="setTab('branding')"
                class="px-3.5 sm:px-4 py-2 rounded-xl text-xs font-semibold transition-[transform,background-color,color] duration-150 active:scale-[0.97] min-h-[44px] flex items-center gap-2 flex-nowrap shrink-0 whitespace-nowrap cursor-pointer {{ $activeTab === 'branding' ? 'bg-up-primary text-white shadow-md shadow-up-primary/25' : 'bg-up-bg-muted text-up-text-secondary hover:text-up-text hover:bg-up-bg-hover border border-up-border' }}"
            >
                <svg class="w-4 h-4 shrink-0" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M7 20l4-16m2 16l4-16M6 9h14M4 15h14" />
                </svg>
                <span>Branding &amp; Topbar</span>
            </a>

            <a
                href="{{ url('/app/pengaturan/web-konsumen/kontak') }}"
                wire:click.prevent="setTab('kontak')"
                class="px-3.5 sm:px-4 py-2 rounded-xl text-xs font-semibold transition-[transform,background-color,color] duration-150 active:scale-[0.97] min-h-[44px] flex items-center gap-2 flex-nowrap shrink-0 whitespace-nowrap cursor-pointer {{ $activeTab === 'kontak' ? 'bg-up-primary text-white shadow-md shadow-up-primary/25' : 'bg-up-bg-muted text-up-text-secondary hover:text-up-text hover:bg-up-bg-hover border border-up-border' }}"
            >
                <svg class="w-4 h-4 shrink-0" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M8 12h.01M12 12h.01M16 12h.01M21 12c0 4.418-4.03 8-9 8a9.863 9.863 0 01-4.255-.949L3 20l1.395-3.72C3.512 15.042 3 13.574 3 12c0-4.418 4.03-8 9-8s9 3.582 9 8z" />
                </svg>
                <span>Kontak &amp; Pop-up</span>
            </a>

            <a
                href="{{ url('/app/pengaturan/web-konsumen/pembayaran') }}"
                wire:click.prevent="setTab('pembayaran')"
                class="px-3.5 sm:px-4 py-2 rounded-xl text-xs font-semibold transition-[transform,background-color,color] duration-150 active:scale-[0.97] min-h-[44px] flex items-center gap-2 flex-nowrap shrink-0 whitespace-nowrap cursor-pointer {{ $activeTab === 'pembayaran' ? 'bg-up-primary text-white shadow-md shadow-up-primary/25' : 'bg-up-bg-muted text-up-text-secondary hover:text-up-text hover:bg-up-bg-hover border border-up-border' }}"
            >
                <svg class="w-4 h-4 shrink-0" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M3 10h18M7 15h1m4 0h1m-7 4h12a3 3 0 003-3V8a3 3 0 00-3-3H6a3 3 0 00-3 3v8a3 3 0 003 3z" />
                </svg>
                <span>Metode Pembayaran</span>
            </a>

            <a
                href="{{ url('/app/pengaturan/web-konsumen/preview') }}"
                wire:click.prevent="setTab('preview')"
                class="px-3.5 sm:px-4 py-2 rounded-xl text-xs font-bold transition-[transform,background-color,color] duration-150 active:scale-[0.97] min-h-[44px] flex items-center gap-2 flex-nowrap shrink-0 whitespace-nowrap cursor-pointer {{ $activeTab === 'preview' ? 'bg-up-mint text-slate-950 shadow-md shadow-up-mint/25' : 'bg-up-mint/10 text-up-mint hover:bg-up-mint/20 border border-up-mint/25' }}"
            >
                <svg class="w-4 h-4 shrink-0" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z" />
                    <path stroke-linecap="round" stroke-linejoin="round" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z" />
                </svg>
                <span>Live Simulator</span>
            </a>
        </nav>
    </div>

    @if ($activeTab === 'hero')
        @include('modules.marketplace.livewire.partials.settings.tab-hero')
    @elseif ($activeTab === 'banner')
        @include('modules.marketplace.livewire.partials.settings.tab-banner')
    @elseif ($activeTab === 'stok')
        @include('modules.marketplace.livewire.partials.settings.tab-stok')
    @elseif ($activeTab === 'branding')
        @include('modules.marketplace.livewire.partials.settings.tab-branding')
    @elseif ($activeTab === 'kontak')
        @include('modules.marketplace.livewire.partials.settings.tab-kontak')
    @elseif ($activeTab === 'pembayaran')
        @include('modules.marketplace.livewire.partials.settings.tab-pembayaran')
    @elseif ($activeTab === 'panduan')
        @include('modules.marketplace.livewire.partials.settings.tab-panduan')
    @elseif ($activeTab === 'review')
        @include('modules.marketplace.livewire.partials.settings.tab-review')
    @elseif ($activeTab === 'faq')
        @include('modules.marketplace.livewire.partials.settings.tab-faq')
    @elseif ($activeTab === 'footer')
        @include('modules.marketplace.livewire.partials.settings.tab-footer')
    @elseif ($activeTab === 'preview')
        @include('modules.marketplace.livewire.partials.settings.tab-preview')
    @endif

    @include('modules.marketplace.livewire.partials.settings.modals')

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
                    @this.call('setTab', last);
                }
            });
        });
    </script>
</div>
