@if($masterProdukSubTab === 'kategori')
    @include('modules.rbac.livewire.partials.settings.master-produk.batch-bar', [
        'count' => count($selectedKategoriIds),
        'label' => 'Kategori',
        'confirmText' => 'Yakin ingin menghapus / menonaktifkan ' . count($selectedKategoriIds) . ' kategori terpilih?',
    ])

    <x-ui.card class="p-5 space-y-4">
        <div>
            <h3 class="text-sm font-bold text-slate-900 dark:text-white">Katalog Kategori Berjenjang</h3>
            <p class="text-xs text-slate-500 dark:text-slate-400 mt-0.5">Kelola kategori utama dan sub-kategori untuk pengelompokan produk.</p>
        </div>

        <!-- Mobile Card View (< md) -->
        <div class="block md:hidden space-y-2.5">
            <div class="flex items-center justify-between px-1 py-1 text-xs text-slate-500 dark:text-slate-400">
                <label class="flex items-center gap-2 cursor-pointer select-none">
                    <input type="checkbox"
                           wire:click="toggleSelectAll('kategori', @js($kategoriList->pluck('id')->all()))"
                           @checked(count($selectedKategoriIds) > 0 && count($selectedKategoriIds) === count($kategoriList))
                           class="w-4 h-4 rounded border-slate-300 dark:border-slate-700 text-up-primary accent-up-primary cursor-pointer">
                    <span class="font-semibold text-slate-900 dark:text-white">Pilih Semua ({{ count($kategoriList) }})</span>
                </label>
                <span class="text-xs font-mono tabular-nums">{{ count($selectedKategoriIds) }} dipilih</span>
            </div>

            @forelse($kategoriList as $k)
                @php
                    $isKategoriSelected = in_array($k->id, $selectedKategoriIds, true);
                    $kDepth = $k->tree_depth ?? $k->depth ?? 0;
                @endphp
                <div class="p-3.5 rounded-2xl border transition-colors {{ $isKategoriSelected ? 'bg-up-primary/10 border-up-primary/40' : 'bg-slate-50 dark:bg-slate-800/40 border-slate-200 dark:border-slate-700/60' }}">
                    <div class="flex items-start gap-3">
                        <input type="checkbox"
                               wire:model.live="selectedKategoriIds"
                               value="{{ $k->id }}"
                               class="mt-1 w-4 h-4 rounded border-slate-300 dark:border-slate-700 text-up-primary accent-up-primary cursor-pointer flex-shrink-0">
                        <div class="flex-1 min-w-0">
                            <div class="flex items-center justify-between gap-2">
                                <div class="flex items-center gap-1.5 truncate {{ $kDepth >= 2 ? 'pl-4' : ($kDepth === 1 ? 'pl-2' : '') }}">
                                    @if($kDepth >= 2)
                                        <span class="text-slate-400 text-xs font-mono select-none">&rdsh;&rdsh;</span>
                                        <span class="font-medium text-slate-700 dark:text-slate-200 text-xs truncate">{{ $k->nama }}</span>
                                    @elseif($kDepth === 1)
                                        <span class="text-slate-400 text-xs select-none">&rdsh;</span>
                                        <span class="font-semibold text-slate-900 dark:text-white text-xs truncate">{{ $k->nama }}</span>
                                    @else
                                        <span class="font-bold text-slate-900 dark:text-white text-xs truncate">{{ $k->nama }}</span>
                                    @endif
                                </div>
                                <button type="button" wire:click="toggleKategoriStatus({{ $k->id }})" class="cursor-pointer flex-shrink-0">
                                    <x-ui.badge :variant="$k->is_active ? 'success' : 'neutral'">{{ $k->is_active ? 'Aktif' : 'Nonaktif' }}</x-ui.badge>
                                </button>
                            </div>

                            <div class="flex flex-wrap items-center gap-1.5 mt-1.5">
                                @if($k->is_default || $k->slug === 'umum')
                                    <x-ui.badge variant="success">Default</x-ui.badge>
                                @elseif($kDepth >= 2)
                                    <x-ui.badge variant="info">Sub-sub dari {{ $k->parent?->nama }}</x-ui.badge>
                                @elseif($kDepth === 1)
                                    <x-ui.badge variant="neutral">Sub dari {{ $k->parent?->nama }}</x-ui.badge>
                                @else
                                    <x-ui.badge variant="info">Kategori Utama</x-ui.badge>
                                @endif
                                <span class="font-mono text-xs text-slate-500 dark:text-slate-400">#{{ $k->urutan }}</span>
                                <span class="font-mono text-xs text-slate-500 dark:text-slate-400 truncate max-w-[120px]">{{ $k->slug }}</span>
                            </div>

                            <div class="flex items-center justify-between pt-2.5 mt-2.5 border-t border-slate-200 dark:border-slate-700/60">
                                <span class="text-xs text-slate-500 dark:text-slate-400 font-medium">
                                    Produk: <span class="font-bold tabular-nums {{ $k->produk_count > 0 ? 'text-emerald-600 dark:text-emerald-400' : 'text-slate-500' }}">{{ $k->produk_count }}</span>
                                </span>
                                <div class="flex items-center gap-3">
                                    <button type="button" wire:click="openKategoriModal({{ $k->id }})" class="text-up-primary hover:underline font-semibold text-xs cursor-pointer">Edit</button>
                                    @if($k->is_default || $k->slug === 'umum')
                                        <span class="text-slate-400 text-xs cursor-not-allowed" title="Kategori default sistem dilindungi">Default</span>
                                    @else
                                        <button type="button" wire:click="hapusKategori({{ $k->id }})" wire:confirm="Hapus kategori ini? Semua produk terkait otomatis dialihkan ke kategori default Umum." class="text-rose-500 hover:underline text-xs cursor-pointer">Hapus</button>
                                    @endif
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            @empty
                <div class="py-8 text-center text-slate-500 text-xs">Belum ada kategori produk. Klik "+ Kategori Baru" untuk menambahkan.</div>
            @endforelse
        </div>

        <!-- Desktop Table (>= md) -->
        <div class="hidden md:block overflow-x-auto">
            <table class="w-full text-left text-xs text-slate-700 dark:text-slate-200 min-w-[760px] whitespace-nowrap">
                <thead class="text-slate-500 dark:text-slate-400 border-b border-slate-200 dark:border-slate-800 uppercase text-xs">
                    <tr>
                        <th class="py-2.5 px-3 w-10 text-center">
                            <input type="checkbox"
                                   wire:click="toggleSelectAll('kategori', @js($kategoriList->pluck('id')->all()))"
                                   @checked(count($selectedKategoriIds) > 0 && count($selectedKategoriIds) === count($kategoriList))
                                   class="w-4 h-4 rounded border-slate-300 dark:border-slate-700 text-up-primary accent-up-primary cursor-pointer">
                        </th>
                        <th class="py-2.5 px-3">Urutan</th>
                        <th class="py-2.5 px-3">Nama Kategori</th>
                        <th class="py-2.5 px-3">Slug / Path</th>
                        <th class="py-2.5 px-3">Tipe / Induk</th>
                        <th class="py-2.5 px-3 text-center">Jml Produk</th>
                        <th class="py-2.5 px-3 text-center">Status</th>
                        <th class="py-2.5 px-3 text-right">
                            @if(count($selectedKategoriIds) > 0)
                                <div class="inline-flex items-center gap-1.5">
                                    <button type="button" wire:click="openBatchEditModal" class="text-up-primary font-bold hover:underline cursor-pointer">Edit ({{ count($selectedKategoriIds) }})</button>
                                    <span class="text-slate-400">|</span>
                                    <button type="button" wire:click="batchHapus" wire:confirm="Hapus {{ count($selectedKategoriIds) }} item terpilih?" class="text-rose-500 font-bold hover:underline cursor-pointer">Hapus</button>
                                </div>
                            @else
                                Aksi
                            @endif
                        </th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100 dark:divide-slate-800">
                    @forelse($kategoriList as $k)
                        @php $kDepth = $k->tree_depth ?? $k->depth ?? 0; @endphp
                        <tr draggable="true"
                            data-kategori-id="{{ $k->id }}"
                            class="hover:bg-slate-50 dark:hover:bg-slate-800/40 transition-colors cursor-move {{ in_array($k->id, $selectedKategoriIds, true) ? 'bg-up-primary/10' : '' }}"
                            ondragstart="window.__katDragStart(event, {{ $k->id }})"
                            ondragover="window.__katDragOver(event)"
                            ondrop="window.__katDrop(event, {{ $k->id }})"
                            ondragend="window.__katDragEnd(event)">
                            <td class="py-2.5 px-3 text-center">
                                <input type="checkbox"
                                       wire:model.live="selectedKategoriIds"
                                       value="{{ $k->id }}"
                                       class="w-4 h-4 rounded border-slate-300 dark:border-slate-700 text-up-primary accent-up-primary cursor-pointer">
                            </td>
                            <td class="py-2.5 px-3 font-mono text-slate-500 dark:text-slate-400">{{ $k->urutan }}</td>
                            <td class="py-2.5 px-3">
                                @if($kDepth >= 2)
                                    <div class="flex items-center gap-1.5 pl-10">
                                        <span class="text-slate-400 font-mono text-xs select-none">&rdsh;&rdsh;</span>
                                        <span class="font-normal text-slate-700 dark:text-slate-200">{{ $k->nama }}</span>
                                    </div>
                                @elseif($kDepth === 1)
                                    <div class="flex items-center gap-1.5 pl-5">
                                        <span class="text-slate-400 select-none">&rdsh;</span>
                                        <span class="font-medium text-slate-900 dark:text-white">{{ $k->nama }}</span>
                                    </div>
                                @else
                                    <span class="font-bold text-slate-900 dark:text-white">{{ $k->nama }}</span>
                                @endif
                            </td>
                            <td class="py-2.5 px-3 font-mono text-xs text-slate-500 dark:text-slate-400">{{ $k->slug }}</td>
                            <td class="py-2.5 px-3">
                                @if($kDepth >= 2)
                                    <x-ui.badge variant="info">Sub-sub dari {{ $k->parent?->nama }}</x-ui.badge>
                                @elseif($kDepth === 1)
                                    <x-ui.badge variant="neutral">Sub dari {{ $k->parent?->nama }}</x-ui.badge>
                                @else
                                    <x-ui.badge variant="info">Kategori Utama</x-ui.badge>
                                @endif
                            </td>
                            <td class="py-2.5 px-3 text-center font-bold tabular-nums {{ $k->produk_count > 0 ? 'text-emerald-600 dark:text-emerald-400' : 'text-slate-400' }}">
                                {{ $k->produk_count }}
                            </td>
                            <td class="py-2.5 px-3 text-center">
                                <button type="button" wire:click="toggleKategoriStatus({{ $k->id }})" class="cursor-pointer">
                                    <x-ui.badge :variant="$k->is_active ? 'success' : 'neutral'">{{ $k->is_active ? 'Aktif' : 'Nonaktif' }}</x-ui.badge>
                                </button>
                            </td>
                            <td class="py-2.5 px-3 text-right space-x-2">
                                <button type="button" wire:click="openKategoriModal({{ $k->id }})" class="text-up-primary hover:underline font-semibold text-xs cursor-pointer">Edit</button>
                                @if($k->is_default || $k->slug === 'umum')
                                    <span class="text-slate-400 text-xs cursor-not-allowed" title="Kategori default sistem dilindungi">Default</span>
                                @else
                                    <button type="button" wire:click="hapusKategori({{ $k->id }})" wire:confirm="Hapus kategori ini? Semua produk terkait otomatis dialihkan ke kategori default Umum." class="text-rose-500 hover:underline text-xs cursor-pointer">Hapus</button>
                                @endif
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="8" class="py-6 text-center text-slate-500">Belum ada kategori produk. Klik "+ Kategori Baru" untuk menambahkan.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </x-ui.card>

    <script>
        (function () {
            let draggedId = null;
            let draggedRow = null;
            window.__katDragStart = function (e, id) {
                draggedId = id;
                draggedRow = e.currentTarget;
                e.dataTransfer.effectAllowed = 'move';
                e.dataTransfer.setData('text/plain', String(id));
                if (draggedRow) draggedRow.classList.add('opacity-50');
            };
            window.__katDragOver = function (e) {
                e.preventDefault();
                e.dataTransfer.dropEffect = 'move';
                const row = e.currentTarget;
                if (row && row !== draggedRow) {
                    row.classList.add('border-t-2', 'border-up-primary');
                }
            };
            window.__katDrop = function (e, targetId) {
                e.preventDefault();
                const row = e.currentTarget;
                if (row) row.classList.remove('border-t-2', 'border-up-primary');
                if (!draggedId || draggedId === targetId) return;
                const tbody = row.closest('tbody');
                if (!tbody) return;
                const draggedEl = tbody.querySelector('tr[data-kategori-id="' + draggedId + '"]');
                const targetEl = tbody.querySelector('tr[data-kategori-id="' + targetId + '"]');
                if (draggedEl && targetEl && draggedEl !== targetEl) {
                    tbody.insertBefore(draggedEl, targetEl);
                }
                const newOrder = Array.from(tbody.querySelectorAll('tr[data-kategori-id]'))
                    .map(r => parseInt(r.getAttribute('data-kategori-id'), 10))
                    .filter(n => !isNaN(n));
                if (newOrder.length > 0 && window.Livewire) {
                    let rootEl = tbody;
                    while (rootEl && !rootEl.hasAttribute('wire:id')) rootEl = rootEl.parentElement;
                    const comp = rootEl ? window.Livewire.find(rootEl.getAttribute('wire:id')) : null;
                    if (comp) comp.call('reorderKategori', newOrder);
                }
            };
            window.__katDragEnd = function () {
                if (draggedRow) draggedRow.classList.remove('opacity-50');
                document.querySelectorAll('tr[data-kategori-id]').forEach(r => r.classList.remove('border-t-2', 'border-up-primary'));
                draggedId = null;
                draggedRow = null;
            };
        })();
    </script>

