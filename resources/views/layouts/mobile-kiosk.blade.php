<!DOCTYPE html>
<html lang="id" class="scroll-smooth">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, viewport-fit=cover, interactive-widget=resizes-content">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>{{ $title ?? 'Mesin Absensi Karyawan' }} — Bremspace</title>
    <link rel="preconnect" href="https://fonts.bunny.net">
    <link href="https://fonts.bunny.net/css?family=plus-jakarta-sans:600,700,800|instrument-sans:400,500,600,700|jetbrains-mono:400,500,600&display=swap" rel="stylesheet" />
    @vite(['resources/css/app.css', 'resources/js/app.js'])
    @livewireStyles
</head>
<body class="ui-v2 font-sans antialiased bg-up-bg text-up-text selection:bg-up-primary/30 selection:text-up-text min-h-[100dvh] flex flex-col">
    <script>
        (function() {
            const saved = localStorage.getItem('up-theme');
            if (saved !== 'light') document.documentElement.classList.add('dark');
        })();
    </script>

    {{ $slot }}

    @livewireScripts
    @stack('scripts')
</body>
</html>
