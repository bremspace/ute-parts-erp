{{-- MODAL: TAMBAH PRODUK BARU --}}
@if($showProdukModal)
    <x-ui.modal wire:model.live="showProdukModal" title="Tambah Produk Baru" subtitle="Kelola data master barang, harga bertingkat, dan multi-satuan kemasan." maxWidth="2xl">
        @include('modules.wms.livewire.partials.produk.form-produk-shared', ['mode' => 'create'])
        <x-slot:footer>
            <button type="button" wire:click="$set('showProdukModal', false)" class="min-h-[44px] px-5 py-2.5 rounded-xl bg-up-bg-muted border border-up-border text-up-text font-semibold text-xs cursor-pointer">
                Batal
            </button>
            <button type="button" wire:click="simpanProduk" wire:loading.attr="disabled" class="min-h-[44px] px-6 py-2.5 rounded-xl bg-up-mint text-ink-950 font-bold text-xs cursor-pointer">
                <span wire:loading.remove wire:target="simpanProduk">Simpan Produk</span>
                <span wire:loading wire:target="simpanProduk">Menyimpan...</span>
            </button>
        </x-slot:footer>
    </x-ui.modal>
@endif

{{-- MODAL: EDIT PRODUK --}}
@if($showEditProdukModal)
    <x-ui.modal wire:model.live="showEditProdukModal" title="Edit Master Produk" subtitle="Ubah data master, harga bertingkat, lokasi rak, dan foto produk." maxWidth="2xl">
        @include('modules.wms.livewire.partials.produk.form-produk-shared', ['mode' => 'edit'])
        <x-slot:footer>
            <div class="flex flex-wrap items-center justify-between gap-2 w-full">
                @if(isSuperAdminOrOwner() && $editProdukId)
                    <button
                        type="button"
                        wire:click="hapusProduk({{ $editProdukId }})"
                        wire:confirm="Yakin ingin menghapus master produk ini? Jika produk memiliki riwayat transaksi, status akan dinonaktifkan."
                        class="min-h-[44px] px-4 py-2.5 rounded-xl bg-up-red/15 hover:bg-up-red/25 text-up-red border border-up-red/30 font-bold text-xs cursor-pointer"
                    >
                        Hapus Produk
                    </button>
                @endif
                <div class="flex items-center gap-2 ml-auto">
                    <button type="button" wire:click="$set('showEditProdukModal', false)" class="min-h-[44px] px-5 py-2.5 rounded-xl bg-up-bg-muted border border-up-border text-up-text font-semibold text-xs cursor-pointer">
                        Batal
                    </button>
                    <button type="button" wire:click="simpanEditProduk" wire:loading.attr="disabled" class="min-h-[44px] px-6 py-2.5 rounded-xl bg-up-mint text-ink-950 font-bold text-xs cursor-pointer">
                        <span wire:loading.remove wire:target="simpanEditProduk">Simpan Perubahan</span>
                        <span wire:loading wire:target="simpanEditProduk">Menyimpan...</span>
                    </button>
                </div>
            </div>
        </x-slot:footer>
    </x-ui.modal>
@endif

{{-- MODAL: WORKSPACE IMPORT TERPISAH --}}
@if($showImportModal)
    <x-ui.modal wire:model.live="showImportModal" title="Workspace Import Produk Terpisah" maxWidth="md">
        <p class="text-xs text-up-text-secondary leading-relaxed">
            Workspace import dan penyesuaian SKU telah dipisahkan ke halaman tersendiri agar proses dan rendering lebih cepat.
        </p>
        <x-slot:footer>
            <button type="button" wire:click="tutupImportModal" class="min-h-[44px] px-4 py-2 rounded-xl bg-up-bg-muted border border-up-border text-up-text text-xs font-semibold cursor-pointer">
                Tutup
            </button>
            <a href="/app/wms/import-export" wire:navigate class="min-h-[44px] inline-flex items-center px-5 py-2 rounded-xl bg-up-primary text-white font-bold text-xs">
                Buka Workspace Import →
            </a>
        </x-slot:footer>
    </x-ui.modal>
@endif

