<div class="space-y-5">
    <style>
        @media print {
            .no-print { display: none !important; }
            #pdf-area { display: block !important; }
            body { background: #fff !important; color: #000 !important; }
            #pdf-area, #pdf-area * { color: #000 !important; }
            #pdf-area .glass-panel { border: 1px solid #999 !important; box-shadow: none !important; background: #fff !important; }
            .fixed { position: static !important; background: transparent !important; padding: 0 !important; }
            .max-h-print { max-height: none !important; overflow: visible !important; }
            table { width: 100% !important; }
        }
    </style>

    <div class="no-print">
    @if(!$header)
        <div class="glass-panel p-5 rounded-3xl space-y-4">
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
            <div>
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
                                <td class="py-2.5 px-2 text-right">
                                    <div class="flex justify-end gap-2.5 flex-wrap">
                                        <button type="button" wire:click="bukaHeader({{ $h->id }})" class="text-up-primary hover:underline cursor-pointer">{{ $h->status === 'draft' ? 'Lanjutkan' : 'Lihat' }}</button>
                                        <button type="button" wire:click="bukaExport({{ $h->id }})" class="text-up-mint hover:underline cursor-pointer">Export</button>
                                        @if(function_exists('isSuperAdminOrOwner') && isSuperAdminOrOwner())
                                            <button type="button" wire:click="hapusHeader({{ $h->id }})" wire:confirm="Hapus catatan ini beserta semua barangnya?" class="text-up-red hover:underline cursor-pointer">Hapus</button>
                                        @endif
                                    </div>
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
                <div class="flex gap-2">
                    @if($header->status === 'draft')
                        <button type="button" wire:click="simpanHeader" class="px-3 py-2 rounded-xl bg-white/5 border border-white/10 text-ink-300 text-xs font-semibold cursor-pointer">Simpan</button>
                        <button type="button" wire:click="selesaikan" class="px-3 py-2 rounded-xl bg-up-mint text-white text-xs font-bold cursor-pointer">Selesaikan</button>
                    @endif
                    <button type="button" wire:click="kembali" class="px-3 py-2 rounded-xl bg-white/5 border border-white/10 text-ink-300 text-xs font-semibold cursor-pointer">← Daftar</button>
                </div>
            </div>
            <div>
                <label class="block text-xs font-semibold text-ink-300 mb-1.5">Keterangan *</label>
                <textarea wire:model="keterangan" rows="2" {{ $header->status === 'selesai' ? 'readonly' : '' }} class="w-full px-3 py-2.5 rounded-xl glass-input text-xs"></textarea>
                @error('keterangan') <span class="text-up-red text-[10px] mt-1 block">{{ $message }}</span> @enderror
            </div>
        </div>

        @if($header->status === 'draft')
            <div class="glass-panel p-5 rounded-3xl space-y-4">
                <div>
                    <h3 class="text-sm font-bold text-white">Scan Barang</h3>
                    <p class="text-[11px] text-ink-400 mt-1">Scan/ketik barcode lalu tekan Enter. Harga beli, supplier, dan no rak diambil otomatis dari master.</p>
                </div>
                <div class="grid grid-cols-1 sm:grid-cols-4 gap-3">
                    <div class="sm:col-span-4">
                        <label class="block text-xs font-semibold text-ink-300 mb-1.5">Barcode / Kode Barang *</label>
                        <input type="text" wire:model.live.debounce.250ms="barcode" wire:keydown.enter="tambahBarang" autofocus
                            placeholder="Scan barcode atau ketik kode..., lalu Enter"
                            class="w-full px-4 py-3.5 rounded-xl glass-input text-base font-mono text-white placeholder:text-ink-500" />
                        <p class="text-[11px] mt-1 {{ ($hasil['found'] ?? false) ? 'text-up-mint' : 'text-ink-500' }}">{{ $statusPesan ?: 'Barcode dikenali otomatis saat terdaftar di master produk.' }}</p>
                        @if($namaTerdeteksi)<p class="text-sm font-bold text-white mt-1">{{ $namaTerdeteksi }}</p>@endif
                        @if($kandidatBarcode)
                            <div class="mt-2 p-2.5 rounded-xl bg-up-amber/10 border border-up-amber/30 flex flex-wrap items-center gap-2">
                                <span class="text-[11px] text-up-amber">Mungkin maksudnya <strong class="font-mono">{{ $kandidatBarcode }}</strong>?</span>
                                <button type="button" wire:click="setujuiKoreksi" class="px-3 py-1.5 rounded-lg bg-up-amber text-white text-[11px] font-bold cursor-pointer">Setujui</button>
                                <button type="button" wire:click="tolakKoreksi" class="px-3 py-1.5 rounded-lg bg-white/5 border border-white/10 text-ink-300 text-[11px] cursor-pointer">Batal</button>
                            </div>
                        @endif
                        <div x-data="{
                            scanning: false, unsupported: false, stream: null,
                            async mulai() {
                                if (!('BarcodeDetector' in window) || !navigator.mediaDevices) { this.unsupported = true; return; }
                                try {
                                    this.stream = await navigator.mediaDevices.getUserMedia({ video: { facingMode: { ideal: 'environment' } } });
                                    this.scanning = true;
                                    const video = this.$refs.scanVideo;
                                    video.srcObject = this.stream;
                                    await video.play();
                                    const detector = new BarcodeDetector({ formats: ['code_128','code_39','ean_13','ean_8','upc_a','itf','qr_code'] });
                                    const tick = async () => {
                                        if (!this.scanning) return;
                                        try {
                                            const hasil = await detector.detect(video);
                                            if (hasil.length) { await $wire.call('terimaScan', hasil[0].rawValue); this.stop(); return; }
                                        } catch (e) {}
                                        requestAnimationFrame(tick);
                                    };
                                    requestAnimationFrame(tick);
                                } catch (e) { this.unsupported = true; this.stop(); }
                            },
                            stop() { this.scanning = false; if (this.stream) { this.stream.getTracks().forEach(t => t.stop()); this.stream = null; } }
                        }" class="mt-2">
                            <button type="button" @click="mulai()" class="px-3 py-2.5 rounded-xl bg-up-accent/15 border border-up-accent/30 text-up-accent text-xs font-semibold cursor-pointer min-h-[44px]">📷 Scan pakai Kamera</button>
                            <button type="button" x-show="scanning" @click="stop()" class="ml-2 px-3 py-2.5 rounded-xl bg-white/5 border border-white/10 text-ink-300 text-xs cursor-pointer min-h-[44px]">Stop</button>
                            <video x-ref="scanVideo" x-show="scanning" autoplay playsinline muted class="w-full h-52 mt-2 rounded-xl object-cover bg-black"></video>
                            <p x-show="unsupported" class="text-[11px] text-up-amber mt-1">Browser tidak mendukung scan kamera otomatis. Silakan ketik barcode manual.</p>
                        </div>
                        <label class="flex items-center gap-2 mt-2 text-[11px] text-ink-300 cursor-pointer select-none">
                            <input type="checkbox" wire:model="autoEnter" class="accent-up-primary w-3.5 h-3.5 rounded cursor-pointer" />
                            <span>Auto Enter — langsung simpan saat barang terdeteksi</span>
                        </label>
                    </div>
                    <div>
                        <label class="block text-xs font-semibold text-ink-300 mb-1.5">Jumlah *</label>
                        <input type="number" step="0.01" min="0.01" wire:model="jumlah" class="w-full px-4 py-3 rounded-xl glass-input text-sm" />
                        @error('jumlah') <span class="text-up-red text-[10px] mt-1 block">{{ $message }}</span> @enderror
                    </div>
                    <div class="sm:col-span-2">
                        <label class="block text-xs font-semibold text-ink-300 mb-1.5">Tujuan <span class="text-ink-500">(isi manual)</span></label>
                        <input type="text" wire:model="tujuan" placeholder="Contoh: retur supplier, catat biasa" class="w-full px-4 py-3 rounded-xl glass-input text-sm" />
                    </div>
                    <label class="flex items-center gap-2 pt-6 text-xs text-ink-300 cursor-pointer select-none">
                        <input type="checkbox" wire:model="gabungkan" class="accent-up-primary w-4 h-4 rounded cursor-pointer" />
                        <span>Gabungkan jumlah</span>
                    </label>
                    @if(!$gabungkan)
                        <div class="sm:col-span-4">
                            <label class="block text-xs font-semibold text-ink-300 mb-1.5">Catatan per Barang <span class="text-ink-500">(opsional)</span></label>
                            <input type="text" wire:model="catatanBarang" placeholder="Contoh: retur karena rusak, letak di sudut" class="w-full px-4 py-3 rounded-xl glass-input text-sm" />
                            <p class="text-[10px] text-up-amber mt-1">Mode pisah: barang berjumlah lebih dari satu dipecah jadi 1 per barang agar catatannya satu per satu.</p>
                        </div>
                    @endif
                    <div class="sm:col-span-4 flex justify-end">
                        <button type="button" wire:click="tambahBarang" class="px-5 py-3 rounded-xl bg-up-primary text-white font-bold text-xs cursor-pointer">+ Tambah Barang</button>
                    </div>
                </div>

                <div class="grid grid-cols-1 sm:grid-cols-3 gap-3 pt-3 border-t border-white/10">
                    <div class="p-3 rounded-xl bg-white/[0.03] border border-white/10">
                        <div class="text-[10px] uppercase tracking-wide text-ink-400">Total Item</div>
                        <div class="text-lg font-bold text-white tabular-nums">{{ $totalItem }}</div>
                    </div>
                    <div class="p-3 rounded-xl bg-white/[0.03] border border-white/10">
                        <div class="text-[10px] uppercase tracking-wide text-ink-400">Total Kuantitas</div>
                        <div class="text-lg font-bold text-white tabular-nums">{{ $totalJumlah }}</div>
                    </div>
                    <div class="p-3 rounded-xl bg-white/[0.03] border border-white/10">
                        <div class="text-[10px] uppercase tracking-wide text-ink-400">Total Nilai Barang</div>
                        <div class="text-lg font-bold text-up-primary tabular-nums">Rp {{ $totalNilai }}</div>
                    </div>
                </div>
            </div>
        @endif

        <div class="glass-panel p-5 rounded-3xl">
            <div class="flex items-center justify-between mb-4">
                <h3 class="text-sm font-bold text-white">Barang dalam Catatan</h3>
                <span class="text-[11px] text-ink-400">{{ $totalItem }} barang</span>
            </div>
            <div class="hidden sm:block">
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
                            @if($header->status === 'draft')<th class="text-right py-2 px-2">Aksi</th>@endif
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
                                        <input type="text" value="{{ $d->catatan }}" wire:change="updateCatatan({{ $d->id }}, $event.target.value)" placeholder="Isi catatan..." class="w-full min-w-[140px] px-2 py-1.5 rounded-lg bg-white/5 border border-white/10 text-[11px] text-ink-300 outline-none focus:border-up-primary" />
                                    @else
                                        <span class="text-ink-400">{{ $d->catatan ?: '-' }}</span>
                                    @endif
                                </td>
                                <td class="py-2.5 px-2">{{ $d->user?->name ?: '-' }}</td>
                                @if($header->status === 'draft')
                                    <td class="py-2.5 px-2 text-right">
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

            <div class="sm:hidden space-y-2 mt-3">
                @forelse($details as $d)
                    <div class="p-3 rounded-xl bg-white/[0.03] border border-white/10 space-y-1.5">
                        <div class="flex items-start justify-between gap-2">
                            <div class="min-w-0">
                                <div class="text-sm font-bold text-white break-words">{{ $d->nama_barang }}</div>
                                <div class="text-[11px] font-mono text-up-primary break-all">{{ $d->barcode }}</div>
                            </div>
                            @if($header->status === 'draft')
                                <button type="button" wire:click="hapusDetail({{ $d->id }})" wire:confirm="Hapus barang ini?" class="text-up-red text-[11px] cursor-pointer">Hapus</button>
                            @endif
                        </div>
                        <div class="grid grid-cols-2 gap-2 text-[11px]">
                            <div><span class="text-ink-500">Jumlah</span><div class="font-mono text-white">{{ $d->jumlah_label }}</div></div>
                            <div><span class="text-ink-500">Harga Beli</span><div class="font-mono text-white">{{ $d->harga_beli_label }}</div></div>
                            <div><span class="text-ink-500">Supplier</span><div class="text-white break-words">{{ $d->supplier?->nama ?: '-' }}</div></div>
                            <div><span class="text-ink-500">No Rak</span><div class="font-mono text-white">{{ $d->rak?->nama ?: '-' }}</div></div>
                            <div><span class="text-ink-500">Tujuan</span><div class="text-white break-words">{{ $d->tujuan ?: '-' }}</div></div>
                            <div><span class="text-ink-500">Operator</span><div class="text-white break-words">{{ $d->user?->name ?: '-' }}</div></div>
                        </div>
                        <div>
                            <span class="text-ink-500 text-[10px]">Catatan</span>
                            @if($header->status === 'draft')
                                <input type="text" value="{{ $d->catatan }}" wire:change="updateCatatan({{ $d->id }}, $event.target.value)" placeholder="Isi catatan..." class="w-full mt-1 px-2 py-2 rounded-lg bg-white/5 border border-white/10 text-xs outline-none" />
                            @else
                                <div class="text-white text-xs break-words">{{ $d->catatan ?: '-' }}</div>
                            @endif
                        </div>
                    </div>
                @empty
                    <div class="py-8 text-center text-ink-500">Belum ada barang. Mulai scan di atas.</div>
                @endforelse
            </div>
        </div>
    @endif

    </div>

    @if($showExportModal && $exportHeader)
        <div id="pdf-area" class="fixed inset-0 z-50 flex items-center justify-center bg-black/80 p-3 sm:p-4">
            <div class="w-full max-w-5xl glass-panel p-5 sm:p-6 rounded-3xl max-h-[92vh] overflow-y-auto max-h-print space-y-4">
                <div class="flex items-center justify-between">
                    <div>
                        <h3 class="text-base font-bold text-white">Preview Export — Catatan #{{ $exportHeader->id }}</h3>
                        <p class="text-[11px] text-ink-400 mt-1">{{ $exportHeader->keterangan }}</p>
                    </div>
                    <button type="button" wire:click="tutupExport" class="text-ink-400 hover:text-white cursor-pointer no-print">✕</button>
                </div>

                <div class="p-3 rounded-xl bg-white/[0.02] border border-white/10 no-print">
                    <div class="text-[11px] font-bold text-up-primary mb-2">Pilih &amp; urutkan kolom (geser handle ⋮⋮)</div>
                    <div wire:sortable="reorderKolomExport" class="grid grid-cols-2 sm:grid-cols-3 gap-2">
                        @foreach($exportColumns as $index => $col)
                            <div wire:sortable.item="{{ $col['key'] }}" wire:key="kolom-{{ $col['key'] }}" class="flex items-center gap-2 p-2 rounded-lg bg-white/5 border border-white/10">
                                <button type="button" wire:sortable.handle class="cursor-grab text-ink-400 text-sm select-none" title="Geser">⋮⋮</button>
                                <input type="checkbox" wire:model="exportColumns.{{ $index }}.aktif" class="accent-up-primary w-3.5 h-3.5 cursor-pointer" />
                                <span class="text-[11px] text-ink-200">{{ $col['label'] }}</span>
                                <div class="ml-auto flex gap-1">
                                    <button type="button" wire:click="pindahKolom('{{ $col['key'] }}', 'atas')" class="px-1.5 py-0.5 rounded bg-white/5 text-ink-300 text-[10px] cursor-pointer" title="Naik">▲</button>
                                    <button type="button" wire:click="pindahKolom('{{ $col['key'] }}', 'bawah')" class="px-1.5 py-0.5 rounded bg-white/5 text-ink-300 text-[10px] cursor-pointer" title="Turun">▼</button>
                                </div>
                            </div>
                        @endforeach
                    </div>
                </div>

                <div class="p-3 rounded-xl bg-white/[0.02] border border-white/10 no-print">
                    <div class="text-[11px] font-bold text-up-primary mb-2">Opsi export</div>
                    <div class="flex flex-wrap gap-4">
                        <label class="flex items-center gap-2 text-[11px] text-ink-300 cursor-pointer select-none">
                            <input type="checkbox" wire:model="exportPisahSupplier" class="accent-up-primary w-3.5 h-3.5 cursor-pointer" />
                            <span>Pisahkan hasil export per supplier + sheet ringkasan</span>
                        </label>
                        <label class="flex items-center gap-2 text-[11px] text-ink-300 cursor-pointer select-none">
                            <input type="checkbox" wire:model="exportKop" class="accent-up-primary w-3.5 h-3.5 cursor-pointer" />
                            <span>Sertakan kop surat identitas toko</span>
                        </label>
                    </div>
                </div>

                @if($exportKop)
                    <div class="text-center py-2 border-b border-white/10">
                        <div class="text-sm font-bold text-white">{{ $identitasToko['nama'] }}</div>
                        @if($identitasToko['alamat'])<div class="text-[11px] text-ink-400">{{ $identitasToko['alamat'] }}</div>@endif
                        @if($identitasToko['telepon'])<div class="text-[11px] text-ink-400">Telp: {{ $identitasToko['telepon'] }}</div>@endif
                    </div>
                @endif

                <div>
                    <div class="text-[11px] font-bold text-white mb-2">Preview seluruh barang</div>
                    @if($exportPisahSupplier)
                        @foreach($previewGroups as $namaSupplier => $rowsSupplier)
                            <div class="mb-4">
                                <div class="text-[11px] font-bold text-up-mint mb-1">{{ $namaSupplier }} — {{ $rowsSupplier->count() }} item</div>
                                <table class="w-full text-[11px]">
                                    <thead class="text-ink-400 uppercase text-[9px]">
                                        <tr>
                                            @foreach($exportColumns as $col) @if($col['aktif'])<th class="text-left py-2 px-2">{{ $col['label'] }}</th>@endif @endforeach
                                        </tr>
                                    </thead>
                                    <tbody>
                                        @foreach($rowsSupplier as $row)
                                            <tr class="border-t border-white/5">
                                                @foreach($exportColumns as $col) @if($col['aktif'])<td class="py-2 px-2">{{ $row[$col['key']] ?? '-' }}</td>@endif @endforeach
                                            </tr>
                                        @endforeach
                                    </tbody>
                                </table>
                            </div>
                        @endforeach
                    @else
                        <table class="w-full text-[11px]">
                            <thead class="text-ink-400 uppercase text-[9px]">
                                <tr>
                                    @foreach($exportColumns as $col) @if($col['aktif'])<th class="text-left py-2 px-2">{{ $col['label'] }}</th>@endif @endforeach
                                </tr>
                            </thead>
                            <tbody>
                                @forelse($preview as $row)
                                    <tr class="border-t border-white/5">
                                        @foreach($exportColumns as $col) @if($col['aktif'])<td class="py-2 px-2">{{ $row[$col['key']] ?? '-' }}</td>@endif @endforeach
                                    </tr>
                                @empty
                                    <tr><td colspan="{{ count($exportColumns) }}" class="py-6 text-center text-ink-500">Tidak ada barang.</td></tr>
                                @endforelse
                            </tbody>
                        </table>
                    @endif
                </div>

                <div class="flex justify-end gap-3 no-print">
                    <button type="button" wire:click="tutupExport" class="px-4 py-2.5 rounded-xl bg-white/5 text-ink-300 text-xs font-semibold cursor-pointer">Batal</button>
                    <button type="button" onclick="window.open('{{ $urlCetak }}', '_blank')" class="px-4 py-2.5 rounded-xl bg-up-accent/15 border border-up-accent/30 text-up-accent text-xs font-bold cursor-pointer">Export PDF</button>
                    <button type="button" wire:click="exportExcel" class="px-4 py-2.5 rounded-xl bg-up-mint text-white text-xs font-bold cursor-pointer">Export Excel</button>
                </div>
            </div>
        </div>
    @endif
</div>
