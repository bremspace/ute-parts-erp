@props([
    'label' => null,
    'name' => null,
    'id' => null,
    'error' => null,
    'hint' => null,
    'required' => false,
    'disabled' => false,
    'icon' => null,
])

@php
    $selectId = $id ?? $name ?? ('ui-sel-' . substr(md5((string) $label), 0, 8));
    $hasError = !empty($error);
    $padLeft = $icon ? 'pl-10' : 'pl-3.5';
    $borderClass = $hasError
        ? 'border-up-red focus:border-up-red focus:ring-up-red/20'
        : 'border-up-border focus:border-up-primary focus:ring-up-primary/20';
@endphp

<div class="ui-v2 w-full">
    @if($label)
        <label for="{{ $selectId }}" class="block text-xs sm:text-sm font-medium text-up-text-secondary mb-1.5">
            {{ $label }}
            @if($required)
                <span class="text-up-red" aria-hidden="true">*</span>
            @endif
        </label>
    @endif

    <div class="relative">
        @if($icon)
            <span class="pointer-events-none absolute left-3 inset-y-0 flex items-center text-up-text-muted">
                {!! $icon !!}
            </span>
        @endif

        <select
            id="{{ $selectId }}"
            @if($name) name="{{ $name }}" @endif
            @if($required) required @endif
            @if($disabled) disabled @endif
            @if($hasError) aria-invalid="true" @endif
            {{ $attributes->merge([
                'class' => "ui-input-native block w-full min-h-[44px] sm:min-h-[40px] py-2.5 sm:py-2 {$padLeft} pr-10 appearance-none text-base sm:text-sm bg-up-bg-input text-up-text rounded-xl border {$borderClass} focus:outline-none focus:ring-2 transition-[border-color,box-shadow] duration-150 disabled:opacity-60 disabled:cursor-not-allowed",
            ]) }}
        >
            {{ $slot }}
        </select>

        <span class="pointer-events-none absolute right-3 inset-y-0 flex items-center text-up-text-muted" aria-hidden="true">
            <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                <path stroke-linecap="round" stroke-linejoin="round" d="M19 9l-7 7-7-7" />
            </svg>
        </span>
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