{{-- MODAL: QUICK ADD MASTER DATA INLINE --}}
@if($showQuickAddModal)
    <x-ui.modal wire:model.live="showQuickAddModal" title="{{ $quickAddTipe === 'tipe_hp' ? 'Tambah Tipe HP Baru' : 'Tambah ' . ucfirst($quickAddTipe) . ' Baru' }}" maxWidth="{{ $quickAddTipe === 'tipe_hp' ? 'md' : 'sm' }}">
        <div class="space-y-3">
            @if($quickAddTipe === 'tipe_hp')
                <div class="p-3 rounded-xl bg-up-bg-muted border border-up-border space-y-2">
                    <label class="block text-xs font-semibold text-up-text">1. Merek Smartphone *</label>
                    <select wire:model.live="quickAddSelectedMerk" class="w-full px-3 py-2 rounded-xl bg-up-bg-surface border border-up-border text-base sm:text-xs text-up-text">
                        <option value="">— Pilih Merek ({{ count($merekHpOptions) }} merek) —</option>
                        @foreach($merekHpOptions as $m)
                            <option value="{{ $m }}">{{ $m }}</option>
                        @endforeach
                        <option value="__custom__">+ Merek Baru Lainnya...</option>
                    </select>
                    @if($quickAddSelectedMerk === '__custom__' || empty($quickAddSelectedMerk))
                        <input type="text" wire:model="quickAddForm.merk" placeholder="cth: Infinix, Tecno, Google Pixel" class="w-full px-3 py-2 rounded-xl bg-up-bg-surface border border-up-border text-base sm:text-xs text-up-text" autofocus />
                    @endif
                    @error('quickAddForm.merk') <span class="text-up-red text-[11px] block">{{ $message }}</span> @enderror
                </div>

                <div class="p-3 rounded-xl bg-up-bg-muted border border-up-border space-y-2">
                    <label class="block text-xs font-semibold text-up-text">2. Tipe / Model HP *</label>
                    @if(!empty($quickAddExistingModels))
                        <select wire:model.live="quickAddSelectedModel" class="w-full px-3 py-2 rounded-xl bg-up-bg-surface border border-up-border text-base sm:text-xs text-up-text">
                            <option value="">— Pilih Model {{ $quickAddForm['merk'] ?? '' }} —</option>
                            @foreach($quickAddExistingModels as $mod)
                                <option value="{{ $mod }}">{{ $mod }}</option>
                            @endforeach
                            <option value="__custom__">+ Model Baru Lainnya...</option>
                        </select>
                    @endif
                    @if(empty($quickAddExistingModels) || $quickAddSelectedModel === '__custom__' || empty($quickAddSelectedModel))
                        <input type="text" wire:model="quickAddForm.model" placeholder="cth: A15s, Redmi Note 12, iPhone 15 Pro" class="w-full px-3 py-2 rounded-xl bg-up-bg-surface border border-up-border text-base sm:text-xs text-up-text" />
                    @endif
                    @error('quickAddForm.model') <span class="text-up-red text-[11px] block">{{ $message }}</span> @enderror
                </div>

                <div>
                    <label class="block text-xs font-semibold text-up-text-secondary mb-1">Kode Produk / Part No. HP (Opsional)</label>
                    <input type="text" wire:model="quickAddForm.kode_produk" placeholder="cth: A3287, SM-G998B" class="w-full px-3 py-2 rounded-xl bg-up-bg-muted border border-up-border text-base sm:text-xs font-mono text-up-text" />
                </div>

                <div>
                    <label class="block text-xs font-semibold text-up-text-secondary mb-1">Nama Lengkap Tampilan (Opsional)</label>
                    <input type="text" wire:model="quickAddForm.nama" wire:keydown.enter="simpanQuickAdd" placeholder="Kosongkan untuk otomatis" class="w-full px-3 py-2 rounded-xl bg-up-bg-muted border border-up-border text-base sm:text-xs text-up-text" />
                </div>
            @else
                <div>
                    <label class="block text-xs font-semibold text-up-text-secondary mb-1">Nama / Label *</label>
                    <input type="text" wire:model="quickAddForm.nama" wire:keydown.enter="simpanQuickAdd" placeholder="Ketik nama {{ $quickAddTipe }}..." class="w-full px-3 py-2 rounded-xl bg-up-bg-muted border border-up-border text-base sm:text-xs text-up-text" autofocus />
                    @error('quickAddForm.nama') <span class="text-up-red text-[11px] block mt-1">{{ $message }}</span> @enderror
                </div>
            @endif

            @if($quickAddTipe === 'kategori')
                <div>
                    <label class="block text-xs font-semibold text-up-text-secondary mb-1">Kategori Induk (Opsional)</label>
                    <select wire:model="quickAddForm.parent_id" class="w-full px-3 py-2 rounded-xl bg-up-bg-muted border border-up-border text-base sm:text-xs text-up-text">
                        <option value="">— Jadikan Kategori Utama —</option>
                        @foreach($kategoriTree as $p)
                            <option value="{{ $p->id }}">{{ $p->nama }}</option>
                            @foreach($p->children as $c)
                                <option value="{{ $c->id }}">&nbsp;&nbsp;↳ {{ $c->nama }}</option>
                            @endforeach
                        @endforeach
                    </select>
                </div>
            @endif

            @if($quickAddTipe === 'satuan')
                <div>
                    <label class="block text-xs font-semibold text-up-text-secondary mb-1">Kode Satuan</label>
                    <input type="text" wire:model="quickAddForm.kode" placeholder="cth: roll" class="w-full px-3 py-2 rounded-xl bg-up-bg-muted border border-up-border text-base sm:text-xs font-mono text-up-text" />
                </div>
            @endif

            @if($quickAddTipe === 'supplier')
                <div>
                    <label class="block text-xs font-semibold text-up-text-secondary mb-1">No. Telepon / WhatsApp</label>
                    <input type="text" wire:model="quickAddForm.telepon" placeholder="081234567890" class="w-full px-3 py-2 rounded-xl bg-up-bg-muted border border-up-border text-base sm:text-xs text-up-text" />
                </div>
                <div>
                    <label class="block text-xs font-semibold text-up-text-secondary mb-1">Nama Kontak (PIC / Sales)</label>
                    <input type="text" wire:model="quickAddForm.kontak" placeholder="Nama kontak" class="w-full px-3 py-2 rounded-xl bg-up-bg-muted border border-up-border text-base sm:text-xs text-up-text" />
                </div>
                <div>
                    <label class="block text-xs font-semibold text-up-text-secondary mb-1">Alamat / Lokasi</label>
                    <input type="text" wire:model="quickAddForm.alamat" placeholder="Alamat supplier" class="w-full px-3 py-2 rounded-xl bg-up-bg-muted border border-up-border text-base sm:text-xs text-up-text" />
                </div>
            @endif

            @if($quickAddTipe === 'kualitas')
                <div>
                    <label class="block text-xs font-semibold text-up-text-secondary mb-1">Brand Part Induk (Opsional)</label>
                    <select wire:model="quickAddForm.brand_id" class="w-full px-3 py-2 rounded-xl bg-up-bg-muted border border-up-border text-base sm:text-xs text-up-text">
                        <option value="">— Universal (Semua Brand) —</option>
                        @foreach($allBrands as $b)
                            <option value="{{ $b->id }}">{{ $b->nama }}</option>
                        @endforeach
                    </select>
                </div>
            @endif

            @if(in_array($quickAddTipe, ['brand', 'kualitas']))
                <div>
                    <label class="block text-xs font-semibold text-up-text-secondary mb-1">Keterangan (Opsional)</label>
                    <input type="text" wire:model="quickAddForm.keterangan" placeholder="Catatan singkat..." class="w-full px-3 py-2 rounded-xl bg-up-bg-muted border border-up-border text-base sm:text-xs text-up-text" />
                </div>
            @endif
        </div>

        <x-slot:footer>
            <button type="button" wire:click="$set('showQuickAddModal', false)" class="min-h-[44px] px-4 py-2 rounded-xl bg-up-bg-muted border border-up-border text-up-text text-xs font-semibold cursor-pointer">
                Batal
            </button>
            <button type="button" wire:click="simpanQuickAdd" wire:loading.attr="disabled" class="min-h-[44px] px-5 py-2 rounded-xl bg-up-mint text-ink-950 font-bold text-xs cursor-pointer">
                <span wire:loading.remove wire:target="simpanQuickAdd">Simpan</span>
                <span wire:loading wire:target="simpanQuickAdd">Menyimpan...</span>
            </button>
        </x-slot:footer>
    </x-ui.modal>
