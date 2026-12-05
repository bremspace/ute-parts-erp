<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Lupa Kata Sandi — {{ config('app.name', 'UTEParts') }}</title>
    <link rel="icon" type="image/svg+xml" href="{{ asset('icons/icon.svg') }}">
    <link rel="preconnect" href="https://fonts.bunny.net">
    <link href="https://fonts.bunny.net/css?family=instrument-sans:400,500,600,700" rel="stylesheet" />
    @vite(['resources/css/app.css', 'resources/js/app.js'])
    @livewireStyles
</head>
<body class="bg-[#F8FAFC] text-ink-900 font-sans antialiased min-h-screen flex items-center justify-center p-4">
    <div class="w-full max-w-md">
        <div class="text-center mb-6">
            <x-prism.logo size="lg" layout="vertical" mode="light" title="Atur Ulang Kata Sandi" subtitle="Verifikasi nomor WhatsApp Anda" :href="route('shop')" />
        </div>
        <div class="bg-white rounded-3xl shadow-sm border border-slate-200/80 p-6 sm:p-8">
            @if(session('info'))
                <div class="mb-4 p-3.5 rounded-xl bg-sky-500/10 border border-sky-500/20 text-sky-700 text-xs font-medium">{{ session('info') }}</div>
            @endif
            @if($errors->any())
                <div class="mb-4 p-3.5 rounded-xl bg-up-red/10 border border-up-red/20 text-up-red text-xs font-medium space-y-1">
                    @foreach($errors->all() as $e)<p>{{ $e }}</p>@endforeach
                </div>
            @endif

            @php $pending = session('customer_reset_pending'); @endphp

            @if(is_array($pending) && ! ($pending['verified'] ?? false))
                <p class="mb-3 text-xs text-slate-600">Langkah 2 — Masukkan kode OTP 6 digit yang dikirim ke WhatsApp <strong>{{ $pending['telepon'] ?? '' }}</strong>.</p>
                <form action="{{ route('customer.password.verify') }}" method="POST" class="space-y-3">
                    @csrf
                    <input type="text" name="otp" inputmode="numeric" pattern="[0-9]{6}" maxlength="6" required autofocus placeholder="123456"
                        class="w-full px-4 py-3 rounded-xl bg-ink-50 border border-ink-100 outline-none text-center font-mono tracking-widest text-base" />
                    <button type="submit" class="w-full py-3.5 rounded-xl bg-up-primary text-white font-bold text-sm cursor-pointer">Verifikasi &amp; Kirim Link</button>
                </form>
                <form action="{{ route('customer.password.resend') }}" method="POST" class="mt-3">
                    @csrf
                    <button type="submit" class="w-full py-2.5 rounded-xl border border-slate-200 text-slate-600 text-xs font-semibold cursor-pointer">Kirim Ulang OTP</button>
                </form>
            @else
                <p class="mb-3 text-xs text-slate-600">Langkah 1 — Masukkan nomor WhatsApp yang terdaftar. Kode OTP akan dikirim.</p>
                <form action="{{ route('customer.password.otp') }}" method="POST" class="space-y-3">
                    @csrf
                    <input type="text" name="telepon" value="{{ old('telepon') }}" required autofocus placeholder="08xxxxxxxxxx"
                        class="w-full px-4 py-3 rounded-xl bg-ink-50 border border-ink-100 outline-none text-base" />
                    <button type="submit" class="w-full py-3.5 rounded-xl bg-up-primary text-white font-bold text-sm cursor-pointer">Kirim Kode OTP</button>
                </form>
            @endif

            <p class="text-center text-xs text-slate-500 mt-5">
                <a href="{{ route('customer.login') }}" class="text-up-primary font-bold hover:underline">← Kembali ke masuk akun</a>
            </p>
        </div>
    </div>
    @livewireScripts
</body>
</html>
