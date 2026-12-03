{{-- MODAL: BUAT PO --}}
@if($showPoModal)
    <x-ui.modal wire:model.live="showPoModal" title="Buat Purchase Order (PO)" subtitle="Input pemesanan barang ke supplier dan estimasi biaya" maxWidth="3xl">
        <div class="space-y-4">
            @if($errors->any())
                <div class="p-3 rounded-xl bg-up-red/10 border border-up-red/30 text-xs text-up-red space-y-1">
                    <p class="font-bold">Data PO Belum Lengkap:</p>
                    <ul class="list-disc list-inside text-[11px]">
                        @foreach($errors->all() as $err)
                            <li>{{ $err }}</li>
                        @endforeach
                    </ul>
                </div>
            @endif

            <div class="grid grid-cols-1 sm:grid-cols-2 gap-3.5">
                <div>
                    <div class="flex items-center justify-between mb-1.5">
                        <label class="text-xs font-semibold text-up-text-secondary">Supplier *</label>
                        <button type="button" wire:click="$set('showSupplierModal', true)" class="text-[11px] text-up-mint hover:underline font-bold cursor-pointer">+ Supplier Baru</button>
                    </div>
                    <select wire:model.live="poForm.supplier_id" class="w-full px-3 py-2.5 rounded-xl bg-up-bg-muted border border-up-border text-base sm:text-xs font-medium text-up-text min-h-[44px]">
                        <option value="">— Pilih Supplier Terdaftar —</option>
                        @foreach($suppliers as $sp)
                            <option value="{{ $sp->id }}">{{ $sp->nama }} {{ $sp->telepon ? '(' . $sp->telepon . ')' : '' }}</option>
                        @endforeach
                    </select>
                    @error('poForm.supplier_id') <span class="text-up-red text-[11px] block mt-1">{{ $message }}</span> @enderror
                </div>

                <div>
                    <label class="block text-xs font-semibold text-up-text-secondary mb-1.5">Gudang Tujuan *</label>
                    <select wire:model="poForm.gudang_tujuan_id" class="w-full px-3 py-2.5 rounded-xl bg-up-bg-muted border border-up-border text-base sm:text-xs font-medium text-up-text min-h-[44px]">
                        <option value="">— Pilih Gudang Penerimaan —</option>
                        @foreach($gudangs as $g)
                            <option value="{{ $g->id }}">{{ $g->nama }}</option>
                        @endforeach
                    </select>
                    @error('poForm.gudang_tujuan_id') <span class="text-up-red text-[11px] block mt-1">{{ $message }}</span> @enderror
                </div>

                <div>
                    <label class="block text-xs font-semibold text-up-text-secondary mb-1.5">Metode Bayar *</label>
                    <select wire:model.live="poForm.metode_bayar" class="w-full px-3 py-2.5 rounded-xl bg-up-bg-muted border border-up-border text-base sm:text-xs font-medium text-up-text min-h-[44px]">
                        <option value="kredit">Kredit / Termin Utang</option>
                        <option value="tunai">Tunai Langsung</option>
                    </select>
                    @error('poForm.metode_bayar') <span class="text-up-red text-[11px] block mt-1">{{ $message }}</span> @enderror
                </div>

                @if(($poForm['metode_bayar'] ?? 'kredit') === 'tunai')
                    <div>
                        <label class="block text-xs font-semibold text-up-text-secondary mb-1.5">Kas / Bank Pembayaran *</label>
                        <select wire:model="poForm.akun_kas_bank" class="w-full px-3 py-2.5 rounded-xl bg-up-bg-muted border border-up-border text-base sm:text-xs font-medium text-up-text min-h-[44px]">
                            @foreach($akunKasBankList ?? [] as $ak)
                                <option value="{{ $ak->kode }}">[{{ $ak->kode }}] {{ $ak->nama }}</option>
                            @endforeach
                        </select>
                    </div>
                @else
                    <div>
                        <div class="flex items-center justify-between mb-1.5">
                            <label class="text-xs font-semibold text-up-text-secondary">Jatuh Tempo *</label>
                            @php
                                $selectedSupplier = !empty($poForm['supplier_id']) ? $suppliers->firstWhere('id', (int) $poForm['supplier_id']) : null;
                            @endphp
                            @if($selectedSupplier)
                                <span class="text-[11px] text-up-mint font-medium">Termin: {{ $selectedSupplier->termin_hari ?: 30 }} hari</span>
                            @endif
                        </div>
                        <input type="date" wire:model="poForm.jatuh_tempo" class="w-full px-3 py-2.5 rounded-xl bg-up-bg-muted border border-up-border text-base sm:text-xs text-up-text min-h-[44px]" />
                    </div>
                @endif
            </div>

            <div class="pt-3 border-t border-up-border space-y-3">
                <div class="flex items-center justify-between">
                    <span class="text-xs font-bold text-up-text uppercase tracking-wider">Item Barang ({{ count($poForm['items'] ?? []) }}) *</span>
                    <button type="button" wire:click="addPoItem" class="min-h-[38px] px-3 py-1.5 rounded-xl bg-up-primary/15 text-up-primary border border-up-primary/25 text-xs font-bold cursor-pointer">
                        + Tambah Baris
                    </button>
                </div>
                @error('poForm.items') <div class="text-up-red text-xs font-semibold">{{ $message }}</div> @enderror

                <div class="space-y-3">
                    @forelse($poForm['items'] as $idx => $item)
                        <div wire:key="po-item-{{ $idx }}" class="p-3.5 rounded-xl bg-up-bg-muted border border-up-border space-y-3">
                            <div class="flex items-center gap-2">
                                <span class="w-7 h-7 rounded-lg bg-up-bg-surface border border-up-border text-[11px] font-bold text-up-text-muted flex items-center justify-center shrink-0 tabular-nums">#{{ $idx + 1 }}</span>
                                <input
                                    type="text"
                                    wire:model="poForm.items.{{ $idx }}.produk_nama"
                                    @click="$dispatch('buka-pencarian-produk', { targetIndex: {{ $idx }}, context: 'po', supplierId: {{ !empty($poForm['supplier_id']) ? (int) $poForm['supplier_id'] : 'null' }} })"
                                    class="flex-1 px-3 py-2 rounded-xl bg-up-bg-surface border border-up-border text-base sm:text-xs text-up-text min-h-[44px] cursor-pointer font-medium"
                                    placeholder="Klik untuk cari produk..."
                                    readonly
                                >
                                <button type="button" wire:click="removePoItem({{ $idx }})" class="min-h-[44px] min-w-[44px] rounded-xl bg-up-red/10 hover:bg-up-red/20 text-up-red border border-up-red/20 flex items-center justify-center shrink-0 cursor-pointer" title="Hapus baris">
                                    &times;
                                </button>
                            </div>
                            @error("poForm.items.{$idx}.produk_id") <span class="text-up-red text-[11px] block">{{ $message }}</span> @enderror

                            <div class="grid grid-cols-12 gap-2.5 items-end">
                                <div class="col-span-4 sm:col-span-3">
                                    <label class="block text-[11px] font-semibold text-up-text-muted mb-1">Qty</label>
                                    <input type="number" wire:model="poForm.items.{{ $idx }}.jumlah" wire:change="onPoSatuanChanged({{ $idx }})" min="1" class="w-full px-2.5 py-2 rounded-xl bg-up-bg-surface border border-up-border text-base sm:text-xs font-bold text-center tabular-nums text-up-text min-h-[44px]" />
                                    @error("poForm.items.{$idx}.jumlah") <span class="text-up-red text-[11px] block">{{ $message }}</span> @enderror
                                </div>
                                <div class="col-span-8 sm:col-span-3">
                                    <label class="block text-[11px] font-semibold text-up-text-muted mb-1">Satuan</label>
                                    <select wire:model="poForm.items.{{ $idx }}.satuan" wire:change="onPoSatuanChanged({{ $idx }})" class="w-full px-2.5 py-2 rounded-xl bg-up-bg-surface border border-up-border text-base sm:text-xs font-semibold text-up-text min-h-[44px]">
                                        @foreach($item['daftar_satuan'] ?? [['satuan_kode' => ($item['satuan'] ?? 'pcs')]] as $ds)
                                            <option value="{{ $ds['satuan_kode'] }}">{{ $ds['satuan_kode'] }}</option>
                                        @endforeach
                                    </select>
                                </div>
                                <div class="col-span-12 sm:col-span-6">
                                    <div class="flex items-center justify-between mb-1">
                                        <label class="text-[11px] font-semibold text-up-text-muted">Harga Beli Satuan (Rp)</label>
                                        @if(!empty($item['produk_id']))
                                            <button type="button" wire:click="bukaHistoriPembelian({{ $item['produk_id'] }}, '{{ addslashes($item['produk_nama'] ?? '') }}')" class="text-[11px] text-up-primary hover:underline font-bold cursor-pointer">
                                                Histori Harga
                                            </button>
                                        @endif
                                    </div>
                                    @cansee('harga_beli')
                                        <input type="text" inputmode="numeric" x-format-number wire:model="poForm.items.{{ $idx }}.harga_beli" class="w-full px-3 py-2 rounded-xl bg-up-bg-surface border border-up-border text-base sm:text-xs tabular-nums font-semibold text-up-text min-h-[44px]" placeholder="Harga Beli" />
                                        @error("poForm.items.{$idx}.harga_beli") <span class="text-up-red text-[11px] block">{{ $message }}</span> @enderror
                                    @cannotsee('harga_beli')
                                        <input type="text" class="w-full px-3 py-2 rounded-xl bg-up-bg-surface border border-up-border text-base sm:text-xs text-up-text-muted cursor-not-allowed min-h-[44px]" placeholder="Harga (Superadmin only)" disabled />
                                    @endcansee
                                </div>
                            </div>

                            <div class="flex flex-wrap items-center justify-between gap-2 pt-2 border-t border-up-border text-[11px]">
                                <div>
                                    @if((float)($item['konversi'] ?? 1) > 1)
                                        <span class="text-up-amber font-medium">1 {{ $item['satuan'] }} = {{ (float)($item['konversi'] ?? 1) + 0 }} {{ $item['daftar_satuan'][0]['satuan_kode'] ?? 'pcs' }}</span>
                                    @endif
                                    @if(!empty($item['info_terakhir']))
                                        <span class="text-up-mint font-medium block">{{ $item['info_terakhir'] }}</span>
                                    @endif
                                </div>
                                @cansee('harga_beli')
                                    <span class="font-bold text-up-text tabular-nums ml-auto">
                                        Subtotal: Rp {{ number_format($this->parseNominal($item['harga_beli'] ?? 0) * (float)($item['jumlah'] ?? 0), 0, ',', '.') }}
                                    </span>
                                @endcansee
                            </div>
                        </div>
                    @empty
                        <div class="py-8 text-center rounded-xl border border-dashed border-up-border text-xs text-up-text-muted">
                            Belum ada item barang dalam daftar PO.
                        </div>
                    @endforelse
                </div>
            </div>
        </div>

        <x-slot:footer>
            <div class="flex flex-col sm:flex-row items-stretch sm:items-center justify-between gap-3 w-full">
                <div>
                    <span class="text-[11px] text-up-text-muted block uppercase font-semibold">Total Estimasi PO</span>
                    @cansee('harga_beli')
                        <span class="text-base sm:text-lg font-bold text-up-mint tabular-nums">Rp {{ number_format($totalEstimasiPo, 0, ',', '.') }}</span>
                    @cannotsee('harga_beli')
                        <span class="text-xs text-up-text-muted">Disembunyikan (Superadmin only)</span>
                    @endcansee
                </div>
                <div class="flex items-center gap-2">
                    <button type="button" wire:click="$set('showPoModal', false)" class="min-h-[44px] px-4 py-2 rounded-xl bg-up-bg-muted border border-up-border text-up-text font-semibold text-xs cursor-pointer">Batal</button>
                    <button type="button" wire:click="simpanPo" wire:loading.attr="disabled" class="min-h-[44px] px-6 py-2 rounded-xl bg-up-primary text-white font-bold text-xs cursor-pointer">
                        <span wire:loading.remove wire:target="simpanPo">Simpan PO (Draft)</span>
                        <span wire:loading wire:target="simpanPo">Menyimpan...</span>
                    </button>
                </div>
            </div>
        </x-slot:footer>
    </x-ui.modal>
