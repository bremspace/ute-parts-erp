@if($isub === '' || $isub === 'duitku')
    <!-- Duitku Payment Gateway Card -->
    <x-ui.card class="p-5 space-y-4">
        <div>
            <h3 class="text-sm font-bold text-slate-900 dark:text-white">Payment Gateway Duitku</h3>
            <p class="text-xs text-slate-500 dark:text-slate-400 mt-0.5">Integrasi pembayaran online (QRIS, VA Bank, E-Wallet, Kartu Kredit).</p>
        </div>

        @php $duitkuAktif = (bool) ($integrasiForm['payment_mp_duitku_enabled'] ?? false); @endphp
        <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3 p-3.5 rounded-xl border transition-colors {{ $duitkuAktif ? 'bg-up-primary/10 border-up-primary/30' : 'bg-slate-50 dark:bg-slate-800/40 border-slate-200 dark:border-slate-700/60' }}">
            <div class="space-y-0.5">
                <div class="flex items-center gap-2 flex-wrap">
                    <span class="text-xs font-bold text-slate-900 dark:text-white">Aktifkan Pembayaran Online Duitku</span>
                    <x-ui.badge :variant="$duitkuAktif ? 'success' : 'neutral'">{{ $duitkuAktif ? 'Aktif' : 'Nonaktif' }}</x-ui.badge>
                    <x-ui.badge :variant="($integrasiForm['duitku_mode'] ?? 'sandbox') === 'production' ? 'info' : 'warning'">
                        {{ ($integrasiForm['duitku_mode'] ?? 'sandbox') === 'production' ? 'Production' : 'Sandbox' }}
                    </x-ui.badge>
                </div>
                <p class="text-xs text-slate-500 dark:text-slate-400">Menentukan apakah metode pembayaran Duitku tampil di laman bayar konsumen.</p>
            </div>
            <label class="relative inline-flex items-center cursor-pointer shrink-0">
                <input type="checkbox" wire:model.live="integrasiForm.payment_mp_duitku_enabled" class="sr-only peer" aria-label="Aktifkan Gateway Duitku">
                <div class="w-11 h-6 bg-slate-300 dark:bg-slate-700 peer-focus:outline-none rounded-full peer peer-checked:after:translate-x-full peer-checked:after:border-white after:content-[''] after:absolute after:top-[2px] after:left-[2px] after:bg-white after:border-slate-300 after:border after:rounded-full after:h-5 after:w-5 after:transition-transform peer-checked:bg-up-primary"></div>
            </label>
        </div>

        <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
            <div>
                <label class="block text-xs font-semibold text-slate-700 dark:text-slate-300 mb-1.5">Mode Lingkungan (Environment) *</label>
                <select wire:model="integrasiForm.duitku_mode" class="ui-input w-full text-xs font-medium">
                    <option value="sandbox">Sandbox (Mode Percobaan)</option>
                    <option value="production">Production (Transaksi Nyata)</option>
                </select>
            </div>
            <div>
                <label class="block text-xs font-semibold text-slate-700 dark:text-slate-300 mb-1.5">Masa Berlaku Invoice (Menit) *</label>
                <input type="number" min="15" max="10080" wire:model="integrasiForm.duitku_expiry_period" class="ui-input w-full text-xs font-medium tabular-nums" />
                <p class="text-xs text-slate-500 dark:text-slate-400 mt-1">Default 1440 menit (24 jam).</p>
            </div>
        </div>

        <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
            <div>
                <label class="block text-xs font-semibold text-slate-700 dark:text-slate-300 mb-1.5">Merchant Code</label>
                <input type="text" wire:model="integrasiForm.duitku_merchant_code" class="ui-input w-full text-xs font-medium font-mono" placeholder="DXXXX" />
            </div>
            <div>
                <label class="block text-xs font-semibold text-slate-700 dark:text-slate-300 mb-1.5">API Key</label>
                <input type="password" wire:model="integrasiForm.duitku_api_key" class="ui-input w-full text-xs font-medium font-mono" placeholder="API Key Duitku" />
            </div>
            <div>
                <label class="block text-xs font-semibold text-slate-700 dark:text-slate-300 mb-1.5">Merchant Key (Passport)</label>
                <input type="password" wire:model="integrasiForm.duitku_merchant_key" class="ui-input w-full text-xs font-medium font-mono" placeholder="Samakan dengan API Key" />
            </div>
        </div>

        <div class="p-3.5 rounded-xl bg-slate-50 dark:bg-slate-800/40 border border-slate-200 dark:border-slate-700/60 space-y-3">
            <div class="flex items-center justify-between gap-3">
                <div>
                    <span class="text-xs font-semibold text-slate-900 dark:text-white">Logo di Halaman Pembayaran</span>
                    <p class="text-xs text-slate-500 dark:text-slate-400 mt-0.5">Opsional. Tampil di panel bayar konsumen agar sesuai identitas toko Anda.</p>
                </div>
                <div class="w-12 h-12 flex-shrink-0 rounded-xl bg-slate-100 dark:bg-slate-900 border border-slate-200 dark:border-slate-700 flex items-center justify-center overflow-hidden">
                    @if(!empty($integrasiForm['duitku_logo']))
                        <img src="{{ asset('storage/'.$integrasiForm['duitku_logo']) }}" alt="Logo pembayaran" class="w-full h-full object-contain" />
                    @else
                        <svg class="w-5 h-5 text-slate-400" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 7v10a2 2 0 002 2h14a2 2 0 002-2V9a2 2 0 00-2-2h-6l-2-2H5a2 2 0 00-2 2z"/></svg>
                    @endif
                </div>
            </div>
            <div class="flex flex-wrap items-center gap-2">
                <label class="inline-flex items-center gap-2 px-3 py-2 rounded-xl border border-slate-200 dark:border-slate-700 bg-white dark:bg-slate-800 text-xs text-slate-700 dark:text-slate-200 font-bold cursor-pointer hover:bg-slate-50 dark:hover:bg-slate-700 transition-colors">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 16v1a3 3 0 003 3h10a3 3 0 003-3v-1m-4-4l-4 4m0 0l-4-4m4 4V4" /></svg>
                    Pilih Logo
                    <input type="file" wire:model="duitkuLogoFile" accept=".jpg,.jpeg,.png,.svg,.webp" class="hidden" />
                </label>
                <label class="inline-flex items-center gap-1.5 text-xs text-slate-600 dark:text-slate-300 cursor-pointer">
                    <input type="checkbox" wire:model="hapusDuitkuLogo" class="accent-rose-500 w-3.5 h-3.5 rounded" />
                    Hapus logo
                </label>
                @if($duitkuLogoFile)
                    <span class="text-xs text-emerald-600 dark:text-emerald-400 font-semibold">{{ $duitkuLogoFile->getClientOriginalName() }}</span>
                @endif
            </div>
            @error('duitkuLogoFile') <p class="text-xs text-rose-500">{{ $message }}</p> @enderror
            <p class="text-xs text-slate-500 dark:text-slate-400">Format JPG, PNG, SVG, atau WebP. Maksimal 2 MB. Kosongkan untuk memakai logo toko bawaan.</p>
        </div>

        <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3 p-3.5 rounded-xl bg-slate-50 dark:bg-slate-800/40 border border-slate-200 dark:border-slate-700/60">
            <div class="min-w-0">
                <span class="text-xs font-semibold text-slate-900 dark:text-white">Callback URL Webhook Duitku</span>
                <p class="text-xs text-slate-500 dark:text-slate-400 mt-0.5">Pasang URL ini di dashboard Merchant Duitku &rarr; Proyek &rarr; Callback URL:</p>
            </div>
            <code class="px-3 py-1.5 rounded-lg bg-slate-900 border border-slate-700 text-emerald-400 font-mono text-xs select-all truncate">
                {{ url('/webhook/duitku') }}
            </code>
        </div>

        <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3 pt-1">
            <div class="min-w-0 flex-1">
                @if($duitkuTestMessage !== '')
                    <p class="text-xs font-semibold {{ $duitkuTestStatus === 'success' ? 'text-emerald-600 dark:text-emerald-400' : 'text-rose-500' }}">
                        {{ $duitkuTestMessage }}
                    </p>
                @else
                    <p class="text-xs text-slate-500 dark:text-slate-400">Uji kredensial &amp; signature langsung ke server Duitku ({{ ($integrasiForm['duitku_mode'] ?? 'sandbox') === 'production' ? 'Production' : 'Sandbox' }}).</p>
                @endif
            </div>
            <x-ui.button type="button" variant="secondary" size="sm" wire:click="testKoneksiDuitku" wire:loading.attr="disabled" class="shrink-0">
                <span wire:loading.remove wire:target="testKoneksiDuitku">Uji Koneksi Duitku</span>
                <span wire:loading wire:target="testKoneksiDuitku">Menguji koneksi...</span>
            </x-ui.button>
        </div>
    </x-ui.card>

    <!-- Saluran Pembayaran Marketplace -->
    <x-ui.card class="p-5 space-y-4">
        <div>
            <h3 class="text-sm font-bold text-slate-900 dark:text-white">Saluran Pembayaran Marketplace (Web Konsumen)</h3>
            <p class="text-xs text-slate-500 dark:text-slate-400 mt-0.5">Aktivasi gateway Duitku dan QRIS Dinamis Toko untuk pesanan storefront.</p>
        </div>

        <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
            <div class="p-4 rounded-xl bg-slate-50 dark:bg-slate-800/40 border border-slate-200 dark:border-slate-700/60 flex items-start justify-between gap-3">
                <div class="space-y-0.5 min-w-0">
                    <div class="text-xs font-bold text-slate-900 dark:text-white flex items-center gap-1.5 flex-wrap">
                        <span>Gateway Duitku</span>
                        <x-ui.badge :variant="($integrasiForm['payment_mp_duitku_enabled'] ?? false) ? 'info' : 'neutral'">
                            {{ ($integrasiForm['payment_mp_duitku_enabled'] ?? false) ? 'AKTIF' : 'NONAKTIF' }}
                        </x-ui.badge>
                    </div>
                    <p class="text-xs text-slate-500 dark:text-slate-400 leading-relaxed">Aktifkan channel VA Bank, E-Wallet, dan Retail di checkout konsumen.</p>
                </div>
                <label class="relative inline-flex items-center cursor-pointer shrink-0">
                    <input type="checkbox" wire:model.live="integrasiForm.payment_mp_duitku_enabled" class="sr-only peer">
                    <div class="w-11 h-6 bg-slate-300 dark:bg-slate-700 peer-focus:outline-none rounded-full peer peer-checked:after:translate-x-full peer-checked:after:border-white after:content-[''] after:absolute after:top-[2px] after:left-[2px] after:bg-white after:border-slate-300 after:border after:rounded-full after:h-5 after:w-5 after:transition-transform peer-checked:bg-up-primary"></div>
                </label>
            </div>

            <div class="p-4 rounded-xl bg-slate-50 dark:bg-slate-800/40 border border-slate-200 dark:border-slate-700/60 flex items-start justify-between gap-3">
                <div class="space-y-0.5 min-w-0">
                    <div class="text-xs font-bold text-slate-900 dark:text-white flex items-center gap-1.5 flex-wrap">
                        <span>QRIS Dinamis Toko</span>
                        <x-ui.badge :variant="($integrasiForm['payment_mp_qris_toko_enabled'] ?? false) ? 'success' : 'neutral'">
                            {{ ($integrasiForm['payment_mp_qris_toko_enabled'] ?? false) ? 'AKTIF' : 'NONAKTIF' }}
                        </x-ui.badge>
                    </div>
                    <p class="text-xs text-slate-500 dark:text-slate-400 leading-relaxed">Bebas fee gateway (0%). Gantikan QRIS Duitku otomatis jika keduanya aktif.</p>
                </div>
                <label class="relative inline-flex items-center cursor-pointer shrink-0">
                    <input type="checkbox" wire:model.live="integrasiForm.payment_mp_qris_toko_enabled" class="sr-only peer">
                    <div class="w-11 h-6 bg-slate-300 dark:bg-slate-700 peer-focus:outline-none rounded-full peer peer-checked:after:translate-x-full peer-checked:after:border-white after:content-[''] after:absolute after:top-[2px] after:left-[2px] after:bg-white after:border-slate-300 after:border after:rounded-full after:h-5 after:w-5 after:transition-transform peer-checked:bg-emerald-500"></div>
                </label>
            </div>
        </div>

        <div class="p-3 rounded-xl bg-slate-50 dark:bg-slate-800/40 border border-slate-200 dark:border-slate-700/60 text-xs text-slate-500 dark:text-slate-400 flex flex-col sm:flex-row sm:items-center justify-between gap-2">
            <span>Aturan Hibrida: Jika Duitku dan QRIS Toko sama-sama aktif, opsi QRIS dari Duitku digantikan QRIS Toko.</span>
            <a href="/app/pengaturan/web-konsumen/pembayaran" class="text-up-primary hover:underline font-semibold shrink-0">Kelola di CMS Pembayaran</a>
        </div>
    </x-ui.card>