@endif

{{-- MODAL: BULK EDIT PRODUK TERPILIH --}}
@if($showBulkEditModal)
    <x-ui.modal wire:model.live="showBulkEditModal" title="Bulk Edit Master Produk ({{ count($selectedProdukIds) }} dipilih)" subtitle="Centang atribut yang ingin diubah masal secara bersamaan." maxWidth="2xl">
        <div class="space-y-3.5">
            @if(!empty($selectedProduksPreview))
                <div class="p-3 rounded-xl bg-up-bg-muted border border-up-border space-y-2">
                    <span class="text-xs font-bold text-up-text block">Produk Terpilih ({{ count($selectedProduksPreview) }})</span>
                    <div class="max-h-32 overflow-y-auto space-y-1 divide-y divide-up-border">
                        @foreach($selectedProduksPreview as $sp)
                            <div class="pt-1 first:pt-0 flex items-center justify-between gap-2 text-xs">
                                <span class="truncate font-medium text-up-text">{{ $sp->nama }}</span>
                                <span class="font-mono text-[11px] text-up-primary shrink-0">{{ $sp->kode_produk ?? $sp->sku ?? $sp->barcode ?? '-' }}</span>
                            </div>
                        @endforeach
                    </div>
                </div>
            @endif

            {{-- Kategori --}}
            <div class="p-3 rounded-xl bg-up-bg-muted border border-up-border space-y-2">
                <label class="flex items-center justify-between cursor-pointer text-xs font-semibold text-up-text">
                    <span>Ubah Kategori</span>
                    <input type="checkbox" wire:model.live="bulkEditFields.kategori_id" class="w-4 h-4 rounded text-up-primary">
                </label>
                @if($bulkEditFields['kategori_id'] ?? false)
                    <select wire:model="bulkEditForm.kategori_id" class="w-full px-3 py-2 rounded-xl bg-up-bg-surface border border-up-border text-base sm:text-xs text-up-text">
                        <option value="">— Pilih Kategori Baru —</option>
                        @foreach($kategoriTree as $p)
                            <option value="{{ $p->id }}">{{ $p->nama }}</option>
                            @foreach($p->children as $c)
                                <option value="{{ $c->id }}">&nbsp;&nbsp;↳ {{ $c->nama }}</option>
                            @endforeach
                        @endforeach
                    </select>
                @endif
            </div>

            <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                <div class="p-3 rounded-xl bg-up-bg-muted border border-up-border space-y-2">
                    <label class="flex items-center justify-between cursor-pointer text-xs font-semibold text-up-text">
                        <span>Ubah Brand</span>
                        <input type="checkbox" wire:model.live="bulkEditFields.brand_id" class="w-4 h-4 rounded text-up-primary">
                    </label>
                    @if($bulkEditFields['brand_id'] ?? false)
                        <select wire:model="bulkEditForm.brand_id" class="w-full px-3 py-2 rounded-xl bg-up-bg-surface border border-up-border text-base sm:text-xs text-up-text">
                            <option value="">— Pilih Brand —</option>
                            @foreach($allBrands as $b) <option value="{{ $b->id }}">{{ $b->nama }}</option> @endforeach
                        </select>
                    @endif
                </div>

                <div class="p-3 rounded-xl bg-up-bg-muted border border-up-border space-y-2">
                    <label class="flex items-center justify-between cursor-pointer text-xs font-semibold text-up-text">
                        <span>Ubah Kualitas</span>
                        <input type="checkbox" wire:model.live="bulkEditFields.kualitas_id" class="w-4 h-4 rounded text-up-primary">
                    </label>
                    @if($bulkEditFields['kualitas_id'] ?? false)
                        <select wire:model="bulkEditForm.kualitas_id" class="w-full px-3 py-2 rounded-xl bg-up-bg-surface border border-up-border text-base sm:text-xs text-up-text">
                            <option value="">— Pilih Kualitas —</option>
                            @foreach($kualitasList as $k) <option value="{{ $k->id }}">{{ $k->nama }}</option> @endforeach
                        </select>
                    @endif
                </div>

                <div class="p-3 rounded-xl bg-up-bg-muted border border-up-border space-y-2">
                    <label class="flex items-center justify-between cursor-pointer text-xs font-semibold text-up-text">
                        <span>Ubah Supplier</span>
                        <input type="checkbox" wire:model.live="bulkEditFields.supplier_id" class="w-4 h-4 rounded text-up-primary">
                    </label>
                    @if($bulkEditFields['supplier_id'] ?? false)
                        <select wire:model="bulkEditForm.supplier_id" class="w-full px-3 py-2 rounded-xl bg-up-bg-surface border border-up-border text-base sm:text-xs text-up-text">
                            <option value="">— Kosongkan Supplier —</option>
                            @foreach($suppliers as $s) <option value="{{ $s->id }}">{{ $s->nama }}</option> @endforeach
                        </select>
                    @endif
                </div>

                <div class="p-3 rounded-xl bg-up-bg-muted border border-up-border space-y-2">
                    <label class="flex items-center justify-between cursor-pointer text-xs font-semibold text-up-text">
                        <span>Ubah Kondisi</span>
                        <input type="checkbox" wire:model.live="bulkEditFields.kondisi" class="w-4 h-4 rounded text-up-primary">
                    </label>
                    @if($bulkEditFields['kondisi'] ?? false)
                        <select wire:model="bulkEditForm.kondisi" class="w-full px-3 py-2 rounded-xl bg-up-bg-surface border border-up-border text-base sm:text-xs text-up-text">
                            @foreach($kondisiList as $kd) <option value="{{ $kd['kode'] }}">{{ $kd['nama'] }}</option> @endforeach
                        </select>
                    @endif
                </div>

                <div class="p-3 rounded-xl bg-up-bg-muted border border-up-border space-y-2">
                    <label class="flex items-center justify-between cursor-pointer text-xs font-semibold text-up-text">
                        <span>Ubah Satuan Dasar</span>
                        <input type="checkbox" wire:model.live="bulkEditFields.satuan" class="w-4 h-4 rounded text-up-primary">
                    </label>
                    @if($bulkEditFields['satuan'] ?? false)
                        <select wire:model="bulkEditForm.satuan" class="w-full px-3 py-2 rounded-xl bg-up-bg-surface border border-up-border text-base sm:text-xs text-up-text">
                            @foreach($satuanUnits as $su) <option value="{{ $su->kode }}">{{ $su->nama }} ({{ $su->kode }})</option> @endforeach
                        </select>
                    @endif
                </div>

                <div class="p-3 rounded-xl bg-up-bg-muted border border-up-border space-y-2">
                    <label class="flex items-center justify-between cursor-pointer text-xs font-semibold text-up-text">
                        <span>Ubah Kelas ABC</span>
                        <input type="checkbox" wire:model.live="bulkEditFields.abc_class" class="w-4 h-4 rounded text-up-primary">
                    </label>
                    @if($bulkEditFields['abc_class'] ?? false)
                        <select wire:model="bulkEditForm.abc_class" class="w-full px-3 py-2 rounded-xl bg-up-bg-surface border border-up-border text-base sm:text-xs text-up-text">
                            <option value="A">Kelas A (Fast Moving)</option>
                            <option value="B">Kelas B (Normal)</option>
                            <option value="C">Kelas C (Slow Moving)</option>
                        </select>
                    @endif
                </div>

                <div class="p-3 rounded-xl bg-up-bg-muted border border-up-border space-y-2">
                    <label class="flex items-center justify-between cursor-pointer text-xs font-semibold text-up-text">
                        <span>Status Aktif</span>
                        <input type="checkbox" wire:model.live="bulkEditFields.is_active" class="w-4 h-4 rounded text-up-primary">
                    </label>
                    @if($bulkEditFields['is_active'] ?? false)
                        <select wire:model="bulkEditForm.is_active" class="w-full px-3 py-2 rounded-xl bg-up-bg-surface border border-up-border text-base sm:text-xs text-up-text">
                            <option value="1">Aktif</option>
                            <option value="0">Nonaktif</option>
                        </select>
                    @endif
                </div>

                <div class="p-3 rounded-xl bg-up-bg-muted border border-up-border space-y-2">
                    <label class="flex items-center justify-between cursor-pointer text-xs font-semibold text-up-text">
                        <span>Pindah Lokasi Rak</span>
                        <input type="checkbox" wire:model.live="bulkEditFields.rak_id" class="w-4 h-4 rounded text-up-primary">
                    </label>
                    @if($bulkEditFields['rak_id'] ?? false)
                        <select wire:model="bulkEditForm.rak_id" class="w-full px-3 py-2 rounded-xl bg-up-bg-surface border border-up-border text-base sm:text-xs text-up-text">
                            <option value="">— Tanpa Rak —</option>
                            @foreach($raks as $rk) <option value="{{ $rk->id }}">{{ $rk->kode }} — {{ $rk->nama }}</option> @endforeach
                        </select>
                    @endif
                </div>

                <div class="p-3 rounded-xl bg-up-bg-muted border border-up-border space-y-2">
                    <label class="flex items-center justify-between cursor-pointer text-xs font-semibold text-up-text">
                        <span>Flag Harga Fleksibel</span>
                        <input type="checkbox" wire:model.live="bulkEditFields.harga_fleksibel" class="w-4 h-4 rounded text-up-primary">
                    </label>
                    @if($bulkEditFields['harga_fleksibel'] ?? false)
                        <select wire:model="bulkEditForm.harga_fleksibel" class="w-full px-3 py-2 rounded-xl bg-up-bg-surface border border-up-border text-base sm:text-xs text-up-text">
                            <option value="1">Aktifkan</option>
                            <option value="0">Nonaktifkan</option>
                        </select>
                    @endif
                </div>

                <div class="p-3 rounded-xl bg-up-bg-muted border border-up-border space-y-2">
                    <label class="flex items-center justify-between cursor-pointer text-xs font-semibold text-up-text">
                        <span>Wajib Serial Number (SN)</span>
                        <input type="checkbox" wire:model.live="bulkEditFields.sn" class="w-4 h-4 rounded text-up-primary">
                    </label>
                    @if($bulkEditFields['sn'] ?? false)
                        <select wire:model="bulkEditForm.sn" class="w-full px-3 py-2 rounded-xl bg-up-bg-surface border border-up-border text-base sm:text-xs text-up-text">
                            <option value="1">Wajib SN</option>
                            <option value="0">Tanpa SN</option>
                        </select>
                    @endif
                </div>

                <div class="p-3 rounded-xl bg-up-bg-muted border border-up-border space-y-2">
                    <label class="flex items-center justify-between cursor-pointer text-xs font-semibold text-up-text">
                        <span>Alokasi Gudang</span>
                        <input type="checkbox" wire:model.live="bulkEditFields.gudang_id" class="w-4 h-4 rounded text-up-primary">
                    </label>
                    @if($bulkEditFields['gudang_id'] ?? false)
                        <select wire:model="bulkEditForm.gudang_id" class="w-full px-3 py-2 rounded-xl bg-up-bg-surface border border-up-border text-base sm:text-xs text-up-text">
                            <option value="">— Pilih Gudang Tujuan —</option>
                            @foreach($gudangs as $gd) <option value="{{ $gd->id }}">{{ $gd->kode }} — {{ $gd->nama }}</option> @endforeach
                        </select>
                    @endif
                </div>

                <div class="p-3 rounded-xl bg-up-bg-muted border border-up-border space-y-2">
                    <label class="flex items-center justify-between cursor-pointer text-xs font-semibold text-up-text">
                        <span>Kena Pajak (PPN)</span>
                        <input type="checkbox" wire:model.live="bulkEditFields.kena_pajak" class="w-4 h-4 rounded text-up-primary">
                    </label>
                    @if($bulkEditFields['kena_pajak'] ?? false)
                        <select wire:model="bulkEditForm.kena_pajak" class="w-full px-3 py-2 rounded-xl bg-up-bg-surface border border-up-border text-base sm:text-xs text-up-text">
                            <option value="1">Ya (Kena PPN)</option>
                            <option value="0">Tidak (Non-PPN)</option>
                        </select>
                    @endif
                </div>
            </div>

            {{-- Kompatibilitas Tipe HP Masal --}}
            <div class="p-3 rounded-xl bg-up-bg-muted border border-up-border space-y-2">
                <label class="flex items-center justify-between cursor-pointer text-xs font-semibold text-up-text">
                    <span>Kompatibilitas Tipe HP</span>
                    <input type="checkbox" wire:model.live="bulkEditFields.tipe_hp" class="w-4 h-4 rounded text-up-primary">
                </label>
                @if($bulkEditFields['tipe_hp'] ?? false)
                    <div class="space-y-2 pt-2 border-t border-up-border">
                        <div class="flex items-center gap-4 text-xs text-up-text">
                            <label class="flex items-center gap-1.5 cursor-pointer">
                                <input type="radio" value="tambah" wire:model="bulkEditForm.tipe_hp_mode">
                                <span>Tambah (Append)</span>
                            </label>
                            <label class="flex items-center gap-1.5 cursor-pointer">
                                <input type="radio" value="ganti" wire:model="bulkEditForm.tipe_hp_mode">
                                <span>Ganti Semua (Overwrite)</span>
                            </label>
                        </div>
                        <select multiple wire:model="bulkEditForm.tipe_hp_ids" class="w-full h-28 px-3 py-2 rounded-xl bg-up-bg-surface border border-up-border text-base sm:text-xs text-up-text">
                            @foreach($tipeHpList as $th)
                                <option value="{{ $th->id }}">{{ $th->nama_tampilan }}</option>
                            @endforeach
                        </select>
                    </div>
                @endif
            </div>

            {{-- Min Stock & ROP --}}
            <div class="p-3 rounded-xl bg-up-bg-muted border border-up-border space-y-2">
                <label class="flex items-center justify-between cursor-pointer text-xs font-semibold text-up-text">
                    <span>Stok Minimum &amp; Reorder Point</span>
                    <input type="checkbox" wire:model.live="bulkEditFields.min_stock" class="w-4 h-4 rounded text-up-primary">
                </label>
                @if($bulkEditFields['min_stock'] ?? false)
                    <div class="grid grid-cols-2 gap-3">
                        <input type="number" min="0" wire:model="bulkEditForm.min_stock" placeholder="Stok Minimum" class="w-full px-3 py-2 rounded-xl bg-up-bg-surface border border-up-border text-base sm:text-xs text-up-text">
                        <input type="number" min="0" wire:model="bulkEditForm.reorder_point" placeholder="Reorder Point" class="w-full px-3 py-2 rounded-xl bg-up-bg-surface border border-up-border text-base sm:text-xs text-up-text">
                    </div>
                @endif
            </div>

            {{-- Penyesuaian Harga --}}
            <div class="p-3 rounded-xl bg-up-bg-muted border border-up-border space-y-2">
                <label class="flex items-center justify-between cursor-pointer text-xs font-semibold text-up-text">
                    <span>Penyesuaian Harga Jual / Margin Masal</span>
                    <input type="checkbox" wire:model.live="bulkEditFields.penyesuaian_harga" class="w-4 h-4 rounded text-up-mint">
                </label>
                @if($bulkEditFields['penyesuaian_harga'] ?? false)
                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                        <select wire:model="bulkEditForm.tipe_penyesuaian_harga" class="w-full px-3 py-2 rounded-xl bg-up-bg-surface border border-up-border text-base sm:text-xs text-up-text">
                            <option value="margin_persen">Set Margin Harga Beli (%)</option>
                            <option value="tambah_persen">Naikkan Harga Jual (%)</option>
                            <option value="potong_persen">Turunkan Harga Jual (%)</option>
                            <option value="tambah_nominal">Naikkan Nominal Tetap (Rp)</option>
                            <option value="potong_nominal">Turunkan Nominal Tetap (Rp)</option>
                        </select>
                        <input type="number" step="any" wire:model="bulkEditForm.nilai_penyesuaian_harga" placeholder="Nilai" class="w-full px-3 py-2 rounded-xl bg-up-bg-surface border border-up-border text-base sm:text-xs font-bold tabular-nums text-up-text">
                    </div>
                @endif
            </div>
        </div>

        <x-slot:footer>
            <button type="button" wire:click="closeBulkEditModal" class="min-h-[44px] px-4 py-2 rounded-xl bg-up-bg-muted border border-up-border text-up-text text-xs font-semibold cursor-pointer">
                Batal
            </button>
            <button type="button" wire:click="simpanBulkEdit" wire:loading.attr="disabled" wire:confirm="Terapkan perubahan masal ini ke {{ count($selectedProdukIds) }} master produk terpilih?" class="min-h-[44px] px-5 py-2 rounded-xl bg-up-primary text-white font-bold text-xs cursor-pointer">
                Terapkan Perubahan Masal
            </button>
        </x-slot:footer>
    </x-ui.modal>
