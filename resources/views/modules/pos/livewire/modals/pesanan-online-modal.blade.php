{{-- ===== [POS-ONLINE-PICKUP] MODAL: PEMBAYARAN PESANAN ONLINE (AMBIL DI TOKO) DI KASIR (.ui-v2 opaque) ===== --}}
@if($showPesananOnlineModal)
    <div
        class="ui-v2 fixed inset-0 z-50 flex items-end sm:items-center justify-center sm:p-4 bg-slate-950/65 overscroll-contain"
        role="dialog"
        aria-modal="true"
        aria-labelledby="pesanan-online-modal-title"
        @click.self="$wire.tutupPesananOnlineModal()"
        @keydown.escape.window="$wire.tutupPesananOnlineModal()"
    >
        <div class="w-full sm:max-w-2xl bg-up-bg-surface border-t sm:border border-up-border rounded-t-2xl sm:rounded-2xl max-h-[92dvh] sm:max-h-[88dvh] flex flex-col shadow-2xl overflow-hidden pb-[env(safe-area-inset-bottom)] sm:pb-0">
            <div class="sm:hidden pt-2.5 pb-1 flex justify-center shrink-0" aria-hidden="true">
                <span class="w-10 h-1 rounded-full bg-up-border-strong"></span>
            </div>

            <div class="px-5 py-3.5 border-b border-up-border flex items-center justify-between gap-2 shrink-0">
                <div class="flex items-center gap-2.5 min-w-0">
                    <div class="w-9 h-9 rounded-xl bg-amber-500/12 border border-amber-500/25 flex items-center justify-center text-amber-600 dark:text-amber-400 shrink-0">
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="1.75" viewBox="0 0 24 24" aria-hidden="true">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M16 11V7a4 4 0 00-8 0v4M5 9h14l1 12H4L5 9z" />
                        </svg>
                    </div>
                    <div class="min-w-0">
                        <h3 id="pesanan-online-modal-title" class="text-base font-bold text-up-text truncate">Pesanan Online (Ambil di Toko)</h3>
                        <p class="text-xs text-up-text-muted truncate">Terima pembayaran &amp; serah terima order marketplace / web konsumen di kasir</p>
                    </div>
                </div>
                <button
                    type="button"
                    wire:click="tutupPesananOnlineModal"
                    class="w-11 h-11 sm:w-9 sm:h-9 rounded-xl text-up-text-muted hover:text-up-text hover:bg-up-bg-muted transition-colors cursor-pointer flex items-center justify-center shrink-0"
                    aria-label="Tutup modal pesanan online"
                >
                    <svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12" />
                    </svg>
                </button>
            </div>

            <div class="p-4 sm:p-5 overflow-y-auto overscroll-contain flex-1 space-y-4">
                @if(! $pesananOnlineDetail)
                    {{-- STATE 1: CARI & PILIH PESANAN --}}
                    <div class="space-y-3">
                        <div class="relative flex items-center">
                            <input
                                type="text"
                                wire:model.live.debounce.300ms="pencarianPesananOnline"
                                wire:keydown.enter="pilihPesananOnlinePertama"
                                placeholder="Cari no. order / nama / no. HP pelanggan..."
                                class="ui-input-native w-full pl-10 pr-10 py-2.5 sm:py-2 rounded-xl bg-up-bg-input border border-up-border text-base sm:text-xs font-semibold text-up-text min-h-[44px] sm:min-h-[38px] focus:outline-none focus:border-up-primary focus:ring-2 focus:ring-up-primary/20"
                                autofocus
                            />
                            <div class="absolute left-3 text-up-text-muted pointer-events-none">
                                <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="1.75" viewBox="0 0 24 24" aria-hidden="true">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z" />
                                </svg>
                            </div>
                            @if($pencarianPesananOnline)
                                <button
                                    type="button"
                                    wire:click="$set('pencarianPesananOnline', '')"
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
                            @forelse($pesananOnlineHasil as $po)
                                <div class="p-3.5 rounded-xl bg-up-bg-muted/50 hover:bg-up-bg-muted border border-up-border transition-colors flex flex-col sm:flex-row sm:items-center justify-between gap-3">
                                    <div class="min-w-0">
                                        <div class="flex items-center gap-2 flex-wrap">
                                            <span class="font-mono font-bold text-up-text text-xs">{{ $po->no_transaksi }}</span>
                                            <span class="px-2 py-0.5 rounded-full text-[11px] font-semibold bg-amber-500/15 text-amber-700 dark:text-amber-400 border border-amber-500/25 leading-snug">
                                                Ambil di Toko
                                            </span>
                                            @if($po->status === 'lunas')
                                                <span class="px-2 py-0.5 rounded-full text-[11px] font-semibold bg-up-mint/15 text-emerald-700 dark:text-emerald-400 border border-up-mint/30 leading-snug">
                                                    Lunas — siap serah
                                                </span>
                                            @else
                                                <span class="px-2 py-0.5 rounded-full text-[11px] font-semibold bg-amber-500/15 text-amber-700 dark:text-amber-400 border border-amber-500/30 leading-snug">
                                                    Menunggu Bayar
                                                </span>
                                            @endif
                                        </div>
                                        <p class="text-xs text-up-text font-medium mt-1">
                                            {{ $po->pelanggan?->nama ?? 'Konsumen Umum' }}
                                            <span class="text-up-text-muted">({{ $po->pelanggan?->telepon ?? '-' }})</span>
                                        </p>
                                        <p class="text-xs text-up-text-muted mt-0.5">
                                            {{ $po->items->sum('jumlah') }} item · {{ $po->created_at?->format('d/m/Y H:i') }}
                                        </p>
                                    </div>
                                    <div class="flex sm:flex-col items-center sm:items-end justify-between sm:justify-center gap-2 shrink-0 pt-2 sm:pt-0 border-t sm:border-t-0 border-up-border-subtle">
                                        <span class="font-extrabold text-sm text-emerald-600 dark:text-emerald-400 tabular-nums">
                                            Rp {{ number_format($po->total_akhir, 0, ',', '.') }}
                                        </span>
                                        <button
                                            type="button"
                                            wire:click="pilihPesananOnline({{ $po->id }})"
                                            class="min-h-[42px] sm:min-h-[36px] px-4 py-1.5 rounded-xl bg-up-primary hover:bg-up-primary-dark text-white text-xs font-semibold transition-transform active:scale-[0.98] cursor-pointer"
                                        >
                                            Pilih
                                        </button>
                                    </div>
                                </div>
                            @empty
                                <div class="py-10 text-center text-up-text-muted text-xs">
                                    @if($pencarianPesananOnline)
                                        Tidak ditemukan pesanan untuk pencarian "<span class="text-up-text font-semibold">{{ $pencarianPesananOnline }}</span>".
                                    @else
                                        Belum ada pesanan pickup di cabang ini.
                                    @endif
                                </div>
                            @endforelse
                        </div>
                    </div>
                @else
                    {{-- STATE 2: RINGKASAN & PEMBAYARAN --}}
                    <div class="space-y-4">
                        <div class="p-3.5 rounded-xl bg-up-bg-muted border border-up-border flex flex-wrap items-center justify-between gap-3">
                            <div>
                                <div class="flex items-center gap-2 flex-wrap">
                                    <span class="font-mono font-bold text-sm text-up-text">{{ $pesananOnlineDetail['no_transaksi'] }}</span>
                                    <span class="px-2 py-0.5 rounded-full text-[11px] font-semibold bg-amber-500/15 text-amber-700 dark:text-amber-400 leading-snug">
                                        Ambil di Toko
                                    </span>
                                    @if($pesananOnlineDetail['sudah_lunas'])
                                        <span class="px-2 py-0.5 rounded-full text-[11px] font-semibold bg-up-mint/15 text-emerald-700 dark:text-emerald-400 leading-snug">
                                            Lunas
                                        </span>
                                    @else
                                        <span class="px-2 py-0.5 rounded-full text-[11px] font-semibold bg-amber-500/15 text-amber-700 dark:text-amber-400 leading-snug">
                                            Belum Bayar
                                        </span>
                                    @endif
                                </div>
                                <p class="text-xs text-up-text mt-1 font-medium">
                                    {{ $pesananOnlineDetail['pelanggan_nama'] }} · {{ $pesananOnlineDetail['pelanggan_telepon'] }}
                                </p>
                                <p class="text-xs text-up-text-muted">
                                    Dipesan {{ $pesananOnlineDetail['waktu'] }} · {{ $pesananOnlineDetail['jumlah_item'] }} item
                                </p>
                            </div>
                            <button
                                type="button"
                                wire:click="kembaliKeDaftarPesananOnline"
                                class="min-h-[40px] sm:min-h-[34px] px-3 py-1.5 rounded-xl bg-up-bg-surface hover:bg-up-border border border-up-border text-up-text-secondary text-xs font-semibold cursor-pointer"
                            >
                                Ganti Pesanan
                            </button>
                        </div>

                        <div>
                            <h4 class="text-xs font-semibold text-up-text-secondary uppercase tracking-wider mb-2">Item yang Diserahkan:</h4>
                            <div class="rounded-xl border border-up-border overflow-x-auto">
                                <table class="w-full text-left text-xs">
                                    <thead>
                                        <tr class="border-b border-up-border text-up-text-muted text-[11px] bg-up-bg-muted uppercase font-semibold">
                                            <th class="py-2.5 px-3.5">Item</th>
                                            <th class="py-2.5 px-3.5">Lokasi Barang</th>
                                            <th class="py-2.5 px-3.5 text-center">Qty</th>
                                            <th class="py-2.5 px-3.5 text-right">Subtotal</th>
                                        </tr>
                                    </thead>
                                    <tbody class="divide-y divide-up-border-subtle">
                                        @foreach($pesananOnlineDetail['items'] as $it)
                                            <tr>
                                                <td class="py-2.5 px-3.5 text-up-text font-medium">
                                                    <div>{{ $it['nama'] }}</div>
                                                    <div class="text-[11px] text-up-text-muted font-mono">{{ $it['sku'] ?? '-' }}</div>
                                                </td>
                                                <td class="py-2.5 px-3.5">
                                                    @if(!empty($it['lokasi']))
                                                        <div class="flex flex-wrap gap-1">
                                                            @foreach($it['lokasi'] as $lokasi)
                                                                <span class="px-2 py-0.5 rounded-md text-[11px] font-semibold bg-up-primary/12 text-up-primary border border-up-primary/25 leading-snug">{{ $lokasi }}</span>
                                                            @endforeach
                                                        </div>
                                                    @else
                                                        <span class="text-[11px] text-up-text-muted italic">Belum ada rak</span>
                                                    @endif
                                                </td>
                                                <td class="py-2.5 px-3.5 text-center text-up-text tabular-nums">
                                                    <span class="block font-bold">{{ $it['qty_label'] ?? $it['jumlah'] }}</span>
                                                    @if(!empty($it['qty_dasar']) && $it['qty_dasar'] !== $it['jumlah'])
                                                        <span class="block text-[11px] text-up-text-muted">= {{ $it['qty_dasar'] }} pcs</span>
                                                    @endif
                                                </td>
                                                <td class="py-2.5 px-3.5 text-right text-up-text font-bold tabular-nums">Rp {{ number_format($it['subtotal'], 0, ',', '.') }}</td>
                                            </tr>
                                        @endforeach
                                    </tbody>
                                </table>
                            </div>
                        </div>

                        <div class="p-4 rounded-xl bg-up-mint/12 border border-up-mint/30 flex items-center justify-between">
                            <span class="text-xs font-bold text-up-text uppercase tracking-wider">Total Tagihan</span>
                            <span class="text-2xl font-extrabold text-emerald-600 dark:text-emerald-400 tabular-nums">
                                Rp {{ number_format($pesananOnlineDetail['total'], 0, ',', '.') }}
                            </span>
                        </div>

                        @if($pesananOnlineDetail['sudah_lunas'])
                            <div class="p-3.5 rounded-xl bg-up-mint/15 border border-up-mint/30 space-y-2 text-xs">
                                <div class="text-emerald-700 dark:text-emerald-400 font-bold flex items-center gap-2">
                                    <svg class="w-4 h-4 shrink-0" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M5 13l4 4L19 7"/></svg>
                                    <span>Pembayaran Lunas Online — Cukup serahkan barang fisik ke pelanggan</span>
                                </div>
                                <div class="pt-2 border-t border-up-mint/20 text-up-text-secondary space-y-1">
                                    <div class="flex justify-between">
                                        <span>Metode Pembayaran Online</span>
                                        <span class="text-up-text font-semibold">{{ $pesananOnlineDetail['metode_bayar'] }}</span>
                                    </div>
                                    <div class="flex justify-between">
                                        <span>Tanggal Pelunasan</span>
                                        <span class="text-up-text font-semibold tabular-nums">{{ $pesananOnlineDetail['tanggal_bayar'] ?? '-' }}</span>
                                    </div>
                                </div>
                            </div>
                        @else
                            <div>
                                <label class="block text-xs font-semibold text-up-text-secondary uppercase tracking-wider mb-2">Metode Pembayaran di Toko</label>
                                <div class="grid grid-cols-3 gap-2">
                                    @foreach(['tunai' => 'Tunai', 'qris' => 'QRIS', 'transfer' => 'Transfer'] as $m => $lbl)
                                        <button
                                            type="button"
                                            wire:click="$set('metodeBayarOnline', '{{ $m }}')"
                                            class="min-h-[44px] px-2 rounded-xl border text-center text-xs font-semibold transition-colors cursor-pointer {{ $metodeBayarOnline === $m ? 'bg-up-primary text-white border-up-primary' : 'bg-up-bg-muted border-up-border text-up-text hover:bg-up-bg-surface' }}"
                                        >
                                            {{ $lbl }}
                                        </button>
                                    @endforeach
                                </div>
                            </div>

                            @if($metodeBayarOnline === 'tunai')
                                @if(! $kasAktif)
                                    <div class="p-3 rounded-xl bg-amber-500/15 border border-amber-500/30 text-xs text-amber-700 dark:text-amber-400 font-semibold flex items-center gap-2">
                                        <svg class="w-4 h-4 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2" aria-hidden="true">
                                            <path stroke-linecap="round" stroke-linejoin="round" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z"/>
                                        </svg>
                                        <span>Sesi kas belum dibuka — buka kas dulu (transaksi tunai diblokir)</span>
                                    </div>
                                @endif

                                <div class="space-y-2.5">
                                    <div class="flex flex-wrap items-center justify-between gap-2 text-xs font-semibold text-up-text-secondary">
                                        <span>Nominal Diterima</span>
                                        <div class="flex flex-wrap gap-1.5">
                                            <button type="button" wire:click="setNominalBayarOnline({{ $pesananOnlineDetail['total'] }})" class="min-h-[36px] sm:min-h-[28px] px-2.5 rounded-lg bg-up-bg-muted hover:bg-up-border text-xs font-semibold text-up-text cursor-pointer">Uang Pas</button>
                                            <button type="button" wire:click="setNominalBayarOnline(50000)" class="min-h-[36px] sm:min-h-[28px] px-2.5 rounded-lg bg-up-bg-muted hover:bg-up-border text-xs font-semibold text-up-text cursor-pointer">50k</button>
                                            <button type="button" wire:click="setNominalBayarOnline(100000)" class="min-h-[36px] sm:min-h-[28px] px-2.5 rounded-lg bg-up-bg-muted hover:bg-up-border text-xs font-semibold text-up-text cursor-pointer">100k</button>
                                            <button type="button" wire:click="setNominalBayarOnline(200000)" class="min-h-[36px] sm:min-h-[28px] px-2.5 rounded-lg bg-up-bg-muted hover:bg-up-border text-xs font-semibold text-up-text cursor-pointer">200k</button>
                                        </div>
                                    </div>
                                    <input
                                        type="text"
                                        inputmode="numeric"
                                        wire:model.live.debounce.300ms="nominalBayarOnline"
                                        class="ui-input-native w-full px-4 py-3 rounded-xl bg-up-bg-input border border-up-border text-xl font-extrabold text-up-text tabular-nums min-h-[50px]"
                                        placeholder="0"
                                    />
                                    <div class="flex justify-between items-center p-3.5 rounded-xl bg-up-bg-muted border border-up-border">
                                        <span class="text-xs font-semibold text-up-text-secondary uppercase tracking-wider">Kembalian</span>
                                        <span class="font-extrabold text-xl tabular-nums {{ $kembalianOnline > 0 ? 'text-emerald-600 dark:text-emerald-400' : 'text-up-text' }}">
                                            Rp {{ number_format($kembalianOnline, 0, ',', '.') }}
                                        </span>
                                    </div>
                                </div>
                            @else
                                <div class="p-4 rounded-xl bg-up-bg-muted text-center text-xs text-up-text-secondary border border-up-border">
                                    <span>Silakan scan QRIS / konfirmasi bukti transfer sebesar</span>
                                    <strong class="text-up-text block mt-1.5 text-lg font-extrabold tabular-nums">
                                        Rp {{ number_format($pesananOnlineDetail['total'], 0, ',', '.') }}
                                    </strong>
                                </div>
                            @endif
                        @endif

                        {{-- Edukasi Garansi & T&C (Flat layout without nested cards) --}}
                        <div class="p-4 rounded-xl bg-up-primary/8 border border-up-primary/25 space-y-2.5">
                            <div class="flex items-center justify-between gap-2">
                                <span class="font-bold text-xs text-up-text flex items-center gap-2">
                                    <span class="w-2 h-2 rounded-full bg-up-mint shrink-0" aria-hidden="true"></span>
                                    <span>Ketentuan Garansi &amp; T&amp;C Serah Terima Sparepart</span>
                                </span>
                                <span class="px-2 py-0.5 rounded-full bg-up-primary/15 text-up-primary text-[11px] font-semibold shrink-0 leading-snug">Wajib Diinfokan</span>
                            </div>

                            <div class="text-xs text-up-text-secondary space-y-1.5 pl-3 border-l-2 border-up-primary/40">
                                <p class="font-semibold text-up-text">Poin T&amp;C yang wajib disampaikan kasir ke konsumen:</p>
                                <ul class="list-disc list-inside space-y-1 pl-1">
                                    <li>Masa garansi toko <strong>3 hari kalender</strong> terhitung mulai tanggal penyerahan barang hari ini.</li>
                                    <li>Segel toko &amp; barcode pada sparepart wajib utuh tanpa sobek atau bekas modifikasi/solder.</li>
                                    <li>Garansi gugur bila ada cacat fisik (LCD pecah, fleksibel sobek, terkena air, atau salah pasang).</li>
                                    <li>Simpan struk transaksi ber-QR yang diberikan kasir sebagai bukti sah verifikasi retur anti-fraud.</li>
                                </ul>
                            </div>

                            <label class="flex items-start gap-2.5 pt-2 border-t border-up-primary/15 cursor-pointer select-none min-h-[44px]">
                                <input
                                    type="checkbox"
                                    wire:model.live="konfirmasiGaransiOnline"
                                    class="mt-1 w-4 h-4 rounded border-up-mint text-up-mint focus:ring-up-mint/30 shrink-0"
                                />
                                <span class="text-xs font-semibold text-up-text leading-snug">
                                    Saya (Kasir) telah menginfokan masa garansi sparepart &amp; seluruh poin T&amp;C di atas langsung kepada konsumen saat penyerahan barang.
                                </span>
                            </label>
                        </div>
                    </div>
                @endif
            </div>

            {{-- Opsi Cetak Langsung Struk Kasir --}}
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
                    wire:click="tutupPesananOnlineModal"
                    class="flex-1 min-h-[44px] py-2.5 rounded-xl bg-up-bg-muted hover:bg-up-border text-up-text-secondary font-semibold text-xs cursor-pointer transition-colors"
                >
                    Tutup
                </button>
                @if($pesananOnlineDetail)
                    @if($pesananOnlineDetail['sudah_lunas'])
                        <button
                            type="button"
                            wire:click="serahkanPesananOnline"
                            @disabled(! $konfirmasiGaransiOnline)
                            class="flex-1 min-h-[44px] py-2.5 rounded-xl bg-emerald-600 hover:bg-emerald-500 text-white font-bold text-xs transition-transform active:scale-[0.98] cursor-pointer disabled:opacity-50 disabled:cursor-not-allowed"
                        >
                            Serahkan Barang Fisik
                        </button>
                    @else
                        <button
                            type="button"
                            wire:click="bayarOnlineOrder"
                            @disabled(($metodeBayarOnline === 'tunai' && ! $kasAktif) || ! $konfirmasiGaransiOnline)
                            class="flex-1 min-h-[44px] py-2.5 rounded-xl bg-emerald-600 hover:bg-emerald-500 text-white font-bold text-xs transition-transform active:scale-[0.98] cursor-pointer disabled:opacity-50 disabled:cursor-not-allowed"
                        >
                            Terima Pembayaran &amp; Serahkan
                        </button>
                    @endif
                @endif
            </div>
        </div>
    </div>
@endif
