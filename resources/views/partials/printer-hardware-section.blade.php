{{-- Reusable Thermal Printer Hardware section --}}
{{-- Usage: @include('partials.printer-hardware-section', ['form' => 'strukForm']) --}}
@php
    $f = $form ?? 'strukForm';
    $label = $label ?? 'Cetak Dokumen';
@endphp
<div class="pt-4 border-t border-white/5 space-y-3">
    <h4 class="text-xs font-bold text-white uppercase tracking-wider flex items-center gap-2">
        <span class="w-2 h-2 rounded-full bg-up-cyan"></span>
        <span>Thermal Printer Hardware (CUPS / Bluetooth)</span>
    </h4>
    <p class="text-[11px] text-ink-400">Konfigurasi printer fisik untuk {{ $label }}. Gunakan nama printer CUPS (Linux/Windows) atau MAC Bluetooth.</p>

    <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
        <div>
            <label class="block text-xs font-semibold text-ink-300 mb-1">Nama Printer / Default Printer</label>
            <div class="flex gap-2">
                <select wire:model.live="{{ $f }}.thermal_printer_name"
                    class="flex-1 px-3 py-2 rounded-xl glass-input text-xs text-white bg-ink-900/60 border border-white/10">
                    <option value="">-- Pilih printer terdeteksi --</option>
                    @foreach($detectedPrinters as $pName)
                        <option value="{{ $pName }}" class="bg-ink-900 text-white">{{ $pName }}</option>
                    @endforeach
                </select>
                <button type="button" wire:click="deteksiPrinter" wire:loading.attr="disabled"
                    class="px-3 py-2 rounded-xl bg-up-primary hover:bg-up-primary/90 text-white text-xs font-bold cursor-pointer transition active:scale-95 disabled:opacity-50 whitespace-nowrap">
                    <span wire:loading.remove wire:target="deteksiPrinter">Deteksi Server</span>
                    <span wire:loading wire:target="deteksiPrinter">...</span>
                </button>
                <button
                    type="button"
                    x-data="{
                        busy: false,
                        found: [],
                        // Baca device yang SUDAH diizinkan (tanpa dialog)
                        async detectClient(){
                            const found = [];
                            try {
                                if (navigator.serial && navigator.serial.getPorts) {
                                    (await navigator.serial.getPorts()).forEach((p, i) => {
                                        const info = p.getInfo ? p.getInfo() : {};
                                        found.push(info.usbProductId ? 'Serial USB ' + info.usbProductId : 'Serial Printer #' + (i + 1));
                                    });
                                }
                                if (navigator.usb && navigator.usb.getDevices) {
                                    (await navigator.usb.getDevices()).forEach(d => found.push(d.productName || 'USB Printer'));
                                }
                                if (navigator.bluetooth && navigator.bluetooth.getDevices) {
                                    (await navigator.bluetooth.getDevices()).forEach(d => found.push(d.name || 'Bluetooth Printer'));
                                }
                            } catch (e) {}
                            this.found = found;
                            $wire.setClientPrinters(found);
                            return found;
                        },
                        // Memicu dialog izin browser (butuh klik user) lalu daftarkan device
                        async pairClient(){
                            if (this.busy) return;
                            if (!navigator.usb && !navigator.bluetooth && !navigator.serial) {
                                alert('Browser ini tidak mendukung WebUSB/WebBluetooth/WebSerial. Gunakan Chrome/Edge.');
                                return;
                            }
                            this.busy = true;
                            const added = [];
                            try {
                                if (navigator.usb && navigator.usb.requestDevice) {
                                    try {
                                        const d = await navigator.usb.requestDevice({ filters: [] });
                                        if (d) added.push(d.productName || 'USB Printer');
                                    } catch (e) { /* user batal atau tidak ada USB */ }
                                }
                                if (navigator.bluetooth && navigator.bluetooth.requestDevice) {
                                    try {
                                        const d = await navigator.bluetooth.requestDevice({
                                            acceptAllDevices: true,
                                            optionalServices: [
                                                '000018f0-0000-1000-8000-00805f9b34fb',
                                                'e7810a71-73ae-499d-8c15-faa9aef0c3f2',
                                                '49535343-fe7d-4ae5-8fa9-9fafd205e455',
                                                '0000ff00-0000-1000-8000-00805f9b34fb',
                                                '0000fee7-0000-1000-8000-00805f9b34fb',
                                            ]
                                        });
                                        if (d) added.push(d.name || 'Bluetooth Printer');
                                    } catch (e) { /* user batal */ }
                                }
                                if (navigator.serial && navigator.serial.requestPort) {
                                    try {
                                        const p = await navigator.serial.requestPort();
                                        if (p) {
                                            const info = p.getInfo ? p.getInfo() : {};
                                            added.push(info.usbProductId ? 'Serial USB ' + info.usbProductId : 'Serial Printer');
                                        }
                                    } catch (e) { /* user batal */ }
                                }
                            } finally {
                                this.busy = false;
                            }
                            const all = await this.detectClient();
                            if (added.length) {
                                alert('Terhubung: ' + added.join(', ') + '\\nTotal terdaftar: ' + all.length);
                            } else if (!all.length) {
                                alert('Tidak ada printer dipilih. Pastikan printer menyala, lalu ulangi.');
                            }
                        }
                    }"
                    x-init="detectClient()"
                    @click="pairClient()"
                    :disabled="busy"
                    class="px-3 py-2 rounded-xl bg-up-mint/15 hover:bg-up-mint/25 text-up-mint border border-up-mint/30 text-xs font-bold cursor-pointer transition active:scale-95 disabled:opacity-50 whitespace-nowrap"
                    title="Buka dialog izin browser untuk memilih printer USB/Bluetooth yang terpasang di PC"
                >
                    <span x-text="busy ? 'Pilih di browser...' : 'Sambungkan Printer'"></span>
                </button>
                <div x-data="{ busy: false, ok: false, msg: '' }" class="contents">
                <button
                    type="button"
                    @click="
                        busy = true; msg = '';
                        try {
                            const r = await window.QzPrint.probe();
                            if (r.ok) {
                                ok = true;
                                localStorage.setItem('ute_qz_available', '1');
                                $wire.setClientPrinters(r.printers);
                                msg = r.printers.length + ' printer via QZ Tray';
                            } else {
                                ok = false;
                                localStorage.removeItem('ute_qz_available');
                                msg = r.error;
                            }
                        } catch (e) {
                            ok = false;
                            localStorage.removeItem('ute_qz_available');
                            msg = e && e.message ? e.message : String(e);
                        } finally { busy = false; }
                    "
                    :disabled="busy"
                    class="px-3 py-2 rounded-xl border text-xs font-bold cursor-pointer transition active:scale-95 disabled:opacity-50"
                    :class="ok ? 'bg-up-mint/15 hover:bg-up-mint/25 text-up-mint border-up-mint/30' : 'bg-up-amber/10 hover:bg-up-amber/20 text-up-amber border-up-amber/30'"
                    title="Deteksi QZ Tray (aplikasi print di PC) untuk cetak langsung ke printer Windows"
                >
                    <span x-text="busy ? 'Deteksi QZ...' : (ok ? 'QZ: ' + msg : 'Deteksi QZ Tray')"></span>
                </button>
                <p class="text-[10px] text-ink-400 mt-1 w-full" x-show="msg && !ok" x-text="'QZ: ' + msg"></p>
                </div>
            </div>
            <p class="text-[10px] text-ink-400 mt-1">
                <strong>QZ Tray</strong> (rekomendasi): install dari <span class="font-mono">qz.io</span>, jalankan aplikasinya,
                lalu klik <strong>Deteksi QZ Tray</strong>. Bisa cetak langsung ke printer Windows tanpa dialog browser.
                Alternatif: <strong>Sambungkan Printer</strong> (WebUSB/Bluetooth) atau ketik nama manual.
            </p>
            <p class="text-[10px] text-ink-400 mt-1">
                Klik <strong>Sambungkan Printer</strong> → pilih printer di dialog browser (izinkan sekali).
                "Deteksi Server" hanya bekerja bila aplikasi jalan langsung di OS (bukan Docker).
            </p>
            <p class="text-[10px] text-up-amber mt-1" x-data x-show="!navigator.usb && !navigator.bluetooth && !navigator.serial">
                ⚠ Browser ini tidak mendukung WebUSB/WebBluetooth. Gunakan Chrome/Edge (HTTPS/localhost).
            </p>
            <input type="text"
                wire:model.live.debounce.300ms="{{ $f }}.thermal_printer_name"
                class="w-full mt-1.5 px-3 py-2 rounded-xl glass-input text-xs text-white"
                placeholder="Atau ketik nama printer manual: POS-58, TM-T20II, ..."
                title="Nama printer seperti yang terdaftar di sistem">
            @error($f . '.thermal_printer_name') <span class="text-[10px] text-up-red">{{ $message }}</span> @enderror
        </div>

        <div>
            <label class="block text-xs font-semibold text-ink-300 mb-1">MAC Address Bluetooth (Web Bluetooth)</label>
            <input type="text"
                wire:model.live.debounce.300ms="{{ $f }}.thermal_bluetooth_mac"
                class="w-full px-3 py-2 rounded-xl glass-input text-xs text-white font-mono"
                placeholder="Contoh: AA:BB:CC:DD:EE:FF"
                title="Format: XX:XX:XX:XX:XX:XX atau XX-XX-XX-XX-XX-XX">
            <p class="text-[10px] text-ink-400 mt-1">Dapatkan dari pengaturan Bluetooth printer atau halaman Pairing POS</p>
            @error($f . '.thermal_bluetooth_mac') <span class="text-[10px] text-up-red">{{ $message }}</span> @enderror
        </div>
    </div>

    <div class="flex items-center gap-2 p-2.5 rounded-xl border border-white/5 bg-white/[0.02]">
        <input type="checkbox" wire:model.live="{{ $f }}.thermal_auto_print" class="rounded border-white/20 text-up-primary focus:ring-up-primary/30 w-4 h-4">
        <label class="text-xs font-medium text-white cursor-pointer">
            <strong>Auto-Print</strong> — Cetak otomatis setelah proses berhasil
        </label>
    </div>

    @if($f === 'strukForm')
        <p class="text-[10px] text-ink-400 px-1">Printer yang dipilih di atas langsung dipakai saat transaksi. Ganti printer bisa juga dilakukan di modal struk.</p>
    @endif
</div>