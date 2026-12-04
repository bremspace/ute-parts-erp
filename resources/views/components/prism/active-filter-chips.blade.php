@props([
    'chips' => [],
    'resetAction' => 'resetSingleFilter',
    'resetAllAction' => 'resetAllFilters',
    'labelPrefix' => 'Filter Aktif:',
])

<x-ui.active-filter-chips :chips="$chips" :reset-action="$resetAction" :reset-all-action="$resetAllAction" :label-prefix="$labelPrefix" {{ $attributes }} />
