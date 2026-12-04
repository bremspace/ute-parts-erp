{{-- Tab 3: Riwayat Broadcast Kampanye --}}
<div class="ui-v2 space-y-4">
    <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3 bg-up-bg-surface border border-up-border p-3.5 rounded-2xl">
        <div>
            <h3 class="text-sm font-bold text-up-text">Riwayat Kampanye Broadcast</h3>
            <p class="text-xs text-up-text-secondary">Daftar siaran promo, voucher, dan pengumuman via antrian sistem.</p>
        </div>
        <div class="flex flex-wrap items-center gap-2">
            <input
                type="search"
                wire:model.live.debounce.300ms="broadcastSearch"
                placeholder="Cari judul kampanye..."
                class="w-full sm:w-56 rounded-xl border border-up-border bg-up-bg-elevated px-3 py-2 text-sm sm:text-xs text-up-text min-h-[42px] focus:outline-none focus:ring-2 focus:ring-up-primary"
            />
            @can('crm.broadcast')
                <x-ui.button wire:click="$set('showBroadcastModal', true)" variant="primary" class="min-h-[44px] whitespace-nowrap active:scale-[0.97]">
                    Buat Broadcast Baru
                </x-ui.button>
            @endcan
        </div>
    </div>

    <x-ui.data-table
        :headers="['Waktu', 'Judul & Pesan', 'Voucher', 'Saluran', 'Terkirim / Target', 'Status', ['label' => 'Aksi', 'align' => 'right']]"
        :empty="collect($riwayatKampanye ?? [])->isEmpty()"
        emptyIcon="bell"
        emptyMessage="Belum Ada Kampanye Broadcast"
    >
        <x-slot:mobile>
            @foreach($riwayatKampanye ?? [] as $k)
                <div wire:key="broadcast-mob-{{ $k->id }}" class="p-4 space-y-2.5">
                    <div class="flex items-start justify-between gap-2">
                        <div class="min-w-0">
                            <p class="font-bold text-xs text-up-text truncate">{{ $k->judul }}</p>
                            <p class="text-[11px] font-mono text-up-text-muted mt-0.5">{{ $k->created_at->format('d/m/Y H:i') }}</p>
                        </div>
                        <x-ui.badge :variant="in_array($k->status, ['selesai', 'terkirim'], true) ? 'success' : ($k->status === 'gagal' ? 'danger' : 'warning')">
                            {{ ucfirst((string) $k->status) }}
                        </x-ui.badge>
                    </div>
                    <p class="text-xs text-up-text-secondary line-clamp-2">{{ \Illuminate\Support\Str::limit($k->pesan, 90) }}</p>
                    <div class="flex items-center justify-between gap-2 pt-1">
                        <span class="text-xs font-mono tabular-nums text-up-mint font-bold">{{ number_format($k->total_terkirim ?? 0) }} / {{ number_format($k->total_target ?? 0) }}</span>
                        <button type="button" wire:click="bukaLogBroadcast({{ $k->id }})" class="min-h-[36px] px-3 rounded-xl bg-up-bg-elevated border border-up-border text-up-text text-xs font-semibold cursor-pointer active:scale-[0.97]">
                            Lihat Log
                        </button>
                    </div>
                </div>
            @endforeach
        </x-slot:mobile>

        @foreach($riwayatKampanye ?? [] as $k)
            <tr wire:key="broadcast-row-{{ $k->id }}" class="hover:bg-up-bg-hover/60 transition-[background-color] duration-150 ease-[cubic-bezier(0.23,1,0.32,1)]">
                <td class="py-3.5 px-4 text-xs font-mono text-up-text-secondary whitespace-nowrap">
                    {{ $k->created_at->format('d/m/Y H:i') }}
                    @if($k->dijadwalkan_at && $k->status === 'dijadwalkan')
                        <span class="block text-[10px] text-up-amber">Jadwal: {{ $k->dijadwalkan_at->format('d/m H:i') }}</span>
                    @endif
                </td>
                <td class="py-3.5 px-4 max-w-xs sm:max-w-md">
                    <p class="font-semibold text-up-text text-xs">{{ $k->judul }}</p>
                    <p class="text-xs text-up-text-muted line-clamp-1 mt-0.5">{{ \Illuminate\Support\Str::limit($k->pesan, 80) }}</p>
                </td>
                <td class="py-3.5 px-4 whitespace-nowrap">
                    @if($k->voucherCampaign)
                        <span class="px-2 py-0.5 rounded-md bg-up-primary/15 text-up-primary font-mono text-[11px] font-bold">
                            {{ $k->voucherCampaign->kode_utama ?: ($k->voucherCampaign->kode_prefix ?: 'BATCH') }}
                        </span>
                    @else
                        <span class="text-xs text-up-text-muted">-</span>
                    @endif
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
                <td class="py-3.5 px-4 text-xs font-mono tabular-nums whitespace-nowrap">
                    <span class="text-up-mint font-bold">{{ number_format($k->total_terkirim ?? 0) }}</span>
                    <span class="text-up-text-muted">/</span>
                    <span class="text-up-text">{{ number_format($k->total_target ?? 0) }}</span>
                    @if($k->total_gagal > 0)
                        <span class="text-up-red text-xs ml-1">({{ $k->total_gagal }} gagal)</span>
                    @endif
                </td>
                <td class="py-3.5 px-4 whitespace-nowrap">
                    <x-ui.badge :variant="in_array($k->status, ['selesai', 'terkirim'], true) ? 'success' : ($k->status === 'gagal' ? 'danger' : 'warning')">
                        {{ ucfirst((string) $k->status) }}
                    </x-ui.badge>
                </td>
                <td class="py-3.5 px-4 text-right whitespace-nowrap">
                    <button type="button" wire:click="bukaLogBroadcast({{ $k->id }})" class="px-2.5 py-1.5 rounded-lg bg-up-bg-elevated hover:bg-up-bg-hover border border-up-border text-up-text text-[11px] font-semibold cursor-pointer min-h-[34px] active:scale-[0.97]">
                        Lihat Log
                    </button>
                </td>
            </tr>
        @endforeach
    </x-ui.data-table>
</div>
