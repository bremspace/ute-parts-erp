@php $waShowAll = ($isub === ''); @endphp

<x-ui.card class="p-4 space-y-3">
    <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3">
        <div class="min-w-0">
            <h2 class="text-sm sm:text-base font-bold text-slate-900 dark:text-white">WhatsApp Gateway</h2>
            <p class="text-xs text-slate-500 dark:text-slate-400 mt-0.5">Urutan kerja: pilih server aktif &rarr; atur isi pesan &rarr; pantau &amp; kirim ulang yang gagal.</p>
        </div>
        <div class="flex flex-wrap gap-1.5 text-xs font-bold shrink-0">
            <x-ui.badge variant="neutral">{{ $waRingkasan['server'] }} server</x-ui.badge>
            <x-ui.badge variant="success">{{ $waRingkasan['aktif'] }} aktif</x-ui.badge>
            <x-ui.badge variant="info">{{ $waRingkasan['sehat'] }} sehat</x-ui.badge>
            @if($waRingkasan['gagal'] > 0)
                <x-ui.badge variant="danger">{{ $waRingkasan['gagal'] }} gagal</x-ui.badge>
            @endif
        </div>
    </div>
    @if(!$waShowAll)
        <div class="flex flex-wrap gap-2" role="tablist" aria-label="Bagian pengaturan WhatsApp">
            @foreach([
                'server' => ['1. Server & Uji Kirim', 'Centang server aktif, cek koneksi, kirim WA uji'],
                'template' => ['2. Template Pesan', 'Nyalakan/matikan & edit isi pesan otomatis'],
                'log' => ['3. Log & Kirim Ulang', 'Lihat yang gagal, nama & nomor penerima, resend'],
            ] as $tabKey => $tabInfo)
                <button type="button" wire:click="setWaTab('{{ $tabKey }}')" role="tab"
                        aria-selected="{{ $waTab === $tabKey ? 'true' : 'false' }}"
                        class="px-3 py-2 rounded-xl border text-left cursor-pointer transition-colors min-h-[44px] {{ $waTab === $tabKey ? 'bg-up-primary/15 border-up-primary/40' : 'bg-slate-50 dark:bg-slate-800/40 border-slate-200 dark:border-slate-700/60 hover:border-slate-300 dark:hover:border-slate-600' }}">
                    <span class="block text-xs font-bold {{ $waTab === $tabKey ? 'text-up-primary' : 'text-slate-900 dark:text-white' }}">{{ $tabInfo[0] }}</span>
                    <span class="block text-xs text-slate-500 dark:text-slate-400 mt-0.5">{{ $tabInfo[1] }}</span>
                </button>
            @endforeach
        </div>
    @else
        <p class="text-xs text-slate-500 dark:text-slate-400">Tampilan Semua Integrasi — ketiga bagian (Server, Template, Log) ditampilkan berurutan. Buka <code class="font-mono text-up-primary">sub=wa</code> untuk tampilan bertab yang lebih ringkas.</p>
    @endif
</x-ui.card>