@endif

{{-- MODAL: TAMBAH SUPPLIER --}}
@if($showSupplierModal)
    <x-ui.modal wire:model.live="showSupplierModal" title="Tambah Supplier Baru" subtitle="Profil, termin pembayaran, dan rekening bank" maxWidth="lg">
        <div class="space-y-3 text-xs">
            <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                <div class="sm:col-span-2">
                    <label class="block text-xs font-semibold text-up-text-secondary mb-1">Nama Supplier / PT / Toko *</label>
                    <input type="text" wire:model="supplierForm.nama" placeholder="Contoh: PT. Bintang Parts Indonesia" class="w-full px-3 py-2 rounded-xl bg-up-bg-muted border border-up-border text-base sm:text-xs text-up-text" />
                    @error('supplierForm.nama') <span class="text-up-red text-[11px]">{{ $message }}</span> @enderror
                </div>
                <div class="sm:col-span-2">
                    <label class="block text-xs font-semibold text-ink-300 mb-1">Logo Supplier <span class="font-normal text-ink-500">(opsional, PNG/JPG/WebP maks 2MB)</span></label>
                    <input type="file" wire:model="logoUpload" accept="image/png,image/jpeg,image/webp" class="w-full px-3 py-2 rounded-xl glass-input text-xs" />
                    @error('logoUpload') <span class="text-up-red text-[10px]">{{ $message }}</span> @enderror
                    @if($logoUpload)
                        <img src="{{ $logoUpload->temporaryUrl() }}" alt="Pratinjau logo" class="mt-2 h-12 w-12 object-contain rounded-lg border border-white/10" />
                    @endif
                </div>
                <div>
                    <label class="block text-xs font-semibold text-up-text-secondary mb-1">Kontak / PIC</label>
                    <input type="text" wire:model="supplierForm.kontak" class="w-full px-3 py-2 rounded-xl bg-up-bg-muted border border-up-border text-base sm:text-xs text-up-text" />
                </div>
                <div>
                    <label class="block text-xs font-semibold text-up-text-secondary mb-1">Telepon / WA</label>
                    <input type="text" wire:model="supplierForm.telepon" class="w-full px-3 py-2 rounded-xl bg-up-bg-muted border border-up-border text-base sm:text-xs text-up-text" />
                </div>
                <div>
                    <label class="block text-xs font-semibold text-up-text-secondary mb-1">Email Resmi</label>
                    <input type="email" wire:model="supplierForm.email" class="w-full px-3 py-2 rounded-xl bg-up-bg-muted border border-up-border text-base sm:text-xs text-up-text" />
                </div>
                <div>
                    <label class="block text-xs font-semibold text-up-text-secondary mb-1">Termin (Hari)</label>
                    <input type="number" wire:model="supplierForm.termin_hari" class="w-full px-3 py-2 rounded-xl bg-up-bg-muted border border-up-border text-base sm:text-xs text-up-text" />
                </div>
                <div class="sm:col-span-2">
                    <label class="block text-xs font-semibold text-up-text-secondary mb-1">Alamat</label>
                    <textarea wire:model="supplierForm.alamat" rows="2" class="w-full px-3 py-2 rounded-xl bg-up-bg-muted border border-up-border text-base sm:text-xs text-up-text"></textarea>
                </div>
            </div>
            <div class="grid grid-cols-1 sm:grid-cols-3 gap-2.5 pt-2 border-t border-up-border">
                <div><label class="block text-[11px] text-up-text-muted mb-1">Bank</label><input type="text" wire:model="supplierForm.bank_nama" class="w-full px-3 py-2 rounded-xl bg-up-bg-muted border border-up-border text-base sm:text-xs text-up-text" /></div>
                <div><label class="block text-[11px] text-up-text-muted mb-1">No. Rekening</label><input type="text" wire:model="supplierForm.nomor_rekening" class="w-full px-3 py-2 rounded-xl bg-up-bg-muted border border-up-border text-base sm:text-xs font-mono text-up-text" /></div>
                <div><label class="block text-[11px] text-up-text-muted mb-1">Atas Nama</label><input type="text" wire:model="supplierForm.nama_rekening" class="w-full px-3 py-2 rounded-xl bg-up-bg-muted border border-up-border text-base sm:text-xs text-up-text" /></div>
            </div>
        </div>
        <x-slot:footer>
            <button type="button" wire:click="$set('showSupplierModal', false)" class="min-h-[44px] px-4 py-2 rounded-xl bg-up-bg-muted border border-up-border text-up-text font-semibold text-xs cursor-pointer">Batal</button>
            <button type="button" wire:click="simpanSupplier" wire:loading.attr="disabled" class="min-h-[44px] px-5 py-2 rounded-xl bg-up-primary text-white font-bold text-xs cursor-pointer">Simpan Supplier</button>
        </x-slot:footer>
    </x-ui.modal>
