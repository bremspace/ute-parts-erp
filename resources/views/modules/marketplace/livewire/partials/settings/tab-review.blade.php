<div class="space-y-6">
    <x-ui.card class="p-4 sm:p-6 space-y-4">
        <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3 pb-3 border-b border-up-border">
            <div>
                <h2 class="text-sm font-semibold text-up-text flex items-center gap-2 flex-wrap">
                    <span>Moderasi Ulasan Pembeli &amp; Testimoni Servis</span>
                    <span class="px-2 py-0.5 rounded-full text-[11px] font-semibold bg-up-primary/15 text-up-primary border border-up-primary/30 tabular-nums">
                        {{ $reviews->total() }} Ulasan
                    </span>
                </h2>
                <p class="text-xs text-up-text-secondary">Verifikasi ulasan kepuasan suku cadang dan perbaikan sebelum tampil di etalase web konsumen.</p>
            </div>

            {{-- Status Filter Badges --}}
            <div class="flex items-center gap-2 flex-wrap">
                <button
                    type="button"
                    wire:click="$set('reviewFilter', 'all')"
                    class="px-3 py-2 min-h-[44px] sm:min-h-[36px] rounded-xl text-xs font-semibold cursor-pointer transition-colors {{ $reviewFilter === 'all' ? 'bg-up-primary text-white' : 'bg-up-bg-muted text-up-text-secondary hover:text-up-text border border-up-border' }}"
                >
                    Semua
                </button>
                <button
                    type="button"
                    wire:click="$set('reviewFilter', 'pending')"
                    class="px-3 py-2 min-h-[44px] sm:min-h-[36px] rounded-xl text-xs font-semibold cursor-pointer transition-colors {{ $reviewFilter === 'pending' ? 'bg-amber-500 text-white' : 'bg-up-bg-muted text-up-text-secondary hover:text-up-text border border-up-border' }}"
                >
                    Menunggu Persetujuan
                </button>
                <button
                    type="button"
                    wire:click="$set('reviewFilter', 'approved')"
                    class="px-3 py-2 min-h-[44px] sm:min-h-[36px] rounded-xl text-xs font-semibold cursor-pointer transition-colors {{ $reviewFilter === 'approved' ? 'bg-emerald-600 text-white' : 'bg-up-bg-muted text-up-text-secondary hover:text-up-text border border-up-border' }}"
                >
                    Disetujui
                </button>
                <button
                    type="button"
                    wire:click="$set('reviewFilter', 'featured')"
                    class="inline-flex items-center gap-1 px-3 py-2 min-h-[44px] sm:min-h-[36px] rounded-xl text-xs font-semibold cursor-pointer transition-colors {{ $reviewFilter === 'featured' ? 'bg-up-accent text-white' : 'bg-up-bg-muted text-up-text-secondary hover:text-up-text border border-up-border' }}"
                >
                    <svg class="w-3.5 h-3.5" fill="currentColor" viewBox="0 0 20 20" aria-hidden="true"><path d="M9.049 2.927c.3-.921 1.603-.921 1.902 0l1.07 3.292a1 1 0 00.95.69h3.462c.969 0 1.371 1.24.588 1.81l-2.8 2.034a1 1 0 00-.364 1.118l1.07 3.292c.3.921-.755 1.688-1.54 1.118l-2.8-2.034a1 1 0 00-1.175 0l-2.8 2.034c-.784.57-1.838-.197-1.539-1.118l1.07-3.292a1 1 0 00-.364-1.118L2.98 8.72c-.783-.57-.38-1.81.588-1.81h3.461a1 1 0 00.951-.69l1.07-3.292z"/></svg>
                    <span>Unggulan (Featured)</span>
                </button>
            </div>
        </div>

        {{-- Tipe Filter --}}
        <div class="flex items-center gap-2 flex-wrap text-xs">
            <span class="text-up-text-secondary">Tipe Ulasan:</span>
            <button
                type="button"
                wire:click="$set('reviewTipe', 'all')"
                class="px-3 py-1.5 min-h-[36px] rounded-lg cursor-pointer transition-colors {{ $reviewTipe === 'all' ? 'bg-up-primary/15 text-up-primary font-bold' : 'text-up-text-secondary hover:text-up-text' }}"
            >
                Semua
            </button>
            <button
                type="button"
                wire:click="$set('reviewTipe', 'produk')"
                class="inline-flex items-center gap-1 px-3 py-1.5 min-h-[36px] rounded-lg cursor-pointer transition-colors {{ $reviewTipe === 'produk' ? 'bg-up-primary/15 text-up-primary font-bold' : 'text-up-text-secondary hover:text-up-text' }}"
            >
                <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M20 7l-8-4-8 4m16 0l-8 4m8-4v10l-8 4m0-10L4 7m8 4v10M4 7v10l8 4"/></svg>
                <span>Suku Cadang</span>
            </button>
            <button
                type="button"
                wire:click="$set('reviewTipe', 'servis')"
                class="inline-flex items-center gap-1 px-3 py-1.5 min-h-[36px] rounded-lg cursor-pointer transition-colors {{ $reviewTipe === 'servis' ? 'bg-up-primary/15 text-up-primary font-bold' : 'text-up-text-secondary hover:text-up-text' }}"
            >
                <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M10.325 4.317c.426-1.756 2.924-1.756 3.35 0a1.724 1.724 0 002.573 1.066c1.543-.94 3.31.826 2.37 2.37a1.724 1.724 0 001.065 2.572c1.756.426 1.756 2.924 0 3.35a1.724 1.724 0 00-1.066 2.573c.94 1.543-.826 3.31-2.37 2.37a1.724 1.724 0 00-2.572 1.065c-.426 1.756-2.924 1.756-3.35 0a1.724 1.724 0 00-2.573-1.066c-1.543.94-3.31-.826-2.37-2.37a1.724 1.724 0 00-1.065-2.572c-1.756-.426-1.756-2.924 0-3.35a1.724 1.724 0 001.066-2.573c-.94-1.543.826-3.31 2.37-2.37.996.608 2.296.07 2.572-1.065z"/><path stroke-linecap="round" stroke-linejoin="round" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"/></svg>
                <span>Servis Gadget</span>
            </button>
        </div>

        {{-- List Reviews --}}
        <div class="space-y-3">
            @forelse ($reviews as $rev)
                <div class="p-4 rounded-2xl bg-up-bg-muted border border-up-border space-y-3">
                    <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-2">
                        <div class="flex items-center gap-2.5 flex-wrap">
                            <span class="w-8 h-8 rounded-full bg-gradient-to-tr from-up-primary to-indigo-500 text-white flex items-center justify-center text-xs font-bold shrink-0">
                                {{ substr($rev->pelanggan?->nama ?? 'Konsumen', 0, 1) }}
                            </span>
                            <div>
                                <span class="font-bold text-up-text text-xs">{{ $rev->pelanggan?->nama ?? 'Konsumen' }}</span>
                                <span class="text-[11px] text-up-text-muted ml-1 tabular-nums">({{ $rev->created_at->format('d M Y H:i') }})</span>
                            </div>

                            <span class="px-2 py-0.5 rounded-full text-[11px] font-semibold {{ $rev->tipe_ulasan === 'produk' ? 'bg-up-primary/15 text-up-primary' : 'bg-up-mint/15 text-up-mint' }}">
                                {{ $rev->tipe_ulasan === 'produk' ? 'Part: '.($rev->produk?->nama ?? 'Item') : 'Servis: '.($rev->tiketServis?->no_tiket ?? 'Tiket') }}
                            </span>

                            @if ($rev->is_featured)
                                <span class="inline-flex items-center gap-1 px-2 py-0.5 rounded-full text-[11px] font-bold bg-amber-500/15 text-up-amber border border-amber-500/30">
                                    <svg class="w-3 h-3" fill="currentColor" viewBox="0 0 20 20" aria-hidden="true"><path d="M9.049 2.927c.3-.921 1.603-.921 1.902 0l1.07 3.292a1 1 0 00.95.69h3.462c.969 0 1.371 1.24.588 1.81l-2.8 2.034a1 1 0 00-.364 1.118l1.07 3.292c.3.921-.755 1.688-1.54 1.118l-2.8-2.034a1 1 0 00-1.175 0l-2.8 2.034c-.784.57-1.838-.197-1.539-1.118l1.07-3.292a1 1 0 00-.364-1.118L2.98 8.72c-.783-.57-.38-1.81.588-1.81h3.461a1 1 0 00.951-.69l1.07-3.292z"/></svg>
                                    <span>Featured</span>
                                </span>
                            @endif
                        </div>

                        <div class="flex items-center gap-1 text-amber-400 text-xs">
                            @for ($s = 1; $s <= 5; $s++)
                                <svg class="w-4 h-4 {{ $s <= $rev->rating ? 'text-amber-400' : 'text-up-text-muted/40' }}" fill="currentColor" viewBox="0 0 20 20" aria-hidden="true">
                                    <path d="M9.049 2.927c.3-.921 1.603-.921 1.902 0l1.07 3.292a1 1 0 00.95.69h3.462c.969 0 1.371 1.24.588 1.81l-2.8 2.034a1 1 0 00-.364 1.118l1.07 3.292c.3.921-.755 1.688-1.54 1.118l-2.8-2.034a1 1 0 00-1.175 0l-2.8 2.034c-.784.57-1.838-.197-1.539-1.118l1.07-3.292a1 1 0 00-.364-1.118L2.98 8.72c-.783-.57-.38-1.81.588-1.81h3.461a1 1 0 00.951-.69l1.07-3.292z"/>
                                </svg>
                            @endfor
                            <span class="text-up-text font-bold ml-1 tabular-nums">({{ $rev->rating }}/5)</span>
                        </div>
                    </div>

                    @if ($rev->judul_ulasan)
                        <h3 class="font-bold text-up-text text-xs">{{ $rev->judul_ulasan }}</h3>
                    @endif

                    <p class="text-xs text-up-text-secondary leading-relaxed">{{ $rev->isi_ulasan }}</p>

                    @if (!empty($rev->media_foto) && is_array($rev->media_foto))
                        <div class="flex items-center gap-2 overflow-x-auto pt-1">
                            @foreach ($rev->media_foto as $foto)
                                <a href="{{ $foto }}" target="_blank" class="w-16 h-16 rounded-xl overflow-hidden border border-up-border shrink-0">
                                    <img src="{{ $foto }}" alt="Foto ulasan" class="w-full h-full object-cover">
                                </a>
                            @endforeach
                        </div>
                    @endif

                    @if ($rev->tanggapan_admin)
                        <div class="p-3 rounded-xl bg-up-primary/10 border border-up-primary/25 text-xs text-up-text">
                            <div class="font-bold text-up-primary text-[11px] mb-0.5">Tanggapan Toko:</div>
                            <p>{{ $rev->tanggapan_admin }}</p>
                        </div>
                    @endif

                    <div class="pt-2 border-t border-up-border flex items-center justify-between flex-wrap gap-2 text-xs">
                        <div class="flex items-center gap-2 flex-wrap">
                            @if (!$rev->is_approved)
                                <button
                                    type="button"
                                    wire:click="approveReview({{ $rev->id }})"
                                    class="inline-flex items-center gap-1 px-3 py-1.5 min-h-[40px] rounded-lg bg-emerald-500/15 text-up-mint hover:bg-emerald-500/25 font-semibold cursor-pointer transition-colors"
                                >
                                    <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" stroke-width="2.5" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M5 13l4 4L19 7"/></svg>
                                    <span>Setujui Tampil</span>
                                </button>
                            @else
                                <button
                                    type="button"
                                    wire:click="rejectReview({{ $rev->id }})"
                                    class="inline-flex items-center gap-1 px-3 py-1.5 min-h-[40px] rounded-lg bg-up-bg-surface text-up-text-secondary hover:text-up-text border border-up-border font-semibold cursor-pointer transition-colors"
                                >
                                    <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12"/></svg>
                                    <span>Sembunyikan</span>
                                </button>
                            @endif

                            <button
                                type="button"
                                wire:click="toggleFeaturedReview({{ $rev->id }})"
                                class="inline-flex items-center gap-1 px-3 py-1.5 min-h-[40px] rounded-lg border border-amber-500/30 text-up-amber hover:bg-amber-500/10 font-semibold cursor-pointer transition-colors"
                            >
                                <svg class="w-3.5 h-3.5" fill="currentColor" viewBox="0 0 20 20" aria-hidden="true"><path d="M9.049 2.927c.3-.921 1.603-.921 1.902 0l1.07 3.292a1 1 0 00.95.69h3.462c.969 0 1.371 1.24.588 1.81l-2.8 2.034a1 1 0 00-.364 1.118l1.07 3.292c.3.921-.755 1.688-1.54 1.118l-2.8-2.034a1 1 0 00-1.175 0l-2.8 2.034c-.784.57-1.838-.197-1.539-1.118l1.07-3.292a1 1 0 00-.364-1.118L2.98 8.72c-.783-.57-.38-1.81.588-1.81h3.461a1 1 0 00.951-.69l1.07-3.292z"/></svg>
                                <span>{{ $rev->is_featured ? 'Batalkan Featured' : 'Sematkan ke Beranda' }}</span>
                            </button>

                            <button
                                type="button"
                                wire:click="openTanggapanModal({{ $rev->id }})"
                                class="inline-flex items-center gap-1 px-3 py-1.5 min-h-[40px] rounded-lg bg-up-primary/15 text-up-primary hover:bg-up-primary/25 font-semibold cursor-pointer transition-colors"
                            >
                                <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M8 12h.01M12 12h.01M16 12h.01M21 12c0 4.418-4.03 8-9 8a9.863 9.863 0 01-4.255-.949L3 20l1.395-3.72C3.512 15.042 3 13.574 3 12c0-4.418 4.03-8 9-8s9 3.582 9 8z"/></svg>
                                <span>{{ $rev->tanggapan_admin ? 'Ubah Tanggapan' : 'Beri Tanggapan' }}</span>
                            </button>
                        </div>

                        <button
                            type="button"
                            wire:click="deleteReview({{ $rev->id }})"
                            wire:confirm="Hapus ulasan ini secara permanen?"
                            class="px-2.5 py-1.5 min-h-[36px] text-up-red hover:underline cursor-pointer"
                        >
                            Hapus
                        </button>
                    </div>
                </div>
            @empty
                <div class="py-12 text-center text-up-text-muted text-xs">
                    Belum ada ulasan yang sesuai dengan filter ini.
                </div>
            @endforelse
        </div>

        <div class="pt-2">
            {{ $reviews->links() }}
        </div>
    </x-ui.card>
</div>
