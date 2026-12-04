<div class="space-y-6">
    <x-ui.card class="p-4 sm:p-6 space-y-4">
        <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3 pb-3 border-b border-up-border">
            <div>
                <h2 class="text-sm font-semibold text-up-text flex items-center gap-2 flex-wrap">
                    <span>Pusat Edukasi &amp; Knowledge Base Panduan</span>
                    <span class="px-2 py-0.5 rounded-full text-[11px] font-semibold bg-up-primary/15 text-up-primary border border-up-primary/30 tabular-nums">
                        {{ $articles->total() }} Artikel
                    </span>
                </h2>
                <p class="text-xs text-up-text-secondary">Kelola artikel panduan teknis, edukasi suku cadang, video YouTube embed, dan rekomendasi produk terkait.</p>
            </div>
            <button
                type="button"
                wire:click="openCreateArticle"
                class="inline-flex items-center justify-center gap-1.5 px-4 py-2.5 rounded-xl text-xs font-semibold text-white bg-up-primary hover:bg-up-primary-dark active:scale-[0.97] transition-[background-color,transform] duration-150 shadow-sm cursor-pointer min-h-[44px] shrink-0"
            >
                <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M12 4v16m8-8H4"/></svg>
                <span>Tulis Panduan Baru</span>
            </button>
        </div>

        {{-- Search & Filter Bar --}}
        <div class="grid grid-cols-1 sm:grid-cols-12 gap-3 text-xs">
            <div class="sm:col-span-8">
                <input
                    type="text"
                    wire:model.live.debounce.300ms="articleSearch"
                    placeholder="Cari judul artikel, topik perbaikan, atau kata kunci..."
                    class="w-full px-3.5 py-2.5 min-h-[44px] rounded-xl bg-up-bg-muted border border-up-border text-up-text placeholder:text-up-text-muted text-base sm:text-xs focus:outline-none focus:border-up-primary"
                >
            </div>
            <div class="sm:col-span-4">
                <select
                    wire:model.live="articleKategoriFilter"
                    class="w-full px-3.5 py-2.5 min-h-[44px] rounded-xl bg-up-bg-muted border border-up-border text-up-text text-base sm:text-xs focus:outline-none focus:border-up-primary"
                >
                    <option value="">-- Semua Kategori Panduan --</option>
                    @foreach($allCategories as $cOpt)
                        <option value="{{ $cOpt }}">{{ ucwords(str_replace('_', ' ', $cOpt)) }}</option>
                    @endforeach
                </select>
            </div>
        </div>

        {{-- Article Table --}}
        <div class="overflow-x-auto">
            <table class="w-full text-left text-xs text-up-text-secondary">
                <thead class="bg-up-bg-muted text-up-text-muted uppercase text-[11px] tracking-wider border-b border-up-border">
                    <tr>
                        <th class="py-3 px-3">Cover &amp; Media</th>
                        <th class="py-3 px-3">Judul &amp; Ringkasan</th>
                        <th class="py-3 px-3">Kategori</th>
                        <th class="py-3 px-3">Commerce Link</th>
                        <th class="py-3 px-3">Status</th>
                        <th class="py-3 px-3 text-right">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-up-border">
                    @forelse ($articles as $art)
                        <tr class="hover:bg-up-bg-hover transition-colors">
                            <td class="py-3 px-3 w-24">
                                <div class="w-20 h-14 rounded-xl overflow-hidden bg-up-bg-muted border border-up-border relative flex items-center justify-center">
                                    @if ($art->cover_image)
                                        <img src="{{ $art->cover_image }}" alt="{{ $art->judul }}" class="w-full h-full object-cover">
                                    @else
                                        <span class="text-up-text-muted font-bold text-[11px]">No Media</span>
                                    @endif

                                    @if ($art->youtube_video_id)
                                        <span class="absolute top-1 right-1 px-1.5 py-0.5 rounded bg-red-600 text-white text-[11px] font-black uppercase leading-none">YT</span>
                                    @elseif ($art->tipe_media_cover === 'video')
                                        <span class="absolute top-1 right-1 px-1.5 py-0.5 rounded bg-up-primary text-white text-[11px] font-black uppercase leading-none">VID</span>
                                    @elseif ($art->tipe_media_cover === 'gif')
                                        <span class="absolute top-1 right-1 px-1.5 py-0.5 rounded bg-up-accent text-white text-[11px] font-black uppercase leading-none">GIF</span>
                                    @endif
                                </div>
                            </td>
                            <td class="py-3 px-3 max-w-sm">
                                <div class="font-bold text-up-text text-xs line-clamp-1">{{ $art->judul }}</div>
                                <div class="text-up-text-secondary text-[11px] line-clamp-1 mt-0.5">{{ $art->ringkasan }}</div>
                                <div class="text-[11px] text-up-text-muted font-mono mt-0.5">/panduan/{{ $art->slug }}</div>
                            </td>
                            <td class="py-3 px-3">
                                <span class="px-2 py-0.5 rounded-full text-[11px] font-semibold {{ $art->kategori === 'panduan_servis' ? 'bg-up-primary/15 text-up-primary border border-up-primary/30' : ($art->kategori === 'edukasi_part' ? 'bg-up-mint/15 text-up-mint border border-up-mint/30' : 'bg-up-accent/15 text-up-accent border border-up-accent/30') }}">
                                    {{ $art->kategori === 'panduan_servis' ? 'Panduan Servis' : ($art->kategori === 'edukasi_part' ? 'Edukasi Suku Cadang' : 'Tips & Perawatan') }}
                                </span>
                            </td>
                            <td class="py-3 px-3">
                                <div class="space-y-1 text-[11px]">
                                    @if (!empty($art->produk_terkait_ids))
                                        <div class="inline-flex items-center gap-1 text-up-text tabular-nums">
                                            <svg class="w-3.5 h-3.5 text-up-primary shrink-0" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M20 7l-8-4-8 4m16 0l-8 4m8-4v10l-8 4m0-10L4 7m8 4v10M4 7v10l8 4"/></svg>
                                            <span>{{ count($art->produk_terkait_ids) }} Part Terkait</span>
                                        </div>
                                    @endif
                                    @if ($art->rekomendasi_servis_id)
                                        <div class="inline-flex items-center gap-1 text-up-mint">
                                            <svg class="w-3.5 h-3.5 shrink-0" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M10.325 4.317c.426-1.756 2.924-1.756 3.35 0a1.724 1.724 0 002.573 1.066c1.543-.94 3.31.826 2.37 2.37a1.724 1.724 0 001.065 2.572c1.756.426 1.756 2.924 0 3.35a1.724 1.724 0 00-1.066 2.573c.94 1.543-.826 3.31-2.37 2.37a1.724 1.724 0 00-2.572 1.065c-.426 1.756-2.924 1.756-3.35 0a1.724 1.724 0 00-2.573-1.066c-1.543.94-3.31-.826-2.37-2.37a1.724 1.724 0 00-1.065-2.572c-1.756-.426-1.756-2.924 0-3.35a1.724 1.724 0 001.066-2.573c-.94-1.543.826-3.31 2.37-2.37.996.608 2.296.07 2.572-1.065z"/><path stroke-linecap="round" stroke-linejoin="round" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"/></svg>
                                            <span>Layanan Servis Di-link</span>
                                        </div>
                                    @endif
                                    @if (empty($art->produk_terkait_ids) && !$art->rekomendasi_servis_id)
                                        <span class="text-up-text-muted">-</span>
                                    @endif
                                </div>
                            </td>
                            <td class="py-3 px-3">
                                <button
                                    type="button"
                                    wire:click="togglePublishArticle({{ $art->id }})"
                                    class="inline-flex items-center gap-1.5 px-2.5 py-1.5 min-h-[36px] rounded-full text-[11px] font-semibold cursor-pointer {{ $art->is_published ? 'bg-emerald-500/15 text-up-mint border border-emerald-500/30' : 'bg-up-bg-muted text-up-text-muted border border-up-border' }}"
                                >
                                    <span class="w-1.5 h-1.5 rounded-full {{ $art->is_published ? 'bg-up-mint' : 'bg-up-text-muted' }}"></span>
                                    <span>{{ $art->is_published ? 'Terbit' : 'Draf' }}</span>
                                </button>
                            </td>
                            <td class="py-3 px-3 text-right whitespace-nowrap space-x-2">
                                <button
                                    type="button"
                                    wire:click="openEditArticle({{ $art->id }})"
                                    class="px-2.5 py-1.5 min-h-[36px] text-xs text-up-primary hover:underline font-semibold cursor-pointer"
                                >
                                    Edit
                                </button>
                                <span class="text-up-border-strong">|</span>
                                <button
                                    type="button"
                                    wire:click="deleteArticle({{ $art->id }})"
                                    wire:confirm="Yakin ingin menghapus artikel panduan ini?"
                                    class="px-2.5 py-1.5 min-h-[36px] text-xs text-up-red hover:underline cursor-pointer"
                                >
                                    Hapus
                                </button>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="6" class="py-8 text-center text-up-text-muted text-xs">
                                Belum ada artikel panduan. Klik tombol "Tulis Panduan Baru" di atas.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        <div class="pt-2">
            {{ $articles->links() }}
        </div>
    </x-ui.card>
</div>
