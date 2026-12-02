<div class="space-y-6 max-w-7xl mx-auto pb-12"
     @if($fotoStep === 'processing' || ($activeFotoImportLog && ($activeFotoImportLog['status'] ?? '') === 'proses')) wire:poll.1000ms="cekStatusFotoImport" @endif>
    {{-- Header --}}
    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4 border-b border-up-border pb-4">
        <div>
            <div class="flex items-center gap-2 text-xs text-up-text-muted">
                <a href="/app/wms" wire:navigate class="hover:text-up-primary transition-colors">WMS</a>
                <span>/</span>
                <span class="text-up-text-secondary">Import Foto Produk</span>
            </div>
            <h1 class="text-xl sm:text-2xl font-bold text-up-text mt-1">Import Foto Produk Massal</h1>
            <p class="text-xs text-up-text-secondary mt-0.5">
                Unggah foto produk dalam jumlah besar. Sistem mencocokkan nama berkas dengan SKU master produk, mengonversi ke WebP, dan membuat thumbnail kasir.
            </p>
        </div>
        <div class="flex items-center gap-2">
            <a href="/app/wms" wire:navigate
               class="w-full sm:w-auto min-h-[44px] px-4 py-2.5 rounded-xl bg-up-bg-muted hover:bg-up-bg-hover border border-up-border text-xs font-semibold text-up-text transition-colors inline-flex items-center justify-center gap-1.5">
                <svg class="w-4 h-4 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                    <path d="m12 19-7-7 7-7"/><path d="M19 12H5"/>
                </svg>
                <span>Kembali ke WMS</span>
            </a>
        </div>
    </div>

    @if($fotoStep === 'upload')
        <div class="grid grid-cols-1 lg:grid-cols-2 gap-6"
             x-data="{ isUploading: false, uploadProgress: 0 }"
             x-on:livewire-upload-start="isUploading = true; uploadProgress = 0"
             x-on:livewire-upload-finish="isUploading = false"
             x-on:livewire-upload-error="isUploading = false"
             x-on:livewire-upload-progress="uploadProgress = $event.detail.progress">
            {{-- Settings & Dropzone --}}
            <div class="p-5 sm:p-6 rounded-2xl bg-up-bg-surface border border-up-border space-y-5">
                <div class="flex items-center justify-between gap-2 border-b border-up-border pb-3">
                    <h2 class="text-sm font-bold text-up-text">Pengaturan &amp; Unggah Berkas</h2>
                    <span class="text-[11px] font-mono text-emerald-700 dark:text-up-mint font-semibold">WebP (1200px &amp; 250px)</span>
                </div>

                <div class="space-y-4">
                    <div>
                        <label class="block text-xs font-bold text-up-text-secondary mb-2">Sumber Foto:</label>
                        <div class="flex items-center gap-3 flex-wrap">
                            <label class="min-h-[40px] px-3 py-2 rounded-lg border border-up-border bg-up-bg-muted flex items-center gap-2 cursor-pointer">
                                <input type="radio" wire:model.live="fotoSourceType" value="files" class="text-up-primary">
                                <span class="text-xs font-medium text-up-text">File Foto (1 atau Banyak)</span>
                            </label>
                            <label class="min-h-[40px] px-3 py-2 rounded-lg border border-up-border bg-up-bg-muted flex items-center gap-2 cursor-pointer">
                                <input type="radio" wire:model.live="fotoSourceType" value="folder" class="text-up-primary">
                                <span class="text-xs font-medium text-up-text">Folder Sekaligus</span>
                            </label>
                            <label class="min-h-[40px] px-3 py-2 rounded-lg border border-up-border bg-up-bg-muted flex items-center gap-2 cursor-pointer">
                                <input type="radio" wire:model.live="fotoSourceType" value="zip" class="text-up-primary">
                                <span class="text-xs font-medium text-up-text">Berkas Arsip (.ZIP)</span>
                            </label>
                        </div>
                    </div>

                    <div>
                        <label class="block text-xs font-bold text-up-text-secondary mb-2">Mode Simpan Foto:</label>
                        <div class="grid grid-cols-1 sm:grid-cols-3 gap-2.5">
                            @foreach([
                                'append' => ['title' => 'Tambah (Append)', 'desc' => 'Tambahkan ke galeri foto produk'],
                                'replace' => ['title' => 'Ganti (Replace)', 'desc' => 'Timpa seluruh foto lama produk'],
                                'skip_existing' => ['title' => 'Lewati (Skip)', 'desc' => 'Lewati jika produk sudah punya foto'],
                            ] as $modeKey => $modeInfo)
                                <label class="relative min-h-[44px] p-3 rounded-xl border-2 cursor-pointer transition-colors {{ $fotoMode === $modeKey ? 'border-up-primary bg-up-primary/10' : 'border-up-border bg-up-bg-muted hover:border-up-primary/50' }}">
                                    <input type="radio" wire:model.live="fotoMode" value="{{ $modeKey }}" class="sr-only">
                                    <div class="text-left space-y-0.5">
                                        <div class="font-bold text-xs text-up-text flex items-center justify-between gap-1">
                                            <span>{{ $modeInfo['title'] }}</span>
                                            @if($fotoMode === $modeKey)
                                                <svg class="w-3.5 h-3.5 text-up-primary shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="3" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><polyline points="20 6 9 17 4 12"/></svg>
                                            @endif
                                        </div>
                                        <div class="text-[11px] text-up-text-secondary">{{ $modeInfo['desc'] }}</div>
                                    </div>
                                </label>
                            @endforeach
                        </div>
                    </div>
                </div>

                {{-- Dropzone --}}
                <div class="relative overflow-hidden p-6 rounded-2xl border-2 border-dashed {{ ($fotoUploads || $fotoZip) ? 'border-up-mint bg-up-mint/5' : 'border-up-border bg-up-bg-muted hover:border-up-primary' }} transition-colors text-center space-y-2 cursor-pointer">
                    @if($fotoSourceType === 'files')
                        <input type="file"
                               wire:model="fotoUploads"
                               accept=".jpg,.jpeg,.png,.webp,.gif,.bmp,image/*"
                               multiple
                               class="absolute inset-0 w-full h-full opacity-0 cursor-pointer z-10">
                    @elseif($fotoSourceType === 'folder')
                        <input type="file"
                               wire:model="fotoUploads"
                               accept=".jpg,.jpeg,.png,.webp,.gif,.bmp,image/*"
                               multiple
                               webkitdirectory
                               directory
                               class="absolute inset-0 w-full h-full opacity-0 cursor-pointer z-10">
                    @else
                        <input type="file"
                               wire:model="fotoZip"
                               accept=".zip,application/zip"
                               class="absolute inset-0 w-full h-full opacity-0 cursor-pointer z-10">
                    @endif

                    @if(in_array($fotoSourceType, ['files', 'folder']) && $fotoUploads)
                        <div class="w-11 h-11 rounded-xl bg-up-mint/15 text-emerald-700 dark:text-up-mint flex items-center justify-center mx-auto">
                            <svg class="w-6 h-6" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><polyline points="20 6 9 17 4 12"/></svg>
                        </div>
                        <div class="font-bold text-xs text-up-text">{{ count($fotoUploads) }} file dipilih</div>
                        <p class="text-[11px] text-up-text-secondary">Siap dievaluasi kecocokannya dengan SKU master produk.</p>
                    @elseif($fotoSourceType === 'zip' && $fotoZip)
                        <div class="w-11 h-11 rounded-xl bg-up-mint/15 text-emerald-700 dark:text-up-mint flex items-center justify-center mx-auto">
                            <svg class="w-6 h-6" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><polyline points="20 6 9 17 4 12"/></svg>
                        </div>
                        <div class="font-bold text-xs text-up-text">{{ $fotoZip->getClientOriginalName() }}</div>
                        <div class="text-[11px] text-up-text-secondary tabular-nums">{{ number_format($fotoZip->getSize() / 1024 / 1024, 1) }} MB</div>
                    @else
                        <div class="w-11 h-11 rounded-xl bg-up-primary/15 text-up-primary flex items-center justify-center mx-auto">
                            <svg class="w-6 h-6" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                <path d="M21 15v4a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-4"/><polyline points="17 8 12 3 7 8"/><line x1="12" x2="12" y1="3" y2="15"/>
                            </svg>
                        </div>
                        @if($fotoSourceType === 'files')
                            <div class="font-bold text-xs text-up-text">Pilih File Foto (Bebas 1 atau Banyak)</div>
                            <p class="text-[11px] text-up-text-secondary">Pilih 1 foto atau banyak foto sekaligus. Nama file dicocokkan ke SKU produk.</p>
                        @elseif($fotoSourceType === 'folder')
                            <div class="font-bold text-xs text-up-text">Pilih Seluruh Folder Foto</div>
                            <p class="text-[11px] text-up-text-secondary">Pilih satu folder berisi kumpulan foto produk dari PC / File Manager.</p>
                        @else
                            <div class="font-bold text-xs text-up-text">Pilih Berkas Arsip (.ZIP)</div>
                            <p class="text-[11px] text-up-text-secondary">Sistem mengekstrak isi arsip .ZIP dan menyaring berkas foto yang cocok dengan SKU.</p>
                        @endif
                    @endif
                </div>

                <div x-show="isUploading" x-cloak class="space-y-1.5 p-3 rounded-xl bg-up-primary/10 border border-up-primary/25">
                    <div class="flex items-center justify-between text-xs font-mono">
                        <span class="text-up-primary font-bold flex items-center gap-1.5">
                            <svg class="w-3.5 h-3.5 animate-spin shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true">
                                <path d="M21 12a9 9 0 1 1-6.219-8.56"/>
                            </svg>
                            <span class="font-sans">Mengunggah berkas ke server...</span>
                        </span>
                        <span class="font-bold text-up-primary tabular-nums" x-text="`${uploadProgress}%`"></span>
                    </div>
                    <div class="w-full h-2 rounded-full bg-up-bg-surface overflow-hidden">
                        <div class="h-full bg-up-primary rounded-full transition-colors duration-200" :style="`width: ${uploadProgress}%`"></div>
                    </div>
                </div>

                @error('fotoUploads')
                    <div class="p-3 rounded-xl bg-up-red/10 border border-up-red/30 text-xs text-up-red font-semibold">{{ $message }}</div>
                @enderror
                @error('fotoZip')
                    <div class="p-3 rounded-xl bg-up-red/10 border border-up-red/30 text-xs text-up-red font-semibold">{{ $message }}</div>
                @enderror

                <div class="flex flex-col sm:flex-row items-stretch sm:items-center gap-2">
                    <button type="button"
                            wire:click="autoImportFoto"
                            wire:loading.attr="disabled"
                            class="flex-1 min-h-[44px] py-2.5 px-4 rounded-xl bg-up-primary hover:bg-up-primary/90 text-white font-bold text-xs transition-colors inline-flex items-center justify-center gap-2 cursor-pointer disabled:opacity-50">
                        <span wire:loading.remove wire:target="autoImportFoto">Auto Import Langsung</span>
                        <span wire:loading wire:target="autoImportFoto">Mengevaluasi &amp; Memproses...</span>
                    </button>
                    <button type="button"
                            wire:click="scanUploadedFoto"
                            wire:loading.attr="disabled"
                            class="min-h-[44px] py-2.5 px-4 rounded-xl bg-up-bg-muted hover:bg-up-bg-hover border border-up-border text-up-text font-bold text-xs transition-colors inline-flex items-center justify-center gap-1.5 cursor-pointer disabled:opacity-50"
                            title="Preview hasil pencocokan SKU sebelum simpan">
                        <span wire:loading.remove wire:target="scanUploadedFoto">Preview &amp; Filter &rarr;</span>
                        <span wire:loading wire:target="scanUploadedFoto">Memindai...</span>
                    </button>
                </div>
            </div>

            {{-- Rules & Info --}}
            <div class="p-5 sm:p-6 rounded-2xl bg-up-bg-surface border border-up-border space-y-4">
                <h3 class="text-sm font-bold text-up-text">Aturan Penamaan &amp; Alur Kompresi</h3>

                <div class="space-y-3 text-xs text-up-text-secondary leading-relaxed">
                    <div class="p-3.5 rounded-xl bg-up-bg-muted border border-up-border space-y-2">
                        <div class="font-bold text-up-text">Format Nama File yang Dikenali Otomatis:</div>
                        <ul class="space-y-1 font-mono text-[11px] text-up-text">
                            <li>&bull; <strong class="text-up-primary">[SKU].jpg</strong> (Otomatis Foto Utama / Cover)</li>
                            <li>&bull; <strong class="text-up-primary">[SKU]_1.png</strong>, <strong class="text-up-primary">[SKU]_2.png</strong> (Galeri Foto)</li>
                            <li>&bull; <strong class="text-up-primary">[SKU]-1.jpeg</strong>, <strong class="text-up-primary">[SKU]-main.jpg</strong></li>
                            <li>&bull; <strong class="text-up-primary">[SKU] (1).webp</strong>, <strong class="text-up-primary">[SKU]/depan.jpg</strong></li>
                        </ul>
                    </div>

                    <div class="p-3.5 rounded-xl bg-up-mint/10 border border-up-mint/30 space-y-1">
                        <div class="font-bold text-emerald-700 dark:text-up-mint">Kompresi WebP &amp; Dual Thumbnail:</div>
                        <p class="text-xs text-up-text-secondary">
                            Setiap gambar diproses otomatis menjadi WebP resolusi penuh (maks. 1200x1200px) dan thumbnail mikro (250x250px) untuk kecepatan kasir POS &amp; katalog online.
                        </p>
                    </div>

                    <div class="p-3.5 rounded-xl bg-up-amber/10 border border-up-amber/30 space-y-1">
                        <div class="font-bold text-amber-800 dark:text-up-amber">Keamanan &amp; Laporan File Dilewati:</div>
                        <p class="text-xs text-up-text-secondary">
                            Berkas dengan nama yang tidak cocok SKU dilewati aman dan dapat diunduh laporannya dalam format Excel/CSV untuk perbaikan nama.
                        </p>
                    </div>
                </div>
            </div>
        </div>

    @elseif($fotoStep === 'preview')
        @include('modules.wms.livewire.partials.import.foto-preview')
    @elseif($fotoStep === 'processing' || $fotoStep === 'completed')
        @include('modules.wms.livewire.partials.import.foto-status-and-report', ['allowStopProcessing' => true])
    @endif
</div>
