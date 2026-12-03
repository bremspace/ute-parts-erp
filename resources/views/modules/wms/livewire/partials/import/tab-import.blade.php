@if($importStep === 'upload')
    <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
        {{-- Left: Upload Box --}}
        <div class="lg:col-span-2 p-5 sm:p-6 rounded-2xl bg-up-bg-surface border border-up-border space-y-5">
            <div class="flex flex-wrap items-center justify-between gap-2 border-b border-up-border pb-3">
                <h2 class="font-bold text-sm text-up-text">1. Pilih Format &amp; Unggah File</h2>
                <span class="text-xs text-up-text-muted">Maks. 10MB (.xlsx, .xls, .csv)</span>
            </div>

            {{-- Format Sumber Data --}}
            <div class="space-y-2">
                <label class="text-xs font-bold text-up-text-secondary">Format Sumber Data:</label>
                <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                    <label class="p-3.5 rounded-xl border cursor-pointer transition-colors flex items-start gap-3 {{ $importFormat === 'standar' ? 'bg-up-primary/10 border-up-primary' : 'bg-up-bg-muted border-up-border hover:bg-up-bg-hover' }}">
                        <input type="radio" wire:model.live="importFormat" value="standar" class="mt-0.5 text-up-primary">
                        <div class="space-y-0.5">
                            <div class="font-bold text-xs text-up-text">Format Standar Excel</div>
                            <div class="text-[11px] text-up-text-secondary leading-relaxed">Template resmi dengan multi-tier harga, tipe HP, multi-satuan, lokasi rak &amp; gudang.</div>
                        </div>
                    </label>
                    <label class="p-3.5 rounded-xl border cursor-pointer transition-colors flex items-start gap-3 {{ $importFormat === 'sid_retail' ? 'bg-up-primary/10 border-up-primary' : 'bg-up-bg-muted border-up-border hover:bg-up-bg-hover' }}">
                        <input type="radio" wire:model.live="importFormat" value="sid_retail" class="mt-0.5 text-up-primary">
                        <div class="space-y-0.5">
                            <div class="font-bold text-xs text-up-text">Format SID Retail Pro</div>
                            <div class="text-[11px] text-up-text-secondary leading-relaxed">Ekspor dari software lama SID Retail (kolom kode, nama, hargabeli, hargajual, stok).</div>
                        </div>
                    </label>
                </div>
            </div>

            {{-- Threshold Kemiripan --}}
            <div class="p-4 rounded-xl bg-up-bg-muted border border-up-border space-y-3">
                <div class="flex items-center justify-between gap-2">
                    <label class="text-xs font-bold text-up-text">Sensitivitas Threshold Kemiripan Nama Produk:</label>
                    <span class="px-2.5 py-0.5 rounded-full font-mono font-bold text-xs tabular-nums bg-up-primary/15 text-up-primary border border-up-primary/30">
                        {{ $thresholdKemiripan }}%
                    </span>
                </div>
                <div class="flex items-center gap-3">
                    <input type="range" wire:model.live.debounce.300ms="thresholdKemiripan" min="50" max="100" step="1"
                           class="w-full accent-up-primary cursor-pointer">
                    <div class="flex items-center gap-1 shrink-0">
                        <input type="number" wire:model.live.debounce.300ms="thresholdKemiripan" min="50" max="100"
                               class="w-20 text-center text-base sm:text-xs font-mono font-bold tabular-nums rounded-lg bg-up-bg-surface border border-up-border py-1.5 text-up-text">
                        <span class="text-xs text-up-text-secondary">%</span>
                    </div>
                </div>
                <div class="flex items-center justify-between flex-wrap gap-2 text-[11px] text-up-text-secondary pt-2 border-t border-up-border">
                    <span>Makin tinggi (cth: 99%), makin selektif &amp; hanya nama hampir identik yang dicocokkan.</span>
                    <div class="flex items-center gap-1.5 flex-wrap">
                        <button type="button" wire:click="$set('thresholdKemiripan', 90)" class="min-h-[32px] px-2.5 py-1 rounded bg-up-bg-surface hover:bg-up-bg-hover border border-up-border text-up-text cursor-pointer font-mono">90%</button>
                        <button type="button" wire:click="$set('thresholdKemiripan', 95)" class="min-h-[32px] px-2.5 py-1 rounded bg-up-bg-surface hover:bg-up-bg-hover border border-up-border text-up-text cursor-pointer font-mono">95%</button>
                        <button type="button" wire:click="$set('thresholdKemiripan', 99)" class="min-h-[32px] px-2.5 py-1 rounded bg-up-primary/15 border border-up-primary/30 text-up-primary font-bold cursor-pointer font-mono">99% (Default)</button>
                        <button type="button" wire:click="$set('thresholdKemiripan', 100)" class="min-h-[32px] px-2.5 py-1 rounded bg-up-bg-surface hover:bg-up-bg-hover border border-up-border text-up-text cursor-pointer font-mono">100% (Identik)</button>
                    </div>
                </div>
            </div>

            @if($importFormat === 'sid_retail')
                <div class="grid grid-cols-1 sm:grid-cols-2 gap-4 p-4 rounded-xl bg-up-primary/10 border border-up-primary/25">
                    <div class="space-y-1">
                        <label class="block text-xs font-bold text-up-text-secondary">Gudang Toko (Stok Toko):</label>
                        <select wire:model="gudangTokoId" class="w-full min-h-[44px] sm:min-h-[38px] text-base sm:text-xs rounded-xl bg-up-bg-surface border border-up-border px-3 py-2 text-up-text">
                            @foreach($gudangList as $g)
                                <option value="{{ $g->id }}">{{ $g->nama }} ({{ $g->kode }})</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="space-y-1">
                        <label class="block text-xs font-bold text-up-text-secondary">Gudang Pusat (Stok Gudang):</label>
                        <select wire:model="gudangPusatId" class="w-full min-h-[44px] sm:min-h-[38px] text-base sm:text-xs rounded-xl bg-up-bg-surface border border-up-border px-3 py-2 text-up-text">
                            @foreach($gudangList as $g)
                                <option value="{{ $g->id }}">{{ $g->nama }} ({{ $g->kode }})</option>
                            @endforeach
                        </select>
                    </div>
                </div>
            @endif

            {{-- Dropzone File Upload --}}
            <div class="space-y-2"
                 x-data="{ uploading: false, progress: 0 }"
                 x-on:livewire-upload-start="uploading = true; progress = 0"
                 x-on:livewire-upload-finish="uploading = false"
                 x-on:livewire-upload-error="uploading = false"
                 x-on:livewire-upload-progress="progress = $event.detail.progress">
                <label class="text-xs font-bold text-up-text-secondary">File Excel / CSV:</label>
                <div class="border-2 border-dashed rounded-2xl p-6 text-center transition-colors relative {{ $importFile ? 'border-up-mint bg-up-mint/5' : 'border-up-border bg-up-bg-muted hover:border-up-primary' }}">
                    <input type="file" wire:model="importFile" accept=".xlsx,.xls,.csv" class="absolute inset-0 w-full h-full opacity-0 cursor-pointer z-10">

                    <div class="space-y-3 pointer-events-none">
                        <div class="inline-flex items-center justify-center w-12 h-12 rounded-2xl {{ $importFile ? 'bg-up-mint/15 text-emerald-700 dark:text-up-mint' : 'bg-up-bg-surface border border-up-border text-up-text-secondary' }}">
                            @if($importFile)
                                <svg class="w-6 h-6" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><polyline points="20 6 9 17 4 12"/></svg>
                            @else
                                <svg class="w-6 h-6" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                    <path d="M21 15v4a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-4"/><polyline points="17 8 12 3 7 8"/><line x1="12" x2="12" y1="3" y2="15"/>
                                </svg>
                            @endif
                        </div>

                        <div class="space-y-1">
                            <div class="text-xs font-bold text-up-text">
                                @if($importFile)
                                    <span class="text-emerald-700 dark:text-up-mint font-semibold inline-flex items-center justify-center gap-1.5 flex-wrap">
                                        <span>{{ $importFile->getClientOriginalName() }}</span>
                                        <span class="text-[11px] text-up-text-secondary font-mono tabular-nums">({{ number_format($importFile->getSize() / 1024, 0) }} KB)</span>
                                    </span>
                                @else
                                    <span>Klik atau seret file ke sini untuk diunggah</span>
                                @endif
                            </div>
                            <p class="text-[11px] text-up-text-secondary">Pastikan baris pertama berisi nama kolom / header template.</p>
                        </div>

                        <div x-show="uploading" x-cloak class="w-full max-w-xs mx-auto space-y-1.5 pt-2">
                            <div class="flex items-center justify-between text-xs font-mono">
                                <span class="text-up-primary font-bold font-sans">Mengunggah file...</span>
                                <span class="text-emerald-700 dark:text-up-mint font-bold tabular-nums" x-text="`${progress}%`"></span>
                            </div>
                            <div class="w-full h-2 rounded-full bg-up-bg-surface overflow-hidden p-0.5 border border-up-border">
                                <div class="h-full rounded-full bg-up-primary transition-colors duration-150" :style="`width: ${progress}%`"></div>
                            </div>
                        </div>
                    </div>
                </div>
                @error('importFile')
                    <p class="text-up-red text-xs font-semibold mt-1">{{ $message }}</p>
                @enderror
            </div>

            <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3 pt-3 border-t border-up-border">
                <label class="inline-flex items-center gap-2 cursor-pointer text-xs text-up-text-secondary hover:text-up-text min-h-[38px]">
                    <input type="checkbox" wire:model="paksaCustomMapping" class="rounded border-up-border text-up-primary focus:ring-0">
                    <span>Selalu buka jendela Custom Mapping kolom</span>
                </label>

                <button type="button"
                        wire:click="previewImport"
                        wire:loading.attr="disabled"
                        class="w-full sm:w-auto min-h-[44px] px-6 py-2.5 rounded-xl bg-up-primary hover:bg-up-primary/90 text-white font-bold text-xs cursor-pointer transition-colors inline-flex items-center justify-center gap-2 disabled:opacity-50">
                    <span wire:loading.remove wire:target="previewImport">Periksa File &amp; Preview &rarr;</span>
                    <span wire:loading wire:target="previewImport">Membaca &amp; Menganalisis...</span>
                </button>
            </div>
        </div>

        {{-- Right: Rules & Instructions --}}
        <div class="p-5 sm:p-6 rounded-2xl bg-up-bg-surface border border-up-border space-y-4">
            <h3 class="font-bold text-xs text-up-text uppercase tracking-wider">Panduan Cerdas Import</h3>
            <ul class="text-xs text-up-text-secondary space-y-3 leading-relaxed">
                <li class="flex items-start gap-2">
                    <span class="w-1.5 h-1.5 rounded-full bg-up-mint shrink-0 mt-1.5"></span>
                    <span><strong class="text-up-text">Auto-Registrasi Master:</strong> Brand, kategori, supplier, satuan, dan lokasi rak baru otomatis didaftarkan ke sistem tanpa perlu dibuat manual sebelumnya.</span>
                </li>
                <li class="flex items-start gap-2">
                    <span class="w-1.5 h-1.5 rounded-full bg-up-primary shrink-0 mt-1.5"></span>
                    <span><strong class="text-up-text">Deteksi Duplikat SKU:</strong> Jika ada SKU sama, ubah SKU langsung di tabel penyesuaian atau pilih timpa produk eksisting.</span>
                </li>
                <li class="flex items-start gap-2">
                    <span class="w-1.5 h-1.5 rounded-full bg-up-amber shrink-0 mt-1.5"></span>
                    <span><strong class="text-up-text">Pencocokan Kemiripan (99%):</strong> Produk hampir identik (&ge; 99%) ditawarkan untuk digabungkan varian &amp; tipe HP-nya agar master tetap rapi.</span>
                </li>
                <li class="flex items-start gap-2">
                    <span class="w-1.5 h-1.5 rounded-full bg-up-mint shrink-0 mt-1.5"></span>
                    <span><strong class="text-up-text">Aman &amp; Teruji:</strong> Import diproses per batch 100 baris dengan pencatatan jurnal saldo awal dan mutasi stok transparan.</span>
                </li>
            </ul>
        </div>
    </div>

