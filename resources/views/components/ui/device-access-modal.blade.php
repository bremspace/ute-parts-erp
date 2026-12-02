@php
    $deviceAccess = app(\App\Modules\Rbac\Services\NetworkManagementService::class)->getDeviceAccessUrls();
@endphp

<div x-data="{
        open: false,
        activeTab: '{{ $deviceAccess['is_online'] ? 'lan' : 'lan' }}',
        copied: false,
        lanUrl: '{{ $deviceAccess['lan_url'] }}',
        onlineUrl: '{{ $deviceAccess['online_url'] ?? '' }}',
        copyLink(url) {
            if (navigator.clipboard && window.isSecureContext) {
                navigator.clipboard.writeText(url);
            } else {
                const ta = document.createElement('textarea');
                ta.value = url;
                ta.style.position = 'fixed';
                ta.style.opacity = '0';
                document.body.appendChild(ta);
                ta.focus();
                ta.select();
                try { document.execCommand('copy'); } catch(e) {}
                document.body.removeChild(ta);
            }
            this.copied = true;
            if (window.showToast) {
                window.showToast('Alamat URL berhasil disalin!', 'success');
            }
            setTimeout(() => { this.copied = false; }, 2500);
        }
    }"
    @keydown.escape.window="open = false"
    class="relative inline-block">

    <!-- Trigger Button in App Bar / Toolbar -->
    <button
        id="btn-device-access-trigger"
        type="button"
        @click="open = true"
        class="ui-v2 inline-flex items-center justify-center gap-1.5 p-2 sm:px-3 sm:py-1.5 rounded-xl bg-up-primary/15 hover:bg-up-primary/25 border border-up-primary/30 text-up-primary hover:text-white text-xs font-semibold transition-[transform,background-color,color] duration-150 active:scale-[0.97] cursor-pointer min-w-[44px] min-h-[44px] sm:min-w-[38px] sm:min-h-[38px]"
        title="Buka Kasir / Backoffice di HP atau Tablet (Jaringan Wi-Fi Toko)"
        aria-label="Akses Multi-Device">
        <svg class="w-4 h-4 text-up-mint shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 18h.01M8 21h8a2 2 0 002-2V5a2 2 0 00-2-2H8a2 2 0 00-2 2v14a2 2 0 002 2z" />
        </svg>
        <span class="hidden md:inline font-bold">Buka di HP/Tablet</span>
    </button>

    <!-- Modal Dialog -->
    <template x-teleport="body">
        <div
            x-show="open"
            x-cloak
            style="display: none;"
            class="ui-v2 fixed inset-0 z-[100] flex items-end sm:items-center justify-center sm:p-5 overflow-y-auto"
            aria-modal="true"
            role="dialog">

            <!-- Solid Backdrop (no blur) -->
            <div
                x-show="open"
                x-transition:enter="transition-opacity ease-[cubic-bezier(0.32,0.72,0,1)] duration-200"
                x-transition:enter-start="opacity-0"
                x-transition:enter-end="opacity-100"
                x-transition:leave="transition-opacity ease-[cubic-bezier(0.23,1,0.32,1)] duration-150"
                x-transition:leave-start="opacity-100"
                x-transition:leave-end="opacity-0"
                class="fixed inset-0 bg-slate-950/65"
                @click="open = false"
                aria-hidden="true"></div>

            <!-- Modal Content -->
            <div
                x-show="open"
                x-transition:enter="transition-[transform,opacity] ease-[cubic-bezier(0.32,0.72,0,1)] duration-200"
                x-transition:enter-start="opacity-0 translate-y-4 sm:scale-95 sm:translate-y-2"
                x-transition:enter-end="opacity-100 translate-y-0 sm:scale-100"
                x-transition:leave="transition-[transform,opacity] ease-[cubic-bezier(0.23,1,0.32,1)] duration-150"
                x-transition:leave-start="opacity-100 translate-y-0 sm:scale-100"
                x-transition:leave-end="opacity-0 translate-y-4 sm:scale-95 sm:translate-y-2"
                class="relative w-full max-w-lg bg-up-bg-surface border border-up-border rounded-t-2xl sm:rounded-2xl shadow-2xl p-5 sm:p-7 overflow-hidden z-10 text-up-text pb-[env(safe-area-inset-bottom)] sm:pb-7">

                <!-- Header -->
                <div class="flex items-start justify-between gap-3 mb-5 border-b border-up-border-subtle pb-4">
                    <div class="flex items-center gap-3">
                        <div class="w-10 h-10 rounded-xl bg-up-primary/15 border border-up-primary/25 flex items-center justify-center shrink-0">
                            <svg class="w-5 h-5 text-up-primary" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 18h.01M8 21h8a2 2 0 002-2V5a2 2 0 00-2-2H8a2 2 0 00-2 2v14a2 2 0 002 2z" />
                            </svg>
                        </div>
                        <div>
                            <h3 class="text-base sm:text-lg font-bold tracking-tight text-up-text flex flex-wrap items-center gap-2">
                                Akses Multi-Device
                                <span class="px-2 py-0.5 text-[11px] font-mono font-semibold rounded-full bg-up-mint/15 text-up-mint border border-up-mint/30">
                                    Offline LAN &amp; Online
                                </span>
                            </h3>
                            <p class="text-xs text-up-text-secondary mt-0.5">
                                Buka kasir POS dan backoffice dari HP, tablet, atau laptop lain tanpa instalasi.
                            </p>
                        </div>
                    </div>

                    <button
                        type="button"
                        @click="open = false"
                        class="w-11 h-11 min-h-[44px] min-w-[44px] sm:w-9 sm:h-9 sm:min-h-[36px] sm:min-w-[36px] rounded-xl flex items-center justify-center text-up-text-muted hover:text-up-text hover:bg-up-bg-hover transition-colors cursor-pointer shrink-0"
                        aria-label="Tutup modal">
                        <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12" />
                        </svg>
                    </button>
                </div>

                <!-- Mode Switcher (Jika Online Mode Tersedia) -->
                @if($deviceAccess['is_online'] && !empty($deviceAccess['online_url']))
                    <div class="flex items-center p-1 bg-up-bg-muted rounded-xl mb-5 border border-up-border-subtle">
                        <button
                            type="button"
                            @click="activeTab = 'lan'"
                            :class="activeTab === 'lan' ? 'bg-up-bg-surface text-up-text shadow-xs font-semibold border border-up-border' : 'text-up-text-secondary hover:text-up-text font-medium border border-transparent'"
                            class="flex-1 min-h-[40px] py-1.5 text-xs rounded-lg transition-[background-color,color,border-color] duration-150 flex items-center justify-center gap-1.5 cursor-pointer">
                            <svg class="w-3.5 h-3.5 text-up-mint" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8.111 16.404a5.5 5.5 0 017.778 0M12 20h.01m-7.08-7.071c3.904-3.905 10.236-3.905 14.141 0M1.343 6.343c5.857-5.857 15.355-5.857 21.213 0" />
                            </svg>
                            <span>Wi-Fi Toko (LAN Lokal)</span>
                        </button>
                        <button
                            type="button"
                            @click="activeTab = 'online'"
                            :class="activeTab === 'online' ? 'bg-up-bg-surface text-up-text shadow-xs font-semibold border border-up-border' : 'text-up-text-secondary hover:text-up-text font-medium border border-transparent'"
                            class="flex-1 min-h-[40px] py-1.5 text-xs rounded-lg transition-[background-color,color,border-color] duration-150 flex items-center justify-center gap-1.5 cursor-pointer">
                            <svg class="w-3.5 h-3.5 text-sky-400" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 12a9 9 0 01-9 9m9-9a9 9 0 00-9-9m9 9H3m9 9a9 9 0 01-9-9m9 9c1.657 0 3-4.03 3-9s-1.343-9-3-9m0 18c-1.657 0-3-4.03-3-9s1.343-9 3-9m-9 9a9 9 0 019-9" />
                            </svg>
                            <span>Domain Online (Internet)</span>
                        </button>
                    </div>
                @endif

                <!-- Body / QR Display Section -->
                <div class="flex flex-col items-center justify-center my-3">
                    <div class="p-3 bg-white rounded-2xl shadow-sm border border-up-border mb-4 inline-block">
                        <div x-show="activeTab === 'lan'" class="flex items-center justify-center w-40 h-40">
                            {!! $deviceAccess['lan_qr_svg'] !!}
                        </div>
                        @if($deviceAccess['is_online'] && !empty($deviceAccess['online_qr_svg']))
                            <div x-show="activeTab === 'online'" class="flex items-center justify-center w-40 h-40" style="display: none;">
                                {!! $deviceAccess['online_qr_svg'] !!}
                            </div>
                        @endif
                    </div>

                    <!-- URL Display and Copy Button -->
                    <div class="w-full bg-up-bg-muted border border-up-border rounded-xl p-2 flex items-center justify-between gap-2 text-xs">
                        <div class="flex items-center gap-2 min-w-0 pl-2 font-mono">
                            <span class="w-2 h-2 rounded-full bg-up-mint shrink-0" aria-hidden="true"></span>
                            <span x-text="activeTab === 'lan' ? lanUrl : onlineUrl" class="font-semibold truncate select-all text-up-text"></span>
                        </div>
                        <button
                            type="button"
                            @click="copyLink(activeTab === 'lan' ? lanUrl : onlineUrl)"
                            class="min-h-[38px] px-3 py-1.5 rounded-lg bg-up-primary hover:bg-up-primary-dark text-up-primary-fg font-semibold text-xs transition-[transform,background-color] active:scale-95 flex items-center gap-1.5 shrink-0 cursor-pointer">
                            <template x-if="!copied">
                                <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 16H6a2 2 0 01-2-2V6a2 2 0 012-2h8a2 2 0 012 2v2m-6 12h8a2 2 0 002-2v-8a2 2 0 00-2-2h-8a2 2 0 00-2 2v8a2 2 0 002 2z" />
                                </svg>
                            </template>
                            <template x-if="copied">
                                <svg class="w-3.5 h-3.5 text-emerald-300" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7" />
                                </svg>
                            </template>
                            <span x-text="copied ? 'Tersalin!' : 'Salin URL'"></span>
                        </button>
                    </div>
                </div>

                <!-- Practical Instructions & Tips -->
                <div class="mt-4 pt-4 border-t border-up-border-subtle text-xs space-y-2 text-up-text-secondary">
                    <div class="flex items-start gap-2.5">
                        <span class="shrink-0 w-5 h-5 rounded-full bg-up-primary/15 text-up-primary flex items-center justify-center font-bold text-[11px]">1</span>
                        <p>Pastikan HP/Tablet terhubung ke <strong>Wi-Fi toko yang sama</strong> dengan PC server kasir ini.</p>
                    </div>
                    <div class="flex items-start gap-2.5">
                        <span class="shrink-0 w-5 h-5 rounded-full bg-up-primary/15 text-up-primary flex items-center justify-center font-bold text-[11px]">2</span>
                        <p>Arahkan kamera HP ke QR Code di atas atau buka browser dan ketik alamat URL tersebut.</p>
                    </div>
                    <div class="flex items-start gap-2.5">
                        <span class="shrink-0 w-5 h-5 rounded-full bg-up-mint/15 text-up-mint flex items-center justify-center">
                            <svg class="w-3 h-3" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="2.5" aria-hidden="true">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M5 13l4 4L19 7" />
                            </svg>
                        </span>
                        <p class="text-up-text font-medium">
                            <strong>Tips Praktis:</strong> Pilih <em>"Tambahkan ke Layar Utama" (Add to Home Screen)</em> di browser Chrome/Safari HP agar kasir tampil layar penuh seperti aplikasi native.
                        </p>
                    </div>
                </div>

                <!-- Footer Action -->
                <div class="mt-5 pt-3 flex justify-end">
                    <button
                        type="button"
                        @click="open = false"
                        class="px-5 py-2 rounded-xl bg-ink-200/80 dark:bg-white/10 hover:bg-ink-300 dark:hover:bg-white/20 text-ink-800 dark:text-white font-bold text-xs transition cursor-pointer">
                        Tutup
                    </button>
                </div>
            </div>
        </div>
    </template>
</div>
