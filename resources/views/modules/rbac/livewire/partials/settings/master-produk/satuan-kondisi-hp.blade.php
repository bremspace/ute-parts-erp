@if($masterProdukSubTab === 'satuan')
    @include('modules.rbac.livewire.partials.settings.master-produk.batch-bar', [
        'count' => count($selectedSatuanIds),
        'label' => 'Satuan',
        'confirmText' => 'Yakin ingin menghapus / menonaktifkan ' . count($selectedSatuanIds) . ' satuan unit terpilih?',
    ])

    <x-ui.card class="p-5 space-y-4">
        <div>
            <h3 class="text-sm font-bold text-slate-900 dark:text-white">Master Satuan Unit (UOM)</h3>
            <p class="text-xs text-slate-500 dark:text-slate-400 mt-0.5">Daftar satuan kuantitas barang inventaris (pcs, unit, box, set, dll).</p>
        </div>

        <div class="block md:hidden space-y-2.5">
            <div class="flex items-center justify-between px-1 py-1 text-xs text-slate-500 dark:text-slate-400">
                <label class="flex items-center gap-2 cursor-pointer select-none">
                    <input type="checkbox"
                           wire:click="toggleSelectAll('satuan', @js($satuanList->pluck('id')->all()))"
                           @checked(count($selectedSatuanIds) > 0 && count($selectedSatuanIds) === count($satuanList))
                           class="w-4 h-4 rounded border-slate-300 dark:border-slate-700 text-up-primary accent-up-primary cursor-pointer">
                    <span class="font-semibold text-slate-900 dark:text-white">Pilih Semua ({{ count($satuanList) }})</span>
                </label>
                <span class="text-xs font-mono tabular-nums">{{ count($selectedSatuanIds) }} dipilih</span>
            </div>

            @forelse($satuanList as $s)
                @php $isSatuanSelected = in_array($s->id, $selectedSatuanIds, true); @endphp
                <div class="p-3.5 rounded-2xl border transition-colors {{ $isSatuanSelected ? 'bg-up-primary/10 border-up-primary/40' : 'bg-slate-50 dark:bg-slate-800/40 border-slate-200 dark:border-slate-700/60' }}">
                    <div class="flex items-start gap-3">
                        <input type="checkbox" wire:model.live="selectedSatuanIds" value="{{ $s->id }}" class="mt-1 w-4 h-4 rounded border-slate-300 dark:border-slate-700 text-up-primary accent-up-primary cursor-pointer flex-shrink-0">
                        <div class="flex-1 min-w-0">
                            <div class="flex items-center justify-between gap-2">
                                <div class="flex items-center gap-2 truncate">
                                    <span class="px-2 py-0.5 rounded bg-up-primary/15 font-mono font-bold text-up-primary text-xs">{{ $s->kode }}</span>
                                    <span class="font-bold text-slate-900 dark:text-white text-xs truncate">{{ $s->nama }}</span>
                                    @if($s->is_default || strtolower($s->kode) === 'pcs')
                                        <x-ui.badge variant="success">Default</x-ui.badge>
                                    @endif
                                </div>
                                <button type="button" wire:click="toggleSatuanStatus({{ $s->id }})" class="cursor-pointer flex-shrink-0">
                                    <x-ui.badge :variant="$s->is_active ? 'success' : 'neutral'">{{ $s->is_active ? 'Aktif' : 'Nonaktif' }}</x-ui.badge>
                                </button>
                            </div>
                            <div class="flex items-center justify-end gap-3 pt-2.5 mt-2.5 border-t border-slate-200 dark:border-slate-700/60">
                                <button type="button" wire:click="openSatuanModal({{ $s->id }})" class="text-up-primary hover:underline font-semibold text-xs cursor-pointer">Edit</button>
                                @if($s->is_default || strtolower($s->kode) === 'pcs')
                                    <span class="text-slate-400 text-xs cursor-not-allowed" title="Satuan default sistem dilindungi">Default</span>
                                @else
                                    <button type="button" wire:click="hapusSatuan({{ $s->id }})" wire:confirm="Hapus satuan ini? Semua produk terkait otomatis dialihkan ke satuan default pcs." class="text-rose-500 hover:underline text-xs cursor-pointer">Hapus</button>
                                @endif
                            </div>
                        </div>
                    </div>
                </div>
            @empty
                <div class="py-8 text-center text-slate-500 text-xs">Belum ada data satuan unit.</div>
            @endforelse
        </div>

        <div class="hidden md:block overflow-x-auto">
            <table class="w-full text-left text-xs text-slate-700 dark:text-slate-200 min-w-[760px] whitespace-nowrap">
                <thead class="text-slate-500 dark:text-slate-400 border-b border-slate-200 dark:border-slate-800 uppercase text-xs">
                    <tr>
                        <th class="py-2.5 px-3 w-10 text-center">
                            <input type="checkbox"
                                   wire:click="toggleSelectAll('satuan', @js($satuanList->pluck('id')->all()))"
                                   @checked(count($selectedSatuanIds) > 0 && count($selectedSatuanIds) === count($satuanList))
                                   class="w-4 h-4 rounded border-slate-300 dark:border-slate-700 text-up-primary accent-up-primary cursor-pointer">
                        </th>
                        <th class="py-2.5 px-3">Kode Satuan</th>
                        <th class="py-2.5 px-3">Nama Satuan</th>
                        <th class="py-2.5 px-3 text-center">Status</th>
                        <th class="py-2.5 px-3 text-right">
                            @if(count($selectedSatuanIds) > 0)
                                <div class="inline-flex items-center gap-1.5">
                                    <button type="button" wire:click="openBatchEditModal" class="text-up-primary font-bold hover:underline cursor-pointer">Edit ({{ count($selectedSatuanIds) }})</button>
                                    <span class="text-slate-400">|</span>
                                    <button type="button" wire:click="batchHapus" wire:confirm="Hapus {{ count($selectedSatuanIds) }} satuan terpilih?" class="text-rose-500 font-bold hover:underline cursor-pointer">Hapus</button>
                                </div>
                            @else
                                Aksi
                            @endif
                        </th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100 dark:divide-slate-800">
                    @forelse($satuanList as $s)
                        <tr class="hover:bg-slate-50 dark:hover:bg-slate-800/40 transition-colors {{ in_array($s->id, $selectedSatuanIds, true) ? 'bg-up-primary/10' : '' }}">
                            <td class="py-2.5 px-3 text-center">
                                <input type="checkbox" wire:model.live="selectedSatuanIds" value="{{ $s->id }}" class="w-4 h-4 rounded border-slate-300 dark:border-slate-700 text-up-primary accent-up-primary cursor-pointer">
                            </td>
                            <td class="py-2.5 px-3 font-mono font-bold text-up-primary">
                                {{ $s->kode }}
                                @if($s->is_default || strtolower($s->kode) === 'pcs')
                                    <x-ui.badge variant="success" class="ml-1.5">Default</x-ui.badge>
                                @endif
                            </td>
                            <td class="py-2.5 px-3 text-slate-900 dark:text-white font-medium">{{ $s->nama }}</td>
                            <td class="py-2.5 px-3 text-center">
                                <button type="button" wire:click="toggleSatuanStatus({{ $s->id }})" class="cursor-pointer">
                                    <x-ui.badge :variant="$s->is_active ? 'success' : 'neutral'">{{ $s->is_active ? 'Aktif' : 'Nonaktif' }}</x-ui.badge>
                                </button>
                            </td>
                            <td class="py-2.5 px-3 text-right space-x-2">
                                <button type="button" wire:click="openSatuanModal({{ $s->id }})" class="text-up-primary hover:underline font-semibold text-xs cursor-pointer">Edit</button>
                                @if($s->is_default || strtolower($s->kode) === 'pcs')
                                    <span class="text-slate-400 text-xs cursor-not-allowed" title="Satuan default sistem dilindungi">Default</span>
                                @else
                                    <button type="button" wire:click="hapusSatuan({{ $s->id }})" wire:confirm="Hapus satuan ini? Semua produk terkait otomatis dialihkan ke satuan default pcs." class="text-rose-500 hover:underline text-xs cursor-pointer">Hapus</button>
                                @endif
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="5" class="py-6 text-center text-slate-500">Belum ada data satuan unit.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </x-ui.card>

