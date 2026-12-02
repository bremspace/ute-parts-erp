<div class="ui-v2 space-y-4">
    {{-- Daftar Stock Opname --}}
    <x-ui.data-table>
        <x-slot:thead>
            <tr>
                <th class="py-3 px-4">No. Opname</th>
                <th class="py-3 px-4">Gudang</th>
                <th class="py-3 px-4">Pembuat</th>
                <th class="py-3 px-4">Total Item</th>
                <th class="py-3 px-4">Tanggal</th>
                <th class="py-3 px-4">Status</th>
                <th class="py-3 px-4">Aksi Supervisor</th>
            </tr>
        </x-slot:thead>

        @forelse($opnames as $opn)
            <tr wire:key="opn-row-{{ $opn->id }}" class="hover:bg-up-bg-hover/60 transition-[background-color] duration-150 text-xs">
                <td class="py-3 px-4 font-mono font-bold text-up-text whitespace-nowrap">
                    <button type="button" wire:click="bukaDetail({{ $opn->id }})" class="hover:text-up-primary hover:underline text-left font-mono font-bold cursor-pointer">
                        {{ $opn->no_opname }}
                    </button>
                </td>
                <td class="py-3 px-4 text-up-text-secondary font-medium">{{ $opn->gudang?->nama }}</td>
                <td class="py-3 px-4 text-up-text-secondary">{{ $opn->pembuat?->name }}</td>
                <td class="py-3 px-4 text-up-text font-bold tabular-nums">{{ $opn->items_count }} sparepart</td>
                <td class="py-3 px-4 text-up-text-muted font-mono">{{ $opn->created_at->format('d/m/Y H:i') }}</td>
                <td class="py-3 px-4"><x-ui.badge :status="$opn->status" /></td>
                <td class="py-3 px-4 whitespace-nowrap">
                    <div class="flex items-center gap-1.5">
                        <button type="button" wire:click="bukaDetail({{ $opn->id }})" class="min-h-[34px] px-2.5 py-1 rounded-lg bg-up-bg-muted hover:bg-up-bg-hover border border-up-border text-up-text font-semibold text-xs cursor-pointer">
                            Detail
                        </button>
                        @can('lihat-audit-log')
                            <button type="button" wire:click="bukaRiwayat('opname', {{ $opn->id }})" class="min-h-[34px] px-2.5 py-1 rounded-lg bg-up-bg-muted hover:bg-up-bg-hover border border-up-border text-up-text-secondary font-semibold text-[11px] cursor-pointer">
                                Riwayat
                            </button>
                        @endcan
                        @if($opn->status === 'menunggu_approval')
                            @can('wms.approve-opname')
                                @if($opn->user_id !== auth()->id() || isSuperAdminOrOwner())
                                    <button
                                        type="button"
                                        wire:click="approveOpname({{ $opn->id }})"
                                        wire:confirm="Setujui stock opname ini? Stok fisik akan disesuaikan dan jurnal penyesuaian akuntansi otomatis diposting."
                                        class="min-h-[34px] px-3 py-1 rounded-lg bg-up-mint text-ink-950 font-bold text-xs cursor-pointer"
                                    >
                                        Approve &amp; Sesuaikan
                                    </button>
                                @else
                                    <span class="text-up-text-muted text-[11px]">Menunggu Rekan/Atasan</span>
                                @endif
                            @endcan
                        @else
                            <span class="text-up-text-muted text-[11px]">
                                {{ $opn->approver ? "Approved by {$opn->approver->name}" : '-' }}
                            </span>
                        @endif
                    </div>
                </td>
            </tr>
        @empty
            <tr>
                <td colspan="7" class="py-12 text-center">
                    <x-ui.empty-state
                        title="Belum Ada Riwayat Stock Opname"
                        description="Klik '+ Mulai Stock Opname' untuk membuat sesi opname baru."
                    />
                </td>
            </tr>
        @endforelse

        <x-slot:mobileCards>
            <div class="space-y-2.5 p-3">
                @forelse($opnames as $opn)
                    <div wire:key="opn-mob-{{ $opn->id }}" class="rounded-xl bg-up-bg-muted border border-up-border p-3.5 space-y-2.5">
                        <div class="flex items-start justify-between gap-2">
                            <div>
                                <button type="button" wire:click="bukaDetail({{ $opn->id }})" class="font-mono font-bold text-sm text-up-text hover:text-up-primary text-left cursor-pointer">
                                    {{ $opn->no_opname }}
                                </button>
                                <p class="text-[11px] text-up-text-muted mt-0.5">{{ $opn->gudang?->nama }} · {{ $opn->created_at->format('d/m/Y H:i') }}</p>
                            </div>
                            <x-ui.badge :status="$opn->status" />
                        </div>

                        <div class="flex items-center justify-between text-xs pt-2 border-t border-up-border">
                            <span class="text-up-text-secondary">{{ $opn->pembuat?->name }}</span>
                            <span class="font-bold tabular-nums text-up-text">{{ $opn->items_count }} sparepart</span>
                        </div>

                        <div class="flex flex-wrap items-center gap-2 pt-1">
                            <button type="button" wire:click="bukaDetail({{ $opn->id }})" class="flex-1 min-h-[44px] rounded-xl bg-up-bg-surface border border-up-border text-up-text text-xs font-semibold cursor-pointer">
                                Detail
                            </button>
                            @if($opn->status === 'menunggu_approval')
                                @can('wms.approve-opname')
                                    @if($opn->user_id !== auth()->id() || isSuperAdminOrOwner())
                                        <button type="button" wire:click="approveOpname({{ $opn->id }})" wire:confirm="Setujui stock opname ini?" class="flex-1 min-h-[44px] rounded-xl bg-up-mint text-ink-950 text-xs font-bold cursor-pointer">
                                            Approve &amp; Sesuaikan
                                        </button>
                                    @endif
                                @endcan
                            @endif
                        </div>
                    </div>
                @empty
                    <x-ui.empty-state title="Belum Ada Riwayat Stock Opname" description="Belum ada sesi opname dibuat." />
                @endforelse
            </div>
        </x-slot:mobileCards>
    </x-ui.data-table>

    {{-- MODAL: MULAI STOCK OPNAME --}}
    @if($showOpnameModal)
        <x-ui.modal wire:model.live="showOpnameModal" title="Input Hasil Stock Opname Fisik" subtitle="Verifikasi fisik inventaris gudang secara langsung di lapangan" maxWidth="4xl">
            <div
                class="space-y-4"
                x-data="{
                    init() {
                        window.addEventListener('focus-scan-input', () => {
                            $nextTick(() => { $refs.opnameSearchInput?.focus(); });
                        });
                        window.addEventListener('focus-active-qty', () => {
                            $nextTick(() => {
                                if ($refs.activeFisikInput) {
                                    $refs.activeFisikInput.focus();
                                    $refs.activeFisikInput.select();
                                }
                            });
                        });
                    }
                }"
            >
                {{-- Gudang & Target --}}
                <div class="p-3.5 rounded-xl bg-up-bg-muted border border-up-border space-y-3">
                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                        <div>
                            <label class="block text-xs font-semibold text-up-text-secondary mb-1">Lokasi Gudang</label>
                            <select wire:model.live="opnameGudangId" class="w-full px-3 py-2 rounded-xl bg-up-bg-surface border border-up-border text-base sm:text-xs font-medium text-up-text min-h-[44px]">
                                @foreach($gudangs as $g)
                                    <option value="{{ $g->id }}">{{ $g->nama }} ({{ $g->kode }})</option>
                                @endforeach
                            </select>
                        </div>

                        <div>
                            <label class="block text-xs font-semibold text-up-text-secondary mb-1">Tipe Target Opname</label>
                            <div class="grid grid-cols-4 gap-1 p-1 bg-up-bg-surface rounded-xl border border-up-border">
                                @foreach(['rak' => 'Rak', 'kategori' => 'Kategori', 'brand' => 'Brand', 'semua' => 'Semua'] as $tKey => $tLabel)
                                    <button
                                        type="button"
                                        wire:click="$set('opnameTipeTarget', '{{ $tKey }}')"
                                        class="min-h-[36px] py-1 px-2 rounded-lg text-xs font-bold cursor-pointer {{ $opnameTipeTarget === $tKey ? 'bg-up-primary text-white' : 'text-up-text-secondary hover:text-up-text' }}"
                                    >
                                        {{ $tLabel }}
                                    </button>
                                @endforeach
                            </div>
                        </div>
                    </div>

                    <div class="flex flex-col sm:flex-row items-stretch sm:items-center gap-2">
                        @if($opnameTipeTarget === 'rak')
                            <select wire:model.live="opnameRakId" class="flex-1 px-3 py-2 rounded-xl bg-up-bg-surface border border-up-border text-base sm:text-xs text-up-text min-h-[44px]">
                                <option value="">Semua Rak di Gudang Ini</option>
                                @foreach($raks as $rk)
                                    @if($rk->gudang_id == $opnameGudangId)
                                        <option value="{{ $rk->id }}">{{ $rk->kode }} - {{ $rk->nama }}</option>
                                    @endif
                                @endforeach
                            </select>
                        @elseif($opnameTipeTarget === 'kategori')
                            @php
                                $opnameKategoriOptions = [];
                                if (! empty($kategoriTree)) {
                                    foreach ($kategoriTree as $parent) {
                                        $opnameKategoriOptions[] = ['id' => (string) $parent->id, 'label' => $parent->nama];
                                        foreach ($parent->children as $child) {
                                            $opnameKategoriOptions[] = ['id' => (string) $child->id, 'label' => '↳ ' . $child->nama];
                                            foreach ($child->children ?? [] as $grandchild) {
                                                $opnameKategoriOptions[] = ['id' => (string) $grandchild->id, 'label' => '↳↳ ' . $grandchild->nama];
                                            }
                                        }
                                    }
                                }
                            @endphp
                            <div class="flex-1">
                                <x-ui.searchable-select model="opnameKategoriId" :options="$opnameKategoriOptions" placeholder="Pilih Kategori Produk..." searchPlaceholder="Cari kategori opname..." />
                            </div>
                        @elseif($opnameTipeTarget === 'brand')
                            <select wire:model.live="opnameBrandId" class="flex-1 px-3 py-2 rounded-xl bg-up-bg-surface border border-up-border text-base sm:text-xs text-up-text min-h-[44px]">
                                <option value="">Pilih Brand...</option>
                                @foreach($brands as $b)
                                    <option value="{{ $b->id }}">{{ $b->nama }}</option>
                                @endforeach
                            </select>
                        @endif

                        <button type="button" wire:click="muatItemOpname" class="min-h-[44px] px-4 py-2 rounded-xl bg-up-bg-surface border border-up-border text-up-text text-xs font-bold cursor-pointer shrink-0">
                            Muat Ulang Item
                        </button>
                    </div>
                </div>

                {{-- Blind Opname Notice --}}
                <div class="px-3.5 py-2.5 rounded-xl bg-up-mint/10 border border-up-mint/25 text-xs flex flex-col sm:flex-row sm:items-center justify-between gap-2">
                    <div>
                        <span class="font-bold text-up-mint">Mode Blind Opname Aktif:</span>
                        <span class="text-up-text-secondary">Stok sistem disembunyikan agar hitungan fisik tetap akurat tanpa bias.</span>
                    </div>
                    <span class="text-xs font-mono font-bold text-up-text bg-up-bg-surface px-2.5 py-1 rounded-lg border border-up-border tabular-nums shrink-0">
                        {{ collect($opnameRows)->filter(fn($r) => is_numeric($r['stok_fisik']))->count() }} / {{ count($opnameRows) }} Item
                    </span>
                </div>

                {{-- Fast Scan Input --}}
                <div class="p-3.5 rounded-xl bg-up-bg-muted border border-up-border flex flex-col sm:flex-row items-stretch sm:items-center gap-2">
                    <div class="relative flex-1">
                        <input
                            type="text"
                            x-ref="opnameSearchInput"
                            wire:model.live.debounce.250ms="opnameScanInput"
                            wire:keydown.enter.prevent="scanBarcodeDirect(opnameScanInput)"
                            placeholder="Scan barcode fisik atau ketik nama part / SKU..."
                            class="w-full px-3.5 pr-9 py-2.5 rounded-xl bg-up-bg-surface border border-up-border text-base sm:text-xs text-up-text min-h-[44px]"
                            autofocus
                        />
                        @if(!empty($opnameScanInput))
                            <button type="button" wire:click="$set('opnameScanInput', '')" aria-label="Hapus pencarian" class="absolute inset-y-0 right-2.5 flex items-center text-up-text-muted hover:text-up-text cursor-pointer">&times;</button>
                        @endif
                    </div>
                    <button type="button" wire:click="scanBarcodeDirect(opnameScanInput)" class="min-h-[44px] px-4 rounded-xl bg-up-mint text-ink-950 text-xs font-bold cursor-pointer shrink-0">
                        Pilih / Hitung
                    </button>
                    <button
                        type="button"
                        @click="window.uteBarcode?.openCameraScanner && window.uteBarcode.openCameraScanner({ title: 'Scan Barcode Opname', continuous: true, onScan: (code) => { $wire.scanBarcodeDirect(code); } })"
                        class="min-h-[44px] px-3.5 rounded-xl bg-up-bg-surface border border-up-border text-up-mint text-xs font-bold cursor-pointer shrink-0"
                    >
                        Scan Kamera
                    </button>
                </div>

                {{-- Produk Aktif Dihitung --}}
                @if($activeItemIndex !== null && isset($opnameRows[$activeItemIndex]))
                    @php $activeItem = $opnameRows[$activeItemIndex]; @endphp
                    <div class="p-4 rounded-2xl bg-up-mint/10 border border-up-mint/30 space-y-3">
                        <div class="flex items-start justify-between gap-3 pb-2.5 border-b border-up-mint/20">
                            <div>
                                <div class="flex items-center gap-2">
                                    <x-ui.badge variant="mint" size="xs">Produk Aktif Dihitung</x-ui.badge>
                                    <span class="text-xs text-up-text-muted font-mono">#{{ $activeItemIndex + 1 }}</span>
                                </div>
                                <h4 class="text-sm sm:text-base font-bold text-up-text mt-1">{{ $activeItem['nama'] }}</h4>
                                <p class="text-[11px] font-mono text-up-text-secondary mt-0.5">
                                    @if(!empty($activeItem['sku'])) SKU: {{ $activeItem['sku'] }} @endif
                                    @if(!empty($activeItem['barcode'])) · Barcode: {{ $activeItem['barcode'] }} @endif
                                </p>
                            </div>
                            <button type="button" wire:click="lewatiActiveItem" aria-label="Lewati item" class="p-1.5 text-up-text-muted hover:text-up-text cursor-pointer">&times;</button>
                        </div>

                        <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3">
                            <div class="flex items-center gap-2">
                                <span class="text-xs text-up-text font-semibold">Fisik Aktual:</span>
                                <div class="inline-flex items-center bg-up-bg-surface border border-up-mint/40 rounded-xl p-0.5">
                                    <button type="button" wire:click="kurangActiveFisik" class="w-11 h-11 rounded-lg hover:bg-up-bg-hover text-up-text font-bold text-base cursor-pointer">-</button>
                                    <input
                                        type="number"
                                        min="0"
                                        x-ref="activeFisikInput"
                                        wire:model.live="activeItemFisik"
                                        wire:keydown.enter.prevent="simpanDanLanjut"
                                        placeholder="0"
                                        class="w-20 px-2 py-1 bg-transparent text-center text-lg font-bold text-up-text tabular-nums focus:outline-none"
                                    />
                                    <button type="button" wire:click="tambahActiveFisik" class="w-11 h-11 rounded-lg hover:bg-up-bg-hover text-up-text font-bold text-base cursor-pointer">+</button>
                                </div>
                            </div>

                            <div class="flex items-center gap-2">
                                <button type="button" wire:click="simpanDanLanjut" class="flex-1 sm:flex-none min-h-[44px] px-4 rounded-xl bg-up-mint text-ink-950 font-bold text-xs cursor-pointer">
                                    Simpan &amp; Lanjut (Enter)
                                </button>
                                <button type="button" wire:click="lewatiActiveItem" class="min-h-[44px] px-3.5 rounded-xl bg-up-bg-surface border border-up-border text-up-text-secondary text-xs font-semibold cursor-pointer">
                                    Lewati
                                </button>
                            </div>
                        </div>
                    </div>
                @endif

                {{-- Filter Status Hitung --}}
                <div class="flex flex-wrap items-center gap-1 p-1 bg-up-bg-muted border border-up-border rounded-xl text-xs w-fit">
                    @foreach([
                        'semua' => 'Semua (' . count($opnameRows) . ')',
                        'terhitung' => 'Sudah (' . collect($opnameRows)->filter(fn($r) => is_numeric($r['stok_fisik']))->count() . ')',
                        'belum' => 'Belum (' . collect($opnameRows)->filter(fn($r) => !is_numeric($r['stok_fisik']))->count() . ')',
                    ] as $fKey => $fLbl)
                        <button
                            type="button"
                            wire:click="$set('filterStatusHitung', '{{ $fKey }}')"
                            class="min-h-[36px] px-3 rounded-lg font-bold cursor-pointer {{ $filterStatusHitung === $fKey ? 'bg-up-primary text-white' : 'text-up-text-secondary hover:text-up-text' }}"
                        >
                            {{ $fLbl }}
                        </button>
                    @endforeach
                </div>

                @php
                    $filteredRows = collect($opnameRows)->filter(function ($r) use ($filterStatusHitung, $opnameScanInput) {
                        if ($filterStatusHitung === 'terhitung' && !is_numeric($r['stok_fisik'])) {
                            return false;
                        }
                        if ($filterStatusHitung === 'belum' && is_numeric($r['stok_fisik'])) {
                            return false;
                        }
                        if (!empty($opnameScanInput)) {
                            $term = trim($opnameScanInput);
                            return stripos((string) $r['nama'], $term) !== false
                                || stripos((string) ($r['sku'] ?? ''), $term) !== false
                                || stripos((string) ($r['barcode'] ?? ''), $term) !== false;
                        }
                        return true;
                    });
                @endphp

                {{-- Tabel Opname Desktop --}}
                <div class="hidden sm:block max-h-64 overflow-y-auto rounded-xl border border-up-border">
                    <table class="w-full text-xs text-left">
                        <thead class="sticky top-0 bg-up-bg-muted text-up-text-muted text-[11px] font-semibold border-b border-up-border">
                            <tr>
                                <th class="p-3 w-12 text-center">No</th>
                                <th class="p-3">Produk</th>
                                <th class="p-3 w-32 text-center">Status</th>
                                <th class="p-3 text-center w-56">Hitungan Fisik Riil</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-up-border">
                            @forelse($filteredRows as $idx => $r)
                                @php $isCounted = is_numeric($r['stok_fisik']); @endphp
                                <tr class="hover:bg-up-bg-hover/60 {{ $activeItemIndex === $idx ? 'bg-up-mint/10' : '' }}">
                                    <td class="p-3 text-center text-up-text-muted tabular-nums">{{ $idx + 1 }}</td>
                                    <td class="p-3">
                                        <span class="font-semibold text-up-text block">{{ $r['nama'] }}</span>
                                        <span class="text-[11px] text-up-text-muted font-mono">
                                            @if(!empty($r['sku'])) SKU: {{ $r['sku'] }} @endif
                                            @if(!empty($r['barcode'])) · {{ $r['barcode'] }} @endif
                                        </span>
                                    </td>
                                    <td class="p-3 text-center">
                                        @if($isCounted)
                                            <x-ui.badge variant="mint" size="xs">{{ $r['stok_fisik'] }} unit</x-ui.badge>
                                        @else
                                            <x-ui.badge variant="neutral" size="xs">Belum</x-ui.badge>
                                        @endif
                                    </td>
                                    <td class="p-2 text-center">
                                        <div class="flex items-center justify-center gap-1">
                                            <button type="button" wire:click="pilihItemAktif({{ $idx }})" class="px-2 py-1.5 rounded-lg bg-up-mint/15 text-up-mint text-[11px] font-bold cursor-pointer">Pilih</button>
                                            <button type="button" wire:click="kurangFisik({{ $idx }})" class="w-8 h-8 rounded-lg bg-up-bg-muted border border-up-border text-up-text font-bold cursor-pointer">-</button>
                                            <input type="number" min="0" placeholder="0" wire:change="updateOpnameFisik({{ $idx }}, $event.target.value)" value="{{ $r['stok_fisik'] }}" class="w-16 px-2 py-1 rounded-lg bg-up-bg-surface border border-up-border text-center font-bold text-up-text tabular-nums" />
                                            <button type="button" wire:click="tambahFisik({{ $idx }})" class="w-8 h-8 rounded-lg bg-up-bg-muted border border-up-border text-up-text font-bold cursor-pointer">+</button>
                                        </div>
                                    </td>
                                </tr>
                            @empty
                                <tr><td colspan="4" class="p-6 text-center text-up-text-muted">Tidak ada produk yang cocok.</td></tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>

                {{-- Cards Mobile --}}
                <div class="sm:hidden space-y-2.5 max-h-64 overflow-y-auto">
                    @forelse($filteredRows as $idx => $r)
                        @php $isCounted = is_numeric($r['stok_fisik']); @endphp
                        <div class="p-3 rounded-xl bg-up-bg-muted border border-up-border space-y-2">
                            <div class="flex items-start justify-between gap-2">
                                <div>
                                    <span class="text-xs font-bold text-up-text block">{{ $r['nama'] }}</span>
                                    <span class="text-[11px] font-mono text-up-text-muted">{{ $r['sku'] ?? '-' }}</span>
                                </div>
                                <x-ui.badge variant="{{ $isCounted ? 'mint' : 'neutral' }}" size="xs">
                                    {{ $isCounted ? $r['stok_fisik'] . ' unit' : 'Belum' }}
                                </x-ui.badge>
                            </div>
                            <div class="flex items-center justify-between pt-2 border-t border-up-border">
                                <button type="button" wire:click="pilihItemAktif({{ $idx }})" class="min-h-[40px] px-3 rounded-lg bg-up-mint/15 text-up-mint text-xs font-bold cursor-pointer">
                                    Pilih Hitung
                                </button>
                                <div class="inline-flex items-center gap-1">
                                    <button type="button" wire:click="kurangFisik({{ $idx }})" class="w-10 h-10 rounded-lg bg-up-bg-surface border border-up-border text-up-text font-bold cursor-pointer">-</button>
                                    <input type="number" min="0" placeholder="0" wire:change="updateOpnameFisik({{ $idx }}, $event.target.value)" value="{{ $r['stok_fisik'] }}" class="w-16 px-2 py-1.5 rounded-lg bg-up-bg-surface border border-up-border text-center font-bold text-base text-up-text tabular-nums" />
                                    <button type="button" wire:click="tambahFisik({{ $idx }})" class="w-10 h-10 rounded-lg bg-up-bg-surface border border-up-border text-up-text font-bold cursor-pointer">+</button>
                                </div>
                            </div>
                        </div>
                    @empty
                        <div class="p-4 text-center text-xs text-up-text-muted">Tidak ada produk yang cocok.</div>
                    @endforelse
                </div>

                <div>
                    <label class="block text-xs font-semibold text-up-text-secondary mb-1">Catatan Tambahan Opname</label>
                    <textarea wire:model="opnameCatatan" rows="2" placeholder="Misal: Opname berkala rak A1..." class="w-full px-3 py-2 rounded-xl bg-up-bg-muted border border-up-border text-base sm:text-xs text-up-text"></textarea>
                </div>
            </div>

            <x-slot:footer>
                <button type="button" wire:click="$set('showOpnameModal', false)" class="min-h-[44px] px-4 py-2 rounded-xl bg-up-bg-muted border border-up-border text-up-text font-semibold text-xs cursor-pointer">
                    Batal
                </button>
                <button type="button" wire:click="saveOpname" class="min-h-[44px] px-5 py-2 rounded-xl bg-up-mint text-ink-950 font-bold text-xs cursor-pointer">
                    Kirim ke Supervisor untuk Approval
                </button>
            </x-slot:footer>
        </x-ui.modal>
    @endif

    {{-- MODAL: DETAIL STOCK OPNAME --}}
    @if($showDetailModal && $selectedOpname)
        <x-ui.modal wire:model.live="showDetailModal" title="{{ $selectedOpname->no_opname }}" maxWidth="3xl">
            <div class="space-y-4">
                <div class="flex items-center justify-between gap-2">
                    <x-ui.badge :status="$selectedOpname->status" />
                    @if($selectedOpname->catatan)
                        <span class="text-xs text-up-text-secondary">Catatan: {{ $selectedOpname->catatan }}</span>
                    @endif
                </div>

                <div class="grid grid-cols-2 sm:grid-cols-4 gap-3 text-xs">
                    <div class="p-3 rounded-xl bg-up-bg-muted border border-up-border">
                        <span class="text-up-text-muted block text-[11px]">Lokasi Gudang</span>
                        <strong class="text-up-text">{{ $selectedOpname->gudang?->nama ?? '-' }}</strong>
                    </div>
                    <div class="p-3 rounded-xl bg-up-bg-muted border border-up-border">
                        <span class="text-up-text-muted block text-[11px]">Filter Rak</span>
                        <strong class="text-up-text">{{ $selectedOpname->rak?->kode ?? 'Semua Rak' }}</strong>
                    </div>
                    <div class="p-3 rounded-xl bg-up-bg-muted border border-up-border">
                        <span class="text-up-text-muted block text-[11px]">Petugas</span>
                        <strong class="text-up-text">{{ $selectedOpname->pembuat?->name ?? '-' }}</strong>
                    </div>
                    <div class="p-3 rounded-xl bg-up-bg-muted border border-up-border">
                        <span class="text-up-text-muted block text-[11px]">Supervisor</span>
                        <strong class="text-up-text">{{ $selectedOpname->approver?->name ?? '-' }}</strong>
                    </div>
                </div>

                <div class="space-y-2">
                    <h4 class="text-xs font-bold text-up-text uppercase tracking-wider">Hasil Perhitungan Opname Fisik</h4>
                    <div class="rounded-xl border border-up-border overflow-x-auto">
                    <table class="w-full text-xs text-left">
                        <thead class="bg-up-bg-muted text-up-text-muted text-[11px] font-semibold border-b border-up-border">
                            <tr>
                                <th class="p-3">Produk</th>
                                <th class="p-3">SKU</th>
                                <th class="p-3">Rak</th>
                                <th class="p-3 text-center">Sistem</th>
                                <th class="p-3 text-center">Fisik</th>
                                <th class="p-3 text-center">Selisih</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-up-border">
                            @foreach($selectedOpname->items as $item)
                                <tr>
                                    <td class="p-3 font-medium text-up-text">{{ $item->produk?->nama ?? '-' }}</td>
                                    <td class="p-3 text-up-text-secondary font-mono text-[11px]">{{ $item->skuVariant?->sku ?? '-' }}</td>
                                    <td class="p-3 text-up-text-secondary">{{ $item->rak?->kode ?? '-' }}</td>
                                    <td class="p-3 text-center tabular-nums text-up-text-secondary">{{ $item->stok_sistem }}</td>
                                    <td class="p-3 text-center tabular-nums font-bold text-up-text">{{ $item->stok_fisik }}</td>
                                    <td class="p-3 text-center tabular-nums font-bold {{ $item->selisih < 0 ? 'text-up-red' : ($item->selisih > 0 ? 'text-up-mint' : 'text-up-text-muted') }}">
                                        {{ $item->selisih > 0 ? "+{$item->selisih}" : $item->selisih }}
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                    </div>
                </div>

                @if($mutasiLogs->isNotEmpty())
                    <div class="space-y-2">
                        <h4 class="text-xs font-bold text-up-text uppercase tracking-wider">Audit Mutasi Stok (StokLog)</h4>
                        <div class="rounded-xl border border-up-border overflow-x-auto">
                        <table class="w-full text-xs text-left">
                            <thead class="bg-up-bg-muted text-up-text-muted text-[11px] font-semibold border-b border-up-border">
                                <tr>
                                    <th class="p-3">Waktu</th>
                                    <th class="p-3">Produk</th>
                                    <th class="p-3 text-center">Sebelum</th>
                                    <th class="p-3 text-center">Perubahan</th>
                                    <th class="p-3 text-center">Setelah</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-up-border">
                                @foreach($mutasiLogs as $log)
                                    <tr>
                                        <td class="p-3 text-up-text-muted whitespace-nowrap">{{ $log->created_at->format('d/m/Y H:i') }}</td>
                                        <td class="p-3 text-up-text font-medium">{{ $log->produk?->nama ?? '-' }}</td>
                                        <td class="p-3 text-center tabular-nums text-up-text-secondary">{{ $log->jumlah_sebelum }}</td>
                                        <td class="p-3 text-center tabular-nums font-bold {{ $log->perubahan > 0 ? 'text-up-mint' : 'text-up-red' }}">
                                            {{ $log->perubahan > 0 ? "+{$log->perubahan}" : $log->perubahan }}
                                        </td>
                                        <td class="p-3 text-center tabular-nums font-bold text-up-text">{{ $log->jumlah_setelah }}</td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                        </div>
                    </div>
                @endif
            </div>

            <x-slot:footer>
                <button type="button" wire:click="tutupDetail" class="min-h-[44px] px-5 py-2 rounded-xl bg-up-bg-muted border border-up-border text-up-text font-semibold text-xs cursor-pointer">
                    Tutup
                </button>
            </x-slot:footer>
        </x-ui.modal>
    @endif

    @include('partials.riwayat-modal')
</div>
