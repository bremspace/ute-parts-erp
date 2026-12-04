<div class="ui-v2 space-y-5">
    {{-- Toolbar PO & Rekomendasi Procurement --}}
    <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3 p-4 rounded-2xl bg-up-bg-surface border border-up-border">
        <div class="space-y-0.5">
            <h3 class="text-sm sm:text-base font-bold text-up-text">Daftar Purchase Order (PO)</h3>
            <p class="text-xs text-up-text-secondary">Pengadaan barang ke supplier dengan tracking harga dan strategi reorder ABC.</p>
        </div>
        <div class="flex items-center gap-2 w-full sm:w-auto">
            <button
                type="button"
                wire:click="openProcurementModal"
                wire:loading.attr="disabled"
                class="flex-1 sm:flex-initial justify-center px-3.5 py-2 rounded-xl bg-purple-500/15 hover:bg-purple-500/25 text-purple-700 dark:text-purple-300 border border-purple-500/30 font-bold text-xs flex items-center gap-1.5 cursor-pointer min-h-[44px] sm:min-h-[40px] whitespace-nowrap"
            >
                <svg class="w-4 h-4 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="1.75" aria-hidden="true">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M9 19v-6a2 2 0 00-2-2H5a2 2 0 00-2 2v6a2 2 0 002 2h2a2 2 0 002-2zm0 0V9a2 2 0 012-2h2a2 2 0 012 2v10m-6 0a2 2 0 002 2h2a2 2 0 002-2m0 0V5a2 2 0 012-2h2a2 2 0 012 2v14a2 2 0 01-2 2h-2a2 2 0 01-2-2z" />
                </svg>
                <span>Rekomendasi PO</span>
            </button>
            <button
                type="button"
                wire:click="openPoModal"
                wire:loading.attr="disabled"
                class="flex-1 sm:flex-initial justify-center px-4 py-2 rounded-xl bg-up-primary hover:bg-up-primary-dark text-white font-bold text-xs cursor-pointer min-h-[44px] sm:min-h-[40px] whitespace-nowrap"
            >
                + Buat PO
            </button>
        </div>
    </div>

    {{-- PO List --}}
    <x-ui.data-table>
        <x-slot:thead>
            <tr>
                <th class="py-3 px-4">No. PO</th>
                <th class="py-3 px-4">Supplier</th>
                <th class="py-3 px-4">Gudang Tujuan</th>
                <th class="py-3 px-4">Metode</th>
                <th class="py-3 px-4">Total</th>
                <th class="py-3 px-4">Dibayar</th>
                <th class="py-3 px-4">Jatuh Tempo</th>
                <th class="py-3 px-4">Status</th>
                <th class="py-3 px-4">Aksi</th>
            </tr>
        </x-slot:thead>

        @forelse($poList as $po)
            <tr wire:key="po-row-{{ $po->id }}" class="hover:bg-up-bg-hover/60 transition-[background-color] duration-150 text-xs">
                <td class="py-3 px-4 font-mono font-bold text-up-text whitespace-nowrap">{{ $po->no_po }}</td>
                <td class="py-3 px-4 text-up-text">{{ $po->supplier?->nama }}</td>
                <td class="py-3 px-4 text-up-text-secondary">{{ $po->gudangTujuan?->nama }}</td>
                <td class="py-3 px-4">
                    <x-ui.badge variant="{{ $po->metode_bayar === 'kredit' ? 'amber' : 'mint' }}" size="xs">
                        {{ $po->metode_bayar }}
                    </x-ui.badge>
                </td>
                <td class="py-3 px-4 tabular-nums font-bold text-up-text whitespace-nowrap">Rp {{ number_format($po->total, 0, ',', '.') }}</td>
                <td class="py-3 px-4 tabular-nums text-up-mint whitespace-nowrap">Rp {{ number_format($po->total_dibayar, 0, ',', '.') }}</td>
                <td class="py-3 px-4 text-up-text-secondary tabular-nums whitespace-nowrap">
                    @if($po->metode_bayar === 'tunai')
                        <x-ui.badge variant="mint" size="xs" :dot="false">Tunai / COD</x-ui.badge>
                    @else
                        {{ $po->jatuh_tempo?->format('d/m/Y') ?? '-' }}
                    @endif
                </td>
                <td class="py-3 px-4"><x-ui.badge :status="str_replace('_', '-', $po->status)" /></td>
                <td class="py-3 px-4">
                    <div class="flex items-center gap-1.5 flex-wrap min-w-[160px]">
                        @if($po->status === 'usulan')
                            <button type="button" wire:click="konfirmasiUsulan({{ $po->id }})" class="min-h-[32px] px-2.5 py-1 rounded-lg bg-up-accent text-white font-bold text-[11px] cursor-pointer">Konfirmasi</button>
                        @elseif($po->status === 'draft')
                            <button type="button" wire:click="kirimPo({{ $po->id }})" class="min-h-[32px] px-2.5 py-1 rounded-lg bg-up-primary text-white font-bold text-[11px] cursor-pointer">Kirim</button>
                        @elseif($po->status === 'dikirim')
                            <button type="button" wire:click="terimaPo({{ $po->id }})" class="min-h-[32px] px-2.5 py-1 rounded-lg bg-up-mint text-ink-950 font-bold text-[11px] cursor-pointer">Terima (GRN)</button>
                        @endif

                        @if(in_array($po->status, ['draft', 'dikirim'], true))
                            <button
                                type="button"
                                wire:click="batalkanPo({{ $po->id }}, 'Dibatalkan langsung dari daftar PO')"
                                wire:confirm="Yakin ingin membatalkan Purchase Order {{ $po->no_po }}?"
                                class="min-h-[32px] px-2.5 py-1 rounded-lg bg-up-red/10 hover:bg-up-red/20 text-up-red border border-up-red/20 font-bold text-[11px] cursor-pointer"
                            >
                                Batal
                            </button>
                        @endif

                        <button type="button" wire:click="bukaDetailPo({{ $po->id }})" class="min-h-[32px] px-2.5 py-1 rounded-lg bg-up-bg-muted hover:bg-up-bg-hover border border-up-border text-up-text font-semibold text-[11px] cursor-pointer">Detail</button>

                        <a href="{{ route('wms.po.print', $po->id) }}" target="_blank" class="min-h-[32px] px-2.5 py-1 rounded-lg bg-up-bg-muted hover:bg-up-bg-hover border border-up-border text-up-text-secondary font-semibold text-[11px] inline-flex items-center" title="Cetak Surat PO">
                            Cetak
                        </a>

                        @if($po->status === 'dibatalkan')
                            <a href="{{ route('wms.po.print-penolakan', $po->id) }}" target="_blank" class="min-h-[32px] px-2.5 py-1 rounded-lg bg-up-red/10 border border-up-red/20 text-up-red font-semibold text-[11px] inline-flex items-center" title="Berita Acara Penolakan">
                                BA Tolak
                            </a>
                        @endif

                        @if($po->supplier?->telepon)
                            <a href="{{ $po->status === 'dibatalkan' ? $po->generateWaPenolakanUrl() : $po->generateWaPesananUrl() }}" target="_blank" class="min-h-[32px] px-2.5 py-1 rounded-lg bg-up-mint/15 border border-up-mint/25 text-up-mint font-semibold text-[11px] inline-flex items-center" title="Kirim via WhatsApp">
                                WA
                            </a>
                        @endif

                        @if($po->status === 'diterima' && $po->sisa > 0)
                            @if(auth()->user()?->hasRole('super-admin') || auth()->user()?->can('utang.manage') || auth()->user()?->can('akunting.create') || auth()->user()?->hasRole('akuntan') || auth()->user()?->hasRole('keuangan'))
                                <button type="button" wire:click="bukaBayarPo({{ $po->id }})" class="min-h-[32px] px-2.5 py-1 rounded-lg bg-up-accent text-white font-bold text-[11px] cursor-pointer">Bayar</button>
                            @endif
                        @endif

                        @can('lihat-audit-log')
                            <button type="button" wire:click="bukaRiwayat('po', {{ $po->id }})" class="min-h-[32px] px-2.5 py-1 rounded-lg bg-up-bg-muted hover:bg-up-bg-hover border border-up-border text-up-text-secondary font-semibold text-[11px] cursor-pointer">Riwayat</button>
                        @endcan
                    </div>
                </td>
            </tr>
        @empty
            <tr>
                <td colspan="9" class="py-12 text-center">
                    <x-ui.empty-state title="Belum Ada Purchase Order" description="Klik '+ Buat PO' untuk membuat pesanan pembelian baru." />
                </td>
            </tr>
        @endforelse

        <x-slot:mobileCards>
            <div class="space-y-2.5 p-3">
                @forelse($poList as $po)
                    <div wire:key="po-mob-{{ $po->id }}" class="rounded-xl bg-up-bg-muted border border-up-border p-3.5 space-y-2.5">
                        <div class="flex items-start justify-between gap-2">
                            <div>
                                <button type="button" wire:click="bukaDetailPo({{ $po->id }})" class="font-mono font-bold text-sm text-up-text hover:text-up-primary text-left cursor-pointer">
                                    {{ $po->no_po }}
                                </button>
                                <p class="text-[11px] text-up-text-muted mt-0.5">{{ $po->supplier?->nama ?? '-' }} · {{ $po->gudangTujuan?->nama ?? '-' }}</p>
                            </div>
                            <x-ui.badge :status="str_replace('_', '-', $po->status)" />
                        </div>

                        <div class="grid grid-cols-2 gap-2 pt-2 border-t border-up-border text-xs tabular-nums">
                            <div>
                                <span class="text-[11px] text-up-text-muted block">Total PO ({{ $po->metode_bayar }})</span>
                                <span class="font-bold text-up-text">Rp {{ number_format($po->total, 0, ',', '.') }}</span>
                            </div>
                            <div class="text-right">
                                <span class="text-[11px] text-up-text-muted block">Dibayar</span>
                                <span class="font-bold text-up-mint">Rp {{ number_format($po->total_dibayar, 0, ',', '.') }}</span>
                            </div>
                        </div>

                        <div class="flex flex-wrap items-center gap-2 pt-1">
                            <button type="button" wire:click="bukaDetailPo({{ $po->id }})" class="flex-1 min-h-[44px] rounded-xl bg-up-bg-surface border border-up-border text-up-text text-xs font-semibold cursor-pointer">
                                Detail
                            </button>
                            @if($po->status === 'draft')
                                <button type="button" wire:click="kirimPo({{ $po->id }})" class="flex-1 min-h-[44px] rounded-xl bg-up-primary text-white text-xs font-bold cursor-pointer">Kirim PO</button>
                            @elseif($po->status === 'dikirim')
                                <button type="button" wire:click="terimaPo({{ $po->id }})" class="flex-1 min-h-[44px] rounded-xl bg-up-mint text-ink-950 text-xs font-bold cursor-pointer">Terima (GRN)</button>
                            @endif
                        </div>
                    </div>
                @empty
                    <x-ui.empty-state title="Belum Ada Purchase Order" description="Belum ada PO terdaftar." />
                @endforelse
            </div>
        </x-slot:mobileCards>
    </x-ui.data-table>

    @if($poList->hasPages())
        <div>{{ $poList->links() }}</div>
    @endif

    {{-- Supplier Terdaftar --}}
    <section class="rounded-2xl bg-up-bg-surface border border-up-border p-4 sm:p-5 space-y-3">
        <div>
            <h3 class="text-sm sm:text-base font-bold text-up-text">Supplier Terdaftar</h3>
            <p class="text-xs text-up-text-secondary">Pembelian dikelola via Purchase Order (PO)</p>
        </div>

        <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-3">
            @forelse($suppliers as $sp)
                <div wire:key="sp-card-{{ $sp->id }}" class="p-3.5 rounded-xl bg-up-bg-muted border border-up-border flex items-start justify-between gap-2">
                    <div class="space-y-1 min-w-0">
                        @if($sp->logo_url)
                            <img src="{{ $sp->logo_url }}" alt="Logo {{ $sp->nama }}" class="h-9 w-9 object-contain rounded-lg bg-white/5 border border-white/10" />
                        @endif
                        <div class="flex items-center gap-1.5 flex-wrap">
                            <button type="button" wire:click="bukaProfilSupplier({{ $sp->id }})" class="text-xs font-bold text-up-text hover:text-up-primary hover:underline text-left cursor-pointer truncate">
                                {{ $sp->nama }}
                            </button>
                            @if(! $sp->is_active)
                                <x-ui.badge variant="danger" size="xs" :dot="false">Nonaktif</x-ui.badge>
                            @endif
                        </div>
                        <p class="text-[11px] text-up-text-muted">{{ $sp->telepon ?? '-' }} · termin {{ $sp->termin_hari }} hari</p>
                        @if($sp->kontak)
                            <p class="text-[11px] text-up-text-secondary">PIC: {{ $sp->kontak }}</p>
                        @endif
                        <p class="text-[11px] text-up-text-muted tabular-nums">
                            Deposit Retur: <strong class="text-up-mint">Rp {{ number_format($sp->saldo_deposit ?? 0, 0, ',', '.') }}</strong>
                        </p>
                    </div>
                    <div class="flex items-center gap-1 shrink-0">
                        <button type="button" wire:click="bukaProfilSupplier({{ $sp->id }})" class="min-h-[36px] px-2.5 rounded-lg bg-up-bg-surface border border-up-border text-up-text-secondary hover:text-up-text text-[11px] font-semibold cursor-pointer">
                            Profil
                        </button>
                        @can('wms.create')
                            <button type="button" wire:click="bukaEditSupplier({{ $sp->id }})" class="min-h-[36px] px-2.5 rounded-lg bg-up-bg-surface border border-up-border text-up-text-secondary hover:text-up-text text-[11px] font-semibold cursor-pointer">
                                Edit
                            </button>
                        @endcan
                        @if(isSuperAdminOrOwner() || auth()->user()?->hasRole('finance'))
                            <button
                                type="button"
                                wire:click="hapusSupplier({{ $sp->id }})"
                                wire:confirm="Yakin ingin menghapus supplier '{{ $sp->nama }}'? Jika memiliki riwayat PO, status akan dinonaktifkan."
                                class="min-h-[36px] px-2.5 rounded-lg bg-up-red/10 hover:bg-up-red/20 text-up-red border border-up-red/25 text-[11px] font-semibold cursor-pointer"
                            >
                                Hapus
                            </button>
                        @endif
                    </div>
                </div>
            @empty
                <p class="text-xs text-up-text-muted col-span-full py-4 text-center">Belum ada supplier terdaftar.</p>
            @endforelse
        </div>
    </section>

    @include('modules.wms.livewire.partials.po.modals-po')
    @include('modules.wms.livewire.partials.shared.modal-profil-supplier')
    @include('partials.riwayat-modal')
</div>
