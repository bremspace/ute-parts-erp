<div class="space-y-6">
    @php
        $activeQris = app(\App\Modules\Pos\Services\QrisService::class)->getActiveQris();
        $duitkuService = app(\App\Modules\Marketplace\Services\DuitkuService::class);
        $duitkuConfigured = $duitkuService->isConfigured();
        $duitkuSandbox = $duitkuService->isSandbox();
        $duitkuActive = (bool) ($paymentForm['payment_mp_duitku_enabled'] ?? false);
        $qrisTokoActive = (bool) ($paymentForm['payment_mp_qris_toko_enabled'] ?? false);
    @endphp

    {{-- Auto Rules Info Banner --}}
    <div class="p-4 sm:p-5 rounded-2xl border transition-colors duration-200 {{ $duitkuActive && $qrisTokoActive ? 'bg-up-primary/10 border-up-primary/30 text-up-text' : ($qrisTokoActive ? 'bg-up-mint/10 border-up-mint/30 text-up-text' : 'bg-up-accent/10 border-up-accent/30 text-up-text') }}">
        <div class="flex items-start gap-3.5">
            <div class="p-2.5 rounded-xl shrink-0 {{ $duitkuActive && $qrisTokoActive ? 'bg-up-primary text-white' : ($qrisTokoActive ? 'bg-up-mint text-slate-950 font-bold' : 'bg-up-accent text-white') }}">
                @if($duitkuActive && $qrisTokoActive)
                    <svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M13 10V3L4 14h7v7l9-11h-7z"/></svg>
                @elseif($qrisTokoActive)
                    <svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M12 4v1m6 11h2m-6 0h-2v4m0-11v3m0 0h.01M12 12h4.01M16 20h4M4 12h4m12 0h.01M5 8h2a1 1 0 001-1V5a1 1 0 00-1-1H5a1 1 0 00-1 1v2a1 1 0 001 1zm12 0h2a1 1 0 001-1V5a1 1 0 00-1-1h-2a1 1 0 00-1 1v2a1 1 0 001 1zM5 20h2a1 1 0 001-1v-2a1 1 0 00-1-1H5a1 1 0 00-1 1v2a1 1 0 001 1z"/></svg>
                @else
                    <svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M3 10h18M7 15h1m4 0h1m-7 4h12a3 3 0 003-3V8a3 3 0 00-3-3H6a3 3 0 00-3 3v8a3 3 0 003 3z"/></svg>
                @endif
            </div>
            <div class="flex-1 min-w-0">
                <h2 class="text-sm font-bold text-up-text flex items-center gap-2 flex-wrap">
                    @if($duitkuActive && $qrisTokoActive)
                        <span>Mode Hibrida Cerdas Aktif</span>
                        <span class="text-[11px] font-extrabold uppercase px-2 py-0.5 rounded-full bg-up-primary/20 text-up-primary border border-up-primary/30">Duitku + QRIS Toko</span>
                    @elseif($qrisTokoActive)
                        <span>Mode QRIS Toko Langsung</span>
                        <span class="text-[11px] font-extrabold uppercase px-2 py-0.5 rounded-full bg-up-mint/20 text-up-mint border border-up-mint/30">Hemat Biaya 100%</span>
                    @elseif($duitkuActive)
                        <span>Mode Payment Gateway Penuh</span>
                        <span class="text-[11px] font-extrabold uppercase px-2 py-0.5 rounded-full bg-up-accent/20 text-up-accent border border-up-accent/30">Duitku Only</span>
                    @else
                        <span class="text-up-red font-bold">Semua Opsi Nonaktif (Wajib Pilih Minimal 1)</span>
                    @endif
                </h2>
                <p class="text-xs text-up-text-secondary leading-relaxed mt-1">
                    @if($duitkuActive && $qrisTokoActive)
                        Sistem secara otomatis <strong>menghilangkan channel QRIS dari gateway Duitku</strong> dan <strong>menggantikannya dengan QRIS Dinamis Toko</strong> (bebas potongan biaya transaksi). Metode Virtual Account Transfer Bank (BCA, Mandiri, BRI, BNI) dan E-Wallet Duitku tetap aktif melayani pembeli.
                    @elseif($qrisTokoActive)
                        Pembeli marketplace hanya dapat menyelesaikan pesanan melalui <strong>Scan QRIS Dinamis Toko</strong> (langsung terverifikasi lunas otomatis via webhook Android tanpa potongan fee gateway).
                    @elseif($duitkuActive)
                        Seluruh opsi pembayaran online (Transfer VA, E-Wallet, Retail, dan QRIS Duitku) diproses secara penuh melalui gateway Duitku.
                    @else
                        Mohon aktifkan minimal salah satu metode pembayaran agar pembeli di marketplace dapat menyelesaikan transaksi pesanan.
                    @endif
                </p>
            </div>
        </div>
    </div>

    {{-- Channel Toggles --}}
    <div class="grid grid-cols-1 md:grid-cols-2 gap-5">
        {{-- Card 1: Duitku Gateway --}}
        <x-ui.card class="p-5 sm:p-6 space-y-4">
            <div class="flex items-start justify-between gap-3">
                <div class="flex items-center gap-3">
                    <div class="w-10 h-10 rounded-2xl bg-up-primary/10 border border-up-primary/20 flex items-center justify-center text-up-primary shrink-0">
                        <svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M3 10h18M7 15h1m4 0h1m-7 4h12a3 3 0 003-3V8a3 3 0 00-3-3H6a3 3 0 00-3 3v8a3 3 0 003 3z"/></svg>
                    </div>
                    <div>
                        <h3 class="text-sm font-bold text-up-text">Payment Gateway Duitku</h3>
                        <p class="text-[11px] text-up-text-secondary">Virtual Account Bank, E-Wallet, Gerai Retail</p>
                    </div>
                </div>
                <label class="relative inline-flex items-center cursor-pointer min-h-[44px]">
                    <input type="checkbox" wire:model.live="paymentForm.payment_mp_duitku_enabled" class="sr-only peer">
                    <div class="w-11 h-6 bg-up-bg-muted border border-up-border peer-focus:outline-none rounded-full peer peer-checked:after:translate-x-full peer-checked:after:border-white after:content-[''] after:absolute after:top-[12px] after:left-[2px] after:bg-white after:border-slate-300 after:border after:rounded-full after:h-5 after:w-5 after:transition-transform peer-checked:bg-up-primary"></div>
                </label>
            </div>

            <div class="pt-3 border-t border-up-border space-y-2 text-xs text-up-text-secondary">
                <div class="flex items-center justify-between gap-2">
                    <span>Status Saluran:</span>
                    <span class="inline-flex items-center gap-1.5 font-bold {{ $duitkuActive ? 'text-up-mint' : 'text-up-text-muted' }}">
                        <span class="w-2 h-2 rounded-full {{ $duitkuActive ? 'bg-up-mint' : 'bg-up-text-muted' }}"></span>
                        <span>{{ $duitkuActive ? 'Aktif di Marketplace' : 'Dinonaktifkan' }}</span>
                    </span>
                </div>
                <div class="flex items-center justify-between gap-2">
                    <span>Kredensial &amp; Mode:</span>
                    @if($duitkuConfigured)
                        <span class="font-bold {{ $duitkuSandbox ? 'text-up-amber' : 'text-up-mint' }}">
                            {{ $duitkuSandbox ? 'Sandbox' : 'Production' }} ({{ $duitkuService->getMerchantCode() }})
                        </span>
                    @else
                        <span class="font-bold text-up-red">Belum Dikonfigurasi</span>
                    @endif
                </div>
                <div class="flex items-center justify-between gap-2">
                    <span>Cakupan Bank:</span>
                    <span class="text-up-text font-mono text-[11px]">BCA, Mandiri, BRI, BNI, Permata, dll</span>
                </div>
                <div class="flex items-center justify-between gap-2">
                    <span>Pengaturan Kredensial:</span>
                    <a href="/app/pengaturan?tab=integrasi" class="text-up-primary hover:underline font-semibold inline-flex items-center gap-1">
                        <span>Pusat Pengaturan</span>
                        <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M7 17L17 7M7 7h10v10"/></svg>
                    </a>
                </div>
            </div>
        </x-ui.card>

        {{-- Card 2: QRIS Dinamis Toko --}}
        <x-ui.card class="p-5 sm:p-6 space-y-4">
            <div class="flex items-start justify-between gap-3">
                <div class="flex items-center gap-3">
                    <div class="w-10 h-10 rounded-2xl bg-up-mint/10 border border-up-mint/20 flex items-center justify-center text-up-mint shrink-0">
                        <svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M12 4v1m6 11h2m-6 0h-2v4m0-11v3m0 0h.01M12 12h4.01M16 20h4M4 12h4m12 0h.01M5 8h2a1 1 0 001-1V5a1 1 0 00-1-1H5a1 1 0 00-1 1v2a1 1 0 001 1zm12 0h2a1 1 0 001-1V5a1 1 0 00-1-1h-2a1 1 0 00-1 1v2a1 1 0 001 1zM5 20h2a1 1 0 001-1v-2a1 1 0 00-1-1H5a1 1 0 00-1 1v2a1 1 0 001 1z"/></svg>
                    </div>
                    <div>
                        <h3 class="text-sm font-bold text-up-text">QRIS Dinamis Toko</h3>
                        <p class="text-[11px] text-up-text-secondary">Scan QRIS Langsung (Bebas Biaya Gateway / Fee 0%)</p>
                    </div>
                </div>
                <label class="relative inline-flex items-center cursor-pointer min-h-[44px]">
                    <input type="checkbox" wire:model.live="paymentForm.payment_mp_qris_toko_enabled" class="sr-only peer">
                    <div class="w-11 h-6 bg-up-bg-muted border border-up-border peer-focus:outline-none rounded-full peer peer-checked:after:translate-x-full peer-checked:after:border-white after:content-[''] after:absolute after:top-[12px] after:left-[2px] after:bg-white after:border-slate-300 after:border after:rounded-full after:h-5 after:w-5 after:transition-transform peer-checked:bg-up-mint"></div>
                </label>
            </div>

            <div class="pt-3 border-t border-up-border space-y-2 text-xs text-up-text-secondary">
                <div class="flex items-center justify-between gap-2">
                    <span>Status Saluran:</span>
                    <span class="inline-flex items-center gap-1.5 font-bold {{ $qrisTokoActive ? 'text-up-mint' : 'text-up-text-muted' }}">
                        <span class="w-2 h-2 rounded-full {{ $qrisTokoActive ? 'bg-up-mint' : 'bg-up-text-muted' }}"></span>
                        <span>{{ $qrisTokoActive ? 'Aktif di Marketplace' : 'Dinonaktifkan' }}</span>
                    </span>
                </div>
                <div class="flex items-center justify-between gap-2">
                    <span>Merchant Aktif:</span>
                    <span class="text-up-text font-semibold truncate max-w-[180px]">
                        {{ $activeQris?->merchant_name ?: '(Belum Disetup)' }}
                    </span>
                </div>
                <div class="flex items-center justify-between gap-2">
                    <span>Verifikasi Otomatis:</span>
                    <span class="text-up-mint font-semibold">Webhook Android (MacroDroid / PayHook)</span>
                </div>
                <div class="flex items-center justify-between gap-2">
                    <span>Kelola QRIS &amp; Secret:</span>
                    <a href="/app/pengaturan?tab=qris" class="text-up-primary hover:underline font-semibold inline-flex items-center gap-1">
                        <span>Pengaturan QRIS Toko</span>
                        <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M7 17L17 7M7 7h10v10"/></svg>
                    </a>
                </div>
            </div>
        </x-ui.card>
    </div>

    <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3 p-4 rounded-2xl bg-up-bg-surface border border-up-border">
        <p class="text-xs text-up-text-secondary">Perubahan toggle langsung tersimpan &amp; disinkronkan ke Pusat Pengaturan.</p>
        <button
            type="button"
            wire:click="savePaymentChannels"
            wire:loading.attr="disabled"
            class="px-4 py-2.5 min-h-[44px] rounded-xl bg-up-primary hover:bg-up-primary-dark text-white text-xs font-semibold cursor-pointer disabled:opacity-50 shrink-0 transition-colors"
        >
            Simpan Pengaturan Pembayaran
        </button>
    </div>
</div>
