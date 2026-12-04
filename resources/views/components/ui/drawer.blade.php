@props([
    'name' => 'drawerOpen', // Parent Alpine property name OR drawer event name
    'title' => null,
    'subtitle' => null,
    'maxWidth' => 'md',     // sm, md, lg, xl
    'teleport' => true,
])

@php
    $widths = [
        'sm' => 'sm:max-w-sm',
        'md' => 'sm:max-w-md',
        'lg' => 'sm:max-w-lg',
        'xl' => 'sm:max-w-xl',
    ];
    $maxWidthClass = $widths[$maxWidth] ?? $widths['md'];
@endphp

<div
    x-data="{
        localOpen: false,
        get isOpen() {
            return typeof {{ $name }} !== 'undefined' ? Boolean({{ $name }}) : this.localOpen;
        },
        close() {
            if (typeof {{ $name }} !== 'undefined') {
                {{ $name }} = false;
            }
            this.localOpen = false;
        }
    }"
    x-on:open-drawer.window="if ($event.detail === '{{ $name }}' || $event.detail?.name === '{{ $name }}') { if (typeof {{ $name }} !== 'undefined') { {{ $name }} = true } else { localOpen = true } }"
    x-on:close-drawer.window="if (!$event.detail || $event.detail === '{{ $name }}' || $event.detail?.name === '{{ $name }}') close()"
    x-on:keydown.escape.window="if (isOpen) close()"
>
    @if($teleport)
        <template x-teleport="body">
    @endif

    <div
        x-show="isOpen"
        x-cloak
        role="dialog"
        aria-modal="true"
        @if($title) aria-labelledby="drawer-title-{{ md5((string) $title . $name) }}" @endif
        class="ui-v2 fixed inset-0 z-50 flex justify-end overflow-hidden"
    >
        {{-- Solid backdrop without blur --}}
        <div
            x-show="isOpen"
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

        {{-- Right Slide-over Panel --}}
        <div
            x-show="isOpen"
            x-on:click.stop
            x-transition:enter="transition-transform duration-250 ease-[cubic-bezier(0.32,0.72,0,1)]"
            x-transition:enter-start="translate-x-full"
            x-transition:enter-end="translate-x-0"
            x-transition:leave="transition-transform duration-200 ease-[cubic-bezier(0.23,1,0.32,1)]"
            x-transition:leave-start="translate-x-0"
            x-transition:leave-end="translate-x-full"
            class="relative w-full {{ $maxWidthClass }} h-[100dvh] bg-up-bg-surface border-l border-up-border shadow-2xl flex flex-col pb-[env(safe-area-inset-bottom)]"
        >
            <div class="flex items-start justify-between gap-3 px-4 sm:px-6 py-4 border-b border-up-border-subtle shrink-0">
                <div class="min-w-0">
                    @if($title)
                        <h2 id="drawer-title-{{ md5((string) $title . $name) }}" class="text-base sm:text-lg font-semibold text-up-text leading-snug">
                            {{ $title }}
                        </h2>
                    @endif
                    @if($subtitle)
                        <p class="text-xs sm:text-sm text-up-text-secondary mt-0.5 leading-relaxed">
                            {{ $subtitle }}
                        </p>
                    @endif
                </div>

                <button
                    type="button"
                    x-on:click="close()"
                    aria-label="Tutup panel"
                    class="shrink-0 w-11 h-11 min-h-[44px] min-w-[44px] sm:w-9 sm:h-9 sm:min-h-[36px] sm:min-w-[36px] -mr-2 -mt-1 rounded-xl flex items-center justify-center text-up-text-muted hover:text-up-text hover:bg-up-bg-hover transition-[background-color,color] duration-150 focus:outline-none focus-visible:ring-2 focus-visible:ring-up-primary"
                >
                    <svg class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12" />
                    </svg>
                </button>
            </div>

            <div class="flex-1 overflow-y-auto overscroll-contain p-4 sm:p-6">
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
