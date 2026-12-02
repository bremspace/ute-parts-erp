{{-- Pemilih titik lokasi konsumen: klik peta atau pakai geolocation HP. --}}
<div x-data="{
        lat: @js($lat ?? null),
        lng: @js($lng ?? null),
        status: '',
        map: null,
        initPeta() {
            const el = this.$refs.pickerMap;
            if (!el || !window.BremspaceMap) return;
            this.map = window.BremspaceMap.pick(el, { lat: this.lat, lng: this.lng }, (lat, lng) => this.set(lat, lng));
        },
        set(lat, lng) {
            this.lat = Number(lat);
            this.lng = Number(lng);
            $wire.set('{{ $wireModelLat }}', this.lat.toFixed(7));
            $wire.set('{{ $wireModelLng }}', this.lng.toFixed(7));
        },
        lokasiSaya() {
            if (!navigator.geolocation) {
                this.status = 'Browser tidak mendukung geolocation.';
                return;
            }
            this.status = 'Mencari lokasi...';
            navigator.geolocation.getCurrentPosition(
                (pos) => {
                    this.set(pos.coords.latitude, pos.coords.longitude);
                    if (this.map) this.map.setView([this.lat, this.lng], 16);
                    this.status = 'Lokasi ditemukan.';
                },
                (err) => { this.status = 'Gagal mengambil lokasi: ' + (err.message || 'izin ditolak'); },
                { enableHighAccuracy: true, timeout: 10000, maximumAge: 60000 }
            );
        }
     }"
     x-init="$nextTick(() => initPeta())"
     class="space-y-2">
    <div class="flex flex-wrap items-center gap-2">
        <button type="button" @click="lokasiSaya()"
                class="px-3 py-2 rounded-xl border border-up-primary/40 text-up-primary text-[11px] font-bold hover:bg-up-primary/10 cursor-pointer min-h-[36px]">
            📍 Gunakan Lokasi Saya
        </button>
        <span class="text-[10px] text-ink-500 dark:text-ink-400" x-text="status"></span>
    </div>
    <div x-ref="pickerMap" wire:ignore class="{{ $height ?? 'h-48' }} w-full rounded-xl overflow-hidden border border-ink-200 dark:border-white/10"></div>
    <div class="grid grid-cols-2 gap-2">
        <input type="number" step="any" min="-90" max="90" wire:model="{{ $wireModelLat }}" placeholder="Latitude"
               class="w-full px-3 py-2 rounded-xl bg-white dark:bg-ink-950 border border-ink-200 dark:border-white/10 text-base sm:text-xs font-mono text-ink-900 dark:text-white outline-none focus:border-up-primary" />
        <input type="number" step="any" min="-180" max="180" wire:model="{{ $wireModelLng }}" placeholder="Longitude"
               class="w-full px-3 py-2 rounded-xl bg-white dark:bg-ink-950 border border-ink-200 dark:border-white/10 text-base sm:text-xs font-mono text-ink-900 dark:text-white outline-none focus:border-up-primary" />
    </div>
    <p class="text-[10px] text-ink-500 dark:text-ink-400">Klik peta untuk menentukan titik, atau tekan tombol lokasi. Kosongkan dua kolom bila tidak ingin menyimpan titik. Peta: OpenStreetMap.</p>
</div>
