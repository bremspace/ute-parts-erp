<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}" class="dark">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, viewport-fit=cover, interactive-widget=resizes-content">
    <title>Verifikasi 2FA — {{ config('app.name', 'Bremspace') }}</title>

    <link rel="icon" type="image/svg+xml" href="{{ app(\App\Modules\Crm\Services\KonfigurasiService::class)->getAppFavicon() ?: asset('icons/icon.svg') }}">
    <link rel="alternate icon" href="{{ asset('favicon.ico') }}">

    <link rel="preconnect" href="https://fonts.bunny.net">
    <link href="https://fonts.bunny.net/css?family=plus-jakarta-sans:600,700,800|instrument-sans:400,500,600,700|jetbrains-mono:400,500,600&display=swap" rel="stylesheet" />

    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="bg-[#090D16] text-ink-100 font-sans antialiased min-h-screen flex items-center justify-center p-4 relative overflow-hidden selection:bg-up-primary selection:text-white">
    <div class="w-full max-w-md relative z-10">
        <div class="text-center mb-8 flex justify-center">
            <x-ui.logo size="lg" layout="vertical" mode="dark" title="Verifikasi Dua Faktor" subtitle="Masukkan kode dari aplikasi authenticator Anda" />
        </div>

        <div class="ui-v2 bg-[#0F172A] p-6 sm:p-8 rounded-2xl relative overflow-hidden border border-white/10 shadow-2xl">

            <div class="mb-5 flex items-center gap-2 text-xs text-ink-300">
                <span class="w-2 h-2 rounded-full bg-up-mint shrink-0" aria-hidden="true"></span>
                <span>{{ $email ?? '' }}</span>
            </div>

            @if($errors->any())
                <div class="mb-5 pl-3.5 py-2.5 border-l-2 border-up-red bg-up-red/[0.08] text-rose-300 text-xs font-medium">
                    {{ $errors->first() }}
                </div>
            @endif

            <form action="{{ route('two-factor.challenge.post') }}" method="POST" class="space-y-4">
                @csrf
                <div>
                    <label for="code" class="block text-xs font-medium text-ink-300 mb-1.5">Kode Verifikasi (TOTP) atau Backup Code</label>
                    <input
                        type="text"
                        id="code"
                        name="code"
                        required
                        autofocus
                        autocomplete="one-time-code"
                        inputmode="numeric"
                        maxlength="32"
                        placeholder="123456 atau XXXXX-XXXXX"
                        class="ui-input-native w-full min-h-[44px] sm:min-h-[40px] px-4 py-2.5 rounded-xl bg-up-bg-input text-up-text border border-up-border text-base sm:text-sm text-center tracking-[0.3em] font-mono focus:border-up-primary focus:ring-2 focus:ring-up-primary/20 outline-none"
                        value="{{ old('code') }}"
                    />
                    <p class="text-[11px] text-ink-500 mt-1.5">
                        6 digit dari Google Authenticator / Authy, atau salah satu dari 8 backup code.
                    </p>
                </div>

                <div class="pt-2">
                    <button
                        type="submit"
                        class="w-full py-3.5 px-4 rounded-xl bg-up-primary hover:bg-up-primary-dark text-up-primary-fg font-semibold text-sm shadow-sm transition-[transform,background-color] duration-150 cursor-pointer border border-transparent active:scale-[0.98] min-h-[44px]"
                    >
                        Verifikasi &amp; Masuk
                    </button>
                </div>
            </form>

            <p class="text-center text-xs text-ink-500 mt-6">
                <a href="{{ route('login') }}" class="text-up-primary hover:underline">← Kembali ke login</a>
            </p>
        </div>

        <p class="text-center text-xs text-ink-500 mt-6">
            {{ config('app.name', 'Bremspace') }} ERP &copy; {{ date('Y') }}. Hak Cipta Dilindungi.
        </p>
    </div>
</body>
</html>
