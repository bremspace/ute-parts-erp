@props([
    'chips' => [],
    'resetAction' => 'resetSingleFilter',
    'resetAllAction' => 'resetAllFilters',
    'labelPrefix' => 'Filter Aktif:',
])

@if(!empty($chips))
    <div {{ $attributes->merge(['class' => 'ui-v2 flex flex-wrap items-center gap-2 py-1']) }}>
        <span class="text-xs font-medium text-up-text-muted">{{ $labelPrefix }}</span>

        @foreach($chips as $key => $chip)
            @php
                $chipKey = is_array($chip) ? ($chip['key'] ?? $key) : $key;
                $chipLabel = is_array($chip) ? ($chip['label'] ?? $chip['value'] ?? '') : $chip;
            @endphp
            <button
                type="button"
                wire:click="{{ $resetAction }}('{{ $chipKey }}')"
                class="inline-flex items-center gap-1.5 min-h-[36px] sm:min-h-[30px] px-2.5 py-1 rounded-lg text-xs font-medium bg-up-primary/10 hover:bg-up-primary/15 text-up-primary border border-up-primary/20 transition-[background-color,color] duration-150 focus:outline-none focus-visible:ring-2 focus-visible:ring-up-primary cursor-pointer"
                title="Hapus filter {{ $chipLabel }}"
            >
                <span>{{ $chipLabel }}</span>
                <svg class="w-3.5 h-3.5 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2" aria-hidden="true">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12" />
                </svg>
            </button>
        @endforeach

        @if(count($chips) > 1)
            <button
                type="button"
                wire:click="{{ $resetAllAction }}"
                class="inline-flex items-center min-h-[36px] sm:min-h-[30px] px-2.5 py-1 rounded-lg text-xs font-medium text-up-text-secondary hover:text-up-red hover:bg-up-red/10 transition-[background-color,color] duration-150 focus:outline-none focus-visible:ring-2 focus-visible:ring-up-red cursor-pointer"
            >
                Reset semua
            </button>
        @endif
    </div>
@endif
