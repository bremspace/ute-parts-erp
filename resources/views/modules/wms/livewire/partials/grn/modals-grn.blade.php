{{-- MODAL: INPUT GRN --}}
@if($showGrnModal)
    <x-ui.modal wire:model.live="showGrnModal" title="Input GRN (Penerimaan Barang)" subtitle="Scan barcode atau input kuantitas fisik yang diterima" maxWidth="3xl">
        <div
            class="space-y-4"
            x-data="{
                init() {
                    window.addEventListener('focus-grn-scan-input', () => {
                        $nextTick(() => { $refs.grnSearchInput?.focus(); });
                    });
                    window.addEventListener('focus-active-grn-qty', () => {
                        $nextTick(() => {
                            if ($refs.activeGrnQtyInput) {
                                $refs.activeGrnQtyInput.focus();
                                $refs.activeGrnQtyInput.select();
                            }
                        });
                    });
                }
            }"
        >
            {{-- Pencarian & Scan Barcode --}}
            <div class="p-3.5 rounded-xl bg-up-bg-muted border border-up-border space-y-2.5">
                <div class="flex flex-wrap items-center justify-between gap-2">
                    <span class="text-xs font-bold text-up-text">Pencarian Cepat &amp; Scan Barcode PO</span>
                    <button type="button" wire:click="terimaSemuaItem" class="min-h-[34px] px-3 py-1 rounded-lg bg-up-mint/15 hover:bg-up-mint/25 border border-up-mint/30 text-up-mint text-xs font-bold cursor-pointer">
                        Terima Semua Lengkap (Max)
                    </button>
                </div>

                <div class="flex flex-col sm:flex-row items-stretch sm:items-center gap-2">
                    <div class="relative flex-1">
                        <input
                            type="text"
                            x-ref="grnSearchInput"
                            wire:model.live.debounce.250ms="barcodeInput"
                            wire:keydown.enter.prevent="prosesBarcode"
                            placeholder="Scan barcode atau ketik nama part / SKU PO..."
                            class="w-full px-3.5 pr-9 py-2.5 rounded-xl bg-up-bg-surface border border-up-border text-base sm:text-xs text-up-text min-h-[44px]"
                            autofocus
                        />
                        @if(!empty($barcodeInput))
                            <button type="button" wire:click="$set('barcodeInput', '')" aria-label="Hapus barcode" class="absolute inset-y-0 right-2.5 flex items-center text-up-text-muted hover:text-up-text cursor-pointer">&times;</button>
                        @endif
                    </div>
                    <button type="button" wire:click="prosesBarcode" class="min-h-[44px] px-4 rounded-xl bg-up-primary text-white text-xs font-bold cursor-pointer shrink-0">
                        Pilih / Hitung
                    </button>
                    <button
                        type="button"
                        @click="window.uteBarcode?.openCameraScanner && window.uteBarcode.openCameraScanner({ title: 'Scan Barcode GRN', continuous: true, onScan: (code) => { $wire.scanBarcodeDirect(code); } })"
                        class="min-h-[44px] px-3.5 rounded-xl bg-up-bg-surface border border-up-border text-up-mint text-xs font-bold cursor-pointer shrink-0"
                    >
                        Scan Kamera
                    </button>
                </div>
            </div>

            {{-- Panel Item Aktif --}}
            @if($activeItemIndex !== null && isset($grnForm['item_qty'][$activeItemIndex]))
                @php
                    $activeItem = $grnForm['item_qty'][$activeItemIndex];
                    $actPoQ = (int) ($activeItem['qty_po'] ?? 0);
                    $actRcvQ = (int) ($activeItem['qty_received'] ?? 0);
                @endphp
                <div class="p-4 rounded-2xl bg-up-primary/10 border border-up-primary/30 space-y-3">
                    <div class="flex items-start justify-between gap-3 pb-2.5 border-b border-up-primary/20">
                        <div>
                            <x-ui.badge variant="primary" size="xs">Produk Aktif Diterima #{{ $activeItemIndex + 1 }}</x-ui.badge>
                            <h4 class="text-sm sm:text-base font-bold text-up-text mt-1">{{ $activeItem['produk_nama'] }}</h4>
                            <p class="text-[11px] font-mono text-up-text-secondary mt-0.5">
                                PO: {{ $actPoQ }} {{ $activeItem['satuan'] ?? 'pcs' }}
                                @if(!empty($activeItem['sku'])) · SKU: {{ $activeItem['sku'] }} @endif
                            </p>
                        </div>
                        <button type="button" wire:click="lewatiActiveGrn" aria-label="Lewati item" class="p-1.5 text-up-text-muted hover:text-up-text cursor-pointer">&times;</button>
                    </div>

                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                        <div>
                            <label class="block text-xs font-semibold text-up-text-secondary mb-1">Lokasi Rak Simpan</label>
                            <select wire:model="grnForm.item_qty.{{ $activeItemIndex }}.rak_id" class="w-full px-3 py-2 rounded-xl bg-up-bg-surface border border-up-border text-base sm:text-xs font-mono text-up-text min-h-[44px]">
                                <option value="">— Tanpa Rak —</option>
                                @foreach($gudangRaks as $r)
                                    <option value="{{ $r['id'] }}">{{ $r['nama'] }} ({{ $r['kode'] }})</option>
                                @endforeach
                            </select>
                        </div>
                        <div>
                            <label class="block text-xs font-semibold text-up-text-secondary mb-1">Qty Diterima (Maks {{ $actPoQ }})</label>
                            <div class="flex items-center gap-2">
                                <div class="inline-flex items-center bg-up-bg-surface border border-up-primary/30 rounded-xl p-0.5">
                                    <button type="button" wire:click="kurangActiveQtyGrn" class="w-11 h-11 rounded-lg hover:bg-up-bg-hover text-up-text font-bold text-base cursor-pointer">-</button>
                                    <input type="number" min="0" max="{{ $actPoQ }}" x-ref="activeGrnQtyInput" wire:model.live="activeItemQty" wire:keydown.enter.prevent="simpanDanLanjutGrn" class="w-20 px-2 py-1 bg-transparent text-center text-lg font-bold text-up-text tabular-nums focus:outline-none" />
                                    <button type="button" wire:click="tambahActiveQtyGrn" class="w-11 h-11 rounded-lg hover:bg-up-bg-hover text-up-text font-bold text-base cursor-pointer">+</button>
                                </div>
                                <button type="button" wire:click="setActiveItemLengkap" class="min-h-[44px] px-3 rounded-xl bg-up-mint/15 text-up-mint font-bold text-xs cursor-pointer">
                                    Full
                                </button>
                            </div>
                        </div>
                    </div>

                    @if($activeItem['sn_flag'] ?? false)
                        <div>
                            <label class="block text-[11px] font-bold text-up-accent uppercase mb-1">
                                Nomor Seri SN ({{ count(array_filter(preg_split('/[\r\n,]+/', (string) ($activeItem['sn'] ?? '')))) }} / {{ $actRcvQ }})
                            </label>
                            <textarea wire:model="grnForm.item_qty.{{ $activeItemIndex }}.sn" rows="2" placeholder="Scan atau tempel serial number..." class="w-full px-3 py-2 rounded-xl bg-up-bg-surface border border-up-border text-base sm:text-xs font-mono text-up-text"></textarea>
                        </div>
                    @endif

                    <div class="flex justify-end gap-2">
                        <button type="button" wire:click="lewatiActiveGrn" class="min-h-[40px] px-3.5 rounded-xl bg-up-bg-surface border border-up-border text-up-text-secondary text-xs font-semibold cursor-pointer">Lewati</button>
                        <button type="button" wire:click="simpanDanLanjutGrn" class="min-h-[40px] px-4 rounded-xl bg-up-primary text-white font-bold text-xs cursor-pointer">Simpan &amp; Lanjut (Enter)</button>
                    </div>
                </div>
            @endif

            {{-- Daftar Sparepart GRN --}}
            <div class="text-xs font-bold text-up-text">Sparepart GRN</div>
            <div class="space-y-2.5 max-h-72 overflow-y-auto pr-1">
                @foreach($grnForm['item_qty'] as $idx => $item)
                    @php
                        $poQ = (int) ($item['qty_po'] ?? 0);
                        $rcvQ = (int) ($item['qty_received'] ?? 0);
                        $isFull = $rcvQ >= $poQ && $poQ > 0;
                    @endphp
                    <div wire:key="grn-item-{{ $idx }}" class="p-3 rounded-xl bg-up-bg-muted border {{ $activeItemIndex === $idx ? 'border-up-primary' : 'border-up-border' }} space-y-2.5 text-xs">
                        <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-2">
                            <div class="min-w-0">
                                <div class="flex flex-wrap items-center gap-1.5">
                                    <button type="button" wire:click="pilihItemGrn({{ $idx }})" class="px-2 py-1 rounded-lg bg-up-primary/15 text-up-primary text-[11px] font-bold cursor-pointer">Pilih</button>
                                    <span class="font-bold text-up-text">{{ $item['produk_nama'] ?? ('#' . $item['produk_id']) }}</span>
                                    @if($isFull)
                                        <x-ui.badge variant="mint" size="xs" :dot="false">Lengkap</x-ui.badge>
                                    @elseif($rcvQ > 0)
                                        <x-ui.badge variant="amber" size="xs" :dot="false">Parsial</x-ui.badge>
                                    @endif
                                </div>
                                <p class="text-[11px] font-mono text-up-text-muted mt-0.5">PO: {{ $poQ }} {{ $item['satuan'] ?? 'pcs' }}</p>
                            </div>

                            <div class="flex flex-wrap items-center gap-2">
                                @cansee('harga_beli')
                                    <input type="number" min="0" step="100" wire:model.live.debounce.300ms="grnForm.item_qty.{{ $idx }}.harga_beli" class="w-28 px-2.5 py-2 rounded-lg bg-up-bg-surface border border-up-border text-base sm:text-xs tabular-nums text-right text-up-text" placeholder="Harga" />
                                @endcansee

                                <select wire:model="grnForm.item_qty.{{ $idx }}.rak_id" class="w-32 px-2.5 py-2 rounded-lg bg-up-bg-surface border border-up-border text-base sm:text-xs font-mono text-up-text">
                                    <option value="">— Rak —</option>
                                    @foreach($gudangRaks as $r)
                                        <option value="{{ $r['id'] }}">{{ $r['nama'] }} ({{ $r['kode'] }})</option>
                                    @endforeach
                                </select>

                                <div class="inline-flex items-center gap-1 bg-up-bg-surface border border-up-border rounded-lg p-0.5">
                                    <button type="button" wire:click="tambahQtyItem({{ $idx }}, -1)" class="w-9 h-9 sm:w-7 sm:h-7 rounded text-up-text font-bold cursor-pointer">-</button>
                                    <input type="number" min="0" max="{{ $poQ }}" wire:model.live="grnForm.item_qty.{{ $idx }}.qty_received" class="w-14 px-1 py-1 bg-transparent text-base sm:text-xs tabular-nums text-center font-bold text-up-text" />
                                    <button type="button" wire:click="tambahQtyItem({{ $idx }}, 1)" class="w-9 h-9 sm:w-7 sm:h-7 rounded text-up-primary font-bold cursor-pointer">+</button>
                                    <button type="button" wire:click="setItemLengkap({{ $idx }})" class="px-2 py-1 text-[11px] font-bold text-up-mint cursor-pointer">Full</button>
                                </div>
                            </div>
                        </div>

                        @cansee('harga_beli')
                            @php
                                $previewHb = $this->hitungPreviewHargaBeli($item);
                                $previewHj = $this->hitungPreviewHargaJual($item, $previewHb);
                                $evalMargin = $this->evaluasiMarginItem($item);
                                $skemaHj = $item['skema_harga_jual'] ?? 'default_margin';
                            @endphp
                            <div class="p-2.5 rounded-xl bg-up-bg-surface border border-up-border space-y-2">
                                <div class="flex flex-wrap items-center justify-between gap-2 text-[11px]">
                                    <span class="font-bold text-up-text">Skema Harga Master Produk</span>
                                    <div class="flex flex-wrap items-center gap-3">
                                        <label class="inline-flex items-center gap-1 cursor-pointer"><input type="radio" value="average" wire:model.live="grnForm.item_qty.{{ $idx }}.opsi_harga_beli"> Moving Avg</label>
                                        <label class="inline-flex items-center gap-1 cursor-pointer"><input type="radio" value="tertinggi" wire:model.live="grnForm.item_qty.{{ $idx }}.opsi_harga_beli"> Tertinggi</label>
                                        <label class="inline-flex items-center gap-1 cursor-pointer"><input type="radio" value="manual" wire:model.live="grnForm.item_qty.{{ $idx }}.opsi_harga_beli"> Manual</label>
                                    </div>
                                </div>

                                <div class="flex flex-wrap items-center justify-between gap-2 pt-2 border-t border-up-border text-[11px]">
                                    <div class="flex flex-wrap items-center gap-2">
                                        <label class="inline-flex items-center gap-1 cursor-pointer"><input type="radio" value="default_margin" wire:model.live="grnForm.item_qty.{{ $idx }}.skema_harga_jual"> Margin Default</label>
                                        <label class="inline-flex items-center gap-1 cursor-pointer"><input type="radio" value="persen" wire:model.live="grnForm.item_qty.{{ $idx }}.skema_harga_jual"> Persen %</label>
                                        <label class="inline-flex items-center gap-1 cursor-pointer"><input type="radio" value="manual" wire:model.live="grnForm.item_qty.{{ $idx }}.skema_harga_jual"> Nominal Manual</label>
                                    </div>
                                    <div class="font-mono tabular-nums">
                                        HPP: <strong class="text-up-text">Rp {{ number_format($previewHb, 0, ',', '.') }}</strong> · Jual: <strong class="text-up-mint">Rp {{ number_format($previewHj, 0, ',', '.') }}</strong>
                                    </div>
                                </div>

                                @if($skemaHj === 'persen')
                                    <input type="number" step="0.5" min="0" wire:model.live.debounce.300ms="grnForm.item_qty.{{ $idx }}.persen_margin_custom" placeholder="Persentase margin (%)" class="w-full px-3 py-1.5 rounded-lg bg-up-bg-muted border border-up-border text-xs text-up-text" />
                                @elseif($skemaHj === 'manual')
                                    <input type="number" step="100" min="0" wire:model.live.debounce.300ms="grnForm.item_qty.{{ $idx }}.harga_jual_custom" placeholder="Harga jual retail baru (Rp)" class="w-full px-3 py-1.5 rounded-lg bg-up-bg-muted border border-up-border text-xs text-up-text" />
                                @endif

                                @if(($evalMargin['status'] ?? 'aman') === 'bahaya')
                                    <p class="text-[11px] text-up-red font-semibold">Peringatan Rugi: {{ $evalMargin['pesan'] ?? 'Harga jual di bawah modal.' }}</p>
                                @elseif(($evalMargin['status'] ?? 'aman') === 'peringatan')
                                    <p class="text-[11px] text-up-amber font-semibold">Margin Tipis: {{ $evalMargin['pesan'] ?? '' }}</p>
                                @endif
                            </div>
                        @endcansee

                        @if($item['sn_flag'] ?? false)
                            <div>
                                <label class="block text-[11px] font-bold text-up-accent uppercase mb-1">
                                    Nomor Seri ({{ count(array_filter(preg_split('/[\r\n,]+/', (string) ($item['sn'] ?? '')))) }} / {{ $rcvQ }})
                                </label>
                                <textarea wire:model="grnForm.item_qty.{{ $idx }}.sn" rows="2" placeholder="Scan atau tempel serial number..." class="w-full px-3 py-1.5 rounded-lg bg-up-bg-surface border border-up-border text-base sm:text-xs font-mono text-up-text"></textarea>
                            </div>
                        @endif
                    </div>
                @endforeach
            </div>

            @if(!empty($grnForm['is_cash']))
                <div class="p-3.5 rounded-xl bg-up-mint/10 border border-up-mint/25 space-y-2.5 text-xs">
                    <span class="font-bold text-up-mint block uppercase">Konfirmasi Pembayaran PO Tunai</span>
                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                        <div class="p-2.5 rounded-xl bg-up-bg-surface border border-up-border">
                            <span class="text-[11px] text-up-text-muted block">Petugas Pembayar</span>
                            <strong class="text-up-text">{{ auth()->user()?->name ?? 'User Aktif' }}</strong>
                        </div>
                        <div>
                            <label class="block text-[11px] font-semibold text-up-text-secondary mb-1">Sumber Kas / Bank *</label>
                            <select wire:model.live="grnForm.akun_kas_bank" class="w-full px-3 py-2 rounded-xl bg-up-bg-surface border border-up-border text-base sm:text-xs text-up-text min-h-[40px]" required>
                                @forelse($akunKasBankList ?? [] as $ak)
                                    <option value="{{ $ak->kode }}">[{{ $ak->kode }}] {{ $ak->nama }} — Rp {{ number_format($ak->saldo_aktual ?? 0, 0, ',', '.') }}</option>
                                @empty
                                    <option value="" disabled selected>Saldo kas/bank belum mencukupi</option>
                                @endforelse
                            </select>
                        </div>
                    </div>
                </div>
            @endif

            <div>
                <label class="block text-xs font-semibold text-up-text-secondary mb-1">Catatan Penerimaan</label>
                <textarea wire:model="grnForm.catatan" rows="2" placeholder="Opsional — nomor surat jalan atau catatan selisih" class="w-full px-3 py-2 rounded-xl bg-up-bg-muted border border-up-border text-base sm:text-xs text-up-text"></textarea>
            </div>
        </div>

        <x-slot:footer>
            @php
                $isCash = !empty($grnForm['is_cash']);
                $isOtoritas = \App\Modules\Wms\Services\GrnService::userBolehOtorisasiKas(auth()->user());
            @endphp
            <button type="button" wire:click="cancelGrnModal" class="min-h-[44px] px-4 py-2 rounded-xl bg-up-bg-muted border border-up-border text-up-text font-semibold text-xs cursor-pointer">
                Batal
            </button>
            <button type="button" wire:click="simpanGrn" class="min-h-[44px] px-5 py-2 rounded-xl bg-up-primary text-white font-bold text-xs cursor-pointer">
                {{ ($isCash && !$isOtoritas) ? 'Ajukan Approval GRN' : 'Simpan & Terima GRN' }}
            </button>
        </x-slot:footer>
    </x-ui.modal>