@elseif($importStep === 'mapping')
    @php
        $targetOptions = [
            'Kolom Utama (Wajib)' => [
                'nama' => 'Nama Produk / Sparepart [Wajib]',
                'harga_jual' => 'Harga Jual (Retail / Eceran) [Wajib]',
                'sku' => 'Kode SKU / Part Number [Wajib / Auto]',
            ],
            'Harga & Nilai' => [
                'harga_beli' => 'Harga Beli (Modal / HPP)',
                'harga_reseller' => 'Harga Reseller',
                'harga_agen' => 'Harga Agen / Grosir',
            ],
            'Stok & Lokasi Penyimpanan' => [
                'stok_awal' => 'Stok Awal (Saldo Awal)',
                'gudang' => 'Gudang Penyimpanan',
                'rak' => 'Lokasi Rak / Bin',
                'min_stock' => 'Stok Minimum (Alert Restock)',
                'reorder_point' => 'Reorder Point (ROP)',
                'sn' => 'Lacak Serial Number (ya / tidak)',
            ],
            'Kategori, Brand & Supplier' => [
                'satuan' => 'Satuan Unit (pcs, box, set)',
                'kategori' => 'Kategori Produk',
                'sub_kategori' => 'Sub Kategori',
                'brand' => 'Brand / Merk Produk',
                'kualitas' => 'Kualitas / Grade (Original, OEM)',
                'kondisi' => 'Kondisi (baru / bekas / oem)',
                'supplier' => 'Supplier / Pemasok',
            ],
            'Kompatibilitas Smartphone' => [
                'merk_hp' => 'Merk HP / Ponsel',
                'tipe_hp' => 'Tipe / Model HP Kompatibel',
                'kompatibilitas_hp' => 'Kompatibilitas HP Bebas',
                'produk_kompatibel_sku' => 'Produk Kompatibel (Cross-SKU)',
            ],
            'Barcode & Lainnya' => [
                'barcode_1' => 'Barcode Utama',
                'barcode_2' => 'Barcode 2 (Alternatif)',
                'barcode_3' => 'Barcode 3',
                'multi_barcode' => 'Multi Barcode (Pisahkan Koma)',
                'konversi_satuan' => 'Konversi Multi Satuan',
                'deskripsi' => 'Deskripsi / Keterangan',
                'foto_url' => 'URL Foto Produk',
            ],
        ];
        $mappedVals = array_filter(array_values($columnMapping ?? []), fn ($v) => $v !== '' && $v !== null && $v !== 'abaikan');
        $hasNama = in_array('nama', $mappedVals, true);
        $hasHarga = in_array('harga_jual', $mappedVals, true);
        $hasSku = in_array('sku', $mappedVals, true);
        $totalMapped = count($mappedVals);
        $totalIgnored = count($customColumns) - $totalMapped;

        $columnsJson = array_map(fn ($c) => [
            'key' => $c['key'],
            'name' => strtolower($c['raw_name']),
            'letter' => strtolower($c['col_letter']),
            'index' => $c['index'],
        ], $customColumns);
    @endphp

    <div x-data="{
        search: '',
        filterTab: 'semua',
        columns: {{ Js::from($columnsJson) }},
        isMatch(name, key, letter, currentVal) {
            const mapping = ($wire && $wire.columnMapping && $wire.columnMapping[key] !== undefined)
                ? $wire.columnMapping[key]
                : currentVal;
            const isMapped = mapping !== '' && mapping !== null && mapping !== 'abaikan';
            const isWajib = ['nama', 'harga_jual', 'sku'].includes(mapping);

            if (this.filterTab === 'belum' && isMapped) return false;
            if (this.filterTab === 'sudah' && !isMapped) return false;
            if (this.filterTab === 'wajib' && !isWajib) return false;

            if (this.search && this.search.trim() !== '') {
                const q = this.search.toLowerCase().trim();
                const text = (name + ' ' + letter + ' ' + key + ' ' + (mapping || '')).toLowerCase();
                if (!text.includes(q)) return false;
            }
            return true;
        },
        get countSemua() { return this.columns.length; },
        get countBelum() {
            const mapping = ($wire && $wire.columnMapping) ? $wire.columnMapping : {{ Js::from($columnMapping) }};
            return this.columns.filter(c => { const val = mapping[c.key] || ''; return !val || val === 'abaikan'; }).length;
        },
        get countSudah() {
            const mapping = ($wire && $wire.columnMapping) ? $wire.columnMapping : {{ Js::from($columnMapping) }};
            return this.columns.filter(c => { const val = mapping[c.key] || ''; return val && val !== 'abaikan'; }).length;
        },
        get countWajib() {
            const mapping = ($wire && $wire.columnMapping) ? $wire.columnMapping : {{ Js::from($columnMapping) }};
            return this.columns.filter(c => ['nama', 'harga_jual', 'sku'].includes(mapping[c.key] || '')).length;
        },
        get visibleCount() {
            return this.columns.filter(c => {
                const mapping = ($wire && $wire.columnMapping) ? $wire.columnMapping : {{ Js::from($columnMapping) }};
                return this.isMatch(c.name, c.key, c.letter, mapping[c.key] || '');
            }).length;
        }
    }" class="space-y-6">
        {{-- Banner Header --}}
        <div class="p-4 sm:p-5 rounded-2xl bg-up-primary/10 border border-up-primary/30 space-y-4">
            <div class="flex flex-col lg:flex-row lg:items-center justify-between gap-4">
                <div class="space-y-1">
                    <div class="flex items-center gap-2 flex-wrap">
                        <h2 class="text-sm sm:text-base font-bold text-up-text">Fitur Custom Import Aktif (Pemetaan Kolom)</h2>
                        <span class="px-2.5 py-0.5 rounded-full text-[11px] font-mono font-bold tabular-nums bg-up-primary/15 text-up-primary border border-up-primary/30">
                            {{ count($customColumns) }} Kolom Terbaca
                        </span>
                    </div>
                    <p class="text-xs text-up-text-secondary leading-relaxed max-w-3xl">
                        Cocokkan tiap kolom file dengan field master produk sistem. Kolom dengan status <strong>Abaikan</strong> akan dilewati otomatis.
                    </p>
                </div>

                <div class="flex items-center justify-between sm:justify-end gap-2.5 bg-up-bg-surface border border-up-border px-3.5 py-2 rounded-xl shrink-0">
                    <label for="default-gudang-mapping" class="text-xs text-up-text-secondary font-semibold whitespace-nowrap">Gudang Default:</label>
                    <select id="default-gudang-mapping" wire:model="defaultGudangId" class="min-h-[38px] text-base sm:text-xs rounded-lg bg-up-bg-muted border border-up-border px-2.5 py-1 text-up-text font-medium cursor-pointer">
                        @foreach($gudangList as $g)
                            <option value="{{ $g->id }}">{{ $g->nama }} ({{ $g->kode }})</option>
                        @endforeach
                    </select>
                </div>
            </div>

            <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3 pt-3 border-t border-up-primary/20 text-xs">
                <div class="flex items-center gap-2 flex-wrap">
                    <span class="text-[11px] text-up-text-secondary font-bold uppercase tracking-wider">Validasi Utama:</span>
                    <span class="px-2.5 py-1 rounded-lg text-xs font-bold border {{ $hasNama ? 'bg-up-mint/15 text-emerald-700 dark:text-up-mint border-up-mint/30' : 'bg-up-red/15 text-up-red border-up-red/30' }}">
                        {{ $hasNama ? 'OK:' : 'Wajib:' }} Nama Produk
                    </span>
                    <span class="px-2.5 py-1 rounded-lg text-xs font-bold border {{ $hasHarga ? 'bg-up-mint/15 text-emerald-700 dark:text-up-mint border-up-mint/30' : 'bg-up-red/15 text-up-red border-up-red/30' }}">
                        {{ $hasHarga ? 'OK:' : 'Wajib:' }} Harga Jual
                    </span>
                    <span class="px-2.5 py-1 rounded-lg text-xs font-bold border {{ $hasSku ? 'bg-up-mint/15 text-emerald-700 dark:text-up-mint border-up-mint/30' : 'bg-up-amber/15 text-amber-800 dark:text-up-amber border-up-amber/30' }}">
                        {{ $hasSku ? 'SKU Terpetakan' : 'SKU (Auto-Generate)' }}
                    </span>
                </div>

                <div class="flex items-center gap-2 flex-wrap">
                    <span class="text-xs text-up-text-secondary tabular-nums">
                        <strong class="text-up-text">{{ $totalMapped }}</strong> dipetakan, <strong class="text-up-text">{{ $totalIgnored }}</strong> diabaikan
                    </span>
                    <button type="button"
                            wire:click="resetCustomMapping"
                            class="min-h-[36px] px-3 py-1.5 rounded-lg bg-up-bg-surface hover:bg-up-bg-hover border border-up-border text-up-text text-xs font-semibold cursor-pointer transition-colors">
                        Reset Rekomendasi
                    </button>
                    <button type="button"
                            wire:click="abaikanSemuaKolom"
                            class="min-h-[36px] px-3 py-1.5 rounded-lg bg-up-bg-surface hover:bg-up-red/10 border border-up-border text-up-text-secondary hover:text-up-red text-xs font-semibold cursor-pointer transition-colors">
                        Abaikan Semua
                    </button>
                </div>
            </div>
        </div>

        {{-- Search & Filter Toolbar --}}
        <div class="p-4 rounded-2xl bg-up-bg-surface border border-up-border space-y-3">
            <div class="flex flex-col sm:flex-row items-stretch sm:items-center justify-between gap-3">
                <div class="relative flex-1 max-w-md">
                    <svg class="w-4 h-4 text-up-text-muted absolute left-3 top-1/2 -translate-y-1/2 pointer-events-none" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                        <circle cx="11" cy="11" r="8"/><path d="m21 21-4.3-4.3"/>
                    </svg>
                    <input type="text"
                           x-model.debounce.100ms="search"
                           placeholder="Cari kolom file atau target mapping..."
                           class="w-full pl-9 pr-8 py-2 rounded-xl bg-up-bg-muted border border-up-border text-base sm:text-xs text-up-text placeholder:text-up-text-muted focus:outline-none focus:ring-2 focus:ring-up-primary/40">
                    <button x-cloak x-show="search.length > 0" @click="search = ''" type="button" aria-label="Hapus pencarian" class="absolute inset-y-0 right-0 pr-2.5 flex items-center text-up-text-muted hover:text-up-text cursor-pointer">
                        <svg class="w-3.5 h-3.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><path d="M18 6 6 18"/><path d="m6 6 12 12"/></svg>
                    </button>
                </div>

                <div class="flex items-center gap-1.5 overflow-x-auto pb-1 sm:pb-0 no-scrollbar">
                    <button type="button" @click="filterTab = 'semua'"
                            :class="filterTab === 'semua' ? 'bg-up-primary text-white font-bold' : 'bg-up-bg-muted text-up-text-secondary hover:bg-up-bg-hover border border-up-border'"
                            class="min-h-[38px] px-3 py-1.5 rounded-xl text-xs transition-colors inline-flex items-center gap-1.5 cursor-pointer whitespace-nowrap">
                        <span>Semua</span>
                        <span class="px-1.5 py-0.5 rounded-full text-[11px] font-mono tabular-nums" :class="filterTab === 'semua' ? 'bg-white/20 text-white' : 'bg-up-bg-surface text-up-text'" x-text="countSemua"></span>
                    </button>
                    <button type="button" @click="filterTab = 'belum'"
                            :class="filterTab === 'belum' ? 'bg-up-amber text-slate-950 font-bold' : 'bg-up-bg-muted text-up-text-secondary hover:bg-up-bg-hover border border-up-border'"
                            class="min-h-[38px] px-3 py-1.5 rounded-xl text-xs transition-colors inline-flex items-center gap-1.5 cursor-pointer whitespace-nowrap">
                        <span>Belum Dipetakan</span>
                        <span class="px-1.5 py-0.5 rounded-full text-[11px] font-mono tabular-nums" :class="filterTab === 'belum' ? 'bg-black/15 text-slate-950 font-bold' : 'bg-up-bg-surface text-up-text'" x-text="countBelum"></span>
                    </button>
                    <button type="button" @click="filterTab = 'sudah'"
                            :class="filterTab === 'sudah' ? 'bg-up-mint text-slate-950 font-bold' : 'bg-up-bg-muted text-up-text-secondary hover:bg-up-bg-hover border border-up-border'"
                            class="min-h-[38px] px-3 py-1.5 rounded-xl text-xs transition-colors inline-flex items-center gap-1.5 cursor-pointer whitespace-nowrap">
                        <span>Sudah Dipetakan</span>
                        <span class="px-1.5 py-0.5 rounded-full text-[11px] font-mono tabular-nums" :class="filterTab === 'sudah' ? 'bg-black/15 text-slate-950 font-bold' : 'bg-up-bg-surface text-up-text'" x-text="countSudah"></span>
                    </button>
                    <button type="button" @click="filterTab = 'wajib'"
                            :class="filterTab === 'wajib' ? 'bg-up-primary/15 text-up-primary border border-up-primary/40 font-bold' : 'bg-up-bg-muted text-up-text-secondary hover:bg-up-bg-hover border border-up-border'"
                            class="min-h-[38px] px-3 py-1.5 rounded-xl text-xs transition-colors inline-flex items-center gap-1.5 cursor-pointer whitespace-nowrap">
                        <span>Wajib</span>
                        <span class="px-1.5 py-0.5 rounded-full text-[11px] font-mono tabular-nums" :class="filterTab === 'wajib' ? 'bg-up-primary text-white font-bold' : 'bg-up-bg-surface text-up-text'" x-text="countWajib"></span>
                    </button>
                </div>
            </div>

            <div class="flex flex-wrap items-center justify-between gap-2 text-xs text-up-text-secondary pt-2 border-t border-up-border">
                <div class="tabular-nums">
                    Menampilkan <strong class="text-up-text" x-text="visibleCount"></strong> dari <strong class="text-up-text" x-text="countSemua"></strong> kolom
                </div>
                <div class="flex items-center gap-3 text-xs text-up-text-secondary">
                    <span class="inline-flex items-center gap-1.5"><span class="w-2 h-2 rounded-full bg-up-mint"></span>Aktif</span>
                    <span class="inline-flex items-center gap-1.5"><span class="w-2 h-2 rounded-full bg-up-primary"></span>Wajib</span>
                </div>
            </div>
        </div>

        {{-- Empty Search State --}}
        <div x-cloak x-show="visibleCount === 0" class="py-12 px-4 text-center rounded-2xl bg-up-bg-surface border border-dashed border-up-border space-y-3">
            <h4 class="text-sm font-bold text-up-text">Tidak ada kolom yang cocok</h4>
            <p class="text-xs text-up-text-secondary max-w-sm mx-auto">Tidak ditemukan kolom yang cocok dengan kata kunci atau filter saat ini.</p>
            <button type="button" @click="search = ''; filterTab = 'semua'" class="min-h-[40px] px-4 py-2 rounded-xl bg-up-primary/10 hover:bg-up-primary/20 text-up-primary text-xs font-bold transition-colors cursor-pointer">
                Reset Pencarian &amp; Filter
            </button>
        </div>

        {{-- Mobile Cards (< md) --}}
        <div class="md:hidden space-y-3" x-show="visibleCount > 0">
            @foreach($customColumns as $col)
                @php
                    $selectedTarget = $columnMapping[$col['key']] ?? '';
                    $isTargetRequired = in_array($selectedTarget, ['sku', 'nama', 'harga_jual'], true);
                    $isTargetActive = ! empty($selectedTarget);
                @endphp
                <div x-show="isMatch('{{ strtolower(addslashes($col['raw_name'])) }}', '{{ $col['key'] }}', '{{ strtolower($col['col_letter']) }}', '{{ $selectedTarget }}')"
                     wire:key="card-{{ $col['key'] }}"
                     class="p-4 rounded-2xl border space-y-3 {{ $isTargetRequired ? 'bg-up-primary/5 border-up-primary/40' : ($isTargetActive ? 'bg-up-mint/5 border-up-mint/30' : 'bg-up-bg-surface border-up-border') }}">
                    <div class="flex items-start justify-between gap-2">
                        <div class="flex items-center gap-2.5 min-w-0">
                            <span class="shrink-0 w-8 h-8 rounded-xl font-mono text-xs font-bold flex items-center justify-center {{ $isTargetRequired ? 'bg-up-primary/15 text-up-primary border border-up-primary/30' : ($isTargetActive ? 'bg-up-mint/15 text-emerald-700 dark:text-up-mint border border-up-mint/30' : 'bg-up-bg-muted text-up-text-secondary') }}">
                                {{ $col['col_letter'] }}
                            </span>
                            <div class="min-w-0">
                                <div class="font-bold text-sm text-up-text truncate" title="{{ $col['raw_name'] }}">{{ $col['raw_name'] }}</div>
                                <div class="text-[11px] text-up-text-muted font-mono tabular-nums">Index #{{ $col['index'] }}</div>
                            </div>
                        </div>

                        <div class="flex items-center gap-1.5 shrink-0">
                            @if($isTargetRequired)
                                <span class="px-2 py-0.5 rounded-full bg-up-primary/15 text-up-primary text-[11px] font-bold border border-up-primary/30">Wajib</span>
                            @elseif($isTargetActive)
                                <span class="px-2 py-0.5 rounded-full bg-up-mint/15 text-emerald-700 dark:text-up-mint text-[11px] font-bold border border-up-mint/30">Aktif</span>
                            @else
                                <span class="px-2 py-0.5 rounded-full bg-up-bg-muted text-up-text-muted text-[11px]">Abaikan</span>
                            @endif

                            @if($isTargetActive)
                                <button type="button" wire:click="clearColumnMapping('{{ $col['key'] }}')" title="Abaikan kolom ini"
                                        class="w-8 h-8 rounded-lg bg-up-bg-muted hover:bg-up-red/15 text-up-text-secondary hover:text-up-red flex items-center justify-center transition-colors cursor-pointer">
                                    <svg class="w-3.5 h-3.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><path d="M18 6 6 18"/><path d="m6 6 12 12"/></svg>
                                </button>
                            @endif
                        </div>
                    </div>

                    <div class="space-y-1">
                        <div class="text-[11px] text-up-text-muted font-semibold uppercase tracking-wider">Contoh Nilai Data:</div>
                        @if(! empty($col['sample_values']))
                            <div class="flex items-center gap-1.5 overflow-x-auto pb-1 no-scrollbar">
                                @foreach($col['sample_values'] as $sample)
                                    <span class="shrink-0 px-2 py-0.5 rounded-lg bg-up-bg-muted border border-up-border text-[11px] font-mono text-up-text max-w-[220px] truncate" title="{{ $sample }}">
                                        {{ $sample }}
                                    </span>
                                @endforeach
                            </div>
                        @else
                            <div class="text-[11px] text-up-text-muted italic">(sel kosong / tidak ada sampel)</div>
                        @endif
                    </div>

                    <div class="space-y-1">
                        <label for="mobile-select-{{ $col['key'] }}" class="text-[11px] text-up-text-secondary font-semibold uppercase tracking-wider">Petakan ke Field Master:</label>
                        <select id="mobile-select-{{ $col['key'] }}"
                                wire:key="mobile-sel-{{ $col['key'] }}"
                                wire:model.live="columnMapping.{{ $col['key'] }}"
                                class="w-full min-h-[44px] text-base rounded-xl px-3 py-2 border cursor-pointer {{ $isTargetRequired ? 'bg-up-primary/10 border-up-primary text-up-primary font-bold' : ($isTargetActive ? 'bg-up-bg-muted border-up-mint/50 text-emerald-700 dark:text-up-mint font-semibold' : 'bg-up-bg-muted border-up-border text-up-text-secondary') }}">
                            <option value="">-- Abaikan Kolom Ini (Tidak Diimpor) --</option>
                            @foreach($targetOptions as $groupLabel => $opts)
                                <optgroup label="{{ $groupLabel }}">
                                    @foreach($opts as $val => $label)
                                        <option value="{{ $val }}">{{ $label }}</option>
                                    @endforeach
                                </optgroup>
                            @endforeach
                        </select>
                    </div>
                </div>
            @endforeach
        </div>

        {{-- Desktop Table (>= md) --}}
        <div class="hidden md:block p-5 rounded-2xl bg-up-bg-surface border border-up-border" x-show="visibleCount > 0">
            <div class="overflow-x-auto">
                <table class="w-full text-left text-xs border-collapse">
                    <thead>
                        <tr class="border-b border-up-border text-[11px] text-up-text-secondary uppercase tracking-wider">
                            <th class="py-3 px-3 w-16 text-center">Kolom</th>
                            <th class="py-3 px-4 w-1/4">Nama Kolom di File</th>
                            <th class="py-3 px-4 w-1/3">Contoh Nilai Data</th>
                            <th class="py-3 px-2 w-8 text-center">&rarr;</th>
                            <th class="py-3 px-4">Dipetakan ke Kolom Master Produk</th>
                            <th class="py-3 px-3 w-14 text-center">Aksi</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-up-border">
                        @foreach($customColumns as $col)
                            @php
                                $selectedTarget = $columnMapping[$col['key']] ?? '';
                                $isTargetRequired = in_array($selectedTarget, ['sku', 'nama', 'harga_jual'], true);
                                $isTargetActive = ! empty($selectedTarget);
                            @endphp
                            <tr x-show="isMatch('{{ strtolower(addslashes($col['raw_name'])) }}', '{{ $col['key'] }}', '{{ strtolower($col['col_letter']) }}', '{{ $selectedTarget }}')"
                                wire:key="row-{{ $col['key'] }}"
                                class="hover:bg-up-bg-hover transition-colors {{ $isTargetRequired ? 'bg-up-primary/5' : ($isTargetActive ? 'bg-up-mint/5' : '') }}">
                                <td class="py-3 px-3 text-center">
                                    <span class="inline-flex items-center justify-center min-w-[28px] h-7 px-2 rounded-lg font-mono text-[11px] font-bold {{ $isTargetRequired ? 'bg-up-primary/15 text-up-primary border border-up-primary/30' : ($isTargetActive ? 'bg-up-mint/15 text-emerald-700 dark:text-up-mint border border-up-mint/30' : 'bg-up-bg-muted text-up-text-secondary') }}">
                                        {{ $col['col_letter'] }}
                                    </span>
                                </td>
                                <td class="py-3 px-4">
                                    <div class="font-bold text-xs text-up-text">{{ $col['raw_name'] }}</div>
                                    <div class="text-[11px] text-up-text-muted font-mono tabular-nums mt-0.5">Index #{{ $col['index'] }}</div>
                                </td>
                                <td class="py-3 px-4">
                                    @if(! empty($col['sample_values']))
                                        <div class="flex flex-wrap gap-1.5 max-h-24 overflow-y-auto">
                                            @foreach($col['sample_values'] as $sample)
                                                <span class="px-2 py-0.5 rounded bg-up-bg-muted border border-up-border text-[11px] font-mono text-up-text max-w-[200px] truncate" title="{{ $sample }}">{{ $sample }}</span>
                                            @endforeach
                                        </div>
                                    @else
                                        <span class="text-[11px] text-up-text-muted italic">(sel kosong / tidak ada sampel)</span>
                                    @endif
                                </td>
                                <td class="py-3 px-2 text-center text-up-text-muted text-sm font-bold">&rarr;</td>
                                <td class="py-3 px-4">
                                    <div class="flex items-center gap-2">
                                        <select id="desktop-select-{{ $col['key'] }}"
                                                wire:key="desktop-sel-{{ $col['key'] }}"
                                                wire:model.live="columnMapping.{{ $col['key'] }}"
                                                class="w-full text-xs rounded-xl px-3 py-2 border cursor-pointer {{ $isTargetRequired ? 'bg-up-primary/10 border-up-primary text-up-primary font-bold' : ($isTargetActive ? 'bg-up-bg-muted border-up-mint/50 text-emerald-700 dark:text-up-mint font-semibold' : 'bg-up-bg-muted border-up-border text-up-text-secondary') }}">
                                            <option value="">-- Abaikan Kolom Ini (Tidak Diimpor) --</option>
                                            @foreach($targetOptions as $groupLabel => $opts)
                                                <optgroup label="{{ $groupLabel }}">
                                                    @foreach($opts as $val => $label)
                                                        <option value="{{ $val }}">{{ $label }}</option>
                                                    @endforeach
                                                </optgroup>
                                            @endforeach
                                        </select>

                                        @if($isTargetRequired)
                                            <span class="px-2 py-1 rounded-md bg-up-primary/15 text-up-primary text-[11px] font-bold uppercase whitespace-nowrap border border-up-primary/30">Wajib</span>
                                        @elseif($isTargetActive)
                                            <span class="px-2 py-1 rounded-md bg-up-mint/15 text-emerald-700 dark:text-up-mint text-[11px] font-bold uppercase whitespace-nowrap border border-up-mint/30">Aktif</span>
                                        @else
                                            <span class="text-[11px] text-up-text-muted whitespace-nowrap italic px-1">Dilewati</span>
                                        @endif
                                    </div>
                                </td>
                                <td class="py-3 px-3 text-center">
                                    @if($isTargetActive)
                                        <button type="button" wire:click="clearColumnMapping('{{ $col['key'] }}')" title="Abaikan kolom ini"
                                                class="w-7 h-7 rounded-lg bg-up-bg-muted hover:bg-up-red/15 text-up-text-secondary hover:text-up-red inline-flex items-center justify-center transition-colors cursor-pointer">
                                            <svg class="w-3.5 h-3.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><path d="M18 6 6 18"/><path d="m6 6 12 12"/></svg>
                                        </button>
                                    @else
                                        <span class="text-up-text-muted text-xs">-</span>
                                    @endif
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </div>

        {{-- Sticky Action Bar --}}
        <div class="sticky bottom-4 z-30 p-3.5 sm:p-4 rounded-2xl bg-up-bg-surface border border-up-border shadow-xl">
            <div class="flex flex-col sm:flex-row items-center justify-between gap-3 max-w-7xl mx-auto">
                <div class="flex items-center gap-1.5 sm:gap-2 flex-wrap justify-center sm:justify-start w-full sm:w-auto text-xs">
                    <span class="text-[11px] font-bold text-up-text-muted uppercase tracking-wider hidden sm:inline">Status:</span>
                    <span class="px-2.5 py-1 rounded-lg text-xs font-bold border {{ $hasNama ? 'bg-up-mint/15 text-emerald-700 dark:text-up-mint border-up-mint/30' : 'bg-up-red/15 text-up-red border-up-red/30' }}">
                        Nama {{ $hasNama ? 'OK' : '[Wajib]' }}
                    </span>
                    <span class="px-2.5 py-1 rounded-lg text-xs font-bold border {{ $hasHarga ? 'bg-up-mint/15 text-emerald-700 dark:text-up-mint border-up-mint/30' : 'bg-up-red/15 text-up-red border-up-red/30' }}">
                        Harga {{ $hasHarga ? 'OK' : '[Wajib]' }}
                    </span>
                    <span class="px-2.5 py-1 rounded-lg text-xs font-bold border {{ $hasSku ? 'bg-up-mint/15 text-emerald-700 dark:text-up-mint border-up-mint/30' : 'bg-up-amber/15 text-amber-800 dark:text-up-amber border-up-amber/30' }}">
                        SKU {{ $hasSku ? 'OK' : '(Auto)' }}
                    </span>
                </div>

                <div class="flex items-center gap-2.5 w-full sm:w-auto justify-end">
                    <button type="button" wire:click="resetUpload"
                            class="min-h-[44px] px-4 py-2.5 rounded-xl bg-up-bg-muted hover:bg-up-bg-hover border border-up-border text-up-text font-semibold text-xs cursor-pointer transition-colors whitespace-nowrap">
                        &larr; Ganti File
                    </button>
                    <button type="button" wire:click="applyCustomMappingAndPreview" wire:loading.attr="disabled"
                            class="flex-1 sm:flex-initial min-h-[44px] px-6 py-2.5 rounded-xl bg-up-primary hover:bg-up-primary/90 text-white font-bold text-xs cursor-pointer transition-colors inline-flex items-center justify-center gap-2 whitespace-nowrap disabled:opacity-50">
                        <span wire:loading.remove wire:target="applyCustomMappingAndPreview">Terapkan Pemetaan &amp; Buka Preview &rarr;</span>
                        <span wire:loading wire:target="applyCustomMappingAndPreview">Menerapkan Pemetaan...</span>
                    </button>
                </div>
            </div>
        </div>
    </div>

