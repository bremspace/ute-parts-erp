@if($printerSubTab === 'laporan')
    <!-- SUB-TAB 5: FORMAT CETAK LAPORAN KEUANGAN & AUDIT -->
    <div class="grid grid-cols-1 lg:grid-cols-12 gap-6">
        <div class="lg:col-span-7 space-y-6">
            <x-ui.card class="p-6 space-y-5">
                <div>
                    <h3 class="text-sm font-bold text-slate-900 dark:text-white">Format Cetak Laporan Keuangan &amp; Operasional</h3>
                    <p class="text-xs text-slate-500 dark:text-slate-400 mt-0.5">Atur ukuran kertas (A4, F4, Letter), orientasi lanskap, margin, dan 3 kolom tanda tangan otorisasi akuntansi.</p>
                </div>

                <form wire:submit.prevent="simpanPengaturanLaporanDoc" class="space-y-5">
                    <div class="space-y-4">
                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                            <div>
                                <label class="block text-xs font-semibold text-slate-700 dark:text-slate-300 mb-1.5">Ukuran Kertas Laporan *</label>
                                <select wire:model="laporanDocForm.paper_size" class="ui-input w-full text-xs">
                                    <option value="a4">A4 (210 &times; 297 mm) — Standar Akuntansi</option>
                                    <option value="f4">F4 / Folio (215 &times; 330 mm)</option>
                                    <option value="letter">Letter (8.5 &times; 11 in)</option>
                                </select>
                            </div>
                            <div>
                                <label class="block text-xs font-semibold text-slate-700 dark:text-slate-300 mb-1.5">Orientasi Kertas *</label>
                                <select wire:model="laporanDocForm.orientation" class="ui-input w-full text-xs">
                                    <option value="landscape">Lanskap (Landscape) — Direkomendasikan untuk Tabel</option>
                                    <option value="portrait">Potret (Portrait)</option>
                                </select>
                            </div>
                        </div>

                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                            <div>
                                <label class="block text-xs font-semibold text-slate-700 dark:text-slate-300 mb-1.5">Margin Kertas (mm) *</label>
                                <input type="number" step="1" min="2" max="30" wire:model="laporanDocForm.margin_mm" class="ui-input w-full text-xs" />
                            </div>
                            <div>
                                <label class="block text-xs font-semibold text-slate-700 dark:text-slate-300 mb-1.5">Ukuran Huruf *</label>
                                <select wire:model="laporanDocForm.font_size" class="ui-input w-full text-xs">
                                    <option value="8pt">8 pt (Kompak)</option>
                                    <option value="9pt">9 pt (Standar Laporan)</option>
                                    <option value="10pt">10 pt (Besar)</option>
                                </select>
                            </div>
                        </div>

                        <div class="p-4 rounded-xl bg-slate-50 dark:bg-slate-800/40 border border-slate-200 dark:border-slate-700/60 space-y-3">
                            <div class="text-xs font-bold text-slate-900 dark:text-white uppercase tracking-wider mb-2">Visibilitas &amp; Audit Trail Laporan</div>
                            <label class="flex items-center gap-3 cursor-pointer">
                                <input type="checkbox" wire:model="laporanDocForm.show_kop" class="rounded text-up-primary focus:ring-up-primary" />
                                <span class="text-xs text-slate-700 dark:text-slate-300">Tampilkan KOP &amp; Identitas Entitas Perusahaan</span>
                            </label>
                            <label class="flex items-center gap-3 cursor-pointer">
                                <input type="checkbox" wire:model="laporanDocForm.show_ttd" class="rounded text-up-primary focus:ring-up-primary" />
                                <span class="text-xs text-slate-700 dark:text-slate-300">Tampilkan 3 Kolom Tanda Tangan Otorisasi (Pembuat, Pemeriksa, Penyetuju)</span>
                            </label>
                            <label class="flex items-center gap-3 cursor-pointer">
                                <input type="checkbox" wire:model="laporanDocForm.show_audit_footer" class="rounded text-up-primary focus:ring-up-primary" />
                                <span class="text-xs text-slate-700 dark:text-slate-300">Tampilkan Catatan Kaki Audit Trail (User pencetak &amp; Timestamp cetak)</span>
                            </label>
                        </div>

                        <div class="grid grid-cols-1 sm:grid-cols-3 gap-3">
                            <div>
                                <label class="block text-xs font-semibold text-slate-700 dark:text-slate-300 mb-1.5">Jabatan Pembuat</label>
                                <input type="text" wire:model="laporanDocForm.jabatan_pembuat" class="ui-input w-full text-xs" />
                            </div>
                            <div>
                                <label class="block text-xs font-semibold text-slate-700 dark:text-slate-300 mb-1.5">Jabatan Pemeriksa</label>
                                <input type="text" wire:model="laporanDocForm.jabatan_pemeriksa" class="ui-input w-full text-xs" />
                            </div>
                            <div>
                                <label class="block text-xs font-semibold text-slate-700 dark:text-slate-300 mb-1.5">Jabatan Penyetuju</label>
                                <input type="text" wire:model="laporanDocForm.jabatan_penyetuju" class="ui-input w-full text-xs" />
                            </div>
                        </div>
                    </div>

                    <div class="flex justify-end pt-3 border-t border-slate-200 dark:border-slate-800">
                        <x-ui.button type="submit" variant="primary" size="sm">Simpan Format Laporan</x-ui.button>
                    </div>
                    @include('partials.printer-hardware-section', ['form' => 'laporanDocForm', 'label' => 'Laporan Keuangan & Pajak'])
                </form>
            </x-ui.card>
        </div>

        <div class="lg:col-span-5 space-y-4">
            <x-ui.card class="p-6 space-y-4">
                <div>
                    <h3 class="text-sm font-bold text-slate-900 dark:text-white">Pratinjau Format Laporan</h3>
                    <p class="text-xs text-slate-500 dark:text-slate-400 mt-0.5">Simulasi tata letak dokumen laporan keuangan cetak.</p>
                </div>

                <div class="p-4 rounded-xl bg-white text-slate-900 border border-slate-200 space-y-3 font-sans shadow-md" style="font-size: 10px;">
                    @if(!empty($laporanDocForm['show_kop']))
                        <div class="flex justify-between items-start border-b-2 border-slate-900 pb-2">
                            <div>
                                <div class="font-black text-xs text-slate-900">{{ $strukForm['nama_toko'] ?? 'BREMSPACE' }}</div>
                                <div style="font-size: 9px;" class="text-slate-500">{{ $strukForm['alamat'] ?? 'Kantor Pusat' }}</div>
                            </div>
                            <div class="text-right">
                                <div style="font-size: 10px;" class="font-black uppercase">LAPORAN PAJAK BULANAN</div>
                                <div style="font-size: 8px;" class="text-slate-500">Periode: 01/10/2026 s/d 31/10/2026</div>
                            </div>
                        </div>
                    @endif

                    <div class="grid grid-cols-3 gap-2 bg-slate-50 p-2 rounded text-center" style="font-size: 9px;">
                        <div>PPN Keluaran: <strong class="block text-slate-900">Rp 12.450.000</strong></div>
                        <div>PPN Masukan: <strong class="block text-amber-700">Rp 4.200.000</strong></div>
                        <div>Terutang: <strong class="block text-emerald-700">Rp 8.250.000</strong></div>
                    </div>

                    <table class="w-full border-collapse" style="font-size: 8px;">
                        <thead>
                            <tr class="bg-slate-100 text-slate-800">
                                <th class="p-1 border border-slate-300 text-left">No. Transaksi</th>
                                <th class="p-1 border border-slate-300 text-right">DPP (Rp)</th>
                                <th class="p-1 border border-slate-300 text-right">PPN (Rp)</th>
                            </tr>
                        </thead>
                        <tbody>
                            <tr>
                                <td class="p-1 border border-slate-200 font-mono">TRX-20261025-001</td>
                                <td class="p-1 border border-slate-200 text-right font-mono">1.200.000</td>
                                <td class="p-1 border border-slate-200 text-right font-mono font-bold">132.000</td>
                            </tr>
                        </tbody>
                    </table>

                    @if(!empty($laporanDocForm['show_ttd']))
                        <div class="grid grid-cols-3 gap-2 text-center pt-3 text-slate-700 border-t border-slate-200" style="font-size: 7.5px;">
                            <div>
                                <div>Dibuat:</div>
                                <div style="font-size: 6.5px;" class="text-slate-400">{{ $laporanDocForm['jabatan_pembuat'] ?? 'Staf Kasir' }}</div>
                                <div class="mt-4 pt-1 border-t border-slate-400 font-semibold">( Admin )</div>
                            </div>
                            <div>
                                <div>Diperiksa:</div>
                                <div style="font-size: 6.5px;" class="text-slate-400">{{ $laporanDocForm['jabatan_pemeriksa'] ?? 'Kepala Cabang' }}</div>
                                <div class="mt-4 pt-1 border-t border-slate-400 font-semibold">( Spv )</div>
                            </div>
                            <div>
                                <div>Disetujui:</div>
                                <div style="font-size: 6.5px;" class="text-slate-400">{{ $laporanDocForm['jabatan_penyetuju'] ?? 'Direktur' }}</div>
                                <div class="mt-4 pt-1 border-t border-slate-400 font-semibold">( Owner )</div>
                            </div>
                        </div>
                    @endif

                    @if(!empty($laporanDocForm['show_audit_footer']))
                        <div style="font-size: 7px;" class="text-slate-400 flex justify-between border-t border-dashed border-slate-200 pt-1">
                            <span>Dicetak: {{ auth()->user()?->name ?? 'User' }}</span>
                            <span>Dokumen Resmi ERP</span>
                        </div>
                    @endif
                </div>
            </x-ui.card>
        </div>
    </div>
