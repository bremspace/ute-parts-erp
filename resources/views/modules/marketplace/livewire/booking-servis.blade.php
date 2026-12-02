<div class="max-w-3xl mx-auto px-4 sm:px-6 py-6 sm:py-10 space-y-8">
    {{-- Header --}}
    <div class="text-center space-y-3">
        <div class="inline-flex items-center gap-2 px-3 py-1.5 rounded-full bg-up-primary/10 text-up-primary text-[11px] font-bold uppercase tracking-wider">
            <span class="w-1.5 h-1.5 rounded-full bg-up-primary"></span>
            <span>{{ config('app.name', 'Bremspace') }} Service Lab</span>
        </div>
        <h1 class="text-2xl sm:text-4xl font-black tracking-tight text-up-text leading-tight">
            Booking Servis Gadget Presisi
        </h1>
        <p class="text-xs sm:text-sm text-up-text-secondary max-w-lg mx-auto leading-relaxed">
            Diagnostik cepat oleh teknisi tersertifikasi dengan suku cadang bergaransi resmi. Pengajuan online terverifikasi langsung saat serah terima unit di konter.
        </p>
    </div>

    {{-- Stepped Service Form Card --}}
    <div class="bg-up-bg-surface rounded-3xl border border-up-border shadow-sm p-4 sm:p-8">
        <form wire:submit.prevent="simpanBooking" class="space-y-6 sm:space-y-8">
            {{-- Step 1: Cabang Servis --}}
            <div class="space-y-4">
                <div class="flex items-center gap-3">
                    <span class="w-6 h-6 rounded-full bg-slate-900 text-white dark:bg-white dark:text-slate-950 text-xs font-bold flex items-center justify-center flex-shrink-0">1</span>
                    <h2 class="text-sm font-bold uppercase tracking-wider text-up-text">Pilih Cabang Servis Terdekat</h2>
                </div>

                <div class="pl-0 sm:pl-9 space-y-1.5">
                    <label for="cabang_id" class="block text-xs font-semibold text-up-text-secondary">
                        Pusat Layanan Toko <span class="text-up-red">*</span>
                    </label>
                    <div class="relative w-full min-w-0">
                        <select
                            id="cabang_id"
                            wire:model="cabang_id"
                            class="w-full min-w-0 max-w-full truncate appearance-none px-4 py-3 pr-10 rounded-2xl bg-up-bg-muted border border-up-border text-base sm:text-sm font-medium text-up-text outline-none focus:border-up-primary focus:ring-2 focus:ring-up-primary/15 transition-[border-color,box-shadow] duration-150 min-h-[44px] cursor-pointer"
                        >
                            <option value="">-- Pilih Cabang --</option>
                            @foreach($cabangs as $cabang)
                                <option value="{{ $cabang->id }}">{{ $cabang->nama }} ({{ $cabang->kota ?? $cabang->alamat ?? 'Utama' }})</option>
                            @endforeach
                        </select>
                        <div class="absolute inset-y-0 right-0 pr-3.5 flex items-center pointer-events-none text-up-text-muted">
                            <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M19 9l-7 7-7-7" />
                            </svg>
                        </div>
                    </div>
                    @error('cabang_id') <p class="text-xs text-up-red font-medium mt-1">{{ $message }}</p> @enderror
                </div>
            </div>

            {{-- Step 2: Kategori Layanan --}}
            <div class="space-y-4 pt-4 border-t border-up-border">
                <div class="flex items-center gap-3">
                    <span class="w-6 h-6 rounded-full bg-slate-900 text-white dark:bg-white dark:text-slate-950 text-xs font-bold flex items-center justify-center flex-shrink-0">2</span>
                    <h2 class="text-sm font-bold uppercase tracking-wider text-up-text">Kategori Kerusakan / Layanan</h2>
                </div>

                <div class="pl-0 sm:pl-9 space-y-1.5">
                    <label for="jenis_servis_id" class="block text-xs font-semibold text-up-text-secondary">
                        Kategori Layanan Utama
                    </label>
                    <div class="relative w-full min-w-0">
                        <select
                            id="jenis_servis_id"
                            wire:model="jenis_servis_id"
                            class="w-full min-w-0 max-w-full truncate appearance-none px-4 py-3 pr-10 rounded-2xl bg-up-bg-muted border border-up-border text-base sm:text-sm font-medium text-up-text outline-none focus:border-up-primary focus:ring-2 focus:ring-up-primary/15 transition-[border-color,box-shadow] duration-150 min-h-[44px] cursor-pointer"
                        >
                            <option value="">-- Pilih Kategori Layanan (Opsional) --</option>
                            @foreach($jenisServisList as $js)
                                <option value="{{ $js->id }}">{{ $js->nama }} @if($js->biaya_jasa > 0) (Mulai Rp {{ number_format($js->biaya_jasa, 0, ',', '.') }}) @endif</option>
                            @endforeach
                        </select>
                        <div class="absolute inset-y-0 right-0 pr-3.5 flex items-center pointer-events-none text-up-text-muted">
                            <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M19 9l-7 7-7-7" />
                            </svg>
                        </div>
                    </div>
                </div>
            </div>

            {{-- Step 3: Identifikasi Gadget & Keluhan --}}
            <div class="space-y-4 pt-4 border-t border-up-border">
                <div class="flex items-center gap-3">
                    <span class="w-6 h-6 rounded-full bg-slate-900 text-white dark:bg-white dark:text-slate-950 text-xs font-bold flex items-center justify-center flex-shrink-0">3</span>
                    <h2 class="text-sm font-bold uppercase tracking-wider text-up-text">Identifikasi Gadget</h2>
                </div>

                <div class="pl-0 sm:pl-9 grid grid-cols-1 sm:grid-cols-2 gap-4">
                    <div class="space-y-1.5 min-w-0">
                        <label for="jenis_hp" class="block text-xs font-semibold text-up-text-secondary">
                            Merek &amp; Model Gadget <span class="text-up-red">*</span>
                        </label>
                        <input
                            type="text"
                            id="jenis_hp"
                            wire:model="jenis_hp"
                            placeholder="Contoh: iPhone 13 Pro / Samsung S22"
                            class="w-full min-w-0 px-4 py-3 rounded-2xl bg-up-bg-muted border border-up-border text-base sm:text-sm text-up-text placeholder:text-up-text-muted outline-none focus:border-up-primary focus:ring-2 focus:ring-up-primary/15 transition-[border-color,box-shadow] duration-150 min-h-[44px]"
                        />
                        @error('jenis_hp') <p class="text-xs text-up-red font-medium mt-1">{{ $message }}</p> @enderror
                    </div>

                    <div class="space-y-1.5 min-w-0">
                        <label for="seri_hp" class="block text-xs font-semibold text-up-text-secondary">
                            Warna / Seri / IMEI (Opsional)
                        </label>
                        <input
                            type="text"
                            id="seri_hp"
                            wire:model="seri_hp"
                            placeholder="Contoh: Sierra Blue 128GB"
                            class="w-full min-w-0 px-4 py-3 rounded-2xl bg-up-bg-muted border border-up-border text-base sm:text-sm text-up-text placeholder:text-up-text-muted outline-none focus:border-up-primary focus:ring-2 focus:ring-up-primary/15 transition-[border-color,box-shadow] duration-150 min-h-[44px]"
                        />
                        @error('seri_hp') <p class="text-xs text-up-red font-medium mt-1">{{ $message }}</p> @enderror
                    </div>
                </div>

                <div class="pl-0 sm:pl-9 space-y-1.5 pt-1">
                    <label for="keluhan" class="block text-xs font-semibold text-up-text-secondary">
                        Deskripsi Kendala / Kerusakan <span class="text-up-red">*</span>
                    </label>
                    <textarea
                        id="keluhan"
                        wire:model="keluhan"
                        rows="3"
                        placeholder="Ceritakan kendala: misal layar pecah & blank hitam, baterai cepat panas, port charging longgar..."
                        class="w-full min-w-0 px-4 py-3 rounded-2xl bg-up-bg-muted border border-up-border text-base sm:text-sm text-up-text placeholder:text-up-text-muted outline-none focus:border-up-primary focus:ring-2 focus:ring-up-primary/15 transition-[border-color,box-shadow] duration-150"
                    ></textarea>
                    @error('keluhan') <p class="text-xs text-up-red font-medium mt-1">{{ $message }}</p> @enderror
                </div>
            </div>

            {{-- Step 4: Kunci Layar Gadget --}}
            <div class="space-y-4 pt-4 border-t border-up-border">
                <div class="flex items-center gap-3">
                    <span class="w-6 h-6 rounded-full bg-slate-900 text-white dark:bg-white dark:text-slate-950 text-xs font-bold flex items-center justify-center flex-shrink-0">4</span>
                    <h2 class="text-sm font-bold uppercase tracking-wider text-up-text">Kunci Layar Gadget (Opsional)</h2>
                </div>

                <div class="pl-0 sm:pl-9 space-y-3">
                    <p class="text-xs text-up-text-secondary">
                        Untuk mempermudah pengujian fitur speaker, mikrofon, kamera, dan sensor setelah perbaikan:
                    </p>

                    <div class="grid grid-cols-2 sm:grid-cols-4 gap-2">
                        @foreach([
                            '' => 'Tidak Ada',
                            'pola' => 'Pola Layar',
                            'pin' => 'PIN Angka',
                            'password' => 'Password',
                        ] as $val => $lbl)
                            <label class="flex items-center gap-2 p-3 min-h-[44px] rounded-2xl border cursor-pointer transition-[background-color,border-color,color] duration-150 {{ $tipe_kunci === $val ? 'bg-up-primary/10 border-up-primary text-up-primary font-bold' : 'bg-up-bg-muted border-up-border text-up-text-secondary' }}">
                                <input type="radio" wire:model.live="tipe_kunci" value="{{ $val }}" class="text-up-primary focus:ring-up-primary" />
                                <span class="text-xs">{{ $lbl }}</span>
                            </label>
                        @endforeach
                    </div>

                    @if($tipe_kunci === 'pola')
                        <div class="mt-3 p-4 rounded-2xl bg-up-bg-muted border border-up-border">
                            <x-ui.pattern-lock wire-model="kunci_terenkripsi" :dark="false" />
                        </div>
                    @elseif($tipe_kunci === 'pin' || $tipe_kunci === 'password')
                        <div class="mt-2" x-data="{ showPass: false }">
                            <div class="relative">
                                <input
                                    :type="showPass ? 'text' : 'password'"
                                    wire:model="kunci_terenkripsi"
                                    placeholder="Masukkan {{ strtoupper($tipe_kunci) }} — aman terenkripsi"
                                    class="w-full px-4 py-3 pr-12 min-h-[44px] rounded-2xl bg-up-bg-muted border border-up-border text-base sm:text-sm text-up-text placeholder:text-up-text-muted outline-none focus:border-up-primary focus:ring-2 focus:ring-up-primary/15"
                                />
                                <button
                                    type="button"
                                    @click="showPass = !showPass"
                                    class="absolute right-1.5 top-1/2 -translate-y-1/2 w-10 h-10 flex items-center justify-center text-up-text-muted hover:text-up-text cursor-pointer rounded-xl"
                                    :aria-label="showPass ? 'Sembunyikan kunci' : 'Lihat kunci'"
                                >
                                    <svg x-show="!showPass" class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true">
                                        <path stroke-linecap="round" stroke-linejoin="round" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"/>
                                        <path stroke-linecap="round" stroke-linejoin="round" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z"/>
                                    </svg>
                                    <svg x-show="showPass" x-cloak class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true">
                                        <path stroke-linecap="round" stroke-linejoin="round" d="M13.875 18.825A10.05 10.05 0 0112 19c-4.478 0-8.268-2.943-9.543-7a9.97 9.97 0 011.563-3.029m5.858.908a3 3 0 114.243 4.243M9.878 9.878l4.242 4.242M9.88 9.88l-3.29-3.29m7.532 7.532l3.29 3.29M3 3l3.59 3.59m0 0A9.953 9.953 0 0112 5c4.478 0 8.268 2.943 9.543 7a10.025 10.025 0 01-4.132 5.411m0 0L21 21"/>
                                    </svg>
                                </button>
                            </div>
                        </div>
                    @endif
                </div>
            </div>

            {{-- Step 5: Checklist Kondisi Fisik, Kelengkapan & Foto Unit --}}
            <div class="space-y-4 pt-4 border-t border-up-border">
                <div class="flex items-center gap-3">
                    <span class="w-6 h-6 rounded-full bg-slate-900 text-white dark:bg-white dark:text-slate-950 text-xs font-bold flex items-center justify-center flex-shrink-0">5</span>
                    <h2 class="text-sm font-bold uppercase tracking-wider text-up-text">Kondisi Fisik, Kelengkapan &amp; Foto Unit</h2>
                </div>

                <div class="pl-0 sm:pl-9 space-y-5">
                    <div>
                        <label class="block text-xs font-semibold text-up-text-secondary mb-1.5">
                            Bagian Fisik yang Bermasalah:
                        </label>
                        <p class="text-[11px] text-up-text-muted mb-2.5">
                            Standar cek diagnostik: klik bagian unit yang terindikasi kendala (chip berwarna = perlu diperiksa):
                        </p>
                        <div class="flex flex-wrap gap-2">
                            @php $fisikChecks = ['Layar', 'Body', 'Baterai', 'Kamera', 'Speaker', 'Watermark / Kena Air']; @endphp
                            @foreach($fisikChecks as $check)
                                <button
                                    type="button"
                                    @class([
                                        'px-3.5 py-2 min-h-[44px] rounded-xl text-xs font-semibold border transition-[background-color,color,border-color,transform] duration-150 cursor-pointer active:scale-95',
                                        'bg-up-primary text-white border-up-primary shadow-sm' => in_array($check, $kondisi_fisik, true),
                                        'bg-up-bg-muted text-up-text-secondary border-up-border hover:border-up-primary' => !in_array($check, $kondisi_fisik, true),
                                    ])
                                    wire:click="toggleKondisiFisik('{{ $check }}')"
                                >{{ $check }}</button>
                            @endforeach
                        </div>
                    </div>

                    <div>
                        <label class="block text-xs font-semibold text-up-text-secondary mb-2">
                            Detail Gejala Kerusakan:
                        </label>
                        <div class="grid grid-cols-1 sm:grid-cols-3 gap-2">
                            @foreach([
                                'Layar lecet / retak',
                                'Layar blank / garis',
                                'Bodi / bezel dent baret',
                                'Backdoor pecah / renggang',
                                'Tombol keras / macet',
                                'Tidak bisa dicas / longgar',
                            ] as $kf)
                                <label class="flex items-center gap-2.5 p-2.5 min-h-[44px] rounded-xl border cursor-pointer text-xs transition-colors {{ in_array($kf, $kondisi_fisik) ? 'bg-up-amber/10 border-up-amber text-up-amber font-semibold' : 'bg-up-bg-muted border-up-border text-up-text-secondary' }}">
                                    <input type="checkbox" wire:click="toggleKondisiFisik('{{ $kf }}')" {{ in_array($kf, $kondisi_fisik) ? 'checked' : '' }} class="rounded text-up-primary focus:ring-up-primary shrink-0" />
                                    <span>{{ $kf }}</span>
                                </label>
                            @endforeach
                        </div>
                    </div>

                    <div>
                        <label class="block text-xs font-semibold text-up-text-secondary mb-2">
                            Kelengkapan yang Dibawa Saat Drop-Off:
                        </label>
                        <div class="grid grid-cols-2 sm:grid-cols-4 gap-2">
                            @foreach([
                                'Unit Batangan / Saja',
                                'Kabel / Charger',
                                'Dus / Box',
                                'SIM Tray / SIM Card',
                            ] as $kel)
                                <label class="flex items-center gap-2 p-2.5 min-h-[44px] rounded-xl border cursor-pointer text-xs transition-colors {{ in_array($kel, $kelengkapan) ? 'bg-up-mint/10 border-up-mint text-up-mint font-semibold' : 'bg-up-bg-muted border-up-border text-up-text-secondary' }}">
                                    <input type="checkbox" wire:click="toggleKelengkapan('{{ $kel }}')" {{ in_array($kel, $kelengkapan) ? 'checked' : '' }} class="rounded text-up-mint focus:ring-up-mint shrink-0" />
                                    <span>{{ $kel }}</span>
                                </label>
                            @endforeach
                        </div>
                    </div>

                    <div>
                        <label class="block text-xs font-semibold text-up-text-secondary mb-1.5">
                            Foto Kondisi Unit Fisik <span class="text-up-text-muted font-normal">(opsional — maks. 3 foto)</span>
                        </label>
                        <p class="text-[11px] text-up-text-muted mb-2.5">
                            Lampirkan foto fisik unit depan, belakang, atau titik kerusakan agar teknisi dapat menyiapkan suku cadang presisi.
                        </p>
                        <div class="grid grid-cols-3 gap-2.5">
                            @foreach([0, 1, 2] as $idx)
                                @php $foto = $foto_unit[$idx] ?? null; @endphp
                                <div class="relative aspect-square rounded-2xl border-2 border-dashed border-up-border bg-up-bg-muted overflow-hidden flex items-center justify-center">
                                    @if($foto)
                                        <img src="{{ $foto }}" alt="Foto Unit {{ $idx + 1 }}" class="w-full h-full object-cover">
                                        <button
                                            type="button"
                                            wire:click="removeFoto({{ $idx }})"
                                            class="absolute top-1.5 right-1.5 w-10 h-10 sm:w-8 sm:h-8 rounded-full bg-slate-950/85 text-white hover:bg-up-red flex items-center justify-center cursor-pointer shadow-md transition-colors"
                                            title="Hapus foto"
                                            aria-label="Hapus foto {{ $idx + 1 }}"
                                        >
                                            <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2.2" viewBox="0 0 24 24" aria-hidden="true">
                                                <path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12"/>
                                            </svg>
                                        </button>
                                    @else
                                        <label class="w-full h-full flex flex-col items-center justify-center cursor-pointer hover:bg-up-border/20 transition-colors p-2 text-center">
                                            <svg class="w-5 h-5 text-up-text-muted mb-1" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true">
                                                <path stroke-linecap="round" stroke-linejoin="round" d="M3 9a2 2 0 012-2h.93a2 2 0 001.664-.89l.812-1.22A2 2 0 0110.07 4h3.86a2 2 0 011.664.89l.812 1.22A2 2 0 0018.07 7H19a2 2 0 012 2v9a2 2 0 01-2 2H5a2 2 0 01-2-2V9z"/>
                                                <path stroke-linecap="round" stroke-linejoin="round" d="M15 13a3 3 0 11-6 0 3 3 0 016 0z"/>
                                            </svg>
                                            <span class="text-[11px] text-up-text-secondary font-semibold leading-tight">
                                                {{ $idx === 0 ? 'Foto Depan' : ($idx === 1 ? 'Foto Belakang' : 'Detail Rusak') }}
                                            </span>
                                            <input
                                                type="file"
                                                accept="image/*"
                                                capture="environment"
                                                class="hidden"
                                                @change="
                                                    const file = $event.target.files[0];
                                                    if (file) {
                                                        const reader = new FileReader();
                                                        reader.onload = (e) => $wire.handleFotoUpload({{ $idx }}, e.target.result);
                                                        reader.readAsDataURL(file);
                                                    }
                                                "
                                            />
                                        </label>
                                    @endif
                                </div>
                            @endforeach
                        </div>
                    </div>
                </div>
            </div>

            {{-- Step 6: Kontak & Jadwal --}}
            <div class="space-y-4 pt-4 border-t border-up-border">
                <div class="flex items-center gap-3">
                    <span class="w-6 h-6 rounded-full bg-slate-900 text-white dark:bg-white dark:text-slate-950 text-xs font-bold flex items-center justify-center flex-shrink-0">6</span>
                    <h2 class="text-sm font-bold uppercase tracking-wider text-up-text">Kontak Pemilik &amp; Jadwal Kunjungan</h2>
                </div>

                <div class="pl-0 sm:pl-9 space-y-4">
                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                        <div class="space-y-1.5 min-w-0">
                            <label for="nama" class="block text-xs font-semibold text-up-text-secondary">
                                Nama Pemilik <span class="text-up-red">*</span>
                            </label>
                            <input
                                type="text"
                                id="nama"
                                wire:model="nama"
                                placeholder="Nama lengkap Anda"
                                class="w-full min-w-0 px-4 py-3 rounded-2xl bg-up-bg-muted border border-up-border text-base sm:text-sm text-up-text placeholder:text-up-text-muted outline-none focus:border-up-primary focus:ring-2 focus:ring-up-primary/15 transition-[border-color,box-shadow] duration-150 min-h-[44px]"
                            />
                            @error('nama') <p class="text-xs text-up-red font-medium mt-1">{{ $message }}</p> @enderror
                        </div>

                        <div class="space-y-1.5 min-w-0">
                            <label for="telepon" class="block text-xs font-semibold text-up-text-secondary">
                                WhatsApp / Nomor Telepon Aktif <span class="text-up-red">*</span>
                            </label>
                            <input
                                type="text"
                                id="telepon"
                                wire:model="telepon"
                                placeholder="Contoh: 081234567890"
                                class="w-full min-w-0 px-4 py-3 rounded-2xl bg-up-bg-muted border border-up-border text-base sm:text-sm text-up-text placeholder:text-up-text-muted outline-none focus:border-up-primary focus:ring-2 focus:ring-up-primary/15 transition-[border-color,box-shadow] duration-150 min-h-[44px]"
                            />
                            @error('telepon') <p class="text-xs text-up-red font-medium mt-1">{{ $message }}</p> @enderror
                        </div>
                    </div>

                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                        <div class="space-y-1.5 min-w-0">
                            <label for="rencana_datang" class="block text-xs font-semibold text-up-text-secondary">
                                Rencana Hari &amp; Jam Drop-Off (Opsional)
                            </label>
                            <input
                                type="text"
                                id="rencana_datang"
                                wire:model="rencana_datang"
                                placeholder="Contoh: Hari ini jam 15:00 / Besok pagi"
                                class="w-full min-w-0 px-4 py-3 rounded-2xl bg-up-bg-muted border border-up-border text-base sm:text-sm text-up-text placeholder:text-up-text-muted outline-none focus:border-up-primary focus:ring-2 focus:ring-up-primary/15 transition-[border-color,box-shadow] duration-150 min-h-[44px]"
                            />
                        </div>

                        <div class="space-y-1.5 min-w-0">
                            <label for="catatan" class="block text-xs font-semibold text-up-text-secondary">
                                Catatan Tambahan (Opsional)
                            </label>
                            <input
                                type="text"
                                id="catatan"
                                wire:model="catatan"
                                placeholder="Catatan khusus untuk teknisi..."
                                class="w-full min-w-0 px-4 py-3 rounded-2xl bg-up-bg-muted border border-up-border text-base sm:text-sm text-up-text placeholder:text-up-text-muted outline-none focus:border-up-primary focus:ring-2 focus:ring-up-primary/15 transition-[border-color,box-shadow] duration-150 min-h-[44px]"
                            />
                        </div>
                    </div>
                </div>
            </div>

            {{-- Submit & Guarantee Note --}}
            <div class="pl-0 sm:pl-9 pt-4 space-y-4">
                <button
                    type="submit"
                    class="w-full py-4 rounded-2xl bg-up-primary hover:bg-up-primary-dark text-white font-bold text-sm tracking-tight shadow-sm shadow-up-primary/25 transition-[background-color,transform] duration-150 cursor-pointer active:scale-[0.98] min-h-[48px] flex items-center justify-center gap-2"
                >
                    <span>Ajukan Tiket Servis Sekarang</span>
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M14 5l7 7m0 0l-7 7m7-7H3" />
                    </svg>
                </button>

                <div class="flex items-center justify-center gap-2 text-[11px] text-up-text-muted text-center">
                    <svg class="w-3.5 h-3.5 text-up-mint shrink-0" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M5 13l4 4L19 7" />
                    </svg>
                    <span>Pengecekan fisik ulang akan dilakukan langsung bersama teknisi saat unit diserahkan di konter</span>
                </div>
            </div>
        </form>
    </div>
</div>
