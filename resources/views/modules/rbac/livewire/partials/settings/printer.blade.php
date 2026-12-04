{{-- Partial Tab: Printer, Struk & Format Cetak Dokumen --}}
<div class="space-y-6">
    @if(!$standalonePrinter)
        <div class="flex items-center gap-2 border-b border-slate-200 dark:border-slate-800 pb-3 overflow-x-auto scrollbar-none flex-nowrap w-full min-w-0">
            @php
                $printerTabs = [
                    'struk' => 'Template Struk & Faktur',
                    'label' => 'Label Barcode & QR SKU',
                    'wms_doc' => 'Dokumen WMS (PO & GRN)',
                    'hr_slip' => 'Slip Gaji HR & Payroll',
                    'laporan' => 'Laporan Keuangan & Pajak',
                    'pengiriman' => 'Label Pengiriman Ekspedisi',
                ];
            @endphp
            @foreach($printerTabs as $pKey => $pLabel)
                <button type="button"
                        wire:click="$set('printerSubTab', '{{ $pKey }}')"
                        class="flex-shrink-0 px-3.5 py-2.5 rounded-xl text-xs font-bold transition-colors cursor-pointer whitespace-nowrap {{ $printerSubTab === $pKey ? 'bg-up-primary text-white shadow-sm' : 'bg-slate-100 dark:bg-slate-800 text-slate-600 dark:text-slate-300 hover:bg-slate-200 dark:hover:bg-slate-700' }}">
                    {{ $pLabel }}
                </button>
            @endforeach
        </div>
    @endif

    @include('partials.peta-printer', ['detectedPrinters' => $detectedPrinters])

    @if(in_array($printerSubTab, ['struk', 'label'], true))
        @include('modules.rbac.livewire.partials.settings.printer.struk-label')
    @elseif(in_array($printerSubTab, ['wms_doc', 'hr_slip'], true))
        @include('modules.rbac.livewire.partials.settings.printer.docs')
    @elseif(in_array($printerSubTab, ['laporan', 'pengiriman'], true))
        @include('modules.rbac.livewire.partials.settings.printer.laporan-pengiriman')
    @endif
</div>
