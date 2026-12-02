<div class="space-y-5">
    <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3">
        <div>
            <h2 class="text-sm font-semibold text-up-text">Banner Promosi &amp; Event</h2>
            <p class="text-xs text-up-text-secondary">Atur slider banner di homepage, kartu promo tengah katalog, dan pop-up diskon.</p>
        </div>
        <button
            type="button"
            wire:click="openCreateBanner"
            class="inline-flex items-center justify-center gap-2 px-4 py-2.5 rounded-xl text-xs font-semibold text-white bg-up-primary hover:bg-up-primary-dark active:scale-[0.97] transition-[background-color,transform] duration-150 cursor-pointer min-h-[44px]"
        >
            <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true">
                <path stroke-linecap="round" stroke-linejoin="round" d="M12 4v16m8-8H4" />
            </svg>
            <span>Tambah Banner Baru</span>
        </button>
    </div>

    {{-- Mobile Card List (< sm) --}}
    <div class="sm:hidden space-y-3">
        @forelse ($banners as $b)
            <div class="p-4 rounded-2xl bg-up-bg-surface border border-up-border space-y-3.5 shadow-xs">
                <div class="flex items-start justify-between gap-3">
                    <div class="flex items-center gap-3 min-w-0">
                        <span class="w-7 h-7 rounded-lg bg-up-bg-muted border border-up-border flex items-center justify-center text-xs font-mono font-bold text-up-text shrink-0 tabular-nums">
                            #{{ $b->urutan }}
                        </span>
                        <div class="w-16 h-10 rounded-lg overflow-hidden bg-up-bg-muted border border-up-border flex items-center justify-center shrink-0">
                            @if ($b->gambar_desktop)
                                <img src="{{ $b->gambar_desktop }}" alt="{{ $b->judul }}" class="w-full h-full object-cover">
                            @else
                                <span class="text-[11px] text-up-text-muted">No Img</span>
                            @endif
                        </div>
                        <div class="min-w-0">
                            <h3 class="text-xs font-bold text-up-text truncate">{{ $b->judul }}</h3>
                            <div class="flex items-center gap-1.5 mt-0.5 flex-wrap">
                                <span class="px-1.5 py-0.5 rounded text-[11px] font-semibold bg-up-bg-muted border border-up-border text-up-text-secondary uppercase">
                                    {{ str_replace('_', ' ', $b->posisi) }}
                                </span>
                                @if ($b->badge_label)
                                    <span class="px-1.5 py-0.5 rounded text-[11px] font-semibold bg-up-accent/15 text-up-accent border border-up-accent/30">
                                        {{ $b->badge_label }}
                                    </span>
                                @endif
                            </div>
                        </div>
                    </div>
                </div>

                @if ($b->target_url)
                    <div class="text-[11px] font-mono text-up-text-secondary bg-up-bg-muted px-2.5 py-1.5 rounded-lg border border-up-border truncate flex items-center gap-1.5">
                        <svg class="w-3.5 h-3.5 shrink-0 text-up-primary" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M13.828 10.172a4 4 0 00-5.656 0l-4 4a4 4 0 105.656 5.656l1.102-1.101m-.758-4.899a4 4 0 005.656 0l4-4a4 4 0 00-5.656-5.656l-1.1 1.1"/></svg>
                        <span class="truncate">{{ $b->target_url }}</span>
                    </div>
                @endif

                <div class="flex items-center justify-between pt-2 border-t border-up-border gap-2">
                    <button
                        type="button"
                        wire:click="toggleBannerStatus({{ $b->id }})"
                        class="inline-flex items-center gap-1.5 px-3 py-2 rounded-xl text-xs font-semibold transition-colors cursor-pointer min-h-[44px] {{ $b->is_active ? 'bg-up-mint/15 text-up-mint border border-up-mint/30' : 'bg-up-red/15 text-up-red border border-up-red/30' }}"
                    >
                        <span class="w-2 h-2 rounded-full {{ $b->is_active ? 'bg-up-mint' : 'bg-up-red' }}"></span>
                        <span>{{ $b->is_active ? 'Aktif' : 'Nonaktif' }}</span>
                    </button>

                    <div class="flex items-center gap-2">
                        <button
                            type="button"
                            wire:click="openEditBanner({{ $b->id }})"
                            class="inline-flex items-center justify-center px-3.5 py-2 rounded-xl bg-up-bg-muted hover:bg-up-bg-hover text-up-text text-xs font-semibold border border-up-border active:scale-[0.97] transition-[background-color,transform] duration-150 cursor-pointer min-h-[44px]"
                        >
                            Edit
                        </button>
                        <button
                            type="button"
                            wire:click="deleteBanner({{ $b->id }})"
                            wire:confirm="Hapus banner ini?"
                            class="inline-flex items-center justify-center px-3 py-2 rounded-xl bg-up-red/10 hover:bg-up-red/20 text-up-red text-xs font-semibold border border-up-red/25 active:scale-[0.97] transition-[background-color,transform] duration-150 cursor-pointer min-h-[44px]"
                        >
                            Hapus
                        </button>
                    </div>
                </div>
            </div>
        @empty
            <div class="p-8 text-center rounded-2xl bg-up-bg-surface border border-up-border text-up-text-muted text-xs">
                Belum ada banner terdaftar. Klik tombol Tambah Banner Baru.
            </div>
        @endforelse
    </div>

    {{-- Desktop Table (>= sm) --}}
    <x-ui.card class="hidden sm:block overflow-hidden" padding="p-0">
        <div class="overflow-x-auto">
            <table class="w-full text-left border-collapse text-xs">
                <thead>
                    <tr class="border-b border-up-border bg-up-bg-muted text-up-text-muted font-semibold uppercase tracking-wider text-[11px]">
                        <th class="py-3 px-4">Urutan</th>
                        <th class="py-3 px-4">Preview</th>
                        <th class="py-3 px-4">Judul &amp; Label</th>
                        <th class="py-3 px-4">Posisi</th>
                        <th class="py-3 px-4">Target URL</th>
                        <th class="py-3 px-4">Status</th>
                        <th class="py-3 px-4 text-right">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-up-border text-up-text-secondary">
                    @forelse ($banners as $b)
                        <tr class="hover:bg-up-bg-hover transition-colors">
                            <td class="py-3 px-4 font-mono font-bold text-up-text tabular-nums">{{ $b->urutan }}</td>
                            <td class="py-3 px-4">
                                <div class="w-20 h-10 rounded-lg overflow-hidden bg-up-bg-muted border border-up-border flex items-center justify-center">
                                    @if ($b->gambar_desktop)
                                        <img src="{{ $b->gambar_desktop }}" alt="{{ $b->judul }}" class="w-full h-full object-cover">
                                    @else
                                        <span class="text-[11px] text-up-text-muted">No Img</span>
                                    @endif
                                </div>
                            </td>
                            <td class="py-3 px-4">
                                <div class="font-semibold text-up-text">{{ $b->judul }}</div>
                                @if ($b->badge_label)
                                    <span class="inline-block mt-0.5 px-2 py-0.5 rounded text-[11px] font-semibold bg-up-accent/15 text-up-accent border border-up-accent/30">
                                        {{ $b->badge_label }}
                                    </span>
                                @endif
                            </td>
                            <td class="py-3 px-4">
                                <span class="px-2 py-0.5 rounded text-[11px] font-medium bg-up-bg-muted border border-up-border text-up-text-secondary uppercase">
                                    {{ str_replace('_', ' ', $b->posisi) }}
                                </span>
                            </td>
                            <td class="py-3 px-4 font-mono text-[11px] text-up-text-muted max-w-[150px] truncate">
                                {{ $b->target_url ?: '-' }}
                            </td>
                            <td class="py-3 px-4">
                                <button
                                    type="button"
                                    wire:click="toggleBannerStatus({{ $b->id }})"
                                    class="inline-flex items-center gap-1.5 px-2.5 py-1.5 rounded-full text-[11px] font-semibold transition-colors cursor-pointer min-h-[36px] {{ $b->is_active ? 'bg-up-mint/15 text-up-mint border border-up-mint/30' : 'bg-up-red/15 text-up-red border border-up-red/30' }}"
                                >
                                    <span class="w-1.5 h-1.5 rounded-full {{ $b->is_active ? 'bg-up-mint' : 'bg-up-red' }}"></span>
                                    <span>{{ $b->is_active ? 'Aktif' : 'Nonaktif' }}</span>
                                </button>
                            </td>
                            <td class="py-3 px-4 text-right whitespace-nowrap space-x-1.5">
                                <button
                                    type="button"
                                    wire:click="openEditBanner({{ $b->id }})"
                                    class="px-3 py-1.5 min-h-[36px] rounded-lg bg-up-bg-muted hover:bg-up-bg-hover text-up-text transition-colors cursor-pointer font-medium"
                                >
                                    Edit
                                </button>
                                <button
                                    type="button"
                                    wire:click="deleteBanner({{ $b->id }})"
                                    wire:confirm="Hapus banner ini?"
                                    class="px-3 py-1.5 min-h-[36px] rounded-lg bg-up-red/10 hover:bg-up-red/20 text-up-red transition-colors cursor-pointer font-medium"
                                >
                                    Hapus
                                </button>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="7" class="py-8 text-center text-up-text-muted text-xs">
                                Belum ada banner terdaftar. Klik tombol Tambah Banner Baru.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </x-ui.card>
</div>
