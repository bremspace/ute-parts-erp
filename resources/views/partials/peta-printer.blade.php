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

    <div class="mt-4 pt-4 border-t border-up-border-subtle">
        <p class="block text-xs sm:text-sm font-semibold text-up-text mb-2">Mode Cetak Struk</p>
        <div class="flex flex-wrap gap-4 text-xs sm:text-sm text-up-text-secondary">
            <label class="flex items-center gap-2 min-h-[36px] cursor-pointer">
                <input type="radio" wire:model.live="printerForm.thermal_print_mode" value="agent" class="accent-up-mint w-4 h-4">
                <span>Agen Lokal <span class="text-up-text-muted">(disarankan)</span></span>
            </label>
            <label class="flex items-center gap-2 min-h-[36px] cursor-pointer">
                <input type="radio" wire:model.live="printerForm.thermal_print_mode" value="direct" class="accent-up-mint w-4 h-4">
                <span>Langsung / thermal <span class="text-up-text-muted">(58mm)</span></span>
            </label>
            <label class="flex items-center gap-2 min-h-[36px] cursor-pointer">
                <input type="radio" wire:model.live="printerForm.thermal_print_mode" value="browser" class="accent-up-mint w-4 h-4">
                <span>Dialog browser</span>
            </label>
        </div>
        <p class="text-[11px] text-up-text-muted mt-1.5">Printer PC dimuat otomatis oleh Print Agent. Jika dropdown kosong, pastikan agen berjalan di PC.</p>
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