@endif

{{-- MODAL: KUSTOMISASI SALIN DATA --}}
@if($showSalinDataModal)
    <x-ui.modal wire:model.live="showSalinDataModal" title="Kustomisasi Salin Data ({{ count($selectedProdukIds) }} produk)" maxWidth="xl">
        <div class="space-y-4">
            <div class="grid grid-cols-2 gap-2">
                <label class="flex items-center gap-2.5 p-2.5 rounded-xl border cursor-pointer {{ ($salinOptions['format'] ?? 'teks') === 'teks' ? 'bg-up-mint/10 border-up-mint/40 text-up-mint' : 'bg-up-bg-muted border-up-border text-up-text' }}">
                    <input type="radio" value="teks" wire:model.live="salinOptions.format">
                    <span class="text-xs font-bold">Format Teks WhatsApp</span>
                </label>
                <label class="flex items-center gap-2.5 p-2.5 rounded-xl border cursor-pointer {{ ($salinOptions['format'] ?? 'teks') === 'tsv' ? 'bg-up-mint/10 border-up-mint/40 text-up-mint' : 'bg-up-bg-muted border-up-border text-up-text' }}">
                    <input type="radio" value="tsv" wire:model.live="salinOptions.format">
                    <span class="text-xs font-bold">Format Tabel (TSV)</span>
                </label>
            </div>

            @if(($salinOptions['format'] ?? 'teks') === 'teks')
                <div class="grid grid-cols-1 sm:grid-cols-2 gap-3 p-3 rounded-xl bg-up-bg-muted border border-up-border">
                    <div>
                        <label class="block text-[11px] text-up-text-muted mb-1">Gaya Teks</label>
                        <div class="flex gap-2">
                            <label class="flex-1 px-2.5 py-2 rounded-lg border text-center text-xs cursor-pointer {{ ($salinOptions['gaya'] ?? 'ringkas') === 'ringkas' ? 'bg-up-mint/15 border-up-mint text-up-text font-bold' : 'bg-up-bg-surface border-up-border text-up-text-secondary' }}">
                                <input type="radio" value="ringkas" wire:model.live="salinOptions.gaya" class="hidden">1 Baris
                            </label>
                            <label class="flex-1 px-2.5 py-2 rounded-lg border text-center text-xs cursor-pointer {{ ($salinOptions['gaya'] ?? 'ringkas') === 'list' ? 'bg-up-mint/15 border-up-mint text-up-text font-bold' : 'bg-up-bg-surface border-up-border text-up-text-secondary' }}">
                                <input type="radio" value="list" wire:model.live="salinOptions.gaya" class="hidden">Multi-baris
                            </label>
                        </div>
                    </div>
                    <div>
                        <label class="block text-[11px] text-up-text-muted mb-1">Nomor WhatsApp Tujuan (Opsional)</label>
                        <input type="text" wire:model.defer="waNomorTujuan" placeholder="0812..." class="w-full px-3 py-2 rounded-lg bg-up-bg-surface border border-up-border text-base sm:text-xs text-up-text">
                    </div>
                </div>
            @endif

            <div class="grid grid-cols-2 sm:grid-cols-4 gap-2">
                @foreach([
                    'nama' => 'Nama Produk',
                    'harga' => 'Harga (' . $labelTierAktif . ')',
                    'sku' => 'Kode SKU',
                    'kualitas' => 'Kualitas',
                    'kompatibilitas' => 'Kompatibilitas',
                    'kondisi' => 'Kondisi',
                    'stok' => 'Stok Ready',
                    'rak' => 'Lokasi Rak',
                    'brand' => 'Brand',
                    'kategori' => 'Kategori',
                    'garansi' => 'Garansi',
                    'deskripsi' => 'Deskripsi',
                ] as $optKey => $optLabel)
                    <label class="flex items-center gap-2 p-2 rounded-xl border cursor-pointer text-xs {{ ($salinOptions[$optKey] ?? false) ? 'bg-up-mint/10 border-up-mint/40 text-up-text font-semibold' : 'bg-up-bg-muted border-up-border text-up-text-secondary' }}">
                        <input type="checkbox" wire:model.live="salinOptions.{{ $optKey }}" class="rounded text-up-mint">
                        <span class="truncate">{{ $optLabel }}</span>
                    </label>
                @endforeach
            </div>
        </div>

        <x-slot:footer>
            <button type="button" wire:click="closeSalinDataModal" class="min-h-[44px] px-4 py-2 rounded-xl bg-up-bg-muted border border-up-border text-up-text text-xs font-semibold cursor-pointer">
                Batal
            </button>
            @if(($salinOptions['format'] ?? 'teks') === 'teks')
                <button type="button" wire:click="kirimLangsungWa" class="min-h-[44px] px-4 py-2 rounded-xl bg-emerald-600 text-white font-bold text-xs cursor-pointer">
                    Kirim via WhatsApp
                </button>
            @endif
            <button type="button" wire:click="eksekusiSalinData" class="min-h-[44px] px-5 py-2 rounded-xl bg-up-mint text-ink-950 font-bold text-xs cursor-pointer">
                Salin ke Clipboard
            </button>
        </x-slot:footer>
    </x-ui.modal>
