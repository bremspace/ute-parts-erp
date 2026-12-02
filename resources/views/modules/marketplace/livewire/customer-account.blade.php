<div class="max-w-4xl mx-auto px-4 sm:px-6 py-6 sm:py-8" wire:poll.30s>
    {{-- [T-05] Factory alur pembayaran Duitku (PAY-01). Definisi di window supaya
         selalu tersedia walau tab Orders belum pernah dirender (morph Livewire
         tidak mengevaluasi ulang script biasa). Semua fetch pakai credentials:'include'. --}}
    <script nonce="{{ request()->attributes->get('csp_nonce') }}">
        window.duitkuPay = function () {
            return {
                showBayar: false,
                orderBayar: null,
                metodeList: [],
                metodeDipilih: null,
                kategoriDipilih: 'qris',
                loadingMetode: false,
                loadingCreate: false,
                qrisPollInterval: null,
                errorBayar: '',
                infoBayar: null,
                brand: @json($paymentBrand ?? []),

                init() {
                    const params = new URLSearchParams(window.location.search);
                    const noOrder = params.get('bayar');
                    if (noOrder) {
                        this.$nextTick(() => {
                            const btn = document.querySelector(`[data-order-no="${noOrder}"]`);
                            if (btn) {
                                btn.click();
                            }
                        });
                    }
                },

                rupiah(n) {
                    return 'Rp ' + Number(n || 0).toLocaleString('id-ID');
                },

                csrf() {
                    return document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || '';
                },

                get kategoriList() {
                    const order = ['qris', 'va', 'ewallet', 'retail', 'kartu'];
                    const labelMap = {
                        'qris': 'QRIS',
                        'va': 'Transfer Bank (VA)',
                        'ewallet': 'E-Wallet',
                        'retail': 'Gerai Retail',
                        'kartu': 'Kartu Kredit',
                    };
                    const existing = new Set(this.metodeList.map(m => m.kategori || 'va'));
                    return order.filter(k => existing.has(k)).map(k => ({
                        key: k,
                        label: labelMap[k] || k.toUpperCase(),
                        count: this.metodeList.filter(m => (m.kategori || 'va') === k).length
                    }));
                },

                get filteredMetode() {
                    return this.metodeList.filter(m => (m.kategori || 'va') === this.kategoriDipilih);
                },

                pilihKategori(k) {
                    this.kategoriDipilih = k;
                    const items = this.filteredMetode;
                    if (items.length > 0 && (!this.metodeDipilih || !items.some(m => m.kode === this.metodeDipilih))) {
                        this.metodeDipilih = items[0].kode;
                    }
                },

                metodeTerpilihObj() {
                    return this.metodeList.find(m => m.kode === this.metodeDipilih) || null;
                },

                async bukaBayar(id, no, total) {
                    if (this.loadingCreate) return;
                    if (this.qrisPollInterval) {
                        clearInterval(this.qrisPollInterval);
                        this.qrisPollInterval = null;
                    }
                    this.orderBayar = { id, no, total };
                    this.metodeList = [];
                    this.metodeDipilih = null;
                    this.errorBayar = '';
                    this.infoBayar = null;
                    this.showBayar = true;
                    this.loadingMetode = true;

                    try {
                        const res = await fetch('/api/payment/methods?amount=' + Math.round(total) + '&no_transaksi=' + encodeURIComponent(no || ''), {
                            headers: { 'Accept': 'application/json' },
                            credentials: 'include',
                        });
                        const body = await res.json().catch(() => null);
                        if (body && body.brand) this.brand = body.brand;

                        if (res.status === 503) {
                            this.errorBayar = 'PAYMENT_UNAVAILABLE';
                            return;
                        }
                        if (!res.ok || !body || !body.success) {
                            throw new Error((body && body.message) || 'Daftar metode pembayaran gagal dimuat.');
                        }

                        this.metodeList = Array.isArray(body.data) ? body.data : [];
                        if (!this.metodeList.length) {
                            this.errorBayar = 'PAYMENT_UNAVAILABLE';
                            return;
                        }

                        const katKeys = this.kategoriList.map(k => k.key);
                        this.kategoriDipilih = katKeys.includes('qris') ? 'qris' : (katKeys[0] || 'va');
                        const defaultItems = this.filteredMetode;
                        this.metodeDipilih = defaultItems.length > 0 ? defaultItems[0].kode : this.metodeList[0].kode;
                    } catch (e) {
                        this.errorBayar = (e && e.message) || 'Tidak bisa terhubung ke layanan pembayaran. Periksa koneksi internet Anda lalu coba lagi.';
                        if (window.showToast) showToast(this.errorBayar, 'error');
                    } finally {
                        this.loadingMetode = false;
                    }
                },

                async konfirmasiBayar() {
                    if (this.loadingCreate || !this.metodeDipilih || !this.orderBayar) return;
                    this.loadingCreate = true;
                    this.errorBayar = '';

                    try {
                        const res = await fetch('/api/payment/create', {
                            method: 'POST',
                            headers: {
                                'Accept': 'application/json',
                                'Content-Type': 'application/json',
                                'X-CSRF-TOKEN': this.csrf(),
                            },
                            credentials: 'include',
                            body: JSON.stringify({
                                no_transaksi: this.orderBayar.no,
                                payment_method: this.metodeDipilih,
                            }),
                        });
                        const body = await res.json().catch(() => null);
                        if (body && body.brand) this.brand = body.brand;

                        if (res.status === 503) {
                            this.errorBayar = 'PAYMENT_UNAVAILABLE';
                            this.loadingCreate = false;
                            return;
                        }
                        if (!res.ok || !body || !body.success) {
                            throw new Error((body && body.message) || 'Pembayaran gagal diproses. Silakan coba lagi.');
                        }

                        const d = body.data || {};
                        const selectedObj = this.metodeTerpilihObj();
                        this.infoBayar = {
                            payment_url: d.payment_url || d.paymentUrl || null,
                            va_number: d.va_number || d.vaNumber || null,
                            qr_string: d.qr_string || d.qrString || null,
                            qr_image: d.qr_image || d.qrImage || null,
                            merchant_name: d.merchant_name || d.merchantName || '',
                            is_qris_toko: !!d.is_qris_toko || this.metodeDipilih === 'QRIS_TOKO',
                            expiry: d.expiry || d.expiryTime || null,
                            sandbox: !!d.sandbox,
                            kode: this.metodeDipilih,
                            namaMetode: selectedObj ? selectedObj.nama : this.metodeDipilih,
                            badge: selectedObj ? selectedObj.badge : this.metodeDipilih,
                            kategori: selectedObj ? selectedObj.kategori : 'va',
                        };

                        this.loadingCreate = false;

                        if (this.infoBayar.is_qris_toko) {
                            this.mulaiPollingQris();
                        }
                    } catch (e) {
                        this.loadingCreate = false;
                        this.errorBayar = (e && e.message) || 'Pembayaran gagal diproses. Silakan coba lagi.';
                        if (window.showToast) showToast(this.errorBayar, 'error');
                    }
                },

                mulaiPollingQris() {
                    if (this.qrisPollInterval) clearInterval(this.qrisPollInterval);
                    this.qrisPollInterval = setInterval(async () => {
                        if (!this.showBayar || !this.infoBayar || !this.infoBayar.is_qris_toko || !this.orderBayar) {
                            clearInterval(this.qrisPollInterval);
                            this.qrisPollInterval = null;
                            return;
                        }
                        try {
                            const res = await fetch('/api/payment/check-status', {
                                method: 'POST',
                                headers: {
                                    'Accept': 'application/json',
                                    'Content-Type': 'application/json',
                                    'X-CSRF-TOKEN': this.csrf(),
                                },
                                credentials: 'include',
                                body: JSON.stringify({ no_transaksi: this.orderBayar.no }),
                            });
                            const body = await res.json().catch(() => null);
                            if (body && body.data && body.data.is_lunas) {
                                clearInterval(this.qrisPollInterval);
                                this.qrisPollInterval = null;
                                this.showBayar = false;
                                if (window.showToast) {
                                    showToast('Pembayaran QRIS Toko terdeteksi lunas! Pesanan segera disiapkan.', 'success');
                                }
                                if (this.$wire) this.$wire.$refresh();
                            }
                        } catch (e) {}
                    }, 3000);
                },

                bukaHalamanPembayaran() {
                    if (this.infoBayar && this.infoBayar.payment_url) {
                        window.location.href = this.infoBayar.payment_url;
                    }
                },

                downloadQris(format = 'png') {
                    if (!this.infoBayar || !this.infoBayar.qr_image) {
                        if (window.showToast) showToast('Gambar QRIS belum tersedia.', 'warning');
                        return;
                    }
                    const noTrx = (this.orderBayar && this.orderBayar.no) ? this.orderBayar.no : 'pesanan';
                    const filename = 'QRIS-' + noTrx + '-' + Date.now();

                    if (format === 'svg') {
                        const link = document.createElement('a');
                        link.href = this.infoBayar.qr_image;
                        link.download = filename + '.svg';
                        document.body.appendChild(link);
                        link.click();
                        document.body.removeChild(link);
                        if (window.showToast) showToast('QRIS berhasil diunduh (SVG).', 'success');
                        return;
                    }

                    const img = new Image();
                    img.crossOrigin = 'anonymous';
                    img.onload = () => {
                        try {
                            const canvas = document.createElement('canvas');
                            const size = 640;
                            canvas.width = size;
                            canvas.height = size;
                            const ctx = canvas.getContext('2d');
                            ctx.fillStyle = '#FFFFFF';
                            ctx.fillRect(0, 0, size, size);
                            ctx.drawImage(img, 40, 40, size - 80, size - 80);

                            const pngUrl = canvas.toDataURL('image/png');
                            const link = document.createElement('a');
                            link.href = pngUrl;
                            link.download = filename + '.png';
                            document.body.appendChild(link);
                            link.click();
                            document.body.removeChild(link);
                            if (window.showToast) showToast('QRIS berhasil diunduh (PNG).', 'success');
                        } catch (err) {
                            console.warn('Canvas export error, fallback to SVG:', err);
                            const fallbackLink = document.createElement('a');
                            fallbackLink.href = this.infoBayar.qr_image;
                            fallbackLink.download = filename + '.svg';
                            document.body.appendChild(fallbackLink);
                            fallbackLink.click();
                            document.body.removeChild(fallbackLink);
                            if (window.showToast) showToast('QRIS berhasil diunduh (SVG).', 'success');
                        }
                    };
                    img.onerror = () => {
                        const fallbackLink = document.createElement('a');
                        fallbackLink.href = this.infoBayar.qr_image;
                        fallbackLink.download = filename + '.svg';
                        document.body.appendChild(fallbackLink);
                        fallbackLink.click();
                        document.body.removeChild(fallbackLink);
                        if (window.showToast) showToast('QRIS diunduh (SVG).', 'success');
                    };
                    img.src = this.infoBayar.qr_image;
                },

                async salinVa() {
                    if (!this.infoBayar || !this.infoBayar.va_number) return;
                    try {
                        await navigator.clipboard.writeText(String(this.infoBayar.va_number));
                        if (window.showToast) showToast('Nomor rekening berhasil disalin', 'success');
                    } catch (e) {
                        if (window.showToast) showToast('Gagal menyalin otomatis — salin manual ya.', 'warning');
                    }
                },

                async selesaiMenunggu() {
                    const noOrder = this.orderBayar ? this.orderBayar.no : null;
                    this.showBayar = false;
                    this.loadingCreate = false;
                    if (this.qrisPollInterval) {
                        clearInterval(this.qrisPollInterval);
                        this.qrisPollInterval = null;
                    }

                    if (noOrder) {
                        try {
                            const res = await fetch('/api/payment/check-status', {
                                method: 'POST',
                                headers: {
                                    'Accept': 'application/json',
                                    'Content-Type': 'application/json',
                                    'X-CSRF-TOKEN': this.csrf(),
                                },
                                credentials: 'include',
                                body: JSON.stringify({ no_transaksi: noOrder }),
                            });
                            const body = await res.json().catch(() => null);
                            if (body && body.data && body.data.is_lunas) {
                                if (window.showToast) showToast('Pembayaran berhasil diverifikasi lunas!', 'success');
                            } else if (body && body.message) {
                                if (window.showToast) showToast(body.message, 'info');
                            }
                        } catch (e) {}
                    }

                    if (this.$wire) this.$wire.$refresh();
                },

                tutupBayar() {
                    if (this.loadingCreate) return;
                    if (this.qrisPollInterval) {
                        clearInterval(this.qrisPollInterval);
                        this.qrisPollInterval = null;
                    }
                    this.showBayar = false;
                    this.loadingCreate = false;
                    if (this.$wire) this.$wire.$refresh();
                },

                formatExpiry(s) {
                    if (!s) return '';
                    const dt = new Date(String(s).replace(' ', 'T'));
                    if (isNaN(dt.getTime())) return String(s);
                    return dt.toLocaleString('id-ID', { day: '2-digit', month: 'short', hour: '2-digit', minute: '2-digit' });
                },
            };
        };
    </script>

    @if(!$customer)
        <div class="text-center py-16 bg-up-bg-surface rounded-3xl border border-up-border p-8 shadow-sm">
            <h2 class="font-black text-up-text text-lg">Silakan Masuk</h2>
            <p class="text-sm text-up-text-secondary mt-2">Login untuk melihat riwayat pesanan, servis, dan komisi Anda.</p>
            <a href="{{ route('customer.login') }}" class="inline-flex items-center justify-center mt-5 px-6 py-3 rounded-2xl bg-up-primary text-white font-bold text-sm hover:bg-up-primary-dark transition-colors shadow-md shadow-up-primary/20 min-h-[44px]">Masuk</a>
        </div>
    @else
        {{-- Profile Header --}}
        <div class="bg-up-bg-surface rounded-3xl border border-up-border p-5 sm:p-6 mb-6 shadow-sm">
            <div class="flex items-center gap-4">
                <div class="relative shrink-0">
                    @if($customer->avatar)
                        <img src="{{ $customer->avatar }}" alt="{{ $customer->nama }}" class="w-14 h-14 rounded-2xl object-cover border border-up-border shadow-sm">
                    @else
                        <div class="w-14 h-14 rounded-2xl bg-gradient-to-tr from-up-primary to-up-accent flex items-center justify-center text-white font-black text-xl shadow-sm">
                            {{ substr($customer->nama, 0, 1) }}
                        </div>
                    @endif
                </div>
                <div class="flex-1 min-w-0">
                    <div class="flex items-center gap-2 flex-wrap">
                        <h1 class="font-black text-up-text text-lg truncate">{{ $customer->nama }}</h1>
                        @if($customer->username)
                            <span class="text-xs px-2 py-0.5 rounded-full bg-up-primary/10 text-up-primary font-mono font-semibold">
                                &#64;{{ $customer->username }}
                            </span>
                        @endif
                    </div>
                    <p class="text-sm text-up-text-secondary font-mono tabular-nums">{{ $customer->telepon }}</p>
                </div>
                <div class="text-right flex-shrink-0">
                    <x-ui.tier-badge :tier="$customer->tierMembership?->nama ?? ($customer->is_reseller ? 'Reseller' : 'Retail')" />
                    <p class="text-xs text-up-text-secondary mt-2 tabular-nums">{{ $customer->poin_loyalty }} poin</p>
                </div>
            </div>

            <div class="grid grid-cols-2 sm:grid-cols-4 gap-3 mt-5">
                <button wire:click="$set('activeTab', 'orders')" class="p-3 rounded-xl bg-up-bg-muted border border-up-border hover:border-up-primary transition-[transform,border-color] duration-150 active:scale-[0.98] cursor-pointer text-left min-h-[44px]">
                    <p class="font-black text-up-text tabular-nums text-lg">{{ $orders->count() }}</p>
                    <p class="text-[11px] text-up-text-muted uppercase font-semibold">Pesanan</p>
                </button>
                <button wire:click="$set('activeTab', 'servis')" class="p-3 rounded-xl bg-up-bg-muted border border-up-border hover:border-up-primary transition-[transform,border-color] duration-150 active:scale-[0.98] cursor-pointer text-left min-h-[44px]">
                    <p class="font-black text-up-text tabular-nums text-lg">{{ $servis->count() }}</p>
                    <p class="text-[11px] text-up-text-muted uppercase font-semibold">Servis</p>
                </button>
                <button wire:click="$set('activeTab', 'membership')" class="p-3 rounded-xl bg-up-bg-muted border border-up-border hover:border-up-primary transition-[transform,border-color] duration-150 active:scale-[0.98] cursor-pointer text-left min-h-[44px]">
                    <p class="font-black text-up-primary tabular-nums text-lg">{{ number_format($customer->poin_loyalty ?? 0, 0, ',', '.') }}</p>
                    <p class="text-[11px] text-up-text-muted uppercase font-semibold">Poin Loyalty</p>
                </button>
                <button wire:click="$set('activeTab', '{{ $customer->is_reseller ? 'komisi' : 'membership' }}')" class="p-3 rounded-xl bg-up-bg-muted border border-up-border hover:border-up-primary transition-[transform,border-color] duration-150 active:scale-[0.98] cursor-pointer text-left min-h-[44px]">
                    <p class="font-black {{ $customer->is_reseller ? 'text-up-accent' : 'text-up-mint' }} tabular-nums text-lg truncate">
                        {{ $customer->is_reseller ? 'Rp ' . number_format($komisi->where('status', 'disetujui')->sum('nominal_komisi') + $komisi->where('status', 'pending')->sum('nominal_komisi'), 0, ',', '.') : 'Rp ' . number_format((float) ($customer->total_belanja_12bulan ?? 0), 0, ',', '.') }}
                    </p>
                    <p class="text-[11px] text-up-text-muted uppercase font-semibold">{{ $customer->is_reseller ? 'Komisi' : 'Belanja 12 Bln' }}</p>
                </button>
            </div>
        </div>

        {{-- Tabs Carousel Navigation --}}
        <div class="relative w-full max-w-full mb-6">
            <nav class="flex items-center gap-2 overflow-x-auto max-w-full flex-nowrap scrollbar-none scroll-smooth touch-pan-x overscroll-x-contain -mx-4 px-4 sm:mx-0 sm:px-0 py-1" aria-label="Tab Menu Akun">
                @php
                    $unreadNotifCount = $notifikasi->whereNull('read_at')->count();
                    $tabList = [
                        'orders' => ['label' => 'Pesanan', 'icon' => 'bag'],
                        'servis' => ['label' => 'Tracking Servis', 'icon' => 'wrench'],
                        'notifikasi' => ['label' => 'Pemberitahuan', 'icon' => 'bell'],
                        'membership' => ['label' => 'Status Membership & Poin', 'icon' => 'star'],
                        'profil' => ['label' => 'Profil & Keamanan', 'icon' => 'user'],
                        'sesi' => ['label' => 'Perangkat & Sesi', 'icon' => 'shield'],
                    ];
                    if ($customer->is_reseller) {
                        $tabList['komisi'] = ['label' => 'Komisi Saya', 'icon' => 'wallet'];
                    }
                @endphp
                @foreach($tabList as $kode => $item)
                    @php $isActive = ($activeTab === $kode); @endphp
                    <a
                        href="{{ url('/account/'.$kode) }}"
                        wire:click.prevent="switchTab('{{ $kode }}')"
                        class="shrink-0 inline-flex items-center gap-2 px-3.5 sm:px-4 py-2.5 rounded-2xl text-xs sm:text-sm font-bold whitespace-nowrap cursor-pointer transition-[background-color,color,transform,box-shadow] duration-150 active:scale-[0.97] min-h-[44px] {{ $isActive ? 'bg-up-primary text-white shadow-md shadow-up-primary/25 ring-1 ring-up-primary/30' : 'bg-up-bg-surface border border-up-border text-up-text-secondary hover:bg-up-bg-muted hover:text-up-text' }}"
                    >
                        @if($item['icon'] === 'bag')
                            <svg class="w-4 h-4 shrink-0 {{ $isActive ? 'text-white' : 'text-up-text-muted' }}" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M16 11V7a4 4 0 00-8 0v4M5 9h14l1 12H4L5 9z" />
                            </svg>
                        @elseif($item['icon'] === 'wrench')
                            <svg class="w-4 h-4 shrink-0 {{ $isActive ? 'text-white' : 'text-up-text-muted' }}" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M10.325 4.317c.426-1.756 2.924-1.756 3.35 0a1.724 1.724 0 002.573 1.066c1.543-.94 3.31.826 2.37 2.37a1.724 1.724 0 001.065 2.572c1.756.426 1.756 2.924 0 3.35a1.724 1.724 0 00-1.066 2.573c.94 1.543-.826 3.31-2.37 2.37a1.724 1.724 0 00-2.572 1.065c-.426 1.756-2.924 1.756-3.35 0a1.724 1.724 0 00-2.573-1.066c-1.543.94-3.31-.826-2.37-2.37a1.724 1.724 0 00-1.065-2.572c-1.756-.426-1.756-2.924 0-3.35a1.724 1.724 0 001.066-2.573c-.94-1.543.826-3.31 2.37-2.37.996.608 2.296.07 2.572-1.065z" />
                                <path stroke-linecap="round" stroke-linejoin="round" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z" />
                            </svg>
                        @elseif($item['icon'] === 'bell')
                            <svg class="w-4 h-4 shrink-0 {{ $isActive ? 'text-white' : 'text-up-text-muted' }}" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M15 17h5l-1.405-1.405A2.032 2.032 0 0118 14.158V11a6.002 6.002 0 00-4-5.659V5a2 2 0 10-4 0v.341C7.67 6.165 6 8.388 6 11v3.159c0 .538-.214 1.055-.595 1.436L4 17h5m6 0v1a3 3 0 11-6 0v-1m6 0H9" />
                            </svg>
                        @elseif($item['icon'] === 'star')
                            <svg class="w-4 h-4 shrink-0 {{ $isActive ? 'text-white' : 'text-up-text-muted' }}" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M11.049 2.927c.3-.921 1.603-.921 1.902 0l1.519 4.674a1 1 0 00.95.69h4.915c.969 0 1.371 1.24.588 1.81l-3.976 2.888a1 1 0 00-.363 1.118l1.518 4.674c.3.922-.755 1.688-1.538 1.118l-3.976-2.888a1 1 0 00-1.176 0l-3.976 2.888c-.783.57-1.838-.197-1.538-1.118l1.518-4.674a1 1 0 00-.363-1.118l-3.976-2.888c-.784-.57-.38-1.81.588-1.81h4.914a1 1 0 00.951-.69l1.519-4.674z" />
                            </svg>
                        @elseif($item['icon'] === 'user')
                            <svg class="w-4 h-4 shrink-0 {{ $isActive ? 'text-white' : 'text-up-text-muted' }}" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M16 7a4 4 0 11-8 0 4 4 0 018 0zM12 14a7 7 0 00-7 7h14a7 7 0 00-7-7z" />
                            </svg>
                        @elseif($item['icon'] === 'wallet')
                            <svg class="w-4 h-4 shrink-0 {{ $isActive ? 'text-white' : 'text-up-text-muted' }}" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M3 10h18M7 15h1m4 0h1m-7 4h12a3 3 0 003-3V8a3 3 0 00-3-3H6a3 3 0 00-3 3v8a3 3 0 003 3z" />
                            </svg>
                        @elseif($item['icon'] === 'shield')
                            <svg class="w-4 h-4 shrink-0 {{ $isActive ? 'text-white' : 'text-up-text-muted' }}" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M9 12l2 2 4-4m5.618-4.016A11.955 11.955 0 0112 2.944a11.955 11.955 0 01-8.618 3.04A12.02 12.02 0 003 9c0 5.591 3.824 10.29 9 11.622 5.176-1.332 9-6.03 9-11.622 0-1.042-.133-2.052-.382-3.016z" />
                            </svg>
                        @endif

                        <span>{{ $item['label'] }}</span>

                        @if($kode === 'notifikasi' && $unreadNotifCount > 0)
                            <span class="shrink-0 px-1.5 py-0.5 rounded-full text-[11px] font-mono font-bold tabular-nums {{ $isActive ? 'bg-white text-up-primary' : 'bg-up-red text-white' }}">
                                {{ $unreadNotifCount }}
                            </span>
                        @endif
                    </a>
                @endforeach
            </nav>
        </div>

        @if($activeTab === 'orders')
            @include('modules.marketplace.livewire.partials.account.tab-orders')
        @elseif($activeTab === 'notifikasi')
            @include('modules.marketplace.livewire.partials.account.tab-notifikasi')
        @elseif($activeTab === 'servis')
            @include('modules.marketplace.livewire.partials.account.tab-servis')
        @elseif($activeTab === 'komisi' && $customer->is_reseller)
            @include('modules.marketplace.livewire.partials.account.tab-komisi')
        @elseif($activeTab === 'membership')
            @include('modules.marketplace.livewire.partials.account.tab-membership')
        @elseif($activeTab === 'sesi')
            @include('modules.marketplace.livewire.partials.account.tab-sesi')
        @elseif($activeTab === 'profil')
            @include('modules.marketplace.livewire.partials.account.tab-profil')
        @endif
    @endif

    <script nonce="{{ request()->attributes->get('csp_nonce') }}">
        document.addEventListener('livewire:initialized', () => {
            Livewire.on('tab-changed', (event) => {
                if (event.url && window.location.href !== event.url) {
                    window.history.pushState(null, '', event.url);
                }
            });

            window.addEventListener('popstate', () => {
                const parts = window.location.pathname.split('/');
                const last = parts[parts.length - 1];
                if (last && @this) {
                    @this.call('switchTab', last);
                }
            });
        });
    </script>
</div>
