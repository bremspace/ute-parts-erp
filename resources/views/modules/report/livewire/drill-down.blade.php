<div class="ui-v2 space-y-6" x-data="{ drillFilterDrawer: false }">
    @php
        $currentCrumbIdx = null;
        foreach ($breadcrumbs as $ci => $cb) {
            if (($cb['model'] ?? null) === $currentModel) {
                $currentCrumbIdx = $ci;
                break;
            }
        }
        if ($currentCrumbIdx === null && $breadcrumbs !== []) {
            $currentCrumbIdx = count($breadcrumbs) - 1;
        }

        $numericCols = [
            'total_akhir', 'total_kotor', 'total_diskon', 'total_pajak', 'subtotal',
            'harga_satuan', 'harga_beli', 'harga_jual', 'diskon_nominal', 'hpp',
            'debit', 'kredit', 'jumlah', 'jumlah_dibayar', 'sisa', 'total',
            'total_dibayar', 'estimasi_biaya', 'biaya_akhir', 'jumlah_bayar',
            'kembalian', 'stok', 'qty', 'qty_dipesan', 'qty_diterima', 'selisih',
            'jumlah_masuk', 'jumlah_keluar',
        ];

        $fmtVal = function ($v, $key) {
            if (is_bool($v)) {
                return $v ? 'Ya' : 'Tidak';
            }
            $key = (string) $key;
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
            if (is_string($v) && preg_match('/^\d{4}-\d{2}-\d{2}[T\s]\d{2}:\d{2}:\d{2}/', $v)) {
                return date('d/m/Y H:i', strtotime($v));
            }
            if (is_string($v) && preg_match('/^\d{4}-\d{2}-\d{2}$/', $v)) {
                return date('d/m/Y', strtotime($v));
            }

            return $v;
        };
    @endphp

    {{-- Header: Breadcrumbs + Filter Drawer (Mobile) / Inline Controls (Desktop) --}}
    <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3">
        <nav class="flex items-center gap-2 text-xs overflow-x-auto scrollbar-none py-1 flex-nowrap" aria-label="Breadcrumb">
            @foreach($breadcrumbs as $i => $crumb)
                @if($i === $currentCrumbIdx)
                    <span class="text-slate-900 dark:text-white font-semibold whitespace-nowrap" aria-current="page">{{ $crumb['label'] }}</span>
                @elseif($i < count($breadcrumbs) - 1)
                    <button wire:click="drillDown('{{ $crumb['model'] }}')" class="text-indigo-600 dark:text-indigo-400 hover:underline whitespace-nowrap cursor-pointer">
                        {{ $crumb['label'] }}
                    </button>
                @else
                    <span class="text-slate-500 dark:text-slate-400 whitespace-nowrap">{{ $crumb['label'] }}</span>
                @endif
                @if($i < count($breadcrumbs) - 1)
                    <span class="text-slate-400">/</span>
                @endif
            @endforeach
            @if(count($breadcrumbs) === 0)
                <span class="text-slate-500 dark:text-slate-400">Pilih sumber data</span>
            @endif
        </nav>

        {{-- Mobile Filter Trigger (<640px) --}}
        <div class="sm:hidden flex items-center gap-2">
            <x-ui.button @click="drillFilterDrawer = true" variant="secondary" size="sm" class="flex-1 min-h-[44px]">
                <svg class="w-4 h-4 mr-1.5" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 4a1 1 0 011-1h16a1 1 0 011 1v2.586a1 1 0 01-.293.707l-6.414 6.414a1 1 0 00-.293.707V17l-4 4v-6.586a1 1 0 00-.293-.707L3.293 7.293A1 1 0 013 6.586V4z" /></svg>
                <span>Filter Sumber &amp; Periode</span>
            </x-ui.button>
            <x-ui.button onclick="window.print()" variant="ghost" size="sm" class="min-h-[44px]">
                Cetak ISO
            </x-ui.button>
        </div>

        <x-ui.drawer name="drillFilterDrawer" title="Filter Sumber &amp; Periode" subtitle="Pilih model data dan rentang tanggal">
            <div class="space-y-4">
                <div>
                    <label for="mobile-source-model" class="block text-xs font-semibold text-slate-700 dark:text-slate-300 mb-1.5">Sumber Data</label>
                    <select id="mobile-source-model" wire:change="drillDown($event.target.value)" class="w-full p-2.5 rounded-lg bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-700 text-slate-900 dark:text-white text-sm min-h-[44px]">
                        @foreach(\App\Modules\Report\Services\ReportBuilderService::MODEL_WHITELIST as $modelKey => $modelLabel)
                            <option value="{{ $modelKey }}" @selected($currentModel === $modelKey)>{{ $modelLabel }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="grid grid-cols-1 gap-3">
                    <div>
                        <label class="block text-xs font-semibold text-slate-700 dark:text-slate-300 mb-1.5">Dari Tanggal</label>
                        <input type="date" wire:model.live="periodeDari" class="w-full p-2.5 rounded-lg bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-700 text-slate-900 dark:text-white text-sm min-h-[44px]" />
                    </div>
                    <div>
                        <label class="block text-xs font-semibold text-slate-700 dark:text-slate-300 mb-1.5">Sampai Tanggal</label>
                        <input type="date" wire:model.live="periodeSampai" class="w-full p-2.5 rounded-lg bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-700 text-slate-900 dark:text-white text-sm min-h-[44px]" />
                    </div>
                </div>
                <div class="flex gap-2 pt-2">
                    @if($periodeDari || $periodeSampai)
                        <x-ui.button wire:click="resetPeriode" variant="ghost" class="flex-1 min-h-[44px]">Reset</x-ui.button>
                    @endif
                    <x-ui.button @click="drillFilterDrawer = false" variant="primary" class="flex-1 min-h-[44px]">Terapkan</x-ui.button>
                </div>
            </div>
        </x-ui.drawer>

        {{-- Desktop Inline Controls (>=640px) --}}
        <div class="hidden sm:flex flex-wrap items-center gap-2 self-start sm:self-auto">
            <div class="flex items-center gap-1.5">
                <label for="select-source-model" class="text-xs text-slate-500 dark:text-slate-400 font-semibold whitespace-nowrap">Sumber:</label>
                <select id="select-source-model" wire:change="drillDown($event.target.value)" class="p-1.5 px-2.5 rounded-lg bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-700 text-slate-900 dark:text-white text-xs min-h-[38px] focus:outline-none focus:ring-2 focus:ring-indigo-500 cursor-pointer">
                    @foreach(\App\Modules\Report\Services\ReportBuilderService::MODEL_WHITELIST as $modelKey => $modelLabel)
                        <option value="{{ $modelKey }}" @selected($currentModel === $modelKey)>{{ $modelLabel }}</option>
                    @endforeach
                </select>
            </div>

            <div class="flex items-center gap-1.5">
                <span class="text-xs text-slate-500 dark:text-slate-400 font-semibold whitespace-nowrap">Periode:</span>
                <input type="date" wire:model.live="periodeDari" title="Dari Tanggal" class="p-1.5 px-2 rounded-lg bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-700 text-slate-900 dark:text-white text-xs min-h-[38px] focus:outline-none focus:ring-2 focus:ring-indigo-500" />
                <span class="text-slate-400 text-xs">-</span>
                <input type="date" wire:model.live="periodeSampai" title="Sampai Tanggal" class="p-1.5 px-2 rounded-lg bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-700 text-slate-900 dark:text-white text-xs min-h-[38px] focus:outline-none focus:ring-2 focus:ring-indigo-500" />
                @if($periodeDari || $periodeSampai)
                    <x-ui.button wire:click="resetPeriode" variant="ghost" size="sm" title="Reset filter periode" aria-label="Reset filter periode">
                        Reset
                    </x-ui.button>
                @endif
            </div>

            <x-ui.button onclick="window.print()" variant="secondary" size="sm">
                <svg class="w-3.5 h-3.5 mr-1.5" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 17h2a2 2 0 002-2v-4a2 2 0 00-2-2H5a2 2 0 00-2 2v4a2 2 0 002 2h2m2 4h6a2 2 0 002-2v-4a2 2 0 00-2-2H9a2 2 0 00-2 2v4a2 2 0 002 2zm8-12V5a2 2 0 00-2-2H9a2 2 0 00-2 2v4h10z"/></svg>
                <span>Cetak ISO</span>
            </x-ui.button>
        </div>
    </div>

    {{-- ISO Controlled Document Header & Letterhead --}}
    @if(!empty($isoMetadata))
        <div class="p-4 rounded-xl bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 shadow-sm">
            <div class="flex flex-col md:flex-row items-start md:items-center justify-between gap-4 pb-3 border-b border-slate-200 dark:border-slate-800">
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

    @if($detail && !empty($detail))
        {{-- Detail View --}}
        <x-ui.card :title="'Detail: ' . (\App\Modules\Report\Services\ReportBuilderService::MODEL_WHITELIST[$currentModel] ?? $currentModel) . ' #' . $selectedItemId">
            <div class="flex flex-wrap items-center justify-between gap-2 mb-4">
                <button wire:click="back" class="text-xs text-indigo-600 dark:text-indigo-400 hover:underline font-semibold cursor-pointer">← Kembali ke daftar</button>
                @can('laporan.cabang')
                    <div class="flex items-center gap-2 flex-wrap">
                        <x-ui.button wire:click="exportLaporan('xlsx')" wire:loading.attr="disabled" variant="secondary" size="sm">Export Detail Excel</x-ui.button>
                        <x-ui.button wire:click="exportLaporan('csv')" wire:loading.attr="disabled" variant="secondary" size="sm">Export Detail CSV</x-ui.button>
                        <span wire:loading wire:target="exportLaporan" class="text-xs text-amber-600 dark:text-amber-400 font-semibold">Memproses ekspor...</span>
                    </div>
                @endcan
            </div>

            <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-3">
                @foreach($detail as $key => $value)
                    @if(!is_array($value) && !is_object($value) && !in_array($key, \App\Modules\Report\Services\ReportBuilderService::SENSITIVE_EXPORT_COLUMNS, true))
                        <div class="p-3 rounded-xl bg-slate-50 dark:bg-slate-800/50 border border-slate-200 dark:border-slate-700">
                            <p class="text-xs uppercase text-slate-500 dark:text-slate-400 font-bold">{{ \App\Modules\Report\Services\ReportBuilderService::getColumnLabel((string) $key, $currentModel) }}</p>
                            <p class="text-sm font-semibold text-slate-900 dark:text-white tabular-nums font-mono mt-1">{{ $fmtVal($value, $key) }}</p>
                        </div>
                    @endif
                @endforeach
            </div>

            @if(!empty($childItems) && $childModel)
                <div class="mt-6 pt-4 border-t border-slate-200 dark:border-slate-800">
                    <h4 class="text-sm font-bold text-slate-900 dark:text-white mb-3">
                        Rincian {{ \App\Modules\Report\Services\ReportBuilderService::MODEL_WHITELIST[$childModel] ?? $childModel }} ({{ count($childItems) }})
                    </h4>
                    <div class="hidden sm:block">
                        <x-ui.dual-scroll>
                            <table class="w-full text-xs text-left border-collapse">
                                <thead>
                                    <tr class="bg-slate-50 dark:bg-slate-800/60 border-b border-slate-200 dark:border-slate-700">
                                        @foreach($childItems[0] ?? [] as $cKey => $cVal)
                                            @if(!in_array($cKey, \App\Modules\Report\Services\ReportBuilderService::SENSITIVE_EXPORT_COLUMNS, true))
                                                @php $isNumericCol = in_array((string) $cKey, $numericCols, true); @endphp
                                                <th class="py-2.5 px-3 font-semibold text-slate-600 dark:text-slate-300 uppercase text-xs whitespace-nowrap {{ $isNumericCol ? 'text-right' : 'text-left' }}">
                                                    {{ \App\Modules\Report\Services\ReportBuilderService::getColumnLabel((string) $cKey, $childModel) }}
                                                </th>
                                            @endif
                                        @endforeach
                                    </tr>
                                </thead>
                                <tbody class="divide-y divide-slate-200 dark:divide-slate-800">
                                    @foreach($childItems as $cRow)
                                        <tr class="hover:bg-slate-50 dark:hover:bg-slate-800/40 transition-colors">
                                            @foreach($cRow as $cKey => $cVal)
                                                @if(!in_array($cKey, \App\Modules\Report\Services\ReportBuilderService::SENSITIVE_EXPORT_COLUMNS, true))
                                                    @php $isNumericCol = in_array((string) $cKey, $numericCols, true); @endphp
                                                    <td class="py-2 px-3 tabular-nums whitespace-nowrap {{ $isNumericCol ? 'text-right font-mono' : 'text-left' }} text-slate-800 dark:text-slate-200">
                                                        {{ is_array($cVal) || is_object($cVal) ? '-' : $fmtVal($cVal, $cKey) }}
                                                    </td>
                                                @endif
                                            @endforeach
                                        </tr>
                                    @endforeach
                                </tbody>
                            </table>
                        </x-ui.dual-scroll>
                    </div>

                    <div class="block sm:hidden space-y-2">
                        @foreach($childItems as $cIdx => $cRow)
                            <div class="p-3 rounded-xl bg-slate-50 dark:bg-slate-800/50 border border-slate-200 dark:border-slate-700 space-y-1.5 text-xs">
                                <div class="text-xs font-mono text-slate-500 dark:text-slate-400 pb-1 border-b border-slate-200 dark:border-slate-700">
                                    Item #{{ $cIdx + 1 }}
                                </div>
                                <div class="grid grid-cols-2 gap-x-2 gap-y-1.5">
                                    @foreach($cRow as $cKey => $cVal)
                                        @if(!in_array($cKey, \App\Modules\Report\Services\ReportBuilderService::SENSITIVE_EXPORT_COLUMNS, true))
                                            <div>
                                                <div class="text-xs uppercase font-bold text-slate-500 dark:text-slate-400 truncate">{{ \App\Modules\Report\Services\ReportBuilderService::getColumnLabel((string) $cKey, $childModel) }}</div>
                                                <div class="text-slate-900 dark:text-white font-medium tabular-nums font-mono truncate">{{ is_array($cVal) || is_object($cVal) ? '-' : $fmtVal($cVal, $cKey) }}</div>
                                            </div>
                                        @endif
                                    @endforeach
                                </div>
                            </div>
                        @endforeach
                    </div>
                </div>
            @endif

            <div class="mt-4">
                <button wire:click="back" class="text-xs text-indigo-600 dark:text-indigo-400 hover:underline font-semibold cursor-pointer">← Kembali ke daftar</button>
            </div>
        </x-ui.card>
    @else
        {{-- List View --}}
        <x-ui.card :title="\App\Modules\Report\Services\ReportBuilderService::MODEL_WHITELIST[$currentModel] ?? $currentModel" :subtitle="count($items) . ' item ditemukan'">
            <div class="flex items-center gap-2 mb-3 overflow-x-auto scrollbar-none py-1 -my-1 flex-nowrap">
                @can('laporan.cabang')
                    <x-ui.button wire:click="exportLaporan('xlsx')" wire:loading.attr="disabled" variant="secondary" size="sm" class="whitespace-nowrap min-h-[44px]">Export Excel</x-ui.button>
                    <x-ui.button wire:click="exportLaporan('csv')" wire:loading.attr="disabled" variant="secondary" size="sm" class="whitespace-nowrap min-h-[44px]">Export CSV</x-ui.button>
                    <span wire:loading wire:target="exportLaporan" class="inline-flex items-center px-2.5 py-1 rounded-full bg-amber-500/15 text-amber-700 dark:text-amber-300 text-xs font-semibold border border-amber-500/30 whitespace-nowrap">
                        Memproses ekspor asinkron...
                    </span>
                @endcan
            </div>

            @if(count($items) > 0)
                <div class="hidden sm:block">
                    <x-ui.dual-scroll>
                        <table class="w-full text-xs text-left border-collapse">
                            <thead>
                                <tr class="bg-slate-50 dark:bg-slate-800/60 border-b border-slate-200 dark:border-slate-700">
                                    @foreach($items[0] ?? [] as $key => $val)
                                        @if(!in_array($key, \App\Modules\Report\Services\ReportBuilderService::SENSITIVE_EXPORT_COLUMNS, true))
                                            @php $isNumCol = in_array((string) $key, $numericCols, true); @endphp
                                            <th class="py-2.5 px-3 font-semibold text-slate-600 dark:text-slate-300 uppercase text-xs whitespace-nowrap {{ $isNumCol ? 'text-right' : 'text-left' }}">
                                                {{ \App\Modules\Report\Services\ReportBuilderService::getColumnLabel((string) $key, $currentModel) }}
                                            </th>
                                        @endif
                                    @endforeach
                                    <th class="py-2.5 px-3 text-right font-semibold text-slate-600 dark:text-slate-300 uppercase text-xs">Aksi</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-slate-200 dark:divide-slate-800">
                                @foreach($items as $item)
                                    <tr class="hover:bg-slate-50 dark:hover:bg-slate-800/40 cursor-pointer transition-colors" wire:click="drillDown('{{ $currentModel }}', {{ $item['id'] ?? 0 }})">
                                        @foreach($item as $key => $val)
                                            @if(!in_array($key, \App\Modules\Report\Services\ReportBuilderService::SENSITIVE_EXPORT_COLUMNS, true))
                                                @php $isNumCol = in_array((string) $key, $numericCols, true); @endphp
                                                <td class="py-2 px-3 tabular-nums whitespace-nowrap {{ $isNumCol ? 'text-right font-mono' : 'text-left' }} text-slate-800 dark:text-slate-200">
                                                    {{ is_array($val) || is_object($val) ? '-' : $fmtVal($val, $key) }}
                                                </td>
                                            @endif
                                        @endforeach
                                        <td class="py-2 px-3 text-right">
                                            <span class="text-xs text-indigo-600 dark:text-indigo-400 hover:underline font-bold">Detail &rarr;</span>
                                        </td>
                                    </tr>
                                @endforeach
                            </tbody>
                            @if(!empty($aggregates))
                                <tfoot>
                                    <tr class="bg-slate-100 dark:bg-slate-800 border-t-2 border-slate-300 dark:border-slate-600 font-bold text-slate-800 dark:text-slate-200">
                                        @php $isFirst = true; @endphp
                                        @foreach($items[0] ?? [] as $key => $val)
                                            @if(!in_array($key, \App\Modules\Report\Services\ReportBuilderService::SENSITIVE_EXPORT_COLUMNS, true))
                                                @php $isNumCol = array_key_exists((string) $key, $aggregates); @endphp
                                                <td class="py-2.5 px-3 tabular-nums whitespace-nowrap {{ $isNumCol ? 'text-right font-mono text-emerald-600 dark:text-emerald-400 font-black' : 'text-left' }}">
                                                    @if($isNumCol)
                                                        Rp {{ number_format($aggregates[$key], 0, ',', '.') }}
                                                    @elseif($isFirst)
                                                        <span class="text-xs uppercase tracking-wider text-slate-500 dark:text-slate-400">TOTAL HALAMAN:</span>
                                                        @php $isFirst = false; @endphp
                                                    @else
                                                        -
                                                    @endif
                                                </td>
                                            @endif
                                        @endforeach
                                        <td class="py-2.5 px-3 text-right text-xs text-slate-500 dark:text-slate-400">SELESAI</td>
                                    </tr>
                                </tfoot>
                            @endif
                        </table>
                    </x-ui.dual-scroll>
                </div>

                {{-- Pagination Controls ISO --}}
                <div class="mt-4 pt-3 border-t border-slate-200 dark:border-slate-800 flex flex-col sm:flex-row items-center justify-between gap-3 text-xs text-slate-500 dark:text-slate-400">
                    <div>
                        Menampilkan halaman <span class="font-bold text-slate-900 dark:text-white">{{ $currentPage }}</span> dari <span class="font-bold text-slate-900 dark:text-white">{{ $totalPages }}</span> (Total <span class="font-bold text-slate-900 dark:text-white tabular-nums font-mono">{{ number_format($totalRecords, 0, ',', '.') }}</span> baris data)
                    </div>
                    <div class="flex items-center gap-1.5">
                        <x-ui.button wire:click="previousPage" :disabled="$currentPage <= 1" variant="secondary" size="sm">
                            ← Sebelumnya
                        </x-ui.button>
                        <span class="px-2 font-mono text-slate-700 dark:text-slate-300">{{ $currentPage }} / {{ $totalPages }}</span>
                        <x-ui.button wire:click="nextPage" :disabled="$currentPage >= $totalPages" variant="secondary" size="sm">
                            Berikutnya →
                        </x-ui.button>
                    </div>
                </div>

                {{-- Mobile Phone Card View --}}
                <div class="block sm:hidden space-y-2.5 mt-3">
                    @foreach($items as $mIdx => $item)
                        <div wire:click="drillDown('{{ $currentModel }}', {{ $item['id'] ?? 0 }})" class="p-3.5 rounded-xl bg-slate-50 dark:bg-slate-800/50 hover:bg-slate-100 dark:hover:bg-slate-800 border border-slate-200 dark:border-slate-700 cursor-pointer transition-colors space-y-2">
                            <div class="flex items-center justify-between pb-1.5 border-b border-slate-200 dark:border-slate-700">
                                <span class="font-mono text-xs font-bold text-indigo-600 dark:text-indigo-400">#{{ $item['id'] ?? ($mIdx + 1) }}</span>
                                <span class="text-xs text-slate-600 dark:text-slate-300 font-semibold">
                                    Lihat Detail &rarr;
                                </span>
                            </div>
                            <div class="grid grid-cols-2 gap-x-3 gap-y-1.5 text-xs">
                                @foreach($item as $key => $val)
                                    @if(!in_array($key, \App\Modules\Report\Services\ReportBuilderService::SENSITIVE_EXPORT_COLUMNS, true) && $key !== 'id')
                                        <div>
                                            <div class="text-xs uppercase font-bold text-slate-500 dark:text-slate-400 truncate">{{ \App\Modules\Report\Services\ReportBuilderService::getColumnLabel((string) $key, $currentModel) }}</div>
                                            <div class="text-slate-900 dark:text-white font-medium tabular-nums font-mono truncate">{{ is_array($val) || is_object($val) ? '-' : $fmtVal($val, $key) }}</div>
                                        </div>
                                    @endif
                                @endforeach
                            </div>
                        </div>
                    @endforeach
                </div>
            @else
                <x-ui.empty-state
                    size="sm"
                    icon="search"
                    title="Belum Ada Data"
                    description="Tidak ada data. Silakan pilih sumber data atau ubah rentang tanggal periode di atas."
                />
            @endif
        </x-ui.card>
    @endif
</div>