@elseif($masterProdukSubTab === 'brand')
    @include('modules.rbac.livewire.partials.settings.master-produk.batch-bar', [
        'count' => count($selectedBrandIds),
        'label' => 'Brand Part',
        'confirmText' => 'Yakin ingin menghapus / menonaktifkan ' . count($selectedBrandIds) . ' brand part terpilih?',
    ])

    <x-ui.card class="p-5 space-y-4">
        <div>
            <h3 class="text-sm font-bold text-slate-900 dark:text-white">Master Brand Part (Pabrikan Sparepart)</h3>
            <p class="text-xs text-slate-500 dark:text-slate-400 mt-0.5">Kelola merk pabrikan suku cadang (Brand Part) seperti Olike, Hippo, Shinetsu, Vizz, dll.</p>
        </div>

        <!-- Mobile Card View (< md) -->
        <div class="block md:hidden space-y-2.5">
            <div class="flex items-center justify-between px-1 py-1 text-xs text-slate-500 dark:text-slate-400">
                <label class="flex items-center gap-2 cursor-pointer select-none">
                    <input type="checkbox"
                           wire:click="toggleSelectAll('brand', @js($brandList->pluck('id')->all()))"
                           @checked(count($selectedBrandIds) > 0 && count($selectedBrandIds) === count($brandList))
                           class="w-4 h-4 rounded border-slate-300 dark:border-slate-700 text-up-primary accent-up-primary cursor-pointer">
                    <span class="font-semibold text-slate-900 dark:text-white">Pilih Semua ({{ count($brandList) }})</span>
                </label>
                <span class="text-xs font-mono tabular-nums">{{ count($selectedBrandIds) }} dipilih</span>
            </div>

            @forelse($brandList as $b)
                @php $isBrandSelected = in_array($b->id, $selectedBrandIds, true); @endphp
                <div class="p-3.5 rounded-2xl border transition-colors {{ $isBrandSelected ? 'bg-up-primary/10 border-up-primary/40' : 'bg-slate-50 dark:bg-slate-800/40 border-slate-200 dark:border-slate-700/60' }}">
                    <div class="flex items-start gap-3">
                        <input type="checkbox" wire:model.live="selectedBrandIds" value="{{ $b->id }}" class="mt-1 w-4 h-4 rounded border-slate-300 dark:border-slate-700 text-up-primary accent-up-primary cursor-pointer flex-shrink-0">
                        <div class="flex-1 min-w-0">
                            <div class="flex items-center justify-between gap-2">
                                <div class="flex items-center gap-1.5 truncate">
                                    <span class="font-bold text-slate-900 dark:text-white text-xs truncate">{{ $b->nama }}</span>
                                    @if($b->is_default || $b->nama === 'Tanpa Merek')
                                        <x-ui.badge variant="success">Default</x-ui.badge>
                                    @endif
                                </div>
                                <button type="button" wire:click="toggleBrandStatus({{ $b->id }})" class="cursor-pointer flex-shrink-0">
                                    <x-ui.badge :variant="$b->is_active ? 'success' : 'neutral'">{{ $b->is_active ? 'Aktif' : 'Nonaktif' }}</x-ui.badge>
                                </button>
                            </div>
                            @if($b->keterangan)
                                <p class="text-xs text-slate-500 dark:text-slate-400 mt-1 line-clamp-2 leading-relaxed">{{ $b->keterangan }}</p>
                            @endif
                            <div class="flex items-center justify-between pt-2.5 mt-2.5 border-t border-slate-200 dark:border-slate-700/60">
                                <span class="text-xs text-slate-500 dark:text-slate-400 font-medium">
                                    Produk: <span class="font-bold tabular-nums {{ $b->produk_count > 0 ? 'text-emerald-600 dark:text-emerald-400' : 'text-slate-500' }}">{{ $b->produk_count }}</span>
                                </span>
                                <div class="flex items-center gap-3">
                                    <button type="button" wire:click="openBrandModal({{ $b->id }})" class="text-up-primary hover:underline font-semibold text-xs cursor-pointer">Edit</button>
                                    @if($b->is_default || $b->nama === 'Tanpa Merek')
                                        <span class="text-slate-400 text-xs cursor-not-allowed" title="Brand default sistem dilindungi">Default</span>
                                    @else
                                        <button type="button" wire:click="hapusBrand({{ $b->id }})" wire:confirm="Hapus brand part ini? Semua produk terkait otomatis dialihkan ke brand default Tanpa Merek." class="text-rose-500 hover:underline text-xs cursor-pointer">Hapus</button>
                                    @endif
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            @empty
                <div class="py-8 text-center text-slate-500 text-xs">Belum ada data brand part.</div>
            @endforelse
        </div>

        <!-- Desktop Table (>= md) -->
        <div class="hidden md:block overflow-x-auto">
            <table class="w-full text-left text-xs text-slate-700 dark:text-slate-200 min-w-[760px] whitespace-nowrap">
                <thead class="text-slate-500 dark:text-slate-400 border-b border-slate-200 dark:border-slate-800 uppercase text-xs">
                    <tr>
                        <th class="py-2.5 px-3 w-10 text-center">
                            <input type="checkbox"
                                   wire:click="toggleSelectAll('brand', @js($brandList->pluck('id')->all()))"
                                   @checked(count($selectedBrandIds) > 0 && count($selectedBrandIds) === count($brandList))
                                   class="w-4 h-4 rounded border-slate-300 dark:border-slate-700 text-up-primary accent-up-primary cursor-pointer">
                        </th>
                        <th class="py-2.5 px-3">Nama Brand Part</th>
                        <th class="py-2.5 px-3">Keterangan</th>
                        <th class="py-2.5 px-3 text-center">Jml Produk</th>
                        <th class="py-2.5 px-3 text-center">Status</th>
                        <th class="py-2.5 px-3 text-right">
                            @if(count($selectedBrandIds) > 0)
                                <div class="inline-flex items-center gap-1.5">
                                    <button type="button" wire:click="openBatchEditModal" class="text-up-primary font-bold hover:underline cursor-pointer">Edit ({{ count($selectedBrandIds) }})</button>
                                    <span class="text-slate-400">|</span>
                                    <button type="button" wire:click="batchHapus" wire:confirm="Hapus {{ count($selectedBrandIds) }} brand terpilih?" class="text-rose-500 font-bold hover:underline cursor-pointer">Hapus</button>
                                </div>
                            @else
                                Aksi
                            @endif
                        </th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100 dark:divide-slate-800">
                    @forelse($brandList as $b)
                        <tr class="hover:bg-slate-50 dark:hover:bg-slate-800/40 transition-colors {{ in_array($b->id, $selectedBrandIds, true) ? 'bg-up-primary/10' : '' }}">
                            <td class="py-2.5 px-3 text-center">
                                <input type="checkbox" wire:model.live="selectedBrandIds" value="{{ $b->id }}" class="w-4 h-4 rounded border-slate-300 dark:border-slate-700 text-up-primary accent-up-primary cursor-pointer">
                            </td>
                            <td class="py-2.5 px-3 font-bold text-slate-900 dark:text-white">
                                {{ $b->nama }}
                                @if($b->is_default || $b->nama === 'Tanpa Merek')
                                    <x-ui.badge variant="success" class="ml-1.5">Default</x-ui.badge>
                                @endif
                            </td>
                            <td class="py-2.5 px-3 text-slate-500 dark:text-slate-400">{{ $b->keterangan ?? '—' }}</td>
                            <td class="py-2.5 px-3 text-center font-bold tabular-nums {{ $b->produk_count > 0 ? 'text-emerald-600 dark:text-emerald-400' : 'text-slate-400' }}">
                                {{ $b->produk_count }}
                            </td>
                            <td class="py-2.5 px-3 text-center">
                                <button type="button" wire:click="toggleBrandStatus({{ $b->id }})" class="cursor-pointer">
                                    <x-ui.badge :variant="$b->is_active ? 'success' : 'neutral'">{{ $b->is_active ? 'Aktif' : 'Nonaktif' }}</x-ui.badge>
                                </button>
                            </td>
                            <td class="py-2.5 px-3 text-right space-x-2">
                                <button type="button" wire:click="openBrandModal({{ $b->id }})" class="text-up-primary hover:underline font-semibold text-xs cursor-pointer">Edit</button>
                                @if($b->is_default || $b->nama === 'Tanpa Merek')
                                    <span class="text-slate-400 text-xs cursor-not-allowed" title="Brand default sistem dilindungi">Default</span>
                                @else
                                    <button type="button" wire:click="hapusBrand({{ $b->id }})" wire:confirm="Hapus brand part ini? Semua produk terkait otomatis dialihkan ke brand default Tanpa Merek." class="text-rose-500 hover:underline text-xs cursor-pointer">Hapus</button>
                                @endif
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="6" class="py-6 text-center text-slate-500">Belum ada data brand part.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </x-ui.card>