@endif

{{-- MODAL: BAYAR PO --}}
@if($bayarPoId && (auth()->user()?->hasRole('super-admin') || auth()->user()?->can('utang.manage') || auth()->user()?->can('akunting.create') || auth()->user()?->hasRole('akuntan') || auth()->user()?->hasRole('keuangan')))
    @php $poAktif = $poList->firstWhere('id', $bayarPoId); @endphp
    <x-ui.modal wire:model.live="bayarPoId" title="Bayar Purchase Order" subtitle="Pembayaran sinkron ke buku utang" maxWidth="sm">
        <div class="space-y-4">
            <div class="p-3 rounded-xl bg-up-bg-muted border border-up-border text-xs space-y-1">
                <div class="flex justify-between items-center">
                    <span class="font-mono font-bold text-up-text">{{ $poAktif?->no_po }}</span>
                    <x-ui.badge :status="$poAktif?->status ?? ''" size="xs" />
                </div>
                <div class="flex justify-between">
                    <span class="text-up-text-muted">Sisa utang</span>
                    <span class="font-bold text-up-amber tabular-nums">Rp {{ number_format($poAktif?->sisa ?? 0, 0, ',', '.') }}</span>
                </div>
            </div>
            <div>
                <label class="block text-xs font-semibold text-up-text-secondary mb-1.5">Sumber Dana (Kas / Bank) *</label>
                <select wire:model="bayarPoAkun" class="w-full px-3 py-2.5 rounded-xl bg-up-bg-muted border border-up-border text-base sm:text-xs font-medium text-up-text min-h-[44px]">
                    @foreach($akunKasBankList ?? [] as $ak)
                        <option value="{{ $ak->kode }}">[{{ $ak->kode }}] {{ $ak->nama }}</option>
                    @endforeach
                </select>
            </div>
            <div>
                <label class="block text-xs font-semibold text-up-text-secondary mb-1.5">Jumlah Bayar (Rp) *</label>
                <input type="text" inputmode="numeric" x-format-number wire:model="bayarPoJumlah" class="w-full px-4 py-3 rounded-xl bg-up-bg-muted border border-up-border text-lg font-bold tabular-nums text-up-text" />
            </div>
        </div>
        <x-slot:footer>
            <button type="button" wire:click="$set('bayarPoId', null)" class="min-h-[44px] px-4 py-2 rounded-xl bg-up-bg-muted border border-up-border text-up-text font-semibold text-xs cursor-pointer">Batal</button>
            <button type="button" wire:click="bayarPo" class="min-h-[44px] px-5 py-2 rounded-xl bg-up-mint text-ink-950 font-bold text-xs cursor-pointer">Konfirmasi Bayar</button>
        </x-slot:footer>
    </x-ui.modal>
