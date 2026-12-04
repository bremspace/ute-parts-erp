@props(['stok' => 0, 'min' => 5])

<x-ui.stock-gauge :stok="$stok" :min="$min" {{ $attributes }} />