@elseif($masterProdukSubTab === 'kondisi')
    @include('modules.rbac.livewire.partials.settings.master-produk.batch-bar', [
        'count' => count($selectedKondisiKodes),
        'label' => 'Kondisi',
        'confirmText' => 'Yakin ingin menghapus / menonaktifkan ' . count($selectedKondisiKodes) . ' kondisi terpilih?',
    ])

    <x-ui.card class="p-5 space-y-4">
        <div>
            <h3 class="text-sm font-bold text-slate-900 dark:text-white">Master Opsi Kondisi Produk (Gaya SID Retail Pro)</h3>
            <p class="text-xs text-slate-500 dark:text-slate-400 mt-0.5">Klasifikasi kondisi fisik suku cadang berindikator warna visual untuk kemudahan kasir &amp; gudang.</p>
        </div>

        <div class="block md:hidden space-y-2.5">
            <div class="flex items-center justify-between px-1 py-1 text-xs text-slate-500 dark:text-slate-400">
                <label class="flex items-center gap-2 cursor-pointer select-none">
                    <input type="checkbox"
                           wire:click="toggleSelectAll('kondisi', @js(collect($kondisiList)->pluck('kode')->all()))"
                           @checked(count($selectedKondisiKodes) > 0 && count($selectedKondisiKodes) === count($kondisiList))
                           class="w-4 h-4 rounded border-slate-300 dark:border-slate-700 text-up-primary accent-up-primary cursor-pointer">
                    <span class="font-semibold text-slate-900 dark:text-white">Pilih Semua ({{ count($kondisiList) }})</span>
                </label>
                <span class="text-xs font-mono tabular-nums">{{ count($selectedKondisiKodes) }} dipilih</span>
            </div>

            @forelse($kondisiList as $c)
                @php
                    $warna = $c['warna'] ?? 'emerald';
                    $hex = $c['hex'] ?? '#10b981';
                    $badgeClasses = match($warna) {
                        'emerald' => 'bg-emerald-500/15 text-emerald-700 dark:text-emerald-300 border-emerald-500/30',
                        'blue' => 'bg-blue-500/15 text-blue-700 dark:text-blue-300 border-blue-500/30',
                        'cyan' => 'bg-cyan-500/15 text-cyan-700 dark:text-cyan-300 border-cyan-500/30',
                        'amber' => 'bg-amber-500/15 text-amber-700 dark:text-amber-300 border-amber-500/30',
                        'rose' => 'bg-rose-500/15 text-rose-700 dark:text-rose-300 border-rose-500/30',
                        'purple' => 'bg-purple-500/15 text-purple-700 dark:text-purple-300 border-purple-500/30',
                        default => 'bg-slate-500/15 text-slate-700 dark:text-slate-300 border-slate-500/30',
                    };
                    $isKondisiSelected = in_array($c['kode'], $selectedKondisiKodes, true);
                @endphp
                <div class="p-3.5 rounded-2xl border transition-colors {{ $isKondisiSelected ? 'bg-up-primary/10 border-up-primary/40' : 'bg-slate-50 dark:bg-slate-800/40 border-slate-200 dark:border-slate-700/60' }}">
                    <div class="flex items-start gap-3">
                        <input type="checkbox" wire:model.live="selectedKondisiKodes" value="{{ $c['kode'] }}" class="mt-1 w-4 h-4 rounded border-slate-300 dark:border-slate-700 text-up-primary accent-up-primary cursor-pointer flex-shrink-0">
                        <div class="flex-1 min-w-0">
                            <div class="flex items-center justify-between gap-2">
                                <div class="flex items-center gap-2 truncate">
                                    <span class="inline-flex items-center gap-1.5 px-2.5 py-0.5 rounded-full text-xs font-bold border {{ $badgeClasses }}">
                                        <span class="w-2 h-2 rounded-full inline-block" style="background-color: {{ $hex }}"></span>
                                        <span>{{ $c['nama'] }}</span>
                                    </span>
                                    <span class="font-mono text-xs text-slate-500 dark:text-slate-400">{{ $c['kode'] }}</span>
                                </div>
                                <button type="button" wire:click="toggleKondisiStatus('{{ $c['kode'] }}')" class="cursor-pointer flex-shrink-0">
                                    <x-ui.badge :variant="($c['is_active'] ?? true) ? 'success' : 'neutral'">{{ ($c['is_active'] ?? true) ? 'Aktif' : 'Nonaktif' }}</x-ui.badge>
                                </button>
                            </div>
                            @if($c['keterangan'] ?? false)
                                <p class="text-xs text-slate-600 dark:text-slate-300 mt-1.5 line-clamp-2 leading-relaxed">{{ $c['keterangan'] }}</p>
                            @endif
                            <div class="flex items-center justify-between pt-2.5 mt-2.5 border-t border-slate-200 dark:border-slate-700/60">
                                <div class="flex items-center gap-1.5">
                                    <span class="w-3 h-3 rounded-full border border-slate-300 dark:border-slate-700" style="background-color: {{ $hex }}"></span>
                                    <span class="font-mono text-xs text-slate-500 dark:text-slate-400">{{ ucfirst($warna) }}</span>
                                </div>
                                <div class="flex items-center gap-3">
                                    <button type="button" wire:click="openKondisiModal('{{ $c['kode'] }}')" class="text-up-primary hover:underline font-semibold text-xs cursor-pointer">Edit</button>
                                    @if($c['kode'] === 'baru' || !empty($c['is_default']))
                                        <span class="text-slate-400 text-xs cursor-not-allowed" title="Kondisi default sistem dilindungi">Default</span>
                                    @else
                                        <button type="button" wire:click="hapusKondisi('{{ $c['kode'] }}')" wire:confirm="Hapus kondisi ini? Semua produk terkait otomatis dialihkan ke kondisi default Baru." class="text-rose-500 hover:underline text-xs cursor-pointer">Hapus</button>
                                    @endif
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            @empty
                <div class="py-8 text-center text-slate-500 text-xs">Belum ada opsi kondisi.</div>
            @endforelse
        </div>

        <div class="hidden md:block overflow-x-auto">
            <table class="w-full text-left text-xs text-slate-700 dark:text-slate-200 min-w-[760px] whitespace-nowrap">
                <thead class="text-slate-500 dark:text-slate-400 border-b border-slate-200 dark:border-slate-800 uppercase text-xs">
                    <tr>
                        <th class="py-2.5 px-3 w-10 text-center">
                            <input type="checkbox"
                                   wire:click="toggleSelectAll('kondisi', @js(collect($kondisiList)->pluck('kode')->all()))"
                                   @checked(count($selectedKondisiKodes) > 0 && count($selectedKondisiKodes) === count($kondisiList))
                                   class="w-4 h-4 rounded border-slate-300 dark:border-slate-700 text-up-primary accent-up-primary cursor-pointer">
                        </th>
                        <th class="py-2.5 px-3">Kode</th>
                        <th class="py-2.5 px-3">Nama Label Kondisi</th>
                        <th class="py-2.5 px-3">Indikator Warna</th>
                        <th class="py-2.5 px-3">Keterangan / Karakteristik</th>
                        <th class="py-2.5 px-3 text-center">Status</th>
                        <th class="py-2.5 px-3 text-right">
                            @if(count($selectedKondisiKodes) > 0)
                                <div class="inline-flex items-center gap-1.5">
                                    <button type="button" wire:click="openBatchEditModal" class="text-up-primary font-bold hover:underline cursor-pointer">Edit ({{ count($selectedKondisiKodes) }})</button>
                                    <span class="text-slate-400">|</span>
                                    <button type="button" wire:click="batchHapus" wire:confirm="Hapus {{ count($selectedKondisiKodes) }} kondisi terpilih?" class="text-rose-500 font-bold hover:underline cursor-pointer">Hapus</button>
                                </div>
                            @else
                                Aksi
                            @endif
                        </th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100 dark:divide-slate-800">
                    @forelse($kondisiList as $c)
                        @php
                            $warna = $c['warna'] ?? 'emerald';
                            $hex = $c['hex'] ?? '#10b981';
                            $badgeClasses = match($warna) {
                                'emerald' => 'bg-emerald-500/15 text-emerald-700 dark:text-emerald-300 border-emerald-500/30',
                                'blue' => 'bg-blue-500/15 text-blue-700 dark:text-blue-300 border-blue-500/30',
                                'cyan' => 'bg-cyan-500/15 text-cyan-700 dark:text-cyan-300 border-cyan-500/30',
                                'amber' => 'bg-amber-500/15 text-amber-700 dark:text-amber-300 border-amber-500/30',
                                'rose' => 'bg-rose-500/15 text-rose-700 dark:text-rose-300 border-rose-500/30',
                                'purple' => 'bg-purple-500/15 text-purple-700 dark:text-purple-300 border-purple-500/30',
                                default => 'bg-slate-500/15 text-slate-700 dark:text-slate-300 border-slate-500/30',
                            };
                        @endphp
                        <tr class="hover:bg-slate-50 dark:hover:bg-slate-800/40 transition-colors {{ in_array($c['kode'], $selectedKondisiKodes, true) ? 'bg-up-primary/10' : '' }}">
                            <td class="py-2.5 px-3 text-center">
                                <input type="checkbox" wire:model.live="selectedKondisiKodes" value="{{ $c['kode'] }}" class="w-4 h-4 rounded border-slate-300 dark:border-slate-700 text-up-primary accent-up-primary cursor-pointer">
                            </td>
                            <td class="py-2.5 px-3 font-mono text-slate-500 dark:text-slate-400">{{ $c['kode'] }}</td>
                            <td class="py-2.5 px-3 font-bold">
                                <span class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-full text-xs font-bold border {{ $badgeClasses }}">
                                    <span class="w-2 h-2 rounded-full inline-block" style="background-color: {{ $hex }}"></span>
                                    <span>{{ $c['nama'] }}</span>
                                </span>
                            </td>
                            <td class="py-2.5 px-3">
                                <div class="flex items-center gap-2">
                                    <span class="w-3.5 h-3.5 rounded-full border border-slate-300 dark:border-slate-700" style="background-color: {{ $hex }}"></span>
                                    <span class="font-mono text-xs text-slate-600 dark:text-slate-300">{{ ucfirst($warna) }} ({{ $hex }})</span>
                                </div>
                            </td>
                            <td class="py-2.5 px-3 text-slate-600 dark:text-slate-300 max-w-xs truncate">{{ $c['keterangan'] ?? '—' }}</td>
                            <td class="py-2.5 px-3 text-center">
                                <button type="button" wire:click="toggleKondisiStatus('{{ $c['kode'] }}')" class="cursor-pointer">
                                    <x-ui.badge :variant="($c['is_active'] ?? true) ? 'success' : 'neutral'">{{ ($c['is_active'] ?? true) ? 'Aktif' : 'Nonaktif' }}</x-ui.badge>
                                </button>
                            </td>
                            <td class="py-2.5 px-3 text-right space-x-2">
                                <button type="button" wire:click="openKondisiModal('{{ $c['kode'] }}')" class="text-up-primary hover:underline font-semibold text-xs cursor-pointer">Edit</button>
                                @if($c['kode'] === 'baru' || !empty($c['is_default']))
                                    <span class="text-slate-400 text-xs cursor-not-allowed" title="Kondisi default sistem dilindungi">Default</span>
                                @else
                                    <button type="button" wire:click="hapusKondisi('{{ $c['kode'] }}')" wire:confirm="Hapus kondisi ini? Semua produk terkait otomatis dialihkan ke kondisi default Baru." class="text-rose-500 hover:underline text-xs cursor-pointer">Hapus</button>
                                @endif
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="7" class="py-6 text-center text-slate-500">Belum ada opsi kondisi.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </x-ui.card>

