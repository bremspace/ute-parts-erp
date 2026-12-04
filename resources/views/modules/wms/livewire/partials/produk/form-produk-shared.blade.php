@php
    $isEdit = ($mode ?? 'create') === 'edit';
    $formPrefix = $isEdit ? 'editProdukForm' : 'produkForm';
    $formData = $isEdit ? ($editProdukForm ?? []) : ($produkForm ?? []);
    $actionScope = $isEdit ? 'edit' : 'create';
    $barcodeMethodScope = $isEdit ? 'edit' : 'tambah';

    $scanAltModel = $isEdit ? 'scanBarcodeAltEdit' : 'scanBarcodeAltInput';
    $scanAltRef = $isEdit ? 'scanAltInputEdit' : 'scanAltInputCreate';

    $merekHpVar = $isEdit ? 'editKompatibelMerekHp' : 'kompatibelMerekHp';
    $merekHpVal = $isEdit ? ($editKompatibelMerekHp ?? '') : ($kompatibelMerekHp ?? '');
    $searchTipeHpVar = $isEdit ? 'searchTipeHpEdit' : 'searchTipeHpCreate';
    $searchTipeHpVal = $isEdit ? ($searchTipeHpEdit ?? '') : ($searchTipeHpCreate ?? '');
    $selectedTipeIdsVar = $isEdit ? 'editKompatibelSelectedTipeHpIds' : 'kompatibelSelectedTipeHpIds';
    $selectedTipeIdsVal = $isEdit ? ($editKompatibelSelectedTipeHpIds ?? []) : ($kompatibelSelectedTipeHpIds ?? []);
    $tipeHpOptions = $isEdit ? ($tipeHpEditOptions ?? collect()) : ($tipeHpCreateOptions ?? collect());
    $selectedTipeHps = $isEdit ? ($selectedEditTipeHps ?? collect()) : ($selectedCreateTipeHps ?? collect());

    $kualitasOptions = $isEdit ? ($kualitasEditList ?? $kualitasList) : ($kualitasCreateList ?? $kualitasList);
    $marginGuard = $isEdit ? ($marginGuardEdit ?? []) : ($marginGuardCreate ?? []);

    $fotoKameraVar = $isEdit ? 'editFotoKameraUpload' : 'fotoKameraUpload';
    $fotoUploadsVar = $isEdit ? 'editFotoUploads' : 'fotoUploads';
    $fotoKameraInputId = $isEdit ? 'input-kamera-edit' : 'input-kamera-tambah';
    $fotoFileInputId = $isEdit ? 'input-file-edit' : 'input-file-tambah';
    $fotoListBaru = $isEdit ? ($editFotoUploads ?? []) : ($fotoUploads ?? []);
    $hapusFotoBaruMethod = $isEdit ? 'hapusEditFotoUploadBaru' : 'hapusFotoUploadBaru';
    $totalFotoBadge = ($isEdit ? count($editFotoExisting ?? []) : 0) + count($fotoListBaru);

    $cKondisi = strtolower($formData['kondisi'] ?? 'baru');
    $cMeta = $kondisiMeta[$cKondisi] ?? [
        'bg' => 'bg-emerald-500/15',
        'border' => 'border-emerald-500/30',
        'text' => 'text-emerald-700 dark:text-emerald-400',
        'dot' => 'bg-emerald-500',
        'desc' => 'Baru (Segel Pabrik / Fresh Stock)',
    ];
    $cLabel = collect($kondisiList)->firstWhere('kode', $cKondisi)['nama'] ?? ucfirst($cKondisi);
    $cDesc = collect($kondisiList)->firstWhere('kode', $cKondisi)['keterangan'] ?? $cMeta['desc'];
@endphp

