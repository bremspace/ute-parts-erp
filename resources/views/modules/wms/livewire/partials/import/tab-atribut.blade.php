<div class="space-y-6">
    {{-- Quick Integration Navigation Bar --}}
    <div class="p-4 rounded-xl bg-up-bg-surface border border-up-border flex flex-col md:flex-row items-start md:items-center justify-between gap-3">
        <div>
            <h2 class="text-xs font-bold text-up-text">Pusat Integrasi Master Atribut Produk</h2>
            <p class="text-xs text-up-text-secondary mt-0.5">
                Kelola langsung master referensi (Kategori, Brand, Kualitas, Satuan, Rak, Tipe HP) yang terhubung ke WMS.
            </p>
        </div>
        <div class="flex flex-wrap items-center gap-2 w-full md:w-auto">
            <a href="/app/pengaturan?tab=master" wire:navigate
               class="min-h-[38px] px-3 py-1.5 rounded-lg bg-up-bg-muted hover:bg-up-bg-hover text-xs font-semibold text-up-text border border-up-border inline-flex items-center gap-1.5 transition-colors">
                <span>Kelola Master Atribut</span>
            </a>
            <a href="/app/pengaturan?tab=cabang" wire:navigate
               class="min-h-[38px] px-3 py-1.5 rounded-lg bg-up-bg-muted hover:bg-up-bg-hover text-xs font-semibold text-up-text border border-up-border inline-flex items-center gap-1.5 transition-colors">
                <span>Kelola Lokasi Rak</span>
            </a>
            <a href="/app/pengaturan?tab=export_import" wire:navigate
               class="min-h-[38px] px-3 py-1.5 rounded-lg bg-up-primary/10 hover:bg-up-primary/20 text-xs font-bold text-up-primary border border-up-primary/25 inline-flex items-center gap-1.5 transition-colors">
                <span>Buka di Pengaturan</span>
            </a>
        </div>
    </div>

    @if($atributStep === 'upload')
        <div class="grid grid-cols-1 lg:grid-cols-2 gap-6">
            {{-- Export & Template Atribut --}}
            <div class="p-5 sm:p-6 rounded-2xl bg-up-bg-surface border border-up-border space-y-5">
                <div class="space-y-1">
                    <h3 class="text-sm font-bold text-up-text">Ekspor &amp; Unduh Template Atribut</h3>
                    <p class="text-xs text-up-text-secondary leading-relaxed">
                        Unduh daftar master atribut terpisah (Kategori, Brand, Kualitas/Grade, Satuan, Rak, dan Tipe HP) untuk menyiapkan referensi sebelum mengimpor katalog produk.
                    </p>
                </div>

                <div class="space-y-3">
                    <div>
                        <label for="atribut-target-select" class="block text-xs font-bold text-up-text-secondary mb-1.5">Pilih Target Master Atribut:</label>
                        <select id="atribut-target-select"
                                wire:model.live="atributTarget"
                                class="w-full min-h-[44px] sm:min-h-[38px] text-base sm:text-xs font-semibold px-3 py-2 rounded-xl border border-up-border bg-up-bg-muted text-up-text focus:outline-none focus:ring-2 focus:ring-up-primary/40">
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
                        <button type="button"
                                wire:click="downloadTemplateAtribut"
                                class="w-full min-h-[44px] py-2.5 px-3.5 rounded-xl bg-up-primary/10 hover:bg-up-primary/20 border border-up-primary/30 text-up-primary font-bold text-xs transition-colors flex items-center justify-between cursor-pointer">
                            <span>Template (.xlsx)</span>
                            <span class="font-mono">Unduh &darr;</span>
                        </button>

                        <button type="button"
                                wire:click="exportAtribut('xlsx')"
                                class="w-full min-h-[44px] py-2.5 px-3.5 rounded-xl bg-up-primary hover:bg-up-primary/90 text-white font-bold text-xs transition-colors flex items-center justify-between cursor-pointer">
                            <span>Ekspor Data (.xlsx)</span>
                            <span class="font-mono">Unduh &darr;</span>
                        </button>
                    </div>

                    <button type="button"
                            wire:click="exportAtribut('csv')"
                            class="w-full min-h-[44px] py-2.5 px-3.5 rounded-xl bg-up-bg-muted hover:bg-up-bg-hover border border-up-border text-up-text font-bold text-xs transition-colors flex items-center justify-between cursor-pointer">
                        <span>Ekspor Format .CSV (Sheet Terpilih)</span>
                        <span class="font-mono text-up-text-secondary">Unduh &darr;</span>
                    </button>
                </div>

                <div class="p-4 rounded-xl bg-up-bg-muted border border-up-border space-y-2 text-xs text-up-text-secondary">
                    <div class="font-bold text-up-text">Struktur Kolom per Atribut:</div>
                    <ul class="space-y-1 font-mono text-[11px] text-up-text-secondary">
                        <li>&bull; <strong class="text-emerald-700 dark:text-up-mint">Kategori:</strong> kategori_utama, sub_kategori, kode_slug, urutan, is_active</li>
                        <li>&bull; <strong class="text-emerald-700 dark:text-up-mint">Brand:</strong> nama, keterangan, is_active</li>
                        <li>&bull; <strong class="text-emerald-700 dark:text-up-mint">Kualitas:</strong> nama, brand, keterangan, is_active</li>
                        <li>&bull; <strong class="text-emerald-700 dark:text-up-mint">Satuan:</strong> kode, nama, is_active</li>
                        <li>&bull; <strong class="text-emerald-700 dark:text-up-mint">Rak:</strong> gudang, kode, nama, zona, is_active</li>
                        <li>&bull; <strong class="text-emerald-700 dark:text-up-mint">Tipe HP:</strong> merk, model, kode_produk (opsional), nama, is_active</li>
                    </ul>
                </div>
            </div>

            {{-- Import File Atribut --}}
            <div class="p-5 sm:p-6 rounded-2xl bg-up-bg-surface border border-up-border space-y-5">
                <div class="space-y-1">
                    <h3 class="text-sm font-bold text-up-text">Import File Master Atribut</h3>
                    <p class="text-xs text-up-text-secondary leading-relaxed">
                        Unggah berkas Excel (.xlsx) atau CSV untuk mendaftarkan atau memperbarui atribut massal. Sistem memeriksa data baru dan data yang sudah terdaftar.
                    </p>
                </div>

                <div class="space-y-4">
                    <div class="relative overflow-hidden p-6 rounded-2xl border-2 border-dashed {{ $atributFile ? 'border-up-mint bg-up-mint/5' : 'border-up-border bg-up-bg-muted hover:border-up-primary' }} transition-colors text-center space-y-2 cursor-pointer">
                        <input type="file"
                               wire:model="atributFile"
                               accept=".xlsx,.xls,.csv"
                               class="absolute inset-0 w-full h-full opacity-0 cursor-pointer z-10">

                        @if($atributFile)
                            <div class="w-10 h-10 rounded-xl bg-up-mint/15 text-emerald-700 dark:text-up-mint flex items-center justify-center mx-auto">
                                <svg class="w-5 h-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><polyline points="20 6 9 17 4 12"/></svg>
                            </div>
                            <div class="font-bold text-xs text-up-text">{{ $atributFile->getClientOriginalName() }}</div>
                            <div class="text-xs text-up-text-secondary tabular-nums">
                                {{ number_format($atributFile->getSize() / 1024, 1) }} KB &mdash; Siap dipratinjau
                            </div>
                            <span class="inline-block px-3 py-1 rounded-full text-[11px] font-bold bg-up-mint/15 text-emerald-700 dark:text-up-mint">
                                Klik untuk ganti file
                            </span>
                        @else
                            <div class="w-10 h-10 rounded-xl bg-up-primary/15 text-up-primary flex items-center justify-center mx-auto">
                                <svg class="w-5 h-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                    <path d="M21 15v4a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-4"/><polyline points="17 8 12 3 7 8"/><line x1="12" x2="12" y1="3" y2="15"/>
                                </svg>
                            </div>
                            <div class="font-bold text-xs text-up-text">Pilih atau Seret Berkas ke Sini</div>
                            <p class="text-xs text-up-text-secondary">Mendukung format .xlsx (multi-sheet) dan .csv (maks 20 MB)</p>
                            <span class="inline-block px-3 py-1 rounded-full text-[11px] font-bold bg-up-primary/10 text-up-primary">
                                Pilih Berkas...
                            </span>
                        @endif
                    </div>

                    @error('atributFile')
                        <p class="text-xs text-up-red font-semibold">{{ $message }}</p>
                    @enderror

                    <button type="button"
                            wire:click="previewImportAtribut"
                            wire:loading.attr="disabled"
                            class="w-full min-h-[44px] py-2.5 px-4 rounded-xl bg-up-primary hover:bg-up-primary/90 text-white font-bold text-xs transition-colors inline-flex items-center justify-center gap-2 cursor-pointer disabled:opacity-50">
                        <span wire:loading.remove wire:target="previewImportAtribut">Pratinjau Data Atribut &rarr;</span>
                        <span wire:loading wire:target="previewImportAtribut">Membaca &amp; Memvalidasi Berkas...</span>
                    </button>
                </div>

                <div class="p-4 rounded-xl bg-up-primary/10 border border-up-primary/25 text-xs text-up-text-secondary leading-relaxed">
                    <strong class="text-up-primary">Catatan Alur Kerja:</strong>
                    Setelah mengimpor kategori, brand, tipe HP, satuan, dan rak di tab ini, lanjutkan ke tab <strong>Import Master Produk</strong> agar data referensi langsung terhubung.
                </div>
            </div>
        </div>

    @elseif($atributStep === 'preview')
        <div class="space-y-6">
            {{-- Summary Metrics --}}
            <div class="grid grid-cols-2 sm:grid-cols-4 gap-3 sm:gap-4">
                <div class="p-4 rounded-xl bg-up-bg-surface border border-up-border space-y-1">
                    <div class="text-[11px] uppercase font-semibold text-up-text-muted">Total Baris Terbaca</div>
                    <div class="text-2xl font-bold text-up-text tabular-nums">{{ $atributPreview['total_baris'] ?? 0 }}</div>
                    <div class="text-xs text-up-text-secondary">Dari seluruh sheet atribut</div>
                </div>
                <div class="p-4 rounded-xl bg-up-mint/10 border border-up-mint/30 space-y-1">
                    <div class="text-[11px] uppercase font-semibold text-emerald-700 dark:text-up-mint">Data Baru</div>
                    <div class="text-2xl font-bold text-emerald-700 dark:text-up-mint tabular-nums">
                        {{ collect($atributPreview['summary'] ?? [])->sum('baru') }}
                    </div>
                    <div class="text-xs text-emerald-700/80 dark:text-up-mint/80">Ditambahkan ke database</div>
                </div>
                <div class="p-4 rounded-xl bg-up-primary/10 border border-up-primary/30 space-y-1">
                    <div class="text-[11px] uppercase font-semibold text-up-primary">Data Sudah Ada</div>
                    <div class="text-2xl font-bold text-up-primary tabular-nums">
                        {{ collect($atributPreview['summary'] ?? [])->sum('update') }}
                    </div>
                    <div class="text-xs text-up-primary/80">Disinkronkan / diperbarui</div>
                </div>
                <div class="p-4 rounded-xl bg-up-red/10 border border-up-red/30 space-y-1">
                    <div class="text-[11px] uppercase font-semibold text-up-red">Baris Error</div>
                    <div class="text-2xl font-bold text-up-red tabular-nums">{{ $atributPreview['total_error'] ?? 0 }}</div>
                    <div class="text-xs text-up-red/80">Kolom wajib kosong / invalid</div>
                </div>
            </div>

            {{-- Sub-tab Selector --}}
            <div class="flex items-center gap-2 overflow-x-auto pb-2 border-b border-up-border no-scrollbar">
                @php
                    $tabLabels = [
                        'kategori' => 'Kategori & Sub',
                        'brand' => 'Brand / Merk',
                        'kualitas' => 'Kualitas / Grade',
                        'satuan' => 'Satuan Unit',
                        'rak' => 'Rak Gudang',
                        'tipe_hp' => 'Tipe HP',
                    ];
                    $activeItems = $atributPreview['items'][$atributActivePreviewTab] ?? [];
                @endphp
                @foreach($tabLabels as $key => $label)
                    @php
                        $sum = $atributPreview['summary'][$key] ?? ['total' => 0, 'baru' => 0, 'update' => 0, 'error' => 0];
                        $isActive = $atributActivePreviewTab === $key;
                    @endphp
                    <button type="button"
                            wire:click="setAtributActivePreviewTab('{{ $key }}')"
                            class="min-h-[40px] px-3.5 py-2 rounded-xl text-xs font-semibold transition-colors inline-flex items-center gap-2 cursor-pointer whitespace-nowrap {{ $isActive ? 'bg-up-primary text-white' : 'bg-up-bg-muted text-up-text-secondary hover:bg-up-bg-hover border border-up-border' }}">
                        <span>{{ $label }}</span>
                        <span class="px-1.5 py-0.5 rounded-full text-[11px] font-mono tabular-nums {{ $isActive ? 'bg-white/20 text-white' : 'bg-up-bg-surface text-up-text' }}">
                            {{ $sum['total'] }}
                        </span>
                    </button>
                @endforeach
            </div>

            {{-- Data Preview --}}
            <div class="p-4 sm:p-5 rounded-xl bg-up-bg-surface border border-up-border space-y-4">
                @if(empty($activeItems))
                    <div class="py-12 text-center text-xs text-up-text-secondary">
                        Tidak ada baris data untuk jenis atribut <strong>{{ $tabLabels[$atributActivePreviewTab] ?? $atributActivePreviewTab }}</strong> di dalam file ini.
                    </div>
                @else
                    {{-- Mobile Cards (< md) --}}
                    <div class="md:hidden space-y-2.5">
                        @foreach(array_slice($activeItems, 0, 100) as $idx => $row)
                            <div class="p-3 rounded-lg bg-up-bg-muted border border-up-border space-y-1.5">
                                <div class="flex items-start justify-between gap-2">
                                    <div class="text-xs font-mono text-up-text-muted">#{{ $idx + 1 }} &middot; Baris #{{ $row['_baris'] ?? '-' }}</div>
                                    @if(($row['status'] ?? '') === 'baru')
                                        <span class="px-2 py-0.5 rounded-full text-[11px] font-semibold bg-up-mint/15 text-emerald-700 dark:text-up-mint">+ Baru</span>
                                    @elseif(($row['status'] ?? '') === 'update')
                                        <span class="px-2 py-0.5 rounded-full text-[11px] font-semibold bg-up-primary/15 text-up-primary">Perbarui</span>
                                    @else
                                        <span class="px-2 py-0.5 rounded-full text-[11px] font-semibold bg-up-red/15 text-up-red">{{ $row['error_msg'] ?? 'Error' }}</span>
                                    @endif
                                </div>
                                <div class="text-xs text-up-text font-semibold">
                                    @if($atributActivePreviewTab === 'kategori')
                                        {{ $row['kategori_utama'] ?? '-' }} {{ ! empty($row['sub_kategori']) ? '/ '.$row['sub_kategori'] : '' }}
                                    @elseif($atributActivePreviewTab === 'satuan')
                                        <span class="font-mono uppercase text-emerald-700 dark:text-up-mint">{{ $row['kode'] ?? '-' }}</span> &mdash; {{ $row['nama'] ?? '-' }}
                                    @elseif($atributActivePreviewTab === 'rak')
                                        <span class="font-mono text-emerald-700 dark:text-up-mint">{{ $row['kode'] ?? '-' }}</span> &mdash; {{ $row['nama'] ?? '-' }} ({{ $row['gudang'] ?: 'Gudang Utama' }})
                                    @elseif($atributActivePreviewTab === 'tipe_hp')
                                        <span class="text-up-primary">{{ $row['merk'] ?? '-' }}</span> {{ $row['model'] ?? '-' }}
                                    @else
                                        {{ $row['nama'] ?? '-' }}
                                    @endif
                                </div>
                            </div>
                        @endforeach
                    </div>

                    {{-- Desktop Table (>= md) --}}
                    <div class="hidden md:block overflow-x-auto">
                        <table class="w-full text-left text-xs">
                            <thead>
                                <tr class="border-b border-up-border text-up-text-secondary text-[11px] uppercase font-semibold">
                                    <th class="py-2.5 px-3">No</th>
                                    <th class="py-2.5 px-3">Baris</th>
                                    @if($atributActivePreviewTab === 'kategori')
                                        <th class="py-2.5 px-3">Kategori Utama</th>
                                        <th class="py-2.5 px-3">Sub Kategori</th>
                                        <th class="py-2.5 px-3">Slug</th>
                                        <th class="py-2.5 px-3">Urutan</th>
                                    @elseif($atributActivePreviewTab === 'brand')
                                        <th class="py-2.5 px-3">Nama Brand</th>
                                        <th class="py-2.5 px-3">Keterangan</th>
                                    @elseif($atributActivePreviewTab === 'kualitas')
                                        <th class="py-2.5 px-3">Nama Kualitas / Grade</th>
                                        <th class="py-2.5 px-3">Brand Terkait</th>
                                        <th class="py-2.5 px-3">Keterangan</th>
                                    @elseif($atributActivePreviewTab === 'satuan')
                                        <th class="py-2.5 px-3">Kode Satuan</th>
                                        <th class="py-2.5 px-3">Nama Satuan</th>
                                    @elseif($atributActivePreviewTab === 'rak')
                                        <th class="py-2.5 px-3">Gudang</th>
                                        <th class="py-2.5 px-3">Kode Rak</th>
                                        <th class="py-2.5 px-3">Nama Rak</th>
                                        <th class="py-2.5 px-3">Zona</th>
                                    @elseif($atributActivePreviewTab === 'tipe_hp')
                                        <th class="py-2.5 px-3">Merk</th>
                                        <th class="py-2.5 px-3">Model</th>
                                        <th class="py-2.5 px-3">Kode Produk</th>
                                        <th class="py-2.5 px-3">Nama Lengkap</th>
                                    @endif
                                    <th class="py-2.5 px-3 text-right">Status</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-up-border">
                                @foreach(array_slice($activeItems, 0, 100) as $idx => $row)
                                    <tr class="hover:bg-up-bg-hover transition-colors">
                                        <td class="py-2.5 px-3 text-up-text-muted font-mono tabular-nums">{{ $idx + 1 }}</td>
                                        <td class="py-2.5 px-3 text-up-text-muted font-mono tabular-nums">#{{ $row['_baris'] ?? '-' }}</td>
                                        @if($atributActivePreviewTab === 'kategori')
                                            <td class="py-2.5 px-3 font-bold text-up-text">{{ $row['kategori_utama'] ?? '-' }}</td>
                                            <td class="py-2.5 px-3 text-up-text-secondary">{{ $row['sub_kategori'] ?: '-' }}</td>
                                            <td class="py-2.5 px-3 font-mono text-xs text-up-text-muted">{{ $row['kode_slug'] ?? '-' }}</td>
                                            <td class="py-2.5 px-3 tabular-nums text-up-text-muted">{{ $row['urutan'] ?? 0 }}</td>
                                        @elseif($atributActivePreviewTab === 'brand')
                                            <td class="py-2.5 px-3 font-bold text-up-text">{{ $row['nama'] ?? '-' }}</td>
                                            <td class="py-2.5 px-3 text-up-text-secondary">{{ $row['keterangan'] ?: '-' }}</td>
                                        @elseif($atributActivePreviewTab === 'kualitas')
                                            <td class="py-2.5 px-3 font-bold text-up-text">{{ $row['nama'] ?? '-' }}</td>
                                            <td class="py-2.5 px-3 text-up-text-secondary">{{ $row['brand'] ?: 'Universal (Semua Brand)' }}</td>
                                            <td class="py-2.5 px-3 text-up-text-secondary">{{ $row['keterangan'] ?: '-' }}</td>
                                        @elseif($atributActivePreviewTab === 'satuan')
                                            <td class="py-2.5 px-3 font-mono font-bold text-emerald-700 dark:text-up-mint uppercase">{{ $row['kode'] ?? '-' }}</td>
                                            <td class="py-2.5 px-3 text-up-text">{{ $row['nama'] ?? '-' }}</td>
                                        @elseif($atributActivePreviewTab === 'rak')
                                            <td class="py-2.5 px-3 text-up-text-secondary">{{ $row['gudang'] ?: 'Gudang Utama (Default)' }}</td>
                                            <td class="py-2.5 px-3 font-mono font-bold text-emerald-700 dark:text-up-mint">{{ $row['kode'] ?? '-' }}</td>
                                            <td class="py-2.5 px-3 text-up-text">{{ $row['nama'] ?? '-' }}</td>
                                            <td class="py-2.5 px-3 text-up-text-secondary">{{ $row['zona'] ?: '-' }}</td>
                                        @elseif($atributActivePreviewTab === 'tipe_hp')
                                            <td class="py-2.5 px-3 font-bold text-up-primary">{{ $row['merk'] ?? '-' }}</td>
                                            <td class="py-2.5 px-3 font-semibold text-up-text">{{ $row['model'] ?? '-' }}</td>
                                            <td class="py-2.5 px-3 font-mono text-up-text-secondary">{{ $row['kode_produk'] ?? '-' }}</td>
                                            <td class="py-2.5 px-3 text-up-text-secondary">{{ $row['nama'] ?: '-' }}</td>
                                        @endif
                                        <td class="py-2.5 px-3 text-right">
                                            @if(($row['status'] ?? '') === 'baru')
                                                <span class="inline-flex items-center px-2 py-0.5 rounded-full text-[11px] font-bold bg-up-mint/15 text-emerald-700 dark:text-up-mint">+ Baru</span>
                                            @elseif(($row['status'] ?? '') === 'update')
                                                <span class="inline-flex items-center px-2 py-0.5 rounded-full text-[11px] font-bold bg-up-primary/15 text-up-primary">Perbarui</span>
                                            @else
                                                <span class="inline-flex items-center px-2 py-0.5 rounded-full text-[11px] font-bold bg-up-red/15 text-up-red" title="{{ $row['error_msg'] ?? '' }}">
                                                    {{ $row['error_msg'] ?? 'Error' }}
                                                </span>
                                            @endif
                                        </td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>

                    @if(count($activeItems) > 100)
                        <div class="text-center text-xs text-up-text-secondary pt-2 tabular-nums">
                            Menampilkan 100 dari {{ count($activeItems) }} baris data. Seluruh baris valid akan diproses saat konfirmasi.
                        </div>
                    @endif
                @endif
            </div>

            <div class="flex flex-col sm:flex-row items-center justify-between gap-3 pt-2">
                <button type="button"
                        wire:click="batalImportAtribut"
                        class="w-full sm:w-auto min-h-[44px] px-5 py-2.5 rounded-xl bg-up-bg-muted hover:bg-up-bg-hover border border-up-border text-up-text font-semibold text-xs transition-colors cursor-pointer">
                    &larr; Batalkan &amp; Ganti Berkas
                </button>

                <button type="button"
                        wire:click="commitImportAtribut"
                        wire:loading.attr="disabled"
                        class="w-full sm:w-auto min-h-[44px] px-6 py-2.5 rounded-xl bg-up-primary hover:bg-up-primary/90 text-white font-bold text-xs transition-colors cursor-pointer disabled:opacity-50 inline-flex items-center justify-center gap-2">
                    <span wire:loading.remove wire:target="commitImportAtribut">Konfirmasi &amp; Proses Import Atribut</span>
                    <span wire:loading wire:target="commitImportAtribut">Menyimpan ke Database...</span>
                </button>
            </div>
        </div>

    @elseif($atributStep === 'selesai')
        <div class="max-w-xl mx-auto p-6 sm:p-8 rounded-2xl bg-up-bg-surface border border-up-border space-y-6 text-center">
            <div class="w-14 h-14 rounded-2xl bg-up-mint/15 border border-up-mint/30 text-emerald-700 dark:text-up-mint flex items-center justify-center mx-auto">
                <svg class="w-7 h-7" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><polyline points="20 6 9 17 4 12"/></svg>
            </div>

            <div class="space-y-1.5">
                <h2 class="text-xl sm:text-2xl font-bold text-up-text">Import Atribut Produk Berhasil</h2>
                <p class="text-xs text-up-text-secondary">
                    Seluruh master atribut telah disimpan dan disinkronkan ke database. Master produk kini siap diimpor dengan referensi lengkap.
                </p>
            </div>

            <div class="p-4 rounded-xl bg-up-bg-muted border border-up-border text-left text-xs space-y-2.5">
                <div class="font-bold text-up-text pb-1.5 border-b border-up-border flex items-center justify-between">
                    <span>Rincian Data Tersimpan</span>
                    <span class="text-emerald-700 dark:text-up-mint font-mono font-bold tabular-nums">{{ $atributImportResult['total_berhasil'] ?? 0 }} Data Berhasil</span>
                </div>

                <div class="grid grid-cols-1 sm:grid-cols-2 gap-2 text-xs pt-1">
                    @foreach(['kategori' => 'Kategori', 'brand' => 'Brand', 'kualitas' => 'Kualitas', 'satuan' => 'Satuan', 'rak' => 'Rak', 'tipe_hp' => 'Tipe HP'] as $k => $l)
                        @php
                            $r = $atributImportResult[$k] ?? ['sukses' => 0, 'update' => 0];
                            $tot = ($r['sukses'] ?? 0) + ($r['update'] ?? 0);
                        @endphp
                        <div class="flex items-center justify-between p-2.5 rounded-lg bg-up-bg-surface border border-up-border">
                            <span class="text-up-text-secondary">{{ $l }}</span>
                            <span class="font-bold font-mono text-up-text tabular-nums">
                                {{ $tot }} <span class="text-[11px] font-normal text-up-text-muted">({{ $r['sukses'] ?? 0 }} baru, {{ $r['update'] ?? 0 }} update)</span>
                            </span>
                        </div>
                    @endforeach
                </div>
            </div>

            <div class="flex flex-col sm:flex-row items-center justify-center gap-3 pt-2">
                <button type="button"
                        wire:click="batalImportAtribut"
                        class="w-full sm:w-auto min-h-[44px] px-5 py-2.5 rounded-xl bg-up-bg-muted hover:bg-up-bg-hover border border-up-border text-up-text font-semibold text-xs transition-colors cursor-pointer">
                    Import Atribut Lainnya
                </button>

                <button type="button"
                        wire:click="setTab('import')"
                        class="w-full sm:w-auto min-h-[44px] px-6 py-2.5 rounded-xl bg-up-primary hover:bg-up-primary/90 text-white font-bold text-xs transition-colors cursor-pointer inline-flex items-center justify-center gap-2">
                    <span>Lanjut ke Import Master Produk &rarr;</span>
                </button>
            </div>
        </div>
    @endif
</div>
