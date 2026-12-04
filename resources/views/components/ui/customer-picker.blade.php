@props([
    'wireModel' => 'pelangganSearch',
    'selectAction' => 'setPelanggan',
    'searchPlaceholder' => 'Cari pelanggan: nama / no HP...',
    'showAddButton' => true,
    'addAction' => 'openPelangganBaru',
    'results' => collect(),
])

<div class="ui-v2 relative w-full">
    <div class="flex items-stretch gap-2">
        <div class="relative flex-1 min-w-0">
            <span class="pointer-events-none absolute left-3 inset-y-0 flex items-center text-up-text-muted" aria-hidden="true">
                <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M21 21l-4.35-4.35m0 0A7.5 7.5 0 1010.5 18a7.5 7.5 0 006.15-3.35z" />
                </svg>
            </span>
            <input
                type="search"
                wire:model.live.debounce.300ms="{{ $wireModel }}"
                placeholder="{{ $searchPlaceholder }}"
                class="ui-input-native w-full min-h-[44px] sm:min-h-[40px] pl-9 pr-3 py-2 text-base sm:text-sm bg-up-bg-input text-up-text placeholder:text-up-text-muted border border-up-border rounded-xl focus:outline-none focus:border-up-primary focus:ring-2 focus:ring-up-primary/20"
            >
        </div>

        @if($showAddButton)
            <button
                type="button"
                wire:click="{{ $addAction }}"
                class="shrink-0 min-h-[44px] sm:min-h-[40px] px-3.5 rounded-xl bg-up-primary/10 hover:bg-up-primary/15 text-up-primary border border-up-primary/25 text-xs sm:text-sm font-semibold inline-flex items-center gap-1.5 transition-[background-color,border-color] duration-150 cursor-pointer"
                title="Tambah Pelanggan Baru"
            >
                <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2" aria-hidden="true">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M12 4v16m8-8H4" />
                </svg>
                <span>Baru</span>
            </button>
        @endif
    </div>

    @if(collect($results)->isNotEmpty())
        <div class="absolute z-40 left-0 right-0 mt-1.5 bg-up-bg-surface border border-up-border rounded-xl shadow-xl overflow-hidden max-h-60 overflow-y-auto divide-y divide-up-border-subtle">
            @foreach($results as $pc)
                <button
                    type="button"
                    wire:click="{{ $selectAction }}({{ $pc->id }})"
                    class="w-full min-h-[44px] px-3.5 py-2.5 text-left hover:bg-up-bg-hover flex items-center justify-between gap-2 transition-[background-color] duration-150 cursor-pointer"
                >
                    <div class="min-w-0">
                        <div class="text-sm font-medium text-up-text truncate">
                            {{ $pc->nama }}
                            @if($pc->tierMembership)
                                <span class="text-[11px] font-semibold text-up-accent ml-1.5">{{ $pc->tierMembership->nama }}</span>
                            @endif
                        </div>
                        @if(!empty($pc->telepon))
                            <div class="text-xs font-mono tabular-nums text-up-text-muted">{{ $pc->telepon }}</div>
                        @endif
                    </div>
                    <span class="text-xs font-medium text-up-primary shrink-0">Pilih</span>
                </button>
            @endforeach
        </div>
    @endif
</div>