@elseif($masterProdukSubTab === 'merk_hp')
    <x-ui.card class="p-5 space-y-4">
        <div>
            <h3 class="text-sm font-bold text-slate-900 dark:text-white">Master Merk Smartphone</h3>
            <p class="text-xs text-slate-500 dark:text-slate-400 mt-0.5">Daftar pabrikan perangkat ponsel untuk pengelompokan tipe &amp; model kompatibilitas.</p>
        </div>

        <div class="block md:hidden space-y-2.5">
            @forelse($merkHpList as $m)
                <div class="p-3.5 rounded-2xl border bg-slate-50 dark:bg-slate-800/40 border-slate-200 dark:border-slate-700/60">
                    <div class="flex items-center justify-between gap-2">
                        <span class="font-bold text-slate-900 dark:text-white text-xs">{{ $m->merk }}</span>
                        <x-ui.badge variant="info">{{ $m->total_model }} Model ({{ $m->total_aktif }} Aktif)</x-ui.badge>
                    </div>
                    <div class="flex items-center justify-end gap-3 pt-2.5 mt-2.5 border-t border-slate-200 dark:border-slate-700/60">
                        <button type="button" wire:click="openMerkHpModal('{{ $m->merk }}')" class="text-up-primary hover:underline font-semibold text-xs cursor-pointer">Ubah Nama</button>
                        @if(strtolower(trim($m->merk)) === 'universal')
                            <span class="text-slate-400 text-xs cursor-not-allowed" title="Merk HP default sistem dilindungi">Default</span>
                        @else
                            <button type="button" wire:click="hapusMerkHp('{{ $m->merk }}')" wire:confirm="Hapus merk HP ini? Semua produk terkait otomatis dialihkan ke tipe HP default Universal." class="text-rose-500 hover:underline text-xs cursor-pointer">Hapus</button>
                        @endif
                    </div>
                </div>
            @empty
                <div class="py-8 text-center text-slate-500 text-xs">Belum ada data merk HP terdaftar.</div>
            @endforelse
        </div>

        <div class="hidden md:block overflow-x-auto">
            <table class="w-full text-left text-xs text-slate-700 dark:text-slate-200 min-w-[500px] whitespace-nowrap">
                <thead class="text-slate-500 dark:text-slate-400 border-b border-slate-200 dark:border-slate-800 uppercase text-xs">
                    <tr>
                        <th class="py-2.5 px-3">Merek Smartphone</th>
                        <th class="py-2.5 px-3 text-center">Jumlah Model Terdaftar</th>
                        <th class="py-2.5 px-3 text-center">Model Aktif</th>
                        <th class="py-2.5 px-3 text-right">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100 dark:divide-slate-800">
                    @forelse($merkHpList as $m)
                        <tr class="hover:bg-slate-50 dark:hover:bg-slate-800/40 transition-colors">
                            <td class="py-2.5 px-3 font-semibold text-slate-900 dark:text-white">{{ $m->merk }}</td>
                            <td class="py-2.5 px-3 text-center font-bold tabular-nums text-emerald-600 dark:text-emerald-400">{{ $m->total_model }}</td>
                            <td class="py-2.5 px-3 text-center font-bold tabular-nums text-slate-600 dark:text-slate-300">{{ $m->total_aktif }}</td>
                            <td class="py-2.5 px-3 text-right space-x-2">
                                <button type="button" wire:click="openMerkHpModal('{{ $m->merk }}')" class="text-up-primary hover:underline font-semibold text-xs cursor-pointer">Ubah Nama</button>
                                @if(strtolower(trim($m->merk)) === 'universal')
                                    <span class="text-slate-400 text-xs cursor-not-allowed" title="Merk HP default sistem dilindungi">Default</span>
                                @else
                                    <button type="button" wire:click="hapusMerkHp('{{ $m->merk }}')" wire:confirm="Hapus merk HP ini? Semua produk terkait otomatis dialihkan ke tipe HP default Universal." class="text-rose-500 hover:underline text-xs cursor-pointer">Hapus</button>
                                @endif
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="4" class="py-6 text-center text-slate-500">Belum ada data merk HP terdaftar.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </x-ui.card>

