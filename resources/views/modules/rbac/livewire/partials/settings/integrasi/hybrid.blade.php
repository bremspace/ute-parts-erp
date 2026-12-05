<!-- Asymmetric Hybrid Sync Card -->
<x-ui.card class="p-5 space-y-4">
    <div>
        <h3 class="text-sm font-bold text-up-text">Asymmetric Hybrid Sync (Lokal &lt;-&gt; Cloud VPS)</h3>
        <p class="text-xs text-up-text-secondary mt-0.5">Sinkronisasi offline-first otomatis antara Server Toko Fisik dan Toko Online VPS.</p>
    </div>

    <div class="p-3.5 rounded-2xl bg-up-bg-muted border border-up-border space-y-3 text-xs">
        <div class="flex flex-wrap items-center gap-2">
            <x-ui.badge :variant="config('sync.enabled') ? 'success' : 'neutral'">
                {{ config('sync.enabled') ? 'Sync AKTIF' : 'Sync NONAKTIF' }}
            </x-ui.badge>
            <x-ui.badge :variant="($syncStatus['connected'] ?? false) ? 'success' : 'danger'">
                {{ ($syncStatus['connected'] ?? false) ? 'TERSAMBUNG' : 'TERPUTUS' }}
            </x-ui.badge>
            <x-ui.badge variant="info" class="font-mono">{{ config('sync.node_role') }}</x-ui.badge>
            <span class="text-up-text-muted font-mono">NODE: {{ config('sync.node_id') }}</span>
            <span class="text-up-text-muted truncate max-w-xs">Remote: {{ config('sync.remote_url') ?: '-' }}</span>
            <x-ui.button type="button" variant="ghost" size="sm" wire:click="refreshSyncStatus" wire:loading.attr="disabled" class="ml-auto min-h-[36px] active:scale-[0.97]">
                <span wire:loading.remove wire:target="refreshSyncStatus">Cek Ulang</span>
                <span wire:loading wire:target="refreshSyncStatus">Mengecek...</span>
            </x-ui.button>
        </div>

        <div class="text-up-text-secondary">
            Status: <span class="font-semibold text-up-text">{{ $syncStatus['message'] ?? '-' }}</span>
            <span class="text-up-text-muted">&middot; dicek {{ $syncStatus['checked_at'] ?? '-' }}</span>
        </div>

        <div class="grid grid-cols-2 md:grid-cols-4 gap-2">
            <div class="px-3 py-2 rounded-xl bg-up-bg-surface border border-up-border-subtle">
                <div class="text-[11px] text-up-text-muted">Outbox pending</div>
                <div class="font-mono font-bold text-up-text tabular-nums mt-0.5">{{ $syncStatus['local_pending'] ?? 0 }}</div>
            </div>
            <div class="px-3 py-2 rounded-xl bg-up-bg-surface border border-up-border-subtle">
                <div class="text-[11px] text-up-text-muted">Outbox gagal</div>
                <div class="font-mono font-bold tabular-nums mt-0.5 {{ ($syncStatus['local_failed'] ?? 0) > 0 ? 'text-up-red' : 'text-up-text' }}">{{ $syncStatus['local_failed'] ?? 0 }}</div>
            </div>
            <div class="px-3 py-2 rounded-xl bg-up-bg-surface border border-up-border-subtle">
                <div class="text-[11px] text-up-text-muted">Event tersinkron</div>
                <div class="font-mono font-bold text-up-mint tabular-nums mt-0.5">{{ $syncStatus['local_synced'] ?? 0 }}</div>
            </div>
            <div class="px-3 py-2 rounded-xl bg-up-bg-surface border border-up-border-subtle">
                <div class="text-[11px] text-up-text-muted">Sinkron terakhir</div>
                <div class="font-mono font-bold text-up-text tabular-nums mt-0.5">{{ $syncStatus['last_synced_at'] ?? '-' }}</div>
            </div>
        </div>

        @if(!empty($syncStatus['remote']))
            <div class="pt-2 border-t border-up-border-subtle text-up-text-muted">
                Remote: role <span class="font-mono text-up-text">{{ $syncStatus['remote']['node_role'] ?? '-' }}</span>,
                pending <span class="font-mono text-up-text tabular-nums">{{ $syncStatus['remote']['pending_count'] ?? 0 }}</span>,
                server time <span class="font-mono text-up-text tabular-nums">{{ $syncStatus['remote']['server_time'] ?? '-' }}</span>
            </div>
        @endif
    </div>

    <div class="space-y-4">
        <div class="p-3.5 rounded-xl bg-up-bg-muted border border-up-border space-y-2">
            <div>
                <p class="text-xs font-bold text-up-text">Tabel Master Dua Arah</p>
                <p class="text-[11px] text-up-text-secondary mt-0.5">Centang tabel yang boleh diubah di cabang/client lalu didorong ke cloud. Tidak dicentang = hanya cloud yang mengubah (client menarik saja).</p>
            </div>
            <div class="grid grid-cols-2 md:grid-cols-3 gap-x-4 gap-y-1.5 max-h-52 overflow-y-auto pr-1">
                @foreach($syncMasterTables as $table => $label)
                    <label class="flex items-center gap-2 min-h-[32px] text-[11px] text-up-text-secondary cursor-pointer">
                        <input type="checkbox" value="{{ $table }}" wire:model.live="integrasiForm.sync_bidirectional_tables" class="rounded border-up-border text-up-primary focus:ring-0">
                        <span class="truncate font-mono">{{ $label }}</span>
                        <span class="text-[10px] text-up-text-muted truncate">/ {{ $table }}</span>
                    </label>
                @endforeach
            </div>
            <p class="text-[10px] text-up-text-muted">Konflik dijaga oleh timestamp LWW ketat dan antrean keluar yang masih tertunda.</p>
        </div>

        <div class="flex items-center justify-between p-3 rounded-xl bg-slate-50 dark:bg-slate-800/40 border border-slate-200 dark:border-slate-700/60">
            <div>
                <p class="text-xs font-bold text-slate-900 dark:text-white">Status Sinkronisasi Hibrida</p>
                <p class="text-xs text-slate-500 dark:text-slate-400">Aktifkan background sync via queue dan event observer</p>
            </div>
            <label class="relative inline-flex items-center cursor-pointer">
                <input type="checkbox" wire:model="integrasiForm.sync_enabled" class="sr-only peer">
                <div class="w-11 h-6 bg-slate-300 dark:bg-slate-700 peer-focus:outline-none rounded-full peer peer-checked:after:translate-x-full peer-checked:after:border-white after:content-[''] after:absolute after:top-[2px] after:left-[2px] after:bg-white after:rounded-full after:h-5 after:w-5 after:transition-transform peer-checked:bg-emerald-500"></div>
            </label>
        </div>

        <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
            <div>
                <label class="block text-xs font-semibold text-slate-700 dark:text-slate-300 mb-1.5">Peran Node Mesin Ini (Node Role) *</label>
                <select wire:model="integrasiForm.sync_node_role" class="ui-input w-full text-xs font-medium">
                    <option value="primary_store">Toko Lokal (Primary Store - POS, Servis, WMS)</option>
                    <option value="cloud_storefront">VPS Publik (Cloud Storefront - Marketplace &amp; PG)</option>
                </select>
                <p class="text-xs text-slate-500 dark:text-slate-400 mt-1">Gunakan 'primary_store' untuk komputer kasir toko, 'cloud_storefront' untuk server web publik.</p>
            </div>
            <div>
                <label class="block text-xs font-semibold text-slate-700 dark:text-slate-300 mb-1.5">Node ID Identifier *</label>
                <input type="text" wire:model="integrasiForm.sync_node_id" class="ui-input w-full text-xs font-medium font-mono" placeholder="STORE-01" />
            </div>
        </div>

        <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
            <div>
                <label class="block text-xs font-semibold text-slate-700 dark:text-slate-300 mb-1.5">Remote Node Base URL</label>
                <input type="url" wire:model="integrasiForm.sync_remote_url" class="ui-input w-full text-xs font-medium font-mono" placeholder="https://uteparts.id" />
                <p class="text-xs text-slate-500 dark:text-slate-400 mt-1">Alamat server cloud VPS tujuan pengiriman outbox.</p>
            </div>
            <div>
                <div class="flex items-center justify-between gap-2 mb-1.5">
                    <label class="block text-xs font-semibold text-slate-700 dark:text-slate-300">Shared Secret Key (HMAC-SHA256) *</label>
                    @if($syncSecretConfigured)
                        <x-ui.badge variant="success">Tersimpan Terenkripsi</x-ui.badge>
                    @endif
                </div>
                <div class="relative"
                     x-data
                     @sync-secret-generated.window="
                        if (navigator.clipboard && window.isSecureContext && $event.detail && $event.detail.secret) {
                            navigator.clipboard.writeText($event.detail.secret).catch(() => {});
                        }
                     ">
                    <input @if($syncSecretRevealed) type="text" @else type="password" @endif
                           wire:model="integrasiForm.sync_api_secret"
                           autocomplete="new-password"
                           class="ui-input w-full pr-24 text-xs font-medium font-mono"
                           placeholder="{{ $syncSecretConfigured ? 'Kosongkan jika tidak ingin mengganti secret tersimpan' : 'Masukkan atau klik Generate kunci rahasia' }}" />
                    <button type="button"
                            wire:click="generateSyncSecret"
                            wire:loading.attr="disabled"
                            class="absolute right-1.5 top-1/2 -translate-y-1/2 px-2.5 py-1.5 rounded-lg bg-up-primary/15 text-up-primary text-xs font-bold hover:bg-up-primary/25 transition-colors cursor-pointer disabled:opacity-50">
                        <span wire:loading.remove wire:target="generateSyncSecret">Generate</span>
                        <span wire:loading wire:target="generateSyncSecret">...</span>
                    </button>
                </div>

                @if($syncSecretConfigured && !$syncSecretRevealed)
                    <div class="mt-2 flex flex-col sm:flex-row gap-2">
                        <input type="password" wire:model="syncRevealPassword" autocomplete="current-password" placeholder="Password akun untuk melihat secret" class="ui-input flex-1 text-xs" />
                        <x-ui.button type="button" variant="secondary" size="sm" wire:click="revealSyncSecret" wire:loading.attr="disabled">
                            <span wire:loading.remove wire:target="revealSyncSecret">Lihat Secret</span>
                            <span wire:loading wire:target="revealSyncSecret">...</span>
                        </x-ui.button>
                    </div>
                    @error('syncRevealPassword') <p class="mt-1 text-xs text-rose-500">{{ $message }}</p> @enderror
                @elseif($syncSecretRevealed)
                    <x-ui.button type="button" variant="secondary" size="sm" wire:click="hideSyncSecret" class="mt-2">Sembunyikan Secret</x-ui.button>
                @endif

                <p class="text-xs text-slate-500 dark:text-slate-400 mt-1">Wajib sama persis antara server lokal dan cloud VPS. Disimpan terenkripsi di database.</p>
            </div>
        </div>

        <div class="p-3 rounded-xl bg-slate-50 dark:bg-slate-800/40 border border-slate-200 dark:border-slate-700/60 space-y-2">
            <div class="flex items-center justify-between">
                <p class="text-xs font-bold text-slate-900 dark:text-white">Status Sinkronisasi</p>
                <x-ui.button type="button" variant="secondary" size="sm" wire:click="testSyncConnection" wire:loading.attr="disabled">
                    <span wire:loading.remove wire:target="testSyncConnection">Cek Status Sync</span>
                    <span wire:loading wire:target="testSyncConnection">Mengecek...</span>
                </x-ui.button>
            </div>
            @if($syncStatusMessage)
                <p class="text-xs {{ $syncTestStatus === 'success' ? 'text-emerald-600 dark:text-emerald-400' : 'text-rose-500' }}">{{ $syncStatusMessage }}</p>
            @endif
            @if(!empty($syncStatusData))
                <div class="grid grid-cols-2 gap-2 text-xs text-slate-500 dark:text-slate-400">
                    <div>Lokal: {{ $syncStatusData['local_enabled'] ? 'AKTIF' : 'NONAKTIF' }} ({{ $syncStatusData['local_role'] }})</div>
                    <div>Node: {{ $syncStatusData['local_node'] }}</div>
                    <div>Outbox pending: {{ $syncStatusData['outbox_pending'] }}</div>
                    <div>Outbox failed: {{ $syncStatusData['outbox_failed'] }}</div>
                    <div>Outbox synced: {{ $syncStatusData['outbox_synced'] }}</div>
                    <div>Cloud: {{ $syncStatusData['cloud_connected'] ? 'TERHUBUNG' : 'TIDAK TERHUBUNG' }}</div>
                    <div>Cloud node: {{ $syncStatusData['cloud_node'] }} ({{ $syncStatusData['cloud_role'] }})</div>
                    <div>Cloud pending: {{ $syncStatusData['cloud_pending'] ?? '-' }}</div>
                </div>
                <p class="text-xs text-slate-500 dark:text-slate-400">Cloud message: {{ $syncStatusData['cloud_message'] }}</p>
            @endif
        </div>

        <div class="pt-3 border-t border-slate-200 dark:border-slate-800 space-y-3">
            <div class="flex items-center justify-between">
                <div>
                    <p class="text-xs font-bold text-slate-900 dark:text-white">Host Gambar Produk (img.uteparts.id)</p>
                    <p class="text-xs text-slate-500 dark:text-slate-400">Foto disimpan di server gambar, bukan di aplikasi. Nama file mengikuti SKU.</p>
                </div>
                <label class="relative inline-flex items-center cursor-pointer">
                    <input type="checkbox" wire:model="integrasiForm.image_host_enabled" class="sr-only peer">
                    <div class="w-11 h-6 bg-slate-300 dark:bg-slate-700 rounded-full peer peer-checked:after:translate-x-full after:content-[''] after:absolute after:top-[2px] after:left-[2px] after:bg-white after:rounded-full after:h-5 after:w-5 after:transition-transform peer-checked:bg-emerald-500"></div>
                </label>
            </div>

            <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                <div>
                    <label class="block text-xs font-semibold text-slate-700 dark:text-slate-300 mb-1.5">Base URL Host Gambar</label>
                    <input type="url" wire:model="integrasiForm.image_host_url" class="ui-input w-full text-xs font-medium font-mono" placeholder="https://img.uteparts.id" />
                </div>
                <div>
                    <div class="flex items-center justify-between gap-2 mb-1.5">
                        <label class="block text-xs font-semibold text-slate-700 dark:text-slate-300">Token Mesin</label>
                        @if($imageHostTokenConfigured)
                            <x-ui.badge variant="success">Tersimpan</x-ui.badge>
                        @endif
                    </div>
                    <input type="password" wire:model="integrasiForm.image_host_token" class="ui-input w-full text-xs font-medium font-mono" placeholder="••••••••" autocomplete="new-password" />
                    <p class="text-xs text-slate-500 dark:text-slate-400 mt-1">Kosongkan untuk mempertahankan token lama.</p>
                </div>
            </div>

            <div class="grid grid-cols-1 md:grid-cols-2 gap-4 items-end">
                <div>
                    <label class="block text-xs font-semibold text-slate-700 dark:text-slate-300 mb-1.5">Jeda Scanner (menit)</label>
                    <input type="number" min="1" max="1440" wire:model="integrasiForm.image_scan_interval_minutes" class="ui-input w-full text-xs font-medium font-mono" />
                    <p class="text-xs text-slate-500 dark:text-slate-400 mt-1">Default 20 menit. File manual masuk DB setelah scanner jalan.</p>
                </div>
                <x-ui.button type="button" variant="secondary" size="sm" wire:click="syncImageHostNow" wire:loading.attr="disabled" class="justify-center">
                    <span wire:loading.remove wire:target="syncImageHostNow">Sync Sekarang</span>
                    <span wire:loading wire:target="syncImageHostNow">Memindai...</span>
                </x-ui.button>
            </div>

            <div class="grid grid-cols-1 md:grid-cols-2 gap-4 items-end pt-2 border-t border-slate-200 dark:border-slate-800">
                <div>
                    <label class="block text-xs font-semibold text-slate-700 dark:text-slate-300 mb-1.5">Lihat Token (verifikasi password)</label>
                    <div class="flex gap-2">
                        <input type="password" wire:model="imageTokenVerifyPassword" placeholder="Password akun Anda" class="ui-input flex-1 text-xs font-mono" />
                        <x-ui.button type="button" variant="secondary" size="sm" wire:click="revealImageHostToken($imageTokenVerifyPassword)">Lihat</x-ui.button>
                    </div>
                    @if($imageTokenCheckMessage)
                        <p class="text-xs mt-1 {{ $imageTokenRevealed ? 'text-emerald-600 dark:text-emerald-400' : 'text-rose-500' }}">{{ $imageTokenCheckMessage }}</p>
                    @endif
                    @if($imageTokenRevealed && $imageTokenPlain)
                        <code class="block mt-1 text-xs break-all bg-slate-900 text-slate-200 p-2 rounded">{{ $imageTokenPlain }}</code>
                    @endif
                </div>
                <div>
                    <label class="block text-xs font-semibold text-slate-700 dark:text-slate-300 mb-1.5">Backfill foto lama ke host</label>
                    <x-ui.button type="button" variant="secondary" size="sm" wire:click="backfillImageHost" wire:loading.attr="disabled" class="w-full justify-center">
                        <span wire:loading.remove wire:target="backfillImageHost">Backfill Ke Host</span>
                        <span wire:loading wire:target="backfillImageHost">Mengupload...</span>
                    </x-ui.button>
                    <p class="text-xs text-slate-500 dark:text-slate-400 mt-1">Untuk server img yang sedang down: upload lokal dulu, lalu tombol ini saat host sudah aktif.</p>
                </div>
            </div>
        </div>
    </div>
</x-ui.card>
