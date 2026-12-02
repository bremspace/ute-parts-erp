<div class="space-y-6">
    <!-- Header & Health Status Banner -->
    <div class="flex flex-col sm:flex-row items-start sm:items-center justify-between gap-4 p-5 rounded-2xl bg-white/[0.02] border border-white/10 backdrop-blur-md">
        <div>
            <div class="flex items-center gap-2">
                <span class="inline-flex items-center gap-1.5 px-2.5 py-0.5 rounded-full text-[11px] font-bold uppercase tracking-wider {{ ($health['status'] ?? '') === 'healthy' ? 'bg-up-mint/20 text-up-mint border border-up-mint/30' : 'bg-up-red/20 text-up-red border border-up-red/30' }}">
                    <span class="w-2 h-2 rounded-full {{ ($health['status'] ?? '') === 'healthy' ? 'bg-up-mint animate-pulse' : 'bg-up-red animate-ping' }}"></span>
                    Status: {{ strtoupper($health['status'] ?? 'NORMAL') }}
                </span>
                <span class="text-xs text-ink-400 font-mono">Dedicated Server Storage</span>
            </div>
            <h1 class="text-xl sm:text-2xl font-black tracking-tight text-white mt-1.5 flex items-center gap-2">
                Manajemen Basis Data & Keselamatan Sistem
            </h1>
            <p class="text-xs text-ink-400 mt-0.5">
                Pusat kontrol pencadangan (backup), pemulihan (restore), sinkronisasi cloud, serta pembersihan data aman.
            </p>
        </div>

        <div class="flex items-center gap-2 flex-wrap">
            <button type="button" wire:click="checkAppUpdates" wire:loading.attr="disabled"
                class="px-4 py-2.5 rounded-xl bg-up-primary/10 hover:bg-up-primary/20 border border-up-primary/30 text-up-primary text-xs font-bold transition-[background-color,border-color,transform] duration-140 active:scale-[0.97] flex items-center gap-2 shadow-sm min-h-[44px] cursor-pointer">
                <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 4v5h.582m15.356 2A8.001 8.001 0 004.582 9m0 0H9m11 11v-5h-.581m0 0a8.003 8.003 0 01-15.357-2m15.357 2H15" />
                </svg>
                <span wire:loading.remove wire:target="checkAppUpdates">Cek Pembaruan Sistem</span>
                <span wire:loading wire:target="checkAppUpdates">Menghubungi Cloud Rilis...</span>
            </button>

            <button type="button" wire:click="clearCacheServer" wire:loading.attr="disabled"
                wire:confirm="Bersihkan seluruh cache server sekarang? (Cache aplikasi, rute, view, konfigurasi, dan OPcache akan direset)"
                class="px-4 py-2.5 rounded-xl bg-up-amber/10 hover:bg-up-amber/20 border border-up-amber/30 text-up-amber text-xs font-bold transition-[background-color,border-color,transform] duration-140 active:scale-[0.97] flex items-center gap-2 shadow-sm min-h-[44px] cursor-pointer">
                <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 10V3L4 14h7v7l9-11h-7z"/>
                </svg>
                <span wire:loading.remove wire:target="clearCacheServer">Clear Cache Server</span>
                <span wire:loading wire:target="clearCacheServer">Membersihkan Cache...</span>
            </button>

            <button type="button" wire:click="openResetModal('transaksi_only')"
                class="px-4 py-2.5 rounded-xl bg-up-red/10 hover:bg-up-red/20 border border-up-red/30 text-up-red text-xs font-bold transition-[background-color,border-color,transform] duration-140 active:scale-[0.97] flex items-center gap-2 shadow-sm min-h-[44px] cursor-pointer">
                <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"/>
                </svg>
                Reset &amp; Pembersihan Data
            </button>
        </div>
    </div>

    @php
        $latestBackup = $backups[0] ?? null;
        $umurBackupJam = $latestBackup ? (int) floor((time() - $latestBackup['timestamp']) / 3600) : null;
        $backupAman = $latestBackup && $umurBackupJam !== null && $umurBackupJam <= 26;
    @endphp
    <x-prism.glass-card class="p-5" title="Cadangan Terbaru" subtitle="Ringkasan keselamatan database — backup otomatis dibuat tiap 02.00 & 13.00">
        <div class="flex flex-col sm:flex-row sm:items-center gap-4 justify-between">
            <div class="grid grid-cols-2 sm:grid-cols-4 gap-3 text-xs flex-1">
                <div class="p-3 rounded-xl bg-white/[0.02] border border-white/5">
                    <p class="text-[10px] font-bold uppercase tracking-wider text-ink-400">Status</p>
                    <p class="font-bold {{ $backupAman ? 'text-up-mint' : 'text-up-amber' }}">
                        {{ $backupAman ? 'AMAN' : ($latestBackup ? 'PERLU PERHATIAN' : 'BELUM ADA') }}
                    </p>
                </div>
                <div class="p-3 rounded-xl bg-white/[0.02] border border-white/5 min-w-0">
                    <p class="text-[10px] font-bold uppercase tracking-wider text-ink-400">Berkas</p>
                    <p class="font-mono font-bold text-white truncate">{{ $latestBackup['filename'] ?? '-' }}</p>
                </div>
                <div class="p-3 rounded-xl bg-white/[0.02] border border-white/5">
                    <p class="text-[10px] font-bold uppercase tracking-wider text-ink-400">Ukuran</p>
                    <p class="font-bold text-white tabular-nums">{{ $latestBackup['size_formatted'] ?? '-' }}</p>
                </div>
                <div class="p-3 rounded-xl bg-white/[0.02] border border-white/5">
                    <p class="text-[10px] font-bold uppercase tracking-wider text-ink-400">Umur</p>
                    <p class="font-bold {{ $backupAman ? 'text-white' : 'text-up-amber' }}">
                        {{ $umurBackupJam === null ? '-' : $umurBackupJam.' jam lalu' }}
                    </p>
                </div>
            </div>
            <div class="flex items-center gap-2 flex-wrap">
                @if($latestBackup)
                    <a href="{{ route('pengaturan.database.download', ['filename' => $latestBackup['filename']]) }}"
                       class="px-4 py-2.5 rounded-xl bg-up-mint/15 hover:bg-up-mint/25 border border-up-mint/30 text-up-mint font-bold text-xs min-h-[44px] flex items-center cursor-pointer">
                        ⬇️ Unduh ke PC ini
                    </a>
                @endif
                <button type="button" wire:click="buatBackup" wire:loading.attr="disabled"
                        class="px-4 py-2.5 rounded-xl bg-up-primary hover:bg-indigo-600 text-white font-bold text-xs min-h-[44px] flex items-center cursor-pointer disabled:opacity-50">
                    💾 Buat Backup Sekarang
                </button>
            </div>
        </div>
        @if(! $backupAman)
            <p class="text-[11px] text-up-amber mt-3">
                Backup belum segar. Pastikan cron scheduler cloud aktif, atau tekan <strong>Buat Backup Sekarang</strong>.
            </p>
        @endif
    </x-prism.glass-card>

    <!-- Card Status Koneksi Basis Data Aktif (Terkunci & Aman) -->
    <x-prism.glass-card class="p-5" title="Koneksi Basis Data Aktif" subtitle="Status driver, host, dan database yang digunakan oleh sistem">
        <div class="space-y-4">
            <!-- Grid Status Info -->
            <div class="grid grid-cols-1 sm:grid-cols-4 gap-3 text-xs">
                <div class="p-3 rounded-xl bg-white/[0.02] border border-white/5 space-y-1">
                    <span class="text-[10px] font-bold uppercase tracking-wider text-ink-400">Database Engine</span>
                    <div class="font-mono font-bold text-white uppercase">{{ $dbDriver }}</div>
                </div>
                <div class="p-3 rounded-xl bg-white/[0.02] border border-white/5 space-y-1">
                    <span class="text-[10px] font-bold uppercase tracking-wider text-ink-400">Host &amp; Port</span>
                    <div class="font-mono font-bold text-white truncate">{{ $dbDriver === 'sqlite' ? 'Lokal File' : $dbHost.':'.$dbPort }}</div>
                </div>
                <div class="p-3 rounded-xl bg-white/[0.02] border border-white/5 space-y-1">
                    <span class="text-[10px] font-bold uppercase tracking-wider text-ink-400">Nama Database</span>
                    <div class="font-mono font-bold text-up-mint truncate">{{ $dbDatabase }}</div>
                </div>
                <div class="p-3 rounded-xl bg-white/[0.02] border border-white/5 space-y-1">
                    <span class="text-[10px] font-bold uppercase tracking-wider text-ink-400">Status Koneksi</span>
                    <div class="flex items-center gap-1.5 font-bold {{ ($health['status'] ?? '') === 'healthy' ? 'text-up-mint' : 'text-up-red' }}">
                        <span class="w-2 h-2 rounded-full {{ ($health['status'] ?? '') === 'healthy' ? 'bg-up-mint' : 'bg-up-red' }}"></span>
                        {{ ($health['status'] ?? '') === 'healthy' ? 'Terhubung Normal' : 'Ada Masalah' }}
                    </div>
                </div>
            </div>

            <!-- Security Notice -->
            <div class="p-3.5 rounded-xl bg-indigo-500/5 border border-indigo-500/20 flex items-start gap-3">
                <span class="text-lg">🔒</span>
                <div class="text-[11px] text-ink-400 leading-relaxed">
                    <span class="font-bold text-slate-200">Kredensial Terkunci (Security Hardened):</span> Pengaturan username dan password database hanya dilakukan saat instalasi awal (<code class="text-indigo-400 font-mono">public/install.php</code>). Untuk mengubah koneksi database, ubah langsung berkas <code class="text-indigo-400 font-mono">.env</code> pada direktori server guna mencegah pencurian kredensial melalui browser.
                </div>
            </div>
        </div>
    </x-prism.glass-card>

    <!-- Quick Action: Backup Sekarang & Upload Restore -->
    <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
        <!-- 1. Card Buat Backup Baru -->
        <x-prism.glass-card class="lg:col-span-2 p-5" title="Buat Cadangan (Backup) Sekarang" subtitle="Amankan seluruh skema database & data transaksi ke snapshot terkompresi">
            <div class="space-y-4">
                <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                    <div>
                        <label class="block text-xs font-semibold text-ink-300 mb-1.5">Destinasi / Tujuan Penyimpanan</label>
                        <select wire:model.live="backupDestination"
                            class="w-full px-3 py-2 rounded-xl bg-white/[0.04] border border-white/10 text-xs text-white focus:border-up-primary focus:ring-0">
                            <option value="local" class="bg-gray-900 text-white">Simpan di Server Lokal (Direktori Backups)</option>
                            <option value="download" class="bg-gray-900 text-white">Langsung Download ke Laptop/PC Saat Ini (.sql.gz / .zip)</option>
                            <option value="cloud" class="bg-gray-900 text-white">Kirim ke Cloud Storage (S3 / Google Drive via adapter)</option>
                        </select>
                    </div>

                    <div>
                        <label class="block text-xs font-semibold text-ink-300 mb-1.5">Retensi Rotasi Server (Hari)</label>
                        <input type="number" wire:model.live="keepDays" min="1" max="90"
                            class="w-full px-3 py-2 rounded-xl bg-white/[0.04] border border-white/10 text-xs text-white focus:border-up-primary focus:ring-0">
                    </div>
                </div>

                @if($backupDestination === 'cloud')
                    <div class="p-3 rounded-xl bg-up-primary/10 border border-up-primary/20 text-xs text-indigo-300 flex items-center justify-between">
                        <div>
                            <span class="font-bold">Koneksi Cloud Storage Disk:</span>
                            <span class="font-mono text-white ml-1">{{ $cloudDisk }}</span>
                        </div>
                        <span class="text-[10px] text-ink-400">Pastikan AWS_BUCKET atau adapter cloud terisi di .env</span>
                    </div>
                @endif

                <div class="p-3 rounded-xl bg-white/[0.02] border border-white/5 flex items-center justify-between">
                    <div>
                        <span class="text-xs font-bold text-white block">Sertakan File Media &amp; APP_KEY (Full Snapshot Clone)</span>
                        <span class="text-[10px] text-ink-400">Bundel database, folder foto/media (storage/app/public), dan kunci enkripsi APP_KEY ke dalam arsip .zip untuk migrasi server 1:1.</span>
                    </div>
                    <label class="relative inline-flex items-center cursor-pointer ml-3">
                        <input type="checkbox" wire:model="isFullSnapshot" class="sr-only peer">
                        <div class="w-9 h-5 bg-white/10 peer-focus:outline-none rounded-full peer peer-checked:after:translate-x-full peer-checked:after:border-white after:content-[''] after:absolute after:top-[2px] after:left-[2px] after:bg-white after:border-gray-300 after:border after:rounded-full after:h-4 after:w-4 after:transition-all peer-checked:bg-up-primary"></div>
                    </label>
                </div>

                <div class="pt-2 flex justify-end">
                    <button type="button" wire:click="buatBackup" wire:loading.attr="disabled"
                        class="px-5 py-2.5 rounded-xl bg-up-primary hover:bg-indigo-600 text-white text-xs font-bold shadow-md transition-[background-color,transform] duration-140 active:scale-[0.97] flex items-center gap-2 min-h-[44px]">
                        <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 7H5a2 2 0 00-2 2v9a2 2 0 002 2h14a2 2 0 002-2V9a2 2 0 00-2-2h-3m-1 4l-3 3m0 0l-3-3m3 3V4"/>
                        </svg>
                        <span wire:loading.remove wire:target="buatBackup">Eksekusi Backup Sekarang</span>
                        <span wire:loading wire:target="buatBackup">Memproses Dump & Gzip...</span>
                    </button>
                </div>
            </div>
        </x-prism.glass-card>

        <!-- 2. Card Upload Restore dari PC Lokal -->
        <x-prism.glass-card class="p-5" title="Pulihkan dari Berkas Luar" subtitle="Upload file .sql.gz, .sql, atau .zip snapshot clone dari laptop Anda (hingga 2GB)">
            <div class="space-y-3"
                 x-data="{ isUploading: false, progress: 0 }"
                 x-on:livewire-upload-start="isUploading = true; progress = 0"
                 x-on:livewire-upload-finish="isUploading = false"
                 x-on:livewire-upload-error="isUploading = false"
                 x-on:livewire-upload-progress="progress = $event.detail.progress">
                
                <div class="p-4 border-2 border-dashed border-white/10 rounded-xl text-center hover:border-up-mint/40 transition-colors relative"
                     :class="isUploading ? 'opacity-60 pointer-events-none' : ''">
                    <input type="file" wire:model="uploadedBackupFile" accept=".gz,.sql,.zip" class="hidden" id="upload-backup-input" :disabled="isUploading">
                    <label for="upload-backup-input" class="cursor-pointer block">
                        <svg class="w-8 h-8 text-ink-400 mx-auto mb-2" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 16v1a3 3 0 003 3h10a3 3 0 003-3v-1m-4-8l-4-4m0 0L8 8m4-4v12"/>
                        </svg>
                        <span class="text-xs font-bold text-white block">Pilih Berkas Backup (.sql.gz / .zip Snapshot)</span>
                        <span class="text-[10px] text-ink-400">Mendukung arsip database & snapshot ZIP hingga 2 GB</span>
                    </label>
                </div>

                <!-- Progress Bar Unggah Berkas Besar -->
                <div x-show="isUploading" x-cloak class="p-3 rounded-xl bg-surface-2 border border-white/10 space-y-2">
                    <div class="flex items-center justify-between text-xs">
                        <span class="text-white font-semibold flex items-center gap-2">
                            <svg class="animate-spin h-3.5 w-3.5 text-up-mint" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24">
                                <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle>
                                <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8v8H4z"></path>
                            </svg>
                            Mengunggah berkas backup ke server...
                        </span>
                        <span class="font-mono text-up-mint font-bold" x-text="progress + '%'"></span>
                    </div>
                    <div class="w-full bg-white/5 rounded-full h-2 overflow-hidden">
                        <div class="bg-gradient-to-r from-up-mint to-emerald-400 h-2 rounded-full transition-all duration-200" :style="'width: ' + progress + '%'"></div>
                    </div>
                    <p class="text-[10px] text-ink-400">Harap jangan tutup atau refresh halaman sampai proses unggah selesai.</p>
                </div>

                @error('uploadedBackupFile')
                    <div class="p-2.5 rounded-lg bg-rose-500/10 border border-rose-500/30 text-xs text-rose-400">
                        {{ $message }}
                    </div>
                @enderror

                @if($uploadedBackupFile)
                    <div class="p-2.5 rounded-lg bg-up-mint/10 border border-up-mint/30 text-xs text-up-mint flex items-center justify-between">
                        <span class="truncate max-w-[200px] font-semibold">{{ $uploadedBackupFile->getClientOriginalName() }}</span>
                        <button type="button" wire:click="openRestoreModal('uploaded')" class="font-bold underline text-white hover:text-up-mint transition-colors">
                            Lanjut Restore →
                        </button>
                    </div>
                @endif
            </div>
        </x-prism.glass-card>
    </div>

    <!-- Riwayat File Backup di Server -->
    <x-prism.glass-card title="Daftar Berkas Cadangan di Server" subtitle="Riwayat snapshot database yang tersimpan di storage lokal PC server">
        <x-prism.dual-scroll>
            <table class="w-full text-left text-xs">
                <thead>
                    <tr class="text-[10px] uppercase tracking-wider text-ink-400 font-semibold border-b border-white/5">
                        <th class="pb-2.5">Nama Berkas</th>
                        <th class="pb-2.5">Ukuran</th>
                        <th class="pb-2.5">Waktu Dibuat</th>
                        <th class="pb-2.5 text-center">Aksi / Tindakan</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-white/5">
                    @forelse($backups as $b)
                        <tr class="hover:bg-white/[0.02] transition-colors">
                            <td class="py-3 font-mono font-bold text-white flex items-center gap-2">
                                <svg class="w-4 h-4 text-up-mint" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"/>
                                </svg>
                                {{ $b['filename'] }}
                            </td>
                            <td class="py-3 text-ink-300 tabular-nums">
                                {{ $b['size_formatted'] }}
                            </td>
                            <td class="py-3 text-ink-400">
                                {{ $b['created_at'] }}
                            </td>
                            <td class="py-3 text-center">
                                <div class="inline-flex items-center gap-1.5">
                                    <!-- Download ke Perangkat Klien -->
                                    <a href="{{ route('pengaturan.database.download', ['filename' => $b['filename']]) }}"
                                        class="p-1.5 rounded-lg bg-white/5 hover:bg-white/10 text-ink-300 hover:text-white transition-[background-color,color] duration-140 active:scale-95 cursor-pointer inline-flex items-center justify-center"
                                        title="Download ke Laptop/PC ini">
                                        <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 16v1a3 3 0 003 3h10a3 3 0 003-3v-1m-4-4l-4 4m0 0l-4-4m4 4V4"/>
                                        </svg>
                                    </a>

                                    <!-- Restore Server -->
                                    <button type="button" wire:click="openRestoreModal('{{ $b['filename'] }}')"
                                        class="px-2.5 py-1 rounded-lg bg-up-primary/10 hover:bg-up-primary/20 border border-up-primary/30 text-up-primary font-bold text-[11px] transition-[background-color,transform] duration-100 active:scale-[0.98] cursor-pointer"
                                        title="Pulihkan database dari berkas ini">
                                        Restore
                                    </button>

                                    <!-- Hapus -->
                                    <button type="button" wire:click="hapusBackup('{{ $b['filename'] }}')"
                                        wire:confirm="Yakin ingin menghapus berkas backup ini dari server?"
                                        class="p-1.5 rounded-lg bg-up-red/10 hover:bg-up-red/20 text-up-red transition-[background-color,color] duration-140 active:scale-95 cursor-pointer"
                                        title="Hapus berkas">
                                        <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"/>
                                        </svg>
                                    </button>
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="4" class="py-8 text-center text-ink-500">
                                Belum ada berkas backup yang tersimpan di server.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </x-prism.dual-scroll>
    </x-prism.glass-card>

    <!-- Modal Konfirmasi Restore -->
    @if($showRestoreModal)
        <div class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-black/80 backdrop-blur-sm animate-fade-in">
            <div class="relative w-full max-w-md bg-[#0f172a] border border-white/10 rounded-2xl shadow-2xl p-6 text-white space-y-4">
                <div class="flex items-center gap-3 text-up-amber">
                    <svg class="w-6 h-6 flex-shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z"/>
                    </svg>
                    <h3 class="text-base font-bold text-white">Konfirmasi Pemulihan Database</h3>
                </div>

                <p class="text-xs text-ink-300">
                    Memulihkan database akan menimpa seluruh data sistem saat ini dengan isi berkas:
                    <strong class="text-white block mt-1 font-mono">{{ $selectedRestoreFile }}</strong>
                </p>

                <div class="p-3 rounded-xl bg-up-primary/10 border border-up-primary/20 text-[11px] text-indigo-300">
                    🛡️ Sistem akan otomatis membuat snapshot darurat pra-restore sebelum proses penimpaan dilakukan.
                </div>

                <div class="p-3 rounded-xl bg-amber-500/10 border border-amber-500/20 text-[11px] text-amber-300">
                    ⚠️ <strong>Perhatian:</strong> Proses restore data ukuran besar membutuhkan waktu 1-3 menit. Jangan tutup tab atau refresh halaman browser sampai notifikasi selesai muncul.
                </div>

                <div>
                    <label class="block text-xs font-semibold text-ink-300 mb-1">APP_KEY Server Sumber <span class="font-normal text-ink-500">(opsional, untuk .sql.gz dari server lain)</span></label>
                    <input type="password" wire:model="restoreAppKey" placeholder="base64:..." autocomplete="off"
                        class="w-full px-3 py-2 rounded-xl bg-white/[0.04] border border-white/10 text-xs font-mono text-white focus:border-up-primary focus:ring-0">
                    <p class="mt-1 text-[11px] text-ink-500">Isi kalau backup berasal dari server lain. Tanpa ini, data terenkripsi akan error &quot;MAC is invalid&quot;.</p>
                </div>

                <div>
                    <label class="block text-xs font-semibold text-ink-300 mb-1">Masukkan Kata Sandi Anda untuk Otorisasi:</label>
                    <input type="password" wire:model="confirmPassword" placeholder="Kata sandi akun saat ini"
                        class="w-full px-3 py-2 rounded-xl bg-white/[0.04] border border-white/10 text-xs text-white focus:border-up-primary focus:ring-0">
                </div>

                <div>
                    <label class="block text-xs font-semibold text-ink-300 mb-1">
                        APP_KEY produksi <span class="text-ink-500 font-normal">(opsional, untuk .sql/.sql.gz)</span>
                    </label>
                    <input type="text" wire:model.defer="restoreAppKey" placeholder="base64:...."
                        class="w-full px-3 py-2 rounded-xl bg-white/[0.04] border border-white/10 text-xs font-mono text-white focus:border-up-primary focus:ring-0">
                    <p class="text-[10px] text-amber-300 mt-1">
                        Isi hanya bila backup bukan Full Snapshot ZIP, atau bila masih muncul <span class="font-mono">The MAC is invalid</span>. Salin dari <span class="font-mono">.env</span> produksi.
                    </p>
                </div>

                <div class="flex justify-end gap-2 pt-2">
                    <button type="button" wire:click="$set('showRestoreModal', false)"
                        class="px-4 py-2 rounded-xl bg-white/5 hover:bg-white/10 text-ink-400 hover:text-white text-xs font-semibold">
                        Batal
                    </button>
                    <button type="button" wire:click="eksekusiRestore" wire:loading.attr="disabled"
                        class="px-4 py-2 rounded-xl bg-up-amber hover:bg-amber-400 text-ink-950 text-xs font-bold shadow-md transition-[background-color,transform] duration-100 active:scale-[0.98] cursor-pointer">
                        <span wire:loading.remove wire:target="eksekusiRestore">Ya, Pulihkan Database</span>
                        <span wire:loading wire:target="eksekusiRestore">Memulihkan...</span>
                    </button>
                </div>
            </div>
        </div>
    @endif

    <!-- Modal Konfirmasi Enterprise Reset & Purge Data -->
    @if($showResetModal)
        <div class="fixed inset-0 z-50 flex items-center justify-center p-3 sm:p-4 bg-black/85 backdrop-blur-md animate-fade-in overflow-y-auto">
            <div class="relative w-full max-w-2xl bg-[#0b1120] border border-up-red/40 rounded-3xl shadow-2xl p-5 sm:p-7 text-white space-y-5 my-6 max-h-[92vh] overflow-y-auto">
                <!-- Modal Header -->
                <div class="flex items-start justify-between gap-3 pb-3 border-b border-white/10">
                    <div class="flex items-center gap-3">
                        <div class="w-10 h-10 rounded-2xl bg-up-red/15 border border-up-red/30 flex items-center justify-center text-up-red flex-shrink-0">
                            <svg class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"/>
                            </svg>
                        </div>
                        <div>
                            <h3 class="text-base sm:text-lg font-black text-white tracking-tight">Manajemen &amp; Reset Data Sistem (Enterprise Purge)</h3>
                            <p class="text-xs text-ink-400">Pilih skenario pembersihan data yang sesuai dengan tahapan operasional bisnis Anda.</p>
                        </div>
                    </div>
                    <button type="button" wire:click="$set('showResetModal', false)" class="text-ink-400 hover:text-white p-1.5 rounded-xl hover:bg-white/5 transition-colors cursor-pointer">
                        ✕
                    </button>
                </div>

                <!-- Pre-Backup Auto-Protection Notice -->
                <div class="flex items-center gap-2.5 p-3 rounded-2xl bg-up-mint/10 border border-up-mint/25 text-xs text-up-mint">
                    <span class="text-base">🛡️</span>
                    <div>
                        <span class="font-bold">Perlindungan Snapshot Otomatis:</span>
                        <span class="text-ink-300"> Sistem secara otomatis membuat file cadangan SQL darurat sebelum operasi pembersihan dijalankan.</span>
                    </div>
                </div>

                <!-- Pilihan Skenario Reset (4 Opsi Standar Industri) -->
                <div>
                    <label class="block text-xs font-bold text-ink-200 mb-2.5">Pilih Skenario Pembersihan Data:</label>
                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-2.5">
                        <!-- Opsi 1: Transaksi Saja (Go-Live) -->
                        <div wire:click="$set('resetMode', 'transaksi_only')"
                            class="p-3.5 rounded-2xl border text-left cursor-pointer transition-[transform,background-color,border-color] duration-140 active:scale-[0.98] {{ $resetMode === 'transaksi_only' ? 'bg-up-mint/15 border-up-mint text-white shadow-md shadow-up-mint/15' : 'bg-white/[0.03] border-white/10 hover:bg-white/[0.06] text-ink-300' }}">
                            <div class="flex items-center justify-between mb-1.5">
                                <span class="text-xl">🛒</span>
                                <span class="text-[10px] font-bold px-2 py-0.5 rounded-full {{ $resetMode === 'transaksi_only' ? 'bg-up-mint text-ink-950' : 'bg-white/10 text-ink-400' }}">SIAP GO-LIVE</span>
                            </div>
                            <h4 class="text-xs font-bold text-white">Reset Transaksional</h4>
                            <p class="text-[11px] text-ink-400 mt-1 leading-snug">Hapus data uji coba (kasir, servis, jurnal, stok opname). Master part &amp; akun tetap utuh.</p>
                        </div>

                        <!-- Opsi 2: Transaksi + Master Katalog -->
                        <div wire:click="$set('resetMode', 'master_and_transaksi')"
                            class="p-3.5 rounded-2xl border text-left cursor-pointer transition-[transform,background-color,border-color] duration-140 active:scale-[0.98] {{ $resetMode === 'master_and_transaksi' ? 'bg-sky-500/15 border-sky-400 text-white shadow-md shadow-sky-500/15' : 'bg-white/[0.03] border-white/10 hover:bg-white/[0.06] text-ink-300' }}">
                            <div class="flex items-center justify-between mb-1.5">
                                <span class="text-xl">📦</span>
                                <span class="text-[10px] font-bold px-2 py-0.5 rounded-full {{ $resetMode === 'master_and_transaksi' ? 'bg-sky-400 text-ink-950' : 'bg-white/10 text-ink-400' }}">RE-MIGRASI</span>
                            </div>
                            <h4 class="text-xs font-bold text-white">Transaksi + Katalog Part</h4>
                            <p class="text-[11px] text-ink-400 mt-1 leading-snug">Hapus transaksi &amp; master produk, brand, supplier, pelanggan. Cabang &amp; akun staf aman.</p>
                        </div>

                        <!-- Opsi 3: Factory Reset -->
                        <div wire:click="$set('resetMode', 'factory_reset')"
                            class="p-3.5 rounded-2xl border text-left cursor-pointer transition-[transform,background-color,border-color] duration-140 active:scale-[0.98] {{ $resetMode === 'factory_reset' ? 'bg-up-amber/15 border-up-amber text-white shadow-md shadow-up-amber/15' : 'bg-white/[0.03] border-white/10 hover:bg-white/[0.06] text-ink-300' }}">
                            <div class="flex items-center justify-between mb-1.5">
                                <span class="text-xl">🏭</span>
                                <span class="text-[10px] font-bold px-2 py-0.5 rounded-full {{ $resetMode === 'factory_reset' ? 'bg-up-amber text-ink-950' : 'bg-white/10 text-ink-400' }}">SETELAN AWAL</span>
                            </div>
                            <h4 class="text-xs font-bold text-white">Factory Reset</h4>
                            <p class="text-[11px] text-ink-400 mt-1 leading-snug">Reset ke konfigurasi bawaan awal rilis. Seeder standar dipasang ulang, user kembali ke default.</p>
                        </div>

                        <!-- Opsi 4: Full Wipe -->
                        <div wire:click="$set('resetMode', 'full_wipe')"
                            class="p-3.5 rounded-2xl border text-left cursor-pointer transition-[transform,background-color,border-color] duration-140 active:scale-[0.98] {{ $resetMode === 'full_wipe' ? 'bg-up-red/20 border-up-red text-white shadow-md shadow-up-red/20' : 'bg-white/[0.03] border-white/10 hover:bg-white/[0.06] text-ink-300' }}">
                            <div class="flex items-center justify-between mb-1.5">
                                <span class="text-xl">⚠️</span>
                                <span class="text-[10px] font-bold px-2 py-0.5 rounded-full {{ $resetMode === 'full_wipe' ? 'bg-up-red text-white' : 'bg-white/10 text-ink-400' }}">TOTAL ERASE</span>
                            </div>
                            <h4 class="text-xs font-bold text-white">Pembersihan Total (Full Wipe)</h4>
                            <p class="text-[11px] text-ink-400 mt-1 leading-snug">Kosongkan seluruh data tabel aplikasi. Mempertahankan 1 akun super admin aktif.</p>
                        </div>
                    </div>
                </div>

                <!-- Dynamic Impact Box -->
                <div class="p-4 rounded-2xl bg-white/[0.02] border border-white/10 space-y-2 text-xs">
                    <div class="flex items-center gap-2">
                        <span class="w-2 h-2 rounded-full {{ in_array($resetMode, ['factory_reset', 'full_wipe']) ? 'bg-up-red' : 'bg-up-amber' }}"></span>
                        <h5 class="font-bold text-white uppercase tracking-wider text-[11px]">Dampak Pembersihan Terpilih:</h5>
                    </div>

                    @if($resetMode === 'transaksi_only')
                        <div class="space-y-1.5 text-[11px] text-ink-300">
                            <p class="font-semibold text-up-red">Data yang DIHAPUS:</p>
                            <p>• Transaksi POS Kasir, tiket servis &amp; pemakaian sparepart, riwayat kas laci, pergerakan stok/mutasi/opname, PO, GRN, jurnal akuntansi, piutang &amp; utang.</p>
                            <p class="font-semibold text-up-mint pt-1">Data yang DIPERTAHANKAN:</p>
                            <p>• Master Produk, Varian SKU, Kategori, Brand, Tipe HP, Data Pelanggan, Supplier, Cabang Toko, Akun Staf &amp; Hak Akses RBAC.</p>
                        </div>
                    @elseif($resetMode === 'master_and_transaksi')
                        <div class="space-y-1.5 text-[11px] text-ink-300">
                            <p class="font-semibold text-up-red">Data yang DIHAPUS:</p>
                            <p>• Seluruh data transaksi + seluruh katalog master part (produk, varian SKU, brand, kategori, tipe HP, harga tier) serta data kontak pelanggan &amp; supplier.</p>
                            <p class="font-semibold text-up-mint pt-1">Data yang DIPERTAHANKAN:</p>
                            <p>• Lokasi Cabang Toko Fisik, Gudang, Rak Part, Akun Staf &amp; Role Spatie RBAC, Chart of Accounts (COA), dan Konfigurasi Toko.</p>
                        </div>
                    @elseif($resetMode === 'factory_reset')
                        <div class="space-y-1.5 text-[11px] text-ink-300">
                            <p class="font-semibold text-up-red">Data yang DIHAPUS:</p>
                            <p>• Seluruh data operasional, master kustom, cabang kustom, dan akun pengguna tambahan.</p>
                            <p class="font-semibold text-up-mint pt-1">Setelan yang DIPASANG ULANG (Seeder Bawaan):</p>
                            <p>• Role &amp; Izin standar (Spatie), Cabang Utama (CBG-01), Tier Membership standar, COA standar retail, dan Akun resmi bawaan (Super Admin, Owner, Kasir, Teknisi, dll) dengan password <code class="text-white bg-black/40 px-1 py-0.5 rounded font-mono">Password123!</code>.</p>
                        </div>
                    @elseif($resetMode === 'full_wipe')
                        <div class="space-y-1.5 text-[11px] text-ink-300">
                            <p class="font-semibold text-up-red">Data yang DIHAPUS BERSIH:</p>
                            <p>• Seluruh tabel data aplikasi tanpa terkecuali (transaksi, produk, kontak, log, pengaturan, dan cabang).</p>
                            <p class="font-semibold text-up-mint pt-1">Jaminan Anti-Lockout:</p>
                            <p>• Sistem secara otomatis menjaga 1 akun Super Administrator aktif dan Cabang Utama agar sesi login Anda tidak terputus dan aplikasi tidak mengalami galat 500.</p>
                        </div>
                    @endif
                </div>

                <!-- Opsi Tambahan (Khusus Transaksi Only) -->
                @if($resetMode === 'transaksi_only')
                    <div class="p-3.5 rounded-2xl bg-white/[0.02] border border-white/5 space-y-2">
                        <label class="flex items-center gap-2.5 text-xs text-ink-300 cursor-pointer">
                            <input type="checkbox" wire:model="resetZeroStock" class="accent-up-mint w-4 h-4 rounded" />
                            <span>Nolkan kuantitas stok fisik di gudang (<code class="text-white font-mono">jumlah = 0</code>) untuk persiapan stock opname awal</span>
                        </label>
                        <label class="flex items-center gap-2.5 text-xs text-ink-300 cursor-pointer">
                            <input type="checkbox" wire:model="resetUserPasswords" class="accent-up-mint w-4 h-4 rounded" />
                            <span>Reset kata sandi seluruh staf ke standar (<code class="text-white font-mono">Password123!</code>)</span>
                        </label>
                    </div>
                @endif

                <!-- Form Konfirmasi Keamanan -->
                <div class="space-y-3 pt-2 border-t border-white/10">
                    <div>
                        <label class="block text-xs font-semibold text-ink-300 mb-1">
                            Ketik persis teks konfirmasi: <span class="text-white font-mono font-bold select-all bg-white/10 px-1.5 py-0.5 rounded">{{ $this->expectedConfirmationText }}</span>
                        </label>
                        <input type="text" wire:model="confirmResetText" placeholder="Ketik teks konfirmasi di sini"
                            class="w-full px-3.5 py-2.5 rounded-xl bg-white/[0.04] border border-white/15 text-xs text-white focus:border-up-red focus:ring-0 font-mono">
                    </div>

                    <div>
                        <label class="block text-xs font-semibold text-ink-300 mb-1">Masukkan Kata Sandi Akun Anda Saat Ini:</label>
                        <input type="password" wire:model="confirmPassword" placeholder="Kata sandi akun Anda untuk validasi"
                            class="w-full px-3.5 py-2.5 rounded-xl bg-white/[0.04] border border-white/15 text-xs text-white focus:border-up-red focus:ring-0">
                    </div>
                </div>

                <!-- Footer Aksi -->
                <div class="flex flex-col-reverse sm:flex-row items-center justify-end gap-2.5 pt-2">
                    <button type="button" wire:click="$set('showResetModal', false)"
                        class="w-full sm:w-auto px-5 py-2.5 rounded-xl bg-white/5 hover:bg-white/10 text-ink-400 hover:text-white text-xs font-semibold cursor-pointer">
                        Batal
                    </button>
                    <button type="button" wire:click="eksekusiReset" wire:loading.attr="disabled"
                        class="w-full sm:w-auto px-6 py-2.5 rounded-xl bg-up-red hover:bg-red-600 text-white text-xs font-bold shadow-md shadow-up-red/25 transition-[background-color,transform] duration-100 active:scale-[0.98] cursor-pointer flex items-center justify-center gap-2">
                        <span wire:loading.remove wire:target="eksekusiReset">⚠️ Eksekusi Pembersihan Data</span>
                        <span wire:loading wire:target="eksekusiReset">Memproses Pembersihan Database...</span>
                    </button>
                </div>
            </div>
        </div>
    @endif

    <!-- MODAL POPUP: PUSAT PEMBARUAN SISTEM BREMSPACE (1-CLICK COMMERCIAL RELEASE) -->
    @if($showUpdateModal)
        <div class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-black/80 backdrop-blur-md">
            <div class="relative w-full max-w-2xl p-6 rounded-3xl bg-[#0D111E] border border-white/10 shadow-2xl space-y-5 max-h-[90vh] overflow-y-auto">
                <!-- Header -->
                <div class="flex items-start justify-between border-b border-white/10 pb-4">
                    <div class="flex items-center gap-3">
                        <div class="w-10 h-10 rounded-2xl bg-up-primary/20 text-up-primary border border-up-primary/30 flex items-center justify-center text-xl">
                            🔄
                        </div>
                        <div>
                            <div class="flex items-center gap-2">
                                <h3 class="text-base font-black text-white">Pusat Pembaruan Sistem Bremspace</h3>
                                <span class="inline-flex items-center gap-1 px-2 py-0.5 rounded-full text-[10px] font-bold bg-up-mint/20 text-up-mint border border-up-mint/30">
                                    <span class="w-1.5 h-1.5 rounded-full bg-up-mint animate-pulse"></span>
                                    Cloud Rilis Resmi
                                </span>
                            </div>
                            <p class="text-xs text-ink-400 mt-0.5">Saluran pembaruan resmi otomatis — aman, terverifikasi, dan menjaga keutuhan basis data.</p>
                        </div>
                    </div>
                    <button type="button" wire:click="$set('showUpdateModal', false)" class="text-ink-400 hover:text-white text-lg p-1 cursor-pointer">
                        ✕
                    </button>
                </div>

                <!-- Status Versi Sistem Saat Ini -->
                <div class="grid grid-cols-1 sm:grid-cols-3 gap-2.5 text-xs">
                    <div class="p-3.5 rounded-2xl bg-white/[0.03] border border-white/5 space-y-1">
                        <div class="text-[10px] text-ink-400 uppercase font-bold tracking-wider">Versi Sistem</div>
                        <div class="font-mono font-black text-white text-sm">v{{ ltrim($currentVersionInfo['version'] ?? '1.0.0', 'v') }}</div>
                        <div class="text-[10px] text-ink-400">Rilis Publik Stabil</div>
                    </div>
                    <div class="p-3.5 rounded-2xl bg-white/[0.03] border border-white/5 space-y-1">
                        <div class="text-[10px] text-ink-400 uppercase font-bold tracking-wider">Mode Lingkungan</div>
                        <div class="font-bold text-up-mint text-xs flex items-center gap-1.5">
                            @if($currentVersionInfo['is_docker'] ?? false)
                                <span>🐳 Docker Container (Aman)</span>
                            @else
                                <span>⚡ Standalone / Native</span>
                            @endif
                        </div>
                        <div class="text-[10px] text-ink-400">Database Terisolasi Lokal</div>
                    </div>
                    <div class="p-3.5 rounded-2xl bg-white/[0.03] border border-white/5 space-y-1">
                        <div class="text-[10px] text-ink-400 uppercase font-bold tracking-wider">Pembaruan Terakhir</div>
                        <div class="font-bold text-white text-xs truncate">{{ $currentVersionInfo['date'] ?? '-' }}</div>
                        <div class="text-[10px] text-ink-400">Status sinkronisasi aktif</div>
                    </div>
                </div>

                <!-- Update Check Result & Changelog Popup -->
                @if($updateCheckResult)
                    @if($updateCheckResult['status'] === 'update_available')
                        <div class="p-4 rounded-2xl bg-up-primary/10 border border-up-primary/30 space-y-3">
                            <div class="flex items-center justify-between flex-wrap gap-2">
                                <span class="px-2.5 py-1 rounded-full text-xs font-bold bg-up-primary text-white flex items-center gap-1.5 shadow-sm">
                                    <span class="w-1.5 h-1.5 rounded-full bg-white animate-ping"></span>
                                    🎉 {{ $updateCheckResult['commits_behind'] ?? 1 }} Pembaruan Baru Tersedia!
                                </span>
                                <span class="text-xs text-ink-300">Siap dipasang ke sistem Anda</span>
                            </div>

                            @if(!empty($updateCheckResult['changelog']))
                                <div>
                                    <h4 class="text-xs font-bold text-white mb-2 flex items-center gap-1.5">
                                        <span>📋</span>
                                        <span>Ringkasan Peningkatan Fitur &amp; Perbaikan:</span>
                                    </h4>
                                    <div class="space-y-1.5 max-h-48 overflow-y-auto pr-1">
                                        @foreach($updateCheckResult['changelog'] as $log)
                                            <div class="p-2.5 rounded-xl bg-black/40 border border-white/5 text-xs flex items-start gap-2.5">
                                                <span class="text-up-mint text-xs mt-0.5">✔</span>
                                                <div class="flex-1 min-w-0">
                                                    <div class="text-white font-medium text-xs leading-snug">{{ $log['subject'] }}</div>
                                                    <div class="text-[10px] text-ink-400 mt-0.5">{{ $log['date'] }}</div>
                                                </div>
                                            </div>
                                        @endforeach
                                    </div>
                                </div>
                            @endif
                        </div>

                        <!-- Action / Panduan Pembaruan Sesuai Lingkungan -->
                        @if($updateCheckResult['is_docker'] ?? false)
                            <div class="p-4 rounded-2xl bg-cyan-500/10 border border-cyan-500/30 space-y-3">
                                <div class="flex items-center gap-2 text-cyan-400 font-bold text-xs">
                                    <span class="text-base">🐳</span>
                                    <span>Lingkungan Docker Container Terdeteksi (Model B Protected)</span>
                                </div>
                                <p class="text-[11px] text-ink-300 leading-relaxed">
                                    Sistem Anda terpasang dalam kontainer Docker terisolasi. Seluruh basis data transaksi Anda tersimpan aman secara persisten di penyimpanan lokal dan tidak akan hilang.
                                </p>
                                <div class="p-3.5 rounded-xl bg-black/40 border border-white/5 space-y-2 text-xs">
                                    <div class="text-[11px] font-bold text-white flex items-center gap-1.5">
                                        <span>⚡</span>
                                        <span>Cara Memperbarui Kontainer ke Rilis Terbaru:</span>
                                    </div>
                                    <div class="flex items-start gap-2 text-[11px] text-ink-200">
                                        <span class="px-1.5 py-0.5 rounded bg-orange-500/20 text-orange-400 font-mono text-[10px] font-bold uppercase shrink-0">Windows</span>
                                        <span>Dobel-klik berkas <code class="text-white bg-white/10 px-1.5 py-0.5 rounded font-mono font-bold">update-system.bat</code> di folder instalasi Bremspace Anda.</span>
                                    </div>
                                    <div class="flex items-start gap-2 text-[11px] text-ink-200">
                                        <span class="px-1.5 py-0.5 rounded bg-cyan-500/20 text-cyan-400 font-mono text-[10px] font-bold uppercase shrink-0">Linux / Mac</span>
                                        <span>Buka terminal di folder instalasi lalu jalankan <code class="text-white bg-white/10 px-1.5 py-0.5 rounded font-mono font-bold">./update-system.sh</code></span>
                                    </div>
                                </div>
                                <div class="pt-1 flex items-center justify-between flex-wrap gap-2">
                                    <span class="text-[10px] text-ink-400 italic">* Skrip otomatis menarik kontainer rilis resmi &amp; migrasi skema database.</span>
                                    <button type="button" wire:click="syncDatabaseSchema" wire:loading.attr="disabled"
                                        class="px-3.5 py-2 rounded-xl bg-cyan-500/20 hover:bg-cyan-500/30 text-cyan-400 border border-cyan-500/30 text-xs font-bold transition flex items-center gap-1.5 cursor-pointer">
                                        <span wire:loading.remove wire:target="syncDatabaseSchema">⚡ Sinkronkan Skema Database &amp; Cache</span>
                                        <span wire:loading wire:target="syncDatabaseSchema">Menyinkronkan...</span>
                                    </button>
                                </div>
                            </div>
                        @else
                            <div class="pt-2">
                                <button type="button" wire:click="applyAppUpdate" wire:loading.attr="disabled"
                                    wire:confirm="Pasang pembaruan sekarang? Seluruh modul dan skema database akan disinkronkan otomatis tanpa mengubah data transaksi Anda."
                                    class="w-full py-3.5 px-6 rounded-2xl bg-gradient-to-r from-up-primary via-indigo-600 to-orange-500 hover:opacity-95 text-white font-black text-xs shadow-lg shadow-indigo-600/30 flex items-center justify-center gap-2 cursor-pointer transition">
                                    <span wire:loading.remove wire:target="applyAppUpdate">🚀 Pasang Pembaruan Sekarang</span>
                                    <span wire:loading wire:target="applyAppUpdate">Sedang Mengunduh &amp; Memasang Pembaruan...</span>
                                </button>
                            </div>
                        @endif
                    @elseif($updateCheckResult['status'] === 'up_to_date')
                        <div class="p-5 rounded-2xl bg-up-mint/10 border border-up-mint/30 text-center space-y-2">
                            <div class="w-10 h-10 rounded-full bg-up-mint/20 text-up-mint border border-up-mint/40 flex items-center justify-center mx-auto text-lg font-bold">
                                ✓
                            </div>
                            <h4 class="text-xs font-bold text-up-mint">Aplikasi Anda Sudah Menggunakan Versi Terbaru</h4>
                            <p class="text-[11px] text-ink-300 max-w-md mx-auto">
                                Seluruh modul bisnis, komponen kasir, dan skema basis data berjalan pada rilis resmi paling mutakhir.
                            </p>
                            <div class="pt-2">
                                <button type="button" wire:click="checkAppUpdates" wire:loading.attr="disabled"
                                    class="px-4 py-2 rounded-xl bg-white/10 hover:bg-white/20 text-white text-xs font-bold transition cursor-pointer">
                                    <span wire:loading.remove wire:target="checkAppUpdates">🔄 Periksa Ulang Pembaruan</span>
                                    <span wire:loading wire:target="checkAppUpdates">Memeriksa...</span>
                                </button>
                            </div>
                        </div>
                    @else
                        <div class="p-4 rounded-2xl bg-up-red/10 border border-up-red/30 text-xs text-up-red space-y-2">
                            <div class="font-bold flex items-center gap-1.5">
                                <span>⚠️</span>
                                <span>Gagal Menghubungi Server Pembaruan:</span>
                            </div>
                            <div class="text-[11px] text-ink-300">
                                {{ $updateCheckResult['message'] ?? 'Pastikan koneksi internet server aktif.' }}
                            </div>
                            <button type="button" wire:click="checkAppUpdates" wire:loading.attr="disabled"
                                class="px-3.5 py-1.5 rounded-lg bg-up-red/20 hover:bg-up-red/30 text-up-red border border-up-red/30 text-xs font-bold transition cursor-pointer">
                                <span>Coba Lagi</span>
                            </button>
                        </div>
                    @endif
                @endif

                <!-- Log Eksekusi Pembaruan jika ada -->
                @if(!empty($updateLogs))
                    <div class="p-3.5 rounded-2xl bg-black/60 border border-white/5 space-y-1.5 text-xs font-mono">
                        <div class="text-[10px] font-bold text-ink-400 uppercase tracking-wider">Tahapan Proses Pembaruan:</div>
                        @foreach($updateLogs as $ulog)
                            <div class="text-up-mint text-[11px] flex items-center gap-1.5">
                                <span>✔</span>
                                <span>{{ $ulog }}</span>
                            </div>
                        @endforeach
                    </div>
                @endif

                <div class="flex flex-col sm:flex-row items-center justify-between gap-3 pt-3 border-t border-white/10">
                    <p class="text-[10px] text-ink-400">
                        * Seluruh data transaksi, pelanggan, dan keuangan terproteksi aman selama proses pembaruan.
                    </p>
                    <button type="button" wire:click="$set('showUpdateModal', false)" class="w-full sm:w-auto px-5 py-2.5 rounded-xl bg-white/10 hover:bg-white/20 text-white text-xs font-bold transition cursor-pointer text-center">
                        Tutup
                    </button>
                </div>
            </div>
        </div>
    @endif
</div>
