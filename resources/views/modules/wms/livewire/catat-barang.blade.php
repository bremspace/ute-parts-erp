<div class="space-y-5 catat-barang-print">
    <style>
        @media print {
            .sidebar, header, .catat-barang-no-print, button, input, select, textarea { display: none !important; }
            .glass-panel { box-shadow: none !important; border: 1px solid #ccc !important; }
            body { background: #fff !important; color: #000 !important; }
            table th, table td { color: #000 !important; }
        }
    </style>

    @if(!$header)
        <div class="glass-panel p-5 rounded-3xl space-y-4 catat-barang-no-print">
            <div>
                <h2 class="text-base font-bold text-white">Catat Barang Baru</h2>
                <p class="text-[11px] text-ink-400 mt-1">Isi keterangan dulu. Tanggal & operator tercatat otomatis.</p>
            </div>
            <div>
                <label class="block text-xs font-semibold text-ink-300 mb-1.5">Keterangan *</label>
                <textarea wire:model="keterangan" rows="2" placeholder="Contoh: barang di sudut, siap retur supplier"
                    class="w-full px-3 py-2.5 rounded-xl glass-input text-xs"></textarea>
                @error('keterangan') <span class="text-up-red text-[10px] mt-1 block">{{ $message }}</span> @enderror
            </div>
            <div class="flex justify-end">
                <button type="button" wire:click="buatHeader" class="px-4 py-2.5 rounded-xl bg-up-primary text-white font-bold text-xs cursor-pointer">Mulai Catatan</button>
            </div>
        </div>

        <div class="glass-panel p-5 rounded-3xl">
            <h3 class="text-sm font-bold text-white mb-4">Riwayat Catatan</h3>
            <div class="overflow-x-auto">
                <table class="w-full text-xs">
                    <thead class="text-ink-400 uppercase tracking-wider text-[10px]">
                        <tr>
                            <th class="text-left py-2 px-2">Tanggal</th>
                            <th class="text-left py-2 px-2">Keterangan</th>
                            <th class="text-left py-2 px-2">Operator</th>
                            <th class="text-left py-2 px-2">Status</th>
                            <th class="text-right py-2 px-2">Item</th>
                            <th class="text-right py-2 px-2">Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($headers as $h)
                            <tr class="border-t border-white/5">
                                <td class="py-2.5 px-2 text-ink-400">{{ $h->tanggal->format('d M Y H:i') }}</td>
                                <td class="py-2.5 px-2 text-white">{{ $h->keterangan }}</td>
                                <td class="py-2.5 px-2">{{ $h->user?->name ?: '-' }}</td>
                                <td class="py-2.5 px-2 {{ $h->status === 'selesai' ? 'text-up-mint' : 'text-up-amber' }}">{{ ucfirst($h->status) }}</td>
                                <td class="py-2.5 px-2 text-right font-mono">{{ $h->details_count }}</td>
                                <td class="py-2.5 px-2 text-right flex justify-end gap-3">
                                    <button type="button" wire:click="bukaHeader({{ $h->id }})" class="text-up-primary hover:underline cursor-pointer">{{ $h->status === 'draft' ? 'Lanjutkan' : 'Lihat' }}</button>
                                    @if(function_exists('isSuperAdminOrOwner') && isSuperAdminOrOwner())
                                        <button type="button" wire:click="hapusHeader({{ $h->id }})" wire:confirm="Hapus catatan ini beserta semua barangnya?" class="text-up-red hover:underline cursor-pointer">Hapus</button>
                                    @endif
                                </td>
                            </tr>
                        @empty
                            <tr><td colspan="6" class="py-8 text-center text-ink-500">Belum ada catatan.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    @else
        <div class="glass-panel p-5 rounded-3xl space-y-4">
            <div class="flex flex-col sm:flex-row sm:items-start justify-between gap-3">
                <div>
                    <div class="flex items-center gap-2">
                        <h2 class="text-base font-bold text-white">Catat Barang #{{ $header->id }}</h2>
                        <span class="text-[10px] font-bold px-2 py-0.5 rounded-full {{ $header->status === 'selesai' ? 'bg-up-mint/15 text-up-mint' : 'bg-up-amber/15 text-up-amber' }}">{{ ucfirst($header->status) }}</span>
                    </div>
                    <p class="text-[11px] text-ink-400 mt-1">Tanggal: {{ $header->tanggal->format('d M Y H:i') }} &nbsp;•&nbsp; Operator: <span class="text-white">{{ $header->user?->name ?: '-' }}</span></p>
                </div>
                <button type="button" wire:click="kembali" class="px-3 py-2 rounded-xl bg-white/5 border border-white/10 text-ink-300 text-xs cursor-pointer catat-barang-no-print">← Kembali ke daftar</button>
            </div>

            <div>
                <label class="block text-xs font-semibold text-ink-300 mb-1.5">Keterangan *</label>
                <textarea wire:model="keterangan" rows="2" {{ $header->status === 'selesai' ? 'readonly' : '' }} class="w-full px-3 py-2.5 rounded-xl glass-input text-xs"></textarea>
                @error('keterangan') <span class="text-up-red text-[10px] mt-1 block">{{ $message }}</span> @enderror
            </div>

            <div class="p-3 rounded-xl bg-white/[0.02] border border-white/10 catat-barang-no-print">
                <div class="text-[11px] font-bold text-up-primary mb-2">Kolom yang diexport (tersimpan per catatan)</div>
                <div class="grid grid-cols-2 sm:grid-cols-4 gap-2">
                    @foreach($kolomTersedia as $key => $label)
                        <label class="flex items-center gap-2 text-[11px] text-ink-300 cursor-pointer select-none">
                            <input type="checkbox" wire:model="kolomExport.{{ $key }}" {{ $header->status === 'selesai' ? 'disabled' : '' }} class="accent-up-primary w-3.5 h-3.5 rounded cursor-pointer" />
                            <span>{{ $label }}</span>
                        </label>
                    @endforeach
                </div>
            </div>

            <div class="flex flex-wrap gap-2 catat-barang-no-print">
                <button type="button" wire:click="simpanHeader" class="px-4 py-2.5 rounded-xl bg-white/5 border border-white/10 text-ink-300 text-xs font-semibold cursor-pointer">Simpan</button>
                @if($header->status === 'draft')
                    <button type="button" wire:click="selesaikan" class="px-4 py-2.5 rounded-xl bg-up-mint text-white text-xs font-bold cursor-pointer">Selesaikan Catatan</button>
                @endif
                <button type="button" wire:click="exportExcel" class="px-4 py-2.5 rounded-xl bg-up-mint/15 border border-up-mint/30 text-up-mint text-xs font-semibold cursor-pointer">Export Excel</button>
                <button type="button" onclick="window.print()" class="px-4 py-2.5 rounded-xl bg-white/5 border border-white/10 text-ink-300 text-xs font-semibold cursor-pointer">Cetak / Simpan PDF</button>
            </div>
        </div>

        @if($header->status === 'draft')
            <div class="glass-panel p-5 rounded-3xl space-y-4 catat-barang-no-print">
                <div>
                    <h3 class="text-sm font-bold text-white">Tambah Barang dari Scan</h3>
                    <p class="text-[11px] text-ink-400 mt-1">Scan/ketik barcode lalu tekan <strong>Enter</strong>. Harga beli, supplier, dan no rak diambil otomatis.</p>
                </div>
                <div class="grid grid-cols-1 sm:grid-cols-3 gap-3">
                    <div class="sm:col-span-2">
                        <label class="block text-xs font-semibold text-ink-300 mb-1.5">Barcode *</label>
                        <input type="text" wire:model.live.debounce.300ms="barcode" wire:keydown.enter="tambahBarang" autofocus
                            placeholder="Scan barcode..., lalu Enter" class="w-full px-3 py-2.5 rounded-xl glass-input text-xs font-mono" />
                        <p class="text-[11px] mt-1 {{ ($hasil['found'] ?? false) ? 'text-up-mint' : 'text-ink-500' }}">{{ $statusPesan ?: 'Barcode dikenali otomatis.' }}</p>
                        @if($namaTerdeteksi)<p class="text-[11px] text-white font-semibold">{{ $namaTerdeteksi }}</p>@endif
                        <label class="flex items-center gap-2 mt-2 text-[11px] text-ink-300 cursor-pointer select-none">
                            <input type="checkbox" wire:model="autoEnter" class="accent-up-primary w-3.5 h-3.5 rounded cursor-pointer" />
                            <span>Auto Enter — langsung simpan saat barang terdeteksi</span>
                        </label>
                    </div>
                    <div>
                        <label class="block text-xs font-semibold text-ink-300 mb-1.5">Jumlah *</label>
                        <input type="number" step="0.01" min="0.01" wire:model="jumlah" class="w-full px-3 py-2.5 rounded-xl glass-input text-xs" />
                        @error('jumlah') <span class="text-up-red text-[10px] mt-1 block">{{ $message }}</span> @enderror
                    </div>
                </div>
                <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                    <div>
                        <label class="block text-xs font-semibold text-ink-300 mb-1.5">Tujuan <span class="text-ink-500">(isi manual)</span></label>
                        <input type="text" wire:model="tujuan" placeholder="Contoh: retur supplier, catat biasa"
                            class="w-full px-3 py-2.5 rounded-xl glass-input text-xs" />
                    </div>
                    <label class="flex items-end gap-2 pb-2 text-xs text-ink-300 cursor-pointer select-none">
                        <input type="checkbox" wire:model="gabungkan" class="accent-up-primary w-4 h-4 rounded cursor-pointer" />
                        <span>Gabungkan jumlah yang sama</span>
                    </label>
                    @if(!$gabungkan)
                        <div class="sm:col-span-3">
                            <label class="block text-xs font-semibold text-ink-300 mb-1.5">Catatan per Barang <span class="text-ink-500">(opsional)</span></label>
                            <input type="text" wire:model="catatanBarang" placeholder="Contoh: retur karena rusak, letak di sudut"
                                class="w-full px-3 py-2.5 rounded-xl glass-input text-xs" />
                        </div>
                    @endif
                </div>
                <div class="flex justify-end">
                    <button type="button" wire:click="tambahBarang" class="px-4 py-2.5 rounded-xl bg-up-primary text-white font-bold text-xs cursor-pointer">+ Tambah Barang</button>
                </div>
            </div>
        @endif

        <div class="glass-panel p-5 rounded-3xl">
            <div class="flex items-center justify-between mb-4">
                <div>
                    <h3 class="text-sm font-bold text-white">Barang dalam Catatan</h3>
                    <p class="text-[11px] text-ink-400 mt-0.5">Total: <span class="font-mono font-bold text-up-primary">{{ $totalJumlah }}</span> &nbsp;•&nbsp; Nilai beli: <span class="font-mono font-bold text-up-primary">Rp {{ $totalNilai }}</span></p>
                </div>
            </div>
            <div class="overflow-x-auto">
                <table class="w-full text-xs">
                    <thead class="text-ink-400 uppercase tracking-wider text-[10px]">
                        <tr>
                            <th class="text-left py-2 px-2">Waktu</th>
                            <th class="text-left py-2 px-2">Barcode</th>
                            <th class="text-left py-2 px-2">Nama Barang</th>
                            <th class="text-right py-2 px-2">Jumlah</th>
                            <th class="text-right py-2 px-2">Harga Beli</th>
                            <th class="text-left py-2 px-2">Supplier</th>
                            <th class="text-left py-2 px-2">No Rak</th>
                            <th class="text-left py-2 px-2">Tujuan</th>
                            <th class="text-left py-2 px-2">Catatan</th>
                            <th class="text-left py-2 px-2">Operator</th>
                            @if($header->status === 'draft')<th class="text-right py-2 px-2 catat-barang-no-print">Aksi</th>@endif
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($details as $d)
                            <tr class="border-t border-white/5">
                                <td class="py-2.5 px-2 text-ink-400">{{ $d->created_at->format('d M Y H:i') }}</td>
                                <td class="py-2.5 px-2 font-mono text-up-primary">{{ $d->barcode }}</td>
                                <td class="py-2.5 px-2 text-white font-semibold">{{ $d->nama_barang }}</td>
                                <td class="py-2.5 px-2 text-right font-mono">{{ $d->jumlah_label }}</td>
                                <td class="py-2.5 px-2 text-right font-mono">{{ $d->harga_beli_label }}</td>
                                <td class="py-2.5 px-2">{{ $d->supplier?->nama ?: '-' }}</td>
                                <td class="py-2.5 px-2 font-mono">{{ $d->rak?->nama ?: '-' }}</td>
                                <td class="py-2.5 px-2 text-ink-300">{{ $d->tujuan ?: '-' }}</td>
                                <td class="py-2.5 px-2">
                                    @if($header->status === 'draft')
                                        <input type="text" value="{{ $d->catatan }}" wire:change="updateCatatan({{ $d->id }}, $event.target.value)"
                                            placeholder="Isi catatan..." class="w-full min-w-[140px] px-2 py-1.5 rounded-lg bg-white/5 border border-white/10 text-[11px] text-ink-300 outline-none focus:border-up-primary" />
                                    @else
                                        <span class="text-ink-400">{{ $d->catatan ?: '-' }}</span>
                                    @endif
                                </td>
                                <td class="py-2.5 px-2">{{ $d->user?->name ?: '-' }}</td>
                                @if($header->status === 'draft')
                                    <td class="py-2.5 px-2 text-right catat-barang-no-print">
                                        <button type="button" wire:click="hapusDetail({{ $d->id }})" wire:confirm="Hapus barang ini?" class="text-up-red hover:underline cursor-pointer">Hapus</button>
                                    </td>
                                @endif
                            </tr>
                        @empty
                            <tr><td colspan="11" class="py-8 text-center text-ink-500">Belum ada barang. Mulai scan di atas.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    @endif
</div>
