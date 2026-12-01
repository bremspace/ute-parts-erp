{{-- [AUDIT] Peta Printer — satu default per jenis cetak --}}
@php
    $petaPrinter = [
        ['field' => 'printer_struk', 'label' => '🧾 Struk Kasir / POS', 'ket' => '58mm & 80mm, faktur transaksi', 'warna' => 'up-mint'],
        ['field' => 'printer_label_qr', 'label' => '🏷️ Label Barcode / QR SKU', 'ket' => 'Label produk 33×15mm dll', 'warna' => 'up-primary'],
        ['field' => 'printer_label_pengiriman', 'label' => '📦 Label Pengiriman', 'ket' => 'Label ekspedisi / resi', 'warna' => 'up-amber'],
        ['field' => 'printer_wms_doc', 'label' => '📄 Dokumen WMS', 'ket' => 'PO, GRN, berita acara', 'warna' => 'up-cyan'],
        ['field' => 'printer_slip_gaji', 'label' => '💰 Slip Gaji', 'ket' => 'Payroll & komisi karyawan', 'warna' => 'up-mint'],
        ['field' => 'printer_laporan', 'label' => '📊 Laporan Keuangan', 'ket' => 'Laporan, pajak, audit', 'warna' => 'up-primary'],
    ];
@endphp
<x-prism.glass-card title="Peta Printer (Default per Jenis Cetak)"
                    subtitle="Pilih printer untuk masing-masing jenis dokumen. Centang satu lalu Simpan — tidak perlu set ulang saat cetak.">
    <div class="space-y-2">
        @foreach($petaPrinter as $p)
            <div class="flex flex-col sm:flex-row sm:items-center gap-2 p-2.5 rounded-xl bg-white/[0.02] border border-white/5">
                <div class="sm:w-56 shrink-0">
                    <p class="text-xs font-bold text-white">{{ $p['label'] }}</p>
                    <p class="text-[10px] text-ink-400">{{ $p['ket'] }}</p>
                </div>
                <div class="flex items-center gap-2 flex-1 min-w-0">
                    @php $pval = (string) ($printerForm[$p['field']] ?? ''); @endphp
                    <select wire:model.live="printerForm.{{ $p['field'] }}"
                            class="flex-1 min-w-0 px-3 py-2 rounded-xl glass-input text-xs text-white bg-ink-900/60 border border-white/10">
                        <option value="">— Pakai printer default browser —</option>
                        @if($pval !== '' && ! in_array($pval, $detectedPrinters, true))
                            <option value="{{ $pval }}" class="bg-ink-900 text-white">{{ $pval }} (tersimpan)</option>
                        @endif
                        @foreach($detectedPrinters as $pn)
                            <option value="{{ $pn }}" class="bg-ink-900 text-white">{{ $pn }}</option>
                        @endforeach
                    </select>
                </div>
            </div>
        @endforeach
    </div>

    <div class="mt-3 p-3 rounded-xl bg-white/[0.02] border border-white/5">
        <label class="block text-xs font-bold text-white mb-1">Mode Cetak Struk</label>
        <div class="flex flex-wrap gap-3 text-xs">
            <label class="flex items-center gap-1.5 cursor-pointer">
                <input type="radio" wire:model.live="printerForm.thermal_print_mode" value="direct" class="accent-up-mint">
                <span>Langsung (ESC/POS) — <span class="text-ink-400">printer thermal 58/80mm</span></span>
            </label>
            <label class="flex items-center gap-1.5 cursor-pointer">
                <input type="radio" wire:model.live="printerForm.thermal_print_mode" value="html" class="accent-up-mint">
                <span>HTML via QZ — <span class="text-ink-400">printer inkjet/laser biasa (mis. Brother)</span></span>
            </label>
            <label class="flex items-center gap-1.5 cursor-pointer">
                <input type="radio" wire:model.live="printerForm.thermal_print_mode" value="agent" class="accent-up-mint">
                <span>Agen Lokal — <span class="text-ink-400">tanpa QZ/key, pilih printer per jenis</span></span>
            </label>
            <label class="flex items-center gap-1.5 cursor-pointer">
                <input type="radio" wire:model.live="printerForm.thermal_print_mode" value="browser" class="accent-up-mint">
                <span>Dialog Browser — <span class="text-ink-400">pilih printer manual</span></span>
            </label>
        </div>
        <p class="text-[10px] text-ink-400 mt-1">⚠ Printer seperti Brother DCP-T730DW bukan thermal — pilih <strong>Agen Lokal</strong>, <strong>HTML via QZ</strong>, atau <strong>Dialog Browser</strong>, jangan "Langsung".</p>
    </div>

    <div class="mt-3 flex flex-wrap items-center gap-2">
        <button type="button" wire:click="simpanPengaturanPrinter" wire:loading.attr="disabled"
                class="px-5 py-2.5 rounded-xl bg-up-mint hover:opacity-90 text-ink-950 font-bold text-xs cursor-pointer disabled:opacity-50">
            <span wire:loading.remove wire:target="simpanPengaturanPrinter">💾 Simpan Peta Printer</span>
            <span wire:loading wire:target="simpanPengaturanPrinter">Menyimpan…</span>
        </button>
        <button type="button" wire:click="deteksiPrinter" wire:loading.attr="disabled"
                class="px-4 py-2.5 rounded-xl bg-white/5 hover:bg-white/10 text-ink-200 font-bold text-xs border border-white/10 cursor-pointer disabled:opacity-50">
            🔍 Deteksi Server
        </button>
        <div x-data="{ status: '', busy: false, async refresh(){ if (!window.PrintAgent) return; try { const list = await window.PrintAgent.printers(); if (list.length) $wire.setClientPrinters(list); status = list.length + ' printer dari Agen'; } catch (e) { status = ''; } } }" class="contents" x-init="refresh()">
            <button type="button" :disabled="busy" @click="
                busy = true;
                try {
                    const list = await window.PrintAgent.printers();
                    $wire.setClientPrinters(list);
                    status = list.length + ' printer dari Agen';
                } catch (e) { status = e.message; }
                finally { busy = false; }
            "
            class="px-4 py-2.5 rounded-xl bg-up-primary/15 hover:bg-up-primary/25 text-up-primary border border-up-primary/30 font-bold text-xs cursor-pointer disabled:opacity-50">
                <span x-text="busy ? 'Deteksi Agen...' : '⚡ Deteksi Printer Agen'"></span>
            </button>
            <span class="text-[10px] w-full" :class="status.includes('printer') ? 'text-up-mint' : 'text-up-amber'" x-text="status"></span>
        </div>
        <span class="text-[10px] text-ink-400">Klik <strong>Deteksi</strong> dulu untuk mengisi dropdown dari printer yang terpasang.</span>
    </div>

    <p class="mt-2 text-[10px] text-ink-400">
        💡 <strong>Cara pakai:</strong> Struk 58mm/80mm memakai printer baris pertama. Label memakai baris kedua/ketiga.
        Klik <strong>Simpan Peta Printer</strong> sekali — semua pilihan tersimpan. KosongkanMeans fallback ke dialog cetak browser.
    </p>
</x-prism.glass-card>
