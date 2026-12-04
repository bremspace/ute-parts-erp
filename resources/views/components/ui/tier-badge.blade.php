@props([
    'tier' => 'Retail', // Silver, Gold, Platinum, Reseller, Retail
])

@php
    $normalized = strtolower(trim((string) $tier));
    $styles = match (true) {
        str_contains($normalized, 'platinum') => 'bg-sky-500/12 text-sky-700 dark:text-sky-300 border-sky-500/25',
        str_contains($normalized, 'gold') => 'bg-amber-500/12 text-amber-700 dark:text-amber-300 border-amber-500/25',
        str_contains($normalized, 'silver') => 'bg-slate-500/12 text-slate-700 dark:text-slate-300 border-slate-500/25',
        str_contains($normalized, 'reseller') => 'bg-up-accent/12 text-up-accent border-up-accent/25',
        default => 'bg-up-bg-muted text-up-text-secondary border-up-border',
    };
@endphp

<span {{ $attributes->merge([
    'class' => "ui-v2 inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-semibold border whitespace-nowrap {$styles}",
]) }}>
    {{ $tier }}
</span>
