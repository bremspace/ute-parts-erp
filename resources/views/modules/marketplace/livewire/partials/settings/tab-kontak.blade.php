<div class="grid grid-cols-1 lg:grid-cols-12 gap-6">
    <div class="lg:col-span-8 space-y-6">
        {{-- Kontak WhatsApp --}}
        <x-ui.card class="p-5 sm:p-6 space-y-4">
            <label class="flex items-center justify-between gap-3 pb-3 border-b border-up-border cursor-pointer min-h-[44px]">
                <div>
                    <h2 class="text-sm font-semibold text-up-text">Floating Button WhatsApp CS</h2>
                    <p class="text-xs text-up-text-secondary">Tombol pintas chat di pojok kanan bawah web konsumen.</p>
                </div>
                <input type="checkbox" wire:model.live="contactForm.wa_floating_active" class="rounded border-up-border text-up-primary focus:ring-0 shrink-0">
            </label>

            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                <div>
                    <label class="block text-xs font-semibold text-up-text-secondary uppercase tracking-wider mb-1.5">Nomor WhatsApp Toko</label>
                    <input
                        type="text"
                        wire:model.live.debounce.300ms="contactForm.wa_number"
                        placeholder="6281299505350"
                        class="w-full px-3.5 py-2.5 min-h-[44px] rounded-xl bg-up-bg-muted border border-up-border text-up-text text-base sm:text-xs placeholder:text-up-text-muted focus:outline-none focus:border-up-primary font-mono"
                    >
                    <span class="text-[11px] text-up-text-muted">Awali kode negara 62 tanpa spasi atau strip.</span>
                </div>

                <div>
                    <label class="block text-xs font-semibold text-up-text-secondary uppercase tracking-wider mb-1.5">Jam Operasional</label>
                    <input
                        type="text"
                        wire:model.live.debounce.300ms="contactForm.operating_hours"
                        placeholder="Senin - Sabtu: 08:30 - 20:30 WIB"
                        class="w-full px-3.5 py-2.5 min-h-[44px] rounded-xl bg-up-bg-muted border border-up-border text-up-text text-base sm:text-xs placeholder:text-up-text-muted focus:outline-none focus:border-up-primary"
                    >
                </div>
            </div>

            <div>
                <label class="block text-xs font-semibold text-up-text-secondary uppercase tracking-wider mb-1.5">Template Pesan WhatsApp</label>
                <textarea
                    wire:model.live.debounce.300ms="contactForm.wa_default_msg"
                    rows="2"
                    class="w-full px-3.5 py-2.5 rounded-xl bg-up-bg-muted border border-up-border text-up-text text-base sm:text-xs placeholder:text-up-text-muted focus:outline-none focus:border-up-primary"
                ></textarea>
                <p class="text-[11px] text-up-text-muted">Rujukan URL halaman asal otomatis ditambahkan ke pesan saat dikirim.</p>
            </div>
        </x-ui.card>

        {{-- Tautan Media Sosial --}}
        <x-ui.card class="p-5 sm:p-6 space-y-4">
            <h2 class="text-sm font-semibold text-up-text">Akun Media Sosial &amp; Marketplace Resmi</h2>
            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                <div>
                    <label class="block text-xs font-semibold text-up-text-secondary uppercase tracking-wider mb-1.5">Instagram URL</label>
                    <input
                        type="text"
                        wire:model.live.debounce.300ms="contactForm.social_links.instagram"
                        placeholder="https://instagram.com/bremspace"
                        class="w-full px-3.5 py-2.5 min-h-[44px] rounded-xl bg-up-bg-muted border border-up-border text-up-text text-base sm:text-xs focus:outline-none focus:border-up-primary"
                    >
                </div>
                <div>
                    <label class="block text-xs font-semibold text-up-text-secondary uppercase tracking-wider mb-1.5">TikTok URL</label>
                    <input
                        type="text"
                        wire:model.live.debounce.300ms="contactForm.social_links.tiktok"
                        placeholder="https://tiktok.com/@bremspace"
                        class="w-full px-3.5 py-2.5 min-h-[44px] rounded-xl bg-up-bg-muted border border-up-border text-up-text text-base sm:text-xs focus:outline-none focus:border-up-primary"
                    >
                </div>
                <div>
                    <label class="block text-xs font-semibold text-up-text-secondary uppercase tracking-wider mb-1.5">Shopee Store URL</label>
                    <input
                        type="text"
                        wire:model.live.debounce.300ms="contactForm.social_links.shopee"
                        placeholder="https://shopee.co.id/bremspace"
                        class="w-full px-3.5 py-2.5 min-h-[44px] rounded-xl bg-up-bg-muted border border-up-border text-up-text text-base sm:text-xs focus:outline-none focus:border-up-primary"
                    >
                </div>
                <div>
                    <label class="block text-xs font-semibold text-up-text-secondary uppercase tracking-wider mb-1.5">Tokopedia Store URL</label>
                    <input
                        type="text"
                        wire:model.live.debounce.300ms="contactForm.social_links.tokopedia"
                        placeholder="https://tokopedia.com/bremspace"
                        class="w-full px-3.5 py-2.5 min-h-[44px] rounded-xl bg-up-bg-muted border border-up-border text-up-text text-base sm:text-xs focus:outline-none focus:border-up-primary"
                    >
                </div>
            </div>
        </x-ui.card>

        {{-- Pop-up Promosi --}}
        <x-ui.card class="p-5 sm:p-6 space-y-4">
            <label class="flex items-center justify-between gap-3 pb-3 border-b border-up-border cursor-pointer min-h-[44px]">
                <div>
                    <h2 class="text-sm font-semibold text-up-text">Modal Pop-up Promosi</h2>
                    <p class="text-xs text-up-text-secondary">Banner melayang otomatis saat pengunjung pertama kali membuka website.</p>
                </div>
                <input type="checkbox" wire:model.live="contactForm.popup_active" class="rounded border-up-border text-up-primary focus:ring-0 shrink-0">
            </label>

            @if ($contactForm['popup_active'])
                <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                    <div>
                        <label class="block text-xs font-semibold text-up-text-secondary uppercase tracking-wider mb-1.5">Pilih Banner Promosi</label>
                        <select
                            wire:model.live="contactForm.popup_banner_id"
                            class="w-full px-3.5 py-2.5 min-h-[44px] rounded-xl bg-up-bg-muted border border-up-border text-up-text text-base sm:text-xs focus:outline-none focus:border-up-primary"
                        >
                            <option value="">-- Pilih Banner --</option>
                            @foreach ($banners as $b)
                                <option value="{{ $b->id }}">{{ $b->judul }} ({{ $b->posisi }})</option>
                            @endforeach
                        </select>
                    </div>

                    <div>
                        <label class="block text-xs font-semibold text-up-text-secondary uppercase tracking-wider mb-1.5">Frekuensi Tampil</label>
                        <select
                            wire:model.live="contactForm.popup_frequency"
                            class="w-full px-3.5 py-2.5 min-h-[44px] rounded-xl bg-up-bg-muted border border-up-border text-up-text text-base sm:text-xs focus:outline-none focus:border-up-primary"
                        >
                            <option value="once_per_day">1x Sehari per Pengunjung</option>
                            <option value="once_per_session">1x per Sesi Browser</option>
                            <option value="always">Setiap Buka Halaman (Untuk Testing)</option>
                        </select>
                    </div>
                </div>
            @endif
        </x-ui.card>
    </div>
</div>