@endif

{{-- MODAL: EDIT SUPPLIER --}}
@if($editSupplierId)
    <x-ui.modal wire:model.live="editSupplierId" title="Edit Profil Supplier" maxWidth="lg">
        <div class="space-y-3 text-xs">
            <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                <div class="sm:col-span-2">
                    <label class="block text-xs font-semibold text-up-text-secondary mb-1">Nama Supplier *</label>
                    <input type="text" wire:model="editSupplierForm.nama" class="w-full px-3 py-2 rounded-xl bg-up-bg-muted border border-up-border text-base sm:text-xs text-up-text" />
                    @error('editSupplierForm.nama') <span class="text-up-red text-[11px]">{{ $message }}</span> @enderror
                </div>
                <div class="sm:col-span-2">
                    <label class="block text-xs font-semibold text-ink-300 mb-1">Logo Supplier <span class="font-normal text-ink-500">(kosongkan untuk mempertahankan yang lama)</span></label>
                    @if(!empty($editSupplierForm['logo']))
                        <img src="{{ \Illuminate\Support\Facades\Storage::url($editSupplierForm['logo']) }}" alt="Logo supplier saat ini" class="mb-2 h-12 w-12 object-contain rounded-lg border border-white/10" />
                    @endif
                    <input type="file" wire:model="editLogoUpload" accept="image/png,image/jpeg,image/webp" class="w-full px-3 py-2 rounded-xl glass-input text-xs" />
                    @error('editLogoUpload') <span class="text-up-red text-[10px]">{{ $message }}</span> @enderror
                    @if($editLogoUpload)
                        <img src="{{ $editLogoUpload->temporaryUrl() }}" alt="Pratinjau logo baru" class="mt-2 h-12 w-12 object-contain rounded-lg border border-white/10" />
                    @endif
                </div>
                <div><label class="block text-xs font-semibold text-up-text-secondary mb-1">PIC</label><input type="text" wire:model="editSupplierForm.kontak" class="w-full px-3 py-2 rounded-xl bg-up-bg-muted border border-up-border text-base sm:text-xs text-up-text" /></div>
                <div><label class="block text-xs font-semibold text-up-text-secondary mb-1">Telepon</label><input type="text" wire:model="editSupplierForm.telepon" class="w-full px-3 py-2 rounded-xl bg-up-bg-muted border border-up-border text-base sm:text-xs text-up-text" /></div>
                <div><label class="block text-xs font-semibold text-up-text-secondary mb-1">Email</label><input type="email" wire:model="editSupplierForm.email" class="w-full px-3 py-2 rounded-xl bg-up-bg-muted border border-up-border text-base sm:text-xs text-up-text" /></div>
                <div><label class="block text-xs font-semibold text-up-text-secondary mb-1">Termin (Hari)</label><input type="number" wire:model="editSupplierForm.termin_hari" class="w-full px-3 py-2 rounded-xl bg-up-bg-muted border border-up-border text-base sm:text-xs text-up-text" /></div>
                <div class="sm:col-span-2"><label class="block text-xs font-semibold text-up-text-secondary mb-1">Alamat</label><textarea wire:model="editSupplierForm.alamat" rows="2" class="w-full px-3 py-2 rounded-xl bg-up-bg-muted border border-up-border text-base sm:text-xs text-up-text"></textarea></div>
            </div>
            <div class="grid grid-cols-1 sm:grid-cols-3 gap-2.5 pt-2 border-t border-up-border">
                <div><label class="block text-[11px] text-up-text-muted mb-1">Bank</label><input type="text" wire:model="editSupplierForm.bank_nama" class="w-full px-3 py-2 rounded-xl bg-up-bg-muted border border-up-border text-base sm:text-xs text-up-text" /></div>
                <div><label class="block text-[11px] text-up-text-muted mb-1">No. Rekening</label><input type="text" wire:model="editSupplierForm.nomor_rekening" class="w-full px-3 py-2 rounded-xl bg-up-bg-muted border border-up-border text-base sm:text-xs font-mono text-up-text" /></div>
                <div><label class="block text-[11px] text-up-text-muted mb-1">Atas Nama</label><input type="text" wire:model="editSupplierForm.nama_rekening" class="w-full px-3 py-2 rounded-xl bg-up-bg-muted border border-up-border text-base sm:text-xs text-up-text" /></div>
            </div>
            <label class="flex items-center gap-2 pt-1 cursor-pointer">
                <input type="checkbox" wire:model="editSupplierForm.is_active" class="rounded text-up-primary" />
                <span class="text-xs text-up-text">Status Supplier Aktif</span>
            </label>
        </div>
        <x-slot:footer>
            <div class="flex items-center justify-between gap-2 w-full">
                @if(isSuperAdminOrOwner() || auth()->user()?->hasRole('finance'))
                    <button type="button" wire:click="hapusSupplier({{ $editSupplierId }})" wire:confirm="Yakin hapus supplier ini?" class="min-h-[44px] px-4 py-2 rounded-xl bg-up-red/15 text-up-red font-bold text-xs cursor-pointer">Hapus</button>
                @endif
                <div class="flex items-center gap-2 ml-auto">
                    <button type="button" wire:click="$set('editSupplierId', null)" class="min-h-[44px] px-4 py-2 rounded-xl bg-up-bg-muted border border-up-border text-up-text font-semibold text-xs cursor-pointer">Batal</button>
                    <button type="button" wire:click="perbaruiSupplier" class="min-h-[44px] px-5 py-2 rounded-xl bg-up-primary text-white font-bold text-xs cursor-pointer">Simpan Perubahan</button>
                </div>
            </div>
        </x-slot:footer>
    </x-ui.modal>
