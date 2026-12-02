{{-- Peta Printer — satu default per jenis cetak. Auto-detect via Print Agent. --}}
@php
    $petaPrinter = [
        ['field' => 'printer_struk', 'label' => 'Struk Kasir / POS', 'ket' => 'Struk 58mm & 80mm, faktur transaksi'],
        ['field' => 'printer_label_qr', 'label' => 'Label Barcode / QR SKU', 'ket' => 'Label produk 33×15mm dll'],
        ['field' => 'printer_label_pengiriman', 'label' => 'Label Pengiriman', 'ket' => 'Label ekspedisi / resi'],
        ['field' => 'printer_wms_doc', 'label' => 'Dokumen WMS', 'ket' => 'PO, GRN, berita acara'],
        ['field' => 'printer_slip_gaji', 'label' => 'Slip Gaji', 'ket' => 'Payroll & komisi karyawan'],
        ['field' => 'printer_laporan', 'label' => 'Laporan Keuangan', 'ket' => 'Laporan, pajak, audit'],
    ];
@endphp
<x-ui.card title="Peta Printer" subtitle="Pilih satu printer untuk tiap jenis cetak. Pilihan tersimpan otomatis setelah klik Simpan.">
    <div class="divide-y divide-up-border-subtle">
        @foreach($petaPrinter as $p)
            @php $pval = (string) ($printerForm[$p['field']] ?? ''); @endphp
            <div class="flex flex-col sm:flex-row sm:items-center gap-2 py-3 first:pt-0 last:pb-0">
                <div class="sm:w-56 shrink-0">
                    <p class="text-xs sm:text-sm font-semibold text-up-text">{{ $p['label'] }}</p>
                    <p class="text-[11px] text-up-text-muted">{{ $p['ket'] }}</p>
                </div>
                <select wire:model.live="printerForm.{{ $p['field'] }}"
                        class="ui-input-native flex-1 min-w-0 min-h-[44px] sm:min-h-[40px] px-3 py-2 rounded-xl bg-up-bg-input text-base sm:text-sm text-up-text border border-up-border focus:border-up-primary focus:ring-2 focus:ring-up-primary/20 outline-none">
                    <option value="">— Printer default browser —</option>
                    @if($pval !== '' && ! in_array($pval, $detectedPrinters, true))
                        <option value="{{ $pval }}">{{ $pval }} (tersimpan)</option>
                    @endif
                    @foreach($detectedPrinters as $pn)
                        <option value="{{ $pn }}">{{ $pn }}</option>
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
        foreach ($strukPresets ?? [] as $presetKey => $presetItem) {
            if ($presetItem['width'] === $lebarKertas && $presetItem['font'] === $fontMode) {
                $presetAktif = $presetKey;
                break;
            }
        }
    @endphp

    @if(!empty($strukPresets))
        <div class="mt-4 pt-4 border-t border-up-border-subtle">
            <p class="text-xs font-bold text-up-text mb-0.5">Model Template Struk</p>
            <p class="text-xs text-up-text-muted mb-2.5">Klik model &rarr; lebar &amp; kepadatan terisi otomatis, lalu simpan.</p>
            <div class="grid grid-cols-2 sm:grid-cols-4 gap-2">
                @foreach($strukPresets as $presetKey => $presetItem)
                    <button type="button" wire:click="terapkanPresetStruk('{{ $presetKey }}')"
                            class="p-2.5 rounded-xl border text-left cursor-pointer transition-colors {{ $presetAktif === $presetKey ? 'border-emerald-500 bg-emerald-500/10 text-up-text' : 'border-up-border bg-up-bg-muted hover:bg-up-bg-hover text-up-text' }}">
                        <span class="block text-xs font-bold">{{ $presetItem['label'] }}</span>
                        <span class="block text-xs text-up-text-muted mt-0.5 leading-snug">{{ $presetItem['ket'] }}</span>
                    </button>
                @endforeach
            </div>
            @if($presetAktif === null)
                <p class="text-xs text-amber-600 dark:text-amber-400 mt-2">Model saat ini: <strong>Adat</strong> (lebar/kepadatan diubah manual).</p>
            @endif
        </div>
    @endif

    <div class="mt-4 pt-4 border-t border-up-border-subtle space-y-3">
        <div>
            <p class="block text-xs sm:text-sm font-semibold text-up-text mb-0.5">Mode Cetak Struk</p>
            <p class="text-xs text-up-text-muted">Pilih salah satu. Setelah ganti, klik <strong class="text-up-text">Simpan Peta Printer</strong> di bawah.</p>
        </div>

        <div class="grid grid-cols-1 sm:grid-cols-3 gap-2 text-xs">
            <label class="p-3 rounded-xl border cursor-pointer transition-colors {{ $modeCetak === 'direct' ? 'border-emerald-500 bg-emerald-500/10' : 'border-up-border bg-up-bg-muted hover:bg-up-bg-hover' }}">
                <input type="radio" wire:model.live="printerForm.thermal_print_mode" value="direct" class="accent-up-mint">
                <span class="block font-bold text-up-text mt-1">Thermal Bluetooth (BLE)</span>
                <span class="block text-xs text-up-text-muted mt-0.5">EPPOS / printer Bluetooth langsung. <strong class="text-emerald-600 dark:text-emerald-400">Cocok untuk kasir HP/PC.</strong></span>
            </label>
            <label class="p-3 rounded-xl border cursor-pointer transition-colors {{ $modeCetak === 'agent' ? 'border-emerald-500 bg-emerald-500/10' : 'border-up-border bg-up-bg-muted hover:bg-up-bg-hover' }}">
                <input type="radio" wire:model.live="printerForm.thermal_print_mode" value="agent" class="accent-up-mint">
                <span class="block font-bold text-up-text mt-1">Agen Lokal (Windows)</span>
                <span class="block text-xs text-up-text-muted mt-0.5">Printer terpasang di PC (USB/Bluetooth Windows). Perlu Print Agent.</span>
            </label>
            <label class="p-3 rounded-xl border cursor-pointer transition-colors {{ $modeCetak === 'browser' ? 'border-emerald-500 bg-emerald-500/10' : 'border-up-border bg-up-bg-muted hover:bg-up-bg-hover' }}">
                <input type="radio" wire:model.live="printerForm.thermal_print_mode" value="browser" class="accent-up-mint">
                <span class="block font-bold text-up-text mt-1">Dialog Browser</span>
                <span class="block text-xs text-up-text-muted mt-0.5">Cadangan cetak via dialog printer browser.</span>
            </label>
        </div>

        @if($modeCetak === 'direct')
            <div class="p-3.5 rounded-xl border border-emerald-500/30 bg-emerald-500/5 space-y-2.5">
                <p class="text-xs font-bold text-up-text">Thermal Bluetooth &mdash; pengaturan</p>
                <div class="flex flex-wrap items-center gap-3">
                    <div class="flex items-center gap-2">
                        <span class="text-xs text-up-text-muted">Lebar kertas:</span>
                        <label class="inline-flex items-center gap-1 cursor-pointer text-xs text-up-text"><input type="radio" wire:model.live="printerForm.struk_default_width" value="58mm" class="accent-up-mint"> <span>58mm</span></label>
                        <label class="inline-flex items-center gap-1 cursor-pointer text-xs text-up-text"><input type="radio" wire:model.live="printerForm.struk_default_width" value="80mm" class="accent-up-mint"> <span>80mm</span></label>
                    </div>
                    <div class="flex items-center gap-2">
                        <span class="text-xs text-up-text-muted">Kepadatan:</span>
                        <label class="inline-flex items-center gap-1 cursor-pointer text-xs text-up-text"><input type="radio" wire:model.live="printerForm.struk_font_size" value="small" class="accent-up-mint"> <span>Kecil &middot; 42 kolom</span></label>
                        <label class="inline-flex items-center gap-1 cursor-pointer text-xs text-up-text"><input type="radio" wire:model.live="printerForm.struk_font_size" value="normal" class="accent-up-mint"> <span>Normal &middot; 32 kolom (RPP02)</span></label>
                    </div>
                    <button type="button"
                            onclick="if(!confirm('Cetak struk uji ' + '{{ $lebarByte }}' + 'mm sekarang?')) return; window.UteThermalPrint.testBluetooth('{{ $lebarByte }}', '{{ $fontByte }}').then(function(n){ if(window.showToast) window.showToast('Uji BLE berhasil: ' + n, 'success'); }).catch(function(e){ if(window.showToast) window.showToast('Uji BLE gagal: ' + (e && e.message ? e.message : e), 'error'); });"
                            class="px-3.5 py-2 rounded-xl bg-up-mint hover:opacity-90 text-ink-950 font-bold text-xs min-h-[44px] cursor-pointer">
                        Uji Cetak Bluetooth ({{ $lebarByte }}mm)
                    </button>
                </div>
                <p class="text-xs text-up-text-muted leading-relaxed">
                    Saat tombol uji ditekan, browser menampilkan pilihan perangkat Bluetooth &mdash; pilih EPPOS/printer Anda. Gunakan Chrome/Edge di perangkat yang sama dengan printer.
                </p>
            </div>
        @elseif($modeCetak === 'agent')
            <div class="p-3.5 rounded-xl border border-up-border bg-up-bg-muted space-y-2">
                <p class="text-xs font-bold text-up-text">Agen Lokal &mdash; pengaturan</p>
                <p class="text-xs text-up-text-muted">Pilih printer di dropdown <strong class="text-up-text">Struk Kasir / POS</strong> di atas, lalu uji:</p>
                <button type="button" data-printer="{{ $printerForm['printer_struk'] ?? '' }}"
                        onclick="if(!this.dataset.printer){ if(window.showToast) window.showToast('Pilih printer Struk Kasir dulu', 'warning'); return; } window.UteThermalPrint.testAgent(this.dataset.printer, '{{ $lebarByte }}', '{{ $fontByte }}').then(function(){ if(window.showToast) window.showToast('Uji agen berhasil', 'success'); }).catch(function(e){ if(window.showToast) window.showToast('Uji agen gagal: ' + (e && e.message ? e.message : e), 'error'); });"
                        class="px-3.5 py-2 rounded-xl bg-up-bg-surface hover:bg-up-bg-hover text-up-text font-bold text-xs min-h-[44px] cursor-pointer border border-up-border">
                    Uji Cetak Agen ({{ $lebarByte }}mm)
                </button>
            </div>
        @else
            <p class="text-xs text-up-text-muted">Dialog browser akan dibuka saat mencetak. Pastikan printer default di browser sudah sesuai.</p>
        @endif
    </div>

    <div class="mt-4 pt-4 border-t border-up-border-subtle flex flex-wrap items-center gap-3">
        <x-ui.button type="button" variant="mint" size="md" wire:click="simpanPengaturanPrinter" target="simpanPengaturanPrinter">
            <span wire:loading.remove wire:target="simpanPengaturanPrinter">Simpan Peta Printer</span>
            <span wire:loading wire:target="simpanPengaturanPrinter">Menyimpan…</span>
        </x-ui.button>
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
            <span class="text-xs font-medium" :class="status.includes('printer') ? 'text-up-mint' : 'text-up-amber'" x-text="status || 'Print Agent tidak aktif'"></span>
        </div>
    </div>
</x-ui.card>
