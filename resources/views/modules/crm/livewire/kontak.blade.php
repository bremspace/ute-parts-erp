<div class="space-y-5">
    <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3">
        <div>
            <h2 class="text-base font-bold text-white">Buku Kontak</h2>
            <p class="text-[11px] text-ink-400 mt-1">Simpan no HP + nama + alamat opsional, kelompokan per grup untuk prospek &amp; broadcast.</p>
        </div>
        <button type="button" wire:click="buat" class="px-4 py-2.5 rounded-xl bg-up-primary hover:bg-up-primary/90 text-white font-bold text-xs cursor-pointer">+ Tambah Kontak</button>
    </div>

    <div class="glass-panel p-5 rounded-3xl space-y-3">
        <div>
            <h3 class="text-sm font-bold text-white">Grup / Kategori Kontak</h3>
            <p class="text-[11px] text-ink-400 mt-1">Buat grup dulu, lalu pilih saat menambah kontak. Grup baru tampil paling atas.</p>
        </div>
        <div class="flex gap-2">
            <input type="text" wire:model="grupBaru" wire:keydown.enter="tambahGrup" list="grup-list"
                class="flex-1 px-3 py-2.5 rounded-xl glass-input text-xs"
                placeholder="Contoh: calon member, calon reseller" />
            <button type="button" wire:click="tambahGrup" class="px-4 py-2.5 rounded-xl bg-up-mint text-white text-xs font-bold cursor-pointer">+ Tambah Grup</button>
        </div>
        @error('grupBaru') <span class="text-up-red text-[10px] block">{{ $message }}</span> @enderror
        <div class="flex flex-wrap gap-2">
            @forelse($grupList as $g)
                <span class="inline-flex items-center gap-2 px-2.5 py-1.5 rounded-lg bg-white/5 border border-white/10 text-[11px] text-ink-200">
                    {{ $g->nama }}
                    <button type="button" wire:click="hapusGrup({{ $g->id }})" wire:confirm="Hapus grup {{ $g->nama }}?" class="text-up-red cursor-pointer" title="Hapus grup">✕</button>
                </span>
            @empty
                <span class="text-[11px] text-ink-500">Belum ada grup. Buat grup pertama di atas.</span>
            @endforelse
        </div>
    </div>

    @if($showForm)
        <div class="glass-panel p-5 rounded-3xl space-y-4">
            <div class="flex items-center justify-between">
                <h3 class="text-sm font-bold text-white">{{ $editId ? 'Edit Kontak' : 'Kontak Baru' }}</h3>
                <button wire:click="$set('showForm', false)" class="text-ink-400 hover:text-white cursor-pointer">✕</button>
            </div>
            <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                <div>
                    <label class="block text-xs font-semibold text-ink-300 mb-1.5">Nama *</label>
                    <input type="text" wire:model="form.nama" class="w-full px-3 py-2.5 rounded-xl glass-input text-xs" placeholder="Nama kontak" />
                    @error('form.nama') <span class="text-up-red text-[10px] mt-1 block">{{ $message }}</span> @enderror
                </div>
                <div>
                    <label class="block text-xs font-semibold text-ink-300 mb-1.5">No HP / WhatsApp *</label>
                    <input type="text" wire:model="form.telepon" class="w-full px-3 py-2.5 rounded-xl glass-input text-xs font-mono" placeholder="08xxxxxxxxxx" />
                    @error('form.telepon') <span class="text-up-red text-[10px] mt-1 block">{{ $message }}</span> @enderror
                </div>
                <div>
                    <label class="block text-xs font-semibold text-ink-300 mb-1.5">Grup <span class="text-ink-500">(opsional)</span></label>
                    <input type="text" wire:model="form.grup" list="grup-list" class="w-full px-3 py-2.5 rounded-xl glass-input text-xs" placeholder="Contoh: prospek, supplier, komunitas" />
                    <datalist id="grup-list">
                        @foreach($grupList as $g)<option value="{{ $g->nama }}"></option>@endforeach
                    </datalist>
                </div>
                <div>
                    <label class="block text-xs font-semibold text-ink-300 mb-1.5">Catatan <span class="text-ink-500">(opsional)</span></label>
                    <input type="text" wire:model="form.catatan" class="w-full px-3 py-2.5 rounded-xl glass-input text-xs" placeholder="Catatan singkat" />
                </div>
                <div class="sm:col-span-2">
                    <label class="block text-xs font-semibold text-ink-300 mb-1.5">Alamat <span class="text-ink-500">(opsional)</span></label>
                    <textarea wire:model="form.alamat" rows="2" class="w-full px-3 py-2.5 rounded-xl glass-input text-xs" placeholder="Alamat kontak"></textarea>
                </div>
            </div>
            <div class="flex justify-end gap-3">
                <button type="button" wire:click="$set('showForm', false)" class="px-4 py-2.5 rounded-xl bg-white/5 text-ink-300 text-xs font-semibold cursor-pointer">Batal</button>
                <button type="button" wire:click="simpan" class="px-4 py-2.5 rounded-xl bg-up-primary text-white text-xs font-bold cursor-pointer">Simpan</button>
            </div>
        </div>
    @endif

    <div class="glass-panel p-5 rounded-3xl">
        <div class="grid grid-cols-1 sm:grid-cols-2 gap-3 mb-4">
            <input type="text" wire:model.live.debounce.300ms="search" placeholder="Cari nama, no HP, atau grup..." class="px-3 py-2.5 rounded-xl glass-input text-xs" />
            <select wire:model.live="filterGrup" class="px-3 py-2.5 rounded-xl glass-input text-xs">
                <option value="">Semua Grup</option>
                @foreach($grupList as $g)<option value="{{ $g->nama }}">{{ $g->nama }}</option>@endforeach
            </select>
        </div>

        <div class="overflow-x-auto">
            <table class="w-full text-xs">
                <thead class="text-ink-400 uppercase tracking-wider text-[10px]">
                    <tr>
                        <th class="text-left py-2 px-2">Nama</th>
                        <th class="text-left py-2 px-2">No HP</th>
                        <th class="text-left py-2 px-2">Grup</th>
                        <th class="text-left py-2 px-2">Alamat</th>
                        <th class="text-left py-2 px-2">Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($kontaks as $k)
                        <tr class="border-t border-white/5">
                            <td class="py-2.5 px-2 text-white font-semibold">{{ $k->nama }}</td>
                            <td class="py-2.5 px-2 font-mono text-up-primary">{{ $k->telepon }}</td>
                            <td class="py-2.5 px-2">{{ $k->grup ?: '-' }}</td>
                            <td class="py-2.5 px-2 text-ink-400">{{ $k->alamat ?: '-' }}</td>
                            <td class="py-2.5 px-2 flex gap-3">
                                <button type="button" wire:click="edit({{ $k->id }})" class="text-up-accent hover:underline cursor-pointer">Edit</button>
                                <button type="button" wire:click="hapus({{ $k->id }})" wire:confirm="Hapus kontak ini?" class="text-up-red hover:underline cursor-pointer">Hapus</button>
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="5" class="py-8 text-center text-ink-500">Belum ada kontak.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
</div>
