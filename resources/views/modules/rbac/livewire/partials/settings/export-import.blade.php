{{-- Partial Tab: Export & Import Master Atribut --}}
<div class="space-y-6">
    @if($atributStep === 'upload')
        <div class="grid grid-cols-1 lg:grid-cols-2 gap-6">
            <!-- Card 1: Ekspor & Unduh Template Atribut -->
            <x-ui.card class="p-6 space-y-5">
                <div class="space-y-1">
                    <h3 class="text-sm font-bold text-slate-900 dark:text-white flex items-center gap-2">
                        <svg class="w-4 h-4 text-up-primary shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M7 7h.01M7 3h5c.512 0 1.024.195 1.414.586l7 7a2 2 0 010 2.828l-7 7a2 2 0 01-2.828 0l-7-7A1.994 1.994 0 013 12V7a4 4 0 014-4z"/></svg>
                        <span>Export &amp; Import Master Data</span>
                    </h3>
                    <p class="text-xs text-slate-500 dark:text-slate-400 leading-relaxed">
                        Unduh daftar master atribut terpisah (Kategori, Brand, Kualitas/Grade, Satuan, Rak, dan Tipe HP) untuk menyiapkan referensi sebelum mengimpor katalog produk.
                    </p>
                </div>

                <div class="space-y-3">
                    <div>
                        <label class="block text-xs font-semibold text-slate-700 dark:text-slate-300 mb-1.5">Pilih Target Master Atribut</label>
                        <select wire:model.live="atributTarget" class="ui-input w-full text-xs">
                            <option value="all">Semua Atribut (Multi-Sheet Workbook .xlsx)</option>
                            <option value="kategori">Kategori &amp; Sub-Kategori</option>
                            <option value="brand">Brand / Merk</option>
                            <option value="kualitas">Kualitas / Grade Produk</option>
                            <option value="satuan">Satuan Unit</option>
                            <option value="rak">Rak Penyimpanan</option>
                            <option value="tipe_hp">Tipe HP (Merk &amp; Model)</option>
                        </select>
                    </div>

                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-2.5 pt-1">
                        <x-ui.button type="button" variant="secondary" wire:click="downloadTemplateAtribut" class="w-full justify-between text-xs">
                            <span>Template .xlsx</span>
                            <span>Unduh</span>
                        </x-ui.button>

                        <x-ui.button type="button" variant="primary" wire:click="exportAtribut('xlsx')" class="w-full justify-between text-xs">
                            <span>Data .xlsx</span>
                            <span>Unduh</span>
                        </x-ui.button>
                    </div>

                    <x-ui.button type="button" variant="ghost" wire:click="exportAtribut('csv')" class="w-full justify-between text-xs border border-slate-200 dark:border-slate-800">
                        <span>Ekspor Format .CSV (Sheet Terpilih)</span>
                        <span>Unduh</span>
                    </x-ui.button>
                </div>

                <!-- Panduan Kolom Atribut -->
                <div class="p-4 rounded-xl bg-slate-50 dark:bg-slate-800/50 border border-slate-200 dark:border-slate-700/60 space-y-2 text-xs text-slate-600 dark:text-slate-400">
                    <div class="font-semibold text-slate-900 dark:text-white flex items-center gap-1.5">
                        <svg class="w-4 h-4 text-up-primary shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 16h-1v-4h-1m1-4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                        <span>Struktur Kolom per Atribut:</span>
                    </div>
                    <ul class="space-y-1 font-mono text-xs text-slate-600 dark:text-slate-300">
                        <li>&bull; <strong class="text-emerald-600 dark:text-emerald-400">Kategori:</strong> kategori_utama, sub_kategori, kode_slug, urutan, is_active</li>
                        <li>&bull; <strong class="text-emerald-600 dark:text-emerald-400">Brand:</strong> nama, keterangan, is_active</li>
                        <li>&bull; <strong class="text-emerald-600 dark:text-emerald-400">Kualitas:</strong> nama, brand, keterangan, is_active</li>
                        <li>&bull; <strong class="text-emerald-600 dark:text-emerald-400">Satuan:</strong> kode, nama, is_active</li>
                        <li>&bull; <strong class="text-emerald-600 dark:text-emerald-400">Rak:</strong> gudang, kode, nama, zona, is_active</li>
                        <li>&bull; <strong class="text-emerald-600 dark:text-emerald-400">Tipe HP:</strong> merk, model, kode_produk (opsional), nama, is_active</li>
                    </ul>
                </div>
            </x-ui.card>

            <!-- Card 2: Import File Atribut -->
            <x-ui.card class="p-6 space-y-5">
                <div class="space-y-1">
                    <h3 class="text-sm font-bold text-slate-900 dark:text-white flex items-center gap-2">
                        <svg class="w-4 h-4 text-up-primary shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 16v1a3 3 0 003 3h10a3 3 0 003-3v-1m-4-8l-4-4m0 0L8 8m4-4v12"/></svg>
                        <span>Import File Master Atribut</span>
                    </h3>
                    <p class="text-xs text-slate-500 dark:text-slate-400 leading-relaxed">
                        Unggah berkas Excel (.xlsx) atau CSV untuk mendaftarkan atau memperbarui atribut massal. Sistem otomatis memeriksa data baru vs data yang sudah terdaftar.
                    </p>
                </div>

                <div class="space-y-4">
                    <!-- Dropzone File Input -->
                    <div class="relative overflow-hidden p-6 rounded-2xl border-2 border-dashed {{ $atributFile ? 'border-emerald-500 bg-emerald-500/5' : 'border-slate-300 dark:border-slate-700 bg-slate-50 dark:bg-slate-800/30' }} hover:border-up-primary transition-colors text-center space-y-2 cursor-pointer group">
                        <input type="file"
                               wire:model="atributFile"
                               accept=".xlsx,.xls,.csv"
                               class="absolute inset-0 w-full h-full opacity-0 cursor-pointer z-10">

                        @if($atributFile)
                            <div class="w-10 h-10 rounded-full bg-emerald-500/15 text-emerald-500 mx-auto flex items-center justify-center">
                                <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"/></svg>
                            </div>
                            <div class="font-bold text-xs text-slate-900 dark:text-white">
                                {{ $atributFile->getClientOriginalName() }}
                            </div>
                            <div class="text-xs text-slate-500 dark:text-slate-400">
                                {{ number_format($atributFile->getSize() / 1024, 1) }} KB — Siap dipratinjau
                            </div>
                            <x-ui.badge variant="success">Klik untuk ganti file</x-ui.badge>
                        @else
                            <div class="w-10 h-10 rounded-full bg-up-primary/10 text-up-primary mx-auto flex items-center justify-center">
                                <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M7 16a4 4 0 01-.88-7.903A5 5 0 1115.9 6L16 6a5 5 0 011 9.9M15 13l-3-3m0 0l-3 3m3-3v12"/></svg>
                            </div>
                            <div class="font-bold text-xs text-slate-900 dark:text-white">
                                Pilih atau Seret Berkas ke Sini
                            </div>
                            <p class="text-xs text-slate-500 dark:text-slate-400">
                                Mendukung format .xlsx (multi-sheet) dan .csv (maks 5 MB)
                            </p>
                            <x-ui.badge variant="info">Pilih Berkas...</x-ui.badge>
                        @endif
                    </div>

                    @error('atributFile')
                        <p class="text-xs text-rose-500 font-semibold">{{ $message }}</p>
                    @enderror

                    <x-ui.button type="button"
                                 variant="primary"
                                 wire:click="previewImportAtribut"
                                 wire:loading.attr="disabled"
                                 class="w-full justify-center py-2.5 text-xs">
                        <span wire:loading.remove wire:target="previewImportAtribut">Pratinjau Data Atribut</span>
                        <span wire:loading wire:target="previewImportAtribut">Membaca &amp; Memvalidasi Berkas...</span>
                    </x-ui.button>
                </div>

                <div class="p-4 rounded-xl bg-up-primary/5 border border-up-primary/20 text-xs text-slate-600 dark:text-slate-300 leading-relaxed">
                    <strong class="text-up-primary">Catatan Alur Kerja:</strong>
                    Setelah mengimpor seluruh kategori, brand, tipe HP, satuan, dan rak di tab ini, Anda dapat beralih ke tab <strong>Katalog &amp; Master Produk</strong> untuk mengelola produk dengan referensi lengkap.
                </div>
            </x-ui.card>
        </div>

    @elseif($atributStep === 'preview')
        <!-- Step 2: Preview Hasil Parsing Atribut -->
        <div class="space-y-6">
            <div class="grid grid-cols-2 sm:grid-cols-4 gap-4">
                <x-ui.card class="p-4 space-y-1">
                    <div class="text-xs uppercase font-bold text-slate-500 dark:text-slate-400">Total Baris Terbaca</div>
                    <div class="text-2xl font-black text-slate-950 dark:text-white tabular-nums">{{ $atributPreview['total_baris'] ?? 0 }}</div>
                    <div class="text-xs text-slate-500 dark:text-slate-400">Dari seluruh sheet atribut</div>
                </x-ui.card>
                <div class="p-4 rounded-2xl bg-emerald-500/10 border border-emerald-500/30 space-y-1">
                    <div class="text-xs uppercase font-bold text-emerald-600 dark:text-emerald-400">Data Baru</div>
                    <div class="text-2xl font-black text-emerald-600 dark:text-emerald-400 tabular-nums">
                        {{ collect($atributPreview['summary'] ?? [])->sum('baru') }}
                    </div>
                    <div class="text-xs text-emerald-600/80 dark:text-emerald-400/80">Akan ditambahkan ke database</div>
                </div>
                <div class="p-4 rounded-2xl bg-up-primary/10 border border-up-primary/30 space-y-1">
                    <div class="text-xs uppercase font-bold text-up-primary">Data Sudah Ada</div>
                    <div class="text-2xl font-black text-up-primary tabular-nums">
                        {{ collect($atributPreview['summary'] ?? [])->sum('update') }}
                    </div>
                    <div class="text-xs text-up-primary/80">Akan disinkronkan / diperbarui</div>
                </div>
                <div class="p-4 rounded-2xl bg-rose-500/10 border border-rose-500/30 space-y-1">
                    <div class="text-xs uppercase font-bold text-rose-600 dark:text-rose-400">Baris Error</div>
                    <div class="text-2xl font-black text-rose-600 dark:text-rose-400 tabular-nums">{{ $atributPreview['total_error'] ?? 0 }}</div>
                    <div class="text-xs text-rose-600/80 dark:text-rose-400/80">Kolom wajib kosong / tidak valid</div>
                </div>
            </div>

            <!-- Sub-tab Selector per Atribut Type -->
            <div class="flex items-center gap-2 overflow-x-auto pb-2 border-b border-slate-200 dark:border-slate-800 scrollbar-none flex-nowrap w-full min-w-0">
                @php
                    $tabLabels = [
                        'kategori' => 'Kategori & Sub',
                        'brand' => 'Brand / Merk',
                        'kualitas' => 'Kualitas / Grade',
                        'satuan' => 'Satuan Unit',
                        'rak' => 'Rak Gudang',
                        'tipe_hp' => 'Tipe HP',
                    ];
                @endphp
                @foreach($tabLabels as $key => $label)
                    @php
                        $sum = $atributPreview['summary'][$key] ?? ['total' => 0, 'baru' => 0, 'update' => 0, 'error' => 0];
                        $isActive = ($atributActivePreviewTab ?? 'kategori') === $key;
                    @endphp
                    <button type="button"
                            wire:click="setAtributActivePreviewTab('{{ $key }}')"
                            class="flex-shrink-0 px-4 py-2 rounded-xl text-xs font-bold transition-colors flex items-center gap-2 cursor-pointer whitespace-nowrap {{ $isActive ? 'bg-up-primary text-white shadow-sm' : 'bg-slate-100 dark:bg-slate-800 text-slate-600 dark:text-slate-300 hover:bg-slate-200 dark:hover:bg-slate-700' }}">
                        <span>{{ $label }}</span>
                        <span class="px-1.5 py-0.5 rounded-full text-xs tabular-nums {{ $isActive ? 'bg-white/20 text-white' : 'bg-slate-200 dark:bg-slate-700 text-slate-700 dark:text-slate-200' }}">
                            {{ $sum['total'] }}
                        </span>
                    </button>
                @endforeach
            </div>

            <!-- Data Table Preview -->
            <x-ui.card class="p-5 space-y-4">
                @php
                    $activeItems = $atributPreview['items'][$atributActivePreviewTab ?? 'kategori'] ?? [];
                @endphp

                @if(empty($activeItems))
                    <div class="py-12 text-center text-xs text-slate-500 dark:text-slate-400">
                        Tidak ada baris data untuk jenis atribut <strong>{{ $tabLabels[$atributActivePreviewTab ?? 'kategori'] ?? ($atributActivePreviewTab ?? 'kategori') }}</strong> di dalam file ini.
                    </div>
                @else
                    <div class="overflow-x-auto">
                        <table class="w-full text-left text-xs">
                            <thead>
                                <tr class="border-b border-slate-200 dark:border-slate-800 text-slate-500 dark:text-slate-400 text-xs uppercase font-bold">
                                    <th class="py-2.5 px-3">No</th>
                                    <th class="py-2.5 px-3">Baris</th>
                                    @if(($atributActivePreviewTab ?? 'kategori') === 'kategori')
                                        <th class="py-2.5 px-3">Kategori Utama</th>
                                        <th class="py-2.5 px-3">Sub Kategori</th>
                                        <th class="py-2.5 px-3">Slug</th>
                                        <th class="py-2.5 px-3">Urutan</th>
                                    @elseif(($atributActivePreviewTab ?? 'kategori') === 'brand')
                                        <th class="py-2.5 px-3">Nama Brand</th>
                                        <th class="py-2.5 px-3">Keterangan</th>
                                    @elseif(($atributActivePreviewTab ?? 'kategori') === 'kualitas')
                                        <th class="py-2.5 px-3">Nama Kualitas / Grade</th>
                                        <th class="py-2.5 px-3">Brand Terkait</th>
                                        <th class="py-2.5 px-3">Keterangan</th>
                                    @elseif(($atributActivePreviewTab ?? 'kategori') === 'satuan')
                                        <th class="py-2.5 px-3">Kode Satuan</th>
                                        <th class="py-2.5 px-3">Nama Satuan</th>
                                    @elseif(($atributActivePreviewTab ?? 'kategori') === 'rak')
                                        <th class="py-2.5 px-3">Gudang</th>
                                        <th class="py-2.5 px-3">Kode Rak</th>
                                        <th class="py-2.5 px-3">Nama Rak</th>
                                        <th class="py-2.5 px-3">Zona</th>
                                    @elseif(($atributActivePreviewTab ?? 'kategori') === 'tipe_hp')
                                        <th class="py-2.5 px-3">Merk</th>
                                        <th class="py-2.5 px-3">Model</th>
                                        <th class="py-2.5 px-3">Kode Produk</th>
                                        <th class="py-2.5 px-3">Nama Lengkap</th>
                                    @endif
                                    <th class="py-2.5 px-3 text-right">Status</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-slate-100 dark:divide-slate-800/70">
                                @foreach(array_slice($activeItems, 0, 100) as $idx => $row)
                                    <tr class="hover:bg-slate-50 dark:hover:bg-slate-800/40 transition-colors">
                                        <td class="py-2.5 px-3 text-slate-500 font-mono">{{ $idx + 1 }}</td>
                                        <td class="py-2.5 px-3 text-slate-500 font-mono">#{{ $row['_baris'] ?? '-' }}</td>
                                        @if(($atributActivePreviewTab ?? 'kategori') === 'kategori')
                                            <td class="py-2.5 px-3 font-bold text-slate-900 dark:text-white">{{ $row['kategori_utama'] ?? '-' }}</td>
                                            <td class="py-2.5 px-3 text-slate-600 dark:text-slate-300">{{ $row['sub_kategori'] ?: '-' }}</td>
                                            <td class="py-2.5 px-3 font-mono text-xs text-slate-500 dark:text-slate-400">{{ $row['kode_slug'] ?? '-' }}</td>
                                            <td class="py-2.5 px-3 tabular-nums text-slate-500">{{ $row['urutan'] ?? 0 }}</td>
                                        @elseif(($atributActivePreviewTab ?? 'kategori') === 'brand')
                                            <td class="py-2.5 px-3 font-bold text-slate-900 dark:text-white">{{ $row['nama'] ?? '-' }}</td>
                                            <td class="py-2.5 px-3 text-slate-500 dark:text-slate-400">{{ $row['keterangan'] ?: '-' }}</td>
                                        @elseif(($atributActivePreviewTab ?? 'kategori') === 'kualitas')
                                            <td class="py-2.5 px-3 font-bold text-slate-900 dark:text-white">{{ $row['nama'] ?? '-' }}</td>
                                            <td class="py-2.5 px-3 text-slate-600 dark:text-slate-300">{{ $row['brand'] ?: 'Universal (Semua Brand)' }}</td>
                                            <td class="py-2.5 px-3 text-slate-500 dark:text-slate-400">{{ $row['keterangan'] ?: '-' }}</td>
                                        @elseif(($atributActivePreviewTab ?? 'kategori') === 'satuan')
                                            <td class="py-2.5 px-3 font-mono font-bold text-emerald-600 dark:text-emerald-400 uppercase">{{ $row['kode'] ?? '-' }}</td>
                                            <td class="py-2.5 px-3 text-slate-900 dark:text-white">{{ $row['nama'] ?? '-' }}</td>
                                        @elseif(($atributActivePreviewTab ?? 'kategori') === 'rak')
                                            <td class="py-2.5 px-3 text-slate-600 dark:text-slate-300">{{ $row['gudang'] ?: 'Gudang Utama (Default)' }}</td>
                                            <td class="py-2.5 px-3 font-mono font-bold text-emerald-600 dark:text-emerald-400">{{ $row['kode'] ?? '-' }}</td>
                                            <td class="py-2.5 px-3 text-slate-900 dark:text-white">{{ $row['nama'] ?? '-' }}</td>
                                            <td class="py-2.5 px-3 text-slate-500 dark:text-slate-400">{{ $row['zona'] ?: '-' }}</td>
                                        @elseif(($atributActivePreviewTab ?? 'kategori') === 'tipe_hp')
                                            <td class="py-2.5 px-3 font-bold text-up-primary">{{ $row['merk'] ?? '-' }}</td>
                                            <td class="py-2.5 px-3 font-semibold text-slate-900 dark:text-white">{{ $row['model'] ?? '-' }}</td>
                                            <td class="py-2.5 px-3 font-mono text-slate-600 dark:text-slate-300">{{ $row['kode_produk'] ?? '-' }}</td>
                                            <td class="py-2.5 px-3 text-slate-500 dark:text-slate-400">{{ $row['nama'] ?: '-' }}</td>
                                        @endif
                                        <td class="py-2.5 px-3 text-right">
                                            @if(($row['status'] ?? '') === 'baru')
                                                <x-ui.badge variant="success">+ Baru</x-ui.badge>
                                            @elseif(($row['status'] ?? '') === 'update')
                                                <x-ui.badge variant="info">Perbarui</x-ui.badge>
                                            @else
                                                <x-ui.badge variant="danger" title="{{ $row['error_msg'] ?? '' }}">
                                                    {{ $row['error_msg'] ?? 'Error' }}
                                                </x-ui.badge>
                                            @endif
                                        </td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>

                    @if(count($activeItems) > 100)
                        <div class="text-center text-xs text-slate-500 dark:text-slate-400 pt-2">
                            Menampilkan 100 dari {{ count($activeItems) }} baris data. Seluruh baris valid akan diproses saat konfirmasi.
                        </div>
                    @endif
                @endif
            </x-ui.card>

            <!-- Action Controls -->
            <div class="flex flex-col sm:flex-row items-center justify-between gap-3 pt-2">
                <x-ui.button type="button" variant="secondary" wire:click="cancelImportAtribut" class="w-full sm:w-auto justify-center">
                    Batalkan &amp; Ganti Berkas
                </x-ui.button>

                <x-ui.button type="button"
                             variant="primary"
                             wire:click="commitImportAtribut"
                             wire:loading.attr="disabled"
                             class="w-full sm:w-auto justify-center">
                    <span wire:loading.remove wire:target="commitImportAtribut">Konfirmasi &amp; Proses Import Atribut</span>
                    <span wire:loading wire:target="commitImportAtribut">Menyimpan ke Database...</span>
                </x-ui.button>
            </div>
        </div>

    @elseif($atributStep === 'selesai')
        <!-- Step 3: Ringkasan Selesai Import Atribut -->
        <x-ui.card class="max-w-xl mx-auto p-6 sm:p-8 space-y-6 text-center">
            <div class="w-16 h-16 rounded-full bg-emerald-500/10 border border-emerald-500/20 text-emerald-500 flex items-center justify-center mx-auto">
                <svg class="w-8 h-8" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"/></svg>
            </div>

            <div class="space-y-1.5">
                <h2 class="text-xl sm:text-2xl font-black text-slate-950 dark:text-white">
                    Import Atribut Produk Berhasil!
                </h2>
                <p class="text-xs text-slate-500 dark:text-slate-400">
                    Seluruh master atribut telah berhasil disimpan dan disinkronkan ke database. Master produk kini siap diimpor dengan referensi lengkap.
                </p>
            </div>

            <!-- Breakdown Metrics -->
            <div class="p-4 rounded-xl bg-slate-50 dark:bg-slate-800/50 border border-slate-200 dark:border-slate-700/60 text-left text-xs space-y-2">
                <div class="font-bold text-slate-700 dark:text-slate-200 pb-1 border-b border-slate-200 dark:border-slate-700/60 flex items-center justify-between">
                    <span>Rincian Data Tersimpan</span>
                    <span class="text-emerald-600 dark:text-emerald-400 font-mono font-bold tabular-nums">{{ $atributImportResult['total_berhasil'] ?? 0 }} Data Berhasil</span>
                </div>

                <div class="grid grid-cols-2 gap-2 text-xs pt-1">
                    @foreach(['kategori' => 'Kategori', 'brand' => 'Brand', 'kualitas' => 'Kualitas', 'satuan' => 'Satuan', 'rak' => 'Rak', 'tipe_hp' => 'Tipe HP'] as $k => $l)
                        @php
                            $r = $atributImportResult[$k] ?? ['sukses' => 0, 'update' => 0];
                            $tot = ($r['sukses'] ?? 0) + ($r['update'] ?? 0);
                        @endphp
                        <div class="flex items-center justify-between p-2 rounded-lg bg-white dark:bg-slate-900/60 border border-slate-200 dark:border-slate-800">
                            <span class="text-slate-500 dark:text-slate-400">{{ $l }}</span>
                            <span class="font-bold font-mono text-slate-800 dark:text-slate-200 tabular-nums">
                                {{ $tot }} <span class="text-xs font-normal text-slate-400">({{ $r['sukses'] ?? 0 }} baru, {{ $r['update'] ?? 0 }} update)</span>
                            </span>
                        </div>
                    @endforeach
                </div>
            </div>

            <div class="flex flex-col sm:flex-row items-center justify-center gap-3 pt-2">
                <x-ui.button type="button" variant="secondary" wire:click="cancelImportAtribut" class="w-full sm:w-auto justify-center">
                    Import Atribut Lainnya
                </x-ui.button>
            </div>
        </x-ui.card>
    @endif
</div>