@endif

{{-- MODAL: VIEWFINDER KAMERA LIVE --}}
<div x-show="showModalKamera" x-cloak class="ui-v2 fixed inset-0 z-[70] flex items-center justify-center bg-slate-950/80 p-4">
    <div class="w-full max-w-md bg-up-bg-surface border border-up-border p-4 sm:p-5 rounded-2xl shadow-2xl space-y-3.5">
        <div class="flex items-center justify-between pb-2.5 border-b border-up-border">
            <h3 class="text-sm font-bold text-up-text">Viewfinder Kamera Produk</h3>
            <button type="button" @click="tutupKamera()" aria-label="Tutup kamera" class="p-2 rounded-lg text-up-text-muted hover:text-up-text cursor-pointer">&times;</button>
        </div>

        <div class="relative w-full aspect-[4/3] bg-slate-950 rounded-xl overflow-hidden border border-up-border flex items-center justify-center">
            <template x-if="isLoadingKamera">
                <p class="text-xs text-slate-300">Mengaktifkan sensor kamera...</p>
            </template>
            <template x-if="kameraError">
                <div class="p-4 text-center space-y-2">
                    <p class="text-xs text-up-red font-semibold" x-text="kameraError"></p>
                    <button type="button" @click="mulaiStream()" class="px-3 py-1.5 rounded-xl bg-up-bg-surface text-xs text-up-text cursor-pointer">Coba Lagi</button>
                </div>
            </template>
            <video x-ref="kameraVideo" autoplay playsinline muted class="w-full h-full object-cover" x-show="!isLoadingKamera && !kameraError"></video>
            <canvas x-ref="kameraCanvas" class="hidden"></canvas>
        </div>

        <div class="flex items-center gap-2">
            <button type="button" @click="switchKamera()" class="min-h-[44px] px-3 py-2 rounded-xl bg-up-bg-muted border border-up-border text-up-text text-xs font-semibold cursor-pointer">
                Putar
            </button>
            <button type="button" @click="jepretFoto()" :disabled="isLoadingKamera || !!kameraError" class="flex-1 min-h-[44px] py-2 px-4 rounded-xl bg-up-mint text-ink-950 font-bold text-xs cursor-pointer disabled:opacity-50">
                Jepret &amp; Gunakan Foto
            </button>
            <button type="button" @click="tutupKamera()" class="min-h-[44px] px-3 py-2 rounded-xl bg-up-bg-muted border border-up-border text-up-text-secondary text-xs font-semibold cursor-pointer">
                Batal
            </button>
        </div>
    </div>
