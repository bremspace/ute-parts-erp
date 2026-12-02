@props([
    'variant' => 'primary',
    'size' => 'md',
    'type' => 'button',
    'disabled' => false,
    'target' => null,
])

<x-ui.button :variant="$variant" :size="$size" :type="$type" :disabled="$disabled" :target="$target" {{ $attributes }}>
    {{ $slot }}
</x-ui.button>
