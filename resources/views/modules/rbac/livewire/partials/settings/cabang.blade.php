{{-- Tab: Cabang & Gudang --}}
<div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-6">
    <x-ui.card title="Cabang" subtitle="Lokasi toko fisik">
        <div class="space-y-2">
            @foreach($cabangs as $c)
                <div class="flex justify-between items-center py-2.5 border-b border-slate-200 dark:border-slate-800 last:border-0 gap-2">
                    <div class="min-w-0">
                        <p class="text-xs font-bold text-slate-900 dark:text-white">{{ $c->nama }} <span class="text-slate-500 font-mono">({{ $c->kode }})</span></p>
                        <p class="text-xs text-slate-500 dark:text-slate-400 truncate">{{ $c->alamat ?? '-' }} · {{ $c->gudang_count }} gudang · {{ $c->users_count }} staff</p>
                    </div>
                    <div class="flex items-center gap-2 shrink-0">
                        <button wire:click="openCabangModal({{ $c->id }})" class="text-xs text-indigo-600 dark:text-indigo-400 hover:underline font-semibold cursor-pointer">Edit</button>
                        <button wire:click="hapusCabang({{ $c->id }})" wire:confirm="Yakin ingin menghapus/menonaktifkan cabang ini?" class="text-rose-600 dark:text-rose-400 hover:underline text-xs font-semibold cursor-pointer">Hapus</button>
                    </div>
                </div>
            @endforeach
        </div>
    </x-ui.card>

    <x-ui.card title="Gudang" subtitle="Lokasi penyimpanan stok">
        <div class="space-y-2">
            @foreach($gudangs as $g)
                <div class="flex justify-between items-center py-2.5 border-b border-slate-200 dark:border-slate-800 last:border-0 gap-2">
                    <div class="min-w-0">
                        <div class="flex items-center gap-1.5 flex-wrap">
                            <p class="text-xs font-bold text-slate-900 dark:text-white">{{ $g->nama }} <span class="text-slate-500 font-mono">({{ $g->kode }})</span></p>
                            @if($g->is_default)
                                <x-ui.badge variant="success">Default</x-ui.badge>
                            @endif
                        </div>
                        <p class="text-xs text-slate-500 dark:text-slate-400">{{ $g->cabang?->nama }}</p>
                    </div>
                    <div class="flex items-center gap-2 shrink-0">
                        <button wire:click="openGudangModal({{ $g->id }})" class="text-xs text-indigo-600 dark:text-indigo-400 hover:underline font-semibold cursor-pointer">Edit</button>
                        @if($g->is_default)
                            <span class="text-slate-400 text-xs cursor-not-allowed select-none" title="Gudang default tidak dapat dihapus">Hapus</span>
                        @else
                            <button wire:click="hapusGudang({{ $g->id }})" wire:confirm="Hapus gudang ini? Seluruh stok fisik dan riwayat operasional akan dialihkan ke gudang default cabang." class="text-rose-600 dark:text-rose-400 hover:underline text-xs font-semibold cursor-pointer">Hapus</button>
                        @endif
                    </div>
                </div>
            @endforeach
        </div>
    </x-ui.card>

    <x-ui.card title="Rak Penyimpanan" subtitle="Lokasi bin & slot per gudang">
        <div class="space-y-2 max-h-[420px] overflow-y-auto pr-1">
            @forelse($raks as $r)
                <div class="flex justify-between items-center py-2.5 border-b border-slate-200 dark:border-slate-800 last:border-0 gap-2">
                    <div class="min-w-0">
                        <p class="text-xs font-bold text-slate-900 dark:text-white">{{ $r->nama }} <span class="text-slate-500 font-mono">({{ $r->kode }})</span></p>
                        <p class="text-xs text-slate-500 dark:text-slate-400">
                            {{ $r->gudang?->nama ?? 'Tanpa Gudang' }}
                            @if($r->gudang?->cabang)
                                ({{ $r->gudang->cabang->nama }})
                            @endif
                            @if($r->zona)
                                · Zona: <span class="font-mono text-slate-700 dark:text-slate-300">{{ $r->zona }}</span>
                            @endif
                        </p>
                    </div>
                    <div class="flex items-center gap-2 shrink-0">
                        <button wire:click="openRakModal({{ $r->id }})" class="text-xs text-indigo-600 dark:text-indigo-400 hover:underline font-semibold cursor-pointer">Edit</button>
                        <button wire:click="hapusRak({{ $r->id }})" wire:confirm="Yakin ingin menghapus rak ini?" class="text-rose-600 dark:text-rose-400 hover:underline text-xs font-semibold cursor-pointer">Hapus</button>
                    </div>
                </div>
            @empty
                <p class="text-xs text-slate-400 italic py-3 text-center">Belum ada data rak penyimpanan</p>
            @endforelse
        </div>
    </x-ui.card>
</div>