@endif

{{-- MODAL: DETAIL PURCHASE ORDER --}}
@if($detailPo)
    <x-ui.modal :show="true" title="{{ $detailPo->no_po }}" maxWidth="3xl" x-on:close-modal.window="$wire.tutupDetailPo()">
        <div class="space-y-4">
            <div class="flex flex-wrap items-center justify-between gap-2">
                <div class="flex items-center gap-2">
                    <x-ui.badge :status="str_replace('_', '-', $detailPo->status)" />
                    <x-ui.badge variant="{{ $detailPo->metode_bayar === 'kredit' ? 'amber' : 'mint' }}" size="xs">{{ strtoupper($detailPo->metode_bayar) }}</x-ui.badge>
                </div>
                <span class="text-xs text-up-text-muted">Dibuat: {{ $detailPo->created_at->format('d/m/Y H:i') }}</span>
            </div>

            <div class="grid grid-cols-1 sm:grid-cols-2 gap-3 text-xs">
                <div class="p-3 rounded-xl bg-up-bg-muted border border-up-border space-y-1">
                    <span class="text-[11px] text-up-text-muted uppercase font-semibold block">Supplier</span>
                    <div class="font-bold text-up-text">{{ $detailPo->supplier?->nama ?? '-' }}</div>
                    <div class="text-up-text-secondary">{{ $detailPo->supplier?->telepon ?? '-' }}</div>
                </div>
                <div class="p-3 rounded-xl bg-up-bg-muted border border-up-border space-y-1">
                    <span class="text-[11px] text-up-text-muted uppercase font-semibold block">Gudang Tujuan</span>
                    <div class="font-bold text-up-text">{{ $detailPo->gudangTujuan?->nama ?? '-' }}</div>
                    @if($detailPo->catatan)
                        <div class="text-up-text-secondary">Catatan: {{ $detailPo->catatan }}</div>
                    @endif
                </div>
            </div>

            <div class="rounded-xl border border-up-border overflow-x-auto">
                <table class="w-full text-left text-xs">
                    <thead class="bg-up-bg-muted text-up-text-muted font-semibold border-b border-up-border">
                        <tr>
                            <th class="py-2.5 px-3">Produk</th>
                            <th class="py-2.5 px-3 text-right">Harga Beli</th>
                            <th class="py-2.5 px-3 text-center">Qty</th>
                            <th class="py-2.5 px-3 text-right">Subtotal</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-up-border">
                        @foreach($detailPo->items as $item)
                            <tr>
                                <td class="py-2.5 px-3 font-semibold text-up-text">{{ $item->produk?->nama ?? '-' }}</td>
                                <td class="py-2.5 px-3 text-right tabular-nums text-up-text-secondary">
                                    @cansee('harga_beli') Rp {{ number_format((float) $item->harga_beli, 0, ',', '.') }} @else — @endcansee
                                </td>
                                <td class="py-2.5 px-3 text-center tabular-nums text-up-text font-bold">{{ (float) $item->jumlah + 0 }} {{ $item->satuan ?: 'pcs' }}</td>
                                <td class="py-2.5 px-3 text-right tabular-nums font-bold text-up-text">
                                    @cansee('harga_beli') Rp {{ number_format((float) $item->subtotal, 0, ',', '.') }} @else — @endcansee
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>

            <div class="grid grid-cols-3 gap-2.5 p-3 rounded-xl bg-up-bg-muted border border-up-border text-xs tabular-nums">
                <div><span class="text-[11px] text-up-text-muted block">Total PO</span><strong class="text-sm text-up-text">Rp {{ number_format((float) $detailPo->total, 0, ',', '.') }}</strong></div>
                <div><span class="text-[11px] text-up-text-muted block">Dibayar</span><strong class="text-sm text-up-mint">Rp {{ number_format((float) $detailPo->total_dibayar, 0, ',', '.') }}</strong></div>
                <div><span class="text-[11px] text-up-text-muted block">Sisa Utang</span><strong class="text-sm text-up-amber">Rp {{ number_format((float) $detailPo->sisa, 0, ',', '.') }}</strong></div>
            </div>
        </div>

        <x-slot:footer>
            <div class="flex flex-wrap items-center justify-between gap-2 w-full">
                <button type="button" wire:click="tutupDetailPo" class="min-h-[44px] px-4 py-2 rounded-xl bg-up-bg-muted border border-up-border text-up-text font-semibold text-xs cursor-pointer">Tutup</button>
                @if($detailPo->status === 'diterima' && $detailPo->sisa > 0 && (auth()->user()?->can('utang.manage') || auth()->user()?->can('akunting.create')))
                    <button type="button" wire:click="tutupDetailPo; bukaBayarPo({{ $detailPo->id }})" class="min-h-[44px] px-5 py-2 rounded-xl bg-up-accent text-white font-bold text-xs cursor-pointer">
                        Bayar PO Ini (Sisa Rp {{ number_format($detailPo->sisa, 0, ',', '.') }})
                    </button>
                @endif
            </div>
        </x-slot:footer>
    </x-ui.modal>
