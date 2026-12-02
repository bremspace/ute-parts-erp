@props([
    'compact' => false,
    'detailUrl' => '',
])

<x-ui.sync-badge :compact="$compact" :detail-url="$detailUrl" {{ $attributes }} />
