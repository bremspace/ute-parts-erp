@props([
    'variant' => 'text', // text, circle, button, card, table-row, badge
    'lines' => 1,
    'width' => 'w-full',
    'height' => null,
])

@php
    $baseClass = 'ui-v2 bg-up-bg-muted/85 border border-up-border-subtle/50 rounded-md motion-safe:animate-[pulse_2s_ease-in-out_infinite]';
@endphp

@if($variant === 'circle')
    <div aria-hidden="true" {{ $attributes->merge(['class' => "{$baseClass} rounded-full shrink-0 " . ($height ?? 'w-10 h-10')]) }}></div>
@elseif($variant === 'button')
    <div aria-hidden="true" {{ $attributes->merge(['class' => "{$baseClass} rounded-xl " . ($height ?? 'h-11 sm:h-9') . " " . ($width === 'w-full' ? 'w-28' : $width)]) }}></div>
@elseif($variant === 'badge')
    <div aria-hidden="true" {{ $attributes->merge(['class' => "{$baseClass} rounded-full h-5 w-16"]) }}></div>
@elseif($variant === 'card')
    <div aria-hidden="true" {{ $attributes->merge(['class' => "ui-v2 p-4 rounded-2xl border border-up-border bg-up-bg-surface space-y-3"]) }}>
        <div class="flex items-center gap-3">
            <div class="{{ $baseClass }} w-10 h-10 rounded-xl shrink-0"></div>
            <div class="flex-1 space-y-2">
                <div class="{{ $baseClass }} h-4 w-2/3"></div>
                <div class="{{ $baseClass }} h-3 w-1/3"></div>
            </div>
        </div>
        <div class="space-y-2 pt-2">
            <div class="{{ $baseClass }} h-3 w-full"></div>
            <div class="{{ $baseClass }} h-3 w-5/6"></div>
        </div>
    </div>
@elseif($variant === 'table-row')
    @for($i = 0; $i < $lines; $i++)
        <tr aria-hidden="true" class="ui-v2 border-b border-up-border-subtle">
            <td class="px-4 py-3"><div class="{{ $baseClass }} h-4 w-24"></div></td>
            <td class="px-4 py-3"><div class="{{ $baseClass }} h-4 w-40"></div></td>
            <td class="px-4 py-3"><div class="{{ $baseClass }} h-4 w-20"></div></td>
            <td class="px-4 py-3 text-right"><div class="{{ $baseClass }} h-4 w-16 ml-auto"></div></td>
        </tr>
    @endfor
@else
    <div aria-hidden="true" class="space-y-2 {{ $width }}">
        @for($i = 0; $i < $lines; $i++)
            <div {{ $attributes->merge([
                'class' => "{$baseClass} " . ($height ?? 'h-4') . ' ' . ($i === $lines - 1 && $lines > 1 ? 'w-4/5' : 'w-full'),
            ]) }}></div>
        @endfor
    </div>
@endif
