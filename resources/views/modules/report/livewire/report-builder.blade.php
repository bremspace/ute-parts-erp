{{-- [P2-4] Root tunggal --}}
<div class="ui-v2 space-y-6" x-data="{ reportFilterDrawer: false }">
    <x-ui.card title="Laporan Kustom" subtitle="Buat laporan dari sumber data terdaftar">
        <div class="space-y-4">
            {{-- Source Model Selection --}}
            <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                <div>
                    <label class="text-xs font-bold text-slate-600 dark:text-slate-400 uppercase tracking-wider">Sumber Data</label>
                    <select wire:model.live="sourceModel" class="w-full mt-1 p-2.5 rounded-lg bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-700 text-slate-900 dark:text-white text-base sm:text-sm focus:outline-none focus:ring-2 focus:ring-indigo-500 min-h-[44px]">
                        <option value="">-- Pilih Model --</option>
                        @foreach($whitelist as $key => $label)
                            <option value="{{ $key }}">{{ $label }}</option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label class="text-xs font-bold text-slate-600 dark:text-slate-400 uppercase tracking-wider">Nama Laporan</label>
                    <input
                        type="text"
                        wire:model="reportName"
                        placeholder="Nama laporan..."
                        class="w-full mt-1 p-2.5 rounded-lg bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-700 text-slate-900 dark:text-white text-base sm:text-sm focus:outline-none focus:ring-2 focus:ring-indigo-500 min-h-[44px]"
                    >
                </div>
            </div>

            @if($sourceModel)
                {{-- Columns Selection --}}
                <div>
                    <label class="text-xs font-bold text-slate-600 dark:text-slate-400 uppercase tracking-wider">Kolom (pilih semua yang dibutuhkan)</label>
                    <div class="flex flex-wrap gap-2 mt-1.5">
                        @foreach($availableColumns as $field => $label)
                            <label class="flex items-center gap-1.5 text-xs bg-slate-50 dark:bg-slate-800/60 border border-slate-200 dark:border-slate-700 text-slate-800 dark:text-slate-200 rounded-lg px-3 py-1.5 cursor-pointer hover:border-indigo-500 transition-colors min-h-[38px]">
                                <input type="checkbox" wire:model="selectedColumns" value="{{ $field }}" class="accent-indigo-600 w-4 h-4 rounded">
                                <span>{{ $label }}</span>
                            </label>
                        @endforeach
                    </div>
                </div>

                {{-- Mobile Filter Drawer Trigger (<640px) --}}
                <div class="sm:hidden flex items-center justify-between gap-2 pt-1">
                    <x-ui.button @click="reportFilterDrawer = true" variant="secondary" size="sm" class="w-full min-h-[44px]">
                        <svg class="w-4 h-4 mr-1.5" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 4a1 1 0 011-1h16a1 1 0 011 1v2.586a1 1 0 01-.293.707l-6.414 6.414a1 1 0 00-.293.707V17l-4 4v-6.586a1 1 0 00-.293-.707L3.293 7.293A1 1 0 013 6.586V4z" /></svg>
                        <span>Filter Laporan ({{ count($filters) }})</span>
                    </x-ui.button>
                </div>

                <x-ui.drawer name="reportFilterDrawer" title="Filter Laporan" subtitle="Atur kriteria kolom dan pengelompokan">
                    <div class="space-y-4">
                        <div class="space-y-2">
                            @foreach($filters as $i => $f)
                                <div class="space-y-2 p-3 rounded-xl bg-slate-50 dark:bg-slate-800/50 border border-slate-200 dark:border-slate-700">
                                    <select wire:model="filters.{{ $i }}.field" class="w-full p-2.5 rounded-lg bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-700 text-slate-900 dark:text-white text-sm min-h-[44px]">
                                        <option value="">-- Pilih Kolom --</option>
                                        @foreach($availableColumns as $field => $label)
                                            <option value="{{ $field }}">{{ $label }}</option>
                                        @endforeach
                                    </select>
                                    <div class="flex gap-2">
                                        <select wire:model="filters.{{ $i }}.op" class="w-24 p-2.5 rounded-lg bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-700 text-slate-900 dark:text-white text-sm min-h-[44px]">
                                            @foreach(\App\Modules\Report\Services\ReportBuilderService::FILTER_OPERATORS as $op)
                                                <option value="{{ $op }}">{{ $op }}</option>
                                            @endforeach
                                        </select>
                                        <input type="text" wire:model="filters.{{ $i }}.value" placeholder="Nilai filter..." class="flex-1 p-2.5 rounded-lg bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-700 text-slate-900 dark:text-white text-sm min-h-[44px]">
                                        <x-ui.button wire:click="removeFilter({{ $i }})" variant="danger" size="sm" class="min-h-[44px] min-w-[44px]" aria-label="Hapus Filter">
                                            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12" /></svg>
                                        </x-ui.button>
                                    </div>
                                </div>
                            @endforeach
                        </div>
                        <x-ui.button wire:click="addFilter" variant="secondary" size="sm" class="w-full min-h-[44px]">
                            + Tambah Filter
                        </x-ui.button>
                        <x-ui.button @click="reportFilterDrawer = false" variant="primary" class="w-full min-h-[44px]">
                            Terapkan Filter
                        </x-ui.button>
                    </div>
                </x-ui.drawer>

                {{-- Desktop Filters --}}
                <div class="hidden sm:block">
                    <label class="text-xs font-bold text-slate-600 dark:text-slate-400 uppercase tracking-wider">Filter</label>
                    <div wire:key="filters" class="space-y-2 mt-1.5">
                        @foreach($filters as $i => $f)
                            <div class="flex flex-row gap-2">
                                <select wire:model="filters.{{ $i }}.field" class="flex-1 p-2 rounded-lg bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-700 text-slate-900 dark:text-white text-xs focus:outline-none focus:ring-2 focus:ring-indigo-500 min-h-[40px]">
                                    <option value="">-- Pilih Kolom --</option>
                                    @foreach($availableColumns as $field => $label)
                                        <option value="{{ $field }}">{{ $label }}</option>
                                    @endforeach
                                </select>
                                <select wire:model="filters.{{ $i }}.op" class="w-28 p-2 rounded-lg bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-700 text-slate-900 dark:text-white text-xs focus:outline-none focus:ring-2 focus:ring-indigo-500 min-h-[40px]">
                                    @foreach(\App\Modules\Report\Services\ReportBuilderService::FILTER_OPERATORS as $op)
                                        <option value="{{ $op }}">{{ $op }}</option>
                                    @endforeach
                                </select>
                                <div class="flex items-center gap-2 flex-1">
                                    <input type="text" wire:model="filters.{{ $i }}.value" placeholder="Nilai filter..." class="flex-1 p-2 rounded-lg bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-700 text-slate-900 dark:text-white text-xs focus:outline-none focus:ring-2 focus:ring-indigo-500 min-h-[40px]">
                                    <x-ui.button wire:click="removeFilter({{ $i }})" variant="danger" size="sm" title="Hapus Filter" aria-label="Hapus Filter" class="min-h-[40px] min-w-[40px]">
                                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12" /></svg>
                                    </x-ui.button>
                                </div>
                            </div>
                        @endforeach
                    </div>
                    <button type="button" wire:click="addFilter" class="inline-flex items-center gap-1 text-xs text-indigo-600 dark:text-indigo-400 hover:underline mt-1.5 font-semibold cursor-pointer">
                        <span>+ Tambah Filter</span>
                    </button>
                </div>

                {{-- Group By --}}
                <div>
                    <label class="text-xs font-bold text-slate-600 dark:text-slate-400 uppercase tracking-wider">Group By (Pengelompokan)</label>
                    <select wire:model="groupBy" multiple class="w-full mt-1 p-2 rounded-lg bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-700 text-slate-900 dark:text-white text-xs focus:outline-none focus:ring-2 focus:ring-indigo-500 h-24">
                        @foreach($availableColumns as $field => $label)
                            <option value="{{ $field }}" class="p-1">{{ $label }}</option>
                        @endforeach
                    </select>
                    <p class="text-xs text-slate-500 dark:text-slate-400 mt-1">Tahan tombol Ctrl (Windows) atau Cmd (Mac) untuk memilih lebih dari satu pengelompokan.</p>
                </div>

                {{-- Actions + Non-blocking Export Status --}}
                <div class="flex items-center gap-2 overflow-x-auto scrollbar-none py-1 -my-1 flex-wrap sm:flex-nowrap">
                    <x-ui.button variant="primary" size="sm" wire:click="buildAndShow" wire:loading.attr="disabled" class="whitespace-nowrap min-h-[44px]">
                        <span wire:loading.remove wire:target="buildAndShow">Tampilkan Data</span>
                        <span wire:loading wire:target="buildAndShow">Memuat...</span>
                    </x-ui.button>
                    <x-ui.button variant="secondary" size="sm" wire:click="saveReport" class="whitespace-nowrap min-h-[44px]">
                        Simpan Laporan
                    </x-ui.button>

                    @can('laporan.cabang')
                        <div class="flex items-center gap-1 bg-slate-50 dark:bg-slate-800 border border-slate-200 dark:border-slate-700 rounded-lg p-1 min-h-[44px]">
                            <select wire:model="exportFormat" class="px-2.5 py-1.5 rounded-md bg-transparent text-slate-900 dark:text-white text-xs focus:outline-none">
                                <option value="xlsx">Excel (.xlsx)</option>
                                <option value="csv">CSV (.csv)</option>
                            </select>
                            <x-ui.button wire:click="export" wire:loading.attr="disabled" variant="ghost" size="sm" class="whitespace-nowrap">
                                <span wire:loading.remove wire:target="export">Export</span>
                                <span wire:loading wire:target="export">Memproses Ekspor...</span>
                            </x-ui.button>
                        </div>
                        <span wire:loading wire:target="export" class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-full bg-amber-500/15 text-amber-700 dark:text-amber-300 text-xs font-semibold border border-amber-500/30">
                            Ekspor berjalan di latar belakang...
                        </span>
                    @endcan

                    {{-- [P2-4] Bagikan laporan tersimpan ke cabang aktif --}}
                    <label class="flex items-center gap-1.5 text-xs bg-slate-50 dark:bg-slate-800 border border-slate-200 dark:border-slate-700 rounded-lg px-3 py-2 cursor-pointer hover:border-indigo-500 transition-colors whitespace-nowrap min-h-[44px]">
                        <input type="checkbox" wire:model="shared" class="accent-indigo-600 w-4 h-4 rounded">
                        <span class="text-slate-700 dark:text-slate-300">Bagikan ke cabang</span>
                    </label>
                </div>
            @endif

            {{-- Results --}}
            @if($showResults && count($queryResults) > 0)
                @if(!empty($isoMetadata))
                    <div class="mt-4 p-4 rounded-xl bg-slate-50 dark:bg-slate-800/50 border border-slate-200 dark:border-slate-700">
                        <div class="flex flex-col md:flex-row items-start md:items-center justify-between gap-4 pb-3 border-b border-slate-200 dark:border-slate-700">
                            <div class="flex items-center gap-3">
                                <div class="w-10 h-10 rounded-xl bg-indigo-500/15 border border-indigo-500/30 flex items-center justify-center text-indigo-600 dark:text-indigo-400 font-black text-sm">
                                    ISO
                                </div>
                                <div>
                                    <div class="flex items-center gap-2 flex-wrap">
                                        <span class="text-xs font-black tracking-widest uppercase text-indigo-600 dark:text-indigo-400 font-mono">{{ $isoMetadata['doc_code'] }}</span>
                                        <x-ui.badge variant="success">{{ $isoMetadata['status'] }}</x-ui.badge>
                                    </div>
                                    <h2 class="text-base font-black text-slate-900 dark:text-white tracking-tight mt-0.5">{{ $isoMetadata['doc_name'] }}</h2>
                                </div>
                            </div>
                            <div class="text-right text-xs text-slate-500 dark:text-slate-400 self-end md:self-auto space-y-0.5">
                                <div>Standar: <span class="font-semibold text-slate-800 dark:text-slate-200">{{ $isoMetadata['iso_std'] }}</span></div>
                                <div>Klasifikasi: <span class="font-semibold text-amber-600 dark:text-amber-400">{{ $isoMetadata['classification'] }}</span></div>
                            </div>
                        </div>
                        <div class="grid grid-cols-2 sm:grid-cols-4 gap-3 pt-3 text-xs">
                            <div>
                                <span class="block text-xs uppercase font-bold text-slate-500 dark:text-slate-400">Cabang / Unit Kerja</span>
                                <span class="font-semibold text-slate-900 dark:text-white">{{ $isoMetadata['cabang_nama'] }} ({{ $isoMetadata['cabang_kode'] }})</span>
                            </div>
                            <div>
                                <span class="block text-xs uppercase font-bold text-slate-500 dark:text-slate-400">Operator Pelapor</span>
                                <span class="font-semibold text-slate-900 dark:text-white">{{ $isoMetadata['operator'] }} <span class="text-slate-500 dark:text-slate-400 font-normal">({{ $isoMetadata['operator_role'] }})</span></span>
                            </div>
                            <div>
                                <span class="block text-xs uppercase font-bold text-slate-500 dark:text-slate-400">Waktu Penarikan Data</span>
                                <span class="font-semibold text-slate-900 dark:text-white tabular-nums font-mono">{{ $isoMetadata['generated_at'] }}</span>
                            </div>
                            <div>
                                <span class="block text-xs uppercase font-bold text-slate-500 dark:text-slate-400">Integritas Data</span>
                                <span class="font-semibold text-emerald-600 dark:text-emerald-400 inline-flex items-center gap-1">
                                    <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"/></svg>
                                    <span>Verified Cabang-Scoped</span>
                                </span>
                            </div>
                        </div>
                    </div>
                @endif

                @php
                    $numericKeys = [
                        'total_akhir', 'total_kotor', 'total_diskon', 'total_pajak', 'subtotal',
                        'harga_satuan', 'hpp', 'debit', 'kredit', 'jumlah', 'jumlah_dibayar',
                        'sisa', 'total', 'total_dibayar', 'estimasi_biaya', 'biaya_akhir',
                        'jumlah_bayar', 'kembalian', 'stok', 'qty', 'qty_dipesan', 'qty_diterima',
                        'selisih', 'jumlah_masuk', 'jumlah_keluar',
                    ];
                    $fmtCell = function ($v, $key) {
                        if (is_bool($v)) {
                            return $v ? 'Ya' : 'Tidak';
                        }
                        if (is_array($v) || is_object($v)) {
                            return '-';
                        }
                        $key = (string) $key;
                        $kosong = ($v === null || $v === '');
                        $label = \App\Modules\Report\Services\ReportBuilderService::COLUMN_LABELS[$key] ?? null;
                        if ($label && $kosong) {
                            return $label;
                        }
                        if ($kosong && str_ends_with($key, '_id')) {
                            $modelShort = str_replace('_id', '', $key);
                            $modelLabels = [
                                'cabang' => 'Cabang',
                                'gudang' => 'Gudang',
                                'pelanggan' => 'Pelanggan',
                                'supplier' => 'Supplier',
                                'produk' => 'Produk',
                                'akun' => 'Akun COA',
                                'rak' => 'Lokasi Rak',
                                'kategori' => 'Kategori',
                                'brand' => 'Brand',
                                'kualitas' => 'Kualitas',
                                'tier' => 'Tier Pelanggan',
                            ];
                            if (isset($modelLabels[$modelShort])) {
                                return $modelLabels[$modelShort];
                            }
                        }
                        $bukanNominal = $key === 'id'
                            || str_ends_with($key, '_id')
                            || $key === 'kode'
                            || str_ends_with($key, '_kode')
                            || $key === 'sku'
                            || $key === 'barcode'
                            || str_starts_with($key, 'no_')
                            || str_ends_with($key, '_persen');
                        if (! $bukanNominal && is_numeric($v)) {
                            return number_format((float) $v, 0, ',', '.');
                        }
                        return $v ?? '-';
                    };
                @endphp

                <div class="mt-4 space-y-3">
                    <div class="flex items-center justify-between text-xs text-slate-500 dark:text-slate-400 pb-1 border-b border-slate-200 dark:border-slate-800">
                        <span>Menampilkan <strong class="text-slate-900 dark:text-white">{{ count($queryResults) }}</strong> baris data (maks. 500)</span>
                        <span class="text-xs font-mono">{{ count($resultColumns) }} kolom</span>
                    </div>

                    {{-- Desktop & Tablet: Wide Dual-Scroll Table --}}
                    <div class="hidden sm:block">
                        <x-ui.dual-scroll>
                            <table class="w-full text-xs text-left border-collapse">
                                <thead>
                                    <tr class="bg-slate-50 dark:bg-slate-800/60 border-b border-slate-200 dark:border-slate-700">
                                        @foreach($resultColumns as $col)
                                            @php $isNumCol = in_array((string) $col, $numericKeys, true); @endphp
                                            <th class="py-2.5 px-3 font-semibold text-slate-600 dark:text-slate-300 uppercase text-xs whitespace-nowrap {{ $isNumCol ? 'text-right' : 'text-left' }}">
                                                {{ $availableColumns[$col] ?? \App\Modules\Report\Services\ReportBuilderService::COLUMN_LABELS[$col] ?? str_replace('_', ' ', $col) }}
                                            </th>
                                        @endforeach
                                    </tr>
                                </thead>
                                <tbody class="divide-y divide-slate-200 dark:divide-slate-800">
                                    @foreach($queryResults as $row)
                                        <tr class="hover:bg-slate-50 dark:hover:bg-slate-800/40 transition-colors">
                                            @foreach($resultColumns as $col)
                                                @php $isNumCol = in_array((string) $col, $numericKeys, true); @endphp
                                                <td class="py-2 px-3 tabular-nums whitespace-nowrap {{ $isNumCol ? 'text-right font-mono' : 'text-left' }} text-slate-800 dark:text-slate-200">
                                                    {{ $fmtCell($row[$col] ?? null, $col) }}
                                                </td>
                                            @endforeach
                                        </tr>
                                    @endforeach
                                </tbody>
                                @if(!empty($aggregates))
                                    <tfoot>
                                        <tr class="bg-slate-100 dark:bg-slate-800 border-t-2 border-slate-300 dark:border-slate-600 font-bold text-slate-800 dark:text-slate-200">
                                            @php $isFirst = true; @endphp
                                            @foreach($resultColumns as $col)
                                                @php $isNumCol = array_key_exists((string) $col, $aggregates); @endphp
                                                <td class="py-2.5 px-3 tabular-nums whitespace-nowrap {{ $isNumCol ? 'text-right font-mono text-emerald-600 dark:text-emerald-400 font-black' : 'text-left' }}">
                                                    @if($isNumCol)
                                                        Rp {{ number_format($aggregates[$col], 0, ',', '.') }}
                                                    @elseif($isFirst)
                                                        <span class="text-xs uppercase tracking-wider text-slate-500 dark:text-slate-400">TOTAL HALAMAN:</span>
                                                        @php $isFirst = false; @endphp
                                                    @else
                                                        -
                                                    @endif
                                                </td>
                                            @endforeach
                                        </tr>
                                    </tfoot>
                                @endif
                            </table>
                        </x-ui.dual-scroll>
                    </div>

                    {{-- Mobile Phone: Responsive Card Fallback --}}
                    <div class="block sm:hidden space-y-2.5">
                        @foreach($queryResults as $rIdx => $row)
                            <div class="p-3 rounded-xl bg-slate-50 dark:bg-slate-800/50 border border-slate-200 dark:border-slate-700 space-y-1.5 text-xs">
                                <div class="flex items-center justify-between pb-1 border-b border-slate-200 dark:border-slate-700 font-mono text-xs text-slate-500 dark:text-slate-400">
                                    <span>#{{ $rIdx + 1 }}</span>
                                    @if(isset($row['id']))
                                        <span>ID: {{ $row['id'] }}</span>
                                    @endif
                                </div>
                                <div class="grid grid-cols-2 gap-x-2 gap-y-1.5 text-xs">
                                    @foreach($resultColumns as $col)
                                        @if($col !== 'id')
                                            <div>
                                                <div class="text-xs uppercase font-bold text-slate-500 dark:text-slate-400 truncate">
                                                    {{ $availableColumns[$col] ?? \App\Modules\Report\Services\ReportBuilderService::COLUMN_LABELS[$col] ?? str_replace('_', ' ', $col) }}
                                                </div>
                                                <div class="text-slate-900 dark:text-white font-medium tabular-nums font-mono truncate">
                                                    {{ $fmtCell($row[$col] ?? null, $col) }}
                                                </div>
                                            </div>
                                        @endif
                                    @endforeach
                                </div>
                            </div>
                        @endforeach
                    </div>
                </div>
            @endif

            @if($showResults && count($queryResults) === 0)
                <x-ui.empty-state
                    size="sm"
                    icon="search"
                    title="Data Tidak Ditemukan"
                    description="Tidak ada data ditemukan untuk kriteria dan filter yang dipilih."
                />
            @endif
        </div>
    </x-ui.card>

    {{-- Saved Reports List --}}
    @if($savedReports->isNotEmpty())
        <x-ui.card title="Laporan Tersimpan" subtitle="Daftar laporan yang dapat diakses">
            <div class="space-y-2">
                @foreach($savedReports as $report)
                    @php
                        $user = auth()->user();
                        $isOwner = (int) $report->user_id === (int) auth()->id();
                        $canDelete = $isOwner
                            || ($user && $user->hasRole('super-admin'))
                            || ($user && $user->hasRole('admin-toko') && (int) $report->cabang_id === (int) session('cabang_id'));
                    @endphp
                    <div class="flex items-center justify-between py-2.5 border-b border-slate-200 dark:border-slate-800 last:border-0 gap-3">
                        <div class="min-w-0">
                            <div class="flex items-center gap-2 flex-wrap">
                                <p class="text-xs font-semibold text-slate-900 dark:text-white">{{ $report->name }}</p>
                                @if($isOwner)
                                    <x-ui.badge variant="info">Milik Saya</x-ui.badge>
                                @elseif($report->shared)
                                    <x-ui.badge variant="success">Dibagikan Cabang</x-ui.badge>
                                @endif
                            </div>
                            <p class="text-xs text-slate-500 dark:text-slate-400 mt-0.5">
                                {{ app(\App\Modules\Report\Services\ReportBuilderService::class)->getModelLabel($report->source_model) }} ·
                                {{ $report->created_at->format('d/m/Y H:i') }}
                            </p>
                        </div>
                        <div class="flex gap-2 items-center shrink-0">
                            <x-ui.button wire:click="drillDown('{{ $report->source_model }}')" variant="ghost" size="sm">Lihat</x-ui.button>
                            @if($canDelete)
                                <x-ui.button
                                    wire:click="deleteReport({{ $report->id }})"
                                    wire:confirm="Yakin ingin menghapus laporan tersimpan ini?"
                                    variant="danger"
                                    size="sm"
                                >
                                    Hapus
                                </x-ui.button>
                            @endif
                        </div>
                    </div>
                @endforeach
            </div>
        </x-ui.card>
    @endif
</div>
