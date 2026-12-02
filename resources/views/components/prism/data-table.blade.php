@props([
    'headers' => [],
])

<x-ui.data-table :headers="$headers" {{ $attributes }}>
    @isset($header)
        <x-slot:header>{{ $header }}</x-slot:header>
    @endisset
    @isset($thead)
        <x-slot:thead>{{ $thead }}</x-slot:thead>
    @endisset
    @isset($mobile)
        <x-slot:mobile>{{ $mobile }}</x-slot:mobile>
    @endisset
    @isset($mobileCards)
        <x-slot:mobileCards>{{ $mobileCards }}</x-slot:mobileCards>
    @endisset
    @isset($pagination)
        <x-slot:pagination>{{ $pagination }}</x-slot:pagination>
    @endisset
    {{ $slot }}
</x-ui.data-table>
