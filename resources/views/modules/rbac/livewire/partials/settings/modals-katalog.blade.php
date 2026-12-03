{{-- Partial Modals: Katalog & Master Atribut (Kategori, Brand, Kualitas, Satuan, Kondisi, Tipe HP, Merk HP, Batch Edit, Atribut Import) --}}

{{-- MODAL: KATEGORI PRODUK --}}
@if($showKategoriModal)
@teleport('body')
    <div class="fixed inset-0 z-50 flex items-center justify-center bg-slate-950/60 p-4" role="dialog" aria-modal="true" aria-labelledby="modal-kategori-title">
        <x-ui.card class="w-full max-w-md p-6 relative max-h-[90vh] overflow-y-auto">
            <div class="flex items-center justify-between pb-4 mb-4 border-b border-slate-200 dark:border-slate-800">
                <h3 id="modal-kategori-title" class="text-base font-bold text-slate-900 dark:text-white">{{ $kategoriForm['id'] ? 'Edit Kategori Produk' : 'Kategori Produk Baru' }}</h3>
                <button type="button" wire:click="$set('showKategoriModal', false)" class="text-slate-400 hover:text-slate-900 dark:hover:text-white cursor-pointer" aria-label="Tutup">
                    <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/></svg>
                </button>
            </div>
            <div class="space-y-3">
                <div>
                    <label class="block text-xs font-semibold text-slate-700 dark:text-slate-300 mb-1.5">Nama Kategori *</label>
                    <input type="text" wire:model="kategoriForm.nama" placeholder="cth: Layar & LCD, Baterai..." class="ui-input w-full text-xs font-medium" />
                    @error('kategoriForm.nama') <span class="text-rose-500 text-xs mt-1 block">{{ $message }}</span> @enderror
                </div>
                <div>
                    <label class="block text-xs font-semibold text-slate-700 dark:text-slate-300 mb-1.5">Kategori Induk (Parent)</label>
                    <select wire:model="kategoriForm.parent_id" class="ui-input w-full text-xs font-medium">
                        <option value="">&mdash; Jadikan Kategori Utama (Tanpa Induk) &mdash;</option>
                        @foreach($kategoriParentOptions as $p)
                            @if(!$kategoriForm['id'] || $p->id != $kategoriForm['id'])
                                @php $pDepth = $p->tree_depth ?? $p->depth ?? 0; @endphp
                                <option value="{{ $p->id }}" class="{{ $pDepth === 0 ? 'font-bold' : '' }}">
                                    @if($pDepth === 1)
                                        &nbsp;&nbsp;&rdsh; {{ $p->nama }} (Sub dari {{ $p->parent?->nama }})
                                    @else
                                        {{ $p->nama }}
                                    @endif
                                </option>
                            @endif
                        @endforeach
                    </select>
                    <p class="text-xs text-slate-500 dark:text-slate-400 mt-1">Pilih kategori induk untuk membuat Sub Kategori atau Sub-sub Kategori (maksimal 3 tahap).</p>
                </div>
                <div class="grid grid-cols-2 gap-3">
                    <div>
                        <label class="block text-xs font-semibold text-slate-700 dark:text-slate-300 mb-1.5">Kode Icon</label>
                        <input type="text" wire:model="kategoriForm.icon" placeholder="lcd / battery / cable" class="ui-input w-full text-xs" />
                    </div>
                    <div>
                        <label class="block text-xs font-semibold text-slate-700 dark:text-slate-300 mb-1.5">Urutan Tampil</label>
                        <input type="number" wire:model="kategoriForm.urutan" class="ui-input w-full text-xs tabular-nums" />
                    </div>
                </div>
                <div>
                    <label class="flex items-center gap-2 text-xs text-slate-700 dark:text-slate-300 cursor-pointer pt-1">
                        <input type="checkbox" wire:model="kategoriForm.is_active" class="accent-emerald-500 w-4 h-4" /> Kategori Aktif
                    </label>
                </div>
            </div>
            <div class="flex gap-3 pt-4 border-t border-slate-200 dark:border-slate-800 mt-5">
                <x-ui.button type="button" variant="secondary" wire:click="$set('showKategoriModal', false)" class="flex-1 justify-center">Batal</x-ui.button>
                <x-ui.button type="button" variant="primary" wire:click="simpanKategori" class="flex-1 justify-center">Simpan Kategori</x-ui.button>
            </div>
        </x-ui.card>
    </div>
@endteleport
@endif

{{-- MODAL: BRAND PART --}}
@if($showBrandModal)
@teleport('body')
    <div class="fixed inset-0 z-50 flex items-center justify-center bg-slate-950/60 p-4" role="dialog" aria-modal="true" aria-labelledby="modal-brand-title">
        <x-ui.card class="w-full max-w-md p-6 relative">
            <div class="flex items-center justify-between pb-4 mb-4 border-b border-slate-200 dark:border-slate-800">
                <h3 id="modal-brand-title" class="text-base font-bold text-slate-900 dark:text-white">{{ $brandForm['id'] ? 'Edit Brand Part' : 'Brand Part Baru' }}</h3>
                <button type="button" wire:click="$set('showBrandModal', false)" class="text-slate-400 hover:text-slate-900 dark:hover:text-white cursor-pointer" aria-label="Tutup">
                    <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/></svg>
                </button>
            </div>
            <div class="space-y-3">
                <div>
                    <label class="block text-xs font-semibold text-slate-700 dark:text-slate-300 mb-1.5">Nama Brand Part *</label>
                    <input type="text" wire:model="brandForm.nama" placeholder="cth: Olike, Hippo, Vizz, Shinetsu, Original Equipment..." class="ui-input w-full text-xs font-medium" />
                    @error('brandForm.nama') <span class="text-rose-500 text-xs mt-1 block">{{ $message }}</span> @enderror
                    <p class="text-xs text-slate-500 dark:text-slate-400 mt-1">Merek pabrikan suku cadang/sparepart. Untuk merek HP (Apple, Samsung, dll) dikelola di tab Tipe HP.</p>
                </div>
                <div>
                    <label class="block text-xs font-semibold text-slate-700 dark:text-slate-300 mb-1.5">Keterangan (Opsional)</label>
                    <textarea wire:model="brandForm.keterangan" rows="2" placeholder="cth: Distributor resmi baterai & kabel garansi 6 bulan" class="ui-input w-full text-xs"></textarea>
                </div>
                <div>
                    <label class="flex items-center gap-2 text-xs text-slate-700 dark:text-slate-300 cursor-pointer pt-1">
                        <input type="checkbox" wire:model="brandForm.is_active" class="accent-emerald-500 w-4 h-4" /> Brand Part Aktif
                    </label>
                </div>
            </div>
            <div class="flex gap-3 pt-4 border-t border-slate-200 dark:border-slate-800 mt-5">
                <x-ui.button type="button" variant="secondary" wire:click="$set('showBrandModal', false)" class="flex-1 justify-center">Batal</x-ui.button>
                <x-ui.button type="button" variant="primary" wire:click="simpanBrand" class="flex-1 justify-center">Simpan Brand Part</x-ui.button>
            </div>
        </x-ui.card>
    </div>
