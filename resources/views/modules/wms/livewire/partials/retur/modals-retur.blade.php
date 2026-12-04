{{-- MODAL: BUAT DRAFT RETUR DARI POOL KARANTINA --}}
@if($showPoolReturModal)
    <x-ui.modal wire:model.live="showPoolReturModal" title="Buat Draft Retur ke Supplier" subtitle="Siapkan draft dokumen sebelum dikirim ke supplier" maxWidth="lg">
        <div class="space-y-3.5 text-xs">
            <div>
                <label class="block font-semibold text-up-text-secondary mb-1.5">Supplier Tujuan *</label>
                <select wire:model.live="selectedPoolSupplierId" class="w-full px-3 py-2.5 rounded-xl bg-up-bg-muted border border-up-border text-base sm:text-xs font-semibold text-up-text min-h-[44px]">
                    <option value="">Pilih Supplier</option>
                    @foreach($suppliers as $s)
                        <option value="{{ $s->id }}">{{ $s->nama }} (Deposit: Rp {{ number_format($s->saldo_deposit, 0, ',', '.') }})</option>
                    @endforeach
                </select>
            </div>
            <div>
                <label class="block font-semibold text-up-text-secondary mb-1.5">Rencana Penyelesaian Klaim *</label>
                <select wire:model="poolMetodePengembalian" class="w-full px-3 py-2.5 rounded-xl bg-up-bg-muted border border-up-border text-base sm:text-xs font-semibold text-up-text min-h-[44px]">
                    <option value="saldo">Saldo Deposit Supplier</option>
                    <option value="utang">Potong Tagihan Hutang Dagang (AP)</option>
                    <option value="kas">Pengembalian Kas / Bank Langsung</option>
                </select>
            </div>
            <div>
                <label class="block font-semibold text-up-text-secondary mb-1.5">Alasan Retur / Surat Jalan *</label>
                <input type="text" wire:model="poolAlasan" placeholder="Contoh: Klaim garansi barang cacat" class="w-full px-3 py-2.5 rounded-xl bg-up-bg-muted border border-up-border text-base sm:text-xs text-up-text min-h-[44px]" />
            </div>
        </div>
        <x-slot:footer>
            <button type="button" wire:click="tutupModalPoolRetur" class="min-h-[44px] px-4 py-2 rounded-xl bg-up-bg-muted border border-up-border text-up-text font-semibold text-xs cursor-pointer">Batal</button>
            <button type="button" wire:click="simpanReturPoolSupplier" class="min-h-[44px] px-5 py-2 rounded-xl bg-up-primary text-white font-bold text-xs cursor-pointer">Buat Dokumen Draft Retur</button>
        </x-slot:footer>
    </x-ui.modal>
@endif

