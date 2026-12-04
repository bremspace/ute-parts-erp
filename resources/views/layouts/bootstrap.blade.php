<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}" data-theme="dark" class="dark">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, viewport-fit=cover">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>{{ $title ?? 'Inisialisasi Client — UTEParts' }}</title>
    <script nonce="{{ request()->attributes->get('csp_nonce') }}">
        window.UTE_ZONE = 'backoffice';
        window.UTE_AUTHED = {!! auth()->check() ? 'true' : 'false' !!};
    </script>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
    @livewireStyles
</head>
<body class="min-h-screen bg-[#070A12] text-ink-100 antialiased selection:bg-up-primary selection:text-white">
    <div class="mx-auto w-full max-w-3xl px-4 py-8 sm:py-12">
        {{ $slot }}
    </div>
    @livewireScripts
</body>
</html>
