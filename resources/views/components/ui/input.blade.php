@props([
    'label' => null,
    'name' => null,
    'id' => null,
    'type' => 'text',
    'placeholder' => '',
    'error' => null,
    'hint' => null,
    'icon' => null,
    'iconRight' => null,
    'mono' => false,
    'required' => false,
    'disabled' => false,
    'inputmode' => null,
])

@php
    $inputId = $id ?? $name ?? ('ui-in-' . substr(md5(($label ?? '') . $placeholder . $type), 0, 8));
    $hasError = !empty($error);
    $padLeft = $icon ? 'pl-10' : 'pl-3.5';
    $padRight = $iconRight ? 'pr-10' : 'pr-3.5';
    $fontClass = $mono ? 'font-mono tabular-nums' : '';
    $borderClass = $hasError
        ? 'border-up-red focus:border-up-red focus:ring-up-red/20'
        : 'border-up-border focus:border-up-primary focus:ring-up-primary/20';
@endphp

<div class="ui-v2 w-full">
    @if($label)
        <label for="{{ $inputId }}" class="block text-xs sm:text-sm font-medium text-up-text-secondary mb-1.5">
            {{ $label }}
            @if($required)
                <span class="text-up-red" aria-hidden="true">*</span>
            @endif
        </label>
    @endif

    <div class="relative flex items-center">
        @if($icon)
            <span class="pointer-events-none absolute left-3 inset-y-0 flex items-center text-up-text-muted">
                {!! $icon !!}
            </span>
        @endif

        <input
            id="{{ $inputId }}"
            @if($name) name="{{ $name }}" @endif
            type="{{ $type }}"
            @if($inputmode) inputmode="{{ $inputmode }}" @endif
            placeholder="{{ $placeholder }}"
            @if($required) required @endif
            @if($disabled) disabled @endif
            @if($hasError) aria-invalid="true" @endif
            {{ $attributes->merge([
                'class' => "ui-input-native block w-full min-h-[44px] sm:min-h-[40px] py-2.5 sm:py-2 {$padLeft} {$padRight} text-base sm:text-sm bg-up-bg-input text-up-text placeholder:text-up-text-muted rounded-xl border {$borderClass} focus:outline-none focus:ring-2 transition-[border-color,box-shadow] duration-150 disabled:opacity-60 disabled:cursor-not-allowed {$fontClass}",
            ]) }}
        >

        @if($iconRight)
            <span class="absolute right-3 inset-y-0 flex items-center text-up-text-muted">
                {!! $iconRight !!}
            </span>
        @endif
    </div>

    @if($hasError)
        <p class="mt-1.5 text-xs font-medium text-up-red" role="alert">
            {{ $error }}
        </p>
    @elseif($hint)
        <p class="mt-1.5 text-xs text-up-text-muted">
            {{ $hint }}
        </p>
    @endif
</div>
