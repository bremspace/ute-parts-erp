@if($printerSubTab === 'struk')
    <!-- SUB-TAB 1: KUSTOMISASI TEMPLATE STRUK / FAKTUR KASIR -->
    <div class="grid grid-cols-1 lg:grid-cols-12 gap-6">
        <div class="lg:col-span-7 space-y-6">
            <x-ui.card class="p-6 space-y-5">
                <div>
                    <h3 class="text-sm font-bold text-slate-900 dark:text-white">Pengaturan Template Struk &amp; Faktur</h3>
                    <p class="text-xs text-slate-500 dark:text-slate-400 mt-0.5">Kustomisasi identitas toko, rincian faktur, QR code retur garansi, dan ketentuan.</p>
                </div>

                <form wire:submit.prevent="simpanTemplateStruk" class="space-y-5">
                    <div class="space-y-3">
                        <h4 class="text-xs font-bold text-slate-900 dark:text-white uppercase tracking-wider flex items-center gap-2">
                            <span class="w-2 h-2 rounded-full bg-up-primary"></span>
                            <span>Identitas &amp; Header Struk Toko</span>
                        </h4>

                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                            <div>
                                <label class="block text-xs font-semibold text-slate-700 dark:text-slate-300 mb-1">Nama Toko / Brand *</label>
                                <input type="text" wire:model.live.debounce.300ms="strukForm.nama_toko" class="ui-input w-full text-xs font-bold" placeholder="Contoh: BREMSPACE">
                                @error('strukForm.nama_toko') <span class="text-xs text-rose-500">{{ $message }}</span> @enderror
                            </div>
                            <div>
                                <label class="block text-xs font-semibold text-slate-700 dark:text-slate-300 mb-1">Slogan / Sub-header</label>
                                <input type="text" wire:model.live.debounce.300ms="strukForm.slogan" class="ui-input w-full text-xs" placeholder="Contoh: Pusat Sparepart & Servis HP">
                            </div>
                        </div>

                        <div>
                            <label class="block text-xs font-semibold text-slate-700 dark:text-slate-300 mb-1">Alamat Toko</label>
                            <input type="text" wire:model.live.debounce.300ms="strukForm.alamat" class="ui-input w-full text-xs" placeholder="Contoh: Jl. Veteran No. 12, Jakarta">
                        </div>

                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                            <div>
                                <label class="block text-xs font-semibold text-slate-700 dark:text-slate-300 mb-1">No. Telepon / WhatsApp</label>
                                <input type="text" wire:model.live.debounce.300ms="strukForm.telepon" class="ui-input w-full text-xs" placeholder="Contoh: 0812-3456-7890">
                            </div>
                            <div>
                                <label class="block text-xs font-semibold text-slate-700 dark:text-slate-300 mb-1">Website / Media Sosial</label>
                                <input type="text" wire:model.live.debounce.300ms="strukForm.website_medsos" class="ui-input w-full text-xs" placeholder="Contoh: www.bremspace.com / @bremspace">
                            </div>
                        </div>
                    </div>

                    <div class="pt-4 border-t border-slate-200 dark:border-slate-800 space-y-3">
                        <h4 class="text-xs font-bold text-slate-900 dark:text-white uppercase tracking-wider flex items-center gap-2">
                            <span class="w-2 h-2 rounded-full bg-emerald-500"></span>
                            <span>Komponen &amp; Informasi Transaksi</span>
                        </h4>

                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-2 text-xs">
                            <label class="flex items-center gap-2 p-2.5 rounded-xl border border-slate-200 dark:border-slate-800 bg-slate-50 dark:bg-slate-800/40 cursor-pointer">
                                <input type="checkbox" wire:model.live="strukForm.show_cabang" class="rounded border-slate-300 dark:border-slate-700 text-up-primary focus:ring-up-primary/30">
                                <span class="text-slate-700 dark:text-slate-200">Tampilkan Nama Cabang</span>
                            </label>
                            <label class="flex items-center gap-2 p-2.5 rounded-xl border border-slate-200 dark:border-slate-800 bg-slate-50 dark:bg-slate-800/40 cursor-pointer">
                                <input type="checkbox" wire:model.live="strukForm.show_waktu" class="rounded border-slate-300 dark:border-slate-700 text-up-primary focus:ring-up-primary/30">
                                <span class="text-slate-700 dark:text-slate-200">Tampilkan Tanggal &amp; Waktu</span>
                            </label>
                            <label class="flex items-center gap-2 p-2.5 rounded-xl border border-slate-200 dark:border-slate-800 bg-slate-50 dark:bg-slate-800/40 cursor-pointer">
                                <input type="checkbox" wire:model.live="strukForm.show_kasir" class="rounded border-slate-300 dark:border-slate-700 text-up-primary focus:ring-up-primary/30">
                                <span class="text-slate-700 dark:text-slate-200">Tampilkan Nama Kasir</span>
                            </label>
                            <label class="flex items-center gap-2 p-2.5 rounded-xl border border-slate-200 dark:border-slate-800 bg-slate-50 dark:bg-slate-800/40 cursor-pointer">
                                <input type="checkbox" wire:model.live="strukForm.show_pelanggan" class="rounded border-slate-300 dark:border-slate-700 text-up-primary focus:ring-up-primary/30">
                                <span class="text-slate-700 dark:text-slate-200">Tampilkan Nama Pelanggan</span>
                            </label>
                            <label class="flex items-center gap-2 p-2.5 rounded-xl border border-slate-200 dark:border-slate-800 bg-slate-50 dark:bg-slate-800/40 cursor-pointer sm:col-span-2">
                                <input type="checkbox" wire:model.live="strukForm.show_subtotal_breakdown" class="rounded border-slate-300 dark:border-slate-700 text-up-primary focus:ring-up-primary/30">
                                <span class="text-slate-700 dark:text-slate-200">Pisahkan Subtotal Jasa &amp; Sparepart (Bila Ada)</span>
                            </label>
                        </div>
                    </div>

                    <div class="pt-4 border-t border-slate-200 dark:border-slate-800 space-y-3">
                        <div class="flex items-center justify-between">
                            <h4 class="text-xs font-bold text-slate-900 dark:text-white uppercase tracking-wider flex items-center gap-2">
                                <span class="w-2 h-2 rounded-full bg-rose-500"></span>
                                <span>QR Code Faktur Retur &amp; Garansi Anti-Fraud</span>
                            </h4>
                            <x-ui.badge variant="info">Fitur Retur Instan</x-ui.badge>
                        </div>

                        <div class="p-3.5 rounded-2xl bg-up-primary/10 border border-up-primary/20 space-y-2">
                            <label class="flex items-center gap-2 cursor-pointer">
                                <input type="checkbox" wire:model.live="strukForm.show_qr_retur" class="rounded border-slate-300 dark:border-slate-700 text-up-primary focus:ring-up-primary/30">
                                <span class="text-xs font-bold text-slate-900 dark:text-white">Cetak QR Code Nomor Faktur pada Struk</span>
                            </label>
                            <p class="text-xs text-slate-600 dark:text-slate-300">
                                Memudahkan pemindaian struk menggunakan kamera atau scanner barcode di halaman Retur Konsumen untuk verifikasi instan riwayat transaksi &amp; nomor seri barang.
                            </p>
                        </div>

                        @if($strukForm['show_qr_retur'] ?? true)
                            <div class="grid grid-cols-1 sm:grid-cols-2 gap-3 pt-1">
                                <div>
                                    <label class="block text-xs font-semibold text-slate-700 dark:text-slate-300 mb-1">Teks Petunjuk di Bawah QR</label>
                                    <input type="text" wire:model.live.debounce.300ms="strukForm.qr_caption" class="ui-input w-full text-xs" placeholder="Contoh: Scan QR ini untuk retur & klaim garansi">
                                </div>
                                <div>
                                    <label class="block text-xs font-semibold text-slate-700 dark:text-slate-300 mb-1">Ukuran QR Code (modul)</label>
                                    <select wire:model.live="strukForm.qr_size" class="ui-input w-full text-xs">
                                        <option value="3">Kecil (3) — ~36px</option>
                                        <option value="4">Sedang (4) — ~48px, direkomendasikan</option>
                                        <option value="5">Besar (5) — ~60px</option>
                                    </select>
                                    <p class="text-xs text-slate-500 dark:text-slate-400 mt-1">Ukuran modul printer. Pilih lebih besar bila QR kurang terbaca.</p>
                                </div>
                            </div>
                        @endif
                    </div>

                    <div class="pt-4 border-t border-slate-200 dark:border-slate-800 space-y-3">
                        <h4 class="text-xs font-bold text-slate-900 dark:text-white uppercase tracking-wider flex items-center gap-2">
                            <span class="w-2 h-2 rounded-full bg-amber-500"></span>
                            <span>Ketentuan Garansi, Retur &amp; Footer</span>
                        </h4>

                        <div>
                            <label class="block text-xs font-semibold text-slate-700 dark:text-slate-300 mb-1">Ucapan Penutup / Terima Kasih *</label>
                            <input type="text" wire:model.live.debounce.300ms="strukForm.footer_text" class="ui-input w-full text-xs" placeholder="Contoh: Terima kasih atas kunjungan Anda!">
                        </div>
                        <div>
                            <label class="block text-xs font-semibold text-slate-700 dark:text-slate-300 mb-1">Kebijakan Retur &amp; Garansi Konsumen</label>
                            <textarea wire:model.live.debounce.300ms="strukForm.kebijakan_retur" rows="2" class="ui-input w-full text-xs" placeholder="Contoh: Maksimal retur/garansi 3 hari sejak tanggal pembelian dengan membawa struk ber-QR ini."></textarea>
                        </div>
                        <div>
                            <label class="block text-xs font-semibold text-slate-700 dark:text-slate-300 mb-1">Catatan Kaki Tambahan</label>
                            <input type="text" wire:model.live.debounce.300ms="strukForm.catatan_kaki" class="ui-input w-full text-xs" placeholder="Contoh: Segel garansi toko wajib utuh & unit tidak cacat fisik.">
                        </div>
                    </div>

                    <div class="pt-4 border-t border-slate-200 dark:border-slate-800 space-y-3">
                        <label class="block text-xs font-semibold text-slate-700 dark:text-slate-300 mb-1">Format Kertas Default Transaksi</label>
                        <div class="grid grid-cols-1 sm:grid-cols-3 gap-2">
                            @foreach([
                                '80mm' => ['title' => 'Struk 80mm', 'desc' => 'Default Rekomendasi (Lebar & Lengkap)'],
                                '58mm' => ['title' => 'Struk 58mm', 'desc' => 'Printer Mini / Bluetooth BLE'],
                                'a4' => ['title' => 'Faktur A4', 'desc' => 'Printer Kantor / Laserjet'],
                            ] as $wKey => $wInfo)
                                <label class="p-3 rounded-xl border cursor-pointer transition-colors {{ ($strukForm['default_width'] ?? '') === $wKey ? 'border-up-primary bg-up-primary/10' : 'border-slate-200 dark:border-slate-800 bg-slate-50 dark:bg-slate-800/40' }}">
                                    <input type="radio" wire:model.live="strukForm.default_width" value="{{ $wKey }}" class="sr-only">
                                    <p class="text-xs font-bold text-slate-900 dark:text-white">{{ $wInfo['title'] }}</p>
                                    <p class="text-xs text-slate-500 dark:text-slate-400 mt-0.5">{{ $wInfo['desc'] }}</p>
                                </label>
                            @endforeach
                        </div>
                    </div>

                    @include('partials.printer-hardware-section', ['form' => 'strukForm', 'label' => 'Struk & Faktur POS'])

                    <div class="pt-4 border-t border-slate-200 dark:border-slate-800 flex items-center justify-between gap-3">
                        <x-ui.button type="submit" variant="primary">Simpan Kustomisasi Template Struk</x-ui.button>
                        <span class="text-xs text-slate-500 dark:text-slate-400">Format aktif: <strong class="text-slate-900 dark:text-white">{{ strtoupper($strukForm['default_width'] ?? '80MM') }}</strong></span>
                    </div>
                </form>
            </x-ui.card>
        </div>

        <!-- Live Pratinjau Interaktif Struk Thermal -->
        <div class="lg:col-span-5 space-y-4">
            <x-ui.card class="p-6 space-y-4">
                <div>
                    <h3 class="text-sm font-bold text-slate-900 dark:text-white">Pratinjau Struk Thermal Live</h3>
                    <p class="text-xs text-slate-500 dark:text-slate-400 mt-0.5">Hasil cetak fisik sesuai kustomisasi template Anda.</p>
                </div>

                <div class="flex flex-col items-center justify-center p-4 sm:p-6 bg-slate-100 dark:bg-slate-950/60 rounded-2xl border border-slate-200 dark:border-slate-800">
                    <div class="bg-white text-black rounded-xl font-mono shadow-xl space-y-1.5 border border-slate-300 select-text"
                         style="font-size: 10px; width: {{ ($strukForm['default_width'] ?? '') === '58mm' ? '216px' : '302px' }}; max-width: 100%; padding: {{ ($strukForm['default_width'] ?? '') === '58mm' ? '8px 10px' : '12px 14px' }}; margin: 0 auto; line-height: 1.25;">
                        <div class="text-center pb-0.5 space-y-0.5">
                            <h3 class="text-sm font-black tracking-wider text-gray-900 uppercase">{{ $strukForm['nama_toko'] ?: 'UTEParts' }}</h3>
                            <p style="font-size: 9px;" class="text-gray-700 font-semibold uppercase">{{ $strukForm['slogan'] ?: 'SPAREPARTS/ACCESORIES/SERVICE' }}</p>
                            @if(!empty($strukForm['alamat']))
                                <p style="font-size: 8px; line-height: 1.2;" class="text-gray-600">{{ $strukForm['alamat'] }}</p>
                            @endif
                            @if(!empty($strukForm['telepon']))
                                <p style="font-size: 8.5px;" class="text-gray-700">Telp/WA: {{ $strukForm['telepon'] }}</p>
                            @endif
                            @if($strukForm['show_cabang'] ?? false)
                                <p style="font-size: 8.5px;" class="text-gray-800 font-semibold">Cabang Pusat - Sukabumi</p>
                            @endif
                        </div>

                        <div class="flex flex-row items-center justify-between gap-2 py-1">
                            @if($strukForm['show_qr_retur'] ?? true)
                                <div class="shrink-0 flex items-center justify-center">
                                    {!! app(\App\Modules\Wms\Services\QrCodeService::class)->generateSvg('TRX-C01-20261113-0016', 68, 0) !!}
                                </div>
                            @endif
                            <div class="flex-1 text-left space-y-0.5" style="font-size: 8.5px; line-height: 1.2;">
                                <div class="font-bold text-gray-900">{{ $strukForm['website_medsos'] ?: 'www.uteparts.id' }}</div>
                                @if($strukForm['show_waktu'] ?? true)
                                    <div class="text-gray-700">{{ now()->format('d/m/Y H:i') }}</div>
                                @endif
                                <div style="font-size: 8px;" class="text-gray-500">{{ $strukForm['qr_caption'] ?: 'Scan QR ini untuk retur & klaim garansi' }}</div>
                            </div>
                        </div>

                        <div class="border-t border-dashed border-gray-400 my-1"></div>

                        <div class="space-y-0.5" style="font-size: 9px; line-height: 1.2;">
                            <div class="flex justify-between">
                                <span class="text-gray-600">No. TRX:</span>
                                <span class="font-bold text-gray-900">TRX-C01-20261113-0016</span>
                            </div>
                            @if($strukForm['show_kasir'] ?? true)
                                <div class="flex justify-between">
                                    <span class="text-gray-600">Kasir:</span>
                                    <span class="text-gray-900">{{ auth()->user()?->name ?? 'Super Admin UteParts' }}</span>
                                </div>
                            @endif
                            @if($strukForm['show_pelanggan'] ?? true)
                                <div class="flex justify-between">
                                    <span class="text-gray-600">Pelanggan:</span>
                                    <span class="text-gray-900 font-medium">Umum</span>
                                </div>
                            @endif
                        </div>

                        <div class="space-y-1.5 my-1" style="font-size: 9px;">
                            <div>
                                <div class="font-bold text-gray-900 break-words" style="font-size: 9.5px;">LCD+TS VIVO (Y20/Y21/Y22/Y33S/Y35) BLACK OG SUPER</div>
                                <div class="flex justify-between items-baseline mt-0.5 gap-1">
                                    <span class="flex-1 min-w-0">
                                        1 PCS x <span class="line-through text-gray-400 mr-1">Rp 125.000</span>
                                        <span class="font-bold text-gray-900">Rp 110.000</span>
                                    </span>
                                    <span class="font-bold text-gray-900 text-right whitespace-nowrap shrink-0 tabular-nums">110.000</span>
                                </div>
                            </div>
                        </div>

                        @if($strukForm['show_subtotal_breakdown'] ?? false)
                            <div class="space-y-0.5 text-gray-600" style="font-size: 9px;">
                                <div class="flex justify-between gap-1"><span>Subtotal Retail:</span><span class="whitespace-nowrap shrink-0">Rp 125.000</span></div>
                                <div class="flex justify-between gap-1"><span>Pot Mitra:</span><span class="text-red-600 whitespace-nowrap shrink-0">-Rp 15.000</span></div>
                            </div>
                        @endif

                        <div class="space-y-0.5" style="font-size: 9px; line-height: 1.2;">
                            <div class="flex justify-between gap-1"><span class="text-gray-600">Subtotal:</span><span class="whitespace-nowrap shrink-0">Rp 110.000</span></div>
                            <div class="flex justify-between items-baseline font-black text-xs text-gray-950 py-0.5 gap-1">
                                <span>TOTAL:</span>
                                <span style="font-size: 13px;" class="whitespace-nowrap shrink-0">Rp 110.000</span>
                            </div>
                            <div class="flex justify-between text-gray-800 gap-1"><span class="text-gray-600">BAYAR (TUNAI):</span><span class="font-bold whitespace-nowrap shrink-0">Rp 110.000</span></div>
                            <div class="flex justify-between text-gray-800 gap-1"><span class="text-gray-600">KEMBALI:</span><span class="font-bold whitespace-nowrap shrink-0">Rp 0</span></div>
                            <div class="flex justify-between text-gray-600 gap-1"><span>Sisa Saldo Poin:</span><span class="whitespace-nowrap shrink-0">0 pts</span></div>
                        </div>

                        <div class="border-t border-dashed border-gray-400 my-1"></div>

                        <div class="text-center text-gray-600 space-y-0.5 pt-0.5" style="font-size: 8.5px; line-height: 1.2;">
                            <p class="font-bold text-gray-900">Garansi: 3 Hari Toko (s/d 16/11/2026)</p>
                            <p class="font-medium text-gray-700">{{ $strukForm['footer_text'] ?: 'Terima kasih atas kunjungan Anda!' }}</p>
                            <p style="font-size: 8px;" class="text-gray-500">{{ $strukForm['kebijakan_retur'] ?: 'Segel toko wajib utuh & fisik barang tidak cacat.' }}</p>
                            @if(!empty($strukForm['catatan_kaki']))
                                <p style="font-size: 8px;" class="text-gray-400">{{ $strukForm['catatan_kaki'] }}</p>
                            @endif
                        </div>
                    </div>
                </div>
            </x-ui.card>
        </div>
    </div>
