@props([
    'status' => 'pending',
    'size' => 'sm',
    'label' => null,
])

<x-ui.badge :status="$status" :size="$size" :label="$label" {{ $attributes }}>{{ $slot }}</x-ui.badge>