@endif

{{-- MODAL: DETAIL GRN --}}
@if($detailGrn)
    <x-ui.modal :show="true" title="{{ $detailGrn->no_grn }}" subtitle="PO: {{ $detailGrn->purchaseOrder?->no_po ?? '-' }} · Penerima: {{ $detailGrn->user?->name ?? '-' }}" maxWidth="2xl" x-on:close-modal.window="$wire.tutupDetailGrn()">
        <div class="space-y-4">
            <div class="grid grid-cols-1 sm:grid-cols-3 gap-3 text-xs">
                <div class="p-3 rounded-xl bg-up-bg-muted border border-up-border">
                    <span class="text-[11px] text-up-text-muted block">Supplier</span>
                    <strong class="text-up-text">{{ $detailGrn->purchaseOrder?->supplier?->nama ?? '-' }}</strong>
                </div>
                <div class="p-3 rounded-xl bg-up-bg-muted border border-up-border">
                    <span class="text-[11px] text-up-text-muted block">Gudang &amp; Total HPP</span>
                    <strong class="text-up-text block">{{ $detailGrn->gudang?->nama ?? '-' }}</strong>
                    @cansee('harga_beli')
                        <span class="text-up-mint font-bold tabular-nums">Rp {{ number_format((float) $detailGrn->total_hpp, 0, ',', '.') }}</span>
                    @endcansee
                </div>
                <div class="p-3 rounded-xl bg-up-bg-muted border border-up-border">
                    <span class="text-[11px] text-up-text-muted block">Pembayaran</span>
                    <strong class="text-up-text">{{ $detailGrn->purchaseOrder?->metode_bayar === 'tunai' ? 'TUNAI LANGSUNG' : 'KREDIT / TEMPO' }}</strong>
                </div>
            </div>

            <div class="rounded-xl border border-up-border overflow-x-auto">
                <table class="w-full text-left text-xs">
                    <thead class="bg-up-bg-muted text-up-text-muted font-semibold border-b border-up-border">
                        <tr>
                            <th class="py-2 px-3">Produk</th>
                            <th class="py-2 px-3 text-center">Qty PO</th>
                            <th class="py-2 px-3 text-center">Qty Diterima</th>
                            <th class="py-2 px-3 text-center">Status</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-up-border">
                        @foreach($detailGrn->item_qty_received ?? [] as $item)
                            <tr>
                                <td class="py-2 px-3 font-semibold text-up-text">{{ $item['produk_nama'] ?? ('Produk #' . $item['produk_id']) }}</td>
                                <td class="py-2 px-3 text-center tabular-nums text-up-text-secondary">{{ $item['qty_po'] ?? '-' }} {{ $item['satuan'] ?? 'pcs' }}</td>
                                <td class="py-2 px-3 text-center tabular-nums font-bold text-up-text">{{ $item['qty_received'] ?? 0 }} {{ $item['satuan'] ?? 'pcs' }}</td>
                                <td class="py-2 px-3 text-center"><x-ui.badge variant="{{ ($item['status'] ?? '') === 'lengkap' ? 'mint' : 'amber' }}" size="xs">{{ $item['status'] ?? 'selisih' }}</x-ui.badge></td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </div>

        <x-slot:footer>
            <div class="flex items-center justify-between gap-2 w-full">
                <a href="{{ route('wms.grn.print', $detailGrn->id) }}" target="_blank" class="min-h-[44px] inline-flex items-center px-4 py-2 rounded-xl bg-up-primary text-white font-bold text-xs">
                    Cetak Bukti GRN (A5)
                </a>
                <button type="button" wire:click="tutupDetailGrn" class="min-h-[44px] px-4 py-2 rounded-xl bg-up-bg-muted border border-up-border text-up-text font-semibold text-xs cursor-pointer">
                    Tutup
                </button>
            </div>
        </x-slot:footer>
    </x-ui.modal>
