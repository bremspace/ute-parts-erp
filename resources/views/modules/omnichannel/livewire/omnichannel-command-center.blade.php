@php
    $resolveOmniBadge = static function (?string $status): array {
        $key = strtolower(str_replace('-', '_', (string) $status));

        return match ($key) {
            'terhubung', 'tersinkron', 'selesai', 'return_completed', 'aktif' => [
                'variant' => 'mint',
                'label' => ucwords(str_replace('_', ' ', $key)),
            ],
            'token_bermasalah', 'gagal', 'terputus', 'dibatalkan', 'batal' => [
                'variant' => 'danger',
                'label' => ucwords(str_replace('_', ' ', $key)),
            ],
            'dispute_pending', 'pending', 'menunggu', 'antrian' => [
                'variant' => 'amber',
                'label' => ucwords(str_replace('_', ' ', $key)),
            ],
            'diproses', 'sinkronisasi' => [
                'variant' => 'blue',
                'label' => ucwords(str_replace('_', ' ', $key)),
            ],
            default => [
                'variant' => 'neutral',
                'label' => $key !== '' ? ucwords(str_replace('_', ' ', $key)) : 'Normal',
            ],
        };
    };
@endphp

<div class="ui-v2 space-y-5 sm:space-y-6">
    {{-- Header Navigation & Global Actions --}}
    <div class="flex flex-col lg:flex-row items-stretch lg:items-center justify-between gap-3 pb-4 border-b border-up-border-subtle">
        <nav aria-label="Navigasi Omnichannel" class="flex items-center gap-2 overflow-x-auto scrollbar-none py-1 -my-1 flex-nowrap">
            @foreach(['channels' => 'Channels', 'mapping' => 'Mapping Produk', 'orders' => 'Order Terpadu', 'returns' => 'Retur & Komplain'] as $kode => $label)
                <a
                    href="{{ url('/app/omnichannel/'.$kode) }}"
                    wire:click.prevent="switchTab('{{ $kode }}')"
                    @if($activeTab === $kode) aria-current="page" @endif
                    class="px-3.5 sm:px-4 py-2 rounded-xl text-xs sm:text-sm font-semibold transition-[background-color,border-color,color,transform] duration-150 active:scale-[0.97] min-h-[44px] sm:min-h-[38px] whitespace-nowrap shrink-0 cursor-pointer inline-flex items-center border {{ $activeTab === $kode ? 'bg-up-primary text-up-primary-fg border-transparent shadow-xs' : 'bg-up-bg-surface text-up-text-secondary border-up-border hover:bg-up-bg-hover hover:text-up-text' }}"
                >
                    {{ $label }}
                </a>
            @endforeach
        </nav>

        <div class="flex items-center gap-2 overflow-x-auto scrollbar-none py-1 -my-1 flex-nowrap shrink-0">
            <x-ui.button
                variant="accent"
                size="sm"
                wire:click="triggerSyncAll"
                target="triggerSyncAll"
                class="whitespace-nowrap shrink-0"
            >
                <svg class="w-4 h-4 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.75" aria-hidden="true">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M4 4v5h.582m15.356 2A8.001 8.001 0 004.582 9m0 0H9m11 11v-5h-.581m0 0a8.003 8.003 0 01-15.357-2m15.357 2H15" />
                </svg>
                <span>Sinkron Stok</span>
            </x-ui.button>

            @if($activeTab === 'channels')
                <x-ui.button
                    variant="mint"
                    size="sm"
                    wire:click="openConnectModal"
                    class="whitespace-nowrap shrink-0"
                >
                    <svg class="w-4 h-4 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.75" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M12 4v16m8-8H4" />
                    </svg>
                    <span>Hubungkan Channel</span>
                </x-ui.button>
            @endif
        </div>
    </div>

    @if($syncMessage)
        <div class="p-3.5 rounded-xl bg-emerald-500/10 border border-emerald-500/25 text-emerald-700 dark:text-emerald-400 text-xs sm:text-sm font-medium flex items-center gap-2.5" role="status">
            <svg class="w-4 h-4 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.75" aria-hidden="true">
                <path stroke-linecap="round" stroke-linejoin="round" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z" />
            </svg>
            <span>{{ $syncMessage }}</span>
        </div>
    @endif

    {{-- TAB: CHANNELS --}}
    @if($activeTab === 'channels')
        <div class="grid grid-cols-1 sm:grid-cols-2 xl:grid-cols-3 gap-4">
            @forelse($channels as $c)
                @php
                    $channelBadge = $resolveOmniBadge($c['status']);
                @endphp
                <x-ui.card hover class="flex flex-col justify-between gap-4">
                    <div class="flex items-start justify-between gap-3">
                        <div class="min-w-0">
                            <h3 class="text-sm sm:text-base font-bold text-up-text truncate">{{ $c['nama'] }}</h3>
                            <p class="text-xs font-medium uppercase tracking-wider text-up-text-secondary mt-0.5">{{ $c['platform'] }}</p>
                        </div>
                        <x-ui.badge :variant="$channelBadge['variant']" :label="$channelBadge['label']" />
                    </div>

                    <div class="grid grid-cols-3 gap-2 text-center">
                        <div class="p-2.5 rounded-xl bg-up-bg-elevated border border-up-border-subtle">
                            <p class="text-sm font-bold text-up-text font-mono tabular-nums">{{ $c['mapping_count'] }}</p>
                            <p class="text-xs text-up-text-secondary mt-0.5">Produk</p>
                        </div>
                        <div class="p-2.5 rounded-xl bg-up-bg-elevated border border-up-border-subtle">
                            <p class="text-sm font-bold text-up-text font-mono tabular-nums">{{ $c['order_count'] }}</p>
                            <p class="text-xs text-up-text-secondary mt-0.5">Order</p>
                        </div>
                        <div class="p-2.5 rounded-xl bg-up-bg-elevated border border-up-border-subtle">
                            <p class="text-sm font-bold font-mono tabular-nums {{ $c['last_sync_status'] === 'sukses' ? 'text-emerald-600 dark:text-emerald-400' : 'text-amber-600 dark:text-amber-400' }}">
                                {{ $c['last_sync_at']?->format('H:i') ?? '-' }}
                            </p>
                            <p class="text-xs text-up-text-secondary mt-0.5">Sync</p>
                        </div>
                    </div>

                    <div class="flex flex-wrap items-center justify-between gap-2 pt-3 border-t border-up-border-subtle">
                        <x-ui.badge
                            :variant="$c['platform'] === 'shopee' ? 'mint' : 'neutral'"
                            :dot="false"
                            :label="$c['platform'] === 'shopee' ? 'MVP — Full Integrated' : 'Fase 2 — Segera'"
                        />

                        <div class="flex items-center gap-1.5">
                            @if($c['platform'] === 'shopee')
                                <x-ui.button
                                    :href="route('omnichannel.auth.redirect', ['id' => $c['id']])"
                                    variant="ghost"
                                    size="xs"
                                    class="text-up-accent hover:text-up-accent"
                                >
                                    Otorisasi OAuth
                                </x-ui.button>
                            @endif
                            <x-ui.button
                                variant="ghost"
                                size="xs"
                                wire:click="$set('activeTab', 'mapping')"
                                class="text-up-primary hover:text-up-primary"
                            >
                                Atur Mapping
                            </x-ui.button>
                        </div>
                    </div>
                </x-ui.card>
            @empty
                <div class="col-span-full">
                    <x-ui.card>
                        <x-ui.empty-state
                            size="sm"
                            icon="globe"
                            title="Belum Ada Channel Terhubung"
                            description="Hubungkan Shopee (MVP) atau marketplace lain untuk mulai sinkronisasi stok dan pesanan."
                        />
                    </x-ui.card>
                </div>
            @endforelse
        </div>
    @endif

    {{-- TAB: MAPPING --}}
    @if($activeTab === 'mapping')
        <div class="space-y-4">
            <div class="flex flex-col sm:flex-row gap-3 items-stretch sm:items-end justify-between">
                <div class="w-full sm:w-72">
                    <x-ui.select wire:model.live="mappingChannelId" label="Filter Channel">
                        <option value="">Semua Channel</option>
                        @foreach($channels as $c)
                            <option value="{{ $c['id'] }}">{{ $c['nama'] }}</option>
                        @endforeach
                    </x-ui.select>
                </div>

                @if($mappingChannelId)
                    <div class="flex items-center gap-2 flex-wrap">
                        <span class="text-xs sm:text-sm text-up-text-secondary font-medium tabular-nums">
                            {{ count($selectedProdukIds) }} produk dipilih
                        </span>
                        <x-ui.button variant="mint" size="sm" wire:click="saveMapping" target="saveMapping">
                            Simpan Mapping
                        </x-ui.button>
                        <x-ui.button variant="secondary" size="sm" wire:click="autoMatchAll" target="autoMatchAll">
                            <svg class="w-4 h-4 shrink-0 text-up-amber" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.75" aria-hidden="true">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M13 10V3L4 14h7v7l9-11h-7z" />
                            </svg>
                            <span>Auto-Match by SKU</span>
                        </x-ui.button>
                    </div>
                @endif
            </div>

            <x-ui.data-table
                :headers="['Channel', 'Produk', 'Varian / Model', 'SKU Channel', 'Status', ['label' => 'Aksi', 'align' => 'right']]"
                :empty="$mappings->isEmpty()"
                emptyIcon="link"
                emptyMessage="Belum Ada Mapping SKU"
                target="mappingChannelId,saveMapping,autoMatchAll"
            >
                <x-slot:mobileCards>
                    @foreach($mappings as $m)
                        @php $mapBadge = $resolveOmniBadge($m->status); @endphp
                        <div class="p-4 space-y-3 bg-up-bg-surface">
                            <div class="flex items-start justify-between gap-2">
                                <div class="min-w-0">
                                    <p class="text-sm font-semibold text-up-text">{{ $m->produk?->nama ?? '-' }}</p>
                                    <p class="text-xs text-up-text-secondary mt-0.5">{{ $m->channel?->nama ?? '-' }}</p>
                                </div>
                                <x-ui.badge :variant="$mapBadge['variant']" :label="$mapBadge['label']" />
                            </div>

                            <div class="grid grid-cols-2 gap-2 text-xs">
                                <div>
                                    <span class="text-up-text-muted block">Varian / Model</span>
                                    <span class="font-medium text-up-text">{{ $m->skuVariant?->nama_varian ?? ($m->channel_model_id ? 'Model #'.$m->channel_model_id : 'Utama') }}</span>
                                </div>
                                <div>
                                    <span class="text-up-text-muted block">SKU Channel</span>
                                    <span class="font-mono tabular-nums text-up-text">{{ $m->channel_sku ?? '-' }}</span>
                                </div>
                            </div>

                            <div class="pt-2 border-t border-up-border-subtle flex justify-end">
                                <x-ui.button variant="ghost" size="sm" wire:click="setMappingChannel({{ $m->channel_id }})">
                                    Filter Channel Ini
                                </x-ui.button>
                            </div>
                        </div>
                    @endforeach
                </x-slot:mobileCards>

                @foreach($mappings as $m)
                    @php $mapBadge = $resolveOmniBadge($m->status); @endphp
                    <tr class="hover:bg-up-bg-hover/60 transition-colors text-xs sm:text-sm">
                        <td class="py-3.5 px-4 text-up-text-secondary font-medium whitespace-nowrap">{{ $m->channel?->nama }}</td>
                        <td class="py-3.5 px-4 text-up-text font-medium">{{ $m->produk?->nama }}</td>
                        <td class="py-3.5 px-4 text-up-text-secondary">{{ $m->skuVariant?->nama_varian ?? ($m->channel_model_id ? 'Model #'.$m->channel_model_id : 'Utama') }}</td>
                        <td class="py-3.5 px-4 font-mono tabular-nums text-up-text-secondary">{{ $m->channel_sku ?? '-' }}</td>
                        <td class="py-3.5 px-4">
                            <x-ui.badge :variant="$mapBadge['variant']" :label="$mapBadge['label']" />
                        </td>
                        <td class="py-3.5 px-4 text-right">
                            <x-ui.button variant="ghost" size="xs" wire:click="setMappingChannel({{ $m->channel_id }})">
                                Filter
                            </x-ui.button>
                        </td>
                    </tr>
                @endforeach
            </x-ui.data-table>

            @if($mappingChannelId)
                <x-ui.card title="Pilih Produk untuk Di-Mapping" subtitle="Ketuk kartu produk untuk menambah atau menghapus dari daftar mapping channel.">
                    <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-2.5">
                        @foreach($unmappedProduks as $p)
                            @php $isSelected = in_array($p->id, $selectedProdukIds, true); @endphp
                            <button
                                type="button"
                                wire:click="toggleProdukMapping({{ $p->id }})"
                                aria-pressed="{{ $isSelected ? 'true' : 'false' }}"
                                class="text-left p-3.5 rounded-xl border text-xs sm:text-sm min-h-[44px] transition-[border-color,background-color,color] duration-150 cursor-pointer {{ $isSelected ? 'border-emerald-500/50 bg-emerald-500/10 text-emerald-700 dark:text-emerald-300 font-semibold' : 'border-up-border bg-up-bg-elevated text-up-text hover:bg-up-bg-hover' }}"
                            >
                                <span class="block font-semibold leading-snug">{{ $p->nama }}</span>
                                <span class="text-xs font-mono tabular-nums text-up-text-secondary block mt-1">
                                    {{ $p->skuVariants->first()?->sku ?? 'tanpa SKU' }}
                                </span>
                            </button>
                        @endforeach
                    </div>
                    <x-slot:footer>
                        <x-ui.button variant="primary" size="md" wire:click="saveMapping" target="saveMapping">
                            Simpan {{ count($selectedProdukIds) }} Produk ke Channel
                        </x-ui.button>
                    </x-slot:footer>
                </x-ui.card>
            @endif
        </div>
    @endif

    {{-- TAB: ORDERS (Unified Inbox) --}}
    @if($activeTab === 'orders')
        <x-ui.data-table
            :headers="['Order ID', 'Channel', 'Sumber Status', 'Status Lokal', 'Transaksi', 'Waktu']"
            :empty="$orders->isEmpty()"
            emptyIcon="inbox"
            emptyMessage="Unified Inbox Kosong"
        >
            <x-slot:mobileCards>
                @foreach($orders as $o)
                    @php $orderBadge = $resolveOmniBadge($o->status); @endphp
                    <div class="p-4 space-y-2.5 bg-up-bg-surface">
                        <div class="flex items-start justify-between gap-2">
                            <div class="min-w-0">
                                <p class="font-mono tabular-nums text-sm font-bold text-up-text truncate">{{ $o->channel_order_id }}</p>
                                <p class="text-xs font-semibold text-up-accent mt-0.5">{{ $o->channel?->nama ?? '-' }}</p>
                            </div>
                            <x-ui.badge :variant="$orderBadge['variant']" :label="$orderBadge['label']" />
                        </div>

                        <div class="grid grid-cols-2 gap-2 text-xs pt-2 border-t border-up-border-subtle">
                            <div>
                                <span class="text-up-text-muted block">Status Sumber</span>
                                <span class="text-up-text-secondary font-medium">{{ $o->channel_status ?? '-' }}</span>
                            </div>
                            <div>
                                <span class="text-up-text-muted block">Transaksi</span>
                                <span class="font-mono tabular-nums text-up-text">{{ $o->transaksi?->no_transaksi ?? 'Belum diproses' }}</span>
                            </div>
                        </div>

                        <p class="text-xs text-up-text-muted font-mono tabular-nums">
                            {{ $o->created_at->format('d/m/Y H:i') }}
                        </p>
                    </div>
                @endforeach
            </x-slot:mobileCards>

            @foreach($orders as $o)
                @php $orderBadge = $resolveOmniBadge($o->status); @endphp
                <tr class="hover:bg-up-bg-hover/60 transition-colors text-xs sm:text-sm">
                    <td class="py-3.5 px-4 font-mono tabular-nums font-bold text-up-text whitespace-nowrap">{{ $o->channel_order_id }}</td>
                    <td class="py-3.5 px-4 text-up-accent font-semibold whitespace-nowrap">{{ $o->channel?->nama }}</td>
                    <td class="py-3.5 px-4 text-up-text-secondary">{{ $o->channel_status ?? '-' }}</td>
                    <td class="py-3.5 px-4">
                        <x-ui.badge :variant="$orderBadge['variant']" :label="$orderBadge['label']" />
                    </td>
                    <td class="py-3.5 px-4 font-mono tabular-nums text-up-text-secondary">{{ $o->transaksi?->no_transaksi ?? 'Belum diproses' }}</td>
                    <td class="py-3.5 px-4 font-mono tabular-nums text-up-text-muted whitespace-nowrap">{{ $o->created_at->format('d/m/Y H:i') }}</td>
                </tr>
            @endforeach
        </x-ui.data-table>
    @endif

    {{-- TAB: RETURNS & KOMPLAIN MARKETPLACE --}}
    @if($activeTab === 'returns')
        <div class="space-y-4">
            <x-ui.card padding="p-4" class="bg-up-bg-elevated">
                <div class="flex items-start gap-3 text-xs sm:text-sm text-up-text-secondary leading-relaxed">
                    <svg class="w-5 h-5 shrink-0 text-up-primary mt-0.5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.75" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M9 12l2 2 4-4m5.618-4.016A11.955 11.955 0 0112 2.944a11.955 11.955 0 01-8.618 3.04A12.02 12.02 0 003 9c0 5.591 3.824 10.29 9 11.622 5.176-1.332 9-6.03 9-11.622 0-1.042-.133-2.052-.382-3.016z" />
                    </svg>
                    <p>
                        <strong class="text-up-text">Protokol Anti-Fraud:</strong> Sebelum konfirmasi terima retur paket dari Shopee/Marketplace, rekam video/foto unboxing dan periksa kecocokan nomor seri / segel garansi toko. Jika isi paket ditukar atau bukan unit toko, klik tombol <strong class="text-up-text">"Banding"</strong> untuk melindungi saldo penjualan toko.
                    </p>
                </div>
            </x-ui.card>

            <x-ui.data-table
                :headers="['Order ID', 'Channel', 'Transaksi Toko', 'Status Retur', 'Catatan / Alasan', ['label' => 'Aksi QC', 'align' => 'right']]"
                :empty="$orders->isEmpty()"
                emptyIcon="document"
                emptyMessage="Tidak Ada Pesanan"
            >
                <x-slot:mobileCards>
                    @foreach($orders as $o)
                        @php
                            $isDispute = str_contains(strtolower($o->channel_status ?? ''), 'return')
                                || str_contains(strtolower($o->channel_status ?? ''), 'dispute');
                        @endphp
                        <div class="p-4 space-y-3 bg-up-bg-surface">
                            <div class="flex items-start justify-between gap-2">
                                <div class="min-w-0">
                                    <p class="font-mono tabular-nums text-sm font-bold text-up-text truncate">{{ $o->channel_order_id }}</p>
                                    <p class="text-xs font-semibold text-up-accent mt-0.5">{{ $o->channel?->nama ?? '-' }}</p>
                                </div>
                                <x-ui.badge
                                    :variant="$isDispute ? 'danger' : 'neutral'"
                                    :label="$o->channel_status ?? 'normal'"
                                />
                            </div>

                            <div class="text-xs space-y-1">
                                <p class="text-up-text-secondary">
                                    Nota Toko: <span class="font-mono tabular-nums text-up-text font-medium">{{ $o->transaksi?->no_transaksi ?? '-' }}</span>
                                </p>
                                <p class="text-up-text-muted line-clamp-2">{{ $o->catatan ?? 'Tidak ada catatan' }}</p>
                            </div>

                            @if($o->transaksi)
                                <div class="pt-2 border-t border-up-border-subtle grid grid-cols-2 gap-2">
                                    <x-ui.button variant="mint" size="sm" wire:click="bukaQcModal({{ $o->id }})">
                                        QC Terima
                                    </x-ui.button>
                                    <x-ui.button variant="danger" size="sm" wire:click="bukaBandingModal({{ $o->id }})">
                                        Banding
                                    </x-ui.button>
                                </div>
                            @else
                                <p class="text-xs text-up-text-muted pt-2 border-t border-up-border-subtle">Nota toko belum ada</p>
                            @endif
                        </div>
                    @endforeach
                </x-slot:mobileCards>

                @foreach($orders as $o)
                    @php
                        $isDispute = str_contains(strtolower($o->channel_status ?? ''), 'return')
                            || str_contains(strtolower($o->channel_status ?? ''), 'dispute');
                    @endphp
                    <tr class="hover:bg-up-bg-hover/60 transition-colors text-xs sm:text-sm">
                        <td class="py-3.5 px-4 font-mono tabular-nums font-bold text-up-text whitespace-nowrap">{{ $o->channel_order_id }}</td>
                        <td class="py-3.5 px-4 text-up-accent font-semibold whitespace-nowrap">{{ $o->channel?->nama }}</td>
                        <td class="py-3.5 px-4 font-mono tabular-nums text-up-text-secondary">{{ $o->transaksi?->no_transaksi ?? '-' }}</td>
                        <td class="py-3.5 px-4">
                            <x-ui.badge
                                :variant="$isDispute ? 'danger' : 'neutral'"
                                :label="$o->channel_status ?? 'normal'"
                            />
                        </td>
                        <td class="py-3.5 px-4 text-up-text-muted max-w-xs truncate">{{ $o->catatan ?? 'Tidak ada catatan' }}</td>
                        <td class="py-3.5 px-4 text-right">
                            @if($o->transaksi)
                                <div class="inline-flex items-center justify-end gap-2">
                                    <x-ui.button
                                        variant="mint"
                                        size="xs"
                                        wire:click="bukaQcModal({{ $o->id }})"
                                        title="Lolos QC Fisik -> Masukkan ke Karantina Supplier / Restock"
                                    >
                                        QC Terima
                                    </x-ui.button>
                                    <x-ui.button
                                        variant="danger"
                                        size="xs"
                                        wire:click="bukaBandingModal({{ $o->id }})"
                                        title="Barang Ditukar / Palsu -> Ajukan Banding ke Marketplace"
                                    >
                                        Banding
                                    </x-ui.button>
                                </div>
                            @else
                                <span class="text-xs text-up-text-muted">Nota toko belum ada</span>
                            @endif
                        </td>
                    </tr>
                @endforeach
            </x-ui.data-table>
        </div>
    @endif

    @include('modules.omnichannel.livewire.partials.modals-omnichannel')

    <script nonce="{{ request()->attributes->get('csp_nonce') }}">
        document.addEventListener('livewire:initialized', () => {
            Livewire.on('tab-changed', (event) => {
                if (event.url && window.location.href !== event.url) {
                    window.history.pushState(null, '', event.url);
                }
            });

            window.addEventListener('popstate', () => {
                const parts = window.location.pathname.split('/');
                const last = parts[parts.length - 1];
                if (last && @this) {
                    @this.call('switchTab', last);
                }
            });
        });
    </script>
</div>
