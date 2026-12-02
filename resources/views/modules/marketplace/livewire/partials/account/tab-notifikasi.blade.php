<div class="space-y-3">
    @forelse($notifikasi as $notif)
        <button
            type="button"
            wire:click="markNotifikasiRead({{ $notif->id }})"
            class="w-full text-left bg-up-bg-surface rounded-3xl border p-4 sm:p-5 shadow-sm cursor-pointer transition-[border-color,opacity,background-color] duration-150 min-h-[44px] {{ is_null($notif->read_at) ? 'border-up-primary/40 bg-up-primary/[0.03]' : 'border-up-border opacity-75' }}"
        >
            <div class="flex items-start gap-3">
                <div class="p-2.5 rounded-xl flex-shrink-0 {{ is_null($notif->read_at) ? 'bg-up-primary/10 text-up-primary' : 'bg-up-bg-muted text-up-text-muted' }}">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M15 17h5l-1.405-1.405A2.032 2.032 0 0118 14.158V11a6.002 6.002 0 00-4-5.659V5a2 2 0 10-4 0v.341C7.67 6.165 6 8.388 6 11v3.159c0 .538-.214 1.055-.595 1.436L4 17h5m6 0v1a3 3 0 11-6 0v-1m6 0H9"/></svg>
                </div>
                <div class="flex-1 min-w-0">
                    <div class="flex items-center justify-between gap-2 mb-1">
                        <h4 class="text-xs sm:text-sm font-bold text-up-text truncate">{{ $notif->judul }}</h4>
                        <span class="text-[11px] text-up-text-muted font-mono shrink-0">{{ $notif->created_at?->diffForHumans() }}</span>
                    </div>
                    <p class="text-xs text-up-text-secondary leading-relaxed">{{ $notif->konten }}</p>
                    @if(is_null($notif->read_at))
                        <div class="mt-2 flex items-center gap-1.5 text-[11px] text-up-primary font-bold">
                            <span class="w-1.5 h-1.5 rounded-full bg-up-primary"></span>
                            <span>Baru</span>
                        </div>
                    @endif
                </div>
            </div>
        </button>
    @empty
        <div class="py-12 bg-up-bg-surface rounded-3xl border border-up-border p-6 shadow-sm">
            <x-ui.empty-state
                size="sm"
                icon="bell"
                title="Belum Ada Pemberitahuan"
                description="Status pesanan dan servis Anda akan ditampilkan di sini."
            />
        </div>
    @endforelse
</div>
