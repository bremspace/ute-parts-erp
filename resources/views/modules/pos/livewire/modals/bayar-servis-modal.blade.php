{{-- ===== [POS-SERVIS] MODAL: PEMBAYARAN SERVIS DI KASIR POS (.ui-v2 opaque) ===== --}}
@if($showBayarServisModal)
    @php
        $servisTiketSlug = !empty($selectedServisDetail['no_tiket']) ? \Illuminate\Support\Str::slug($selectedServisDetail['no_tiket']) : 'tiket';
    @endphp
    <div
        class="ui-v2 fixed inset-0 z-50 flex items-end sm:items-center justify-center sm:p-4 bg-slate-950/65 overscroll-contain"
        role="dialog"
        aria-modal="true"
        aria-labelledby="bayar-servis-modal-title"
        @click.self="$wire.tutupBayarServisModal()"
        @keydown.escape.window="if (showQrisZoom) { showQrisZoom = false; } else { $wire.tutupBayarServisModal(); }"
        x-data="{
            showQrisZoom: false,
            downloadQris(format = 'png') {
                const svgContainer = document.getElementById('qris-svg-render-servis');
                if (!svgContainer) return;
                const svg = svgContainer.querySelector('svg');
                if (!svg) return;
                const serializer = new XMLSerializer();
                const svgStr = serializer.serializeToString(svg);

                if (format === 'svg') {
                    const blob = new Blob([svgStr], { type: 'image/svg+xml;charset=utf-8' });
                    const url = URL.createObjectURL(blob);
                    const a = document.createElement('a');
                    a.href = url;
                    a.download = 'QRIS-SERVIS-{{ $servisTiketSlug }}-' + Date.now() + '.svg';
                    document.body.appendChild(a);
                    a.click();
                    document.body.removeChild(a);
                    URL.revokeObjectURL(url);
                    return;
                }

                const img = new Image();
                const svgBlob = new Blob([svgStr], { type: 'image/svg+xml;charset=utf-8' });
                const url = URL.createObjectURL(svgBlob);
                img.onload = () => {
                    const canvas = document.createElement('canvas');
                    canvas.width = 600;
                    canvas.height = 600;
                    const ctx = canvas.getContext('2d');
                    ctx.fillStyle = '#FFFFFF';
                    ctx.fillRect(0, 0, 600, 600);
                    ctx.drawImage(img, 40, 40, 520, 520);
                    URL.revokeObjectURL(url);
                    const pngUrl = canvas.toDataURL('image/png');
                    const a = document.createElement('a');
                    a.href = pngUrl;
                    a.download = 'QRIS-SERVIS-{{ $servisTiketSlug }}-' + Date.now() + '.png';
                    document.body.appendChild(a);
                    a.click();
                    document.body.removeChild(a);
                };
                img.src = url;
            }
        }"
    >
        <div class="w-full sm:max-w-2xl bg-up-bg-surface border-t sm:border border-up-border rounded-t-2xl sm:rounded-2xl max-h-[92dvh] sm:max-h-[88dvh] flex flex-col shadow-2xl overflow-hidden pb-[env(safe-area-inset-bottom)] sm:pb-0">
            <div class="sm:hidden pt-2.5 pb-1 flex justify-center shrink-0" aria-hidden="true">
                <span class="w-10 h-1 rounded-full bg-up-border-strong"></span>
            </div>

            <div class="px-5 py-3.5 border-b border-up-border flex items-center justify-between gap-2 shrink-0">
                <div class="flex items-center gap-2.5 min-w-0">
                    <div class="w-9 h-9 rounded-xl bg-sky-500/12 border border-sky-500/25 flex items-center justify-center text-sky-600 dark:text-sky-400 shrink-0">
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="1.75" viewBox="0 0 24 24" aria-hidden="true">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M10.325 4.317c.426-1.756 2.924-1.756 3.35 0a1.724 1.724 0 002.573 1.066c1.543-.94 3.31.826 2.37 2.37a1.724 1.724 0 001.065 2.572c1.756.426 1.756 2.924 0 3.35a1.724 1.724 0 00-1.066 2.573c.94 1.543-.826 3.31-2.37 2.37a1.724 1.724 0 00-2.572 1.065c-.426 1.756-2.924 1.756-3.35 0a1.724 1.724 0 00-2.573-1.066c-1.543.94-3.31-.826-2.37-2.37a1.724 1.724 0 00-1.065-2.572c-1.756-.426-1.756-2.924 0-3.35a1.724 1.724 0 001.066-2.573c-.94-1.543.826-3.31 2.37-2.37.996.608 2.296.07 2.572-1.065z" />
                        </svg>
                    </div>
                    <div class="min-w-0">
                        <h3 id="bayar-servis-modal-title" class="text-base font-bold text-up-text truncate">Pembayaran Servis di Kasir POS</h3>
                        <p class="text-xs text-up-text-muted truncate">Penyatuan kas masuk laci kasir untuk pelunasan tiket servis</p>
                    </div>
                </div>
                <button
                    type="button"
                    wire:click="tutupBayarServisModal"
                    class="w-11 h-11 sm:w-9 sm:h-9 rounded-xl text-up-text-muted hover:text-up-text hover:bg-up-bg-muted transition-colors cursor-pointer flex items-center justify-center shrink-0"
                    aria-label="Tutup modal pembayaran servis"
                >
                    <svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12" />
                    </svg>
                </button>
            </div>

            <div class="p-4 sm:p-5 overflow-y-auto overscroll-contain flex-1 space-y-4">
                @if(! $selectedServisDetail)
                    {{-- STATE 1: PILIH TIKET SERVIS --}}
                    <div class="space-y-3">
                        <div class="relative flex items-center">
                            <input
                                type="text"
                                wire:model.live.debounce.300ms="searchServis"
                                placeholder="Cari no tiket / nama / no hp / tipe hp..."
                                class="ui-input-native w-full pl-10 pr-10 py-2.5 sm:py-2 rounded-xl bg-up-bg-input border border-up-border text-base sm:text-xs font-semibold text-up-text min-h-[44px] sm:min-h-[38px] focus:outline-none focus:border-up-primary focus:ring-2 focus:ring-up-primary/20"
                                autofocus
                            />
                            <div class="absolute left-3 text-up-text-muted pointer-events-none">
                                <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="1.75" viewBox="0 0 24 24" aria-hidden="true">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z" />
                                </svg>
                            </div>
                            @if($searchServis)
                                <button
                                    type="button"
                                    wire:click="$set('searchServis', '')"
                                    class="absolute right-1.5 w-9 h-9 rounded-lg text-up-text-muted hover:text-up-text flex items-center justify-center cursor-pointer"
                                    aria-label="Hapus pencarian"
                                >
                                    <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true">
                                        <path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12" />
                                    </svg>
                                </button>
                            @endif
                        </div>

                        <div class="space-y-2 max-h-[55vh] overflow-y-auto overscroll-contain pr-1">
                            @forelse($daftarServisSiapBayar as $ts)
                                <div class="p-3.5 rounded-xl bg-up-bg-muted/50 hover:bg-up-bg-muted border border-up-border transition-colors flex flex-col sm:flex-row sm:items-center justify-between gap-3">
                                    <div class="min-w-0">
                                        <div class="flex items-center gap-2 flex-wrap">
                                            <span class="font-mono font-bold text-up-text text-xs">{{ $ts->no_tiket }}</span>
                                            <span class="px-2 py-0.5 rounded-full text-[11px] font-semibold bg-sky-500/15 text-sky-700 dark:text-sky-400 border border-sky-500/25 leading-snug">
                                                {{ ucfirst($ts->status) }}
                                            </span>
                                        </div>
                                        <p class="text-xs text-up-text font-medium mt-1">
                                            {{ $ts->pelanggan?->nama ?? $ts->nama_pelanggan ?? 'Pelanggan Umum' }}
                                            <span class="text-up-text-muted">({{ $ts->pelanggan?->telepon ?? $ts->telepon_pelanggan ?? '-' }})</span>
                                        </p>
                                        <p class="text-xs text-up-text-muted mt-0.5 truncate">
                                            {{ $ts->jenis_hp }}{{ $ts->seri_hp ? ' · '.$ts->seri_hp : '' }} — {{ $ts->keluhan }}
                                        </p>
                                    </div>
                                    <div class="flex sm:flex-col items-center sm:items-end justify-between sm:justify-center gap-1.5 shrink-0 pt-2 sm:pt-0 border-t sm:border-t-0 border-up-border-subtle">
                                        <div class="sm:text-right">
                                            <span class="text-[11px] uppercase font-semibold text-up-text-muted block">Estimasi</span>
                                            <span class="font-extrabold text-sm text-emerald-600 dark:text-emerald-400 tabular-nums">
                                                Rp {{ number_format($ts->estimasi_biaya ?? 0, 0, ',', '.') }}
                                            </span>
                                            @if($ts->getPerubahanLingkup() !== [])
                                                <span class="block text-[11px] font-semibold text-amber-600 dark:text-amber-400 mt-0.5">+ tambahan</span>
                                            @endif
                                        </div>
                                        <button
                                            type="button"
                                            wire:click="pilihTiketServis({{ $ts->id }})"
                                            class="min-h-[42px] sm:min-h-[36px] px-4 py-1.5 rounded-xl bg-up-primary hover:bg-up-primary-dark text-white text-xs font-semibold transition-transform active:scale-[0.98] cursor-pointer"
                                        >
                                            Pilih
                                        </button>
                                    </div>
                                </div>
                            @empty
                                <div class="py-10 text-center text-up-text-muted text-xs">
                                    Tidak ada tiket servis siap bayar (status selesai/diambil belum lunas) di cabang ini.
                                </div>
                            @endforelse
                        </div>
                    </div>
                @else
                    {{-- STATE 2: DETAIL TAGIHAN & PEMBAYARAN --}}
                    <div class="space-y-4">
                        <div class="p-3.5 rounded-xl bg-up-bg-muted border border-up-border flex flex-wrap items-center justify-between gap-3">
                            <div>
                                <div class="flex items-center gap-2 flex-wrap">
                                    <span class="font-mono font-bold text-sm text-up-text">{{ $selectedServisDetail['no_tiket'] }}</span>
                                    <span class="px-2 py-0.5 rounded-full text-[11px] font-semibold bg-sky-500/15 text-sky-700 dark:text-sky-400 leading-snug">
                                        {{ ucfirst($selectedServisDetail['status']) }}
                                    </span>
                                </div>
                                <p class="text-xs text-up-text mt-1 font-medium">
                                    {{ $selectedServisDetail['pelanggan_nama'] }} · {{ $selectedServisDetail['pelanggan_telepon'] }}
                                </p>
                                <p class="text-xs text-up-text-muted">
                                    Unit: <span class="text-up-text font-medium">{{ $selectedServisDetail['jenis_hp'] }}</span>
                                </p>
                            </div>
                            <button
                                type="button"
                                wire:click="$set('selectedServisDetail', null)"
                                class="min-h-[40px] sm:min-h-[34px] px-3 py-1.5 rounded-xl bg-up-bg-surface hover:bg-up-border border border-up-border text-up-text-secondary text-xs font-semibold cursor-pointer"
                            >
                                Ganti Tiket
                            </button>
                        </div>

                        <div>
                            <h4 class="text-xs font-semibold text-up-text-secondary uppercase tracking-wider mb-2">Rincian Pekerjaan &amp; Suku Cadang:</h4>
                            <div class="rounded-xl border border-up-border overflow-x-auto">
                                <table class="w-full text-left text-xs">
                                    <thead>
                                        <tr class="border-b border-up-border text-up-text-muted text-[11px] bg-up-bg-muted uppercase font-semibold">
                                            <th class="py-2.5 px-3.5">Item</th>
                                            <th class="py-2.5 px-3.5 text-center">Qty</th>
                                            <th class="py-2.5 px-3.5 text-right">Harga</th>
                                            <th class="py-2.5 px-3.5 text-right">Subtotal</th>
                                        </tr>
                                    </thead>
                                    <tbody class="divide-y divide-up-border-subtle">
                                        @foreach($selectedServisDetail['items'] as $it)
                                            <tr>
                                                <td class="py-2.5 px-3.5 text-up-text font-medium">{{ $it['nama'] }}</td>
                                                <td class="py-2.5 px-3.5 text-center text-up-text tabular-nums">{{ $it['qty'] }}</td>
                                                <td class="py-2.5 px-3.5 text-right text-up-text-secondary tabular-nums">Rp {{ number_format($it['harga'], 0, ',', '.') }}</td>
                                                <td class="py-2.5 px-3.5 text-right text-up-text font-bold tabular-nums">Rp {{ number_format($it['subtotal'], 0, ',', '.') }}</td>
                                            </tr>
                                        @endforeach
                                    </tbody>
                                </table>
                            </div>
                        </div>

                        <div class="p-4 rounded-xl bg-up-mint/12 border border-up-mint/30 flex items-center justify-between">
                            <span class="text-xs font-bold text-up-text uppercase tracking-wider">Total Tagihan Servis</span>
                            <span class="text-2xl font-extrabold text-emerald-600 dark:text-emerald-400 tabular-nums">
                                Rp {{ number_format($selectedServisDetail['total'], 0, ',', '.') }}
                            </span>
                        </div>

                        <div>
                            <label class="block text-xs font-semibold text-up-text-secondary uppercase tracking-wider mb-2">Metode Pembayaran</label>
                            <div class="grid grid-cols-2 sm:grid-cols-4 gap-2">
                                @foreach(['tunai' => 'Tunai (Kas Laci)', 'transfer' => 'Transfer Bank', 'qris' => 'QRIS', 'split' => 'Split'] as $m => $lbl)
                                    <button
                                        type="button"
                                        wire:click="$set('servisMetodeBayar', '{{ $m }}')"
                                        class="min-h-[44px] px-2 rounded-xl border text-center text-xs font-semibold transition-colors cursor-pointer {{ $servisMetodeBayar === $m ? 'bg-up-primary text-white border-up-primary' : 'bg-up-bg-muted border-up-border text-up-text hover:bg-up-bg-surface' }}"
                                    >
                                        {{ $lbl }}
                                    </button>
                                @endforeach
                            </div>
                        </div>

                        @if($servisMetodeBayar === 'tunai')
                            <div class="space-y-2.5">
                                <div class="flex flex-wrap items-center justify-between gap-2 text-xs font-semibold text-up-text-secondary">
                                    <span>Jumlah Bayar (Tunai)</span>
                                    <div class="flex flex-wrap gap-1.5">
                                        <button type="button" wire:click="$set('servisJumlahBayar', {{ $selectedServisDetail['total'] }})" class="min-h-[36px] sm:min-h-[28px] px-2.5 rounded-lg bg-up-bg-muted hover:bg-up-border text-xs font-semibold text-up-text cursor-pointer">Uang Pas</button>
                                        <button type="button" wire:click="$set('servisJumlahBayar', 50000)" class="min-h-[36px] sm:min-h-[28px] px-2.5 rounded-lg bg-up-bg-muted hover:bg-up-border text-xs font-semibold text-up-text cursor-pointer">50k</button>
                                        <button type="button" wire:click="$set('servisJumlahBayar', 100000)" class="min-h-[36px] sm:min-h-[28px] px-2.5 rounded-lg bg-up-bg-muted hover:bg-up-border text-xs font-semibold text-up-text cursor-pointer">100k</button>
                                        <button type="button" wire:click="$set('servisJumlahBayar', 200000)" class="min-h-[36px] sm:min-h-[28px] px-2.5 rounded-lg bg-up-bg-muted hover:bg-up-border text-xs font-semibold text-up-text cursor-pointer">200k</button>
                                    </div>
                                </div>
                                <input
                                    type="text"
                                    inputmode="numeric"
                                    wire:model.live="servisJumlahBayar"
                                    class="ui-input-native w-full px-4 py-3 rounded-xl bg-up-bg-input border border-up-border text-xl font-extrabold text-up-text tabular-nums min-h-[50px]"
                                />
                                @if($servisKembalian > 0)
                                    <div class="p-3.5 rounded-xl bg-up-bg-muted border border-up-border flex items-center justify-between text-xs">
                                        <span class="text-up-text-secondary font-medium">Kembalian:</span>
                                        <span class="font-extrabold text-base text-emerald-600 dark:text-emerald-400 tabular-nums">Rp {{ number_format($servisKembalian, 0, ',', '.') }}</span>
                                    </div>
                                @endif
                            </div>
                        @elseif($servisMetodeBayar === 'split')
                            <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                                <div>
                                    <label class="block text-xs font-semibold text-up-text-secondary mb-1">Porsi Tunai (Kas Laci)</label>
                                    <input
                                        type="text"
                                        inputmode="numeric"
                                        x-format-number
                                        wire:model.live.debounce.300ms="servisSplitTunai"
                                        class="ui-input-native w-full px-3.5 py-2.5 rounded-xl bg-up-bg-input border border-up-border text-base sm:text-xs font-bold text-up-text tabular-nums min-h-[44px] sm:min-h-[40px]"
                                    />
                                </div>
                                <div>
                                    <label class="block text-xs font-semibold text-up-text-secondary mb-1">Porsi Non-Tunai</label>
                                    <input
                                        type="text"
                                        inputmode="numeric"
                                        x-format-number
                                        wire:model.live.debounce.300ms="servisSplitNonTunai"
                                        class="ui-input-native w-full px-3.5 py-2.5 rounded-xl bg-up-bg-input border border-up-border text-base sm:text-xs font-bold text-up-text tabular-nums min-h-[44px] sm:min-h-[40px]"
                                    />
                                </div>
                            </div>
                        @elseif($servisMetodeBayar === 'qris')
                            <div class="p-4 rounded-xl bg-up-bg-muted border border-up-border text-center space-y-3" wire:poll.3s="cekStatusQrisOtomatis">
                                @if($qrisKasirSvg)
                                    <div class="flex flex-col items-center">
                                        <button
                                            type="button"
                                            id="qris-svg-render-servis"
                                            @click="showQrisZoom = true"
                                            class="p-3 bg-white rounded-xl border border-up-border inline-block cursor-pointer group relative hover:ring-2 hover:ring-up-primary transition-colors"
                                            title="Klik untuk memperbesar tampilan QRIS"
                                        >
                                            <div class="w-40 h-40 flex items-center justify-center pointer-events-none">
                                                {!! $qrisKasirSvg !!}
                                            </div>
                                        </button>

                                        <span class="text-base font-extrabold text-up-primary tabular-nums mt-2 block">
                                            Rp {{ number_format($selectedServisDetail['total'] ?? 0, 0, ',', '.') }}
                                        </span>
                                        <span class="text-xs text-up-text-muted">Scan QRIS dinamis untuk menyelesaikan pembayaran servis</span>

                                        <div class="mt-3 flex flex-wrap items-center justify-center gap-2">
                                            <button
                                                type="button"
                                                @click="showQrisZoom = true"
                                                class="min-h-[40px] sm:min-h-[34px] px-3 rounded-lg bg-up-primary/12 hover:bg-up-primary/20 text-up-primary text-xs font-semibold flex items-center gap-1.5 cursor-pointer"
                                            >
                                                <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="1.75" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0zM10 7v3m0 0v3m0-3h3m-3 0H7"/></svg>
                                                <span>Perbesar</span>
                                            </button>
                                            <button
                                                type="button"
                                                @click="downloadQris('png')"
                                                class="min-h-[40px] sm:min-h-[34px] px-3 rounded-lg bg-up-bg-surface hover:bg-up-border text-up-text border border-up-border text-xs font-semibold flex items-center gap-1.5 cursor-pointer"
                                                title="Unduh file gambar QR Code"
                                            >
                                                <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="1.75" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M4 16v1a3 3 0 003 3h10a3 3 0 003-3v-1m-4-4l-4 4m0 0l-4-4m4 4V4"/></svg>
                                                <span>Unduh PNG</span>
                                            </button>
                                            <button
                                                type="button"
                                                wire:click="cekStatusQrisManual"
                                                wire:loading.attr="disabled"
                                                class="min-h-[40px] sm:min-h-[34px] px-3 rounded-lg bg-up-bg-surface hover:bg-up-border text-up-text border border-up-border text-xs font-semibold flex items-center gap-1.5 cursor-pointer disabled:opacity-50"
                                            >
                                                <span wire:loading.remove wire:target="cekStatusQrisManual" class="inline-flex items-center gap-1.5">
                                                    <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="1.75" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M4 4v5h.582m15.356 2A8.001 8.001 0 004.582 9m0 0H9m11 11v-5h-.581m0 0a8.003 8.003 0 01-15.357-2m15.357 2H15"/></svg>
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
                                            <button
                                                type="button"
                                                wire:click="kirimQrisViaWhatsApp"
                                                class="min-h-[40px] sm:min-h-[34px] px-3 rounded-lg bg-emerald-600 hover:bg-emerald-500 text-white text-xs font-semibold flex items-center gap-1.5 cursor-pointer"
                                            >
                                                <span>Kirim WA</span>
                                            </button>
                                        </div>
                                    </div>
                                @else
                                    <span class="text-xs text-up-text-muted">QRIS dinamis belum diatur di menu Pengaturan.</span>
                                @endif
                            </div>
                        @endif

                        @if($selectedServisDetail['status'] === 'selesai')
                            <label class="flex items-center gap-2.5 p-3 rounded-xl bg-up-bg-muted border border-up-border cursor-pointer min-h-[44px]">
                                <input
                                    type="checkbox"
                                    wire:model="servisUbahStatusDiambil"
                                    class="w-4 h-4 rounded text-up-primary focus:ring-0 border-up-border"
                                />
                                <span class="text-xs text-up-text font-medium">
                                    Serahkan unit ke pelanggan sekarang (status tiket berubah ke <strong class="text-emerald-600 dark:text-emerald-400">Diambil</strong>)
                                </span>
                            </label>
                        @endif

                        <div>
                            <label class="block text-xs font-semibold text-up-text-secondary mb-1">Catatan Tambahan (opsional)</label>
                            <input
                                type="text"
                                wire:model="servisCatatan"
                                placeholder="Contoh: No ref transfer / garansi khusus..."
                                class="ui-input-native w-full px-3.5 py-2.5 rounded-xl bg-up-bg-input border border-up-border text-base sm:text-xs text-up-text min-h-[44px] sm:min-h-[40px]"
                            />
                        </div>
                    </div>
                @endif
            </div>

            {{-- Opsi Cetak Langsung Struk --}}
            <div
                class="mx-4 sm:mx-5 mb-3 px-3.5 py-2.5 rounded-xl bg-up-bg-muted border border-up-border flex items-center justify-between shrink-0"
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
                <div class="flex items-center gap-2">
                    <span class="text-xs font-semibold text-up-text">Cetak Langsung Struk</span>
                    <template x-if="printerName">
                        <span class="px-2 py-0.5 rounded bg-up-mint/15 text-[11px] text-emerald-700 dark:text-emerald-400 font-semibold truncate max-w-[140px]" x-text="printerName"></span>
                    </template>
                </div>
                <label class="relative inline-flex items-center cursor-pointer">
                    <input type="checkbox" :checked="autoDirect" @change="toggleDirect()" class="sr-only peer">
                    <div class="w-10 h-5 bg-up-border-strong rounded-full peer peer-checked:after:translate-x-5 peer-checked:after:border-white after:content-[''] after:absolute after:top-[2px] after:left-[2px] after:bg-white after:rounded-full after:h-4 after:w-4 after:transition-transform peer-checked:bg-emerald-500"></div>
                </label>
            </div>

            <div class="px-5 py-3.5 border-t border-up-border bg-up-bg-surface flex gap-2.5 shrink-0">
                <button
                    type="button"
                    wire:click="tutupBayarServisModal"
                    class="flex-1 min-h-[44px] py-2.5 rounded-xl bg-up-bg-muted hover:bg-up-border text-up-text-secondary font-semibold text-xs cursor-pointer transition-colors"
                >
                    Tutup
                </button>
                @if($selectedServisDetail)
                    <button
                        type="button"
                        wire:click="prosesBayarServis"
                        wire:loading.attr="disabled"
                        wire:target="prosesBayarServis"
                        class="flex-1 min-h-[44px] py-2.5 rounded-xl bg-up-primary hover:bg-up-primary-dark text-white font-bold text-xs cursor-pointer transition-transform active:scale-[0.98] disabled:opacity-60"
                    >
                        Proses Bayar &amp; Struk POS
                    </button>
                @endif
            </div>
        </div>

        {{-- FULLSCREEN POPUP ZOOM QRIS SERVIS (Opaque Light Card for crisp camera scan contrast) --}}
        <div
            x-show="showQrisZoom"
            x-cloak
            role="dialog"
            aria-modal="true"
            aria-label="Perbesar QRIS Servis"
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
                    class="absolute top-3.5 right-3.5 w-10 h-10 rounded-full bg-slate-100 hover:bg-slate-200 text-slate-700 flex items-center justify-center cursor-pointer"
                    aria-label="Tutup tampilan QRIS"
                >
                    <svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12" />
                    </svg>
                </button>

                <div class="space-y-1">
                    <div class="inline-flex items-center px-3 py-1 rounded-full bg-indigo-50 text-indigo-700 font-bold text-[11px] tracking-wider uppercase leading-snug">
                        QRIS DINAMIS • SERVIS
                    </div>
                    <h3 class="text-lg font-extrabold text-slate-900 uppercase tracking-tight">
                        {{ $qrisMerchantName ?: 'QRIS TOKO' }}
                    </h3>
                    <span class="text-xs text-slate-500 font-mono block">
                        Tiket: {{ $selectedServisDetail['no_tiket'] ?? 'SERVIS' }}
                    </span>
                </div>

                <div class="w-64 h-64 sm:w-72 sm:h-72 mx-auto p-3.5 bg-white rounded-2xl border border-slate-200 flex items-center justify-center">
                    {!! $qrisKasirSvg !!}
                </div>

                <div>
                    <span class="text-xs text-slate-500 font-semibold block uppercase tracking-wider">Total Pelunasan Servis</span>
                    <span class="text-3xl font-extrabold text-indigo-600 tabular-nums tracking-tight block">
                        Rp {{ number_format($selectedServisDetail['total'] ?? 0, 0, ',', '.') }}
                    </span>
                    <span class="text-xs text-slate-500 block mt-1">
                        Nominal terkunci otomatis • Konsumen tidak perlu mengetik nominal
                    </span>
                </div>

                <div class="pt-2 flex flex-wrap items-center justify-center gap-2">
                    <button
                        type="button"
                        @click="downloadQris('png')"
                        class="min-h-[42px] px-4 py-2 rounded-xl bg-slate-900 hover:bg-black text-white font-semibold text-xs flex items-center gap-2 active:scale-[0.98] cursor-pointer"
                    >
                        <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.75" aria-hidden="true">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M4 16v1a3 3 0 003 3h10a3 3 0 003-3v-1m-4-4l-4 4m0 0l-4-4m4 4V4" />
                        </svg>
                        <span>Unduh PNG</span>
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
