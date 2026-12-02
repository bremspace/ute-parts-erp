{{-- Reusable Thermal Printer Hardware section — disederhanakan --}}
{{-- Usage: @include('partials.printer-hardware-section', ['form' => 'strukForm', 'label' => 'Struk']) --}}
@php
    $f = $form ?? 'strukForm';
    $label = $label ?? 'Cetak';
@endphp
<div class="pt-4 border-t border-white/5 space-y-2">
    <p class="text-xs font-bold text-white uppercase tracking-wider">Printer — {{ $label }}</p>
    <input type="text" wire:model.live.debounce.300ms="{{ $f }}.thermal_printer_name"
           class="ui-input-native w-full min-h-[44px] sm:min-h-[40px] px-3 py-2 rounded-xl bg-up-bg-input text-base sm:text-sm text-up-text border border-up-border focus:border-up-primary focus:ring-2 focus:ring-up-primary/20 outline-none"
           placeholder="Nama printer (diisi otomatis dari Peta Printer)">
    <p class="text-[11px] text-ink-400">Diisi otomatis lewat <strong>Peta Printer</strong> di atas. Kosongkan untuk memakai printer default browser.</p>

    @if(isset(${$f}['thermal_auto_print']))
        <label class="flex items-center gap-2 p-2.5 rounded-xl border border-white/5 bg-white/[0.02] cursor-pointer">
            <input type="checkbox" wire:model.live="{{ $f }}.thermal_auto_print" class="rounded border-white/20 text-up-primary w-4 h-4">
            <span class="text-xs font-medium text-white"><strong>Auto-Print</strong> — cetak otomatis setelah transaksi berhasil</span>
        </label>
    @endif
</div>