@endteleport
@endif

{{-- MODAL: KUALITAS PRODUK --}}
@if($showKualitasModal)
@teleport('body')
    <div class="fixed inset-0 z-50 flex items-center justify-center bg-slate-950/60 p-4" role="dialog" aria-modal="true" aria-labelledby="modal-kualitas-title">
        <x-ui.card class="w-full max-w-md p-6 relative">
            <div class="flex items-center justify-between pb-4 mb-4 border-b border-slate-200 dark:border-slate-800">
                <h3 id="modal-kualitas-title" class="text-base font-bold text-slate-900 dark:text-white">{{ $kualitasForm['id'] ? 'Edit Tingkat Kualitas' : 'Tingkat Kualitas Baru' }}</h3>
                <button type="button" wire:click="$set('showKualitasModal', false)" class="text-slate-400 hover:text-slate-900 dark:hover:text-white cursor-pointer" aria-label="Tutup">
                    <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/></svg>
                </button>
            </div>
            <div class="space-y-3">
                <div>
                    <label class="block text-xs font-semibold text-slate-700 dark:text-slate-300 mb-1.5">Nama Tingkat Kualitas *</label>
                    <input type="text" wire:model="kualitasForm.nama" placeholder="cth: Original Pabrik, Grade A+, Disassembled..." class="ui-input w-full text-xs font-medium" />
                    @error('kualitasForm.nama') <span class="text-rose-500 text-xs mt-1 block">{{ $message }}</span> @enderror
                </div>
                <div>
                    <label class="block text-xs font-semibold text-slate-700 dark:text-slate-300 mb-1.5">Brand Part Induk (Opsional / Universal)</label>
                    <select wire:model="kualitasForm.brand_id" class="ui-input w-full text-xs font-medium">
                        <option value="">&mdash; Universal (Dapat Digunakan Semua Brand Part) &mdash;</option>
                        @foreach($brandList as $b)
                            <option value="{{ $b->id }}">{{ $b->nama }} (Eksklusif {{ $b->nama }})</option>
                        @endforeach
                    </select>
                    <p class="text-xs text-slate-500 dark:text-slate-400 mt-1">Pilih brand jika grade ini eksklusif milik brand tertentu (cth: Crown Diamond, OG Pro). Kosongkan jika kualitas berlaku universal.</p>
                </div>
                <div>
                    <label class="block text-xs font-semibold text-slate-700 dark:text-slate-300 mb-1.5">Keterangan / Standar Mutu</label>
                    <textarea wire:model="kualitasForm.keterangan" rows="2" class="ui-input w-full text-xs"></textarea>
                </div>
                <div>
                    <label class="flex items-center gap-2 text-xs text-slate-700 dark:text-slate-300 cursor-pointer pt-1">
                        <input type="checkbox" wire:model="kualitasForm.is_active" class="accent-emerald-500 w-4 h-4" /> Kualitas Aktif
                    </label>
                </div>
            </div>
            <div class="flex gap-3 pt-4 border-t border-slate-200 dark:border-slate-800 mt-5">
                <x-ui.button type="button" variant="secondary" wire:click="$set('showKualitasModal', false)" class="flex-1 justify-center">Batal</x-ui.button>
                <x-ui.button type="button" variant="primary" wire:click="simpanKualitas" class="flex-1 justify-center">Simpan Kualitas</x-ui.button>
            </div>
        </x-ui.card>
    </div>
@endteleport
@endif

{{-- MODAL: SATUAN UNIT --}}
@if($showSatuanModal)
@teleport('body')
    <div class="fixed inset-0 z-50 flex items-center justify-center bg-slate-950/60 p-4" role="dialog" aria-modal="true" aria-labelledby="modal-satuan-title">
        <x-ui.card class="w-full max-w-md p-6 relative">
            <div class="flex items-center justify-between pb-4 mb-4 border-b border-slate-200 dark:border-slate-800">
                <h3 id="modal-satuan-title" class="text-base font-bold text-slate-900 dark:text-white">{{ $satuanForm['id'] ? 'Edit Satuan Unit' : 'Satuan Unit Baru' }}</h3>
                <button type="button" wire:click="$set('showSatuanModal', false)" class="text-slate-400 hover:text-slate-900 dark:hover:text-white cursor-pointer" aria-label="Tutup">
                    <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/></svg>
                </button>
            </div>
            <div class="space-y-3">
                <div class="grid grid-cols-2 gap-3">
                    <div>
                        <label class="block text-xs font-semibold text-slate-700 dark:text-slate-300 mb-1.5">Kode Satuan *</label>
                        <input type="text" wire:model="satuanForm.kode" placeholder="pcs, roll, set, box" class="ui-input w-full text-xs font-mono font-bold" />
                        @error('satuanForm.kode') <span class="text-rose-500 text-xs mt-1 block">{{ $message }}</span> @enderror
                    </div>
                    <div>
                        <label class="block text-xs font-semibold text-slate-700 dark:text-slate-300 mb-1.5">Nama Satuan *</label>
                        <input type="text" wire:model="satuanForm.nama" placeholder="Pieces, Roll, Set, Box" class="ui-input w-full text-xs font-medium" />
                        @error('satuanForm.nama') <span class="text-rose-500 text-xs mt-1 block">{{ $message }}</span> @enderror
                    </div>
                </div>
                <div>
                    <label class="flex items-center gap-2 text-xs text-slate-700 dark:text-slate-300 cursor-pointer pt-1">
                        <input type="checkbox" wire:model="satuanForm.is_active" class="accent-emerald-500 w-4 h-4" /> Satuan Aktif
                    </label>
                </div>
            </div>
            <div class="flex gap-3 pt-4 border-t border-slate-200 dark:border-slate-800 mt-5">
                <x-ui.button type="button" variant="secondary" wire:click="$set('showSatuanModal', false)" class="flex-1 justify-center">Batal</x-ui.button>
                <x-ui.button type="button" variant="primary" wire:click="simpanSatuan" class="flex-1 justify-center">Simpan Satuan</x-ui.button>
            </div>
        </x-ui.card>
    </div>