@if($waShowAll || $waTab === 'server')
    <!-- Nomor uji -->
    <div class="p-4 rounded-2xl bg-amber-500/5 border border-amber-500/25">
        <p class="text-xs font-bold text-slate-900 dark:text-white mb-2">Nomor untuk Uji Kirim</p>
        <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
            <div>
                <label class="block text-xs font-semibold text-slate-700 dark:text-slate-300 mb-1">Nama penerima (opsional)</label>
                <input type="text" wire:model="integrasiForm.wa_test_name" placeholder="Mis. Pak Budi / Kasir Toko" class="ui-input w-full text-xs" />
                <p class="text-xs text-slate-500 dark:text-slate-400 mt-1">Nama ini muncul di pesan uji &amp; log.</p>
            </div>
            <div>
                <label class="block text-xs font-semibold text-slate-700 dark:text-slate-300 mb-1">Nomor WhatsApp tujuan uji *</label>
                <input type="text" wire:model="integrasiForm.wa_test_number" placeholder="08xxxxxxxxxx atau 628xxxxxxxxxx" class="ui-input w-full text-xs font-mono" />
                <p class="text-xs text-slate-500 dark:text-slate-400 mt-1">Dipakai tombol <strong class="text-slate-900 dark:text-white">Uji Kirim</strong> pada tiap server di bawah.</p>
            </div>
        </div>
    </div>

    <!-- Multi Gateway WhatsApp -->
    <x-ui.card class="p-5 space-y-4">
        <div>
            <h3 class="text-sm font-bold text-slate-900 dark:text-white">Multi Gateway WhatsApp (Multi VPS)</h3>
            <p class="text-xs text-slate-500 dark:text-slate-400 mt-0.5">Beberapa server OpenWA di VPS berbeda, masing-masing bisa punya banyak sesi. Pilih mana yang dipakai.</p>
        </div>

        <div class="space-y-3">
            <div>
                <p class="text-xs font-semibold text-slate-700 dark:text-slate-300 mb-1.5">Aturan Pemilihan Target</p>
                <div class="flex flex-wrap gap-2">
                    @foreach([
                        'primary' => 'Primary (urutan pertama sehat)',
                        'round_robin' => 'Round-robin (giliran per pesan)',
                        'failover' => 'Failover (coba semua sampai sukses)',
                    ] as $modeKey => $modeLabel)
                        <label class="px-3 py-1.5 rounded-xl border text-xs font-bold cursor-pointer transition-colors {{ $waMode === $modeKey ? 'bg-up-primary/15 border-up-primary/40 text-up-primary' : 'bg-slate-50 dark:bg-slate-800/40 border-slate-200 dark:border-slate-700 text-slate-600 dark:text-slate-300' }}">
                            <input type="radio" wire:model.live="waMode" value="{{ $modeKey }}" class="sr-only" />
                            {{ $modeLabel }}
                        </label>
                    @endforeach
                </div>
            </div>

            @forelse($waServers as $i => $server)
                @php
                    $serverAktif = (bool) ($server['enabled'] ?? false);
                    $serverSehat = isset($waServerStatus[$server['id'] ?? '']) ? (bool) ($waServerStatus[$server['id']]['ok'] ?? false) : null;
                @endphp
                <div class="p-3 rounded-xl border space-y-3 {{ $serverAktif ? 'bg-emerald-500/5 border-emerald-500/25' : 'bg-slate-50 dark:bg-slate-800/40 border-slate-200 dark:border-slate-700/60' }}">
                    <div class="flex flex-col sm:flex-row sm:items-center gap-2 justify-between">
                        <div class="flex items-center gap-2.5 min-w-0 flex-1">
                            <button type="button" wire:click="toggleWaServer({{ $i }})" role="switch" aria-checked="{{ $serverAktif ? 'true' : 'false' }}" title="Klik untuk menyalakan / mematikan server ini" class="inline-flex items-center gap-2 cursor-pointer shrink-0">
                                <span class="w-5 h-5 rounded-md border-2 flex items-center justify-center text-xs font-black {{ $serverAktif ? 'bg-emerald-500 border-emerald-500 text-white' : 'bg-white dark:bg-slate-900 border-slate-300 dark:border-slate-600 text-transparent' }}">
                                    <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="3" d="M5 13l4 4L19 7"/></svg>
                                </span>
                                <span class="text-xs font-bold {{ $serverAktif ? 'text-emerald-600 dark:text-emerald-400' : 'text-slate-500 dark:text-slate-400' }}">{{ $serverAktif ? 'AKTIF' : 'NONAKTIF' }}</span>
                            </button>
                            <input type="text" wire:model="waServers.{{ $i }}.label" placeholder="Nama server (mis. VPS Jakarta)" class="ui-input flex-1 min-w-0 text-xs font-bold" />
                            @if($serverSehat !== null)
                                <x-ui.badge :variant="$serverSehat ? 'success' : 'danger'" class="shrink-0">{{ $serverSehat ? 'SEHAT' : 'GAGAL' }}</x-ui.badge>
                            @else
                                <x-ui.badge variant="neutral" class="shrink-0">BELUM DICEK</x-ui.badge>
                            @endif
                        </div>
                        <div class="flex flex-wrap gap-1.5">
                            <x-ui.button type="button" variant="secondary" size="sm" wire:click="ujiWaServer({{ $i }})" wire:loading.attr="disabled">Uji Kirim</x-ui.button>
                            <x-ui.button type="button" variant="ghost" size="sm" wire:click="cekWaServer({{ $i }})">Cek Koneksi</x-ui.button>
                            <x-ui.button type="button" variant="ghost" size="sm" wire:click="muatSesiWaServer({{ $i }})" wire:loading.attr="disabled">Muat Sesi</x-ui.button>
                            <x-ui.button type="button" variant="primary" size="sm" wire:click="simpanWaServer({{ $i }})" wire:loading.attr="disabled">Simpan</x-ui.button>
                            <x-ui.button type="button" variant="danger" size="sm" wire:click="hapusWaServer({{ $i }})" wire:confirm="Hapus server ini dari daftar?">Hapus</x-ui.button>
                        </div>
                    </div>
                    <p class="text-xs text-slate-500 dark:text-slate-400">Tombol <strong class="text-amber-600 dark:text-amber-400">Uji Kirim</strong> mengirim ke nomor pada kartu <strong class="text-slate-900 dark:text-white">Nomor untuk Uji Kirim</strong> di atas. Centang sesi yang dipakai sebelum uji.</p>

                    <div class="grid grid-cols-1 md:grid-cols-3 gap-2">
                        <div class="md:col-span-2">
                            <label class="block text-xs font-semibold text-slate-600 dark:text-slate-400 mb-1">API Base URL OpenWA</label>
                            <input type="url" wire:model="waServers.{{ $i }}.url" class="ui-input w-full text-xs font-mono" placeholder="http://10.0.0.5:2785/api" />
                            @error('waServerUrl.'.$i) <p class="mt-1 text-xs text-rose-500">{{ $message }}</p> @enderror
                        </div>
                        <div>
                            <label class="block text-xs font-semibold text-slate-600 dark:text-slate-400 mb-1">Prioritas</label>
                            <input type="number" min="1" wire:model="waServers.{{ $i }}.priority" class="ui-input w-full text-xs" />
                        </div>
                    </div>

                    <div>
                        <div class="flex items-center justify-between gap-2 mb-1">
                            <label class="block text-xs font-semibold text-slate-600 dark:text-slate-400">API Key Operator (per VPS)</label>
                            @if(($server['token_tersimpan'] ?? false) && $waServerRevealIndex !== $i)
                                <x-ui.badge variant="success">Tersimpan Terenkripsi</x-ui.badge>
                            @endif
                        </div>
                        <input @if($waServerRevealIndex === $i) type="text" @else type="password" @endif
                               wire:model="waServers.{{ $i }}.token"
                               autocomplete="new-password"
                               class="ui-input w-full text-xs font-mono"
                               placeholder="{{ ($server['token_tersimpan'] ?? false) ? 'Kosongkan jika tidak mengganti' : 'API key operator server ini' }}" />
                        @error('waServerToken.'.$i) <p class="mt-1 text-xs text-rose-500">{{ $message }}</p> @enderror
                        @if(($server['token_tersimpan'] ?? false) && $waServerRevealIndex !== $i)
                            <div class="mt-1.5 flex flex-col sm:flex-row gap-2">
                                <input type="password" wire:model="waServerRevealPassword" placeholder="Password akun untuk melihat API key" class="ui-input flex-1 text-xs" />
                                <x-ui.button type="button" variant="secondary" size="sm" wire:click="revealWaServerKey({{ $i }})">Lihat Key</x-ui.button>
                            </div>
                            @error('waServerRevealPassword') <p class="mt-1 text-xs text-rose-500">{{ $message }}</p> @enderror
                        @elseif($waServerRevealIndex === $i)
                            <x-ui.button type="button" variant="secondary" size="sm" wire:click="hideWaServerKey" class="mt-1.5">Sembunyikan Key</x-ui.button>
                        @endif
                    </div>

                    @if(!empty($server['sessions']))
                        <div class="space-y-1">
                            <p class="text-xs font-bold text-slate-500 dark:text-slate-400 uppercase tracking-wider">Sesi dipakai</p>
                            @foreach($server['sessions'] as $j => $session)
                                <div class="flex items-center gap-2 p-2 rounded-lg bg-white dark:bg-slate-900/60 border border-slate-200 dark:border-slate-700/60 text-xs">
                                    <input type="checkbox" wire:model="waServers.{{ $i }}.sessions.{{ $j }}.enabled" class="accent-up-primary" />
                                    <span class="font-mono text-slate-800 dark:text-slate-200 truncate">{{ $session['id'] }}</span>
                                    <span class="text-slate-500 dark:text-slate-400 truncate">{{ $session['label'] ?? '' }}</span>
                                    @if(!empty($session['phone'])) <span class="text-slate-500 dark:text-slate-400">+{{ $session['phone'] }}</span> @endif
                                    @if(!empty($session['status']))
                                        <x-ui.badge :variant="\App\Modules\Notifikasi\Services\OpenWaManagerService::isReadyStatus($session['status'] ?? null) ? 'success' : 'warning'" class="ml-auto">
                                            {{ strtoupper($session['status']) }}
                                        </x-ui.badge>
                                    @endif
                                    <input type="number" min="1" wire:model="waServers.{{ $i }}.sessions.{{ $j }}.priority" class="ui-input w-16 text-xs" title="Prioritas" />
                                </div>
                            @endforeach
                        </div>
                    @else
                        <p class="text-xs text-slate-500 dark:text-slate-400">Belum ada sesi. Klik <span class="font-bold">Muat Sesi</span> untuk mendeteksi sesi di VPS ini.</p>
                    @endif
                </div>
            @empty
                <p class="text-xs text-slate-500 dark:text-slate-400">Belum ada server gateway. Tambahkan server OpenWA (boleh dari VPS berbeda).</p>
            @endforelse

            <x-ui.button type="button" variant="secondary" size="sm" wire:click="tambahWaServer">+ Tambah Server</x-ui.button>

            @if($waGatewayMessage !== '')
                <div class="p-2.5 rounded-lg bg-slate-100 dark:bg-slate-800 border border-slate-200 dark:border-slate-700 text-xs text-slate-700 dark:text-slate-200">{{ $waGatewayMessage }}</div>
            @endif

            <p class="text-xs text-slate-500 dark:text-slate-400">Klik <span class="font-bold">Simpan</span> pada tiap kartu — cukup itu, tidak perlu menekan Simpan Pengaturan global. Token disimpan terenkripsi dan langsung dipakai pengiriman.</p>
        </div>
    </x-ui.card>

    @if(!$waShowAll)
        <button type="button" wire:click="toggleWaAdvanced" class="w-full flex items-center justify-between gap-3 px-4 py-3 rounded-2xl border border-slate-200 dark:border-slate-800 bg-slate-50 dark:bg-slate-800/40 hover:bg-slate-100 dark:hover:bg-slate-800 cursor-pointer transition-colors text-left">
            <span>
                <span class="block text-xs font-bold text-slate-900 dark:text-white">Setup lanjutan (jarang diubah)</span>
                <span class="block text-xs text-slate-500 dark:text-slate-400 mt-0.5">Kredensial gateway lama (Fonnte/Wablas), Setup Otomatis OpenWA, QR / kode pairing, dan uji gateway lama.</span>
            </span>
            <x-ui.badge variant="info" class="shrink-0">{{ $waAdvancedOpen ? 'Tutup' : 'Buka' }}</x-ui.badge>
        </button>
    @endif

    @if($waShowAll || $waAdvancedOpen)
        <x-ui.card class="p-5 space-y-4">
            <div>
                <h3 class="text-sm font-bold text-slate-900 dark:text-white">WhatsApp Gateway &amp; Notifikasi Otomatis</h3>
                <p class="text-xs text-slate-500 dark:text-slate-400 mt-0.5">Koneksi gateway pesan keluar via WhatsApp (Fonnte, Wablas, OpenWA self-hosted, atau Custom).</p>
            </div>

            <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                <div>
                    <label class="block text-xs font-semibold text-slate-700 dark:text-slate-300 mb-1.5">Provider Gateway *</label>
                    <select wire:model.live="integrasiForm.wa_provider" class="ui-input w-full text-xs font-medium">
                        <option value="fonnte">Fonnte (Rekomendasi)</option>
                        <option value="wablas">Wablas</option>
                        <option value="openwa">OpenWA (Self-Hosted Gateway)</option>
                        <option value="custom">Custom Webhook / HTTP Gateway</option>
                    </select>
                </div>
                <div>
                    <label class="block text-xs font-semibold text-slate-700 dark:text-slate-300 mb-1.5">API Endpoint URL *</label>
                    <input type="url"
                           wire:model="integrasiForm.wa_url"
                           class="ui-input w-full text-xs font-medium font-mono"
                           placeholder="{{ ($integrasiForm['wa_provider'] ?? '') === 'openwa' ? 'http://127.0.0.1:2785/api' : 'https://api.fonnte.com/send' }}" />
                    @error('integrasiForm.wa_url') <p class="text-rose-500 text-xs mt-1">{{ $message }}</p> @enderror
                </div>
            </div>

            <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                <div>
                    <div class="flex items-center justify-between gap-2 mb-1.5">
                        <label class="block text-xs font-semibold text-slate-700 dark:text-slate-300">
                            {{ ($integrasiForm['wa_provider'] ?? '') === 'openwa' ? 'Operator API Key *' : 'Token / API Key *' }}
                        </label>
                        @if($waTokenConfigured)
                            <x-ui.badge variant="success">Tersimpan Terenkripsi</x-ui.badge>
                        @endif
                    </div>
                    <input @if($waTokenRevealed) type="text" @else type="password" @endif
                           wire:model="integrasiForm.wa_token"
                           autocomplete="new-password"
                           class="ui-input w-full text-xs font-medium font-mono"
                           placeholder="{{ $waTokenConfigured ? 'Kosongkan jika tidak ingin mengganti token tersimpan' : (($integrasiForm['wa_provider'] ?? '') === 'openwa' ? 'Kosongkan dulu — terisi otomatis saat Setup Otomatis di bawah' : 'Masukkan token / API key gateway WA') }}" />
                    @if($waTokenConfigured && !$waTokenRevealed)
                        <div class="mt-2 flex flex-col sm:flex-row gap-2">
                            <input type="password" wire:model="waRevealPassword" autocomplete="current-password" placeholder="Password akun untuk melihat API key" class="ui-input flex-1 text-xs" />
                            <x-ui.button type="button" variant="secondary" size="sm" wire:click="revealWaToken" wire:loading.attr="disabled">
                                <span wire:loading.remove wire:target="revealWaToken">Lihat API Key</span>
                                <span wire:loading wire:target="revealWaToken">...</span>
                            </x-ui.button>
                        </div>
                        @error('waRevealPassword') <p class="mt-1 text-xs text-rose-500">{{ $message }}</p> @enderror
                    @elseif($waTokenRevealed)
                        <x-ui.button type="button" variant="secondary" size="sm" wire:click="hideWaToken" class="mt-2">Sembunyikan API Key</x-ui.button>
                    @endif
                    <p class="text-xs text-slate-500 dark:text-slate-400 mt-1">
                        {{ ($integrasiForm['wa_provider'] ?? '') === 'openwa'
                            ? 'Kosongkan saat pertama kali setup — tombol Setup Otomatis di bawah akan mencetak dan menyimpan Operator Key ini.'
                            : 'Dapatkan dari dashboard penyedia WA gateway Anda.' }}
                    </p>
                </div>
                @if(($integrasiForm['wa_provider'] ?? '') === 'openwa')
                    <div>
                        <label class="block text-xs font-semibold text-slate-700 dark:text-slate-300 mb-1.5">ID Sesi OpenWA (UUID) *</label>
                        <input type="text" wire:model="integrasiForm.wa_session" class="ui-input w-full text-xs font-medium font-mono" placeholder="Kosongkan dulu — terisi otomatis UUID saat Setup Otomatis" />
                        <p class="text-xs text-slate-500 dark:text-slate-400 mt-1">Berisi <span class="font-mono">UUID</span> sesi OpenWA. Biarkan kosong saat setup awal, nanti terisi otomatis oleh panel di bawah.</p>
                        @error('integrasiForm.wa_session') <p class="text-rose-500 text-xs mt-1">{{ $message }}</p> @enderror
                    </div>
                @else
                    <div>
                        <label class="block text-xs font-semibold text-slate-700 dark:text-slate-300 mb-1.5">Device ID (Opsional)</label>
                        <input type="text" wire:model="integrasiForm.wa_device_id" class="ui-input w-full text-xs font-medium font-mono" placeholder="Kosongkan bila single-device" />
                    </div>
                @endif
            </div>

            @if(($integrasiForm['wa_provider'] ?? '') === 'openwa')
                @php
                    $sessionStatusRaw = strtolower((string) ($openwaSessionStatus['status'] ?? ''));
                    $sessionIsReady = \App\Modules\Notifikasi\Services\OpenWaManagerService::isReadyStatus($sessionStatusRaw);
                    $sessionNeedPoll = !$sessionIsReady && ($openwaQrData !== '' || in_array($sessionStatusRaw, ['created', 'initializing', 'qr_ready', 'authenticating'], true));
                    $statusLabel = match ($sessionStatusRaw) {
                        'ready', 'connected', 'working' => ['Terhubung & Siap', 'success'],
                        'qr_ready' => ['Menunggu Scan QR', 'warning'],
                        'initializing', 'authenticating' => ['Menyambungkan Engine...', 'info'],
                        'created', 'disconnected', 'stopped' => ['Belum Aktif ('.$sessionStatusRaw.')', 'neutral'],
                        default => $sessionStatusRaw !== '' ? [$sessionStatusRaw, 'neutral'] : null,
                    };
                @endphp
                <div class="p-4 rounded-2xl bg-up-primary/5 border border-up-primary/20 space-y-4" @if($sessionNeedPoll) wire:poll.4s="refreshOpenWaSessionStatus" @endif>
                    <div class="flex flex-wrap items-center justify-between gap-2">
                        <div class="flex flex-wrap items-center gap-2">
                            <span class="text-xs font-bold text-slate-900 dark:text-white">Manajemen Gateway OpenWA</span>
                            <x-ui.badge :variant="$openwaHealth === 'online' ? 'success' : ($openwaHealth === 'offline' ? 'danger' : 'neutral')">
                                {{ $openwaHealth === 'online' ? 'Service Online' : ($openwaHealth === 'offline' ? 'Offline / Tak Terjangkau' : 'Belum Dicek') }}
                            </x-ui.badge>
                            @if($statusLabel)
                                <x-ui.badge :variant="$statusLabel[1]">{{ $statusLabel[0] }}</x-ui.badge>
                            @endif
                            @if(!empty($openwaSessionStatus['phone']))
                                <x-ui.badge variant="neutral" class="font-mono">+{{ $openwaSessionStatus['phone'] }}</x-ui.badge>
                            @endif
                        </div>
                        <div class="flex flex-wrap items-center gap-1.5">
                            <x-ui.button type="button" variant="secondary" size="sm" wire:click="cekHealthOpenWa" wire:loading.attr="disabled">
                                <span wire:loading.remove wire:target="cekHealthOpenWa">Cek Health</span>
                                <span wire:loading wire:target="cekHealthOpenWa">Mengecek...</span>
                            </x-ui.button>
                            @if(filled($integrasiForm['wa_session'] ?? ''))
                                <x-ui.button type="button" variant="secondary" size="sm" wire:click="refreshOpenWaSessionStatus" wire:loading.attr="disabled">
                                    Refresh Status
                                </x-ui.button>
                                @if(!$sessionIsReady)
                                    <x-ui.button type="button" variant="primary" size="sm" wire:click="startSesiOpenWa" wire:loading.attr="disabled">
                                        Start Sesi
                                    </x-ui.button>
                                @endif
                            @endif
                        </div>
                    </div>

                    @if($waKeyCheckMessage !== '')
                        <div class="p-2.5 rounded-xl bg-rose-500/10 border border-rose-500/25 text-xs text-rose-600 dark:text-rose-400">
                            {{ $waKeyCheckMessage }}
                            <span class="block mt-0.5 text-slate-500 dark:text-slate-400">Gunakan tombol &ldquo;Lihat API Key&rdquo; (verifikasi password) lalu perbarui kunci operator jika perlu.</span>
                        </div>
                    @endif

                    <div class="p-3.5 rounded-xl bg-slate-50 dark:bg-slate-900/50 border border-slate-200 dark:border-slate-700/60 space-y-3">
                        <div>
                            <p class="text-xs font-bold text-slate-900 dark:text-white">Setup Otomatis 1-Klik (Admin Key Dipakai Sekali)</p>
                            <p class="text-xs text-slate-500 dark:text-slate-400 mt-0.5">
                                Kosongkan 2 kolom di atas, lalu tempel Master Admin Key dari VPS (<code class="font-mono text-slate-700 dark:text-slate-200 select-all">docker exec openwa-api cat /app/data/.api-key; echo ""</code>). ERP otomatis membuat UUID sesi, menyalakan engine, mengisi Operator API Key terenkripsi, lalu menghapus Admin Key.
                            </p>
                        </div>
                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                            <div>
                                <label class="block text-xs font-semibold text-slate-700 dark:text-slate-300 mb-1">Nama Label Sesi</label>
                                <input type="text" wire:model="openwaSessionName" class="ui-input w-full text-xs font-mono" placeholder="uteparts-erp" />
                            </div>
                            <div x-data="{ showAdminKey: false }">
                                <label class="block text-xs font-semibold text-slate-700 dark:text-slate-300 mb-1">Master Admin Key OpenWA</label>
                                <div class="relative flex items-center">
                                    <input :type="showAdminKey ? 'text' : 'password'"
                                           wire:model="openwaAdminKey"
                                           autocomplete="new-password"
                                           class="ui-input w-full pr-16 text-xs font-mono"
                                           placeholder="owa_k1_... (opsional setelah setup)" />
                                    <button type="button"
                                            @click="showAdminKey = !showAdminKey"
                                            class="absolute right-2 px-2 py-1 rounded-md text-xs font-semibold text-slate-600 dark:text-slate-300 hover:bg-slate-200 dark:hover:bg-slate-700 cursor-pointer"
                                            x-text="showAdminKey ? 'Tutup' : 'Lihat'"></button>
                                </div>
                            </div>
                        </div>
                        <div class="flex flex-wrap items-center gap-2">
                            <x-ui.button type="button" variant="primary" size="sm" wire:click="setupOpenWaOtomatis" wire:loading.attr="disabled">
                                <span wire:loading.remove wire:target="setupOpenWaOtomatis">Hubungkan &amp; Buat Sesi Otomatis</span>
                                <span wire:loading wire:target="setupOpenWaOtomatis">Menyiapkan OpenWA...</span>
                            </x-ui.button>
                            <x-ui.button type="button" variant="secondary" size="sm" wire:click="muatSesiOpenWa" wire:loading.attr="disabled">
                                Muat Daftar Sesi
                            </x-ui.button>
                        </div>

                        @if(!empty($openwaSessions))
                            <div class="pt-2 border-t border-slate-200 dark:border-slate-700/60 space-y-1.5">
                                <p class="text-xs font-semibold text-slate-700 dark:text-slate-300">Pilih Sesi Tersedia:</p>
                                <div class="flex flex-wrap gap-1.5">
                                    @foreach($openwaSessions as $sess)
                                        <button type="button"
                                                wire:click="pilihSesiOpenWa('{{ $sess['id'] }}')"
                                                class="px-2.5 py-1.5 rounded-lg text-xs font-mono border cursor-pointer transition-colors {{ ($integrasiForm['wa_session'] ?? '') === ($sess['id'] ?? '') ? 'bg-up-primary/20 border-up-primary text-up-primary dark:text-white' : 'bg-white dark:bg-slate-800 border-slate-200 dark:border-slate-700 text-slate-600 dark:text-slate-300' }}">
                                            {{ $sess['name'] }} ({{ $sess['status'] }})
                                        </button>
                                    @endforeach
                                </div>
                            </div>
                        @endif
                    </div>

                    @if(filled($integrasiForm['wa_session'] ?? '') && !$sessionIsReady)
                        <div class="p-3.5 rounded-xl bg-slate-50 dark:bg-slate-900/50 border border-slate-200 dark:border-slate-700/60 space-y-3">
                            <div class="flex flex-wrap items-center justify-between gap-2">
                                <div>
                                    <p class="text-xs font-bold text-slate-900 dark:text-white">Tautkan Nomor WhatsApp Khusus</p>
                                    <p class="text-xs text-slate-500 dark:text-slate-400">Scan QR lewat WhatsApp HP &rarr; Perangkat Tertaut, atau gunakan Kode Pairing nomor HP.</p>
                                </div>
                                <x-ui.button type="button" variant="primary" size="sm" wire:click="getQrOpenWa" wire:loading.attr="disabled">
                                    <span wire:loading.remove wire:target="getQrOpenWa">Tampilkan / Muat QR</span>
                                    <span wire:loading wire:target="getQrOpenWa">Memuat QR...</span>
                                </x-ui.button>
                            </div>

                            @if($openwaQrData !== '' && str_starts_with($openwaQrData, 'data:image/'))
                                <div class="flex flex-col sm:flex-row items-center gap-4 p-3 rounded-xl bg-white dark:bg-slate-800/50 border border-slate-200 dark:border-slate-700">
                                    <div class="p-2.5 rounded-xl bg-white shrink-0 shadow">
                                        <img src="{{ $openwaQrData }}" alt="QR Code Tautkan WhatsApp OpenWA" class="w-44 h-44 object-contain" />
                                    </div>
                                    <div class="text-xs text-slate-600 dark:text-slate-300 space-y-1.5">
                                        <p class="font-bold text-slate-900 dark:text-white">Cara Scan:</p>
                                        <ol class="list-decimal list-inside space-y-1 text-slate-500 dark:text-slate-400">
                                            <li>Buka WhatsApp pada nomor khusus toko/gateway.</li>
                                            <li>Ketuk menu <span class="text-slate-800 dark:text-slate-200">Perangkat Tertaut &rarr; Tautkan Perangkat</span>.</li>
                                            <li>Arahkan kamera ke QR ini; status akan otomatis berubah ke <span class="text-emerald-600 dark:text-emerald-400 font-semibold">Terhubung &amp; Siap</span>.</li>
                                        </ol>
                                    </div>
                                </div>
                            @endif

                            <div class="pt-2 border-t border-slate-200 dark:border-slate-700/60 space-y-2">
                                <p class="text-xs font-semibold text-slate-700 dark:text-slate-300">Alternatif Tanpa Kamera (Kode Pairing 8 Karakter):</p>
                                <div class="flex flex-col sm:flex-row gap-2">
                                    <input type="text" wire:model="openwaPairingPhone" class="ui-input flex-1 text-xs font-mono" placeholder="Nomor WA gateway, mis. 081234567890" />
                                    <x-ui.button type="button" variant="secondary" size="sm" wire:click="getPairingCodeOpenWa" wire:loading.attr="disabled" class="shrink-0">
                                        Minta Kode Pairing
                                    </x-ui.button>
                                </div>
                                @if($openwaPairingCode !== '')
                                    <div class="p-2.5 rounded-xl bg-emerald-500/10 border border-emerald-500/30 flex items-center justify-between gap-2">
                                        <span class="text-xs text-slate-700 dark:text-slate-200">Masukkan kode ini di WhatsApp HP:</span>
                                        <span class="px-3 py-1 rounded-lg bg-slate-900 font-mono text-sm font-bold tracking-widest text-emerald-400 select-all">{{ $openwaPairingCode }}</span>
                                    </div>
                                @endif
                            </div>
                        </div>
                    @endif

                    <p class="text-xs text-amber-600 dark:text-amber-400 leading-relaxed">
                        OpenWA bukan API resmi Meta. Gunakan nomor WA khusus operasional toko (hangatkan bertahap), jangan logout sesi yang sudah berjalan lancar, dan pastikan kontainer <span class="font-mono">openwa-api</span> aktif di loopback VPS.
                    </p>
                </div>
            @endif

            <div class="p-3.5 rounded-xl bg-slate-50 dark:bg-slate-800/40 border border-slate-200 dark:border-slate-700/60 space-y-1.5">
                <h4 class="text-xs font-bold text-slate-900 dark:text-white">Pemicu Otomatis (Automation Triggers)</h4>
                <p class="text-xs text-slate-500 dark:text-slate-400 leading-relaxed">
                    Atur pemicu per event, termasuk transaksi &amp; servis, lewat kartu <span class="text-up-primary font-semibold">Template WA</span>.
                    Master, grup, dan event dapat di-on/off tanpa mengubah kredensial gateway.
                </p>
            </div>
        </x-ui.card>

        <x-ui.card class="p-4 flex flex-col sm:flex-row sm:items-center gap-3 justify-between">
            <div class="min-w-0">
                <p class="text-xs font-bold text-slate-900 dark:text-white">Uji gateway lama (bukan server OpenWA)</p>
                <p class="text-xs text-slate-500 dark:text-slate-400 mt-0.5">Khusus provider Fonnte / Wablas / Custom. Memakai nomor uji di atas dan kredensial pada kartu Setup lanjutan.</p>
            </div>
            <x-ui.button type="button" variant="primary" size="sm" wire:click="testKirimWa" wire:loading.attr="disabled" class="shrink-0">
                Kirim Pesan Uji
            </x-ui.button>
        </x-ui.card>
    @endif