@endif

{{-- MODAL: REKOMENDASI PENGADAAN (ROP / MIN-MAX / JIT) --}}
@if($showProcurementModal)
    <x-ui.modal wire:model.live="showProcurementModal" title="Rekomendasi Pengadaan (WMS)" subtitle="Analisis ROP, batas aman min-max, dan demand servis aktif" maxWidth="full">
        <div class="space-y-4">
            @if($procurementSummary)
                <div class="grid grid-cols-2 sm:grid-cols-4 gap-2.5 text-xs tabular-nums">
                    <div class="p-3 rounded-xl bg-up-accent/10 border border-up-accent/25">
                        <span class="text-[11px] font-semibold text-up-accent block">Perlu Order</span>
                        <span class="text-lg font-bold text-up-accent">{{ number_format($procurementSummary['total_needs_order']) }} SKU</span>
                    </div>
                    <div class="p-3 rounded-xl bg-up-red/10 border border-up-red/25">
                        <span class="text-[11px] font-semibold text-up-red block">Kritis (Kosong)</span>
                        <span class="text-lg font-bold text-up-red">{{ number_format($procurementSummary['kritis_count'] ?? 0) }} SKU</span>
                    </div>
                    <div class="p-3 rounded-xl bg-up-primary/10 border border-up-primary/25">
                        <span class="text-[11px] font-semibold text-up-primary block">Fast Moving (ROP)</span>
                        <span class="text-lg font-bold text-up-primary">{{ number_format($procurementSummary['rop_count'] ?? 0) }} SKU</span>
                    </div>
                    <div class="p-3 rounded-xl bg-up-mint/10 border border-up-mint/25">
                        <span class="text-[11px] font-semibold text-up-mint block">Estimasi Biaya</span>
                        <span class="text-base font-bold text-up-mint">Rp {{ number_format($procurementSummary['total_estimasi_biaya'], 0, ',', '.') }}</span>
                    </div>
                </div>
            @endif

            <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-2 p-3 rounded-xl bg-up-bg-muted border border-up-border">
                <div class="flex flex-wrap items-center gap-2">
                    <select wire:model.live="procurementFilter.urgensi" class="px-3 py-2 rounded-xl bg-up-bg-surface border border-up-border text-base sm:text-xs text-up-text">
                        <option value="">Semua Tingkat Urgensi</option>
                        <option value="KRITIS_KOSONG">Stok Kosong (Stockout)</option>
                        <option value="KRITIS_DEMAND">Defisit Pesanan Servis (JIT)</option>
                        <option value="ROP_BREACH">Reorder Point (Kelas A)</option>
                        <option value="MIN_STOCK_BREACH">Min Stock (Kelas B/C)</option>
                    </select>
                    <select wire:model.live="procurementFilter.abc_class" class="px-3 py-2 rounded-xl bg-up-bg-surface border border-up-border text-base sm:text-xs text-up-text">
                        <option value="">Semua Kelas ABC</option>
                        <option value="A">Kelas A</option>
                        <option value="B">Kelas B</option>
                        <option value="C">Kelas C</option>
                    </select>
                    <label class="inline-flex items-center gap-1.5 px-3 py-2 rounded-xl bg-up-bg-surface border border-up-border text-xs font-semibold text-up-text cursor-pointer">
                        <input type="checkbox" wire:model.live="procurementFilter.only_reorder" class="rounded text-up-accent">
                        <span>Butuh Order</span>
                    </label>
                </div>
                <input type="text" wire:model.live.debounce.300ms="procurementFilter.search" placeholder="Cari produk / barcode..." class="w-full sm:w-56 px-3 py-2 rounded-xl bg-up-bg-surface border border-up-border text-base sm:text-xs text-up-text" />
            </div>

            <div class="rounded-xl border border-up-border overflow-x-auto max-h-[45vh]">
                <table class="w-full text-left text-xs min-w-[640px]">
                    <thead class="sticky top-0 bg-up-bg-muted text-up-text-muted font-semibold border-b border-up-border">
                        <tr>
                            <th class="py-2.5 px-3">Produk &amp; Urgensi</th>
                            <th class="py-2.5 px-3">Kondisi Stok</th>
                            <th class="py-2.5 px-3 text-right">Rekomendasi</th>
                            <th class="py-2.5 px-3 text-right">Estimasi Biaya</th>
                            <th class="py-2.5 px-3 text-center">Aksi</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-up-border">
                        @forelse($procurementData ?? [] as $item)
                            <tr>
                                <td class="py-2.5 px-3">
                                    <div class="font-bold text-up-text">{{ $item['nama'] }}</div>
                                    <div class="text-[11px] text-up-text-muted">Kelas {{ $item['abc_class'] }} @if($item['action'] === 'ORDER') · {{ $item['urgensi_label'] }} @endif</div>
                                </td>
                                <td class="py-2.5 px-3 tabular-nums">
                                    <span class="font-bold {{ $item['current_stock'] <= 0 ? 'text-up-red' : 'text-up-text' }}">{{ number_format($item['current_stock']) }} {{ $item['satuan'] }}</span>
                                    <span class="block text-[11px] text-up-text-muted">{{ $item['alasan'] }}</span>
                                </td>
                                <td class="py-2.5 px-3 text-right tabular-nums">
                                    @if($item['action'] === 'ORDER')
                                        <span class="px-2 py-0.5 rounded bg-up-accent/15 text-up-accent font-bold">+{{ number_format($item['recommended_order']) }} {{ $item['satuan'] }}</span>
                                    @else
                                        <span class="text-up-text-muted">Aman</span>
                                    @endif
                                </td>
                                <td class="py-2.5 px-3 text-right tabular-nums font-bold text-up-text">
                                    {{ $item['estimasi_biaya'] > 0 ? 'Rp ' . number_format($item['estimasi_biaya'], 0, ',', '.') : '—' }}
                                </td>
                                <td class="py-2.5 px-3 text-center whitespace-nowrap">
                                    <button type="button" wire:click="terapkanKePo({{ $item['produk_id'] }}, {{ $item['action'] === 'ORDER' ? $item['recommended_order'] : 1 }})" class="min-h-[34px] px-3 py-1 rounded-lg bg-up-primary text-white font-bold text-[11px] cursor-pointer">
                                        + Buat PO
                                    </button>
                                </td>
                            </tr>
                        @empty
                            <tr><td colspan="5" class="py-10 text-center text-up-text-muted">Semua stok aman. Tidak ada rekomendasi order saat ini.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>

        <x-slot:footer>
            <div class="flex flex-wrap items-center justify-between gap-2 w-full">
                @if(($procurementSummary['total_needs_order'] ?? 0) > 0)
                    <button
                        type="button"
                        wire:click="masukkanSemuaRekomendasiKePo"
                        wire:confirm="Sistem akan membuat draft PO terpisah per supplier. Lanjutkan?"
                        class="min-h-[44px] px-4 py-2 rounded-xl bg-up-accent text-white font-bold text-xs cursor-pointer"
                    >
                        Buat PO Otomatis ({{ $procurementSummary['total_needs_order'] }} SKU)
                    </button>
                @endif
                <button type="button" wire:click="closeProcurementModal" class="ml-auto min-h-[44px] px-5 py-2 rounded-xl bg-up-bg-muted border border-up-border text-up-text font-semibold text-xs cursor-pointer">
                    Tutup
                </button>
            </div>
        </x-slot:footer>
    </x-ui.modal>
