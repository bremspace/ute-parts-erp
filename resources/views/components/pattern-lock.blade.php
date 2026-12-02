@props([
    'wireModel' => 'kunci_terenkripsi',
    'dark' => true,
])

<x-ui.pattern-lock :wire-model="$wireModel" :dark="$dark" {{ $attributes }} />
