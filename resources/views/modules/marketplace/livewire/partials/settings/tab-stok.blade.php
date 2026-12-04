<div class="grid grid-cols-1 lg:grid-cols-12 gap-6">
    <div class="lg:col-span-8 space-y-6">
        {{-- Kebijakan Tampilan Stok --}}
        <x-ui.card class="p-5 sm:p-6 space-y-5">
            <div>
                <h2 class="text-sm font-semibold text-up-text">Kebijakan Privasi &amp; Tampilan Stok Konsumen</h2>
                <p class="text-xs text-up-text-secondary">Atur cara ketersediaan stok disajikan ke pengunjung toko publik.</p>
            </div>

            <div class="space-y-3">
                <label class="flex items-start gap-3 p-3.5 min-h-[44px] rounded-xl border cursor-pointer transition-[transform,background-color,border-color] duration-150 active:scale-[0.98] {{ $stockForm['stock_display_mode'] === 'threshold_only' ? 'bg-up-primary/10 border-up-primary text-up-text' : 'bg-up-bg-muted border-up-border text-up-text-secondary hover:border-up-border-strong' }}">
                    <input type="radio" wire:model.live="stockForm.stock_display_mode" value="threshold_only" class="mt-0.5 text-up-primary focus:ring-0">
                    <div>
                        <div class="text-xs font-semibold text-up-text">Batas Kritis / Urgensi (Rekomendasi)</div>
                        <div class="text-[11px] text-up-text-secondary">
                            Jika stok di atas batas: tampilkan <span class="text-up-mint font-semibold">"Stok Tersedia"</span>. Jika stok &le; ambang batas: tampilkan <span class="text-up-amber font-semibold">"Sisa X pcs (Segera Habis)"</span> untuk dorong konversi beli.
                        </div>
                    </div>
                </label>

                <label class="flex items-start gap-3 p-3.5 min-h-[44px] rounded-xl border cursor-pointer transition-[transform,background-color,border-color] duration-150 active:scale-[0.98] {{ $stockForm['stock_display_mode'] === 'badge_only' ? 'bg-up-primary/10 border-up-primary text-up-text' : 'bg-up-bg-muted border-up-border text-up-text-secondary hover:border-up-border-strong' }}">
                    <input type="radio" wire:model.live="stockForm.stock_display_mode" value="badge_only" class="mt-0.5 text-up-primary focus:ring-0">
                    <div>
                        <div class="text-xs font-semibold text-up-text">Status Badge Saja (Privasi Total)</div>
                        <div class="text-[11px] text-up-text-secondary">
                            Hanya menampilkan <span class="text-up-mint font-semibold">"Tersedia"</span> atau <span class="text-up-red font-semibold">"Habis"</span> tanpa membocorkan angka riil inventaris kepada kompetitor.
                        </div>
                    </div>
                </label>

                <label class="flex items-start gap-3 p-3.5 min-h-[44px] rounded-xl border cursor-pointer transition-[transform,background-color,border-color] duration-150 active:scale-[0.98] {{ $stockForm['stock_display_mode'] === 'exact_number' ? 'bg-up-primary/10 border-up-primary text-up-text' : 'bg-up-bg-muted border-up-border text-up-text-secondary hover:border-up-border-strong' }}">
                    <input type="radio" wire:model.live="stockForm.stock_display_mode" value="exact_number" class="mt-0.5 text-up-primary focus:ring-0">
                    <div>
                        <div class="text-xs font-semibold text-up-text">Nominal Persis (Transparansi Penuh)</div>
                        <div class="text-[11px] text-up-text-secondary">
                            Selalu menampilkan jumlah pasti fisik inventaris (contoh: <span class="text-up-text font-mono font-semibold">"Stok: 142 pcs"</span>).
                        </div>
                    </div>
                </label>
            </div>

            {{-- Default Product Photo --}}
            <div class="pt-3 border-t border-up-border space-y-3">
                <div class="flex items-center justify-between gap-4">
                    <div>
                        <div class="text-xs font-semibold text-up-text">Foto Default Produk</div>
                        <div class="text-[11px] text-up-text-secondary">Jika aktif, produk tanpa foto memakai foto default di katalog &amp; suggestion.</div>
                    </div>
                    <div class="flex items-center gap-3 shrink-0">
                        <span class="text-[11px] font-semibold min-w-[56px] text-right {{ $stockForm['default_product_photo'] ? 'text-up-primary' : 'text-up-text-muted' }}">
                            {{ $stockForm['default_product_photo'] ? 'Aktif' : 'Nonaktif' }}
                        </span>
                        <label class="relative inline-flex items-center cursor-pointer min-h-[44px]">
                            <input type="checkbox" wire:model.live="stockForm.default_product_photo" class="sr-only peer">
                            <div class="w-11 h-6 bg-up-bg-muted border border-up-border peer-focus:outline-none rounded-full peer peer-checked:after:translate-x-full peer-checked:after:border-white after:content-[''] after:absolute after:top-[12px] after:left-[2px] after:bg-white after:border-slate-300 after:border after:rounded-full after:h-5 after:w-5 after:transition-transform peer-checked:bg-up-primary peer-checked:border-up-primary"></div>
                        </label>
                    </div>
                </div>

                @if($stockForm['default_product_photo'])
                    <div class="grid grid-cols-1 sm:grid-cols-12 gap-3 items-center p-3 rounded-xl bg-up-bg-muted border border-up-border">
                        <div class="sm:col-span-3">
                            <div class="w-full h-20 rounded-xl bg-up-bg-surface border border-up-border overflow-hidden flex items-center justify-center">
                                @if($uploadDefaultProductPhoto)
                                    <img src="{{ $uploadDefaultProductPhoto->temporaryUrl() }}" alt="Preview foto default" class="w-full h-full object-contain">
                                @elseif($stockForm['default_product_photo_url'])
                                    <img src="{{ $stockForm['default_product_photo_url'] }}" alt="Foto default" class="w-full h-full object-contain">
                                @else
                                    <img src="/images/default-product.svg" alt="Foto bawaan" class="w-full h-full object-contain">
                                @endif
                            </div>
                        </div>
                        <div class="sm:col-span-9 space-y-2">
                            <input
                                type="file"
                                wire:model="uploadDefaultProductPhoto"
                                accept="image/*"
                                class="w-full text-xs text-up-text-secondary file:mr-3 file:py-2 file:px-3.5 file:rounded-xl file:border-0 file:text-xs file:font-semibold file:bg-up-primary/10 file:text-up-primary hover:file:bg-up-primary/20 cursor-pointer min-h-[44px]"
                            >
                            <div class="flex items-center justify-between gap-2">
                                <p class="text-[11px] text-up-text-muted">Kosongkan untuk memakai foto bawaan. Simpan untuk mengaktifkan upload.</p>
                                @if($stockForm['default_product_photo_url'])
                                    <button type="button" wire:click="removeDefaultProductPhoto" class="text-[11px] font-semibold text-up-red hover:underline cursor-pointer min-h-[36px]">Pakai bawaan</button>
                                @endif
                            </div>
                        </div>
                    </div>
                @endif
            </div>

            <div class="pt-3 border-t border-up-border flex items-center justify-between gap-4">
                <div>
                    <div class="text-xs font-semibold text-up-text">Sembunyikan Produk Kosong</div>
                    <div class="text-[11px] text-up-text-secondary">Jika aktif, produk dengan stok 0 tidak ditampilkan di katalog toko publik.</div>
                </div>
                <div class="flex items-center gap-3 shrink-0">
                    <span class="text-[11px] font-semibold min-w-[56px] text-right {{ $stockForm['hide_out_of_stock'] ? 'text-up-primary' : 'text-up-text-muted' }}">
                        {{ $stockForm['hide_out_of_stock'] ? 'Aktif' : 'Nonaktif' }}
                    </span>
                    <label class="relative inline-flex items-center cursor-pointer min-h-[44px]">
                        <input type="checkbox" wire:model.live="stockForm.hide_out_of_stock" class="sr-only peer">
                        <div class="w-11 h-6 bg-up-bg-muted border border-up-border peer-focus:outline-none rounded-full peer peer-checked:after:translate-x-full peer-checked:after:border-white after:content-[''] after:absolute after:top-[12px] after:left-[2px] after:bg-white after:border-slate-300 after:border after:rounded-full after:h-5 after:w-5 after:transition-transform peer-checked:bg-up-primary peer-checked:border-up-primary"></div>
                    </label>
                </div>
            </div>

            @if ($stockForm['stock_display_mode'] === 'threshold_only')
                <div class="pt-3 border-t border-up-border flex items-center justify-between gap-3">
                    <div>
                        <div class="text-xs font-semibold text-up-text">Ambang Batas Peringatan Stok Kritis</div>
                        <div class="text-[11px] text-up-text-secondary">Nilai minimum sebelum label "Sisa X pcs" ditampilkan.</div>
                    </div>
                    <div class="w-32">
                        <input
                            type="number"
                            min="1"
                            max="50"
                            wire:model.live="stockForm.stock_threshold_limit"
                            class="w-full px-3 py-2 min-h-[44px] rounded-lg bg-up-bg-muted border border-up-border text-up-text text-base sm:text-xs font-mono text-center tabular-nums focus:outline-none focus:border-up-primary"
                        >
                    </div>
                </div>
            @endif
        </x-ui.card>

        {{-- Opsi Detail & Katalog --}}
        <x-ui.card class="p-5 sm:p-6 space-y-4">
            <h2 class="text-sm font-semibold text-up-text">Opsi Tampilan Detail &amp; Katalog</h2>

            <div class="space-y-3">
                <label class="flex items-center justify-between gap-3 p-3.5 min-h-[44px] rounded-xl bg-up-bg-muted border border-up-border cursor-pointer">
                    <div>
                        <div class="text-xs font-semibold text-up-text">Rincian Ketersediaan Stok per Cabang</div>
                        <div class="text-[11px] text-up-text-secondary">Tampilkan breakdown stok di tiap toko cabang pada halaman detail produk</div>
                    </div>
                    <input type="checkbox" wire:model.live="stockForm.show_branch_breakdown" class="rounded border-up-border text-up-primary focus:ring-0 shrink-0">
                </label>

                <label class="flex items-center justify-between gap-3 p-3.5 min-h-[44px] rounded-xl bg-up-bg-muted border border-up-border cursor-pointer">
                    <div>
                        <div class="text-xs font-semibold text-up-text">Indikator Unit Terjual</div>
                        <div class="text-[11px] text-up-text-secondary">Tampilkan counter popularitas produk (contoh: "Terjual 50+")</div>
                    </div>
                    <input type="checkbox" wire:model.live="stockForm.show_sold_counter" class="rounded border-up-border text-up-primary focus:ring-0 shrink-0">
                </label>

                <label class="flex items-center justify-between gap-3 p-3.5 min-h-[44px] rounded-xl bg-up-bg-muted border border-up-border cursor-pointer">
                    <div>
                        <div class="text-xs font-semibold text-up-text">Lazy Load Gambar Katalog</div>
                        <div class="text-[11px] text-up-text-secondary">Gambar dimuat saat mendekati layar. Matikan jika ingin semua gambar langsung dimuat.</div>
                    </div>
                    <input type="checkbox" wire:model.live="stockForm.catalog_lazy_load" class="rounded border-up-border text-up-primary focus:ring-0 shrink-0">
                </label>

                <label class="flex items-center justify-between gap-3 p-3.5 min-h-[44px] rounded-xl bg-up-bg-muted border border-up-border cursor-pointer">
                    <div>
                        <div class="text-xs font-semibold text-up-text">Infinite Scroll Katalog</div>
                        <div class="text-[11px] text-up-text-secondary">Muat otomatis produk berikutnya saat pengunjung menggulir ke bawah.</div>
                    </div>
                    <input type="checkbox" wire:model.live="stockForm.catalog_infinite_scroll" class="rounded border-up-border text-up-primary focus:ring-0 shrink-0">
                </label>

                <label class="flex items-center justify-between gap-3 p-3.5 min-h-[44px] rounded-xl bg-up-bg-muted border border-up-border cursor-pointer">
                    <div>
                        <div class="text-xs font-semibold text-up-text">Teaser Upgrade Member Teknisi/Reseller</div>
                        <div class="text-[11px] text-up-text-secondary">Tampilkan kartu promosi registrasi akun reseller dengan harga khusus</div>
                    </div>
                    <input type="checkbox" wire:model.live="stockForm.show_tier_teaser" class="rounded border-up-border text-up-primary focus:ring-0 shrink-0">
                </label>
            </div>

            <div class="pt-3 border-t border-up-border flex items-center justify-between gap-4">
                <div>
                    <div class="text-xs font-semibold text-up-text">Jumlah Produk per Halaman Katalog</div>
                    <div class="text-[11px] text-up-text-secondary">Atur berapa produk ditampilkan sebelum pagination.</div>
                </div>
                <div class="w-32">
                    <input
                        type="number"
                        min="6"
                        max="96"
                        wire:model.live="stockForm.catalog_per_page"
                        class="w-full px-3 py-2 min-h-[44px] rounded-lg bg-up-bg-muted border border-up-border text-up-text text-base sm:text-xs font-mono text-center tabular-nums focus:outline-none focus:border-up-primary"
                        placeholder="24"
                    >
                    <p class="text-[11px] text-up-text-muted mt-1 text-center">6 - 96 produk</p>
                </div>
            </div>

            <div class="pt-3 border-t border-up-border space-y-3">
                <label class="flex items-center justify-between gap-3 p-3.5 min-h-[44px] rounded-xl bg-up-bg-muted border border-up-border cursor-pointer">
                    <div>
                        <div class="text-xs font-semibold text-up-text">Menu Filter Baris Katalog</div>
                        <div class="text-[11px] text-up-text-secondary">Tampilkan atau sembunyikan seluruh menu filter di halaman katalog web konsumen</div>
                    </div>
                    <input type="checkbox" wire:model.live="stockForm.allowed_filters.enabled" class="rounded border-up-border text-up-primary focus:ring-0 shrink-0">
                </label>

                @if($stockForm['allowed_filters']['enabled'] ?? true)
                    <div>
                        <div class="text-xs font-semibold text-up-text mb-2">Pilih Filter yang Ingin Dimunculkan:</div>
                        <div class="grid grid-cols-2 sm:grid-cols-3 gap-3">
                            <label class="flex items-center gap-2 min-h-[36px] text-xs text-up-text-secondary cursor-pointer">
                                <input type="checkbox" wire:model.live="stockForm.allowed_filters.kategori" class="rounded border-up-border text-up-primary focus:ring-0">
                                <span>Filter Kategori</span>
                            </label>
                            <label class="flex items-center gap-2 min-h-[36px] text-xs text-up-text-secondary cursor-pointer">
                                <input type="checkbox" wire:model.live="stockForm.allowed_filters.kondisi" class="rounded border-up-border text-up-primary focus:ring-0">
                                <span>Filter Kondisi (Baru/OEM)</span>
                            </label>
                            <label class="flex items-center gap-2 min-h-[36px] text-xs text-up-text-secondary cursor-pointer">
                                <input type="checkbox" wire:model.live="stockForm.allowed_filters.hp" class="rounded border-up-border text-up-primary focus:ring-0">
                                <span>Filter Merk &amp; Model Gadget</span>
                            </label>
                            <label class="flex items-center gap-2 min-h-[36px] text-xs text-up-text-secondary cursor-pointer">
                                <input type="checkbox" wire:model.live="stockForm.allowed_filters.brand" class="rounded border-up-border text-up-primary focus:ring-0">
                                <span>Filter Brand Sparepart</span>
                            </label>
                            <label class="flex items-center gap-2 min-h-[36px] text-xs text-up-text-secondary cursor-pointer">
                                <input type="checkbox" wire:model.live="stockForm.allowed_filters.harga" class="rounded border-up-border text-up-primary focus:ring-0">
                                <span>Filter Rentang Harga</span>
                            </label>
                            <label class="flex items-center gap-2 min-h-[36px] text-xs text-up-text-secondary cursor-pointer">
                                <input type="checkbox" wire:model.live="stockForm.allowed_filters.kualitas" class="rounded border-up-border text-up-primary focus:ring-0">
                                <span>Filter Grade Kualitas</span>
                            </label>
                            <label class="flex items-center gap-2 min-h-[36px] text-xs text-up-text-secondary cursor-pointer">
                                <input type="checkbox" wire:model.live="stockForm.allowed_filters.stok" class="rounded border-up-border text-up-primary focus:ring-0">
                                <span>Filter Ketersediaan Stok</span>
                            </label>
                        </div>
                    </div>
                @endif

                <div class="pt-4 border-t border-up-border space-y-3">
                    <div>
                        <div class="text-xs font-semibold text-up-text">Badge Kartu Produk</div>
                        <div class="text-[11px] text-up-text-secondary">Atur badge yang tampil di kartu katalog. Harga box &amp; hemat dihitung otomatis dari data produk.</div>
                    </div>
                    <div class="grid grid-cols-2 sm:grid-cols-3 gap-x-4 gap-y-2">
                        @foreach([
                            'kualitas' => 'Grade Kualitas',
                            'kondisi' => 'Kondisi',
                            'stok' => 'Ketersediaan Stok',
                            'tier' => 'Harga Tier Member',
                            'garansi' => 'Garansi',
                            'kompatibilitas' => 'Kompatibilitas HP',
                            'diskon' => 'Diskon (%)',
                            'box_price' => 'Harga per Box',
                            'box_saving' => 'Nominal Hemat Box',
                        ] as $badgeKey => $badgeLabel)
                            <label class="flex items-center gap-2 min-h-[36px] text-xs text-up-text-secondary cursor-pointer">
                                <input type="checkbox" wire:model.live="badgeForm.{{ $badgeKey }}" class="rounded border-up-border text-up-primary focus:ring-0">
                                <span>{{ $badgeLabel }}</span>
                            </label>
                        @endforeach
                    </div>
                    <label class="flex items-center gap-3 p-3 rounded-xl bg-up-bg-muted border border-up-border">
                        <span class="text-xs text-up-text-secondary flex-1">Teks badge garansi</span>
                        <input type="text" wire:model.live="badgeForm.garansi_text" maxlength="28" placeholder="Garansi Toko"
                               class="w-48 px-3 py-2 rounded-lg bg-up-bg-input border border-up-border text-up-text text-xs focus:outline-none focus:border-up-primary">
                    </label>
                </div>

                <div class="pt-4 border-t border-up-border space-y-3">
                    <div>
                        <div class="text-xs font-semibold text-up-text">Kategori Unggulan</div>
                        <div class="text-[11px] text-up-text-secondary">Pilih kategori utama yang tampil sebagai pill cepat di atas filter katalog.</div>
                    </div>
                    <div class="grid grid-cols-2 sm:grid-cols-3 gap-x-4 gap-y-2 max-h-56 overflow-y-auto pr-1">
                        @foreach($kategoriPilihan as $kp)
                            <label class="flex items-center gap-2 min-h-[36px] text-xs text-up-text-secondary cursor-pointer">
                                <input type="checkbox" value="{{ $kp['value'] }}" wire:model.live="featuredCategories" class="rounded border-up-border text-up-primary focus:ring-0">
                                <span class="truncate">{{ $kp['label'] }}</span>
                            </label>
                        @endforeach
                    </div>
                    <label class="flex items-center gap-3 p-3 rounded-xl bg-up-bg-muted border border-up-border">
                        <span class="text-xs text-up-text-secondary flex-1">Urutan tampil (opsional, ID dipisah koma)</span>
                        <input type="text" wire:model.live="featuredOrder" placeholder="12,4,8"
                               class="w-56 px-3 py-2 rounded-lg bg-up-bg-input border border-up-border text-up-text text-xs font-mono focus:outline-none focus:border-up-primary">
                    </label>
                </div>

                <div class="pt-4 border-t border-up-border space-y-3">
                    <div>
                        <div class="text-xs font-semibold text-up-text">Produk Terkait</div>
                        <div class="text-[11px] text-up-text-secondary">Aturan rekomendasi di halaman detail produk. Default: tipe HP kompatibel yang sama, lalu dilengkapi kategori.</div>
                    </div>
                    <label class="flex items-center gap-3 p-3 rounded-xl bg-up-bg-muted border border-up-border">
                        <input type="checkbox" wire:model.live="relatedForm.active" class="rounded border-up-border text-up-primary focus:ring-0">
                        <span class="text-xs text-up-text-secondary flex-1">Tampilkan blok produk terkait</span>
                    </label>
                    <label class="flex items-center gap-3 p-3 rounded-xl bg-up-bg-muted border border-up-border">
                        <span class="text-xs text-up-text-secondary flex-1">Mode aturan</span>
                        <select wire:model.live="relatedForm.mode" class="px-3 py-2 rounded-lg bg-up-bg-input border border-up-border text-up-text text-xs focus:outline-none focus:border-up-primary">
                            <option value="compatible">Kompatibel HP saja</option>
                            <option value="kategori">Kategori saja</option>
                            <option value="both">Kompatibel + kategori</option>
                        </select>
                    </label>
                    <label class="flex items-center gap-3 p-3 rounded-xl bg-up-bg-muted border border-up-border">
                        <span class="text-xs text-up-text-secondary flex-1">Judul blok</span>
                        <input type="text" wire:model.live="relatedForm.judul" maxlength="48" placeholder="Produk Terkait"
                               class="w-56 px-3 py-2 rounded-lg bg-up-bg-input border border-up-border text-up-text text-xs focus:outline-none focus:border-up-primary">
                    </label>
                    <label class="flex items-center gap-3 p-3 rounded-xl bg-up-bg-muted border border-up-border">
                        <span class="text-xs text-up-text-secondary flex-1">Jumlah maksimal</span>
                        <input type="number" min="4" max="12" wire:model.live="relatedForm.limit"
                               class="w-24 px-3 py-2 rounded-lg bg-up-bg-input border border-up-border text-up-text text-xs focus:outline-none focus:border-up-primary">
                    </label>
                    <div>
                        <div class="text-xs text-up-text-secondary mb-1">Kategori pendukung (mode kategori / both)</div>
                        <div class="grid grid-cols-2 sm:grid-cols-3 gap-x-4 gap-y-2 max-h-44 overflow-y-auto pr-1">
                            @foreach($kategoriPilihan as $kp)
                                <label class="flex items-center gap-2 min-h-[36px] text-xs text-up-text-secondary cursor-pointer">
                                    <input type="checkbox" value="{{ $kp['value'] }}" wire:model.live="relatedForm.kategori" class="rounded border-up-border text-up-primary focus:ring-0">
                                    <span class="truncate">{{ $kp['label'] }}</span>
                                </label>
                            @endforeach
                        </div>
                        <div class="text-[11px] text-up-text-muted mt-1">Kosongkan untuk memakai kategori default: LCD, Touchscreen, PCB Charger, Baterai, Flexible, Kamera, IC &amp; Chipset.</div>
                    </div>
                </div>
            </div>
        </x-ui.card>
    </div>

    <div class="lg:col-span-4 space-y-4">
        <div class="p-5 rounded-2xl bg-up-bg-surface border border-up-border space-y-3 shadow-xs">
            <div class="text-xs font-semibold text-up-text">Simulasi Penampilan Badge Stok</div>
            <div class="p-3.5 rounded-xl bg-up-bg-muted border border-up-border space-y-2">
                <div class="text-[11px] text-up-text-muted">Contoh produk A (Stok 3 pcs):</div>
                @if ($stockForm['stock_display_mode'] === 'exact_number')
                    <span class="inline-flex px-2.5 py-1 rounded-full text-xs font-medium bg-amber-500/10 text-up-amber border border-amber-500/25">
                        Stok: 3 pcs
                    </span>
                @elseif ($stockForm['stock_display_mode'] === 'badge_only')
                    <span class="inline-flex px-2.5 py-1 rounded-full text-xs font-medium bg-emerald-500/10 text-up-mint border border-emerald-500/25">
                        Stok Tersedia
                    </span>
                @else
                    <span class="inline-flex px-2.5 py-1 rounded-full text-xs font-medium bg-amber-500/10 text-up-amber border border-amber-500/25">
                        Sisa 3 pcs (Segera Habis)
                    </span>
                @endif
            </div>

            <div class="p-3.5 rounded-xl bg-up-bg-muted border border-up-border space-y-2">
                <div class="text-[11px] text-up-text-muted">Contoh produk B (Stok 45 pcs):</div>
                @if ($stockForm['stock_display_mode'] === 'exact_number')
                    <span class="inline-flex px-2.5 py-1 rounded-full text-xs font-medium bg-emerald-500/10 text-up-mint border border-emerald-500/25">
                        Stok: 45 pcs
                    </span>
                @else
                    <span class="inline-flex px-2.5 py-1 rounded-full text-xs font-medium bg-emerald-500/10 text-up-mint border border-emerald-500/25">
                        Stok Tersedia
                    </span>
                @endif
            </div>
        </div>
    </div>
</div>
