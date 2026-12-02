{{-- Peta Printer — satu default per jenis cetak. Auto-detect via Print Agent. --}}
@php
    $petaPrinter = [
        ['field' => 'printer_struk', 'label' => '🧾 Struk Kasir / POS', 'ket' => 'Struk 58mm & 80mm, faktur transaksi'],
        ['field' => 'printer_label_qr', 'label' => '🏷️ Label Barcode / QR SKU', 'ket' => 'Label produk 33×15mm dll'],
        ['field' => 'printer_label_pengiriman', 'label' => '📦 Label Pengiriman', 'ket' => 'Label ekspedisi / resi'],
        ['field' => 'printer_wms_doc', 'label' => '📄 Dokumen WMS', 'ket' => 'PO, GRN, berita acara'],
        ['field' => 'printer_slip_gaji', 'label' => '💰 Slip Gaji', 'ket' => 'Payroll & komisi karyawan'],
        ['field' => 'printer_laporan', 'label' => '📊 Laporan Keuangan', 'ket' => 'Laporan, pajak, audit'],
    ];
@endphp
<x-prism.glass-card title="Peta Printer" subtitle="Pilih satu printer untuk tiap jenis cetak. Pilihan tersimpan otomatis setelah klik Simpan.">
    <div class="space-y-2">
        @foreach($petaPrinter as $p)
            @php $pval = (string) ($printerForm[$p['field']] ?? ''); @endphp
            <div class="flex flex-col sm:flex-row sm:items-center gap-2 p-2.5 rounded-xl bg-white/[0.02] border border-white/5">
                <div class="sm:w-56 shrink-0">
                    <p class="text-xs font-bold text-white">{{ $p['label'] }}</p>
                    <p class="text-[10px] text-ink-400">{{ $p['ket'] }}</p>
                </div>
                <select wire:model.live="printerForm.{{ $p['field'] }}"
                        class="flex-1 min-w-0 px-3 py-2 rounded-xl glass-input text-xs text-white bg-ink-900/60 border border-white/10">
                    <option value="">— Printer default browser —</option>
                    @if($pval !== '' && ! in_array($pval, $detectedPrinters, true))
                        <option value="{{ $pval }}" class="bg-ink-900 text-white">{{ $pval }} (tersimpan)</option>
                    @endif
                    @foreach($detectedPrinters as $pn)
                        <option value="{{ $pn }}" class="bg-ink-900 text-white">{{ $pn }}</option>
                    @endforeach
                </select>
            </div>
        @endforeach
    </div>

    @php
        $modeCetak = (string) ($printerForm['thermal_print_mode'] ?? 'direct');
        $lebarKertas = (string) ($printerForm['struk_default_width'] ?? '58mm');
        $lebarByte = $lebarKertas === '80mm' ? '80' : '58';
        $fontMode = (string) ($printerForm['struk_font_size'] ?? 'small');
        $fontByte = $fontMode === 'normal' ? 'normal' : 'small';
        $presetAktif = null;
        foreach ($strukPresets as $presetKey => $presetItem) {
            if ($presetItem['width'] === $lebarKertas && $presetItem['font'] === $fontMode) {
                $presetAktif = $presetKey;
                break;
            }
        }
    @endphp

    <div class="mt-3 p-3 rounded-xl bg-white/[0.02] border border-white/5">
        <p class="text-xs font-bold text-white mb-0.5">Model Template Struk</p>
        <p class="text-[10px] text-ink-400 mb-2">Klik model → lebar & kepadatan terisi otomatis. Lalu simpan.</p>
        <div class="grid grid-cols-2 sm:grid-cols-4 gap-2">
            @foreach($strukPresets as $presetKey => $presetItem)
                <button type="button" wire:click="terapkanPresetStruk('{{ $presetKey }}')"
                        class="p-2.5 rounded-xl border text-left cursor-pointer transition {{ $presetAktif === $presetKey ? 'border-up-mint bg-up-mint/10' : 'border-white/10 hover:border-white/25' }}">
                    <span class="block text-[11px] font-bold text-white">{{ $presetItem['label'] }}</span>
                    <span class="block text-[10px] text-ink-400 mt-0.5 leading-snug">{{ $presetItem['ket'] }}</span>
                </button>
            @endforeach
        </div>
        @if($presetAktif === null)
            <p class="text-[10px] text-up-amber mt-2">Model saat ini: <strong>Adat</strong> (lebar/kepadatan diubah manual).</p>
        @endif
    </div>

    <div class="mt-3 p-3 rounded-xl bg-white/[0.02] border border-white/5 space-y-3">
        <div>
            <p class="block text-xs font-bold text-white mb-0.5">Mode Cetak Struk</p>
            <p class="text-[10px] text-ink-400">Pilih salah satu. Setelah ganti, klik <strong class="text-white">Simpan Peta Printer</strong> di bawah.</p>
        </div>

        <div class="grid grid-cols-1 sm:grid-cols-3 gap-2 text-xs">
            <label class="p-3 rounded-xl border cursor-pointer transition {{ $modeCetak === 'direct' ? 'border-up-mint bg-up-mint/10' : 'border-white/10 hover:border-white/25' }}">
                <input type="radio" wire:model.live="printerForm.thermal_print_mode" value="direct" class="accent-up-mint">
                <span class="block font-bold text-white mt-1">Thermal Bluetooth (BLE)</span>
                <span class="block text-[10px] text-ink-400 mt-0.5">EPPOS / printer Bluetooth langsung. <strong class="text-up-mint">Paling cocok untuk kasir HP/PC.</strong></span>
            </label>
            <label class="p-3 rounded-xl border cursor-pointer transition {{ $modeCetak === 'agent' ? 'border-up-mint bg-up-mint/10' : 'border-white/10 hover:border-white/25' }}">
                <input type="radio" wire:model.live="printerForm.thermal_print_mode" value="agent" class="accent-up-mint">
                <span class="block font-bold text-white mt-1">Agen Lokal (Windows)</span>
                <span class="block text-[10px] text-ink-400 mt-0.5">Printer terpasang sebagai driver di PC (USB/Bluetooth pairing Windows). Perlu Bremspace Print Agent.</span>
            </label>
            <label class="p-3 rounded-xl border cursor-pointer transition {{ $modeCetak === 'browser' ? 'border-up-mint bg-up-mint/10' : 'border-white/10 hover:border-white/25' }}">
                <input type="radio" wire:model.live="printerForm.thermal_print_mode" value="browser" class="accent-up-mint">
                <span class="block font-bold text-white mt-1">Dialog Browser</span>
                <span class="block text-[10px] text-ink-400 mt-0.5">Cadangan cetak via printer dialog browser.</span>
            </label>
        </div>

        @if($modeCetak === 'direct')
            <div class="p-3 rounded-xl border border-up-mint/25 bg-up-mint/[0.04]">
                <p class="text-[11px] font-bold text-white mb-2">Thermal Bluetooth — pengaturan</p>
                <div class="flex flex-wrap items-center gap-3">
                    <div class="flex flex-wrap items-center gap-3">
                        <div class="flex items-center gap-2">
                            <span class="text-[10px] text-ink-400">Lebar kertas:</span>
                            <label class="inline-flex items-center gap-1 cursor-pointer"><input type="radio" wire:model.live="printerForm.struk_default_width" value="58mm" class="accent-up-mint"> <span class="text-xs text-white">58mm</span></label>
                            <label class="inline-flex items-center gap-1 cursor-pointer"><input type="radio" wire:model.live="printerForm.struk_default_width" value="80mm" class="accent-up-mint"> <span class="text-xs text-white">80mm</span></label>
                        </div>
                        <div class="flex items-center gap-2">
                            <span class="text-[10px] text-ink-400">Kepadatan:</span>
                            <label class="inline-flex items-center gap-1 cursor-pointer"><input type="radio" wire:model.live="printerForm.struk_font_size" value="small" class="accent-up-mint"> <span class="text-xs text-white">Kecil · 42 kolom</span></label>
                            <label class="inline-flex items-center gap-1 cursor-pointer"><input type="radio" wire:model.live="printerForm.struk_font_size" value="normal" class="accent-up-mint"> <span class="text-xs text-white">Normal · 32 kolom (RPP02)</span></label>
                        </div>
                    </div>
                    <button type="button"
                            onclick="if(!confirm('Cetak struk uji ' + '{{ $lebarByte }}' + 'mm sekarang?')) return; window.UteThermalPrint.testBluetooth('{{ $lebarByte }}', '{{ $fontByte }}').then(function(n){ if(window.showToast) window.showToast('Uji BLE berhasil: ' + n, 'success'); }).catch(function(e){ if(window.showToast) window.showToast('Uji BLE gagal: ' + (e && e.message ? e.message : e), 'error'); });"
                            class="px-3 py-2.5 rounded-xl bg-up-mint hover:opacity-90 text-ink-950 font-bold text-xs min-h-[44px] cursor-pointer">
                        🔌 Uji Cetak Bluetooth ({{ $lebarByte }}mm)
                    </button>
                </div>
                <p class="text-[10px] text-ink-400 mt-2 leading-relaxed">
                    Saat tombol uji ditekan, browser akan menampilkan pilihan perangkat Bluetooth — pilih EPPOS Anda. Setelah itu pairing tersimpan dan cetak berikutnya langsung jalan.
                    Gunakan Chrome/Edge di PC/HP yang sama dengan printer.
                </p>
            </div>
        @elseif($modeCetak === 'agent')
            <div class="p-3 rounded-xl border border-white/10">
                <p class="text-[11px] font-bold text-white mb-1.5">Agen Lokal — pengaturan</p>
                <p class="text-[10px] text-ink-400 mb-2">Pilih printer di dropdown <strong class="text-white">Struk Kasir / POS</strong> di atas, lalu uji:</p>
                <button type="button" data-printer="{{ $printerForm['printer_struk'] ?? '' }}"
                        onclick="if(!this.dataset.printer){ if(window.showToast) window.showToast('Pilih printer Struk Kasir dulu', 'warning'); return; } window.UteThermalPrint.testAgent(this.dataset.printer, '{{ $lebarByte }}', '{{ $fontByte }}').then(function(){ if(window.showToast) window.showToast('Uji agen berhasil', 'success'); }).catch(function(e){ if(window.showToast) window.showToast('Uji agen gagal: ' + (e && e.message ? e.message : e), 'error'); });"
                        class="px-3 py-2.5 rounded-xl bg-white/10 hover:bg-white/15 text-white font-bold text-xs min-h-[44px] cursor-pointer border border-white/10">
                    🖨 Uji Cetak Agen ({{ $lebarByte }}mm)
                </button>
            </div>
        @else
            <p class="text-[10px] text-ink-400">Dialog browser akan dibuka saat mencetak. Pastikan printer default di browser sudah sesuai.</p>
        @endif
    </div>

    <div class="mt-3 flex flex-wrap items-center gap-2">
        <button type="button" wire:click="simpanPengaturanPrinter" wire:loading.attr="disabled"
                class="px-5 py-2.5 rounded-xl bg-up-mint hover:opacity-90 text-ink-950 font-bold text-xs cursor-pointer disabled:opacity-50">
            <span wire:loading.remove wire:target="simpanPengaturanPrinter">💾 Simpan Peta Printer</span>
            <span wire:loading wire:target="simpanPengaturanPrinter">Menyimpan…</span>
        </button>
        <div x-data="{
                status: localStorage.getItem('bremspace_agent_status') || '',
                async refresh(){
                    if(!window.PrintAgent) return;
                    try{
                        const list = await window.PrintAgent.printers();
                        if(list.length){
                            this.status = list.length + ' printer';
                            localStorage.setItem('bremspace_agent_status', this.status);
                            // detectedPrinters adalah state Livewire per request —
                            // harus dikirim ulang setiap halaman dimuat, kalau tidak
                            // dropdown kosong walau status 7 printer.
                            localStorage.setItem('bremspace_printer_list', list.join('|'));
                            await $wire.setClientPrinters(list);
                        } else {
                            this.status = ''; localStorage.removeItem('bremspace_agent_status');
                        }
                    }catch(e){ this.status = ''; localStorage.removeItem('bremspace_agent_status'); }
                }
             }"
             class="flex items-center gap-2" x-init="refresh()">
            <span class="text-[10px]" :class="status.includes('printer') ? 'text-up-mint' : 'text-up-amber'" x-text="status || 'Print Agent tidak aktif'"></span>
        </div>
    </div>
</x-prism.glass-card>
