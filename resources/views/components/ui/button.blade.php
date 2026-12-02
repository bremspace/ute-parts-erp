@props([
    'variant' => 'primary', // primary, accent, secondary, ghost, danger, mint, warning, outline, pos-action
    'size' => 'md',         // xs, sm, md, lg, icon
    'type' => 'button',
    'href' => null,
    'disabled' => false,
    'loading' => false,
    'target' => null,       // Livewire wire:target for loading indicator
    'icon' => null,
    'iconRight' => null,
])

@php
    $sizes = [
        'xs' => 'min-h-[36px] sm:min-h-[30px] px-2.5 py-1.5 text-xs rounded-lg gap-1.5',
        'sm' => 'min-h-[44px] sm:min-h-[34px] px-3 py-2 text-xs rounded-xl gap-1.5',
        'md' => 'min-h-[44px] sm:min-h-[38px] px-4 py-2 text-sm rounded-xl gap-2',
        'lg' => 'min-h-[48px] px-5 py-2.5 text-sm sm:text-base rounded-xl gap-2.5',
        'icon' => 'w-11 h-11 min-h-[44px] min-w-[44px] sm:w-9 sm:h-9 sm:min-h-[36px] sm:min-w-[36px] p-0 text-sm rounded-xl justify-center',
    ];

    $variants = [
        'primary' => 'bg-up-primary hover:bg-up-primary-dark text-up-primary-fg border border-transparent shadow-xs focus-visible:ring-up-primary',
        'accent' => 'bg-up-accent hover:bg-up-accent-dark text-white border border-transparent shadow-xs focus-visible:ring-up-accent',
        'secondary' => 'bg-up-bg-surface hover:bg-up-bg-hover text-up-text border border-up-border hover:border-up-border-strong focus-visible:ring-up-primary',
        'outline' => 'bg-transparent hover:bg-up-bg-hover text-up-text border border-up-border hover:border-up-border-strong focus-visible:ring-up-primary',
        'ghost' => 'bg-transparent hover:bg-up-bg-hover text-up-text-secondary hover:text-up-text border border-transparent focus-visible:ring-up-primary',
        'danger' => 'bg-up-red hover:bg-red-600 text-white border border-transparent shadow-xs focus-visible:ring-up-red',
        'mint' => 'bg-up-mint hover:bg-emerald-600 text-white border border-transparent shadow-xs focus-visible:ring-up-mint',
        'warning' => 'bg-up-amber hover:bg-amber-600 text-slate-950 border border-transparent shadow-xs focus-visible:ring-up-amber',
        'pos-action' => 'bg-up-bg-elevated hover:bg-up-bg-hover text-up-text border border-up-border hover:border-up-primary/50 focus-visible:ring-up-primary',
    ];

    $baseClass = 'ui-v2 inline-flex items-center justify-center font-medium select-none touch-manipulation transition-[background-color,border-color,color,transform,opacity] duration-150 ease-[cubic-bezier(0.23,1,0.32,1)] active:scale-[0.97] focus:outline-none focus-visible:ring-2 focus-visible:ring-offset-2 focus-visible:ring-offset-up-bg disabled:opacity-50 disabled:pointer-events-none cursor-pointer';
    $sizeClass = $sizes[$size] ?? $sizes['md'];
    $variantClass = $variants[$variant] ?? $variants['primary'];
    $classes = trim("{$baseClass} {$sizeClass} {$variantClass}");
    $isDisabled = $disabled || $loading;
@endphp

@if($href)
    <a
        href="{{ $href }}"
        data-tactile
        {{ $attributes->merge(['class' => $classes]) }}
        @if($isDisabled) aria-disabled="true" tabindex="-1" @endif
    >
        @if($icon)
            <span class="shrink-0 inline-flex items-center">{!! $icon !!}</span>
        @endif

        <span class="inline-flex items-center gap-1.5">
            {{ $slot }}
        </span>

        @if($iconRight)
            <span class="shrink-0 inline-flex items-center">{!! $iconRight !!}</span>
        @endif
    </a>
@else
    <button
        type="{{ $type }}"
        data-tactile
        @disabled($isDisabled)
        @if($target) wire:loading.attr="disabled" wire:target="{{ $target }}" @endif
        {{ $attributes->merge(['class' => $classes]) }}
    >
        @if($loading)
            <svg class="animate-spin h-4 w-4 shrink-0" fill="none" viewBox="0 0 24 24" aria-hidden="true">
                <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle>
                <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4zm2 5.291A7.962 7.962 0 014 12H0c0 3.042 1.135 5.824 3 7.938l3-2.647z"></path>
            </svg>
        @elseif($target)
            <svg wire:loading wire:target="{{ $target }}" class="animate-spin h-4 w-4 shrink-0" fill="none" viewBox="0 0 24 24" aria-hidden="true">
                <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle>
                <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4zm2 5.291A7.962 7.962 0 014 12H0c0 3.042 1.135 5.824 3 7.938l3-2.647z"></path>
            </svg>
        @endif

        @if($icon)
            <span class="shrink-0 inline-flex items-center" @if($target) wire:loading.remove wire:target="{{ $target }}" @endif>
                {!! $icon !!}
            </span>
        @endif

        <span class="inline-flex items-center gap-1.5">
            {{ $slot }}
        </span>

        @if($iconRight)
            <span class="shrink-0 inline-flex items-center">{!! $iconRight !!}</span>
        @endif
    </button>
@endif
