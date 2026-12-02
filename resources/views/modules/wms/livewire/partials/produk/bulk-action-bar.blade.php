@if(count($selectedProdukIds) > 0)
    <div class="ui-v2 p-3.5 rounded-2xl bg-up-primary/10 border border-up-primary/30 flex flex-col xl:flex-row xl:items-center justify-between gap-3">
        <div class="flex flex-wrap items-center gap-2.5">
            <span class="px-2.5 py-1 rounded-full bg-up-primary text-white text-xs font-bold tabular-nums">
                {{ count($selectedProdukIds) }} produk terpilih
            </span>
            @if(count($selectedProdukIds) < $produks->total())
                <button
                    type="button"
                    wire:click="selectAllMatching"
                    class="text-xs text-up-primary hover:underline font-semibold cursor-pointer min-h-[36px] px-1"
                >
                    Pilih semua {{ number_format($produks->total(), 0, ',', '.') }} produk yang cocok
                </button>
            @endif
        </div>

        <div class="flex flex-wrap items-center gap-2">
            <button
                type="button"
                wire:click="openBulkEditModal"
                class="min-h-[44px] sm:min-h-[36px] px-3 py-1.5 rounded-xl bg-up-primary hover:bg-up-primary-dark text-white text-xs font-bold cursor-pointer"
            >
                Bulk Edit
            </button>
            <button
                type="button"
                wire:click="openFindReplaceModal"
                class="min-h-[44px] sm:min-h-[36px] px-3 py-1.5 rounded-xl bg-up-bg-surface hover:bg-up-bg-hover border border-up-border text-up-text text-xs font-semibold cursor-pointer"
            >
                Find &amp; Replace
            </button>
            <button
                type="button"
                wire:click="salinHargaTerpilih"
                class="min-h-[44px] sm:min-h-[36px] px-3 py-1.5 rounded-xl bg-up-bg-surface hover:bg-up-bg-hover border border-up-border text-up-text text-xs font-semibold cursor-pointer"
            >
                Salin Daftar Cepat
            </button>
            <button
                type="button"
                wire:click="openSalinDataModal"
                class="min-h-[44px] sm:min-h-[36px] px-3 py-1.5 rounded-xl bg-up-mint/15 hover:bg-up-mint/25 border border-up-mint/30 text-up-mint text-xs font-bold cursor-pointer"
            >
                Kustom Salin WA/TSV
            </button>
            <button
                type="button"
                wire:click="exportTerpilih"
                class="min-h-[44px] sm:min-h-[36px] px-3 py-1.5 rounded-xl bg-up-bg-surface hover:bg-up-bg-hover border border-up-border text-up-text text-xs font-semibold cursor-pointer"
            >
                Export Terpilih
            </button>
            <button
                type="button"
                wire:click="cetakBarcodeTerpilih"
                class="min-h-[44px] sm:min-h-[36px] px-3 py-1.5 rounded-xl bg-up-bg-surface hover:bg-up-bg-hover border border-up-border text-up-text text-xs font-semibold cursor-pointer"
            >
                Cetak Label
            </button>
            <button
                type="button"
                wire:click="autoKlasifikasiAbcTerpilih"
                class="min-h-[44px] sm:min-h-[36px] px-3 py-1.5 rounded-xl bg-up-bg-surface hover:bg-up-bg-hover border border-up-border text-up-text text-xs font-semibold cursor-pointer"
            >
                Analisis ABC
            </button>
            <button
                type="button"
                wire:click="bulkSetStatus(true)"
                class="min-h-[44px] sm:min-h-[36px] px-3 py-1.5 rounded-xl bg-up-mint/15 hover:bg-up-mint/25 border border-up-mint/30 text-up-mint text-xs font-semibold cursor-pointer"
            >
                Aktifkan
            </button>
            <button
                type="button"
                wire:click="bulkSetStatus(false)"
                class="min-h-[44px] sm:min-h-[36px] px-3 py-1.5 rounded-xl bg-up-amber/15 hover:bg-up-amber/25 border border-up-amber/30 text-up-amber text-xs font-semibold cursor-pointer"
            >
                Nonaktifkan
            </button>
            @if(isSuperAdminOrOwner())
                <button
                    type="button"
                    wire:click="hapusProdukMasal"
                    wire:confirm="Yakin hapus atau nonaktifkan {{ count($selectedProdukIds) }} produk terpilih?"
                    class="min-h-[44px] sm:min-h-[36px] px-3 py-1.5 rounded-xl bg-up-red/15 hover:bg-up-red/25 border border-up-red/30 text-up-red text-xs font-bold cursor-pointer"
                >
                    Hapus
                </button>
            @endif
            <button
                type="button"
                wire:click="clearSelected"
                class="min-h-[44px] sm:min-h-[36px] px-3 py-1.5 rounded-xl bg-up-bg-surface hover:bg-up-bg-hover border border-up-border text-up-text-secondary text-xs font-semibold cursor-pointer"
            >
                Batal Pilih
            </button>
        </div>
    </div>
@endif
