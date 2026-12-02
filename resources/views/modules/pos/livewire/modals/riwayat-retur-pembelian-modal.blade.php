@if($showReturPembelianModal)
    <div
        class="fixed inset-0 z-50 flex items-end sm:items-center justify-center bg-slate-950/75 p-0 sm:p-4"
        role="dialog"
        aria-modal="true"
        aria-labelledby="retur-pembelian-title"
    >
        <div class="w-full max-w-2xl bg-up-bg-surface border border-up-border rounded-t-3xl sm:rounded-2xl relative max-h-[92dvh] sm:max-h-[90dvh] flex flex-col shadow-2xl overflow-hidden">
            {{-- Mobile sheet handle --}}
            <div class="sm:hidden flex justify-center pt-2.5 pb-1 shrink-0" aria-hidden="true">
                <div class="w-10 h-1 rounded-full bg-up-border"></div>
            </div>

            {{-- Header --}}
            <div class="flex items-center justify-between px-5 sm:px-6 pt-3 sm:pt-5 pb-3.5 border-b border-up-border gap-3 shrink-0">
                <div class="min-w-0">
                    <div class="flex items-center gap-2 flex-wrap">
                        <span class="px-2 py-0.5 rounded bg-sky-500/12 text-sky-700 dark:text-sky-300 font-bold text-[11px] uppercase">↩ Retur Pembelian</span>
                        <h3 id="retur-pembelian-title" class="text-base font-bold text-up-text truncate">Retur PO {{ $returNoPo }}</h3>
                    </div>
                    <p class="text-xs text-up-text-muted mt-0.5">Supplier: {{ $returSupplierNama }} · Pilih item dengan jumlah retur &gt; 0</p>
                </div>
                <button
                    type="button"
                    wire:click="tutupModalReturPembelian"
                    class="min-w-[44px] min-h-[44px] flex items-center justify-center text-up-text-muted hover:text-up-text cursor-pointer rounded-xl hover:bg-up-bg-muted shrink-0 transition-colors"
                    aria-label="Tutup modal"
                >
                    <svg class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.75" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12"/></svg>
                </button>
            </div>

            {{-- Body --}}
            <div class="overflow-y-auto flex-1 px-5 sm:px-6 py-4 space-y-4">
                <div>
                    <h4 class="text-xs font-semibold text-up-text-secondary mb-2">Item Barang PO yang Dapat Diretur:</h4>
                    <div class="rounded-xl border border-up-border overflow-x-auto">
                        <table class="w-full text-left text-xs min-w-[520px]">
                            <thead>
                                <tr class="border-b border-up-border text-up-text-muted text-[11px] bg-up-bg-muted/60 whitespace-nowrap">
                                    <th class="py-2 px-3 font-semibold">Produk</th>
                                    <th class="py-2 px-3 font-semibold text-center">Sisa Retur</th>
                                    <th class="py-2 px-3 font-semibold text-center">Stok</th>
                                    <th class="py-2 px-3 font-semibold text-right">Harga Beli</th>
                                    <th class="py-2 px-3 font-semibold text-center w-[120px]">Jumlah Retur</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-up-border-subtle">
                                @foreach($returItems as $poItemId => $item)
                                    <tr class="{{ ($item['sisa_bisa_retur'] ?? 0) <= 0 ? 'opacity-50' : '' }}">
                                        <td class="py-2.5 px-3">
                                            <div class="text-up-text font-medium">{{ $item['produk_nama'] }}</div>
                                            <div class="text-[11px] text-up-text-muted font-mono">
                                                {{ $item['sku'] }} · PO: {{ $item['qty_po'] }} · Sudah retur: {{ $item['sudah_retur'] }}
                                            </div>
                                            @error("returItems.{$poItemId}.jumlah_retur")
                                                <div class="text-rose-600 dark:text-rose-400 text-[11px] font-semibold mt-1">{{ $message }}</div>
                                            @enderror
                                        </td>
                                        <td class="py-2.5 px-3 text-center text-sky-600 dark:text-sky-400 tabular-nums font-bold">{{ $item['sisa_bisa_retur'] }}</td>
                                        <td class="py-2.5 px-3 text-center tabular-nums {{ $item['stok_tersedia'] <= 0 ? 'text-rose-600 dark:text-rose-400 font-bold' : 'text-up-text-secondary' }}">{{ $item['stok_tersedia'] }}</td>
                                        <td class="py-2.5 px-3 text-right text-up-text-secondary tabular-nums">Rp {{ number_format($item['harga_beli'], 0, ',', '.') }}</td>
                                        <td class="py-2.5 px-3 text-center">
                                            @if(($item['sisa_bisa_retur'] ?? 0) > 0)
                                                <input
                                                    type="number"
                                                    wire:model.live.debounce.300ms="returItems.{{ $poItemId }}.jumlah_retur"
                                                    min="0"
                                                    max="{{ $item['sisa_bisa_retur'] }}"
                                                    step="1"
                                                    class="ui-input-native w-full px-2 py-2 rounded-lg text-base sm:text-xs font-bold text-up-text bg-up-bg-input border border-up-border text-center min-h-[44px] focus:ring-2 focus:ring-sky-500/40 focus:outline-none"
                                                    aria-label="Jumlah retur {{ $item['produk_nama'] }}"
                                                />
                                            @else
                                                <span class="text-[11px] text-up-text-muted font-bold uppercase">Habis / Sudah Diretur</span>
                                            @endif
                                        </td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                </div>

                @php
                    $estimasiRetur = 0;
                    foreach ($returItems as $item) {
                        $estimasiRetur += ((float) ($item['harga_beli'] ?? 0)) * ((float) ($item['jumlah_retur'] ?? 0));
                    }
                @endphp
                <div class="p-3.5 rounded-xl bg-sky-500/[0.08] border border-sky-500/25 flex items-center justify-between text-xs">
                    <span class="font-bold text-sky-700 dark:text-sky-300">Estimasi Nilai Retur</span>
                    <span class="font-bold tabular-nums text-up-text text-base">Rp {{ number_format($estimasiRetur, 0, ',', '.') }}</span>
                </div>

                <div class="grid grid-cols-1 sm:grid-cols-3 gap-2">
                    @foreach([
                        ['val' => 'utang', 'title' => 'Kurangi Utang', 'desc' => 'Sisa utang PO dipotong retur'],
                        ['val' => 'saldo', 'title' => 'Saldo Supplier', 'desc' => 'Jadi deposit untuk PO berikutnya'],
                        ['val' => 'kas', 'title' => 'Kas Kembali', 'desc' => 'Dana langsung masuk kas laci'],
                    ] as $opt)
                        <label class="relative flex cursor-pointer">
                            <input type="radio" wire:model.live="returMetodePengembalian" value="{{ $opt['val'] }}" class="peer sr-only" />
                            <div class="w-full p-3 rounded-xl border border-up-border bg-up-bg-muted/60 peer-checked:border-sky-500 peer-checked:bg-sky-500/12 text-xs font-semibold transition-colors active:scale-[0.98] min-h-[56px]">
                                <div class="font-bold text-up-text">{{ $opt['title'] }}</div>
                                <div class="text-[11px] text-up-text-muted mt-0.5">{{ $opt['desc'] }}</div>
                            </div>
                        </label>
                    @endforeach
                </div>
                @error('returMetodePengembalian')
                    <div class="text-rose-600 dark:text-rose-400 text-[11px] font-semibold">{{ $message }}</div>
                @enderror

                <div>
                    <label for="returAlasan" class="text-xs font-semibold text-up-text-secondary block mb-1.5">Alasan Retur ke Supplier <span class="text-rose-600 dark:text-rose-400">*</span></label>
                    <textarea
                        wire:model.live.debounce.300ms="returAlasan"
                        id="returAlasan"
                        rows="2"
                        placeholder="Contoh: Barang rusak saat QC, LCD tidak menyala, salah kirim varian..."
                        class="ui-input-native w-full px-3.5 py-2.5 rounded-xl bg-up-bg-input text-base sm:text-xs font-medium text-up-text border border-up-border min-h-[44px] focus:ring-2 focus:ring-sky-500/40 focus:outline-none"
                    ></textarea>
                    @error('returAlasan')
                        <div class="text-rose-600 dark:text-rose-400 text-[11px] font-semibold mt-1">{{ $message }}</div>
                    @enderror
                </div>
            </div>

            {{-- Footer --}}
            <div class="px-5 sm:px-6 pt-3.5 pb-[max(0.875rem,env(safe-area-inset-bottom))] border-t border-up-border bg-up-bg-surface flex flex-col-reverse sm:flex-row justify-end items-stretch sm:items-center gap-2 shrink-0">
                <button type="button" wire:click="tutupModalReturPembelian" class="w-full sm:w-auto px-5 py-2.5 rounded-xl bg-up-bg-muted hover:bg-up-bg-hover border border-up-border text-up-text font-semibold text-xs cursor-pointer transition-colors min-h-[44px] flex items-center justify-center active:scale-95">
                    Batal
                </button>
                <button
                    type="button"
                    wire:click="prosesSimpanReturPembelian"
                    wire:loading.attr="disabled"
                    wire:target="prosesSimpanReturPembelian"
                    class="w-full sm:w-auto px-5 py-2.5 rounded-xl bg-sky-600 hover:bg-sky-700 disabled:opacity-50 text-white font-bold text-xs cursor-pointer flex items-center justify-center gap-1.5 shadow-sm min-h-[44px] transition-colors active:scale-95"
                    title="Eksekusi Retur Pembelian"
                >
                    <span wire:loading.remove wire:target="prosesSimpanReturPembelian">↩ Eksekusi Retur</span>
                    <span wire:loading wire:target="prosesSimpanReturPembelian" class="inline-flex items-center gap-1.5">
                        <svg class="animate-spin h-3.5 w-3.5" viewBox="0 0 24 24" aria-hidden="true"><circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4" fill="none"></circle><path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8v8H4z"></path></svg>
                        <span>Memproses...</span>
                    </span>
                </button>
            </div>
        </div>
    </div>
@endif
