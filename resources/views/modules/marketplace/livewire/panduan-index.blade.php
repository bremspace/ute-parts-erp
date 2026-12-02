<div class="max-w-7xl mx-auto px-4 sm:px-6 py-6 sm:py-10 space-y-8 sm:space-y-12">
    {{-- Header Lab & Editorial --}}
    <div class="rounded-3xl bg-slate-900 border border-slate-800 p-6 sm:p-10 text-white shadow-xl">
        <div class="max-w-3xl space-y-3 sm:space-y-4">
            <div class="inline-flex items-center gap-2 px-3 py-1 rounded-full bg-up-primary/90 text-white text-[11px] font-bold uppercase tracking-wider shadow-sm">
                <span class="w-1.5 h-1.5 rounded-full bg-up-mint"></span>
                <span>Pusat Edukasi &amp; Knowledge Base</span>
            </div>

            <h1 class="text-2xl sm:text-4xl lg:text-5xl font-black tracking-tight leading-tight">
                Panduan Diagnostik &amp; <span class="text-up-mint">Edukasi Suku Cadang</span>
            </h1>

            <p class="text-xs sm:text-sm text-slate-300 leading-relaxed max-w-2xl">
                Pelajari cara diagnosa kerusakan layar, baterai, hingga komponen IC, serta saksikan video bedah komponen oleh teknisi berpengalaman.
            </p>
        </div>
    </div>

    {{-- Search & Filter Category Pills --}}
    <div class="space-y-4">
        <div class="relative group">
            <div class="absolute inset-y-0 left-0 pl-4 flex items-center pointer-events-none text-up-text-muted group-focus-within:text-up-primary transition-colors">
                <svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z" />
                </svg>
            </div>
            <input
                type="text"
                wire:model.live.debounce.300ms="search"
                placeholder="Cari topik panduan (misal: LCD iPhone original, ganti baterai kembung, IC charging)..."
                class="w-full pl-12 pr-12 py-3.5 sm:py-4 min-h-[48px] rounded-2xl bg-up-bg-surface border border-up-border text-up-text placeholder:text-up-text-muted text-base sm:text-sm font-medium shadow-sm focus:outline-none focus:border-up-primary focus:ring-2 focus:ring-up-primary/15 transition-[border-color,box-shadow] duration-150"
            />
            @if(!empty($search))
                <button
                    type="button"
                    wire:click="$set('search', '')"
                    class="absolute inset-y-0 right-0 px-3.5 flex items-center text-up-text-muted hover:text-up-text cursor-pointer"
                    title="Hapus pencarian"
                    aria-label="Hapus pencarian"
                >
                    <svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12" />
                    </svg>
                </button>
            @endif
        </div>

        <div class="flex items-center gap-2 overflow-x-auto pb-1 text-xs scrollbar-none">
            <button
                type="button"
                wire:click="setKategori('')"
                class="px-4 py-2 min-h-[44px] rounded-full font-semibold transition-[transform,background-color,color] duration-150 active:scale-95 cursor-pointer shrink-0 {{ $kategori === '' ? 'bg-slate-900 text-white dark:bg-white dark:text-slate-950 shadow-sm' : 'bg-up-bg-surface text-up-text-secondary border border-up-border hover:border-up-primary/40' }}"
            >
                Semua Panduan
            </button>
            @foreach($kategoriList as $kItem)
                <button
                    type="button"
                    wire:click="setKategori('{{ $kItem }}')"
                    class="px-4 py-2 min-h-[44px] rounded-full font-semibold transition-[transform,background-color,color] duration-150 active:scale-95 cursor-pointer shrink-0 {{ $kategori === $kItem ? 'bg-up-primary text-white shadow-sm' : 'bg-up-bg-surface text-up-text-secondary border border-up-border hover:border-up-primary/40' }}"
                >
                    {{ ucwords(str_replace('_', ' ', $kItem)) }}
                </button>
            @endforeach
        </div>
    </div>

    {{-- Highlight Featured Video Guide --}}
    @if ($highlightArticle && empty($search) && empty($kategori))
        <div class="rounded-3xl bg-slate-900 border border-slate-800 p-5 sm:p-8 overflow-hidden shadow-xl text-white">
            <div class="grid grid-cols-1 lg:grid-cols-12 gap-6 items-center">
                <div class="lg:col-span-5 space-y-3">
                    <span class="inline-flex items-center gap-1.5 px-3 py-1 rounded-full text-[11px] font-bold uppercase tracking-wider bg-red-600 text-white shadow-sm">
                        <svg class="w-3.5 h-3.5 fill-current" viewBox="0 0 24 24" aria-hidden="true"><path d="M19.615 3.184c-3.604-.246-11.631-.245-15.23 0-3.897.266-4.356 2.62-4.385 8.816.029 6.185.484 8.549 4.385 8.816 3.6.245 11.626.246 15.23 0 3.897-.266 4.356-2.62 4.385-8.816-.029-6.185-.484-8.549-4.385-8.816zm-10.615 12.816v-8l8 3.993-8 4.007z"/></svg>
                        <span>Featured Video Guide</span>
                    </span>
                    <h2 class="text-xl sm:text-2xl font-black leading-tight">
                        <a href="{{ route('panduan.detail', $highlightArticle->slug) }}" class="hover:text-up-mint transition-colors">
                            {{ $highlightArticle->judul }}
                        </a>
                    </h2>
                    <p class="text-xs sm:text-sm text-slate-300 line-clamp-2 leading-relaxed">
                        {{ $highlightArticle->ringkasan }}
                    </p>
                    <div class="pt-2">
                        <a
                            href="{{ route('panduan.detail', $highlightArticle->slug) }}"
                            class="inline-flex items-center gap-2 px-4 py-2.5 min-h-[44px] rounded-xl bg-white text-slate-950 hover:bg-slate-100 font-bold text-xs transition-[background-color,transform] duration-150 active:scale-95 shadow-md"
                        >
                            <span>Tonton Video &amp; Baca Panduan</span>
                            <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M14 5l7 7m0 0l-7 7m7-7H3"/></svg>
                        </a>
                    </div>
                </div>

                {{-- YouTube Facade --}}
                <div class="lg:col-span-7">
                    <div class="relative aspect-video rounded-2xl overflow-hidden bg-slate-950 border border-white/15 shadow-2xl group" x-data="{ playing: false }">
                        <template x-if="!playing">
                            <button type="button" class="w-full h-full relative cursor-pointer block" @click="playing = true" aria-label="Putar video panduan">
                                <img
                                    src="https://img.youtube.com/vi/{{ $highlightArticle->youtube_video_id }}/maxresdefault.jpg"
                                    alt="{{ $highlightArticle->judul }}"
                                    class="w-full h-full object-cover transition-transform duration-200 group-hover:scale-[1.03]"
                                    onerror="this.src='https://img.youtube.com/vi/{{ $highlightArticle->youtube_video_id }}/hqdefault.jpg'"
                                >
                                <div class="absolute inset-0 bg-slate-950/35 group-hover:bg-slate-950/20 transition-colors flex items-center justify-center">
                                    <div class="w-14 h-14 sm:w-16 sm:h-16 rounded-full bg-red-600 text-white flex items-center justify-center shadow-xl group-hover:scale-105 transition-transform duration-150">
                                        <svg class="w-6 h-6 sm:w-7 sm:h-7 fill-current ml-1" viewBox="0 0 24 24" aria-hidden="true"><path d="M8 5v14l11-7z"/></svg>
                                    </div>
                                </div>
                            </button>
                        </template>
                        <template x-if="playing">
                            <iframe
                                src="https://www.youtube-nocookie.com/embed/{{ $highlightArticle->youtube_video_id }}?autoplay=1&rel=0"
                                title="{{ $highlightArticle->judul }}"
                                class="w-full h-full border-0"
                                allow="accelerometer; autoplay; clipboard-write; encrypted-media; gyroscope; picture-in-picture"
                                allowfullscreen
                            ></iframe>
                        </template>
                    </div>
                </div>
            </div>
        </div>
    @endif

    {{-- Grid Artikel Panduan --}}
    <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-6 sm:gap-8">
        @forelse ($articles as $art)
            <article class="flex flex-col rounded-3xl bg-up-bg-surface border border-up-border shadow-sm overflow-hidden transition-[transform,box-shadow] duration-200 hover:-translate-y-0.5 hover:shadow-lg group">
                <a href="{{ route('panduan.detail', $art->slug) }}" class="block relative aspect-[16/10] overflow-hidden bg-up-bg-muted">
                    @if ($art->cover_video && $art->tipe_media_cover === 'video')
                        <video src="{{ $art->cover_video }}" autoplay loop muted playsinline class="w-full h-full object-cover transition-transform duration-200 group-hover:scale-[1.03]"></video>
                    @elseif ($art->cover_image)
                        <img src="{{ $art->cover_image }}" alt="{{ $art->judul }}" class="w-full h-full object-cover transition-transform duration-200 group-hover:scale-[1.03]">
                    @elseif ($art->youtube_video_id)
                        <img src="https://img.youtube.com/vi/{{ $art->youtube_video_id }}/hqdefault.jpg" alt="{{ $art->judul }}" class="w-full h-full object-cover transition-transform duration-200 group-hover:scale-[1.03]">
                    @else
                        <div class="w-full h-full flex flex-col items-center justify-center text-up-text-muted p-6 text-center">
                            <svg class="w-12 h-12 stroke-[1.2]" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M12 6.253v13m0-13C10.832 5.477 9.246 5 7.5 5S4.168 5.477 3 6.253v13C4.168 18.477 5.754 18 7.5 18s3.332.477 4.5 1.253m0-13C13.168 5.477 14.754 5 16.5 5c1.747 0 3.332.477 4.5 1.253v13C19.832 18.477 18.247 18 16.5 18c-1.746 0-3.332.477-4.5 1.253"/></svg>
                        </div>
                    @endif

                    <div class="absolute top-3 left-3 flex items-center gap-1.5">
                        <span class="px-2.5 py-0.5 rounded-full text-[11px] font-bold uppercase tracking-wider shadow-sm {{ $art->kategori === 'panduan_servis' ? 'bg-up-primary text-white' : ($art->kategori === 'edukasi_part' ? 'bg-up-mint text-slate-950' : 'bg-up-accent text-white') }}">
                            {{ $art->kategori === 'panduan_servis' ? 'Servis' : ($art->kategori === 'edukasi_part' ? 'Part Grade' : 'Tips') }}
                        </span>
                    </div>

                    @if ($art->youtube_video_id)
                        <div class="absolute bottom-3 right-3 px-2.5 py-1 rounded-lg bg-slate-950/85 text-white text-[11px] font-bold flex items-center gap-1.5 shadow">
                            <span class="w-1.5 h-1.5 rounded-full bg-red-500"></span>
                            <span>Video Tutorial</span>
                        </div>
                    @endif
                </a>

                <div class="p-5 sm:p-6 flex flex-col flex-1 justify-between space-y-4">
                    <div class="space-y-2">
                        <div class="flex items-center gap-2 text-[11px] text-up-text-muted tabular-nums">
                            <span>{{ $art->published_at ? $art->published_at->format('d M Y') : $art->created_at->format('d M Y') }}</span>
                            <span>•</span>
                            <span>{{ number_format($art->views_count) }}x dibaca</span>
                        </div>

                        <h2 class="text-base sm:text-lg font-bold text-up-text group-hover:text-up-primary transition-colors line-clamp-2 leading-snug">
                            <a href="{{ route('panduan.detail', $art->slug) }}">
                                {{ $art->judul }}
                            </a>
                        </h2>

                        <p class="text-xs text-up-text-secondary line-clamp-2 leading-relaxed">
                            {{ $art->ringkasan }}
                        </p>
                    </div>

                    <div class="pt-3 border-t border-up-border flex items-center justify-between text-xs font-semibold gap-2">
                        <div class="flex items-center gap-2 text-up-text-secondary">
                            @if(!empty($art->produk_terkait_ids))
                                <span class="inline-flex items-center gap-1 text-[11px] text-up-primary font-semibold tabular-nums">
                                    <svg class="w-3.5 h-3.5 shrink-0" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M20 7l-8-4-8 4m16 0l-8 4m8-4v10l-8 4m0-10L4 7m8 4v10M4 7v10l8 4"/></svg>
                                    <span>{{ count($art->produk_terkait_ids) }} Suku Cadang</span>
                                </span>
                            @endif
                        </div>

                        <a
                            href="{{ route('panduan.detail', $art->slug) }}"
                            class="inline-flex items-center gap-1 min-h-[44px] text-xs font-bold text-up-primary group-hover:translate-x-0.5 transition-transform"
                        >
                            <span>Baca Lengkap</span>
                            <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M9 5l7 7-7 7"/></svg>
                        </a>
                    </div>
                </div>
            </article>
        @empty
            <div class="col-span-full py-16 text-center space-y-3">
                <div class="w-16 h-16 mx-auto rounded-3xl bg-up-bg-muted border border-up-border flex items-center justify-center text-up-text-muted">
                    <svg class="w-8 h-8" fill="none" stroke="currentColor" stroke-width="1.5" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M9.172 16.172a4 4 0 015.656 0M9 10h.01M15 10h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                </div>
                <h3 class="text-base font-bold text-up-text">Tidak ada artikel panduan ditemukan</h3>
                <p class="text-xs text-up-text-secondary">Coba ubah kata kunci pencarian atau pilih kategori lain.</p>
            </div>
        @endforelse
    </div>

    {{-- Pagination --}}
    <div class="pt-4">
        {{ $articles->links() }}
    </div>
</div>
