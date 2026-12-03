<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, viewport-fit=cover, interactive-widget=resizes-content">
    <title>Daftar Pelanggan — {{ config('app.name', 'UTEParts') }}</title>
    <link rel="icon" type="image/svg+xml" href="{{ app(\App\Modules\Crm\Services\KonfigurasiService::class)->getAppFavicon() ?: asset('icons/icon.svg') }}">
    <link rel="alternate icon" href="{{ asset('favicon.ico') }}">
    <link rel="preconnect" href="https://fonts.bunny.net">
    <link href="https://fonts.bunny.net/css?family=plus-jakarta-sans:600,700,800|instrument-sans:400,500,600,700|jetbrains-mono:400,500,600&display=swap" rel="stylesheet" />
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="bg-[#F8FAFC] text-ink-900 font-sans antialiased min-h-screen flex flex-col items-center justify-center p-4 relative overflow-hidden selection:bg-up-primary selection:text-white">
    <div class="w-full max-w-md relative z-10">
        <div class="text-center mb-8 flex justify-center">
            <x-ui.logo size="lg" layout="vertical" mode="light" title="Daftar Gratis" subtitle="Verifikasi nomor HP via OTP WhatsApp" :href="route('shop')" />
        </div>

        <div class="ui-v2 bg-white rounded-2xl shadow-sm border border-slate-200/90 p-6 sm:p-8 relative overflow-hidden">

            <div class="mb-4 pl-3.5 py-2 border-l-2 border-amber-500 bg-amber-500/[0.06] text-amber-800 text-xs">
                <strong>Catatan:</strong> Pendaftaran member baru memerlukan verifikasi nomor HP (OTP WhatsApp) dan persetujuan owner sebelum akun aktif.
            </div>

            @if(session('info'))
                <div class="mb-4 pl-3.5 py-2.5 border-l-2 border-sky-500 bg-sky-500/[0.06] text-sky-800 text-xs font-medium">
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

            @php
                $regPending = session('customer_register_pending');
                if (is_array($regPending)
                    && (empty($regPending['expires_at']) || \Illuminate\Support\Carbon::parse($regPending['expires_at'])->isPast())) {
                    $regPending = null;
                }
                $regVerified = is_array($regPending) && ($regPending['verified'] ?? false);
            @endphp

            @if(is_array($regPending) && ! $regVerified)
                {{-- Langkah 2 dari 3: verifikasi OTP --}}
                <form action="{{ route('customer.register.post') }}" method="POST" class="space-y-4">
                    @csrf
                    <div class="mb-2 pl-3.5 py-2 border-l-2 border-sky-500 bg-sky-500/[0.06] text-sky-800 text-xs">
                        Langkah 2 dari 3 — Kode OTP telah dikirim ke WhatsApp <strong>{{ $regPending['telepon'] ?? '' }}</strong>. Masukkan 6 digit kode untuk verifikasi.
                    </div>
                    <div>
                        <label for="otp" class="block text-xs font-semibold text-ink-700 mb-1.5">Kode OTP</label>
                        <input type="text" id="otp" name="otp" inputmode="numeric" pattern="[0-9]{6}" maxlength="6" required autofocus placeholder="123456"
                            class="w-full px-4 py-3 rounded-xl bg-ink-50 border border-ink-100 focus:border-up-primary focus:ring-2 focus:ring-up-primary/20 outline-none text-base sm:text-sm font-mono tracking-widest text-center" />
                    </div>
                    <button type="submit" class="w-full py-3.5 rounded-xl bg-gradient-to-r from-up-primary to-indigo-600 hover:from-up-primary-dark text-white font-bold text-sm shadow-lg shadow-up-primary/20 transition-[transform,background-color] duration-150 cursor-pointer active:scale-[0.97] min-h-[44px]">
                        Verifikasi Nomor WhatsApp
                    </button>
                </form>

                <form action="{{ route('customer.register.post') }}" method="POST" class="mt-3">
                    @csrf
                    <input type="hidden" name="resend" value="1" />
                    <button type="submit" class="w-full py-2.5 rounded-xl border border-ink-200 text-ink-600 text-xs font-semibold hover:bg-ink-50 transition">
                        Kirim Ulang OTP
                    </button>
                </form>
            @elseif($regVerified)
                {{-- Langkah 3 dari 3: data lengkap, nomor sudah terverifikasi --}}
                <form action="{{ route('customer.register.post') }}" method="POST" enctype="multipart/form-data" class="space-y-4">
                    @csrf
                    <input type="hidden" name="stage" value="data" />
                    <div class="mb-2 pl-3.5 py-2 border-l-2 border-emerald-500 bg-emerald-500/[0.06] text-emerald-800 text-xs">
                        Langkah 3 dari 3 — Nomor WhatsApp <strong>{{ $regPending['telepon'] ?? '' }}</strong> sudah terverifikasi. Lengkapi data di bawah untuk membuat akun.
                    </div>
                    <div>
                        <label for="nama" class="block text-xs font-semibold text-ink-700 mb-1.5">Nama Lengkap</label>
                        <input type="text" id="nama" name="nama" value="{{ old('nama') }}" required autofocus placeholder="Nama Anda"
                            class="w-full px-4 py-3 rounded-xl bg-ink-50 border border-ink-100 focus:border-up-primary focus:ring-2 focus:ring-up-primary/20 outline-none text-base sm:text-sm font-medium" />
                    </div>
                    <div>
                        <label for="no_identitas" class="block text-xs font-semibold text-ink-700 mb-1.5">Nomor Identitas (KTP/NIK) <span class="text-ink-400 font-normal">(opsional)</span></label>
                        <input type="text" id="no_identitas" name="no_identitas" value="{{ old('no_identitas') }}" maxlength="32" placeholder="16 digit NIK"
                            class="w-full px-4 py-3 rounded-xl bg-ink-50 border border-ink-100 focus:border-up-primary focus:ring-2 focus:ring-up-primary/20 outline-none text-base sm:text-sm font-mono" />
                    </div>
                    <div>
                        <label for="foto_identitas" class="block text-xs font-semibold text-ink-700 mb-1.5">Foto Identitas <span class="text-ink-400 font-normal">(dari kamera HP, opsional)</span></label>
                        <input type="file" id="foto_identitas" name="foto_identitas" accept="image/*" capture="environment"
                            class="w-full px-4 py-3 rounded-xl bg-ink-50 border border-ink-100 focus:border-up-primary focus:ring-2 focus:ring-up-primary/20 outline-none text-base sm:text-sm" />
                    </div>
                    <div>
                        <label for="password" class="block text-xs font-semibold text-ink-700 mb-1.5">Kata Sandi</label>
                        <input type="password" id="password" name="password" required minlength="8" placeholder="Minimal 8 karakter"
                            class="w-full px-4 py-3 rounded-xl bg-ink-50 border border-ink-100 focus:border-up-primary focus:ring-2 focus:ring-up-primary/20 outline-none text-base sm:text-sm font-medium" />
                    </div>
                    <div>
                        <label for="password_confirmation" class="block text-xs font-semibold text-ink-700 mb-1.5">Ulangi Kata Sandi</label>
                        <input type="password" id="password_confirmation" name="password_confirmation" required minlength="8" placeholder="Sama seperti kata sandi di atas"
                            class="w-full px-4 py-3 rounded-xl bg-ink-50 border border-ink-100 focus:border-up-primary focus:ring-2 focus:ring-up-primary/20 outline-none text-base sm:text-sm font-medium" />
                    </div>
                    <div>
                        <label for="referral_kode" class="block text-xs font-semibold text-ink-700 mb-1.5 flex items-center justify-between">
                            <span>Kode Referral Agen (Opsional)</span>
                            <span class="text-[11px] text-ink-400 font-normal">Dari mitra yang mengundang</span>
                        </label>
                        <input type="text" id="referral_kode" name="referral_kode" value="{{ old('referral_kode', request('ref')) }}" placeholder="Contoh: AGN-XXXXXX"
                            class="w-full px-4 py-3 rounded-xl bg-ink-50 border border-ink-100 focus:border-up-primary focus:ring-2 focus:ring-up-primary/20 outline-none text-base sm:text-sm font-mono uppercase tracking-wider" />
                        <p class="text-[11px] text-ink-400 mt-1">Masukkan kode agen pengundang untuk terhubung ke jaringan mitra.</p>
                    </div>

                    <label class="flex items-start gap-2 text-[11px] text-ink-600 leading-relaxed cursor-pointer">
                        <input type="checkbox" name="konsent" value="1" required class="mt-0.5 rounded border-ink-200 accent-up-primary" />
                        <span>Saya menyetujui <a href="{{ url('/kebijakan-privasi') }}" target="_blank" rel="noopener noreferrer" class="text-up-primary font-semibold hover:underline">Kebijakan Privasi</a> dan pengolahan data yang saya berikan untuk keperluan akun, loyalitas, dan layanan toko.</span>
                    </label>
                    @error('konsent') <p class="text-[11px] font-semibold text-up-red">{{ $message }}</p> @enderror

                    <button type="submit" class="w-full py-3.5 rounded-xl bg-gradient-to-r from-up-primary to-indigo-600 hover:from-up-primary-dark text-white font-bold text-sm shadow-lg shadow-up-primary/20 transition-[transform,background-color] duration-150 cursor-pointer active:scale-[0.97] min-h-[44px]">
                        Selesaikan Pendaftaran
                    </button>
                </form>
            @else
                {{-- Langkah 1 dari 3: nomor WhatsApp --}}
                <form action="{{ route('customer.register.post') }}" method="POST" class="space-y-4">
                    @csrf
                    <div class="mb-2 pl-3.5 py-2 border-l-2 border-sky-500 bg-sky-500/[0.06] text-sky-800 text-xs">
                        Langkah 1 dari 3 — Masukkan nomor WhatsApp aktif. Kode OTP akan dikirim segera.
                    </div>
                    <div>
                        <label for="telepon" class="block text-xs font-semibold text-ink-700 mb-1.5">Nomor HP / WhatsApp</label>
                        <input type="text" id="telepon" name="telepon" value="{{ old('telepon') }}" required autofocus placeholder="08xx-xxxx-xxxx"
                            class="w-full px-4 py-3 rounded-xl bg-ink-50 border border-ink-100 focus:border-up-primary focus:ring-2 focus:ring-up-primary/20 outline-none text-base sm:text-sm font-medium" />
                        <p class="text-[11px] text-ink-400 mt-1">Nomor ini dipakai untuk login & verifikasi akun member.</p>
                    </div>
                    <button type="submit" class="w-full py-3.5 rounded-xl bg-gradient-to-r from-up-primary to-indigo-600 hover:from-up-primary-dark text-white font-bold text-sm shadow-lg shadow-up-primary/20 transition-[transform,background-color] duration-150 cursor-pointer active:scale-[0.97] min-h-[44px]">
                        Kirim Kode OTP
                    </button>
                </form>
            @endif

            <p class="text-center text-xs text-ink-500 mt-5">
                Sudah punya akun?
                <a href="{{ route('customer.login') }}" class="text-up-primary font-bold hover:underline inline-block py-2">Masuk di sini</a>
            </p>
        </div>

        <p class="text-center text-xs text-ink-400 mt-6">
            <a href="{{ route('shop') }}" class="hover:text-up-primary inline-block py-2">← Kembali ke katalog</a>
        </p>
    </div>
</body>
</html>