</div>

{{-- Modal riwayat audit trail per produk --}}
@include('partials.riwayat-modal')

{{-- MODAL: SALDO AWAL FISIK --}}
@if($showSaldoAwalModal)
    <x-ui.modal wire:model.live="showSaldoAwalModal" title="Input Saldo Awal Fisik" subtitle="{{ $saldoAwalProdukNama }}" maxWidth="md">
        <div class="space-y-3">
            <div class="p-3 rounded-xl bg-up-mint/10 border border-up-mint/25 text-xs space-y-1">
                <p class="font-bold text-up-text">Jurnal Akuntansi Saldo Awal</p>
                <p class="text-[11px] text-up-text-secondary">
                    Debit: Persediaan Barang Dagang (130-01) / Kredit: Modal Pemilik (310-01).
                </p>
            </div>

            <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                <div>
                    <label class="block text-xs font-semibold text-up-text-secondary mb-1">Gudang *</label>
                    <select wire:model="saldoAwalForm.gudang_id" class="w-full px-3 py-2 rounded-xl bg-up-bg-muted border border-up-border text-base sm:text-xs text-up-text">
                        @foreach($gudangsCabang as $g)
                            <option value="{{ $g->id }}">{{ $g->nama }} ({{ $g->kode }})</option>
                        @endforeach
                    </select>
                    @error('saldoAwalForm.gudang_id') <span class="text-up-red text-[11px]">{{ $message }}</span> @enderror
                </div>
                <div>
                    <label class="block text-xs font-semibold text-up-text-secondary mb-1">Lokasi Rak (Opsional)</label>
                    <select wire:model="saldoAwalForm.rak_id" class="w-full px-3 py-2 rounded-xl bg-up-bg-muted border border-up-border text-base sm:text-xs text-up-text">
                        <option value="">— Tanpa Rak —</option>
                        @foreach($raks as $rk)
                            <option value="{{ $rk->id }}">{{ $rk->kode }} ({{ $rk->nama }})</option>
                        @endforeach
                    </select>
                </div>
            </div>

            <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                <div>
                    <label class="block text-xs font-semibold text-up-text-secondary mb-1">Jumlah Qty Fisik *</label>
                    <input type="number" min="1" wire:model.live="saldoAwalForm.qty" placeholder="cth: 10" class="w-full px-3 py-2 rounded-xl bg-up-bg-muted border border-up-border text-base sm:text-xs font-bold tabular-nums text-up-text" />
                    @error('saldoAwalForm.qty') <span class="text-up-red text-[11px]">{{ $message }}</span> @enderror
                </div>
                <div>
                    <label class="block text-xs font-semibold text-up-text-secondary mb-1">Harga Beli / Modal (Rp) *</label>
                    <input type="number" min="0" wire:model.live="saldoAwalForm.harga_beli" placeholder="Modal per unit..." class="w-full px-3 py-2 rounded-xl bg-up-bg-muted border border-up-border text-base sm:text-xs font-bold tabular-nums text-up-text" />
                    @error('saldoAwalForm.harga_beli') <span class="text-up-red text-[11px]">{{ $message }}</span> @enderror
                </div>
            </div>

            <div class="p-2.5 rounded-xl bg-up-bg-muted border border-up-border flex items-center justify-between text-xs">
                <span class="text-up-text-secondary">Total Nilai Saldo Awal</span>
                <span class="font-mono font-bold tabular-nums text-up-mint text-sm">
                    Rp {{ number_format((float) ($saldoAwalForm['qty'] ?? 0) * (float) ($saldoAwalForm['harga_beli'] ?? 0), 0, ',', '.') }}
                </span>
            </div>

            @if($saldoAwalProdukSn)
                <div>
                    <label class="block text-xs font-semibold text-up-amber mb-1">Daftar Serial Number ({{ (int) ($saldoAwalForm['qty'] ?? 0) }} SN unik) *</label>
                    <textarea wire:model="saldoAwalForm.sn" rows="3" placeholder="Ketik atau scan nomor seri..." class="w-full px-3 py-2 rounded-xl bg-up-bg-muted border border-up-border text-base sm:text-xs font-mono text-up-text"></textarea>
                    @error('saldoAwalForm.sn') <span class="text-up-red text-[11px]">{{ $message }}</span> @enderror
                </div>
            @endif

            <div>
                <label class="block text-xs font-semibold text-up-text-secondary mb-1">Catatan Keterangan</label>
                <input type="text" wire:model="saldoAwalForm.keterangan" placeholder="cth: Saldo awal inventori toko" class="w-full px-3 py-2 rounded-xl bg-up-bg-muted border border-up-border text-base sm:text-xs text-up-text" />
            </div>
        </div>

        <x-slot:footer>
            <button type="button" wire:click="$set('showSaldoAwalModal', false)" class="min-h-[44px] px-4 py-2 rounded-xl bg-up-bg-muted border border-up-border text-up-text text-xs font-semibold cursor-pointer">
                Batal
            </button>
            <button type="button" wire:click="simpanSaldoAwal" wire:loading.attr="disabled" class="min-h-[44px] px-5 py-2 rounded-xl bg-up-mint text-ink-950 font-bold text-xs cursor-pointer">
                <span wire:loading.remove wire:target="simpanSaldoAwal">Simpan Saldo Awal</span>
                <span wire:loading wire:target="simpanSaldoAwal">Memproses...</span>
            </button>
        </x-slot:footer>
    </x-ui.modal>