@elseif($printerSubTab === 'label')
    <!-- SUB-TAB 2: LABEL BARCODE & QR MASTER PRODUK -->
    <div class="grid grid-cols-1 lg:grid-cols-12 gap-6">
        <div class="lg:col-span-7 space-y-6">
            <x-ui.card class="p-6 space-y-5">
                <div>
                    <h3 class="text-sm font-bold text-slate-900 dark:text-white">Pengaturan Label QR &amp; Barcode Produk</h3>
                    <p class="text-xs text-slate-500 dark:text-slate-400 mt-0.5">Konfigurasi dimensi label thermal roll dan margin custom.</p>
                </div>

                <form wire:submit.prevent="simpanPengaturanPrinter" class="space-y-5">
                    <div>
                        <label class="block text-xs font-semibold text-slate-700 dark:text-slate-300 mb-1.5">Preset Ukuran Label Produk</label>
                        <select wire:model.live="printerForm.label_preset" class="ui-input w-full text-xs font-medium">
                            <option value="33x15">33mm &times; 15mm (Default Rekomendasi)</option>
                            <option value="40x20">40mm &times; 20mm (Sedang)</option>
                            <option value="50x30">50mm &times; 30mm (Besar)</option>
                            <option value="58x40">58mm &times; 40mm (Ekstra Besar)</option>
                            <option value="custom">Custom (Atur Manual)</option>
                        </select>
                        <p class="text-xs text-slate-500 dark:text-slate-400 mt-1">Default preset 33mm &times; 15mm adalah standar label rak dan sparepart HP.</p>
                    </div>

                    <div class="grid grid-cols-2 gap-3">
                        <div>
                            <label class="block text-xs font-semibold text-slate-700 dark:text-slate-300 mb-1">Lebar Label (mm)</label>
                            <input type="number" step="0.5" wire:model.live="printerForm.label_width" class="ui-input w-full text-xs font-mono">
                            @error('printerForm.label_width') <span class="text-xs text-rose-500">{{ $message }}</span> @enderror
                        </div>
                        <div>
                            <label class="block text-xs font-semibold text-slate-700 dark:text-slate-300 mb-1">Tinggi Label (mm)</label>
                            <input type="number" step="0.5" wire:model.live="printerForm.label_height" class="ui-input w-full text-xs font-mono">
                            @error('printerForm.label_height') <span class="text-xs text-rose-500">{{ $message }}</span> @enderror
                        </div>
                    </div>

                    <div>
                        <label class="block text-xs font-semibold text-slate-700 dark:text-slate-300 mb-2">Margin &amp; Padding Kertas Label (mm)</label>
                        <div class="grid grid-cols-4 gap-2">
                            <div>
                                <span class="block text-xs text-slate-500 dark:text-slate-400 mb-1">Atas</span>
                                <input type="number" step="0.5" wire:model.live="printerForm.label_margin_top" class="ui-input w-full text-xs font-mono text-center">
                            </div>
                            <div>
                                <span class="block text-xs text-slate-500 dark:text-slate-400 mb-1">Bawah</span>
                                <input type="number" step="0.5" wire:model.live="printerForm.label_margin_bottom" class="ui-input w-full text-xs font-mono text-center">
                            </div>
                            <div>
                                <span class="block text-xs text-slate-500 dark:text-slate-400 mb-1">Kiri</span>
                                <input type="number" step="0.5" wire:model.live="printerForm.label_margin_left" class="ui-input w-full text-xs font-mono text-center">
                            </div>
                            <div>
                                <span class="block text-xs text-slate-500 dark:text-slate-400 mb-1">Kanan</span>
                                <input type="number" step="0.5" wire:model.live="printerForm.label_margin_right" class="ui-input w-full text-xs font-mono text-center">
                            </div>
                        </div>
                    </div>

                    <div class="space-y-2 pt-2 border-t border-slate-200 dark:border-slate-800">
                        <label class="block text-xs font-semibold text-slate-700 dark:text-slate-300 mb-1">Konten Label QR</label>
                        <div class="grid grid-cols-1 sm:grid-cols-3 gap-2">
                            <label class="flex items-center gap-2 p-2.5 rounded-xl border border-slate-200 dark:border-slate-800 bg-slate-50 dark:bg-slate-800/40 cursor-pointer">
                                <input type="checkbox" wire:model.live="printerForm.label_show_brand" class="rounded border-slate-300 dark:border-slate-700 text-up-primary focus:ring-up-primary/30">
                                <span class="text-xs text-slate-700 dark:text-slate-200">Brand Toko</span>
                            </label>
                            <label class="flex items-center gap-2 p-2.5 rounded-xl border border-slate-200 dark:border-slate-800 bg-slate-50 dark:bg-slate-800/40 cursor-pointer">
                                <input type="checkbox" wire:model.live="printerForm.label_show_price" class="rounded border-slate-300 dark:border-slate-700 text-up-primary focus:ring-up-primary/30">
                                <span class="text-xs text-slate-700 dark:text-slate-200">Harga Jual</span>
                            </label>
                            <label class="flex items-center gap-2 p-2.5 rounded-xl border border-slate-200 dark:border-slate-800 bg-slate-50 dark:bg-slate-800/40 cursor-pointer">
                                <input type="checkbox" wire:model.live="printerForm.label_show_sku" class="rounded border-slate-300 dark:border-slate-700 text-up-primary focus:ring-up-primary/30">
                                <span class="text-xs text-slate-700 dark:text-slate-200">Teks SKU</span>
                            </label>
                        </div>
                    </div>

                    <div class="pt-4 border-t border-slate-200 dark:border-slate-800 flex items-center justify-between gap-3">
                        <x-ui.button type="submit" variant="primary">Simpan Pengaturan Label QR</x-ui.button>
                        <span class="text-xs text-slate-500 dark:text-slate-400">Preset: <strong class="text-slate-900 dark:text-white">{{ $printerForm['label_width'] }}mm &times; {{ $printerForm['label_height'] }}mm</strong></span>
                    </div>
                    @include('partials.printer-hardware-section', ['form' => 'printerForm', 'label' => 'Label Barcode & QR SKU'])
                </form>
            </x-ui.card>
        </div>

        <div class="lg:col-span-5 space-y-6">
            <x-ui.card class="p-6 space-y-4">
                <div>
                    <h3 class="text-sm font-bold text-slate-900 dark:text-white">Simulasi Tampilan Label QR</h3>
                    <p class="text-xs text-slate-500 dark:text-slate-400 mt-0.5">Ukuran proporsional: {{ $printerForm['label_width'] }}mm &times; {{ $printerForm['label_height'] }}mm</p>
                </div>

                <div class="flex flex-col items-center justify-center p-6 bg-slate-100 dark:bg-slate-950/60 rounded-2xl border border-slate-200 dark:border-slate-800">
                    <div class="bg-white text-black rounded shadow-lg overflow-hidden border border-slate-300 flex items-center"
                         style="width: {{ min(360, max(180, (float)$printerForm['label_width'] * 7)) }}px; height: {{ min(180, max(85, (float)$printerForm['label_height'] * 7)) }}px; padding: {{ (float)$printerForm['label_margin_top'] * 2.5 }}px {{ (float)$printerForm['label_margin_right'] * 2.5 }}px {{ (float)$printerForm['label_margin_bottom'] * 2.5 }}px {{ (float)$printerForm['label_margin_left'] * 2.5 }}px;">
                        <div class="shrink-0 flex items-center justify-center bg-gray-50 border border-gray-200 rounded p-1" style="width: {{ min(80, max(45, (float)$printerForm['label_height'] * 5)) }}px; height: {{ min(80, max(45, (float)$printerForm['label_height'] * 5)) }}px;">
                            {!! app(\App\Modules\Wms\Services\QrCodeService::class)->generateSvg('UTP-DEMO-001', 70, 0) !!}
                        </div>
                        <div class="ml-2.5 min-w-0 flex-1 flex flex-col justify-center font-sans" style="line-height: 1.2;">
                            @if($printerForm['label_show_brand'])
                                <span style="font-size: 9px;" class="font-black uppercase tracking-wider text-indigo-700 truncate">{{ $strukForm['nama_toko'] ?: 'BREMSPACE' }}</span>
                            @endif
                            <span style="font-size: 10px;" class="font-bold text-gray-900 line-clamp-2 mt-0.5">LCD Touchscreen iPhone 13 Pro Max</span>
                            @if($printerForm['label_show_sku'])
                                <span style="font-size: 8px;" class="font-mono font-semibold text-gray-600 mt-0.5 truncate">SKU: LCD-IP13PM-OLED</span>
                            @endif
                            @if($printerForm['label_show_price'])
                                <span style="font-size: 10px;" class="font-black text-emerald-700 mt-1">Rp 1.450.000</span>
                            @endif
                        </div>
                    </div>
                    <span class="text-xs text-slate-500 dark:text-slate-400 mt-3 font-mono">Skala pratinjau ~7x layar</span>
                </div>

                <div class="p-3 rounded-xl bg-slate-50 dark:bg-slate-800/40 border border-slate-200 dark:border-slate-700/60 text-xs text-slate-600 dark:text-slate-300 space-y-1.5">
                    <p class="font-bold text-slate-900 dark:text-white">Panduan Printer Thermal Roll:</p>
                    <p>&bull; <strong>Ukuran 33mm &times; 15mm</strong> adalah ukuran standar label barcode 3 kolom / 1 kolom yang umum digunakan di toko sparepart &amp; servis.</p>
                    <p>&bull; QR Code vector SVG dapat di-scan secara presisi dari jarak dekat.</p>
                    <p>&bull; Margin dapat disesuaikan jika hasil cetak printer fisik sedikit bergeser.</p>
                </div>

                <div class="pt-3 border-t border-slate-200 dark:border-slate-800">
                    <a href="{{ route('barcode.print') }}" target="_blank" class="ui-btn ui-btn-primary w-full justify-center text-xs">
                        Buka Sampel Cetak Label
                    </a>
                </div>
            </x-ui.card>
        </div>
    </div>
@endif
