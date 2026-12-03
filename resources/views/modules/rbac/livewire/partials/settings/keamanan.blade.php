{{-- Tab: Keamanan Akun & 2FA --}}
<div class="space-y-6">
    <x-ui.card title="Pusat Keamanan Akun &amp; Sesi Perangkat" subtitle="Kelola proteksi autentikasi dua faktor (2FA) dan kontrol akses perangkat login aktif.">
    </x-ui.card>

    <div class="grid grid-cols-1 md:grid-cols-2 gap-5">
        <x-ui.card class="flex flex-col justify-between">
            <div class="space-y-3">
                <div class="flex items-center justify-between">
                    <div class="w-10 h-10 rounded-xl bg-indigo-500/10 text-indigo-600 dark:text-indigo-400 flex items-center justify-center border border-indigo-500/20">
                        <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 15v2m-6 4h12a2 2 0 002-2v-6a2 2 0 00-2-2H6a2 2 0 00-2 2v6a2 2 0 002 2zm10-10V7a4 4 0 00-8 0v4h8z"/></svg>
                    </div>
                    <x-ui.badge :variant="auth()->user()?->hasEnabledTwoFactor() ? 'success' : 'warning'">
                        {{ auth()->user()?->hasEnabledTwoFactor() ? '2FA Aktif' : 'Belum Aktif' }}
                    </x-ui.badge>
                </div>
                <div>
                    <h3 class="text-sm font-bold text-slate-900 dark:text-white">Verifikasi Dua Faktor (2FA)</h3>
                    <p class="text-xs text-slate-500 dark:text-slate-400 mt-1 leading-relaxed">
                        Amankan akun dari akses yang tidak sah menggunakan kode dinamis 6-digit dari aplikasi Google Authenticator atau Authy saat login.
                    </p>
                </div>
            </div>

            <div class="pt-3 mt-4 border-t border-slate-200 dark:border-slate-800 flex items-center justify-between gap-3">
                <span class="text-xs text-slate-500 dark:text-slate-400">Status perlindungan akun Anda</span>
                <a href="{{ route('two-factor.setup') }}" wire:navigate class="px-4 py-2 rounded-lg bg-indigo-600 hover:bg-indigo-700 text-white font-bold text-xs transition-colors min-h-[38px] inline-flex items-center gap-1.5 cursor-pointer">
                    <span>Konfigurasi 2FA</span>
                    <span aria-hidden="true">&rarr;</span>
                </a>
            </div>
        </x-ui.card>

        <x-ui.card class="flex flex-col justify-between">
            <div class="space-y-3">
                <div class="flex items-center justify-between">
                    <div class="w-10 h-10 rounded-xl bg-sky-500/10 text-sky-600 dark:text-sky-400 flex items-center justify-center border border-sky-500/20">
                        <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9.75 17L9 20l-1 1h8l-1-1-.75-3M3 13h18M5 17h14a2 2 0 002-2V5a2 2 0 00-2-2H5a2 2 0 00-2 2v10a2 2 0 002 2z"/></svg>
                    </div>
                    <x-ui.badge variant="default">Monitoring Sesi</x-ui.badge>
                </div>
                <div>
                    <h3 class="text-sm font-bold text-slate-900 dark:text-white">Sesi Perangkat &amp; Browser</h3>
                    <p class="text-xs text-slate-500 dark:text-slate-400 mt-1 leading-relaxed">
                        Pantau riwayat perangkat, browser, lokasi IP yang sedang aktif, dan cabut izin (revoke) sesi perangkat lain dari jarak jauh.
                    </p>
                </div>
            </div>

            <div class="pt-3 mt-4 border-t border-slate-200 dark:border-slate-800 flex items-center justify-between gap-3">
                <span class="text-xs text-slate-500 dark:text-slate-400">Kontrol sesi aktif pengguna</span>
                @can('kelola-sesi')
                    <a href="{{ route('keamanan.sesi') }}" wire:navigate class="px-4 py-2 rounded-lg bg-slate-100 dark:bg-slate-800 hover:bg-slate-200 dark:hover:bg-slate-700 text-slate-900 dark:text-white font-bold text-xs transition-colors min-h-[38px] inline-flex items-center gap-1.5 cursor-pointer">
                        <span>Kelola Sesi</span>
                        <span aria-hidden="true">&rarr;</span>
                    </a>
                @else
                    <span class="text-xs text-slate-400 italic">Memerlukan hak akses kelola-sesi</span>
                @endcan
            </div>
        </x-ui.card>
    </div>
</div>