@endif

{{-- MODAL: FIND & REPLACE --}}
@if($showFindReplaceModal)
    <x-ui.modal wire:model.live="showFindReplaceModal" title="Find & Replace" maxWidth="lg">
        <div class="space-y-3">
            <div>
                <label class="block text-xs font-semibold text-up-text-secondary mb-1">Kolom target</label>
                <select wire:model="findReplaceField" class="w-full px-3 py-2 rounded-xl bg-up-bg-muted border border-up-border text-base sm:text-xs text-up-text">
                    <option value="nama">Nama Produk</option>
                    <option value="brand_kompatibel">Brand Kompatibel</option>
                    <option value="model_kompatibel">Model Kompatibel</option>
                </select>
            </div>
            <div>
                <label class="block text-xs font-semibold text-up-text-secondary mb-1">Cari teks</label>
                <input type="text" wire:model="findText" placeholder="Teks yang dicari" class="w-full px-3 py-2 rounded-xl bg-up-bg-muted border border-up-border text-base sm:text-xs text-up-text" />
            </div>
            <div>
                <label class="block text-xs font-semibold text-up-text-secondary mb-1">Ganti dengan</label>
                <input type="text" wire:model="replaceText" placeholder="Teks pengganti (kosong = hapus)" class="w-full px-3 py-2 rounded-xl bg-up-bg-muted border border-up-border text-base sm:text-xs text-up-text" />
            </div>
            <label class="flex items-center gap-2 text-xs text-up-text cursor-pointer select-none">
                <input type="checkbox" wire:model="findReplaceCaseSensitive" class="rounded text-up-primary" />
                <span>Case sensitive</span>
            </label>
            @if($findReplaceHasPreviewed)
                <div class="p-3 rounded-xl bg-up-bg-muted border border-up-border text-xs text-up-text">
                    Produk terpengaruh: <strong class="text-up-primary tabular-nums">{{ $findReplacePreviewCount }}</strong>
                </div>
            @endif
        </div>

        <x-slot:footer>
            <button type="button" wire:click="previewFindReplace" class="min-h-[44px] px-4 py-2 rounded-xl bg-up-bg-muted border border-up-border text-up-text font-bold text-xs cursor-pointer">
                Preview
            </button>
            <button type="button" wire:click="executeFindReplace" class="min-h-[44px] px-5 py-2 rounded-xl bg-up-accent text-white font-bold text-xs cursor-pointer">
                Jalankan
            </button>
        </x-slot:footer>
    </x-ui.modal>
