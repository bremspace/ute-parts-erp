@props([
    'placeholder' => 'Scan Barcode / QR atau ketik nama/SKU (F2)...',
    'model' => null,
    'continuous' => false,
    'title' => 'Scan Barcode / QR Produk',
])

<x-ui.barcode-scan-input
    :placeholder="$placeholder"
    :model="$model"
    :continuous="$continuous"
    :title="$title"
    {{ $attributes }}
>{{ $slot }}</x-ui.barcode-scan-input>