{{-- MODAL: DETAIL RETUR & PROSES 3 FASE --}}
@if($detailRetur)
    <x-ui.modal :show="true" title="{{ $detailRetur->no_return }}" subtitle="Dokumen Surat Pengantar &amp; Retur Pembelian" maxWidth="2xl" x-on:close-modal.window="$wire.tutupDetail()">
        <div class="space-y-4 text-xs">
            <div class="flex flex-wrap items-center justify-between gap-2">
                <x-ui.badge :status="str_replace('_', '-', $detailRetur->status)" />
                <a href="{{ route('wms.retur-pembelian.print', $detailRetur->id) }}" target="_blank" class="min-h-[38px] inline-flex items-center px-3 py-1.5 rounded-xl bg-up-red/15 border border-up-red/30 text-up-red font-bold text-xs">
                    Cetak Surat Pengantar
                </a>
            </div>

            <div class="grid grid-cols-2 sm:grid-cols-4 gap-2.5 p-3 rounded-xl bg-up-bg-muted border border-up-border">
                <div><span class="text-up-text-muted block text-[11px]">Supplier</span><strong class="text-up-text">{{ $detailRetur->supplier?->nama ?? '-' }}</strong></div>
                <div><span class="text-up-text-muted block text-[11px]">No. PO</span><strong class="font-mono text-up-text">{{ $detailRetur->purchaseOrder?->no_po ?? 'Pool Karantina' }}</strong></div>
                <div><span class="text-up-text-muted block text-[11px]">Tanggal</span><strong class="text-up-text">{{ $detailRetur->tanggal?->format('d/m/Y') ?? '-' }}</strong></div>
                <div><span class="text-up-text-muted block text-[11px]">Penyelesaian</span><strong class="uppercase text-up-mint">{{ $detailRetur->metode_pengembalian }}</strong></div>
            </div>

            <div class="rounded-xl border border-up-border divide-y divide-up-border overflow-hidden">
                @foreach($detailRetur->items as $dItem)
                    <div class="p-3 flex items-center justify-between gap-3 bg-up-bg-surface">
                        <div class="min-w-0">
                            <div class="font-bold text-up-text truncate">{{ $dItem->produk?->nama ?? '-' }}</div>
                            <div class="text-[11px] font-mono text-up-text-muted">SKU: {{ $dItem->produk?->sku ?? '-' }}</div>
                        </div>
                        <div class="text-right tabular-nums shrink-0">
                            <div class="font-bold text-up-text">{{ (int) $dItem->jumlah }} unit × Rp {{ number_format($dItem->harga_beli, 0, ',', '.') }}</div>
                            <div class="text-[11px] text-up-red font-bold">Subtotal: Rp {{ number_format($dItem->subtotal, 0, ',', '.') }}</div>
                        </div>
                    </div>
                @endforeach
            </div>

            <div class="p-3 rounded-xl bg-up-red/10 border border-up-red/25 flex items-center justify-between">
                <span class="font-bold text-up-text">Total Estimasi Nilai Klaim</span>
                <span class="font-bold text-base text-up-red tabular-nums">Rp {{ number_format($detailRetur->jumlah, 0, ',', '.') }}</span>
            </div>

            @if($detailRetur->status === 'draft')
                <div class="p-4 rounded-xl bg-up-primary/10 border border-up-primary/25 space-y-3">
                    <h4 class="font-bold text-up-text">Fase 1: Konfirmasi Pengiriman ke Supplier (In-Transit)</h4>
                    <div class="grid grid-cols-1 sm:grid-cols-3 gap-2.5">
                        <input type="text" wire:model="kirimEkspedisi" placeholder="Kurir / Ekspedisi" class="w-full px-3 py-2 rounded-xl bg-up-bg-surface border border-up-border text-base sm:text-xs text-up-text" />
                        <input type="text" wire:model="kirimNoResi" placeholder="Nomor Resi" class="w-full px-3 py-2 rounded-xl bg-up-bg-surface border border-up-border text-base sm:text-xs font-mono text-up-text" />
                        <input type="text" wire:model="kirimPenerimaVendor" placeholder="PIC / Penerima Vendor" class="w-full px-3 py-2 rounded-xl bg-up-bg-surface border border-up-border text-base sm:text-xs text-up-text" />
                    </div>
                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-2.5">
                        <select wire:model="kirimKebijakanRetur" class="w-full px-3 py-2 rounded-xl bg-up-bg-surface border border-up-border text-base sm:text-xs text-up-text">
                            <option value="faktur_asli">Faktur Asli PO</option>
                            <option value="harga_pasar">Harga Pasar Terkini</option>
                            <option value="tukar_unit">Tukar Unit Fisik Baru</option>
                        </select>
                        <input type="text" wire:model="kirimCatatan" placeholder="Catatan pengiriman" class="w-full px-3 py-2 rounded-xl bg-up-bg-surface border border-up-border text-base sm:text-xs text-up-text" />
                    </div>
                    <div class="flex flex-wrap gap-2">
                        <button type="button" wire:click="prosesKirimKeSupplier({{ $detailRetur->id }})" wire:confirm="Kirim barang fisik ke supplier?" class="flex-1 min-h-[44px] px-4 rounded-xl bg-up-primary text-white font-bold text-xs cursor-pointer">
                            Kirim Barang ke Supplier
                        </button>
                        <button type="button" wire:click="batalkanDraft({{ $detailRetur->id }})" wire:confirm="Batalkan draft retur ini?" class="min-h-[44px] px-4 rounded-xl bg-up-red/15 text-up-red border border-up-red/30 font-bold text-xs cursor-pointer">
                            Batalkan Draft
                        </button>
                    </div>
                </div>
            @elseif($detailRetur->status === 'dikirim')
                <div class="p-4 rounded-xl bg-up-mint/10 border border-up-mint/25 space-y-3">
                    <h4 class="font-bold text-up-text">Fase 2: Penerimaan Hasil Vendor</h4>
                    <div class="grid grid-cols-1 sm:grid-cols-3 gap-2">
                        <label class="p-2.5 rounded-xl border cursor-pointer flex items-center gap-2 {{ $hasilTipe === 'tukar_unit' ? 'bg-up-mint/20 border-up-mint text-up-text font-bold' : 'bg-up-bg-surface border-up-border text-up-text-secondary' }}">
                            <input type="radio" wire:model.live="hasilTipe" value="tukar_unit" /> <span>1. Tukar Unit Baru</span>
                        </label>
                        <label class="p-2.5 rounded-xl border cursor-pointer flex items-center gap-2 {{ $hasilTipe === 'finansial' ? 'bg-up-primary/20 border-up-primary text-up-text font-bold' : 'bg-up-bg-surface border-up-border text-up-text-secondary' }}">
                            <input type="radio" wire:model.live="hasilTipe" value="finansial" /> <span>2. Kompensasi Saldo</span>
                        </label>
                        <label class="p-2.5 rounded-xl border cursor-pointer flex items-center gap-2 {{ $hasilTipe === 'tolak' ? 'bg-up-red/20 border-up-red text-up-text font-bold' : 'bg-up-bg-surface border-up-border text-up-text-secondary' }}">
                            <input type="radio" wire:model.live="hasilTipe" value="tolak" /> <span>3. Klaim Ditolak</span>
                        </label>
                    </div>

                    @if($hasilTipe === 'tukar_unit')
                        @foreach($detailRetur->items as $dItem)
                            <div class="p-2.5 rounded-xl bg-up-bg-surface border border-up-border">
                                <div class="font-bold text-up-text mb-1">{{ $dItem->produk?->nama }} (Qty: {{ (int) $dItem->jumlah }})</div>
                                <input type="text" wire:model="hasilReplacementSn.{{ $dItem->produk_id }}" placeholder="Input SN baru (opsional)" class="w-full px-3 py-1.5 rounded-lg bg-up-bg-muted border border-up-border text-base sm:text-xs text-up-text" />
                            </div>
                        @endforeach
                    @elseif($hasilTipe === 'finansial')
                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                            <select wire:model="hasilFinansialMetode" class="w-full px-3 py-2 rounded-xl bg-up-bg-surface border border-up-border text-base sm:text-xs text-up-text">
                                <option value="saldo">Saldo Deposit Supplier</option>
                                <option value="utang">Potong Utang Berjalan (AP)</option>
                                <option value="kas">Kas / Transfer Bank</option>
                            </select>
                            <input type="number" step="any" wire:model.live="hasilFinansialRealisasi" placeholder="Nominal realisasi (Rp)" class="w-full px-3 py-2 rounded-xl bg-up-bg-surface border border-up-border text-base sm:text-xs font-bold tabular-nums text-up-text" />
                        </div>
                    @elseif($hasilTipe === 'tolak')
                        <select wire:model="tolakOpsiBarang" class="w-full px-3 py-2 rounded-xl bg-up-bg-surface border border-up-border text-base sm:text-xs text-up-text">
                            <option value="kembali_ke_toko">Barang Dikembalikan ke Toko</option>
                            <option value="scrap_vendor">Dimusnahkan / Scrap Vendor</option>
                        </select>
                    @endif

                    <input type="text" wire:model="hasilCatatan" placeholder="Catatan hasil penyelesaian vendor..." class="w-full px-3 py-2 rounded-xl bg-up-bg-surface border border-up-border text-base sm:text-xs text-up-text" />
                    <button type="button" wire:click="prosesHasilVendor({{ $detailRetur->id }})" wire:confirm="Konfirmasi selesaikan retur ini?" class="w-full min-h-[44px] rounded-xl bg-up-mint text-ink-950 font-bold text-xs cursor-pointer">
                        Simpan Hasil Penerimaan &amp; Selesaikan Retur
                    </button>
                </div>
            @else
                <div class="p-3 rounded-xl bg-up-mint/10 border border-up-mint/25 text-up-mint font-semibold">
                    Retur Telah Selesai — Realisasi: Rp {{ number_format($detailRetur->nilai_realisasi ?? $detailRetur->jumlah, 0, ',', '.') }} ({{ strtoupper($detailRetur->metode_pengembalian) }})
                </div>
            @endif
        </div>

        <x-slot:footer>
            <button type="button" wire:click="tutupDetail" class="min-h-[44px] px-5 py-2 rounded-xl bg-up-bg-muted border border-up-border text-up-text font-bold text-xs cursor-pointer">
                Tutup
            </button>
        </x-slot:footer>
    </x-ui.modal>
