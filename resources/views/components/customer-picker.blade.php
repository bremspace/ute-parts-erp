@props([
    'wireModel' => 'pelangganSearch',
    'selectAction' => 'setPelanggan',
    'searchPlaceholder' => 'Cari pelanggan: nama / no HP...',
    'showAddButton' => true,
    'addAction' => 'openPelangganBaru',
    'results' => collect(),
])

<x-ui.customer-picker
    :wire-model="$wireModel"
    :select-action="$selectAction"
    :search-placeholder="$searchPlaceholder"
    :show-add-button="$showAddButton"
    :add-action="$addAction"
    :results="$results"
    {{ $attributes }}
/>
