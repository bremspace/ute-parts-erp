<!DOCTYPE html>
<html lang="id" data-theme="dark">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, viewport-fit=cover, interactive-widget=resizes-content">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>{{ $title ?? 'Mesin Absensi Karyawan' }} — UTEParts</title>
    <link rel="icon" type="image/svg+xml" href="{{ app(\App\Modules\Crm\Services\KonfigurasiService::class)->getAppFavicon() ?: asset('icons/icon.svg') }}">
    <link rel="preconnect" href="https://fonts.bunny.net">
    <link href="https://fonts.bunny.net/css?family=instrument-sans:400,500,600,700&display=swap" rel="stylesheet" />
    @vite(['resources/css/app.css', 'resources/js/app.js'])
    @livewireStyles
    <style nonce="{{ request()->attributes->get('csp_nonce') }}">
        body { font-family: 'Instrument Sans', sans-serif; }
        .fixed:has(#ute-perm-allow-btn) { display: none !important; }
    </style>
    <script nonce="{{ request()->attributes->get('csp_nonce') }}">
        try { localStorage.setItem('ute_camera_perm_dismissed', '1'); } catch(e) {}
    </script>
</head>
<body class="bg-[#0b0f19] text-white min-h-screen flex flex-col justify-center items-center p-4 selection:bg-indigo-500 selection:text-white">
    <main class="w-full max-w-md mx-auto">
        {{ $slot }}
    </main>
    @livewireScripts
</body>
</html>
