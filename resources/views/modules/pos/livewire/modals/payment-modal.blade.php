{{-- PAYMENT MODAL (.ui-v2 opaque bottom-sheet mobile & 2-col cockpit desktop) --}}
@if($showPaymentModal)
    @php
        $qrisSlug = !empty($qrisMerchantName) ? \Illuminate\Support\Str::slug($qrisMerchantName) : 'toko';
    @endphp
    <div
        class="ui-v2 fixed inset-0 z-50 flex items-end sm:items-center justify-center sm:p-4 bg-slate-950/65 overscroll-contain"
        role="dialog"
        aria-modal="true"
        aria-labelledby="payment-modal-title"
        @click.self="$wire.set('showPaymentModal', false)"
        @keydown.escape.window="if (showQrisZoom) { showQrisZoom = false; } else { $wire.set('showPaymentModal', false); }"
        x-data="{
            showQrisZoom: false,
            downloadQris(targetId = 'qris-svg-render-main', format = 'png') {
                const svgContainer = document.getElementById(targetId) || document.querySelector('.qris-svg-source');
                if (!svgContainer) return;
                const svg = svgContainer.querySelector('svg');
                if (!svg) return;

                if (!svg.getAttribute('xmlns')) {
                    svg.setAttribute('xmlns', 'http://www.w3.org/2000/svg');
                }

                const serializer = new XMLSerializer();
                const svgStr = serializer.serializeToString(svg);
                const filename = 'QRIS-{{ $qrisSlug }}-' + Date.now();

                if (format === 'svg') {
                    const blob = new Blob([svgStr], { type: 'image/svg+xml;charset=utf-8' });
                    const url = URL.createObjectURL(blob);
                    const a = document.createElement('a');
                    a.href = url;
                    a.download = filename + '.svg';
                    document.body.appendChild(a);
                    a.click();
                    document.body.removeChild(a);
                    setTimeout(() => URL.revokeObjectURL(url), 1000);
                    return;
                }

                const base64Svg = 'data:image/svg+xml;base64,' + btoa(unescape(encodeURIComponent(svgStr)));
                const img = new Image();
                img.crossOrigin = 'anonymous';

                img.onload = () => {
                    try {
                        const canvas = document.createElement('canvas');
                        canvas.width = 640;
                        canvas.height = 640;
                        const ctx = canvas.getContext('2d');
                        ctx.fillStyle = '#FFFFFF';
                        ctx.fillRect(0, 0, 640, 640);
                        ctx.drawImage(img, 40, 40, 560, 560);

                        const pngUrl = canvas.toDataURL('image/png');
                        const a = document.createElement('a');
                        a.href = pngUrl;
                        a.download = filename + '.png';
                        document.body.appendChild(a);
                        a.click();
                        document.body.removeChild(a);
                    } catch (err) {
                        console.warn('Canvas export failed, fallback to SVG:', err);
                        const blob = new Blob([svgStr], { type: 'image/svg+xml;charset=utf-8' });
                        const url = URL.createObjectURL(blob);
                        const a = document.createElement('a');
                        a.href = url;
                        a.download = filename + '.svg';
                        document.body.appendChild(a);
                        a.click();
                        document.body.removeChild(a);
                        setTimeout(() => URL.revokeObjectURL(url), 1000);
                    }
                };

                img.onerror = () => {
                    console.warn('Image load failed, fallback to SVG');
                    const blob = new Blob([svgStr], { type: 'image/svg+xml;charset=utf-8' });
                    const url = URL.createObjectURL(blob);
                    const a = document.createElement('a');
                    a.href = url;
                    a.download = filename + '.svg';
                    document.body.appendChild(a);
                    a.click();
                    document.body.removeChild(a);
                    setTimeout(() => URL.revokeObjectURL(url), 1000);
                };

                img.src = base64Svg;
            }
        }"
    >
        <div class="w-full sm:max-w-2xl md:max-w-4xl bg-up-bg-surface border-t sm:border border-up-border rounded-t-2xl sm:rounded-2xl max-h-[92dvh] sm:max-h-[88dvh] flex flex-col shadow-2xl overflow-hidden pb-[env(safe-area-inset-bottom)] sm:pb-0">
            <div class="sm:hidden pt-2.5 pb-1 flex justify-center shrink-0" aria-hidden="true">
                <span class="w-10 h-1 rounded-full bg-up-border-strong"></span>
            </div>

            {{-- Header --}}
            <div class="px-5 py-3.5 border-b border-up-border flex items-center justify-between gap-2 shrink-0">
                <div class="flex items-center gap-2.5">
                    <div class="w-9 h-9 rounded-xl bg-up-primary/12 border border-up-primary/25 flex items-center justify-center text-up-primary shrink-0">
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="1.75" viewBox="0 0 24 24" aria-hidden="true">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M17 9V7a2 2 0 00-2-2H5a2 2 0 00-2 2v6a2 2 0 002 2h2m2 4h10a2 2 0 002-2v-6a2 2 0 00-2-2H9a2 2 0 00-2 2v6a2 2 0 002 2zm7-5a2 2 0 11-4 0 2 2 0 014 0z" />
                        </svg>
                    </div>
                    <div>
                        <h3 id="payment-modal-title" class="text-base font-bold text-up-text leading-snug">Pembayaran Kasir</h3>
                        <p class="text-xs text-up-text-muted">Pilih metode bayar &amp; proses cetak struk</p>
                    </div>
                </div>
                <button
                    type="button"
                    wire:click="$set('showPaymentModal', false)"
                    aria-label="Tutup Pembayaran"
                    class="w-11 h-11 sm:w-9 sm:h-9 rounded-xl text-up-text-muted hover:text-up-text hover:bg-up-bg-muted transition-colors cursor-pointer flex items-center justify-center shrink-0"
                >
                    <svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12" />
                    </svg>
                </button>
            </div>

            {{-- Body: 2 Columns on md+, clean vertical stack on Mobile --}}
            <div class="p-4 sm:p-5 overflow-y-auto overscroll-contain flex-1">
                <div class="grid grid-cols-1 md:grid-cols-12 gap-4 md:gap-5 items-start">
                    {{-- Right Column on Desktop (Summary + Garansi + Print), shown TOP on Mobile --}}
                    <div class="md:col-span-5 md:order-2 space-y-3.5">
                        {{-- Total Tagihan Highlight --}}
                        <div class="p-4 rounded-xl bg-up-mint/12 border border-up-mint/30 text-center">
                            <span class="text-[11px] uppercase tracking-wider text-up-text-secondary font-semibold block mb-1">Total Tagihan</span>
                            <span class="text-3xl font-extrabold text-emerald-600 dark:text-emerald-400 tabular-nums tracking-tight block">
                                Rp {{ number_format($totalAkhir, 0, ',', '.') }}
                            </span>
                            @if($diskonTotal > 0 || ($diskonTierTotal ?? 0) > 0)
                                <div class="mt-2.5 pt-2.5 border-t border-up-mint/20 flex flex-wrap items-center justify-center gap-x-3 gap-y-1 text-xs">
                                    @if(($diskonTierTotal ?? 0) > 0)
                                        <span class="text-emerald-700 dark:text-emerald-400 font-semibold">Tier ({{ $customer?->tierMembership?->nama ?? ($customer?->tipe_konsumen === 'reseller' ? 'Reseller' : 'Member') }}): -Rp {{ number_format($diskonTierTotal, 0, ',', '.') }}</span>
                                    @endif
                                    @if($diskonPartai > 0)
                                        <span class="text-emerald-700 dark:text-emerald-400 font-semibold">Partai: -Rp {{ number_format($diskonPartai, 0, ',', '.') }}</span>
                                    @endif
                                    @if($diskonPoin > 0)
                                        <span class="text-emerald-600 dark:text-emerald-400 font-semibold tabular-nums">Poin ({{ number_format($poinDitukar, 0, ',', '.') }} pts): -Rp {{ number_format($diskonPoin, 0, ',', '.') }}</span>
                                    @endif
                                    @if($diskonNominal > 0 || $diskonPersen > 0)
                                        <button type="button" wire:click="openDiskonModal" class="text-amber-600 dark:text-amber-400 font-semibold hover:underline cursor-pointer inline-flex items-center gap-1">
                                            <span>Diskon Kasir: -Rp {{ number_format($diskonNominal + round(($subtotal * $diskonPersen)/100, 2), 0, ',', '.') }}</span>
                                            <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" stroke-width="1.75" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z"/></svg>
                                        </button>
                                    @endif
                                </div>
                            @else
                                <div class="mt-2.5 pt-2.5 border-t border-up-mint/20 flex justify-center">
                                    <button
                                        type="button"
                                        wire:click="openDiskonModal"
                                        class="text-xs font-semibold text-amber-600 dark:text-amber-400 hover:underline cursor-pointer inline-flex items-center gap-1.5"
                                    >
                                        <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" stroke-width="1.75" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M7 7h.01M7 3h5c.512 0 1.024.195 1.414.586l7 7a2 2 0 010 2.828l-7 7a2 2 0 01-2.828 0l-7-7A1.994 1.994 0 013 12V7a4 4 0 014-4z"/></svg>
                                        <span>Tambah Diskon Langsung</span>
                                    </button>
                                </div>
                            @endif
                            @if($modeRewardMitra === 'komisi_akumulasi' && ($customer?->is_reseller || in_array($customer?->tipe_konsumen, ['reseller', 'agen'], true)))
                                <div class="mt-2.5 pt-2 border-t border-up-mint/20 text-xs text-amber-700 dark:text-amber-400 font-semibold flex items-center justify-between gap-2">
                                    <span>Mode: Simpan Komisi Mitra (Harga Retail)</span>
                                    <span class="tabular-nums font-bold">+Rp {{ number_format($potensiKomisiTotal ?? 0, 0, ',', '.') }}</span>
                                </div>
                            @endif
                        </div>

                        {{-- Garansi Sparepart Manual --}}
                        <div class="p-3.5 rounded-xl bg-up-bg-muted border border-up-border space-y-2.5">
                            <div class="flex items-center justify-between gap-2">
                                <label class="text-xs font-semibold text-up-text uppercase tracking-wider flex items-center gap-1.5">
                                    <span class="w-2 h-2 rounded-full bg-up-primary shrink-0" aria-hidden="true"></span>
                                    <span>Garansi Sparepart Toko</span>
                                </label>
                                <span class="text-[11px] text-up-text-muted">Per transaksi</span>
                            </div>

                            <div class="grid grid-cols-3 gap-1.5">
                                @foreach([
                                    '3_hari' => '3 Hari',
                                    '7_hari' => '7 Hari',
                                    '14_hari' => '14 Hari',
                                    '30_hari' => '30 Hari',
                                    'custom' => 'Custom',
                                    'tanpa_garansi' => 'Tanpa Grs',
                                ] as $gKey => $gLabel)
                                    <button
                                        type="button"
                                        wire:click="setGaransiPilihan('{{ $gKey }}')"
                                        class="min-h-[40px] sm:min-h-[36px] px-2 rounded-lg text-xs font-semibold border transition-colors text-center cursor-pointer flex items-center justify-center {{ $garansiPilihan === $gKey ? 'bg-up-primary text-white border-up-primary' : 'bg-up-bg-surface border-up-border text-up-text-secondary hover:text-up-text' }}"
                                    >
                                        {{ $gLabel }}
                                    </button>
                                @endforeach
                            </div>

                            @if($garansiPilihan === 'custom')
                                <div class="flex items-center gap-2 pt-1">
                                    <span class="text-xs text-up-text-muted whitespace-nowrap">Durasi Garansi:</span>
                                    <input
                                        type="number"
                                        min="1"
                                        max="365"
                                        wire:model.live="garansiCustomHari"
                                        class="ui-input-native w-24 px-3 py-1.5 rounded-lg bg-up-bg-input border border-up-border text-base sm:text-xs font-bold text-up-text min-h-[40px] sm:min-h-[34px]"
                                        placeholder="Hari"
                                    />
                                    <span class="text-xs text-up-text-muted">Hari</span>
                                </div>
                            @endif

                            <div class="text-[11px] text-up-text-muted flex items-start gap-1.5 pt-0.5 leading-snug">
                                <svg class="w-4 h-4 text-emerald-600 dark:text-emerald-400 shrink-0 mt-0.5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.75" aria-hidden="true">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M13 16h-1v-4h-1m1-4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z" />
                                </svg>
                                <span>T&amp;C: Segel utuh, tidak ada cacat fisik/bekas lem, wajib membawa struk ber-QR saat klaim.</span>
                            </div>
                        </div>

                        {{-- Opsi Cetak Langsung Struk Kasir --}}
                        <div
                            class="px-3.5 py-2.5 rounded-xl bg-up-bg-muted border border-up-border flex items-center justify-between gap-2"
                            x-data="{
                                autoDirect: localStorage.getItem('ute_auto_direct_print') === '1',
                                printerName: localStorage.getItem('ute_ble_printer_name') || null,
                                toggleDirect() {
                                    this.autoDirect = !this.autoDirect;
                                    localStorage.setItem('ute_auto_direct_print', this.autoDirect ? '1' : '0');
                                    localStorage.setItem('ute_pos_auto_direct_print', this.autoDirect ? 'true' : 'false');
                                }
                            }"
                        >
                            <div class="flex items-center gap-2.5 min-w-0">
                                <div class="w-8 h-8 rounded-lg bg-up-mint/15 border border-up-mint/30 flex items-center justify-center text-emerald-600 dark:text-emerald-400 shrink-0">
                                    <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="1.75" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M17 17h2a2 2 0 002-2v-4a2 2 0 00-2-2H5a2 2 0 00-2 2v4a2 2 0 002 2h2m2 4h6a2 2 0 002-2v-4a2 2 0 00-2-2H9a2 2 0 00-2 2v4a2 2 0 002 2zm8-12V5a2 2 0 00-2-2H9a2 2 0 00-2 2v4h10z"></path></svg>
                                </div>
                                <div class="min-w-0">
                                    <div class="flex items-center gap-1.5 flex-wrap">
                                        <span class="text-xs font-semibold text-up-text">Cetak Langsung Struk</span>
                                        <template x-if="printerName">
                                            <span class="px-1.5 py-0.5 rounded bg-up-mint/15 text-[11px] text-emerald-700 dark:text-emerald-400 font-semibold truncate max-w-[120px] leading-snug" x-text="printerName"></span>
                                        </template>
                                    </div>
                                    <p class="text-[11px] text-up-text-muted">Kirim langsung ke printer aktif</p>
                                </div>
                            </div>
                            <label class="relative inline-flex items-center cursor-pointer shrink-0">
                                <input type="checkbox" :checked="autoDirect" @change="toggleDirect()" class="sr-only peer">
                                <div class="w-10 h-5 bg-up-border-strong rounded-full peer peer-checked:after:translate-x-5 peer-checked:after:border-white after:content-[''] after:absolute after:top-[2px] after:left-[2px] after:bg-white after:rounded-full after:h-4 after:w-4 after:transition-transform peer-checked:bg-emerald-500"></div>
                            </label>
                        </div>
                    </div>

                    {{-- Left Column on Desktop (Metode + Detail Nominal/QRIS/Split/Kasbon) --}}
                    <div class="md:col-span-7 md:order-1 space-y-4">
                        <div>
                            <label class="block text-xs font-semibold text-up-text-secondary uppercase tracking-wider mb-2">Metode Pembayaran</label>
                            <div class="grid grid-cols-3 sm:grid-cols-5 gap-2">
                                @foreach(['tunai' => 'Tunai', 'transfer' => 'Transfer', 'qris' => 'QRIS', 'split' => 'Split', 'piutang' => 'Kasbon'] as $val => $label)
                                    <button
                                        type="button"
                                        wire:click="$set('metodeBayar', '{{ $val }}')"
                                        class="min-h-[44px] px-2 rounded-xl text-xs font-semibold border transition-colors active:scale-[0.98] flex items-center justify-center cursor-pointer {{ $metodeBayar === $val ? 'bg-up-primary text-white border-up-primary' : 'bg-up-bg-muted text-up-text border-up-border hover:bg-up-bg-surface' }}"
                                    >
                                        {{ $label }}
                                    </button>
                                @endforeach
                            </div>
                        </div>

                        @if($metodeBayar === 'tunai')
                            <div class="space-y-3">
                                <div>
                                    <div class="flex items-center justify-between mb-1.5">
                                        <label class="text-xs font-semibold text-up-text-secondary uppercase tracking-wider">Uang Diterima (Rp)</label>
                                        <span class="text-xs text-up-text-muted">Ketik atau pilih pecahan cepat</span>
                                    </div>
                                    <input
                                        type="text"
                                        inputmode="numeric"
                                        x-format-number
                                        wire:model.live.debounce.300ms="jumlahBayar"
                                        class="ui-input-native w-full px-4 py-3 rounded-xl bg-up-bg-input border border-up-border text-2xl font-extrabold tabular-nums text-up-text min-h-[54px] focus:outline-none focus:border-up-mint focus:ring-2 focus:ring-up-mint/25"
                                        placeholder="0"
                                        autofocus
                                    />
                                </div>

                                <div class="grid grid-cols-2 sm:grid-cols-4 gap-2">
                                    <button
                                        type="button"
                                        wire:click="setQuickCash({{ $totalAkhir }})"
                                        class="min-h-[48px] sm:min-h-[42px] px-3 rounded-xl bg-up-bg-muted hover:bg-up-border text-xs font-semibold text-up-text border border-up-border transition-transform active:scale-[0.97] flex items-center justify-center cursor-pointer"
                                    >
                                        Uang Pas
                                    </button>
                                    <button
                                        type="button"
                                        wire:click="setQuickCash(50000)"
                                        class="min-h-[48px] sm:min-h-[42px] px-3 rounded-xl bg-up-bg-muted hover:bg-up-border text-xs font-semibold tabular-nums text-up-text border border-up-border transition-transform active:scale-[0.97] flex items-center justify-center cursor-pointer"
                                    >
                                        Rp 50.000
                                    </button>
                                    <button
                                        type="button"
                                        wire:click="setQuickCash(100000)"
                                        class="min-h-[48px] sm:min-h-[42px] px-3 rounded-xl bg-up-bg-muted hover:bg-up-border text-xs font-semibold tabular-nums text-up-text border border-up-border transition-transform active:scale-[0.97] flex items-center justify-center cursor-pointer"
                                    >
                                        Rp 100.000
                                    </button>
                                    <button
                                        type="button"
                                        wire:click="setQuickCash(200000)"
                                        class="min-h-[48px] sm:min-h-[42px] px-3 rounded-xl bg-up-bg-muted hover:bg-up-border text-xs font-semibold tabular-nums text-up-text border border-up-border transition-transform active:scale-[0.97] flex items-center justify-center cursor-pointer"
                                    >
                                        Rp 200.000
                                    </button>
                                </div>

                                <div class="flex justify-between items-center p-4 rounded-xl bg-up-bg-muted border border-up-border">
                                    <span class="text-xs font-semibold text-up-text-secondary uppercase tracking-wider">Kembalian</span>
                                    <span class="font-extrabold text-xl tabular-nums {{ $kembalian > 0 ? 'text-emerald-600 dark:text-emerald-400' : 'text-up-text' }}">
                                        Rp {{ number_format($kembalian, 0, ',', '.') }}
                                    </span>
                                </div>
                            </div>
                        @elseif($metodeBayar === 'split')
                            <div class="space-y-3">
                                <div class="grid grid-cols-3 gap-2">
                                    <button
                                        type="button"
                                        wire:click="quickSplitTunaiPas"
                                        class="min-h-[40px] sm:min-h-[34px] px-2.5 rounded-xl bg-up-bg-muted hover:bg-up-border text-xs font-semibold text-up-text border border-up-border transition-transform active:scale-[0.97] flex items-center justify-center cursor-pointer"
                                    >
                                        Semua Tunai
                                    </button>
                                    <button
                                        type="button"
                                        wire:click="quickSplitHalf"
                                        class="min-h-[40px] sm:min-h-[34px] px-2.5 rounded-xl bg-up-bg-muted hover:bg-up-border text-xs font-semibold text-up-text border border-up-border transition-transform active:scale-[0.97] flex items-center justify-center cursor-pointer"
                                    >
                                        50 : 50
                                    </button>
                                    <button
                                        type="button"
                                        wire:click="quickSplitNonTunaiPas"
                                        class="min-h-[40px] sm:min-h-[34px] px-2.5 rounded-xl bg-up-bg-muted hover:bg-up-border text-xs font-semibold text-up-text border border-up-border transition-transform active:scale-[0.97] flex items-center justify-center cursor-pointer"
                                    >
                                        Semua Non-Tunai
                                    </button>
                                </div>

                                <div>
                                    <label class="block text-xs font-semibold text-up-text-secondary uppercase tracking-wider mb-1.5">Metode Porsi Non-Tunai</label>
                                    <div class="grid grid-cols-2 gap-2">
                                        <label class="min-h-[44px] flex items-center gap-2.5 p-2.5 rounded-xl border cursor-pointer transition-colors {{ $splitMetodeNonTunai === 'qris' ? 'border-up-primary bg-up-primary/12 text-up-primary font-semibold' : 'border-up-border text-up-text-secondary hover:bg-up-bg-muted' }}">
                                            <input type="radio" value="qris" wire:model.live="splitMetodeNonTunai" class="text-up-primary focus:ring-0">
                                            <span class="text-xs">QRIS</span>
                                        </label>
                                        <label class="min-h-[44px] flex items-center gap-2.5 p-2.5 rounded-xl border cursor-pointer transition-colors {{ $splitMetodeNonTunai === 'transfer' ? 'border-up-primary bg-up-primary/12 text-up-primary font-semibold' : 'border-up-border text-up-text-secondary hover:bg-up-bg-muted' }}">
                                            <input type="radio" value="transfer" wire:model.live="splitMetodeNonTunai" class="text-up-primary focus:ring-0">
                                            <span class="text-xs">Transfer Bank</span>
                                        </label>
                                    </div>
                                </div>

                                <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                                    <div>
                                        <label class="block text-xs font-semibold text-up-text-secondary uppercase tracking-wider mb-1">Nominal Tunai</label>
                                        <input
                                            type="text"
                                            inputmode="numeric"
                                            x-format-number
                                            wire:model.live.debounce.300ms="splitTunai"
                                            class="ui-input-native w-full px-3.5 py-2.5 rounded-xl bg-up-bg-input border border-up-border text-base sm:text-sm font-bold text-up-text tabular-nums min-h-[44px]"
                                            placeholder="0"
                                        />
                                    </div>
                                    <div>
                                        <label class="block text-xs font-semibold text-up-text-secondary uppercase tracking-wider mb-1">Nominal Non-Tunai ({{ strtoupper($splitMetodeNonTunai) }})</label>
                                        <input
                                            type="text"
                                            inputmode="numeric"
                                            x-format-number
                                            wire:model.live.debounce.300ms="splitNonTunai"
                                            class="ui-input-native w-full px-3.5 py-2.5 rounded-xl bg-up-bg-input border border-up-border text-base sm:text-sm font-bold text-up-text tabular-nums min-h-[44px]"
                                            placeholder="0"
                                        />
                                    </div>
                                </div>

                                @php
                                    $parsedTunai = (float) str_replace(['.', ','], '', (string) $splitTunai);
                                    $parsedNonTunai = (float) str_replace(['.', ','], '', (string) $splitNonTunai);
                                    $totalBayarSplit = $parsedTunai + $parsedNonTunai;
                                    $sisaTagihanSplit = max(0.0, (float) $totalAkhir - $totalBayarSplit);
                                @endphp

                                <div class="p-3.5 rounded-xl bg-up-bg-muted border border-up-border space-y-1.5 text-xs">
                                    <div class="flex justify-between items-center text-up-text-secondary">
                                        <span>Total Split (Tunai + Non-Tunai)</span>
                                        <span class="font-bold tabular-nums text-up-text">Rp {{ number_format($totalBayarSplit, 0, ',', '.') }}</span>
                                    </div>
                                    @if($sisaTagihanSplit > 0)
                                        <div class="flex justify-between items-center text-amber-600 dark:text-amber-400 font-bold pt-1.5 border-t border-up-border-subtle">
                                            <span>Kurang Bayar</span>
                                            <span class="tabular-nums">-Rp {{ number_format($sisaTagihanSplit, 0, ',', '.') }}</span>
                                        </div>
                                    @elseif(abs($totalBayarSplit - (float) $totalAkhir) < 0.01)
                                        <div class="flex justify-between items-center pt-1.5 border-t border-up-border-subtle text-emerald-600 dark:text-emerald-400 font-bold">
                                            <span>Status Split</span>
                                            <span>Tepat Sesuai Faktur</span>
                                        </div>
                                    @else
                                        <div class="flex justify-between items-center pt-1.5 border-t border-up-border-subtle">
                                            <span class="text-up-text-secondary font-semibold uppercase tracking-wider">Selisih Lebih</span>
                                            <span class="font-extrabold text-sm tabular-nums text-amber-600 dark:text-amber-400">
                                                +Rp {{ number_format($totalBayarSplit - (float) $totalAkhir, 0, ',', '.') }}
                                            </span>
                                        </div>
                                    @endif
                                </div>

                                @if($splitMetodeNonTunai === 'qris' && $parsedNonTunai > 0)
                                    <div class="p-3.5 rounded-xl bg-up-primary/8 border border-up-primary/25 space-y-3" wire:poll.3s="cekStatusQrisOtomatis">
                                        <div class="flex items-center justify-between gap-2">
                                            <span class="text-xs font-semibold text-up-primary">QRIS Dinamis Porsi Non-Tunai</span>
                                            <span class="text-xs font-extrabold text-up-text tabular-nums">
                                                Rp {{ number_format($parsedNonTunai, 0, ',', '.') }}
                                            </span>
                                        </div>

                                        @if($qrisTerbayarOtomatis)
                                            <div class="p-2.5 rounded-xl bg-up-mint/15 border border-up-mint/30 text-xs text-emerald-700 dark:text-emerald-400 font-semibold flex items-center gap-2">
                                                <svg class="w-4 h-4 shrink-0" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M5 13l4 4L19 7"/></svg>
                                                <span>Pembayaran QRIS porsi non-tunai terdeteksi LUNAS!</span>
                                            </div>
                                        @endif

                                        @if($qrisKasirSvg)
                                            <div class="flex flex-col sm:flex-row items-center gap-4 pt-2 border-t border-up-primary/15">
                                                <button
                                                    type="button"
                                                    id="qris-svg-render-split"
                                                    @click="showQrisZoom = true"
                                                    class="p-2 bg-white rounded-xl shrink-0 w-32 h-32 flex items-center justify-center cursor-pointer border border-up-border hover:ring-2 hover:ring-up-primary"
                                                    title="Klik untuk memperbesar tampilan QRIS"
                                                >
                                                    <div class="w-full h-full flex items-center justify-center pointer-events-none">
                                                        {!! $qrisKasirSvg !!}
                                                    </div>
                                                </button>

                                                <div class="space-y-2 text-left w-full">
                                                    <div>
                                                        <span class="text-xs font-bold text-up-text block uppercase">
                                                            {{ $qrisMerchantName ?: 'QRIS TOKO' }}
                                                        </span>
                                                        <p class="text-[11px] text-up-text-muted">
                                                            Nominal terkunci otomatis ke porsi non-tunai.
                                                        </p>
                                                    </div>

                                                    <div class="flex flex-wrap gap-1.5">
                                                        <button
                                                            type="button"
                                                            @click="showQrisZoom = true"
                                                            class="min-h-[38px] sm:min-h-[32px] px-2.5 rounded-lg bg-up-primary/12 hover:bg-up-primary/20 text-up-primary text-xs font-semibold flex items-center gap-1 cursor-pointer"
                                                        >
                                                            <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" stroke-width="1.75" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0zM10 7v3m0 0v3m0-3h3m-3 0H7"/></svg>
                                                            <span>Perbesar</span>
                                                        </button>
                                                        <button
                                                            type="button"
                                                            @click="downloadQris('qris-svg-render-split', 'png')"
                                                            class="min-h-[38px] sm:min-h-[32px] px-2.5 rounded-lg bg-up-bg-surface hover:bg-up-border text-up-text border border-up-border text-xs font-semibold flex items-center gap-1 cursor-pointer"
                                                            title="Unduh QR Code sebagai file gambar PNG berlatar putih"
                                                        >
                                                            <span>PNG</span>
                                                        </button>
                                                        <button
                                                            type="button"
                                                            @click="downloadQris('qris-svg-render-split', 'svg')"
                                                            class="min-h-[38px] sm:min-h-[32px] px-2.5 rounded-lg bg-up-bg-surface hover:bg-up-border text-up-text border border-up-border text-xs font-semibold flex items-center gap-1 cursor-pointer"
                                                            title="Unduh QR Code sebagai file vektor SVG"
                                                        >
                                                            <span>SVG</span>
                                                        </button>
                                                        <button
                                                            type="button"
                                                            wire:click="cekStatusQrisManual"
                                                            wire:loading.attr="disabled"
                                                            class="min-h-[38px] sm:min-h-[32px] px-2.5 rounded-lg bg-up-bg-surface hover:bg-up-border text-xs font-semibold text-up-text border border-up-border cursor-pointer disabled:opacity-50"
                                                        >
                                                            <span wire:loading.remove wire:target="cekStatusQrisManual">Cek Bayar</span>
                                                            <span wire:loading wire:target="cekStatusQrisManual">Memeriksa...</span>
                                                        </button>
                                                    </div>

                                                    <div class="pt-1 flex items-center gap-1.5">
                                                        <input
                                                            type="tel"
                                                            wire:model.live.debounce.400ms="qrisCustomerPhone"
                                                            placeholder="No WA (08xxx)"
                                                            class="ui-input-native px-3 py-1.5 rounded-lg border border-up-border bg-up-bg-input text-base sm:text-xs text-up-text font-mono w-36 min-h-[40px] sm:min-h-[32px]"
                                                        />
                                                        <button
                                                            type="button"
                                                            wire:click="kirimQrisViaWhatsApp"
                                                            class="min-h-[40px] sm:min-h-[32px] inline-flex items-center gap-1 px-3 rounded-lg bg-emerald-600 hover:bg-emerald-500 text-white font-semibold text-xs cursor-pointer"
                                                        >
                                                            <span>Kirim WA</span>
                                                        </button>
                                                    </div>
                                                </div>
                                            </div>
                                        @endif
                                    </div>
                                @endif
                            </div>
                        @elseif($metodeBayar === 'piutang')
                            <div class="p-4 rounded-xl bg-amber-500/12 text-center text-xs text-amber-700 dark:text-amber-300 border border-amber-500/30 space-y-3">
                                <div>
                                    <svg class="w-7 h-7 mx-auto mb-1.5 text-amber-600 dark:text-amber-400" fill="none" stroke="currentColor" stroke-width="1.75" viewBox="0 0 24 24" aria-hidden="true">
                                        <path stroke-linecap="round" stroke-linejoin="round" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z" />
                                    </svg>
                                    <strong class="block text-sm font-bold text-up-text mb-1">Kasbon / Piutang Usaha</strong>
                                    <span class="text-up-text-secondary">Transaksi dicatat sebagai piutang pelanggan (jatuh tempo 30 hari). Akun <strong>Piutang Usaha</strong> otomatis ter-debit di jurnal akuntansi.</span>
                                </div>
                                @if(!$selectedCustomerId)
                                    <div class="p-3 rounded-xl bg-up-red/12 text-up-red font-semibold border border-up-red/30 text-left flex items-center gap-2">
                                        <svg class="w-4 h-4 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2" aria-hidden="true">
                                            <path stroke-linecap="round" stroke-linejoin="round" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z"/>
                                        </svg>
                                        <span>Pelanggan belum dipilih! Pilih pelanggan sebelum kasbon.</span>
                                    </div>
                                @else
                                    @php
                                        $saldoPiutang = (float) ($customer?->saldo_piutang ?? 0);
                                        $maxPiutang = (float) ($customer?->max_piutang ?? 0);
                                        $totalSetelahTrx = $saldoPiutang + (float) $totalAkhir;
                                        $overLimit = $maxPiutang > 0 && $totalSetelahTrx > $maxPiutang;
                                    @endphp
                                    <div class="pt-3 border-t border-amber-500/25 text-left space-y-1.5 text-xs text-up-text-secondary">
                                        <div class="flex justify-between items-center">
                                            <span>Pelanggan:</span>
                                            <strong class="text-up-text">{{ $customer?->nama }}</strong>
                                        </div>
                                        <div class="flex justify-between items-center">
                                            <span>Saldo Piutang Saat Ini:</span>
                                            <span class="font-bold tabular-nums text-up-text">Rp {{ number_format($saldoPiutang, 0, ',', '.') }}</span>
                                        </div>
                                        @if($maxPiutang > 0)
                                            <div class="flex justify-between items-center">
                                                <span>Plafon Limit Piutang:</span>
                                                <span class="font-bold tabular-nums text-up-text">Rp {{ number_format($maxPiutang, 0, ',', '.') }}</span>
                                            </div>
                                            <div class="flex justify-between items-center font-bold pt-1.5 border-t border-amber-500/25 {{ $overLimit ? 'text-up-red' : 'text-emerald-600 dark:text-emerald-400' }}">
                                                <span>Estimasi Saldo Setelah Trx:</span>
                                                <span class="tabular-nums">Rp {{ number_format($totalSetelahTrx, 0, ',', '.') }}</span>
                                            </div>
                                            @if($overLimit)
                                                <div class="p-2.5 rounded-lg bg-up-red/12 text-up-red text-xs font-semibold border border-up-red/25 mt-1">
                                                    Transaksi ini melebihi plafon limit kasbon pelanggan (Maks: Rp {{ number_format($maxPiutang, 0, ',', '.') }}).
                                                </div>
                                            @endif
                                        @endif
                                    </div>
                                @endif
                            </div>
                        @elseif($metodeBayar === 'qris')
                            <div class="p-4 sm:p-5 rounded-xl bg-up-bg-muted border border-up-border text-center space-y-3" wire:poll.3s="cekStatusQrisOtomatis">
                                @if($qrisTerbayarOtomatis)
                                    <div class="p-3 rounded-xl bg-up-mint/15 border border-up-mint/35 text-emerald-700 dark:text-emerald-400 font-bold text-xs flex items-center justify-center gap-2">
                                        <svg class="w-4 h-4 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2" aria-hidden="true">
                                            <path stroke-linecap="round" stroke-linejoin="round" d="M5 13l4 4L19 7" />
                                        </svg>
                                        <span>PEMBAYARAN QRIS TERDETEKSI LUNAS!</span>
                                    </div>
                                @endif

                                @if($qrisKasirSvg)
                                    <div class="flex flex-col items-center">
                                        <span class="text-[11px] uppercase tracking-wider font-bold text-up-text-secondary block mb-1">
                                            {{ $qrisMerchantName ?: 'QRIS TOKO' }}
                                        </span>

                                        <button
                                            type="button"
                                            id="qris-svg-render-main"
                                            @click="showQrisZoom = true"
                                            class="p-3 bg-white rounded-2xl border border-up-border inline-block my-1 cursor-pointer hover:ring-2 hover:ring-up-primary"
                                            title="Klik untuk memperbesar tampilan QRIS di layar"
                                        >
                                            <div class="w-44 h-44 flex items-center justify-center pointer-events-none">
                                                {!! $qrisKasirSvg !!}
                                            </div>
                                        </button>

                                        <span class="text-xl font-extrabold text-up-primary tabular-nums mt-1 block">
                                            Rp {{ number_format($totalAkhir, 0, ',', '.') }}
                                        </span>
                                        <span class="text-xs text-up-text-muted">
                                            Nominal terkunci otomatis (konsumen tidak perlu ketik nominal)
                                        </span>

                                        <div class="mt-2 inline-flex items-center gap-1.5 px-3 py-1 rounded-full bg-up-primary/12 border border-up-primary/25 text-up-primary text-[11px] font-semibold">
                                            <span class="inline-flex rounded-full h-2 w-2 bg-up-primary shrink-0" aria-hidden="true"></span>
                                            <span>Auto-check status Webhook aktif</span>
                                        </div>

                                        <div class="mt-3 flex flex-wrap items-center justify-center gap-2">
                                            <button
                                                type="button"
                                                @click="showQrisZoom = true"
                                                class="min-h-[40px] sm:min-h-[34px] inline-flex items-center gap-1.5 px-3 rounded-xl bg-up-primary hover:bg-up-primary-dark text-white font-semibold text-xs active:scale-[0.98] cursor-pointer"
                                            >
                                                <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="1.75" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0zM10 7v3m0 0v3m0-3h3m-3 0H7"/></svg>
                                                <span>Layar Penuh</span>
                                            </button>

                                            <button
                                                type="button"
                                                @click="downloadQris('qris-svg-render-main', 'png')"
                                                class="min-h-[40px] sm:min-h-[34px] inline-flex items-center gap-1.5 px-3 rounded-xl bg-up-bg-surface hover:bg-up-border border border-up-border text-xs font-semibold text-up-text cursor-pointer"
                                                title="Unduh QR Code sebagai file gambar PNG berlatar putih"
                                            >
                                                <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.75" aria-hidden="true">
                                                    <path stroke-linecap="round" stroke-linejoin="round" d="M4 16v1a3 3 0 003 3h10a3 3 0 003-3v-1m-4-4l-4 4m0 0l-4-4m4 4V4" />
                                                </svg>
                                                <span>Unduh PNG</span>
                                            </button>
                                            <button
                                                type="button"
                                                @click="downloadQris('qris-svg-render-main', 'svg')"
                                                class="min-h-[40px] sm:min-h-[34px] inline-flex items-center gap-1 px-3 rounded-xl bg-up-bg-surface hover:bg-up-border border border-up-border text-xs font-semibold text-up-text cursor-pointer"
                                                title="Unduh QR Code sebagai file vektor SVG"
                                            >
                                                <span>SVG</span>
                                            </button>

                                            <button
                                                type="button"
                                                wire:click="cekStatusQrisManual"
                                                wire:loading.attr="disabled"
                                                class="min-h-[40px] sm:min-h-[34px] inline-flex items-center gap-1.5 px-3 rounded-xl bg-up-bg-surface hover:bg-up-border border border-up-border text-xs font-semibold text-up-text cursor-pointer disabled:opacity-50"
                                            >
                                                <span wire:loading.remove wire:target="cekStatusQrisManual" class="inline-flex items-center gap-1.5">
                                                    <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" stroke-width="1.75" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M4 4v5h.582m15.356 2A8.001 8.001 0 004.582 9m0 0H9m11 11v-5h-.581m0 0a8.003 8.003 0 01-15.357-2m15.357 2H15"/></svg>
                                                    <span>Cek Status</span>
                                                </span>
                                                <span wire:loading wire:target="cekStatusQrisManual" class="inline-flex items-center gap-1.5">
                                                    <svg class="animate-spin h-3.5 w-3.5 text-up-text" fill="none" viewBox="0 0 24 24" aria-hidden="true">
                                                        <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle>
                                                        <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4zm2 5.291A7.962 7.962 0 014 12H0c0 3.042 1.135 5.824 3 7.938l3-2.647z"></path>
                                                    </svg>
                                                    <span>Memeriksa...</span>
                                                </span>
                                            </button>
                                        </div>

                                        <div class="mt-3 pt-3 border-t border-up-border-subtle w-full max-w-sm">
                                            <span class="text-xs font-semibold text-up-text-secondary block mb-1.5">
                                                Kirim QRIS &amp; Rincian Tagihan ke WhatsApp Pelanggan:
                                            </span>
                                            <div class="flex items-center gap-2">
                                                <input
                                                    type="tel"
                                                    wire:model.live.debounce.400ms="qrisCustomerPhone"
                                                    placeholder="Nomor WA (misal: 08123456789)"
                                                    class="ui-input-native flex-1 px-3 py-2 rounded-xl border border-up-border bg-up-bg-input text-base sm:text-xs text-up-text font-mono min-h-[44px] sm:min-h-[36px]"
                                                />
                                                <button
                                                    type="button"
                                                    wire:click="kirimQrisViaWhatsApp"
                                                    class="min-h-[44px] sm:min-h-[36px] inline-flex items-center gap-1.5 px-3.5 rounded-xl bg-emerald-600 hover:bg-emerald-500 text-white font-semibold text-xs active:scale-[0.98] cursor-pointer shrink-0"
                                                >
                                                    <span>Kirim WA</span>
                                                </button>
                                            </div>
                                        </div>
                                    </div>
                                @else
                                    <div class="py-4 text-center space-y-1.5">
                                        <svg class="w-8 h-8 mx-auto text-up-text-muted" fill="none" stroke="currentColor" stroke-width="1.5" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M12 4v1m6 11h2m-6 0h-2v4m0-11v3m0 0h.01M12 12h4.01M16 20h4M4 12h4m12 0h.01M5 8h2a1 1 0 001-1V5a1 1 0 00-1-1H5a1 1 0 00-1 1v2a1 1 0 001 1zm12 0h2a1 1 0 001-1V5a1 1 0 00-1-1h-2a1 1 0 00-1 1v2a1 1 0 001 1zM5 20h2a1 1 0 001-1v-2a1 1 0 00-1-1H5a1 1 0 00-1 1v2a1 1 0 001 1z"/></svg>
                                        <span class="text-xs font-bold text-up-text block">QRIS Toko Belum Dikonfigurasi</span>
                                        <p class="text-xs text-up-text-muted max-w-sm mx-auto">
                                            Unggah foto QRIS toko di menu <strong>Pengaturan &gt; QRIS Toko</strong> agar QR dinamis otomatis muncul di sini.
                                        </p>
                                    </div>
                                @endif
                            </div>
                        @else
                            <div class="p-5 rounded-xl bg-up-bg-muted border border-up-border text-center text-xs text-up-text-secondary">
                                <span>Silakan konfirmasi bukti transfer sebesar</span>
                                <strong class="text-up-text block mt-1.5 text-xl font-extrabold tabular-nums">
                                    Rp {{ number_format($totalAkhir, 0, ',', '.') }}
                                </strong>
                            </div>
                        @endif
                    </div>
                </div>
            </div>

            {{-- Footer Action Buttons (Sticky bottom CTA bar) --}}
            <div class="px-5 py-3.5 border-t border-up-border bg-up-bg-surface flex flex-col-reverse sm:flex-row gap-2.5 shrink-0">
                <button
                    type="button"
                    wire:click="$set('showPaymentModal', false)"
                    class="w-full sm:w-1/3 min-h-[46px] py-2.5 rounded-xl bg-up-bg-muted hover:bg-up-border text-up-text-secondary font-semibold text-xs transition-colors border border-up-border cursor-pointer active:scale-[0.98]"
                >
                    Batal
                </button>
                <button
                    type="button"
                    wire:click="processTransaction"
                    wire:loading.attr="disabled"
                    wire:target="processTransaction"
                    class="w-full sm:w-2/3 min-h-[48px] py-2.5 rounded-xl bg-emerald-600 hover:bg-emerald-500 text-white font-bold text-sm transition-transform active:scale-[0.98] cursor-pointer flex items-center justify-center gap-2 disabled:opacity-60"
                >
                    <span>Konfirmasi &amp; Cetak Struk</span>
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M14 5l7 7m0 0l-7 7m7-7H3" />
                    </svg>
                </button>
            </div>
        </div>

        {{-- FULLSCREEN POPUP ZOOM QRIS (Opaque Light Card for clear mobile scanning) --}}
        <div
            x-show="showQrisZoom"
            x-cloak
            role="dialog"
            aria-modal="true"
            aria-label="Perbesar QRIS Pembayaran"
            class="fixed inset-0 z-[70] flex items-center justify-center bg-slate-950/75 p-4 sm:p-6"
            x-transition:enter="transition-[opacity,transform] ease-[cubic-bezier(0.32,0.72,0,1)] duration-200"
            x-transition:enter-start="opacity-0 scale-95"
            x-transition:enter-end="opacity-100 scale-100"
            x-transition:leave="transition-[opacity,transform] ease-[cubic-bezier(0.23,1,0.32,1)] duration-150"
            x-transition:leave-start="opacity-100 scale-100"
            x-transition:leave-end="opacity-0 scale-95"
        >
            <div
                @click.away="showQrisZoom = false"
                class="w-full max-w-sm sm:max-w-md bg-white rounded-2xl p-5 sm:p-6 text-center shadow-2xl relative border border-slate-200 space-y-4 text-slate-900"
            >
                <button
                    type="button"
                    @click="showQrisZoom = false"
                    aria-label="Tutup QRIS"
                    class="absolute top-3.5 right-3.5 w-11 h-11 sm:w-9 sm:h-9 rounded-full bg-slate-100 hover:bg-slate-200 text-slate-700 flex items-center justify-center transition-colors cursor-pointer"
                >
                    <svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12" />
                    </svg>
                </button>

                <div class="space-y-1">
                    <div class="inline-flex items-center px-3 py-1 rounded-full bg-indigo-50 text-indigo-700 font-bold text-[11px] tracking-wider uppercase leading-snug">
                        QRIS DINAMIS • STANDAR ASPI
                    </div>
                    <h3 class="text-lg font-extrabold text-slate-900 uppercase tracking-tight">
                        {{ $qrisMerchantName ?: 'QRIS TOKO' }}
                    </h3>
                    <span class="text-xs text-slate-500 font-mono block">
                        No. Transaksi: {{ $qrisInvoice ?: 'TRX-POS' }}
                    </span>
                </div>

                <div id="qris-svg-zoom-render" class="w-64 h-64 sm:w-72 sm:h-72 mx-auto p-3.5 bg-white rounded-2xl border border-slate-200 flex items-center justify-center">
                    {!! $qrisKasirSvg !!}
                </div>

                <div>
                    <span class="text-xs text-slate-500 font-semibold block uppercase tracking-wider">Total Tagihan Pembayaran</span>
                    <span class="text-3xl font-extrabold text-indigo-600 tabular-nums tracking-tight block">
                        Rp {{ number_format($metodeBayar === 'split' ? ($parsedNonTunai ?? 0) : $totalAkhir, 0, ',', '.') }}
                    </span>
                    <span class="text-xs text-slate-500 block mt-1">
                        Nominal otomatis terkunci • Konsumen tidak perlu mengetik nominal
                    </span>
                </div>

                <div class="pt-2 flex flex-wrap items-center justify-center gap-2">
                    <button
                        type="button"
                        @click="downloadQris('qris-svg-zoom-render', 'png')"
                        class="min-h-[42px] px-4 py-2 rounded-xl bg-slate-900 hover:bg-black text-white font-semibold text-xs flex items-center gap-2 active:scale-[0.98] cursor-pointer"
                        title="Unduh file gambar QR Code PNG berlatar putih"
                    >
                        <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.75" aria-hidden="true">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M4 16v1a3 3 0 003 3h10a3 3 0 003-3v-1m-4-4l-4 4m0 0l-4-4m4 4V4" />
                        </svg>
                        <span>Unduh PNG</span>
                    </button>

                    <button
                        type="button"
                        @click="downloadQris('qris-svg-zoom-render', 'svg')"
                        class="min-h-[42px] px-3.5 py-2 rounded-xl bg-slate-100 hover:bg-slate-200 text-slate-800 font-semibold text-xs active:scale-[0.98] cursor-pointer"
                        title="Unduh file vektor SVG"
                    >
                        <span>SVG</span>
                    </button>

                    <button
                        type="button"
                        wire:click="kirimQrisViaWhatsApp"
                        class="min-h-[42px] px-4 py-2 rounded-xl bg-emerald-600 hover:bg-emerald-500 text-white font-semibold text-xs flex items-center gap-2 active:scale-[0.98] cursor-pointer"
                    >
                        <svg class="w-4 h-4" fill="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                            <path d="M.057 24l1.687-6.163c-1.041-1.804-1.588-3.849-1.587-5.946.003-6.556 5.338-11.891 11.893-11.891 3.181.001 6.167 1.24 8.413 3.488 2.245 2.248 3.481 5.236 3.48 8.414-.003 6.557-5.338 11.892-11.893 11.892-1.99-.001-3.951-.5-5.688-1.448l-6.305 1.654zm6.597-3.807c1.676.995 3.276 1.591 5.392 1.592 5.448 0 9.886-4.434 9.889-9.885.002-5.462-4.415-9.89-9.881-9.892-5.452 0-9.887 4.434-9.889 9.884-.001 2.225.651 3.891 1.746 5.634l-.999 3.648 3.742-.981zm11.387-5.464c-.074-.124-.272-.198-.57-.347-.297-.149-1.758-.868-2.031-.967-.272-.099-.47-.149-.669.149-.198.297-.768.967-.941 1.165-.173.198-.347.223-.644.074-.297-.149-1.255-.462-2.39-1.475-.883-.788-1.48-1.761-1.653-2.059-.173-.297-.018-.458.13-.606.134-.133.297-.347.446-.521.151-.172.2-.296.3-.495.099-.198.05-.372-.025-.521-.075-.148-.669-1.611-.916-2.206-.242-.579-.487-.501-.669-.51l-.57-.01c-.198 0-.52.074-.792.372s-1.04 1.016-1.04 2.479 1.065 2.876 1.213 3.074c.149.198 2.095 3.2 5.076 4.487.709.306 1.263.489 1.694.626.712.226 1.36.194 1.872.118.571-.085 1.758-.719 2.006-1.413.248-.695.248-1.29.173-1.414z"/>
                        </svg>
                        <span>Kirim WA</span>
                    </button>

                    <button
                        type="button"
                        @click="showQrisZoom = false"
                        class="min-h-[42px] px-4 py-2 rounded-xl bg-slate-100 hover:bg-slate-200 text-slate-700 font-semibold text-xs cursor-pointer"
                    >
                        Tutup
                    </button>
                </div>
            </div>
        </div>
    </div>
@endif