@endif

{{-- MODAL HISTORI PEMBELIAN SUPPLIER --}}
@if($showHistoriModal)
    <x-ui.modal wire:model.live="showHistoriModal" title="Histori Pembelian Supplier" subtitle="Produk: {{ $historiProdukNama }}" maxWidth="4xl">
        <div class="space-y-4">
            <div class="grid grid-cols-2 sm:grid-cols-4 gap-2.5 text-xs tabular-nums">
                <div class="p-3 rounded-xl bg-up-bg-muted border border-up-border"><span class="text-[11px] text-up-text-muted block">Harga Terakhir</span><strong class="text-sm text-up-text">Rp {{ number_format($historiStatistik['harga_terakhir'] ?? 0, 0, ',', '.') }}</strong></div>
                <div class="p-3 rounded-xl bg-up-mint/10 border border-up-mint/25"><span class="text-[11px] text-up-mint block">Rata-rata PO</span><strong class="text-sm text-up-mint">Rp {{ number_format($historiStatistik['harga_rata_rata'] ?? 0, 0, ',', '.') }}</strong></div>
                <div class="p-3 rounded-xl bg-up-bg-muted border border-up-border"><span class="text-[11px] text-up-text-muted block">Harga Terendah</span><strong class="text-sm text-up-text">Rp {{ number_format($historiStatistik['harga_terendah'] ?? 0, 0, ',', '.') }}</strong></div>
                <div class="p-3 rounded-xl bg-up-bg-muted border border-up-border"><span class="text-[11px] text-up-text-muted block">Total Qty Dibeli</span><strong class="text-sm text-up-text">{{ number_format($historiStatistik['total_qty'] ?? 0) }} unit</strong></div>
            </div>

            <div class="rounded-xl border border-up-border overflow-x-auto max-h-[45vh]">
                <table class="w-full text-left text-xs">
                    <thead class="sticky top-0 bg-up-bg-muted text-up-text-muted font-semibold border-b border-up-border">
                        <tr>
                            <th class="py-2.5 px-3">Tanggal</th>
                            <th class="py-2.5 px-3">No. PO</th>
                            <th class="py-2.5 px-3">Supplier</th>
                            <th class="py-2.5 px-3 text-right">Qty</th>
                            <th class="py-2.5 px-3 text-right">Harga Beli</th>
                            <th class="py-2.5 px-3 text-right">Subtotal</th>
                            <th class="py-2.5 px-3 text-center">Status</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-up-border">
                        @forelse($historiPembelianData as $h)
                            <tr>
                                <td class="py-2.5 px-3 font-mono text-up-text-muted">{{ $h['tanggal'] }}</td>
                                <td class="py-2.5 px-3 font-mono font-bold text-up-text">{{ $h['no_po'] }}</td>
                                <td class="py-2.5 px-3 text-up-text">{{ $h['supplier_nama'] }}</td>
                                <td class="py-2.5 px-3 text-right font-bold tabular-nums text-up-text">{{ number_format($h['jumlah']) }}</td>
                                <td class="py-2.5 px-3 text-right tabular-nums font-bold text-up-mint">Rp {{ number_format($h['harga_beli'], 0, ',', '.') }}</td>
                                <td class="py-2.5 px-3 text-right tabular-nums text-up-text">Rp {{ number_format($h['subtotal'], 0, ',', '.') }}</td>
                                <td class="py-2.5 px-3 text-center"><x-ui.badge :status="str_replace('_', '-', $h['status'])" size="xs" /></td>
                            </tr>
                        @empty
                            <tr><td colspan="7" class="py-10 text-center text-up-text-muted">Belum ada riwayat pembelian PO untuk produk ini.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>

        <x-slot:footer>
            <button type="button" wire:click="tutupHistoriPembelian" class="min-h-[44px] px-5 py-2 rounded-xl bg-up-bg-muted border border-up-border text-up-text font-semibold text-xs cursor-pointer">
                Tutup
            </button>
        </x-slot:footer>
    </x-ui.modal>
@endif