<div x-data="{ tab: 'utama' }" class="space-y-4">
    {{-- Tab Navigasi --}}
    <div class="flex items-center gap-1.5 p-1 bg-up-bg-muted rounded-2xl border border-up-border overflow-x-auto flex-nowrap">
        <button
            type="button"
            @click="tab = 'utama'"
            :class="tab === 'utama' ? 'bg-up-primary text-white shadow-sm' : 'text-up-text-secondary hover:text-up-text hover:bg-up-bg-hover'"
            class="flex-shrink-0 sm:flex-1 min-h-[40px] py-2 px-3 rounded-xl text-xs font-bold transition-[background-color,color] duration-150 flex items-center justify-center gap-1.5 cursor-pointer whitespace-nowrap"
        >
            <span>Info Pokok &amp; Harga</span>
            @if($errors->has($formPrefix . '.nama') || $errors->has($formPrefix . '.kategori_id') || $errors->has($formPrefix . '.harga_beli') || $errors->has($formPrefix . '.harga_jual_retail'))
                <span class="w-2 h-2 rounded-full bg-up-red" title="Input belum lengkap"></span>
            @endif
        </button>

        <button
            type="button"
            @click="tab = 'satuan'"
            :class="tab === 'satuan' ? 'bg-up-primary text-white shadow-sm' : 'text-up-text-secondary hover:text-up-text hover:bg-up-bg-hover'"
            class="flex-shrink-0 sm:flex-1 min-h-[40px] py-2 px-3 rounded-xl text-xs font-bold transition-[background-color,color] duration-150 flex items-center justify-center gap-1.5 cursor-pointer whitespace-nowrap"
        >
            <span>Multi-Satuan</span>
            @if(!empty($formData['multi_satuan']))
                <span class="px-1.5 py-0.5 rounded-full text-[11px] bg-up-mint text-ink-950 font-black tabular-nums leading-none">
                    {{ count($formData['multi_satuan']) }}
                </span>
            @endif
        </button>

        <button
            type="button"
            @click="tab = 'lanjutan'"
            :class="tab === 'lanjutan' ? 'bg-up-primary text-white shadow-sm' : 'text-up-text-secondary hover:text-up-text hover:bg-up-bg-hover'"
            class="flex-shrink-0 sm:flex-1 min-h-[40px] py-2 px-3 rounded-xl text-xs font-bold transition-[background-color,color] duration-150 flex items-center justify-center gap-1.5 cursor-pointer whitespace-nowrap"
        >
            <span>Detail &amp; Foto</span>
            @if($totalFotoBadge > 0)
                <span class="px-1.5 py-0.5 rounded-full text-[11px] bg-up-accent text-ink-950 font-black tabular-nums leading-none">
                    {{ $totalFotoBadge }} Foto
                </span>
            @endif
        </button>
    </div>

    {{-- TAB 1: INFO POKOK & HARGA --}}
    <div x-show="tab === 'utama'" class="space-y-4">
        <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
            <div>
                <label class="block text-xs font-semibold text-up-text-secondary mb-1.5">Nama Produk *</label>
                <input
                    type="text"
                    wire:model="{{ $formPrefix }}.nama"
                    placeholder="LCD iPhone 13 Original"
                    class="w-full px-3 py-2.5 rounded-xl bg-up-bg-muted border border-up-border text-base sm:text-xs font-medium text-up-text focus:outline-none focus-visible:ring-2 focus-visible:ring-up-primary"
                />
                @error($formPrefix . '.nama') <span class="text-up-red text-[11px] block mt-1">{{ $message }}</span> @enderror
            </div>

            <div>
                <div class="flex items-center justify-between mb-1.5">
                    <label class="text-xs font-semibold text-up-text-secondary">Kode Barcode / QR Utama</label>
                    <button type="button" wire:click="generateBarcodeForm('{{ $actionScope }}')" class="text-[11px] text-up-amber hover:underline font-semibold cursor-pointer">
                        Buat Otomatis
                    </button>
                </div>
                <div class="relative flex items-center">
                    <button
                        type="button"
                        onclick="window.uteBarcode && window.uteBarcode.openCameraScanner({ title: 'Scan Barcode Produk', onScan: (code) => { @this.set('{{ $formPrefix }}.barcode', code); } })"
                        class="absolute left-2 p-1.5 rounded-lg text-up-primary hover:bg-up-primary/15 cursor-pointer z-10"
                        title="Buka Scanner Barcode"
                        aria-label="Scan barcode kamera"
                    >
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="1.75" aria-hidden="true">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M12 4v1m6 11h2m-6 0h-2v4m0-11v3m0 0h.01M12 12h4.01M16 20h4M4 12h4m12 0h.01M5 8h2a1 1 0 001-1V5a1 1 0 00-1-1H5a1 1 0 00-1 1v2a1 1 0 001 1zm12 0h2a1 1 0 001-1V5a1 1 0 00-1-1h-2a1 1 0 00-1 1v2a1 1 0 001 1zM5 20h2a1 1 0 001-1v-2a1 1 0 00-1-1H5a1 1 0 00-1 1v2a1 1 0 001 1z" />
                        </svg>
                    </button>
                    <input
                        type="text"
                        wire:model.live.debounce.300ms="{{ $formPrefix }}.barcode"
                        wire:keydown.enter.prevent=""
                        placeholder="Cth: 8991234500001"
                        class="w-full pl-9 pr-3 py-2.5 rounded-xl bg-up-bg-muted border border-up-border text-base sm:text-xs font-mono font-medium text-up-text focus:outline-none focus-visible:ring-2 focus-visible:ring-up-primary"
                    />
                </div>
                @error($formPrefix . '.barcode') <span class="text-up-red text-[11px] block mt-1">{{ $message }}</span> @enderror
            </div>
        </div>

        {{-- Multi Barcode / QR Tambahan --}}
        <div
            class="p-3.5 rounded-2xl bg-up-bg-muted border border-up-border space-y-3"
            x-data="{
                init() {
                    $wire.on('barcode-alt-added', () => {
                        this.$nextTick(() => {
                            if (this.$refs['{{ $scanAltRef }}']) {
                                this.$refs['{{ $scanAltRef }}'].focus();
                            }
                        });
                    });
                }
            }"
        >
            <div class="flex items-center justify-between gap-2">
                <div>
                    <label class="block text-xs font-semibold text-up-text">Barcode Tambahan / Multi-Barcode (Supplier)</label>
                    <p class="text-[11px] text-up-text-muted">Kasir dan scanner otomatis mengenali semua kode ini.</p>
                </div>
                <span class="px-2 py-0.5 rounded-full text-[11px] font-mono font-bold bg-up-primary/10 text-up-primary border border-up-primary/20 shrink-0 tabular-nums">
                    {{ count($formData['barcode_alt_list'] ?? []) }} Terdaftar
                </span>
            </div>

            <div class="flex items-center gap-2">
                <div class="relative flex-1">
                    <input
                        type="text"
                        x-ref="{{ $scanAltRef }}"
                        wire:model="{{ $scanAltModel }}"
                        wire:keydown.enter.prevent="tambahBarcodeAltDariScan('{{ $barcodeMethodScope }}')"
                        placeholder="Scan barcode dengan scanner gun lalu Enter..."
                        autocomplete="off"
                        class="w-full pl-3 pr-10 py-2.5 rounded-xl bg-up-bg-surface border border-up-border text-base sm:text-xs font-mono font-medium text-up-text focus:outline-none focus-visible:ring-2 focus-visible:ring-up-mint"
                    />
                    <button
                        type="button"
                        onclick="window.uteBarcode && window.uteBarcode.openCameraScanner({ title: 'Scan Barcode Tambahan', onScan: (code) => { @this.call('tambahBarcodeAltDariScan', '{{ $barcodeMethodScope }}', code); } })"
                        class="absolute right-2 top-1/2 -translate-y-1/2 p-1.5 rounded-lg text-up-primary hover:bg-up-primary/15 cursor-pointer"
                        title="Scan dengan kamera"
                        aria-label="Scan barcode kamera"
                    >
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="1.75" aria-hidden="true">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M3 9a2 2 0 012-2h.93a2 2 0 001.664-.89l.812-1.22A2 2 0 0110.07 4h3.86a2 2 0 011.664.89l.812 1.22A2 2 0 0018.07 7H19a2 2 0 012 2v9a2 2 0 01-2 2H5a2 2 0 01-2-2V9z" />
                            <path stroke-linecap="round" stroke-linejoin="round" d="M15 13a3 3 0 11-6 0 3 3 0 016 0z" />
                        </svg>
                    </button>
                </div>
                <button
                    type="button"
                    wire:click="tambahBarcodeAltDariScan('{{ $barcodeMethodScope }}')"
                    class="min-h-[44px] sm:min-h-[38px] px-4 py-2 rounded-xl bg-up-primary hover:bg-up-primary-dark text-white font-bold text-xs cursor-pointer whitespace-nowrap"
                >
                    + Tambah
                </button>
            </div>

            @if(!empty($formData['barcode_alt_list']))
                <div class="space-y-2 max-h-48 overflow-y-auto pr-1">
                    @foreach($formData['barcode_alt_list'] as $idx => $altBc)
                        <div class="flex items-center gap-2" wire:key="{{ $barcodeMethodScope }}-bc-alt-{{ $idx }}">
                            <div class="relative flex-1">
                                <span class="absolute inset-y-0 left-2.5 flex items-center pointer-events-none text-[11px] font-mono font-bold text-up-mint">Alt #{{ $idx + 1 }}</span>
                                <input
                                    type="text"
                                    wire:model="{{ $formPrefix }}.barcode_alt_list.{{ $idx }}"
                                    wire:keydown.enter.prevent=""
                                    placeholder="Cth: SPL-88291"
                                    class="w-full pl-16 pr-3 py-2 rounded-xl bg-up-bg-surface border border-up-border text-base sm:text-xs font-mono text-up-text"
                                />
                            </div>
                            <button
                                type="button"
                                wire:click="hapusBarcodeAltField({{ $idx }}, '{{ $barcodeMethodScope }}')"
                                class="min-h-[40px] min-w-[40px] p-2 rounded-xl text-up-text-muted hover:text-up-red hover:bg-up-red/10 border border-up-border flex items-center justify-center cursor-pointer"
                                title="Hapus Barcode Tambahan #{{ $idx + 1 }}"
                            >
                                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="1.75" aria-hidden="true">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16" />
                                </svg>
                            </button>
                        </div>
                    @endforeach
                </div>
            @endif
        </div>

        {{-- Kategori, Kondisi, Brand, Kualitas, Supplier, Satuan --}}
        <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
            <div>
                <div class="flex items-center justify-between mb-1.5">
                    <label class="text-xs font-semibold text-up-text-secondary">Kategori Utama / Sub *</label>
                    <button type="button" wire:click="openQuickAdd('kategori')" class="text-[11px] text-up-mint hover:underline font-semibold cursor-pointer">+ Baru</button>
                </div>
                <select wire:model="{{ $formPrefix }}.kategori_id" class="w-full px-3 py-2.5 rounded-xl bg-up-bg-muted border border-up-border text-base sm:text-xs font-medium text-up-text">
                    <option value="">— Pilih Kategori —</option>
                    @foreach($kategoriTree as $parent)
                        <option value="{{ $parent->id }}" class="font-bold">{{ $parent->nama }}</option>
                        @foreach($parent->children as $child)
                            <option value="{{ $child->id }}">&nbsp;&nbsp;↳ {{ $child->nama }}</option>
                            @foreach($child->children as $grandchild)
                                <option value="{{ $grandchild->id }}">&nbsp;&nbsp;&nbsp;&nbsp;↳↳ {{ $grandchild->nama }}</option>
                            @endforeach
                        @endforeach
                    @endforeach
                </select>
                @error($formPrefix . '.kategori_id') <span class="text-up-red text-[11px] block mt-1">{{ $message }}</span> @enderror
            </div>

            <div>
                <div class="flex items-center justify-between mb-1.5">
                    <label class="text-xs font-semibold text-up-text-secondary">Kondisi Produk *</label>
                    <button type="button" wire:click="openQuickAdd('kondisi')" class="text-[11px] text-up-mint hover:underline font-semibold cursor-pointer">+ Baru</button>
                </div>
                <select wire:model.live="{{ $formPrefix }}.kondisi" class="w-full px-3 py-2.5 rounded-xl bg-up-bg-muted border border-up-border text-base sm:text-xs font-medium text-up-text">
                    @foreach($kondisiList as $knd)
                        <option value="{{ $knd['kode'] }}">{{ $knd['nama'] }} — {{ $knd['keterangan'] ?? '' }}</option>
                    @endforeach
                </select>
                <div class="mt-2 flex items-center gap-2 px-2.5 py-1.5 rounded-lg {{ $cMeta['bg'] }} border {{ $cMeta['border'] }}">
                    <span class="w-2 h-2 rounded-full {{ $cMeta['dot'] }}"></span>
                    <span class="text-[11px] font-bold {{ $cMeta['text'] }}">{{ $cLabel }}</span>
                    <span class="text-[11px] text-up-text-secondary truncate">— {{ $cDesc }}</span>
                </div>
            </div>
        </div>

        <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
            <div>
                <div class="flex items-center justify-between mb-1.5">
                    <label class="text-xs font-semibold text-up-text-secondary">Brand Part</label>
                    <button type="button" wire:click="openQuickAdd('brand')" class="text-[11px] text-up-mint hover:underline font-semibold cursor-pointer">+ Baru</button>
                </div>
                <select wire:model.live="{{ $formPrefix }}.brand_id" class="w-full px-3 py-2.5 rounded-xl bg-up-bg-muted border border-up-border text-base sm:text-xs font-medium text-up-text">
                    <option value="">— Pilih Brand Part —</option>
                    @foreach($allBrands as $b)
                        <option value="{{ $b->id }}">{{ $b->nama }}</option>
                    @endforeach
                </select>
            </div>

            <div>
                <div class="flex items-center justify-between mb-1.5">
                    <label class="text-xs font-semibold text-up-text-secondary">Kualitas</label>
                    <button type="button" wire:click="openQuickAdd('kualitas')" class="text-[11px] text-up-mint hover:underline font-semibold cursor-pointer">+ Baru</button>
                </div>
                <select wire:model="{{ $formPrefix }}.kualitas_id" class="w-full px-3 py-2.5 rounded-xl bg-up-bg-muted border border-up-border text-base sm:text-xs font-medium text-up-text">
                    <option value="">— Pilih Kualitas —</option>
                    @foreach($kualitasOptions as $k)
                        <option value="{{ $k->id }}">{{ $k->nama }} {{ $k->brand_id ? '(' . ($k->brand?->nama ?? 'Brand Khusus') . ')' : '(Universal)' }}</option>
                    @endforeach
                </select>
            </div>

            <div>
                <div class="flex items-center justify-between mb-1.5">
                    <label class="text-xs font-semibold text-up-text-secondary">Supplier Utama / Default</label>
                    <button type="button" wire:click="openQuickAdd('supplier')" class="text-[11px] text-up-mint hover:underline font-semibold cursor-pointer">+ Supplier Baru</button>
                </div>
                <select wire:model="{{ $formPrefix }}.supplier_id" class="w-full px-3 py-2.5 rounded-xl bg-up-bg-muted border border-up-border text-base sm:text-xs font-medium text-up-text">
                    <option value="">— Belum Ditentukan —</option>
                    @foreach($suppliers as $sup)
                        <option value="{{ $sup->id }}">{{ $sup->nama }} {{ $sup->telepon ? '(' . $sup->telepon . ')' : '' }}</option>
                    @endforeach
                </select>
            </div>

            <div>
                <div class="flex items-center justify-between mb-1.5">
                    <label class="text-xs font-semibold text-up-text-secondary">Satuan Dasar *</label>
                    <button type="button" wire:click="openQuickAdd('satuan')" class="text-[11px] text-up-mint hover:underline font-semibold cursor-pointer">+ Baru</button>
                </div>
                <select wire:model="{{ $formPrefix }}.satuan_kode" class="w-full px-3 py-2.5 rounded-xl bg-up-bg-muted border border-up-border text-base sm:text-xs font-medium text-up-text">
                    @foreach($satuanUnits as $s)
                        <option value="{{ $s->kode }}">{{ $s->kode }} — {{ $s->nama }}</option>
                    @endforeach
                </select>
            </div>
        </div>

        {{-- Opsi Penamaan SKU --}}
        <div class="p-3.5 rounded-2xl bg-up-bg-muted border border-up-border space-y-2.5">
            <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-2">
                <div>
                    <label class="block text-xs font-semibold text-up-text">Opsi Penamaan SKU</label>
                    <p class="text-[11px] text-up-text-muted">Tentukan format penamaan kode unik produk.</p>
                </div>
                <div class="inline-flex items-center gap-1 p-1 rounded-xl bg-up-bg-surface border border-up-border text-[11px]">
                    <button type="button" wire:click="$set('{{ $formPrefix }}.opsi_sku', 'otomatis')" class="px-2.5 py-1.5 rounded-lg font-semibold cursor-pointer {{ ($formData['opsi_sku'] ?? 'otomatis') === 'otomatis' ? 'bg-up-primary text-white' : 'text-up-text-secondary hover:text-up-text' }}">
                        Otomatis
                    </button>
                    <button type="button" wire:click="$set('{{ $formPrefix }}.opsi_sku', 'barcode')" class="px-2.5 py-1.5 rounded-lg font-semibold cursor-pointer {{ ($formData['opsi_sku'] ?? '') === 'barcode' ? 'bg-up-primary text-white' : 'text-up-text-secondary hover:text-up-text' }}">
                        Ikuti Barcode
                    </button>
                    <button type="button" wire:click="$set('{{ $formPrefix }}.opsi_sku', 'manual')" class="px-2.5 py-1.5 rounded-lg font-semibold cursor-pointer {{ ($formData['opsi_sku'] ?? '') === 'manual' ? 'bg-up-primary text-white' : 'text-up-text-secondary hover:text-up-text' }}">
                        Manual
                    </button>
                </div>
            </div>

            <div>
                @if(($formData['opsi_sku'] ?? 'otomatis') === 'otomatis')
                    <input type="text" class="w-full px-3 py-2.5 rounded-xl bg-up-bg-surface border border-up-border text-base sm:text-xs font-mono text-up-text-muted" value="SKU otomatis dibuat saat simpan (Format: SKU-XXXXXX)" disabled />
                @elseif(($formData['opsi_sku'] ?? '') === 'barcode')
                    <input type="text" wire:model="{{ $formPrefix }}.sku" class="w-full px-3 py-2.5 rounded-xl bg-up-bg-surface border border-up-border text-base sm:text-xs font-mono font-bold text-up-mint" placeholder="Mengikuti kode barcode produk" readonly />
                @else
                    <input type="text" wire:model="{{ $formPrefix }}.sku" class="w-full px-3 py-2.5 rounded-xl bg-up-bg-surface border border-up-border text-base sm:text-xs font-mono font-medium text-up-text" placeholder="Masukkan kode SKU manual (Cth: LCD-IP13-ORI)" />
                @endif
                @error($formPrefix . '.sku') <span class="text-up-red text-[11px] block mt-1">{{ $message }}</span> @enderror
            </div>
        </div>

        {{-- Kecocokan Smartphone (Multi-Kompatibilitas Tipe HP) --}}
        <div class="p-3.5 rounded-2xl bg-up-bg-muted border border-up-border space-y-3">
            <div class="flex flex-wrap items-center justify-between gap-2">
                <div>
                    <label class="block text-xs font-bold text-up-text">Kecocokan Smartphone (Kompatibilitas Tipe HP)</label>
                    <p class="text-[11px] text-up-text-muted">Pilih Merek dan Model HP yang cocok dengan part ini.</p>
                </div>
                <div class="flex items-center gap-2">
                    <span class="text-[11px] px-2 py-0.5 rounded-full bg-up-primary/10 border border-up-primary/20 text-up-primary font-mono font-semibold tabular-nums">
                        {{ count($formData['tipe_hp_ids'] ?? []) }} Terpilih
                    </span>
                    <button type="button" wire:click="openQuickAdd('tipe_hp')" class="text-[11px] text-up-mint hover:underline font-semibold cursor-pointer">+ Tambah Tipe HP Baru</button>
                </div>
            </div>

            <div class="p-3 rounded-xl bg-up-bg-surface border border-up-border space-y-3">
                <div class="grid grid-cols-1 sm:grid-cols-12 gap-3 items-center">
                    <div class="sm:col-span-5">
                        <label class="block text-[11px] font-semibold text-up-text-secondary mb-1">1. Pilih Merek HP</label>
                        <select wire:model.live="{{ $merekHpVar }}" class="w-full px-3 py-2 rounded-xl bg-up-bg-muted border border-up-border text-base sm:text-xs font-medium text-up-text">
                            <option value="">— Pilih Merek Smartphone —</option>
                            @foreach($merekHpOptions as $merek)
                                <option value="{{ $merek }}">{{ $merek }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="sm:col-span-7">
                        <label class="block text-[11px] font-semibold text-up-text-secondary mb-1">2. Cari Model {{ $merekHpVal ? "({$merekHpVal})" : '' }}</label>
                        <div class="relative">
                            <input
                                type="text"
                                wire:model.live.debounce.150ms="{{ $searchTipeHpVar }}"
                                placeholder="{{ empty($merekHpVal) ? 'Pilih merek HP dahulu...' : 'Cari tipe/model ' . $merekHpVal . '...' }}"
                                class="w-full px-3 pr-8 py-2 rounded-xl bg-up-bg-muted border border-up-border text-base sm:text-xs text-up-text {{ empty($merekHpVal) ? 'opacity-50 cursor-not-allowed' : '' }}"
                                {{ empty($merekHpVal) ? 'disabled' : '' }}
                            />
                            @if(!empty($searchTipeHpVal))
                                <button type="button" wire:click="$set('{{ $searchTipeHpVar }}', '')" aria-label="Hapus pencarian" class="absolute inset-y-0 right-2.5 flex items-center text-up-text-muted hover:text-up-text text-xs cursor-pointer">
                                    &times;
                                </button>
                            @endif
                        </div>
                    </div>
                </div>

                @if(!empty($merekHpVal))
                    <div class="space-y-2 pt-2 border-t border-up-border">
                        <div class="flex items-center justify-between text-[11px]">
                            <span class="font-medium text-up-text-secondary">
                                {{ count($selectedTipeIdsVal) }} dipilih
                            </span>
                            <div class="flex items-center gap-2">
                                <button type="button" wire:click="pilihSemuaTipeHp('{{ $actionScope }}')" class="text-up-primary hover:underline cursor-pointer font-semibold">
                                    Pilih Semua ({{ $tipeHpOptions->count() }})
                                </button>
                                <span class="text-up-text-muted">|</span>
                                <button type="button" wire:click="batalPilihSemuaTipeHp('{{ $actionScope }}')" class="text-up-text-secondary hover:text-up-text cursor-pointer">
                                    Batal Pilih
                                </button>
                            </div>
                        </div>

                        <div class="max-h-44 overflow-y-auto p-2 rounded-xl bg-up-bg-muted border border-up-border grid grid-cols-2 sm:grid-cols-3 gap-1.5">
                            @forelse($tipeHpOptions as $opt)
                                @php
                                    $sudahTerdaftar = in_array($opt->id, array_map('intval', (array) ($formData['tipe_hp_ids'] ?? [])), true);
                                    $isSelected = in_array($opt->id, array_map('intval', $selectedTipeIdsVal), true);
                                @endphp
                                <label class="flex items-center gap-2 px-2.5 py-1.5 rounded-lg border text-xs cursor-pointer select-none {{ $sudahTerdaftar ? 'bg-up-bg-surface border-up-border opacity-60' : ($isSelected ? 'bg-up-primary/15 border-up-primary/40 text-up-text font-semibold' : 'bg-up-bg-surface border-up-border hover:bg-up-bg-hover text-up-text-secondary') }}">
                                    <input
                                        type="checkbox"
                                        value="{{ $opt->id }}"
                                        wire:model.live="{{ $selectedTipeIdsVar }}"
                                        class="rounded border-up-border text-up-primary"
                                        {{ $sudahTerdaftar ? 'disabled' : '' }}
                                    >
                                    <span class="truncate flex-1">{{ $opt->nama_tampilan }}</span>
                                    @if($sudahTerdaftar)
                                        <span class="text-[11px] text-up-mint font-bold">Ada</span>
                                    @endif
                                </label>
                            @empty
                                <div class="col-span-full py-4 text-center text-xs text-up-text-muted">
                                    Tidak ada model {{ $merekHpVal }} cocok.
                                    <button type="button" wire:click="openQuickAdd('tipe_hp')" class="text-up-mint hover:underline font-semibold ml-1 cursor-pointer">+ Tambah Model Baru</button>
                                </div>
                            @endforelse
                        </div>

                        <div class="flex justify-end">
                            <button
                                type="button"
                                wire:click="tambahKompatibelKeForm('{{ $actionScope }}')"
                                class="min-h-[38px] py-1.5 px-4 rounded-xl bg-up-primary hover:bg-up-primary-dark text-white text-xs font-semibold cursor-pointer disabled:opacity-40"
                                {{ empty($selectedTipeIdsVal) ? 'disabled' : '' }}
                            >
                                + Tambahkan {{ count($selectedTipeIdsVal) > 0 ? '(' . count($selectedTipeIdsVal) . ')' : '' }} Tipe Terpilih
                            </button>
                        </div>
                    </div>
                @endif
            </div>

            @if(!empty($selectedTipeHps) && $selectedTipeHps->isNotEmpty())
                <div class="flex flex-wrap gap-2 p-2.5 rounded-xl bg-up-bg-surface border border-up-border min-h-[44px] items-center">
                    @foreach($selectedTipeHps as $th)
                        <span wire:key="chip-{{ $actionScope }}-tipe-{{ $th->id }}" class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-lg text-xs font-medium bg-up-primary/15 text-up-primary border border-up-primary/30">
                            <strong class="font-bold">{{ $th->merk }}</strong> {{ $th->model }}@if(!empty($th->kode_produk)) <span class="text-[11px] text-up-mint font-mono">({{ $th->kode_produk }})</span>@endif
                            <button type="button" wire:click="hapusKompatibelDariForm({{ $th->id }}, '{{ $actionScope }}')" class="ml-1 text-up-text-muted hover:text-up-red cursor-pointer" title="Hapus {{ $th->merk }} {{ $th->model }}">&times;</button>
                        </span>
                    @endforeach
                </div>
            @else
                <div class="p-3 rounded-xl bg-up-bg-surface border border-dashed border-up-border text-center text-xs text-up-text-muted">
                    Belum ada tipe HP kompatibel yang ditambahkan.
                </div>
            @endif
        </div>

        {{-- Skema Harga Beli & Jual + Margin Guard --}}
        <div class="p-3.5 rounded-2xl bg-up-bg-muted border border-up-border space-y-3">
            <div class="flex flex-wrap items-center justify-between gap-2">
                <span class="text-xs font-bold text-up-text">Skema Harga Beli &amp; Harga Jual</span>
                <div class="flex items-center gap-3 flex-wrap">
                    <label class="inline-flex items-center gap-1.5 text-[11px] font-semibold text-up-text-secondary cursor-pointer">
                        <input type="radio" value="manual" wire:model.live="{{ $formPrefix }}.metode_harga_beli" class="text-up-primary">
                        <span>Beli Manual</span>
                    </label>
                    <label class="inline-flex items-center gap-1.5 text-[11px] font-semibold text-up-mint cursor-pointer">
                        <input type="radio" value="average" wire:model.live="{{ $formPrefix }}.metode_harga_beli" class="text-up-mint">
                        <span>Moving Average PO</span>
                    </label>
                    <label class="inline-flex items-center gap-1.5 text-[11px] font-semibold text-up-amber cursor-pointer">
                        <input type="radio" value="tertinggi" wire:model.live="{{ $formPrefix }}.metode_harga_beli" class="text-up-amber">
                        <span>Tertinggi PO</span>
                    </label>
                </div>
            </div>

            <div class="grid grid-cols-1 sm:grid-cols-3 gap-3">
                <div>
                    <label class="block text-xs font-semibold text-up-text-secondary mb-1">Harga Beli (Rp) *</label>
                    <input type="text" inputmode="numeric" x-format-number wire:model.live.debounce.300ms="{{ $formPrefix }}.harga_beli" class="w-full px-3 py-2.5 rounded-xl bg-up-bg-surface border border-up-border text-base sm:text-xs font-bold tabular-nums text-up-text" />
                    @error($formPrefix . '.harga_beli') <span class="text-up-red text-[11px] block mt-1">{{ $message }}</span> @enderror
                </div>

                <div>
                    <div class="flex items-center justify-between mb-1">
                        <label class="block text-xs font-semibold text-up-text-secondary">Margin Jual (%)</label>
                        <label class="inline-flex items-center gap-1 cursor-pointer">
                            <input type="checkbox" wire:model.live="{{ $formPrefix }}.hitung_dari_margin" class="rounded text-up-primary w-3.5 h-3.5">
                            <span class="text-[11px] text-up-primary font-bold">Hitung Jual</span>
                        </label>
                    </div>
                    <div class="relative">
                        <input type="number" step="0.5" min="0" max="1000" wire:model.live.debounce.300ms="{{ $formPrefix }}.margin_persen" placeholder="0" class="w-full px-3 pr-8 py-2.5 rounded-xl bg-up-bg-surface border border-up-border text-base sm:text-xs font-bold tabular-nums text-up-text" />
                        <span class="absolute right-3 top-1/2 -translate-y-1/2 text-xs text-up-text-muted font-bold">%</span>
                    </div>
                </div>

                <div>
                    <label class="block text-xs font-semibold text-up-text-secondary mb-1">Harga Jual Retail (Rp) *</label>
                    <input
                        type="text"
                        inputmode="numeric"
                        x-format-number
                        wire:model.live.debounce.300ms="{{ $formPrefix }}.harga_jual_retail"
                        @if(!$isEdit) wire:change="produkHargaJualBerubah" @endif
                        class="w-full px-3 py-2.5 rounded-xl bg-up-bg-surface border border-up-border text-base sm:text-xs font-bold tabular-nums text-up-text"
                    />
                    @error($formPrefix . '.harga_jual_retail') <span class="text-up-red text-[11px] block mt-1">{{ $message }}</span> @enderror

                    @if((!function_exists('isSuperAdminOrOwner') || isSuperAdminOrOwner() || canSeeField('harga_beli') || canSeeField('margin')) && !empty($marginGuard) && ($marginGuard['harga_beli'] ?? 0) > 0)
                        <div class="mt-2 p-2.5 rounded-xl text-xs border {{ $marginGuard['status'] === 'bahaya' ? 'bg-up-red/10 border-up-red/30 text-up-red' : ($marginGuard['status'] === 'peringatan' ? 'bg-up-amber/10 border-up-amber/30 text-up-amber' : 'bg-up-mint/10 border-up-mint/30 text-up-mint') }}">
                            <p class="font-bold">{{ $marginGuard['status_label'] }} (Margin: {{ $marginGuard['margin_persen'] }}%)</p>
                            <p class="text-[11px] mt-0.5 opacity-90">{{ $marginGuard['pesan'] }}</p>
                            @if($marginGuard['status'] !== 'aman')
                                <button
                                    type="button"
                                    wire:click="terapkanRekomendasiMargin('{{ $actionScope }}')"
                                    class="mt-2 px-2.5 py-1.5 rounded-lg bg-up-primary text-white font-bold text-[11px] cursor-pointer"
                                >
                                    Gunakan Rekomendasi (Rp {{ number_format($marginGuard['rekomendasi_harga'], 0, ',', '.') }})
                                </button>
                            @endif
                        </div>
                    @endif
                </div>
            </div>
        </div>

        {{-- Harga Tier Konsumen --}}
        <div class="p-3.5 rounded-xl bg-up-primary/5 border border-up-primary/20 space-y-2">
            <p class="text-xs font-bold text-up-primary">Harga Tier Konsumen</p>
            <div class="grid grid-cols-1 sm:grid-cols-3 gap-2.5">
                @foreach(['retail' => 'Retail', 'reseller' => 'Reseller', 'agen' => 'Agen'] as $tipe => $label)
                    <div>
                        <label class="block text-[11px] font-semibold text-up-text-secondary mb-1">{{ $label }}</label>
                        <input
                            type="text"
                            inputmode="numeric"
                            x-format-number
                            wire:model.live.debounce.300ms="{{ $formPrefix }}.harga_tier.{{ $tipe }}.nominal_tetap"
                            placeholder="Nominal"
                            @if($tipe === 'retail') readonly tabindex="-1" @endif
                            class="w-full px-2.5 py-2 rounded-lg bg-up-bg-surface border border-up-border text-base sm:text-xs font-bold tabular-nums text-up-text @if($tipe === 'retail') opacity-75 cursor-not-allowed @endif"
                        />
                        <input
                            type="number"
                            wire:model.live.debounce.300ms="{{ $formPrefix }}.harga_tier.{{ $tipe }}.persen_diskon"
                            min="0" max="100" step="0.5"
                            placeholder="% diskon"
                            @if($tipe === 'retail') disabled tabindex="-1" @endif
                            class="w-full px-2.5 py-2 mt-1.5 rounded-lg bg-up-bg-surface border border-up-border text-base sm:text-xs tabular-nums text-up-text @if($tipe === 'retail') opacity-40 cursor-not-allowed @endif"
                        />
                    </div>
                @endforeach
            </div>
        </div>

        <div>
            <label class="block text-xs font-semibold text-up-text-secondary mb-1.5">Deskripsi Produk (Marketplace &amp; Detail)</label>
            <textarea
                wire:model="{{ $formPrefix }}.deskripsi"
                rows="2"
                placeholder="Spesifikasi, catatan garansi, atau petunjuk pemasangan..."
                class="w-full px-3 py-2.5 rounded-xl bg-up-bg-muted border border-up-border text-base sm:text-xs font-medium text-up-text"
            ></textarea>
        </div>
    </div>

    {{-- TAB 2: MULTI-SATUAN --}}
    <div x-show="tab === 'satuan'" x-cloak class="space-y-4">
        <div class="p-3.5 rounded-2xl bg-up-primary/10 border border-up-primary/20 flex flex-col sm:flex-row sm:items-center justify-between gap-3">
            <div>
                <h4 class="text-xs font-bold text-up-text">Konversi Multi-Satuan Kemasan</h4>
                <p class="text-[11px] text-up-text-secondary mt-0.5">Contoh: 1 Dus = 10 Pcs. Konversi dihitung otomatis saat PO &amp; GRN.</p>
            </div>
            <button
                type="button"
                wire:click="addMultiSatuan('{{ $actionScope }}')"
                class="min-h-[40px] px-3.5 py-2 rounded-xl bg-up-primary hover:bg-up-primary-dark text-white text-xs font-bold cursor-pointer whitespace-nowrap"
            >
                + Tambah Satuan
            </button>
        </div>

        @if(!empty($formData['multi_satuan']))
            <div class="space-y-3">
                @foreach($formData['multi_satuan'] as $idx => $sk)
                    <div class="p-3.5 rounded-2xl bg-up-bg-muted border border-up-border space-y-3" wire:key="{{ $actionScope }}-ms-{{ $idx }}">
                        <div class="flex flex-wrap items-center justify-between gap-2 pb-2 border-b border-up-border">
                            <span class="text-xs font-bold text-up-text">Satuan Kemasan #{{ $idx + 1 }}</span>
                            <div class="flex flex-wrap items-center gap-3">
                                <label class="inline-flex items-center gap-1.5 text-[11px] text-up-text-secondary cursor-pointer">
                                    <input type="checkbox" wire:model="{{ $formPrefix }}.multi_satuan.{{ $idx }}.is_satuan_jual" class="rounded text-up-primary">
                                    <span>Dijual di POS</span>
                                </label>
                                <label class="inline-flex items-center gap-1.5 text-[11px] text-up-text-secondary cursor-pointer">
                                    <input type="checkbox"
                                           wire:click="toggleSatuanBeli('{{ $actionScope }}', {{ $idx }})"
                                           {{ !empty($sk['is_satuan_beli']) ? 'checked' : '' }}
                                           class="rounded text-up-mint">
                                    <span class="{{ !empty($sk['is_satuan_beli']) ? 'text-up-mint font-bold' : '' }}">Default Beli PO</span>
                                </label>
                                <button type="button" wire:click="removeMultiSatuan({{ $idx }}, '{{ $actionScope }}')" class="text-xs text-up-red hover:underline font-semibold cursor-pointer">
                                    Hapus
                                </button>
                            </div>
                        </div>

                        <div class="grid grid-cols-1 sm:grid-cols-12 gap-2.5">
                            <div class="sm:col-span-5">
                                <label class="block text-[11px] font-semibold text-up-text-muted mb-1">Satuan Kemasan</label>
                                @if(!($sk['is_custom'] ?? false))
                                    <select wire:change="pilihSatuanUnit('{{ $actionScope }}', {{ $idx }}, $event.target.value)" class="w-full px-2.5 py-2 rounded-xl bg-up-bg-surface border border-up-border text-base sm:text-xs font-semibold text-up-text">
                                        <option value="">— Pilih Satuan —</option>
                                        @foreach($satuanUnits as $su)
                                            @if(strtolower($su->kode) !== strtolower($formData['satuan_kode'] ?: 'pcs'))
                                                <option value="{{ $su->kode }}" @selected(strtolower($sk['satuan_kode'] ?? '') === strtolower($su->kode))>{{ ucfirst($su->kode) }} ({{ $su->nama }})</option>
                                            @endif
                                        @endforeach
                                        <option value="__custom__">+ Ketik Satuan Baru...</option>
                                    </select>
                                @else
                                    <div class="flex items-center gap-1.5">
                                        <input type="text" wire:model="{{ $formPrefix }}.multi_satuan.{{ $idx }}.satuan_kode" wire:change="hitungKonversiMultiSatuan('{{ $actionScope }}')" placeholder="Cth: slop, ikat" class="w-full px-2.5 py-2 rounded-xl bg-up-bg-surface border border-up-border text-base sm:text-xs font-semibold text-up-text">
                                        <button type="button" wire:click="batalCustomSatuan('{{ $actionScope }}', {{ $idx }})" class="px-2.5 py-2 rounded-xl bg-up-bg-surface border border-up-border text-[11px] text-up-text-secondary cursor-pointer">Daftar</button>
                                    </div>
                                @endif
                            </div>

                            <div class="sm:col-span-3">
                                <label class="block text-[11px] font-semibold text-up-text-muted mb-1">Isi / Rasio</label>
                                <input type="number" step="any" min="0.01" wire:model="{{ $formPrefix }}.multi_satuan.{{ $idx }}.pengali" wire:change="hitungKonversiMultiSatuan('{{ $actionScope }}')" class="w-full px-2.5 py-2 rounded-xl bg-up-bg-surface border border-up-border text-base sm:text-xs tabular-nums font-bold text-up-text">
                            </div>

                            <div class="sm:col-span-4">
                                <label class="block text-[11px] font-semibold text-up-text-muted mb-1">Dari Satuan</label>
                                <select wire:model="{{ $formPrefix }}.multi_satuan.{{ $idx }}.satuan_asal" wire:change="hitungKonversiMultiSatuan('{{ $actionScope }}')" class="w-full px-2.5 py-2 rounded-xl bg-up-bg-surface border border-up-border text-base sm:text-xs font-medium text-up-text">
                                    <option value="{{ $formData['satuan_kode'] ?: 'pcs' }}">{{ $formData['satuan_kode'] ?: 'pcs' }} (Dasar)</option>
                                    @foreach($formData['multi_satuan'] as $pIdx => $prevSk)
                                        @if($pIdx < $idx && !empty($prevSk['satuan_kode']))
                                            <option value="{{ $prevSk['satuan_kode'] }}">{{ $prevSk['satuan_kode'] }}</option>
                                        @endif
                                    @endforeach
                                </select>
                            </div>
                        </div>

                        <div class="p-3 rounded-xl bg-up-bg-surface border border-up-border space-y-2">
                            <div class="flex flex-wrap items-center justify-between gap-2">
                                <span class="text-xs font-bold text-up-text">Harga Kemasan ({{ $sk['satuan_kode'] ?: 'Satuan' }})</span>
                                <div class="inline-flex p-0.5 rounded-lg bg-up-bg-muted border border-up-border text-[11px] font-semibold">
                                    <button type="button" wire:click="setModeHargaMultiSatuan('{{ $actionScope }}', {{ $idx }}, 'auto')" class="px-2.5 py-1 rounded-md cursor-pointer {{ ($sk['mode_harga'] ?? 'auto') === 'auto' ? 'bg-up-primary text-white' : 'text-up-text-secondary' }}">Otomatis</button>
                                    <button type="button" wire:click="setModeHargaMultiSatuan('{{ $actionScope }}', {{ $idx }}, 'manual')" class="px-2.5 py-1 rounded-md cursor-pointer {{ ($sk['mode_harga'] ?? 'auto') === 'manual' ? 'bg-up-mint text-ink-950' : 'text-up-text-secondary' }}">Manual</button>
                                </div>
                            </div>

                            @if(($sk['mode_harga'] ?? 'auto') === 'auto')
                                <div class="flex flex-wrap items-center justify-between gap-2 text-xs">
                                    <span class="text-up-text-secondary">
                                        Otomatis: <strong class="text-up-mint font-mono tabular-nums">Rp {{ number_format((float)($sk['harga_jual'] ?? 0), 0, ',', '.') }}</strong>
                                    </span>
                                    <div class="flex items-center gap-2">
                                        <span class="text-[11px] text-up-text-muted">Diskon (%):</span>
                                        <input type="number" step="0.5" min="0" max="100" wire:model="{{ $formPrefix }}.multi_satuan.{{ $idx }}.diskon_persen" wire:change="hitungKonversiMultiSatuan('{{ $actionScope }}')" class="w-16 px-2 py-1 rounded-lg bg-up-bg-muted border border-up-border text-xs font-mono text-center text-up-text">
                                    </div>
                                </div>
                            @else
                                <div class="grid grid-cols-1 sm:grid-cols-2 gap-2">
                                    <div>
                                        <label class="block text-[11px] text-up-text-muted mb-1">Harga Jual (Manual)</label>
                                        <input type="number" min="0" wire:model="{{ $formPrefix }}.multi_satuan.{{ $idx }}.harga_jual" class="w-full px-2.5 py-1.5 rounded-lg bg-up-bg-muted border border-up-border text-xs font-mono font-bold text-up-mint">
                                    </div>
                                    <div>
                                        <label class="block text-[11px] text-up-text-muted mb-1">Estimasi HPP</label>
                                        <input type="number" min="0" wire:model="{{ $formPrefix }}.multi_satuan.{{ $idx }}.harga_beli" class="w-full px-2.5 py-1.5 rounded-lg bg-up-bg-muted border border-up-border text-xs font-mono text-up-text">
                                    </div>
                                </div>
                            @endif

                            <div class="pt-2 border-t border-up-border flex flex-col sm:flex-row sm:items-center justify-between gap-2">
                                <span class="text-[11px] text-up-mint font-medium">
                                    1 {{ $sk['satuan_kode'] ?: '...' }} = {{ ((float)($sk['pengali'] ?? 1) + 0) }} {{ $sk['satuan_asal'] ?: ($formData['satuan_kode'] ?: 'pcs') }}
                                </span>
                                <input type="text" wire:model="{{ $formPrefix }}.multi_satuan.{{ $idx }}.barcode" placeholder="Barcode kemasan..." class="w-full sm:w-44 px-2.5 py-1.5 rounded-lg bg-up-bg-muted border border-up-border text-[11px] font-mono text-up-text">
                            </div>
                        </div>
                    </div>
                @endforeach
            </div>
        @else
            <div class="py-8 px-4 rounded-2xl bg-up-bg-muted border border-dashed border-up-border text-center space-y-2">
                <p class="text-xs text-up-text font-semibold">Satuan Tunggal ({{ $formData['satuan_kode'] ?: 'pcs' }})</p>
                <p class="text-[11px] text-up-text-muted">Tambahkan satuan kemasan jika produk dibeli atau dijual per box/dus/pack.</p>
            </div>
        @endif
    </div>

    {{-- TAB 3: DETAIL & LANJUTAN --}}
    <div x-show="tab === 'lanjutan'" x-cloak class="space-y-4">
        <div>
            <label class="block text-xs font-semibold text-up-text-secondary mb-1.5">Kompatibel Antar Produk (Substitusi / Part Pengganti)</label>
            <x-ui.searchable-multi-select model="{{ $formPrefix }}.produk_kompatibel_ids" :options="$allProdukOptions" placeholder="Cari produk substitusi atau pengganti..." />
        </div>

        <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
            <label class="p-3 rounded-xl bg-up-mint/10 border border-up-mint/30 flex items-center justify-between gap-3 cursor-pointer">
                <div>
                    <span class="block text-xs font-bold text-up-text">Serial Number (SN)</span>
                    <span class="text-[11px] text-up-text-secondary">Wajib input SN saat GRN/stok masuk &amp; penjualan</span>
                </div>
                <input type="checkbox" wire:model.defer="{{ $formPrefix }}.sn" class="w-5 h-5 rounded text-up-mint">
            </label>

            <div class="p-3 rounded-xl bg-up-amber/10 border border-up-amber/30 flex items-center justify-between gap-3">
                <div>
                    <span class="block text-xs font-bold text-up-text">Harga Fleksibel</span>
                    <span class="text-[11px] text-up-text-secondary">Input harga manual saat kasir</span>
                </div>
                @can('atur-harga-fleksibel')
                    <input type="checkbox" wire:model.defer="{{ $formPrefix }}.harga_fleksibel" class="w-5 h-5 rounded text-up-amber cursor-pointer">
                @else
                    <span class="text-[11px] text-up-text-muted">Khusus superadmin</span>
                @endcan
            </div>
        </div>

        @if(!$isEdit && auth()->user()?->hasRole('super-admin'))
            <div class="p-3.5 rounded-xl bg-up-accent/10 border border-up-accent/30 space-y-2.5">
                <p class="text-xs font-bold text-up-accent">Stok Awal (Pembelian) — Opsional</p>
                <div class="grid grid-cols-1 sm:grid-cols-3 gap-3">
                    <div>
                        <label class="block text-[11px] font-semibold text-up-text-secondary mb-1">Gudang Tujuan</label>
                        <select wire:model.live="produkForm.gudang_id" class="w-full px-3 py-2 rounded-xl bg-up-bg-surface border border-up-border text-base sm:text-xs text-up-text">
                            <option value="">— Tanpa stok awal —</option>
                            @foreach($gudangs as $g)
                                <option value="{{ $g->id }}">{{ $g->nama }} ({{ $g->kode }})</option>
                            @endforeach
                        </select>
                    </div>
                    <div>
                        <label class="block text-[11px] font-semibold text-up-text-secondary mb-1">Lokasi Rak</label>
                        <select wire:model="produkForm.rak_id" class="w-full px-3 py-2 rounded-xl bg-up-bg-surface border border-up-border text-base sm:text-xs text-up-text" @if(empty($produkForm['gudang_id'])) disabled @endif>
                            <option value="">— Tanpa Rak —</option>
                            @php
                                $filteredRaks = !empty($produkForm['gudang_id']) ? $raks->where('gudang_id', $produkForm['gudang_id']) : $raks;
                            @endphp
                            @foreach($filteredRaks as $rk)
                                <option value="{{ $rk->id }}">{{ $rk->nama }} ({{ $rk->kode }})</option>
                            @endforeach
                        </select>
                    </div>
                    <div>
                        <label class="block text-[11px] font-semibold text-up-text-secondary mb-1">Qty Stok Awal</label>
                        <input type="number" wire:model="produkForm.stok_awal" min="0" placeholder="0" class="w-full px-3 py-2 rounded-xl bg-up-bg-surface border border-up-border text-base sm:text-xs font-bold tabular-nums text-up-text" />
                    </div>
                </div>
            </div>
        @endif

        {{-- Strategi Pengadaan --}}
        <div class="p-3.5 rounded-xl bg-up-bg-muted border border-up-border space-y-3">
            <div class="flex flex-wrap items-center justify-between gap-2">
                <div class="flex items-center gap-2">
                    <span class="text-xs font-bold text-up-text">Strategi Pengadaan Stok (ABC / ROP / Min-Max)</span>
                    @if($isEdit)
                        <button type="button" wire:click="hitungOtomatisParameterEdit" class="px-2.5 py-1 rounded-lg bg-up-primary/15 hover:bg-up-primary/25 text-up-primary text-[11px] font-bold cursor-pointer">
                            Hitung Otomatis
                        </button>
                    @endif
                </div>
                <label class="inline-flex items-center gap-2 cursor-pointer">
                    <input type="checkbox" wire:model.live="{{ $formPrefix }}.is_ondemand" class="rounded text-up-accent">
                    <span class="text-xs font-semibold text-up-accent">Modified JIT (On-Demand)</span>
                </label>
            </div>

            @if($isEdit && !empty($autoAbcKeterangan))
                <div class="p-2.5 rounded-xl bg-up-primary/10 border border-up-primary/20 text-[11px] text-up-text">
                    <strong>Hasil Analisis WMS:</strong> {{ $autoAbcKeterangan }}
                </div>
            @endif

            <div class="grid grid-cols-1 sm:grid-cols-3 gap-3">
                <div class="p-2.5 rounded-xl bg-up-bg-surface border border-up-border">
                    <span class="block text-[11px] font-semibold text-up-text-muted mb-1">Klasifikasi ABC</span>
                    <span class="px-2.5 py-1 rounded-lg bg-up-primary/15 text-up-primary font-bold text-xs">
                        Kelas {{ $formData['abc_class'] ?? 'B' }}
                    </span>
                    <input type="hidden" wire:model="{{ $formPrefix }}.abc_class" value="{{ $formData['abc_class'] ?? 'B' }}">
                </div>
                <div>
                    <label class="block text-[11px] font-semibold text-up-text-secondary mb-1">Reorder Point (ROP)</label>
                    <input type="number" wire:model="{{ $formPrefix }}.reorder_point" min="0" class="w-full px-3 py-2 rounded-xl bg-up-bg-surface border border-up-border text-base sm:text-xs tabular-nums text-up-text" />
                </div>
                <div>
                    <label class="block text-[11px] font-semibold text-up-text-secondary mb-1">Min Stock</label>
                    <input type="number" wire:model="{{ $formPrefix }}.min_stock" min="0" class="w-full px-3 py-2 rounded-xl bg-up-bg-surface border border-up-border text-base sm:text-xs tabular-nums text-up-text" />
                </div>
            </div>
        </div>

        @if($isEdit)
            {{-- Lokasi Rak per Gudang (Mode Edit) --}}
            <div class="p-3.5 rounded-xl bg-up-bg-muted border border-up-border space-y-2.5">
                <p class="text-xs font-bold text-up-text">Lokasi Rak &amp; Gudang Penyimpanan</p>
                @if(!empty($editStokItems))
                    <div class="space-y-2">
                        @foreach($editStokItems as $si)
                            @php $raksForGudang = $raks->where('gudang_id', $si['gudang_id']); @endphp
                            <div class="p-2.5 rounded-xl bg-up-bg-surface border border-up-border flex flex-col sm:flex-row sm:items-center justify-between gap-2">
                                <div>
                                    <span class="font-bold text-xs text-up-text block">{{ $si['gudang_nama'] }}</span>
                                    <span class="text-[11px] text-up-text-muted tabular-nums">Stok: {{ $si['jumlah'] }} unit</span>
                                </div>
                                <div class="flex items-center gap-2">
                                    <select wire:model="editStokRaks.{{ $si['id'] }}" class="px-2.5 py-2 rounded-xl bg-up-bg-muted border border-up-border text-base sm:text-xs text-up-text min-w-[160px]">
                                        <option value="">— Tanpa Rak —</option>
                                        @foreach($raksForGudang as $rk)
                                            <option value="{{ $rk->id }}">{{ $rk->nama }} ({{ $rk->kode }})</option>
                                        @endforeach
                                    </select>
                                    <button type="button" wire:click="simpanRakStokItem({{ $si['id'] }})" class="min-h-[38px] px-3 py-1.5 rounded-xl bg-up-primary text-white text-xs font-bold cursor-pointer">
                                        Simpan Rak
                                    </button>
                                </div>
                            </div>
                        @endforeach
                    </div>
                @else
                    <p class="text-[11px] text-up-text-muted">Belum ada data inventori gudang untuk produk ini.</p>
                @endif
            </div>

            {{-- Galeri Foto Existing --}}
            @if(!empty($editFotoExisting))
                <div class="p-3.5 rounded-xl bg-up-bg-muted border border-up-border space-y-2.5">
                    <label class="block text-xs font-bold text-up-text">Galeri Foto Produk (WebP)</label>
                    <div class="grid grid-cols-2 sm:grid-cols-4 gap-3">
                        @foreach($editFotoExisting as $idx => $f)
                            <div class="rounded-xl overflow-hidden border {{ !empty($f['is_primary']) ? 'border-up-mint ring-1 ring-up-mint' : 'border-up-border' }} bg-up-bg-surface p-1.5 space-y-1.5">
                                <div class="w-full aspect-square rounded-lg overflow-hidden bg-up-bg-muted">
                                    <img src="{{ $f['thumb'] ?? $f['url'] }}" alt="Foto produk" class="w-full h-full object-cover">
                                </div>
                                <div class="flex items-center justify-between gap-1 text-[11px]">
                                    @if(empty($f['is_primary']))
                                        <button type="button" wire:click="setFotoUtama({{ $idx }})" class="text-up-mint hover:underline font-semibold cursor-pointer">Set Utama</button>
                                    @else
                                        <span class="text-up-text-muted font-semibold">Utama</span>
                                    @endif
                                    <button type="button" wire:click="hapusFotoItem({{ $idx }})" class="text-up-red hover:underline font-semibold cursor-pointer">Hapus</button>
                                </div>
                            </div>
                        @endforeach
                    </div>
                </div>
            @endif
        @endif

        {{-- Upload & Kamera Foto --}}
        <div class="p-3.5 rounded-2xl bg-up-bg-muted border border-up-border space-y-3">
            <div class="flex items-center justify-between">
                <div>
                    <label class="block text-xs font-bold text-up-text">{{ $isEdit ? 'Tambah Foto Baru' : 'Foto Produk' }}</label>
                    <p class="text-[11px] text-up-text-muted">Otomatis dikompresi ke WebP.</p>
                </div>
                <span wire:loading wire:target="{{ $fotoUploadsVar }}, {{ $fotoKameraVar }}" class="text-[11px] text-up-mint font-semibold">
                    Mengunggah...
                </span>
            </div>

            <div class="grid grid-cols-1 sm:grid-cols-2 gap-2">
                <label for="{{ $fotoKameraInputId }}" class="min-h-[44px] flex items-center justify-center gap-2 px-3 py-2 rounded-xl bg-up-mint/15 hover:bg-up-mint/25 border border-up-mint/30 text-up-mint font-bold text-xs cursor-pointer">
                    <svg class="w-4 h-4 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="1.75" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M3 9a2 2 0 012-2h.93a2 2 0 001.664-.89l.812-1.22A2 2 0 0110.07 4h3.86a2 2 0 011.664.89l.812 1.22A2 2 0 0018.07 7H19a2 2 0 012 2v9a2 2 0 01-2 2H5a2 2 0 01-2-2V9z"/>
                        <path stroke-linecap="round" stroke-linejoin="round" d="M15 13a3 3 0 11-6 0 3 3 0 016 0z"/>
                    </svg>
                    <span>Ambil Foto (Kamera)</span>
                    <input type="file" id="{{ $fotoKameraInputId }}" wire:model="{{ $fotoKameraVar }}" accept="image/*" capture="environment" class="hidden" />
                </label>

                <label for="{{ $fotoFileInputId }}" class="min-h-[44px] flex items-center justify-center gap-2 px-3 py-2 rounded-xl bg-up-bg-surface hover:bg-up-bg-hover border border-up-border text-up-text font-semibold text-xs cursor-pointer">
                    <svg class="w-4 h-4 shrink-0 text-up-text-muted" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="1.75" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M4 16l4.586-4.586a2 2 0 012.828 0L16 16m-2-2l1.586-1.586a2 2 0 012.828 0L20 14m-6-6h.01M6 20h12a2 2 0 002-2V6a2 2 0 00-2-2H6a2 2 0 00-2 2v12a2 2 0 002 2z"/>
                    </svg>
                    <span>Pilih dari Galeri / File</span>
                    <input type="file" id="{{ $fotoFileInputId }}" wire:model="{{ $fotoUploadsVar }}" multiple accept="image/*" class="hidden" />
                </label>
            </div>

            <button type="button" @click="bukaLiveKamera('{{ $barcodeMethodScope }}')" class="text-[11px] text-up-primary hover:underline font-semibold cursor-pointer">
                Buka Viewfinder Webcam / Kamera Live
            </button>

            @if(!empty($fotoListBaru))
                <div class="flex gap-2 flex-wrap pt-2 border-t border-up-border">
                    @foreach($fotoListBaru as $idx => $fu)
                        <div class="w-16 h-16 rounded-xl overflow-hidden border border-up-border bg-up-bg-surface relative">
                            <img src="{{ rescue(fn () => $fu->temporaryUrl(), '') }}" alt="Upload" class="w-full h-full object-cover">
                            <button type="button" wire:click="{{ $hapusFotoBaruMethod }}({{ $idx }})" class="absolute top-0.5 right-0.5 w-5 h-5 rounded-full bg-up-red text-white flex items-center justify-center text-[11px] cursor-pointer" title="Hapus foto">
                                &times;
                            </button>
                        </div>
                    @endforeach
                </div>
            @endif
        </div>
    </div>
</div>
