<div class="space-y-5">
    <div class="glass-panel p-5 rounded-3xl space-y-4">
        <div>
            <h2 class="text-base font-bold text-white">Catat Barang</h2>
            <p class="text-[11px] text-ink-400 mt-1">Scan atau ketik barcode. Barang yang belum terdaftar bisa dicatat manual.</p>
        </div>

        <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
            <div class="sm:col-span-2">
                <label class="block text-xs font-semibold text-ink-300 mb-1.5">Barcode / Kode Barang *</label>
                <input type="text" wire:model.live.debounce.300ms="barcode" wire:keydown.enter="tambah" autofocus
                    placeholder="Scan barcode atau ketik kode..."
                    class="w-full px-3 py-2.5 rounded-xl glass-input text-xs font-mono" />
                <p class="text-[11px] mt-1 {{ $hasil['found'] ?? false ? 'text-up-mint' : 'text-ink-500' }}">{{ $statusPesan ?: 'Barcode dikenali otomatis saat terdaftar di master produk.' }}</p>
            </div>
            <div class="sm:col-span-2">
                <label class="block text-xs font-semibold text-ink-300 mb-1.5">Nama Barang *</label>
                <input type="text" wire:model="namaBarang" placeholder="Nama barang / keterangan"
                    class="w-full px-3 py-2.5 rounded-xl glass-input text-xs" />
                @error('namaBarang') <span class="text-up-red text-[10px] mt-1 block">{{ $message }}</span> @enderror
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
                    @foreach($suppliers as $s)
                        <option value="{{ $s->id }}">{{ $s->nama }}</option>
                    @endforeach
                </select>
            </div>
            <div class="sm:col-span-2">
                <label class="block text-xs font-semibold text-ink-300 mb-1.5">Catatan <span class="text-ink-500">(opsional)</span></label>
                <input type="text" wire:model="catatan" placeholder="Contoh: di rak dekat kasir"
                    class="w-full px-3 py-2.5 rounded-xl glass-input text-xs" />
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
        <div class="flex items-center justify-between mb-4">
            <div>
                <h3 class="text-sm font-bold text-white">Daftar Barang Tercatat</h3>
                <p class="text-[11px] text-ink-400 mt-0.5">Total jumlah: <span class="font-mono font-bold text-up-primary">{{ number_format((float) $totalJumlah, 2, ',', '.') }}</span></p>
            </div>
            @if($entries->count())
                <button type="button" wire:click="bersihkanSemua" wire:confirm="Kosongkan semua catatan barang?"
                    class="px-3 py-2 rounded-xl bg-white/5 border border-white/10 text-ink-300 text-xs font-semibold cursor-pointer">Kosongkan</button>
            @endif
        </div>

        <div class="overflow-x-auto">
            <table class="w-full text-xs">
                <thead class="text-ink-400 uppercase tracking-wider text-[10px]">
                    <tr>
                        <th class="text-left py-2 px-2">Barcode</th>
                        <th class="text-left py-2 px-2">Nama Barang</th>
                        <th class="text-right py-2 px-2">Jumlah</th>
                        <th class="text-left py-2 px-2">Supplier</th>
                        <th class="text-left py-2 px-2">Catatan</th>
                        <th class="text-left py-2 px-2">Waktu</th>
                        <th class="text-right py-2 px-2">Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($entries as $e)
                        <tr class="border-t border-white/5">
                            <td class="py-2.5 px-2 font-mono text-up-primary">{{ $e->barcode }}</td>
                            <td class="py-2.5 px-2 text-white font-semibold">{{ $e->nama_barang }}</td>
                            <td class="py-2.5 px-2 text-right font-mono">{{ number_format((float) $e->jumlah, 2, ',', '.') }}</td>
                            <td class="py-2.5 px-2 text-ink-300">{{ $e->supplier?->nama ?: '-' }}</td>
                            <td class="py-2.5 px-2 text-ink-400">{{ $e->catatan ?: '-' }}</td>
                            <td class="py-2.5 px-2 text-ink-400">{{ $e->created_at->format('d M H:i') }}</td>
                            <td class="py-2.5 px-2 text-right">
                                <button type="button" wire:click="hapus({{ $e->id }})" class="text-up-red hover:underline cursor-pointer">Hapus</button>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="7" class="py-8 text-center text-ink-500">Belum ada barang tercatat.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
</div>
