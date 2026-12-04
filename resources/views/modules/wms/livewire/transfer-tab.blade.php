<div class="ui-v2 space-y-4">
    {{-- Daftar Transfer Antar Gudang --}}
    <x-ui.data-table>
        <x-slot:thead>
            <tr>
                <th class="py-3 px-4">No. Transfer</th>
                <th class="py-3 px-4">Asal</th>
                <th class="py-3 px-4">Tujuan</th>
                <th class="py-3 px-4">Jumlah Item</th>
                <th class="py-3 px-4">Pengirim</th>
                <th class="py-3 px-4">Status</th>
                <th class="py-3 px-4">Aksi</th>
            </tr>
        </x-slot:thead>

        @forelse($transfers as $trf)
            <tr wire:key="trf-row-{{ $trf->id }}" class="hover:bg-up-bg-hover/60 transition-[background-color] duration-150 text-xs">
                <td class="py-3 px-4 font-mono font-bold text-up-text whitespace-nowrap">
                    <button
                        type="button"
                        wire:click="bukaDetail({{ $trf->id }})"
                        class="hover:text-up-primary hover:underline text-left font-mono font-bold cursor-pointer"
                    >
                        {{ $trf->no_transfer }}
                    </button>
                </td>
                <td class="py-3 px-4 text-up-text-secondary font-medium">{{ $trf->gudangAsal?->nama }}</td>
                <td class="py-3 px-4 text-up-text-secondary font-medium">{{ $trf->gudangTujuan?->nama }}</td>
                <td class="py-3 px-4 text-up-text font-bold tabular-nums whitespace-nowrap">{{ $trf->items->sum('jumlah') }} unit</td>
                <td class="py-3 px-4 text-up-text-secondary">
                    <span>{{ $trf->pengirim?->name }}</span>
                    @if($trf->approver && $trf->approver?->id !== $trf->user_pengirim_id)
                        <span class="block text-[11px] text-up-mint">disetujui {{ $trf->approver->name }}</span>
                    @endif
                </td>
                <td class="py-3 px-4">
                    <x-ui.badge :status="$trf->status" />
                </td>
                <td class="py-3 px-4 whitespace-nowrap">
                    <div class="flex items-center gap-1.5">
                        <button
                            type="button"
                            wire:click="bukaDetail({{ $trf->id }})"
                            class="min-h-[34px] px-2.5 py-1 rounded-lg bg-up-bg-muted hover:bg-up-bg-hover border border-up-border text-up-text font-semibold text-xs cursor-pointer"
                        >
                            Detail
                        </button>
                        @can('lihat-audit-log')
                            <button
                                type="button"
                                wire:click="bukaRiwayat('transfer', {{ $trf->id }})"
                                class="min-h-[34px] px-2.5 py-1 rounded-lg bg-up-bg-muted hover:bg-up-bg-hover border border-up-border text-up-text-secondary font-semibold text-[11px] cursor-pointer"
                            >
                                Riwayat
                            </button>
                        @endcan
                        @if($trf->status === 'draft')
                            <button
                                type="button"
                                wire:click="kirimTransfer({{ $trf->id }})"
                                class="min-h-[34px] px-3 py-1 rounded-lg bg-up-primary hover:bg-up-primary-dark text-white font-semibold text-xs cursor-pointer"
                            >
                                Kirim
                            </button>
                        @elseif($trf->status === 'dikirim')
                            <button
                                type="button"
                                wire:click="terimaTransfer({{ $trf->id }})"
                                class="min-h-[34px] px-3 py-1 rounded-lg bg-up-mint text-ink-950 font-bold text-xs cursor-pointer"
                            >
                                Konfirmasi Terima
                            </button>
                        @else
                            <span class="text-up-text-muted text-[11px]">Selesai</span>
                        @endif
                    </div>
                </td>
            </tr>
        @empty
            <tr>
                <td colspan="7" class="py-12 text-center">
                    <x-ui.empty-state
                        title="Belum Ada Riwayat Transfer"
                        description="Belum ada transaksi perpindahan stok antar cabang atau gudang."
                    />
                </td>
            </tr>
        @endforelse

        <x-slot:mobileCards>
            <div class="space-y-2.5 p-3">
                @forelse($transfers as $trf)
                    <div wire:key="trf-mob-{{ $trf->id }}" class="rounded-xl bg-up-bg-muted border border-up-border p-3.5 space-y-2.5">
                        <div class="flex items-start justify-between gap-2">
                            <div>
                                <button type="button" wire:click="bukaDetail({{ $trf->id }})" class="font-mono font-bold text-sm text-up-text hover:text-up-primary text-left cursor-pointer">
                                    {{ $trf->no_transfer }}
                                </button>
                                <p class="text-[11px] text-up-text-muted mt-0.5">
                                    {{ $trf->gudangAsal?->nama ?? '-' }} → {{ $trf->gudangTujuan?->nama ?? '-' }}
                                </p>
                            </div>
                            <x-ui.badge :status="$trf->status" />
                        </div>

                        <div class="flex items-center justify-between text-xs pt-2 border-t border-up-border">
                            <span class="text-up-text-secondary">{{ $trf->pengirim?->name ?? '-' }}</span>
                            <span class="font-bold tabular-nums text-up-text">{{ $trf->items->sum('jumlah') }} unit</span>
                        </div>

                        <div class="flex flex-wrap items-center gap-2 pt-1">
                            <button type="button" wire:click="bukaDetail({{ $trf->id }})" class="flex-1 min-h-[44px] rounded-xl bg-up-bg-surface border border-up-border text-up-text text-xs font-semibold cursor-pointer">
                                Detail
                            </button>
                            @if($trf->status === 'draft')
                                <button type="button" wire:click="kirimTransfer({{ $trf->id }})" class="flex-1 min-h-[44px] rounded-xl bg-up-primary text-white text-xs font-bold cursor-pointer">
                                    Kirim
                                </button>
                            @elseif($trf->status === 'dikirim')
                                <button type="button" wire:click="terimaTransfer({{ $trf->id }})" class="flex-1 min-h-[44px] rounded-xl bg-up-mint text-ink-950 text-xs font-bold cursor-pointer">
                                    Konfirmasi Terima
                                </button>
                            @endif
                        </div>
                    </div>
                @empty
                    <x-ui.empty-state title="Belum Ada Riwayat Transfer" description="Belum ada perpindahan stok antar gudang." />
                @endforelse
            </div>
        </x-slot:mobileCards>
    </x-ui.data-table>

    {{-- MODAL: BUAT TRANSFER BARU --}}
    @if($showTransferModal)
        <x-ui.modal wire:model.live="showTransferModal" title="Buat Transfer Antar Gudang" subtitle="Pindahkan stok fisik dari gudang asal ke gudang tujuan" maxWidth="2xl">
            <form
                id="form-buat-transfer"
                class="space-y-4"
                x-data="{
                    stokInfo: {{ \Illuminate\Support\Js::from($transferStokRows) }},
                    errors: {},
                    validasiStok() {
                        this.errors = {};
                        let ok = true;
                        this.$el.querySelectorAll('[data-trf-qty]').forEach(inp => {
                            const i = Number(inp.dataset.trfQty);
                            const qty = Number(inp.value) || 0;
                            const tersedia = this.stokInfo[i] ? Number(this.stokInfo[i].stok_tersedia) : 0;
                            if (qty > tersedia) {
                                this.errors[i] = 'Qty melebihi stok tersedia di gudang sumber (tersedia: ' + tersedia + ' unit)';
                                ok = false;
                            }
                        });
                        return ok;
                    }
                }"
                @submit.prevent="validasiStok() && $wire.saveTransfer()"
            >
                <div class="grid grid-cols-1 sm:grid-cols-2 gap-3 p-3.5 rounded-xl bg-up-bg-muted border border-up-border">
                    <div>
                        <label class="block text-xs font-semibold text-up-text-secondary mb-1.5">Gudang Asal (Pengirim)</label>
                        <select wire:model.live="transferGudangAsalId" class="w-full px-3 py-2.5 rounded-xl bg-up-bg-surface border border-up-border text-base sm:text-xs font-medium text-up-text min-h-[44px]">
                            <option value="">Pilih Gudang Asal...</option>
                            @foreach($gudangs as $g)
                                <option value="{{ $g->id }}">{{ $g->nama }} ({{ $g->kode }})</option>
                            @endforeach
                        </select>
                    </div>
                    <div>
                        <label class="block text-xs font-semibold text-up-text-secondary mb-1.5">Gudang Tujuan (Penerima)</label>
                        <select wire:model.live="transferGudangTujuanId" class="w-full px-3 py-2.5 rounded-xl bg-up-bg-surface border border-up-border text-base sm:text-xs font-medium text-up-text min-h-[44px]">
                            <option value="">Pilih Gudang Tujuan...</option>
                            @foreach($gudangs as $g)
                                <option value="{{ $g->id }}">{{ $g->nama }} ({{ $g->kode }})</option>
                            @endforeach
                        </select>
                    </div>
                </div>

                {{-- Scan Barcode Cepat --}}
                <div class="p-3.5 rounded-xl bg-up-primary/5 border border-up-primary/20 space-y-2.5">
                    <div class="flex flex-wrap items-center justify-between gap-2">
                        <span class="text-xs font-bold text-up-text">
                            Scan Barcode / Input Cepat ({{ count($transferItems) }} item · {{ collect($transferItems)->sum('jumlah') }} unit)
                        </span>
                        <div class="flex items-center gap-1.5">
                            <button
                                type="button"
                                @click="$dispatch('buka-pencarian-produk', { targetIndex: {{ count($transferItems) - 1 >= 0 ? count($transferItems) - 1 : 0 }}, context: 'transfer' })"
                                class="min-h-[36px] px-2.5 rounded-lg bg-up-bg-surface border border-up-border text-up-text text-xs font-semibold cursor-pointer"
                            >
                                Cari Katalog
                            </button>
                            <button
                                type="button"
                                wire:click="addTransferRow"
                                class="min-h-[36px] px-2.5 rounded-lg bg-up-primary/15 border border-up-primary/30 text-up-primary text-xs font-bold cursor-pointer"
                            >
                                + Baris
                            </button>
                        </div>
                    </div>

                    <div class="flex items-center gap-2">
                        <input
                            type="text"
                            wire:model="quickBarcodeInput"
                            wire:keydown.enter.prevent="scanBarcodeDirect(quickBarcodeInput)"
                            placeholder="Scan barcode atau ketik SKU lalu Enter..."
                            class="flex-1 px-3 py-2 rounded-xl bg-up-bg-surface border border-up-border text-base sm:text-xs text-up-text min-h-[44px]"
                        />
                        <button
                            type="button"
                            wire:click="scanBarcodeDirect(quickBarcodeInput)"
                            class="min-h-[44px] px-4 rounded-xl bg-up-primary text-white text-xs font-bold cursor-pointer shrink-0"
                        >
                            Tambah
                        </button>
                        <button
                            type="button"
                            @click="window.uteBarcode?.openCameraScanner && window.uteBarcode.openCameraScanner({ title: 'Scan Barcode Transfer', continuous: true, onScan: (code) => { $wire.scanBarcodeDirect(code); } })"
                            class="min-h-[44px] px-3 rounded-xl bg-up-bg-surface border border-up-border text-up-primary text-xs font-bold cursor-pointer shrink-0"
                            title="Scan Barcode Kamera"
                        >
                            Kamera
                        </button>
                    </div>
                </div>

                {{-- Daftar Item --}}
                <div class="space-y-3 max-h-72 overflow-y-auto pr-1">
                    @foreach($transferItems as $index => $row)
                        @php $trfInfo = $transferStokRows[$index] ?? null; @endphp
                        <div class="p-3 rounded-xl bg-up-bg-muted border border-up-border space-y-2.5" wire:key="trf-item-{{ $index }}">
                            <div class="flex flex-col sm:flex-row gap-2 sm:items-center">
                                <div class="flex-1 relative">
                                    <input
                                        type="text"
                                        wire:model="transferItems.{{ $index }}.produk_nama"
                                        @click="$dispatch('buka-pencarian-produk', { targetIndex: {{ $index }}, context: 'transfer' })"
                                        class="w-full px-3 py-2 rounded-xl bg-up-bg-surface border border-up-border text-base sm:text-xs text-up-text min-h-[44px] cursor-pointer"
                                        placeholder="Klik untuk cari produk..."
                                        readonly
                                    >
                                </div>

                                <div class="w-full sm:w-36">
                                    <select wire:model="transferItems.{{ $index }}.rak_id" class="w-full px-3 py-2 rounded-xl bg-up-bg-surface border border-up-border text-base sm:text-xs text-up-text min-h-[44px]">
                                        <option value="">Rak Tujuan...</option>
                                        @foreach($raks as $rk)
                                            @if($rk->gudang_id == $transferGudangTujuanId)
                                                <option value="{{ $rk->id }}">{{ $rk->kode }}</option>
                                            @endif
                                        @endforeach
                                    </select>
                                </div>

                                <div class="flex items-center justify-between sm:justify-start gap-2">
                                    <div class="inline-flex items-center bg-up-bg-surface border border-up-border rounded-xl p-0.5">
                                        <button type="button" wire:click="kurangJumlahItem({{ $index }})" class="w-10 h-10 sm:w-8 sm:h-8 rounded-lg hover:bg-up-bg-hover text-up-text font-bold text-sm cursor-pointer">-</button>
                                        <input type="number" wire:model.live="transferItems.{{ $index }}.jumlah" data-trf-qty="{{ $index }}" min="1" class="w-14 px-1 py-1 bg-transparent text-base sm:text-xs font-bold text-center tabular-nums text-up-text focus:outline-none" />
                                        <button type="button" wire:click="tambahJumlahItem({{ $index }})" class="w-10 h-10 sm:w-8 sm:h-8 rounded-lg hover:bg-up-bg-hover text-up-text font-bold text-sm cursor-pointer">+</button>
                                    </div>

                                    <button type="button" wire:click="removeTransferRow({{ $index }})" class="min-h-[40px] min-w-[40px] p-2 text-up-red hover:bg-up-red/10 rounded-xl cursor-pointer flex items-center justify-center" title="Hapus Baris">
                                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="1.75" aria-hidden="true">
                                            <path stroke-linecap="round" stroke-linejoin="round" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16" />
                                        </svg>
                                    </button>
                                </div>
                            </div>

                            <div class="grid grid-cols-3 gap-2 text-[11px] text-up-text-secondary">
                                <div class="rounded-lg bg-up-bg-surface px-2.5 py-1.5 border border-up-border">
                                    <span class="text-up-text-muted block">Stok Asal</span>
                                    <strong class="text-up-text tabular-nums">{{ $trfInfo ? $trfInfo['stok_sumber'] . ' unit' : '-' }}</strong>
                                </div>
                                <div class="rounded-lg bg-up-bg-surface px-2.5 py-1.5 border border-up-border">
                                    <span class="text-up-text-muted block">Tersedia</span>
                                    <strong class="text-up-mint tabular-nums">{{ $trfInfo ? $trfInfo['stok_tersedia'] . ' unit' : '-' }}</strong>
                                </div>
                                <div class="rounded-lg bg-up-bg-surface px-2.5 py-1.5 border border-up-border">
                                    <span class="text-up-text-muted block">Est. Tujuan</span>
                                    <strong class="text-up-text tabular-nums">{{ $trfInfo ? ($trfInfo['stok_tujuan'] . ' + ' . $row['jumlah'] . ' = ' . $trfInfo['estimasi_tujuan']) : '-' }}</strong>
                                </div>
                            </div>

                            <span x-show="errors['{{ $index }}']" x-text="errors['{{ $index }}']" class="block text-[11px] font-bold text-up-red"></span>
                            @error('transferItems.' . $index . '.jumlah') <span class="block text-[11px] font-bold text-up-red">{{ $message }}</span> @enderror
                        </div>
                    @endforeach
                </div>

                <div>
                    <label class="block text-xs font-semibold text-up-text-secondary mb-1.5">Catatan Pengiriman</label>
                    <textarea wire:model="transferCatatan" rows="2" placeholder="Misal: Restok darurat LCD iPhone 13..." class="w-full px-3 py-2 rounded-xl bg-up-bg-muted border border-up-border text-base sm:text-xs text-up-text"></textarea>
                </div>
            </form>

            <x-slot:footer>
                <button type="button" wire:click="$set('showTransferModal', false)" class="min-h-[44px] px-4 py-2 rounded-xl bg-up-bg-muted border border-up-border text-up-text font-semibold text-xs cursor-pointer">
                    Batal
                </button>
                <button type="submit" form="form-buat-transfer" class="min-h-[44px] px-5 py-2 rounded-xl bg-up-primary text-white font-bold text-xs cursor-pointer">
                    Simpan Draft Transfer
                </button>
            </x-slot:footer>
        </x-ui.modal>
    @endif

    {{-- MODAL: DETAIL TRANSFER & MUTASI STOK --}}
    @if($showDetailModal && $selectedTransfer)
        <x-ui.modal wire:model.live="showDetailModal" title="{{ $selectedTransfer->no_transfer }}" maxWidth="4xl">
            <div class="space-y-5">
                <div class="flex items-center justify-between gap-2">
                    <x-ui.badge :status="$selectedTransfer->status" />
                    @if($selectedTransfer->catatan)
                        <span class="text-xs text-up-text-secondary">Catatan: {{ $selectedTransfer->catatan }}</span>
                    @endif
                </div>

                <div class="grid grid-cols-2 sm:grid-cols-4 gap-3 text-xs">
                    <div class="p-3 rounded-xl bg-up-bg-muted border border-up-border">
                        <span class="text-up-text-muted block text-[11px]">Gudang Asal</span>
                        <strong class="text-up-text">{{ $selectedTransfer->gudangAsal?->nama ?? '-' }}</strong>
                    </div>
                    <div class="p-3 rounded-xl bg-up-bg-muted border border-up-border">
                        <span class="text-up-text-muted block text-[11px]">Gudang Tujuan</span>
                        <strong class="text-up-text">{{ $selectedTransfer->gudangTujuan?->nama ?? '-' }}</strong>
                    </div>
                    <div class="p-3 rounded-xl bg-up-bg-muted border border-up-border">
                        <span class="text-up-text-muted block text-[11px]">Pengirim</span>
                        <strong class="text-up-text">{{ $selectedTransfer->pengirim?->name ?? '-' }}</strong>
                        @if($selectedTransfer->tanggal_kirim)
                            <span class="text-[11px] text-up-text-muted block">{{ $selectedTransfer->tanggal_kirim->format('d/m/Y H:i') }}</span>
                        @endif
                    </div>
                    <div class="p-3 rounded-xl bg-up-bg-muted border border-up-border">
                        <span class="text-up-text-muted block text-[11px]">Penerima</span>
                        <strong class="text-up-text">{{ $selectedTransfer->penerima?->name ?? '-' }}</strong>
                        @if($selectedTransfer->tanggal_terima)
                            <span class="text-[11px] text-up-text-muted block">{{ $selectedTransfer->tanggal_terima->format('d/m/Y H:i') }}</span>
                        @endif
                    </div>
                </div>

                <div>
                    <h4 class="text-xs font-bold text-up-text uppercase tracking-wider mb-2">Item Sparepart yang Ditransfer</h4>
                    <div class="rounded-xl border border-up-border overflow-x-auto">
                        <table class="w-full text-xs text-left">
                            <thead class="bg-up-bg-muted text-up-text-muted text-[11px] font-semibold border-b border-up-border">
                                <tr>
                                    <th class="p-3">Produk</th>
                                    <th class="p-3">SKU / Varian</th>
                                    <th class="p-3">Rak Tujuan</th>
                                    <th class="p-3 text-right">Jumlah</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-up-border">
                                @foreach($selectedTransfer->items as $item)
                                    <tr>
                                        <td class="p-3 font-medium text-up-text">{{ $item->produk?->nama ?? '-' }}</td>
                                        <td class="p-3 text-up-text-secondary font-mono text-[11px]">
                                            {{ $item->skuVariant?->sku ?? '-' }}
                                            @if($item->skuVariant?->nama_varian)
                                                <span>({{ $item->skuVariant->nama_varian }})</span>
                                            @endif
                                        </td>
                                        <td class="p-3 text-up-text-secondary">{{ $item->rak?->kode ?? '-' }}</td>
                                        <td class="p-3 text-right font-bold text-up-text tabular-nums">{{ $item->jumlah }} unit</td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                </div>

                <div>
                    <div class="flex items-center justify-between mb-2">
                        <h4 class="text-xs font-bold text-up-text uppercase tracking-wider">Audit Mutasi Stok (StokLog)</h4>
                        <span class="text-[11px] text-up-text-muted">{{ $mutasiLogs->count() }} mutasi tercatat</span>
                    </div>

                    @if($mutasiLogs->isEmpty())
                        <div class="p-4 rounded-xl bg-up-bg-muted border border-up-border text-center text-xs text-up-text-muted">
                            Belum ada pergerakan stok tercatat (status draft / belum dikirim).
                        </div>
                    @else
                        <div class="rounded-xl border border-up-border overflow-x-auto">
                            <table class="w-full text-xs text-left">
                                <thead class="bg-up-bg-muted text-up-text-muted text-[11px] font-semibold border-b border-up-border">
                                    <tr>
                                        <th class="p-3">Waktu</th>
                                        <th class="p-3">Gudang</th>
                                        <th class="p-3">Produk</th>
                                        <th class="p-3">Jenis</th>
                                        <th class="p-3 text-center">Sebelum</th>
                                        <th class="p-3 text-center">Perubahan</th>
                                        <th class="p-3 text-center">Setelah</th>
                                        <th class="p-3">User</th>
                                    </tr>
                                </thead>
                                <tbody class="divide-y divide-up-border">
                                    @foreach($mutasiLogs as $log)
                                        <tr>
                                            <td class="p-3 text-up-text-muted whitespace-nowrap">{{ $log->created_at->format('d/m/Y H:i') }}</td>
                                            <td class="p-3 text-up-text-secondary">{{ $log->gudang?->nama ?? '-' }}</td>
                                            <td class="p-3 text-up-text font-medium">{{ $log->produk?->nama ?? '-' }}</td>
                                            <td class="p-3">
                                                <x-ui.badge variant="{{ $log->jenis === 'transfer_masuk' ? 'mint' : 'primary' }}" size="xs">
                                                    {{ $log->jenis === 'transfer_masuk' ? 'Transfer Masuk (+)' : 'Transfer Keluar (-)' }}
                                                </x-ui.badge>
                                            </td>
                                            <td class="p-3 text-center tabular-nums text-up-text-secondary">{{ $log->jumlah_sebelum }}</td>
                                            <td class="p-3 text-center tabular-nums font-bold {{ $log->perubahan > 0 ? 'text-up-mint' : 'text-up-red' }}">
                                                {{ $log->perubahan > 0 ? "+{$log->perubahan}" : $log->perubahan }}
                                            </td>
                                            <td class="p-3 text-center tabular-nums font-bold text-up-text">{{ $log->jumlah_setelah }}</td>
                                            <td class="p-3 text-up-text-muted">{{ $log->user?->name ?? '-' }}</td>
                                        </tr>
                                    @endforeach
                                </tbody>
                            </table>
                        </div>
                    @endif
                </div>
            </div>

            <x-slot:footer>
                <button type="button" wire:click="tutupDetail" class="min-h-[44px] px-5 py-2 rounded-xl bg-up-bg-muted border border-up-border text-up-text font-semibold text-xs cursor-pointer">
                    Tutup
                </button>
            </x-slot:footer>
        </x-ui.modal>
    @endif

    @include('partials.riwayat-modal')
</div>
