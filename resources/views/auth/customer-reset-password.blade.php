<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Buat Kata Sandi Baru — {{ config('app.name', 'UTEParts') }}</title>
    <link rel="icon" type="image/svg+xml" href="{{ asset('icons/icon.svg') }}">
    <link rel="preconnect" href="https://fonts.bunny.net">
    <link href="https://fonts.bunny.net/css?family=instrument-sans:400,500,600,700" rel="stylesheet" />
    @vite(['resources/css/app.css', 'resources/js/app.js'])
    @livewireStyles
</head>
<body class="bg-[#F8FAFC] text-ink-900 font-sans antialiased min-h-screen flex items-center justify-center p-4">
    <div class="w-full max-w-md">
        <div class="text-center mb-6">
            <x-prism.logo size="lg" layout="vertical" mode="light" title="Kata Sandi Baru" subtitle="Link unik sekali pakai" :href="route('shop')" />
        </div>
        <div class="bg-white rounded-3xl shadow-sm border border-slate-200/80 p-6 sm:p-8">
            @if($errors->any())
                <div class="mb-4 p-3.5 rounded-xl bg-up-red/10 border border-up-red/20 text-up-red text-xs font-medium space-y-1">
                    @foreach($errors->all() as $e)<p>{{ $e }}</p>@endforeach
                </div>
            @endif

            <form action="{{ route('customer.password.reset.post') }}" method="POST" class="space-y-3">
                @csrf
                <input type="hidden" name="token" value="{{ $token }}" />
                <div>
                    <label class="block text-xs font-semibold text-ink-700 mb-1.5">Kata Sandi Baru</label>
                    <input type="password" name="password" required minlength="8" autofocus placeholder="Minimal 8 karakter"
                        class="w-full px-4 py-3 rounded-xl bg-ink-50 border border-ink-100 outline-none text-base" />
                </div>
                <div>
                    <label class="block text-xs font-semibold text-ink-700 mb-1.5">Ulangi Kata Sandi</label>
                    <input type="password" name="password_confirmation" required minlength="8" placeholder="Sama seperti di atas"
                        class="w-full px-4 py-3 rounded-xl bg-ink-50 border border-ink-100 outline-none text-base" />
                </div>
                <button type="submit" class="w-full py-3.5 rounded-xl bg-up-primary text-white font-bold text-sm cursor-pointer">Simpan Kata Sandi Baru</button>
            </form>

            <p class="text-center text-xs text-slate-500 mt-5">
                <a href="{{ route('customer.password.request') }}" class="text-up-primary font-bold hover:underline">Minta link baru</a>
            </p>
        </div>
    </div>
    @livewireScripts
</body>
</html>
