@props(['count' => 0, 'label' => 'Item', 'confirmText' => 'Yakin ingin menghapus / menonaktifkan item terpilih?'])

@if($count > 0)
    <div class="mb-3 p-3 bg-up-primary/10 border border-up-primary/30 rounded-2xl flex flex-wrap items-center justify-between gap-3">
        <div class="flex items-center gap-2.5">
            <span class="inline-flex items-center justify-center w-7 h-7 rounded-xl bg-up-primary text-white font-bold text-xs tabular-nums">
                {{ $count }}
            </span>
            <span class="text-xs font-bold text-slate-900 dark:text-white">{{ $label }} Terpilih</span>
        </div>
        <div class="flex items-center gap-1.5 sm:gap-2 flex-wrap w-full sm:w-auto justify-end">
            <x-ui.button type="button" variant="primary" size="sm" wire:click="openBatchEditModal">
                Edit ({{ $count }})
            </x-ui.button>
            <div class="inline-flex rounded-xl bg-slate-100 dark:bg-slate-800 border border-slate-200 dark:border-slate-700 p-0.5">
                <button type="button" wire:click="batchSetStatus(true)" class="px-2.5 py-1 rounded-lg text-xs font-semibold text-emerald-600 dark:text-emerald-400 hover:bg-emerald-500/10 transition-colors cursor-pointer min-h-[32px] flex items-center">
                    Set Aktif
                </button>
                <button type="button" wire:click="batchSetStatus(false)" class="px-2.5 py-1 rounded-lg text-xs font-semibold text-slate-600 dark:text-slate-300 hover:bg-slate-200 dark:hover:bg-slate-700 transition-colors cursor-pointer min-h-[32px] flex items-center">
                    Set Nonaktif
                </button>
            </div>
            <x-ui.button type="button" variant="danger" size="sm" wire:click="batchHapus" wire:confirm="{{ $confirmText }}">
                Hapus
            </x-ui.button>
            <x-ui.button type="button" variant="ghost" size="sm" wire:click="clearSelection">
                Batal
            </x-ui.button>
        </div>
    </div>
@endif