@endif

@if($waShowAll || $waTab === 'template')
    <div class="p-4 rounded-2xl bg-up-primary/5 border border-up-primary/20">
        <p class="text-xs font-bold text-slate-900 dark:text-white mb-1">Template Pesan</p>
        <p class="text-xs text-slate-600 dark:text-slate-300 leading-relaxed">Di sini Anda menyalakan/mematikan notifikasi otomatis dan mengedit isi pesannya. Perubahan kredensial server <strong class="text-slate-900 dark:text-white">tidak</strong> ada di sini — ada di tab <strong class="text-slate-900 dark:text-white">1. Server &amp; Uji Kirim</strong>. Tombol <strong class="text-slate-900 dark:text-white">Kirim Uji Template Ini</strong> memakai nomor uji yang sama.</p>
    </div>

    @php
        $waTpl = app(\App\Modules\Notifikasi\Services\WaTemplateService::class);
        $waSummary = $waTpl->summary();
        $waSelected = $waTemplatePreviewEvent ? $waTpl->event($waTemplatePreviewEvent) : null;
    @endphp

    <x-ui.card class="p-5 space-y-4">
        <div>
            <h3 class="text-sm font-bold text-slate-900 dark:text-white">Template WA</h3>
            <p class="text-xs text-slate-500 dark:text-slate-400 mt-0.5">Template referensi dapat disesuaikan toko. Berlaku global untuk seluruh cabang.</p>
        </div>

        <div class="rounded-xl border border-up-primary/20 bg-up-primary/5 p-3 text-xs text-slate-700 dark:text-slate-200 space-y-1.5">
            <p class="font-bold text-slate-900 dark:text-white">Panduan cepat Template WA</p>
            <ul class="list-disc pl-4 space-y-0.5">
                <li><b>Master switch</b>: menyalakan/mematikan semua notifikasi WA sekaligus.</li>
                <li><b>Grup</b>: menyalakan/mematikan kategori pesan (Transaksi, Servis, CRM, Member, dll).</li>
                <li><b>Event</b>: menyalakan/mematikan notifikasi spesifik (klik event untuk edit).</li>
                <li><b>On/Off</b>: centang = aktif, kosong = mati. Template tetap tersimpan.</li>
                <li><b>Simpan Template WA</b>: wajib diklik setelah edit pesan/On-Off agar perubahan tersimpan.</li>
                <li><b>Placeholder</b>: tulis seperti <span class="font-mono text-up-primary">{nama}</span>, <span class="font-mono text-up-primary">{no_tiket}</span>, <span class="font-mono text-up-primary">{nama_toko}</span>. Jangan ubah nama placeholder.</li>
                <li><b>Reset ke Referensi</b>: mengembalikan pesan default jika template kustom bermasalah.</li>
            </ul>
        </div>

        <div class="flex flex-wrap items-center gap-2">
            <x-ui.badge variant="neutral">{{ $waSummary['total'] }} event</x-ui.badge>
            <x-ui.badge variant="success">{{ $waSummary['aktif'] }} aktif</x-ui.badge>
            <x-ui.badge variant="warning">{{ $waSummary['nonaktif'] }} nonaktif</x-ui.badge>
            <x-ui.badge variant="info">{{ $waSummary['kustom'] }} disesuaikan</x-ui.badge>
        </div>

        <label class="flex items-center justify-between gap-3 p-3 rounded-xl bg-slate-50 dark:bg-slate-800/40 border border-slate-200 dark:border-slate-700/60 cursor-pointer">
            <span>
                <span class="block text-xs font-bold text-slate-900 dark:text-white">Aktifkan seluruh notifikasi WA</span>
                <span class="block text-xs text-slate-500 dark:text-slate-400 mt-0.5">Master switch. Mematikan ini menonaktifkan semua event tanpa menghapus template.</span>
            </span>
            <input type="checkbox" wire:model.live="waTemplateForm.master_enabled" class="accent-emerald-500 w-4 h-4 rounded shrink-0" />
        </label>

        <div class="grid grid-cols-1 md:grid-cols-2 gap-3">
            @foreach($waTpl->groups() as $groupKey => $group)
                <div class="p-3 rounded-xl bg-slate-50 dark:bg-slate-800/40 border border-slate-200 dark:border-slate-700/60 space-y-2">
                    <label class="flex items-center justify-between gap-2 cursor-pointer">
                        <span>
                            <span class="block text-xs font-bold text-slate-900 dark:text-white">{{ $group['label'] }}</span>
                            <span class="block text-xs text-slate-500 dark:text-slate-400">{{ $group['deskripsi'] }}</span>
                        </span>
                        <input type="checkbox" wire:model.live="waTemplateForm.groups.{{ $groupKey }}.enabled" class="accent-emerald-500 w-4 h-4 rounded shrink-0" />
                    </label>
                    <div class="space-y-1 pt-1 border-t border-slate-200 dark:border-slate-700/60">
                        @foreach($waTpl->events() as $eventKey => $event)
                            @continue($event['group'] !== $groupKey)
                            @php
                                $eventAktif = $waTpl->isEnabled($eventKey);
                                $eventKustom = $waTpl->isCustomized($eventKey);
                            @endphp
                            <div class="flex items-center gap-2">
                                <input type="checkbox" wire:model.live="waTemplateForm.events.{{ $eventKey }}.enabled" class="accent-emerald-500 w-4 h-4 rounded shrink-0" title="On/Off event ini" />
                                <button type="button"
                                        wire:click="previewWaTemplate('{{ $eventKey }}')"
                                        class="flex-1 flex items-center justify-between gap-2 px-2 py-1.5 rounded-lg text-left transition-colors cursor-pointer {{ $waTemplatePreviewEvent === $eventKey ? 'bg-up-primary/15 border border-up-primary/30' : 'hover:bg-slate-100 dark:hover:bg-slate-800 border border-transparent' }}">
                                    <span class="flex items-center gap-2 min-w-0">
                                        <span class="w-1.5 h-1.5 rounded-full shrink-0 {{ $eventAktif ? 'bg-emerald-500' : 'bg-rose-500' }}"></span>
                                        <span class="text-xs text-slate-700 dark:text-slate-200 truncate">{{ $event['label'] }}</span>
                                    </span>
                                    <span class="flex items-center gap-1 shrink-0">
                                        @if($eventKustom)
                                            <x-ui.badge variant="info">KUSTOM</x-ui.badge>
                                        @endif
                                        <x-ui.badge :variant="$eventAktif ? 'success' : 'danger'">{{ $eventAktif ? 'AKTIF' : 'MATI' }}</x-ui.badge>
                                    </span>
                                </button>
                            </div>
                        @endforeach
                    </div>
                </div>
            @endforeach
        </div>

        @if($waSelected)
            @php $selectedKey = (string) $waTemplatePreviewEvent; @endphp
            <div class="pt-4 border-t border-slate-200 dark:border-slate-800 space-y-3">
                <div class="flex flex-wrap items-center justify-between gap-2">
                    <div>
                        <p class="text-xs font-bold text-slate-900 dark:text-white">{{ $waSelected['label'] }}</p>
                        <p class="text-xs text-slate-500 dark:text-slate-400">Penerima: {{ $waSelected['audience'] }} &middot; Grup: {{ $waTpl->groups()[$waSelected['group']]['label'] }}</p>
                    </div>
                    <label class="flex items-center gap-2 text-xs text-slate-700 dark:text-slate-300 cursor-pointer">
                        <input type="checkbox" wire:model.live="waTemplateForm.events.{{ $selectedKey }}.enabled" class="accent-emerald-500 w-4 h-4 rounded" />
                        Aktifkan event ini
                    </label>
                </div>

                <div>
                    <label class="block text-xs font-semibold text-slate-700 dark:text-slate-300 mb-1">Isi pesan</label>
                    <textarea wire:model.defer="waTemplateForm.events.{{ $selectedKey }}.template"
                              rows="7"
                              class="ui-input w-full text-xs font-mono leading-relaxed"
                              placeholder="Tulis template WhatsApp..."></textarea>
                    @error('waTemplateForm.events.'.$selectedKey.'.template') <p class="text-rose-500 text-xs mt-1">{{ $message }}</p> @enderror
                    @if(!empty($waTemplateErrors[$selectedKey]))
                        <p class="text-rose-500 text-xs mt-1">{{ $waTemplateErrors[$selectedKey] }}</p>
                    @endif
                    <p class="text-xs text-slate-500 dark:text-slate-400 mt-1">Maks. 2000 karakter. Placeholder ditulis seperti <span class="font-mono text-up-primary">&#123;nama&#125;</span>.</p>
                </div>

                <div>
                    <p class="text-xs font-semibold text-slate-700 dark:text-slate-300 mb-1.5">Placeholder tersedia (klik untuk menyalin manual):</p>
                    <div class="flex flex-wrap gap-1.5">
                        @foreach($waTpl->placeholderTokens($selectedKey) as $token)
                            <span class="px-2 py-1 rounded-lg bg-slate-100 dark:bg-slate-800 border border-slate-200 dark:border-slate-700 font-mono text-xs text-slate-700 dark:text-slate-300">&#123;{{ $token }}&#125;</span>
                        @endforeach
                    </div>
                </div>

                @if($selectedKey === 'servis_status')
                    <div class="p-3 rounded-xl bg-slate-50 dark:bg-slate-800/40 border border-slate-200 dark:border-slate-700/60 space-y-2">
                        <div class="flex items-center justify-between gap-2">
                            <p class="text-xs font-bold text-slate-900 dark:text-white">Override per status servis</p>
                            <p class="text-xs text-slate-500 dark:text-slate-400">Kosongkan = pakai template umum di atas.</p>
                        </div>
                        @foreach($waTemplateErrors as $errKey => $errMessage)
                            @if(str_starts_with((string) $errKey, 'servis_status.'))
                                <p class="text-xs text-rose-500">{{ $errMessage }}</p>
                            @endif
                        @endforeach
                        <div class="grid grid-cols-1 md:grid-cols-2 gap-2">
                            @foreach($waTpl->statusServis() as $statusKey => $statusLabel)
                                <div class="p-2 rounded-lg bg-white dark:bg-slate-900/60 border border-slate-200 dark:border-slate-700/60 space-y-1.5">
                                    <div class="flex items-center justify-between gap-2">
                                        <span class="text-xs font-bold text-slate-800 dark:text-slate-200">{{ $statusLabel }}</span>
                                        <button type="button" wire:click="resetWaStatusOverride('{{ $statusKey }}')" class="text-xs font-bold text-up-primary hover:underline cursor-pointer">
                                            Reset
                                        </button>
                                    </div>
                                    <textarea wire:model.defer="waTemplateForm.events.servis_status.overrides.{{ $statusKey }}"
                                              rows="2"
                                              class="ui-input w-full text-xs font-mono"
                                              placeholder="Pakai template umum..."></textarea>
                                </div>
                            @endforeach
                        </div>
                    </div>
                @endif

                <div class="p-3 rounded-xl bg-slate-100 dark:bg-slate-950/50 border border-slate-200 dark:border-slate-800">
                    <p class="text-xs font-bold text-slate-700 dark:text-slate-300 mb-2">PRATINJAU DENGAN DATA CONTOH</p>
                    <pre class="whitespace-pre-wrap font-sans text-xs text-slate-700 dark:text-slate-200 leading-relaxed">{{ $waTemplatePreview }}</pre>
                </div>

                <div class="flex flex-wrap gap-2">
                    <x-ui.button type="button" variant="primary" size="sm" wire:click="simpanWaTemplate" wire:loading.attr="disabled">Simpan Template WA</x-ui.button>
                    <x-ui.button type="button" variant="secondary" size="sm" wire:click="resetWaTemplate('{{ $selectedKey }}')" wire:loading.attr="disabled">Reset ke Referensi</x-ui.button>
                    <x-ui.button type="button" variant="secondary" size="sm" wire:click="testKirimWaTemplate('{{ $selectedKey }}')" wire:loading.attr="disabled">Kirim Uji Template Ini</x-ui.button>
                </div>
            </div>
        @endif
    </x-ui.card>

    <x-ui.card class="p-5 space-y-4">
        <div>
            <h3 class="text-sm font-bold text-slate-900 dark:text-white">Penerima Broadcast Masuk Barang</h3>
            <p class="text-xs text-slate-500 dark:text-slate-400 mt-0.5">Centang user dan/atau role yang akan menerima notifikasi. Kirim tetap lewat antrean WA + in-app.</p>
        </div>
        <div class="space-y-4">
            @foreach([
                'barang_baru' => 'Barang Baru',
                'stok_masuk' => 'Penambahan Stok',
            ] as $eventKey => $eventLabel)
                <div class="p-3.5 rounded-xl bg-slate-50 dark:bg-slate-800/40 border border-slate-200 dark:border-slate-700/60 space-y-3">
                    <div class="text-xs font-bold text-slate-900 dark:text-white">{{ $eventLabel }}</div>
                    <div>
                        <p class="text-[11px] font-bold uppercase tracking-wider text-slate-500 dark:text-slate-400 mb-1.5">Role</p>
                        <div class="flex flex-wrap gap-x-4 gap-y-1.5">
                            @foreach($broadcastRoleOptions as $roleOpt)
                                <label class="flex items-center gap-1.5 text-xs text-slate-700 dark:text-slate-300 cursor-pointer">
                                    <input type="checkbox" value="{{ $roleOpt['value'] }}" wire:model.live="broadcastPenerimaForm.{{ $eventKey }}.roles" class="rounded border-slate-300 dark:border-slate-600 text-up-primary focus:ring-0">
                                    <span>{{ $roleOpt['label'] }}</span>
                                </label>
                            @endforeach
                        </div>
                    </div>
                    <div>
                        <p class="text-[11px] font-bold uppercase tracking-wider text-slate-500 dark:text-slate-400 mb-1.5">User</p>
                        <div class="grid grid-cols-2 sm:grid-cols-3 gap-x-4 gap-y-1.5 max-h-40 overflow-y-auto pr-1">
                            @foreach($broadcastUserOptions as $userOpt)
                                <label class="flex items-center gap-1.5 text-xs text-slate-700 dark:text-slate-300 cursor-pointer">
                                    <input type="checkbox" value="{{ $userOpt['value'] }}" wire:model.live="broadcastPenerimaForm.{{ $eventKey }}.user_ids" class="rounded border-slate-300 dark:border-slate-600 text-up-primary focus:ring-0">
                                    <span class="truncate">{{ $userOpt['label'] }}</span>
                                </label>
                            @endforeach
                        </div>
                    </div>
                </div>
            @endforeach
            <x-ui.button type="button" variant="primary" size="sm" wire:click="simpanBroadcastMasukBarang" wire:loading.attr="disabled">
                Simpan Penerima
            </x-ui.button>
        </div>
    </x-ui.card>
