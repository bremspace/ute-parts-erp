{{-- Tab: Strategi Loyalitas [T-22] --}}
<div class="grid grid-cols-1 lg:grid-cols-2 gap-6">
    <x-ui.card title="Strategi Loyalitas" subtitle="Rasio poin & diskon per tier — editable tanpa deploy (T-22)">
        <form wire:submit="simpanLoyalitas" class="space-y-4">
            <div class="grid grid-cols-2 gap-3">
                <div>
                    <label class="block text-xs font-semibold text-slate-700 dark:text-slate-300 mb-1.5">Rasio Earn Poin (% dari transaksi)</label>
                    <input type="number" step="0.01" wire:model="loyalitasForm.poin_earn_persen" class="w-full px-3 py-2.5 rounded-lg border border-slate-200 dark:border-slate-700 bg-white dark:bg-slate-900 text-xs font-medium tabular-nums font-mono text-slate-900 dark:text-white focus:outline-none focus:ring-2 focus:ring-indigo-500" />
                </div>
                <div>
                    <label class="block text-xs font-semibold text-slate-700 dark:text-slate-300 mb-1.5">Rasio Redeem (1 poin = Rp ...)</label>
                    <input type="text" inputmode="numeric" x-format-number wire:model="loyalitasForm.poin_redeem_rupiah" class="w-full px-3 py-2.5 rounded-lg border border-slate-200 dark:border-slate-700 bg-white dark:bg-slate-900 text-xs font-medium tabular-nums font-mono text-slate-900 dark:text-white focus:outline-none focus:ring-2 focus:ring-indigo-500" />
                </div>
            </div>
            <div class="grid grid-cols-3 gap-3">
                <div>
                    <label class="block text-xs font-semibold text-slate-700 dark:text-slate-300 mb-1.5">Diskon Silver (%)</label>
                    <input type="number" step="0.01" wire:model="loyalitasForm.diskon_silver" class="w-full px-3 py-2.5 rounded-lg border border-slate-200 dark:border-slate-700 bg-white dark:bg-slate-900 text-xs font-medium tabular-nums font-mono text-slate-900 dark:text-white focus:outline-none focus:ring-2 focus:ring-indigo-500" />
                </div>
                <div>
                    <label class="block text-xs font-semibold text-slate-700 dark:text-slate-300 mb-1.5">Diskon Gold (%)</label>
                    <input type="number" step="0.01" wire:model="loyalitasForm.diskon_gold" class="w-full px-3 py-2.5 rounded-lg border border-slate-200 dark:border-slate-700 bg-white dark:bg-slate-900 text-xs font-medium tabular-nums font-mono text-slate-900 dark:text-white focus:outline-none focus:ring-2 focus:ring-indigo-500" />
                </div>
                <div>
                    <label class="block text-xs font-semibold text-slate-700 dark:text-slate-300 mb-1.5">Diskon Platinum (%)</label>
                    <input type="number" step="0.01" wire:model="loyalitasForm.diskon_platinum" class="w-full px-3 py-2.5 rounded-lg border border-slate-200 dark:border-slate-700 bg-white dark:bg-slate-900 text-xs font-medium tabular-nums font-mono text-slate-900 dark:text-white focus:outline-none focus:ring-2 focus:ring-indigo-500" />
                </div>
            </div>
            <x-ui.button type="submit" variant="success">Simpan Strategi</x-ui.button>
        </form>
        <p class="text-xs text-amber-600 dark:text-amber-400 mt-3">
            Perhatian: Perubahan <strong>non-retroaktif</strong> — hanya berlaku untuk transaksi baru, riwayat lama tidak berubah.
        </p>
    </x-ui.card>

    <x-ui.card title="Skema Komisi Default" subtitle="Fallback komisi reseller bila tidak ada skema custom per reseller">
        <div class="space-y-3">
            @foreach($skemaKomisiForm as $i => $sk)
                <div class="flex items-center gap-2 pb-2.5 border-b border-slate-200 dark:border-slate-800 last:border-0 flex-wrap">
                    <div class="flex-1 min-w-[140px]">
                        <p class="text-xs font-bold text-slate-900 dark:text-white">{{ $sk['nama'] }}</p>
                        <p class="text-xs text-slate-500 dark:text-slate-400">{{ $sk['kategori'] ?: 'Semua kategori' }}</p>
                    </div>
                    <select wire:model="skemaKomisiForm.{{ $i }}.tipe" class="px-2.5 py-1.5 rounded-lg border border-slate-200 dark:border-slate-700 bg-white dark:bg-slate-900 text-xs font-medium text-slate-900 dark:text-white">
                        <option value="persen">%</option>
                        <option value="nominal">Rp</option>
                    </select>
                    <input type="number" step="0.01" min="0" wire:model="skemaKomisiForm.{{ $i }}.nilai" class="w-24 px-2.5 py-1.5 rounded-lg border border-slate-200 dark:border-slate-700 bg-white dark:bg-slate-900 text-xs font-medium tabular-nums font-mono text-slate-900 dark:text-white" />
                </div>
            @endforeach
        </div>
        <p class="text-xs text-slate-500 dark:text-slate-400 mt-3">Disimpan bersama strategi loyalitas (tombol &quot;Simpan Strategi&quot;).</p>
    </x-ui.card>
</div>