@elseif($masterProdukSubTab === 'tipe_hp')
    @include('modules.rbac.livewire.partials.settings.master-produk.batch-bar', [
        'count' => count($selectedTipeHpIds),
        'label' => 'Tipe HP',
        'confirmText' => 'Yakin ingin menghapus / menonaktifkan ' . count($selectedTipeHpIds) . ' tipe HP terpilih?',
    ])

    <x-ui.card class="p-5 space-y-4">
        <div>
            <h3 class="text-sm font-bold text-slate-900 dark:text-white">Master Tipe HP / Perangkat Kompatibel</h3>
            <p class="text-xs text-slate-500 dark:text-slate-400 mt-0.5">Database tipe perangkat untuk pemetaan kompatibilitas sparepart.</p>
        </div>

        <div class="flex items-center justify-between gap-3 flex-wrap">
            <div class="flex items-center gap-2">
                <span class="text-xs text-slate-500 dark:text-slate-400 font-semibold">Filter Merek:</span>
                <select wire:model.live="filterTipeHpMerk" class="ui-input text-xs font-medium cursor-pointer">
                    <option value="">Semua Merek ({{ count($merkHpList) }})</option>
                    @foreach($merkHpList as $m)
                        <option value="{{ $m->merk }}">{{ $m->merk }} ({{ $m->total_model }})</option>
                    @endforeach
                </select>
                @if($filterTipeHpMerk)
                    <button type="button" wire:click="$set('filterTipeHpMerk', '')" class="text-xs text-rose-500 hover:underline cursor-pointer">Reset Filter</button>
                @endif
            </div>
            <span class="text-xs text-slate-500 dark:text-slate-400 font-mono tabular-nums">{{ count($tipeHpList) }} model ditampilkan</span>
        </div>

        <div class="block md:hidden space-y-2.5">
            <div class="flex items-center justify-between px-1 py-1 text-xs text-slate-500 dark:text-slate-400">
                <label class="flex items-center gap-2 cursor-pointer select-none">
                    <input type="checkbox"
                           wire:click="toggleSelectAll('tipe_hp', @js($tipeHpList->pluck('id')->all()))"
                           @checked(count($selectedTipeHpIds) > 0 && count($selectedTipeHpIds) === count($tipeHpList))
                           class="w-4 h-4 rounded border-slate-300 dark:border-slate-700 text-up-primary accent-up-primary cursor-pointer">
                    <span class="font-semibold text-slate-900 dark:text-white">Pilih Semua ({{ count($tipeHpList) }})</span>
                </label>
                <span class="text-xs font-mono tabular-nums">{{ count($selectedTipeHpIds) }} dipilih</span>
            </div>

            @forelse($tipeHpList as $t)
                @php $isTipeHpSelected = in_array($t->id, $selectedTipeHpIds, true); @endphp
                <div class="p-3.5 rounded-2xl border transition-colors {{ $isTipeHpSelected ? 'bg-up-primary/10 border-up-primary/40' : 'bg-slate-50 dark:bg-slate-800/40 border-slate-200 dark:border-slate-700/60' }}">
                    <div class="flex items-start gap-3">
                        <input type="checkbox" wire:model.live="selectedTipeHpIds" value="{{ $t->id }}" class="mt-1 w-4 h-4 rounded border-slate-300 dark:border-slate-700 text-up-primary accent-up-primary cursor-pointer flex-shrink-0">
                        <div class="flex-1 min-w-0">
                            <div class="flex items-center justify-between gap-2">
                                <span class="font-bold text-slate-900 dark:text-white text-xs truncate">{{ $t->nama }}</span>
                                <button type="button" wire:click="toggleTipeHpStatus({{ $t->id }})" class="cursor-pointer flex-shrink-0">
                                    <x-ui.badge :variant="$t->is_active ? 'success' : 'neutral'">{{ $t->is_active ? 'Aktif' : 'Nonaktif' }}</x-ui.badge>
                                </button>
                            </div>
                            <div class="flex flex-wrap items-center gap-1.5 mt-1.5">
                                <x-ui.badge variant="info">{{ $t->merk }}</x-ui.badge>
                                <span class="font-mono text-xs text-slate-600 dark:text-slate-300">{{ $t->model }}</span>
                                @if(!empty($t->kode_produk))
                                    <x-ui.badge variant="success">{{ $t->kode_produk }}</x-ui.badge>
                                @endif
                                @if($t->is_default || ($t->merk === 'Universal' && $t->model === 'Semua Tipe HP'))
                                    <x-ui.badge variant="success">Default</x-ui.badge>
                                @endif
                            </div>
                            <div class="flex items-center justify-between pt-2.5 mt-2.5 border-t border-slate-200 dark:border-slate-700/60">
                                <span class="text-xs text-slate-500 dark:text-slate-400 font-medium">
                                    Part Terkait: <span class="font-bold tabular-nums {{ $t->produk_count > 0 ? 'text-emerald-600 dark:text-emerald-400' : 'text-slate-500' }}">{{ $t->produk_count }}</span>
                                </span>
                                <div class="flex items-center gap-3">
                                    <button type="button" wire:click="openTipeHpModal({{ $t->id }})" class="text-up-primary hover:underline font-semibold text-xs cursor-pointer">Edit</button>
                                    @if($t->is_default || ($t->merk === 'Universal' && $t->model === 'Semua Tipe HP'))
                                        <span class="text-slate-400 text-xs cursor-not-allowed" title="Tipe HP default sistem dilindungi">Default</span>
                                    @else
                                        <button type="button" wire:click="hapusTipeHp({{ $t->id }})" wire:confirm="Hapus tipe HP ini? Semua produk terkait otomatis dialihkan ke tipe HP default Universal." class="text-rose-500 hover:underline text-xs cursor-pointer">Hapus</button>
                                    @endif
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            @empty
                <div class="py-8 text-center text-slate-500 text-xs">Belum ada data tipe HP.</div>
            @endforelse
        </div>

        <div class="hidden md:block overflow-x-auto">
            <table class="w-full text-left text-xs text-slate-700 dark:text-slate-200 min-w-[760px] whitespace-nowrap">
                <thead class="text-slate-500 dark:text-slate-400 border-b border-slate-200 dark:border-slate-800 uppercase text-xs">
                    <tr>
                        <th class="py-2.5 px-3 w-10 text-center">
                            <input type="checkbox"
                                   wire:click="toggleSelectAll('tipe_hp', @js($tipeHpList->pluck('id')->all()))"
                                   @checked(count($selectedTipeHpIds) > 0 && count($selectedTipeHpIds) === count($tipeHpList))
                                   class="w-4 h-4 rounded border-slate-300 dark:border-slate-700 text-up-primary accent-up-primary cursor-pointer">
                        </th>
                        <th class="py-2.5 px-3">Merek Perangkat</th>
                        <th class="py-2.5 px-3">Model</th>
                        <th class="py-2.5 px-3">Kode Produk</th>
                        <th class="py-2.5 px-3">Nama Lengkap</th>
                        <th class="py-2.5 px-3 text-center">Jml Part Terkait</th>
                        <th class="py-2.5 px-3 text-center">Status</th>
                        <th class="py-2.5 px-3 text-right">
                            @if(count($selectedTipeHpIds) > 0)
                                <div class="inline-flex items-center gap-1.5">
                                    <button type="button" wire:click="openBatchEditModal" class="text-up-primary font-bold hover:underline cursor-pointer">Edit ({{ count($selectedTipeHpIds) }})</button>
                                    <span class="text-slate-400">|</span>
                                    <button type="button" wire:click="batchHapus" wire:confirm="Hapus {{ count($selectedTipeHpIds) }} tipe HP terpilih?" class="text-rose-500 font-bold hover:underline cursor-pointer">Hapus</button>
                                </div>
                            @else
                                Aksi
                            @endif
                        </th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100 dark:divide-slate-800">
                    @forelse($tipeHpList as $t)
                        <tr class="hover:bg-slate-50 dark:hover:bg-slate-800/40 transition-colors {{ in_array($t->id, $selectedTipeHpIds, true) ? 'bg-up-primary/10' : '' }}">
                            <td class="py-2.5 px-3 text-center">
                                <input type="checkbox" wire:model.live="selectedTipeHpIds" value="{{ $t->id }}" class="w-4 h-4 rounded border-slate-300 dark:border-slate-700 text-up-primary accent-up-primary cursor-pointer">
                            </td>
                            <td class="py-2.5 px-3 font-semibold text-slate-900 dark:text-white">
                                {{ $t->merk }}
                                @if($t->is_default || ($t->merk === 'Universal' && $t->model === 'Semua Tipe HP'))
                                    <x-ui.badge variant="success" class="ml-1.5">Default</x-ui.badge>
                                @endif
                            </td>
                            <td class="py-2.5 px-3 font-mono text-slate-600 dark:text-slate-300">{{ $t->model }}</td>
                            <td class="py-2.5 px-3 font-mono text-slate-600 dark:text-slate-300">
                                @if(!empty($t->kode_produk))
                                    <x-ui.badge variant="success">{{ $t->kode_produk }}</x-ui.badge>
                                @else
                                    <span class="text-slate-400">—</span>
                                @endif
                            </td>
                            <td class="py-2.5 px-3 text-slate-900 dark:text-white">{{ $t->nama }}</td>
                            <td class="py-2.5 px-3 text-center font-bold tabular-nums {{ $t->produk_count > 0 ? 'text-emerald-600 dark:text-emerald-400' : 'text-slate-400' }}">
                                {{ $t->produk_count }}
                            </td>
                            <td class="py-2.5 px-3 text-center">
                                <button type="button" wire:click="toggleTipeHpStatus({{ $t->id }})" class="cursor-pointer">
                                    <x-ui.badge :variant="$t->is_active ? 'success' : 'neutral'">{{ $t->is_active ? 'Aktif' : 'Nonaktif' }}</x-ui.badge>
                                </button>
                            </td>
                            <td class="py-2.5 px-3 text-right space-x-2">
                                <button type="button" wire:click="openTipeHpModal({{ $t->id }})" class="text-up-primary hover:underline font-semibold text-xs cursor-pointer">Edit</button>
                                @if($t->is_default || ($t->merk === 'Universal' && $t->model === 'Semua Tipe HP'))
                                    <span class="text-slate-400 text-xs cursor-not-allowed" title="Tipe HP default sistem dilindungi">Default</span>
                                @else
                                    <button type="button" wire:click="hapusTipeHp({{ $t->id }})" wire:confirm="Hapus tipe HP ini? Semua produk terkait otomatis dialihkan ke tipe HP default Universal." class="text-rose-500 hover:underline text-xs cursor-pointer">Hapus</button>
                                @endif
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="8" class="py-6 text-center text-slate-500">Belum ada data tipe HP.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </x-ui.card>
@endif