@endteleport
@endif

{{-- MODAL: KONDISI PRODUK --}}
@if($showKondisiModal)
@teleport('body')
    <div class="fixed inset-0 z-50 flex items-center justify-center bg-slate-950/60 p-4" role="dialog" aria-modal="true" aria-labelledby="modal-kondisi-title">
        <x-ui.card class="w-full max-w-md p-6 relative max-h-[90vh] overflow-y-auto">
            <div class="flex items-center justify-between pb-4 mb-4 border-b border-slate-200 dark:border-slate-800">
                <h3 id="modal-kondisi-title" class="text-base font-bold text-slate-900 dark:text-white">{{ $kondisiForm['is_edit'] ? 'Edit Kondisi Produk' : 'Kondisi Produk Baru (Gaya SID Retail Pro)' }}</h3>
                <button type="button" wire:click="$set('showKondisiModal', false)" class="text-slate-400 hover:text-slate-900 dark:hover:text-white cursor-pointer" aria-label="Tutup">
                    <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/></svg>
                </button>
            </div>
            <div class="space-y-3.5">
                <div>
                    <label class="block text-xs font-semibold text-slate-700 dark:text-slate-300 mb-1.5">Nama Label Kondisi *</label>
                    <input type="text" wire:model="kondisiForm.nama" placeholder="cth: Baru, OEM, Copotan Original, Rusak Kanibal..." class="ui-input w-full text-xs font-medium" />
                    @error('kondisiForm.nama') <span class="text-rose-500 text-xs mt-1 block">{{ $message }}</span> @enderror
                </div>

                <!-- Indikator Warna Visual Gaya SID Retail Pro -->
                <div class="p-3 rounded-2xl bg-slate-50 dark:bg-slate-800/50 border border-slate-200 dark:border-slate-700/60 space-y-2">
                    <label class="block text-xs font-semibold text-slate-900 dark:text-white">Warna Indikator Visual (SID Retail Pro)</label>
                    <div class="grid grid-cols-4 gap-2">
                        @foreach([
                            'emerald' => ['nama' => 'Hijau', 'hex' => '#10b981'],
                            'blue' => ['nama' => 'Biru', 'hex' => '#3b82f6'],
                            'cyan' => ['nama' => 'Cyan', 'hex' => '#06b6d4'],
                            'amber' => ['nama' => 'Amber', 'hex' => '#f59e0b'],
                            'rose' => ['nama' => 'Merah', 'hex' => '#ef4444'],
                            'purple' => ['nama' => 'Ungu', 'hex' => '#a855f7'],
                            'slate' => ['nama' => 'Abu-abu', 'hex' => '#64748b'],
                        ] as $wKey => $wVal)
                            <button type="button"
                                    wire:click="$set('kondisiForm.warna', '{{ $wKey }}')"
                                    class="p-1.5 rounded-xl border flex flex-col items-center gap-1 transition-colors cursor-pointer {{ ($kondisiForm['warna'] ?? 'emerald') === $wKey ? 'bg-up-primary/10 border-up-primary ring-1 ring-up-primary' : 'bg-white dark:bg-slate-900 border-slate-200 dark:border-slate-700 hover:bg-slate-100 dark:hover:bg-slate-800' }}">
                                <span class="w-4 h-4 rounded-full shadow-sm" style="background-color: {{ $wVal['hex'] }}"></span>
                                <span class="text-xs font-medium text-slate-700 dark:text-slate-300">{{ $wVal['nama'] }}</span>
                            </button>
                        @endforeach
                    </div>

                    <!-- Live Preview Badge -->
                    <div class="pt-2 border-t border-slate-200 dark:border-slate-700/60 flex items-center justify-between">
                        <span class="text-xs text-slate-500 dark:text-slate-400">Preview Tampilan Badge:</span>
                        @php
                            $prevWarna = $kondisiForm['warna'] ?? 'emerald';
                            $prevHex = match($prevWarna) {
                                'emerald' => '#10b981',
                                'blue' => '#3b82f6',
                                'cyan' => '#06b6d4',
                                'amber' => '#f59e0b',
                                'rose' => '#ef4444',
                                'purple' => '#a855f7',
                                default => '#64748b',
                            };
                            $prevClasses = match($prevWarna) {
                                'emerald' => 'bg-emerald-500/15 text-emerald-700 dark:text-emerald-300 border-emerald-500/30',
                                'blue' => 'bg-blue-500/15 text-blue-700 dark:text-blue-300 border-blue-500/30',
                                'cyan' => 'bg-cyan-500/15 text-cyan-700 dark:text-cyan-300 border-cyan-500/30',
                                'amber' => 'bg-amber-500/15 text-amber-700 dark:text-amber-300 border-amber-500/30',
                                'rose' => 'bg-rose-500/15 text-rose-700 dark:text-rose-300 border-rose-500/30',
                                'purple' => 'bg-purple-500/15 text-purple-700 dark:text-purple-300 border-purple-500/30',
                                default => 'bg-slate-500/15 text-slate-700 dark:text-slate-300 border-slate-500/30',
                            };
                        @endphp
                        <span class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-full text-xs font-bold border {{ $prevClasses }}">
                            <span class="w-2 h-2 rounded-full inline-block" style="background-color: {{ $prevHex }}"></span>
                            <span>{{ $kondisiForm['nama'] ?: 'Label Kondisi' }}</span>
                        </span>
                    </div>
                </div>

                <div>
                    <label class="block text-xs font-semibold text-slate-700 dark:text-slate-300 mb-1.5">Deskripsi / Keterangan Kondisi</label>
                    <input type="text" wire:model="kondisiForm.keterangan" placeholder="cth: Segel Pabrik / Fresh Stock, Part Pihak Ketiga Berkualitas..." class="ui-input w-full text-xs font-medium" />
                </div>

                @if(!$kondisiForm['is_edit'])
                    <div>
                        <label class="block text-xs font-semibold text-slate-700 dark:text-slate-300 mb-1.5">Kode Internal (Opsional, auto slug)</label>
                        <input type="text" wire:model="kondisiForm.kode" placeholder="cth: bekas_grade_a" class="ui-input w-full text-xs font-mono" />
                    </div>
                @else
                    <div>
                        <label class="block text-xs font-semibold text-slate-700 dark:text-slate-300 mb-1.5">Kode Internal</label>
                        <input type="text" value="{{ $kondisiForm['kode'] }}" disabled class="ui-input w-full text-xs font-mono opacity-50 cursor-not-allowed" />
                    </div>
                @endif

                <div>
                    <label class="flex items-center gap-2 text-xs text-slate-700 dark:text-slate-300 cursor-pointer pt-1">
                        <input type="checkbox" wire:model="kondisiForm.is_active" class="accent-emerald-500 w-4 h-4" /> Kondisi Aktif
                    </label>
                </div>
            </div>
            <div class="flex gap-3 pt-4 border-t border-slate-200 dark:border-slate-800 mt-5">
                <x-ui.button type="button" variant="secondary" wire:click="$set('showKondisiModal', false)" class="flex-1 justify-center">Batal</x-ui.button>
                <x-ui.button type="button" variant="primary" wire:click="simpanKondisi" class="flex-1 justify-center">Simpan Kondisi</x-ui.button>
            </div>
        </x-ui.card>
    </div>
