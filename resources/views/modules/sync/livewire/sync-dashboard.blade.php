<div class="ui-v2 space-y-5 sm:space-y-6" wire:poll.5s="refreshStatus">
    @php
        $role = $status['node_role'] ?? 'standalone';
        $isClient = $role === 'primary_store';
        $isCloud = $role === 'cloud_storefront';
        $enabled = (bool) ($status['enabled'] ?? false);
        $remoteOk = $status['remote_reachable'] ?? null;
        $filter = $filter ?? 'semua';
        $visibleOutbox = collect($outbox)->filter(fn ($r) => $filter === 'semua' || ($filter === 'bermasalah' ? $r['problem'] : ! $r['problem']));
        $visibleInbox = collect($inbox)->filter(fn ($r) => $filter === 'semua' || ($filter === 'bermasalah' ? $r['problem'] : ! $r['problem']));
        $onlineClients = collect($clients)->where('online', true)->count();
    @endphp

    {{-- Header Status & Peran Sinkronisasi --}}
    <x-ui.card class="space-y-4">
        <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3">
            <div class="space-y-1 min-w-0">
                <div class="flex flex-wrap items-center gap-2">
                    <h2 class="text-base sm:text-lg font-bold text-up-text">Status &amp; Peran Sinkronisasi</h2>
                    <x-ui.badge variant="mint" size="xs" label="LIVE · tiap 5 detik" />
                    <x-ui.sync-badge compact />
                </div>
                <p class="text-xs sm:text-sm text-up-text-secondary">
                    Pantau hubungan antara client lokal dan cloud pusat Bremspace.
                </p>
            </div>

            <div class="flex flex-wrap items-center gap-2 shrink-0">
                <x-ui.button variant="secondary" size="sm" wire:click="refreshStatus(true)" target="refreshStatus">
                    Refresh
                </x-ui.button>
                <x-ui.button variant="primary" size="sm" wire:click="triggerSync" target="triggerSync">
                    Sync Sekarang
                </x-ui.button>
                @if($isClient)
                    <x-ui.button variant="outline" size="sm" wire:click="bootstrap" target="bootstrap">
                        Bootstrap dari Cloud
                    </x-ui.button>
                @endif
            </div>
        </div>

        <div class="grid grid-cols-1 md:grid-cols-3 gap-3">
            <div class="p-3.5 rounded-xl bg-up-bg-elevated border border-up-border-subtle">
                <p class="text-xs font-medium uppercase tracking-wider text-up-text-secondary">Peran node ini</p>
                <p class="mt-1 text-sm font-bold {{ $isClient ? 'text-up-primary' : ($isCloud ? 'text-sky-600 dark:text-sky-400' : 'text-up-text-secondary') }}">
                    {{ $isClient ? 'CLIENT / REPLIKA' : ($isCloud ? 'CLOUD / SUMBER' : 'STANDALONE') }}
                </p>
                <p class="text-xs text-up-text-muted font-mono tabular-nums mt-0.5">{{ $status['node_id'] ?? '-' }}</p>
                <p class="text-xs text-up-text-muted mt-0.5">Cabang: <strong class="text-up-text">{{ $isCloud ? 'Pusat / semua cabang' : (count($cabangs) === 1 ? reset($cabangs) : 'Lihat detail client') }}</strong></p>
            </div>

            <div class="p-3.5 rounded-xl bg-up-bg-elevated border border-up-border-subtle">
                <p class="text-xs font-medium uppercase tracking-wider text-up-text-secondary">Status sync</p>
                <p class="mt-1 text-sm font-bold {{ $enabled ? 'text-emerald-600 dark:text-emerald-400' : 'text-up-red' }}">
                    {{ $enabled ? 'AKTIF' : 'NONAKTIF' }}
                </p>
                <p class="text-xs text-up-text-muted mt-0.5 truncate">{{ $status['cloud_host'] ?? 'remote belum diatur' }}</p>
            </div>

            <div class="p-3.5 rounded-xl bg-up-bg-elevated border border-up-border-subtle">
                <p class="text-xs font-medium uppercase tracking-wider text-up-text-secondary">Koneksi ke remote</p>
                <p class="mt-1 text-sm font-bold {{ $remoteOk === true ? 'text-emerald-600 dark:text-emerald-400' : ($remoteOk === false ? 'text-up-red' : 'text-up-text-muted') }}">
                    {{ $remoteOk === true ? 'TERHUBUNG' : ($remoteOk === false ? 'TERPUTUS' : 'BELUM DICEK') }}
                </p>
                <p class="text-xs text-up-text-muted font-mono tabular-nums mt-0.5">Last sync: {{ $status['last_synced_at'] ?? '-' }}</p>
            </div>
        </div>

        @if(! $enabled || ! ($status['remote_configured'] ?? false))
            <div class="p-3.5 rounded-xl bg-amber-500/10 border border-amber-500/25 text-xs sm:text-sm text-amber-800 dark:text-amber-300 flex items-start gap-2.5">
                <svg class="w-4 h-4 shrink-0 mt-0.5 text-amber-600 dark:text-amber-400" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.75" aria-hidden="true">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z" />
                </svg>
                <span>
                    Sinkronisasi belum siap. Pastikan <span class="font-mono font-semibold">SYNC_ENABLED=true</span>,
                    <span class="font-mono font-semibold">SYNC_REMOTE_URL</span> terisi, dan <span class="font-mono font-semibold">SYNC_API_SECRET</span>
                    identik di cloud dan client.
                </span>
            </div>
        @endif

        @if($message !== '')
            <div class="p-3.5 rounded-xl bg-up-primary/10 border border-up-primary/25 text-xs sm:text-sm text-up-primary font-medium" role="status">
                {{ $message }}
            </div>
        @endif
    </x-ui.card>

    {{-- Statistik Antrean --}}
    <div class="grid grid-cols-2 md:grid-cols-5 gap-3">
        @foreach([
            ['Pending', 'pending_count', 'text-amber-600 dark:text-amber-400'],
            ['Processing', 'processing_count', 'text-sky-600 dark:text-sky-400'],
            ['Stuck', 'stuck_processing_count', 'text-up-red'],
            ['Gagal', 'failed_count', 'text-up-red'],
            ['Tersinkron', 'synced_count', 'text-emerald-600 dark:text-emerald-400'],
        ] as $stat)
            <x-ui.card padding="p-3.5 sm:p-4">
                <p class="text-xs font-medium text-up-text-secondary">{{ $stat[0] }}</p>
                <p class="text-xl sm:text-2xl font-bold font-mono tabular-nums mt-1 {{ $stat[2] }}">
                    {{ number_format((int) ($status[$stat[1]] ?? 0), 0, ',', '.') }}
                </p>
            </x-ui.card>
        @endforeach
    </div>

    {{-- Client Terhubung (Cloud) / Uplink (Client Lokal) --}}
    @php
        $onlineDaftar = collect($clients)->where('online', true)->values();
        $offlineDaftar = collect($clients)->where('online', false)->values();
        $onlineClients = $onlineDaftar->count();
    @endphp
    <x-ui.card class="space-y-4">
        @if($isCloud)
            <div class="flex flex-wrap items-center justify-between gap-2">
                <div>
                    <h3 class="text-sm sm:text-base font-bold text-up-text">Client Terhubung</h3>
                    <p class="text-xs text-up-text-secondary mt-0.5">Node yang baru saja menghubungi endpoint sync cloud. Klik baris untuk detail.</p>
                </div>
                <div class="flex items-center gap-2">
                    <x-ui.badge variant="mint" :label="$onlineClients . ' ONLINE'" />
                    <span class="text-xs text-up-text-muted font-mono tabular-nums">{{ count($clients) }} node dikenal</span>
                </div>
            </div>

            <div class="space-y-2.5">
                @forelse($onlineDaftar as $client)
                    <div class="w-full text-left p-3.5 rounded-xl bg-up-bg-elevated border border-up-border-subtle space-y-2.5">
                        <div class="flex flex-wrap items-center justify-between gap-2">
                            <div class="flex items-center gap-2 min-w-0">
                                <span class="w-2 h-2 rounded-full shrink-0 bg-emerald-500"></span>
                                <span class="font-mono text-xs sm:text-sm font-bold text-up-text truncate">{{ $client['node_id'] }}</span>
                                <x-ui.badge variant="mint" :dot="false" size="xs" label="ONLINE" />
                            </div>
                            <div class="flex items-center gap-2 flex-wrap">
                                <span class="text-xs text-up-text-muted font-mono tabular-nums">{{ $client['last_seen_relative'] }}</span>
                                <select wire:change="setClientCabang('{{ $client['node_id'] }}', $event.target.value)" title="Tentukan cabang untuk client ini" class="px-2 py-1 rounded-lg bg-up-bg-input border border-up-border text-xs text-up-text cursor-pointer">
                                    <option value="0" @selected(empty($nodeCabang[$client['node_id']] ?? null))>— Pilih cabang —</option>
                                    @foreach($cabangs as $cabangId => $cabangLabel)
                                        <option value="{{ $cabangId }}" @selected(($nodeCabang[$client['node_id']] ?? null) == $cabangId)>{{ $cabangLabel }}</option>
                                    @endforeach
                                </select>
                                <button type="button" wire:click="lihatDetail('client', '{{ $client['node_id'] }}')" class="px-2.5 py-1 rounded-lg bg-up-bg-muted hover:bg-up-bg-hover border border-up-border text-xs font-bold text-up-text cursor-pointer">Detail</button>
                            </div>
                        </div>

                        <div class="grid grid-cols-2 sm:grid-cols-4 gap-2 text-xs">
                            <div>
                                <span class="text-up-text-muted block">Event 24 jam</span>
                                <p class="font-bold font-mono tabular-nums text-up-text">{{ $client['events_24h'] }}</p>
                            </div>
                            <div>
                                <span class="text-up-text-muted block">Gagal 24 jam</span>
                                <p class="font-bold font-mono tabular-nums {{ $client['failed_24h'] > 0 ? 'text-up-red' : 'text-emerald-600 dark:text-emerald-400' }}">{{ $client['failed_24h'] }}</p>
                            </div>
                            <div>
                                <span class="text-up-text-muted block">Event terakhir</span>
                                <p class="font-mono text-up-text-secondary truncate">{{ $client['last_event_type'] }}</p>
                            </div>
                            <div>
                                <span class="text-up-text-muted block">Request / IP</span>
                                <p class="font-mono tabular-nums text-up-text-secondary truncate">{{ $client['requests'] }} · {{ $client['ip'] }}</p>
                            </div>
                        </div>

                        <p class="text-xs text-up-text-muted">
                            Cabang: <strong class="text-up-text">{{ $client['cabang'] }}</strong> · Total event {{ $client['total_events'] }} · {{ strtoupper($client['last_kind']) }} · {{ $client['last_event_at'] !== '-' ? $client['last_event_at'] : '-' }}
                        </p>
                    </div>
                @empty
                    <p class="text-xs sm:text-sm text-up-text-secondary">
                        Belum ada client online. Client akan muncul otomatis saat <span class="font-mono">sync:flush</span> / <span class="font-mono">sync:pull</span> berjalan.
                    </p>
                @endforelse

                @if($offlineDaftar->isNotEmpty())
                    <div class="mt-4 pt-3 border-t border-up-border-subtle space-y-2.5">
                        <div class="flex flex-wrap items-center justify-between gap-2">
                            <div>
                                <h4 class="text-xs font-bold text-amber-600 dark:text-amber-400">Client Tidak Terhubung ({{ $offlineDaftar->count() }})</h4>
                                <p class="text-xs text-up-text-muted">Node ini sudah lama tidak menghubungi cloud.</p>
                            </div>
                        </div>
                        @foreach($offlineDaftar as $client)
                            <div class="p-3.5 rounded-xl bg-amber-500/5 border border-amber-500/20 space-y-2">
                                <div class="flex flex-wrap items-center justify-between gap-2">
                                    <div class="flex items-center gap-2 min-w-0">
                                        <span class="w-2 h-2 rounded-full shrink-0 bg-up-text-muted"></span>
                                        <span class="font-mono text-xs sm:text-sm font-bold text-up-text truncate">{{ $client['node_id'] }}</span>
                                        <x-ui.badge variant="neutral" :dot="false" size="xs" label="OFFLINE" />
                                    </div>
                                    <div class="flex items-center gap-2 flex-wrap">
                                        <select wire:change="setClientCabang('{{ $client['node_id'] }}', $event.target.value)" title="Tentukan cabang untuk client ini" class="px-2 py-1 rounded-lg bg-up-bg-input border border-up-border text-xs text-up-text cursor-pointer">
                                            <option value="0" @selected(empty($nodeCabang[$client['node_id']] ?? null))>— Pilih cabang —</option>
                                            @foreach($cabangs as $cabangId => $cabangLabel)
                                                <option value="{{ $cabangId }}" @selected(($nodeCabang[$client['node_id']] ?? null) == $cabangId)>{{ $cabangLabel }}</option>
                                            @endforeach
                                        </select>
                                        <button type="button" wire:click="lihatDetail('client', '{{ $client['node_id'] }}')" class="px-2.5 py-1 rounded-lg bg-up-bg-muted hover:bg-up-bg-hover border border-up-border text-xs font-bold text-up-text cursor-pointer">Detail</button>
                                        <button type="button" wire:click="hapusClient('{{ $client['node_id'] }}')" wire:confirm="Hapus {{ $client['node_id'] }} dari daftar pantauan? Riwayat event tetap tersimpan." class="px-2.5 py-1 rounded-lg bg-up-red/10 hover:bg-up-red/20 border border-up-red/25 text-xs font-bold text-up-red cursor-pointer">Hapus dari daftar</button>
                                    </div>
                                </div>
                                <p class="text-xs text-up-text-muted">
                                    Cabang: <strong class="text-up-text">{{ $client['cabang'] }}</strong> · Terakhir terlihat <strong class="text-amber-600 dark:text-amber-400">{{ $client['last_seen_relative'] }}</strong> · {{ $client['last_seen'] }}
                                </p>
                            </div>
                        @endforeach
                    </div>
                @endif
            </div>
        @else
            <div class="flex flex-wrap items-center justify-between gap-2">
                <div>
                    <h3 class="text-sm sm:text-base font-bold text-up-text">Uplink Cloud</h3>
                    <p class="text-xs text-up-text-secondary mt-0.5">Status koneksi node lokal ke cloud pusat. Daftar client terhubung dikelola di cloud.</p>
                </div>
                <span class="text-xs text-up-text-secondary">
                    Node: <span class="font-mono font-semibold text-up-text">{{ $status['node_id'] ?? '-' }}</span>
                </span>
            </div>

            <div class="grid grid-cols-2 sm:grid-cols-4 gap-3 text-xs">
                <div class="p-3 rounded-xl bg-up-bg-elevated border border-up-border-subtle">
                    <p class="text-up-text-muted">Host cloud</p>
                    <p class="font-bold text-up-text truncate mt-0.5">{{ $status['cloud_host'] ?? '-' }}</p>
                </div>
                <div class="p-3 rounded-xl bg-up-bg-elevated border border-up-border-subtle">
                    <p class="text-up-text-muted">Koneksi</p>
                    <p class="font-bold mt-0.5 {{ ($status['remote_reachable'] ?? null) === true ? 'text-emerald-600 dark:text-emerald-400' : 'text-up-red' }}">
                        {{ ($status['remote_reachable'] ?? null) === true ? 'TERHUBUNG' : 'TERPUTUS' }}
                    </p>
                </div>
                <div class="p-3 rounded-xl bg-up-bg-elevated border border-up-border-subtle">
                    <p class="text-up-text-muted">Terakhir sinkron</p>
                    <p class="font-bold font-mono tabular-nums text-up-text mt-0.5">{{ $status['last_synced_at'] ?? '-' }}</p>
                </div>
                <div class="p-3 rounded-xl bg-up-bg-elevated border border-up-border-subtle">
                    <p class="text-up-text-muted">Event masuk</p>
                    <p class="font-bold font-mono tabular-nums text-up-text mt-0.5">{{ number_format($inboxCount, 0, ',', '.') }}</p>
                </div>
            </div>
        @endif
    </x-ui.card>

    {{-- Filter Cepat --}}
    <div class="flex flex-wrap items-center justify-between gap-2">
        <div class="flex items-center gap-1.5">
            <span class="text-xs font-semibold uppercase tracking-wider text-up-text-secondary mr-1">Tampilkan</span>
            @foreach(['semua' => 'Semua', 'bermasalah' => 'Bermasalah', 'selesai' => 'Selesai'] as $key => $label)
                <x-ui.button
                    :variant="$filter === $key ? 'primary' : 'secondary'"
                    size="xs"
                    wire:click="$set('filter', '{{ $key }}')"
                >
                    {{ $label }}
                </x-ui.button>
            @endforeach
        </div>
        <span class="text-xs text-up-text-muted">Klik baris untuk detail payload</span>
    </div>

    {{-- Outbox & Inbox --}}
    <div class="grid grid-cols-1 lg:grid-cols-2 gap-4">
        <x-ui.card title="Antrean Keluar (Outbox)">
            <div class="space-y-2 max-h-96 overflow-y-auto">
                @forelse($visibleOutbox as $row)
                    @php
                        $outboxVariant = $row['status'] === 'synced' ? 'mint' : ($row['status'] === 'failed' ? 'danger' : 'amber');
                    @endphp
                    <button
                        type="button"
                        wire:click="lihatDetail('outbox', '{{ $row['sync_uuid'] }}')"
                        class="w-full text-left p-3 rounded-xl bg-up-bg-elevated hover:bg-up-bg-hover border border-up-border-subtle hover:border-up-primary/40 text-xs space-y-1.5 cursor-pointer transition-[background-color,border-color] duration-150 min-h-[44px]"
                    >
                        <div class="flex items-center justify-between gap-2">
                            <span class="font-semibold text-up-text truncate">{{ $row['event_label'] ?? $row['event_type'] }}</span>
                            <x-ui.badge :variant="$outboxVariant" :dot="false" size="xs" :label="$row['status_label'] ?? strtoupper($row['status'])" />
                        </div>
                        @if(! empty($row['ringkasan']))
                            <p class="text-up-text-secondary leading-snug">{{ $row['ringkasan'] }}</p>
                        @endif
                        <p class="text-up-text-muted font-mono tabular-nums truncate">
                            {{ $row['entity_label'] ?? $row['entity'] }} · attempt {{ $row['attempts'] }} · {{ $row['created_at'] }} → {{ $row['synced_at'] !== '-' ? $row['synced_at'] : $row['updated_at'] }}
                        </p>
                        @if($row['error'] !== '')
                            <p class="text-up-red break-words">Kesalahan: {{ $row['error'] }}</p>
                            @if($row['error_saran'] !== '')
                                <p class="text-amber-300">Saran: {{ $row['error_saran'] }}</p>
                            @endif
                        @endif
                    </button>
                @empty
                    <p class="text-xs sm:text-sm text-up-text-secondary py-4 text-center">Tidak ada event pada filter ini.</p>
                @endforelse
            </div>
        </x-ui.card>

        <x-ui.card title="Event Masuk (Inbox)">
            <div class="space-y-2 max-h-96 overflow-y-auto">
                @forelse($visibleInbox as $row)
                    @php
                        $inboxVariant = $row['status'] === 'processed' ? 'mint' : 'danger';
                    @endphp
                    <button
                        type="button"
                        wire:click="lihatDetail('inbox', '{{ $row['sync_uuid'] }}')"
                        class="w-full text-left p-3 rounded-xl bg-up-bg-elevated hover:bg-up-bg-hover border border-up-border-subtle hover:border-up-primary/40 text-xs space-y-1.5 cursor-pointer transition-[background-color,border-color] duration-150 min-h-[44px]"
                    >
                        <div class="flex items-center justify-between gap-2">
                            <span class="font-semibold text-up-text truncate">{{ $row['event_label'] ?? $row['event_type'] }}</span>
                            <x-ui.badge :variant="$inboxVariant" :dot="false" size="xs" :label="$row['status_label'] ?? strtoupper($row['status'])" />
                        </div>
                        @if(! empty($row['ringkasan']))
                            <p class="text-up-text-secondary leading-snug">{{ $row['ringkasan'] }}</p>
                        @endif
                        <p class="text-up-text-muted font-mono tabular-nums truncate">
                            {{ $row['source_node'] }} · {{ $row['sync_uuid'] }} · {{ $row['created_at'] }}
                        </p>
                        @if($row['error'] !== '')
                            <p class="text-up-red break-words">Kesalahan: {{ $row['error'] }}</p>
                            @if($row['error_saran'] !== '')
                                <p class="text-amber-300">Saran: {{ $row['error_saran'] }}</p>
                            @endif
                        @endif
                    </button>
                @empty
                    <p class="text-xs sm:text-sm text-up-text-secondary py-4 text-center">Tidak ada event pada filter ini.</p>
                @endforelse
            </div>
        </x-ui.card>
    </div>

    {{-- Modal Detail Event / Client --}}
    @if($detail)
        @php
            $okDetail = in_array($detail['status'], ['synced', 'processed', 'online'], true);
        @endphp
        <x-ui.modal
            :show="true"
            x-on:close-modal.window="$wire.tutupDetail()"
            :title="$detail['title']"
            :subtitle="strtoupper((string) $detail['kind'])"
            maxWidth="2xl"
        >
            <div class="space-y-4">
                <div>
                    <x-ui.badge :variant="$okDetail ? 'mint' : 'danger'" :label="strtoupper($detail['status'])" />
                </div>
                @if(! empty($detail['ringkasan']))
                    <div class="p-3 rounded-xl bg-up-primary/10 border border-up-primary/20">
                        <p class="text-xs uppercase tracking-wider text-up-text-muted mb-1">Penjelasan singkat</p>
                        <p class="text-xs sm:text-sm text-up-text leading-relaxed">{{ $detail['ringkasan'] }}</p>
                    </div>
                @endif

                <dl class="grid grid-cols-1 sm:grid-cols-2 gap-x-4 gap-y-3">
                    @foreach($detail['rows'] as [$label, $value])
                        <div class="min-w-0">
                            <dt class="text-xs font-medium uppercase tracking-wider text-up-text-muted">{{ $label }}</dt>
                            <dd class="text-xs sm:text-sm text-up-text break-words mt-0.5 font-mono">{{ $value !== '' ? $value : '-' }}</dd>
                        </div>
                    @endforeach
                </dl>

                <div>
                    <p class="text-xs font-medium uppercase tracking-wider text-up-text-muted mb-1.5">Payload</p>
                    <pre class="p-3.5 rounded-xl bg-up-bg-elevated border border-up-border-subtle text-xs leading-relaxed text-up-text overflow-x-auto whitespace-pre-wrap break-words font-mono">{{ $detail['payload'] }}</pre>
                </div>
            </div>

            <x-slot:footer>
                <x-ui.button variant="secondary" class="w-full sm:w-auto" wire:click="tutupDetail">
                    Tutup
                </x-ui.button>
            </x-slot:footer>
        </x-ui.modal>
    @endif
</div>
