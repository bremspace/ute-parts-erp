<div
    class="ui-v2 max-w-4xl mx-auto px-4 sm:px-6 py-4 sm:py-6 lg:py-10 pb-28 lg:pb-10"
    x-data="{
        cartPreview: null,
        cartPreviewNama: '',
        setCartPreview(data) {
            const d = Array.isArray(data) ? data[0] : data;
            this.cartPreview = (d && typeof d === 'object') ? (d.url || null) : (d || null);
            this.cartPreviewNama = (d && typeof d === 'object') ? (d.nama || '') : '';
        }
    }"
    @open-preview.window="setCartPreview($event.detail)"
    @keydown.escape.window="cartPreview = null; cartPreviewNama = ''"
>
    @if($orderSuccess)
        {{-- Order Success --}}
        <div class="max-w-lg mx-auto text-center py-10 space-y-6">
            <div class="w-16 h-16 mx-auto rounded-2xl bg-emerald-500/12 text-emerald-600 dark:text-emerald-400 border border-emerald-500/25 flex items-center justify-center">
                <svg class="w-8 h-8" fill="none" stroke="currentColor" stroke-width="2.25" viewBox="0 0 24 24" aria-hidden="true">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M5 13l4 4L19 7" />
                </svg>
            </div>

            <div class="space-y-1.5">
                <span class="text-xs font-bold uppercase tracking-wider text-emerald-600 dark:text-emerald-400">Pemesanan Selesai</span>
                <h1 class="font-display text-2xl sm:text-3xl font-bold text-up-text tracking-tight">Pesanan Telah Terdaftar</h1>
                <p class="text-xs sm:text-sm text-up-text-secondary">
                    Nomor referensi pesanan: <strong class="text-up-text font-mono">{{ $orderNo }}</strong>
                </p>
            </div>

            <div class="rounded-2xl p-5 sm:p-6 bg-up-bg-surface border border-up-border shadow-sm space-y-3">
                <div class="text-xs text-up-text-muted font-semibold uppercase tracking-wider">Total Tagihan</div>
                <div class="text-3xl sm:text-4xl font-bold text-up-primary tabular-nums">
                    Rp {{ number_format($orderTotal, 0, ',', '.') }}
                </div>
                <div class="p-3.5 rounded-xl bg-amber-500/10 border border-amber-500/25 text-xs text-left space-y-1">
                    <p class="font-bold text-amber-700 dark:text-amber-300 flex items-center gap-1.5">
                        <svg class="w-4 h-4 shrink-0" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                        <span>Menunggu Pembayaran</span>
                    </p>
                    <p class="text-[11px] leading-relaxed text-up-text-secondary">
                        Sistem kasir &amp; cabang telah menerima daftar suku cadang Anda.
                        Bayar online sekarang lewat menu <strong class="text-up-text">Akun Saya → Pesanan</strong>
                        (transfer bank, QRIS, atau e-wallet) agar pesanan segera disiapkan — atau selesaikan saat ambil barang.
                    </p>
                </div>
            </div>

            <div class="flex flex-wrap gap-2.5 justify-center pt-2">
                <a href="{{ route('customer.account') }}?tab=orders&bayar={{ $orderNo }}" class="min-h-[44px] px-5 py-2.5 rounded-xl bg-up-primary hover:bg-indigo-600 text-white font-bold text-xs transition-colors inline-flex items-center gap-1.5 active:scale-[0.98] shadow-sm">
                    <svg class="w-4 h-4 shrink-0" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M13 10V3L4 14h7v7l9-11h-7z"/></svg>
                    <span>Bayar Sekarang</span>
                </a>
                <a href="{{ route('customer.account') }}?tab=orders" class="min-h-[44px] px-5 py-2.5 rounded-xl bg-up-bg-surface hover:bg-up-bg-hover border border-up-border text-up-text font-bold text-xs transition-colors inline-flex items-center active:scale-[0.98]">
                    Lihat Status Pesanan
                </a>
                <a href="{{ url('/') }}" class="min-h-[44px] px-5 py-2.5 rounded-xl bg-up-bg-surface hover:bg-up-bg-hover border border-up-border text-up-text font-bold text-xs transition-colors inline-flex items-center active:scale-[0.98]">
                    Lanjut Belanja
                </a>
            </div>
        </div>
    @elseif($mode === 'checkout')
        {{-- Checkout Mode --}}
        <div class="space-y-4 sm:space-y-6">
            <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-2 pb-2 border-b border-up-border">
                <div>
                    <h1 class="font-display text-xl sm:text-2xl font-bold tracking-tight text-up-text">Penyelesaian Pesanan</h1>
                    <p class="text-xs text-up-text-secondary">Pastikan detail penerima dan cabang penjemputan telah sesuai.</p>
                </div>
                <a href="{{ route('cart') }}" class="text-xs font-semibold text-up-primary hover:underline inline-flex items-center gap-1 min-h-[36px]">
                    &larr; Kembali ke Keranjang
                </a>
            </div>

            @auth('customer')
                <div class="grid grid-cols-1 lg:grid-cols-12 gap-5 items-start">
                    {{-- Left Form Column --}}
                    <div class="lg:col-span-7 space-y-4">
                        {{-- Buyer Profile --}}
                        <div class="bg-up-bg-surface rounded-2xl border border-up-border p-4 sm:p-5 shadow-sm space-y-1.5">
                            <div class="flex items-center justify-between gap-2">
                                <span class="text-[11px] font-bold uppercase tracking-wider text-up-text-muted">Profil Pelanggan</span>
                                <span class="text-[11px] font-bold bg-emerald-500/12 text-emerald-700 dark:text-emerald-400 px-2.5 py-0.5 rounded-full">TERVERIFIKASI</span>
                            </div>
                            <h2 class="text-base font-bold text-up-text">{{ $pelanggan->nama }}</h2>
                            <p class="text-xs text-up-text-secondary font-mono">{{ $pelanggan->telepon }}</p>
                        </div>

                        {{-- Delivery / Pickup Selection --}}
                        <div class="bg-up-bg-surface rounded-2xl border border-up-border p-4 sm:p-5 shadow-sm space-y-4">
                            <span class="text-[11px] font-bold uppercase tracking-wider text-up-text-muted block">Pilihan Pengambilan</span>
                            <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                                <button
                                    type="button"
                                    wire:click="$set('metodeAmbil', 'ambil_ke_toko')"
                                    class="min-h-[68px] p-3.5 rounded-2xl border-2 text-left transition-colors cursor-pointer active:scale-[0.98] {{ $metodeAmbil === 'ambil_ke_toko' ? 'border-up-primary bg-up-primary/8' : 'border-up-border hover:border-up-primary/40' }}"
                                >
                                    <div class="flex items-center gap-2 font-bold text-up-text text-xs sm:text-sm">
                                        <svg class="w-5 h-5 text-up-primary shrink-0" fill="none" stroke="currentColor" stroke-width="1.75" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M19 21V5a2 2 0 00-2-2H7a2 2 0 00-2 2v16m14 0h2m-2 0h-5m-9 0H3m2 0h5M9 7h1m-1 4h1m4-4h1m-1 4h1m-5 10v-5a1 1 0 011-1h2a1 1 0 011 1v5m-4 0h4"/></svg>
                                        <span>Ambil di Toko</span>
                                    </div>
                                    <div class="text-[11px] text-up-text-muted mt-1">Bebas biaya ongkir</div>
                                </button>
                                <button
                                    type="button"
                                    wire:click="$set('metodeAmbil', 'pengiriman')"
                                    class="min-h-[68px] p-3.5 rounded-2xl border-2 text-left transition-colors cursor-pointer active:scale-[0.98] {{ $metodeAmbil === 'pengiriman' ? 'border-up-primary bg-up-primary/8' : 'border-up-border hover:border-up-primary/40' }}"
                                >
                                    <div class="flex items-center gap-2 font-bold text-up-text text-xs sm:text-sm">
                                        <svg class="w-5 h-5 text-up-primary shrink-0" fill="none" stroke="currentColor" stroke-width="1.75" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M13 16V6a1 1 0 00-1-1H4a1 1 0 00-1 1v10a1 1 0 001 1h1m8-1a1 1 0 01-1 1H9m4-1V8a1 1 0 011-1h2.586a1 1 0 01.707.293l3.414 3.414a1 1 0 01.293.707V16a1 1 0 01-1 1h-1m-6-1a1 1 0 001 1h1M5 17a2 2 0 104 0m-4 0a2 2 0 114 0m6 0a2 2 0 104 0m-4 0a2 2 0 114 0"/></svg>
                                        <span>Kirim Ekspedisi</span>
                                    </div>
                                    <div class="text-[11px] text-up-text-muted mt-1">Integrasi kurir Biteship</div>
                                </button>
                                <button type="button" wire:click="$set('metodeAmbil', 'sameday')"
                                        class="flex-1 p-3.5 sm:p-4 rounded-2xl border-2 text-left transition-[border-color,background-color,transform] duration-140 cursor-pointer active:scale-[0.98] {{ $metodeAmbil === 'sameday' ? 'border-up-mint bg-up-mint/10' : 'border-ink-200/80 dark:border-white/10 hover:border-ink-400' }}">
                                    <div class="text-lg">?</div>
                                    <div class="font-bold text-ink-900 dark:text-white text-xs sm:text-sm mt-1">Sameday</div>
                                    <div class="text-[11px] text-ink-400 mt-0.5">Gojek / Grab via Biteship</div>
                                </button>
                            </div>