@endif

{{-- MODAL: TAMBAH RETUR PEMBELIAN DARI PO --}}
@if($showCreateModal)
    <x-ui.modal wire:model.live="showCreateModal" title="Buat Retur Pembelian dari PO" subtitle="Pilih PO berstatus diterima untuk mengembalikan unit ke supplier." maxWidth="3xl">
        <div class="space-y-4 text-xs">
            <div>
                <label class="block font-semibold text-up-text-secondary mb-1">Pilih Dokumen PO *</label>
                <select wire:model.live="selectedPoId" class="w-full px-3 py-2.5 rounded-xl bg-up-bg-muted border border-up-border text-base sm:text-xs font-semibold text-up-text min-h-[44px]">
                    <option value="">-- Pilih Purchase Order --</option>
                    @foreach($poSiapRetur as $p)
                        <option value="{{ $p->id }}">{{ $p->no_po }} — {{ $p->supplier?->nama ?? 'Tanpa Supplier' }} (Rp {{ number_format($p->total, 0, ',', '.') }})</option>
                    @endforeach
                </select>
            </div>

            @if(!empty($itemInputs))
                <div class="rounded-xl border border-up-border divide-y divide-up-border overflow-hidden">
                    @foreach($itemInputs as $idx => $input)
                        <div class="p-3 bg-up-bg-muted space-y-2">
                            <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-2">
                                <div>
                                    <div class="font-bold text-up-text">{{ $input['produk_nama'] }}</div>
                                    <div class="text-[11px] text-up-text-muted">Qty PO: {{ $input['qty_po'] }} · Harga: Rp {{ number_format($input['harga_beli'], 0, ',', '.') }}</div>
                                </div>
                                <input type="number" step="1" min="0" max="{{ $input['qty_po'] }}" wire:model="itemInputs.{{ $idx }}.jumlah" class="w-24 px-2.5 py-2 rounded-lg bg-up-bg-surface border border-up-border text-base sm:text-xs font-bold text-center text-up-text" />
                            </div>
                            @if((float)($itemInputs[$idx]['jumlah'] ?? 0) > 0)
                                <input type="text" wire:model="itemInputs.{{ $idx }}.sn_raw" placeholder="Nomor Seri SN (opsional, pisah koma)" class="w-full px-3 py-1.5 rounded-lg bg-up-bg-surface border border-up-border text-base sm:text-xs text-up-text" />
                            @endif
                        </div>
                    @endforeach
                </div>

                <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                    <div>
                        <label class="block font-semibold text-up-text-secondary mb-1">Metode Pengembalian *</label>
                        <select wire:model="metodePengembalian" class="w-full px-3 py-2.5 rounded-xl bg-up-bg-muted border border-up-border text-base sm:text-xs text-up-text min-h-[44px]">
                            <option value="saldo">Saldo Deposit Supplier</option>
                            <option value="utang">Potong Utang PO (AP)</option>
                            <option value="kas">Kas / Transfer Bank</option>
                        </select>
                    </div>
                    <div>
                        <label class="block font-semibold text-up-text-secondary mb-1">Alasan Retur *</label>
                        <input type="text" wire:model="alasan" placeholder="Contoh: Barang rusak saat unboxing" class="w-full px-3 py-2.5 rounded-xl bg-up-bg-muted border border-up-border text-base sm:text-xs text-up-text min-h-[44px]" />
                    </div>
                </div>
            @endif
        </div>

        <x-slot:footer>
            <button type="button" wire:click="tutupModalTambah" class="min-h-[44px] px-4 py-2 rounded-xl bg-up-bg-muted border border-up-border text-up-text font-semibold text-xs cursor-pointer">Batal</button>
            @if(!empty($itemInputs))
                <button type="button" wire:click="simpanRetur" class="min-h-[44px] px-5 py-2 rounded-xl bg-up-primary text-white font-bold text-xs cursor-pointer">Simpan Draft Retur</button>
            @endif
        </x-slot:footer>
    </x-ui.modal>
@endif
