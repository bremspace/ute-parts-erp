@props([
    'variant' => 'neutral', // neutral, primary, mint, amber, danger, blue, accent, success, warning, info
    'size' => 'sm',         // xs, sm, md
    'dot' => true,
    'pulse' => false,
    'status' => null,
    'label' => null,
])

@php
    // Optional semantic status normalization (supports forwarded <x-prism.status-pill>)
    $statusMap = [
        'draft' => ['variant' => 'neutral', 'label' => 'Draft'],
        'pending' => ['variant' => 'amber', 'label' => 'Pending'],
        'menunggu_approval' => ['variant' => 'amber', 'label' => 'Menunggu Approval'],
        'antrian' => ['variant' => 'amber', 'label' => 'Antrian'],
        'diproses' => ['variant' => 'blue', 'label' => 'Diproses'],
        'in_progress' => ['variant' => 'blue', 'label' => 'Dikerjakan'],
        'dikerjakan' => ['variant' => 'blue', 'label' => 'Dikerjakan'],
        'testing' => ['variant' => 'primary', 'label' => 'Uji Kualitas'],
        'menunggu_part' => ['variant' => 'amber', 'label' => 'Menunggu Part'],
        'waiting_part' => ['variant' => 'amber', 'label' => 'Menunggu Part'],
        'selesai' => ['variant' => 'mint', 'label' => 'Selesai'],
        'completed' => ['variant' => 'mint', 'label' => 'Selesai'],
        'paid' => ['variant' => 'mint', 'label' => 'Lunas'],
        'lunas' => ['variant' => 'mint', 'label' => 'Lunas'],
        'approved' => ['variant' => 'mint', 'label' => 'Disetujui'],
        'active' => ['variant' => 'mint', 'label' => 'Aktif'],
        'aktif' => ['variant' => 'mint', 'label' => 'Aktif'],
        'diambil' => ['variant' => 'neutral', 'label' => 'Diambil'],
        'inactive' => ['variant' => 'neutral', 'label' => 'Nonaktif'],
        'nonaktif' => ['variant' => 'neutral', 'label' => 'Nonaktif'],
        'unpaid' => ['variant' => 'amber', 'label' => 'Belum Lunas'],
        'belum_lunas' => ['variant' => 'amber', 'label' => 'Belum Lunas'],
        'cancelled' => ['variant' => 'danger', 'label' => 'Dibatalkan'],
        'dibatalkan' => ['variant' => 'danger', 'label' => 'Dibatalkan'],
        'batal' => ['variant' => 'danger', 'label' => 'Dibatalkan'],
        'rejected' => ['variant' => 'danger', 'label' => 'Ditolak'],
        'blocked' => ['variant' => 'danger', 'label' => 'Diblokir'],
        'overdue' => ['variant' => 'danger', 'label' => 'Terlambat'],
    ];

    $resolvedVariant = $variant;
    $resolvedLabel = $label;

    if ($status !== null) {
        $key = strtolower((string) $status);
        $mapped = $statusMap[$key] ?? ['variant' => 'neutral', 'label' => ucfirst(str_replace('_', ' ', (string) $status))];
        $resolvedVariant = $variant !== 'neutral' ? $variant : $mapped['variant'];
        $resolvedLabel ??= $mapped['label'];
    }

    // Alias mapping for semantic variants
    $variantAliases = [
        'success' => 'mint',
        'warning' => 'amber',
        'info' => 'blue',
        'purple' => 'primary',
    ];
    $resolvedVariant = $variantAliases[$resolvedVariant] ?? $resolvedVariant;

    $variants = [
        'neutral' => 'bg-up-bg-muted text-up-text-secondary border-up-border',
        'primary' => 'bg-up-primary/12 text-up-primary border-up-primary/25',
        'accent' => 'bg-up-accent/12 text-up-accent border-up-accent/25',
        'mint' => 'bg-emerald-500/12 text-emerald-700 dark:text-emerald-400 border-emerald-500/25',
        'amber' => 'bg-amber-500/12 text-amber-700 dark:text-amber-400 border-amber-500/25',
        'danger' => 'bg-red-500/12 text-red-700 dark:text-red-400 border-red-500/25',
        'blue' => 'bg-sky-500/12 text-sky-700 dark:text-sky-400 border-sky-500/25',
    ];

    $dotColors = [
        'neutral' => 'bg-up-text-muted',
        'primary' => 'bg-up-primary',
        'accent' => 'bg-up-accent',
        'mint' => 'bg-emerald-500',
        'amber' => 'bg-amber-500',
        'danger' => 'bg-red-500',
        'blue' => 'bg-sky-500',
    ];

    $sizes = [
        'xs' => 'px-2 py-0.5 text-[11px] leading-tight gap-1',
        'sm' => 'px-2.5 py-0.5 text-xs leading-tight gap-1.5',
        'md' => 'px-3 py-1 text-xs font-semibold leading-tight gap-1.5',
    ];

    $vClass = $variants[$resolvedVariant] ?? $variants['neutral'];
    $dClass = $dotColors[$resolvedVariant] ?? $dotColors['neutral'];
    $sClass = $sizes[$size] ?? $sizes['sm'];
@endphp

<span {{ $attributes->merge([
    'class' => "ui-v2 inline-flex items-center font-medium rounded-full border whitespace-nowrap {$sClass} {$vClass}",
]) }}>
    @if($dot)
        <span class="w-1.5 h-1.5 rounded-full shrink-0 {{ $dClass }}" aria-hidden="true"></span>
    @endif
    <span>{{ $slot->isNotEmpty() ? $slot : ($resolvedLabel ?? '') }}</span>
</span>
