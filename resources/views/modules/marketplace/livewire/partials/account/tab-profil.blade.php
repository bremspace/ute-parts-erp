<div class="space-y-6">
    {{-- Card 1: Profile & Avatar --}}
    <div class="bg-up-bg-surface rounded-3xl border border-up-border p-6 sm:p-8 shadow-sm">
        <div class="border-b border-up-border pb-4 mb-6">
            <h2 class="text-base sm:text-lg font-black text-up-text">Profil Konsumen</h2>
            <p class="text-xs text-up-text-secondary mt-0.5">Kelola informasi identitas akun, username, dan foto profil Anda.</p>
        </div>

        <form wire:submit.prevent="simpanProfil" class="space-y-5">
            {{-- Avatar --}}
            <div>
                <label class="block text-xs font-semibold text-up-text-secondary uppercase tracking-wider mb-2">Foto Profil (Avatar)</label>
                <div class="flex items-center gap-4 flex-wrap sm:flex-nowrap">
                    <div class="relative w-16 h-16 rounded-2xl bg-up-bg-muted border border-up-border overflow-hidden flex items-center justify-center flex-shrink-0">
                        @if($avatarUpload)
                            <img src="{{ $avatarUpload->temporaryUrl() }}" alt="Preview" class="w-full h-full object-cover">
                        @elseif($customer->avatar)
                            <img src="{{ $customer->avatar }}" alt="{{ $customer->nama }}" class="w-full h-full object-cover">
                        @else
                            <div class="w-full h-full bg-gradient-to-tr from-up-primary to-up-accent flex items-center justify-center text-white font-black text-xl">
                                {{ substr($customer->nama, 0, 1) }}
                            </div>
                        @endif
                    </div>

                    <div class="space-y-2 flex-1 min-w-[200px]">
                        <input
                            type="file"
                            wire:model="avatarUpload"
                            accept="image/*"
                            class="text-xs text-up-text-secondary file:mr-3 file:py-2.5 file:px-4 file:rounded-xl file:border-0 file:text-xs file:font-bold file:bg-up-primary/10 file:text-up-primary hover:file:bg-up-primary/20 cursor-pointer min-h-[44px]"
                        >
                        <div class="flex items-center gap-3">
                            <p class="text-[11px] text-up-text-muted">Format JPG/PNG/WebP, maksimal 2MB.</p>
                            @if($customer->avatar || $avatarUpload)
                                <button
                                    type="button"
                                    wire:click="hapusAvatar"
                                    wire:confirm="Yakin ingin menghapus foto profil ini?"
                                    class="text-[11px] text-up-red hover:underline font-semibold cursor-pointer min-h-[44px] inline-flex items-center"
                                >
                                    Hapus Foto
                                </button>
                            @endif
                        </div>
                        @error('avatarUpload') <p class="text-xs text-up-red font-medium">{{ $message }}</p> @enderror
                    </div>
                </div>
            </div>

            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                <div>
                    <label for="nama" class="block text-xs font-semibold text-up-text-secondary mb-1.5">Nama Lengkap</label>
                    <input
                        type="text"
                        id="nama"
                        wire:model="nama"
                        required
                        class="w-full px-4 py-2.5 min-h-[44px] rounded-xl bg-up-bg-muted border border-up-border focus:border-up-primary focus:ring-2 focus:ring-up-primary/20 outline-none text-base sm:text-sm font-medium text-up-text"
                    />
                    @error('nama') <p class="text-xs text-up-red font-medium mt-1">{{ $message }}</p> @enderror
                </div>

                <div>
                    <div class="flex items-center justify-between mb-1.5">
                        <label for="username" class="block text-xs font-semibold text-up-text-secondary">Username (Opsional)</label>
                        <span class="text-[11px] text-up-text-muted font-mono">Bisa digunakan untuk login</span>
                    </div>
                    <div class="relative">
                        <span class="absolute inset-y-0 left-0 pl-3.5 flex items-center pointer-events-none text-up-text-muted font-mono text-sm">@</span>
                        <input
                            type="text"
                            id="username"
                            wire:model="username"
                            placeholder="budi_parts"
                            class="w-full pl-8 pr-4 py-2.5 min-h-[44px] rounded-xl bg-up-bg-muted border border-up-border focus:border-up-primary focus:ring-2 focus:ring-up-primary/20 outline-none text-base sm:text-sm font-medium text-up-text placeholder:text-up-text-muted font-mono"
                        />
                    </div>
                    @error('username') <p class="text-xs text-up-red font-medium mt-1">{{ $message }}</p> @enderror
                </div>

                <div>
                    <div class="flex items-center justify-between mb-1.5">
                        <label for="telepon" class="block text-xs font-semibold text-up-text-secondary">Nomor WhatsApp / HP</label>
                        <span class="text-[11px] text-up-text-muted">Dipakai untuk login</span>
                    </div>
                    <input
                        type="text"
                        id="telepon"
                        wire:model="telepon"
                        placeholder="08xx-xxxx-xxxx"
                        class="w-full px-4 py-2.5 min-h-[44px] rounded-xl bg-up-bg-muted border border-up-border focus:border-up-primary focus:ring-2 focus:ring-up-primary/20 outline-none text-base sm:text-sm font-medium text-up-text font-mono"
                    />
                    @error('telepon') <p class="text-xs text-up-red font-medium mt-1">{{ $message }}</p> @enderror
                    <p class="text-[11px] text-up-text-muted mt-1">Nomor ini dipakai sebagai identitas login akun Anda.</p>

                    @if($otpPerubahanTerkirim)
                        <div class="p-3 rounded-xl bg-sky-500/10 border border-sky-500/20 space-y-2">
                            <p class="text-[11px] text-sky-700 dark:text-sky-300">Masukkan kode OTP 6 digit yang dikirim ke nomor baru sebelum menyimpan profil.</p>
                            <div class="flex gap-2">
                                <input type="text" id="otpPerubahan" wire:model="otpPerubahan" inputmode="numeric" maxlength="6" placeholder="123456"
                                       class="flex-1 min-w-0 px-3 py-2.5 rounded-xl bg-ink-50 dark:bg-white/5 border border-ink-200 dark:border-white/10 text-base sm:text-sm font-mono tracking-widest text-center outline-none focus:border-up-primary text-ink-900 dark:text-white" />
                                <button type="button" wire:click="kirimOtpPerubahan" class="px-3 py-2.5 rounded-xl border border-sky-500/30 text-sky-600 dark:text-sky-300 text-[11px] font-bold cursor-pointer whitespace-nowrap">Kirim ulang</button>
                            </div>
                            @error('otpPerubahan') <p class="text-[11px] text-up-red font-medium">{{ $message }}</p> @enderror
                        </div>
                    @else
                        <button type="button" wire:click="kirimOtpPerubahan" class="px-3 py-2 rounded-xl border border-up-primary/25 text-up-primary text-[11px] font-bold cursor-pointer">Kirim OTP ke nomor baru</button>
                    @endif
                </div>

                <div>
                    <label for="email" class="block text-xs font-semibold text-up-text-secondary mb-1.5">Email (Opsional)</label>
                    <input
                        type="email"
                        id="email"
                        wire:model="email"
                        placeholder="budi@contoh.com"
                        class="w-full px-4 py-2.5 min-h-[44px] rounded-xl bg-up-bg-muted border border-up-border focus:border-up-primary focus:ring-2 focus:ring-up-primary/20 outline-none text-base sm:text-sm font-medium text-up-text placeholder:text-up-text-muted"
                    />
                    @error('email') <p class="text-xs text-up-red font-medium mt-1">{{ $message }}</p> @enderror
                </div>

                <div>
                    <label for="tanggalLahir" class="block text-xs font-semibold text-up-text-secondary mb-1.5">Tanggal Lahir (Opsional)</label>
                    <input
                        type="date"
                        id="tanggalLahir"
                        wire:model="tanggalLahir"
                        class="w-full px-4 py-2.5 min-h-[44px] rounded-xl bg-up-bg-muted border border-up-border focus:border-up-primary focus:ring-2 focus:ring-up-primary/20 outline-none text-base sm:text-sm font-medium text-up-text"
                    />
                    @error('tanggalLahir') <p class="text-xs text-up-red font-medium mt-1">{{ $message }}</p> @enderror
                </div>
            </div>

            <div>
                <label for="alamat" class="block text-xs font-semibold text-up-text-secondary mb-1.5">Alamat Lengkap</label>
                <textarea
                    id="alamat"
                    wire:model="alamat"
                    rows="2"
                    placeholder="Nama jalan, nomor rumah, RT/RW, kelurahan, kecamatan, kota..."
                    class="w-full px-4 py-2.5 rounded-xl bg-up-bg-muted border border-up-border focus:border-up-primary focus:ring-2 focus:ring-up-primary/20 outline-none text-base sm:text-sm font-medium text-up-text placeholder:text-up-text-muted"
                ></textarea>
                @error('alamat') <p class="text-xs text-up-red font-medium mt-1">{{ $message }}</p> @enderror
            </div>

            <div>
                <label class="block text-xs font-semibold text-up-text-secondary mb-1.5">Titik Lokasi Rumah / Pengiriman</label>
                @include('partials.location-picker', [
                    'lat' => $latitude,
                    'lng' => $longitude,
                    'wireModelLat' => 'latitude',
                    'wireModelLng' => 'longitude',
                    'height' => 'h-44',
                ])
                @error('latitude') <p class="text-xs text-up-red font-medium mt-1">{{ $message }}</p> @enderror
            </div>

            <div>
                <label for="identitasPassword" class="block text-xs font-semibold text-up-text-secondary mb-1.5">Kata Sandi Saat Ini</label>
                <input
                    type="password"
                    id="identitasPassword"
                    wire:model="identitasPassword"
                    placeholder="Wajib bila mengubah nomor HP / email"
                    class="w-full px-4 py-2.5 min-h-[44px] rounded-xl bg-up-bg-muted border border-up-border focus:border-up-primary focus:ring-2 focus:ring-up-primary/20 outline-none text-base sm:text-sm font-medium text-up-text"
                />
                <p class="text-[11px] text-up-text-muted mt-1">Dipakai untuk verifikasi ulang saat mengganti nomor HP atau email (identitas login).</p>
                @error('identitasPassword') <p class="text-xs text-up-red font-medium mt-1">{{ $message }}</p> @enderror
            </div>

            <div class="flex justify-end pt-2">
                <button
                    type="submit"
                    wire:loading.attr="disabled"
                    class="w-full sm:w-auto px-5 py-2.5 rounded-xl bg-up-primary hover:bg-up-primary-dark text-white font-bold text-xs sm:text-sm shadow-md shadow-up-primary/20 transition-[background-color,transform] duration-150 active:scale-[0.98] min-h-[44px] cursor-pointer flex items-center justify-center gap-2"
                >
                    <span wire:loading.remove wire:target="simpanProfil">Simpan Perubahan Profil</span>
                    <span wire:loading wire:target="simpanProfil">Menyimpan...</span>
                </button>
            </div>
        </form>
    </div>

    {{-- Card 2: Change Password --}}
    <div class="bg-up-bg-surface rounded-3xl border border-up-border p-6 sm:p-8 shadow-sm">
        <div class="border-b border-up-border pb-4 mb-6">
            <h2 class="text-base sm:text-lg font-black text-up-text">Ubah Kata Sandi</h2>
            <p class="text-xs text-up-text-secondary mt-0.5">Pastikan kata sandi Anda kuat untuk mengamankan riwayat transaksi dan poin loyalty.</p>
        </div>

        <form wire:submit.prevent="updatePassword" class="space-y-4 max-w-xl">
            <div>
                <label for="currentPassword" class="block text-xs font-semibold text-up-text-secondary mb-1.5">Kata Sandi Saat Ini</label>
                <input
                    type="password"
                    id="currentPassword"
                    wire:model="currentPassword"
                    required
                    placeholder="••••••••"
                    class="w-full px-4 py-2.5 min-h-[44px] rounded-xl bg-up-bg-muted border border-up-border focus:border-up-primary focus:ring-2 focus:ring-up-primary/20 outline-none text-base sm:text-sm font-medium text-up-text"
                />
                @error('currentPassword') <p class="text-xs text-up-red font-medium mt-1">{{ $message }}</p> @enderror
            </div>

            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                <div>
                    <label for="newPassword" class="block text-xs font-semibold text-up-text-secondary mb-1.5">Kata Sandi Baru</label>
                    <input
                        type="password"
                        id="newPassword"
                        wire:model="newPassword"
                        required
                        placeholder="Minimal 6 karakter"
                        class="w-full px-4 py-2.5 min-h-[44px] rounded-xl bg-up-bg-muted border border-up-border focus:border-up-primary focus:ring-2 focus:ring-up-primary/20 outline-none text-base sm:text-sm font-medium text-up-text"
                    />
                    @error('newPassword') <p class="text-xs text-up-red font-medium mt-1">{{ $message }}</p> @enderror
                </div>

                <div>
                    <label for="newPassword_confirmation" class="block text-xs font-semibold text-up-text-secondary mb-1.5">Konfirmasi Kata Sandi Baru</label>
                    <input
                        type="password"
                        id="newPassword_confirmation"
                        wire:model="newPassword_confirmation"
                        required
                        placeholder="Ulangi kata sandi baru"
                        class="w-full px-4 py-2.5 min-h-[44px] rounded-xl bg-up-bg-muted border border-up-border focus:border-up-primary focus:ring-2 focus:ring-up-primary/20 outline-none text-base sm:text-sm font-medium text-up-text"
                    />
                </div>
            </div>

            <div class="pt-2 flex items-center justify-between flex-wrap gap-3">
                <button
                    type="submit"
                    wire:loading.attr="disabled"
                    class="w-full sm:w-auto px-5 py-2.5 rounded-xl bg-up-primary hover:bg-up-primary-dark text-white font-bold text-xs sm:text-sm shadow-md shadow-up-primary/20 transition-[background-color,transform] duration-150 active:scale-[0.98] min-h-[44px] cursor-pointer flex items-center justify-center gap-2"
                >
                    <span wire:loading.remove wire:target="updatePassword">Perbarui Kata Sandi</span>
                    <span wire:loading wire:target="updatePassword">Memproses...</span>
                </button>

                <p class="text-[11px] text-up-text-muted">Lupa kata sandi saat ini? Hubungi CS Toko untuk verifikasi dan reset akun.</p>
            </div>
        </form>
    </div>
</div>