@endif

{{-- MODAL: KONFIRMASI SETUJUI GRN --}}
@if($showConfirmDialog)
    <x-ui.modal wire:model.live="showConfirmDialog" title="{{ $confirmTitle }}" maxWidth="md">
        <div class="space-y-4 text-xs">
            <p class="text-up-text-secondary leading-relaxed">{{ $confirmText }}</p>
            <div class="p-3 rounded-xl bg-up-bg-muted border border-up-border">
                <label class="block font-semibold text-up-text mb-1.5">Akun Kas Pembayaran</label>
                <select wire:model.live="confirmAkunKasBank" class="w-full px-3 py-2 rounded-xl bg-up-bg-surface border border-up-border text-base sm:text-xs text-up-text min-h-[44px]">
                    @foreach($semuaKasBankList ?? $akunKasBankList ?? [] as $ak)
                        <option value="{{ $ak->kode }}">[{{ $ak->kode }}] {{ $ak->nama }} — Rp {{ number_format($ak->saldo_aktual ?? 0, 0, ',', '.') }}</option>
                    @endforeach
                </select>
            </div>
        </div>
        <x-slot:footer>
            <button type="button" wire:click="tutupKonfirmasi" class="min-h-[44px] px-4 py-2 rounded-xl bg-up-bg-muted border border-up-border text-up-text font-semibold text-xs cursor-pointer">Batal</button>
            <button type="button" wire:click="setujuiGrn({{ $confirmGrnId }})" class="min-h-[44px] px-5 py-2 rounded-xl bg-up-mint text-ink-950 font-bold text-xs cursor-pointer">Ya, Setujui &amp; Bayar</button>
        </x-slot:footer>
    </x-ui.modal>
