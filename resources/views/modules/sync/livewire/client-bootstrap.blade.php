<div class="max-w-3xl mx-auto px-3 py-6 sm:px-6 sm:py-10 space-y-4 sm:space-y-6"
     @if($started && ! $syncDone) wire:poll.5s="refreshProgress" @endif>

    <div class="glass-panel p-4 sm:p-6 rounded-2xl border border-up-primary/30 bg-up-primary/[0.04] space-y-3">
        <span class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-full text-[11px] font-semibold bg-up-primary/15 text-up-primary border border-up-primary/25">
            🏪 Inisialisasi Client Toko Fisik
        </span>
        <h1 class="text-lg sm:text-2xl font-bold text-ink-900 dark:text-white">Hubungkan client ke cloud sebelum digunakan</h1>
        <p class="text-xs sm:text-sm text-ink-500 dark:text-ink-400 leading-relaxed">
            Mesin ini berjalan sebagai <strong>primary_store</strong>. Sistem <strong>tidak akan bisa dipakai</strong> sampai
            Shared Secret diverifikasi dan seluruh data (master, transaksi, stok) berhasil ditarik dari cloud.
        </p>
    </div>

    @if($errorMessage)
        <div class="p-3.5 sm:p-4 rounded-xl bg-up-red/10 border border-up-red/30 text-up-red text-xs sm:text-sm">
            {{ $errorMessage }}
        </div>
    @endif

    @if(! $started)
        <div class="glass-panel p-4 sm:p-6 rounded-2xl border border-ink-200/60 dark:border-white/10 space-y-4">
            <div>
                <label class="block text-xs font-semibold text-ink-300 mb-1.5">Remote Node Base URL *</label>
                <input type="url" wire:model="remoteUrl" placeholder="https://uteparts.id"
                       class="w-full px-3 py-2.5 rounded-xl glass-input text-xs font-mono" />
                <p class="text-[10px] text-ink-400 mt-1">Alamat cloud VPS. Tanpa https:// koneksi akan ditolak.</p>
            </div>

            <div>
                <label class="block text-xs font-semibold text-ink-300 mb-1.5">Node ID *</label>
                <input type="text" wire:model="nodeId" placeholder="STORE-01"
                       class="w-full px-3 py-2.5 rounded-xl glass-input text-xs font-mono" />
            </div>

            <div>
                <label class="block text-xs font-semibold text-ink-300 mb-1.5">Shared Secret Key (HMAC-SHA256) *</label>
                <input type="password" wire:model="secret" autocomplete="off" placeholder="Salin persis dari cloud"
                       class="w-full px-3 py-2.5 rounded-xl glass-input text-xs font-mono" />
                <p class="text-[10px] text-up-amber mt-1">
                    Harus <strong>sama persis</strong> dengan secret di cloud. Jika beda, proses tidak akan dilanjutkan.
                </p>
            </div>

            <button type="button" wire:click="start" wire:loading.attr="disabled"
                    class="w-full py-3 rounded-xl bg-up-primary hover:bg-up-primary/90 text-white text-xs sm:text-sm font-bold transition disabled:opacity-50">
                <span wire:loading.remove wire:target="start">Simpan Secret &amp; Cek Koneksi</span>
                <span wire:loading wire:target="start">Memverifikasi ke cloud…</span>
            </button>
        </div>
    @elseif($this->bisaEditSecret())
        <div class="glass-panel p-4 sm:p-6 rounded-2xl border border-up-amber/30 bg-up-amber/[0.04] space-y-4">
            <div>
                <p class="text-xs sm:text-sm font-bold text-ink-900 dark:text-white">Perbarui Shared Secret</p>
                <p class="text-[11px] text-ink-500 mt-0.5">
                    Secret lama ditolak cloud (kode beda). Proses sedang berhenti. Masukkan secret yang persis sama dengan cloud, lalu simpan untuk mengulang bootstrap.
                </p>
            </div>

            <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                <div>
                    <label class="block text-xs font-semibold text-ink-300 mb-1.5">Remote URL *</label>
                    <input type="url" wire:model="remoteUrl" placeholder="https://uteparts.id"
                           class="w-full px-3 py-2.5 rounded-xl glass-input text-xs font-mono" />
                </div>
                <div>
                    <label class="block text-xs font-semibold text-ink-300 mb-1.5">Node ID *</label>
                    <input type="text" wire:model="nodeId" placeholder="STORE-01"
                           class="w-full px-3 py-2.5 rounded-xl glass-input text-xs font-mono" />
                </div>
            </div>

            <button type="button" wire:click="resetFromConfig" wire:loading.attr="disabled"
                    class="text-[11px] font-semibold text-up-primary hover:underline disabled:opacity-50">
                Isi ulang dari .env / konfigurasi tersimpan
            </button>

            <div>
                <label class="block text-xs font-semibold text-ink-300 mb-1.5">Shared Secret Baru *</label>
                <input type="password" wire:model="secret" autocomplete="off" placeholder="Salin persis dari cloud"
                       class="w-full px-3 py-2.5 rounded-xl glass-input text-xs font-mono" />
                <p class="text-[10px] text-up-amber mt-1">Case-sensitive. Jangan ada spasi di awal/akhir.</p>
            </div>

            <button type="button" wire:click="saveSecret" wire:loading.attr="disabled"
                    class="w-full py-3 rounded-xl bg-up-amber text-ink-950 text-xs sm:text-sm font-bold disabled:opacity-50">
                <span wire:loading.remove wire:target="saveSecret">Simpan Secret &amp; Cek Koneksi</span>
                <span wire:loading wire:target="saveSecret">Memverifikasi secret…</span>
            </button>
        </div>
    @elseif($started && $checked)
        <div class="glass-panel p-4 sm:p-6 rounded-2xl border border-up-mint/30 bg-up-mint/[0.04] space-y-4">
            <div>
                <p class="text-xs sm:text-sm font-bold text-ink-900 dark:text-white">Cek koneksi berhasil</p>
                <p class="text-[11px] text-ink-500 mt-0.5">{{ $checkMessage }}</p>
                <p class="text-[11px] text-ink-500 mt-1">
                    Bootstrap belum dijalankan. Periksa dulu Remote URL / Node ID / Secret di bawah, lalu jalankan kalau sudah benar.
                </p>
            </div>

            <div class="grid grid-cols-1 sm:grid-cols-2 gap-3 text-[11px]">
                <div class="p-2 rounded-lg bg-black/[0.03] dark:bg-white/[0.03]">
                    <div class="text-ink-500">Remote URL</div>
                    <div class="font-mono text-ink-800 dark:text-ink-100 truncate">{{ $remoteUrl }}</div>
                </div>
                <div class="p-2 rounded-lg bg-black/[0.03] dark:bg-white/[0.03]">
                    <div class="text-ink-500">Node ID</div>
                    <div class="font-mono text-ink-800 dark:text-ink-100 truncate">{{ $nodeId }}</div>
                </div>
            </div>

            <button type="button" wire:click="runBootstrap" wire:loading.attr="disabled"
                    class="w-full py-3 rounded-xl bg-up-primary hover:bg-up-primary/90 text-white text-xs sm:text-sm font-bold disabled:opacity-50">
                <span wire:loading.remove wire:target="runBootstrap">Jalankan Bootstrap Sekarang</span>
                <span wire:loading wire:target="runBootstrap">Menyiapkan antrean…</span>
            </button>
            <button type="button" wire:click="checkConnection" wire:loading.attr="disabled"
                    class="w-full py-2.5 rounded-xl border border-ink-200/60 dark:border-white/10 text-xs font-semibold text-ink-500 disabled:opacity-50">
                Cek Ulang Koneksi
            </button>
        </div>
    @endif

    @if($started && ! $checked && ! $this->isRunning() && ! $syncDone && ! $this->bisaEditSecret())
        <div class="glass-panel p-4 sm:p-6 rounded-2xl border border-up-amber/30 bg-up-amber/[0.04] space-y-3">
            <p class="text-xs sm:text-sm font-bold text-ink-900 dark:text-white">Belum dicek</p>
            <p class="text-[11px] text-ink-500">
                Secret tersimpan, tapi koneksi belum diverifikasi. Jalankan cek dulu sebelum menarik data.
            </p>
            <button type="button" wire:click="checkConnection" wire:loading.attr="disabled"
                    class="w-full py-3 rounded-xl bg-up-amber text-ink-950 text-xs sm:text-sm font-bold disabled:opacity-50">
                Cek Koneksi Cloud
            </button>
        </div>
    @endif

    @if($started && ! $checked)
        <div class="glass-panel p-4 sm:p-6 rounded-2xl border border-ink-200/60 dark:border-white/10 space-y-4">
            <div class="flex items-center justify-between gap-3">
                <div class="min-w-0 flex-1">
                    <p class="text-xs sm:text-sm font-bold text-ink-900 dark:text-white">
                        {{ $syncDone ? 'Tarik data selesai' : 'Sedang menarik data dari cloud…' }}
                    </p>
                    <p class="text-[11px] text-ink-500 mt-0.5">
                        {{ $progress['message'] ?? 'Menyiapkan proses…' }}
                    </p>
                    @if((int) ($progress['failed_events'] ?? 0) > 0)
                        <p class="text-[11px] font-semibold text-up-red mt-1">
                            {{ (int) $progress['failed_events'] }} event gagal — sedang dicoba ulang otomatis.
                        </p>
                    @endif
                </div>
                <div class="flex items-center gap-2 shrink-0">
                    <span class="text-lg font-black text-up-primary tabular-nums">{{ (int) ($progress['percent'] ?? 0) }}%</span>
                    <button type="button"
                            wire:click="refreshProgress"
                            wire:loading.attr="disabled"
                            class="p-2 rounded-lg border border-ink-200/80 dark:border-white/15 text-ink-500 dark:text-ink-300 hover:text-up-primary hover:border-up-primary/50 transition cursor-pointer disabled:opacity-50"
                            title="Refresh progres"
                            aria-label="Refresh progres">
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 4v5h.582m15.356 2A8.001 8.001 0 004.582 9m0 0H9m11 11v-5h-.581m0 0a8.003 8.003 0 01-15.357-2m15.357 2H15"/></svg>
                    </button>
                </div>
            </div>

            <div class="w-full h-2.5 rounded-full bg-black/10 dark:bg-white/10 overflow-hidden">
                <div class="h-full rounded-full bg-gradient-to-r from-up-primary to-up-mint transition-all duration-500"
                     style="width: {{ (int) ($progress['percent'] ?? 0) }}%"></div>
            </div>

            <div class="grid grid-cols-2 sm:grid-cols-4 gap-2 text-[11px]">
                <div class="p-2 rounded-lg bg-black/[0.03] dark:bg-white/[0.03]">
                    <div class="text-ink-500">Tabel saat ini</div>
                    <div class="font-semibold text-ink-800 dark:text-ink-100 truncate">{{ $progress['current_table'] ?? '-' }}</div>
                </div>
                <div class="p-2 rounded-lg bg-black/[0.03] dark:bg-white/[0.03]">
                    <div class="text-ink-500">Baris</div>
                    <div class="font-semibold text-ink-800 dark:text-ink-100 tabular-nums">
                        {{ number_format((int) ($progress['overall_processed'] ?? 0), 0, ',', '.') }} /
                        {{ number_format((int) ($progress['overall_total'] ?? 0), 0, ',', '.') }}
                    </div>
                </div>
                <div class="p-2 rounded-lg bg-black/[0.03] dark:bg-white/[0.03]">
                    <div class="text-ink-500">Estimasi sisa</div>
                    <div class="font-semibold text-ink-800 dark:text-ink-100">
                        @if(($progress['eta_seconds'] ?? null) === null)
                            menghitung…
                        @elseif($progress['eta_seconds'] < 60)
                            {{ (int) $progress['eta_seconds'] }} detik
                        @else
                            {{ (int) round($progress['eta_seconds'] / 60) }} menit
                        @endif
                    </div>
                </div>
                <div class="p-2 rounded-lg bg-black/[0.03] dark:bg-white/[0.03]">
                    <div class="text-ink-500">Tabel selesai</div>
                    <div class="font-semibold text-ink-800 dark:text-ink-100 tabular-nums">
                        {{ (int) ($progress['tables_done'] ?? 0) }} / {{ (int) ($progress['tables_total'] ?? 0) }}
                    </div>
                </div>
            </div>

            @if($syncDone)
                <a href="{{ route('dashboard') }}"
                   class="block w-full py-3 text-center rounded-xl bg-up-mint text-ink-950 text-xs sm:text-sm font-bold hover:brightness-105 transition">
                    Masuk Dashboard →
                </a>
            @elseif($this->isRunning())
                <p class="text-[11px] text-up-amber">
                    Proses berjalan. Form terkunci — jangan tutup halaman ini. Halaman boleh di-refresh; progres dilanjutkan otomatis sampai bootstrap selesai.
                </p>
            @elseif($this->bisaEditSecret())
                <p class="text-[11px] text-ink-500">
                    Perbarui Shared Secret di panel atas untuk mengulang bootstrap.
                </p>
            @elseif(($progress['status'] ?? null) === 'failed')
                <button type="button" wire:click="start" wire:loading.attr="disabled"
                        class="w-full py-3 rounded-xl bg-up-red text-white text-xs sm:text-sm font-bold disabled:opacity-50">
                    Simpan &amp; Cek Ulang
                </button>
            @else
                <p class="text-[11px] text-ink-500">
                    Menyiapkan proses. Jangan tutup halaman ini.
                </p>
            @endif
        </div>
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
