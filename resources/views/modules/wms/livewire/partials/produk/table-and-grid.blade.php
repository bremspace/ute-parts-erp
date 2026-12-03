@php
    $sortArrow = function (string $col) use ($sortBy, $sortDir) {
        if ($sortBy === $col) {
            return $sortDir === 'asc' ? '↑' : '↓';
        }
        return '↕';
    };
@endphp

<div class="ui-v2 space-y-4">
    {{-- MODE TABEL DESKTOP & MOBILE CARDS --}}
    <div x-show="wmsViewMode === 'table'">
        <x-ui.data-table>
            <x-slot:thead>
                <tr>
                    <th class="py-3 px-3 w-10">
                        <input
                            type="checkbox"
                            wire:model.live="selectAll"
                            aria-label="Pilih semua di halaman ini"
                            class="w-4 h-4 rounded border-up-border bg-up-bg-muted text-up-primary focus:ring-up-primary cursor-pointer"
                        >
                    </th>
                    <th class="py-3 px-3 min-w-[240px]">
                        <button type="button" wire:click="sortByColumn('nama')" class="inline-flex items-center gap-1.5 font-semibold text-up-text-secondary hover:text-up-primary cursor-pointer">
                            <span>Produk</span>
                            <span class="text-xs {{ $sortBy === 'nama' ? 'text-up-primary font-bold' : 'text-up-text-muted' }}">{{ $sortArrow('nama') }}</span>
                        </button>
                    </th>
                    @if($visibleColumns['kategori'] ?? false)
                        <th class="py-3 px-3 min-w-[130px]">
                            <button type="button" wire:click="sortByColumn('kategori')" class="inline-flex items-center gap-1.5 font-semibold text-up-text-secondary hover:text-up-primary cursor-pointer">
                                <span>Kategori</span>
                                <span class="text-xs {{ $sortBy === 'kategori' ? 'text-up-primary font-bold' : 'text-up-text-muted' }}">{{ $sortArrow('kategori') }}</span>
                            </button>
                        </th>
                    @endif
                    @if($visibleColumns['brand'] ?? false)
                        <th class="py-3 px-3 min-w-[130px]">
                            <button type="button" wire:click="sortByColumn('brand')" class="inline-flex items-center gap-1.5 font-semibold text-up-text-secondary hover:text-up-primary cursor-pointer">
                                <span>Brand & Kualitas</span>
                                <span class="text-xs {{ $sortBy === 'brand' ? 'text-up-primary font-bold' : 'text-up-text-muted' }}">{{ $sortArrow('brand') }}</span>
                            </button>
                        </th>
                    @endif
                    @if($visibleColumns['kompatibilitas'] ?? false)
                        <th class="py-3 px-3 min-w-[150px] text-up-text-secondary font-semibold">Kompatibilitas</th>
                    @endif
                    @if($visibleColumns['supplier'] ?? false)
                        <th class="py-3 px-3 min-w-[130px] text-up-text-secondary font-semibold">Supplier</th>
                    @endif
                    @if($visibleColumns['sku'] ?? true)
                        <th class="py-3 px-3 min-w-[135px]">
                            <button type="button" wire:click="sortByColumn('sku')" class="inline-flex items-center gap-1.5 font-semibold text-up-text-secondary hover:text-up-primary cursor-pointer">
                                <span>SKU / Barcode</span>
                                <span class="text-xs {{ $sortBy === 'sku' ? 'text-up-primary font-bold' : 'text-up-text-muted' }}">{{ $sortArrow('sku') }}</span>
                            </button>
                        </th>
                    @endif
                    @if($visibleColumns['harga_beli'] ?? false)
                        <th class="py-3 px-3 min-w-[125px]">
                            <button type="button" wire:click="sortByColumn('harga_beli')" class="inline-flex items-center gap-1.5 font-semibold text-up-text-secondary hover:text-up-primary cursor-pointer">
                                <span>Harga Beli</span>
                                <span class="text-xs {{ $sortBy === 'harga_beli' ? 'text-up-primary font-bold' : 'text-up-text-muted' }}">{{ $sortArrow('harga_beli') }}</span>
                            </button>
                        </th>
                    @endif
                    @if($visibleColumns['harga_jual'] ?? true)
                        <th class="py-3 px-3 min-w-[135px]">
                            <button type="button" wire:click="sortByColumn('harga_jual')" class="inline-flex items-center gap-1.5 font-semibold text-up-text-secondary hover:text-up-primary cursor-pointer">
                                <span>Harga ({{ $labelTierAktif }})</span>
                                <span class="text-xs {{ in_array($sortBy, ['harga_jual', 'harga_jual_retail']) ? 'text-up-primary font-bold' : 'text-up-text-muted' }}">{{ $sortArrow('harga_jual') }}</span>
                            </button>
                        </th>
                    @endif
                    @if($visibleColumns['stok'] ?? true)
                        <th class="py-3 px-3 min-w-[120px]">
                            <button type="button" wire:click="sortByColumn('stok')" class="inline-flex items-center gap-1.5 font-semibold text-up-text-secondary hover:text-up-primary cursor-pointer">
                                <span>Stok Total</span>
                                <span class="text-xs {{ $sortBy === 'stok' ? 'text-up-primary font-bold' : 'text-up-text-muted' }}">{{ $sortArrow('stok') }}</span>
                            </button>
                        </th>
                    @endif
                    @if($visibleColumns['gudang'] ?? true)
                        <th class="py-3 px-3 min-w-[140px] text-up-text-secondary font-semibold">Gudang &amp; Rak</th>
                    @endif
                    @if($visibleColumns['reorder'] ?? false)
                        <th class="py-3 px-3 min-w-[125px]">
                            <button type="button" wire:click="sortByColumn('reorder_point')" class="inline-flex items-center gap-1.5 font-semibold text-up-text-secondary hover:text-up-primary cursor-pointer">
                                <span>Parameter ROP</span>
                                <span class="text-xs {{ $sortBy === 'reorder_point' ? 'text-up-primary font-bold' : 'text-up-text-muted' }}">{{ $sortArrow('reorder_point') }}</span>
                            </button>
                        </th>
                    @endif
                    @if($visibleColumns['spesifikasi'] ?? false)
                        <th class="py-3 px-3 min-w-[115px]">
                            <button type="button" wire:click="sortByColumn('kondisi')" class="inline-flex items-center gap-1.5 font-semibold text-up-text-secondary hover:text-up-primary cursor-pointer">
                                <span>Spesifikasi</span>
                                <span class="text-xs {{ in_array($sortBy, ['kondisi', 'satuan']) ? 'text-up-primary font-bold' : 'text-up-text-muted' }}">{{ $sortArrow('kondisi') }}</span>
                            </button>
                        </th>
                    @endif
                    @if($visibleColumns['status'] ?? false)
                        <th class="py-3 px-3 min-w-[100px]">
                            <button type="button" wire:click="sortByColumn('status')" class="inline-flex items-center gap-1.5 font-semibold text-up-text-secondary hover:text-up-primary cursor-pointer">
                                <span>Status</span>
                                <span class="text-xs {{ in_array($sortBy, ['status', 'is_active']) ? 'text-up-primary font-bold' : 'text-up-text-muted' }}">{{ $sortArrow('status') }}</span>
                            </button>
                        </th>
                    @endif
                    @if($visibleColumns['aksi'] ?? true)
                        <th class="py-3 px-3 text-right min-w-[90px] text-up-text-secondary font-semibold">Aksi</th>
                    @endif
                </tr>
            </x-slot:thead>

            @forelse($produks as $p)
                @php
                    $stokTotal = $p->stokItems->sum('jumlah');
                    $skuPertama = $p->skuVariants->first()?->sku;
                    $tierInfo = $this->resolveHargaTierProduk($p);
                    $kd = strtolower($p->kondisi ?? 'baru');
                    $meta = $kondisiMeta[$kd] ?? [
                        'bg' => 'bg-emerald-500/15',
                        'border' => 'border-emerald-500/30',
                        'text' => 'text-emerald-600 dark:text-emerald-400',
                        'dot' => 'bg-emerald-500',
                        'desc' => 'Baru (Segel Pabrik / Fresh Stock)',
                    ];
                    $kdNama = collect($kondisiList)->firstWhere('kode', $kd)['nama'] ?? ucfirst($kd);
                    $stokItemsTampil = $p->stokItems->filter(function ($si) use ($p, $hiddenGudangs) {
                        if (! empty($hiddenGudangs) && in_array($si->gudang_id, $hiddenGudangs, true)) {
                            return false;
                        }
                        if ((int) $si->jumlah === 0 && is_null($si->sku_variant_id)) {
                            return ! $p->stokItems->contains(fn ($o) => $o->id !== $si->id && $o->gudang_id === $si->gudang_id);
                        }
                        return true;
                    });
                @endphp
                <tr wire:key="pt-row-{{ $p->id }}" class="hover:bg-up-bg-hover/60 transition-[background-color] duration-150">
                    <td class="py-2.5 px-3 align-top">
                        <input
                            type="checkbox"
                            value="{{ $p->id }}"
                            wire:model.live.debounce.400ms="selectedProdukIds"
                            aria-label="Pilih {{ $p->nama }}"
                            class="w-4 h-4 mt-1 rounded border-up-border bg-up-bg-muted text-up-primary focus:ring-up-primary cursor-pointer"
                        >
                    </td>

                    <td class="py-2.5 px-3">
                        <div class="flex items-start gap-2.5">
                            @if($p->thumbnail_url)
                                <button
                                    type="button"
                                    @click="openImagePreview('{{ e($p->full_image_url ?? $p->thumbnail_url) }}', '{{ e($p->nama) }}')"
                                    class="w-10 h-10 rounded-xl overflow-hidden bg-up-bg-muted border border-up-border shrink-0 cursor-zoom-in"
                                    title="Lihat gambar penuh"
                                >
                                    <img src="{{ $p->thumbnail_url }}" alt="{{ $p->nama }}" class="w-full h-full object-cover" loading="lazy">
                                </button>
                            @else
                                <div class="w-10 h-10 rounded-xl bg-up-bg-muted border border-up-border shrink-0 flex items-center justify-center text-up-text-muted">
                                    <svg class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.75" aria-hidden="true">
                                        <path stroke-linecap="round" stroke-linejoin="round" d="M20 7l-8-4-8 4m16 0l-8 4m8-4v10l-8 4m0-10L4 7m8 4v10M4 7v10l8 4" />
                                    </svg>
                                </div>
                            @endif

                            <div class="min-w-0">
                                <div class="flex items-center gap-1.5 flex-wrap">
                                    <span class="font-semibold text-xs text-up-text break-words">{{ $p->nama }}</span>
                                    @if(! $p->is_active)
                                        <x-ui.badge variant="neutral" size="xs" :dot="false">Nonaktif</x-ui.badge>
                                    @endif
                                </div>
                                <div class="flex items-center gap-1.5 flex-wrap mt-1">
                                    @if($p->brand)
                                        <span class="px-1.5 py-0.5 rounded bg-up-bg-muted border border-up-border text-[11px] font-medium text-up-text-secondary">{{ $p->brand->nama }}</span>
                                    @endif
                                    @if($p->kualitas)
                                        <span class="px-1.5 py-0.5 rounded bg-up-mint/10 border border-up-mint/25 text-[11px] font-semibold text-up-mint">{{ $p->kualitas->nama }}</span>
                                    @endif
                                    @if($p->satuan)
                                        <span class="px-1.5 py-0.5 rounded bg-up-bg-muted border border-up-border text-[11px] font-mono text-up-text-secondary">{{ $p->satuan }}</span>
                                    @endif
                                    @if($p->satuanKonversi && $p->satuanKonversi->isNotEmpty())
                                        <span class="px-1.5 py-0.5 rounded bg-up-primary/10 border border-up-primary/20 text-[11px] font-semibold text-up-primary">
                                            +{{ $p->satuanKonversi->count() }} Satuan
                                        </span>
                                    @endif
                                    @if($p->harga_fleksibel)
                                        <span class="px-1.5 py-0.5 rounded bg-up-amber/15 border border-up-amber/30 text-[11px] font-semibold text-up-amber">Fleksibel</span>
                                    @endif
                                    <span class="px-1.5 py-0.5 rounded text-[11px] font-bold {{ $p->abc_class === 'A' ? 'bg-up-red/15 border border-up-red/30 text-up-red' : ($p->abc_class === 'C' ? 'bg-up-bg-muted border border-up-border text-up-text-muted' : 'bg-up-primary/15 border border-up-primary/30 text-up-primary') }}">
                                        {{ $p->abc_class ?? 'B' }}
                                    </span>
                                    @if($p->is_ondemand)
                                        <span class="px-1.5 py-0.5 rounded bg-purple-500/15 border border-purple-500/30 text-[11px] font-semibold text-purple-600 dark:text-purple-400">JIT</span>
                                    @endif
                                </div>
                            </div>
                        </div>
                    </td>

                    @if($visibleColumns['kategori'] ?? false)
                        <td class="py-2.5 px-3 text-xs whitespace-nowrap">
                            <span class="font-medium text-up-text block">{{ $p->kategoriRelasi?->nama ?? $p->kategori ?? '-' }}</span>
                            @if($p->kategoriRelasi?->parent)
                                <span class="text-[11px] text-up-text-muted block">Induk: {{ $p->kategoriRelasi->parent->nama }}</span>
                            @endif
                        </td>
                    @endif

                    @if($visibleColumns['brand'] ?? false)
                        <td class="py-2.5 px-3 text-xs whitespace-nowrap">
                            <span class="font-semibold text-up-text block">{{ $p->brand?->nama ?? '-' }}</span>
                            @if($p->kualitas)
                                <span class="text-[11px] text-up-mint font-medium block">{{ $p->kualitas->nama }}</span>
                            @endif
                        </td>
                    @endif

                    @if($visibleColumns['kompatibilitas'] ?? false)
                        <td class="py-2.5 px-3 text-xs min-w-[160px] max-w-[280px]" x-data="{ expanded: false }">
                            @php
                                $allTipeHpList = $p->daftar_kompatibel;
                                $countTipe = $allTipeHpList->count();
                                $fullTipeTooltip = $allTipeHpList->isNotEmpty()
                                    ? $allTipeHpList->join(', ')
                                    : trim(($p->brand_kompatibel ?? '') . ' ' . ($p->model_kompatibel ?? ''));
                            @endphp
                            <span class="font-medium text-up-text-secondary block truncate text-[11px]" title="{{ $fullTipeTooltip }}">
                                {{ $fullTipeTooltip ?: '-' }}
                            </span>
                            @if($allTipeHpList->isNotEmpty())
                                <div class="flex flex-wrap gap-1 items-center mt-1">
                                    @foreach($allTipeHpList->take(3) as $thItem)
                                        <span class="px-1.5 py-0.5 rounded text-[11px] bg-up-bg-muted border border-up-border text-up-text-secondary">{{ $thItem }}</span>
                                    @endforeach
                                    @if($countTipe > 3)
                                        <div x-show="expanded" x-cloak class="flex flex-wrap gap-1 w-full">
                                            @foreach($allTipeHpList->slice(3) as $thItem)
                                                <span class="px-1.5 py-0.5 rounded text-[11px] bg-up-bg-muted border border-up-border text-up-text-secondary">{{ $thItem }}</span>
                                            @endforeach
                                        </div>
                                        <button type="button" @click.stop="expanded = !expanded" class="text-[11px] font-semibold text-up-primary hover:underline cursor-pointer">
                                            <span x-text="expanded ? 'Tutup' : '+{{ $countTipe - 3 }} lainnya'"></span>
                                        </button>
                                    @endif
                                </div>
                            @endif
                        </td>
                    @endif

                    @if($visibleColumns['supplier'] ?? false)
                        <td class="py-2.5 px-3 text-xs whitespace-nowrap">
                            @if($p->supplier)
                                <span class="font-semibold text-up-text block">{{ $p->supplier->nama }}</span>
                                @if($p->supplier->telepon)
                                    <span class="text-[11px] text-up-text-muted font-mono block">{{ $p->supplier->telepon }}</span>
                                @endif
                            @else
                                <span class="text-up-text-muted">-</span>
                            @endif
                        </td>
                    @endif

                    @if($visibleColumns['sku'] ?? true)
                        <td class="py-2.5 px-3 font-mono text-xs whitespace-nowrap">
                            <span class="text-up-text font-semibold block tabular-nums">{{ $skuPertama ?? '-' }}</span>
                            <div class="flex items-center gap-1 mt-0.5 flex-wrap">
                                @if($p->barcode)
                                    <span class="text-[11px] text-up-primary font-mono px-1.5 py-0.5 rounded bg-up-primary/10 border border-up-primary/20">{{ $p->barcode }}</span>
                                @endif
                                @if(! empty($p->barcode_alt) && is_array($p->barcode_alt) && count($p->barcode_alt) > 0)
                                    <span class="text-[11px] text-up-amber font-mono px-1 py-0.5 rounded bg-up-amber/10 border border-up-amber/20" title="Barcode Alternatif: {{ implode(', ', $p->barcode_alt) }}">
                                        +{{ count($p->barcode_alt) }} alt
                                    </span>
                                @endif
                            </div>
                        </td>
                    @endif

                    @if($visibleColumns['harga_beli'] ?? false)
                        <td class="py-2.5 px-3 tabular-nums text-xs whitespace-nowrap">
                            @if(canSeeField('harga_beli'))
                                <span class="text-up-text font-semibold">Rp {{ number_format($p->harga_beli, 0, ',', '.') }}</span>
                                @if(($p->metode_harga_beli ?? 'manual') === 'average')
                                    <span class="ml-1 px-1.5 py-0.5 rounded bg-up-mint/15 text-up-mint text-[11px] font-bold">Avg</span>
                                @elseif(($p->metode_harga_beli ?? 'manual') === 'tertinggi')
                                    <span class="ml-1 px-1.5 py-0.5 rounded bg-up-amber/15 text-up-amber text-[11px] font-bold">Max</span>
                                @endif
                            @else
                                <span class="text-up-text-muted">—</span>
                            @endif
                        </td>
                    @endif

                    @if($visibleColumns['harga_jual'] ?? true)
                        <td class="py-2.5 px-3 tabular-nums text-xs whitespace-nowrap">
                            <div class="flex items-center gap-1.5 flex-wrap">
                                <span class="text-up-mint font-bold">Rp {{ number_format($tierInfo['harga'], 0, ',', '.') }}</span>
                                @if($filterTierHarga !== 'retail')
                                    <span class="text-[11px] text-up-text-muted line-through">({{ number_format($p->harga_jual_retail, 0, ',', '.') }})</span>
                                @elseif($p->margin_persen > 0 && canSeeField('margin'))
                                    <span class="text-[11px] text-up-text-muted font-mono">+{{ (float) $p->margin_persen }}%</span>
                                @endif
                            </div>
                        </td>
                    @endif

                    @if($visibleColumns['stok'] ?? true)
                        <td class="py-2.5 px-3 whitespace-nowrap">
                            <x-ui.stock-gauge :stok="$stokTotal" :min="$p->stokItems->min('jumlah_minimum') ?? 2" />
                        </td>
                    @endif

                    @if($visibleColumns['gudang'] ?? true)
                        <td class="py-2.5 px-3 text-xs min-w-[130px]">
                            @if($stokItemsTampil->isNotEmpty())
                                <div class="space-y-0.5">
                                    @foreach($stokItemsTampil as $si)
                                        <div class="flex items-center gap-1.5 flex-wrap">
                                            <span class="text-up-text-secondary font-medium">{{ $si->gudang?->nama ?? '-' }}</span>
                                            <span class="text-up-text font-bold tabular-nums">({{ $si->jumlah }})</span>
                                            @if($si->rak)
                                                <span class="px-1.5 py-0.5 rounded bg-up-primary/10 border border-up-primary/20 text-up-primary text-[11px] font-bold">
                                                    {{ $si->rak->kode }}
                                                </span>
                                            @endif
                                        </div>
                                    @endforeach
                                </div>
                            @else
                                <span class="text-up-text-muted">-</span>
                            @endif
                        </td>
                    @endif

                    @if($visibleColumns['reorder'] ?? false)
                        <td class="py-2.5 px-3 text-xs whitespace-nowrap font-mono tabular-nums">
                            <span class="text-up-text block">ROP: <strong>{{ $p->reorder_point ?? '-' }}</strong></span>
                            <span class="text-[11px] text-up-text-muted">Min {{ $p->stok_minimum ?? 0 }} / Maks {{ $p->stok_maksimum ?? '-' }}</span>
                        </td>
                    @endif

                    @if($visibleColumns['spesifikasi'] ?? false)
                        <td class="py-2.5 px-3 text-xs whitespace-nowrap">
                            <span class="inline-flex items-center gap-1.5 px-2 py-0.5 rounded-full text-[11px] font-semibold {{ $meta['bg'] }} {{ $meta['text'] }} border {{ $meta['border'] }}">
                                <span class="w-1.5 h-1.5 rounded-full {{ $meta['dot'] }}"></span>
                                <span>{{ $kdNama }}</span>
                            </span>
                            <span class="text-[11px] text-up-text-muted uppercase font-mono block mt-0.5">{{ $p->satuan ?? 'pcs' }}</span>
                        </td>
                    @endif

                    @if($visibleColumns['status'] ?? false)
                        <td class="py-2.5 px-3 text-xs whitespace-nowrap">
                            <button
                                type="button"
                                wire:click="toggleStatusAktif({{ $p->id }})"
                                class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-full text-[11px] font-bold border cursor-pointer {{ $p->is_active ? 'bg-up-mint/15 border-up-mint/30 text-up-mint hover:bg-up-mint/25' : 'bg-up-red/15 border-up-red/30 text-up-red hover:bg-up-red/25' }}"
                            >
                                <span class="w-1.5 h-1.5 rounded-full {{ $p->is_active ? 'bg-up-mint' : 'bg-up-red' }}"></span>
                                <span>{{ $p->is_active ? 'Aktif' : 'Nonaktif' }}</span>
                            </button>
                        </td>
                    @endif

                    @if($visibleColumns['aksi'] ?? true)
                        <td class="py-2.5 px-3 whitespace-nowrap text-right">
                            <div
                                class="inline-flex items-center justify-end gap-1.5"
                                x-data="{
                                    openMenu: false,
                                    coords: { top: 0, left: 0 },
                                    toggleMenu() {
                                        if (!this.openMenu) {
                                            const rect = this.$refs.triggerBtn.getBoundingClientRect();
                                            const menuWidth = 184;
                                            const menuHeight = 250;
                                            const top = (window.innerHeight - rect.bottom) < menuHeight && rect.top > menuHeight
                                                ? Math.max(10, rect.top - menuHeight - 6)
                                                : Math.min(window.innerHeight - menuHeight - 10, rect.bottom + 6);
                                            let left = Math.max(10, rect.right - menuWidth);
                                            if (left + menuWidth > window.innerWidth - 10) {
                                                left = window.innerWidth - menuWidth - 10;
                                            }
                                            this.coords = { top: Math.round(top), left: Math.round(left) };
                                            this.openMenu = true;
                                        } else {
                                            this.openMenu = false;
                                        }
                                    }
                                }"
                                @keydown.escape.window="openMenu = false"
                                @scroll.window="if(openMenu) openMenu = false"
                            >
                                <button
                                    type="button"
                                    wire:click="openEditProdukModal({{ $p->id }})"
                                    class="min-h-[34px] px-2.5 py-1 rounded-lg bg-up-primary/10 hover:bg-up-primary/20 text-up-primary border border-up-primary/20 text-xs font-semibold cursor-pointer"
                                >
                                    Edit
                                </button>
                                <button
                                    type="button"
                                    x-ref="triggerBtn"
                                    @click="toggleMenu()"
                                    aria-label="Menu aksi {{ $p->nama }}"
                                    class="min-h-[34px] w-8 inline-flex items-center justify-center rounded-lg bg-up-bg-muted hover:bg-up-bg-hover border border-up-border text-up-text-secondary cursor-pointer"
                                >
                                    <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2" aria-hidden="true">
                                        <path stroke-linecap="round" stroke-linejoin="round" d="M12 5v.01M12 12v.01M12 19v.01" />
                                    </svg>
                                </button>

                                <template x-teleport="body">
                                    <div
                                        x-show="openMenu"
                                        x-cloak
                                        @click.outside="openMenu = false"
                                        :style="'position:fixed; z-index:90; top:' + coords.top + 'px; left:' + coords.left + 'px; width:184px;'"
                                        class="ui-v2 p-1.5 rounded-xl bg-up-bg-surface border border-up-border shadow-xl space-y-0.5 text-xs"
                                    >
                                        @if(isSuperAdminOrOwner() && (int) ($p->total_stok ?? 0) === 0 && ! ($p->has_stok_logs ?? ((int) ($p->stok_logs_count ?? 0) > 0)))
                                            <button type="button" wire:click="openSaldoAwalModal({{ $p->id }})" @click="openMenu = false" class="w-full text-left px-3 py-2 rounded-lg text-up-mint hover:bg-up-mint/10 font-semibold cursor-pointer">
                                                + Saldo Awal
                                            </button>
                                        @endif
                                        <button type="button" wire:click="duplikatProduk({{ $p->id }})" @click="openMenu = false" class="w-full text-left px-3 py-2 rounded-lg text-up-text hover:bg-up-bg-hover cursor-pointer">
                                            Duplikat Produk
                                        </button>
                                        <button type="button" wire:click="copySingleProduk({{ $p->id }})" @click="openMenu = false" class="w-full text-left px-3 py-2 rounded-lg text-up-text hover:bg-up-bg-hover cursor-pointer">
                                            Salin Harga
                                        </button>
                                        <button type="button" wire:click="orderPo({{ $p->id }})" @click="openMenu = false" class="w-full text-left px-3 py-2 rounded-lg text-up-text hover:bg-up-bg-hover cursor-pointer">
                                            Order PO
                                        </button>
                                        <a href="{{ route('barcode.print') }}?ids={{ $p->id }}" target="_blank" class="block w-full text-left px-3 py-2 rounded-lg text-up-text hover:bg-up-bg-hover">
                                            Cetak Label QR
                                        </a>
                                        @can('lihat-audit-log')
                                            <button type="button" wire:click="bukaRiwayat('produk', {{ $p->id }})" @click="openMenu = false" class="w-full text-left px-3 py-2 rounded-lg text-up-text hover:bg-up-bg-hover cursor-pointer">
                                                Riwayat Audit
                                            </button>
                                        @endcan
                                        <button type="button" wire:click="toggleStatusAktif({{ $p->id }})" @click="openMenu = false" class="w-full text-left px-3 py-2 rounded-lg text-up-text hover:bg-up-bg-hover cursor-pointer">
                                            {{ $p->is_active ? 'Nonaktifkan' : 'Aktifkan' }}
                                        </button>
                                        @if(isSuperAdminOrOwner())
                                            <button
                                                type="button"
                                                wire:click="hapusProduk({{ $p->id }})"
                                                wire:confirm="Yakin hapus atau nonaktifkan {{ $p->nama }}?"
                                                @click="openMenu = false"
                                                class="w-full text-left px-3 py-2 rounded-lg text-up-red hover:bg-up-red/10 font-semibold cursor-pointer"
                                            >
                                                Hapus Produk
                                            </button>
                                        @endif
                                    </div>
                                </template>
                            </div>
                        </td>
                    @endif
                </tr>
            @empty
                <tr>
                    <td colspan="15" class="py-12 px-4 text-center">
                        <p class="text-sm font-semibold text-up-text">Tidak ada produk yang cocok</p>
                        <p class="text-xs text-up-text-muted mt-1">Ubah kata kunci pencarian atau reset filter di atas.</p>
                    </td>
                </tr>
            @endforelse

            {{-- Slot Mobile Cards untuk layar < md --}}
            <x-slot:mobileCards>
                <div class="space-y-2.5 p-3">
                    @forelse($produks as $p)
                        @php
                            $stokTotal = $p->stokItems->sum('jumlah');
                            $skuPertama = $p->skuVariants->first()?->sku;
                            $tierInfo = $this->resolveHargaTierProduk($p);
                        @endphp
                        <div wire:key="pt-mobile-{{ $p->id }}" class="rounded-xl bg-up-bg-muted border border-up-border p-3.5 space-y-3">
                            <div class="flex items-start gap-3">
                                <input
                                    type="checkbox"
                                    value="{{ $p->id }}"
                                    wire:model.live.debounce.400ms="selectedProdukIds"
                                    aria-label="Pilih {{ $p->nama }}"
                                    class="w-5 h-5 mt-0.5 rounded border-up-border text-up-primary shrink-0 cursor-pointer"
                                >
                                <div class="flex-1 min-w-0">
                                    <div class="flex items-start justify-between gap-2">
                                        <h4 class="text-sm font-bold text-up-text leading-snug">{{ $p->nama }}</h4>
                                        <x-ui.stock-gauge :stok="$stokTotal" :min="$p->stokItems->min('jumlah_minimum') ?? 2" />
                                    </div>
                                    <p class="text-[11px] font-mono text-up-text-muted mt-0.5">
                                        {{ $skuPertama ?? '-' }}@if($p->barcode) · {{ $p->barcode }}@endif
                                    </p>
                                </div>
                            </div>

                            <div class="grid grid-cols-2 gap-2 text-xs pt-2 border-t border-up-border">
                                <div>
                                    <span class="text-[11px] text-up-text-muted block">Harga ({{ $labelTierAktif }})</span>
                                    <span class="font-bold tabular-nums text-up-mint">Rp {{ number_format($tierInfo['harga'], 0, ',', '.') }}</span>
                                </div>
                                <div class="text-right">
                                    <span class="text-[11px] text-up-text-muted block">Kategori / Kualitas</span>
                                    <span class="font-medium text-up-text truncate block">
                                        {{ $p->kategoriRelasi?->nama ?? $p->kategori ?? '-' }}@if($p->kualitas) · {{ $p->kualitas->nama }}@endif
                                    </span>
                                </div>
                            </div>

                            <div class="flex items-center gap-2 pt-1">
                                <button
                                    type="button"
                                    wire:click="openEditProdukModal({{ $p->id }})"
                                    class="flex-1 min-h-[44px] rounded-xl bg-up-primary text-white text-xs font-bold cursor-pointer"
                                >
                                    Edit
                                </button>
                                @can('lihat-audit-log')
                                    <button
                                        type="button"
                                        wire:click="bukaRiwayat('produk', {{ $p->id }})"
                                        class="min-h-[44px] px-3.5 rounded-xl bg-up-bg-surface border border-up-border text-up-text text-xs font-semibold cursor-pointer"
                                    >
                                        Riwayat Audit
                                    </button>
                                @endcan
                                @if(isSuperAdminOrOwner() && (int) ($p->total_stok ?? 0) === 0 && ! ($p->has_stok_logs ?? ((int) ($p->stok_logs_count ?? 0) > 0)))
                                    <button
                                        type="button"
                                        wire:click="openSaldoAwalModal({{ $p->id }})"
                                        class="min-h-[44px] px-3 rounded-xl bg-up-mint/15 border border-up-mint/30 text-up-mint text-xs font-bold cursor-pointer"
                                    >
                                        + Saldo Awal
                                    </button>
                                @endif
                            </div>
                        </div>
                    @empty
                        <div class="py-10 text-center text-xs text-up-text-muted">Tidak ada produk ditemukan.</div>
                    @endforelse
                </div>
            </x-slot:mobileCards>
        </x-ui.data-table>
    </div>

    {{-- MODE GRID --}}
    <div x-show="wmsViewMode === 'grid'" data-produk-grid data-produk-scroll x-cloak class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 xl:grid-cols-4 gap-3.5">
        @forelse($produks as $p)
            @php
                $stokTotal = $p->stokItems->sum('jumlah');
                $skuPertama = $p->skuVariants->first()?->sku;
                $tierInfo = $this->resolveHargaTierProduk($p);
            @endphp
            <div wire:key="pt-card-{{ $p->id }}" class="rounded-2xl bg-up-bg-surface border border-up-border p-4 flex flex-col justify-between gap-3">
                <div class="space-y-2.5">
                    <div class="flex items-start justify-between gap-2">
                        @if($p->thumbnail_url)
                            <button
                                type="button"
                                @click="openImagePreview('{{ e($p->full_image_url ?? $p->thumbnail_url) }}', '{{ e($p->nama) }}')"
                                class="w-14 h-14 rounded-xl overflow-hidden bg-up-bg-muted border border-up-border shrink-0 cursor-zoom-in"
                            >
                                <img src="{{ $p->thumbnail_url }}" alt="{{ $p->nama }}" class="w-full h-full object-cover" loading="lazy">
                            </button>
                        @else
                            <div class="w-14 h-14 rounded-xl bg-up-bg-muted border border-up-border shrink-0 flex items-center justify-center text-up-text-muted">
                                <svg class="w-6 h-6" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.75" aria-hidden="true">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M20 7l-8-4-8 4m16 0l-8 4m8-4v10l-8 4m0-10L4 7m8 4v10M4 7v10l8 4" />
                                </svg>
                            </div>
                        @endif
                        <div class="text-right flex flex-col items-end">
                            <x-ui.stock-gauge :stok="$stokTotal" :min="$p->stokItems->min('jumlah_minimum') ?? 2" />
                            <span class="text-[11px] text-up-text-muted font-mono mt-1">{{ $skuPertama ?? '-' }}</span>
                        </div>
                    </div>

                    @php
                        $kompatibelGridList = $p->daftar_kompatibel;
                        $kompatibelGridText = $kompatibelGridList->isNotEmpty()
                            ? $kompatibelGridList->implode(', ')
                            : trim(($p->brand_kompatibel ?? '') . ' ' . ($p->model_kompatibel ?? ''));
                    @endphp
                    <div>
                        <div class="flex flex-wrap items-center gap-1 mb-1">
                            @if($p->kualitas)
                                <span class="px-2 py-0.5 rounded-full text-[11px] font-bold bg-up-primary/15 text-up-primary border border-up-primary/25">{{ $p->kualitas->nama }}</span>
                            @endif
                            @if($p->brand)
                                <span class="px-2 py-0.5 rounded-full text-[11px] font-medium bg-up-bg-muted text-up-text-secondary border border-up-border">{{ $p->brand->nama }}</span>
                            @endif
                        </div>
                        <h4 class="font-bold text-sm text-up-text line-clamp-2 leading-snug">{{ $p->nama }}</h4>
                        <p class="text-[11px] text-up-text-muted mt-0.5 truncate">
                            {{ $p->kategoriRelasi?->nama ?? $p->kategori ?? '-' }}
                        </p>
                        @if($kompatibelGridText !== '')
                            <p class="text-[11px] text-up-text-secondary mt-1 line-clamp-2" title="{{ $kompatibelGridText }}">
                                Kompatibel: {{ $kompatibelGridText }}
                            </p>
                        @endif
                    </div>

                    <div class="p-2.5 rounded-xl bg-up-bg-muted border border-up-border flex items-center justify-between text-xs tabular-nums">
                        @if(isSuperAdminOrOwner())
                            <div>
                                <span class="text-[11px] text-up-text-muted block">Beli</span>
                                <span class="text-up-text-secondary font-semibold">Rp {{ number_format($p->harga_beli, 0, ',', '.') }}</span>
                            </div>
                            <div class="text-right">
                                <span class="text-[11px] text-up-text-muted block">Jual</span>
                                <span class="font-bold text-up-mint">Rp {{ number_format($tierInfo['harga'], 0, ',', '.') }}</span>
                            </div>
                        @else
                            <span class="text-[11px] text-up-text-muted">Harga ({{ $labelTierAktif }})</span>
                            <span class="font-bold text-sm text-up-mint">Rp {{ number_format($tierInfo['harga'], 0, ',', '.') }}</span>
                        @endif
                    </div>
                </div>

                <div class="pt-2.5 border-t border-up-border flex items-center justify-between gap-2">
                    <label class="inline-flex items-center gap-1.5 min-h-[38px] cursor-pointer text-xs text-up-text-secondary">
                        <input type="checkbox" value="{{ $p->id }}" wire:model.live.debounce.400ms="selectedProdukIds" class="w-4 h-4 rounded border-up-border text-up-primary cursor-pointer">
                        <span>Pilih</span>
                    </label>
                    <div class="flex items-center gap-1.5">
                        @if(isSuperAdminOrOwner() && (int) ($p->total_stok ?? 0) === 0 && ! ($p->has_stok_logs ?? ((int) ($p->stok_logs_count ?? 0) > 0)))
                            <button type="button" wire:click="openSaldoAwalModal({{ $p->id }})" class="min-h-[38px] px-2.5 rounded-lg bg-up-mint/15 text-up-mint border border-up-mint/30 text-xs font-bold cursor-pointer">
                                + Saldo Awal
                            </button>
                        @endif
                        <button type="button" wire:click="openEditProdukModal({{ $p->id }})" class="min-h-[38px] px-3 rounded-lg bg-up-primary/15 hover:bg-up-primary/25 text-up-primary border border-up-primary/30 text-xs font-bold cursor-pointer">
                            Edit
                        </button>
                    </div>
                </div>
            </div>
        @empty
            <div class="col-span-full py-12 text-center rounded-2xl bg-up-bg-surface border border-up-border text-xs text-up-text-muted">
                Tidak ada produk ditemukan.
            </div>
        @endforelse
    </div>

    {{-- Pagination --}}
    @if($produks->hasPages())
        <div class="pt-2">
            {{ $produks->links() }}
        </div>
    @endif
</div>
