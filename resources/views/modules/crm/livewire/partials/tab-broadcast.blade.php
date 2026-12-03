{{-- Tab 3: Riwayat Broadcast Kampanye --}}
<div class="space-y-4">
    <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3 bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 p-3.5 rounded-xl">
        <div>
            <h3 class="text-sm font-bold text-slate-900 dark:text-white">Riwayat Kampanye Broadcast</h3>
            <p class="text-xs text-slate-500 dark:text-slate-400">Daftar siaran promo dan pengumuman massal yang dikirimkan via antrian sistem.</p>
        </div>
        @can('crm.broadcast')
            <x-ui.button wire:click="$set('showBroadcastModal', true)" variant="primary" class="min-h-[44px] whitespace-nowrap">
                Buat Broadcast Baru
            </x-ui.button>
        @endcan
    </div>

    <x-ui.data-table :headers="['Waktu', 'Judul & Pesan', 'Saluran', 'Target Segmen', 'Terkirim / Target', 'Status']">
        @forelse($riwayatKampanye ?? [] as $k)
            <tr class="hover:bg-slate-50 dark:hover:bg-slate-800/40 transition-colors">
                <td class="py-3.5 px-4 text-xs font-mono text-slate-600 dark:text-slate-300 whitespace-nowrap">
                    {{ $k->created_at->format('d/m/Y H:i') }}
                </td>
                <td class="py-3.5 px-4 max-w-xs sm:max-w-md">
                    <p class="font-semibold text-slate-900 dark:text-white text-xs">{{ $k->judul }}</p>
                    <p class="text-xs text-slate-500 dark:text-slate-400 line-clamp-1 mt-0.5">{{ \Illuminate\Support\Str::limit($k->pesan, 80) }}</p>
                </td>
                <td class="py-3.5 px-4 whitespace-nowrap">
                    @if($k->channel === 'wa')
                        <x-ui.badge variant="success">WhatsApp</x-ui.badge>
                    @elseif($k->channel === 'email')
                        <x-ui.badge variant="info">Email</x-ui.badge>
                    @else
                        <x-ui.badge variant="default">In-App</x-ui.badge>
                    @endif
                </td>
                <td class="py-3.5 px-4 text-xs text-slate-600 dark:text-slate-300">
                    @if(!empty($k->segment))
                        <span>{{ count($k->segment) }} Filter</span>
                    @else
                        <span class="text-slate-400">Semua Pelanggan</span>
                    @endif
                </td>
                <td class="py-3.5 px-4 text-xs font-mono tabular-nums whitespace-nowrap">
                    <span class="text-emerald-600 dark:text-emerald-400 font-bold">{{ number_format($k->total_terkirim ?? 0) }}</span>
                    <span class="text-slate-400">/</span>
                    <span class="text-slate-900 dark:text-white">{{ number_format($k->total_target ?? 0) }}</span>
                    @if($k->total_gagal > 0)
                        <span class="text-rose-600 dark:text-rose-400 text-xs ml-1">({{ $k->total_gagal }} gagal)</span>
                    @endif
                </td>
                <td class="py-3.5 px-4 whitespace-nowrap">
                    <x-ui.badge :variant="$k->status === 'selesai' || $k->status === 'terkirim' ? 'success' : ($k->status === 'gagal' ? 'danger' : 'warning')">
                        {{ ucfirst((string) $k->status) }}
                    </x-ui.badge>
                </td>
            </tr>
        @empty
            <tr>
                <td colspan="6" class="py-12">
                    <x-ui.empty-state
                        size="sm"
                        icon="bell"
                        title="Belum Ada Kampanye"
                        description="Belum ada riwayat kampanye broadcast yang dikirim."
                    />
                </td>
            </tr>
        @endforelse
    </x-ui.data-table>
</div>