@elseif($printerSubTab === 'pengiriman')
    <!-- SUB-TAB 6: FORMAT LABEL PENGIRIMAN EKSPEDISI -->
    <div class="grid grid-cols-1 lg:grid-cols-12 gap-6">
        <div class="lg:col-span-7 space-y-6">
            <x-ui.card class="p-6 space-y-5">
                <div>
                    <h3 class="text-sm font-bold text-slate-900 dark:text-white">Format Label Pengiriman Ekspedisi (Pesanan Online)</h3>
                    <p class="text-xs text-slate-500 dark:text-slate-400 mt-0.5">Atur ukuran stiker thermal pengiriman (100x150, 80x100), informasi pengirim, QR nomor resi, dan stiker peringatan fragile.</p>
                </div>

                <form wire:submit.prevent="simpanPengaturanLabelPengiriman" class="space-y-5">
                    <div class="space-y-4">
                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                            <div>
                                <label class="block text-xs font-semibold text-slate-700 dark:text-slate-300 mb-1.5">Ukuran Stiker Label *</label>
                                <select wire:model="labelPengirimanForm.paper_size" class="ui-input w-full text-xs">
                                    <option value="100x150">100 &times; 150 mm (Standar Thermal Ekspedisi JNE/J&amp;T/SiCepat)</option>
                                    <option value="80x100">80 &times; 100 mm (Label Box Sedang)</option>
                                    <option value="80mm">80 mm Continuous (Roll Kasir Thermal)</option>
                                    <option value="a6">A6 (105 &times; 148 mm)</option>
                                </select>
                            </div>
                            <div>
                                <label class="block text-xs font-semibold text-slate-700 dark:text-slate-300 mb-1.5">Margin Label (mm) *</label>
                                <input type="number" step="1" min="0" max="20" wire:model="labelPengirimanForm.margin_mm" class="ui-input w-full text-xs" />
                            </div>
                        </div>

                        <div class="p-4 rounded-xl bg-slate-50 dark:bg-slate-800/40 border border-slate-200 dark:border-slate-700/60 space-y-3">
                            <div class="text-xs font-bold text-slate-900 dark:text-white uppercase tracking-wider mb-2">Komponen Informasi Label</div>
                            <label class="flex items-center gap-3 cursor-pointer">
                                <input type="checkbox" wire:model="labelPengirimanForm.show_sender" class="rounded text-up-primary focus:ring-up-primary" />
                                <span class="text-xs text-slate-700 dark:text-slate-300">Tampilkan Kotak Identitas Pengirim (Cabang / Toko)</span>
                            </label>
                            <label class="flex items-center gap-3 cursor-pointer">
                                <input type="checkbox" wire:model="labelPengirimanForm.show_item_list" class="rounded text-up-primary focus:ring-up-primary" />
                                <span class="text-xs text-slate-700 dark:text-slate-300">Tampilkan Rincian Isi Paket Produk (SKU &amp; Qty)</span>
                            </label>
                            <label class="flex items-center gap-3 cursor-pointer">
                                <input type="checkbox" wire:model="labelPengirimanForm.show_qr_resi" class="rounded text-up-primary focus:ring-up-primary" />
                                <span class="text-xs text-slate-700 dark:text-slate-300">Tampilkan Barcode / QR Code No. Resi Otomatis</span>
                            </label>
                            <label class="flex items-center gap-3 cursor-pointer">
                                <input type="checkbox" wire:model="labelPengirimanForm.show_fragile_warning" class="rounded text-up-primary focus:ring-up-primary" />
                                <span class="text-xs text-slate-700 dark:text-slate-300">Tampilkan Peringatan Khusus FRAGILE / Pecah Belah</span>
                            </label>
                        </div>

                        <div>
                            <label class="block text-xs font-semibold text-slate-700 dark:text-slate-300 mb-1.5">Teks Peringatan Fragile / Catatan Kurir</label>
                            <textarea wire:model="labelPengirimanForm.catatan_pengiriman" rows="2" class="ui-input w-full text-xs resize-none"></textarea>
                        </div>
                    </div>

                    <div class="flex justify-end pt-3 border-t border-slate-200 dark:border-slate-800">
                        <x-ui.button type="submit" variant="primary" size="sm">Simpan Format Label Pengiriman</x-ui.button>
                    </div>
                    @include('partials.printer-hardware-section', ['form' => 'labelPengirimanForm', 'label' => 'Label Pengiriman Ekspedisi'])
                </form>
            </x-ui.card>
        </div>

        <div class="lg:col-span-5 space-y-4">
            <x-ui.card class="p-6 space-y-4">
                <div>
                    <h3 class="text-sm font-bold text-slate-900 dark:text-white">Pratinjau Label Pengiriman</h3>
                    <p class="text-xs text-slate-500 dark:text-slate-400 mt-0.5">Simulasi stiker thermal 100x150 mm untuk paket ekspedisi.</p>
                </div>

                <div class="p-4 rounded-xl bg-white text-black border-2 border-black space-y-2.5 font-sans shadow-md max-w-xs mx-auto" style="font-size: 10px;">
                    <div class="flex justify-between items-center border-b-2 border-black pb-1.5">
                        <span class="font-black text-sm uppercase">J&amp;T REG</span>
                        <span style="font-size: 8px;" class="bg-black text-white px-2 py-0.5 rounded font-bold">STANDARD</span>
                    </div>

                    @if(!empty($labelPengirimanForm['show_qr_resi']))
                        <div class="text-center border-b-2 border-dashed border-black pb-2">
                            <div style="font-size: 8px;" class="w-16 h-16 bg-black/10 mx-auto flex items-center justify-center font-mono border border-black/30">
                                [ QR RESI ]
                            </div>
                            <div class="font-mono font-black text-xs mt-1">JX1234567890</div>
                        </div>
                    @endif

                    <div class="border-b border-black pb-1.5 space-y-0.5">
                        <div style="font-size: 7.5px;" class="font-bold uppercase text-slate-600">Penerima (Tujuan):</div>
                        <div class="font-bold text-xs">Agus Supriyanto</div>
                        <div>0813-9876-5432</div>
                        <div style="font-size: 8.5px;">Jl. Cempaka Putih No. 45, RT 02/05, Jakarta Pusat</div>
                    </div>

                    @if(!empty($labelPengirimanForm['show_sender']))
                        <div class="border-b border-black pb-1.5 space-y-0.5" style="font-size: 8.5px;">
                            <div style="font-size: 7.5px;" class="font-bold uppercase text-slate-600">Pengirim:</div>
                            <div class="font-bold">{{ $strukForm['nama_toko'] ?? 'BREMSPACE STORE' }}</div>
                            <div>Telp: {{ $strukForm['telepon'] ?? '0812-3456-7890' }}</div>
                        </div>
                    @endif

                    @if(!empty($labelPengirimanForm['show_item_list']))
                        <div class="border-b border-black pb-1.5" style="font-size: 8px;">
                            <div style="font-size: 7.5px;" class="font-bold uppercase text-slate-600 mb-0.5">Isi Paket (2 items):</div>
                            <div>&bull; LCD Touchscreen iPhone 11 <strong>&times;1</strong></div>
                            <div>&bull; Lem B7000 15ml <strong>&times;1</strong></div>
                        </div>
                    @endif

                    @if(!empty($labelPengirimanForm['show_fragile_warning']))
                        <div style="font-size: 7.5px;" class="bg-black text-white p-1 text-center font-bold uppercase tracking-wider">
                            {{ $labelPengirimanForm['catatan_pengiriman'] ?? 'FRAGILE — JANGAN DIBANTING' }}
                        </div>
                    @endif
                </div>
            </x-ui.card>
        </div>
    </div>
@endif
