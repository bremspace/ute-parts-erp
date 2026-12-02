<div class="ui-v2 space-y-5">
    {{-- Sub Navigation --}}
    <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3 pb-3 border-b border-up-border">
        <div class="grid grid-cols-1 sm:grid-cols-2 gap-1 p-1 rounded-2xl bg-up-bg-surface border border-up-border w-full sm:w-auto">
            <button
                type="button"
                wire:click="$set('subTab', 'riwayat')"
                class="min-h-[44px] sm:min-h-[38px] px-4 py-2 rounded-xl text-xs font-bold cursor-pointer {{ $subTab === 'riwayat' ? 'bg-up-primary text-white' : 'text-up-text-secondary hover:text-up-text' }}"
            >
                Riwayat Retur Pembelian
            </button>
            <button
                type="button"
                wire:click="$set('subTab', 'karantina')"
                class="min-h-[44px] sm:min-h-[38px] px-4 py-2 rounded-xl text-xs font-bold cursor-pointer {{ $subTab === 'karantina' ? 'bg-up-red text-white' : 'text-up-text-secondary hover:text-up-text' }}"
            >
                Pool Karantina ({{ $karantinaItems->count() }} item)
            </button>
        </div>

        @if($subTab === 'riwayat')
            @can('wms.create')
                <button
                    type="button"
                    wire:click="bukaModalTambah"
                    class="w-full sm:w-auto min-h-[44px] px-4 py-2 rounded-xl bg-up-red text-white font-bold text-xs cursor-pointer"
                >
                    + Buat Retur Pembelian (PO)
                </button>
            @endcan
        @endif
    </div>

    {{-- TAB 1: RIWAYAT RETUR PEMBELIAN --}}
    @if($subTab === 'riwayat')
        <div class="space-y-4">
            <div class="flex items-center gap-2 overflow-x-auto py-1 flex-nowrap sm:flex-wrap">
                @foreach([
                    'all' => 'Semua',
                    'draft' => '1. Draft',
                    'dikirim' => '2. Dikirim (In-Transit)',
                    'selesai' => '3. Selesai',
                    'ditolak' => 'Ditolak',
                ] as $val => $label)
                    <button
                        type="button"
                        wire:click="$set('filterStatus', '{{ $val }}')"
                        class="min-h-[40px] px-3.5 py-2 rounded-xl text-xs font-bold whitespace-nowrap cursor-pointer {{ $filterStatus === $val ? 'bg-up-primary text-white' : 'bg-up-bg-surface text-up-text-secondary border border-up-border hover:text-up-text' }}"
                    >
                        {{ $label }}
                    </button>
                @endforeach
            </div>

            <x-ui.data-table>
                <x-slot:thead>
                    <tr>
                        <th class="py-3 px-4">No. Retur</th>
                        <th class="py-3 px-4">No. PO / Asal</th>
                        <th class="py-3 px-4">Supplier</th>
                        <th class="py-3 px-4">Tanggal</th>
                        <th class="py-3 px-4">Metode</th>
                        <th class="py-3 px-4">Total Nilai</th>
                        <th class="py-3 px-4">Status</th>
                        <th class="py-3 px-4">Aksi</th>
                    </tr>
                </x-slot:thead>

                @forelse($returList as $retur)
                    <tr wire:key="ret-row-{{ $retur->id }}" class="hover:bg-up-bg-hover/60 text-xs">
                        <td class="py-3 px-4 font-mono font-bold text-up-text whitespace-nowrap">{{ $retur->no_return }}</td>
                        <td class="py-3 px-4 font-mono text-up-text-secondary">
                            <div>{{ $retur->purchaseOrder?->no_po ?? 'Pool Karantina' }}</div>
                            @if($retur->no_resi)
                                <div class="text-[11px] text-up-text-muted">Resi: {{ $retur->no_resi }}</div>
                            @endif
                        </td>
                        <td class="py-3 px-4">
                            @if($retur->supplier_id)
                                <button type="button" wire:click="bukaProfilSupplier({{ $retur->supplier_id }})" class="text-up-mint hover:underline font-bold cursor-pointer">
                                    {{ $retur->supplier?->nama ?? '-' }}
                                </button>
                            @else
                                <span class="text-up-text-muted">-</span>
                            @endif
                        </td>
                        <td class="py-3 px-4 text-up-text-secondary tabular-nums">{{ $retur->tanggal?->format('d/m/Y') ?? '-' }}</td>
                        <td class="py-3 px-4 uppercase text-[11px] font-bold text-up-text-secondary">{{ $retur->metode_pengembalian }}</td>
                        <td class="py-3 px-4 tabular-nums font-bold text-up-red whitespace-nowrap">Rp {{ number_format($retur->jumlah, 0, ',', '.') }}</td>
                        <td class="py-3 px-4">
                            <x-ui.badge :status="str_replace('_', '-', $retur->status)" />
                        </td>
                        <td class="py-3 px-4">
                            <div class="flex items-center gap-1.5 flex-wrap">
                                @if($retur->status === 'draft')
                                    <button type="button" wire:click="bukaDetail({{ $retur->id }})" class="min-h-[34px] px-2.5 py-1 rounded-lg bg-up-primary text-white font-bold text-[11px] cursor-pointer">Kirim</button>
                                @elseif($retur->status === 'dikirim')
                                    <button type="button" wire:click="bukaDetail({{ $retur->id }})" class="min-h-[34px] px-2.5 py-1 rounded-lg bg-up-mint text-ink-950 font-bold text-[11px] cursor-pointer">Terima Hasil</button>
                                @endif
                                <button type="button" wire:click="bukaDetail({{ $retur->id }})" class="min-h-[34px] px-2.5 py-1 rounded-lg bg-up-bg-muted border border-up-border text-up-text font-semibold text-[11px] cursor-pointer">Detail</button>
                                <a href="{{ route('wms.retur-pembelian.print', $retur->id) }}" target="_blank" class="min-h-[34px] px-2.5 py-1 rounded-lg bg-up-red/10 border border-up-red/25 text-up-red font-bold text-[11px] inline-flex items-center">Cetak</a>
                                @can('lihat-audit-log')
                                    <button type="button" wire:click="bukaRiwayat('retur_pembelian', {{ $retur->id }})" class="min-h-[34px] px-2.5 py-1 rounded-lg bg-up-bg-muted border border-up-border text-up-text-secondary font-semibold text-[11px] cursor-pointer">Riwayat</button>
                                @endcan
                            </div>
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="8" class="py-12 text-center">
                            <x-ui.empty-state title="Belum Ada Riwayat Retur" description="Belum ada riwayat retur pembelian." />
                        </td>
                    </tr>
                @endforelse

                <x-slot:mobileCards>
                    <div class="space-y-2.5 p-3">
                        @forelse($returList as $retur)
                            <div wire:key="ret-mob-{{ $retur->id }}" class="rounded-xl bg-up-bg-muted border border-up-border p-3.5 space-y-2.5">
                                <div class="flex items-start justify-between gap-2">
                                    <div>
                                        <span class="font-mono font-bold text-sm text-up-text">{{ $retur->no_return }}</span>
                                        <p class="text-[11px] text-up-text-muted">{{ $retur->supplier?->nama ?? '-' }} · {{ $retur->purchaseOrder?->no_po ?? 'Pool Karantina' }}</p>
                                    </div>
                                    <x-ui.badge :status="str_replace('_', '-', $retur->status)" />
                                </div>
                                <div class="flex items-center justify-between text-xs pt-2 border-t border-up-border">
                                    <span class="text-up-text-muted uppercase">{{ $retur->metode_pengembalian }}</span>
                                    <span class="font-bold text-up-red tabular-nums">Rp {{ number_format($retur->jumlah, 0, ',', '.') }}</span>
                                </div>
                                <button type="button" wire:click="bukaDetail({{ $retur->id }})" class="w-full min-h-[44px] rounded-xl bg-up-bg-surface border border-up-border text-up-text font-semibold text-xs cursor-pointer">
                                    Detail &amp; Proses
                                </button>
                            </div>
                        @empty
                            <x-ui.empty-state title="Belum Ada Riwayat Retur" description="Belum ada retur pembelian." />
                        @endforelse
                    </div>
                </x-slot:mobileCards>
            </x-ui.data-table>

            @if($returList->hasPages())
                <div>{{ $returList->links() }}</div>
            @endif
        </div>
    @endif

    {{-- TAB 2: POOL KARANTINA --}}
    @if($subTab === 'karantina')
        <div class="space-y-4">
            <div class="p-3.5 rounded-xl bg-up-amber/10 border border-up-amber/25 text-xs text-up-text-secondary">
                Barang rusak dari retur konsumen dikumpulkan di pool karantina untuk diajukan klaim retur kolektif ke supplier terkait.
            </div>

            <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-3">
                @forelse($karantinaGrouped as $supId => $items)
                    @php
                        $sup = $suppliers->firstWhere('id', $supId);
                        $totalEstimasi = $items->sum('subtotal');
                    @endphp
                    <div class="p-4 rounded-2xl bg-up-bg-surface border border-up-border flex flex-col justify-between gap-3">
                        <div class="space-y-1.5">
                            <div class="flex items-center justify-between gap-2">
                                <h4 class="font-bold text-sm text-up-text truncate">{{ $sup?->nama ?? 'Supplier Belum Ditentukan' }}</h4>
                                <x-ui.badge variant="danger" size="xs">{{ $items->count() }} item</x-ui.badge>
                            </div>
                            <p class="text-xs text-up-text-secondary tabular-nums">
                                Estimasi Klaim: <strong class="text-up-mint">Rp {{ number_format($totalEstimasi, 0, ',', '.') }}</strong>
                            </p>
                            <p class="text-[11px] text-up-text-muted tabular-nums">
                                Saldo Deposit: Rp {{ number_format($sup?->saldo_deposit ?? 0, 0, ',', '.') }}
                            </p>
                        </div>
                        @if($supId)
                            <div class="flex items-center gap-2 pt-2 border-t border-up-border">
                                <button type="button" wire:click="bukaModalPoolRetur({{ $supId }})" class="flex-1 min-h-[44px] rounded-xl bg-up-primary text-white font-bold text-xs cursor-pointer">
                                    Buat Draft Retur
                                </button>
                                <button type="button" wire:click="bukaProfilSupplier({{ $supId }})" class="min-h-[44px] px-3 rounded-xl bg-up-bg-muted border border-up-border text-up-text text-xs font-semibold cursor-pointer">
                                    Profil
                                </button>
                            </div>
                        @endif
                    </div>
                @empty
                    <div class="col-span-full py-8 rounded-2xl bg-up-bg-surface border border-dashed border-up-border text-center text-xs text-up-text-muted">
                        Tidak ada barang rusak di pool karantina saat ini.
                    </div>
                @endforelse
            </div>

            <div class="space-y-2">
                <div class="flex items-center justify-between">
                    <h4 class="font-bold text-xs uppercase tracking-wider text-up-text-secondary">Daftar Fisik Barang Karantina</h4>
                    <span class="text-xs text-up-text-muted tabular-nums">{{ count($selectedPoolItemIds) }} item dipilih</span>
                </div>

                <x-ui.data-table>
                    <x-slot:thead>
                        <tr>
                            <th class="py-3 px-4">Pilih</th>
                            <th class="py-3 px-4">Produk / SKU</th>
                            <th class="py-3 px-4">Supplier Asal</th>
                            <th class="py-3 px-4">Alasan Kerusakan</th>
                            <th class="py-3 px-4 text-center">Qty</th>
                            <th class="py-3 px-4">Nomor Seri (SN)</th>
                            <th class="py-3 px-4">Subtotal</th>
                        </tr>
                    </x-slot:thead>

                    @forelse($karantinaItems as $kItem)
                        <tr wire:key="kar-row-{{ $kItem->id }}" class="hover:bg-up-bg-hover/60 text-xs">
                            <td class="py-3 px-4">
                                <input type="checkbox" value="{{ $kItem->id }}" wire:model.live="selectedPoolItemIds" class="w-4 h-4 rounded text-up-primary cursor-pointer" />
                            </td>
                            <td class="py-3 px-4 font-bold text-up-text">
                                <div>{{ $kItem->produk?->nama ?? '-' }}</div>
                                <div class="text-[11px] text-up-text-muted font-mono">{{ $kItem->produk?->kode }}</div>
                            </td>
                            <td class="py-3 px-4">
                                @if($kItem->supplier_id)
                                    <button type="button" wire:click="bukaProfilSupplier({{ $kItem->supplier_id }})" class="text-up-mint hover:underline font-bold cursor-pointer">
                                        {{ $kItem->supplier?->nama ?? '-' }}
                                    </button>
                                @else
                                    <span class="text-up-text-muted">-</span>
                                @endif
                            </td>
                            <td class="py-3 px-4 text-up-text-secondary">{{ $kItem->alasan ?: 'Cacat produk / klaim garansi' }}</td>
                            <td class="py-3 px-4 tabular-nums font-bold text-center text-up-text">{{ (int) $kItem->jumlah }}</td>
                            <td class="py-3 px-4 font-mono text-[11px] text-up-text-muted">{{ !empty($kItem->nomor_seri) ? implode(', ', $kItem->nomor_seri) : '-' }}</td>
                            <td class="py-3 px-4 tabular-nums font-bold text-up-red">Rp {{ number_format($kItem->subtotal, 0, ',', '.') }}</td>
                        </tr>
                    @empty
                        <tr><td colspan="7" class="py-8 text-center text-up-text-muted text-xs">Tidak ada item karantina.</td></tr>
                    @endforelse
                </x-ui.data-table>
            </div>
        </div>
    @endif

    @include('modules.wms.livewire.partials.retur.modals-retur')
    @include('modules.wms.livewire.partials.shared.modal-profil-supplier')
    @include('partials.riwayat-modal')
</div>
