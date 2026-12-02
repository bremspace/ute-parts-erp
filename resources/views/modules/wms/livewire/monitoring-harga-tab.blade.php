<div class="space-y-6">
    {{-- Top Summary Banner & Guard Parameters --}}
    <div class="bg-up-bg-surface rounded-2xl p-5 border border-up-border shadow-xs space-y-4">
        <div class="flex flex-col lg:flex-row lg:items-center justify-between gap-4">
            <div>
                <div class="flex items-center gap-2">
                    <svg class="w-5 h-5 text-up-primary shrink-0" fill="none" stroke="currentColor" stroke-width="1.75" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M9 12l2 2 4-4m5.618-4.016A11.955 11.955 0 0112 2.944a11.955 11.955 0 01-8.618 3.04A12.02 12.02 0 003 9c0 5.591 3.824 10.29 9 11.622 5.176-1.332 9-6.03 9-11.622 0-1.042-.133-2.052-.382-3.016z"/></svg>
                    <h2 class="text-base sm:text-lg font-bold text-up-text">Monitoring Margin &amp; Guard Anti-Rugi Master Produk</h2>
                </div>
                <p class="text-xs text-up-text-secondary mt-1">
                    Sistem mendeteksi dan memonitor harga beli (HPP) vs harga jual retail secara otomatis sebelum terjadi transaksi, mencegah harga jual tergerus tumpukan diskon &amp; komisi.
                </p>
            </div>

            <div class="flex items-center gap-2 flex-wrap sm:flex-nowrap">
                @if(count($selectedIds) > 0)
                    <button
                        type="button"
                        wire:click="terapkanTerpilih"
                        wire:confirm="Sesuaikan {{ count($selectedIds) }} produk terpilih ke harga jual rekomendasi aman?"
                        class="px-4 py-2.5 min-h-[44px] rounded-xl bg-up-primary hover:bg-up-primary-dark text-white font-bold text-xs shadow-sm transition-[background-color,transform] active:scale-[0.98] cursor-pointer inline-flex items-center gap-1.5"
                    >
                        <svg class="w-4 h-4 shrink-0" fill="none" stroke="currentColor" stroke-width="1.75" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M13 10V3L4 14h7v7l9-11h-7z"/></svg>
                        <span>Terapkan Terpilih ({{ count($selectedIds) }})</span>
                    </button>
                @endif

                @if($scanSummary['total_bahaya'] > 0 || $scanSummary['total_peringatan'] > 0)
                    <button
                        type="button"
                        wire:click="terapkanSemuaBerisiko"
                        wire:confirm="Yakin ingin menyesuaikan semua produk berisiko ({{ $scanSummary['total_bahaya'] + $scanSummary['total_peringatan'] }} item) ke harga aman rekomendasi sistem?"
                        class="px-4 py-2.5 min-h-[44px] rounded-xl bg-up-red/15 hover:bg-up-red/25 text-up-red border border-up-red/30 font-bold text-xs transition-[background-color,transform] active:scale-[0.98] cursor-pointer inline-flex items-center gap-1.5"
                        title="Sesuaikan otomatis semua produk berisiko rugi ke harga rekomendasi"
                    >
                        <svg class="w-4 h-4 shrink-0" fill="none" stroke="currentColor" stroke-width="1.75" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M9 12l2 2 4-4m5.618-4.016A11.955 11.955 0 0112 2.944a11.955 11.955 0 01-8.618 3.04A12.02 12.02 0 003 9c0 5.591 3.824 10.29 9 11.622 5.176-1.332 9-6.03 9-11.622 0-1.042-.133-2.052-.382-3.016z"/></svg>
                        <span>Auto-Fix Semua Berisiko ({{ $scanSummary['total_bahaya'] + $scanSummary['total_peringatan'] }})</span>
                    </button>
                @endif
            </div>
        </div>

        <div class="p-3.5 rounded-xl bg-up-bg-muted border border-up-border text-xs text-up-text-secondary">
            <div class="flex flex-wrap items-center gap-y-2 gap-x-4">
                <span class="font-bold text-up-text inline-flex items-center gap-1.5">
                    <svg class="w-4 h-4 text-up-primary shrink-0" fill="none" stroke="currentColor" stroke-width="1.75" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M10.325 4.317c.426-1.756 2.924-1.756 3.35 0a1.724 1.724 0 002.573 1.066c1.543-.94 3.31.826 2.37 2.37a1.724 1.724 0 001.065 2.572c1.756.426 1.756 2.924 0 3.35a1.724 1.724 0 00-1.066 2.573c.94 1.543-.826 3.31-2.37 2.37a1.724 1.724 0 00-2.572 1.065c-.426 1.756-2.924 1.756-3.35 0a1.724 1.724 0 00-2.573-1.066c-1.543.94-3.31-.826-2.37-2.37a1.724 1.724 0 00-1.065-2.572c-1.756-.426-1.756-2.924 0-3.35a1.724 1.724 0 001.066-2.573c-.94-1.543.826-3.31 2.37-2.37.996.608 2.296.07 2.572-1.065z"/><path stroke-linecap="round" stroke-linejoin="round" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"/></svg>
                    <span>Parameter Guard Aktif:</span>
                </span>
                <span class="inline-flex items-center gap-1 bg-up-bg-surface border border-up-border px-2.5 py-0.5 rounded-md tabular-nums">
                    <span class="text-up-text-muted">Diskon Member Max:</span> <strong class="text-up-primary">{{ $params['max_mitra_diskon'] }}%</strong>
                </span>
                @if(($params['diskon_partai_max'] ?? 0) > 0)
                    <span class="inline-flex items-center gap-1 bg-up-bg-surface border border-up-border px-2.5 py-0.5 rounded-md tabular-nums">
                        <span class="text-up-text-muted">Diskon Partai Max:</span> <strong class="text-up-accent">{{ $params['diskon_partai_max'] }}%</strong>
                    </span>
                @endif
                <span class="inline-flex items-center gap-1 bg-up-bg-surface border border-up-border px-2.5 py-0.5 rounded-md tabular-nums">
                    <span class="text-up-text-muted">Komisi Agen:</span> <strong class="text-up-amber">{{ $params['komisi_persen'] }}%</strong>
                </span>
                <span class="inline-flex items-center gap-1 bg-up-bg-surface border border-up-border px-2.5 py-0.5 rounded-md tabular-nums">
                    <span class="text-up-text-muted">Buffer Biaya &amp; Error:</span> <strong class="text-up-mint">{{ $params['buffer_biaya_persen'] }}%</strong>
                </span>
                <span class="inline-flex items-center gap-1 bg-up-primary/10 text-up-primary px-2.5 py-0.5 rounded-md font-bold tabular-nums">
                    Total Beban Potongan Wajib Ditutup: {{ $params['total_potongan_persen'] }}% (Min. Markup: +{{ $params['min_markup_persen'] }}%)
                </span>
            </div>
        </div>
    </div>

    {{-- 4 Stat Metric Cards --}}
    <div class="grid grid-cols-2 lg:grid-cols-4 gap-3 sm:gap-4">
        <div class="bg-up-bg-surface rounded-2xl p-4 border border-up-border shadow-xs">
            <p class="text-[11px] font-semibold text-up-text-muted uppercase tracking-wider">Total Produk Discan</p>
            <p class="text-2xl font-bold font-mono text-up-text tabular-nums mt-1">{{ number_format($scanSummary['total'], 0, ',', '.') }}</p>
            <div class="flex items-center gap-1 text-[11px] text-up-text-secondary mt-2">
                <span>Kesehatan Master:</span>
                <strong class="tabular-nums {{ $scanSummary['persen_sehat'] >= 80 ? 'text-up-mint' : ($scanSummary['persen_sehat'] >= 50 ? 'text-up-amber' : 'text-up-red') }}">
                    {{ $scanSummary['persen_sehat'] }}%
                </strong>
            </div>
        </div>

        <div class="bg-up-bg-surface rounded-2xl p-4 border border-up-mint/30">
            <div class="flex items-center justify-between">
                <p class="text-[11px] font-semibold text-up-mint uppercase tracking-wider">Margin Sehat (Aman)</p>
                <span class="w-2 h-2 rounded-full bg-up-mint"></span>
            </div>
            <p class="text-2xl font-bold font-mono text-up-mint tabular-nums mt-1">{{ number_format($scanSummary['total_aman'], 0, ',', '.') }}</p>
            <p class="text-[11px] text-up-text-secondary mt-2">Harga menutup modal &amp; potongan</p>
        </div>

        <div class="bg-up-bg-surface rounded-2xl p-4 border border-up-amber/30">
            <div class="flex items-center justify-between">
                <p class="text-[11px] font-semibold text-up-amber uppercase tracking-wider">Margin Tipis (Peringatan)</p>
                <span class="w-2 h-2 rounded-full bg-up-amber"></span>
            </div>
            <p class="text-2xl font-bold font-mono text-up-amber tabular-nums mt-1">{{ number_format($scanSummary['total_peringatan'], 0, ',', '.') }}</p>
            <p class="text-[11px] text-up-text-secondary mt-2">Berisiko terpotong safety floor</p>
        </div>

        <div class="bg-up-bg-surface rounded-2xl p-4 border border-up-red/30">
            <div class="flex items-center justify-between">
                <p class="text-[11px] font-semibold text-up-red uppercase tracking-wider">Potensi Rugi Keras</p>
                <span class="w-2 h-2 rounded-full bg-up-red"></span>
            </div>
            <p class="text-2xl font-bold font-mono text-up-red tabular-nums mt-1">{{ number_format($scanSummary['total_bahaya'], 0, ',', '.') }}</p>
            <p class="text-[11px] text-up-red mt-2">Harga jual &le; HPP modal barang</p>
        </div>
    </div>

    {{-- Filter & Search Controls --}}
    <div class="bg-up-bg-surface rounded-2xl p-4 border border-up-border flex flex-col md:flex-row items-stretch md:items-center justify-between gap-3">
        <div class="flex flex-col sm:flex-row items-stretch sm:items-center gap-2 w-full md:w-auto flex-1">
            <div class="relative flex-1 max-w-md">
                <input
                    type="text"
                    wire:model.live.debounce.300ms="search"
                    placeholder="Cari SKU, Barcode, atau Nama Produk..."
                    class="w-full px-3.5 py-2.5 min-h-[44px] rounded-xl bg-up-bg-muted border border-up-border text-up-text text-base sm:text-xs pl-9 focus:outline-none focus:border-up-primary"
                />
                <svg class="w-4 h-4 text-up-text-muted absolute left-3 top-1/2 -translate-y-1/2 pointer-events-none" fill="none" stroke="currentColor" stroke-width="1.75" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"/></svg>
            </div>

            <select wire:model.live="filterKategori" class="px-3.5 py-2.5 min-h-[44px] rounded-xl bg-up-bg-muted border border-up-border text-up-text text-base sm:text-xs">
                <option value="">Semua Kategori</option>
                @foreach($kategoriList as $kat)
                    <option value="{{ $kat->nama }}">{{ $kat->nama }}</option>
                @endforeach
            </select>
        </div>

        <div class="flex items-center gap-1.5 p-1 bg-up-bg-muted rounded-xl border border-up-border w-full md:w-auto overflow-x-auto scrollbar-none">
            @foreach([
                'semua' => ['label' => 'Semua ('.$scanSummary['total'].')', 'dot' => null],
                'bahaya' => ['label' => 'Rugi ('.$scanSummary['total_bahaya'].')', 'dot' => 'bg-up-red'],
                'peringatan' => ['label' => 'Tipis ('.$scanSummary['total_peringatan'].')', 'dot' => 'bg-up-amber'],
                'aman' => ['label' => 'Aman ('.$scanSummary['total_aman'].')', 'dot' => 'bg-up-mint']
            ] as $stKey => $stMeta)
                <button
                    type="button"
                    wire:click="$set('filterStatus', '{{ $stKey }}')"
                    class="px-3 py-2 min-h-[38px] rounded-lg text-xs font-bold transition-colors whitespace-nowrap cursor-pointer inline-flex items-center gap-1.5 shrink-0 tabular-nums {{ $filterStatus === $stKey ? 'bg-up-primary text-white shadow-sm' : 'text-up-text-secondary hover:text-up-text' }}"
                >
                    @if($stMeta['dot'])
                        <span class="w-2 h-2 rounded-full {{ $filterStatus === $stKey ? 'bg-white' : $stMeta['dot'] }}"></span>
                    @endif
                    <span>{{ $stMeta['label'] }}</span>
                </button>
            @endforeach
        </div>
    </div>

    {{-- Mobile Card View (< md) --}}
    <div class="md:hidden space-y-2.5">
        @forelse($items as $row)
            <div class="bg-up-bg-surface rounded-2xl p-3.5 border border-up-border space-y-2.5">
                <div class="flex items-start justify-between gap-2">
                    <label class="flex items-start gap-2.5 min-w-0 cursor-pointer">
                        <input
                            type="checkbox"
                            wire:model.live="selectedIds"
                            value="{{ $row['produk_id'] }}"
                            class="mt-0.5 rounded accent-up-primary cursor-pointer w-4 h-4 shrink-0"
                        />
                        <div class="min-w-0">
                            <p class="font-bold text-up-text text-xs leading-snug">{{ $row['nama_produk'] }}</p>
                            <p class="text-[11px] font-mono text-up-text-muted truncate">{{ $row['sku'] }} • {{ $row['kategori'] }}</p>
                        </div>
                    </label>
                    <x-ui.badge
                        :variant="$row['status'] === 'aman' ? 'mint' : ($row['status'] === 'peringatan' ? 'amber' : 'danger')"
                        :label="$row['status'] === 'aman' ? 'Aman' : ($row['status'] === 'peringatan' ? 'Tipis' : 'Rugi')"
                    />
                </div>
                <div class="grid grid-cols-3 gap-2 pt-2 border-t border-up-border text-[11px]">
                    <div>
                        <span class="text-up-text-muted block">HPP Modal</span>
                        <span class="font-mono font-semibold text-up-text tabular-nums">Rp {{ number_format($row['harga_beli'], 0, ',', '.') }}</span>
                    </div>
                    <div>
                        <span class="text-up-text-muted block">Jual Retail</span>
                        <span class="font-mono font-bold text-up-text tabular-nums">Rp {{ number_format($row['harga_jual'], 0, ',', '.') }}</span>
                    </div>
                    <div class="text-right">
                        <span class="text-up-text-muted block">Saran Aman</span>
                        <span class="font-mono font-bold text-up-primary tabular-nums">Rp {{ number_format($row['rekomendasi_harga'], 0, ',', '.') }}</span>
                    </div>
                </div>
                @if($row['status'] !== 'aman')
                    <div class="pt-1 flex justify-end">
                        <button
                            type="button"
                            wire:click="terapkanSatu({{ $row['produk_id'] }})"
                            class="w-full py-2 min-h-[44px] rounded-xl bg-up-primary/15 hover:bg-up-primary/25 text-up-primary border border-up-primary/30 font-bold text-xs cursor-pointer"
                        >
                            Auto-Fix ke Rp {{ number_format($row['rekomendasi_harga'], 0, ',', '.') }}
                        </button>
                    </div>
                @endif
            </div>
        @empty
            <div class="bg-up-bg-surface rounded-2xl p-8 border border-up-border text-center text-xs text-up-text-muted">
                Tidak ada produk ditemukan dengan filter saat ini.
            </div>
        @endforelse
    </div>

    {{-- Desktop Data Table (>= md) --}}
    <div class="hidden md:block bg-up-bg-surface rounded-2xl border border-up-border overflow-hidden shadow-xs">
        <div class="overflow-x-auto">
            <table class="w-full text-left text-xs border-collapse">
                <thead>
                    <tr class="border-b border-up-border bg-up-bg-muted text-up-text-muted uppercase tracking-wider text-[11px]">
                        <th class="py-3 px-4 w-10">
                            <input
                                type="checkbox"
                                wire:click="toggleSelectAll"
                                {{ $selectAll ? 'checked' : '' }}
                                class="rounded accent-up-primary cursor-pointer w-4 h-4"
                            />
                        </th>
                        <th class="py-3 px-4">SKU / Barcode</th>
                        <th class="py-3 px-4">Nama Produk</th>
                        <th class="py-3 px-4">Kategori</th>
                        <th class="py-3 px-4 text-right">Harga Beli (HPP)</th>
                        <th class="py-3 px-4 text-right">Harga Jual Retail</th>
                        <th class="py-3 px-4 text-center">Margin Kotor</th>
                        <th class="py-3 px-4 text-right">Rekomendasi Aman</th>
                        <th class="py-3 px-4 text-center">Status</th>
                        <th class="py-3 px-4 text-right">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-up-border">
                    @forelse($items as $row)
                        <tr class="hover:bg-up-bg-hover transition-colors {{ $row['status'] === 'bahaya' ? 'bg-up-red/[0.04]' : ($row['status'] === 'peringatan' ? 'bg-up-amber/[0.04]' : '') }}">
                            <td class="py-3 px-4">
                                <input
                                    type="checkbox"
                                    wire:model.live="selectedIds"
                                    value="{{ $row['produk_id'] }}"
                                    class="rounded accent-up-primary cursor-pointer w-4 h-4"
                                />
                            </td>
                            <td class="py-3 px-4 font-mono font-semibold text-up-text tabular-nums">
                                {{ $row['sku'] }}
                            </td>
                            <td class="py-3 px-4 font-medium text-up-text max-w-xs truncate" title="{{ $row['nama_produk'] }}">
                                {{ $row['nama_produk'] }}
                            </td>
                            <td class="py-3 px-4 text-up-text-secondary">
                                {{ $row['kategori'] }}
                            </td>
                            <td class="py-3 px-4 text-right font-mono font-medium text-up-text-secondary tabular-nums">
                                Rp {{ number_format($row['harga_beli'], 0, ',', '.') }}
                            </td>
                            <td class="py-3 px-4 text-right font-mono font-bold text-up-text tabular-nums">
                                Rp {{ number_format($row['harga_jual'], 0, ',', '.') }}
                            </td>
                            <td class="py-3 px-4 text-center font-mono tabular-nums">
                                <span class="px-2 py-0.5 rounded-full text-[11px] font-bold {{ $row['margin_persen'] >= 25 ? 'bg-emerald-500/15 text-up-mint' : ($row['margin_persen'] > 0 ? 'bg-amber-500/15 text-up-amber' : 'bg-red-500/15 text-up-red') }}">
                                    {{ $row['margin_persen'] > 0 ? '+' : '' }}{{ $row['margin_persen'] }}%
                                </span>
                            </td>
                            <td class="py-3 px-4 text-right font-mono font-bold text-up-primary tabular-nums">
                                Rp {{ number_format($row['rekomendasi_harga'], 0, ',', '.') }}
                            </td>
                            <td class="py-3 px-4 text-center">
                                <x-ui.badge
                                    :variant="$row['status'] === 'aman' ? 'mint' : ($row['status'] === 'peringatan' ? 'amber' : 'danger')"
                                    :label="$row['status'] === 'aman' ? 'Aman' : ($row['status'] === 'peringatan' ? 'Tipis' : 'Rugi')"
                                    title="{{ $row['pesan'] }}"
                                />
                            </td>
                            <td class="py-3 px-4 text-right">
                                @if($row['status'] !== 'aman')
                                    <button
                                        type="button"
                                        wire:click="terapkanSatu({{ $row['produk_id'] }})"
                                        class="px-3 py-1.5 min-h-[32px] rounded-lg bg-up-primary/15 hover:bg-up-primary/25 text-up-primary border border-up-primary/30 font-bold text-[11px] transition-[background-color,transform] active:scale-95 cursor-pointer"
                                        title="Ubah harga jual ke rekomendasi aman: Rp {{ number_format($row['rekomendasi_harga'], 0, ',', '.') }}"
                                    >
                                        Auto-Fix
                                    </button>
                                @else
                                    <span class="text-up-text-muted text-[11px]">Optimal</span>
                                @endif
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="10" class="py-12 text-center text-up-text-muted">
                                Tidak ada produk ditemukan dengan filter saat ini.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

    {{-- Pagination --}}
    @if($totalPages > 1)
        <div class="bg-up-bg-surface rounded-2xl p-4 border border-up-border flex flex-col sm:flex-row items-center justify-between gap-3 text-xs text-up-text-secondary">
            <span class="tabular-nums">Halaman {{ $currentPage }} dari {{ $totalPages }} (Total {{ number_format($totalItems, 0, ',', '.') }} produk)</span>
            <div class="flex items-center gap-1 flex-wrap">
                <button
                    type="button"
                    wire:click="setPage({{ $currentPage - 1 }})"
                    @if($currentPage <= 1) disabled @endif
                    class="px-3 py-1.5 min-h-[36px] rounded-lg border border-up-border disabled:opacity-30 disabled:cursor-not-allowed hover:bg-up-bg-hover cursor-pointer"
                >
                    &laquo; Prev
                </button>
                @for($i = max(1, $currentPage - 2); $i <= min($totalPages, $currentPage + 2); $i++)
                    <button
                        type="button"
                        wire:click="setPage({{ $i }})"
                        class="px-3 py-1.5 min-h-[36px] rounded-lg border cursor-pointer tabular-nums {{ $i === $currentPage ? 'bg-up-primary text-white border-up-primary font-bold' : 'border-up-border hover:bg-up-bg-hover' }}"
                    >
                        {{ $i }}
                    </button>
                @endfor
                <button
                    type="button"
                    wire:click="setPage({{ $currentPage + 1 }})"
                    @if($currentPage >= $totalPages) disabled @endif
                    class="px-3 py-1.5 min-h-[36px] rounded-lg border border-up-border disabled:opacity-30 disabled:cursor-not-allowed hover:bg-up-bg-hover cursor-pointer"
                >
                    Next &raquo;
                </button>
            </div>
        </div>
    @endif
</div>
