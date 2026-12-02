<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, viewport-fit=cover, interactive-widget=resizes-content">
    <title>Aktivasi Akun — {{ config('app.name', 'Bremspace') }}</title>
    <link rel="icon" type="image/svg+xml" href="{{ app(\App\Modules\Crm\Services\KonfigurasiService::class)->getAppFavicon() ?: asset('icons/icon.svg') }}">
    <link rel="alternate icon" href="{{ asset('favicon.ico') }}">
    <link rel="preconnect" href="https://fonts.bunny.net">
    <link href="https://fonts.bunny.net/css?family=plus-jakarta-sans:600,700,800|instrument-sans:400,500,600,700|jetbrains-mono:400,500,600&display=swap" rel="stylesheet" />
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="bg-[#F8FAFC] text-ink-900 font-sans antialiased min-h-screen flex flex-col items-center justify-center p-4 relative overflow-hidden selection:bg-up-primary selection:text-white">
    <div class="w-full max-w-md relative z-10">
        <div class="text-center mb-8 flex justify-center">
            <x-ui.logo size="lg" layout="vertical" mode="light" title="Aktivasi Akun" subtitle="Atur kata sandi akun member Anda" :href="route('shop')" />
        </div>

        <div class="ui-v2 bg-white rounded-2xl shadow-sm border border-slate-200/90 p-6 sm:p-8 relative overflow-hidden">

            <div class="mb-4 pl-3.5 py-2 border-l-2 border-sky-500 bg-sky-500/[0.06] text-sky-800 text-xs leading-relaxed">
                <strong>Bagaimana mendapat kode?</strong> Kode aktivasi 6 digit dibuat oleh CS / kasir toko.
                Tunjukkan nomor HP Anda ke toko (datang langsung atau via WhatsApp) untuk menerima kode.
            </div>

            @if(session('info'))
                <div class="mb-4 pl-3.5 py-2.5 border-l-2 border-emerald-500 bg-emerald-500/[0.06] text-emerald-800 text-xs font-medium">
                    {{ session('info') }}
                </div>
            @endif

            @if(session('error'))
                <div class="mb-4 pl-3.5 py-2.5 border-l-2 border-up-red bg-up-red/[0.06] text-up-red text-xs font-medium">
                    {{ session('error') }}
                </div>
            @endif

            @if($errors->any())
                <div class="mb-5 pl-3.5 py-2.5 border-l-2 border-up-red bg-up-red/[0.06] text-up-red text-xs font-medium">
                    @foreach($errors->all() as $e)
                        <p>{{ $e }}</p>
                    @endforeach
                </div>
            @endif

            <form action="{{ route('customer.activation.post') }}" method="POST" class="space-y-4">
                @csrf
                <div>
                    <label for="telepon" class="block text-xs font-semibold text-ink-700 mb-1.5">Nomor HP / Username</label>
                    <input type="text" id="telepon" name="telepon" value="{{ old('telepon') }}" required autofocus placeholder="08xx atau username"
                        class="ui-input-native w-full min-h-[44px] sm:min-h-[40px] px-4 py-2.5 rounded-xl bg-slate-50 border border-slate-200 focus:border-up-primary focus:ring-2 focus:ring-up-primary/20 outline-none text-base sm:text-sm font-medium text-slate-900" />
                </div>
                <div>
                    <label for="kode" class="block text-xs font-semibold text-ink-700 mb-1.5">Kode Aktivasi (6 digit)</label>
                    <input type="text" id="kode" name="kode" value="{{ old('kode') }}" required maxlength="6" inputmode="numeric" placeholder="••••••"
                        class="ui-input-native w-full min-h-[44px] sm:min-h-[40px] px-4 py-2.5 rounded-xl bg-slate-50 border border-slate-200 focus:border-up-primary focus:ring-2 focus:ring-up-primary/20 outline-none text-base sm:text-sm font-mono tracking-[0.4em] text-center text-slate-900" />
                </div>
                <div>
                    <label for="password" class="block text-xs font-semibold text-ink-700 mb-1.5">Kata Sandi Baru</label>
                    <input type="password" id="password" name="password" required minlength="6" placeholder="Minimal 6 karakter"
                        class="ui-input-native w-full min-h-[44px] sm:min-h-[40px] px-4 py-2.5 rounded-xl bg-slate-50 border border-slate-200 focus:border-up-primary focus:ring-2 focus:ring-up-primary/20 outline-none text-base sm:text-sm font-medium text-slate-900" />
                </div>
                <div>
                    <label for="password_confirmation" class="block text-xs font-semibold text-ink-700 mb-1.5">Ulangi Kata Sandi Baru</label>
                    <input type="password" id="password_confirmation" name="password_confirmation" required minlength="6" placeholder="Minimal 6 karakter"
                        class="ui-input-native w-full min-h-[44px] sm:min-h-[40px] px-4 py-2.5 rounded-xl bg-slate-50 border border-slate-200 focus:border-up-primary focus:ring-2 focus:ring-up-primary/20 outline-none text-base sm:text-sm font-medium text-slate-900" />
                </div>

                <button type="submit" class="w-full py-3 rounded-xl bg-up-primary hover:bg-up-primary-dark text-up-primary-fg font-bold text-sm shadow-sm transition-[transform,background-color] duration-150 cursor-pointer active:scale-[0.98] min-h-[44px]">
                    Aktifkan Akun
                </button>
            </form>

            <p class="text-center text-xs text-ink-500 mt-5">
                Sudah punya kata sandi?
                <a href="{{ route('customer.login') }}" class="text-up-primary font-bold hover:underline inline-block py-2">Masuk di sini</a>
            </p>
            <p class="text-center text-xs text-ink-500 mt-1">
                Belum punya akun?
                <a href="{{ route('customer.register') }}" class="text-up-primary font-bold hover:underline inline-block py-2">Daftar gratis</a>
            </p>
        </div>

        <p class="text-center text-xs text-ink-400 mt-6">
            <a href="{{ route('shop') }}" class="hover:text-up-primary inline-block py-2">← Kembali ke katalog</a>
        </p>
    </div>
</body>
</html>
