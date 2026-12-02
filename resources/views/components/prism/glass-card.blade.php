@props([
    'title' => null,
    'subtitle' => null,
    'hover' => false,
    'circuit' => false,
    'padding' => 'p-4 sm:p-5',
])

<x-ui.card :title="$title" :subtitle="$subtitle" :hover="$hover" :circuit="$circuit" :padding="$padding" {{ $attributes }}>
    @isset($header)
        <x-slot:header>{{ $header }}</x-slot:header>
    @endisset
    @isset($action)
        <x-slot:action>{{ $action }}</x-slot:action>
    @endisset
    @isset($footer)
        <x-slot:footer>{{ $footer }}</x-slot:footer>
    @endisset
    {{ $slot }}
</x-ui.card>
