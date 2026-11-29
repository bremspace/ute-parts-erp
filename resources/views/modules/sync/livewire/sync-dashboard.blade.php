<div class="space-y-5" wire:poll.5s="refreshStatus">
    @php
        $role = $status['node_role'] ?? 'standalone';
        $isClient = $role === 'primary_store';
        $isCloud = $role === 'cloud_storefront';
        $enabled = (bool) ($status['enabled'] ?? false);
        $remoteOk = $status['remote_reachable'] ?? null;
        $filter = $filter ?? 'semua';
        $visibleOutbox = collect($outbox)->filter(fn ($r) => $filter === 'semua' || ($filter === 'bermasalah' ? $r['problem'] : ! $r['problem']));
        $visibleInbox = collect($inbox)->filter(fn ($r) => $filter === 'semua' || ($filter === 'bermasalah' ? $r['problem'] : ! $r['problem']));
    @endphp

    {{-- Wizard peran --}}
    <div class="glass-panel p-5 rounded-2xl border border-white/10 space-y-3">
        <div class="flex flex-wrap items-center justify-between gap-3">
            <div>
                <h2 class="text-base font-bold text-white">Status & Peran Sinkronisasi</h2>
                <p class="text-[11px] text-ink-400">Pantau hubungan antara client lokal dan cloud pusat (uteparts.id).</p>
                <p class="mt-1 inline-flex items-center gap-1.5 text-[10px] font-bold text-up-mint">
                    <span class="relative flex h-1.5 w-1.5"><span class="animate-ping absolute inline-flex h-full w-full rounded-full bg-up-mint opacity-75"></span><span class="relative inline-flex rounded-full h-1.5 w-1.5 bg-up-mint"></span></span>
                    LIVE · diperbarui tiap 5 detik
                </p>
            </div>
            <div class="flex gap-2">
                <button wire:click="refreshStatus(true)" class="px-3 py-2 rounded-xl bg-white/5 hover:bg-white/10 text-xs font-bold text-ink-200 border border-white/10 cursor-pointer">
                    Refresh
                </button>
                <button wire:click="triggerSync" class="px-3 py-2 rounded-xl bg-up-primary text-white text-xs font-bold cursor-pointer">
                    Sync Sekarang
                </button>
                @if($isClient)
                    <button wire:click="bootstrap" class="px-3 py-2 rounded-xl bg-sky-500/15 text-sky-300 text-xs font-bold border border-sky-500/25 cursor-pointer">
                        Bootstrap dari Cloud
                    </button>
                @endif
            </div>
        </div>

        <div class="grid grid-cols-1 md:grid-cols-3 gap-3">
            <div class="p-3 rounded-xl bg-white/[0.03] border border-white/5">
                <p class="text-[10px] uppercase tracking-wider text-ink-400">Peran node ini</p>
                <p class="mt-1 text-sm font-bold {{ $isClient ? 'text-up-primary' : ($isCloud ? 'text-sky-400' : 'text-ink-300') }}">
                    {{ $isClient ? 'CLIENT / REPLIKA' : ($isCloud ? 'CLOUD / SUMBER' : 'STANDALONE') }}
                </p>
                <p class="text-[10px] text-ink-400 font-mono">{{ $status['node_id'] ?? '-' }}</p>
            </div>
            <div class="p-3 rounded-xl bg-white/[0.03] border border-white/5">
                <p class="text-[10px] uppercase tracking-wider text-ink-400">Status sync</p>
                <p class="mt-1 text-sm font-bold {{ $enabled ? 'text-up-mint' : 'text-up-red' }}">
                    {{ $enabled ? 'AKTIF' : 'NONAKTIF' }}
                </p>
                <p class="text-[10px] text-ink-400">{{ $status['cloud_host'] ?? 'remote belum diatur' }}</p>
            </div>
            <div class="p-3 rounded-xl bg-white/[0.03] border border-white/5">
                <p class="text-[10px] uppercase tracking-wider text-ink-400">Koneksi ke remote</p>
                <p class="mt-1 text-sm font-bold {{ $remoteOk === true ? 'text-up-mint' : ($remoteOk === false ? 'text-up-red' : 'text-ink-400') }}">
                    {{ $remoteOk === true ? 'TERHUBUNG' : ($remoteOk === false ? 'TERPUTUS' : 'BELUM DICEK') }}
                </p>
                <p class="text-[10px] text-ink-400">Last sync: {{ $status['last_synced_at'] ?? '-' }}</p>
            </div>
        </div>

        @if(! $enabled || ! ($status['remote_configured'] ?? false))
            <div class="p-3 rounded-xl bg-amber-500/10 border border-amber-500/20 text-[11px] text-amber-300">
                ⚠ Sinkronisasi belum siap. Pastikan <span class="font-mono">SYNC_ENABLED=true</span>,
                <span class="font-mono">SYNC_REMOTE_URL</span> terisi, dan <span class="font-mono">SYNC_API_SECRET</span>
                identik di cloud dan client.
            </div>
        @endif

        @if($message !== '')
            <div class="p-3 rounded-xl bg-up-primary/10 border border-up-primary/20 text-[11px] text-indigo-300">{{ $message }}</div>
        @endif
    </div>

    {{-- Statistik antrean --}}
    <div class="grid grid-cols-2 md:grid-cols-5 gap-3">
        @foreach([
            ['Pending', 'pending_count', 'text-up-amber'],
            ['Processing', 'processing_count', 'text-sky-400'],
            ['Stuck', 'stuck_processing_count', 'text-up-red'],
            ['Gagal', 'failed_count', 'text-up-red'],
            ['Tersinkron', 'synced_count', 'text-up-mint'],
        ] as $stat)
            <div class="glass-panel p-3 rounded-xl border border-white/5">
                <p class="text-[10px] text-ink-400">{{ $stat[0] }}</p>
                <p class="text-xl font-black {{ $stat[2] }}">{{ $status[$stat[1]] ?? 0 }}</p>
            </div>
        @endforeach
    </div>

    {{-- Client terhubung (cloud) / Uplink (client lokal) --}}
    @php
        $onlineClients = collect($clients)->where('online', true)->count();
    @endphp
    <div class="glass-panel p-4 rounded-2xl border border-white/10 space-y-3">
        @if($isCloud)
            <div class="flex flex-wrap items-center justify-between gap-2">
                <div>
                    <h3 class="text-xs font-bold text-white">Client Terhubung</h3>
                    <p class="text-[10px] text-ink-400">Node yang baru saja menghubungi endpoint sync cloud. Klik baris untuk detail.</p>
                </div>
                <div class="flex items-center gap-2">
                    <span class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-lg bg-up-mint/10 border border-up-mint/25 text-[11px] font-bold text-up-mint">
                        <span class="relative flex h-1.5 w-1.5"><span class="animate-ping absolute inline-flex h-full w-full rounded-full bg-up-mint opacity-75"></span><span class="relative inline-flex rounded-full h-1.5 w-1.5 bg-up-mint"></span></span>
                        {{ $onlineClients }} ONLINE
                    </span>
                    <span class="text-[10px] text-ink-400">{{ count($clients) }} node dikenal</span>
                </div>
            </div>

            @forelse($clients as $client)
                <button type="button" wire:click="lihatDetail('client', '{{ $client['node_id'] }}')"
                        class="w-full text-left p-3 rounded-xl bg-white/[0.03] hover:bg-white/[0.07] border border-white/5 hover:border-up-primary/30 transition cursor-pointer space-y-2">
                    <div class="flex flex-wrap items-center justify-between gap-2">
                        <div class="flex items-center gap-2 min-w-0">
                            <span class="relative flex h-2 w-2 shrink-0">
                                <span @class(['animate-ping absolute inline-flex h-full w-full rounded-full opacity-75', 'bg-up-mint' => $client['online'], 'bg-slate-500' => ! $client['online']])></span>
                                <span @class(['relative inline-flex rounded-full h-2 w-2', 'bg-up-mint' => $client['online'], 'bg-slate-500' => ! $client['online']])></span>
                            </span>
                            <span class="font-mono text-[11px] font-bold text-ink-100 truncate">{{ $client['node_id'] }}</span>
                            <span class="text-[10px] font-bold {{ $client['online'] ? 'text-up-mint' : 'text-ink-400' }}">{{ $client['online'] ? 'ONLINE' : 'OFFLINE' }}</span>
                        </div>
                        <span class="text-[10px] text-ink-400">{{ $client['last_seen_relative'] }}</span>
                    </div>
                    <div class="grid grid-cols-2 sm:grid-cols-4 gap-2 text-[10px]">
                        <div><span class="text-ink-400">Event 24 jam</span><p class="font-bold text-ink-100">{{ $client['events_24h'] }}</p></div>
                        <div><span class="text-ink-400">Gagal 24 jam</span><p class="font-bold {{ $client['failed_24h'] > 0 ? 'text-up-red' : 'text-up-mint' }}">{{ $client['failed_24h'] }}</p></div>
                        <div><span class="text-ink-400">Event terakhir</span><p class="font-mono text-ink-200 truncate">{{ $client['last_event_type'] }}</p></div>
                        <div><span class="text-ink-400">Request / IP</span><p class="font-mono text-ink-200 truncate">{{ $client['requests'] }} · {{ $client['ip'] }}</p></div>
                    </div>
                    <p class="text-[10px] text-ink-400">Total event diterima {{ $client['total_events'] }} · request terakhir {{ strtoupper($client['last_kind']) }} · {{ $client['last_event_at'] !== '-' ? $client['last_event_at'] : '-' }}</p>
                </button>
            @empty
                <p class="text-[11px] text-ink-400">Belum ada client yang menghubungi cloud. Client akan muncul otomatis saat `sync:flush` / `sync:pull` berjalan.</p>
            @endforelse
        @else
            <div class="flex flex-wrap items-center justify-between gap-2">
                <div>
                    <h3 class="text-xs font-bold text-white">Uplink Cloud</h3>
                    <p class="text-[10px] text-ink-400">Status koneksi node lokal ke cloud pusat. Daftar client terhubung dikelola di cloud.</p>
                </div>
                <span class="text-[10px] text-ink-400">Node: <span class="font-mono text-ink-200">{{ $status['node_id'] ?? '-' }}</span></span>
            </div>
            <div class="grid grid-cols-2 sm:grid-cols-4 gap-3 text-[11px]">
                <div class="p-2.5 rounded-xl bg-white/[0.03] border border-white/5"><p class="text-[10px] text-ink-400">Host cloud</p><p class="font-bold text-ink-100 truncate">{{ $status['cloud_host'] ?? '-' }}</p></div>
                <div class="p-2.5 rounded-xl bg-white/[0.03] border border-white/5"><p class="text-[10px] text-ink-400">Koneksi</p><p class="font-bold {{ ($status['remote_reachable'] ?? null) === true ? 'text-up-mint' : 'text-up-red' }}">{{ ($status['remote_reachable'] ?? null) === true ? 'TERHUBUNG' : 'TERPUTUS' }}</p></div>
                <div class="p-2.5 rounded-xl bg-white/[0.03] border border-white/5"><p class="text-[10px] text-ink-400">Terakhir sinkron</p><p class="font-bold text-ink-100">{{ $status['last_synced_at'] ?? '-' }}</p></div>
                <div class="p-2.5 rounded-xl bg-white/[0.03] border border-white/5"><p class="text-[10px] text-ink-400">Event masuk</p><p class="font-bold text-ink-100">{{ $inboxCount }}</p></div>
            </div>
        @endif
    </div>

    {{-- Filter cepat --}}
    <div class="flex items-center gap-1.5">
        <span class="text-[10px] uppercase tracking-wider text-ink-400 mr-1">Tampilkan</span>
        @foreach(['semua' => 'Semua', 'bermasalah' => 'Bermasalah', 'selesai' => 'Selesai'] as $key => $label)
            <button wire:click="$set('filter', '{{ $key }}')"
                    class="px-2.5 py-1 rounded-lg text-[11px] font-bold border cursor-pointer transition {{ $filter === $key ? 'bg-up-primary/20 text-indigo-300 border-up-primary/40' : 'bg-white/5 text-ink-400 border-white/10 hover:bg-white/10' }}">
                {{ $label }}
            </button>
        @endforeach
        <span class="ml-auto text-[10px] text-ink-400">Klik baris untuk detail payload</span>
    </div>

    {{-- Outbox & Inbox --}}
    <div class="grid grid-cols-1 lg:grid-cols-2 gap-4">
        <div class="glass-panel p-4 rounded-2xl border border-white/10">
            <h3 class="text-xs font-bold text-white mb-3">Antrean Keluar (Outbox)</h3>
            <div class="space-y-2 max-h-96 overflow-y-auto">
                @forelse($visibleOutbox as $row)
                    <button type="button" wire:click="lihatDetail('outbox', '{{ $row['sync_uuid'] }}')"
                            class="w-full text-left p-2.5 rounded-xl bg-white/[0.03] hover:bg-white/[0.07] border border-white/5 hover:border-up-primary/30 text-[10px] space-y-1 cursor-pointer transition">
                        <div class="flex justify-between gap-2">
                            <span class="font-mono text-ink-200 truncate">{{ $row['event_type'] }}</span>
                            <span class="font-bold shrink-0 {{ $row['status'] === 'synced' ? 'text-up-mint' : ($row['status'] === 'failed' ? 'text-up-red' : 'text-up-amber') }}">{{ strtoupper($row['status']) }}</span>
                        </div>
                        <p class="text-ink-400 truncate">{{ $row['entity'] }} · attempt {{ $row['attempts'] }} · {{ $row['created_at'] }} → {{ $row['synced_at'] !== '-' ? $row['synced_at'] : $row['updated_at'] }}</p>
                        @if($row['error'] !== '')
                            <p class="text-up-red break-words">{{ $row['error'] }}</p>
                        @endif
                    </button>
                @empty
                    <p class="text-[11px] text-ink-400">Tidak ada event pada filter ini.</p>
                @endforelse
            </div>
        </div>

        <div class="glass-panel p-4 rounded-2xl border border-white/10">
            <h3 class="text-xs font-bold text-white mb-3">Event Masuk (Inbox)</h3>
            <div class="space-y-2 max-h-96 overflow-y-auto">
                @forelse($visibleInbox as $row)
                    <button type="button" wire:click="lihatDetail('inbox', '{{ $row['sync_uuid'] }}')"
                            class="w-full text-left p-2.5 rounded-xl bg-white/[0.03] hover:bg-white/[0.07] border border-white/5 hover:border-up-primary/30 text-[10px] space-y-1 cursor-pointer transition">
                        <div class="flex justify-between gap-2">
                            <span class="font-mono text-ink-200 truncate">{{ $row['event_type'] }}</span>
                            <span class="font-bold shrink-0 {{ $row['status'] === 'processed' ? 'text-up-mint' : 'text-up-red' }}">{{ strtoupper($row['status']) }}</span>
                        </div>
                        <p class="text-ink-400 truncate">{{ $row['source_node'] }} · {{ $row['sync_uuid'] }} · {{ $row['created_at'] }}</p>
                        @if($row['error'] !== '')
                            <p class="text-up-red break-words">{{ $row['error'] }}</p>
                        @endif
                    </button>
                @empty
                    <p class="text-[11px] text-ink-400">Tidak ada event pada filter ini.</p>
                @endforelse
            </div>
        </div>
    </div>

    {{-- Panel detail event --}}
    @if($detail)
        <div class="fixed inset-0 z-[80] flex items-end sm:items-center justify-center sm:p-4">
            <button type="button" wire:click="tutupDetail" class="absolute inset-0 bg-ink-950/70 dark:bg-black/80 backdrop-blur-xs cursor-default" aria-label="Tutup detail"></button>
            <div class="relative w-full sm:max-w-2xl max-h-[90dvh] sm:max-h-[85vh] overflow-hidden rounded-t-3xl sm:rounded-2xl bg-white dark:bg-[#0F172A] border border-ink-200/80 dark:border-white/10 shadow-2xl flex flex-col">
                <div class="flex items-start justify-between gap-3 px-5 py-4 border-b border-black/5 dark:border-white/10">
                    <div class="min-w-0">
                        <p class="text-[10px] uppercase tracking-wider text-ink-400">{{ $detail['kind'] }}</p>
                        <h3 class="text-sm font-bold text-ink-900 dark:text-white truncate">{{ $detail['title'] }}</h3>
                        @php
                            $okDetail = in_array($detail['status'], ['synced', 'processed', 'online'], true);
                        @endphp
                        <span class="inline-block mt-1 text-[10px] font-bold {{ $okDetail ? 'text-up-mint' : 'text-up-red' }}">{{ strtoupper($detail['status']) }}</span>
                    </div>
                    <button type="button" wire:click="tutupDetail" class="p-1.5 rounded-lg text-ink-400 hover:bg-black/5 dark:hover:bg-white/10 cursor-pointer" aria-label="Tutup">
                        <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12" /></svg>
                    </button>
                </div>
                <div class="px-5 py-4 overflow-y-auto space-y-3">
                    <dl class="grid grid-cols-1 sm:grid-cols-2 gap-x-4 gap-y-2">
                        @foreach($detail['rows'] as [$label, $value])
                            <div class="min-w-0">
                                <dt class="text-[10px] uppercase tracking-wider text-ink-400">{{ $label }}</dt>
                                <dd class="text-[11px] text-ink-700 dark:text-ink-200 break-words">{{ $value !== '' ? $value : '-' }}</dd>
                            </div>
                        @endforeach
                    </dl>
                    <div>
                        <p class="text-[10px] uppercase tracking-wider text-ink-400 mb-1">Payload</p>
                        <pre class="p-3 rounded-xl bg-ink-50 dark:bg-white/[0.03] border border-black/5 dark:border-white/10 text-[10px] leading-relaxed text-ink-700 dark:text-ink-200 overflow-x-auto whitespace-pre-wrap break-words font-mono">{{ $detail['payload'] }}</pre>
                    </div>
                </div>
            </div>
        </div>
    @endif
</div>