@endif

{{-- MODAL: TOLAK GRN --}}
@if($showTolakDialog)
    <x-ui.modal wire:model.live="showTolakDialog" title="Tolak GRN: {{ $tolakGrnNo }}" maxWidth="md">
        <div class="space-y-3 text-xs">
            <div class="p-3 rounded-xl bg-up-red/10 border border-up-red/25 text-up-text-secondary">
                <p class="font-bold text-up-red mb-1">Konsekuensi Penolakan:</p>
                <p>Dokumen GRN ditolak, stok fisik tidak masuk, dan jurnal AP tidak diposting.</p>
            </div>
            <div class="flex flex-wrap gap-1.5">
                <button type="button" wire:click="$set('alasanTolak', 'Barang rusak / pecah fisik saat tiba di gudang')" class="px-2.5 py-1 rounded-lg bg-up-bg-muted border border-up-border text-[11px] cursor-pointer">+ Rusak/pecah</button>
                <button type="button" wire:click="$set('alasanTolak', 'Kuantitas fisik tidak sesuai surat jalan supplier')" class="px-2.5 py-1 rounded-lg bg-up-bg-muted border border-up-border text-[11px] cursor-pointer">+ Qty selisih</button>
                <button type="button" wire:click="$set('alasanTolak', 'Spesifikasi part salah / tidak sesuai PO')" class="px-2.5 py-1 rounded-lg bg-up-bg-muted border border-up-border text-[11px] cursor-pointer">+ Salah part</button>
            </div>
            <textarea wire:model="alasanTolak" rows="3" placeholder="Alasan penolakan GRN..." class="w-full px-3 py-2 rounded-xl bg-up-bg-muted border border-up-border text-base sm:text-xs text-up-text"></textarea>
            @error('alasanTolak') <span class="text-up-red text-[11px] block">{{ $message }}</span> @enderror
        </div>
        <x-slot:footer>
            <button type="button" wire:click="tutupKonfirmasiTolak" class="min-h-[44px] px-4 py-2 rounded-xl bg-up-bg-muted border border-up-border text-up-text font-semibold text-xs cursor-pointer">Batal</button>
            <button type="button" wire:click="konfirmasiTolakGrn" class="min-h-[44px] px-5 py-2 rounded-xl bg-up-red text-white font-bold text-xs cursor-pointer">Konfirmasi Tolak</button>
        </x-slot:footer>
    </x-ui.modal>
