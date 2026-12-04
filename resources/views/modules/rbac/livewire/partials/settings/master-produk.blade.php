{{-- Partial Tab: Master Produk & Katalog --}}
<div class="space-y-4">
    @if(!$standaloneMaster)
        <div class="flex items-center gap-2 overflow-x-auto pb-2 border-b border-slate-200 dark:border-slate-800 scrollbar-none touch-pan-x flex-nowrap w-full min-w-0">
            @foreach([
                'kategori' => ['label' => 'Kategori Hierarkis', 'count' => count($kategoriList)],
                'brand' => ['label' => 'Brand Part', 'count' => count($brandList)],
                'kualitas' => ['label' => 'Tingkat Kualitas', 'count' => count($kualitasList)],
                'satuan' => ['label' => 'Satuan Unit', 'count' => count($satuanList)],
                'kondisi' => ['label' => 'Kondisi Produk', 'count' => count($kondisiList)],
                'merk_hp' => ['label' => 'Merk HP', 'count' => count($merkHpList)],
                'tipe_hp' => ['label' => 'Tipe HP Kompatibel', 'count' => count($tipeHpList)],
            ] as $subKey => $subData)
                <button type="button"
                        wire:click="$set('masterProdukSubTab', '{{ $subKey }}')"
                        class="flex-shrink-0 whitespace-nowrap px-3.5 py-2 rounded-xl text-xs font-semibold flex items-center gap-2 transition-colors min-h-[40px] cursor-pointer {{ $masterProdukSubTab === $subKey ? 'bg-up-primary/15 text-up-primary dark:text-white border border-up-primary/40 font-bold' : 'bg-slate-100 dark:bg-slate-800 text-slate-600 dark:text-slate-300 hover:bg-slate-200 dark:hover:bg-slate-700 border border-transparent' }}">
                    <span>{{ $subData['label'] }}</span>
                    <span class="text-xs px-1.5 py-0.5 rounded-full font-mono tabular-nums {{ $masterProdukSubTab === $subKey ? 'bg-up-primary text-white font-bold' : 'bg-slate-200 dark:bg-slate-700 text-slate-600 dark:text-slate-300' }}">{{ $subData['count'] }}</span>
                </button>
            @endforeach
        </div>
    @endif

    @if(in_array($masterProdukSubTab, ['kategori', 'brand', 'kualitas'], true))
        @include('modules.rbac.livewire.partials.settings.master-produk.kategori-brand-kualitas')
    @else
        @include('modules.rbac.livewire.partials.settings.master-produk.satuan-kondisi-hp')
    @endif
</div>
