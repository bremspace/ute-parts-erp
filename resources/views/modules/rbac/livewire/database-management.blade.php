<div class="ui-v2 space-y-6">
    {{-- Header & Health Status Banner --}}
    <div class="flex flex-col sm:flex-row items-start sm:items-center justify-between gap-4 p-5 rounded-xl bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800">
        <div>
            <div class="flex items-center gap-2 flex-wrap">
                <x-ui.badge :variant="($health['status'] ?? '') === 'healthy' ? 'success' : 'danger'">
                    Status: {{ strtoupper($health['status'] ?? 'NORMAL') }}
                </x-ui.badge>
                <span class="text-xs text-slate-500 dark:text-slate-400 font-mono">Dedicated Server Storage</span>
            </div>
            <h1 class="text-xl sm:text-2xl font-black tracking-tight text-slate-900 dark:text-white mt-1.5">
                Manajemen Basis Data & Keselamatan Sistem
            </h1>
            <p class="text-xs text-slate-500 dark:text-slate-400 mt-0.5">
                Pusat kontrol pencadangan (backup), pemulihan (restore), sinkronisasi cloud, serta pembersihan data aman.
            </p>
        </div>

        <div class="flex items-center gap-2 flex-wrap">
            <x-ui.button wire:click="checkAppUpdates" wire:loading.attr="disabled" variant="secondary" class="min-h-[44px]">
                <svg class="w-4 h-4 mr-1.5" fill="none" viewBox="0 0 24 24" stroke="currentColor" aria-hidden="true">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 4v5h.582m15.356 2A8.001 8.001 0 004.582 9m0 0H9m11 11v-5h-.581m0 0a8.003 8.003 0 01-15.357-2m15.357 2H15" />
                </svg>
                <span wire:loading.remove wire:target="checkAppUpdates">Cek Pembaruan Sistem</span>
                <span wire:loading wire:target="checkAppUpdates">Menghubungi Cloud Rilis...</span>
            </x-ui.button>

            <x-ui.button
                wire:click="clearCacheServer"
                wire:loading.attr="disabled"
                wire:confirm="Bersihkan seluruh cache server sekarang? (Cache aplikasi, rute, view, konfigurasi, dan OPcache akan direset)"
                variant="secondary"
                class="min-h-[44px]"
            >
                <svg class="w-4 h-4 mr-1.5" fill="none" viewBox="0 0 24 24" stroke="currentColor" aria-hidden="true">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 10V3L4 14h7v7l9-11h-7z"/>
                </svg>
                <span wire:loading.remove wire:target="clearCacheServer">Clear Cache Server</span>
                <span wire:loading wire:target="clearCacheServer">Membersihkan Cache...</span>
            </x-ui.button>

            <x-ui.button wire:click="openResetModal('transaksi_only')" variant="danger" class="min-h-[44px]">
                <svg class="w-4 h-4 mr-1.5" fill="none" viewBox="0 0 24 24" stroke="currentColor" aria-hidden="true">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"/>
                </svg>
                <span>Reset &amp; Pembersihan Data</span>
            </x-ui.button>
        </div>
    </div>

    @php
        $latestBackup = $backups[0] ?? null;
        $umurBackupJam = $latestBackup ? (int) floor((time() - $latestBackup['timestamp']) / 3600) : null;
        $backupAman = $latestBackup && $umurBackupJam !== null && $umurBackupJam <= 26;
    @endphp
    <x-ui.card title="Cadangan Terbaru" subtitle="Ringkasan keselamatan database — backup otomatis dibuat tiap 02.00 & 13.00">
        <div class="flex flex-col sm:flex-row sm:items-center gap-4 justify-between">
            <div class="grid grid-cols-2 sm:grid-cols-4 gap-3 text-xs flex-1">
                <div class="p-3 rounded-xl bg-slate-50 dark:bg-slate-800/50 border border-slate-200 dark:border-slate-700">
                    <p class="text-xs font-bold uppercase tracking-wider text-slate-500 dark:text-slate-400">Status</p>
                    <p class="font-bold mt-0.5 {{ $backupAman ? 'text-emerald-600 dark:text-emerald-400' : 'text-amber-600 dark:text-amber-400' }}">
                        {{ $backupAman ? 'AMAN' : ($latestBackup ? 'PERLU PERHATIAN' : 'BELUM ADA') }}
                    </p>
                </div>
                <div class="p-3 rounded-xl bg-slate-50 dark:bg-slate-800/50 border border-slate-200 dark:border-slate-700 min-w-0">
                    <p class="text-xs font-bold uppercase tracking-wider text-slate-500 dark:text-slate-400">Berkas</p>
                    <p class="font-mono font-bold text-slate-900 dark:text-white truncate mt-0.5">{{ $latestBackup['filename'] ?? '-' }}</p>
                </div>
                <div class="p-3 rounded-xl bg-slate-50 dark:bg-slate-800/50 border border-slate-200 dark:border-slate-700">
                    <p class="text-xs font-bold uppercase tracking-wider text-slate-500 dark:text-slate-400">Ukuran</p>
                    <p class="font-bold text-slate-900 dark:text-white tabular-nums font-mono mt-0.5">{{ $latestBackup['size_formatted'] ?? '-' }}</p>
                </div>
                <div class="p-3 rounded-xl bg-slate-50 dark:bg-slate-800/50 border border-slate-200 dark:border-slate-700">
                    <p class="text-xs font-bold uppercase tracking-wider text-slate-500 dark:text-slate-400">Umur</p>
                    <p class="font-bold mt-0.5 {{ $backupAman ? 'text-slate-900 dark:text-white' : 'text-amber-600 dark:text-amber-400' }}">
                        {{ $umurBackupJam === null ? '-' : $umurBackupJam . ' jam lalu' }}
                    </p>
                </div>
            </div>
            <div class="flex items-center gap-2 flex-wrap">
                @if($latestBackup)
                    <a
                        href="{{ route('pengaturan.database.download', ['filename' => $latestBackup['filename']]) }}"
                        class="px-4 py-2.5 rounded-lg bg-emerald-500/15 hover:bg-emerald-500/25 border border-emerald-500/30 text-emerald-700 dark:text-emerald-300 font-bold text-xs min-h-[44px] inline-flex items-center cursor-pointer transition-colors"
                    >
                        Unduh ke PC ini
                    </a>
                @endif
                <x-ui.button wire:click="buatBackup" wire:loading.attr="disabled" variant="primary" class="min-h-[44px]">
                    Buat Backup Sekarang
                </x-ui.button>
            </div>
        </div>
        @if(! $backupAman)
            <p class="text-xs text-amber-600 dark:text-amber-400 mt-3">
                Backup belum segar. Pastikan cron scheduler cloud aktif, atau tekan <strong>Buat Backup Sekarang</strong>.
            </p>
        @endif
    </x-ui.card>

    {{-- Koneksi Basis Data Aktif --}}
    <x-ui.card title="Koneksi Basis Data Aktif" subtitle="Status driver, host, dan database yang digunakan oleh sistem">
        <div class="space-y-4">
            <div class="grid grid-cols-1 sm:grid-cols-4 gap-3 text-xs">
                <div class="p-3 rounded-xl bg-slate-50 dark:bg-slate-800/50 border border-slate-200 dark:border-slate-700 space-y-1">
                    <span class="text-xs font-bold uppercase tracking-wider text-slate-500 dark:text-slate-400">Database Engine</span>
                    <div class="font-mono font-bold text-slate-900 dark:text-white uppercase">{{ $dbDriver }}</div>
                </div>
                <div class="p-3 rounded-xl bg-slate-50 dark:bg-slate-800/50 border border-slate-200 dark:border-slate-700 space-y-1">
                    <span class="text-xs font-bold uppercase tracking-wider text-slate-500 dark:text-slate-400">Host &amp; Port</span>
                    <div class="font-mono font-bold text-slate-900 dark:text-white truncate">{{ $dbDriver === 'sqlite' ? 'Lokal File' : $dbHost . ':' . $dbPort }}</div>
                </div>
                <div class="p-3 rounded-xl bg-slate-50 dark:bg-slate-800/50 border border-slate-200 dark:border-slate-700 space-y-1">
                    <span class="text-xs font-bold uppercase tracking-wider text-slate-500 dark:text-slate-400">Nama Database</span>
                    <div class="font-mono font-bold text-emerald-600 dark:text-emerald-400 truncate">{{ $dbDatabase }}</div>
                </div>
                <div class="p-3 rounded-xl bg-slate-50 dark:bg-slate-800/50 border border-slate-200 dark:border-slate-700 space-y-1">
                    <span class="text-xs font-bold uppercase tracking-wider text-slate-500 dark:text-slate-400">Status Koneksi</span>
                    <div class="flex items-center gap-1.5 font-bold {{ ($health['status'] ?? '') === 'healthy' ? 'text-emerald-600 dark:text-emerald-400' : 'text-rose-600 dark:text-rose-400' }}">
                        <span class="w-2 h-2 rounded-full {{ ($health['status'] ?? '') === 'healthy' ? 'bg-emerald-500' : 'bg-rose-500' }}"></span>
                        {{ ($health['status'] ?? '') === 'healthy' ? 'Terhubung Normal' : 'Ada Masalah' }}
                    </div>
                </div>
            </div>

            <div class="p-3.5 rounded-xl bg-indigo-500/5 border border-indigo-500/20 flex items-start gap-3">
                <svg class="w-5 h-5 text-indigo-600 dark:text-indigo-400 shrink-0 mt-0.5" fill="none" viewBox="0 0 24 24" stroke="currentColor" aria-hidden="true">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 15v2m-6 4h12a2 2 0 002-2v-6a2 2 0 00-2-2H6a2 2 0 00-2 2v6a2 2 0 002 2zm10-10V7a4 4 0 00-8 0v4h8z" />
                </svg>
                <div class="text-xs text-slate-600 dark:text-slate-300 leading-relaxed">
                    <span class="font-bold text-slate-900 dark:text-white">Kredensial Terkunci (Security Hardened):</span> Pengaturan username dan password database hanya dilakukan saat instalasi awal (<code class="text-indigo-600 dark:text-indigo-400 font-mono">public/install.php</code>). Untuk mengubah koneksi database, ubah langsung berkas <code class="text-indigo-600 dark:text-indigo-400 font-mono">.env</code> pada direktori server guna mencegah pencurian kredensial melalui browser.
                </div>
            </div>
        </div>
    </x-ui.card>

    {{-- Quick Action: Backup Sekarang & Upload Restore --}}
    <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
        <x-ui.card class="lg:col-span-2" title="Buat Cadangan (Backup) Sekarang" subtitle="Amankan seluruh skema database & data transaksi ke snapshot terkompresi">
            <div class="space-y-4">
                <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                    <div>
                        <label class="block text-xs font-semibold text-slate-700 dark:text-slate-300 mb-1.5">Destinasi / Tujuan Penyimpanan</label>
                        <select
                            wire:model.live="backupDestination"
                            class="w-full px-3 py-2 rounded-lg bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-700 text-xs text-slate-900 dark:text-white focus:outline-none focus:ring-2 focus:ring-indigo-500 min-h-[40px]"
                        >
                            <option value="local">Simpan di Server Lokal (Direktori Backups)</option>
                            <option value="download">Langsung Download ke Laptop/PC Saat Ini (.sql.gz / .zip)</option>
                            <option value="cloud">Kirim ke Cloud Storage (S3 / Google Drive via adapter)</option>
                        </select>
                    </div>

                    <div>
                        <label class="block text-xs font-semibold text-slate-700 dark:text-slate-300 mb-1.5">Retensi Rotasi Server (Hari)</label>
                        <input
                            type="number"
                            wire:model.live="keepDays"
                            min="1"
                            max="90"
                            class="w-full px-3 py-2 rounded-lg bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-700 text-xs text-slate-900 dark:text-white focus:outline-none focus:ring-2 focus:ring-indigo-500 min-h-[40px]"
                        >
                    </div>
                </div>

                @if($backupDestination === 'cloud')
                    <div class="p-3 rounded-xl bg-indigo-500/10 border border-indigo-500/20 text-xs text-indigo-700 dark:text-indigo-300 flex items-center justify-between gap-2 flex-wrap">
                        <div>
                            <span class="font-bold">Koneksi Cloud Storage Disk:</span>
                            <span class="font-mono text-slate-900 dark:text-white ml-1">{{ $cloudDisk }}</span>
                        </div>
                        <span class="text-xs text-slate-500 dark:text-slate-400">Pastikan AWS_BUCKET atau adapter cloud terisi di .env</span>
                    </div>
                @endif

                <div class="p-3 rounded-xl bg-slate-50 dark:bg-slate-800/50 border border-slate-200 dark:border-slate-700 flex items-center justify-between gap-3">
                    <div>
                        <span class="text-xs font-bold text-slate-900 dark:text-white block">Sertakan File Media &amp; APP_KEY (Full Snapshot Clone)</span>
                        <span class="text-xs text-slate-500 dark:text-slate-400">Bundel database, folder foto/media (storage/app/public), dan kunci enkripsi APP_KEY ke dalam arsip .zip untuk migrasi server 1:1.</span>
                    </div>
                    <label class="relative inline-flex items-center cursor-pointer ml-3 shrink-0">
                        <input type="checkbox" wire:model="isFullSnapshot" class="sr-only peer">
                        <div class="w-9 h-5 bg-slate-300 dark:bg-slate-700 peer-focus:outline-none rounded-full peer peer-checked:after:translate-x-full peer-checked:after:border-white after:content-[''] after:absolute after:top-[2px] after:left-[2px] after:bg-white after:border-slate-300 after:border after:rounded-full after:h-4 after:w-4 after:transition-transform peer-checked:bg-indigo-600"></div>
                    </label>
                </div>

                <div class="pt-2 flex justify-end">
                    <x-ui.button wire:click="buatBackup" wire:loading.attr="disabled" variant="primary" class="min-h-[44px]">
                        <svg class="w-4 h-4 mr-1.5" fill="none" viewBox="0 0 24 24" stroke="currentColor" aria-hidden="true">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 7H5a2 2 0 00-2 2v9a2 2 0 002 2h14a2 2 0 002-2V9a2 2 0 00-2-2h-3m-1 4l-3 3m0 0l-3-3m3 3V4"/>
                        </svg>
                        <span wire:loading.remove wire:target="buatBackup">Eksekusi Backup Sekarang</span>
                        <span wire:loading wire:target="buatBackup">Memproses Dump &amp; Gzip...</span>
                    </x-ui.button>
                </div>
            </div>
        </x-ui.card>

        <x-ui.card title="Pulihkan dari Berkas Luar" subtitle="Upload file .sql.gz, .sql, atau .zip snapshot clone dari laptop Anda (hingga 2GB)">
            <div
                class="space-y-3"
                x-data="{ isUploading: false, progress: 0 }"
                x-on:livewire-upload-start="isUploading = true; progress = 0"
                x-on:livewire-upload-finish="isUploading = false"
                x-on:livewire-upload-error="isUploading = false"
                x-on:livewire-upload-progress="progress = $event.detail.progress"
            >
                <div
                    class="p-4 border-2 border-dashed border-slate-300 dark:border-slate-700 rounded-xl text-center hover:border-emerald-500/60 transition-colors relative"
                    :class="isUploading ? 'opacity-60 pointer-events-none' : ''"
                >
                    <input type="file" wire:model="uploadedBackupFile" accept=".gz,.sql,.zip" class="hidden" id="upload-backup-input" :disabled="isUploading">
                    <label for="upload-backup-input" class="cursor-pointer block">
                        <svg class="w-8 h-8 text-slate-400 mx-auto mb-2" fill="none" viewBox="0 0 24 24" stroke="currentColor" aria-hidden="true">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 16v1a3 3 0 003 3h10a3 3 0 003-3v-1m-4-8l-4-4m0 0L8 8m4-4v12"/>
                        </svg>
                        <span class="text-xs font-bold text-slate-900 dark:text-white block">Pilih Berkas Backup (.sql.gz / .zip Snapshot)</span>
                        <span class="text-xs text-slate-500 dark:text-slate-400">Mendukung arsip database &amp; snapshot ZIP hingga 2 GB</span>
                    </label>
                </div>

                <div x-show="isUploading" x-cloak class="p-3 rounded-xl bg-slate-50 dark:bg-slate-800 border border-slate-200 dark:border-slate-700 space-y-2">
                    <div class="flex items-center justify-between text-xs">
                        <span class="text-slate-900 dark:text-white font-semibold flex items-center gap-2">
                            <svg class="animate-spin h-3.5 w-3.5 text-emerald-500" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" aria-hidden="true">
                                <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle>
                                <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8v8H4z"></path>
                            </svg>
                            Mengunggah berkas backup ke server...
                        </span>
                        <span class="font-mono text-emerald-600 dark:text-emerald-400 font-bold" x-text="progress + '%'"></span>
                    </div>
                    <div class="w-full bg-slate-200 dark:bg-slate-700 rounded-full h-2 overflow-hidden">
                        <div class="bg-emerald-500 h-2 rounded-full transition-[width] duration-200" :style="'width: ' + progress + '%'"></div>
                    </div>
                    <p class="text-xs text-slate-500 dark:text-slate-400">Harap jangan tutup atau refresh halaman sampai proses unggah selesai.</p>
                </div>

                @error('uploadedBackupFile')
                    <div class="p-2.5 rounded-lg bg-rose-500/10 border border-rose-500/30 text-xs text-rose-600 dark:text-rose-400">
                        {{ $message }}
                    </div>
                @enderror

                @if($uploadedBackupFile)
                    <div class="p-2.5 rounded-lg bg-emerald-500/10 border border-emerald-500/30 text-xs text-emerald-700 dark:text-emerald-300 flex items-center justify-between gap-2">
                        <span class="truncate max-w-[200px] font-semibold">{{ $uploadedBackupFile->getClientOriginalName() }}</span>
                        <button type="button" wire:click="openRestoreModal('uploaded')" class="font-bold underline text-slate-900 dark:text-white hover:text-emerald-600 cursor-pointer">
                            Lanjut Restore →
                        </button>
                    </div>
                @endif
            </div>
        </x-ui.card>
    </div>

    {{-- Daftar Berkas Cadangan di Server --}}
    <x-ui.card title="Daftar Berkas Cadangan di Server" subtitle="Riwayat snapshot database yang tersimpan di storage lokal PC server">
        <x-ui.dual-scroll>
            <table class="w-full text-left text-xs">
                <thead>
                    <tr class="text-xs uppercase tracking-wider text-slate-500 dark:text-slate-400 font-semibold border-b border-slate-200 dark:border-slate-800">
                        <th class="pb-2.5 px-3">Nama Berkas</th>
                        <th class="pb-2.5 px-3">Ukuran</th>
                        <th class="pb-2.5 px-3">Waktu Dibuat</th>
                        <th class="pb-2.5 px-3 text-center">Aksi / Tindakan</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-200 dark:divide-slate-800">
                    @forelse($backups as $b)
                        <tr class="hover:bg-slate-50 dark:hover:bg-slate-800/40 transition-colors">
                            <td class="py-3 px-3 font-mono font-bold text-slate-900 dark:text-white flex items-center gap-2">
                                <svg class="w-4 h-4 text-emerald-500 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" aria-hidden="true">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"/>
                                </svg>
                                <span>{{ $b['filename'] }}</span>
                            </td>
                            <td class="py-3 px-3 text-slate-600 dark:text-slate-300 tabular-nums font-mono">
                                {{ $b['size_formatted'] }}
                            </td>
                            <td class="py-3 px-3 text-slate-500 dark:text-slate-400 font-mono">
                                {{ $b['created_at'] }}
                            </td>
                            <td class="py-3 px-3 text-center">
                                <div class="inline-flex items-center gap-1.5">
                                    <a
                                        href="{{ route('pengaturan.database.download', ['filename' => $b['filename']]) }}"
                                        class="p-2 rounded-lg bg-slate-100 dark:bg-slate-800 hover:bg-slate-200 dark:hover:bg-slate-700 text-slate-700 dark:text-slate-200 transition-colors cursor-pointer inline-flex items-center justify-center"
                                        title="Download ke Laptop/PC ini"
                                        aria-label="Download backup"
                                    >
                                        <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" aria-hidden="true">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 16v1a3 3 0 003 3h10a3 3 0 003-3v-1m-4-4l-4 4m0 0l-4-4m4 4V4"/>
                                        </svg>
                                    </a>

                                    <x-ui.button wire:click="openRestoreModal('{{ $b['filename'] }}')" variant="secondary" size="sm" title="Pulihkan database dari berkas ini">
                                        Restore
                                    </x-ui.button>

                                    <x-ui.button
                                        wire:click="hapusBackup('{{ $b['filename'] }}')"
                                        wire:confirm="Yakin ingin menghapus berkas backup ini dari server?"
                                        variant="danger"
                                        size="sm"
                                        title="Hapus berkas"
                                        aria-label="Hapus berkas backup"
                                    >
                                        Hapus
                                    </x-ui.button>
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="4" class="py-8">
                                <x-ui.empty-state
                                    size="sm"
                                    icon="search"
                                    title="Belum Ada Backup"
                                    description="Belum ada berkas backup yang tersimpan di server."
                                />
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </x-ui.dual-scroll>
    </x-ui.card>

    {{-- Modal Konfirmasi Restore --}}
    @if($showRestoreModal)
        @teleport('body')
            <div
                class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-slate-950/60"
                role="dialog"
                aria-modal="true"
                aria-label="Konfirmasi Pemulihan Database"
            >
                <x-ui.card title="Konfirmasi Pemulihan Database" class="w-full max-w-md shadow-xl">
                    <div class="space-y-4">
                        <p class="text-xs text-slate-600 dark:text-slate-300">
                            Memulihkan database akan menimpa seluruh data sistem saat ini dengan isi berkas:
                            <strong class="text-slate-900 dark:text-white block mt-1 font-mono">{{ $selectedRestoreFile }}</strong>
                        </p>

                        <div class="p-3 rounded-xl bg-indigo-500/10 border border-indigo-500/20 text-xs text-indigo-700 dark:text-indigo-300">
                            Sistem akan otomatis membuat snapshot darurat pra-restore sebelum proses penimpaan dilakukan.
                        </div>

                        <div class="p-3 rounded-xl bg-amber-500/10 border border-amber-500/20 text-xs text-amber-700 dark:text-amber-300">
                            <strong>Perhatian:</strong> Proses restore data ukuran besar membutuhkan waktu 1-3 menit. Jangan tutup tab atau refresh halaman browser sampai notifikasi selesai muncul.
                        </div>

                        <div>
                            <label class="block text-xs font-semibold text-slate-700 dark:text-slate-300 mb-1">APP_KEY Server Sumber <span class="font-normal text-slate-500 dark:text-slate-400">(opsional, untuk .sql.gz dari server lain)</span></label>
                            <input type="password" wire:model="restoreAppKey" placeholder="base64:..." autocomplete="off"
                                class="w-full px-3 py-2 rounded-lg bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-700 text-xs font-mono text-slate-900 dark:text-white focus:outline-none focus:ring-2 focus:ring-indigo-500">
                            <p class="mt-1 text-xs text-slate-500 dark:text-slate-400">Isi kalau backup berasal dari server lain. Tanpa ini, data terenkripsi akan error &quot;MAC is invalid&quot;.</p>
                        </div>

                        <div>
                            <label class="block text-xs font-semibold text-slate-700 dark:text-slate-300 mb-1">Masukkan Kata Sandi Anda untuk Otorisasi:</label>
                            <input type="password" wire:model="confirmPassword" placeholder="Kata sandi akun saat ini"
                                class="w-full px-3 py-2 rounded-lg bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-700 text-xs text-slate-900 dark:text-white focus:outline-none focus:ring-2 focus:ring-indigo-500">
                        </div>

                        <div>
                            <label class="block text-xs font-semibold text-slate-700 dark:text-slate-300 mb-1">
                                APP_KEY produksi <span class="text-slate-500 dark:text-slate-400 font-normal">(opsional, untuk .sql/.sql.gz)</span>
                            </label>
                            <input type="text" wire:model.defer="restoreAppKey" placeholder="base64:...."
                                class="w-full px-3 py-2 rounded-lg bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-700 text-xs font-mono text-slate-900 dark:text-white focus:outline-none focus:ring-2 focus:ring-indigo-500">
                            <p class="text-xs text-amber-600 dark:text-amber-300 mt-1">
                                Isi hanya bila backup bukan Full Snapshot ZIP, atau bila masih muncul <span class="font-mono">The MAC is invalid</span>. Salin dari <span class="font-mono">.env</span> produksi.
                            </p>
                        </div>

                        <div class="flex justify-end gap-2 pt-2 border-t border-slate-200 dark:border-slate-700">
                            <x-ui.button wire:click="$set('showRestoreModal', false)" variant="ghost" class="min-h-11">
                                Batal
                            </x-ui.button>
                            <x-ui.button wire:click="eksekusiRestore" wire:loading.attr="disabled" variant="primary" class="min-h-11">
                                <span wire:loading.remove wire:target="eksekusiRestore">Ya, Pulihkan Database</span>
                                <span wire:loading wire:target="eksekusiRestore">Memulihkan...</span>
                            </x-ui.button>
                        </div>
                    </div>
                </x-ui.card>
            </div>
        @endteleport
    @endif

    {{-- Modal Konfirmasi Enterprise Reset & Purge Data --}}
    @if($showResetModal)
        @teleport('body')
            <div
                class="fixed inset-0 z-50 flex items-center justify-center p-3 sm:p-4 bg-slate-950/60 overflow-y-auto"
                role="dialog"
                aria-modal="true"
                aria-label="Manajemen dan Reset Data Sistem"
            >
                <x-ui.card
                    title="Manajemen &amp; Reset Data Sistem (Enterprise Purge)"
                    subtitle="Pilih skenario pembersihan data yang sesuai dengan tahapan operasional bisnis Anda."
                    class="w-full max-w-2xl my-6 max-h-[92vh] overflow-y-auto shadow-xl"
                >
                    <x-slot:action>
                        <x-ui.button wire:click="$set('showResetModal', false)" variant="ghost" size="sm" class="min-h-11 min-w-11" aria-label="Tutup">
                            <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/></svg>
                        </x-ui.button>
                    </x-slot:action>

                    <div class="space-y-5">
                        <div class="flex items-center gap-2.5 p-3 rounded-xl bg-emerald-500/10 border border-emerald-500/25 text-xs text-emerald-700 dark:text-emerald-300">
                            <div>
                                <span class="font-bold">Perlindungan Snapshot Otomatis:</span>
                                <span> Sistem secara otomatis membuat file cadangan SQL darurat sebelum operasi pembersihan dijalankan.</span>
                            </div>
                        </div>

                        <div>
                            <label class="block text-xs font-bold text-slate-700 dark:text-slate-200 mb-2.5">Pilih Skenario Pembersihan Data:</label>
                            <div class="grid grid-cols-1 sm:grid-cols-2 gap-2.5">
                                <div wire:click="$set('resetMode', 'transaksi_only')"
                                    class="p-3.5 rounded-xl border text-left cursor-pointer transition-colors {{ $resetMode === 'transaksi_only' ? 'bg-emerald-500/10 border-emerald-500' : 'bg-slate-50 dark:bg-slate-800/50 border-slate-200 dark:border-slate-700' }}">
                                    <div class="flex items-center justify-between mb-1.5">
                                        <span class="text-xs font-bold text-slate-900 dark:text-white">Reset Transaksional</span>
                                        <x-ui.badge :variant="$resetMode === 'transaksi_only' ? 'success' : 'default'">SIAP GO-LIVE</x-ui.badge>
                                    </div>
                                    <p class="text-xs text-slate-600 dark:text-slate-400 leading-snug">Hapus data uji coba (kasir, servis, jurnal, stok opname). Master part &amp; akun tetap utuh.</p>
                                </div>

                                <div wire:click="$set('resetMode', 'master_and_transaksi')"
                                    class="p-3.5 rounded-xl border text-left cursor-pointer transition-colors {{ $resetMode === 'master_and_transaksi' ? 'bg-sky-500/10 border-sky-500' : 'bg-slate-50 dark:bg-slate-800/50 border-slate-200 dark:border-slate-700' }}">
                                    <div class="flex items-center justify-between mb-1.5">
                                        <span class="text-xs font-bold text-slate-900 dark:text-white">Transaksi + Katalog Part</span>
                                        <x-ui.badge :variant="$resetMode === 'master_and_transaksi' ? 'info' : 'default'">RE-MIGRASI</x-ui.badge>
                                    </div>
                                    <p class="text-xs text-slate-600 dark:text-slate-400 leading-snug">Hapus transaksi &amp; master produk, brand, supplier, pelanggan. Cabang &amp; akun staf aman.</p>
                                </div>

                                <div wire:click="$set('resetMode', 'factory_reset')"
                                    class="p-3.5 rounded-xl border text-left cursor-pointer transition-colors {{ $resetMode === 'factory_reset' ? 'bg-amber-500/10 border-amber-500' : 'bg-slate-50 dark:bg-slate-800/50 border-slate-200 dark:border-slate-700' }}">
                                    <div class="flex items-center justify-between mb-1.5">
                                        <span class="text-xs font-bold text-slate-900 dark:text-white">Factory Reset</span>
                                        <x-ui.badge :variant="$resetMode === 'factory_reset' ? 'warning' : 'default'">SETELAN AWAL</x-ui.badge>
                                    </div>
                                    <p class="text-xs text-slate-600 dark:text-slate-400 leading-snug">Reset ke konfigurasi bawaan awal rilis. Seeder standar dipasang ulang, user kembali ke default.</p>
                                </div>

                                <div wire:click="$set('resetMode', 'full_wipe')"
                                    class="p-3.5 rounded-xl border text-left cursor-pointer transition-colors {{ $resetMode === 'full_wipe' ? 'bg-rose-500/10 border-rose-500' : 'bg-slate-50 dark:bg-slate-800/50 border-slate-200 dark:border-slate-700' }}">
                                    <div class="flex items-center justify-between mb-1.5">
                                        <span class="text-xs font-bold text-slate-900 dark:text-white">Pembersihan Total (Full Wipe)</span>
                                        <x-ui.badge :variant="$resetMode === 'full_wipe' ? 'danger' : 'default'">TOTAL ERASE</x-ui.badge>
                                    </div>
                                    <p class="text-xs text-slate-600 dark:text-slate-400 leading-snug">Kosongkan seluruh data tabel aplikasi. Mempertahankan 1 akun super admin aktif.</p>
                                </div>
                            </div>
                        </div>

                        <div class="p-4 rounded-xl bg-slate-50 dark:bg-slate-800/50 border border-slate-200 dark:border-slate-700 space-y-2 text-xs">
                            <div class="flex items-center gap-2">
                                <span class="w-2 h-2 rounded-full {{ in_array($resetMode, ['factory_reset', 'full_wipe']) ? 'bg-rose-500' : 'bg-amber-500' }}"></span>
                                <h5 class="font-bold text-slate-900 dark:text-white uppercase tracking-wider text-xs">Dampak Pembersihan Terpilih:</h5>
                            </div>

                            @if($resetMode === 'transaksi_only')
                                <div class="space-y-1.5 text-xs text-slate-600 dark:text-slate-300">
                                    <p class="font-semibold text-rose-600 dark:text-rose-400">Data yang DIHAPUS:</p>
                                    <p>• Transaksi POS Kasir, tiket servis &amp; pemakaian sparepart, riwayat kas laci, pergerakan stok/mutasi/opname, PO, GRN, jurnal akuntansi, piutang &amp; utang.</p>
                                    <p class="font-semibold text-emerald-600 dark:text-emerald-400 pt-1">Data yang DIPERTAHANKAN:</p>
                                    <p>• Master Produk, Varian SKU, Kategori, Brand, Tipe HP, Data Pelanggan, Supplier, Cabang Toko, Akun Staf &amp; Hak Akses RBAC.</p>
                                </div>
                            @elseif($resetMode === 'master_and_transaksi')
                                <div class="space-y-1.5 text-xs text-slate-600 dark:text-slate-300">
                                    <p class="font-semibold text-rose-600 dark:text-rose-400">Data yang DIHAPUS:</p>
                                    <p>• Seluruh data transaksi + seluruh katalog master part (produk, varian SKU, brand, kategori, tipe HP, harga tier) serta data kontak pelanggan &amp; supplier.</p>
                                    <p class="font-semibold text-emerald-600 dark:text-emerald-400 pt-1">Data yang DIPERTAHANKAN:</p>
                                    <p>• Lokasi Cabang Toko Fisik, Gudang, Rak Part, Akun Staf &amp; Role Spatie RBAC, Chart of Accounts (COA), dan Konfigurasi Toko.</p>
                                </div>
                            @elseif($resetMode === 'factory_reset')
                                <div class="space-y-1.5 text-xs text-slate-600 dark:text-slate-300">
                                    <p class="font-semibold text-rose-600 dark:text-rose-400">Data yang DIHAPUS:</p>
                                    <p>• Seluruh data operasional, master kustom, cabang kustom, dan akun pengguna tambahan.</p>
                                    <p class="font-semibold text-emerald-600 dark:text-emerald-400 pt-1">Setelan yang DIPASANG ULANG (Seeder Bawaan):</p>
                                    <p>• Role &amp; Izin standar (Spatie), Cabang Utama (CBG-01), Tier Membership standar, COA standar retail, dan Akun resmi bawaan dengan password <code class="text-slate-900 dark:text-white bg-slate-200 dark:bg-slate-700 px-1 py-0.5 rounded font-mono">Password123!</code>.</p>
                                </div>
                            @elseif($resetMode === 'full_wipe')
                                <div class="space-y-1.5 text-xs text-slate-600 dark:text-slate-300">
                                    <p class="font-semibold text-rose-600 dark:text-rose-400">Data yang DIHAPUS BERSIH:</p>
                                    <p>• Seluruh tabel data aplikasi tanpa terkecuali (transaksi, produk, kontak, log, pengaturan, dan cabang).</p>
                                    <p class="font-semibold text-emerald-600 dark:text-emerald-400 pt-1">Jaminan Anti-Lockout:</p>
                                    <p>• Sistem secara otomatis menjaga 1 akun Super Administrator aktif dan Cabang Utama agar sesi login Anda tidak terputus dan aplikasi tidak mengalami galat 500.</p>
                                </div>
                            @endif
                        </div>

                        @if($resetMode === 'transaksi_only')
                            <div class="p-3.5 rounded-xl bg-slate-50 dark:bg-slate-800/50 border border-slate-200 dark:border-slate-700 space-y-2">
                                <label class="flex items-center gap-2.5 text-xs text-slate-700 dark:text-slate-300 cursor-pointer">
                                    <input type="checkbox" wire:model="resetZeroStock" class="accent-emerald-600 w-4 h-4 rounded" />
                                    <span>Nolkan kuantitas stok fisik di gudang (<code class="font-mono">jumlah = 0</code>) untuk persiapan stock opname awal</span>
                                </label>
                                <label class="flex items-center gap-2.5 text-xs text-slate-700 dark:text-slate-300 cursor-pointer">
                                    <input type="checkbox" wire:model="resetUserPasswords" class="accent-emerald-600 w-4 h-4 rounded" />
                                    <span>Reset kata sandi seluruh staf ke standar (<code class="font-mono">Password123!</code>)</span>
                                </label>
                            </div>
                        @endif

                        <div class="space-y-3 pt-2 border-t border-slate-200 dark:border-slate-700">
                            <div>
                                <label class="block text-xs font-semibold text-slate-700 dark:text-slate-300 mb-1">
                                    Ketik persis teks konfirmasi: <span class="text-slate-900 dark:text-white font-mono font-bold select-all bg-slate-200 dark:bg-slate-700 px-1.5 py-0.5 rounded">{{ $this->expectedConfirmationText }}</span>
                                </label>
                                <input type="text" wire:model="confirmResetText" placeholder="Ketik teks konfirmasi di sini"
                                    class="w-full px-3.5 py-2.5 rounded-lg bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-700 text-xs text-slate-900 dark:text-white focus:outline-none focus:ring-2 focus:ring-rose-500 font-mono">
                            </div>

                            <div>
                                <label class="block text-xs font-semibold text-slate-700 dark:text-slate-300 mb-1">Masukkan Kata Sandi Akun Anda Saat Ini:</label>
                                <input type="password" wire:model="confirmPassword" placeholder="Kata sandi akun Anda untuk validasi"
                                    class="w-full px-3.5 py-2.5 rounded-lg bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-700 text-xs text-slate-900 dark:text-white focus:outline-none focus:ring-2 focus:ring-rose-500">
                            </div>
                        </div>

                        <div class="flex flex-col-reverse sm:flex-row items-center justify-end gap-2.5 pt-2">
                            <x-ui.button wire:click="$set('showResetModal', false)" variant="ghost" class="w-full sm:w-auto min-h-11">
                                Batal
                            </x-ui.button>
                            <x-ui.button wire:click="eksekusiReset" wire:loading.attr="disabled" variant="danger" class="w-full sm:w-auto min-h-11">
                                <span wire:loading.remove wire:target="eksekusiReset">Eksekusi Pembersihan Data</span>
                                <span wire:loading wire:target="eksekusiReset">Memproses Pembersihan Database...</span>
                            </x-ui.button>
                        </div>
                    </div>
                </x-ui.card>
            </div>
        @endteleport
    @endif

    {{-- Modal Pusat Pembaruan Sistem --}}
    @if($showUpdateModal)
        @teleport('body')
            <div
                class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-slate-950/60"
                role="dialog"
                aria-modal="true"
                aria-label="Pusat Pembaruan Sistem Bremspace"
            >
                <x-ui.card
                    title="Pusat Pembaruan Sistem Bremspace"
                    subtitle="Saluran pembaruan resmi otomatis — aman, terverifikasi, dan menjaga keutuhan basis data."
                    class="w-full max-w-2xl max-h-[90vh] overflow-y-auto shadow-xl"
                >
                    <x-slot:action>
                        <div class="flex items-center gap-2">
                            <x-ui.badge variant="success">Cloud Rilis Resmi</x-ui.badge>
                            <x-ui.button wire:click="$set('showUpdateModal', false)" variant="ghost" size="sm" class="min-h-11 min-w-11" aria-label="Tutup">
                                <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/></svg>
                            </x-ui.button>
                        </div>
                    </x-slot:action>

                    <div class="space-y-5">
                        <div class="grid grid-cols-1 sm:grid-cols-3 gap-2.5 text-xs">
                            <div class="p-3.5 rounded-xl bg-slate-50 dark:bg-slate-800/50 border border-slate-200 dark:border-slate-700 space-y-1">
                                <div class="text-xs text-slate-500 dark:text-slate-400 uppercase font-bold tracking-wider">Versi Sistem</div>
                                <div class="font-mono font-black text-slate-900 dark:text-white text-sm">v{{ ltrim($currentVersionInfo['version'] ?? '1.0.0', 'v') }}</div>
                                <div class="text-xs text-slate-500 dark:text-slate-400">Rilis Publik Stabil</div>
                            </div>
                            <div class="p-3.5 rounded-xl bg-slate-50 dark:bg-slate-800/50 border border-slate-200 dark:border-slate-700 space-y-1">
                                <div class="text-xs text-slate-500 dark:text-slate-400 uppercase font-bold tracking-wider">Mode Lingkungan</div>
                                <div class="font-bold text-emerald-600 dark:text-emerald-400 text-xs">
                                    {{ ($currentVersionInfo['is_docker'] ?? false) ? 'Docker Container (Aman)' : 'Standalone / Native' }}
                                </div>
                                <div class="text-xs text-slate-500 dark:text-slate-400">Database Terisolasi Lokal</div>
                            </div>
                            <div class="p-3.5 rounded-xl bg-slate-50 dark:bg-slate-800/50 border border-slate-200 dark:border-slate-700 space-y-1">
                                <div class="text-xs text-slate-500 dark:text-slate-400 uppercase font-bold tracking-wider">Pembaruan Terakhir</div>
                                <div class="font-bold text-slate-900 dark:text-white text-xs truncate">{{ $currentVersionInfo['date'] ?? '-' }}</div>
                                <div class="text-xs text-slate-500 dark:text-slate-400">Status sinkronisasi aktif</div>
                            </div>
                        </div>

                        @if($updateCheckResult)
                            @if($updateCheckResult['status'] === 'update_available')
                                <div class="p-4 rounded-xl bg-indigo-500/10 border border-indigo-500/30 space-y-3">
                                    <div class="flex items-center justify-between flex-wrap gap-2">
                                        <x-ui.badge variant="info">{{ $updateCheckResult['commits_behind'] ?? 1 }} Pembaruan Baru Tersedia!</x-ui.badge>
                                        <span class="text-xs text-slate-600 dark:text-slate-300">Siap dipasang ke sistem Anda</span>
                                    </div>

                                    @if(!empty($updateCheckResult['changelog']))
                                        <div>
                                            <h4 class="text-xs font-bold text-slate-900 dark:text-white mb-2">Ringkasan Peningkatan Fitur &amp; Perbaikan:</h4>
                                            <div class="space-y-1.5 max-h-48 overflow-y-auto pr-1">
                                                @foreach($updateCheckResult['changelog'] as $log)
                                                    <div class="p-2.5 rounded-lg bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-700 text-xs flex items-start gap-2.5">
                                                        <span class="text-emerald-500 font-bold">+</span>
                                                        <div class="flex-1 min-w-0">
                                                            <div class="text-slate-900 dark:text-white font-medium text-xs leading-snug">{{ $log['subject'] }}</div>
                                                            <div class="text-xs text-slate-500 dark:text-slate-400 mt-0.5">{{ $log['date'] }}</div>
                                                        </div>
                                                    </div>
                                                @endforeach
                                            </div>
                                        </div>
                                    @endif
                                </div>

                                @if($updateCheckResult['is_docker'] ?? false)
                                    <div class="p-4 rounded-xl bg-sky-500/10 border border-sky-500/30 space-y-3">
                                        <div class="text-sky-600 dark:text-sky-400 font-bold text-xs">
                                            Lingkungan Docker Container Terdeteksi (Model B Protected)
                                        </div>
                                        <p class="text-xs text-slate-600 dark:text-slate-300 leading-relaxed">
                                            Sistem Anda terpasang dalam kontainer Docker terisolasi. Seluruh basis data transaksi Anda tersimpan aman secara persisten di penyimpanan lokal dan tidak akan hilang.
                                        </p>
                                        <div class="p-3.5 rounded-lg bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-700 space-y-2 text-xs">
                                            <div class="text-xs font-bold text-slate-900 dark:text-white">Cara Memperbarui Kontainer ke Rilis Terbaru:</div>
                                            <div class="flex items-start gap-2 text-xs text-slate-700 dark:text-slate-200">
                                                <x-ui.badge variant="warning">Windows</x-ui.badge>
                                                <span>Dobel-klik berkas <code class="bg-slate-100 dark:bg-slate-800 px-1.5 py-0.5 rounded font-mono font-bold">update-system.bat</code> di folder instalasi Bremspace Anda.</span>
                                            </div>
                                            <div class="flex items-start gap-2 text-xs text-slate-700 dark:text-slate-200">
                                                <x-ui.badge variant="info">Linux / Mac</x-ui.badge>
                                                <span>Buka terminal di folder instalasi lalu jalankan <code class="bg-slate-100 dark:bg-slate-800 px-1.5 py-0.5 rounded font-mono font-bold">./update-system.sh</code></span>
                                            </div>
                                        </div>
                                        <div class="pt-1 flex items-center justify-between flex-wrap gap-2">
                                            <span class="text-xs text-slate-500 dark:text-slate-400 italic">* Skrip otomatis menarik kontainer rilis resmi &amp; migrasi skema database.</span>
                                            <x-ui.button wire:click="syncDatabaseSchema" wire:loading.attr="disabled" variant="secondary" size="sm">
                                                <span wire:loading.remove wire:target="syncDatabaseSchema">Sinkronkan Skema Database &amp; Cache</span>
                                                <span wire:loading wire:target="syncDatabaseSchema">Menyinkronkan...</span>
                                            </x-ui.button>
                                        </div>
                                    </div>
                                @else
                                    <div class="pt-2">
                                        <x-ui.button
                                            wire:click="applyAppUpdate"
                                            wire:loading.attr="disabled"
                                            wire:confirm="Pasang pembaruan sekarang? Seluruh modul dan skema database akan disinkronkan otomatis tanpa mengubah data transaksi Anda."
                                            variant="primary"
                                            class="w-full min-h-[44px]"
                                        >
                                            <span wire:loading.remove wire:target="applyAppUpdate">Pasang Pembaruan Sekarang</span>
                                            <span wire:loading wire:target="applyAppUpdate">Sedang Mengunduh &amp; Memasang Pembaruan...</span>
                                        </x-ui.button>
                                    </div>
                                @endif
                            @elseif($updateCheckResult['status'] === 'up_to_date')
                                <div class="p-5 rounded-xl bg-emerald-500/10 border border-emerald-500/30 text-center space-y-2">
                                    <h4 class="text-xs font-bold text-emerald-700 dark:text-emerald-300">Aplikasi Anda Sudah Menggunakan Versi Terbaru</h4>
                                    <p class="text-xs text-slate-600 dark:text-slate-300 max-w-md mx-auto">
                                        Seluruh modul bisnis, komponen kasir, dan skema basis data berjalan pada rilis resmi paling mutakhir.
                                    </p>
                                    <div class="pt-2">
                                        <x-ui.button wire:click="checkAppUpdates" wire:loading.attr="disabled" variant="secondary" size="sm">
                                            <span wire:loading.remove wire:target="checkAppUpdates">Periksa Ulang Pembaruan</span>
                                            <span wire:loading wire:target="checkAppUpdates">Memeriksa...</span>
                                        </x-ui.button>
                                    </div>
                                </div>
                            @else
                                <div class="p-4 rounded-xl bg-rose-500/10 border border-rose-500/30 text-xs text-rose-700 dark:text-rose-300 space-y-2">
                                    <div class="font-bold">Gagal Menghubungi Server Pembaruan:</div>
                                    <div>{{ $updateCheckResult['message'] ?? 'Pastikan koneksi internet server aktif.' }}</div>
                                    <x-ui.button wire:click="checkAppUpdates" wire:loading.attr="disabled" variant="danger" size="sm">
                                        Coba Lagi
                                    </x-ui.button>
                                </div>
                            @endif
                        @endif

                        @if(!empty($updateLogs))
                            <div class="p-3.5 rounded-xl bg-slate-900 border border-slate-800 space-y-1.5 text-xs font-mono">
                                <div class="text-xs font-bold text-slate-400 uppercase tracking-wider">Tahapan Proses Pembaruan:</div>
                                @foreach($updateLogs as $ulog)
                                    <div class="text-emerald-400 text-xs">{{ $ulog }}</div>
                                @endforeach
                            </div>
                        @endif

                        <div class="flex flex-col sm:flex-row items-center justify-between gap-3 pt-3 border-t border-slate-200 dark:border-slate-700">
                            <p class="text-xs text-slate-500 dark:text-slate-400">
                                * Seluruh data transaksi, pelanggan, dan keuangan terproteksi aman selama proses pembaruan.
                            </p>
                            <x-ui.button wire:click="$set('showUpdateModal', false)" variant="ghost" class="w-full sm:w-auto min-h-11">
                                Tutup
                            </x-ui.button>
                        </div>
                    </div>
                </x-ui.card>
            </div>
        @endteleport
    @endif
</div>
