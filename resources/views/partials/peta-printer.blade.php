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

    <div class="mt-3 p-3 rounded-xl bg-white/[0.02] border border-white/5">
        <p class="block text-xs font-bold text-white mb-1">Mode Cetak Struk</p>
        <div class="flex flex-wrap gap-3 text-xs">
            <label class="flex items-center gap-1.5 cursor-pointer">
                <input type="radio" wire:model.live="printerForm.thermal_print_mode" value="direct" class="accent-up-mint">
                <span>Langsung / thermal <span class="text-up-mint font-semibold">(pilih ini untuk Bluetooth BLE / EPPOS 58mm)</span></span>
            </label>
            <label class="flex items-center gap-1.5 cursor-pointer">
                <input type="radio" wire:model.live="printerForm.thermal_print_mode" value="agent" class="accent-up-mint">
                <span>Agen Lokal <span class="text-ink-400">(printer terpasang sebagai driver Windows)</span></span>
            </label>
            <label class="flex items-center gap-1.5 cursor-pointer">
                <input type="radio" wire:model.live="printerForm.thermal_print_mode" value="browser" class="accent-up-mint">
                <span>Dialog browser <span class="text-ink-400">(cadangan)</span></span>
            </label>
        </div>
        <p class="text-[10px] text-ink-400 mt-1.5 leading-relaxed">
            Bluetooth BLE: pilih <strong class="text-white">Langsung / thermal</strong>, set lebar kertas <strong class="text-white">58mm</strong>,
            lalu klik <strong class="text-white">Pilih Printer</strong> sekali di modal struk untuk pairing. Jangan pakai Agen Lokal untuk EPPOS BLE.
        </p>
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
