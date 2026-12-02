@php
    $gudangOptions = [];
    foreach ($gudangs as $g) {
        $gudangOptions[] = [
            'value' => (string) $g->id,
            'label' => $g->nama . ' (' . $g->kode . ')',
        ];
    }

    $rakOptions = [];
    foreach ($raks as $rk) {
        if (!$filterGudangId || $rk->gudang_id == $filterGudangId) {
            $rakOptions[] = [
                'value' => (string) $rk->id,
                'label' => $rk->nama . ' (' . $rk->kode . ')',
                'group' => $rk->gudang?->nama ?? null,
            ];
        }
    }
@endphp

<div x-data="{
        stokViewMode: localStorage.getItem('ute-stok-view-mode') || 'table',
        setStokView(mode) {
            this.stokViewMode = mode;
            try { localStorage.setItem('ute-stok-view-mode', mode); } catch (e) {}
        }
     }">
    <div class="space-y-4">
        {{-- Filter Bar --}}
        <div class="flex flex-col sm:flex-row gap-3">
            <div class="flex-1">
                <x-ui.barcode-scan-input
                    placeholder="Scan Barcode / ketik nama, brand, SKU, tipe HP..."
                    model="search"
                    title="Scan Barcode Inventori Stok"
                />
            </div>

            <div class="w-full sm:w-64">
                <x-ui.searchable-select
                    model="filterGudangId"
                    :options="$gudangOptions"
                    placeholder="Semua Gudang"
                    searchPlaceholder="Cari gudang..."
                />
            </div>

            <div class="w-full sm:w-56">
                <x-ui.searchable-select
                    model="filterRakId"
                    :options="$rakOptions"
                    placeholder="Semua Rak"
                    searchPlaceholder="Cari rak..."
                />
            </div>

            {{-- Export & View Mode Switcher --}}
            <div class="flex items-center gap-2 overflow-x-auto scrollbar-none py-1 -my-1 flex-nowrap sm:flex-wrap">
                @can('laporan.cabang')
                    <button type="button" wire:click="exportLaporan('xlsx')" class="px-3 py-2 rounded-xl bg-up-bg-muted hover:bg-up-bg-hover border border-up-border text-up-text font-bold text-[11px] whitespace-nowrap cursor-pointer transition-[transform,background-color] active:scale-[0.97] min-h-[44px] shrink-0">Export Excel</button>
                    <button type="button" wire:click="exportLaporan('csv')" class="px-3 py-2 rounded-xl bg-up-bg-muted hover:bg-up-bg-hover border border-up-border text-up-text font-bold text-[11px] whitespace-nowrap cursor-pointer transition-[transform,background-color] active:scale-[0.97] min-h-[44px] shrink-0">Export CSV</button>
                @endcan

                <div class="inline-flex items-center p-1 rounded-xl bg-up-bg-muted border border-up-border ml-auto shrink-0">
                    <button
                        type="button"
                        @click="setStokView('table')"
                        :class="stokViewMode === 'table' ? 'bg-up-primary text-white shadow-sm font-bold' : 'text-up-text-secondary hover:text-up-text'"
                        class="px-3 py-1.5 min-h-[36px] rounded-lg text-xs inline-flex items-center gap-1.5 transition-[background-color,color] duration-150 cursor-pointer"
                        title="Tampilan Tabel"
                    >
                        <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" stroke-width="1.75" viewBox="0 0 24 24" aria-hidden="true">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M4 6h16M4 12h16M4 18h16" />
                        </svg>
                        <span>Tabel</span>
                    </button>
                    <button
                        type="button"
                        @click="setStokView('grid')"
                        :class="stokViewMode === 'grid' ? 'bg-up-primary text-white shadow-sm font-bold' : 'text-up-text-secondary hover:text-up-text'"
                        class="px-3 py-1.5 min-h-[36px] rounded-lg text-xs inline-flex items-center gap-1.5 transition-[background-color,color] duration-150 cursor-pointer"
                        title="Tampilan Grid Kartu"
                    >
                        <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" stroke-width="1.75" viewBox="0 0 24 24" aria-hidden="true">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M4 6a2 2 0 012-2h2a2 2 0 012 2v2a2 2 0 01-2 2H6a2 2 0 01-2-2V6zM14 6a2 2 0 012-2h2a2 2 0 012 2v2a2 2 0 01-2 2h-2a2 2 0 01-2-2V6zM4 16a2 2 0 012-2h2a2 2 0 012 2v2a2 2 0 01-2 2H6a2 2 0 01-2-2v-2zM14 16a2 2 0 012-2h2a2 2 0 012 2v2a2 2 0 01-2 2h-2a2 2 0 01-2-2v-2z" />
                        </svg>
                        <span>Grid</span>
                    </button>
                </div>
            </div>
        </div>

        {{-- 1. Table View --}}
        <div x-show="stokViewMode === 'table'">
            <x-ui.data-table :headers="['Produk & SKU', 'Kategori', 'Kompatibilitas', 'Gudang', 'Lokasi Rak', 'Harga Retail', 'Stok', 'Status', '']">
                @forelse($stokItems as $stok)
                    <tr class="hover:bg-up-bg-hover transition-colors">
                        <td class="py-3.5 px-4 font-semibold text-up-text">
                            <div>{{ $stok->produk?->nama }}</div>
                            @if($stok->skuVariant)
                                <span class="text-[11px] font-mono text-up-text-muted">{{ $stok->skuVariant->sku }} ({{ $stok->skuVariant->nama_varian }})</span>
                            @endif
                        </td>
                        <td class="py-3.5 px-4 text-up-text-secondary text-xs uppercase">{{ $stok->produk?->kategori ?? '-' }}</td>
                        <td class="py-3.5 px-4 text-up-text-secondary text-xs">{{ $stok->produk?->brand_kompatibel }} {{ $stok->produk?->model_kompatibel }}</td>
                        <td class="py-3.5 px-4 text-up-text-secondary text-xs font-medium">{{ $stok->gudang?->nama }}</td>
                        <td class="py-3.5 px-4 text-xs font-mono">
                            @if($stok->rak)
                                <span class="px-2 py-0.5 rounded-lg bg-up-primary/10 text-up-primary border border-up-primary/25 font-bold inline-flex items-center gap-1">
                                    <svg class="w-3 h-3 shrink-0" fill="none" stroke="currentColor" stroke-width="1.75" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M7 7h.01M7 3h5c.512 0 1.024.195 1.414.586l7 7a2 2 0 010 2.828l-7 7a2 2 0 01-2.828 0l-7-7A1.994 1.994 0 013 12V7a4 4 0 014-4z"/></svg>
                                    <span>{{ $stok->rak->nama }} ({{ $stok->rak->kode }})</span>
                                </span>
                            @else
                                <span class="text-up-text-muted italic text-[11px]">— Belum diset</span>
                            @endif
                            <button type="button" wire:click="bukaUbahRak({{ $stok->id }})" class="ml-1.5 text-[11px] text-up-text-secondary hover:text-up-primary underline cursor-pointer py-1 px-1" title="Ubah Lokasi Rak">Ubah</button>
                        </td>
                        <td class="py-3.5 px-4 text-up-text font-semibold tabular-nums font-mono text-xs">
                            Rp {{ number_format($stok->produk?->harga_jual_retail ?? 0, 0, ',', '.') }}
                        </td>
                        <td class="py-3.5 px-4 font-bold text-up-text tabular-nums font-mono text-sm">
                            {{ $stok->jumlah }}
                        </td>
                        <td class="py-3.5 px-4">
                            <x-ui.stock-gauge :stok="$stok->jumlah" :min="$stok->jumlah_minimum" />
                        </td>
                        <td class="py-3.5 px-4 text-right">
                            @can('lihat-audit-log')
                                <button type="button" wire:click="bukaRiwayat('stok', {{ $stok->id }})" class="px-3 py-1.5 min-h-[32px] rounded-lg bg-up-bg-muted hover:bg-up-bg-hover border border-up-border text-up-text font-bold text-[11px] cursor-pointer">Riwayat</button>
                            @endcan
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="9" class="py-12 text-center text-up-text-muted">
                            <x-ui.empty-state
                                title="Tidak Ada Item Stok"
                                description="Tidak ada item stok yang cocok dengan kriteria pencarian atau gudang yang dipilih."
                            />
                        </td>
                    </tr>
                @endforelse

                <x-slot:mobileCards>
                    @foreach($stokItems as $stok)
                        <div class="p-3.5 rounded-xl bg-up-bg-muted border border-up-border space-y-2">
                            <div class="flex items-start justify-between gap-2">
                                <div class="min-w-0">
                                    <h3 class="font-bold text-up-text text-xs leading-snug">{{ $stok->produk?->nama }}</h3>
                                    <span class="text-[11px] text-up-text-muted">{{ $stok->produk?->brand_kompatibel }} {{ $stok->produk?->model_kompatibel }}</span>
                                </div>
                                <x-ui.stock-gauge :stok="$stok->jumlah" :min="$stok->jumlah_minimum" />
                            </div>
                            <div class="flex justify-between items-center text-xs pt-2 border-t border-up-border">
                                <span class="text-up-text-secondary">{{ $stok->gudang?->nama }}</span>
                                <div class="flex items-center gap-2 font-mono text-[11px]">
                                    <span class="{{ $stok->rak ? 'text-up-primary font-bold' : 'text-up-text-muted' }}">
                                        {{ $stok->rak ? $stok->rak->nama . ' (' . $stok->rak->kode . ')' : '— Belum diset' }}
                                    </span>
                                    <button type="button" wire:click="bukaUbahRak({{ $stok->id }})" class="min-h-[36px] px-2 text-[11px] text-up-primary font-semibold underline cursor-pointer">Ubah</button>
                                </div>
                            </div>
                            <div class="flex justify-between items-center text-xs">
                                <span class="text-up-text-secondary">Harga Retail:</span>
                                <span class="font-bold text-up-text font-mono tabular-nums">Rp {{ number_format($stok->produk?->harga_jual_retail ?? 0, 0, ',', '.') }}</span>
                            </div>
                        </div>
                    @endforeach
                </x-slot:mobileCards>

                <x-slot:pagination>
                    {{ $stokItems->links() }}
                </x-slot:pagination>
            </x-ui.data-table>
        </div>

        {{-- 2. Grid Card View --}}
        <div x-show="stokViewMode === 'grid'" x-cloak class="space-y-4">
            <div class="grid grid-cols-1 xxs:grid-cols-2 md:grid-cols-3 lg:grid-cols-4 gap-3">
                @forelse($stokItems as $stok)
                    <div class="bg-up-bg-surface p-3.5 rounded-2xl flex flex-col justify-between border border-up-border hover:border-up-border-strong transition-colors shadow-xs">
                        <div class="space-y-2">
                            <div class="flex items-start justify-between gap-2">
                                <div class="min-w-0">
                                    <h3 class="font-bold text-up-text text-xs leading-snug line-clamp-2" title="{{ $stok->produk?->nama }}">
                                        {{ $stok->produk?->nama }}
                                    </h3>
                                    @if($stok->skuVariant)
                                        <span class="text-[11px] font-mono text-up-text-muted block truncate">{{ $stok->skuVariant->sku }}</span>
                                    @endif
                                </div>
                                <x-ui.stock-gauge :stok="$stok->jumlah" :min="$stok->jumlah_minimum" />
                            </div>

                            <div class="text-[11px] text-up-text-secondary space-y-1">
                                <div class="flex items-center justify-between gap-2">
                                    <span>Gudang:</span>
                                    <span class="font-semibold text-up-text truncate">{{ $stok->gudang?->nama ?? '-' }}</span>
                                </div>
                                <div class="flex items-center justify-between gap-2">
                                    <span>Lokasi Rak:</span>
                                    <span class="font-mono text-[11px] {{ $stok->rak ? 'text-up-primary font-bold' : 'text-up-text-muted' }}">
                                        {{ $stok->rak ? $stok->rak->kode : 'Tanpa Rak' }}
                                    </span>
                                </div>
                                <div class="flex items-center justify-between pt-1 border-t border-up-border">
                                    <span>Harga Retail:</span>
                                    <span class="font-bold text-up-text font-mono tabular-nums">
                                        Rp {{ number_format($stok->produk?->harga_jual_retail ?? 0, 0, ',', '.') }}
                                    </span>
                                </div>
                            </div>
                        </div>

                        <div class="pt-2.5 mt-2.5 border-t border-up-border flex items-center justify-between gap-2">
                            <button type="button" wire:click="bukaUbahRak({{ $stok->id }})" class="px-3 py-1.5 min-h-[36px] rounded-lg bg-up-bg-muted hover:bg-up-bg-hover text-up-text text-[11px] font-semibold border border-up-border cursor-pointer">
                                Ubah Rak
                            </button>
                            @can('lihat-audit-log')
                                <button type="button" wire:click="bukaRiwayat('stok', {{ $stok->id }})" class="px-3 py-1.5 min-h-[36px] rounded-lg bg-up-primary/10 hover:bg-up-primary/20 text-up-primary text-[11px] font-bold border border-up-primary/25 cursor-pointer">
                                    Riwayat
                                </button>
                            @endcan
                        </div>
                    </div>
                @empty
                    <div class="col-span-full py-12">
                        <x-ui.empty-state
                            title="Tidak Ada Item Stok"
                            description="Tidak ada item stok yang cocok dengan kriteria pencarian atau gudang yang dipilih."
                        />
                    </div>
                @endforelse
            </div>

            <div class="p-3 sm:p-4 rounded-2xl bg-up-bg-surface border border-up-border">
                {{ $stokItems->links() }}
            </div>
        </div>
    </div>

    {{-- MODAL: ATUR RAK [T-12] --}}
    @if($showRakModal)
        <x-ui.modal wire:model="showRakModal" :title="$editRakId ? 'Edit Rak (Bin)' : 'Manajemen Rak (Bin)'" maxWidth="lg">
            <div class="space-y-4">
                <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                    <div>
                        <label class="block text-xs font-semibold text-up-text-secondary mb-1">Gudang *</label>
                        <select wire:model="rakForm.gudang_id" class="w-full px-3 py-2.5 min-h-[44px] rounded-xl bg-up-bg-muted border border-up-border text-up-text text-base sm:text-xs">
                            @foreach($gudangs as $g)
                                <option value="{{ $g->id }}">{{ $g->nama }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div>
                        <label class="block text-xs font-semibold text-up-text-secondary mb-1">Kode Rak *</label>
                        <input type="text" wire:model="rakForm.kode" class="w-full px-3 py-2.5 min-h-[44px] rounded-xl bg-up-bg-muted border border-up-border text-up-text text-base sm:text-xs font-mono" placeholder="RAK-A1" />
                    </div>
                    <div>
                        <label class="block text-xs font-semibold text-up-text-secondary mb-1">Nama / Label</label>
                        <input type="text" wire:model="rakForm.nama" class="w-full px-3 py-2.5 min-h-[44px] rounded-xl bg-up-bg-muted border border-up-border text-up-text text-base sm:text-xs" placeholder="Rak LCD &amp; Baterai" />
                    </div>
                    <div>
                        <label class="block text-xs font-semibold text-up-text-secondary mb-1">Zona</label>
                        <input type="text" wire:model="rakForm.zona" class="w-full px-3 py-2.5 min-h-[44px] rounded-xl bg-up-bg-muted border border-up-border text-up-text text-base sm:text-xs" placeholder="A" />
                    </div>
                </div>

                <div class="flex gap-2">
                    @if($editRakId)
                        <button type="button" wire:click="$set('editRakId', null); $set('rakForm', ['gudang_id' => null, 'nama' => '', 'kode' => '', 'zona' => ''])" class="px-4 py-2.5 min-h-[44px] rounded-xl bg-up-bg-muted border border-up-border text-up-text-secondary hover:text-up-text font-semibold text-xs cursor-pointer">Batal</button>
                    @endif
                    <button type="button" wire:click="simpanRak" class="flex-1 py-2.5 min-h-[44px] rounded-xl bg-up-primary hover:bg-up-primary-dark text-white font-bold text-xs cursor-pointer transition-colors">
                        {{ $editRakId ? 'Simpan Perubahan Rak' : '+ Tambah Rak' }}
                    </button>
                </div>

                <div class="space-y-2 pt-2 border-t border-up-border">
                    <p class="text-xs font-bold text-up-text-secondary uppercase">Rak Terdaftar</p>
                    <div class="space-y-1.5 max-h-60 overflow-y-auto pr-1">
                        @forelse($raks as $rk)
                            <div class="flex items-center justify-between py-2 px-3 rounded-xl bg-up-bg-muted border border-up-border text-xs gap-2">
                                <div class="flex items-center gap-2 min-w-0 flex-wrap">
                                    <span class="font-mono text-up-primary font-bold">{{ $rk->kode }}</span>
                                    <span class="text-up-text font-medium">{{ $rk->nama }}</span>
                                    <span class="text-up-text-muted text-[11px]">({{ $rk->gudang?->nama }})</span>
                                </div>
                                <div class="flex items-center gap-1.5 shrink-0">
                                    <button type="button" wire:click="editRak({{ $rk->id }})" class="w-9 h-9 rounded-lg bg-up-bg-surface hover:bg-up-bg-hover border border-up-border text-up-text flex items-center justify-center cursor-pointer" title="Edit Rak" aria-label="Edit Rak {{ $rk->kode }}">
                                        <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="1.75" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z"/></svg>
                                    </button>
                                    <button type="button" wire:click="hapusRak({{ $rk->id }})" wire:confirm="Yakin ingin menghapus rak '{{ $rk->kode }}'?" class="w-9 h-9 rounded-lg bg-up-red/10 hover:bg-up-red/20 text-up-red border border-up-red/25 flex items-center justify-center cursor-pointer" title="Hapus Rak" aria-label="Hapus Rak {{ $rk->kode }}">
                                        <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="1.75" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"/></svg>
                                    </button>
                                </div>
                            </div>
                        @empty
                            <p class="text-xs text-up-text-muted text-center py-4">Belum ada rak.</p>
                        @endforelse
                    </div>
                </div>
            </div>
        </x-ui.modal>
    @endif

    {{-- MODAL: UBAH LOKASI RAK STOK ITEM --}}
    @if($showUbahRakModal)
        <x-ui.modal wire:model="showUbahRakModal" title="Atur Lokasi Rak" :subtitle="$ubahRakProdukNama . ' — ' . $ubahRakGudangNama" maxWidth="md">
            <div class="space-y-4">
                <div>
                    <label class="block text-xs font-semibold text-up-text-secondary mb-1.5">Pilih Rak / Bin Penempatan</label>
                    <select wire:model="selectedRakId" class="w-full px-3.5 py-2.5 min-h-[44px] rounded-xl text-base sm:text-xs font-mono bg-up-bg-muted text-up-text border border-up-border">
                        <option value="">— Tanpa Rak (Kosong) —</option>
                        @foreach($ubahRakPilihan as $r)
                            <option value="{{ $r['id'] }}">{{ $r['nama'] }} ({{ $r['kode'] }})</option>
                        @endforeach
                    </select>
                </div>

                <div class="flex gap-3 pt-2">
                    <button type="button" wire:click="$set('showUbahRakModal', false)" class="flex-1 py-2.5 min-h-[44px] rounded-xl bg-up-bg-muted border border-up-border hover:bg-up-bg-hover text-up-text-secondary hover:text-up-text font-semibold text-xs cursor-pointer">Batal</button>
                    <button type="button" wire:click="simpanUbahRak" class="flex-1 py-2.5 min-h-[44px] rounded-xl bg-up-primary hover:bg-up-primary-dark text-white font-bold text-xs cursor-pointer">Simpan Lokasi</button>
                </div>
            </div>
        </x-ui.modal>
    @endif

    @include('partials.riwayat-modal')
</div>
