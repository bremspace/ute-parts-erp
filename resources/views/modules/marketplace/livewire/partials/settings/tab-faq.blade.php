<div class="space-y-6">
    <x-ui.card class="p-4 sm:p-6 space-y-4">
        <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3 pb-3 border-b border-up-border">
            <div>
                <h2 class="text-sm font-semibold text-up-text flex items-center gap-2 flex-wrap">
                    <span>Pusat Tanya Jawab (FAQ) &amp; Kebijakan Garansi</span>
                    <span class="px-2 py-0.5 rounded-full text-[11px] font-semibold bg-up-primary/15 text-up-primary border border-up-primary/30 tabular-nums">
                        {{ $faqs->count() }} Pertanyaan
                    </span>
                </h2>
                <p class="text-xs text-up-text-secondary">Kelola informasi syarat garansi LCD, segel toko, retur barang cacat, dan proses pengiriman.</p>
            </div>
            <button
                type="button"
                wire:click="openCreateFaq"
                class="inline-flex items-center justify-center gap-1.5 px-4 py-2.5 rounded-xl text-xs font-semibold text-white bg-up-primary hover:bg-up-primary-dark active:scale-[0.97] transition-[background-color,transform] duration-150 shadow-sm cursor-pointer min-h-[44px] shrink-0"
            >
                <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M12 4v16m8-8H4"/></svg>
                <span>Tambah FAQ Baru</span>
            </button>
        </div>

        <div class="space-y-3">
            @forelse ($faqs as $fq)
                <div class="p-4 rounded-2xl bg-up-bg-muted border border-up-border space-y-2">
                    <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-2">
                        <div class="flex items-center gap-2 flex-wrap">
                            <span class="px-2 py-0.5 rounded-full text-[11px] font-bold uppercase tracking-wider bg-up-bg-surface border border-up-border text-up-text-secondary">
                                {{ strtoupper($fq->kategori) }}
                            </span>
                            <h3 class="font-bold text-up-text text-xs">{{ $fq->pertanyaan }}</h3>
                        </div>
                        <div class="flex items-center gap-2 shrink-0">
                            <button
                                type="button"
                                wire:click="toggleFaqStatus({{ $fq->id }})"
                                class="px-2.5 py-1 min-h-[36px] rounded-full text-[11px] font-semibold cursor-pointer {{ $fq->is_active ? 'bg-emerald-500/15 text-up-mint' : 'bg-up-bg-surface text-up-text-muted border border-up-border' }}"
                            >
                                {{ $fq->is_active ? 'Aktif' : 'Non-aktif' }}
                            </button>
                            <button
                                type="button"
                                wire:click="openEditFaq({{ $fq->id }})"
                                class="px-2.5 py-1 min-h-[36px] text-xs text-up-primary hover:underline font-semibold cursor-pointer"
                            >
                                Edit
                            </button>
                            <button
                                type="button"
                                wire:click="deleteFaq({{ $fq->id }})"
                                wire:confirm="Hapus FAQ ini?"
                                class="px-2.5 py-1 min-h-[36px] text-xs text-up-red hover:underline cursor-pointer"
                            >
                                Hapus
                            </button>
                        </div>
                    </div>
                    <p class="text-xs text-up-text-secondary leading-relaxed whitespace-pre-line">{{ $fq->jawaban }}</p>
                </div>
            @empty
                <div class="py-12 text-center text-up-text-muted text-xs">
                    Belum ada FAQ terdaftar. Klik tombol Tambah FAQ Baru di atas.
                </div>
            @endforelse
        </div>
    </x-ui.card>
</div>
