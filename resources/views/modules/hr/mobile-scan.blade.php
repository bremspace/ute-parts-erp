<div class="min-h-[100dvh] flex flex-col justify-between space-y-4 py-2" x-data="{
    showPassword: false,
    playChime() {
        try {
            if (navigator.vibrate) navigator.vibrate([100, 50, 100]);
            const ctx = new (window.AudioContext || window.webkitAudioContext)();
            const osc = ctx.createOscillator();
            const gain = ctx.createGain();
            osc.connect(gain);
            gain.connect(ctx.destination);
            osc.frequency.setValueAtTime(880, ctx.currentTime);
            gain.gain.setValueAtTime(0.2, ctx.currentTime);
            gain.gain.exponentialRampToValueAtTime(0.001, ctx.currentTime + 0.4);
            osc.start();
            osc.stop(ctx.currentTime + 0.4);
        } catch(e) {}
    }
}" x-init="
    $wire.on('absensi-success', () => { playChime(); });
">
    <div class="space-y-4">
        {{-- Header --}}
        <div class="text-center pt-2 pb-1">
            <div class="inline-flex items-center justify-center w-12 h-12 rounded-2xl bg-up-primary/15 text-up-primary mb-2 border border-up-primary/30" aria-hidden="true">
                <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="1.75">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M9 12l2 2 4-4m5.618-4.016A11.955 11.955 0 0112 2.944a11.955 11.955 0 01-8.618 3.04A12.02 12.02 0 003 9c0 5.591 3.824 10.29 9 11.622 5.176-1.332 9-6.03 9-11.622 0-1.042-.133-2.052-.382-3.016z" />
                </svg>
            </div>
            <h1 class="text-xl font-bold text-white tracking-tight">{{ config('app.name', 'Bremspace') }} Absensi</h1>
            <p class="text-xs text-slate-400">Verifikasi Presensi Toko Mandiri</p>
        </div>

        {{-- Status Akun Logged In --}}
        @if ($isLoggedIn && $karyawan)
            <div class="px-3.5 py-2.5 rounded-xl bg-slate-900 border border-slate-700/80 flex items-center justify-between gap-3 text-xs">
                <div class="flex items-center gap-2 min-w-0">
                    <span class="w-2 h-2 rounded-full bg-emerald-500 shrink-0" aria-hidden="true"></span>
                    <span class="text-slate-200 truncate">
                        Akun: <strong class="text-white">{{ $karyawan->nama }}</strong>
                        <span class="text-xs text-slate-400 font-mono">({{ $karyawan->nik ?? '-' }})</span>
                    </span>
                </div>
                <button
                    type="button"
                    wire:click="logout"
                    class="min-h-[36px] px-2.5 text-xs font-semibold text-rose-400 hover:text-rose-300 transition-colors cursor-pointer shrink-0">
                    Keluar
                </button>
            </div>
        @endif

        {{-- Alert Error --}}
        @if ($errorMessage)
            <div class="p-4 rounded-2xl bg-rose-950/70 border border-rose-500/40 text-rose-200 text-sm flex items-start gap-3">
                <svg class="w-5 h-5 text-rose-400 shrink-0 mt-0.5" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="1.75" aria-hidden="true">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z" />
                </svg>
                <div class="flex-1 min-w-0">
                    <p class="font-semibold text-white">Perhatian</p>
                    <p class="text-xs mt-0.5 text-rose-200">{{ $errorMessage }}</p>
                    @if ($isLoggedIn)
                        <p class="mt-2 text-xs text-slate-300">
                            Silakan arahkan kamera HP ke QR Code terbaru di monitor kasir.
                        </p>
                    @endif
                </div>
            </div>
        @endif

        {{-- Result Card (Presensi Berhasil) --}}
        @if ($result)
            @php
                $isCheckin = ($result['action'] ?? '') === 'checkin';
                $bgColor = $isCheckin ? 'bg-emerald-950/80 border-emerald-500/50 text-emerald-100' : 'bg-cyan-950/80 border-cyan-500/50 text-cyan-100';
                $badgeBg = $isCheckin ? 'bg-emerald-500 text-slate-950' : 'bg-cyan-400 text-slate-950';
            @endphp
            <div class="p-6 rounded-2xl border {{ $bgColor }} text-center shadow-xl">
                <div class="w-16 h-16 rounded-full mx-auto flex items-center justify-center mb-3 {{ $badgeBg }}" aria-hidden="true">
                    @if ($isCheckin)
                        <svg class="w-8 h-8" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="2.5">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M5 13l4 4L19 7" />
                        </svg>
                    @else
                        <svg class="w-8 h-8" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="2.5">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M17 16l4-4m0 0l-4-4m4 4H7m6 4v1a3 3 0 01-3 3H6a3 3 0 01-3-3V7a3 3 0 013-3h4a3 3 0 013 3v1" />
                        </svg>
                    @endif
                </div>

                <span class="inline-block px-3 py-1 rounded-full text-xs font-bold uppercase tracking-wider {{ $badgeBg }} mb-2">
                    {{ $isCheckin ? 'CHECK-IN SUKSES' : 'CHECK-OUT SUKSES' }}
                </span>

                <h2 class="text-xl font-bold text-white mt-1">{{ $result['karyawan']['nama'] ?? 'Karyawan' }}</h2>
                <p class="text-xs text-slate-300 font-mono mt-0.5">
                    NIK: {{ $result['karyawan']['nik'] ?? '-' }} &bull; {{ ucfirst($result['karyawan']['jabatan'] ?? 'Staff') }}
                </p>

                <div class="mt-4 p-3.5 rounded-xl bg-slate-950/70 border border-slate-700/80 text-left text-xs space-y-1.5">
                    <div class="flex justify-between gap-2">
                        <span class="text-slate-400">Jam Presensi:</span>
                        <span class="font-mono font-bold text-white tabular-nums">
                            {{ $isCheckin ? ($result['jam_masuk'] ?? now()->format('H:i:s')) : ($result['jam_keluar'] ?? now()->format('H:i:s')) }}
                        </span>
                    </div>
                    <div class="flex justify-between gap-2">
                        <span class="text-slate-400">Status Kehadiran:</span>
                        <span class="font-semibold {{ ($result['status'] ?? '') === 'terlambat' ? 'text-amber-400' : 'text-emerald-400' }}">
                            {{ ucfirst($result['status'] ?? 'Hadir') }}
                            @if(!empty($result['menit_terlambat']))
                                ({{ $result['menit_terlambat'] }} mnt)
                            @endif
                        </span>
                    </div>
                    @if(!$isCheckin && !empty($result['durasi_kerja']))
                        <div class="flex justify-between gap-2">
                            <span class="text-slate-400">Total Durasi Kerja:</span>
                            <span class="font-bold text-cyan-300 font-mono tabular-nums">{{ $result['durasi_kerja'] }}</span>
                        </div>
                    @endif
                </div>

                <p class="text-xs text-slate-300 mt-4">
                    Terverifikasi via akun login Anda. Halaman dapat ditutup.
                </p>
            </div>
        @elseif (!$isLoggedIn)
            {{-- Form Login Karyawan (Belum Login) --}}
            <div class="p-5 sm:p-6 rounded-2xl bg-slate-900 border border-slate-700/80 shadow-xl">
                <div class="mb-4 pb-3 border-b border-slate-800">
                    <h2 class="text-sm font-bold text-white flex items-center gap-2">
                        <svg class="w-4 h-4 text-up-primary" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="1.75" aria-hidden="true">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M12 15v2m-6 4h12a2 2 0 002-2v-6a2 2 0 00-2-2H6a2 2 0 00-2 2v6a2 2 0 002 2zm10-10V7a4 4 0 00-8 0v4h8z" />
                        </svg>
                        <span>Masuk ke Akun Karyawan</span>
                    </h2>
                    <p class="text-xs text-slate-400 mt-1">
                        Login sekali di perangkat ini agar setiap scan QR berikutnya langsung otomatis check-in.
                    </p>
                </div>

                <form wire:submit.prevent="loginDanAbsen" class="space-y-4">
                    <div>
                        <label for="login-id" class="block text-xs font-medium text-slate-200 mb-1.5">
                            Email atau NIK Karyawan
                        </label>
                        <input
                            type="text"
                            id="login-id"
                            wire:model="loginIdentifier"
                            autofocus
                            required
                            placeholder="nama@bremspace.id / EMP-0002"
                            class="w-full min-h-[48px] px-4 py-3 rounded-xl bg-slate-800 border border-slate-600 text-white placeholder:text-slate-400 focus:outline-none focus:ring-2 focus:ring-up-primary focus:border-up-primary transition-colors text-base sm:text-sm"
                        />
                    </div>

                    <div>
                        <label for="login-pass" class="block text-xs font-medium text-slate-200 mb-1.5">
                            Kata Sandi
                        </label>
                        <div class="relative">
                            <input
                                :type="showPassword ? 'text' : 'password'"
                                id="login-pass"
                                wire:model="password"
                                required
                                placeholder="Masukkan kata sandi"
                                class="w-full min-h-[48px] px-4 py-3 pr-24 rounded-xl bg-slate-800 border border-slate-600 text-white placeholder:text-slate-400 focus:outline-none focus:ring-2 focus:ring-up-primary focus:border-up-primary transition-colors text-base sm:text-sm"
                            />
                            <button
                                type="button"
                                @click="showPassword = !showPassword"
                                class="absolute right-2 top-1/2 -translate-y-1/2 min-h-[36px] px-2.5 text-slate-300 hover:text-white text-xs font-semibold cursor-pointer">
                                <span x-text="showPassword ? 'Sembunyi' : 'Lihat'"></span>
                            </button>
                        </div>
                    </div>

                    <label for="remember-me" class="flex items-center gap-2.5 pt-1 text-xs text-slate-200 cursor-pointer min-h-[36px]">
                        <input
                            type="checkbox"
                            id="remember-me"
                            wire:model="rememberMe"
                            class="w-4 h-4 rounded text-up-primary bg-slate-800 border-slate-600 focus:ring-up-primary"
                        />
                        <span>Ingat saya di perangkat ini (Auto Check-in)</span>
                    </label>

                    <button
                        type="submit"
                        class="w-full min-h-[48px] py-3 px-4 rounded-xl bg-up-primary hover:opacity-90 text-white font-bold text-sm shadow-lg active:scale-[0.98] transition-opacity flex items-center justify-center gap-2 cursor-pointer">
                        <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="2" aria-hidden="true">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M11 16l-4-4m0 0l4-4m-4 4h14m-5 4v1a3 3 0 01-3 3H6a3 3 0 01-3-3V7a3 3 0 013-3h7a3 3 0 013 3v1" />
                        </svg>
                        <span>Masuk &amp; Check-in Otomatis</span>
                    </button>
                </form>
            </div>
        @endif
    </div>

    {{-- Footer Info --}}
    <div class="text-center text-xs text-slate-400 pt-2 pb-[env(safe-area-inset-bottom)]">
        <p>Sistem Kehadiran &amp; KPI Terintegrasi</p>
        <p class="font-mono mt-0.5">{{ config('app.name', 'Bremspace') }} ERP &bull; Autentikasi Karyawan</p>
    </div>
</div>
