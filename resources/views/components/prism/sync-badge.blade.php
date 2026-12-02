@props([
    'compact' => false,
    'detailUrl' => '',
    'iconOnly' => false,
])

<x-ui.sync-badge :compact="$compact" :detail-url="$detailUrl" :icon-only="$iconOnly" {{ $attributes }} />
