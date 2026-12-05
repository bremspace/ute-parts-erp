<div class="space-y-5">
    <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3">
        <div>
            <h2 class="text-base font-bold text-white">Buku Kontak</h2>
            <p class="text-[11px] text-ink-400 mt-1">Cukup nomor HP untuk menyimpan kontak. Grup/kategori dikelola terpisah, lalu dipilih di form.</p>
        </div>
        <button type="button" wire:click="buat" class="px-4 py-2.5 rounded-xl bg-up-primary hover:bg-up-primary/90 text-white font-bold text-xs cursor-pointer">+ Tambah Kontak</button>
    </div>

    <div class="glass-panel p-5 rounded-3xl space-y-4">
        <div class="flex flex-col sm:flex-row sm:items-start justify-between gap-3">
            <div>
                <h3 class="text-sm font-bold text-white">Grup / Kategori Kontak</h3>
                <p class="text-[11px] text-ink-400 mt-1">{{ $grupStats['total'] }} grup terdaftar · {{ $grupStats['tanpa'] }} kontak tanpa grup.</p>
            </div>
            <button type="button" wire:click="$toggle('tampilGrupForm')" class="px-3.5 py-2.5 rounded-xl {{ $tampilGrupForm ? 'bg-white/5 text-ink-300' : 'bg-up-mint text-white' }} text-xs font-bold cursor-pointer">
                {{ $tampilGrupForm ? 'Tutup Form' : '+ Tambah Grup' }}
            </button>
        </div>

        @if($tampilGrupForm)
            <div class="p-3 rounded-2xl bg-white/[0.03] border border-white/10 flex flex-col sm:flex-row gap-2">
                <input type="text" wire:model="grupBaru" wire:keydown.enter="tambahGrup"
                    class="flex-1 px-3 py-2.5 rounded-xl glass-input text-xs"
                    placeholder="Nama grup, contoh: calon member" />
                <div class="flex gap-2">
                    <button type="button" wire:click="tambahGrup" class="px-4 py-2.5 rounded-xl bg-up-primary text-white text-xs font-bold cursor-pointer">Simpan Grup</button>
                    <button type="button" wire:click="$set('tampilGrupForm', false)" class="px-4 py-2.5 rounded-xl bg-white/5 text-ink-300 text-xs cursor-pointer">Batal</button>
                </div>
            </div>
            @error('grupBaru') <span class="text-up-red text-[10px] block">{{ $message }}</span> @enderror
        @endif

        <div class="grid grid-cols-1 sm:grid-cols-[1fr_190px] gap-2">
            <input type="text" wire:model.live.debounce.300ms="grupCari" placeholder="Cari nama grup..." class="px-3 py-2.5 rounded-xl glass-input text-xs" />
            <select wire:model.live="grupSort" class="px-3 py-2.5 rounded-xl glass-input text-xs">
                <option value="baru">Grup terbaru</option>
                <option value="nama">Nama A–Z</option>
                <option value="jumlah">Paling banyak kontak</option>
            </select>
        </div>

        <div class="border border-white/10 rounded-2xl overflow-hidden">
            <table class="w-full text-xs table-fixed">
                <thead class="bg-white/[0.04] text-ink-400 uppercase tracking-wider text-[10px]">
                    <tr>
                        <th class="text-left py-2.5 px-3 w-1/2">Nama Grup</th>
                        <th class="text-left py-2.5 px-3 w-24">Kontak</th>
                        <th class="text-left py-2.5 px-3">Dibuat</th>
                        <th class="text-right py-2.5 px-3 w-32">Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($grupList as $g)
                        <tr class="border-t border-white/5">
                            <td class="py-2 px-3">
                                @if($grupEditId === $g->id)
                                    <input type="text" wire:model="grupEditNama" wire:keydown.enter="simpanGrup" class="w-full px-2.5 py-1.5 rounded-lg glass-input text-xs" />
                                    @error('grupEditNama') <span class="text-up-red text-[10px]">{{ $message }}</span> @enderror
                                @else
                                    <span class="text-white font-semibold break-words">{{ $g->nama }}</span>
                                @endif
                            </td>
                            <td class="py-2 px-3"><span class="px-2 py-1 rounded-lg bg-up-primary/15 text-up-primary text-[10px] font-bold">{{ $g->kontak_count }} kontak</span></td>
                            <td class="py-2 px-3 text-ink-400">{{ optional($g->created_at)->format('d M Y') }}</td>
                            <td class="py-2 px-3 text-right space-x-2">
                                @if($grupEditId === $g->id)
                                    <button type="button" wire:click="simpanGrup" class="text-up-mint hover:underline cursor-pointer">Simpan</button>
                                    <button type="button" wire:click="batalEditGrup" class="text-ink-400 hover:underline cursor-pointer">Batal</button>
                                @else
                                    <button type="button" wire:click="editGrup({{ $g->id }})" class="text-up-accent hover:underline cursor-pointer">Edit</button>
                                    <button type="button" wire:click="hapusGrup({{ $g->id }})" wire:confirm="Hapus grup '{{ $g->nama }}'? Kontak tetap tersimpan tanpa grup." class="text-up-red hover:underline cursor-pointer">Hapus</button>
                                @endif
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="4" class="py-8 text-center text-ink-500">Tidak ada grup yang cocok.</td></tr>
                    @endforelse
                </tbody>
            </table>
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
                    <label class="block text-xs font-semibold text-ink-300 mb-1.5">No HP / WhatsApp *</label>
                    <input type="text" wire:model="form.telepon" class="w-full px-3 py-2.5 rounded-xl glass-input text-xs font-mono" placeholder="08xxxxxxxxxx" />
                    @error('form.telepon') <span class="text-up-red text-[10px] mt-1 block">{{ $message }}</span> @enderror
                </div>
                <div>
                    <label class="block text-xs font-semibold text-ink-300 mb-1.5">Nama <span class="text-ink-500">(opsional)</span></label>
                    <input type="text" wire:model="form.nama" class="w-full px-3 py-2.5 rounded-xl glass-input text-xs" placeholder="Diisi nomor HP bila kosong" />
                </div>
                <div class="sm:col-span-2">
                    <label class="block text-xs font-semibold text-ink-300 mb-1.5">Grup / Kategori <span class="text-ink-500">(opsional)</span></label>
                    <div x-data="{ open: false, q: '', grup: @entangle('form.grup'), groups: @js($grupOptions) }" class="relative">
                        <button type="button" @click="open = !open" class="w-full px-3 py-2.5 rounded-xl glass-input text-xs flex items-center justify-between cursor-pointer">
                            <span x-text="grup || 'Pilih grup...'" class="text-ink-200"></span>
                            <span class="text-ink-400">▾</span>
                        </button>
                        <div x-show="open" @click.outside="open = false" class="absolute z-30 mt-1 w-full rounded-xl glass-panel p-2 space-y-1 shadow-xl">
                            <input type="text" x-model="q" placeholder="Cari atau ketik grup baru..." class="w-full px-3 py-2 rounded-lg glass-input text-xs" />
                            <div class="max-h-44 overflow-y-auto space-y-0.5">
                                <template x-for="g in groups.filter(x => x.nama.toLowerCase().includes(q.toLowerCase()))" :key="g.nama">
                                    <button type="button" @click="grup = g.nama; open = false; q = ''" class="w-full flex items-center justify-between px-2.5 py-2 rounded-lg hover:bg-white/10 text-left cursor-pointer">
                                        <span x-text="g.nama" class="text-white"></span>
                                        <span x-text="g.jumlah + ' kontak'" class="text-[10px] text-ink-400"></span>
                                    </button>
                                </template>
                                <button type="button" x-show="q.trim() && !groups.some(g => g.nama.toLowerCase() === q.trim().toLowerCase())"
                                    @click="grup = q.trim(); $wire.set('grupBaru', q.trim()); $wire.call('tambahGrup'); open = false; q = ''"
                                    class="w-full px-2.5 py-2 rounded-lg bg-up-mint/15 text-up-mint text-left text-[11px] cursor-pointer">
                                    + Buat grup "<span x-text="q.trim()"></span>"
                                </button>
                                <button type="button" x-show="grup" @click="grup = ''; open = false" class="w-full px-2.5 py-2 rounded-lg text-ink-400 text-left text-[11px] cursor-pointer">Hapus pilihan grup</button>
                            </div>
                        </div>
                    </div>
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
        <div class="grid grid-cols-1 sm:grid-cols-[1fr_230px] gap-3 mb-4">
            <input type="text" wire:model.live.debounce.300ms="search" placeholder="Cari nama, no HP, atau grup..." class="px-3 py-2.5 rounded-xl glass-input text-xs" />
            <select wire:model.live="filterGrup" class="px-3 py-2.5 rounded-xl glass-input text-xs">
                <option value="">Semua Grup</option>
                <option value="__tanpa__">Tanpa grup</option>
                @foreach($grupOptions as $g)<option value="{{ $g['nama'] }}">{{ $g['nama'] }} ({{ $g['jumlah'] }})</option>@endforeach
            </select>
        </div>

        <table class="w-full text-xs table-fixed">
            <thead class="text-ink-400 uppercase tracking-wider text-[10px]">
                <tr>
                    <th class="text-left py-2 px-2 w-1/4">Nama</th>
                    <th class="text-left py-2 px-2 w-1/4">No HP</th>
                    <th class="text-left py-2 px-2 w-1/5">Grup</th>
                    <th class="text-left py-2 px-2">Alamat</th>
                    <th class="text-right py-2 px-2 w-24">Aksi</th>
                </tr>
            </thead>
            <tbody>
                @forelse($kontaks as $k)
                    <tr class="border-t border-white/5">
                        <td class="py-2.5 px-2 text-white font-semibold break-words">{{ $k->nama }}</td>
                        <td class="py-2.5 px-2 font-mono text-up-primary break-all">{{ $k->telepon }}</td>
                        <td class="py-2.5 px-2">
                            @if($k->grup)<span class="px-2 py-1 rounded-lg bg-white/5 text-ink-200 text-[10px]">{{ $k->grup }}</span>@else<span class="text-ink-500">-</span>@endif
                        </td>
                        <td class="py-2.5 px-2 text-ink-400 break-words">{{ $k->alamat ?: '-' }}</td>
                        <td class="py-2.5 px-2 text-right space-x-2">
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
