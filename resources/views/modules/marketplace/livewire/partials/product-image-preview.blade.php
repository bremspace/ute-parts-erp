@if(!empty($url))
    <button type="button"
            @click.prevent="$dispatch('open-preview', { url: '{{ $url }}', nama: '{{ addslashes($nama) }}' })"
            class="group/thumb relative {{ $class ?? 'w-12 h-12' }} shrink-0 rounded-xl bg-up-bg-muted border border-up-border overflow-hidden cursor-zoom-in focus:outline-none focus-visible:ring-2 focus-visible:ring-up-primary transition-colors"
            title="Lihat gambar {{ $nama }}"
            aria-label="Lihat gambar {{ $nama }}">
        <img src="{{ $url }}"
             alt="{{ $nama }}"
             class="w-full h-full object-contain transition-transform duration-200 ease-out group-hover/thumb:scale-105"
             loading="{{ ($lazyLoad ?? true) ? 'lazy' : 'eager' }}"
             decoding="async">

        <span class="absolute bottom-0.5 right-0.5 z-10 w-5 h-5 rounded-full bg-slate-900/80 text-white flex items-center justify-center lg:hidden"
              aria-hidden="true">
            <svg class="w-3 h-3" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0zM10 7v6m-3-3h6" />
            </svg>
        </span>

        <span class="absolute inset-0 z-10 hidden lg:flex flex-col items-center justify-center gap-0.5 bg-slate-950/65 text-white opacity-0 group-hover/thumb:opacity-100 transition-opacity duration-150"
              aria-hidden="true">
            <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0zM10 7v6m-3-3h6" />
            </svg>
            <span class="text-[11px] font-semibold">Zoom</span>
        </span>
    </button>
@endif