@elseif($importStep === 'preview')
    <div x-data="{ submitting: false }" class="space-y-6">
        {{-- Top 4 Metrics --}}
        <div class="grid grid-cols-2 sm:grid-cols-4 gap-3 sm:gap-4">
            <div class="p-4 rounded-xl bg-up-bg-surface border border-up-border">
                <div class="text-[11px] text-up-text-muted uppercase font-semibold">Total Baris File</div>
                <div class="text-2xl font-bold text-up-text tabular-nums mt-0.5">{{ $importPreview['total_baris'] ?? 0 }}</div>
            </div>
            <div class="p-4 rounded-xl bg-up-mint/10 border border-up-mint/30">
                <div class="text-[11px] text-emerald-700 dark:text-up-mint uppercase font-semibold">Valid &amp; Siap Diimpor</div>
                <div class="text-2xl font-bold text-emerald-700 dark:text-up-mint tabular-nums mt-0.5">{{ $importPreview['valid'] ?? 0 }}</div>
            </div>
            <div class="p-4 rounded-xl {{ ($importPreview['total_duplikat_rows'] ?? 0) > 0 ? 'bg-up-primary/10 border border-up-primary/30' : 'bg-up-bg-surface border border-up-border' }}">
                <div class="text-[11px] {{ ($importPreview['total_duplikat_rows'] ?? 0) > 0 ? 'text-up-primary font-bold' : 'text-up-text-muted' }} uppercase">Duplikasi SKU / Barcode</div>
                <div class="text-2xl font-bold {{ ($importPreview['total_duplikat_rows'] ?? 0) > 0 ? 'text-up-primary' : 'text-up-text-secondary' }} tabular-nums mt-0.5">{{ $importPreview['total_duplikat_rows'] ?? 0 }}</div>
            </div>
            <div class="p-4 rounded-xl {{ ($importPreview['invalid'] ?? 0) > 0 ? 'bg-up-red/10 border border-up-red/30' : 'bg-up-bg-surface border border-up-border' }}">
                <div class="text-[11px] {{ ($importPreview['invalid'] ?? 0) > 0 ? 'text-up-red font-bold' : 'text-up-text-muted' }} uppercase">Baris Bermasalah</div>
                <div class="text-2xl font-bold {{ ($importPreview['invalid'] ?? 0) > 0 ? 'text-up-red' : 'text-up-text-secondary' }} tabular-nums mt-0.5">{{ $importPreview['invalid'] ?? 0 }}</div>
            </div>
        </div>

        {{-- Panel 1: Duplikasi SKU / Barcode --}}
        @if(! empty($importPreview['duplikat_rows']))
            @php
                $duplikatList = $importPreview['duplikat_rows'] ?? [];
                $totalDuplikatCount = count($duplikatList);
                $displayedDuplikatRows = array_slice($duplikatList, 0, 100);
            @endphp
            <div class="p-4 sm:p-5 rounded-2xl bg-up-primary/10 border border-up-primary/30 space-y-4">
                <div>
                    <h3 class="text-sm font-bold text-up-primary">Penyesuaian Duplikasi SKU / Barcode ({{ $totalDuplikatCount }} Baris)</h3>
                    <p class="text-xs text-up-text-secondary mt-0.5">
                        Ubah SKU langsung di sini, pilih timpa/update produk eksisting, kosongkan barcode duplikat, atau lewati baris.
                    </p>
                </div>

                <div class="p-3 rounded-xl bg-up-bg-surface border border-up-border flex flex-col sm:flex-row sm:items-center justify-between gap-2.5">
                    <span class="text-xs text-up-text font-semibold">Terapkan ke Seluruh Duplikat:</span>
                    <div class="flex items-center gap-2 flex-wrap">
                        <button type="button" wire:click="setAksiDuplikatSemua('ganti_sku')" class="min-h-[36px] px-3 py-1.5 rounded-lg text-[11px] font-bold bg-up-primary hover:bg-up-primary/90 text-white cursor-pointer transition-colors">
                            Ganti Semua SKU
                        </button>
                        <button type="button" wire:click="setAksiDuplikatSemua('timpa_update')" class="min-h-[36px] px-3 py-1.5 rounded-lg text-[11px] font-bold bg-up-mint hover:bg-up-mint/90 text-slate-950 cursor-pointer transition-colors">
                            Timpa Semua Data DB
                        </button>
                        <button type="button" wire:click="kosongkanSemuaBarcodeDuplikat" class="min-h-[36px] px-3 py-1.5 rounded-lg text-[11px] font-bold bg-up-amber hover:bg-up-amber/90 text-slate-950 cursor-pointer transition-colors">
                            Kosongkan Semua Barcode Duplikat
                        </button>
                        <button type="button" wire:click="setAksiDuplikatSemua('skip')" class="min-h-[36px] px-3 py-1.5 rounded-lg text-[11px] font-bold bg-up-red hover:bg-up-red/90 text-white cursor-pointer transition-colors">
                            Lewati Semua Duplikat
                        </button>
                    </div>
                </div>

                @if($totalDuplikatCount > 100)
                    <div class="p-2.5 rounded-lg bg-up-bg-surface border border-up-border text-xs text-up-text-secondary tabular-nums">
                        Menampilkan 100 dari {{ $totalDuplikatCount }} baris duplikat. Gunakan aksi massal di atas untuk mengatur seluruh duplikat sekaligus.
                    </div>
                @endif

                {{-- Desktop Table --}}
                <div class="hidden md:block overflow-x-auto rounded-xl border border-up-border bg-up-bg-surface">
                    <table class="w-full text-left text-xs">
                        <thead>
                            <tr class="text-up-text-secondary border-b border-up-border bg-up-bg-muted text-[11px] uppercase tracking-wider">
                                <th class="py-2.5 px-3 font-mono">Baris</th>
                                <th class="py-2.5 px-3">SKU Asli</th>
                                <th class="py-2.5 px-3">Nama Produk di File</th>
                                <th class="py-2.5 px-3">Status Duplikat</th>
                                <th class="py-2.5 px-3">Tindakan Penyelesaian</th>
                                <th class="py-2.5 px-3 min-w-[200px]">Input SKU Baru</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-up-border text-xs">
                            @foreach($displayedDuplikatRows as $dr)
                                @php
                                    $currentAksi = $resolusiDuplikat[$dr['baris']]['aksi'] ?? ($dr['lokasi'] === 'database' ? 'timpa_update' : 'ganti_sku');
                                    $currentSkuBaru = $resolusiDuplikat[$dr['baris']]['sku_baru'] ?? $dr['sku_rekomendasi'];
                                @endphp
                                <tr class="hover:bg-up-bg-hover transition-colors">
                                    <td class="py-2.5 px-3 font-mono tabular-nums text-up-text-muted">#{{ $dr['baris'] }}</td>
                                    <td class="py-2.5 px-3 font-mono font-bold text-up-text">{{ $dr['sku'] }}</td>
                                    <td class="py-2.5 px-3 text-up-text max-w-[220px] truncate" title="{{ $dr['nama'] }}">{{ $dr['nama'] }}</td>
                                    <td class="py-2.5 px-3">
                                        @if($dr['lokasi'] === 'database')
                                            <span class="px-2 py-0.5 rounded bg-up-red/15 text-up-red border border-up-red/30 text-[11px] font-semibold">
                                                Di Database: {{ $dr['target_produk_nama'] }}
                                            </span>
                                        @else
                                            <span class="px-2 py-0.5 rounded bg-up-amber/15 text-amber-800 dark:text-up-amber border border-up-amber/30 text-[11px] font-semibold">
                                                Sama dgn Baris #{{ $dr['target_baris'] }}
                                            </span>
                                        @endif
                                    </td>
                                    <td class="py-2.5 px-3">
                                        <div class="flex items-center gap-1.5 flex-wrap">
                                            <button type="button" wire:click="setAksiDuplikat({{ $dr['baris'] }}, 'ganti_sku')"
                                                    class="min-h-[32px] px-2.5 py-1 rounded-lg text-[11px] font-bold cursor-pointer transition-colors {{ $currentAksi === 'ganti_sku' ? 'bg-up-primary text-white' : 'bg-up-bg-muted hover:bg-up-bg-hover text-up-text' }}">
                                                Ganti SKU
                                            </button>
                                            @if($dr['lokasi'] === 'database')
                                                <button type="button" wire:click="setAksiDuplikat({{ $dr['baris'] }}, 'timpa_update')"
                                                        class="min-h-[32px] px-2.5 py-1 rounded-lg text-[11px] font-bold cursor-pointer transition-colors {{ $currentAksi === 'timpa_update' ? 'bg-up-mint text-slate-950' : 'bg-up-bg-muted hover:bg-up-bg-hover text-up-text' }}">
                                                    Timpa/Update
                                                </button>
                                            @endif
                                            @if(($dr['tipe'] ?? '') === 'barcode' || ! empty($dr['barcode']))
                                                <button type="button" wire:click="setBarcodeAction({{ $dr['baris'] }}, 'kosongkan_barcode')"
                                                        class="min-h-[32px] px-2.5 py-1 rounded-lg text-[11px] font-bold cursor-pointer transition-colors {{ $currentAksi === 'kosongkan_barcode' ? 'bg-up-amber text-slate-950' : 'bg-up-bg-muted hover:bg-up-bg-hover text-up-text' }}">
                                                    Kosongkan Barcode
                                                </button>
                                            @endif
                                            <button type="button" wire:click="setAksiDuplikat({{ $dr['baris'] }}, 'skip')"
                                                    class="min-h-[32px] px-2.5 py-1 rounded-lg text-[11px] font-bold cursor-pointer transition-colors {{ $currentAksi === 'skip' ? 'bg-up-red text-white' : 'bg-up-bg-muted hover:bg-up-bg-hover text-up-text' }}">
                                                Skip
                                            </button>
                                        </div>
                                    </td>
                                    <td class="py-2.5 px-3">
                                        @if($currentAksi === 'ganti_sku')
                                            <input type="text" value="{{ $currentSkuBaru }}"
                                                   wire:change="updateSkuBaru({{ $dr['baris'] }}, $event.target.value)"
                                                   placeholder="Masukkan SKU pengganti"
                                                   class="w-full text-xs font-mono font-bold rounded-lg bg-up-bg-muted border border-up-primary/50 px-2.5 py-1.5 text-up-text focus:ring-1 focus:ring-up-primary">
                                        @elseif($currentAksi === 'timpa_update')
                                            <span class="text-[11px] text-emerald-700 dark:text-up-mint font-semibold">Perbarui data &amp; stok ID: {{ $dr['target_produk_id'] }}</span>
                                        @elseif($currentAksi === 'kosongkan_barcode')
                                            <span class="text-[11px] text-amber-800 dark:text-up-amber font-semibold">Barcode dikosongkan (tetap diimpor)</span>
                                        @else
                                            <span class="text-[11px] text-up-text-muted italic">Baris ini akan dilewati</span>
                                        @endif
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>

                {{-- Mobile Cards --}}
                <div class="block md:hidden space-y-3">
                    @foreach($displayedDuplikatRows as $dr)
                        @php
                            $currentAksi = $resolusiDuplikat[$dr['baris']]['aksi'] ?? ($dr['lokasi'] === 'database' ? 'timpa_update' : 'ganti_sku');
                            $currentSkuBaru = $resolusiDuplikat[$dr['baris']]['sku_baru'] ?? $dr['sku_rekomendasi'];
                        @endphp
                        <div class="p-3.5 rounded-xl bg-up-bg-surface border border-up-border space-y-3">
                            <div class="flex items-start justify-between gap-2">
                                <div class="space-y-0.5 min-w-0">
                                    <div class="flex items-center gap-1.5 flex-wrap">
                                        <span class="px-1.5 py-0.5 rounded bg-up-bg-muted font-mono text-[11px] text-up-text-secondary font-bold tabular-nums">#{{ $dr['baris'] }}</span>
                                        <span class="font-mono font-bold text-xs text-up-text">{{ $dr['sku'] }}</span>
                                    </div>
                                    <div class="text-xs font-semibold text-up-text">{{ $dr['nama'] }}</div>
                                </div>
                                @if($dr['lokasi'] === 'database')
                                    <span class="shrink-0 px-2 py-0.5 rounded bg-up-red/15 text-up-red border border-up-red/30 text-[11px] font-bold">
                                        Di DB: {{ \Illuminate\Support\Str::limit($dr['target_produk_nama'], 18) }}
                                    </span>
                                @else
                                    <span class="shrink-0 px-2 py-0.5 rounded bg-up-amber/15 text-amber-800 dark:text-up-amber border border-up-amber/30 text-[11px] font-bold">
                                        Duplikat #{{ $dr['target_baris'] }}
                                    </span>
                                @endif
                            </div>

                            <div class="grid grid-cols-2 gap-1.5 pt-2 border-t border-up-border">
                                <button type="button" wire:click="setAksiDuplikat({{ $dr['baris'] }}, 'ganti_sku')"
                                        class="min-h-[44px] px-2 py-2 rounded-xl text-xs font-bold cursor-pointer transition-colors {{ $currentAksi === 'ganti_sku' ? 'bg-up-primary text-white' : 'bg-up-bg-muted text-up-text-secondary border border-up-border' }}">
                                    Ganti SKU
                                </button>
                                @if($dr['lokasi'] === 'database')
                                    <button type="button" wire:click="setAksiDuplikat({{ $dr['baris'] }}, 'timpa_update')"
                                            class="min-h-[44px] px-2 py-2 rounded-xl text-xs font-bold cursor-pointer transition-colors {{ $currentAksi === 'timpa_update' ? 'bg-up-mint text-slate-950' : 'bg-up-bg-muted text-up-text-secondary border border-up-border' }}">
                                        Timpa
                                    </button>
                                @endif
                                @if(($dr['tipe'] ?? '') === 'barcode' || ! empty($dr['barcode']))
                                    <button type="button" wire:click="setBarcodeAction({{ $dr['baris'] }}, 'kosongkan_barcode')"
                                            class="min-h-[44px] px-2 py-2 rounded-xl text-xs font-bold cursor-pointer transition-colors {{ $currentAksi === 'kosongkan_barcode' ? 'bg-up-amber text-slate-950' : 'bg-up-bg-muted text-up-text-secondary border border-up-border' }}">
                                        Kosongkan
                                    </button>
                                @endif
                                <button type="button" wire:click="setAksiDuplikat({{ $dr['baris'] }}, 'skip')"
                                        class="min-h-[44px] px-2 py-2 rounded-xl text-xs font-bold cursor-pointer transition-colors {{ $currentAksi === 'skip' ? 'bg-up-red text-white' : 'bg-up-bg-muted text-up-text-secondary border border-up-border' }}">
                                    Skip
                                </button>
                            </div>

                            @if($currentAksi === 'ganti_sku')
                                <div class="pt-1 space-y-1">
                                    <label class="text-[11px] text-up-primary font-bold">SKU Pengganti:</label>
                                    <input type="text" value="{{ $currentSkuBaru }}"
                                           wire:change="updateSkuBaru({{ $dr['baris'] }}, $event.target.value)"
                                           placeholder="Masukkan SKU baru..."
                                           class="w-full min-h-[44px] text-base sm:text-xs font-mono font-bold rounded-xl bg-up-bg-muted border border-up-primary/50 px-3 py-2 text-up-text">
                                </div>
                            @elseif($currentAksi === 'timpa_update')
                                <div class="text-xs text-emerald-700 dark:text-up-mint font-semibold bg-up-mint/10 p-2 rounded-lg border border-up-mint/25">
                                    Data &amp; stok ditambahkan ke produk eksisting (ID: {{ $dr['target_produk_id'] }}).
                                </div>
                            @elseif($currentAksi === 'kosongkan_barcode')
                                <div class="text-xs text-amber-800 dark:text-up-amber font-semibold bg-up-amber/10 p-2 rounded-lg border border-up-amber/25">
                                    Barcode dikosongkan (produk baru tetap diimpor).
                                </div>
                            @else
                                <div class="text-xs text-up-text-muted italic bg-up-bg-muted p-2 rounded-lg">
                                    Baris #{{ $dr['baris'] }} akan dilewati saat proses import.
                                </div>
                            @endif
                        </div>
                    @endforeach
                </div>
            </div>
        @endif

        {{-- Panel 2: Pencocokan Kemiripan Nama Produk --}}
        <div class="p-4 sm:p-5 rounded-2xl bg-up-bg-surface border border-up-border space-y-4">
            <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3 border-b border-up-border pb-3">
                <div>
                    <h3 class="text-sm font-bold text-up-text">
                        Pencocokan Kemiripan Nama Produk ({{ count($importPreview['kemiripan_rows'] ?? []) }} Item Terdeteksi)
                    </h3>
                    <p class="text-xs text-up-text-secondary mt-0.5">
                        Atur slider threshold di samping untuk memperketat (&ge; 99%) atau memperluas (&le; 95%) deteksi kemiripan.
                    </p>
                </div>
                <div class="flex items-center gap-2.5 p-2 rounded-xl bg-up-bg-muted border border-up-border shrink-0">
                    <span class="text-xs text-up-text font-bold whitespace-nowrap">Threshold:</span>
                    <input type="range" wire:model.live.debounce.300ms="thresholdKemiripan" min="50" max="100" step="1"
                           class="w-24 sm:w-32 accent-up-primary cursor-pointer" title="Ubah threshold kemiripan">
                    <span class="px-2 py-0.5 rounded font-mono font-bold tabular-nums text-xs bg-up-primary/15 text-up-primary border border-up-primary/30 min-w-[42px] text-center">
                        {{ $thresholdKemiripan }}%
                    </span>
                </div>
            </div>

            @if(! empty($importPreview['kemiripan_rows']))
                <div class="space-y-3">
                    @foreach($importPreview['kemiripan_rows'] as $kr)
                        @php $aksiKmr = $aksiKemiripan[$kr['baris']] ?? $kr['default_aksi']; @endphp
                        <div class="p-3.5 sm:p-4 rounded-xl bg-up-bg-muted border {{ $aksiKmr === 'skip' ? 'border-up-red/40' : ($aksiKmr === 'gabung' ? 'border-up-primary/40' : 'border-up-amber/40') }} flex flex-col md:flex-row md:items-center justify-between gap-3.5">
                            <div class="space-y-1.5 min-w-0">
                                <div class="flex items-center gap-2 flex-wrap">
                                    <span class="text-[11px] font-bold px-1.5 py-0.5 rounded bg-up-primary/15 text-up-primary font-mono tabular-nums">Baris #{{ $kr['baris'] }}</span>
                                    <span class="font-bold text-up-text text-xs break-all sm:break-normal">{{ $kr['nama'] }}</span>
                                    <span class="text-[11px] font-mono text-up-text-muted">[{{ $kr['sku'] }}]</span>
                                    <span class="text-[11px] px-2 py-0.5 rounded-full font-bold bg-up-amber/15 text-amber-800 dark:text-up-amber border border-up-amber/30 tabular-nums">
                                        {{ $kr['persentase'] }}% Mirip
                                    </span>
                                </div>
                                <div class="text-xs text-up-text-secondary flex items-center gap-1.5 flex-wrap">
                                    <span>Target Rekomendasi:</span>
                                    <strong class="text-up-text">{{ $kr['target_nama'] }}</strong>
                                    <span class="font-mono text-up-text-muted">[{{ $kr['target_sku'] }}]</span>
                                </div>
                            </div>

                            <div class="grid grid-cols-3 sm:flex sm:items-center gap-1.5 shrink-0 pt-2 sm:pt-0 border-t sm:border-t-0 border-up-border">
                                <button type="button" wire:click="setAksiKemiripan({{ $kr['baris'] }}, 'gabung')"
                                        class="min-h-[42px] px-3 py-1.5 rounded-xl text-xs font-bold cursor-pointer transition-colors {{ $aksiKmr === 'gabung' ? 'bg-up-primary text-white' : 'bg-up-bg-surface hover:bg-up-bg-hover text-up-text border border-up-border' }}">
                                    Gabung
                                </button>
                                <button type="button" wire:click="setAksiKemiripan({{ $kr['baris'] }}, 'terpisah')"
                                        class="min-h-[42px] px-3 py-1.5 rounded-xl text-xs font-bold cursor-pointer transition-colors {{ $aksiKmr === 'terpisah' ? 'bg-up-amber text-slate-950' : 'bg-up-bg-surface hover:bg-up-bg-hover text-up-text border border-up-border' }}">
                                    Pisah
                                </button>
                                <button type="button" wire:click="setAksiKemiripan({{ $kr['baris'] }}, 'skip')"
                                        class="min-h-[42px] px-3 py-1.5 rounded-xl text-xs font-bold cursor-pointer transition-colors {{ $aksiKmr === 'skip' ? 'bg-up-red text-white' : 'bg-up-bg-surface hover:bg-up-bg-hover text-up-text border border-up-border' }}">
                                    Skip
                                </button>
                            </div>
                        </div>
                    @endforeach
                </div>
            @else
                <div class="p-4 rounded-xl bg-up-bg-muted border border-up-border text-center text-xs text-up-text-secondary">
                    Tidak ada produk dengan kemiripan &ge; {{ $thresholdKemiripan }}%. Geser slider ke bawah (misal 90% atau 95%) untuk deteksi variasi lebih luas.
                </div>
            @endif
        </div>

        {{-- Panel 3: Rincian Seluruh Baris Error --}}
        @php
            $allErrorRows = $importPreview['error_rows'] ?? [];
            $activeErrorRows = array_values(array_filter($allErrorRows, function ($errRow) use ($resolusiDuplikat, $resolusiBarcode) {
                $baris = $errRow['baris'];
                $sku = $errRow['sku'];
                $res = $resolusiDuplikat[$baris] ?? ($sku !== '' ? ($resolusiDuplikat[$sku] ?? null) : null);
                $aksi = is_array($res) ? ($res['aksi'] ?? null) : $res;
                $resBc = $resolusiBarcode[$baris] ?? null;
                $aksiBc = is_array($resBc) ? ($resBc['aksi'] ?? null) : $resBc;

                $nonDup = array_filter($errRow['errors'] ?? [], function ($e) use ($aksi, $aksiBc) {
                    if (in_array($aksi, ['ganti_sku', 'timpa_update', 'skip'], true) && str_contains($e, 'SKU') && str_contains($e, 'duplikat')) {
                        return false;
                    }
                    if (($aksiBc === 'kosongkan_barcode' || $aksi === 'kosongkan_barcode' || $aksi === 'timpa_update') && str_contains($e, 'Barcode') && str_contains($e, 'duplikat')) {
                        return false;
                    }
                    if ($aksi === 'timpa_update' && str_contains($e, 'potensi rugi langsung')) {
                        return false;
                    }
                    return true;
                });

                return ! empty($nonDup);
            }));
            $totalErrorCount = count($activeErrorRows);
            $displayedErrorRows = array_slice($activeErrorRows, 0, 100);
        @endphp
        @if($totalErrorCount > 0)
            <div class="p-4 sm:p-5 rounded-2xl bg-up-red/10 border border-up-red/30 space-y-4">
                <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3">
                    <div>
                        <h3 class="text-sm font-bold text-up-red">Rincian Seluruh Baris Error ({{ $totalErrorCount }} Baris)</h3>
                        <p class="text-xs text-up-text-secondary mt-0.5">Abaikan (skip) baris error agar import tetap berjalan atau unduh CSV untuk diperbaiki.</p>
                    </div>
                    <div class="flex items-center gap-2 flex-wrap">
                        <button type="button" wire:click="exportErrorRows" class="min-h-[38px] px-3 py-1.5 rounded-lg text-xs font-bold bg-up-bg-surface hover:bg-up-bg-hover border border-up-border text-up-text cursor-pointer transition-colors">
                            Unduh CSV Error
                        </button>
                        <button type="button" wire:click="abaikanSemuaBarisError" class="min-h-[38px] px-3 py-1.5 rounded-lg text-xs font-bold bg-up-red hover:bg-up-red/90 text-white cursor-pointer transition-colors">
                            Abaikan Semua Error (Skip)
                        </button>
                        @if(! empty($resolusiErrorBaris))
                            <button type="button" wire:click="batalAbaikanSemuaBarisError" class="min-h-[38px] px-3 py-1.5 rounded-lg text-xs font-bold bg-up-bg-surface hover:bg-up-bg-hover border border-up-border text-up-text-secondary cursor-pointer transition-colors">
                                Batal Abaikan
                            </button>
                        @endif
                    </div>
                </div>

                @if($totalErrorCount > 100)
                    <div class="p-2.5 rounded-lg bg-up-bg-surface border border-up-border text-xs text-up-text-secondary tabular-nums">
                        Menampilkan 100 dari {{ $totalErrorCount }} baris error pertama. Gunakan 'Abaikan Semua Error' untuk mengatur semuanya sekaligus.
                    </div>
                @endif

                <div class="max-h-80 overflow-y-auto space-y-2.5 pr-1">
                    @foreach($displayedErrorRows as $errRow)
                        @php $isSkipped = ($resolusiErrorBaris[$errRow['baris']] ?? '') === 'skip'; @endphp
                        <div class="p-3 rounded-xl bg-up-bg-surface border {{ $isSkipped ? 'border-up-amber/40' : 'border-up-red/30' }} space-y-1.5">
                            <div class="flex items-center justify-between text-xs font-mono flex-wrap gap-2">
                                <div class="flex items-center gap-2">
                                    <span class="font-bold px-2 py-0.5 rounded tabular-nums {{ $isSkipped ? 'bg-up-amber/15 text-amber-800 dark:text-up-amber border border-up-amber/30' : 'bg-up-red/15 text-up-red border border-up-red/30' }}">
                                        Baris #{{ $errRow['baris'] }}
                                    </span>
                                    <span class="text-up-text-secondary text-xs">SKU: <strong class="text-up-text">{{ $errRow['sku'] ?: '(kosong)' }}</strong></span>
                                </div>
                                @if($isSkipped)
                                    <div class="flex items-center gap-2 font-sans">
                                        <span class="px-2 py-0.5 rounded-full text-[11px] font-bold bg-up-amber/15 text-amber-800 dark:text-up-amber border border-up-amber/30">Akan Dilewati</span>
                                        <button type="button" wire:click="setErrorAction({{ $errRow['baris'] }}, 'none')" class="text-xs text-up-text-secondary hover:text-up-text underline cursor-pointer">Batal</button>
                                    </div>
                                @else
                                    <button type="button" wire:click="setErrorAction({{ $errRow['baris'] }}, 'skip')"
                                            class="font-sans min-h-[32px] px-2.5 py-1 rounded-lg text-[11px] font-bold bg-up-bg-muted hover:bg-up-bg-hover text-up-text border border-up-border cursor-pointer transition-colors">
                                        Abaikan Baris Ini (Skip)
                                    </button>
                                @endif
                            </div>
                            @if(! empty($errRow['nama']))
                                <div class="text-up-text text-xs font-semibold">{{ $errRow['nama'] }}</div>
                            @endif
                            <ul class="space-y-1 mt-1 pt-1 border-t border-up-border">
                                @foreach($errRow['errors'] as $errMsg)
                                    <li class="{{ $isSkipped ? 'text-amber-800 dark:text-up-amber' : 'text-up-red' }} text-xs flex items-start gap-1.5">
                                        <span class="font-bold shrink-0">&bull;</span>
                                        <span>{{ $errMsg }}</span>
                                    </li>
                                @endforeach
                            </ul>
                        </div>
                    @endforeach
                </div>
            </div>
        @endif

        {{-- Panel 4: Konfirmasi Auto-Registrasi --}}
        @if(! empty($importPreview['konfirmasi']))
            <div class="p-4 sm:p-5 rounded-2xl bg-up-bg-surface border border-up-border space-y-3">
                <h4 class="text-xs font-bold text-up-text uppercase tracking-wider">
                    Konfirmasi Auto-Registrasi Master Data Baru ({{ count($importPreview['konfirmasi']) }} Entitas):
                </h4>
                <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-3">
                    @foreach($importPreview['konfirmasi'] as $konf)
                        <div class="p-3 rounded-xl bg-up-bg-muted border border-up-border space-y-1">
                            <div class="flex items-center justify-between text-[11px]">
                                <span class="font-bold text-up-primary uppercase">{{ $konf['tipe'] }}</span>
                                <span class="text-emerald-700 dark:text-up-mint font-semibold">Auto-Create</span>
                            </div>
                            <div class="font-bold text-xs text-up-text truncate" title="{{ $konf['nilai'] }}">{{ $konf['nilai'] }}</div>
                            <div class="text-[11px] text-up-text-secondary">{{ $konf['keterangan'] }}</div>
                        </div>
                    @endforeach
                </div>
            </div>
        @endif

        @if($isCustomMapping && ! empty($columnMapping))
            @php
                $mappedFields = array_values(array_unique(array_filter(array_values($columnMapping), fn ($v) => $v !== '' && $v !== null && $v !== 'abaikan')));
            @endphp
            <div class="p-4 rounded-2xl bg-up-bg-surface border border-up-border space-y-2">
                <div class="text-xs font-bold text-up-text">Kolom yang ditimpa untuk produk yang sudah ada (opsional)</div>
                <p class="text-[11px] text-up-text-secondary">Centang kolom yang ingin ditimpa saat produk sudah ada. Kosongkan semua = timpa semua (default).</p>
                <div class="grid grid-cols-2 sm:grid-cols-3 lg:grid-cols-4 gap-2 pt-1">
                    @foreach($mappedFields as $field)
                        <label class="flex items-center gap-2 text-xs text-up-text cursor-pointer select-none min-h-[32px]">
                            <input type="checkbox" value="{{ $field }}" wire:model="importOverwriteColumns" class="rounded text-up-primary focus:ring-up-primary" />
                            <span class="font-mono text-[11px]">{{ $field }}</span>
                        </label>
                    @endforeach
                </div>
                <div class="pt-3 border-t border-up-border">
                    <label class="block text-xs font-semibold text-up-text-secondary mb-1">Mode kolom <strong class="text-up-text">stok_awal</strong></label>
                    <select wire:model="importStockMode" class="w-full px-3 py-2.5 rounded-xl bg-up-bg-muted border border-up-border text-xs text-up-text">
                        <option value="tambah">Tambahkan ke stok lama</option>
                        <option value="set">Set stok ke angka ini (timpa)</option>
                        <option value="skip">Lewati stok</option>
                    </select>
                    <p class="text-[11px] text-up-text-muted mt-1">Pilih <strong class="text-up-text">Set</strong> kalau angka di Excel adalah stok akhir yang diinginkan.</p>
                </div>
            </div>
        @endif

        {{-- Action Buttons --}}
        <div class="flex flex-col sm:flex-row items-center justify-between gap-3 pt-4 border-t border-up-border">
            <div class="flex flex-col sm:flex-row items-stretch sm:items-center gap-2.5 w-full sm:w-auto">
                <button type="button" wire:click="resetUpload"
                        class="min-h-[44px] px-5 py-2.5 rounded-xl bg-up-bg-muted hover:bg-up-bg-hover border border-up-border text-up-text font-bold text-xs cursor-pointer transition-colors">
                    &larr; Upload Ulang / Ganti File
                </button>
                @if($isCustomMapping || ! empty($customColumns))
                    <button type="button" wire:click="backToMapping"
                            class="min-h-[44px] px-5 py-2.5 rounded-xl bg-up-primary/10 border border-up-primary/30 hover:bg-up-primary/20 text-up-primary font-bold text-xs cursor-pointer transition-colors inline-flex items-center justify-center gap-1.5">
                        Ubah Pemetaan Kolom
                    </button>
                @endif
            </div>

            <button type="button"
                    x-on:click="if (submitting) return false; submitting = true;"
                    wire:click="commitImport"
                    wire:loading.attr="disabled"
                    class="w-full sm:w-auto min-h-[44px] px-8 py-3 rounded-xl bg-up-mint hover:bg-up-mint/90 text-slate-950 font-bold text-xs cursor-pointer transition-colors inline-flex items-center justify-center gap-2 disabled:opacity-50">
                <span wire:loading.remove wire:target="commitImport">Eksekusi &amp; Import Sekarang</span>
                <span wire:loading wire:target="commitImport">Sedang Memproses...</span>
            </button>
        </div>
    </div>