@endteleport
@endif

{{-- MODAL: TIPE HP --}}
@if($showTipeHpModal)
@teleport('body')
    <div class="fixed inset-0 z-50 flex items-center justify-center bg-slate-950/60 p-4" role="dialog" aria-modal="true" aria-labelledby="modal-tipe-hp-title">
        <x-ui.card class="w-full max-w-md p-6 relative max-h-[90vh] overflow-y-auto">
            <div class="flex items-center justify-between pb-4 mb-4 border-b border-slate-200 dark:border-slate-800">
                <h3 id="modal-tipe-hp-title" class="text-base font-bold text-slate-900 dark:text-white">{{ $tipeHpForm['id'] ? 'Edit Tipe HP' : 'Tipe HP Baru' }}</h3>
                <button type="button" wire:click="$set('showTipeHpModal', false)" class="text-slate-400 hover:text-slate-900 dark:hover:text-white cursor-pointer" aria-label="Tutup">
                    <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/></svg>
                </button>
            </div>
            <div class="space-y-3.5">
                <!-- 1. Merek Smartphone -->
                <div class="p-3.5 rounded-2xl bg-slate-50 dark:bg-slate-800/40 border border-slate-200 dark:border-slate-700/60 space-y-2">
                    <div class="flex items-center justify-between">
                        <label class="block text-xs font-semibold text-slate-900 dark:text-white">1. Merek Smartphone *</label>
                        <span class="text-xs text-slate-500 dark:text-slate-400">Pilih atau ketik baru</span>
                    </div>
                    <select wire:model.live="tipeHpSelectedMerk" class="ui-input w-full text-xs font-medium">
                        <option value="">&mdash; Pilih Merek yang Sudah Ada ({{ count($merekHpOptions) }} merek) &mdash;</option>
                        @foreach($merekHpOptions as $m)
                            <option value="{{ $m }}">{{ $m }}</option>
                        @endforeach
                        <option value="__custom__" class="font-semibold">+ Merek Baru Lainnya (Ketik Baru)...</option>
                    </select>

                    @if($tipeHpSelectedMerk === '__custom__' || empty($tipeHpSelectedMerk))
                        <div class="mt-1.5 pt-2 border-t border-slate-200 dark:border-slate-700/60 space-y-1">
                            <label class="block text-xs text-slate-600 dark:text-slate-300">
                                {{ empty($tipeHpSelectedMerk) ? 'Atau ketik Merek HP baru jika belum ada di atas:' : 'Ketik Merek HP Baru *:' }}
                            </label>
                            <input type="text"
                                   wire:model="tipeHpForm.merk"
                                   placeholder="cth: Infinix, Tecno, Google Pixel..."
                                   class="ui-input w-full text-xs font-medium" />
                        </div>
                    @else
                        <div class="flex items-center justify-between text-xs text-slate-600 dark:text-slate-300 px-1 pt-0.5">
                            <span>Merek aktif: <strong class="text-slate-900 dark:text-white">{{ $tipeHpForm['merk'] }}</strong></span>
                            <button type="button" wire:click="$set('tipeHpSelectedMerk', '__custom__')" class="text-emerald-600 dark:text-emerald-400 hover:underline text-xs cursor-pointer">+ Ketik Merek Baru</button>
                        </div>
                    @endif
                    @error('tipeHpForm.merk') <span class="text-rose-500 text-xs block mt-1">{{ $message }}</span> @enderror
                </div>

                <!-- 2. Tipe / Model HP -->
                <div class="p-3.5 rounded-2xl bg-slate-50 dark:bg-slate-800/40 border border-slate-200 dark:border-slate-700/60 space-y-2">
                    <div class="flex items-center justify-between">
                        <label class="block text-xs font-semibold text-slate-900 dark:text-white">2. Model / Seri HP *</label>
                        @if(!empty($existingModelsForSelectedMerk))
                            <span class="text-xs text-slate-500 dark:text-slate-400">{{ count($existingModelsForSelectedMerk) }} model terdaftar</span>
                        @endif
                    </div>

                    @if(!empty($existingModelsForSelectedMerk))
                        <select wire:model.live="tipeHpSelectedModel" class="ui-input w-full text-xs font-medium">
                            <option value="">&mdash; Pilih Model {{ $tipeHpForm['merk'] ?? '' }} yang Sudah Ada &mdash;</option>
                            @foreach($existingModelsForSelectedMerk as $mod)
                                <option value="{{ $mod }}">{{ $mod }}</option>
                            @endforeach
                            <option value="__custom__" class="font-semibold">+ Model Baru Lainnya (Ketik Baru)...</option>
                        </select>
                    @endif

                    @if(empty($existingModelsForSelectedMerk) || $tipeHpSelectedModel === '__custom__' || empty($tipeHpSelectedModel))
                        <div class="{{ !empty($existingModelsForSelectedMerk) ? 'mt-1.5 pt-2 border-t border-slate-200 dark:border-slate-700/60 space-y-1' : 'space-y-1' }}">
                            @if(!empty($existingModelsForSelectedMerk))
                                <label class="block text-xs text-slate-600 dark:text-slate-300">
                                    {{ empty($tipeHpSelectedModel) ? 'Atau ketik Model HP baru jika belum ada di atas:' : 'Ketik Model / Seri HP Baru *:' }}
                                </label>
                            @else
                                <label class="block text-xs text-slate-600 dark:text-slate-300">Ketik Model / Seri HP Baru *:</label>
                            @endif
                            <input type="text"
                                   wire:model="tipeHpForm.model"
                                   placeholder="cth: iPhone 13 Pro, Redmi Note 11, A15s..."
                                   class="ui-input w-full text-xs font-medium" />
                        </div>
                    @else
                        <div class="flex items-center justify-between text-xs text-slate-600 dark:text-slate-300 px-1 pt-0.5">
                            <span>Model aktif: <strong class="text-slate-900 dark:text-white">{{ $tipeHpForm['model'] }}</strong></span>
                            <button type="button" wire:click="$set('tipeHpSelectedModel', '__custom__')" class="text-emerald-600 dark:text-emerald-400 hover:underline text-xs cursor-pointer">+ Ketik Model Baru</button>
                        </div>
                    @endif
                    @error('tipeHpForm.model') <span class="text-rose-500 text-xs block mt-1">{{ $message }}</span> @enderror
                </div>

                <!-- 3. Kode Produk -->
                <div>
                    <label class="block text-xs font-semibold text-slate-700 dark:text-slate-300 mb-1.5">
                        Kode Produk / Part No. HP (Opsional)
                    </label>
                    <input type="text"
                           wire:model="tipeHpForm.kode_produk"
                           placeholder="cth: A3287, A2221, SM-G998B (jika tipe sama tapi beda varian regional/kode)"
                           class="ui-input w-full text-xs font-medium font-mono" />
                    <p class="text-xs text-slate-500 dark:text-slate-400 mt-1">Gunakan bila tipe HP memiliki varian kode fisik berbeda (cth: iPhone 16 dengan kode A3287).</p>
                    @error('tipeHpForm.kode_produk') <span class="text-rose-500 text-xs block mt-1">{{ $message }}</span> @enderror
                </div>

                <!-- 4. Nama Lengkap -->
                <div>
                    <label class="block text-xs font-semibold text-slate-700 dark:text-slate-300 mb-1.5">Nama Lengkap Tampilan (Opsional)</label>
                    <input type="text" wire:model="tipeHpForm.nama" placeholder="Otomatis diisi: [Merk] [Model] ([Kode Produk]) jika kosong" class="ui-input w-full text-xs font-medium" />
                    <p class="text-xs text-slate-500 dark:text-slate-400 mt-1">Otomatis gabungan: "{{ trim(($tipeHpForm['merk'] ?? '') . ' ' . ($tipeHpForm['model'] ?? '') . (!empty($tipeHpForm['kode_produk']) ? ' (' . $tipeHpForm['kode_produk'] . ')' : '')) }}" jika dikosongkan.</p>
                </div>

                <div>
                    <label class="flex items-center gap-2 text-xs text-slate-700 dark:text-slate-300 cursor-pointer pt-1">
                        <input type="checkbox" wire:model="tipeHpForm.is_active" class="accent-emerald-500 w-4 h-4" /> Tipe HP Aktif
                    </label>
                </div>
            </div>
            <div class="flex gap-3 pt-4 border-t border-slate-200 dark:border-slate-800 mt-5">
                <x-ui.button type="button" variant="secondary" wire:click="$set('showTipeHpModal', false)" class="flex-1 justify-center">Batal</x-ui.button>
                <x-ui.button type="button" variant="primary" wire:click="simpanTipeHp" class="flex-1 justify-center">Simpan Tipe HP</x-ui.button>
            </div>
        </x-ui.card>
    </div>
