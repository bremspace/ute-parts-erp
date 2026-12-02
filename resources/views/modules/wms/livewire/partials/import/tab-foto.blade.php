@if($fotoStep === 'upload')
    <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
        {{-- Left: Upload Box & Pre-Flight Sorter --}}
        <div class="lg:col-span-2 p-5 sm:p-6 rounded-2xl bg-up-bg-surface border border-up-border space-y-6">
            <div class="flex flex-wrap items-center justify-between gap-2 border-b border-up-border pb-3">
                <h2 class="font-bold text-sm text-up-text">1. Pilih Sumber Foto &amp; Opsi Penggabungan</h2>
                <span class="text-[11px] font-mono text-up-text-muted">WebP Auto-Compress (1200px &amp; 250px)</span>
            </div>

            {{-- Metode Pengunggahan --}}
            <div class="space-y-2">
                <label class="text-xs font-bold text-up-text-secondary">Metode Pengunggahan:</label>
                <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                    <label class="p-3.5 rounded-xl border cursor-pointer transition-colors flex items-start gap-3 {{ $fotoSourceType === 'files' ? 'bg-up-primary/10 border-up-primary' : 'bg-up-bg-muted border-up-border hover:bg-up-bg-hover' }}">
                        <input type="radio" wire:model.live="fotoSourceType" value="files" class="mt-0.5 text-up-primary">
                        <div class="space-y-0.5">
                            <div class="font-bold text-xs text-up-text flex items-center gap-1.5 flex-wrap">
                                <span>Folder Lokal / Multi-File</span>
                                @if($fotoSourceType === 'files')
                                    <span class="px-1.5 py-0.5 rounded text-[11px] bg-up-primary text-white font-semibold">Aktif</span>
                                @endif
                            </div>
                            <div class="text-[11px] text-up-text-secondary">Pilih satu folder langsung dari PC atau seleksi puluhan foto</div>
                        </div>
                    </label>
                    <label class="p-3.5 rounded-xl border cursor-pointer transition-colors flex items-start gap-3 {{ $fotoSourceType === 'zip' ? 'bg-up-primary/10 border-up-primary' : 'bg-up-bg-muted border-up-border hover:bg-up-bg-hover' }}">
                        <input type="radio" wire:model.live="fotoSourceType" value="zip" class="mt-0.5 text-up-primary">
                        <div class="space-y-0.5">
                            <div class="font-bold text-xs text-up-text flex items-center gap-1.5 flex-wrap">
                                <span>Berkas Arsip (.ZIP)</span>
                                @if($fotoSourceType === 'zip')
                                    <span class="px-1.5 py-0.5 rounded text-[11px] bg-up-primary text-white font-semibold">Aktif</span>
                                @endif
                            </div>
                            <div class="text-[11px] text-up-text-secondary">Unggah satu file .zip (diekstrak otomatis)</div>
                        </div>
                    </label>
                </div>
            </div>

            {{-- Strategi Foto Eksisting --}}
            <div class="space-y-2">
                <div class="flex flex-wrap items-center justify-between gap-1">
                    <label class="text-xs font-bold text-up-text-secondary">Strategi Terhadap Foto Produk Eksisting:</label>
                    <span class="text-[11px] text-up-text-muted">Tindakan jika produk sudah memiliki foto</span>
                </div>
                <div class="grid grid-cols-1 sm:grid-cols-3 gap-3">
                    @foreach([
                        'append' => ['title' => 'Tambahkan (Append)', 'desc' => 'Tambahkan ke galeri produk (multi-foto POS & Marketplace)'],
                        'replace' => ['title' => 'Ganti Total (Replace)', 'desc' => 'Hapus foto lama dan gantikan sepenuhnya dengan foto baru'],
                        'skip_existing' => ['title' => 'Hanya Jika Kosong', 'desc' => 'Lewati jika produk di sistem sudah memiliki foto'],
                    ] as $mKey => $mMeta)
                        <label class="p-3 rounded-xl border cursor-pointer transition-colors flex items-start gap-2.5 {{ $fotoMode === $mKey ? 'bg-up-primary/10 border-up-primary' : 'bg-up-bg-muted border-up-border hover:bg-up-bg-hover' }}">
                            <input type="radio" wire:model.live="fotoMode" value="{{ $mKey }}" class="mt-0.5 text-up-primary">
                            <div class="space-y-0.5">
                                <div class="font-bold text-xs text-up-text flex items-center gap-1 flex-wrap">
                                    <span>{{ $mMeta['title'] }}</span>
                                    @if($fotoMode === $mKey)
                                        <span class="px-1.5 py-0.5 rounded text-[11px] bg-up-primary text-white font-semibold">Dipilih</span>
                                    @endif
                                </div>
                                <div class="text-[11px] text-up-text-secondary leading-snug">{{ $mMeta['desc'] }}</div>
                            </div>
                        </label>
                    @endforeach
                </div>
            </div>

            {{-- Pre-Flight Sorter Dropzone (Alpine bulkFotoUploader) --}}
            <div x-data="bulkFotoUploader($wire)"
                 wire:key="bulk-uploader-files-dropzone-panel"
                 class="space-y-4">
                <div class="flex flex-wrap items-center justify-between gap-2">
                    <label class="text-xs font-bold text-up-text-secondary">Pilih Berkas Foto Produk (HP / Tablet / Laptop):</label>
                    <span class="text-[11px] text-up-text-muted">Sortasi otomatis SKU sebelum diunggah</span>
                </div>

                <div x-show="!isUploading && !isPreChecking">
                    @if($fotoSourceType === 'files')
                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                            <div class="relative overflow-hidden p-5 rounded-xl border-2 border-dashed border-up-primary/60 hover:border-up-primary bg-up-primary/5 transition-colors text-center space-y-2 cursor-pointer">
                                <input type="file"
                                       @change="onFilesSelected($event)"
                                       multiple
                                       webkitdirectory
                                       directory
                                       class="absolute inset-0 w-full h-full opacity-0 cursor-pointer z-20">
                                <div class="w-10 h-10 rounded-xl bg-up-primary/15 text-up-primary flex items-center justify-center mx-auto">
                                    <svg class="w-5 h-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                        <path d="M20 20a2 2 0 0 0 2-2V8a2 2 0 0 0-2-2h-7.9a2 2 0 0 1-1.69-.9L9.6 3.9A2 2 0 0 0 7.93 3H4a2 2 0 0 0-2 2v13a2 2 0 0 0 2 2Z"/>
                                    </svg>
                                </div>
                                <div class="font-bold text-xs text-up-text flex items-center justify-center gap-1.5 flex-wrap">
                                    <span>Buka File Manager / Folder</span>
                                    <span class="px-1.5 py-0.5 rounded text-[11px] bg-up-mint/15 text-emerald-700 dark:text-up-mint font-semibold">Rekomendasi HP</span>
                                </div>
                                <p class="text-[11px] text-up-text-secondary">Menjaga nama file asli sesuai SKU produk (tidak di-rename galeri).</p>
                                <div class="inline-flex min-h-[38px] items-center gap-1.5 px-4 py-1.5 rounded-lg bg-up-primary text-white font-bold text-xs pointer-events-none">
                                    Pilih Folder / File Manager
                                </div>
                            </div>

                            <div class="relative overflow-hidden p-5 rounded-xl border-2 border-dashed border-up-border hover:border-up-primary bg-up-bg-muted transition-colors text-center space-y-2 cursor-pointer">
                                <input type="file"
                                       @change="onFilesSelected($event)"
                                       multiple
                                       class="absolute inset-0 w-full h-full opacity-0 cursor-pointer z-20">
                                <div class="w-10 h-10 rounded-xl bg-up-bg-surface border border-up-border text-up-text-secondary flex items-center justify-center mx-auto">
                                    <svg class="w-5 h-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                        <rect width="18" height="18" x="3" y="3" rx="2" ry="2"/><circle cx="9" cy="9" r="2"/><path d="m21 15-3.086-3.086a2 2 0 0 0-2.828 0L6 21"/>
                                    </svg>
                                </div>
                                <div class="font-bold text-xs text-up-text">Pilih Multi-File Bebas</div>
                                <p class="text-[11px] text-up-text-secondary">Pilih berkas satu per satu atau sekaligus tanpa pembatasan media.</p>
                                <div class="inline-flex min-h-[38px] items-center gap-1.5 px-4 py-1.5 rounded-lg bg-up-bg-surface border border-up-border text-up-text font-bold text-xs pointer-events-none">
                                    Pilih Berkas File
                                </div>
                            </div>
                        </div>
                    @else
                        <div class="relative overflow-hidden p-6 rounded-xl border-2 border-dashed border-up-border hover:border-up-primary bg-up-bg-muted transition-colors text-center space-y-2 cursor-pointer">
                            <input type="file"
                                   @change="onZipSelected($event)"
                                   accept=".zip,application/zip"
                                   class="absolute inset-0 w-full h-full opacity-0 cursor-pointer z-20">
                            <div class="w-10 h-10 rounded-xl bg-up-primary/15 text-up-primary flex items-center justify-center mx-auto">
                                <svg class="w-5 h-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                    <path d="M21 15v4a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-4"/><polyline points="17 8 12 3 7 8"/><line x1="12" x2="12" y1="3" y2="15"/>
                                </svg>
                            </div>
                            <div class="font-bold text-xs text-up-text">Pilih Berkas Arsip (.ZIP)</div>
                            <p class="text-[11px] text-up-text-secondary">Membaca isi ZIP di browser &amp; hanya mengunggah foto yang cocok SKU produk</p>
                            <div class="inline-flex min-h-[38px] items-center gap-1.5 px-4 py-1.5 rounded-lg bg-up-primary text-white font-bold text-xs pointer-events-none">
                                Pilih Berkas .ZIP
                            </div>
                        </div>
                    @endif
                </div>

                <div x-show="rawFilesList.length === 0 && !isUploading && !isPreChecking" class="p-3.5 rounded-xl bg-up-bg-muted border border-up-border text-xs text-up-text-secondary leading-relaxed">
                    <span class="font-bold text-up-text">Sortasi Otomatis Sebelum Upload (Pre-Flight Filter):</span>
                    Sistem memindai nama berkas terlebih dahulu agar hanya foto yang cocok SKU yang diunggah ke server.
                </div>

                <div x-show="isPreChecking" x-cloak class="p-5 rounded-xl bg-up-primary/10 border border-up-primary/30 text-center space-y-2">
                    <svg class="w-5 h-5 animate-spin text-up-primary mx-auto" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true">
                        <path d="M21 12a9 9 0 1 1-6.219-8.56"/>
                    </svg>
                    <div class="font-bold text-xs text-up-text" x-text="statusText"></div>
                    <p class="text-[11px] text-up-text-secondary">Mencocokkan nama berkas terhadap SKU katalog produk di database...</p>
                </div>

                <div x-show="preCheckDone && !isUploading && !isPreChecking" x-cloak class="p-4 rounded-xl bg-up-bg-muted border border-up-border space-y-4">
                    <div class="flex flex-wrap items-center justify-between gap-2 border-b border-up-border pb-3">
                        <div>
                            <h3 class="font-bold text-xs text-up-text flex items-center gap-2 flex-wrap">
                                <span>Hasil Sortasi SKU:</span>
                                <span class="text-up-text-secondary font-normal" x-text="sourceName"></span>
                            </h3>
                            <p class="text-[11px] text-up-text-secondary mt-0.5">
                                Total <strong class="text-up-text tabular-nums" x-text="totalScanned"></strong> foto terdeteksi. Hanya foto berstatus cocok yang diunggah.
                            </p>
                        </div>
                        <button type="button" @click="resetUploader()" class="min-h-[36px] px-2.5 py-1 text-xs text-up-text-secondary hover:text-up-red underline cursor-pointer">
                            Ganti Berkas / Reset
                        </button>
                    </div>

                    <div class="grid grid-cols-2 sm:grid-cols-3 gap-3">
                        <div class="p-3 rounded-xl bg-up-mint/10 border border-up-mint/30 space-y-0.5">
                            <div class="text-[11px] text-emerald-700 dark:text-up-mint font-bold uppercase">Foto Cocok</div>
                            <div class="text-lg font-bold text-emerald-700 dark:text-up-mint tabular-nums" x-text="matchedCount"></div>
                            <div class="text-[11px] text-up-text-secondary">
                                <span x-show="$wire.fotoMode === 'append'">Di-append ke galeri</span>
                                <span x-show="$wire.fotoMode === 'replace'">Gantikan foto lama</span>
                                <span x-show="$wire.fotoMode === 'skip_existing'">Produk tanpa foto</span>
                            </div>
                        </div>
                        <div class="p-3 rounded-xl bg-up-amber/10 border border-up-amber/30 space-y-0.5">
                            <div class="text-[11px] text-amber-700 dark:text-up-amber font-bold uppercase">Dilewati</div>
                            <div class="text-lg font-bold text-amber-700 dark:text-up-amber tabular-nums" x-text="skippedCount"></div>
                            <div class="text-[11px] text-up-text-secondary">Tidak diunggah</div>
                        </div>
                        <div class="col-span-2 sm:col-span-1 p-3 rounded-xl bg-up-bg-surface border border-up-border space-y-0.5">
                            <div class="text-[11px] text-up-text-muted font-bold uppercase">Efisiensi Bandwidth</div>
                            <div class="text-lg font-bold text-up-primary tabular-nums" x-text="Math.round((matchedCount / (totalScanned || 1)) * 100) + '%'"></div>
                            <div class="text-[11px] text-up-text-secondary">Hanya berkas valid</div>
                        </div>
                    </div>

                    <div class="space-y-2">
                        <button type="button" @click="showDetail = !showDetail" class="min-h-[36px] text-xs text-up-primary hover:underline font-bold flex items-center gap-1 cursor-pointer">
                            <span x-text="showDetail ? 'Sembunyikan Rincian File' : 'Lihat Rincian File Cocok & Dilewati'"></span>
                        </button>

                        <div x-show="showDetail" x-cloak class="max-h-52 overflow-y-auto rounded-xl border border-up-border bg-up-bg-surface p-2 space-y-1 text-xs">
                            <template x-for="item in matchedList.slice(0, 50)" :key="item.filename">
                                <div class="flex items-center justify-between p-1.5 rounded-lg bg-up-mint/10 border border-up-mint/25 gap-2">
                                    <span class="font-mono text-up-text truncate" x-text="item.filename"></span>
                                    <div class="flex items-center gap-2 shrink-0">
                                        <span class="px-1.5 py-0.5 rounded text-[11px] bg-up-mint/20 text-emerald-700 dark:text-up-mint font-bold" x-text="'SKU: ' + item.sku"></span>
                                        <span x-show="item.has_existing" class="text-[11px] text-up-text-muted">(ada foto lama)</span>
                                    </div>
                                </div>
                            </template>
                            <template x-for="item in skippedList.slice(0, 50)" :key="item.filename">
                                <div class="flex items-center justify-between p-1.5 rounded-lg bg-up-amber/10 border border-up-amber/25 gap-2">
                                    <span class="font-mono text-up-text-secondary truncate" x-text="item.filename"></span>
                                    <span class="text-[11px] text-amber-700 dark:text-up-amber font-semibold shrink-0" x-text="item.reason"></span>
                                </div>
                            </template>
                        </div>
                    </div>

                    <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3 pt-2 border-t border-up-border">
                        <div class="text-xs text-up-text-secondary">
                            Unggah dalam batch 5 file per chunk. Server memproses kompresi WebP di background queue.
                        </div>
                        <button type="button"
                                @click="startFilteredUpload()"
                                :disabled="matchedCount === 0"
                                class="w-full sm:w-auto min-h-[44px] px-6 py-2.5 rounded-xl bg-up-primary hover:bg-up-primary/90 text-white font-bold text-xs transition-colors inline-flex items-center justify-center gap-2 cursor-pointer disabled:opacity-50 disabled:cursor-not-allowed">
                            <span>Mulai Upload (<span class="tabular-nums" x-text="matchedCount"></span> Foto Valid)</span>
                        </button>
                    </div>
                </div>

                <div x-show="isUploading" x-cloak class="p-4 rounded-xl bg-up-bg-muted border border-up-border space-y-3">
                    <div class="flex items-center justify-between text-xs font-bold text-up-text">
                        <div class="flex items-center gap-2">
                            <svg class="w-4 h-4 animate-spin text-up-primary shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true">
                                <path d="M21 12a9 9 0 1 1-6.219-8.56"/>
                            </svg>
                            <span x-text="statusText"></span>
                        </div>
                        <div class="tabular-nums font-mono text-up-primary" x-text="percent + '%'"></div>
                    </div>

                    <div class="w-full bg-up-bg-surface border border-up-border rounded-full h-2.5 overflow-hidden">
                        <div class="bg-up-primary h-2.5 rounded-full transition-colors duration-300" :style="'width: ' + percent + '%'"></div>
                    </div>

                    <div class="flex items-center justify-between text-xs text-up-text-secondary pt-1">
                        <div>
                            Terunggah: <strong class="text-up-text tabular-nums" x-text="uploadedFiles.toLocaleString('id-ID') + ' / ' + matchedCount.toLocaleString('id-ID')"></strong> foto valid
                        </div>
                        <button type="button" @click="cancelUpload()" class="text-up-red hover:underline font-bold cursor-pointer">
                            Batalkan
                        </button>
                    </div>
                </div>
            </div>
        </div>

        {{-- Right: Rules Box --}}
        <div class="p-5 sm:p-6 rounded-2xl bg-up-bg-surface border border-up-border space-y-4">
            <h3 class="font-bold text-sm text-up-text">Aturan Penamaan &amp; Kompresi</h3>

            <div class="space-y-3 text-xs text-up-text-secondary leading-relaxed">
                <div class="p-3.5 rounded-xl bg-up-bg-muted border border-up-border space-y-1.5">
                    <div class="font-bold text-up-text">Format Nama File yang Dikenali:</div>
                    <ul class="space-y-1 font-mono text-[11px] text-up-text">
                        <li>&bull; <strong class="text-up-primary">[SKU].jpg</strong> (Foto Utama)</li>
                        <li>&bull; <strong class="text-up-primary">[SKU]_1.png</strong>, <strong class="text-up-primary">[SKU]_2.png</strong> (Galeri)</li>
                        <li>&bull; <strong class="text-up-primary">[SKU]-1.jpeg</strong>, <strong class="text-up-primary">[SKU]-2.jpeg</strong></li>
                        <li>&bull; <strong class="text-up-primary">[SKU] (1).webp</strong>, <strong class="text-up-primary">[SKU]-main.jpg</strong></li>
                        <li>&bull; <strong class="text-up-primary">[SKU]/depan.jpg</strong> (Nama Subfolder)</li>
                    </ul>
                </div>

                <div class="p-3.5 rounded-xl bg-up-mint/10 border border-up-mint/30 space-y-1">
                    <div class="font-bold text-emerald-700 dark:text-up-mint">Kompresi WebP Otomatis:</div>
                    <p class="text-xs text-up-text-secondary">
                        Semua gambar dikonversi ke format WebP (Full max 1200x1200px @ 82% &amp; Thumbnail 250x250px @ 75%) untuk mempercepat loading kasir POS &amp; marketplace.
                    </p>
                </div>

                <div class="p-3.5 rounded-xl bg-up-amber/10 border border-up-amber/30 space-y-1">
                    <div class="font-bold text-amber-800 dark:text-up-amber">Jika SKU Tidak Ditemukan:</div>
                    <p class="text-xs text-up-text-secondary">
                        File dilewati secara aman tanpa membatalkan proses. Daftar file yang dilewati dapat diunduh dalam format Excel (.xlsx).
                    </p>
                </div>
            </div>
        </div>
    </div>

@elseif($fotoStep === 'preview')
    @include('modules.wms.livewire.partials.import.foto-preview')
@elseif($fotoStep === 'processing' || $fotoStep === 'completed')
    @include('modules.wms.livewire.partials.import.foto-status-and-report', ['allowStopProcessing' => false])
@endif