@endif

{{-- MODAL: TOLAK PO DI PINTU GUDANG --}}
@if($showTolakPoDialog)
    <x-ui.modal wire:model.live="showTolakPoDialog" title="Tolak PO: {{ $tolakPoNo }}" maxWidth="md">
        <div class="space-y-3 text-xs">
            <div class="p-3 rounded-xl bg-up-red/10 border border-up-red/25 text-up-text-secondary">
                <p class="font-bold text-up-red mb-1">Konsekuensi Penolakan PO ({{ $tolakPoSupplier ?? '-' }}):</p>
                <p>PO dibatalkan, stok &amp; utang AP tidak bertambah, dan Berita Acara Penolakan dapat dicetak.</p>
            </div>
            <div class="flex flex-wrap gap-1.5">
                <button type="button" wire:click="$set('alasanTolakPo', 'Fisik barang hancur / cacat pabrik di pintu gudang')" class="px-2.5 py-1 rounded-lg bg-up-bg-muted border border-up-border text-[11px] cursor-pointer">+ Cacat/rusak</button>
                <button type="button" wire:click="$set('alasanTolakPo', 'Barang yang tiba tidak sesuai tipe/pesanan PO')" class="px-2.5 py-1 rounded-lg bg-up-bg-muted border border-up-border text-[11px] cursor-pointer">+ Salah kirim</button>
            </div>
            <textarea wire:model="alasanTolakPo" rows="3" placeholder="Alasan penolakan PO..." class="w-full px-3 py-2 rounded-xl bg-up-bg-muted border border-up-border text-base sm:text-xs text-up-text"></textarea>
            @error('alasanTolakPo') <span class="text-up-red text-[11px] block">{{ $message }}</span> @enderror
        </div>
        <x-slot:footer>
            <button type="button" wire:click="tutupKonfirmasiTolakPo" class="min-h-[44px] px-4 py-2 rounded-xl bg-up-bg-muted border border-up-border text-up-text font-semibold text-xs cursor-pointer">Batal</button>
            <button type="button" wire:click="konfirmasiTolakPo" class="min-h-[44px] px-5 py-2 rounded-xl bg-up-red text-white font-bold text-xs cursor-pointer">Tolak &amp; Batalkan PO</button>
        </x-slot:footer>
    </x-ui.modal>
@endif
