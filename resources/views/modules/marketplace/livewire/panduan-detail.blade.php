<div class="max-w-5xl mx-auto px-4 sm:px-6 py-6 sm:py-10 space-y-8 sm:space-y-10">
    {{-- Breadcrumbs --}}
    <nav class="flex items-center gap-2 text-xs text-up-text-secondary" aria-label="Breadcrumb">
        <a href="/" class="hover:text-up-text transition-colors py-1">Beranda</a>
        <span>/</span>
        <a href="{{ route('panduan.index') }}" class="hover:text-up-text transition-colors py-1">Panduan Lab</a>
        <span>/</span>
        <span class="text-up-text font-medium truncate max-w-[200px] sm:max-w-md">{{ $article->judul }}</span>
    </nav>

    {{-- Header Artikel --}}
    <header class="space-y-4">
        <div class="flex items-center gap-2 flex-wrap">
            <span class="px-3 py-1 rounded-full text-xs font-bold uppercase tracking-wider {{ $article->kategori === 'panduan_servis' ? 'bg-up-primary/10 text-up-primary border border-up-primary/20' : ($article->kategori === 'edukasi_part' ? 'bg-up-mint/10 text-up-mint border border-up-mint/20' : 'bg-up-accent/10 text-up-accent border border-up-accent/20') }}">
                {{ $article->kategori === 'panduan_servis' ? 'Panduan Servis' : ($article->kategori === 'edukasi_part' ? 'Edukasi Suku Cadang' : 'Tips & Perawatan') }}
            </span>
            <span class="text-xs text-up-text-muted">•</span>
            <span class="text-xs text-up-text-secondary tabular-nums">
                Diterbitkan {{ $article->published_at ? $article->published_at->format('d M Y') : $article->created_at->format('d M Y') }}
            </span>
            <span class="text-xs text-up-text-muted">•</span>
            <span class="text-xs text-up-text-secondary tabular-nums">{{ number_format($article->views_count) }} kali dibaca</span>
        </div>

        <h1 class="text-2xl sm:text-4xl font-black text-up-text tracking-tight leading-tight">
            {{ $article->judul }}
        </h1>

        <p class="text-sm sm:text-base text-up-text-secondary leading-relaxed font-medium max-w-prose">
            {{ $article->ringkasan }}
        </p>

        <div class="flex items-center gap-3 pt-2">
            <div class="w-10 h-10 rounded-full bg-gradient-to-tr from-up-primary to-indigo-600 text-white flex items-center justify-center font-bold text-sm shadow">
                {{ substr($article->penulis?->name ?? 'Tim Lab', 0, 1) }}
            </div>
            <div>
                <div class="text-xs font-bold text-up-text flex items-center gap-1.5 flex-wrap">
                    <span>{{ $article->penulis?->name ?? 'Tim Teknisi & Ahli Suku Cadang' }}</span>
                    <span class="px-1.5 py-0.5 rounded text-[11px] bg-up-primary/15 text-up-primary font-bold">Verified Author</span>
                </div>
                <div class="text-[11px] text-up-text-muted">Pusat Edukasi &amp; Standar QC Toko</div>
            </div>
        </div>
    </header>

    {{-- YouTube Video Player / Facade --}}
    @if ($article->youtube_video_id)
        <div class="space-y-2">
            <div class="relative aspect-video rounded-3xl overflow-hidden bg-slate-950 border border-up-border shadow-xl group" x-data="{ playing: false }">
                <template x-if="!playing">
                    <button type="button" class="w-full h-full relative cursor-pointer block" @click="playing = true" aria-label="Putar Video Tutorial YouTube">
                        <img
                            src="https://img.youtube.com/vi/{{ $article->youtube_video_id }}/maxresdefault.jpg"
                            alt="{{ $article->judul }}"
                            class="w-full h-full object-cover transition-transform duration-200 group-hover:scale-[1.02]"
                            onerror="this.src='https://img.youtube.com/vi/{{ $article->youtube_video_id }}/hqdefault.jpg'"
                        >
                        <div class="absolute inset-0 bg-slate-950/40 group-hover:bg-slate-950/25 transition-colors flex flex-col items-center justify-center gap-3">
                            <div class="w-16 h-16 sm:w-20 sm:h-20 rounded-full bg-red-600 text-white flex items-center justify-center shadow-2xl group-hover:scale-105 transition-transform duration-150">
                                <svg class="w-8 h-8 sm:w-9 sm:h-9 fill-current ml-1" viewBox="0 0 24 24" aria-hidden="true"><path d="M8 5v14l11-7z"/></svg>
                            </div>
                            <span class="px-3.5 py-1.5 rounded-full bg-slate-950/85 text-white text-xs font-bold shadow">
                                Putar Video Tutorial YouTube
                            </span>
                        </div>
                    </button>
                </template>
                <template x-if="playing">
                    <iframe
                        src="https://www.youtube-nocookie.com/embed/{{ $article->youtube_video_id }}?autoplay=1&rel=0"
                        title="{{ $article->judul }}"
                        class="w-full h-full border-0"
                        allow="accelerometer; autoplay; clipboard-write; encrypted-media; gyroscope; picture-in-picture"
                        allowfullscreen
                    ></iframe>
                </template>
            </div>
            <p class="text-[11px] text-up-text-muted text-center">Video di-embed melalui facade responsif hemat kuota.</p>
        </div>
    @elseif ($article->cover_video && $article->tipe_media_cover === 'video')
        <div class="aspect-video rounded-3xl overflow-hidden bg-slate-950 border border-up-border shadow-xl">
            <video src="{{ $article->cover_video }}" autoplay loop muted playsinline class="w-full h-full object-cover"></video>
        </div>
    @elseif ($article->cover_image)
        <div class="aspect-[16/9] sm:aspect-[21/9] rounded-3xl overflow-hidden bg-up-bg-muted border border-up-border shadow-lg">
            <img src="{{ $article->cover_image }}" alt="{{ $article->judul }}" class="w-full h-full object-cover">
        </div>
    @endif

    {{-- Editorial Article Content (65-72ch reading measure) --}}
    <article class="prose prose-slate dark:prose-invert max-w-[72ch] text-sm sm:text-base leading-relaxed text-up-text whitespace-pre-line py-2 pb-6 border-b border-up-border">
{{ $article->konten_lengkap }}
    </article>

    {{-- Content to Commerce 1: Rekomendasi Servis --}}
    @if ($article->rekomendasiServis)
        <div class="rounded-3xl bg-up-primary/5 border border-up-primary/25 p-5 sm:p-7 flex flex-col sm:flex-row items-start sm:items-center justify-between gap-4">
            <div class="space-y-1.5 max-w-xl">
                <div class="inline-flex items-center gap-1.5 text-xs font-bold text-up-primary uppercase tracking-wider">
                    <svg class="w-4 h-4 shrink-0" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M10.325 4.317c.426-1.756 2.924-1.756 3.35 0a1.724 1.724 0 002.573 1.066c1.543-.94 3.31.826 2.37 2.37a1.724 1.724 0 001.065 2.572c1.756.426 1.756 2.924 0 3.35a1.724 1.724 0 00-1.066 2.573c.94 1.543-.826 3.31-2.37 2.37a1.724 1.724 0 00-2.572 1.065c-.426 1.756-2.924 1.756-3.35 0a1.724 1.724 0 00-2.573-1.066c-1.543.94-3.31-.826-2.37-2.37a1.724 1.724 0 00-1.065-2.572c-1.756-.426-1.756-2.924 0-3.35a1.724 1.724 0 001.066-2.573c-.94-1.543.826-3.31 2.37-2.37.996.608 2.296.07 2.572-1.065z"/><path stroke-linecap="round" stroke-linejoin="round" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"/></svg>
                    <span>Butuh Bantuan Pasang / Servis?</span>
                </div>
                <h2 class="text-base sm:text-lg font-bold text-up-text">
                    {{ $article->rekomendasiServis->nama }}
                </h2>
                <p class="text-xs text-up-text-secondary leading-relaxed">
                    Teknisi lab siap mengganti atau memperbaiki unit Anda dengan alat standar ESD dan garansi resmi toko.
                </p>
                <div class="text-xs font-bold text-up-mint pt-1 tabular-nums">
                    Biaya Jasa Mulai: Rp {{ number_format($article->rekomendasiServis->biaya_jasa, 0, ',', '.') }}
                </div>
            </div>

            @php
                $storeName = $webConfig['store_name'] ?? config('app.name', 'Official Store');
                $waPhone = preg_replace('/[^0-9]/', '', $webConfig['store_phone'] ?? '628123456789');
                $msgBooking = 'Halo ' . $storeName . ', saya membaca panduan "' . $article->judul . '" dan ingin konsultasi/booking layanan servis ' . $article->rekomendasiServis->nama;
            @endphp
            <a
                href="https://wa.me/{{ $waPhone }}?text={{ urlencode($msgBooking) }}"
                target="_blank"
                class="inline-flex items-center justify-center gap-2 px-5 py-3 rounded-2xl bg-up-primary hover:bg-up-primary-dark text-white font-bold text-xs shadow-sm shadow-up-primary/25 transition-[background-color,transform] duration-150 active:scale-95 shrink-0 min-h-[44px] w-full sm:w-auto"
            >
                <span>Booking Servis Teknisi</span>
                <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M14 5l7 7m0 0l-7 7m7-7H3"/></svg>
            </a>
        </div>
    @endif

    {{-- Content to Commerce 2: Suku Cadang Terkait --}}
    @if ($produkTerkait && $produkTerkait->isNotEmpty())
        <div class="space-y-4 pt-4">
            <div class="flex items-center justify-between">
                <div>
                    <h2 class="text-lg font-bold text-up-text flex items-center gap-2 flex-wrap">
                        <span>Suku Cadang yang Digunakan dalam Panduan Ini</span>
                        <span class="px-2.5 py-0.5 rounded-full text-[11px] font-bold bg-up-primary/10 text-up-primary border border-up-primary/20 tabular-nums">
                            {{ $produkTerkait->count() }} Part
                        </span>
                    </h2>
                    <p class="text-xs text-up-text-secondary">Komponen teruji laboratorium dengan garansi fungsi dan kecocokan presisi.</p>
                </div>
            </div>

            <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-4">
                @foreach ($produkTerkait as $part)
                    <div class="p-4 rounded-2xl bg-up-bg-surface border border-up-border shadow-sm flex flex-col justify-between space-y-3">
                        <div class="flex items-start gap-3">
                            <div class="w-16 h-16 rounded-xl bg-up-bg-muted border border-up-border shrink-0 overflow-hidden flex items-center justify-center">
                                @if ($part->foto_utama)
                                    <img src="{{ $part->foto_utama }}" alt="{{ $part->nama }}" class="w-full h-full object-cover">
                                @else
                                    <svg class="w-8 h-8 text-up-text-muted stroke-1" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M20 7l-8-4-8 4m16 0l-8 4m8-4v10l-8 4m0-10L4 7m8 4v10M4 7v10l8 4"/></svg>
                                @endif
                            </div>
                            <div class="min-w-0 flex-1">
                                <a href="/shop/{{ $part->slug }}" class="font-bold text-xs text-up-text hover:text-up-primary transition-colors line-clamp-2 leading-snug">
                                    {{ $part->nama }}
                                </a>
                                <div class="text-[11px] text-up-text-muted font-mono mt-0.5">SKU: {{ $part->kode_produk }}</div>
                                <div class="text-xs font-black text-up-primary mt-1 tabular-nums">
                                    Rp {{ number_format($part->harga_jual_retail, 0, ',', '.') }}
                                </div>
                            </div>
                        </div>

                        <div class="flex items-center gap-2 pt-2 border-t border-up-border">
                            <a href="/shop/{{ $part->slug }}" class="flex-1 py-2.5 min-h-[44px] inline-flex items-center justify-center rounded-xl bg-up-bg-muted hover:bg-up-border/50 text-xs font-semibold text-up-text transition-colors">
                                Lihat Detail
                            </a>
                            <button
                                type="button"
                                wire:click="tambahKeKeranjang({{ $part->id }})"
                                class="py-2.5 px-3.5 min-h-[44px] rounded-xl bg-up-primary hover:bg-up-primary-dark text-white text-xs font-bold shadow-sm transition-[background-color,transform] duration-150 active:scale-95 cursor-pointer"
                            >
                                + Keranjang
                            </button>
                        </div>
                    </div>
                @endforeach
            </div>
        </div>
    @endif

    {{-- Panduan Terkait Lainnya --}}
    @if ($relatedArticles && $relatedArticles->isNotEmpty())
        <div class="space-y-4 pt-6 border-t border-up-border">
            <h2 class="text-lg font-bold text-up-text">Panduan Terkait Lainnya</h2>
            <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
                @foreach ($relatedArticles as $rel)
                    <a href="{{ route('panduan.detail', $rel->slug) }}" class="p-4 rounded-2xl bg-up-bg-surface border border-up-border hover:border-up-primary/40 transition-[border-color,box-shadow] duration-150 hover:shadow-md flex flex-col justify-between space-y-2 group">
                        <div>
                            <span class="text-[11px] font-bold uppercase tracking-wider text-up-primary">{{ $rel->kategori }}</span>
                            <h3 class="text-xs font-bold text-up-text group-hover:text-up-primary transition-colors line-clamp-2 mt-1">
                                {{ $rel->judul }}
                            </h3>
                            <p class="text-[11px] text-up-text-secondary line-clamp-2 mt-1 leading-relaxed">{{ $rel->ringkasan }}</p>
                        </div>
                        <span class="text-[11px] font-bold text-up-primary inline-flex items-center gap-1 pt-2">
                            <span>Baca Selengkapnya</span>
                            <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M9 5l7 7-7 7"/></svg>
                        </span>
                    </a>
                @endforeach
            </div>
        </div>
    @endif
</div>
