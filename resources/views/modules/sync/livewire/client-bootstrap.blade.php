<div
    class="ui-v2 max-w-3xl mx-auto px-3 py-6 sm:px-6 sm:py-10 space-y-4 sm:space-y-6"
    @if($started && ! $syncDone) wire:poll.5s="refreshProgress" @endif
>
    <x-ui.card class="space-y-3 border-up-primary/30">
        <x-ui.badge variant="primary" :dot="false" label="Inisialisasi Client Toko Fisik" />
        <h1 class="text-lg sm:text-2xl font-bold text-up-text">Hubungkan client ke cloud sebelum digunakan</h1>
        <p class="text-xs sm:text-sm text-up-text-secondary leading-relaxed">
            Mesin ini berjalan sebagai <strong class="text-up-text">primary_store</strong>. Sistem <strong class="text-up-text">tidak akan bisa dipakai</strong> sampai
            Shared Secret diverifikasi dan seluruh data (master, transaksi, stok) berhasil ditarik dari cloud Bremspace.
        </p>
    </x-ui.card>

    @if($errorMessage)
        <div class="p-3.5 sm:p-4 rounded-xl bg-red-500/10 border border-red-500/25 text-red-700 dark:text-red-400 text-xs sm:text-sm font-medium" role="alert">
            {{ $errorMessage }}
        </div>
    @endif

    @if(! $started)
        <x-ui.card class="space-y-4">
            <x-ui.input
                type="url"
                wire:model="remoteUrl"
                label="Remote Node Base URL"
                placeholder="https://cloud.bremspace.id"
                hint="Alamat cloud VPS Bremspace. Tanpa https:// koneksi akan ditolak."
                mono
                required
            />

            <x-ui.input
                type="text"
                wire:model="nodeId"
                label="Node ID"
                placeholder="STORE-01"
                mono
                required
            />

            <x-ui.input
                type="password"
                wire:model="secret"
                label="Shared Secret Key (HMAC-SHA256)"
                autocomplete="off"
                placeholder="Salin persis dari cloud"
                hint="Harus sama persis dengan secret di cloud. Jika beda, proses tidak akan dilanjutkan."
                mono
                required
            />

            <x-ui.button variant="primary" size="lg" class="w-full" wire:click="start" target="start">
                <span wire:loading.remove wire:target="start">Simpan Secret &amp; Cek Koneksi</span>
                <span wire:loading wire:target="start">Memverifikasi ke cloud…</span>
            </x-ui.button>
        </x-ui.card>
    @elseif($this->bisaEditSecret())
        <x-ui.card class="space-y-4 border-amber-500/30">
            <div>
                <h2 class="text-sm sm:text-base font-bold text-up-text">Perbarui Shared Secret</h2>
                <p class="text-xs sm:text-sm text-up-text-secondary mt-1 leading-relaxed">
                    Secret lama ditolak cloud (kode beda). Proses sedang berhenti. Masukkan secret yang persis sama dengan cloud, lalu simpan untuk mengulang bootstrap.
                </p>
            </div>

            <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                <x-ui.input
                    type="url"
                    wire:model="remoteUrl"
                    label="Remote URL"
                    placeholder="https://cloud.bremspace.id"
                    mono
                    required
                />

                <x-ui.input
                    type="text"
                    wire:model="nodeId"
                    label="Node ID"
                    placeholder="STORE-01"
                    mono
                    required
                />
            </div>

            <div>
                <button
                    type="button"
                    wire:click="resetFromConfig"
                    wire:loading.attr="disabled"
                    class="text-xs font-semibold text-up-primary hover:underline disabled:opacity-50 cursor-pointer min-h-[36px] inline-flex items-center"
                >
                    Isi ulang dari .env / konfigurasi tersimpan
                </button>
            </div>

            <x-ui.input
                type="password"
                wire:model="secret"
                label="Shared Secret Baru"
                autocomplete="off"
                placeholder="Salin persis dari cloud"
                hint="Case-sensitive. Jangan ada spasi di awal/akhir."
                mono
                required
            />

            <x-ui.button variant="warning" size="lg" class="w-full" wire:click="saveSecret" target="saveSecret">
                <span wire:loading.remove wire:target="saveSecret">Simpan Secret &amp; Cek Koneksi</span>
                <span wire:loading wire:target="saveSecret">Memverifikasi secret…</span>
            </x-ui.button>
        </x-ui.card>
    @elseif($started && $checked)
        <x-ui.card class="space-y-4 border-emerald-500/30">
            <div>
                <h2 class="text-sm sm:text-base font-bold text-up-text">Cek koneksi berhasil</h2>
                <p class="text-xs sm:text-sm text-up-text-secondary mt-0.5">{{ $checkMessage }}</p>
                <p class="text-xs sm:text-sm text-up-text-secondary mt-1 leading-relaxed">
                    Bootstrap belum dijalankan. Periksa dulu Remote URL / Node ID / Secret di bawah, lalu jalankan kalau sudah benar.
                </p>
            </div>

            <div class="grid grid-cols-1 sm:grid-cols-2 gap-3 text-xs">
                <div class="p-3 rounded-xl bg-up-bg-elevated border border-up-border-subtle">
                    <div class="text-up-text-muted">Remote URL</div>
                    <div class="font-mono text-up-text truncate mt-0.5">{{ $remoteUrl }}</div>
                </div>
                <div class="p-3 rounded-xl bg-up-bg-elevated border border-up-border-subtle">
                    <div class="text-up-text-muted">Node ID</div>
                    <div class="font-mono text-up-text truncate mt-0.5">{{ $nodeId }}</div>
                </div>
            </div>

            <div class="space-y-2">
                <x-ui.button variant="primary" size="lg" class="w-full" wire:click="runBootstrap" target="runBootstrap">
                    <span wire:loading.remove wire:target="runBootstrap">Jalankan Bootstrap Sekarang</span>
                    <span wire:loading wire:target="runBootstrap">Menyiapkan antrean…</span>
                </x-ui.button>

                <x-ui.button variant="secondary" size="md" class="w-full" wire:click="checkConnection" target="checkConnection">
                    Cek Ulang Koneksi
                </x-ui.button>
            </div>
        </x-ui.card>
    @endif

    @if($started && ! $checked && ! $this->isRunning() && ! $syncDone && ! $this->bisaEditSecret())
        <x-ui.card class="space-y-3 border-amber-500/30">
            <h2 class="text-sm sm:text-base font-bold text-up-text">Belum dicek</h2>
            <p class="text-xs sm:text-sm text-up-text-secondary">
                Secret tersimpan, tapi koneksi belum diverifikasi. Jalankan cek dulu sebelum menarik data.
            </p>
            <x-ui.button variant="warning" size="lg" class="w-full" wire:click="checkConnection" target="checkConnection">
                Cek Koneksi Cloud
            </x-ui.button>
        </x-ui.card>
    @endif

    @if($started && ! $checked)
        @php
            $percent = max(0, min(100, (int) ($progress['percent'] ?? 0)));
            $scaleX = number_format($percent / 100, 4, '.', '');
        @endphp
        <x-ui.card class="space-y-4">
            <div class="flex items-center justify-between gap-3">
                <div class="min-w-0 flex-1">
                    <h2 class="text-sm sm:text-base font-bold text-up-text">
                        {{ $syncDone ? 'Tarik data selesai' : 'Sedang menarik data dari cloud…' }}
                    </h2>
                    <p class="text-xs sm:text-sm text-up-text-secondary mt-0.5">
                        {{ $progress['message'] ?? 'Menyiapkan proses…' }}
                    </p>
                    @if((int) ($progress['failed_events'] ?? 0) > 0)
                        <p class="text-[11px] font-semibold text-up-red mt-1">
                            {{ (int) $progress['failed_events'] }} event gagal — sedang dicoba ulang otomatis.
                        </p>
                    @endif
                </div>
                <div class="flex items-center gap-2 shrink-0">
                    <span class="text-lg font-bold text-up-primary font-mono tabular-nums">{{ $percent }}%</span>
                    <button type="button"
                            wire:click="refreshProgress"
                            wire:loading.attr="disabled"
                            class="p-2 rounded-lg border border-up-border-subtle text-up-text-secondary hover:text-up-primary hover:border-up-primary/50 transition cursor-pointer disabled:opacity-50"
                            title="Refresh progres"
                            aria-label="Refresh progres">
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 4v5h.582m15.356 2A8.001 8.001 0 004.582 9m0 0H9m11 11v-5h-.581m0 0a8.003 8.003 0 01-15.357-2m15.357 2H15"/></svg>
                    </button>
                </div>
            </div>

            <div class="w-full h-2.5 rounded-full bg-up-bg-elevated border border-up-border-subtle overflow-hidden" role="progressbar" aria-valuenow="{{ $percent }}" aria-valuemin="0" aria-valuemax="100">
                <div
                    class="h-full w-full origin-left rounded-full bg-up-primary transition-transform duration-300 ease-out"
                    style="transform: scaleX({{ $scaleX }})"
                ></div>
            </div>

            <div class="grid grid-cols-2 sm:grid-cols-4 gap-2.5 text-xs">
                <div class="p-3 rounded-xl bg-up-bg-elevated border border-up-border-subtle">
                    <div class="text-up-text-muted">Tabel saat ini</div>
                    <div class="font-semibold font-mono text-up-text truncate mt-0.5">{{ $progress['current_table'] ?? '-' }}</div>
                </div>
                <div class="p-3 rounded-xl bg-up-bg-elevated border border-up-border-subtle">
                    <div class="text-up-text-muted">Baris</div>
                    <div class="font-semibold font-mono text-up-text tabular-nums mt-0.5">
                        {{ number_format((int) ($progress['overall_processed'] ?? 0), 0, ',', '.') }} /
                        {{ number_format((int) ($progress['overall_total'] ?? 0), 0, ',', '.') }}
                    </div>
                </div>
                <div class="p-3 rounded-xl bg-up-bg-elevated border border-up-border-subtle">
                    <div class="text-up-text-muted">Estimasi sisa</div>
                    <div class="font-semibold font-mono tabular-nums text-up-text mt-0.5">
                        @if(($progress['eta_seconds'] ?? null) === null)
                            menghitung…
                        @elseif($progress['eta_seconds'] < 60)
                            {{ (int) $progress['eta_seconds'] }} detik
                        @else
                            {{ (int) round($progress['eta_seconds'] / 60) }} menit
                        @endif
                    </div>
                </div>
                <div class="p-3 rounded-xl bg-up-bg-elevated border border-up-border-subtle">
                    <div class="text-up-text-muted">Tabel selesai</div>
                    <div class="font-semibold font-mono text-up-text tabular-nums mt-0.5">
                        {{ (int) ($progress['tables_done'] ?? 0) }} / {{ (int) ($progress['tables_total'] ?? 0) }}
                    </div>
                </div>
            </div>

            @if($syncDone)
                <x-ui.button :href="route('dashboard')" variant="mint" size="lg" class="w-full">
                    Masuk Dashboard &rarr;
                </x-ui.button>
            @elseif($this->isRunning())
                <p class="text-xs sm:text-sm text-amber-700 dark:text-amber-400">
                    Proses berjalan. Form terkunci — jangan tutup halaman ini. Halaman boleh di-refresh; progres dilanjutkan otomatis sampai bootstrap selesai.
                </p>
            @elseif($this->bisaEditSecret())
                <p class="text-xs sm:text-sm text-up-text-secondary">
                    Perbarui Shared Secret di panel atas untuk mengulang bootstrap.
                </p>
            @elseif(($progress['status'] ?? null) === 'failed')
                <x-ui.button variant="danger" size="lg" class="w-full" wire:click="start" target="start">
                    Simpan &amp; Cek Ulang
                </x-ui.button>
            @else
                <p class="text-xs sm:text-sm text-up-text-secondary">
                    Menyiapkan proses. Jangan tutup halaman ini.
                </p>
            @endif
        </x-ui.card>
    @endif

    <script>
        // Browser mobile sering men-throttle poll saat halaman tidak fokus.
        // Segera sinkronkan progres begitu halaman dibuka kembali.
        document.addEventListener('visibilitychange', function () {
            if (document.hidden || typeof window.Livewire === 'undefined') return;
            var el = document.querySelector('[wire\\:id]');
            if (!el) return;
            var cmp = window.Livewire.find(el.getAttribute('wire:id'));
            if (cmp) cmp.call('refreshProgress');
        });
    </script>
</div>