@elseif($masterProdukSubTab === 'kualitas')
    @include('modules.rbac.livewire.partials.settings.master-produk.batch-bar', [
        'count' => count($selectedKualitasIds),
        'label' => 'Tingkat Kualitas',
        'confirmText' => 'Yakin ingin menghapus / menonaktifkan ' . count($selectedKualitasIds) . ' tingkat kualitas terpilih?',
    ])

    <x-ui.card class="p-5 space-y-4">
        <div>
            <h3 class="text-sm font-bold text-slate-900 dark:text-white">Master Tingkat Kualitas</h3>
            <p class="text-xs text-slate-500 dark:text-slate-400 mt-0.5">Klasifikasi kualitas suku cadang (Original, Grade A, OEM, dll).</p>
        </div>

        <!-- Mobile Card View (< md) -->
        <div class="block md:hidden space-y-2.5">
            <div class="flex items-center justify-between px-1 py-1 text-xs text-slate-500 dark:text-slate-400">
                <label class="flex items-center gap-2 cursor-pointer select-none">
                    <input type="checkbox"
                           wire:click="toggleSelectAll('kualitas', @js($kualitasList->pluck('id')->all()))"
                           @checked(count($selectedKualitasIds) > 0 && count($selectedKualitasIds) === count($kualitasList))
                           class="w-4 h-4 rounded border-slate-300 dark:border-slate-700 text-up-primary accent-up-primary cursor-pointer">
                    <span class="font-semibold text-slate-900 dark:text-white">Pilih Semua ({{ count($kualitasList) }})</span>
                </label>
                <span class="text-xs font-mono tabular-nums">{{ count($selectedKualitasIds) }} dipilih</span>
            </div>

            @forelse($kualitasList as $k)
                @php $isKualitasSelected = in_array($k->id, $selectedKualitasIds, true); @endphp
                <div class="p-3.5 rounded-2xl border transition-colors {{ $isKualitasSelected ? 'bg-up-primary/10 border-up-primary/40' : 'bg-slate-50 dark:bg-slate-800/40 border-slate-200 dark:border-slate-700/60' }}">
                    <div class="flex items-start gap-3">
                        <input type="checkbox" wire:model.live="selectedKualitasIds" value="{{ $k->id }}" class="mt-1 w-4 h-4 rounded border-slate-300 dark:border-slate-700 text-up-primary accent-up-primary cursor-pointer flex-shrink-0">
                        <div class="flex-1 min-w-0">
                            <div class="flex items-center justify-between gap-2">
                                <span class="font-bold text-slate-900 dark:text-white text-xs truncate">{{ $k->nama }}</span>
                                <button type="button" wire:click="toggleKualitasStatus({{ $k->id }})" class="cursor-pointer flex-shrink-0">
                                    <x-ui.badge :variant="$k->is_active ? 'success' : 'neutral'">{{ $k->is_active ? 'Aktif' : 'Nonaktif' }}</x-ui.badge>
                                </button>
                            </div>
                            <div class="flex flex-wrap items-center gap-1.5 mt-1.5">
                                @if($k->brand)
                                    <x-ui.badge variant="info">{{ $k->brand->nama }}</x-ui.badge>
                                @else
                                    <x-ui.badge variant="neutral">Universal</x-ui.badge>
                                @endif
                            </div>
                            @if($k->keterangan)
                                <p class="text-xs text-slate-500 dark:text-slate-400 mt-1 line-clamp-2 leading-relaxed">{{ $k->keterangan }}</p>
                            @endif
                            <div class="flex items-center justify-between pt-2.5 mt-2.5 border-t border-slate-200 dark:border-slate-700/60">
                                <span class="text-xs text-slate-500 dark:text-slate-400 font-medium">
                                    Produk: <span class="font-bold tabular-nums {{ $k->produk_count > 0 ? 'text-emerald-600 dark:text-emerald-400' : 'text-slate-500' }}">{{ $k->produk_count }}</span>
                                </span>
                                <div class="flex items-center gap-3">
                                    <button type="button" wire:click="openKualitasModal({{ $k->id }})" class="text-up-primary hover:underline font-semibold text-xs cursor-pointer">Edit</button>
                                    @if($k->is_default || ($k->nama === 'Standar' && $k->brand_id === null))
                                        <span class="text-slate-400 text-xs cursor-not-allowed" title="Kualitas default sistem dilindungi">Default</span>
                                    @else
                                        <button type="button" wire:click="hapusKualitas({{ $k->id }})" wire:confirm="Hapus kualitas ini? Semua produk terkait otomatis dialihkan ke kualitas default Standar." class="text-rose-500 hover:underline text-xs cursor-pointer">Hapus</button>
                                    @endif
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            @empty
                <div class="py-8 text-center text-slate-500 text-xs">Belum ada data tingkat kualitas.</div>
            @endforelse
        </div>

        <!-- Desktop Table (>= md) -->
        <div class="hidden md:block overflow-x-auto">
            <table class="w-full text-left text-xs text-slate-700 dark:text-slate-200 min-w-[760px] whitespace-nowrap">
                <thead class="text-slate-500 dark:text-slate-400 border-b border-slate-200 dark:border-slate-800 uppercase text-xs">
                    <tr>
                        <th class="py-2.5 px-3 w-10 text-center">
                            <input type="checkbox"
                                   wire:click="toggleSelectAll('kualitas', @js($kualitasList->pluck('id')->all()))"
                                   @checked(count($selectedKualitasIds) > 0 && count($selectedKualitasIds) === count($kualitasList))
                                   class="w-4 h-4 rounded border-slate-300 dark:border-slate-700 text-up-primary accent-up-primary cursor-pointer">
                        </th>
                        <th class="py-2.5 px-3">Tingkat Kualitas</th>
                        <th class="py-2.5 px-3">Brand Part Induk</th>
                        <th class="py-2.5 px-3">Keterangan</th>
                        <th class="py-2.5 px-3 text-center">Jml Produk</th>
                        <th class="py-2.5 px-3 text-center">Status</th>
                        <th class="py-2.5 px-3 text-right">
                            @if(count($selectedKualitasIds) > 0)
                                <div class="inline-flex items-center gap-1.5">
                                    <button type="button" wire:click="openBatchEditModal" class="text-up-primary font-bold hover:underline cursor-pointer">Edit ({{ count($selectedKualitasIds) }})</button>
                                    <span class="text-slate-400">|</span>
                                    <button type="button" wire:click="batchHapus" wire:confirm="Hapus {{ count($selectedKualitasIds) }} kualitas terpilih?" class="text-rose-500 font-bold hover:underline cursor-pointer">Hapus</button>
                                </div>
                            @else
                                Aksi
                            @endif
                        </th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100 dark:divide-slate-800">
                    @forelse($kualitasList as $k)
                        <tr class="hover:bg-slate-50 dark:hover:bg-slate-800/40 transition-colors {{ in_array($k->id, $selectedKualitasIds, true) ? 'bg-up-primary/10' : '' }}">
                            <td class="py-2.5 px-3 text-center">
                                <input type="checkbox" wire:model.live="selectedKualitasIds" value="{{ $k->id }}" class="w-4 h-4 rounded border-slate-300 dark:border-slate-700 text-up-primary accent-up-primary cursor-pointer">
                            </td>
                            <td class="py-2.5 px-3 font-bold text-slate-900 dark:text-white">
                                {{ $k->nama }}
                                @if($k->is_default || ($k->nama === 'Standar' && $k->brand_id === null))
                                    <x-ui.badge variant="success" class="ml-1.5">Default</x-ui.badge>
                                @endif
                            </td>
                            <td class="py-2.5 px-3">
                                @if($k->brand)
                                    <x-ui.badge variant="info">{{ $k->brand->nama }}</x-ui.badge>
                                @else
                                    <x-ui.badge variant="neutral">Universal</x-ui.badge>
                                @endif
                            </td>
                            <td class="py-2.5 px-3 text-slate-500 dark:text-slate-400">{{ $k->keterangan ?? '—' }}</td>
                            <td class="py-2.5 px-3 text-center font-bold tabular-nums {{ $k->produk_count > 0 ? 'text-emerald-600 dark:text-emerald-400' : 'text-slate-400' }}">
                                {{ $k->produk_count }}
                            </td>
                            <td class="py-2.5 px-3 text-center">
                                <button type="button" wire:click="toggleKualitasStatus({{ $k->id }})" class="cursor-pointer">
                                    <x-ui.badge :variant="$k->is_active ? 'success' : 'neutral'">{{ $k->is_active ? 'Aktif' : 'Nonaktif' }}</x-ui.badge>
                                </button>
                            </td>
                            <td class="py-2.5 px-3 text-right space-x-2">
                                <button type="button" wire:click="openKualitasModal({{ $k->id }})" class="text-up-primary hover:underline font-semibold text-xs cursor-pointer">Edit</button>
                                @if($k->is_default || ($k->nama === 'Standar' && $k->brand_id === null))
                                    <span class="text-slate-400 text-xs cursor-not-allowed" title="Kualitas default sistem dilindungi">Default</span>
                                @else
                                    <button type="button" wire:click="hapusKualitas({{ $k->id }})" wire:confirm="Hapus kualitas ini? Semua produk terkait otomatis dialihkan ke kualitas default Standar." class="text-rose-500 hover:underline text-xs cursor-pointer">Hapus</button>
                                @endif
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="7" class="py-6 text-center text-slate-500">Belum ada data tingkat kualitas.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </x-ui.card>
@endif