@endif

@if($isub === '' || $isub === 'biteship')
    <!-- Biteship Logistics Card -->
    <x-ui.card class="p-5 space-y-4">
        <div>
            <h3 class="text-sm font-bold text-slate-900 dark:text-white">Logistik &amp; Ekspedisi Biteship</h3>
            <p class="text-xs text-slate-500 dark:text-slate-400 mt-0.5">Perhitungan ongkos kirim real-time dan booking kurir multi-ekspedisi.</p>
        </div>

        <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
            <div>
                <label class="block text-xs font-semibold text-slate-700 dark:text-slate-300 mb-1.5">Biteship API Key</label>
                <input type="password" wire:model="integrasiForm.biteship_api_key" class="ui-input w-full text-xs font-medium font-mono" placeholder="biteship_test.xxx..." />
            </div>
            <div>
                <label class="block text-xs font-semibold text-slate-700 dark:text-slate-300 mb-1.5">Kebijakan Titik Asal Pengiriman (Origin)</label>
                <select wire:model="integrasiForm.biteship_origin_type" class="ui-input w-full text-xs font-medium">
                    <option value="closest_branch">Cabang Terdekat dengan Stok Lengkap</option>
                    <option value="head_office">Kantor Pusat / Gudang Utama Saja</option>
                </select>
            </div>
        </div>
    </x-ui.card>
@endif