@if(in_array($metodeAmbil, ['pengiriman', 'sameday'], true))
                                <div class="p-4 rounded-2xl bg-up-primary/[0.06] border border-up-primary/20 space-y-3">
                                    <div class="text-xs font-bold text-up-primary uppercase tracking-wider flex items-center gap-1.5">
                                        <svg class="w-4 h-4 shrink-0" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M17.657 16.657L13.414 20.9a1.998 1.998 0 01-2.827 0l-4.244-4.243a8 8 0 1111.314 0z"/><path stroke-linecap="round" stroke-linejoin="round" d="M15 11a3 3 0 11-6 0 3 3 0 016 0z"/></svg>
                                        <span>Tujuan Pengiriman</span>
                                    </div>
                                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                                        <div>
                                            <label class="block text-[11px] font-bold text-up-text-secondary mb-1">Nama Penerima</label>
                                            <input type="text" wire:model="namaPenerima" placeholder="Nama lengkap penerima" class="ui-input-native w-full px-3 py-2 rounded-xl bg-up-bg-input border border-up-border text-base sm:text-xs font-semibold text-up-text min-h-[44px] focus:outline-none focus:border-up-primary" />
                                            @error('namaPenerima') <span class="text-[11px] text-rose-600 dark:text-rose-400 font-semibold mt-1 block">{{ $message }}</span> @enderror
                                        </div>
                                        <div>
                                            <label class="block text-[11px] font-bold text-up-text-secondary mb-1">Nomor WhatsApp / HP</label>
                                            <input type="text" wire:model="teleponPenerima" placeholder="08xxxxxxxxxx" class="ui-input-native w-full px-3 py-2 rounded-xl bg-up-bg-input border border-up-border text-base sm:text-xs font-semibold text-up-text min-h-[44px] font-mono focus:outline-none focus:border-up-primary" />
                                            @error('teleponPenerima') <span class="text-[11px] text-rose-600 dark:text-rose-400 font-semibold mt-1 block">{{ $message }}</span> @enderror
                                        </div>
                                    </div>
                                    <div>
                                        <label class="block text-[11px] font-bold text-up-text-secondary mb-1">Alamat Lengkap <span class="text-rose-600 dark:text-rose-400">*</span></label>
                                        <textarea wire:model="alamatPengiriman" rows="2" placeholder="Jalan, nomor rumah, RT/RW, kelurahan, kecamatan, kota, kode pos" class="ui-input-native w-full px-3 py-2 rounded-xl bg-up-bg-input border border-up-border text-base sm:text-xs text-up-text focus:outline-none focus:border-up-primary"></textarea>
                                        @error('alamatPengiriman') <span class="text-[11px] text-rose-600 dark:text-rose-400 font-semibold mt-1 block">{{ $message }}</span> @enderror
                                    </div>
                                    @if(in_array($metodeAmbil, ['pengiriman', 'sameday'], true))
                                        <div>
                                            <label class="block text-[11px] font-bold text-ink-600 dark:text-ink-400 mb-1">Kode Pos Tujuan <span class="text-up-red">*</span></label>
                                            <div class="flex gap-2">
                                                <input type="text" wire:model="kodePosTujuan" inputmode="numeric" maxlength="5" placeholder="12345"
                                                       class="flex-1 min-w-0 px-3 py-2 rounded-xl bg-white dark:bg-ink-950 border border-ink-200 dark:border-white/10 text-base sm:text-xs font-mono text-ink-900 dark:text-white outline-none focus:border-up-primary" />
                                                <button type="button"
                                                        wire:click="{{ $metodeAmbil === 'sameday' ? 'cariSameday' : 'cariReguler' }}"
                                                        wire:loading.attr="disabled"
                                                        class="px-3 py-2 rounded-xl bg-up-primary text-white text-[11px] font-bold cursor-pointer disabled:opacity-50 min-h-[38px]">
                                                    Cek Tarif
                                                </button>
                                            </div>
                                            @error('kodePosTujuan') <span class="text-[10px] text-up-red font-semibold mt-1 block">{{ $message }}</span> @enderror
                                        </div>
                                        @if($metodeAmbil === 'sameday' && $samedayDicari)
                                            <div class="space-y-1.5">
                                                @forelse($samedayRates as $rate)
                                                    <label class="flex items-center gap-2 p-2 rounded-xl border border-ink-200 dark:border-white/10 cursor-pointer">
                                                        <input type="radio" name="sameday" wire:model="samedayPilihan" value="{{ $rate['kunci'] }}" class="accent-up-primary" />
                                                        <span class="flex-1 min-w-0 text-[11px] font-semibold text-ink-800 dark:text-ink-200 truncate">{{ $rate['kurir'] }} · {{ $rate['layanan'] }}</span>
                                                        <span class="text-[11px] font-bold text-up-primary tabular-nums">Rp {{ number_format($rate['harga'], 0, ',', '.') }}</span>
                                                    </label>
                                                @empty
                                                    <p class="text-[11px] text-ink-400">Tidak ada layanan sameday untuk kode pos ini.</p>
                                                @endforelse
                                            </div>
                                            @error('samedayPilihan') <span class="text-[10px] text-up-red font-semibold mt-1 block">{{ $message }}</span> @enderror
                                        @endif

                                        @if($metodeAmbil === 'pengiriman' && $regulerDicari)
                                            <div class="space-y-1.5">
                                                @forelse($regulerRates as $rate)
                                                    <label class="flex items-center gap-2 p-2 rounded-xl border border-ink-200 dark:border-white/10 cursor-pointer">
                                                        <input type="radio" name="reguler" wire:model="regulerPilihan" value="{{ $rate['kunci'] }}" class="accent-up-primary" />
                                                        <span class="flex-1 min-w-0 text-[11px] font-semibold text-ink-800 dark:text-ink-200 truncate">{{ $rate['kurir'] }} - {{ $rate['layanan'] }}</span>
                                                        <span class="text-[11px] font-bold text-up-primary tabular-nums">Rp {{ number_format($rate['harga'], 0, ',', '.') }}</span>
                                                    </label>
                                                @empty
                                                    <p class="text-[11px] text-ink-400">Tidak ada layanan kurir untuk kode pos ini.</p>
                                                @endforelse
                                            </div>
                                            @error('regulerPilihan') <span class="text-[10px] text-up-red font-semibold mt-1 block">{{ $message }}</span> @enderror
                                        @endif
                                    @endif
                                    @include('partials.location-picker', [
                                        'lat' => $latitude,
                                        'lng' => $longitude,
                                        'wireModelLat' => 'latitude',
                                        'wireModelLng' => 'longitude',
                                        'height' => 'h-44',
                                    ])
                                    @error('latitude') <span class="text-[11px] text-rose-600 dark:text-rose-400 font-semibold mt-1 block">{{ $message }}</span> @enderror
                                </div>
                            @endif

                            {{-- Branch Selector --}}
                            <div class="space-y-1.5 pt-1">
                                <label for="checkoutCabangSelect" class="block text-xs font-bold text-up-text-secondary uppercase tracking-wider">Pilih Lokasi Cabang</label>
                                <select id="checkoutCabangSelect" wire:model.live="selectedCabangId" class="ui-input-native w-full px-4 py-2.5 rounded-xl bg-up-bg-input border border-up-border text-base sm:text-sm font-semibold text-up-text min-h-[44px] focus:outline-none focus:border-up-primary cursor-pointer">
                                    @foreach($cabangs as $c)
                                        <option value="{{ $c->id }}">{{ $c->nama }} ({{ $c->kota ?? $c->alamat }})</option>
                                    @endforeach
                                </select>
                            </div>

                            {{-- Note Textarea --}}
                            <div class="space-y-1.5 pt-1">
                                <label for="checkoutCatatan" class="block text-xs font-bold text-up-text-secondary uppercase tracking-wider">Catatan Tambahan (Opsional)</label>
                                <textarea id="checkoutCatatan" wire:model="catatan" rows="2" placeholder="Contoh: Saya ambil siang ini sekitar jam 2..." class="ui-input-native w-full px-4 py-2.5 rounded-xl bg-up-bg-input border border-up-border text-base sm:text-sm text-up-text placeholder:text-up-text-muted focus:outline-none focus:border-up-primary"></textarea>
                            </div>
                        </div>
                    </div>

                    {{-- Order Summary Column --}}
                    <div class="lg:col-span-5 space-y-4 lg:sticky lg:top-24">
                        <div class="bg-up-bg-surface rounded-2xl border border-up-border p-4 sm:p-5 shadow-sm space-y-4">
                            <span class="text-[11px] font-bold uppercase tracking-wider text-up-text-muted block">Rincian Belanja</span>
                            <div class="space-y-3 max-h-72 overflow-y-auto pr-1">
                                @foreach($cart as $itemKey => $item)
                                    @php $tampil = $hargaTampilan[$itemKey] ?? []; @endphp
                                    <div class="flex items-center justify-between gap-3 py-2 border-b border-up-border-subtle last:border-0">
                                        @include('modules.marketplace.livewire.partials.product-image-preview', [
                                            'url' => $item['gambar_preview'] ?? $item['gambar'] ?? null,
                                            'nama' => $item['name'],
                                            'class' => 'w-11 h-11 sm:w-12 sm:h-12',
                                        ])
                                        <div class="min-w-0 flex-1 space-y-0.5">
                                            <p class="text-xs font-bold text-up-text truncate">{{ $item['name'] }}</p>
                                            @if(!empty($item['catatan']))
                                                <p class="text-[11px] font-semibold text-up-primary truncate">{{ $item['catatan'] }}</p>
                                            @endif
                                            <div class="flex items-center gap-1.5 flex-wrap text-[11px]">
                                                <span class="text-up-text-secondary font-medium tabular-nums">
                                                    {{ (int) ($tampil['qty_pcs'] ?? $item['qty']) }} pcs ×
                                                    @if(($tampil['potongan_per_pcs'] ?? 0) > 0)
                                                        <span class="line-through text-up-text-muted">Rp {{ number_format((float) ($tampil['asli_per_pcs'] ?? 0), 0, ',', '.') }}</span>
                                                        <span class="text-emerald-600 dark:text-emerald-400 font-bold">Rp {{ number_format((float) $tampil['akhir_per_pcs'], 0, ',', '.') }}/PCS</span>
                                                    @else
                                                        <span>Rp {{ number_format((float) ($tampil['akhir_per_pcs'] ?? ($tampil['asli_per_pcs'] ?? $item['harga'])), 0, ',', '.') }}/PCS</span>
                                                    @endif
                                                </span>
                                                @if(!empty($item['breakdown']))
                                                    <span class="px-1.5 py-0.5 rounded bg-emerald-500/12 text-emerald-700 dark:text-emerald-400 text-[11px] font-bold" title="Box penuh pakai harga box, sisa pcs pakai harga retail">
                                                        {{ $item['breakdown'] }}
                                                    </span>
                                                @endif
                                                @if(($tampil['potongan_total'] ?? 0) > 0)
                                                    <span class="px-1.5 py-0.5 rounded bg-emerald-500/12 text-emerald-700 dark:text-emerald-400 text-[11px] font-bold">
                                                        {{ $tampil['label'] }} -Rp {{ number_format((float) $tampil['potongan_total'], 0, ',', '.') }}
                                                    </span>
                                                @endif
                                            </div>
                                        </div>
                                        <div class="text-right shrink-0">
                                            @if(($tampil['potongan_total'] ?? 0) > 0)
                                                <div class="text-[11px] text-up-text-muted line-through tabular-nums">
                                                    Rp {{ number_format((float) $tampil['asli_total'], 0, ',', '.') }}
                                                </div>
                                            @endif
                                            <div class="text-xs font-bold text-up-text tabular-nums">
                                                Rp {{ number_format((float) ($tampil['akhir_total'] ?? ($item['harga'] * $item['qty'])), 0, ',', '.') }}
                                            </div>
                                        </div>
                                    </div>
                                @endforeach
                            </div>

                            <div class="pt-3.5 border-t border-up-border space-y-2 text-xs">
                                @if(($diskonTier ?? 0) > 0)
                                    <div class="flex justify-between items-center text-up-text-secondary">
                                        <span>Subtotal Retail</span>
                                        <span class="tabular-nums line-through">Rp {{ number_format($subtotalRetail, 0, ',', '.') }}</span>
                                    </div>
                                    @if(($potonganKemasan ?? 0) > 0)
                                        <div class="flex justify-between items-center text-emerald-600 dark:text-emerald-400 font-semibold">
                                            <span>Diskon Kemasan</span>
                                            <span class="tabular-nums">- Rp {{ number_format($potonganKemasan, 0, ',', '.') }}</span>
                                        </div>
                                    @endif
                                    @if(($potonganMember ?? 0) > 0)
                                        <div class="flex justify-between items-center text-emerald-600 dark:text-emerald-400 font-semibold">
                                            <span>Diskon Member ({{ $pelanggan->tierMembership?->nama ?? ($pelanggan->tipe_konsumen === 'reseller' ? 'Reseller' : 'Member') }})</span>
                                            <span class="tabular-nums">- Rp {{ number_format($potonganMember, 0, ',', '.') }}</span>
                                        </div>
                                    @endif
                                    <div class="flex justify-between items-center text-up-text font-bold pt-1 border-t border-up-border-subtle">
                                        <span>Subtotal Bersih</span>
                                        <span class="tabular-nums">Rp {{ number_format($subtotal, 0, ',', '.') }}</span>
                                    </div>
                                @else
                                    <div class="flex justify-between items-center text-up-text-secondary">
                                        <span>Subtotal</span>
                                        <span class="font-bold tabular-nums text-up-text">Rp {{ number_format($subtotal, 0, ',', '.') }}</span>
                                    </div>
                                @endif

                                @if(($diskonPartai ?? 0) > 0)
                                    <div class="flex justify-between items-center text-amber-700 dark:text-amber-300 font-semibold">
                                        <span>{{ $partaiInfo['alasan'] ?? 'Diskon Pembelian Partai' }}</span>
                                        <span class="tabular-nums">- Rp {{ number_format($diskonPartai, 0, ',', '.') }}</span>
                                    </div>
                                @endif

                                {{-- Input Kode Voucher Promo --}}
                                <div class="py-2 border-y border-up-border-subtle space-y-1.5">
                                    <div class="flex gap-1.5">
                                        <input
                                            type="text"
                                            wire:model="voucherInput"
                                            wire:keydown.enter.prevent="terapkanVoucher"
                                            placeholder="Punya kode voucher?"
                                            class="ui-input-native flex-1 px-3 py-1.5 rounded-xl bg-up-bg-input border border-up-border font-mono uppercase text-xs min-h-[38px]"
                                        />
                                        @if(($voucherKodeAktif ?? '') !== '')
                                            <button type="button" wire:click="hapusVoucher" class="px-3 rounded-xl bg-up-red/15 text-up-red font-bold text-xs min-h-[38px] cursor-pointer">Hapus</button>
                                        @else
                                            <button type="button" wire:click="terapkanVoucher" class="px-3 rounded-xl bg-up-primary text-white font-bold text-xs min-h-[38px] cursor-pointer">Pakai</button>
                                        @endif
                                    </div>
                                    @if(($diskonVoucher ?? 0) > 0)
                                        <div class="flex justify-between items-center text-indigo-600 dark:text-indigo-400 font-semibold">
                                            <span>Voucher ({{ $voucherKodeAktif }})</span>
                                            <span class="tabular-nums">- Rp {{ number_format($diskonVoucher, 0, ',', '.') }}</span>
                                        </div>
                                    @endif
                                </div>

                                @if(($diskonPartai ?? 0) > 0 || ($diskonVoucher ?? 0) > 0)
                                    <div class="flex justify-between items-center text-up-text font-bold pt-1">
                                        <span>DPP (Dasar Pengenaan Pajak)</span>
                                        <span class="tabular-nums">Rp {{ number_format(max(0, $subtotal - ($diskonPartai ?? 0) - ($diskonVoucher ?? 0)), 0, ',', '.') }}</span>
                                    </div>
                                @endif

                                @if(!empty($pajakPreview['enabled']) && $pajakPreview['ppn_nominal'] > 0)
                                    <div class="flex justify-between items-center text-up-text-secondary">
                                        <span>PPN ({{ $pajakPreview['ppn_percent'] }}%)</span>
                                        <span class="font-semibold tabular-nums">+ Rp {{ number_format($pajakPreview['ppn_nominal'], 0, ',', '.') }}</span>
                                    </div>
                                @endif

                                <div class="flex justify-between items-center pt-3 border-t border-up-border">
                                    <span class="font-bold text-up-text text-sm">Total Akhir</span>
                                    <span class="text-xl font-bold text-up-primary tabular-nums">
                                        Rp {{ number_format($pajakPreview['total_akhir'] ?? $subtotal, 0, ',', '.') }}
                                    </span>
                                </div>
                            </div>

                            @if(($potonganKemasan ?? 0) > 0)
                                <div class="p-2.5 rounded-xl bg-emerald-500/10 border border-emerald-500/25 text-center text-xs font-semibold text-emerald-700 dark:text-emerald-400">
                                    Hemat Rp {{ number_format($potonganKemasan, 0, ',', '.') }} dari potongan kemasan / per box.
                                </div>
                            @endif
                            @if(($potonganMember ?? 0) > 0)
                                <div class="p-2.5 rounded-xl bg-emerald-500/10 border border-emerald-500/25 text-center text-xs font-semibold text-emerald-700 dark:text-emerald-400">
                                    Hemat Rp {{ number_format($potonganMember, 0, ',', '.') }} dari potongan member.
                                </div>
                            @endif
                            @if(($potensiKomisi ?? 0) > 0)
                                <div class="p-2.5 rounded-xl bg-amber-500/10 border border-amber-500/25 text-center text-xs font-semibold text-amber-700 dark:text-amber-300">
                                    Akumulasi komisi mitra +Rp {{ number_format($potensiKomisi, 0, ',', '.') }} tersimpan setelah pesanan terverifikasi.
                                </div>
                            @endif
                            @if(($diskonPartai ?? 0) > 0)
                                <div class="p-2.5 rounded-xl bg-amber-500/10 border border-amber-500/25 text-center text-xs font-semibold text-amber-700 dark:text-amber-300">
                                    Potongan Pembelian Partai hemat Rp {{ number_format($diskonPartai, 0, ',', '.') }} diterapkan.
                                </div>
                            @endif

                            <button
                                type="button"
                                wire:click="placeOrder"
                                wire:loading.attr="disabled"
                                class="w-full py-3.5 px-5 rounded-2xl bg-up-primary hover:bg-indigo-600 text-white font-bold text-sm shadow-sm transition-colors cursor-pointer active:scale-[0.98] min-h-[48px] flex items-center justify-center gap-2 disabled:opacity-60"
                            >
                                <span>Konfirmasi &amp; Buat Pesanan</span>
                                <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M14 5l7 7m0 0l-7 7m7-7H3" />
                                </svg>
                            </button>
                        </div>
                    </div>
                </div>
            @else
                <div class="py-12">
                    <x-ui.empty-state
                        icon="lock"
                        title="Masuk untuk Menyelesaikan Pesanan"
                        description="Dibutuhkan nomor telepon aktif untuk verifikasi ketersediaan suku cadang dan update status garansi."
                    >
                        <div class="flex flex-wrap gap-3 justify-center">
                            <a href="{{ route('customer.login') }}" class="min-h-[44px] px-6 py-2.5 rounded-xl bg-up-primary hover:bg-indigo-600 text-white font-bold text-xs transition-colors flex items-center active:scale-[0.98]">
                                Masuk Akun
                            </a>
                            <a href="{{ route('customer.register') }}" class="min-h-[44px] px-6 py-2.5 rounded-xl bg-up-bg-muted hover:bg-up-bg-hover border border-up-border text-up-text font-bold text-xs transition-colors flex items-center active:scale-[0.98]">
                                Daftar Pelanggan Baru
                            </a>
                        </div>
                    </x-ui.empty-state>
                </div>
            @endauth
        </div>
    @else
        {{-- Cart Mode --}}
        <div class="space-y-5">
            <div class="pb-2 border-b border-up-border">
                <h1 class="font-display text-xl sm:text-2xl lg:text-3xl font-bold tracking-tight text-up-text">Keranjang Belanja</h1>
                <p class="text-xs text-up-text-secondary">Periksa suku cadang sebelum melanjutkan ke proses pengambilan.</p>
            </div>

            @if(count($cart) === 0)
                <div class="py-10 bg-up-bg-surface rounded-2xl border border-up-border p-6 sm:p-8 shadow-sm">
                    <x-ui.empty-state
                        icon="inbox"
                        title="Keranjang Anda Masih Kosong"
                        description="Cari layar LCD, baterai pengganti, atau pesan jasa servis teknisi profesional."
                    >
                        <span class="text-[11px] text-up-text-muted">Gunakan pencarian di bawah untuk menambah produk.</span>
                    </x-ui.empty-state>

                    @if($mode === 'cart')
                        @include('modules.marketplace.livewire.partials.cart-quick-search')
                    @endif

                    @include('modules.marketplace.livewire.partials.cart-quick-products')
                </div>
            @else
                <div class="bg-up-bg-surface rounded-2xl border border-up-border p-3.5 sm:p-6 shadow-sm space-y-3">
                    <div class="divide-y divide-up-border-subtle">
                        @foreach($cart as $itemKey => $item)
                            @php $tampil = $hargaTampilan[$itemKey] ?? []; @endphp
                            <div class="py-3 first:pt-0 last:pb-0 min-w-0 w-full lg:flex lg:items-center lg:justify-between lg:gap-4">
                                <div class="flex items-start gap-3 lg:flex-1 lg:items-center">
                                    @include('modules.marketplace.livewire.partials.product-image-preview', [
                                        'url' => $item['gambar_preview'] ?? $item['gambar'] ?? null,
                                        'nama' => $item['name'],
                                        'class' => 'w-14 h-14',
                                    ])
                                    <div class="min-w-0 flex-1 space-y-1">
                                        <h2 class="text-xs sm:text-sm font-bold leading-snug break-words text-up-text">{{ $item['name'] }}</h2>
                                        <div class="flex items-center gap-1.5 flex-wrap text-[11px]">
                                            @if(!empty($item['sku']))
                                                <span class="font-mono text-up-text-muted">{{ $item['sku'] }}</span>
                                            @endif
                                            <span class="font-bold px-1.5 py-0.5 rounded bg-up-bg-muted text-up-text-secondary">PCS</span>
                                            @if(!empty($item['kategori']))
                                                <span class="px-1.5 py-0.5 rounded bg-indigo-500/12 text-indigo-700 dark:text-indigo-300 font-semibold">{{ $item['kategori'] }}</span>
                                            @endif
                                            @if(!empty($item['kualitas']))
                                                <span class="px-1.5 py-0.5 rounded bg-amber-500/12 text-amber-700 dark:text-amber-300 font-semibold">{{ $item['kualitas'] }}</span>
                                            @endif
                                            @if(!empty($item['brand']))
                                                <span class="px-1.5 py-0.5 rounded bg-up-bg-muted text-up-text-secondary font-semibold">{{ $item['brand'] }}</span>
                                            @endif
                                            @if(!empty($item['kompatibel']))
                                                <span class="px-1.5 py-0.5 rounded bg-emerald-500/12 text-emerald-700 dark:text-emerald-400 font-semibold truncate max-w-full" title="{{ $item['kompatibel'] }}">{{ $item['kompatibel'] }}</span>
                                            @endif
                                            @if(!empty($item['breakdown']))
                                                <span class="px-1.5 py-0.5 rounded bg-emerald-500/12 text-emerald-700 dark:text-emerald-400 font-bold" title="Box penuh pakai harga box, sisa pcs pakai harga retail">
                                                    {{ $item['breakdown'] }}
                                                </span>
                                            @endif
                                            @if(($tampil['potongan_box'] ?? 0) > 0 && ! ($tampil['is_kemasan'] ?? false))
                                                <button
                                                    type="button"
                                                    wire:click="updateQty('{{ $itemKey }}', {{ (int) ($tampil['box_faktor'] ?? 10) }})"
                                                    wire:loading.attr="disabled"
                                                    wire:target="updateQty('{{ $itemKey }}', {{ (int) ($tampil['box_faktor'] ?? 10) }})"
                                                    class="px-2 py-0.5 rounded-lg bg-amber-500/12 text-amber-700 dark:text-amber-300 font-bold border border-amber-500/25 hover:bg-amber-500/20 transition-colors cursor-pointer disabled:opacity-50"
                                                    title="Klik untuk ubah ke 1 box"
                                                >
                                                    Beli 1 box ({{ (int) $tampil['box_faktor'] }} pcs) hemat Rp {{ number_format((float) $tampil['potongan_box'], 0, ',', '.') }}
                                                </button>
                                            @endif
                                            @if(($tampil['is_kemasan'] ?? false))
                                                <span class="text-emerald-600 dark:text-emerald-400 font-medium">&middot; Harga Kemasan</span>
                                            @elseif($item['alasan_harga'] !== 'Harga Retail Standar')
                                                <span class="text-emerald-600 dark:text-emerald-400 font-medium">&middot; {{ $item['alasan_harga'] }}</span>
                                            @endif
                                            @if(!empty($item['variant_name']))
                                                <span class="text-up-text-muted hidden lg:inline">&middot; {{ $item['variant_name'] }}</span>
                                            @endif
                                            @if(!empty($item['catatan']))
                                                <span class="inline-flex items-center gap-1 font-bold px-2 py-0.5 rounded-md bg-up-primary/12 text-up-primary border border-up-primary/25">
                                                    {{ $item['catatan'] }}
                                                </span>
                                            @endif
                                        </div>
                                    </div>
                                    <button
                                        type="button"
                                        wire:click.prevent="hapus('{{ $itemKey }}')"
                                        aria-label="Hapus {{ $item['name'] }} dari keranjang"
                                        class="min-w-[44px] min-h-[44px] rounded-xl bg-up-bg-muted text-up-text-muted hover:text-rose-600 hover:bg-rose-500/12 flex items-center justify-center transition-colors cursor-pointer shrink-0"
                                        title="Hapus dari keranjang"
                                    >
                                        <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12"/></svg>
                                    </button>
                                </div>

                                <div class="mt-3 lg:mt-0 flex items-center justify-between sm:justify-end gap-3 sm:gap-5 w-full lg:w-auto min-w-0">
                                    <div class="flex items-center gap-1 rounded-full bg-up-bg-muted p-1 border border-up-border shrink-0">
                                        <button
                                            type="button"
                                            wire:click="updateQty('{{ $itemKey }}', {{ max(1, (int) $item['qty'] - 1) }})"
                                            wire:target="updateQty('{{ $itemKey }}', {{ max(1, (int) $item['qty'] - 1) }})"
                                            wire:loading.attr="disabled"
                                            @if((int) $item['qty'] <= 1) disabled @endif
                                            aria-label="Kurangi jumlah"
                                            class="w-10 h-10 sm:w-9 sm:h-9 rounded-full bg-up-bg-surface border border-up-border-subtle shadow-sm hover:bg-up-bg-hover font-bold text-up-text transition-colors flex items-center justify-center cursor-pointer active:scale-95 text-base disabled:opacity-35 disabled:cursor-not-allowed"
                                        >
                                            <span wire:loading.remove wire:target="updateQty('{{ $itemKey }}', {{ max(1, (int) $item['qty'] - 1) }})">−</span>
                                            <svg wire:loading wire:target="updateQty('{{ $itemKey }}', {{ max(1, (int) $item['qty'] - 1) }})" class="w-3.5 h-3.5 animate-spin" fill="none" viewBox="0 0 24 24" aria-hidden="true">
                                                <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="3"></circle>
                                                <path class="opacity-90" fill="currentColor" d="M4 12a8 8 0 018-8v3a5 5 0 00-5 5H4z"></path>
                                            </svg>
                                        </button>
                                        <input
                                            type="number"
                                            min="1"
                                            max="{{ (int) ($item['stok_max'] ?? 9999) }}"
                                            value="{{ $item['qty'] }}"
                                            wire:change="updateQty('{{ $itemKey }}', $event.target.value)"
                                            class="w-11 sm:w-10 min-h-[38px] text-center font-bold text-base sm:text-xs text-up-text bg-transparent outline-none border-0 focus:ring-0 p-0 tabular-nums [appearance:textfield] [&::-webkit-outer-spin-button]:appearance-none [&::-webkit-inner-spin-button]:appearance-none"
                                            aria-label="Jumlah pesanan"
                                        />
                                        <button
                                            type="button"
                                            wire:click="updateQty('{{ $itemKey }}', {{ (int) $item['qty'] + 1 }})"
                                            wire:target="updateQty('{{ $itemKey }}', {{ (int) $item['qty'] + 1 }})"
                                            wire:loading.attr="disabled"
                                            aria-label="Tambah jumlah"
                                            class="w-10 h-10 sm:w-9 sm:h-9 rounded-full bg-up-bg-surface border border-up-border-subtle shadow-sm hover:bg-up-primary/12 hover:text-up-primary font-bold text-up-text transition-colors flex items-center justify-center cursor-pointer active:scale-95 text-base"
                                        >
                                            <span wire:loading.remove wire:target="updateQty('{{ $itemKey }}', {{ (int) $item['qty'] + 1 }})">+</span>
                                            <svg wire:loading wire:target="updateQty('{{ $itemKey }}', {{ (int) $item['qty'] + 1 }})" class="w-3.5 h-3.5 animate-spin" fill="none" viewBox="0 0 24 24" aria-hidden="true">
                                                <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="3"></circle>
                                                <path class="opacity-90" fill="currentColor" d="M4 12a8 8 0 018-8v3a5 5 0 00-5 5H4z"></path>
                                            </svg>
                                        </button>
                                    </div>

                                    <div class="text-right sm:w-36 min-w-0 space-y-0.5">
                                        <span class="block text-[11px] text-up-text-muted tabular-nums whitespace-nowrap">
                                            @
                                            @if(($tampil['potongan_per_pcs'] ?? 0) > 0)
                                                <span class="line-through">Rp {{ number_format((float) $tampil['asli_per_pcs'], 0, ',', '.') }}</span>
                                                <span class="text-emerald-600 dark:text-emerald-400 font-bold">Rp {{ number_format((float) $tampil['akhir_per_pcs'], 0, ',', '.') }}</span>
                                            @else
                                                Rp {{ number_format((float) ($tampil['akhir_per_pcs'] ?? $item['harga']), 0, ',', '.') }}
                                            @endif
                                            /PCS
                                        </span>
                                        <span class="text-sm font-bold text-up-text tabular-nums block whitespace-nowrap">
                                            Rp {{ number_format((float) ($tampil['akhir_total'] ?? ($item['harga'] * $item['qty'])), 0, ',', '.') }}
                                        </span>
                                        @if(($tampil['potongan_total'] ?? 0) > 0)
                                            <div class="flex items-center justify-end gap-1 text-[11px] flex-wrap">
                                                <span class="line-through text-up-text-muted tabular-nums">
                                                    Rp {{ number_format((float) $tampil['asli_total'], 0, ',', '.') }}
                                                </span>
                                                <span class="px-1.5 py-0.5 rounded bg-emerald-500/12 text-emerald-700 dark:text-emerald-400 font-bold">
                                                    {{ $tampil['label'] }} -Rp {{ number_format((float) $tampil['potongan_total'], 0, ',', '.') }}
                                                </span>
                                            </div>
                                        @endif
                                    </div>
                                </div>
                            </div>
                        @endforeach
                    </div>

                    @if($mode === 'cart')
                        @include('modules.marketplace.livewire.partials.cart-quick-search')
                        @include('modules.marketplace.livewire.partials.cart-quick-products')
                    @endif

                    <div class="pt-4 sm:pt-5 border-t border-up-border space-y-3">
                        <div class="flex items-baseline justify-between">
                            <div>
                                <div class="text-[11px] font-bold uppercase tracking-wider text-up-text-muted">Total belanja</div>
                                <div class="text-2xl font-bold text-up-primary tabular-nums">
                                    Rp {{ number_format(max(0, $subtotal - ($diskonPartai ?? 0)), 0, ',', '.') }}
                                </div>
                            </div>
                            <span class="text-xs text-up-text-secondary">{{ $jumlahItem }} suku cadang</span>
                        </div>

                        <details class="rounded-xl bg-up-bg-muted/60 border border-up-border-subtle overflow-hidden">
                            <summary class="min-h-[44px] px-3.5 py-2.5 text-xs font-bold text-up-text-secondary cursor-pointer select-none flex items-center justify-between">
                                <span>Detail harga</span>
                                <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M19 9l-7 7-7-7" /></svg>
                            </summary>
                            <div class="px-3.5 pb-3 pt-2 space-y-2 text-xs border-t border-up-border-subtle">
                                @if(($potonganKemasan ?? 0) > 0 || ($potonganMember ?? 0) > 0)
                                    <div class="flex justify-between gap-3 text-up-text-secondary">
                                        <span>Subtotal Retail</span>
                                        <span class="line-through tabular-nums">Rp {{ number_format($subtotalRetail, 0, ',', '.') }}</span>
                                    </div>
                                @endif
                                @if(($potonganKemasan ?? 0) > 0)
                                    <div class="flex justify-between gap-3 text-emerald-600 dark:text-emerald-400 font-semibold">
                                        <span>Diskon Kemasan</span>
                                        <span class="tabular-nums">- Rp {{ number_format($potonganKemasan, 0, ',', '.') }}</span>
                                    </div>
                                @endif
                                @if(($potonganMember ?? 0) > 0)
                                    <div class="flex justify-between gap-3 text-emerald-600 dark:text-emerald-400 font-semibold">
                                        <span>Diskon Member</span>
                                        <span class="tabular-nums">- Rp {{ number_format($potonganMember, 0, ',', '.') }}</span>
                                    </div>
                                @endif
                                @if(($diskonPartai ?? 0) > 0)
                                    <div class="flex justify-between gap-3 text-up-text-secondary">
                                        <span>Subtotal</span>
                                        <span class="tabular-nums">Rp {{ number_format($subtotal, 0, ',', '.') }}</span>
                                    </div>
                                    <div class="flex justify-between gap-3 text-amber-700 dark:text-amber-300 font-semibold">
                                        <span>Potongan Partai ({{ $partaiInfo['persen'] ?? 0 }}%)</span>
                                        <span class="tabular-nums">- Rp {{ number_format($diskonPartai, 0, ',', '.') }}</span>
                                    </div>
                                @endif
                                @if(($potensiKomisi ?? 0) > 0)
                                    <div class="flex justify-between gap-3 text-amber-600 dark:text-amber-400 font-semibold">
                                        <span>Komisi Mitra</span>
                                        <span class="tabular-nums">+ Rp {{ number_format($potensiKomisi, 0, ',', '.') }}</span>
                                    </div>
                                @endif
                                <div class="flex justify-between gap-3 text-up-text font-bold pt-2 border-t border-up-border-subtle">
                                    <span>Total</span>
                                    <span class="tabular-nums">Rp {{ number_format(max(0, $subtotal - ($diskonPartai ?? 0)), 0, ',', '.') }}</span>
                                </div>
                            </div>
                        </details>
                    </div>
                </div>

                {{-- Sticky Checkout Action Bar (Solid high contrast) --}}
                <div class="fixed inset-x-0 bottom-[calc(env(safe-area-inset-bottom,0px)+0.75rem)] z-40 pointer-events-none">
                    <div class="max-w-4xl mx-auto px-4 sm:px-6">
                        <button
                            type="button"
                            wire:click="lanjutCheckout"
                            wire:loading.attr="disabled"
                            class="pointer-events-auto w-full min-h-[54px] rounded-2xl bg-up-primary hover:bg-indigo-600 text-white px-5 py-3 flex items-center justify-between gap-3 shadow-xl active:scale-[0.99] transition-colors cursor-pointer disabled:opacity-60"
                        >
                            <span class="text-left min-w-0">
                                <span class="block text-[11px] uppercase tracking-wider text-white/80 font-semibold">Total belanja</span>
                                <span class="block text-base font-bold tabular-nums truncate">Rp {{ number_format(max(0, $subtotal - ($diskonPartai ?? 0) - ($diskonVoucher ?? 0)), 0, ',', '.') }}</span>
                            </span>
                            <span class="shrink-0 inline-flex items-center gap-1.5 text-xs sm:text-sm font-bold">
                                <span>Lanjut Checkout</span>
                                <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M14 5l7 7m0 0l-7 7m7-7H3" /></svg>
                            </span>
                        </button>
                    </div>
                </div>
            @endif
        </div>
    @endif

    {{-- Image Preview Lightbox (Opaque overlay, 44px SVG close) --}}
    <div
        x-show="cartPreview"
        x-cloak
        role="dialog"
        aria-modal="true"
        aria-label="Preview gambar produk"
        class="fixed inset-0 z-[9998] bg-slate-950/75 flex items-center justify-center p-4 cursor-pointer"
        @click="cartPreview = null; cartPreviewNama = ''"
    >
        <div class="relative max-w-lg w-full max-h-[85dvh] rounded-2xl bg-up-bg-surface border border-up-border p-3 shadow-2xl cursor-default" @click.stop>
            <button
                type="button"
                @click="cartPreview = null; cartPreviewNama = ''"
                aria-label="Tutup preview"
                class="absolute -top-3 -right-3 z-10 w-11 h-11 min-w-[44px] min-h-[44px] rounded-full bg-up-bg-surface text-up-text border border-up-border shadow-xl flex items-center justify-center hover:text-rose-600 cursor-pointer transition-colors"
            >
                <svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12"/></svg>
            </button>
            <template x-if="cartPreview">
                <img :src="cartPreview" :alt="cartPreviewNama || 'Preview produk'" class="w-full h-full max-h-[72dvh] object-contain rounded-xl bg-up-bg-muted">
            </template>
            <p x-show="cartPreviewNama" x-text="cartPreviewNama" class="text-center text-xs font-bold text-up-text-secondary pt-2.5 break-words"></p>
        </div>
    </div>
</div>
