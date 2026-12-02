<div class="ui-v2 space-y-5">
    {{-- Stepper Alur Progres Penerimaan Barang & Filter --}}
    <div class="p-4 rounded-2xl bg-up-bg-surface border border-up-border space-y-3">
        <div class="flex flex-wrap items-center justify-between gap-2">
            <div class="flex items-center gap-2">
                <span class="text-sm font-bold text-up-text">Alur Progres Penerimaan (GRN)</span>
                <span class="text-[11px] px-2 py-0.5 rounded-full bg-up-primary/10 text-up-primary font-mono font-semibold">Step-by-Step</span>
            </div>
            <span class="text-[11px] text-up-text-secondary">PO Dikirim → Input Fisik &amp; QC → Approval → Stok Masuk &amp; Jurnal AP</span>
        </div>

        <div class="grid grid-cols-2 sm:grid-cols-4 gap-2">
            <button
                type="button"
                @click="document.getElementById('section-po-siap-terima')?.scrollIntoView({ behavior: 'smooth' })"
                class="min-h-[68px] p-3 rounded-xl border text-left cursor-pointer {{ $countPoSiapTerima > 0 ? 'bg-up-amber/10 border-up-amber/40' : 'bg-up-bg-muted border-up-border' }}"
            >
                <div class="flex items-center justify-between mb-1">
                    <span class="text-[11px] font-bold text-up-text-muted uppercase">Step 1</span>
                    <x-ui.badge variant="{{ $countPoSiapTerima > 0 ? 'amber' : 'neutral' }}" size="xs" :dot="false">{{ $countPoSiapTerima }}</x-ui.badge>
                </div>
                <div class="text-xs font-bold text-up-text">PO Siap Terima</div>
            </button>

            <button
                type="button"
                wire:click="$set('filterStatus', 'draft')"
                class="min-h-[68px] p-3 rounded-xl border text-left cursor-pointer {{ $filterStatus === 'draft' ? 'bg-up-primary/15 border-up-primary' : 'bg-up-bg-muted border-up-border' }}"
            >
                <div class="flex items-center justify-between mb-1">
                    <span class="text-[11px] font-bold text-up-text-muted uppercase">Step 2</span>
                    <x-ui.badge variant="{{ $countDraft > 0 ? 'amber' : 'neutral' }}" size="xs" :dot="false">{{ $countDraft }}</x-ui.badge>
                </div>
                <div class="text-xs font-bold text-up-text">Menunggu Approval</div>
            </button>

            <button
                type="button"
                wire:click="$set('filterStatus', 'terima')"
                class="min-h-[68px] p-3 rounded-xl border text-left cursor-pointer {{ $filterStatus === 'terima' ? 'bg-up-mint/15 border-up-mint' : 'bg-up-bg-muted border-up-border' }}"
            >
                <div class="flex items-center justify-between mb-1">
                    <span class="text-[11px] font-bold text-up-text-muted uppercase">Step 3</span>
                    <x-ui.badge variant="mint" size="xs" :dot="false">{{ $countTerima }}</x-ui.badge>
                </div>
                <div class="text-xs font-bold text-up-text">Diterima</div>
            </button>

            <button
                type="button"
                wire:click="$set('filterStatus', 'ditolak')"
                class="min-h-[68px] p-3 rounded-xl border text-left cursor-pointer {{ $filterStatus === 'ditolak' ? 'bg-up-red/15 border-up-red' : 'bg-up-bg-muted border-up-border' }}"
            >
                <div class="flex items-center justify-between mb-1">
                    <span class="text-[11px] font-bold text-up-text-muted uppercase">Kendala</span>
                    <x-ui.badge variant="{{ $countDitolak > 0 ? 'danger' : 'neutral' }}" size="xs" :dot="false">{{ $countDitolak }}</x-ui.badge>
                </div>
                <div class="text-xs font-bold text-up-text">GRN Ditolak</div>
            </button>
        </div>

        <div class="flex items-center justify-between gap-2 pt-2 border-t border-up-border flex-wrap">
            <div class="flex items-center gap-1.5 overflow-x-auto flex-nowrap sm:flex-wrap">
                @foreach([
                    'all' => 'Semua (' . $countTotal . ')',
                    'draft' => 'Menunggu Approval (' . $countDraft . ')',
                    'terima' => 'Diterima (' . $countTerima . ')',
                    'ditolak' => 'Ditolak (' . $countDitolak . ')',
                ] as $stVal => $stLbl)
                    <button
                        type="button"
                        wire:click="$set('filterStatus', '{{ $stVal }}')"
                        class="min-h-[38px] px-3 py-1.5 rounded-xl text-xs font-bold whitespace-nowrap cursor-pointer {{ $filterStatus === $stVal ? 'bg-up-primary text-white' : 'bg-up-bg-muted text-up-text-secondary hover:text-up-text border border-up-border' }}"
                    >
                        {{ $stLbl }}
                    </button>
                @endforeach
            </div>
            @if($filterStatus !== 'all')
                <button type="button" wire:click="$set('filterStatus', 'all')" class="text-xs text-up-text-secondary hover:text-up-text underline cursor-pointer">
                    Reset Filter
                </button>
            @endif
        </div>
    </div>

    {{-- Section PO Siap Diterima --}}
    <section id="section-po-siap-terima" class="rounded-2xl bg-up-bg-surface border border-up-border p-4 space-y-3">
        <div>
            <div class="flex items-center gap-2">
                <h3 class="text-sm font-bold text-up-text">PO Siap Diterima</h3>
                <x-ui.badge variant="amber" size="xs">{{ $countPoSiapTerima }} PO</x-ui.badge>
            </div>
            <p class="text-[11px] text-up-text-secondary mt-0.5">PO berstatus dikirim. Input penerimaan fisik agar stok &amp; jurnal AP tercatat.</p>
        </div>

        <x-ui.data-table>
            <x-slot:thead>
                <tr>
                    <th class="py-3 px-4">No. PO</th>
                    <th class="py-3 px-4">Supplier</th>
                    <th class="py-3 px-4">Gudang Tujuan</th>
                    <th class="py-3 px-4">Total</th>
                    <th class="py-3 px-4">Aksi</th>
                </tr>
            </x-slot:thead>

            @forelse($poList as $po)
                <tr wire:key="grn-po-{{ $po->id }}" class="hover:bg-up-bg-hover/60 text-xs">
                    <td class="py-3 px-4 font-mono font-bold text-up-text whitespace-nowrap">{{ $po->no_po }}</td>
                    <td class="py-3 px-4">
                        <div class="font-medium text-up-text">{{ $po->supplier?->nama ?? '-' }}</div>
                        @if($po->supplier?->telepon)
                            <div class="text-[11px] text-up-text-muted font-mono">{{ $po->supplier->telepon }}</div>
                        @endif
                    </td>
                    <td class="py-3 px-4 text-up-text-secondary">{{ $po->gudangTujuan?->nama ?? '-' }}</td>
                    <td class="py-3 px-4 tabular-nums font-bold text-up-text whitespace-nowrap">Rp {{ number_format($po->total, 0, ',', '.') }}</td>
                    <td class="py-3 px-4">
                        <div class="flex items-center gap-1.5 flex-wrap">
                            <button type="button" wire:click="openGrnModal({{ $po->id }})" class="min-h-[34px] px-3 py-1 rounded-lg bg-up-accent text-white font-bold text-xs cursor-pointer">
                                Input GRN
                            </button>
                            <button type="button" wire:click="bukaKonfirmasiTolakPo({{ $po->id }})" class="min-h-[34px] px-3 py-1 rounded-lg bg-up-red/15 text-up-red border border-up-red/30 font-bold text-xs cursor-pointer">
                                Tolak PO
                            </button>
                            <a href="{{ route('wms.po.print', $po->id) }}" target="_blank" class="min-h-[34px] px-2.5 py-1 rounded-lg bg-up-bg-muted border border-up-border text-up-text-secondary text-xs font-semibold inline-flex items-center">
                                Cetak
                            </a>
                            @if($po->supplier?->telepon)
                                <a href="{{ $po->generateWaPesananUrl() }}" target="_blank" class="min-h-[34px] px-2.5 py-1 rounded-lg bg-up-mint/15 border border-up-mint/25 text-up-mint text-xs font-semibold inline-flex items-center">
                                    WA
                                </a>
                            @endif
                        </div>
                    </td>
                </tr>
            @empty
                <tr>
                    <td colspan="5" class="py-8 text-center">
                        <x-ui.empty-state title="Tidak Ada PO Menunggu Penerimaan" description="Belum ada pengiriman fisik yang tiba di gudang." />
                    </td>
                </tr>
            @endforelse

            <x-slot:mobileCards>
                <div class="space-y-2.5 p-2">
                    @forelse($poList as $po)
                        <div wire:key="grn-po-mob-{{ $po->id }}" class="rounded-xl bg-up-bg-muted border border-up-border p-3.5 space-y-2.5">
                            <div class="flex items-start justify-between gap-2">
                                <div>
                                    <span class="font-mono font-bold text-sm text-up-text">{{ $po->no_po }}</span>
                                    <p class="text-[11px] text-up-text-muted">{{ $po->supplier?->nama ?? '-' }} · {{ $po->gudangTujuan?->nama ?? '-' }}</p>
                                </div>
                                <span class="font-bold text-xs tabular-nums text-up-text">Rp {{ number_format($po->total, 0, ',', '.') }}</span>
                            </div>
                            <div class="flex items-center gap-2">
                                <button type="button" wire:click="openGrnModal({{ $po->id }})" class="flex-1 min-h-[44px] rounded-xl bg-up-accent text-white font-bold text-xs cursor-pointer">
                                    Input GRN
                                </button>
                                <button type="button" wire:click="bukaKonfirmasiTolakPo({{ $po->id }})" class="min-h-[44px] px-4 rounded-xl bg-up-red/15 text-up-red border border-up-red/30 font-bold text-xs cursor-pointer">
                                    Tolak PO
                                </button>
                            </div>
                        </div>
                    @empty
                        <x-ui.empty-state title="Tidak Ada PO Menunggu Penerimaan" description="Semua PO telah diproses." />
                    @endforelse
                </div>
            </x-slot:mobileCards>
        </x-ui.data-table>
    </section>

    {{-- Section Daftar Dokumen GRN --}}
    <section class="space-y-3">
        <div class="flex items-center gap-2">
            <h3 class="text-sm font-bold text-up-text">Daftar Dokumen GRN</h3>
            <span class="text-xs text-up-text-muted">({{ $filterStatus === 'all' ? 'Semua Status' : strtoupper($filterStatus) }})</span>
        </div>

        <x-ui.data-table>
            <x-slot:thead>
                <tr>
                    <th class="py-3 px-4">No. GRN</th>
                    <th class="py-3 px-4">PO</th>
                    <th class="py-3 px-4">Supplier</th>
                    <th class="py-3 px-4">Gudang</th>
                    <th class="py-3 px-4">Total HPP</th>
                    <th class="py-3 px-4">Status</th>
                    <th class="py-3 px-4">Aksi</th>
                </tr>
            </x-slot:thead>

            @forelse($grnList as $grn)
                <tr wire:key="grn-row-{{ $grn->id }}" class="hover:bg-up-bg-hover/60 text-xs">
                    <td class="py-3 px-4 font-mono font-bold text-up-text whitespace-nowrap">{{ $grn->no_grn }}</td>
                    <td class="py-3 px-4 text-up-text-secondary font-mono">{{ $grn->purchaseOrder?->no_po }}</td>
                    <td class="py-3 px-4 text-up-text-secondary">{{ $grn->purchaseOrder?->supplier?->nama ?? '-' }}</td>
                    <td class="py-3 px-4 text-up-text-secondary">{{ $grn->gudang?->nama ?? '-' }}</td>
                    <td class="py-3 px-4 tabular-nums font-bold text-up-text whitespace-nowrap">Rp {{ number_format((float) $grn->total_hpp, 0, ',', '.') }}</td>
                    <td class="py-3 px-4">
                        <x-ui.badge variant="{{ $grn->status === 'terima' ? 'mint' : ($grn->status === 'draft' ? 'amber' : ($grn->status === 'ditolak' ? 'danger' : 'neutral')) }}" size="xs">
                            {{ $grn->status === 'draft' ? 'Menunggu Approval' : ($grn->status === 'terima' ? 'Diterima' : ucfirst($grn->status)) }}
                        </x-ui.badge>
                    </td>
                    <td class="py-3 px-4">
                        <div class="flex gap-1.5 flex-wrap">
                            @if($grn->status === 'draft')
                                @can('approve-workflow')
                                    <button type="button" wire:click="bukaKonfirmasiSetuju({{ $grn->id }})" class="min-h-[34px] px-2.5 py-1 rounded-lg bg-up-mint text-ink-950 font-bold text-[11px] cursor-pointer">Setujui</button>
                                    <button type="button" wire:click="bukaKonfirmasiTolak({{ $grn->id }})" class="min-h-[34px] px-2.5 py-1 rounded-lg bg-up-red/15 text-up-red border border-up-red/30 font-bold text-[11px] cursor-pointer">Tolak</button>
                                @endcan
                            @endif
                            <button type="button" wire:click="bukaDetailGrn({{ $grn->id }})" class="min-h-[34px] px-2.5 py-1 rounded-lg bg-up-bg-muted border border-up-border text-up-text font-semibold text-[11px] cursor-pointer">Detail</button>
                            <a href="{{ route('wms.grn.print', $grn->id) }}" target="_blank" class="min-h-[34px] px-2.5 py-1 rounded-lg bg-up-primary/15 border border-up-primary/30 text-up-primary font-bold text-[11px] inline-flex items-center">Cetak</a>
                            <button type="button" wire:click="bukaRiwayat('grn', {{ $grn->id }})" class="min-h-[34px] px-2.5 py-1 rounded-lg bg-up-bg-muted border border-up-border text-up-text-secondary font-semibold text-[11px] cursor-pointer">Riwayat</button>
                        </div>
                    </td>
                </tr>
            @empty
                <tr>
                    <td colspan="7" class="py-8 text-center">
                        <x-ui.empty-state title="Belum Ada Dokumen GRN" description="Belum ada bukti penerimaan barang tercatat." />
                    </td>
                </tr>
            @endforelse

            <x-slot:mobileCards>
                <div class="space-y-2.5 p-3">
                    @forelse($grnList as $grn)
                        <div wire:key="grn-mob-{{ $grn->id }}" class="rounded-xl bg-up-bg-muted border border-up-border p-3.5 space-y-2.5">
                            <div class="flex items-start justify-between gap-2">
                                <div>
                                    <span class="font-mono font-bold text-sm text-up-text">{{ $grn->no_grn }}</span>
                                    <p class="text-[11px] text-up-text-muted">{{ $grn->purchaseOrder?->no_po }} · {{ $grn->purchaseOrder?->supplier?->nama ?? '-' }}</p>
                                </div>
                                <x-ui.badge variant="{{ $grn->status === 'terima' ? 'mint' : ($grn->status === 'draft' ? 'amber' : 'danger') }}" size="xs">
                                    {{ $grn->status === 'draft' ? 'Menunggu Approval' : ucfirst($grn->status) }}
                                </x-ui.badge>
                            </div>

                            <div class="flex items-center justify-between text-xs pt-2 border-t border-up-border">
                                <span class="text-up-text-muted">{{ $grn->gudang?->nama ?? '-' }}</span>
                                <span class="font-bold tabular-nums text-up-text">Rp {{ number_format((float) $grn->total_hpp, 0, ',', '.') }}</span>
                            </div>

                            <div class="flex flex-wrap items-center gap-2 pt-1">
                                <button type="button" wire:click="bukaDetailGrn({{ $grn->id }})" class="flex-1 min-h-[44px] rounded-xl bg-up-bg-surface border border-up-border text-up-text font-semibold text-xs cursor-pointer">
                                    Detail
                                </button>
                                @if($grn->status === 'draft')
                                    @can('approve-workflow')
                                        <button type="button" wire:click="bukaKonfirmasiSetuju({{ $grn->id }})" class="flex-1 min-h-[44px] rounded-xl bg-up-mint text-ink-950 font-bold text-xs cursor-pointer">
                                            Setujui
                                        </button>
                                    @endcan
                                @endif
                            </div>
                        </div>
                    @empty
                        <x-ui.empty-state title="Belum Ada Dokumen GRN" description="Belum ada GRN tercatat." />
                    @endforelse
                </div>
            </x-slot:mobileCards>
        </x-ui.data-table>

        @if($grnList->hasPages())
            <div>{{ $grnList->links() }}</div>
        @endif
    </section>

    @include('modules.wms.livewire.partials.grn.modals-grn')
    @include('partials.riwayat-modal')
</div>
