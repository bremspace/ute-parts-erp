{{-- Partial Tab: Akses Jaringan & Domain Online --}}
@if(isSuperAdminOrOwner())
<div class="space-y-6">
    <!-- Header Section -->
    <x-ui.card class="p-5 flex flex-col sm:flex-row items-start sm:items-center justify-between gap-4">
        <div class="flex items-center gap-3">
            <div class="w-10 h-10 rounded-xl bg-up-primary/10 text-up-primary border border-up-primary/20 flex items-center justify-center shrink-0">
                <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 12a9 9 0 01-9 9m9-9a9 9 0 00-9-9m9 9H3m9 9a9 9 0 01-9-9m9 9c1.657 0 3-4.03 3-9s-1.343-9-3-9m0 18c-1.657 0-3-4.03-3-9s1.343-9 3-9m-9 9a9 9 0 019-9"/></svg>
            </div>
            <div>
                <h2 class="text-sm sm:text-base font-bold text-slate-900 dark:text-white">Akses Jaringan &amp; Domain Online</h2>
                <p class="text-xs text-slate-500 dark:text-slate-400 mt-0.5">Atur apakah server lokal beroperasi hanya di LAN (offline) atau online dapat diakses dari mana saja.</p>
            </div>
        </div>
        <x-ui.button type="button" variant="secondary" wire:click="refreshNetworkStatus" class="text-xs">
            <span wire:loading.remove wire:target="refreshNetworkStatus">Refresh Status</span>
            <span wire:loading wire:target="refreshNetworkStatus">Memeriksa...</span>
        </x-ui.button>
    </x-ui.card>

    @if($networkFeedback)
        <div class="p-4 rounded-xl border text-xs font-medium flex items-center justify-between gap-3 {{ $networkFeedbackType === 'success' ? 'bg-emerald-500/10 border-emerald-500/30 text-emerald-600 dark:text-emerald-300' : 'bg-rose-500/10 border-rose-500/30 text-rose-600 dark:text-rose-300' }}">
            <span>{{ $networkFeedback }}</span>
            <button type="button" wire:click="$set('networkFeedback', null)" class="text-slate-400 hover:text-slate-900 dark:hover:text-white cursor-pointer" aria-label="Tutup">
                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/></svg>
            </button>
        </div>
    @endif

    <!-- Status Ringkasan Jaringan -->
    <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4">
        <x-ui.card class="p-4 space-y-2">
            <div class="text-xs font-bold uppercase tracking-wider text-slate-500 dark:text-slate-400">Mode Operasional</div>
            <div class="flex items-center gap-2">
                @if(!empty($networkStatus['is_online']))
                    <span class="w-2.5 h-2.5 rounded-full bg-emerald-500"></span>
                    <span class="text-sm font-bold text-emerald-600 dark:text-emerald-400">Full Online</span>
                @else
                    <span class="w-2.5 h-2.5 rounded-full bg-amber-500"></span>
                    <span class="text-sm font-bold text-amber-600 dark:text-amber-400">Hanya LAN (Lokal)</span>
                @endif
            </div>
            <div class="text-xs text-slate-500 dark:text-slate-400">
                {{ !empty($networkStatus['is_online']) ? 'Dapat diakses lewat internet' : 'Hanya perangkat di Wi-Fi / kabel toko' }}
            </div>
        </x-ui.card>

        <x-ui.card class="p-4 space-y-2">
            <div class="text-xs font-bold uppercase tracking-wider text-slate-500 dark:text-slate-400">URL Aplikasi Aktif</div>
            <div class="text-xs font-mono font-bold text-slate-900 dark:text-white truncate">
                <a href="{{ $networkStatus['app_url'] ?? '#' }}" target="_blank" class="hover:text-up-primary underline">
                    {{ $networkStatus['app_url'] ?? 'http://localhost:1741' }}
                </a>
            </div>
            <div class="text-xs text-slate-500 dark:text-slate-400 truncate">
                Domain: <span class="font-mono text-slate-700 dark:text-slate-300">{{ $networkStatus['current_domain'] ?? 'localhost' }}</span>
            </div>
        </x-ui.card>

        <x-ui.card class="p-4 space-y-2">
            <div class="text-xs font-bold uppercase tracking-wider text-slate-500 dark:text-slate-400">IP Jaringan Lokal (LAN)</div>
            <div class="text-xs font-mono font-bold text-slate-900 dark:text-white tabular-nums">
                {{ $networkStatus['lan_ip'] ?? '127.0.0.1' }}:{{ $networkStatus['server_port'] ?? 1741 }}
            </div>
            <div class="text-xs text-slate-500 dark:text-slate-400">
                Alamat host perangkat server di router toko
            </div>
        </x-ui.card>

        <x-ui.card class="p-4 space-y-2">
            <div class="text-xs font-bold uppercase tracking-wider text-slate-500 dark:text-slate-400">Cloudflare Tunnel Agent</div>
            <div class="flex items-center gap-1.5 text-xs font-bold">
                @if(!empty($networkStatus['cloudflared_installed']))
                    <span class="text-emerald-600 dark:text-emerald-400 font-mono">Terpasang</span>
                    @if(!empty($networkStatus['cloudflared_running']))
                        <x-ui.badge variant="success">Aktif</x-ui.badge>
                    @endif
                @else
                    <span class="text-slate-500 dark:text-slate-400 font-mono">Belum Ada</span>
                @endif
            </div>
            <div class="text-xs text-slate-500 dark:text-slate-400 truncate font-mono">
                {{ !empty($networkStatus['cloudflared_version']) ? $networkStatus['cloudflared_version'] : 'Binary: cloudflared' }}
            </div>
        </x-ui.card>
    </div>

    <!-- Section: Form Upgrade ke Online -->
    <x-ui.card class="p-6 space-y-5">
        <div class="border-b border-slate-200 dark:border-slate-800 pb-3">
            <h3 class="text-sm font-bold text-slate-900 dark:text-white">Upgrade Server Lokal Menjadi Full Online</h3>
            <p class="text-xs text-slate-500 dark:text-slate-400 mt-0.5">
                Hubungkan instalasi lokal Anda ke domain sendiri agar kasir, teknisi, atau owner dapat mengakses sistem dari luar toko.
            </p>
        </div>

        <form wire:submit.prevent="simpanUpgradeOnline" class="space-y-4">
            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                <div>
                    <div class="flex items-center justify-between mb-1">
                        <label class="block text-xs font-bold text-slate-700 dark:text-slate-200">
                            Domain / Subdomain Milik Anda <span class="text-rose-500">*</span>
                        </label>
                        <button type="button"
                                wire:click="periksaDns"
                                wire:loading.attr="disabled"
                                class="text-xs font-bold text-up-primary hover:underline cursor-pointer">
                            <span wire:loading.remove wire:target="periksaDns">Periksa Pointing DNS</span>
                            <span wire:loading wire:target="periksaDns">Mengecek DNS...</span>
                        </button>
                    </div>
                    <input type="text"
                           wire:model.live.debounce.600ms="networkConfig.domain"
                           placeholder="Contoh: pos.tokoberkah.com atau erp.namatoko.id"
                           class="ui-input w-full text-xs font-mono" />
                    <p class="text-xs text-slate-500 dark:text-slate-400 mt-1">Masukkan tanpa http:// atau https:// (otomatis menggunakan HTTPS).</p>
                    @error('networkConfig.domain')
                        <p class="text-xs text-rose-500 mt-1">{{ $message }}</p>
                    @enderror
                </div>

                <div>
                    <label class="block text-xs font-bold text-slate-700 dark:text-slate-200 mb-1">
                        Metode Akses Online <span class="text-rose-500">*</span>
                    </label>
                    <div class="grid grid-cols-2 gap-2">
                        <label class="flex items-center gap-2 p-2.5 rounded-xl border cursor-pointer text-xs transition-colors {{ ($networkConfig['method'] ?? 'cloudflare') === 'cloudflare' ? 'border-up-primary bg-up-primary/10 text-up-primary dark:text-white font-bold' : 'border-slate-200 dark:border-slate-700 text-slate-600 dark:text-slate-400' }}">
                            <input type="radio" wire:model.live="networkConfig.method" value="cloudflare" class="text-up-primary focus:ring-0">
                            <span>Cloudflare Tunnel</span>
                        </label>
                        <label class="flex items-center gap-2 p-2.5 rounded-xl border cursor-pointer text-xs transition-colors {{ ($networkConfig['method'] ?? '') === 'direct' ? 'border-up-primary bg-up-primary/10 text-up-primary dark:text-white font-bold' : 'border-slate-200 dark:border-slate-700 text-slate-600 dark:text-slate-400' }}">
                            <input type="radio" wire:model.live="networkConfig.method" value="direct" class="text-up-primary focus:ring-0">
                            <span>Direct IP / Nginx</span>
                        </label>
                    </div>
                </div>
            </div>

            <!-- Asisten Pointing DNS Otomatis -->
            @if(!empty($dnsCheckResult))
            <div class="p-4 sm:p-5 rounded-2xl bg-slate-50 dark:bg-slate-800/40 border border-slate-200 dark:border-slate-700/60 space-y-3.5">
                <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-2 border-b border-slate-200 dark:border-slate-700/60 pb-3">
                    <div>
                        <h4 class="text-xs font-bold text-slate-900 dark:text-white">
                            Asisten Pointing DNS: <span class="font-mono text-up-primary">{{ $dnsCheckResult['domain'] }}</span>
                        </h4>
                        <p class="text-xs text-slate-500 dark:text-slate-400 mt-0.5">{{ $dnsCheckResult['message'] }}</p>
                    </div>
                    <div>
                        @if(($dnsCheckResult['status'] ?? '') === 'tunnel_ready')
                            <x-ui.badge variant="success">{{ $dnsCheckResult['status_badge'] }}</x-ui.badge>
                        @elseif(($dnsCheckResult['status'] ?? '') === 'pointed')
                            <x-ui.badge variant="info">{{ $dnsCheckResult['status_badge'] }}</x-ui.badge>
                        @else
                            <x-ui.badge variant="warning">{{ $dnsCheckResult['status_badge'] }}</x-ui.badge>
                        @endif
                    </div>
                </div>

                <!-- Tabel Panduan 1-Baris Record DNS -->
                <div class="space-y-1.5" x-data="{ copiedHost: false, copiedTarget: false }">
                    <div class="text-xs font-semibold text-slate-600 dark:text-slate-300">
                        Salin dan masukkan baris record DNS berikut ke DNS Management domain Anda (Cloudflare / Niagahoster / Rumahweb / dll):
                    </div>
                    <div class="overflow-x-auto">
                        <table class="w-full text-left text-xs font-mono border-collapse bg-white dark:bg-slate-900/70 rounded-xl overflow-hidden border border-slate-200 dark:border-slate-800">
                            <thead>
                                <tr class="bg-slate-100 dark:bg-slate-800 text-xs text-slate-500 uppercase tracking-wider">
                                    <th class="py-2 px-3">Tipe</th>
                                    <th class="py-2 px-3">Nama / Host</th>
                                    <th class="py-2 px-3">Target / Value</th>
                                    <th class="py-2 px-3">TTL</th>
                                    <th class="py-2 px-3">Proxy Status</th>
                                </tr>
                            </thead>
                            <tbody>
                                <tr class="border-t border-slate-200 dark:border-slate-800">
                                    <td class="py-2.5 px-3 font-bold text-up-primary">{{ $dnsCheckResult['instructions']['type'] }}</td>
                                    <td class="py-2.5 px-3">
                                        <div class="flex items-center gap-2">
                                            <span class="font-bold select-all">{{ $dnsCheckResult['instructions']['name'] }}</span>
                                            <button type="button"
                                                    @click="navigator.clipboard.writeText('{{ $dnsCheckResult['instructions']['name'] }}'); copiedHost = true; setTimeout(() => copiedHost = false, 2000)"
                                                    class="px-2 py-0.5 rounded bg-slate-100 dark:bg-slate-800 hover:bg-slate-200 dark:hover:bg-slate-700 text-xs text-slate-700 dark:text-slate-300 transition-colors cursor-pointer"
                                                    title="Salin Host">
                                                <span x-text="copiedHost ? 'Tersalin' : 'Salin'"></span>
                                            </button>
                                        </div>
                                    </td>
                                    <td class="py-2.5 px-3">
                                        <div class="flex items-center gap-2">
                                            <span class="font-bold select-all truncate max-w-[220px] sm:max-w-xs">{{ $dnsCheckResult['instructions']['target'] }}</span>
                                            <button type="button"
                                                    @click="navigator.clipboard.writeText('{{ $dnsCheckResult['instructions']['target'] }}'); copiedTarget = true; setTimeout(() => copiedTarget = false, 2000)"
                                                    class="px-2 py-0.5 rounded bg-slate-100 dark:bg-slate-800 hover:bg-slate-200 dark:hover:bg-slate-700 text-xs text-slate-700 dark:text-slate-300 transition-colors shrink-0 cursor-pointer"
                                                    title="Salin Target">
                                                <span x-text="copiedTarget ? 'Tersalin' : 'Salin'"></span>
                                            </button>
                                        </div>
                                    </td>
                                    <td class="py-2.5 px-3 text-slate-500">{{ $dnsCheckResult['instructions']['ttl'] }}</td>
                                    <td class="py-2.5 px-3 text-amber-600 dark:text-amber-400 font-sans font-medium text-xs">{{ $dnsCheckResult['instructions']['proxy_status'] }}</td>
                                </tr>
                            </tbody>
                        </table>
                    </div>

                    @if(!empty($dnsCheckResult['cname_records']) || !empty($dnsCheckResult['a_records']))
                        <div class="text-xs text-slate-500 dark:text-slate-400 pt-1 font-mono">
                            <span>DNS Terdeteksi: </span>
                            @if(!empty($dnsCheckResult['cname_records']))
                                <span>CNAME &rarr; {{ implode(', ', $dnsCheckResult['cname_records']) }}; </span>
                            @endif
                            @if(!empty($dnsCheckResult['a_records']))
                                <span>A-Record IP &rarr; {{ implode(', ', $dnsCheckResult['a_records']) }}</span>
                            @endif
                        </div>
                    @endif
                </div>
            </div>
            @endif

            @if(($networkConfig['method'] ?? 'cloudflare') === 'cloudflare')
                <div class="p-4 rounded-2xl bg-indigo-500/5 border border-indigo-500/20 space-y-3">
                    <div class="flex items-start justify-between gap-3">
                        <div>
                            <div class="font-bold text-xs text-indigo-700 dark:text-indigo-300">
                                Keamanan Maksimal: Port Database Tetap 100% Terkunci
                            </div>
                            <div class="text-xs text-slate-600 dark:text-slate-400 mt-1 leading-relaxed">
                                Cloudflare Tunnel (Zero Trust) menghubungkan server lokal ke internet secara terenkripsi <strong>tanpa membuka port modem/router</strong>, bebas dari risiko ransomware &amp; serangan scan port database MySQL.
                            </div>
                        </div>
                        <x-ui.badge variant="success" class="shrink-0">Gratis &amp; Aman</x-ui.badge>
                    </div>

                    <div>
                        <label class="block text-xs font-bold text-slate-700 dark:text-slate-200 mb-1">
                            Token Cloudflare Tunnel (Opsional jika sudah setup manual di terminal)
                        </label>
                        <input type="password"
                               wire:model="networkConfig.tunnel_token"
                               placeholder="eyJhIjoi..."
                               class="ui-input w-full text-xs font-mono" />
                        <p class="text-xs text-slate-500 dark:text-slate-400 mt-1">
                            Didapatkan dari Cloudflare Dashboard &gt; Zero Trust &gt; Networks &gt; Tunnels.
                        </p>
                    </div>
                </div>
            @else
                <div class="p-4 rounded-2xl bg-amber-500/5 border border-amber-500/20 space-y-2">
                    <div class="font-bold text-xs text-amber-700 dark:text-amber-300">Konfigurasi DNS A-Record Manual</div>
                    <p class="text-xs text-slate-600 dark:text-slate-400 leading-relaxed">
                        Pastikan DNS A-Record domain Anda telah diarahkan ke IP Publik server ini, dan web server (Nginx/Apache) telah dikonfigurasi dengan reverse proxy ke port aplikasi lokal.
                    </p>
                </div>
            @endif

            <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3 pt-2">
                <div class="text-xs text-slate-500 dark:text-slate-400">
                    File panduan lengkap tersedia di <code class="text-up-primary font-mono">PANDUAN-DOMAIN-LOKAL-KE-INTERNET.md</code>
                </div>
                <x-ui.button type="submit" variant="primary" class="text-xs">
                    <span wire:loading.remove wire:target="simpanUpgradeOnline">Aktifkan Mode Online</span>
                    <span wire:loading wire:target="simpanUpgradeOnline">Menyimpan...</span>
                </x-ui.button>
            </div>
        </form>
    </x-ui.card>

    <!-- Section: Panduan 4 Langkah Cloudflare Tunnel -->
    <x-ui.card class="p-6 space-y-4">
        <h3 class="text-sm font-bold text-slate-900 dark:text-white">
            Panduan 4 Menit: Setup Cloudflare Tunnel untuk Domain Sendiri
        </h3>

        <div class="grid grid-cols-1 md:grid-cols-4 gap-3 text-xs">
            <div class="p-3.5 rounded-xl bg-slate-50 dark:bg-slate-800/50 border border-slate-200 dark:border-slate-700/60 space-y-1.5">
                <div class="font-bold text-up-primary">1. Daftar Cloudflare</div>
                <p class="text-xs text-slate-600 dark:text-slate-400 leading-relaxed">
                    Daftar gratis di <a href="https://dash.cloudflare.com" target="_blank" class="text-up-primary underline">dash.cloudflare.com</a> dan arahkan Nameserver domain Anda ke Cloudflare.
                </p>
            </div>

            <div class="p-3.5 rounded-xl bg-slate-50 dark:bg-slate-800/50 border border-slate-200 dark:border-slate-700/60 space-y-1.5">
                <div class="font-bold text-up-primary">2. Buat Tunnel</div>
                <p class="text-xs text-slate-600 dark:text-slate-400 leading-relaxed">
                    Masuk menu <strong>Zero Trust &gt; Networks &gt; Tunnels</strong>, klik <em>Create a Tunnel</em> &gt; pilih <em>Cloudflared</em>.
                </p>
            </div>

            <div class="p-3.5 rounded-xl bg-slate-50 dark:bg-slate-800/50 border border-slate-200 dark:border-slate-700/60 space-y-1.5">
                <div class="font-bold text-up-primary">3. Hubungkan Hostname</div>
                <p class="text-xs text-slate-600 dark:text-slate-400 leading-relaxed">
                    Di tab <strong>Public Hostname</strong>: isi Subdomain (misal <code class="text-slate-900 dark:text-white font-mono">pos</code>), Service: <code class="text-slate-900 dark:text-white font-mono">HTTP</code>, URL: <code class="text-slate-900 dark:text-white font-mono">localhost:1741</code>.
                </p>
            </div>

            <div class="p-3.5 rounded-xl bg-slate-50 dark:bg-slate-800/50 border border-slate-200 dark:border-slate-700/60 space-y-1.5">
                <div class="font-bold text-up-primary">4. Tempel Token</div>
                <p class="text-xs text-slate-600 dark:text-slate-400 leading-relaxed">
                    Salin Token Tunnel dari Cloudflare, masukkan ke formulir di atas, lalu klik <strong>Aktifkan Mode Online</strong>.
                </p>
            </div>
        </div>
    </x-ui.card>

    @if(!empty($networkStatus['is_online']))
    <div class="p-5 rounded-2xl bg-amber-500/5 border border-amber-500/20 flex flex-col sm:flex-row items-start sm:items-center justify-between gap-4">
        <div class="space-y-1">
            <div class="font-bold text-xs text-amber-700 dark:text-amber-300">
                Kembalikan Server ke Mode Jaringan Lokal (LAN Offline)
            </div>
            <p class="text-xs text-slate-600 dark:text-slate-400 leading-relaxed">
                Jika Anda ingin menonaktifkan akses internet dan mengembalikan sistem hanya untuk kasir di toko lokal.
            </p>
        </div>
        <x-ui.button type="button"
                     variant="secondary"
                     wire:click="kembalikanKeLan"
                     wire:confirm="Apakah Anda yakin ingin mengembalikan server ke Mode Offline / LAN Lokal?"
                     class="shrink-0 text-xs">
            Kembalikan ke Mode LAN Saja
        </x-ui.button>
    </div>
    @endif
</div>
@endif