@endteleport
@endif

{{-- MODAL: MASTER MERK HP --}}
@if($showMerkHpModal)
@teleport('body')
    <div class="fixed inset-0 z-50 flex items-center justify-center bg-slate-950/60 p-4" role="dialog" aria-modal="true" aria-labelledby="modal-merk-hp-title">
        <x-ui.card class="w-full max-w-sm p-6 relative">
            <div class="flex items-center justify-between pb-4 mb-4 border-b border-slate-200 dark:border-slate-800">
                <h3 id="modal-merk-hp-title" class="text-base font-bold text-slate-900 dark:text-white">{{ !empty($merkHpForm['old_merk']) ? 'Ubah Nama Merk HP' : 'Tambah Merk HP Baru' }}</h3>
                <button type="button" wire:click="$set('showMerkHpModal', false)" class="text-slate-400 hover:text-slate-900 dark:hover:text-white cursor-pointer" aria-label="Tutup">
                    <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/></svg>
                </button>
            </div>
            <div class="space-y-4">
                <div>
                    <label class="block text-xs font-semibold text-slate-700 dark:text-slate-300 mb-1.5">Nama Merk HP / Brand Smartphone *</label>
                    <input type="text"
                           wire:model="merkHpForm.merk"
                           placeholder="cth: Apple, Samsung, Xiaomi, Infinix..."
                           class="ui-input w-full text-xs font-medium"
                           autofocus />
                    @error('merkHpForm.merk') <span class="text-rose-500 text-xs block mt-1">{{ $message }}</span> @enderror
                    @if(!empty($merkHpForm['old_merk']))
                        <p class="text-xs text-slate-500 dark:text-slate-400 mt-1.5">Mengubah nama merk akan otomatis memperbarui seluruh tipe/model HP terkait merk "{{ $merkHpForm['old_merk'] }}".</p>
                    @endif
                </div>
            </div>
            <div class="flex gap-3 pt-4 border-t border-slate-200 dark:border-slate-800 mt-5">
                <x-ui.button type="button" variant="secondary" wire:click="$set('showMerkHpModal', false)" class="flex-1 justify-center">Batal</x-ui.button>
                <x-ui.button type="button" variant="primary" wire:click="simpanMerkHp" class="flex-1 justify-center">Simpan Merk</x-ui.button>
            </div>
        </x-ui.card>
    </div>
