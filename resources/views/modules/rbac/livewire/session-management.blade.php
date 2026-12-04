<div class="ui-v2 space-y-4">
    {{-- [F3-4] Session Management — device list, force logout per device --}}
    <div class="flex items-end gap-2 flex-wrap">
        <div class="shrink-0">
            <label class="block text-xs text-slate-600 dark:text-slate-400 font-semibold mb-1">Cari user</label>
            <input
                type="text"
                wire:model.live.debounce.400ms="search"
                placeholder="Cari berdasarkan nama user..."
                class="px-3 py-2 rounded-lg border border-slate-200 dark:border-slate-700 bg-white dark:bg-slate-900 text-slate-900 dark:text-slate-100 text-xs font-medium w-56 min-h-[44px] focus:outline-none focus:ring-2 focus:ring-indigo-500"
            />
        </div>
        <div class="ml-auto shrink-0">
            <x-ui.button
                wire:click="logoutAll"
                wire:confirm="Yakin ingin mengakhiri SEMUA sesi selain sesi Anda saat ini?"
                variant="danger"
                class="min-h-[44px]"
            >
                Akhiri semua sesi
            </x-ui.button>
        </div>
    </div>

    <x-ui.data-table :headers="['User', 'Device', 'IP', 'Aktivitas Terakhir', 'Kedaluwarsa', 'Status', 'Aksi']">
        @forelse($devices as $device)
            <tr class="border-b border-slate-200 dark:border-slate-800 hover:bg-slate-50 dark:hover:bg-slate-800/40 transition-colors">
                <td class="py-3.5 px-4 whitespace-nowrap">
                    @if($device->user)
                        <p class="text-slate-900 dark:text-slate-100 font-medium text-xs">{{ $device->user->name }}</p>
                        <p class="text-slate-500 dark:text-slate-400 text-xs">{{ $device->user->email }}</p>
                    @else
                        <span class="text-slate-400 text-xs italic">User dihapus</span>
                    @endif
                </td>
                <td class="py-3.5 px-4 text-slate-800 dark:text-slate-200 text-xs font-medium max-w-[200px] truncate" title="{{ $device->device_name }}">
                    {{ $device->device_name ?? '-' }}
                </td>
                <td class="py-3.5 px-4 text-slate-600 dark:text-slate-300 text-xs tabular-nums font-mono whitespace-nowrap">
                    {{ $device->ip_address ?? '-' }}
                </td>
                <td class="py-3.5 px-4 text-slate-600 dark:text-slate-300 text-xs tabular-nums whitespace-nowrap" title="{{ $device->last_activity?->format('d/m/Y H:i:s') }}">
                    {{ $device->last_activity?->diffForHumans() ?? '-' }}
                </td>
                <td class="py-3.5 px-4 text-slate-600 dark:text-slate-300 text-xs tabular-nums whitespace-nowrap" title="{{ $device->expires_at?->format('d/m/Y H:i:s') }}">
                    {{ $device->expires_at?->diffForHumans() ?? '-' }}
                </td>
                <td class="py-3.5 px-4">
                    <x-ui.badge :variant="$device->is_active ? 'success' : 'danger'">
                        {{ $device->is_active ? 'Aktif' : 'Nonaktif' }}
                    </x-ui.badge>
                </td>
                <td class="py-3.5 px-4">
                    <x-ui.button
                        wire:click="logoutDevice('{{ $device->device_token }}')"
                        wire:confirm="Yakin ingin mengakhiri sesi device ini?"
                        variant="danger"
                        size="sm"
                    >
                        Akhiri sesi
                    </x-ui.button>
                </td>
            </tr>
        @empty
            <tr>
                <td colspan="7" class="py-10">
                    <x-ui.empty-state
                        size="sm"
                        icon="search"
                        title="Tidak Ada Sesi Device"
                        description="Tidak ada sesi device yang tercatat saat ini."
                    />
                </td>
            </tr>
        @endforelse
    </x-ui.data-table>

    @if($devices->total() > $devices->count())
        <div class="flex items-center justify-between text-xs text-slate-500 dark:text-slate-400">
            <span class="tabular-nums font-mono">Halaman {{ $devices->currentPage() }} / {{ max(1, $devices->lastPage()) }}</span>
            <div class="flex gap-2">
                <x-ui.button wire:click="previousPage" wire:loading.attr="disabled" :disabled="$devices->onFirstPage()" variant="secondary" size="sm">
                    ← Sebelumnya
                </x-ui.button>
                <x-ui.button wire:click="nextPage" wire:loading.attr="disabled" :disabled="!$devices->hasMorePages()" variant="secondary" size="sm">
                    Berikutnya →
                </x-ui.button>
            </div>
        </div>
    @endif
</div>
