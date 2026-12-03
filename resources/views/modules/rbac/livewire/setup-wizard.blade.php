<div class="ui-v2 max-w-5xl mx-auto px-3 py-4 sm:px-6 sm:py-6 space-y-4 sm:space-y-6">
    {{-- Header & Stepper --}}
    <x-ui.card>
        <div class="flex flex-col md:flex-row md:items-center justify-between gap-3 sm:gap-4 mb-4 sm:mb-6">
            <div class="min-w-0">
                <x-ui.badge variant="info">Inisialisasi Sistem Baru</x-ui.badge>
                <h1 class="text-lg sm:text-2xl font-bold text-slate-900 dark:text-white mt-1.5 sm:mt-2 truncate sm:whitespace-normal">
                    Setup Wizard Toko &amp; Operasional
                </h1>
                <p class="text-xs sm:text-sm text-slate-500 dark:text-slate-400 mt-1 line-clamp-2 sm:line-clamp-none">
                    Konfigurasi data awal pasca-instalasi atau factory reset agar aplikasi langsung siap digunakan bertransaksi.
                </p>
            </div>
            @if($isAlreadyCompleted)
                <div class="self-start md:self-auto px-3 py-1.5 sm:py-2 rounded-xl bg-emerald-500/10 border border-emerald-500/20 text-emerald-700 dark:text-emerald-300 text-xs flex items-center gap-2 shrink-0">
                    <svg class="w-4 h-4 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"/></svg>
                    <span>Setup awal sudah aktif</span>
                </div>
            @endif
        </div>

        {{-- Progress Steps --}}
        <div class="flex items-center gap-2 overflow-x-auto pb-2 sm:pb-0 sm:grid sm:grid-cols-6 scrollbar-none snap-x touch-pan-x -mx-1 px-1">
            @php
                $steps = [
                    1 => ['no' => '1', 'title' => 'Profil Toko'],
                    2 => ['no' => '2', 'title' => 'Modal Awal'],
                    3 => ['no' => '3', 'title' => 'Akun Staf'],
                    4 => ['no' => '4', 'title' => 'Migrasi Produk'],
                    5 => ['no' => '5', 'title' => 'Hardware POS'],
                    6 => ['no' => '6', 'title' => 'Aktivasi'],
                ];
            @endphp
            @foreach($steps as $idx => $s)
                <button
                    type="button"
                    wire:click="goToStep({{ $idx }})"
                    class="shrink-0 w-32 sm:w-auto p-2.5 rounded-xl border text-left transition-colors cursor-pointer snap-start {{ $currentStep === $idx ? 'bg-indigo-500/10 border-indigo-500 text-indigo-600 dark:text-indigo-400' : ($currentStep > $idx ? 'bg-emerald-500/10 border-emerald-500/30 text-emerald-700 dark:text-emerald-300' : 'bg-slate-50 dark:bg-slate-800/50 border-slate-200 dark:border-slate-700 text-slate-600 dark:text-slate-400') }}"
                >
                    <div class="flex items-center gap-2">
                        <span class="w-5 h-5 rounded-full shrink-0 flex items-center justify-center text-xs font-bold {{ $currentStep === $idx ? 'bg-indigo-600 text-white' : ($currentStep > $idx ? 'bg-emerald-600 text-white' : 'bg-slate-200 dark:bg-slate-700 text-slate-700 dark:text-slate-300') }}">
                            @if($currentStep > $idx)
                                <svg class="w-3 h-3" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M5 13l4 4L19 7"/></svg>
                            @else
                                {{ $s['no'] }}
                            @endif
                        </span>
                        <span class="text-xs font-semibold truncate">{{ $s['title'] }}</span>
                    </div>
                </button>
            @endforeach
        </div>
    </x-ui.card>

    {{-- Penjelasan peran & progres tarik data awal --}}
    <div class="p-4 sm:p-5 rounded-xl border border-indigo-500/25 bg-indigo-500/5 space-y-2">
        <p class="text-xs sm:text-sm font-bold text-slate-900 dark:text-white">
            Mesin ini disiapkan sebagai <span class="text-indigo-600 dark:text-indigo-400">CLIENT toko fisik (primary_store)</span>
        </p>
        <p class="text-xs text-slate-600 dark:text-slate-300 leading-relaxed">
            Installer <strong>TIDAK menjalankan seeder</strong>. Yang dibuat lokal hanya struktur database dan
            <strong>satu akun admin</strong>. Master data, riwayat transaksi, dan stok ditarik otomatis dari cloud.
        </p>
        <p class="text-xs text-slate-600 dark:text-slate-300 leading-relaxed">
            <strong class="text-slate-800 dark:text-slate-100">Wajib diisi sebelum tarik data:</strong>
            Remote URL cloud, Shared Secret Key (sama persis dengan cloud), dan Node ID — semuanya ada di menu
            <span class="font-mono text-indigo-600 dark:text-indigo-400">Pengaturan &rarr; Integrasi</span>. Wizard ini mengisi identitas toko,
            domain, akun staf, dan aktivasi.
        </p>
    </div>

    <div
        x-data="{
            p: null,
            timer: null,
            init() { this.load(); this.timer = setInterval(() => this.load(), 3000); },
            async load() {
                try {
                    const r = await fetch('/app/sync/status');
                    const j = await r.json();
                    this.p = j && j.data ? j.data.bootstrap : null;
                    if (this.p && this.p.status !== 'running' && this.timer) {
                        clearInterval(this.timer);
                        this.timer = null;
                    }
                } catch (e) {}
            },
            fmt(s) {
                if (s === null || s === undefined) return 'menghitung...';
                if (s < 60) return s + ' detik';
                return Math.round(s / 60) + ' menit';
            }
        }"
        x-init="init()"
        class="p-4 sm:p-5 rounded-xl bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800"
    >
        <template x-if="p && p.status === 'running'">
            <div class="space-y-2.5">
                <div class="flex items-center justify-between gap-3">
                    <div class="min-w-0">
                        <p class="text-xs sm:text-sm font-bold text-slate-900 dark:text-white">Sedang menarik data dari cloud...</p>
                        <p class="text-xs text-slate-500 dark:text-slate-400 mt-0.5" x-text="p.message"></p>
                    </div>
                    <span class="text-sm font-black text-indigo-600 dark:text-indigo-400 tabular-nums font-mono" x-text="p.percent + '%'"></span>
                </div>
                <div class="w-full h-2.5 rounded-full bg-slate-200 dark:bg-slate-700 overflow-hidden">
                    <div class="h-full rounded-full bg-indigo-600 transition-[width] duration-500" :style="'width: ' + p.percent + '%'"></div>
                </div>
                <div class="grid grid-cols-2 sm:grid-cols-4 gap-2 text-xs">
                    <div class="p-2 rounded-lg bg-slate-50 dark:bg-slate-800/60">
                        <div class="text-slate-500 dark:text-slate-400">Tabel</div>
                        <div class="font-semibold text-slate-900 dark:text-slate-100 truncate" x-text="p.current_table || '-'"></div>
                    </div>
                    <div class="p-2 rounded-lg bg-slate-50 dark:bg-slate-800/60">
                        <div class="text-slate-500 dark:text-slate-400">Baris</div>
                        <div class="font-semibold text-slate-900 dark:text-slate-100 tabular-nums font-mono" x-text="(p.overall_processed || 0).toLocaleString('id-ID') + ' / ' + (p.overall_total || 0).toLocaleString('id-ID')"></div>
                    </div>
                    <div class="p-2 rounded-lg bg-slate-50 dark:bg-slate-800/60">
                        <div class="text-slate-500 dark:text-slate-400">Estimasi sisa</div>
                        <div class="font-semibold text-slate-900 dark:text-slate-100" x-text="fmt(p.eta_seconds)"></div>
                    </div>
                    <div class="p-2 rounded-lg bg-slate-50 dark:bg-slate-800/60">
                        <div class="text-slate-500 dark:text-slate-400">Tabel selesai</div>
                        <div class="font-semibold text-slate-900 dark:text-slate-100 tabular-nums font-mono" x-text="(p.tables_done || 0) + ' / ' + (p.tables_total || 0)"></div>
                    </div>
                </div>
                <p class="text-xs text-slate-500 dark:text-slate-400">
                    Halaman tetap bisa dibuka saat proses berjalan. Jangan tutup/matikan container.
                </p>
            </div>
        </template>
        <template x-if="p && p.status === 'done'">
            <div class="flex items-center gap-2 text-xs text-emerald-600 dark:text-emerald-400 font-semibold">
                <svg class="w-4 h-4 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"/></svg>
                <span>Tarik data awal dari cloud selesai. Silakan lanjutkan wizard.</span>
            </div>
        </template>
        <template x-if="p && p.status === 'failed'">
            <div class="flex items-center gap-2 text-xs text-rose-600 dark:text-rose-400 font-semibold">
                <svg class="w-4 h-4 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/></svg>
                <span x-text="p.message || 'Tarik data gagal.'"></span>
            </div>
        </template>
    </div>

    @if($errorMessage)
        <div class="p-3.5 sm:p-4 rounded-xl bg-rose-500/10 border border-rose-500/30 text-rose-700 dark:text-rose-300 text-xs sm:text-sm flex items-start gap-2.5 sm:gap-3">
            <svg class="w-4 h-4 sm:w-5 sm:h-5 mt-0.5 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4m0 4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
            <div class="break-words">{{ $errorMessage }}</div>
        </div>
    @endif

    {{-- STEP 1: Profil Toko & Cabang --}}
    @if($currentStep === 1)
        <x-ui.card title="Langkah 1: Identitas Toko &amp; Cabang Pusat" subtitle="Sesuaikan nama brand toko fisik dan informasi kontak pada struk transaksi.">
            <div class="grid grid-cols-1 md:grid-cols-2 gap-3 sm:gap-4">
                <div class="md:col-span-2">
                    <label class="block text-xs font-medium text-slate-700 dark:text-slate-300 mb-1">Logo Toko / Brand (Opsional)</label>
                    <div class="flex items-center gap-4 p-3.5 rounded-xl border border-dashed border-slate-300 dark:border-slate-700 bg-slate-50 dark:bg-slate-800/40">
                        <div class="w-16 h-16 rounded-xl border border-slate-200 dark:border-slate-700 flex items-center justify-center overflow-hidden bg-white dark:bg-slate-900 shrink-0 shadow-sm">
                            @if ($logoFile)
                                <img src="{{ $logoFile->temporaryUrl() }}" alt="Preview Logo" class="w-full h-full object-contain p-1">
                            @elseif ($existingLogoUrl)
                                <img src="{{ $existingLogoUrl }}" alt="Logo Toko" class="w-full h-full object-contain p-1">
                            @else
                                <x-ui.logo size="sm" :with-text="false" />
                            @endif
                        </div>
                        <div class="flex-1 min-w-0">
                            <input type="file" wire:model="logoFile" accept="image/png,image/jpeg,image/webp,image/svg+xml" class="text-xs text-slate-600 dark:text-slate-400 file:mr-3 file:py-1.5 file:px-3 file:rounded-lg file:border-0 file:text-xs file:font-semibold file:bg-indigo-500/10 file:text-indigo-600 dark:file:text-indigo-400 hover:file:bg-indigo-500/20 cursor-pointer">
                            <p class="text-xs text-slate-500 dark:text-slate-400 mt-1">PNG, JPG, WebP, atau SVG (Maks. 2MB). Ditampilkan di header POS, struk kasir, dan toko online.</p>
                            @error('logoFile') <span class="text-xs text-rose-600 dark:text-rose-400 block mt-1">{{ $message }}</span> @enderror
                        </div>
                    </div>
                </div>

                <div>
                    <label class="block text-xs font-medium text-slate-700 dark:text-slate-300 mb-1">Nama Toko Fisik <span class="text-rose-500">*</span></label>
                    <input type="text" wire:model="namaToko" class="w-full px-3.5 py-2.5 rounded-lg border border-slate-200 dark:border-slate-700 bg-white dark:bg-slate-950 text-xs sm:text-sm focus:outline-none focus:ring-2 focus:ring-indigo-500 text-slate-900 dark:text-white" placeholder="Contoh: Bremspace Sentral">
                    @error('namaToko') <span class="text-xs text-rose-600 dark:text-rose-400">{{ $message }}</span> @enderror
                </div>

                <div class="space-y-2">
                    <label class="block text-xs font-medium text-slate-700 dark:text-slate-300">
                        Domain Toko / Bisnis <span class="text-rose-500">*</span>
                    </label>
                    <input
                        type="text"
                        wire:model.live.debounce.500ms="domainToko"
                        {{ $belumPunyaDomain ? 'readonly' : '' }}
                        class="w-full px-3.5 py-2.5 rounded-lg border {{ $belumPunyaDomain ? 'border-indigo-500/40 bg-indigo-500/5' : 'border-slate-200 dark:border-slate-700 bg-white dark:bg-slate-950' }} text-xs sm:text-sm font-mono focus:outline-none focus:ring-2 focus:ring-indigo-500 text-slate-900 dark:text-white transition-colors"
                        placeholder="misal: bremspace.id atau pos.toko.com"
                    >
                    @error('domainToko') <span class="text-xs text-rose-600 dark:text-rose-400 block">{{ $message }}</span> @enderror

                    <label class="flex items-start gap-2.5 p-2.5 rounded-xl border border-slate-200 dark:border-slate-700 bg-slate-50 dark:bg-slate-800/40 cursor-pointer select-none">
                        <input type="checkbox" wire:model.live="belumPunyaDomain" class="mt-0.5 rounded border-slate-300 text-indigo-600 focus:ring-indigo-500 cursor-pointer">
                        <div class="text-xs space-y-0.5">
                            <span class="font-semibold text-slate-800 dark:text-slate-200">
                                Saya belum memiliki domain resmi (Gunakan IP server / domain lokal sementara)
                            </span>
                            <p class="text-xs text-slate-500 dark:text-slate-400">
                                Sistem otomatis menggunakan IP host aktif (<code class="font-mono text-indigo-600 dark:text-indigo-400">{{ $serverPublicIp ?: 'toko.local' }}</code>) agar setup dapat langsung dilanjutkan tanpa hambatan.
                            </p>
                        </div>
                    </label>

                    <p class="text-xs text-slate-500 dark:text-slate-400 leading-relaxed">
                        Email staf dan tautan sistem diseragamkan dengan domain ini. <strong>Domain dapat diubah kapan saja</strong> setelah setup selesai melalui menu <strong>Pengaturan &gt; Sistem &amp; Domain</strong>.
                    </p>
                </div>

                @php
                    $cleanDomainCheck = strtolower(trim($domainToko ?? ''));
                    $isLocalOrIp = filter_var($cleanDomainCheck, FILTER_VALIDATE_IP)
                        || in_array($cleanDomainCheck, ['localhost', '127.0.0.1', '::1'], true)
                        || str_ends_with($cleanDomainCheck, '.local')
                        || str_ends_with($cleanDomainCheck, '.lan')
                        || str_ends_with($cleanDomainCheck, '.internal')
                        || str_ends_with($cleanDomainCheck, '.test')
                        || $belumPunyaDomain;
                @endphp

                <div class="md:col-span-2 p-3.5 sm:p-4 rounded-xl border border-slate-200 dark:border-slate-700 bg-slate-50 dark:bg-slate-800/40 space-y-3">
                    <div class="flex items-center justify-between gap-2">
                        <div class="flex items-center gap-2">
                            <svg class="w-4 h-4 text-indigo-600 dark:text-indigo-400" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 10V3L4 14h7v7l9-11h-7z"/></svg>
                            <span class="text-xs font-bold text-slate-900 dark:text-white">Panduan Pointing Domain {{ $isLocalOrIp ? '(Mode IP / Domain Lokal)' : ($isLocalhost ? '(Mode Lokal / Dev)' : '') }}</span>
                        </div>
                        <x-ui.button wire:click="checkDns" wire:loading.attr="disabled" variant="secondary" size="sm">
                            <span wire:loading.remove wire:target="checkDns">Cek Status DNS</span>
                            <span wire:loading wire:target="checkDns">Memeriksa...</span>
                        </x-ui.button>
                    </div>

                    @if ($isLocalOrIp)
                        <div class="p-3 sm:p-3.5 rounded-xl bg-emerald-500/10 border border-emerald-500/30 text-xs text-slate-800 dark:text-slate-200 space-y-2">
                            <div class="font-bold text-emerald-700 dark:text-emerald-300 flex items-center justify-between gap-2 flex-wrap">
                                <span>Mode Akses IP / Domain Lokal Aktif</span>
                                <x-ui.badge variant="success">Langsung Berfungsi</x-ui.badge>
                            </div>
                            <p class="text-xs text-slate-600 dark:text-slate-300 leading-relaxed">
                                Anda menggunakan alamat IP server atau domain internal (<code class="font-mono font-bold text-slate-900 dark:text-white">{{ $domainToko }}</code>). Tidak memerlukan konfigurasi DNS publik di awal dan aplikasi dapat langsung digunakan.
                            </p>
                            <div class="text-xs text-slate-600 dark:text-slate-300 pt-1 border-t border-emerald-500/20">
                                Saat Anda sudah memiliki domain publik resmi nanti, cukup daftarkan A Record ke IP <code class="font-mono font-bold text-slate-900 dark:text-white">{{ $serverPublicIp }}</code> dan perbarui nama domain di menu <strong>Pengaturan &gt; Sistem &amp; Domain</strong>.
                            </div>
                        </div>
                    @elseif ($isLocalhost)
                        <div class="p-2.5 rounded-lg bg-indigo-500/10 border border-indigo-500/20 text-xs text-slate-700 dark:text-slate-300 space-y-1.5">
                            <div class="font-semibold text-indigo-600 dark:text-indigo-400">
                                Terdeteksi Lingkungan Komputer Lokal (Localhost / Dev)
                            </div>
                            <p class="text-xs text-slate-500 dark:text-slate-400">
                                Pada lingkungan lokal, domain tidak diarahkan ke IP publik VPS. Tambahkan baris berikut di file <code class="font-mono text-slate-900 dark:text-white">hosts</code> komputer Anda (<code class="font-mono">/etc/hosts</code> atau <code class="font-mono">C:\Windows\System32\drivers\etc\hosts</code>):
                            </p>
                            <div class="p-2 rounded bg-slate-100 dark:bg-slate-900 font-mono text-xs text-slate-900 dark:text-white select-all border border-slate-200 dark:border-slate-700">
                                127.0.0.1 {{ $domainToko }}
                            </div>
                            <p class="text-xs text-slate-500 dark:text-slate-400">
                                Atau gunakan tunnel seperti Cloudflare Tunnel / Ngrok jika ingin domain publik mengarah ke localhost.
                            </p>
                        </div>
                    @else
                        <p class="text-xs text-slate-500 dark:text-slate-400">
                            Arahkan DNS domain Anda di penyedia domain dengan data berikut:
                        </p>
                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-2 text-xs">
                            <div class="p-2.5 rounded-lg border border-slate-200 dark:border-slate-700 bg-white dark:bg-slate-900">
                                <span class="text-xs text-slate-400 uppercase tracking-wider block">Tipe Record</span>
                                <span class="font-bold font-mono text-slate-900 dark:text-white">A Record</span>
                                <span class="text-xs text-slate-500 block mt-0.5">Host: <code class="text-indigo-600 dark:text-indigo-400 font-mono">@</code> atau domain utama</span>
                            </div>
                            <div class="p-2.5 rounded-lg border border-slate-200 dark:border-slate-700 bg-white dark:bg-slate-900">
                                <span class="text-xs text-slate-400 uppercase tracking-wider block">Target IP Publik Server</span>
                                <span class="font-bold font-mono text-slate-900 dark:text-white">{{ $serverPublicIp }}</span>
                                <span class="text-xs text-slate-500 block mt-0.5">Point A Record ke IP server ini</span>
                            </div>
                        </div>
                    @endif

                    @if (! $isLocalOrIp)
                        @if ($dnsStatus === 'matched')
                            <div class="p-2.5 rounded-lg bg-emerald-500/10 border border-emerald-500/20 text-emerald-700 dark:text-emerald-300 text-xs">
                                DNS terhubung sempurna! Domain <strong>{{ $domainToko }}</strong> sudah mengarah ke server ini ({{ $dnsResolvedIp }}).
                            </div>
                        @elseif ($dnsStatus === 'different_ip')
                            <div class="p-2.5 rounded-lg bg-amber-500/10 border border-amber-500/20 text-amber-700 dark:text-amber-300 text-xs">
                                Domain terdeteksi mengarah ke IP <strong>{{ $dnsResolvedIp }}</strong> (bukan {{ $serverPublicIp }}). Ubah A record di DNS registrar Anda.
                            </div>
                        @elseif ($dnsStatus === 'unresolved')
                            <div class="p-2.5 rounded-lg bg-rose-500/10 border border-rose-500/20 text-rose-700 dark:text-rose-300 text-xs">
                                DNS belum terdeteksi aktif untuk {{ $domainToko }}. Propagasi DNS biasanya memerlukan waktu 5-30 menit.
                            </div>
                        @elseif ($dnsStatus === 'empty')
                            <div class="p-2.5 rounded-lg bg-rose-500/10 border border-rose-500/20 text-rose-700 dark:text-rose-300 text-xs">
                                Masukkan nama domain terlebih dahulu untuk memeriksa status pointing DNS.
                            </div>
                        @endif
                    @endif
                </div>

                <div>
                    <label class="block text-xs font-medium text-slate-700 dark:text-slate-300 mb-1">Nama Cabang Utama <span class="text-rose-500">*</span></label>
                    <input type="text" wire:model="namaCabang" class="w-full px-3.5 py-2.5 rounded-lg border border-slate-200 dark:border-slate-700 bg-white dark:bg-slate-950 text-xs sm:text-sm focus:outline-none focus:ring-2 focus:ring-indigo-500 text-slate-900 dark:text-white" placeholder="Contoh: Cabang Pusat">
                    @error('namaCabang') <span class="text-xs text-rose-600 dark:text-rose-400">{{ $message }}</span> @enderror
                </div>

                <div>
                    <label class="block text-xs font-medium text-slate-700 dark:text-slate-300 mb-1">No. WhatsApp / Telepon Toko</label>
                    <input type="text" wire:model="teleponToko" class="w-full px-3.5 py-2.5 rounded-lg border border-slate-200 dark:border-slate-700 bg-white dark:bg-slate-950 text-xs sm:text-sm focus:outline-none focus:ring-2 focus:ring-indigo-500 text-slate-900 dark:text-white" placeholder="Contoh: 081234567890">
                    @error('teleponToko') <span class="text-xs text-rose-600 dark:text-rose-400">{{ $message }}</span> @enderror
                </div>

                <div>
                    <label class="block text-xs font-medium text-slate-700 dark:text-slate-300 mb-1">Header Struk Kasir <span class="text-rose-500">*</span></label>
                    <input type="text" wire:model="strukHeader" class="w-full px-3.5 py-2.5 rounded-lg border border-slate-200 dark:border-slate-700 bg-white dark:bg-slate-950 text-xs sm:text-sm focus:outline-none focus:ring-2 focus:ring-indigo-500 text-slate-900 dark:text-white" placeholder="Contoh: BREMSPACE">
                    @error('strukHeader') <span class="text-xs text-rose-600 dark:text-rose-400">{{ $message }}</span> @enderror
                </div>

                <div class="md:col-span-2">
                    <label class="block text-xs font-medium text-slate-700 dark:text-slate-300 mb-1">Alamat Lengkap Toko</label>
                    <textarea wire:model="alamatToko" rows="2" class="w-full px-3.5 py-2.5 rounded-lg border border-slate-200 dark:border-slate-700 bg-white dark:bg-slate-950 text-xs sm:text-sm focus:outline-none focus:ring-2 focus:ring-indigo-500 text-slate-900 dark:text-white" placeholder="Jl. Raya Utama No. 123..."></textarea>
                    @error('alamatToko') <span class="text-xs text-rose-600 dark:text-rose-400">{{ $message }}</span> @enderror
                </div>

                <div>
                    <label class="block text-xs font-medium text-slate-700 dark:text-slate-300 mb-1">Slogan / Subtitle Struk</label>
                    <input type="text" wire:model="strukSlogan" class="w-full px-3.5 py-2.5 rounded-lg border border-slate-200 dark:border-slate-700 bg-white dark:bg-slate-950 text-xs sm:text-sm focus:outline-none focus:ring-2 focus:ring-indigo-500 text-slate-900 dark:text-white" placeholder="Pusat Sparepart & Servis Gadget">
                </div>

                <div>
                    <label class="block text-xs font-medium text-slate-700 dark:text-slate-300 mb-1">Catatan Kaki (Footer Struk)</label>
                    <input type="text" wire:model="strukFooter" class="w-full px-3.5 py-2.5 rounded-lg border border-slate-200 dark:border-slate-700 bg-white dark:bg-slate-950 text-xs sm:text-sm focus:outline-none focus:ring-2 focus:ring-indigo-500 text-slate-900 dark:text-white" placeholder="Terima kasih atas kunjungan Anda!">
                </div>
            </div>
        </x-ui.card>
    @endif

    {{-- STEP 2: Modal Kas & Bank Awal --}}
    @if($currentStep === 2)
        <x-ui.card title="Langkah 2: Saldo Kas &amp; Bank Pembukaan Toko" subtitle="Inisialisasi uang tunai brankas dan saldo rekening operasional awal. Jurnal akuntansi double-entry otomatis dibentuk.">
            <div class="space-y-4">
                <div class="grid grid-cols-1 md:grid-cols-2 gap-3 sm:gap-4">
                    <div>
                        <label class="block text-xs font-medium text-slate-700 dark:text-slate-300 mb-1">Kas Tunai Toko (Akun 110-01)</label>
                        <div class="relative">
                            <span class="absolute inset-y-0 left-0 pl-3 flex items-center text-xs font-bold text-slate-500">Rp</span>
                            <input type="number" wire:model.live="saldoKas" class="w-full pl-10 pr-3.5 py-2.5 rounded-lg border border-slate-200 dark:border-slate-700 bg-white dark:bg-slate-950 text-xs sm:text-sm font-semibold tabular-nums font-mono focus:outline-none focus:ring-2 focus:ring-indigo-500 text-slate-900 dark:text-white" min="0" step="1000">
                        </div>
                        <span class="text-xs text-slate-500 dark:text-slate-400 mt-1 block tabular-nums font-mono">Terbilang: Rp {{ number_format($kasNominal, 0, ',', '.') }}</span>
                    </div>

                    <div>
                        <label class="block text-xs font-medium text-slate-700 dark:text-slate-300 mb-1">Saldo Bank Operasional (Akun 110-02)</label>
                        <div class="relative">
                            <span class="absolute inset-y-0 left-0 pl-3 flex items-center text-xs font-bold text-slate-500">Rp</span>
                            <input type="number" wire:model.live="saldoBank" class="w-full pl-10 pr-3.5 py-2.5 rounded-lg border border-slate-200 dark:border-slate-700 bg-white dark:bg-slate-950 text-xs sm:text-sm font-semibold tabular-nums font-mono focus:outline-none focus:ring-2 focus:ring-indigo-500 text-slate-900 dark:text-white" min="0" step="1000">
                        </div>
                        <span class="text-xs text-slate-500 dark:text-slate-400 mt-1 block tabular-nums font-mono">Terbilang: Rp {{ number_format($bankNominal, 0, ',', '.') }}</span>
                    </div>

                    <div>
                        <label class="block text-xs font-medium text-slate-700 dark:text-slate-300 mb-1">Tanggal Cut-off Pembukuan <span class="text-rose-500">*</span></label>
                        <input type="date" wire:model="tanggalModal" class="w-full px-3.5 py-2.5 rounded-lg border border-slate-200 dark:border-slate-700 bg-white dark:bg-slate-950 text-xs sm:text-sm focus:outline-none focus:ring-2 focus:ring-indigo-500 text-slate-900 dark:text-white">
                    </div>

                    <div>
                        <label class="block text-xs font-medium text-slate-700 dark:text-slate-300 mb-1">Keterangan Jurnal</label>
                        <input type="text" wire:model="keteranganModal" class="w-full px-3.5 py-2.5 rounded-lg border border-slate-200 dark:border-slate-700 bg-white dark:bg-slate-950 text-xs sm:text-sm focus:outline-none focus:ring-2 focus:ring-indigo-500 text-slate-900 dark:text-white">
                    </div>
                </div>

                <div class="p-3 sm:p-4 rounded-xl bg-slate-50 dark:bg-slate-800/40 border border-slate-200 dark:border-slate-700 space-y-2">
                    <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-1 text-xs font-bold text-slate-800 dark:text-slate-200">
                        <span>Pratinjau Jurnal Pembuka:</span>
                        <span class="text-indigo-600 dark:text-indigo-400 font-semibold tabular-nums font-mono">Total Modal: Rp {{ number_format($totalModalNominal, 0, ',', '.') }}</span>
                    </div>
                    <div class="text-xs text-slate-600 dark:text-slate-400 font-mono space-y-1 overflow-x-auto pb-1">
                        @if($kasNominal > 0)
                            <div>[Debit] 110-01 Kas &mdash; Rp {{ number_format($kasNominal, 0, ',', '.') }}</div>
                        @endif
                        @if($bankNominal > 0)
                            <div>[Debit] 110-02 Bank &mdash; Rp {{ number_format($bankNominal, 0, ',', '.') }}</div>
                        @endif
                        <div>[Kredit] 310-01 Modal Pemilik &mdash; Rp {{ number_format($totalModalNominal, 0, ',', '.') }}</div>
                    </div>
                    <label class="flex items-start sm:items-center gap-2 mt-3 cursor-pointer pt-2 border-t border-slate-200 dark:border-slate-700">
                        <input type="checkbox" wire:model="buatJurnalModal" class="mt-0.5 sm:mt-0 rounded border-slate-300 text-indigo-600 focus:ring-indigo-500 shrink-0">
                        <span class="text-xs text-slate-700 dark:text-slate-300">Posting jurnal saldo awal kas &amp; bank ini secara otomatis saat aktivasi</span>
                    </label>
                </div>
            </div>
        </x-ui.card>
    @endif

    {{-- STEP 3: Akun & Keamanan Staf --}}
    @if($currentStep === 3)
        <x-ui.card title="Langkah 3: Akun Staf &amp; Ganti Sandi Bawaan" subtitle="Amankan sistem dengan mengganti password default (Password123!) dan sesuaikan nama staf operasional.">
            <div class="space-y-4">
                <div class="p-3.5 sm:p-4 rounded-xl border border-indigo-500/20 bg-indigo-500/5 space-y-3">
                    <div class="flex flex-wrap items-center gap-2">
                        <span class="w-2 h-2 rounded-full bg-indigo-500 shrink-0"></span>
                        <h3 class="text-xs sm:text-sm font-bold text-slate-900 dark:text-white">Super Administrator / Owner</h3>
                        <span class="text-xs text-slate-500 font-mono break-all">({{ $superAdminEmail }})</span>
                    </div>
                    <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-4 gap-2.5 sm:gap-3">
                        <div>
                            <label class="block text-xs font-medium text-slate-700 dark:text-slate-300 mb-1">Nama Pemilik / Admin</label>
                            <input type="text" wire:model="superAdminNama" class="w-full px-3 py-2 rounded-lg border border-slate-200 dark:border-slate-700 bg-white dark:bg-slate-950 text-xs sm:text-sm text-slate-900 dark:text-white">
                            @error('superAdminNama') <span class="text-xs text-rose-600 dark:text-rose-400">{{ $message }}</span> @enderror
                        </div>
                        <div>
                            <label class="block text-xs font-medium text-slate-700 dark:text-slate-300 mb-1">Email Login Admin</label>
                            <input type="email" wire:model="superAdminEmail" class="w-full px-3 py-2 rounded-lg border border-slate-200 dark:border-slate-700 bg-white dark:bg-slate-950 text-xs sm:text-sm text-slate-900 dark:text-white">
                            @error('superAdminEmail') <span class="text-xs text-rose-600 dark:text-rose-400">{{ $message }}</span> @enderror
                        </div>
                        <div>
                            <label class="block text-xs font-medium text-slate-700 dark:text-slate-300 mb-1">Sandi Baru (Kosongkan jika tetap)</label>
                            <input type="password" wire:model="superAdminPassword" class="w-full px-3 py-2 rounded-lg border border-slate-200 dark:border-slate-700 bg-white dark:bg-slate-950 text-xs sm:text-sm text-slate-900 dark:text-white" placeholder="Minimal 8 karakter">
                            @error('superAdminPassword') <span class="text-xs text-rose-600 dark:text-rose-400">{{ $message }}</span> @enderror
                        </div>
                        <div>
                            <label class="block text-xs font-medium text-slate-700 dark:text-slate-300 mb-1">Konfirmasi Sandi Baru</label>
                            <input type="password" wire:model="superAdminPasswordConfirmation" class="w-full px-3 py-2 rounded-lg border border-slate-200 dark:border-slate-700 bg-white dark:bg-slate-950 text-xs sm:text-sm text-slate-900 dark:text-white" placeholder="Ulangi sandi baru">
                        </div>
                    </div>
                </div>

                <div class="p-3.5 sm:p-4 rounded-xl border border-slate-200 dark:border-slate-700 bg-slate-50 dark:bg-slate-800/40 space-y-3">
                    <div class="flex flex-wrap items-center gap-2">
                        <span class="w-2 h-2 rounded-full bg-emerald-500 shrink-0"></span>
                        <h3 class="text-xs sm:text-sm font-bold text-slate-900 dark:text-white">Akun Kasir Utama</h3>
                        <span class="text-xs text-slate-500 font-mono break-all">({{ $kasirEmail }})</span>
                    </div>
                    <div class="grid grid-cols-1 md:grid-cols-3 gap-2.5 sm:gap-3">
                        <div>
                            <label class="block text-xs font-medium text-slate-700 dark:text-slate-300 mb-1">Nama Staf Kasir</label>
                            <input type="text" wire:model="kasirNama" class="w-full px-3 py-2 rounded-lg border border-slate-200 dark:border-slate-700 bg-white dark:bg-slate-950 text-xs sm:text-sm text-slate-900 dark:text-white">
                            @error('kasirNama') <span class="text-xs text-rose-600 dark:text-rose-400">{{ $message }}</span> @enderror
                        </div>
                        <div>
                            <label class="block text-xs font-medium text-slate-700 dark:text-slate-300 mb-1">Email Login Kasir</label>
                            <input type="email" wire:model="kasirEmail" class="w-full px-3 py-2 rounded-lg border border-slate-200 dark:border-slate-700 bg-white dark:bg-slate-950 text-xs sm:text-sm text-slate-900 dark:text-white">
                            @error('kasirEmail') <span class="text-xs text-rose-600 dark:text-rose-400">{{ $message }}</span> @enderror
                        </div>
                        <div>
                            <label class="block text-xs font-medium text-slate-700 dark:text-slate-300 mb-1">Sandi Kasir (Kosongkan jika tetap)</label>
                            <input type="password" wire:model="kasirPassword" class="w-full px-3 py-2 rounded-lg border border-slate-200 dark:border-slate-700 bg-white dark:bg-slate-950 text-xs sm:text-sm text-slate-900 dark:text-white" placeholder="Sandi login kasir">
                            @error('kasirPassword') <span class="text-xs text-rose-600 dark:text-rose-400">{{ $message }}</span> @enderror
                        </div>
                    </div>
                </div>

                <div class="p-3.5 sm:p-4 rounded-xl border border-slate-200 dark:border-slate-700 bg-slate-50 dark:bg-slate-800/40 space-y-3">
                    <div class="flex flex-wrap items-center gap-2">
                        <span class="w-2 h-2 rounded-full bg-amber-500 shrink-0"></span>
                        <h3 class="text-xs sm:text-sm font-bold text-slate-900 dark:text-white">Akun Teknisi Servis</h3>
                        <span class="text-xs text-slate-500 font-mono break-all">({{ $teknisiEmail }})</span>
                    </div>
                    <div class="grid grid-cols-1 md:grid-cols-3 gap-2.5 sm:gap-3">
                        <div>
                            <label class="block text-xs font-medium text-slate-700 dark:text-slate-300 mb-1">Nama Teknisi</label>
                            <input type="text" wire:model="teknisiNama" class="w-full px-3 py-2 rounded-lg border border-slate-200 dark:border-slate-700 bg-white dark:bg-slate-950 text-xs sm:text-sm text-slate-900 dark:text-white">
                            @error('teknisiNama') <span class="text-xs text-rose-600 dark:text-rose-400">{{ $message }}</span> @enderror
                        </div>
                        <div>
                            <label class="block text-xs font-medium text-slate-700 dark:text-slate-300 mb-1">Email Login Teknisi</label>
                            <input type="email" wire:model="teknisiEmail" class="w-full px-3 py-2 rounded-lg border border-slate-200 dark:border-slate-700 bg-white dark:bg-slate-950 text-xs sm:text-sm text-slate-900 dark:text-white">
                            @error('teknisiEmail') <span class="text-xs text-rose-600 dark:text-rose-400">{{ $message }}</span> @enderror
                        </div>
                        <div>
                            <label class="block text-xs font-medium text-slate-700 dark:text-slate-300 mb-1">Sandi Teknisi (Kosongkan jika tetap)</label>
                            <input type="password" wire:model="teknisiPassword" class="w-full px-3 py-2 rounded-lg border border-slate-200 dark:border-slate-700 bg-white dark:bg-slate-950 text-xs sm:text-sm text-slate-900 dark:text-white" placeholder="Sandi login teknisi">
                            @error('teknisiPassword') <span class="text-xs text-rose-600 dark:text-rose-400">{{ $message }}</span> @enderror
                        </div>
                    </div>
                </div>
            </div>
        </x-ui.card>
    @endif

    {{-- STEP 4: Migrasi Produk & Stok Awal --}}
    @if($currentStep === 4)
        <x-ui.card title="Langkah 4: Migrasi Data Produk &amp; Stok Fisik (Opsional)" subtitle="Pindahkan katalog SKU dan stok awal dari aplikasi lama atau file Excel kustom. Jika toko baru, Anda dapat melewati langkah ini.">
            <x-slot:action>
                <x-ui.button wire:click="downloadTemplate" variant="secondary" size="sm">
                    Unduh Template Excel
                </x-ui.button>
            </x-slot:action>

            <div class="space-y-4">
                @if(! $isCustomMapping && ! $sudahPreview)
                    <div class="p-4 sm:p-6 border-2 border-dashed border-slate-300 dark:border-slate-700 rounded-xl text-center space-y-2.5 sm:space-y-3 bg-slate-50 dark:bg-slate-800/30">
                        <svg class="w-8 h-8 sm:w-10 sm:h-10 mx-auto text-slate-400" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M7 16a4 4 0 01-.88-7.903A5 5 0 1115.9 6L16 6a5 5 0 011 9.9M15 13l-3-3m0 0l-3 3m3-3v12"/></svg>
                        <div class="text-xs sm:text-sm font-medium text-slate-800 dark:text-slate-200">
                            Pilih file migrasi produk (.xlsx, .xls, .csv)
                        </div>
                        <p class="text-xs text-slate-500 dark:text-slate-400">Maksimal 25MB. Sistem otomatis mendeteksi format template standar, SidRetail, maupun format Excel kustom Anda.</p>
                        <div class="pt-1 sm:pt-2 overflow-hidden">
                            <input type="file" wire:model="fileMigrasi" accept=".xlsx,.xls,.csv" class="max-w-full text-xs text-slate-500 file:mr-2 sm:file:mr-4 file:py-2 file:px-4 file:rounded-lg file:border-0 file:text-xs file:font-semibold file:bg-indigo-600 file:text-white hover:file:bg-indigo-700 cursor-pointer">
                        </div>
                        <div wire:loading wire:target="fileMigrasi" class="text-xs text-indigo-600 dark:text-indigo-400 font-semibold mt-2">
                            Mengunggah dan menganalisis file...
                        </div>
                    </div>
                @elseif($isCustomMapping && ! $sudahPreview)
                    @php
                        $targetOptions = [
                            'Kolom Utama (Wajib)' => [
                                'nama' => 'Nama Produk / Sparepart [Wajib]',
                                'harga_jual' => 'Harga Jual (Retail / Eceran) [Wajib]',
                                'sku' => 'Kode SKU / Part Number [Wajib / Auto]',
                            ],
                            'Harga & Nilai' => [
                                'harga_beli' => 'Harga Beli (Modal / HPP)',
                                'harga_reseller' => 'Harga Reseller',
                                'harga_agen' => 'Harga Agen / Grosir',
                            ],
                            'Stok & Lokasi Penyimpanan' => [
                                'stok_awal' => 'Stok Awal (Saldo Awal)',
                                'gudang' => 'Gudang Penyimpanan',
                                'rak' => 'Lokasi Rak / Bin',
                                'min_stock' => 'Stok Minimum (Alert Restock)',
                                'reorder_point' => 'Reorder Point (ROP)',
                                'sn' => 'Lacak Serial Number (ya / tidak)',
                            ],
                            'Kategori, Brand & Supplier' => [
                                'satuan' => 'Satuan Unit (pcs, box, set)',
                                'kategori' => 'Kategori Produk',
                                'sub_kategori' => 'Sub Kategori',
                                'brand' => 'Brand / Merk Produk',
                                'kualitas' => 'Kualitas / Grade (Original, OEM)',
                                'kondisi' => 'Kondisi (baru / bekas / oem)',
                                'supplier' => 'Supplier / Pemasok',
                            ],
                            'Kompatibilitas Smartphone' => [
                                'merk_hp' => 'Merk HP / Ponsel',
                                'tipe_hp' => 'Tipe / Model HP Kompatibel',
                                'kompatibilitas_hp' => 'Kompatibilitas HP Bebas',
                                'produk_kompatibel_sku' => 'Produk Kompatibel (Cross-SKU)',
                            ],
                            'Barcode & Lainnya' => [
                                'barcode_1' => 'Barcode Utama',
                                'barcode_2' => 'Barcode 2 (Alternatif)',
                                'barcode_3' => 'Barcode 3',
                                'multi_barcode' => 'Multi Barcode (Pisahkan Koma)',
                                'konversi_satuan' => 'Konversi Multi Satuan',
                                'deskripsi' => 'Deskripsi / Keterangan',
                                'foto_url' => 'URL Foto Produk',
                            ],
                        ];

                        $mappedVals = array_filter(array_values($columnMapping ?? []), fn ($v) => $v !== '' && $v !== null && $v !== 'abaikan');
                        $hasNama = in_array('nama', $mappedVals, true);
                        $hasHarga = in_array('harga_jual', $mappedVals, true);
                        $hasSku = in_array('sku', $mappedVals, true);
                        $totalMapped = count($mappedVals);
                        $totalIgnored = count($customColumns) - $totalMapped;

                        $columnsJson = array_map(fn ($c) => [
                            'key' => $c['key'],
                            'name' => strtolower($c['raw_name']),
                            'letter' => strtolower($c['col_letter']),
                            'index' => $c['index'],
                        ], $customColumns);
                    @endphp

                    <div
                        x-data="{
                            search: '',
                            filterTab: 'semua',
                            columns: {{ Js::from($columnsJson) }},
                            isMatch(name, key, letter, currentVal) {
                                const mapping = ($wire && $wire.columnMapping && $wire.columnMapping[key] !== undefined)
                                    ? $wire.columnMapping[key]
                                    : currentVal;
                                const isMapped = mapping !== '' && mapping !== null && mapping !== 'abaikan';
                                const isWajib = ['nama', 'harga_jual', 'sku'].includes(mapping);

                                if (this.filterTab === 'belum' && isMapped) return false;
                                if (this.filterTab === 'sudah' && !isMapped) return false;
                                if (this.filterTab === 'wajib' && !isWajib) return false;

                                if (this.search && this.search.trim() !== '') {
                                    const q = this.search.toLowerCase().trim();
                                    const text = (name + ' ' + letter + ' ' + key + ' ' + (mapping || '')).toLowerCase();
                                    if (!text.includes(q)) return false;
                                }
                                return true;
                            },
                            get countSemua() { return this.columns.length; },
                            get countBelum() {
                                const mapping = ($wire && $wire.columnMapping) ? $wire.columnMapping : {{ Js::from($columnMapping) }};
                                return this.columns.filter(c => {
                                    const val = mapping[c.key] || '';
                                    return !val || val === 'abaikan';
                                }).length;
                            },
                            get countSudah() {
                                const mapping = ($wire && $wire.columnMapping) ? $wire.columnMapping : {{ Js::from($columnMapping) }};
                                return this.columns.filter(c => {
                                    const val = mapping[c.key] || '';
                                    return val && val !== 'abaikan';
                                }).length;
                            },
                            get countWajib() {
                                const mapping = ($wire && $wire.columnMapping) ? $wire.columnMapping : {{ Js::from($columnMapping) }};
                                return this.columns.filter(c => ['nama', 'harga_jual', 'sku'].includes(mapping[c.key] || '')).length;
                            },
                            get visibleCount() {
                                return this.columns.filter(c => {
                                    const mapping = ($wire && $wire.columnMapping) ? $wire.columnMapping : {{ Js::from($columnMapping) }};
                                    return this.isMatch(c.name, c.key, c.letter, mapping[c.key] || '');
                                }).length;
                            }
                        }"
                        class="space-y-4 sm:space-y-5"
                    >
                        <div class="p-4 sm:p-5 rounded-xl bg-indigo-500/5 border border-indigo-500/25 space-y-4">
                            <div class="flex flex-col lg:flex-row lg:items-center justify-between gap-4">
                                <div class="space-y-1">
                                    <div class="flex items-center gap-2 flex-wrap">
                                        <h3 class="text-sm sm:text-base font-bold text-slate-900 dark:text-white">Fitur Custom Import Aktif (Pemetaan Kolom)</h3>
                                        <x-ui.badge variant="info">{{ count($customColumns) }} Kolom Terbaca</x-ui.badge>
                                    </div>
                                    <p class="text-xs text-slate-500 dark:text-slate-400 leading-relaxed max-w-3xl">
                                        File Anda memiliki format kustom. Silakan cocokkan tiap kolom file dengan field master produk sistem. Kolom dengan pilihan <strong>Abaikan</strong> akan dilewati otomatis.
                                    </p>
                                </div>

                                @if(isset($gudangList) && count($gudangList) > 0)
                                    <div class="flex items-center justify-between sm:justify-end gap-2.5 bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-700 px-3.5 py-2 rounded-xl shrink-0">
                                        <span class="text-xs text-slate-500 dark:text-slate-400 font-semibold whitespace-nowrap">Gudang Default:</span>
                                        <select wire:model="defaultGudangId" class="text-xs rounded-lg bg-slate-50 dark:bg-slate-800 border border-slate-200 dark:border-slate-700 px-2.5 py-1.5 text-slate-900 dark:text-white font-medium cursor-pointer">
                                            @foreach($gudangList as $g)
                                                <option value="{{ $g->id }}">{{ $g->nama }} ({{ $g->kode }})</option>
                                            @endforeach
                                        </select>
                                    </div>
                                @endif
                            </div>

                            <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3 pt-3 border-t border-indigo-500/15 text-xs">
                                <div class="flex items-center gap-2 flex-wrap">
                                    <span class="text-xs text-slate-500 dark:text-slate-400 font-bold uppercase tracking-wider">Validasi Utama:</span>
                                    <x-ui.badge :variant="$hasNama ? 'success' : 'danger'">Nama Produk (Wajib)</x-ui.badge>
                                    <x-ui.badge :variant="$hasHarga ? 'success' : 'danger'">Harga Jual (Wajib)</x-ui.badge>
                                    <x-ui.badge :variant="$hasSku ? 'success' : 'warning'">{{ $hasSku ? 'SKU Terpetakan' : 'SKU (Auto-Generate)' }}</x-ui.badge>
                                </div>

                                <div class="flex items-center gap-2 flex-wrap">
                                    <span class="text-xs text-slate-500 dark:text-slate-400 mr-1">
                                        <strong class="text-slate-900 dark:text-white">{{ $totalMapped }}</strong> dipetakan, <strong class="text-slate-900 dark:text-white">{{ $totalIgnored }}</strong> diabaikan
                                    </span>
                                    <x-ui.button wire:click="resetCustomMapping" variant="secondary" size="sm">Reset Rekomendasi</x-ui.button>
                                    <x-ui.button wire:click="abaikanSemuaKolom" variant="danger" size="sm">Abaikan Semua</x-ui.button>
                                </div>
                            </div>
                        </div>

                        {{-- Toolbar Filter & Search --}}
                        <div class="p-3.5 sm:p-4 rounded-xl bg-slate-50 dark:bg-slate-800/40 border border-slate-200 dark:border-slate-700 space-y-3">
                            <div class="flex flex-col sm:flex-row items-stretch sm:items-center justify-between gap-3">
                                <div class="relative flex-1 max-w-md">
                                    <input
                                        type="text"
                                        x-model.debounce.100ms="search"
                                        placeholder="Cari kolom file atau target mapping..."
                                        class="w-full px-3 pr-8 py-2 text-xs rounded-lg bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-700 text-slate-900 dark:text-white placeholder-slate-400 focus:outline-none focus:ring-2 focus:ring-indigo-500 min-h-[40px]"
                                    >
                                    <button
                                        x-cloak
                                        x-show="search.length > 0"
                                        @click="search = ''"
                                        type="button"
                                        aria-label="Hapus pencarian"
                                        class="absolute inset-y-0 right-0 pr-2.5 flex items-center text-slate-400 hover:text-slate-700 dark:hover:text-white text-xs cursor-pointer"
                                    >
                                        <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/></svg>
                                    </button>
                                </div>

                                <div class="flex items-center gap-1.5 overflow-x-auto pb-1 sm:pb-0 scrollbar-none">
                                    @foreach(['semua' => ['Semua', 'countSemua'], 'belum' => ['Belum Dipetakan', 'countBelum'], 'sudah' => ['Sudah Dipetakan', 'countSudah'], 'wajib' => ['Wajib', 'countWajib']] as $tabKey => [$tabLabel, $countExpr])
                                        <button
                                            type="button"
                                            @click="filterTab = '{{ $tabKey }}'"
                                            :class="filterTab === '{{ $tabKey }}' ? 'bg-indigo-600 text-white font-bold' : 'bg-white dark:bg-slate-900 text-slate-600 dark:text-slate-300 border border-slate-200 dark:border-slate-700 font-semibold'"
                                            class="px-3 py-1.5 rounded-lg text-xs transition-colors flex items-center gap-1.5 cursor-pointer whitespace-nowrap"
                                        >
                                            <span>{{ $tabLabel }}</span>
                                            <span class="px-1.5 py-0.5 rounded-full text-xs font-mono" x-text="{{ $countExpr }}"></span>
                                        </button>
                                    @endforeach
                                </div>
                            </div>

                            <div class="flex items-center justify-between text-xs text-slate-500 dark:text-slate-400 pt-2 border-t border-slate-200 dark:border-slate-700">
                                <div>
                                    Menampilkan <strong class="text-slate-900 dark:text-white" x-text="visibleCount"></strong> dari <strong class="text-slate-900 dark:text-white" x-text="countSemua"></strong> kolom
                                </div>
                                <div class="flex items-center gap-2 text-xs">
                                    <span class="inline-flex items-center gap-1"><span class="w-2 h-2 rounded-full bg-emerald-500"></span> Aktif</span>
                                    <span class="inline-flex items-center gap-1"><span class="w-2 h-2 rounded-full bg-indigo-500"></span> Wajib</span>
                                </div>
                            </div>
                        </div>

                        <div x-cloak x-show="visibleCount === 0" class="py-10 px-4 text-center rounded-xl bg-slate-50 dark:bg-slate-800/40 border border-dashed border-slate-300 dark:border-slate-700 space-y-3">
                            <h4 class="text-sm font-bold text-slate-900 dark:text-white">Tidak ada kolom yang cocok</h4>
                            <p class="text-xs text-slate-500 dark:text-slate-400 max-w-sm mx-auto">
                                Tidak ditemukan kolom yang cocok dengan kata kunci atau filter yang Anda pilih.
                            </p>
                            <x-ui.button @click="search = ''; filterTab = 'semua'" variant="secondary" size="sm">
                                Reset Pencarian &amp; Filter
                            </x-ui.button>
                        </div>

                        {{-- Mobile Cards --}}
                        <div class="md:hidden space-y-3" x-show="visibleCount > 0">
                            @foreach($customColumns as $col)
                                @php
                                    $selectedTarget = $columnMapping[$col['key']] ?? '';
                                    $isTargetRequired = in_array($selectedTarget, ['sku', 'nama', 'harga_jual'], true);
                                    $isTargetActive = ! empty($selectedTarget);
                                @endphp
                                <div
                                    x-show="isMatch('{{ strtolower(addslashes($col['raw_name'])) }}', '{{ $col['key'] }}', '{{ strtolower($col['col_letter']) }}', '{{ $selectedTarget }}')"
                                    wire:key="card-{{ $col['key'] }}"
                                    class="p-4 rounded-xl border space-y-3 {{ $isTargetRequired ? 'bg-indigo-500/5 border-indigo-500/40' : ($isTargetActive ? 'bg-emerald-500/5 border-emerald-500/30' : 'bg-white dark:bg-slate-900 border-slate-200 dark:border-slate-800') }}"
                                >
                                    <div class="flex items-start justify-between gap-2">
                                        <div class="flex items-center gap-2.5 min-w-0">
                                            <span class="shrink-0 w-8 h-8 rounded-lg font-mono text-xs font-black flex items-center justify-center bg-slate-100 dark:bg-slate-800 text-slate-700 dark:text-slate-200">
                                                {{ $col['col_letter'] }}
                                            </span>
                                            <div class="min-w-0">
                                                <div class="font-bold text-sm text-slate-900 dark:text-white truncate" title="{{ $col['raw_name'] }}">{{ $col['raw_name'] }}</div>
                                                <div class="text-xs text-slate-500 dark:text-slate-400 font-mono">Index #{{ $col['index'] }}</div>
                                            </div>
                                        </div>
                                        <div class="flex items-center gap-1.5 shrink-0">
                                            @if($isTargetRequired)
                                                <x-ui.badge variant="info">Wajib</x-ui.badge>
                                            @elseif($isTargetActive)
                                                <x-ui.badge variant="success">Aktif</x-ui.badge>
                                            @else
                                                <x-ui.badge variant="default">Abaikan</x-ui.badge>
                                            @endif
                                            @if($isTargetActive)
                                                <x-ui.button wire:click="clearColumnMapping('{{ $col['key'] }}')" variant="ghost" size="sm" aria-label="Abaikan kolom ini">
                                                    <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/></svg>
                                                </x-ui.button>
                                            @endif
                                        </div>
                                    </div>

                                    <div class="space-y-1">
                                        <div class="text-xs text-slate-500 dark:text-slate-400 font-semibold uppercase tracking-wider">Contoh Nilai Data:</div>
                                        @if(! empty($col['sample_values']))
                                            <div class="flex items-center gap-1.5 overflow-x-auto pb-1 scrollbar-none">
                                                @foreach($col['sample_values'] as $sample)
                                                    <span class="shrink-0 px-2 py-0.5 rounded bg-slate-100 dark:bg-slate-800 border border-slate-200 dark:border-slate-700 text-xs font-mono text-slate-700 dark:text-slate-300 max-w-[220px] truncate" title="{{ $sample }}">
                                                        {{ $sample }}
                                                    </span>
                                                @endforeach
                                            </div>
                                        @else
                                            <div class="text-xs text-slate-400 italic">(sel kosong / tidak ada sampel)</div>
                                        @endif
                                    </div>

                                    <div class="space-y-1">
                                        <label for="mobile-select-{{ $col['key'] }}" class="text-xs text-slate-500 dark:text-slate-400 font-semibold uppercase tracking-wider">
                                            Petakan ke Kolom Master:
                                        </label>
                                        <select
                                            id="mobile-select-{{ $col['key'] }}"
                                            wire:key="mobile-sel-{{ $col['key'] }}"
                                            wire:model.live="columnMapping.{{ $col['key'] }}"
                                            class="w-full min-h-[44px] text-sm rounded-lg px-3 py-2 border border-slate-200 dark:border-slate-700 bg-white dark:bg-slate-900 text-slate-900 dark:text-white cursor-pointer"
                                        >
                                            <option value="">-- Abaikan Kolom Ini (Tidak Diimpor) --</option>
                                            @foreach($targetOptions as $groupLabel => $opts)
                                                <optgroup label="{{ $groupLabel }}">
                                                    @foreach($opts as $val => $label)
                                                        <option value="{{ $val }}">{{ $label }}</option>
                                                    @endforeach
                                                </optgroup>
                                            @endforeach
                                        </select>
                                    </div>
                                </div>
                            @endforeach
                        </div>

                        {{-- Desktop Table --}}
                        <div class="hidden md:block p-4 rounded-xl bg-slate-50 dark:bg-slate-800/40 border border-slate-200 dark:border-slate-700 space-y-4" x-show="visibleCount > 0">
                            <div class="overflow-x-auto">
                                <table class="w-full text-left text-xs border-collapse">
                                    <thead>
                                        <tr class="border-b border-slate-200 dark:border-slate-700 text-xs text-slate-500 dark:text-slate-400 uppercase tracking-wider">
                                            <th class="py-3 px-3 w-16 text-center">Kolom</th>
                                            <th class="py-3 px-4 w-1/4">Nama Kolom di File</th>
                                            <th class="py-3 px-4 w-1/3">Contoh Nilai Data (Sampel)</th>
                                            <th class="py-3 px-2 w-8 text-center">&rarr;</th>
                                            <th class="py-3 px-4">Dipetakan ke Kolom Master Produk</th>
                                            <th class="py-3 px-3 w-12 text-center">Aksi</th>
                                        </tr>
                                    </thead>
                                    <tbody class="divide-y divide-slate-200 dark:divide-slate-700">
                                        @foreach($customColumns as $col)
                                            @php
                                                $selectedTarget = $columnMapping[$col['key']] ?? '';
                                                $isTargetRequired = in_array($selectedTarget, ['sku', 'nama', 'harga_jual'], true);
                                                $isTargetActive = ! empty($selectedTarget);
                                            @endphp
                                            <tr
                                                x-show="isMatch('{{ strtolower(addslashes($col['raw_name'])) }}', '{{ $col['key'] }}', '{{ strtolower($col['col_letter']) }}', '{{ $selectedTarget }}')"
                                                wire:key="row-{{ $col['key'] }}"
                                                class="hover:bg-slate-100/60 dark:hover:bg-slate-800/60"
                                            >
                                                <td class="py-3 px-3 text-center">
                                                    <span class="inline-flex items-center justify-center min-w-[28px] h-7 px-2 rounded-lg font-mono text-xs font-black bg-slate-200 dark:bg-slate-700 text-slate-800 dark:text-slate-100">
                                                        {{ $col['col_letter'] }}
                                                    </span>
                                                </td>
                                                <td class="py-3 px-4">
                                                    <div class="font-bold text-xs text-slate-900 dark:text-white">{{ $col['raw_name'] }}</div>
                                                    <div class="text-xs text-slate-500 dark:text-slate-400 font-mono mt-0.5">Index #{{ $col['index'] }}</div>
                                                </td>
                                                <td class="py-3 px-4">
                                                    @if(! empty($col['sample_values']))
                                                        <div class="flex flex-wrap gap-1.5 max-h-20 overflow-y-auto">
                                                            @foreach($col['sample_values'] as $sample)
                                                                <span class="px-2 py-0.5 rounded bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-700 text-xs font-mono text-slate-700 dark:text-slate-300 max-w-[200px] truncate" title="{{ $sample }}">
                                                                    {{ $sample }}
                                                                </span>
                                                            @endforeach
                                                        </div>
                                                    @else
                                                        <span class="text-xs text-slate-400 italic">(sel kosong / tidak ada sampel)</span>
                                                    @endif
                                                </td>
                                                <td class="py-3 px-2 text-center text-slate-400 text-sm font-bold">&rarr;</td>
                                                <td class="py-3 px-4">
                                                    <div class="flex items-center gap-2">
                                                        <select
                                                            id="desktop-select-{{ $col['key'] }}"
                                                            wire:key="desktop-sel-{{ $col['key'] }}"
                                                            wire:model.live="columnMapping.{{ $col['key'] }}"
                                                            class="w-full text-xs rounded-lg px-3 py-2 border border-slate-200 dark:border-slate-700 bg-white dark:bg-slate-900 text-slate-900 dark:text-white cursor-pointer"
                                                        >
                                                            <option value="">-- Abaikan Kolom Ini (Tidak Diimpor) --</option>
                                                            @foreach($targetOptions as $groupLabel => $opts)
                                                                <optgroup label="{{ $groupLabel }}">
                                                                    @foreach($opts as $val => $label)
                                                                        <option value="{{ $val }}">{{ $label }}</option>
                                                                    @endforeach
                                                                </optgroup>
                                                            @endforeach
                                                        </select>
                                                        @if($isTargetRequired)
                                                            <x-ui.badge variant="info">Wajib</x-ui.badge>
                                                        @elseif($isTargetActive)
                                                            <x-ui.badge variant="success">Aktif</x-ui.badge>
                                                        @else
                                                            <span class="text-xs text-slate-400 whitespace-nowrap italic px-1">Dilewati</span>
                                                        @endif
                                                    </div>
                                                </td>
                                                <td class="py-3 px-3 text-center">
                                                    @if($isTargetActive)
                                                        <x-ui.button wire:click="clearColumnMapping('{{ $col['key'] }}')" variant="ghost" size="sm" title="Abaikan kolom ini" aria-label="Abaikan kolom ini">
                                                            <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/></svg>
                                                        </x-ui.button>
                                                    @else
                                                        <span class="text-slate-400 text-xs">-</span>
                                                    @endif
                                                </td>
                                            </tr>
                                        @endforeach
                                    </tbody>
                                </table>
                            </div>
                        </div>

                        {{-- Sticky Action Bar (Solid) --}}
                        <div class="sticky bottom-4 z-30 p-3.5 sm:p-4 rounded-xl bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-700 shadow-lg">
                            <div class="flex flex-col sm:flex-row items-center justify-between gap-3 max-w-7xl mx-auto">
                                <div class="flex items-center gap-2 flex-wrap justify-center sm:justify-start w-full sm:w-auto text-xs">
                                    <span class="text-xs font-bold text-slate-500 dark:text-slate-400 uppercase tracking-wider hidden sm:inline">Validasi:</span>
                                    <x-ui.badge :variant="$hasNama ? 'success' : 'danger'">Nama {{ $hasNama ? '' : '[Wajib]' }}</x-ui.badge>
                                    <x-ui.badge :variant="$hasHarga ? 'success' : 'danger'">Harga {{ $hasHarga ? '' : '[Wajib]' }}</x-ui.badge>
                                    <x-ui.badge :variant="$hasSku ? 'success' : 'warning'">SKU {{ $hasSku ? 'OK' : '(Auto)' }}</x-ui.badge>
                                </div>

                                <div class="flex items-center gap-2.5 w-full sm:w-auto justify-end">
                                    <x-ui.button wire:click="resetImport" variant="ghost" class="min-h-[44px]">
                                        &larr; Ganti File
                                    </x-ui.button>
                                    <x-ui.button wire:click="applyCustomMappingAndPreview" wire:loading.attr="disabled" variant="primary" class="flex-1 sm:flex-initial min-h-[44px]">
                                        <span wire:loading.remove wire:target="applyCustomMappingAndPreview">Terapkan Pemetaan &amp; Preview Data &rarr;</span>
                                        <span wire:loading wire:target="applyCustomMappingAndPreview">Menganalisis Kolom...</span>
                                    </x-ui.button>
                                </div>
                            </div>
                        </div>
                    </div>
                @elseif($sudahPreview)
                    <div class="p-4 sm:p-5 rounded-xl bg-emerald-500/10 border border-emerald-500/30 space-y-4">
                        <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-2 border-b border-emerald-500/20 pb-3">
                            <div>
                                <h3 class="text-xs sm:text-sm font-bold text-slate-900 dark:text-white">
                                    File Berhasil Dianalisis &amp; Siap Diimpor
                                </h3>
                                <p class="text-xs text-slate-600 dark:text-slate-300">
                                    {{ $formatMigrasi === 'sid_retail' ? 'Format SidRetail terdeteksi' : ($isCustomMapping ? 'Pemetaan kolom kustom berhasil diterapkan' : 'Format Standar Excel terdeteksi') }}
                                </p>
                            </div>
                            <div class="text-left sm:text-right">
                                <span class="text-xs text-slate-500 dark:text-slate-400 block">Estimasi Nilai Persediaan Awal:</span>
                                <span class="text-xs sm:text-sm font-mono tabular-nums font-bold text-emerald-700 dark:text-emerald-300">Rp {{ number_format($previewSummary['estimasi_nilai'] ?? 0, 0, ',', '.') }}</span>
                            </div>
                        </div>

                        <div class="grid grid-cols-2 sm:grid-cols-4 gap-2.5 text-center text-xs">
                            <div class="p-2.5 rounded-xl bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-700">
                                <div class="text-xs text-slate-500 uppercase tracking-wider">Total Baris File</div>
                                <div class="font-bold text-base text-slate-900 dark:text-white tabular-nums font-mono mt-0.5">{{ $previewSummary['total_baris'] ?? 0 }}</div>
                            </div>
                            <div class="p-2.5 rounded-xl bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-700">
                                <div class="text-xs text-emerald-600 dark:text-emerald-400 uppercase tracking-wider font-semibold">Baris Valid</div>
                                <div class="font-bold text-base text-emerald-600 dark:text-emerald-400 tabular-nums font-mono mt-0.5">{{ $previewSummary['total_valid'] ?? 0 }}</div>
                            </div>
                            <div class="p-2.5 rounded-xl bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-700">
                                <div class="text-xs text-rose-600 dark:text-rose-400 uppercase tracking-wider font-semibold">Peringatan / Dilewati</div>
                                <div class="font-bold text-base text-rose-600 dark:text-rose-400 tabular-nums font-mono mt-0.5">{{ $previewSummary['total_invalid'] ?? 0 }}</div>
                            </div>
                            <div class="p-2.5 rounded-xl bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-700">
                                <div class="text-xs text-slate-500 uppercase tracking-wider">Total SKU Masuk</div>
                                <div class="font-bold text-base text-slate-900 dark:text-white tabular-nums font-mono mt-0.5">{{ $previewSummary['total_sku'] ?? 0 }}</div>
                            </div>
                        </div>

                        <div class="flex flex-col sm:flex-row items-center justify-between gap-2.5 pt-2 border-t border-emerald-500/20">
                            <div class="flex items-center gap-2 w-full sm:w-auto flex-wrap">
                                <x-ui.button wire:click="resetImport" variant="ghost" size="sm">
                                    &larr; Ganti / Upload Ulang File
                                </x-ui.button>
                                @if($isCustomMapping)
                                    <x-ui.button wire:click="backToMapping" variant="secondary" size="sm">
                                        Ubah Pemetaan Kolom
                                    </x-ui.button>
                                @endif
                            </div>
                            <div class="text-xs text-slate-500 dark:text-slate-400 text-center sm:text-right">
                                Data akan otomatis diproses saat Anda menyelesaikan Langkah 6 (Finalisasi).
                            </div>
                        </div>
                    </div>
                @endif

                <div class="flex items-center justify-between pt-1 sm:pt-2">
                    <button type="button" wire:click="lewatiMigrasi" class="text-xs font-medium text-slate-500 hover:text-slate-800 dark:hover:text-slate-200 cursor-pointer underline text-left">
                        Lewati langkah ini (Saya akan input manual nanti via menu WMS) &rarr;
                    </button>
                </div>
            </div>
        </x-ui.card>
    @endif

    {{-- STEP 5: Konfigurasi POS & QRIS --}}
    @if($currentStep === 5)
        <x-ui.card title="Langkah 5: Konfigurasi Kasir POS &amp; Pembayaran QRIS" subtitle="Atur ukuran kertas printer thermal kasir dan sediakan QRIS statis untuk transaksi non-tunai.">
            <div class="space-y-4 sm:space-y-6">
                <div>
                    <label class="block text-xs font-medium text-slate-700 dark:text-slate-300 mb-2">Ukuran Kertas Printer Kasir (Thermal ESC/POS)</label>
                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-2.5 sm:gap-3">
                        <label class="flex items-start sm:items-center gap-3 p-3.5 rounded-xl border cursor-pointer transition-colors {{ $lebarKertas === '58mm' ? 'border-indigo-500 bg-indigo-500/10 text-indigo-700 dark:text-indigo-300' : 'border-slate-200 dark:border-slate-700 text-slate-700 dark:text-slate-300' }}">
                            <input type="radio" wire:model="lebarKertas" value="58mm" class="mt-0.5 sm:mt-0 text-indigo-600 focus:ring-indigo-500 shrink-0">
                            <div class="min-w-0">
                                <div class="text-xs font-bold">58mm (Kompak / Hemat Kertas)</div>
                                <div class="text-xs opacity-80 mt-0.5">Rekomendasi printer thermal Bluetooth / USB standar retail.</div>
                            </div>
                        </label>
                        <label class="flex items-start sm:items-center gap-3 p-3.5 rounded-xl border cursor-pointer transition-colors {{ $lebarKertas === '80mm' ? 'border-indigo-500 bg-indigo-500/10 text-indigo-700 dark:text-indigo-300' : 'border-slate-200 dark:border-slate-700 text-slate-700 dark:text-slate-300' }}">
                            <input type="radio" wire:model="lebarKertas" value="80mm" class="mt-0.5 sm:mt-0 text-indigo-600 focus:ring-indigo-500 shrink-0">
                            <div class="min-w-0">
                                <div class="text-xs font-bold">80mm (Lebar / Standar Enterprise)</div>
                                <div class="text-xs opacity-80 mt-0.5">Struk lebar dengan detail servis, barcode claim garansi lebih leluasa.</div>
                            </div>
                        </label>
                    </div>
                </div>

                <div class="p-3.5 sm:p-4 rounded-xl border border-slate-200 dark:border-slate-700 bg-slate-50 dark:bg-slate-800/40 space-y-3">
                    <div class="flex items-center justify-between gap-3">
                        <div class="min-w-0">
                            <div class="text-xs font-bold text-slate-900 dark:text-white">QRIS Statis Cabang Toko</div>
                            <div class="text-xs text-slate-500 dark:text-slate-400 mt-0.5">Tampilkan QRIS statis di layar kasir untuk mempermudah pembayaran non-tunai.</div>
                        </div>
                        <label class="relative inline-flex items-center cursor-pointer shrink-0">
                            <input type="checkbox" wire:model.live="aktifkanQris" class="sr-only peer">
                            <div class="w-11 h-6 bg-slate-300 dark:bg-slate-700 peer-focus:outline-none rounded-full peer peer-checked:after:translate-x-full peer-checked:after:border-white after:content-[''] after:absolute after:top-[2px] after:left-[2px] after:bg-white after:border-slate-300 after:border after:rounded-full after:h-5 after:w-5 after:transition-transform peer-checked:bg-indigo-600"></div>
                        </label>
                    </div>

                    @if($aktifkanQris)
                        <div class="grid grid-cols-1 md:grid-cols-2 gap-2.5 sm:gap-3 pt-2">
                            <div>
                                <label class="block text-xs font-medium text-slate-700 dark:text-slate-300 mb-1">Nama Merchant QRIS <span class="text-rose-500">*</span></label>
                                <input type="text" wire:model="qrisMerchantName" class="w-full px-3 py-2 rounded-lg border border-slate-200 dark:border-slate-700 bg-white dark:bg-slate-950 text-xs sm:text-sm text-slate-900 dark:text-white" placeholder="Contoh: BREMSPACE OFFICIAL">
                                @error('qrisMerchantName') <span class="text-xs text-rose-600 dark:text-rose-400">{{ $message }}</span> @enderror
                            </div>
                            <div>
                                <label class="block text-xs font-medium text-slate-700 dark:text-slate-300 mb-1">NMID (Opsional)</label>
                                <input type="text" wire:model="qrisNmid" class="w-full px-3 py-2 rounded-lg border border-slate-200 dark:border-slate-700 bg-white dark:bg-slate-950 text-xs sm:text-sm text-slate-900 dark:text-white" placeholder="ID National Merchant">
                            </div>
                            <div class="md:col-span-2">
                                <label class="block text-xs font-medium text-slate-700 dark:text-slate-300 mb-1">Payload Statis EMVCo QRIS <span class="text-rose-500">*</span></label>
                                <textarea wire:model="qrisPayloadStatic" rows="2" class="w-full px-3 py-2 rounded-lg border border-slate-200 dark:border-slate-700 bg-white dark:bg-slate-950 text-xs font-mono text-slate-900 dark:text-white" placeholder="00020101021126600014ID.LINKAJA.WWW..."></textarea>
                                @error('qrisPayloadStatic') <span class="text-xs text-rose-600 dark:text-rose-400">{{ $message }}</span> @enderror
                            </div>
                        </div>
                    @endif
                </div>

                <div class="p-3.5 sm:p-4 rounded-xl border border-slate-200 dark:border-slate-700 bg-slate-50 dark:bg-slate-800/40 flex items-center justify-between gap-3">
                    <div class="min-w-0">
                        <div class="text-xs font-bold text-slate-900 dark:text-white">Perhitungan Pajak PPN ({{ $ppnPersen }}%)</div>
                        <div class="text-xs text-slate-500 dark:text-slate-400 mt-0.5">Aktifkan jika harga penjualan kasir dikenakan pemisahan PPN Keluaran.</div>
                    </div>
                    <label class="relative inline-flex items-center cursor-pointer shrink-0">
                        <input type="checkbox" wire:model="aktifkanPpn" class="sr-only peer">
                        <div class="w-11 h-6 bg-slate-300 dark:bg-slate-700 peer-focus:outline-none rounded-full peer peer-checked:after:translate-x-full peer-checked:after:border-white after:content-[''] after:absolute after:top-[2px] after:left-[2px] after:bg-white after:border-slate-300 after:border after:rounded-full after:h-5 after:w-5 after:transition-transform peer-checked:bg-indigo-600"></div>
                    </label>
                </div>
            </div>
        </x-ui.card>
    @endif

    {{-- STEP 6: Review & Aktivasi --}}
    @if($currentStep === 6)
        <x-ui.card>
            <div class="space-y-4 sm:space-y-6">
                <div class="border-b border-slate-200 dark:border-slate-800 pb-3 sm:pb-4">
                    <x-ui.badge variant="success">Langkah Terakhir · Siap Go-Live</x-ui.badge>
                    <h2 class="text-base sm:text-lg font-bold text-slate-900 dark:text-white mt-1.5 sm:mt-2">Ringkasan Konfigurasi Setup Awal</h2>
                    <p class="text-xs text-slate-500 dark:text-slate-400 mt-0.5">Pastikan seluruh data inisialisasi di bawah sudah sesuai sebelum mengaktifkan sistem.</p>
                </div>

                <div class="grid grid-cols-1 md:grid-cols-2 gap-3 sm:gap-4">
                    <div class="p-3.5 sm:p-4 rounded-xl border border-slate-200 dark:border-slate-700 bg-slate-50 dark:bg-slate-800/40 space-y-1.5">
                        <div class="text-xs font-bold text-slate-500 uppercase tracking-wider">Identitas Toko &amp; Cabang</div>
                        <div class="text-xs sm:text-sm font-semibold text-slate-900 dark:text-white break-words">{{ $namaToko }} ({{ $namaCabang }})</div>
                        <div class="text-xs text-slate-600 dark:text-slate-400 break-words">{{ $alamatToko ?: 'Alamat belum diatur' }}</div>
                        <div class="text-xs text-slate-600 dark:text-slate-400">Telp: {{ $teleponToko ?: '-' }}</div>
                    </div>

                    <div class="p-3.5 sm:p-4 rounded-xl border border-slate-200 dark:border-slate-700 bg-slate-50 dark:bg-slate-800/40 space-y-1.5">
                        <div class="text-xs font-bold text-slate-500 uppercase tracking-wider">Modal Saldo Awal</div>
                        <div class="text-xs sm:text-sm font-semibold text-indigo-600 dark:text-indigo-400 tabular-nums font-mono">Total: Rp {{ number_format($totalModalNominal, 0, ',', '.') }}</div>
                        <div class="text-xs text-slate-600 dark:text-slate-400 tabular-nums font-mono">Kas Tunai: Rp {{ number_format($kasNominal, 0, ',', '.') }}</div>
                        <div class="text-xs text-slate-600 dark:text-slate-400 tabular-nums font-mono">Bank: Rp {{ number_format($bankNominal, 0, ',', '.') }}</div>
                    </div>

                    <div class="p-3.5 sm:p-4 rounded-xl border border-slate-200 dark:border-slate-700 bg-slate-50 dark:bg-slate-800/40 space-y-1.5">
                        <div class="text-xs font-bold text-slate-500 uppercase tracking-wider">Akun Operasional</div>
                        <div class="text-xs text-slate-800 dark:text-slate-200 break-words">Admin: <strong>{{ $superAdminNama }}</strong> <span class="text-slate-500">({{ $superAdminEmail }})</span></div>
                        <div class="text-xs text-slate-800 dark:text-slate-200 break-words">Kasir: <strong>{{ $kasirNama }}</strong> <span class="text-slate-500">({{ $kasirEmail }})</span></div>
                        <div class="text-xs text-slate-800 dark:text-slate-200 break-words">Teknisi: <strong>{{ $teknisiNama }}</strong> <span class="text-slate-500">({{ $teknisiEmail }})</span></div>
                    </div>

                    <div class="p-3.5 sm:p-4 rounded-xl border border-slate-200 dark:border-slate-700 bg-slate-50 dark:bg-slate-800/40 space-y-1.5">
                        <div class="text-xs font-bold text-slate-500 uppercase tracking-wider">Hardware &amp; Migrasi</div>
                        <div class="text-xs text-slate-800 dark:text-slate-200">Printer Thermal: <strong>{{ $lebarKertas }}</strong></div>
                        <div class="text-xs text-slate-800 dark:text-slate-200 break-words">QRIS: <strong>{{ $aktifkanQris ? 'Aktif (' . $qrisMerchantName . ')' : 'Non-aktif' }}</strong></div>
                        <div class="text-xs text-slate-800 dark:text-slate-200 break-words">Katalog Produk: <strong>{{ $sudahPreview ? $previewSummary['total_sku'] . ' SKU siap import' : ($skipMigrasi ? 'Input manual via WMS' : 'Belum diunggah') }}</strong></div>
                    </div>
                </div>

                <div class="pt-3 sm:pt-4 border-t border-slate-200 dark:border-slate-800 flex flex-col-reverse sm:flex-row items-stretch sm:items-center justify-between gap-2.5 sm:gap-4">
                    <x-ui.button wire:click="previousStep" variant="ghost" class="w-full sm:w-auto min-h-[44px]">
                        &larr; Kembali Ubah Data
                    </x-ui.button>
                    <x-ui.button wire:click="selesaikanSetup" wire:loading.attr="disabled" variant="primary" class="w-full sm:w-auto min-h-[44px]">
                        <span wire:loading.remove wire:target="selesaikanSetup">Selesaikan Setup &amp; Mulai Transaksi POS &rarr;</span>
                        <span wire:loading wire:target="selesaikanSetup">Menyimpan &amp; Mengaktifkan Sistem...</span>
                    </x-ui.button>
                </div>
            </div>
        </x-ui.card>
    @endif

    @if($currentStep < 6)
        <div class="flex items-center justify-between pt-1 sm:pt-2 gap-2">
            @if($currentStep > 1)
                <x-ui.button wire:click="previousStep" variant="ghost" class="min-h-[44px]">
                    &larr; Sebelumnya
                </x-ui.button>
            @else
                <div></div>
            @endif

            <x-ui.button wire:click="nextStep" variant="primary" class="min-h-[44px]">
                Langkah {{ $currentStep + 1 }} &rarr;
            </x-ui.button>
        </div>
    @endif
</div>