@elseif($importStep === 'selesai')
    @php
        $isProses = $activeImportLog && $activeImportLog['status'] === 'proses';
        $isSelesai = $activeImportLog && $activeImportLog['status'] === 'selesai';
        $isGagal = $activeImportLog && $activeImportLog['status'] === 'gagal';
        $totalBaris = (int) ($activeImportLog['total_baris'] ?? 0);
        $sukses = (int) ($activeImportLog['sukses'] ?? 0);
        $gagal = (int) ($activeImportLog['gagal'] ?? 0);
        $selesaiCount = $sukses + $gagal;
        $persen = $totalBaris > 0 ? (int) min(100, round(($selesaiCount / $totalBaris) * 100)) : ($isSelesai ? 100 : 0);

        $detailList = $activeImportLog['detail'] ?? [];
        $gagalItems = $activeImportLog['gagal_rows'] ?? array_values(array_filter($detailList, fn ($d) => is_array($d) && ($d['status'] ?? '') === 'gagal'));
        $skipItems = $activeImportLog['skip_rows'] ?? array_values(array_filter($detailList, fn ($d) => is_array($d) && ($d['status'] ?? '') === 'skip'));
        $bermasalahItems = match ($errorFilterTab) {
            'gagal' => $gagalItems,
            'skip' => $skipItems,
            default => array_values(array_filter($detailList, fn ($d) => is_array($d) && in_array($d['status'] ?? '', ['gagal', 'skip'], true))),
        };
        $totalBermasalah = count($gagalItems) + count($skipItems);
    @endphp

    <div class="p-6 sm:p-8 rounded-2xl bg-up-bg-surface border border-up-border text-center space-y-6">
        <div class="inline-flex items-center justify-center w-14 h-14 rounded-2xl {{ $isProses ? 'bg-up-primary/15 border border-up-primary/30 text-up-primary' : ($isGagal ? 'bg-up-red/15 border border-up-red/30 text-up-red' : 'bg-up-mint/15 border border-up-mint/30 text-emerald-700 dark:text-up-mint') }}">
            @if($isProses)
                <svg class="w-7 h-7 animate-spin" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><path d="M21 12a9 9 0 1 1-6.219-8.56"/></svg>
            @elseif($isGagal)
                <svg class="w-7 h-7" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><circle cx="12" cy="12" r="10"/><line x1="12" x2="12" y1="8" y2="12"/><line x1="12" x2="12.01" y1="16" y2="16"/></svg>
            @else
                <svg class="w-7 h-7" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" aria-hidden="true"><polyline points="20 6 9 17 4 12"/></svg>
            @endif
        </div>

        <div class="space-y-1">
            <h2 class="text-xl sm:text-2xl font-bold text-up-text">
                @if($isProses)
                    Import Sedang Berjalan...
                @elseif($isGagal)
                    Import Mengalami Kendala
                @else
                    Import Produk Berhasil Diajukan
                @endif
            </h2>
            <p class="text-xs text-up-text-secondary">
                @if($isProses)
                    Sistem sedang membaca baris dan menyinkronkan stok serta katalog. Halaman diperbarui otomatis.
                @elseif($isGagal)
                    Proses import terhenti karena error teknis. Periksa detail log di bawah.
                @else
                    Proses impor master produk telah diproses oleh worker antrian sistem.
                @endif
            </p>
        </div>

        @if($activeImportLog)
            <div class="max-w-lg mx-auto p-5 rounded-2xl bg-up-bg-muted border border-up-border text-left text-xs space-y-4">
                <div class="flex items-center justify-between font-mono pb-3 border-b border-up-border">
                    <span class="text-up-text-secondary font-bold">Import Log #{{ $activeImportLog['id'] }}</span>
                    @if($isProses)
                        <span class="px-2.5 py-0.5 rounded-full text-[11px] font-bold uppercase tracking-wider bg-up-primary/15 text-up-primary border border-up-primary/30">Sedang Memproses</span>
                    @elseif($isGagal)
                        <span class="px-2.5 py-0.5 rounded-full text-[11px] font-bold uppercase tracking-wider bg-up-red/15 text-up-red border border-up-red/30">Gagal</span>
                    @else
                        <span class="px-2.5 py-0.5 rounded-full text-[11px] font-bold uppercase tracking-wider bg-up-mint/15 text-emerald-700 dark:text-up-mint border border-up-mint/30">Selesai</span>
                    @endif
                </div>

                <div class="space-y-1.5">
                    <div class="flex items-center justify-between text-xs font-mono tabular-nums">
                        <span class="text-up-text-secondary font-sans font-semibold">Kemajuan Proses:</span>
                        <span class="text-emerald-700 dark:text-up-mint font-bold">
                            {{ $persen }}% @if($totalBaris > 0)({{ $selesaiCount }} dari {{ $totalBaris }} baris)@endif
                        </span>
                    </div>
                    <div class="w-full h-3 rounded-full bg-up-bg-surface overflow-hidden p-0.5 border border-up-border">
                        <div class="h-full rounded-full bg-up-primary transition-colors duration-300" style="width: {{ $persen }}%"></div>
                    </div>
                </div>

                <div class="grid grid-cols-2 sm:grid-cols-4 gap-2 pt-1 text-center font-mono">
                    <div class="p-2.5 rounded-xl bg-up-bg-surface border border-up-border">
                        <div class="text-[11px] uppercase font-sans text-up-text-muted">Total</div>
                        <div class="text-sm font-bold text-up-text tabular-nums mt-0.5">{{ $totalBaris }}</div>
                    </div>
                    <div class="p-2.5 rounded-xl bg-up-mint/10 border border-up-mint/30">
                        <div class="text-[11px] uppercase font-sans text-emerald-700 dark:text-up-mint">Sukses</div>
                        <div class="text-sm font-bold text-emerald-700 dark:text-up-mint tabular-nums mt-0.5">{{ $sukses }}</div>
                    </div>
                    <div class="p-2.5 rounded-xl bg-up-amber/10 border border-up-amber/30">
                        <div class="text-[11px] uppercase font-sans text-amber-700 dark:text-up-amber">Dilewati</div>
                        <div class="text-sm font-bold text-amber-700 dark:text-up-amber tabular-nums mt-0.5">{{ $activeImportLog['skip'] ?? 0 }}</div>
                    </div>
                    <div class="p-2.5 rounded-xl bg-up-red/10 border border-up-red/30">
                        <div class="text-[11px] uppercase font-sans text-up-red">Gagal</div>
                        <div class="text-sm font-bold text-up-red tabular-nums mt-0.5">{{ $gagal }}</div>
                    </div>
                </div>

                @if($isProses && (! empty($activeImportLog['current_sku']) || ! empty($activeImportLog['current_nama'])))
                    <div class="p-3 rounded-xl bg-up-primary/10 border border-up-primary/25 space-y-1">
                        <div class="flex items-center justify-between text-[11px] text-up-text-secondary">
                            <span class="font-bold text-up-primary">Memproses Baris {{ $activeImportLog['current_baris'] ?? '-' }}</span>
                            <span class="font-mono text-up-text-muted">SKU: {{ $activeImportLog['current_sku'] ?? '-' }}</span>
                        </div>
                        <div class="text-xs font-semibold text-up-text truncate" title="{{ $activeImportLog['current_nama'] ?? '' }}">
                            {{ $activeImportLog['current_nama'] ?? '-' }}
                        </div>
                    </div>
                @endif
            </div>
        @endif

        @if($totalBermasalah > 0)
            <div class="max-w-4xl mx-auto p-5 sm:p-6 rounded-2xl bg-up-bg-muted border border-up-border text-left space-y-4">
                <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3 pb-3 border-b border-up-border">
                    <div>
                        <h3 class="text-sm font-bold text-up-text">Rincian Baris Bermasalah ({{ $totalBermasalah }} Baris)</h3>
                        <p class="text-xs text-up-text-secondary mt-0.5">Daftar baris data yang mengalami error atau dilewati saat proses import.</p>
                    </div>
                    <button type="button" wire:click="exportErrorRows"
                            class="min-h-[38px] px-3.5 py-2 rounded-xl text-xs font-bold bg-up-primary hover:bg-up-primary/90 text-white cursor-pointer transition-colors">
                        Unduh Laporan Error (.CSV)
                    </button>
                </div>

                <div class="flex items-center gap-2 border-b border-up-border pb-2 overflow-x-auto no-scrollbar">
                    <button type="button" wire:click="setErrorFilterTab('semua')"
                            class="min-h-[36px] px-3 py-1.5 rounded-lg text-xs font-bold cursor-pointer transition-colors whitespace-nowrap {{ $errorFilterTab === 'semua' ? 'bg-up-primary text-white' : 'text-up-text-secondary hover:text-up-text' }}">
                        Semua ({{ $totalBermasalah }})
                    </button>
                    <button type="button" wire:click="setErrorFilterTab('gagal')"
                            class="min-h-[36px] px-3 py-1.5 rounded-lg text-xs font-bold cursor-pointer transition-colors whitespace-nowrap {{ $errorFilterTab === 'gagal' ? 'bg-up-red/15 text-up-red border border-up-red/40' : 'text-up-text-secondary hover:text-up-red' }}">
                        Gagal ({{ count($gagalItems) }})
                    </button>
                    <button type="button" wire:click="setErrorFilterTab('skip')"
                            class="min-h-[36px] px-3 py-1.5 rounded-lg text-xs font-bold cursor-pointer transition-colors whitespace-nowrap {{ $errorFilterTab === 'skip' ? 'bg-up-amber/15 text-amber-800 dark:text-up-amber border border-up-amber/40' : 'text-up-text-secondary hover:text-amber-700 dark:hover:text-up-amber' }}">
                        Dilewati / Skip ({{ count($skipItems) }})
                    </button>
                </div>

                {{-- Mobile Cards --}}
                <div class="md:hidden space-y-2">
                    @forelse(array_slice($bermasalahItems, 0, $errorDisplayLimit) as $item)
                        <div class="p-3 rounded-lg bg-up-bg-surface border border-up-border space-y-1">
                            <div class="flex items-center justify-between gap-2 text-xs font-mono">
                                <span class="font-bold text-up-text">#{{ $item['baris'] ?? '-' }} &middot; {{ $item['sku'] ?? ($item['kode'] ?? '-') }}</span>
                                <span class="px-2 py-0.5 rounded-full text-[11px] font-sans font-bold {{ ($item['status'] ?? '') === 'skip' ? 'bg-up-amber/15 text-amber-800 dark:text-up-amber' : 'bg-up-red/15 text-up-red' }}">
                                    {{ ($item['status'] ?? '') === 'skip' ? 'Dilewati' : 'Gagal' }}
                                </span>
                            </div>
                            <div class="text-xs font-semibold text-up-text">{{ $item['nama'] ?? '-' }}</div>
                            <div class="text-xs {{ ($item['status'] ?? '') === 'gagal' ? 'text-up-red' : 'text-up-text-secondary' }}">
                                {{ $item['error'] ?? ($item['catatan'] ?? 'Terjadi kendala pada baris ini') }}
                            </div>
                        </div>
                    @empty
                        <div class="py-4 text-center text-xs text-up-text-muted italic">Tidak ada baris data pada kategori ini.</div>
                    @endforelse
                </div>

                {{-- Desktop Table --}}
                <div class="hidden md:block overflow-x-auto rounded-xl border border-up-border bg-up-bg-surface">
                    <table class="w-full text-left text-xs">
                        <thead>
                            <tr class="text-up-text-secondary border-b border-up-border bg-up-bg-muted text-[11px] uppercase tracking-wider font-mono">
                                <th class="py-2.5 px-3">Baris</th>
                                <th class="py-2.5 px-3">SKU</th>
                                <th class="py-2.5 px-3">Nama Produk</th>
                                <th class="py-2.5 px-3">Status</th>
                                <th class="py-2.5 px-3">Keterangan / Alasan Error</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-up-border text-xs">
                            @forelse(array_slice($bermasalahItems, 0, $errorDisplayLimit) as $item)
                                <tr class="hover:bg-up-bg-hover transition-colors">
                                    <td class="py-2.5 px-3 font-mono font-bold text-up-text-muted tabular-nums">#{{ $item['baris'] ?? '-' }}</td>
                                    <td class="py-2.5 px-3 font-mono text-up-text font-bold">{{ $item['sku'] ?? ($item['kode'] ?? '-') }}</td>
                                    <td class="py-2.5 px-3 text-up-text max-w-[200px] truncate" title="{{ $item['nama'] ?? '' }}">{{ $item['nama'] ?? '-' }}</td>
                                    <td class="py-2.5 px-3">
                                        @if(($item['status'] ?? '') === 'skip')
                                            <span class="px-2 py-0.5 rounded-full text-[11px] font-bold bg-up-amber/15 text-amber-800 dark:text-up-amber border border-up-amber/30">Dilewati</span>
                                        @else
                                            <span class="px-2 py-0.5 rounded-full text-[11px] font-bold bg-up-red/15 text-up-red border border-up-red/30">Gagal</span>
                                        @endif
                                    </td>
                                    <td class="py-2.5 px-3">
                                        <div class="text-xs {{ ($item['status'] ?? '') === 'gagal' ? 'text-up-red' : 'text-up-text-secondary' }}">
                                            {{ $item['error'] ?? ($item['catatan'] ?? 'Terjadi kendala pada baris ini') }}
                                        </div>
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="5" class="py-4 text-center text-up-text-muted italic">Tidak ada baris data pada kategori ini.</td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>

                @if(count($bermasalahItems) > $errorDisplayLimit)
                    <div class="text-center pt-2">
                        <button type="button" wire:click="loadMoreErrors"
                                class="min-h-[40px] px-4 py-2 rounded-xl text-xs font-bold bg-up-bg-surface hover:bg-up-bg-hover text-up-text border border-up-border cursor-pointer transition-colors">
                            Muat 50 Baris Lainnya (Menampilkan {{ $errorDisplayLimit }} dari {{ count($bermasalahItems) }})
                        </button>
                    </div>
                @endif
            </div>
        @endif

        <div class="flex flex-col sm:flex-row items-center justify-center gap-3 pt-3">
            <button type="button" wire:click="resetUpload" class="w-full sm:w-auto min-h-[44px] px-6 py-2.5 rounded-xl bg-up-bg-muted hover:bg-up-bg-hover border border-up-border text-up-text font-bold text-xs cursor-pointer transition-colors">
                Import File Lainnya
            </button>
            <a href="/app/wms" wire:navigate class="w-full sm:w-auto min-h-[44px] px-6 py-2.5 rounded-xl bg-up-primary hover:bg-up-primary/90 text-white font-bold text-xs cursor-pointer transition-colors inline-flex items-center justify-center">
                Buka Daftar Produk WMS &rarr;
            </a>
        </div>
    </div>
@endif
