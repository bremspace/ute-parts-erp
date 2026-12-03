@if($printerSubTab === 'wms_doc')
    <!-- SUB-TAB 3: FORMAT CETAK DOKUMEN WMS (PURCHASE ORDER & GRN) -->
    <div class="grid grid-cols-1 lg:grid-cols-12 gap-6">
        <div class="lg:col-span-7 space-y-6">
            <x-ui.card class="p-6 space-y-5">
                <div>
                    <h3 class="text-sm font-bold text-slate-900 dark:text-white">Format Cetak Dokumen WMS &amp; Logistik</h3>
                    <p class="text-xs text-slate-500 dark:text-slate-400 mt-0.5">Atur ukuran kertas default (setengah A4 / A5), orientasi, dan margin cetak Purchase Order serta Bukti Penerimaan Barang.</p>
                </div>

                <form wire:submit.prevent="simpanPengaturanWmsDoc" class="space-y-5">
                    <div class="space-y-4">
                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                            <div>
                                <label class="block text-xs font-semibold text-slate-700 dark:text-slate-300 mb-1.5">Ukuran Kertas Default *</label>
                                <select wire:model="wmsDocForm.paper_size" class="ui-input w-full text-xs font-medium min-h-[44px]">
                                    <option value="a5">Setengah A4 (A5 - 148 &times; 210 mm) [Rekomendasi Hemat Kertas]</option>
                                    <option value="a4">Standar A4 (210 &times; 297 mm)</option>
                                </select>
                                <p class="text-xs text-slate-500 dark:text-slate-400 mt-1">Ukuran A5 membagi lembar A4 menjadi dua nota, ideal untuk faktur dan PO fisik.</p>
                            </div>
                            <div>
                                <label class="block text-xs font-semibold text-slate-700 dark:text-slate-300 mb-1.5">Orientasi Kertas *</label>
                                <select wire:model="wmsDocForm.orientation" class="ui-input w-full text-xs font-medium min-h-[44px]">
                                    <option value="portrait">Potret (Portrait / Tegak)</option>
                                    <option value="landscape">Lanskap (Landscape / Memanjang)</option>
                                </select>
                            </div>
                        </div>

                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                            <div>
                                <label class="block text-xs font-semibold text-slate-700 dark:text-slate-300 mb-1.5">Batas Margin Halaman (mm) *</label>
                                <div class="relative">
                                    <input type="number" step="1" min="2" max="30" wire:model="wmsDocForm.margin_mm" class="ui-input w-full text-xs font-bold font-mono min-h-[44px]" required>
                                    <span class="absolute right-3.5 top-3 text-xs text-slate-400 font-mono">mm</span>
                                </div>
                                <p class="text-xs text-slate-500 dark:text-slate-400 mt-1">Margin 8mm memberi ruang cetak maksimal pada format setengah A4.</p>
                            </div>
                            <div>
                                <label class="block text-xs font-semibold text-slate-700 dark:text-slate-300 mb-1.5">Ukuran Huruf / Font Dokumen *</label>
                                <select wire:model="wmsDocForm.font_size" class="ui-input w-full text-xs font-medium min-h-[44px]">
                                    <option value="9pt">9pt (Sangat Kompak &amp; Padat)</option>
                                    <option value="10pt">10pt (Standar A5 - Jelas &amp; Rapi)</option>
                                    <option value="11pt">11pt (Lebih Besar / Ramah Pembaca)</option>
                                </select>
                            </div>
                        </div>

                        <div class="pt-2 border-t border-slate-200 dark:border-slate-800 space-y-3">
                            <label class="flex items-center gap-3 p-3 rounded-xl bg-slate-50 dark:bg-slate-800/40 border border-slate-200 dark:border-slate-700/60 cursor-pointer">
                                <input type="checkbox" wire:model="wmsDocForm.show_kop" class="rounded text-up-primary focus:ring-0 w-4 h-4 cursor-pointer">
                                <div class="text-xs">
                                    <strong class="text-slate-900 dark:text-white block">Tampilkan Kop Surat / Identitas Toko &amp; Cabang</strong>
                                    <span class="text-slate-500 dark:text-slate-400">Mencantumkan nama toko, alamat cabang, dan nomor telepon pengirim di bagian atas dokumen.</span>
                                </div>
                            </label>
                            <label class="flex items-center gap-3 p-3 rounded-xl bg-slate-50 dark:bg-slate-800/40 border border-slate-200 dark:border-slate-700/60 cursor-pointer">
                                <input type="checkbox" wire:model="wmsDocForm.show_ttd" class="rounded text-up-primary focus:ring-0 w-4 h-4 cursor-pointer">
                                <div class="text-xs">
                                    <strong class="text-slate-900 dark:text-white block">Tampilkan Kolom Tanda Tangan &amp; Verifikasi</strong>
                                    <span class="text-slate-500 dark:text-slate-400">Menyediakan kolom tanda tangan pihak pembuat PO, pihak penerima barang (gudang), dan kurir/supplier.</span>
                                </div>
                            </label>
                        </div>
                    </div>

                    <div class="pt-4 border-t border-slate-200 dark:border-slate-800 flex items-center justify-between gap-3">
                        <x-ui.button type="submit" variant="primary">Simpan Format Dokumen WMS</x-ui.button>
                        <span class="text-xs text-slate-500 dark:text-slate-400">Default: <strong class="text-slate-900 dark:text-white">A5 (Setengah A4) &middot; Margin 8mm</strong></span>
                    </div>
                    @include('partials.printer-hardware-section', ['form' => 'wmsDocForm', 'label' => 'Dokumen WMS (PO & GRN)'])
                </form>
            </x-ui.card>
        </div>

        <div class="lg:col-span-5 space-y-6">
            <x-ui.card class="p-6 space-y-4">
                <div>
                    <h3 class="text-sm font-bold text-slate-900 dark:text-white">Pratinjau Dokumen WMS (PO &amp; GRN)</h3>
                    <p class="text-xs text-slate-500 dark:text-slate-400 mt-0.5">Simulasi visual cetak dokumen operasional gudang sesuai setelan aktif.</p>
                </div>

                <div class="p-4 rounded-xl bg-white text-slate-900 border border-slate-200 space-y-2.5 font-sans shadow-md" style="font-size: 9.5px;">
                    @if(!empty($wmsDocForm['show_kop']))
                        <div class="flex justify-between items-start border-b border-slate-200 pb-2">
                            <div>
                                <div class="font-black text-xs text-up-primary">{{ $strukForm['nama_toko'] ?? 'BREMSPACE' }}</div>
                                <div style="font-size: 8.5px;" class="text-slate-500">{{ $strukForm['slogan'] ?? 'Pusat Sparepart & Servis HP' }}</div>
                                <div style="font-size: 8px;" class="text-slate-400 mt-0.5">{{ $strukForm['alamat'] ?? 'Kantor Pusat & Gudang Utama' }} &middot; Telp: {{ $strukForm['telepon'] ?? '-' }}</div>
                            </div>
                            <div class="text-right">
                                <div style="font-size: 10px;" class="font-black text-slate-900 uppercase">PURCHASE ORDER</div>
                                <div style="font-size: 9px;" class="font-mono font-bold text-up-primary">PO-20261025-001</div>
                                <span style="font-size: 7.5px;" class="inline-block mt-0.5 px-1.5 py-0.5 rounded bg-indigo-100 text-indigo-800 font-bold">APPROVED</span>
                            </div>
                        </div>
                    @else
                        <div class="flex justify-between items-center border-b border-slate-200 pb-2">
                            <div class="font-black text-xs uppercase text-slate-900">PURCHASE ORDER</div>
                            <div style="font-size: 9px;" class="font-mono font-bold text-up-primary">PO-20261025-001</div>
                        </div>
                    @endif

                    <div class="grid grid-cols-2 gap-2 bg-slate-50 p-2 rounded" style="font-size: 8.5px;">
                        <div>
                            <span style="font-size: 7.5px;" class="text-slate-400 block uppercase font-bold">Supplier:</span>
                            <strong class="text-slate-900">PT Sinar Maju Parts</strong>
                            <div style="font-size: 8px;" class="text-slate-500">Jakarta Barat (PIC: David)</div>
                        </div>
                        <div>
                            <span style="font-size: 7.5px;" class="text-slate-400 block uppercase font-bold">Gudang Tujuan:</span>
                            <strong class="text-slate-900">Gudang Utama Pusat</strong>
                            <div style="font-size: 8px;" class="text-slate-500">Target Kirim: 27/10/2026</div>
                        </div>
                    </div>

                    <table class="w-full border-collapse" style="font-size: 8px;">
                        <thead>
                            <tr class="bg-slate-100 text-slate-800">
                                <th class="p-1 border border-slate-200 text-left">Item / SKU</th>
                                <th class="p-1 border border-slate-200 text-center">Qty</th>
                                <th class="p-1 border border-slate-200 text-right">Harga</th>
                                <th class="p-1 border border-slate-200 text-right">Subtotal</th>
                            </tr>
                        </thead>
                        <tbody>
                            <tr>
                                <td class="p-1 border border-slate-200">
                                    <div class="font-semibold text-slate-900">LCD iPhone 11 Original</div>
                                    <div style="font-size: 7px;" class="text-slate-400 font-mono">LCD-IP11-ORI</div>
                                </td>
                                <td class="p-1 border border-slate-200 text-center font-mono font-bold">10 pcs</td>
                                <td class="p-1 border border-slate-200 text-right font-mono">250.000</td>
                                <td class="p-1 border border-slate-200 text-right font-mono font-bold">2.500.000</td>
                            </tr>
                            <tr>
                                <td class="p-1 border border-slate-200">
                                    <div class="font-semibold text-slate-900">Baterai IP 12 Pro Max</div>
                                    <div style="font-size: 7px;" class="text-slate-400 font-mono">BAT-IP12PM</div>
                                </td>
                                <td class="p-1 border border-slate-200 text-center font-mono font-bold">5 pcs</td>
                                <td class="p-1 border border-slate-200 text-right font-mono">180.000</td>
                                <td class="p-1 border border-slate-200 text-right font-mono font-bold">900.000</td>
                            </tr>
                        </tbody>
                        <tfoot>
                            <tr class="bg-slate-50 font-bold">
                                <td colspan="3" class="p-1 text-right border border-slate-200">Total Nilai PO:</td>
                                <td class="p-1 text-right border border-slate-200 font-mono text-up-primary">Rp 3.400.000</td>
                            </tr>
                        </tfoot>
                    </table>

                    @if(!empty($wmsDocForm['show_ttd']))
                        <div class="grid grid-cols-3 gap-2 text-center pt-2 text-slate-700 border-t border-slate-200" style="font-size: 7.5px;">
                            <div><div>Dibuat:</div><div class="mt-4 pt-1 border-t border-slate-400 font-semibold">( Admin WMS )</div></div>
                            <div><div>Disetujui:</div><div class="mt-4 pt-1 border-t border-slate-400 font-semibold">( Kepala Logistik )</div></div>
                            <div><div>Supplier:</div><div class="mt-4 pt-1 border-t border-slate-400 font-semibold">( Pengirim )</div></div>
                        </div>
                    @endif

                    <div style="font-size: 7.5px;" class="text-slate-400 flex justify-between border-t border-dashed border-slate-200 pt-1">
                        <span>Kertas: <strong>{{ strtoupper($wmsDocForm['paper_size'] ?? 'A5') }} ({{ ucfirst($wmsDocForm['orientation'] ?? 'portrait') }})</strong></span>
                        <span>Margin: <strong>{{ $wmsDocForm['margin_mm'] ?? 8 }}mm</strong></span>
                    </div>
                </div>

                <div class="p-3 rounded-xl bg-emerald-500/5 border border-emerald-500/20 text-xs space-y-1">
                    <span class="text-emerald-600 dark:text-emerald-400 font-bold block">Otomatis Mengikuti Setelan</span>
                    <p class="text-xs text-slate-600 dark:text-slate-400 leading-relaxed">
                        Semua dokumen cetak WMS seperti <strong>Purchase Order Fisik</strong>, <strong>Berita Acara Penolakan PO</strong>, dan <strong>Bukti Penerimaan Barang (GRN)</strong> akan otomatis mengacu pada pengaturan ini.
                    </p>
                </div>

                <div class="p-3 rounded-xl bg-slate-50 dark:bg-slate-800/40 border border-slate-200 dark:border-slate-700/60 space-y-2 text-xs">
                    <div class="text-slate-900 dark:text-white font-semibold">Petunjuk Setelan Printer Browser (Chrome / Edge / Firefox):</div>
                    <ol class="list-decimal list-inside space-y-1 text-slate-600 dark:text-slate-400">
                        <li>Pilih <strong>Destination: Printer Anda</strong>.</li>
                        <li>Pilih <strong>Paper size: A5</strong> (atau A4 jika mencetak 2 dokumen sekaligus).</li>
                        <li>Pilih <strong>Margins: Default / Minimum</strong> (agar CSS margin {{ $wmsDocForm['margin_mm'] ?? 8 }}mm diterapkan presisi).</li>
                        <li>Centang <strong>Background graphics</strong> agar border dan badge tampil tajam.</li>
                    </ol>
                </div>
            </x-ui.card>
        </div>
    </div>
