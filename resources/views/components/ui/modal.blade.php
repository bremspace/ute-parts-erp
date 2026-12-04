@props([
    'name' => null,
    'show' => false,
    'title' => null,
    'subtitle' => null,
    'maxWidth' => 'md', // sm, md, lg, xl, 2xl, 4xl, full
    'bottomSheetOnMobile' => true,
    'teleport' => true,
])

@php
    $widths = [
        'sm' => 'sm:max-w-sm',
        'md' => 'sm:max-w-md',
        'lg' => 'sm:max-w-lg',
        'xl' => 'sm:max-w-xl',
        '2xl' => 'sm:max-w-2xl',
        '4xl' => 'sm:max-w-4xl',
        'full' => 'sm:max-w-6xl',
    ];
    $maxWidthClass = $widths[$maxWidth] ?? $widths['md'];
    $wireModel = $attributes->wire('model')->value();
@endphp

<div
    @if($wireModel)
        x-data="{
            open: @entangle($attributes->wire('model')),
            close() { this.open = false; }
        }"
    @elseif($name)
        x-data="{
            open: @js((bool) $show),
            close() { this.open = false; $dispatch('close-modal', '{{ $name }}'); }
        }"
        x-on:open-modal.window="if ($event.detail === '{{ $name }}' || $event.detail?.name === '{{ $name }}') open = true"
        x-on:close-modal.window="if (!$event.detail || $event.detail === '{{ $name }}' || $event.detail?.name === '{{ $name }}') open = false"
    @else
        x-data="{
            open: @js((bool) $show),
            close() { this.open = false; $dispatch('close-modal'); }
        }"
    @endif
    x-on:keydown.escape.window="if (open) close()"
    x-effect="document.documentElement.classList.toggle('overflow-hidden', open)"
    {{ $attributes->whereDoesntStartWith('wire:model')->except(['class']) }}
>
    @if($teleport)
        <template x-teleport="body">
    @endif

    <div
        x-show="open"
        x-cloak
        role="dialog"
        aria-modal="true"
        @if($title) aria-labelledby="modal-title-{{ md5((string) $title . ($name ?? '')) }}" @endif
        class="ui-v2 fixed inset-0 z-50 flex {{ $bottomSheetOnMobile ? 'items-end sm:items-center sm:p-4' : 'items-center p-4' }} justify-center overflow-y-auto"
    >
        {{-- Solid backdrop (no backdrop-blur for 60fps mobile scrolling/compositing) --}}
        <div
            x-show="open"
            x-transition:enter="transition-opacity duration-200 ease-[cubic-bezier(0.32,0.72,0,1)]"
            x-transition:enter-start="opacity-0"
            x-transition:enter-end="opacity-100"
            x-transition:leave="transition-opacity duration-150 ease-[cubic-bezier(0.23,1,0.32,1)]"
            x-transition:leave-start="opacity-100"
            x-transition:leave-end="opacity-0"
            x-on:click="close()"
            class="fixed inset-0 bg-slate-950/60"
            aria-hidden="true"
        ></div>

        {{-- Dialog Panel --}}
        <div
            x-show="open"
            x-on:click.stop
            x-transition:enter="transition-[transform,opacity] duration-200 ease-[cubic-bezier(0.32,0.72,0,1)]"
            x-transition:enter-start="opacity-0 translate-y-4 sm:translate-y-2 sm:scale-[0.98]"
            x-transition:enter-end="opacity-100 translate-y-0 sm:scale-100"
            x-transition:leave="transition-[transform,opacity] duration-150 ease-[cubic-bezier(0.23,1,0.32,1)]"
            x-transition:leave-start="opacity-100 translate-y-0 sm:scale-100"
            x-transition:leave-end="opacity-0 translate-y-4 sm:translate-y-2 sm:scale-[0.98]"
            class="relative w-full {{ $maxWidthClass }} bg-up-bg-surface border border-up-border shadow-2xl {{ $bottomSheetOnMobile ? 'rounded-t-2xl sm:rounded-2xl max-h-[92dvh] sm:max-h-[88dvh]' : 'rounded-2xl max-h-[88dvh]' }} flex flex-col overflow-hidden pb-[env(safe-area-inset-bottom)] sm:pb-0 {{ $attributes->get('class', '') }}"
        >
            @if($bottomSheetOnMobile)
                <div class="sm:hidden flex justify-center pt-2.5 pb-1 shrink-0" aria-hidden="true">
                    <span class="w-10 h-1 rounded-full bg-up-border-strong"></span>
                </div>
            @endif

            @if(isset($header) || $title || $subtitle)
                <div class="flex items-start justify-between gap-3 px-4 sm:px-6 py-4 border-b border-up-border-subtle shrink-0">
                    <div class="min-w-0">
                        @if(isset($header))
                            {{ $header }}
                        @else
                            @if($title)
                                <h2 id="modal-title-{{ md5((string) $title . ($name ?? '')) }}" class="text-base sm:text-lg font-semibold text-up-text leading-snug">
                                    {{ $title }}
                                </h2>
                            @endif
                            @if($subtitle)
                                <p class="text-xs sm:text-sm text-up-text-secondary mt-0.5 leading-relaxed">
                                    {{ $subtitle }}
                                </p>
                            @endif
                        @endif
                    </div>

                    <button
                        type="button"
                        x-on:click="close()"
                        aria-label="Tutup dialog"
                        class="shrink-0 w-11 h-11 min-h-[44px] min-w-[44px] sm:w-9 sm:h-9 sm:min-h-[36px] sm:min-w-[36px] -mr-2 -mt-1 rounded-xl flex items-center justify-center text-up-text-muted hover:text-up-text hover:bg-up-bg-hover transition-[background-color,color] duration-150 focus:outline-none focus-visible:ring-2 focus-visible:ring-up-primary"
                    >
                        <svg class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2" aria-hidden="true">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12" />
                        </svg>
                    </button>
                </div>
            @endif

            <div class="p-4 sm:p-6 overflow-y-auto overscroll-contain flex-1">
                {{ $slot }}
            </div>

            @if(isset($footer))
                <div class="px-4 sm:px-6 py-3.5 bg-up-bg-elevated/60 border-t border-up-border-subtle flex flex-wrap items-center justify-end gap-2.5 shrink-0">
                    {{ $footer }}
                </div>
            @endif
        </div>
    </div>

    @if($teleport)
        </template>
    @endif
</div>
