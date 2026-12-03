{{-- Tab: QRIS Toko & Dinamis --}}
<div class="space-y-6">
    <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
        <div class="lg:col-span-2 space-y-6">
            <x-ui.card title="Cakupan Cabang Toko" subtitle="Pilih cabang spesifik atau buat konfigurasi global default">
                <div class="flex flex-col sm:flex-row items-start sm:items-center justify-between gap-4">
                    <div class="w-full sm:w-80">
                        <label class="block text-xs font-semibold text-slate-700 dark:text-slate-300 mb-1.5">Target Cabang</label>
                        <select wire:model.live="qrisForm.cabang_id" class="w-full px-3.5 py-2.5 rounded-lg border border-slate-200 dark:border-slate-700 bg-white dark:bg-slate-900 text-xs font-bold text-slate-900 dark:text-white focus:outline-none focus:ring-2 focus:ring-indigo-500">
                            <option value="">Global (Semua Cabang Toko)</option>
                            @foreach($cabangs as $cb)
                                <option value="{{ $cb->id }}">Cabang: {{ $cb->nama }} ({{ $cb->kode }})</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="text-xs text-slate-500 dark:text-slate-400">
                        <span>QRIS cabang spesifik akan diutamakan di kasir cabang terkait. Jika belum ada, sistem otomatis memakai QRIS Global.</span>
                    </div>
                </div>
            </x-ui.card>

            <x-ui.card title="Unggah Foto QRIS Toko" subtitle="Unggah foto QRIS statis toko untuk didekode dan diurai otomatis oleh server">
                <div class="space-y-4">
                    <div>
                        <label for="qris-file-input" class="w-full px-5 py-6 rounded-xl border-2 border-dashed border-slate-300 dark:border-slate-700 hover:border-indigo-500 bg-slate-50 dark:bg-slate-800/30 text-center cursor-pointer transition-colors flex flex-col items-center justify-center gap-2 group">
                            <div class="w-12 h-12 rounded-xl bg-indigo-500/10 group-hover:bg-indigo-500/20 text-indigo-600 dark:text-indigo-400 flex items-center justify-center transition-colors">
                                <svg class="w-6 h-6" fill="none" viewBox="0 0 24 24" stroke="currentColor" aria-hidden="true">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 16l4.586-4.586a2 2 0 012.828 0L16 16m-2-2l1.586-1.586a2 2 0 012.828 0L20 14m-6-6h.01M6 20h12a2 2 0 002-2V6a2 2 0 00-2-2H6a2 2 0 00-2 2v12a2 2 0 002 2z" />
                                </svg>
                            </div>
                            <div class="text-center">
                                <span class="text-sm font-bold text-slate-800 dark:text-white block group-hover:text-indigo-600 dark:group-hover:text-indigo-400 transition-colors">Pilih Berkas Foto / Tangkapan Layar QRIS Toko</span>
                                <span class="text-xs text-slate-500 dark:text-slate-400 mt-0.5 block">Format JPG, PNG, atau WebP (Diproses &amp; didekode otomatis di server via multi-pass GD)</span>
                            </div>
                        </label>
                        <input type="file" id="qris-file-input" accept="image/*" wire:model="qrisImageFile" class="hidden" />
                    </div>

                    <div wire:loading wire:target="qrisImageFile, scanImageViaServer" class="p-3.5 rounded-xl bg-indigo-500/10 border border-indigo-500/20 flex items-center gap-3 text-xs text-indigo-600 dark:text-indigo-400 font-bold">
                        <svg class="animate-spin h-4 w-4 shrink-0" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" aria-hidden="true">
                            <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle>
                            <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4zm2 5.291A7.962 7.962 0 014 12H0c0 3.042 1.135 5.824 3 7.938l3-2.647z"></path>
                        </svg>
                        <span>Sedang mengunggah dan mendekode QRIS di server (multi-pass auto-orient &amp; contrast)...</span>
                    </div>

                    @if($qrisScanError)
                        <div class="p-3.5 rounded-xl bg-rose-500/10 border border-rose-500/25 text-xs text-rose-600 dark:text-rose-400 font-medium flex items-start gap-2">
                            <svg class="w-4 h-4 shrink-0 mt-0.5" fill="none" viewBox="0 0 24 24" stroke="currentColor" aria-hidden="true">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4m0 4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z" />
                            </svg>
                            <span>{{ $qrisScanError }}</span>
                        </div>
                    @endif

                    @if($qrisImageFile)
                        <div class="flex items-center justify-between p-3 rounded-xl bg-slate-50 dark:bg-slate-800 border border-slate-200 dark:border-slate-700 text-xs gap-2">
                            <span class="text-slate-600 dark:text-slate-300">File terpilih: <strong class="text-slate-900 dark:text-white">{{ $qrisImageFile->getClientOriginalName() }}</strong></span>
                            <x-ui.button wire:click="scanImageViaServer" wire:loading.attr="disabled" variant="primary" size="sm">
                                <span wire:loading.remove wire:target="scanImageViaServer">Pindai Ulang via Server</span>
                                <span wire:loading wire:target="scanImageViaServer">Memindai...</span>
                            </x-ui.button>
                        </div>
                    @endif

                    <div class="pt-2">
                        <label class="text-xs font-semibold text-slate-700 dark:text-slate-300 mb-1.5 flex items-center justify-between">
                            <span>Kode Payload EMVCo (Teks Mentah QRIS)</span>
                            <span class="text-xs text-slate-400 font-normal">Diawali 000201...</span>
                        </label>
                        <textarea
                            wire:model.live.debounce.500ms="qrisForm.payload_static"
                            rows="3"
                            class="w-full px-3.5 py-2.5 rounded-lg border border-slate-200 dark:border-slate-700 bg-white dark:bg-slate-900 text-xs font-mono text-slate-900 dark:text-white break-all focus:outline-none focus:ring-2 focus:ring-indigo-500"
                            placeholder="00020101021126610016ID.CO.QRIS.WWW..."
                        ></textarea>
                        <div class="mt-2 flex justify-end">
                            <x-ui.button wire:click="parseUploadedPayload" variant="secondary" size="sm">
                                Uraikan Metadata Payload
                            </x-ui.button>
                        </div>
                    </div>
                </div>
            </x-ui.card>

            <x-ui.card title="Informasi Merchant QRIS" subtitle="Data hasil parsing yang akan tertera pada QR dinamis">
                <div class="space-y-4">
                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                        <div>
                            <label class="block text-xs font-semibold text-slate-700 dark:text-slate-300 mb-1">Nama Merchant (Tag 59) *</label>
                            <input type="text" wire:model="qrisForm.merchant_name" class="w-full px-3.5 py-2.5 rounded-lg border border-slate-200 dark:border-slate-700 bg-white dark:bg-slate-900 text-xs font-bold text-slate-900 dark:text-white focus:outline-none focus:ring-2 focus:ring-indigo-500" placeholder="Contoh: BREMSPACE STORE" />
                            @error('qrisForm.merchant_name') <span class="text-xs text-rose-600 dark:text-rose-400">{{ $message }}</span> @enderror
                        </div>
                        <div>
                            <label class="block text-xs font-semibold text-slate-700 dark:text-slate-300 mb-1">Kota Merchant (Tag 60)</label>
                            <input type="text" wire:model="qrisForm.merchant_city" class="w-full px-3.5 py-2.5 rounded-lg border border-slate-200 dark:border-slate-700 bg-white dark:bg-slate-900 text-xs font-medium text-slate-900 dark:text-white focus:outline-none focus:ring-2 focus:ring-indigo-500" placeholder="Contoh: JAKARTA" />
                        </div>
                    </div>

                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                        <div>
                            <label class="block text-xs font-semibold text-slate-700 dark:text-slate-300 mb-1">NMID (National Merchant ID)</label>
                            <input type="text" wire:model="qrisForm.nmid" class="w-full px-3.5 py-2.5 rounded-lg border border-slate-200 dark:border-slate-700 bg-white dark:bg-slate-900 text-xs font-mono text-slate-900 dark:text-white focus:outline-none focus:ring-2 focus:ring-indigo-500" placeholder="ID102..." />
                        </div>
                        <div>
                            <label class="block text-xs font-semibold text-slate-700 dark:text-slate-300 mb-1">Kode Pos (Tag 61)</label>
                            <input type="text" wire:model="qrisForm.postal_code" class="w-full px-3.5 py-2.5 rounded-lg border border-slate-200 dark:border-slate-700 bg-white dark:bg-slate-900 text-xs font-mono text-slate-900 dark:text-white focus:outline-none focus:ring-2 focus:ring-indigo-500" placeholder="12345" />
                        </div>
                    </div>

                    <div class="pt-2 border-t border-slate-200 dark:border-slate-800 flex items-center justify-between gap-3">
                        <div>
                            <span class="text-xs font-bold text-slate-900 dark:text-white block">Status Penggunaan</span>
                            <span class="text-xs text-slate-500 dark:text-slate-400">Aktifkan agar metode QRIS kasir otomatis menampilkan QR ini</span>
                        </div>
                        <label class="relative inline-flex items-center cursor-pointer shrink-0">
                            <input type="checkbox" wire:model="qrisForm.is_active" class="sr-only peer">
                            <div class="w-11 h-6 bg-slate-300 dark:bg-slate-700 peer-focus:outline-none rounded-full peer peer-checked:after:translate-x-full peer-checked:after:border-white after:content-[''] after:absolute after:top-[2px] after:left-[2px] after:bg-white after:border-slate-300 after:border after:rounded-full after:h-5 after:w-5 after:transition-transform peer-checked:bg-emerald-500"></div>
                        </label>
                    </div>
                </div>
            </x-ui.card>
        </div>

        <div class="space-y-6">
            <x-ui.card title="Simulasi QR Dinamis Kasir" subtitle="Contoh QRIS yang digenerate dengan nominal Rp 50.000">
                <div class="flex flex-col items-center justify-center p-4">
                    @if($qrisPreviewSvg)
                        <div class="p-3 bg-white rounded-2xl shadow-lg border border-slate-200 flex flex-col items-center">
                            <div class="w-48 h-48 flex items-center justify-center">
                                {!! $qrisPreviewSvg !!}
                            </div>
                            <div class="mt-2 text-center">
                                <span class="text-xs font-black tracking-tight text-slate-900 block uppercase">
                                    {{ $qrisForm['merchant_name'] ?: 'MERCHANT TOKO' }}
                                </span>
                                <span class="text-xs font-extrabold text-indigo-600 tabular-nums font-mono block mt-0.5">
                                    Rp 50.000
                                </span>
                            </div>
                        </div>
                        <div class="mt-4 p-3 rounded-xl bg-emerald-500/10 border border-emerald-500/25 text-left text-xs text-emerald-700 dark:text-emerald-300 space-y-1 w-full">
                            <div class="font-bold">Standar EMVCo / ASPI Siap</div>
                            <p class="text-xs text-slate-600 dark:text-slate-300">
                                Saat kasir bertransaksi, sistem secara otomatis mengubah Tag 01 menjadi dinamis, mengisi Tag 54 dengan total tagihan riil belanja, dan meregenerasi checksum CRC16.
                            </p>
                        </div>
                    @else
                        <div class="w-48 h-48 rounded-2xl border-2 border-dashed border-slate-200 dark:border-slate-700 flex flex-col items-center justify-center text-slate-400 p-4 text-center">
                            <svg class="w-10 h-10 mb-2 opacity-50" fill="none" viewBox="0 0 24 24" stroke="currentColor" aria-hidden="true">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v1m6 11h2m-6 0h-2v4m0-11v3m0 0h.01M12 12h4.01M16 20h4M4 12h4m12 0h.01M5 8h2a1 1 0 001-1V5a1 1 0 00-1-1H5a1 1 0 00-1 1v2a1 1 0 001 1zm12 0h2a1 1 0 001-1V5a1 1 0 00-1-1h-2a1 1 0 00-1 1v2a1 1 0 001 1zM5 20h2a1 1 0 001-1v-2a1 1 0 00-1-1H5a1 1 0 00-1 1v2a1 1 0 001 1z" />
                            </svg>
                            <span class="text-xs">Unggah QRIS atau masukkan kode payload untuk melihat pratinjau</span>
                        </div>
                    @endif
                </div>
            </x-ui.card>

            <x-ui.card title="Otomasi Deteksi Lunas (Tanpa PG)" subtitle="Webhook masuk dari forwarder notifikasi m-Banking di HP toko">
                <div class="space-y-3 text-xs text-slate-600 dark:text-slate-300">
                    <p>
                        Pasang aplikasi pengirim notifikasi ringan (contoh: <em>MacroDroid</em> / <em>Tasker</em> / <em>Notification Forwarder</em>) di HP Android toko kasir yang menerima push SMS / m-Banking bank/e-wallet Anda.
                    </p>

                    <div class="p-2.5 rounded-xl bg-slate-50 dark:bg-slate-800 border border-slate-200 dark:border-slate-700 space-y-1">
                        <span class="text-xs text-slate-500 dark:text-slate-400 uppercase tracking-wider font-bold block">Webhook URL (POST)</span>
                        <code class="text-xs font-mono text-indigo-600 dark:text-indigo-400 select-all break-all block">{{ url('/api/webhook/qris-notif') }}</code>
                    </div>

                    <div>
                        <label class="block text-xs font-semibold text-slate-700 dark:text-slate-300 mb-1">Secret Key Webhook (Opsional)</label>
                        <input
                            type="text"
                            wire:model="qrisForm.webhook_secret"
                            class="w-full px-3 py-2 rounded-lg border border-slate-200 dark:border-slate-700 bg-white dark:bg-slate-900 text-xs font-mono text-slate-900 dark:text-white focus:outline-none focus:ring-2 focus:ring-indigo-500"
                            placeholder="Token rahasia pencegah spam"
                        />
                        <span class="text-xs text-slate-500 dark:text-slate-400">Kirim di header <code class="font-mono">X-QRIS-Secret</code> atau field JSON <code class="font-mono">secret</code>.</span>
                    </div>

                    <div class="p-2.5 rounded-xl bg-slate-50 dark:bg-slate-800/50 border border-slate-200 dark:border-slate-700 text-xs text-slate-500 dark:text-slate-400">
                        Begitu notifikasi diterima HP, forwarder langsung menembak server. Kasir POS otomatis mendeteksi status &quot;Lunas&quot; secara real-time.
                    </div>

                    <div class="pt-2 border-t border-slate-200 dark:border-slate-800 space-y-3">
                        <div class="flex items-center justify-between gap-2 flex-wrap">
                            <div class="flex items-center gap-2">
                                @if($qrisLastWebhook)
                                    <x-ui.badge :variant="($qrisLastWebhook['status'] ?? '') === 'sukses' ? 'success' : 'danger'">
                                        Terkoneksi: {{ ($qrisLastWebhook['status'] ?? '') === 'sukses' ? 'Rp ' . number_format((float) ($qrisLastWebhook['nominal'] ?? 0), 0, ',', '.') : 'Gagal' }}
                                    </x-ui.badge>
                                    <span class="text-xs text-slate-500 dark:text-slate-400 font-mono">{{ $qrisLastWebhook['waktu'] ?? '' }}</span>
                                @else
                                    <x-ui.badge variant="default">Belum ada webhook masuk</x-ui.badge>
                                @endif
                            </div>
                            <div class="flex items-center gap-1.5">
                                <x-ui.button wire:click="tesSimulasiWebhook(50000)" variant="primary" size="sm" title="Kirim simulasi data webhook nominal Rp 50.000">
                                    Tes Simulasi
                                </x-ui.button>
                                @if(!empty($qrisWebhookLogs))
                                    <x-ui.button wire:click="hapusRiwayatWebhook" variant="ghost" size="sm" title="Bersihkan riwayat log">
                                        Hapus Log
                                    </x-ui.button>
                                @endif
                            </div>
                        </div>

                        @if(!empty($qrisWebhookLogs))
                            <div class="space-y-1.5 max-h-48 overflow-y-auto pr-1">
                                <span class="text-xs uppercase font-bold text-slate-500 dark:text-slate-400 tracking-wider block">Riwayat Panggilan Terakhir</span>
                                @foreach($qrisWebhookLogs as $log)
                                    <div class="p-2 rounded-lg bg-slate-50 dark:bg-slate-800/50 border border-slate-200 dark:border-slate-700 text-xs flex items-center justify-between gap-2">
                                        <div class="min-w-0 flex-1">
                                            <div class="flex items-center gap-1.5 flex-wrap">
                                                <span class="font-bold {{ ($log['status'] ?? '') === 'sukses' ? 'text-emerald-600 dark:text-emerald-400' : 'text-rose-600 dark:text-rose-400' }}">
                                                    {{ strtoupper($log['status'] ?? 'UNKNOWN') }}
                                                </span>
                                                @if(!empty($log['nominal']))
                                                    <span class="font-mono tabular-nums font-bold text-slate-900 dark:text-slate-100">
                                                        Rp {{ number_format((float) $log['nominal'], 0, ',', '.') }}
                                                    </span>
                                                @endif
                                                <span class="text-xs text-slate-500 dark:text-slate-400 truncate">({{ $log['title'] ?: 'Tanpa Judul' }})</span>
                                            </div>
                                            <p class="text-xs text-slate-500 dark:text-slate-400 truncate font-mono mt-0.5">{{ $log['raw'] ?? '-' }}</p>
                                        </div>
                                        <div class="text-right shrink-0">
                                            <span class="text-xs text-slate-500 dark:text-slate-400 block font-mono">{{ $log['waktu'] ?? '' }}</span>
                                            <span class="text-xs text-slate-400 block font-mono">{{ $log['ip'] ?? '' }}</span>
                                        </div>
                                    </div>
                                @endforeach
                            </div>
                        @endif
                    </div>
                </div>
            </x-ui.card>
        </div>
    </div>
</div>