@endteleport
@endif

{{-- MODAL: BATCH EDIT MASTER ATRIBUT --}}
@if($showBatchEditModal)
@teleport('body')
    <div class="fixed inset-0 z-50 flex items-center justify-center bg-slate-950/60 p-3 sm:p-4" role="dialog" aria-modal="true" aria-labelledby="modal-batch-edit-title">
        <x-ui.card class="w-full max-w-md max-h-[90vh] flex flex-col p-4 sm:p-6 relative overflow-hidden">
            <div class="flex items-center justify-between pb-3 mb-3 sm:pb-4 sm:mb-4 border-b border-slate-200 dark:border-slate-800 flex-shrink-0">
                <h3 id="modal-batch-edit-title" class="text-sm sm:text-base font-bold text-slate-900 dark:text-white">
                    Batch Edit Master Atribut ({{ strtoupper($masterProdukSubTab) }})
                </h3>
                <button type="button" wire:click="$set('showBatchEditModal', false)" class="w-8 h-8 flex items-center justify-center rounded-xl bg-slate-100 dark:bg-slate-800 hover:bg-slate-200 dark:hover:bg-slate-700 text-slate-500 dark:text-slate-400 hover:text-slate-900 dark:hover:text-white cursor-pointer transition-colors" aria-label="Tutup">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/></svg>
                </button>
            </div>

            <div class="space-y-4 overflow-y-auto pr-1 flex-1">
                <p class="text-xs text-slate-600 dark:text-slate-300">
                    Pilih opsi perubahan yang ingin diterapkan ke semua item terpilih secara massal:
                </p>

                <!-- 1. Ubah Status Aktif/Nonaktif -->
                <div class="p-3.5 rounded-2xl bg-slate-50 dark:bg-slate-800/40 border border-slate-200 dark:border-slate-700/60 space-y-2.5">
                    <label class="flex items-center gap-2 text-xs font-semibold text-slate-900 dark:text-white cursor-pointer select-none">
                        <input type="checkbox" wire:model.live="batchEditForm.ubah_status" class="w-4 h-4 rounded text-up-primary accent-up-primary cursor-pointer" />
                        <span>Ubah Status Aktif / Nonaktif</span>
                    </label>
                    @if($batchEditForm['ubah_status'])
                        <div class="pl-6 pt-1 flex items-center gap-4">
                            <label class="flex items-center gap-2 text-xs text-slate-700 dark:text-slate-200 cursor-pointer select-none">
                                <input type="radio" wire:model="batchEditForm.status" value="1" class="w-4 h-4 accent-emerald-500 cursor-pointer" />
                                <span class="text-emerald-600 dark:text-emerald-400 font-semibold">Aktif</span>
                            </label>
                            <label class="flex items-center gap-2 text-xs text-slate-700 dark:text-slate-200 cursor-pointer select-none">
                                <input type="radio" wire:model="batchEditForm.status" value="0" class="w-4 h-4 accent-rose-500 cursor-pointer" />
                                <span class="text-slate-500 dark:text-slate-400 font-semibold">Nonaktif</span>
                            </label>
                        </div>
                    @endif
                </div>

                <!-- 2. Kategori: Ubah Kategori Induk -->
                @if($masterProdukSubTab === 'kategori')
                    <div class="p-3.5 rounded-2xl bg-slate-50 dark:bg-slate-800/40 border border-slate-200 dark:border-slate-700/60 space-y-2.5">
                        <label class="flex items-center gap-2 text-xs font-semibold text-slate-900 dark:text-white cursor-pointer select-none">
                            <input type="checkbox" wire:model.live="batchEditForm.ubah_parent" class="w-4 h-4 rounded text-up-primary accent-up-primary cursor-pointer" />
                            <span>Pindahkan Kategori Induk</span>
                        </label>
                        @if($batchEditForm['ubah_parent'])
                            <div class="pl-6 pt-1">
                                <select wire:model="batchEditForm.parent_id" class="ui-input w-full text-xs font-medium">
                                    <option value="">&mdash; Jadikan Kategori Utama (Tanpa Induk) &mdash;</option>
                                    @foreach($kategoriList as $kp)
                                        @if(!$kp->parent_id)
                                            <option value="{{ $kp->id }}">{{ $kp->nama }}</option>
                                        @endif
                                    @endforeach
                                </select>
                            </div>
                        @endif
                    </div>
                @endif

                <!-- 3. Kualitas: Ubah Brand Part Induk -->
                @if($masterProdukSubTab === 'kualitas')
                    <div class="p-3.5 rounded-2xl bg-slate-50 dark:bg-slate-800/40 border border-slate-200 dark:border-slate-700/60 space-y-2.5">
                        <label class="flex items-center gap-2 text-xs font-semibold text-slate-900 dark:text-white cursor-pointer select-none">
                            <input type="checkbox" wire:model.live="batchEditForm.ubah_brand" class="w-4 h-4 rounded text-up-primary accent-up-primary cursor-pointer" />
                            <span>Ubah Brand Part Induk</span>
                        </label>
                        @if($batchEditForm['ubah_brand'])
                            <div class="pl-6 pt-1">
                                <select wire:model="batchEditForm.brand_id" class="ui-input w-full text-xs font-medium">
                                    <option value="">&mdash; Universal (Semua Brand) &mdash;</option>
                                    @foreach($brandList as $bp)
                                        <option value="{{ $bp->id }}">{{ $bp->nama }}</option>
                                    @endforeach
                                </select>
                            </div>
                        @endif
                    </div>
                @endif

                <!-- 4. Tipe HP: Ubah Merek HP -->
                @if($masterProdukSubTab === 'tipe_hp')
                    <div class="p-3.5 rounded-2xl bg-slate-50 dark:bg-slate-800/40 border border-slate-200 dark:border-slate-700/60 space-y-2.5">
                        <label class="flex items-center gap-2 text-xs font-semibold text-slate-900 dark:text-white cursor-pointer select-none">
                            <input type="checkbox" wire:model.live="batchEditForm.ubah_merk" class="w-4 h-4 rounded text-up-primary accent-up-primary cursor-pointer" />
                            <span>Ubah Merek Perangkat Smartphone</span>
                        </label>
                        @if($batchEditForm['ubah_merk'])
                            <div class="pl-6 pt-1 space-y-2">
                                <select wire:model="batchEditForm.merk" class="ui-input w-full text-xs font-medium">
                                    <option value="">&mdash; Pilih Merek &mdash;</option>
                                    @foreach($merekHpOptions as $m)
                                        <option value="{{ $m }}">{{ $m }}</option>
                                    @endforeach
                                </select>
                                <input type="text" wire:model="batchEditForm.merk" placeholder="Atau ketik merek baru..." class="ui-input w-full text-xs font-medium" />
                            </div>
                        @endif
                    </div>
                @endif
            </div>

            <div class="flex gap-2.5 sm:gap-3 pt-3 sm:pt-4 border-t border-slate-200 dark:border-slate-800 mt-4 sm:mt-5 flex-shrink-0">
                <x-ui.button type="button" variant="secondary" wire:click="$set('showBatchEditModal', false)" class="flex-1 justify-center">Batal</x-ui.button>
                <x-ui.button type="button" variant="primary" wire:click="simpanBatchEdit" class="flex-1 justify-center">Terapkan Perubahan</x-ui.button>
            </div>
        </x-ui.card>
    </div>
