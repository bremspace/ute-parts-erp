<div class="p-3.5 rounded-2xl bg-white/[0.02] border border-white/10 space-y-2.5">
    <div class="flex flex-wrap items-center justify-between gap-2">
        <div>
            <p class="text-xs font-bold text-white">Varian Produk</p>
            <p class="text-[10px] text-ink-400">Tiap varian punya SKU &amp; harga sendiri. Atribut ditulis <span class="font-mono">Kunci=Nilai; Kunci2=Nilai2</span>.</p>
        </div>
        <button type="button" wire:click="addVariant('{{ $target }}')" class="px-3 py-1.5 rounded-lg bg-up-primary/15 hover:bg-up-primary/25 border border-up-primary/30 text-[11px] font-bold text-up-primary cursor-pointer">+ Tambah Varian</button>
    </div>

    @forelse($rows as $i => $v)
        <div class="grid grid-cols-2 md:grid-cols-6 gap-2 items-end p-2 rounded-xl bg-black/20 border border-white/5">
            <div class="col-span-1">
                <label class="block text-[10px] text-ink-400 mb-1">Nama Varian</label>
                <input type="text" wire:model="{{ $formKey }}.variants.{{ $i }}.nama_varian" class="w-full px-2 py-1.5 rounded-lg glass-input text-xs" placeholder="Hitam / 58mm" />
            </div>
            <div class="col-span-1">
                <label class="block text-[10px] text-ink-400 mb-1">SKU *</label>
                <input type="text" wire:model="{{ $formKey }}.variants.{{ $i }}.sku" class="w-full px-2 py-1.5 rounded-lg glass-input text-xs font-mono" placeholder="BTG-001-HIT" />
            </div>
            <div class="col-span-1">
                <label class="block text-[10px] text-ink-400 mb-1">Barcode</label>
                <input type="text" wire:model="{{ $formKey }}.variants.{{ $i }}.barcode" class="w-full px-2 py-1.5 rounded-lg glass-input text-xs font-mono" placeholder="opsional" />
            </div>
            <div class="col-span-2">
                <label class="block text-[10px] text-ink-400 mb-1">Atribut</label>
                <input type="text" wire:model="{{ $formKey }}.variants.{{ $i }}.atribut" class="w-full px-2 py-1.5 rounded-lg glass-input text-xs" placeholder="Warna=Hitam; Ukuran=58mm" />
            </div>
            <div class="col-span-1 flex items-end justify-end gap-1">
                <label class="inline-flex items-center gap-1 text-[10px] text-ink-300 cursor-pointer" title="Aktif">
                    <input type="checkbox" wire:model="{{ $formKey }}.variants.{{ $i }}.is_active" class="accent-up-mint" />
                    Aktif
                </label>
                <button type="button" wire:click="removeVariant({{ $i }}, '{{ $target }}')" class="px-2 py-1 rounded-lg bg-up-red/10 hover:bg-up-red/20 text-up-red text-[10px] font-bold cursor-pointer" title="Buang varian">✕</button>
            </div>
            <div class="col-span-3">
                <label class="block text-[10px] text-ink-400 mb-1">Harga Beli</label>
                <input type="text" wire:model="{{ $formKey }}.variants.{{ $i }}.harga_beli" class="w-full px-2 py-1.5 rounded-lg glass-input text-xs tabular-nums" placeholder="0" />
            </div>
            <div class="col-span-3">
                <label class="block text-[10px] text-ink-400 mb-1">Harga Jual</label>
                <input type="text" wire:model="{{ $formKey }}.variants.{{ $i }}.harga_jual_retail" class="w-full px-2 py-1.5 rounded-lg glass-input text-xs tabular-nums" placeholder="0" />
            </div>
        </div>
    @empty
        <p class="text-[10px] text-ink-400">Belum ada varian. Klik <strong class="text-white">+ Tambah Varian</strong> kalau produk ini punya beberapa SKU (warna/ukuran/kapasitas).</p>
    @endforelse
</div>
