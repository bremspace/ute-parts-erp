@if($showSupplierProfileModal && $supplierProfil)
    <x-ui.modal wire:model.live="showSupplierProfileModal" title="{{ $supplierProfil->nama }}" subtitle="PIC: {{ $supplierProfil->kontak ?: '-' }} · Telp: {{ $supplierProfil->telepon ?: '-' }} · Termin: {{ $supplierProfil->termin_hari }} hari" maxWidth="3xl">
        <div class="space-y-4">
            <div class="flex items-center justify-between gap-2">
                <x-ui.badge variant="{{ $supplierProfil->is_active ? 'mint' : 'danger' }}" size="xs">
                    {{ $supplierProfil->is_active ? 'Aktif' : 'Nonaktif' }}
                </x-ui.badge>
            </div>

            <div class="grid grid-cols-2 sm:grid-cols-4 gap-2.5 text-xs tabular-nums">
                <div class="p-3 rounded-xl bg-up-bg-muted border border-up-border">
                    <span class="text-up-text-muted block text-[11px]">Saldo Deposit Retur</span>
                    <span class="font-bold text-sm text-up-mint">Rp {{ number_format($supplierProfil->saldo_deposit, 0, ',', '.') }}</span>
                </div>
                <div class="p-3 rounded-xl bg-up-bg-muted border border-up-border">
                    <span class="text-up-text-muted block text-[11px]">Total Transaksi PO</span>
                    <span class="font-bold text-sm text-up-text">{{ $supplierProfil->purchaseOrders->count() }} Dokumen</span>
                </div>
                <div class="p-3 rounded-xl bg-up-bg-muted border border-up-border">
                    <span class="text-up-text-muted block text-[11px]">Total Retur Barang</span>
                    <span class="font-bold text-sm text-up-red">{{ $supplierProfil->returnPembelians->count() }} Retur</span>
                </div>
                <div class="p-3 rounded-xl bg-up-bg-muted border border-up-border">
                    <span class="text-up-text-muted block text-[11px]">Katalog Produk</span>
                    <span class="font-bold text-sm text-up-text-secondary">{{ $supplierProfil->produks->count() }} Produk</span>
                </div>
            </div>

            {{-- Tabs Navigation --}}
            <div class="flex items-center gap-1.5 border-b border-up-border pb-2 overflow-x-auto flex-nowrap">
                @foreach([
                    'profil' => 'Profil & Rekening',
                    'saldo' => 'Saldo Deposit (' . $supplierProfil->saldoMutasi->count() . ')',
                    'retur' => 'Retur (' . $supplierProfil->returnPembelians->count() . ')',
                    'po' => 'Pembelian PO (' . $supplierProfil->purchaseOrders->count() . ')',
                ] as $tabKey => $tabLbl)
                    <button
                        type="button"
                        wire:click="$set('supplierProfileTab', '{{ $tabKey }}')"
                        class="min-h-[38px] px-3.5 py-1.5 rounded-xl text-xs font-bold whitespace-nowrap cursor-pointer {{ $supplierProfileTab === $tabKey ? 'bg-up-primary text-white' : 'text-up-text-secondary hover:text-up-text hover:bg-up-bg-hover' }}"
                    >
                        {{ $tabLbl }}
                    </button>
                @endforeach
            </div>

            <div class="space-y-3 text-xs max-h-[45vh] overflow-y-auto pr-1">
                @if($supplierProfileTab === 'profil')
                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                        <div class="p-3.5 rounded-xl bg-up-bg-muted border border-up-border space-y-2">
                            <h4 class="font-bold text-xs uppercase text-up-text-secondary">Informasi Kontak &amp; Operasional</h4>
                            <div class="space-y-1.5">
                                <div><span class="text-up-text-muted text-[11px] block">Alamat</span><span class="text-up-text">{{ $supplierProfil->alamat ?: '-' }}</span></div>
                                <div><span class="text-up-text-muted text-[11px] block">Email</span><span class="text-up-text">{{ $supplierProfil->email ?: '-' }}</span></div>
                                <div><span class="text-up-text-muted text-[11px] block">Termin</span><span class="text-up-text font-bold">{{ $supplierProfil->termin_hari }} Hari</span></div>
                                <div>
                                    <span class="text-up-text-muted text-[11px] block">Kebijakan Retur</span>
                                    <span class="text-up-mint font-semibold">
                                        @if($supplierProfil->kebijakan_retur === 'harga_pasar') Harga Pasar Terkini
                                        @elseif($supplierProfil->kebijakan_retur === 'tukar_unit') Tukar Unit Fisik Baru
                                        @else Sesuai Faktur Asli PO @endif
                                    </span>
                                </div>
                            </div>
                        </div>

                        <div class="p-3.5 rounded-xl bg-up-bg-muted border border-up-border space-y-2">
                            <h4 class="font-bold text-xs uppercase text-up-text-secondary">Rekening Bank</h4>
                            <div class="space-y-1.5">
                                <div><span class="text-up-text-muted text-[11px] block">Bank</span><span class="text-up-text font-bold">{{ $supplierProfil->bank_nama ?: 'Belum diatur' }}</span></div>
                                <div><span class="text-up-text-muted text-[11px] block">No. Rekening</span><span class="font-mono text-up-mint font-bold">{{ $supplierProfil->nomor_rekening ?: '-' }}</span></div>
                                <div><span class="text-up-text-muted text-[11px] block">Atas Nama</span><span class="text-up-text">{{ $supplierProfil->nama_rekening ?: '-' }}</span></div>
                                <div><span class="text-up-text-muted text-[11px] block">Catatan</span><span class="text-up-text-secondary">{{ $supplierProfil->catatan ?: '-' }}</span></div>
                            </div>
                        </div>
                    </div>
                @elseif($supplierProfileTab === 'saldo')
                    <div class="rounded-xl border border-up-border divide-y divide-up-border overflow-hidden">
                        @forelse($supplierProfil->saldoMutasi as $m)
                            <div class="p-3 flex items-center justify-between gap-3 bg-up-bg-surface">
                                <div>
                                    <span class="font-bold text-up-text block">{{ $m->keterangan }}</span>
                                    <span class="text-[11px] text-up-text-muted">{{ $m->created_at?->format('d/m/Y H:i') }} · {{ $m->user?->name ?? 'Sistem' }}</span>
                                </div>
                                <div class="text-right tabular-nums">
                                    <span class="font-bold block {{ $m->jenis === 'masuk' ? 'text-up-mint' : 'text-up-red' }}">
                                        {{ $m->jenis === 'masuk' ? '+' : '-' }} Rp {{ number_format($m->jumlah, 0, ',', '.') }}
                                    </span>
                                    <span class="text-[11px] text-up-text-muted">Saldo: Rp {{ number_format($m->saldo_setelah, 0, ',', '.') }}</span>
                                </div>
                            </div>
                        @empty
                            <div class="p-6 text-center text-up-text-muted">Belum ada mutasi saldo deposit.</div>
                        @endforelse
                    </div>
                @elseif($supplierProfileTab === 'retur')
                    <div class="rounded-xl border border-up-border divide-y divide-up-border overflow-hidden">
                        @forelse($supplierProfil->returnPembelians as $r)
                            <div class="p-3 flex items-center justify-between gap-3 bg-up-bg-surface">
                                <div>
                                    <span class="font-mono font-bold text-up-text block">{{ $r->no_return }}</span>
                                    <span class="text-[11px] text-up-text-muted">{{ $r->tanggal?->format('d/m/Y') }} · {{ strtoupper($r->metode_pengembalian) }}</span>
                                </div>
                                <div class="text-right">
                                    <span class="font-bold text-up-red tabular-nums block">Rp {{ number_format($r->jumlah, 0, ',', '.') }}</span>
                                    <x-ui.badge :status="str_replace('_', '-', $r->status)" size="xs" />
                                </div>
                            </div>
                        @empty
                            <div class="p-6 text-center text-up-text-muted">Belum ada transaksi retur.</div>
                        @endforelse
                    </div>
                @elseif($supplierProfileTab === 'po')
                    <div class="rounded-xl border border-up-border divide-y divide-up-border overflow-hidden">
                        @forelse($supplierProfil->purchaseOrders as $p)
                            <div class="p-3 flex items-center justify-between gap-3 bg-up-bg-surface">
                                <div>
                                    <span class="font-mono font-bold text-up-text block">{{ $p->no_po }}</span>
                                    <span class="text-[11px] text-up-text-muted">{{ $p->created_at?->format('d/m/Y') }} · {{ strtoupper($p->status) }}</span>
                                </div>
                                <div class="text-right tabular-nums">
                                    <span class="font-bold text-up-text block">Rp {{ number_format($p->total, 0, ',', '.') }}</span>
                                    <span class="text-[11px] text-up-text-muted">Dibayar: Rp {{ number_format($p->total_dibayar, 0, ',', '.') }}</span>
                                </div>
                            </div>
                        @empty
                            <div class="p-6 text-center text-up-text-muted">Belum ada transaksi Purchase Order.</div>
                        @endforelse
                    </div>
                @endif
            </div>
        </div>

        <x-slot:footer>
            <button type="button" wire:click="tutupProfilSupplier" class="min-h-[44px] px-5 py-2 rounded-xl bg-up-bg-muted border border-up-border text-up-text font-bold text-xs cursor-pointer">
                Tutup
            </button>
        </x-slot:footer>
    </x-ui.modal>
@endif
