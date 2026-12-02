@props([
    'stok' => 0,
    'min' => 5,
])

@php
    $qty = (int) $stok;
    $minQty = max(1, (int) $min);
    $percent = min(100, max(0, (int) round(($qty / ($minQty * 3)) * 100)));

    if ($qty <= 0) {
        $barClass = 'bg-up-red';
        $textClass = 'text-up-red';
        $label = 'Habis';
    } elseif ($qty <= $minQty) {
        $barClass = 'bg-up-amber';
        $textClass = 'text-amber-600 dark:text-amber-400';
        $label = 'Menipis';
    } else {
        $barClass = 'bg-up-mint';
        $textClass = 'text-emerald-600 dark:text-emerald-400';
        $label = 'Aman';
    }
@endphp

<div {{ $attributes->merge(['class' => 'ui-v2 flex items-center gap-2.5 min-w-[100px]']) }}>
    <div class="flex-1 min-w-[52px]">
        <div class="w-full h-1.5 rounded-full bg-up-bg-muted overflow-hidden">
            <div class="h-full rounded-full {{ $barClass }}" style="width: {{ $qty > 0 ? max(8, $percent) : 0 }}%"></div>
        </div>
        <span class="block text-[11px] uppercase tracking-wider font-semibold mt-1 {{ $textClass }}">
            {{ $label }}
        </span>
    </div>
    <span class="text-sm font-semibold font-mono tabular-nums text-up-text">
        {{ $qty }}
    </span>
</div>