@endif

@if($waShowAll || $waTab === 'log')
    <x-ui.card class="p-5 space-y-3">
        <div>
            <h3 class="text-sm font-bold text-slate-900 dark:text-white">Log Pengiriman WA</h3>
            <p class="text-xs text-slate-500 dark:text-slate-400 mt-0.5">40 pesan terakhir. Nama &amp; nomor penerima ditampilkan lengkap. Yang gagal / tertahan bisa dikirim ulang.</p>
        </div>

        <div class="flex flex-wrap items-center gap-1.5">
            @foreach([
                'semua' => 'Semua',
                'gagal' => 'Gagal'.($waRingkasan['gagal'] > 0 ? ' ('.$waRingkasan['gagal'].')' : ''),
                'antrean' => 'Antrean'.($waRingkasan['antrean'] > 0 ? ' ('.$waRingkasan['antrean'].')' : ''),
                'terkirim' => 'Terkirim',
                'dimatikan' => 'Dimatikan',
            ] as $filterKey => $filterLabel)
                <button type="button" wire:click="setWaLogFilter('{{ $filterKey }}')" class="px-3 py-1.5 rounded-xl border text-xs font-bold cursor-pointer transition-colors {{ $waLogFilter === $filterKey ? 'bg-up-primary/15 border-up-primary/40 text-up-primary' : 'bg-slate-50 dark:bg-slate-800/40 border-slate-200 dark:border-slate-700 text-slate-600 dark:text-slate-300' }}">{{ $filterLabel }}</button>
            @endforeach
            <x-ui.button type="button" variant="ghost" size="sm" wire:click="refreshWaRecentLogs" class="ml-auto">Refresh</x-ui.button>
        </div>

        @if($waResendMessage !== '')
            <div class="p-2.5 rounded-xl bg-emerald-500/10 border border-emerald-500/25 text-xs text-emerald-600 dark:text-emerald-400">{{ $waResendMessage }}</div>
        @endif

        @forelse($waRecentLogs as $log)
            @php
                $statusInfo = match($log['status']) {
                    'terkirim' => ['Terkirim', 'success'],
                    'gagal' => ['Gagal', 'danger'],
                    'pending' => ['Antrean', 'warning'],
                    'terlewat' => ['Dimatikan', 'neutral'],
                    default => [$log['status'], 'neutral'],
                };
                $nomorWa = preg_replace('/\D/', '', (string) $log['tujuan']) ?: '';
            @endphp
            <div class="p-3 rounded-xl border space-y-2 {{ $log['status'] === 'gagal' ? 'bg-rose-500/5 border-rose-500/25' : 'bg-slate-50 dark:bg-slate-800/40 border-slate-200 dark:border-slate-700/60' }}">
                <div class="flex flex-col sm:flex-row sm:items-start justify-between gap-2">
                    <div class="min-w-0">
                        <div class="flex flex-wrap items-center gap-2">
                            <span class="text-xs font-bold text-slate-900 dark:text-white">{{ $log['label'] }}</span>
                            <x-ui.badge :variant="$statusInfo[1]">{{ $statusInfo[0] }}</x-ui.badge>
                            <span class="text-xs text-slate-500 dark:text-slate-400">#{{ $log['id'] }} &middot; {{ $log['waktu'] }}</span>
                        </div>
                        <div class="mt-1.5 flex flex-wrap items-baseline gap-x-3 gap-y-0.5">
                            <span class="text-xs text-slate-500 dark:text-slate-400">Penerima</span>
                            <span class="text-xs font-bold text-slate-900 dark:text-white">{{ $log['nama'] }}</span>
                            @if($nomorWa !== '')
                                <a href="https://wa.me/{{ $nomorWa }}" target="_blank" rel="noopener" class="text-xs font-mono text-up-primary hover:underline select-all">+{{ $nomorWa }}</a>
                            @else
                                <span class="text-xs font-mono text-slate-500">-</span>
                            @endif
                        </div>
                    </div>
                    @if($log['bisa_resend'])
                        <x-ui.button type="button" variant="secondary" size="sm" wire:click="resendWaLog({{ $log['id'] }})" wire:loading.attr="disabled" class="shrink-0">
                            Kirim Ulang
                        </x-ui.button>
                    @endif
                </div>
                @if($log['error'] !== '')
                    <p class="text-xs text-rose-500 break-words">{{ $log['error'] }}</p>
                @endif
                @if($log['status'] === 'terlewat')
                    <p class="text-xs text-slate-500 dark:text-slate-400">Sengaja tidak dikirim karena template dimatikan. Aktifkan event-nya di tab <strong class="text-slate-900 dark:text-white">2. Template Pesan</strong> agar pesan baru tidak tertahan lagi.</p>
                @endif
                @if($log['konten'] !== '')
                    <details>
                        <summary class="text-xs text-slate-500 dark:text-slate-400 cursor-pointer hover:text-slate-900 dark:hover:text-white select-none">Lihat isi pesan</summary>
                        <pre class="mt-2 whitespace-pre-wrap font-sans text-xs text-slate-700 dark:text-slate-200 leading-relaxed bg-white dark:bg-slate-900/60 border border-slate-200 dark:border-slate-700/60 rounded-lg p-2.5">{{ $log['konten'] }}</pre>
                    </details>
                @endif
            </div>
        @empty
            <div class="p-6 rounded-xl border border-slate-200 dark:border-slate-700/60 bg-slate-50 dark:bg-slate-800/40 text-center">
                <p class="text-xs font-bold text-slate-900 dark:text-white">Tidak ada log untuk filter ini</p>
                <p class="text-xs text-slate-500 dark:text-slate-400 mt-1">Coba filter lain atau klik Refresh.</p>
            </div>
        @endforelse
    </x-ui.card>
@endif
