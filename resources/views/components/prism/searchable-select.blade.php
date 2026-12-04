@props([
    'model' => null,
    'options' => [],
    'placeholder' => 'Pilih...',
    'searchPlaceholder' => 'Cari...',
    'clearable' => true,
    'class' => '',
    'defaultCollapsed' => null,
    'sortable' => false,
    'sortMode' => 'urutan',
    'sortProperty' => '',
    'groupLabel' => 'Kelompok / Brand',
])

<x-ui.searchable-select
    :model="$model"
    :options="$options"
    :placeholder="$placeholder"
    :search-placeholder="$searchPlaceholder"
    :clearable="$clearable"
    :class="$class"
    :default-collapsed="$defaultCollapsed"
    :sortable="$sortable"
    :sort-mode="$sortMode"
    :sort-property="$sortProperty"
    :group-label="$groupLabel"
    {{ $attributes }}
/>
