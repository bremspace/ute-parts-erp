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
                <p class="text-[10px] text-ink-400 mt-0.5">Cabang: <strong class="text-ink-200">{{ $isCloud ? 'Pusat / semua cabang' : (count($cabangs) === 1 ? reset($cabangs) : 'Lihat detail client') }}</strong></p>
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

    {{-- Penjelasan singkat untuk pengguna awam --}}
    <div class="glass-panel p-4 rounded-2xl border border-white/10 space-y-2">
        <h3 class="text-xs font-bold text-white">Cara membaca halaman ini</h3>
        <p class="text-[11px] text-ink-300 leading-relaxed">
            Sinkronisasi bekerja seperti <strong class="text-white">tukar data antara toko dan cloud</strong>.
            Toko (client) mengirim perubahan — misalnya transaksi kasir, servis, atau stok — lewat <strong class="text-up-mint">Antrean Keluar</strong>.
            Cloud menerimanya, memproses, lalu menyimpannya di <strong class="text-sky-300">Event Masuk</strong>.
        </p>
        <div class="grid grid-cols-1 sm:grid-cols-3 gap-2 text-[10px]">
            <div class="p-2.5 rounded-xl bg-up-amber/10 border border-up-amber/20 text-amber-300">
                <strong>Menunggu</strong> — data sudah dicatat, belum dikirim.
            </div>
            <div class="p-2.5 rounded-xl bg-sky-500/10 border border-sky-500/20 text-sky-300">
                <strong>Sedang diproses</strong> — sedang dikirim / diterima.
            </div>
            <div class="p-2.5 rounded-xl bg-up-mint/10 border border-up-mint/20 text-up-mint">
                <strong>Tersinkron</strong> — data sudah aman di tujuan.
            </div>
        </div>
        <p class="text-[10px] text-ink-400">Warna merah berarti ada yang gagal. Klik baris mana pun untuk penjelasan lengkap. Data teknis (ID &amp; payload) tetap ada di panel detail.</p>
    </div>

    {{-- Statistik antrean --}}
    <div class="grid grid-cols-2 md:grid-cols-5 gap-3">
        @foreach([
            ['Menunggu kirim', 'pending_count', 'text-up-amber', 'Data baru, belum dikirim'],
            ['Sedang diproses', 'processing_count', 'text-sky-400', 'Sedang dikirim / diterima'],
            ['Terdampar', 'stuck_processing_count', 'text-up-red', 'Proses > 5 menit, perlu dicek'],
            ['Gagal', 'failed_count', 'text-up-red', 'Perlu diperbaiki'],
            ['Tersinkron', 'synced_count', 'text-up-mint', 'Sudah aman di tujuan'],
        ] as $stat)
            <div class="glass-panel p-3 rounded-xl border border-white/5">
                <p class="text-[10px] font-semibold text-ink-300">{{ $stat[0] }}</p>
                <p class="text-xl font-black {{ $stat[2] }}">{{ $status[$stat[1]] ?? 0 }}</p>
                <p class="text-[9px] text-ink-500 mt-0.5">{{ $stat[3] }}</p>
            </div>
        @endforeach
    </div>

    {{-- Client terhubung (cloud) / Uplink (client lokal) --}}
    @php
        $onlineDaftar = collect($clients)->where('online', true)->values();
        $offlineDaftar = collect($clients)->where('online', false)->values();
        $onlineClients = $onlineDaftar->count();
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

            @forelse($onlineDaftar as $client)
                <div class="w-full text-left p-3 rounded-xl bg-white/[0.03] border border-white/5 space-y-2">
                    <div class="flex flex-wrap items-center justify-between gap-2">
                        <div class="flex items-center gap-2 min-w-0">
                            <span class="relative flex h-2 w-2 shrink-0">
                                <span @class(['animate-ping absolute inline-flex h-full w-full rounded-full opacity-75', 'bg-up-mint' => $client['online'], 'bg-slate-500' => ! $client['online']])></span>
                                <span @class(['relative inline-flex rounded-full h-2 w-2', 'bg-up-mint' => $client['online'], 'bg-slate-500' => ! $client['online']])></span>
                            </span>
                            <span class="font-mono text-[11px] font-bold text-ink-100 truncate">{{ $client['node_id'] }}</span>
                            <span class="text-[10px] font-bold {{ $client['online'] ? 'text-up-mint' : 'text-ink-400' }}">{{ $client['online'] ? 'ONLINE' : 'OFFLINE' }}</span>
                        </div>
                        <div class="flex items-center gap-2">
                            <span class="text-[10px] text-ink-400">{{ $client['last_seen_relative'] }}</span>
                            <select wire:change="setClientCabang('{{ $client['node_id'] }}', $event.target.value)" title="Tentukan cabang untuk client ini" class="px-2 py-1 rounded-lg glass-input text-[10px] cursor-pointer">
                                <option value="0" @selected(empty($nodeCabang[$client['node_id']] ?? null))>— Pilih cabang —</option>
                                @foreach($cabangs as $cabangId => $cabangLabel)
                                    <option value="{{ $cabangId }}" @selected(($nodeCabang[$client['node_id']] ?? null) == $cabangId)>{{ $cabangLabel }}</option>
                                @endforeach
                            </select>
                            <button type="button" wire:click="lihatDetail('client', '{{ $client['node_id'] }}')" class="px-2.5 py-1 rounded-lg bg-white/5 hover:bg-white/10 border border-white/10 text-[10px] font-bold text-ink-200 cursor-pointer">Detail</button>
                        </div>
                    </div>
                    <div class="grid grid-cols-2 sm:grid-cols-4 gap-2 text-[10px]">
                        <div><span class="text-ink-400">Event 24 jam</span><p class="font-bold text-ink-100">{{ $client['events_24h'] }}</p></div>
                        <div><span class="text-ink-400">Gagal 24 jam</span><p class="font-bold {{ $client['failed_24h'] > 0 ? 'text-up-red' : 'text-up-mint' }}">{{ $client['failed_24h'] }}</p></div>
                        <div><span class="text-ink-400">Event terakhir</span><p class="font-mono text-ink-200 truncate">{{ $client['last_event_type'] }}</p></div>
                        <div><span class="text-ink-400">Request / IP</span><p class="font-mono text-ink-200 truncate">{{ $client['requests'] }} · {{ $client['ip'] }}</p></div>
                    </div>
                    <p class="text-[10px] text-ink-400">Server: <strong class="text-ink-200">Client / toko lokal</strong> · Cabang: <strong class="text-ink-200">{{ $client['cabang'] }}</strong></p>
                    <p class="text-[10px] text-ink-400">Total event diterima {{ $client['total_events'] }} · request terakhir {{ strtoupper($client['last_kind']) }} · {{ $client['last_event_at'] !== '-' ? $client['last_event_at'] : '-' }}</p>
                </div>
            @empty
                <p class="text-[11px] text-ink-400">Belum ada client online. Client akan muncul otomatis saat `sync:flush` / `sync:pull` berjalan.</p>
            @endforelse

            {{-- Client yang sudah tidak terhubung --}}
            <div class="mt-4 pt-3 border-t border-white/10 space-y-2">
                <div class="flex flex-wrap items-center justify-between gap-2">
                    <div>
                        <h4 class="text-xs font-bold text-amber-300">Client Tidak Terhubung ({{ $offlineDaftar->count() }})</h4>
                        <p class="text-[10px] text-ink-400">Node ini sudah lama tidak menghubungi cloud. Tidak akan mengirim data sampai aktif kembali.</p>
                    </div>
                    @if($offlineDaftar->isNotEmpty())
                        <span class="text-[10px] text-ink-400">Hapus dari daftar hanya menyembunyikan, tidak menghapus riwayat event.</span>
                    @endif
                </div>
                @forelse($offlineDaftar as $client)
                    <div class="p-3 rounded-xl bg-amber-500/[0.06] border border-amber-500/20 space-y-1.5">
                        <div class="flex flex-wrap items-center justify-between gap-2">
                            <div class="flex items-center gap-2 min-w-0">
                                <span class="w-2 h-2 rounded-full bg-slate-500 shrink-0"></span>
                                <span class="font-mono text-[11px] font-bold text-ink-100 truncate">{{ $client['node_id'] }}</span>
                                <span class="text-[10px] font-bold text-amber-300">OFFLINE</span>
                            </div>
                            <div class="flex items-center gap-2">
                                <select wire:change="setClientCabang('{{ $client['node_id'] }}', $event.target.value)" title="Tentukan cabang untuk client ini" class="px-2 py-1 rounded-lg glass-input text-[10px] cursor-pointer">
                                    <option value="0" @selected(empty($nodeCabang[$client['node_id']] ?? null))>— Pilih cabang —</option>
                                    @foreach($cabangs as $cabangId => $cabangLabel)
                                        <option value="{{ $cabangId }}" @selected(($nodeCabang[$client['node_id']] ?? null) == $cabangId)>{{ $cabangLabel }}</option>
                                    @endforeach
                                </select>
                                <button type="button" wire:click="lihatDetail('client', '{{ $client['node_id'] }}')" class="px-2.5 py-1 rounded-lg bg-white/5 hover:bg-white/10 border border-white/10 text-[10px] font-bold text-ink-200 cursor-pointer">Detail</button>
                                <button type="button" wire:click="hapusClient('{{ $client['node_id'] }}')" wire:confirm="Hapus {{ $client['node_id'] }} dari daftar pantauan? Riwayat event tetap tersimpan." class="px-2.5 py-1 rounded-lg bg-up-red/10 hover:bg-up-red/20 border border-up-red/25 text-[10px] font-bold text-up-red cursor-pointer">Hapus dari daftar</button>
                            </div>
                        </div>
                        <p class="text-[10px] text-ink-400">Server: <strong class="text-ink-200">Client / toko lokal</strong> · Cabang: <strong class="text-ink-200">{{ $client['cabang'] }}</strong></p>
                        <p class="text-[10px] text-ink-400">Terakhir terlihat <strong class="text-amber-300">{{ $client['last_seen_relative'] }}</strong> · {{ $client['last_seen'] }} · IP {{ $client['ip'] !== '-' ? $client['ip'] : 'tidak tercatat' }}</p>
                        <div class="grid grid-cols-2 sm:grid-cols-4 gap-2 text-[10px]">
                            <div><span class="text-ink-400">Total event</span><p class="font-bold text-ink-100">{{ $client['total_events'] }}</p></div>
                            <div><span class="text-ink-400">Gagal total</span><p class="font-bold {{ $client['failed'] > 0 ? 'text-up-red' : 'text-up-mint' }}">{{ $client['failed'] }}</p></div>
                            <div><span class="text-ink-400">Event 24 jam</span><p class="font-bold text-ink-100">{{ $client['events_24h'] }}</p></div>
                            <div><span class="text-ink-400">Event terakhir</span><p class="font-mono text-ink-200 truncate">{{ $client['last_event_type'] }}</p></div>
                        </div>
                    </div>
                @empty
                    <p class="text-[11px] text-ink-400">Tidak ada client offline dalam daftar pantauan.</p>
                @endforelse
            </div>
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
                            <span class="font-semibold text-ink-100 truncate">{{ $row['event_label'] }}</span>
                            <span class="font-bold shrink-0 {{ $row['status'] === 'synced' ? 'text-up-mint' : ($row['status'] === 'failed' ? 'text-up-red' : 'text-up-amber') }}">{{ $row['status_label'] }}</span>
                        </div>
                        <p class="text-ink-300 leading-snug">{{ $row['ringkasan'] }}</p>
                        <p class="text-ink-400">{{ $row['entity_label'] }} · percobaan ke-{{ $row['attempts'] }} · {{ $row['waktu_relatif'] }} ({{ $row['created_at'] }})</p>
                        <p class="text-ink-400">Server: <strong class="text-ink-200">{{ $row['dari_server'] }}</strong> → <strong class="text-ink-200">{{ $row['ke_server'] }}</strong> · Cabang: <strong class="text-ink-200">{{ $row['cabang_label'] }}</strong></p>
                        @if($row['error'] !== '')
                            <p class="text-up-red break-words">Kesalahan: {{ $row['error'] }}</p>
                            @if($row['error_saran'] !== '')
                                <p class="text-amber-300">Saran: {{ $row['error_saran'] }}</p>
                            @endif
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
                            <span class="font-semibold text-ink-100 truncate">{{ $row['event_label'] }}</span>
                            <span class="font-bold shrink-0 {{ $row['status'] === 'processed' ? 'text-up-mint' : 'text-up-red' }}">{{ $row['status_label'] }}</span>
                        </div>
                        <p class="text-ink-300 leading-snug">{{ $row['ringkasan'] }}</p>
                        <p class="text-ink-400">Diterima {{ $row['waktu_relatif'] }} ({{ $row['created_at'] }}) · diproses {{ $row['processed_at'] }}</p>
                        <p class="text-ink-400">Server: <strong class="text-ink-200">{{ $row['dari_server'] }}</strong> → <strong class="text-ink-200">{{ $row['ke_server'] }}</strong> · Cabang: <strong class="text-ink-200">{{ $row['cabang_label'] }}</strong></p>
                        @if($row['error'] !== '')
                            <p class="text-up-red break-words">Kesalahan: {{ $row['error'] }}</p>
                            @if($row['error_saran'] !== '')
                                <p class="text-amber-300">Saran: {{ $row['error_saran'] }}</p>
                            @endif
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
                    @if(! empty($detail['ringkasan']))
                        <div class="p-3 rounded-xl bg-up-primary/10 border border-up-primary/20">
                            <p class="text-[10px] uppercase tracking-wider text-ink-400 mb-1">Penjelasan singkat</p>
                            <p class="text-xs text-ink-100 leading-relaxed">{{ $detail['ringkasan'] }}</p>
                        </div>
                    @endif
                    <dl class="grid grid-cols-1 sm:grid-cols-2 gap-x-4 gap-y-2">
                        @foreach($detail['rows'] as [$label, $value])
                            <div class="min-w-0">
                                <dt class="text-[10px] uppercase tracking-wider text-ink-400">{{ $label }}</dt>
                                <dd class="text-[11px] text-ink-700 dark:text-ink-200 break-words">{{ $value !== '' ? $value : '-' }}</dd>
                            </div>
                        @endforeach
                    </dl>
                    <details class="group">
                        <summary class="text-[10px] uppercase tracking-wider text-ink-400 mb-1 cursor-pointer hover:text-white select-none">Data teknis (payload) — klik untuk buka</summary>
                        <pre class="mt-2 p-3 rounded-xl bg-ink-50 dark:bg-white/[0.03] border border-black/5 dark:border-white/10 text-[10px] leading-relaxed text-ink-700 dark:text-ink-200 overflow-x-auto whitespace-pre-wrap break-words font-mono">{{ $detail['payload'] }}</pre>
                    </details>
                </div>
            </div>
        </div>
    @endif
</div>
