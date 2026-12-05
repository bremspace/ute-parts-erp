<div class="space-y-5 catat-barang-print">
    <style>
        @media print {
            .sidebar, header, .catat-barang-no-print, button { display: none !important; }
            .glass-panel { box-shadow: none !important; border: 1px solid #ccc !important; }
            body { background: #fff !important; color: #000 !important; }
            table th, table td { color: #000 !important; }
        }
    </style>

    <div class="glass-panel p-5 rounded-3xl space-y-4 catat-barang-no-print">
        <div>
            <h2 class="text-base font-bold text-white">Catat Barang</h2>
            <p class="text-[11px] text-ink-400 mt-1">Scan/ketik barcode lalu tekan <strong>Enter</strong>. Bisa dicatat biasa atau ditandai untuk retur supplier.</p>
        </div>

        <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
            <div class="sm:col-span-2">
                <label class="block text-xs font-semibold text-ink-300 mb-1.5">Barcode / Kode Barang *</label>
                <input type="text" wire:model.live.debounce.300ms="barcode" wire:keydown.enter="tambah" autofocus
                    placeholder="Scan barcode atau ketik kode..., lalu Enter"
                    class="w-full px-3 py-2.5 rounded-xl glass-input text-xs font-mono" />
                <p class="text-[11px] mt-1 {{ $hasil['found'] ?? false ? 'text-up-mint' : 'text-ink-500' }}">{{ $statusPesan ?: 'Barcode dikenali otomatis saat terdaftar di master produk.' }}</p>
                @if($namaTerdeteksi)<p class="text-[11px] text-white font-semibold mt-0.5">{{ $namaTerdeteksi }}</p>@endif
            </div>
            <div class="sm:col-span-2">
                <label class="block text-xs font-semibold text-ink-300 mb-1.5">Catatan / Lokasi Saat Ini <span class="text-ink-500">(opsional)</span></label>
                <input type="text" wire:model="konteks" placeholder="Contoh: barang di sudut, di rak belakang"
                    class="w-full px-3 py-2.5 rounded-xl glass-input text-xs" />
                <p class="text-[11px] text-ink-500 mt-1">Dipakai sebagai catatan per barang. Barang belum terdaftar memakai ini sebagai nama.</p>
            </div>
            <div>
                <label class="block text-xs font-semibold text-ink-300 mb-1.5">Jumlah *</label>
                <input type="number" step="0.01" min="0.01" wire:model="jumlah"
                    class="w-full px-3 py-2.5 rounded-xl glass-input text-xs" />
                @error('jumlah') <span class="text-up-red text-[10px] mt-1 block">{{ $message }}</span> @enderror
            </div>
            <div>
                <label class="block text-xs font-semibold text-ink-300 mb-1.5">Supplier <span class="text-ink-500">(opsional)</span></label>
                <select wire:model="supplierId" class="w-full px-3 py-2.5 rounded-xl glass-input text-xs">
                    <option value="">Tanpa supplier</option>
                    @foreach($suppliers as $s)<option value="{{ $s->id }}">{{ $s->nama }}</option>@endforeach
                </select>
            </div>
            <div>
                <label class="block text-xs font-semibold text-ink-300 mb-1.5">Lokasi / Rak Asal <span class="text-ink-500">(opsional)</span></label>
                <select wire:model="rakId" class="w-full px-3 py-2.5 rounded-xl glass-input text-xs">
                    <option value="">Tanpa rak</option>
                    @foreach($raks as $r)<option value="{{ $r->id }}">{{ $r->nama }} {{ $r->kode ? '('.$r->kode.')' : '' }}</option>@endforeach
                </select>
            </div>
            <div>
                <label class="block text-xs font-semibold text-ink-300 mb-1.5">Tujuan *</label>
                <select wire:model="tujuan" class="w-full px-3 py-2.5 rounded-xl glass-input text-xs">
                    <option value="catat">Catat Biasa</option>
                    <option value="retur">Retur Supplier</option>
                </select>
            </div>
            <div class="sm:col-span-2">
                <label class="block text-xs font-semibold text-ink-300 mb-1.5">Catatan Tambahan per Barang <span class="text-ink-500">(opsional)</span></label>
                <input type="text" wire:model="catatan" placeholder="Alasan retur, kondisi barang, dll"
                    class="w-full px-3 py-2.5 rounded-xl glass-input text-xs" />
            </div>
            <div class="sm:col-span-2">
                <label class="flex items-center gap-2 text-xs text-ink-300 cursor-pointer select-none">
                    <input type="checkbox" wire:model="gabungkan" class="accent-up-primary w-4 h-4 rounded cursor-pointer" />
                    <span>Gabungkan jumlah barang yang sama (barcode + supplier + rak + tujuan + catatan)</span>
                </label>
                <p class="text-[11px] text-ink-500 mt-1">Matikan centang bila setiap barang ingin tetap terpisah walaupun kode sama.</p>
            </div>
        </div>

        <div class="flex justify-end">
            <button type="button" wire:click="tambah"
                class="px-4 py-2.5 rounded-xl bg-up-primary hover:bg-up-primary/90 text-white font-bold text-xs cursor-pointer">
                + Tambah Catatan
            </button>
        </div>
    </div>

    <div class="glass-panel p-5 rounded-3xl">
        <div class="flex flex-col lg:flex-row lg:items-center justify-between gap-3 mb-4">
            <div>
                <h3 class="text-sm font-bold text-white">Daftar Barang Tercatat</h3>
                <p class="text-[11px] text-ink-400 mt-0.5">Total jumlah: <span class="font-mono font-bold text-up-primary">{{ number_format((float) $totalJumlah, 2, ',', '.') }}</span></p>
            </div>
            <div class="flex gap-2 catat-barang-no-print">
                <button type="button" wire:click="exportExcel" class="px-3 py-2 rounded-xl bg-up-mint/15 border border-up-mint/30 text-up-mint text-xs font-semibold cursor-pointer">Export Excel</button>
                <button type="button" onclick="window.print()" class="px-3 py-2 rounded-xl bg-white/5 border border-white/10 text-ink-300 text-xs font-semibold cursor-pointer">Cetak / Simpan PDF</button>
            </div>
        </div>

        <div class="grid grid-cols-2 sm:grid-cols-4 gap-2 mb-4 catat-barang-no-print">
            <input type="text" wire:model.live.debounce.300ms="search" placeholder="Cari barcode/nama/catatan..." class="px-3 py-2 rounded-xl glass-input text-xs sm:col-span-2" />
            <select wire:model.live="filterSupplier" class="px-3 py-2 rounded-xl glass-input text-xs">
                <option value="">Semua Supplier</option>
                @foreach($suppliers as $s)<option value="{{ $s->id }}">{{ $s->nama }}</option>@endforeach
            </select>
            <select wire:model.live="filterTujuan" class="px-3 py-2 rounded-xl glass-input text-xs">
                <option value="">Semua Tujuan</option>
                <option value="catat">Catat Biasa</option>
                <option value="retur">Retur Supplier</option>
            </select>
            <select wire:model.live="filterRak" class="px-3 py-2 rounded-xl glass-input text-xs">
                <option value="">Semua Rak</option>
                @foreach($raks as $r)<option value="{{ $r->id }}">{{ $r->nama }}</option>@endforeach
            </select>
            <input type="date" wire:model.live="dariTanggal" class="px-3 py-2 rounded-xl glass-input text-xs" />
            <input type="date" wire:model.live="sampaiTanggal" class="px-3 py-2 rounded-xl glass-input text-xs" />
        </div>

        @if($ringkasSupplier->count())
            <div class="mb-4 p-3 rounded-xl bg-white/[0.02] border border-white/10 text-[11px] catat-barang-no-print">
                <span class="font-bold text-white">Ringkas per supplier:</span>
                @foreach($ringkasSupplier as $rs)
                    <span class="ml-2 inline-block mr-3">{{ $rs->supplier?->nama ?: 'Tanpa supplier' }}: <strong class="text-up-primary">{{ number_format((float) $rs->total, 2, ',', '.') }}</strong></span>
                @endforeach
            </div>
        @endif

        <div class="overflow-x-auto">
            <table class="w-full text-xs">
                <thead class="text-ink-400 uppercase tracking-wider text-[10px]">
                    <tr>
                        <th class="text-left py-2 px-2">Waktu</th>
                        <th class="text-left py-2 px-2">Barcode</th>
                        <th class="text-left py-2 px-2">Nama Barang</th>
                        <th class="text-right py-2 px-2">Jumlah</th>
                        <th class="text-left py-2 px-2">Supplier</th>
                        <th class="text-left py-2 px-2">Rak Asal</th>
                        <th class="text-left py-2 px-2">Tujuan</th>
                        <th class="text-left py-2 px-2">Catatan</th>
                        <th class="text-right py-2 px-2 catat-barang-no-print">Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($entries as $e)
                        <tr class="border-t border-white/5">
                            <td class="py-2.5 px-2 text-ink-400">{{ $e->created_at->format('d M Y H:i') }}</td>
                            <td class="py-2.5 px-2 font-mono text-up-primary">{{ $e->barcode }}</td>
                            <td class="py-2.5 px-2 text-white font-semibold">{{ $e->nama_barang }}</td>
                            <td class="py-2.5 px-2 text-right font-mono">{{ number_format((float) $e->jumlah, 2, ',', '.') }}</td>
                            <td class="py-2.5 px-2">{{ $e->supplier?->nama ?: '-' }}</td>
                            <td class="py-2.5 px-2">{{ $e->rak?->nama ?: '-' }}</td>
                            <td class="py-2.5 px-2 {{ $e->tujuan === 'retur' ? 'text-up-amber' : 'text-ink-300' }}">{{ $e->tujuan === 'retur' ? 'Retur' : 'Catat' }}</td>
                            <td class="py-2.5 px-2 text-ink-400">{{ $e->catatan ?: '-' }}</td>
                            <td class="py-2.5 px-2 text-right catat-barang-no-print">
                                <button type="button" wire:click="hapus({{ $e->id }})" wire:confirm="Hapus catatan ini?" class="text-up-red hover:underline cursor-pointer">Hapus</button>
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="9" class="py-8 text-center text-ink-500">Belum ada barang tercatat.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
</div>
