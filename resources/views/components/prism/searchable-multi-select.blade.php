@props([
    'model' => null,
    'options' => [],
    'placeholder' => 'Cari & pilih...',
])

<x-ui.searchable-multi-select :model="$model" :options="$options" :placeholder="$placeholder" {{ $attributes }} />