@endif

{{-- LIGHTBOX PREVIEW GAMBAR --}}
<template x-teleport="body">
    <div
        x-show="previewImageUrl"
        x-cloak
        class="ui-v2 fixed inset-0 z-[95] flex items-center justify-center p-4 sm:p-6 bg-slate-950/80"
        @click.self="closeImagePreview()"
    >
        <div class="relative w-full max-w-4xl max-h-[90vh] bg-up-bg-surface border border-up-border rounded-2xl shadow-2xl overflow-hidden" @click.stop>
            <div class="flex items-center justify-between gap-3 px-4 sm:px-5 py-3 border-b border-up-border">
                <div class="min-w-0">
                    <p class="text-[11px] uppercase tracking-wider text-up-text-muted">Preview Gambar</p>
                    <h3 class="text-sm font-semibold text-up-text truncate" x-text="previewImageName || 'Produk'"></h3>
                </div>
                <button type="button" @click="closeImagePreview()" class="p-2 rounded-xl text-up-text-muted hover:text-up-text hover:bg-up-bg-hover cursor-pointer" title="Tutup">
                    <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="2" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12" />
                    </svg>
                </button>
            </div>
            <div class="p-4 sm:p-6 flex items-center justify-center bg-up-bg-muted">
                <img :src="previewImageUrl" :alt="previewImageName" class="max-h-[72vh] max-w-full w-auto h-auto object-contain rounded-xl">
            </div>
        </div>
    </div>
</template>