@elseif($printerSubTab === 'hr_slip')
    <!-- SUB-TAB 4: FORMAT CETAK SLIP GAJI HR & PAYROLL -->
    <div class="grid grid-cols-1 lg:grid-cols-12 gap-6">
        <div class="lg:col-span-7 space-y-6">
            <x-ui.card class="p-6 space-y-5">
                <div>
                    <h3 class="text-sm font-bold text-slate-900 dark:text-white">Format Cetak Slip Gaji HR &amp; Payroll</h3>
                    <p class="text-xs text-slate-500 dark:text-slate-400 mt-0.5">Atur ukuran kertas (A5, A4, atau Thermal 80mm), margin, rincian komisi teknisi, potongan kedisiplinan, dan tanda tangan.</p>
                </div>

                <form wire:submit.prevent="simpanPengaturanHrSlip" class="space-y-5">
                    <div class="space-y-4">
                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                            <div>
                                <label class="block text-xs font-semibold text-slate-700 dark:text-slate-300 mb-1.5">Ukuran Kertas Default *</label>
                                <select wire:model="hrSlipForm.paper_size" class="ui-input w-full text-xs">
                                    <option value="a5">A5 (148 &times; 210 mm) — Standar</option>
                                    <option value="a4">A4 (210 &times; 297 mm) — Dokumen Formal</option>
                                    <option value="80mm">Thermal 80mm — Slip Ringkas Kasir</option>
                                </select>
                            </div>
                            <div>
                                <label class="block text-xs font-semibold text-slate-700 dark:text-slate-300 mb-1.5">Orientasi Kertas *</label>
                                <select wire:model="hrSlipForm.orientation" class="ui-input w-full text-xs">
                                    <option value="portrait">Potret (Portrait)</option>
                                    <option value="landscape">Lanskap (Landscape)</option>
                                </select>
                            </div>
                        </div>

                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                            <div>
                                <label class="block text-xs font-semibold text-slate-700 dark:text-slate-300 mb-1.5">Margin Kertas (mm) *</label>
                                <input type="number" step="1" min="1" max="30" wire:model="hrSlipForm.margin_mm" class="ui-input w-full text-xs" />
                            </div>
                            <div>
                                <label class="block text-xs font-semibold text-slate-700 dark:text-slate-300 mb-1.5">Ukuran Huruf Dokumen *</label>
                                <select wire:model="hrSlipForm.font_size" class="ui-input w-full text-xs">
                                    <option value="8.5pt">8.5 pt (Kompak)</option>
                                    <option value="9.5pt">9.5 pt (Standar)</option>
                                    <option value="10pt">10 pt (Jelas &amp; Nyaman)</option>
                                    <option value="11pt">11 pt (Besar)</option>
                                </select>
                            </div>
                        </div>

                        <div class="p-4 rounded-xl bg-slate-50 dark:bg-slate-800/40 border border-slate-200 dark:border-slate-700/60 space-y-3">
                            <div class="text-xs font-bold text-slate-900 dark:text-white uppercase tracking-wider mb-2">Visibilitas &amp; Elemen Slip</div>
                            <label class="flex items-center gap-3 cursor-pointer">
                                <input type="checkbox" wire:model="hrSlipForm.show_kop" class="rounded text-up-primary focus:ring-up-primary" />
                                <span class="text-xs text-slate-700 dark:text-slate-300">Tampilkan KOP &amp; Identitas Toko (Nama, Slogan, Alamat, Telp)</span>
                            </label>
                            <label class="flex items-center gap-3 cursor-pointer">
                                <input type="checkbox" wire:model="hrSlipForm.show_komisi_detail" class="rounded text-up-primary focus:ring-up-primary" />
                                <span class="text-xs text-slate-700 dark:text-slate-300">Tampilkan Rincian Komisi Tiket Servis Teknisi</span>
                            </label>
                            <label class="flex items-center gap-3 cursor-pointer">
                                <input type="checkbox" wire:model="hrSlipForm.show_potongan" class="rounded text-up-primary focus:ring-up-primary" />
                                <span class="text-xs text-slate-700 dark:text-slate-300">Tampilkan Rincian Potongan (Disiplin, Terlambat, Kasbon)</span>
                            </label>
                            <label class="flex items-center gap-3 cursor-pointer">
                                <input type="checkbox" wire:model="hrSlipForm.show_ttd" class="rounded text-up-primary focus:ring-up-primary" />
                                <span class="text-xs text-slate-700 dark:text-slate-300">Tampilkan Kolom Tanda Tangan Penerima &amp; Keuangan</span>
                            </label>
                        </div>

                        <div>
                            <label class="block text-xs font-semibold text-slate-700 dark:text-slate-300 mb-1.5">Catatan Kaki Dokumen (Disclaimer / Footer)</label>
                            <textarea wire:model="hrSlipForm.catatan_kaki" rows="2" class="ui-input w-full text-xs resize-none"></textarea>
                        </div>
                    </div>

                    <div class="flex justify-end pt-3 border-t border-slate-200 dark:border-slate-800">
                        <x-ui.button type="submit" variant="primary" size="sm">Simpan Format Slip Gaji</x-ui.button>
                    </div>
                    @include('partials.printer-hardware-section', ['form' => 'hrSlipForm', 'label' => 'Slip Gaji HR & Payroll'])
                </form>
            </x-ui.card>
        </div>

        <div class="lg:col-span-5 space-y-4">
            <x-ui.card class="p-6 space-y-4">
                <div>
                    <h3 class="text-sm font-bold text-slate-900 dark:text-white">Pratinjau Slip Gaji</h3>
                    <p class="text-xs text-slate-500 dark:text-slate-400 mt-0.5">Visual dokumen cetak slip gaji sesuai konfigurasi aktif.</p>
                </div>

                <div class="p-4 rounded-xl bg-white text-slate-900 border border-slate-200 space-y-3 font-sans shadow-md" style="font-size: 10px;">
                    @if(!empty($hrSlipForm['show_kop']))
                        <div class="flex justify-between items-start border-b border-slate-200 pb-2">
                            <div>
                                <div class="font-black text-xs text-up-primary">{{ $strukForm['nama_toko'] ?? 'BREMSPACE' }}</div>
                                <div style="font-size: 9px;" class="text-slate-500">{{ $strukForm['slogan'] ?? 'Pusat Sparepart & Servis HP' }}</div>
                            </div>
                            <div class="text-right">
                                <div style="font-size: 10px;" class="font-black uppercase">SLIP GAJI</div>
                                <span style="font-size: 8px;" class="px-1.5 py-0.5 rounded bg-emerald-100 text-emerald-800 font-bold">DIBAYAR</span>
                            </div>
                        </div>
                    @endif

                    <div class="grid grid-cols-2 gap-1 bg-slate-50 p-2 rounded" style="font-size: 9px;">
                        <div>Karyawan: <strong>Budi Teknisi</strong></div>
                        <div>NIK: <span class="font-mono">EMP-0012</span></div>
                        <div>Jabatan: <strong>Senior Teknisi</strong></div>
                        <div>Cabang: <strong>Pusat Veteran</strong></div>
                    </div>

                    <div class="space-y-1 border-b border-slate-200 pb-2" style="font-size: 9px;">
                        <div class="flex justify-between"><span>Gaji Pokok:</span><span class="font-mono font-semibold">Rp 3.500.000</span></div>
                        <div class="flex justify-between text-emerald-700"><span>Tunjangan Kehadiran:</span><span class="font-mono">+Rp 400.000</span></div>
                        @if(!empty($hrSlipForm['show_komisi_detail']))
                            <div class="flex justify-between text-emerald-700"><span>Komisi Teknisi (8 Tiket):</span><span class="font-mono">+Rp 640.000</span></div>
                        @endif
                        @if(!empty($hrSlipForm['show_potongan']))
                            <div class="flex justify-between text-red-600"><span>Potongan Kasbon / Terlambat:</span><span class="font-mono">-Rp 100.000</span></div>
                        @endif
                    </div>

                    <div class="flex justify-between items-center p-2 rounded bg-indigo-50 border border-indigo-200 text-indigo-900 font-bold">
                        <span style="font-size: 9px;" class="uppercase">Gaji Bersih (THP):</span>
                        <span class="text-xs font-mono font-black">Rp 4.440.000</span>
                    </div>

                    @if(!empty($hrSlipForm['show_ttd']) && $hrSlipForm['paper_size'] !== '80mm')
                        <div class="grid grid-cols-2 gap-4 text-center pt-2 text-slate-600" style="font-size: 8px;">
                            <div><div>Penerima,</div><div class="mt-6 pt-1 border-t border-slate-300 font-semibold">Budi Teknisi</div></div>
                            <div><div>Bagian Keuangan,</div><div class="mt-6 pt-1 border-t border-slate-300 font-semibold">{{ $strukForm['nama_toko'] ?? 'BREMSPACE' }}</div></div>
                        </div>
                    @endif

                    @if(!empty($hrSlipForm['catatan_kaki']))
                        <div style="font-size: 8px;" class="text-slate-400 italic text-center border-t border-dashed border-slate-200 pt-1.5">
                            {{ $hrSlipForm['catatan_kaki'] }}
                        </div>
                    @endif
                </div>

                <div class="p-3 rounded-xl bg-emerald-500/5 border border-emerald-500/20 text-xs space-y-1">
                    <span class="text-emerald-600 dark:text-emerald-400 font-bold block">Sinkronisasi Menu HR</span>
                    <p class="text-xs text-slate-600 dark:text-slate-400 leading-relaxed">
                        Format ini diterapkan langsung saat staf atau teknisi menekan tombol <strong>Cetak Slip</strong> pada menu <em>HR &amp; Payroll</em> maupun dashboard <em>HR Saya</em>.
                    </p>
                </div>
            </x-ui.card>
        </div>
    </div>
@endif
