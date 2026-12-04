@props([
    'title' => null,
    'subtitle' => null,
    'hover' => false,
    'circuit' => false,
    'padding' => 'p-4 sm:p-5',
    'rounded' => 'rounded-2xl',
])

<div {{ $attributes->merge([
    'class' => "ui-v2 bg-up-bg-surface border border-up-border {$rounded} shadow-xs " .
        ($hover ? 'hover:border-up-border-strong transition-[border-color,background-color] duration-150 ease-[cubic-bezier(0.23,1,0.32,1)] ' : '') .
        $padding,
]) }}>
    @if($title || $subtitle || isset($header) || isset($action))
        <div class="flex items-start justify-between gap-3 {{ $slot->isNotEmpty() ? 'mb-4 pb-3 border-b border-up-border-subtle' : '' }}">
            <div class="min-w-0">
                @if(isset($header))
                    {{ $header }}
                @else
                    @if($title)
                        <h3 class="text-sm sm:text-base font-semibold text-up-text leading-snug truncate">
                            {{ $title }}
                        </h3>
                    @endif
                    @if($subtitle)
                        <p class="text-xs text-up-text-secondary mt-0.5 leading-relaxed">
                            {{ $subtitle }}
                        </p>
                    @endif
                @endif
            </div>

            @if(isset($action))
                <div class="shrink-0 flex items-center gap-2">
                    {{ $action }}
                </div>
            @endif
        </div>
    @endif

    <div class="relative">
        {{ $slot }}
    </div>

    @if(isset($footer))
        <div class="mt-4 pt-3 border-t border-up-border-subtle">
            {{ $footer }}
        </div>
    @endif
</div>
