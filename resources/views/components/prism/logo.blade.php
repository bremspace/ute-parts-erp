@props([
    'size' => 'md',
    'withText' => true,
    'mode' => 'auto',
    'layout' => 'horizontal',
    'title' => null,
    'subtitle' => null,
    'href' => null,
    'textClass' => '',
    'image' => null,
])

<x-ui.logo
    :size="$size"
    :with-text="$withText"
    :mode="$mode"
    :layout="$layout"
    :title="$title"
    :subtitle="$subtitle"
    :href="$href"
    :text-class="$textClass"
    :image="$image"
    {{ $attributes }}
>{{ $slot }}</x-ui.logo>
