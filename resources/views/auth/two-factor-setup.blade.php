{{-- [F1-3] Setup 2FA — konten slot untuk layouts.backoffice (desktop-first backoffice) --}}
<div class="ui-v2 max-w-3xl mx-auto space-y-6" x-data="twoFactorSetup()">
    @if(session('message'))
        <div class="pl-3.5 py-2.5 border-l-2 border-emerald-500 bg-emerald-500/[0.08] text-up-mint text-sm font-medium" role="status">
            {{ session('message') }}
        </div>
    @endif

    @if($errors->any())
        <div class="pl-3.5 py-2.5 border-l-2 border-up-red bg-up-red/[0.08] text-up-red text-sm font-medium">
            {{ $errors->first() }}
        </div>
    @endif

    {{-- Status --}}
    <x-ui.card title="Status Keamanan" :subtitle="$required ? 'Role Anda wajib mengaktifkan 2FA (G-03).' : 'Aktifkan 2FA untuk perlindungan ekstra akun backoffice.'">
        <div class="flex items-center justify-between gap-4 flex-wrap">
            <div class="flex items-center gap-3">
                @if($enabled)
                    <x-ui.badge status="aktif" />
                    <span class="text-sm text-up-text-secondary">
                        Aktif sejak {{ $user->two_factor_confirmed_at?->format('d/m/Y H:i') ?? '-' }}
                    </span>
                @else
                    <x-ui.badge status="pending" />
                    <span class="text-sm text-up-text-secondary">Belum aktif — masuk tetap dilanjutkan tanpa kode (MVP tanpa lock-out).</span>
                @endif
            </div>
            <span class="text-xs text-up-text-muted tabular-nums">
                Backup code tersisa: <strong class="text-up-text">{{ $remainingBackupCodes }}</strong>/8
            </span>
        </div>
    </x-ui.card>

    {{-- Backup codes — hanya sekali --}}
    @if(!empty($backupCodes))
        <x-ui.card title="Backup Code (tampil sekali)" subtitle="Simpan di tempat aman. Setiap code hanya bisa dipakai satu kali.">
            <div class="grid grid-cols-2 sm:grid-cols-4 gap-2 mb-4">
                @foreach($backupCodes as $code)
                    <div class="px-3 py-2 rounded-lg bg-up-bg-elevated border border-up-border font-mono text-sm text-up-mint text-center tracking-wider select-all">
                        {{ $code }}
                    </div>
                @endforeach
            </div>
            <button type="button" class="text-xs font-medium text-up-primary hover:underline cursor-pointer" onclick="navigator.clipboard && navigator.clipboard.writeText({{ json_encode($backupCodes) }}); showToast('Backup code disalin', 'success')">
                Salin semua ke clipboard
            </button>
        </x-ui.card>
    @endif

    {{-- Setup / konfirmasi (belum aktif) --}}
    @if(! $enabled)
        <x-ui.card title="Langkah 1 — Masukkan Secret ke Aplikasi" subtitle="Salin manual ke Google Authenticator, Authy, atau 2FA Manager.">
            <div class="space-y-4">
                <div>
                    <label class="block text-xs font-medium text-up-text-secondary mb-1.5">Secret Key (manual entry)</label>
                    <div class="flex gap-2">
                        <input
                            type="text"
                            readonly
                            value="{{ $secret }}"
                            class="ui-input-native flex-1 min-h-[44px] sm:min-h-[40px] px-4 py-2.5 rounded-xl bg-up-bg-input text-up-text border border-up-border text-base sm:text-sm font-mono tracking-wider select-all"
                            onclick="this.select()"
                        />
                        <x-ui.button type="button" variant="ghost" size="md" onclick="navigator.clipboard && navigator.clipboard.writeText({{ json_encode($secret) }}); showToast('Secret disalin', 'success')">
                            Salin
                        </x-ui.button>
                    </div>
                </div>

                <div>
                    <label class="block text-xs font-medium text-up-text-secondary mb-1.5">otpauth URL (alternatif manual)</label>
                    <textarea
                        readonly
                        rows="2"
                        class="ui-input-native w-full px-4 py-2.5 rounded-xl bg-up-bg-input text-up-text border border-up-border text-sm font-mono break-all"
                        onclick="this.select()"
                    >{{ $otpauthUrl }}</textarea>
                </div>

                <p class="text-[11px] text-up-text-muted">
                    QR code opsional di luar MVP — gunakan secret/URL di atas untuk input manual.
                </p>
            </div>
        </x-ui.card>

        <x-ui.card title="Langkah 2 — Konfirmasi Kode" subtitle="Masukkan kode 6 digit dari aplikasi untuk mengaktifkan.">
            <form action="{{ route('two-factor.enable') }}" method="POST" class="flex flex-col sm:flex-row gap-3 sm:items-end">
                @csrf
                <div class="flex-1">
                    <label for="code" class="block text-xs font-medium text-up-text-secondary mb-1.5">Kode Verifikasi</label>
                    <input
                        type="text"
                        id="code"
                        name="code"
                        required
                        maxlength="6"
                        pattern="[0-9]{6}"
                        inputmode="numeric"
                        autocomplete="one-time-code"
                        placeholder="123456"
                        class="ui-input-native w-full min-h-[44px] sm:min-h-[40px] px-4 py-2.5 rounded-xl bg-up-bg-input text-up-text border border-up-border text-base sm:text-sm text-center tracking-[0.3em] font-mono focus:border-up-primary focus:ring-2 focus:ring-up-primary/20 outline-none"
                        value="{{ old('code') }}"
                    />
                </div>
                <x-ui.button type="submit" variant="primary" size="md">
                    Aktifkan 2FA
                </x-ui.button>
            </form>
        </x-ui.card>
    @else
        {{-- Sudah aktif: regen backup + disable --}}
        <x-ui.card title="Backup Code" subtitle="Buat ulang 8 backup code (yang lama hangus). Butuh password akun.">
            <form action="{{ route('two-factor.backup-codes') }}" method="POST" class="flex flex-col sm:flex-row gap-3 sm:items-end">
                @csrf
                <div class="flex-1">
                    <label for="password_regenerate" class="block text-xs font-medium text-up-text-secondary mb-1.5">Password Saat Ini</label>
                    <input
                        type="password"
                        id="password_regenerate"
                        name="password"
                        required
                        autocomplete="current-password"
                        class="ui-input-native w-full min-h-[44px] sm:min-h-[40px] px-4 py-2.5 rounded-xl bg-up-bg-input text-up-text border border-up-border text-base sm:text-sm focus:border-up-primary focus:ring-2 focus:ring-up-primary/20 outline-none"
                    />
                </div>
                <x-ui.button type="submit" variant="accent" size="md">
                    Buat Ulang Backup Code
                </x-ui.button>
            </form>
        </x-ui.card>

        <x-ui.card title="Nonaktifkan 2FA" subtitle="Kembali ke login hanya dengan password. Butuh password akun.">
            <form action="{{ route('two-factor.disable') }}" method="POST"
                  class="flex flex-col sm:flex-row gap-3 sm:items-end"
                  onsubmit="return confirm('Nonaktifkan verifikasi dua faktor sekarang?')">
                @csrf
                <div class="flex-1">
                    <label for="password_disable" class="block text-xs font-medium text-up-text-secondary mb-1.5">Password Saat Ini</label>
                    <input
                        type="password"
                        id="password_disable"
                        name="password"
                        required
                        autocomplete="current-password"
                        class="ui-input-native w-full min-h-[44px] sm:min-h-[40px] px-4 py-2.5 rounded-xl bg-up-bg-input text-up-text border border-up-border text-base sm:text-sm focus:border-up-primary focus:ring-2 focus:ring-up-primary/20 outline-none"
                    />
                </div>
                <x-ui.button type="submit" variant="danger" size="md">
                    Nonaktifkan 2FA
                </x-ui.button>
            </form>
        </x-ui.card>
    @endif
</div>

<script nonce="{{ request()->attributes->get('csp_nonce') }}">
    function twoFactorSetup() {
        return {};
    }
</script>