@endteleport
@endif

{{-- MODAL POPUP: IMPORT ATRIBUT PER TARGET SUB-TAB --}}
@if($showAtributImportModal)
@teleport('body')
    <div class="fixed inset-0 z-50 flex items-center justify-center bg-slate-950/60 p-4 overflow-y-auto" role="dialog" aria-modal="true" aria-labelledby="modal-atribut-import-title">
        <x-ui.card class="w-full max-w-2xl p-6 relative max-h-[92vh] flex flex-col my-auto">
            <div class="flex items-center justify-between pb-4 mb-4 border-b border-slate-200 dark:border-slate-800 flex-shrink-0">
                <div>
                    <h3 id="modal-atribut-import-title" class="text-base font-bold text-slate-900 dark:text-white">
                        Import Master Atribut: <span class="text-emerald-600 dark:text-emerald-400 uppercase">{{ $atributTarget }}</span>
                    </h3>
                    <p class="text-xs text-slate-500 dark:text-slate-400">Unggah berkas Excel (.xlsx) atau CSV untuk sub-tab {{ $atributTarget }}.</p>
                </div>
                <button type="button" wire:click="closeAtributImportModal" class="p-1.5 rounded-xl hover:bg-slate-100 dark:hover:bg-slate-800 text-slate-400 hover:text-slate-900 dark:hover:text-white transition-colors cursor-pointer" aria-label="Tutup">
                    <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/></svg>
                </button>
            </div>

            <div class="space-y-4 overflow-y-auto flex-1 pr-1">
                @if($atributStep === 'upload')
                    <div class="flex items-center justify-between p-3 rounded-2xl bg-slate-50 dark:bg-slate-800/40 border border-slate-200 dark:border-slate-700/60">
                        <div>
                            <span class="text-xs font-semibold text-slate-900 dark:text-white block">Gunakan Template Standar</span>
                            <span class="text-xs text-slate-500 dark:text-slate-400">Gunakan kolom header yang sesuai agar data tervalidasi otomatis.</span>
                        </div>
                        <x-ui.button type="button" variant="secondary" wire:click="downloadTemplateAtributTarget('{{ $atributTarget }}')" class="text-xs">
                            Unduh Template .xlsx
                        </x-ui.button>
                    </div>

                    <div class="relative overflow-hidden p-6 rounded-2xl border-2 border-dashed {{ $atributFile ? 'border-emerald-500 bg-emerald-500/5' : 'border-slate-300 dark:border-slate-700 bg-slate-50 dark:bg-slate-800/30' }} hover:border-up-primary transition-colors text-center space-y-2 cursor-pointer group">
                        <input type="file" wire:model="atributFile" accept=".xlsx,.xls,.csv" class="absolute inset-0 w-full h-full opacity-0 cursor-pointer z-10" />

                        @if($atributFile)
                            <div class="w-10 h-10 rounded-full bg-emerald-500/15 text-emerald-500 mx-auto flex items-center justify-center">
                                <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"/></svg>
                            </div>
                            <div class="font-bold text-xs text-slate-900 dark:text-white">{{ $atributFile->getClientOriginalName() }}</div>
                            <div class="text-xs text-slate-500 dark:text-slate-400">{{ number_format($atributFile->getSize() / 1024, 1) }} KB — Siap dipratinjau</div>
                            <x-ui.badge variant="success">Klik untuk ganti file</x-ui.badge>
                        @else
                            <div class="w-10 h-10 rounded-full bg-up-primary/10 text-up-primary mx-auto flex items-center justify-center">
                                <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M7 16a4 4 0 01-.88-7.903A5 5 0 1115.9 6L16 6a5 5 0 011 9.9M15 13l-3-3m0 0l-3 3m3-3v12"/></svg>
                            </div>
                            <div class="font-bold text-xs text-slate-900 dark:text-white">Pilih atau Seret Berkas ke Sini</div>
                            <p class="text-xs text-slate-500 dark:text-slate-400">Mendukung file .xlsx dan .csv (maks 5 MB)</p>
                            <x-ui.badge variant="info">Pilih Berkas...</x-ui.badge>
                        @endif
                    </div>

                    @error('atributFile')
                        <p class="text-xs text-rose-500 font-semibold">{{ $message }}</p>
                    @enderror

                    <x-ui.button type="button" variant="primary" wire:click="previewImportAtribut" wire:loading.attr="disabled" class="w-full justify-center py-2.5 text-xs">
                        <span wire:loading.remove wire:target="previewImportAtribut">Pratinjau Data {{ ucfirst($atributTarget) }}</span>
                        <span wire:loading wire:target="previewImportAtribut">Membaca &amp; Memvalidasi...</span>
                    </x-ui.button>
                @elseif($atributStep === 'preview')
                    <div class="grid grid-cols-2 sm:grid-cols-4 gap-3">
                        <div class="p-3 rounded-xl bg-slate-50 dark:bg-slate-800/40 border border-slate-200 dark:border-slate-700/60 space-y-0.5">
                            <div class="text-xs uppercase font-bold text-slate-500 dark:text-slate-400">Total Baris</div>
                            <div class="text-xl font-black text-slate-900 dark:text-white tabular-nums">{{ $atributPreview['total_baris'] ?? 0 }}</div>
                        </div>
                        <div class="p-3 rounded-xl bg-emerald-500/10 border border-emerald-500/30 space-y-0.5">
                            <div class="text-xs uppercase font-bold text-emerald-600 dark:text-emerald-400">Data Baru</div>
                            <div class="text-xl font-black text-emerald-600 dark:text-emerald-400 tabular-nums">{{ collect($atributPreview['summary'] ?? [])->sum('baru') }}</div>
                        </div>
                        <div class="p-3 rounded-xl bg-up-primary/10 border border-up-primary/30 space-y-0.5">
                            <div class="text-xs uppercase font-bold text-up-primary">Update</div>
                            <div class="text-xl font-black text-up-primary tabular-nums">{{ collect($atributPreview['summary'] ?? [])->sum('update') }}</div>
                        </div>
                        <div class="p-3 rounded-xl bg-rose-500/10 border border-rose-500/30 space-y-0.5">
                            <div class="text-xs uppercase font-bold text-rose-600 dark:text-rose-400">Error</div>
                            <div class="text-xl font-black text-rose-600 dark:text-rose-400 tabular-nums">{{ $atributPreview['total_error'] ?? 0 }}</div>
                        </div>
                    </div>

                    <div class="rounded-2xl border border-slate-200 dark:border-slate-800 overflow-hidden max-h-60 overflow-y-auto">
                        <table class="w-full text-left text-xs text-slate-700 dark:text-slate-200 whitespace-nowrap">
                            <thead class="text-slate-500 dark:text-slate-400 bg-slate-100 dark:bg-slate-950 uppercase text-xs sticky top-0 border-b border-slate-200 dark:border-slate-800">
                                <tr>
                                    <th class="py-2 px-3">Status</th>
                                    <th class="py-2 px-3">Nama / Kode</th>
                                    <th class="py-2 px-3">Keterangan</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-slate-100 dark:divide-slate-800">
                                @php
                                    $items = [];
                                    if (!empty($atributTarget) && isset($atributPreview['items'][$atributTarget])) {
                                        $items = $atributPreview['items'][$atributTarget];
                                    } else {
                                        foreach ($atributPreview['items'] ?? [] as $tItems) {
                                            if (!empty($tItems)) { $items = array_merge($items, $tItems); }
                                        }
                                    }
                                @endphp
                                @forelse($items as $row)
                                    <tr class="hover:bg-slate-50 dark:hover:bg-slate-800/40">
                                        <td class="py-2 px-3">
                                            @if(($row['status'] ?? '') === 'baru')
                                                <x-ui.badge variant="success">Baru</x-ui.badge>
                                            @elseif(($row['status'] ?? '') === 'update')
                                                <x-ui.badge variant="info">Update</x-ui.badge>
                                            @else
                                                <x-ui.badge variant="danger">Error</x-ui.badge>
                                            @endif
                                        </td>
                                        <td class="py-2 px-3 font-semibold text-slate-900 dark:text-white">
                                            {{ $row['nama'] ?? $row['kode'] ?? $row['sub_kategori'] ?? $row['kategori_utama'] ?? '-' }}
                                        </td>
                                        <td class="py-2 px-3 text-xs text-slate-500 dark:text-slate-400">
                                            {{ $row['pesan'] ?? ($row['keterangan'] ?? '-') }}
                                        </td>
                                    </tr>
                                @empty
                                    <tr>
                                        <td colspan="3" class="py-6 text-center text-slate-500 text-xs">Tidak ada data untuk dipratinjau.</td>
                                    </tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>

                    <div class="flex items-center gap-3 pt-3 border-t border-slate-200 dark:border-slate-800">
                        <x-ui.button type="button" variant="secondary" wire:click="cancelImportAtribut" class="flex-1 justify-center">
                            Pilih File Lain
                        </x-ui.button>
                        <x-ui.button type="button" variant="primary" wire:click="commitImportAtribut" class="flex-1 justify-center">
                            Simpan &amp; Terapkan Data ({{ $atributPreview['total_valid'] ?? 0 }})
                        </x-ui.button>
                    </div>
                @elseif($atributStep === 'selesai')
                    <div class="py-8 text-center space-y-3">
                        <div class="w-12 h-12 rounded-full bg-emerald-500/15 text-emerald-500 mx-auto flex items-center justify-center">
                            <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"/></svg>
                        </div>
                        <h4 class="text-base font-bold text-slate-900 dark:text-white">Import Berhasil Diselesaikan!</h4>
                        <p class="text-xs text-slate-500 dark:text-slate-400 max-w-md mx-auto">
                            Seluruh data master atribut {{ $atributTarget }} telah disimpan dan disinkronkan ke database sistem.
                        </p>
                        <x-ui.button type="button" variant="primary" wire:click="closeAtributImportModal" class="justify-center">
                            Tutup
                        </x-ui.button>
                    </div>
                @endif
            </div>
        </x-ui.card>
    </div>
@endteleport
@endif
