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
                <span wire:loading.remove wire:target="start">Verifikasi Secret & Mulai Tarik Data</span>
                <span wire:loading wire:target="start">Memverifikasi ke cloud…</span>
            </button>
        </div>
    @else
        <div class="glass-panel p-4 sm:p-6 rounded-2xl border border-ink-200/60 dark:border-white/10 space-y-4">
            <div class="flex items-center justify-between gap-3">
                <div>
                    <p class="text-xs sm:text-sm font-bold text-ink-900 dark:text-white">
                        {{ $syncDone ? 'Tarik data selesai' : 'Sedang menarik data dari cloud…' }}
                    </p>
                    <p class="text-[11px] text-ink-500 mt-0.5">
                        {{ $progress['message'] ?? 'Menyiapkan proses…' }}
                    </p>
                </div>
                <span class="text-lg font-black text-up-primary tabular-nums">{{ (int) ($progress['percent'] ?? 0) }}%</span>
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
                <a href="{{ route('setup.wizard') }}"
                   class="block w-full py-3 text-center rounded-xl bg-up-mint text-ink-950 text-xs sm:text-sm font-bold hover:brightness-105 transition">
                    Lanjut ke Setup Wizard →
                </a>
            @elseif(($progress['status'] ?? null) === 'failed')
                <button type="button" wire:click="start"
                        class="w-full py-3 rounded-xl bg-up-red text-white text-xs sm:text-sm font-bold">
                    Coba Ulang Tarik Data
                </button>
            @else
                <p class="text-[11px] text-ink-500">
                    Jangan tutup halaman ini. Proses berjalan di latar belakang dan aplikasi lain belum bisa dipakai.
                </p>
            @endif
        </div>
    @endif
</div>
