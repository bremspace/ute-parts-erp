<div>
    <!-- TAB 4: PO & SUPPLIER [T-10] -->
        <div class="space-y-5">
            <!-- Action Toolbar PO & WMS Procurement -->
            <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3 p-3.5 sm:p-4 rounded-2xl bg-white/[0.02] border border-white/5">
                <div class="space-y-0.5">
                    <h3 class="text-sm font-bold text-white tracking-wide">Daftar Purchase Order (PO)</h3>
                    <p class="text-xs text-ink-400">Pengadaan barang ke supplier dengan tracking harga otomatis &amp; strategi reorder ABC</p>
                </div>
                <div class="flex items-center gap-2 w-full sm:w-auto">
                    <button
                        type="button"
                        wire:click="openProcurementModal"
                        wire:loading.attr="disabled"
                        class="flex-1 sm:flex-initial justify-center px-3 sm:px-3.5 py-2.5 rounded-xl bg-purple-500/15 hover:bg-purple-500/25 text-purple-300 border border-purple-500/30 font-bold text-xs flex items-center gap-1.5 cursor-pointer transition active:scale-[0.97] min-h-[44px] whitespace-nowrap"
                        title="Rekomendasi Pengadaan Berdasarkan Stok & Demand"
                    >
                        <span>📊</span>
                        <span class="inline">Rekomendasi PO</span>
                    </button>
                    <button
                        type="button"
                        wire:click="openPoModal"
                        wire:loading.attr="disabled"
                        class="flex-1 sm:flex-initial justify-center px-3.5 sm:px-4 py-2.5 rounded-xl bg-up-primary hover:bg-up-primary-dark text-white font-bold text-xs shadow-md shadow-up-primary/25 cursor-pointer transition active:scale-[0.97] min-h-[44px] whitespace-nowrap"
                    >
                        + Buat PO
                    </button>
                </div>
            </div>

            <!-- PO List -->
            <x-prism.data-table :headers="['No. PO', 'Supplier', 'Gudang Tujuan', 'Metode', 'Total', 'Dibayar', 'Jatuh Tempo', 'Status', 'Aksi']">
                @forelse($poList as $po)
                    <tr class="hover:bg-white/[0.02] transition-colors text-xs">
                        <td class="py-3.5 px-4 font-mono font-bold text-white">{{ $po->no_po }}</td>
                        <td class="py-3.5 px-4 text-ink-200">{{ $po->supplier?->nama }}</td>
                        <td class="py-3.5 px-4 text-ink-300">{{ $po->gudangTujuan?->nama }}</td>
                        <td class="py-3.5 px-4">
                            <span class="px-2 py-0.5 rounded-full text-[10px] font-bold {{ $po->metode_bayar === 'kredit' ? 'bg-up-amber/10 text-up-amber' : 'bg-up-mint/10 text-up-mint' }}">
                                {{ $po->metode_bayar }}
                            </span>
                        </td>
                        <td class="py-3.5 px-4 tabular-nums font-bold text-white">Rp {{ number_format($po->total, 0, ',', '.') }}</td>
                        <td class="py-3.5 px-4 tabular-nums text-up-mint">Rp {{ number_format($po->total_dibayar, 0, ',', '.') }}</td>
                        <td class="py-3.5 px-4 text-ink-300 tabular-nums">
                            @if($po->metode_bayar === 'tunai')
                                <span class="px-2 py-0.5 rounded-md bg-up-mint/10 text-up-mint font-semibold text-[11px]">Tunai / COD</span>
                            @else
                                {{ $po->jatuh_tempo?->format('d/m/Y') ?? '-' }}
                            @endif
                        </td>
                        <td class="py-3.5 px-4"><x-prism.status-pill :status="str_replace('_','-',$po->status)" /></td>
                        <td class="py-3.5 px-4">
                            <div class="flex items-center gap-1 flex-wrap min-w-[140px]">
                                @if($po->status === 'usulan')
                                    <button wire:click="konfirmasiUsulan({{ $po->id }})" class="px-2.5 py-1.5 rounded-lg bg-up-accent hover:brightness-110 text-white font-bold text-[10px] cursor-pointer whitespace-nowrap active:scale-[0.97]">Konfirmasi</button>
                                @elseif($po->status === 'draft')
                                    <button wire:click="kirimPo({{ $po->id }})" class="px-2.5 py-1.5 rounded-lg bg-up-primary hover:bg-up-primary-dark text-white font-bold text-[10px] cursor-pointer whitespace-nowrap active:scale-[0.97]">Kirim</button>
                                @elseif($po->status === 'dikirim')
                                    <button wire:click="terimaPo({{ $po->id }})" class="px-2.5 py-1.5 rounded-lg bg-up-mint hover:bg-up-mint/90 text-ink-950 font-bold text-[10px] cursor-pointer whitespace-nowrap active:scale-[0.97] inline-flex items-center gap-1" title="Input GRN Penerimaan Barang">
                                        📦 Terima (GRN)
                                    </button>
                                @endif

                                @if(in_array($po->status, ['draft', 'dikirim'], true))
                                    <button
                                        type="button"
                                        wire:click="batalkanPo({{ $po->id }}, 'Dibatalkan langsung dari daftar PO')"
                                        wire:confirm="Yakin ingin membatalkan Purchase Order {{ $po->no_po }}?"
                                        class="px-2 py-1.5 rounded-lg bg-up-red/10 hover:bg-up-red/20 text-up-red border border-up-red/20 font-bold text-[10px] cursor-pointer whitespace-nowrap active:scale-[0.97]"
                                        title="Batalkan PO"
                                    >
                                        Batal
                                    </button>
                                @endif

                                <button wire:click="bukaDetailPo({{ $po->id }})" class="px-2.5 py-1.5 rounded-lg bg-white/5 hover:bg-white/10 border border-white/10 text-white font-bold text-[10px] cursor-pointer whitespace-nowrap active:scale-[0.97]">Detail</button>

                                <a
                                    href="{{ route('wms.po.print', $po->id) }}"
                                    target="_blank"
                                    class="p-1.5 rounded-lg bg-white/5 hover:bg-white/10 border border-white/10 text-ink-300 hover:text-white text-[10px] font-bold flex items-center justify-center min-w-[28px] min-h-[28px]"
                                    title="Cetak Surat Purchase Order Resmi (A4)"
                                >
                                    🖨️
                                </a>

                                @if($po->status === 'dibatalkan')
                                    <a
                                        href="{{ route('wms.po.print-penolakan', $po->id) }}"
                                        target="_blank"
                                        class="p-1.5 rounded-lg bg-up-red/10 hover:bg-up-red/20 border border-up-red/20 text-up-red text-[10px] font-bold flex items-center justify-center min-w-[28px] min-h-[28px]"
                                        title="Cetak Berita Acara Penolakan Barang / Kontra Bon Penolakan"
                                    >
                                        📄
                                    </a>
                                @endif

                                @if($po->supplier?->telepon)
                                    <a
                                        href="{{ $po->status === 'dibatalkan' ? $po->generateWaPenolakanUrl() : $po->generateWaPesananUrl() }}"
                                        target="_blank"
                                        class="p-1.5 rounded-lg bg-up-mint/10 hover:bg-up-mint/20 border border-up-mint/20 text-up-mint text-[10px] font-bold flex items-center justify-center min-w-[28px] min-h-[28px]"
                                        title="{{ $po->status === 'dibatalkan' ? 'Kirim WA Notifikasi Penolakan ke Supplier' : 'Kirim Pesanan PO via WhatsApp ke Supplier' }}"
                                    >
                                        💬
                                    </a>
                                @endif

                                @if($po->status === 'diterima' && $po->sisa > 0)
                                    @if(auth()->user()?->hasRole('super-admin') || auth()->user()?->can('utang.manage') || auth()->user()?->can('akunting.create') || auth()->user()?->hasRole('akuntan') || auth()->user()?->hasRole('keuangan'))
                                        <button wire:click="bukaBayarPo({{ $po->id }})" class="px-2.5 py-1.5 rounded-lg bg-up-accent text-white font-bold text-[10px] cursor-pointer whitespace-nowrap active:scale-[0.97]">Bayar</button>
                                    @endif
                                @endif
                                @can('lihat-audit-log')
                                    <button wire:click="bukaRiwayat('po', {{ $po->id }})" class="px-2.5 py-1.5 rounded-lg bg-white/5 hover:bg-white/10 border border-white/10 text-ink-300 font-bold text-[10px] cursor-pointer whitespace-nowrap active:scale-[0.97]">Riwayat</button>
                                @endcan
                            </div>
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="9" class="py-12 text-center text-ink-400">
                            <x-ui.empty-state
                                title="Belum Ada Purchase Order"
                                description="Belum ada transaksi pengadaan ke supplier. Klik '+ Buat PO' untuk membuat pesanan pembelian baru."
                            />
                        </td>
                    </tr>
                @endforelse
                @if($poList->hasPages())
                    <x-slot:pagination>
                        {{ $poList->links() }}
                    </x-slot:pagination>
                @endif
            </x-prism.data-table>

            <!-- Supplier Cards -->
            <x-prism.glass-card title="Supplier Terdaftar" subtitle="Pembelian dikelola via Purchase Order (PO)">
                <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-3">
                    @forelse($suppliers as $sp)
                        <div class="p-3 rounded-xl bg-white/[0.03] border border-white/5 flex items-start justify-between gap-2">
                            <div class="space-y-1">
                                @if($sp->logo_url)
                                    <img src="{{ $sp->logo_url }}" alt="Logo {{ $sp->nama }}" class="h-9 w-9 object-contain rounded-lg bg-white/5 border border-white/10" />
                                @endif
                                <div class="flex items-center gap-1.5">
                                    <button
                                        type="button"
                                        wire:click="bukaProfilSupplier({{ $sp->id }})"
                                        class="text-xs font-bold text-white hover:text-up-mint hover:underline text-left cursor-pointer flex items-center gap-1"
                                        title="Buka Profil & Riwayat Lengkap"
                                    >
                                        <span>{{ $sp->nama }}</span>
                                        <span class="text-[9px] text-ink-400">↗</span>
                                    </button>
                                    @if(! $sp->is_active)
                                        <span class="px-1.5 py-0.2 rounded text-[9px] bg-up-red/10 text-up-red font-semibold">Nonaktif</span>
                                    @endif
                                </div>
                                <p class="text-[10px] text-ink-400">{{ $sp->telepon ?? '-' }} · termin {{ $sp->termin_hari }} hari</p>
                                @if($sp->kontak)
                                    <p class="text-[10px] text-ink-500">PIC: {{ $sp->kontak }}</p>
                                @endif
                                <div class="text-[10px] text-ink-400 flex items-center gap-1">
                                    <span>Saldo Deposit Retur:</span>
                                    <span class="font-bold text-up-mint tabular-nums">Rp {{ number_format($sp->saldo_deposit ?? 0, 0, ',', '.') }}</span>
                                </div>
                            </div>
                            <div class="flex items-center gap-1">
                                <button
                                    type="button"
                                    wire:click="bukaProfilSupplier({{ $sp->id }})"
                                    class="p-1.5 rounded-lg bg-white/5 hover:bg-white/10 text-ink-300 hover:text-white transition text-xs cursor-pointer"
                                    title="Profil & Riwayat Lengkap Supplier"
                                >
                                    👤
                                </button>
                                @can('wms.create')
                                    <button
                                        wire:click="bukaEditSupplier({{ $sp->id }})"
                                        class="p-1.5 rounded-lg bg-white/5 hover:bg-white/10 text-ink-300 hover:text-white transition text-xs cursor-pointer"
                                        title="Edit Supplier"
                                    >
                                        ✏️
                                    </button>
                                @endcan
                                @if(isSuperAdminOrOwner() || auth()->user()?->hasRole('finance'))
                                    <button
                                        wire:click="hapusSupplier({{ $sp->id }})"
                                        wire:confirm="Yakin ingin menghapus supplier '{{ $sp->nama }}'? Jika memiliki riwayat PO, status akan dinonaktifkan."
                                        class="p-1.5 rounded-lg bg-up-red/10 hover:bg-up-red/20 text-up-red border border-up-red/30 transition text-xs cursor-pointer"
                                        title="Hapus Supplier"
                                    >
                                        🗑️
                                    </button>
                                @endif
                            </div>
                        </div>
                    @empty
                        <p class="text-xs text-ink-500 col-span-full py-4 text-center">Belum ada supplier.</p>
                    @endforelse
                </div>
            </x-prism.glass-card>
        </div>

    <!-- MODAL: BUAT PO [T-10] -->
    @if($showPoModal)
        <div class="fixed inset-0 z-50 flex items-end sm:items-center justify-center bg-black/85 backdrop-blur-md p-0 sm:p-4">
            <div class="w-full max-w-3xl glass-panel rounded-t-3xl sm:rounded-3xl flex flex-col max-h-[95vh] sm:max-h-[90vh] overflow-hidden shadow-2xl border border-white/10">
                <!-- Header Modal -->
                <div class="flex items-center justify-between px-3.5 sm:px-6 py-3.5 sm:py-4 border-b border-white/10 shrink-0 bg-ink-950/60 backdrop-blur-sm">
                    <div>
                        <h3 class="text-base sm:text-lg font-bold text-white flex items-center gap-2">
                            <span>Buat Purchase Order (PO)</span>
                            <span class="text-[10px] px-2 py-0.5 rounded-full bg-up-primary/20 text-up-primary font-bold border border-up-primary/30">Draft</span>
                        </h3>
                        <p class="text-[11px] text-ink-400 mt-0.5">Input pemesanan barang ke supplier &amp; estimasi biaya</p>
                    </div>
                    <button wire:click="$set('showPoModal', false)" class="w-10 h-10 rounded-xl bg-white/5 hover:bg-white/10 text-ink-400 hover:text-white flex items-center justify-center transition cursor-pointer" title="Tutup">
                        ✕
                    </button>
                </div>

                <!-- Body Modal (Scrollable) -->
                <div class="px-3 sm:px-6 py-4 overflow-y-auto flex-1 space-y-4 max-w-full">
                    @if($errors->any())
                        <div class="p-3 rounded-xl bg-up-red/15 border border-up-red/40 text-xs text-up-red space-y-1">
                            <div class="font-bold flex items-center gap-1.5">
                                <span>⚠️</span>
                                <span>Data PO Belum Lengkap / Tidak Valid:</span>
                            </div>
                            <ul class="list-disc list-inside text-[11px] space-y-0.5 text-ink-200">
                                @foreach($errors->all() as $err)
                                    <li>{{ $err }}</li>
                                @endforeach
                            </ul>
                        </div>
                    @endif

                    <!-- Informasi Utama PO -->
                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-3.5">
                        <div>
                            <div class="flex items-center justify-between mb-1.5">
                                <label class="text-xs font-semibold text-ink-300">Supplier *</label>
                                <button type="button" wire:click="$set('showSupplierModal', true)" wire:loading.attr="disabled" class="text-[11px] text-up-mint hover:underline font-bold cursor-pointer flex items-center gap-1">
                                    <span>+ Supplier Baru</span>
                                </button>
                            </div>
                            <select wire:model.live="poForm.supplier_id" class="w-full px-3 py-2.5 rounded-xl glass-input text-xs font-medium min-h-[44px]">
                                <option value="" class="bg-ink-900">— Pilih Supplier Terdaftar —</option>
                                @foreach($suppliers as $sp)
                                    <option value="{{ $sp->id }}" class="bg-ink-900">{{ $sp->nama }} {{ $sp->telepon ? '('.$sp->telepon.')' : '' }}</option>
                                @endforeach
                            </select>
                            @error('poForm.supplier_id') <span class="text-up-red text-[10px] block mt-1 font-medium">{{ $message }}</span> @enderror
                        </div>
                        <div>
                            <label class="block text-xs font-semibold text-ink-300 mb-1.5">Gudang Tujuan *</label>
                            <select wire:model="poForm.gudang_tujuan_id" class="w-full px-3 py-2.5 rounded-xl glass-input text-xs font-medium min-h-[44px]">
                                <option value="" class="bg-ink-900">— Pilih Gudang Penerimaan —</option>
                                @foreach($gudangs as $g)
                                    <option value="{{ $g->id }}" class="bg-ink-900">{{ $g->nama }}</option>
                                @endforeach
                            </select>
                            @error('poForm.gudang_tujuan_id') <span class="text-up-red text-[10px] block mt-1 font-medium">{{ $message }}</span> @enderror
                        </div>
                    </div>

                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-3.5">
                        <div>
                            <label class="block text-xs font-semibold text-ink-300 mb-1.5">Metode Bayar *</label>
                            <select wire:model.live="poForm.metode_bayar" class="w-full px-3 py-2.5 rounded-xl glass-input text-xs font-medium min-h-[44px]">
                                <option value="kredit" class="bg-ink-900">Kredit / Termin Utang</option>
                                <option value="tunai" class="bg-ink-900">Tunai Langsung</option>
                            </select>
                            @error('poForm.metode_bayar') <span class="text-up-red text-[10px] block mt-1 font-medium">{{ $message }}</span> @enderror
                        </div>
                        @if(($poForm['metode_bayar'] ?? 'kredit') === 'tunai')
                            <div>
                                <label class="block text-xs font-semibold text-ink-300 mb-1.5">Kas / Bank Pembayaran *</label>
                                <select wire:model="poForm.akun_kas_bank" class="w-full px-3 py-2.5 rounded-xl glass-input text-xs font-medium min-h-[44px]">
                                    @foreach($akunKasBankList ?? [] as $ak)
                                        <option value="{{ $ak->kode }}" class="bg-ink-900">[{{ $ak->kode }}] {{ $ak->nama }}</option>
                                    @endforeach
                                </select>
                            </div>
                        @else
                            <div>
                                <div class="flex items-center justify-between mb-1.5">
                                    <label class="text-xs font-semibold text-ink-300">Jatuh Tempo *</label>
                                    @php
                                        $selectedSupplier = !empty($poForm['supplier_id']) ? $suppliers->firstWhere('id', (int) $poForm['supplier_id']) : null;
                                    @endphp
                                    @if($selectedSupplier)
                                        <span class="text-[10px] text-up-mint font-medium">Termin: {{ $selectedSupplier->termin_hari ?: 30 }} hari</span>
                                    @endif
                                </div>
                                <input type="date" wire:model="poForm.jatuh_tempo" class="w-full px-3 py-2.5 rounded-xl glass-input text-xs min-h-[44px]" />
                                <p class="text-[9px] text-ink-400 mt-1">Otomatis terisi sesuai termin supplier. Dapat disesuaikan bila ada kesepakatan khusus.</p>
                            </div>
                        @endif
                    </div>

                    <!-- Header Items Section -->
                    <div class="pt-2 border-t border-white/5">
                        <div class="flex items-center justify-between mb-2.5">
                            <div class="flex items-center gap-2">
                                <span class="text-xs font-bold text-white uppercase tracking-wider">Item Barang *</span>
                                <span class="text-[10px] px-2 py-0.5 rounded-full bg-white/10 text-ink-300 font-bold tabular-nums">
                                    {{ count($poForm['items'] ?? []) }} Item
                                </span>
                            </div>
                            <button type="button" wire:click="addPoItem" class="px-3 py-1.5 rounded-xl bg-up-primary/10 hover:bg-up-primary/20 text-up-primary border border-up-primary/20 text-xs font-bold cursor-pointer flex items-center gap-1.5 min-h-[36px] transition active:scale-95">
                                <span>+ Tambah Baris</span>
                            </button>
                        </div>
                        @error('poForm.items') <div class="text-up-red text-xs font-semibold mb-2">{{ $message }}</div> @enderror

                        <!-- Cards Item List -->
                        <div class="space-y-3">
                            @forelse($poForm['items'] as $idx => $item)
                                <div class="p-3 sm:p-4 rounded-2xl bg-white/[0.03] border border-white/10 hover:border-white/20 transition space-y-3">
                                    <!-- Baris 1: Produk Picker & Hapus -->
                                    <div class="flex items-center gap-2">
                                        <span class="w-6 h-6 rounded-lg bg-white/5 border border-white/10 text-[10px] font-bold text-ink-400 flex items-center justify-center shrink-0 tabular-nums">
                                            #{{ $idx + 1 }}
                                        </span>
                                        <div class="flex-1 relative flex items-center gap-1.5">
                                            <div class="flex-1 relative">
                                                <input type="text"
                                                       wire:model="poForm.items.{{ $idx }}.produk_nama"
                                                       @click="$dispatch('buka-pencarian-produk', { targetIndex: {{ $idx }}, context: 'po', supplierId: {{ !empty($poForm['supplier_id']) ? (int)$poForm['supplier_id'] : 'null' }} })"
                                                       class="w-full pl-3 pr-8 py-2 rounded-xl glass-input text-xs min-h-[44px] cursor-pointer font-medium"
                                                       placeholder="Klik untuk cari produk..."
                                                       readonly>
                                                @if(!empty($item['produk_id']))
                                                    <button type="button"
                                                            wire:click="$set('poForm.items.{{ $idx }}.produk_id', null); $set('poForm.items.{{ $idx }}.produk_nama', ''); $set('poForm.items.{{ $idx }}.sku_variant_id', null); $set('poForm.items.{{ $idx }}.info_terakhir', null)"
                                                            class="absolute right-2.5 top-1/2 -translate-y-1/2 text-ink-400 hover:text-white p-1"
                                                            title="Hapus pilihan">
                                                        ✕
                                                    </button>
                                                @endif
                                            </div>
                                            <button
                                                type="button"
                                                @click="$dispatch('buka-pencarian-produk', { targetIndex: {{ $idx }}, context: 'po', supplierId: {{ !empty($poForm['supplier_id']) ? (int)$poForm['supplier_id'] : 'null' }} })"
                                                class="px-3 rounded-xl bg-white/5 hover:bg-white/10 text-ink-300 hover:text-white border border-white/10 text-xs min-h-[44px] flex items-center justify-center cursor-pointer shrink-0 transition"
                                                title="Cari Produk">
                                                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"/>
                                                </svg>
                                            </button>
                                        </div>
                                        <button type="button"
                                                wire:click="removePoItem({{ $idx }})"
                                                class="w-10 h-10 rounded-xl bg-up-red/10 hover:bg-up-red/20 text-up-red border border-up-red/20 flex items-center justify-center shrink-0 cursor-pointer transition active:scale-95"
                                                title="Hapus baris item">
                                            ✕
                                        </button>
                                    </div>
                                    @error("poForm.items.{$idx}.produk_id") <span class="text-up-red text-[10px] block font-medium">{{ $message }}</span> @enderror

                                    <!-- Baris 2: Grid Input Qty, Satuan, Harga Beli -->
                                    <div class="grid grid-cols-12 gap-2 sm:gap-3 items-end">
                                        <div class="col-span-4 sm:col-span-3">
                                            <label class="block text-[10px] font-semibold text-ink-400 mb-1">Qty</label>
                                            <input type="number"
                                                   wire:model="poForm.items.{{ $idx }}.jumlah"
                                                   wire:change="onPoSatuanChanged({{ $idx }})"
                                                   min="1"
                                                   class="w-full px-2.5 py-2 rounded-xl glass-input text-xs font-bold text-center tabular-nums min-h-[44px]"
                                                   placeholder="1" />
                                            @error("poForm.items.{$idx}.jumlah") <span class="text-up-red text-[9px] block mt-0.5">{{ $message }}</span> @enderror
                                        </div>
                                        <div class="col-span-8 sm:col-span-3">
                                            <label class="block text-[10px] font-semibold text-ink-400 mb-1">Satuan</label>
                                            <select wire:model="poForm.items.{{ $idx }}.satuan"
                                                    wire:change="onPoSatuanChanged({{ $idx }})"
                                                    class="w-full px-2.5 py-2 rounded-xl glass-input text-xs font-semibold text-white bg-ink-900 border border-white/10 min-h-[44px] cursor-pointer">
                                                @foreach($item['daftar_satuan'] ?? [['satuan_kode' => ($item['satuan'] ?? 'pcs')]] as $ds)
                                                    <option value="{{ $ds['satuan_kode'] }}" class="bg-ink-900">{{ $ds['satuan_kode'] }}</option>
                                                @endforeach
                                            </select>
                                        </div>
                                        <div class="col-span-12 sm:col-span-6">
                                            <div class="flex items-center justify-between mb-1">
                                                <label class="text-[10px] font-semibold text-ink-400">Harga Beli Satuan (Rp)</label>
                                                @if(!empty($item['produk_id']))
                                                    <button type="button" wire:click="bukaHistoriPembelian({{ $item['produk_id'] }}, '{{ addslashes($item['produk_nama'] ?? '') }}')" class="text-[10px] text-up-primary hover:underline font-bold flex items-center gap-1 cursor-pointer">
                                                        <span>📊 Histori</span>
                                                    </button>
                                                @endif
                                            </div>
                                            @cansee('harga_beli')
                                                <input type="text"
                                                       inputmode="numeric"
                                                       x-format-number
                                                       wire:model="poForm.items.{{ $idx }}.harga_beli"
                                                       class="w-full px-3 py-2 rounded-xl glass-input text-xs tabular-nums font-semibold min-h-[44px]"
                                                       placeholder="Harga Beli" />
                                                @error("poForm.items.{$idx}.harga_beli") <span class="text-up-red text-[9px] block mt-0.5">{{ $message }}</span> @enderror
                                            @cannotsee('harga_beli')
                                                <input type="text"
                                                       class="w-full px-3 py-2 rounded-xl glass-input text-xs tabular-nums text-ink-500 bg-white/5 border border-white/5 cursor-not-allowed min-h-[44px]"
                                                       placeholder="Harga (Superadmin only)"
                                                       disabled />
                                            @endcansee
                                        </div>
                                    </div>

                                    <!-- Baris 3: Subtotal & Catatan Satuan / Histori -->
                                    <div class="flex flex-wrap items-center justify-between gap-2 pt-2 border-t border-white/5 text-[11px]">
                                        <div class="space-y-1">
                                            @if((float)($item['konversi'] ?? 1) > 1)
                                                <div class="text-[10px] text-amber-300 font-medium flex items-center gap-1.5">
                                                    <span>📦 1 {{ $item['satuan'] }} = {{ (float)($item['konversi'] ?? 1) + 0 }} {{ $item['daftar_satuan'][0]['satuan_kode'] ?? 'pcs' }} &rarr; Total: <strong class="text-white tabular-nums">{{ (float)($item['jumlah'] ?? 1) * (float)($item['konversi'] ?? 1) }}</strong> {{ $item['daftar_satuan'][0]['satuan_kode'] ?? 'pcs' }}</span>
                                                </div>
                                            @endif
                                            @if(!empty($item['info_terakhir']))
                                                <div class="text-[10px] text-up-mint font-medium flex items-center gap-1">
                                                    <span>ℹ️ {{ $item['info_terakhir'] }}</span>
                                                </div>
                                            @endif
                                        </div>
                                        <div class="ml-auto text-right">
                                            @cansee('harga_beli')
                                                <span class="text-ink-400 text-[10px]">Subtotal:</span>
                                                <span class="text-xs font-bold text-white tabular-nums ml-1">
                                                    Rp {{ number_format($this->parseNominal($item['harga_beli'] ?? 0) * (float)($item['jumlah'] ?? 0), 0, ',', '.') }}
                                                </span>
                                            @endcansee
                                        </div>
                                    </div>
                                </div>
                            @empty
                                <div class="py-8 text-center rounded-2xl border border-dashed border-white/10 p-6 space-y-2">
                                    <p class="text-xs text-ink-400">Belum ada item barang dalam daftar PO ini.</p>
                                    <button type="button" wire:click="addPoItem" class="px-4 py-2 rounded-xl bg-up-primary/10 hover:bg-up-primary/20 text-up-primary text-xs font-bold border border-up-primary/20 cursor-pointer transition">
                                        + Tambah Baris Barang
                                    </button>
                                </div>
                            @endforelse
                        </div>
                    </div>
                </div>

                <!-- Sticky Footer Modal -->
                <div class="p-3.5 sm:p-5 bg-ink-950/90 border-t border-white/10 shrink-0 backdrop-blur-md flex flex-col sm:flex-row items-stretch sm:items-center justify-between gap-3">
                    <div class="flex items-center justify-between sm:justify-start gap-3">
                        <div>
                            <span class="text-[10px] text-ink-400 block uppercase tracking-wider font-semibold">Total Estimasi PO</span>
                            @cansee('harga_beli')
                                <span class="text-base sm:text-xl font-bold text-up-mint tabular-nums">
                                    Rp {{ number_format($totalEstimasiPo, 0, ',', '.') }}
                                </span>
                            @cannotsee('harga_beli')
                                <span class="text-xs text-ink-400">Disembunyikan (Superadmin only)</span>
                            @endcansee
                        </div>
                    </div>
                    <div class="flex items-center gap-2">
                        <button type="button" wire:click="$set('showPoModal', false)" class="flex-1 sm:flex-none px-4 py-3 rounded-xl bg-white/5 hover:bg-white/10 text-ink-300 font-semibold text-xs cursor-pointer min-h-[44px] transition active:scale-95 text-center">
                            Batal
                        </button>
                        <button type="button" wire:click="simpanPo" wire:loading.attr="disabled" class="flex-1 sm:flex-none px-6 py-3 rounded-xl bg-up-primary hover:bg-up-primary-dark text-white font-bold text-xs cursor-pointer min-h-[44px] shadow-lg shadow-up-primary/25 transition active:scale-95 text-center flex items-center justify-center gap-2">
                            <span wire:loading.remove wire:target="simpanPo">Simpan PO (Draft)</span>
                            <span wire:loading wire:target="simpanPo">Menyimpan…</span>
                        </button>
                    </div>
                </div>
            </div>
        </div>
    @endif

    <!-- MODAL: TAMBAH SUPPLIER [T-10] -->
    @if($showSupplierModal)
        <div class="fixed inset-0 z-[60] flex items-center justify-center bg-black/80 backdrop-blur-sm p-4 overflow-y-auto">
            <div class="w-full max-w-lg glass-panel p-6 rounded-3xl relative my-auto max-h-[90vh] flex flex-col border border-white/10 shadow-2xl">
                <div class="flex items-center justify-between pb-3.5 mb-3 border-b border-white/10">
                    <div>
                        <h3 class="text-base font-bold text-white">Tambah Supplier Baru</h3>
                        <p class="text-[10px] text-ink-400">Database lengkap supplier: profil, termin, dan rekening bank</p>
                    </div>
                    <button wire:click="$set('showSupplierModal', false)" class="text-ink-400 hover:text-white cursor-pointer font-bold text-base">✕</button>
                </div>
                <div class="space-y-3 flex-1 overflow-y-auto pr-1 text-xs">
                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                        <div class="sm:col-span-2">
                            <label class="block text-xs font-semibold text-ink-300 mb-1">Nama Supplier / PT / Toko *</label>
                            <input type="text" wire:model="supplierForm.nama" placeholder="Contoh: PT. Bintang Parts Indonesia" class="w-full px-3 py-2 rounded-xl glass-input text-xs font-medium" />
                            @error('supplierForm.nama') <span class="text-up-red text-[10px]">{{ $message }}</span> @enderror
                        </div>
                        <div class="sm:col-span-2">
                            <label class="block text-xs font-semibold text-ink-300 mb-1">Logo Supplier <span class="font-normal text-ink-500">(opsional, PNG/JPG/WebP maks 2MB)</span></label>
                            <input type="file" wire:model="logoUpload" accept="image/png,image/jpeg,image/webp" class="w-full px-3 py-2 rounded-xl glass-input text-xs" />
                            @error('logoUpload') <span class="text-up-red text-[10px]">{{ $message }}</span> @enderror
                            @if($logoUpload)
                                <img src="{{ $logoUpload->temporaryUrl() }}" alt="Pratinjau logo" class="mt-2 h-12 w-12 object-contain rounded-lg border border-white/10" />
                            @endif
                        </div>
                        <div>
                            <label class="block text-xs font-semibold text-ink-300 mb-1">Kontak / PIC</label>
                            <input type="text" wire:model="supplierForm.kontak" placeholder="Nama sales / PIC" class="w-full px-3 py-2 rounded-xl glass-input text-xs" />
                        </div>
                        <div>
                            <label class="block text-xs font-semibold text-ink-300 mb-1">Nomor Telepon / WA</label>
                            <input type="text" wire:model="supplierForm.telepon" placeholder="08xxxxxxxxxx" class="w-full px-3 py-2 rounded-xl glass-input text-xs" />
                        </div>
                        <div>
                            <label class="block text-xs font-semibold text-ink-300 mb-1">Email Resmi</label>
                            <input type="email" wire:model="supplierForm.email" placeholder="sales@supplier.com" class="w-full px-3 py-2 rounded-xl glass-input text-xs" />
                            @error('supplierForm.email') <span class="text-up-red text-[10px]">{{ $message }}</span> @enderror
                        </div>
                        <div>
                            <label class="block text-xs font-semibold text-ink-300 mb-1">Termin Pembayaran (Hari)</label>
                            <input type="number" wire:model="supplierForm.termin_hari" class="w-full px-3 py-2 rounded-xl glass-input text-xs" />
                        </div>
                        <div class="sm:col-span-2">
                            <label class="block text-xs font-semibold text-ink-300 mb-1">Alamat Kantor / Gudang</label>
                            <textarea wire:model="supplierForm.alamat" rows="2" class="w-full px-3 py-2 rounded-xl glass-input text-xs" placeholder="Alamat pengiriman / workshop supplier"></textarea>
                        </div>
                    </div>

                    {{-- Data Rekening Bank --}}
                    <div class="pt-2 border-t border-white/5 space-y-2">
                        <span class="text-[10px] font-bold text-up-mint uppercase tracking-wider block">Rekening Bank untuk Pembayaran PO / Refund</span>
                        <div class="grid grid-cols-1 sm:grid-cols-3 gap-2.5">
                            <div>
                                <label class="block text-[11px] text-ink-400 mb-1">Nama Bank</label>
                                <input type="text" wire:model="supplierForm.bank_nama" placeholder="BCA / Mandiri / BRI" class="w-full px-3 py-2 rounded-xl glass-input text-xs" />
                            </div>
                            <div>
                                <label class="block text-[11px] text-ink-400 mb-1">Nomor Rekening</label>
                                <input type="text" wire:model="supplierForm.nomor_rekening" placeholder="1234567890" class="w-full px-3 py-2 rounded-xl glass-input text-xs font-mono" />
                            </div>
                            <div>
                                <label class="block text-[11px] text-ink-400 mb-1">Atas Nama</label>
                                <input type="text" wire:model="supplierForm.nama_rekening" placeholder="PT Bintang Parts" class="w-full px-3 py-2 rounded-xl glass-input text-xs" />
                            </div>
                        </div>
                    </div>

                    <div>
                        <label class="block text-[11px] text-ink-400 mb-1">Kebijakan Acuan Retur Garansi</label>
                        <select wire:model="supplierForm.kebijakan_retur" class="w-full px-3 py-2 rounded-xl glass-input text-xs bg-ink-900 text-white border border-white/10">
                            <option value="faktur_asli">Sesuai Faktur Asli PO / Invoice Awal (Rekomendasi)</option>
                            <option value="harga_pasar">Sesuai Harga Pasar / Pricelist Terkini</option>
                            <option value="tukar_unit">Tukar Unit Fisik Baru (1-to-1 Replacement)</option>
                        </select>
                    </div>

                    <div>
                        <label class="block text-[11px] text-ink-400 mb-1">Catatan Tambahan (Opsional)</label>
                        <input type="text" wire:model="supplierForm.catatan" placeholder="Ketentuan retur, diskon khusus, dsb." class="w-full px-3 py-2 rounded-xl glass-input text-xs" />
                    </div>
                </div>
                <div class="flex gap-3 pt-3 border-t border-white/5 mt-3">
                    <button type="button" wire:click="$set('showSupplierModal', false)" wire:loading.attr="disabled" class="flex-1 py-3 rounded-xl bg-white/5 text-ink-300 font-semibold text-xs cursor-pointer min-h-[44px] transition active:scale-95 text-center">Batal</button>
                    <button type="button" wire:click="simpanSupplier" wire:loading.attr="disabled" class="flex-1 py-3 rounded-xl bg-up-primary hover:bg-up-primary-dark text-white font-bold text-xs cursor-pointer min-h-[44px] transition active:scale-95 text-center flex items-center justify-center gap-1.5 shadow-lg shadow-up-primary/25">
                        <span wire:loading.remove wire:target="simpanSupplier">Simpan Supplier</span>
                        <span wire:loading wire:target="simpanSupplier">Menyimpan…</span>
                    </button>
                </div>
            </div>
        </div>
    @endif

    <!-- MODAL: BAYAR PO [T-10] -->
    @if($bayarPoId && (auth()->user()?->hasRole('super-admin') || auth()->user()?->can('utang.manage') || auth()->user()?->can('akunting.create') || auth()->user()?->hasRole('akuntan') || auth()->user()?->hasRole('keuangan')))
        <div class="fixed inset-0 z-50 flex items-center justify-center bg-black/80 backdrop-blur-sm p-4" x-data="{ open: true }">
            <div class="w-full max-w-sm glass-panel p-6 rounded-3xl relative" @keydown.escape.window="Livewire.dispatch('alert', {type:'info',message:''})">
                <div class="flex items-center justify-between pb-4 mb-4 border-b border-white/10">
                    <div>
                        <h3 class="text-base font-bold text-white">Bayar Purchase Order</h3>
                        <p class="text-[10px] text-ink-400">Pembayaran diaudit & sinkron ke buku utang</p>
                    </div>
                    <button wire:click="$set('bayarPoId', null)" class="text-ink-400 hover:text-white">✕</button>
                </div>

                @php $poAktif = $poList->firstWhere('id', $bayarPoId); @endphp
                <div class="space-y-4">
                    <div class="p-3 rounded-xl bg-white/[0.03] border border-white/5 text-xs">
                        <div class="flex justify-between mb-1"><span class="text-ink-400">{{ $poAktif?->no_po }}</span><x-prism.status-pill :status="$poAktif?->status ?? ''" size="sm" /></div>
                        <div class="flex justify-between"><span class="text-ink-400">Sisa utang</span><span class="font-bold text-up-amber tabular-nums">Rp {{ number_format($poAktif?->sisa ?? 0, 0, ',', '.') }}</span></div>
                    </div>
                    <div>
                        <label class="block text-xs font-semibold text-ink-300 mb-1.5">Sumber Dana (Kas / Bank) *</label>
                        <select wire:model="bayarPoAkun" class="w-full px-3 py-2.5 rounded-xl glass-input text-xs font-medium min-h-[44px]">
                            @foreach($akunKasBankList ?? [] as $ak)
                                <option value="{{ $ak->kode }}" class="bg-ink-900">[{{ $ak->kode }}] {{ $ak->nama }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div>
                        <label class="block text-xs font-semibold text-ink-300 mb-1.5">Jumlah Bayar (Rp) *</label>
                        <input type="text" inputmode="numeric" x-format-number wire:model="bayarPoJumlah" class="w-full px-4 py-3 rounded-xl glass-input text-lg font-bold tabular-nums" />
                    </div>
                    <div class="flex gap-2">
                        <button wire:click="$set('bayarPoId', null)" class="flex-1 py-3 rounded-xl bg-white/5 hover:bg-white/10 text-ink-300 font-semibold text-xs cursor-pointer min-h-[44px]">Batal</button>
                        <button wire:click="bayarPo" class="flex-1 py-3 rounded-xl bg-up-mint text-ink-950 font-bold text-xs cursor-pointer min-h-[44px] shadow-md shadow-up-mint/20 active:scale-[0.97]">Konfirmasi Bayar</button>
                    </div>
                </div>
            </div>
        </div>
    @endif

    <!-- MODAL: EDIT SUPPLIER -->
    @if($editSupplierId)
        <div class="fixed inset-0 z-50 flex items-center justify-center bg-black/80 backdrop-blur-sm p-4 overflow-y-auto">
            <div class="w-full max-w-lg glass-panel p-6 rounded-3xl relative my-auto max-h-[90vh] flex flex-col border border-white/10 shadow-2xl">
                <div class="flex items-center justify-between pb-3.5 mb-3 border-b border-white/10">
                    <div>
                        <h3 class="text-base font-bold text-white">Edit Profil Supplier</h3>
                        <p class="text-[10px] text-ink-400">Perbarui data kontak, termin, dan rekening bank vendor</p>
                    </div>
                    <button wire:click="$set('editSupplierId', null)" class="text-ink-400 hover:text-white cursor-pointer font-bold text-base">✕</button>
                </div>
                <div class="space-y-3 flex-1 overflow-y-auto pr-1 text-xs">
                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                        <div class="sm:col-span-2">
                            <label class="block text-xs font-semibold text-ink-300 mb-1">Nama Supplier / PT / Toko *</label>
                            <input type="text" wire:model="editSupplierForm.nama" class="w-full px-3 py-2 rounded-xl glass-input text-xs font-medium" />
                            @error('editSupplierForm.nama') <span class="text-up-red text-[10px]">{{ $message }}</span> @enderror
                        </div>
                        <div class="sm:col-span-2">
                            <label class="block text-xs font-semibold text-ink-300 mb-1">Logo Supplier <span class="font-normal text-ink-500">(kosongkan untuk mempertahankan yang lama)</span></label>
                            @if(!empty($editSupplierForm['logo']))
                                <img src="{{ \Illuminate\Support\Facades\Storage::url($editSupplierForm['logo']) }}" alt="Logo supplier saat ini" class="mb-2 h-12 w-12 object-contain rounded-lg border border-white/10" />
                            @endif
                            <input type="file" wire:model="editLogoUpload" accept="image/png,image/jpeg,image/webp" class="w-full px-3 py-2 rounded-xl glass-input text-xs" />
                            @error('editLogoUpload') <span class="text-up-red text-[10px]">{{ $message }}</span> @enderror
                            @if($editLogoUpload)
                                <img src="{{ $editLogoUpload->temporaryUrl() }}" alt="Pratinjau logo baru" class="mt-2 h-12 w-12 object-contain rounded-lg border border-white/10" />
                            @endif
                        </div>
                        <div>
                            <label class="block text-xs font-semibold text-ink-300 mb-1">Kontak / PIC</label>
                            <input type="text" wire:model="editSupplierForm.kontak" class="w-full px-3 py-2 rounded-xl glass-input text-xs" />
                        </div>
                        <div>
                            <label class="block text-xs font-semibold text-ink-300 mb-1">Telepon</label>
                            <input type="text" wire:model="editSupplierForm.telepon" class="w-full px-3 py-2 rounded-xl glass-input text-xs" />
                        </div>
                        <div>
                            <label class="block text-xs font-semibold text-ink-300 mb-1">Email Resmi</label>
                            <input type="email" wire:model="editSupplierForm.email" class="w-full px-3 py-2 rounded-xl glass-input text-xs" />
                            @error('editSupplierForm.email') <span class="text-up-red text-[10px]">{{ $message }}</span> @enderror
                        </div>
                        <div>
                            <label class="block text-xs font-semibold text-ink-300 mb-1">Termin (hari)</label>
                            <input type="number" wire:model="editSupplierForm.termin_hari" class="w-full px-3 py-2 rounded-xl glass-input text-xs" />
                        </div>
                        <div class="sm:col-span-2">
                            <label class="block text-xs font-semibold text-ink-300 mb-1">Alamat</label>
                            <textarea wire:model="editSupplierForm.alamat" rows="2" class="w-full px-3 py-2 rounded-xl glass-input text-xs"></textarea>
                        </div>
                    </div>

                    {{-- Data Rekening Bank --}}
                    <div class="pt-2 border-t border-white/5 space-y-2">
                        <span class="text-[10px] font-bold text-up-mint uppercase tracking-wider block">Rekening Bank untuk Pembayaran PO / Refund</span>
                        <div class="grid grid-cols-1 sm:grid-cols-3 gap-2.5">
                            <div>
                                <label class="block text-[11px] text-ink-400 mb-1">Nama Bank</label>
                                <input type="text" wire:model="editSupplierForm.bank_nama" placeholder="BCA / Mandiri / BRI" class="w-full px-3 py-2 rounded-xl glass-input text-xs" />
                            </div>
                            <div>
                                <label class="block text-[11px] text-ink-400 mb-1">Nomor Rekening</label>
                                <input type="text" wire:model="editSupplierForm.nomor_rekening" class="w-full px-3 py-2 rounded-xl glass-input text-xs font-mono" />
                            </div>
                            <div>
                                <label class="block text-[11px] text-ink-400 mb-1">Atas Nama</label>
                                <input type="text" wire:model="editSupplierForm.nama_rekening" class="w-full px-3 py-2 rounded-xl glass-input text-xs" />
                            </div>
                        </div>
                    </div>

                    <div>
                        <label class="block text-[11px] text-ink-400 mb-1">Kebijakan Acuan Retur Garansi</label>
                        <select wire:model="editSupplierForm.kebijakan_retur" class="w-full px-3 py-2 rounded-xl glass-input text-xs bg-ink-900 text-white border border-white/10">
                            <option value="faktur_asli">Sesuai Faktur Asli PO / Invoice Awal (Rekomendasi)</option>
                            <option value="harga_pasar">Sesuai Harga Pasar / Pricelist Terkini</option>
                            <option value="tukar_unit">Tukar Unit Fisik Baru (1-to-1 Replacement)</option>
                        </select>
                    </div>

                    <div>
                        <label class="block text-[11px] text-ink-400 mb-1">Catatan Tambahan (Opsional)</label>
                        <input type="text" wire:model="editSupplierForm.catatan" class="w-full px-3 py-2 rounded-xl glass-input text-xs" />
                    </div>

                    <div class="flex items-center gap-2 pt-1">
                        <input type="checkbox" id="supplierActive" wire:model="editSupplierForm.is_active" class="rounded border-white/20 text-up-primary focus:ring-up-primary cursor-pointer" />
                        <label for="supplierActive" class="text-xs text-ink-200 cursor-pointer">Status Supplier Aktif</label>
                    </div>
                </div>
                <div class="flex items-center justify-between gap-3 pt-3 border-t border-white/5 mt-3">
                    @if(isSuperAdminOrOwner() || auth()->user()?->hasRole('finance'))
                        <button type="button" wire:click="hapusSupplier({{ $editSupplierId }})" wire:confirm="Yakin ingin menghapus supplier ini? Jika memiliki riwayat PO, status akan dinonaktifkan." class="px-3 py-2.5 rounded-xl bg-up-red/10 hover:bg-up-red/20 text-up-red border border-up-red/30 font-bold text-xs cursor-pointer min-h-[42px]">
                            🗑️ Hapus
                        </button>
                    @endif
                    <div class="flex-1 flex gap-2 justify-end">
                        <button wire:click="$set('editSupplierId', null)" class="px-4 py-2.5 rounded-xl bg-white/5 text-ink-300 font-semibold text-xs cursor-pointer min-h-[42px]">Batal</button>
                        <button wire:click="perbaruiSupplier" class="px-5 py-2.5 rounded-xl bg-up-primary hover:bg-up-primary-dark text-white font-bold text-xs cursor-pointer min-h-[42px] active:scale-[0.97] shadow-lg shadow-up-primary/25">Simpan Perubahan</button>
                    </div>
                </div>
            </div>
        </div>
    @endif

    <!-- MODAL: PROFIL & RIWAYAT LENGKAP SUPPLIER -->
    @if($showSupplierProfileModal && $supplierProfil)
        <div class="fixed inset-0 z-50 flex items-center justify-center bg-black/80 backdrop-blur-sm p-4 overflow-y-auto">
            <div class="w-full max-w-3xl glass-panel bg-white/95 dark:bg-ink-950/95 text-ink-900 dark:text-ink-100 p-6 rounded-3xl relative my-auto max-h-[92vh] flex flex-col border border-black/10 dark:border-white/10 shadow-2xl">
                {{-- Header Supplier Profile --}}
                <div class="flex items-start justify-between pb-4 mb-4 border-b border-black/10 dark:border-white/10">
                    <div>
                        <div class="flex items-center gap-2">
                            <h3 class="text-lg font-bold text-ink-900 dark:text-white">{{ $supplierProfil->nama }}</h3>
                            @if($supplierProfil->is_active)
                                <span class="px-2 py-0.5 rounded-full bg-up-mint/20 text-up-mint font-bold text-[10px]">Aktif</span>
                            @else
                                <span class="px-2 py-0.5 rounded-full bg-up-red/20 text-up-red font-bold text-[10px]">Nonaktif</span>
                            @endif
                        </div>
                        <p class="text-xs text-ink-500 dark:text-ink-400 mt-1">
                            PIC: <strong class="text-white">{{ $supplierProfil->kontak ?: '-' }}</strong> · Telp: <strong class="text-white">{{ $supplierProfil->telepon ?: '-' }}</strong> · Termin: <strong class="text-white">{{ $supplierProfil->termin_hari }} hari</strong>
                        </p>
                    </div>
                    <button wire:click="tutupProfilSupplier" class="text-ink-400 hover:text-ink-900 dark:hover:text-white cursor-pointer font-bold text-base">✕</button>
                </div>

                {{-- Stat Cards --}}
                <div class="grid grid-cols-2 sm:grid-cols-4 gap-2.5 mb-4 text-xs">
                    <div class="p-3 rounded-2xl bg-white/5 border border-white/10">
                        <span class="text-ink-400 block text-[10px]">Saldo Deposit Retur:</span>
                        <span class="font-bold text-sm text-up-mint tabular-nums">Rp {{ number_format($supplierProfil->saldo_deposit, 0, ',', '.') }}</span>
                    </div>
                    <div class="p-3 rounded-2xl bg-white/5 border border-white/10">
                        <span class="text-ink-400 block text-[10px]">Total Transaksi PO:</span>
                        <span class="font-bold text-sm text-white tabular-nums">{{ $supplierProfil->purchaseOrders->count() }} Dokumen</span>
                    </div>
                    <div class="p-3 rounded-2xl bg-white/5 border border-white/10">
                        <span class="text-ink-400 block text-[10px]">Total Retur Barang:</span>
                        <span class="font-bold text-sm text-up-red tabular-nums">{{ $supplierProfil->returnPembelians->count() }} Retur</span>
                    </div>
                    <div class="p-3 rounded-2xl bg-white/5 border border-white/10">
                        <span class="text-ink-400 block text-[10px]">Katalog Produk:</span>
                        <span class="font-bold text-sm text-ink-200 tabular-nums">{{ $supplierProfil->produks->count() }} Produk</span>
                    </div>
                </div>

                {{-- Tabs Nav --}}
                <div class="flex items-center gap-1.5 border-b border-white/10 pb-2 mb-3 overflow-x-auto">
                    <button
                        type="button"
                        wire:click="$set('supplierProfileTab', 'profil')"
                        class="px-3.5 py-1.5 rounded-xl text-xs font-bold transition cursor-pointer {{ $supplierProfileTab === 'profil' ? 'bg-up-primary text-white' : 'text-ink-400 hover:text-white' }}"
                    >
                        Profil &amp; Rekening
                    </button>
                    <button
                        type="button"
                        wire:click="$set('supplierProfileTab', 'saldo')"
                        class="px-3.5 py-1.5 rounded-xl text-xs font-bold transition cursor-pointer {{ $supplierProfileTab === 'saldo' ? 'bg-up-primary text-white' : 'text-ink-400 hover:text-white' }}"
                    >
                        Riwayat Saldo Deposit Retur ({{ $supplierProfil->saldoMutasi->count() }})
                    </button>
                    <button
                        type="button"
                        wire:click="$set('supplierProfileTab', 'retur')"
                        class="px-3.5 py-1.5 rounded-xl text-xs font-bold transition cursor-pointer {{ $supplierProfileTab === 'retur' ? 'bg-up-primary text-white' : 'text-ink-400 hover:text-white' }}"
                    >
                        Riwayat Retur Pembelian ({{ $supplierProfil->returnPembelians->count() }})
                    </button>
                    <button
                        type="button"
                        wire:click="$set('supplierProfileTab', 'po')"
                        class="px-3.5 py-1.5 rounded-xl text-xs font-bold transition cursor-pointer {{ $supplierProfileTab === 'po' ? 'bg-up-primary text-white' : 'text-ink-400 hover:text-white' }}"
                    >
                        Riwayat Pembelian PO ({{ $supplierProfil->purchaseOrders->count() }})
                    </button>
                </div>

                {{-- Tab Content --}}
                <div class="flex-1 overflow-y-auto pr-1 space-y-3 text-xs">
                    {{-- TAB PROFIL --}}
                    @if($supplierProfileTab === 'profil')
                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                            <div class="p-3.5 rounded-2xl bg-white/5 border border-white/10 space-y-2">
                                <h4 class="font-bold text-xs uppercase text-ink-300">Informasi Kontak &amp; Operasional</h4>
                                <div class="space-y-1.5 text-xs">
                                    <div>
                                        <span class="text-ink-400 text-[11px] block">Alamat Kantor / Gudang:</span>
                                        <span class="text-white">{{ $supplierProfil->alamat ?: '-' }}</span>
                                    </div>
                                    <div>
                                        <span class="text-ink-400 text-[11px] block">Email Resmi:</span>\n                                        <span class="text-white">{{ $supplierProfil->email ?: '-' }}</span>
                                    </div>
                                    <div>
                                        <span class="text-ink-400 text-[11px] block">Nomor Telepon:</span>
                                        <span class="text-white">{{ $supplierProfil->telepon ?: '-' }}</span>
                                    </div>
                                    <div>
                                        <span class="text-ink-400 text-[11px] block">Termin Pembayaran:</span>
                                        <span class="text-white font-bold">{{ $supplierProfil->termin_hari }} Hari</span>
                                    </div>
                                    <div>
                                        <span class="text-ink-400 text-[11px] block">Kebijakan Acuan Retur Garansi:</span>
                                        <span class="text-up-mint font-semibold">
                                            @if($supplierProfil->kebijakan_retur === 'harga_pasar')
                                                Harga Pasar / Pricelist Terkini
                                            @elseif($supplierProfil->kebijakan_retur === 'tukar_unit')
                                                Tukar Unit Fisik Baru
                                            @else
                                                Sesuai Faktur Asli PO (Rekomendasi)
                                            @endif
                                        </span>
                                    </div>
                                </div>
                            </div>

                            <div class="p-3.5 rounded-2xl bg-white/5 border border-white/10 space-y-2">
                                <h4 class="font-bold text-xs uppercase text-ink-300">Rekening Bank untuk Pembayaran / Refund</h4>
                                <div class="space-y-1.5 text-xs">
                                    <div>
                                        <span class="text-ink-400 text-[11px] block">Nama Bank:</span>
                                        <span class="text-white font-bold">{{ $supplierProfil->bank_nama ?: 'Belum diatur' }}</span>
                                    </div>
                                    <div>
                                        <span class="text-ink-400 text-[11px] block">Nomor Rekening:</span>
                                        <span class="font-mono text-up-mint font-bold text-sm">{{ $supplierProfil->nomor_rekening ?: '-' }}</span>
                                    </div>
                                    <div>
                                        <span class="text-ink-400 text-[11px] block">Atas Nama Rekening:</span>
                                        <span class="text-white">{{ $supplierProfil->nama_rekening ?: '-' }}</span>
                                    </div>
                                    <div>
                                        <span class="text-ink-400 text-[11px] block">Catatan Tambahan:</span>
                                        <span class="text-ink-300 italic">{{ $supplierProfil->catatan ?: '-' }}</span>
                                    </div>
                                </div>
                            </div>
                        </div>
                    @endif

                    {{-- TAB SALDO DEPOSIT RETUR --}}
                    @if($supplierProfileTab === 'saldo')
                        <div class="space-y-2">
                            <div class="p-3 rounded-2xl bg-up-mint/10 border border-up-mint/20 flex items-center justify-between text-xs">
                                <div>
                                    <span class="text-ink-300 block text-[10px]">Saldo Deposit Aktif Saat Ini:</span>
                                    <span class="font-bold text-base text-up-mint tabular-nums">Rp {{ number_format($supplierProfil->saldo_deposit, 0, ',', '.') }}</span>
                                </div>
                                <span class="text-[10px] text-ink-400 max-w-xs text-right">
                                    Dapat digunakan untuk memotong total tagihan PO berikutnya atau dicairkan via kas/bank.
                                </span>
                            </div>

                            <div class="rounded-2xl border border-white/10 divide-y divide-white/5 overflow-hidden">
                                @forelse($supplierProfil->saldoMutasi as $m)
                                    <div class="p-3 flex items-center justify-between gap-3 bg-white/[0.01]">
                                        <div>
                                            <div class="flex items-center gap-2">
                                                <span class="px-2 py-0.5 rounded-full text-[9px] font-bold uppercase {{ $m->jenis === 'masuk' ? 'bg-up-mint/20 text-up-mint' : 'bg-up-red/20 text-up-red' }}">
                                                    {{ $m->jenis === 'masuk' ? '+ Masuk' : '- Keluar' }}
                                                </span>
                                                <span class="font-bold text-white text-xs">{{ $m->keterangan }}</span>
                                            </div>
                                            <div class="text-[10px] text-ink-400 mt-1">
                                                Tgl: {{ $m->created_at?->format('d/m/Y H:i') }} · Oleh: {{ $m->user?->name ?? 'Sistem' }}
                                            </div>
                                        </div>
                                        <div class="text-right">
                                            <div class="font-bold text-xs tabular-nums {{ $m->jenis === 'masuk' ? 'text-up-mint' : 'text-up-red' }}">
                                                {{ $m->jenis === 'masuk' ? '+' : '-' }} Rp {{ number_format($m->jumlah, 0, ',', '.') }}
                                            </div>
                                            <div class="text-[10px] text-ink-400 tabular-nums">
                                                Saldo Akhir: Rp {{ number_format($m->saldo_setelah, 0, ',', '.') }}
                                            </div>
                                        </div>
                                    </div>
                                @empty
                                    <div class="p-6 text-center text-ink-400 text-xs">
                                        Belum ada riwayat mutasi saldo deposit untuk supplier ini.
                                    </div>
                                @endforelse
                            </div>
                        </div>
                    @endif

                    {{-- TAB RETUR PEMBELIAN --}}
                    @if($supplierProfileTab === 'retur')
                        <div class="rounded-2xl border border-white/10 divide-y divide-white/5 overflow-hidden">
                            @forelse($supplierProfil->returnPembelians as $r)
                                <div class="p-3 flex items-center justify-between gap-3 bg-white/[0.01]">
                                    <div>
                                        <div class="font-mono font-bold text-white text-xs">{{ $r->no_return }}</div>
                                        <div class="text-[10px] text-ink-400">
                                            Tgl: {{ $r->tanggal?->format('d/m/Y') }} · Metode: <strong class="text-white uppercase">{{ $r->metode_pengembalian }}</strong>
                                        </div>
                                    </div>
                                    <div class="text-right">
                                        <div class="font-bold text-xs text-up-red tabular-nums">Rp {{ number_format($r->jumlah, 0, ',', '.') }}</div>
                                        <x-prism.status-pill :status="str_replace('_','-',$r->status)" size="sm" />
                                    </div>
                                </div>
                            @empty
                                <div class="p-6 text-center text-ink-400 text-xs">
                                    Belum ada transaksi retur barang ke supplier ini.
                                </div>
                            @endforelse
                        </div>
                    @endif

                    {{-- TAB TRANSAKSI PO --}}
                    @if($supplierProfileTab === 'po')
                        <div class="rounded-2xl border border-white/10 divide-y divide-white/5 overflow-hidden">
                            @forelse($supplierProfil->purchaseOrders as $p)
                                <div class="p-3 flex items-center justify-between gap-3 bg-white/[0.01]">
                                    <div>
                                        <div class="font-mono font-bold text-white text-xs">{{ $p->no_po }}</div>
                                        <div class="text-[10px] text-ink-400">
                                            Tgl: {{ $p->created_at?->format('d/m/Y') }} · Status: <span class="uppercase text-white font-bold">{{ $p->status }}</span>
                                        </div>
                                    </div>
                                    <div class="text-right">
                                        <div class="font-bold text-xs text-white tabular-nums">Rp {{ number_format($p->total, 0, ',', '.') }}</div>
                                        <div class="text-[10px] text-ink-400">Dibayar: Rp {{ number_format($p->total_dibayar, 0, ',', '.') }}</div>
                                    </div>
                                </div>
                            @empty
                                <div class="p-6 text-center text-ink-400 text-xs">
                                    Belum ada riwayat transaksi Purchase Order (PO).
                                </div>
                            @endforelse
                        </div>
                    @endif
                </div>

                <div class="pt-4 border-t border-black/10 dark:border-white/10 mt-4 flex justify-end">
                    <button
                        type="button"
                        wire:click="tutupProfilSupplier"
                        class="px-5 py-2.5 rounded-xl bg-black/5 dark:bg-white/10 hover:bg-black/10 dark:hover:bg-white/15 text-ink-700 dark:text-white font-bold text-xs cursor-pointer"
                    >
                        Tutup
                    </button>
                </div>
            </div>
        </div>
    @endif

    <!-- MODAL: DETAIL PURCHASE ORDER (AUDIT & RINCIAN) -->
    @if($detailPo)
        <div class="fixed inset-0 z-50 flex items-end sm:items-center justify-center bg-black/85 backdrop-blur-md p-0 sm:p-4 overflow-y-auto">
            <div class="w-full max-w-3xl glass-panel p-4 sm:p-7 rounded-t-3xl sm:rounded-3xl relative my-0 sm:my-auto max-h-[92vh] sm:max-h-[90vh] flex flex-col border border-white/10 shadow-2xl">
                <!-- Header -->
                <div class="flex items-start sm:items-center justify-between pb-3 sm:pb-4 border-b border-white/10 gap-2 sm:gap-3 shrink-0">
                    <div>
                        <div class="flex items-center gap-1.5 sm:gap-2 flex-wrap">
                            <h3 class="text-base sm:text-lg font-bold text-white font-mono tracking-wide">{{ $detailPo->no_po }}</h3>
                            <x-prism.status-pill :status="str_replace('_','-',$detailPo->status)" size="sm" />
                            <span class="px-2 py-0.5 rounded-full text-[10px] font-bold {{ $detailPo->metode_bayar === 'kredit' ? 'bg-up-amber/10 text-up-amber' : 'bg-up-mint/10 text-up-mint' }}">
                                {{ strtoupper($detailPo->metode_bayar) }}
                            </span>
                        </div>
                        <p class="text-[11px] sm:text-xs text-ink-400 mt-1">
                            Dibuat: {{ $detailPo->created_at->format('d/m/Y H:i') }} · 
                            @if($detailPo->metode_bayar === 'tunai')
                                Pembayaran: <span class="text-up-mint font-semibold">Tunai Langsung</span>
                            @else
                                Jatuh Tempo: {{ $detailPo->jatuh_tempo?->format('d/m/Y') ?? '-' }}
                            @endif
                        </p>
                    </div>
                    <button wire:click="tutupDetailPo" class="p-2 text-ink-400 hover:text-white rounded-xl hover:bg-white/5 transition-colors cursor-pointer shrink-0">
                        ✕
                    </button>
                </div>

                <!-- Info Grid -->
                <div class="grid grid-cols-1 sm:grid-cols-2 gap-2.5 sm:gap-3 my-3 sm:my-4 text-xs shrink-0">
                    <div class="p-3 rounded-2xl bg-white/[0.03] border border-white/5 space-y-1">
                        <span class="text-[10px] text-ink-400 block font-semibold uppercase">Supplier</span>
                        <div class="font-bold text-white">{{ $detailPo->supplier?->nama ?? '-' }}</div>
                        <div class="text-ink-400 text-[11px]">{{ $detailPo->supplier?->telepon ?? '-' }} · PIC: {{ $detailPo->supplier?->kontak ?? '-' }}</div>
                        <div class="text-ink-500 text-[11px]">{{ $detailPo->supplier?->alamat ?? '-' }}</div>
                    </div>
                    <div class="p-3 rounded-2xl bg-white/[0.03] border border-white/5 space-y-1">
                        <span class="text-[10px] text-ink-400 block font-semibold uppercase">Gudang Tujuan</span>
                        <div class="font-bold text-white">{{ $detailPo->gudangTujuan?->nama ?? '-' }}</div>
                        <div class="text-ink-400 text-[11px]">Cabang: {{ $detailPo->gudangTujuan?->cabang?->nama ?? '-' }}</div>
                        @if($detailPo->catatan)
                            <div class="text-ink-400 text-[11px] mt-1 pt-1 border-t border-white/5">Catatan: {{ $detailPo->catatan }}</div>
                        @endif
                    </div>
                </div>

                <!-- Line Items Table -->
                <div class="space-y-2 mb-3 sm:mb-4 flex-1 overflow-y-auto">
                    <h4 class="text-xs font-bold text-ink-300 uppercase tracking-wider">Item Pembelian</h4>
                    <div class="rounded-xl border border-white/5 overflow-x-auto">
                        <table class="w-full text-left text-xs min-w-[500px]">
                            <thead class="bg-white/5 text-ink-400 font-semibold border-b border-white/5">
                                <tr>
                                    <th class="py-2.5 px-3">Produk</th>
                                    <th class="py-2.5 px-3 text-right">Harga Beli</th>
                                    <th class="py-2.5 px-3 text-center">Qty</th>
                                    <th class="py-2.5 px-3 text-right">Subtotal</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-white/5">
                                @foreach($detailPo->items as $item)
                                    <tr class="hover:bg-white/[0.02]">
                                        <td class="py-2.5 px-3">
                                            <div class="font-bold text-white">{{ $item->produk?->nama ?? '-' }}</div>
                                            @if($item->skuVariant)
                                                <div class="text-[10px] text-ink-400 font-mono">SKU: {{ $item->skuVariant->sku }}</div>
                                            @endif
                                        </td>
                                        <td class="py-2.5 px-3 text-right tabular-nums text-ink-200">
                                            @cansee('harga_beli')
                                                Rp {{ number_format((float) $item->harga_beli, 0, ',', '.') }}<span class="text-[10px] text-ink-400">/{{ $item->satuan ?: ($item->produk?->satuan ?: 'pcs') }}</span>
                                            @cannotsee('harga_beli')
                                                —
                                            @endcansee
                                        </td>
                                        <td class="py-2.5 px-3 text-center tabular-nums text-white">
                                            <span class="font-bold">{{ (float)$item->jumlah + 0 }} {{ $item->satuan ?: ($item->produk?->satuan ?: 'pcs') }}</span>
                                            @if((float)($item->konversi ?? 1) > 1)
                                                <div class="text-[10px] text-ink-400">({{ (float)($item->jumlah_dasar ?: ($item->jumlah * $item->konversi)) + 0 }} {{ $item->produk?->satuan ?: 'pcs' }})</div>
                                            @endif
                                        </td>
                                        <td class="py-2.5 px-3 text-right tabular-nums font-bold text-white">
                                            @cansee('harga_beli')
                                                Rp {{ number_format((float) $item->subtotal, 0, ',', '.') }}
                                            @cannotsee('harga_beli')
                                                —
                                            @endcansee
                                        </td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                </div>

                <!-- Financial Summary Cards -->
                <div class="grid grid-cols-1 xs:grid-cols-3 gap-2 sm:gap-3 p-3 sm:p-3.5 rounded-2xl bg-white/[0.03] border border-white/10 text-xs mb-3 sm:mb-4 shrink-0">
                    <div>
                        <span class="text-[10px] text-ink-400 block truncate">Total Nilai PO</span>
                        <span class="text-sm sm:text-base font-bold text-white tabular-nums truncate block">Rp {{ number_format((float) $detailPo->total, 0, ',', '.') }}</span>
                    </div>
                    <div>
                        <span class="text-[10px] text-ink-400 block truncate">Total Dibayar</span>
                        <span class="text-sm sm:text-base font-bold text-up-mint tabular-nums truncate block">Rp {{ number_format((float) $detailPo->total_dibayar, 0, ',', '.') }}</span>
                    </div>
                    <div>
                        <span class="text-[10px] text-ink-400 block truncate">Sisa Utang</span>
                        <span class="text-sm sm:text-base font-bold text-up-amber tabular-nums truncate block">Rp {{ number_format((float) $detailPo->sisa, 0, ',', '.') }}</span>
                    </div>
                </div>

                <!-- Riwayat Pembayaran Supplier (Audited) -->
                <div class="space-y-2 mb-2 shrink-0">
                    <h4 class="text-xs font-bold text-ink-300 uppercase tracking-wider">Riwayat Pembayaran Supplier (Audited)</h4>
                    @if($detailPo->pembayaran->isNotEmpty())
                        <div class="rounded-xl border border-white/5 overflow-x-auto max-h-[25vh] overflow-y-auto">
                            <table class="w-full text-left text-xs min-w-[420px]">
                                <thead class="bg-white/5 text-ink-400 font-semibold border-b border-white/5">
                                    <tr>
                                        <th class="py-2 px-3">Tanggal</th>
                                        <th class="py-2 px-3 text-right">Nominal</th>
                                        <th class="py-2 px-3">Dicatat Oleh</th>
                                        <th class="py-2 px-3">Keterangan</th>
                                    </tr>
                                </thead>
                                <tbody class="divide-y divide-white/5">
                                    @foreach($detailPo->pembayaran as $pby)
                                        <tr class="hover:bg-white/[0.02]">
                                            <td class="py-2 px-3 tabular-nums text-ink-300">{{ $pby->dibayar_at?->format('d/m/Y H:i') ?? '-' }}</td>
                                            <td class="py-2 px-3 text-right tabular-nums font-bold text-up-mint">Rp {{ number_format((float) $pby->jumlah, 0, ',', '.') }}</td>
                                            <td class="py-2 px-3 text-ink-200">{{ $pby->user?->name ?? 'Sistem' }}</td>
                                            <td class="py-2 px-3 text-ink-400 text-[11px]">{{ $pby->keterangan ?? '-' }}</td>
                                        </tr>
                                    @endforeach
                                </tbody>
                            </table>
                        </div>
                    @else
                        <p class="text-xs text-ink-500 py-1.5">Belum ada riwayat pembayaran untuk PO ini.</p>
                    @endif
                </div>

                <!-- Footer Actions -->
                <div class="flex flex-col-reverse sm:flex-row items-stretch sm:items-center justify-between pt-3.5 sm:pt-4 border-t border-white/10 mt-2 gap-2 shrink-0">
                    <div class="flex items-center gap-2">
                        <button wire:click="tutupDetailPo" class="flex-1 sm:flex-none px-4 py-2.5 rounded-xl bg-white/5 hover:bg-white/10 text-ink-300 font-semibold text-xs cursor-pointer min-h-[44px]">
                            Tutup
                        </button>
                        @if(in_array($detailPo->status, ['draft', 'dikirim'], true))
                            <button
                                type="button"
                                wire:click="batalkanPo({{ $detailPo->id }}, 'Dibatalkan dari modal detail PO'); tutupDetailPo();"
                                wire:confirm="Yakin ingin membatalkan Purchase Order {{ $detailPo->no_po }}?"
                                class="flex-1 sm:flex-none px-3 py-2.5 rounded-xl bg-up-red/10 hover:bg-up-red/20 text-up-red border border-up-red/20 font-bold text-xs cursor-pointer min-h-[44px] transition active:scale-[0.97]"
                            >
                                ✕ Batalkan PO
                            </button>
                        @endif
                    </div>
                    @if($detailPo->status === 'diterima' && $detailPo->sisa > 0)
                        @if(auth()->user()?->can('utang.manage') || auth()->user()?->can('akunting.create'))
                            <button
                                wire:click="tutupDetailPo; bukaBayarPo({{ $detailPo->id }})"
                                class="w-full sm:w-auto px-4 py-2.5 rounded-xl bg-up-accent hover:opacity-90 text-white font-bold text-xs cursor-pointer min-h-[44px] shadow-lg shadow-up-accent/25 active:scale-[0.97]"
                            >
                                Bayar PO Ini (Sisa Rp {{ number_format($detailPo->sisa, 0, ',', '.') }})
                            </button>
                        @endif
                    @endif
                </div>
            </div>
        </div>
    @endif

    <!-- MODAL: REKOMENDASI PENGADAAN (ABC, ROP, MIN-MAX, MODIFIED JIT) -->
    @if($showProcurementModal)
        <div class="fixed inset-0 z-50 flex items-end sm:items-center justify-center bg-black/85 backdrop-blur-md p-0 sm:p-4 overflow-y-auto">
            <div class="w-full max-w-5xl glass-panel bg-white/95 dark:bg-ink-950/95 text-ink-900 dark:text-ink-100 p-3.5 sm:p-6 rounded-t-3xl sm:rounded-3xl relative my-0 sm:my-auto max-h-[92vh] sm:max-h-[90vh] flex flex-col border border-black/10 dark:border-white/10 shadow-2xl">
                <!-- Header Modal -->
                <div class="flex items-start sm:items-center justify-between pb-3 sm:pb-4 border-b border-black/10 dark:border-white/10 gap-2.5 shrink-0">
                    <div>
                        <div class="flex items-center gap-1.5 sm:gap-2 flex-wrap">
                            <span class="text-lg sm:text-xl">📦</span>
                            <h3 class="text-base sm:text-lg font-bold text-ink-900 dark:text-white tracking-wide">Rekomendasi Pengadaan (WMS)</h3>
                            <span class="px-2 py-0.5 rounded-full text-[10px] font-bold bg-up-primary/20 text-up-primary border border-up-primary/30 whitespace-nowrap">
                                ROP • Min-Max • JIT
                            </span>
                        </div>
                        <p class="text-[11px] sm:text-xs text-ink-500 dark:text-ink-400 mt-1">
                            Rekomendasi otomatis titik pesan kembali (ROP), batas aman min-max, dan demand servis aktif.
                        </p>
                    </div>
                    <button wire:click="closeProcurementModal" class="p-2 text-ink-400 hover:text-ink-900 dark:hover:text-white rounded-xl hover:bg-black/5 dark:hover:bg-white/5 transition-colors cursor-pointer text-base font-bold shrink-0">
                        ✕
                    </button>
                </div>

                <!-- KPI & Metric Cards -->
                @if($procurementSummary)
                    <div class="grid grid-cols-2 sm:grid-cols-4 gap-2 sm:gap-3 my-3 sm:my-4 shrink-0">
                        <div class="p-2.5 sm:p-3.5 rounded-2xl bg-up-accent/10 border border-up-accent/25">
                            <span class="text-[10px] sm:text-[11px] font-semibold text-up-accent block truncate">Perlu Order</span>
                            <span class="text-base sm:text-xl font-black text-up-accent tabular-nums">{{ number_format($procurementSummary['total_needs_order']) }} SKU</span>
                            <span class="text-[9px] sm:text-[10px] text-ink-400 block mt-0.5 truncate">dari {{ number_format($procurementSummary['total_sku']) }} SKU aktif</span>
                        </div>
                        <div class="p-2.5 sm:p-3.5 rounded-2xl bg-up-red/10 border border-up-red/25">
                            <span class="text-[10px] sm:text-[11px] font-semibold text-up-red block truncate">🔴 Kritis (Kosong)</span>
                            <span class="text-base sm:text-xl font-black text-up-red tabular-nums">{{ number_format($procurementSummary['kritis_count'] ?? 0) }} SKU</span>
                            <span class="text-[9px] sm:text-[10px] text-ink-400 block mt-0.5 truncate">stok 0 / servis</span>
                        </div>
                        <div class="p-2.5 sm:p-3.5 rounded-2xl bg-up-primary/10 border border-up-primary/25">
                            <span class="text-[10px] sm:text-[11px] font-semibold text-up-primary block truncate">🟡 Fast Moving</span>
                            <span class="text-base sm:text-xl font-black text-up-primary tabular-nums">{{ number_format($procurementSummary['rop_count'] ?? 0) }} SKU</span>
                            <span class="text-[9px] sm:text-[10px] text-ink-400 block mt-0.5 truncate">di bawah ROP</span>
                        </div>
                        <div class="p-2.5 sm:p-3.5 rounded-2xl bg-up-mint/10 border border-up-mint/25">
                            <span class="text-[10px] sm:text-[11px] font-semibold text-up-mint block truncate">Estimasi Biaya</span>
                            <span class="text-sm sm:text-lg font-bold text-up-mint tabular-nums truncate block">Rp {{ number_format($procurementSummary['total_estimasi_biaya'], 0, ',', '.') }}</span>
                            <span class="text-[9px] sm:text-[10px] text-ink-400 block mt-0.5 truncate">supplier terakhir</span>
                        </div>
                    </div>
                @endif

                <!-- Filter Bar Ringkas & Terarah -->
                <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-2 p-2.5 sm:p-3 rounded-2xl bg-black/30 border border-white/5 mb-3 shrink-0">
                    <div class="flex flex-col xs:flex-row flex-wrap items-stretch xs:items-center gap-1.5 sm:gap-2">
                        <select wire:model.live="procurementFilter.urgensi" class="px-2.5 sm:px-3 py-2 sm:py-1.5 rounded-xl glass-input text-xs font-semibold min-h-[40px]">
                            <option value="" class="bg-ink-900">Semua Tingkat Urgensi</option>
                            <option value="KRITIS_KOSONG" class="bg-ink-900">🔴 Stok Kosong (Stockout)</option>
                            <option value="KRITIS_DEMAND" class="bg-ink-900">🔴 Defisit Pesanan Servis (JIT)</option>
                            <option value="ROP_BREACH" class="bg-ink-900">🟡 Reorder Point (Kelas A)</option>
                            <option value="MIN_STOCK_BREACH" class="bg-ink-900">🔵 Min Stock (Kelas B/C)</option>
                        </select>

                        <select wire:model.live="procurementFilter.abc_class" class="px-2.5 sm:px-3 py-2 sm:py-1.5 rounded-xl glass-input text-xs font-semibold min-h-[40px]">
                            <option value="" class="bg-ink-900">Semua Kelas ABC</option>
                            <option value="A" class="bg-ink-900">Kelas A (Fast Moving)</option>
                            <option value="B" class="bg-ink-900">Kelas B (Normal)</option>
                            <option value="C" class="bg-ink-900">Kelas C (Slow Moving)</option>
                        </select>

                        <label class="inline-flex items-center gap-1.5 px-3 py-2 sm:py-1.5 rounded-xl bg-white/5 border border-white/10 text-xs font-semibold text-ink-200 cursor-pointer min-h-[40px]">
                            <input type="checkbox" wire:model.live="procurementFilter.only_reorder" class="rounded bg-black/40 border-white/20 text-up-accent focus:ring-0">
                            <span>Butuh Order</span>
                        </label>
                    </div>

                    <div class="w-full sm:w-56">
                        <input type="text" wire:model.live.debounce.300ms="procurementFilter.search" placeholder="Cari produk / barcode..." class="w-full px-3 py-2 sm:py-1.5 rounded-xl glass-input text-xs min-h-[40px]" />
                    </div>
                </div>

                <!-- Table Content (Scrollable with safe horizontal overflow) -->
                <div class="overflow-x-auto overflow-y-auto flex-1 rounded-2xl border border-white/5 max-h-[46vh] w-full">
                    <table class="w-full text-left border-collapse text-xs min-w-[640px]">
                        <thead class="sticky top-0 bg-ink-950/95 backdrop-blur-sm z-10 border-b border-white/10">
                            <tr class="text-ink-400 font-semibold text-[11px] uppercase tracking-wider">
                                <th class="py-2.5 px-3.5">Produk &amp; Urgensi</th>
                                <th class="py-2.5 px-3">Kondisi Stok &amp; Dasar Rekomendasi</th>
                                <th class="py-2.5 px-3 text-right">Rekomendasi Order</th>
                                <th class="py-2.5 px-3 text-right">Estimasi Biaya</th>
                                <th class="py-2.5 px-3.5 text-center">Aksi</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-white/5">
                            @forelse($procurementData ?? [] as $item)
                                @php
                                    $isUrgent = in_array($item['urgensi'], ['KRITIS_KOSONG', 'KRITIS_DEMAND']);
                                    $isRop = $item['urgensi'] === 'ROP_BREACH';
                                @endphp
                                <tr class="hover:bg-white/[0.02] transition-colors {{ $isUrgent ? 'bg-up-red/[0.04]' : ($isRop ? 'bg-up-amber/[0.03]' : '') }}">
                                    <td class="py-2.5 px-3.5 max-w-[240px]">
                                        <div class="font-bold text-white text-xs truncate" title="{{ $item['nama'] }}">{{ $item['nama'] }}</div>
                                        <div class="text-[10px] text-ink-400 flex items-center gap-1.5 mt-0.5">
                                            @if($item['barcode']) <span class="font-mono">{{ $item['barcode'] }}</span> • @endif
                                            <span>{{ $item['kategori'] ?? 'Umum' }}</span>
                                        </div>
                                        <div class="flex items-center gap-1 mt-1 flex-wrap">
                                            <span class="px-1.5 py-0.2 rounded text-[9px] font-bold {{ $item['abc_class'] === 'A' ? 'bg-up-red/15 text-up-red border border-up-red/30' : ($item['abc_class'] === 'C' ? 'bg-white/10 text-ink-300 border border-white/20' : 'bg-up-primary/15 text-up-primary border border-up-primary/30') }}">
                                                Kelas {{ $item['abc_class'] }}
                                            </span>
                                            @if($item['is_ondemand'])
                                                <span class="px-1.5 py-0.2 rounded bg-purple-500/15 border border-purple-500/30 text-[9px] font-bold text-purple-400">JIT</span>
                                            @endif
                                            @if($item['action'] === 'ORDER')
                                                <span class="px-1.5 py-0.2 rounded text-[9px] font-bold {{ $isUrgent ? 'bg-up-red/20 text-up-red border border-up-red/30' : ($isRop ? 'bg-up-amber/20 text-up-amber border border-up-amber/30' : 'bg-up-primary/20 text-up-primary border border-up-primary/30') }}">
                                                    {{ $item['urgensi_label'] }}
                                                </span>
                                            @endif
                                        </div>
                                    </td>
                                    <td class="py-2.5 px-3">
                                        <div class="flex items-center gap-3 text-xs">
                                            <div>
                                                <span class="text-[10px] text-ink-400 block">Stok Fisik:</span>
                                                <span class="font-bold tabular-nums {{ $item['current_stock'] <= 0 ? 'text-up-red' : 'text-white' }}">
                                                    {{ number_format($item['current_stock']) }} {{ $item['satuan'] }}
                                                </span>
                                            </div>
                                            @if($item['pending_demand'] > 0)
                                                <div>
                                                    <span class="text-[10px] text-up-amber block font-semibold">Demand Servis:</span>
                                                    <span class="font-bold text-up-amber tabular-nums">{{ $item['pending_demand'] }} {{ $item['satuan'] }}</span>
                                                </div>
                                            @endif
                                            <div>
                                                <span class="text-[10px] text-ink-400 block">Dasar Target:</span>
                                                <span class="text-ink-200 font-mono text-[11px]">
                                                    @if($item['abc_class'] === 'A')
                                                        ROP: {{ $item['reorder_point'] ?? 0 }} | Max: {{ $item['max_stock'] ?? '-' }}
                                                    @elseif($item['is_ondemand'])
                                                        Demand Konsumen
                                                    @else
                                                        Min: {{ $item['min_stock'] ?? 0 }} | Max: {{ $item['max_stock'] ?? '-' }}
                                                    @endif
                                                </span>
                                            </div>
                                        </div>
                                        <div class="text-[10px] text-ink-400 mt-1 leading-snug">
                                            💡 {{ $item['alasan'] }}
                                        </div>
                                    </td>
                                    <td class="py-2.5 px-3 text-right tabular-nums whitespace-nowrap">
                                        @if($item['action'] === 'ORDER')
                                            <span class="px-2.5 py-1 rounded-lg bg-up-accent/20 border border-up-accent/40 text-up-accent font-black text-xs inline-block">
                                                +{{ number_format($item['recommended_order']) }} {{ $item['satuan'] }}
                                            </span>
                                        @else
                                            <span class="text-ink-500 font-semibold text-xs">Aman</span>
                                        @endif
                                    </td>
                                    <td class="py-2.5 px-3 text-right tabular-nums whitespace-nowrap">
                                        @if($item['estimasi_biaya'] > 0)
                                            <div class="font-bold text-white text-xs">Rp {{ number_format($item['estimasi_biaya'], 0, ',', '.') }}</div>
                                            <span class="text-[10px] text-ink-500">@ Rp {{ number_format($item['harga_beli'], 0, ',', '.') }}</span>
                                        @else
                                            <span class="text-ink-500 text-xs">—</span>
                                        @endif
                                    </td>
                                    <td class="py-2.5 px-3.5 text-center whitespace-nowrap">
                                        <div class="flex items-center justify-center gap-1.5">
                                            <button type="button" wire:click="bukaHistoriPembelian({{ $item['produk_id'] }}, '{{ addslashes($item['nama']) }}')" class="p-1.5 rounded-lg bg-white/5 hover:bg-white/10 text-ink-400 hover:text-white border border-white/5 text-[10px]" title="Histori Pembelian Supplier">
                                                📊
                                            </button>
                                            @if($item['action'] === 'ORDER')
                                                <button wire:click="terapkanKePo({{ $item['produk_id'] }}, {{ $item['recommended_order'] }})" class="px-2.5 py-1.5 rounded-xl bg-up-primary hover:bg-up-primary-dark text-white font-bold text-xs shadow-md shadow-up-primary/20 transition active:scale-95 cursor-pointer whitespace-nowrap">
                                                    + Buat PO
                                                </button>
                                            @else
                                                <button wire:click="terapkanKePo({{ $item['produk_id'] }}, 1)" class="px-2 py-1 rounded-lg bg-white/5 hover:bg-white/10 text-ink-400 hover:text-white font-semibold text-[10px] border border-white/5 transition cursor-pointer">
                                                    Order Manual
                                                </button>
                                            @endif
                                        </div>
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="5" class="py-12 text-center text-ink-400">
                                        Semua stok aman. Tidak ada produk yang membutuhkan pemesanan saat ini.
                                    </td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>

                <!-- Footer Modal -->
                <div class="flex flex-col sm:flex-row items-stretch sm:items-center justify-between pt-3.5 border-t border-black/10 dark:border-white/10 mt-3 gap-2.5 shrink-0">
                    <span class="text-[11px] text-ink-500 dark:text-ink-400">
                        Formula ROP &amp; Min-Max disesuaikan otomatis dengan riwayat kasir &amp; order servis.
                    </span>
                    <div class="flex items-center gap-2 flex-wrap">
                        @if(($procurementSummary['total_needs_order'] ?? 0) > 0)
                            <button type="button"
                                    wire:click="masukkanSemuaRekomendasiKePo"
                                    wire:confirm="Sistem akan otomatis mengelompokkan barang berdasarkan supplier dan membuat draft PO terpisah untuk masing-masing supplier. Lanjutkan?"
                                    class="flex-1 sm:flex-none px-3.5 sm:px-4 py-2.5 rounded-xl bg-up-accent hover:bg-up-accent/90 text-ink-950 font-bold text-xs cursor-pointer shadow-md shadow-up-accent/20 active:scale-95 transition flex items-center justify-center gap-1.5 min-h-[44px]">
                                <span>📦</span>
                                <span>Buat PO Otomatis ({{ $procurementSummary['total_needs_order'] }} SKU)</span>
                            </button>
                        @endif
                        <button wire:click="closeProcurementModal" class="flex-1 sm:flex-none px-5 py-2.5 rounded-xl bg-black/5 dark:bg-white/10 hover:bg-black/10 dark:hover:bg-white/15 text-ink-700 dark:text-white font-semibold text-xs cursor-pointer min-h-[44px]">
                            Tutup
                        </button>
                    </div>
                </div>
            </div>
        </div>
    @endif

    <!-- MODAL HISTORI PEMBELIAN SUPPLIER -->
    @if($showHistoriModal)
        <div class="fixed inset-0 z-50 flex items-center justify-center bg-black/85 backdrop-blur-md p-3 sm:p-6 overflow-y-auto">
            <div class="w-full max-w-4xl glass-panel p-5 sm:p-7 rounded-3xl relative my-auto max-h-[90vh] flex flex-col border border-white/10 shadow-2xl">
                <!-- Header Modal -->
                <div class="flex items-start sm:items-center justify-between pb-4 border-b border-white/10 gap-3">
                    <div>
                        <div class="flex items-center gap-2">
                            <span class="text-xl">📊</span>
                            <h3 class="text-lg font-bold text-white tracking-wide">Histori Pembelian Supplier</h3>
                            <span class="px-2 py-0.5 rounded-full text-[10px] font-bold bg-up-primary/20 text-up-primary border border-up-primary/30">
                                Tracking Harga Beli
                            </span>
                        </div>
                        <p class="text-xs text-ink-300 mt-1 font-semibold">
                            Produk: <span class="text-white">{{ $historiProdukNama }}</span>
                        </p>
                    </div>
                    <button wire:click="tutupHistoriPembelian" class="p-2 text-ink-400 hover:text-white rounded-xl hover:bg-white/5 transition-colors cursor-pointer">
                        ✕
                    </button>
                </div>

                <!-- Statistik Ringkasan Kartu -->
                <div class="grid grid-cols-2 sm:grid-cols-4 gap-3 my-4">
                    <div class="p-3.5 rounded-2xl bg-white/[0.03] border border-white/10">
                        <span class="text-[11px] font-semibold text-ink-400 block">Harga Terakhir</span>
                        <span class="text-base sm:text-lg font-bold text-white tabular-nums">
                            Rp {{ number_format($historiStatistik['harga_terakhir'] ?? 0, 0, ',', '.') }}
                        </span>
                        <span class="text-[9px] text-ink-500 block truncate mt-0.5">
                            {{ $historiStatistik['supplier_terakhir'] ?? '-' }}
                        </span>
                    </div>

                    <div class="p-3.5 rounded-2xl bg-up-mint/10 border border-up-mint/25">
                        <span class="text-[11px] font-semibold text-up-mint block">Rata-rata (Weighted Avg)</span>
                        <span class="text-base sm:text-lg font-bold text-up-mint tabular-nums">
                            Rp {{ number_format($historiStatistik['harga_rata_rata'] ?? 0, 0, ',', '.') }}
                        </span>
                        <span class="text-[9px] text-up-mint/80 block mt-0.5">Moving Average PO</span>
                    </div>

                    <div class="p-3.5 rounded-2xl bg-white/[0.03] border border-white/10">
                        <span class="text-[11px] font-semibold text-ink-400 block">Harga Terendah</span>
                        <span class="text-base sm:text-lg font-bold text-white tabular-nums">
                            Rp {{ number_format($historiStatistik['harga_terendah'] ?? 0, 0, ',', '.') }}
                        </span>
                        <span class="text-[9px] text-ink-500 block mt-0.5">Best Deal</span>
                    </div>

                    <div class="p-3.5 rounded-2xl bg-white/[0.03] border border-white/10">
                        <span class="text-[11px] font-semibold text-ink-400 block">Total Qty Dibeli</span>
                        <span class="text-base sm:text-lg font-bold text-white tabular-nums">
                            {{ number_format($historiStatistik['total_qty'] ?? 0) }} unit
                        </span>
                        <span class="text-[9px] text-ink-500 block mt-0.5">
                            Dari {{ $historiStatistik['total_transaksi'] ?? 0 }} PO
                        </span>
                    </div>
                </div>

                <!-- Tabel Riwayat Transaksi -->
                <div class="overflow-y-auto flex-1 rounded-2xl border border-white/5 max-h-[45vh]">
                    <table class="w-full text-left border-collapse text-xs">
                        <thead class="sticky top-0 bg-ink-950/95 backdrop-blur-sm z-10 border-b border-white/10">
                            <tr class="text-ink-400 font-semibold text-[11px] uppercase tracking-wider">
                                <th class="py-3 px-3.5">Tanggal</th>
                                <th class="py-3 px-3">No. PO</th>
                                <th class="py-3 px-3">Supplier</th>
                                <th class="py-3 px-3 text-right">Qty</th>
                                <th class="py-3 px-3 text-right">Harga Beli Satuan</th>
                                <th class="py-3 px-3 text-right">Subtotal</th>
                                <th class="py-3 px-3.5 text-center">Status</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-white/5">
                            @forelse($historiPembelianData as $h)
                                <tr class="hover:bg-white/[0.02] transition-colors">
                                    <td class="py-3 px-3.5 text-ink-300 font-mono">{{ $h['tanggal'] }}</td>
                                    <td class="py-3 px-3 font-mono font-bold text-white">{{ $h['no_po'] }}</td>
                                    <td class="py-3 px-3 text-ink-200">
                                        <div class="font-semibold">{{ $h['supplier_nama'] }}</div>
                                        <div class="text-[10px] text-ink-500">{{ $h['supplier_telepon'] }}</div>
                                    </td>
                                    <td class="py-3 px-3 text-right font-bold text-white tabular-nums">{{ number_format($h['jumlah']) }}</td>
                                    <td class="py-3 px-3 text-right tabular-nums">
                                        <div class="font-bold text-up-mint">Rp {{ number_format($h['harga_beli'], 0, ',', '.') }}</div>
                                        @if(($h['trend'] ?? '') === 'naik')
                                            <div class="text-[10px] text-red-400 font-semibold flex items-center justify-end gap-0.5 mt-0.5">
                                                <span>▲ +{{ number_format($h['persentase'], 1) }}%</span>
                                                <span class="text-ink-500 text-[9px]">(+Rp {{ number_format($h['selisih'], 0, ',', '.') }})</span>
                                            </div>
                                        @elseif(($h['trend'] ?? '') === 'turun')
                                            <div class="text-[10px] text-emerald-400 font-semibold flex items-center justify-end gap-0.5 mt-0.5">
                                                <span>▼ {{ number_format($h['persentase'], 1) }}%</span>
                                                <span class="text-ink-500 text-[9px]">(-Rp {{ number_format(abs($h['selisih']), 0, ',', '.') }})</span>
                                            </div>
                                        @elseif(($h['trend'] ?? '') === 'tetap')
                                            <div class="text-[10px] text-ink-500 flex items-center justify-end gap-0.5 mt-0.5">
                                                <span>▬ Tetap</span>
                                            </div>
                                        @endif
                                    </td>
                                    <td class="py-3 px-3 text-right text-ink-200 tabular-nums">
                                        Rp {{ number_format($h['subtotal'], 0, ',', '.') }}
                                    </td>
                                    <td class="py-3 px-3.5 text-center">
                                        <x-prism.status-pill :status="str_replace('_','-',$h['status'])" />
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="7" class="py-12 text-center text-ink-400">
                                        Belum ada riwayat pembelian PO untuk produk ini.
                                    </td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>

                <!-- Footer Modal -->
                <div class="flex items-center justify-between pt-4 border-t border-white/10 mt-3">
                    <span class="text-[11px] text-ink-500">
                        Histori pembelian membantu verifikasi kewajaran penawaran harga supplier dan penyesuaian modal bergerak (moving average).
                    </span>
                    <button wire:click="tutupHistoriPembelian" class="px-5 py-2.5 rounded-xl bg-white/10 hover:bg-white/15 text-white font-semibold text-xs cursor-pointer">
                        Tutup
                    </button>
                </div>
            </div>
        </div>
    @endif

    {{-- [F1-4] Modal riwayat audit trail per PO --}}
    @include('partials.riwayat-modal')
</div>
