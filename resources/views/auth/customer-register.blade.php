<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, viewport-fit=cover, interactive-widget=resizes-content">
    <title>Daftar Pelanggan — {{ config('app.name', 'UTEParts') }}</title>
    <link rel="icon" type="image/svg+xml" href="{{ app(\App\Modules\Crm\Services\KonfigurasiService::class)->getAppFavicon() ?: asset('icons/icon.svg') }}">
    <link rel="alternate icon" href="{{ asset('favicon.ico') }}">
    <link rel="preconnect" href="https://fonts.bunny.net">
    <link href="https://fonts.bunny.net/css?family=instrument-sans:400,500,600,700" rel="stylesheet" />
    @vite(['resources/css/app.css', 'resources/js/app.js'])
    @livewireStyles
</head>
<body class="bg-[#F8FAFC] text-ink-900 font-sans antialiased min-h-screen flex flex-col items-center justify-center p-4 relative overflow-hidden selection:bg-up-primary selection:text-white">
    <div class="w-full max-w-md relative z-10">
        <div class="text-center mb-6 flex justify-center">
            <x-prism.logo size="lg" layout="vertical" mode="light" title="Daftar Gratis" subtitle="Verifikasi nomor HP via OTP WhatsApp" :href="route('shop')" />
        </div>

        <div class="bg-white rounded-3xl shadow-sm border border-slate-200/80 p-6 sm:p-8 relative overflow-hidden">
            <div class="circuit-line absolute top-0 left-0 w-full h-[2px]"></div>

            <div class="mb-4 p-3 rounded-xl bg-amber-500/10 border border-amber-500/20 text-amber-700 text-xs">
                <strong>Catatan:</strong> Pendaftaran member memerlukan verifikasi nomor HP (OTP WhatsApp) dan persetujuan owner sebelum akun aktif.
            </div>

            @if(session('info'))
                <div class="mb-4 p-3.5 rounded-xl bg-sky-500/10 border border-sky-500/20 text-sky-700 text-xs font-medium">
                    {{ session('info') }}
                </div>
            @endif

            @if(session('error'))
                <div class="mb-4 p-3.5 rounded-xl bg-up-red/10 border border-up-red/20 text-up-red text-xs font-medium">
                    {{ session('error') }}
                </div>
            @endif

            @if($errors->any())
                <div class="mb-5 p-3.5 rounded-xl bg-up-red/10 border border-up-red/20 text-up-red text-xs font-medium space-y-1">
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
                $showOtp = is_array($regPending) && ! $regVerified;
                $showData = $regVerified;
                $otpSeconds = (is_array($regPending) && ! empty($regPending['expires_at']))
                    ? max(0, \Illuminate\Support\Carbon::parse($regPending['expires_at'])->getTimestamp() - time())
                    : 0;
            @endphp

            @if($showOtp)
                {{-- Langkah 2 dari 3: verifikasi OTP --}}
                <div x-data="{ s: {{ $otpSeconds }} }" x-init="setInterval(() => { if (s > 0) s--; }, 1000)">
                    <div class="mb-3 p-3 rounded-xl bg-sky-500/10 border border-sky-500/20 text-sky-700 text-xs">
                        Langkah 2 dari 3 — Kode OTP dikirim ke WhatsApp <strong>{{ $regPending['telepon'] ?? '' }}</strong>.
                    </div>

                    <div class="mb-4 p-3 rounded-xl bg-slate-50 border border-slate-200 text-xs flex items-center justify-between">
                        <span class="text-slate-500">Kode kedaluwarsa dalam</span>
                        <span class="font-mono font-bold text-up-primary" x-text="s > 0 ? (Math.floor(s / 60) + ':' + String(s % 60).padStart(2, '0')) : 'Kedaluwarsa'"></span>
                    </div>
                    <p class="mb-4 text-[11px] text-slate-500" x-show="s <= 0">Kode sudah kedaluwarsa. Tekan <strong>Kirim Ulang OTP</strong> di bawah.</p>

                    <form action="{{ route('customer.register.post') }}" method="POST" class="space-y-4">
                        @csrf
                        <div>
                            <label for="otp" class="block text-xs font-semibold text-ink-700 mb-1.5">Kode OTP (6 digit)</label>
                            <input type="text" id="otp" name="otp" inputmode="numeric" pattern="[0-9]{6}" maxlength="6" required autofocus placeholder="123456"
                                class="w-full px-4 py-3 rounded-xl bg-ink-50 border border-ink-100 focus:border-up-primary focus:ring-2 focus:ring-up-primary/20 outline-none text-base sm:text-sm font-mono tracking-widest text-center"
                                x-bind:disabled="s <= 0" />
                        </div>
                        <button type="submit"
                            class="w-full py-3.5 rounded-xl bg-gradient-to-r from-up-primary to-indigo-600 hover:from-up-primary-dark text-white font-bold text-sm shadow-lg shadow-up-primary/20 transition active:scale-[0.97] cursor-pointer min-h-[44px] disabled:opacity-50 disabled:cursor-not-allowed"
                            x-bind:disabled="s <= 0">
                            Verifikasi Nomor WhatsApp
                        </button>
                    </form>

                    <form action="{{ route('customer.register.post') }}" method="POST" class="mt-3">
                        @csrf
                        <input type="hidden" name="resend" value="1" />
                        <button type="submit"
                            class="w-full py-2.5 rounded-xl border border-ink-200 text-ink-600 text-xs font-semibold hover:bg-ink-50 transition disabled:opacity-40 disabled:cursor-not-allowed"
                            x-bind:disabled="s > 240"
                            x-text="s > 0 ? 'Kirim Ulang OTP' : 'Kirim Kode OTP Baru'">
                            Kirim Ulang OTP
                        </button>
                        <p class="mt-1.5 text-center text-[10px] text-slate-400" x-show="s > 240">Tombol aktif setelah 60 detik.</p>
                    </form>
                </div>
            @elseif($showData)
                {{-- Langkah 3 dari 3: data lengkap, nomor sudah terverifikasi --}}
                <form action="{{ route('customer.register.post') }}" method="POST" enctype="multipart/form-data" class="space-y-4"
                    x-data="{
                        provinsiId: '', kotaId: '', kecamatanId: '',
                        namaProvinsi: '', namaKota: '', namaKecamatan: '',
                        provinsiList: [], kotaList: [], kecamatanList: [],
                        lat: '', lon: '', autoSource: '',
                        init() {
                            fetch('/api/wilayah/provinsi').then(r => r.json()).then(j => { if (j.success) this.provinsiList = j.data; });
                        },
                        onProvinsi(e) {
                            this.provinsiId = e.target.value;
                            this.namaProvinsi = e.target.selectedOptions[0]?.textContent || '';
                            this.kotaId = ''; this.kecamatanId = ''; this.namaKota = ''; this.namaKecamatan = '';
                            this.kotaList = []; this.kecamatanList = []; this.autoSource = '';
                            if (this.provinsiId) fetch('/api/wilayah/kabupaten?provinsi_id=' + this.provinsiId).then(r => r.json()).then(j => { if (j.success) this.kotaList = j.data; });
                        },
                        onKota(e) {
                            this.kotaId = e.target.value;
                            this.namaKota = e.target.selectedOptions[0]?.textContent || '';
                            this.kecamatanId = ''; this.namaKecamatan = ''; this.kecamatanList = []; this.autoSource = '';
                            if (this.kotaId) fetch('/api/wilayah/kecamatan?kota_id=' + this.kotaId).then(r => r.json()).then(j => { if (j.success) this.kecamatanList = j.data; });
                        },
                        onKecamatan(e) {
                            this.kecamatanId = e.target.value;
                            this.namaKecamatan = e.target.selectedOptions[0]?.textContent || '';
                            this.autoSource = '';
                        },
                        apply(d, source) {
                            this.autoSource = source || '';
                            this.provinsiId = d.provinsi_id || ''; this.kotaId = d.kota_id || ''; this.kecamatanId = d.kecamatan_id || '';
                            this.namaProvinsi = d.provinsi || ''; this.namaKota = d.kota || ''; this.namaKecamatan = d.kecamatan || '';
                            this.lat = d.lat || ''; this.lon = d.lon || '';
                            if (d.kode_pos && this.$refs.kodePos) this.$refs.kodePos.value = d.kode_pos;
                            if (this.$refs.provinsiSelect) this.$refs.provinsiSelect.value = this.provinsiId;
                            if (this.provinsiId) fetch('/api/wilayah/kabupaten?provinsi_id=' + this.provinsiId).then(r => r.json()).then(j => {
                                if (j.success) {
                                    this.kotaList = j.data;
                                    this.$nextTick(() => { if (this.$refs.kotaSelect) this.$refs.kotaSelect.value = this.kotaId; });
                                    if (this.kotaId) fetch('/api/wilayah/kecamatan?kota_id=' + this.kotaId).then(r2 => r2.json()).then(k => {
                                        if (k.success) {
                                            this.kecamatanList = k.data;
                                            this.$nextTick(() => { if (this.$refs.kecamatanSelect) this.$refs.kecamatanSelect.value = this.kecamatanId; });
                                        }
                                    });
                                }
                            });
                            if (!this.$refs.alamat.value && d.kelurahan) this.$refs.alamat.value = 'Kel. ' + d.kelurahan + ', Kec. ' + this.namaKecamatan;
                        },
                        async byKodePos() {
                            const kode = this.$refs.kodePos.value.trim();
                            if (!kode) { alert('Isi kode pos terlebih dahulu.'); return; }
                            const j = await fetch('/api/wilayah/kode-pos?kode_pos=' + encodeURIComponent(kode)).then(r => r.json());
                            if (!j.success) { alert(j.message || 'Kode pos tidak ditemukan.'); return; }
                            this.apply(j.data, 'kode pos ' + kode);
                        },
                        deteksi() {
                            if (!navigator.geolocation) { alert('Browser tidak mendukung deteksi lokasi.'); return; }
                            navigator.geolocation.getCurrentPosition(async p => {
                                const j = await fetch('/api/wilayah/terdekat?lat=' + p.coords.latitude + '&lon=' + p.coords.longitude).then(r => r.json());
                                if (!j.success) { alert(j.message || 'Wilayah tidak ditemukan.'); return; }
                                this.apply(j.data, 'deteksi lokasi');
                                this.lat = p.coords.latitude.toFixed(7); this.lon = p.coords.longitude.toFixed(7);
                            }, () => alert('Izin lokasi ditolak. Isi alamat manual.'), { enableHighAccuracy: true, timeout: 15000 });
                        },
                        openCam(ref, mode) { const el = this.$refs[ref]; el.setAttribute('capture', mode); el.click(); }
                    }">
                    @csrf
                    <input type="hidden" name="stage" value="data" />
                    <input type="hidden" name="provinsi" :value="namaProvinsi" />
                    <input type="hidden" name="kota" :value="namaKota" />
                    <input type="hidden" name="kecamatan" :value="namaKecamatan" />
                    <input type="hidden" name="latitude" :value="lat" />
                    <input type="hidden" name="longitude" :value="lon" />

                    <div class="mb-2 p-3 rounded-xl bg-emerald-500/10 border border-emerald-500/20 text-emerald-700 text-xs">
                        Langkah 3 dari 3 — WhatsApp <strong>{{ $regPending['telepon'] ?? '' }}</strong> terverifikasi. Lengkapi data member Anda.
                    </div>

                    <div class="space-y-3.5">
                        <div>
                            <label for="nama" class="block text-xs font-semibold text-ink-700 mb-1.5">Nama Lengkap *</label>
                            <input type="text" id="nama" name="nama" value="{{ old('nama') }}" required autofocus placeholder="Nama Anda"
                                class="w-full px-4 py-3 rounded-xl bg-ink-50 border border-ink-100 focus:border-up-primary outline-none text-base sm:text-sm" />
                        </div>

                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                            <div>
                                <label for="tempat_lahir" class="block text-xs font-semibold text-ink-700 mb-1.5">Tempat Lahir *</label>
                                <input type="text" id="tempat_lahir" name="tempat_lahir" value="{{ old('tempat_lahir') }}" required placeholder="Kota kelahiran"
                                    class="w-full px-4 py-3 rounded-xl bg-ink-50 border border-ink-100 focus:border-up-primary outline-none text-base sm:text-sm" />
                            </div>
                            <div>
                                <label for="tanggal_lahir" class="block text-xs font-semibold text-ink-700 mb-1.5">Tanggal Lahir *</label>
                                <input type="date" id="tanggal_lahir" name="tanggal_lahir" value="{{ old('tanggal_lahir') }}" required
                                    class="w-full px-4 py-3 rounded-xl bg-ink-50 border border-ink-100 focus:border-up-primary outline-none text-base sm:text-sm" />
                            </div>
                        </div>

                        <div>
                            <label for="email" class="block text-xs font-semibold text-ink-700 mb-1.5">Email <span class="text-slate-400 font-normal">(opsional)</span></label>
                            <input type="email" id="email" name="email" value="{{ old('email') }}" placeholder="nama@email.com"
                                class="w-full px-4 py-3 rounded-xl bg-ink-50 border border-ink-100 focus:border-up-primary outline-none text-base sm:text-sm" />
                        </div>

                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                            <div>
                                <label for="jenis_identitas" class="block text-xs font-semibold text-ink-700 mb-1.5">Jenis Identitas <span class="text-slate-400 font-normal">(opsional)</span></label>
                                <select id="jenis_identitas" name="jenis_identitas" class="w-full px-4 py-3 rounded-xl bg-ink-50 border border-ink-100 focus:border-up-primary outline-none text-base sm:text-sm">
                                    <option value="ktp" @selected(old('jenis_identitas', 'ktp') === 'ktp')>KTP</option>
                                    <option value="sim" @selected(old('jenis_identitas') === 'sim')>SIM</option>
                                    <option value="paspor" @selected(old('jenis_identitas') === 'paspor')>Paspor</option>
                                </select>
                            </div>
                            <div>
                                <label for="no_identitas" class="block text-xs font-semibold text-ink-700 mb-1.5">No Identitas <span class="text-slate-400 font-normal">(opsional)</span></label>
                                <input type="text" id="no_identitas" name="no_identitas" value="{{ old('no_identitas') }}" maxlength="32" placeholder="Nomor KTP / SIM / Paspor"
                                    class="w-full px-4 py-3 rounded-xl bg-ink-50 border border-ink-100 focus:border-up-primary outline-none text-base sm:text-sm font-mono" />
                            </div>
                            <div>
                                <label for="jenis_kelamin" class="block text-xs font-semibold text-ink-700 mb-1.5">Jenis Kelamin <span class="text-slate-400 font-normal">(opsional)</span></label>
                                <select id="jenis_kelamin" name="jenis_kelamin" class="w-full px-4 py-3 rounded-xl bg-ink-50 border border-ink-100 focus:border-up-primary outline-none text-base sm:text-sm">
                                    <option value="">Pilih</option>
                                    <option value="laki-laki" @selected(old('jenis_kelamin') === 'laki-laki')>Laki-laki</option>
                                    <option value="perempuan" @selected(old('jenis_kelamin') === 'perempuan')>Perempuan</option>
                                </select>
                            </div>
                            <div>
                                <label for="nama_toko" class="block text-xs font-semibold text-ink-700 mb-1.5">Nama Toko / Konter <span class="text-slate-400 font-normal">(opsional)</span></label>
                                <input type="text" id="nama_toko" name="nama_toko" value="{{ old('nama_toko') }}" placeholder="Nama toko / konter"
                                    class="w-full px-4 py-3 rounded-xl bg-ink-50 border border-ink-100 focus:border-up-primary outline-none text-base sm:text-sm" />
                            </div>
                        </div>

                        <div class="p-3 rounded-xl bg-slate-50 border border-slate-200 space-y-3">
                            <div>
                                <div class="text-[11px] font-bold uppercase tracking-wider text-up-primary">Alamat Lengkap *</div>
                                <p class="text-[11px] text-slate-500 mt-1">Pilih dropdown manual, atau pakai salah satu tombol isi otomatis di bawah.</p>
                                <p class="mt-1.5 text-[11px] font-semibold text-emerald-700" x-show="autoSource" x-text="'✓ Terisi otomatis dari: ' + autoSource"></p>
                            </div>

                            <div class="grid grid-cols-1 sm:grid-cols-3 gap-3">
                                <div>
                                    <label class="block text-[10px] font-semibold text-slate-500 mb-1">Provinsi *</label>
                                    <select x-ref="provinsiSelect" x-on:change="onProvinsi($event)" class="w-full px-3 py-2.5 rounded-xl border border-slate-200 bg-white text-base sm:text-sm">
                                        <option value="">Pilih Provinsi</option>
                                        <template x-for="p in provinsiList" :key="p.id"><option :value="p.id" x-text="p.nama"></option></template>
                                    </select>
                                </div>
                                <div>
                                    <label class="block text-[10px] font-semibold text-slate-500 mb-1">Kota / Kabupaten *</label>
                                    <select x-ref="kotaSelect" x-on:change="onKota($event)" :disabled="!provinsiId" class="w-full px-3 py-2.5 rounded-xl border border-slate-200 bg-white text-base sm:text-sm disabled:opacity-50">
                                        <option value="">Pilih Kota / Kabupaten</option>
                                        <template x-for="k in kotaList" :key="k.id"><option :value="k.id" x-text="k.nama"></option></template>
                                    </select>
                                </div>
                                <div>
                                    <label class="block text-[10px] font-semibold text-slate-500 mb-1">Kecamatan *</label>
                                    <select x-ref="kecamatanSelect" x-on:change="onKecamatan($event)" :disabled="!kotaId" class="w-full px-3 py-2.5 rounded-xl border border-slate-200 bg-white text-base sm:text-sm disabled:opacity-50">
                                        <option value="">Pilih Kecamatan</option>
                                        <template x-for="d in kecamatanList" :key="d.id"><option :value="d.id" x-text="d.nama"></option></template>
                                    </select>
                                </div>
                            </div>

                            <div class="p-2.5 rounded-lg border border-slate-200 bg-white space-y-1.5">
                                <div class="text-[10px] font-bold uppercase tracking-wide text-up-primary">Opsi A — Isi otomatis dari Kode Pos</div>
                                <div class="flex gap-2 items-center">
                                    <input x-ref="kodePos" type="text" name="kode_pos" value="{{ old('kode_pos') }}" placeholder="Masukkan kode pos, lalu tekan tombol"
                                        class="w-full px-3 py-2.5 rounded-xl border border-slate-200 text-base sm:text-sm font-mono" />
                                    <button type="button" x-on:click="byKodePos()" class="shrink-0 px-3 py-2.5 rounded-xl bg-up-primary text-white text-[11px] font-bold">Isi dari Kode Pos</button>
                                </div>
                            </div>

                            <div class="p-2.5 rounded-lg border border-slate-200 bg-white space-y-1.5">
                                <div class="text-[10px] font-bold uppercase tracking-wide text-up-primary">Opsi B — Isi otomatis dari Lokasi HP</div>
                                <button type="button" x-on:click="deteksi()" class="px-3 py-2 rounded-lg border border-slate-200 text-xs font-semibold text-slate-700 hover:bg-slate-50">📍 Deteksi Lokasi Saya</button>
                                <p class="text-[10px] text-slate-400">Browser akan meminta izin lokasi. Koordinat tersimpan bersama alamat.</p>
                            </div>

                            <div>
                                <label class="block text-[10px] font-semibold text-slate-500 mb-1">Detail Alamat (nomor rumah, patokan) *</label>
                                <textarea x-ref="alamat" name="alamat" rows="2" required placeholder="Detail alamat, nomor rumah, patokan..."
                                    class="w-full px-3 py-2.5 rounded-xl border border-slate-200 bg-white text-base sm:text-sm">{{ old('alamat') }}</textarea>
                            </div>
                        </div>

                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                            <div>
                                <label class="block text-xs font-semibold text-ink-700 mb-1.5">Foto KTP <span class="text-slate-400 font-normal">(opsional, maks 10MB)</span></label>
                                <div x-data="{ openCam(mode) { const el = $refs.ktp; el.setAttribute('capture', mode); el.click(); } }">
                                    <input x-ref="ktp" type="file" name="foto_identitas" accept="image/*" class="w-full text-[11px] text-slate-500" />
                                    <button type="button" x-on:click="openCam('environment')" class="mt-1 px-2 py-1 rounded-lg border border-slate-200 text-[10px] text-slate-600">📷 Kamera Belakang</button>
                                </div>
                            </div>
                            <div>
                                <label class="block text-xs font-semibold text-ink-700 mb-1.5">Foto Selfie <span class="text-slate-400 font-normal">(opsional, maks 10MB)</span></label>
                                <div x-data="{ openCam(mode) { const el = $refs.selfie; el.setAttribute('capture', mode); el.click(); } }">
                                    <input x-ref="selfie" type="file" name="foto_selfie" accept="image/*" class="w-full text-[11px] text-slate-500" />
                                    <div class="flex gap-2 mt-1">
                                        <button type="button" x-on:click="openCam('user')" class="px-2 py-1 rounded-lg border border-slate-200 text-[10px] text-slate-600">📷 Depan</button>
                                        <button type="button" x-on:click="openCam('environment')" class="px-2 py-1 rounded-lg border border-slate-200 text-[10px] text-slate-600">📷 Belakang</button>
                                    </div>
                                </div>
                            </div>
                        </div>

                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                            <div>
                                <label for="password" class="block text-xs font-semibold text-ink-700 mb-1.5">Kata Sandi *</label>
                                <input type="password" id="password" name="password" required minlength="8" placeholder="Minimal 8 karakter"
                                    class="w-full px-4 py-3 rounded-xl bg-ink-50 border border-ink-100 focus:border-up-primary outline-none text-base sm:text-sm" />
                            </div>
                            <div>
                                <label for="password_confirmation" class="block text-xs font-semibold text-ink-700 mb-1.5">Ulangi Kata Sandi *</label>
                                <input type="password" id="password_confirmation" name="password_confirmation" required minlength="8" placeholder="Sama seperti di atas"
                                    class="w-full px-4 py-3 rounded-xl bg-ink-50 border border-ink-100 focus:border-up-primary outline-none text-base sm:text-sm" />
                            </div>
                        </div>

                        <div>
                            <label for="referral_kode" class="block text-xs font-semibold text-ink-700 mb-1.5">Kode Referral Agen <span class="text-slate-400 font-normal">(opsional)</span></label>
                            <input type="text" id="referral_kode" name="referral_kode" value="{{ old('referral_kode', request('ref')) }}" placeholder="AGN-XXXXXX"
                                class="w-full px-4 py-3 rounded-xl bg-ink-50 border border-ink-100 focus:border-up-primary outline-none text-base sm:text-sm font-mono uppercase" />
                        </div>

                        <label class="flex items-start gap-2 text-[11px] text-ink-600 leading-relaxed cursor-pointer">
                            <input type="checkbox" name="konsent" value="1" required class="mt-0.5 rounded border-ink-200 accent-up-primary" />
                            <span>Saya menyetujui <a href="{{ url('/kebijakan-privasi') }}" target="_blank" rel="noopener noreferrer" class="text-up-primary font-semibold hover:underline">Kebijakan Privasi</a> dan pengolahan data untuk akun, loyalitas, dan layanan toko.</span>
                        </label>
                    </div>

                    <button type="submit" class="w-full py-3.5 rounded-xl bg-gradient-to-r from-up-primary to-indigo-600 hover:from-up-primary-dark text-white font-bold text-sm shadow-lg shadow-up-primary/20 transition active:scale-[0.97] cursor-pointer min-h-[44px]">
                        Selesaikan Pendaftaran
                    </button>
                </form>
            @else
                {{-- Langkah 1 dari 3: nomor WhatsApp --}}
                <form action="{{ route('customer.register.post') }}" method="POST" class="space-y-4">
                    @csrf
                    <div class="mb-2 p-3 rounded-xl bg-sky-500/10 border border-sky-500/20 text-sky-700 text-xs">
                        Langkah 1 dari 3 — Masukkan nomor WhatsApp aktif. Kode OTP dikirim segera.
                    </div>
                    <div>
                        <label for="telepon" class="block text-xs font-semibold text-ink-700 mb-1.5">Nomor HP / WhatsApp</label>
                        <input type="text" id="telepon" name="telepon" value="{{ old('telepon') }}" required autofocus placeholder="08xx-xxxx-xxxx"
                            class="w-full px-4 py-3 rounded-xl bg-ink-50 border border-ink-100 focus:border-up-primary outline-none text-base sm:text-sm" />
                        <p class="text-[11px] text-ink-400 mt-1">Nomor ini dipakai untuk login & verifikasi akun member.</p>
                    </div>
                    <button type="submit" class="w-full py-3.5 rounded-xl bg-gradient-to-r from-up-primary to-indigo-600 hover:from-up-primary-dark text-white font-bold text-sm shadow-lg shadow-up-primary/20 transition active:scale-[0.97] cursor-pointer min-h-[44px]">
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
    @livewireScripts
</body>
</html>
