<div class="grid grid-cols-1 md:grid-cols-2 gap-6">
    {{-- Ekspor Master Produk --}}
    <div class="p-5 sm:p-6 rounded-2xl bg-up-bg-surface border border-up-border space-y-4">
        <div class="space-y-1">
            <h2 class="text-sm font-bold text-up-text">Ekspor Master Data Katalog Produk</h2>
            <p class="text-xs text-up-text-secondary leading-relaxed">
                Unduh seluruh data produk, SKU varian, harga tier membership, tipe HP kompatibel, dan saldo stok gudang aktif. Struktur identik dengan template impor resmi sehingga siap diedit massal dan diimpor kembali.
            </p>
        </div>

        <div class="space-y-3 pt-1">
            <button type="button"
                    wire:click="exportData('xlsx')"
                    class="w-full min-h-[44px] py-2.5 px-4 rounded-xl bg-up-primary hover:bg-up-primary/90 text-white font-bold text-xs transition-colors flex items-center justify-between cursor-pointer">
                <span>Ekspor Data Master Produk (.xlsx)</span>
                <span class="font-mono">Unduh .XLSX &darr;</span>
            </button>

            <button type="button"
                    wire:click="exportData('csv')"
                    class="w-full min-h-[44px] py-2.5 px-4 rounded-xl bg-up-bg-muted hover:bg-up-bg-hover border border-up-border text-up-text font-bold text-xs transition-colors flex items-center justify-between cursor-pointer">
                <span>Ekspor Data Master Produk (.csv)</span>
                <span class="font-mono text-up-text-secondary">Unduh .CSV &darr;</span>
            </button>

            <a href="/api/wms/produk/import/template"
               class="w-full min-h-[44px] py-2.5 px-4 rounded-xl bg-up-primary/10 hover:bg-up-primary/20 border border-up-primary/30 text-up-primary font-bold text-xs transition-colors flex items-center justify-between cursor-pointer">
                <span>Template Import Resmi (.xlsx)</span>
                <span class="font-mono">Unduh Template &darr;</span>
            </a>
        </div>
    </div>

    {{-- Petunjuk Pengisian --}}
    <div class="p-5 sm:p-6 rounded-2xl bg-up-bg-surface border border-up-border space-y-4">
        <div class="space-y-1">
            <h2 class="text-sm font-bold text-up-text">Struktur Kolom Wajib Template</h2>
            <p class="text-xs text-up-text-secondary">Format kolom yang diterima oleh sistem parser WMS:</p>
        </div>

        <div class="space-y-3 text-xs text-up-text-secondary">
            <div class="p-3 rounded-xl bg-up-bg-muted border border-up-border font-mono text-[11px] text-emerald-700 dark:text-up-mint break-all">
                sku, nama, satuan, harga_beli, harga_jual, brand, kategori, sub_kategori, tipe_hp, gudang, rak, stok_awal
            </div>
            <p class="text-xs text-up-text-secondary leading-relaxed">
                Kolom selain SKU, Nama, dan Harga bersifat fleksibel. Kolom yang dikosongkan akan dialokasikan otomatis ke master default bawaan sistem (Rak Default, Gudang Utama, pcs, OEM, Original).
            </p>
        </div>
    </div>
</div>
