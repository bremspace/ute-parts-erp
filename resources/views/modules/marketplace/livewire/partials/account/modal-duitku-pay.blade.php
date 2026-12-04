<div
    x-show="showBayar"
    x-cloak
    class="fixed inset-0 z-50 flex items-end sm:items-center justify-center"
    role="dialog"
    aria-modal="true"
    aria-label="Pembayaran Pesanan"
>
    {{-- Opaque scrim --}}
    <div
        class="absolute inset-0 bg-slate-950/65"
        x-on:click="tutupBayar()"
        aria-hidden="true"
    ></div>

    {{-- Payment Sheet --}}
    <div
        x-transition:enter="transition-[transform,opacity] duration-200 ease-out"
        x-transition:enter-start="translate-y-8 opacity-0 sm:translate-y-0 sm:scale-[0.97]"
        x-transition:enter-end="translate-y-0 opacity-100 sm:scale-100"
        x-transition:leave="transition-[transform,opacity] duration-150 ease-out"
        x-transition:leave-start="translate-y-0 opacity-100 sm:scale-100"
        x-transition:leave-end="translate-y-8 opacity-0 sm:translate-y-0 sm:scale-[0.97]"
        class="relative flex w-full flex-col overflow-hidden sm:max-w-md lg:max-w-3xl max-h-[92dvh] lg:max-h-[88vh] bg-up-bg-surface border border-up-border rounded-t-3xl sm:rounded-3xl shadow-2xl"
    >
        {{-- Branded Header --}}
        <div class="flex flex-shrink-0 items-start justify-between gap-3 border-b border-up-border px-5 sm:px-6 lg:px-7 pt-5 pb-4">
            <div class="flex items-center gap-3 min-w-0">
                <div class="w-11 h-11 flex-shrink-0 rounded-2xl bg-up-bg-muted border border-up-border shadow-sm flex items-center justify-center overflow-hidden p-1.5 text-up-text-secondary">
                    <template x-if="brand && brand.logo">
                        <img :src="brand.logo" :alt="brand.nama || 'Logo toko'" class="w-full h-full object-contain" />
                    </template>
                    <template x-if="!(brand && brand.logo)">
                        <svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24" aria-hidden="true">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M3 9l1.5-5h15L21 9M4 9v10a2 2 0 002 2h12a2 2 0 002-2V9M9 21V13h6v8"/>
                        </svg>
                    </template>
                </div>
                <div class="min-w-0">
                    <p class="text-[11px] font-bold uppercase tracking-wider text-up-text-muted">Pembayaran Pesanan</p>
                    <p class="text-sm font-black text-up-text truncate" x-text="brand && brand.nama ? brand.nama : 'Bremspace'"></p>
                    <p class="font-mono text-[11px] text-up-primary truncate" x-text="orderBayar ? orderBayar.no : ''"></p>
                </div>
            </div>
            <div class="flex items-center gap-2 flex-shrink-0">
                <div class="text-right">
                    <p class="text-lg font-black text-up-text tabular-nums leading-tight" x-text="orderBayar ? rupiah(orderBayar.total) : ''"></p>
                    <span x-show="brand && brand.sandbox" class="inline-block mt-0.5 px-1.5 py-0.5 rounded-md text-[11px] font-black bg-up-amber/15 text-up-amber">SANDBOX</span>
                </div>
                <button
                    type="button"
                    x-on:click="tutupBayar()"
                    class="w-11 h-11 rounded-xl bg-up-bg-muted text-up-text-secondary hover:text-up-red flex items-center justify-center transition-colors cursor-pointer"
                    aria-label="Tutup"
                >
                    <svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12"/>
                    </svg>
                </button>
            </div>
        </div>

        {{-- Scrollable Body --}}
        <div class="flex-1 overflow-y-auto overscroll-contain px-5 sm:px-6 lg:px-7 py-4">
            {{-- Trust Badges (Desktop Only) --}}
            <div class="hidden lg:flex flex-wrap items-center gap-2 mb-4">
                <span class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-lg bg-up-bg-muted border border-up-border text-[11px] font-bold text-up-text-secondary">
                    <svg class="w-3.5 h-3.5 text-up-mint" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M12 15v2m-6 4h12a2 2 0 002-2v-6a2 2 0 00-2-2H6a2 2 0 00-2 2v6a2 2 0 002 2zm10-10V7a4 4 0 00-8 0v4h8z"/></svg>
                    <span>Pembayaran Aman</span>
                </span>
                <span class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-lg bg-up-bg-muted border border-up-border text-[11px] font-bold text-up-text-secondary">
                    <svg class="w-3.5 h-3.5 text-up-primary" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M13 10V3L4 14h7v7l9-11h-7z"/></svg>
                    <span>Status Otomatis</span>
                </span>
                <span class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-lg bg-up-bg-muted border border-up-border text-[11px] font-bold text-up-text-secondary">
                    <svg class="w-3.5 h-3.5 text-up-accent" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"/></svg>
                    <span>Bukti Transaksi</span>
                </span>
            </div>

            {{-- Gateway 503 Unavailable --}}
            <div x-show="errorBayar === 'PAYMENT_UNAVAILABLE'" class="p-5 rounded-2xl bg-up-bg-muted border border-up-border text-center space-y-2.5">
                <div class="w-12 h-12 mx-auto rounded-2xl bg-up-bg-surface border border-up-border flex items-center justify-center text-up-text-secondary shadow-sm">
                    <svg class="w-6 h-6" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"/>
                    </svg>
                </div>
                <p class="text-sm font-black text-up-text">Pembayaran Online Belum Tersedia</p>
                <p class="text-xs text-up-text-secondary leading-relaxed">
                    Gateway pembayaran <span x-text="brand && brand.nama ? brand.nama : 'toko'"></span> sedang tidak aktif atau belum dikonfigurasi.
                    Pesanan Anda tetap tersimpan. Silakan selesaikan pembayaran saat ambil barang atau hubungi CS kami.
                </p>
                <div class="flex flex-col sm:flex-row gap-2 justify-center pt-1">
                    <a
                        x-show="brand && brand.whatsapp"
                        :href="brand && brand.whatsapp ? brand.whatsapp : '#'"
                        target="_blank"
                        rel="noopener noreferrer"
                        class="inline-flex items-center justify-center gap-1.5 px-4 py-2.5 rounded-2xl bg-up-mint text-white font-bold text-xs hover:brightness-95 transition-[filter] min-h-[44px]"
                    >
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M8 12h.01M12 12h.01M16 12h.01M21 12c0 4.418-4.03 8-9 8a9.863 9.863 0 01-4.255-.949L3 20l1.395-3.72C3.512 15.042 3 13.574 3 12c0-4.418 4.03-8 9-8s9 3.582 9 8z"/></svg>
                        <span>Hubungi via WhatsApp</span>
                    </a>
                    <button
                        type="button"
                        x-on:click="tutupBayar()"
                        class="px-5 py-2.5 rounded-2xl bg-up-bg-surface border border-up-border text-up-text-secondary font-bold text-xs hover:bg-up-bg-muted transition-colors cursor-pointer min-h-[44px]"
                    >
                        Mengerti
                    </button>
                </div>
            </div>

            {{-- Method Load Error --}}
            <div x-show="!loadingMetode && !infoBayar && errorBayar && errorBayar !== 'PAYMENT_UNAVAILABLE' && metodeList.length === 0" class="p-4 rounded-2xl bg-up-red/5 border border-up-red/20 text-center space-y-3">
                <p class="text-sm font-bold text-up-red">Gagal Memuat Metode Pembayaran</p>
                <p class="text-xs text-up-text-secondary leading-relaxed" x-text="errorBayar"></p>
                <div class="flex items-center justify-center gap-2 pt-1">
                    <button
                        type="button"
                        x-on:click="orderBayar && bukaBayar(orderBayar.id, orderBayar.no, orderBayar.total)"
                        class="px-4 py-2.5 rounded-2xl bg-up-primary text-white font-bold text-xs hover:bg-up-primary-dark transition-colors cursor-pointer min-h-[44px]"
                    >
                        Coba Lagi
                    </button>
                    <button
                        type="button"
                        x-on:click="tutupBayar()"
                        class="px-4 py-2.5 rounded-2xl bg-up-bg-surface border border-up-border text-up-text-secondary font-bold text-xs hover:bg-up-bg-muted transition-colors cursor-pointer min-h-[44px]"
                    >
                        Tutup
                    </button>
                </div>
            </div>

            {{-- Payment Instructions Screen (VA / QRIS / Redirect URL) --}}
            <div x-show="infoBayar && errorBayar !== 'PAYMENT_UNAVAILABLE'" class="space-y-4">
                <div class="p-3.5 rounded-2xl bg-up-mint/10 border border-up-mint/25 text-xs text-up-text space-y-2">
                    <div class="flex items-center gap-2.5">
                        <div class="w-9 h-9 flex-shrink-0 rounded-xl bg-up-bg-surface border border-up-border flex items-center justify-center overflow-hidden p-1 text-up-text-secondary">
                            <template x-if="brand && brand.logo">
                                <img :src="brand.logo" :alt="brand.nama || 'Logo toko'" class="w-full h-full object-contain" />
                            </template>
                            <template x-if="!(brand && brand.logo)">
                                <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24" aria-hidden="true">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M3 9l1.5-5h15L21 9M4 9v10a2 2 0 002 2h12a2 2 0 002-2V9M9 21V13h6v8"/>
                                </svg>
                            </template>
                        </div>
                        <div class="min-w-0 flex-1">
                            <p class="font-bold text-up-mint flex items-center gap-1.5">
                                <span class="w-2 h-2 rounded-full bg-up-mint"></span>
                                <span x-text="'Tagihan ' + (infoBayar ? (infoBayar.namaMetode || 'Pembayaran') : 'Pembayaran') + ' Dibuat'"></span>
                            </p>
                            <p class="text-[11px] text-up-text-muted truncate" x-text="brand && brand.nama ? brand.nama : 'Bremspace'"></p>
                        </div>
                        <span x-show="infoBayar && infoBayar.sandbox" class="px-2 py-0.5 rounded-full text-[11px] font-bold bg-up-amber/20 text-up-amber">Mode Sandbox</span>
                    </div>
                    <p class="text-[11px] text-up-text-secondary">
                        Selesaikan pembayaran sebelum batas waktu agar pesanan Anda segera diproses gudang.
                    </p>
                </div>

                {{-- Virtual Account --}}
                <div x-show="infoBayar && infoBayar.va_number" class="p-4 rounded-2xl bg-up-bg-muted border border-up-border space-y-2">
                    <div class="flex items-center justify-between">
                        <p class="text-[11px] font-bold uppercase tracking-wider text-up-text-muted">Nomor Virtual Account</p>
                        <span class="px-2 py-0.5 rounded-md text-[11px] font-bold bg-up-primary/10 text-up-primary" x-text="infoBayar ? infoBayar.badge : ''"></span>
                    </div>
                    <div class="flex items-center gap-2">
                        <code class="flex-1 min-w-0 text-base sm:text-lg font-black font-mono text-up-text tabular-nums tracking-wide break-all" x-text="infoBayar ? infoBayar.va_number : ''"></code>
                        <button
                            type="button"
                            x-on:click="salinVa()"
                            class="flex-shrink-0 px-4 py-2.5 min-h-[44px] rounded-xl bg-up-primary text-white text-xs font-bold hover:bg-up-primary-dark transition-[background-color,transform] duration-150 cursor-pointer shadow-sm shadow-up-primary/20 active:scale-[0.97]"
                        >
                            Salin
                        </button>
                    </div>
                    <p class="text-[11px] text-up-text-secondary">
                        Buka m-Banking atau ATM bank terkait, pilih menu <strong>Transfer Virtual Account</strong> lalu masukkan nomor di atas.
                    </p>
                </div>

                {{-- QRIS Toko Static/Dynamic Image --}}
                <div x-show="infoBayar && infoBayar.is_qris_toko" class="space-y-3">
                    <div class="p-4 rounded-2xl bg-up-bg-surface border border-up-border shadow-sm space-y-3 text-center">
                        <div class="flex items-center justify-between">
                            <span class="px-2 py-0.5 rounded-md text-[11px] font-black bg-up-primary text-white tracking-wider">QRIS TOKO</span>
                            <span class="text-[11px] text-up-mint font-bold flex items-center gap-1.5">
                                <span class="w-1.5 h-1.5 rounded-full bg-up-mint"></span>
                                Bebas Biaya (0%)
                            </span>
                        </div>
                        <div class="flex justify-center p-3 bg-white rounded-2xl border border-slate-200 max-w-[240px] mx-auto shadow-inner">
                            <template x-if="infoBayar && infoBayar.qr_image">
                                <img :src="infoBayar.qr_image" alt="QRIS Toko" class="w-52 h-52 lg:w-64 lg:h-64 object-contain" />
                            </template>
                        </div>
                        <div>
                            <p class="font-bold text-up-text text-sm" x-text="infoBayar ? infoBayar.merchant_name : ''"></p>
                            <p class="text-[11px] text-up-text-secondary mt-0.5">Scan via BCA, Mandiri, BRI, BNI, DANA, GoPay, OVO, ShopeePay, dll</p>
                        </div>
                        <div class="flex items-center justify-center gap-2 pt-1">
                            <button
                                type="button"
                                x-on:click="downloadQris('png')"
                                class="inline-flex items-center gap-1.5 px-4 py-2.5 min-h-[44px] rounded-xl bg-slate-900 hover:bg-black dark:bg-white/10 dark:hover:bg-white/20 text-white font-bold text-xs shadow-sm transition-[background-color,transform] duration-150 active:scale-[0.98] cursor-pointer"
                                title="Unduh kode QRIS sebagai file gambar PNG berlatar putih"
                            >
                                <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M4 16v1a3 3 0 003 3h10a3 3 0 003-3v-1m-4-4l-4 4m0 0l-4-4m4 4V4"/></svg>
                                <span>Unduh QRIS (PNG)</span>
                            </button>
                            <button
                                type="button"
                                x-on:click="downloadQris('svg')"
                                class="inline-flex items-center gap-1 px-3.5 py-2.5 min-h-[44px] rounded-xl bg-up-bg-muted hover:bg-up-border/50 text-up-text-secondary font-bold text-xs transition-colors cursor-pointer"
                                title="Unduh format vektor SVG"
                            >
                                <span>SVG</span>
                            </button>
                        </div>
                        <div class="p-2.5 rounded-xl bg-up-mint/10 border border-up-mint/25 text-xs text-up-mint font-semibold flex items-center justify-center gap-2">
                            <span class="w-2 h-2 rounded-full bg-up-mint"></span>
                            <span>Menunggu deteksi otomatis pembayaran masuk...</span>
                        </div>
                    </div>
                </div>

                {{-- QRIS Duitku Gateway --}}
                <div x-show="infoBayar && !infoBayar.is_qris_toko && infoBayar.kategori === 'qris'" class="p-4 rounded-2xl bg-up-primary/5 border border-up-primary/20 text-xs text-up-text space-y-2">
                    <div class="flex items-center gap-2">
                        <span class="px-2 py-0.5 rounded-md text-[11px] font-black bg-up-primary text-white tracking-wider">QRIS</span>
                        <p class="font-bold text-up-primary">Scan QRIS Semua Bank & E-Wallet</p>
                    </div>
                    <p class="text-[11px] leading-relaxed text-up-text-secondary">
                        Dapat dibayar dari <strong>BCA, Mandiri, BRI, BNI, DANA, GoPay, OVO, ShopeePay</strong>, dan semua aplikasi yang mendukung QRIS.
                    </p>
                    <div class="pt-1">
                        <button
                            type="button"
                            x-on:click="bukaHalamanPembayaran()"
                            class="w-full py-2.5 min-h-[44px] rounded-xl bg-up-primary text-white font-bold text-xs hover:bg-up-primary-dark transition-colors cursor-pointer shadow-sm shadow-up-primary/20 flex items-center justify-center gap-1.5"
                        >
                            <span>Tampilkan QR Code Pembayaran</span>
                            <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M7 17L17 7M7 7h10v10"/></svg>
                        </button>
                    </div>
                </div>

                {{-- E-Wallet / Retail / Card Redirect --}}
                <div x-show="infoBayar && infoBayar.kategori !== 'qris' && !infoBayar.va_number && infoBayar.payment_url" class="p-4 rounded-2xl bg-up-bg-muted border border-up-border space-y-2.5">
                    <div class="flex items-center justify-between">
                        <p class="text-xs font-bold text-up-text" x-text="infoBayar ? infoBayar.namaMetode : ''"></p>
                        <span class="px-2 py-0.5 rounded-md text-[11px] font-bold bg-up-accent/10 text-up-accent" x-text="infoBayar ? infoBayar.badge : ''"></span>
                    </div>
                    <p class="text-[11px] text-up-text-secondary leading-relaxed">
                        Klik tombol di bawah untuk membuka halaman otorisasi pembayaran resmi.
                    </p>
                    <button
                        type="button"
                        x-on:click="bukaHalamanPembayaran()"
                        class="w-full py-2.5 min-h-[44px] rounded-xl bg-up-primary text-white font-bold text-xs hover:bg-up-primary-dark transition-colors cursor-pointer shadow-sm shadow-up-primary/20 flex items-center justify-center gap-1.5"
                    >
                        <span>Lanjut ke Halaman Pembayaran</span>
                        <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M7 17L17 7M7 7h10v10"/></svg>
                    </button>
                </div>

                {{-- Sandbox Simulator Helper --}}
                <div x-show="infoBayar && infoBayar.sandbox && infoBayar.va_number" class="p-3 rounded-xl bg-amber-500/10 border border-amber-500/25 text-[11px] text-amber-800 dark:text-amber-200 space-y-1">
                    <p class="font-bold flex items-center gap-1.5">
                        <svg class="w-3.5 h-3.5 shrink-0" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M19.428 15.428a2 2 0 00-1.022-.547l-2.387-.477a6 6 0 00-3.86.517l-.318.158a6 6 0 01-3.86.517L6.05 15.21a2 2 0 00-1.806.547M8 4h8l-1 1v5.172a2 2 0 00.586 1.414l5 5c1.26 1.26.367 3.414-1.415 3.414H4.828c-1.782 0-2.674-2.154-1.414-3.414l5-5A2 2 0 009 10.172V5L8 4z"/></svg>
                        <span>Uji Coba Pelunasan Sandbox Duitku</span>
                    </p>
                    <p class="text-[11px] text-up-text-secondary">
                        Ingin tes pesanan langsung lunas otomatis? Buka simulator Duitku, tempel nomor VA di atas, lalu klik Bayar.
                    </p>
                    <a
                        href="https://sandbox.duitku.com/payment/demo/demosuccesstransaction.aspx"
                        target="_blank"
                        rel="noopener noreferrer"
                        class="inline-flex items-center gap-1 mt-1 font-bold text-up-primary underline hover:text-up-primary-dark"
                    >
                        <span>Buka Halaman Uji Coba VA Duitku</span>
                        <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M7 17L17 7M7 7h10v10"/></svg>
                    </a>
                </div>

                <p x-show="infoBayar && infoBayar.expiry" class="text-[11px] text-up-text-muted text-center">
                    Batas waktu pembayaran: <span class="font-semibold tabular-nums text-up-text" x-text="infoBayar ? formatExpiry(infoBayar.expiry) : ''"></span>
                </p>

                <div class="space-y-2 pt-1">
                    <button
                        type="button"
                        x-on:click="selesaiMenunggu()"
                        class="w-full py-3.5 rounded-2xl bg-up-primary hover:bg-up-primary-dark text-white font-bold text-sm shadow-sm shadow-up-primary/25 transition-[background-color,transform] duration-150 cursor-pointer active:scale-[0.98] min-h-[48px]"
                    >
                        Saya Sudah Bayar — Cek Status
                    </button>
                    <button
                        type="button"
                        x-on:click="tutupBayar()"
                        class="w-full py-2.5 rounded-2xl bg-up-bg-surface border border-up-border text-up-text-secondary font-semibold text-xs hover:bg-up-bg-muted transition-colors cursor-pointer min-h-[44px]"
                    >
                        Bayar Nanti
                    </button>
                </div>
            </div>

            {{-- Payment Method Selection --}}
            <div x-show="!infoBayar && errorBayar !== 'PAYMENT_UNAVAILABLE' && (loadingMetode || metodeList.length > 0)" class="space-y-4">
                <div class="flex items-start justify-between gap-3">
                    <div>
                        <p class="text-xs font-black uppercase tracking-wider text-up-text">Pilih Metode Pembayaran</p>
                        <p class="text-[11px] text-up-text-muted mt-0.5">Pembayaran diproses otomatis dan status pesanan diperbarui setelah lunas.</p>
                    </div>
                    <span class="flex-shrink-0 px-2.5 py-1 rounded-lg text-[11px] font-bold bg-up-mint/10 text-up-mint border border-up-mint/25">Aman &amp; Otomatis</span>
                </div>

                {{-- Loading placeholder (static surface, zero pulse shimmer on low-end GPU) --}}
                <div x-show="loadingMetode" class="space-y-2.5">
                    <p class="text-[11px] text-up-text-muted">Memuat metode pembayaran...</p>
                    <div class="h-11 rounded-xl bg-up-bg-muted border border-up-border"></div>
                    <div class="grid grid-cols-2 gap-2">
                        <div class="h-16 rounded-xl bg-up-bg-muted border border-up-border"></div>
                        <div class="h-16 rounded-xl bg-up-bg-muted border border-up-border"></div>
                    </div>
                </div>

                <div x-show="!loadingMetode" class="space-y-3">
                    {{-- Segmented Category Tabs --}}
                    <div class="flex items-center gap-1.5 overflow-x-auto pb-1.5 scrollbar-none border-b border-up-border text-xs w-full max-w-full flex-nowrap scroll-smooth touch-pan-x">
                        <template x-for="cat in kategoriList" :key="cat.key">
                            <button
                                type="button"
                                x-on:click="pilihKategori(cat.key)"
                                class="shrink-0 px-3.5 py-2 lg:px-4 lg:text-sm rounded-xl font-bold whitespace-nowrap transition-[background-color,color,transform] duration-150 cursor-pointer flex items-center gap-1.5 min-h-[44px]"
                                :class="kategoriDipilih === cat.key
                                    ? 'bg-up-primary text-white shadow-sm shadow-up-primary/20'
                                    : 'text-up-text-secondary hover:bg-up-bg-muted'"
                            >
                                <span x-text="cat.label"></span>
                                <span
                                    class="px-1.5 py-0.5 rounded-full text-[11px] font-mono tabular-nums"
                                    :class="kategoriDipilih === cat.key ? 'bg-white/20 text-white' : 'bg-up-bg-muted text-up-text-muted'"
                                    x-text="cat.count"
                                ></span>
                            </button>
                        </template>
                    </div>

                    {{-- Method Options --}}
                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-2.5 lg:gap-3 max-h-[320px] lg:max-h-[360px] overflow-y-auto pr-1" role="radiogroup" aria-label="Pilihan metode">
                        <template x-for="m in filteredMetode" :key="m.kode">
                            <button
                                type="button"
                                x-on:click="metodeDipilih = m.kode"
                                class="p-3.5 lg:p-4 min-h-[56px] rounded-2xl border-2 text-left flex items-start justify-between gap-2.5 transition-[border-color,background-color,transform] duration-150 cursor-pointer active:scale-[0.99]"
                                :class="metodeDipilih === m.kode
                                    ? 'border-up-primary bg-up-primary/5 dark:bg-up-primary/10 shadow-sm'
                                    : 'border-up-border hover:border-up-primary/40 bg-up-bg-surface'"
                                :aria-checked="metodeDipilih === m.kode"
                                role="radio"
                            >
                                <div class="min-w-0 flex-1">
                                    <div class="flex items-center gap-1.5 mb-0.5">
                                        <span
                                            class="shrink-0 whitespace-nowrap px-2 py-0.5 rounded text-[11px] font-extrabold tracking-wider"
                                            :class="metodeDipilih === m.kode ? 'bg-up-primary text-white' : 'bg-up-bg-muted text-up-text-secondary'"
                                            x-text="m.badge || m.kode"
                                        ></span>
                                        <span class="text-xs lg:text-sm font-bold text-up-text line-clamp-2" x-text="m.nama"></span>
                                    </div>
                                    <p x-show="m.deskripsi" class="text-[11px] text-up-text-muted line-clamp-2" x-text="m.deskripsi"></p>
                                    <div class="mt-1 flex items-center gap-2">
                                        <span x-show="Number(m.fee) > 0" class="text-[11px] text-up-amber font-semibold tabular-nums" x-text="'Fee +' + rupiah(m.fee)"></span>
                                        <span x-show="!Number(m.fee)" class="text-[11px] text-up-mint font-semibold">Bebas Biaya</span>
                                    </div>
                                </div>
                                <span
                                    class="w-4 h-4 mt-0.5 flex-shrink-0 rounded-full border-2 flex items-center justify-center transition-colors"
                                    :class="metodeDipilih === m.kode ? 'border-up-primary bg-up-primary' : 'border-up-border'"
                                >
                                    <span x-show="metodeDipilih === m.kode" class="w-1.5 h-1.5 rounded-full bg-white"></span>
                                </span>
                            </button>
                        </template>
                    </div>
                </div>

                {{-- Inline Error --}}
                <div x-show="!loadingMetode && errorBayar && errorBayar !== 'PAYMENT_UNAVAILABLE'" class="p-3 rounded-2xl bg-up-red/10 border border-up-red/25 text-[11px] text-up-red font-semibold">
                    <span x-text="errorBayar"></span>
                </div>

                {{-- Opaque Sticky Confirm Footer --}}
                <div class="sticky bottom-0 z-10 -mx-5 sm:-mx-6 lg:-mx-7 mt-2 px-5 sm:px-6 lg:px-7 pt-3 pb-1 bg-up-bg-surface border-t border-up-border">
                    <button
                        type="button"
                        x-on:click="konfirmasiBayar()"
                        x-bind:disabled="loadingCreate || !metodeDipilih || loadingMetode"
                        x-bind:class="(!metodeDipilih || loadingCreate || loadingMetode) ? 'opacity-50 cursor-not-allowed' : 'hover:bg-up-primary-dark shadow-sm shadow-up-primary/25 cursor-pointer'"
                        class="w-full py-3.5 rounded-2xl bg-up-primary text-white font-bold text-sm transition-[opacity,background-color,transform] duration-150 active:scale-[0.98] min-h-[48px] flex items-center justify-center gap-2"
                    >
                        <svg x-show="loadingCreate" class="w-4 h-4 text-white animate-spin" fill="none" viewBox="0 0 24 24" aria-hidden="true">
                            <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle>
                            <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8v4a4 4 0 00-4 4H4z"></path>
                        </svg>
                        <span x-text="loadingCreate ? 'Menghubungi penyedia pembayaran...' : 'Lanjut ke Pembayaran'"></span>
                    </button>

                    <p class="text-[11px] text-up-text-muted text-center leading-relaxed mt-2">
                        Pembayaran untuk <span x-text="brand && brand.nama ? brand.nama : 'toko kami'"></span> diproses aman melalui gateway resmi. Status pesanan diperbarui otomatis setelah lunas.
                    </p>
                </div>
            </div>
        </div>
    </div>
</div>
